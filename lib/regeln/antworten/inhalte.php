<?php
// Vorschläge für AUFGABE und Inhalte: Verweise, Platzhalter, Oberbegriffe, Sorten.

declare(strict_types=1);

// Ein Verweis auf eine eigene Angabe ohne ihren Inhalt („Ich habe schon ein Thema“, „meine eigenen Notizen“): keine Angabe im Prompt
// Dazu ein Zeigewort auf eine Unterlage ohne eigene Sache („siehe Angabe“, „laut Arbeitsblatt“, „wie im Buch“)
const ANGABE_VERWEIS = '^(?:(?:ich\s+)?(?:habe|hab)?\s*(?:schon|bereits)?\s*(?:(?:ein|eine|einen|meine?[nrs]?)\s+)?(?:eigene[nrs]?\s+)?(?:thema|themen|idee|ideen|notizen|stichpunkte|stichworte|unterlagen|material|materialien|infos|informationen|daten|fakten)(?:\s+(?:dazu|schon|bereits))?'
    . '|(?:siehe|s\.|laut|lt\.|wie\s+(?:im|in\s+der|auf\s+dem|auf\s+der|am))\s+(?:(?:der|die|das|dem|den|meine[mnrs]?|unsere[mnrs]?)\s+)?(?:angabe|arbeitsblatt|blatt|buch|heft|schulbuch|mitschrift|unterlagen?|zettel|foto|bild|anhang|tafel|folie|folien)(?:\s+(?:dazu|oben|unten))?)\s*[.!]?$';

/** Ist ein Text nur ein Verweis auf eine eigene Angabe ohne ihren Inhalt (ANGABE_VERWEIS)? */
function angabe_verweis(string $t): bool
{
    return muster_match('/' . ANGABE_VERWEIS . '/iu', trim($t)) === 1;
}

// AUFGABE (antwort_maengel()): Die Person will selbst schreiben oder Hilfe beim Schreiben; ein Vorschlag liefert den fertigen Text
const AUFGABE_SELBST = '(?<!\p{L})(?:selbst|selber|hilfe\s+(?:beim|bei|für|mit)|hilf\p{L}*\s+(?:mir\s+)?(?:beim|bei|mit)|helf\p{L}*\s+(?:mir\s+)?(?:beim|bei|mit)|unterstütz\p{L}*|tipps?|wie\s+(?:schreib|formulier)\p{L}*\s+ich)(?!\p{L})';
// Art des Ergebnisses, die die Idee selbst nennt (Entscheidung ablauf): Der erste AUFGABE-Vorschlag nimmt eine davon auf
const AUFGABE_ART = [
    'Stichpunkte' => 'stichpunkt\p{L}*|stichwort\p{L}*',
    'Gliederung' => 'gliederung\p{L}*|gliedern',
    'Rückmeldung' => 'feedback|rückmeldung\p{L}*|korrigier\p{L}*|korrektur\p{L}*|verbesser\p{L}*',
    'Lernkarten' => '\p{L}*karte\p{L}*',
    'Abfragen' => 'quiz\p{L}*|abfrag\p{L}*|frag\p{L}*\s+(?:\p{L}+\s+){0,3}?ab',
    'Zusammenfassung' => 'zusammenfass\p{L}*',
    'Plan' => '\p{L}*plan|\p{L}*pläne|planen',
    'Präsentation' => 'präsentation\p{L}*|präsentier\p{L}*|präsi|referat\p{L}*|vortrag\p{L}*|folie\p{L}*|powerpoint|ppt',
    'Übung' => 'übung\p{L}*|übungs\p{L}*|üben',
];

/** Die Arten des Ergebnisses, die ein Text nennt (AUFGABE_ART), als Namen. */
function aufgabe_arten(string $t): array
{
    return array_keys(array_filter(AUFGABE_ART, fn($m) => muster_match('/(?<!\p{L})(?:' . $m . ')(?!\p{L})/iu', $t) === 1));
}

/**
 * Folgt ein AUFGABE-Vorschlag der Idee ($kontext)? Ja, wenn er eine Art des Ergebnisses nennt, die die Idee nennt (aufgabe_arten();
 * nennt sie keine, passt jeder), und – wenn die Person selbst schreiben will oder Hilfe sucht (AUFGABE_SELBST) – keinen fertigen Text liefert.
 */
function aufgabe_passend(array $v, string $kontext): bool
{
    $t = $v['knopf'] . ' ' . $v['satz'];
    $arten = aufgabe_arten($kontext);
    return ($arten === [] || array_intersect($arten, aufgabe_arten($t)) !== [])
        && !(muster_match('/' . AUFGABE_SELBST . '/iu', $kontext) && muster_match('/' . AUFGABE_FERTIGTEXT . '/iu', mb_strtolower($t)));
}
const AUFGABE_FERTIGTEXT = '(?<!\p{L})(?:schreib\p{L}*|verfass\p{L}*|formulier\p{L}*|erstell\p{L}*)\s+(?:mir\s+)?(?:\p{L}+\s+){0,3}?(?:aufsatz|text|brief|e-?mail|mail|bewerbung|anschreiben|lebenslauf|erörterung|bericht|artikel|geschichte|erzählung|kommentar|rede|referat|zusammenfassung|stellungnahme|leserbrief)\p{L}*(?![^.]*(?:gliederung|stichpunkt|stichwort|feedback|rückmeldung|tipps?|ideen|vorschläge|formulierungshilf|verbesser|korrigier|beispielsätze|anfang|einleitung))';

// Allgemeinwörter, die für sich keine Angabe sind („ein Land“, „Themen“, „Daten“), und unbestimmte Beiwörter („bestimmte“,
// „wichtige“, „verschiedene“): Ein INHALTE-Vorschlag nur aus solchen Wörtern ist ein Platzhalter (inhalte_platzhalter()).
const INHALTE_ALLGEMEIN = '(?:thema|themen|land|länder|stadt|städte|region\p{L}*|ort|orte|person\p{L}*|sache\p{L}*|beispiel\p{L}*|bereich\p{L}*|gebiet\p{L}*|aspekt\p{L}*|punkt\p{L}*|inhalt\p{L}*|daten|fakt\p{L}*|information\p{L}*|infos?|detail\p{L}*|begriff\p{L}*|kategorie\p{L}*|ereignis\p{L}*|meinung\p{L}*|gegenstand|ding\p{L}*|stoff|fragen?|texte?|fach|fächer|epoche\p{L}*|teil\p{L}*|sachverhalt\p{L}*)';
// Kategorien statt Inhalt: was nur die Person kennt („Thema der Diplomarbeit“, „Anliegen der Mail“, „Branche des Praktikums“)
const INHALTE_KATEGORIE = '(?:thema|themen|inhalt\p{L}*|fragestellung\p{L}*|forschungsfrage\p{L}*|anliegen|branche\p{L}*|zweck\p{L}*|ziel|ziele|grund|gründe|anlass|unterlagen|angabe\p{L}*|erfahrung\p{L}*|tätigkeit\p{L}*|aufgabenbereich\p{L}*|kenntnis\p{L}*|stärke\p{L}*|details?|infos?|information\p{L}*)';
const INHALTE_UNBESTIMMT = '(?:bestimmt|gewiss|beliebig|ausgewählt|verschieden|divers|einig|mehrer|irgendein|wichtig|weiter|sonstig|ander|relevant|passend|geeignet|typisch|allgemein|wesentlich|zentral|grundlegend|interessant|aktuell|eigen|spezifisch|konkret|benötigt|gewünscht|bisherig|persönlich|genau|nötig|notwendig)(?:e|er|es|en|em)?';

/**
 * Ist ein INHALTE-Vorschlag ein Platzhalter statt einer Angabe? Ja, wenn er außer Artikeln, Verhältnis- und Bindewörtern nur aus
 * Allgemeinwörtern und unbestimmten Beiwörtern besteht („Wichtige Daten“, „Bestimmte Themen“, „Ein Land oder eine Stadt“), oder mit
 * einem unbestimmten Artikel beginnt und auf ein Allgemeinwort endet („Ein englischsprachiges Land“). Was die Person selbst so getippt
 * hat ($kontext: alle Wörter ab vier Buchstaben stehen dort), ist kein Platzhalter. „Wichtige Daten der Römerzeit“ hat eine Angabe.
 * Auch ein Platzhalter (Kategorie statt Inhalt, Entscheidung ablauf): Er beginnt mit einer Kategorie (INHALTE_KATEGORIE), und alles andere ist ein
 * Allgemeinwort oder steht schon in den Eingaben („Thema und Fragestellung der Diplomarbeit“, „Inhalt der Mail“, „Branche des
 * Praktikums“): Den Inhalt kennt nur die Person, ein solcher Knopf landet sonst wörtlich als Angabe im Prompt.
 */
function inhalte_platzhalter(string $knopf, string $kontext): bool
{
    $k = mb_strtolower(trim($knopf, " .!?"));
    muster_match_all('/[\p{L}\d]+/u', $k, $x);
    if ($x[0] === []) {
        return false;
    }
    $lang = array_filter($x[0], fn($w) => mb_strlen($w) >= 4);
    if ($lang !== [] && array_filter($lang, fn($w) => !zuordnung_sache_im_text($w, mb_strtolower($kontext))) === []) {
        return false;
    }
    $leer = '/^(?:' . ZUORDNUNG_ARTIKEL . '|der|die|das|den|dem|des|zu|zum|zur|von|vom|mit|und|oder|aus|über|im|in|für|an|am|auf|bei|mein\p{L}*|dein\p{L}*|' . INHALTE_UNBESTIMMT . '|' . INHALTE_ALLGEMEIN . '|' . INHALTE_KATEGORIE . ')$/u';
    $rest = array_filter($x[0], fn($w) => !muster_match($leer, $w));
    $kategorie = muster_match('/^(?:(?:' . INHALTE_UNBESTIMMT . ')\s+)?' . INHALTE_KATEGORIE . '(?!\p{L})/u', $k) === 1
        && array_filter($rest, fn($w) => mb_strlen($w) < 4 || !zuordnung_sache_im_text($w, mb_strtolower($kontext))) === [];
    return $rest === [] || $kategorie
        || muster_match('/^(?:' . ZUORDNUNG_ARTIKEL . ')\s.*(?<!\p{L})' . INHALTE_ALLGEMEIN . '$/u', $k) === 1;
}

// Oberbegriffe statt Kernstoff (Entscheidung ablauf): „Grundlagen“, „Überblick“, „Wichtige Begriffe“, „Basics“
const INHALTE_OBERBEGRIFF = '(?:grundlage\p{L}*|grundbegriff\p{L}*|grundwissen|basiswissen|basics?|überblick|allgemein\p{L}*|einführung|einleitung|wichtig\p{L}*|wesentlich\p{L}*|zentral\p{L}*|kernthem\p{L}*|hauptthem\p{L}*|zusammenfassung)';

/**
 * Ist ein INHALTE-Vorschlag ein Oberbegriff statt der konkreten Kernstoffe? Ja, wenn er mit einem Oberbegriff beginnt
 * (INHALTE_OBERBEGRIFF: „Grundlagen der Rekursion“, „Wichtige Begriffe“, „Überblick über die Zelle“), außer die Person hat dieses
 * Wort selbst getippt ($kontext). „Rekursive Funktionen mit Rückgabewerten“ ist Kernstoff.
 */
function inhalte_oberbegriff(string $knopf, string $kontext): bool
{
    return muster_match('/^\s*(?:die\s+|der\s+|das\s+|ein\s+|eine\s+)?(' . INHALTE_OBERBEGRIFF . ')(?!\p{L})/iu', $knopf, $x) === 1
        && !zuordnung_sache_im_text(mb_strtolower($x[1]), mb_strtolower($kontext));
}

// Sorten von Stoff (Entscheidung ablauf): Sammelwörter, deren Glieder die KI erst erfinden müsste („Hauptwerke“, „Ereignisse“,
// „Eigenschaften“). Nicht dabei sind Fragestellungen an einen genannten Gegenstand (Ursachen, Folgen, Gründe, Vor- und Nachteile,
// Ablauf, Aufbau, Bedeutung): Sie verlangen eine Erklärung und erfinden keine Einzelheiten, „Ursachen des Ersten Weltkriegs“ bleibt.
const INHALTE_SORTE = '(?:haupt|wichtig\p{L}*\s+|bekannt\p{L}*\s+|berühmt\p{L}*\s+|zentral\p{L}*\s+|typisch\p{L}*\s+|verschieden\p{L}*\s+|einig\p{L}*\s+|ausgewählt\p{L}*\s+)?(?:werke|ereignisse|eigenschaften|merkmale|beispiele|arten|fakten|daten|begriffe|fachbegriffe|regeln|formeln|vokabeln|personen|persönlichkeiten|figuren|typen|bestandteile|stationen|erfindungen|errungenschaften|entdeckungen|sehenswürdigkeiten|schlachten|epochen|kennzahlen|zahlen)';

/**
 * Nennt ein INHALTE-Vorschlag nur die Sorte von Stoff statt den Stoff selbst? Ja, wenn er mit einer Sorte (INHALTE_SORTE, Mehrzahl)
 * beginnt und danach höchstens ein Bezug folgt („des Künstlers“, „von Säuren“, „zur Französischen Revolution“), ohne die Glieder zu
 * nennen (kein Doppelpunkt, keine Klammer, kein „wie“ oder „etwa“). Was die Person selbst so getippt hat, zählt nicht.
 * „Hauptwerke des Künstlers“ und „Wichtige Ereignisse“ sind Sorten, „Mona Lisa und Abendmahl“ und „Hauptwerke: Mona Lisa“ nicht.
 */
function inhalte_sorte(string $knopf, string $kontext): bool
{
    $k = mb_strtolower(trim($knopf, " .!?"));
    muster_match_all('/\p{L}{4,}/u', $k, $x);
    if ($x[0] !== [] && array_filter($x[0], fn($w) => !zuordnung_sache_im_text($w, mb_strtolower($kontext))) === []) {
        return false;
    }
    return muster_match('/^(?:die\s+|der\s+)?' . INHALTE_SORTE . '(?:\s+und\s+' . INHALTE_SORTE . ')?(?:\s+(?:des|der|dem|den|von|vom|zu|zum|zur|im|in|bei|aus|über|für)\s+[^:(]*)?$/u', $k) === 1
        && !muster_match('/(?<!\p{L})(?:wie|etwa|z\.\s*b\.|zum\s+beispiel)(?!\p{L})/u', $k);
}
