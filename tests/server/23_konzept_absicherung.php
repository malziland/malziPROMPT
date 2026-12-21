<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 23

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/formate.php';
require TESTS . '/hilfen/beispiele/ausformuliert.php';

// ---------- Konzept-Absicherung der Zuordnung (Entscheidung ablauf) ----------
echo "\nKonzept-Absicherung der Zuordnung\n";
$w15 = ['aufgabe' => 'lernkarten und ein quiz', 'wozu' => 'Ich lerne damit für einen Test über Ernährung.',
    'form' => '15 Lernkarten mit Frage und Antwort. Ein Quiz mit 10 Fragen am Ende, Lösungen extra.', 'klasse' => klassenwahl_wert('AHS', 6),
    'hintergrund_satz' => '', 'inhalte' => ['Kohlenhydrate'], 'vorwissen' => [], 'haengt' => [], 'eigener_text' => '',
    'passt_wenn' => ['Das Quiz hat genau 10 Fragen.'], 'beispiel' => ''];
$k15 = 'ernährung lernen ' . implode(' ', zuordnung_eingaben($w15));
$z15 = ['aufgabe' => 'Erstell mir 15 Lernkarten zu Kohlenhydraten sowie ein Quiz dazu.', 'wozu' => 'Ich lerne damit für einen Test über Ernährung.', 'lage' => '',
    'stoff' => ['Kohlenhydrate'], 'form' => 'Erstelle 15 Lernkarten mit Frage und Antwort, damit ich sie gut lernen kann. Am Ende ein Quiz mit 10 Fragen, die Lösungen extra.',
    'passt_wenn' => ['Das Quiz hat genau 10 Fragen.', 'Jede Lernkarte hat eine Frage und eine Antwort.', 'Die Lernkarten behandeln Kohlenhydrate.']];
$e = zuordnung_ablauf($w15, 'ernährung lernen', $k15, $fake([$z15]), microtime(true) + 30);
$t15 = prompt_zerlegen($e['prompt']);
pruefe('N3 (Entscheidung eckdaten-und-form): Der Server schreibt keinen Satz der KI um: Menge in der AUFGABE und Zweck in FORM bleiben, wie die KI sie schrieb; die Menge ist ein Befund mit Nachfrage, der Zweck nur ein Vermerk',
    $e['fassung'] === 'zuordnung1' && $t15['AUFGABE'] === $z15['aufgabe'] && $t15['FORM'] === $z15['form'] && $e['maengel'] === ['AUFGABE: Menge gehört in FORM („15 Lernkarten“)']
    && !isset($e['schritte'][0]['konzept_geordnet']) && !function_exists('zuordnung_konzept')
    && konzept_maengel($e['prompt']) === ['Konzept: AUFGABE: Menge gehört in FORM (15 Lernkarten)', 'Konzept: FORM: Zweck gehört in WOZU (damit ich sie gut lernen kann)'],
    json_encode($e, JSON_UNESCAPED_UNICODE));
$e = zuordnung_ablauf($w15, 'ernährung lernen', $k15, $fake([['aufgabe' => 'Erstell mir 15 Lernkarten zu Kohlenhydraten sowie ein kurzes Quiz mit 10 Fragen.',
    'form' => 'Jede Lernkarte hat die Frage vorne und die Antwort hinten. Die Lösungen des Quiz stehen extra am Ende.'] + $z15]), microtime(true) + 30);
pruefe('N3 (Entscheidung eckdaten-und-form): fehlt die Menge in FORM, entsteht kein „Gib mir …“-Satz und die AUFGABE wird nicht zerschnitten',
    !str_contains($e['prompt'], 'Gib mir') && str_contains($e['prompt'], 'AUFGABE: Erstell mir 15 Lernkarten zu Kohlenhydraten sowie ein kurzes Quiz mit 10 Fragen.'), json_encode($e, JSON_UNESCAPED_UNICODE));
$ko = konzept_ordnen(['aufgabe' => 'Erstell mir 10 Textaufgaben zum Prozentrechnen aus dem Alltag. Gib die Lösungen getrennt aus.', 'form' => 'Erstelle genau 10 Textaufgaben.'])[0];
$ko1 = konzept_ordnen(['aufgabe' => 'Gib die Lösungen getrennt aus.', 'form' => 'Erstelle genau 10 Textaufgaben.'])[0];
pruefe('Konzept (Entscheidung ablauf): bliebe vom Satz nur ein Rest ohne Inhalt („Gib aus.“), wandert der ganze Satz; ist er der einzige der AUFGABE, gar nichts (nur noch für die zusammengesetzte Fassung)',
    $ko['aufgabe'] === 'Erstell mir Textaufgaben zum Prozentrechnen aus dem Alltag.' && $ko['form'] === 'Erstelle genau 10 Textaufgaben. Gib die Lösungen getrennt aus.'
    && $ko1['aufgabe'] === 'Gib die Lösungen getrennt aus.', json_encode([$ko, $ko1], JSON_UNESCAPED_UNICODE));

// ---------- Stichprobe Satz 10: erfundenes Fach, Füllsätze in FORM (Entscheidung ablauf) ----------
echo "\nErfundenes Fach, Füllsätze in FORM\n";
$sf = fn(string $t, string $e) => schulfach_erfunden($t, $e);
pruefe('Fach: ein Schulfach, das in keiner Eingabe steht, ist erfunden; Wortfamilie, Kürzel und Tippfehler belegen es',
    $sf('Ich lerne damit für den Test in Biologie.', 'ernährung kohlenhydrate lernen') === ['Biologie']
    && $sf('Ich lerne damit für den Test in Biologie.', 'bio test') === [] && $sf('Ich lerne für den Bio-Test.', 'zellen') === ['Bio']
    && $sf('Ich übe für die Mathe-Schularbeit.', 'brüche') === ['Mathe'] && $sf('Ich übe für Mathematik.', 'mathe sa') === []
    && $sf('Ein Referat für Geschichte.', 'refferat industrialiesierung gechichte') === [] && $sf('Für den Geschichtsunterricht.', 'industrialisierung') === ['Geschichtsunterricht']
    && $sf('Ich lerne für die Englisch-Schularbeit.', 'past perfect') === ['Englisch-Schularbeit'],
    json_encode([$sf('Ich lerne für den Bio-Test.', 'zellen'), $sf('Für den Geschichtsunterricht.', 'industrialisierung')], JSON_UNESCAPED_UNICODE));
pruefe('Fach: gewöhnliche Wörter sind kein Fach („eine Geschichte“, „auf Deutsch“, „Bio-Qualität“, „Kunststoff“); „Englisch“ als Sprache nur getippt',
    $sf('Schreib eine Geschichte auf Deutsch. Lebensmittel in Bio-Qualität, Kunststoff, Musiksaal, Biografie.', 'märchen') === []
    && $sf('Halte die Präsentation auf Englisch.', 'präsentation englisch') === [] && $sf('Ich brauche das für den Deutschunterricht.', 'deutsch märchen') === []
    && $sf('Ich brauche das für Englisch.', 'präsentation') === ['Englisch']);
$zfb = ['wozu' => 'Ich lerne damit für den Test in Biologie.'] + $zf;
$mf = fn(array $z, array $w, string $k) => zuordnung_maengel((array)zuordnung_glaetten($z, $w), $w, $k);
$e1 = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfb, $zfb]), microtime(true) + 30);
$e2 = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfb, $zf]), microtime(true) + 30);
$zfc = ['wozu' => 'Ich lerne Biologie damit für den Test.'] + $zf;
$e1c = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfc, $zfc]), microtime(true) + 30);
$zfs = ['lage' => 'Es geht um Kohlenhydrate. In Biologie lernen wir gerade Zucker.'] + $zf;
$e1s = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfs, $zfs]), microtime(true) + 30);
pruefe('Fach in der Zuordnung: erfunden ist hart; der Server streicht kein Wort mitten im Satz, nur einen ganzen Satz mit dem Fach, wenn der Baustein ohne ihn nicht leer wird (Entscheidung eckdaten-und-form), sonst zweiter Versuch, dann gilt die Zuordnung mit Befund (Entscheidung ablauf); getippt kein Mangel',
    $mf($zf, $wf, $kf) === [] && $mf($zfb, $wf, $kf) === ['Fach dazugekommen („Biologie“)'] && zuordnung_hart($mf($zfb, $wf, $kf)) === ['Fach dazugekommen („Biologie“)']
    && $mf($zfb, ['idee' => 'bio ernährung'] + $wf, $kf . ' bio') === []
    && $e1['fassung'] === 'zuordnung1' && str_contains($e1['prompt'], 'WOZU: Ich lerne damit für den Test in Biologie.') && $e1['maengel'] === ['Fach dazugekommen („Biologie“)']
    && $e2['fassung'] === 'zuordnung2' && $e2['maengel'] === []
    && $e1s['maengel'] === [] && !str_contains($e1s['prompt'], 'Biologie') && str_contains($e1s['prompt'], 'Es geht um Kohlenhydrate.')
    && $e1c['fassung'] === 'zuordnung1' && $e1c['maengel'] === ['Fach dazugekommen („Biologie“)']
    && str_contains(zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $zfb, ['Fach dazugekommen („Biologie“)'])[2]['content'], 'nenn kein anderes'),
    json_encode([$mf($zfb, $wf, $kf), $e1['fassung'], $e2['fassung'], $e2['maengel'], $e1c['fassung']], JSON_UNESCAPED_UNICODE));
pruefe('Fach im hintergrund_satz der ersten Anfrage: erfunden verwirft den Satz, getippt bleibt er',
    antwort_absichern($ha('Es geht um Kohlenhydrate in Biologie.'), $hs, 'ernährung kohlenhydrate lernen')['hintergrund_satz'] === ''
    && antwort_absichern($ha('Es geht um Kohlenhydrate in Biologie.'), $hs, 'bio kohlenhydrate')['hintergrund_satz'] === 'Es geht um Kohlenhydrate in Biologie.');
$zfl = ['form' => $zf['form'] . ' Die Antwort soll die Lernkarten enthalten. Halte alles übersichtlich.'] + $zf;
$e3 = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfl, $zf]), microtime(true) + 30);
$e4 = zuordnung_ablauf($wf, 'ernährung kohlenhydrate lernen', $kf, $fake([$zfl]), microtime(true) + 30);
pruefe('FORM: ein Satz ohne neue Festlegung ist Befund (nie hart, der Server streicht den Satz); ein Stilwort in einem Satz mit Festlegung nicht (Entscheidung ablauf)',
    zuordnung_form_leer($zf) === []
    && zuordnung_form_leer($zfl) === ['FORM: Satz ohne neue Festlegung („Antwort Lernkarten enthalten“)', 'FORM: Satz ohne neue Festlegung („Halte alles übersichtlich“)']
    && zuordnung_form_leer(['form' => 'Gib mir zu jeder Idee kurze Stichpunkte. Die Antwort soll die Stichpunkte umfassen.'] + $zf) === ['FORM: Satz ohne neue Festlegung („Antwort Stichpunkte umfassen“)']
    && zuordnung_form_leer(['form' => 'Erklär jeden Teil mit einer kurzen Erklärung und einem Codebeispiel. Gib danach 6 Übungen mit Lösungen. Die Antwort soll die Erklärung, die Beispiele und die Übungen mit Lösungen enthalten.'] + $zf)
        === ['FORM: Satz ohne neue Festlegung („Antwort Erklärung Beispiele Übungen Lösungen enthalten“)']
    && zuordnung_form_leer(['form' => 'Erstelle 15 Lernkarten mit je einer Frage und einer klaren Antwort.'] + $zf) === []
    && zuordnung_hart(zuordnung_form_leer($zfl)) === [] && $e3['fassung'] === 'zuordnung1' && $e3['maengel'] === [] && count($e3['schritte']) === 1
    && $e4['fassung'] === 'zuordnung1' && $e4['maengel'] === [] && str_contains($e4['prompt'], 'FORM: ' . $zf['form'] . "\n"),
    json_encode([zuordnung_form_leer($zfl), $e3['fassung'], $e3['maengel'], $e4['fassung']], JSON_UNESCAPED_UNICODE));
pruefe('Zuordnen-Prompt: jeder Satz in form legt etwas Neues fest, keine leeren Stilwörter',
    str_contains((string)file_get_contents($wurzel . '/prompts/zuordnen.txt'), 'Jeder Satz in form legt etwas Neues fest'));
