<?php
// Zwei Lernfälle in kurzen Eingaben mit ihrer ausformulierten Fassung.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

// ein gewöhnlicher Lernfall in kurzen Eingaben (selbst erfunden) und seine ausformulierte Fassung
$w18 = ['aufgabe' => 'Erklär mir den Stoff für die Englisch-Schularbeit.', 'wozu' => 'Ich lerne mit der Erklärung für die Englisch-Schularbeit.',
    'hintergrund_satz' => '', 'inhalte' => ['Past Perfect'], 'vorwissen' => ['Ich kann das Simple Past.'], 'haengt' => [], 'form' => 'Mit Beispielen und einfachen Worten.',
    'passt_wenn' => ['Jede Regel ist erklärt.'], 'klasse' => klassenwahl_wert('AHS', 3), 'eigener_text' => '', 'beispiel' => ''];
$k18 = 'englisch schularbeit ' . implode(' ', zuordnung_eingaben($w18));
$z18 = ['aufgabe' => 'Erklär mir das Past Perfect.', 'wozu' => 'Ich bereite mich damit auf die Englisch-Schularbeit vor.', 'lage' => 'Ich kann das Simple Past.',
    'stoff' => ['Past Perfect'], 'form' => 'Erklär mit Beispielen und in einfachen Worten. Erklär jede Regel zuerst kurz und zeig dann ein Beispiel.',
    'passt_wenn' => ['Jede Regel ist erklärt.', 'Zu jeder Regel gibt es ein Beispiel.', 'Jedes Beispiel zeigt, welche Regel gilt.']];
$wf = ['aufgabe' => 'Erstell mir Lernkarten.', 'wozu' => 'Ich lerne damit für den Test.', 'form' => '15 Lernkarten mit Frage und Antwort.', 'klasse' => klassenwahl_wert('HLW', 2),
    'hintergrund_satz' => 'Es geht um Kohlenhydrate.', 'inhalte' => ['Einfachzucker', 'Zweifachzucker'], 'vorwissen' => [], 'haengt' => [], 'eigener_text' => '',
    'passt_wenn' => ['Jede Lernkarte erklärt einen Fachbegriff.'], 'beispiel' => ''];
$kf = 'ernährung kohlenhydrate lernen ' . implode(' ', zuordnung_eingaben($wf));
$zf = ['aufgabe' => 'Erstell mir Lernkarten zu Kohlenhydraten in der Ernährung.', 'wozu' => 'Ich lerne damit für den Test.', 'lage' => 'Es geht um Kohlenhydrate.',
    'stoff' => ['Einfachzucker', 'Zweifachzucker'], 'form' => 'Erstelle 15 Lernkarten mit je einer Frage und einer Antwort. Schreib die Antwort unter die Frage.',
    'passt_wenn' => ['Jede Lernkarte erklärt einen Fachbegriff.', 'Es gibt 15 Lernkarten.', 'Jede Lernkarte hat eine Frage und eine Antwort.']];
