<?php
// Einstellungen des Betreibers und die Frist eines Aufrufs.

declare(strict_types=1);

/** Die Vorlage mit allen Vorgaben. */
function einstellungen_vorlage(): array
{
    return require INTERN . '/einstellungen.vorlage.php';
}

/** Die eigenen Einstellungen, sonst die Vorlage. */
function einstellungen_laden(): array
{
    return is_file(INTERN . '/einstellungen.php') ? require INTERN . '/einstellungen.php' : einstellungen_vorlage();
}

/**
 * Frist eines Aufrufs in Sekunden: Alle KI-Anfragen zusammen (erster Versuch, zweiter Versuch nach Fehler, Nachfrage, Neuversuch nach
 * unbrauchbarer Antwort, beim Schluss bis zu zwei Zuordnungen) bekommen nur die Zeit, die davon übrig ist. Der Wert steht in der Vorlage
 * ('ki_frist_s', für den Schluss 'ki_frist_schluss_s', Entscheidung ki-anbieter); eine eigene einstellungen.php kann ihn nur kürzer machen, denn die
 * Seite nimmt ihre Wartezeit beim Bauen aus der Vorlage. Fehlt der Wert in einer älteren einstellungen.php, gilt die Vorlage.
 */
function frist_sekunden(array $einst, string $name): int
{
    return max(1, min((int)($einst[$name] ?? 0) ?: PHP_INT_MAX, (int)einstellungen_vorlage()[$name]));
}

/** Zeitpunkt, an dem die Frist endet, gezählt ab dem Eingang der Anfrage. */
function frist_ende(int $sekunden): float
{
    return (float)($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true)) + $sekunden;
}

/** Setzt die Frist dieses Aufrufs auch als Grenze für PHP und gibt ihr Ende zurück. */
function frist_setzen(array $einst, string $name): float
{
    $sekunden = frist_sekunden($einst, $name);
    set_time_limit($sekunden + 30); // Luft zum Abrechnen; Wartezeit auf die KI zählt auf Linux ohnehin nicht mit
    return frist_ende($sekunden);
}

/** Ganze Sekunden bis zum Ende der Frist. */
function frist_rest(float $ende): int
{
    return (int)floor($ende - microtime(true));
}
