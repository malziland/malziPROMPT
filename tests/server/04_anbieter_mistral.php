<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 04

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zaehler.php';

// ---------- Umschalter auf Mistral (gegen eine Attrappe, ohne Kosten) ----------
echo "Anbieter Mistral (Attrappe statt echter API)\n";
$attr = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr);
$lauf_ordner[] = $attr;
copy(TESTS . '/mistral_attrappe.php', "$attr/index.php");
[$pa, $attr_url] = server($attr);
$attr_url = str_replace('/api.php', '/index.php', $attr_url);
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => $attr_url, 'herkunft_tageslimit_eur' => 0, 'mistral_denken' => 'low']); // Attrappe kostet 2,55 € je Antwort; „low“ wie in alten Einstellungsdateien
[$s, $d] = (function () use ($o) { [$p, $url] = server($o); $r = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]); proc_terminate($p); return $r; })();
pruefe('ohne Mistral-Schlüssel: 503 nicht_eingerichtet', $s === 503 && ($d['fehler'] ?? '') === 'nicht_eingerichtet', "Status $s");
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p, $url] = server($o);
$verlauf = [['role' => 'user', 'content' => 'ich brauch folien'],
    ['role' => 'assistant', 'content' => [['type' => 'thinking', 'thinking' => 'geheim', 'signature' => 's'], ['type' => 'text', 'text' => '{"frage":"Was?"}']]],
    ['role' => 'user', 'content' => 'Folien']];
[$s] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]); // legt das Geheimnis an
$g = include "$o/intern/daten/geheimnis.php";
$sg = hash_hmac('sha256', 'verlauf-v9|' . TEST_KLASSE . '|' . json_encode(array_slice($verlauf, 0, 2), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $g);
$eur_vorher = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true)['tag']['eur'];
[$s, $d] = anfrage($url, ['nachrichten' => $verlauf, 'siegel' => [$sg]]);
pruefe('Antwort über Mistral (200, Anfrage 2 mit WOZU)', $s === 200 && isset($d['antwort']['wozu']), "Status $s " . json_encode($d));
pruefe('zurückgegebener Inhalt ist ein Text-Block', ($d['inhalt'][0]['type'] ?? '') === 'text' && count($d['inhalt'] ?? []) === 1);
$an = json_decode((string)@file_get_contents("$attr/letzte_anfrage.json"), true) ?? [];
$k = $an['koerper'] ?? [];
pruefe('Header: Authorization Bearer mit Schlüssel', ($an['auth'] ?? '') === 'Bearer test-schluessel-0123456789abcdef', $an['auth'] ?? '');
pruefe('Modell aus der Vorlage (Large 3), ohne Denkstufe, auch wenn die Einstellung noch „low“ sagt', ($k['model'] ?? '') === 'mistral-large-2512' && !array_key_exists('reasoning_effort', $k), json_encode($k['model'] ?? ''));
pruefe('System-Prompt als erste Nachricht', ($k['messages'][0]['role'] ?? '') === 'system' && str_contains($k['messages'][0]['content'] ?? '', 'Prompt-Coach für Schülerinnen und Schüler'));
pruefe('Temperatur der Anfrage unter 0,1 nach Mistrals Empfehlung für Large 3 (MISTRAL_TEMPERATUR, Entscheidung ki-anbieter), die Deutung bleibt bei 0',
    MISTRAL_TEMPERATUR > 0 && MISTRAL_TEMPERATUR < 0.1 && MISTRAL_TEMPERATUR_DEUTUNG == 0 && array_key_exists('temperature', $k) && abs((float)$k['temperature'] - MISTRAL_TEMPERATUR) < 1e-9,
    json_encode($k['temperature'] ?? null));
pruefe('Klasse von Anfang an: die KI sieht sie vor der Idee, als Satz mit Schulstufe (Entscheidung klassenwahl-und-lehrplan)',
    ($k['messages'][1]['content'] ?? '') === "KLASSE: Ich gehe in Österreich in die 9. Schulstufe (5. Klasse AHS).\nIDEE: ich brauch folien", json_encode($k['messages'][1] ?? null, JSON_UNESCAPED_UNICODE));
pruefe('Verlauf: 4 Nachrichten, KI-Antwort als reiner Text ohne Denk-Block', count($k['messages'] ?? []) === 4 && ($k['messages'][2]['content'] ?? '') === '{"frage":"Was?"}');
$rf = $k['response_format'] ?? [];
pruefe('Antwortformat json_schema, strict, mit unserem Schema', ($rf['type'] ?? '') === 'json_schema' && ($rf['json_schema']['strict'] ?? false) === true
    && isset($rf['json_schema']['schema']['properties']['wozu']) && ($rf['json_schema']['name'] ?? '') !== '');
$zj = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe("Kosten nach Mistral-Preis: 1 Mio. + 1 Mio. Token = $soll €", abs($zj['tag']['eur'] - $eur_vorher - $soll) < 0.001, (string)$zj['tag']['eur']);
$eur_vorher = $zj['tag']['eur'];
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'zu lang']]]);
pruefe('finish_reason length → 502 ki', $s === 502 && ($d['fehler'] ?? '') === 'ki', "Status $s");
[$s, $d, $roh] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'kaputt']]]);
pruefe('Mistral-Fehler 500 → 502 ki, ohne Details an die Seite', $s === 502 && !str_contains($roh, 'Attrappe'), "Status $s");
$zj = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('nach klarer KI-Fehlermeldung: Reservierung zurückgegeben, nur echte Kosten gezählt', abs($zj['tag']['eur'] - $eur_vorher - $soll) < 0.001, (string)$zj['tag']['eur']);
$eur_vorher = $zj['tag']['eur'];
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'kaputt200']]]);
$zj = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('unlesbare Antwort (Abbruch): 502, Reservierung bleibt als Kosten stehen', $s === 502 && $zj['tag']['eur'] - $eur_vorher > 0.001, "Status $s, " . ($zj['tag']['eur'] - $eur_vorher));
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'unbrauchbar']]]);
pruefe('KI liefert unbrauchbaren Bildschirm: 502 ki', $s === 502 && ($d['fehler'] ?? '') === 'ki', "Status $s");
$eur_vorher = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true)['tag']['eur'];
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'ohne usage']]]);
$zj = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Antwort ohne Verbrauchsangaben: Obergrenze bleibt als Kosten stehen, nicht null', $s === 200 && $zj['tag']['eur'] - $eur_vorher > 0.0001, "Status $s, " . ($zj['tag']['eur'] - $eur_vorher));
pruefe('zweite Ablage der Zähler liegt daneben, genau der geschriebene Stand, nie ein älterer (RUNBOOK 8, Datenschutz)',
    is_array(json_decode((string)@file_get_contents("$o/intern/daten/zaehler.json.alt"), true))
    && file_get_contents("$o/intern/daten/zaehler.json.alt") === file_get_contents("$o/intern/daten/zaehler.json"));
pruefe('Siegel-Geheimnis ohne Zwischendateien angelegt', glob("$o/intern/daten/geheimnis.php.*") === [] && strlen((string)(include "$o/intern/daten/geheimnis.php")) === 64);
proc_terminate($p);
// Scheitert die KI, zählt die Anfrage nicht gegen den Workshop-Code (Euro und Tagesdeckel bleiben gebucht)
$oc = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => $attr_url, 'herkunft_tageslimit_eur' => 0,
    'code_pflicht' => true, 'codes' => ['EINS' => ['gueltig_bis' => date('Y-m-d'), 'max_bauten' => 2]]]);
file_put_contents("$oc/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p, $url] = server($oc);
[$s1] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'kaputt']], 'code' => 'EINS']);
[$s2] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'kaputt200']], 'code' => 'EINS']);
$zc = json_decode(file_get_contents("$oc/intern/daten/zaehler.json"), true);
[$s3] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']], 'code' => 'EINS']);
$h3 = json_decode(file_get_contents("$oc/intern/daten/zaehler.json"), true)['tag']['herkunft'];
[$s4, $d4] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'y']], 'code' => 'EINS']);
anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'z']], 'code' => 'EINS']);
pruefe('Ein aufgebrauchter Code bucht nichts auf die Herkunft (eine Ablehnung wird nie abgerechnet; Angriffsprobe P3-1)',
    json_decode(file_get_contents("$oc/intern/daten/zaehler.json"), true)['tag']['herkunft'] === $h3, json_encode($h3));
[$sa, $da] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']], 'code' => ['a' => ['b']]]);
pruefe('Ein Code, der kein Text ist, ist kein Code (401), ohne PHP-Warnung (Angriffsprobe P3-2)', $sa === 401 && ($da['fehler'] ?? '') === 'code', "Status $sa");
pruefe('KI-Fehler ohne Kosten verbrauchen keinen Bau des Codes, bezahlte schon (sonst kein Kostenschutz je Code): danach geht genau ein Bau',
    $s1 === 502 && $s2 === 502 && ($zc['codes']['EINS']['bauten'] ?? -1) === 1 && ($zc['codes']['EINS']['antworten'] ?? -1) === 1 && $zc['tag']['antworten'] === 2
    && $zc['tag']['eur'] > 0 && $s3 === 200 && $s4 === 429 && ($d4['fehler'] ?? '') === 'code_aufgebraucht', "$s1 $s2 $s3 $s4 " . json_encode($zc['codes'] ?? null));
proc_terminate($p);
$r = mistral_anfrage('test-schluessel-0123456789abcdef', 'sys', [['role' => 'user', 'content' => 'kaputt']], 10, null, ['mistral_url' => $attr_url]);
pruefe('Fehlermeldung fürs Protokoll enthält keinen Text aus der Antwort', !$r['ok'] && str_contains($r['fehler'], '500') && !str_contains($r['fehler'], 'GEHEIMTEXT'), $r['fehler'] ?? '');
pruefe('fremde Adresse in mistral_url wird ignoriert', mistral_ziel(['mistral_url' => 'https://example.com/v1', 'mistral_eu' => true]) === MISTRAL_URL_EU);
pruefe('Attrappe auf diesem Rechner ist erlaubt', mistral_ziel(['mistral_url' => $attr_url]) === $attr_url);
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => true, 'mistral_url' => $attr_url, 'herkunft_tageslimit_eur' => 0]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p, $url] = server($o);
anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]);
$zj = json_decode(file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('EU-Endpunkt: Kosten mal 1,1', abs($zj['tag']['eur'] - $soll * 1.1) < 0.001, (string)$zj['tag']['eur']);
proc_terminate($p);

echo "Begrenzung je Absender\n";
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => $attr_url, 'herkunft_tageslimit_eur' => 1]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p, $url] = server($o);
[$s] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'x']]]);
pruefe('erste Anfrage geht (kostet 2,55 €, über dem Absender-Limit von 1 €)', $s === 200, "Status $s");
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'y']]]);
pruefe('zweite Anfrage derselben Herkunft gesperrt (429 herkunft)', $s === 429 && ($d['fehler'] ?? '') === 'herkunft', "Status $s");
proc_terminate($p);
$o = kopie_mit(['herkunft_je_minute' => 2]); [$p, $url] = server($o);
// Drei Anfragen müssen in dieselbe Minute fallen: kurz vor dem Minutenwechsel erst die neue Minute abwarten.
if ((int) date('s') >= 50) { sleep(61 - (int) date('s')); }
anfrage($url, $start('a')); anfrage($url, $start('b'));
[$s, $d] = anfrage($url, $start('c'));
pruefe('dritte Anfrage in derselben Minute gesperrt (429 herkunft_minute)', $s === 429 && ($d['fehler'] ?? '') === 'herkunft_minute', "Status $s");
proc_terminate($p);
proc_terminate($pa);
