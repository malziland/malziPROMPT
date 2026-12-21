<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 44

declare(strict_types=1);

// ---------- Messung: Die Person kennt alles, wogegen bewertet wird (tests/person_wissen.php, aus der Messkette Entscheidung wirkung-messen) ----------
// Je Fall stehen Ergebnis und jeder Muss-Punkt im Steckbrief der Person; was der Steckbrief schon sagt, wird nicht angehängt;
// MATERIAL bleibt der letzte Absatz. Ohne das wählt die gespielte Person ohne Kenntnis des Maßstabs („Fragen“ statt Gliederung).
$pw_probe = ['steckbrief' => 'Du willst 3 Folien mit Sprechtext.', 'ergebnis' => 'Folien mit Sprechtext', 'muss' => [['punkt' => '3 Folien'], ['punkt' => 'Quellen am Ende']]];
pruefe('Personenwissen: nur Fehlendes wird angehängt, Bekanntes nicht', person_steckbrief($pw_probe) === 'Du willst 3 Folien mit Sprechtext. ' . PERSON_WISSEN_MUSS . 'Quellen am Ende.');
pruefe('Personenwissen: andere Zahl gilt als fehlend', !person_weiss('Du hast 13 Minuten.', '3 Minuten') && person_weiss('Du hast 3 Minuten.', '3 Minuten'));
pruefe('Personenwissen: Fall ohne Ergebnis und Muss bleibt gleich', person_steckbrief(['steckbrief' => "A.\n\nMATERIAL:\nB"]) === "A.\n\nMATERIAL:\nB");
pruefe('tests/lauf.php gibt der Person ihr Wissen mit Personenwissen, ohne das Wort „Steckbrief“ (person_rolle(), A10)', str_contains(messlauf_quelle(), "'Das weißt du über dich und deine Aufgabe: ' . person_rolle(\$fall)"));
// A10: Das Wort „Steckbrief“ erreicht die simulierte Person nie, sonst schreibt sie es und verrät der Ziel-KI und den Bewertern die Simulation
$a10_rest = [];
foreach (['', '2', '3', '21'] as $a10_s) {
    foreach (require TESTS . "/faelle/testfaelle$a10_s.php" as $a10_n => $a10_f) {
        if (preg_match('/steckbrief/iu', person_rolle($a10_f) . person_neutral((string)($a10_f['sonderauftrag'] ?? '')))) $a10_rest[] = "$a10_s/$a10_n";
    }
}
preg_match('/function jugend_system\(array \$fall\): string\n\{(.*?)\n\}/su', messlauf_quelle(), $a10_js);
pruefe('A10: Person-Text und Anweisung in tests/lauf.php ohne „Steckbrief“ (Sätze 1, 2, 3, 21; 20 und 40 in Abschnitt 49)', $a10_rest === [] && isset($a10_js[1])
    && !preg_match('/steckbrief/iu', (string)preg_replace('#//[^\n]*#u', '', $a10_js[1])), implode(' ', $a10_rest));
pruefe('A10: person_neutral() streicht die Herkunftsangabe, person_rolle() lässt Fälle ohne das Wort gleich',
    person_neutral('Fakten des Betriebs aus dem Steckbrief, nichts dazu erfunden') === 'Fakten des Betriebs, nichts dazu erfunden'
    && person_rolle($pw_probe) === person_steckbrief($pw_probe));

echo "\nGesamtprüfung (Entscheidung wirkung-messen)\n";
// C1: ein Hauptwort ist kein Wunsch zu ERST FRAGEN, eine Aufforderung schon
pruefe('Gesamtprüfung C1: „Angebot und Nachfrage“ und „Rückfragetechnik“ sind kein ERST-FRAGEN-Wunsch, „frag mich nichts, leg gleich los“ und „keine Rückfragen“ schon',
    !erst_fragen_belegt('Erklär mir Angebot und Nachfrage') && !erst_fragen_belegt('Hilf mir bei meiner Rückfragetechnik') && !erst_fragen_belegt('Leg eine Tabelle an')
    && !erst_fragen_belegt('frag mich nicht die Vokabeln ab') && erst_fragen_belegt('frag mich nichts, leg gleich los') && erst_fragen_belegt('Bitte keine Rückfragen')
    && erst_fragen_belegt('frag mich vorher nach meinem Niveau'));
// C13: auch die zusammengesetzte Fassung setzt den Wunsch nach ERST FRAGEN
$gp13 = prompt_teile(['klasse' => TEST_KLASSE, 'aufgabe' => 'Schreib mir einen Lernplan.', 'wozu' => 'Für den Test.', 'form' => 'Als Tabelle.', 'ergaenzung' => 'frag mich nichts, leg gleich los']);
pruefe('Gesamtprüfung C13: ein getippter Wunsch steht in der zusammengesetzten Fassung wortgleich in ERST FRAGEN, nicht in den Angaben',
    $gp13['ERST FRAGEN'] === 'Frag mich nichts, leg gleich los.' && !str_contains($gp13['HINTERGRUND'], 'leg gleich los'), json_encode($gp13, JSON_UNESCAPED_UNICODE));
// C3: der Material-Satz fällt nur durch eine Aussage über das Material weg
$gp3 = fn(string $lage) => prompt_teile(['klasse' => TEST_KLASSE, 'aufgabe' => 'Korrigier meinen Aufsatz.', 'wozu' => 'x', 'form' => 'x', 'hintergrund_satz' => $lage])['HINTERGRUND'];
pruefe('Gesamtprüfung C3: „Ich kopiere oft Sätze“ oder „Meine Note ist unten“ unterdrücken den Material-Satz nicht, „Ich hab ihn unten eingefügt“ schon',
    str_contains($gp3('Ich kopiere oft Sätze aus dem Internet.'), SATZ_MATERIAL) && str_contains($gp3('Meine Note ist unten bei einem Vierer.'), SATZ_MATERIAL)
    && !str_contains($gp3('Ich hab ihn unten eingefügt.'), SATZ_MATERIAL));
// A1, A16: Angabe vor Material, Rangfolge im festen Satz
$gp1 = prompt_teile(['klasse' => TEST_KLASSE, 'aufgabe' => 'Korrigier meine Hausübung.', 'wozu' => 'x', 'form' => 'x', 'beispiel' => BEISPIEL_ANGABE, 'angabe' => 'die Angabe der Hausübung'])['HINTERGRUND'];
pruefe('Gesamtprüfung A1, A16: die Angabe steht vor dem Material-Satz, ihr Satz nennt die Rangfolge (AUFGABE und FORM gehen vor)',
    str_contains($gp1, 'Die Angabe der Hausübung' . SATZ_ANGABE_UNTEN . ' ' . SATZ_ANGABE_PUNKTE . ' ' . SATZ_MATERIAL) && str_contains(SATZ_ANGABE_PUNKTE, 'außer AUFGABE oder FORM'), $gp1);
// C12: feste Sätze nur als ganze Sätze streichen
$gp12w = ['klasse' => TEST_KLASSE, 'aufgabe' => 'Erstell mir Folien.', 'eckdaten' => [['art' => 'wer_praesentiert', 'knopf' => 'allein']]];
$gp12 = zuordnung_glaetten(['aufgabe' => 'Erstell mir Folien.', 'wozu' => 'x', 'lage' => 'Ich halte die Präsentation allein vor der ganzen Klasse. Ich halte die Präsentation allein.', 'form' => 'x', 'stoff' => [], 'passt_wenn' => []], $gp12w);
pruefe('Gesamtprüfung C12: ein fester Satz mitten in einem Satz der KI bleibt, als ganzer Satz fällt er weg',
    $gp12['lage'] === 'Ich halte die Präsentation allein vor der ganzen Klasse.', $gp12['lage']);
// C6, C7: feste Sätze und Fachwissen belegen nichts der Person
$gp6w = ['klasse' => TEST_KLASSE, 'aufgabe' => 'Erklär mir Kurvendiskussion.', 'wozu' => 'x', 'form' => 'x', 'haengt' => ['ich bin unsicher bei den wendepunkten']];
$gp6z = ['aufgabe' => 'Erklär mir die Kurvendiskussion.', 'wozu' => 'x', 'lage' => '', 'form' => 'x', 'stoff' => [], 'passt_wenn' => [], 'offen' => ['Ich weiß nicht, ob Extremwerte drankommen.'], 'fehlt' => [], 'fachwissen' => 'Wendepunkte werden oft mit Extremwerten verwechselt, wer unsicher ist, übt die zweite Ableitung.'];
pruefe('Gesamtprüfung C6, C7: SATZ_OFFEN und das Fachwissen belegen getipptes „unsicher bei den wendepunkten“ nicht, es ist hart verloren',
    array_filter(getippt_fehlende($gp6w, '', zuordnung_beleg($gp6w, $gp6z)), fn($f) => $f['hart']) !== []);
// C10: kurze Eingaben mit Inhaltswort haben eine Aussage
pruefe('Gesamtprüfung C10: „als quiz“, „mit bild“, „als pdf“ haben eine Aussage, „oida passt“ keine',
    !eingabe_ohne_aussage('als quiz') && !eingabe_ohne_aussage('mit bild') && !eingabe_ohne_aussage('als pdf') && eingabe_ohne_aussage('oida passt'));
// C2: sicher umstellen oder lassen
pruefe('Gesamtprüfung C2: kein ungrammatisches Umstellen mehr, unsichere Fälle bleiben und sind Befund',
    passt_hauptsatz('die Erklärung kurz ist, weil ich wenig Zeit habe') === 'die Erklärung kurz ist, weil ich wenig Zeit habe' && passt_hauptsatz('die Antwort mit einem Beispiel anfängt') === 'die Antwort mit einem Beispiel anfängt'
    && passt_hauptsatz('es gibt drei Beispiele') === 'es gibt drei Beispiele' && zuordnung_passt_nebensatz(['passt_wenn' => ['die Antwort mit einem Beispiel anfängt', 'es gibt drei Beispiele']]) !== []
    && count(zuordnung_passt_nebensatz(['passt_wenn' => ['die Antwort mit einem Beispiel anfängt', 'es gibt drei Beispiele']])) === 1);
// C5, A5: Eckdatum nur da, wenn dieselbe Sache; umgerechnet mit Beleg
$gp5 = ['art' => 'bis_test', 'zahl' => '3', 'einheit' => 'tag', 'bezug' => 'lage'];
$gp5w = ['eckdaten_fragen' => [['art' => 'zeit_pro_tag', 'frage' => 'Wie viel Zeit hast du pro Tag zum Lernen?', 'bezug' => 'lage']]];
pruefe('Gesamtprüfung C5, A5: „3 Tage pro Woche“, „3 Tagebucheinträge“, „seit 3 Tagen“ decken „Test in 3 Tagen“ nicht; „1 Stunde pro Tag“ im Satz übers Lernen deckt 60 Minuten pro Tag',
    !eckdaten_wert_da($gp5, 'Ich kann nur an 3 Tagen pro Woche lernen.') && !eckdaten_wert_da($gp5, 'Schreib 3 Tagebucheinträge.') && !eckdaten_wert_da($gp5, 'Ich lerne seit 3 Tagen.')
    && eckdaten_wert_da($gp5, 'Der Test ist in 3 Tagen.')
    && eckdaten_wert_da(['art' => 'zeit_pro_tag', 'zahl' => '60', 'einheit' => 'minute', 'bezug' => 'lage'], 'Ich habe 4 Stunden pro Woche zum Lernen, jeweils 1 Stunde pro Tag.', $gp5w)
    && !eckdaten_wert_da(['art' => 'bis_test', 'zahl' => '1', 'einheit' => 'woche', 'bezug' => 'lage'], '7 Tage: Tag 1 bis 5 je ein Inhalt, Tag 7 Probetest.'));
// D4: selbst getippte andere Zahl mit Zusätzen ersetzt den angetippten Wert, angetippt nicht
$gpd4 = ['aufgabe' => 'Erstell mir Übungsaufgaben zu Brüchen.', 'eckdaten' => [['art' => 'anzahl', 'zahl' => '10', 'einheit' => 'Aufgaben', 'bezug' => 'antwort']],
    'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Aufgaben soll die KI dir geben?', 'bezug' => 'antwort']]];
pruefe('Gesamtprüfung D4: „mach bitte 15 aufgaben mit lösungen“ ersetzt angetippte 10 Aufgaben, der angetippte Vorschlag „Erstell 15 Aufgaben.“ nicht, „ich übe 20 minuten am abend“ keine Redezeit',
    eckdaten_werte(['form' => 'mach bitte 15 aufgaben mit lösungen'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'Erstell 15 Aufgaben.'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_werte(['ergaenzung' => 'ich übe 20 minuten am abend', 'eckdaten' => [['art' => 'redezeit', 'zahl' => '10', 'einheit' => 'minute', 'bezug' => 'antwort']]])[0]['zahl'] === '10');
// A4: offen gegen beantwortete Eckdaten-Frage
pruefe('Gesamtprüfung A4: „Ich weiß nicht, wie lange mein Pflichtpraktikum dauert“ neben angetippten 12 Wochen widerspricht den Eckdaten',
    zuordnung_offen_beantwortet(['offen' => ['Ich weiß nicht, wie lange mein Pflichtpraktikum dauert.'], 'lage' => '', 'form' => ''],
        ['eckdaten' => [['art' => 'zeitraum', 'zahl' => '12', 'einheit' => 'woche', 'bezug' => 'lage']], 'eckdaten_fragen' => [['art' => 'zeitraum', 'frage' => 'Wie lange dauert dein Pflichtpraktikum?', 'bezug' => 'lage']]]) !== []);
// A6: „nennt, dass ich …“ ist kein Zweck
pruefe('Gesamtprüfung A6: ein dass-Satz nach einem Zeitwort in Er-Form ist kein Zweck, „damit ich“ schon',
    konzept_funde('Der erste Satz der Mail nennt, dass ich die Hausübung später abgebe.', 'passt_wenn') === [] && konzept_funde('Erklär es so, damit ich es verstehe.', 'form') !== []);
// A8: Markdown
pruefe('Gesamtprüfung A8: „Bereich_Verweis“, „P = U*I“ und „#NV“ sind kein Markdown, „_betont_“, „**fett**“ und „# Titel“ schon',
    !muster_match(MARKDOWN_ZEICHEN, 'Bereich_Verweis') && !muster_match(MARKDOWN_ZEICHEN, 'P = U*I') && !muster_match(MARKDOWN_ZEICHEN, 'Fehlermeldung #NV')
    && muster_match(MARKDOWN_ZEICHEN, '_betont_') && muster_match(MARKDOWN_ZEICHEN, '**fett**') && muster_match(MARKDOWN_ZEICHEN, '# Titel'));
// A11: Unsicheres im Stoff
pruefe('Gesamtprüfung A11: ein Stoff-Eintrag aus „xverweis?“ ist unsicher, einer, der in offen steht, reparierbar',
    zuordnung_stoff_offen(['stoff' => ['XVERWEIS'], 'offen' => []], ['ergaenzung' => 'sverweis mit wenn, xverweis?'], '') === ['HINTERGRUND: stoff „XVERWEIS“ ist unsicher, gehört nach offen (getippt als unsicher: „xverweis?“)']
    && muster_match('/' . ZUORDNUNG_REPARABEL . '/u', zuordnung_stoff_offen(['stoff' => ['Buchaufgaben'], 'offen' => ['Ich weiß nicht, welche Buchaufgaben drankommen.']], [], '')[0] ?? '') === 1);
// C14: Sprache mit Korrektur
pruefe('Gesamtprüfung C14: „nein doch lieber auf deutsch“ überholt das frühere „auf englisch“',
    sprachen_ergebnis(['idee' => 'zusammenfassung von meinem referat auf englisch', 'aufgabe' => 'Erstell mir eine Zusammenfassung.', 'form' => 'nein doch lieber auf deutsch, eine halbe seite']) === []
    && sprachen_ergebnis(['idee' => 'zusammenfassung auf englisch', 'aufgabe' => 'Erstell mir eine Zusammenfassung.']) === ['englisch']);
// A7: Verneinungen in offen und nachgestelltes „nicht“
pruefe('Gesamtprüfung A7: „versteh ich nicht kannst du …“ verneint das Zeitwort; dieselbe Zahl vor einer Maßeinheit verteilt nicht',
    array_column(array_filter(grenz_treffer('chemie neutralisation versteh ich nicht kannst du das einfach erklären'), fn($g) => $g['art'] === 'nicht/kein/ohne'), 'sache') === ['verst']
    && zuordnung_verteilt(['10 kwp, einfamilienhaus, kollege macht wirtschaftlichkeit, termin in 10 tagen']) === []);
// Entscheidung entscheidung-und-material, ältere Grenzen
pruefe('Gesamtprüfung Entscheidung entscheidung-und-material: Empfänger, Tätigkeit an einer Lage, „Feedback geben“ sind kein Material; Rückverweis und korrigierte Schularbeit schon',
    !material_bearbeitet('Erklär meinem Bruder die Bruchrechnung') && !material_bearbeitet('Erklär meiner Schwester, wie man Brüche kürzt') && material_bearbeitet('Erklär meinem Bruder meinen Lohnzettel')
    && !material_bearbeitet('Ich will meine Noten verbessern und meine Lehrerin überzeugen') && material_bearbeitet('Ich will meine Noten verbessern und meinen Aufsatz kürzen')
    && !material_bearbeitet('Mein Lehrer gibt mir nie Feedback') && material_bearbeitet('Mein Code funktioniert nicht, prüf ihn')
    && material_bearbeitet('Erklär mir die Fehler in meiner korrigierten Schularbeit') && !material_bearbeitet('Ich lerne für meine Schularbeit'));

// Prüfrunde zur Gesamtprüfung: Randfälle des unabhängigen Prüfers
pruefe('Prüfrunde Gesamtprüfung: Zahl zu einer anderen Sache ersetzt kein Eckdatum, „stell keine fragen“ ist ein Wunsch, „hmm“ hat keine Aussage, „pH-Wert …“ ist kein Nebensatz, „U = R * I“ kein Markdown, ein Wunsch mit „ich will“ kein Ziel, angetippter Stoff bleibt neben offen',
    eckdaten_werte(['ergaenzung' => 'bei der schularbeit kommen meistens 5 aufgaben'] + $gpd4)[0]['zahl'] === '10' && eckdaten_werte(['inhalte' => ['ich hab 12 aufgaben im buch nicht verstanden']] + $gpd4)[0]['zahl'] === '10'
    && erst_fragen_belegt('stell keine fragen') && erst_fragen_belegt('nicht nachfragen bitte') && eingabe_ohne_aussage('hmm') && eingabe_ohne_aussage('jaja')
    && !passt_nebensatz('pH-Wert wird richtig berechnet') && !muster_match(MARKDOWN_ZEICHEN, 'U = R * I') && muster_match(MARKDOWN_ZEICHEN, '*betont*')
    && !passt_ziel('ich will 3 beispiele mit lösung') && passt_ziel('ich bekomm dann eine bessere Note')
    && zuordnung_stoff_offen(['stoff' => ['Mitose'], 'offen' => ['Ich weiß nicht, ob Mitose und Meiose beide drankommen.']], ['inhalte' => ['zellteilung, mitose, meiose']], '') === []
    && zuordnung_offen_beantwortet(['offen' => ['Ich weiß nicht, ob meine Präsentation zu lange dauert.'], 'lage' => '', 'form' => ''],
        ['eckdaten' => [['art' => 'redezeit', 'zahl' => '10', 'einheit' => 'minute', 'bezug' => 'antwort']], 'eckdaten_fragen' => [['art' => 'redezeit', 'frage' => 'Wie lange dauert deine Präsentation?', 'bezug' => 'antwort']]]) === []);

pruefe('Prüfrunde 2 Gesamtprüfung: Aufteilung ersetzt kein Eckdatum, Korrektur für andere Sache hebt die Sprache nicht auf, „ich … anfangen“ ist kein ERST-FRAGEN-Wunsch, „nicht wie ein lexikon“ ist ein Vergleich, zwei Formeln sind kein Markdown, „ich weiß dann …“ ist kein Ziel, „2 unbekannten“ ist sicher',
    eckdaten_werte(['form' => '5 aufgaben zu brüchen und 5 zu dezimalzahlen'] + $gpd4)[0]['zahl'] === '10'
    && sprachen_ergebnis(['idee' => 'bewerbung auf englisch', 'aufgabe' => 'Schreib mir eine Bewerbung.', 'ergaenzung' => 'nein, aber die tipps dazu bitte auf deutsch']) === ['englisch']
    && !erst_fragen_belegt('einen plan mit dem ich sofort anfangen kann') && !erst_fragen_belegt('frag mich zuerst die vokabeln ab') && !erst_fragen_belegt('mach ein quiz, die fragen nicht zu leicht')
    && array_column(grenz_treffer('schreib es nicht wie ein lexikon'), 'sache') === ['lexik'] && !muster_match(MARKDOWN_ZEICHEN, "U = R*I\nP = U*I")
    && !passt_ziel('ich weiß dann, womit ich anfange') && passt_ziel('ich bekomm eine bessere note') && eingabe_ohne_aussage('nichts mehr')
    && zuordnung_stoff_offen(['stoff' => ['Gleichungen mit 2 Unbekannten'], 'offen' => []], ['ergaenzung' => 'gleichungen mit 2 unbekannten'], '') === []);

// Prüfrunde 3 zur Gesamtprüfung (frischer Prüfer, eigene Randfälle gegen 13ddb15)
$r3_w = fn(array $x) => $x + ['idee' => 'präsentation über london auf englisch', 'aufgabe' => 'Erstell mir eine Präsentation über London.'];
$r3_mat = ['idee' => 'kannst du meinen aufsatz verbessern', 'aufgabe' => 'Verbessere meinen Aufsatz.', 'klasse' => klassenwahl_wert('AHS', 5)];
$r3_hg = fn(string $lage) => prompt_absaetze($r3_mat, ['aufgabe' => 'Verbessere meinen Aufsatz.', 'lage' => $lage, 'form' => 'Markiere Fehler.'])['HINTERGRUND'];
pruefe('Prüfrunde 3: ein „ich“ hinter der Aufforderung hebt den Wunsch zu ERST FRAGEN nicht auf, davor schon; „stell mir vorher … fragen“ ist ein Wunsch; getrennt wird je Satzteil (R3-1, R3-4)',
    erst_fragen_belegt('keine rückfragen ich brauch es heute') && erst_fragen_belegt('leg gleich los ich hab wenig zeit') && erst_fragen_belegt('frag mich vorher ob ich lösungen will')
    && erst_fragen_belegt('frag mich vorher ab wann ich zeit habe')
    && !erst_fragen_belegt('ich trau mich nicht fragen') && !erst_fragen_belegt('wir fangen gleich an zu lernen') && !erst_fragen_belegt('frag mich zuerst die vokabeln ab')
    && erst_fragen_trennen('ohne lösungen am ende, frag mich nicht') === ['ohne lösungen am ende.', 'Frag mich nicht.']
    && erst_fragen_trennen('Mach 10 Übungen. Frag mich nicht.') === ['Mach 10 Übungen.', 'Frag mich nicht.']);
pruefe('Prüfrunde 3: Ordnungszahl, Zahl einer eigenen Sache und Verweisnummer sind keine Aufteilung; eine Korrektur („doch“) ist kein fremdes Wort (R3-2, R3-3)',
    eckdaten_werte(['form' => 'mach 15 aufgaben mit 2 musterbeispielen'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'lieber 15 aufgaben für die 2. schularbeit'] + $gpd4)[0]['zahl'] === '15'
    && eckdaten_werte(['form' => 'bitte 15 aufgaben aus kapitel 4'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => '15 aufgaben in 3 schwierigkeitsstufen'] + $gpd4)[0]['zahl'] === '15'
    && eckdaten_werte(['form' => 'doch 15 aufgaben'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'doch lieber 15 stück'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => '5 aufgaben zu brüchen und 5 zu dezimalzahlen'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_werte(['inhalte' => ['ich hab 12 aufgaben im buch nicht verstanden']] + $gpd4)[0]['zahl'] === '10' && eckdaten_mengen('3 zum aufwärmen dann 10 schwere') === 2
    // die offene Korrektur einer Maßeinheit aus Prüfrunde 2: „ist jetzt in 3 wochen“ ersetzt die angetippten 2 Wochen
    && eckdaten_werte(['aufgabe' => 'Mach mir einen Lernplan.', 'ergaenzung' => 'test wurde verschoben, ist jetzt in 3 wochen', 'eckdaten' => [['art' => 'bis_test', 'zahl' => '2', 'einheit' => 'woche', 'bezug' => 'lage']],
        'eckdaten_fragen' => [['art' => 'bis_test', 'frage' => 'Wann ist der Test?', 'bezug' => 'lage']]])[0]['zahl'] === '3');
$r3_pw = ['passt_wenn' => ['ich kann jede aufgabe mit der lösung vergleichen'], 'form' => 'Mit Lösungen am Ende.'];
pruefe('Prüfrunde 3/5: ein getipptes Ziel nimmt der Server als Prüfpunkt oder im WOZU an; eine Menge mit Einheit der FORM ist kein Ziel (R3-5, R5-6); „ich hänge meinen Aufsatz an“ sagt, wo die Arbeit steht (R3-7)',
    zuordnung_passt_knapp(['passt_wenn' => ['Zu jeder Aufgabe steht eine Lösung zum Vergleichen da.'], 'stoff' => ['a', 'b', 'c'], 'lage' => ''], $r3_pw) === []
    && zuordnung_passt_verloren(['passt_wenn' => [], 'form' => '', 'wozu' => 'Ich kann jede Aufgabe mit der Lösung vergleichen.'], $r3_pw) === []
    && !passt_ziel('ich kann es in 5 minuten durchrechnen', ['form' => 'Höchstens 5 Minuten zum Durchrechnen.']) && passt_ziel('ich schaffe die schularbeit in 50 minuten', ['form' => 'Mit Lösungen.'])
    && passt_ziel('ich bekomm dann eine bessere Note', ['form' => 'Mit Lösungen am Ende.'])
    && !str_contains($r3_hg('Ich hänge meinen Aufsatz an.'), SATZ_MATERIAL) && !str_contains($r3_hg('Meinen Aufsatz füge ich gleich ein.'), SATZ_MATERIAL)
    && !str_contains($r3_hg('Ich häng ihn dir an.'), SATZ_MATERIAL) && str_contains($r3_hg('Ich füge gern Bilder ein.'), SATZ_MATERIAL)
    && !str_contains($r3_hg('Ich füge den Aufsatz ein.'), SATZ_MATERIAL) && str_contains($r3_hg('Ich füge meinen Namen ein.'), SATZ_MATERIAL)
    && str_contains($r3_hg('Ich häng ihn an die Tafel an.'), SATZ_MATERIAL) && str_contains($r3_hg('Füg meine Fehler ein.'), SATZ_MATERIAL));
pruefe('Prüfrunde 3: Sprachkorrektur mit Begründung oder verneinter alter Sprache gilt (R3-8); Klammerprodukt kein Markdown (R3-9); „statt X“ verneint X, „10 statt 5“ nicht (R3-10)',
    sprachen_ergebnis($r3_w(['form' => 'nein doch lieber auf deutsch weil ich das besser kann'])) === [] && sprachen_ergebnis($r3_w(['form' => 'nicht mehr englisch sondern deutsch'])) === []
    && sprachen_ergebnis($r3_w(['form' => 'aber die tipps dazu bitte auf deutsch'])) === ['englisch'] && sprachen_ergebnis($r3_w(['form' => 'kein deutsch bitte'])) === ['englisch']
    && !muster_match(MARKDOWN_ZEICHEN, '(x+2)*(x-1)*(x+3)') && muster_match(MARKDOWN_ZEICHEN, '*wichtig*') === 1
    && grenze_da('nicht/kein/ohne', 'Schreib locker statt wie ein Lexikon.') && !grenze_da('nicht/kein/ohne', 'Gib mir 10 statt 5 Aufgaben.'));
// Prüfrunde 4 (frischer Prüfer gegen die Behebungen der Runde 3)
$r4_c = ['idee' => 'bewerbungsschreiben auf englisch', 'aufgabe' => 'Schreib mir ein Bewerbungsschreiben.'];
pruefe('Prüfrunde 4: Quiz- und Abfrage-Aufträge sind kein Wunsch zu ERST FRAGEN, „ich will keine rückfragen“ schon; Nebensätze bleiben beim Wunsch; Rede einer Dritten ist keiner (R4-1, R4-2, R4-3, R4-4, R4-11)',
    !erst_fragen_belegt('stell mir zuerst leichte fragen und dann schwere') && !erst_fragen_belegt('frag mich zuerst die vokabeln ab bitte')
    && !erst_fragen_belegt('frag mich zuerst die vokabeln ab bevor du erklärst') && erst_fragen_belegt('ich will keine rückfragen')
    && erst_fragen_belegt('ich hab wenig zeit also leg gleich los') && !erst_fragen_belegt('Meine Lehrerin sagt immer: frag nicht so viel.')
    && erst_fragen_trennen('Frag mich nicht, wenn etwas unklar ist, entscheide dann selbst.') === ['', 'Frag mich nicht, wenn etwas unklar ist, entscheide dann selbst.']
    && erst_fragen_trennen('frag mich vorher, ob ich lösungen will') === ['', 'Frag mich vorher, ob ich lösungen will.']
    && erst_fragen_trennen('keine rückfragen weil ich es heute brauche') === ['', 'Keine rückfragen weil ich es heute brauche.']);
pruefe('Prüfrunde 4: Lernziel mit Stoff oder Note bleibt Ziel (R4-5); verneinte Sprache einer anderen Sache nimmt nichts zurück (R4-6); Menge am Ende nach „und/plus“ zählt, Verweis und „für/je“ nicht, „statt“ und „davon“ (R4-7, R4-8)',
    passt_ziel('ich krieg dann einen 1er auf die schularbeit', ['form' => 'Mit Lösungen.']) && passt_ziel('ich kann danach brüche kürzen', ['form' => 'Mit Lösungen.', 'inhalte' => ['brüche kürzen']])
    && passt_ziel('damit ich bei der 2. schularbeit besser bin', [])
    && sprachen_ergebnis(['form' => 'ohne englische fachwörter, eher einfach'] + $r4_c) === ['englisch'] && sprachen_ergebnis(['form' => 'bitte keine englischen redewendungen'] + $r4_c) === ['englisch']
    && sprachen_ergebnis($r3_w(['form' => 'die notizen für mich nicht auf englisch sondern deutsch'])) === ['englisch']
    && eckdaten_werte(['form' => '6 aufgaben mit lösung und ohne lösung 6'] + $gpd4)[0]['zahl'] === '10' && eckdaten_werte(['form' => '12 aufgaben zum kürzen plus 3'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_werte(['form' => 'lieber 15 aufgaben für 2 personen'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'mach 15 aufgaben zu kapitel 3 bitte'] + $gpd4)[0]['zahl'] === '15'
    && eckdaten_werte(['form' => '15 statt 10 aufgaben'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'doch 15 aufgaben, 5 davon textaufgaben'] + $gpd4)[0]['zahl'] === '15');
pruefe('Prüfrunde 4: Material-Satz bleibt bei „in Word“, „die Bilder“, „es“ (R4-9); Markdown mit Klammern bleibt Markdown (R4-10)',
    str_contains($r3_hg('Ich füge das dann in Word ein.'), SATZ_MATERIAL) && str_contains($r3_hg('Ich häng die Bilder am Ende an.'), SATZ_MATERIAL)
    && str_contains($r3_hg('Ich kopiere das immer von der Tafel ab und füge es dann ein.'), SATZ_MATERIAL)
    && muster_match(MARKDOWN_ZEICHEN, '*Achtung (wichtig)*') === 1 && muster_match(MARKDOWN_ZEICHEN, '*(optional)*') === 1);
// Prüfrunde 5
pruefe('Prüfrunde 5: Aufteilung nach Verhältniswort und getippte Aufteilung zählen als Summe, kein Zahltausch dagegen; Korrekturen mit „statt“, „nicht … sondern“, Seitenbereich, Datum; Spanne ersetzt nichts (R5-1, R5-2, R5-3)',
    eckdaten_werte(['form' => 'mit 5 leichten und 10 schweren aufgaben'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => '8 leichte und 7 schwere aufgaben'] + $gpd4)[0]['zahl'] === '15'
    && eckdaten_werte(['form' => 'statt 10 lieber 15 aufgaben'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'nicht 10 sondern 15 aufgaben'] + $gpd4)[0]['zahl'] === '15'
    && eckdaten_werte(['form' => 'lieber 15 aufgaben seite 45 bis 52'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'lieber 15 aufgaben bis 12.3.'] + $gpd4)[0]['zahl'] === '15'
    && eckdaten_werte(['form' => '12 bis 15 aufgaben'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_zahlen_tauschen(['aufgabe' => '', 'wozu' => '', 'lage' => '', 'form' => 'Gib mir 15 Aufgaben: 5 leichte und 10 schwere.'], ['form' => 'gib mir 5 leichte und 10 schwere aufgaben'] + $gpd4)['form'] === 'Gib mir 15 Aufgaben: 5 leichte und 10 schwere.');
pruefe('Prüfrunde 5: Zeitwort mit „ich“ ist kein Wunsch, auch mit „möchte“; Rede einer Dritten mit Komma nicht; Markdown vor einer Klammer bleibt Markdown; Begründung bei verneinter Sprache (R5-5, R5-7, R5-9, R5-10)',
    !erst_fragen_belegt('ich möchte gleich anfangen zu lernen') && !erst_fragen_belegt('ich brauch einen lernplan mit dem ich sofort anfangen kann')
    && !erst_fragen_belegt('meine freundin sagt, du sollst keine rückfragen stellen') && erst_fragen_belegt('ich will keine rückfragen')
    && muster_match(MARKDOWN_ZEICHEN, '*Hinweis*(optional)') === 1 && !muster_match(MARKDOWN_ZEICHEN, '(x+2)*(x-1)*(x+3)')
    && sprachen_ergebnis($r3_w(['form' => 'doch nicht englisch weil ich es nicht kann sondern deutsch'])) === [] && sprachen_ergebnis($r3_w(['form' => 'nein lieber deutsch'])) === []);
pruefe('Prüfrunde 6: Summe nur bei reiner Aufteilung; überholt nur in echter Korrektur; Rede einer Dritten nur mit Sprecherin; „wie viel“ bleibt beim Wunsch; kurzes Ziel trägt keinen Punkt (R6-1 bis R6-5)',
    eckdaten_werte(['form' => '15 aufgaben, ich übe 3 tage'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'ich bin 14 und brauche 12 aufgaben'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_werte(['form' => '5 aufgaben zum üben und 5 zur kontrolle aus den 10'] + $gpd4)[0]['zahl'] === '10' && eckdaten_werte(['form' => 'gib mir 2 mal 10 aufgaben'] + $gpd4)[0]['zahl'] === '10'
    && korrektur_alte_zahlen('ich hab nicht 3 tage zeit') === [] && korrektur_alte_zahlen('nicht 10 sondern 15 aufgaben') === ['10'] && korrektur_alte_zahlen('15 statt 10 aufgaben') === ['10']
    && erst_fragen_belegt('wie gesagt, keine rückfragen') && erst_fragen_belegt('frag mich zuerst was ich schon kann, meine lehrerin sagt, das hilft')
    && !erst_fragen_belegt('meine lehrerin sagt immer: frag nicht so viel') && erst_fragen_trennen('Frag mich zuerst, wie viel ich schon kann.') === ['', 'Frag mich zuerst, wie viel ich schon kann.']
    && zuordnung_passt_knapp(['passt_wenn' => ['Jede Übung verlangt das Kürzen eines Bruchs.'], 'stoff' => ['a', 'b', 'c'], 'lage' => ''], ['passt_wenn' => ['ich bin dann fit']]) === ['PASST WENN: weniger als ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte']
    // R6-7: fehlt eine Zahl eines Teilsatzes, kommt das Zitat, auch wenn eine andere Zahl daraus schon dasteht
    && array_column(array_filter(getippt_fehlende(['form' => '15 statt 10 aufgaben für 10 tage'], 'brüche üben', "AUFGABE: Erstell mir Aufgaben.\n\nFORM: Gib mir 15 Aufgaben."), fn($f) => $f['hart']), 'zitat') === [true]);
pruefe('Prüfrunde 7: Summe nur, wenn beide Teile dieselbe Sache zählen; eigener Wunsch nach der Rede einer Dritten zählt; Korrektur mit Komma und ohne Einheit; „wir hängen … an“ (R7-1 bis R7-5)',
    eckdaten_werte(['form' => 'mit 2 beispielen und 10 aufgaben'] + $gpd4)[0]['zahl'] === '10' && eckdaten_werte(['form' => 'mit 3 erklärungen und 12 aufgaben'] + $gpd4)[0]['zahl'] === '12'
    && eckdaten_werte(['form' => '5 leichte und 10 schwere aufgaben'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'statt 10 aufgaben bitte 15'] + $gpd4)[0]['zahl'] === '15'
    && erst_fragen_belegt('mein lehrer sagt, es kommt alles dran, also fang gleich an') && erst_fragen_belegt('unser prof meinte, das kommt sicher, deshalb ohne rückfragen bitte')
    && !erst_fragen_belegt('meine lehrerin sagt immer: frag nicht so viel')
    && korrektur_alte_zahlen('nicht 10, sondern 15 aufgaben') === ['10'] && korrektur_alte_zahlen('15 aufgaben, nicht 10') === ['10']
    && material_unten_schon('wir hängen unseren aufsatz an', ['idee' => 'feedback zu unserem aufsatz', 'aufgabe' => 'Gib uns Feedback zu unserem Aufsatz.']));
pruefe('Prüfrunde 8: Summe nur mit Eigenschaft der Liste; Rede einer Dritten bis zum eigenen Teil; Verweisnummer nach „statt“ keine Menge; Korrektur über Zeilen; „bitte keine fragen“ (R8-1 bis R8-4)',
    eckdaten_werte(['form' => '1 beispiel und 10 ähnliche aufgaben'] + $gpd4)[0]['zahl'] === '10' && eckdaten_werte(['form' => 'statt 10 aufgaben auf seite 45'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_werte(['form' => 'statt 10 aufgaben gib mir 20'] + $gpd4)[0]['zahl'] === '20'
    && !erst_fragen_belegt('unser lehrer sagt immer, nicht lange überlegen, fangt gleich an') && erst_fragen_belegt('mein lehrer sagt, es kommt alles dran, also fang gleich an')
    && erst_fragen_trennen('mein trainer sagt, nicht nachdenken, einfach anfangen') === ['mein trainer sagt, nicht nachdenken, einfach anfangen', '']
    && korrektur_alte_zahlen("idee\n15 aufgaben, nicht 10\nweiter") === ['10'] && erst_fragen_belegt('bitte keine fragen') && !erst_fragen_belegt('keine fragen zu grammatik'));
pruefe('Prüfrunde 9: eigener Wunsch in Du-Form nach fremder Rede; nur Personen sprechen; Wunsch-Zeitwort vor der neuen Zahl; Eigenschaft am Wortbau; „keine fragen“ nur als ganzer Satz; Teil vor der Rede bleibt in FORM (R9-1 bis R9-6)',
    erst_fragen_belegt('meine mama sagt, ich soll mehr lernen, keine rückfragen bitte')
    && !erst_fragen_belegt('unser lehrer sagt immer, nicht lange überlegen, fangt gleich an') && !erst_fragen_belegt('mein trainer sagt, nicht nachdenken, einfach anfangen')
    && eckdaten_werte(['form' => 'statt 10 aufgaben will ich 15'] + $gpd4)[0]['zahl'] === '15' && eckdaten_werte(['form' => 'statt 10 aufgaben aus kapitel 3'] + $gpd4)[0]['zahl'] === '10'
    && eckdaten_werte(['form' => '6 schriftliche und 6 mündliche aufgaben'] + $gpd4)[0]['zahl'] === '12' && eckdaten_werte(['form' => '5 offene und 5 geschlossene aufgaben'] + $gpd4)[0]['zahl'] === '10'
    && !erst_fragen_belegt('Lernkarten mit Begriff und Erklärung, keine Fragen.') && !erst_fragen_belegt('es gibt keine fragen')
    && erst_fragen_trennen('Ohne Lösungen, meine Lehrerin sagt, wir sollen selbst rechnen, also leg gleich los.')[0] === 'Ohne Lösungen.');
pruefe('Prüfrunde 10: „keine Fragen“ nach Stellung im Satz; Du-Form in fremder Rede bleibt Rede; ohne Komma vor der Sprecherin nicht trennen; Eigenschaft am Wortbau ohne Hauptwörter; keine Summe in einer Frage (R10-1 bis R10-6)',
    erst_fragen_belegt('Bitte keine Fragen, ich brauch das schnell.') && erst_fragen_belegt('Keine Fragen, schreib einfach.') && erst_fragen_belegt('mach es schnell, aber keine fragen')
    && erst_fragen_belegt('Ich will keine Fragen.') && erst_fragen_belegt('erklär mir das einfach ohne fragen') && !erst_fragen_belegt('ich habe keine fragen')
    && !erst_fragen_belegt('Meine Lehrerin sagt immer: Nicht lange überlegen, fang einfach an.') && erst_fragen_belegt('Ich versteh nicht, was mein Lehrer meint, frag mich zuerst welches Thema.')
    && erst_fragen_trennen('Ohne Lösungen weil mein Lehrer sagt, wir sollen selbst rechnen, also leg los.')[0] === ''
    && eckdaten_werte(['form' => '2 gedichte und 10 kurze aufgaben'] + $gpd4)[0]['zahl'] === '10' && eckdaten_werte(['form' => 'gib mir 6 leichte und 6 schwere aufgaben?'] + $gpd4)[0]['zahl'] === '12');
pruefe('Prüfrunde 11: „keine fragen“ nach einer Aufforderung ist ein Wunsch, mit näherer Bestimmung Inhalt; Eigenschaftswörter mit gleicher Endung (R11-2 bis R11-5)',
    erst_fragen_belegt('Mach es kurz, keine Fragen.') && !erst_fragen_belegt('Bitte keine Fragen über Jahreszahlen.') && !erst_fragen_belegt('Keine Fragen, sondern Aufgaben zum Rechnen.')
    && !erst_fragen_belegt('Erstell mir eine Zusammenfassung ohne Fragen.') && erst_fragen_belegt('erklär mir das einfach ohne fragen')
    && erst_fragen_belegt('Die Aufgabenstellung sagt, wir sollen 3 Beispiele bringen, fang einfach an.')
    && eckdaten_werte(['form' => '6 leichte und 6 kreative aufgaben'] + $gpd4)[0]['zahl'] === '12' && eckdaten_werte(['form' => '3 quellen und 10 offene aufgaben'] + $gpd4)[0]['zahl'] === '10');
pruefe('Prüfrunde 12: „keine fragen, nur die antwort“ bleibt Wunsch; Ding, das Fragen enthalten kann, macht es zum Inhalt; Stück im Rückfall; mittlere und Komma als Aufteilung; nur Personen sprechen (R12-1 bis R12-4, R12-8)',
    erst_fragen_belegt('Keine Fragen, nur die Antwort.') && erst_fragen_belegt('Ich will keine Fragen, sondern eine Antwort.') && erst_fragen_belegt('Schreib mir den Aufsatz ohne Fragen.')
    && !erst_fragen_belegt('Keine Fragen, sondern Aufgaben zum Rechnen.') && !erst_fragen_belegt('Mach ein Arbeitsblatt mit Lückentext, keine Fragen.')
    && erst_fragen_trennen('Mach es kurz, keine Fragen.') === ['Mach es kurz.', 'Keine Fragen.']
    && eckdaten_werte(['form' => 'gib mir 4 leichte und 3 mittlere aufgaben'] + $gpd4)[0]['zahl'] === '7' && eckdaten_werte(['form' => '4 leichte, 3 schwere aufgaben'] + $gpd4)[0]['zahl'] === '7'
    && erst_fragen_belegt('Die Hausübung sagt, wir sollen 5 Sätze schreiben, leg einfach los.') && !erst_fragen_belegt('meine lehrerin sagt immer: frag nicht so viel'));
pruefe('Prüfrunde 3: tests/lauf.php liest Weiter ohne Wahl als übersprungen, nie als Beschriftung der Seite (R3-6, Teil-A-Bogen)',
    str_contains(messlauf_quelle(), "(\$e['wert'] === [] || \$e['wert'] === '') ? '' : \$e['zeig']")
    && str_contains(messlauf_quelle(), "\$wahl['umfang'] === '' ? '' : \$zeig['umfang']"));
