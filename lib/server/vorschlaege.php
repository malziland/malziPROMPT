<?php
// Vorschläge einer Stufe (Anfrage 1 bis 4): fragen, auswerten, bei unbrauchbarer Antwort ein Neuversuch, gesiegelt antworten.

declare(strict_types=1);

/** Stellt die Anfrage der Stufe: [Antwort, Dauer in Sekunden]. Ohne Antwort endet der Aufruf. */
function vorschlaege_fragen(array $auftrag, array $ki, array &$konto, float $reserve): array
{
    $einmal = fn(int $sekunden): array => ki_einmal($ki, $auftrag['schema'], $sekunden, MISTRAL_TEMPERATUR);
    $beginn = microtime(true);
    $r = ki_mit_zweitem_versuch($konto, $auftrag['frist'], $einmal, $reserve, '') ?? ['ok' => false, 'fehler' => 'Frist abgelaufen', 'netz' => 28];
    $dauer = microtime(true) - $beginn;
    konto_abrechnen($konto);
    if (!$r['ok']) {
        error_log('malziPROMPT: ' . $r['fehler']);
        if (($r['netz'] ?? 0) === 28) { // Frist abgelaufen: dieselbe Meldung wie auf der Seite, wenn sie nicht mehr wartet
            fehler(504, 'zeit', 'Die KI hat zu lange gebraucht. Versuch es nochmal.');
        }
        fehler(502, 'ki', 'Die KI antwortet gerade nicht. Versuch es gleich nochmal.');
    }
    return [$r['antwort'], $dauer];
}

/**
 * Unbrauchbare Antwort (Entscheidung ablauf): genau ein Neuversuch mit derselben Anfrage (Verlauf, System, Format, Grenze), bevor die Seite
 * „Da ist etwas durcheinandergekommen“ zeigt. Wie die Nachfrage nur, wenn von der Frist noch so viel übrig ist, wie die erste Anfrage
 * brauchte, und ihre Obergrenze reserviert werden kann; danach verbucht und abgerechnet. Die neue Antwort geht durch dieselbe
 * Auswertung, mit eigener Nachfrage, wenn die Zeit dafür reicht. Kein dritter Versuch. Ins Protokoll nur der Grund, nie Text.
 */
function vorschlaege_neuversuch(string $grund, float $dauer, array $auftrag, array $ki, array &$konto, float $reserve): array
{
    $sek = ki_zeit_fuer_weitere($auftrag['frist'], $dauer);
    if ($sek === null || !konto_reservieren($konto, $reserve)) {
        error_log("malziPROMPT: $grund, kein zweiter Versuch (Frist oder Limit)");
        fehler(502, 'ki', 'Da ist etwas durcheinandergekommen. Versuch es nochmal.');
    }
    error_log("malziPROMPT: $grund, zweiter Versuch");
    $beginn = microtime(true);
    $r = ki_einmal($ki, $auftrag['schema'], $sek, MISTRAL_TEMPERATUR);
    konto_verbuchen($konto, $r, $reserve);
    konto_abrechnen($konto);
    $daten = $r['ok'] ? antwort_auswerten($r['antwort'], microtime(true) - $beginn, $auftrag, $ki, $konto) : $r['fehler'];
    if (is_string($daten)) {
        error_log("malziPROMPT: $daten, zweiter Versuch gescheitert");
        fehler(502, 'ki', 'Da ist etwas durcheinandergekommen. Versuch es nochmal.');
    }
    return $daten;
}

/** Was nur der Server setzt, so steht es im Verlauf und unter dem Siegel: geprüfte Eckdaten (Entscheidung ablauf) und die Herkunft aus dem Lehrplan (Entscheidung klassenwahl-und-lehrplan). */
function vorschlaege_ergaenzen(array $daten, array $auftrag): array
{
    $felder = $auftrag['schema']['properties'];
    if (isset($felder['aufgabe'])) { // Lücke und Eckdaten-Seite je AUFGABE-Vorschlag: Fragen und Werte von der KI, in die Form der Seite gebracht
        $daten = aufgabe_fakten($daten);
    }
    if (isset($felder['luecke'])) { // dasselbe für eine selbst geschriebene AUFGABE (Entscheidung ablauf)
        $daten = anfrage2_fakten($daten);
    }
    if (isset($felder['inhalte'])) {
        $daten = lehrplan_ergaenzen($daten, $auftrag['nachrichten'], $auftrag['klasse']);
    }
    return $daten;
}

/** Fragt die KI nach den Vorschlägen dieser Stufe und antwortet mit ihnen und dem Siegel. */
function vorschlaege_beantworten(array $auftrag, array $ki, array $konto, float $reserve): never
{
    [$antwort, $dauer] = vorschlaege_fragen($auftrag, $ki, $konto, $reserve);
    $daten = antwort_auswerten($antwort, $dauer, $auftrag, $ki, $konto);
    if (is_string($daten)) {
        $daten = vorschlaege_neuversuch($daten, $dauer, $auftrag, $ki, $konto, $reserve);
    }
    $daten = vorschlaege_ergaenzen($daten, $auftrag);
    // Die Seite schickt die Antwort beim nächsten Mal genau so mit, wie sie sie bekommen hat: geglättet und abgesichert.
    $inhalt = [['type' => 'text', 'text' => json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]];
    antworten(200, ['ok' => true, 'antwort' => $daten, 'inhalt' => $inhalt,
        'siegel' => siegel([...$auftrag['nachrichten'], ['role' => 'assistant', 'content' => $inhalt]], $auftrag['klasse'])]);
}
