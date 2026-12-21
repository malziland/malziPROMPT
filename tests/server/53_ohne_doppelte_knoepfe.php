<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 53

declare(strict_types=1);

// ---------- Entscheidung fragen: keine doppelte Mengenfrage, keine sinnlosen Knöpfe ----------
echo "\nEntscheidung fragen: keine doppelten Mengenfragen und keine sinnlosen Knöpfe\n";
$d47_eck = fn(string $k) => "Gewählt:\nECKDATEN: $k";
$d47_um = fn(string ...$k) => ['frage' => 'Wie viele?', 'betont' => '', 'warum' => 'w', 'vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], $k), 'empfohlen' => false];
$d47_knoepfe = fn(string $eck, string ...$k) => array_column(umfang_bereinigen($d47_um(...$k), $d47_eck($eck))['vorschlaege'], 'knopf');
pruefe('Umfang entfällt, wenn die Menge schon genannt ist (Folien, Wörter, Karten); Frage und Knöpfe sind leer',
    $d47_knoepfe('5-7 minuten, max 6 folien', '5 bis 6 Folien', '7 bis 8 Folien') === [] && $d47_knoepfe('200-250 wörter', '200 Wörter') === []
    && $d47_knoepfe('etwa 15 stück', '20 Lernkarten') === [] && umfang_bereinigen($d47_um('20 Karten'), $d47_eck('15 karten'))['frage'] === '');
pruefe('Umfang bleibt, wenn etwas anderes genannt ist (Lernzeit, Länge des eigenen Buchs, keine Angabe)',
    $d47_knoepfe('45 min pro tag', '20 Aufgaben') === ['20 Aufgaben'] && $d47_knoepfe('das buch hat 200 seiten', '2 Seiten') === ['2 Seiten']
    && $d47_knoepfe('keine Angabe', '2 Seiten') === ['2 Seiten']);
$d47_idee = fn(string $idee, string ...$k) => array_column(umfang_bereinigen($d47_um(...$k), "$idee\nGewählt:\nECKDATEN: zu zweit")['vorschlaege'], 'knopf');
pruefe('Umfang entfällt, wenn genau diese Menge schon in der Idee steht; eine andere Sache oder Lernzeit pro Tag zählt nicht',
    $d47_idee('abschlussprojekt präsentieren 10 min, pv anlage', '10 Minuten') === [] && $d47_idee('plan, ich lerne 10 min pro tag', '10 Minuten') === ['10 Minuten']
    && $d47_idee('10 vokabeln lernen', '10 Minuten') === ['10 Minuten'] && $d47_idee('referat über pv', '10 Minuten') === ['10 Minuten']);
$d47_art = ['5 Wochen mit Tagesplan', '5 Wochen mit Wochenplan', '5 Wochen mit Probeaufgaben je Woche'];
pruefe('Umfang bleibt, wenn die Knöpfe auch nach der Art fragen („5 Wochen mit Tagesplan“ oder „mit Wochenplan“)',
    $d47_knoepfe('5 Wochen', ...$d47_art) === $d47_art && $d47_knoepfe('5 Wochen', '1 Woche', '4 Wochen', 'Weiß ich noch nicht') === []);
pruefe('Umfang: „Weiß ich noch nicht“ von der KI und gleiche Knöpfe kommen kein zweites Mal',
    $d47_knoepfe('keine Angabe', '3 Seiten', 'Weiß ich noch nicht', '3 seiten', '5 Seiten') === ['3 Seiten', '5 Seiten']);
$d47_absichern = antwort_absichern(['umfang' => $d47_um('5 Folien', '8 Folien', '10 Folien'), 'form' => $d47_um('A a', 'B b', 'C c')], form_schema(), 'präsentation', $d47_eck('max 6 folien'));
pruefe('antwort_absichern() lässt die doppelte Mengenfrage weg und FORM unberührt', $d47_absichern['umfang']['vorschlaege'] === [] && count($d47_absichern['form']['vorschlaege']) === 3);

$d47_faelle = [
    ['mach mir karteikarten aus meiner mitschrift', 'Erstell mir Karteikarten aus meiner Mitschrift.', false],
    ['referat über die weimarer republik mit powerpoint', 'Erstell mir eine Gliederung.', false],
    ['wir müssen unser abschlussprojekt präsentieren', 'Folien zur PV-Anlage', false],
    ['mach uns einen zeitplan für die diplomarbeit', 'Zeitplan für die Diplomarbeit', false],
    ['mathe schularbeit in 5 tagen', 'Lernplan für 5 Tage', true],
    ['übungen zu meinem referat', 'Übungsaufgaben', true],
    ['mein sohn tut sich beim lesen schwer', 'Übungsplan für die Woche', true],
    ['kannst du meinen complaint letter checken', 'Rückmeldung zu deinem Complaint Letter', true],
    ['for schleife in python versteh ich nicht', 'Erklärung der for-Schleife', true],
    ['', '', true],
];
pruefe('Knopf „von vorn“ nur, wo es etwas zu lernen gibt; bei einer Rückmeldung bleibt er', array_map(fn($f) => anfang_passt($f[0], $f[1]), $d47_faelle) === array_column($d47_faelle, 2));
$d47_seite = (string)file_get_contents("$paket/index.html");
if (preg_match('#^const OHNE_STOFF=.*$#m', $d47_seite, $d47_k) && preg_match('#^function anfangPasst\(.*$#m', $d47_seite, $d47_a) && preg_match('#^function versteckt\(.*$#m', $d47_seite, $d47_v)) {
    $d47_js = sys_get_temp_dir() . '/pb-anfang-' . bin2hex(random_bytes(4)) . '.js';
    file_put_contents($d47_js, "let s={};\n$d47_k[0]\n$d47_a[0]\n$d47_v[0]\nconst f=" . json_encode($d47_faelle, JSON_UNESCAPED_UNICODE)
        . ";const abgewaehlt=()=>[];const h={id:'haengt'};s={idee:'zeitplan',wahl:{aufgabe:'Zeitplan'}};console.log(JSON.stringify([f.map(x=>anfangPasst(x[0],x[1])),[versteckt(h,3,false),versteckt(h,3,true),versteckt(h,2,false),versteckt({id:'inhalte'},3,false)]]))");
    $d47_aus = trim((string)shell_exec('node ' . escapeshellarg($d47_js) . ' 2>&1'));
    @unlink($d47_js);
    pruefe('Seite (gebaut, mit node): anfangPasst() urteilt wie anfang_passt(); ausgeblendet nur der letzte, nicht gewählte Knopf der Hilfe-Frage',
        json_decode($d47_aus, true) === [array_column($d47_faelle, 2), [true, false, false, false]], "node: $d47_aus");
} else {
    pruefe('Seite enthält anfangPasst() und versteckt()', false);
}
