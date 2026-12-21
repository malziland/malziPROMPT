<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 17

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/deutung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Satz 10 und 11: Fehlerklassen allgemein behoben (Entscheidung sieben-bausteine) ----------
echo "Fehlerklassen Satz 10 und 11\n";
$sx = [];
$ix = zuordnung_zahlen_inhalt('lernzettel auf 1 seite + 6 quizfragen', 'Lernzettel auf einer Seite mit Quizfragen', 'x', $sx);
$sy = [];
zuordnung_zahlen_inhalt('3 bis 5 seiten', 'Seiten', 'x', $sy);
pruefe('Zahlen: „+“ trennt Satzteile, ein Wort direkt nach einer Zahl ist ihre Sache, nur ein Bindewort zwischen zwei Zahlen nicht',
    $ix === ['1', '6'] && $sx === ['1' => ['seite'], '6' => ['quizfragen']] && $sy === ['3' => ['seiten'], '5' => ['seiten']], json_encode([$ix, $sx, $sy], JSON_UNESCAPED_UNICODE));
// Zahl mit Einheit: getippt „10 min“, im Prompt steht die 10 nur als „10 Tagen“ und „10 kWp“
$zahl_weg = fn(array $m) => array_values(preg_grep('/^Zahl (?:vielleicht )?weggefallen/u', $m));
pruefe('Zahl mit Einheit: „10 min“ der ersten Eingabe ist weggefallen, wenn die 10 im Prompt nur mit einer anderen Sache steht (hart)',
    $zahl_weg($zx(['idee' => 'brüche 10 min'], [])) === ['Zahl weggefallen (10 Minuten)']
    && zuordnung_hart($zx(['idee' => 'brüche 10 min'], [])) !== [], json_encode($zx(['idee' => 'brüche 10 min'], []), JSON_UNESCAPED_UNICODE));
pruefe('Zahl mit Einheit: dieselbe Einheit, anders geschrieben, als Zahlwort oder als Spanne ist da',
    $zahl_weg($zx(['idee' => 'brüche 10 min'], ['form' => 'Gib mir 10 Übungen für 10 Minuten, keine Lösungen.'])) === []
    && $zahl_weg($zx(['idee' => 'brüche 10min'], ['form' => 'Gib mir 10 Übungen für zehn Minuten, keine Lösungen.'])) === []
    && $zahl_weg($zx(['idee' => 'brüche 10 minuten'], ['form' => 'Gib mir 10 Übungen, eine 10-minütige Einheit, keine Lösungen.'])) === []
    && $zahl_weg($zx(['idee' => 'brüche 10 min'], ['form' => 'Gib mir 10 Übungen für 10 bis 15 Minuten, keine Lösungen.'])) === [],
    json_encode([$zx(['idee' => 'brüche 10min'], ['form' => 'Gib mir 10 Übungen für zehn Minuten, keine Lösungen.'])], JSON_UNESCAPED_UNICODE));
pruefe('Zahl mit Einheit: Einheit gebeugt oder als letztes Glied einer Zusammensetzung, nie als ihr Anfang; ohne Einheit nur die Zahl',
    zahl_einheit_wort('Wörtern') === 'wort' && zahl_einheit_wort('tagen') === 'tag' && zahl_einheit_wort('folienplan') === null
    && zahl_einheit_wort('lückensätze') === null && zahl_einheit_wort('lückensätze', true) === 'satz'
    && zahl_einheit_fehlt('20 sätze', 'FORM: Gib mir 20 Lückensätze.') === [] && zahl_einheit_fehlt('5 minuten', 'FORM: Das Referat dauert 5-7 Minuten.') === []
    && zahl_einheit_fehlt('10 seiten', 'FORM: Mach einen Seitenplan für 10 Tage.') === [10 => '10 Seiten']
    && zahl_einheit_fehlt('10 kwp', 'Es geht um 10 Tage.') === [] && zahl_einheit_fehlt('1 stunde', 'Ich habe eine Stunde.') === [],
    json_encode([zahl_einheiten('20 sätze'), zahl_einheiten('FORM: Gib mir 20 Lückensätze.', true)], JSON_UNESCAPED_UNICODE));
// Frühere Fehlalarme: Datum oder Klasse vor der Dauer, Absätze, Euro-Zeichen, umbenannte gezählte Sachen
$zf = [zahl_einheit_fehlt('präsi am 15.3. 10 min', 'HINTERGRUND: Am 15.3. halte ich die Präsentation. Sie dauert 10 Minuten.'),
    zahl_einheit_fehlt('klasse 3 10 min', 'HINTERGRUND: Ich gehe in die Klasse 3. FORM: Die Präsentation dauert 10 Minuten.'),
    zahl_einheiten('klasse 3 10 min'), zahl_einheiten('am 15.3. 10 min'), zahl_einheiten('referat 5-7 min'), zahl_einheiten('referat 5 – 7 min')];
pruefe('Zahl mit Einheit: zwei Zahlen sind nur mit Binde- oder Gedankenstrich oder Bindewort eine Spanne; ein Datum ist keine Menge',
    $zf[0] === [] && $zf[1] === [] && $zf[2] === ['10' => ['minute']] && $zf[3] === ['10' => ['minute']]
    && $zf[4] === ['5' => ['minute'], '7' => ['minute']] && $zf[5] === ['5' => ['minute'], '7' => ['minute']]
    && $zx(['form' => 'klasse 3 10 min'], ['lage' => 'Ich gehe in die Klasse 3.', 'form' => 'Die Präsentation dauert 10 Minuten.']) === [],
    json_encode($zf, JSON_UNESCAPED_UNICODE));
pruefe('Zahl mit Einheit: das ganze Wort geht vor seinem letzten Glied („Absätze“ sind keine Sätze), unter den Gliedern das längste',
    zahl_einheit_wort('absätze', true) === 'absatz' && zahl_einheit_wort('Absätzen', true) === 'absatz' && zahl_einheit_wort('lückenabsätze', true) === 'absatz'
    && zahl_einheit_wort('lückensätze', true) === 'satz' && zahl_einheit_fehlt('3 absätze', 'FORM: Der Text hat 3 Absätze.') === []
    && zahl_einheit_fehlt('drei absätze', 'FORM: Der Text hat drei Absätze.') === []
    && zahl_einheit_fehlt('3 absätze', 'FORM: Der Text hat 3 Sätze.') === [3 => '3 Absätze'],
    json_encode(zahl_einheiten('FORM: Der Text hat 3 Absätze.', true), JSON_UNESCAPED_UNICODE));
pruefe('Zahl mit Einheit: € und EUR sind Euro, vor oder nach der Zahl, auch ohne Leerzeichen',
    zahl_einheit_fehlt('höchstens 900 euro', 'HINTERGRUND: Mein Budget liegt bei höchstens 900 €.') === []
    && zahl_einheit_fehlt('höchstens 900 euro', 'HINTERGRUND: Mein Budget liegt bei höchstens 900 EUR.') === []
    && zahl_einheit_fehlt('max 900€', 'HINTERGRUND: Höchstens 900 Euro.') === [] && zahl_einheiten('max 900€') === ['900' => ['euro']]
    && zahl_einheit_fehlt('budget 100 bis 130 euro', 'HINTERGRUND: Das Budget liegt bei 100–130 €.') === []
    && zahl_einheit_fehlt('so 0,50 bis 12 euro', 'HINTERGRUND: Die Preise liegen zwischen € 0,50 und € 12.') === []
    && zahl_einheit_fehlt('900 euro', 'HINTERGRUND: Ich habe 900 Stunden.') === [900 => '900 Euro']
    && einheit_lang('max 900€, € 12 und 5 EUR, europa') === 'max 900 Euro, 12 Euro und 5 Euro, europa',
    einheit_lang('max 900€, € 12 und 5 EUR, europa'));
pruefe('Zahl mit Einheit: streng nur Maßeinheiten (Zeit, Umfang, Geld); eine gezählte Sache darf anders heißen, dort zählt nur die Zahl',
    zahl_einheit_fehlt('10 aufgaben', 'FORM: Gib mir 10 Übungen.') === [] && zahl_einheit_fehlt('30 vokabeln', 'FORM: Frag mich 30 Wörter ab.') === []
    && zahl_einheit_fehlt('20 lernkarten', 'FORM: Mach 20 Karteikarten.') === [] && zahl_einheit_fehlt('5 ideen', 'FORM: Gib mir 5 Vorschläge.') === []
    && zahl_einheit_fehlt('10 folien', 'FORM: Mach einen Folienplan für 10 Tage.') === []
    && zahl_einheit_fehlt('10 folien, 5 min', 'FORM: Mach 10 Minuten Vortrag mit 5 Folien.') === [5 => '5 Minuten']
    && zahl_einheit_fehlt('lernzeit 1,5 h', 'HINTERGRUND: Ich habe 90 Minuten Zeit, Zeilenabstand 1,5.') === ['1.5' => '1,5 Stunden']
    && getippt_fehlende(['form' => '10 aufgaben'], 'x', "FORM: Gib mir 10 Übungen.") === [],
    json_encode(zahl_einheit_fehlt('lernzeit 1,5 h', 'HINTERGRUND: Ich habe 90 Minuten Zeit, Zeilenabstand 1,5.'), JSON_UNESCAPED_UNICODE));
// Entscheidung nichts-geht-verloren: eine Zahl mit Maßeinheit aus der ersten Eingabe, die im Prompt fehlt, ist hart (Nachfrage, dann Zitat),
// außer eine spätere Eingabe nennt dieselbe Größe mit einer Zahl. Erfundene Sätze; Gegenproben für alles, was nicht hart werden darf.
$gh = fn(string $idee, string $prompt, array $w = []) => array_map(fn($f) => [$f['text'], $f['hart'], $f['zitat']], getippt_fehlende($w + ['idee' => $idee], $idee, $prompt));
$gh_p = "AUFGABE: Erstell mir Folien zu meinem Projekt.\n\nHINTERGRUND: Der Termin ist in 10 Tagen. Es geht um eine Anlage mit 10 kWp.";
pruefe('Getippt: Zahl mit Maßeinheit aus der ersten Eingabe fehlt (auch nur mit anderer Einheit da): hart und als Zitat lesbar',
    $gh('wir präsentieren das projekt 10 min, anlage', $gh_p) === [['wir präsentieren das projekt 10 min', true, true]]
    && $gh('referat über vulkane 8 minuten', "AUFGABE: Erstell mir Folien über Vulkane.") === [['referat über vulkane 8 minuten', true, true]]
    && $gh('bewerbung höchstens 1 seite', "AUFGABE: Schreib mir eine Bewerbung.") === [['bewerbung höchstens 1 seite', true, true]],
    json_encode([$gh('wir präsentieren das projekt 10 min, anlage', $gh_p), $gh('bewerbung höchstens 1 seite', "AUFGABE: Schreib mir eine Bewerbung.")], JSON_UNESCAPED_UNICODE));
pruefe('Getippt: aus der ersten Eingabe nicht hart: eine spätere Eingabe derselben Größe (auch angetippt, auch Stunden statt Minuten), eine gezählte Sache, eine Zahl ohne Einheit, eine Ordnungszahl',
    $gh('referat 10 min', "AUFGABE: Erstell mir Folien.\n\nFORM: Die Präsentation dauert 15 Minuten.", ['eckdaten_eigen' => '15 min']) === [['referat 10 min', false, true]]
    && array_column($gh('referat 10 min', "AUFGABE: Erstell mir Folien.", ['eckdaten' => [['art' => 'redezeit', 'zahl' => '1', 'einheit' => 'stunde', 'bezug' => 'antwort']]]), 1) === [false]
    && array_column($gh('mathe 10 aufgaben', "AUFGABE: Erstell mir Übungen."), 1) === [false]
    && array_column($gh('pv anlage 10 kwp', "AUFGABE: Erklär mir die Anlage."), 1) === [false]
    && array_column($gh('referat in der 4. klasse über vulkane', "AUFGABE: Erstell mir Folien über Vulkane.\n\nHINTERGRUND: Ich gehe in die 8. Schulstufe."), 1) === [false],
    json_encode([$gh('referat 10 min', "AUFGABE: Erstell mir Folien.\n\nFORM: Die Präsentation dauert 15 Minuten.", ['eckdaten_eigen' => '15 min']),
        $gh('mathe 10 aufgaben', "AUFGABE: Erstell mir Übungen.")], JSON_UNESCAPED_UNICODE));
pruefe('Getippt: eine spätere Angabe einer anderen Größe ersetzt die Redezeit nicht („in 10 Tagen“ ist kein Ersatz für „10 min“)',
    array_column($gh('präsentation 10 min', "AUFGABE: Erstell mir Folien.\n\nHINTERGRUND: Der Termin ist in 10 Tagen.", ['ergaenzung' => 'termin in 10 tagen']), 1) === [true]
    && getippt_groesse('minute') === getippt_groesse('stunde') && getippt_groesse('tag') !== getippt_groesse('minute') && getippt_groesse('seite') === getippt_groesse('wort') && getippt_groesse('euro') === 'euro' && getippt_groesse('aufgabe') === 'aufgabe');
pruefe('Anleitung: Grundsatz WAS NUR DIE PERSON WEISS steht mit Schritt, Knöpfen, Grenzen und Rückfall; Lücke und Stand-Frage verweisen darauf',
    str_contains($sp_txt, "# WAS NUR DIE PERSON WEISS\nNennt die Idee oder eine Antwort der Person eine Sache, deren Inhalt das Ergebnis bestimmt und den nur sie kennt")
    && str_contains($sp_txt, 'Die Grenzen bleiben: eine Lücke je Vorschlag, höchstens zwei Eckdaten-Fragen, keine Frage zweimal, kein neuer Schritt.')
    && str_contains($sp_txt, 'Überspringt die Person die Frage oder weiß sie es nicht, setzt trotzdem kein Vorschlag den Inhalt voraus.')
    && substr_count($sp_txt, '(WAS NUR DIE PERSON WEISS)') === 1 && substr_count($sp_txt, 'nach WAS NUR DIE PERSON WEISS') === 1
    && !str_contains($sp_txt, 'Dann übt die KI nur mit dem, was schon sitzt.'));
pruefe('Zahlen: ein Zahlwort als Anfang einer Zusammensetzung steht da, ist aber nie eine neue Zahl; „Achtung“ ist keine Zahl',
    zuordnung_zahlen_da('ein dreitägiger Plan in Vierergruppen, fünfmal') === ['3', '4', '5'] && zuordnung_zahlen('ein dreitägiger Plan') === []
    && zuordnung_zahlen_da('Achtung, Elfen') === []);
pruefe('Zuordnung: „1 seite + 10 übungen“ als „einer Seite“ und „3 tage“ als „dreitägig“ sind nicht weggefallen; ohne sie schon',
    $zx(['form' => 'auf 1 seite + 10 übungen, ohne lösungen'], ['form' => 'Gib mir 10 Übungen auf einer Seite, keine Lösungen.']) === []
    && $zx(['form' => 'plan für 3 tage, 10 übungen ohne lösungen'], ['form' => 'Gib mir einen dreitägigen Plan mit Tagesablauf und 10 Übungen, keine Lösungen.']) === []
    && $zx(['form' => 'plan für 3 tage, 10 übungen ohne lösungen'], ['form' => 'Gib mir einen Plan mit Tagesablauf und 10 Übungen, keine Lösungen.']) === ['Zahl weggefallen (3)'],
    json_encode([$zx(['form' => 'auf 1 seite + 10 übungen, ohne lösungen'], ['form' => 'Gib mir 10 Übungen auf einer Seite, keine Lösungen.'])], JSON_UNESCAPED_UNICODE));
$zv1 = $zx(['form' => 'Gib mir 12 Übungen, vergiss das, 10 übungen ohne lösungen'], ['form' => 'Gib mir 10 Übungen, keine Lösungen.']);
$zv2 = $zx(['passt_wenn' => ['Es sind 8 Übungen']], []);
pruefe('Zuordnung: eine widerrufene oder einer anderen Eingabe widersprechende Zahl fehlt nur weich; eine sichere bleibt hart',
    $zv1 === ['Zahl vielleicht weggefallen (12)'] && $zv2 === ['Zahl vielleicht weggefallen (8)'] && zuordnung_hart([...$zv1, ...$zv2]) === []
    && zuordnung_hart(['Zahl weggefallen (3)']) === ['Zahl weggefallen (3)'], json_encode([$zv1, $zv2], JSON_UNESCAPED_UNICODE));
// Widerruf mit Freitext danach
$vfx = [['knopf' => 'Kurze Stichpunkte', 'satz' => 'Gib mir kurze Stichpunkte.'], ['knopf' => 'Mit Beispielen', 'satz' => 'Erklär es mit Beispielen.'], ['knopf' => 'Tabelle', 'satz' => 'Mach eine Tabelle.']];
$dpx = fn(array $d, string $e) => deutung_pruefen($dt($d), ['schritt' => 'form', 'frage' => 'Wie?', 'vorschlaege' => $vfx, 'gewaehlt' => [], 'eingabe' => $e]);
$wr1 = $dpx(['wahl' => [2], 'zusatz' => '8 folien mit bildern, vergiss das'], '2, vergiss das, 8 folien mit bildern');
$wr2 = $dpx(['wahl' => [2]], '2, vergiss das');
$wr3 = $dpx(['wahl' => [1, 3]], '1 und 3, nee 3 doch nicht');
$wr4 = $dpx(['wahl' => [2, 3]], '2, ach nee doch nicht, 2 und 3');
$wr5 = deutung_ersatz(['schritt' => 'form', 'frage' => 'Wie?', 'vorschlaege' => $vfx, 'gewaehlt' => [], 'eingabe' => '2, vergiss das, 8 folien mit bildern']);
pruefe('Deutung: „N, vergiss das, …“ nimmt N zurück, auch mit freiem Text danach; „vergiss das“ wird nie Inhalt; eine wieder genannte Nummer bleibt',
    is_array($wr1) && $wr1['wahl'] === [] && $wr1['zusatz'] === '8 folien mit bildern' && is_array($wr2) && $wr2['frage'] === true
    && is_array($wr3) && $wr3['wahl'] === [1] && $wr3['zusatz'] === '' && is_array($wr4) && $wr4['wahl'] === [2, 3]
    && $wr5['wahl'] === [] && str_contains($wr5['zusatz'], '8 folien'), json_encode([$wr1, $wr2, $wr3, $wr4, $wr5], JSON_UNESCAPED_UNICODE));
pruefe('Widerruf: Rücknahme-Wendungen nur vor Satzzeichen, Zahl oder Ende; mit Ziel („vergiss das mit …“) oder als Inhalt („streich das wort …“) nicht',
    preg_match('/' . DEUTEN_WIDERRUF . '/iu', '2, vergiss das, 7 stück') === 1 && preg_match('/' . DEUTEN_WIDERRUF . '/iu', '3 streich das') === 1
    && preg_match('/' . DEUTEN_WIDERRUF . '/iu', '1, scratch that, 2') === 1 && preg_match('/' . DEUTEN_WIDERRUF . '/iu', 'vergiss das mit der tabelle') === 0
    && preg_match('/' . DEUTEN_WIDERRUF . '/iu', 'streich das wort kurz') === 0 && deuten_zurueckgenommen('1 und 2') === []);
// Erfundenes: Wortfamilien in MUSTER_WEICH, PASST WENN der Zuordnung, Verneinungen nach ihrer Sache
pruefe('Weiche Wörter: Wortfamilien (eignen, geeignet) und Stimmungswörter; „eigene“, Zahlen und Merkmale nicht',
    preg_match('/' . MUSTER_WEICH . '/iu', 'Die Karten eignen sich zum Lernen.') === 1 && preg_match('/' . MUSTER_WEICH . '/iu', 'Der Ton ist locker und lustig.') === 1
    && preg_match('/' . MUSTER_WEICH . '/iu', 'Die Geschichte ist spannend.') === 1 && preg_match('/' . MUSTER_WEICH . '/iu', 'Ich schreibe eigene Beispiele.') === 0
    && preg_match('/' . MUSTER_WEICH . '/iu', 'Es kommen genau 10 Aufgaben mit Lösung vor.') === 0);
pruefe('Zuordnung (Entscheidung ablauf): ein weiches Wort in einem Prüfpunkt der Zuordnung ist kein Mangel mehr, der Prüfpunkt bleibt',
    $zx([], ['passt_wenn' => ['Die Übungen sind locker formuliert.']]) === [] && $zx(['passt_wenn' => ['dass es locker klingt']], ['passt_wenn' => ['Die Übungen klingen locker.']]) === []);
pruefe('Zuordnung: eine Verneinung der Eingaben deckt keine erfundene mit anderer Sache (weich); dieselbe Sache, umformuliert, ist keine',
    $zx(['form' => 'mit lösungen, das checkt eh keiner'], ['form' => 'Gib mir 10 Übungen mit Lösungen, ohne Erklärungen.']) === ['Verneinung ohne Vorlage („ohne Erklärungen“)']
    && $zx(['form' => 'mit lösungen, keine erklärungen'], ['form' => 'Gib mir 10 Übungen mit Lösungen, ohne Erklärungen.']) === []
    && $zx(['form' => 'mit lösungen, keine erklärungen'], ['form' => 'Gib mir 10 Übungen mit Lösungen, ohne dass du Erklärungen dazuschreibst.']) === []
    && zuordnung_hart(['Verneinung ohne Vorlage („ohne Erklärungen“)']) === [] && zuordnung_grenz_folge('ich verstehe es nicht und schreibe morgen')['nicht/kein/ohne'] === ['']);
// Fehlalarme: Verteilung und neue Wörter
pruefe('Verteilung: „alles zusammen/insgesamt“ ist eine Summe, eine Zahl in einer Frage keine Verteilung, „jedem“ nur mit naher Zahl; gewöhnliche Fälle wie bisher',
    zuordnung_verteilt(['max 30 euro alles zusammen, sind die 30 mit dabei?']) === [] && zuordnung_verteilt(['insgesamt 20 euro für alle']) === []
    && zuordnung_verteilt(['beispiele zu jedem kapitel + 5 aufgaben']) === [] && zuordnung_verteilt(['3 Aufgaben pro Tag']) === [['3']]
    && zuordnung_verteilt(['jede mit 4 Antworten']) === [['4']] && zuordnung_verteilt(['alle 3 tage eine einheit']) === [['3']]
    && zuordnung_verteilt(['drei Pro- und drei Contra-Argumente']) === [['3']] && zuordnung_verteilt(['6 Aufgaben, jede mit Lösung']) === []);
// Zweiter Versuch: nur eine bessere Fassung gilt, und bei bloß Dazugekommenem nur, wenn sie außer den Sätzen mit Befund nichts ändert
$ze = ['form' => 'Gib mir 10 Übungen, keine Lösungen, ist mir egal.'] + $z14v;
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([$ze, ['aufgabe' => 'Erstell mir bitte Übungen zu den Brüchen.'] + $z14v]), microtime(true) + 30);
$e2 = zuordnung_ablauf($w14, 'brüche', $k14, $fake([$ze, $z14v]), microtime(true) + 30);
pruefe('Ablauf: behebt der zweite Versuch einen Befund (Gesprächsrest), gilt er, auch wenn er andere Sätze umschreibt (die Fassung mit weniger Befunden, Entscheidung ablauf)',
    $e['fassung'] === 'zuordnung2' && $e['maengel'] === [] && $e2['fassung'] === 'zuordnung2' && $e2['maengel'] === [],
    json_encode([$e['fassung'], $e['maengel'], $e2['fassung'], $e2['maengel']], JSON_UNESCAPED_UNICODE));
