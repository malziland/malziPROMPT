<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 11

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/deutung.php';
require TESTS . '/hilfen/beispiele/konzept.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Baustein-Konzept inhaltlich: jeder Inhalt in dem Baustein, dessen Zweck er erfüllt ----------
// Gegenproben je Verstoßart (Runde 19): fällt auf (konzept_maengel) und wird beim Bauen verschoben (bau_ordnen in prompt_teile).
echo "Baustein-Konzept inhaltlich\n";
pruefe('Konzept: richtiger Prompt hat keinen Befund (Gegenprobe)', konzept_maengel(prompt_bauen($basis)) === [], implode('; ', konzept_maengel(prompt_bauen($basis))));
$verstoesse = [
    'Menge in AUFGABE' => [['aufgabe' => 'Erstell mir ein Übungsblatt mit 15 gemischten Aufgaben.'], 'AUFGABE', '/15/u', 'FORM'],
    'Menge als Satzglied in AUFGABE' => [['aufgabe' => 'Erstell mir 10 Quizfragen zum Herz.'], 'AUFGABE', '/10/u', 'FORM'],
    'Länge in AUFGABE' => [['aufgabe' => 'Schreib mir einen Aufsatz über den Sommer mit 300 Wörtern.'], 'AUFGABE', '/300 Wörtern/u', 'FORM'],
    'Stil in AUFGABE' => [['aufgabe' => 'Erkläre mir die Französische Revolution in einfachen Worten.'], 'AUFGABE', '/einfachen Worten/u', 'FORM'],
    'Stilwort in AUFGABE' => [['aufgabe' => 'Erklär mir die wichtigsten Themen kurz.'], 'AUFGABE', '/kurz/iu', 'FORM'],
    'Lösungen in AUFGABE' => [['aufgabe' => 'Erstell mir ein Übungsblatt mit Lösungen.', 'form' => 'Höchstens 200 Wörter.'], 'AUFGABE', '/Lösungen/u', 'FORM'],
    'Zweck in FORM' => [['form' => 'Schreibe jede Lösung einzeln auf, damit ich selber üben kann.'], 'FORM', '/selber üben/u', 'WOZU'],
    'eigenes Tun in FORM' => [['form' => 'Nur die Aufgaben, ich rechne selbst.'], 'FORM', '/rechne selbst/u', 'WOZU'],
    'Unsicherheit als Stoff' => [['inhalte' => ['Weiß nicht einfach allgemein Buddhismus']], 'HINTERGRUND', '/Weiß nicht/u', ''],
    'Menge unter den Inhalten' => [['inhalte' => ['Bruchrechnen', '10 Aufgaben']], 'HINTERGRUND', '/10 Aufgaben/u', 'FORM'],
    'Wunsch im HINTERGRUND, der schon in der AUFGABE steht' => [['hintergrund_satz' => 'Ich brauche ein Übungsblatt.'], 'HINTERGRUND', '/brauche/u', ''],
];
foreach ($verstoesse as $art => [$w, $von, $muster, $nach]) {
    $falsch = prompt_text(['AUFGABE' => satz($w['aufgabe'] ?? $basis['aufgabe']), 'WOZU' => $basis['wozu'],
        'HINTERGRUND' => 'Ich gehe in Österreich in die 8. Schulstufe (4. Klasse Mittelschule). ' . (isset($w['hintergrund_satz']) ? $w['hintergrund_satz'] . ' ' : '')
            . SATZ_ANGABEN . ' ' . implode(', ', $w['inhalte'] ?? $basis['inhalte']) . '.',
        'FORM' => $w['form'] ?? $basis['form'], 'EHRLICHKEIT' => FIXSATZ_EHRLICHKEIT, 'PASST WENN' => 'Jede Aufgabe hat eine Nummer. ' . FIXSATZ_PRUEFEN, 'ERST FRAGEN' => FIXSATZ_ERST_FRAGEN]);
    $gebaut = prompt_bauen($w + $basis);
    $km = konzept_maengel($falsch);
    $richtig = !preg_match($muster, $teil($gebaut, $von)) && ($nach === '' || preg_match($muster, $teil($gebaut, $nach)));
    pruefe("Konzept: $art fällt auf und wird beim Bauen verschoben", $km !== [] && $richtig && konzept_maengel($gebaut) === [] && prompt_luecken($gebaut) === [],
        implode('; ', $km) . "\n$gebaut");
}
$gegen = ['aufgabe' => 'Gib mir einfach die Lösungen zu den Aufgaben.', 'wozu' => 'Ich will selbst rechnen und dann mit den Lösungen vergleichen.',
    'hintergrund_satz' => 'Es geht um die Übungen zum Past Tense. Ich brauche Hilfe in Mathe.', 'form' => 'Kurz, Schritt für Schritt.'] + $basis;
pruefe('Konzept, Gegenproben: Füllwort „einfach“, Lösungen als Gegenstand, „mit den Lösungen vergleichen“ in WOZU, „Es geht um“, „Hilfe in“, Stil in FORM sind kein Befund',
    konzept_maengel(prompt_bauen($gegen)) === [] && $teil(prompt_bauen($gegen), 'AUFGABE') === 'Gib mir einfach die Lösungen zu den Aufgaben.', implode('; ', konzept_maengel(prompt_bauen($gegen))));
$hilfe = ['hintergrund_satz' => 'Es geht um Beton. Ich brauche am meisten Hilfe bei Festigkeitsklassen. Ich brauche vor allem Hilfe beim Wasser-Zement-Wert.'] + $basis;
$wunsch = ['hintergrund_satz' => 'Es geht um Beton. Ich brauche eine Zusammenfassung als Hilfe.'] + $basis;
pruefe('Konzept: Die Antwort auf „Wobei brauchst du am meisten Hilfe?“ im HINTERGRUND ist Lage, kein Wunsch (Entscheidung fragen); ein Ergebnis-Wunsch fällt weiter auf',
    !preg_grep('/Wunsch/u', konzept_maengel(prompt_bauen($hilfe))) && (bool)preg_grep('/Wunsch/u', konzept_maengel(prompt_bauen($wunsch))),
    implode('; ', konzept_maengel(prompt_bauen($hilfe))) . ' | ' . implode('; ', konzept_maengel(prompt_bauen($wunsch))));
$nur_zweck = prompt_bauen(['form' => 'Damit ich selber üben kann.'] + $basis);
pruefe('Konzept: Bliebe der Baustein leer, wird nicht verschoben; der Befund bleibt (keine Lücke)', prompt_luecken($nur_zweck) === [] && (bool)preg_grep('/FORM: Zweck/u', konzept_maengel($nur_zweck)), $nur_zweck);
$fuell = prompt_bauen(['form' => 'Eh dass ich selber üben kann.'] + $basis);
pruefe('Konzept: Bliebe nur ein Füllwort („Eh.“), wird nicht verschoben; der Befund bleibt (Runde 19 S1 2)',
    $teil($fuell, 'FORM') !== 'Eh.' && (bool)preg_grep('/FORM: Zweck/u', konzept_maengel($fuell)), $fuell);
pruefe('Konzept: Anhang als Vorbild, obwohl die AUFGABE ein Material bearbeitet, fällt auf',
    (bool)preg_grep('/BEISPIEL/u', konzept_maengel(prompt_bauen(['aufgabe' => 'Erklär mir, wie ich die Bildquelle analysiere.', 'beispiel' => 'anhang'] + $basis)))
    && !preg_grep('/BEISPIEL/u', konzept_maengel(prompt_bauen(['aufgabe' => 'Schreib mir einen Brief an die Gemeinde.', 'beispiel' => 'anhang'] + $basis))));
// Geändert mit Entscheidung sieben-bausteine: Hier stand, dass jede Verschiebung zwischen Bausteinen ein harter Mangel des Feinschliffs ist. Seit die KI
// zuordnet, ist Verschieben erlaubt; der Wortmuster-Befund läuft nur als Vermerk mit (KI-Prüfung stillgelegt, Entscheidung sieben-bausteine).
$wk = ['aufgabe' => 'Erklär mir kurz die Französische Revolution.', 'form' => 'Höchstens 200 Wörter.', 'inhalte' => ['Französische Revolution']] + $basis;
$zk = zuordnung_glaetten(['aufgabe' => 'Erklär mir die Französische Revolution.', 'wozu' => 'Ich lerne damit für den Test.', 'lage' => '', 'stoff' => ['Französische Revolution'],
    'form' => 'Erklär sie kurz, in höchstens 200 Wörtern.', 'passt_wenn' => ['Jede Aufgabe hat eine Nummer']], $wk);
pruefe('Zuordnung: Stilwort aus der AUFGABE in FORM verschoben ist kein Mangel (Entscheidung sieben-bausteine)', zuordnung_maengel($zk, $wk, 'französische revolution') === [], implode('; ', zuordnung_maengel($zk, $wk, 'französische revolution')));
pruefe('Zuordnung: das Sicherheitsnetz findet im verschobenen Prompt keinen Konzept-Mangel', konzept_maengel(zuordnung_prompt($wk, $zk)) === [], implode('; ', konzept_maengel(zuordnung_prompt($wk, $zk))));
// Vorschläge: Inhalt im falschen Baustein wird geschnitten, neu gefragt und aufgefüllt statt ersatzlos gestrichen
$vk = start_schema();
$av = ['hinweis' => '', 'aufgabe' => ['frage' => 'Was?', 'betont' => 'Was', 'warum' => 'w', 'empfohlen' => true, 'vorschlaege' => [
    ['knopf' => 'Übungsblatt mit 15 Aufgaben', 'satz' => 'Erstell mir ein Übungsblatt mit 15 Aufgaben.'], ['knopf' => 'Erklär mir Brüche einfach', 'satz' => 'Erklär mir Brüche einfach.'],
    ['knopf' => 'Lernplan', 'satz' => 'Erstell mir einen Lernplan.']]],
    'inhalte' => ['frage' => 'I?', 'betont' => 'I', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => array_fill(0, 3, ['knopf' => 'Brüche', 'satz' => 'Brüche'])],
    'hintergrund_satz' => 'Ich brauche einen Lernplan für Mathe.', 'eigener_text' => ''];
$mv = antwort_maengel($av, $vk, 'mathe brüche');
pruefe('Vorschläge: Menge und Stil in AUFGABE und ein Wunsch im hintergrund_satz sind Mängel, die neu fragen lassen', maengel_neu_fragen($mv)
    && count(preg_grep('/^aufgabe [12]: Konzept/u', $mv)) === 2 && (bool)preg_grep('/^hintergrund_satz: Konzept/u', $mv), implode('; ', $mv));
$nf = antwort_nachfrage([['role' => 'user', 'content' => 'mathe brüche']], $av, 'mathe brüche');
pruefe('Vorschläge: die Nachfrage nennt genau diese Vorschläge und die Regel', count($nf) === 3 && str_contains($nf[2]['content'], '„Übungsblatt mit 15 Aufgaben“') && str_contains($nf[2]['content'], 'ohne Anzahl, Länge, Stil'));
$ab = antwort_absichern($av, $vk, 'mathe brüche');
pruefe('Vorschläge: AUFGABE ohne Menge und Stil, drei Knöpfe, hintergrund_satz ohne Wunsch, Fach bleibt',
    array_column($ab['aufgabe']['vorschlaege'], 'satz') === ['Erstell mir ein Übungsblatt.', 'Erklär mir Brüche.', 'Erstell mir einen Lernplan.'] && $ab['hintergrund_satz'] === 'Es geht um Mathe.',
    json_encode([$ab['aufgabe']['vorschlaege'], $ab['hintergrund_satz']], JSON_UNESCAPED_UNICODE));
$zwei = ['passt_wenn' => ['vorschlaege' => [['knopf' => 'a b', 'satz' => 'a b']]], 'form' => ['vorschlaege' => array_fill(0, 3, ['knopf' => 'x y', 'satz' => 'x y'])]];
$voll = vorschlaege_auffuellen($zwei, ['passt_wenn' => ['vorschlaege' => [['knopf' => 'a b', 'satz' => 'a b'], ['knopf' => 'c d', 'satz' => 'c d'], ['knopf' => 'e f', 'satz' => 'e f']]]]);
pruefe('Vorschläge: gestrichene werden aus der anderen Antwort ersetzt (drei Knöpfe, keiner doppelt)', array_column($voll['passt_wenn']['vorschlaege'], 'knopf') === ['a b', 'c d', 'e f'] && count($voll['form']['vorschlaege']) === 3);
// Deutung (Entscheidung ablauf): Wahl nur mit Beleg, Fehlalarme weg, Zusatz in seinen Baustein
$gf = deutung_pruefen($dt(['frage' => true]), $af('form', '10 aufgaben mit lösungen am ende - speichert ihr das eigentlich?'));
pruefe('Deutung: Gegenfrage neben Inhalt verschluckt den Inhalt nicht, nur der Fragesatz fällt weg', is_array($gf) && $gf['frage'] === false
    && str_contains($gf['zusatz'], '10 aufgaben mit lösungen am ende') && !str_contains($gf['zusatz'], 'speichert'), json_encode($gf, JSON_UNESCAPED_UNICODE));
pruefe('Deutung: reine Gegenfrage bleibt Gegenfrage, auch mit Gedankenstrich', deutung_pruefen($dt(['frage' => true]), $af('form', 'hä - was meinst du damit?'))['frage'] === true
    && deutung_pruefen($dt(['frage' => true]), $af('form', 'wie meinst du das'))['frage'] === true);
pruefe('Teilsätze: Komma und Punkt zwischen Ziffern trennen nie', deuten_teilsaetze('0,1 und 0,05 mm, dann 1.5 seiten. ok') === ['0,1 und 0,05 mm', 'dann 1.5 seiten', 'ok']);
$gd = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => 'genauigkeit 0,1 und 0,05 mm']), $af('form', '1, genauigkeit 0,1 und 0,05 mm'));
pruefe('Deutung: Dezimalzahlen bleiben ganz', is_array($gd) && str_contains($gd['zusatz'], '0,1 und 0,05 mm'), json_encode($gd, JSON_UNESCAPED_UNICODE));
pruefe('Verteilung: Dezimalkomma trennt den Satzteil nicht', zuordnung_verteilt(['Schreib je 2,5 Seiten.']) === [['2,5']], json_encode(zuordnung_verteilt(['Schreib je 2,5 Seiten.'])));
$sv = ['required' => ['form']];
$av = ['form' => ['frage' => 'Wie?', 'vorschlaege' => [['knopf' => '10 Fragen', 'satz' => 'Gib mir 10 Fragen.'], ['knopf' => '25 Fragen mit Lösungen', 'satz' => 'Gib mir 25 Fragen mit Lösungen.'],
    ['knopf' => 'Als Tabelle', 'satz' => 'Mach eine Tabelle.']]]];
pruefe('Vorschläge: einer, der einer getippten Zahl widerspricht, ist ein Mangel und fällt weg; eine passende Grenze und kurze Wörter nicht',
    in_array('form 1: Zahl widerspricht der Eingabe (10 fragen, getippt 25)', antwort_maengel($av, $sv, 'quiz mit 25 fragn'), true)
    && !preg_grep('/^form 2/u', antwort_maengel($av, $sv, 'quiz mit 25 fragn'))
    && array_column(antwort_absichern($av, $sv, 'quiz mit 25 fragn')['form']['vorschlaege'], 'knopf') === ['25 Fragen mit Lösungen', 'Als Tabelle']
    && vorschlag_zahl_widerspruch('Mindestens drei Fragen sind offen.', 'fragebogen mit fünfzehn fragen') === ''
    && vorschlag_zahl_widerspruch('Schnelle Gerichte unter 30 Minuten.', 'menü für 4') === '');
// Vorschläge: Antwort auf die Nachfrage füllt auf, auch wenn sie selbst nicht gilt
$pw = fn(array $k) => ['frage' => 'Woran?', 'betont' => 'Woran', 'warum' => 'w', 'empfohlen' => true, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)];
$fo = fn(array $k) => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => "$x."], $k)];
$e1 = ['passt_wenn' => $pw(['Es ist gut verständlich', 'Genau 10 Aufgaben', 'Jede Aufgabe hat eine Lösung']), 'form' => $fo(['Als Tabelle', 'In kurzen Sätzen', 'Mit Lösungen am Ende'])];
$e2 = ['passt_wenn' => $pw(['Höchstens 2 Seiten', 'Genau 10 Aufgaben', 'Jede Aufgabe hat eine Lösung']), 'form' => $fo(['Als Tabelle', 'Lösungen mit Rechenweg am Ende', 'In kurzen Sätzen'])];
$sw = ['required' => ['passt_wenn', 'form']];
$gw = antwort_waehlen($e1, $e2, $sw, 'geschichte genau 10 aufgaben, höchstens 2 seiten'); // Grenzwörter mit Vorlage (Entscheidung eckdaten-und-form)
pruefe('Vorschläge: gestrichener Prüfpunkt wird aus der Nachfrage ersetzt, auch wenn deren Antwort nicht gilt (drei Knöpfe)',
    array_column($gw['passt_wenn']['vorschlaege'], 'knopf') === ['Genau 10 Aufgaben', 'Jede Aufgabe hat eine Lösung', 'Höchstens 2 Seiten'] && count($gw['form']['vorschlaege']) === 3
    && $gw['form']['vorschlaege'][1]['knopf'] === 'In kurzen Sätzen', json_encode($gw, JSON_UNESCAPED_UNICODE));
$gw2 = antwort_waehlen($e1, ['form' => $e1['form']] + $e2, $sw, 'geschichte genau 10 aufgaben, höchstens 2 seiten');
pruefe('Vorschläge: Nachfrage mit weniger teuren Mängeln gilt; ohne Nachfrage nur abgesichert', array_column($gw2['passt_wenn']['vorschlaege'], 'knopf') === ['Höchstens 2 Seiten', 'Genau 10 Aufgaben', 'Jede Aufgabe hat eine Lösung']
    && count(antwort_waehlen($e1, null, $sw, 'geschichte genau 10 aufgaben, höchstens 2 seiten')['passt_wenn']['vorschlaege']) === 2, json_encode($gw2, JSON_UNESCAPED_UNICODE));
$g1 = deutung_pruefen($dt(['wahl' => [3], 'zusatz' => 'nur die aufgaben ohne lösung, ich rechne selbst']), $af('form', 'nur die aufgaben ohne lösung, ich rechne selbst'));
pruefe('Deutung: Wahl ohne Nummer, der die Eingabe widerspricht („ohne lösung“ gegen „nur Lösungen“), fällt weg, der Text bleibt', is_array($g1) && $g1['wahl'] === [] && $g1['zusatz'] !== '', json_encode($g1, JSON_UNESCAPED_UNICODE));
$g2 = deutung_pruefen($dt(['wahl' => [2], 'zusatz' => 'meine fehler verstehen und wissen ob meine argumente gut sind']), $af('wozu', 'ich will meine fehler verstehen und wissen ob meine argumente gut sind'));
pruefe('Deutung: Wahl ohne Nummer, deren Wörter nicht alle in der Eingabe stehen, fällt weg', is_array($g2) && $g2['wahl'] === [], json_encode($g2, JSON_UNESCAPED_UNICODE));
$g3 = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => 'mit beispielen']), $af('form', 'eine erklärung mit beispielen bitte'));
pruefe('Deutung: Wahl mit allen Wörtern des Vorschlags gilt, ein Zusatz, der sie nur wiederholt, fällt weg', is_array($g3) && $g3['wahl'] === [1] && $g3['zusatz'] === '', json_encode($g3, JSON_UNESCAPED_UNICODE));
$g4 = deutung_pruefen($dt(['zusatz' => 'allgemein buddhismus']), $af('inhalte', 'weiß nicht 🤷 einfach allgemein buddhismus halt'));
pruefe('Deutung: „weiß nicht“ ist keine Verneinung eines Inhalts (Runde 19 S1 15)', is_array($g4) && $g4['zusatz'] === 'allgemein buddhismus', json_encode($g4, JSON_UNESCAPED_UNICODE));
pruefe('Deutung: „8th“ enthält die Zahl 8 (Runde 19 S1 13)', deuten_zahlen('8th grade') === [8], json_encode(deuten_zahlen('8th grade')));
$g6 = deutung_pruefen($dt(['wahl' => [1], 'frage' => true]), $af('form', '1, was heißt das'));
pruefe('Deutung: steht eine Nummer in der Eingabe, gilt die Wahl statt der Gegenfrage', is_array($g6) && $g6['frage'] === false && $g6['wahl'] === [1], json_encode($g6, JSON_UNESCAPED_UNICODE));
$kh = deutung_pruefen($dt(['frage' => true]), $af('form', 'kurz halt'));
pruefe('Deutung: eine kurze Aussage ist keine Gegenfrage, ihr Inhalt kommt aus der Eingabe in den Zusatz', is_array($kh) && $kh['frage'] === false && $kh['zusatz'] === 'kurz', json_encode($kh, JSON_UNESCAPED_UNICODE));
pruefe('Deutung: Zahl zu einer anderen Person geht nicht verloren, ausgeschlossene Nummer auch nicht',
    is_array(deutung_pruefen($dt(['wahl' => [1]]), $af('form', 'die 1, meine schwester ist 12'))) && is_array(deutung_pruefen($dt(['wahl' => [1]]), $af('form', '1, 2 nicht'))));
$g7 = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => 'damit ich selber üben kann']), $af('form', '1, damit ich selber üben kann'));
pruefe('Deutung: Zweck beim Schritt FORM bekommt das Ziel WOZU (Regel vor KI)', is_array($g7) && $g7['ziel'] === 'wozu', json_encode($g7, JSON_UNESCAPED_UNICODE));
$g8 = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => '10 stück', 'baustein' => 'hintergrund']), $af('wozu', '1 und 10 stück'));
pruefe('Deutung: falscher Baustein der KI gilt nicht, wenn ein Muster woandershin zeigt (Menge -> FORM)', is_array($g8) && $g8['ziel'] === 'form', json_encode($g8, JSON_UNESCAPED_UNICODE));
$g9 = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => 'für die mündliche prüfung', 'baustein' => 'wozu']), $af('form', '1 für die mündliche prüfung'));
pruefe('Deutung: sagen die Muster nichts, gilt der Baustein der KI', is_array($g9) && $g9['ziel'] === 'wozu', json_encode($g9, JSON_UNESCAPED_UNICODE));
// Geändert mit dem Umbau von Entscheidung sieben-bausteine: Hier stand, dass ein Deutungs-Zusatz mit anderem Ziel vorab in jenen Baustein wandert.
// Jetzt bleibt er im Baustein seines Schritts; wohin er gehört, entscheidet die Zuordnung (eine Stelle statt zwei).
$an7 = deutung_anwenden('form', ['frage' => 'Wie?', 'vorschlaege' => $vf], $g7, false, [], 'FORM');
pruefe('Deutungs-Zusatz mit anderem Ziel bleibt im Baustein seines Schritts (die Zuordnung ordnet zu)', str_contains(mb_strtolower((string)($an7['wert'] ?? '')), 'damit ich selber üben kann')
    && !isset($an7['extra']), json_encode($an7, JSON_UNESCAPED_UNICODE));
$an8 = deutung_anwenden('form', ['frage' => 'Wie?', 'vorschlaege' => $vf], ['wahl' => [], 'zusatz' => 'damit ich selber üben kann', 'zurueck' => [], 'frage' => false, 'ziel' => 'wozu'], false, [], 'FORM');
pruefe('Deutungs-Zusatz ohne Wahl: der Zusatz gilt für den Schritt, kein Hängenbleiben', ($an8['wert'] ?? '') === 'damit ich selber üben kann' && !isset($an8['bleib']));
// Wartezeit: ohne Anlass keine Deutung
pruefe('Vorfilter: freier Text ohne Nummer, Frage, Verneinung, Zweck oder Wort eines Vorschlags wird sofort eigener Text', !isset(eingabe_lokal('form', ['vorschlaege' => $vf], 'physik halt', false)['deuten'])
    && isset(eingabe_lokal('form', ['vorschlaege' => $vf], 'mit beispielen', false)['deuten']) && isset(eingabe_lokal('form', ['vorschlaege' => $vf], 'eh dass ich üben kann', false)['deuten'])
);
pruefe('Seite: Vorfilter eingebaut, Zusätze bleiben im Baustein ihres Schritts', str_contains($seite, "if(!MUSTER.deuten.test(t)&&!aehnlich(t,f.vorschlaege)) return muster(")
    && !str_contains($seite, 's.extra') && str_contains($seite, 'hintergrund_satz:s.k1.hintergrund_satz') && str_contains($seite, 'deuten:new RegExp(' . json_encode(MUSTER_DEUTEN)));
