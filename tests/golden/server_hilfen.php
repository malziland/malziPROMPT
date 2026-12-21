<?php
// Testserver und Anfragen für die goldenen Antworten (server.php): Kopie des Testpakets mit Schein-KI, freier Port.

declare(strict_types=1);
require_once dirname(__DIR__) . '/hilfen/aufraeumen.php';
const GOLDEN_KLASSE = '5. Klasse AHS';
const GOLDEN_KOPF = ['content-type', 'cache-control', 'x-content-type-options', 'referrer-policy', 'allow', 'retry-after', 'x-powered-by'];

/** Kopie des Testpakets ohne Schlüssel, Einstellungen und Zähler. */
function golden_kopie(): string
{
    $paket = dirname(__DIR__, 2) . '/dist/malziprompt-test';
    $ziel = sys_get_temp_dir() . '/pb-golden-server-' . bin2hex(random_bytes(4));
    $GLOBALS['lauf_ordner'][] = $ziel;
    mkdir("$ziel/intern", 0777, true);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($paket, FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = substr($f->getPathname(), strlen($paket) + 1);
        if (preg_match('~^intern/(daten/|schluessel|einstellungen\.php$)~', $rel) !== 1) {
            @mkdir(dirname("$ziel/$rel"), 0777, true);
            copy($f->getPathname(), "$ziel/$rel");
        }
    }
    $einst = ['schein_ki' => true] + require "$ziel/intern/einstellungen.vorlage.php";
    file_put_contents("$ziel/intern/einstellungen.php", '<?php return ' . var_export($einst, true) . ';');
    return $ziel;
}

/** [Prozess, Anfrage-Funktion]; die Funktion gibt Status, Kopfzeilen und Text zurück. */
function golden_server(): array
{
    $ordner = golden_kopie();
    for ($versuch = 0; $versuch < 5; $versuch++) {
        $s = stream_socket_server('tcp://127.0.0.1:0');
        $adresse = (string)stream_socket_get_name($s, false);
        fclose($s);
        $p = proc_open(['php', '-S', $adresse, '-t', $ordner], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $rohre);
        for ($i = 0; $i < 100 && proc_get_status($p)['running']; $i++) {
            if ($v = @stream_socket_client("tcp://$adresse", $nr, $text, 1)) {
                fclose($v);
                server_merken($p, $adresse);
                return [$p, fn(mixed ...$a) => golden_anfrage("http://$adresse/api.php", ...$a)];
            }
            usleep(50000);
        }
        proc_terminate($p);
    }
    fwrite(STDERR, "Testserver startet nicht\n");
    exit(1);
}

function golden_anfrage(string $url, array|string $koerper, string $methode = 'POST', array $kopf = ['Content-Type: application/json']): array
{
    if (is_array($koerper) && isset($koerper['nachrichten'])) {
        $koerper += ['klasse' => GOLDEN_KLASSE];
    }
    $koepfe = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $methode, CURLOPT_HTTPHEADER => $kopf,
        CURLOPT_HEADERFUNCTION => function ($ch, string $z) use (&$koepfe): int {
            [$name, $wert] = explode(':', $z, 2) + [1 => ''];
            if (in_array(strtolower($name), GOLDEN_KOPF, true)) {
                $koepfe[strtolower($name)] = trim($wert);
            }
            return strlen($z);
        }]);
    if ($methode === 'POST') {
        curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($koerper) ? $koerper : json_encode($koerper, JSON_UNESCAPED_UNICODE));
    }
    $roh = (string)curl_exec($ch);
    ksort($koepfe);
    return ['status' => curl_getinfo($ch, CURLINFO_HTTP_CODE), 'kopf' => $koepfe, 'roh' => $roh];
}
