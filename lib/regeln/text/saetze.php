<?php
// Gemeinsame Begriffe: Satz und Satzteil.

declare(strict_types=1);

// Jede Prüfung zerlegt mit diesen Funktionen, keine mit einer eigenen Zerlegung: Satz (text_saetze()), Einheit (text_einheiten()),
// Satzteil (text_satzteile()), Zahl (zahl_wert(), zuordnung_zahlen(), zuordnung_zahlen_da()), Grenze samt Sache (grenz_treffer()),
// Verteilung (zuordnung_verteilt()), Gesprächsrest (GESPRAECHSREST, zuordnung_ohne_gespraech()).

// Abkürzungen, nach deren Punkt kein Satz endet („ca. 10 Minuten“, „bzw. am Ende“); dazu jeder einzelne Buchstabe („z. B.“) und
// jede Ordnungszahl („6. Schulstufe“)
const SATZ_KUERZEL = 'ca|bzw|usw|etc|evtl|ggf|inkl|exkl|max|min|mind|vgl|bsp|bspw|nr|zb|dh|ua|uvm|sog|zt|abs|abb|kap|std|sek|mio|mrd|jh|jhd|vs|tel|str';

// Ordnungszahl: Ziffer mit Punkt direkt vor einem Wort („2. kapitel“, „4. Klasse“); sie ist keine Menge
const ZAHL_ORDNUNG = '(?<![\p{L}\d.,])(\d{1,3})\.(?!\d)(?=\s*\p{L})';

/** Die Sätze eines Texts: Satzende ist [.!?] mit Leerraum danach oder ein Zeilenwechsel, nicht nach einer Abkürzung oder Ordnungszahl. */
function text_saetze(string $t): array
{
    $aus = [];
    foreach (muster_split('/\n+/u', trim($t)) ?: [] as $zeile) {
        $satz = '';
        foreach (muster_split('/(?<=[.!?])\s+/u', trim($zeile)) ?: [] as $stueck) {
            $satz = $satz === '' ? $stueck : "$satz $stueck";
            if (!muster_match('/(?:(?<![\p{L}\d])\d{1,3}|(?<![\p{L}\d])\p{L}|(?<![\p{L}\d])(?:' . SATZ_KUERZEL . '))\.$/iu', $stueck)) {
                $aus[] = $satz;
                $satz = '';
            }
        }
        $aus[] = $satz;
    }
    return array_values(array_filter($aus, fn($s) => trim($s) !== ''));
}

/**
 * Die Satzteile eines Satzes (text_saetze()): Satzzeichen trennen (Komma und Schrägstrich nicht zwischen Ziffern: „3,5“, „3/4“; ein
 * Punkt im Satz gehört zu einer Abkürzung, Ordnungs- oder Dezimalzahl und trennt nicht),
 * „+“ und „&“ wie ein Komma, und ein Bindewort (und, oder, sowie, aber, sondern), außer es verbindet zwei Zahlen („3 und 6 Übungen“,
 * „zwischen 3 und 5 Minuten“) oder folgt auf einen Ergänzungsstrich: „Vor- und Nachteile“, „Pro- oder Contra-Argumente“ sind eine
 * Sache, das Glied mit Strich gehört zum Wort danach (S5-UEBERSEHEN). $mit_trenner: je Satzteil [Text, Trenner davor] ('' am Satzanfang, „,“, „und“ …).
 */
function text_satzteile(string $satz, bool $mit_trenner = false): array
{
    $teile = muster_split('/([;:!?()+&\n]|(?<!\d),|,(?!\d)|(?<!\d)\/|\/(?!\d)|\s(?:aber|sondern)\s|(?<![\d-])\s(?:und|oder|sowie)\s|(?<!\p{L}-)\s(?:und|oder|sowie)\s(?!\d))/iu', $satz, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    $aus = [];
    $trenner = '';
    foreach ($teile as $i => $t) {
        if ($i % 2 === 1) {
            $trenner = mb_strtolower(trim($t));
        } elseif (trim($t) !== '') {
            $aus[] = $mit_trenner ? [trim($t), $trenner] : trim($t);
        }
    }
    return $aus;
}

// Verweis auf den Satz davor: Ein Satz, der mit einem Pronominaladverb („Dabei“, „Dazu“, „Danach“), einem Demonstrativ („Diese“, „Solche“),
// einem Fürwort der dritten Person („Sie“, „Es“, „Ihre“) oder einem Anschlusswort („Dann“, „Außerdem“, „Auch“) beginnt, braucht den Satz
// davor. Geschlossene Wortarten, keine Liste von Formulierungen.
const SATZ_VERWEIS = '/^\s*(?:da(?:r)?(?:bei|zu|nach|vor|mit|für|gegen|in|an|auf|aus|um|unter|über|von|durch|neben|hinter|zwischen)|hier(?:bei|zu|für|von|in|mit)|dies\p{L}*|solch\p{L}*|derselbe\p{L}*|dieselbe\p{L}*|dasselbe|er|sie|es|ihm|ihn|ihr|ihnen|ihre\p{L}*|sein|seine\p{L}*|dort|dann|anschließend|außerdem|zudem|ebenso|ebenfalls|auch|sonst|stattdessen)(?!\p{L})/iu';

/** Verweist ein Satz auf den Satz davor (SATZ_VERWEIS an seinem Anfang)? */
function satz_verweist(string $satz): bool
{
    return muster_match(SATZ_VERWEIS, $satz) === 1;
}

/**
 * Darf der Satz mit dem Schlüssel $i aus $saetze (Schlüssel in der Reihenfolge des Texts, Lücken erlaubt) gestrichen werden, ohne dass
 * ein anderer Satz seinen Bezug verliert? Ja, wenn der nächste noch vorhandene Satz nicht auf ihn verweist (satz_verweist()). Die eine
 * Regel für jedes Streichen ganzer Sätze (Entscheidung eckdaten-und-form).
 */
function satz_streichbar(array $saetze, int|string $i): bool
{
    $nach = false;
    foreach ($saetze as $k => $satz) {
        if ($nach) {
            return !satz_verweist((string)$satz);
        }
        $nach = $k === $i;
    }
    return true;
}

/** Der Wert eines Worts als Zahl: Ziffern ganz, ein Zahlwort als Ziffer („zehn“ = „10“), sonst null; ein Artikel ist nie eine Zahl. */
function zahl_wert(string $w): ?string
{
    $w = mb_strtolower($w);
    if (muster_match('/^\d/u', $w)) {
        return $w;
    }
    return isset(ZAHLWOERTER[$w]) && !muster_match('/^(?:' . ZUORDNUNG_ARTIKEL . ')$/u', $w) ? (string)ZAHLWOERTER[$w] : null;
}

/**
 * Hat ein Satz Großschreibung, an der man Hauptwörter erkennt? Ja, wenn ein Wort mitten im Satz groß beginnt und der Satz nicht
 * großteils aus Großbuchstaben besteht. Klein getippte Eingaben („ansprechpartner noch nicht“) haben keine.
 */
function satz_mit_grossschreibung(string $satz): bool
{
    return muster_match('/[^.!?:\s]\s+\p{Lu}\p{Ll}/u', $satz) === 1 && muster_match_all('/\p{Lu}/u', $satz) <= muster_match_all('/\p{Ll}/u', $satz);
}
