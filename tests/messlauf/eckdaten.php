<?php
// Eckdaten-Seite (Entscheidung ablauf): Werte aus Anfrage 1, vom Server geprüft; die Person tippt Buchstaben, „weiter“ oder schreibt selbst. Kein
// Deuten, keine Anfrage.

declare(strict_types=1);

/** false: die Person blieb ohne Antwort (Messabbruch). */
function eckdaten_spielen(Fallstand $stand, Person $person): bool
{
    $id = 'eckdaten';
    $eck = $stand->fakt('eckdaten');
    if ($eck === null) {
        echo "[eckdaten] entfällt\n";
        $stand->protokollieren(['wer' => 'Seite', 'schritt' => $id, 'text' => 'entfällt (der AUFGABE-Vorschlag hat keine Eckdaten)']);
        $stand->waehlen($id, ['werte' => [], 'saetze' => [], 'eigen' => ''], '');
        return true;
    }
    [$bild, $eck_nr] = eckdaten_bildschirm($eck);
    if ($stand->hinweis !== '') $bild = "Hinweis: $stand->hinweis\n$bild";
    $knoepfe = wiedergabe_eck_knoepfe($eck, $eck_nr);
    $fix = array_key_exists($id, $stand->wahl) ? null : ($stand->fall['fix'][$id] ?? null);
    $antwort = $person->antworten($id, $bild, $knoepfe, $stand->schnell ? 'weiter' : null, $fix, eckdaten_trocken($eck_nr));
    if ($antwort === null) return false;
    $person->festhalten($id, $bild, $knoepfe, $antwort, 'weiter');
    $person->zeigen($id, $eck['titel'], $antwort);
    $e = eckdaten_antwort($antwort, $eck_nr);
    $eigen = $e['eigen'] !== '' ? [$e['eigen']] : [];
    // angetippte Knöpfe (deren Wert gelesen wurde) im Wortlaut des Protokolls, dann Getipptes
    $angetippt = array_keys(array_filter($eck_nr, fn($k) => in_array($k['wert'], $e['werte'], true)));
    $stand->gelesen(implode(', ', [...array_map(fn($b) => $knoepfe[$b], $angetippt), ...$eigen]));
    $stand->waehlen($id, ['werte' => $e['werte'], 'saetze' => $e['saetze'], 'eigen' => $e['eigen']], $e['zeig']);
    $stand->hinweis = '';
    echo '  -> ' . implode(' | ', [...$e['saetze'], ...$eigen]) . "\n";
    return true;
}

/** Antwort im trockenen Lauf: je Zeile der erste Knopf. */
function eckdaten_trocken(array $eck_nr): string
{
    $erste = [];
    foreach ($eck_nr as $buchstabe => $knopf) {
        $erste[$knopf['teil']] ??= $buchstabe;
    }
    return $erste === [] ? 'weiter' : implode(' und ', $erste);
}
