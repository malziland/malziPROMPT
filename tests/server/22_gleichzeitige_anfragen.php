<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 22

declare(strict_types=1);

// ---------- Wartezeit: Anfrage 2 in zwei gleichzeitigen Teilen, Vorschläge ohne doppelten Satz (Entscheidung ablauf) ----------
echo "\nWartezeit: Anfrage 2 in Teilen\n";
$v13 = [['role' => 'user', 'content' => 'x'], ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => '{}']]], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
pruefe('Anfrage 2: die Teile „inhalte“ und „lage“ ergeben zusammen genau die ganze Anfrage 2, ohne Überschneidung',
    rest_schema('inhalte')['required'] === ['inhalte'] && rest_schema('lage')['required'] === ['hinweis', 'haengt', 'wozu']
    && [...rest_schema('inhalte')['required'], ...rest_schema('lage')['required']] === rest_schema()['required']
    && rest_schema('lage')['properties']['wozu'] === rest_schema()['properties']['wozu']);
pruefe('Anfrage 2: ein Teil nur bei drei Nachrichten und nur ein bekannter Teil; fünf Nachrichten sind Anfrage 3 (FORM), sieben Anfrage 4 (PASST WENN)', schema_fuer($v13, 'lage') === rest_schema('lage') && schema_fuer($v13) === rest_schema()
    && schema_fuer($v13, 'sonst') === null && schema_fuer($v13, 'ziel') === null && schema_fuer([$v13[0]], 'lage') === null && schema_fuer([$v13[0]]) === start_schema()
    && schema_fuer([...$v13, ...array_slice($v13, 1)]) === form_schema() && schema_fuer([...$v13, ...array_slice($v13, 1)], 'lage') === null
    && schema_fuer([...$v13, ...array_slice($v13, 1), ...array_slice($v13, 1)]) === passt_schema() && schema_fuer([...$v13, ...array_slice($v13, 1), ...array_slice($v13, 1), ...array_slice($v13, 1)]) === null);
$ohne_satz = fn(array $sch, string $f) => !isset($sch['properties'][$f]['properties']['vorschlaege']['items']['properties']['satz'])
    && $sch['properties'][$f]['properties']['vorschlaege']['items']['required'] === ['knopf'];
pruefe('Vorschläge ohne doppelten Satz: Inhalte und die Hilfe-Frage schreibt die KI nur als Knopf; AUFGABE, WOZU, FORM und PASST WENN mit Satz',
    $ohne_satz(rest_schema(), 'inhalte') && $ohne_satz(rest_schema(), 'haengt')
    && !$ohne_satz(start_schema(), 'aufgabe') && !$ohne_satz(rest_schema(), 'wozu') && !$ohne_satz(form_schema(), 'form') && !$ohne_satz(passt_schema(), 'passt_wenn'));
$erg13 = antwort_ergaenzen(['hinweis' => '', 'haengt' => ['frage' => 'Wobei brauchst du am meisten Hilfe?', 'betont' => 'Hilfe', 'warum' => 'w', 'empfohlen' => false,
    'vorschlaege' => [['knopf' => 'Ich kann nicht kürzen'], ['knopf' => 'Ich kann nicht erweitern', 'satz' => 'anders'], ['knopf' => 'Ich verwechsle Zähler und Nenner']], 'anfang' => ' Ich fange bei Brüchen bei null an '],
    'wozu' => ['schon' => 'Ich lerne für den Test.', 'frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false]], rest_schema('lage'));
pruefe('Server setzt den Satz gleich dem Knopf, wo das Format keinen verlangt, und hängt „von vorn“ (anfang) als letzten Vorschlag an; danach besteht die Antwort die Prüfung; sonst bleibt der Satz',
    array_column($erg13['haengt']['vorschlaege'], 'satz') === ['Ich kann nicht kürzen', 'Ich kann nicht erweitern', 'Ich verwechsle Zähler und Nenner', 'Ich fange bei Brüchen bei null an']
    && !isset($erg13['haengt']['anfang']) && antwort_pruefen($erg13, rest_schema('lage')) === null
    && antwort_ergaenzen(['wozu' => ['vorschlaege' => [['knopf' => 'a', 'satz' => 'b']]]], rest_schema('lage'))['wozu']['vorschlaege'][0]['satz'] === 'b');
pruefe('System-Prompt: kein „satz gleich wie knopf“ mehr, Teil-Antworten erlaubt', !str_contains((string)file_get_contents("$wurzel/prompts/system-prompt.txt"), 'satz gleich wie knopf')
    && str_contains((string)file_get_contents("$wurzel/prompts/system-prompt.txt"), 'oder nur mit den Feldern, die das Antwortformat verlangt'));
$o = kopie_mit([]); [$p13, $url] = server($o);
[$s, $d1] = anfrage($url, $start('präsentation über london'));
$v13 = [['role' => 'user', 'content' => 'präsentation über london'], ['role' => 'assistant', 'content' => $d1['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
[$s, $di] = anfrage($url, ['nachrichten' => $v13, 'siegel' => [$d1['siegel']], 'teil' => 'inhalte']);
pruefe('Anfrage 2, Teil „inhalte“: nur die Inhalte, 6 bis 8 Begriffe mit Satz gleich dem Knopf', $s === 200 && array_keys($di['antwort']) === ['inhalte']
    && count($di['antwort']['inhalte']['vorschlaege']) >= INHALTE_ANZAHL[0] && count($di['antwort']['inhalte']['vorschlaege']) <= INHALTE_ANZAHL[1]
    && array_column($di['antwort']['inhalte']['vorschlaege'], 'satz') === array_column($di['antwort']['inhalte']['vorschlaege'], 'knopf'), "$s " . json_encode($di, JSON_UNESCAPED_UNICODE));
$v13l = [$v13[0], $v13[1], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x\n" . ANFRAGE3_ECKDATEN . ' Wir präsentieren zu zweit.']]; // „lage“ kennt die Eckdaten (Entscheidung fragen)
[$s, $dl] = anfrage($url, ['nachrichten' => $v13l, 'siegel' => [$d1['siegel']], 'teil' => 'lage']);
pruefe('Anfrage 2, Teil „lage“: Hinweis, die Frage zur Person mit drei Vorschlägen, bei einer Präsentation ohne „von vorn“, WOZU; die Nachricht trägt die Eckdaten', $s === 200 && array_keys($dl['antwort']) === ['hinweis', 'haengt', 'wozu']
    && array_column($dl['antwort']['haengt']['vorschlaege'], 'satz') === array_column($dl['antwort']['haengt']['vorschlaege'], 'knopf')
    && array_column($dl['antwort']['haengt']['vorschlaege'], 'knopf') === array_column(schein_rest('london')['haengt']['vorschlaege'], 'knopf'), "$s " . json_encode($dl, JSON_UNESCAPED_UNICODE));
[$s] = anfrage($url, ['nachrichten' => $v13, 'siegel' => [$d1['siegel']], 'teil' => 'alles']);
[$s2] = anfrage($url, ['nachrichten' => $v13, 'siegel' => [$d1['siegel']], 'teil' => ['lage']]);
[$s3] = anfrage($url, ['nachrichten' => [$v13[0]], 'teil' => 'lage']);
pruefe('Anfrage 2: unbekannter Teil, Teil als Liste oder Teil zur Idee abgelehnt (400)', $s === 400 && $s2 === 400 && $s3 === 400, "$s $s2 $s3");
// Die Inhalte-Frage kam ohne Knopf („Welche Sachen aus deiner Mitschrift …?“), die Antwort galt als unbrauchbar
// und der ganze Prompt fiel aus. Ein Schritt, den man ohne Wahl verlassen darf (SCHRITT_OHNE_WAHL), entfällt dann, wie bei leerer Frage.
$ow_frage = fn(array $v) => ['frage' => 'Welche Sachen aus deiner Mitschrift sollen auf die Lernkarten?', 'betont' => 'Mitschrift', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => $v];
$ow0 = antwort_ergaenzen(['inhalte' => $ow_frage([])], rest_schema('inhalte'));
$ow2 = antwort_ergaenzen(['inhalte' => $ow_frage([['knopf' => 'Insekten'], ['knopf' => 'Verwandlung']])], rest_schema('inhalte'));
$ow_h = antwort_ergaenzen(['hinweis' => '', 'haengt' => ['frage' => 'Wobei brauchst du am meisten Hilfe?', 'betont' => 'Hilfe', 'warum' => 'w', 'empfohlen' => false,
    'vorschlaege' => [['knopf' => 'Ich kann nicht kürzen'], ['knopf' => 'Ich verwechsle Zähler und Nenner']], 'anfang' => 'Ich fange bei null an'],
    'wozu' => ['schon' => 'Ich lerne für den Test.', 'frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false]], rest_schema('lage'));
$ow_w = antwort_ergaenzen(['hinweis' => '', 'haengt' => $ow_frage([]), 'wozu' => ['schon' => '', 'frage' => 'Wofür?', 'betont' => '', 'warum' => 'w', 'vorschlaege' => [], 'empfohlen' => false]], rest_schema('lage'));
pruefe('Inhalte- oder Hilfe-Frage ohne Knopf oder mit zu wenigen: der Schritt entfällt, die Antwort bleibt brauchbar; zwei Schwächen und „von vorn“ bleiben eine Frage; WOZU ohne Knopf bleibt unbrauchbar',
    $ow0['inhalte']['frage'] === '' && $ow0['inhalte']['vorschlaege'] === [] && antwort_pruefen($ow0, rest_schema('inhalte')) === null
    && $ow2['inhalte']['frage'] === '' && antwort_pruefen($ow2, rest_schema('inhalte')) === null
    && count($ow_h['haengt']['vorschlaege']) === 3 && $ow_h['haengt']['frage'] !== '' && antwort_pruefen($ow_h, rest_schema('lage')) === null
    && $ow_w['haengt']['frage'] === '' && antwort_pruefen($ow_w, rest_schema('lage')) === 'Vorschläge wozu', json_encode([$ow0, $ow2], JSON_UNESCAPED_UNICODE));
// derselbe Fall über den Server mit der Mistral-Attrappe („attrappe ohne knoepfe“): 200 statt 502, Schritt Inhalte entfällt
$attr11 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr11); $lauf_ordner[] = $attr11;
copy(TESTS . '/mistral_attrappe.php', "$attr11/index.php");
[$pa11, $attr11_url] = server($attr11);
$o11 = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => str_replace('/api.php', '/index.php', $attr11_url), 'herkunft_tageslimit_eur' => 0, 'tageslimit_eur' => 0]);
file_put_contents("$o11/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p11s, $url11] = server($o11);
$idee11 = 'mach mir karteikarten aus meiner mitschrift attrappe ohne knoepfe';
[$s, $d11] = anfrage($url11, ['nachrichten' => [['role' => 'user', 'content' => $idee11]], 'klasse' => TEST_KLASSE]);
$v11 = [['role' => 'user', 'content' => $idee11], ['role' => 'assistant', 'content' => $d11['inhalt'] ?? null], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
[$s, $di11] = anfrage($url11, ['nachrichten' => $v11, 'siegel' => [$d11['siegel'] ?? ''], 'klasse' => TEST_KLASSE, 'teil' => 'inhalte']);
pruefe('Server: Inhalte-Frage ohne Knopf → 200, der Schritt entfällt, statt „Da ist etwas durcheinandergekommen“',
    $s === 200 && ($di11['antwort']['inhalte']['frage'] ?? null) === '' && ($di11['antwort']['inhalte']['vorschlaege'] ?? null) === [], "$s " . json_encode($di11, JSON_UNESCAPED_UNICODE));
// Anfrage 3 steht auf dem Teil „lage“ (sein Siegel); das Siegel des Teils „inhalte“ passt dort nicht
$v13z = [...$v13l, ['role' => 'assistant', 'content' => $dl['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nINHALTE: Big Ben"]];
[$s, $dz] = anfrage($url, ['nachrichten' => $v13z, 'siegel' => [$d1['siegel'], $dl['siegel']]]);
pruefe('Anfrage 3 auf dem Teil „lage“: Umfang und FORM (200)', $s === 200 && array_keys($dz['antwort']) === ['umfang', 'form'], "$s " . json_encode($dz, JSON_UNESCAPED_UNICODE));
[$s] = anfrage($url, ['nachrichten' => $v13z, 'siegel' => [$d1['siegel'], $di['siegel']]]);
pruefe('Anfrage 3: das Siegel des Teils „inhalte“ passt nicht zur Antwort „lage“ (400)', $s === 400, "Status $s");
$v13p = [...$v13z, ['role' => 'assistant', 'content' => $dz['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nFORM: " . $dz['antwort']['form']['vorschlaege'][0]['satz']]];
[$s, $dp] = anfrage($url, ['nachrichten' => $v13p, 'siegel' => [$d1['siegel'], $dl['siegel'], $dz['siegel']]]);
pruefe('Anfrage 4 nach der FORM-Wahl: nur PASST WENN (200)', $s === 200 && array_keys($dp['antwort']) === ['passt_wenn'], "$s " . json_encode($dp, JSON_UNESCAPED_UNICODE));
$bau13 = ['aufgabe' => $d1['antwort']['aufgabe']['vorschlaege'][0]['satz'], 'klasse' => TEST_KLASSE, 'inhalte' => [], 'hintergrund_satz' => '', 'eigener_text' => '',
    'haengt' => [$dl['antwort']['haengt']['vorschlaege'][0]['satz']],
    'wozu' => $dl['antwort']['wozu']['vorschlaege'][0]['satz'], 'form' => $dz['antwort']['form']['vorschlaege'][0]['satz'], 'passt_wenn' => [$dp['antwort']['passt_wenn']['vorschlaege'][0]['satz']], 'beispiel' => ''];
$schluss13 = fn(array $siegel) => anfrage($url, ['nachrichten' => [...$v13p, ['role' => 'assistant', 'content' => $dp['inhalt']],
    ['role' => 'user', 'content' => json_encode($bau13, JSON_UNESCAPED_UNICODE)]], 'siegel' => $siegel]);
[$s, $d] = $schluss13([$d1['siegel'], $dl['siegel'], $dz['siegel'], $dp['siegel']]);
pruefe('Schluss als neunte Nachricht mit vier Siegeln (200)', $s === 200 && prompt_luecken((string)($d['antwort']['prompt'] ?? '')) === [], "$s " . json_encode($d, JSON_UNESCAPED_UNICODE));
[$s] = $schluss13([$d1['siegel'], $dl['siegel'], $dz['siegel'], $dz['siegel']]);
pruefe('Schluss: ein falsches viertes Siegel passt nicht (400)', $s === 400, "Status $s");
proc_terminate($p13);
$seite13 = (string)file_get_contents("$paket/index.html");
pruefe('Seite startet jeden Teil, sobald seine Eingaben feststehen („lage“ nach den Eckdaten, Entscheidung fragen), und wartet je Schritt nur auf den Teil, den er braucht',
    str_contains($seite13, "starte2('inhalte');\n  if(s.schritt<=IDX.eckdaten||") && str_contains($seite13, "starte2('lage',text);") && str_contains($seite13, "if(k2Lauf&&k2Lauf.lage&&k2Lauf.lageText!==text) delete k2Lauf.lage;") && str_contains($seite13, "TEIL2={inhalte:'inhalte',haengt:'lage',wozu:'lage'}")
    && str_contains($seite13, 'await api({nachrichten,siegel,teil,'));
$lauf13 = messlauf_quelle();
pruefe('Anfrage 4 (G7): startet erst, wenn ihre tragende Eingabe feststeht (die gewählte FORM), auf Seite und im Messlauf gleich; neu nur, wenn sich FORM ändert',
    str_contains($seite13, "if(s.schritt>=IDX.form&&!await hole3()) return;\n    if(s.schritt>=IDX.passt_wenn&&!await hole4()) return;")
    && str_contains($seite13, "function text4(){const f=[s.wahl.umfang||'',...(Array.isArray(s.wahl.form)?s.wahl.form:[s.wahl.form||''])]")
    && str_contains($seite13, 'if(s.k4&&s.k4Text===text) return true;') && str_contains($seite13, 's.verlauf.length===8')
    && str_contains($seite13, "s.k3=null;s.k3Text='';s.k4=null;s.k4Text='';s.verlauf=s.verlauf.slice(0,4)") // neue FORM-Anfrage: PASST WENN fällt mit weg
    && str_contains($lauf13, '$f = array_values(array_filter(array_map(fn($x) => trim((string)$x), [$w[\'umfang\'] ?? \'\', ...(is_array($w[\'form\'] ?? \'\')')
    && str_contains($lauf13, "if (\$i >= array_search('passt_wenn', \$ids, true) && (\$k4 === null || text4(\$wahl) !== \$k4_text))")
    && str_contains($lauf13, '$verlauf = array_slice($verlauf, 0, 6);') && BAU_NACHRICHTEN === 9
    && str_contains($server_quelle, 'if (count($nachrichten) === BAU_NACHRICHTEN) {'));
