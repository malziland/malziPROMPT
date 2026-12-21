<?php
// Zuordnung: Mängel.

declare(strict_types=1);

/** Aufbau: keine Lücke in Pflichtbausteinen, kein Markdown, keine Überschrift, kein doppelter Satz. */
function zuordnung_maengel_aufbau(array $z, array $w, string $prompt_b): array
{
    $m = [];
    foreach (prompt_luecken($prompt_b) as $l) {
        $m[] = "$l fehlt";
    }
    foreach (['aufgabe', 'wozu', 'lage', 'form', 'stoff', 'passt_wenn'] as $f) {
        $t = is_array($z[$f]) ? implode("\n", $z[$f]) : $z[$f]; // je Eintrag eine Zeile: zwei Formeln mit „*“ sind kein Sternchen-Paar
        if ((muster_match(MARKDOWN_ZEICHEN, $t) || muster_match('/^\s*[-•]/u', $t))) {
            $m[] = "$f mit Zeichen, die nicht in einen Prompt gehören";
        }
        if (muster_match('/(^|\s)(' . implode('|', array_map(fn($x) => preg_quote($x, '/'), [...BAUSTEINE, 'BEISPIEL'])) . '):/u', $t)) {
            $m[] = "$f enthält eine Überschrift";
        }
    }
    // ein angetippter Prüfpunkt darf ein Merkmal aus FORM wörtlich prüfen (BAUSTEIN_DOPPELT; Entscheidung eckdaten-und-form): er zählt hier nicht mit
    $teile_ohne = prompt_zerlegen(prompt_text(prompt_absaetze($w, $z)));
    $saetze = array_filter(array_map(fn($x) => mb_strtolower(trim($x)), text_saetze(implode(' ', $teile_ohne))), fn($x) => mb_strlen($x) > 15);
    if (count($saetze) !== count(array_unique($saetze))) {
        $m[] = 'ein Satz steht doppelt';
    }
    return $m;
}

/** Dazugekommenes: viel länger als die Eingaben, ein Schulfach oder eine Zahl ohne Vorlage. */
function zuordnung_maengel_neu(array $z, array $w, string $neu, string $eingaben, string $kontext): array
{
    $m = [];
    // aufgebläht: länger, als Ausformulieren mit Prompt-Handwerk braucht (Entscheidung ablauf)
    if (mb_strlen($neu) > 1.5 * mb_strlen($eingaben) + ZUORDNUNG_HANDWERK_ZEICHEN) {
        $m[] = 'viel länger als die Eingaben';
    }
    // erfundenes Schulfach („für den Test in Biologie“, getippt war nur „ernährung“): hart wie eine erfundene Zahl
    foreach (schulfach_erfunden($neu, $eingaben . "\n" . $kontext) as $fach) {
        $m[] = "Fach dazugekommen („{$fach}“)";
    }
    // Zahlen: keine neue (gegenüber Eingaben und Idee; die Anzahl einer aufgezählten Menge darf dazukommen, zuordnung_anzahlen())
    // (eine Zahl, die in den Eingaben als Ordnungswort oder Zusammensetzung dasteht, ist nicht neu: „zweites Kapitel“ = „2. Kapitel“)
    $z_neu = array_diff(zuordnung_zahlen($neu), zuordnung_zahlen_da($eingaben . ' ' . $kontext), zuordnung_anzahlen($z, $w));
    if ($z_neu !== []) {
        $m[] = 'neue Zahl (' . implode(', ', $z_neu) . ')';
    }
    return $m;
}

/**
 * Verteilung (je, pro, jeweils, jede, alle, täglich …): Ein Satz, der Zahlen verteilt, braucht einen Eingabesatz, der eine
 * dieser Zahlen auch verteilt, und umgekehrt (nur Zahlen, die Inhalt sind)
 */
function zuordnung_maengel_verteilt(array $z, array $fest, array $liste, array $rein_liste, array $inhalt): array
{
    $v_alt = zuordnung_verteilt($liste);
    $v_neu = zuordnung_verteilt([$z['aufgabe'], $z['wozu'], $z['lage'], ...$z['stoff'], $z['form'], ...$z['passt_wenn'], ...$fest]);
    $gedeckt = fn(array $s, array $andere) => array_filter($andere, fn($a) => array_intersect($s, $a) !== []) !== [];
    if (array_filter($v_neu, fn($s) => !$gedeckt($s, $v_alt)) !== []) {
        return ['„je/pro/jede“ dazugekommen'];
    }
    $v_rein = array_filter(array_map(fn($s) => array_values(array_intersect($s, $inhalt)), zuordnung_verteilt($rein_liste)));
    return array_filter($v_rein, fn($s) => !$gedeckt($s, $v_neu)) !== [] ? ['„je/pro/jede“ weggefallen'] : [];
}

/**
 * Was an einer Zuordnung hart nicht stimmt; leer, wenn sie verwendet werden darf. Der Server prüft nur, was sich ohne Deutung
 * prüfen lässt: keine neue und keine verlorene Zahl, keine Verneinung und keine Mengengrenze dazu oder weg, Aufbau (keine Lücke,
 * kein Markdown, keine Überschrift, kein doppelter Satz, nicht aufgebläht) und kein Schulfach, das in keiner Eingabe steht
 * (schulfach_erfunden(): eine feste Liste, kein Wortvergleich). Ob sonst ein Inhalt erfunden ist oder im falschen Baustein steht,
 * prüft der Server nicht (Wortvergleiche können Umformulieren nicht von Erfinden unterscheiden).
 * Verloren ist eine Zahl oder Grenze nur, wenn ihre Sache im Prompt steht und sie selbst nicht (zuordnung_zahlen_inhalt(),
 * zuordnung_sache_da()); Verteilungswörter zählen als eine Klasse und nur an Zahlen (zuordnung_verteilt()).
 * $z: zuordnung_glaetten(), $w: die gewählten Teile, $kontext: alles, was die Person geschrieben oder gewählt hat (mit der Idee).
 */
function zuordnung_maengel(array $z, array $w, string $kontext): array
{
    $w = passt_weg_anwenden($w, $z); // ein weggelassener angetippter Punkt zählt wie nie gewählt (Entscheidung passt-wenn)
    $liste = zuordnung_eingaben($w);
    $eingaben = implode("\n", $liste); // Zeilen: eine Grenze sucht ihre Sache nie in der nächsten Eingabe
    $rein_liste = array_map('zuordnung_ohne_reste', $liste);
    // jeder Wert steht im Prompt (eckdaten_einsetzen()): für Zahlen, Grenzen und Verteilung wie ein Teil der Zuordnung
    // die angetippten Prüfpunkte setzt der Server wörtlich (Entscheidung eckdaten-und-form): für Zahlen, Grenzen und Verteilung wie die Eckdaten Teil des Prompts
    $fest = [...eckdaten_saetze($w), ...passt_angetippt($w)];
    $neu = trim(zuordnung_text($z) . "\n" . implode("\n", $fest));
    // Beleg, dass etwas der Person dasteht, und Vorgaben an die Ziel-KI: ohne die Sätze in fehlt (zuordnung_beleg()). Ein Satz dort
    // spricht über den Prompt; er füllt keinen Baustein, belegt keine Sprache, kein Stichwort, keine Grenze und setzt keine Grenze.
    // Neue Zahlen, Schulfächer und Länge prüft der Server weiter am ganzen Text.
    $prompt_b = zuordnung_beleg($w, $z);
    $neu_b = trim(zuordnung_text(['fehlt' => []] + $z) . "\n" . implode("\n", $fest));
    $zahlen = zuordnung_zahlen_quelle($z, $w, $rein_liste, $neu);
    return [
        ...zuordnung_maengel_aufbau($z, $w, $prompt_b),
        ...zuordnung_maengel_neu($z, $w, $neu, $eingaben, $kontext),
        ...zuordnung_maengel_zahlen($z, $w, $liste, $neu, $zahlen),
        // die Antwort auf die Lücke (Entscheidung eckdaten-und-form): Verlust wie eine verlorene Zahl, aber kein harter Mangel
        ...zuordnung_stichwort_verloren($w, $prompt_b),
        // die Sprache des Ergebnisses aus einer Eingabe der Person: hart wie eine verlorene Zahl (sprache_verloren())
        ...sprache_verloren($w, $prompt_b),
        ...zuordnung_maengel_grenzen($z, $liste, $fest, $neu_b, $prompt_b),
        ...zuordnung_maengel_umgangen($z, $w),
        ...zuordnung_maengel_verteilt($z, $fest, $liste, $rein_liste, $zahlen['inhalt']),
    ];
}
