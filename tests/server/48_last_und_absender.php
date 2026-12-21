<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 48
// Ein einzelner Absender legt die Seite nicht lahm: weder mit Rechenzeit noch mit dem Tagesdeckel.

declare(strict_types=1);

echo "Aufrufe je Herkunft und Tag\n";
$zaehler48 = fn(string $o): array => json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
$o = kopie_mit(['herkunft_je_tag' => 2, 'tagesdeckel_antworten' => 4]); [$p, $url] = server($o);
for ($i = 1; $i <= 2; $i++) { [$s] = anfrage($url, $start("bau $i")); pruefe("Aufruf $i von 2 geht", $s === 200, "Status $s"); }
[$s, $d] = anfrage($url, $start('bau 3'));
pruefe('Aufruf 3 derselben Herkunft gesperrt (429 herkunft), nicht gezählt', $s === 429 && ($d['fehler'] ?? '') === 'herkunft' && $zaehler48($o)['tag']['antworten'] === 2, "Status $s");
$z = $zaehler48($o); // dieselbe Anfrage als andere Herkunft: die ausgeschöpfte bekommt einen fremden Kurzwert
$z['tag']['herkunft'] = ['fremd' => current($z['tag']['herkunft'])];
file_put_contents("$o/intern/daten/zaehler.json", json_encode($z));
[$s] = anfrage($url, $start('bau 4'));
pruefe('eine andere Herkunft baut weiter', $s === 200, "Status $s");
proc_terminate($p);
$v48 = require "$wurzel/web/intern/einstellungen.vorlage.php";
pruefe('Vorgabe: Eine Herkunft schafft höchstens die Hälfte des Tagesdeckels', $v48['herkunft_je_tag'] > 0 && $v48['herkunft_je_tag'] <= $v48['tagesdeckel_antworten'] / 2,
    "{$v48['herkunft_je_tag']} von {$v48['tagesdeckel_antworten']}");
$codes48 = ['LONDON7' => ['gueltig_bis' => date('Y-m-d'), 'max_bauten' => 5]];
$o = kopie_mit(['herkunft_je_tag' => 1, 'code_pflicht' => true, 'codes' => $codes48]); [$p, $url] = server($o);
[$s1] = anfrage($url, $start('a', 'LONDON7')); [$s2] = anfrage($url, $start('b', 'LONDON7'));
pruefe('mit Workshop-Code gilt die Grenze des Codes, nicht die je Herkunft', $s1 === 200 && $s2 === 200, "Status $s1, $s2");
proc_terminate($p);

echo "Anschluss einer Adresse\n";
laden(SERVERLISTE);
pruefe('IPv6: gleicher /64-Bereich ist derselbe Anschluss, der nächste ein anderer', anschluss('2001:db8:1:2::1') === anschluss('2001:db8:1:2:ffff:1:2:3') && anschluss('2001:db8:1:2::1') !== anschluss('2001:db8:1:3::1'));
pruefe('IPv4: die ganze Adresse, auch in IPv6-Schreibweise', anschluss('192.0.2.7') === '192.0.2.7' && anschluss('::ffff:192.0.2.7') === '192.0.2.7' && anschluss('192.0.2.7') !== anschluss('192.0.2.8'));
pruefe('keine Adresse bleibt, wie sie ist', anschluss('') === '' && anschluss('unbekannt') === 'unbekannt');

echo "Rechenzeit einer Anfrage ohne Code und ohne Zählung\n";
// Vor der Korrektur wuchs die Zeit mit dem Quadrat der Länge: 24.000 Zeichen „a, “ 68 s. Gemessen wird die Rechenzeit, nicht die Uhr.
$cpu48 = function (callable $f): float {
    $zeit = fn() => ($r = getrusage())['ru_utime.tv_sec'] + $r['ru_utime.tv_usec'] / 1e6;
    $ab = $zeit();
    $f();
    return $zeit() - $ab;
};
$bau48 = ['klasse' => TEST_KLASSE, 'aufgabe' => 'Schreib mir ein Referat über London.', 'wozu' => 'Für Englisch.', 'form' => '5 Folien.', 'passt_wenn' => ['Alles ist richtig.']];
foreach (['a, ', '1, ', '10 Minuten 5 Folien, ', 'nicht 10 sondern 5. '] as $muster48) {
    $wahl48 = $bau48 + ['inhalte' => array_fill(0, 12, mb_substr(str_repeat($muster48, 1000), 0, 1000))];
    $t48 = $cpu48(function () use ($wahl48) { if (bau_pruefen($wahl48) === null) { prompt_bauen($wahl48); } });
    pruefe("12.000 Zeichen „{$muster48}“ in höchstens 3 s", $t48 <= 3, sprintf('%.2f s', $t48));
}

// Eine unendliche Zahl (1e999) ließe Siegel und Antwort leer, weil sie sich nicht als JSON schreiben lässt
$o_inf = kopie_mit([]);
[$p_inf, $url_inf] = server($o_inf);
[$s_inf, $d_inf, $roh_inf] = anfrage($url_inf, '{"nachrichten":[{"role":"user","content":"mathe"}],"klasse":"' . TEST_KLASSE . '","code":1e999}');
proc_terminate($p_inf);
pruefe('Unendliche Zahl in der Anfrage: 400 mit lesbarer Meldung, nie 200 mit leerem Körper', $s_inf === 400 && ($d_inf['fehler'] ?? '') === 'format', "Status $s_inf $roh_inf");
