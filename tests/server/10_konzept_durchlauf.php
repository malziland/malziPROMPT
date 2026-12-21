<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 10

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/konzept.php';

// ---------- Baustein-Konzept bleibt auf dem Weg über die Deutung ganz (Entscheidung ablauf) ----------
// Ganze Durchläufe wie auf der Seite: lokale Muster, Deutung über den Server (Schein-KI), deutung_anwenden(), Rückfall
// eingabe_muster(), dann „bauen“. Geprüft wird nur der fertige Prompt aus prompt_bauen(): sieben Bausteine in fester
// Reihenfolge (BEISPIEL nur als achter am Ende), keine Lücke, feste Sätze wortgleich, ein Zusatz nur in seinem Baustein.
echo "Baustein-Konzept auf dem Weg über die Deutung\n";
$o = kopie_mit([]); [$p11, $url] = server($o);
[$s, $d1] = anfrage($url, $start('präsentation englisch'));
$v11 = [['role' => 'user', 'content' => 'präsentation englisch'], ['role' => 'assistant', 'content' => $d1['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
[$s, $d2] = anfrage($url, ['nachrichten' => $v11, 'siegel' => [$d1['siegel']]]);
$v11b = [...$v11, ['role' => 'assistant', 'content' => $d2['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nINHALTE: Big Ben"]];
[$s, $d3] = anfrage($url, ['nachrichten' => $v11b, 'siegel' => [$d1['siegel'], $d2['siegel']]]);
[$s, $d4] = anfrage($url, ['nachrichten' => [...$v11b, ['role' => 'assistant', 'content' => $d3['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nFORM: Folien"]], 'siegel' => [$d1['siegel'], $d2['siegel'], $d3['siegel']]]);
$k1 = $d1['antwort']; $k2 = $d2['antwort'] + $d3['antwort'] + $d4['antwort']; // Anfragen 2 bis 4 (Entscheidungen ablauf, fragen)
$ring = ['aufgabe' => 'AUFGABE', 'inhalte' => 'HINTERGRUND', 'haengt' => 'HINTERGRUND', 'wozu' => 'WOZU', 'form' => 'FORM', 'passt_wenn' => 'PASST WENN'];
/** Spielt Eingaben Schritt für Schritt wie die Seite durch (die Klasse ist vorher angetippt: TEST_KLASSE). Gibt [Prompt, Wahl, Hinweise, Zahl angewandter Deutungen, Status bauen]. */
$durchlauf = function (array $eingaben) use (&$url, $k1, $k2, $ring): array {
    $schritte = ['aufgabe' => false, 'inhalte' => true, 'haengt' => true, 'wozu' => false, 'form' => true, 'passt_wenn' => true]; // wie SCHRITTE der Seite (Entscheidung fragen)
    $ids = array_keys($schritte); $i = 0; $rueck = 0; $wahl = []; $zeig = []; $hinweise = []; $gedeutet = 0;
    while ($i < count($ids) && $eingaben !== []) {
        $id = $ids[$i]; $mehr = $schritte[$id]; $t = array_shift($eingaben);
        $f = $id === 'aufgabe' ? $k1[$id] : $k2[$id];
        $e = eingabe_lokal($id, $f, $t, $mehr);
        if (isset($e['deuten'])) {
            $gew = [];
            foreach (array_slice($ids, 0, $i) as $x) { if (array_key_exists($x, $wahl)) $gew[$x] = mb_substr((string)($zeig[$x] ?? ''), 0, 200); }
            [$st, $dd] = anfrage($url, ['deuten' => ['schritt' => $id, 'frage' => $f['frage'], 'vorschlaege' => array_map(fn($x) => ['knopf' => $x['knopf'], 'satz' => $x['satz']], $f['vorschlaege']), 'gewaehlt' => $gew, 'eingabe' => $e['deuten']]]); // wie die Seite: nur Knopf und Satz
            $an = $st === 200 && is_array($dd['deutung'] ?? null) ? deutung_anwenden($id, $f, $dd['deutung'], $mehr, $zeig, $ring[$id]) : null;
            if ($an !== null) $gedeutet++;
            $e = $an ?? eingabe_muster($f, $e['deuten'], $mehr, $e['nn']);
        }
        $e += ['raus' => [], 'neu_waehlen' => []];
        foreach ($e['raus'] as $r) { $wahl[$r] = $schritte[$r] ? [] : ''; $zeig[$r] = ''; }
        $sprung = null;
        foreach ($e['neu_waehlen'] as $r) { unset($wahl[$r], $zeig[$r]); $sprung = min($sprung ?? PHP_INT_MAX, (int)array_search($r, $ids, true)); }
        if (isset($e['bleib'])) {
            $hinweise[] = $e['bleib'];
            if ($sprung !== null) { $rueck = max($rueck, $i); $i = $sprung; }
            continue;
        }
        $wahl[$id] = $e['wert']; $zeig[$id] = $e['zeig'];
        if ($e['hinweis'] !== '') $hinweise[] = $e['hinweis'];
        if ($sprung !== null) { $rueck = max($rueck, $i + 1); $i = $sprung; } else { $i = max($i + 1, $rueck); $rueck = 0; }
    }
    $bau = ['aufgabe' => $wahl['aufgabe'] ?? '', 'wozu' => $wahl['wozu'] ?? '', 'klasse' => TEST_KLASSE,
        'form' => implode(' ', array_map('satz_punkt', array_filter((array)($wahl['form'] ?? []), 'strlen'))), // wie bauen() der Seite: gewählte FORM-Sätze nacheinander
        'hintergrund_satz' => $k1['hintergrund_satz'], 'inhalte' => $wahl['inhalte'] ?? [], 'haengt' => $wahl['haengt'] ?? [],
        'eigener_text' => $k1['eigener_text'], 'passt_wenn' => $wahl['passt_wenn'] ?? [], 'beispiel' => '',
        'offen' => ($wahl['inhalte'] ?? []) === [] ? ['inhalte'] : []]; // wie bauen() der Seite: der Inhalte-Schritt kam und blieb leer (G1)
    [$st, $d] = anfrage($url, ['bauen' => $bau]);
    return [(string)($d['prompt'] ?? ''), $wahl, $hinweise, $gedeutet, $st];
};
$gut = prompt_bauen(['aufgabe' => 'Mach Folien zauberx.', 'wozu' => 'Referat.', 'form' => 'Kurz.', 'klasse' => TEST_KLASSE, 'inhalte' => ['London'], 'passt_wenn' => ['5 Folien'], 'beispiel' => 'Mein Plakat']);
$vertauscht = preg_replace('/^(WOZU: .*)\n\n(HINTERGRUND: .*)$/mu', "$2\n\n$1", $gut);
pruefe('Gegenprobe Baustein-Prüfung: richtiger Prompt (mit BEISPIEL) passt, vertauschte Reihenfolge, geänderter fester Satz und Zusatz im falschen Baustein fallen auf',
    $konzept($gut, ['zauberx' => 'AUFGABE']) === [] && $vertauscht !== $gut && $konzept($vertauscht) !== []
    && $konzept(str_replace(FIXSATZ_EHRLICHKEIT, 'Sei ehrlich.', $gut)) !== [] && $konzept($gut, ['zauberx' => 'FORM']) !== []);
// Jeder Schritt mit Nummer und eigenem Zusatz: alles über die Deutung
$alle7 = ['1 aber zauberaufgabe', '1 und zauberinhalte', '1 und zauberhaenger', '1 aber zauberwozu', '1 und 2 aber zauberform', '1 und zauberpasst'];
$marken7 = ['zauberaufgabe' => 'AUFGABE', 'zauberinhalte' => 'HINTERGRUND', 'zauberhaenger' => 'HINTERGRUND', 'zauberwozu' => 'WOZU', 'zauberform' => 'FORM', 'zauberpasst' => 'PASST WENN'];
[$pa, $wa11, , $ga, $sa] = $durchlauf($alle7);
pruefe('Deutungsweg: alle sechs Schritte mit Vorschlägen gedeutet (Entscheidung fragen: Hilfe-Frage statt Vorwissen und Hänger), FORM mit zwei Teilen, Server baut (200)', $ga === 6 && $sa === 200 && count($wa11['form'] ?? []) === 3, "gedeutet $ga, Status $sa " . json_encode($wa11['form'] ?? null, JSON_UNESCAPED_UNICODE));
$ma = $konzept($pa, $marken7);
pruefe('Deutungsweg: sieben Bausteine in Reihenfolge, keine Lücke, feste Sätze wortgleich, jeder Zusatz nur in seinem Baustein', $ma === [], implode('; ', $ma) . "\n$pa");
pruefe('Deutungsweg: die angetippte Klasse steht als fester Satz am Anfang des HINTERGRUNDS', str_contains($pa, 'HINTERGRUND: Ich gehe in Österreich in die 9. Schulstufe (5. Klasse AHS).'), $pa);
// Rücknahmen: Inhalte (freiwillig, werden leer) und AUFGABE (Pflicht, neu gewählt, dann weiter, wo man war)
[$pb, $wb, $hb, $gb, $sb] = $durchlauf(['1', '1', '1', 'die inhalte brauch ich doch nicht', 'die aufgabe brauch ich doch nicht', '2', '1 aber zauberwozu', '1', '1']);
$mb = $konzept($pb, ['zauberwozu' => 'WOZU']);
pruefe('Rücknahme: Prompt nach Rücknahme von Inhalten und AUFGABE hält das Baustein-Konzept', $sb === 200 && $mb === [], implode('; ', $mb) . "\n$pb");
pruefe('Rücknahme: AUFGABE neu gewählt, Inhalte leer, ERST FRAGEN bleibt der fixe Satz (Entscheidung sieben-bausteine), Hinweis „Rausgenommen“ zweimal',
    $wb['aufgabe'] === $k1['aufgabe']['vorschlaege'][1]['satz'] && ($wb['inhalte'] ?? null) === [] && !str_contains($pb, FRAGE_INHALTE_OFFEN) && erst_fragen_ok($pb)
    && count(preg_grep('/^Rausgenommen: /u', $hb)) === 2, json_encode([$wb, $hb], JSON_UNESCAPED_UNICODE));
// Gegenfrage bei jedem Schritt: die Seite bleibt stehen, danach geht es normal weiter
[$pc, $wc, $hc, , $sc] = $durchlauf(['was soll das?', '1', 'was heißt das?', '1', 'und das?', '1', 'wieso das?', '1', 'hä was?', '1', 'wie meinst du?', '1']);
$mc = $konzept($pc);
pruefe('Gegenfrage: sechs Erklärungen (je Schritt eine), Wahl unverändert, Prompt hält das Baustein-Konzept', $sc === 200 && $mc === [] && count(preg_grep('/^Hier geht es um /u', $hc)) === 6
    && $wc['aufgabe'] === $k1['aufgabe']['vorschlaege'][0]['satz'], implode('; ', $mc) . ' ' . json_encode($hc, JSON_UNESCAPED_UNICODE));
// Rückfall ohne Deutung (Schalter aus): dieselben Eingaben, Musterlogik, gleiches Baustein-Konzept
proc_terminate($p11);
$o = kopie_mit(['deuten' => false]); [$p11, $url] = server($o);
[$pd, , , $gd, $sd] = $durchlauf($alle7);
$md = $konzept($pd, $marken7);
pruefe('Rückfall ohne Deutung: keine Deutung angewandt, Prompt hält das Baustein-Konzept, Zusatz nur in seinem Baustein', $gd === 0 && $sd === 200 && $md === [], implode('; ', $md) . "\n$pd");
proc_terminate($p11);
