<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 38

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';

// ---------- Antwortmessung r2: Grundsätze im Prompt-Text, der Server sichert sie ab (Entscheidung eckdaten-und-form) ----------
echo "\nAntwortmessung r2: Grundsätze und Server-Prüfung\n";
$r2sp = (string)file_get_contents($wurzel . '/prompts/system-prompt.txt');
$r2zu = (string)file_get_contents($wurzel . '/prompts/zuordnen.txt');
pruefe('r2 Grundsätze: System-Prompt nennt „du“ als KI, Österreich, Lücke ohne Eckdatum, Pronomen, Grenzwort, Lösungsteile',
    str_contains($r2sp, '„du“ ist darin immer diese KI') && str_contains($r2sp, 'gelten in Österreich')
    && str_contains($r2sp, 'Was die Idee schon nennt oder die Lücke erfragt') && str_contains($r2sp, 'nie nur mit „es“ oder „sie“')
    && str_contains($r2sp, 'ohne Grenzwort der Person steht bei ihr kein „genau“')
    && str_contains($r2sp, 'Was zur Lösung gehört (Ergebnis, Rechenweg, die richtigen Konten), steht bei der Lösung'));
pruefe('r2 Grundsätze: Zuordnung nimmt den beschriebenen Gegenstand, Lösungsteile bei der Lösung, bei reinen Übungen nur die Lösungen am Ende',
    str_contains($r2zu, 'wenn sie ihn beschreibt, statt ihn zu nennen') && str_contains($r2zu, 'ist die AUFGABE selbst Übungen, stehen nur die Lösungen getrennt am Ende')
    && str_contains($r2zu, 'Was zur Lösung gehört (Ergebnis, Rechenweg, die richtigen Konten), steht bei der Lösung'));
$r2pw = passt_schema()['properties']['passt_wenn'];
$r2lu = fakten_schemata()['luecke']['properties']['frage']['description'];
pruefe('r2 Antwortformat: PASST WENN zum gewählten Ergebnis, höchstens ein Punkt zur FORM, satz wörtlich im Prompt in Ich-Form; Lücke ohne Stoff-Beispiel; hintergrund_satz ohne Anlass',
    str_contains($r2pw['description'], 'woran man das gewählte Ergebnis erkennt, höchstens ein Punkt zur gewählten FORM')
    && str_contains($r2pw['properties']['vorschlaege']['items']['properties']['satz']['description'], 'wie er wörtlich im Prompt steht; die Person in der Ich-Form')
    && str_contains($r2lu, '„Welches Buch?“') && !str_contains($r2lu, 'Stoff')
    && str_contains(start_schema()['properties']['hintergrund_satz']['description'], 'kein Anlass')
    && !str_contains(start_schema()['properties']['hintergrund_satz']['description'], 'Anlass, Sprache'));
// Anfrage 4: ein PASST-WENN-Vorschlag ist fertiger Prompt-Text (passt_vorschlag_bruch())
$r2v = fn(string ...$k) => ['passt_wenn' => ['frage' => 'Woran?', 'betont' => 'Woran', 'warum' => 'w', 'empfohlen' => true, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)]];
$r2s = ['required' => ['passt_wenn']];
$r2k = fn(array $a) => array_column($a['passt_wenn']['vorschlaege'], 'knopf');
$r2a = antwort_absichern($r2v('Der erste Satz erwähnt deine Werkstücke', 'Das Schreiben nennt den Betrieb', 'Jeder Absatz nennt ein Beispiel'), $r2s, 'bewerbung tischlerei');
pruefe('r2 PASST WENN greift: ein Vorschlag, der die Person mit „du“ anspricht, ist ein Mangel und fällt weg (auch „Du“ am Satzanfang, „dir“, „dich“)',
    $r2k($r2a) === ['Das Schreiben nennt den Betrieb', 'Jeder Absatz nennt ein Beispiel'] && $r2a['passt_wenn']['empfohlen'] === false
    && preg_grep('/^passt_wenn 1: kein Prompt-Satz: spricht die Person/u', antwort_maengel($r2v('Du findest drei Beispiele'), $r2s, 'x')) !== []
    && passt_vorschlag_bruch('Die Liste zeigt dir alle Termine.', '') !== '' && passt_vorschlag_bruch('Die Antwort fragt dich am Ende ab.', '') !== ''
    && passt_vorschlag_bruch('Die Antwort zeigt, wie du es besser machen kannst.', '') !== '',
    json_encode($r2a, JSON_UNESCAPED_UNICODE));
pruefe('r2 PASST WENN greift nicht: „du“ im Zitat, als Teil eines Worts („Dutzend“, „Du-Form“) oder die Person in der Ich-Form',
    passt_vorschlag_bruch('Der Brief spricht den Freund mit „du“ an.', '') === '' && passt_vorschlag_bruch('Ein Dutzend Vokabeln ist erklärt.', '') === ''
    && passt_vorschlag_bruch('Der Brief ist in der Du-Form geschrieben.', '') === '' && passt_vorschlag_bruch('Der erste Satz nennt mein Praktikum.', '') === ''
    && passt_vorschlag_bruch('Die Deinstallation ist Schritt für Schritt erklärt.', '') === '');
$r2g = antwort_absichern($r2v('Der Text ist genau 1 Seite lang', 'Der Text nennt den Betrieb', 'Jeder Absatz nennt ein Beispiel'), $r2s, 'bewerbung tischlerei 1 seite');
pruefe('r2 PASST WENN greift: „genau 1 Seite“ ohne Grenzwort der Person fällt weg, ebenso „höchstens“, „mindestens“, „nicht länger als“, „bis zu“ ohne Vorlage',
    $r2k($r2g) === ['Der Text nennt den Betrieb', 'Jeder Absatz nennt ein Beispiel']
    && preg_grep('/^passt_wenn 1: kein Prompt-Satz: Grenzwort „genau“/u', antwort_maengel($r2v('Der Text ist genau 1 Seite lang'), $r2s, '1 seite')) !== []
    && passt_vorschlag_bruch('Jeder Stichpunkt hat höchstens 10 Wörter.', 'ca 10 wörter') !== '' && passt_vorschlag_bruch('Es sind mindestens 3 Argumente.', '3 argumente') !== ''
    && passt_vorschlag_bruch('Der Text ist nicht länger als 250 Wörter.', 'ca 250 wörter') !== '' && passt_vorschlag_bruch('Jede Folie hat bis zu 5 Stichpunkte.', '5 stichpunkte') !== '',
    json_encode($r2g, JSON_UNESCAPED_UNICODE));
pruefe('r2 PASST WENN greift nicht: mit Grenzwort der Person bleibt der Punkt (dieselbe Art: „max“ deckt „höchstens“, auch groß geschrieben), „etwa“ aus „ca“ bleibt; „ungenau“, „Genauigkeit“, „bis zum“ sind keine Grenzwörter',
    $r2k(antwort_absichern($r2v('Der Text ist genau 1 Seite lang', 'Der Text nennt den Betrieb', 'Jeder Absatz nennt ein Beispiel'), $r2s, 'bewerbung GENAU 1 seite'))
        === ['Der Text ist genau 1 Seite lang', 'Der Text nennt den Betrieb', 'Jeder Absatz nennt ein Beispiel']
    && passt_vorschlag_bruch('Der Text hat höchstens 250 Wörter.', 'blogeintrag max 250 wörter') === ''
    && passt_vorschlag_bruch('Es sind mindestens 3 Argumente.', 'Gewählt: FORM: Mindestens 3 Argumente mit Beispiel') === ''
    && passt_vorschlag_bruch('Der Text ist etwa 250 Wörter lang.', 'ca 250 wörter') === ''
    && passt_vorschlag_bruch('Keine Angabe ist ungenau.', '') === '' && passt_vorschlag_bruch('Die Genauigkeit jeder Messung ist angegeben.', '') === ''
    && passt_vorschlag_bruch('Bis zum Test ist jeder Tag geplant.', '') === '');
// Vorlage: die Eckdaten-Zeile von Anfrage 3 fehlt im Kontext (Zahlen-Vergleich), steht aber in der Vorlage, nur Nachrichten der Person
$r2ek = "IDEE: blogeintrag austausch\nGewählt:\n" . ANFRAGE3_ECKDATEN . " max 2 seiten\nGewählt:\nFORM: Mit Einleitung";
$r2kt = (string)preg_replace('/^' . ANFRAGE3_ECKDATEN . '.*$/mu', '', $r2ek);
pruefe('r2 PASST WENN: die Vorlage ist alles von der Person mit Eckdaten-Zeile (mit ihr kein „kein Prompt-Satz“; seit Entscheidung fragen aber Mangel, weil der Punkt nur die Zahl der Eckdaten wiederholt); ohne Vorlage gilt der Kontext; Seite und Lauf reichen dieselbe Vorlage durch',
    !preg_grep('/kein Prompt-Satz/u', antwort_maengel($r2v('Der Blogeintrag hat höchstens 2 Seiten'), $r2s, $r2kt, $r2ek))
    && preg_grep('/^passt_wenn 1: wiederholt nur eine Zahl aus FORM oder den Eckdaten \(2\)/u', antwort_maengel($r2v('Der Blogeintrag hat höchstens 2 Seiten'), $r2s, $r2kt, $r2ek)) !== []
    && preg_grep('/kein Prompt-Satz/u', antwort_maengel($r2v('Der Blogeintrag hat höchstens 2 Seiten'), $r2s, $r2kt)) !== []
    && str_contains($server_quelle, "antwort_waehlen(\$daten, \$zweite, \$schema, \$bezug['kontext'], \$bezug['vorlage'])")
    && str_contains($server_quelle, "antwort_nachfrage(\$ki['nachrichten'], \$daten, \$bezug['kontext'], \$bezug['vorlage'], \$auftrag['schema'])")
    && str_contains(messlauf_quelle(), 'antwort_waehlen($d, $zweite, $schema, $kontext, $vorlage)')
    && str_contains(messlauf_quelle(), 'antwort_nachfrage($kv, $d, $kontext, $vorlage, $schema)'));
$r2n = antwort_nachfrage([['role' => 'user', 'content' => 'x']], $r2v('Der erste Satz erwähnt deine Werkstücke', 'Das Schreiben nennt den Betrieb', 'Der Text ist genau 1 Seite lang'), 'bewerbung 1 seite');
pruefe('r2 PASST WENN: die Nachfrage nennt der KI genau die gebrochenen Vorschläge mit Grund; brechen alle, bleiben alle stehen wie bei jeder PASST-WENN-Prüfung (vorschlaege_streichen())',
    count($r2n) === 3 && str_contains($r2n[2]['content'], '„Der erste Satz erwähnt deine Werkstücke“ – kein Prompt-Satz: spricht die Person mit „deine“ an')
    && str_contains($r2n[2]['content'], '„Der Text ist genau 1 Seite lang“ – kein Prompt-Satz: Grenzwort „genau“')
    && !str_contains($r2n[2]['content'], '„Das Schreiben nennt den Betrieb“')
    && count(antwort_absichern($r2v('Du siehst drei Beispiele', 'Dein Name steht oben', 'Es sind genau 2 Seiten'), $r2s, 'x')['passt_wenn']['vorschlaege']) === 3
    && maengel_neu_fragen(antwort_maengel($r2v('Du siehst drei Beispiele'), $r2s, 'x')));
// Schluss: die Antwort auf die Lücke darf nicht ganz verloren gehen (zuordnung_stichwort_verloren())
$r2lw = fn(string $sw) => $gw(['stichwort_frage' => 'Welches Buch?', 'stichwort' => $sw]);
// Zuordnung wie im Fall w2-03 (Plakat zur Buchvorstellung), ohne das Buch
$r2lz = ['aufgabe' => 'Erstell mir Ideen für ein Plakat zu meinem Buch.', 'stoff' => ['Name der Hauptfigur und ihre Rolle im Buch', 'Schauplatz der Geschichte (Ort, Zeit)']];
$r2lm = fn(string $sw, array $z = []) => preg_grep('/Antwort auf die Lücke/u', $gm($gz($z + $r2lz), $r2lw($sw)));
$r2beschr = 'krimi um eine taucherin die gold aus nem wrack klaut';
$r2lv = array_values($r2lm($r2beschr));
pruefe('r2 Lücke greift: beschreibt die Person das Buch und steht keines ihrer Wörter im Prompt, ist das ein Verlust (Nachfrage, nicht hart); auch bei einem Namen in Großbuchstaben',
    $r2lv === ['AUFGABE: Antwort auf die Lücke (Welches Buch?) „' . $r2beschr . '“ fehlt (steht nirgends im Prompt)']
    && zuordnung_verlust($r2lv) && zuordnung_hart($r2lv) === [] && zuordnung_nachfragen($r2lv) === $r2lv
    && $r2lm('TSCHICK') !== [],
    json_encode($gm($gz(), $r2lw($r2beschr)), JSON_UNESCAPED_UNICODE));
pruefe('r2 Lücke greift nicht: ein Wort der Antwort steht im Prompt (auch anders geschrieben oder gebeugt), offen gelassen, „Weiß ich noch nicht“, „weiß nicht“, leer oder ohne Inhaltswort',
    $r2lm($r2beschr, ['aufgabe' => 'Erstell mir einen Lernzettel über den Krimi um eine Taucherin und ein Wrack.']) === []
    && $r2lm('Hauptfiguren') === [] && $r2lm('SCHAUPLÄTZE') === [] && $r2lm(SATZ_WEISS_NICHT) === [] && $r2lm('weiß nicht') === [] && $r2lm('') === []
    && $r2lm('Bio') === [] && $r2lm('keine ahnung') === []);
