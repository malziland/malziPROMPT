<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 46

declare(strict_types=1);

// Fehler auf der Live-Seite: Entfiel PASST WENN, schickte die Seite im Schluss passt_wenn [] (leerWert()); bau_pruefen() meldete
// „Lücken“, der Schluss bekam 400 „Ungültige Anfrage: Bau“, der Ersatzweg „bauen“ 400 „Ungültige Anfrage.“. Die Seite darf nie eine
// Anfrage schicken, die der Server ablehnt: Schluss und Ersatzweg mit dem Bau, den die Seite dann schickt, über den Server.
$n1_o = kopie_mit([]); [$n1_p, $n1_url] = server($n1_o);
$n1_g = vier_anfragen($n1_url, 'lernkarten zum thema ki halluziniert', TEST_KLASSE, "Gewählt:\nAUFGABE: Erstell mir Lernkarten zum Thema KI halluziniert.",
    "Gewählt:\nINHALTE: Beispiele", "Gewählt:\nFORM: 10 Karten.");
$n1_bau = ['aufgabe' => 'Erstell mir Lernkarten zum Thema KI halluziniert.', 'wozu' => '', 'form' => '10 Karten.', 'klasse' => TEST_KLASSE, 'hintergrund_satz' => '',
    'inhalte' => ['Beispiele'], 'haengt' => [], 'eigener_text' => '', 'angabe' => '', 'kind' => '', 'passt_wenn' => [], 'beispiel' => '',
    'ergaenzung' => 'Mit ein paar Beispielen wie halluziniert wird', 'ausgabe' => '', 'stichwort_frage' => '', 'stichwort' => '', 'eckdaten' => [],
    'eckdaten_eigen' => '', 'eckdaten_fragen' => [], 'offen' => [], 'inhalte_frage' => ''];
[$n1_s1, $n1_d1, $n1_r1] = anfrage($n1_url, ['nachrichten' => [...$n1_g['verlauf'], ['role' => 'user', 'content' => json_encode($n1_bau, JSON_UNESCAPED_UNICODE)]],
    'siegel' => $n1_g['siegel'], 'klasse' => TEST_KLASSE]);
[$n1_s2, $n1_d2, $n1_r2] = anfrage($n1_url, ['bauen' => $n1_bau]);
$n1_pw = fn(array $d, string $feld) => prompt_zerlegen((string)($feld === 'antwort' ? ($d['antwort']['prompt'] ?? '') : ($d['prompt'] ?? '')))['PASST WENN'] ?? '';
pruefe('Schluss bei entfallenem PASST WENN (nichts gewählt): Schluss mit Zuordnung 200 und Prüfpunkte vor dem Prüfsatz, Ersatzweg „bauen“ 200 mit festem Prüfsatz; ein gewählter leerer Prüfpunkt bleibt eine Lücke',
    ($n1_g['d4']['antwort']['passt_wenn']['frage'] ?? 'x') === '' && bau_pruefen($n1_bau) === null
    && $n1_s1 === 200 && preg_match('/^(?!' . preg_quote(mb_substr(FIXSATZ_PRUEFEN, 0, 20), '/') . ')\S.*' . preg_quote(FIXSATZ_PRUEFEN, '/') . '$/u', $n1_pw($n1_d1, 'antwort')) === 1
    && $n1_s2 === 200 && str_contains($n1_pw($n1_d2, 'prompt'), FIXSATZ_PRUEFEN)
    && bau_pruefen(['aufgabe' => ''] + $n1_bau) === 'Lücken',
    "Schluss $n1_s1 $n1_r1 | bauen $n1_s2 $n1_r2");
proc_terminate($n1_p);

// ---------- Zähler fertiger Prompts für das Kästchen der Startseite ----------
echo "Zähler fertiger Prompts\n";
$zl_z = json_decode((string)file_get_contents("$n1_o/intern/daten/zaehler.json"), true);
pruefe('Zähler: Schein-KI zählt keinen fertigen Prompt (Schluss mit 200 oben)', $n1_s1 === 200 && !array_key_exists('prompts_fertig', $zl_z) && !isset($zl_z['tag']['fertig']), json_encode($zl_z));
$zl_frag = function (?array $zaehler, array $einst = []): array {
    $o = kopie_mit($einst, $zaehler);
    [$p, $url] = server($o);
    $vorher = @file_get_contents("$o/intern/daten/zaehler.json");
    [$s, $d, $roh] = anfrage($url, ['zaehler' => true]);
    [$s2, , $roh2] = anfrage($url, ['zaehler' => true], 'POST', ['Content-Type: application/json', 'Origin: https://fremd.example']);
    [$s3] = anfrage($url, ['zaehler' => true, 'mehr' => 1]);
    $nachher = @file_get_contents("$o/intern/daten/zaehler.json");
    proc_terminate($p);
    return [$s, $d, $roh, $vorher === $nachher, $s2, $s3, is_dir("$o/intern/daten")];
};
$zl_schwelle = (require "$paket/intern/einstellungen.vorlage.php")['zaehler_schwelle'];
[$s, $d, $roh, $gleich, $s2, $s3, $ordner] = $zl_frag(null);
pruefe('Zähler-Abfrage ohne Zählerdatei: „nicht anzeigen“, legt nichts an, fremder Origin 403, Zusatzfelder 400',
    $s === 200 && $roh === '{"ok":true,"anzeigen":false}' && $gleich && !$ordner && $s2 === 403 && $s3 === 400, "$s $roh $s2 $s3");
[$s, $d, $roh, $gleich] = $zl_frag(['prompts_fertig' => $zl_schwelle - 1, 'tag' => ['datum' => '2000-01-01', 'antworten' => 7, 'eur' => 0.1]]);
pruefe('Zähler-Abfrage knapp unter der Schwelle: nur „nicht anzeigen“, die Zahl steht nicht in der Antwort; die Abfrage zählt nichts',
    $s === 200 && $roh === '{"ok":true,"anzeigen":false}' && !str_contains($roh, (string)($zl_schwelle - 1)) && $gleich, "$s $roh");
[$s, $d, $roh, $gleich] = $zl_frag(['prompts_fertig' => $zl_schwelle]);
pruefe('Zähler-Abfrage genau an der Schwelle: die Zahl wird gezeigt (Schwelle eingeschlossen)', $s === 200 && $d === ['ok' => true, 'anzeigen' => true, 'zahl' => $zl_schwelle] && $gleich, "$s $roh");
[$s, $d, $roh] = $zl_frag(['prompts_fertig' => 1248], ['code_pflicht' => true]);
pruefe('Zähler-Abfrage über der Schwelle: die echte Zahl, auch ohne Workshop-Code', $s === 200 && $d === ['ok' => true, 'anzeigen' => true, 'zahl' => 1248], "$s $roh");
[$s, $d, $roh] = $zl_frag(['prompts_fertig' => 1248], ['zaehler_schwelle' => 2000]);
pruefe('Zähler-Abfrage: die Schwelle aus einstellungen.php gilt', $s === 200 && $roh === '{"ok":true,"anzeigen":false}', "$s $roh");
pruefe('Zähler-Abfrage: unlesbare Zählerdatei heißt „nicht anzeigen“', (function () {
    $o = kopie_mit(['zaehler_schwelle' => 0], []); file_put_contents("$o/intern/daten/zaehler.json", '{kaputt');
    [$p, $url] = server($o); [$s, , $roh] = anfrage($url, ['zaehler' => true]); proc_terminate($p);
    return $s === 200 && $roh === '{"ok":true,"anzeigen":false}';
})());
$zl_seite = (string)file_get_contents("$paket/index.html");
pruefe('Seite: Kästchen vor den Kacheln, feste Sätze aus lib/regeln/, Abfrage „zaehler“',
    str_contains($zl_seite, '<footer class="fuss"><p class="zahl-bau" id="zahl-bau" hidden></p><nav class="kacheln"')
    && str_contains($zl_seite, 'fest:' . json_encode(ZAEHLER_SATZ_FEST) . ',zahl:' . json_encode(ZAEHLER_SATZ_ZAHL))
    && str_contains($zl_seite, 'api({zaehler:true}') && preg_match('/\d/', ZAEHLER_SATZ_FEST) === 1 && str_contains(ZAEHLER_SATZ_ZAHL, '{zahl}'));
