<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 26

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/eckdaten.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Fakten zuerst (Entscheidung ablauf): Pflicht-Stichwort und Eckdaten aus Anfrage 1, der Server prüft nur die Struktur ----------
echo "\nStichwort und Eckdaten (Entscheidung ablauf)\n";
pruefe('Eckdaten-Zahl: ganze Zahl, Komma, ½ und 1½; leer, 0, Text, zu groß, Zahl statt Text und „1,5½“ gelten nicht',
    eckdaten_zahl('5') === 5.0 && eckdaten_zahl('0,5') === 0.5 && eckdaten_zahl('½') === 0.5 && eckdaten_zahl('1½') === 1.5 && eckdaten_zahl(' 30 ') === 30.0
    && eckdaten_zahl((string)ECKDATEN_ZAHL_MAX) === (float)ECKDATEN_ZAHL_MAX && eckdaten_zahl((string)(ECKDATEN_ZAHL_MAX + 1)) === null
    && eckdaten_zahl('') === null && eckdaten_zahl('0') === null && eckdaten_zahl('fünf') === null && eckdaten_zahl(5) === null && eckdaten_zahl('1,5½') === null
    && eckdaten_zahl('5 Minuten') === null);
// Einzahl und Mehrzahl (Entscheidung fragen): ein Satz je Art für jede Zahl; der Wert ist nie Subjekt, nur die Einheit richtet sich nach der Zahl
$eins = []; $fuenf = [];
$einheit_von = fn(string $art, string $zahl) => !empty(ECKDATEN_ARTEN[$art]['sache']) ? ($zahl === '1' ? 'Aufgabe' : 'Aufgaben') : array_key_first(ECKDATEN_ARTEN[$art]['einheiten']);
foreach (ECKDATEN_ARTEN as $art => $d) {
    if (isset($d['knoepfe'])) continue;
    $eins[$art] = eckdaten_satz(['art' => $art, 'zahl' => '1', 'einheit' => $einheit_von($art, '1')]);
    $fuenf[$art] = eckdaten_satz(['art' => $art, 'zahl' => '5', 'einheit' => $einheit_von($art, '5')]);
}
$ohne_wert = fn(string $x, array $e) => str_replace(eckdaten_wert_text($e, !empty(ECKDATEN_ARTEN[$e['art']]['dativ'])), '{wert}', $x);
$gleich = array_filter(array_keys($eins), fn($a) => $ohne_wert($eins[$a], ['art' => $a, 'zahl' => '1', 'einheit' => $einheit_von($a, '1')])
    === $ohne_wert($fuenf[$a], ['art' => $a, 'zahl' => '5', 'einheit' => $einheit_von($a, '5')]));
pruefe('Einzahl/Mehrzahl (Entscheidung fragen): jede Art hat einen Satz für jede Zahl (kein Sonderfall für 1), nur die Einheit folgt der Zahl; „1“ und „½“ in der Einzahl, Dezimalzahl und mehr als 1 in der Mehrzahl',
    count($gleich) === count($eins) && !array_filter(ECKDATEN_ARTEN, fn($d) => count(array_diff(array_keys($d), ['bezug', 'einheiten', 'sache', 'satz', 'dativ', 'warten', 'knoepfe'])) > 0)
    && $eins['anzahl'] === 'Die Antwort umfasst 1 Aufgabe.' && $fuenf['anzahl'] === 'Die Antwort umfasst 5 Aufgaben.'
    && $eins['textlaenge'] === 'Der Text ist 1 Wort lang.' && $eins['bis_test'] === 'Der Test ist in 1 Tag.' && $fuenf['bis_test'] === 'Der Test ist in 5 Tagen.'
    && eckdaten_satz(['art' => 'textlaenge', 'zahl' => '½', 'einheit' => 'seite']) === 'Der Text ist ½ Seite lang.'
    && eckdaten_satz(['art' => 'textlaenge', 'zahl' => '0,5', 'einheit' => 'seite']) === 'Der Text ist 0,5 Seiten lang.'
    && eckdaten_satz(['art' => 'textlaenge', 'zahl' => '1½', 'einheit' => 'seite']) === 'Der Text ist 1½ Seiten lang.'
    && eckdaten_knoepfe('redezeit', [['zahl' => '1', 'einheit' => 'minute'], ['zahl' => '5', 'einheit' => 'minute']])[0]['warten'] === '1 Minute Redezeit',
    json_encode([$eins, $fuenf], JSON_UNESCAPED_UNICODE));
pruefe('Eckdaten-Wert: {art, zahl, einheit} mit Einheit aus der Liste der Art oder {art, knopf} mit festem Knopf; sonst ungültig',
    eckdaten_wert_gueltig(['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute']) && eckdaten_wert_gueltig(['art' => 'wer_praesentiert', 'knopf' => 'zu zweit'])
    && !eckdaten_wert_gueltig(['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'seite']) && !eckdaten_wert_gueltig(['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute', 'x' => 1])
    && !eckdaten_wert_gueltig(['art' => 'wer_praesentiert', 'knopf' => 'zu dritt']) && !eckdaten_wert_gueltig(['art' => 'erfunden', 'zahl' => '5', 'einheit' => 'minute'])
    && !eckdaten_wert_gueltig(['art' => 'redezeit', 'zahl' => 5, 'einheit' => 'minute']) && !eckdaten_wert_gueltig('Die Präsentation dauert 5 Minuten.'));
pruefe('Eckdaten-Satz: Einzahl bis einschließlich 1, darüber Mehrzahl; Knopf-Arten mit festem Satz',
    eckdaten_satz(['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute']) === 'Die Präsentation dauert 5 Minuten.'
    && eckdaten_satz(['art' => 'textlaenge', 'zahl' => '½', 'einheit' => 'seite']) === 'Der Text ist ½ Seite lang.'
    && eckdaten_satz(['art' => 'bis_test', 'zahl' => '1', 'einheit' => 'woche']) === 'Der Test ist in 1 Woche.'
    && eckdaten_satz(['art' => 'bis_test', 'zahl' => '1½', 'einheit' => 'woche']) === 'Der Test ist in 1½ Wochen.'
    && eckdaten_satz(['art' => 'wer_praesentiert', 'knopf' => 'allein']) === 'Ich halte die Präsentation allein.'
    && eckdaten_satz(['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'seite']) === null);
$ek = fn(string $art, array ...$w) => eckdaten_knoepfe($art, array_map(fn($x) => ['zahl' => $x[0], 'einheit' => $x[1]], $w), 'Wie viele Folien sollen es sein?');
$ekz = fn(array $k) => array_map(fn($x) => $x['gross'] . '|' . $x['klein'], $k);
pruefe('Wertprüfung: gültige Werte werden Knöpfe mit Zahl groß, Einheit klein, Satz und kurzer Form für die Wartekarte',
    $ekz($ek('redezeit', ['3', 'minute'], ['5', 'minute'], ['10', 'minute'])) === ['3|Minuten', '5|Minuten', '10|Minuten']
    && $ek('redezeit', ['3', 'minute'], ['5', 'minute'])[1]['satz'] === 'Die Präsentation dauert 5 Minuten.'
    && $ek('redezeit', ['3', 'minute'], ['5', 'minute'])[1]['warten'] === '5 Minuten Redezeit'
    && $ek('redezeit', ['3', 'minute'], ['5', 'minute'])[1]['wert'] === ['art' => 'redezeit', 'zahl' => '5', 'einheit' => 'minute', 'bezug' => 'antwort']
    && $ekz($ek('textlaenge', ['½', 'seite'], ['1', 'seite'])) === ['½|Seite', '1|Seite'],
    json_encode($ek('redezeit', ['3', 'minute'], ['5', 'minute']), JSON_UNESCAPED_UNICODE));
pruefe('Wertprüfung: nicht steigend, zwei gleiche, fremde Einheit, zu wenige oder zu viele Werte, Zahl als Zahl: die Frage fällt durch',
    $ek('redezeit', ['10', 'minute'], ['5', 'minute']) === [] && $ek('anzahl', ['5', 'folie'], ['5', 'folie']) === []
    && $ek('redezeit', ['3', 'minute'], ['5', 'seite']) === [] && $ek('redezeit', ['3', 'minute']) === []
    && $ek('anzahl', ['5', 'folie'], ['10', 'folie'], ['15', 'folie'], ['20', 'folie']) === []
    && eckdaten_knoepfe('redezeit', [['zahl' => 3, 'einheit' => 'minute'], ['zahl' => 5, 'einheit' => 'minute']]) === []
    && eckdaten_knoepfe('redezeit', 'drei') === [] && eckdaten_knoepfe('erfunden', [['zahl' => '3', 'einheit' => 'minute']]) === []
    && count($ek('anzahl', ['5', 'folie'], ['10', 'folie'], ['15', 'folie'])) === ECKDATEN_WERTE[1] && count($ek('anzahl', ['5', 'folie'], ['10', 'folie'])) === ECKDATEN_WERTE[0]);
pruefe('Abschlussfrage (Entscheidung fragen): „nichts“, „nein“, „passt so“, „weiter“, „egal“, „mach fertig“ fügen nichts hinzu; ein echter Wunsch bleibt, auch mit „nichts“ darin',
    array_map(fn($x) => ergaenzung_text(['ergaenzung' => $x]), ['nichts', 'Nein.', 'passt so', 'weiter', 'egal', 'mach fertig', 'nö danke']) === array_fill(0, 7, '')
    && ergaenzung_text(['ergaenzung' => 'Skonto muss dabei sein']) === 'Skonto muss dabei sein'
    && ergaenzung_text(['ergaenzung' => 'nichts über Malta vergessen']) === 'nichts über Malta vergessen' && ergaenzung_text([]) === ''
    && ergaenzung_text(['ergaenzung' => '2']) === '' && ergaenzung_text(['ergaenzung' => ' 3. ']) === '' && ergaenzung_text(['ergaenzung' => '2 Seiten']) === '2 Seiten');
pruefe('Eckdaten im Wochentakt (n3, Rang 1): tage_pro_woche setzt den Satz im Dativ, Einzahl und Mehrzahl passen',
    eckdaten_satz(['art' => 'tage_pro_woche', 'zahl' => '3', 'einheit' => 'tag', 'bezug' => 'lage']) === 'Ich habe pro Woche an 3 Tagen Zeit dafür.'
    && eckdaten_satz(['art' => 'tage_pro_woche', 'zahl' => '1', 'einheit' => 'tag', 'bezug' => 'lage']) === 'Ich habe pro Woche an 1 Tag Zeit dafür.'
    && eckdaten_satz(['art' => 'tage_pro_woche', 'zahl' => '3', 'einheit' => 'minute', 'bezug' => 'lage']) === null
    && $ekz($ek('tage_pro_woche', ['2', 'tag'], ['3', 'tag'], ['5', 'tag'])) === ['2|Tage', '3|Tage', '5|Tage']);
pruefe('Wertprüfung: Umrechnung (Tag, Woche, Monat; Minute, Stunde) zählt für steigend; nicht umrechenbare Einheiten nur einheitlich',
    $ekz($ek('bis_test', ['3', 'tag'], ['1', 'woche'], ['2', 'woche'])) === ['3|Tage', '1|Woche', '2|Wochen']
    && $ek('bis_test', ['10', 'tag'], ['1', 'woche']) === [] && count($ek('bis_test', ['1', 'woche'], ['10', 'tag'])) === 2
    && $ek('lernzeit_pro_tag', ['90', 'minute'], ['1', 'stunde']) === [] && count($ek('lernzeit_pro_tag', ['30', 'minute'], ['1', 'stunde'])) === 2
    && $ek('textlaenge', ['½', 'seite'], ['300', 'wort']) === [] && $ek('textlaenge', ['300', 'wort'], ['1', 'seite']) === []
    && $ekz($ek('textlaenge', ['100', 'wort'], ['200', 'wort'])) === ['100|Wörter', '200|Wörter']);
pruefe('Wertprüfung: Arten ohne Zahl haben feste Knöpfe vom Server, Werte der KI zählen nicht',
    array_column(eckdaten_knoepfe('wer_praesentiert', null), 'gross') === ['allein', 'zu zweit', 'Gruppe']
    && array_column(eckdaten_knoepfe('wer_praesentiert', [['zahl' => '9', 'einheit' => 'x']]), 'gross') === ['allein', 'zu zweit', 'Gruppe']
    && array_column(eckdaten_knoepfe('versand', []), 'satz') === array_values(ECKDATEN_ARTEN['versand']['knoepfe']));
// Eckdaten-Seite je AUFGABE-Vorschlag
$es1 = eckdaten_seite(['warum' => 'w', 'fragen' => [$es_frage('redezeit', 'Wie lange sprichst du?', ['3', 'minute'], ['5', 'minute'])]]);
pruefe('Eckdaten-Seite: zwei Fragen unter „Noch zwei kurze Fragen“, eine Frage ist selbst die Überschrift',
    $es2['titel'] === ECKDATEN_UEBERSCHRIFT && $es2['betont'] === ECKDATEN_UEBERSCHRIFT_BETONT && $es2['warum'] === 'Dann weiß die KI, wie viele Folien passen.'
    && array_column($es2['fragen'], 'art') === ['redezeit', 'wer_praesentiert'] && $es2['frei'] === ''
    && $es1['titel'] === 'Wie lange sprichst du?' && $es1['betont'] === '' && count($es1['fragen']) === 1,
    json_encode($es2, JSON_UNESCAPED_UNICODE));
$es_durch = eckdaten_seite(['warum' => 'w', 'fragen' => [$es_frage('anzahl', 'Wie viele Folien?', ['5', 'folie'], ['5', 'folie'])]]);
$es_halb = eckdaten_seite(['warum' => 'w', 'fragen' => [$es_frage('redezeit', 'Wie lange?', ['10', 'minute'], ['5', 'minute']), $es_frage('wer_praesentiert', 'Mit wem?')]]);
pruefe('Eckdaten-Seite: fällt die Prüfung durch, entfällt die Reihe; bleibt keine, zeigt die Seite die Frage nur mit dem Freifeld',
    $es_durch['fragen'] === [] && $es_durch['frei'] === 'Wie viele Folien?' && $es_durch['titel'] === 'Wie viele Folien?'
    && array_column($es_halb['fragen'], 'art') === ['wer_praesentiert'] && $es_halb['frei'] === '' && $es_halb['titel'] === 'Mit wem?',
    json_encode([$es_durch, $es_halb], JSON_UNESCAPED_UNICODE));
$es_offen = ['titel' => ECKDATEN_FRAGE_OFFEN, 'betont' => ECKDATEN_FRAGE_OFFEN_BETONT, 'warum' => ECKDATEN_WARUM_OFFEN, 'fragen' => [], 'frei' => ECKDATEN_FRAGE_OFFEN, 'frei_art' => '', 'frei_bezug' => '', 'weitere' => ''];
pruefe('N4 (Entscheidung eckdaten-und-form): ohne Fragen, mit fremder Art, leerer Frage oder Unsinn entfällt die Eckdaten-Seite nicht, sie fragt mit dem Freifeld nach Zahlen; doppelte Art zählt einmal; höchstens zwei Fragen',
    eckdaten_seite(['warum' => '', 'fragen' => []]) === $es_offen && eckdaten_seite(null) === $es_offen && eckdaten_seite('x') === $es_offen
    && eckdaten_seite(['fragen' => [$es_frage('erfunden', 'Was?', ['1', 'minute'], ['2', 'minute'])]]) === $es_offen
    && eckdaten_seite(['fragen' => [$es_frage('redezeit', '', ['1', 'minute'], ['2', 'minute'])]]) === $es_offen
    && count(eckdaten_seite(['fragen' => [$es_frage('wer_praesentiert', 'A?'), $es_frage('wer_praesentiert', 'B?')]])['fragen']) === 1
    && count(eckdaten_seite(['fragen' => [$es_frage('wer_praesentiert', 'A?'), $es_frage('versand', 'B?'), $es_frage('redezeit', 'C?', ['1', 'minute'], ['2', 'minute'])]])['fragen']) === ECKDATEN_FRAGEN_MAX);
$ev_start = fn(array $fragen) => ['aufgabe' => ['frage' => 'f', 'betont' => '', 'warum' => '', 'empfohlen' => false, 'vorschlaege' => [['knopf' => 'Vergleich', 'satz' => 'Vergleich mir die zwei Betriebe.',
    'luecke' => ['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => []], 'eckdaten' => ['warum' => 'w', 'fragen' => $fragen]]]]];
$ev_m = fn(array $fragen) => array_values(array_filter(antwort_maengel($ev_start($fragen), start_schema(), 'pflichtpraktikum hotel oder agentur'), fn($m) => str_contains($m, 'Eckdaten:')));
$ev_zwei = $ev_m([$es_frage('budget', 'Was zahlt das Hotel?', ['800', 'euro'], ['1000', 'euro']), $es_frage('budget', 'Was zahlt die Agentur?', ['800', 'euro'], ['1000', 'euro'])]);
pruefe('Eckdaten je Art eine Frage (Entscheidung wirkung-messen): eine zweite Frage derselben Art und mehr als zwei Fragen fallen nicht still weg, sie sind ein Mangel und lösen die eine Nachfrage aus',
    count($ev_zwei) === 1 && str_starts_with($ev_zwei[0], 'aufgabe 1: Eckdaten: zwei Fragen mit art budget') && maengel_neu_fragen($ev_zwei)
    && count($ev_m([$es_frage('redezeit', 'A?', ['1', 'minute'], ['2', 'minute']), $es_frage('wer_praesentiert', 'B?'), $es_frage('versand', 'C?')])) === 1
    && $ev_m([$es_frage('redezeit', 'A?', ['1', 'minute'], ['2', 'minute']), $es_frage('wer_praesentiert', 'B?'), $es_frage('quatsch', '')]) === []
    && count($ev_ow = $ev_m([$es_frage('redezeit', 'Wie lange?', ['5', 'minute'], ['10', 'minute']), $es_frage('budget', 'Wie viel Geld?')])) === 1 && str_contains($ev_ow[0], 'Frage „Wie viel Geld?“ ohne gültige werte')
    && $ev_m([$es_frage('budget', 'Wie viel Geld?')]) === [] && count($ev_m([$es_frage('redezeit', 'Wie lange?'), $es_frage('budget', 'Wie viel Geld?')])) === 1 && $ev_m([$es_frage('redezeit', 'Wie lange?', ['5', 'minute'], ['10', 'minute']), $es_frage('wer_praesentiert', 'Mit wem?')]) === []
    && ($ev_n2 = antwort_nachfrage([['role' => 'user', 'content' => 'x']], ['inhalte' => ['frage' => '', 'betont' => '', 'warum' => '', 'empfohlen' => false, 'vorschlaege' => []],
        'luecke' => ['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => []], 'eckdaten' => ['warum' => 'w', 'fragen' => [$es_frage('budget', 'X?', ['1', 'euro'], ['2', 'euro']), $es_frage('budget', 'Y?', ['1', 'euro'], ['2', 'euro'])]]],
        'x', null, rest_schema('inhalte', true))) !== [] && count($ev_n2) === 3 && str_contains((string)end($ev_n2)['content'], 'eckdaten: zwei Fragen mit art budget')
    && $ev_m([$es_frage('budget', 'Was zahlt das Hotel?', ['800', 'euro'], ['1000', 'euro']), $es_frage('zeitraum', 'Wie lange?', ['4', 'woche'], ['8', 'woche'])]) === []
    && $ev_m([$es_frage('budget', '', ['800', 'euro'], ['1000', 'euro']), $es_frage('budget', 'Was zahlt die Agentur?', ['800', 'euro'], ['1000', 'euro'])]) === []
    && eckdaten_verworfen(['fragen' => [$es_frage('budget', 'X?'), $es_frage('budget', 'Y?')]]) !== [] && eckdaten_verworfen(null) === []
    && str_contains($sp_txt, 'je mit einer anderen art aus der Liste, nie zwei mit derselben')
    && str_contains($sp_txt, 'Diese Werte fragt die Lücke, etwa „Was kostet welche Möglichkeit?“, nicht die Eckdaten.') && !str_contains($sp_txt, 'eine Frage je Möglichkeit'),
    json_encode($ev_zwei, JSON_UNESCAPED_UNICODE));
pruefe('Lücke: Frage, Betonung nur wenn in der Frage, Beispiele ohne Leeres und Doppeltes, höchstens LUECKE_BEISPIELE; ohne Frage keine Lücke',
    luecke_seite(['frage' => 'Welcher Beruf?', 'betont' => 'Beruf?', 'warum' => 'Den Beruf weißt nur du.', 'beispiele' => ['Tischler/in', ' Tischler/in ', '', 'Friseur/in', 'Koch/Köchin']])
        === ['frage' => 'Welcher Beruf?', 'betont' => 'Beruf?', 'warum' => 'Den Beruf weißt nur du.', 'beispiele' => ['Tischler/in', 'Friseur/in']]
    && luecke_seite(['frage' => 'Welcher Beruf?', 'betont' => 'Stoff', 'warum' => '', 'beispiele' => []])['betont'] === ''
    && luecke_seite(['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => ['x']]) === null && luecke_seite(null) === null);
pruefe('Anfrage 1 für die Seite: je AUFGABE-Vorschlag Lücke und Eckdaten-Seite in der Form der Seite; zwei gleiche Werte lassen nur das Freifeld',
    $af['aufgabe']['vorschlaege'][0]['luecke'] === null && $af['aufgabe']['vorschlaege'][0]['eckdaten']['titel'] === ECKDATEN_UEBERSCHRIFT
    && $af['aufgabe']['vorschlaege'][1]['eckdaten']['frei'] === 'Wie viele Folien sollen es sein?' && $af['aufgabe']['vorschlaege'][2]['eckdaten']['frei'] === ECKDATEN_FRAGE_OFFEN
    && aufgabe_fakten(schein_start('lernen'))['aufgabe']['vorschlaege'][0]['luecke']['beispiele'] === ['Französische Revolution', 'Erster Weltkrieg'],
    json_encode($af['aufgabe']['vorschlaege'][1], JSON_UNESCAPED_UNICODE));
