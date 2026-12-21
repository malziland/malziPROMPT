<?php
// Art des Ergebnisses (Entscheidung fragen): Welche Fragen passen, entscheidet die Art, nicht der Wortlaut einer Frage.

declare(strict_types=1);

// Was die KI im Feld haengt.art zuerst festlegt. frage: fragt der Schritt überhaupt etwas? anfang: gibt es den Knopf „ganz von vorn“?
// umfang: kann die Person die Menge frei wählen? Bei plan bleibt sie offen: Wer den Termin überspringt, nennt den Zeitraum erst dort.
// Bei nachricht und fertiges fragt die Frage nach der Lage, die im Ergebnis vorkommen muss (Erlebnisse, Personen und Rollen, Umstände),
// nie, wobei die Person Hilfe braucht (Entscheidung fragen); ganz ohne Frage gingen solche Angaben verloren. Bei rueckmeldung und rechnung liegt
// das, worum es geht, bei oder steht in der Aufgabe: Dort bleibt keine Frage.
const ERGEBNIS_ARTEN = [
    'rueckmeldung' => ['frage' => false, 'anfang' => false, 'umfang' => false],
    'entscheidung' => ['frage' => true, 'anfang' => true, 'umfang' => false],
    'ideen' => ['frage' => true, 'anfang' => false, 'umfang' => true],
    'vortrag' => ['frage' => true, 'anfang' => false, 'umfang' => true],
    'plan' => ['frage' => true, 'anfang' => false, 'umfang' => true],
    'material' => ['frage' => true, 'anfang' => false, 'umfang' => true],
    'lernen' => ['frage' => true, 'anfang' => true, 'umfang' => true],
    'nachricht' => ['frage' => true, 'anfang' => false, 'umfang' => false],
    'rechnung' => ['frage' => false, 'anfang' => false, 'umfang' => false],
    'fertiges' => ['frage' => true, 'anfang' => false, 'umfang' => true],
];

/** Streicht aus der Frage zur Person, was zur Art des Ergebnisses nicht passt. Ohne bekannte Art (ältere Antwort) bleibt sie, wie sie ist. */
function frage_nach_art(array $haengt): array
{
    $art = ERGEBNIS_ARTEN[is_string($haengt['art'] ?? null) ? $haengt['art'] : ''] ?? null;
    if ($art === null) {
        return $haengt;
    }
    if (!$art['frage']) {
        $haengt['frage'] = '';
        $haengt['vorschlaege'] = [];
    }
    if (!$art['anfang']) {
        $haengt['anfang'] = '';
    }
    return $haengt;
}

/** Die Art des Ergebnisses aus dem Verlauf (Antwort der KI im Teil „lage“); leer, wenn keine bekannte dasteht. */
function ergebnis_art(array $nachrichten): string
{
    foreach ($nachrichten as $m) {
        $a = ($m['role'] ?? '') === 'assistant' && is_string($m['content'] ?? null) ? json_decode($m['content'], true) : null;
        $art = is_array($a) && is_array($a['haengt'] ?? null) ? ($a['haengt']['art'] ?? '') : '';
        if (is_string($art) && isset(ERGEBNIS_ARTEN[$art])) {
            return $art;
        }
    }
    return '';
}

/** Leert die Frage nach dem Umfang, wenn die Menge bei dieser Art des Ergebnisses aus der Sache folgt (Mail, Rückmeldung, Rechnung). */
function umfang_nach_art(array $a, array $nachrichten): array
{
    $art = ergebnis_art($nachrichten);
    if (is_array($a['umfang'] ?? null) && $art !== '' && !ERGEBNIS_ARTEN[$art]['umfang']) {
        $a['umfang'] = ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false];
    }
    return $a;
}

const FRAGE_BEKANNT = 'bekannt'; // Feld vor jeder Frage (Entscheidung fragen): nur zum Entscheiden, antwort_ergaenzen() nimmt es heraus

/** Zuerst aufschreiben, was schon dasteht, dann fragen: So wiederholt oder widerspricht kein Knopf dem, was die Person gesagt hat. */
function frage_bekannt(string $wozu): array
{
    return [FRAGE_BEKANNT => ['type' => 'string', 'description' => "Vor der Frage ausfüllen, in Stichworten: $wozu Kein Knopf wiederholt davon etwas oder widerspricht ihm. Leer, wenn es nichts gibt."]];
}

/**
 * Nummern der Knöpfe bei „haengt“, die eine Sache nennen, die bei den Inhalten zur Wahl stand und nicht gewählt wurde (Entscheidung fragen):
 * Wer „Mitose und Meiose“ nicht wählt, wird nicht gefragt, ob er sie verwechselt. Beide Fragen entstehen gleichzeitig, darum erst bei der
 * Anzeige. Wörter aus $thema (Idee und AUFGABE) zählen nie als abgewählt: „London Eye“ nicht gewählt sagt nichts über London. Ohne Wahl bei den Inhalten zählt nichts als abgewählt; träfe es alle Knöpfe, bleiben alle. Die Seite rechnet dasselbe
 * (abgewaehlt()); auf dem Server ruft sie niemand, sie hält es für Tests und tests/lauf.php fest.
 */
function abgewaehlte_sachen(array $knoepfe, array $inhalte, array $gewaehlt, string $thema = ''): array
{
    $woerter = function (string $t): array {
        muster_match_all('/\p{L}{3,}/u', mb_strtolower($t), $x);
        return array_values(array_unique(array_map(fn($w) => (string)muster_replace('/(?<=\p{L}{4})(?:en|er|es|e|n|s)$/u', '', $w), $x[0])));
    };
    $da = array_merge($woerter($thema), ...array_map($woerter, array_values($gewaehlt)));
    $aus = [];
    foreach ($knoepfe as $i => $k) {
        foreach ($gewaehlt === [] ? [] : array_diff($inhalte, $gewaehlt) as $x) {
            $neu = array_diff($woerter($x), $da);
            if ($neu !== [] && array_diff($neu, $woerter($k)) === []) {
                $aus[] = $i;
                break;
            }
        }
    }
    return count($aus) < count($knoepfe) ? $aus : [];
}
