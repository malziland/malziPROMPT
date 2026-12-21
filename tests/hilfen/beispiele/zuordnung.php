<?php
// Ein gewöhnlicher Lernfall (Brüche) für die Zuordnung, seine gute Fassung und eine Fake-Anfrage an die KI.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

$w14 = ['aufgabe' => 'Erstell mir 10 Übungen zu Brüchen.', 'wozu' => 'Ich lerne damit für die Schularbeit.', 'form' => 'Ohne Lösungen.', 'klasse' => klassenwahl_wert('AHS', 5),
    'hintergrund_satz' => 'Ich verstehe das Kürzen nicht.', 'inhalte' => ['Brüche kürzen', 'Brüche addieren'], 'eigener_text' => '',
    'passt_wenn' => ['Es sind 10 Übungen'], 'beispiel' => ''];
$k14 = 'mathe brüche ' . implode(' ', zuordnung_eingaben($w14));
$z14 = ['aufgabe' => 'Erstell mir Übungen zu Brüchen.', 'wozu' => 'Ich lerne damit für die Schularbeit.', 'lage' => 'Ich verstehe das Kürzen nicht.',
    'stoff' => ['Brüche kürzen', 'Brüche addieren'], 'form' => 'Gib mir 10 Übungen, keine Lösungen.', 'passt_wenn' => ['Es sind 10 Übungen.']];
// ein Prüfpunkt der KI gilt nur ohne gewählten Punkt oder als ausformulierter getippter (Entscheidung eckdaten-und-form): darum ohne Wahl gemessen
$w14o = ['passt_wenn' => []] + $w14;
$zw = fn(array $w, array $z) => zuordnung_maengel((array)zuordnung_glaetten($z + $z14, $w + $w14), $w + $w14, $k14);
$zx = fn(array $w, array $z) => zuordnung_maengel((array)zuordnung_glaetten($z + $z14, $w + $w14), $w + $w14, $k14);
// Ablauf mit einer Fake-Anfrage: nur Zuordnungen, zweiter Versuch nur bei einem Befund des Servers
$fragen14 = [];
$fake = function (array $antworten) use (&$fragen14) { $i = 0; $fragen14 = []; return function (string $art, array $n, int $s) use (&$i, $antworten, &$fragen14) { $fragen14[] = $art; return $antworten[$i++] ?? null; }; };
// Ausformulieren (Entscheidung ablauf): eine Fassung mit genug Prüfpunkten, sonst wäre schon das ein Befund
$z14v = ['passt_wenn' => ['Es sind 10 Übungen.', 'Die Übungen behandeln das Kürzen von Brüchen.', 'Die Übungen behandeln das Addieren von Brüchen.']] + $z14;
$sa14 = ['lage' => 'Ich verstehe das Kürzen nicht und schreibe die SA.'] + $z14v;
