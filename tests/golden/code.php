<?php
// Fingerabdruck des Codes unter lib/ (Entscheidung aufbau): Wert jeder Konstante und Wortlaut jeder Funktion ohne Leerraum und Kommentare. Wer Code
// nur verschiebt, ändert hier nichts; wer eine Funktion aufteilt, sieht genau sie als geändert, und für sie gelten die goldenen Fälle.
// Aufruf: php tests/golden/code.php [--festhalten]   (vorher: python3 -I werkzeuge/paket.py --test)

declare(strict_types=1);
require __DIR__ . '/format.php';
require __DIR__ . '/laden.php';

/** Wortlaut einer Funktion mit Signatur, Attributen und Rumpf als Prüfsumme. */
function code_abdruck(string $funktion): string
{
    static $dateien = [];
    $r = new ReflectionFunction($funktion);
    $datei = (string)$r->getFileName();
    $dateien[$datei] ??= file($datei);
    $text = implode('', array_slice($dateien[$datei], $r->getStartLine() - 1, $r->getEndLine() - $r->getStartLine() + 1));
    $teile = array_filter(PhpToken::tokenize("<?php $text"), fn($t) => !$t->isIgnorable());
    return substr(hash('sha256', implode(' ', array_map(fn($t) => $t->text, $teile))), 0, 16);
}

golden_code_laden();
$funktionen = golden_funktionen();
$ist = ['konstanten' => [], 'funktionen' => array_combine($funktionen, array_map(code_abdruck(...), $funktionen))];
foreach (get_defined_constants(true)['user'] as $name => $wert) {
    if (!str_starts_with($name, 'GOLDEN_')) {
        $text = str_replace(dirname(__DIR__, 2), '@WURZEL@', (string)golden_text($wert)); // der Ordner hängt vom Rechner ab
        $ist['konstanten'][$name] = substr(hash('sha256', $text), 0, 16);
    }
}
ksort($ist['konstanten']);
$datei = __DIR__ . '/code.json';
if (($argv[1] ?? '') === '--festhalten') {
    file_put_contents($datei, json_encode($ist, JSON_PRETTY_PRINT) . "\n");
}
$soll = json_decode((string)file_get_contents($datei), true, 512, JSON_THROW_ON_ERROR);
$fehler = 0;
foreach ($ist as $art => $werte) {
    $fehlt = array_keys(array_diff_key($soll[$art], $werte));
    $neu = array_keys(array_diff_key($werte, $soll[$art]));
    $anders = array_keys(array_diff_assoc(array_intersect_key($werte, $soll[$art]), $soll[$art]));
    foreach (['fehlt' => $fehlt, 'neu' => $neu, 'geändert' => $anders] as $was => $namen) {
        $fehler += count($namen);
        echo $namen === [] ? '' : "  FEHLER $art $was: " . implode(', ', $namen) . "\n";
    }
}
echo 'CODE: ' . count($ist['konstanten']) . ' Konstanten, ' . count($funktionen) . " Funktionen, $fehler Abweichungen\n";
exit($fehler === 0 && $funktionen !== [] ? 0 : 1);
