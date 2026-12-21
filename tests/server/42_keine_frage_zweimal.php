<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 42

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/konzept.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Entscheidung fragen: Eine Frage nur, wenn ihre Antwort das Ergebnis verändert; keine Frage zweimal ----------
echo "\nEntscheidung fragen: Fragen nur, wenn sie das Ergebnis ändern\n";
// Punkt 1a: die Größe der Antwort nur einmal. Eckdaten-Frage mit Bezug „antwort“ (beantwortet oder offen) -> keine Wahl beim Umfang
$uf_faelle = [
    [[['art' => 'redezeit', 'frage' => 'Wie lange?', 'bezug' => 'antwort'], ['art' => 'wer_praesentiert', 'frage' => 'Mit wem?', 'bezug' => 'lage']], true],
    [[['art' => 'redezeit', 'frage' => 'Wie lange?']], true], // ohne Bezug gilt der erste erlaubte (eckdaten_bezug())
    [[['art' => 'anzahl', 'frage' => 'Wie viele Folien?', 'bezug' => 'antwort']], true],
    [[['art' => 'anzahl', 'frage' => 'Wie viele Tage hast du?', 'bezug' => 'lage']], false],
    [[['art' => 'textlaenge', 'frage' => 'Wie lang ist dein Text?', 'bezug' => 'material']], false],
    [[['art' => 'bis_test', 'frage' => 'Wann?', 'bezug' => 'lage'], ['art' => 'lernzeit_pro_tag', 'frage' => 'Wie lange?', 'bezug' => 'lage']], false],
    [[['art' => 'gibtsnicht', 'frage' => 'x?', 'bezug' => 'antwort']], false],
    [[], false],
];
pruefe('Umfang nur einmal (Entscheidung fragen): umfang_entfaellt() nur aus dem Bezug der gestellten Eckdaten-Fragen, beantwortet oder offen gelassen',
    array_map(fn($f) => umfang_entfaellt($f[0]), $uf_faelle) === array_column($uf_faelle, 1)
    && umfang_entfaellt(eckdaten_fragen_seite(schein_start('london')['aufgabe']['vorschlaege'][0]['eckdaten'])) === true
    && umfang_entfaellt(eckdaten_fragen_seite(schein_start('lernen')['aufgabe']['vorschlaege'][0]['eckdaten'])) === false);
$seite25 = (string)file_get_contents("$paket/index.html");
if (preg_match('#^function umfangEntfaellt\(\)\{.*\}$#m', $seite25, $ue) && preg_match('#ECKDATEN_BEZUEGE=(\{[^;]*\});#', $seite25, $eb)) {
    $js = sys_get_temp_dir() . '/pb-umfang-' . bin2hex(random_bytes(4)) . '.js';
    file_put_contents($js, 'const ECKDATEN_BEZUEGE=' . $eb[1] . ";let F=[];function eckFragen(){return F}\n" . $ue[0] . "\nconst f=" . json_encode(array_column($uf_faelle, 0), JSON_UNESCAPED_UNICODE)
        . ";console.log(JSON.stringify(f.map(x=>{F=x;return umfangEntfaellt()})));");
    $aus = shell_exec('node ' . escapeshellarg($js) . ' 2>&1');
    @unlink($js);
    pruefe('Seite (gebaut, mit node): umfangEntfaellt() urteilt wie umfang_entfaellt(), Bezüge je Art aus ECKDATEN_ARTEN',
        $aus !== null && json_decode(trim((string)$aus), true) === array_column($uf_faelle, 1)
        && json_decode($eb[1], true) === array_map(fn($a) => $a['bezug'], ECKDATEN_ARTEN), 'node: ' . trim((string)$aus));
} else {
    pruefe('Seite enthält umfangEntfaellt() und ECKDATEN_BEZUEGE', false);
}
pruefe('System-Prompt: die Größe nur einmal; Eckdaten-Fragen nur, wenn ihre Zahl das Ergebnis ändert (Fälle 25 und 29 in n5), die Seite entfällt nie',
    str_contains($sp20, 'Die Größe der Antwort wird nur einmal gefragt.') && str_contains($sp20, 'und wenn sie das Ergebnis verändert. Keine Frage kommt zweimal, auch nicht in anderer Einheit oder mit anderen Wörtern.')
    && str_contains($sp20, 'auch nicht umgerechnet in eine andere Einheit')
    && str_contains($sp20, 'Bei einer Erklärung, einer Zusammenfassung oder Übungen ändert die Zeit zum Lernen pro Tag oder bis zum Test das Ergebnis nicht')
    && str_contains($sp20, 'Nie eine Zahl, die erst die Antwort herausfinden oder erklären soll')
    && eckdaten_seite(null)['frei'] === ECKDATEN_FRAGE_OFFEN);

// Punkt 1b: „weiß noch nicht“ führt nie zu derselben Frage. Ursache in n5 (Fälle 17 und 21): „noch“ zwischen „weiß“ und „nicht“ traf
// MUSTER_EGAL nicht, die Deutung verwarf den Zusatz, der Ersatz meldete eine Gegenfrage, die Seite zeigte dieselbe Frage nochmal
$unsicher = ['weiß noch nicht', 'weiss noch nicht', 'weiß ich noch nicht', 'keine ahnung', 'weiß ich echt noch nicht so genau', 'weiß nicht'];
pruefe('„weiß noch nicht“ (n5, Fälle 17 und 21): Unsicherheit ohne Gegenstand ist „egal“ auf der Seite und im Nachbau, auch mit Füllwörtern dazwischen',
    array_filter($unsicher, fn($t) => preg_match('/' . MUSTER_EGAL . '/iu', $t) !== 1) === []
    && preg_match('/' . MUSTER_EGAL . '/iu', 'weiß nicht, wie man Brüche erweitert') !== 1
    && array_filter($unsicher, fn($t) => !deutung_unsicher($t)) === []
    && !deutung_unsicher('weiß nicht, wie man Brüche erweitert') && !deutung_unsicher('weiß nicht?') && !deutung_unsicher('weiß noch nicht, 3 tage'));
$wz25 = schein_rest('london')['wozu'];
$dv = fn(string $e) => deutung_ersatz(['schritt' => 'wozu', 'frage' => $wz25['frage'], 'vorschlaege' => $wz25['vorschlaege'], 'gewaehlt' => [], 'eingabe' => $e]);
pruefe('Deutung ohne KI: „weiß noch nicht“ ist offen (keine Gegenfrage), eine echte Gegenfrage bleibt Gegenfrage, eine Lage bleibt Zusatz',
    $dv('weiß ich echt noch nicht so genau') === ['wahl' => [], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'ziel' => '', 'offen' => true]
    && ($dv('was soll das?')['frage'] ?? null) === true && empty($dv('was soll das?')['offen'])
    && empty($dv('2')['offen']) && $dv('2')['wahl'] === [2]);
$an25 = deutung_anwenden('wozu', $wz25, $dv('weiß noch nicht'), false, [], 'WOZU');
pruefe('Nachbau der Seite: eine offene Deutung wirkt wie „egal“ (erster Vorschlag, weiter), nie „bleib“ mit derselben Frage; die Seite tut dasselbe',
    $an25 !== null && !isset($an25['bleib']) && $an25['wert'] === $wz25['vorschlaege'][0]['satz'] && $an25['raus'] === [] && $an25['neu_waehlen'] === []
    && deutung_anwenden('haengt', schein_rest('london')['haengt'], $dv('keine ahnung'), true, [], 'HINTERGRUND')['wert'] === []
    && str_contains($seite25, "if(d.offen&&!d.wahl.length&&!d.zusatz&&!d.zurueck.length){standard(sch,f,eigenEgal(sch));return true}"));

// Punkt 2: „Wobei brauchst du am meisten Hilfe?“ als ein Schritt, mehrfach, leer und selbst geschrieben; „von vorn“ als letzter Vorschlag
$h25 = fn(array $v, string $anfang) => antwort_ergaenzen(['haengt' => ['frage' => 'Wobei brauchst du am meisten Hilfe?', 'betont' => 'Hilfe', 'warum' => 'w', 'empfohlen' => false,
    'vorschlaege' => array_map(fn($x) => ['knopf' => $x], $v), 'anfang' => $anfang]], rest_schema('lage'))['haengt'];
pruefe('Hilfe-Frage: „von vorn“ kommt als letzter Vorschlag dazu, nie doppelt, nie ohne Schwächen; höchstens vier Vorschläge',
    array_column($h25(['Ich verwechsle Zähler und Nenner', 'Ich kann nicht kürzen', 'Textaufgaben'], 'Ich fange bei null an')['vorschlaege'], 'knopf') === ['Ich verwechsle Zähler und Nenner', 'Ich kann nicht kürzen', 'Textaufgaben', 'Ich fange bei null an']
    && count($h25(['a1', 'b1', 'c1'], 'a1')['vorschlaege']) === 3 && count($h25(['a1', 'b1', 'c1'], ' ')['vorschlaege']) === 3 && $h25([], 'Ich fange bei null an')['vorschlaege'] === []
    && count($h25(['a1', 'b1', 'c1', 'd1', 'e1'], 'Ich fange bei null an')['vorschlaege']) === 4 && vorschlaege_hoechstens('haengt') === 4 && vorschlaege_hoechstens('wozu') === 3
    && str_contains($seite25, "const hoechstens=id=>id==='inhalte'?" . INHALTE_ANZAHL[1] . ":id==='haengt'?" . VORSCHLAEGE_ANZAHL . '+1:' . VORSCHLAEGE_ANZAHL . ';') && str_contains($seite25, "{id:'haengt',quelle:2,ring:[2,'HINTERGRUND','danach: WOZU'],mehr:true,leerGeht:true,keinTop:true,weiter:true}"));
pruefe('Hilfe-Frage: die Antwort steht in Anfrage 3 (Seite und Messlauf in derselben Zeile), FORM und PASST WENN greifen sie auf (System-Prompt)',
    str_contains($seite25, "ANFRAGE3_HILFE+' '+liste(w.haengt)") && str_contains(messlauf_quelle(), "ANFRAGE3_HILFE . ' ' . \$liste(\$w['haengt'] ?? [])")
    && str_contains($sp20, 'Mindestens ein Vorschlag legt fest, wie die Antwort genau dort hilft') && str_contains($sp20, 'Mindestens ein Punkt prüft, ob die Antwort genau dort hilft')
    && passt_sachen("Gewählt:\n" . ANFRAGE3_HILFE . " Ich verwechsle Verdunstung und Kondensation\nWOZU: x") === ['Ich verwechsle Verdunstung und Kondensation']);
$k25 = "Gewählt:\n" . ANFRAGE3_ECKDATEN . " keine Angabe\nINHALTE: Niederschlag\n" . ANFRAGE3_HILFE . " Ich verwechsle Verdunstung und Kondensation\nWOZU: Ich lerne.\nGewählt:\nFORM: Es sind 10 Übungsaufgaben.";
$pv25 = fn(string ...$k) => ['passt_wenn' => ['frage' => 'Woran merkst du, dass es dir hilft?', 'betont' => 'hilft', 'warum' => 'w', 'empfohlen' => false,
    'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)]];
$ohne_hilfe = $pv25('Eine Aufgabe fragt nach dem Niederschlag', 'Jede Antwort hat eine kurze Begründung', 'Die Aufgaben werden schwerer');
$mit_hilfe = $pv25('Eine Aufgabe fragt nach dem Niederschlag', 'Zwei Aufgaben fragen nach dem Unterschied zwischen Verdunstung und Kondensation', 'Die Aufgaben werden schwerer');
pruefe('PASST WENN greift die Hilfe auf: sonst ein Mangel am letzten Vorschlag, der einmal nachfragt und nichts streicht; ohne Hilfe-Antwort oder mit „keine Angabe“ kein Mangel',
    passt_hilfe_maengel($ohne_hilfe['passt_wenn']['vorschlaege'], $k25) === ['passt_wenn 3: greift nicht auf, was die KI über die Person wissen soll („Ich verwechsle Verdunstung und Kondensation“); mindestens ein Punkt prüft, ob die Antwort genau darauf eingeht']
    && passt_hilfe_maengel($mit_hilfe['passt_wenn']['vorschlaege'], $k25) === []
    && passt_hilfe_maengel($ohne_hilfe['passt_wenn']['vorschlaege'], str_replace('Ich verwechsle Verdunstung und Kondensation', 'keine Angabe', $k25)) === []
    && maengel_neu_fragen(passt_hilfe_maengel($ohne_hilfe['passt_wenn']['vorschlaege'], $k25))
    && count(antwort_absichern($ohne_hilfe, passt_schema(), $k25, $k25)['passt_wenn']['vorschlaege']) === 3
    && (bool)preg_grep('/greift nicht auf, was die KI über die Person wissen soll/u', antwort_maengel($ohne_hilfe, passt_schema(), $k25, $k25)));

// Punkt 3: WOZU entfällt, wenn der Zweck schon feststeht (das Feld schon zuerst, ohne Wortliste am Server)
pruefe('WOZU nur, wenn nötig: das Antwortformat verlangt zuerst schon, der System-Prompt sagt, dass schon zuerst entscheidet; die Seite übernimmt den Satz',
    wozu_schema()['required'][0] === 'schon' && array_key_first(wozu_schema()['properties']) === 'schon' && rest_schema('lage')['properties']['wozu'] === wozu_schema()
    && str_contains($sp20, 'Entscheide zuerst schon, dann die Frage') && str_contains($sp20, 'WOZU steht immer im Prompt; gefragt wird nur, wenn der Anlass offen ist und das Ergebnis verändert.')
    && str_contains($seite25, "id==='wozu'?String((s.k2&&s.k2.wozu&&s.k2.wozu.schon)||'')"));

// Punkt 4: PASST WENN wiederholt keine Zahl aus FORM oder den Eckdaten und hat keine zwei gleichen Punkte; der Server streicht beides
$zd = $pv25('Es sind 10 Übungsaufgaben', 'Eine Aufgabe fragt nach dem Niederschlag', 'Zwei Aufgaben fragen nach dem Unterschied zwischen Verdunstung und Kondensation');
pruefe('PASST WENN: eine Zahl, die schon in FORM steht, ist ein Mangel und fällt weg; eine Zahl mit gewählter Sache bleibt; ohne Zahl in FORM und Eckdaten kein Mangel',
    passt_zahl_doppelt_maengel($zd['passt_wenn']['vorschlaege'], $k25, $k25) === ['passt_wenn 1: wiederholt nur eine Zahl aus FORM oder den Eckdaten (10); prüf stattdessen, ob die Antwort hilft']
    && passt_zahl_doppelt_maengel($pv25('10 Aufgaben fragen nach dem Niederschlag')['passt_wenn']['vorschlaege'], $k25, $k25) === []
    && passt_zahl_doppelt_maengel($zd['passt_wenn']['vorschlaege'], str_replace('Es sind 10 Übungsaufgaben.', 'Als Liste.', $k25), $k25) === []
    && passt_zahl_doppelt_maengel($pv25('Der Plan hat 3 Tage')['passt_wenn']['vorschlaege'], "Gewählt:\n" . ANFRAGE3_ECKDATEN . " Der Test ist in 3 Tagen.", '') !== []
    && array_column(antwort_absichern($zd, passt_schema(), $k25, $k25)['passt_wenn']['vorschlaege'], 'knopf') === ['Eine Aufgabe fragt nach dem Niederschlag', 'Zwei Aufgaben fragen nach dem Unterschied zwischen Verdunstung und Kondensation']);
$dp25 = $pv25('Eine Aufgabe fragt nach dem Niederschlag', 'Jede Antwort hat eine kurze Begründung', 'Jede Antwort hat eine kurze Begründung!');
pruefe('PASST WENN: zwei Punkte, die dasselbe prüfen, sind ein Mangel am späteren und fallen weg; verschiedene Punkte bleiben',
    passt_doppelt_maengel($dp25['passt_wenn']['vorschlaege']) === ['passt_wenn 3: doppelt, prüft dasselbe wie Vorschlag 2']
    && passt_doppelt_maengel($mit_hilfe['passt_wenn']['vorschlaege']) === []
    && array_column(antwort_absichern($dp25, passt_schema(), $k25, $k25)['passt_wenn']['vorschlaege'], 'knopf') === ['Eine Aufgabe fragt nach dem Niederschlag', 'Jede Antwort hat eine kurze Begründung']
    && str_contains($sp20, '„Woran merkst du, dass es dir hilft?“') && str_contains($sp20, 'Drei verschiedene Punkte zum gewählten Ergebnis')
    && str_contains(BAUSTEIN_DOPPELT, 'aber nur als gewählter formaler Prüfpunkt und höchstens einer'));
pruefe('Schein-KI hält sich an dieselben Regeln: PASST WENN ohne Zahl aus FORM, keine Doppel, ein Punkt zur Hilfe, wenn es eine gibt',
    passt_zahl_doppelt_maengel(schein_ziel('lernen')['passt_wenn']['vorschlaege'], "Gewählt:\nFORM: " . schein_ziel('lernen')['form']['vorschlaege'][0]['satz'], '') === []
    && passt_hilfe_maengel(schein_ziel('lernen', [['role' => 'user', 'content' => $k25]])['passt_wenn']['vorschlaege'], $k25) === []
    && passt_doppelt_maengel(schein_ziel('london')['passt_wenn']['vorschlaege']) === []);

// ZUSATZ: in jedem neuen Weg genau die sieben Bausteine des Konzepts, über den Server (Schein-KI, Zuordnung) und ohne KI („bauen“)
$o = kopie_mit([]); [$p25, $url] = server($o);
$wege25 = [];
foreach (['bewerbung lehrstelle kfz' => 'WOZU entfällt', 'präsentation über london' => 'Hilfe-Frage'] as $idee25 => $weg) {
    $g25 = vier_anfragen($url, $idee25, TEST_KLASSE, "Gewählt:\nAUFGABE: x", "Gewählt:\n" . ANFRAGE3_ECKDATEN . " keine Angabe\nINHALTE: keine Angabe\n" . ANFRAGE3_HILFE . " keine Angabe\nWOZU: x");
    $k = $g25['k'];
    $wozu25 = trim((string)($k['wozu']['schon'] ?? '')) !== '' ? $k['wozu']['schon'] : $k['wozu']['vorschlaege'][0]['satz'];
    $basis25 = ['aufgabe' => $k['aufgabe']['vorschlaege'][2]['satz'], 'klasse' => TEST_KLASSE, 'inhalte' => [], 'hintergrund_satz' => $k['hintergrund_satz'], 'eigener_text' => '',
        'wozu' => $wozu25, 'form' => $k['form']['vorschlaege'][0]['satz'], 'passt_wenn' => [$k['passt_wenn']['vorschlaege'][0]['satz']], 'beispiel' => '', 'offen' => ['inhalte']];
    $hilfe25 = $k['haengt']['vorschlaege'] ?? [];
    foreach (['leer' => [], 'gefüllt' => [$hilfe25[0]['satz'] ?? '', end($hilfe25)['satz'] ?? '', 'mir fällt kein Schluss ein']] as $art => $haengt) {
        $b25 = ['haengt' => $haengt] + $basis25;
        [$s1, $d1] = anfrage($url, ['nachrichten' => [...$g25['verlauf'], ['role' => 'user', 'content' => json_encode($b25, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g25['siegel']]);
        [$s2, $d2] = anfrage($url, ['bauen' => $b25]);
        foreach (['Zuordnung' => [$s1, (string)($d1['antwort']['prompt'] ?? '')], 'ohne KI' => [$s2, (string)($d2['prompt'] ?? '')]] as $wie => [$st, $pr]) {
            $wege25["$weg, Hilfe $art, $wie"] = [$st, $pr, $b25];
        }
    }
}
proc_terminate($p25);
$schein42 = array_column(schein_rest('london')['haengt']['vorschlaege'], 'satz');
pruefe('Vorbereitung: bei der Bewerbung entfällt WOZU (schon gesetzt, keine Frage), bei London kommt die Frage zur Person',
    trim((string)($wege25['WOZU entfällt, Hilfe leer, Zuordnung'][2]['wozu'] ?? '')) === schein_rest('bewerbung')['wozu']['schon']
    && end($wege25['Hilfe-Frage, Hilfe gefüllt, ohne KI'][2]['haengt']) === 'mir fällt kein Schluss ein'
    && in_array(end($schein42), $wege25['Hilfe-Frage, Hilfe gefüllt, ohne KI'][2]['haengt'], true));
foreach ($wege25 as $name => [$st, $pr, $b25]) {
    $mk = $konzept($pr);
    $hg = prompt_zerlegen($pr)['HINTERGRUND'] ?? '';
    $hilfe_da = array_filter($b25['haengt'], fn($h) => !str_contains(mb_strtolower($hg), mb_strtolower(rtrim($h, '.')))) === [];
    pruefe("Sieben Bausteine ($name): genau AUFGABE, WOZU, HINTERGRUND, FORM, EHRLICHKEIT, PASST WENN, ERST FRAGEN, keine Lücke, feste Sätze vom Server; WOZU steht vollständig da, die Hilfe-Antwort im HINTERGRUND",
        $st === 200 && $mk === [] && array_keys(prompt_zerlegen($pr)) === BAUSTEINE && prompt_luecken($pr) === []
        && str_contains($pr, "\nWOZU: " . rtrim($b25['wozu'], '.')) && $hilfe_da, "Status $st " . implode('; ', $mk) . "\n$pr");
}

// Eine Antwort nur aus Zeichen des Stoffs ist eine Antwort
$zv = [['knopf' => 'Ich verwechsle Säure und Base'], ['knopf' => 'Ich weiß nicht, was entsteht'], ['knopf' => 'Ich fange bei null an']];
$zf = fn(string $e, string $s = 'haengt') => ['schritt' => $s, 'frage' => 'Wobei brauchst du am meisten Hilfe?', 'vorschlaege' => $zv, 'gewaehlt' => [], 'eingabe' => $e];
$zl = ['wahl' => [], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'baustein' => ''];
$buchst = 'A, E, I, O, U, M, L, R, S, N, T, H, F, W';
foreach (['h+ und oh-' => [[], 'h+ und oh-'], $buchst => [[], $buchst], 'b und d' => [[], 'b und d'], 'b/d' => [[], 'b/d'], '2, b und d' => [[2], 'b und d'],
    '1 und 3, H+ und OH-' => [[1, 3], 'H+ und OH-'], 'x² und y=mx+b' => [[], 'x² und y=mx+b'], 'Ca2+' => [[], 'Ca2+']] as $e => [$w, $zs]) {
    $fertig = ['wahl' => $w, 'zusatz' => $zs, 'zurueck' => [], 'frage' => false, 'ziel' => ''];
    pruefe("Zeichen des Stoffs sind eine Antwort, keine Frage zweimal: „{$e}“", deutung_ersatz($zf($e)) === $fertig
        && deutung_pruefen(['zusatz' => $zs] + $zl, $zf($e)) === $fertig && deutung_pruefen(null, $zf($e)) === 'Felder', // ohne Felder liest der Server mit deutung_ersatz()
        json_encode([deutung_ersatz($zf($e)), deutung_pruefen(['zusatz' => $zs] + $zl, $zf($e))], JSON_UNESCAPED_UNICODE));
}
foreach (['x', 'ok-', 'na ja', 'hm', '2', '1 und 3', 'ok', 'k k', '9, b und d', 'was?', 'ich verwechsle b und d', '1+3', ':-)', 'xd'] as $e) {
    pruefe("Keine Zeichen des Stoffs: „{$e}“ liest die Deutung wie bisher", deutung_zeichen($zf($e)) === null);
}
pruefe('Einzelne Buchstaben sind nur beim Stoff eine Antwort, nicht bei der FORM', deutung_zeichen($zf('a und b', 'form')) === null);

// Fällt die Deutung der KI aus, bleibt ein Wunsch mit „ob“-Nebensatz Inhalt (Fall 17); Erzählung und Unsicherheit bleiben draußen
$ob = 'ehrliche bewertung nach den 4 bereichen vom matura-raster und ob ich die arbeitsaufträge einzeln erfüllt hab';
$ob_e = deutung_ersatz($zf($ob, 'wozu'));
pruefe('Ersatz ohne KI: ein Wunsch mit „ob ich … hab“ ist eine Antwort, keine Frage zweimal', $ob_e['frage'] === false && $ob_e['zusatz'] === $ob, json_encode($ob_e, JSON_UNESCAPED_UNICODE));
foreach (['weiß nicht ob ich das verstanden hab', 'heute hab ich mein heft vergessen', 'keine ahnung ob ich das war'] as $e) {
    pruefe("Erzählung und Unsicherheit sind weiter kein Inhalt: „{$e}“", deutung_ersatz($zf($e, 'wozu'))['zusatz'] === '');
}
pruefe('Ersatz ohne KI: eine zu große Nummer allein ist weiter kein Inhalt', deutung_ersatz($zf('die 5'))['zusatz'] === '' && deutung_ersatz($zf('die 5 bitte'))['zusatz'] === ''
    && deutung_ersatz($zf('die 2 bitte')) === ['wahl' => [2], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'ziel' => '']);

// Die Menge der Antwort nur einmal, auch wenn sie im Freifeld der Eckdaten steht (Entscheidung fragen)
$uz = fn(string $knopf, string $eck) => antwort_absichern(['umfang' => ['frage' => 'Wie viel?', 'betont' => 'viel', 'warum' => 'w', 'empfohlen' => false,
    'vorschlaege' => [['knopf' => $knopf, 'satz' => "Es sind $knopf."], ['knopf' => $knopf, 'satz' => "Es sind $knopf."]]]], form_schema(), 'x', "Gewählt:\n" . ANFRAGE3_ECKDATEN . " $eck\nINHALTE: 20 Karten")['umfang']['frage'] === '';
foreach ([['20 Lernkarten', 'etwa 15 stück, test ist in 2 wochen'], ['20 Lernkarten', '15 karten'], ['10 Wochen', 'abgabe in 16 wochen'], ['8 bis 10 Folien', 'max 6 folien'],
    ['200 Wörter', 'ca. 150 wörter'], ['10 Karteikarten', 'test mittwoch, ca 15 stück'], ['10 Karteikarten', 'rund 15 stück'], ['20 Lernkarten', 'zirka 15 karten'], ['10 Lernkarten', 'fünfzehn Lernkarten'], ['1 Seite', 'höchstens 2 Seiten']] as [$k, $e]) {
    pruefe("Umfang nur einmal: „{$k}“ entfällt nach „{$e}“", $uz($k, $e));
}
foreach ([['200 Wörter', 'ich hab 3 fragen dazu'], ['20 Lernkarten', 'test ist in 2 wochen'], ['10 Übungsaufgaben', '10 Minuten pro Tag'], ['20 Lernkarten', 'keine Angabe'],
    ['10 Folien', 'die folien sind für montag'], ['5 Aufgaben', '2 stunden und 3 kapitel'],
    // Die Zahl misst etwas anderes als die Antwort: Sätze des Servers zu Material und Lage, Getipptes über das Buch oder die Person; Zufall am Wortende
    ['2 Seiten', 'Meine Arbeit ist 3 Seiten lang.'], ['10 Aufgaben', 'Meine Arbeit umfasst 12 Aufgaben.'], ['20 Minuten', 'Ich habe pro Tag 30 Minuten zum Lernen.'],
    ['2 Seiten', 'das buch hat 200 seiten'], ['10 Aufgaben', '2 aufgaben hab ich schon falsch gehabt'], ['3 Absätze', '10 Sätze'], ['2 und mehr Seiten', '3 und 4 kapitel']] as [$k, $e]) {
    pruefe("Umfang bleibt offen: „{$k}“ neben „{$e}“", !$uz($k, $e));
}
$zwei_eck = fn(string $alt, string $neu) => "Gewählt:\nAUFGABE: A\n" . ANFRAGE3_ECKDATEN . " $alt\nGewählt:\n" . ANFRAGE3_ECKDATEN . " $neu\nINHALTE: x";
pruefe('Eckdaten nach „zurück“ geändert: es gilt nur die letzte Zeile (Umfang, PASST WENN)', !umfang_genannt([['knopf' => '20 Karten']], $zwei_eck('15 karten', 'keine Angabe'))
    && umfang_genannt([['knopf' => '20 Karten']], $zwei_eck('keine Angabe', '15 karten')) && eckdaten_zeile($zwei_eck('a', 'b')) === 'b' && eckdaten_zeile('x') === '');
require_once dirname(TESTS) . '/lib/server/auswerten.php'; // nur Funktionen
$nb = fn(string ...$t) => antwort_bezug(array_map(fn($x) => ['role' => 'user', 'content' => $x], $t));
$lz = "Gewählt:\nAUFGABE: A\n" . ANFRAGE3_ECKDATEN . ' Der Test ist in 1 Woche.';
pruefe('„lage“ darf die Eckdaten aufgreifen, Anfrage 3 leitet andere Mengen daraus ab: kontext mit und ohne die Zeile', str_contains($nb('idee', $lz)['kontext'], '1 Woche')
    && !str_contains($nb('idee', $lz, "Gewählt:\n" . ANFRAGE3_ECKDATEN . ' Der Test ist in 1 Woche.')['kontext'], '1 Woche'));
$ablauf = (string)shell_exec('node ' . escapeshellarg(TESTS . '/seite/ablauf.mjs') . ' 2>&1');
pruefe('Ablauf der Seite mit node (tests/seite/ablauf.mjs): „zurück“, späte Antworten, geänderte Eckdaten', str_contains($ablauf, 'ok normaler Weg') && !str_contains($ablauf, 'FEHLER') && !str_contains($ablauf, 'Error'), $ablauf);

// Der Teil „lage“ von Anfrage 2 kennt die Eckdaten (Entscheidung fragen), auf der Seite und im Messlauf
require_once TESTS . '/messlauf/anfragetexte.php';
$t2 = text2(['aufgabe' => 'A', 'eckdaten' => ['saetze' => ['Der Test ist in 1 Woche.'], 'eigen' => 'schularbeit']], null, true);
pruefe('Anfrage 2: „lage“ startet nach den Eckdaten und kennt sie, „inhalte“ nicht', $t2 === "Gewählt:\nAUFGABE: A\n" . ANFRAGE3_ECKDATEN . ' Der Test ist in 1 Woche. schularbeit'
    && text2(['aufgabe' => 'A'], null, true) === "Gewählt:\nAUFGABE: A\n" . ANFRAGE3_ECKDATEN . ' keine Angabe' && text2(['aufgabe' => 'A', 'eckdaten' => ['eigen' => 'x']], null) === "Gewählt:\nAUFGABE: A"
    && str_contains($seite25, "if(s.schritt<=IDX.eckdaten||eigeneAufgabe()&&!hat2('inhalte')) return;"));
