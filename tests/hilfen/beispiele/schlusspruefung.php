<?php
// Zwei Fälle (Lernzettel und Folien über Vulkane) für die Prüfungen der Schluss-Zuordnung.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

$gw = fn(array $x = []) => $x + ['idee' => 'lernzettel vulkane', 'aufgabe' => 'Erstell mir einen Lernzettel über Vulkane.', 'wozu' => 'Ich lerne damit für den Test.',
    'form' => 'Als Liste mit kurzen Sätzen.', 'klasse' => '7. Klasse AHS', 'hintergrund_satz' => 'Es geht um Vulkane in Geografie.', 'inhalte' => ['Aufbau eines Vulkans', 'Arten von Ausbrüchen'],
    'vorwissen' => [], 'haengt' => [], 'eigener_text' => '', 'passt_wenn' => ['Jeder Begriff ist erklärt.'], 'beispiel' => '', 'stichwort_frage' => '', 'stichwort' => '',
    'eckdaten' => [], 'eckdaten_eigen' => '', 'eckdaten_fragen' => [], 'offen' => [], 'inhalte_frage' => ''];
$gz = fn(array $x = []) => $x + ['aufgabe' => 'Erstell mir einen Lernzettel über Vulkane.', 'wozu' => 'Ich lerne damit für den Test.', 'lage' => '',
    'stoff' => ['Aufbau eines Vulkans', 'Arten von Ausbrüchen'], 'form' => 'Gib mir eine Liste mit kurzen Sätzen.', 'passt_wenn' => ['Jeder Begriff ist erklärt.'], 'erst_fragen' => ''];
$gm = function (array $z, array $w): array {
    return zuordnung_maengel($z, $w, implode(' ', [$w['idee'], ...zuordnung_eingaben(array_diff_key($w, ['idee' => 1]))]));
};
$gb = function (array $z, array $w): array {
    $k = implode(' ', [$w['idee'], ...zuordnung_eingaben(array_diff_key($w, ['idee' => 1]))]);
    return zuordnung_pruefer($w, $w['idee'], $k)((array)zuordnung_glaetten($z, $w))['befunde'];
};
$b_lage = $gb($gz(['wozu' => 'Ich lerne damit für den Test am Freitag über Vulkane.', 'lage' => 'Am Freitag ist der Test über Vulkane, dafür lerne ich.']),
    $gw(['wozu' => 'Ich lerne damit für den Test am Freitag über Vulkane.', 'hintergrund_satz' => 'Am Freitag ist der Test über Vulkane, dafür lerne ich.']));
$wh = ['aufgabe' => 'Erstell mir Folien für mein Referat über Vulkane.', 'wozu' => 'Ich halte das Referat vor der Klasse.', 'klasse' => klassenwahl_wert('AHS', 5),
    'form' => 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel.', 'hintergrund_satz' => '', 'inhalte' => ['Ausbruchsarten', 'Lavaströme'],
    'vorwissen' => [], 'haengt' => [], 'eigener_text' => '', 'passt_wenn' => ['Jede Folie hat einen Titel.'], 'beispiel' => ''];
$zh = ['aufgabe' => 'Erstell mir Folien für ein Referat über Vulkane.', 'wozu' => 'Ich halte das Referat vor der Klasse.', 'lage' => '',
    'stoff' => ['Ausbruchsarten', 'Lavaströme'], 'form' => 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel.', 'passt_wenn' => ['Jede Folie hat einen Titel.']];
$mh = function (array $x, array $w = []) use ($wh, $zh): array {
    $w += $wh;
    return zuordnung_maengel((array)zuordnung_glaetten($x + $zh, $w), $w, 'vulkane ' . implode(' ', zuordnung_eingaben($w)));
};
$kf = fn(string $t, string $f) => array_column(konzept_funde($t, $f), 'art');
