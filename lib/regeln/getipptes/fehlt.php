<?php
// Getipptes kommt an: was fehlt, und als Zitat einsetzen.

declare(strict_types=1);

/**
 * Was die Person getippt hat und im Prompt fehlt, je ['feld' => Schritt, 'text' => wortgleich, 'fehlt' => fehlende Wörter,
 * 'hart' => bool, 'zitat' => bool]. Ein getippter Text zerfällt in Teilsätze (text_saetze(), dann Komma, Strichpunkt, Gedankenstrich);
 * ein vorangestelltes „selbst:“ (eigene Eingabe auf der Eckdaten-Seite) gehört nicht dazu. Keine Angabe hat ein Teilsatz, der ganz „egal“,
 * „nichts“, „weiter“, „fertig“ oder Tastatursalat ist (getippt_ohne_angabe()), der abschweift (GETIPPT_ABSCHWEIF) oder nach zuordnung_ohne_gespraech() kein Inhaltswort
 * (getippt_inhaltswoerter()) mehr hat. Ein Inhaltswort fehlt, wenn es nicht im Prompt steht (getippt_wort_da(); ohne feste Sätze und
 * Klassensatz des Servers). Nicht eingefordert werden:
 * - Wörter eines englisch getippten Teilsatzes (GETIPPT_ENGLISCH ohne GETIPPT_DEUTSCH): Der Prompt ist deutsch, die KI übersetzt;
 * - Namen: das Wort nach einer Anrede (GETIPPT_ANREDE) und bis zu zwei Wörter, wenn der Prompt eine Rolle nennt (ROLLE_WORT), die die
 *   Person nicht getippt hat, und der Rest des Teilsatzes dasteht; die KI ersetzt Namen durch die Rolle (prompts/zuordnen.txt);
 * - was eine spätere Korrektur ersetzt (GETIPPT_KORREKTUR mit einem gemeinsamen Inhaltswort, auch „keine übungen“ nach „übungen“;
 *   GETIPPT_KORREKTUR_ANFANG auch für den Teilsatz direkt davor);
 * - ein Wort der ersten Eingabe, das die Person mit einem anderen AUFGABE-Vorschlag abgewählt hat.
 * Hart (Anlass für die Nachfrage) ist ein fehlender Teilsatz nur, wenn ihm eine Zahl fehlt, ein Termin (GETIPPT_FRIST) oder mindestens
 * zwei Inhaltswörter; in der ersten Eingabe nur, wenn ihm eine Zahl mit Maßeinheit fehlt (Zeit, Umfang, Geld; auch nur mit anderer
 * Einheit im Prompt, zahl_einheit_fehlt()), deren Größe keine spätere Eingabe mit einer Zahl nennt (getippt_groesse();
 * Entscheidung nichts-geht-verloren). Befund ist er, wenn die erste Eingabe sonst etwas verliert, oder wenn sonst die ganze Angabe
 * weg ist (jedes Inhaltswort fehlt) oder einem ganzen Satz ein Wort fehlt. Fehlt einer Stichwortkette nur ein Wort, ist es meist anders
 * gesagt und kein Eintrag (verlorene Hauptwörter meldet zuordnung_getippt_verloren()). Aufeinanderfolgende fehlende Teilsätze eines
 * Texts bilden einen Eintrag. 'zitat': Der Server darf ihn als Zitat einsetzen (getippt_einsetzen()): kein Name darin (auch kein
 * Satzgegenstand ohne Artikel, GETIPPT_NAME_SUBJEKT), keine Zahl, die der Prompt schon hat, höchstens GETIPPT_ZITAT_WOERTER Wörter, und
 * entweder fehlt eine Zahl oder ein Termin, oder er ist ein ganzer Satz (GETIPPT_SATZ). 'baustein': wohin der Server ihn setzt (GETIPPT_BAUSTEIN; ein Termin ohne Menge gehört zur Lage, HINTERGRUND).
 */
function getippt_fehlende(array $w, string $idee, string $prompt): array
{
    $texte = getippt_texte($w, $idee);
    if ($texte === []) {
        return [];
    }
    $p = getippt_vergleich($w, $idee, $prompt);
    $teile = getippt_ueberholt(getippt_teile($texte, $p), $texte);
    // aufeinanderfolgende fehlende Teilsätze eines Texts als ein Eintrag, wortgleich
    $aus = [];
    $lauf = null;
    $mit = function (array $aus, ?array $lauf) use ($texte, $p): array { // $aus samt dem Eintrag zu $lauf, jeder Text einmal
        $e = $lauf === null ? null : getippt_eintrag($lauf, $texte, $p);
        return $e === null || in_array($e['text'], array_column($aus, 'text'), true) ? $aus : [...$aus, $e];
    };
    foreach ($teile as $k) {
        if ($lauf !== null && $k['text'] !== $lauf['text']) {
            $aus = $mit($aus, $lauf);
            $lauf = null;
        }
        if ($k['stand'] === 'fehlt') {
            $lauf = $lauf === null ? $k : ['bis' => $k['bis'], 'fehlt' => [...$lauf['fehlt'], ...$k['fehlt']], 'hart' => $lauf['hart'] || $k['hart'],
                'termin' => $lauf['termin'] || $k['termin'], 'frist' => $lauf['frist'] && $k['frist'], 'name' => $lauf['name'] || $k['name']] + $lauf;
        } elseif ($k['stand'] !== 'leer') {
            $aus = $mit($aus, $lauf);
            $lauf = null;
        }
    }
    return $mit($aus, $lauf);
}

/** Ist eine Meldung eine der Prüfung „Getipptes kommt an“ (zuordnung_getippt_fehlt(), zuordnung_getippt_teil())? */
function getippt_meldung(string $m): bool
{
    return str_starts_with($m, 'EINGABEN: selbst getippt „');
}

/**
 * Harter Mangel der Zuordnung (zuordnung_hart(): endet auf „fehlt“): einem selbst getippten Teilsatz fehlt eine Zahl, ein Termin oder
 * mindestens zwei Inhaltswörter (getippt_fehlende()). Anlass für die eine Nachfrage (zuordnen_nachfrage()); bei der Wahl der Fassung
 * zählt er nicht als hart (zuordnung_ablauf()). Fehlt es danach noch, setzt der Server es ein, wenn es lesbar ist (getippt_einsetzen()).
 */
function zuordnung_getippt_fehlt(array $w, string $idee, string $prompt): array
{
    return array_values(array_map(fn($f) => 'EINGABEN: selbst getippt „' . $f['text'] . '“ fehlt',
        array_filter(getippt_fehlende($w, $idee, $prompt), fn($f) => $f['hart'])));
}

/**
 * Befund und Anlass für die Nachfrage (Entscheidung nichts-geht-verloren): Selbst Getipptes ist nur zum Teil im Prompt, ohne dass eine Zahl,
 * ein Termin oder zwei Wörter fehlen, oder die erste Eingabe verliert das (getippt_fehlende()).
 */
function zuordnung_getippt_teil(array $w, string $idee, string $prompt): array
{
    return array_values(array_map(fn($f) => 'EINGABEN: selbst getippt „' . $f['text'] . '“ nur zum Teil im Prompt (ohne „' . implode('“, „', $f['fehlt']) . '“)',
        array_filter(getippt_fehlende($w, $idee, $prompt), fn($f) => !$f['hart'])));
}

/**
 * Befund und Anlass für die Nachfrage (Entscheidung nichts-geht-verloren): In einem getippten Teilsatz, der sonst im Prompt steht, fehlt ein einzelnes Wort mit
 * Inhalt, auch ein Name („powerpoint“, „zu dritt“, „prof berger“). Was getippt_fehlende() schon meldet, steht hier nicht noch einmal;
 * Überholtes (Korrektur) und englisch Getipptes zählen nicht, ein Kürzel meldet schon zuordnung_verschwunden().
 */
function zuordnung_getippt_wort(array $w, string $idee, string $prompt): array
{
    $texte = getippt_texte($w, $idee);
    $p = getippt_vergleich($w, $idee, $prompt);
    $schon = mb_strtolower(implode(' ', zuordnung_verschwunden($w, $idee, $prompt)));
    $aus = [];
    foreach ($texte === [] ? [] : getippt_ueberholt(getippt_teile($texte, $p), $texte) as $k) {
        $offen = array_filter($k['offen'], fn($x) => !str_contains($schon, '„' . $x . '“'));
        $t = trim(mb_substr($texte[$k['text']][1], $k['von'], $k['bis'] - $k['von']), " \t,;:.-–");
        if ($k['stand'] === 'da' && $offen !== [] && ($k['fehlt'] !== [] || $k['name'])) {
            $aus[] = 'EINGABEN: aus „' . $t . '“ ist nicht im Prompt: ' . implode(', ', array_unique($offen));
        }
    }
    return array_values(array_unique($aus));
}

/**
 * Der Rückfall nach der Nachfrage (Entscheidung nichts-geht-verloren): Was die Person getippt hat, hart fehlt und lesbar ist (getippt_fehlende() 'hart' und
 * 'zitat'), setzt der Server wortgleich als Zitat in einen ganzen Satz (SATZ_SELBST_GESCHRIEBEN), je Baustein einen, in den Baustein des
 * Schritts (GETIPPT_BAUSTEIN, sonst HINTERGRUND; ein Termin ohne Menge in den HINTERGRUND); in PASST WENN vor den Prüfsatz. Kein Satz der KI wird umgeschrieben, die Bausteine
 * bleiben, wie sie sind. Ergebnis: [Prompt, eingesetzte Texte].
 */
function getippt_einsetzen_mit(string $prompt, array $w, string $idee, ?string $beleg = null): array
{
    $rein = array_values(array_filter(getippt_fehlende($w, $idee, $beleg ?? $prompt), fn($f) => $f['hart'] && $f['zitat']));
    if ($rein === []) {
        return [$prompt, []];
    }
    $teile = prompt_zerlegen($prompt);
    $je = [];
    foreach ($rein as $f) {
        $je[$f['baustein']][] = '„' . strtr($f['text'], ['„' => "'", '“' => "'", '”' => "'", '"' => "'", '[' => '(', ']' => ')']) . '“';
    }
    foreach ($je as $name => $zitate) {
        if (!isset($teile[$name])) {
            $name = 'HINTERGRUND';
        }
        $liste = count($zitate) > 1 ? implode(', ', array_slice($zitate, 0, -1)) . ' und ' . end($zitate) : $zitate[0];
        $satz = str_replace('{zitate}', $liste, SATZ_SELBST_GESCHRIEBEN);
        $alt = trim((string)($teile[$name] ?? ''));
        if ($name === 'PASST WENN' && str_ends_with($alt, FIXSATZ_PRUEFEN)) {
            $teile[$name] = trim(trim(substr($alt, 0, -strlen(FIXSATZ_PRUEFEN))) . ' ' . $satz . ' ' . FIXSATZ_PRUEFEN);
        } else {
            $teile[$name] = trim($alt . ' ' . $satz);
        }
    }
    return [prompt_text($teile), array_column($rein, 'text')];
}

/** Der Prompt mit dem Rückfall (getippt_einsetzen_mit()). */
function getippt_einsetzen(string $prompt, array $w, string $idee): string
{
    return getippt_einsetzen_mit($prompt, $w, $idee)[0];
}
