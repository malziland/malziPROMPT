<?php
// Liest PHP-Dateien für die Riegel (werkzeuge/riegel/pruefen.py) und gibt je Datei als JSON aus: Funktionen mit Name, Zeile und Länge,
// benutzte Namen und direkte Aufrufe von preg_*. Gelesen wird mit dem Zerleger von PHP selbst, nicht mit Suchmustern.
// Aufruf: php werkzeuge/riegel/funktionen.php <datei> …

declare(strict_types=1);

/** Stelle der Klammer, die zur Klammer an Stelle $i gehört. */
function klammer_zu(array $t, int $i): int
{
    $tief = 0;
    do {
        $tief += in_array($t[$i]->id, [ord('{'), T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true) ? 1 : ($t[$i]->id === ord('}') ? -1 : 0);
        $i++;
    } while ($tief > 0);
    return $i - 1;
}

/** Nächste Stelle ab $i, deren Zeichen kein Leerraum und kein Kommentar ist ($schritt -1: davor). */
function naechste(array $t, int $i, int $schritt = 1): int
{
    while (isset($t[$i]) && $t[$i]->isIgnorable()) {
        $i += $schritt;
    }
    return $i;
}

/** [Name oder '' ohne Name, Zeile, Länge] jeder Funktion, Methode und Closure mit eigenem Rumpf. */
function funktionen(array $t): array
{
    $aus = [];
    foreach ($t as $i => $x) {
        if (!$x->is(T_FUNCTION) || (($t[naechste($t, $i - 1, -1)] ?? null)?->is(T_USE) ?? false)) {
            continue;
        }
        $n = naechste($t, $i + 1);
        $n = $t[$n]->text === '&' ? naechste($t, $n + 1) : $n;
        for ($auf = $n; isset($t[$auf]) && !$t[$auf]->is(['{', ';']); $auf++);
        if (isset($t[$auf]) && $t[$auf]->is('{')) {
            $aus[] = [$t[$n]->is('(') ? '' : $t[$n]->text, $x->line, $t[klammer_zu($t, $auf)]->line - $x->line + 1];
        }
    }
    return $aus;
}

/** Namen, die die Datei benutzt (ohne die Stelle, an der eine Funktion definiert wird), auch als ganzer Text in Anführungszeichen. */
function benutzt(array $t): array
{
    $aus = [];
    foreach ($t as $i => $x) {
        if ($x->is(T_STRING) && !(($t[naechste($t, $i - 1, -1)] ?? null)?->is(T_FUNCTION) ?? false)) {
            $aus[$x->text] = true;
        } elseif ($x->is(T_CONSTANT_ENCAPSED_STRING)) {
            $aus[trim($x->text, '\'"')] = true;
        }
    }
    return array_map(strval(...), array_keys($aus));
}

/** Zeilen mit direktem Aufruf von preg_* außerhalb der Hüllen muster_*(); preg_quote kann nicht scheitern und ist frei. */
function direkte_muster(array $t): array
{
    $aus = [];
    foreach ($t as $i => $x) {
        if ($x->is(T_FUNCTION) && str_starts_with($t[naechste($t, $i + 1)]->text, 'muster_')) {
            for ($auf = $i; !$t[$auf]->is('{'); $auf++);
            $bis = klammer_zu($t, $auf);
        }
        if ($i > ($bis ?? -1) && $x->is(T_STRING) && str_starts_with($x->text, 'preg_') && $x->text !== 'preg_quote') {
            $aus[] = $x->line;
        }
    }
    return $aus;
}

$alle = [];
foreach (array_slice($argv, 1) as $datei) {
    $t = PhpToken::tokenize((string)file_get_contents($datei), TOKEN_PARSE);
    $alle[$datei] = ['funktionen' => funktionen($t), 'benutzt' => benutzt($t), 'muster' => direkte_muster($t)];
}
echo json_encode((object)$alle, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
