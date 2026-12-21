<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 37

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';

// ---------- Fehlerkarte S5: UEBERSEHEN, DOPPELT-GEGENSTAND, GESPRAECHSREST ----------
// Je Grundsatz ein Fall, der greifen muss, und einer, der nicht greifen darf. Erfundene Sätze.
echo "\nFehlerkarte S5\n";
$s5w = fn(array $x = []) => $gw($x + ['klasse' => klassenwahl_wert('AHS', 5)]);
$s5v = fn(array $zx, array $wx) => $gm($gz($zx), $s5w($wx));
pruefe('S5-UEBERSEHEN greift: eine Menge vor „Vor- und Nachteile“ hängt an ihrer Sache, und der Klassen-Satz des Servers („5. Klasse“) belegt sie nicht',
    text_satzteile('kurz: 5 vor- und nachteile') === ['kurz', '5 vor- und nachteile']
    && in_array('Zahl weggefallen (5)', $s5v(['form' => 'Erstelle eine Tabelle mit Vor- und Nachteilen.'], ['form' => 'Kurz: 5 Vor- und Nachteile. Als Tabelle.']), true),
    json_encode($s5v(['form' => 'Erstelle eine Tabelle mit Vor- und Nachteilen.'], ['form' => 'Kurz: 5 Vor- und Nachteile. Als Tabelle.']), JSON_UNESCAPED_UNICODE));
pruefe('S5-UEBERSEHEN greift: fehlt die Sache einer Ziffer, steht aber das Wort davor im Prompt („übersetzung 120 wörter“), ist sie vielleicht weggefallen (weich)',
    in_array('Zahl vielleicht weggefallen (120)', $s5v(['form' => 'Gib mir eine Liste mit kurzen Sätzen und eine Übersetzung.'], ['stichwort' => 'übersetzung 120 wörter']), true));
pruefe('S5-UEBERSEHEN greift nicht: die Menge steht da, „und“ zwischen Sachen trennt weiter, eine Erzählung ohne Bezug im Prompt fordert nichts ein',
    $s5v(['form' => 'Erstelle eine Tabelle mit 5 Vor- und Nachteilen.'], ['form' => 'Kurz: 5 Vor- und Nachteile. Als Tabelle.']) === []
    && text_satzteile('brüche und gleichungen') === ['brüche', 'gleichungen']
    && $s5v([], ['haengt' => ['mein handy ist bei 23 prozent']]) === []);
$s5z = ['aufgabe' => 'x', 'wozu' => 'x', 'lage' => '', 'stoff' => [], 'form' => 'x'];
pruefe('S5-GESPRAECHSREST greift: Zustimmung ohne Gegenstand („der Rest mega, wenn alles stimmt“) ist Gesprächsrest, kein Prüfpunkt',
    zuordnung_gespraechsrest($s5z + ['passt_wenn' => ['Der Rest ist mega, wenn alles stimmt.']]) === ['PASST WENN: Gesprächsrest („Der Rest ist mega, wenn alles stimmt“)']
    && zuordnung_gespraechsrest($s5z + ['passt_wenn' => ['Alles andere passt.']]) !== [] && trim(zuordnung_ohne_gespraech('der rest mega, wenn alles stimmt')) === '');
pruefe('S5-GESPRAECHSREST greift nicht: ein Urteil mit Gegenstand bleibt Prüfpunkt',
    zuordnung_gespraechsrest($s5z + ['passt_wenn' => ['Der Rest ist gut gegliedert.', 'Der Rest des Textes ist gut.', 'Alle Lösungen stimmen, wenn alles stimmt.']]) === []);
$s5dw = $gw(['idee' => 'präsentation datenschutz büro', 'aufgabe' => 'Erstell mir Folien für eine Präsentation über Datenschutz im Büro.']);
$s5d = fn(string $wozu) => zuordnung_doppelt($gz(['aufgabe' => 'Erstell mir Folien mit Stichpunkten für eine Präsentation über Datenschutz im Büro.', 'wozu' => $wozu]), $s5dw);
pruefe('S5-DOPPELT-GEGENSTAND greift nicht: das Thema der Idee ist Bezug; ein Satz, der außer dem Thema nur Neues nennt („vor der Klasse“), ist nicht doppelt',
    $s5d('Ich halte die Präsentation über Datenschutz im Büro vor der Klasse.') === [], json_encode($s5d('Ich halte die Präsentation über Datenschutz im Büro vor der Klasse.'), JSON_UNESCAPED_UNICODE));
pruefe('S5-DOPPELT-GEGENSTAND greift: ohne eigene Sache oder mit einer schon genannten eigenen Sache bleibt der Satz doppelt',
    count($s5d('Ich brauche die Präsentation über Datenschutz im Büro.')) === 1 && count($s5d('Ich brauche die Folien mit Stichpunkten für die Präsentation über Datenschutz im Büro.')) === 1,
    json_encode([$s5d('Ich brauche die Präsentation über Datenschutz im Büro.'), $s5d('Ich brauche die Folien mit Stichpunkten für die Präsentation über Datenschutz im Büro.')], JSON_UNESCAPED_UNICODE));

// ---------- Fehlerkarte r2, S5 (Rang 4, 9, 11): Grenze, Einheit, Material-Satz ----------
// Je Grundsatz ein Fall, der greifen muss, und einer, der nicht greifen darf. Erfundene Sätze.
echo "\nFehlerkarte r2 S5\n";
pruefe('S5-GRENZE greift: kein fester Eckdaten-Satz mit Zahl trägt eine Grenze, die die Person nicht genannt hat (Knopf „1 Seite“ wird nicht „höchstens 1 Seite“)',
    eckdaten_satz(['art' => 'textlaenge', 'zahl' => '1', 'einheit' => 'seite', 'bezug' => 'antwort']) === 'Der Text ist 1 Seite lang.'
    && eckdaten_satz(['art' => 'textlaenge', 'zahl' => '2', 'einheit' => 'seite', 'bezug' => 'material']) === 'Meine Arbeit ist 2 Seiten lang.'
    && !array_filter(ECKDATEN_ARTEN, fn($a) => array_filter(array_values($a['satz'] ?? []),
        fn($x) => preg_match('/(?<!\p{L})(?:' . implode('|', ZUORDNUNG_GRENZWORT) . '|etwa|ca|rund|ungefähr|genau)(?!\p{L})/iu', $x)) !== []));
$s5r2 = $gw(['aufgabe' => 'Schreib mir einen Blogeintrag über den Austausch.', 'eckdaten_eigen' => '250 wörter',
    'eckdaten_fragen' => [['art' => 'textlaenge', 'frage' => 'Wie lang soll dein Blogeintrag sein?', 'bezug' => 'antwort']]]);
pruefe('S5-GRENZE greift: getippte „250 wörter“ ohne Grenze werden „250 Wörter“; schreibt die Zuordnung „höchstens“ dazu, ist das ein Mangel',
    eckdaten_saetze($s5r2) === ['Der Text ist 250 Wörter lang.']
    && in_array('„höchstens“ dazugekommen', zuordnung_nachfragen($gm($gz(['form' => 'Der Blogeintrag ist höchstens 250 Wörter lang.']), $s5r2)), true),
    json_encode([eckdaten_saetze($s5r2), $gm($gz(['form' => 'Der Blogeintrag ist höchstens 250 Wörter lang.']), $s5r2)], JSON_UNESCAPED_UNICODE));
$s5r2g = $gw(['aufgabe' => 'Schreib mir einen Blogeintrag über den Austausch.', 'eckdaten_eigen' => 'max 250 wörter',
    'eckdaten_fragen' => [['art' => 'textlaenge', 'frage' => 'Wie lang soll dein Blogeintrag sein?', 'bezug' => 'antwort']]]);
pruefe('S5-GRENZE greift nicht: nennt die Person eine Grenze („max 250 wörter“), bleibt sie frei bei der Zuordnung, und „höchstens 250 Wörter“ ist kein Mangel',
    eckdaten_saetze($s5r2g) === [] && eckdaten_eigen_rest($s5r2g) === 'max 250 wörter'
    && preg_grep('/höchstens|Zahl weggefallen/u', $gm($gz(['form' => 'Der Blogeintrag ist höchstens 250 Wörter lang.']), $s5r2g)) === [],
    json_encode($gm($gz(['form' => 'Der Blogeintrag ist höchstens 250 Wörter lang.']), $s5r2g), JSON_UNESCAPED_UNICODE));
$s5e = fn(string $frage, string ...$einheiten) => count(eckdaten_knoepfe('textlaenge', array_map(fn($e, $i) => ['zahl' => (string)($i + 1), 'einheit' => $e], $einheiten, array_keys($einheiten)), $frage, 'material'));
pruefe('S5-EINHEIT greift: eine Frage nach Wörtern mit Knöpfen in Seiten (oder nach Seiten mit Knöpfen in Wörtern) hat keine Knöpfe, das Freifeld fragt nach',
    $s5e('Wie viele Wörter hat deine Interpretation?', 'seite', 'seite') === 0 && $s5e('Wie viele Seiten hat deine Arbeit?', 'wort', 'wort') === 0
    && eckdaten_seite(['fragen' => [['art' => 'textlaenge', 'frage' => 'Wie viele Wörter hat deine Interpretation?', 'bezug' => 'material',
        'werte' => [['zahl' => '1', 'einheit' => 'seite'], ['zahl' => '2', 'einheit' => 'seite']]]]])['frei'] === 'Wie viele Wörter hat deine Interpretation?');
pruefe('S5-EINHEIT greift nicht: dieselbe Einheit in Frage und Wert, eine Frage ohne Einheit, umrechenbare Einheiten (Tage, Wochen)',
    $s5e('Wie viele Wörter hat deine Interpretation?', 'wort', 'wort') === 2 && $s5e('Wie lang ist deine Interpretation?', 'seite', 'seite') === 2
    && count(eckdaten_knoepfe('bis_test', [['zahl' => '3', 'einheit' => 'tag'], ['zahl' => '1', 'einheit' => 'woche']], 'In wie vielen Tagen ist der Test?')) === 2
    && count(eckdaten_knoepfe('redezeit', [['zahl' => '5', 'einheit' => 'minute'], ['zahl' => '10', 'einheit' => 'minute']], 'Wie viele Stunden dauert es?')) === 2);
$s5m = ['idee' => 'präsentation projekt wetterstation', 'aufgabe' => 'Erstell mir einen Sprechtext zu den Folien meiner Präsentation über die Wetterstation.'];
pruefe('S5-MATERIAL greift: verneint die Person das Material („noch keine fertige Präsentation“), setzt der Server keinen Material-Satz',
    material_satz($s5m + ['vorwissen' => ['Ich habe noch keine fertige Präsentation']]) === ''
    && material_satz(['idee' => 'lernplan aus meinen notizen', 'vorwissen' => ['Ich habe keine Notizen']]) === '');
pruefe('S5-MATERIAL greift nicht: ohne Verneinung oder bei verneintem anderem Material bleibt der Satz',
    material_satz($s5m) === SATZ_MATERIAL && material_satz($s5m + ['vorwissen' => ['Ich habe noch keinen Sprechtext']]) === SATZ_MATERIAL
    && material_satz(['aufgabe' => 'Gib mir Feedback zu meinem Aufsatz.', 'vorwissen' => ['Ich habe keine Notizen']]) === SATZ_MATERIAL);

// Prüfpunkte (Koordinator-Zusatz zu Rang 1): eine Definition von „formal“, keine Füllpunkte
$s5p = ['aufgabe' => 'x', 'wozu' => 'x', 'form' => 'Gib mir 10 Übungen.', 'passt_wenn' => ['Es sind 10 Übungen.']];
pruefe('S5-PRUEFPUNKTE greift: zu wenige Prüfpunkte bei genug Sachen in Stoff und Lage sind ein Befund; Nachfrage und BAUSTEIN_DOPPELT nennen dieselbe Definition von formal',
    zuordnung_passt_knapp($s5p + ['stoff' => ['Brüche kürzen', 'Brüche addieren'], 'lage' => 'Ich verstehe das Kürzen nicht.']) === ['PASST WENN: weniger als ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte']
    && str_contains(BAUSTEIN_DOPPELT, 'nur als gewählter formaler Prüfpunkt und höchstens einer (formal ist ein Prüfpunkt, der ' . PASST_FORMAL . ')')
    && str_contains(zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $s5p + ['stoff' => [], 'lage' => ''], ['PASST WENN: weniger als 3 Prüfpunkte'])[2]['content'], 'Nie einen aus FORM und nie einen formalen (formal ist ein Prüfpunkt, der ' . PASST_FORMAL . ')')
    && str_contains((string)file_get_contents($wurzel . '/prompts/zuordnen.txt'), PASST_FORMAL)
    && str_contains((string)file_get_contents($wurzel . '/prompts/system-prompt.txt'), PASST_FORMAL));
pruefe('S5-PRUEFPUNKTE greift nicht: haben Stoff und Lage zusammen weniger Sachen als die Mindestzahl, bleiben es weniger Punkte ohne Befund',
    zuordnung_passt_knapp($s5p + ['stoff' => ['Brüche kürzen'], 'lage' => 'Ich verstehe das Kürzen nicht.']) === []
    && zuordnung_passt_knapp($s5p + ['stoff' => [], 'lage' => '']) === []);
