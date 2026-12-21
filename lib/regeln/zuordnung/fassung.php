<?php
// Zuordnung: Nebensätze, Belege und der Prompt aus der Zuordnung.

declare(strict_types=1);

/**
 * Ein Prüfpunkt als Nebensatz ohne „dass“ (klein am Anfang, ohne Schlusszeichen: „die Preise unter 15 Euro liegen“) wird ein ganzer
 * Satz, nur wo das Umstellen sicher ist: Artikel und Hauptwort am Anfang, genau ein Zeitwort am Ende, kein
 * Komma und kein Bindewort davor (sonst stünden zwei Zeitwörter oder ein Nebensatz falsch) und kein abtrennbares Zeitwort („anfängt“).
 * Dann kommt das Zeitwort hinter das Hauptwort („die Preise liegen unter 15 Euro.“). Sonst bleibt der Punkt, wie er ist, und
 * passt_nebensatz() meldet ihn als Befund für die eine Nachfrage. Nur Umstellen, kein neues Wort.
 */
function passt_hauptsatz(string $x): string
{
    if (passt_nebensatz($x) && muster_match('/^((?:der|die|das|jede[mnrs]?|alle|eine?)\s+(?:\p{Ll}+\s+)?\p{Lu}[\p{L}-]*)\s+(.+)\s+(\p{Ll}+)$/u', $x, $m)
        && !muster_match('/[;:]|(?<!\d),|,(?!\d)|\s(?:aber|sondern|weil|dass|wenn|ob|damit|als)\s|(?<!\d)\s(?:und|oder|sowie)\s(?!\d)/u', $x)
        && !muster_match('/^' . PASST_TRENNBAR . '\p{L}{3,}$/u', $m[3])) {
        return "{$m[1]} {$m[3]} {$m[2]}.";
    }
    return $x;
}

// Vorsilben abtrennbarer Zeitwörter: Am Satzende stehen sie zusammen („anfängt“), im Hauptsatz getrennt („fängt … an“)
const PASST_TRENNBAR = '(?:ab|an|auf|aus|bei|dar|ein|fest|her|hin|los|mit|nach|vor|weg|zu|zurück|zusammen)';

/** Ist ein Prüfpunkt ein Nebensatz ohne „dass“: klein am Anfang, ohne Schlusszeichen, ab drei Wörtern, nicht mit einem Fürwort am Anfang („es gibt …“)? */
function passt_nebensatz(string $x): bool
{
    return muster_match('/^\p{Ll}+(?=\s)/u', $x) === 1 && !muster_match('/[.!?]$/u', $x) && muster_match_all('/\p{L}+/u', $x) >= 3
        && !muster_match('/^(?:es|man|ich|du|er|sie|wir|ihr)\s/u', $x);
}

/** Befund für die eine Nachfrage: ein Prüfpunkt, der nach passt_hauptsatz() noch ein Nebensatz ohne „dass“ ist. */
function zuordnung_passt_nebensatz(array $z): array
{
    return array_values(array_map(fn($p) => 'PASST WENN: Prüfpunkt ist kein ganzer Satz („' . $p . '“)', array_filter((array)($z['passt_wenn'] ?? []), 'passt_nebensatz')));
}

/**
 * Die Anzahlen der Mengen, die die Eingaben aufzählen, als Ziffern: die Zahl der gewählten Inhalte und der Stoff-Einträge der
 * Zuordnung, dazu je Eingabe, die nur eine Aufzählung ist (mindestens drei Glieder
 * mit höchstens drei Wörtern: „Kleidung, Schuhe und Bücher“), die Zahl ihrer Glieder. Zwei Glieder („Erklärung und Übungen“) stehen
 * in fast jeder Eingabe; als Anzahl gälte die 2 dann nie als neu. So eine Anzahl ist nie eine neue Zahl
 * („die drei Bereiche“), in jeder Zahlprüfung gleich.
 */
function zuordnung_anzahlen(array $z, array $w): array
{
    $aus = [count($z['stoff'] ?? [])];
    $aus[] = count((array)($w['inhalte'] ?? []));
    foreach (zuordnung_eingaben($w) as $e) {
        $saetze = text_saetze($e);
        $glieder = count($saetze) === 1 ? text_satzteile($saetze[0]) : [];
        if (count($glieder) >= 3 && array_filter($glieder, fn($g) => muster_match_all('/[\p{L}\d]+/u', $g) > 3) === []) {
            $aus[] = count($glieder);
        }
    }
    return array_values(array_unique(array_map('strval', array_filter($aus, fn($n) => $n > 0))));
}

/** Alle frei formulierten Texte einer Zuordnung als ein Text, je Feld und Eintrag eine Zeile (ein Eintrag endet wie ein Satz). */
function zuordnung_text(array $z): string
{
    return implode("\n", [$z['aufgabe'], $z['wozu'], $z['lage'], ...(array)($z['offen'] ?? []), ...(array)($z['fehlt'] ?? []), ...$z['stoff'], $z['form'], ...$z['passt_wenn'], (string)($z['erst_fragen'] ?? '')]);
}

/**
 * Der Prompt als Beleg, dass etwas der Person dasteht: ohne die Sätze in fehlt (Entscheidung wirkung-messen) und ohne
 * das Fachwissen der KI (Entscheidungen klassenwahl-und-lehrplan, wirkung-messen). Ein Satz in fehlt sagt, dass etwas
 * fehlt; ein Satz im Fachwissen ist Sachwissen der KI, von der Prüfung auf Erfundenes ausgenommen und darum auch kein Beleg für etwas
 * der Person. Beide belegen weder Getipptes noch ein Stichwort, eine Zahl, eine Sprache oder ein Eckdatum, auch mit denselben Wörtern.
 */
function zuordnung_beleg(array $w, array $z): string
{
    return zuordnung_prompt($w, ['fehlt' => [], 'fachwissen' => ''] + $z);
}

/**
 * Der fertige Prompt aus einer Zuordnung: Bausteine in fester Reihenfolge, feste Sätze vom Server. In PASST WENN stehen zuerst die
 * angetippten Prüfpunkte, wörtlich vom Server (Entscheidung eckdaten-und-form), dann die der Zuordnung ($z['passt_wenn'], nur Getipptes).
 */
function zuordnung_prompt(array $w, array $z): string
{
    $w = passt_weg_anwenden($w, $z); // ohne die angetippten Punkte, die die Zuordnung weglässt (Entscheidung passt-wenn)
    $z['passt_wenn'] = [...passt_angetippt($w), ...(array)($z['passt_wenn'] ?? [])];
    return prompt_text(prompt_absaetze($w, $z));
}
