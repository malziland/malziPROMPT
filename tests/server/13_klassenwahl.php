<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 13

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Klassenwahl (Entscheidung klassenwahl-und-lehrplan): Pflicht, erster Schritt, nur Antippen ----------
echo "Klassenwahl\n";
pruefe('Klassenwahl: Schulen in der festen Reihenfolge, angebotene Klassen je Schule (alle, Entscheidung klassenwahl-und-lehrplan)',
    array_map(fn($k) => "$k:" . implode(',', klassen_der_schule($k)), array_keys(KLASSENWAHL))
    === ['Volksschule:1,2,3,4', 'Mittelschule:1,2,3,4', 'Poly:0', 'Berufsschule:1,2,3,4', 'Fachschule:1,2,3,4', 'AHS:1,2,3,4,5,6,7,8', 'HLW:1,2,3,4,5', 'HAK:1,2,3,4,5', 'HTL:1,2,3,4,5', 'BAfEP:1,2,3,4,5', 'Land- und Forstwirtschaft:1,2,3,4,5']);
// jede Kombination: gespeicherter Wert, Schulstufe aus klasse_satz(), Satz im fertigen Prompt, fester Satz im Feinschliff, Baustein-Konzept
$plus = ['Volksschule' => 0, 'Mittelschule' => 4, 'AHS' => 4, 'Fachschule' => 8, 'HLW' => 8, 'HAK' => 8, 'HTL' => 8, 'Berufsschule' => 9, 'BAfEP' => 8, 'Land- und Forstwirtschaft' => 8];
$kombi_fehler = []; $kombi_n = 0;
foreach (KLASSENWAHL as $schule => [$anzahl, $form]) {
    foreach (klassen_der_schule($schule) as $k) {
        $kombi_n++;
        $wert = klassenwahl_wert($schule, $k);
        [$wert_soll, $satz_soll] = $anzahl === 0 ? ['Polytechnische Schule', 'Ich gehe in Österreich in die 9. Schulstufe (Polytechnische Schule).']
            : ["$k. Klasse $form", 'Ich gehe in Österreich in die ' . ($k + $plus[$schule]) . ". Schulstufe ($k. Klasse $form)."];
        $wk = ['aufgabe' => 'Erstell mir ein Übungsblatt.', 'wozu' => 'Ich lerne damit für den Test.', 'form' => 'Lösungen am Ende.', 'klasse' => (string)$wert,
            'hintergrund_satz' => 'Es geht um Mathe.', 'inhalte' => ['Brüche'], 'eigener_text' => '', 'passt_wenn' => ['Es sind 10 Aufgaben'], 'beispiel' => ''];
        $pk = prompt_bauen($wk);
        if ($wert !== $wert_soll || klasse_satz((string)$wert) !== $satz_soll || !str_contains($pk, "\n\nHINTERGRUND: $satz_soll Es geht um Mathe.")
            || bau_pruefen($wk) !== null || konzept_maengel($pk) !== [] || !in_array($satz_soll, feinschliff_fest(feinschliff_roh($wk)['hintergrund']), true)) {
            $kombi_fehler[] = "$schule $k: " . var_export($wert, true) . ' -> ' . klasse_satz((string)$wert);
        }
    }
}
pruefe("Klassenwahl: alle $kombi_n Kombinationen ergeben die richtige Schulstufe, den Satz im Prompt und einen festen Satz im Feinschliff",
    $kombi_n === 50 && $kombi_fehler === [], implode('; ', $kombi_fehler));
pruefe('Klassenwahl: Klassen, die es nicht gibt, haben keinen Wert', klassenwahl_wert('AHS', 9) === null && klassenwahl_wert('HAK', 6) === null && klassenwahl_wert('Volksschule', 0) === null
    && klassenwahl_wert('Poly', 1) === null && klassenwahl_wert('Gymnasium', 1) === null && klassenwahl_wert('AHS', 8) === '8. Klasse AHS');
pruefe('Klassenwahl: feste Frage ohne Vorschläge, Frage enthält das betonte Wort', klasse_frage() === ['frage' => KLASSE_FRAGE, 'betont' => KLASSE_BETONT, 'warum' => KLASSE_WARUM, 'empfohlen' => false, 'vorschlaege' => []]
    && str_contains(KLASSE_FRAGE, KLASSE_BETONT));
// Antippen im Nachbau (tests/lauf.php): „Schule, Zahl.“ oder „Poly“; alles andere ist eigene Eingabe
pruefe('Nachbau Antippen: „AHS, 6.“, „hak, 2“, „Poly“ gewählt; „AHS, 9.“, „Poly, 1.“, „6. klasse ahs“, „Gym, 2.“ nicht',
    klassenwahl_antippen('AHS, 6.') === ['wert' => '6. Klasse AHS', 'zeig' => '6. Klasse AHS'] && klassenwahl_antippen('hak, 2')['wert'] === '2. Klasse HAK'
    && klassenwahl_antippen('Poly')['wert'] === 'Polytechnische Schule' && klassenwahl_antippen('AHS, 9.') === null && klassenwahl_antippen('Poly, 1.') === null
    && klassenwahl_antippen('6. klasse ahs') === null && klassenwahl_antippen('Gym, 2.') === null
    && klassenwahl_antippen('Land- und Forstwirtschaft, 2.')['wert'] === '2. Klasse land- und forstwirtschaftliche Schule' && klassenwahl_antippen('BAfEP, 5.')['wert'] === '5. Klasse BAfEP');
pruefe('Klasse ist Pflicht und nur ein Wert der Klassenwahl: frei getippte Klassen, Leeres und Nicht-Texte gelten nicht',
    klasse_gueltig('2. Klasse HTL') && klasse_gueltig('Polytechnische Schule') && !klasse_gueltig('') && !klasse_gueltig(null) && !klasse_gueltig(['2. Klasse HTL'])
    && !klasse_gueltig('2. klasse htl') && !klasse_gueltig('3 hak') && !klasse_gueltig('9. Klasse AHS') && !function_exists('deuten_klasse_text') && !defined('SATZ_KLASSE_FRAGEN'));
// KI: Anfrage 1 ohne Klassen-Vorschläge, Prüfungen und Nachfrage ohne Klasse
$vk1 = start_schema();
pruefe('Antwortformat Anfrage 1: kein Feld klasse, weder in required noch in properties', !in_array('klasse', $vk1['required'], true) && !isset($vk1['properties']['klasse'])
    && $vk1['required'] === array_keys($vk1['properties']));
$sp = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
pruefe('System-Prompt: keine Klassen-Vorschläge mehr verlangt', !preg_match('/^- klasse:/mu', $sp) && str_contains($sp, 'VIER ANFRAGEN'));
$schein1 = json_decode((string)(function () { laden(SCHEINLISTE); return schein_anfrage([['role' => 'user', 'content' => 'x']], start_schema())['antwort']['content'][0]['text']; })(), true);
pruefe('Schein-KI: Anfrage 1 hat genau die Felder des Antwortformats', array_keys($schein1) === start_schema()['required'] && antwort_pruefen($schein1, start_schema()) === null);
$mit_klasse = $schein1 + ['klasse' => ['frage' => 'K?', 'betont' => 'K', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => [['knopf' => '9. Klasse AHS', 'satz' => '9. Klasse AHS']]]];
pruefe('Absichern, Mängel und Nachfrage beachten ein Feld klasse nicht mehr', antwort_maengel($mit_klasse, start_schema(), 'präsentation') === antwort_maengel($schein1, start_schema(), 'präsentation')
    && antwort_absichern($mit_klasse, start_schema(), 'präsentation')['klasse'] === $mit_klasse['klasse'] && !function_exists('klasse_gibt_es'));
// Seite: Klassenwahl aus lib/regeln/, wie Entwurf 5
preg_match('/SCHULEN=(\[\[.*?\]\]);/u', $seite, $sm);
pruefe('Seite: Schulen aus lib/regeln/ eingesetzt, je Schule genau die angebotenen Klassen (klassen_der_schule())', json_decode($sm[1] ?? 'null', true)
    === array_map(fn($k, $v) => [$k, $v[0] === 0 ? [] : klassen_der_schule($k), $v[1]], array_keys(KLASSENWAHL), KLASSENWAHL), $sm[1] ?? 'SCHULEN fehlt');
pruefe('Seite: feste Frage, echte Knöpfe mit aria-pressed, Klassen erst nach der Schule, kein Matura-Satz', str_contains($seite, 'frage:' . json_encode(KLASSE_FRAGE) . ',betont:' . json_encode(KLASSE_BETONT) . ',warum:' . json_encode(KLASSE_WARUM))
    && str_contains($seite, '<button type="button" class="chip" data-schule="${i}" aria-pressed="false">') && str_contains($seite, '<div id="klassen"></div>')
    && str_contains($seite, ".chip.an{") && str_contains($seite, ".zahl.an{") && !str_contains($seite, 'Matura'));
// Server: ohne gültige Klasse keine KI-Anfrage; die Klasse steckt im Siegel und muss im Bau dieselbe sein
$o = kopie_mit([]); [$p12, $url] = server($o);
$kh = klassenwahl_wert('HAK', 2);
$i12 = [['role' => 'user', 'content' => 'präsentation englisch']];
$abgelehnt = [];
foreach (['ohne' => null, 'leer' => '', 'frei getippt' => '2. klasse hak', 'gibt es nicht' => '6. Klasse HAK', 'kein Text' => [2, 'HAK']] as $fall => $kw) {
    [$s] = anfrage($url, ['nachrichten' => $i12, 'klasse' => $kw]);
    if ($s !== 400) $abgelehnt[] = "$fall: $s";
}
pruefe('Server: Anfrage ohne gültige Klasse wird abgelehnt (400), auch frei getippte und erfundene', $abgelehnt === [], implode('; ', $abgelehnt));
[$s, $d1] = anfrage($url, ['nachrichten' => $i12, 'klasse' => $kh]);
$v12 = [['role' => 'user', 'content' => 'präsentation englisch'], ['role' => 'assistant', 'content' => $d1['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
[$s] = anfrage($url, ['nachrichten' => $v12, 'siegel' => [$d1['siegel']], 'klasse' => klassenwahl_wert('HAK', 3)]);
pruefe('Server: Siegel gilt nur mit derselben Klasse, eine nachträglich andere Klasse wird abgelehnt (400)', $s === 400, "Status $s");
$g12 = vier_anfragen($url, 'präsentation englisch', $kh);
$bau12 = ['aufgabe' => $g12['k']['aufgabe']['vorschlaege'][0]['satz'], 'klasse' => $kh, 'inhalte' => ['Big Ben'],
    'hintergrund_satz' => $g12['k']['hintergrund_satz'], 'eigener_text' => '', 'wozu' => $g12['k']['wozu']['vorschlaege'][0]['satz'],
    'form' => $g12['k']['form']['vorschlaege'][0]['satz'], 'passt_wenn' => [$g12['k']['passt_wenn']['vorschlaege'][1]['satz']], 'beispiel' => ''];
$n12 = fn(array $b) => [...$g12['verlauf'], ['role' => 'user', 'content' => json_encode($b, JSON_UNESCAPED_UNICODE)]];
[$s] = anfrage($url, ['nachrichten' => $n12(['klasse' => TEST_KLASSE] + $bau12), 'siegel' => $g12['siegel'], 'klasse' => $kh]);
pruefe('Server: Klasse im Bau anders als die angetippte wird abgelehnt (400)', $s === 400, "Status $s");
[$s, $d3] = anfrage($url, ['nachrichten' => $n12($bau12), 'siegel' => $g12['siegel'], 'klasse' => $kh]);
$p12t = (string)($d3['antwort']['prompt'] ?? '');
pruefe('Klassenwahl bis zum Prompt: Siegel gelten, Feinschliff behält „Ich gehe in Österreich in die 10. Schulstufe (2. Klasse HAK).“', $s === 200 && ($d3['antwort']['geschliffen'] ?? null) === true
    && str_contains($p12t, 'HINTERGRUND: Ich gehe in Österreich in die 10. Schulstufe (2. Klasse HAK).'), "Status $s $p12t");
$z = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Klassenwahl kostet keine KI-Anfrage, Abgelehntes auch nicht: zweimal Idee, AUFGABE, Antworten bis WOZU, gewählte FORM, Schluss = 6 Antworten, 2 Bauten', ($z['tag']['antworten'] ?? 0) === 6 && ($z['codes']['offen']['bauten'] ?? 0) === 2, json_encode($z));
proc_terminate($p12);
