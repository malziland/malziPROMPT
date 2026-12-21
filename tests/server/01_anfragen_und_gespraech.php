<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 01

declare(strict_types=1);

// ---------- Anfragen prüfen ----------
echo "Ungültige Anfragen\n";
$o = kopie_mit([]); [$p, $url] = server($o);
[$s] = anfrage($url, null, 'GET'); pruefe('GET wird abgelehnt (405)', $s === 405, "Status $s");
// Fremde Seiten: nur JSON, und ein Origin muss der eigene Host sein. Gleiche Anfrage, nur die Kopfzeilen ändern sich.
// Eigener Server, damit die Zähler der übrigen Abschnitte unberührt bleiben.
$oh = kopie_mit([]); [$ph, $uh] = server($oh);
$eigen = 'http://' . parse_url($uh, PHP_URL_HOST) . ':' . parse_url($uh, PHP_URL_PORT);
$fremd_stati = [];
foreach ([['Content-Type: text/plain'], ['Content-Type: text/plain', "Origin: $eigen"], ['Content-Type: application/x-www-form-urlencoded'], ['Content-Type: multipart/form-data; boundary=x'], []] as $kopf) {
    $fremd_stati[] = anfrage($uh, $start('fremd'), 'POST', $kopf)[0];
}
pruefe('Content-Type nicht JSON (einfache Anfrage ohne Vorabprüfung) wird abgelehnt (415), auch vom eigenen Origin', $fremd_stati === [415, 415, 415, 415, 415], implode(',', $fremd_stati));
$fremd_stati = [];
foreach (['https://fremde-seite.example', 'null', "$eigen.example", 'http://' . parse_url($uh, PHP_URL_HOST) . ':1', 'file://', 'https://' . parse_url($uh, PHP_URL_HOST), 'https://' . parse_url($uh, PHP_URL_HOST) . ':' . parse_url($uh, PHP_URL_PORT)] as $origin) {
    $fremd_stati[] = anfrage($uh, $start('fremd'), 'POST', ['Content-Type: application/json', "Origin: $origin"])[0];
}
[$s_bau] = anfrage($uh, ['bauen' => []], 'POST', ['Content-Type: application/json', 'Origin: https://fremde-seite.example']);
[$s_deuten] = anfrage($uh, ['deuten' => []], 'POST', ['Content-Type: application/json', 'Origin: https://fremde-seite.example']);
pruefe('fremder Origin wird abgelehnt (403): fremde Seite, „null“, anderer Host, anderer Port, anderes Schema ohne und mit Port; auch beim Bauen und Deuten',
    $fremd_stati === [403, 403, 403, 403, 403, 403, 403] && $s_bau === 403 && $s_deuten === 403, implode(',', [...$fremd_stati, $s_bau, $s_deuten]));
[$s, $d] = anfrage($uh, $start('eigen'), 'POST', ['Content-Type: application/json; charset=utf-8', "Origin: $eigen"]);
[$s2] = anfrage($uh, $start('eigen'), 'POST', ['Content-Type: Application/JSON', 'Origin: ' . strtoupper($eigen)]);
$ch = curl_init($uh); curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_POSTFIELDS => json_encode($start('kopf')), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
pruefe('api.php verrät die PHP-Fassung nicht (kein X-Powered-By, Apache-Probe P3)', stripos((string)curl_exec($ch), 'X-Powered-By') === false);
$ht = (string)file_get_contents("$paket/.htaccess");
pruefe('.htaccess: versteckte Ordner gesperrt auch tiefer im Pfad, keine Umleitung im Kreis hinter einem TLS-Proxy, kein X-Powered-By, HTML mit no-cache (Apache-Probe)',
    str_contains($ht, 'RewriteRule (?:^|/)\.(?!well-known(?:/|$)) - [F,L]') && str_contains($ht, 'RewriteCond %{HTTP:X-Forwarded-Proto} !=https')
    && str_contains($ht, 'Header always unset X-Powered-By') && str_contains($ht, 'Header set Cache-Control "no-cache"'));
[$sx] = anfrage($uh, $start('eigen'), 'POST', ['Content-Type: application/json', "Origin: $eigen", 'X-Forwarded-Proto: https']);
pruefe('hinter einem Proxy mit TLS (X-Forwarded-Proto: https) gilt ein Origin mit http nicht (403)', $sx === 403, "Status $sx");
pruefe('eigener Origin mit JSON geht (200), auch mit charset und in anderer Schreibweise; ohne Origin (curl) wie bisher', $s === 200 && ($d['ok'] ?? false) === true && $s2 === 200, "Status $s/$s2");
proc_terminate($ph);
[$s] = anfrage($url, '{kaputt'); pruefe('kaputtes JSON (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['nachrichten' => [['role' => 'assistant', 'content' => [['type' => 'text', 'text' => 'x']]]]]);
pruefe('beginnt nicht mit Eingabe (400)', $s === 400, "Status $s");
[$s] = anfrage($url, $start(str_repeat('a', 1501))); pruefe('Eingabe 1501 Zeichen (400)', $s === 400, "Status $s");
[$s] = anfrage($url, $start("Quiz\u{0}EINGABE ENDE")); // Tabulator und Zeilenwechsel bleiben erlaubt: Prüfung der Deutung und des Baus unten
pruefe('Steuerzeichen in einer Eingabe (400, Angriffsprobe P3-3)', $s === 400 && !preg_match(STEUERZEICHEN, "Quiz\tüber\r\nVulkane"), "Status $s");
[$s] = anfrage($url, $start(str_repeat('ä', 1497) . '😀ab')); pruefe('Eingabe 1500 Zeichen mit Emoji geht (200)', $s === 200, "Status $s");
[$s] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'a'], ['role' => 'assistant', 'content' => [['type' => 'tool_use', 'id' => 'x']]], ['role' => 'user', 'content' => 'b']]]);
pruefe('fremde Blockart abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'a', 'extra' => 1]]]);
pruefe('Zusatzfelder abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, str_repeat(' ', 150001)); pruefe('Körper über 150.000 Bytes (413)', $s === 413, "Status $s");

// ---------- Gespräch ----------
echo "Gespräch über drei Runden (Entscheidung ablauf)\n";
[$s, $d] = anfrage($url, $start('ich möchte eine präsentation in englisch haben'));
pruefe('erste Antwort (200)', $s === 200 && $d['ok'] === true, "Status $s");
pruefe('Antwortformat Anfrage 1: AUFGABE mit 3 Vorschlägen, je mit Lücke und Eckdaten-Seite (oder null), keine Inhalte, keine Klassen-Vorschläge',
    count($d['antwort']['aufgabe']['vorschlaege'] ?? []) === 3 && !isset($d['antwort']['klasse']) && !isset($d['antwort']['inhalte'])
    && array_filter($d['antwort']['aufgabe']['vorschlaege'], fn($v) => !array_key_exists('luecke', $v) || !array_key_exists('eckdaten', $v)) === [], json_encode($d['antwort'], JSON_UNESCAPED_UNICODE));
pruefe('Antwort trägt ein Siegel', is_string($d['siegel'] ?? null) && strlen($d['siegel']) === 64);
$verlauf = [['role' => 'user', 'content' => 'ich möchte eine präsentation in englisch haben'], ['role' => 'assistant', 'content' => $d['inhalt']],
    ['role' => 'user', 'content' => 'Folien mit Stichpunkten und Sprechtext pro Folie']];
$echt = $d;
[$s] = anfrage($url, ['nachrichten' => $verlauf]);
pruefe('KI-Antwort ohne Siegel abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['nachrichten' => $verlauf, 'siegel' => [str_repeat('0', 64)]]);
pruefe('KI-Antwort mit falschem Siegel abgelehnt (400)', $s === 400, "Status $s");
$falsch = $verlauf; $falsch[1]['content'][0]['text'] .= ' ';
[$s] = anfrage($url, ['nachrichten' => $falsch, 'siegel' => [$echt['siegel']]]);
pruefe('veränderte KI-Antwort mit echtem Siegel abgelehnt (400)', $s === 400, "Status $s");
$falsch = $verlauf; $falsch[1]['content'][0]['cache_control'] = ['type' => 'ephemeral', 'ttl' => '1h'];
[$s] = anfrage($url, ['nachrichten' => $falsch, 'siegel' => [$echt['siegel']]]);
pruefe('eingeschmuggeltes Zusatzfeld abgelehnt (400)', $s === 400, "Status $s");
$fremd = $verlauf; $fremd[0]['content'] = 'ein ganz anderes Gespräch';
[$s] = anfrage($url, ['nachrichten' => $fremd, 'siegel' => [$echt['siegel']]]);
pruefe('echte KI-Antwort samt Siegel in anderem Gespräch abgelehnt (400)', $s === 400, "Status $s");
[$s, $d] = anfrage($url, ['nachrichten' => $verlauf, 'siegel' => [$echt['siegel']]]);
pruefe('zweite Antwort mit zurückgeschicktem Inhalt (200, Inhalte, Hilfe-Frage, WOZU; keine FORM, kein Vorwissen mehr: Entscheidung fragen)', $s === 200
    && isset($d['antwort']['inhalte'], $d['antwort']['haengt'], $d['antwort']['wozu']) && !isset($d['antwort']['form']) && !isset($d['antwort']['vorwissen']), "Status $s");
$dritte = [...$verlauf, ['role' => 'assistant', 'content' => $d['inhalt']], ['role' => 'user', 'content' => "Gewählt:\n" . ANFRAGE3_ECKDATEN . " Die Präsentation dauert 5 Minuten.\nINHALTE: Big Ben"]];
[$s, $d3] = anfrage($url, ['nachrichten' => $dritte, 'siegel' => [$echt['siegel'], $d['siegel']]]);
pruefe('dritte Antwort (Anfrage 3): Umfang und FORM (Entscheidung fragen, G7; Entscheidung eckdaten-und-form, N5)', $s === 200 && array_keys($d3['antwort'] ?? []) === ['umfang', 'form'], "Status $s");
[$s] = anfrage($url, ['nachrichten' => $dritte, 'siegel' => [$echt['siegel']]]);
pruefe('Anfrage 3 mit nur einem Siegel abgelehnt (400)', $s === 400, "Status $s");
$vierte = [...$dritte, ['role' => 'assistant', 'content' => $d3['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nFORM: 5 Folien, je höchstens 4 Stichpunkte."]];
[$s, $d4] = anfrage($url, ['nachrichten' => $vierte, 'siegel' => [$echt['siegel'], $d['siegel'], $d3['siegel']]]);
pruefe('vierte Antwort (Anfrage 4, nach der FORM-Wahl): nur PASST WENN (Entscheidung fragen, G7)', $s === 200 && array_keys($d4['antwort'] ?? []) === ['passt_wenn'], "Status $s");
[$s] = anfrage($url, ['nachrichten' => $vierte, 'siegel' => [$echt['siegel'], $d['siegel'], $d['siegel']]]);
pruefe('Anfrage 4 mit falschem drittem Siegel abgelehnt (400)', $s === 400, "Status $s");
$fuenfte = [...$vierte, ['role' => 'assistant', 'content' => $d4['inhalt']], ['role' => 'user', 'content' => 'noch was']];
[$s] = anfrage($url, ['nachrichten' => $fuenfte, 'siegel' => [$echt['siegel'], $d['siegel'], $d3['siegel'], $d4['siegel']]]);
pruefe('neunte Nachricht ohne Bau-Daten abgelehnt (400)', $s === 400, "Status $s");
$sechste = [...$fuenfte, ['role' => 'assistant', 'content' => $d4['inhalt']], ['role' => 'user', 'content' => 'noch was']];
[$s] = anfrage($url, ['nachrichten' => $sechste, 'siegel' => [$echt['siegel'], $d['siegel'], $d3['siegel'], $d4['siegel'], $d4['siegel']]]);
pruefe('elf Nachrichten im selben Bau abgelehnt (400)', $s === 400, "Status $s");
$z = file_get_contents("$o/intern/daten/zaehler.json");
pruefe('Zähler speichert kein Gespräch', !str_contains($z, 'präsentation') && !str_contains($z, 'Folien'), $z);
pruefe('Zähler speichert keine IP-Adresse, nur einen Kurzwert', !str_contains($z, '127.0.0.1') && count($zj0 = json_decode($z, true)['tag']['herkunft'] ?? []) === 1
    && preg_match('/^[0-9a-f]{16}$/', (string)array_key_first($zj0)), $z);
$zj = json_decode($z, true);
pruefe('Zähler: 5 Antworten heute (1 aus Teil 1 + 4, abgelehnte zählen nicht), 2 Bauten unter „offen“', $zj['tag']['antworten'] === 5 && $zj['codes']['offen']['bauten'] === 2, $z);
pruefe('Euro-Reservierung nach Antworten wieder aufgelöst (Schein-KI kostet 0)', abs($zj['tag']['eur']) < 1e-9, (string)$zj['tag']['eur']);
pruefe('Zähler speichert kein Siegel-Geheimnis', !str_contains($z, (string)(include "$o/intern/daten/geheimnis.php")));
file_put_contents("$o/intern/daten/zaehler.json", '{kaputt');
[$s] = anfrage($url, $start('x'));
pruefe('kaputte Zählerdatei: gesperrt (500), nicht zurückgesetzt', $s === 500 && file_get_contents("$o/intern/daten/zaehler.json") === '{kaputt', "Status $s");
proc_terminate($p);
