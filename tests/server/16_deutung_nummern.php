<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 16

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/deutung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Deutung: Nummern, Rücknahme, Nebensatz, Ordnungszahlen (Entscheidung sieben-bausteine) ----------
echo "Deutung: Strukturregeln\n";
$dp = fn(array $d, string $e, array $mehr = []) => deutung_pruefen($dt($d), $mehr + $mit($e));
pruefe('Nummern: eine Ziffer in einer Zahl ist keine Nummer, eine Zahl mit Einheit ein Wert (auch als Bereich)',
    deuten_nummern('so 1,5 seiten, lösungen 0,5 seite extra')['nr'] === [] && deuten_nummern('3-5 seiten')['nr'] === []
    && deuten_nummern('3 punkt') === ['nr' => [3], 'bereich' => [], 'ohne' => []]
    && ($g = $dp(['wahl' => [1], 'zusatz' => '1,5 seiten'], 'so 1,5 seiten')) !== 'wahl' && is_array($g) && $g['wahl'] === [] && $g['zusatz'] === '1,5 seiten');
pruefe('Nummern: Bereiche zählen ganz, „2,4“ ohne Einheit ist eine Liste, „ohne N“ schließt aus, „A, nein B“ gilt als B',
    deuten_nummern('1-3 und 5') === ['nr' => [1, 2, 3, 5], 'bereich' => [1, 2, 3], 'ohne' => []] && deuten_nummern('1 bis 3')['nr'] === [1, 2, 3]
    && deuten_nummern('2,4')['nr'] === [2, 4] && deuten_nummern('alle, vllt ohne 3')['ohne'] === [3] && deuten_nummern('3, nein 4 jahre')['nr'] === []
    && deuten_nummern('3, nein 2')['nr'] === [2]);
$g9 = $dp(['wahl' => [1, 3]], '1-3');
$g20 = $dp(['wahl' => [1, 2, 3], 'zusatz' => 'ohne 3'], 'alle, ohne 3');
pruefe('Nummern: ein Bereich, der die Wahl schneidet, gilt ganz; ausgeschlossene Nummern fallen aus Wahl und Zusatz',
    is_array($g9) && $g9['wahl'] === [1, 2, 3] && is_array($g20) && $g20['wahl'] === [1, 2] && $g20['zusatz'] === '', json_encode([$g9, $g20], JSON_UNESCAPED_UNICODE));
$g8 = $dp(['wahl' => [1, 2, 3], 'zusatz' => 'the result should be in German'], '1, 2 and 3, but the result should be in German');
pruefe('Nummernreste („and 3“, „ohne 3“, „5“) kommen nie in einen Zusatz', is_array($g8) && $g8['zusatz'] === 'the result should be in German'
    && deuten_zusatz_saeubern('kürzer, and 3') === 'kürzer' && deuten_zusatz_saeubern('5') === '' && deuten_zusatz_saeubern('kapitel 2 und 3') === 'kapitel 2 und 3'
    && deuten_gespraech('vllt ohne 3') && !deuten_gespraech('3 seiten'), json_encode($g8, JSON_UNESCAPED_UNICODE));
$gf = $dp(['frage' => true], 'wieso brauchst du das? 2');
pruefe('Eine gültige Nummer bleibt gewählt, auch neben einer Frage an das Werkzeug; ohne Nummer bleibt es die Gegenfrage',
    is_array($gf) && $gf['wahl'] === [2] && $gf['frage'] === false && $dp(['frage' => true], 'hä? 1')['wahl'] === [1]
    && $dp(['frage' => true], 'was meinst du damit?')['frage'] === true, json_encode($gf, JSON_UNESCAPED_UNICODE));
$gz = ['gewaehlt' => ['aufgabe' => 'Erklärung zu Brüchen', 'inhalte' => 'Kürzen und Erweitern']];
$gr1 = $dp(['zurueck' => ['aufgabe', 'inhalte'], 'zusatz' => '20 fragen'], 'vergiss das von vorhin, gilt nicht, 20 fragen', $gz);
$gr2 = $dp(['zurueck' => ['aufgabe']], 'vergiss das mit den brüchen', $gz);
$gr3 = $dp(['zurueck' => ['aufgabe', 'inhalte']], 'vergiss das von vorhin', $gz);
$gr4 = $dp(['zurueck' => ['aufgabe']], 'vergiss das mit der tabelle', $gz);
// geändert (Satz 6): Eine Rücknahme ohne genanntes Ziel gilt dem zuletzt beantworteten Schritt; nennt sie ein Wort der Frage oder
// der Vorschläge, das nicht gewählt war, wird nachgefragt
pruefe('Rücknahme für den eindeutig gemeinten Teil (Kennung, Baustein, Wort des Gewählten); ohne genanntes Ziel der letzte Schritt',
    is_array($gr1) && $gr1['zurueck'] === ['inhalte'] && $gr1['zusatz'] === '20 fragen' && is_array($gr2) && $gr2['zurueck'] === ['aufgabe']
    && is_array($gr3) && $gr3['frage'] === false && $gr3['zurueck'] === ['inhalte'] && is_array($gr4) && $gr4['frage'] === true
    && $dp(['zurueck' => ['inhalte']], 'die inhalte stimmen nicht', $gz)['zurueck'] === ['inhalte'], json_encode([$gr1, $gr2, $gr3, $gr4], JSON_UNESCAPED_UNICODE));
$ga = $dp(['wahl' => [1, 3], 'zusatz' => 'beim bewerb'], 'beim bewerb mussten wir alles aufbauen');
$gb = $dp(['wahl' => [1], 'zusatz' => 'erst leicht dann schwer'], 'erst leicht dann schwer');
$gc = $dp(['wahl' => [1, 3], 'zusatz' => 'echter mensch oder ki', 'frage' => true], 'echter mensch oder ki? 1 und 3');
pruefe('Deutung: „alle“ nur als Antwort auf die Vorschläge, Ordnungszahl nur mit Endung, Fragetext neben Nummer nie Zusatz',
    is_array($ga) && $ga['wahl'] === [] && $dp(['wahl' => [1, 2, 3]], 'nimm alle drei')['wahl'] === [1, 2, 3] && $dp(['wahl' => [1, 2, 3]], 'alle, aber kurz')['wahl'] === [1, 2, 3]
    && is_array($gb) && $gb['wahl'] === [] && $dp(['wahl' => [1]], 'die erste')['wahl'] === [1]
    && is_array($gc) && $gc['wahl'] === [1, 3] && $gc['zusatz'] === '', json_encode([$ga, $gb, $gc], JSON_UNESCAPED_UNICODE));
$gn = $dp(['zusatz' => 'betrieb, tätigkeiten, was ich glernt hab, reflexion'], 'betrieb, tätigkeiten, was ich glernt hab, reflexion', ['schritt' => 'inhalte', 'gewaehlt' => ['aufgabe' => 'x']]);
pruefe('Ein Satz mit Fragewort ist nur Gespräch, wenn er sich an das Werkzeug richtet; ein Nebensatz („was ich gelernt hab“) ist Inhalt',
    !preg_match('/' . MUSTER_GEGENFRAGE . '/iu', 'was ich glernt hab') && preg_match('/' . MUSTER_GEGENFRAGE . '/iu', 'was meinst du mit form') === 1
    && preg_match('/' . MUSTER_GEGENFRAGE . '/iu', 'was heißt das') === 1 && !deuten_gespraech('was ich glernt hab') && deuten_gespraech('heute hab ich nix gemacht')
    && is_array($gn) && str_contains($gn['zusatz'], 'was ich glernt hab'), json_encode($gn, JSON_UNESCAPED_UNICODE));
pruefe('Ordnungszahlen gelten in jeder Sprache (Zahlen, Wahl)', deuten_zahlen('third year') === [3] && deuten_zahlen('üçüncü sınıf') === [3]
    && deuten_zahlen('treći razred') === [3] && deuten_zahlen('harmadik') === [3] && deuten_zahlen('troisième') === [3]
    && $dp(['wahl' => [2]], 'the 2nd one')['wahl'] === [2] && $dp(['wahl' => [1]], 'prima, passt')['wahl'] === []);
$lb = eingabe_lokal('form', $fs, '1-3 und 5', false);
pruefe('Seite (Nachbau): reine Nummern mit Bereich werden ausgeschrieben, eine zu große fällt weg, die gültigen bleiben gewählt; nur ohne gültige die Meldung',
    !isset($lb['deuten']) && !isset($lb['bleib']) && ($lb['wert'] ?? '') === 'Gib mir kurze Stichpunkte. Erklär es ausführlich mit Beispielen. Mach eine Tabelle.'
    && (eingabe_lokal('form', $fs, '5 und 7', false)['bleib'] ?? '') === 'Da gibt es nur 3 Vorschläge. Tipp einen an oder schreib ein paar Wörter.'
    && str_contains($seite, 'f.vorschlaege[n-1]).filter(x=>x)') && str_contains($seite, 'if(!v.length) return bleib(`Da gibt es nur ${f.vorschlaege.length} Vorschläge.'), json_encode($lb, JSON_UNESCAPED_UNICODE));

// Zahlen und Angaben im Inhalt wählen keinen Knopf und gehen nicht verloren („range(1,10) nur bis 9“ kam einmal als „range(, 10) nur bis“ an)
$zi = fn(string $e) => deutung_ersatz(['schritt' => 'haengt', 'frage' => 'Wobei brauchst du Hilfe?', 'gewaehlt' => [], 'eingabe' => $e,
    'vorschlaege' => array_map(fn($k) => ['knopf' => $k, 'satz' => $k], ['Anfang finden', 'Regeln merken', 'Text kürzen', 'Reihenfolge planen'])]);
// Übliche Wahlsätze wählen, Zahlen der Sache nicht
foreach (['ich glaub 3' => [3], 'am besten 2' => [2], 'variante 3 bitte' => [3], 'kann ich 2 und 3 nehmen?' => [2, 3], '1, 2 und 4 reichen' => [1, 2, 4], 'mit bildern und 2' => [2],
    'tabelle (1)' => [1], '1,3,4' => [1, 3, 4], '1-3' => [1, 2, 3], '2 statt 1' => [2], 'alle bis auf 3' => [1, 2, 4], '1 & 2, ned 4' => [1, 2], '1, ah na 2' => [2], '1 ohne fremdwörter' => [1],
    'um 4 am nachmittag' => [], 'bin in der 4a' => [], 'ich hab 2 geschwister' => [], 'will von 4 auf 3 kommen' => [], 'am 2 mai' => [], '2 hoch 3' => [], 'seite 12 nummer 3' => []] as $e => $wz) {
    $d = $zi((string)$e);
    pruefe("Wahl oder Sache: „{$e}“", $d['wahl'] === $wz && ($wz !== [] || $d['zusatz'] === $e), json_encode($d, JSON_UNESCAPED_UNICODE));
}
pruefe('Wählt die KI eine Nummer, die frei dasteht, bleibt sie gewählt, auch in einem unbekannten Satz; eine Zahl, die nicht dasteht, nie',
    $dp(['wahl' => [2]], 'mega wär 2')['wahl'] === [2] && !in_array(3, (array)($dp(['wahl' => [3], 'zusatz' => 'mega'], 'mega')['wahl'] ?? []), true));
foreach (['2, warum range(1,10) nur bis 9 geht' => [[2], 'warum range(1,10) nur bis 9 geht'], '2, kapitel 3 und 4 kommen dran' => [[2], 'kapitel 3 und 4 kommen dran'],
    '1, stationen 1 bis 3' => [[1], 'stationen 1 bis 3'], 'h2o und co2' => [[], 'h2o und co2'], 'note 4 im zeugnis' => [[], 'note 4 im zeugnis'],
    '2, 3 noten eingeben' => [[2], '3 noten eingeben'], '1 und 3' => [[1, 3], ''], 'die 2 bitte und beispiele' => [[2], 'beispiele'],
    '2 und 3, aber kürzer' => [[2, 3], 'kürzer'], '5-7 min, max 6 folien' => [[], '5-7 min, max 6 folien'], '20%, 400 mg, 3 h' => [[], '20%, 400 mg, 3 h'],
    'nicht die 2 sondern die 3' => [[3], ''], 'kurz, nicht 10 sondern 15 aufgaben' => [[], 'kurz, 15 aufgaben'],
    'mit logarithmus lösen, nicht lösung von nr 7 sondern ein beispiel' => [[], 'mit logarithmus lösen, nicht lösung von nr 7 sondern ein beispiel'],
    'nur die stelle ändern, leere eingaben checken?' => [[], 'nur die stelle ändern, leere eingaben checken'], '2, was heißt das?' => [[2], ''], '2, nein doch 3' => [[3], ''], 'so 0,5 seiten' => [[], '0,5 seiten']] as $e => [$wz, $zz]) {
    $d = $zi($e);
    pruefe("Angabe bleibt, nur eine Nummer wählt: „{$e}“", $d['wahl'] === $wz && $d['zusatz'] === $zz, json_encode($d, JSON_UNESCAPED_UNICODE));
}
pruefe('Nummern: nach „nein doch“ und „lieber“ zählt die Nummer, eine Dezimalzahl bleibt ganz', deuten_nummern('2, nein doch 3')['nr'] === [2, 3]
    && deuten_nummern('1, 2 und 4, nee 4 doch nicht, lieber 3')['nr'] === [1, 2, 4, 3] && deuten_nummern('schritte, so 10 oder 0,1 seiten keine ahnung')['nr'] === [10],
    json_encode([deuten_nummern('2, nein doch 3'), deuten_nummern('1, 2 und 4, nee 4 doch nicht, lieber 3'), deuten_nummern('schritte, so 10 oder 0,1 seiten keine ahnung')]));
