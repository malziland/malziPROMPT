<?php
// Eine Deuten-Anfrage der FORM-Seite mit drei Vorschlägen, eine leere Deutung und die Frage, wie die Seite sie hält.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

$vs = [['knopf' => 'Kurz in Stichpunkten', 'satz' => 'Gib mir kurze Stichpunkte.'], ['knopf' => 'Ausführlich mit Beispielen', 'satz' => 'Erklär es ausführlich mit Beispielen.'],
    ['knopf' => 'Als Tabelle', 'satz' => 'Mach eine Tabelle.']];
$anf = ['schritt' => 'form', 'frage' => 'Wie soll die Antwort aussehen?', 'vorschlaege' => $vs,
    'gewaehlt' => ['aufgabe' => 'Erklärung zu Brüchen', 'inhalte' => 'Brüche kürzen'], 'eingabe' => '1 und 3 aber kürzer'];
$dt = fn(array $d) => $d + ['wahl' => [], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'baustein' => ''];
$mit = fn(string $e) => ['eingabe' => $e] + $anf;
$fs = ['frage' => 'Wie?', 'vorschlaege' => $vs];
$vf = [['knopf' => 'Erklärung mit Beispielen', 'satz' => 'Erklärung mit Beispielen.'], ['knopf' => 'Ich will verstehen, was ich schon gut kann', 'satz' => 'Ich will verstehen, was ich schon gut kann.'],
    ['knopf' => 'Kurze Aufgaben, nur Lösungen', 'satz' => 'Kurze Aufgaben, nur Lösungen.']];
$af = fn(string $schritt, string $e) => ['schritt' => $schritt, 'frage' => 'Wie?', 'vorschlaege' => $vf, 'gewaehlt' => [], 'eingabe' => $e];
