<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 33

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Fehlerkarte S4 und S5: Grundsätze statt Satzzeichen, Einzelwort und Wortanfang ----------
// Je Grundsatz ein Fall, der greifen muss, und einer, der nicht greifen darf. Erfundene Sätze.
echo "\nFehlerkarte S4 und S5\n";
pruefe('S5 Klammer greift nicht: eine Aufzählung in Klammern nennt Inhalte und ist keine Erzählung',
    !in_array('Erzählung', $kf('Die Antwort nennt jede Ursache (Erfindungen, Fabriksystem, soziale Folgen, Arbeiterbewegung).', 'passt_wenn'), true)
    && !in_array('Erzählung', $kf('Jeder Teil kommt vor (Ablauf, Chloroplasten, Bedeutung für die Umwelt).', 'passt_wenn'), true),
    json_encode($kf('Die Antwort nennt jede Ursache (Erfindungen, Fabriksystem, soziale Folgen, Arbeiterbewegung).', 'passt_wenn'), JSON_UNESCAPED_UNICODE));
pruefe('S5 Klammer greift: eine Erzählung in Klammern bleibt ein Gesprächsrest, auch mit Kommas, wenn sie über die Person spricht',
    in_array('Erzählung', $kf('Gib mir die Übungen (ich war die ganze Woche krank und habe nichts mitbekommen).', 'form'), true)
    && in_array('Erzählung', $kf('Gib mir die Übungen (ich war krank, mein Heft ist weg, die Lehrerin hat nichts gesagt).', 'form'), true));
pruefe('S5 Zweck greift nicht: ein Grund („weil ich …“) ist Lage, eine Folge über die Antwort („sodass jede Lösung …“) kein Ziel der Person',
    !in_array('Zweck', $kf('Ich brauche Hilfe, weil ich zu viel Stoff habe.', 'hintergrund'), true)
    && !in_array('Zweck', $kf('Gib mir die Lösungen am Ende, sodass jede Lösung alle sechs Formen enthält.', 'form'), true));
pruefe('S5 Zweck greift: ein Ziel der Person („damit ich …“, „sodass ich …“, „um mich … vorzubereiten“) gehört ins WOZU',
    in_array('Zweck', $kf('Ich lerne Vokabeln, damit ich die Schularbeit schaffe.', 'hintergrund'), true)
    && in_array('Zweck', $kf('Erklär jeden Schritt, sodass ich die Umformung nachvollziehen kann.', 'form'), true)
    && in_array('Zweck', $kf('Mach mir einen Plan, um mich auf den Lauf vorzubereiten.', 'aufgabe'), true));
pruefe('S5 Verteilung greift nicht: „alle 5 Inhalte“ nennt die Gesamtheit; greift: „alle 2 Tage“ ist ein Takt, „je Folie 3 Stichpunkte“ verteilt',
    zuordnung_verteilt(['Alle 5 Inhalte sind erklärt.']) === [] && zuordnung_verteilt(['Wiederhole die Vokabeln alle 2 Tage.']) === [['2']]
    && zuordnung_verteilt(['Gib mir je Folie 3 Stichpunkte.']) === [['3']]);
$w_wort = $gw(['form' => 'Gib mir 10 Übungen ohne Erklärungen.']);
$m_wort = $gm($gz(['form' => 'Gib mir 10 Übungen. Vermeide unnötige Details in den Übungen.']), $w_wort);
pruefe('S5 Meldung nennt den Satzteil der Verneinung, nie den Wortanfang ihrer Sache; die Reparatur findet damit den Satz',
    preg_grep('/^Verneinung ohne Vorlage \(„[^“]*Details[^“]*“\)$/u', $m_wort) !== [] && preg_grep('/„detai“/u', $m_wort) === [], json_encode($m_wort, JSON_UNESCAPED_UNICODE));
$w_slang = $gw(['eckdaten_eigen' => 'kurz bro', 'aufgabe' => 'eigentl brauch ich ne zsmfassung zu vulkanen']);
$p_slang = 'AUFGABE: Erstell mir eine kurze Zusammenfassung über Vulkane.';
pruefe('S5 Eingabewort greift nicht: Slang ohne Inhalt („bro“) und die richtig geschriebene Form („zsmfassung“ als „Zusammenfassung“) fehlen nicht',
    preg_grep('/„bro“|„zsmfassung“/u', [...zuordnung_verschwunden($w_slang, 'vulkane', $p_slang), ...zuordnung_getippt_verloren($w_slang, 'vulkane', $p_slang)]) === [],
    json_encode([...zuordnung_verschwunden($w_slang, 'vulkane', $p_slang), ...zuordnung_getippt_verloren($w_slang, 'vulkane', $p_slang)], JSON_UNESCAPED_UNICODE));
pruefe('S5 Eingabewort greift: ein getipptes Hauptwort, das wirklich fehlt, bleibt gemeldet',
    preg_grep('/„lavaentstehung“ fehlt/u', zuordnung_getippt_verloren($gw(['aufgabe' => 'zusammenfassung über vulkane und lavaentstehung']), 'vulkane', $p_slang)) !== []);
$d_stoff = $gb($gz(['aufgabe' => 'Erstell mir einen Lernzettel über den Aufbau eines Vulkans und die Arten von Ausbrüchen.']), $gw());
$d_frage = zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $gz(), $d_stoff)[2]['content'];
pruefe('S5 Nachfrage „steht schon in“ nennt den Zielbaustein und erlaubt nie, die Angabe ganz zu streichen',
    preg_grep('/steht schon in .*; Ort: die Inhalte stehen nur im Stoff \(HINTERGRUND\)/u', $d_stoff) !== []
    && preg_grep('/^HINTERGRUND: Angabe steht schon in WOZU .*; Ort: der Zweck steht nur im WOZU/u', $b_lage) !== []
    && str_contains($d_frage, 'Streich sie nie aus dem Ort, den die Meldung nennt') && !str_contains($d_frage, 'nimm sie aus dem anderen heraus'),
    json_encode([$d_stoff, $b_lage], JSON_UNESCAPED_UNICODE));
$f_ein = $gb($gz(['form' => 'Gib mir 10 Quizfragen.', 'passt_wenn' => ['Es sind 10 Quizfragen.', 'Jede Quizfrage betrifft den Aufbau eines Vulkans.', 'Jede Quizfrage hat eine Antwort.']]), $gw(['form' => '10 Quizfragen.']));
pruefe('Formaler Prüfpunkt: einer, der ein Merkmal aus FORM prüft, ist keine Doppelung (BAUSTEIN_DOPPELT); die Anweisung erlaubt höchstens einen',
    preg_grep('/^PASST WENN:.*steht schon|an zwei Orten/u', $f_ein) === [] && str_contains(BAUSTEIN_DOPPELT, 'ein Merkmal als Anweisung in FORM und als Prüfpunkt in PASST WENN')
    && str_contains($zu20, 'Angetippte Prüfpunkte setzt der Server wörtlich') && str_contains($zu20, 'nie einen formalen, also einen, der') && str_contains($sp20, 'Höchstens einer ist formal'),
    json_encode($f_ein, JSON_UNESCAPED_UNICODE));
pruefe('S4 Erfundenes: jeder Satz außer dem Fachwissen hat eine Eingabe als Vorlage, Handwerk ordnet nur und setzt keine Bedingung, Verneinung, Wertung oder Zweck',
    str_contains($zu20, 'und erst_fragen hat jeder Satz eine Eingabe als Vorlage') && str_contains($zu20, 'Handwerk setzt keine Bedingung, keine Verneinung, keine Grenze, keine Wertung und keinen Zweck dazu')
    && str_contains($zu20, 'Dein eigenes Wissen zur Sache steht nur in fachwissen') && !str_contains($zu20, 'Dazu Punkte, was die Antwort erklären, zeigen oder enthalten muss'));
// Lehrplan (Entscheidung klassenwahl-und-lehrplan): Anfrage 2 bekommt den Auszug der Klasse, der Server setzt die Herkunft nur bei einem Fach aus dem Auszug und genug Knöpfen daraus
$lp_o = "$paket/intern";
$lp_k = klassenwahl_wert('Mittelschule', 3);
$lp_n = [['role' => 'user', 'content' => 'mathe schularbeit gleichungen'], ['role' => 'assistant', 'content' => '{}'], ['role' => 'user', 'content' => 'Erklär mir Gleichungen.']];
$lp_v = ki_verlauf($lp_n, $lp_k, $lp_o);
$lp_d = fn(string $fach, array $k) => lehrplan_ergaenzen(['inhalte' => ['vorschlaege' => array_map(fn($x) => ['knopf' => $x], $k), 'lehrplan' => $fach]], $lp_n, $lp_k, $lp_o)['inhalte'];
$lp_gut = $lp_d('Mathematik', ['Gleichungen umformen', 'Terme vereinfachen', 'Textaufgaben']);
$lp_ber = ki_verlauf($lp_n, klassenwahl_wert('Berufsschule', 1), $lp_o);
$lp_htl = lehrplan_auszug(klassenwahl_wert('HTL', 2), ['lernplan elektrotechnik grundlagen'], $lp_o);
$lp_htl_m = lehrplan_auszug(klassenwahl_wert('HTL', 2), ['mathe schularbeit'], $lp_o);
pruefe('Lehrplan aller Fachrichtungen (Entscheidung klassenwahl-und-lehrplan): Ohne Wahl der Fachrichtung findet der Server das Fachfach am Thema, nennt seine Fachrichtung und listet sonst nur die gemeinsamen Fächer; jede Schule der Klassenwahl hat einen Lehrplan',
    $lp_htl !== null && array_filter(array_keys($lp_htl['faecher']), fn($f) => str_contains(mb_strtolower($f), 'elektrotechnik')) !== []
    && preg_match('/Themen in [^\n]*Elektrotechnik[^\n]*\(/u', $lp_htl['text']) === 1 && str_contains($lp_htl['text'], 'dazu Fachfächer je Fachrichtung')
    && isset($lp_htl_m['faecher']['Angewandte Mathematik']) && !str_contains(explode("\n", $lp_htl_m['text'])[1], 'Elektrotechnik')
    && str_contains($lp_ber[2]['content'], 'LEHRPLAN (1. Klasse Berufsschule')
    && array_filter(array_keys(KLASSENWAHL), fn($sch) => lehrplan_auszug(klassenwahl_wert($sch, klassen_der_schule($sch)[0]), ['deutsch'], $lp_o) === null) === [],
    json_encode([array_keys($lp_htl['faecher'] ?? []), array_keys($lp_htl_m['faecher'] ?? [])], JSON_UNESCAPED_UNICODE));
pruefe('Lehrplan: Auszug nur in Anfrage 2; Herkunft nur mit Fach aus dem Auszug und genug Knöpfen daraus; das Feld lehrplan geht nicht an die Seite',
    str_contains($lp_v[2]['content'], 'LEHRPLAN (3. Klasse Mittelschule') && str_contains($lp_v[2]['content'], 'Themen in Mathematik')
    && !str_contains(ki_verlauf([$lp_n[0]], $lp_k, $lp_o)[0]['content'], 'LEHRPLAN')
    && $lp_gut['herkunft'] === 'Aus dem Lehrplan 3. Klasse, Mathematik' && !array_key_exists('lehrplan', $lp_gut)
    && $lp_d('', ['Gleichungen umformen', 'Terme vereinfachen'])['herkunft'] === '' && $lp_d('Chemie', ['Gleichungen umformen', 'Terme vereinfachen'])['herkunft'] === ''
    && $lp_d('Mathematik', ['Big Ben', 'London Eye', 'Gleichungen'])['herkunft'] === ''
    && str_contains($seite_a, "if(sch.id==='inhalte'&&v.length&&f.herkunft)") && str_contains($seite_a, "function entfaellt(sch){if(sch.id==='aufgabe')return aufgabeFest();if(sch.id==='beispiel')return !String(s.k1&&s.k1.angabe||'').trim();"),
    json_encode([$lp_gut, mb_substr($lp_v[2]['content'], 0, 120)], JSON_UNESCAPED_UNICODE));
// Fachwissen (Entscheidung klassenwahl-und-lehrplan): Sachwissen der KI im HINTERGRUND nach dem Stoff; Sätze mit einer Zahl, die keine Eingabe trägt, oder mit Markdown streicht der Server
$fw_w = $gw(['aufgabe' => 'Erklär mir Brüche.', 'inhalte' => ['Kürzen', 'Erweitern']]);
$fw = fachwissen_saetze('Beim Kürzen wird oft nur der Zähler geteilt. Die Schularbeit dauert 50 Minuten. **Wichtig** ist das Erweitern. Gleichnamig machen ist der erste Schritt beim Addieren. Ein vierter Satz. Ein fünfter Satz.', $fw_w);
$fw_p = prompt_absaetze($fw_w, ['aufgabe' => 'Erklär mir Brüche.', 'stoff' => ['Kürzen', 'Erweitern'], 'fachwissen' => 'Beim Kürzen wird oft nur der Zähler geteilt.']);
pruefe('Fachwissen: Zahl ohne Eingabe und Markdown fallen weg, höchstens FACHWISSEN_SAETZE_MAX Sätze, im HINTERGRUND nach dem Stoff',
    !str_contains($fw, '50') && !str_contains($fw, '**') && str_starts_with($fw, 'Beim Kürzen wird oft nur der Zähler geteilt.') && count(text_saetze($fw)) === FACHWISSEN_SAETZE_MAX
    && str_ends_with($fw_p['HINTERGRUND'], SATZ_ANGABEN . ' Kürzen, Erweitern. Beim Kürzen wird oft nur der Zähler geteilt.')
    && in_array('fachwissen', zuordnen_schema()['required'], true) && fachwissen_saetze('', $fw_w) === '',
    json_encode([$fw, $fw_p['HINTERGRUND']], JSON_UNESCAPED_UNICODE));
$e_stich = zuordnen_eingabe($gw(['stichwort_frage' => 'Welche Vulkane?', 'stichwort' => 'Ätna, Vesuv, Stromboli']), 'vulkane');
pruefe('S4 AUFGABE: Tätigkeit und Gegenstand; zählt das Stichwort Teile auf, stehen sie im Stoff, die Worte des Stichworts bleiben; der Schritt legt den Baustein nicht fest',
    str_contains($zu20, 'wenn sie mehrere Teile aufzählt: Die Teile stehen mit ihren Worten im stoff, und die aufgabe nennt ihr gemeinsames Thema nur, wenn Idee oder Eingaben es nennen; sonst nennt sie den Gegenstand mit den Worten des Stichworts')
    && str_contains($e_stich, 'Schritt STICHWORT (Antwort auf „Welche Vulkane?“, macht den Gegenstand genau): Ätna, Vesuv, Stromboli') && !str_contains($e_stich, 'gehört in die aufgabe'),
    $e_stich);

// Eckdaten-Einheiten aus Anfrage 1: jede Form aus ECKDATEN_EINHEITEN gilt als ihre Kennung (eine Stelle, eckdaten_kennung())
$kn = eckdaten_knoepfe('redezeit', [['zahl' => '5', 'einheit' => 'Minuten'], ['zahl' => '10', 'einheit' => 'minuten'], ['zahl' => '1', 'einheit' => 'Stunde']], 'Wie lange dauert deine Präsentation?', 'antwort');
pruefe('Eckdaten-Einheit greift: Kennung, Einzahl, Mehrzahl und Dativ in jeder Schreibung werden zur Kennung; die Knöpfe tragen die Kennung',
    eckdaten_kennung('Minuten') === 'minute' && eckdaten_kennung('minute') === 'minute' && eckdaten_kennung('TAGEN') === 'tag' && eckdaten_kennung('Seite') === 'seite'
    && eckdaten_kennung('Wörter') === 'wort' && count($kn) === 3 && array_column(array_column($kn, 'wert'), 'einheit') === ['minute', 'minute', 'stunde']
    && $kn[0]['satz'] === 'Die Präsentation dauert 5 Minuten.', json_encode($kn, JSON_UNESCAPED_UNICODE));
pruefe('Eckdaten-Einheit greift nicht: ein Wortanfang, ein fremdes Wort oder eine Einheit, die nicht zur Art passt, bleibt abgelehnt; Zählfragen (anzahl) bleiben, wie sie sind',
    eckdaten_kennung('Min') === null && eckdaten_kennung('Minütchen') === null && eckdaten_kennung('Sekunden') === null
    && eckdaten_knoepfe('redezeit', [['zahl' => '5', 'einheit' => 'Min'], ['zahl' => '10', 'einheit' => 'Min']], 'Wie lange?', 'antwort') === []
    && eckdaten_knoepfe('redezeit', [['zahl' => '5', 'einheit' => 'Seiten'], ['zahl' => '10', 'einheit' => 'Seiten']], 'Wie lange?', 'antwort') === []
    && eckdaten_knoepfe('anzahl', [['zahl' => '3', 'einheit' => 'Tage'], ['zahl' => '1', 'einheit' => 'Woche']], 'Wie viele Tage hast du noch?', 'lage') === []);
