<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 39

declare(strict_types=1);

// ---------- Anbieter Claude (Attrappe in Claude-Form, ohne Kosten) ----------
echo "Anbieter Claude: Modell und Aufwand aus den Einstellungen, Preis je Modell, dieselbe Weiche wie Mistral\n";
pruefe('Claude-Preise je Modell: Haiku 5.5 0,10/0,50/0,01/0,125 $, Sonnet 5.5 2/10/0,10/2,50 $, Opus 5.5 4/20/0,20/5 $; unbekanntes Modell rechnet mit dem teuersten',
    claude_preis('claude-haiku-5-5') === ['eingabe' => 0.10, 'ausgabe' => 0.50, 'cache_lesen' => 0.01, 'cache_schreiben' => 0.125]
    && claude_preis('claude-sonnet-5-5') === ['eingabe' => 2.00, 'ausgabe' => 10.00, 'cache_lesen' => 0.10, 'cache_schreiben' => 2.50]
    && claude_preis('claude-opus-5-5') === ['eingabe' => 4.00, 'ausgabe' => 20.00, 'cache_lesen' => 0.20, 'cache_schreiben' => 5.00]
    && claude_preis('claude-gibt-es-nicht') === claude_preis('claude-opus-5-5')
    && kosten_obergrenze_eur(30000, 1000, 'claude-gibt-es-nicht') > kosten_obergrenze_eur(30000, 1000, 'claude-haiku-5-5')
    && abs(kosten_eur(['input_tokens' => 1000000, 'output_tokens' => 0, 'modell' => 'claude-haiku-5-5']) - 0.10 / USD_JE_EUR) < 1e-9
    && abs(kosten_eur(['input_tokens' => 1000000, 'output_tokens' => 0, 'modell' => 'claude-sonnet-5-5']) - 2.00 / USD_JE_EUR) < 1e-9);
pruefe('Kostenobergrenze deckt die Anleitung: 49.529 Bytes ergaben bei Claude 24.603 Token; die Obergrenze rechnet mindestens so viel Cache-Schreiben',
    kosten_obergrenze_eur(49529, 0, 'claude-sonnet-5-5') >= 24603 * 2.50 / 1_000_000 / USD_JE_EUR);
$vorlage20 = require "$wurzel/web/intern/einstellungen.vorlage.php";
pruefe('Vorlage: Anbieter Claude, Modell Haiku 5.5, Aufwand low, kein Arbeitsbereich im Repository (Entscheidung ki-anbieter); unbekannter Aufwand gilt als low',
    ($vorlage20['anbieter'] ?? '') === 'claude' && ($vorlage20['claude_arbeitsbereich'] ?? 'x') === '' && claude_modell($vorlage20) === 'claude-haiku-5-5' && claude_aufwand($vorlage20) === 'low' && claude_aufwand(['claude_aufwand' => 'max']) === 'low'
    && claude_aufwand(['claude_aufwand' => 'medium']) === 'medium' && claude_modell([]) === CLAUDE_MODELL);
pruefe('fremde Adresse in claude_url wird ignoriert, nur eine Attrappe auf diesem Rechner gilt',
    claude_ziel(['claude_url' => 'https://example.com/v1/messages']) === CLAUDE_URL && claude_ziel(['claude_url' => 'http://127.0.0.1:9/x']) === 'http://127.0.0.1:9/x');
$attr20 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr20); $lauf_ordner[] = $attr20;
copy(TESTS . '/mistral_attrappe.php', "$attr20/index.php");
[$pa20, $attr20_url] = server($attr20);
$attr20_url = str_replace('/api.php', '/index.php', $attr20_url);
$claude20 = function (array $mehr) use ($attr20_url): string {
    $o = kopie_mit($mehr + ['schein_ki' => false, 'anbieter' => 'claude', 'claude_modell' => 'claude-haiku-5-5', 'claude_url' => $attr20_url, 'herkunft_tageslimit_eur' => 0]);
    file_put_contents("$o/intern/schluessel.php", SCHLUESSELDATEI_CLAUDE);
    return $o;
};
$soll20 = round((0.10 + 0.50) / USD_JE_EUR, 6); // Attrappe meldet 1 Mio. + 1 Mio. Token
$o = $claude20([]); [$p20, $url] = server($o);
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]);
$an = json_decode((string)@file_get_contents("$attr20/letzte_anfrage.json"), true) ?? [];
$k = $an['koerper'] ?? [];
$zj = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
$auf50 = fn(?array $schema, array $e = []) => claude_koerper('s', [], 100, $schema, $e + $vorlage20)['output_config']['effort'];
pruefe('Claude: gründlicher nur bei Inhalten sowie Umfang und FORM, überall sonst wie eingestellt (Entscheidung fragen); ohne Liste und bei unbekanntem Wert gilt claude_aufwand',
    $auf50(rest_schema('inhalte')) === 'medium' && $auf50(form_schema()) === 'medium' && $auf50(start_schema()) === 'low' && $auf50(rest_schema('lage')) === 'low'
    && $auf50(passt_schema()) === 'low' && $auf50(zuordnen_schema()) === 'low' && $auf50(null) === 'low'
    && $auf50(form_schema(), ['claude_aufwand_schritte' => []]) === 'low' && $auf50(form_schema(), ['claude_aufwand_schritte' => ['umfang' => 'max']]) === 'low');
pruefe('Claude: Antwort 200, Text-Block ohne Denk-Block an die Seite', $s === 200 && isset($d['antwort']['aufgabe']) && count($d['inhalt'] ?? []) === 1 && ($d['inhalt'][0]['type'] ?? '') === 'text',
    "Status $s " . json_encode($d, JSON_UNESCAPED_UNICODE));
pruefe('Claude: Schlüssel im Kopf x-api-key, Modell und Aufwand aus den Einstellungen, festes Format, kein Ersatzmodell und keine Temperatur (Haiku 5.5)',
    ($an['x_api_key'] ?? '') === 'sk-ant-test-0123456789abcdef' && ($k['model'] ?? '') === 'claude-haiku-5-5' && ($k['output_config']['effort'] ?? '') === 'low'
    && isset($k['output_config']['format']['schema']) && !array_key_exists('fallbacks', $k) && ($an['beta'] ?? '') === '' && !array_key_exists('temperature', $k)
    && ($an['arbeitsbereich'] ?? 'x') === '',
    json_encode(['model' => $k['model'] ?? null, 'oc' => array_keys($k['output_config'] ?? []), 'beta' => $an['beta'] ?? null]));
pruefe("Claude: Kosten nach Haiku-Preis (1 Mio. + 1 Mio. Token = $soll20 €), Reservierung aufgelöst", abs($zj['tag']['eur'] - $soll20) < 0.0001, (string)$zj['tag']['eur']);
$g20 = vier_anfragen($url, 'präsentation englisch');
$v20 = [...array_slice($g20['verlauf'], 0, 6), ['role' => 'user', 'content' => "Gewählt:\nFORM: Folien. attrappe weich"]];
$vorher20 = strlen((string)@file_get_contents("$attr20/bildschirme"));
[$s, $d] = anfrage($url, ['nachrichten' => $v20, 'siegel' => array_slice($g20['siegel'], 0, 3)]);
$n20 = strlen((string)@file_get_contents("$attr20/bildschirme")) - $vorher20;
pruefe('Claude: Nachfrage nach nicht prüfbaren Vorschlägen wie bei Mistral (dieselbe Weiche ki_frage(), 2 Aufrufe)', $s === 200 && $n20 === 2 && isset($d['antwort']['passt_wenn']),
    "Status $s, $n20 Aufrufe");
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'zu lang']]]);
pruefe('Claude: max_tokens → 502 ki', $s === 502 && ($d['fehler'] ?? '') === 'ki', "Status $s");
proc_terminate($p20);
$o = $claude20(['claude_arbeitsbereich' => 'wrkspc_01Test']); [$p20, $url] = server($o);
anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]);
$an = json_decode((string)@file_get_contents("$attr20/letzte_anfrage.json"), true) ?? [];
pruefe('Claude: Kennung des Arbeitsbereichs aus den Einstellungen im Kopf anthropic-workspace-id (Schlüssel der Organisation)',
    ($an['arbeitsbereich'] ?? '') === 'wrkspc_01Test', (string)($an['arbeitsbereich'] ?? ''));
proc_terminate($p20);
$o = $claude20(['claude_arbeitsbereich' => 'wrkspc_01Test\nX-Boese: 1']); [$p20, $url] = server($o);
anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]);
$an = json_decode((string)@file_get_contents("$attr20/letzte_anfrage.json"), true) ?? [];
pruefe('Claude: ungültige Kennung des Arbeitsbereichs wird nicht gesendet', ($an['arbeitsbereich'] ?? 'x') === '', (string)($an['arbeitsbereich'] ?? ''));
proc_terminate($p20);
$o = $claude20(['claude_modell' => 'claude-sonnet-5-5', 'claude_aufwand' => 'medium']); [$p20, $url] = server($o);
anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]);
$an = json_decode((string)@file_get_contents("$attr20/letzte_anfrage.json"), true) ?? [];
$zj = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Claude: anderes Modell und anderer Aufwand aus einstellungen.php; Sonnet mit Ersatzmodell und Sonnet-Preis',
    ($an['koerper']['model'] ?? '') === 'claude-sonnet-5-5' && ($an['koerper']['output_config']['effort'] ?? '') === 'medium'
    && ($an['koerper']['fallbacks'] ?? '') === 'default' && ($an['beta'] ?? '') === 'server-side-fallback-2026-07-01'
    && abs($zj['tag']['eur'] - round(12.00 / USD_JE_EUR, 6)) < 0.0001, json_encode([$an['koerper']['model'] ?? null, $zj['tag']['eur']]));
proc_terminate($p20);
// Feste Antwortformate (Entscheidung aufbau): Claude bekommt je Gruppe dasselbe Format, damit die Anleitung im Zwischenspeicher bleibt; der Server
// prüft weiter gegen das Teil-Schema. Ein ganzer Ablauf wie auf der Seite: Anfrage 1, Anfrage 2 in den Teilen inhalte, lage und
// inhalte mit Fakten, Anfrage 3, Anfrage 4; die Attrappe schreibt jede Anfrage mit.
$fo = antwortformate();
$teil_schemata = [];
foreach (ANTWORTFORMAT_GRUPPEN as $gruppe) {
    foreach ($gruppe as [$anzahl, $teil, $fakten]) {
        $teil_schemata[] = schema_fuer(array_fill(0, $anzahl, []), $teil, $fakten);
    }
}
pruefe('Feste Formate: byte-gleich bei jedem Bau, je Gruppe alle ihre Teil-Schemas als anyOf, jedes Teil-Schema der Seite in genau einer Gruppe; Anfrage 2 ohne Teil bekommt ihr Teil-Schema',
    json_encode($fo, JSON_UNESCAPED_UNICODE) === json_encode(array_map(fn($g) => ['anyOf' => array_map(fn($a) => schema_fuer(array_fill(0, $a[0], []), $a[1], $a[2]), $g)], ANTWORTFORMAT_GRUPPEN), JSON_UNESCAPED_UNICODE)
    && count($fo) === 2 && array_keys($fo[0]) === ['anyOf'] && count($teil_schemata) === count(array_unique(array_map('json_encode', $teil_schemata)))
    && array_filter([start_schema(), rest_schema('inhalte'), rest_schema('lage'), rest_schema('inhalte', true), form_schema(), passt_schema()],
        fn($s) => count(array_filter($fo, fn($f) => in_array($s, $f['anyOf'], true))) !== 1 || !in_array(antwortformat_fuer($s), $fo, true)) === []
    && antwortformat_fuer(rest_schema()) === rest_schema() && antwortformat_fuer(rest_schema('', true)) === rest_schema('', true));
$kv5 = antwortformat_hinweise(ki_verlauf([['role' => 'user', 'content' => 'idee'], ['role' => 'assistant', 'content' => 'a'], ['role' => 'user', 'content' => 'b'],
    ['role' => 'assistant', 'content' => 'c'], ['role' => 'user', 'content' => 'd']], TEST_KLASSE), form_schema());
$kv1 = antwortformat_hinweise(ki_verlauf([['role' => 'user', 'content' => 'idee']], TEST_KLASSE), start_schema());
pruefe('Zeile ANTWORTFORMAT: die letzte Nachricht nennt die Felder ihres Teil-Schemas; frühere Nachrichten tragen die Zeile ihrer Anfrage byte-gleich, die zu Anfrage 2 keine',
    str_ends_with($kv5[4]['content'], "\n\n" . ANTWORTFORMAT_ZEILE . ' umfang, form') && $kv5[0]['content'] === $kv1[0]['content']
    && str_ends_with($kv1[0]['content'], "\n\n" . antwortformat_zeile(start_schema())) && $kv5[2]['content'] === 'b' && $kv5[1]['content'] === 'a',
    json_encode(array_column($kv5, 'content'), JSON_UNESCAPED_UNICODE));
@unlink("$attr20/anfragen.jsonl");
$o = $claude20(['tageslimit_eur' => 0]); [$p20, $url] = server($o, 2); // die Attrappe meldet je Antwort 1 Mio. + 1 Mio. Token
[$s1, $d1] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'präsentation englisch']], 'klasse' => TEST_KLASSE]);
$v = [['role' => 'user', 'content' => 'präsentation englisch'], ['role' => 'assistant', 'content' => $d1['inhalt'] ?? null], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
$z2 = [];
foreach ([['inhalte', false], ['lage', false], ['inhalte', true]] as [$t, $f]) {
    $z2[] = anfrage($url, ['nachrichten' => $v, 'siegel' => [$d1['siegel'] ?? ''], 'teil' => $t, 'fakten' => $f, 'klasse' => TEST_KLASSE]);
}
$v = [...$v, ['role' => 'assistant', 'content' => $z2[1][1]['inhalt'] ?? null], ['role' => 'user', 'content' => "Gewählt:\nINHALTE: Big Ben"]];
[$s3, $d3] = anfrage($url, ['nachrichten' => $v, 'siegel' => [$d1['siegel'] ?? '', $z2[1][1]['siegel'] ?? ''], 'klasse' => TEST_KLASSE]);
$v = [...$v, ['role' => 'assistant', 'content' => $d3['inhalt'] ?? null], ['role' => 'user', 'content' => "Gewählt:\nFORM: Folien."]];
[$s4, $d4] = anfrage($url, ['nachrichten' => $v, 'siegel' => [$d1['siegel'] ?? '', $z2[1][1]['siegel'] ?? '', $d3['siegel'] ?? ''], 'klasse' => TEST_KLASSE]);
$an20 = array_map(fn($z) => json_decode($z, true), array_filter(explode("\n", (string)@file_get_contents("$attr20/anfragen.jsonl"))));
$fj = fn(array $a) => json_encode($a['output_config']['format']['schema'] ?? null, JSON_UNESCAPED_UNICODE);
$antw20 = [$d1, $z2[0][1], $z2[1][1], $z2[2][1], $d3, $d4];
pruefe('Claude, ganzer Ablauf: alle 200, je Anfrage genau die Felder ihres Teil-Schemas an die Seite',
    [$s1, $z2[0][0], $z2[1][0], $z2[2][0], $s3, $s4] === [200, 200, 200, 200, 200, 200]
    && array_keys($d1['antwort'] ?? []) === array_keys(start_schema()['properties']) && array_keys($z2[0][1]['antwort'] ?? []) === ['inhalte']
    && array_keys($z2[1][1]['antwort'] ?? []) === ['hinweis', 'haengt', 'wozu'] && array_keys($d3['antwort'] ?? []) === ['umfang', 'form'] && array_keys($d4['antwort'] ?? []) === ['passt_wenn'],
    json_encode(array_map(fn($d) => array_keys($d['antwort'] ?? $d), $antw20), JSON_UNESCAPED_UNICODE));
pruefe('Claude, ganzer Ablauf: gleiche Anleitung, Format byte-gleich je Gruppe (Anfrage 1 und Anfrage 2 inhalte/lage; Anfrage 2 mit Fakten, 3 und 4), nur zwei Formate',
    count($an20) === 6 && count(array_unique(array_map(fn($a) => json_encode($a['system'] ?? null, JSON_UNESCAPED_UNICODE), $an20))) === 1
    && array_map($fj, $an20) === array_map(fn($i) => json_encode($fo[$i], JSON_UNESCAPED_UNICODE), [0, 0, 0, 1, 1, 1]),
    json_encode(array_map(fn($a) => substr(md5($fj($a)), 0, 6), $an20)));
$letzte20 = array_map(fn($a) => (string)end($a['messages'])['content'], $an20);
pruefe('Claude, ganzer Ablauf: jede Nachricht endet mit der Zeile ihres Teil-Schemas; der Verlauf vor der letzten Nachricht ist byte-gleich mit der Anfrage davor (Anfrage 1 → 2, Anfrage 3 → 4)',
    array_filter(array_map(null, $letzte20, [start_schema(), rest_schema('inhalte'), rest_schema('lage'), rest_schema('inhalte', true), form_schema(), passt_schema()]),
        fn($p) => !str_ends_with((string)$p[0], "\n\n" . antwortformat_zeile($p[1]))) === []
    && $an20[1]['messages'][0] === $an20[0]['messages'][0] && $an20[5]['messages'][4] === end($an20[4]['messages']),
    json_encode($letzte20, JSON_UNESCAPED_UNICODE));
[$s, $d] = anfrage($url, ['nachrichten' => [...array_slice($v, 0, 4), ['role' => 'user', 'content' => "Gewählt:\nINHALTE: Big Ben. attrappe falsch"]],
    'siegel' => [$d1['siegel'] ?? '', $z2[1][1]['siegel'] ?? ''], 'klasse' => TEST_KLASSE]);
$falsch = json_decode((string)@file_get_contents("$attr20/letzte_anfrage.json"), true)['koerper'] ?? [];
pruefe('Claude: eine gültige Antwort der falschen Möglichkeit (PASST WENN statt FORM) lehnt der Server ab, er prüft gegen das Teil-Schema (502 ki)',
    $s === 502 && ($d['fehler'] ?? '') === 'ki' && str_ends_with((string)end($falsch['messages'])['content'], antwortformat_zeile(form_schema()))
    && (string)@file_get_contents("$attr20/moeglichkeit") === 'passt_wenn', "Status $s, Möglichkeit " . @file_get_contents("$attr20/moeglichkeit"));
proc_terminate($p20);
// Mistral bekommt weiter das Teil-Schema und keine Zeile (Entscheidung aufbau)
@unlink("$attr20/anfragen.jsonl");
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => $attr20_url, 'herkunft_tageslimit_eur' => 0, 'tageslimit_eur' => 0]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p20, $url] = server($o);
[$s1, $d1] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'präsentation englisch']], 'klasse' => TEST_KLASSE]);
[$s2] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'präsentation englisch'], ['role' => 'assistant', 'content' => $d1['inhalt'] ?? null],
    ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]], 'siegel' => [$d1['siegel'] ?? ''], 'teil' => 'lage', 'klasse' => TEST_KLASSE]);
$anm = array_map(fn($z) => json_decode($z, true), array_filter(explode("\n", (string)@file_get_contents("$attr20/anfragen.jsonl"))));
pruefe('Mistral: Teil-Schema je Anfrage wie bisher, keine Zeile ANTWORTFORMAT',
    $s1 === 200 && $s2 === 200 && count($anm) === 2
    && ($anm[0]['response_format']['json_schema']['schema'] ?? null) === start_schema() && ($anm[1]['response_format']['json_schema']['schema'] ?? null) === rest_schema('lage')
    && !str_contains(json_encode($anm, JSON_UNESCAPED_UNICODE), ANTWORTFORMAT_ZEILE), "Status $s1 $s2");
proc_terminate($p20);
proc_terminate($pa20);
pruefe('Server: keine Anfrage an einen Anbieter am Weg vorbei (nur ki_frage() und die Schein-KI)',
    !preg_match('/\b(mistral|claude)_anfrage\(/', $server_quelle));
