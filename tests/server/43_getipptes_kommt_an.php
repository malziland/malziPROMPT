<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 43

declare(strict_types=1);

// ---------- Getipptes kommt an (Entscheidung nichts-geht-verloren): was die Person tippt, steht im fertigen Prompt, in jedem Weg ----------
echo "\nGetipptes kommt an (Entscheidung nichts-geht-verloren)\n";
// drei erfundene Fälle nach den belegten Fehlerarten: ein getippter Satz neben einem behaltenen, eine Lage mit Zahl neben einer Bitte samt
// Eine Frist macht nur hart, wenn ein Wort der Frist selbst fehlt: steht „nach einem Monat“ da und ist nur das Verb anders gesagt, kein Mangel
pruefe('Getippt: Frist da, nur das Verb anders gesagt, ist kein harter Mangel',
    array_filter(getippt_fehlende(['ergaenzung' => 'meine alten haben nach einem monat blasen gemacht'], 'x',
        'HINTERGRUND: Meine alten Schuhe haben nach einem Monat Blasen verursacht.'), fn($x) => $x['hart']) === []);
pruefe('Getippt: fehlt die Frist selbst, bleibt es hart',
    array_filter(getippt_fehlende(['form' => 'bis ende des monats'], 'x', 'FORM: Mach es schnell.'), fn($x) => $x['hart']) !== []);
// Zahl mit Einheit: die 10 steht nur als „10 Tagen“ und „10 kWp“
$idee25 = 'wir müssen unser abschlussprojekt präsentieren 10 min, pv anlage, wie bau ich das auf';
$prompt25 = "AUFGABE: Erstell mir die Folien für meine Präsentation zum Abschlussprojekt über die PV-Anlage.\n\nWOZU: Ich präsentiere damit mein "
    . "Abschlussprojekt in 10 Tagen und will frei reden, ohne abzulesen.\n\nHINTERGRUND: Es geht um eine PV-Anlage mit 10 kWp für ein erfundenes Einfamilienhaus.";
pruefe('Getippt: „10 min“ der ersten Eingabe fehlt, wenn die 10 nur mit anderer Einheit dasteht (hart, Entscheidung nichts-geht-verloren, als Zitat in HINTERGRUND)',
    array_map(fn($f) => [$f['feld'], $f['text'], $f['hart'], $f['zitat'], $f['baustein']], getippt_fehlende([], $idee25, $prompt25)) === [['idee', 'wir müssen unser abschlussprojekt präsentieren 10 min', true, true, 'HINTERGRUND']]
    && str_contains(getippt_einsetzen($prompt25, [], $idee25), 'Wichtig ist mir außerdem: „wir müssen unser abschlussprojekt präsentieren 10 min“.'),
    json_encode(getippt_fehlende([], $idee25, $prompt25), JSON_UNESCAPED_UNICODE));
pruefe('Getippt: später getippt „dauert 10 min“ gegen „in 10 Tagen“ ist hart und als Zitat einsetzbar; mit „10 Minuten“ fehlt nichts',
    array_map(fn($f) => [$f['hart'], $f['zitat']], getippt_fehlende(['ergaenzung' => 'die präsentation dauert 10 min'], 'x', $prompt25)) === [[true, true]]
    && getippt_fehlende(['ergaenzung' => 'die präsentation dauert 10 min'], 'x', $prompt25 . ' Die Präsentation dauert 10 Minuten.') === []);
// Korrektur einer früheren Angabe, ein Termin in der ersten Eingabe (hart dort nur eine Zahl mit Maßeinheit)
$verlauf26 = fn(array $aufgabe, array $sonst) => [['role' => 'user', 'content' => 'x'],
    ['role' => 'assistant', 'content' => json_encode(['aufgabe' => ['vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], $aufgabe)]], JSON_UNESCAPED_UNICODE)],
    ['role' => 'user', 'content' => 'y'], ['role' => 'assistant', 'content' => json_encode(['inhalte' => ['vorschlaege' => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], $sonst)]], JSON_UNESCAPED_UNICODE)]];
// nur Schritt und Wortlaut eines Eintrags von getippt_fehlende(), dazu hart oder nicht
$kurz26 = fn(array $liste) => array_map(fn($f) => [$f['feld'], $f['text'], $f['hart']], $liste);
$faelle26 = [
    'Ferialjob' => [
        'idee' => 'bewerbung ferialjob bäckerei',
        'w' => ['aufgabe' => 'Bewerbungsschreiben für den Ferialjob in der Bäckerei', 'wozu' => 'Ich bewerbe mich damit um den Ferialjob.', 'form' => 'Der Text ist 1 Seite lang.',
            'klasse' => klassenwahl_wert('HAK', 2), 'hintergrund_satz' => '', 'eigener_text' => '', 'beispiel' => '', 'passt_wenn' => ['Es nennt ein Beispiel für Backerfahrung'],
            'inhalte' => ['ich back gern und hab beim schulfest kuchen verkauft. ferialjob 2 monate im juli und august']],
        'verlauf' => $verlauf26(['Bewerbungsschreiben für den Ferialjob in der Bäckerei', 'Lebenslauf für den Ferialjob in der Bäckerei'],
            ['Meine Koch-AG in der Schule', 'Ich bewerbe mich damit um den Ferialjob.', 'Der Text ist 1 Seite lang.', 'Es nennt ein Beispiel für Backerfahrung']),
        'z1' => ['aufgabe' => 'Erstell mir ein Bewerbungsschreiben für einen Ferialjob in einer Bäckerei.', 'wozu' => 'Ich bewerbe mich damit um den Ferialjob.', 'lage' => '',
            'stoff' => ['Ferialjob 2 Monate im Juli und August'], 'form' => 'Der Text ist 1 Seite lang.', 'passt_wenn' => [], 'erst_fragen' => ''],
        'z2' => ['lage' => 'Ich backe gern und habe beim Schulfest Kuchen verkauft.'],
        'fehlt' => [['inhalte', 'ich back gern und hab beim schulfest kuchen verkauft', true]],
        'satz' => ['HINTERGRUND' => '„ich back gern und hab beim schulfest kuchen verkauft“'],
    ],
    'Schularbeit' => [
        'idee' => 'mail an lehrer weil ich schularbeit verpasst hab',
        'w' => ['aufgabe' => 'Mail an meinen Lehrer wegen der verpassten Schularbeit', 'wozu' => 'Ich schicke die Mail ab.', 'form' => 'kurz halt',
            'klasse' => klassenwahl_wert('HLW', 3), 'hintergrund_satz' => '', 'eigener_text' => '', 'beispiel' => '', 'passt_wenn' => ['Die Mail fragt nach einem Nachholtermin'],
            'stichwort_frage' => 'Welches Fach?', 'stichwort' => 'mathematik. oh und die mail geht doch an die klassenvorständin, der lehrer ist auf kur',
            'inhalte' => ['war 3 tage im spital, will freundlich fragen ob ich die sa nachholen kann']],
        'verlauf' => $verlauf26(['Mail an meinen Lehrer wegen der verpassten Schularbeit', 'Checkliste für die Mail'],
            ['Ich schicke die Mail ab.', 'Die Mail fragt nach einem Nachholtermin', 'Warum ich gefehlt habe']),
        'z1' => ['aufgabe' => 'Schreib mir eine E-Mail an meine Klassenvorständin wegen der verpassten Schularbeit in Mathematik.', 'wozu' => 'Ich schicke die Mail ab.', 'lage' => '',
            'stoff' => ['Freundlich fragen, ob ich die SA nachholen kann'], 'form' => 'Die Mail ist freundlich formuliert.', 'passt_wenn' => [], 'erst_fragen' => ''],
        'z2' => ['lage' => 'Ich war 3 Tage im Spital. Der Lehrer ist auf Kur.', 'form' => 'Die Mail ist kurz und freundlich formuliert.'],
        // „der lehrer ist auf kur“ und „kurz halt“: die ganze Angabe fehlt, aber ohne Zahl, Termin oder zweites Wort nur Befund
        'fehlt' => [['stichwort', 'der lehrer ist auf kur', false], ['inhalte', 'war 3 tage im spital', true], ['form', 'kurz halt', false]],
        'satz' => ['HINTERGRUND' => '„war 3 tage im spital“'],
    ],
    'Referat' => [
        'idee' => 'referat übermorgen wie anfangen',
        'w' => ['aufgabe' => 'Gliederung für dein Referat', 'wozu' => 'Ich halte das Referat vor der Klasse.', 'form' => 'Gib mir die Gliederung als Liste.',
            'klasse' => klassenwahl_wert('AHS', 4), 'hintergrund_satz' => '', 'eigener_text' => '', 'beispiel' => '', 'passt_wenn' => ['Die Gliederung hat einen Einstieg'],
            'stichwort_frage' => 'Worüber ist das Referat?', 'stichwort' => 'über vulkane in island', 'ergaenzung' => 'ich bin unsicher und verlier oft den faden'],
        'verlauf' => $verlauf26(['Tipps zum Anfangen deines Referats', 'Gliederung für dein Referat', 'Einstieg für dein Referat'],
            ['Ich halte das Referat vor der Klasse.', 'Gib mir die Gliederung als Liste.', 'Die Gliederung hat einen Einstieg']),
        'z1' => ['aufgabe' => 'Erstell mir eine Gliederung für ein Referat über Vulkane in Island.', 'wozu' => 'Ich halte das Referat vor der Klasse.',
            'lage' => 'Ich bin unsicher und verliere oft den Faden.', 'stoff' => [], 'form' => 'Gib mir die Gliederung als Liste.', 'passt_wenn' => [], 'erst_fragen' => ''],
        'z2' => ['lage' => 'Das Referat ist übermorgen. Ich bin unsicher und verliere oft den Faden.'],
        // die erste Eingabe ist eine Stichwortkette, die die KI zur AUFGABE ausformuliert: ihr verlorener Termin ist nur Befund
        'fehlt' => [['idee', 'referat übermorgen wie anfangen', false]],
        'satz' => [],
    ],
];
foreach ($faelle26 as $name => $f) {
    $vor = vorschlaege_angeboten($f['verlauf']);
    $ang = passt_angeboten($f['verlauf']) ?: $f['w']['passt_wenn'];
    $w = [GETIPPT_ANGEBOTEN => $vor, PASST_ANGEBOTEN => $ang, 'idee' => $f['idee']] + $f['w'];
    $k = implode(' ', [$f['idee'], ...zuordnung_eingaben($f['w'])]);
    $vorher = zuordnung_prompt($w, (array)zuordnung_glaetten($f['z1'], $w));
    $hart = array_values(array_filter($f['fehlt'], fn($x) => $x[2]));
    $fragt = $f['fehlt'] !== []; // jede fehlende Angabe ist Anlass für die eine Nachfrage, auch eine weiche (Entscheidung nichts-geht-verloren)
    pruefe("Getippt ($name): vorher fehlt genau das Getippte, hart nur mit Zahl, Termin oder zwei Wörtern; angetippte Vorschläge und Überholtes zählen nicht",
        $kurz26(getippt_fehlende($w, $f['idee'], $vorher)) === $f['fehlt'], json_encode(getippt_fehlende($w, $f['idee'], $vorher), JSON_UNESCAPED_UNICODE));
    // Hauptweg: hart Fehlendes ist Anlass für genau eine Nachfrage, die es nennt; die zweite Fassung trägt es und gilt
    $fragen26 = [];
    $frage26 = function (string $art, array $n, int $s) use (&$fragen26, $f) { $fragen26[] = $n; return count($fragen26) === 1 ? $f['z1'] : $f['z2'] + $f['z1']; };
    $e = zuordnung_ablauf($f['w'], $f['idee'], $k, $frage26, microtime(true) + 30, $ang, $vor);
    $nachfrage = (string)(end($fragen26)[count(end($fragen26)) - 1]['content'] ?? '');
    $genannt = array_filter($hart, fn($x) => !str_contains($nachfrage, 'selbst getippt „' . $x[1] . '“ fehlt')) === [];
    pruefe("Getippt ($name), Hauptweg: " . ($hart !== [] ? 'genau eine Nachfrage nennt jede hart fehlende Angabe; die zweite Fassung gilt ohne Zitatsatz' : 'weicher Befund, genau eine Nachfrage, kein Zitatsatz'),
        count($fragen26) === ($fragt ? 2 : 1) && $genannt && ($hart === [] || str_contains($nachfrage, 'als ganzen, sauberen Satz in den Baustein'))
        && $e['fassung'] === ($fragt ? 'zuordnung2' : 'zuordnung1') && array_filter(getippt_fehlende($w, $f['idee'], $e['prompt']), fn($x) => $x['hart']) === []
        && !str_contains($e['prompt'], explode('{zitate}', SATZ_SELBST_GESCHRIEBEN)[0]) && (zuordnung_hart(zuordnung_getippt_fehlt($w, $f['idee'], $vorher)) !== []) === ($hart !== []),
        json_encode([count($fragen26), $e['fassung'], $e['maengel'], $e['prompt']], JSON_UNESCAPED_UNICODE));
    // Rückfall: auch die Nachfrage verliert es; der Server setzt je Baustein einen Satz mit den Worten der Person als Zitat, nur für hart
    // Fehlendes, das als Zitat lesbar ist
    $fragen26 = [];
    $e = zuordnung_ablauf($f['w'], $f['idee'], $k, function () use (&$fragen26, $f) { $fragen26[] = 1; return $f['z1']; }, microtime(true) + 30, $ang, $vor);
    $teile = prompt_zerlegen($e['prompt']);
    $saetze_da = array_filter($f['satz'], fn($z, $b) => !str_contains($teile[$b] ?? '', str_replace('{zitate}', $z, SATZ_SELBST_GESCHRIEBEN)), ARRAY_FILTER_USE_BOTH) === [];
    pruefe("Getippt ($name), Rückfall: nach der einen Nachfrage steht jede hart fehlende, lesbare Angabe wortgleich als Zitat im Baustein ihres Schritts; Befunde bleiben Befund; sieben Bausteine, keine Lücke, kein Konzept-Vermerk",
        count($fragen26) === ($fragt ? 2 : 1) && $saetze_da && substr_count($e['prompt'], explode('{zitate}', SATZ_SELBST_GESCHRIEBEN)[0]) === count($f['satz'])
        && array_filter(getippt_fehlende($w, $f['idee'], $e['prompt']), fn($x) => $x['hart']) === [] && array_keys($teile) === BAUSTEINE && prompt_luecken($e['prompt']) === []
        && konzept_maengel($e['prompt']) === [] && str_starts_with($teile['PASST WENN'], $f['w']['passt_wenn'][0]) && str_ends_with($teile['PASST WENN'], FIXSATZ_PRUEFEN)
        && getippt_einsetzen($e['prompt'], $w, $f['idee']) === $e['prompt'] && (muster_grep('/vom Server als Zitat eingesetzt$/u', $e['maengel']) !== []) === ($f['satz'] !== []),
        json_encode([$e['maengel'], konzept_maengel($e['prompt']), $e['prompt']], JSON_UNESCAPED_UNICODE));
    // ohne KI (zusammengesetzte Fassung, Weg „bauen“): dasselbe Versprechen
    $pb = prompt_bauen($w);
    pruefe("Getippt ($name), zusammengesetzte Fassung: keine getippte Angabe fehlt hart, sieben Bausteine",
        array_filter(getippt_fehlende($w, $f['idee'], $pb), fn($x) => $x['hart']) === [] && array_keys(prompt_zerlegen($pb)) === BAUSTEINE && prompt_luecken($pb) === [], $pb);
}
// gewählte Inhalte zählen nur, wenn ihre Vorschläge im Verlauf stehen (Regel 4); für die Proben hier: bekannt, nichts angeboten
$inh26 = fn(array $w) => $w + [GETIPPT_ANGEBOTEN => ['alle' => [], 'aufgabe' => [], 'inhalte' => true]];
// eine Reihe gewöhnlicher Eingaben: jede inhaltliche Angabe steht im Prompt; umformuliert zählt sie als da
$da26 = [
    $inh26(['inhalte' => ['koch für 40 gäste']]), 'HINTERGRUND: Ich koche für ca. 40 Gäste.',
    $inh26(['inhalte' => ['lernen für die prüfung']]), 'HINTERGRUND: Plane genug Lernzeit für die Prüfung ein.',
    ['wozu' => 'ich will mich gut vorbereiten'], 'WOZU: Ich bereite mich damit gut vor.',
    $inh26(['inhalte' => ['praktikum in der hotelküche']]), 'HINTERGRUND: Es geht um ein Praktikum in der Küche eines Hotels.',
    ['haengt' => ['ich üben die vokabeln zu wenig']], 'HINTERGRUND: Ich übe die Vokabeln zu wenig.',
    ['form' => 'kurz und mit beispielen'], 'FORM: Halte die Antwort kurz und gib Beispiele.',
    $inh26(['inhalte' => ['3 seiten, nein doch 5']]), 'FORM: Schreib 5 Seiten.',
];
for ($i = 0; $i < count($da26); $i += 2) {
    pruefe('Getippt: umformuliert ist da, nichts wird doppelt eingesetzt (' . json_encode($da26[$i], JSON_UNESCAPED_UNICODE) . ')', getippt_fehlende($da26[$i], '', $da26[$i + 1]) === [],
        json_encode(getippt_fehlende($da26[$i], '', $da26[$i + 1]), JSON_UNESCAPED_UNICODE));
}
pruefe('Getippt: „egal“, „weiß ich nicht“, Tastatursalat, Gesprächsrest und eine Bitte ohne Angabe werden nicht eingefordert',
    getippt_fehlende($inh26(['inhalte' => ['egal', 'weiß ich noch nicht', 'asdfgh', 'ist mir egal', 'bitte hilf mir', 'keine ahnung'], 'ergaenzung' => 'nein danke']), 'hilfe bitte', 'AUFGABE: Erstell mir einen Lernplan.') === []);
pruefe('Getippt: eine fehlende Zahl ist hart, ein Wort der ersten Eingabe nicht, wenn die Person es mit einem anderen AUFGABE-Vorschlag abgewählt hat',
    $kurz26(getippt_fehlende($inh26(['inhalte' => ['3 tage krank']]), '', 'HINTERGRUND: Ich war krank.')) === [['inhalte', '3 tage krank', true]]
    && getippt_fehlende(['aufgabe' => 'Karteikarten zu Geschichte', GETIPPT_ANGEBOTEN => ['alle' => ['Karteikarten zu Geschichte'], 'aufgabe' => [['Lernplan für Geschichte'], ['Karteikarten zu Geschichte']]]],
        'lernplan geschichte', 'AUFGABE: Erstell mir Karteikarten zu Geschichte.') === []);
pruefe('Getippt: ohne Verlauf gilt als getippt, was nicht groß beginnt (wie zuordnung_getippt_verloren(), dazu Zahlen); mit Verlauf ist angetippt, was angeboten war',
    getippt_fehlende(['haengt' => ['Meine Koch-AG in der Schule']], '', 'HINTERGRUND: x.') === []
    && getippt_fehlende(['haengt' => ['meine koch-ag in der schule']], '', 'HINTERGRUND: x.') !== []
    && getippt_fehlende(['haengt' => ['Meine Koch-AG in der Schule'], GETIPPT_ANGEBOTEN => ['alle' => [], 'aufgabe' => []]], '', 'HINTERGRUND: x.') !== []
    && vorschlaege_angeboten($faelle26['Referat']['verlauf'])['aufgabe'][1] === ['Gliederung für dein Referat', 'Gliederung für dein Referat']);

// Regel 1: hart nur mit Zahl, Termin oder zwei fehlenden Inhaltswörtern; ein einzelnes Wort einer Stichwortkette ist kein Eintrag, eine
// ganz verlorene Angabe oder ein Satz mit Lücke nur Befund; die erste Eingabe ist nie hart
$p26 = 'AUFGABE: Erstell mir einen Lernplan für Bio.';
$g26 = fn(array $w, string $idee = '', string $p = '') => $kurz26(getippt_fehlende($w, $idee, $p === '' ? $p26 : $p));
pruefe('Getippt, Regel 1: ein fehlendes Wort einer Stichwortkette ist kein Eintrag; Zahl, Termin oder zwei Wörter sind hart; eine ganz verlorene Angabe ist Befund',
    $g26(['ergaenzung' => 'lernplan mit pausen']) === []
    && $g26(['ergaenzung' => 'mit 3 beispielen']) === [['ergaenzung', 'mit 3 beispielen', true]]
    && $g26(['ergaenzung' => 'bis freitag fertig']) === [['ergaenzung', 'bis freitag fertig', true]]
    && $g26(['ergaenzung' => 'mit vielen bildern und grafiken']) === [['ergaenzung', 'mit vielen bildern und grafiken', true]]
    && $g26(['ergaenzung' => 'beispiele']) === [['ergaenzung', 'beispiele', false]],
    json_encode([$g26(['ergaenzung' => 'lernplan mit pausen']), $g26(['ergaenzung' => 'bis freitag fertig']), $g26(['ergaenzung' => 'beispiele'])], JSON_UNESCAPED_UNICODE));
$wi26 = ['aufgabe' => 'Lernplan für Bio'];
pruefe('Getippt, Regel 1: die erste Eingabe ist nie hart; was sonst hart wäre, ist Befund und Anlass für die Nachfrage (Entscheidung nichts-geht-verloren), ein einzelnes Wort daraus gar kein Eintrag',
    zuordnung_getippt_fehlt($wi26, 'lernplan bio test am freitag', $p26) === []
    && zuordnung_getippt_teil($wi26, 'lernplan bio test am freitag', $p26) === ['EINGABEN: selbst getippt „lernplan bio test am freitag“ nur zum Teil im Prompt (ohne „test“, „freitag“)']
    && zuordnung_nachfragen(zuordnung_getippt_teil($wi26, 'lernplan bio test am freitag', $p26)) !== []
    && getippt_fehlende($wi26, 'lernplan bio genetik', $p26) === []
    && zuordnung_hart(zuordnung_getippt_fehlt(['ergaenzung' => 'mit 3 beispielen'], '', $p26)) !== [],
    json_encode(zuordnung_getippt_teil($wi26, 'lernplan bio test am freitag', $p26), JSON_UNESCAPED_UNICODE));
// Regel 2: Muster je Teilsatz, „selbst:“, Namen
pruefe('Getippt, Regel 2: „weiter“, „keine ahnung“ und Tastatursalat zählen je Teilsatz nicht, auch eine Buchstabenfolge ohne Selbstlaut; „selbst:“ gehört nicht zur Angabe',
    $g26(['ergaenzung' => 'mit 3 beispielen, weiter']) === [['ergaenzung', 'mit 3 beispielen', true]]
    && $g26(['ergaenzung' => 'keine ahnung, mit 3 beispielen']) === [['ergaenzung', 'mit 3 beispielen', true]]
    && $g26(['ergaenzung' => 'asdfgh, mit 3 beispielen']) === [['ergaenzung', 'mit 3 beispielen', true]]
    && $g26(['ergaenzung' => 'sdkfjsdf']) === []
    && $g26(['ergaenzung' => 'selbst: 40 min'], '', 'FORM: Plane 40 Minuten ein.') === []
    && $g26(['ergaenzung' => 'selbst: 40 min']) === [['ergaenzung', '40 min', true]],
    json_encode([$g26(['ergaenzung' => 'mit 3 beispielen, weiter']), $g26(['ergaenzung' => 'selbst: 40 min'])], JSON_UNESCAPED_UNICODE));
$pn26 = 'HINTERGRUND: Meine Freundin hat mir 2 Hefte geborgt.';
pruefe('Getippt, Regel 2: ein Name, den die KI durch eine Rolle ersetzt, fehlt nicht; ein Teilsatz mit Namen wird nie zitiert; die Nachfrage lässt Namen stehen (Entscheidung nichts-geht-verloren)',
    $g26(['ergaenzung' => 'lena hat mir 2 hefte geborgt'], '', $pn26) === []
    && $g26(['ergaenzung' => 'frau huber will genau 5 sätze']) === [['ergaenzung', 'frau huber will genau 5 sätze', true]]
    && getippt_einsetzen($p26, ['ergaenzung' => 'frau huber will genau 5 sätze'], '') === $p26
    && getippt_einsetzen($p26, ['ergaenzung' => 'lena hat mir 2 hefte geborgt'], '') === $p26
    && str_contains(zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], ['aufgabe' => 'x'], ['EINGABEN: selbst getippt „x y“ fehlt'])[2]['content'], 'Namen von Personen und Betrieben bleiben, wie sie getippt sind'));
// Regel 3: Stamm, Zusammensetzung, Kurzform, Buchstabendreher, Funktionswörter, Englisch
pruefe('Getippt, Regel 3: Stamm ohne die längste Endung, nach der vier Buchstaben bleiben; Zusammensetzung am Wortende; Kurzform; Buchstabendreher',
    getippt_stamm('übungen') === 'übung' && getippt_stamm('lernen') === 'lern' && getippt_gleich('übungen', 'übungsblatt') && getippt_gleich('plan', 'lernplan')
    && getippt_gleich('woche', 'wintersportwoche') && getippt_gleich(zuordnung_norm('präsi'), zuordnung_norm('präsentation')) && getippt_gleich('txet', 'text')
    && getippt_gleich('folein', 'folien') && !getippt_gleich('test', 'tset2') && !getippt_gleich('lena', 'lehrerin'));
pruefe('Getippt, Regel 3: Verhältnis- und Umstandswörter („wegen“, „vs“, „drin“) tragen keine Angabe, geschlossene Wortarten nur mit ihren Endungen („meinung“, „einkaufsliste“ sind Inhalt)',
    getippt_inhaltswoerter('mail wegen test') === ['mail', 'test'] && getippt_inhaltswoerter('2 wochen vs 4 wochen') === ['2', 'wochen', '4']
    && getippt_inhaltswoerter('alle themen drin') === ['themen'] && getippt_inhaltswoerter('meine meinung zum schreibwettbewerb') === ['meinung', 'schreibwettbewerb']
    && getippt_inhaltswoerter('einkaufsliste extra') === ['einkaufsliste', 'extra'],
    json_encode([getippt_inhaltswoerter('2 wochen vs 4 wochen'), getippt_inhaltswoerter('meine meinung zum schreibwettbewerb')], JSON_UNESCAPED_UNICODE));
pruefe('Getippt, Regel 3: englisch Getipptes wird nicht wörtlich eingefordert (der Prompt ist deutsch), deutsch Getipptes mit einem englischen Wort schon',
    $g26(['ergaenzung' => 'easy words'], '', 'FORM: Verwende einfache Wörter.') === []
    && $g26(['ergaenzung' => 'the main points please'], '', 'FORM: Nenn die wichtigsten Punkte.') === []
    && $g26(['ergaenzung' => 'mit vielen bildern und easy grafiken']) !== []);
// Regel 4: gewählte Inhalte nur mit bekannten Vorschlägen
$ohne_inh26 = vorschlaege_angeboten([['role' => 'assistant', 'content' => json_encode(['lage' => ['hinweis' => 'x']], JSON_UNESCAPED_UNICODE)]]);
pruefe('Getippt, Regel 4: stehen die Inhalte-Vorschläge nicht im Verlauf (Teil „inhalte“ der Anfrage 2), zählt nur ein Inhalt, der nicht groß beginnt, als getippt (Entscheidung nichts-geht-verloren); stehen sie da, zählt nur der eigene',
    $ohne_inh26['inhalte'] === false && getippt_texte(['inhalte' => ['vulkane auf island 3 tage'], GETIPPT_ANGEBOTEN => $ohne_inh26], '') === [['inhalte', 'vulkane auf island 3 tage']]
    && getippt_texte(['inhalte' => ['Entstehung von Vulkanen', 'vulkane auf island 3 tage']], '') === [['inhalte', 'vulkane auf island 3 tage']]
    && getippt_texte(['inhalte' => ['Entstehung von Vulkanen'], GETIPPT_ANGEBOTEN => $ohne_inh26], '') === []
    && getippt_texte(['inhalte' => ['Entstehung von Vulkanen', 'vulkane auf island 3 tage'], GETIPPT_ANGEBOTEN => vorschlaege_angeboten($verlauf26([], ['Entstehung von Vulkanen']))], '')
        === [['inhalte', 'vulkane auf island 3 tage']]);
// Regel 5: „keine X“ nach „X“ ist eine Korrektur
pruefe('Getippt, Regel 5: „keine übungen“ nach „übungen …“ korrigiert die frühere Angabe; eingefordert wird nur, was danach gilt',
    $g26(['ergaenzung' => 'keine übungen, nur erklärungen'], 'übungen zur zelle bio', 'AUFGABE: Erklär mir die Zelle. Gib mir keine Übungen, nur Erklärungen.') === []
    && $g26(['ergaenzung' => 'keine übungen'], 'übungen und quiz zur zelle', 'AUFGABE: Erklär mir die Zelle.') === [['ergaenzung', 'keine übungen', false]]);
// Regel 6: „selbst getippt … fehlt“ macht keine Fassung unbrauchbar und entscheidet keinen Gleichstand unter harten Mängeln
$w6 = ['aufgabe' => 'Übungen zu Brüchen', 'wozu' => 'Ich übe damit.', 'form' => 'Ohne Lösungen.', 'klasse' => klassenwahl_wert('AHS', 2), 'hintergrund_satz' => '', 'eigener_text' => '',
    'beispiel' => '', 'passt_wenn' => ['Es sind Übungen zu Brüchen'], 'ergaenzung' => 'ich schreib die schularbeit am 12. mai'];
$z6 = ['aufgabe' => 'Erstell mir Übungen zu Brüchen.', 'wozu' => 'Ich übe damit.', 'lage' => 'Ich schreibe die Schularbeit am 12. Mai.', 'stoff' => [],
    'form' => 'Gib mir Lösungen.', 'passt_wenn' => ['Es sind Übungen zu Brüchen.', 'Die Übungen behandeln das Kürzen von Brüchen.', 'Die Übungen behandeln das Addieren von Brüchen.'], 'erst_fragen' => ''];
$i6 = 0;
$e6 = zuordnung_ablauf($w6, 'brüche', 'brüche', function () use (&$i6, $z6) { return $i6++ === 0 ? $z6 : ['form' => 'Schreib die Antwort ohne Lösungen.', 'lage' => ''] + $z6; }, microtime(true) + 30, [], []);
pruefe('Getippt, Regel 6: hat die erste Fassung einen harten Mangel und verliert die zweite nur Getipptes, gilt die zweite (nicht die frühere bei Gleichstand), mit dem Zitat als Rückfall',
    $e6['fassung'] === 'zuordnung2' && str_contains($e6['prompt'], 'ohne Lösungen')
    && str_contains(prompt_zerlegen($e6['prompt'])['HINTERGRUND'] ?? '', str_replace('{zitate}', '„ich schreib die schularbeit am 12. mai“', SATZ_SELBST_GESCHRIEBEN))
    && zuordnung_hart($e6['schritte'][1]['server_maengel']) === ['EINGABEN: selbst getippt „ich schreib die schularbeit am 12. mai“ fehlt'],
    json_encode([$e6['fassung'], $e6['maengel']], JSON_UNESCAPED_UNICODE));
// Regel 7: der Rückfall zitiert nur, was als Zitat lesbar ist, und doppelt keine Zahl
$pz7 = "AUFGABE: Schreib mir eine E-Mail an meine Lehrerin.\n\nHINTERGRUND: Ich war krank.\n\nFORM: Die Mail hat 5 Sätze.\n\nPASST WENN: Die Mail nennt den Grund. " . FIXSATZ_PRUEFEN;
$r7 = fn(array $w) => array_diff_assoc(prompt_zerlegen(getippt_einsetzen($pz7, $w, '')), prompt_zerlegen($pz7));
pruefe('Getippt, Regel 7: ein ganzer Satz, ein Termin und eine kurze Aufzählung werden zitiert (ein Termin aus FORM gehört in den HINTERGRUND), eine schon genannte Zahl und ein langer Absatz nicht',
    $r7(['ergaenzung' => 'ich hatte ein attest vom hausarzt']) === ['HINTERGRUND' => 'Ich war krank. Wichtig ist mir außerdem: „ich hatte ein attest vom hausarzt“.']
    && $r7(['form' => 'bis ende des monats']) === ['HINTERGRUND' => 'Ich war krank. Wichtig ist mir außerdem: „bis ende des monats“.']
    && $r7(['ergaenzung' => 'mit vielen bildern und grafiken']) === ['HINTERGRUND' => 'Ich war krank. Wichtig ist mir außerdem: „mit vielen bildern und grafiken“.'] // eine Aufzählung ohne Satzform ist lesbar (Gesamtprüfung A3)
    && $r7(['ergaenzung' => 'genau 5 sätze mit anrede und grußformel']) === []
    && $r7(['ergaenzung' => 'ich hab am montag und dienstag gefehlt und brauch den termin vor den ferien weil ich dann weg bin und die lehrerin ist eh nett']) === []
    && $r7(['passt_wenn' => ['die mail nennt den termin am 3. märz'], PASST_ANGEBOTEN => []]) === ['PASST WENN' => 'Die Mail nennt den Grund. Wichtig ist mir außerdem: „die mail nennt den termin am 3. märz“. ' . FIXSATZ_PRUEFEN]
    && str_starts_with(SATZ_SELBST_GESCHRIEBEN, 'Wichtig ist mir außerdem: '),
    json_encode([$r7(['ergaenzung' => 'ich hatte ein attest vom hausarzt']), $r7(['form' => 'bis ende des monats']), $r7(['passt_wenn' => ['die mail nennt den termin am 3. märz'], PASST_ANGEBOTEN => []])], JSON_UNESCAPED_UNICODE));
pruefe('Getippt: Server und Messlauf geben die Vorschläge aus dem Verlauf mit',
    str_contains($server_quelle, 'vorschlaege_angeboten($nachrichten)') && str_contains(messlauf_quelle(), 'vorschlaege_angeboten($verlauf)'));

// Jedes getippte Wort mit Inhalt zählt (Entscheidung nichts-geht-verloren): ein einzelnes fehlendes Wort und ein Name sind Anlass für die Nachfrage, nie hart
$p49 = 'AUFGABE: Schreib mir eine Mail an meine Lehrerin. HINTERGRUND: Ich halte ein Referat über die Weimarer Republik. FORM: Erklär die Neutralisation.';
$w49 = fn(string $x) => zuordnung_getippt_wort(['ergaenzung' => $x], '', $p49);
foreach (['referat weimarer republik mit powerpoint' => 'powerpoint', 'schwerpunkt neutralisation' => 'schwerpunkt', 'mail an lehrerin frau berger' => 'berger'] as $e => $fehlt) {
    $m49 = $w49($e);
    pruefe("Einzelnes Wort fehlt: „{$e}“ meldet „{$fehlt}“, fragt nach und ist nicht hart", count($m49) === 1 && str_contains($m49[0], $fehlt)
        && zuordnung_nachfragen($m49) !== [] && zuordnung_hart($m49) === [], json_encode($m49, JSON_UNESCAPED_UNICODE));
}
pruefe('Einzelnes Wort fehlt: steht alles da, kommt keine Meldung', $w49('referat weimarer republik') === [] && $w49('mail an lehrerin') === []);
pruefe('Einzelnes Wort fehlt: ein Kürzel, das schon als verschwunden gemeldet ist, kommt nicht doppelt', zuordnung_getippt_wort(['aufgabe' => 'Übungen zu Brüchen'], 'brüche für die SA', 'AUFGABE: Erstell mir Übungen zu Brüchen.') === []);
