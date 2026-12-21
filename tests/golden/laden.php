<?php
// Lädt den Code, dessen Ausgaben festgehalten sind, und nennt seine Funktionen.

declare(strict_types=1);

/** Lädt lib/ und gibt den Ordner mit den Lehrplänen des Testpakets zurück (im Paket liegen sie neben dem Code). */
function golden_code_laden(): string
{
    $wurzel = dirname(__DIR__, 2);
    require_once "$wurzel/lib/laden.php";
    laden([...SERVERLISTE, ...SCHEINLISTE]);
    $intern = "$wurzel/dist/malziprompt-test/intern";
    if (!is_file("$intern/lehrplan_ahs.json")) {
        fwrite(STDERR, "Testpaket fehlt. Zuerst: python3 -I werkzeuge/paket.py --test\n");
        exit(1);
    }
    return $intern;
}

/** Alle benannten Funktionen aus lib/, alphabetisch. */
function golden_funktionen(): array
{
    $lib = dirname(__DIR__, 2) . '/lib/';
    $alle = array_filter(get_defined_functions()['user'], fn($f) => str_starts_with((string)(new ReflectionFunction($f))->getFileName(), $lib));
    sort($alle);
    return $alle;
}
