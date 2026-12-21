<?php
// Deutung einer freien Eingabe (Entscheidung ablauf): Anfrage und Antwort.

declare(strict_types=1);

/**
 * Fragt die KI und antwortet. Deutung ist Zugabe: Ohne brauchbare Antwort gilt die Deutung allein aus der Eingabe, nur Nummern und
 * gesäuberte Wörter (deutung_ersatz()), nie Rohtext. Ins Protokoll nur der Grund, nie Text.
 */
function deutung_beantworten(array $auftrag, array $ki, array $konto, float $reserve): never
{
    $einmal = fn(int $sekunden): array => ki_einmal($ki, $auftrag['schema'], $sekunden, MISTRAL_TEMPERATUR_DEUTUNG);
    $r = ki_mit_zweitem_versuch($konto, $auftrag['frist'], $einmal, $reserve, 'Deutung: ') ?? ['ok' => false, 'fehler' => 'Frist abgelaufen'];
    konto_abrechnen($konto);
    if (!$r['ok']) {
        error_log('malziPROMPT: Deutung: ' . $r['fehler']);
        antworten(200, ['ok' => true, 'deutung' => deutung_ersatz($auftrag['deuten'])]);
    }
    $a = $r['antwort'];
    // Nur eine Deutung, die vollständig ist und die strenge Prüfung besteht
    $deutung = deutung_pruefen(($a['stop_reason'] ?? '') === 'end_turn' ? json_decode(antwort_text($a), true) : null, $auftrag['deuten']);
    if (is_string($deutung)) {
        error_log("malziPROMPT: Deutung verworfen ($deutung), Ersatz aus der Eingabe");
        $deutung = deutung_ersatz($auftrag['deuten']);
    }
    antworten(200, ['ok' => true, 'deutung' => $deutung]);
}
