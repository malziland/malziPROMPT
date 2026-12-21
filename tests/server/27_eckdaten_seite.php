<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 27

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/eckdaten.php';

$afl = aufgabe_fakten(schein_start('lernen'));
$fl = $afl['aufgabe']; $v0 = $fl['vorschlaege'][0];
$tipp_l = ['wert' => $v0['satz'], 'zeig' => $v0['knopf'], 'nr' => 0]; // Antippen: waehlen() der Seite übernimmt den Satz unverändert, Kennung 0
$nummer_l = eingabe_lokal('aufgabe', $fl, '1', false); $nummer_p = eingabe_lokal('aufgabe', $fl, '1.', false);
$deut_l = deutung_anwenden('aufgabe', $fl, ['wahl' => [1], 'zusatz' => '', 'zurueck' => [], 'frage' => false], false, [], 'AUFGABE');
$seite_w = (string)file_get_contents("$paket/index.html");
pruefe('Kennung statt Text: Wahl per Nummer („1“, „1.“) und per Deutung liefert dieselbe Lücke und Eckdaten wie Antippen, auch ohne Schlusspunkt; eigener Text keine',
    !preg_match('/[.!?]$/u', $v0['satz']) && $nummer_l['wert'] === $tipp_l['wert'] && $nummer_l['nr'] === 0 && $nummer_p['nr'] === 0 && ($deut_l['nr'] ?? null) === 0
    && aufgabe_fakt($afl, $nummer_l['nr'], 'luecke') === $v0['luecke'] && aufgabe_fakt($afl, $nummer_l['nr'], 'eckdaten') === $v0['eckdaten']
    && $v0['luecke'] !== null && $v0['eckdaten'] !== null && aufgabe_fakt($afl, $deut_l['nr'], 'eckdaten') === aufgabe_fakt($afl, $tipp_l['nr'], 'eckdaten')
    && array_key_exists('nr', $e12 = eingabe_lokal('aufgabe', $fl, '1 und 2', false)) && $e12['nr'] === null
    && array_key_exists('nr', $eig = eingabe_muster($fl, 'eine eigene aufgabe', false, null)) && $eig['nr'] === null
    && aufgabe_fakt($afl, null, 'eckdaten') === null
    // die Seite: eine Nummer wählt wie Antippen (waehlen(), Satz unverändert), aufgabeNr ist der Index dieses Satzes
    && str_contains($seite_w, 'if(v.length===1) return waehlen(sch,v[0]);') && str_contains($seite_w, "function waehlen(sch,x){weiter(sch,x.satz,x.knopf,'')}")
    && str_contains($seite_w, "findIndex(x=>x.satz===wert);s.aufgabeNr=i"),
    json_encode([$nummer_l, $deut_l], JSON_UNESCAPED_UNICODE));
// Prompt: die Sätze der Eckdaten setzt der Server unverändert an den Anfang von FORM; das Stichwort hängt an der AUFGABE
$we = ['aufgabe' => 'Erstell mir Folien über London.', 'wozu' => 'Ich halte damit ein Referat.', 'form' => 'Pro Folie drei Stichpunkte.', 'klasse' => TEST_KLASSE,
    'inhalte' => ['Big Ben'], 'passt_wenn' => ['Jede Folie hat ein Bild.'], 'hintergrund_satz' => '', 'eigener_text' => '', 'vorwissen' => [], 'haengt' => [], 'beispiel' => ''];
$w5 = ['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute'];
$wa = ['art' => 'wer_praesentiert', 'knopf' => 'allein'];
pruefe('Eckdaten-Sätze: je Art einmal, in der Reihenfolge der Seite, ungültige fallen weg',
    eckdaten_saetze(['eckdaten' => [$w5, $wa]]) === ['Die Präsentation dauert 5 Minuten.', 'Ich halte die Präsentation allein.']
    && eckdaten_saetze(['eckdaten' => [$w5, ['zahl' => '9'] + $w5]]) === ['Die Präsentation dauert 5 Minuten.']
    && eckdaten_saetze(['eckdaten' => ['Die Präsentation dauert 5 Minuten.', ['art' => 'x']]]) === [] && eckdaten_saetze([]) === []);
// eine Quelle: jeder Satz jeder Art ist ein ganzer Satz mit Aussage und steht im Baustein seines Zwecks, ohne Ausnahme in der Konzept-Prüfung (G4)
$eck_fehler = [];
foreach (ECKDATEN_ARTEN as $art => $a) {
    $werte = isset($a['knoepfe']) ? array_map(fn($k) => ['art' => $art, 'knopf' => $k], array_keys($a['knoepfe']))
        : (!empty($a['sache']) ? [['art' => $art, 'zahl' => '1', 'einheit' => 'Folie'], ['art' => $art, 'zahl' => '5', 'einheit' => 'Folien']]
        : array_merge(...array_map(fn($e) => [['art' => $art, 'zahl' => '1', 'einheit' => $e], ['art' => $art, 'zahl' => '5', 'einheit' => $e]], array_keys($a['einheiten']))));
    // jeder Bezug der Art (Entscheidung eckdaten-und-form, N1): der Baustein folgt aus dem Bezug
    $werte = array_merge(...array_map(fn($w) => array_map(fn($b) => $w + ['bezug' => $b], $a['bezug']), $werte));
    foreach ($werte as $w) {
        $s = (string)eckdaten_satz($w);
        $p = prompt_bauen(['eckdaten' => [$w], 'eckdaten_fragen' => [['art' => $art, 'frage' => 'Wie viele Folien?', 'bezug' => $w['bezug']]]] + $we);
        $ort = eckdaten_baustein($w) === 'form' ? "FORM: $s " : "(5. Klasse AHS). $s "; // HINTERGRUND: nach Klasse und Lage, vor den Angaben
        if (eingabe_ohne_aussage($s) || satz($s) !== $s || !str_contains($p, $ort) || substr_count($p, $s) !== 1 || konzept_maengel($p) !== []) {
            $eck_fehler[] = "„{$s}“: " . implode('; ', konzept_maengel($p));
        }
    }
}
pruefe('Eckdaten-Sätze (G4): jeder ist ein ganzer Satz, steht genau einmal im Baustein seines Zwecks und ist dort kein Konzept-Mangel; jede Art hat einen Baustein', $eck_fehler === []
    && array_filter(ECKDATEN_ARTEN, fn($a) => ($a['bezug'] ?? []) === [] || array_diff($a['bezug'], array_keys(ECKDATEN_BEZUG)) !== []
        || !isset($a['knoepfe']) && array_diff($a['bezug'], array_keys($a['satz'])) !== []) === []
    && konzept_maengel(['FORM' => 'Ich habe pro Tag 30 Minuten Zeit dafür.'] + prompt_zerlegen(prompt_bauen($we))) !== [], implode(' | ', $eck_fehler));
$pe = prompt_teile(['eckdaten' => [$w5, $wa]] + $we);
$p_doppelt = prompt_teile(['form' => 'Erstell 8 Folien für 5 Minuten Redezeit.', 'eckdaten' => [['art' => 'anzahl', 'zahl' => '8', 'einheit' => 'Folien'], $w5]] + $we);
$p_anders = prompt_teile(['form' => 'Erstell 10 Folien.', 'eckdaten' => [['art' => 'anzahl', 'zahl' => '8', 'einheit' => 'Folien']]] + $we);
pruefe('Eckdaten (G3): ein Wert mit Zahl, der als Angabe schon steht (Zahl vor ihrer Einheit, nicht nur als Prüfpunkt in PASST WENN), setzt der Server nicht noch einmal; ein anderer Wert schon; Knopfwerte immer',
    $p_doppelt['FORM'] === 'Erstell 8 Folien für 5 Minuten Redezeit.' && $p_anders['FORM'] === 'Die Antwort umfasst 8 Folien. Erstell 10 Folien.'
    && prompt_teile(['passt_wenn' => ['Es sind genau 8 Folien.'], 'eckdaten' => [['art' => 'anzahl', 'zahl' => '8', 'einheit' => 'Folien']]] + $we)['FORM'] === 'Die Antwort umfasst 8 Folien. Pro Folie drei Stichpunkte.'
    && eckdaten_wert_da(['art' => 'anzahl', 'zahl' => '10', 'einheit' => 'Aufgaben'], 'Erstelle zehn Übungsaufgaben.') && eckdaten_wert_da(['art' => 'textlaenge', 'zahl' => '½', 'einheit' => 'seite'], 'Eine halbe Seite.')
    && eckdaten_wert_da($w5, 'Sie dauert 5 min.') && !eckdaten_wert_da(['art' => 'anzahl', 'zahl' => '1', 'einheit' => 'Folie'], 'Jede Folie hat ein Bild.')
    && !eckdaten_wert_da($w5, 'Die Präsentation dauert 5 bis 7 Sekunden. Minuten zählen nicht.') && !eckdaten_wert_da($wa, 'allein')
    && str_contains(prompt_teile(['form' => 'Ich mach das allein.', 'eckdaten' => [$wa]] + $we)['HINTERGRUND'], 'Ich halte die Präsentation allein.'),
    json_encode([$p_doppelt['FORM'], $p_anders['FORM']], JSON_UNESCAPED_UNICODE));
pruefe('Prompt: Eckdaten im Baustein ihres Zwecks (Dauer in FORM, wer präsentiert im HINTERGRUND); ohne Eckdaten bleibt FORM; FORM nur aus Eckdaten geht; getippter Text hängt als Satz an',
    $pe['FORM'] === 'Die Präsentation dauert 5 Minuten. Pro Folie drei Stichpunkte.' && str_contains($pe['HINTERGRUND'], '(5. Klasse AHS). Ich halte die Präsentation allein. Halte dich an diese Angaben: Big Ben.')
    && prompt_teile($we)['FORM'] === 'Pro Folie drei Stichpunkte.'
    && prompt_teile(['form' => '', 'eckdaten' => [['art' => 'anzahl', 'zahl' => '10', 'einheit' => 'Aufgaben']]] + $we)['FORM'] === 'Die Antwort umfasst 10 Aufgaben.'
    && prompt_teile(['eckdaten_eigen' => 'mit 3 Fragen ans Publikum'] + $we)['FORM'] === 'Pro Folie drei Stichpunkte. Mit 3 Fragen ans Publikum.'
    && prompt_teile(['eckdaten_eigen' => 'keine ahnung'] + $we)['FORM'] === 'Pro Folie drei Stichpunkte.',
    json_encode($pe, JSON_UNESCAPED_UNICODE));
$ps = prompt_teile(['stichwort_frage' => 'Welcher Beruf?', 'stichwort' => 'Tischler/in'] + $we);
$po = prompt_teile(['stichwort_frage' => 'Welcher Beruf?', 'stichwort' => ''] + $we);
pruefe('Stichwort: die Antwort steht hinter der AUFGABE (SATZ_STICHWORT); bei „Weiß ich noch nicht“ bleibt ERST FRAGEN der fixe Satz, ohne die Frage des Stichworts (Entscheidung sieben-bausteine)',
    str_ends_with($ps['AUFGABE'], str_replace('{stichwort}', 'Tischler/in', SATZ_STICHWORT)) && $ps['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN
    && $po['ERST FRAGEN'] === FIXSATZ_ERST_FRAGEN && !str_contains(prompt_text($po), 'Welcher Beruf') && !str_contains($po['AUFGABE'], 'Gemeint ist')
    && !str_contains(prompt_teile($we)['ERST FRAGEN'], 'Welcher Beruf'),
    json_encode([$ps['AUFGABE'], $po['ERST FRAGEN']], JSON_UNESCAPED_UNICODE));
pruefe('Bau: der Server prüft bei den Eckdaten nur die Struktur (gültige Werte, höchstens zwei, je Art einer); Stichwort nur mit Frage, beides kurz',
    bau_pruefen(['eckdaten' => [$w5, $wa], 'eckdaten_eigen' => 'wir sind zu dritt'] + $we) === null
    && bau_pruefen(['eckdaten' => [['zahl' => '99'] + $w5]] + $we) === null
    && bau_pruefen(['eckdaten' => [$w5, $wa, ['art' => 'versand', 'knopf' => 'per Post']]] + $we) === 'eckdaten'
    && bau_pruefen(['eckdaten' => [$w5, ['zahl' => '7'] + $w5]] + $we) === 'eckdaten'
    && bau_pruefen(['eckdaten' => [['einheit' => 'seite'] + $w5]] + $we) === 'eckdaten'
    && bau_pruefen(['eckdaten' => ['Die Präsentation dauert 5 Minuten.']] + $we) === 'eckdaten' && bau_pruefen(['eckdaten' => $w5] + $we) === 'eckdaten'
    && bau_pruefen(['eckdaten' => ['a' => $w5]] + $we) === 'eckdaten'
    && bau_pruefen(['stichwort_frage' => 'Welcher Beruf?', 'stichwort' => 'Tischler/in'] + $we) === null
    && bau_pruefen(['stichwort_frage' => 'Welcher Beruf?', 'stichwort' => ''] + $we) === null
    && bau_pruefen(['stichwort' => 'Tischler/in'] + $we) === 'stichwort'
    && bau_pruefen(['stichwort_frage' => 'Welcher Beruf?', 'stichwort' => str_repeat('x', DEUTEN_MAX_TEXT + 1)] + $we) === 'stichwort'
    && bau_pruefen(['stichwort_frage' => ['x']] + $we) === 'stichwort_frage'
    && bau_pruefen(['eckdaten_eigen' => str_repeat('x', ECKDATEN_EIGEN_MAX + 1)] + $we) === 'eckdaten_eigen' && bau_pruefen(['eckdaten_eigen' => ['x']] + $we) === 'eckdaten_eigen'
    && bau_pruefen(['eckdaten_eigen' => str_repeat('ä', ECKDATEN_EIGEN_MAX)] + $we) === null);
// Zuordnung: Eingabe und fester Satz zugleich; nie verloren, nie verändert; der getippte Text geht frei an die Zuordnung
$wz_e = ['idee' => 'präsentation über london', 'eckdaten' => [$w5, $wa], 'eckdaten_eigen' => 'mit 3 Fragen ans Publikum'] + $we;
$ein_e = zuordnen_eingabe($wz_e, 'präsentation über london');
$z_e = zuordnung_glaetten(schein_zuordnung($ein_e), $wz_e);
$kon_e = 'präsentation über london ' . implode(' ', zuordnung_eingaben($wz_e));
pruefe('Eckdaten (G3): Werte mit Zahl sind Eingabe mit Ziel, Werte ohne Zahl feste Sätze des Servers, der getippte Text eine eigene Zeile; jeder Wert genau einmal im Prompt; ohne Befund',
    str_contains($ein_e, "\nSchritt ECKDATEN (jede Angabe genau einmal, Zahl und Einheit unverändert, in das genannte Feld): form: Die Präsentation dauert 5 Minuten.\n")
    && str_contains($ein_e, "\nSchritt ECKDATEN, SELBST GETIPPT (Antwort auf „" . ECKDATEN_FRAGE_OFFEN . "“; ausformulieren, in den Baustein, den die Frage sagt): mit 3 Fragen ans Publikum\n")
    && preg_match('/\nSETZT DER SERVER \(nicht wiederholen\): [^\n]*Ich halte die Präsentation allein\.\n/u', $ein_e) === 1 && !str_contains($ein_e, 'AN DEN ANFANG VON FORM')
    && in_array('Die Präsentation dauert 5 Minuten.', zuordnung_eingaben($wz_e), true) && in_array('mit 3 Fragen ans Publikum', zuordnung_eingaben($wz_e), true)
    && array_slice(zuordnung_feste_saetze($wz_e), -1) === ['Ich halte die Präsentation allein.'] && !in_array('Die Präsentation dauert 5 Minuten.', zuordnung_feste_saetze($wz_e), true)
    && !preg_grep('/Publikum/u', zuordnung_feste_saetze($wz_e))
    && substr_count(zuordnung_prompt($wz_e, $z_e), '5 Minuten') === 1 && substr_count(zuordnung_prompt($wz_e, $z_e), 'Ich halte die Präsentation allein.') === 1
    && substr_count(zuordnung_prompt($wz_e, ['form' => 'Die Präsentation dauert 5 Minuten. ' . $z_e['form']] + $z_e), '5 Minuten') === 1
    && zuordnung_maengel($z_e, $wz_e, $kon_e) === [],
    json_encode([$z_e, zuordnung_maengel($z_e, $wz_e, $kon_e)], JSON_UNESCAPED_UNICODE));
$fe = 0;
$e_e = zuordnung_ablauf($wz_e, 'präsentation über london', $kon_e, function () use (&$fe) { $fe++; return null; }, microtime(true) + 30);
pruefe('Eckdaten: auch in der zusammengesetzten Fassung im Baustein ihres Zwecks, der getippte Text als Satz hinter FORM', $e_e['fassung'] === 'zusammengesetzt'
    && str_contains($e_e['prompt'], 'FORM: Die Präsentation dauert 5 Minuten. Pro Folie drei Stichpunkte. Mit 3 Fragen ans Publikum.')
    && str_contains($e_e['prompt'], 'Ich halte die Präsentation allein. Halte dich an diese Angaben:'),
    json_encode([$e_e['fassung'], $e_e['prompt']], JSON_UNESCAPED_UNICODE));
$wd = ['aufgabe' => 'Erstell mir Übungsaufgaben zum Prozentrechnen.', 'eckdaten' => [['art' => 'anzahl', 'zahl' => '10', 'einheit' => 'Aufgaben']], 'idee' => 'prozentrechnen übungen'];
$zd = fn(string $aufgabe, string $form, array $pw = []) => ['aufgabe' => $aufgabe, 'form' => $form, 'passt_wenn' => $pw];
pruefe('Zuordnung: Spanne oder größere Zahl zur Einheit der Eckdaten ist ein Befund, kleinere Einteilung, gleiche Zahl und andere Einheit nicht',
    zuordnung_eckdaten_widerspruch($zd('Erstell mir 10 bis 15 Übungsaufgaben.', 'Als Tabelle.'), $wd) !== []
    && zuordnung_eckdaten_widerspruch($zd('Erstell mir Übungsaufgaben.', 'Es sind 12 Aufgaben.'), $wd) !== []
    && zuordnung_eckdaten_widerspruch($zd('Erstell mir 10 Übungsaufgaben.', 'Die ersten 3 Aufgaben sind leicht.'), $wd) === []
    && zuordnung_eckdaten_widerspruch($zd('Erstell mir Übungsaufgaben.', 'Höchstens 2 Seiten.'), $wd) === []
    && zuordnung_eckdaten_widerspruch($zd('Erstell mir 10 bis 15 Übungsaufgaben.', 'Als Tabelle.'), ['eckdaten' => []] + $wd) === [],
    json_encode(zuordnung_eckdaten_widerspruch($zd('Erstell mir 10 bis 15 Übungsaufgaben.', 'Als Tabelle.'), $wd), JSON_UNESCAPED_UNICODE));
// Vorschläge: mehr als drei gültige -> die ersten drei; weniger als drei gültige -> bleibt, antwort_pruefen meldet es; Server und Nachbau gleich
$vk = fn(string ...$k) => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k);
pruefe('Vorschläge: vier gültige werden die ersten drei, ungültige zählen nicht mit; weniger als drei gültige bleiben ein Fehler',
    array_column(vorschlaege_kappen($vk('A a', 'B b', 'C c', 'D d')), 'knopf') === ['A a', 'B b', 'C c']
    && array_column(vorschlaege_kappen([...$vk('A a'), ['knopf' => '', 'satz' => 'x'], ...$vk('C c', 'D d')]), 'knopf') === ['A a', 'C c', 'D d']
    && count(vorschlaege_kappen([...$vk('A a', 'B b'), ['knopf' => '[x]', 'satz' => 'x'], ['knopf' => '', 'satz' => '']])) === 4
    && vorschlaege_kappen($vk('A a', 'B b')) === $vk('A a', 'B b')
    && antwort_pruefen(['form' => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'w', 'empfohlen' => true, 'vorschlaege' => vorschlaege_kappen($vk('A a', 'B b', 'C c', 'D d'))]], ['required' => ['form']] + form_schema()) === null
    && antwort_pruefen(['form' => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'w', 'empfohlen' => true, 'vorschlaege' => $vk('A a', 'B b', 'C c', 'D d')]], ['required' => ['form']] + form_schema()) !== null);
pruefe('Vorschläge: Server und Nachbau kappen vor der Prüfung an derselben Stelle (antwort_ergaenzen)',
    count(antwort_ergaenzen(['form' => ['vorschlaege' => $vk('A a', 'B b', 'C c', 'D d')]], form_schema())['form']['vorschlaege']) === 3
    && preg_match('/antwort_daten\([^\n]*\n\s*\$problem = [^\n]*antwort_pruefen/u', $server_quelle) === 1 && str_contains($server_quelle, 'antwort_ergaenzen(code_reste_saeubern($daten), $schema)')
    && preg_match('/antwort_ergaenzen\([^\n]*\n\s*\$problem = [^\n]*antwort_pruefen/u', messlauf_quelle()) === 1);
pruefe('Server: die Eckdaten-Zeile von Anfrage 3 zählt nicht zum Kontext der Mängelprüfung',
    str_contains($server_quelle, "muster_replace('/^' . ANFRAGE3_ECKDATEN . '.*\$/mu', ''"));
// Nachbau der Eckdaten-Seite (tests/lauf.php): Knöpfe als Buchstaben, getippter Text ist eigener Text wie im Schreibfeld der Seite
[$eb, $en] = eckdaten_bildschirm($es2);
pruefe('Nachbau Eckdaten: Knöpfe heißen A, B, C …; je Frage höchstens ein Wert; Text ist eigener Text, nie ein Knopf',
    array_keys($en) === ['A', 'B', 'C', 'D', 'E', 'F'] && str_contains($eb, 'A. ') && !preg_match('/(?<!\d)1\. /u', $eb)
    && eckdaten_antwort('15', $en) === ['werte' => [], 'saetze' => [], 'eigen' => '15', 'zeig' => '15']
    && eckdaten_antwort('B und E', $en)['werte'] === [['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute', 'bezug' => 'antwort'], ['art' => 'wer_praesentiert', 'knopf' => 'zu zweit', 'bezug' => 'lage']]
    && eckdaten_antwort('B und E', $en)['saetze'] === ['Die Präsentation dauert 5 Minuten.', 'Wir präsentieren zu zweit.'] && eckdaten_antwort('B und E', $en)['eigen'] === ''
    && count(eckdaten_antwort('A und B', $en)['werte']) === 1
    && eckdaten_antwort('A, selbst: zu dritt', $en)['eigen'] === 'zu dritt' && count(eckdaten_antwort('A, selbst: zu dritt', $en)['werte']) === 1
    && eckdaten_antwort('weiter', $en) === ['werte' => [], 'saetze' => [], 'eigen' => '', 'zeig' => ''],
    json_encode([$eb, eckdaten_antwort('15', $en), eckdaten_antwort('B und E', $en)], JSON_UNESCAPED_UNICODE));
// G6: „selbst:“ ist auf jedem Bildschirm das Schreibfeld, das Präfix kommt nie in ein Feld des Baus
pruefe('Nachbau (G6): „selbst:“ trennt Knöpfe und Schreibfeld auf jedem Bildschirm; im Freifeld der Eckdaten-Seite ohne Präfix',
    selbst_teilen('selbst: 7 min') === ['knoepfe' => '', 'eigen' => '7 min'] && selbst_teilen('1 und 3, selbst: mehr Bilder') === ['knoepfe' => '1 und 3', 'eigen' => 'mehr Bilder']
    && selbst_teilen('2') === ['knoepfe' => '2', 'eigen' => null]
    && eckdaten_antwort('selbst: 7 min', [])['eigen'] === '7 min' && eckdaten_antwort('7 min', [])['eigen'] === '7 min'
    && eckdaten_antwort('15, selbst: zu dritt', $en)['eigen'] === '15, zu dritt');
pruefe('N6 (Entscheidung eckdaten-und-form): Das Messgerüst liest Knöpfe je Zeile wie die Seite: „B und weiter“ behält den Knopf, „E und weiter“ ebenso, Text neben Knöpfen wird eigener Text',
    eckdaten_antwort('B und weiter', $en)['werte'] === [['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute', 'bezug' => 'antwort']] && eckdaten_antwort('B und weiter', $en)['eigen'] === ''
    && eckdaten_antwort('weiter, E', $en)['werte'] === [['art' => 'wer_praesentiert', 'knopf' => 'zu zweit', 'bezug' => 'lage']]
    && eckdaten_antwort('B, wir sind zu dritt', $en)['eigen'] === 'wir sind zu dritt' && count(eckdaten_antwort('B, wir sind zu dritt', $en)['werte']) === 1
    && eckdaten_antwort('15', $en)['werte'] === [], json_encode([eckdaten_antwort('B und weiter', $en), eckdaten_antwort('B, wir sind zu dritt', $en)], JSON_UNESCAPED_UNICODE));
$lauf_q = messlauf_quelle();
pruefe('Messlauf (G6): Simulation nimmt bei Unbekanntem „Weiß ich noch nicht“ oder „weiter“, einen Vorschlag nur, wo die Seite eine Wahl verlangt, und jeder Schritt liest „selbst:“',
    str_contains($lauf_q, 'Gibt es den Knopf „" . SATZ_WEISS_NICHT . "“, nimm ihn; geht „weiter“ (steht „keiner geht auch“ oder „weiter“ dabei), schreib nur')
    && str_contains($lauf_q, 'Nur wenn die Seite eine Wahl verlangt und keines von beiden anbietet') && str_contains($lauf_q, ': $selbst_eingabe($id, $f, $antwort, $mehr, $zeig)')
    && str_contains($lauf_q, '$st = selbst_teilen($antwort)'));
// Server: Anfrage 1 bringt je Vorschlag Lücke und Eckdaten-Seite, auch im versiegelten Inhalt; der Schluss nimmt gültige Werte und das Stichwort
$o = kopie_mit([]); [$p14e, $url] = server($o);
[$s, $d1] = anfrage($url, $start('Hilf mir für den Geschichte-Test'));
$v1 = $d1['antwort']['aufgabe']['vorschlaege'] ?? [];
pruefe('Server: Anfrage 1 trägt je AUFGABE-Vorschlag Lücke und Eckdaten-Seite in der Form der Seite, auch im versiegelten Inhalt',
    $s === 200 && ($v1[0]['luecke'] ?? null) === luecke_seite(schein_start('lernen')['aufgabe']['vorschlaege'][0]['luecke'])
    && ($v1[0]['eckdaten'] ?? null) === eckdaten_seite(schein_start('lernen')['aufgabe']['vorschlaege'][0]['eckdaten'])
    && array_column($v1[0]['eckdaten']['fragen'] ?? [], 'art') === ['bis_test', 'lernzeit_pro_tag']
    && json_decode($d1['inhalt'][0]['text'], true)['aufgabe']['vorschlaege'][0]['eckdaten'] === $v1[0]['eckdaten']
    && array_key_exists('eckdaten', $v1[2] ?? []) && $v1[2]['eckdaten'] === eckdaten_seite(null), json_encode($v1, JSON_UNESCAPED_UNICODE));
$g_e = vier_anfragen($url, 'Hilf mir für den Geschichte-Test');
$bau_e = ['aufgabe' => 'Hilf mir, für den Geschichte-Test zu lernen.', 'klasse' => TEST_KLASSE, 'inhalte' => ['Sturm auf die Bastille'], 'hintergrund_satz' => '', 'eigener_text' => '',
    'vorwissen' => [], 'haengt' => [], 'wozu' => 'Der Test zählt für die Note.', 'form' => 'Als Tabelle.', 'passt_wenn' => ['Jeder Tag hat eine Aufgabe.'], 'beispiel' => '',
    'stichwort_frage' => 'Welcher Stoff?', 'stichwort' => 'Französische Revolution',
    'eckdaten' => [['art' => 'bis_test', 'zahl' => '1', 'einheit' => 'woche'], ['art' => 'lernzeit_pro_tag', 'zahl' => '30', 'einheit' => 'minute']], 'eckdaten_eigen' => ''];
$schluss_e = fn(array $bau) => anfrage($url, ['nachrichten' => [...$g_e['verlauf'], ['role' => 'user', 'content' => json_encode($bau, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g_e['siegel']]);
[$s, $d] = $schluss_e($bau_e);
pruefe('Schluss (9 Nachrichten): Frist und Lernzeit im HINTERGRUND (Lage der Person), das Stichwort in der AUFGABE', $s === 200
    && str_contains((string)$d['antwort']['prompt'], "(5. Klasse AHS). Der Test ist in 1 Woche. Ich habe pro Tag 30 Minuten zum Lernen.")
    && str_contains((string)$d['antwort']['prompt'], 'Französische Revolution'), "$s " . json_encode($d, JSON_UNESCAPED_UNICODE));
[$s1] = $schluss_e(['eckdaten' => [['art' => 'bis_test', 'zahl' => '1', 'einheit' => 'minute']]] + $bau_e);
[$s2] = $schluss_e(['stichwort_frage' => ''] + $bau_e);
[$s3, $d3] = anfrage($url, ['bauen' => ['stichwort' => ''] + $bau_e]);
pruefe('Schluss: Wert mit fremder Einheit (400), Stichwort ohne Frage (400); ohne KI („bauen“) dieselben Sätze, bei „Weiß ich noch nicht“ ERST FRAGEN als fixer Satz (Entscheidung sieben-bausteine)',
    $s1 === 400 && $s2 === 400 && $s3 === 200 && str_contains((string)$d3['prompt'], '(5. Klasse AHS). Der Test ist in 1 Woche. Ich habe pro Tag 30 Minuten zum Lernen.')
    && erst_fragen_ok((string)$d3['prompt']) && !str_contains((string)$d3['prompt'], 'Welcher Stoff'), "$s1 $s2 $s3 " . json_encode($d3, JSON_UNESCAPED_UNICODE));
// Fakten hängen an der Aufgabe, nicht daran, ob sie getippt oder gewählt wurde (Entscheidung ablauf): Teil „inhalte“ von Anfrage 2
// bringt zu einer selbst geschriebenen AUFGABE Lücke und Eckdaten, gleich geprüft und in derselben Form wie bei einem Vorschlag
$v2e = [['role' => 'user', 'content' => 'Hilf mir für den Geschichte-Test'], ['role' => 'assistant', 'content' => $d1['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: lernplan für geschichte bitte"]];
[$s, $df] = anfrage($url, ['nachrichten' => $v2e, 'siegel' => [$d1['siegel']], 'teil' => 'inhalte', 'fakten' => true]);
[$s0, $d0] = anfrage($url, ['nachrichten' => $v2e, 'siegel' => [$d1['siegel']], 'teil' => 'inhalte']);
[$s1] = anfrage($url, ['nachrichten' => $v2e, 'siegel' => [$d1['siegel']], 'teil' => 'lage', 'fakten' => true]);
[$s2] = anfrage($url, ['nachrichten' => $v2e, 'siegel' => [$d1['siegel']], 'teil' => 'inhalte', 'fakten' => 'ja']);
$roh_e = schein_start('lernen')['aufgabe']['vorschlaege'][0];
pruefe('Eigene AUFGABE: Teil „inhalte“ mit Fakten bringt Lücke und Eckdaten-Seite in der Form der Seite (wie bei einem Vorschlag), auch im versiegelten Inhalt; ohne Schalter nicht; nur bei „inhalte“, nur als Wahrheitswert',
    $s === 200 && array_keys($df['antwort']) === ['inhalte', 'luecke', 'eckdaten'] && $df['antwort']['luecke'] === luecke_seite($roh_e['luecke'])
    && $df['antwort']['eckdaten'] === eckdaten_seite($roh_e['eckdaten']) && array_column($df['antwort']['eckdaten']['fragen'], 'art') === ['bis_test', 'lernzeit_pro_tag']
    && json_decode($df['inhalt'][0]['text'], true)['eckdaten'] === $df['antwort']['eckdaten']
    && $s0 === 200 && array_keys($d0['antwort']) === ['inhalte'] && $s1 === 400 && $s2 === 400, "$s $s0 $s1 $s2 " . json_encode($df, JSON_UNESCAPED_UNICODE));
pruefe('Eigene AUFGABE: fehlende oder kaputte Fakten lassen nur die Fakten weg, die Inhalte bleiben',
    antwort_pruefen(['inhalte' => $df['antwort']['inhalte']], rest_schema('inhalte', true)) === null
    && anfrage2_fakten(['inhalte' => [], 'luecke' => 'x', 'eckdaten' => ['fragen' => [['art' => 'gibtsnicht', 'frage' => 'Wie?']]]]) === ['inhalte' => [], 'luecke' => null, 'eckdaten' => eckdaten_seite(null)]
    && anfrage2_fakten(['inhalte' => []]) === ['inhalte' => []] && schema_fuer($v2e, 'lage', true) === null && schema_fuer([$v2e[0]], '', true) === null
    && isset(rest_schema('', true)['properties']['luecke']) && !isset(rest_schema('lage', true)['properties']['luecke']) && !isset(rest_schema('inhalte')['properties']['luecke']));
// Ein getippter Eckdaten-Wert, der in Art und Einheit zur gestellten Frage passt, gilt so verbindlich wie ein Knopf (Entscheidung ablauf)
$gt = fn(string $eigen, array $fragen, array $eck = []) => eckdaten_getippt(['eckdaten_eigen' => $eigen, 'eckdaten_fragen' => $fragen, 'eckdaten' => $eck]);
$praes_f = ['redezeit', 'wer_praesentiert'];
pruefe('Getippte Eckdaten: Zahl und Einheit zur einzigen passenden Frage werden ein Wert wie ein Knopf (Einheit aus der Liste, auch eindeutig abgekürzt, Mehrzahl, Dativ)',
    $gt('7 Minuten', $praes_f) === ['werte' => [['art' => 'redezeit', 'zahl' => '7', 'einheit' => 'minute', 'bezug' => 'antwort']], 'rest' => '']
    && $gt('7 min.', $praes_f)['werte'] === [['art' => 'redezeit', 'zahl' => '7', 'einheit' => 'minute', 'bezug' => 'antwort']]
    && $gt('1 Stunde', $praes_f)['werte'][0]['einheit'] === 'stunde' && $gt('½ Seite', ['textlaenge'])['werte'] === [['art' => 'textlaenge', 'zahl' => '½', 'einheit' => 'seite', 'bezug' => 'antwort']]
    && $gt('3 Tagen und 20 Minuten', ['bis_test', 'redezeit'])['werte'] === [['art' => 'bis_test', 'zahl' => '3', 'einheit' => 'tag', 'bezug' => 'lage'], ['art' => 'redezeit', 'zahl' => '20', 'einheit' => 'minute', 'bezug' => 'antwort']]
    && $gt('12 Folien', [['art' => 'anzahl', 'frage' => 'Wie viele Folien?']])['werte'] === [['art' => 'anzahl', 'zahl' => '12', 'einheit' => 'Folien', 'bezug' => 'antwort']]
    && $gt('12 Folien', ['anzahl'])['werte'] === [] // ohne Wortlaut der Frage keine Sache (Entscheidung eckdaten-und-form, N1)
    && $gt('300 Wörter', [['art' => 'textlaenge', 'frage' => 'Wie lang ist dein Aufsatz?', 'bezug' => 'material']])['werte'] === [['art' => 'textlaenge', 'zahl' => '300', 'einheit' => 'wort', 'bezug' => 'material']]
    && eckdaten_saetze(['eckdaten_eigen' => '7 Minuten', 'eckdaten_fragen' => $praes_f]) === ['Die Präsentation dauert 7 Minuten.']
    && eckdaten_eigen_rest(['eckdaten_eigen' => '7 Minuten', 'eckdaten_fragen' => $praes_f]) === '',
    json_encode([$gt('7 Minuten', $praes_f), $gt('3 Tagen und 20 Minuten', ['bis_test', 'redezeit'])], JSON_UNESCAPED_UNICODE));
pruefe('Getippte Eckdaten: nicht eindeutig bleibt frei für die Zuordnung (mehr als Zahl und Einheit, Zahl als Wort, keine Einheit, Einheit passt zu keiner oder zwei Fragen, Frage schon per Knopf, Frage ohne Zahl, keine Fragen bekannt)',
    $gt('7 Minuten, wir sind zu dritt', $praes_f) === ['werte' => [], 'rest' => '7 Minuten, wir sind zu dritt'] && $gt('sieben Minuten', $praes_f)['werte'] === []
    && $gt('7', $praes_f)['werte'] === [] && $gt('7 Seiten', $praes_f)['werte'] === [] && $gt('30 Minuten', ['lernzeit_pro_tag', 'redezeit'])['werte'] === []
    && $gt('ca. 7 Minuten', $praes_f)['werte'] === [] && $gt('7 mi', $praes_f)['werte'] === [] && $gt('5 Minuten und 7 Minuten', $praes_f)['werte'] === []
    && $gt('7 Minuten', $praes_f, [['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute']])['werte'] === [] && $gt('allein', $praes_f)['werte'] === []
    && $gt('7 Minuten', [])['werte'] === [] && eckdaten_eigen_rest(['eckdaten_eigen' => '7 Minuten, wir sind zu dritt', 'eckdaten_fragen' => $praes_f]) === '7 Minuten, wir sind zu dritt');
[$sg, $dg] = anfrage($url, ['bauen' => ['eckdaten' => [], 'eckdaten_eigen' => '2 Wochen und 45 min', 'eckdaten_fragen' => ['bis_test', 'lernzeit_pro_tag']] + $bau_e]);
[$sg1] = anfrage($url, ['bauen' => ['eckdaten_fragen' => ['gibtsnicht']] + $bau_e]);
[$sg2] = anfrage($url, ['bauen' => ['eckdaten_fragen' => ['redezeit', 'budget', 'anzahl']] + $bau_e]);
[$sz, $dz] = $schluss_e(['eckdaten' => [], 'eckdaten_eigen' => '2 Wochen und 45 min', 'eckdaten_fragen' => ['bis_test', 'lernzeit_pro_tag']] + $bau_e);
pruefe('Getippte Eckdaten: der Server setzt denselben Satz in denselben Baustein wie beim Knopf, ohne KI und nach der Zuordnung; fremde oder zu viele Arten abgelehnt (400)',
    $sg === 200 && str_contains((string)$dg['prompt'], '(5. Klasse AHS). Der Test ist in 2 Wochen. Ich habe pro Tag 45 Minuten zum Lernen.') && !str_contains((string)$dg['prompt'], '45 min')
    && $sz === 200 && str_contains((string)$dz['antwort']['prompt'], "(5. Klasse AHS). Der Test ist in 2 Wochen. Ich habe pro Tag 45 Minuten zum Lernen.")
    && $sg1 === 400 && $sg2 === 400, "$sg $sz $sg1 $sg2 " . json_encode([$dg, $dz], JSON_UNESCAPED_UNICODE));
pruefe('Eckdaten-Seite: das Freifeld trägt die Art seiner Frage (für getippte Werte), mit Reihen nicht',
    $af['aufgabe']['vorschlaege'][1]['eckdaten']['frei_art'] === 'anzahl' && $af['aufgabe']['vorschlaege'][0]['eckdaten']['frei_art'] === ''
    && array_column(eckdaten_fragen_seite($af['aufgabe']['vorschlaege'][1]['eckdaten']), 'art') === ['anzahl'] && eckdaten_fragen_seite(null) === []
    && array_column(eckdaten_fragen_seite($af['aufgabe']['vorschlaege'][0]['eckdaten']), 'art') === ['redezeit', 'wer_praesentiert']
    && eckdaten_fragen_seite($af['aufgabe']['vorschlaege'][1]['eckdaten'])[0]['frage'] === $af['aufgabe']['vorschlaege'][1]['eckdaten']['frei']);
proc_terminate($p14e);
$seite_e = (string)file_get_contents("$paket/index.html");
pruefe('Seite: eigene AUFGABE holt Lücke und Eckdaten aus Anfrage 2 (Teil „inhalte“ mit fakten, gleich nach der AUFGABE), Stichwort dann in Anfrage 3; die Arten der Eckdaten-Fragen gehen beim Bauen mit',
    str_contains($seite_e, "function fakt(name){if(eigeneAufgabe())return s.k2&&s.k2[name]||null;")
    && str_contains($seite_e, "function mitFakten(teil){return teil==='inhalte'&&eigeneAufgabe()?{fakten:true}:{}}")
    && str_contains($seite_e, "return eigeneAufgabe()&&s.schritt>IDX.aufgabe?'inhalte':null;")
    && str_contains($seite_e, "if(s.schritt>IDX.stichwort||eigeneAufgabe()&&s.schritt>IDX.aufgabe) starte2('inhalte');")
    && str_contains($seite_e, "'STICHWORT (Antwort auf „'+l.frage+'“): '") && str_contains($seite_e, 'eckdaten_fragen:eckFragen()') && str_contains($seite_e, "offen:!entfaellt(SCHRITTE[IDX.inhalte])&&!(w.inhalte||[]).length?['inhalte']:[]"));
$seite_e = (string)file_get_contents("$paket/index.html");
pruefe('Seite: Stichwort mit „Weiß ich noch nicht“ und Eckdaten-Seite mit Freifeld, Werte gehen beim Bauen mit, Anfrage 3 kennt die Eckdaten',
    str_contains($seite_e, 'function stichwortSchritt(sch)') && str_contains($seite_e, 'function eckdatenSchritt(sch)')
    && str_contains($seite_e, 'WEISS_NICHT=' . json_encode(SATZ_WEISS_NICHT)) && str_contains($seite_e, "optSelbst(fragen.length?'Anders, ich schreib\\'s selbst':'Ich schreib\\'s selbst')")
    && str_contains($seite_e, 'eckdaten:Array.isArray(w.eckdaten?.werte)?w.eckdaten.werte:[],eckdaten_eigen:')
    && str_contains($seite_e, 'ANFRAGE3_ECKDATEN=' . json_encode(ANFRAGE3_ECKDATEN, JSON_UNESCAPED_UNICODE))
    && str_contains($seite_e, 'const ECKDATEN_EIGEN_MAX=' . ECKDATEN_EIGEN_MAX . ';') && !str_contains($seite_e, 'fetch(\'https'));

// „Mein Teil dauert 5 Minuten“ antwortet auf die Frage nach dem eigenen Teil: Der Server setzt nicht zusätzlich „Die Präsentation dauert 5 Minuten“
$w_teil = ['eckdaten' => [['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute', 'bezug' => 'antwort']], 'aufgabe' => 'folienplan für meinen teil',
    'eckdaten_fragen' => [['art' => 'redezeit', 'frage' => 'Wie lange dauert dein Teil der Präsentation?', 'bezug' => 'antwort']]];
$w_ganz = ['eckdaten_fragen' => [['art' => 'redezeit', 'frage' => 'Wie lange dauert die Präsentation?', 'bezug' => 'antwort']]] + $w_teil;
pruefe('Eckdaten: der eigene Teil ist beantwortet, eine andere Sache mit „mein“ nicht',
    eckdaten_einsetzen($w_teil, 'Mein Teil dauert 5 Minuten.')['form'] === []
    && eckdaten_einsetzen($w_teil, 'Unser Abschlussprojekt präsentieren wir 10 Minuten.')['form'] === ['Die Präsentation dauert 5 Minuten.']
    && eckdaten_einsetzen($w_ganz, 'Mein Einstieg dauert 5 Minuten.')['form'] === ['Die Präsentation dauert 5 Minuten.']
    && eckdaten_einsetzen($w_ganz, 'Mein Teil dauert 5 Minuten.')['form'] === ['Die Präsentation dauert 5 Minuten.']);
