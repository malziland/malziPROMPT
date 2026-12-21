<?php
// Siegel über den Verlauf (Entscheidung schnittstelle) und Kurzwert der Herkunft, beide mit dem geheimen Wert dieses Servers.

declare(strict_types=1);

/** Geheimer Wert dieses Servers für die Siegel. Wird beim ersten Aufruf erzeugt und nie verschickt. */
function geheimnis(): string
{
    static $g = null;
    if ($g !== null) {
        return $g;
    }
    $datei = INTERN . '/daten/geheimnis.php';
    if (!is_file($datei)) {
        if (!is_dir(INTERN . '/daten')) {
            @mkdir(INTERN . '/daten', 0775, true);
        }
        // Unter der Sperre der Zähler: Nur ein Aufruf legt an, wer danach kommt, findet die Datei. Erst vollständig schreiben,
        // dann in einem Schritt umbenennen, damit niemand eine halbe Datei liest. rename() und flock() hat jeder Webspace.
        $sperre = @fopen(INTERN . '/daten/zaehler.lock', 'c');
        if ($sperre !== false && flock($sperre, LOCK_EX)) {
            if (!is_file($datei)) {
                $tmp = $datei . '.neu';
                $text = "<?php return '" . bin2hex(random_bytes(32)) . "';";
                if (@file_put_contents($tmp, $text) !== strlen($text) || !@rename($tmp, $datei)) {
                    @unlink($tmp);
                    error_log('malziPROMPT: intern/daten/geheimnis.php konnte nicht angelegt werden');
                }
            }
            flock($sperre, LOCK_UN);
        }
        if ($sperre !== false) {
            fclose($sperre);
        }
    }
    $g = is_file($datei) ? include $datei : null;
    if (!is_string($g) || strlen($g) !== 64) {
        fehler(500, 'zaehler', 'Gerade geht es nicht. Versuch es gleich nochmal.');
    }
    return $g;
}

/** Siegel über die gewählte Klasse und einen Verlauf, der mit einer KI-Antwort endet. */
function siegel(array $verlauf, string $klasse): string
{
    return hash_hmac('sha256', 'verlauf-v9|' . $klasse . '|' . json_encode($verlauf, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), geheimnis());
}

/**
 * Der Anschluss zu einer IP-Adresse: bei IPv6 die ersten 64 Bit, denn einen solchen Bereich bekommt jeder Haushalt, und der Rest wechselt
 * beliebig; eine IPv4-Adresse (auch als ::ffff:1.2.3.4) ganz. Was keine Adresse ist, bleibt, wie es ist.
 */
function anschluss(string $ip): string
{
    $roh = filter_var($ip, FILTER_VALIDATE_IP) === false ? false : inet_pton($ip);
    if ($roh === false || strlen($roh) === 4) {
        return $ip;
    }
    return str_starts_with($roh, str_repeat("\0", 10) . "\xff\xff") ? (string)inet_ntop(substr($roh, 12)) : bin2hex(substr($roh, 0, 8)) . '/64';
}

/** Pseudonymer Kurzwert der Herkunft: HMAC des Anschlusses (anschluss()) mit Datum und Siegel-Geheimnis. Ohne das Geheimnis nicht auf die IP zurückzuführen; nur am selben Tag gleich. */
function herkunft(): string
{
    $ip = anschluss((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return substr(hash_hmac('sha256', 'herkunft|' . date('Y-m-d') . '|' . $ip, geheimnis()), 0, 16);
}

/**
 * Jede Antwort der KI trägt ein Siegel dieses Servers über die Klasse und den ganzen Verlauf bis zu dieser Antwort. So kann niemand
 * erfundene KI-Antworten einschmuggeln, keine echte Antwort in ein anderes Gespräch oder an eine andere Stelle verpflanzen (etwa um die
 * Bauten-Zählung zu umgehen) und die Klasse nicht nachträglich tauschen. Stimmt eines nicht, endet die Anfrage.
 */
function siegel_pruefen(mixed $siegel, array $nachrichten, string $klasse): array
{
    $ki_stellen = array_keys(array_filter($nachrichten, fn($m) => $m['role'] === 'assistant'));
    if (!is_array($siegel) || !array_is_list($siegel) || count($siegel) !== count($ki_stellen)) {
        fehler(400, 'format', 'Ungültige Anfrage: Siegel');
    }
    foreach ($ki_stellen as $i => $stelle) {
        if (!is_string($siegel[$i]) || !hash_equals(siegel(array_slice($nachrichten, 0, $stelle + 1), $klasse), $siegel[$i])) {
            fehler(400, 'format', 'Ungültige Anfrage: Siegel');
        }
    }
    return $siegel;
}
