<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 20

declare(strict_types=1);

// ---------- Entscheidung entscheidung-und-material: Entscheidung und eigenes Material ----------
echo "Entscheidung und eigenes Material (Entscheidung entscheidung-und-material)\n";
// F2: Bei einer Entscheidung fragt die Hilfe-Frage nach der Lage, FORM bietet eine Abwägung mit Empfehlung an, PASST WENN prüft sie
$sp28 = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
pruefe('Entscheidung (Prompt): eigene Art der AUFGABE, auch bei Vergleich, Checkliste oder Tipps; die Hilfe-Frage fragt dort nach der Lage, nie nach Eigenschaften der Möglichkeiten',
    str_contains($sp28, 'Rückmeldung zur eigenen Arbeit, Planen, Entscheidung)') && str_contains($sp28, 'gleich ob die AUFGABE ein Vergleich, eine Checkliste oder Tipps ist')
    && str_contains($sp28, '- entscheidung: Die Person wählt zwischen Möglichkeiten. Die Frage fragt nach ihrer Lage') && str_contains($sp28, 'nie eine Eigenschaft der Möglichkeiten selbst, die fragen die Inhalte')
    && str_contains($sp28, 'steht in der Zeile WAS DIE KI ÜBER MICH WISSEN SOLL') && str_contains($sp28, rtrim(ANFRAGE3_HILFE, ':'))
    && !str_contains($sp28, 'etwa einen Vergleich, eine Checkliste oder einen Kauftipp'));
pruefe('Entscheidung (Prompt): WOZU ist die Wahl als Anlass und ein Ziel der Person, nie die Empfehlung, FORM schlägt eine Abwägung gegen die Lage mit Empfehlung vor, PASST WENN prüft die Empfehlung, alles als Vorschlag',
    str_contains($sp28, 'Bei einer Entscheidung ist der Anlass die Wahl selbst') && str_contains($sp28, 'und das Ziel, was die Person mit der Wahl erreichen will')
    && str_contains($sp28, 'nie die Empfehlung, die Abwägung oder eine klare Antwort, denn das ist das Ergebnis der AUFGABE') && str_contains($sp28, 'sind ihre Lage und gehören zu haengt')
    && str_contains($sp28, 'Bei einer Entscheidung legt ein Vorschlag fest, dass die Antwort die Möglichkeiten gegen die Lage der Person abwägt und mit einer Empfehlung endet')
    && str_contains($sp28, 'Bei einer Entscheidung prüft ein Punkt, ob die Antwort mit einer Empfehlung endet, die sich auf die Lage der Person stützt'));
$hs28 = rest_schema('lage')['properties']['haengt'];
pruefe('Entscheidung (Antwortformat): haengt nimmt bei einer Entscheidung die Lage, ohne neues Feld und ohne neuen Schritt; ANFRAGE2_TEILE unverändert',
    in_array('entscheidung', $hs28['properties']['art']['enum'], true) && str_contains($hs28['properties']['anfang']['description'], 'bei einer Entscheidung')
    && ANFRAGE2_TEILE === ['inhalte' => ['inhalte'], 'lage' => ['hinweis', 'haengt', 'wozu']] && array_keys(rest_schema('lage')['properties']) === ['hinweis', 'haengt', 'wozu']);
$k28 = "Gewählt:\nINHALTE: Matura\n" . ANFRAGE3_HILFE . " Ich verdiene lieber bald eigenes Geld\nWOZU: Ich entscheide mich danach zwischen Lehre und HTL.";
$pv28 = fn(string ...$t) => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], $t);
pruefe('Entscheidung (Prüfung): PASST WENN muss die angegebene Lage aufgreifen wie eine Schwäche (passt_hilfe_maengel()), die Empfehlung mit Lage reicht',
    passt_hilfe_maengel($pv28('Die Tabelle nennt die Dauer bis zum Abschluss', 'Die Matura ist erklärt'), $k28) !== []
    && passt_hilfe_maengel($pv28('Die Empfehlung am Ende sagt, mit welchem Weg ich bald eigenes Geld verdiene', 'Die Matura ist erklärt'), $k28) === []);
// Ablauf mit der Schein-KI bis zum fertigen Prompt: Lage im HINTERGRUND, Wahl im WOZU, Abwägung mit Empfehlung in FORM und PASST WENN
$o = kopie_mit([]); [$p28, $url] = server($o);
$g28 = vier_anfragen($url, 'lehre oder htl', TEST_KLASSE, "Gewählt:\nAUFGABE: Vergleiche mir die Lehre mit der HTL.", $k28,
    "Gewählt:\nFORM: Lehre und HTL stehen in einer Tabelle nebeneinander. Am Ende steht eine Empfehlung, welche Möglichkeit zu meiner Lage passt, mit Begründung.");
$a28 = $g28['k'];
$h28 = $a28['haengt'] ?? [];
pruefe('Entscheidung (Schein-KI, Anfrage 2): die Hilfe-Frage fragt nach der Lage, drei Lagen und „noch nicht wissen“ als vierter Knopf; WOZU steht schon fest',
    str_contains((string)($h28['frage'] ?? ''), 'über dich wissen') && count($h28['vorschlaege'] ?? []) === 4
    && ($h28['vorschlaege'][0]['knopf'] ?? '') === 'Ich verdiene lieber bald eigenes Geld' && str_contains((string)(end($h28['vorschlaege'])['knopf'] ?? ''), 'Ich weiß noch nicht')
    && ($a28['wozu']['schon'] ?? '') === 'Ich entscheide mich danach zwischen Lehre und HTL.', json_encode($h28, JSON_UNESCAPED_UNICODE));
$fv28 = array_column($a28['form']['vorschlaege'] ?? [], 'satz');
$pw28 = array_column($a28['passt_wenn']['vorschlaege'] ?? [], 'satz');
pruefe('Entscheidung (Schein-KI, Anfrage 3 und 4): ein FORM-Vorschlag ist die Abwägung mit Empfehlung, der erste Prüfpunkt stützt die Empfehlung auf die Lage; beides nur zum Antippen',
    count($fv28) === 3 && preg_grep('/Empfehlung, welche Möglichkeit zu meiner Lage passt/u', $fv28) !== [] && ($a28['form']['empfohlen'] ?? null) === false
    && str_contains($pw28[0] ?? '', 'Empfehlung') && str_contains($pw28[0] ?? '', 'Ich verdiene lieber bald eigenes Geld'), json_encode([$fv28, $pw28], JSON_UNESCAPED_UNICODE));
$b28 = ['aufgabe' => 'Vergleiche mir die Lehre mit der HTL.', 'klasse' => TEST_KLASSE, 'inhalte' => ['Matura', 'Lehrlingseinkommen'], 'hintergrund_satz' => '',
    'eigener_text' => '', 'haengt' => ['Ich verdiene lieber bald eigenes Geld', 'Meine Eltern sind eher für die HTL'], 'wozu' => $a28['wozu']['schon'] ?? '',
    'form' => implode(' ', array_slice($fv28, 0, 2)), 'passt_wenn' => [$pw28[0] ?? ''], 'beispiel' => ''];
[$s, $e28] = anfrage($url, ['nachrichten' => [...$g28['verlauf'], ['role' => 'user', 'content' => json_encode($b28, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g28['siegel']]);
$pz28 = (string)($e28['antwort']['prompt'] ?? '');
pruefe('Entscheidung (Schein-KI, fertiger Prompt): HINTERGRUND trägt die Lage, WOZU die Wahl, FORM die Empfehlung, PASST WENN die Empfehlung mit Lage; ERST FRAGEN fix, kein Material-Satz',
    $s === 200 && str_contains($pz28, 'Ich verdiene lieber bald eigenes Geld. Meine Eltern sind eher für die HTL.')
    && str_contains($pz28, "WOZU: Ich entscheide mich danach zwischen Lehre und HTL.") && str_contains($pz28, 'Am Ende steht eine Empfehlung, welche Möglichkeit zu meiner Lage passt, mit Begründung.')
    && (bool)preg_match('/PASST WENN: [^\n]*Empfehlung am Ende stützt sich darauf: Ich verdiene lieber bald eigenes Geld/u', $pz28)
    && erst_fragen_ok($pz28) && !str_contains($pz28, 'unter diesem Prompt ein'), "Status $s " . ($pz28 !== '' ? $pz28 : json_encode($e28, JSON_UNESCAPED_UNICODE)));
proc_terminate($p28);
// F3: eigenes Material nach Grundsatz (Besitz- oder Bezugswort in Ich-, Wir- oder Du-Form und eine Tätigkeit am Vorhandenen), nicht nach Wortliste
$m28 = fn(array $w) => material_satz($w) === SATZ_MATERIAL;
$ja28 = ['Erklär mir meinen Lohnzettel mit der Lehrlingsentschädigung.', 'Fass mir meinen Artikel über Mikroplastik zusammen.', 'Erklär mir mein Arbeitsblatt in Mathe.',
    'Finde den Fehler in meinem Code.', 'Erklär mir meine Handyrechnung.', 'Feedback zu deinem Verkaufsgespräch', 'Erklär mir deinen Lohnzettel mit der Lehrlingsentschädigung.',
    'Übersetz meinen Brief ins Englische.', 'Kontrollier meine Rechnung vom Handyanbieter.', 'Gib mir Feedback zu einer eigenen Kurzgeschichte.', 'Prüf den Aufbau meines Aufsatzes.'];
$nein28 = ['Erstell mir eine Checkliste für meine 18er-Party.', 'Checkliste für deine 18er-Party', 'Verbessere meine Note in Mathe.', 'Erklär mir meine Möglichkeiten nach dem Poly.',
    'Prüf mein Wissen über die Zelle.', 'Erklär mir, warum mein Freund sauer ist.', 'erklär mir warum mein freund sauer ist', 'Erklär mir den Stoff meiner Schularbeit.',
    'Frag mich ab und korrigier meine Antworten.', 'Erstell mir eine Zusammenfassung für meinen Test.', 'Erklär mir meine Rechte als Lehrling.', 'Bewerte meine Chancen auf die Lehrstelle.',
    'Vergleiche mir die Wahlpflichtfächer an meiner Schule.', 'Folien für deine Präsentation über deine Lieblingsband', 'Hilf mir, meine Aussprache zu verbessern.'];
pruefe('Material (Belegfälle): Lohnzettel, Artikel, Arbeitsblatt, Code, Handyrechnung, Du-Form aus dem Knopf und andere Dinge zum Lesen, Prüfen, Erklären bekommen den Einfügesatz',
    array_filter($ja28, fn($t) => !$m28(['aufgabe' => $t])) === [], json_encode(array_values(array_filter($ja28, fn($t) => !$m28(['aufgabe' => $t]))), JSON_UNESCAPED_UNICODE));
pruefe('Material (Gegenbeispiele): Neuanfertigung, Zweck, Lage der Person, Personen im Nebensatz, Abfragen und Wahl zwischen Angeboten bekommen keinen Einfügesatz',
    array_filter($nein28, fn($t) => $m28(['aufgabe' => $t])) === [], json_encode(array_values(array_filter($nein28, fn($t) => $m28(['aufgabe' => $t]))), JSON_UNESCAPED_UNICODE));
// Wer handelt, ist kein Material (Entscheidung entscheidung-und-material): nach dem Satzbau, nicht nach einer Liste von Personen
$hand28 = ['mein sohn lernt lesen', 'mein sohn lernt lesen, wie kann ich mit ihm üben', 'meine schwester übt lesen', 'mein kind lernt die uhr lesen', 'mein sohn kann noch nicht lesen',
    'Meine Eltern wollen kontrollieren, wie lange ich am Handy bin', 'mei bruder kann nicht lesen', 'meine kinder lernen lesen', 'mein sohn hat lesen gelernt', 'Mein Lehrer wird morgen prüfen'];
$ding28 = ['mein code hat einen fehler', 'meine präsentation ist zu lang kannst du sie kürzen', 'mein bio referat korrigieren', 'mein text prüfst du bitte',
    'unser projektbericht braucht feedback', 'mein Lehrer bewertet meine Präsentation morgen', 'meine lehrerin bewertet meinen code, prüf ihn vorher', 'meine bewerbung prüfen',
    'Mein Code soll verbessert werden', 'Mein Code muss noch überarbeitet werden', 'Mein Code prüft nicht ob die Zahl gerade ist, kannst du ihn verbessern',
    'Mein Programm liest die Datei nicht ein und ich weiß nicht warum', 'Mein Code checkt die Eingabe nicht richtig', 'Mein Arbeitsblatt erklärt die Photosynthese, ich verstehe es nicht',
    'Mein Code kann die Datei nicht lesen', 'Mein Programm soll die Eingabe prüfen, hilf mir', 'Meine Freundin hat mich gebeten ihren Text zu korrigieren'];
$lage28 = ['Erklär mir meine Rechte gegenüber meinem Chef', 'Erklär mir meine Möglichkeiten nach meiner Lehre', 'Verbessere meine Note in meinem Lieblingsfach',
    'Prüf mein Wissen zu meinem Lieblingsbuch', 'Verbessere meine Aussprache mit meinem Lieblingslied'];
pruefe('Material (Handelnder): wer eine Tätigkeit lernt, kann oder soll („mein Sohn lernt lesen“), ist kein Material; ein Ding als Satzgegenstand, die Er-Form und eine zweite Nennung bleiben wie bisher; die Tätigkeit vor einer Lage zählt nicht für eine spätere Nennung',
    array_filter($hand28, fn($t) => $m28(['idee' => $t])) === [] && array_filter($ding28, fn($t) => !$m28(['idee' => $t])) === [] && array_filter($lage28, fn($t) => $m28(['idee' => $t])) === [],
    json_encode([array_values(array_filter($hand28, fn($t) => $m28(['idee' => $t]))), array_values(array_filter($ding28, fn($t) => !$m28(['idee' => $t]))), array_values(array_filter($lage28, fn($t) => $m28(['idee' => $t])))], JSON_UNESCAPED_UNICODE));
pruefe('Material (Benchmark 36): „Checkliste für meine 18er-Party“ mit getippten Angaben ist kein Material (früher Fehlalarm über „check…“)',
    !$m28(['idee' => 'mein 18er planen party', 'aufgabe' => 'Erstell mir eine Checkliste für meine 18er-Party.',
        'inhalte' => ['Essen und Getränke planen', 'Dekoration besorgen', 'feier im vereinshaus, rund 35 leute, 450 euro für snacks, musik und schmuck, motto eventuell 90er']])
    && $m28(['idee' => 'lohnzettel mit lehrlingsentschädigung, was bedeuten die zeilen', 'aufgabe' => 'Erklär mir meinen Lohnzettel mit der Lehrlingsentschädigung.', 'haengt' => ['Ich verstehe die Abzüge nicht']]));
pruefe('Material: Tätigkeit am Vorhandenen zählt nur in Idee und AUFGABE, nicht in der Lage („Ich verstehe meine Möglichkeiten nicht“); eine genannte Arbeit (eigener_text) bleibt allein',
    !$m28(['aufgabe' => 'Vergleiche mir Lehre und HTL.', 'haengt' => ['Ich kann meine Noten nicht einschätzen', 'Erklär mir meine Möglichkeiten']])
    && material_satz(['aufgabe' => 'Erklär mir meinen Lohnzettel.', 'eigener_text' => 'meinen Lohnzettel']) === '');
pruefe('Material: Das Besitzwort gilt nur bis zum nächsten Verhältnis-, Geschlechts- oder Bindewort („meine Deutschlehrerin zur Hausübung“ ist keine eigene Arbeit)',
    !$m28(['idee' => 'schreib eine mail an meine deutschlehrerin dass ich die hü später abgeb', 'aufgabe' => 'Schreib mir eine Mail an meine Deutschlehrerin zur Hausübung.'])
    && !$m28(['aufgabe' => 'Schreib mir eine Nachricht an meinen Chef über das Protokoll.']) && !eigener_text_belegt('meine Hausübung', 'mail an meine lehrerin zur hausübung')
    && $m28(['aufgabe' => 'Gib mir Rückmeldung zu meiner Hausübung.']) && $m28(['idee' => 'lernkarten aus meinen mathe notizen']) && $m28(['idee' => 'quiz aus meiner langen deutsch mitschrift']));
pruefe('Material: Was eine neue Nachricht an jemanden erwähnt, ist ihr Thema und liegt nicht bei; eine vorhandene Nachricht, eine Quelle und eine Arbeit zum Prüfen bleiben Material',
    !$m28(['aufgabe' => 'Schreib mir eine Mail an meine Deutschlehrerin zu meiner Hausübung.', 'inhalte' => ['Ich reiche meine Hausübung bis Freitag nach']])
    && !$m28(['idee' => 'nachricht an die gruppe dass meine präsentation später fertig is']) && $m28(['aufgabe' => 'Schreib mir eine Mail an die Firma aus meinem Lebenslauf.'])
    && $m28(['aufgabe' => 'Verbessere meinen Brief an die Firma.']) && $m28(['idee' => 'mein brief an die oma, mach lernkarten aus meinen notizen'])
    && $m28(['aufgabe' => 'Prüf meine Mail an den Lehrer.']));
$fm = ['beispiel' => BEISPIEL_ANGABE, 'angabe' => 'die Angabe zum Praxisbericht'];
// Entscheidung fragen kehrt „ein Wert daraus bleibt gemeldet“ um: Was unter den Prompt kommt, fehlt nicht, weder es selbst noch ein Teil oder Wert daraus
pruefe('Angabe oder eigener Text mitgegeben: Der Prompt meldet nichts als fehlend; ohne Beigelegtes bleibt jeder Satz aus fehlt',
    fehlt_mitgegeben($fm) && fehlt_mitgegeben(['eigener_text' => 'meinen Aufsatz']) && !fehlt_mitgegeben(['beispiel' => ''] + $fm) && !fehlt_mitgegeben(['beispiel' => 'anhang'])
    && !str_contains(implode(' ', prompt_hintergrund(['klasse' => ''] + $fm, ['fehlt' => ['Wie viele Seiten die Angabe zum Praxisbericht verlangt, fehlt in diesem Prompt.']], [])), SATZ_FEHLT)
    && str_contains(implode(' ', prompt_hintergrund(['klasse' => '', 'beispiel' => ''] + $fm, ['fehlt' => ['Die Angabe zum Praxisbericht fehlt in diesem Prompt.']], [])), SATZ_FEHLT));
pruefe('Material (eigener_text): belegt auch ohne Besitzwort, wenn die Aufgabe das Ding liest, prüft oder zusammenfasst („artikel über mikroplastik zusammenfassen“); Erklären eines Themas nie',
    eigener_text_belegt('den Artikel über Mikroplastik', 'artikel über mikroplastik kurz zusammenfassen') && eigener_text_belegt('meinen Lohnzettel', 'Erklär mir deinen Lohnzettel')
    && !eigener_text_belegt('die Photosynthese', 'photosynthese erklären') && !eigener_text_belegt('den Artikel', 'schreib mir einen artikel über wale')
    && str_contains($sp28, 'die Aufgabe es liest, prüft, erklärt oder zusammenfasst') && str_contains(start_schema()['properties']['eigener_text']['description'], 'Lohnzettel'));
