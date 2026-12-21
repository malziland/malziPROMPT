<?php
// Was an die KI geht und wie oft: Anleitung, Nachrichten, Antwortformat, Obergrenze der Kosten, zweiter Versuch.

declare(strict_types=1);

/** Die Anleitung an die KI für einen Auftrag. */
function ki_anleitung(array $auftrag): string
{
    if ($auftrag['deuten'] !== null) {
        return file_get_contents(INTERN . '/deuten.txt');
    }
    return $auftrag['bau'] === null ? file_get_contents(INTERN . '/system-prompt.txt') : zuordnen_system((string)file_get_contents(INTERN . '/zuordnen.txt'));
}

/** Die Nachrichten an die KI: Anfrage 1 bis 4 mit der Klasse vor der ersten (Entscheidung klassenwahl-und-lehrplan); der Schluss bekommt sie als festen Satz (zuordnen_eingabe()). */
function ki_nachrichten(array $auftrag): array
{
    ['nachrichten' => $nachrichten, 'bau' => $bau] = $auftrag;
    if ($bau !== null) {
        return [['role' => 'user', 'content' => zuordnen_eingabe($bau, $nachrichten[0]['content'])]];
    }
    return $auftrag['deuten'] !== null ? $nachrichten : ki_verlauf($nachrichten, $auftrag['klasse']);
}

/**
 * Alles, was eine KI-Anfrage dieses Auftrags braucht: $anbieter (anbieter_waehlen()) und einst, system, nachrichten, format, max_token,
 * format_bytes, eingabe_bytes. Claude bekommt bei Anfrage 1 bis 4 ein festes Format seiner Gruppe (Entscheidung aufbau), damit die Anleitung im
 * Zwischenspeicher bleibt, und die Zeile, welches Teil-Schema gilt; geprüft wird gegen das Schema des Auftrags. Mistral, Deutung und
 * Zuordnung bekommen das Schema selbst.
 */
function ki_vorbereiten(array $auftrag, array $anbieter, array $einst, int $koerper_bytes): array
{
    $system = ki_anleitung($auftrag);
    $nachrichten = ki_nachrichten($auftrag);
    $format = $auftrag['schema'];
    if ($anbieter['anbieter'] === 'claude' && $auftrag['bau'] === null && $auftrag['deuten'] === null) {
        $nachrichten = antwortformat_hinweise($nachrichten, $auftrag['schema']);
        $format = antwortformat_fuer($auftrag['schema']);
    }
    // Eingabe-Bytes: das Größere aus Anfragekörper und dem, was wirklich an die KI geht (bei Deutung und Zuordnung baut der Server den Text),
    // dazu das feste Antwortformat (Entscheidung aufbau): Claude liest es als Teil der Eingabe, und es ist ein Mehrfaches eines Teil-Schemas, das nicht
    // mitzählt
    $format_bytes = $format === $auftrag['schema'] ? 0 : strlen((string)json_encode($format, JSON_UNESCAPED_UNICODE));
    return $anbieter + ['einst' => $einst, 'system' => $system, 'nachrichten' => $nachrichten, 'format' => $format,
        'max_token' => $auftrag['deuten'] !== null ? DEUTEN_AUSGABE_TOKEN : ($auftrag['bau'] !== null ? ZUORDNEN_AUSGABE_TOKEN : MAX_AUSGABE_TOKEN),
        'format_bytes' => $format_bytes,
        'eingabe_bytes' => max($koerper_bytes, strlen((string)json_encode($nachrichten, JSON_UNESCAPED_UNICODE))) + strlen($system) + $format_bytes];
}

/** Obergrenze der Kosten einer Anfrage mit so vielen Bytes Eingabe und Token Ausgabe. */
function ki_obergrenze(array $ki, int $bytes, int $token): float
{
    return ki_kosten_obergrenze_eur($ki['anbieter'], $bytes, $token, $ki['einst']);
}

/** Was ein Auftrag vorab reserviert: eine Anfrage, beim Schluss beide möglichen Zuordnungen. */
function ki_reserve(array $auftrag, array $ki): float
{
    return $auftrag['bau'] === null ? ki_obergrenze($ki, $ki['eingabe_bytes'], $ki['max_token']) : zuordnung_kosten($ki, 1) + zuordnung_kosten($ki, 2);
}

/** Obergrenze der ersten oder zweiten Zuordnung; die zweite trägt die erste Antwort und die Befunde mit. */
function zuordnung_kosten(array $ki, int $versuch): float
{
    $bytes = $ki['eingabe_bytes'];
    return ki_obergrenze($ki, $versuch === 1 ? $bytes : 2 * $bytes + 4 * ZUORDNEN_AUSGABE_TOKEN + 2000, ZUORDNEN_AUSGABE_TOKEN);
}

/** Die vorbereitete Anfrage einmal schicken. $schema: das Schema des Auftrags (die Schein-KI antwortet danach). */
function ki_einmal(array $ki, array $schema, int $sekunden, float $temperatur): array
{
    return $ki['schein'] ? schein_anfrage($ki['nachrichten'], $schema)
        : ki_frage($ki['anbieter'], $ki['schluessel'], $ki['system'], $ki['nachrichten'], $ki['max_token'], $ki['format'], $ki['einst'], $sekunden, $temperatur);
}

/**
 * Eine KI-Anfrage mit höchstens einem zweiten Versuch nach Fehler 5xx oder Zeitüberschreitung (ki_nochmal()). Beide sind vorher
 * reserviert und danach verbucht, beide laufen nur in der Zeit, die von der Frist übrig ist. $einmal(int $sekunden) liefert ein
 * Ergebnis wie ki_frage(). null: keine Zeit mehr oder keine Reservierung möglich.
 */
function ki_mit_zweitem_versuch(array &$konto, float $frist, callable $einmal, float $grenze, string $was): ?array
{
    if (frist_rest($frist) < 1 || !konto_reservieren($konto, $grenze)) {
        return null;
    }
    $r = $einmal(frist_rest($frist));
    konto_verbuchen($konto, $r, $grenze);
    if (ki_nochmal($r)) {
        $sek = frist_rest($frist) - (int)ceil(KI_PAUSE_S) - 1; // eine Sekunde Luft für Prüfung und Abrechnung
        if ($sek >= KI_REST_MIN_S && konto_reservieren($konto, $grenze)) {
            error_log("malziPROMPT: $was{$r['fehler']}, zweiter Versuch");
            usleep((int)(KI_PAUSE_S * 1000000));
            $r = $einmal($sek);
            konto_verbuchen($konto, $r, $grenze);
        }
    }
    return $r;
}

/** Reicht die Zeit für eine weitere Anfrage? Sekunden, wenn von der Frist noch so viel übrig ist, wie die vorige brauchte, sonst null. */
function ki_zeit_fuer_weitere(float $frist, float $dauer): ?int
{
    $sek = frist_rest($frist) - 1; // eine Sekunde Luft für Prüfung und Abrechnung
    return $sek >= max(KI_REST_MIN_S, (int)ceil($dauer)) ? $sek : null;
}
