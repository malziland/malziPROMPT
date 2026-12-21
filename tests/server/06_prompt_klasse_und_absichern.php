<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 06

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/texte.php';

foreach (['4. Klasse Mittelschule' => 8, '6. Klasse AHS' => 10, '2. Klasse HAK' => 10, '1. Klasse HTL' => 9, '3. Klasse Berufsschule' => 12] as $k => $stufe) {
    pruefe("Schulstufe: $k ergibt $stufe", klasse_satz($k) === "Ich gehe in Österreich in die $stufe. Schulstufe ($k).", klasse_satz($k));
}
pruefe('Polytechnische Schule ist die 9. Schulstufe', klasse_satz('Polytechnische Schule') === 'Ich gehe in Österreich in die 9. Schulstufe (Polytechnische Schule).', klasse_satz('Polytechnische Schule'));
pruefe('freie Klassentexte ergeben keinen Klassensatz (nur Werte der Klassenwahl, Entscheidung klassenwahl-und-lehrplan)', klasse_satz('6. klasse ahs') === '' && klasse_satz('3 Klasse BHS') === ''
    && klasse_satz('2. lj') === '' && klasse_satz('6. Klasse AHS.') === '' && klasse_satz('meine schwester 3. klasse vs') === '' && klasse_satz('') === ''
    && klasse_gueltig('6. Klasse AHS') && !klasse_gueltig('9. Klasse AHS') && !klasse_gueltig(null) && !klasse_gueltig(6));
pruefe('eigene Inhalte behalten ihre Schreibweise, auch Code-Namen; Einträge mit Komma trennt der Strichpunkt (Gesamtprüfung A2, A15, C16)',
    str_contains(prompt_bauen(['aufgabe' => 'x', 'wozu' => 'x', 'form' => 'x', 'inhalte' => ['london']]), 'Halte dich an diese Angaben: london.')
    && str_contains(prompt_bauen(['aufgabe' => 'x', 'wozu' => 'x', 'form' => 'x', 'inhalte' => ['range() mit Start, Stopp und Schrittweite', 'print()']]), 'Halte dich an diese Angaben: range() mit Start, Stopp und Schrittweite; print().')
    && angabe_verweis('siehe Angabe') && angabe_verweis('laut Arbeitsblatt') && !angabe_verweis('Angabe zur Bruchrechnung'));
$probe = ['hinweis' => '', 'wozu' => ['frage' => 'Wofür?', 'betont' => 'Wofür', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => [
    ['knopf' => 'Lernplan für eine Woche', 'satz' => 'Erstell mir einen Lernplan für eine Woche mit täglichen Zielen.'],
    ['knopf' => 'Ich lerne damit für den **Test**', 'satz' => 'Ich lerne damit für den Test.'],
    ['knopf' => 'Für mein Referat', 'satz' => 'Ich brauche es für mein Referat über London.']]],
  'form' => ['frage' => 'Wie?', 'betont' => 'Wie', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => [['knopf' => 'a', 'satz' => 'a'], ['knopf' => 'b', 'satz' => 'b'], ['knopf' => 'c', 'satz' => 'c']]],
  'passt_wenn' => ['frage' => 'Woran?', 'betont' => 'Woran', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => [
    ['knopf' => 'Ist gut verständlich', 'satz' => 'Es ist gut verständlich.'], ['knopf' => 'Höchstens 5 Stichpunkte', 'satz' => 'Höchstens 5 Stichpunkte.'], ['knopf' => 'Genau 10 Aufgaben', 'satz' => 'Genau 10 Aufgaben.']]]];
$probe = antwort_glaetten($probe);
// Anfragen 2 bis 4 zusammen (Entscheidungen ablauf, fragen): WOZU aus Anfrage 2, FORM aus Anfrage 3, PASST WENN aus Anfrage 4
$schema23 = ['type' => 'object', 'properties' => rest_schema()['properties'] + form_schema()['properties'] + passt_schema()['properties'],
    'required' => array_values(array_unique([...rest_schema()['required'], 'form', 'passt_wenn']))];
pruefe('Sternchen werden entfernt', $probe['wozu']['vorschlaege'][1]['knopf'] === 'Ich lerne damit für den Test');
$mg = antwort_maengel($probe, $schema23, 'referat über london, 10 aufgaben');
pruefe('satz mit mehr als knopf erkannt, Wörter aus der Idee erlaubt', count(array_filter($mg, fn($x) => str_contains($x, 'satz mehr'))) === 1 && str_contains(implode(' ', $mg), 'wozu 1'), implode(' | ', $mg));
pruefe('„vollständig“ gilt als weich', preg_match('/' . MUSTER_WEICH . '/iu', 'Die Lösungen sind vollständig') === 1);
pruefe('weiches PASST WENN erkannt', count(array_filter($mg, fn($x) => str_contains($x, 'passt_wenn 1: nicht'))) === 1, implode(' | ', $mg));
$probe = antwort_absichern($probe, $schema23, 'referat über london, genau 10 aufgaben, höchstens 5 stichpunkte'); // Grenzwörter mit Vorlage (Entscheidung eckdaten-und-form)
pruefe('abgesichert: im Prompt steht nur, was auf dem Knopf stand', $probe['wozu']['vorschlaege'][0]['satz'] === 'Lernplan für eine Woche'
    && $probe['wozu']['vorschlaege'][2]['satz'] === 'Ich brauche es für mein Referat über London.');
pruefe('weiches PASST WENN fällt weg', count($probe['passt_wenn']['vorschlaege']) === 2 && $probe['passt_wenn']['vorschlaege'][0]['knopf'] === 'Höchstens 5 Stichpunkte');
foreach (['egal', 'Keine Ahnung', 'weiß nicht', 'weiss ich nicht'] as $e) { pruefe("„{$e}“ gilt als egal", preg_match('/' . MUSTER_EGAL . '/iu', $e) === 1); }
foreach (['mach einfach fertig', 'reicht'] as $e) { pruefe("„{$e}“ gilt als fertig", preg_match('/' . MUSTER_FERTIG . '/iu', $e) === 1); }
pruefe('„ich schick dir ein foto von der buchseite“ gilt als Foto', preg_match('/' . MUSTER_FOTO . '/iu', 'ich schick dir ein foto von der buchseite') === 1);
foreach (['jklö', 'asdfghjk', 'lol', 'xD', '???'] as $e) { pruefe("„{$e}“ gilt als Salat", preg_match('/' . MUSTER_SALAT . '/iu', $e) === 1); }
foreach (['wetter', 'Tee', 'Erster Weltkrieg'] as $e) { pruefe("„{$e}“ gilt nicht als Salat", preg_match('/' . MUSTER_SALAT . '/iu', $e) === 0); }
pruefe('„Bildung und Erziehung“ gilt nicht als Foto', preg_match('/' . MUSTER_FOTO . '/iu', 'Bildung und Erziehung') === 0);
foreach (['Lernzettel zur Fotosynthese', 'Fotosynthese und Zellatmung', 'Fotovoltaik am Schuldach', 'Referat über Fotografie', 'Menschenbild der Aufklärung', 'Weltbild der Antike',
    'Bild von van Gogh', 'Wie man ein gutes Foto macht', 'Tiere fotografieren lernen', 'Fotos bearbeiten mit dem Handy',
    'Ich habe ein Bild gemalt und will es beschreiben', 'ich hab ein Bild von Picasso und soll es beschreiben', 'Ich habe Fotos für mein Referat über Wien',
    'Buchseite gestalten'] as $e) {
    pruefe("„{$e}“ gilt nicht als Foto", preg_match('/' . MUSTER_FOTO . '/iu', $e) === 0);
}
foreach (['Foto', 'ich hab 2 Fotos', 'ein Handyfoto vom Heft', 'Screenshot', 'hab die Seite abfotografiert', 'FOTO VOM BUCH',
    'Bild vom Arbeitsblatt', 'Screenshot von der Angabe', 'ich habe die Seite fotografiert', 'siehe Buchseite 34', 'Foto von meinem Schulbuch',
    'siehe foto', 'das steht auf dem Foto', 'Foto anbei', 'kann ich ein Foto schicken', 'Buchseite 43', 'alles auf der Buchseite 12'] as $e) {
    pruefe("„{$e}“ gilt als Foto", preg_match('/' . MUSTER_FOTO . '/iu', $e) === 1);
}
// gleiche Muster auf der Seite wie im Server
$seite = (string)@file_get_contents("$paket/index.html");
pruefe('Seite hat dieselben Muster wie lib/regeln/', str_contains($seite, 'new RegExp(' . json_encode(MUSTER_EGAL) . ",'i')")
    && str_contains($seite, 'new RegExp(' . json_encode(MUSTER_FOTO) . ",'i')") && str_contains($seite, 'new RegExp(' . json_encode(MUSTER_SALAT) . ",'iu')"));
// Kein Muster der Seite darf an langen Aufzählungen hängen bleiben: Die Laufzeit muss mit der Länge wachsen, nicht mit der Zahl der
// Möglichkeiten. Gemessen mit node, derselben Maschine wie in Chrome, an den gebauten Mustern und nummernText()
if (trim((string)shell_exec('command -v node')) !== '' && preg_match('~const MUSTER=\{.*?\};~s', $seite, $mz) && preg_match('~// <nummern>.*?// </nummern>~s', $seite, $nz)) {
    $zaehe = ['1914, 1918, 1933, 1938, 1945, 1955, 1989 wichtige Ereignisse', implode(', ', range(1900, 1999)) . ' Ende', str_repeat('1 und 2, ', 80) . 'Ende',
        str_repeat('ein Foto ', 80) . 'malen', str_repeat('ich hab ', 80) . 'Ende', str_repeat('a', 790) . ' 1', str_repeat('Foto vom ein 12 ', 45) . 'x', str_repeat('12 - 3 bis ', 70) . 'Ende',
        str_repeat(' ', 790) . 'x', str_repeat('... 1 ', 130) . 'x'];
    $js_datei = sys_get_temp_dir() . '/pb-muster-' . getmypid() . '.js';
    file_put_contents($js_datei, $mz[0] . "\n" . $nz[0] . "\nlet max=0,wo='';for(const t of " . json_encode($zaehe) . "){for(const [n,f] of [...Object.keys(MUSTER).filter(k=>MUSTER[k].test).map(k=>[k,()=>MUSTER[k].test(t)]),['nummernText',()=>nummernText(t)]]){"
        . "const a=process.hrtime.bigint();f();const ms=Number(process.hrtime.bigint()-a)/1e6;if(ms>max){max=ms;wo=n+' '+t.slice(0,40)}}}console.log(JSON.stringify([max,wo]));");
    $aus = json_decode(trim((string)shell_exec('perl -e ' . escapeshellarg('alarm 60; exec @ARGV') . ' node ' . escapeshellarg($js_datei) . ' 2>&1')), true);
    unlink($js_datei);
    pruefe('Seite (gebaut, mit node): kein Muster braucht für einen Text voller Zahlen oder Wiederholungen länger als eine halbe Sekunde', is_array($aus) && $aus[0] < 500, json_encode($aus, JSON_UNESCAPED_UNICODE));
}

// Feinschliff: Prüfung der umformulierten Fassung
$wf = ['aufgabe' => 'erstelle mir übungen zu gleichungen mit klammern', 'wozu' => 'Ich will für den Test üben.', 'form' => '10 Aufgaben, ohne Lösungen.',
    'klasse' => '5. Klasse HAK', 'hintergrund_satz' => '', 'inhalte' => ['Klammern auflösen'], 'eigener_text' => 'meinen Rechenweg',
    'passt_wenn' => ['Es sind genau 10 Aufgaben', 'Keine Lösungen stehen dabei'], 'beispiel' => ''];
$roh = feinschliff_roh($wf);
$kx = 'mathe gleichungen klammern';
$gut = ['aufgabe' => 'Erstell mir Übungen zu Gleichungen mit Klammern.', 'wozu' => 'Ich will damit für den Test üben.',
    'hintergrund' => 'Ich gehe in Österreich in die 13. Schulstufe (5. Klasse HAK). Halte dich an diese Angaben: Klammern auflösen. Meinen Rechenweg füge ich unter diesem Prompt ein.',
    'form' => 'Gib mir 10 Aufgaben, ohne Lösungen.', 'passt_wenn' => 'Es sind genau 10 Aufgaben, und keine Lösungen stehen dabei.'];
pruefe('Feinschliff: saubere Fassung ohne Mangel', feinschliff_maengel($gut, $roh, $kx) === [], implode('; ', feinschliff_maengel($gut, $roh, $kx)));
pruefe('Feinschliff: „zehn“ statt „10“ an derselben Stelle ist in Ordnung', feinschliff_maengel(['form' => 'Gib mir zehn Aufgaben ohne Lösungen.'] + $gut, $roh, $kx) === [],
    implode('; ', feinschliff_maengel(['form' => 'Gib mir zehn Aufgaben ohne Lösungen.'] + $gut, $roh, $kx)));
$versch = feinschliff_maengel(['aufgabe' => 'Erstell mir zehn Übungen zu Gleichungen mit Klammern.', 'form' => 'Gib mir die Aufgaben ohne Lösungen.'] + $gut, $roh, $kx);
pruefe('Baustein-Konzept, Feinschliff: Zahl aus FORM in die AUFGABE verschoben ist ein harter Mangel (Runde 19 S1 8, S2 11)',
    (bool)preg_grep('/^Inhalt verschoben/u', feinschliff_hart($versch)), implode('; ', $versch));
pruefe('Feinschliff: Schulstufe muss wortgleich bleiben', (bool)preg_grep('/fester Satz/u', feinschliff_maengel(['hintergrund' => 'Ich gehe in die 5. Klasse HAK. Halte dich an diese Angaben: Klammern auflösen. Meinen Rechenweg füge ich unter diesem Prompt ein.'] + $gut, $roh, $kx)));
pruefe('„1 und 3, aber kürzer“, „-1“: Salat-Muster erkennt nur Unsinn', preg_match('/' . MUSTER_SALAT . '/iu', '-1') === 1 && preg_match('/' . MUSTER_SALAT . '/iu', '1 und 3') === 0);
pruefe('Feinschliff: Rückmeldung nennt den Teil („nur“ in FORM, Runde 5)', (bool)preg_grep('/„nur“ dazugekommen in FORM$/u', feinschliff_maengel(['form' => 'Gib mir nur 10 Aufgaben, ohne Lösungen.'] + $gut, $roh, $kx)));
pruefe('Eingabe nur in Großbuchstaben wird klein geschrieben, Abkürzungen bleiben', satz('FÜR EINE MÜNDLICHE PRÜFUNG') === 'Für eine mündliche prüfung.' && satz('HTL') === 'HTL.', satz('FÜR EINE MÜNDLICHE PRÜFUNG'));
pruefe('Seite trennt „1 - 15 fragen“ in Nummer und Text', str_contains($seite, '|aber|[-–](?=\\\\s))'));
$mix = feinschliff_mischen(['form' => 'Gib mir nur 10 Aufgaben, ohne Lösungen.'] + $gut, $roh, $kx);
pruefe('Feinschliff je Teil: Teil mit hartem Mangel kommt aus der Rohfassung, die anderen bleiben geschliffen',
    $mix !== null && $mix['form'] === $roh['form'] && $mix['aufgabe'] === $gut['aufgabe'] && $mix['passt_wenn'] === $gut['passt_wenn'], json_encode($mix, JSON_UNESCAPED_UNICODE));
pruefe('Server nimmt für den Schluss die Zuordnung (Entscheidung sieben-bausteine), nicht mehr den Feinschliff', str_contains($server_quelle, 'zuordnung_ablauf(')
    && !str_contains($server_quelle, 'feinschliff_'));
$wf_id = ['aufgabe' => 'stell mir prüfungsfragen'] + $wf;
$roh_id = feinschliff_roh($wf_id);
$m_id = feinschliff_mischen(['aufgabe' => 'Stell mir Fragen.'] + $gut, $roh_id, $kx, 'matura englisch prüfungsfragen');
pruefe('Feinschliff: Wort aus der ersten Eingabe der Person darf nicht wegfallen', $m_id !== null && $m_id['aufgabe'] === $roh_id['aufgabe'], json_encode($m_id, JSON_UNESCAPED_UNICODE));
$wf_hg = ['hintergrund_satz' => 'Meine Geschichte-Hausübung ist über den Zweiten Weltkrieg.'] + $wf;
$roh_hg = feinschliff_roh($wf_hg);
$neu_hg = ['hintergrund' => str_replace(' Meine Geschichte-Hausübung ist über den Zweiten Weltkrieg.', ' Meine Hausübung ist über den Zweiten Weltkrieg.', $roh_hg['hintergrund'])] + $gut;
pruefe('Feinschliff: ein einzelnes weggefallenes Hauptwort im HINTERGRUND (Fach) ist ein harter Mangel', feinschliff_hart(feinschliff_maengel($neu_hg, $roh_hg, $kx)) !== [], $neu_hg['hintergrund']);
$wf_vb = ['wozu' => 'Ich bereite mich auf die Schularbeit vor.'] + $wf;
$roh_vb = feinschliff_roh($wf_vb);
pruefe('Feinschliff: „bereite mich damit … vor“ ist keine neue Wertung, wenn der Rohentwurf „bereite mich … vor“ sagt',
    !preg_grep('/Wertung/u', feinschliff_maengel(['wozu' => 'Ich bereite mich damit auf die Schularbeit vor.'] + $gut, $roh_vb, $kx)));
pruefe('Feinschliff: neue Wertung („klaren“) bleibt ein Mangel', (bool)preg_grep('/Wertung/u', feinschliff_maengel(['form' => 'Gib mir 10 Aufgaben mit klaren Angaben, ohne Lösungen.'] + $gut, $roh, $kx)));
pruefe('Feinschliff je Teil: Mischung nur aus unveränderten Teilen zählt nicht als geschliffen',
    feinschliff_mischen(['aufgabe' => $roh['aufgabe'], 'form' => 'Gib mir nur 10 Aufgaben, ohne Lösungen.'] + $roh, $roh, $kx) === null);
$wf_hf = ['aufgabe' => 'kannst du mir übungen zu gleichungen mit klammern erstellen'] + $wf;
$roh_hf = feinschliff_roh($wf_hf);
pruefe('Feinschliff: weggefallenes Hilfsverb („kannst“) ist kein Mangel', !preg_grep('/fehlen/u', feinschliff_maengel($gut, $roh_hf, $kx)), implode('; ', feinschliff_maengel($gut, $roh_hf, $kx)));
pruefe('Feinschliff: zwei weggefallene Inhaltswörter bleiben ein Mangel', (bool)preg_grep('/gleichungen/u', feinschliff_maengel(['aufgabe' => 'Erstell mir Aufgaben mit Klammern.'] + $gut, $roh_hf, $kx)));
$wf_lang = ['inhalte' => ['Aufbau der Zelle', 'Unterschied Tier- und Pflanzenzelle', 'Funktionen der Zellorganellen'], 'aufgabe' => 'erstell mir ein übungsblatt zu zellen', 'eigener_text' => ''] + $wf;
$roh_lang = feinschliff_roh($wf_lang);
$gut_lang = ['aufgabe' => 'Erstell mir ein Übungsblatt zu Zellen.', 'hintergrund' => $roh_lang['hintergrund']] + $gut;
pruefe('Feinschliff: AUFGABE mit dem Thema ist in Ordnung', !preg_grep('/wiederholt/u', feinschliff_maengel($gut_lang, $roh_lang, 'bio zellen')));
pruefe('Feinschliff: AUFGABE mit der ganzen Liste der Inhalte wird verworfen (Fall 3, Runde 5)', (bool)preg_grep('/AUFGABE wiederholt/u', feinschliff_maengel(
    ['aufgabe' => 'Erstell mir ein Übungsblatt zu Zellen mit Aufgaben zu Aufbau, Unterschieden zwischen Tier- und Pflanzenzellen sowie Funktionen der Zellorganellen.'] + $gut_lang, $roh_lang, 'bio zellen')));
$wf_formell = ['form' => 'Ein formelles Anschreiben mit 10 Sätzen, ohne Lösungen.'] + $wf;
$roh_f = feinschliff_roh($wf_formell);
pruefe('Feinschliff: weggefallenes Wort aus FORM erkannt (Fall 18, Runde 6)', (bool)preg_grep('/Wörter aus dem Rohentwurf fehlen \(formelles\)/u',
    feinschliff_maengel(['form' => 'Schreib ein Anschreiben mit 10 Sätzen, ohne Lösungen.'] + $gut, $roh_f, $kx)));
pruefe('Feinschliff: „formell“ zu „formelles“ ist kein neues Wort', !preg_grep('/neue Wörter|fehlen/u',
    feinschliff_maengel(['form' => 'Schreib ein formell gehaltenes Anschreiben mit 10 Sätzen, ohne Lösungen.'] + $gut, $roh_f, $kx)));
pruefe('Feinschliff: doppelter Satz erkannt (Fall 4, Runde 6)', in_array('ein Satz steht doppelt',
    feinschliff_maengel(['hintergrund' => 'Ich gehe in Österreich in die 13. Schulstufe (5. Klasse HAK). ' . $gut['hintergrund']] + $gut, $roh, $kx), true));
pruefe('Feinschliff: „bereite mich … vor“ ist eine verbotene Zielformel (Fall 14, Runde 6)', (bool)preg_grep('/verbotene Wertung/u',
    feinschliff_maengel(['wozu' => 'Ich bereite mich damit auf den Test vor.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: „genau“ vor einer Zahl in FORM richtet der Server selbst (Fall 9, Runde 7)', feinschliff_maengel(['form' => 'Gib mir genau 10 Aufgaben, ohne Lösungen.'] + $gut, $roh, $kx) === []
    && str_contains(feinschliff_prompt($wf, ['form' => 'Gib mir genau 10 Aufgaben, ohne Lösungen.'] + $gut), 'FORM: Gib mir 10 Aufgaben, ohne Lösungen.'));
$wf_zonen = ['inhalte' => ['Tropen', 'Subtropen', 'Polare Zone', 'Gemäßigte Zone'], 'passt_wenn' => ['Es sind genau 10 Aufgaben', 'Alle Zonen kommen vor']] + $wf;
$roh_z = feinschliff_roh($wf_zonen);
pruefe('Feinschliff: „alle vier Zonen“ ist keine neue Zahl (Fall 6, Runde 7)', !preg_grep('/Zahlen|Prüfpunkt/u', feinschliff_maengel(['passt_wenn' => 'Es sind genau 10 Aufgaben, und alle vier Zonen kommen vor.', 'hintergrund' => $roh_z['hintergrund']] + $gut, $roh_z, $kx)),
    implode('; ', feinschliff_maengel(['passt_wenn' => 'Es sind genau 10 Aufgaben, und alle vier Zonen kommen vor.', 'hintergrund' => $roh_z['hintergrund']] + $gut, $roh_z, $kx)));
pruefe('Feinschliff: neuer Prüfpunkt in PASST WENN erkannt (Fall 8, Runde 8)', (bool)preg_grep('/neuer Prüfpunkt/u', feinschliff_maengel(
    ['passt_wenn' => 'Es sind genau 10 Aufgaben, und keine Lösungen stehen dabei. Der Schwierigkeitsgrad steigt kontinuierlich.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: Prüfpunkt aus PASST WENN in FORM gewandert erkannt (Fall 13, Runde 8)', (bool)preg_grep('/Prüfpunkt fehlt/u', feinschliff_maengel(
    ['form' => 'Gib mir 10 Aufgaben, ohne Lösungen, und keine Lösungen dabei.', 'passt_wenn' => 'Es sind genau 10 Aufgaben.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: Inhalte aus dem HINTERGRUND in PASST WENN sind kein neuer Prüfpunkt', !preg_grep('/neuer Prüfpunkt/u', feinschliff_maengel(
    ['passt_wenn' => 'Es sind genau 10 Aufgaben zum Klammern auflösen, und keine Lösungen stehen dabei.'] + $gut, $roh, $kx)));
$wf_kap = ['inhalte' => ['Vokabeln Kapitel 4'], 'passt_wenn' => ['Es sind genau 10 Aufgaben', 'Alle Aufgaben sind zum gewählten Thema']] + $wf;
$roh_k = feinschliff_roh($wf_kap);
pruefe('Feinschliff: Zahl aus dem HINTERGRUND darf in PASST WENN stehen (Fall 7, Runde 9)', !preg_grep('/Prüfpunkt/u', feinschliff_maengel(
    ['hintergrund' => $roh_k['hintergrund'], 'passt_wenn' => 'Es sind genau 10 Aufgaben, und alle Aufgaben sind zum gewählten Thema Vokabeln aus Kapitel 4.'] + $gut, $roh_k, $kx)),
    implode('; ', feinschliff_maengel(['hintergrund' => $roh_k['hintergrund'], 'passt_wenn' => 'Es sind genau 10 Aufgaben, und alle Aufgaben sind zum gewählten Thema Vokabeln aus Kapitel 4.'] + $gut, $roh_k, $kx)));
$schwach = ['passt_wenn' => ['vorschlaege' => [['knopf' => 'Es sind 10 Aufgaben', 'satz' => 'Es sind 10 Aufgaben.'], ['knopf' => 'Die Erklärung ist verständlich', 'satz' => 'Die Erklärung ist verständlich.']]]];
$nf = antwort_nachfrage([['role' => 'user', 'content' => 'x']], $schwach, '10 aufgaben');
pruefe('Nachfrage nennt nur die schwachen PASST-WENN-Vorschläge mit dem Wort (Runde 10)', count($nf) === 3 && str_contains($nf[2]['content'], '„Die Erklärung ist verständlich“ (Wort „verständlich“)')
    && !str_contains($nf[2]['content'], '10 Aufgaben'));
pruefe('Ohne schwachen Vorschlag bleibt die Anfrage gleich', count(antwort_nachfrage([['role' => 'user', 'content' => 'x']], ['passt_wenn' => ['vorschlaege' => [$schwach['passt_wenn']['vorschlaege'][0]]]], '10 aufgaben')) === 1);
pruefe('Feinschliff: Wiederholung in der AUFGABE ist ein weicher Mangel', feinschliff_hart(['AUFGABE wiederholt, was schon in anderen Teilen steht (a, b, c, d)', 'Wörter aus dem Rohentwurf fehlen in AUFGABE oder HINTERGRUND (x, y)']) === []
    && feinschliff_hart(['„nur“ dazugekommen in FORM']) !== []);
pruefe('Feinschliff: „Halte dich an diese Angaben:“ bleibt wortgleich (Runde 10)', (bool)preg_grep('/fester Satz fehlt \(Halte dich/u', feinschliff_maengel(
    ['hintergrund' => str_replace('Halte dich an diese Angaben:', 'Halte dich an diese Themen:', $gut['hintergrund'])] + $gut, $roh, $kx)));
$wf_ein = ['passt_wenn' => ['Es sind genau 10 Aufgaben', 'Die KI geht auf meinen Rechenweg ein'], 'form' => '10 Aufgaben, ohne Lösungen, die auf den Rechenweg eingehen.'] + $wf;
$roh_e = feinschliff_roh($wf_ein);
pruefe('Feinschliff: trennbares Verb „eingehen“ als „geht … ein“ gilt nicht als verloren (Fall 4, Runde 10)', !preg_grep('/fehlen/u', feinschliff_maengel(
    ['form' => 'Gib mir 10 Aufgaben, ohne Lösungen, und geh dabei auf den Rechenweg ein.', 'passt_wenn' => 'Es sind genau 10 Aufgaben, und die KI geht auf meinen Rechenweg ein.'] + $gut, $roh_e, $kx)),
    implode('; ', feinschliff_maengel(['form' => 'Gib mir 10 Aufgaben, ohne Lösungen, und geh dabei auf den Rechenweg ein.', 'passt_wenn' => 'Es sind genau 10 Aufgaben, und die KI geht auf meinen Rechenweg ein.'] + $gut, $roh_e, $kx)));
pruefe('Feinschliff: „mindestens“ vor einer Zahl richtet der Server selbst (Fall 20, Runde 11)', feinschliff_maengel(['form' => 'Gib mir mindestens zehn Aufgaben ohne Lösungen.'] + $gut, $roh, $kx) === [],
    implode('; ', feinschliff_maengel(['form' => 'Gib mir mindestens zehn Aufgaben ohne Lösungen.'] + $gut, $roh, $kx)));
foreach (['weiß i ned', 'woas ned', 'i waß ned', 'ka ahnung', 'is ma egal', 'kein plan'] as $t) {
    pruefe("„{$t}“ gilt als egal (Dialekt, Satz 2 Fall 4)", preg_match('/' . MUSTER_EGAL . '/iu', $t) === 1);
}
$wahl = fn($t) => preg_match('/^(\d+(?:\s*' . MUSTER_BIND . '\s*\d+|\s+\d+)*)\s*\.?\s+(?!' . MUSTER_MENGE . ')(?!(?:und|and|aber)\s)(\p{L}.*)$/iu', $t) === 1;
pruefe('Nummer mit Text ohne Trennzeichen ist eine Wahl, eine Menge nicht (Blindsatz 4)', $wahl('1 kürzer bitte') && $wahl('1. nur kurz') && $wahl('2 auf englisch')
    && !$wahl('2 seiten reichen') && !$wahl('3 bis 5 folien') && !$wahl('3. klasse hak') && !$wahl('8 rechenbeispiele') && !$wahl('10 aufgaben')
    && preg_match('/^\s*\d+((\s*' . MUSTER_BIND . '\s*|\s+)\d+)*\s*\.?\s*$/iu', '1 unt 2') === 1);
pruefe('„weißt du“ und „Wien“ gelten nicht als egal', !preg_match('/' . MUSTER_EGAL . '/iu', 'weißt du') && !preg_match('/' . MUSTER_EGAL . '/iu', 'Wien'));
$vk = ['passt_wenn' => ['vorschlaege' => [['knopf' => 'Zu jedem Punkt steht der Rechenweg', 'satz' => 'Zu jedem Punkt steht der Rechenweg.'], ['knopf' => 'Es sind 10 Punkte', 'satz' => 'Es sind 10 Punkte.']]]];
$va = antwort_absichern($vk, ['required' => ['passt_wenn']], 'bewerbung ferialjob, 10 punkte');
pruefe('Absichern: „Rechenweg“ ohne Mathe fällt weg (Runde 12)', count($va['passt_wenn']['vorschlaege']) === 1 && $va['passt_wenn']['vorschlaege'][0]['knopf'] === 'Es sind 10 Punkte');
$vf = ['form' => ['vorschlaege' => [['knopf' => '10 Fragen mit Rechenweg', 'satz' => '10 Fragen mit Rechenweg.'], ['knopf' => '10 Fragen, Lösungen am Ende', 'satz' => '10 Fragen, Lösungen am Ende.']]]];
pruefe('Absichern: „Rechenweg“ in FORM ohne Mathe fällt weg (Fall 3, Runde 13)', count(antwort_absichern($vf, ['required' => ['form']], 'bio zellen')['form']['vorschlaege']) === 1);
pruefe('Absichern: „Rechenweg“ bei Rechnungswesen bleibt (Satz 2 Fall 3)', count(antwort_absichern($vf, ['required' => ['form']], 'buchungssätze rewe hak hilfe')['form']['vorschlaege']) === 2);
pruefe('Absichern: „Rechenweg“ bei Mathe bleibt', count(antwort_absichern($vk, ['required' => ['passt_wenn']], 'mathe gleichungen, 10 punkte')['passt_wenn']['vorschlaege']) === 2);
$vm = ['form' => ['vorschlaege' => [['knopf' => '10 Aufgaben', 'satz' => 'Gib mir 10 Aufgaben.']]],
    'wozu' => ['empfohlen' => true, 'vorschlaege' => [['knopf' => 'Präsentation morgen', 'satz' => 'Ich halte die Präsentation morgen.'],
        ['knopf' => 'Für die Schularbeit', 'satz' => 'Ich will mich auf die Schularbeit vorbereiten.']]]];
$vm_a = antwort_absichern($vm, ['required' => ['form', 'passt_wenn', 'wozu']], 'mathe gleichungen, 4 beispiele will ich');
pruefe('Absichern: erfundener Termin „morgen“ in WOZU fällt weg (Fall 1, Runde 13; Fall 5, Lauf 00-21)',
    array_column($vm_a['wozu']['vorschlaege'], 'knopf') === ['Für die Schularbeit'] && $vm_a['wozu']['empfohlen'] === false);
pruefe('Absichern: genannter Termin bleibt, und einer bleibt immer', count(antwort_absichern($vm, ['required' => ['wozu']], 'präsentation morgen')['wozu']['vorschlaege']) === 2
    && count(antwort_absichern(['wozu' => ['vorschlaege' => [$vm['wozu']['vorschlaege'][0]]]], ['required' => ['wozu']], 'präsentation')['wozu']['vorschlaege']) === 1);
$vk3 = ['form' => ['vorschlaege' => [['knopf' => '10 Aufgaben mit Rechenweg, Lösungen am Ende', 'satz' => 'Gib mir 10 Aufgaben mit Rechenweg und die Lösungen am Ende.'],
        ['knopf' => 'Gemischte Aufgaben, kurz', 'satz' => 'Gib mir gemischte, kurze Aufgaben.'], ['knopf' => 'Nur Rechenweg', 'satz' => 'Zeig nur den Rechenweg.']]],
    'wozu' => ['vorschlaege' => [['knopf' => 'Ich übe für den Test am Montag', 'satz' => 'Ich übe damit für den Test am Montag.'],
        ['knopf' => 'Ich halte das Referat nächste Woche', 'satz' => 'Ich halte das Referat nächste Woche.'], ['knopf' => 'Ich lerne für mich', 'satz' => 'Ich lerne damit für mich.'],
        ['knopf' => 'Morgen ist der Test', 'satz' => 'Morgen ist der Test.']]]];
$vk3_a = antwort_absichern($vk3, ['required' => ['form', 'wozu']], 'französisch vokabeln, 10 aufgaben');
pruefe('Absichern: unpassendes Teilstück wird herausgeschnitten statt der ganze Vorschlag gestrichen (Runde 17)',
    array_column($vk3_a['form']['vorschlaege'], 'knopf') === ['10 Aufgaben, Lösungen am Ende', 'Gemischte Aufgaben, kurz']
    && $vk3_a['form']['vorschlaege'][0]['satz'] === 'Gib mir 10 Aufgaben und die Lösungen am Ende.'
    && array_column($vk3_a['wozu']['vorschlaege'], 'knopf') === ['Ich übe für den Test', 'Ich halte das Referat', 'Ich lerne für mich'],
    json_encode([$vk3_a['form'], $vk3_a['wozu']], JSON_UNESCAPED_UNICODE));
$wf_name = ['wozu' => 'Ich will es verstehen, lena huber hat es auch gelesen.'] + $wf;
$roh_n = feinschliff_roh($wf_name);
pruefe('Feinschliff: Name durch Rolle ersetzt ist kein Wortverlust (Fall 4, Runde 14)', !preg_grep('/fehlen/u', feinschliff_maengel(['wozu' => 'Ich will es verstehen, meine Freundin hat es auch gelesen.'] + $gut, $roh_n, $kx)),
    implode('; ', feinschliff_maengel(['wozu' => 'Ich will es verstehen, meine Freundin hat es auch gelesen.'] + $gut, $roh_n, $kx)));
pruefe('Feinschliff: dazugekommenes „ausschließlich“ erkannt (Fall 2, Runde 2)', (bool)preg_grep('/„nur“ dazugekommen/u', feinschliff_maengel(['form' => 'Gib mir ausschließlich 10 Aufgaben, ohne Lösungen.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: dazugekommenes „pro“ erkannt (Fall 8, Runde 2)', (bool)preg_grep('/jeweils\/pro“ dazugekommen/u', feinschliff_maengel(['form' => 'Gib mir 10 Aufgaben pro Seite, ohne Lösungen.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: „WW2“ ist keine Zahl', feinschliff_grenzen('x') !== [] && feinschliff_maengel(['aufgabe' => 'Erstell mir Übungen zu Gleichungen mit Klammern (WW2).'] + $gut, $roh, $kx . ' ww2') === [],
    implode('; ', feinschliff_maengel(['aufgabe' => 'Erstell mir Übungen zu Gleichungen mit Klammern (WW2).'] + $gut, $roh, $kx . ' ww2')));
$roh_h = ['passt_wenn' => 'Es sind genau 10 Aufgaben, jede Lösung hat höchstens 3 Sätze.'] + $roh;
$gut_h = ['passt_wenn' => $roh_h['passt_wenn']] + $gut;
pruefe('Feinschliff: aus PASST WENN kopiertes „höchstens“ wird Mangel, nicht feste Zahl (Runde 17)', (bool)preg_grep('/„höchstens“ dazugekommen in FORM/u', feinschliff_maengel(['form' => 'Gib mir 10 Aufgaben, ohne Lösungen, höchstens 3 Sätze je Lösung.'] + $gut_h, $roh_h, $kx))
    && str_contains(feinschliff_reparieren(['form' => 'Höchstens 3 Sätze.'] + $gut_h, $roh_h)['form'], 'Höchstens 3'),
    implode('; ', feinschliff_maengel(['form' => 'Gib mir 10 Aufgaben, ohne Lösungen, höchstens 3 Sätze je Lösung.'] + $gut_h, $roh_h, $kx)));
pruefe('„nicht mehr als 5“ zählt wie „höchstens 5“', feinschliff_grenzen('nicht mehr als 5 Punkte') == feinschliff_grenzen('höchstens 5 Punkte'));
pruefe('Feinschliff: neues Nomen erkannt („eine Seite“ -> „ein Satz“)', (bool)preg_grep('/neue Wörter/u', feinschliff_maengel(['passt_wenn' => 'Es sind genau 10 Aufgaben, und keine Lösungen stehen im Satz.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: verbotene Wertung erkannt („vorzubereiten“)', (bool)preg_grep('/verbotene Wertung/u', feinschliff_maengel(['wozu' => 'Ich will damit für den Test üben, um mich vorzubereiten.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: Prüfpunkt wandert nicht aus PASST WENN', (bool)preg_grep('/PASST WENN: ein Prüfpunkt/u', feinschliff_maengel(['form' => 'Gib mir genau 10 Aufgaben, ohne Lösungen.', 'passt_wenn' => 'Keine Lösungen stehen dabei.'] + $gut, $roh, $kx)));
pruefe('weiche Wörter auch mit Endung („in einfachem Deutsch“)', preg_match('/' . MUSTER_WEICH . '/iu', 'in einfachem Deutsch') === 1 && preg_match('/' . MUSTER_WEICH . '/iu', 'Es kommen genau 10 Aufgaben vor') === 0);
pruefe('Feinschliff: geänderte Zahl erkannt', (bool)preg_grep('/Zahlen geändert/u', feinschliff_maengel(['form' => 'Gib mir 12 Aufgaben, ohne Lösungen.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: verlorene Verneinung erkannt', (bool)preg_grep('/nicht\/kein\/ohne“ weggefallen/u', feinschliff_maengel(['form' => 'Gib mir 10 Aufgaben mit Lösungen.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: fehlender fester Satz erkannt', (bool)preg_grep('/fester Satz/u', feinschliff_maengel(['hintergrund' => 'Ich gehe in Österreich in die 13. Schulstufe (5. Klasse HAK). Halte dich an diese Angaben: Klammern auflösen. Den Rechenweg hänge ich an.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: erfundene Inhalte erkannt', (bool)preg_grep('/neue Wörter/u', feinschliff_maengel(['hintergrund' => $gut['hintergrund'] . ' Dazu kommen Bruchgleichungen, Textaufgaben, Prozentrechnung und Wurzeln.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: Sternchen und Zeilenumbruch erkannt', count(feinschliff_maengel(['aufgabe' => "Erstell mir **Übungen**\nzu Gleichungen mit Klammern."] + $gut, $roh, $kx)) >= 1);
pruefe('Feinschliff: Überschrift im Feld erkannt', (bool)preg_grep('/Überschrift/u', feinschliff_maengel(['form' => 'FORM: Gib mir 10 Aufgaben, ohne Lösungen.'] + $gut, $roh, $kx)));
pruefe('Feinschliff: Prüfsatz im Feld erkannt', (bool)preg_grep('/Prüfsatz/u', feinschliff_maengel(['passt_wenn' => $gut['passt_wenn'] . ' ' . FIXSATZ_PRUEFEN] + $gut, $roh, $kx)));
pruefe('Feinschliff: leeres Feld erkannt', (bool)preg_grep('/WOZU fehlt/u', feinschliff_maengel(['wozu' => ''] + $gut, $roh, $kx)));
$pf = feinschliff_prompt($wf, $gut);
pruefe('Feinschliff: feste Absätze vom Server, Prompt ohne Lücke', prompt_luecken($pf) === [] && str_contains($pf, 'EHRLICHKEIT: ' . FIXSATZ_EHRLICHKEIT)
    && str_contains($pf, 'ERST FRAGEN: ' . FIXSATZ_ERST_FRAGEN) && str_contains($pf, 'dabei. ' . FIXSATZ_PRUEFEN), $pf);
pruefe('Feinschliff: Eingabe nennt die wortgleichen Sätze', str_contains(feinschliff_eingabe($wf, 'mathe'), 'Wortgleich im hintergrund: Ich gehe in Österreich in die 13. Schulstufe (5. Klasse HAK). Meinen Rechenweg füge ich unter diesem Prompt ein.'));
$nf = feinschliff_nachfrage([['role' => 'user', 'content' => 'x']], ['aufgabe' => 'a'], ['Zahlen geändert (1 / 2)']);
pruefe('Feinschliff: zweiter Versuch nennt die Mängel', count($nf) === 3 && $nf[1]['role'] === 'assistant' && str_contains($nf[2]['content'], 'Zahlen geändert (1 / 2)'));
pruefe('Feinschliff: unbrauchbare erste Antwort wird einfach wiederholt', count(feinschliff_nachfrage([['role' => 'user', 'content' => 'x']], null, ['unbrauchbar'])) === 1);
pruefe('bau_pruefen: fremdes Feld abgelehnt', bau_pruefen(['fremd' => 'x'] + $wf) !== null && bau_pruefen($wf) === null && bau_pruefen('x') !== null && bau_pruefen(['a']) !== null);
