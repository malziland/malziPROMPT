<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 24

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/ausformuliert.php';
require TESTS . '/hilfen/beispiele/formate.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Blindbewertung Satz 14: erfundenes Handwerk, Bruchstücke, Kategorien, Dateiformat (Entscheidung ablauf) ----------
echo "\nErfundenes Handwerk, Bruchstücke, Kategorien\n";
// eine gewöhnliche Präsentation (selbst erfunden): gewählt sind nur zwei Themen und die Redezeit
$wh = ['aufgabe' => 'Erstell mir eine Präsentation über einen Maler.', 'wozu' => 'Ich präsentiere vor der Klasse.', 'hintergrund_satz' => '',
    'inhalte' => ['Frühe Werke', 'Späte Werke'], 'vorwissen' => [], 'haengt' => [], 'form' => 'Redezeit 5 Minuten.', 'passt_wenn' => [],
    'klasse' => klassenwahl_wert('AHS', 5), 'eigener_text' => '', 'beispiel' => ''];
$zh = ['aufgabe' => 'Erstell mir eine Präsentation über einen Maler.', 'wozu' => 'Ich präsentiere vor der Klasse.', 'lage' => '', 'stoff' => ['Frühe Werke', 'Späte Werke'],
    'form' => 'Plane 5 Minuten Redezeit ein. Gliedere die Präsentation in Einstieg, Hauptteil und Schluss.',
    'passt_wenn' => ['Die frühen Werke kommen vor.', 'Die späten Werke kommen vor.', 'Jede Folie hat einen Sprechtext.']];
$zhf = ['form' => 'Plane 5 Minuten Redezeit ein. Gliedere sie in Einstieg mit Lebensdaten, Hauptteil mit künstlerischer Entwicklung und Werken, Schluss mit Wirkung. '
    . 'Schreib in ganzen Sätzen und gib die Lösungen getrennt am Ende.', 'passt_wenn' => ['Jede Folie hat eine Begründung.', 'Die Gliederung ist direkt ablesbar.', 'Die Werke kommen vor.']] + $zh;
pruefe('Handwerk: Aufbau, der die gewählten Teile ordnet, ist kein Befund; erfundene Inhalte im Aufbau, Bedingungen und fremde Teile sind es',
    zuordnung_handwerk_fremd($zh, $wh) === []
    && zuordnung_handwerk_fremd($zhf, $wh) === ['FORM: „lösungen“ passt nicht zu dieser Aufgabe (nicht gewählt)', 'FORM: Bedingung „in ganzen sätzen“ dazugekommen (steht in keiner Eingabe)',
        'FORM: Bedingung „getrennt“ dazugekommen (steht in keiner Eingabe)', 'PASST WENN: „begründung“ passt nicht zu dieser Aufgabe (nicht gewählt)',
        'PASST WENN: Bedingung „direkt ablesbar“ dazugekommen (steht in keiner Eingabe)',
        'PASST WENN: Bedingung „begründung“ dazugekommen (steht in keiner Eingabe)', 'FORM: Inhalt „lebensdaten“ im Aufbau dazugekommen (steht in keiner Eingabe)',
        'FORM: Inhalt „entwicklung“ im Aufbau dazugekommen (steht in keiner Eingabe)', 'FORM: Inhalt „wirkung“ im Aufbau dazugekommen (steht in keiner Eingabe)']
    && zuordnung_hart(zuordnung_handwerk_fremd($zhf, $wh)) === [],
    json_encode(zuordnung_handwerk_fremd($zhf, $wh), JSON_UNESCAPED_UNICODE));
$z18alt = ['form' => $z18['form'] . ' Zeig jedes Beispiel Schritt für Schritt. Gib mir danach Übungsaufgaben und stell die Lösungen getrennt ans Ende.',
    'passt_wenn' => [...$z18['passt_wenn'], 'Jede Lösung zeigt den Lösungsweg.']] + $z18;
pruefe('Handwerk: beim Erklären ohne Rechnen keine Übungen, Lösungen, Lösungswege und kein „Schritt für Schritt“ von selbst; beim Üben mit Rechnen schon; selbst gewählt immer',
    zuordnung_handwerk_fremd($z18, $w18) === []
    && zuordnung_handwerk_fremd($z18alt, $w18) === ['FORM: „übungsaufgaben“ passt nicht zu dieser Aufgabe (nicht gewählt)', 'FORM: „lösungen“ passt nicht zu dieser Aufgabe (nicht gewählt)',
        'FORM: Bedingung „schritt für schritt“ dazugekommen (steht in keiner Eingabe)', 'FORM: Bedingung „getrennt“ dazugekommen (steht in keiner Eingabe)',
        'PASST WENN: „lösungsweg“ passt nicht zu dieser Aufgabe (nicht gewählt)', 'PASST WENN: „lösung“ passt nicht zu dieser Aufgabe (nicht gewählt)']
    && zuordnung_handwerk_fremd(['form' => 'Gib mir 10 Übungen, keine Lösungen. Zeig jeden Lösungsweg Schritt für Schritt.', 'passt_wenn' => ['Jede Übung zeigt den Rechenweg.']] + $z14, $w14) === []
    && zuordnung_handwerk_fremd(['form' => $z18['form'] . ' Schreib in ganzen Sätzen.'] + $z18, ['form' => 'in ganzen sätzen'] + $w18) === []
    && zuordnung_art($w18) === ['lernen'] && zuordnung_art($wh) === ['vortrag'] && in_array('rechnen', zuordnung_art($w14), true),
    json_encode([zuordnung_handwerk_fremd($z18alt, $w18), zuordnung_art($w18), zuordnung_art($wh)], JSON_UNESCAPED_UNICODE));
$eh = zuordnung_ablauf($wh, 'präsentation maler', 'präsentation maler ' . implode(' ', zuordnung_eingaben($wh)), $fake([['form' => $zhf['form']] + $zh, $zh]), microtime(true) + 30);
pruefe('Handwerk im Ablauf: erfundener Aufbau wird als Satz gestrichen, ohne zweiten Versuch (Entscheidung ablauf)',
    $eh['fassung'] === 'zuordnung1' && $eh['maengel'] === [] && $fragen14 === ['zuordnen'] && str_contains($eh['prompt'], 'FORM: Plane 5 Minuten Redezeit ein.' . "\n")
    && count($eh['schritte'][0]['repariert'] ?? []) === 2
    && str_contains(zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $zhf, ['FORM: Inhalt „lebensdaten“ im Aufbau dazugekommen (steht in keiner Eingabe)'])[2]['content'], 'keine neuen Bedingungen, Teile oder Inhalte'),
    json_encode([$eh['fassung'], $eh['maengel'], $eh['prompt'], $eh['schritte'][0]['repariert'] ?? null], JSON_UNESCAPED_UNICODE));
$fb = fn(string $f) => zuordnung_form_bruch(['form' => $f]);
pruefe('Bruchstück: FORM-Satz ohne Tätigkeit oder mit hängendem „so“ ist ein Befund, ganze Sätze nicht',
    $fb('Erstelle 15 Lernkarten. 20 Lernkarten. Auf Englisch.') === ['FORM: Satzbruchstück („20 Lernkarten“)', 'FORM: Satzbruchstück („Auf Englisch“)']
    && $fb('Die Tabelle soll so aufgebaut sein.') === ['FORM: hängendes „so“ („Die Tabelle soll so aufgebaut sein“)'] && $fb('Gestalte die Folien so.') !== []
    && $fb('Jede Lernkarte hat eine Frage. Mach es nicht so kompliziert. Erklär es so, dass ich es verstehe. Halte dich an 300 Wörter. Gib mir 15 Lernkarten.') === []
    && $fb('Am Ende ein Quiz mit 10 Fragen, die Lösungen extra. Die Dauer ist 10 Minuten. Schreib die Antwort auf Englisch.') === []
    && zuordnung_hart($fb('20 Lernkarten.')) === []);
pruefe('Konzept: aus der AUFGABE verschoben wird ein ganzer Satz mit Tätigkeitswort, nie ein Bruchstück',
    zuordnung_konzept_satz('Menge', '20 Lernkarten') === 'Gib mir 20 Lernkarten.' && zuordnung_konzept_satz('Menge', '10 Minuten') === 'Die Dauer ist 10 Minuten.'
    && zuordnung_konzept_satz('Menge', 'in 5 Sätzen') === 'Schreib die Antwort in 5 Sätzen.' && zuordnung_konzept_satz('Sprache', 'auf Englisch') === 'Schreib die Antwort auf Englisch.'
    && zuordnung_konzept_satz('Lösungen', 'und Lösungen') === 'Schreib die Antwort mit Lösungen.' && zuordnung_konzept_satz('Lösungen', 'Lösungen am Ende') === 'Schreib die Lösungen am Ende.'
    && array_map(fn($x) => $fb(zuordnung_konzept_satz(...$x)), [['Menge', '20 Lernkarten'], ['Menge', '10 Minuten'], ['Sprache', 'auf Englisch'], ['Stil', 'in einfachen Worten']]) === [[], [], [], []]);
pruefe('Inhalte: eine Kategorie statt Inhalt ist ein Platzhalter („Thema und Fragestellung der Diplomarbeit“), ein Thema nicht',
    inhalte_platzhalter('Thema und Fragestellung der Diplomarbeit', 'diplomarbeit hilfe') && inhalte_platzhalter('Inhalt der Mail', 'mail an die lehrerin')
    && inhalte_platzhalter('Branche des Praktikums', 'lebenslauf praktikum') && inhalte_platzhalter('Benötigte Unterlagen', 'bewerbung')
    && !inhalte_platzhalter('Teile der Pflanze', 'pflanze test') && !inhalte_platzhalter('Ablauf der Photosynthese', 'photosynthese') && !inhalte_platzhalter('Handyverbot an Schulen', 'aufsatz'));
$vf = fn(string ...$t) => array_map(fn($x) => ['knopf' => $x, 'satz' => $x . '.'], $t);
$af = ['hinweis' => '', 'vorwissen' => ['frage' => 'Was hast du schon?', 'betont' => 'schon', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => $vf('Ich habe noch nichts')],
    'haengt' => ['frage' => '', 'betont' => '', 'warum' => '', 'empfohlen' => false, 'vorschlaege' => []],
    'wozu' => ['frage' => 'Wofür?', 'betont' => 'Wofür', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => $vf('Ich gebe es ab')],
    'form' => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => $vf('Höchstens 300 Wörter', 'Als PDF zum Ausdrucken', 'Als Word-Datei')],
    'passt_wenn' => ['frage' => 'Woran?', 'betont' => 'Woran', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => $vf('Jeder Absatz hat ein Beispiel')]];
pruefe('FORM-Vorschläge: höchstens einer ist ein Dateiformat, ein zweites fällt weg',
    in_array('form 3: zweites Dateiformat', antwort_maengel($af, $rs, 'erörterung handyverbot'), true)
    && array_column(antwort_absichern($af, $rs, 'erörterung handyverbot')['form']['vorschlaege'], 'knopf') === ['Höchstens 300 Wörter', 'Als PDF zum Ausdrucken'],
    json_encode(antwort_maengel($af, $rs, 'erörterung handyverbot'), JSON_UNESCAPED_UNICODE));
pruefe('Prompts (Entscheidung eckdaten-und-form, N2 und N5; Entscheidung fragen): Inhalte sind Teile des Gegenstands, nie seine Wahl; die Hilfe-Frage bei Präsentationen zum Inhalt; Umfang als eigene Einzelwahl, nur einmal gefragt; höchstens ein Dateiformat; Aufbau ohne neue Inhalte und Bedingungen',
    !str_contains($sp20, '„Worum geht es in deiner Diplomarbeit?“') && str_contains($sp20, 'inhalte sind immer Teile dieses Gegenstands, nie seine Wahl') && str_contains($sp20, 'nie Überschriften, die erst die KI füllen müsste')
    && str_contains($sp20, 'Nie Nervosität, nie „zu viel Stoff“') && !str_contains($sp20, 'Was fällt dir beim Präsentieren schwer')
    && str_contains($sp20, "## umfang (Anfrage 3)\n") && str_contains($sp20, "Die Größe der Antwort wird nur einmal gefragt.\n- Wenn es eine Zahl zur Antwort gibt, eine Antwort der Person die Größe der Antwort schon sagt (auch ohne Zahl oder bei einer anderen Frage getippt, etwa „wenige kurze Einheiten“) oder unter ECKDATEN OFFEN GELASSEN eine Frage nach Anzahl oder Länge der Antwort steht: Die Frage entfällt.") && str_contains($sp20, 'Du schlägst drei Umfänge als Einzelwahl vor') && str_contains($sp20, 'Ein Dateiformat höchstens in einem Vorschlag')
    && str_contains($zu20, 'nie neue Inhalte in den Teilen') && str_contains($zu20, 'Keine Bedingung ohne Vorlage') && str_contains($zu20, 'Schritt für Schritt nur, wenn gerechnet wird'));

// ---------- Blindmessung Satz 15: Reparatur statt Verwerfen, Eckdaten, Oberbegriffe, Gesprächsreste, Widersprüche (Entscheidung ablauf) ----------
echo "\nReparatur, Eckdaten, Oberbegriffe, Gesprächsreste, Widersprüche\n";
pruefe('Nachfrage: Stil (Satz ohne Festlegung, erfundene Bedingung) braucht keinen zweiten Versuch; Erfundenes, Verlorenes und zu wenige Prüfpunkte schon',
    zuordnung_nachfragen(['FORM: Satz ohne neue Festlegung („Halte alles übersichtlich“)', 'FORM: Bedingung „in ganzen sätzen“ dazugekommen (steht in keiner Eingabe)']) === []
    && zuordnung_nachfragen(['FORM: Inhalt „lebensdaten“ im Aufbau dazugekommen (steht in keiner Eingabe)', 'Zahl weggefallen (5)', 'PASST WENN: weniger als 3 Prüfpunkte', 'WOZU: Gesprächsrest („egal“)'])
        === ['FORM: Inhalt „lebensdaten“ im Aufbau dazugekommen (steht in keiner Eingabe)', 'Zahl weggefallen (5)', 'PASST WENN: weniger als 3 Prüfpunkte', 'WOZU: Gesprächsrest („egal“)']);
pruefe('Fehlalarme: „direkt“ und „Fließtext“ sind Ausformulieren, „direkt ablesbar“ und „keine zusätzlichen Erklärungen“ nicht',
    zuordnung_handwerk_fremd(['form' => 'Beginne direkt mit der ersten Lernkarte. Schreib die Antwort als Fließtext.'] + $zf, $wf) === []
    && zuordnung_handwerk_fremd(['form' => 'Gib keine zusätzlichen Erklärungen.', 'passt_wenn' => ['Die Lösung ist direkt ablesbar.']] + $zf, $wf)
        === ['FORM: Bedingung „keine zusätzlichen“ dazugekommen (steht in keiner Eingabe)', 'PASST WENN: Bedingung „direkt ablesbar“ dazugekommen (steht in keiner Eingabe)'],
    json_encode(zuordnung_handwerk_fremd(['form' => 'Gib keine zusätzlichen Erklärungen.', 'passt_wenn' => ['Die Lösung ist direkt ablesbar.']] + $zf, $wf), JSON_UNESCAPED_UNICODE));
$zfp = ['passt_wenn' => ['Jede Lernkarte erklärt einen Fachbegriff.', 'Die Lernkarten sind gut.', 'Jede Lernkarte hat eine Frage und eine Antwort.', 'Es gibt 15 Lernkarten.']] + $zf;
$wfo = ['passt_wenn' => []] + $wf; // ohne Wahl schreibt die KI die Prüfpunkte selbst (Entscheidung eckdaten-und-form)
$er = zuordnung_ablauf($wfo, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfp]), microtime(true) + 30);
pruefe('Reparatur (Entscheidung ablauf): ein Prüfpunkt mit weichem Wort bleibt stehen, kein Befund; eine Anfrage, die KI-Fassung gilt',
    $er['fassung'] === 'zuordnung1' && $er['maengel'] === [] && $fragen14 === ['zuordnen'] && str_contains($er['prompt'], 'Die Lernkarten sind gut.') && ($er['schritte'][0]['repariert'] ?? []) === [],
    json_encode([$er['fassung'], $er['maengel'], $er['schritte'][0]['repariert'] ?? null], JSON_UNESCAPED_UNICODE));
$zfz = ['form' => 'Erstelle 15 Lernkarten mit je einer Frage und einer Antwort. Schreib die Antwort unter die Frage, ohne Fachbegriffe.'] + $zf;
$ez = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfz, $zfz]), microtime(true) + 30);
pruefe('Reparatur: ein Satz mit erfundener Verneinung fällt weg, wenn dabei kein Wort der Person verloren geht',
    $ez['fassung'] === 'zuordnung1' && !str_contains($ez['prompt'], 'ohne Fachbegriffe') && str_contains($ez['prompt'], 'Erstelle 15 Lernkarten'), json_encode([$ez['fassung'], $ez['maengel'], $ez['schritte'][0]['server_maengel'] ?? null], JSON_UNESCAPED_UNICODE));
$zfs = ['form' => 'Erstelle 15 Lernkarten mit je einer Frage und einer Antwort. Auf Englisch. Schreib die Antwort unter die Frage.'] + $zf;
$wfs = ['form' => $wf['form'] . ' Auf Englisch.'] + $wf;
$es = zuordnung_ablauf($wfs, 'ernährung kohlenhydrate lernen', $kf . ' auf englisch', $fake([$zfs]), microtime(true) + 30);
$es2 = zuordnung_ablauf($wfs, 'ernährung kohlenhydrate lernen', $kf . ' auf englisch', $fake([$zfs, ['form' => 'Erstelle 15 Lernkarten mit je einer Frage und einer Antwort, alles auf Englisch. Schreib die Antwort unter die Frage.'] + $zf]), microtime(true) + 30);
pruefe('N3 (Entscheidung eckdaten-und-form): ein Bruchstück in FORM schreibt der Server nicht zum Satz um; es löst die Nachfrage aus, die ganze Fassung der KI gilt',
    $es['fassung'] === 'zuordnung1' && $es['maengel'] === ['FORM: Satzbruchstück („Auf Englisch“)'] && !str_contains($es['prompt'], 'Schreib die Antwort auf Englisch.')
    && str_contains($es['prompt'], 'Auf Englisch.') && $es2['fassung'] === 'zuordnung2' && $es2['maengel'] === [] && str_contains($es2['prompt'], 'alles auf Englisch'),
    json_encode([$es['fassung'], $es['maengel'], $es['prompt']], JSON_UNESCAPED_UNICODE));
pruefe('Gesprächsrest (G5): Verweigerung, Slang und Unsicherheit ohne Gegenstand sind Befunde; Unsicherheit mit Gegenstand („keine Idee für …“, „weiß nicht, wie …“) ist Lage',
    zuordnung_gespraechsrest(['wozu' => 'Plf nächste Woche, will nicht wieder abkacken.'] + $zf) === ['WOZU: Gesprächsrest („abkacken“)']
    && zuordnung_gespraechsrest(['lage' => 'Es geht um Kohlenhydrate. Keine Ahnung.'] + $zf) === ['HINTERGRUND: Gesprächsrest („Keine Ahnung“)']
    && zuordnung_gespraechsrest(['lage' => 'Ich habe keine Idee für ein offenes Ende.'] + $zf) === []
    && zuordnung_gespraechsrest(['lage' => 'Ich weiß nicht, wie man Brüche kürzt.'] + $zf) === [] && zuordnung_gespraechsrest($zf) === []);
$eg = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([['lage' => 'Es geht um Kohlenhydrate. Ist mir egal.'] + $zf]), microtime(true) + 30);
$eg2 = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([['wozu' => 'Egal, Hauptsache Test.'] + $zf, $zf]), microtime(true) + 30);
pruefe('Gesprächsrest im Ablauf: als eigener Satz gestrichen; steckt er im einzigen Satz, zweiter Versuch',
    $eg['fassung'] === 'zuordnung1' && $eg['maengel'] === [] && !str_contains($eg['prompt'], 'egal') && $eg2['fassung'] === 'zuordnung2' && $eg2['maengel'] === [],
    json_encode([$eg['fassung'], $eg['maengel'], $eg2['fassung'], $eg2['maengel']], JSON_UNESCAPED_UNICODE));
$zfw = ['passt_wenn' => ['Jede Lernkarte erklärt einen Fachbegriff.', 'Es gibt 10 Lernkarten.', 'Jede Lernkarte hat eine Frage und eine Antwort.']] + $zf;
$ew = zuordnung_ablauf($wfo, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfw]), microtime(true) + 30);
$ew2 = zuordnung_ablauf($wfo, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfw, $zf]), microtime(true) + 30);
pruefe('Widerspruch: ein Prüfpunkt mit anderer Zahl als FORM ist ein Befund; der Server gleicht ihn nicht an (Entscheidung eckdaten-und-form, N3), die Nachfrage holt ihn; kurz und ausführlich zugleich ist ein Befund',
    zuordnung_widerspruch($zfw) === ['PASST WENN: „10 Lernkarten“ widerspricht FORM („15 Lernkarten“)'] && zuordnung_widerspruch($zf) === []
    && zuordnung_widerspruch(['passt_wenn' => ['Die Zusammenfassung hat 150 Wörter.'], 'form' => 'Schreib 200 Wörter.'] + $zf) === ['PASST WENN: „150 Wörter“ widerspricht FORM („200 Wörter“)']
    && zuordnung_widerspruch(['passt_wenn' => ['Die Zusammenfassung hat 150 Wörter.'], 'form' => 'Schreib höchstens 200 Wörter.'] + $zf) === []
    && zuordnung_widerspruch(['passt_wenn' => ['Die Zusammenfassung hat 150 Wörter.'], 'form' => 'Schreib 150 bis 200 Wörter.'] + $zf) === []
    && zuordnung_widerspruch(['form' => 'Mach es kurz. Erklär jeden Begriff ausführlich.'] + $zf) === ['FORM: widersprüchliche Länge (kurz und ausführlich)']
    && !str_contains($ew['prompt'], 'Es gibt 15 Lernkarten.') && in_array('PASST WENN: „10 Lernkarten“ widerspricht FORM („15 Lernkarten“)', $ew['maengel'], true)
    && $ew2['fassung'] === 'zuordnung2' && $ew2['maengel'] === [] && str_contains($ew2['prompt'], 'Es gibt 15 Lernkarten.'),
    json_encode([zuordnung_widerspruch($zfw), $ew['fassung'], $ew['maengel'], $ew2['fassung'], $ew2['maengel']], JSON_UNESCAPED_UNICODE));
$au = ['form' => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => $vf('Als Tabelle', 'Lösungen am Ende', 'Auf Englisch')]] + $af;
pruefe('Umfang (Entscheidung ablauf): keine Wortregel mehr; ein FORM-Satz ohne Umfang ist kein Mangel, die Eckdaten setzt der Server',
    !preg_grep('/Umfang/u', antwort_maengel($au, $rs, 'erörterung handyverbot')) && !function_exists('form_umfang') && !function_exists('umfang_einzelzahl')
    && array_column(antwort_waehlen($au, $af, $rs, 'erörterung handyverbot')['form']['vorschlaege'], 'knopf') === ['Als Tabelle', 'Lösungen am Ende', 'Auf Englisch'],
    json_encode(antwort_maengel($au, $rs, 'erörterung handyverbot'), JSON_UNESCAPED_UNICODE));
$io = ['inhalte' => ['frage' => 'Was kommt dran?', 'betont' => 'dran', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => $vf('Grundlagen der Zelle', 'Zellteilung', 'Wichtige Begriffe')]];
pruefe('Inhalte: Oberbegriffe („Grundlagen der Zelle“, „Wichtige Begriffe“, „Überblick“) fallen weg, Kernstoffe und selbst Getipptes bleiben',
    array_column(antwort_absichern($io, ['required' => ['inhalte']], 'bio zelle test')['inhalte']['vorschlaege'], 'knopf') === ['Zellteilung']
    && inhalte_oberbegriff('Überblick über die Zellteilung', 'zelle') && !inhalte_oberbegriff('Rekursive Funktionen mit Rückgabewerten', 'rekursion')
    && !inhalte_oberbegriff('Grundlagen der Elektrotechnik', 'grundlagen der elektrotechnik test') && !inhalte_oberbegriff('Mitose', 'zelle'));
pruefe('Prompts: Kernstoffe statt Oberbegriffe, das Thema klärt die Lücke (Entscheidung eckdaten-und-form, N2); Gesprächsreste nicht übernehmen, Widersprüche zugunsten der späteren Wahl, Teilergebnisse in FORM',
    str_contains($sp20, 'Jeder Knopf nennt eine Sache, nie eine Sorte') && str_contains($sp20, 'die Idee mit ihren eigenen Worten als vollständiger Auftrag') && str_contains($sp20, 'stell nie die Frage der Lücke ein zweites Mal') && str_contains($zu20, '„Weiß nicht“, „egal“, „keine Ahnung“')
    && str_contains($zu20, 'Sonst gilt die konkretere (eine Zahl gegen „kurz“).') && str_contains($zu20, 'Sonst gilt die spätere.') && str_contains($zu20, 'mehrere Teilergebnisse') && str_contains($zu20, 'was form festlegt, prüft nur ein gewählter Punkt'));
