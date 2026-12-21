<?php
// Zuordnung: weggefallene Zahlen.

declare(strict_types=1);

/**
 * Die Zahlen der Eingaben, die der Prompt tragen muss: inhalt, quelle (Zahl => Nummern der Eingaben, in denen sie Inhalt ist), sachen,
 * ordnung (Ordnungszahlen, „2. kapitel“: nie hart, weich nur, wenn das Wort danach im Prompt steht und die Zahl fehlt) und bezug_davor
 * (Ziffern, deren Sache fehlt, deren Wort davor aber im Prompt steht: weich, wenn die Zahl fehlt).
 */
function zuordnung_zahlen_quelle(array $z, array $w, array $rein_liste, string $neu): array
{
    $prompt = zuordnung_prompt($w, $z);
    [$sachen, $inhalt, $quelle, $ordnung, $bezug_davor] = [[], [], [], [], []];
    foreach ($rein_liste as $i => $x) {
        foreach (zuordnung_zahlen_inhalt($x, $neu, $prompt, $sachen, $ordnung, $bezug_davor) as $zahl) {
            $inhalt[] = $zahl;
            $quelle[$zahl][] = $i;
        }
    }
    $inhalt = array_values(array_unique($inhalt));
    // ein Eckdaten-Wert, den ein Satz der Zuordnung umgerechnet trägt („1 Stunde pro Tag“ für 60 Minuten, eckdaten_wert_da()), ist nicht
    // verloren; der Server setzt dann auch keinen zweiten Satz dazu
    $text_b = zuordnung_text(['fehlt' => []] + $z);
    $inhalt = array_values(array_diff($inhalt, array_map(fn($e) => (string)eckdaten_zahl($e['zahl']),
        array_filter(eckdaten_werte($w), fn($e) => isset($e['zahl']) && eckdaten_wert_da($e, $text_b, $w)))));
    return ['inhalt' => $inhalt, 'quelle' => $quelle, 'sachen' => $sachen, 'ordnung' => $ordnung, 'bezug_davor' => $bezug_davor];
}

/** Welche Zahlen fehlen: [Liste, Zahl => Zahl mit Einheit, wenn sie nur ohne ihre Einheit dasteht]. $zahlen: zuordnung_zahlen_quelle(). */
function zuordnung_zahlen_weg(array $z, array $w, array $rein_liste, string $eingaben, string $neu, string $beleg, array $zahlen): array
{
    $inhalt = $zahlen['inhalt'];
    $klasse = (string)bau_klasse($w);
    // eine 1 steht auch als unbestimmter Artikel vor ihrer Sache da („1 beispiel“ = „ein Beispiel“), jede Zahl auch als Anfang
    // einer Zusammensetzung („zweitägig“)
    $artikel = zuordnung_artikel_sachen($neu);
    $eins_da = array_filter($zahlen['sachen']['1'] ?? [], fn($s) => array_filter($artikel, fn($a) => zuordnung_sache_gleich($s, $a)) !== []) !== [];
    // die Klasse der Person („in der 1. Klasse“) trägt der Klassen-Satz mit derselben Ordnungszahl vor „Klasse“: nicht verloren (nur diese Zahl)
    $klasse_zahl = muster_match('/\((\d+)\. Klasse/u', $klasse, $kz) && muster_match('/(?<![\d.,])' . $kz[1] . '\.\s*klasse/iu', $eingaben) ? [$kz[1]] : [];
    // die alte Zahl einer Korrektur derselben Eingabe ist überholt, nicht verloren („15 statt 10 aufgaben“, „nicht 10 sondern 15“;
    // dieselben Wörter wie eckdaten_menge_hier())
    $ueberholt = array_values(array_filter(korrektur_alte_zahlen($eingaben), fn($x) => muster_match_all('/(?<![\d.,])' . preg_quote($x, '/') . '(?![\d])/u', $eingaben) === 1));
    // eine Zahl einer Spanne, die eine andere Angabe auf einen Wert im Prompt festlegt, ist nicht verloren (zuordnung_spanne_festgelegt())
    $z_weg = array_diff($inhalt, zuordnung_zahlen_da($beleg), $eins_da ? ['1'] : [], zuordnung_spanne_festgelegt($w, zuordnung_prompt($w, $z)), $klasse_zahl, $ueberholt);
    // eine Zahl mit Einheit steht nur da, wenn sie mit derselben Einheit dasteht (zahl_einheit_fehlt(): „10 min“ ist nicht „10 Tagen“)
    $mit_einheit = [];
    foreach (array_diff($inhalt, $z_weg) as $zahl) {
        foreach ($zahlen['quelle'][$zahl] ?? [] as $i) {
            $fehlt = zahl_einheit_fehlt($rein_liste[$i], $beleg)[strtr((string)$zahl, ',', '.')] ?? null;
            if ($fehlt !== null) {
                $mit_einheit[(string)$zahl] = $fehlt;
            }
        }
    }
    $z_weg = array_values(array_unique([...$z_weg, ...array_map('strval', array_keys($mit_einheit))]));
    return [$z_weg, $mit_einheit];
}

/**
 * Sicher weggefallen (hart) ist eine Zahl nur, wenn eine Eingabe sie ohne Zweifel trägt: ohne Widerruf in derselben Eingabe und
 * ohne Widerspruch zu einer anderen Zahl derselben Sache in einer anderen Eingabe (vorschlag_zahl_widerspruch()). Sonst ist es ein
 * weicher Mangel: Die Zuordnung darf sich für eine der beiden Zahlen entscheiden oder die widerrufene weglassen.
 */
function zuordnung_zahl_sicher(string $zahl, array $quelle, array $liste): bool
{
    foreach ($quelle[$zahl] ?? [] as $i) {
        $andere = implode("\n", array_diff_key($liste, [$i => true]));
        $wider = vorschlag_zahl_widerspruch($liste[$i], $andere);
        if (!muster_match('/' . DEUTEN_WIDERRUF . '/iu', $liste[$i]) && !str_starts_with($wider, $zahl . ' ')) {
            return true;
        }
    }
    return false;
}

/** Weggefallene Zahlen der Person, sicher (hart) oder vielleicht (weich); $zahlen: zuordnung_zahlen_quelle(). */
function zuordnung_maengel_zahlen(array $z, array $w, array $liste, string $neu, array $zahlen): array
{
    $m = [];
    // Beleg, dass eine Zahl der Person noch dasteht, ist nur, was aus den Eingaben kommt: Der Klassen-Satz des Servers („Ich gehe in Österreich in die
    // 13. Schulstufe (5. Klasse HAK).“) ist keine Eingabe und deckt keine verlorene Menge („5 Vor- und Nachteile“, S5-UEBERSEHEN)
    $klasse = (string)bau_klasse($w);
    $ohne_fehlt = zuordnung_beleg($w, $z); // ein Satz in fehlt belegt keine Zahl der Person (Entscheidung wirkung-messen)
    $beleg = $klasse !== '' ? str_replace($klasse, ' ', $ohne_fehlt) : $ohne_fehlt;
    [$z_weg, $mit_einheit] = zuordnung_zahlen_weg($z, $w, array_map('zuordnung_ohne_reste', $liste), implode("\n", $liste), $neu, $beleg, $zahlen);
    $nennen = fn(array $welche) => implode(', ', array_map(fn($z) => $mit_einheit[(string)$z] ?? $z, $welche));
    $z_hart = array_values(array_filter($z_weg, fn($x) => zuordnung_zahl_sicher($x, $zahlen['quelle'], $liste)));
    $z_weich = array_values(array_diff($z_weg, $z_hart));
    $da = zuordnung_zahlen_da($beleg);
    foreach ($zahlen['ordnung'] as $zahl => $woerter) {
        if (!in_array((string)$zahl, $da, true) && !in_array((string)$zahl, $z_weich, true)
            && array_filter($woerter, fn($s) => mb_strlen($s) >= 4 && zuordnung_sache_im_text($s, $neu)) !== []) {
            $z_weich[] = (string)$zahl;
        }
    }
    foreach (array_keys($zahlen['bezug_davor']) as $zahl) {
        if (!in_array((string)$zahl, $da, true) && !in_array((string)$zahl, $z_weich, true) && !in_array((string)$zahl, $z_hart, true)) {
            $z_weich[] = (string)$zahl;
        }
    }
    if ($z_hart !== []) {
        $m[] = 'Zahl weggefallen (' . $nennen($z_hart) . ')';
    }
    if ($z_weich !== []) {
        $m[] = 'Zahl vielleicht weggefallen (' . $nennen($z_weich) . ')';
    }
    return $m;
}
