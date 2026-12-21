<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 34

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Nachprüfung der Grenzen: Rückschritte, die eine Änderung an den Grenzen selbst auslösen könnte ----------
// Je Grundsatz ein Fall, der greifen muss, und einer, der nicht greifen darf. Erfundene Sätze.
echo "\nNachprüfung B1–B4, P1–P3\n";
$fh = 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel.';
pruefe('B1 greift: bei einer Maßeinheit und bei einer Häufigkeit bleibt „mindestens“ eine Grenze (weggefallen, dazugekommen, Mindestanforderung)',
    $mh(['lage' => 'Ich lerne 1 Stunde pro Tag.'], ['hintergrund_satz' => 'Ich lerne mindestens 1 Stunde pro Tag.']) === ['„mindestens“ weggefallen']
    && $mh(['form' => "$fh Jede Regel einmal üben."], ['form' => "$fh Jede Regel mindestens einmal üben."]) === ['„mindestens“ weggefallen']
    && $mh(['lage' => 'Ich lerne mindestens 1 Woche dafür.'], ['hintergrund_satz' => 'Ich lerne 1 Woche dafür.']) === ['„mindestens“ dazugekommen']
    && array_column(grenz_treffer('Die Mindestanforderung ist eine Quelle.'), 'art') === ['mindestens']
    && array_column(grenz_treffer('Es gibt mindestens einmal pro Woche eine Wiederholung.'), 'art') === ['mindestens'],
    json_encode([$mh(['lage' => 'Ich lerne 1 Stunde pro Tag.'], ['hintergrund_satz' => 'Ich lerne mindestens 1 Stunde pro Tag.']), $mh(['form' => "$fh Jede Regel einmal üben."], ['form' => "$fh Jede Regel mindestens einmal üben."])], JSON_UNESCAPED_UNICODE));
pruefe('B1 greift nicht: „mindestens eine Quelle angeben“ ist bei einer gezählten Sache dasselbe wie „eine Quelle angeben“; behaltene Grenzen sind kein Mangel',
    $mh(['passt_wenn' => ['Jede Folie hat einen Titel.', 'Jede Folie nennt eine Quelle.']], ['passt_wenn' => ['Jede Folie hat einen Titel.', 'Mindestens eine Quelle angeben.']]) === []
    && $mh(['lage' => 'Ich lerne mindestens 1 Stunde pro Tag.'], ['hintergrund_satz' => 'Ich lerne mindestens 1 Stunde pro Tag.']) === []
    && $mh(['form' => "$fh Jede Regel kommt mindestens einmal als Übung vor."], ['form' => "$fh Jede Regel mindestens einmal üben."]) === []);
$b2 = $mh(['form' => "$fh Gib mir Vokabeln pro Tag.", 'lage' => 'Ich kann schon 12 Vokabeln.'], ['form' => "$fh 10 bis 15 Vokabeln pro Tag.", 'hintergrund_satz' => 'Ich kann schon 12 Vokabeln.']);
pruefe('B2 greift: eine Zahl in einer anderen Aussage (Lage „12 Vokabeln“) legt die Spanne aus FORM nicht fest, die Spanne fehlt',
    in_array('Zahl weggefallen (15)', $b2, true), json_encode($b2, JSON_UNESCAPED_UNICODE));
pruefe('B2 greift nicht: dieselbe Eingabe legt die Spanne fest, oder die Antwort auf genau die Frage nach dieser Sache',
    $mh(['form' => "$fh Gib mir 12 Vokabeln."], ['form' => "$fh 10 bis 15 Vokabeln, am Ende 12 Vokabeln."]) === []
    && $mh(['form' => 'Erstelle 8 Folien mit Titel.'], ['form' => '8 bis 10 Folien mit Titel.', 'eckdaten_eigen' => '8', 'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Folien brauchst du?', 'bezug' => 'antwort']]]) === []);
$ohne_rest = fn(string $t) => trim((string)preg_replace('/\s+/u', ' ', zuordnung_ohne_reste($t)));
pruefe('B3 greift nicht: eine Aufzählung von Sachen in Klammern ist Inhalt, auch mit „und“ und mit einem längeren Glied',
    $ohne_rest('Geschichte (Erfindungen, Fabriksystem und soziale Folgen).') === 'Geschichte (Erfindungen, Fabriksystem und soziale Folgen).'
    && $ohne_rest('Mathe (Brüche, Prozentrechnung, Gleichungen mit einer Unbekannten lösen)') === 'Mathe (Brüche, Prozentrechnung, Gleichungen mit einer Unbekannten lösen)'
    && !in_array('Erzählung', $kf('Jeder Teil kommt vor (Dampfmaschine, Webstuhl, Eisenbahn und Kinderarbeit in Fabriken).', 'passt_wenn'), true));
pruefe('B3 greift: eine Erzählung über die Person in Klammern ist Gesprächsrest, auch ohne Fürwort („war krank, hab nix verstanden“) und mit eigener Unsicherheit',
    $ohne_rest('Thema (war krank, hab nix verstanden, Lehrer erklärt schlecht).') === 'Thema .'
    && $ohne_rest('Mathe (Brüche, Prozent, Gleichungen, keine Ahnung was noch kommt)') === 'Mathe'
    && in_array('Erzählung', $kf('Gib mir die Übungen (war krank, hab nix verstanden, Lehrer erklärt schlecht).', 'form'), true));
// Entscheidung nichts-geht-verloren: Beispiele in Klammern mit zwei Gliedern gingen in der Deutung verloren
pruefe('Klammer mit zwei Gliedern: eine Aufzählung von Sachen bleibt Inhalt (Deutung, Konzept, Reste); über die Person bleibt sie Erzählung',
    deuten_zusatz_saeubern('textaufgaben (leiter an wand, bildschirmdiagonale), gleichschenkeliges dreieck') === 'textaufgaben (leiter an wand, bildschirmdiagonale), gleichschenkeliges dreieck'
    && $ohne_rest('Vokabeln (Tiere und Farben im Haus)') === 'Vokabeln (Tiere und Farben im Haus)'
    && !in_array('Erzählung', $kf('Gib mir Textaufgaben (Leiter an der Wand, Diagonale vom Bildschirm).', 'form'), true)
    && deuten_zusatz_saeubern('übungen (ich war krank, heft ist weg)') === 'übungen'
    && deuten_zusatz_saeubern('mathe (war krank, hab nix verstanden)') === 'mathe'
    && deuten_zusatz_saeubern('keine fangfragen (herr mayer stellt immer welche)') === 'keine fangfragen',
    deuten_zusatz_saeubern('textaufgaben (leiter an wand, bildschirmdiagonale), gleichschenkeliges dreieck'));
$gi_p = "AUFGABE: Erstell mir einen Lernplan.\n\nHINTERGRUND: Halte dich an diese Angaben: Hypotenuse berechnen, Textaufgaben, gleichschenkeliges Dreieck.";
$gi_w = ['inhalte' => ['Hypotenuse berechnen', 'Raumdiagonale im Quader', 'textaufgaben (leiter an wand, bildschirmdiagonale), gleichschenkeliges dreieck']];
pruefe('Getippt: Inhalte ohne bekannte Vorschläge zählen getippt, wenn sie klein beginnen (die Knöpfe der KI beginnen groß); ein verlorenes Beispiel in Klammern ist hart',
    array_map(fn($f) => [$f['feld'], $f['text'], $f['hart']], getippt_fehlende($gi_w, 'x', $gi_p)) === [['inhalte', 'textaufgaben (leiter an wand, bildschirmdiagonale)', true]]
    && getippt_fehlende(['inhalte' => ['Raumdiagonale im Quader']], 'x', $gi_p) === []
    && getippt_fehlende($gi_w, 'x', $gi_p . ' Textaufgaben wie die Leiter an der Wand und die Bildschirmdiagonale.') === [],
    json_encode(getippt_fehlende($gi_w, 'x', $gi_p), JSON_UNESCAPED_UNICODE));
// Messmittel: ein Knopf-Buchstabe nach „selbst:“ ist ein angetippter Knopf, kein Text
$ea_nr = ['A' => ['teil' => 0, 'gross' => '300', 'klein' => 'Euro', 'wert' => ['zahl' => '300'], 'satz' => 'S300'],
    'F' => ['teil' => 1, 'gross' => '12', 'klein' => 'Wochen', 'wert' => ['zahl' => '12'], 'satz' => 'S12']];
$ea = fn(string $a) => [eckdaten_antwort($a, $ea_nr)['saetze'], eckdaten_antwort($a, $ea_nr)['eigen']];
pruefe('Eckdaten-Seite (lauf.php): Knopf-Buchstaben vor oder nach „selbst:“ sind angetippt; Wörter mit großem Anfang und Zahlen bleiben Text; ein zweites „selbst:“ ist kein Text',
    $ea('selbst: wohnung gedeckt, F') === [['S12'], 'wohnung gedeckt'] && $ea('A, selbst: zu dritt') === [['S300'], 'zu dritt']
    && $ea('selbst: A und F') === [['S300', 'S12'], ''] && $ea('selbst: Franz hilft, 7 min') === [[], 'Franz hilft, 7 min']
    && $ea('selbst: 1,5 h am tag, F') === [['S12'], '1,5 h am tag']
    && selbst_teilen('selbst: 5 Wochen, selbst: 4x/Woche 1h')['eigen'] === '5 Wochen, 4x/Woche 1h'
    && selbst_teilen('1, selbst: das mach ich selbst: wirklich')['eigen'] === 'das mach ich selbst: wirklich',
    json_encode([$ea('selbst: wohnung gedeckt, F'), $ea('selbst: Franz hilft, 7 min')], JSON_UNESCAPED_UNICODE));
pruefe('B4 greift: „alle N <Einheit/Sache>“ mit Verteiltem ist ein Takt, gleich welche Einheit; verschwindet er, fehlt die Verteilung',
    zuordnung_verteilt(['Alle 4 Seiten eine Zusammenfassung.']) === [['4']] && zuordnung_verteilt(['Alle 3 Kapitel eine Pause.']) === [['3']]
    && in_array('„je/pro/jede“ weggefallen', $mh(['form' => "$fh Gib mir eine Zusammenfassung von 4 Seiten."], ['form' => "$fh Alle 4 Seiten eine Zusammenfassung."]), true));
pruefe('B4 greift nicht: „alle 5 Inhalte“ ohne folgendes Verteiltes nennt die Gesamtheit',
    zuordnung_verteilt(['Erkläre alle 5 Inhalte.']) === [] && zuordnung_verteilt(['Beantworte alle 3 Fragen.']) === []
    && $mh(['form' => "$fh Erkläre die 5 Inhalte."], ['form' => "$fh Erkläre alle 5 Inhalte."]) === []);
pruefe('P1: das gemeinsame Thema der aufgabe kommt nur aus Idee oder Eingaben, sonst der Gegenstand mit den Worten des Stichworts; kein erfundenes Thema',
    str_contains($zu20, 'die aufgabe nennt ihr gemeinsames Thema nur, wenn Idee oder Eingaben es nennen; sonst nennt sie den Gegenstand mit den Worten des Stichworts')
    && str_contains($zu20, 'ein Thema, das keine Eingabe nennt, erfindest du nicht') && !str_contains($zu20, 'das Stoff oder Idee nennen'));
pruefe('P2: Zweck nach Bedeutung (Ziel der Person mit dem Ergebnis), eine Folge über die Antwort gehört zu form oder passt_wenn; nicht nach „damit/sodass“',
    str_contains($zu20, 'Ein Zweck ist ein Ziel der Person mit dem Ergebnis') && str_contains($zu20, 'eine Folge über die Antwort („sodass jede Lösung alle Formen enthält“) ist kein Zweck')
    && !str_contains($zu20, 'ein Zweck („damit“, „sodass“, „um … zu“)'));
$p3 = 'die Gestalt der Antwort prüft: Anzahl, Länge, Format oder wie jeder Teil aussieht';
pruefe('P3: „formal“ hat in beiden Anweisungen dieselbe Definition (Vorschläge und Zuordnung); die Zuordnung ergänzt nur Sachen aus Stoff oder Lage',
    str_contains($zu20, $p3) && str_contains((string)file_get_contents("$wurzel/prompts/system-prompt.txt"), $p3)
    && str_contains($zu20, 'Sonst, wenn beim Schritt PASST WENN nichts gewählt ist: Du schreibst mindestens {PASST_MIN} Prüfpunkte, je einen zu einer benannten Sache aus stoff oder zu einer Schwierigkeit aus lage'));
