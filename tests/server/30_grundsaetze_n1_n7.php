<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 30

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Entscheidung eckdaten-und-form: Grundsätze N1 bis N7 ----------
// N1: ein Eckdatum ist Frage, Sache und Wert; der Baustein folgt aus dem Bezug, das Gezählte nennt die KI
$n1_mat = ['art' => 'textlaenge', 'zahl' => '20', 'einheit' => 'seite', 'bezug' => 'material'];
$n1_ant = ['art' => 'textlaenge', 'zahl' => '2', 'einheit' => 'seite', 'bezug' => 'antwort'];
pruefe('N1 (Entscheidung eckdaten-und-form): der Baustein folgt aus dem Bezug, nicht aus der Art; die Länge des eigenen Materials gehört zur Lage, nie in FORM',
    eckdaten_baustein($n1_mat) === 'hintergrund' && eckdaten_baustein($n1_ant) === 'form' && eckdaten_satz($n1_mat) === 'Meine Arbeit ist 20 Seiten lang.'
    && eckdaten_baustein(['art' => 'textlaenge', 'zahl' => '2', 'einheit' => 'seite']) === 'form' // ohne Bezug der erste der Art
    && !eckdaten_wert_gueltig(['art' => 'budget', 'zahl' => '20', 'einheit' => 'euro', 'bezug' => 'antwort']) // ein Bezug, den die Art nicht kennt
    && eckdaten_baustein(['art' => 'zeitraum', 'zahl' => '2', 'einheit' => 'woche']) === 'hintergrund');
$n1_k = eckdaten_knoepfe('anzahl', [['zahl' => '3', 'einheit' => 'Rezepte'], ['zahl' => '5', 'einheit' => 'Rezepte']], 'Wie viele Rezepte brauchst du?');
pruefe('N1: bei „anzahl“ nennt die KI das Gezählte; es muss die Sache der Frage sein, keine Einheit, die sie umbenennt, und einheitlich',
    count($n1_k) === 2 && $n1_k[0]['satz'] === 'Die Antwort umfasst 3 Rezepte.' && $n1_k[1]['wert']['bezug'] === 'antwort'
    && eckdaten_knoepfe('anzahl', [['zahl' => '3', 'einheit' => 'Seiten'], ['zahl' => '5', 'einheit' => 'Seiten']], 'Wie viele Rezepte brauchst du?') === []
    && eckdaten_knoepfe('anzahl', [['zahl' => '3', 'einheit' => 'Rezepte'], ['zahl' => '5', 'einheit' => 'Rezeptideen']], 'Wie viele Rezepte brauchst du?') === []
    && eckdaten_sache_in_frage('Aufgaben', 'Wie viele Übungsaufgaben?') && !eckdaten_sache_in_frage('Fragen', 'Wie viele Folien?')
    && !eckdaten_sache_gueltig('3 Rezepte') && !eckdaten_sache_gueltig(''), json_encode($n1_k, JSON_UNESCAPED_UNICODE));
$zr = fn(...$p) => array_map(fn($x) => ['zahl' => $x[0], 'einheit' => $x[1]], $p);
pruefe('N1: Einzahl und Mehrzahl derselben Sache ergeben eine Zählreihe („1 Folie“, „3 Folien“; „1 Buch“, „2 Bücher“), verschiedene Sachen nicht',
    count(eckdaten_knoepfe('anzahl', $zr(['1', 'Folie'], ['3', 'Folien'], ['5', 'Folien']), 'Wie viele Folien sollen es sein?', 'antwort')) === 3
    && count(eckdaten_knoepfe('anzahl', $zr(['1', 'Buch'], ['2', 'Bücher'], ['3', 'Bücher']), 'Wie viele Bücher hast du gelesen?', 'material')) === 3
    && eckdaten_knoepfe('anzahl', $zr(['3', 'Folien'], ['5', 'Bilder'], ['8', 'Folien']), 'Wie viele Folien und Bilder?', 'antwort') === []
    && eckdaten_sache_gleich('Beispiel', 'Beispiele') && !eckdaten_sache_gleich('Rezepte', 'Rezeptideen'));
pruefe('N1: ein kurzes Gezähltes trifft nur sich selbst oder ein Wort, das ganz darauf endet („Ausflugsorte“, nicht „Antworten“)',
    eckdaten_sache_in_frage('Orte', 'Wie viele Ausflugsorte?') && !eckdaten_sache_in_frage('Orte', 'Wie viele Antworten brauchst du?')
    && !eckdaten_wert_da(['art' => 'anzahl', 'zahl' => '5', 'einheit' => 'Orte', 'bezug' => 'lage'], 'Gib zu jedem Tag 5 kurze Antworten.')
    && eckdaten_wert_da(['art' => 'anzahl', 'zahl' => '5', 'einheit' => 'Orte', 'bezug' => 'lage'], 'Plane 5 Ausflugsorte ein.')
    && eckdaten_einsetzen(['eckdaten' => [['art' => 'anzahl', 'zahl' => '5', 'einheit' => 'Orte', 'bezug' => 'lage']],
        'eckdaten_fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Orte wollt ihr besuchen?', 'bezug' => 'lage']]],
        'Erstell mir einen Reiseplan. Beantworte jede Frage mit 5 kurzen Antworten.')['hintergrund'] === ['Dabei geht es um 5 Orte.']);
$um_k = "KLASSE: " . TEST_KLASSE . "\nIDEE: präsentation über wale 10 folien";
$um_v = fn($k) => ['knopf' => $k, 'satz' => "Es sind $k."];
$um_a = ['umfang' => ['frage' => 'Wie viele Folien?', 'betont' => '', 'warum' => 'x', 'empfohlen' => false,
    'vorschlaege' => [$um_v('10 Folien'), $um_v('12 bis 15 Folien'), $um_v('5 bis 7 Folien')]],
    'form' => ['frage' => 'Wie?', 'betont' => '', 'warum' => 'x', 'empfohlen' => false,
    'vorschlaege' => [$um_v('Je Folie Titel und Stichpunkte'), $um_v('Sprechtext pro Folie'), $um_v('Ideen für Bilder')]]];
$um_m = antwort_maengel($um_a, form_schema(), $um_k);
pruefe('Umfang gegen eine Zahl der Idee: die anderen Spannen fallen weg, ohne Nachfrage (sie widerspräche wieder); die Zahl der Person bleibt',
    count($um_m) === 2 && !maengel_neu_fragen($um_m)
    && array_column(antwort_absichern($um_a, form_schema(), $um_k)['umfang']['vorschlaege'], 'knopf') === ['10 Folien']
    && maengel_neu_fragen(['form 2: Zahl widerspricht der Eingabe (12 folien, getippt 10)']), json_encode($um_m, JSON_UNESCAPED_UNICODE));
$n1_s = eckdaten_seite(['fragen' => [['art' => 'anzahl', 'frage' => 'Wie viele Seiten hat deine Arbeit?', 'bezug' => 'material',
    'werte' => [['zahl' => '10', 'einheit' => 'Seiten'], ['zahl' => '20', 'einheit' => 'Seiten']]]]]);
pruefe('N1: die Seite trägt den Bezug je Frage bis in die Knöpfe; „material“ setzt den Satz in die Lage',
    ($n1_s['fragen'][0]['bezug'] ?? '') === 'material' && ($n1_s['fragen'][0]['knoepfe'][0]['wert']['bezug'] ?? '') === 'material'
    && ($n1_s['fragen'][0]['knoepfe'][0]['satz'] ?? '') === 'Meine Arbeit umfasst 10 Seiten.', json_encode($n1_s, JSON_UNESCAPED_UNICODE));
$n1_w = ['eckdaten' => [], 'eckdaten_eigen' => 'so 30 seiten', 'eckdaten_fragen' => [['art' => 'textlaenge', 'frage' => 'Wie lang ist deine Arbeit?', 'bezug' => 'material']]];
$n1_z = zuordnen_eingabe(['aufgabe' => 'Erstell mir eine Zusammenfassung.', 'wozu' => '', 'form' => '', 'klasse' => TEST_KLASSE] + $n1_w, 'x');
pruefe('N1: Getipptes geht mit seiner Frage und deren Baustein an die Zuordnung',
    str_contains($n1_z, 'Antwort auf „Wie lang ist deine Arbeit?“ (' . ECKDATEN_BEZUG_TEXT['material'] . ')') && str_contains($n1_z, 'so 30 seiten'), $n1_z);
// N2: die Lücke klärt den Gegenstand; dieselbe Frage kommt kein zweites Mal, ERST FRAGEN nimmt die Frage der Seite
pruefe('N2 (Entscheidung eckdaten-und-form): gleiche Fragen nur nach Wortlaut (Groß/klein, Satzzeichen), nie leer',
    fragen_gleich('Welches Thema?', 'welches thema') && !fragen_gleich('Welches Thema?', 'Welche Themen?') && !fragen_gleich('', '?'));
pruefe('N2: offene Inhalte fragt ERST FRAGEN im Wortlaut der Seite; wiederholt die Inhalte-Frage die Lücke, entfällt sie',
    offene_fragen(['offen' => ['inhalte'], 'inhalte' => [], 'inhalte_frage' => 'Welche Kapitel kommen dran?']) === ['Welche Kapitel kommen dran?']
    && offene_fragen(['offen' => ['inhalte'], 'inhalte' => []]) === [FRAGE_INHALTE_OFFEN]
    && offene_fragen(['offen' => ['inhalte'], 'inhalte' => [], 'inhalte_frage' => 'Welches Thema?', 'stichwort_frage' => 'Welches Thema?', 'stichwort' => 'x']) === []);
$seite18 = (string)file_get_contents("$paket/index.html");
$lauf18 = messlauf_quelle();
pruefe('N2: Seite und Messlauf lassen den Inhalte-Schritt bei gleicher Frage wie die Lücke gleich weg und schicken die Frage mit',
    str_contains($seite18, 'function fragenGleich(a,b)') && str_contains($seite18, "fragenGleich(f.frage,(fakt('luecke')||{}).frage)") && str_contains($seite18, 'inhalte_frage:')
    && str_contains($lauf18, "\$id === 'inhalte' && fragen_gleich(") && str_contains($lauf18, "'inhalte_frage' =>"));
// N4: Zahlen der Lage gehören zu den Eckdaten, die Seite entfällt nie
pruefe('N4 (Entscheidung eckdaten-und-form): ohne gültige Frage steht die feste Frage nach Zahlen mit Freifeld da, nie keine Seite; Zahlen der Lage sind Arten',
    eckdaten_seite(null)['frei'] === ECKDATEN_FRAGE_OFFEN && eckdaten_seite(['fragen' => []])['titel'] === ECKDATEN_FRAGE_OFFEN && eckdaten_seite(null)['fragen'] === []
    && isset(ECKDATEN_ARTEN['zeitraum'], ECKDATEN_ARTEN['budget']) && ECKDATEN_ARTEN['zeitraum']['bezug'] === ['lage']
    && str_contains(json_encode(start_schema(), JSON_UNESCAPED_UNICODE), 'auch Zahlen ihrer Lage'));
// N5: ohne Eckdatum zur Antwort ist der Umfang eine eigene Einzelwahl auf dem FORM-Bildschirm
pruefe('N5 (Entscheidung eckdaten-und-form): Umfang als eigene Einzelwahl über FORM, „Weiß ich noch nicht“ dabei; der gewählte Satz steht vorn in FORM und in Anfrage 4',
    str_contains($seite18, '<div class="reihe umfang" role="group" aria-labelledby="zw-umfang">') && str_contains($seite18, "{knopf:WEISS_NICHT,satz:''}")
    && str_contains($seite18, "form:kappe(satzweise([w.umfang||'',") && str_contains($seite18, '.reihe.umfang{grid-template-columns:1fr 1fr}')
    && str_contains($seite18, "['form','passt_wenn','umfang'].forEach") && str_contains($lauf18, "[\$wahl['umfang'], \$zeig['umfang']] = match (true)")
    && str_contains($lauf18, "[\$w['umfang'] ?? '', ...(is_array(\$w['form'] ?? '')") && str_contains($seite18, "function text4(){const f=[s.wahl.umfang||'',")
    // Fall 1 fragt auf der Eckdaten-Seite nach der Redezeit (Größe der Antwort): dann kommt keine zweite Größenfrage (Entscheidung fragen)
    && !in_array('umfang', array_column(json_decode((string)file_get_contents(messlauf_faelle_1_2() . '/fall-1.json'), true)['protokoll'], 'schritt'), true)
    && str_contains($lauf18, "!umfang_entfaellt(eckdaten_fragen_seite(\$fakt('eckdaten')))") && str_contains($seite18, '!umfangEntfaellt()&&s.k3&&s.k3.umfang'));
// N7: eine offen gelassene Eckdaten-Frage bleibt offen; Anfrage 3 erfährt sie, FORM setzt keinen Wert dafür
pruefe('N7 (Entscheidung eckdaten-und-form): offen gelassene Eckdaten-Fragen stehen in Anfrage 3 (Seite und Messlauf), getippt nicht; der System-Prompt sagt, dass FORM keinen Wert dafür setzt',
    str_contains($seite18, "ANFRAGE3_OFFEN+' '") && str_contains($lauf18, "[ANFRAGE3_OFFEN . ' ' . implode(' | ', \$offen)]")
    && str_contains($lauf18, "\$offen = (\$e['eigen'] ?? '') !== '' ? [] :") && str_contains($sp20, 'offen gelassen, setzt kein form-Vorschlag einen Wert dafür; danach fragt die KI am Ende selbst.'));
