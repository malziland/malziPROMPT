<?php
// Ganzer Messlauf im trockenen Lauf (tests/lauf.php mit Schein-KI, ohne Netz und ohne Kosten).

declare(strict_types=1);

/** Spielt Fälle mit der Schein-KI durch. Gibt [Ausgabe, Ordner der Ergebnisse, Rückgabewert]. */
function messlauf_trocken(string $ergebnisse, string $wiedergabe = '', string $faelle = '', string $nr = '1'): array
{
    global $lauf_ordner;
    @mkdir($ergebnisse, 0777, true); $lauf_ordner[] = $ergebnisse;
    $befehl = 'env PB_TROCKEN=1 PB_ANBIETER= PB_FAELLE=' . escapeshellarg($faelle) . ' PB_WIEDERGABE=' . escapeshellarg($wiedergabe)
        . ' PB_ERGEBNISSE=' . escapeshellarg($ergebnisse) . ' php ' . escapeshellarg(TESTS . '/lauf.php') . ' ' . escapeshellarg($nr) . ' 2>&1';
    exec($befehl, $aus, $code);
    $ordner = glob("$ergebnisse/*", GLOB_ONLYDIR)[0] ?? '';
    return [implode("\n", $aus), $ordner, $code];
}

/** Ordner für die Ergebnisse dieses Testlaufs. */
function messlauf_ordner(): string
{
    return sys_get_temp_dir() . '/pb_wiedergabe_' . getmypid();
}

/** Ergebnisse der Fälle 1 und 2, einmal je Testlauf gespielt. */
function messlauf_faelle_1_2(): string
{
    static $ordner = null;
    return $ordner ??= messlauf_trocken(messlauf_ordner() . '/a', '', '', '1-2')[1];
}

/** Quelltext des Messlaufs (Einstieg und tests/messlauf/), für Prüfungen am Code. */
function messlauf_quelle(): string
{
    return implode("\n", array_map('file_get_contents', [TESTS . '/lauf.php', ...glob(TESTS . '/messlauf/*.php')]));
}
