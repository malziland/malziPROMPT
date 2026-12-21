<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 28

declare(strict_types=1);

// ---------- Wiedergabe der simulierten Person (tests/wiedergabe.php, PB_WIEDERGABE in tests/lauf.php) ----------
echo "Wiedergabe der simulierten Person\n";
$bild_w = "Hinweis: x\nFrage: Was soll die KI liefern?\nWarum? Weil.\n1. Folien mit Stichpunkten (Empfohlen)\n2. Nur Sprechtext\n3. Quiz\n(oder selbst schreiben)";
$eck_w = "Frage: Wie viel Zeit hast du?\nREDEZEIT: A. 3–5 Minuten   B. 5–10 Minuten\nWER PRÄSENTIERT?: C. allein   D. zu zweit\n(je Zeile …)";
$eck_alt_w = "Frage: Wie viel Zeit hast du?\nREDEZEIT: 1. 3–5 Minuten   2. 5–10 Minuten\nWER PRÄSENTIERT?: 3. allein   4. zu zweit\n(je Zeile …)";
$eck_k = ['A' => 'REDEZEIT: 3–5 Minuten', 'B' => 'REDEZEIT: 5–10 Minuten', 'C' => 'WER PRÄSENTIERT?: allein', 'D' => 'WER PRÄSENTIERT?: zu zweit'];
pruefe('Wiedergabe: Knöpfe aus einem gespeicherten Bildschirm (ohne „(Empfohlen)“), Eckdaten mit Buchstaben und, aus älteren Läufen, mit Nummern',
    wiedergabe_knoepfe_aus_bild('aufgabe', $bild_w) === ['Folien mit Stichpunkten', 'Nur Sprechtext', 'Quiz']
    && wiedergabe_knoepfe_aus_bild('eckdaten', $eck_w) === $eck_k
    && wiedergabe_knoepfe_aus_bild('eckdaten', $eck_alt_w) === [1 => 'REDEZEIT: 3–5 Minuten', 2 => 'REDEZEIT: 5–10 Minuten', 3 => 'WER PRÄSENTIERT?: allein', 4 => 'WER PRÄSENTIERT?: zu zweit']
    && wiedergabe_knoepfe_aus_bild('klasse', $bild_w) === []);
$k_w = ['Folien mit Stichpunkten', 'Nur Sprechtext', 'Quiz'];
$wa = fn(string $s, string $t, array $alt, array $neu) => wiedergabe_antwort($s, $t, $alt, $neu);
pruefe('Wiedergabe: gleiche Knöpfe gleiche Antwort; verschobene Knöpfe neue Nummern; eigener Text und „weiter“ bleiben auf denselben Knöpfen; Klasse bleibt',
    $wa('inhalte', '1 und 3', $k_w, $k_w) === ['text' => '1 und 3', 'art' => 'gleich']
    && $wa('inhalte', '1 und 3', $k_w, ['Quiz', 'Neu', 'folien mit stichpunkten.']) === ['text' => '3 und 1', 'art' => 'gleich']
    && $wa('form', '2, aber kürzer', $k_w, ['Nur Sprechtext', 'x', 'y']) === ['text' => '1, aber kürzer', 'art' => 'gleich']
    && $wa('wozu', 'für die schularbeit', $k_w, array_reverse($k_w)) === ['text' => 'für die schularbeit', 'art' => 'gleich']
    && $wa('vorwissen', 'weiter', $k_w, $k_w) === ['text' => 'weiter', 'art' => 'gleich']
    && $wa('aufgabe', '7', $k_w, $k_w) === ['text' => '7', 'art' => 'gleich'] // schon damals ungültig: dieselbe Nachfrage
    && $wa('klasse', 'AHS, 6.', [], []) === ['text' => 'AHS, 6.', 'art' => 'gleich']);
pruefe('Wiedergabe: geänderter Bildschirm wird frisch simuliert, nie als getippter Text: fehlender gewählter Knopf, eigener Text oder „weiter“ auf anderen Knöpfen',
    $wa('inhalte', '1 und 3', $k_w, ['Quiz', 'Anderes']) === null && $wa('form', '2, aber kürzer', $k_w, ['x']) === null
    && $wa('aufgabe', '1', ['x'], ['y']) === null && $wa('aufgabe', '1', ['Folien.'], ['Folien']) === ['text' => '1', 'art' => 'gleich']
    && $wa('wozu', 'für die schularbeit', $k_w, ['x']) === null && $wa('vorwissen', 'weiter', $k_w, []) === null && $wa('aufgabe', '7', $k_w, ['x']) === null);
pruefe('Wiedergabe Eckdaten: Buchstaben über „Frage: Knopf“, ältere Nummern auf Buchstaben; fehlender Knopf oder andere Zeile frisch simuliert; eigener Text nur auf denselben Knöpfen',
    $wa('eckdaten', 'B und C', $eck_k, $eck_k) === ['text' => 'B und C', 'art' => 'gleich']
    && $wa('eckdaten', '2 und 3', wiedergabe_knoepfe_aus_bild('eckdaten', $eck_alt_w), $eck_k) === ['text' => 'B und C', 'art' => 'gleich']
    && $wa('eckdaten', 'B, selbst: zu dritt', $eck_k, ['A' => 'REDEZEIT: 5–10 Minuten']) === ['text' => 'A, selbst: zu dritt', 'art' => 'gleich']
    && $wa('eckdaten', 'B und C', $eck_k, ['A' => 'REDEZEIT: 5–10 Minuten', 'B' => 'WER PRÄSENTIERT?: allein, mit Hilfe']) === null
    && $wa('eckdaten', 'B', $eck_k, ['A' => 'Wie lange sprichst du?: 5–10 Minuten']) === null // die Zeile ist jetzt die Frage: anderer Bildschirm
    && $wa('eckdaten', 'selbst: 7 min', $eck_k, $eck_k) === ['text' => 'selbst: 7 min', 'art' => 'gleich'] && $wa('eckdaten', 'selbst: 7 min', $eck_k, []) === null
    && $wa('eckdaten', '8 aufgaben', $eck_k, $eck_k) === ['text' => '8 aufgaben', 'art' => 'gleich']
    && $wa('eckdaten', 'weiter', $eck_k, $eck_k) === ['text' => 'weiter', 'art' => 'gleich'] && $wa('eckdaten', 'weiter', $eck_k, []) === null);

// Ganzer Messlauf im trockenen Lauf (Schein-KI, ohne Kosten): Wiedergabe eines Laufs liefert dieselben fertigen Prompts
$prompts_w = function (string $ordner): array {
    $p = [];
    foreach (glob("$ordner/fall-*.json") as $f) {
        $d = json_decode((string)file_get_contents($f), true);
        $p[$d['fall']] = array_values(array_filter(array_column($d['protokoll'], 'text'), fn($t) => is_string($t) && str_starts_with($t, 'FERTIGER PROMPT:')));
    }
    ksort($p);
    return $p;
};
$lauf_w = messlauf_trocken(...);
$tmp_w = messlauf_ordner();
$ord_a = messlauf_faelle_1_2();
[$aus_b, $ord_b] = $lauf_w("$tmp_w/b", $ord_a, '', '1-2');
$schritte_a = count(array_filter(array_merge(...array_map(fn($f) => json_decode((string)file_get_contents($f), true)['protokoll'], glob("$ord_a/fall-*.json"))),
    fn($e) => ($e['wer'] ?? '') === 'Jugendliche/r' && isset($e['herkunft']) && $e['herkunft'] !== 'fix'));
pruefe('Wiedergabe: trockener Lauf mit Wiedergabe eines trockenen Laufs liefert dieselben fertigen Prompts, alle Schritte gleich',
    $ord_a !== '' && $ord_b !== '' && $prompts_w($ord_a) !== [] && $prompts_w($ord_a) === $prompts_w($ord_b) && count($prompts_w($ord_a)[1]) === 1
    && str_contains($aus_b, "WIEDERGABE: $schritte_a Schritte gleich, 0 geändert und frisch simuliert, 0 neu simuliert") && $schritte_a > 0
    && str_ends_with($ord_b, '_wiedergabe') && json_decode((string)file_get_contents("$ord_b/fall-1.json"), true)['wiedergabe']['gleich'] > 0, $aus_b);
// Ältere Läufe ohne das Feld 'knoepfe' (Knöpfe aus dem Bildschirm), und ein veränderter alter Lauf: andere Wahl, fehlender Knopf, fehlender Schritt
@mkdir("$tmp_w/alt", 0777, true); @mkdir("$tmp_w/anders", 0777, true);
$d_w = json_decode((string)file_get_contents("$ord_a/fall-1.json"), true);
$ohne_k = $d_w; foreach ($ohne_k['protokoll'] as &$e_w) { unset($e_w['knoepfe'], $e_w['herkunft']); } unset($e_w);
file_put_contents("$tmp_w/alt/fall-1.json", json_encode($ohne_k, JSON_UNESCAPED_UNICODE));
[$aus_c, $ord_c] = $lauf_w("$tmp_w/c", "$tmp_w/alt");
$anders = $d_w; $vorher = null;
foreach ($anders['protokoll'] as $i_w => &$e_w) {
    if ($vorher === 'aufgabe' && ($e_w['wer'] ?? '') === 'Jugendliche/r') $e_w['text'] = '2';
    if (($e_w['schritt'] ?? '') === 'inhalte' && isset($e_w['knoepfe'])) $e_w['knoepfe'][0] = 'Ein Knopf, den es nicht mehr gibt';
    if (($e_w['schritt'] ?? '') === 'passt_wenn' || $vorher === 'passt_wenn') unset($anders['protokoll'][$i_w]);
    $vorher = ($e_w['wer'] ?? '') === 'Seite' ? ($e_w['schritt'] ?? null) : null;
} unset($e_w);
$anders['protokoll'] = array_values($anders['protokoll']);
file_put_contents("$tmp_w/anders/fall-1.json", json_encode($anders, JSON_UNESCAPED_UNICODE));
[$aus_d, $ord_d] = $lauf_w("$tmp_w/d", "$tmp_w/anders");
$prot_d = $ord_d !== '' ? json_decode((string)file_get_contents("$ord_d/fall-1.json"), true)['protokoll'] : [];
$antwort_d = function (string $schritt) use ($prot_d): ?array {
    foreach ($prot_d as $i => $e) { if (($e['schritt'] ?? '') === $schritt && isset($e['bildschirm'])) return $prot_d[$i + 1]; }
    return null;
};
pruefe('Wiedergabe: alter Lauf ohne gespeicherte Knöpfe gibt dieselben Prompts', $ord_c !== '' && $prompts_w($ord_c) === array_intersect_key($prompts_w($ord_a), [1 => 1]), $aus_c);
pruefe('Wiedergabe: andere alte Wahl wird übernommen (auch ohne Schlusspunkt im Satz: Eckdaten-Seite kommt), fehlender Knopf und die geänderte Eckdaten-Seite frisch simuliert, fehlender Schritt neu, alles gezählt',
    ($antwort_d('aufgabe')['text'] ?? '') === '2' && ($antwort_d('aufgabe')['herkunft'] ?? '') === 'wiedergabe: gleich'
    && ($antwort_d('inhalte')['text'] ?? '') === '1 und 3' && ($antwort_d('inhalte')['herkunft'] ?? '') === 'trocken'
    && ($antwort_d('eckdaten')['herkunft'] ?? '') === 'trocken'
    && ($antwort_d('passt_wenn')['herkunft'] ?? '') === 'trocken' && preg_match('/Wiedergabe: \d+ Schritte gleich, 2 geändert und frisch simuliert, 1 neu simuliert/u', $aus_d) === 1
    && $prompts_w($ord_d)[1] !== $prompts_w($ord_a)[1], $aus_d);
// Messlauf mit eigener AUFGABE (Entscheidung ablauf): Lücke und Eckdaten aus Anfrage 2, getippter Wert wird fester Satz wie ein Knopf
@mkdir("$tmp_w/eigen", 0777, true);
$eigen_w = $d_w; $vorher = null;
foreach ($eigen_w['protokoll'] as &$e_w) {
    if ($vorher === 'aufgabe' && ($e_w['wer'] ?? '') === 'Jugendliche/r') $e_w['text'] = 'referat über big ben';
    if ($vorher === 'eckdaten' && ($e_w['wer'] ?? '') === 'Jugendliche/r') $e_w['text'] = 'selbst: 7 Minuten';
    $vorher = ($e_w['wer'] ?? '') === 'Seite' ? ($e_w['schritt'] ?? null) : null;
} unset($e_w);
file_put_contents("$tmp_w/eigen/fall-1.json", json_encode($eigen_w, JSON_UNESCAPED_UNICODE));
[$aus_g, $ord_g] = $lauf_w("$tmp_w/g", "$tmp_w/eigen");
$erg_g = $ord_g !== '' ? json_decode((string)file_get_contents("$ord_g/fall-1.json"), true) : [];
pruefe('Messlauf: eigene AUFGABE bekommt die Eckdaten-Seite aus Anfrage 2 (Teil „inhalte“ mit Fakten), der getippte Wert wird ein Wert wie ein Knopf (Satz in FORM)',
    str_contains($aus_g, 'Teil inhalte (im Hintergrund, mit Fakten zur eigenen AUFGABE)') && str_contains($aus_g, 'Teil lage (im Hintergrund, mit den Eckdaten)') && str_contains($aus_g, '[eckdaten] Noch zwei kurze Fragen')
    && ($erg_g['bau']['aufgabe'] ?? '') === 'referat über big ben' && array_column($erg_g['bau']['eckdaten_fragen'] ?? [], 'art') === ['redezeit', 'wer_praesentiert']
    && str_contains((string)($prompts_w($ord_g)[1][0] ?? ''), "\n\nFORM: Die Präsentation dauert 7 Minuten."), $aus_g);
[$aus_e, , $code_e] = $lauf_w("$tmp_w/e", $ord_a, '2'); // ein anderer öffentlicher Satz (Fall 1 heißt dort anders)
pruefe('Wiedergabe: Ordner eines anderen Satzes bricht vor dem ersten Bildschirm ab', $code_e === 1 && str_contains($aus_e, 'PB_WIEDERGABE: Fall 1 heißt') && !str_contains($aus_e, '=== Fall'), $aus_e);
[$aus_f, , $code_f] = $lauf_w("$tmp_w/f", '', '99');
pruefe('Messlauf: unbekannter Satz (PB_FAELLE=99) bricht ab, statt still Satz 1 zu messen', $code_f === 1 && str_contains($aus_f, 'PB_FAELLE=99 gibt es nicht') && !str_contains($aus_f, '=== Fall'), $aus_f);
