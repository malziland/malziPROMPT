<?php
// Schluss (Entscheidung sieben-bausteine): Zuordnung durch die KI, Server-Prüfung, bei einem Befund des Servers genau ein zweiter Versuch; sonst gilt die
// zusammengesetzte Fassung. Jede Anfrage gegen das Konto, alle in der Frist dieses Aufrufs.

declare(strict_types=1);

/** Eine Zuordnung von der KI, in höchstens $sekunden (so lange gibt ihr zuordnung_ablauf()); null ohne brauchbare Antwort. Protokolliert nur Status und Fehlerart. */
function zuordnung_fragen(array $ki, array &$konto, float $frist, array $nachrichten, int $sekunden): ?array
{
    $grenze = zuordnung_kosten($ki, count($nachrichten) > 1 ? 2 : 1);
    $ende = microtime(true) + $sekunden;
    $einmal = fn(int $s): array => ki_einmal(['nachrichten' => $nachrichten] + $ki, zuordnen_schema(),
        max(1, min($s, (int)floor($ende - microtime(true)))), MISTRAL_TEMPERATUR);
    $r = ki_mit_zweitem_versuch($konto, $frist, $einmal, $grenze, 'Zuordnung: ');
    if ($r === null || !$r['ok']) {
        error_log('malziPROMPT: Zuordnung: ' . ($r['fehler'] ?? 'Frist abgelaufen oder Limit erreicht'));
        return null;
    }
    $a = $r['antwort'];
    if (($a['stop_reason'] ?? '') !== 'end_turn') {
        error_log('malziPROMPT: Zuordnung: ' . ($a['stop_reason'] ?? 'ohne Grund'));
        return null;
    }
    $d = json_decode(antwort_text($a), true);
    return is_array($d) ? $d : null;
}

/** Ordnet alles Gewählte den Bausteinen zu und antwortet mit dem fertigen Prompt. Schein-KI zählt nie als fertiger Prompt. */
function schluss_beantworten(array $auftrag, array $ki, array $konto): never
{
    ['nachrichten' => $nachrichten, 'bau' => $bau, 'frist' => $frist, 'siegel' => $siegel] = $auftrag;
    $frage = function (string $art, array $n, int $sekunden) use ($ki, &$konto, $frist): ?array {
        return zuordnung_fragen($ki, $konto, $frist, $n, $sekunden);
    };
    $kontext = implode(' ', [$nachrichten[0]['content'], ...zuordnung_eingaben($bau)]);
    // die PASST-WENN-Vorschläge der Anfrage 4 aus dem gesiegelten Verlauf: was davon angetippt ist, setzt der Server wörtlich (Entscheidung eckdaten-und-form)
    // und alle Vorschläge, damit der Server weiß, was selbst getippt ist und im Prompt ankommen muss (Entscheidung nichts-geht-verloren)
    $e = zuordnung_ablauf($bau, $nachrichten[0]['content'], $kontext, $frage, $frist, passt_angeboten($nachrichten), vorschlaege_angeboten($nachrichten));
    konto_abrechnen($konto);
    if (!$ki['schein']) {
        prompt_fertig_zaehlen($siegel[count($siegel) - 1]);
    }
    if ($e['fassung'] !== 'zuordnung1' || $e['maengel'] !== []) {
        error_log('malziPROMPT: Schluss: ' . count($e['schritte']) . ' Zuordnung(en), gilt ' . $e['fassung'] . ', ' . count($e['maengel']) . ' Befunde');
    }
    antworten(200, ['ok' => true, 'antwort' => ['prompt' => $e['prompt'], 'geschliffen' => $e['fassung'] !== 'zusammengesetzt']]);
}
