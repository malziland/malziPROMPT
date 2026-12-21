<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 45

declare(strict_types=1);

// ---------- Keine Frage, deren Antwort schon feststeht (Entscheidung fragen) ----------
echo "Entscheidung fragen: eindeutige Idee, AUFGABE ohne Wahl\n";
$e43_v = fn(string $k) => ['knopf' => $k, 'satz' => "Erstell mir $k.", 'luecke' => ['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => []], 'eckdaten' => ['warum' => '', 'fragen' => []]];
$e43_basis = json_decode((string)schein_anfrage([['role' => 'user', 'content' => 'referat london']], start_schema())['antwort']['content'][0]['text'], true);
$e43 = fn(string $frage, array $v) => ['aufgabe' => ['frage' => $frage, 'betont' => '', 'warum' => '', 'vorschlaege' => $v, 'empfohlen' => true]] + $e43_basis;
$e43_eins = $e43('', [$e43_v('Karteikarten aus meiner Mitschrift')]);
pruefe('Leere AUFGABE-Frage mit genau einem Vorschlag wird angenommen; mit zwei, drei oder keinem abgelehnt; eine gestellte Frage braucht weiter drei',
    antwort_pruefen($e43_eins, start_schema()) === null
    && antwort_pruefen($e43('', [$e43_v('A'), $e43_v('B')]), start_schema()) === 'Vorschläge aufgabe'
    && antwort_pruefen($e43('', [$e43_v('A'), $e43_v('B'), $e43_v('C')]), start_schema()) === 'Vorschläge aufgabe'
    && antwort_pruefen($e43('', []), start_schema()) === 'Vorschläge aufgabe'
    && antwort_pruefen($e43('Was soll die KI machen?', [$e43_v('A')]), start_schema()) === 'Vorschläge aufgabe'
    && antwort_pruefen($e43('Was soll die KI machen?', [$e43_v('A'), $e43_v('B'), $e43_v('C')]), start_schema()) === null);
$e43_ab = antwort_waehlen(antwort_glaetten($e43_eins), null, start_schema(), 'mach mir karteikarten aus meiner mitschrift', 'mach mir karteikarten aus meiner mitschrift');
pruefe('Übernommene AUFGABE: Glätten, Absichern und Auffüllen lassen genau den einen Vorschlag stehen, kein Pflichtfeld fehlt, aufgabe_fest() nennt ihn',
    count($e43_ab['aufgabe']['vorschlaege']) === 1 && vorschlaege_fehlen($e43_ab, start_schema()) === []
    && (aufgabe_fest($e43_ab['aufgabe'])['knopf'] ?? '') === 'Karteikarten aus meiner Mitschrift'
    && aufgabe_fest($e43('Was soll die KI machen?', [$e43_v('A')])['aufgabe']) === null && aufgabe_fest($e43('', [$e43_v('A'), $e43_v('B')])['aufgabe']) === null
    && in_array('aufgabe', FRAGE_LEER_EIN_VORSCHLAG, true) && !in_array('aufgabe', FRAGE_DARF_LEER, true));
$e43_frage = antwort_ergaenzen($e43('Was soll die KI für dich machen?', [$e43_v('Rückmeldung zu meinem Brief')]), start_schema());
pruefe('Ein einziger Vorschlag ist keine Wahl: Trotz gestellter Frage gilt er wie bei leerer Frage; bei zwei bleibt die Frage stehen',
    $e43_frage['aufgabe']['frage'] === '' && antwort_pruefen($e43_frage, start_schema()) === null && (aufgabe_fest(antwort_glaetten($e43_frage)['aufgabe'])['knopf'] ?? '') === 'Rückmeldung zu meinem Brief'
    && antwort_ergaenzen($e43('Was?', [$e43_v('A'), $e43_v('B')]), start_schema())['aufgabe']['frage'] === 'Was?');
pruefe('Lernen mit übernommener AUFGABE: keine Pflicht zur Übungsform, die gilt nur bei drei Vorschlägen',
    !in_array('aufgabe: kein Vorschlag ist eine Übungsform', antwort_maengel($e43('', [$e43_v('Lernplan für Bio')]), start_schema(), 'mach mir einen lernplan für bio'), true)
    && in_array('aufgabe: kein Vorschlag ist eine Übungsform', antwort_maengel($e43('Was?', [$e43_v('Lernplan für Bio'), $e43_v('Zeitplan für Bio'), $e43_v('Zusammenfassung zu Bio')]), start_schema(), 'ich muss für bio lernen'), true));
// über den Server: die Schein-KI liefert bei „vokabelkarten“ die leere Frage mit einem Vorschlag
$o = kopie_mit([]); [$p, $url] = server($o);
[$s43, $d43] = anfrage($url, $start('mach mir vokabelkarten zu englisch'));
pruefe('Server: eindeutige Idee kommt mit leerer AUFGABE-Frage und genau einem Vorschlag an, mit Lücke und Eckdaten-Seite',
    $s43 === 200 && ($d43['ok'] ?? false) && ($d43['antwort']['aufgabe']['frage'] ?? 'x') === '' && count($d43['antwort']['aufgabe']['vorschlaege'] ?? []) === 1
    && is_array($d43['antwort']['aufgabe']['vorschlaege'][0]['eckdaten'] ?? null) && aufgabe_fest($d43['antwort']['aufgabe']) !== null, "Status $s43");
proc_terminate($p);
// Seite und tests/lauf.php: derselbe Weg (aufgabeFest() / aufgabe_fest()); der nächste Schritt behält das freie Feld (Browser-Rauchtest)
$e43_seite = (string)file_get_contents("$paket/index.html");
pruefe('Seite: entfaellt() kennt die übernommene AUFGABE, nimmt den einen Vorschlag mit Kennung 0, „zurück“ und Rücknahme führen zur Idee',
    str_contains($e43_seite, "function entfaellt(sch){if(sch.id==='aufgabe')return aufgabeFest();")
    && str_contains($e43_seite, "if(x.id==='aufgabe'){const v=s.k1.aufgabe.vorschlaege[0];s.wahl.aufgabe=v.satz;s.zeig.aufgabe=v.knopf;s.aufgabeNr=0}")
    && str_contains($e43_seite, "merken();if(aufgabeFest())return naechster();zeigeSchritt();")
    && str_contains($e43_seite, "if(s.schritt===0&&aufgabeFest()){nochmalLos=null;return zurIdee(")
    && str_contains($e43_seite, "if(zu===0&&aufgabeFest()){zurIdee(")
    && str_contains($e43_seite, "a.vorschlaege.length===1"));
$e43_ord = sys_get_temp_dir() . '/pb-e43-' . bin2hex(random_bytes(4)); $lauf_ordner[] = $e43_ord;
exec('cd ' . escapeshellarg($wurzel) . ' && env PB_TROCKEN=1 PB_SCHEIN_EINDEUTIG=1 PB_ANBIETER= PB_AGENT= PB_FAELLE=40 PB_ERGEBNISSE=' . escapeshellarg($e43_ord) . ' php tests/lauf.php 3 2>&1', $e43_aus, $e43_rc);
$e43_txt = implode("\n", $e43_aus);
pruefe('tests/lauf.php (trocken): AUFGABE entfällt wie auf der Seite, der eine Vorschlag steht im fertigen Prompt, die Eckdaten-Seite kommt danach',
    $e43_rc === 0 && str_contains($e43_txt, '[aufgabe] entfällt, übernommen: Vokabelkarten zum Stoff') && !preg_match('/^\[aufgabe\] (?!entfällt)/mu', $e43_txt)
    && str_contains($e43_txt, '[eckdaten] Wie viele Vokabelkarten brauchst du?') && preg_match('/^AUFGABE: Erstell mir Vokabelkarten zum Stoff\./mu', $e43_txt) === 1,
    "rc $e43_rc");
$e43_sp = (string)file_get_contents($wurzel . '/prompts/system-prompt.txt');
pruefe('System-Prompt: der Grundsatz gilt für jeden Schritt, Fragen nur nach dem, was die Person beantworten kann, kein Name eines Menschen; Beispiel mit leerer AUFGABE-Frage',
    str_contains($e43_sp, 'Grundsatz für jeden Schritt (aufgabe, Lücke, Eckdaten, inhalte, haengt, wozu, umfang, form, passt_wenn)')
    && str_contains($e43_sp, '# WAS DIE PERSON BEANTWORTEN KANN') && str_contains($e43_sp, 'Keine Frage nach dem Namen eines anderen Menschen')
    && str_contains($e43_sp, '{"hinweis":"","aufgabe":{"frage":"","betont":"","warum":"","vorschlaege":[{"knopf":"Folien für dein Referat über die Donau"')
    && !str_contains($e43_sp, 'Der erste Vorschlag gibt die Idee mit ihren eigenen Worten als vollständigen Auftrag wieder'));

// ---------- PASST WENN, WOZU und Inhalte ohne Wiederholung (Entscheidung fragen) ----------
echo "Entscheidung fragen: PASST WENN entfällt ohne drei neue Prüfpunkte\n";
$n1_leer = ['passt_wenn' => ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [['knopf' => 'Rest', 'satz' => 'Rest.']], 'empfohlen' => false]];
$n1_kontext = "Gewählt:\nINHALTE: Verdunstung, Kondensation\n" . ANFRAGE3_HILFE . " Ich verwechsle Verdunstung und Kondensation\nFORM: Die Lösungen stehen getrennt am Ende.";
$n1_gl = antwort_glaetten($n1_leer);
pruefe('Leere PASST-WENN-Frage wird angenommen, Vorschläge daneben fallen weg, nichts fehlt, keine Mängel zu Inhalt, Hilfe oder FORM',
    in_array('passt_wenn', FRAGE_DARF_LEER, true) && !in_array('passt_wenn', VORSCHLAG_PFLICHT, true)
    && antwort_pruefen($n1_leer, passt_schema()) === null && $n1_gl['passt_wenn']['vorschlaege'] === [] && $n1_gl['passt_wenn']['frage'] === ''
    && vorschlaege_fehlen($n1_gl, passt_schema()) === []
    && array_filter(antwort_maengel($n1_gl, passt_schema(), $n1_kontext), fn($m) => str_starts_with($m, 'passt_wenn')) === []
    && antwort_pruefen(['passt_wenn' => ['frage' => 'Woran merkst du es?', 'betont' => '', 'warum' => 'x', 'vorschlaege' => [], 'empfohlen' => false]], passt_schema()) === 'Vorschläge passt_wenn'
    && str_contains(passt_schema()['properties']['passt_wenn']['properties']['vorschlaege']['description'], 'gibt es keine drei, frage leer'));
$n1_sk = schein_anfrage([['role' => 'user', 'content' => "KLASSE: x\nIDEE: lernkarten für den test"], ['role' => 'assistant', 'content' => '{}'], ['role' => 'user', 'content' => 'Gewählt:'],
    ['role' => 'assistant', 'content' => '{}'], ['role' => 'user', 'content' => 'Gewählt:'], ['role' => 'assistant', 'content' => '{}'], ['role' => 'user', 'content' => "Gewählt:\nFORM: x"]], passt_schema());
pruefe('Schein-KI: bei „lernkarten“ liefert Anfrage 4 die PASST-WENN-Frage leer',
    (json_decode((string)$n1_sk['antwort']['content'][0]['text'], true)['passt_wenn']['frage'] ?? 'x') === '');
$n1_seite = (string)file_get_contents("$paket/index.html");
pruefe('Seite: entfaellt() kennt die leere PASST-WENN-Frage, naechster() prüft nach Anfrage 4 noch einmal, der Wert ist dann leer (nichts gewählt)',
    str_contains($n1_seite, "if(sch.id==='passt_wenn')return !!(s.k4&&s.k4.passt_wenn)&&!String(s.k4.passt_wenn.frage||'').trim();")
    && str_contains($n1_seite, "if(s.schritt===IDX.passt_wenn&&entfaellt(SCHRITTE[s.schritt])) continue;")
    && str_contains($n1_seite, "id==='wozu'?String((s.k2&&s.k2.wozu&&s.k2.wozu.schon)||''):[]}"));
$n1_ord = sys_get_temp_dir() . '/pb-n1-' . bin2hex(random_bytes(4)); $lauf_ordner[] = $n1_ord;
exec('cd ' . escapeshellarg($wurzel) . ' && env PB_TROCKEN=1 PB_SCHEIN_PASST_LEER=1 PB_ANBIETER= PB_AGENT= PB_FAELLE=40 PB_ERGEBNISSE=' . escapeshellarg($n1_ord) . ' php tests/lauf.php 3 2>&1', $n1_aus, $n1_rc);
$n1_txt = implode("\n", $n1_aus);
pruefe('tests/lauf.php (trocken): PASST WENN entfällt wie auf der Seite, der Baustein steht trotzdem mit Prüfpunkten der Zuordnung vor dem festen Prüfsatz im Prompt',
    $n1_rc === 0 && str_contains($n1_txt, '[passt_wenn] entfällt') && !preg_match('/^\[passt_wenn\] (?!entfällt)/mu', $n1_txt)
    && preg_match('/^PASST WENN: (?!' . preg_quote(mb_substr(FIXSATZ_PRUEFEN, 0, 20), '/') . ')\S.*' . preg_quote(mb_substr(FIXSATZ_PRUEFEN, 0, 20), '/') . '/mu', $n1_txt) === 1,
    "rc $n1_rc");
$n1_sp = (string)file_get_contents($wurzel . '/prompts/system-prompt.txt');
$n1_zu = (string)file_get_contents($wurzel . '/prompts/zuordnen.txt');
pruefe('Anleitung: PASST WENN nur mit drei neuen Punkten, WOZU entfällt ohne Wirkung des Anlasses, Inhalte bei eigenem Material nur „worauf achten“, Anlass macht keine Idee offen; Zuordnung lässt PASST WENN nie ohne Punkt',
    str_contains($n1_sp, 'Entscheide zuerst, ob es drei Prüfpunkte gibt, die etwas Neues festlegen.')
    && str_contains($n1_sp, 'Wenn es keine drei neuen Punkte gibt: frage, betont und warum bleiben leer')
    && !str_contains($n1_sp, 'form und passt_wenn kommen immer')
    && str_contains($n1_sp, 'Sonst, wenn der Anlass offen ist, das Ergebnis aber für jeden typischen Anlass dasselbe wäre')
    && str_contains($n1_sp, 'die Frage fragt nie, was darin steht. Sie fragt sinngemäß „Worauf soll die KI beim Prüfen achten?“')
    && str_contains($n1_sp, 'Ein Anlass ist kein zweites Ergebnis')
    && str_contains($n1_zu, 'PASST WENN bleibt nie ohne Prüfpunkt der KI.'));
