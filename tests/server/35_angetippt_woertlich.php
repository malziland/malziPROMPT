<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 35

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Angetippt setzt der Server wörtlich (Entscheidung eckdaten-und-form) ----------
// Grundsatz: Was angetippt ist, setzt der Server wörtlich; die KI formuliert nur Getipptes. Ein PASST WENN mit einem gewählten Punkt ist
// vollständig. Erfundene Sätze, keine Daten von Jugendlichen.
echo "\nAngetippt wörtlich (PASST WENN)\n";
$aw_ang = ['Es sind 10 Übungen.', 'Jede Übung zeigt einen Bruch.', 'Die Übungen behandeln das Kürzen.'];
$aw = ['passt_wenn' => $aw_ang] + $w14;
$aw_z = ['passt_wenn' => ['Es sind genau 10 Übungen.', 'Jede Übung zeigt einen Bruch mit Zähler und Nenner.', 'Die Übungen behandeln das Kürzen von Brüchen.', 'Jede Übung hat eine Überschrift.']] + $z14;
$aw_e = zuordnung_ablauf($aw, 'brüche', $k14, $fake([$aw_z, $aw_z]), microtime(true) + 30, [...$aw_ang, 'Jede Übung hat eine Überschrift.']);
pruefe('Wörtlich greift: 3 angetippte Prüfpunkte stehen genau so in PASST WENN, in ihrer Reihenfolge; Kopien und der Zusatzpunkt der KI fallen weg, eine Anfrage',
    str_contains($aw_e['prompt'], 'PASST WENN: Es sind 10 Übungen. Jede Übung zeigt einen Bruch. Die Übungen behandeln das Kürzen. ' . FIXSATZ_PRUEFEN)
    && !str_contains($aw_e['prompt'], 'genau 10') && !str_contains($aw_e['prompt'], 'Überschrift') && $aw_e['fassung'] === 'zuordnung1' && $fragen14 === ['zuordnen'],
    json_encode([$aw_e['fassung'], $aw_e['maengel'], $aw_e['prompt']], JSON_UNESCAPED_UNICODE));
$aw_eingabe = zuordnen_eingabe([PASST_ANGEBOTEN => $aw_ang] + $aw, 'mathe');
pruefe('Wörtlich: die Zuordnung sieht angetippte Punkte nur zur Kenntnis („setzt der Server wörtlich“), ohne getippte bleibt passt_wenn leer',
    str_contains($aw_eingabe, "Schritt PASST WENN, ANGETIPPT (setzt der Server wörtlich in PASST WENN; nicht in passt_wenn schreiben, nicht wiederholen, nichts dazu):\n- Es sind 10 Übungen.")
    && str_contains($aw_eingabe, 'Schritt PASST WENN, SELBST GETIPPT: nichts (passt_wenn bleibt leer, außer alle angetippten stehen in passt_weg: dann Prüfpunkte wie bei nichts gewählt)') && !str_contains($aw_eingabe, 'Schritt PASST WENN (je Zeile'),
    $aw_eingabe);
$aw2 = ['passt_wenn' => ['Es sind 10 Übungen.', 'mit bruchstrich bitte']] + $w14;
$aw2_z = ['passt_wenn' => ['Die Übungen behandeln das Kürzen.', 'Es sind 10 Übungen.', 'Jeder Bruch steht mit Bruchstrich da.', 'Jede Übung hat eine Überschrift.']] + $z14;
$aw2_e = zuordnung_ablauf($aw2, 'brüche', $k14, $fake([$aw2_z]), microtime(true) + 30, ['Es sind 10 Übungen.', 'Jede Übung zeigt einen Bruch.']);
pruefe('Wörtlich greift: 1 angetippter und 1 getippter Punkt; der angetippte steht wörtlich vorn, vom Getippten gilt genau ein Punkt der KI, der ihn trägt',
    str_contains($aw2_e['prompt'], 'PASST WENN: Es sind 10 Übungen. Jeder Bruch steht mit Bruchstrich da. ' . FIXSATZ_PRUEFEN) && $aw2_e['maengel'] === []
    && passt_angetippt([PASST_ANGEBOTEN => ['Es sind 10 Übungen.']] + $aw2) === ['Es sind 10 Übungen.'] && passt_getippt([PASST_ANGEBOTEN => ['Es sind 10 Übungen.']] + $aw2) === ['mit bruchstrich bitte'],
    json_encode([$aw2_e['fassung'], $aw2_e['maengel'], $aw2_e['prompt']], JSON_UNESCAPED_UNICODE));
// Entscheidung passt-wenn (Befund B11): ein angetippter Prüfpunkt gegen Getipptes fällt weg, wenn die Zuordnung ihn in passt_weg nennt; der Server prüft nur die Herkunft
$b11_ang = ['Es sind 10 Übungen.', 'Zu jeder Übung steht die Lösung.'];
$b11_w = ['passt_wenn' => $b11_ang] + $w14; // getippte FORM „Ohne Lösungen.“ gegen den angetippten Punkt „Zu jeder Übung steht die Lösung.“
$b11_e = zuordnung_ablauf($b11_w, 'brüche', $k14, $fake([['passt_wenn' => [], 'passt_weg' => ['zu jeder übung steht die lösung']] + $z14]), microtime(true) + 30, $b11_ang);
$b11_0 = zuordnung_ablauf($b11_w, 'brüche', $k14, $fake([['passt_wenn' => []] + $z14]), microtime(true) + 30, $b11_ang);
$b11_t = ['passt_wenn' => ['Es sind 10 Übungen.', 'mit bruchstrich bitte'], PASST_ANGEBOTEN => ['Es sind 10 Übungen.']] + $w14;
$b11_aw = ['passt_wenn' => ['Zu jeder Übung steht die Lösung.']] + $w14;
$b11_az = ['passt_wenn' => ['Die Übungen behandeln das Kürzen von Brüchen.', 'Die Übungen behandeln das Addieren von Brüchen.', 'Die Übungen zeigen beim Kürzen den gemeinsamen Teiler.'], 'passt_weg' => ['Zu jeder Übung steht die Lösung.']] + $z14;
$b11_a = zuordnung_ablauf($b11_aw, 'brüche', $k14, $fake([$b11_az]), microtime(true) + 30, ['Zu jeder Übung steht die Lösung.']);
pruefe('Angetippter Prüfpunkt gegen Getipptes (Entscheidung passt-wenn, B11): nennt die Zuordnung ihn in passt_weg (ohne Groß- und Kleinschreibung und Satzzeichen), fehlt er im Prompt; der andere angetippte bleibt wörtlich; ohne passt_weg bleibt er',
    str_contains($b11_e['prompt'], 'PASST WENN: Es sind 10 Übungen. ' . FIXSATZ_PRUEFEN) && !str_contains($b11_e['prompt'], 'Zu jeder Übung steht die Lösung') && $b11_e['maengel'] === [] && $b11_e['fassung'] === 'zuordnung1'
    && str_contains($b11_0['prompt'], 'PASST WENN: Es sind 10 Übungen. Zu jeder Übung steht die Lösung. ' . FIXSATZ_PRUEFEN),
    json_encode([$b11_e['maengel'], $b11_e['prompt']], JSON_UNESCAPED_UNICODE));
pruefe('passt_weg prüft nur die Herkunft (Entscheidung passt-wenn): ein selbst getippter oder nie angebotener Punkt fällt nie weg; alle angetippten weg und nichts getippt heißt PASST WENN wie nicht gewählt (die Punkte der KI zählen); fehlt das Feld, gibt es nichts',
    passt_weg_gueltig(['mit bruchstrich bitte', 'Erfundener Punkt.'], $b11_t) === [] && passt_weg_anwenden($b11_t, ['passt_weg' => ['mit bruchstrich bitte']]) === $b11_t
    && passt_weg_gueltig(['es sind 10 übungen'], $b11_t) === ['Es sind 10 Übungen.']
    && str_contains($b11_a['prompt'], 'PASST WENN: Die Übungen behandeln das Kürzen von Brüchen. Die Übungen behandeln das Addieren von Brüchen. Die Übungen zeigen beim Kürzen den gemeinsamen Teiler. ' . FIXSATZ_PRUEFEN) && $b11_a['maengel'] === []
    && zuordnung_glaetten($z14, $w14)['passt_weg'] === [] && in_array('passt_weg', zuordnen_schema()['required'], true) && zuordnen_schema()['properties']['passt_weg']['type'] === 'array'
    && str_contains($zt40, 'steht wörtlich in passt_weg; der Server lässt ihn dann weg. Getipptes gilt vor Angetipptem.') && str_contains($zt40, 'einen selbst getippten Punkt nennst du dort nie')
    && str_contains($zt40, 'Stehen alle angetippten Punkte in passt_weg, gilt die Regel für nichts gewählt.') && substr_count($zt40, '"passt_weg":[]') === 2,
    json_encode([$b11_a['maengel'], $b11_a['prompt']], JSON_UNESCAPED_UNICODE));
$aw0_z = ['passt_wenn' => ['Es sind 10 Übungen.', 'Die Übungen behandeln das Kürzen von Brüchen.', 'Die Übungen behandeln das Addieren von Brüchen.']] + $z14;
$aw0_e = zuordnung_ablauf($w14o, 'brüche', $k14, $fake([$aw0_z]), microtime(true) + 30, ['Es sind 10 Übungen.']);
pruefe('Wörtlich greift nicht: 0 angetippt und 0 getippt, die KI schreibt die Prüfpunkte wie bisher, alle bleiben',
    str_contains($aw0_e['prompt'], 'PASST WENN: Es sind 10 Übungen. Die Übungen behandeln das Kürzen von Brüchen. Die Übungen behandeln das Addieren von Brüchen. ' . FIXSATZ_PRUEFEN)
    && $aw0_e['maengel'] === [] && str_contains(zuordnen_eingabe($w14o, 'mathe'), 'Schritt PASST WENN: nichts gewählt'),
    json_encode([$aw0_e['maengel'], $aw0_e['prompt']], JSON_UNESCAPED_UNICODE));
pruefe('Wörtlich greift nicht: nur getippt (keine Vorschläge im Verlauf) heißt je getipptem Eintrag ein Punkt der KI; ein knopf-gleicher Text ohne den satz zählt als getippt',
    zuordnung_passt_vorlage(['A ist da.', 'B ist da.'], ['passt_wenn' => ['a da']]) === ['A ist da.']
    && passt_angetippt([PASST_ANGEBOTEN => ['Zu jeder Folie steht ein Sprechtext.'], 'passt_wenn' => ['Zu jeder Folie steht ein Sprechtext']]) === []
    && zuordnung_passt_vorlage(['A ist da.'], ['passt_wenn' => []]) === ['A ist da.']);
$aw_v = [['role' => 'user', 'content' => 'x'], ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => json_encode(['passt_wenn' => ['frage' => 'Woran?', 'vorschlaege' => [['knopf' => 'Sprechtext', 'satz' => 'Zu jeder Folie steht ein Sprechtext.']]]], JSON_UNESCAPED_UNICODE)]]],
    ['role' => 'user', 'content' => '{}']];
pruefe('Angeboten: die Sätze der Anfrage 4 aus dem gesiegelten Verlauf (Textblöcke oder Text); eine Zuordnung oder ein fremdes Format zählt nicht; die Seite kann den Schlüssel nicht setzen',
    passt_angeboten($aw_v) === ['Zu jeder Folie steht ein Sprechtext.'] && passt_angeboten([['role' => 'assistant', 'content' => '{"passt_wenn":{"vorschlaege":[{"knopf":"k","satz":"S."}]}}']]) === ['S.']
    && passt_angeboten([['role' => 'assistant', 'content' => '{"passt_wenn":["Es sind 10."]}']]) === [] && passt_angeboten([['role' => 'user', 'content' => '{"passt_wenn":{"vorschlaege":[{"satz":"S."}]}}']]) === []
    && bau_pruefen([PASST_ANGEBOTEN => ['x']] + $w14) !== null && bau_pruefen($w14) === null);
$aw_f = ['form' => 'Gib mir 10 Übungen, keine Lösungen. Jede Übung zeigt einen Bruch.'] + $z14;
pruefe('Doppelt erlaubt (BAUSTEIN_DOPPELT): ein angetippter Prüfpunkt, der ein Merkmal aus FORM wörtlich prüft, ist kein „Satz steht doppelt“; FORM bleibt, wie die KI ihn schrieb',
    !in_array('ein Satz steht doppelt', zuordnung_maengel((array)zuordnung_glaetten($aw_f, [PASST_ANGEBOTEN => $aw_ang] + $aw), [PASST_ANGEBOTEN => $aw_ang] + $aw, $k14), true)
    && str_contains(zuordnung_prompt([PASST_ANGEBOTEN => $aw_ang] + $aw, (array)zuordnung_glaetten($aw_f, [PASST_ANGEBOTEN => $aw_ang] + $aw)), 'keine Lösungen. Jede Übung zeigt einen Bruch.'),
    json_encode(zuordnung_maengel((array)zuordnung_glaetten($aw_f, [PASST_ANGEBOTEN => $aw_ang] + $aw), [PASST_ANGEBOTEN => $aw_ang] + $aw, $k14), JSON_UNESCAPED_UNICODE));
pruefe('Angetippte Punkte gibt es nur im Prompt, nie in der Zuordnung: Reparatur und Prüfungen der KI-Sätze berühren sie nicht, ein verlorener angetippter ist kein Befund',
    zuordnung_passt_verloren(['passt_wenn' => [], 'form' => ''] + $z14, [PASST_ANGEBOTEN => $aw_ang] + $aw) === []
    && zuordnung_passt_verloren(['passt_wenn' => [], 'form' => ''] + $z14, ['passt_wenn' => ['Brüche immer mit Bruchstrich schreiben']] + $w14) !== []);
$aw_j = ['passt_wenn' => ['Jede Übung zeigt einen Bruch.', 'Höchstens 2 Seiten.']] + $w14;
$aw_jw = [PASST_ANGEBOTEN => ['Jede Übung zeigt einen Bruch.', 'Höchstens 2 Seiten.']] + $aw_j;
$aw_jm = fn(array $w, array $p) => zuordnung_maengel((array)zuordnung_glaetten(['passt_wenn' => $p] + $z14, $w), $w, $k14);
pruefe('Angetippte Punkte zählen für Grenzen als Teil des Prompts: „höchstens“ eines angetippten Punkts ist nicht weggefallen; '
    . 'getippt (ohne Vorschlag im Verlauf) und von der KI ohne „höchstens“ ausformuliert schon',
    !array_filter($aw_jm($aw_jw, []), fn($m) => str_contains($m, 'weggefallen'))
    && in_array('„höchstens“ weggefallen', $aw_jm($aw_j, ['Jede Übung zeigt einen Bruch.', 'Die Antwort hat 2 Seiten.']), true),
    json_encode([$aw_jm($aw_jw, []), $aw_jm($aw_j, ['Jede Übung zeigt einen Bruch.', 'Die Antwort hat 2 Seiten.'])], JSON_UNESCAPED_UNICODE));
pruefe('Prompts (Entscheidung eckdaten-und-form): die Zuordnung schreibt angetippte Punkte nicht und ergänzt nichts; nur ohne Wahl schreibt sie selbst Prüfpunkte',
    str_contains($zu20, 'Angetippte Prüfpunkte setzt der Server wörtlich in PASST WENN; du schreibst sie nicht') && str_contains($zu20, 'Sonst (nur angetippte Punkte, nichts selbst getippt): passt_wenn bleibt leer.')
    && !str_contains($zu20, 'Gewählte Prüfpunkte bleiben alle') && str_contains(zuordnen_schema()['properties']['passt_wenn']['description'], 'angetippte Punkte setzt der Server'));
