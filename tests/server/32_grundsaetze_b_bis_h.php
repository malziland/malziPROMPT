<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 32

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Grundsätze B, D, E, F, G (Entscheidung eckdaten-und-form) ----------
// Je Grundsatz ein Fall, der greifen muss, und einer, der nicht greifen darf. Erfundene Sätze.
echo "\nGrundsätze B, D, E, F, G\n";
// B: Jede Angabe hat genau einen Ort im Prompt
$b_stoff = $gb($gz(['aufgabe' => 'Erstell mir einen Lernzettel über den Aufbau eines Vulkans und die Arten von Ausbrüchen.']), $gw());
pruefe('B greift: der Stoff steht ganz in der AUFGABE, die Lage sagt dasselbe wie WOZU; beides ist ein Befund mit Nachfrage, der Server streicht nichts',
    preg_grep('/^AUFGABE: Angabe steht schon|^HINTERGRUND: Angabe steht schon in AUFGABE/u', $b_stoff) !== [] && preg_grep('/^HINTERGRUND: Angabe steht schon in WOZU/u', $b_lage) !== []
    && zuordnung_nachfragen(preg_grep('/steht schon in/u', $b_stoff)) !== [] && zuordnung_nachfragen(preg_grep('/steht schon in/u', $b_lage)) !== []
    && str_contains(zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $gz(), $b_lage)[2]['content'], 'Jede Angabe hat genau einen Ort'),
    json_encode([$b_stoff, $b_lage], JSON_UNESCAPED_UNICODE));
$b_genau = $gb($gz(['stoff' => ['Aufbau eines Vulkans', 'Arten von Ausbrüchen', 'Folgen für Menschen'], 'aufgabe' => 'Erstell mir einen Lernzettel über den Aufbau eines Vulkans und die Arten von Ausbrüchen.']),
    $gw(['inhalte' => ['Aufbau eines Vulkans', 'Arten von Ausbrüchen', 'Folgen für Menschen']]));
$b_kenne = $gb($gz(['lage' => 'Den Aufbau eines Vulkans kenne ich schon.']), $gw(['vorwissen' => ['Den Aufbau eines Vulkans kenne ich schon']]));
$b_passt = $gb($gz(['passt_wenn' => ['Der Lernzettel erklärt den Aufbau eines Vulkans.', 'Der Lernzettel erklärt die Arten von Ausbrüchen.']]), $gw());
pruefe('B greift nicht: ein Stoff, der genauer ist als die AUFGABE, die Lage gegen den Stoff („kenne ich schon“), PASST WENN gegen Stoff (doppelt erlaubt)',
    preg_grep('/steht schon in|an zwei Orten/u', [...$b_genau, ...$b_kenne, ...$b_passt]) === [], json_encode([$b_genau, $b_kenne, $b_passt], JSON_UNESCAPED_UNICODE));
$b_menge = $gb($gz(['aufgabe' => 'Erstell mir 10 Quizfragen über Vulkane.', 'form' => 'Gib mir 10 Quizfragen mit kurzen Antworten.']), $gw(['form' => '10 Quizfragen mit kurzen Antworten.']));
$b_ohne = $gb($gz(['aufgabe' => 'Erklär mir die Vulkane.']), $gw(['aufgabe' => 'Erklär mir die Vulkane.']));
pruefe('B greift: eine Menge in der AUFGABE gehört in FORM und löst die Nachfrage aus; greift nicht bei einer AUFGABE ohne Formangabe',
    preg_grep('/^AUFGABE: .* gehört in FORM/u', $b_menge) !== [] && zuordnung_nachfragen(preg_grep('/gehört in FORM/u', $b_menge)) !== []
    && preg_grep('/gehört in FORM/u', $b_ohne) === [], json_encode([$b_menge, $b_ohne], JSON_UNESCAPED_UNICODE));
// D: Eine Frage gilt als beantwortet, sobald irgendein Schritt ihren Wert festlegt
$d_f = ['eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Folien sollen es sein?', 'bezug' => 'antwort'], ['art' => 'redezeit', 'frage' => 'Wie lange dauert die Präsentation?', 'bezug' => 'antwort']]];
pruefe('D greift: der Umfang „8 bis 10 Folien“ und „10 Minuten“ in FORM beantworten die Eckdaten-Fragen zur Antwort, ERST FRAGEN fragt sie nicht',
    offene_fragen(['form' => '8 bis 10 Folien. Die Präsentation dauert 10 Minuten.'] + $d_f) === []
    && offene_fragen(['form' => '8 bis 10 Folien.'] + $d_f) === ['Wie lange dauert die Präsentation?']);
pruefe('D greift nicht: eine Zahl ohne die gefragte Sache („3 Teile“), ein Wert in einem Schritt zur Lage für eine Frage zur Antwort, PASST WENN',
    offene_fragen(['form' => 'Teil die Präsentation in 3 Teile.'] + $d_f) === ['Wie viele Folien sollen es sein?', 'Wie lange dauert die Präsentation?']
    && offene_fragen(['vorwissen' => ['Ich habe schon 10 Folien gemacht'], 'hintergrund_satz' => 'Ich habe 10 Minuten Pause.'] + $d_f) === ['Wie viele Folien sollen es sein?', 'Wie lange dauert die Präsentation?']
    && offene_fragen(['passt_wenn' => ['Es sind 10 Folien.']] + $d_f) === ['Wie viele Folien sollen es sein?', 'Wie lange dauert die Präsentation?']);
// E: Ein fester Satz ist für sich verständlich und steht neben seinem Bezug; worauf eine Rückmeldung achtet, ist kein Eckdatum
pruefe('E greift: worauf eine Rückmeldung achtet, ist keine Art mehr (die FORM-Vorschläge sagen es), eine gelieferte Frage dazu entfällt; der System-Prompt nennt die Art nicht',
    !isset(ECKDATEN_ARTEN['worauf_achten']) && eckdaten_fragen(['eckdaten_fragen' => [['art' => 'worauf_achten', 'frage' => 'Worauf soll ich achten?']]]) === []
    && !str_contains($sp20, 'worauf_achten') && str_contains($sp20, 'sagt ein Vorschlag, worauf sie achtet'));
pruefe('E greift nicht: Fakten der Lage ohne Zahl bleiben Knöpfe mit eigenem Satz, Größen mit Zahl bleiben Arten',
    isset(ECKDATEN_ARTEN['wer_praesentiert']['knoepfe'], ECKDATEN_ARTEN['versand']['knoepfe'], ECKDATEN_ARTEN['redezeit']['einheiten'])
    && ECKDATEN_ARTEN['wer_praesentiert']['bezug'] === ['lage']);
// F: Der Server streicht nur ganze Sätze, und nur, wenn kein anderer Satz auf den gestrichenen verweist
pruefe('F greift: ein Satz, auf den der nächste verweist („Dabei …“, „Diese …“), darf nicht weg; ohne Verweis darf er weg, der letzte Satz auch',
    !satz_streichbar(['Erklär zuerst die Regel.', 'Dabei nutzt du ein Beispiel.'], 0) && !satz_streichbar(['Erklär zuerst die Regel.', 'Diese Regel gilt immer.'], 0)
    && satz_streichbar(['Erklär zuerst die Regel.', 'Gib mir dann 5 Aufgaben.', 'Schreib die Lösungen ans Ende.'], 1) && satz_streichbar(['Erklär zuerst die Regel.', 'Dabei nutzt du ein Beispiel.'], 1));
pruefe('F greift nicht: ein Satz ohne Verweis am Anfang verweist nicht („Die Regel …“, „Gib mir …“)', !satz_verweist('Die Regel gilt immer.') && !satz_verweist('Gib mir 5 Aufgaben.')
    && satz_verweist('Damit übst du das Kürzen.') && satz_verweist('Außerdem brauche ich Lösungen.'));
// G: eine weggefallene Verneinung über die Person, die die Lage mit anderem Wort sagt, ist nur ein Befund
$wg2 = ['aufgabe' => 'Erstell mir 10 Übungen zu Brüchen.', 'wozu' => 'Ich lerne damit für die Schularbeit.', 'form' => 'Ohne Lösungen.', 'klasse' => klassenwahl_wert('AHS', 5),
    'hintergrund_satz' => 'Ich kann noch keine Gleichungen umformen.', 'inhalte' => ['Brüche kürzen', 'Brüche addieren'], 'eigener_text' => '', 'passt_wenn' => ['Es sind 10 Übungen'], 'beispiel' => ''];
$kg2 = 'mathe brüche ' . implode(' ', zuordnung_eingaben($wg2));
$zg2 = ['aufgabe' => 'Erstell mir Übungen zu Brüchen.', 'wozu' => 'Ich lerne damit für die Schularbeit.', 'lage' => 'Ich kann noch keine Gleichungen umformen.',
    'stoff' => ['Brüche kürzen', 'Brüche addieren'], 'form' => 'Gib mir 10 Übungen, keine Lösungen.', 'passt_wenn' => ['Es sind 10 Übungen.']];
$mg2 = fn(array $x) => zuordnung_maengel((array)zuordnung_glaetten($x + $zg2, $wg2), $wg2, $kg2);
$g_anders = $mg2(['lage' => 'Beim Umformen von Gleichungen bin ich noch unsicher.']);
pruefe('G greift: „Ich kann noch keine Gleichungen umformen“ in der Lage mit anderem Wort gesagt („unsicher“) ist ein Befund ohne zweiten Versuch, nicht hart',
    $g_anders === ['Verneinung über die Person anders gesagt („Gleichungen“)'] && zuordnung_nachfragen($g_anders) === [] && zuordnung_hart($g_anders) === [], json_encode($g_anders, JSON_UNESCAPED_UNICODE));
pruefe('G greift nicht: derselbe Satz ohne Verneinung ist gedreht (hart, Nachfrage); „ohne Lösungen“ in FORM umgangen bleibt hart',
    zuordnung_hart($mg2(['lage' => 'Ich kann noch Gleichungen umformen.'])) === ['„nicht/kein/ohne“ weggefallen']
    && zuordnung_nachfragen($mg2(['lage' => 'Ich kann noch Gleichungen umformen.'])) !== []
    && preg_grep('/umgangen/u', zuordnung_hart($mg2(['form' => 'Gib mir 10 Übungen mit Lösungen.']))) !== [],
    json_encode([$mg2(['lage' => 'Ich kann noch Gleichungen umformen.']), $mg2(['form' => 'Gib mir 10 Übungen mit Lösungen.'])], JSON_UNESCAPED_UNICODE));

// H: Nachfragen nur bei echten Mängeln (Nachspiel Satz 20, r1): Grenzen nach ihrer Bedeutung, Spannen als eine Menge
pruefe('H1 greift: eine Mindestgrenze von eins bei einer gezählten Sache ist keine Grenze („mindestens ein Beispiel“ = „ein Beispiel“, „mindestens eine Quelle“)',
    $mh(['passt_wenn' => ['Zu jedem Fachbegriff gibt es mindestens ein Beispiel.']]) === [] && grenz_treffer('Mindestens eine Quelle angeben.') === []
    && grenz_treffer('Jede Aufgabe behandelt mindestens eines der Themen.') === [], json_encode($mh(['passt_wenn' => ['Zu jedem Fachbegriff gibt es mindestens ein Beispiel.']]), JSON_UNESCAPED_UNICODE));
pruefe('H1 greift nicht: „mindestens 3“ ist neu, eine verlorene Mindestgrenze über eins fehlt, „nur ein“ und „höchstens eine“ bleiben Grenzen',
    in_array('„mindestens“ dazugekommen', $mh(['passt_wenn' => ['Zu jedem Fachbegriff gibt es mindestens 3 Beispiele.']]), true)
    && $mh(['form' => 'Jede Folie hat einen Titel. Gib mir 8 Prüfpunkte.'], ['form' => 'Jede Folie hat einen Titel. Es gibt mindestens 8 Prüfpunkte.']) === ['„mindestens“ weggefallen']
    && array_column(grenz_treffer('Gib mir nur ein Beispiel auf höchstens einer Seite.'), 'art') === ['nur', 'höchstens'],
    json_encode([$mh(['passt_wenn' => ['Zu jedem Fachbegriff gibt es mindestens 3 Beispiele.']]), $mh(['form' => 'Jede Folie hat einen Titel. Gib mir 8 Prüfpunkte.'], ['form' => 'Jede Folie hat einen Titel. Es gibt mindestens 8 Prüfpunkte.'])], JSON_UNESCAPED_UNICODE));
pruefe('H2 greift: eine Spanne ist eine Menge („3 bis 5 Sätze pro Folie“ = „jede Folie in 3 bis 5 Sätzen“); legt die Person sie auf einen Wert fest, fehlt ihre andere Zahl nicht',
    zahl_spannen('zwischen 250 und 300 Wörtern')[0]['von'] === '250' && zahl_spannen('Typ 1, 2 und 3') === []
    && $mh(['form' => 'Erklär jede Folie in 3 bis 5 Sätzen.'], ['form' => 'Mit 3 bis 5 Sätzen pro Folie.']) === []
    && $mh(['form' => 'Erstelle 8 Folien mit Titel.'], ['form' => '8 bis 10 Folien mit Titel.', 'eckdaten_eigen' => '8', 'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Folien brauchst du?', 'bezug' => 'antwort']]]) === []
    && $mh(['form' => 'Erstelle 5 Folien mit Titel.'], ['form' => 'Die Präsentation hat 5 bis 7 Folien mit Titel. Am Ende sind es 5 Folien.']) === [],
    json_encode($mh(['form' => 'Erstelle 8 Folien mit Titel.'], ['form' => '8 bis 10 Folien mit Titel.', 'eckdaten_eigen' => '8', 'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Folien brauchst du?', 'bezug' => 'antwort']]]), JSON_UNESCAPED_UNICODE));
pruefe('H2 greift nicht: eine neue Verteilung bleibt neu; eine Spanne, die die KI selbst verengt oder die eine Antwort auf eine andere Frage verengt, verliert ihre Zahl',
    $mh(['form' => 'Gib mir je 5 Folien zu jedem Inhalt.'], ['form' => 'Gib mir 5 Folien.']) === ['„je/pro/jede“ dazugekommen']
    && $mh(['form' => 'Erstelle 8 Folien mit Titel.'], ['form' => '8 bis 10 Folien mit Titel.']) === ['Zahl weggefallen (10)']
    && $mh(['form' => 'Erstelle 8 Folien mit Titel.'], ['form' => '8 bis 10 Folien mit Titel.', 'eckdaten_eigen' => '8', 'eckdaten_fragen' => [['art' => 'redezeit', 'frage' => 'Wie lange dauert deine Präsentation?', 'bezug' => 'antwort']]]) === ['Zahl weggefallen (10)'],
    json_encode($mh(['form' => 'Erstelle 8 Folien mit Titel.'], ['form' => '8 bis 10 Folien mit Titel.', 'eckdaten_eigen' => '8', 'eckdaten_fragen' => [['art' => 'redezeit', 'frage' => 'Wie lange dauert deine Präsentation?', 'bezug' => 'antwort']]]), JSON_UNESCAPED_UNICODE));
pruefe('H3 greift: eine Mengengrenze ist ihre Bedeutung, auch als Anfang einer Zusammensetzung („max 450 €“ = „Maximalbudget von 450 €“)',
    $mh(['stoff' => ['Ausbruchsarten', 'Lavaströme', 'Maximalbudget von 450 €']], ['inhalte' => ['Ausbruchsarten', 'Lavaströme', 'max 450 €']]) === []
    && array_column(grenz_treffer('Die Mindestlänge ist 2 Seiten.'), 'art') === ['mindestens']);
pruefe('H3 greift nicht: ohne Grenzwort ist die Grenze weg; eine Zusammensetzung ohne Vorlage ist neu',
    $mh(['stoff' => ['Ausbruchsarten', 'Lavaströme', 'Budget von 450 €']], ['inhalte' => ['Ausbruchsarten', 'Lavaströme', 'max 450 €']]) === ['„höchstens“ weggefallen']
    && $mh(['form' => 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel. Die Maximaldauer ist 5 Minuten.'], ['form' => 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel. Es dauert 5 Minuten.']) === ['„höchstens“ dazugekommen'],
    json_encode($mh(['form' => 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel. Die Maximaldauer ist 5 Minuten.'], ['form' => 'Jede Folie hat einen Titel. Zu jedem Fachbegriff gibt es ein Beispiel. Es dauert 5 Minuten.']), JSON_UNESCAPED_UNICODE));
pruefe('H4 greift: eine Verneinung über die Person ohne eigenes Inhaltswort („…, aber nicht alles“) ist mit ihrem ganzen Satz gedeckt',
    $mh(['lage' => 'Ich kenne die Vulkane Europas, aber nicht jeden Namen.'], ['vorwissen' => ['Ich kenne die Vulkane Europas, aber nicht alle']]) === []);
pruefe('H4 greift nicht: eine Verneinung über die Person in einem anderen Satz bleibt ohne Vorlage',
    preg_grep('/Verneinung ohne Vorlage|„nicht\/kein\/ohne“ dazugekommen/u', $mh(['lage' => 'Ich kenne die Vulkane Europas, aber nicht jeden Namen. Lavaströme finde ich nicht spannend.'], ['vorwissen' => ['Ich kenne die Vulkane Europas, aber nicht alle']])) !== []);
pruefe('H5 greift: ein Fürwort ist nie die Sache einer Grenze („ohne jemanden bloßzustellen“: „bloßzustellen“)',
    array_column(grenz_treffer('Die Rede kommt ohne jemanden bloßzustellen aus.'), 'sache') === ['bloßz']
    && $mh(['lage' => 'Ich will die Lehrer erwähnen, ohne jemanden bloßzustellen.'], ['hintergrund_satz' => 'Ich will die Lehrer erwähnen, ohne wen bloßzustellen.']) === []);
pruefe('H5 greift nicht: eine andere Sache nach dem Fürwort bleibt ohne Vorlage',
    preg_grep('/Verneinung ohne Vorlage/u', $mh(['lage' => 'Ich will die Lehrer erwähnen, ohne jemanden zu langweilen.'], ['hintergrund_satz' => 'Ich will die Lehrer erwähnen, ohne wen bloßzustellen.'])) !== []);
pruefe('H6: der Zuordnungs-Prompt verlangt Verweis statt Wiederholung, eine kurze AUFGABE ohne Inhalte und Mengen, beim WOZU den Anlass statt einer Wiederholung (ohne Erfinden) und Weglassen statt Verbot',
    str_contains($zu20, 'ein Verweis ist nie ein eigener Satz') && str_contains($zu20, "## aufgabe\nEin Satz mit Tätigkeit und Gegenstand, sonst nichts")
    && str_contains($zu20, 'Nennt eine Eingabe einen Anlass, schreibst du ihn als wozu') && str_contains($zu20, 'Einen Zweck erfindest du nicht.') && str_contains($zu20, 'Was nicht hineinkommt, lässt du weg, statt es zu verbieten')
    && !str_contains($zu20, 'nie Erklärungen, Übungen oder Lösungen'));
