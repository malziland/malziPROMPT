<?php
// Wissen der simulierten Person (Entscheidung wirkung-messen, Messkette): Die Person kennt alles, wogegen bewertet wird.
// Die Bewerter urteilen gegen 'ergebnis' und 'muss' aus dem Fallsatz (tests/faelle/testfaelle40.php). Steht dort etwas, das der Steckbrief
// nicht sagt, könnte die Person es nie äußern und würde von Lauf zu Lauf anders wählen. person_steckbrief() hängt darum genau das,
// was im Steckbrief fehlt, als Satz „Was du am Ende haben willst: …“ bzw. „Dabei ist dir wichtig: …“ an den Steckbrief, vor den
// Absatz „MATERIAL:“. Fälle ohne 'ergebnis' und 'muss' (ältere Sätze) bleiben unverändert.
// „Fehlt“ heißt: Ein Inhaltswort (Stamm, vier Buchstaben und mehr) oder eine Zahl des Punkts kommt im Steckbrief nicht vor.
// Im Zweifel wird angehängt; ein doppelter Hinweis schadet weniger als ein Maßstab, den die Person nicht kennt.
// Gebraucht von tests/lauf.php (jugend_system(), über person_rolle()) und von Auswertungen (Steckbrief der Bewertungsbögen;
// Rückfragen über person_rolle()).

declare(strict_types=1);

const PERSON_WISSEN_ERGEBNIS = 'Was du am Ende haben willst: ';
const PERSON_WISSEN_MUSS = 'Dabei ist dir wichtig: ';
const PERSON_WISSEN_FUELLWOERTER = ['nicht', 'nichts', 'dabei', 'damit', 'eigene', 'eigener', 'eigenen', 'oder', 'auch', 'kein', 'keine',
    'einen', 'eine', 'einer', 'eines', 'nur', 'mit', 'ohne', 'für', 'aus', 'dem', 'den', 'der', 'die', 'das', 'und', 'zum', 'zur', 'von',
    'bis', 'pro', 'je', 'etwa', 'also', 'sondern', 'statt', 'nach', 'vor', 'über', 'unter', 'beim', 'ganz', 'alle', 'allen', 'jede',
    'jeden', 'jeder', 'jedes', 'mehr', 'gegen', 'kann', 'können', 'soll', 'sollen', 'wird', 'werden', 'sind', 'dazu', 'dass'];

/** Stämme der Inhaltswörter (klein, höchstens 5 Zeichen) und alle Zahlen eines Texts. */
function person_wissen_marken(string $text): array
{
    $t = mb_strtolower($text);
    preg_match_all('/\d+(?:[.,]\d+)?/u', $t, $z);
    preg_match_all('/\p{L}+/u', $t, $w);
    $staemme = [];
    foreach ($w[0] as $wort) {
        if (mb_strlen($wort) < 4 || in_array($wort, PERSON_WISSEN_FUELLWOERTER, true)) continue;
        $staemme[] = mb_substr($wort, 0, 5);
    }
    return ['zahlen' => array_values(array_unique($z[0])), 'staemme' => array_values(array_unique($staemme))];
}

/** true, wenn jedes Inhaltswort und jede Zahl von $punkt im Text $wissen vorkommt. */
function person_weiss(string $wissen, string $punkt): bool
{
    $w = mb_strtolower($wissen);
    $m = person_wissen_marken($punkt);
    foreach ($m['zahlen'] as $z) { if (!preg_match('/(?<![\d.,])' . preg_quote($z, '/') . '(?![\d])/u', $w)) return false; }
    foreach ($m['staemme'] as $s) { if (!str_contains($w, $s)) return false; }
    return true;
}

/** Was im Steckbrief fehlt: ['ergebnis' => ?string, 'muss' => [Punkt …]]. */
function person_wissen_luecken(array $fall): array
{
    $sb = (string)($fall['steckbrief'] ?? '');
    $erg = trim((string)($fall['ergebnis'] ?? ''));
    $muss = array_values(array_filter(array_map(fn($m) => trim((string)(is_array($m) ? ($m['punkt'] ?? '') : $m)), (array)($fall['muss'] ?? [])), fn($p) => $p !== ''));
    return ['ergebnis' => $erg !== '' && !person_weiss($sb, $erg) ? $erg : null,
        'muss' => array_values(array_filter($muss, fn($p) => !person_weiss($sb, $p)))];
}

/** Steckbrief, den die simulierte Person kennt: der Steckbrief des Falls plus die fehlenden Teile des Bewertungsmaßstabs. */
function person_steckbrief(array $fall): string
{
    $sb = (string)($fall['steckbrief'] ?? '');
    $l = person_wissen_luecken($fall);
    $zusatz = [];
    if ($l['ergebnis'] !== null) $zusatz[] = PERSON_WISSEN_ERGEBNIS . rtrim($l['ergebnis'], '.') . '.';
    if ($l['muss'] !== []) $zusatz[] = PERSON_WISSEN_MUSS . implode('; ', array_map(fn($p) => rtrim($p, '.'), $l['muss'])) . '.';
    if ($zusatz === []) return $sb;
    $teile = explode("\n\nMATERIAL:\n", $sb, 2);
    return rtrim($teile[0]) . ' ' . implode(' ', $zusatz) . (isset($teile[1]) ? "\n\nMATERIAL:\n" . $teile[1] : '');
}

/**
 * Text für die simulierte Person selbst (A10, Entscheidung wirkung-messen): Wer das Wort „Steckbrief“ liest, schreibt es auch
 * („betriebsdaten aus steckbrief“, F27 in w3-basis), und dann verrät der Prompt der Ziel-KI und den Bewertern die Simulation. Darum
 * fällt jede Herkunftsangabe „aus/in/laut dem Steckbrief“ weg; sie sagt der Person nichts, was der Satz ohne sie nicht sagt. Die
 * Bewertungsbögen bekommen weiter person_steckbrief() unverändert, damit die Bewertung gleich bleibt.
 */
function person_neutral(string $t): string
{
    $t = (string)preg_replace('/\s+(?:aus|in|laut|nach)\s+(?:dem|deinem)\s+Steckbrief(?!\p{L})/iu', '', $t);
    return (string)preg_replace('/(?<!\p{L})Steckbrief(?!\p{L})/iu', 'dem, was du weißt', $t); // Rest ohne Herkunftswort: neutral
}

function person_rolle(array $fall): string
{
    return person_neutral(person_steckbrief($fall));
}

// Aufruf von der Kommandozeile (für Auswertungen): php tests/person_wissen.php <satz.php> [--rolle]
//   → JSON {Fallnummer: Steckbrief der Person}; mit --rolle der Text für die simulierte Person (person_rolle())
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    if (($argv[1] ?? '') === '') { fwrite(STDERR, "Aufruf: php tests/person_wissen.php <satz.php> [--rolle]\n"); exit(2); }
    $aus = [];
    $rolle = ($argv[2] ?? '') === '--rolle';
    foreach (require $argv[1] as $nr => $f) { $aus[(string)$nr] = $rolle ? person_rolle($f) : person_steckbrief($f); }
    echo json_encode($aus, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), "\n";
}
