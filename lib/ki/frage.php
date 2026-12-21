<?php
// Anfrage an den eingestellten KI-Anbieter: Weiche zwischen Claude (claude.php) und Mistral (mistral.php), Senden, Kosten je Anfrage,
// zweiter Versuch. Server und tests/lauf.php fragen nur über ki_frage().

declare(strict_types=1);

const USD_JE_EUR = 1.0966; // onvista, 20.11.2026

// Temperatur jeder Mistral-Anfrage außer der Deutung: Mistral empfiehlt für Large 3 im Betrieb „a temperature below 0.1“
// (Modellkarte Mistral-Large-3-675B-Instruct-2512 auf Hugging Face, „Recommended Settings“; Entscheidung ki-anbieter). Claude bekommt
// keine Temperatur.
const MISTRAL_TEMPERATUR = 0.05;
// Temperatur der Deutung: keine Zufallsstreuung (Entscheidung ablauf)
const MISTRAL_TEMPERATUR_DEUTUNG = 0.0;
const KI_PAUSE_S = 1.5; // Pause vor dem zweiten Versuch nach einem Anbieterfehler
const KI_REST_MIN_S = 2; // eine weitere KI-Anfrage im selben Aufruf (zweiter Versuch, Nachfrage) startet nur mit mindestens so viel Restzeit
// So viel länger als die Frist eines Aufrufs ('ki_frist_s' in intern/einstellungen.vorlage.php) wartet die Seite auf api.php:
// Luft für Netz, Prüfung und Abrechnung nach der letzten KI-Antwort. Danach bricht sie ab und bietet „Nochmal versuchen“ an.
const SEITE_LUFT_S = 7;

/** Schickt eine Anfrage an einen Anbieter: ['roh' => Antwort oder false, 'dauer' => Sekunden, 'status' => HTTP, 'netz' => Fehlernummer von curl]. */
function ki_senden(string $url, #[\SensitiveParameter] array $kopf, array $koerper, int $zeit_s): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $zeit_s,
        CURLOPT_CONNECTTIMEOUT => min(10, $zeit_s),
        CURLOPT_HTTPHEADER => $kopf,
        CURLOPT_POSTFIELDS => json_encode($koerper, JSON_UNESCAPED_UNICODE),
    ]);
    $start = microtime(true);
    $roh = curl_exec($ch);
    $dauer = microtime(true) - $start;
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $netzfehler_nr = curl_errno($ch);
    unset($ch); // curl_close ist ab PHP 8.5 veraltet und seit 8.0 ohne Wirkung
    return ['roh' => $roh, 'dauer' => $dauer, 'status' => $status, 'netz' => $netzfehler_nr];
}

/**
 * Eine KI-Anfrage beim eingestellten Anbieter, für beide Anbieter dieselbe Weiche (web/api.php: Bildschirm, Nachfrage,
 * Deutung, Zuordnung). Antwort in Claude-Form. $temperatur gilt nur für Mistral (MISTRAL_TEMPERATUR, für Deutungen MISTRAL_TEMPERATUR_DEUTUNG); Claude bekommt keine.
 */
function ki_frage(string $anbieter, #[\SensitiveParameter] string $schluessel, string $system, array $nachrichten, int $max_tokens, ?array $schema,
    array $einst, int $zeit_s, float $temperatur = MISTRAL_TEMPERATUR): array
{
    return $anbieter === 'mistral'
        ? mistral_anfrage($schluessel, $system, $nachrichten, $max_tokens, $schema, $einst, $zeit_s, $temperatur)
        : claude_anfrage($schluessel, $system, $nachrichten, $max_tokens, $schema, $einst, $zeit_s);
}

/** Obergrenze der Kosten einer Anfrage in Euro beim eingestellten Anbieter, vor dem Schicken. */
function ki_kosten_obergrenze_eur(string $anbieter, int $eingabe_bytes, int $max_tokens, array $einst): float
{
    return $anbieter === 'mistral'
        ? mistral_kosten_obergrenze_eur($eingabe_bytes, $max_tokens, !empty($einst['mistral_eu']), $einst['mistral_modell'] ?? MISTRAL_MODELL)
        : kosten_obergrenze_eur($eingabe_bytes, $max_tokens, claude_modell($einst));
}

/** Kosten einer KI-Anfrage nach ihrem Ergebnis: die echten Kosten; 0 bei einer klaren Fehlerantwort des Anbieters (erstattbar);
 *  sonst ihre Obergrenze, denn bei Abbruch oder unlesbarer Antwort kann schon gerechnet worden sein. Ebenso, wenn die Antwort
 *  keine Verbrauchsangaben trägt. */
function anfrage_kosten(array $r, float $obergrenze): float
{
    if (!$r['ok']) {
        return empty($r['erstattbar']) ? $obergrenze : 0.0;
    }
    $u = $r['antwort']['usage'] ?? [];
    if (($u['anbieter'] ?? '') === 'mistral') {
        return empty($u['unbekannt']) ? mistral_kosten_eur($u) : $obergrenze;
    }
    // Ohne Verbrauchsangaben gilt die Obergrenze: lieber zu viel verbucht als gar nichts.
    return isset($u['input_tokens'], $u['output_tokens']) ? kosten_eur($u) : $obergrenze;
}

/**
 * Lohnt ein zweiter Versuch? Bei Fehler 5xx des Anbieters und bei Zeitüberschreitung oder abgebrochener Verbindung
 * (curl 7, 28, 52, 56), nie bei 4xx (Anfrage, Schlüssel, Grenze): die wären beim zweiten Mal gleich.
 */
function ki_nochmal(array $r): bool
{
    return !$r['ok'] && (($r['status'] ?? 0) >= 500 || in_array($r['netz'] ?? 0, [7, 28, 52, 56], true));
}

/** Sichtbarer Text einer Antwort (ohne Denk-Blöcke). */
function antwort_text(array $antwort): string
{
    $teile = [];
    foreach ($antwort['content'] ?? [] as $block) {
        if (($block['type'] ?? '') === 'text') {
            $teile[] = $block['text'];
        }
    }
    return trim(implode("\n", $teile));
}
