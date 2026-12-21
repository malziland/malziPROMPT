<?php
// Antworten an die Seite: Erfolg, Fehler und das Ende bei einer unerwarteten Ausnahme. Protokolliert wird nie Text der Person oder der KI.

declare(strict_types=1);

function antworten(int $status, array $daten): never
{
    http_response_code($status);
    echo json_encode($daten, JSON_UNESCAPED_UNICODE);
    exit;
}

function fehler(int $status, string $art, string $meldung): never
{
    // Ist die KI gescheitert (502, 504), ohne dass dieser Aufruf etwas gekostet hat, zählt er nicht gegen den Workshop-Code.
    // Was Geld gekostet hat, zählt immer: Sonst würde eine Störung mit Code das ganze Tageslimit aufbrauchen.
    if (in_array($status, [502, 504], true) && isset($GLOBALS['code_zurueck'])) {
        ($GLOBALS['code_zurueck'])();
    }
    antworten($status, ['ok' => false, 'fehler' => $art, 'meldung' => $meldung]);
}

/**
 * Scheitert die Mustermaschine außerhalb einer Prüfung (MusterFehler, lib/regeln/text/muster.php), endet die Anfrage mit einer sauberen
 * JSON-Antwort statt einer leeren 500er; ins Protokoll kam die Fehlerart schon in muster_fehler(), hier nur die Klasse, nie Text.
 */
function ausnahme_beantworten(Throwable $e): never
{
    if (!$e instanceof MusterFehler) {
        error_log('malziPROMPT: unerwarteter Fehler ' . get_class($e));
    }
    fehler(500, $e instanceof MusterFehler ? 'muster' : 'intern', 'Gerade geht es nicht. Versuch es gleich nochmal.');
}
