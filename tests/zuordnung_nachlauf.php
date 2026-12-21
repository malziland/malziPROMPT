<?php
// Nachlauf nur der Zuordnung: nimmt die gespeicherten Eingaben eines Laufs von tests/lauf.php (Feld „bau“ und die Antworten der
// Baukasten-KI im Protokoll) und rechnet allein den Schluss neu, mit derselben zuordnung_ablauf() wie web/api.php und tests/lauf.php.
// Wofür: Eine Änderung an prompts/zuordnen.txt oder an der Prüfung des Servers wird an genau denselben Wahlen gemessen; Unterschiede
// kommen dann nur von der Änderung, nicht von anderen Knöpfen oder einer anders antwortenden Person. Was die Knöpfe ändert
// (prompts/system-prompt.txt), misst nur ein ganzer Lauf.
// Aufruf:  PB_TROCKEN=1 php tests/zuordnung_nachlauf.php <Ergebnisordner>            Schein-KI, kostenlos
//          PB_ANBIETER=claude php tests/zuordnung_nachlauf.php <Ergebnisordner> [3,7]   Claude, kostet Geld (etwa 1 bis 2 Cent je Fall)
//          PB_ERGEBNISSE=/pfad …   Ergebnisse dort statt unter tests/ergebnisse/
// Modell und Aufwand wie tests/lauf.php: aus web/intern/einstellungen.vorlage.php, überschreibbar mit PB_CLAUDE_MODELL und PB_AUFWAND.

declare(strict_types=1);
require __DIR__ . '/../lib/laden.php';

$wurzel = dirname(__DIR__);
$trocken = getenv('PB_TROCKEN') === '1';
$claude = !$trocken && getenv('PB_ANBIETER') === 'claude';
if (!$trocken && !$claude) { fwrite(STDERR, "Nur mit PB_TROCKEN=1 oder PB_ANBIETER=claude.\n"); exit(1); }
if ($trocken) { laden(SCHEINLISTE); }
$quelle = (string)($argv[1] ?? '');
if ($quelle === '' || !is_dir($quelle)) { fwrite(STDERR, "Ergebnisordner eines Laufs angeben (darin fall-N.json, auch in Unterordnern).\n"); exit(1); }
$nur = isset($argv[2]) ? array_map('intval', explode(',', $argv[2])) : null;

// Fälle einsammeln: fall-N.json direkt oder in Unterordnern (Lauf in Strängen)
$dateien = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($quelle, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    if (preg_match('/^fall-(\d+)\.json$/', $f->getFilename(), $m) && ($nur === null || in_array((int)$m[1], $nur, true))) {
        $dateien[(int)$m[1]] = $f->getPathname();
    }
}
ksort($dateien);
if ($dateien === []) { fwrite(STDERR, "Keine fall-N.json in $quelle.\n"); exit(1); }

// Vor dem ersten Aufruf alles prüfen, damit ein unvollständiger Lauf nichts kostet
$faelle = [];
foreach ($dateien as $n => $p) {
    $d = json_decode((string)file_get_contents($p), true);
    if (!is_array($d) || !is_array($d['bau'] ?? null)) { fwrite(STDERR, "Fall $n: kein gespeichertes „bau“ (Messabbruch oder alter Lauf).\n"); exit(1); }
    // Verlauf der Baukasten-KI wie im Lauf: erste Eingabe, dann je Antwort der KI ihr Text (ohne Zuordnung und Deutung)
    $verlauf = [['role' => 'user', 'content' => (string)$d['bau']['idee']]];
    foreach ($d['protokoll'] as $e) {
        if (($e['wer'] ?? '') === 'KI' && !isset($e['teil']) && (isset($e['roh']) || isset($e['json']))) {
            $verlauf[] = ['role' => 'assistant', 'content' => is_string($e['roh'] ?? null) && $e['roh'] !== '' ? $e['roh'] : json_encode($e['json'], JSON_UNESCAPED_UNICODE)];
        }
    }
    if (count($verlauf) < 2) { fwrite(STDERR, "Fall $n: keine Antworten der Baukasten-KI im Protokoll.\n"); exit(1); }
    $faelle[$n] = [$d, $verlauf];
}

$k_schluessel = '';
$k_einst = [];
if ($claude) {
    $vorlage_einst = require $wurzel . '/web/intern/einstellungen.vorlage.php';
    $k_einst = ['claude_modell' => getenv('PB_CLAUDE_MODELL') ?: claude_modell($vorlage_einst),
        'claude_aufwand' => getenv('PB_AUFWAND') ?: claude_aufwand($vorlage_einst),
        'claude_arbeitsbereich' => getenv('PB_CLAUDE_ARBEITSBEREICH') ?: (string)($vorlage_einst['claude_arbeitsbereich'] ?? '')];
    $k_schluessel = schluessel_laden($wurzel . '/geheim/schluessel.php');
    if ($k_schluessel === null) { fwrite(STDERR, "Kein Claude-Schlüssel (geheim/schluessel.php).\n"); exit(1); }
    echo "Zuordnung: Claude {$k_einst['claude_modell']}, Aufwand {$k_einst['claude_aufwand']}\n";
}
$zu_system = zuordnen_system((string)file_get_contents($wurzel . '/prompts/zuordnen.txt'));
$einst_seite = require $wurzel . '/web/intern/einstellungen.vorlage.php';
$ordner = (getenv('PB_ERGEBNISSE') ?: $wurzel . '/tests/ergebnisse') . '/' . date('Y-m-d_H-i') . '_zuordnung' . ($trocken ? '_trocken' : '_claude');
@mkdir($ordner, 0777, true);

$summe = 0.0;
foreach ($faelle as $n => [$alt, $verlauf]) {
    echo "=== Fall $n: {$alt['titel']}\n";
    $bau = $alt['bau'];
    $idee = (string)$bau['idee'];
    unset($bau['idee']);
    $protokoll = [];
    $kosten = 0.0;
    $frage = function (string $art, array $nachrichten, int $sek) use ($trocken, $k_schluessel, $zu_system, $k_einst, &$kosten, &$protokoll): ?array {
        $sch = zuordnen_schema();
        $einmal = function (int $s) use ($trocken, $nachrichten, $sch, $k_schluessel, $zu_system, $k_einst): array {
            if ($trocken) return schein_anfrage($nachrichten, $sch);
            $r = claude_anfrage($k_schluessel, $zu_system, $nachrichten, ZUORDNEN_AUSGABE_TOKEN, $sch, $k_einst, $s);
            if (!$r['ok']) return $r;
            $u = (array)($r['antwort']['usage'] ?? []);
            return ['ok' => true, 'antwort' => ['content' => [['type' => 'text', 'text' => antwort_text($r['antwort'])]],
                'stop_reason' => (string)($r['antwort']['stop_reason'] ?? ''), 'usage' => $u + ['anbieter' => 'claude']]];
        };
        $beginn = microtime(true);
        $r = $einmal($sek);
        if (ki_nochmal($r)) {
            $rest = $sek - (int)ceil(microtime(true) - $beginn + KI_PAUSE_S);
            if ($rest >= 2) { echo "  $art: {$r['fehler']}, zweiter Versuch\n"; usleep((int)(KI_PAUSE_S * 1000000)); $r = $einmal($rest); }
        }
        if (!$r['ok']) { echo "  $art: FEHLER {$r['fehler']}\n"; $protokoll[] = ['wer' => 'KI', 'teil' => $art, 'fehler' => $r['fehler']]; return null; }
        $a = $r['antwort'];
        $k = $trocken ? 0.0 : kosten_eur($a['usage']);
        $kosten += $k;
        $d = ($a['stop_reason'] ?? '') === 'end_turn' ? json_decode(antwort_text($a), true) : null;
        $protokoll[] = ['wer' => 'KI', 'teil' => $art, 'dauer_s' => round(microtime(true) - $beginn, 2), 'kosten_eur' => $k, 'usage' => $a['usage'], 'json' => $d];
        echo '  ' . strtoupper($art) . ' (' . number_format($k * 100, 3, ',', '') . " Cent)\n";
        return is_array($d) ? $d : null;
    };
    $kontext = implode(' ', [$idee, ...zuordnung_eingaben($bau)]);
    $schluss = zuordnung_ablauf($bau, $idee, $kontext, $frage, microtime(true) + $einst_seite['ki_frist_schluss_s'], // Frist des Schlusses wie auf dem Server (Entscheidung ki-anbieter)
        passt_angeboten($verlauf), vorschlaege_angeboten($verlauf));
    $prompt = $schluss['prompt'];
    $befunde = [];
    if ($schluss['fassung'] === 'zusammengesetzt') { $befunde[] = 'Zuordnung verworfen, zusammengesetzte Fassung'; }
    foreach ($schluss['maengel'] as $km) { $befunde[] = 'Server-Befund: ' . $km; }
    foreach (prompt_luecken($prompt) as $l) { $befunde[] = "Prompt unvollständig: $l"; }
    foreach (konzept_maengel($prompt) as $k) { $befunde[] = $k; }
    $protokoll[] = ['wer' => 'Seite', 'text' => 'SCHLUSS: gilt ' . $schluss['fassung'], 'schritte' => $schluss['schritte']];
    $protokoll[] = ['wer' => 'Seite', 'text' => "FERTIGER PROMPT:\n$prompt"];
    echo "GILT: {$schluss['fassung']}\n" . ($befunde === [] ? '' : 'BEFUNDE: ' . implode('; ', $befunde) . "\n");
    $summe += $kosten;
    $neu = ['fall' => $n, 'titel' => $alt['titel'], 'fertiger_prompt' => true, 'geschliffen' => $schluss['fassung'] !== 'zusammengesetzt',
        'quelle' => realpath($dateien[$n]), 'zuordnung_kosten_eur' => $kosten, 'ki_kosten_eur' => $kosten, 'befunde' => $befunde,
        'schluss' => ['fassung' => $schluss['fassung'], 'zweiter_versuch' => count($schluss['schritte']) > 1, 'befunde' => $schluss['maengel']],
        'bau' => $alt['bau'], 'protokoll' => $protokoll];
    foreach (['teil', 'schwierigkeit', 'fach', 'aufgabenart', 'material_art', 'ergebnis', 'tippt', 'muss', 'steckbrief', 'erste_eingabe'] as $feld) {
        if (isset($alt[$feld])) $neu[$feld] = $alt[$feld];
    }
    file_put_contents("$ordner/fall-$n.json", json_encode($neu, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}
printf("NACHLAUF ZUORDNUNG: %d Fälle, Kosten %.4f €, Ergebnisse in %s\n", count($faelle), $summe, $ordner);
