<?php
// Wer fragen darf und womit: Workshop-Code und Schlüssel des Anbieters.

declare(strict_types=1);

/** Der Workshop-Code, wenn die Einstellungen einen verlangen: code ('offen' ohne Code-Pflicht) und max_bauten (dann null: nur der Tagesdeckel). */
function code_pruefen(array $einst, mixed $code): array
{
    if (empty($einst['code_pflicht'])) {
        return ['code' => 'offen', 'max_bauten' => null];
    }
    $eingabe = is_string($code) ? strtoupper(trim($code)) : ''; // anderes als Text ist kein Code
    $codes = array_change_key_case($einst['codes'] ?? [], CASE_UPPER);
    if ($eingabe === '' || !isset($codes[$eingabe])) {
        if ($eingabe !== '') {
            usleep(1500000); // bremst das Durchprobieren von Codes
        }
        fehler(401, 'code', $eingabe === '' ? 'Für diesen Baukasten brauchst du einen Workshop-Code.' : 'Diesen Code kenne ich nicht. Schau nochmal nach.');
    }
    if (date('Y-m-d') > (string)$codes[$eingabe]['gueltig_bis']) {
        fehler(401, 'code', 'Dieser Code ist abgelaufen.');
    }
    return ['code' => $eingabe, 'max_bauten' => (int)$codes[$eingabe]['max_bauten']];
}

/** Der eingestellte Anbieter mit seinem Schlüssel; mit Schein-KI ohne Schlüssel. */
function anbieter_waehlen(array $einst): array
{
    $schein = !empty($einst['schein_ki']);
    $anbieter = ($einst['anbieter'] ?? einstellungen_vorlage()['anbieter']) === 'mistral' ? 'mistral' : 'claude'; // fehlt die Zeile, gilt die Vorgabe
    $schluessel = match (true) {
        $schein => '',
        $anbieter === 'mistral' => mistral_schluessel_laden(INTERN . '/schluessel_mistral.php'),
        default => schluessel_laden(INTERN . '/schluessel.php'),
    };
    if ($schluessel === null) {
        error_log('malziPROMPT: Schlüssel für ' . $anbieter . ' fehlt oder ist ungültig');
        fehler(503, 'nicht_eingerichtet', 'Der Baukasten ist noch nicht fertig eingerichtet.');
    }
    return ['schein' => $schein, 'anbieter' => $anbieter, 'schluessel' => $schluessel];
}
