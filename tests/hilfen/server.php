<?php
// Eigener PHP-Server je Abschnitt auf einer Kopie des Testpakets (Schein-KI oder Attrappe, ohne Kosten) und die Anfragen der Seite.
// Wird von tests/lauf_alle.php geladen; $paket kommt von dort, $start steht hier; aufgeräumt wird in aufraeumen.php.

declare(strict_types=1);

function kopie_mit(array $einst, ?array $zaehler = null): string
{
    global $paket, $lauf_ordner;
    $ordner = sys_get_temp_dir() . '/pb-test-' . bin2hex(random_bytes(4));
    $lauf_ordner[] = $ordner;
    // Kopie ohne Schlüssel, Einstellungen und daten/, damit danach nichts gelöscht werden muss
    mkdir("$ordner/intern", 0777, true);
    foreach (glob("$paket/*.*") as $f) {
        copy($f, "$ordner/" . basename($f));
    }
    foreach (array_merge(glob("$paket/intern/*.*"), glob("$paket/intern/{regeln/*,ki,server}/*.php", GLOB_BRACE), ["$paket/intern/.htaccess"]) as $f) {
        if (!in_array(basename($f), ['schluessel.php', 'schluessel_mistral.php', 'einstellungen.php'], true)) {
            is_dir(dirname($zu = $ordner . substr($f, strlen($paket)))) || mkdir(dirname($zu), 0777, true);
            copy($f, $zu);
        }
    }
    $basis = require "$ordner/intern/einstellungen.vorlage.php";
    $alle = array_merge($basis, ['schein_ki' => true], $einst);
    file_put_contents("$ordner/intern/einstellungen.php", '<?php return ' . var_export($alle, true) . ';');
    if ($zaehler !== null) {
        mkdir("$ordner/intern/daten");
        file_put_contents("$ordner/intern/daten/zaehler.json", json_encode($zaehler));
    }
    return $ordner;
}

/** Ein Port, den das System gerade frei meldet (Socket auf Port 0 binden, Port lesen, wieder schließen). */
function freier_port(): int
{
    $s = stream_socket_server('tcp://127.0.0.1:0', $nr, $text);
    if ($s === false) {
        fwrite(STDERR, "Kein freier Port: $text\n");
        exit(1);
    }
    $port = (int)substr(strrchr((string)stream_socket_get_name($s, false), ':'), 1);
    fclose($s);
    return $port;
}

/**
 * Startet einen PHP-Server auf einem freien Port und wartet, bis genau dieser Prozess lauscht. Kein fester Port: Mehrere Läufe
 * nebeneinander (etwa in mehreren Arbeitskopien) kollidieren sonst. Hat ein anderer Prozess den Port inzwischen genommen, endet
 * unser Server sofort; dann mit einem neuen Port noch einmal.
 */
function server(string $ordner, int $arbeiter = 1, string $protokoll = '/dev/null'): array
{
    for ($versuch = 1; $versuch <= 5; $versuch++) {
        $port = freier_port();
        // $arbeiter > 1: mehrere Arbeiter, damit gleichzeitige Anfragen wirklich gleichzeitig laufen; $protokoll: Datei für das Fehlerprotokoll
        $p = proc_open(['php', '-S', "127.0.0.1:$port", '-t', $ordner], [1 => ['file', '/dev/null', 'w'], 2 => ['file', $protokoll, 'a']], $pipes, null, getenv() + ['PHP_CLI_SERVER_WORKERS' => (string)$arbeiter]);
        for ($i = 0; $i < 50; $i++) {
            if (!proc_get_status($p)['running']) {
                break; // Port war doch belegt
            }
            if ($v = @fsockopen('127.0.0.1', $port)) {
                fclose($v);
                usleep(20000);
                if (proc_get_status($p)['running']) {
                    server_merken($p, "127.0.0.1:$port");
                    return [$p, "http://127.0.0.1:$port/api.php"];
                }
                break;
            }
            usleep(100000);
        }
        proc_terminate($p);
    }
    fwrite(STDERR, "Testserver startet nicht (5 Ports versucht)\n");
    exit(1);
}

// Jede Anfrage mit Verlauf trägt die Klasse aus der Klassenwahl (Pflicht, Entscheidung klassenwahl-und-lehrplan); fehlt der Schlüssel, setzt der Test diese ein.
const TEST_KLASSE = '5. Klasse AHS';

/** $kopf: Kopfzeilen der Anfrage; ohne Angabe wie die Seite nur „Content-Type: application/json“ (ein Browser schickt dazu den Origin). */
function anfrage(string $url, $koerper, string $methode = 'POST', array $kopf = ['Content-Type: application/json']): array
{
    if (is_array($koerper) && isset($koerper['nachrichten']) && !array_key_exists('klasse', $koerper)) {
        $koerper['klasse'] = TEST_KLASSE;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $methode, CURLOPT_HTTPHEADER => $kopf]);
    if ($methode === 'POST') curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($koerper) ? $koerper : json_encode($koerper));
    $roh = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    return [$status, json_decode((string)$roh, true), (string)$roh];
}

$start = fn(string $t, string $code = '') => ['nachrichten' => [['role' => 'user', 'content' => $t]], 'klasse' => TEST_KLASSE, 'code' => $code];

/**
 * Die drei KI-Anfragen eines Prompts wie die Seite (Entscheidung ablauf): Idee, gewählte AUFGABE, Antworten bis WOZU. Gibt die drei Antworten,
 * den Verlauf mit sechs Nachrichten und die drei Siegel; 'k' fasst die Fragen aller drei zusammen.
 */
function vier_anfragen(string $url, string $idee, string $klasse = TEST_KLASSE, string $text2 = "Gewählt:\nAUFGABE: x", string $text3 = "Gewählt:\nINHALTE: Big Ben",
    string $text4 = "Gewählt:\nFORM: Höchstens 5 Stichpunkte pro Folie."): array
{
    [, $d1] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => $idee]], 'klasse' => $klasse]);
    $v = [['role' => 'user', 'content' => $idee], ['role' => 'assistant', 'content' => $d1['inhalt'] ?? null], ['role' => 'user', 'content' => $text2]];
    [, $d2] = anfrage($url, ['nachrichten' => $v, 'siegel' => [$d1['siegel'] ?? ''], 'klasse' => $klasse]);
    $v = [...$v, ['role' => 'assistant', 'content' => $d2['inhalt'] ?? null], ['role' => 'user', 'content' => $text3]];
    [, $d3] = anfrage($url, ['nachrichten' => $v, 'siegel' => [$d1['siegel'] ?? '', $d2['siegel'] ?? ''], 'klasse' => $klasse]);
    $v = [...$v, ['role' => 'assistant', 'content' => $d3['inhalt'] ?? null], ['role' => 'user', 'content' => $text4]];
    [, $d4] = anfrage($url, ['nachrichten' => $v, 'siegel' => [$d1['siegel'] ?? '', $d2['siegel'] ?? '', $d3['siegel'] ?? ''], 'klasse' => $klasse]);
    $v[] = ['role' => 'assistant', 'content' => $d4['inhalt'] ?? null];
    return ['d1' => $d1, 'd2' => $d2, 'd3' => $d3, 'd4' => $d4, 'verlauf' => $v, 'siegel' => [$d1['siegel'] ?? '', $d2['siegel'] ?? '', $d3['siegel'] ?? '', $d4['siegel'] ?? ''],
        'k' => ($d1['antwort'] ?? []) + ($d2['antwort'] ?? []) + ($d3['antwort'] ?? []) + ($d4['antwort'] ?? [])];
}
