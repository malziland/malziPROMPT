<?php
// Eckdaten-Seite mit zwei Fragen und die Vorschläge der ersten Anfrage zu „london“.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

$es_frage = fn(string $art, string $frage, array ...$w) => ['art' => $art, 'frage' => $frage, 'werte' => array_map(fn($x) => ['zahl' => $x[0], 'einheit' => $x[1]], $w)];
$es2 = eckdaten_seite(['warum' => 'Dann weiß die KI, wie viele Folien passen.', 'fragen' => [
    $es_frage('redezeit', 'Wie lange dauert deine Präsentation?', ['3', 'minute'], ['5', 'minute'], ['10', 'minute']), $es_frage('wer_praesentiert', 'Präsentierst du allein?')]]);
$af = aufgabe_fakten(schein_start('london'));
