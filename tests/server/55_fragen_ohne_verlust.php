<?php
// Fragen ohne Verlust (Entscheidung fragen): vier Fehlerarten aus dem Fragen-Test (32 Fälle, blind bewertet), je an echten Eingaben
// aus den Protokollen der genannten Fälle (erdachte Personen). Einzeln: php tests/lauf_alle.php 55

declare(strict_types=1);

echo "\nFragen ohne Verlust\n";
$weitere55 = defined('ECKDATEN_FRAGE_WEITERE') ? (string)constant('ECKDATEN_FRAGE_WEITERE') : '(Konstante fehlt)';

// ---------- 1. Eckdaten: neben gezielten Fragen immer die offene Frage nach weiteren Zahlen und Terminen ----------
// Fall 39: nur „Wie lange dauert dein Pflichtpraktikum?“; Gehälter, Dienstzeiten und Entfernung nannte die Person nie
$roh55 = ['warum' => 'Dann weiß die KI, wie lange das Praktikum dauert.', 'fragen' => [['art' => 'zeitraum', 'frage' => 'Wie lange dauert dein Pflichtpraktikum?', 'bezug' => 'lage',
    'werte' => [['zahl' => '4', 'einheit' => 'woche'], ['zahl' => '6', 'einheit' => 'woche'], ['zahl' => '8', 'einheit' => 'woche']]]]];
$e55 = eckdaten_seite($roh55);
$frei55 = eckdaten_seite(['fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Folien sollen es sein?', 'bezug' => 'antwort', 'werte' => []]]]);
pruefe('Eckdaten mit gezielter Frage (Fall 39): die offene Frage nach weiteren Zahlen steht als eigene Zeile da; ohne gezielte Frage nur die offene Frage',
    ($e55['weitere'] ?? '') === $weitere55 && count($e55['fragen']) === 1 && ($frei55['weitere'] ?? '') === $weitere55
    && (eckdaten_seite(null)['weitere'] ?? 'x') === '' && eckdaten_seite(null)['titel'] === ECKDATEN_FRAGE_OFFEN, json_encode($e55, JSON_UNESCAPED_UNICODE));
[$bild55] = eckdaten_bildschirm(['weitere' => $weitere55] + $e55);
pruefe('Messlauf: die simulierte Person sieht die Zeile und kann sie wie jede Frage beantworten („A, selbst: …“)',
    str_contains($bild55, $weitere55) && eckdaten_antwort('selbst: 12 wochen, 1100 euro im hotel, 900 euro in wien', eckdaten_bildschirm($e55)[1])['eigen'] === '12 wochen, 1100 euro im hotel, 900 euro in wien', $bild55);
$w55 = ['aufgabe' => 'Wäg für mich ab, ob ich das Pflichtpraktikum im Hotel in Tirol oder bei der Eventagentur in Wien machen soll.', 'klasse' => '3. Klasse HLW',
    'eckdaten' => [], 'eckdaten_eigen' => '12 wochen, 1100 euro im hotel, 900 euro in wien, dienst bis 23 uhr', 'eckdaten_fragen' => [['art' => 'zeitraum', 'frage' => 'Wie lange dauert dein Pflichtpraktikum?', 'bezug' => 'lage']]];
$z55 = zuordnen_eingabe($w55, 'pflichtpraktikum hotel in tirol oder eventagentur in wien was soll ich nehmen');
pruefe('Zuordnung: was dort getippt ist, kommt an, als Antwort auf die gezielte oder die offene Frage',
    eckdaten_eigen_rest($w55) === $w55['eckdaten_eigen'] && str_contains($z55, '„' . $weitere55 . '“') && str_contains($z55, '1100 euro im hotel'), $z55);
$js55 = (string)file_get_contents(__DIR__ . '/../../web/seite/programm/eckdaten.js');
pruefe('Seite: die Zeile steht vor dem Schreibfeld, aus dem Feld des Servers (nicht im Code der Seite)', str_contains($js55, 'f.weitere') && strpos($js55, 'f.weitere') < strpos($js55, 'optSelbst('));

// ---------- 2. Statt der Hilfe-Frage eine Frage nach der Lage, wo die Art des Ergebnisses solche Angaben braucht ----------
// Fall 37 (Mail an die Lehrerin), Fall 49 (Bewerbung): art nachricht, Frage geleert; Fall 36 (Zeitplan zu dritt): Rollen gingen verloren
$s55 = rest_schema('lage');
$lage55 = ['frage' => 'Was muss die KI über deine Lage wissen?', 'betont' => 'Lage', 'warum' => 'Schreib dazu, was genau, etwa „seit Montag krank“.',
    'vorschlaege' => array_map(fn($k) => ['knopf' => $k], ['Ich schreibe meiner Klassenvorständin', 'Die Hausübung war gestern fällig', 'Ich habe eine Arztbestätigung']), 'empfohlen' => false, 'anfang' => 'Ich fange bei null an'];
$nach55 = fn(string $art) => antwort_glaetten(antwort_ergaenzen(['hinweis' => '', 'haengt' => ['art' => $art] + $lage55,
    'wozu' => ['schon' => 'Ich schicke die Mail ab und will die Hausübung ohne Nachteil nachreichen.', 'frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false]], $s55))['haengt'];
$bleibt55 = array_map(fn($a) => $nach55($a)['frage'] !== '' && count($nach55($a)['vorschlaege']) === 3, ['nachricht' => 'nachricht', 'fertiges' => 'fertiges', 'plan' => 'plan']);
$weg55 = array_map(fn($a) => $nach55($a)['frage'] === '' && $nach55($a)['vorschlaege'] === [], ['rueckmeldung' => 'rueckmeldung', 'rechnung' => 'rechnung']);
pruefe('Frage nach der Lage bleibt bei Mail, Bewerbung, Fertigem und Plan; bei Rückmeldung und Rechnung bleibt keine Frage; „von vorn“ nie',
    !in_array(false, $bleibt55, true) && !in_array(false, $weg55, true) , json_encode([$bleibt55, $weg55])); // genau 3 Vorschläge: „von vorn“ kam nicht dazu
$sp55 = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
preg_match_all('/^- (nachricht|fertiges|rueckmeldung|rechnung): (.*)$/mu', $sp55, $m55, PREG_SET_ORDER);
$art55 = array_column(array_map(fn($x) => [$x[1], $x[2]], $m55), 1, 0);
pruefe('Anleitung: bei nachricht und fertiges die Frage nach der Lage, die im Ergebnis vorkommen muss; bei rueckmeldung und rechnung entfällt sie; ein nur allgemein Genanntes ist nicht beantwortet',
    str_contains($art55['nachricht'] ?? '', 'Lage') && !str_contains($art55['nachricht'] ?? '', 'Die Frage entfällt') && str_contains($art55['fertiges'] ?? '', 'Lage')
    && str_contains($art55['rueckmeldung'] ?? '', 'Die Frage entfällt') && str_contains($art55['rechnung'] ?? '', 'Die Frage entfällt')
    && str_contains($sp55, 'nur allgemein') && !str_contains((string)json_encode($s55['properties']['haengt']['description'], JSON_UNESCAPED_UNICODE), 'nachricht, rechnung und fertiges'),
    json_encode($art55, JSON_UNESCAPED_UNICODE));

// ---------- 3a. Was unter den Prompt kommt, fehlt nicht, weder es selbst noch ein Teil oder Wert daraus ----------
$t55 = fn(array $fehlt) => ['aufgabe' => 'Erstell mir eine Gliederung für meinen Praxisbericht.', 'wozu' => 'Ich gebe ihn ab.', 'lage' => '', 'fehlt' => $fehlt,
    'stoff' => [], 'form' => 'Gliedere nach den 4 Punkten der Vorgabe.', 'passt_wenn' => ['Jeder Abschnitt hat Satzanfänge.']];
$hg55 = fn(array $w, array $fehlt) => prompt_absaetze($w + ['klasse' => '2. Klasse land- und forstwirtschaftliche Schule'], $t55($fehlt))['HINTERGRUND'];
$f27 = ['angabe' => 'die Angabe zum Praxisbericht', 'beispiel' => 'angabe', 'idee' => 'ich muss einen praxisbericht über mein praktikum am bauernhof schreiben wie fang ich an'];
$h27 = $hg55($f27, ['Die 4 Punkte der Vorgabe für den Praxisbericht fehlen in diesem Prompt.']);
$h11 = $hg55(['eigener_text' => 'meine Mitschrift', 'idee' => 'mach mir karteikarten aus meiner mitschrift'], ['Der Inhalt meiner Mitschrift fehlt in diesem Prompt.']);
$h50 = $hg55(['eigener_text' => 'mein Python-Programm'], ['Welche Fehlermeldung Python beim Abbruch ausgibt, fehlt in diesem Prompt.']);
$h39 = $hg55(['idee' => 'pflichtpraktikum hotel in tirol oder eventagentur in wien was soll ich nehmen'], ['Wie viel im Monat bezahlt wird, fehlt in diesem Prompt.']);
pruefe('Beigelegtes fehlt nicht (Fall 27 Angabe, Fall 11 Mitschrift, Fall 50 Programm): kein „fehlt“-Satz und kein Annahme-Satz; ohne Beigelegtes (Fall 39) bleibt er',
    !str_contains($h27, 'fehl') && !str_contains($h27, SATZ_FEHLT) && str_contains($h27, 'unter diesem Prompt ein') && !str_contains($h11, 'fehlt in diesem Prompt') && !str_contains($h11, SATZ_FEHLT)
    && !str_contains($h50, SATZ_FEHLT) && str_contains($h39, 'Wie viel im Monat bezahlt wird, fehlt in diesem Prompt. ' . SATZ_FEHLT), json_encode([$h27, $h11, $h50, $h39], JSON_UNESCAPED_UNICODE));
$zt55 = (string)file_get_contents("$wurzel/prompts/zuordnen.txt");
preg_match('/^## fehlt\n(.*?)(?=^## )/msu', $zt55, $zf55);
pruefe('Die KI erfährt den Grundsatz im Feld fehlt und in der Anleitung (Abschnitt „## fehlt“)',
    str_contains(zuordnen_schema()['properties']['fehlt']['description'], 'unter den Prompt') && str_contains($zf55[1] ?? '', 'weder es selbst noch ein Teil oder Wert daraus'), $zf55[1] ?? '');

// ---------- 3b. Der Material-Satz nur, wenn es eigene Arbeit gibt ----------
// Fall 27: „Meine Arbeit füge ich unter diesem Prompt ein“, obwohl nur die Angabe beiliegt; Auslöser war der angetippte Knopf
// „Ich weiß nicht, wie ich meine Arbeit im Stall in Sätze fasse“ (die Arbeit ist dort eine Tätigkeit, kein Schriftstück)
$m27 = $f27 + ['aufgabe' => 'Gliederung für deinen Praxisbericht mit Satzanfängen', 'inhalte' => ['Melken und Stallarbeit', 'Füttern der Tiere', 'Arbeiten mit dem Traktor'],
    'haengt' => ['Ich weiß nicht, wie ich meine Arbeit im Stall in Sätze fasse', 'Ich weiß nicht, wie ich meine eigenen Erlebnisse von den Abläufen des Betriebs trenne', 'Ich fange beim Praxisbericht bei null an']];
pruefe('Material-Satz (Fall 27): „meine Arbeit im Stall“ ist eine Tätigkeit und kein Material; eine Arbeit, an der die KI etwas tut oder aus der sie etwas nimmt, bleibt Material',
    material_satz($m27) === '' && !str_contains($hg55($m27, []), SATZ_MATERIAL) && material_satz(['aufgabe' => 'Gib mir Feedback zu meiner Arbeit.']) === SATZ_MATERIAL
    && material_satz(['idee' => 'mach mir lernkarten aus meiner arbeit']) === SATZ_MATERIAL && material_satz(['haengt' => ['Meine Seminararbeit ist zu lang']]) === SATZ_MATERIAL
    && material_satz(['idee' => 'Mein Sohn ist in der 1. Klasse und tut sich beim Lesen schwer', 'ergaenzung' => 'nur die vorhandene Lesefibel nutzen']) === '');
// Fall 1 (Online-Fassung und Aufzeichnung): „Gib mir Tipps, wie ich mit meinem Sohn zuhause lesen übe.“ galt als Tätigkeit am Vorhandenen (lesen) an
// etwas mit Besitzwort (meinem Sohn); was geübt wird, ist eine Fähigkeit, kein Material
pruefe('Material-Satz (Fall 1): was mit dem Kind geübt wird, ist kein Material; Lesen, Korrigieren oder Zusammenfassen eines eigenen Texts bleibt es',
    material_satz(['aufgabe' => 'Gib mir Tipps, wie ich mit meinem Sohn zuhause lesen übe.']) === '' && material_satz(['aufgabe' => 'Erklär mir, wie ich mit meinem Sohn zu Hause das Lesen übe.']) === ''
    && material_satz(['idee' => 'Wie kann ich mit meiner Tochter lesen üben?']) === '' && material_satz(['aufgabe' => 'Lies meinen Text durch.']) === SATZ_MATERIAL
    && material_satz(['aufgabe' => 'Hilf mir beim Korrigieren meines Aufsatzes.']) === SATZ_MATERIAL && material_satz(['idee' => 'Ich will mit meiner Mitschrift lernen und sie zusammenfassen.']) === SATZ_MATERIAL);

// ---------- 4. Die AUFGABE ist nie enger als der Wunsch; gewählte Angaben werden mitgeprüft ----------
// Fall 31: „SVERWEIS mit WENN“ stand nur in „Halte dich an diese Angaben:“, die Ziel-KIs ließen es 28-mal weg; Fall 5: AUFGABE nur he/she/it
$p31 = prompt_absaetze(['klasse' => '3. Klasse HAK'], ['aufgabe' => 'Erklär mir den SVERWEIS in Excel.', 'wozu' => 'Ich lerne für die Schularbeit.', 'lage' => '',
    'stoff' => ['Suchwert', 'SVERWEIS mit WENN verschachteln'], 'form' => 'Eine Seite.', 'passt_wenn' => ['Die Erklärung sagt, wann FALSCH gilt.']]);
pruefe('Der Prüfsatz nach PASST WENN schließt die Angaben im HINTERGRUND ein (Fall 31)',
    str_contains($p31['HINTERGRUND'], SATZ_ANGABEN . ' Suchwert, SVERWEIS mit WENN verschachteln.') && str_ends_with($p31['PASST WENN'], FIXSATZ_PRUEFEN)
    && str_contains(FIXSATZ_PRUEFEN, 'Angaben im HINTERGRUND') && str_contains(FIXSATZ_PRUEFEN, 'FORM'), $p31['PASST WENN']);
preg_match('/^## aufgabe\n(.*?)(?=^## )/msu', $zt55, $za55);
pruefe('Anleitung der Zuordnung: die aufgabe ist nie enger als Idee und gewählte Inhalte (Fall 5, 31, 33)', str_contains($za55[1] ?? '', 'nie enger als die Idee und die gewählten Inhalte'), $za55[1] ?? '');
