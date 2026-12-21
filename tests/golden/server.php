<?php
// Goldene Antworten des Servers (Entscheidung aufbau): feste Folge von Anfragen an api.php mit der Schein-KI; Status, Kopfzeilen und Text müssen
// Byte für Byte gleich bleiben. Siegel stehen als Platzhalter (das Geheimnis ist je Ordner zufällig), ihre Wirkung prüfen die Schritte
// danach. Aufruf: php tests/golden/server.php [--festhalten]   (vorher: python3 -I werkzeuge/paket.py --test)

declare(strict_types=1);
require __DIR__ . '/server_hilfen.php';

// Je eine Idee für jeden Fall der Schein-KI (schein_fall())
const IDEEN = ['präsentation englisch', 'bewerbung ferialjob', 'beruf elektrotechniker vorstellen', 'englisch test lernen', 'handy oder laptop kaufen'];

/** Ein Durchlauf von der Idee bis zum fertigen Prompt; Antworten je Schritt. */
function durchlauf(callable $frage, string $idee): array
{
    $aus = [];
    $v = [];
    $siegel = [];
    $schritt = function (string $name, string $text, array $mehr = []) use (&$aus, &$v, &$siegel, $frage): array {
        $v[] = ['role' => 'user', 'content' => $text];
        $d = $aus[$name] = $frage(['nachrichten' => $v, 'siegel' => $siegel] + $mehr);
        return (array)json_decode($d['roh'], true);
    };
    $weiter = function (array $d) use (&$v, &$siegel): void {
        $v[] = ['role' => 'assistant', 'content' => $d['inhalt'] ?? null];
        $siegel[] = $d['siegel'] ?? '';
    };
    $erster = fn(array $d, string $feld) => (string)($d['antwort'][$feld]['vorschlaege'][0]['satz'] ?? '');
    $weiter($d1 = $schritt('1', $idee));
    $schritt('2 inhalte', "Gewählt:\nAUFGABE: " . $erster($d1, 'aufgabe'), ['teil' => 'inhalte']);
    array_pop($v);
    $schritt('2 lage', "Gewählt:\nAUFGABE: " . $erster($d1, 'aufgabe'), ['teil' => 'lage']);
    array_pop($v);
    $weiter($d2 = $schritt('2', "Gewählt:\nAUFGABE: " . $erster($d1, 'aufgabe')));
    $weiter($d3 = $schritt('3', "Gewählt:\nINHALTE: " . $erster($d2, 'inhalte')));
    $weiter($d4 = $schritt('4', "Gewählt:\nFORM: " . $erster($d3, 'form')));
    $bau = ['aufgabe' => $erster($d1, 'aufgabe'), 'klasse' => GOLDEN_KLASSE, 'inhalte' => [$erster($d2, 'inhalte')],
        'hintergrund_satz' => $d1['antwort']['hintergrund_satz'] ?? '', 'eigener_text' => $d1['antwort']['eigener_text'] ?? '',
        'wozu' => $erster($d2, 'wozu') ?: 'Ich übe damit für den Test.', 'form' => $erster($d3, 'form'),
        'passt_wenn' => [$erster($d4, 'passt_wenn') ?: 'Jeder Begriff ist erklärt.'], 'beispiel' => ''];
    $aus['bauen'] = $frage(['bauen' => $bau]);
    $schritt('schluss', (string)json_encode($bau, JSON_UNESCAPED_UNICODE));
    $siegel[0] = 'falsch';
    array_pop($v);
    $schritt('falsches siegel', (string)json_encode($bau, JSON_UNESCAPED_UNICODE));
    return $aus;
}

/** Anfragen, die der Server ablehnen muss. */
function ablehnungen(callable $frage): array
{
    $n = [['role' => 'user', 'content' => 'lernzettel']];
    return [
        'GET' => $frage([], 'GET'),
        'kein JSON' => $frage('kein json'),
        'leer' => $frage([]),
        'falscher Inhaltstyp' => $frage(['nachrichten' => $n], 'POST', ['Content-Type: text/plain']),
        'fremder Origin' => $frage(['nachrichten' => $n], 'POST', ['Content-Type: application/json', 'Origin: https://fremd.example']),
        'Klasse unbekannt' => $frage(['nachrichten' => $n, 'klasse' => '99. Klasse']),
        'Rolle falsch' => $frage(['nachrichten' => [['role' => 'system', 'content' => 'x']]]),
        'zu lang' => $frage(['nachrichten' => [['role' => 'user', 'content' => str_repeat('a', 20000)]]]),
        'bauen fremdes Feld' => $frage(['bauen' => ['fremd' => 'x']]),
        'bauen ohne AUFGABE' => $frage(['bauen' => ['aufgabe' => '']]),
    ];
}

[$server, $frage] = golden_server();
$ist = ['ablehnungen' => ablehnungen($frage)];
foreach (IDEEN as $idee) {
    $ist[$idee] = durchlauf($frage, $idee);
}
proc_terminate($server);
$text = preg_replace('/[0-9a-f]{64}/', '@SIEGEL@', (string)json_encode($ist, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . "\n";
$datei = __DIR__ . '/server.json';
if (($argv[1] ?? '') === '--festhalten') {
    file_put_contents($datei, $text);
}
$soll = json_decode((string)@file_get_contents($datei), true) ?: [];
$ist = json_decode($text, true);
$fehler = $anzahl = 0;
foreach ($ist + $soll as $gruppe => $_) {
    foreach (($ist[$gruppe] ?? []) + ($soll[$gruppe] ?? []) as $name => $_) {
        $anzahl++;
        if (($ist[$gruppe][$name] ?? null) !== ($soll[$gruppe][$name] ?? null)) {
            $fehler++;
            echo "  FEHLER $gruppe / $name\n    soll " . mb_substr((string)json_encode($soll[$gruppe][$name] ?? null, JSON_UNESCAPED_UNICODE), 0, 300)
                . "\n    ist  " . mb_substr((string)json_encode($ist[$gruppe][$name] ?? null, JSON_UNESCAPED_UNICODE), 0, 300) . "\n";
        }
    }
}
echo "SERVER: $anzahl Antworten, $fehler Fehler\n";
$lauf_fertig = true;
exit($fehler === 0 ? 0 : 1);
