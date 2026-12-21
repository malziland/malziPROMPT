<?php
// Mustermaschine: Hüllen um preg_* und die eine Fangstelle je Prüfung.

declare(strict_types=1);

// Mustermaschine. Grundsatz: Ein Fehler der Mustermaschine geht nie als „kein Treffer“ oder „kein Mangel“
// durch. PCRE liefert bei Backtrack- oder JIT-Grenze und bei kaputtem UTF-8 false oder null statt eines Ergebnisses; ungeprüft
// hieße das „passt nicht“ oder ein leerer Text. Darum ruft das Regelbuch preg_* nie direkt auf (nur preg_quote, das nicht scheitern
// kann), sondern über die Hüllen muster_*(): Sie geben dasselbe zurück wie preg_*, werfen bei einem Fehler aber MusterFehler.
// Die Ausnahme trägt nur die Fehlerart (preg_last_error_msg()), nie Muster oder Text, und ihr Stapel keine Argumente; ins
// Fehlerprotokoll kommt ebenfalls nur die Fehlerart. Jede Prüfung, die der Server aufruft, fängt sie an genau einer Stelle
// (muster_pruefung()) und meldet MUSTER_NICHT_MOEGLICH als Befund statt eines stillen Ergebnisses.
const MUSTER_NICHT_MOEGLICH = 'Prüfung nicht möglich';

final class MusterFehler extends RuntimeException
{
}

/** Wirft MusterFehler mit der Fehlerart des letzten preg_*-Aufrufs (ohne Muster, Text und Argumente) und protokolliert die Fehlerart. */
function muster_fehler(): never
{
    $art = preg_last_error_msg();
    error_log('malziPROMPT: Mustermaschine: ' . $art);
    $alt = ini_get('zend.exception_ignore_args');
    ini_set('zend.exception_ignore_args', '1'); // der Stapel der Ausnahme trägt sonst den Gesprächstext als Argument
    $e = new MusterFehler($art);
    ini_set('zend.exception_ignore_args', (string)$alt);
    throw $e;
}

/** @param 0|256|512|768 $flags PREG_OFFSET_CAPTURE, PREG_UNMATCHED_AS_NULL */
function muster_match(string $muster, string $text, mixed &$treffer = null, int $flags = 0, int $ab = 0): int
{
    $r = preg_match($muster, $text, $treffer, $flags, $ab);
    return $r === false ? muster_fehler() : $r;
}

function muster_match_all(string $muster, string $text, mixed &$treffer = null, int $flags = 0, int $ab = 0): int
{
    $r = preg_match_all($muster, $text, $treffer, $flags, $ab);
    return $r === false ? muster_fehler() : $r;
}

function muster_replace(string|array $muster, string|array $ersatz, string|array $text, int $grenze = -1, mixed &$anzahl = null): string|array
{
    $r = preg_replace($muster, $ersatz, $text, $grenze, $anzahl);
    return $r === null || preg_last_error() !== PREG_NO_ERROR ? muster_fehler() : $r;
}

function muster_replace_callback(string|array $muster, callable $f, string|array $text, int $grenze = -1, mixed &$anzahl = null, int $flags = 0): string|array
{
    $r = preg_replace_callback($muster, $f, $text, $grenze, $anzahl, $flags);
    return $r === null || preg_last_error() !== PREG_NO_ERROR ? muster_fehler() : $r;
}

function muster_split(string $muster, string $text, int $grenze = -1, int $flags = 0): array
{
    $r = preg_split($muster, $text, $grenze, $flags);
    return $r === false ? muster_fehler() : $r;
}

function muster_grep(string $muster, array $liste, int $flags = 0): array
{
    $r = preg_grep($muster, $liste, $flags);
    return $r === false || preg_last_error() !== PREG_NO_ERROR ? muster_fehler() : $r;
}

/**
 * Die eine Fangstelle je Prüfung, die der Server aufruft: $pruefung() wie sonst; scheitert die Mustermaschine, gilt $ersatz($art)
 * mit der Fehlerart (der Befund „Prüfung nicht möglich“ der jeweiligen Prüfung), nie ein stilles „kein Mangel“.
 */
function muster_pruefung(callable $pruefung, callable $ersatz): mixed
{
    try {
        return $pruefung();
    } catch (MusterFehler $e) {
        return $ersatz($e->getMessage());
    }
}

/** Der Befund einer Prüfung, die die Mustermaschine nicht zu Ende bringen konnte, mit Fehlerart (ohne Text der Person). */
function muster_befund(string $art): string
{
    return MUSTER_NICHT_MOEGLICH . " (Mustermaschine: $art)";
}

// Die Prüfungen, die der Server aufruft, je mit ihrer einen Fangstelle (die Prüfung selbst steht in *_ungefangen())
function antwort_pruefen(array $a, array $schema): ?string
{
    return muster_pruefung(fn() => antwort_pruefen_ungefangen($a, $schema), 'muster_befund');
}

/**
 * Inhaltliche Mängel, die die KI-Antwort nicht haben soll, auch wenn das Format stimmt:
 * ein satz mit Inhalt, der nicht auf dem Knopf steht (und nicht in den Nachrichten der Person),
 * PASST-WENN-Punkte, die sich nicht mit Ja oder Nein prüfen lassen oder kein Prompt-Satz sind (passt_vorschlag_bruch() gegen $vorlage,
 * ohne Angabe gegen $kontext). Leer, wenn nichts.
 */
function antwort_maengel(array $a, array $schema, string $kontext, ?string $vorlage = null): array
{
    return muster_pruefung(fn() => antwort_maengel_ungefangen($a, $schema, $kontext, $vorlage), fn($art) => [muster_befund($art)]);
}

function konzept_maengel(array|string $prompt): array
{
    return muster_pruefung(fn() => konzept_maengel_ungefangen($prompt), fn($art) => ['Konzept: ' . muster_befund($art)]);
}

/** Prüft die gewählten Teile, die die Seite zum Bauen schickt. Gibt die Fehlerbeschreibung oder null zurück. */
function bau_pruefen(mixed $w): ?string
{
    return muster_pruefung(fn() => bau_pruefen_ungefangen($w), 'muster_befund');
}

function deutung_pruefen(mixed $a, array $anfrage): array|string
{
    // Nur Zeichen des Stoffs („h+ und oh-“): Die Eingabe steht fest, die KI kann daran nichts deuten
    // (zuerst zählen die Felder der Antwort: Fehlen sie, heißt der Befund „Felder“, und deutung_ersatz() liest die Zeichen)
    return muster_pruefung(fn() => (deutung_felder_da($a, deuten_schema($anfrage['schritt'])) ? deutung_zeichen($anfrage) : null)
        ?? deutung_pruefen_ungefangen($a, $anfrage), 'muster_befund');
}
