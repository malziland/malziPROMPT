<?php
// Server-Tests ohne echte KI und ohne Kosten (Schein-KI, Attrappen). Startet die Abschnitte in tests/server/ der Reihe nach, jeden für
// sich (eigene Variablen, eigener PHP-Server auf einer Kopie von dist/malziprompt-test). Vorher: python3 -I werkzeuge/paket.py --test
// Aufruf: php tests/lauf_alle.php         alle Abschnitte; bricht ab, wenn das Testpaket nicht zum Quellstand passt
//         php tests/lauf_alle.php 14 35   nur diese Abschnitte, in dieser Reihenfolge

declare(strict_types=1);
// Gleiche Zeitzone wie der Server, sonst rechnen Test und Server um Mitternacht mit verschiedenen Tagen
date_default_timezone_set((require __DIR__ . '/../web/intern/einstellungen.vorlage.php')['zeitzone'] ?? 'Europe/Vienna');

const TESTS = __DIR__;
$wurzel = dirname(__DIR__);
$paket = "$wurzel/dist/malziprompt-test";
if (!is_dir($paket)) {
    fwrite(STDERR, "Testpaket fehlt. Zuerst: python3 -I werkzeuge/paket.py --test\n");
    exit(1);
}
require_once TESTS . '/hilfen/paketstand.php';
$veraltet = paket_veraltet($wurzel, $paket);
if ($veraltet !== []) {
    fwrite(STDERR, "Testpaket ist älter als der Quellstand (" . implode(', ', $veraltet) . "). Zuerst: python3 -I werkzeuge/paket.py --test\n");
    exit(1);
}
require_once $wurzel . '/lib/laden.php'; // feste Sätze, Grenzen und Preise (Ein-Quellen-Regel)
// Quelltext des Servers (Einstieg und lib/server/), für Prüfungen am Code
$server_quelle = implode("\n", array_map('file_get_contents', ["$wurzel/web/api.php", ...array_map(fn($f) => "$wurzel/lib/$f", SERVERLISTE)]));

laden(SCHEINLISTE); // Schein-KI aus lib/ki/, für direkte Aufrufe
$ok = 0; $fehl = 0;
foreach (['hilfen/aufraeumen', 'hilfen/pruefen', 'hilfen/schluesseldateien', 'hilfen/server', 'hilfen/messlauf', 'eingabe', 'person_wissen', 'wiedergabe'] as $hilfe) {
    require_once TESTS . "/$hilfe.php";
}

/** Dateien der gewünschten Abschnitte (Nummern wie „07“ oder „7“); ohne Nummern alle. Eine unbekannte Nummer bricht ab. */
function abschnitte(array $nummern): array
{
    if ($nummern === []) return glob(TESTS . '/server/[0-9][0-9]_*.php');
    $dateien = [];
    foreach ($nummern as $nr) {
        $treffer = glob(TESTS . '/server/' . sprintf('%02d', (int)$nr) . '_*.php');
        if (count($treffer) !== 1) {
            fwrite(STDERR, "Abschnitt „{$nr}“ gibt es in tests/server/ nicht.\n");
            exit(1);
        }
        $dateien[] = $treffer[0];
    }
    return $dateien;
}

/** Ein Abschnitt sieht nur diese gemeinsamen Werte; was er selbst anlegt, endet mit ihm. */
function abschnitt_laufen(string $datei): void
{
    global $wurzel, $paket, $lauf_ordner, $start, $server_quelle;
    echo "\n[" . basename($datei, '.php') . "]\n";
    require $datei;
}

// Eine Warnung im Testcode ist ein Fehler: Ein Abschnitt, dem eine Variable fehlt, prüft sonst still das Falsche.
set_error_handler(function (int $art, string $text, string $datei, int $zeile): bool {
    if (!(error_reporting() & $art)) return false;
    pruefe("Testcode ohne Warnung: $text", false, "$datei:$zeile");
    return true;
});
$abschnitte = abschnitte(array_slice($argv, 1));
foreach ($abschnitte as $datei) {
    abschnitt_laufen($datei);
}
if ($abschnitte === [] || $ok + $fehl === 0) pruefe('mindestens ein Abschnitt mit einer Prüfung', false);
$lauf_fertig = true;

echo "\nERGEBNIS: $ok bestanden, $fehl fehlgeschlagen\n";
exit($fehl === 0 ? 0 : 1);
