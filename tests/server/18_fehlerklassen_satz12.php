<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 18

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/formate.php';

// ---------- Satz 12: Fehlerklassen allgemein behoben (Entscheidung sieben-bausteine) ----------
echo "Fehlerklassen Satz 12\n";
// 1. Ordnungszahlen sind keine Mengen
$so = []; $oo = [];
$io = zuordnung_zahlen_inhalt('physik 2.kap hebel lernzettel', 'Lernzettel zum Hebel', 'x', $so, $oo);
$sd = [];
pruefe('Ordnungszahl: Ziffer mit Punkt vor einem Wort ist keine Menge; Dezimalzahl und gewöhnliche Menge bleiben',
    $io === [] && $so === [] && $oo === ['2' => ['kap']] && zuordnung_zahlen_inhalt('1.5 seiten text', 'Seiten', 'x', $sd) === ['1.5']
    && zuordnung_zahlen_inhalt('3 seiten', 'Seiten', 'x') === ['3'], json_encode([$io, $so, $oo], JSON_UNESCAPED_UNICODE));
pruefe('Ordnungswörter stehen für ihre Zahl da, zählen aber nie als neue Zahl',
    zuordnung_zahlen_da('Es geht um das dritte Kapitel und den ersten Teil.') === ['1', '3'] && zuordnung_zahlen('zum ersten Mal') === []
    && zuordnung_zahlen_da('Achte auf die Schrift.') === []);
$zo1 = $zx(['form' => 'übungen zum 3. kapitel, 10 übungen ohne lösungen'], ['form' => 'Gib mir 10 Übungen zum dritten Kapitel, keine Lösungen.']);
$zo2 = $zx(['form' => 'übungen zum 3. kapitel, 10 übungen ohne lösungen'], ['form' => 'Gib mir 10 Übungen zum Kapitel, keine Lösungen.']);
$zo3 = $zx(['form' => 'übungen zum drittes kapitel, 10 übungen ohne lösungen'], ['form' => 'Gib mir 10 Übungen zum 3. Kapitel, keine Lösungen.']);
pruefe('Zuordnung: Ordnungszahl als Wort ist da; fehlt sie, nur weich; „drittes“ getippt und „3.“ im Prompt ist keine neue Zahl',
    $zo1 === [] && $zo2 === ['Zahl vielleicht weggefallen (3)'] && zuordnung_hart($zo2) === [] && $zo3 === [], json_encode([$zo1, $zo2, $zo3], JSON_UNESCAPED_UNICODE));
// 2. Unprüfbare Prüfpunkte: Bezug auf die Person, Norm- und Häufigkeitswörter
$weich = fn(string $t) => preg_match('/' . MUSTER_WEICH . '/iu', $t) === 1;
pruefe('Weiche Wörter: Bedarf, Wissen und Empfinden der Person, „typisch“, „üblich“, „nötig“ sind nicht prüfbar',
    $weich('Die Liste enthält alles, was ich für den Ausflug brauche.') && $weich('Es kommen typische Fehler vor.') && $weich('Die Erklärung ist für mich passend.')
    && $weich('Ich kann danach die drei Begriffe erklären.') && $weich('Es kommen nur Wörter vor, die ich schon kenne.') && $weich('Alle nötigen Schritte stehen drin.')
    && $weich('Das Übliche ist dabei.'));
pruefe('Weiche Wörter: inhaltliche und formale Prüfpunkte schlagen nicht an',
    !$weich('Zu jedem Teil steht, wofür er da ist, nicht nur sein Name.') && !$weich('Jeder Fachbegriff ist beim ersten Vorkommen in einem Satz erklärt.')
    && !$weich('Jede Lösung zeigt den Rechenweg und ist mit einer Probe geprüft.') && !$weich('Es kommen genau 10 Aufgaben vor.')
    && !$weich('Jede Folie hat höchstens fünf Stichpunkte.') && !$weich('Anrede und Gruß sind fett geschrieben.') && !$weich('Jede Behauptung ist mit einem Grund belegt.')
    && !$weich('Der Text ist in der Ich-Form geschrieben.') && !$weich('Zu jeder Ursache steht eine Folge.'));
$pv = ['required' => ['passt_wenn']];
$pa = ['passt_wenn' => ['frage' => 'Woran?', 'vorschlaege' => [['knopf' => 'Alles drin, was ich brauche', 'satz' => 'Es steht alles drin, was ich brauche.'],
    ['knopf' => 'Jeder Fachbegriff ist beim ersten Vorkommen in einem Satz erklärt', 'satz' => 'Jeder Fachbegriff ist beim ersten Vorkommen in einem Satz erklärt.'], ['knopf' => 'Genau 10 Aufgaben', 'satz' => 'Es kommen genau 10 Aufgaben vor.']]]];
pruefe('Vorschläge: Personenbezug ist unprüfbar (fällt weg); in der Zuordnung ist er kein Mangel mehr (Entscheidung ablauf), ein inhaltlicher Punkt nie',
    antwort_maengel($pa, $pv, 'quiz mit genau 10 aufgaben') === ['passt_wenn 1: nicht mit Ja oder Nein prüfbar']
    && array_column(antwort_absichern($pa, $pv, 'quiz mit genau 10 aufgaben')['passt_wenn']['vorschlaege'], 'knopf') === ['Jeder Fachbegriff ist beim ersten Vorkommen in einem Satz erklärt', 'Genau 10 Aufgaben']
    && $zx([], ['passt_wenn' => ['Es sind 10 Übungen.', 'Es steht alles drin, was ich brauche.']]) === []
    && $zx([], ['passt_wenn' => ['Es sind 10 Übungen.', 'Jeder Fachbegriff ist beim ersten Vorkommen in einem Satz erklärt.']]) === []);
// 3. Erfundener Termin oder Anlass im hintergrund_satz
pruefe('hintergrund_satz: ein Termin oder Anlass, der nicht in der Idee steht, verwirft den Satz; getippt (auch als Kürzel) bleibt er',
    hintergrund_erfunden('Mein Biologie-Test ist am Freitag.', 'bio zellen lernen') === ['freitag', 'test']
    && hintergrund_erfunden('Mein Biologie-Test ist am Freitag.', 'bio test am fr') === []
    && hintergrund_erfunden('Ich schreibe nächste Woche eine Schularbeit in Physik.', 'physik sa nächste woche') === []
    && hintergrund_erfunden('Die Abgabe ist am 12.3.', 'referat über vulkane') === ['12.3.', 'abgabe']
    && hintergrund_erfunden('Es geht um die Mathe-Hausübung.', 'mathe hü') === [] && hintergrund_erfunden('Morgen ist der Test.', 'motor test') === ['morgen']
    && antwort_absichern($ha('Mein Biologie-Test ist am Freitag.'), $hs, 'bio zellen lernen')['hintergrund_satz'] === ''
    && antwort_absichern($ha('Es geht um Biologie.'), $hs, 'bio zellen lernen')['hintergrund_satz'] === 'Es geht um Biologie.'
    && antwort_absichern($ha('Mein Biologie-Test ist am Freitag.'), $hs, 'bio test freitag')['hintergrund_satz'] === 'Mein Biologie-Test ist am Freitag.');
// 4. Nach dem Streichen bleiben zwei Vorschläge, wenn die andere Antwort keinen neuen hat (Entscheidung sieben-bausteine)
$z2 = ['passt_wenn' => ['vorschlaege' => [['knopf' => 'a b', 'satz' => 'a b'], ['knopf' => 'c d', 'satz' => 'c d']]]];
pruefe('Vorschläge: ohne neuen Ersatz bleiben es zwei, kein erfundener Füllvorschlag',
    vorschlaege_auffuellen($z2, ['passt_wenn' => ['vorschlaege' => [['knopf' => 'a b', 'satz' => 'a b']]]]) === $z2 && vorschlaege_auffuellen($z2, []) === $z2);
// 5. INHALTE als Kategorie ohne Angabe
$ia = ['inhalte' => ['frage' => 'Was?', 'vorschlaege' => [['knopf' => 'Wichtige Daten', 'satz' => 'Wichtige Daten'], ['knopf' => 'Zellteilung', 'satz' => 'Zellteilung'],
    ['knopf' => 'Fotosynthese', 'satz' => 'Fotosynthese']]]];
pruefe('INHALTE: ein Vorschlag nur aus Überbegriffen ist ein Platzhalter und fällt weg; Angaben, Fakten zur Person und selbst Getipptes nicht',
    inhalte_platzhalter('Bestimmte Themen', 'bio') && inhalte_platzhalter('Ein Land oder eine Stadt', 'englisch') && inhalte_platzhalter('Ein englischsprachiges Land', 'englisch')
    && inhalte_platzhalter('Eine Meinung zu einem Thema', 'aufsatz') && inhalte_platzhalter('Verschiedene Beispiele', 'bio')
    && !inhalte_platzhalter('Wichtige Daten der Römerzeit', 'geschichte') && !inhalte_platzhalter('London', 'englisch') && !inhalte_platzhalter('16 Jahre alt', 'bewerbung')
    && !inhalte_platzhalter('Juli und August', 'bewerbung') && !inhalte_platzhalter('Brüche kürzen', 'mathe') && !inhalte_platzhalter('Wichtige Daten', 'lernzettel mit wichtigen daten')
    && antwort_maengel($ia, ['required' => ['inhalte']], 'bio lernzettel') === ['inhalte 1: Platzhalter ohne Angabe']
    && array_column(antwort_absichern($ia, ['required' => ['inhalte']], 'bio lernzettel')['inhalte']['vorschlaege'], 'knopf') === ['Zellteilung', 'Fotosynthese']);
// 6. Eigenschaftswort zwischen Zahl und Sache
$sa = [];
pruefe('Zahlen: ein Eigenschaftswort zwischen Zahl und Sache wird übersprungen, ein Hauptwort nicht',
    vorschlag_zahl_widerspruch('Es kommen genau 5 kurze Fragen vor.', '8 fragen') === '5 fragen, getippt 8'
    && vorschlag_zahl_widerspruch('Es kommen genau 8 kurze Fragen vor.', '8 fragen') === '' && vorschlag_zahl_widerspruch('Gib mir 6 schwierige Rechnungen.', '4 rechnungen') === '6 rechnungen, getippt 4'
    && zuordnung_zahlen_inhalt('5 seiten text', 'Seiten Text', 'x', $sa) === ['5'] && $sa === ['5' => ['seiten']], json_encode($sa, JSON_UNESCAPED_UNICODE));
// 7. Gewöhnliche Wörter in Stichwortlisten sind keine Kürzel
pruefe('Kürzel: ein Wort aus vier Buchstaben in Silbenform ist ein Wort; Kürzel mit Selbstlaut am Ende oder ohne Silbenform bleiben geschützt',
    !kuerzel_vokal('baum', ' baum') && !kuerzel_vokal('bild', 'plakat, bild') && !kuerzel_vokal('heft', 'heft')
    && kuerzel_vokal('reli', 'lernzettel für reli') && kuerzel_vokal('info', 'info') && kuerzel_vokal('geo', 'test in geo') && kuerzel_vokal('be', 'comic bilder be')
    && kuerzel_vokal('engl', 'für engl') && zuordnung_verschwunden(['inhalte' => ['laub, baum']], 'x', 'HINTERGRUND: Halte dich an diese Angaben: Laub, Baum.') === []);
// 8. Verlust selbst getippter Hauptwörter: weicher Befund
$pg = 'AUFGABE: Erstell mir einen Lernplan zur Fotosynthese. FORM: Gib mir eine Tabelle.';
$gv = zuordnung_getippt_verloren(['form' => 'tabelle mit aufteilung nach wochentagen'], 'lernplan fotosynthese', $pg);
pruefe('Zuordnung: ein selbst getipptes Hauptwort, das spurlos fehlt, ist ein Befund (nie hart); angetippte Sätze, Umformung mit gleichem Stamm und Anliegenwörter nicht',
    $gv === ['EINGABEN: „aufteilung“ fehlt (steht nirgends im Prompt)'] && zuordnung_hart($gv) === [] && zuordnung_verlust($gv)
    && zuordnung_getippt_verloren(['form' => 'tabelle mit aufteilung nach wochentagen'], 'lernplan fotosynthese', "$pg Teile es in eine Aufteilung nach Wochentagen.") === []
    && zuordnung_getippt_verloren(['form' => 'Gib mir eine Tabelle mit Aufteilung.'], 'lernplan fotosynthese', $pg) === []
    && zuordnung_getippt_verloren([], 'brauche hilfe bei der vorbereitung, erklärung zur fotosynthese', 'AUFGABE: Erklär mir die Fotosynthese.') === [],
    json_encode($gv, JSON_UNESCAPED_UNICODE));
// Zusatz: PASST WENN prüft den Inhalt (Systemprompt und Definition)
$sp = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
pruefe('PASST WENN: Systemprompt verlangt höchstens einen formalen Punkt, die anderen prüfen die Wirkung, einer knüpft an Gewähltes an, kein bloßes Vorkommen von Stoff, keinen über die Person; Definition nennt den Inhalt (Entscheidung passt-wenn)',
    str_contains($sp, 'Die anderen prüfen die Wirkung') && str_contains($sp, 'Mindestens einer knüpft an das an, was die Person gewählt oder gesagt hat')
    && str_contains($sp, 'Kein Punkt prüft nur, ob etwas vorkommt, das die Person gewählt oder gesagt hat, ein Stoff, ein Inhalt, eine Zahl oder ein Termin') && str_contains($sp, 'Richtet sich die Antwort an jemanden (Mail, Brief, Bewerbung) und hat die Person gesagt, was sie von ihm will, prüft ein Punkt das') && !str_contains($sp, 'Die Wachau kommt auf einer Folie vor","satz"')
    && str_contains(BAUSTEIN_DEFINITION['PASST WENN']['nicht'], 'welcher Stoff vorkommt') && !str_contains($sp, 'Zwei Aufgaben fragen nach dem Unterschied')
    && !str_contains(zuordnen_system('{BAUSTEINE}') . (string)file_get_contents("$wurzel/prompts/zuordnen.txt"), 'ob die Antwort genau sie behandelt') && str_contains($sp, 'Höchstens einer ist formal, und er prüft eine Seite der Gestalt, die FORM und ECKDATEN nicht schon nennen')
    && str_contains($sp, 'Kein Punkt über die Person') && str_contains(BAUSTEIN_DEFINITION['PASST WENN']['hinein'], 'inhaltlich leisten muss'));
// FORM und WOZU in Zuordnung und Knöpfen (Entscheidung passt-wenn)
$zt = (string)file_get_contents("$wurzel/prompts/zuordnen.txt");
pruefe('FORM: Zuordnung nimmt nur die Gestalt, lässt gewählte Sätze ganz, prüft zum Schluss gegen Lage und Eckdaten; Knöpfe in sich stimmig; Definition schickt weitere Ergebnisse in AUFGABE',
    str_contains($zt, 'form legt nur fest, wie die Antwort aussieht') && str_contains($zt, 'Ein gewählter Satz bleibt ganz')
    && str_contains($zt, 'bleibt der Inhalt mit seinem Namen in diesem Satz') && str_contains($zt, '(„der letzte Tag“), außer die Person tippt selbst, dass es dazukommt') && str_contains($zt, 'Eine Angabe beim Schritt ECKDATEN gilt, außer die Person hat später selbst etwas anderes dazu getippt.') && !str_contains($zt, 'bleibt sie, wie gewählt') && !str_contains($zt, 'in Stücken von 5 Minuten') && str_contains($zt, 'eine neue Zahl oder Verteilung setzt du nicht dazu')
    && str_contains($zt, 'nach den Teilen des Aufbaus, die sie als ihre nennt') && str_contains($sp, 'folgen die Vorschläge nur den Teilen des Aufbaus, die sie als ihre genannt hat') && str_contains($zt, 'Ein Teil an einer Stelle der Antwort') && !str_contains($sp, 'mit 1 Tag Wiederholung und 1 Tag Probetest') && str_contains($zt, 'Ein Teil in jedem Stück der Antwort') && str_contains($sp, 'Jeder Vorschlag ist in sich stimmig')
    && !str_contains($sp, 'gegenübergestellt') && str_contains(BAUSTEIN_DEFINITION['FORM']['nicht'], 'ein weiteres Ergebnis (AUFGABE)'));
pruefe('HINTERGRUND und PASST WENN: Nichtwissen steht als Satz in der Lage, nicht im Stoff; getippter Prüfpunkt über die Person wird Tatsache an der Antwort',
    str_contains($zt, 'Was die Person nicht weiß („ob die Grafik auch kommt“), ist kein Stoff') && str_contains($zt, 'ist es ein Zweck: Es steht mit ihren Wörtern im wozu und wird kein Prüfpunkt') && str_contains($zt, 'nie zu etwas, das die Person nicht weiß'));
pruefe('WOZU: Anlass steht nicht in der AUFGABE, schon nur mit Anlass und Ziel',
    str_contains($zt, 'auch wenn die Eingabe zur AUFGABE ihn nennt') && !str_contains($zt, 'Dann ist wozu leer') && str_contains($sp, 'Prüf den Satz für schon: Nennt er ein Tun nach dem Ergebnis und, was die Person damit erreichen will?') && str_contains($sp, 'Jeder Vorschlag ist ein ganzer Satz in Ich-Form mit Anlass und Ziel') && str_contains($zt, 'nennen die Eingaben beides, stehen beide im wozu')
    && str_contains(BAUSTEIN_DEFINITION['AUFGABE']['nicht'], 'der Grund und der Anlass') && str_contains($zt, 'ist Gegenstand und bleibt in der aufgabe') && str_contains($zt, 'gilt für wozu dasselbe wie für lage')
    && !str_contains(zuordnung_doppelt_ort('WOZU', 'AUFGABE', ''), 'leer') && str_contains(zuordnung_doppelt_ort('PASST WENN', 'AUFGABE', ''), 'oder bleibt leer'));
// Nachlauf nur der Zuordnung: liest einen trockenen Lauf, rechnet den Schluss neu, kostet trocken nichts
$nl = sys_get_temp_dir() . '/pb_nachlauf_' . getmypid();
@mkdir("$nl/lauf", 0777, true);
exec('cd ' . escapeshellarg($wurzel) . ' && env PB_TROCKEN=1 PB_ANBIETER= PB_AGENT= PB_FAELLE=40 PB_ERGEBNISSE=' . escapeshellarg("$nl/lauf") . ' php tests/lauf.php 3 > /dev/null 2>&1', $_, $nl_rc1);
exec('cd ' . escapeshellarg($wurzel) . ' && env PB_TROCKEN=1 PB_ANBIETER= PB_AGENT= PB_ERGEBNISSE=' . escapeshellarg("$nl/neu") . ' php tests/zuordnung_nachlauf.php ' . escapeshellarg("$nl/lauf") . ' 2>&1', $nl_aus, $nl_rc2);
$nl_neu = glob("$nl/neu/*/fall-3.json");
$nl_d = $nl_neu ? json_decode((string)file_get_contents($nl_neu[0]), true) : null;
$nl_alt = glob("$nl/lauf/*/fall-3.json");
$nl_a = $nl_alt ? json_decode((string)file_get_contents($nl_alt[0]), true) : null;
exec('cd ' . escapeshellarg($wurzel) . ' && env PB_TROCKEN= PB_ANBIETER= PB_AGENT= php tests/zuordnung_nachlauf.php ' . escapeshellarg("$nl/lauf") . ' 2>&1', $_, $nl_rc3);
pruefe('Nachlauf Zuordnung: trocken aus gespeichertem bau, derselbe fertige Prompt wie im Lauf (Schein-KI antwortet auf gleiche Eingabe gleich); ohne PB_TROCKEN oder PB_ANBIETER=claude kein Lauf',
    $nl_rc1 === 0 && $nl_rc2 === 0 && is_array($nl_d) && is_array($nl_a) && array_values(preg_grep('/^FERTIGER PROMPT:\n/u', array_column($nl_d['protokoll'], 'text'))) === array_values(preg_grep('/^FERTIGER PROMPT:\n/u', array_column($nl_a['protokoll'], 'text')))
    && (bool)preg_grep('/^FERTIGER PROMPT:\n/u', array_column($nl_d['protokoll'], 'text')) && (float)$nl_d['zuordnung_kosten_eur'] === 0.0 && $nl_rc3 === 1,
    implode(' | ', array_slice($nl_aus, -3)));
$lauf_ordner[] = $nl;
