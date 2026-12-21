<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 15

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/zaehler.php';

pruefe('Eigene Arbeit nur mit Beleg (Besitzwort vor dem Hauptwort oder Hinweis auf Vorhandenes), sonst fällt sie weg',
    antwort_absichern(['eigener_text' => 'meine Szene'], ['required' => []], 'theater ag kurze szene')['eigener_text'] === ''
    && antwort_absichern(['eigener_text' => 'meinen Aufsatz'], ['required' => []], 'ich hab einen aufsatz geschrieben, ist der gut?')['eigener_text'] === 'meinen Aufsatz'
    && eigener_text_belegt('meinen Python-Code', 'kannst du mir meinen python code erklären') && eigener_text_belegt('mein Referat', 'bewerte mein referat')
    && eigener_text_belegt('meinen Text', 'verbessere den text unten') && !eigener_text_belegt('meinen Elternbrief', 'ich bin lehrerin und brauche einen elternbrief'));
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([$z14v]), microtime(true) + 30);
pruefe('Ablauf: Zuordnung ohne Befund gilt nach einer einzigen Anfrage, keine Prüf-Anfrage', $e['fassung'] === 'zuordnung1' && count($e['schritte']) === 1 && $fragen14 === ['zuordnen']
    && $e['prompt'] === zuordnung_prompt($w14, (array)zuordnung_glaetten($z14v, $w14)) && array_key_exists('vermerke', $e['schritte'][0]));
$e = zuordnung_ablauf($w14, 'brüche für die SA', $k14, $fake([$z14v, $sa14]), microtime(true) + 30);
pruefe('Ablauf: ein spurlos verschwundenes Kürzel führt zum zweiten Versuch, die Fassung mit ihm gilt', $e['fassung'] === 'zuordnung2' && $e['maengel'] === []
    && $e['schritte'][0]['befunde'] === ['EINGABEN: „SA“ fehlt (steht nirgends im Prompt)'] && $fragen14 === ['zuordnen', 'zuordnen']);
$e = zuordnung_ablauf($w14, 'brüche für die SA', $k14, $fake([$z14v, ['aufgabe' => 'Erstell mir Übungen zu Brüchen und Wurzeln.'] + $z14v]), microtime(true) + 30);
pruefe('Ablauf: bleibt der Befund gleich, gilt die erste Fassung (nur eine echte Teilmenge der Befunde gewinnt); die erste Eingabe setzt der Server nie als Zitat ein (Entscheidung nichts-geht-verloren)',
    $e['fassung'] === 'zuordnung1' && count($e['schritte']) === 2 && count($e['maengel']) === 1
    && !str_contains($e['prompt'], explode('{zitate}', SATZ_SELBST_GESCHRIEBEN)[0]), json_encode([$e['fassung'], $e['maengel']], JSON_UNESCAPED_UNICODE));
$e = zuordnung_ablauf($w14, 'brüche für die SA', $k14, $fake([$z14v, ['form' => 'Gib mir die Lösungen.'] + $sa14]), microtime(true) + 30);
pruefe('Ablauf: hat der zweite Versuch einen harten Mangel, gilt die erste Fassung samt Befund', $e['fassung'] === 'zuordnung1' && $e['maengel'] !== []);
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([['form' => 'Gib mir die Lösungen.'] + $z14v, $z14v]), microtime(true) + 30);
pruefe('Ablauf: Server-Mangel im ersten Versuch, zweiter Versuch ohne Mangel gilt', $e['fassung'] === 'zuordnung2' && $e['schritte'][0]['server_maengel'] !== []);
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([['form' => 'Gib mir die Lösungen.'] + $z14v, ['form' => 'Gib mir die Lösungen.'] + $z14v]), microtime(true) + 30);
pruefe('Ablauf (Entscheidung ablauf): zweimal ein harter Mangel, den kein Streichen behebt: Es gilt die Zuordnung mit Befund, keine zusammengesetzte Fassung',
    $e['fassung'] === 'zuordnung1' && str_contains($e['prompt'], 'Gib mir die Lösungen.') && preg_grep('/umgangen/u', $e['maengel']) !== [], json_encode([$e['fassung'], $e['maengel']], JSON_UNESCAPED_UNICODE));
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([['form' => 'Gib mir 10 Übungen, keine Lösungen. Schreib alles auf 3 Seiten.'] + $z14v]), microtime(true) + 30);
pruefe('Ablauf (Entscheidung ablauf): eine neue Zahl kostet nur ihren Satz, die übrige Zuordnung gilt ohne zweiten Versuch',
    $e['fassung'] === 'zuordnung1' && !str_contains($e['prompt'], '3 Seiten') && str_contains($e['prompt'], 'Gib mir 10 Übungen, keine Lösungen.') && $fragen14 === ['zuordnen']
    && $e['schritte'][0]['repariert'] === ['form: Satz gestrichen („Schreib alles auf 3 Seiten.“)'], json_encode($e, JSON_UNESCAPED_UNICODE));
// Entscheidung nichts-geht-verloren: Die Reparatur streicht keinen Satz, der als einziger ein kurzes Inhaltswort der Person trägt („don't“)
$w35 = ['idee' => 'übungen für present simple he she it mit lösungen', 'aufgabe' => 'Erstell mir Übungsaufgaben zum Present Simple mit he, she, it.',
    'wozu' => 'Ich lerne damit für den Englischtest.', 'form' => 'Die Lösungen stehen getrennt am Ende.', 'klasse' => klassenwahl_wert('Mittelschule', 1),
    'inhalte' => ["Verneinung mit doesn't", 'S-Endung bei he, she, it', 'Unterschied zwischen do und does'],
    'haengt' => ['Ich vergesse das s bei he, she und it', "wann doesn't und wann don't"], 'passt_wenn' => [], 'eigener_text' => '', 'beispiel' => '', 'hintergrund_satz' => ''];
$z35 = ['aufgabe' => $w35['aufgabe'], 'wozu' => $w35['wozu'], 'lage' => "Ich vergesse das s bei he, she und it. Ich weiß nicht, wann doesn't und wann don't richtig ist.",
    'stoff' => $w35['inhalte'], 'form' => 'Stell die Lösungen getrennt ans Ende.', 'passt_wenn' => ['Jede Lösung zeigt das s am Verb.'], 'erst_fragen' => ''];
$e35 = zuordnung_ablauf($w35, $w35['idee'], 'englisch ' . implode(' ', zuordnung_eingaben($w35)), fn() => $z35, microtime(true) + 30);
pruefe('Entscheidung nichts-geht-verloren: kein Satz mit dem einzigen kurzen Inhaltswort der Person wird gestrichen, „don\'t“ bleibt im Prompt',
    !preg_grep('/don\'t/u', $e35['schritte'][0]['repariert'] ?? []) && str_contains($e35['prompt'], "don't"), json_encode([$e35['fassung'], $e35['schritte'][0]['repariert'] ?? null], JSON_UNESCAPED_UNICODE));
// Gegenprobe: ein Wortende („test“ aus „Englischtest“) und ein Funktionswort („ohne“) schützen keinen erfundenen Satz
$w35b = ['wozu' => 'Ich lerne damit für den Englischtest.', 'idee' => 'übungen ohne stress für present simple he she it mit lösungen'] + $w35;
$z35b = ['lage' => 'Ich vergesse das s bei he, she und it.', 'form' => 'Stell die Lösungen getrennt ans Ende. Der Test hat 20 Übungsaufgaben ohne Pause.'] + $z35;
$e35b = zuordnung_ablauf($w35b, $w35b['idee'], 'englisch ' . implode(' ', zuordnung_eingaben($w35b)), fn() => $z35b, microtime(true) + 30);
pruefe('Entscheidung nichts-geht-verloren: Wortende und Funktionswort der Person schützen keinen erfundenen Satz, die erfundene Zahl wird gestrichen',
    !str_contains($e35b['prompt'], '20 Übungsaufgaben'), json_encode([$e35b['fassung'], $e35b['schritte'][0]['repariert'] ?? null, $e35b['maengel']], JSON_UNESCAPED_UNICODE));
$w14z = ['form' => 'Ohne Lösungen. Höchstens 4 Seiten.'] + $w14;
$z14z = ['form' => 'Gib mir 10 Übungen auf wenigen Seiten, keine Lösungen.'] + $z14v;
$e = zuordnung_ablauf($w14z, 'brüche', 'mathe brüche ' . implode(' ', zuordnung_eingaben($w14z)), $fake([$z14z, $z14z]), microtime(true) + 30);
pruefe('N3 (Entscheidung eckdaten-und-form): eine verlorene Zahl ist harter Mangel und führt immer zur Nachfrage; der Server hängt nichts an, der Befund bleibt sichtbar',
    count($e['schritte']) === 2 && !isset($e['schritte'][0]['angehaengt']) && !str_contains($e['prompt'], 'Höchstens 4 Seiten.')
    && preg_grep('/^Zahl weggefallen/u', $e['maengel']) !== [] && !function_exists('zuordnung_anhaengen'), json_encode($e, JSON_UNESCAPED_UNICODE));
$e = zuordnung_ablauf($w14z, 'brüche', 'mathe brüche ' . implode(' ', zuordnung_eingaben($w14z)), $fake([$z14z, ['form' => 'Gib mir 10 Übungen auf höchstens 4 Seiten, keine Lösungen.'] + $z14v]), microtime(true) + 30);
pruefe('N3 (Entscheidung eckdaten-und-form): bringt die Nachfrage die Zahl zurück, gilt die zweite Fassung ohne Verlust',
    $e['fassung'] === 'zuordnung2' && str_contains($e['prompt'], 'höchstens 4 Seiten') && preg_grep('/^Zahl weggefallen/u', $e['maengel']) === [], json_encode($e, JSON_UNESCAPED_UNICODE));
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([['aufgabe' => ''] + $z14v, ['aufgabe' => ''] + $z14v]), microtime(true) + 30);
pruefe('Ablauf (Entscheidung ablauf): ohne nutzbare Antwort (ein Baustein fehlt) gilt weiter die zusammengesetzte Fassung', $e['fassung'] === 'zusammengesetzt' && prompt_luecken($e['prompt']) === []);
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([]), microtime(true) + 30);
pruefe('Ablauf: KI fällt ganz aus: zusammengesetzte Fassung, nie ohne Prompt', $e['fassung'] === 'zusammengesetzt' && prompt_luecken($e['prompt']) === []);
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([$z14v]), microtime(true) + 2);
pruefe('Ablauf: ohne Zeit keine Anfrage, sofort die zusammengesetzte Fassung', $e['fassung'] === 'zusammengesetzt' && $fragen14 === []);
// Satz 6 und 10: Zahlen, Grenzen und Rückfall allgemein (Entscheidung sieben-bausteine)
pruefe('Zuordnung: „einer“ vor der Sache ersetzt die 1, die Sache einer Grenze ist tippfehlertolerant; eine andere Zahl bleibt ein Mangel',
    $zw(['form' => 'ohne lösungen, max 1 seite, kein fliestext'], ['form' => 'Gib mir 10 Übungen auf maximal einer Seite, ohne Fließtext und ohne Lösungen.']) === []
    && $zw(['form' => 'ohne lösungen, max 1 seite'], ['form' => 'Gib mir 10 Übungen auf maximal 2 Seiten, ohne Lösungen.']) === ['Zahl weggefallen (1)']);
pruefe('Zuordnung: die erste Eingabe zählt mit; eine in derselben Eingabe korrigierte Zahl gilt nur in der neuen Fassung',
    zuordnung_eingaben(['idee' => 'meine idee'] + $w14)[0] === 'meine idee' && zahl_korrektur('preise so 0,50 bis 12 euro, nein bis 15') === 'preise so 0,50 bis 15 euro');
pruefe('Verteilung: „je“ verteilt nur die Zahl seines Satzteils, nie einen Artikel; Dezimalzahlen bleiben ganz',
    zuordnung_verteilt(['Erstell 15 Lernkarten mit je einer Frage.']) === [] && zuordnung_verteilt(['Erstell 15 Lernkarten mit je 2 Fragen.']) === [['2']]);
$e = zuordnung_ablauf($w14, 'brüche', $k14, $fake([['form' => 'Gib mir 10 Übungen pro Thema, keine Lösungen.'] + $z14v, ['form' => 'Gib mir 10 Übungen pro Thema, 3 Seiten, keine Lösungen.'] + $z14v]), microtime(true) + 30);
$e2 = zuordnung_ablauf($w14, 'brüche', $k14, $fake([['form' => 'Gib mir die Lösungen.'] + $z14v, ['form' => 'Gib mir 10 Übungen, 3 Seiten, keine Lösungen.'] + $z14v]), microtime(true) + 30);
pruefe('Ablauf: ohne mangelfreie Fassung gilt die KI-Fassung mit den wenigsten Mängeln, wenn keiner hart ist; haben beide einen harten, gilt die mit weniger harten (Entscheidung ablauf)',
    $e['fassung'] === 'zuordnung1' && $e['maengel'] === ['„je/pro/jede“ dazugekommen'] && $e2['fassung'] === 'zuordnung2' && $e2['maengel'] === ['neue Zahl (3)']
    && zuordnung_hart(['„nur“ dazugekommen', 'neue Zahl (5)', 'FORM fehlt', '„nicht/kein/ohne“ weggefallen']) === ['neue Zahl (5)', 'FORM fehlt', '„nicht/kein/ohne“ weggefallen'],
    json_encode([$e['fassung'], $e['maengel'], $e2['fassung']], JSON_UNESCAPED_UNICODE));
pruefe('PASST WENN: ein Prüfpunkt als Nebensatz ohne „dass“ wird ein ganzer Satz', passt_hauptsatz('die Preise zwischen 0,50 und 15 Euro liegen') === 'die Preise liegen zwischen 0,50 und 15 Euro.'
    && passt_hauptsatz('jede Übung eine Lösung hat') === 'jede Übung hat eine Lösung.' && passt_hauptsatz('Es sind 10 Übungen.') === 'Es sind 10 Übungen.');
pruefe('Definition: FORM nennt kein Beispiel „Tabelle“', !str_contains(BAUSTEIN_DEFINITION['FORM']['hinein'], 'Tabelle'));
pruefe('Befund: ausgeschriebenes Kürzel und Tippfehler-Bruchstück sind nicht verschwunden',
    zuordnung_verschwunden(['aufgabe' => 'Erstell mir Übungen zu BWL für die HAK.'] + $w14, 'bwl', 'AUFGABE: Erstell mir Übungen zu Betriebswirtschaftslehre für die Handelsakademie.') === []
    && zuordnung_verschwunden(['form' => 'ohne lösungen unt kurz'] + $w14, 'x', zuordnung_prompt($w14, $z14)) === []);
// über den Server mit der Mistral-Attrappe: Siegel, Kosten, Anzahl der Anfragen
$attr14 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr14); $lauf_ordner[] = $attr14;
copy(TESTS . '/mistral_attrappe.php', "$attr14/index.php");
[$pa14, $attr14_url] = server($attr14);
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => str_replace('/api.php', '/index.php', $attr14_url), 'herkunft_tageslimit_eur' => 0, 'tageslimit_eur' => 0]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p14s, $url] = server($o);
$g14 = vier_anfragen($url, 'brüche', $w14['klasse']); // angetippt: 5. Klasse AHS // Idee ohne Fach: die Attrappe nennt keins, Getipptes muss ankommen (Entscheidung nichts-geht-verloren)
$v14 = $g14['verlauf'];
$eur14 = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true)['tag']['eur'];
$schluss = function (array $bau) use (&$url, $v14, $g14, $attr14, $w14): array {
    @unlink("$attr14/zuordnungen");
    [$s, $d] = anfrage($url, ['nachrichten' => [...$v14, ['role' => 'user', 'content' => json_encode($bau, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g14['siegel'],
        'klasse' => $w14['klasse']]);
    return [$s, (string)($d['antwort']['prompt'] ?? ''), $d['antwort']['geschliffen'] ?? null, strlen((string)@file_get_contents("$attr14/zuordnungen"))];
};
$w14s = ['aufgabe' => 'Erstell mir Übungen zu Brüchen.', 'form' => 'Gib mir 10 Übungen, ohne Lösungen.'] + $w14; // die Menge schon in FORM
[$s, $pz, $g, $nz] = $schluss($w14s);
$an = json_decode((string)@file_get_contents("$attr14/letzte_anfrage.json"), true) ?? [];
pruefe('Server: genau eine Zuordnung, Prompt gilt (200)', $s === 200 && $g === true && $nz === 1 && str_contains($pz, 'FORM: Gib mir 10 Übungen, ohne Lösungen.'), "Status $s $nz $pz");
pruefe('Server: die letzte Anfrage ist die Zuordnung mit Definition und strengem Format, keine Prüfung',
    str_contains($an['koerper']['messages'][0]['content'] ?? '', BAUSTEIN_KEINER) && ($an['koerper']['max_tokens'] ?? 0) === ZUORDNEN_AUSGABE_TOKEN
    && in_array('lage', $an['koerper']['response_format']['json_schema']['schema']['required'] ?? [], true));
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe verschiebt.'] + $w14);
pruefe('Server: verschobene Menge wird angenommen', $s === 200 && $g === true && $nz === 1 && str_contains($pz, 'AUFGABE: Erstell mir Übungen zu Brüchen.') && str_contains($pz, 'FORM: Schreib die Antwort ohne Lösungen. Gib mir 10 Übungen.'), "$nz $pz");
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe dreht.'] + $w14s);
pruefe('Server (Entscheidung ablauf): gedrehte Verneinung führt zum zweiten Versuch; bleibt sie, gilt die Zuordnung mit Befund, nie die zusammengesetzte Fassung',
    $s === 200 && $g === true && $nz === 2 && $pz !== prompt_bauen(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe dreht.'] + $w14s), "$nz $pz");
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe erfindet.'] + $w14s);
pruefe('Server: Ein neues Wort ist kein Befund des Servers, keine zweite Anfrage', $s === 200 && $g === true && $nz === 1, "$nz $pz");
// eine selbst getippte Antwort auf „Wobei brauchst du am meisten Hilfe?“ mit Termin, die verloren ist, löst die eine Nachfrage aus;
// verliert die Attrappe sie wieder, setzt der Server sie als Zitat ein (Entscheidung nichts-geht-verloren). Gewählte Inhalte prüft der Server nicht: Ihre Vorschläge
// stehen nicht im gesiegelten Verlauf, Angetipptes ließe sich nicht von Getipptem trennen.
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe schweigt.', 'haengt' => ['ich schreib am 12. mai die schularbeit'],
    'inhalte' => ['brüche addieren']] + $w14s);
pruefe('Server (Entscheidung nichts-geht-verloren): eine verlorene getippte Angabe mit Termin führt zu genau einer Nachfrage, danach steht sie als Zitat im HINTERGRUND; gewählte Inhalte zählen nicht als getippt',
    $s === 200 && $g === true && $nz === 2 && array_keys(prompt_zerlegen($pz)) === BAUSTEINE
    && str_contains(prompt_zerlegen($pz)['HINTERGRUND'] ?? '', str_replace('{zitate}', '„ich schreib am 12. mai die schularbeit“', SATZ_SELBST_GESCHRIEBEN))
    && !str_contains($pz, '„brüche addieren“'), "$nz $pz");
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen für die SA nicht, attrappe vergisst.'] + $w14s);
pruefe('Server: ein verschwundenes Kürzel führt zu genau einem zweiten Versuch, die Fassung mit ihm gilt', $s === 200 && $g === true && $nz === 2 && str_contains($pz, 'SA'), "$nz $pz");
$zj = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Server: der Schluss zählt je Anfrage eine Antwort, Kosten aller KI-Anfragen abgerechnet', ($zj['tag']['antworten'] ?? 0) === 4 + 6
    && abs(($zj['tag']['eur'] ?? 0) - $eur14 - (1 + 1 + 2 + 1 + 2 + 2) * $soll) < 0.01, json_encode($zj['tag']));
// Messung (Entscheidung wirkung-messen): Was die Person nicht weiß, steht als eigener Satz im HINTERGRUND, danach einmal der feste Satz SATZ_OFFEN
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe offen.'] + $w14s);
$hg14o = prompt_zerlegen($pz)['HINTERGRUND'] ?? '';
pruefe('Server (Entscheidung wirkung-messen): offen aus der Zuordnung steht im HINTERGRUND, gleich danach SATZ_OFFEN, einmal; ohne offen kein solcher Satz',
    $s === 200 && $g === true && str_contains($hg14o, 'Ich weiß nicht, ob Brüche mit Variablen kommen. ' . SATZ_OFFEN) && substr_count($pz, SATZ_OFFEN) === 1
    && !str_contains($schluss($w14s)[1], SATZ_OFFEN), "$nz $pz");
// Frist des Schlusses (Entscheidung ki-anbieter): Der Aufruf mit den Zuordnungen hat seine eigene Frist ki_frist_schluss_s, nicht ki_frist_s. Eine kurze
// ki_frist_s lässt der Zuordnung Zeit (vorher: Zeit aus, zusammengesetzte Fassung); eine kurze ki_frist_schluss_s in einstellungen.php gilt.
$einst14 = require "$o/intern/einstellungen.php";
file_put_contents("$o/intern/einstellungen.php", '<?php return ' . var_export(['ki_frist_s' => 1] + $einst14, true) . ';');
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe zoegert.'] + $w14s);
pruefe('Server (Entscheidung ki-anbieter): Der Schluss läuft in ki_frist_schluss_s: ki_frist_s 1 s, Zuordnung braucht 2 s, sie gilt trotzdem', $s === 200 && $g === true && $nz === 1, "Status $s, $nz, " . var_export($g, true));
file_put_contents("$o/intern/einstellungen.php", '<?php return ' . var_export(['ki_frist_schluss_s' => 1] + $einst14, true) . ';');
[$s, $pz, $g, $nz] = $schluss(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe zoegert.'] + $w14s);
pruefe('Server (Entscheidung ki-anbieter): ki_frist_schluss_s aus einstellungen.php kürzt den Schluss (1 s: keine Zuordnung, zusammengesetzt)', $s === 200 && $g === false && $nz === 0, "Status $s, $nz, " . var_export($g, true));
file_put_contents("$o/intern/einstellungen.php", '<?php return ' . var_export($einst14, true) . ';');
// Zähler fertiger Prompts: Jeder Schluss oben ging mit demselben Verlauf an den Server, alle mit 200 und fertigem Prompt; gezählt ist er einmal.
// Ein zweites Gespräch zählt dazu. Gespeichert ist nur die Zahl und je Tag eine Marke aus dem Siegel, kein Text.
$zf = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
$g14b = vier_anfragen($url, 'brüche kürzen', $w14['klasse']); // andere Idee: ein gleicher Verlauf wäre dasselbe Gespräch
[$s14b] = anfrage($url, ['nachrichten' => [...$g14b['verlauf'], ['role' => 'user', 'content' => json_encode($w14s, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g14b['siegel'], 'klasse' => $w14['klasse']]);
$zf2 = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
$zf2_roh = (string)file_get_contents("$o/intern/daten/zaehler.json");
pruefe('Zähler: derselbe Verlauf zählt einmal, egal wie oft der Schluss kommt; ein neues Gespräch zählt eins dazu; nur Zahl und Tagesmarken, kein Text',
    ($zf['prompts_fertig'] ?? null) === 1 && count($zf['tag']['fertig'] ?? []) === 1 && $s14b === 200 && ($zf2['prompts_fertig'] ?? null) === 2
    && count($zf2['tag']['fertig'] ?? []) === 2 && !str_contains($zf2_roh, 'Kürzen') && !str_contains($zf2_roh, 'brüche'),
    json_encode([$zf['prompts_fertig'] ?? null, $s14b, $zf2['prompts_fertig'] ?? null]));
proc_terminate($p14s); proc_terminate($pa14);
