<?php
// Antwortformate der Anfragen: Anfrage 1 mit einer passenden Antwort, Anfragen 2 bis 4 zusammen.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

$hs = start_schema();
$ha = fn(string $satz) => ['hinweis' => '', 'aufgabe' => ['frage' => 'Was?', 'vorschlaege' => [['knopf' => 'Lernzettel', 'satz' => 'Erstell mir einen Lernzettel.']]],
    'inhalte' => ['frage' => 'I?', 'vorschlaege' => [['knopf' => 'Zellteilung', 'satz' => 'Zellteilung']]], 'hintergrund_satz' => $satz, 'eigener_text' => ''];
// Anfragen 2 bis 4 zusammen (Entscheidungen ablauf, fragen): Inhalte bis WOZU aus Anfrage 2, FORM aus Anfrage 3, PASST WENN aus Anfrage 4
$rs = ['type' => 'object', 'additionalProperties' => false, 'properties' => rest_schema()['properties'] + form_schema()['properties'] + passt_schema()['properties'],
    'required' => [...rest_schema()['required'], 'umfang', 'form', 'passt_wenn']];
