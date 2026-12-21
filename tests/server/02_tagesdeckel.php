<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 02

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zaehler.php';

// ---------- Tagesdeckel ----------
echo "Tagesdeckel 3 (stellvertretend für 3000)\n";
$o = kopie_mit(['tagesdeckel_antworten' => 3]); [$p, $url] = server($o);
for ($i = 1; $i <= 3; $i++) { [$s] = anfrage($url, $start("bau $i")); pruefe("Antwort $i von 3 geht", $s === 200, "Status $s"); }
[$s, $d] = anfrage($url, $start('bau 4')); pruefe('Antwort 4 gesperrt (429 deckel)', $s === 429 && $d['fehler'] === 'deckel', "Status $s");
proc_terminate($p);
$o = kopie_mit(['tagesdeckel_antworten' => 3], ['tag' => ['datum' => $gestern, 'antworten' => 3, 'eur' => 0]]); [$p, $url] = server($o);
[$s] = anfrage($url, $start('neuer tag')); pruefe('neuer Kalendertag zählt von vorne', $s === 200, "Status $s");
proc_terminate($p);
$o = kopie_mit(['tageslimit_eur' => 1], ['tag' => ['datum' => date('Y-m-d'), 'antworten' => 0, 'eur' => 1.0]]); [$p, $url] = server($o);
[$s, $d] = anfrage($url, $start('x')); pruefe('Euro-Limit erreicht (429 deckel)', $s === 429 && $d['fehler'] === 'deckel', "Status $s");
$meldung_erreicht = $d['meldung'] ?? '';
proc_terminate($p);

echo "Euro-Limit: Verbrauch + Reservierung höchstens das Limit (einschließlich)\n";
// Gegen die Mistral-Attrappe: Bei „kaputt200“ (Abbruch ohne JSON) bleibt die Reservierung als Kosten stehen, so ist sie messbar.
// Gleicher Text, gleiche Einstellungen: jede weitere Anfrage reserviert genau denselben Betrag.
$attr_r = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr_r);
$lauf_ordner[] = $attr_r;
copy(TESTS . '/mistral_attrappe.php', "$attr_r/index.php");
[$pa_r, $attr_r_url] = server($attr_r);
$attr_r_url = str_replace('/api.php', '/index.php', $attr_r_url);
$zaehler_lesen = fn(string $o): array => json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
$zaehler_schreiben = fn(string $o, array $z) => file_put_contents("$o/intern/daten/zaehler.json", json_encode($z));
$limit_r = 1.0;
foreach (['tageslimit' => ['tageslimit_eur' => $limit_r, 'herkunft_tageslimit_eur' => 0], 'herkunft' => ['tageslimit_eur' => 0, 'herkunft_tageslimit_eur' => $limit_r]] as $art => $grenzen) {
    $o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_url' => $attr_r_url] + $grenzen);
    file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
    [$p, $url] = server($o);
    [$s] = anfrage($url, $start('kaputt200'));
    $z = $zaehler_lesen($o);
    $schluessel_h = (string)array_key_first($z['tag']['herkunft']);
    $reserve_r = $art === 'tageslimit' ? $z['tag']['eur'] : $z['tag']['herkunft'][$schluessel_h]['eur'];
    pruefe("$art: Reservierung messbar (Abbruch lässt sie als Kosten stehen)", $s === 502 && $reserve_r > 0 && $reserve_r < $limit_r, "Status $s, $reserve_r €");
    $setzen = function (float $eur) use ($o, $art, $schluessel_h, $zaehler_lesen, $zaehler_schreiben): void {
        $z = $zaehler_lesen($o);
        $art === 'tageslimit' ? $z['tag']['eur'] = $eur : $z['tag']['herkunft'][$schluessel_h]['eur'] = $eur;
        $z['tag']['herkunft'][$schluessel_h]['n'] = 0; // die Grenze je Minute spielt hier nicht mit
        $zaehler_schreiben($o, $z);
    };
    $setzen(round($limit_r - $reserve_r, 6));
    [$s, $d] = anfrage($url, $start('kaputt200'));
    pruefe("$art: Verbrauch + Reservierung genau am Limit: Anfrage startet", $s === 502 && ($d['fehler'] ?? '') === 'ki', "Status $s " . ($d['fehler'] ?? ''));
    $setzen(round($limit_r - $reserve_r + 0.01, 6));
    [$s, $d] = anfrage($url, $start('kaputt200'));
    $soll_fehler = $art === 'tageslimit' ? 'deckel' : 'herkunft';
    pruefe("$art: 1 Cent darüber: abgelehnt (429 $soll_fehler), nichts reserviert" . ($art === 'tageslimit' ? ', dieselbe Meldung wie beim erreichten Limit' : ''),
        $s === 429 && ($d['fehler'] ?? '') === $soll_fehler && ($art !== 'tageslimit' || ($d['meldung'] ?? '') === $meldung_erreicht)
        && abs(($art === 'tageslimit' ? $zaehler_lesen($o)['tag']['eur'] : $zaehler_lesen($o)['tag']['herkunft'][$schluessel_h]['eur']) - round($limit_r - $reserve_r + 0.01, 6)) < 1e-9,
        "Status $s " . ($d['fehler'] ?? ''));
    proc_terminate($p);
}
proc_terminate($pa_r);

echo "Euro-Limit bei gleichzeitigen Anfragen\n";
// Limit trägt genau eine Reservierung (gemessen in 3a, Schein-KI rechnet mit denselben Mistral-Preisen), nicht zwei.
// Gleichzeitigkeit erzwungen, nicht erhofft: Ein Arbeiter von „php -S“ nimmt mehrere Verbindungen an und bearbeitet sie nacheinander;
// gemessen endeten zweite und dritte 200 nach 0,42 und 0,85 s, also erst nach der ersten Antwort, als die Reservierung
// schon frei war. Darum je Anfrage ein eigener Server auf demselben Ordner (ein Zähler), und die Schein-KI dieser Kopie hält ihre
// Antwort an, bis der Test „frei“ setzt: erst, wenn die vier anderen Anfragen beantwortet sind (höchstens 5 s).
$o = kopie_mit(['anbieter' => 'mistral', 'tageslimit_eur' => round(1.5 * $reserve_r, 6)]); // Reservierung wie bei $reserve_r gemessen (Mistral-Preis)
$frei_3b = "$o/intern/frei_3b";
$schein_3b = (string)file_get_contents("$o/intern/ki/schein_ki.php");
file_put_contents("$o/intern/ki/schein_ki.php", str_replace('usleep(400000); // damit man die Ladeanzeige sieht',
    '$t3b = microtime(true); while (!is_file(' . var_export($frei_3b, true) . ') && microtime(true) - $t3b < 5) { usleep(10000); }', $schein_3b, $ersetzt_3b));
$server_3b = array_map(fn() => server($o), range(0, 4));
$mh = curl_multi_init();
$hs = [];
foreach ($server_3b as $i => [, $u]) {
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($start("parallel $i")), CURLOPT_TIMEOUT => 20]);
    curl_multi_add_handle($mh, $ch);
    $hs[] = $ch;
}
$t_3b = microtime(true);
$vor_frei = [];
do {
    curl_multi_exec($mh, $laufend);
    curl_multi_select($mh, 0.01);
    while ($info = curl_multi_info_read($mh)) {
        if (!is_file($frei_3b)) $vor_frei[] = curl_getinfo($info['handle'], CURLINFO_HTTP_CODE);
    }
    if (!is_file($frei_3b) && (count($vor_frei) >= 4 || microtime(true) - $t_3b > 5)) touch($frei_3b);
} while ($laufend);
$stati = array_map(fn($ch) => (int)curl_getinfo($ch, CURLINFO_HTTP_CODE), $hs);
sort($stati);
sort($vor_frei);
pruefe('5 gleichzeitige Anfragen, Limit reicht für eine: genau eine geht durch (die vier anderen abgelehnt, während die eine ihre Reservierung hält)',
    $ersetzt_3b === 1 && $stati === [200, 429, 429, 429, 429] && $vor_frei === [429, 429, 429, 429], implode(',', $stati) . ' vor frei: ' . implode(',', $vor_frei));
[$s] = anfrage($server_3b[0][1], $start('danach')); pruefe('nach der Antwort ist die Reservierung frei, nächste Anfrage geht', $s === 200, "Status $s");
foreach ($server_3b as [$p3b]) proc_terminate($p3b);
