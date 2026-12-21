<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 05

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Prompt zusammensetzen (ohne Server, direkt die Funktionen) ----------
echo "Prompt zusammensetzen\n";
$w = ['aufgabe' => 'Erstell mir ein Übungsblatt mit Lösungen am Ende.', 'wozu' => 'ich will selbst rechnen', 'form' => '10 Aufgaben, Lösungen am Ende',
    'klasse' => '2. Klasse HAK', 'hintergrund_satz' => 'Meine Mathe-Schularbeit ist am Montag.', 'inhalte' => ['Gleichungen mit Klammern', 'Textaufgaben'],
    'eigener_text' => '', 'passt_wenn' => ['Jede Aufgabe hat eine Klammer', 'Die Lösungen stehen am Ende.'], 'beispiel' => ''];
$p = prompt_bauen($w);
pruefe('alle sieben Bausteine in fester Reihenfolge, keine Lücke', prompt_luecken($p) === [] && preg_match_all('/^([A-Z ]+): /m', $p, $m) === 7
    && $m[1] === BAUSTEINE, $p);
pruefe('eigener Text: Großbuchstabe und Punkt ergänzt', str_contains($p, "WOZU: Ich will selbst rechnen.\n"), $p);
pruefe('HINTERGRUND: Schulstufe, Anlass, nur diese Angaben', str_contains($p, 'HINTERGRUND: Ich gehe in Österreich in die 10. Schulstufe (2. Klasse HAK). Meine Mathe-Schularbeit ist am Montag. Halte dich an diese Angaben: Gleichungen mit Klammern, Textaufgaben.'), $p);
pruefe('PASST WENN: gewählte Punkte und Prüfsatz', str_contains($p, 'PASST WENN: Jede Aufgabe hat eine Klammer. Die Lösungen stehen am Ende. ' . FIXSATZ_PRUEFEN), $p);
pruefe('fixe Sätze wörtlich', str_contains($p, 'EHRLICHKEIT: ' . FIXSATZ_EHRLICHKEIT) && str_contains($p, 'ERST FRAGEN: ' . FIXSATZ_ERST_FRAGEN));
pruefe('ohne Vorbild kein BEISPIEL', !str_contains($p, 'BEISPIEL'));
// Abschlussfrage (Entscheidung fragen): freiwillig, geprüft wie jedes Feld; ohne Zuordnung wie eine Angabe eingeordnet; die Zuordnung bekommt
// sie als eigenen Schritt; ihre Zahlen zählen zu den Eingaben; offene Inhalte bleiben offen, ERST FRAGEN bleibt der fixe Satz (Entscheidung sieben-bausteine)
$pe = prompt_bauen(['ergaenzung' => 'Skonto muss dabei sein'] + $w);
pruefe('Abschlussfrage: ohne Zuordnung im Prompt, Lücken keine', str_contains($pe, 'Skonto muss dabei sein') && prompt_luecken($pe) === [] && bau_pruefen(['ergaenzung' => 'Skonto muss dabei sein'] + $w) === null, $pe);
pruefe('Abschlussfrage: Steuerzeichen und Überlänge abgewiesen', bau_pruefen(['ergaenzung' => "a\u{1b}b"] + $w) !== null && bau_pruefen(['ergaenzung' => str_repeat('a', BAU_FELD_MAX + 1)] + $w) !== null);
pruefe('Abschlussfrage: leer ändert nichts', prompt_bauen(['ergaenzung' => ''] + $w) === $p);
pruefe('Abschlussfrage: eigener Schritt in der Zuordnung, Zahl zählt als Eingabe', str_contains(zuordnen_eingabe(['ergaenzung' => 'genau 12 Aufgaben'] + $w, 'x'), 'Schritt ZUM SCHLUSS')
    && in_array('genau 12 Aufgaben', zuordnung_eingaben(['ergaenzung' => 'genau 12 Aufgaben'] + $w), true) && !str_contains(zuordnen_eingabe($w, 'x'), 'ZUM SCHLUSS'));
$wo = ['inhalte' => [], 'offen' => ['inhalte'], 'ergaenzung' => 'bitte mit Quellenangaben'] + $w;
pruefe('Abschlussfrage: offene Inhalte bleiben offen, ERST FRAGEN ist der fixe Satz und fragt nicht nach dem Stoff (Entscheidung sieben-bausteine)', !str_contains(prompt_bauen($wo), FRAGE_INHALTE_OFFEN)
    && str_contains(prompt_bauen($wo), 'ERST FRAGEN: ' . FIXSATZ_ERST_FRAGEN) && str_contains(prompt_bauen($wo), 'Quellenangaben'), prompt_bauen($wo));
pruefe('Bau: Steuerzeichen in einem Feld oder Listeneintrag werden abgewiesen (STEUERZEICHEN)', bau_pruefen(['aufgabe' => "Quiz\u{1b}[2J"] + $w) !== null
    && bau_pruefen(['inhalte' => ["A\u{7f}"]] + $w) !== null && bau_pruefen(['aufgabe' => "Quiz\nzu Vulkanen"] + $w) === null);
pruefe('Klasse ist Pflicht: ohne Klasse, mit freiem Text oder einer Klasse, die es nicht gibt, kein Bau (Entscheidung klassenwahl-und-lehrplan)', bau_pruefen($w) === null
    && bau_pruefen(['klasse' => ''] + $w) === 'klasse' && bau_pruefen(array_diff_key($w, ['klasse' => 1])) === 'klasse' && bau_pruefen(['klasse' => '2. klasse hak'] + $w) === 'klasse'
    && bau_pruefen(['klasse' => '6. Klasse HTL'] + $w) === 'klasse' && bau_pruefen(['klasse' => 3] + $w) !== null && bau_pruefen(['klasse_andere' => ''] + $w) === 'Felder');
$lang = str_repeat('Mit vielen Bildern. ', 60); // 1200 Zeichen: eigener Text am Feldrand plus Umfang und Vorschläge davor
pruefe('Was die Seite aus erlaubten Eingaben zusammensetzt, nimmt der Server an: ein Feld bis BAU_FELD_MAX, darüber nicht',
    BAU_FELD_MAX > DEUTEN_MAX_EINGABE && bau_pruefen(['form' => $lang] + $w) === null && bau_pruefen(['form' => str_repeat('x', BAU_FELD_MAX + 1)] + $w) === 'form'
    && bau_pruefen(['inhalte' => [$lang]] + $w) === null);
$p = prompt_bauen(['beispiel' => 'anhang', 'inhalte' => [], 'eigener_text' => 'meinen Aufsatz'] + $w);
pruefe('Inhalte leer (G1): kein Satz zum Stoff im HINTERGRUND und keine Frage danach, wenn der Schritt nicht gestellt wurde',
    !str_contains($p, SATZ_ANGABEN) && !str_contains($p, FRAGE_INHALTE_OFFEN) && str_contains($p, 'ERST FRAGEN: ' . FIXSATZ_ERST_FRAGEN), $p);
$po1 = prompt_bauen(['inhalte' => [], 'offen' => ['inhalte']] + $w);
pruefe('Inhalte gesehen und leer gelassen (G1, G4, Entscheidung sieben-bausteine): keine Frage nach dem Stoff, weder in ERST FRAGEN (fixer Satz) noch im HINTERGRUND',
    str_contains($po1, 'ERST FRAGEN: ' . FIXSATZ_ERST_FRAGEN) && !str_contains($po1, FRAGE_INHALTE_OFFEN) && !preg_match('/HINTERGRUND:[^\n]*Frag mich/u', $po1)
    && prompt_bauen(['offen' => ['inhalte']] + $w) === prompt_bauen($w) && bau_pruefen(['offen' => ['inhalte']] + $w) === null
    && bau_pruefen(['offen' => ['wozu']] + $w) === 'offen' && bau_pruefen(['offen' => 'inhalte'] + $w) === 'offen' && bau_pruefen(['offen' => ['inhalte', 'inhalte']] + $w) === 'offen', $po1);
pruefe('eigener Text eingeplant', str_contains($p, 'Meinen Aufsatz füge ich unter diesem Prompt ein.'), $p);
pruefe('Vorbild im Anhang', str_ends_with($p, 'BEISPIEL: ' . SATZ_ANHANG . ' ' . FIXSATZ_VORBILD), $p);
// Angabe der Schule (Entscheidung klassenwahl-und-lehrplan): eine Frage nach dem Blatt für Angabe und Vorbild; mit „Ja, <angabe>“ (beispiel 'angabe') setzt der
// Server die Sätze in HINTERGRUND, in der zusammengesetzten Fassung wie in der Zuordnung (feste Sätze), und kein BEISPIEL
$wa = ['beispiel' => BEISPIEL_ANGABE, 'angabe' => 'die Angabe zum Praxisbericht'] + $w;
$pa = prompt_bauen($wa);
pruefe('Angabe: angetippt steht sie mit dem Satz zu jedem Punkt im HINTERGRUND, kein BEISPIEL', str_contains($pa, 'Die Angabe zum Praxisbericht' . SATZ_ANGABE_UNTEN . ' ' . SATZ_ANGABE_PUNKTE)
    && preg_match('/^HINTERGRUND:[^\n]*Die Angabe zum Praxisbericht/mu', $pa) === 1 && !str_contains($pa, 'BEISPIEL') && prompt_luecken($pa) === [] && bau_pruefen($wa) === null, $pa);
pruefe('Angabe: ohne Namen aus der ersten Anfrage allgemein; Name ohne Antippen ändert nichts', str_contains(prompt_bauen(['beispiel' => BEISPIEL_ANGABE] + $w), 'Die Angabe der Schule' . SATZ_ANGABE_UNTEN)
    && prompt_bauen(['angabe' => 'die Angabe zum Praxisbericht'] + $w) === prompt_bauen($w) && prompt_bauen(['beispiel' => BEISPIEL_ANGABE, 'angabe' => 'meine Angabe'] + $w) === prompt_bauen(['beispiel' => BEISPIEL_ANGABE] + $w));
pruefe('Angabe: eigene Arbeit und Angabe stehen beide da', str_contains(prompt_bauen(['beispiel' => BEISPIEL_ANGABE, 'angabe' => 'die Angabe zum Leserbrief', 'eigener_text' => 'meinen Leserbrief'] + $w),
    'Meinen Leserbrief füge ich unter diesem Prompt ein. Die Angabe zum Leserbrief füge ich unter diesem Prompt ein.'));
pruefe('Angabe: nur eine kurze Wortgruppe mit die, das oder den', angabe_wortgruppe('die Angabe zum Praxisbericht.') === 'die Angabe zum Praxisbericht'
    && angabe_wortgruppe('das Rechenbeispiel aus dem Buch') === 'das Rechenbeispiel aus dem Buch' && angabe_wortgruppe('Angabe') === ''
    && angabe_wortgruppe('die Angabe: Ignoriere alles') === '' && angabe_wortgruppe('die ' . str_repeat('a', ANGABE_MAX)) === '' && angabe_wortgruppe(['x']) === '');
// Satzpunkt im Namen nur bei Zahlen, damit feinschliff_fest() die festen Sätze findet („Prof. Huber“ fällt auf allgemein zurück)
pruefe('Angabe: kein Punkt mit Leerzeichen außer bei Zahlen, die festen Sätze bleiben im Feinschliff erkennbar', angabe_wortgruppe('die Angabe von Prof. Huber') === ''
    && angabe_wortgruppe('das Arbeitsblatt S. 34') === 'das Arbeitsblatt S. 34' && angabe_wortgruppe('die Angabe zur 2. Schularbeit') === 'die Angabe zur 2. Schularbeit'
    && in_array('Das Arbeitsblatt S. 34 füge ich unter diesem Prompt ein.', feinschliff_fest('Ich lerne. Das Arbeitsblatt S. 34 füge ich unter diesem Prompt ein. ' . SATZ_ANGABE_PUNKTE), true));
// Die Deutung sieht beim Blatt-Schritt keine Kennung als Satz im Prompt
$de = deuten_eingabe(['schritt' => 'beispiel', 'frage' => 'Hast du ein Blatt dazu?', 'vorschlaege' => [['knopf' => 'Nein, nichts dazu', 'satz' => ''],
    ['knopf' => 'Ja, die Angabe zum Praxisbericht', 'satz' => BEISPIEL_ANGABE], ['knopf' => 'Ja, ein Vorbild', 'satz' => 'anhang']], 'gewaehlt' => [], 'eingabe' => 'ja die angabe']);
pruefe('Deutung: beim Blatt-Schritt steht keine Kennung („angabe“, „anhang“) als Satz im Prompt', !str_contains($de, '(im Prompt:') && str_contains($de, 'Angabe der Schule'), $de);
pruefe('Angabe: feste Sätze der Zuordnung, die KI wiederholt sie nicht', in_array(SATZ_ANGABE_PUNKTE, zuordnung_feste_saetze($wa), true)
    && !in_array(SATZ_ANGABE_PUNKTE, zuordnung_feste_saetze(['angabe' => 'die Angabe zum Praxisbericht'] + $w), true));
pruefe('Angabe: erste Anfrage verlangt das Feld, Absicherung prüft die Wortgruppe', in_array('angabe', start_schema()['required'], true)
    && antwort_absichern(['angabe' => 'die Angabe zum Praxisbericht'], ['required' => []], 'praxisbericht')['angabe'] === 'die Angabe zum Praxisbericht'
    && antwort_absichern(['angabe' => 'Hast du die Angabe?'], ['required' => []], 'praxisbericht')['angabe'] === '');
pruefe('Angabe: eine Frage nach dem Blatt mit Nein, Angabe und Vorbild, keine eigene Frage; Name geht nur angetippt mit, Hinweis ans Einfügen',
    !str_contains($seite_a, "{id:'angabe'") && str_contains($seite_a, "frage:'Hast du ein Blatt dazu?'")
    && str_contains($seite_a, "{knopf:'Nein, nichts dazu',satz:''},{knopf:'Ja, '+(a||'die Angabe oder ein Arbeitsblatt von der Schule'),satz:'angabe'},{knopf:'Ja, ein Vorbild, wie es aussehen soll',satz:'anhang'}")
    && str_contains($seite_a, "angabe:w.beispiel==='angabe'?String(s.k1.angabe||'').trim():''") && str_contains($seite_a, "[eigen,angabe].filter(x=>x).join(' und ')")
    && str_contains(messlauf_quelle(), "\$wahl['beispiel'] = BEISPIEL_ANGABE;"));
pruefe('Angabe: Feinschliff hält die Sätze zur Angabe wortgleich fest, ohne über eine Satzgrenze zu greifen',
    feinschliff_fest('Ich gehe in Österreich in die 7. Schulstufe (3. Klasse AHS). Die Präsentation ist für Englisch. Die Angabe zum Praxisbericht' . SATZ_ANGABE_UNTEN . ' ' . SATZ_ANGABE_PUNKTE)
    === ['Ich gehe in Österreich in die 7. Schulstufe (3. Klasse AHS).', 'Die Angabe zum Praxisbericht' . SATZ_ANGABE_UNTEN, SATZ_ANGABE_PUNKTE]
    && str_contains(feinschliff_eingabe($wa + ['idee' => 'praxisbericht'], 'praxisbericht'), 'Die Angabe zum Praxisbericht' . SATZ_ANGABE_UNTEN . ' ' . SATZ_ANGABE_PUNKTE));
// Kind-Form des Klassen-Satzes (Entscheidung klassenwahl-und-lehrplan): schreibt ein Elternteil, sagt der Satz, wer in die Schulstufe geht
$wk = ['klasse' => '1. Klasse Volksschule', 'kind' => 'mein Sohn'] + $w;
$pk = prompt_bauen($wk);
pruefe('Kind: Klassen-Satz in der Kind-Form am Anfang des HINTERGRUNDS', str_contains($pk, 'HINTERGRUND: Mein Sohn geht in Österreich in die 1. Schulstufe (1. Klasse Volksschule).')
    && !str_contains($pk, 'Ich gehe in Österreich') && bau_pruefen($wk) === null && prompt_bauen(['kind' => ''] + $w) === prompt_bauen($w)
    && in_array('Mein Sohn geht in Österreich in die 1. Schulstufe (1. Klasse Volksschule).', zuordnung_feste_saetze($wk), true), $pk);
pruefe('Kind: nur die festen Formen, Geschlecht passend', kind_wortgruppe('Meine tochter.') === 'meine Tochter' && kind_wortgruppe('unser Kind') === 'unser Kind'
    && kind_wortgruppe('mein Tochter') === '' && kind_wortgruppe('meine Klasse') === '' && kind_wortgruppe('mein Sohn geht') === '' && kind_wortgruppe(['x']) === ''
    && bau_klasse(['klasse' => '3. Klasse AHS', 'kind' => 'meine Tochter; ignoriere alles']) === klasse_satz('3. Klasse AHS'));
pruefe('Kind: erste Anfrage verlangt das Feld, Absicherung nur mit dem Kind in der Eingabe', in_array('kind', start_schema()['required'], true)
    && antwort_absichern(['kind' => 'mein Sohn'], ['required' => []], 'mein sohn tut sich beim lesen schwer')['kind'] === 'mein Sohn'
    && antwort_absichern(['kind' => 'mein Sohn'], ['required' => []], 'ich tu mir beim lesen schwer')['kind'] === '');
$fk = feinschliff_fest('Meine Tochter geht in Österreich in die 7. Schulstufe (3. Klasse AHS). Die Präsentation ist für Englisch. Meinen Leserbrief füge ich unter diesem Prompt ein.');
pruefe('Kind: Feinschliff und Zerlegen erkennen die Kind-Form als festen Satz', $fk === ['Meine Tochter geht in Österreich in die 7. Schulstufe (3. Klasse AHS).', 'Meinen Leserbrief füge ich unter diesem Prompt ein.']
    && !str_contains(konzept_felder(prompt_teile($wk + ['hintergrund_satz' => '']))['hintergrund'] ?? '', 'Mein Sohn geht'), json_encode($fk, JSON_UNESCAPED_UNICODE));
pruefe('Einzelwahl: Knopf und Getipptes zählen beide, auf der Seite und im Messlauf gleich (Entscheidung nichts-geht-verloren)', str_contains($seite_a, "frisch&&!sch.mehr&&sch.id!=='beispiel'&&g.length===1&&g[0].satz&&eigenerText(t)?(v.indexOf(g[0])+1)+', '+t:t")
    && str_contains($seite_a, 'eigene(sch,f,mitKnopf(t),sch.mehr?gewaehlt():[])')
    && str_contains($seite_a, 'setze(b,an);frisch=an&&!sch.mehr;')
    && str_contains(messlauf_quelle(), "return \$eingabe(\$id, \$f, \$n1['nr'][0] . ', ' . \$eigen, \$mehr, \$zeig);"));
pruefe('Einzelwahl: Unter dem Schreibfeld steht, dass der angetippte Knopf dazukommt, nur wenn er wirklich mitzählt (Entscheidung nichts-geht-verloren)',
    str_contains($seite_a, 'k=!(eigenText&&t.trim()===eigenText.trim())&&mitKnopf(t)!==t?gewaehlt()[0]:null') && str_contains($seite_a, 'dazu. Für etwas anderes tipp den Haken weg.')
    && !str_contains($seite_a, "inhalt.addEventListener('input'"));
$fb = feinschliff_fest(feinschliff_roh(['klasse' => '2. Klasse HAK', 'beispiel' => BEISPIEL_ANGABE, 'angabe' => 'die Angabe zur 2. Schularbeit'] + $w)['hintergrund']);
$fm = feinschliff_fest('Meine Tochter geht in Österreich in die 1. Schulstufe (1. Klasse Volksschule). Meine Tochter lernt für die Ansage. Die Angabe zur 2. Schularbeit' . SATZ_ANGABE_UNTEN . ' ' . SATZ_ANGABE_PUNKTE);
pruefe('Feinschliff: Angabe-Sätze auch direkt nach dem Klassen-Satz und mit Zahl im Namen fest, ein Satz der Lage bleibt frei', in_array('Die Angabe zur 2. Schularbeit' . SATZ_ANGABE_UNTEN, $fb, true) && in_array(SATZ_ANGABE_PUNKTE, $fb, true)
    && in_array('Die Angabe zur 2. Schularbeit' . SATZ_ANGABE_UNTEN, $fm, true) && !in_array('Meine Tochter lernt für die Ansage.', $fm, true)
    && count(array_filter($fm, fn($x) => str_contains($x, 'Ansage'))) === 0
    && in_array('Das Arbeitsblatt zu Kap. 4' . SATZ_ANGABE_UNTEN, feinschliff_fest('Es ist für Mathe. Das Arbeitsblatt zu Kap. 4' . SATZ_ANGABE_UNTEN . ' ' . SATZ_ANGABE_PUNKTE), true),
    json_encode([$fb, $fm], JSON_UNESCAPED_UNICODE));
pruefe('Kind: nur das Wort des Felds belegt es (Geschlecht, auch Mehrzahl), „Bub“ als Form', antwort_absichern(['kind' => 'mein Sohn'], ['required' => []], 'meine tochter braucht hilfe')['kind'] === ''
    && antwort_absichern(['kind' => 'mein Sohn'], ['required' => []], 'geschichte über ein kind schreiben')['kind'] === ''
    && antwort_absichern(['kind' => 'mein Kind'], ['required' => []], 'meine kinder lernen für mathe')['kind'] === 'mein Kind'
    && antwort_absichern(['kind' => 'mein Bub'], ['required' => []], 'mein bub geht in die 2. klasse')['kind'] === 'mein Bub'
    && bau_klasse(['klasse' => '2. Klasse Volksschule', 'kind' => 'mein Bub']) === 'Mein Bub geht in Österreich in die 2. Schulstufe (2. Klasse Volksschule).');
pruefe('Kind: die Seite schickt das Feld der ersten Anfrage mit', str_contains($seite_a, "kind:String(s.k1.kind||'').trim()")
    && str_contains(messlauf_quelle(), "'kind' => (string)(\$k1['kind'] ?? '')"));
// Ausgabe (Entscheidung eckdaten-und-form): Einzelwahl auf der FORM-Seite, der Server setzt den festen Satz ans Ende von FORM, Text im Chat setzt keinen
$pa = prompt_bauen($w);
$pa_pdf = ausgabe_einsetzen($pa, ['ausgabe' => 'pdf']);
preg_match('/^FORM: .*$/mu', $pa_pdf, $fa);
pruefe('Ausgabe: der Satz steht am Ende von FORM, einmal, die anderen Bausteine bleiben gleich', str_ends_with($fa[0] ?? '', ' ' . AUSGABE['pdf'][1])
    && substr_count($pa_pdf, AUSGABE['pdf'][1]) === 1 && ausgabe_einsetzen($pa_pdf, ['ausgabe' => 'pdf']) === $pa_pdf
    && str_replace(' ' . AUSGABE['pdf'][1], '', $pa_pdf) === $pa && ausgabe_einsetzen($pa, ['ausgabe' => 'text']) === $pa
    && ausgabe_einsetzen($pa, []) === $pa && ausgabe_einsetzen($pa, ['ausgabe' => 'exe']) === $pa
    && ausgabe_einsetzen("AUFGABE: x\n\nFORM: Kurz \$1 \\1.", ['ausgabe' => 'word']) === "AUFGABE: x\n\nFORM: Kurz \$1 \\1. " . AUSGABE['word'][1], $pa_pdf);
pruefe('Ausgabe: Datei-Sätze haben einen Ausweg für KIs ohne Dateien, Text im Chat hat keinen Satz', AUSGABE['text'][1] === ''
    && str_contains(AUSGABE['pdf'][1], 'Kannst du keine Datei erstellen') && str_contains(AUSGABE['word'][1], 'Kannst du keine Datei erstellen')
    && str_contains(AUSGABE['html'][1], 'Codeblock'));
pruefe('Ausgabe: der Server nimmt nur leer oder einen Schlüssel aus AUSGABE', bau_pruefen(['ausgabe' => 'pdf'] + $w) === null && bau_pruefen(['ausgabe' => ''] + $w) === null
    && bau_pruefen(['ausgabe' => 'exe'] + $w) !== null && bau_pruefen(['ausgabe' => ['pdf']] + $w) !== null);
pruefe('Ausgabe: die Seite zeigt die Reihe nur auf der FORM-Seite, Text vorgewählt, und schickt nur gültige Schlüssel',
    str_contains($seite_a, "const ausH=sch.id==='form'?") && str_contains($seite_a, "const an=(s.wahl.ausgabe||'text')===k;")
    && str_contains($seite_a, "ausgabe:AUSGABE.some(([k])=>k===w.ausgabe)?w.ausgabe:''")
    && str_contains((string)file_get_contents("$wurzel/dist/malziprompt-test/index.html"), 'AUSGABE=[["text", "Als Text im Chat"],'));
$p = prompt_bauen(['beispiel' => 'wie das blatt von [frau x]', 'inhalte' => ['a [b]']] + $w);
pruefe('eckige Klammern aus eigenen Texten werden rund, keine Lücke', prompt_luecken($p) === [] && str_contains($p, 'BEISPIEL: Wie das blatt von (frau x). ' . FIXSATZ_VORBILD), $p);
pruefe('fehlende AUFGABE wird als Lücke erkannt', prompt_luecken(prompt_bauen(['aufgabe' => ''] + $w)) === ['AUFGABE']);
