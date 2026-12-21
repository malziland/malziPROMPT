<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 14

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Zuordnung durch die KI und Server-Prüfung (Entscheidung sieben-bausteine) ----------
echo "Zuordnung und Server-Prüfung\n";
$zm = fn(array $x) => zuordnung_maengel((array)zuordnung_glaetten($x + $z14, $w14), $w14, $k14);
pruefe('Zuordnung: Verschieben zwischen Bausteinen ist erlaubt (Menge aus der AUFGABE in FORM), kein Mangel', $zm([]) === [], implode('; ', $zm([])));
pruefe('Zuordnung: auch an Ort und Stelle gelassen ist es kein Server-Mangel (der Server prüft nur hart Prüfbares)',
    $zm(['aufgabe' => 'Erstell mir 10 Übungen zu Brüchen.', 'form' => 'Gib mir keine Lösungen.']) === []);
pruefe('Zuordnung: neues Wort ist kein Server-Mangel (Umformulieren lässt sich nicht von Erfinden trennen)', $zm(['aufgabe' => 'Erstell mir Übungen zu Brüchen und Wurzeln.']) === []);
$wa = ['inhalte' => ['dg kegelschnitte', 'Brüche addieren'], 'hintergrund_satz' => 'Ich verstehe das Kürzen fürn Test halt nicht vorhanden.'] + $w14;
$za = zuordnung_glaetten(['stoff' => ['Darstellende Geometrie: Kegelschnitte', 'Brüche addieren'], 'lage' => 'Ich verstehe das Kürzen nicht.', 'form' => 'Gib mir 10 Übungen, keine Lösungen, als Mischung.'] + $z14, $wa);
pruefe('Zuordnung: Abkürzung ausgeschrieben, Füllwörter weg, gleichbedeutendes neues Wort: kein Server-Mangel', zuordnung_maengel($za, $wa, $k14) === [], implode('; ', zuordnung_maengel($za, $wa, $k14)));
$zmo = fn(array $x) => zuordnung_maengel((array)zuordnung_glaetten($x + $z14, $w14o), $w14o, $k14);
pruefe('Zuordnung: erfundene Zahl wird verworfen', (bool)preg_grep('/neue Zahl \(12\)/u', $zmo(['passt_wenn' => ['Es sind 10 Übungen.', 'Jede Übung hat höchstens 12 Schritte.']])));
pruefe('Zuordnung: verlorene Zahl wird verworfen', (bool)preg_grep('/Zahl weggefallen \(10\)/u', $zm(['form' => 'Gib mir keine Lösungen.', 'passt_wenn' => ['Es sind genug Übungen.']])));
pruefe('Zuordnung: gedrehte Verneinung wird verworfen', (bool)preg_grep('/nicht\/kein\/ohne“ weggefallen/u', $zm(['form' => 'Gib mir die Lösungen dazu.'])));
pruefe('F (Entscheidung eckdaten-und-form): ein dazugekommenes Grenzwort bleibt im Satz der KI und ist ein Mangel mit Nachfrage; der Server streicht kein Wort mitten im Satz',
    $zm(['form' => 'Nur 10 Übungen, keine Lösungen.', 'passt_wenn' => ['Es sind mindestens 10 Übungen.']]) === ['„nur“ dazugekommen', '„mindestens“ dazugekommen']
    && zuordnung_glaetten(['form' => 'Nur 10 Übungen, keine Lösungen.'] + $z14, $w14)['form'] === 'Nur 10 Übungen, keine Lösungen.'
    && zuordnung_glaetten(['passt_wenn' => ['Es sind mindestens zehn Übungen.']] + $z14, $w14)['passt_wenn'] === ['Es sind mindestens zehn Übungen.']
    && $zm(['form' => 'Gib mir jeweils 10 Übungen, keine Lösungen.']) === ['„je/pro/jede“ dazugekommen']
    && zuordnung_nachfragen($zm(['form' => 'Gib mir höchstens 10 Übungen, keine Lösungen.'])) === ['„höchstens“ dazugekommen']
    && !function_exists('zuordnung_streichen') && !defined('ZUORDNUNG_STREICHBAR'));
pruefe('Zuordnung: „nicht nur“ wird nicht zu „nicht“ verkürzt, sondern als Mangel gemeldet', (bool)preg_grep('/„nur“ dazugekommen/u', $zm(['form' => 'Gib mir nicht nur 10 Übungen, keine Lösungen.'])));
$wn = ['form' => 'Nur 10 Übungen, ohne Lösungen.'] + $w14;
pruefe('Zuordnung: Grenzwort aus der Eingabe weggefallen oder umgedreht (mindestens -> höchstens) wird verworfen', (bool)preg_grep('/„nur“ weggefallen/u', zuordnung_maengel((array)zuordnung_glaetten($z14, $wn), $wn, $k14))
    && (bool)preg_grep('/„mindestens“ weggefallen/u', zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Höchstens 10 Übungen, keine Lösungen.'] + $z14, ['form' => 'Mindestens 10 Übungen, ohne Lösungen.'] + $w14), ['form' => 'Mindestens 10 Übungen, ohne Lösungen.'] + $w14, $k14)));
$wr = ['passt_wenn' => ['Es kommen genau 10 Übungen vor']] + $w14;
pruefe('Zuordnung: dieselbe Grenze in FORM und PASST WENN ist keine neue', zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Gib mir genau 10 Übungen, keine Lösungen.', 'passt_wenn' => ['Es kommen genau 10 Übungen vor.']] + $z14, $wr), $wr, $k14) === []);
pruefe('Zuordnung: verlorene Stoff-Angabe ist kein Server-Mangel', $zm(['stoff' => ['Brüche kürzen']]) === []);
pruefe('Zuordnung: leerer Pflichtbaustein wird verworfen', (bool)preg_grep('/WOZU fehlt/u', $zm(['wozu' => ''])));
pruefe('Zuordnung: Klasse doppelt (Zahl nicht aus den Eingaben) wird verworfen', (bool)preg_grep('/neue Zahl/u', $zm(['lage' => 'Ich gehe in Österreich in die 7. Schulstufe und verstehe das Kürzen nicht.'])));
$wg = ['passt_wenn' => ['Es sind 10 Übungen', 'weiß nicht, ob das reicht?']] + $w14;
pruefe('Zuordnung: Gesprächsrest (Frage, Unsicherheit) darf fehlen, samt Verneinung', zuordnung_maengel((array)zuordnung_glaetten($z14, $wg), $wg, $k14) === [],
    implode('; ', zuordnung_maengel((array)zuordnung_glaetten($z14, $wg), $wg, $k14)));
$we = ['hintergrund_satz' => 'Ich verstehe das Kürzen nicht. Mein Lehrer ist nie nett.'] + $w14;
$we2 = ['lage' => 'Ich verstehe das Kürzen nicht. Mein Lehrer ist nett.'] + $z14;
pruefe('Zuordnung: Erzählung darf samt Verneinung fehlen (Sache nicht im Prompt), gedreht nie',
    zuordnung_maengel((array)zuordnung_glaetten($z14, $we), $we, $k14) === []
    && (bool)preg_grep('/nicht\/kein\/ohne“ weggefallen/u', zuordnung_maengel((array)zuordnung_glaetten($we2, $we), $we, $k14)));
pruefe('Zuordnung: Verteilungswörter sind gleichbedeutend (jede … 3 = je 3 = 3 pro), kein Mangel',
    $zw(['passt_wenn' => ['Es sind 10 Übungen', 'Jede Übung hat 3 Teilaufgaben']], ['form' => 'Gib mir 10 Übungen mit je 3 Teilaufgaben, keine Lösungen.', 'passt_wenn' => ['Es sind 10 Übungen.', 'Es gibt 3 Teilaufgaben pro Übung.']]) === []
    && $zw(['passt_wenn' => ['Es sind 10 Übungen', 'Es gibt drei Pro- und drei Contra-Argumente']], ['passt_wenn' => ['Es sind 10 Übungen.', 'Es gibt jeweils drei Argumente dafür und dagegen.']]) === []);
pruefe('Zuordnung: eine Verteilung, die eine Zahl vervielfacht, ist dazugekommen; ohne Zahl ändert sie nichts',
    (bool)preg_grep('/„je\/pro\/jede“ dazugekommen/u', $zw([], ['form' => 'Gib mir 10 Übungen pro Thema, keine Lösungen.']))
    && $zw(['form' => 'Es sind 10 Übungen, jede ohne Lösung.'], ['form' => 'Gib mir 10 Übungen, keine Lösungen.']) === []);
pruefe('Zuordnung: „genau“ vor einer Zahl ändert die Zahl nicht, dazu oder weg ist kein Mangel',
    $zw([], ['form' => 'Gib mir genau 10 Übungen, keine Lösungen.']) === [] && $zw(['passt_wenn' => ['Es sind genau 10 Übungen']], []) === []);
pruefe('Zuordnung: Nummern zum Antippen und Zahlen einer weggelassenen Erzählung sind kein Inhalt (keine Sache im Prompt)',
    $zw(['passt_wenn' => ['Es sind 10 Übungen', 'eins und zwei', '1 dnu 3'], 'wozu' => 'Ich lerne damit für die Schularbeit. Mein Handy ist bei 23 Prozent, ich nehm auf jeden Fall 1.'], []) === []);
pruefe('Zuordnung: eine Zahl, deren Sache im Prompt bleibt, darf nicht fehlen (auch als Zahlwort, auch am Ende des Satzteils)',
    (bool)preg_grep('/Zahl weggefallen \(15\)/u', $zw(['form' => 'Ohne Lösungen, 15 min täglich.'], ['form' => 'Gib mir täglich Übungen von wenigen Minuten, keine Lösungen.']))
    && (bool)preg_grep('/Zahl weggefallen \(1918\)/u', $zw(['inhalte' => ['Ausrufung der Republik 1918']], ['stoff' => ['Ausrufung der Republik']])));
$zd = zuordnung_glaetten(['form' => 'Gib mir 10 Übungen, keine Lösungen. Jede Übung hat eine eigene Nummer.', 'passt_wenn' => ['Es sind 10 Übungen.', 'Jede Übung hat eine eigene Nummer.']] + $z14, $w14);
$zd1 = zuordnung_glaetten(['form' => 'Gib mir 10 Übungen, keine Lösungen. Es sind 10 Übungen.', 'lage' => 'Ich verstehe das Kürzen nicht. Ich gehe in Österreich in die 9. Schulstufe (5. Klasse AHS).'] + $z14, $w14);
pruefe('Zuordnung: doppelten Satz streicht der Server beim zweiten Vorkommen; leert das einen Baustein, das erste; feste Sätze bleiben',
    $zd['passt_wenn'] === ['Es sind 10 Übungen.'] && $zd['form'] === 'Gib mir 10 Übungen, keine Lösungen. Jede Übung hat eine eigene Nummer.'
    && $zd1['form'] === 'Gib mir 10 Übungen, keine Lösungen.' && $zd1['passt_wenn'] === ['Es sind 10 Übungen.'] && $zd1['lage'] === 'Ich verstehe das Kürzen nicht.'
    && zuordnung_maengel($zd, $w14, $k14) === [] && zuordnung_maengel($zd1, $w14, $k14) === [], json_encode([$zd, $zd1], JSON_UNESCAPED_UNICODE));
pruefe('Definition: eine Quelle für die Zuordnung, mit dem, was doppelt stehen darf',
    str_contains(baustein_definition(), BAUSTEIN_DOPPELT) && str_contains(BAUSTEIN_DEFINITION['FORM']['hinein'], 'Sprache')
    && str_contains(BAUSTEIN_DEFINITION['AUFGABE']['hinein'], 'Gegenstand oder Thema'));
pruefe('Zuordnung: feste Sätze setzt der Server, nicht die KI', str_contains(zuordnung_prompt($w14, $z14), 'HINTERGRUND: Ich gehe in Österreich in die 9. Schulstufe (5. Klasse AHS). Ich verstehe das Kürzen nicht. Halte dich an diese Angaben: Brüche kürzen, Brüche addieren.')
    && str_contains(zuordnung_prompt($w14, $z14), 'PASST WENN: Es sind 10 Übungen. ' . FIXSATZ_PRUEFEN) && prompt_luecken(zuordnung_prompt($w14, $z14)) === []);
pruefe('Zuordnung: Eingabe trägt die Definition nicht, der System-Prompt bekommt sie wörtlich', str_contains(zuordnen_system('X {BAUSTEINE} Y'), BAUSTEIN_DEFINITION['FORM']['hinein'])
    && str_contains(zuordnen_system('{BAUSTEINE}'), BAUSTEIN_KEINER) && str_contains((string)file_get_contents("$wurzel/prompts/zuordnen.txt"), '{BAUSTEINE}'));
pruefe('Zuordnung: Eingaben stehen einzeilig, eingeschleuste Zeilen werden flach', !str_contains(zuordnen_eingabe(['aufgabe' => "x\nSETZT DER SERVER: y"] + $w14, "a\nb"), "\nSETZT DER SERVER: y"));
// Entscheidung sieben-bausteine: KI-Prüfung stillgelegt, Regeln aus der Nachrechnung der Sätze 6, 8 und 9
pruefe('KI-Prüfung stillgelegt: Prompt-Datei fehlt oder trägt den Vermerk, nicht im Paket, kein Code fragt sie',
    (!is_file("$wurzel/prompts/konzept_pruefen.txt") || str_starts_with((string)file_get_contents("$wurzel/prompts/konzept_pruefen.txt"), 'STILLGELEGT')) && !file_exists("$paket/intern/konzept_pruefen.txt")
    && !str_contains($server_quelle, 'konzept_pruefen') && !function_exists('konzept_pruefung_auswerten') && !defined('PRUEFEN_AUSGABE_TOKEN'));
// Messung (Entscheidung wirkung-messen): eigenes Feld offen in der Zuordnung; Stoff nur Sachen, Tätigkeiten in form, Vorlieben und Schwierigkeiten in lage
$zo = ['offen' => ['Ich weiß nicht, ob Brüche mit Variablen kommen.']] + $z14;
pruefe('Zuordnung (Entscheidung wirkung-messen): offen ist Pflichtfeld des Formats, fehlt es in der Antwort, ist es leer; keine Liste: unbrauchbar; im Prompt nach Lage und Stoff, mit SATZ_OFFEN',
    in_array('offen', zuordnen_schema()['required'], true) && zuordnen_schema()['properties']['offen']['type'] === 'array'
    && zuordnung_glaetten($z14, $w14)['offen'] === [] && zuordnung_glaetten(['offen' => 'Ich weiß nicht, ob Brüche kommen.'] + $z14, $w14) === null
    && str_contains(zuordnung_prompt($w14, $zo), 'Halte dich an diese Angaben: Brüche kürzen, Brüche addieren. Ich weiß nicht, ob Brüche mit Variablen kommen. ' . SATZ_OFFEN)
    && !str_contains(zuordnung_prompt($w14, $z14), SATZ_OFFEN) && zuordnung_maengel(zuordnung_glaetten($zo, $w14), $w14, 'ich weiß nicht ob brüche mit variablen kommen') === []
    && zuordnung_glaetten(['offen' => ['Ich verstehe das Kürzen nicht.']] + $z14, $w14)['offen'] === []
    && str_contains($zt40, "## offen\n") && str_contains($zt40, 'kein Eintrag, sondern ein ganzer Satz in form') && str_contains($zt40, 'ist kein Eintrag, sondern ein ganzer Satz in lage')
    && str_contains($zt40, '"offen":[]'), json_encode(zuordnung_maengel(zuordnung_glaetten($zo, $w14), $w14, 'ich weiß nicht ob brüche mit variablen kommen'), JSON_UNESCAPED_UNICODE));
// Fehlerkarte (Entscheidung wirkung-messen, M3 und M2): eigene Vorschläge in einer ersten Antwort zugleich erfüllbar; selbst Getipptes bleibt, auch über mehrere Runden
$sp40 = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
pruefe('Anleitung und Zuordnung (Entscheidung wirkung-messen, M3/M2): eigene Vorschläge in einer ersten Antwort zugleich erfüllbar; nach Herkunft: selbst Getipptes bleibt (auch mehrere Runden, Bild mit Rückfall); keine fehlende Angabe vorausgesetzt',
    str_contains($sp40, 'liefert alles in einer einzigen ersten Antwort. Darum ist jeder Vorschlag dort erfüllbar, zugleich mit der AUFGABE')
    && str_contains($sp40, 'ist eine Liste von Fragen, ihre Antworten regelt form') && str_contains($sp40, 'Nur wenn die Idee selbst mehrere Runden verlangt')
    && str_contains($sp40, 'Verlangt die AUFGABE selbst ein Gespräch über mehrere Runden') && str_contains($sp40, 'die Prüfpunkte prüfen die erste Antwort')
    && str_contains($sp40, 'Rückmeldung zu Antworten oder Fehlern in ihrem mitgegebenen Material geht in einer Antwort') && str_contains($sp40, 'nicht selbst gesagt oder gewählt hat')
    && str_contains($sp40, 'sondern sein Gegenstück als Text') && str_contains($sp40, '(eine Zahl oder Tatsache über die Lage der Person)') && str_contains($sp40, 'dann fehlt der Punkt')
    && !str_contains($sp40, 'Frag mich … ab') && !str_contains($sp40, 'Stammbaum') && str_contains($sp40, 'Kein Punkt widerspricht der gewählten FORM')
    && str_contains($zt40, 'und die KI liefert es in einer einzigen ersten Antwort') && str_contains($zt40, 'Lies aufgabe, form und alle Prüfpunkte zum Schluss zusammen')
    && str_contains($zt40, 'entscheidet die Herkunft, nicht der Wortlaut') && str_contains($zt40, 'Was die Person selbst getippt hat, bleibt mit ihren Wörtern, auch ein Gespräch über mehrere Runden')
    && str_contains($zt40, 'Wenn du Bilder erstellen kannst, mach das Bild; sonst gib mir') && !str_contains($zt40, 'Kannst du kein Bild')
    && str_contains($zt40, 'diese Rangfolge gilt überall in diesem Auftrag') && str_contains($zt40, 'Sonst gilt das selbst Getippte vor dem Angetippten.')
    && substr_count($zt40, 'Rangfolge für Widersprüche') >= 3 && !str_contains($zt40, 'Die getippte gilt.') && !str_contains($zt40, 'gilt dabei immer')
    && str_contains($zt40, 'zählt wie getippt') && !str_contains($zt40, 'eins nach dem anderen') && !str_contains($zt40, 'tammbaum')
    && str_contains($sp40, 'statt eines Bildes oder einer Zeichnung sein Gegenstück als Text') && !str_contains($sp40, 'Mindmap als eingerückte Liste')
    && str_contains($zt40, 'Ein Prüfpunkt ohne getippte Vorlage setzt nur Angaben voraus, die im Prompt stehen'));
// Nachbesserung nach Prüfung (Entscheidung passt-wenn): der Bild-Rückfall aus der Anleitung besteht die Prüfung des Servers (keine Verneinung dazu)
$bild_w = ['aufgabe' => 'Erstell mir eine Übersicht über die Pflanzenzelle.', 'wozu' => 'Ich lerne damit für den Test.', 'form' => 'mach mir ein bild von einer pflanzenzelle', 'klasse' => klassenwahl_wert('AHS', 2),
    'hintergrund_satz' => '', 'inhalte' => ['Zellwand', 'Zellkern'], 'eigener_text' => '', 'passt_wenn' => [], 'beispiel' => '', 'idee' => 'pflanzenzelle test'];
$bild_z = ['aufgabe' => 'Erstell mir eine Übersicht über die Pflanzenzelle.', 'wozu' => 'Ich lerne damit für den Test.', 'lage' => '', 'stoff' => ['Zellwand', 'Zellkern'],
    'form' => 'Mach mir ein Bild von einer Pflanzenzelle. Wenn du Bilder erstellen kannst, mach das Bild; sonst gib mir eine genaue Beschreibung des Bildes als Text.',
    'passt_wenn' => ['Die Übersicht zeigt die Zellwand.', 'Die Übersicht zeigt den Zellkern.', 'Die Übersicht nennt, was der Zellkern tut.']];
$bild_m = zuordnung_maengel((array)zuordnung_glaetten($bild_z, $bild_w), $bild_w, 'pflanzenzelle test ' . implode(' ', zuordnung_eingaben($bild_w)));
pruefe('Bild-Rückfall der Anleitung (Entscheidung passt-wenn, Nachbesserung): besteht die Prüfung des Servers, keine Verneinung dazugekommen', $bild_m === [], json_encode($bild_m, JSON_UNESCAPED_UNICODE));
// Verweise ohne Inhalt (Entscheidung wirkung-messen, M2): was der Prompt verwendet, ohne dass sein Inhalt dasteht, nennt das Feld fehlt als Satz über den
// Prompt; der Satz besteht die Prüfung (keine Verneinung, keine Zahl dazu), steht mit SATZ_FEHLT im HINTERGRUND, und ein angetippter Punkt bleibt wörtlich
$vw_w = ['aufgabe' => 'Erstell mir Leseübungen.', 'wozu' => 'Ich übe abends mit meiner Tochter.', 'form' => 'Nur Wörter aus den Buchstaben, die sie schon kennt.', 'klasse' => klassenwahl_wert('Volksschule', 1),
    'hintergrund_satz' => '', 'inhalte' => ['Silben zusammenziehen'], 'haengt' => ['Sie liest 11 Buchstaben einzeln sicher.'], 'eigener_text' => '', 'beispiel' => '', 'idee' => 'tochter lesen üben',
    'passt_wenn' => ['Jede Übung hat einen Tipp.'], PASST_ANGEBOTEN => ['Jede Übung hat einen Tipp.', 'Jede Übung nennt, wie lange sie dauert.'],
    GETIPPT_ANGEBOTEN => ['alle' => ['Erstell mir Leseübungen.', 'Ich übe abends mit meiner Tochter.', 'Nur Wörter aus den Buchstaben, die sie schon kennt.'], 'aufgabe' => [], 'inhalte' => false]];
$vw_satz = 'Welche 11 Buchstaben meine Tochter einzeln sicher liest, fehlt in diesem Prompt.';
$vw_z = ['aufgabe' => 'Erstell mir Leseübungen.', 'wozu' => 'Ich übe abends mit meiner Tochter.', 'lage' => 'Meine Tochter liest 11 Buchstaben einzeln sicher.', 'offen' => [], 'fehlt' => [$vw_satz],
    'stoff' => ['Silben zusammenziehen'], 'form' => 'Verwende nur Wörter aus den Buchstaben, die meine Tochter schon kennt.', 'passt_wenn' => [], 'passt_weg' => [], 'erst_fragen' => '', 'fachwissen' => ''];
$vw_g = (array)zuordnung_glaetten($vw_z, $vw_w);
$vw_k = 'tochter lesen üben ' . implode(' ', zuordnung_eingaben($vw_w));
$vw_m = zuordnung_maengel($vw_g, $vw_w, $vw_k);
$vw_p = zuordnung_prompt($vw_w, $vw_g);
pruefe('Verweise ohne Inhalt (Entscheidung wirkung-messen, M2): Anleitung und Format nennen den Grundsatz; der Satz in fehlt besteht die Prüfung, steht mit SATZ_FEHLT im HINTERGRUND, der angetippte Punkt bleibt wörtlich; ohne fehlt kein SATZ_FEHLT',
    $vw_m === [] && ($vw_g['fehlt'] ?? []) === [$vw_satz] && str_contains($vw_p, $vw_satz . ' ' . SATZ_FEHLT) && str_contains($vw_p, 'PASST WENN: Jede Übung hat einen Tipp.')
    && !str_contains(zuordnung_prompt($vw_w, ['fehlt' => []] + $vw_g), SATZ_FEHLT) && (zuordnung_glaetten(['fehlt' => 'kein Liste'] + $vw_z, $vw_w)) === null
    && in_array('fehlt', zuordnen_schema()['required'], true) && str_contains(zuordnen_schema()['properties']['fehlt']['description'], 'fehlt in diesem Prompt')
    && str_contains($zt40, "## fehlt\n") && str_contains($zt40, 'Der Satz in fehlt kommt nur dazu: Die Angabe selbst bleibt an ihrem Ort')
    && str_contains($zt40, 'kein „Ich weiß nicht“, wenn sie es nur nicht gesagt hat') && str_contains($zt40, 'eine übersprungene oder offen gelassene Frage allein ist kein Anlass')
    && str_contains($zt40, 'oder er verlangt eine Tatsache über die Person, die nirgends steht') && str_contains($zt40, '"fehlt":[]'), json_encode($vw_m, JSON_UNESCAPED_UNICODE) . "\n" . $vw_p);
// Prüfung des Prüfers: ein Satz in fehlt belegt weder Getipptes (die Nachfrage bleibt) noch ein Eckdatum (der Eckdaten-Satz bleibt)
$vw_ohne = ['lage' => ''] + $vw_g; // die getippte Lage weggelassen, nur der Satz in fehlt nennt die 11 Buchstaben
$vw_hart = zuordnung_getippt_fehlt($vw_w, 'tochter lesen üben', zuordnung_beleg($vw_w, $vw_ohne));
$vw_e = ['eckdaten' => [['art' => 'zeitraum', 'zahl' => '4', 'einheit' => 'monat', 'bezug' => 'lage']], 'eckdaten_eigen' => '4 monate'] + $vw_w;
$vw_ez = ['fehlt' => ['Wann die 4 Monate beginnen, fehlt in diesem Prompt.']] + $vw_g;
pruefe('Ein Satz in fehlt belegt nichts (Entscheidung wirkung-messen): weggelassenes Getipptes bleibt hart verloren, der Eckdaten-Wert steht trotzdem als eigener Satz im Prompt, eine Zahl nur in fehlt gilt als weggefallen',
    $vw_hart !== [] && zuordnung_getippt_fehlt($vw_w, 'tochter lesen üben', zuordnung_prompt($vw_w, $vw_g)) === []
    && substr_count(zuordnung_prompt($vw_e, $vw_ez), '4 Monate') === 2 && in_array('Zahl weggefallen (11)', zuordnung_maengel($vw_ohne, $vw_w, $vw_k), true),
    json_encode([$vw_hart, zuordnung_maengel($vw_ohne, $vw_w, $vw_k)], JSON_UNESCAPED_UNICODE) . "\n" . zuordnung_prompt($vw_e, $vw_ez));
// Prüfrunde „Getippt und verloren“ (Entscheidung nichts-geht-verloren): ein Satz in fehlt füllt keinen Baustein, belegt keine Sprache und kein Stichwort und setzt keine Grenze
$fb_w = ['idee' => 'präsentation auf englisch über london'] + $vw_w;
$fb_sprache = fn(array $fehlt) => zuordnung_maengel(['fehlt' => $fehlt] + $vw_g, $fb_w, $vw_k . ' präsentation auf englisch über london');
$fb_s = ['stichwort' => 'Die Welle'] + $vw_w;
$fb_stich = fn(array $fehlt) => array_values(preg_grep('/Lücke/u', zuordnung_maengel(['fehlt' => $fehlt] + $vw_g, $fb_s, $vw_k . ' Die Welle')));
pruefe('Ein Satz in fehlt (Prüfrunde Entscheidung nichts-geht-verloren): Sprache und Stichwort bleiben verloren, wenn nur fehlt sie nennt; „nicht“ und „höchstens“ darin sind keine Vorgabe; ohne Buchstaben kein SATZ_FEHLT',
    in_array('FORM: Sprache des Ergebnisses „Englisch“ fehlt', $fb_sprache(['Welche englischen Fachwörter ich kenne, fehlt in diesem Prompt.']), true)
    && $fb_stich(['Welche Kapitel von Die Welle drankommen, fehlt in diesem Prompt.']) === $fb_stich([]) && $fb_stich([]) !== []
    && zuordnung_maengel(['fehlt' => ['Welche Buchstaben meine Tochter noch nicht kennt, fehlt in diesem Prompt.']] + $vw_g, $vw_w, $vw_k) === []
    && zuordnung_maengel(['fehlt' => ['Wie viele Wörter höchstens in eine Übung passen, fehlt in diesem Prompt.']] + $vw_g, $vw_w, $vw_k) === []
    && in_array('neue Zahl (6)', zuordnung_maengel(['fehlt' => ['Meine Tochter ist 6 Jahre alt, das fehlt in diesem Prompt.']] + $vw_g, $vw_w, $vw_k), true)
    && !str_contains(zuordnung_prompt($vw_w, (array)zuordnung_glaetten(['fehlt' => ['.', '—']] + $vw_z, $vw_w)), SATZ_FEHLT),
    json_encode([$fb_sprache(['Welche englischen Fachwörter ich kenne, fehlt in diesem Prompt.']), $fb_stich(['Welche Kapitel von Die Welle drankommen, fehlt in diesem Prompt.'])], JSON_UNESCAPED_UNICODE));
$fb_g = fn(string $idee, string $prompt, array $w = []) => array_map(fn($f) => [$f['hart'], $f['zitat']], getippt_fehlende($w + ['idee' => $idee], $idee, $prompt));
pruefe('Zahl der Idee (Prüfrunde Entscheidung nichts-geht-verloren): eine spätere Länge in anderer Einheit ersetzt sie (kein widersprechendes Zitat); hintergrund_satz und AUFGABE sind keine spätere Angabe; der Rückfall rechnet ohne weggelassene Punkte',
    getippt_einsetzen("AUFGABE: Schreib mir einen Aufsatz über Umwelt.\n\nFORM: Der Text ist 500 Wörter lang.", ['eckdaten_eigen' => '500 wörter', 'idee' => 'aufsatz 2 seiten über umwelt'], 'aufsatz 2 seiten über umwelt') === "AUFGABE: Schreib mir einen Aufsatz über Umwelt.\n\nFORM: Der Text ist 500 Wörter lang."
    && $fb_g('mathe schularbeit in 3 tagen', "AUFGABE: Erstell mir Übungen.", ['hintergrund_satz' => 'Die Schularbeit ist in 3 Tagen.', 'aufgabe' => 'Erstell mir Übungen für die Schularbeit in 3 Tagen.']) === [[true, true]]
    && array_column($fb_g('referat 10 min', "AUFGABE: Erstell mir Folien.", passt_weg_anwenden(['passt_wenn' => ['Die Präsentation dauert 15 Minuten.'], PASST_ANGEBOTEN => ['Die Präsentation dauert 15 Minuten.']], ['passt_weg' => ['Die Präsentation dauert 15 Minuten.']])), 0) === [true],
    json_encode($fb_g('mathe schularbeit in 3 tagen', "AUFGABE: Erstell mir Übungen.", ['hintergrund_satz' => 'Die Schularbeit ist in 3 Tagen.']), JSON_UNESCAPED_UNICODE));
// Herkunft je Schritt (Entscheidung passt-wenn, Nachbesserung): die Zuordnung sieht, was in AUFGABE, FORM usw. selbst getippt ist; ohne Vorschläge aus dem Verlauf kein Block
$hk_w = ['form' => 'Die Lösungen stehen getrennt am Ende. bitte lösungen erst wenn ich es probiert hab', GETIPPT_ANGEBOTEN => ['alle' => ['Die Lösungen stehen getrennt am Ende.', 'Erstell mir 10 Übungen zu Brüchen.', 'Ich lerne damit für die Schularbeit.'], 'aufgabe' => [], 'inhalte' => false]] + $w14;
$hk_e = zuordnen_eingabe($hk_w, 'brüche');
$hk_kopf = 'SELBST GETIPPT IN DEN SCHRITTEN AUFGABE, STICHWORT, WAS DIE KI ÜBER MICH WISSEN SOLL, WOZU, FORM';
$hk_i = zuordnen_eingabe(['inhalte' => ['Brüche kürzen', 'textaufgaben mit pizza'], GETIPPT_ANGEBOTEN => ['alle' => ['Brüche kürzen', 'Erstell mir 10 Übungen zu Brüchen.', 'Ich lerne damit für die Schularbeit.', 'Ohne Lösungen.'], 'aufgabe' => [], 'inhalte' => true]] + $w14, 'brüche');
pruefe('Zuordnung bekommt die Herkunft je Schritt: getippte Teile stehen unter SELBST GETIPPT, angetippte nicht; INHALTE nur, wenn ihre Vorschläge im Verlauf stehen; ohne Vorschläge aus dem Verlauf entfällt der Block',
    str_contains($hk_e, "$hk_kopf (diese Teile hat die Person selbst geschrieben; alles andere in diesen Schritten hat sie angetippt):\n- Schritt FORM: bitte lösungen erst wenn ich es probiert hab")
    && !str_contains($hk_e, '- Schritt FORM: Die Lösungen stehen getrennt am Ende.') && !str_contains(zuordnen_eingabe($w14, 'brüche'), 'SELBST GETIPPT IN DEN SCHRITTEN')
    && str_contains(zuordnen_eingabe([GETIPPT_ANGEBOTEN => ['alle' => ['Erstell mir 10 Übungen zu Brüchen.', 'Ich lerne damit für die Schularbeit.', 'Ohne Lösungen.'], 'aufgabe' => [], 'inhalte' => false]] + $w14, 'brüche'), "$hk_kopf: nichts; alles dort ist angetippt")
    && str_contains($hk_i, "SELBST GETIPPT IN DEN SCHRITTEN AUFGABE, STICHWORT, INHALTE, WAS DIE KI ÜBER MICH WISSEN SOLL, WOZU, FORM (diese") && str_contains($hk_i, '- Schritt INHALTE: textaufgaben mit pizza')
    && !str_contains($hk_i, '- Schritt INHALTE: Brüche kürzen')
    && substr_count($zt40, '(diese Teile hat die Person selbst geschrieben; alles andere in diesen Schritten hat sie angetippt):') === 2
    && str_contains($zt40, 'Sonst (beide getippt oder beide angetippt) gilt, was die Person selbst begrenzt oder selbst macht')
    && strpos($zt40, 'Sonst gilt das selbst Getippte vor dem Angetippten.') < strpos($zt40, 'Sonst (beide getippt oder beide angetippt)')
    && str_contains(zuordnen_schema()['properties']['passt_weg']['description'], 'nach der Rangfolge für Widersprüche vorgeht'), $hk_e . "\n" . $hk_i);
pruefe('Feste Sätze in einem Feld streicht der Server (ohne Groß- und Kleinschreibung, mit und ohne Satzzeichen)',
    zuordnung_glaetten(['stoff' => ['Halte dich an diese Angaben: 4 Jahre', 'halte dich an diese angaben Brüche kürzen']] + $z14, $w14)['stoff'] === ['4 Jahre', 'Brüche kürzen']
    && zuordnung_glaetten(['passt_wenn' => ['Es sind 10 Übungen. ' . FIXSATZ_PRUEFEN]] + $z14, $w14)['passt_wenn'] === ['Es sind 10 Übungen.']
    && zuordnung_glaetten(['offen' => ['Ich weiß nicht, ob Brüche mit Variablen kommen. ' . SATZ_OFFEN]] + $z14, $w14)['offen'] === ['Ich weiß nicht, ob Brüche mit Variablen kommen.']
    && zuordnung_glaetten(['lage' => SATZ_WOZU_OFFEN . ' Ich verstehe das Kürzen nicht.'] + $z14, $w14)['lage'] === 'Ich verstehe das Kürzen nicht.');
$wnur = ['aufgabe' => 'nur ideen für figuren und spannungsbogen, das mach ich selbst', 'inhalte' => ['nur so ein kleiner alltagsmoment']] + $w14;
$znur = ['aufgabe' => 'Gib mir Ideen nur für Figuren und einen Spannungsbogen.', 'stoff' => ['Ein kleiner Alltagsmoment']] + $z14;
pruefe('Grenzwort: die Sache (erstes Wort ab vier Buchstaben danach) zählt im selben Satz, nicht das Wort direkt danach; eine Füllpartikel ist keine Grenze',
    zuordnung_maengel((array)zuordnung_glaetten($znur, $wnur), $wnur, $k14) === []
    && (bool)preg_grep('/„nur“ weggefallen/u', zuordnung_maengel((array)zuordnung_glaetten(['aufgabe' => 'Gib mir Ideen für Figuren und einen Spannungsbogen.'] + $znur, $wnur), $wnur, $k14))
    && zuordnung_grenz_folge('nur so ein kleiner moment')['nur'] === [] && zuordnung_grenz_folge('nur so viele wie nötig')['nur'] === ['viele']
    && zuordnung_grenz_folge('ohne die Lösungen, mindestens zwölf')['nicht/kein/ohne'] === ['lösun'] && zuordnung_grenz_folge('mindestens zwölf')['mindestens'] === ['12'],
    json_encode(zuordnung_maengel((array)zuordnung_glaetten($znur, $wnur), $wnur, $k14), JSON_UNESCAPED_UNICODE));
pruefe('Server: spurlos verschwundene Kürzel und Wörter mit Ziffern aus Eingaben und Idee sind ein Befund, Gesprächswörter und Großschreiben nicht',
    zuordnung_verschwunden($w14, 'mathe für die SA', zuordnung_prompt($w14, $z14)) === ['EINGABEN: „SA“ fehlt (steht nirgends im Prompt)']
    && zuordnung_verschwunden($w14, 'mathe für die SA', zuordnung_prompt($w14, ['lage' => 'Ich verstehe das Kürzen nicht und schreibe die SA.'] + $z14)) === []
    && zuordnung_verschwunden(['inhalte' => ['CO2 im Alltag']] + $w14, 'chemie', zuordnung_prompt($w14, ['stoff' => ['CO2 im Alltag']] + $z14)) === []
    && zuordnung_verschwunden(['inhalte' => ['CO2 im Alltag']] + $w14, 'chemie', zuordnung_prompt($w14, $z14)) === ['EINGABEN: „CO2“ fehlt (steht nirgends im Prompt)']
    && zuordnung_verschwunden($w14, 'BITTE MATHE SCHNELL', zuordnung_prompt($w14, $z14)) === []
    && zuordnung_verschwunden($w14, 'mathe (meine Lehrerin heißt Frau XY und ist streng)', zuordnung_prompt($w14, $z14)) === []
    && zuordnung_verschwunden($w14, 'mathe WTF', zuordnung_prompt($w14, $z14)) === []);
pruefe('Klein getippte Kürzel: zwei bis vier Mitlaute, ohne Gesprächs- und Füllwörter', kuerzel_klein('dgb') && kuerzel_klein('bt') && !kuerzel_klein('pls')
    && !kuerzel_klein('nr') && !kuerzel_klein('hm') && !kuerzel_klein('test') && !kuerzel_klein('DGB') && !kuerzel_klein('так') && !kuerzel_klein('bwlx1'));
pruefe('Server: klein getipptes Kürzel spurlos weg ist ein Befund; ausgeschrieben, mit Punkten oder als Einheit einer Zahl nicht',
    zuordnung_verschwunden(['inhalte' => ['phishing erkennen dgb']], 'x', 'AUFGABE: Erklär mir Phishing.') === ['EINGABEN: „dgb“ fehlt (steht nirgends im Prompt)']
    && zuordnung_verschwunden(['inhalte' => ['phishing erkennen dgb']], 'x', 'AUFGABE: Erklär mir Phishing für den DGB.') === []
    && zuordnung_verschwunden(['form' => '5 bsp, lsg extra'], 'x', 'FORM: Gib mir 5 Beispiele, die Lösungen getrennt.') === []
    && zuordnung_verschwunden(['form' => 'zb mit bildern'], 'x', 'FORM: Zum Beispiel mit Bildern, z. B. Fotos.') === []
    && zuordnung_verschwunden(['form' => 'in xl'], 'x', 'FORM: Gib es mir in Excel.') === []
    && zuordnung_verschwunden([], 'wenn-funktion hak 2. jg', 'AUFGABE: Erklär mir die WENN-Funktion. HINTERGRUND: Ich gehe in Österreich in die 10. Schulstufe (2. Klasse HAK).') === []
    && zuordnung_verschwunden([], 'wenn-funktion hak 4. jg', 'AUFGABE: Erklär mir die WENN-Funktion. HINTERGRUND: Ich gehe in Österreich in die 10. Schulstufe (2. Klasse HAK).') === ['EINGABEN: „jg“ fehlt (steht nirgends im Prompt)']);
$vk = fn(string $idee, string $prompt) => zuordnung_verschwunden([], $idee, $prompt);
pruefe('Kürzel mit Selbstlaut in einer Stichwortliste: spurlos weg ist ein Befund; als Wort, als Anfangsbuchstaben oder als Wortanfang da',
    $vk('fluchtpunkt perspektive zeichnen be', 'AUFGABE: Erklär mir Fluchtpunkt und Perspektive beim Zeichnen.') === ['EINGABEN: „be“ fehlt (steht nirgends im Prompt)']
    && $vk('fluchtpunkt perspektive zeichnen be', 'AUFGABE: Erklär mir Fluchtpunkt und Perspektive beim Zeichnen für Bildnerische Erziehung.') === []
    && $vk('fluchtpunkt perspektive zeichnen be', 'AUFGABE: Erklär mir Fluchtpunkt und Perspektive beim Zeichnen für BE.') === []
    && $vk('theater ag kurze szene', 'AUFGABE: Gib mir Ideen für eine kurze Szene der Theater-AG.') === []
    && $vk('wenn fkt xl ibk hak', 'AUFGABE: Erklär mir die WENN-Funktion in Excel. HINTERGRUND: Ich gehe in eine HAK in Innsbruck.') === []
    && $vk('wenn fkt xl ibk hak', 'AUFGABE: Erklär mir die WENN-Funktion in Excel. HINTERGRUND: Ich gehe in eine HAK.') === ['EINGABEN: „ibk“ fehlt (steht nirgends im Prompt)']);
pruefe('Kürzel mit Selbstlaut: kein Befund außerhalb einer Stichwortliste, allein, neben Nummern, als Gesprächs-, Grenz- oder Mundartwort',
    $vk('ich brauch das so wie es ist', 'AUFGABE: Erklär mir Brüche.') === [] && $vk('1 dnu 3', 'AUFGABE: Erklär mir Brüche.') === []
    && $vk('nee', 'AUFGABE: Erklär mir Brüche.') === [] && $vk('sec chef ruft', 'AUFGABE: Erklär mir Brüche.') === []
    && $vk('tabelle, max 2 seiten', 'AUFGABE: Mach eine Tabelle auf höchstens 2 Seiten.') === []
    && $vk('brauch nen zettel fürs schwarze brett', 'AUFGABE: Mach einen Zettel fürs schwarze Brett.') === []
    && kuerzel_vokal('be', 'comic bilder be') && !kuerzel_vokal('so', 'das mach ich so') && !kuerzel_vokal('dnu', 'dnu 3'));
// geändert (Satz 10 und 11): ein getipptes Kurzwort allein oder neben anderen Kurzwörtern ist ein Kürzel und wird geschützt
pruefe('Kürzel mit Selbstlaut: allein, neben anderen Kurzwörtern oder nach „für/in/zu“ geschützt; Alltags- und Funktionswörter nie',
    kuerzel_vokal('be', 'be') && kuerzel_vokal('mo', 'tu mo') && kuerzel_vokal('reli', 'lernzettel für reli') && kuerzel_vokal('geo', 'test in geo')
    && !kuerzel_vokal('test', 'test in geo') && !kuerzel_vokal('kurz', 'kurz') && !kuerzel_vokal('eine', 'eine seite') && !kuerzel_vokal('weil', 'weil')
    && !kuerzel_vokal('dich', 'für dich') && !kuerzel_vokal('sehr', 'sehr kurz')
    && zuordnung_verschwunden(['wozu' => 'hü mo'], 'plakat für reli', 'AUFGABE: Mach mir ein Plakat für Religion. WOZU: Das ist eine Hausübung für Montag.') === []
    && zuordnung_verschwunden(['wozu' => 'hü mo'], 'plakat für reli', 'AUFGABE: Mach mir ein Plakat. WOZU: Ich brauche es für die Schule.')
        === ['EINGABEN: „reli“ fehlt (steht nirgends im Prompt)', 'EINGABEN: „hü“ fehlt (steht nirgends im Prompt)', 'EINGABEN: „mo“ fehlt (steht nirgends im Prompt)']
    && zuordnung_verschwunden(['wozu' => 'ue'], 'x', 'WOZU: Ich übe für die Unterrichtseinheit.') === []);
pruefe('Roh eingesetzt zählt nicht: ein Kürzel allein als Angabe ist nicht da, außer die Person hat es selbst so als Angabe gewählt',
    $vk('knoten lernen ff', "AUFGABE: Erstell mir Lernkarten zu Knoten.\n\nHINTERGRUND: Halte dich an diese Angaben: Achterknoten, Ff.") === ['EINGABEN: „ff“ fehlt (steht nirgends im Prompt)']
    && $vk('knoten lernen ff', 'AUFGABE: Erstell mir Lernkarten zu Knoten für die FF.') === []
    && zuordnung_verschwunden(['inhalte' => ['FF']], 'knoten', "HINTERGRUND: Halte dich an diese Angaben: Achterknoten, FF.") === []
    && text_einheiten('Ich lerne. Halte dich an diese Angaben: A, B.') === ['Ich lerne.', 'A', 'B']);
pruefe('Definition: was die Person selbst machen will, ist eine Grenze der Antwort (FORM), nicht ihre Lage',
    str_contains(BAUSTEIN_DEFINITION['FORM']['hinein'], 'was die Person selbst machen will') && str_contains(BAUSTEIN_DEFINITION['HINTERGRUND']['nicht'], 'was die Person selbst machen will und die KI ihr darum nicht abnehmen soll (FORM)') && str_contains(BAUSTEIN_DEFINITION['HINTERGRUND']['hinein'], 'Vorgaben, die nur die Arbeit messen, die sie ohne die Antwort selbst macht'));
pruefe('Prompts: Zuordnung stellt Inhalte und Vorlieben, die beim Schritt FORM getippt sind, in stoff und lage, nicht in form (Entscheidung passt-wenn)',
    str_contains((string)file_get_contents("$wurzel/prompts/zuordnen.txt"), 'Ein Inhalt, den die Antwort bringen soll') && str_contains((string)file_get_contents("$wurzel/prompts/zuordnen.txt"), 'ist Lage und steht in lage. form nennt solche Inhalte nicht noch einmal'));
pruefe('Prompts: Zuordnung lässt Kürzel stehen', str_contains((string)file_get_contents("$wurzel/prompts/zuordnen.txt"), 'Kürzel aus Großbuchstaben und Wörter mit Ziffern bleiben stehen'));
$nf14 = zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $z14, ['EINGABEN: „SA“ fehlt (steht nirgends im Prompt)'])[2]['content'];
pruefe('Rückmeldung: Fehlendes nur als Inhalt in den Satz seiner Sache, nie allein; Kürzel nur ausschreiben, wenn klar; Gesprächsrest und Tippfehler weglassen',
    str_contains($nf14, '„SA“ fehlt') && str_contains($nf14, 'Ist es Inhalt') && str_contains($nf14, 'nie allein als eigene Angabe') && str_contains($nf14, 'sonst lässt du es, wie es getippt ist')
    && str_contains($nf14, 'Gesprächsrest im Sinn der Definition oder ein Tippfehler-Bruchstück, lass es weg') && zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], null, ['m']) === [['role' => 'user', 'content' => 'x']]);
