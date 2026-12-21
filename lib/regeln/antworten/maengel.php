<?php
// Antworten der KI: Mängel im Inhalt.

declare(strict_types=1);

// Wörter, die ein satz zusätzlich zum knopf enthalten darf: Füllwörter und die Tätigkeitswörter am Satzanfang.
const SATZ_ERLAUBT = ['ich', 'mir', 'mich', 'mein', 'meine', 'meinen', 'meinem', 'meiner', 'damit', 'dazu', 'will', 'möchte',
    'soll', 'sollen', 'sind', 'ist', 'hat', 'haben', 'wird', 'werden', 'kann', 'eine', 'einen', 'einem', 'einer', 'eines',
    'der', 'die', 'das', 'den', 'dem', 'des', 'und', 'oder', 'mit', 'für', 'von', 'zum', 'zur', 'auf', 'aus', 'bei', 'nach',
    'über', 'unter', 'vor', 'als', 'wie', 'auch', 'nur', 'jede', 'jeder', 'jedes', 'alle', 'allen', 'antwort', 'dass', 'diese',
    'dieser', 'dieses', 'bitte', 'erstell', 'erstelle', 'erklär', 'erkläre', 'schreib', 'schreibe', 'gib', 'mach', 'mache',
    'hilf', 'prüf', 'prüfe', 'korrigier', 'zeig', 'zeige', 'fass', 'zusammen', 'übersetz', 'stell', 'such', 'halte', 'brauche',
    'nutze', 'lerne', 'übe', 'üben', 'steht', 'stehen', 'gibt', 'kommt', 'kommen', 'darin', 'dabei', 'immer', 'genau'];

// Ein Dateiformat in einem FORM-Vorschlag („Als PDF zum Ausdrucken“, „als Word-Datei“)
const FORM_DATEIFORMAT = '(?<!\p{L})(?:pdf|word|docx?|powerpoint|pptx?|excel|xlsx?|datei\p{L}*)(?!\p{L})|\p{L}+-?datei(?!\p{L})';

/** Die Wörter eines Texts ab vier Zeichen, klein. */
function vorschlag_woerter(string $t): array
{
    return array_filter(muster_split('/[^\p{L}\p{N}]+/u', mb_strtolower($t)) ?: [], fn($w) => mb_strlen($w) >= 4);
}

/** Wortanfänge (fünf Zeichen) als Schlüssel. */
function vorschlag_staemme(array $woerter): array
{
    return array_flip(array_map(fn($w) => mb_substr($w, 0, 5), $woerter));
}

/** Warum ein Inhalte-Knopf ein Platzhalter ist, als Ende der Meldung; leer, wenn er einen Stoff nennt. */
function inhalte_mangel(string $knopf, string $kontext): string
{
    if (inhalte_platzhalter($knopf, $kontext) || angabe_verweis($knopf)) {
        return ' ohne Angabe';
    }
    if (($x = schulfach_erfunden($knopf, $kontext)) !== []) {
        return ': fremdes Fach (' . implode(', ', $x) . ')';
    }
    if (inhalte_oberbegriff($knopf, $kontext)) {
        return ': Oberbegriff statt Kernstoff';
    }
    return inhalte_sorte($knopf, $kontext) ? ': Sorte von Stoff statt Stoff' : '';
}

/**
 * Mängel des Vorschlags Nummer $nr im Feld $feld. $erlaubt: Wortanfänge, die der Satz zusätzlich zum Knopf haben darf;
 * $formate zählt die FORM-Vorschläge, die ein Dateiformat sind.
 */
function vorschlag_maengel(string $feld, int $nr, array $v, string $kontext, string $vorlage, array $erlaubt, int &$formate): array
{
    $m = [];
    if (code_rest($v['knopf'] . ' ' . $v['satz'])) { // was code_reste_saeubern() nicht schneiden konnte: Knopf fällt weg
        return ["$feld $nr: Code-Rest im Knopftext"];
    }
    $knopf = vorschlag_staemme(vorschlag_woerter($v['knopf']));
    $mehr = array_values(array_filter(vorschlag_woerter($v['satz']), fn($w) => !isset(($knopf + $erlaubt)[mb_substr($w, 0, 5)])));
    if ($mehr !== []) {
        $m[] = "$feld " . $nr . ': satz mehr als knopf (' . implode(', ', $mehr) . ')';
    }
    if ($feld === 'passt_wenn' && muster_match('/' . MUSTER_WEICH . '/iu', $v['knopf'] . ' ' . $v['satz'])) {
        $m[] = "passt_wenn " . $nr . ': nicht mit Ja oder Nein prüfbar';
    }
    // ein angetippter Punkt steht wörtlich im Prompt (Entscheidung eckdaten-und-form): keine Anrede der Person, kein Grenzwort ohne Vorlage
    if ($feld === 'passt_wenn' && ($grund = passt_vorschlag_bruch($v['knopf'] . ' ' . $v['satz'], $vorlage)) !== '') {
        $m[] = "passt_wenn " . $nr . ": kein Prompt-Satz: $grund";
    }
    // Baustein-Konzept: ein Vorschlag trägt nur, was in seinen Baustein gehört (AUFGABE ohne Menge, Länge, Stil, Lösungen)
    foreach (konzept_funde($v['knopf'] . '. ' . $v['satz'], $feld) as $x) {
        $m[] = "$feld " . $nr . ': Konzept: ' . $x['art'] . ' gehört in ' . KONZEPT_NAME[$x['nach']] . ' (' . $x['stueck'] . ')';
        break;
    }
    if ($feld === 'inhalte' && ($x = inhalte_mangel($v['knopf'], $kontext)) !== '') {
        $m[] = "inhalte $nr: Platzhalter$x";
    }
    // höchstens ein FORM-Vorschlag ist ein Dateiformat (Entscheidung ablauf): drei Formate sind keine Wahl zum Inhalt
    if ($feld === 'form' && muster_match('/' . FORM_DATEIFORMAT . '/iu', $v['knopf'] . ' ' . $v['satz']) && ++$formate > 1) {
        $m[] = "form " . $nr . ': zweites Dateiformat';
    }
    if (in_array($feld, ['form', 'passt_wenn'], true) && !muster_match('/' . MUSTER_MATHE . '/iu', $kontext) && muster_match('/rechenweg/iu', $v['knopf'] . ' ' . $v['satz'])) {
        $m[] = "$feld " . $nr . ': Rechenweg, obwohl nicht gerechnet wird';
    }
    if (($w = vorschlag_zahl_widerspruch($v['knopf'] . '. ' . $v['satz'], $kontext)) !== '') {
        $m[] = "$feld " . $nr . ": Zahl widerspricht der Eingabe ($w)";
    }
    // wobei die Person Hilfe braucht, ist ihre Lage: kein Termin oder Anlass, den sie nicht genannt hat (wie hintergrund_satz),
    // kein Verweis auf etwas, das die KI nie sieht
    if ($feld === 'haengt' && ($x = hintergrund_erfunden($v['knopf'] . ' ' . $v['satz'], $kontext)) !== []) {
        $m[] = "haengt " . $nr . ': erfundene Angabe (' . implode(', ', $x) . ')';
    } elseif ($feld === 'haengt' && angabe_verweis($v['knopf'])) {
        $m[] = "haengt " . $nr . ': Verweis ohne Inhalt';
    }
    // WOZU hat zwei Teile (prompts/system-prompt.txt): Jeder Vorschlag nennt neben dem Anlass, was die Person damit erreichen will
    if ($feld === 'wozu' && muster_match('/' . WOZU_ZIEL . '/iu', $v['knopf'] . ' ' . $v['satz']) !== 1) {
        $m[] = 'wozu ' . $nr . ': nur Anlass, kein Ziel (was die Person damit erreichen will)';
    }
    return $m;
}

/** Mängel der AUFGABE-Vorschläge als Ganzes: am Anliegen vorbei (Entscheidung ablauf). */
function aufgabe_maengel(array $aufgabe, string $kontext): array
{
    $m = [];
    $av = $aufgabe['vorschlaege'];
    $texte = array_map(fn($v) => mb_strtolower($v['knopf'] . ' ' . $v['satz']), $av);
    if (muster_match('/' . AUFGABE_SELBST . '/iu', $kontext) && array_filter($texte, fn($t) => !muster_match('/' . AUFGABE_FERTIGTEXT . '/iu', $t)) === []) {
        $m[] = 'aufgabe: alle Vorschläge liefern den fertigen Text, die Person will selbst schreiben';
    } elseif (array_filter($av, fn($v) => aufgabe_passend($v, $kontext)) === []) {
        $m[] = 'aufgabe: kein Vorschlag folgt der Art der Idee (' . implode(', ', aufgabe_arten($kontext)) . ')';
    }
    $k = mb_strtolower($kontext);
    // eine eindeutige Idee mit genau einem Vorschlag (Entscheidung fragen) bekommt das Ergebnis, das sie nennt; die Wahl unter drei braucht es dort nicht
    if (aufgabe_fest($aufgabe) === null && muster_match('/(?<!\p{L})(?:lern\p{L}*|wiederhol\p{L}*)(?!\p{L})/u', $k)
        && !muster_match('/(?<!\p{L})(?:' . LERNEN_ANDERE_ART . ')(?!\p{L})/u', $k)
        && array_filter($texte, fn($t) => muster_match('/(?<!\p{L})(?:' . LERNEN_UEBUNG . ')(?!\p{L})/u', $t) === 1) === []) {
        $m[] = 'aufgabe: kein Vorschlag ist eine Übungsform';
    }
    return $m;
}

function antwort_maengel_ungefangen(array $a, array $schema, string $kontext, ?string $vorlage = null): array
{
    $erlaubt = vorschlag_staemme([...SATZ_ERLAUBT, ...vorschlag_woerter($kontext)]);
    $formate = 0;
    $m = [];
    foreach ($schema['required'] as $feld) {
        if (!is_array($a[$feld] ?? null) || !isset($a[$feld]['vorschlaege'])) {
            continue;
        }
        foreach ($a[$feld]['vorschlaege'] as $i => $v) {
            array_push($m, ...vorschlag_maengel($feld, $i + 1, $v, $kontext, $vorlage ?? $kontext, $erlaubt, $formate));
        }
    }
    // PASST WENN prüft, ob das Ergebnis hilft (Entscheidung fragen): kein Vorschlag wiederholt nur eine Zahl aus FORM oder den Eckdaten, keine zwei
    // prüfen dasselbe, und wer gesagt hat, wobei er Hilfe braucht, bekommt mindestens einen Punkt dazu
    if (in_array('passt_wenn', $schema['required'], true)) {
        $pv = (array)($a['passt_wenn']['vorschlaege'] ?? []);
        array_push($m, ...passt_zahl_doppelt_maengel($pv, $vorlage ?? $kontext, $kontext), ...passt_doppelt_maengel($pv), ...passt_hilfe_maengel($pv, $kontext), ...passt_form_doppelt_maengel($pv, $vorlage ?? $kontext, $kontext));
    }
    if (is_string($a['hintergrund_satz'] ?? null) && muster_match('/' . KONZEPT_WUNSCH . '/iu', $a['hintergrund_satz'])) {
        $m[] = 'hintergrund_satz: Konzept: Wunsch nach dem Ergebnis gehört nicht in den HINTERGRUND';
    }
    // PASST WENN prüft vor allem Inhalt (Entscheidung passt-wenn): mindestens zwei Vorschläge prüfen je eine gewählte oder gesagte Sache
    if (in_array('passt_wenn', $schema['required'], true)) {
        array_push($m, ...passt_inhalt_maengel((array)($a['passt_wenn']['vorschlaege'] ?? []), $kontext));
    }
    // AUFGABE am Anliegen vorbei (Entscheidung ablauf): wer selbst schreiben oder Hilfe beim Schreiben will, bekommt nicht nur fertige
    // Texte; wer lernt, bekommt mindestens eine Übungsform
    if (in_array('aufgabe', $schema['required'], true) && ($a['aufgabe']['vorschlaege'] ?? []) !== []) {
        array_push($m, ...aufgabe_maengel($a['aufgabe'], $kontext));
    }
    // Eckdaten-Fragen, die die Seite nicht zeigen kann (Entscheidung wirkung-messen): Sie fielen sonst
    // still weg (eckdaten_seite()), und ihr Wert würde nie gefragt. Gemeldet, damit die eine Nachfrage sie ersetzt.
    if (isset($schema['properties']['aufgabe'])) {
        foreach ((array)($a['aufgabe']['vorschlaege'] ?? []) as $i => $v) {
            foreach (eckdaten_verworfen(is_array($v) ? ($v['eckdaten'] ?? null) : null) as $x) {
                $m[] = 'aufgabe ' . ($i + 1) . ": Eckdaten: $x";
            }
        }
    }
    if (isset($schema['properties']['luecke'])) {
        foreach (eckdaten_verworfen($a['eckdaten'] ?? null) as $x) {
            $m[] = "eckdaten: $x";
        }
    }
    return $m;
}

/**
 * Die Eckdaten-Fragen der KI, die eckdaten_seite() verwirft, weil die Seite sie nicht tragen kann (Entscheidung wirkung-messen): mehr
 * als ECKDATEN_FRAGEN_MAX Fragen, wenn eine davor nicht gezeigte gültig wäre, eine zweite gültige Frage derselben art (je Art ein Wert,
 * bau_pruefen()) und eine gültige Frage ohne gültige Werte neben einer mit Knöpfen oder hinter einer ohne (das Freifeld gibt es nur
 * ohne jede Reihe und nur für die erste). Je Fund ein Satz für die Nachfrage; die Regel für Werte je Möglichkeit steht im System-Prompt.
 */
function eckdaten_verworfen(mixed $roh): array
{
    $fragen = is_array($roh) && is_array($roh['fragen'] ?? null) && array_is_list($roh['fragen']) ? $roh['fragen'] : [];
    $gueltig = function (mixed $f): string { // die Art einer Frage, die eckdaten_seite() annähme, sonst ''
        $art = is_array($f) && is_string($f['art'] ?? null) ? $f['art'] : '';
        $frage = is_array($f) && is_string($f['frage'] ?? null) ? trim($f['frage']) : '';
        return $frage !== '' && isset(ECKDATEN_ARTEN[$art]) && mb_strlen($frage) <= DEUTEN_MAX_TEXT ? $art : '';
    };
    $aus = array_filter(array_slice($fragen, ECKDATEN_FRAGEN_MAX), fn($f) => $gueltig($f) !== '') !== []
        ? ['mehr als ' . ECKDATEN_FRAGEN_MAX . ' Fragen; höchstens ' . ECKDATEN_FRAGEN_MAX] : [];
    [$arten, $ohne, $mit] = [[], [], false];
    foreach (array_slice($fragen, 0, ECKDATEN_FRAGEN_MAX) as $f) {
        if (($art = $gueltig($f)) === '') {
            continue; // fällt aus anderem Grund weg, wie in eckdaten_seite()
        }
        if (isset($arten[$art])) {
            $aus[] = "zwei Fragen mit art $art; je art höchstens eine Frage";
            continue;
        }
        $arten[$art] = true;
        $frage = trim($f['frage']);
        if (eckdaten_knoepfe($art, $f['werte'] ?? null, $frage, eckdaten_bezug($art, $f['bezug'] ?? '')) === []) {
            $ohne[] = $frage;
        } else {
            $mit = true;
        }
    }
    // eine Frage ohne gültige Werte neben einer mit Knöpfen: Die Seite zeigt das Freifeld nur ohne jede Reihe (eckdaten_seite())
    foreach ($mit ? $ohne : array_slice($ohne, 1) as $frage) { // ohne jede Reihe zeigt die Seite nur die erste im Freifeld
        $aus[] = "Frage „{$frage}“ ohne gültige werte (" . implode(' oder ', ECKDATEN_WERTE) . ' Werte, aufsteigend, verschieden, Einheit passend zur art)';
    }
    return $aus;
}
