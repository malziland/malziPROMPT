<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 25

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Blindmessung Satz 16: Eckdaten als ERST FRAGEN, Spannen statt Einzelzahlen, Anliegen, Platzhalter (Entscheidung ablauf) ----------
echo "\nEckdaten, Spannen, Anliegen, Platzhalter\n";
$ek = fn(array $w) => prompt_teile($w + ['klasse' => TEST_KLASSE, 'wozu' => 'Ich halte es in der Schule.', 'inhalte' => ['London']]);
$e_vortrag = $ek(['aufgabe' => 'Erstell mir Folien mit Sprechtext.', 'form' => 'Wenige Folien mit Bildideen.']);
$e_da = $ek(['aufgabe' => 'Erstell mir Folien mit Sprechtext.', 'form' => '5 bis 7 Minuten Redezeit.', 'wozu' => 'Wir präsentieren zu dritt.']);
$e_plan = $ek(['aufgabe' => 'Erstell mir einen Lernplan.', 'form' => 'Als Tabelle.', 'wozu' => 'egal']);
$e_meinung = $ek(['aufgabe' => 'Hilf mir bei meiner Erörterung zum Handyverbot.', 'form' => '300 bis 400 Wörter.']);
$e_erkl = $ek(['aufgabe' => 'Erklär mir die Photosynthese.', 'form' => 'Kurz.']);
$fr_v = [['art' => 'redezeit', 'frage' => 'Wie lange dauert deine Präsentation?'], ['art' => 'wer_praesentiert', 'frage' => 'Präsentierst du allein']];
$e_gefragt = $ek(['aufgabe' => 'Erstell mir Folien mit Sprechtext.', 'form' => 'Wenige Folien.', 'eckdaten_fragen' => $fr_v]);
$e_halb = $ek(['aufgabe' => 'Erstell mir Folien mit Sprechtext.', 'form' => 'Wenige Folien.', 'eckdaten_fragen' => $fr_v, 'eckdaten' => [['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute']]]);
$e_getippt = $ek(['aufgabe' => 'Erstell mir Folien.', 'form' => 'Wenige Folien.', 'eckdaten_fragen' => $fr_v, 'eckdaten_eigen' => '7 min']);
$e_frei = $ek(['aufgabe' => 'Erstell mir Folien.', 'form' => 'Wenige Folien.', 'eckdaten_fragen' => $fr_v, 'eckdaten_eigen' => 'wir sind zu zweit, 10 min']);
pruefe('ERST FRAGEN (G2): ohne gestellte Fragen der feste Satz, auch bei Folien, Plan, Erörterung und offenem WOZU (keine Wortregeln je Art mehr)',
    $e_vortrag['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && $e_da['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && $e_erkl['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN
    && $e_plan['WOZU'] === SATZ_WOZU_OFFEN && $e_plan['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && $e_meinung['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN
    && !defined('ECKDATEN') && !defined('ECKDATEN_ART') && !function_exists('eckdaten_fehlend'),
    json_encode([$e_vortrag['ERST FRAGEN'], $e_plan['ERST FRAGEN'], $e_meinung['ERST FRAGEN']], JSON_UNESCAPED_UNICODE));
pruefe('ERST FRAGEN (Entscheidung sieben-bausteine): gestellte und nicht beantwortete Eckdaten-Fragen kommen nicht als Frage an die Antwort-KI; ERST FRAGEN ist immer der fixe Satz, ob die Seite offen, halb, per Knopf oder getippt beantwortet ist',
    $e_gefragt['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && $e_halb['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN
    && !str_contains(prompt_text($e_gefragt), 'Präsentierst du allein') && !str_contains(prompt_text($e_halb), 'Präsentierst du allein')
    && $e_getippt['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN
    && $e_frei['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && erst_fragen_ok(prompt_text($e_gefragt)),
    json_encode([$e_gefragt['ERST FRAGEN'], $e_halb['ERST FRAGEN'], $e_getippt['ERST FRAGEN'], $e_frei['ERST FRAGEN']], JSON_UNESCAPED_UNICODE));
pruefe('ERST FRAGEN (G1, G2): Reihenfolge des Ablaufs (Stichwort, Inhalte, Eckdaten), jede Frage einmal; ein eigener belegter Wunsch hat Vorrang',
    offene_fragen(['stichwort_frage' => 'Welcher Beruf?', 'stichwort' => '', 'offen' => ['inhalte'], 'eckdaten_fragen' => $fr_v])
        === ['Welcher Beruf?', FRAGE_INHALTE_OFFEN, 'Wie lange dauert deine Präsentation?', 'Präsentierst du allein?']
    && offene_fragen(['offen' => ['inhalte'], 'inhalte' => ['Big Ben']]) === [] && offene_fragen(['eckdaten_fragen' => ['redezeit']]) === []
    && erst_fragen_satz(['offen' => ['inhalte']], 'Frag mich nichts, leg los') === 'Frag mich nichts, leg los.');
pruefe('Offene Fragen (offene_fragen_wege(), für FORM und Anfrage 3): der Weg folgt der Struktur der Frage; ERST FRAGEN bleibt trotzdem der fixe Satz (Entscheidung sieben-bausteine löst Entscheidung fragen ab)',
    offene_fragen_wege(['stichwort_frage' => 'Welches Spiel?', 'stichwort' => '', 'offen' => ['inhalte'], 'inhalte_frage' => 'Welche Regeln?',
        'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Aufgaben?', 'bezug' => 'antwort'], ['art' => 'bis_test', 'frage' => 'Wann ist der Test?', 'bezug' => 'lage'],
        ['art' => 'textlaenge', 'frage' => 'Wie lang ist dein Aufsatz?', 'bezug' => 'material']]])
        === [['frage' => 'Welches Spiel?', 'weg' => 'vorschlag'], ['frage' => 'Welche Regeln?', 'weg' => 'vorschlag'], ['frage' => 'Wie viele Aufgaben?', 'weg' => 'selbst'],
            ['frage' => 'Wann ist der Test?', 'weg' => 'rueck'], ['frage' => 'Wie lang ist dein Aufsatz?', 'weg' => 'rueck']]
    && erst_fragen_satz(['stichwort_frage' => 'Welches Spiel?', 'stichwort' => '', 'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Aufgaben?', 'bezug' => 'antwort'],
        ['art' => 'bis_test', 'frage' => 'Wann ist der Test?', 'bezug' => 'lage']]])
        === FIXSATZ_ERST_FRAGEN
    && erst_fragen_satz([]) === FIXSATZ_ERST_FRAGEN && !defined('SATZ_ERST_FRAGEN_OFFEN'));
// Anlass Entscheidung sieben-bausteine: eine unbeantwortete Lage-Frage wurde zu „Frag mich zuerst: …“, die Antwort-KI fragte nur
$e_lage = prompt_teile(['aufgabe' => 'Gib mir Geschenkideen für meine Schwester.', 'wozu' => 'Sie hat bald Geburtstag.', 'form' => 'Als Liste.', 'klasse' => TEST_KLASSE,
    'eckdaten_fragen' => [['art' => 'budget', 'frage' => 'Wie viel möchtest du ausgeben?', 'bezug' => 'lage']]]);
pruefe('ERST FRAGEN (Entscheidung sieben-bausteine): eine unbeantwortete Eckdaten-Frage mit Bezug „lage“ gibt genau FIXSATZ_ERST_FRAGEN, der Prompt enthält „Frag mich zuerst:“ nicht',
    offene_fragen(['eckdaten_fragen' => [['art' => 'budget', 'frage' => 'Wie viel möchtest du ausgeben?', 'bezug' => 'lage']]]) === ['Wie viel möchtest du ausgeben?']
    && $e_lage['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && !str_contains(prompt_text($e_lage), 'Frag mich zuerst:')
    && !str_contains(prompt_text($e_lage), 'Wie viel möchtest du ausgeben'),
    json_encode($e_lage, JSON_UNESCAPED_UNICODE));
$wz = ['aufgabe' => 'Erstell mir Folien.', 'wozu' => 'Ich präsentiere.', 'form' => 'Wenige Folien.', 'klasse' => TEST_KLASSE, 'inhalte' => ['London'], 'passt_wenn' => []];
$zw = ['aufgabe' => 'Erstell mir Folien.', 'wozu' => 'Ich präsentiere.', 'lage' => '', 'stoff' => ['London'], 'form' => 'Mach wenige Folien.', 'passt_wenn' => ['Es gibt Folien.'],
    'erst_fragen' => 'Frag mich zuerst nach meinem Lehrbuch.'];
pruefe('ERST FRAGEN: ein eigener Wunsch ersetzt den Satz nur, wenn eine Eingabe ihn trägt; der Server streicht ihn sonst',
    zuordnung_glaetten($zw, $wz)['erst_fragen'] === ''
    && zuordnung_glaetten($zw, ['form' => 'Wenige Folien, frag mich vorher nach meinem Lehrbuch'] + $wz)['erst_fragen'] === 'Frag mich zuerst nach meinem Lehrbuch.'
    && str_contains(zuordnung_prompt($wz, $zw), 'ERST FRAGEN: Frag mich zuerst nach meinem Lehrbuch.')
    && in_array('erst_fragen', zuordnen_schema()['required'], true) && !erst_fragen_belegt('frag mich die vokabeln ab') && erst_fragen_belegt('frag nicht, leg gleich los'));
$fs = fn(string ...$k) => ['form' => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)]];
$m_einzel = antwort_maengel($fs('10 Minuten Redezeit', 'Als Tabelle', 'Lösungen am Ende'), ['required' => ['form']], 'erklär mir london');
pruefe('FORM (Entscheidung ablauf): eine Einzelzahl oder zwei Umfänge sind kein Mangel mehr; den Umfang leitet die KI aus den Eckdaten ab',
    !preg_grep('/Umfang/u', $m_einzel) && !preg_grep('/Umfang/u', antwort_maengel($fs('5 bis 7 Minuten', '6 bis 8 Folien', 'Als Tabelle'), ['required' => ['form']], 'erklär mir london'))
    && array_column(antwort_absichern($fs('10 Minuten Redezeit', 'Als Tabelle', 'Lösungen am Ende'), ['required' => ['form']], 'erklär mir london')['form']['vorschlaege'], 'knopf') === ['10 Minuten Redezeit', 'Als Tabelle', 'Lösungen am Ende'],
    json_encode($m_einzel, JSON_UNESCAPED_UNICODE));
$as = fn(string ...$k) => ['aufgabe' => ['frage' => 'Was?', 'betont' => 'Was', 'warum' => 'x', 'empfohlen' => true, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)]];
pruefe('AUFGABE: wer selbst schreiben will, bekommt nicht nur fertige Texte; beim Lernen mindestens eine Übungsform',
    in_array('aufgabe: alle Vorschläge liefern den fertigen Text, die Person will selbst schreiben', antwort_maengel($as('Schreib mir einen Aufsatz über Hunde', 'Schreib mir einen kurzen Text über Hunde', 'Verfass mir eine Erörterung'), ['required' => ['aufgabe']], 'hilfe beim aufsatz über hunde, will selbst schreiben'), true)
    && !preg_grep('/fertigen Text/u', antwort_maengel($as('Erstell mir eine Gliederung für den Aufsatz', 'Schreib mir einen Aufsatz über Hunde', 'Gib mir Feedback'), ['required' => ['aufgabe']], 'hilfe beim aufsatz'))
    && in_array('aufgabe: kein Vorschlag ist eine Übungsform', antwort_maengel($as('Erklär mir die Zelle', 'Fass mir die Zelle zusammen', 'Erklär mir die Mitose'), ['required' => ['aufgabe']], 'bio zelle lernen'), true)
    && !preg_grep('/Übungsform/u', antwort_maengel($as('Erklär mir die Zelle', 'Erstell mir Lernkarten zur Zelle', 'Erstell mir ein Quiz'), ['required' => ['aufgabe']], 'bio zelle lernen'))
    && !preg_grep('/Übungsform/u', antwort_maengel($as('Erstell mir Folien', 'Schreib mir einen Sprechtext', 'Gib mir eine Gliederung'), ['required' => ['aufgabe']], 'referat lernen')));
$iv = ['inhalte' => ['frage' => 'Was kommt dran?', 'betont' => 'dran', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], ['Mitose', 'Biologie: Zellkern', 'Meine eigenen Notizen'])],
    'haengt' => ['frage' => 'Wobei brauchst du am meisten Hilfe?', 'betont' => 'Hilfe', 'warum' => 'x', 'empfohlen' => false, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], ['Ich habe schon ein Thema', 'Ich weiß nicht, wie ich anfangen soll'])]];
$iv_a = antwort_absichern($iv, ['required' => ['inhalte', 'haengt']], 'präsentation zelle');
$pv = prompt_teile(['aufgabe' => 'Erklär mir die Zelle.', 'wozu' => 'Test.', 'form' => 'Kurz.', 'klasse' => TEST_KLASSE, 'inhalte' => ['Hobbys, z. B. Fußball', 'Meine Notizen'], 'haengt' => ['Ich habe schon Ideen', 'Ich kann nicht kürzen']]);
pruefe('Platzhalter: fremdes Fach und Verweise ohne Inhalt fallen aus den Vorschlägen (auch bei der Hilfe-Frage) und aus dem Prompt, „z. B.“ bleibt als Markierung stehen (Gesamtprüfung C4: ein Beispiel wird keine Vorgabe)',
    array_column($iv_a['inhalte']['vorschlaege'], 'knopf') === ['Mitose'] && array_column($iv_a['haengt']['vorschlaege'], 'knopf') === ['Ich weiß nicht, wie ich anfangen soll']
    && str_contains($pv['HINTERGRUND'], 'Ich kann nicht kürzen. Halte dich an diese Angaben: Hobbys, z. B. Fußball.') && !str_contains($pv['HINTERGRUND'], 'Ideen'),
    json_encode([$iv_a, $pv['HINTERGRUND']], JSON_UNESCAPED_UNICODE));
$zm = ['aufgabe' => 'Erstell mir Lernkarten.', 'wozu' => 'Ich lerne mit 15 Lernkarten für den Test.', 'lage' => '', 'stoff' => ['Zelle'], 'form' => 'Schreib Frage und Antwort.', 'passt_wenn' => ['a', 'b', 'c'], 'erst_fragen' => ''];
pruefe('Zuordnung: Prompts verlangen dasselbe Ergebnis in AUFGABE, FORM und PASST WENN; eine Menge im WOZU ist nur Vermerk (Entscheidung eckdaten-und-form)',
    (bool)preg_grep('/^Konzept: WOZU: Menge/u', konzept_maengel(zuordnung_prompt(['klasse' => TEST_KLASSE], $zm)))
    && str_contains($zu20, 'AUFGABE, form und PASST WENN, auch die angetippten Punkte, beschreiben dasselbe Ergebnis') && str_contains($sp20, 'nur Teilthemen und Fachbegriffe des genannten Themas')
    && str_contains($sp20, 'nie den fertigen Text') && str_contains($sp20, 'Mindestens einer ist eine Übungsform'), json_encode(konzept_maengel(zuordnung_prompt(['klasse' => TEST_KLASSE], $zm)), JSON_UNESCAPED_UNICODE));

// ---------- Blindmessung Satz 17: Sorten statt Stoff, Zahl der Person, Eckdaten je Art, erster Vorschlag, Verlust (Entscheidung ablauf) ----------
pruefe('INHALTE: Sorte von Stoff ist ein Platzhalter, der Stoff selbst und Fragestellungen an einen Gegenstand nicht',
    inhalte_sorte('Hauptwerke des Künstlers', 'präsentation leonardo') && inhalte_sorte('Wichtige Ereignisse', 'französische revolution')
    && inhalte_sorte('Eigenschaften von Säuren', 'chemie säuren') && inhalte_sorte('Merkmale und Arten von Gedichten', 'gedichte')
    && !inhalte_sorte('Mona Lisa und Abendmahl', 'leonardo') && !inhalte_sorte('Hauptwerke: Mona Lisa, Abendmahl', 'leonardo')
    && !inhalte_sorte('Ursachen des Ersten Weltkriegs', 'erster weltkrieg') && !inhalte_sorte('Vor- und Nachteile von Social Media', 'social media')
    && !inhalte_sorte('Eigenschaften von Säuren', 'eigenschaften von säuren lernen')
    && in_array('inhalte 1: Platzhalter: Sorte von Stoff statt Stoff', antwort_maengel(['inhalte' => ['frage' => 'Was?', 'betont' => 'x', 'warum' => 'x', 'empfohlen' => false,
        'vorschlaege' => [['knopf' => 'Hauptwerke des Künstlers', 'satz' => 'Hauptwerke des Künstlers']]]], ['required' => ['inhalte']], 'präsi leonardo'), true));
$as17 = fn(string ...$k) => ['aufgabe' => ['frage' => 'Was?', 'betont' => 'Was', 'warum' => 'x', 'empfohlen' => true, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)]];
$ab17 = antwort_absichern($as17('Recherchier mir Infos über Wale', 'Erstell mir Folien mit Stichpunkten zu Walen', 'Erklär mir Wale'), ['required' => ['aufgabe']], 'ich möchte eine präsentation über wale');
$ab17b = antwort_absichern($as17('Schreib mir die Bewerbung', 'Gib mir Tipps für meine Bewerbung', 'Erstell mir eine Gliederung'), ['required' => ['aufgabe']], 'hilf mir bei meiner bewerbung');
pruefe('AUFGABE: der erste Vorschlag folgt der Art der Idee (umgeordnet), sonst Mangel; bei Hilfe kein fertiger Text zuerst',
    $ab17['aufgabe']['vorschlaege'][0]['knopf'] === 'Erstell mir Folien mit Stichpunkten zu Walen' && $ab17b['aufgabe']['vorschlaege'][0]['knopf'] === 'Gib mir Tipps für meine Bewerbung'
    && in_array('aufgabe: kein Vorschlag folgt der Art der Idee (Präsentation)', antwort_maengel($as17('Recherchier mir Infos', 'Erklär mir Wale', 'Fass mir Wale zusammen'), ['required' => ['aufgabe']], 'präsi über wale'), true)
    && !preg_grep('/Art der Idee/u', antwort_maengel($as17('Erklär mir Wale', 'Fass mir Wale zusammen', 'Erstell mir ein Quiz'), ['required' => ['aufgabe']], 'wale')),
    json_encode([$ab17, $ab17b], JSON_UNESCAPED_UNICODE));
pruefe('FORM: eine getippte Zahl mit Kurzform der Einheit („10 min“, „10-minütig“) streicht Spannen ohne diese Zahl; eine Einzelzahl in PASST WENN ist kein Mangel mehr (Entscheidung ablauf)',
    einheit_lang('präsi 10min, 10-minütige rede') === 'präsi 10 Minuten, 10 Minuten rede'
    && vorschlag_zahl_widerspruch('5 bis 7 Minuten Redezeit', 'präsentation über wale 10 min') !== ''
    && vorschlag_zahl_widerspruch('10 Minuten Redezeit', 'präsentation über wale 10min') === ''
    && antwort_maengel(['passt_wenn' => ['frage' => 'x', 'betont' => 'x', 'warum' => 'x', 'empfohlen' => false,
        'vorschlaege' => [['knopf' => 'Es gibt 3 Tipps', 'satz' => 'Es gibt 3 Tipps.']]]], ['required' => ['passt_wenn']], 'gib mir ein paar tipps') === []); // ohne „genau“: Entscheidung eckdaten-und-form
$pm = prompt_teile(['aufgabe' => 'Gib mir Rückmeldung zu meinem Aufsatz.', 'wozu' => 'Ich gebe ihn ab.', 'form' => 'Liste.', 'klasse' => TEST_KLASSE, 'inhalte' => ['Handyverbot']]);
$pm2 = prompt_teile(['aufgabe' => 'Gib mir Rückmeldung zu meinem Aufsatz.', 'wozu' => 'x', 'form' => 'x', 'klasse' => TEST_KLASSE, 'eigener_text' => 'meinen Aufsatz']);
$pm3 = prompt_teile(['aufgabe' => 'Frag mich ab und korrigier meine Antworten.', 'wozu' => 'x', 'form' => 'x', 'klasse' => TEST_KLASSE]);
pruefe('Rückmeldung: Der Prompt sagt genau einmal, dass das Material eingefügt wird (nicht bei Abfragen)',
    substr_count($pm['HINTERGRUND'], SATZ_MATERIAL) === 1 && !str_contains($pm2['HINTERGRUND'], SATZ_MATERIAL)
    && substr_count($pm2['HINTERGRUND'], 'unter diesem Prompt ein') === 1 && !str_contains($pm3['HINTERGRUND'], SATZ_MATERIAL)
    && in_array(SATZ_MATERIAL, zuordnung_feste_saetze(['aufgabe' => 'Gib mir Feedback zu meinem Text.']), true), json_encode([$pm, $pm2], JSON_UNESCAPED_UNICODE));
$zp = ['aufgabe' => 'x', 'wozu' => 'x', 'lage' => '', 'stoff' => [], 'form' => 'Folien mit Stichpunkten.', 'passt_wenn' => ['Jede Folie hat Stichpunkte.'], 'erst_fragen' => ''];
pruefe('Zuordnung: ein gewählter PASST-WENN-Punkt, der verloren ist, ist ein Befund (Verlust)',
    zuordnung_passt_verloren($zp, ['passt_wenn' => ['Jede Folie hat einen Sprechtext mit Beispielen']]) === ['PASST WENN: gewählter Prüfpunkt „Jede Folie hat einen Sprechtext mit Beispielen“ fehlt']
    && zuordnung_verlust(zuordnung_passt_verloren($zp, ['passt_wenn' => ['Jede Folie hat einen Sprechtext mit Beispielen']]))
    && zuordnung_passt_verloren($zp, ['passt_wenn' => ['Jede Folie hat Stichpunkte']]) === []);

// Prüfpunkt ohne Aussage (Entscheidung ablauf): Beschimpfung, Abwertung, Slang, nur Zeichen werden nie Prüfpunkt
$pb = 'Ich brauche Übungsaufgaben zu Bruchrechnen für die Schularbeit. Erstell mir 10 Aufgaben zum Kürzen.';
$pleer = ['bist du dumm', 'Bist du dumm oder was?', 'egal', 'passt schon', 'mir doch wurscht', 'is ma blunzn', 'passt eh', 'du Hirsch', 'oida',
    'voll leiwand', '???', '👍👍', 'halt die Goschn', 'was waß i', 'jo eh', 'bist du deppert, oida', 'Wenn es gut ist.', 'interessiert mi ned', 'whatever bro', 'nice', 'keine Ahnung'];
$pvoll = ['Alle 10 Aufgaben haben eine Lösung.', 'wenn ich die Brüche danach kürzen kann', 'Die Erklärung ist verständlich.', 'nicht langweilig',
    'kein Blödsinn drin', 'kurz und knackig', 'egal, Hauptsache mit Lösungen', 'wenn es verständlich ist', 'bruchrechnen passt', 'Es passt so, dass ich lernen kann'];
pruefe('PASST WENN: eine Eingabe ohne Aussage erkannt, auch österreichisch; Eingaben mit Inhalt bleiben',
    array_filter($pleer, fn($x) => !eingabe_ohne_aussage($x, $pb)) === [] && array_filter($pvoll, fn($x) => eingabe_ohne_aussage($x, $pb)) === [],
    json_encode([array_values(array_filter($pleer, fn($x) => !eingabe_ohne_aussage($x, $pb))), array_values(array_filter($pvoll, fn($x) => eingabe_ohne_aussage($x, $pb)))], JSON_UNESCAPED_UNICODE));
$pf = ['aufgabe' => 'Erklär mir die Photosynthese.', 'wozu' => 'Für den Test.', 'form' => 'Kurze Erklärung.', 'klasse' => TEST_KLASSE];
$pf1 = prompt_teile($pf + ['passt_wenn' => ['bist du dumm']]);
$pf2 = prompt_teile($pf + ['passt_wenn' => ['Die Erklärung hat ein Beispiel.', 'mir doch wurscht']]);
$pf3 = prompt_teile(passt_wenn_mit_aussage($pf + ['passt_wenn' => ['passt schon']]));
pruefe('PASST WENN: eine Antwort ohne Aussage wird nie Prüfpunkt, auch nicht in der zusammengesetzten Fassung; dann gilt der Rest oder der feste Satz',
    $pf1['PASST WENN'] === FIXSATZ_PRUEFEN && $pf2['PASST WENN'] === 'Die Erklärung hat ein Beispiel. ' . FIXSATZ_PRUEFEN && $pf3['PASST WENN'] === FIXSATZ_PRUEFEN,
    json_encode([$pf1['PASST WENN'], $pf2['PASST WENN'], $pf3['PASST WENN']], JSON_UNESCAPED_UNICODE));
$pgesehen = [];
$pab = zuordnung_ablauf($pf + ['passt_wenn' => ['du Hirsch'], 'inhalte' => []], 'photosynthese erklären', 'photosynthese erklären',
    function (string $art, array $n, int $s) use (&$pgesehen): ?array { $pgesehen[] = json_encode($n, JSON_UNESCAPED_UNICODE); return null; }, microtime(true) + 30);
pruefe('PASST WENN: die KI sieht eine Antwort ohne Aussage nicht, die Ersatzfassung hat sie nicht; als Rest der Zuordnung ist sie ein Befund',
    $pgesehen !== [] && !str_contains(implode(' ', $pgesehen), 'Hirsch') && !str_contains($pab['prompt'], 'Hirsch')
    && zuordnung_gespraechsrest(['aufgabe' => 'x', 'wozu' => 'x', 'lage' => '', 'stoff' => [], 'form' => 'x', 'passt_wenn' => ['Bist du deppert.']]) === ['PASST WENN: Gesprächsrest („Bist du deppert“)'],
    $pab['prompt']);
// Material-Satz bei jedem Bezug auf eigenes Material (Entscheidung ablauf)
$pmat = fn(array $x) => substr_count(prompt_teile($x + ['wozu' => 'x', 'form' => 'x', 'klasse' => TEST_KLASSE])['HINTERGRUND'], 'unter diesem Prompt ein');
pruefe('Material: wer sich auf eigenes Material bezieht, bekommt genau einmal den Einfügesatz; nicht, wenn es erst entsteht oder nur der Zweck ist',
    $pmat(['aufgabe' => 'Fass meine Notizen zusammen.']) === 1 && $pmat(['aufgabe' => 'Mach Quizfragen aus meiner Mitschrift.']) === 1
    && $pmat(['aufgabe' => 'Hilf mir bei meinem Lebenslauf.']) === 1 && $pmat(['aufgabe' => 'Mach meine Präsentation spannender.']) === 1
    && $pmat(['aufgabe' => 'Erklär mir die Fehler in meiner Hausübung.']) === 1 && $pmat(['aufgabe' => 'Kürze meinen Entwurf auf eine Seite.']) === 1
    && $pmat(['aufgabe' => 'Erstell Lernkarten.', 'inhalte' => ['aus meinen Notizen']]) === 1
    && $pmat(['aufgabe' => 'Fass meine Notizen zusammen.', 'eigener_text' => 'meine Notizen']) === 1
    && $pmat(['aufgabe' => 'Fass meine Notizen zusammen.', 'hintergrund_satz' => 'Ich habe meine Notizen unten eingefügt.']) === 0
    && $pmat(['aufgabe' => 'Schreib mir meinen Lebenslauf.']) === 0 && $pmat(['aufgabe' => 'Sammle Ideen für mein Referat.']) === 0
    && $pmat(['aufgabe' => 'Erklär mir die Photosynthese.']) === 0 && $pmat(['aufgabe' => 'Erstell Übungen für meine Schularbeit.']) === 0
    && in_array(SATZ_MATERIAL, zuordnung_feste_saetze(['aufgabe' => 'Fass meine Mitschrift zusammen.']), true));
// Material-Satz nur bei Material, das die Person mitgibt (Entscheidung ablauf)
pruefe('Material: Einfügesatz, wenn die Person ihr Material mitgibt, auch in Vorwissen und Inhalten',
    $pmat(['aufgabe' => 'Prüf meinen Lebenslauf auf Vollständigkeit.']) === 1
    && $pmat(['aufgabe' => 'Erstell mir Lernkarten.', 'vorwissen' => ['Ich habe meine Notizen aus dem Unterricht']]) === 1
    && $pmat(['aufgabe' => 'Erstell mir eine Gliederung.', 'idee' => 'gliederung aus meinen notizen']) === 1
    && $pmat(['aufgabe' => 'Gib mir Feedback zum Aufbau meines Aufsatzes.']) === 1
    && $pmat(['aufgabe' => 'Prüf den Aufbau meines Aufsatzes.']) === 1 && $pmat(['aufgabe' => 'Lies meine Hausübung durch.']) === 1
    && $pmat(['aufgabe' => 'Verbessere meinen Lebenslauf.', 'vorwissen' => ['Ich habe schon einen Lebenslauf']]) === 1 // „hab schon“ heißt nicht „steht unten“
    && $pmat(['aufgabe' => 'Verbessere meinen Lebenslauf.', 'vorwissen' => ['Ich hab ihn unten eingefügt']]) === 0);
// Planung oder Neuerstellung ist kein Material (Satz 18, Fall 3): ein Planungsverb nach dem Besitzwort, ohne Quelle davor
pruefe('Material: „wie ich mein Referat aufbauen kann“ und andere Planung oder Neuerstellung bekommt keinen Einfügesatz',
    $pmat(['aufgabe' => 'Gib mir Ideen, wie ich mein Referat über Hip-Hop aufbauen kann.']) === 0
    && $pmat(['aufgabe' => 'Hilf mir, meine Präsentation zu gestalten.']) === 0
    && $pmat(['aufgabe' => 'Gib mir Tipps, wie ich mit meiner VWA anfangen soll.']) === 0
    && $pmat(['aufgabe' => 'Hilf mir, meinen Lebenslauf zu schreiben.']) === 0);
pruefe('Material: mit Quelle, Überarbeitung oder Rückmeldung bleibt der Einfügesatz trotz Planungsverb',
    $pmat(['aufgabe' => 'Hilf mir, aus meinen Notizen ein Referat zu schreiben.']) === 1
    && $pmat(['aufgabe' => 'Hilf mir, meinen Aufsatz neu zu schreiben.']) === 1
    && $pmat(['aufgabe' => 'Sag mir, wie ich meinen Aufsatz besser aufbauen kann.']) === 1
    && $pmat(['aufgabe' => 'Prüf den Aufbau meines Aufsatzes.']) === 1 && $pmat(['aufgabe' => 'Gib mir Feedback zum Aufbau meines Aufsatzes.']) === 1
    && $pmat(['aufgabe' => 'Fass meine Mitschrift zusammen.']) === 1
    && $pmat(['aufgabe' => 'Verbessere meinen Lebenslauf.', 'vorwissen' => ['Ich habe schon einen Lebenslauf']]) === 1);
pruefe('Material: kein Einfügesatz, wenn das Material nur Anlass ist, erst geplant wird oder nur im Lagesatz der KI steht',
    $pmat(['aufgabe' => 'Gib mir eine Gliederung und Ideen für den Aufbau meiner Präsentation über PV-Anlagen.']) === 0
    && $pmat(['aufgabe' => 'Erstell mir eine Mail an die Firma.', 'hintergrund_satz' => 'Es geht um eine Mail an eine Firma wegen meiner Diplomarbeit.']) === 0
    && $pmat(['aufgabe' => 'Erstell mir eine Mail an die Firma.', 'idee' => 'mail an firma wegen meiner diplomarbeit']) === 0
    && $pmat(['aufgabe' => 'Sammle Ideen zu meinem Referat.']) === 0 && $pmat(['aufgabe' => 'Schlag mir ein Thema für meine VWA vor.']) === 0
    && $pmat(['aufgabe' => 'Erklär mir Brüche.', 'idee' => 'x' . str_repeat('ä', 40) . ' für meine Notizen']) === 0 // Umlaut an der Fenstergrenze
    && !in_array(SATZ_MATERIAL, zuordnung_feste_saetze(['aufgabe' => 'Gib mir Ideen für den Aufbau meiner Präsentation.']), true));

// Code-Reste im Knopftext (Entscheidung ablauf): Die KI schrieb bei Fragen ohne satz den Satz in den Knopf
$cr_frage = fn(array $knoepfe, bool $satz = false) => ['frage' => 'Welche Inhalte kommen dran?', 'betont' => 'Inhalte', 'warum' => 'w', 'empfohlen' => true,
    'vorschlaege' => array_map(fn($k) => $satz ? ['knopf' => $k, 'satz' => $k . '.'] : ['knopf' => $k], $knoepfe)];
$cr_kette = function (array $roh, array $schema): ?array { // wie web/api.php: schneiden, ergänzen, prüfen, glätten, absichern
    $d = antwort_ergaenzen(code_reste_saeubern($roh), $schema);
    return antwort_pruefen($d, $schema) === null ? antwort_waehlen(antwort_glaetten($d), null, $schema, 'inflation vwl test') : null;
};
$cr_s = start_schema(); // AUFGABE aus Anfrage 1 und INHALTE aus Anfrage 2 (Entscheidung ablauf) in einem Schema, wie früher Anfrage 1
$cr_s['properties']['inhalte'] = rest_schema('inhalte')['properties']['inhalte']; $cr_s['required'][] = 'inhalte';
$cr_start = ['hinweis' => '', 'hintergrund_satz' => '', 'eigener_text' => '', 'angabe' => '', 'kind' => '',
    'aufgabe' => $cr_frage(['Erklär mir Inflation mit Beispielen', 'Erstell mir Lernkarten zu Inflation', 'Mach mir ein Quiz zu Inflation'], true)];
$cr1 = $cr_kette($cr_start + ['inhalte' => $cr_frage(["Ursachen von Inflation wie Ölpreisschock.','satz':'Ursachen von Inflation mit Beispielen.",
    'Folgen von Inflation", "satz": "Folgen von Inflation wie Kaufkraftverlust."}', '{"knopf": "Maßnahmen der EZB gegen Inflation']), 'aufgabe' => $cr_start['aufgabe']], $cr_s);
$cr_alle = function (?array $a): array {
    $t = [];
    foreach ($a ?? [] as $f) {
        foreach (is_array($f) ? ($f['vorschlaege'] ?? []) : [] as $v) {
            array_push($t, $v['knopf'], $v['satz']);
        }
    }
    return $t;
};
pruefe('Code-Reste: angehängter Satz, Schlüssel und Klammern werden aus Knopf und Satz geschnitten; kein Knopf zeigt danach Code',
    $cr1 !== null && array_column($cr1['inhalte']['vorschlaege'], 'knopf') === ['Ursachen von Inflation wie Ölpreisschock.', 'Folgen von Inflation', 'Maßnahmen der EZB gegen Inflation']
    && array_filter($cr_alle($cr1), fn($t) => code_rest($t) || preg_match('/["\'{}\[\]]|satz|knopf/u', $t)) === [],
    json_encode($cr1['inhalte'] ?? null, JSON_UNESCAPED_UNICODE));
$cr2 = $cr_kette(['hinweis' => '', 'hintergrund_satz' => '', 'eigener_text' => '', 'angabe' => '', 'kind' => '', 'aufgabe' => $cr_start['aufgabe'],
    'inhalte' => $cr_frage(['Ursachen von Inflation', 'Folgen {Kaufkraft} von Inflation', 'Zeile\\Spalte der Inflation'])], $cr_s);
$cr3 = $cr_kette(['hinweis' => '', 'hintergrund_satz' => '', 'eigener_text' => '', 'angabe' => '', 'kind' => '', 'inhalte' => $cr_start['aufgabe'],
    'aufgabe' => $cr_frage(['Erklär {mir} Inflation', 'Erstell "Lernkarten": zu Inflation', 'Mach {ein} Quiz'], true)], $cr_s);
pruefe('Code-Reste: was sich nicht schneiden lässt, fällt als Knopf weg, auch der letzte; ohne lesbaren AUFGABE-Knopf ist die Antwort unbrauchbar',
    $cr2 !== null && array_column($cr2['inhalte']['vorschlaege'], 'knopf') === ['Ursachen von Inflation'] && vorschlaege_fehlen($cr2, $cr_s) === []
    && $cr3 !== null && $cr3['aufgabe']['vorschlaege'] === [] && vorschlaege_fehlen($cr3, $cr_s) === ['aufgabe']
    && in_array('inhalte 2: Code-Rest im Knopftext', antwort_maengel(antwort_ergaenzen(['inhalte' => $cr_frage(['a', 'b {c}', 'd'])], $cr_s), $cr_s, ''), true),
    json_encode([$cr2['inhalte'] ?? null, $cr3['aufgabe'] ?? null], JSON_UNESCAPED_UNICODE));
$cr4 = $cr_kette($cr_start + ['inhalte' => $cr_frage(["Wie geht's mit der Inflation weiter", 'Frage: Was ist die Kerninflation?', 'Das Wort "Stagflation" erklärt'])], $cr_s);
pruefe('Code-Reste: lesbare Knöpfe mit Apostroph, „Frage:“ am Anfang oder einem Wort in Anführungszeichen bleiben unverändert',
    $cr4 !== null && array_column($cr4['inhalte']['vorschlaege'], 'knopf') === ["Wie geht's mit der Inflation weiter", 'Frage: Was ist die Kerninflation?', 'Das Wort "Stagflation" erklärt']
    && array_column($cr4['aufgabe']['vorschlaege'], 'knopf') === array_column($cr_start['aufgabe']['vorschlaege'], 'knopf'),
    json_encode($cr4['inhalte'] ?? null, JSON_UNESCAPED_UNICODE));

// Verlorene Lage, Testtermin nur beim Plan (Entscheidung ablauf). Die Abschweifung ist entfernt (Entscheidung ablauf): Sie traf fast nur gewählte
// Knöpfe („Liste mit Einleitung, Hauptteil und Schluss“), in der Zuordnung nie eine echte Abschweifung.
$hw = ['idee' => 'referat hiphop musik', 'aufgabe' => 'Gib mir Tipps, wie ich mein Referat über Hip-Hop aufbauen kann.', 'wozu' => 'Ich halte das Referat vor der Klasse.',
    'form' => 'Die Antwort ist eine Liste mit Einleitung, Hauptteil und Schluss.', 'klasse' => TEST_KLASSE, 'hintergrund_satz' => 'Es geht um ein Referat über Hip-Hop-Musik.',
    'inhalte' => ['Die Entstehung von Hip-Hop in der Bronx der 1970er-Jahre', 'Die vier Elemente von Hip-Hop'], 'vorwissen' => [], 'haengt' => [],
    'passt_wenn' => ['Jeder Abschnitt hat eine Überschrift.'], 'eigener_text' => '', 'beispiel' => ''];
$hz = ['aufgabe' => 'Gib mir Tipps, wie ich mein Referat über Hip-Hop-Musik aufbauen kann.', 'wozu' => 'Ich halte das Referat vor der Klasse.', 'lage' => '',
    'stoff' => ['Die Entstehung von Hip-Hop in der Bronx der 1970er-Jahre', 'Die vier Elemente von Hip-Hop'],
    'form' => 'Erstelle eine Liste mit Einleitung, Hauptteil und Schluss.',
    'passt_wenn' => ['Die Antwort hat Einleitung, Hauptteil und Schluss.', 'Jeder Abschnitt hat eine Überschrift.', 'Die Entstehung in der Bronx kommt vor.'], 'erst_fragen' => ''];
$hk = $hw['idee'] . ' ' . implode(' ', zuordnung_eingaben($hw));
$he = zuordnung_ablauf($hw, $hw['idee'], $hk, $fake([$hz]), microtime(true) + 30);
pruefe('Zahlen (Entscheidung ablauf): „1970er“ ist die 1970, in der Zahlerkennung wie in der Inhaltszahl; ein Wort mit Ziffern („mp3“) bleibt ein Wort',
    zuordnung_zahlen('Hip-Hop in der Bronx der 1970er-Jahre') === ['1970'] && zuordnung_zahlen_folge('die 1970er und 3a') === ['1970', '3']
    && zuordnung_zahlen_inhalt('in den 1970ern in new york', 'Hip-Hop in den 1970ern', 'x') === [] && zuordnung_zahlen('10 mp3 dateien') === ['10']
    && zahl_woerter('1970er, CO2') === ['1970', 'er', 'co2']
    && zuordnung_hart(zuordnung_maengel((array)zuordnung_glaetten($hz, $hw), $hw, $hk)) === [], json_encode(zuordnung_maengel((array)zuordnung_glaetten($hz, $hw), $hw, $hk), JSON_UNESCAPED_UNICODE));
pruefe('Abschweifung entfernt (Entscheidung ablauf): ein gewählter Knopf „Liste mit Einleitung, Hauptteil und Schluss“ bleibt ganz, die Zuordnung gilt ohne Befund',
    !function_exists('abschweifungen') && $he['fassung'] === 'zuordnung1' && $he['maengel'] === []
    && str_contains($he['prompt'], 'Erstelle eine Liste mit Einleitung, Hauptteil und Schluss.'), json_encode([$he['fassung'], $he['maengel']], JSON_UNESCAPED_UNICODE));
// verlorene Lage: Hänger und Vorwissen wie PASST WENN (Verlust), zweiter Versuch; der Server hängt nichts an (Entscheidung eckdaten-und-form)
$lw = ['idee' => 'brüche üben', 'aufgabe' => 'Erstell mir Übungsaufgaben zu Brüchen.', 'wozu' => 'Ich übe für die Schularbeit.', 'form' => 'Gib mir 10 Aufgaben.', 'klasse' => TEST_KLASSE,
    'inhalte' => ['Brüche kürzen'], 'vorwissen' => ['Ich kann schon Brüche kürzen.'], 'haengt' => ['Ich verwechsle beim Erweitern Zähler und Nenner.'], 'passt_wenn' => []];
$lz = ['aufgabe' => 'Erstell mir Übungsaufgaben zu Brüchen.', 'wozu' => 'Ich übe für die Schularbeit.', 'lage' => 'Ich kann schon Brüche kürzen.', 'stoff' => ['Brüche kürzen'],
    'form' => 'Gib mir 10 Aufgaben.', 'passt_wenn' => ['Es gibt 10 Aufgaben.', 'Jede Aufgabe behandelt Brüche.', 'Die Aufgaben üben das Kürzen.'], 'erst_fragen' => ''];
$fragen_l = 0;
$el = zuordnung_ablauf($lw, 'brüche üben', 'brüche üben', function () use ($lz, &$fragen_l) { $fragen_l++; return $lz; }, microtime(true) + 30);
$lz2 = ['lage' => 'Ich kann schon Brüche kürzen. Beim Erweitern verwechsle ich Zähler und Nenner.', 'passt_wenn' => ['Es gibt 10 Aufgaben.']] + $lz;
$fragen_l2 = 0;
$el2 = zuordnung_ablauf($lw, 'brüche üben', 'brüche üben', function () use ($lz, $lz2, &$fragen_l2) { return ++$fragen_l2 === 1 ? $lz : $lz2; }, microtime(true) + 30);
pruefe('Lage: ein gewählter Hänger, der im HINTERGRUND fehlt, ist Verlust; zweiter Versuch, der Server hängt nichts an (Entscheidung eckdaten-und-form); die Fassung mit weniger Verlust gewinnt',
    zuordnung_lage_verloren($lz, $lw) === ['HINTERGRUND: gewählter Punkt „Ich verwechsle beim Erweitern Zähler und Nenner“ fehlt']
    && zuordnung_verlust(zuordnung_lage_verloren($lz, $lw)) && zuordnung_lage_verloren(['lage' => 'Ich kann Brüche kürzen, verwechsle aber beim Erweitern oft Zähler und Nenner.'] + $lz, $lw) === []
    && $fragen_l === 2 && $el['maengel'] !== [] && !str_contains($el['prompt'], 'Ich verwechsle beim Erweitern Zähler und Nenner.') && !isset($el['schritte'][0]['angehaengt'])
    && $el2['fassung'] === 'zuordnung2' && str_contains($el2['prompt'], 'Beim Erweitern verwechsle ich'),
    json_encode([$el['maengel'], $el['prompt'], $el['schritte'][0]['angehaengt'] ?? null, $el2['fassung'], $el2['maengel']], JSON_UNESCAPED_UNICODE));
