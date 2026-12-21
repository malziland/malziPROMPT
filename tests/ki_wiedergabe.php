<?php
// KI-Wiedergabe für tests/lauf.php (PB_KI_WIEDERGABE=<Messlauf oder Ergebnisordner>, Entscheidung wirkung-messen): Statt die
// Schnittstelle zu rufen, bekommt der Ablauf die Antworten der Baukasten-KI, ihrer Nachfragen, der Deutungen und der Zuordnung aus einem
// früheren Lauf, in der aufgezeichneten Reihenfolge. Alles danach ist derselbe Servercode wie sonst (antwort_pruefen(), antwort_waehlen(),
// zuordnung_ablauf(), prompt_absaetze(), verlust() …). So misst ein Vergleich zweier Stände nur die Änderung am Servercode, nicht den Zufall
// der KI beim Bau des Prompts.
// Nichts wird erfunden: Fragt der Server eine andere Anfrage als aufgezeichnet (andere Art oder anderer Teil an dieser Stelle, eine
// Nachfrage mehr oder weniger, mehr Anfragen als aufgezeichnet, eine aufgezeichnete Anfrage bleibt übrig) oder trägt die Aufzeichnung
// einen Fehler statt einer Antwort, ist der Fall „nicht abspielbar“ und wird nicht gemessen. Trägt die Aufzeichnung den Fingerabdruck
// der Anfrage (anfrage_sha256), muss auch er gleich sein.
// Eine Aufzeichnung aus der Schein-KI (Feld trocken) spielt die Wiedergabe mit deren Ablauf ab, also ohne Nachfrage nach Mängeln;
// das dient dem Selbsttest der Messkette, nicht einer Messung.
// Grenze: Gilt nur für Änderungen, die die Anfragen an die KI nicht ändern (etwa feste Sätze des Servers). Ändern sich prompts/*.txt oder
// was der Server der KI schickt, braucht es frische Prompts.
// Anleitungen (Entscheidung wirkung-messen): Jede Aufzeichnung trägt den Fingerabdruck der Anleitungen (ki_anleitungen():
// prompts/*.txt und die Lehrpläne des Testpakets). Weicht er vom jetzigen Stand ab, ist der Fall nicht abspielbar. Eine Aufzeichnung
// ohne diesen Fingerabdruck (ältere Aufzeichnungen) prüft die Wiedergabe über den Stand ihres Messlaufs (lauf.json): Haben sich
// prompts/ seit diesem Commit geändert, ist der Stand nicht sauber oder nicht prüfbar, ist sie nicht abspielbar; ohne lauf.json bleibt
// eine Warnung (Feld warnung).
// Kette: Eine Wiedergabe schreibt den Anbieter ihrer Quelle mit (usage.anbieter_quelle) und lauf.php das „trocken“ der Quelle, damit
// sich auch eine Wiedergabe einer Wiedergabe auf demselben Stand abspielen lässt.

declare(strict_types=1);

/** Der Fall lässt sich nicht abspielen; die Meldung ist der Grund. */
final class KiWiedergabeAbbruch extends RuntimeException {}

/** Ordner mit den fall-N.json eines Laufs: der Messlauf selbst (dann sein Unterordner prompts/) oder ein Ergebnisordner von lauf.php. */
function ki_wiedergabe_ordner(string $ordner): string
{
    $o = rtrim($ordner, '/');
    return is_dir("$o/prompts") && !is_file("$o/fall-1.json") ? "$o/prompts" : $o;
}

/**
 * Fingerabdruck der Anleitungen, mit denen der Server die Anfragen an die KI baut: SHA-256 je Datei, Schlüssel „prompts/<Datei>“
 * für prompts/*.txt und „lehrplan/<Datei>“ für die lehrplan_*.json in $lehrplan_ordner (dieselben Dateien wie anleitungen_jetzt()
 * einer Auswertung, dort nur prompts/).
 */
function ki_anleitungen(string $wurzel, string $lehrplan_ordner): array
{
    $a = [];
    // nur die Anleitungen, die wirklich an die KI gehen: die paket.py ins Paket legt (intern/*.txt); stillgelegte zählen nicht
    foreach (glob(rtrim($lehrplan_ordner, '/') . '/*.txt') ?: [] as $p) { $a['prompts/' . basename($p)] = hash_file('sha256', $p); }
    foreach (glob(rtrim($lehrplan_ordner, '/') . '/lehrplan_*.json') ?: [] as $p) { $a['lehrplan/' . basename($p)] = hash_file('sha256', $p); }
    ksort($a);
    return $a;
}

/** Dateien, deren Fingerabdruck zwischen Aufzeichnung $alt und jetzt $neu verschieden ist (fehlt auf einer Seite oder anderer Inhalt). */
function ki_anleitungen_geaendert(array $alt, array $neu): array
{
    $n = [];
    foreach (array_unique([...array_keys($alt), ...array_keys($neu)]) as $d) { if (($alt[$d] ?? null) !== ($neu[$d] ?? null)) $n[] = $d; }
    sort($n);
    return $n;
}

/**
 * Aufzeichnung ohne Fingerabdruck der Anleitungen: Prüfung über den Stand des Messlaufs (lauf.json neben prompts/).
 * Rückgabe ['fehler' => Grund oder '', 'warnung' => Text oder '']; je Ordner einmal gerechnet.
 */
function ki_anleitungen_ohne_fingerabdruck(string $ordner, string $wurzel): array
{
    static $merk = [];
    $o = rtrim($ordner, '/');
    if (isset($merk[$o])) return $merk[$o];
    $lj = basename($o) === 'prompts' ? dirname($o) . '/lauf.json' : "$o/lauf.json";
    if (!is_file($lj)) {
        return $merk[$o] = ['fehler' => '', 'warnung' => 'Aufzeichnung ohne Fingerabdruck der Anleitungen und ohne lauf.json: geänderte prompts/*.txt sind nicht erkennbar'];
    }
    $st = (array)((json_decode((string)file_get_contents($lj), true) ?: [])['stand'] ?? []);
    $commit = (string)($st['commit'] ?? '');
    if ($commit === '' || !preg_match('/^[0-9a-f]{7,40}$/', $commit)) return $merk[$o] = ['fehler' => 'Aufzeichnung ohne Fingerabdruck der Anleitungen, Stand der Quelle unbekannt', 'warnung' => ''];
    if (($st['sauber'] ?? false) !== true) return $merk[$o] = ['fehler' => "Aufzeichnung ohne Fingerabdruck der Anleitungen, Stand der Quelle $commit nicht sauber (Anleitungen nicht prüfbar)", 'warnung' => ''];
    $aus = []; $rc = 1;
    exec('git -C ' . escapeshellarg($wurzel) . ' diff --name-only ' . escapeshellarg($commit) . ' -- prompts 2>/dev/null', $aus, $rc);
    if ($rc !== 0) return $merk[$o] = ['fehler' => "Aufzeichnung ohne Fingerabdruck der Anleitungen, Stand $commit im Repository nicht prüfbar", 'warnung' => ''];
    $neu = []; // neue, noch nicht eingecheckte Anleitungen sieht git diff nicht
    exec('git -C ' . escapeshellarg($wurzel) . ' ls-files --others --exclude-standard -- prompts 2>/dev/null', $neu);
    $aus = [...$aus, ...$neu];
    if ($aus !== []) return $merk[$o] = ['fehler' => "Anleitungen seit dem Stand der Aufzeichnung ($commit) geändert: " . implode(', ', $aus), 'warnung' => ''];
    return $merk[$o] = ['fehler' => '', 'warnung' => "Aufzeichnung ohne Fingerabdruck der Anleitungen; prompts/ seit $commit unverändert (git diff), Lehrpläne nicht geprüft"];
}

/** Fingerabdruck einer Anfrage an die KI: System, Nachrichten und Antwortformat, wie sie an ki_anfrage() gingen. */
function ki_anfrage_sha(string $system, array $nachrichten, ?array $format): string
{
    return hash('sha256', json_encode([$system, $nachrichten, $format], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/**
 * Aufgezeichnete Antworten eines Falls in der Reihenfolge der Anfragen: je Eintrag art (ki, nachfrage, deutung, zuordnung), teil
 * (Teil von Anfrage 2, Schritt der Deutung, Art der Zuordnung), text, stop und, wenn aufgezeichnet, sha. Dazu der fertige Prompt
 * des alten Laufs und ob die Baukasten-KI Claude war (dann baut der Server die Anfrage mit dem festen Format, Entscheidung aufbau).
 * Ein Fehler in der Aufzeichnung oder geänderte Anleitungen ($anleitungen: ki_anleitungen() jetzt) stehen in „fehler“ (der Fall ist
 * dann nicht abspielbar); RuntimeException, wenn die Datei fehlt oder zu einem anderen Fall gehört.
 */
function ki_wiedergabe_laden(string $ordner, int $nr, string $titel, array $anleitungen = [], string $wurzel = ''): array
{
    $p = ki_wiedergabe_ordner($ordner) . "/fall-$nr.json";
    if (!is_file($p)) throw new RuntimeException("$p fehlt");
    $d = json_decode((string)file_get_contents($p), true);
    if (!is_array($d) || !is_array($d['protokoll'] ?? null)) throw new RuntimeException("$p ist kein Ergebnis von tests/lauf.php");
    if (($d['titel'] ?? '') !== $titel) throw new RuntimeException("Fall $nr heißt in $p „" . ($d['titel'] ?? '') . "“, im Satz „{$titel}“ (anderer Satz?)");
    $schlange = []; $claude = false; $fehler = ''; $prompt = null;
    $text = fn($j) => $j === null ? '' : (string)json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    foreach ($d['protokoll'] as $e) {
        $wer = $e['wer'] ?? '';
        if ($wer === 'FEHLER' && $fehler === '') $fehler = 'Aufzeichnung trägt einen Fehler: ' . mb_substr((string)($e['text'] ?? ''), 0, 120);
        if ($wer === 'Seite' && str_starts_with((string)($e['text'] ?? ''), "FERTIGER PROMPT:\n")) $prompt = substr((string)$e['text'], strlen("FERTIGER PROMPT:\n"));
        if ($wer === 'KI' && isset($e['roh'])) { // Anfrage 1 bis 4 und ihre Nachfrage: die Antwort wörtlich, vor jeder Prüfung
            // Claude-Format: aufgezeichnet von Claude oder von einer Wiedergabe einer Claude-Aufzeichnung (anbieter_quelle)
            $claude = $claude || in_array('claude', [$e['usage']['anbieter'] ?? '', $e['usage']['anbieter_quelle'] ?? ''], true);
            $teil = (string)($e['anfrage2'] ?? '');
            foreach (array_values((array)$e['roh']) as $i => $roh) {
                $schlange[] = ['art' => $i === 0 ? 'ki' : 'nachfrage', 'teil' => $teil, 'text' => (string)$roh, 'stop' => 'end_turn',
                    'sha' => $i === 0 ? ($e['anfrage_sha256'] ?? null) : ($e['nachfrage_sha256'] ?? null)];
            }
        } elseif ($wer === 'KI' && isset($e['teil'])) { // Zuordnung (zuordnung_ablauf()): aufgezeichnet ist die gelesene Antwort
            if (isset($e['fehler']) && $fehler === '') $fehler = "Zuordnung ohne Antwort aufgezeichnet ({$e['fehler']})";
            // null heißt: die Antwort war kein JSON oder nicht zu Ende (stop_reason); beides liest der Server gleich als unbrauchbar
            $schlange[] = ['art' => 'zuordnung', 'teil' => (string)$e['teil'], 'text' => $text($e['json'] ?? null),
                'stop' => ($e['json'] ?? null) === null ? 'max_tokens' : 'end_turn', 'sha' => $e['anfrage_sha256'] ?? null];
        } elseif ($wer === 'Deutung') {
            if (isset($e['fehler']) && $fehler === '') $fehler = "Deutung ohne Antwort aufgezeichnet ({$e['fehler']})";
            $schlange[] = ['art' => 'deutung', 'teil' => (string)($e['schritt'] ?? ''), 'text' => $text($e['json'] ?? null),
                'stop' => ($e['json'] ?? null) === null ? 'max_tokens' : 'end_turn', 'sha' => $e['anfrage_sha256'] ?? null];
        }
    }
    // Anleitungen: Fingerabdruck der Aufzeichnung gegen jetzt; ohne Fingerabdruck über den Stand des Messlaufs. Geht jedem anderen Grund vor.
    $warnung = '';
    if (is_array($d['anleitungen'] ?? null)) {
        $geaendert = ki_anleitungen_geaendert($d['anleitungen'], $anleitungen);
        if ($geaendert !== []) $fehler = 'Anleitungen seit der Aufzeichnung geändert: ' . implode(', ', $geaendert);
    } else {
        $g = ki_anleitungen_ohne_fingerabdruck($ordner, $wurzel !== '' ? $wurzel : dirname(__DIR__));
        if ($g['fehler'] !== '') $fehler = $g['fehler'];
        $warnung = $g['warnung'];
    }
    // trocken: Aufzeichnung aus der Schein-KI (PB_TROCKEN=1); dort fragt lauf.php nie nach, die Wiedergabe dann auch nicht
    return ['schlange' => $schlange, 'claude' => $claude, 'trocken' => (bool)($d['trocken'] ?? false), 'fehler' => $fehler, 'warnung' => $warnung,
        'prompt' => ($d['fertiger_prompt'] ?? false) ? $prompt : null, 'anzahl' => count($schlange)];
}

/**
 * Die Wiedergabe ohne die aufgezeichneten Antworten der Art $art (PB_KI_ECHT in tests/lauf.php): Diese Anfragen gehen echt an die KI,
 * alle anderen bleiben Wiedergabe und müssen wie sonst passen. Ohne Vergleich mit dem aufgezeichneten Prompt (er kam von der anderen KI).
 */
function ki_wiedergabe_ohne(array $w, string $art): array
{
    $w['schlange'] = array_values(array_filter($w['schlange'], fn($e) => $e['art'] !== $art));
    return ['anzahl' => count($w['schlange']), 'prompt' => null] + $w;
}

/**
 * Nächste aufgezeichnete Antwort für eine Anfrage der Art $art und des Teils $teil, im Format von ki_anfrage(); $sha ist der
 * Fingerabdruck der Anfrage, die der Server jetzt stellen würde. Wirft KiWiedergabeAbbruch, wenn die Aufzeichnung zu Ende ist oder
 * an dieser Stelle etwas anderes steht.
 */
function ki_wiedergabe_holen(array &$w, string $art, string $teil, string $sha): array
{
    $nr = $w['anzahl'] - count($w['schlange']) + 1;
    $was = fn(string $a, string $t) => $a . ($t !== '' ? " ($t)" : '');
    if ($w['schlange'] === []) {
        throw new KiWiedergabeAbbruch("Anfrage $nr " . $was($art, $teil) . ": nicht aufgezeichnet (Aufzeichnung hat {$w['anzahl']} Antworten)");
    }
    $e = $w['schlange'][0];
    if ($e['art'] !== $art || $e['teil'] !== $teil) {
        throw new KiWiedergabeAbbruch("Anfrage $nr: Server fragt " . $was($art, $teil) . ', aufgezeichnet ist ' . $was($e['art'], $e['teil']));
    }
    if ($e['sha'] !== null && $e['sha'] !== $sha) {
        throw new KiWiedergabeAbbruch("Anfrage $nr " . $was($art, $teil) . ': Anfrage anders als aufgezeichnet (Fingerabdruck)');
    }
    array_shift($w['schlange']);
    return ['ok' => true, 'antwort' => ['content' => [['type' => 'text', 'text' => $e['text']]], 'stop_reason' => $e['stop'],
        'usage' => ['anbieter' => 'ki_wiedergabe', 'anbieter_quelle' => $w['claude'] ? 'claude' : 'mistral', 'modell' => MISTRAL_MODELL, 'eu' => false, 'eingabe' => 0, 'cache_lesen' => 0, 'ausgabe' => 0, 'unbekannt' => false],
        '_dauer_s' => 0.0]];
}
