<?php
// Server-Datei von malziPROMPT. Die Seite redet nur mit dieser Datei, nur diese Datei redet mit der KI
// (Claude, umschaltbar auf Mistral). Der Schlüssel liegt in intern/ und verlässt den Server nie.
// Gespeichert wird kein Gespräch, nur Zähler (Antworten, Prompt-Bauten, Euro, fertige Prompts gesamt) in intern/daten/zaehler.json,
// dazu für den laufenden Tag ein pseudonymer Kurzwert je Herkunft (Begrenzung je Absender), gelöscht mit der ersten Anfrage an die KI an einem späteren Tag.

declare(strict_types=1);

// Fehler nie an die Seite schicken (verrät sonst Dateipfade), nur ins Fehlerprotokoll des Servers.
// Argumente nicht in Stacktraces schreiben (dort stünde sonst der Anfang des Schlüssels).
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');

const INTERN = __DIR__ . '/intern';

require INTERN . '/laden.php';
laden(SERVERLISTE);

header('Content-Type: application/json; charset=utf-8');
header_remove('X-Powered-By'); // verrät sonst die PHP-Fassung
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
set_exception_handler(ausnahme_beantworten(...));

$einstellungen = einstellungen_laden();
date_default_timezone_set($einstellungen['zeitzone'] ?? 'Europe/Vienna');
$frist = frist_setzen($einstellungen, 'ki_frist_s');

// Anfrage lesen und prüfen; was keine KI braucht, endet hier
absender_pruefen();
$roh = koerper_lesen();
$anfrage = json_decode($roh, true);
ohne_ki_beantworten($anfrage, $einstellungen);
$auftrag = auftrag_lesen($anfrage, $einstellungen, $frist);
$zugang = code_pruefen($einstellungen, $anfrage['code'] ?? null)
    + ['neuer_bau' => $auftrag['deuten'] === null && count($auftrag['nachrichten']) === 1];
$ki = ki_vorbereiten($auftrag, anbieter_waehlen($einstellungen), $einstellungen, strlen($roh));

// Zählen und Kosten vorab als Obergrenze reservieren; nach der Antwort wird auf die tatsächlichen Kosten korrigiert
$reserve = ki_reserve($auftrag, $ki);
$herkunft = herkunft();
$sperre = aufruf_zaehlen($einstellungen, $zugang, $reserve, $herkunft);
if ($sperre !== null) {
    fehler(...$sperre);
}
// Liefert die KI keine Antwort und hat der Aufruf nichts gekostet, gibt fehler() die eben gezählte Antwort (und den Bau) des Codes zurück.
$GLOBALS['kosten_aufruf'] = 0.0; // Summe aller verbuchten KI-Kosten dieses Aufrufs (konto_verbuchen())
$GLOBALS['code_zurueck'] = fn() => code_zurueckgeben($zugang['code'], $zugang['neuer_bau']);
$konto = konto_neu($einstellungen, $herkunft, $zugang['code'], $reserve);

// KI fragen und antworten
if ($ki['schein']) {
    laden(SCHEINLISTE);
}
match (true) {
    $auftrag['bau'] !== null => schluss_beantworten($auftrag, $ki, $konto),
    $auftrag['deuten'] !== null => deutung_beantworten($auftrag, $ki, $konto, $reserve),
    default => vorschlaege_beantworten($auftrag, $ki, $konto, $reserve),
};
