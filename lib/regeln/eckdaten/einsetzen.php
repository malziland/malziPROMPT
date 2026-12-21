<?php
// Eckdaten: steht ein Wert schon da, sonst einsetzen.

declare(strict_types=1);

/** Die Schreibweisen der Einheiten (ECKDATEN_EINHEITEN), klein, je mit ihrer Kennung. */
function eckdaten_formen(array $kennungen): array
{
    $formen = [];
    foreach ($kennungen as $k) {
        foreach (ECKDATEN_EINHEITEN[$k] ?? [] as $f) {
            $formen[mb_strtolower($f)] = $k;
        }
    }
    return $formen;
}

/** Wovon ein Eckdaten-Wert spricht, klein: Satz des Werts, Wortlaut seiner Frage und Name der Art („Redezeit“ aus ihrer Wartekarte). */
function eckdaten_bezug_text(array $e, string $satz, array $w): string
{
    return mb_strtolower($satz . ' ' . implode(' ', array_column(array_filter(eckdaten_fragen($w), fn($f) => $f['art'] === $e['art']), 'frage'))
        . ' ' . str_replace('{wert}', '', (string)(ECKDATEN_ARTEN[$e['art'] ?? '']['warten'] ?? '')));
}

/** Die Einheit, die ein Wort nennt: bei einer Zählfrage die $sache selbst, sonst die Kennung aus $formen (eckdaten_formen()); null ohne. */
function eckdaten_einheit_im_wort(string $wort, ?string $sache, array $formen): ?string
{
    if ($sache !== null) {
        return eckdaten_sache_wort($wort, $sache) ? $sache : null;
    }
    foreach ($formen as $f => $k) {
        if ($wort === $f || str_ends_with($wort, $f) && mb_strlen($wort) > mb_strlen($f) + 2 || str_ends_with(eckdaten_sache_stamm($wort), $f)) {
            return $k;
        }
    }
    return null;
}

/** Die Einheit, mit der die Wörter eines Satzteils den Wert $soll nennen (umgerechnet mit $faktoren), null, wenn sie ihn nicht nennen. */
function eckdaten_wert_einheit(array $tok, ?string $sache, array $formen, array $faktoren, float $soll): ?string
{
    foreach ($tok as $i => $wort) {
        $wert = muster_match('/^[\d½]/u', $wort) ? eckdaten_zahl($wort)
            : (muster_match('/^(?:eineinhalb|anderthalb)$/u', $wort) ? 1.5 : (muster_match('/^halb\p{L}*$/u', $wort) ? 0.5 : (ZAHLWOERTER[$wort] ?? null)));
        if ($wert === null) {
            continue;
        }
        // die Einheit folgt der Zahl, höchstens zwei Wörter dazwischen („5 bis 7 Minuten“, „eine halbe Seite“); „ein Bild pro Folie“ zählt nicht
        foreach (array_slice($tok, $i + 1, 3) as $nach) {
            if (($k = eckdaten_einheit_im_wort($nach, $sache, $formen)) !== null && abs((float)$wert * ($faktoren[$k] ?? 1) - $soll) < 0.001) {
                return $k;
            }
        }
    }
    return null;
}

/**
 * Nennt ein Satzteil bei einer Maßeinheit noch etwas anderes als den Bezug? Eine Anweisung an die KI (Tätigkeitswort ohne Ich, FORM_TAETIGKEIT) über den Gegenstand der AUFGABE spricht von keiner anderen
 * Sache („Gliedere den Lernplan in 5 Tage mit je 45 Minuten“ zu „Ich habe pro Tag 45 Minuten zum Lernen.“); ebenso die Einheit,
 * nach der verteilt wird („Tage“ zu „pro Tag“). „Mein“ und „unser“ sind keine Sache: „Mein Teil dauert 5 Minuten“ antwortet auf
 * „Wie lange dauert dein Teil?“; ob es dieselbe Sache ist, sagt das Hauptwort dahinter.
 */
function eckdaten_teil_fremd(string $teil, array $formen, string $bezug, string $aufgabe): bool
{
    $anweisung = !muster_match(PERSON_WORT, $teil);
    $gegenstand = mb_strtolower($aufgabe);
    return array_filter(satz_inhaltswoerter($teil), fn($v) => !muster_match('/^\d/u', $v) && !isset(ZAHLWOERTER[$v]) && !muster_match('/^(?:mein|unser)\p{L}{0,2}$/u', $v) && !muster_match('/^(?:halb\p{L}*|eineinhalb|anderthalb)$/u', $v)
        && eckdaten_einheit_im_wort($v, null, $formen) === null && !isset($formen[$v])
        && !($anweisung && (muster_match('/^(?:' . FORM_TAETIGKEIT . ')(?:e|en|st|t)?$/u', $v) || $gegenstand !== '' && inhaltswort_da($v, $gegenstand)))
        && !(eckdaten_kennung($v) !== null && str_contains($bezug, mb_substr($v, 0, 3)))
        && !muster_match('/' . ZUORDNUNG_VERTEILUNG . '/iu', $v) && !muster_match(FEIN_FUELLWORT, $v) && !muster_match('/^(?:' . KONZEPT_MENGE_VORWORT . ')$/iu', $v)
        && !inhaltswort_da($v, $bezug)) !== [];
}

/**
 * Steht ein Eckdaten-Wert mit Zahl schon in einem Text (Entscheidung fragen)? Ja, wenn ein Satzteil denselben Wert (Ziffern, „½“, Zahlwort, „halb“)
 * mit einer Form seiner Einheit dahinter trägt und von derselben Sache spricht. Nur Struktur, kein Wortlaut: Wie die KI den Satz baut, ist frei.
 * - Einheit: eine ihrer Formen als ganzes Wort oder als Ende eines zusammengesetzten Worts („Übungsaufgaben“, „Lerntagen“), nie als
 *   Wortanfang („Tagebucheinträge“ trägt keine Tage); Kurzformen schreibt einheit_lang() vorher aus („10 min“). Umrechenbare Einheiten
 *   derselben Art zählen nach Umrechnung („1 Stunde“ ist „60 Minuten“).
 * - Sache: Bei einer Art mit Einheit (Zeit, Länge, Geld) sagt die Einheit nicht, wessen Größe es ist. Der Satzteil
 *   spricht dann von nichts anderem: jedes Inhaltswort steht im Satz des Werts oder im Wortlaut seiner Frage ($w), außer Einheiten und
 *   Verteilungswörtern, und er hat genau dann ein Verteilungswort (ZUORDNUNG_VERTEILUNG), wenn der Satz des Werts eines hat („an 3 Tagen pro Woche“ ist nicht „in 3 Tagen“;
 *   „Plane 3 Tage für die Wiederholung ein“ und „Ich lerne seit 3 Tagen“ auch nicht). Bei einer Zählfrage nennt das gezählte Hauptwort die Sache selbst.
 * Im Zweifel nein: Dann setzt der Server den Satz, lieber einmal doppelt als gar nicht.
 */
function eckdaten_wert_da(array $e, string $text, array $w = []): bool
{
    if (!isset($e['zahl'], $e['einheit'])) {
        return false;
    }
    $art = ECKDATEN_ARTEN[$e['art'] ?? ''] ?? [];
    // die Sache einer Zählfrage (Entscheidung eckdaten-und-form) wie in Frage und Knöpfen (eckdaten_sache_wort()), sonst die Formen der Einheiten der Art
    $sache = !empty($art['sache']) ? (string)$e['einheit'] : null;
    $faktoren = $sache !== null ? [] : (($art['einheiten'][$e['einheit']] ?? null) === null ? [$e['einheit'] => 1] : $art['einheiten']);
    $soll = eckdaten_zahl($e['zahl']) * ($faktoren[$e['einheit']] ?? 1);
    $formen = eckdaten_formen(array_keys($faktoren));
    $satz = (string)eckdaten_satz($e);
    $bezug = eckdaten_bezug_text($e, $satz, $w);
    $verteilt = muster_match('/' . ZUORDNUNG_VERTEILUNG . '/iu', $satz) === 1;
    foreach (array_merge([], ...array_map('text_satzteile', text_saetze(einheit_lang($text)))) as $teil) {
        muster_match_all('/\d+(?:[.,]\d+)?½?|½|\p{L}+/u', mb_strtolower($teil), $t);
        $treffer = eckdaten_wert_einheit($t[0], $sache, $formen, $faktoren, $soll);
        if ($treffer === null) {
            continue;
        }
        if ($sache !== null) {
            return true;
        }
        // umgerechnet zählt nur mit Beleg für dieselbe Sache: ein Inhaltswort des Bezugs im selben Satz („jeweils 1 Stunde pro Tag“ im Satz
        // über das Lernen); „7 Tage: Tag 1 bis 5 …“ ist kein „Test in 1 Woche“
        $satz_des_teils = (string)(array_values(array_filter(text_saetze(einheit_lang($text)), fn($s) => str_contains($s, $teil)))[0] ?? $teil);
        $beleg = $treffer === $e['einheit'] || array_filter(satz_inhaltswoerter($satz_des_teils), fn($v) => !muster_match('/^\d/u', $v) && eckdaten_einheit_im_wort($v, null, $formen) === null
            && !muster_match(FEIN_FUELLWORT, $v) && inhaltswort_da($v, $bezug)) !== [];
        if ($beleg && !eckdaten_teil_fremd($teil, $formen, $bezug, (string)($w['aufgabe'] ?? '')) && (muster_match('/' . ZUORDNUNG_VERTEILUNG . '/iu', $teil) === 1) === $verteilt) {
            return true;
        }
    }
    return false;
}

/**
 * Die Eckdaten-Sätze, die der Server in den Prompt setzt (Entscheidungen fragen, eckdaten-und-form), je Baustein ('form', 'hintergrund'): jeder Wert ohne Zahl
 * immer, jeder Wert mit Zahl nur, wenn er in den frei formulierten Teilen ($frei: alle außer PASST WENN) nicht schon steht
 * (eckdaten_wert_da()). So steht jeder Wert genau einmal als Angabe im Prompt, gleich ob die Zuordnung oder ein gewählter Knopf ihn schon
 * sagt, und sonst im Baustein seines Bezugs (eckdaten_baustein(): Antwort in FORM, Material und Lage im HINTERGRUND). Ein Prüfpunkt in PASST WENN mit derselben Zahl ist keine Angabe,
 * sondern die Prüfung dagegen (Konzept: ein formaler Punkt mit derselben Zahl wie in FORM); er ersetzt sie nicht.
 */
function eckdaten_einsetzen(array $w, string $frei): array
{
    $aus = ['form' => [], 'hintergrund' => []];
    foreach (eckdaten_werte($w) as $e) {
        if (isset($e['knopf']) || !eckdaten_wert_da($e, $frei, $w)) {
            $aus[eckdaten_baustein($e)][] = eckdaten_satz($e);
        }
    }
    return $aus;
}

/**
 * Die gültigen Eckdaten-Werte: gewählte Knöpfe und getippte Werte, die wie Knöpfe gelten (eckdaten_getippt()), je Art einer, in der
 * Reihenfolge der Seite. Hat die Person die Zahl eines Werts später selbst anders angegeben (eckdaten_ersetzt()), gilt die spätere: Der
 * Wert trägt dann ihre Zahl. So setzt der Server den alten Satz nicht mehr ein, die alte Zahl ist keine Eingabe mehr, die verloren
 * gehen könnte, und die Frage bleibt beantwortet (offene_fragen()).
 */
function eckdaten_werte(array $w): array
{
    $aus = [];
    foreach ([...(array)($w['eckdaten'] ?? []), ...eckdaten_getippt($w)['werte']] as $e) {
        if (eckdaten_wert_gueltig($e) && !isset($aus[$e['art']])) {
            if (isset($e['zahl']) && ($z = eckdaten_ersetzt($e, $w)) !== null) {
                $e['zahl'] = $z;
            }
            $aus[$e['art']] = $e;
        }
    }
    return array_values($aus);
}
