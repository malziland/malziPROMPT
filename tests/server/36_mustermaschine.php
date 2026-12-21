<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 36

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';

// ---------- Mustermaschine ----------
// Grundsatz: Ein Fehler der Mustermaschine geht nie als „kein Treffer“ oder „kein Mangel“ durch. Erfundene Sätze.
echo "\nMustermaschine\n";
$m_log = tempnam(sys_get_temp_dir(), 'pb-muster-');
$m_log_alt = ini_set('error_log', $m_log);
$m_kaputt = "Ich kenne mich bei Vulkanen kaum aus \xC3 und brauche Hilfe.";
$m_z = $gz(['lage' => $m_kaputt]);
$m_pr = zuordnung_pruefer($gw(), 'lernzettel vulkane', 'lernzettel vulkane')((array)zuordnung_glaetten($gz(), $gw()));
$m_pk = zuordnung_pruefer($gw(), 'lernzettel vulkane', 'lernzettel vulkane')($m_z);
$m_wurf = '';
try { text_saetze($m_kaputt); } catch (MusterFehler $e) { $m_wurf = $e->getMessage() . ' | ' . $e->getTraceAsString(); }
ini_set('error_log', (string)$m_log_alt);
$m_protokoll = (string)file_get_contents($m_log);
@unlink($m_log);
pruefe('Mustermaschine greift: kaputtes UTF-8 ist in der Zuordnung und im Konzept ein Befund „Prüfung nicht möglich“, in der Zuordnung hart, nie „kein Mangel“',
    in_array(muster_befund('Malformed UTF-8 characters, possibly incorrectly encoded'), $m_pk['server_maengel'], true)
    && zuordnung_hart($m_pk['server_maengel']) !== [] && $m_pk['befunde'] === []
    && konzept_maengel(['AUFGABE' => 'Erklär mir Vulkane.', 'HINTERGRUND' => $m_kaputt]) === ['Konzept: ' . muster_befund('Malformed UTF-8 characters, possibly incorrectly encoded')],
    json_encode([$m_pk['server_maengel'], $m_pk['befunde']], JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE));
pruefe('Mustermaschine greift: außerhalb einer Prüfung wirft der Fehler MusterFehler, nur mit Fehlerart; Stapel und Fehlerprotokoll ohne Text der Person',
    str_starts_with($m_wurf, 'Malformed UTF-8') && !str_contains($m_wurf, 'Vulkan') && str_contains($m_protokoll, 'malziPROMPT: Mustermaschine: Malformed UTF-8')
    && !str_contains($m_protokoll, 'Vulkan'), $m_wurf);
pruefe('Mustermaschine greift nicht: ein normaler Fall bleibt wie mit preg_* (keine Ausnahme, kein Befund „Prüfung nicht möglich“)',
    !str_contains(json_encode($m_pr, JSON_UNESCAPED_UNICODE), MUSTER_NICHT_MOEGLICH)
    && muster_match('/vul(k)an/u', 'Vulkan', $m_t, PREG_OFFSET_CAPTURE) === preg_match('/vul(k)an/u', 'Vulkan', $m_t2, PREG_OFFSET_CAPTURE) && $m_t === $m_t2
    && muster_replace('/\s+/u', ' ', "a  b\tc") === 'a b c' && muster_split('/,/u', 'a,b') === ['a', 'b'] && muster_grep('/a/u', ['a', 'b']) === [0 => 'a']);
// Backtrack-Grenze: in einem eigenen Prozess (ohne JIT, Grenze klein), damit die Einstellung keinen anderen Test berührt
$m_skript = 'require ' . var_export($wurzel . '/lib/laden.php', true) . '; ' . <<<'PHP'
$w = ['idee' => 'lernzettel vulkane', 'aufgabe' => 'Erstell mir einen Lernzettel über Vulkane.', 'wozu' => 'Ich lerne damit für den Test.',
    'form' => 'Als Liste mit kurzen Sätzen.', 'klasse' => '7. Klasse AHS', 'hintergrund_satz' => 'Es geht um Vulkane in Geografie.', 'inhalte' => ['Aufbau eines Vulkans'],
    'vorwissen' => [], 'haengt' => [], 'eigener_text' => '', 'passt_wenn' => ['Jeder Begriff ist erklärt.'], 'beispiel' => '', 'stichwort_frage' => '', 'stichwort' => '',
    'eckdaten' => [], 'eckdaten_eigen' => '', 'eckdaten_fragen' => [], 'offen' => [], 'inhalte_frage' => ''];
$z = ['aufgabe' => 'Erstell mir einen Lernzettel über Vulkane.', 'wozu' => 'Ich lerne damit für den Test.', 'lage' => '', 'stoff' => ['Aufbau eines Vulkans'],
    'form' => 'Gib mir eine Liste mit kurzen Sätzen.', 'passt_wenn' => ['Jeder Begriff ist erklärt.'], 'erst_fragen' => ''];
ini_set('pcre.backtrack_limit', '2');
$p = zuordnung_pruefer($w, 'lernzettel vulkane', 'lernzettel vulkane')($z);
ini_set('pcre.backtrack_limit', '1000000');
echo "\nJSON:", json_encode(['maengel' => $p['server_maengel'], 'hart' => zuordnung_hart($p['server_maengel']), 'befunde' => $p['befunde'],
    'vermerke' => $p['vermerke']], JSON_UNESCAPED_UNICODE), "\n";
PHP;
$m_aus = (string)shell_exec('php -d pcre.jit=0 -d error_log= -r ' . escapeshellarg($m_skript) . ' 2>&1');
$m_bt = json_decode(trim((string)strstr((string)strstr($m_aus, "\nJSON:"), '{')), true);
$m_bt_art = muster_befund('Backtrack limit exhausted');
pruefe('Mustermaschine greift: eine Eingabe, die die Backtrack-Grenze reißt (pcre.backtrack_limit klein, ohne JIT), ist harter Mangel, Vermerk und Grund, nie „kein Mangel“',
    is_array($m_bt) && $m_bt['maengel'] === [$m_bt_art] && $m_bt['hart'] === [$m_bt_art] && $m_bt['befunde'] === []
    && $m_bt['vermerke'] === ['Konzept: ' . $m_bt_art] && str_contains($m_aus, 'malziPROMPT: Mustermaschine: Backtrack limit exhausted') && !str_contains($m_aus, 'Lernzettel über'),
    $m_aus);

// Außerhalb der Prüfungen (Server-Ablauf): Testserver mit pcre.backtrack_limit=2 ohne JIT (eigene ini über PHP_INI_SCAN_DIR, zusätzlich zum vorhandenen Ordner, sonst fehlen unter Linux die Erweiterungen), sein
// Fehlerprotokoll in einer Datei. Erwartet: der Ausnahme-Handler von web/api.php antwortet 500 „muster“, das Protokoll nennt nur die Fehlerart.
$o_m = kopie_mit([]);
mkdir("$o_m/ini_muster");
file_put_contents("$o_m/ini_muster/muster.ini", "pcre.jit=0\npcre.backtrack_limit=2\n");
$port_m = freier_port();
$p_m = proc_open(['php', '-S', "127.0.0.1:$port_m", '-t', $o_m], [1 => ['file', "$o_m/server.log", 'w'], 2 => ['file', "$o_m/server.log", 'a']], $pipes_m, null,
    ['PHP_INI_SCAN_DIR' => implode(PATH_SEPARATOR, array_filter([getenv('PHP_INI_SCAN_DIR') ?: PHP_CONFIG_FILE_SCAN_DIR, "$o_m/ini_muster"]))] + getenv());
for ($i = 0; $i < 50 && !($v_m = @fsockopen('127.0.0.1', $port_m)); $i++) usleep(100000);
if ($v_m) fclose($v_m);
server_merken($p_m, "127.0.0.1:$port_m");
[$s_m, $d_m] = anfrage("http://127.0.0.1:$port_m/api.php", $start('Geheimtext Vulkanreferat für die Klasse'));
proc_terminate($p_m);
usleep(100000);
$log_m = (string)@file_get_contents("$o_m/server.log");
pruefe('Mustermaschine im Server-Ablauf: Fehler außerhalb einer Prüfung ergibt 500 {ok:false, fehler:muster}, im Protokoll nur die Fehlerart, kein Eingabetext',
    $s_m === 500 && ($d_m['ok'] ?? null) === false && ($d_m['fehler'] ?? '') === 'muster'
    && str_contains($log_m, 'malziPROMPT: Mustermaschine: Backtrack limit exhausted') && !str_contains($log_m, 'Geheimtext') && !str_contains($log_m, 'Vulkan'),
    "Status $s_m " . json_encode($d_m, JSON_UNESCAPED_UNICODE) . ' | ' . $log_m);
