<?php
// Form einer Anfrage: Methode, Herkunft, Größe und Aufbau des Verlaufs.

declare(strict_types=1);

const MAX_KOERPER_BYTES = 150000;
const MAX_NACHRICHTEN = 120;
const MAX_EINGABE_ZEICHEN = 1500; // eine Nachricht an die KI: Schreibfeld (DEUTEN_MAX_EINGABE) und was die Seite anhängt; die Seite kappt darauf (seiten_bauen.py)
const MAX_KI_TEXT_ZEICHEN = 8000;

/**
 * Kommt die Anfrage von dieser Seite? Schema, Host und Port des Origin (wie ihn der Browser schickt) gleich denen der Anfrage; „null“ nie.
 * $https: kam die Anfrage über HTTPS (auch hinter einem Proxy, X-Forwarded-Proto)? Dann zählt nur ein Origin mit https.
 */
function origin_eigen(string $origin, string $host, bool $https = false): bool
{
    $o = parse_url($origin);
    if (!is_array($o) || !isset($o['scheme'], $o['host']) || strtolower($o['scheme']) !== ($https ? 'https' : 'http') || $host === '') {
        return false;
    }
    return strtolower($o['host'] . (isset($o['port']) ? ':' . $o['port'] : '')) === strtolower($host);
}

/** Methode und Absender: nur POST mit JSON, nur von der eigenen Seite. */
function absender_pruefen(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        fehler(405, 'methode', 'Nur POST.');
    }
    // Nur die eigene Seite fragt. Ein POST mit anderem Content-Type ist im Browser eine „einfache Anfrage“ ohne
    // Vorabprüfung, die jede fremde Seite über den Browser ihrer Besucher auslösen kann (jeder mit eigener Grenze je Absender).
    // application/json verlangt die Vorabprüfung, und die scheitert ohne CORS-Freigabe. Den Origin schicken Browser bei jedem POST mit:
    // Er muss der eigene Host sein. Ohne Origin (curl, Tests, Werkzeuge) entscheidet allein der Content-Type.
    if (strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0])) !== 'application/json') {
        fehler(415, 'typ', 'Ungültige Anfrage.');
    }
    $https = !in_array(strtolower((string)($_SERVER['HTTPS'] ?? '')), ['', 'off'], true) || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    if (isset($_SERVER['HTTP_ORIGIN']) && !origin_eigen((string)$_SERVER['HTTP_ORIGIN'], (string)($_SERVER['HTTP_HOST'] ?? ''), $https)) {
        fehler(403, 'fremd', 'Ungültige Anfrage.');
    }
}

/** Der Körper der Anfrage, höchstens MAX_KOERPER_BYTES lang. */
function koerper_lesen(): string
{
    $roh = file_get_contents('php://input', false, null, 0, MAX_KOERPER_BYTES + 1);
    if ($roh === false || strlen($roh) > MAX_KOERPER_BYTES) {
        fehler(413, 'zu_lang', 'Das Gespräch ist zu lang geworden. Fang bitte einen neuen Prompt an.');
    }
    // Eine Zahl wie 1e999 wird beim Lesen unendlich und lässt sich nicht wieder als JSON schreiben: Siegel und Antwort wären leer
    if (json_encode(json_decode($roh, true)) === false) {
        fehler(400, 'format', 'Ungültige Anfrage.');
    }
    return $roh;
}

/** Nur abwechselnd user/assistant, beginnt und endet mit user, Längen begrenzt, nur bekannte Blockarten. */
function nachrichten_pruefen(array $n): ?string
{
    if (count($n) < 1 || count($n) > MAX_NACHRICHTEN) {
        return 'Anzahl';
    }
    foreach ($n as $i => $m) {
        $rolle = $i % 2 === 0 ? 'user' : 'assistant';
        if (!is_array($m) || ($m['role'] ?? '') !== $rolle || count($m) !== 2 || !array_key_exists('content', $m)) {
            return "Nachricht $i";
        }
        if ($rolle === 'user') {
            $grenze = $i === BAU_NACHRICHTEN - 1 && count($n) === BAU_NACHRICHTEN ? MAX_BAU_ZEICHEN : MAX_EINGABE_ZEICHEN;
            if (!is_string($m['content']) || trim($m['content']) === '' || mb_strlen($m['content']) > $grenze || muster_match(STEUERZEICHEN, $m['content'])) {
                return "Eingabe $i";
            }
        } else {
            if (!is_array($m['content']) || $m['content'] === []) {
                return "Antwort $i";
            }
            foreach ($m['content'] as $b) {
                $art = is_array($b) ? ($b['type'] ?? '') : '';
                if (!in_array($art, ['text', 'thinking', 'redacted_thinking'], true)) {
                    return "Block in Antwort $i";
                }
                if ($art === 'text' && (!is_string($b['text'] ?? null) || mb_strlen($b['text']) > MAX_KI_TEXT_ZEICHEN)) {
                    return "Text in Antwort $i";
                }
            }
        }
    }
    return count($n) % 2 === 1 ? null : 'letzte Nachricht';
}
