<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 19

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/formate.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Mehr Fragen beim HINTERGRUND, Mehrfachwahl FORM, Weiter überall (Entscheidung fragen) ----------
echo "„Wobei brauchst du am meisten Hilfe?“, FORM mehrfach, Weiter überall\n";
$nur_neu = fn(array $m) => array_values(preg_grep('/^(?:vorwissen|haengt)/u', $m));
pruefe('Antwortformat: Anfrage 2 mit Inhalten und „Wobei brauchst du am meisten Hilfe?“ vor WOZU (Entscheidung fragen), Anfrage 3 mit FORM (mehrere wählbar), Anfrage 4 mit PASST WENN',
    rest_schema()['required'] === ['inhalte', 'hinweis', 'haengt', 'wozu'] && form_schema()['required'] === ['umfang', 'form'] && passt_schema()['required'] === ['passt_wenn']
    && rest_schema()['required'] === array_keys(rest_schema()['properties']) && str_contains(form_schema()['properties']['form']['description'], 'mehrere wählbar')
    && str_contains(passt_schema()['properties']['passt_wenn']['description'], 'gewählten FORM')
    && str_contains(rest_schema()['properties']['haengt']['description'], 'frage leer') && FRAGE_DARF_LEER === ['inhalte', 'haengt', 'wozu', 'umfang', 'passt_wenn']
    && isset(rest_schema()['properties']['haengt']['properties']['anfang']) && rest_schema()['properties']['wozu']['required'][0] === 'schon'
    && str_contains(form_schema()['properties']['umfang']['description'], 'frage leer'));
$schein_text = fn(array $n, array $sch) => json_decode((string)schein_anfrage($n, $sch)['antwort']['content'][0]['text'], true);
$n2 = [['role' => 'user', 'content' => 'x'], ['role' => 'assistant', 'content' => 'y'], ['role' => 'user', 'content' => 'Gewählt: z']];
$n3 = [...$n2, ['role' => 'assistant', 'content' => 'y'], ['role' => 'user', 'content' => 'Gewählt: z']];
$schein2 = $schein_text($n2, rest_schema()) + $schein_text($n3, form_schema()) + $schein_text([...$n3, ['role' => 'assistant', 'content' => 'y'], ['role' => 'user', 'content' => 'Gewählt: FORM']], passt_schema());
pruefe('Schein-KI: Anfragen 2 bis 4 haben genau die Felder ihrer Antwortformate, die Frage zur Person drei Vorschläge in Ich-Form, „von vorn“ nur beim Lernen (Entscheidung fragen)', array_keys($schein2) === $rs['required'] && antwort_pruefen($schein2, $rs) === null
    && count($schein2['haengt']['vorschlaege']) === 3 && trim($schein2['haengt']['anfang']) === '' && trim(schein_rest('lernen')['haengt']['anfang']) !== '' && $nur_neu(antwort_maengel($schein2, $rs, 'präsentation englisch')) === []);
$leer_h = ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false];
pruefe('Prüfung: die Hilfe-Frage darf leer sein (Schritt entfällt), FORM nicht', antwort_pruefen(['haengt' => $leer_h] + $schein2, $rs) === null
    && antwort_pruefen(['haengt' => ['frage' => ' ', 'vorschlaege' => [['knopf' => 'x', 'satz' => 'x']]]] + $schein2, $rs) === null
    && antwort_pruefen(['form' => $leer_h] + $schein2, $rs) === 'Frage form'
    && antwort_pruefen(['haengt' => ['frage' => 'Wo?', 'betont' => 'Wo', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => []]] + $schein2, $rs) === 'Vorschläge haengt');
$wz_schon = antwort_glaetten(['wozu' => $leer_h + ['schon' => 'Ich bewerbe mich um diese Lehrstelle.']] + $schein2);
$wz_frage = antwort_glaetten(['wozu' => ['schon' => 'Ich lerne für die Schularbeit.'] + $schein2['wozu']] + $schein2);
$wz_ohne = antwort_glaetten(['wozu' => ['schon' => ' '] + $schein2['wozu']] + $schein2);
pruefe('Keine Frage zweimal (Entscheidungen ablauf, fragen): ist der Zweck schon beantwortet, kommt WOZU leer mit dem Satz in „schon“ (Schritt entfällt, die Seite übernimmt den Satz); „schon“ entscheidet auch neben einer Frage, ohne Satz bleibt die Frage',
    antwort_pruefen($wz_schon, $rs) === null && vorschlaege_fehlen($wz_schon, $rs) === [] && $wz_schon['wozu']['schon'] === 'Ich bewerbe mich um diese Lehrstelle.'
    && $wz_frage['wozu']['schon'] === 'Ich lerne für die Schularbeit.' && $wz_frage['wozu']['frage'] === '' && $wz_frage['wozu']['vorschlaege'] === [] && antwort_pruefen($wz_frage, $rs) === null
    && $wz_ohne['wozu']['schon'] === '' && $wz_ohne['wozu']['frage'] === $schein2['wozu']['frage'] && vorschlaege_fehlen(schein_rest('bewerbung'), rest_schema('lage')) === []
    && schein_rest('bewerbung')['wozu']['frage'] === '' && str_contains((string)file_get_contents("$paket/index.html"), "id==='wozu'?String((s.k2&&s.k2.wozu&&s.k2.wozu.schon)||'')"),
    json_encode([$wz_schon['wozu'], $wz_frage['wozu'], $wz_ohne['wozu']], JSON_UNESCAPED_UNICODE));
$gl = antwort_glaetten(['haengt' => ['frage' => '  ', 'betont' => 'x', 'warum' => 'y', 'empfohlen' => true, 'vorschlaege' => [['knopf' => 'a', 'satz' => 'a']]]] + $schein2);
pruefe('Glätten: leere Frage heißt keine Vorschläge, auch nicht aus einer anderen Antwort aufgefüllt', $gl['haengt'] === $leer_h
    && vorschlaege_auffuellen(['haengt' => $leer_h], ['haengt' => $schein2['haengt']])['haengt'] === $leer_h);
$erf = ['haengt' => ['frage' => 'Wobei brauchst du am meisten Hilfe?', 'betont' => 'Hilfe', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => [
    ['knopf' => 'Ich kann Brüche nicht kürzen', 'satz' => 'Ich kann Brüche nicht kürzen'], ['knopf' => 'Ich habe am Freitag einen Test', 'satz' => 'Ich habe am Freitag einen Test'],
    ['knopf' => 'Beim Erweitern komme ich durcheinander', 'satz' => 'Beim Erweitern komme ich durcheinander']]]] + $schein2;
$erf2 = ['haengt' => ['frage' => 'Wobei brauchst du am meisten Hilfe?', 'betont' => 'Hilfe', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => array_fill(0, 3, ['knopf' => 'Die Schularbeit macht mir Angst', 'satz' => 'Die Schularbeit macht mir Angst'])]] + $schein2;
$me = antwort_maengel($erf, $rs, 'mathe brüche');
$ae = antwort_absichern($erf, $rs, 'mathe brüche');
pruefe('Erfundenes: ein Termin oder Anlass bei der Hilfe-Frage ist ein Mangel und fällt weg, auch der letzte Vorschlag', (bool)preg_grep('/^haengt 2: erfundene Angabe \(freitag/u', $me)
    && maengel_neu_fragen($me) && array_column($ae['haengt']['vorschlaege'], 'knopf') === ['Ich kann Brüche nicht kürzen', 'Beim Erweitern komme ich durcheinander']
    && antwort_absichern($erf2, $rs, 'mathe brüche')['haengt']['vorschlaege'] === []
    && $nur_neu(antwort_maengel($erf, $rs, 'mathe brüche test am freitag')) === [] && $nur_neu(antwort_maengel($erf2, $rs, 'mathe brüche schularbeit')) === [],
    implode('; ', $me) . ' ' . json_encode($ae['haengt']['vorschlaege'], JSON_UNESCAPED_UNICODE));
$wunsch = ['haengt' => ['frage' => 'Wo?', 'betont' => 'Wo', 'warum' => 'w', 'empfohlen' => false, 'vorschlaege' => [['knopf' => 'Ich brauche eine Erklärung', 'satz' => 'Ich brauche eine Erklärung'],
    ['knopf' => 'Ich weiß nicht, wie man kürzt', 'satz' => 'Ich weiß nicht, wie man kürzt'], ['knopf' => 'Beim Erweitern komme ich durcheinander', 'satz' => 'Beim Erweitern komme ich durcheinander']]]] + $schein2;
pruefe('Baustein-Konzept: ein Wunsch an die KI ist kein „Wo hängst du?“, „ich weiß nicht, wie man …“ schon', array_values(preg_grep('/^haengt/u', antwort_maengel($wunsch, $rs, 'mathe'))) === ['haengt 1: Konzept: Wunsch gehört in AUFGABE (Ich brauche eine Erklärung)'],
    implode('; ', antwort_maengel($wunsch, $rs, 'mathe')));
pruefe('Unsicherheit: „weiß nicht“ allein ist Gesprächsrest, mit einer Sache danach Lage', preg_match('/' . MUSTER_UNSICHER . '/iu', 'weiß nicht') === 1 && preg_match('/' . MUSTER_UNSICHER . '/iu', 'keine ahnung') === 1
    && preg_match('/' . MUSTER_UNSICHER . '/iu', 'weiß nicht was ich nehmen soll') === 1 && preg_match('/' . MUSTER_UNSICHER . '/iu', 'Ich weiß nicht, wie man Brüche erweitert') === 0
    && preg_match('/' . MUSTER_UNSICHER . '/iu', 'keine ahnung was ein bruch ist') === 0);
pruefe('PASST WENN (Entscheidung passt-wenn): jeder angebotene Punkt zeigt für sich, ob die Antwort beim WOZU oder bei der Schwierigkeit hilft; kein Punkt nur zur Ordnung oder nur zum Stoff ohne Bezug',
    str_contains($sp_pw = (string)file_get_contents("$wurzel/prompts/system-prompt.txt"), 'Die Person wählt oft nur einen Punkt. Darum muss jeder Punkt für sich zeigen')
    && str_contains($sp_pw, 'die FORM und ECKDATEN nicht schon nennen, auch nicht mit anderen Worten') && str_contains($sp_pw, 'Höchstens einer ist formal'));
pruefe('Deutung (Entscheidung nichts-geht-verloren): ein Nebensatz mit Fragewort bleibt beim Satz davor, der Bezug davor geht nicht als Erzählung verloren',
    deuten_saeubern('ich weiß bei textaufgaben, wie ich anfange') === 'ich weiß bei textaufgaben, wie ich anfange'
    && deuten_teilsaetze_mit_nebensatz('ich weiß bei textaufgaben, wie ich anfange. passt') === ['ich weiß bei textaufgaben, wie ich anfange', 'passt']
    && deuten_teilsaetze('ich weiß bei textaufgaben, wie ich anfange') === ['ich weiß bei textaufgaben', 'wie ich anfange']
    && deuten_saeubern('wenn ich sehe, was ich ändern soll') === 'wenn ich sehe, was ich ändern soll' && deuten_saeubern('ich bin so nervös') === ''
    // Gegenprüfung: Verweis auf das Gespräch mit „dir/du“ und Nummern davor bleiben getrennt, der Sachsatz geht nicht verloren
    && deuten_saeubern('übungen zu brüchen, wie ich sie dir gestern gezeigt hab') === 'übungen zu brüchen'
    && deuten_saeubern('ein quiz über die römer, wie ich es dir vorher beschrieben hab') === 'ein quiz über die römer'
    && deuten_saeubern('mach du mir einen lernplan für die mathe sa, wie ich ihn letztes mal hatte') !== ''
    && deuten_saeubern('gedichtanalyse für deutsch, was ich dir vorher geschrieben hab') === 'gedichtanalyse für deutsch'
    && !str_contains(deuten_saeubern('1 und 3, was ich vorher gesagt hab', [1, 2, 3]), '3,'),
    deuten_saeubern('ich weiß bei textaufgaben, wie ich anfange'));
$g5 = fn(string $hg) => konzept_maengel(['AUFGABE' => 'Erstell mir Folien.', 'WOZU' => 'Für das Referat.', 'HINTERGRUND' => $hg, 'FORM' => 'Erstell 5 Folien.', 'PASST WENN' => 'Es sind 5 Folien.']);
$g5z = fn(string $lage) => zuordnung_gespraechsrest(['aufgabe' => 'x', 'wozu' => 'x', 'lage' => $lage, 'stoff' => [], 'form' => 'x', 'passt_wenn' => []]);
pruefe('Gesprächsrest (G5): Vermerk und Zuordnung urteilen nach derselben Definition (GESPRAECHSREST); Lage mit Gegenstand ist in beiden kein Rest, Unsicherheit ohne Gegenstand in beiden',
    $g5('Ich weiß nicht, wie ich anfangen soll.') === [] && $g5z('Ich weiß nicht, wie ich anfangen soll.') === []
    && $g5('Ich weiß nicht immer, welches Konto ich nehme.') === [] && $g5z('Ich habe keine Ahnung von Brüchen.') === [] && $g5('Ich habe keine Ahnung von Brüchen.') === []
    && $g5('Mir ist alles egal. Keine Ahnung.') !== [] && $g5z('Mir ist alles egal. Keine Ahnung.') !== [] && $g5z('Ich weiß nicht so genau.') !== [] && $g5('Ich weiß nicht so genau.') !== []
    && !preg_grep('/Unsicherheit/u', array_keys(array_merge(...array_values(KONZEPT_REGELN)))) && preg_match('/' . MUSTER_UNSICHER . '/iu', 'weiß nicht was ich nehmen soll') === 1,
    json_encode([$g5('Ich weiß nicht, wie ich anfangen soll.'), $g5('Mir ist alles egal. Keine Ahnung.')], JSON_UNESCAPED_UNICODE));
$sp17 = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
pruefe('System-Prompt (Entscheidung fragen): eine Frage zur Person statt „Was kannst du schon?“ und „Wo hängst du?“; was sie fragt, hängt von der Art der AUFGABE ab, sonst leer (Entscheidung fragen); FORM kombinierbar',
    !str_contains($sp17, "\n## vorwissen\n") && str_contains($sp17, "\n## haengt\n") && str_contains($sp17, 'sinngemäß „Wobei brauchst du am meisten Hilfe?“')
    && str_contains($sp17, 'warum sinngemäß „Dann hilft dir die KI genau dort.“') && str_contains($sp17, 'Entfällt sie, bleibt auch anfang leer; anfang gibt es nur bei lernen und entscheidung.')
    && str_contains($sp17, 'anfang: die Möglichkeit für jemanden, der ganz von vorn anfängt') && str_contains($sp17, '„Wie hältst du dein Referat?“')
    && str_contains($sp17, '„Was muss der Plan berücksichtigen?“') && str_contains($sp17, '„Was muss auf jeden Fall drauf?“') && str_contains($sp17, 'worauf die KI achten soll, fragen schon die Inhalte') && str_contains($sp17, 'Die Antwort kommt in den HINTERGRUND und steht in der Zeile WAS DIE KI ÜBER MICH WISSEN SOLL, auch wenn sie keine Schwäche nennt; FORM und PASST WENN greifen sie auf')
    && str_contains($sp17, 'so dass jede Kombination zusammenpasst'));
pruefe('System-Prompt: lebensnahe Vorschläge (echte Wahl statt Lückenfüller, ganzer Arbeitsauftrag, Art der AUFGABE trägt die späteren Schritte, Lernmuster nur beim Lernen, keine Wochentage)',
    str_contains($sp17, 'kein Lückenfüller') && str_contains($sp17, 'Jeder Vorschlag liefert das ganze Ergebnis') && str_contains($sp17, 'Bestimm zuerst die Art der AUFGABE')
    && str_contains($sp17, 'Übungen und Lösungen nur beim Lernen') && !preg_match('/montag|dienstag|mittwoch|donnerstag|freitag|samstag|sonntag/iu', $sp17)
    && str_contains((string)file_get_contents("$wurzel/prompts/zuordnen.txt"), 'Übungsaufgaben und Lösungen getrennt am Ende nur, wenn AUFGABE oder Form Übungen verlangen'));
// Prompt: die Antwort auf „Wobei brauchst du am meisten Hilfe?“ im HINTERGRUND in Ich-Form, nach der Lage, vor dem Stoff; FORM aus mehreren Sätzen
$w17 = ['aufgabe' => 'Erstell mir ein Übungsblatt.', 'wozu' => 'Ich lerne damit für den Test.', 'form' => 'Genau 10 Aufgaben. Lösungen am Ende. Als PDF zum Ausdrucken.',
    'klasse' => '4. Klasse Mittelschule', 'hintergrund_satz' => 'Es geht um Mathe.', 'inhalte' => ['Brüche kürzen'],
    'haengt' => ['Ich weiß nicht, wie man Brüche erweitert', 'beim gleichnamig machen komm ich durcheinander'], 'eigener_text' => '', 'passt_wenn' => ['Jede Lösung zeigt den Rechenweg'], 'beispiel' => ''];
$p17 = prompt_bauen($w17);
pruefe('Prompt: HINTERGRUND mit Klasse, Lage, wobei ich am meisten Hilfe brauche, dann die Angaben; FORM mit allen gewählten Teilen', bau_pruefen($w17) === null
    && str_contains($p17, 'HINTERGRUND: Ich gehe in Österreich in die 8. Schulstufe (4. Klasse Mittelschule). Es geht um Mathe. Ich weiß nicht, wie man Brüche erweitert. Beim gleichnamig machen komm ich durcheinander. Halte dich an diese Angaben: Brüche kürzen.')
    && str_contains($p17, 'FORM: Genau 10 Aufgaben. Lösungen am Ende. Als PDF zum Ausdrucken.') && prompt_luecken($p17) === [] && konzept_maengel($p17) === [], $p17 . ' ' . implode('; ', konzept_maengel($p17)));
pruefe('Prompt: ohne Antwort auf die Hilfe-Frage wie bisher; das Altfeld vorwissen älterer Stände kommt weiter in den HINTERGRUND', prompt_bauen(['haengt' => []] + $w17) === prompt_bauen(array_diff_key($w17, ['haengt' => 1]))
    && !str_contains(prompt_bauen(['haengt' => []] + $w17), 'Ich weiß nicht') && str_contains(prompt_bauen(['vorwissen' => ['Ich kann Brüche kürzen']] + $w17), 'Es geht um Mathe. Ich kann Brüche kürzen.'));
pruefe('Bau: die Hilfe-Frage (und das Altfeld vorwissen) nur als Listen kurzer Texte', bau_pruefen(['vorwissen' => 'Ich kann was'] + $w17) === 'vorwissen' && bau_pruefen(['haengt' => [['x']]] + $w17) === 'haengt'
    && bau_pruefen(['haengt' => array_fill(0, 13, 'x')] + $w17) === 'haengt' && bau_pruefen(['vorwissen' => ['a' => 'x']] + $w17) === 'vorwissen');
$ze = zuordnen_eingabe($w17, 'brüche hü');
pruefe('Zuordnung: bekommt die Hilfe-Antwort je Zeile, prüft sie mit (Zahlen, Wörter), schreibt sie in die Lage', str_contains($ze, "Schritt WAS DIE KI ÜBER MICH WISSEN SOLL (je Zeile eine Angabe; Lage für lage, form greift sie auf):\n- Ich weiß nicht, wie man Brüche erweitert\n- beim gleichnamig machen komm ich durcheinander\nSchritt WOZU")
    && !str_contains($ze, 'WAS ICH SCHON KANN') && in_array('Ich weiß nicht, wie man Brüche erweitert', zuordnung_eingaben($w17), true) && str_contains(zuordnen_schema()['properties']['lage']['description'], 'am meisten Hilfe')
    && str_contains((string)file_get_contents("$wurzel/prompts/zuordnen.txt"), "## lage\nDie Lage der Person in Ich-Form, dazu wobei sie am meisten Hilfe braucht"));
$sz17 = schein_zuordnung($ze);
pruefe('Schein-Zuordnung: die Hilfe-Antwort landet als Sätze in der Lage', $sz17['lage'] === 'Es geht um Mathe. Ich weiß nicht, wie man Brüche erweitert. Beim gleichnamig machen komm ich durcheinander.', $sz17['lage']);
$wk = ['haengt' => ['bei der kommaverschiebung']] + $w17;
$zv = zuordnung_glaetten(['lage' => 'Es geht um Mathe. Ich kann Brüche kürzen.'] + $sz17, $wk);
pruefe('Server-Prüfung: fehlt ein selbst getipptes „Wo hängst du?“ in der Zuordnung, ist das ein Befund (Wort verloren)', $zv !== null
    && zuordnung_getippt_verloren($wk, 'brüche hü', zuordnung_prompt($wk, $zv)) === ['EINGABEN: „kommaverschiebung“ fehlt (steht nirgends im Prompt)']
    && zuordnung_getippt_verloren($wk, 'brüche hü', zuordnung_prompt($wk, schein_zuordnung(zuordnen_eingabe($wk, 'brüche hü')))) === [],
    json_encode([$zv, zuordnung_getippt_verloren($wk, 'brüche hü', zuordnung_prompt($wk, (array)$zv))], JSON_UNESCAPED_UNICODE));
// Deutung: die neuen Schritte stehen in der Reihenfolge der Seite, gehören zum HINTERGRUND und haben eine Erklärung
$h4 = [...$schein2['haengt']['vorschlaege'], ['knopf' => 'Ich fange bei null an', 'satz' => 'Ich fange bei null an']];
pruefe('Deutung: Schritte in der Reihenfolge der Seite (ohne vorwissen, Entscheidung fragen), HINTERGRUND, Erklärung bei einer Gegenfrage; die Hilfe-Frage hat bis zu vier Vorschläge',
    array_keys(DEUTEN_SCHRITTE) === ['aufgabe', 'inhalte', 'haengt', 'wozu', 'form', 'passt_wenn', 'beispiel']
    && !isset(DEUTEN_SCHRITT_BAUSTEIN['vorwissen']) && DEUTEN_SCHRITT_BAUSTEIN['haengt'] === 'hintergrund' && !defined('ERKLAERUNG_VORWISSEN') && defined('ERKLAERUNG_HAENGT')
    && deuten_anfrage_pruefen(['schritt' => 'haengt', 'frage' => 'Wo?', 'vorschlaege' => $h4, 'gewaehlt' => ['inhalte' => 'Big Ben'], 'eingabe' => '1 und beim reden'] ) === null
    && deuten_anfrage_pruefen(['schritt' => 'haengt', 'frage' => 'Wo?', 'vorschlaege' => [...$h4, $h4[0]], 'gewaehlt' => ['inhalte' => 'Big Ben'], 'eingabe' => '1'] ) !== null
    && deuten_anfrage_pruefen(['schritt' => 'form', 'frage' => 'Wie?', 'vorschlaege' => $h4, 'gewaehlt' => [], 'eingabe' => '1'] ) !== null
    && deuten_anfrage_pruefen(['schritt' => 'vorwissen', 'frage' => 'Wo?', 'vorschlaege' => $schein2['haengt']['vorschlaege'], 'gewaehlt' => [], 'eingabe' => '1'] ) !== null
    && deuten_ziel('ich weiß nicht, wie man kürzt', 'haengt', '') === '');
pruefe('Nachbau der Seite: „weiß nicht“ und „weiß noch nicht“ bei der Hilfe-Frage heißt keiner, ohne Hinweis; Nummern wählen mehrere', eingabe_lokal('haengt', $schein2['haengt'], 'weiß nicht', true) === ['wert' => [], 'zeig' => '', 'hinweis' => '', 'schnell' => false, 'nr' => null]
    && eingabe_lokal('haengt', $schein2['haengt'], 'weiß noch nicht', true) === ['wert' => [], 'zeig' => '', 'hinweis' => '', 'schnell' => false, 'nr' => null]
    && eingabe_lokal('haengt', $schein2['haengt'], 'fertig', true)['wert'] === [] && eingabe_lokal('form', $schein2['form'], '1 und 3', true)['wert'] === [$schein2['form']['vorschlaege'][0]['satz'], $schein2['form']['vorschlaege'][2]['satz']]);
// Seite: Schritte, Weiter überall, aria-pressed, FORM-Sätze zusammen, Stand-Schlüssel neu
pruefe('Seite (Entscheidung ablauf): Stichwort und Eckdaten nach der AUFGABE, Inhalte bis WOZU aus Anfrage 2, FORM (mehrere wählbar) und PASST WENN aus Anfrage 3',
    str_contains($seite, "{id:'stichwort',quelle:1,fakt:'luecke',") && str_contains($seite, "{id:'eckdaten',quelle:1,fakt:'eckdaten',")
    && str_contains($seite, "{id:'inhalte',quelle:2,ring:[2,'HINTERGRUND',") && !str_contains($seite, "{id:'vorwissen',") && str_contains($seite, "{id:'haengt',quelle:2,ring:[2,'HINTERGRUND',")
    && str_contains($seite, "{id:'form',quelle:3,ring:[4,'FORM','danach: PASST WENN, EHRLICHKEIT ist fix'],mehr:true,keinTop:true}") && str_contains($seite, "{id:'passt_wenn',quelle:4,")
    && str_contains($seite, 'function entfaellt(sch)') && str_contains($seite, 'function ringVon(i)'));
preg_match('/const SCHRITTE=\[(.*?)\n\];/s', $seite, $sr);
preg_match_all("/\{id:'(\w+)',[^\n]*?ring:\[(\d),'([A-ZÄÖÜ ]+)'/u", $sr[1] ?? '', $rr, PREG_SET_ORDER);
$ringe = array_map(fn($x) => (int)$x[2], $rr);
$sortiert = $ringe; sort($sortiert);
pruefe('Ring (Entscheidung fragen): angezeigter Fortschritt zählt nur vorwärts, die Zahlen steigen in der Reihenfolge der Schritte nie ab; Stichwort und Eckdaten zählen zur AUFGABE',
    count($rr) === 10 && end($rr)[1] === 'ergaenzung' && end($rr)[3] === 'ZUM SCHLUSS' && $ringe === $sortiert && $rr[1][3] === 'AUFGABE' && $rr[2][1] === 'eckdaten' && $rr[2][3] === 'AUFGABE'
    && str_contains($seite, "return [sch.ring[0],sch.ring[1],'danach: '+n.ring[1]]}"), json_encode($ringe));
pruefe('Seite: jeder Schritt mit Weiter und aria-pressed, Antippen markiert nur, Siegel v9, neuer Stand-Schlüssel (Entscheidung fragen: pb_stand8)', str_contains($seite, 'data-i="${i}" aria-pressed="${an[i]}">') && !str_contains($seite, "sch.mehr?'aria-pressed")
    && str_contains($seite, 'h+=`<button type="button" class="kopier" data-weiter ${sch.leerGeht||an.some(x=>x)?\'\':\'disabled\'}>') && str_contains($seite, "'pb_stand8'") && str_contains($seite, "['pb_stand8','pb_stand7','pb_stand6','pb_stand5','pb_stand4',") && !str_contains($seite, "waehlen(sch,v[+b.dataset.i])")
    && str_contains($server_quelle, "'verlauf-v9|'"));
pruefe('Seite: Fußzeile Variante A mit drei Kacheln (Was ist malziPROMPT?, Kurzanleitung, Handbuch), davor das Kästchen des Zählers, darunter Rechtliches', (bool)preg_match('~<footer class="fuss"><p class="zahl-bau" id="zahl-bau" hidden></p><nav class="kacheln"[^>]*><a class="kachel" id="fuss-ueber" href="\#ueber">.*<b>Was ist malzi&shy;PROMPT\?</b></a><a class="kachel" href="dokumente/prompts-in-bausteinen-kurzanleitung\.pdf"[^>]*>.*<b>Kurz&shy;anleitung</b><i>PDF</i></a><a class="kachel" href="dokumente/prompts-in-bausteinen-konzept-und-belege\.pdf"[^>]*>.*<b>Hand&shy;buch</b><i>PDF</i></a></nav><div class="recht">.*</footer>~su', $seite)
    && !str_contains($seite, 'class="mehr"') && !str_contains($seite, 'mehrLink'));
foreach (['datenschutz', 'impressum'] as $sn) {
    $sh = (string)file_get_contents("$paket/$sn.html");
    pruefe("$sn: dieselbe Fußzeile, die erste Kachel führt zu ./#ueber", str_contains($sh, '<a class="kachel" id="fuss-ueber" href="./#ueber">') && substr_count($sh, 'class="kachel"') === 3);
}
// Rechtstexte: Ihr „Stand“ gehört zum Inhalt der Vorlage. Stand und Prüfsumme stehen zusammen in tests/hilfen/rechtstexte.json; wer die
// Vorlage ändert, wird hier rot, bis er den Stand neu gesetzt und den Eintrag nachgezogen hat. Hängt nicht an Git (gilt auch im Archiv).
$monate = ['Januar' => 1, 'Februar' => 2, 'März' => 3, 'April' => 4, 'Mai' => 5, 'Juni' => 6, 'Juli' => 7, 'August' => 8, 'September' => 9, 'Oktober' => 10, 'November' => 11, 'Dezember' => 12];
$rt_soll = json_decode((string)file_get_contents(TESTS . '/hilfen/rechtstexte.json'), true);
foreach (['datenschutz' => 'Datenschutz', 'impressum' => 'Impressum'] as $rt_s => $rt_name) {
    $rt_v = "web/$rt_s-vorlage.html";
    preg_match('~<p class="stand">[^<]*Stand: (\d{1,2})\. (\p{L}+) (\d{4})</p>~u', (string)file_get_contents("$paket/$rt_s.html"), $rt_m);
    $rt_stand = isset($rt_m[2], $monate[$rt_m[2]]) ? sprintf('%04d-%02d-%02d', $rt_m[3], $monate[$rt_m[2]], $rt_m[1]) : '';
    $rt_sha = hash_file('sha256', "$wurzel/$rt_v");
    pruefe("$rt_name: Vorlage unverändert seit dem eingetragenen Stand, sonst Stand neu setzen und tests/hilfen/rechtstexte.json nachziehen",
        ($rt_soll[$rt_v]['sha256'] ?? '') === $rt_sha, "Prüfsumme $rt_sha");
    pruefe("$rt_name: Stand-Datum lesbar und gleich dem eingetragenen", $rt_stand !== '' && $rt_stand === ($rt_soll[$rt_v]['stand'] ?? ''), "Stand $rt_stand");
}
pruefe('Datenschutz: Kurzwert als pseudonym beschrieben, mit Schlüssel prüfbar, gelöscht mit der ersten Anfrage an die KI an einem der folgenden Tage, ohne Anfrage länger (nicht „nicht zurückrechnen“)',
    preg_match('/\S hat den Schlüssel und könnte damit prüfen/u', $sh = (string)file_get_contents("$paket/datenschutz.html")) === 1 && !str_contains($sh, '{{') && str_contains($sh, 'Gelöscht wird er mit der ersten Anfrage an die KI an einem der folgenden Tage')
    && str_contains($sh, 'bleibt er bis dahin gespeichert')
    && !str_contains($sh, 'nicht zurückrechnen') && !str_contains($sh, 'gelöscht beim Tageswechsel'));
pruefe('Seite: zurück in jedem Schritt (auf der AUFGABE zur Idee), ohne Anfrage; neue AUFGABE setzt Verlauf und Siegel auf den Stand vor Anfrage 2', str_contains($seite, "let h=kopf()+ZURUECK()+ring(") && str_contains($seite, 'aria-label="Einen Schritt zurück"')
    && str_contains($seite, 's.verlauf=s.verlauf.slice(0,2);s.siegel=s.siegel.slice(0,1);s.k2Nr=(s.k2Nr||0)+1') && str_contains($seite, "if(s.schritt<1) return zurIdee(s.idee||'',s.ideeKnopf);"));
pruefe('Seite: zurück auch auf Idee (zur Klassenwahl, frisch wie beim Start), fertigem Prompt (zum letzten Schritt, Prompt aus dem Stand), Code- und Schluss-Bildschirm; nur nicht auf der Klassenwahl',
    str_contains($seite, 'zeige(`${kopf()}${ZURUECK()}${ring([1,\'AUFGABE\',\'danach: HINTERGRUND\'],rein)}') && str_contains($seite, "addEventListener('click',zurKlasse)")
    && str_contains($seite, 'zeige(`${kopf()}${ZURUECK()}${ring([7,\'Fertig\',\'alle 7 Bausteine drin\'])}') && str_contains($seite, "addEventListener('click',zurFertig)")
    && str_contains($seite, 'delete s.prompt;s.schritt=j;s.rueck=0;s.schnell=false;') && substr_count($seite, 'zeige(`${kopf()}${ZURUECK()}${ring(ringVorFehler())}') === 2
    && (bool)preg_match('~function klassenBildschirm\(\)\{\s*zeige\(`\$\{kopf\(\)\}<h2>~', $seite) && str_contains($seite, "if(wechselt) return;\n  const l=abbrechen();if(l&&l.idee)return zurIdee(l.idee.text,l.idee.knopf);\n  start();"));
pruefe('Seite: zurück und Logo brechen eine laufende Anfrage ab, späte Antworten zählen nicht', str_contains($seite, "e.preventDefault();abbrechen();start()")
    && substr_count($seite, 'if(vorbei(l)) return') >= 5 && substr_count($seite, 'l.stopp.signal') >= 4 && !str_contains($seite, 'if(beschaeftigt||!s) return;'));
pruefe('Seite: Anfrage 2 in zwei Teilen hängt an einem Abbruch (k2Weg), Warten auf einen Teil bricht zurück ab, ohne den Teil zu stoppen; nach Fehler bei einer Knopf-Idee bleibt das Feld leer',
    str_contains($seite, 'hinten(nachrichten,siegel,t,k2Stopp)') && str_contains($seite, 'await api({nachrichten,siegel,teil,...mitFakten(teil),klasse:s.klasse,code:code()},stopp.signal)')
    && (bool)preg_match('/async function hole2\(t\)\{.*?const l=anfrageLos\(\);ladeAnzeige\(zuletzt\(\)\);await lauf;\s*if\(vorbei\(l\)\) return false;/s', $seite)
    && str_contains($seite, 'const zur=zurVorFehler(s?null:anzeige,!s&&!!knopf);') && str_contains($seite, 'if(ideeText) return zurIdee(ideeText,knopf);')
    && str_contains($seite, '()=>idee(text,knopf),undefined,knopf)'));
pruefe('Seite: Mehrfachauswahl mit Kästchen und „Mehrere möglich“', str_contains($seite, '.opt .n.q{border-radius:7px}') && str_contains($seite, '<span>Mehrere möglich</span>'));
// über den Server: Schein-KI bis zum Prompt, Mistral-Attrappe ohne Lernen (Schritt entfällt)
$o = kopie_mit([]); [$p17, $url] = server($o);
$g17 = vier_anfragen($url, 'präsentation englisch');
$e1 = $g17['d1'];
$a17 = $g17['k'];
$b17 = ['aufgabe' => $e1['antwort']['aufgabe']['vorschlaege'][0]['satz'], 'klasse' => TEST_KLASSE, 'inhalte' => ['Big Ben'], 'hintergrund_satz' => $e1['antwort']['hintergrund_satz'],
    'eigener_text' => '', 'haengt' => [$a17['haengt']['vorschlaege'][0]['satz'] ?? '', 'mir fehlt der Schluss'],
    'wozu' => $a17['wozu']['vorschlaege'][0]['satz'] ?? '', 'form' => implode(' ', array_map(fn($v) => satz_punkt($v['satz']), array_slice($a17['form']['vorschlaege'] ?? [], 0, 2))),
    'passt_wenn' => [$a17['passt_wenn']['vorschlaege'][1]['satz'] ?? ''], 'beispiel' => ''];
[$s, $e3] = anfrage($url, ['nachrichten' => [...$g17['verlauf'], ['role' => 'user', 'content' => json_encode($b17, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g17['siegel']]);
$pz = (string)($e3['antwort']['prompt'] ?? '');
pruefe('Server (Schein-KI): Anfrage 2 liefert die Hilfe-Frage, der Schluss baut die Antwort in den HINTERGRUND, FORM mit zwei Teilen', $s === 200 && ($e3['antwort']['geschliffen'] ?? null) === true
    && str_contains($pz, 'Die Präsentation ist für Englisch. Ich spreche frei mit Stichwortkarten. Mir fehlt der Schluss.') && str_contains($pz, 'FORM: Höchstens 5 Stichpunkte pro Folie, Sprechtext darunter. Wenige Folien mit Bildideen.'), "Status $s " . json_encode($e3, JSON_UNESCAPED_UNICODE));
proc_terminate($p17);
$attr17 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr17); $lauf_ordner[] = $attr17;
copy(TESTS . '/mistral_attrappe.php', "$attr17/index.php");
[$pa17, $attr17_url] = server($attr17);
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => str_replace('/api.php', '/index.php', $attr17_url), 'herkunft_tageslimit_eur' => 0, 'tageslimit_eur' => 0]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p17m, $url] = server($o);
[$s, $f1] = anfrage($url, $start('flohmarkt plakat'));
$vf17 = [['role' => 'user', 'content' => 'flohmarkt plakat'], ['role' => 'assistant', 'content' => $f1['inhalt']], ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]];
[$s, $f2] = anfrage($url, ['nachrichten' => $vf17, 'siegel' => [$f1['siegel']]]);
pruefe('Server (Mistral-Attrappe): ohne eigenes Tun ist die Hilfe-Frage leer und gültig, WOZU bleibt, kein Vorwissen mehr', $s === 200 && ($f2['antwort']['haengt'] ?? null) == $leer_h
    && count($f2['antwort']['wozu']['vorschlaege'] ?? []) === 3 && !isset($f2['antwort']['vorwissen']), "Status $s " . json_encode($f2['antwort'] ?? $f2, JSON_UNESCAPED_UNICODE));
proc_terminate($p17m); proc_terminate($pa17);
