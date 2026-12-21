<?php
// Prüft die goldenen Ausgaben der Funktionen (Entscheidung aufbau): Jede Funktion unter lib/ muss zu festgehaltenen Eingaben Byte für Byte dieselbe
// Ausgabe liefern. Eine Funktion ohne Fall braucht einen Grund in ohne-fall.json. Ohne Netz, ohne Schlüssel, ohne Kosten.
// Aufruf: php tests/golden/pruefen.php [--festhalten]   (vorher: python3 -I werkzeuge/paket.py --test)
// --festhalten schreibt zu allen festen Eingaben und zu eingaben-von-hand.jsonl die heutigen Ausgaben neu. Nur bei gewollter Änderung
// des Verhaltens, nie in einem Umbauschritt.

declare(strict_types=1);
require __DIR__ . '/format.php';
require __DIR__ . '/laden.php';
const GOLDEN_DATEI = __DIR__ . '/funktionen.jsonl.gz';

function golden_lesen(): array
{
    return array_map(fn($z) => json_decode($z, true, 512, JSON_THROW_ON_ERROR), explode("\n", trim((string)gzdecode((string)file_get_contents(GOLDEN_DATEI)))));
}

function golden_festhalten(array $faelle, string $intern): void
{
    foreach (file(__DIR__ . '/eingaben-von-hand.jsonl', FILE_IGNORE_NEW_LINES) ?: [] as $z) {
        $faelle[] = json_decode($z, true, 512, JSON_THROW_ON_ERROR);
    }
    $zeilen = [];
    foreach ($faelle as $fall) {
        if (function_exists($fall['f'])) {
            $r = golden_ausfuehren($fall, $intern);
            $e = golden_text($fall['e']);
            $zeilen[$fall['f'] . $e] = "{\"f\":\"{$fall['f']}\",\"e\":$e,\"art\":\"{$r['art']}\",\"a\":{$r['a']},\"ref\":{$r['ref']}}";
        }
    }
    sort($zeilen);
    file_put_contents(GOLDEN_DATEI, gzencode(implode("\n", $zeilen) . "\n", 9));
}

/** Abweichungen je Funktion. */
function golden_fehler(array $faelle, string $intern): array
{
    $falsch = [];
    $kurz = fn(array $w) => mb_strimwidth((string)json_encode($w, JSON_UNESCAPED_UNICODE), 0, 300, '…');
    foreach ($faelle as $nr => $fall) {
        if (!function_exists($fall['f'])) {
            $falsch[$fall['f']][] = 'Funktion fehlt';
            continue;
        }
        $ist = golden_ausfuehren($fall, $intern);
        $soll = ['art' => $fall['art'], 'a' => golden_text($fall['a']), 'ref' => golden_text($fall['ref'])];
        if ($ist !== $soll) {
            $falsch[$fall['f']][] = 'Zeile ' . ($nr + 1) . "\n    soll {$kurz($soll)}\n    ist  {$kurz($ist)}";
        }
    }
    $grund = json_decode((string)file_get_contents(__DIR__ . '/ohne-fall.json'), true, 512, JSON_THROW_ON_ERROR);
    foreach (array_diff(golden_funktionen(), array_column($faelle, 'f'), array_keys($grund)) as $f) {
        $falsch[$f][] = 'weder goldener Fall noch Grund in ohne-fall.json';
    }
    return $falsch;
}

ini_set('memory_limit', '1G'); // alle Fälle auf einmal im Speicher
ini_set('error_log', '/dev/null'); // Fälle mit kaputtem UTF-8 melden die Mustermaschine absichtlich
$intern = golden_code_laden();
if (($argv[1] ?? '') === '--festhalten') {
    golden_festhalten(golden_lesen(), $intern);
}
$faelle = golden_lesen();
$falsch = golden_fehler($faelle, $intern);
foreach ($falsch as $f => $liste) {
    echo "  FEHLER $f (" . count($liste) . "): $liste[0]\n";
}
echo 'GOLDEN: ' . count($faelle) . ' Fälle in ' . count(array_unique(array_column($faelle, 'f'))) . ' Funktionen, '
    . array_sum(array_map(count(...), $falsch)) . " Fehler\n";
exit($falsch === [] && $faelle !== [] ? 0 : 1);
