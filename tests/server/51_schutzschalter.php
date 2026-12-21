<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 51
// Schutzschalter, deren Ausbau bis zum Audit keine Prüfung rot machte: die Bremse gegen das Durchprobieren von Codes, kein
// Text der Person im Fehlerprotokoll, die genaue Euro-Grenze beim Nachreservieren. Schalter im Paket selbst: werkzeuge/paket_pruefen.py.

declare(strict_types=1);

echo "Durchprobieren von Codes\n";
$o = kopie_mit(['code_pflicht' => true, 'codes' => ['LONDON7' => ['gueltig_bis' => date('Y-m-d'), 'max_bauten' => 5]]]);
[$p, $url] = server($o);
$ab = hrtime(true);
[$s] = anfrage($url, $start('a', 'FALSCH1'));
$dauer = (hrtime(true) - $ab) / 1e9;
pruefe('ein falscher Code kostet mindestens eine Sekunde', $s === 401 && $dauer >= 1, sprintf('Status %d nach %.2f s', $s, $dauer));
proc_terminate($p);

echo "Fehlerprotokoll ohne Text der Person\n";
$attr51 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr51); $lauf_ordner[] = $attr51;
copy(TESTS . '/mistral_attrappe.php', "$attr51/index.php");
[$pa51, $attr51_url] = server($attr51);
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => str_replace('/api.php', '/index.php', $attr51_url), 'herkunft_tageslimit_eur' => 0]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p, $url] = server($o, 1, "$o/server.log");
$deuten51 = fn(string $t): array => ['deuten' => ['schritt' => 'aufgabe', 'frage' => 'Wobei hilft dir die KI?', 'eingabe' => $t,
    'vorschlaege' => [['knopf' => 'Erklären', 'satz' => 'Erklär mir das Thema Quastenflosser.']], 'gewaehlt' => []]];
foreach (['Quastenflosser immer503', 'Quastenflosser bitte erfinden'] as $t) {
    [$s] = anfrage($url, $deuten51($t));
    pruefe("Deutung „{$t}“ kommt bei der KI an", $s === 200, "Status $s");
}
[$s] = anfrage($url, $start('Quastenflosser attrappe immer wirr'));
pruefe('Idee mit unbrauchbarer KI-Antwort: 502', $s === 502, "Status $s");
proc_terminate($p); proc_terminate($pa51);
$log51 = (string)@file_get_contents("$o/server.log");
pruefe('das Protokoll nennt die Fehler, aber kein Wort der Eingabe', substr_count($log51, 'malziPROMPT: ') >= 3 && !str_contains($log51, 'Quastenflosser'), mb_substr($log51, 0, 600));

echo "Nachreservieren bis genau zum Limit\n";
$o = kopie_mit([], ['tag' => ['datum' => date('Y-m-d'), 'antworten' => 1, 'eur' => 9.0, 'herkunft' => ['h' => ['n' => 1, 'eur' => 4.0]]], 'codes' => []]);
$code51 = 'define("INTERN", $argv[1]); date_default_timezone_set($argv[2]); require INTERN . "/laden.php"; laden(LADELISTE); laden(SERVERLISTE);'
    . 'echo json_encode([nachreservieren(["tageslimit_eur" => 10, "herkunft_tageslimit_eur" => 0], "h", "offen", 1.01), nachreservieren(["tageslimit_eur" => 10, "herkunft_tageslimit_eur" => 5], "h", "offen", 1.0),'
    . 'nachreservieren(["tageslimit_eur" => 0, "herkunft_tageslimit_eur" => 5], "h", "offen", 0.01)]);';
$erg51 = (string)shell_exec('php -r ' . escapeshellarg($code51) . ' ' . escapeshellarg("$o/intern") . ' ' . escapeshellarg(date_default_timezone_get()) . ' 2>&1');
pruefe('1 Cent über dem Tageslimit nein, genau am Limit von Tag und Herkunft ja, 1 Cent über dem der Herkunft nein', $erg51 === '[false,true,false]', $erg51);
