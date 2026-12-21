<?php
// Eine Antwort der KI mit Vorschlägen auswerten: schneiden, ergänzen, prüfen, glätten, bei Mängeln einmal nachfragen, wählen.

declare(strict_types=1);

/** Der Text der Antwort als Daten: Code-Reste im Knopftext geschnitten (Entscheidung ablauf), Sätze gleich dem Knopf ergänzt (Entscheidung ablauf). */
function antwort_daten(array $antwort, array $schema): mixed
{
    $daten = json_decode(antwort_text($antwort), true);
    return is_array($daten) ? antwort_ergaenzen(code_reste_saeubern($daten), $schema) : $daten;
}

/**
 * Was die Person geschrieben oder gewählt hat, als ein Text: kontext für die Mängelprüfung, ohne die Eckdaten-Zeile von Anfrage 3
 * (Entscheidung ablauf): Ihre Werte sind gewählt, FORM leitet daraus andere Mengen ab („1 Minute pro Folie“ bei 5 Minuten), die kein Widerspruch zu
 * einer getippten Zahl sind. Der Teil „lage“ von Anfrage 2 (Entscheidung fragen) soll die Eckdaten dagegen aufgreifen: Solange er die letzte Nachricht
 * ist, gehört seine Zeile zum kontext. vorlage für PASST WENN (Entscheidung eckdaten-und-form) mit dieser Zeile. Nie die Knöpfe der KI.
 */
function antwort_bezug(array $nachrichten): array
{
    $texte = array_map(fn($m) => is_string($m['content']) ? $m['content'] : implode(' ', array_column((array)$m['content'], 'text')),
        array_filter($nachrichten, fn($m) => $m['role'] === 'user'));
    $ab3 = count($texte) > 2 ? array_map(fn($t) => (string)muster_replace('/^' . ANFRAGE3_ECKDATEN . '.*$/mu', '', $t), $texte) : $texte;
    return ['kontext' => implode(' ', $ab3), 'vorlage' => implode("\n", $texte)];
}

/**
 * Was antwort_absichern() kürzen oder streichen müsste (PASST WENN nicht prüfbar, Inhalt im falschen Baustein, Rechenweg ohne Rechnen):
 * einmal neu fragen, für beide Anbieter gleich. Die Nachfrage ist eine eigene KI-Anfrage mit eigener Reservierung. Sie startet nur, wenn
 * von der Frist noch so viel übrig ist, wie die Anfrage der ersten Antwort brauchte ($dauer). null: keine oder keine brauchbare zweite Antwort.
 */
function antwort_zweite(array $daten, float $dauer, array $auftrag, array $ki, array &$konto, array $bezug): ?array
{
    $n2 = antwort_nachfrage($ki['nachrichten'], $daten, $bezug['kontext'], $bezug['vorlage'], $auftrag['schema']);
    $grenze = ki_obergrenze($ki, strlen((string)json_encode($n2, JSON_UNESCAPED_UNICODE)) + strlen($ki['system']) + $ki['format_bytes'], MAX_AUSGABE_TOKEN);
    $sek = ki_zeit_fuer_weitere($auftrag['frist'], $dauer);
    if ($sek === null || !konto_reservieren($konto, $grenze)) {
        error_log('malziPROMPT: Nachfrage ausgelassen (Frist oder Limit)');
        return null;
    }
    $r = ki_einmal(['nachrichten' => $n2] + $ki, $auftrag['schema'], $sek, MISTRAL_TEMPERATUR);
    konto_verbuchen($konto, $r, $grenze);
    konto_abrechnen($konto);
    if (!$r['ok']) {
        error_log('malziPROMPT: Nachfrage: ' . $r['fehler']);
        return null;
    }
    $zweite = antwort_daten($r['antwort'], $auftrag['schema']);
    return is_array($zweite) && ($r['antwort']['stop_reason'] ?? '') === 'end_turn' && antwort_pruefen($zweite, $auftrag['schema']) === null
        ? antwort_glaetten($zweite) : null;
}

/**
 * Die geltende Antwort oder, wenn sie unbrauchbar ist, der Grund (nur Fehlerart und Feldnamen, nie Text): (a) antwort_pruefen() scheitert,
 * auch „kein JSON“; (b) nach antwort_waehlen() fehlt jeder lesbare Vorschlag eines Feldes, das die Seite braucht (vorschlaege_fehlen()).
 * Ablehnung (422) und abgeschnittene Antwort (502) enden hier. $dauer: wie lange die KI-Anfrage dieser Antwort brauchte. Welche Antwort
 * nach einer Nachfrage gilt und wie gestrichene Vorschläge aus der anderen auf drei aufgefüllt werden, entscheidet antwort_waehlen().
 */
function antwort_auswerten(array $antwort, float $dauer, array $auftrag, array $ki, array &$konto): array|string
{
    if (($antwort['stop_reason'] ?? '') === 'refusal') {
        fehler(422, 'abgelehnt', 'Dabei kann ich nicht helfen. Schreib deine Idee oder deine letzte Antwort anders.');
    }
    if (($antwort['stop_reason'] ?? '') === 'max_tokens') {
        fehler(502, 'ki', 'Die Antwort ist zu lang geworden. Versuch es nochmal.');
    }
    $schema = $auftrag['schema'];
    $daten = antwort_daten($antwort, $schema);
    $problem = is_array($daten) ? antwort_pruefen($daten, $schema) : 'kein JSON';
    if ($problem !== null) {
        return "Antwort unbrauchbar ($problem)";
    }
    $bezug = antwort_bezug($auftrag['nachrichten']);
    $daten = antwort_glaetten($daten);
    $nachfragen = maengel_neu_fragen(antwort_maengel($daten, $schema, $bezug['kontext'], $bezug['vorlage'])) && !$ki['schein'];
    $zweite = $nachfragen ? antwort_zweite($daten, $dauer, $auftrag, $ki, $konto, $bezug) : null;
    $daten = umfang_nach_art(antwort_waehlen($daten, $zweite, $schema, $bezug['kontext'], $bezug['vorlage']), $auftrag['nachrichten']);
    // Kein Knopf zeigt Code: Fehlt nach dem Streichen jeder Vorschlag, wo die Seite einen braucht, ist die Antwort unbrauchbar
    $leer = vorschlaege_fehlen($daten, $schema);
    return $leer !== [] ? 'Antwort unbrauchbar (keine lesbaren Vorschläge ' . implode(', ', $leer) . ')' : $daten;
}
