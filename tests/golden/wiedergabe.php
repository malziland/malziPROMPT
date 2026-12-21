<?php
// Spielt 20 aufgezeichnete Schulfälle mit echten KI-Antworten durch den ganzen Ablauf (tests/lauf.php, PB_KI_WIEDERGABE) und verlangt
// Byte für Byte denselben fertigen Prompt, dieselben Bausteine und Befunde und dieselben Anfragen an die KI (Fingerabdruck je Anfrage).
// Aufgezeichnet mit Claude Haiku über tests/lauf.php (erdachte Personen, Fallsatz 40 Teil A). Ohne Netz, ohne Schlüssel, ohne Kosten.
// Aufruf: php tests/golden/wiedergabe.php   (vorher: python3 -I werkzeuge/paket.py --test)

declare(strict_types=1);
require_once dirname(__DIR__) . '/hilfen/aufraeumen.php';
const GLEICHE_FELDER = ['titel', 'fertiger_prompt', 'geschliffen', 'ki_anfragen', 'deutungen', 'befunde', 'konzepttreu', 'messabbruch',
    'anleitungen', 'schluss', 'ohne_server_befund', 'bau', 'zuordnung_anfragen', 'erste_eingabe'];

/** Startet die Wiedergabe eines Falls als eigenen Prozess; Umgebung ohne die Schalter eines echten Laufs. */
function fall_starten(int $nr, string $ziel): array
{
    $quelle = __DIR__ . '/aufzeichnung';
    $umgebung = array_filter(getenv(), fn($k) => !str_starts_with($k, 'PB_'), ARRAY_FILTER_USE_KEY);
    $umgebung += ['PB_KI_WIEDERGABE' => $quelle, 'PB_WIEDERGABE' => $quelle, 'PB_FAELLE' => '40', 'PB_ERGEBNISSE' => "$ziel/$nr"];
    mkdir("$ziel/$nr", 0777, true);
    $log = "$ziel/$nr/ausgabe.txt";
    $p = proc_open(['php', dirname(__DIR__) . '/lauf.php', (string)$nr], [1 => ['file', $log, 'w'], 2 => ['file', $log, 'a']], $rohre, null, $umgebung);
    return [$p, $log];
}

/** Was an Fall $nr anders ist als aufgezeichnet; leer: nichts. */
function fall_unterschiede(int $nr, string $ziel, string $log): array
{
    $text = (string)file_get_contents($log);
    if (!str_contains($text, 'Prompt gleich wie aufgezeichnet 1, ungleich 0, nicht abspielbar 0')) {
        preg_match('/KI-WIEDERGABE:.*/', $text, $m);
        return [$m[0] ?? 'Lauf abgebrochen: ' . mb_substr(trim($text), -300)];
    }
    $alt = json_decode((string)file_get_contents(__DIR__ . "/aufzeichnung/fall-$nr.json"), true);
    $neu = json_decode((string)file_get_contents((glob("$ziel/$nr/*/fall-$nr.json") ?: [''])[0]), true);
    return array_values(array_filter(GLEICHE_FELDER, fn($f) => !array_key_exists($f, $alt) || $alt[$f] !== ($neu[$f] ?? null)));
}

$nummern = array_map(fn($p) => (int)substr(basename($p), 5), glob(__DIR__ . '/aufzeichnung/fall-*.json') ?: []);
sort($nummern);
$ziel = sys_get_temp_dir() . '/pb-golden-' . bin2hex(random_bytes(4));
$lauf_ordner[] = $ziel;
$fehler = 0;
foreach (array_chunk($nummern, 4) as $gruppe) {
    $laeufe = [];
    foreach ($gruppe as $nr) {
        $laeufe[$nr] = fall_starten($nr, $ziel);
    }
    foreach ($laeufe as $nr => [$p, $log]) {
        proc_close($p);
        if (($u = fall_unterschiede($nr, $ziel, $log)) !== []) {
            $fehler++;
            echo "  FEHLER Fall $nr: " . implode(', ', $u) . "\n";
        }
    }
}
echo 'WIEDERGABE: ' . (count($nummern) - $fehler) . ' von ' . count($nummern) . " Fällen gleich\n";
$lauf_fertig = true;
exit($fehler === 0 && $nummern !== [] ? 0 : 1);
