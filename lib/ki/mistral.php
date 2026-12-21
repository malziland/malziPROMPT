<?php
// Anfrage an die Mistral-API (Chat Completions), ohne Zusatzpakete. Zweiter Anbieter neben Claude,
// umschaltbar in den Einstellungen ('anbieter' => 'mistral').
// Gibt die Antwort in derselben Form zurück wie claude_anfrage(), damit api.php nichts anderes tun muss.
// Quellen (gelesen 22.11.2026): docs.mistral.ai/api/ (Endpoint, Header), docs.mistral.ai/openapi.yaml
// (ResponseFormat, JsonSchema, ChatCompletionChoice.finish_reason, UsageInfo), docs.mistral.ai/inference/pricing.

declare(strict_types=1);

const MISTRAL_URL = 'https://api.mistral.ai/v1/chat/completions';
const MISTRAL_URL_EU = 'https://api.eu.mistral.ai/v1/chat/completions'; // EU-Endpunkt von Mistral, teurer (MISTRAL_EU_AUFSCHLAG); einen Verarbeitungsort sagt das nicht zu (siehe docs/KI.md)
const MISTRAL_MODELL = 'mistral-large-2512'; // Large 3, fest statt „-latest“; gewählt wird in den Einstellungen ('mistral_modell')
// Temperatur: MISTRAL_TEMPERATUR und MISTRAL_TEMPERATUR_DEUTUNG in lib/ki/frage.php (dort die Weiche ki_frage())

// Preise in US-Dollar je 1 Mio. Token (docs.mistral.ai/inference/pricing; Large 22.11.2026, Small 23.11.2026).
// Schlüssel ist der Anfang der Modell-ID; unbekannte Modelle rechnen mit dem teuersten Preis.
const MISTRAL_PREISE_USD = [
    // Large 3 denkt nicht; abgekündigt, abgeschaltet ab 30.04.2027 (docs.mistral.ai/models/mistral-large-3-25-12, Stand 23.11.2026).
    // Cache-Preis nicht auf der Modellseite gefunden, angenommen 10 % der Eingabe wie bei Large 4.
    'mistral-large-2512' => ['eingabe' => 0.50, 'cache_lesen' => 0.05, 'ausgabe' => 1.50],
    'mistral-large' => ['eingabe' => 0.70, 'cache_lesen' => 0.07, 'ausgabe' => 2.10],
    'mistral-small' => ['eingabe' => 0.15, 'cache_lesen' => 0.015, 'ausgabe' => 0.60],
];

/** Preisliste für eine Modell-ID. */
function mistral_preis(string $modell): array
{
    foreach (MISTRAL_PREISE_USD as $anfang => $preis) {
        if (str_starts_with($modell, $anfang)) {
            return $preis;
        }
    }
    return MISTRAL_PREISE_USD['mistral-large'];
}
const MISTRAL_EU_AUFSCHLAG = 1.1;

/** Liest den Mistral-Schlüssel. Ein festes Präfix ist nicht dokumentiert, darum nur Mindestlänge. */
function mistral_schluessel_laden(string $datei): ?string
{
    if (!is_file($datei)) {
        return null;
    }
    $wert = include $datei;
    if (!is_string($wert) || strlen(trim($wert)) < 20 || str_contains($wert, ' ')) {
        return null;
    }
    return trim($wert);
}

/**
 * Wandelt den Verlauf im Claude-Format in Mistral-Nachrichten um.
 * Antworten der KI sind Blocklisten; Denk-Blöcke versteht Mistral nicht, es zählt nur der Text.
 */
function mistral_nachrichten(string $system, array $nachrichten): array
{
    $aus = [['role' => 'system', 'content' => $system]];
    foreach ($nachrichten as $m) {
        $inhalt = $m['content'];
        if (is_array($inhalt)) {
            $teile = [];
            foreach ($inhalt as $b) {
                if (($b['type'] ?? '') === 'text') {
                    $teile[] = $b['text'];
                }
            }
            $inhalt = implode("\n", $teile);
        }
        $aus[] = ['role' => $m['role'], 'content' => (string)$inhalt];
    }
    return $aus;
}

/**
 * Adresse, an die die Anfrage samt Schlüssel geht. 'mistral_url' gilt nur für eine Attrappe auf diesem
 * Rechner (Tests); jedes andere Ziel wird ignoriert, damit der Schlüssel nie woandershin geht.
 */
function mistral_ziel(array $einst): string
{
    $test_url = (string)($einst['mistral_url'] ?? '');
    if ($test_url !== '' && muster_match('#^http://(127\.0\.0\.1|localhost)(:\d+)?/#', $test_url)) {
        return $test_url;
    }
    return !empty($einst['mistral_eu']) ? MISTRAL_URL_EU : MISTRAL_URL;
}

/** Der Körper der Anfrage an Mistral. */
function mistral_koerper(string $system, array $nachrichten, int $max_tokens, ?array $schema, array $einst, float $temperatur): array
{
    $koerper = [
        'model' => $einst['mistral_modell'] ?? MISTRAL_MODELL,
        'messages' => mistral_nachrichten($system, $nachrichten),
        'max_tokens' => $max_tokens,
        'temperature' => $temperatur,
    ];
    // Large 3 denkt nicht und lehnt jede Denkstufe mit Fehler 400 ab; eine alte Einstellung „low“ darf es nicht lahmlegen.
    if (!empty($einst['mistral_denken']) && !str_starts_with($koerper['model'], 'mistral-large-2512')) {
        $koerper['reasoning_effort'] = $einst['mistral_denken']; // none, minimal, low, …: wie lange das Modell vorher nachdenkt
    }
    if ($schema !== null) {
        $koerper['response_format'] = [
            'type' => 'json_schema',
            'json_schema' => ['name' => 'bildschirm', 'schema' => $schema, 'strict' => true],
        ];
    }
    return $koerper;
}

/** Was mistral_anfrage() aus der Sendung (ki_senden()) macht, im Format von claude_anfrage(). $eu: Verarbeitung in der EU (Preis). */
function mistral_antwort(array $sendung, string $modell, bool $eu): array
{
    ['roh' => $roh, 'dauer' => $dauer, 'status' => $status, 'netz' => $netzfehler_nr] = $sendung;
    // Bei Abbruch oder unlesbarer Antwort kann Mistral schon gerechnet haben: Kosten bleiben reserviert
    // (erstattbar false). Nur eine klare Fehlerantwort mit Fehlerkörper gilt als nicht berechnet.
    if ($roh === false) {
        return ['ok' => false, 'fehler' => 'Keine Verbindung zu Mistral (curl ' . $netzfehler_nr . ')', 'netz' => $netzfehler_nr,
            'erstattbar' => in_array($netzfehler_nr, [6, 7], true)]; // 6, 7: Name oder Verbindung scheiterte, es lief nichts
    }
    $daten = json_decode($roh, true);
    if ($status !== 200 || !is_array($daten)) {
        // Nur Status und Fehlerart protokollieren, nie den Fehlertext: Er kann Teile der Eingabe enthalten.
        $art = is_array($daten) ? (string)($daten['type'] ?? $daten['error']['type'] ?? $daten['object'] ?? '') : 'kein JSON';
        $art = substr(muster_replace('/[^A-Za-z0-9_.-]/', '', $art), 0, 60);
        return ['ok' => false, 'fehler' => "Mistral meldet Fehler $status ($art)", 'status' => $status,
            'erstattbar' => $status >= 400 && is_array($daten)];
    }
    $wahl = $daten['choices'][0] ?? [];
    $text = $wahl['message']['content'] ?? '';
    if (is_array($text)) { // content kann auch eine Liste von Stücken sein
        $text = implode('', array_map(fn($c) => ($c['type'] ?? '') === 'text' ? (string)($c['text'] ?? '') : '', $text));
    }
    $grund = $wahl['finish_reason'] ?? '';
    $u = $daten['usage'] ?? [];
    $cache = (int)($u['prompt_tokens_details']['cached_tokens'] ?? $u['num_cached_tokens'] ?? 0);
    return ['ok' => true, 'antwort' => [
        'content' => [['type' => 'text', 'text' => (string)$text]],
        'stop_reason' => in_array($grund, ['length', 'model_length'], true) ? 'max_tokens' : ($grund === 'error' ? 'fehler' : 'end_turn'),
        'usage' => [
            'anbieter' => 'mistral',
            'modell' => $modell,
            'eu' => $eu,
            'eingabe' => max(0, (int)($u['prompt_tokens'] ?? 0) - $cache),
            'cache_lesen' => $cache,
            'ausgabe' => (int)($u['completion_tokens'] ?? 0),
            'unbekannt' => !isset($u['prompt_tokens'], $u['completion_tokens']), // dann rechnet anfrage_kosten() die Obergrenze
        ],
        '_dauer_s' => round($dauer, 2),
    ]];
}

/**
 * Schickt eine Anfrage. Gibt ['ok'=>true,'antwort'=>array] in Claude-Form zurück
 * (content-Blöcke, stop_reason, usage mit eigenen Feldern) oder ['ok'=>false,'fehler'=>string].
 * $zeit_s: Zeitgrenze der ganzen Anfrage; $temperatur: MISTRAL_TEMPERATUR_DEUTUNG für Deutungen, sonst MISTRAL_TEMPERATUR.
 */
function mistral_anfrage(#[\SensitiveParameter] string $schluessel, string $system, array $nachrichten, int $max_tokens = 4000, ?array $schema = null, array $einst = [],
    int $zeit_s = 150, float $temperatur = MISTRAL_TEMPERATUR): array
{
    $koerper = mistral_koerper($system, $nachrichten, $max_tokens, $schema, $einst, $temperatur);
    $kopf = [
        'Content-Type: application/json',
        'Accept: application/json',
        'Authorization: Bearer ' . $schluessel,
    ];
    // $zeit_s: Der fertige Prompt brauchte im Test bis zu 77 s; Deutungen haben wenige Sekunden
    return mistral_antwort(ki_senden(mistral_ziel($einst), $kopf, $koerper, $zeit_s), $koerper['model'], !empty($einst['mistral_eu']));
}

/** Kosten einer Mistral-Antwort in Euro. */
function mistral_kosten_eur(array $usage): float
{
    $preis = mistral_preis($usage['modell'] ?? MISTRAL_MODELL);
    $usd = $usage['eingabe'] * $preis['eingabe']
        + $usage['cache_lesen'] * $preis['cache_lesen']
        + $usage['ausgabe'] * $preis['ausgabe'];
    if (!empty($usage['eu'])) {
        $usd *= MISTRAL_EU_AUFSCHLAG;
    }
    return $usd / 1_000_000 / USD_JE_EUR;
}

/** Obergrenze der Kosten einer Mistral-Anfrage in Euro, vor dem Schicken (wie kosten_obergrenze_eur). */
function mistral_kosten_obergrenze_eur(int $eingabe_bytes, int $max_tokens, bool $eu, string $modell = MISTRAL_MODELL): float
{
    $preis = mistral_preis($modell);
    $usd = intdiv($eingabe_bytes, 3) * $preis['eingabe'] + $max_tokens * $preis['ausgabe'];
    return $usd * ($eu ? MISTRAL_EU_AUFSCHLAG : 1.0) / 1_000_000 / USD_JE_EUR;
}
