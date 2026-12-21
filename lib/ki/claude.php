<?php
// Anfrage an die Anthropic-API (Messages API), ohne Zusatzpakete.
// Bewusst direktes HTTP statt des PHP-SDK: Auf einfachem PHP-Webspace gibt es oft kein Composer.
// Die Weiche zwischen den Anbietern und das Senden: lib/ki/frage.php.

declare(strict_types=1);

const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';
const CLAUDE_API_VERSION = '2026-10-21';
const CLAUDE_MODELL = 'claude-haiku-5-5'; // nur Ersatz, wenn die Einstellung fehlt; gewählt wird in den Einstellungen ('claude_modell')
const CLAUDE_AUFWAND = ['low', 'medium', 'high']; // zulässige Werte für 'claude_aufwand' (output_config.effort); alles andere gilt als 'low'

// Preise in US-Dollar je 1 Mio. Token (platform.claude.com/docs/en/about-claude/pricing, Stand 29.11.2026).
// Schlüssel ist der Anfang der Modell-ID; unbekannte Modelle rechnen mit dem teuersten bekannten Preis (claude_preis()).
// Cache schreiben: 1,25-fach der Eingabe, 5 Minuten gültig; Cache lesen: Haiku 0,1-fach, Sonnet und Opus 0,05-fach.
// Haiku 5.5 hat für Prompts über 100.000 Token eine zweite Preisstufe (0,50 / 2,50); unsere Anfragen bleiben weit darunter.
const CLAUDE_PREISE_USD = [
    'claude-haiku-5-5' => ['eingabe' => 0.10, 'ausgabe' => 0.50, 'cache_lesen' => 0.01, 'cache_schreiben' => 0.125],
    'claude-sonnet-5-5' => ['eingabe' => 2.00, 'ausgabe' => 10.00, 'cache_lesen' => 0.10, 'cache_schreiben' => 2.50],
    // Opus 5.5: Preis aus der Claude-API-Referenz (Stand 02.12.2026), Cache lesen 0,05 × Eingabe, schreiben 1,25 × Eingabe; denkt immer mit.
    'claude-opus-5-5' => ['eingabe' => 4.00, 'ausgabe' => 20.00, 'cache_lesen' => 0.20, 'cache_schreiben' => 5.00],
];

/** Preisliste für eine Claude-Modell-ID; unbekannt: der teuerste bekannte Preis, damit Limit und Reservierung nie zu niedrig rechnen. */
function claude_preis(string $modell): array
{
    foreach (CLAUDE_PREISE_USD as $anfang => $preis) {
        if (str_starts_with($modell, $anfang)) {
            return $preis;
        }
    }
    $teuerst = CLAUDE_PREISE_USD['claude-sonnet-5-5'];
    foreach (CLAUDE_PREISE_USD as $preis) {
        if ($preis['ausgabe'] > $teuerst['ausgabe']) {
            $teuerst = $preis;
        }
    }
    return $teuerst;
}

/** Modell aus den Einstellungen ('claude_modell'), sonst CLAUDE_MODELL. */
function claude_modell(array $einst): string
{
    $m = trim((string)($einst['claude_modell'] ?? ''));
    return $m !== '' ? $m : CLAUDE_MODELL;
}

/**
 * Aufwand aus den Einstellungen: low, medium oder high; alles andere gilt als low. Für eine Anfrage, deren Antwortformat $schema ein Feld
 * aus 'claude_aufwand_schritte' hat (inhalte, umfang), gilt der Wert dort (Entscheidung fragen), sonst 'claude_aufwand'.
 */
function claude_aufwand(array $einst, ?array $schema = null): string
{
    $a = (string)($einst['claude_aufwand'] ?? 'low');
    $schritte = array_intersect_key((array)($einst['claude_aufwand_schritte'] ?? []), (array)($schema['properties'] ?? []));
    if ($schritte !== [] && in_array(reset($schritte), CLAUDE_AUFWAND, true)) {
        return (string)reset($schritte);
    }
    return in_array($a, CLAUDE_AUFWAND, true) ? $a : 'low';
}

/**
 * Adresse, an die die Anfrage samt Schlüssel geht. 'claude_url' gilt nur für eine Attrappe auf diesem Rechner (Tests),
 * wie mistral_ziel(); jedes andere Ziel wird ignoriert, damit der Schlüssel nie woandershin geht.
 */
function claude_ziel(array $einst): string
{
    $test_url = (string)($einst['claude_url'] ?? '');
    if ($test_url !== '' && muster_match('#^http://(127\.0\.0\.1|localhost)(:\d+)?/#', $test_url)) {
        return $test_url;
    }
    return CLAUDE_URL;
}

/** Liest den Schlüssel aus einer eigenen Datei. Gibt null zurück, wenn er fehlt. */
function schluessel_laden(string $datei): ?string
{
    if (!is_file($datei)) {
        return null;
    }
    $wert = include $datei;
    if (!is_string($wert) || !str_starts_with(trim($wert), 'sk-ant-')) {
        return null;
    }
    return trim($wert);
}

/** Der Körper der Anfrage an Claude. */
function claude_koerper(string $system, array $nachrichten, int $max_tokens, ?array $schema, array $einst): array
{
    $modell = claude_modell($einst);
    $ausgabe = ['effort' => claude_aufwand($einst, $schema)];
    if ($schema !== null) {
        $ausgabe['format'] = ['type' => 'json_schema', 'schema' => $schema]; // festes Antwortformat
    }
    $koerper = [
        'model' => $modell,
        'max_tokens' => $max_tokens,
        'system' => [[
            'type' => 'text',
            'text' => $system,
            'cache_control' => ['type' => 'ephemeral'],
        ]],
        'messages' => $nachrichten,
        'cache_control' => ['type' => 'ephemeral'], // wächst mit dem Dialog mit
        'output_config' => $ausgabe,
    ];
    // Ersatzmodell bei einer Ablehnung durch die Schutzfilter gibt es nicht für Haiku 5.5 (dort wirkungslos oder Fehler 400).
    if (!str_starts_with($modell, 'claude-haiku')) {
        $koerper['fallbacks'] = 'default';
    }
    return $koerper;
}

/** Was claude_anfrage() aus der Sendung (ki_senden()) macht. $modell: das gefragte Modell. */
function claude_antwort(array $sendung, string $modell): array
{
    ['roh' => $roh, 'dauer' => $dauer, 'status' => $status, 'netz' => $netzfehler_nr] = $sendung;
    // Nur eine klare Fehlerantwort gilt als nicht berechnet, nie den Fehlertext protokollieren.
    if ($roh === false) {
        return ['ok' => false, 'fehler' => 'Keine Verbindung zur KI (curl ' . $netzfehler_nr . ')', 'netz' => $netzfehler_nr,
            'erstattbar' => in_array($netzfehler_nr, [6, 7], true)]; // 6, 7: Name oder Verbindung scheiterte, es lief nichts
    }
    $daten = json_decode($roh, true);
    if ($status !== 200 || !is_array($daten)) {
        $art = is_array($daten) ? (string)($daten['error']['type'] ?? '') : 'kein JSON';
        $art = substr(muster_replace('/[^A-Za-z0-9_.-]/', '', $art), 0, 60);
        return ['ok' => false, 'fehler' => "KI meldet Fehler $status ($art)", 'status' => $status,
            'erstattbar' => $status >= 400 && is_array($daten)];
    }
    $daten['_dauer_s'] = round($dauer, 2);
    if (isset($daten['usage']) && is_array($daten['usage'])) {
        $daten['usage']['modell'] = $modell; // für kosten_eur(): Preis des Modells, das gefragt wurde
    }
    return ['ok' => true, 'antwort' => $daten];
}

/**
 * Schickt eine Anfrage. Gibt ['ok'=>true,'antwort'=>array] oder ['ok'=>false,'fehler'=>string] zurück.
 * $nachrichten: Messages-Array. Assistant-Inhalte werden unverändert (samt Denk-Blöcken) zurückgegeben.
 * Modell und Aufwand aus $einst ('claude_modell', 'claude_aufwand'). Keine Temperatur: Haiku 5.5 und Sonnet 5.5 lehnen jeden
 * Sampling-Wert ab (API-Version 2026-10-21). Das Denken des Modells zählt in $max_tokens mit.
 */
function claude_anfrage(#[\SensitiveParameter] string $schluessel, string $system, array $nachrichten, int $max_tokens = 4000, ?array $schema = null,
    array $einst = [], int $zeit_s = 150): array
{
    $koerper = claude_koerper($system, $nachrichten, $max_tokens, $schema, $einst);
    $kopf = [
        'content-type: application/json',
        'x-api-key: ' . $schluessel,
        'anthropic-version: ' . CLAUDE_API_VERSION,
    ];
    // Schlüssel der ganzen Organisation verlangen die Kennung des Arbeitsbereichs (wrkspc_…); ein Schlüssel eines Arbeitsbereichs nicht.
    $bereich = trim((string)($einst['claude_arbeitsbereich'] ?? ''));
    if (muster_match('/^wrkspc_[A-Za-z0-9]+$/', $bereich)) {
        $kopf[] = 'anthropic-workspace-id: ' . $bereich;
    }
    if (isset($koerper['fallbacks'])) {
        $kopf[] = 'anthropic-beta: server-side-fallback-2026-07-01';
    }
    return claude_antwort(ki_senden(claude_ziel($einst), $kopf, $koerper, $zeit_s), $koerper['model']);
}

/** Kosten einer Antwort in Euro, aus den von Anthropic gemeldeten Token-Zahlen, zum Preis des Modells (usage.modell). */
function kosten_eur(array $usage): float
{
    $preis = claude_preis((string)($usage['modell'] ?? CLAUDE_MODELL));
    $usd = ($usage['input_tokens'] ?? 0) * $preis['eingabe']
        + ($usage['output_tokens'] ?? 0) * $preis['ausgabe']
        + ($usage['cache_read_input_tokens'] ?? 0) * $preis['cache_lesen']
        + ($usage['cache_creation_input_tokens'] ?? 0) * $preis['cache_schreiben'];
    return $usd / 1_000_000 / USD_JE_EUR;
}

// Bytes je Token für die Kostenobergrenze, abgerundet: Die deutsche Anleitung (prompts/system-prompt.txt) hatte
// bei rund 49.500 Bytes laut Claude rund 24.600 Token, also gut 2 Bytes je Token; 3 Bytes je Token lag rund ein Drittel zu niedrig (Entscheidung aufbau).
const CLAUDE_BYTES_JE_TOKEN = 2;

/**
 * Obergrenze der Kosten einer Anfrage in Euro, bevor sie geschickt wird (für die Reservierung im Euro-Limit).
 * Vorsichtig gerechnet: ein Token je CLAUDE_BYTES_JE_TOKEN Bytes Eingabe, alles zum Preis fürs Cache-Schreiben, volle Ausgabe.
 */
function kosten_obergrenze_eur(int $eingabe_bytes, int $max_tokens, string $modell = CLAUDE_MODELL): float
{
    $preis = claude_preis($modell);
    $usd = intdiv($eingabe_bytes, CLAUDE_BYTES_JE_TOKEN) * $preis['cache_schreiben'] + $max_tokens * $preis['ausgabe'];
    return $usd / 1_000_000 / USD_JE_EUR;
}
