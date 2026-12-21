<?php
// Deutung: Prüfung der Antwort.

declare(strict_types=1);

/** Hat die Antwort genau die Felder des Schemas? */
function deutung_felder_da(mixed $a, array $schema): bool
{
    return is_array($a) && array_diff($schema['required'], array_keys($a)) === [] && array_diff(array_keys($a), $schema['required']) === [];
}

/** Stimmen die Werte der Antwort nicht (ihre Felder sind schon geprüft, deutung_felder_da()), der Grund; sonst null. */
function deutung_form_fehler(array $a, array $anfrage, string $eingabe): ?string
{
    // wahl: nur ganze Zahlen 1 bis Anzahl Vorschläge, jede einmal
    $n = count($anfrage['vorschlaege']);
    if (!is_array($a['wahl']) || !array_is_list($a['wahl']) || count($a['wahl']) > $n) {
        return 'wahl';
    }
    foreach ($a['wahl'] as $nr) {
        if (!is_int($nr) || $nr < 1 || $nr > $n) {
            return 'wahl';
        }
    }
    // zurueck: nur Teile, die gewählt wurden
    if (!is_array($a['zurueck']) || !array_is_list($a['zurueck'])) {
        return 'zurueck';
    }
    foreach ($a['zurueck'] as $id) {
        if (!is_string($id) || !array_key_exists($id, $anfrage['gewaehlt'] ?? [])) {
            return 'zurueck';
        }
    }
    if (!is_bool($a['frage']) || !is_string($a['zusatz']) || mb_strlen($a['zusatz']) > mb_strlen($eingabe) + 10) {
        return 'frage/zusatz';
    }
    return null;
}

/**
 * Welche Nummern gelten: [$wahl, $ziffern], $ziffern sind die, die in der Eingabe selbst stehen.
 * Gegenfrage nur, wenn die Eingabe wie eine Frage aussieht; steht eine Nummer in der Eingabe, gilt die Wahl. Eine Nummer ist,
 * was deuten_nummern() als Nummer liest (keine Ziffer einer Zahl, Bereiche ganz, Ausgeschlossenes nicht), oder eine Ordnungszahl
 * in irgendeiner Sprache.
 */
function deutung_wahl(array $a, string $eingabe, array $anfrage): array
{
    $klein = mb_strtolower($eingabe);
    $n = count($anfrage['vorschlaege']);
    $wahl = array_values(array_unique($a['wahl']));
    $alle = deuten_alle_wahl($klein, $anfrage);
    $nummern = deuten_nummern($klein);
    $frei = deuten_nummern($klein, false)['nr']; // Wählt die KI eine Nummer, die frei dasteht, gilt sie: Sie kennt den Sinn
    $ziffern = array_values(array_filter($wahl, fn($nr) => in_array($nr, $nummern['nr'], true) || in_array($nr, $frei, true) || $alle
        || ($nr <= 3 && muster_match('/(?<!\p{L})(?:' . ['', 'erst', 'zweit', 'dritt'][$nr] . ')e[nmrs]?(?!\p{L})/u', $klein)) // nie das Adverb „erst“
        || muster_match('/(?<!\p{L})(?:' . DEUTEN_ORDNUNG_FREMD[$nr] . ')(?!\p{L})/u', $klein)));
    // ein Bereich, der die Wahl schneidet, gilt ganz („1-3“: auch die 2); ausgeschlossene Nummern nie
    if (array_intersect($ziffern, $nummern['bereich']) !== []) {
        $ziffern = array_values(array_unique([...$ziffern, ...array_filter($nummern['bereich'], fn($x) => $x <= $n)]));
        sort($ziffern);
        $wahl = array_values(array_unique([...$wahl, ...$ziffern]));
        sort($wahl);
    }
    // ausgeschlossene und in derselben Eingabe zurückgenommene Nummern („2, vergiss das, …“) gelten nie
    $weg = [...$nummern['ohne'], ...deuten_zurueckgenommen($klein)];
    $ziffern = array_values(array_diff($ziffern, $weg));
    $wahl = array_values(array_diff($wahl, $weg));
    // Gegenfrage mit gültiger Nummer daneben („wieso brauchst du das? 2“): die Nummer bleibt gewählt
    if ($a['frage'] && $wahl === []) {
        $daneben = deuten_nummern(mb_strtolower(deuten_ohne_gegenfrage(deuten_gueltig($eingabe))));
        $wahl = $ziffern = array_values(array_filter(array_diff($daneben['nr'], $daneben['ohne']), fn($x) => $x >= 1 && $x <= $n));
    }
    return [$wahl, $ziffern];
}

/**
 * Rücknahme nur für den eindeutig gemeinten Teil: seine Kennung, sein Baustein oder ein Inhaltswort des dort Gewählten steht in
 * einem Teilsatz der Eingabe, der nicht neuer Inhalt ist (nicht im Zusatz)
 */
function deutung_zurueck(array $a, string $klein, array $anfrage): array
{
    $zw_ki = deuten_woerter($a['zusatz']);
    $rede = array_filter(deuten_teilsaetze($klein), fn($t) => array_filter(deuten_inhaltswoerter($t), fn($w) => !deuten_wort_da($w, $zw_ki)) !== []);
    $rede_w = deuten_woerter(implode(' ', $rede));
    $gemeint = function (string $id) use ($klein, $anfrage, $rede_w): bool {
        $namen = array_unique([$id === 'passt_wenn' ? 'passt' : $id, ...array_filter([DEUTEN_SCHRITT_BAUSTEIN[$id] ?? ''])]);
        return muster_match('/(?<!\p{L})(?:' . implode('|', array_map(fn($x) => preg_quote($x, '/'), $namen)) . ')/u', $klein) === 1
            || array_filter(deuten_inhaltswoerter((string)($anfrage['gewaehlt'][$id] ?? '')), fn($w) => mb_strlen($w) >= 4 && deuten_wort_da($w, $rede_w)) !== [];
    };
    $zurueck = array_values(array_filter(array_unique($a['zurueck']), $gemeint));
    // eine Rücknahme ohne genanntes Ziel („vergiss das“) gilt dem zuletzt beantworteten Schritt vor diesem; ein Ziel ist genannt,
    // wenn die Rede ein Wort der Frage oder der Vorschläge trägt (dann bleibt es beim Nachfragen)
    $bezug = deuten_woerter(implode(' ', [$anfrage['frage'] ?? '', ...array_map(fn($v) => $v['knopf'] . ' ' . ($v['satz'] ?? ''), $anfrage['vorschlaege'])]));
    if ($zurueck === [] && array_filter(deuten_inhaltswoerter(implode(' ', $rede)), fn($w) => mb_strlen($w) >= 4 && deuten_wort_da($w, $bezug)) === []) {
        $vorher = array_filter(array_slice(array_keys(DEUTEN_SCHRITTE), 0, (int)array_search($anfrage['schritt'], array_keys(DEUTEN_SCHRITTE), true)),
            fn($id) => trim((string)($anfrage['gewaehlt'][$id] ?? '')) !== '');
        $zurueck = $vorher === [] ? [] : [end($vorher)];
    }
    return $zurueck;
}

/** Der Zusatz ohne den Text einer Frage an das Werkzeug ($frage_mit_nummer: Frage mit Nummer, deutung_pruefen()) und leer, wenn nur Füllwörter bleiben. */
function deutung_zusatz_ohne_frage(string $zusatz, bool $frage_mit_nummer, string $eingabe): string
{
    // auch wenn die KI das Fragezeichen weggelassen hat: ein Zusatz nur aus Wörtern der Fragesätze der Eingabe fällt weg
    $frage_w = deuten_woerter(implode(' ', array_filter(muster_split('/(?<=[.!?;])\s+|\s+[-–]\s+/u', $eingabe) ?: [], fn($x) => muster_match('/' . MUSTER_GEGENFRAGE . '/iu', $x) === 1)));
    if ($frage_mit_nummer && ($zusatz === '' || muster_match('/' . KONZEPT_FRAGE . '/iu', $zusatz) || muster_match('/' . MUSTER_GEGENFRAGE . '/iu', $zusatz)
        || array_diff(deuten_woerter($zusatz), $frage_w) === [])) {
        $zusatz = '';
    }
    return array_filter(deuten_woerter($zusatz), fn($w) => !muster_match(DEUTEN_FUELLWORT, $w)) === [] ? '' : $zusatz;
}

/**
 * Nichts verlieren, was die Bedeutung dreht: Ein verneintes Inhaltswort, das im zusatz steht, steht dort mit Verneinung;
 * eines, das weder im zusatz noch in der Wahl steht, ist verloren. Unsicherheit („weiß nicht“) ist keine Verneinung.
 * Verneinungen an einer Nummer („nicht die 2“) gehören zur Wahl, bei einer Rücknahme meist zur Rücknahme.
 */
function deutung_verneinung_verloren(string $zusatz, array $wahl, string $klein, array $vorschlaege): bool
{
    $ohne_unsicher = (string)muster_replace(['/' . MUSTER_UNSICHER . '/iu', '/' . KONZEPT_KLAMMER . '/iu', '/' . KONZEPT_FRAGE . '/iu', '/' . DEUTEN_VERNEINUNG . '\s+(?:die|den|das|nummer|nr\.?)?\s*\d+/u', '/\d+\s+' . DEUTEN_VERNEINUNG . '/u'], ' ', deuten_gueltig($klein)); // Widerrufenes zählt nicht
    $zw = deuten_woerter($zusatz);
    $wahl_woerter = deuten_woerter(implode(' ', array_map(fn($nr) => $vorschlaege[$nr - 1]['knopf'] . ' ' . ($vorschlaege[$nr - 1]['satz'] ?? ''), $wahl)));
    $zusatz_neg = muster_match('/' . DEUTEN_VERNEINUNG . '/u', mb_strtolower($zusatz)) === 1;
    foreach (deuten_verneint($ohne_unsicher) as $w) {
        if (deuten_inhaltswoerter($w) === []) {
            continue;
        }
        if (deuten_wort_da($w, $zw) ? !$zusatz_neg : !deuten_wort_da($w, $wahl_woerter)) {
            return true;
        }
    }
    return false;
}

/** Deutung ohne Inhalt: Die Seite erklärt den Baustein oder fragt neu. */
const DEUTUNG_GEGENFRAGE = ['wahl' => [], 'zusatz' => '', 'zurueck' => [], 'frage' => true, 'ziel' => ''];

/** Gegenfrage ist nur ein Satz, der wie eine Frage aussieht; steht daneben Inhalt, wird der gedeutet und die Frage fällt weg. */
function deutung_nur_gegenfrage(string $eingabe): bool
{
    return muster_match('/' . MUSTER_GEGENFRAGE . '/iu', $eingabe)
        && array_filter(deuten_teilsaetze(deuten_ohne_gegenfrage($eingabe)), fn($x) => !deuten_gespraech($x)) === [];
}

/**
 * Wahl ohne Nummer in der Eingabe nur, wenn die Wörter des Vorschlags dastehen und keine Verneinung widerspricht.
 * Gibt die belegte Wahl und den Zusatz zurück.
 */
function deutung_wahl_absichern(array $wahl, array $ziffern, string $zusatz, string $eingabe, array $anfrage): array
{
    $belegt = array_values(array_filter($wahl, fn($nr) => in_array($nr, $ziffern, true) || deuten_wahl_belegt($anfrage['vorschlaege'][$nr - 1], $eingabe)));
    // ein Zusatz, der nur die Wörter einer über Wörter erkannten Wahl wiederholt, steht nicht noch einmal da
    $ueber_woerter = array_diff($belegt, $ziffern);
    if ($ueber_woerter !== [] && $zusatz !== '') {
        $vw = deuten_woerter(implode(' ', array_map(fn($nr) => $anfrage['vorschlaege'][$nr - 1]['knopf'], $ueber_woerter)));
        if (array_filter(deuten_inhaltswoerter($zusatz), fn($w) => !deuten_wort_da($w, $vw)) === []) {
            $zusatz = '';
        }
    }
    return [$belegt, $zusatz];
}

/**
 * Prüft die Deutung der KI streng gegen die Anfrage. Gibt die bereinigte Deutung zurück oder einen Grund (ohne Text aus
 * der Eingabe, darf ins Fehlerprotokoll), warum sie verworfen wird. Verworfen heißt: Die Seite nimmt ihre Muster.
 */
function deutung_pruefen_ungefangen(mixed $a, array $anfrage): array|string
{
    $schritt = $anfrage['schritt'];
    if (!deutung_felder_da($a, deuten_schema($schritt))) return 'Felder'; // vor dem Putzen: Falsche Form heißt immer „Felder“, auch bei kaputter Eingabe
    $eingabe = trim((string)muster_replace('/\s+/u', ' ', $anfrage['eingabe']));
    $klein = mb_strtolower($eingabe);
    if (($fehler = deutung_form_fehler($a, $anfrage, $eingabe)) !== null) {
        return $fehler;
    }
    [$wahl, $ziffern] = deutung_wahl($a, $eingabe, $anfrage);
    $ki_zurueck = $a['zurueck'] !== [];
    $zurueck = $ki_zurueck ? deutung_zurueck($a, $klein, $anfrage) : [];
    if ($a['frage'] && $ziffern === [] && deutung_nur_gegenfrage($eingabe)) { // die Seite erklärt den Baustein, sonst passiert nichts
        return DEUTUNG_GEGENFRAGE;
    }
    if (!is_string($a['baustein'] ?? null)) {
        return 'baustein';
    }
    // zusatz: nur Wörter und Zeichen der Eingabe; Füllwörter allein zählen nicht
    $zusatz = trim((string)muster_replace('/\s+/u', ' ', strtr($a['zusatz'], ['[' => '(', ']' => ')'])), " \t,;:-–");
    if (!deuten_aus_eingabe($zusatz, $eingabe)) {
        return 'zusatz erfunden';
    }
    $zusatz = deuten_zusatz_saeubern(zahl_korrektur($zusatz), $wahl); // Selbstkorrektur, Unsicherheit, Nummernreste, Füllwörter am Rand: kein Inhalt
    // Frage mit Nummer: Die Wahl gilt, der Fragetext ist eine Bitte an das Werkzeug und nie Inhalt eines Bausteins
    $frage_mit_nummer = $a['frage'] && $ziffern !== [];
    $zusatz = deutung_zusatz_ohne_frage($zusatz, $frage_mit_nummer, $eingabe);
    // Gestrichene Wahl: Was die Eingabe dazu sagt, geht nicht verloren, sondern kommt in den Zusatz (unten geprüft)
    [$wahl, $zusatz] = deutung_wahl_absichern($wahl, $ziffern, $zusatz, $eingabe, $anfrage);
    // Fehlt ein Inhalt der Eingabe in Wahl und Zusatz, wird er angehängt statt die Deutung zu verwerfen (nur Erfundenes wird verworfen)
    if (!$ki_zurueck && !$frage_mit_nummer) {
        $zusatz = deuten_ergaenzen($zusatz, $wahl, $anfrage);
    }
    if (!$ki_zurueck && deutung_verneinung_verloren($zusatz, $wahl, $klein, $anfrage['vorschlaege'])) {
        return 'Verneinung verloren';
    }
    // Zahlen: Eine fehlende Menge hat deuten_ergaenzen() angehängt; widerrufene, ausgeschlossene und fremde Zahlen dürfen fehlen.
    // Im Schritt AUFGABE bleibt ein Zusatz ohne Wahl dort: Tätigkeit und Gegenstand dürfen die AUFGABE nie leeren
    // (Menge und Stil darin ordnet die Zuordnung beim Bauen nach FORM)
    if (deuten_ohne_angabe($zusatz, (string)$anfrage['eingabe'])) {
        $zusatz = '';
    }
    $ziel = $schritt === 'aufgabe' && $wahl === [] ? '' : deuten_ziel($zusatz, $schritt, mb_strtolower(trim($a['baustein'])));
    if ($wahl === [] && $zusatz === '' && $zurueck === []) {
        // eine Rücknahme ohne eindeutig gemeinten Teil: nachfragen statt raten; sonst weiß es die KI auch nicht: Muster
        // ebenso, wenn die Person ihre einzige Nummer selbst zurückgenommen hat („2, vergiss das“): die Seite fragt neu
        return $ki_zurueck || deuten_zurueckgenommen($klein) !== [] ? DEUTUNG_GEGENFRAGE : 'leer';
    }
    return ['wahl' => $wahl, 'zusatz' => $zusatz, 'zurueck' => $zurueck, 'frage' => false, 'ziel' => $ziel];
}
