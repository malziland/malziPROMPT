<?php
// Deutung: Antworten nur aus Zeichen des Stoffs („h+ und oh-“, „A, E, I“).

declare(strict_types=1);

// Wörter, die Zeichen nur verbinden („b und d“, „a statt e“)
const ZEICHEN_BINDEWORT = '/^(?:und|u|oder|mit|bei|von|statt|gegen|vs|die|der|das)$/u';
// Schritte, in denen einzelne Buchstaben Stoff sind (beim Lesenlernen, Variablen); woanders sagen sie nichts („x“)
const ZEICHEN_SCHRITTE_BUCHSTABEN = ['inhalte', 'haengt'];

/** Formelzeichen: Ion („h+“, „Ca2+“, „oh-“), Hochzahl („x²“, „x^2“) oder Gleichung („y=mx+b“). Zustimmung mit Strich („ok-“) ist keines. */
function zeichen_formel(string $z): bool
{
    if (muster_match('/^(\p{L}{1,3})\d*[+\-−⁺⁻]+$/u', $z, $m)) {
        return !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $m[1]) && !muster_match(DEUTEN_FUELLWORT, mb_strtolower($m[1])) || muster_match('/^\p{Lu}{2,}$/u', $m[1]) === 1;
    }
    return muster_match('/^\d*\p{L}{1,2}(?:[²³]|\^\d+)$/u', $z) === 1
        || muster_match('/^[\p{L}\d²³^+\-−*\/().,]{1,20}=[\p{L}\d²³^+\-−*\/().,]{1,20}$/u', $z) === 1 && muster_match('/\p{L}/u', $z) === 1;
}

/**
 * Besteht eine Eingabe nur aus Zeichen des Stoffs, verbunden durch Satzzeichen und Bindewörter? Wörter hat sie dann keine, eine Antwort
 * ist sie trotzdem: Ohne diese Regel galt sie als leer, und die Seite stellte dieselbe Frage noch einmal
 * (gegen Entscheidung fragen). Nummern davor („3, h+ und oh-“) sind die Wahl. Nur Wörter der Eingabe, nie etwas Neues.
 * Gibt die fertige Deutung zurück oder null, wenn die Eingabe anders zu lesen ist.
 */
function deutung_zeichen(array $anfrage): ?array
{
    $t = trim((string)muster_replace('/\s+/u', ' ', (string)($anfrage['eingabe'] ?? '')));
    $wahl = [];
    if (muster_match('/^(\d{1,2}(?:\s*(?:,|und|\+)\s*\d{1,2})*)\s*(?:[,;:]|\s)\s*(?=\p{L})/iu', $t, $m)) {
        muster_match_all('/\d+/u', $m[1], $nr);
        $wahl = array_values(array_unique(array_map('intval', $nr[0])));
        $t = mb_substr($t, mb_strlen($m[0]));
        if (array_filter($wahl, fn($n) => $n < 1 || $n > count($anfrage['vorschlaege'])) !== []) {
            return null;
        }
    }
    $t = trim($t, ' ,;:.');
    $buchstaben = [];
    $formel = false;
    foreach (muster_split('/[\s,;]+|\/(?=\p{L}(?:[\s,;\/]|$))/u', $t) ?: [] as $z) {
        $klein = mb_strtolower($z);
        if (in_array($z, ['', '-', '–', '&', '.'], true)) {
            continue;
        }
        if (zeichen_formel($z)) {
            $formel = true;
        } elseif (muster_match('/^\p{L}$/u', $z)) {
            $buchstaben[$klein] = true;
        } elseif (!muster_match(ZEICHEN_BINDEWORT, $klein) && !muster_match('/^\p{L}{1,3}[+\-−⁺⁻]$/u', $z)) {
            return null;
        }
    }
    if (!$formel && (count($buchstaben) < 2 || !in_array($anfrage['schritt'], ZEICHEN_SCHRITTE_BUCHSTABEN, true))) {
        return null;
    }
    return ['wahl' => $wahl, 'zusatz' => $t, 'zurueck' => [], 'frage' => false, 'ziel' => ''];
}
