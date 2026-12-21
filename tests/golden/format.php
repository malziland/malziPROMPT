<?php
// Gemeinsames Format der goldenen Ausgaben (Entscheidung aufbau): ein Fall je Zeile als JSON mit Funktion, Eingaben, Ausgabe und den Werten der
// Parameter, die die Funktion per Referenz ändert. Aufzeichnen und Prüfen (pruefen.php) benutzen dieselben Funktionen.

declare(strict_types=1);

// Ordner hängen vom Rechner ab und stehen darum als Platzhalter in den Fällen.
const GOLDEN_INTERN = '@INTERN@';

/** Ein Wert als JSON; was JSON nicht genau wiedergibt (kaputtes UTF-8, Objekte), als serialize(). null: nicht darstellbar (Closure). */
function golden_text(mixed $wert): ?string
{
    $j = json_encode($wert, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    if ($j !== false && json_decode($j, true) === $wert) {
        return $j;
    }
    try {
        return (string)json_encode(['__s' => base64_encode(serialize($wert))]);
    } catch (Throwable) {
        return null;
    }
}

/** Umkehrung von golden_text() für einen gelesenen Wert. */
function golden_wert(mixed $wert): mixed
{
    return is_array($wert) && array_keys($wert) === ['__s'] ? unserialize((string)base64_decode($wert['__s'], true)) : $wert;
}

/** Führt einen Fall mit dem heutigen Code aus; Ergebnis im selben Format wie aufgezeichnet. */
function golden_ausfuehren(array $fall, string $intern): array
{
    $e = golden_wert($fall['e']);
    array_walk_recursive($e, function (&$w) use ($intern) {
        if ($w === GOLDEN_INTERN) {
            $w = $intern;
        }
    });
    $nr = [];
    foreach ((new ReflectionFunction($fall['f']))->getParameters() as $i => $p) {
        if ($p->isPassedByReference()) {
            $nr[] = $i;
        }
    }
    $arg = [];
    foreach (array_keys($e) as $i) {
        $arg[$i] = &$e[$i];
    }
    try {
        $art = 'r';
        $a = ($fall['f'])(...$arg);
    } catch (Throwable $wurf) {
        $art = 'wurf';
        $a = get_class($wurf);
    }
    $ref = $art === 'wurf' || $nr === [] ? null : array_map(fn($i) => $e[$i] ?? null, $nr);
    return ['art' => $art, 'a' => golden_text($a), 'ref' => golden_text($ref)];
}
