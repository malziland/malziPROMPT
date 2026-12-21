<?php
// Weiche für alle KI-Aufrufe: Mistral, Claude (PB_ANBIETER=claude, nur die Baukasten-KI; die Person bleibt Mistral) oder (PB_AGENT)
// Agent über Dateien, gleiches Antwortformat wie mistral_anfrage().

declare(strict_types=1);

function ki_anfrage(#[\SensitiveParameter] string $schluessel, string $system, array $nachrichten, int $max_tokens = 4000, ?array $schema = null,
    array $einst = [], int $zeit_s = 150, float $temperatur = MISTRAL_TEMPERATUR, string $rolle = 'ki'): array
{
    $ordner = (string)getenv('PB_AGENT');
    if ($ordner !== '') {
        return ki_anfrage_agent("$ordner/$rolle", $system, $nachrichten, $schema);
    }
    if ($rolle !== 'person' && getenv('PB_ANBIETER') === 'claude') {
        return ki_anfrage_claude(claude_anfrage($schluessel, $system, $nachrichten, $max_tokens, $schema, $einst, $zeit_s)); // keine Temperatur (claude_anfrage())
    }
    return mistral_anfrage($schluessel, $system, $nachrichten, $max_tokens, $schema, $einst, $zeit_s, $temperatur);
}

/** Antwort von claude_anfrage() im Format von mistral_anfrage(). */
function ki_anfrage_claude(array $r): array
{
    if (!$r['ok']) return $r;
    $a = $r['antwort'];
    $u = (array)($a['usage'] ?? []);
    return ['ok' => true, 'antwort' => [
        // nur der sichtbare Text, wie mistral_anfrage(); Denk-Blöcke braucht der Lauf nicht (die Seite schickt sie auch nicht zurück)
        'content' => [['type' => 'text', 'text' => antwort_text($a)]],
        'stop_reason' => (string)($a['stop_reason'] ?? ''),
        // Anthropic-Felder für kosten_eur(), dazu die Felder, die der Lauf bei Mistral liest
        'usage' => $u + ['anbieter' => 'claude', 'eingabe' => (int)($u['input_tokens'] ?? 0), 'cache_lesen' => (int)($u['cache_read_input_tokens'] ?? 0),
            'ausgabe' => (int)($u['output_tokens'] ?? 0), 'unbekannt' => !isset($u['input_tokens'], $u['output_tokens'])],
        '_dauer_s' => $a['_dauer_s'] ?? 0.0]];
}

/** Anfrage als Datei in $d ablegen und auf die Antwort daneben (.antwort.txt) warten; die Nummern zählen über beide Rollen. */
function ki_anfrage_agent(string $d, string $system, array $nachrichten, ?array $schema): array
{
    static $nr = 0;
    if (!is_dir($d)) mkdir($d, 0777, true);
    $sys = "$d/system-" . substr(md5($system), 0, 8) . '.txt';
    if (!is_file($sys)) file_put_contents($sys, $system);
    $basis = sprintf('%s/%04d', $d, ++$nr);
    $beginn = microtime(true);
    file_put_contents("$basis.tmp", json_encode(['system_datei' => $sys, 'nachrichten' => $nachrichten, 'schema' => $schema],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    rename("$basis.tmp", "$basis.anfrage.json");
    while (!is_file("$basis.antwort.txt")) {
        if (microtime(true) - $beginn > 1800) return ['ok' => false, 'fehler' => 'Agent: keine Antwort in 30 Minuten'];
        usleep(500000);
    }
    return ['ok' => true, 'antwort' => [
        'content' => [['type' => 'text', 'text' => (string)file_get_contents("$basis.antwort.txt")]], 'stop_reason' => 'end_turn',
        'usage' => ['anbieter' => 'agent', 'modell' => MISTRAL_MODELL, 'eu' => false, 'eingabe' => 0, 'cache_lesen' => 0, 'ausgabe' => 0, 'unbekannt' => false],
        '_dauer_s' => round(microtime(true) - $beginn, 2)]];
}

/** Kosten einer Antwort aus ki_anfrage() in Euro: Claude nach Modellpreis, sonst Mistral (Agent: 0); ohne Verbrauchsangaben 0 und Vermerk. */
function lauf_kosten_eur(array $usage): float
{
    if (!empty($usage['unbekannt'])) { echo "  Hinweis: Antwort ohne Verbrauchsangaben, Kosten nicht gezählt\n"; return 0.0; }
    return ($usage['anbieter'] ?? '') === 'claude' ? kosten_eur($usage) : mistral_kosten_eur($usage);
}
