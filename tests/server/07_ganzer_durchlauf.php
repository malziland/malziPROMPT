<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 07

declare(strict_types=1);

// ---------- Ganzer Durchlauf über den Server bis zum fertigen Prompt ----------
echo "Durchlauf bis zum fertigen Prompt (Schein-KI)\n";
$o = kopie_mit([]); [$p8, $url] = server($o);
[$s, $d1] = anfrage($url, $start('präsentation englisch'));
$verlauf = [['role' => 'user', 'content' => 'präsentation englisch'], ['role' => 'assistant', 'content' => $d1['inhalt']],
    ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
[$s, $d2] = anfrage($url, ['nachrichten' => $verlauf, 'siegel' => [$d1['siegel']]]);
$verlauf4 = [...$verlauf, ['role' => 'assistant', 'content' => $d2['inhalt']], ['role' => 'user', 'content' => "Gewählt:\n" . ANFRAGE3_ECKDATEN . " keine Angabe\nINHALTE: Big Ben"]];
[$s3, $d3] = anfrage($url, ['nachrichten' => $verlauf4, 'siegel' => [$d1['siegel'], $d2['siegel']]]);
$verlauf5 = [...$verlauf4, ['role' => 'assistant', 'content' => $d3['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nFORM: " . ($d3['antwort']['form']['vorschlaege'][0]['satz'] ?? '')]];
[$s4, $d4] = anfrage($url, ['nachrichten' => $verlauf5, 'siegel' => [$d1['siegel'], $d2['siegel'], $d3['siegel']]]);
pruefe('vier KI-Anfragen gehen (Idee, gewählte AUFGABE, Antworten bis WOZU, gewählte FORM)', $s === 200 && $s3 === 200 && $s4 === 200
    && isset($d2['antwort']['inhalte'], $d3['antwort']['form'], $d4['antwort']['passt_wenn']), "Status $s/$s3/$s4");
$a1 = $d1['antwort']; $a2 = $d2['antwort']; $a3 = $d3['antwort'] + $d4['antwort'];
$bau = ['aufgabe' => $a1['aufgabe']['vorschlaege'][0]['satz'], 'klasse' => klassenwahl_wert('AHS', 5), // Klassenwahl: AHS, 5. angetippt
    'inhalte' => [$a2['inhalte']['vorschlaege'][0]['satz']], 'hintergrund_satz' => $a1['hintergrund_satz'], 'eigener_text' => $a1['eigener_text'],
    'wozu' => $a2['wozu']['vorschlaege'][0]['satz'], 'form' => $a3['form']['vorschlaege'][0]['satz'],
    'passt_wenn' => [$a3['passt_wenn']['vorschlaege'][1]['satz']], 'beispiel' => ''];
[$s, $d] = anfrage($url, ['bauen' => $bau]);
$prompt = (string)($d['prompt'] ?? '');
pruefe('Server setzt den Prompt zusammen (200)', $s === 200 && $prompt !== '', "Status $s");
pruefe('fertiger Prompt ohne Lücke', prompt_luecken($prompt) === [], implode(', ', prompt_luecken($prompt)));
pruefe('im Prompt steht genau das Gewählte', str_contains($prompt, 'AUFGABE: ' . $bau['aufgabe']) && str_contains($prompt, 'Ich gehe in Österreich in die 9. Schulstufe (5. Klasse AHS).')
    && str_contains($prompt, 'Halte dich an diese Angaben: Big Ben.') && str_contains($prompt, 'PASST WENN: Alle Inhalte kommen aus meinen Stichworten.'), $prompt);
[$s] = anfrage($url, ['bauen' => ['aufgabe' => ['kein Text']] + $bau]); pruefe('Bauen mit falschem Feldtyp abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['bauen' => ['fremd' => 'x'] + $bau]); pruefe('Bauen mit fremdem Feld abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['bauen' => ['aufgabe' => ''] + $bau]); pruefe('Bauen ohne AUFGABE abgelehnt (400)', $s === 400, "Status $s");
$z = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Bauen kostet nichts und zählt keine KI-Antwort', ($z['tag']['antworten'] ?? 0) === 4, json_encode($z));
// Schluss als fünfte Anfrage: neun Nachrichten, die letzte trägt die gewählten Teile (Entscheidungen ablauf, fragen G7)
$verlauf6 = [...$verlauf5, ['role' => 'assistant', 'content' => $d4['inhalt']]];
$siegel3 = [$d1['siegel'], $d2['siegel'], $d3['siegel'], $d4['siegel']];
[$s, $d] = anfrage($url, ['nachrichten' => [...$verlauf6, ['role' => 'user', 'content' => json_encode($bau, JSON_UNESCAPED_UNICODE)]], 'siegel' => $siegel3]);
$pf = (string)($d['antwort']['prompt'] ?? '');
pruefe('Feinschliff liefert einen geprüften Prompt (200)', $s === 200 && ($d['antwort']['geschliffen'] ?? null) === true && prompt_luecken($pf) === [], "Status $s " . json_encode($d, JSON_UNESCAPED_UNICODE));
pruefe('Feinschliff: Prompt mit festen Sätzen', erst_fragen_ok($pf) && str_contains($pf, FIXSATZ_PRUEFEN), $pf);
[$s] = anfrage($url, ['nachrichten' => [...$verlauf6, ['role' => 'user', 'content' => json_encode(['fremd' => 'x'] + $bau)]], 'siegel' => $siegel3]);
pruefe('Feinschliff mit fremdem Feld abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['nachrichten' => [...$verlauf6, ['role' => 'user', 'content' => 'kein json']], 'siegel' => $siegel3]);
pruefe('Feinschliff ohne JSON abgelehnt (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['nachrichten' => [...$verlauf6, ['role' => 'user', 'content' => json_encode($bau)]], 'siegel' => [$d1['siegel'], $d2['siegel'], $d3['siegel'], 'falsch']]);
pruefe('Feinschliff mit falschem Siegel abgelehnt (400)', $s === 400, "Status $s");
$z = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Feinschliff zählt als fünfte KI-Antwort, kein neuer Bau', ($z['tag']['antworten'] ?? 0) === 5 && ($z['codes']['offen']['bauten'] ?? 0) === 1, json_encode($z));
proc_terminate($p8);
