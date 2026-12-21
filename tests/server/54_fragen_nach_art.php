<?php
// Fragen nach der Art des Ergebnisses (Entscheidung fragen): Wer etwas Fertiges will, wird nie gefragt, wobei er Hilfe braucht.

declare(strict_types=1);

echo "\nFragen nach der Art des Ergebnisses\n";
$s54 = rest_schema('lage');
$v54 = array_map(fn($x) => ['knopf' => $x], ['Ich weiß nicht, wie ich anfange', 'Mir fehlt der Schluss', 'Ich habe zu viel Stoff']);
$ki54 = fn(array $mehr) => ['hinweis' => '', 'haengt' => $mehr + ['frage' => 'Wobei brauchst du Hilfe?', 'betont' => 'Hilfe', 'warum' => 'w', 'vorschlaege' => $v54,
    'empfohlen' => false, 'anfang' => 'Ich fange bei null an'], 'wozu' => ['schon' => 'Ich gebe es ab und will fertig sein.', 'frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false]];
$nach54 = fn(array $mehr) => antwort_glaetten(antwort_ergaenzen($ki54($mehr), $s54));
pruefe('Art steht im Antwortformat vorn, mit genau den Arten des Servers', $s54['properties']['haengt']['required'][0] === 'art' && array_key_first($s54['properties']['haengt']['properties']) === 'art'
    && $s54['properties']['haengt']['properties']['art']['enum'] === array_keys(ERGEBNIS_ARTEN));
foreach (ERGEBNIS_ARTEN as $art => $darf) {
    $a = $nach54(['art' => $art]);
    $n = count($a['haengt']['vorschlaege']);
    pruefe("Art „{$art}“: Frage und Knopf „von vorn“ nur, wo sie passen; die Antwort bleibt brauchbar", antwort_pruefen($a, $s54) === null && $a['haengt']['art'] === $art
        && ($darf['frage'] ? $a['haengt']['frage'] !== '' && $n === ($darf['anfang'] ? 4 : 3) : $a['haengt']['frage'] === '' && $n === 0), json_encode($a['haengt'], JSON_UNESCAPED_UNICODE));
    $u = umfang_nach_art(['umfang' => ['frage' => 'Wie viel?', 'vorschlaege' => [['knopf' => '5 Seiten']]]], [['role' => 'user', 'content' => 'x'], ['role' => 'assistant', 'content' => json_encode($a)]]);
    pruefe("Art „{$art}“: Umfang nur, wo die Menge frei ist", ($u['umfang']['frage'] !== '') === $darf['umfang']);
}
foreach ([[], ['art' => 'anderes'], ['art' => ['lernen']], ['art' => null]] as $mehr) {
    pruefe('Ohne bekannte Art bleibt die Frage, wie sie ist: ' . json_encode($mehr), count($nach54($mehr)['haengt']['vorschlaege']) === 4);
}
pruefe('Ohne bekannte Art im Verlauf bleibt der Umfang', umfang_nach_art(['umfang' => ['frage' => 'Wie viel?']], [['role' => 'assistant', 'content' => 'kein JSON']])['umfang']['frage'] === 'Wie viel?'
    && ergebnis_art([['role' => 'user', 'content' => '{"haengt":{"art":"nachricht"}}']]) === '');
$f54 = ['umfang' => ['frage' => 'Wie viele Übungen?', 'betont' => 'viele', 'warum' => 'w', 'vorschlaege' => [['knopf' => '10 Übungen', 'satz' => 'Es sind 10 Übungen.']], 'empfohlen' => true]] + schein_ziel('lernen');
$f54_e = antwort_ergaenzen($f54, form_schema());
pruefe('Umfang mit nur einem Knopf: die Frage entfällt, FORM bleibt', $f54_e['umfang']['frage'] === '' && $f54_e['umfang']['vorschlaege'] === [] && $f54_e['form']['vorschlaege'] !== []
    && antwort_pruefen(array_intersect_key($f54_e, form_schema()['properties']), form_schema()) === null, json_encode($f54_e['umfang'], JSON_UNESCAPED_UNICODE));
$ab54 = [
    [['Ich verwechsle Mitose und Meiose', 'Ich weiß nicht, wie ich Erbgänge erkläre'], ['Mitose und Meiose', 'Erbgänge'], ['Erbgänge'], [0]],
    [['Ich rechne bei Körpern, etwa bei Raumdiagonalen, noch unsicher', 'Ich habe wenig Zeit'], ['Satz des Pythagoras', 'Raumdiagonalen in Körpern'], ['Satz des Pythagoras'], [0]],
    [['Ich verwechsle Mitose und Meiose', 'Ich habe wenig Zeit'], ['Mitose und Meiose', 'Erbgänge'], [], []], // nichts gewählt: nichts abgewählt
    [['Ich verwechsle Mitose und Meiose'], ['Mitose und Meiose', 'Erbgänge'], ['Erbgänge'], []], // träfe es alle, bleiben alle
    [['Ich kann den Beweis nicht', 'Ich habe wenig Zeit'], ['Beweis', 'Beweis mit Skizze'], ['Beweis'], []], // das Gewählte zählt
    [['Ein paar waren schon in London', 'Ich spreche frei'], ['London Eye', 'Big Ben'], ['Big Ben'], [], 'präsentation über london'], // das Thema ist nie abgewählt
    [['Ich mag das Eye in London nicht', 'Ich spreche frei'], ['London Eye', 'Big Ben'], ['Big Ben'], [0], 'präsentation über london'],
];
pruefe('Nicht gewählte Inhalte kommen bei der Frage zur Person nicht wieder',
    array_map(fn($f) => abgewaehlte_sachen($f[0], $f[1], $f[2], $f[4] ?? ''), $ab54) === array_column($ab54, 3), json_encode(array_map(fn($f) => abgewaehlte_sachen($f[0], $f[1], $f[2], $f[4] ?? ''), $ab54)));
$js54 = (string)file_get_contents(__DIR__ . '/../../web/seite/programm/vorschlaege.js');
$js54_a = strpos($js54, 'const sachWoerter='); $js54_b = strpos($js54, 'function abgewaehlt()');
$js54_ein = json_encode(array_map(fn($f) => [$f[0], $f[1], $f[2], $f[4] ?? ''], $ab54), JSON_UNESCAPED_UNICODE);
$js54_aus = $js54_a === false || $js54_b === false ? '' : trim((string)shell_exec('node -e ' . escapeshellarg(substr($js54, $js54_a, $js54_b - $js54_a) . "console.log(JSON.stringify($js54_ein.map(f=>abgewaehlteSachen(...f))))")));
pruefe('Die Seite rechnet dasselbe wie abgewaehlte_sachen()', $js54_aus === json_encode(array_column($ab54, 3)), $js54_aus);
$be54 = antwort_ergaenzen(['form' => [FRAGE_BEKANNT => '6 Folien'] + schein_ziel('lernen')['form']] + schein_ziel('lernen'), form_schema());
pruefe('Das Feld „bekannt“ steht im Antwortformat vorn und geht nie an die Seite', array_key_first(form_schema()['properties']['form']['properties']) === FRAGE_BEKANNT && !isset($be54['form'][FRAGE_BEKANNT]));
$sp54 = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
pruefe('Die Anleitung erklärt jede Art, die der Server kennt, in derselben Reihenfolge', (static function () use ($sp54): bool {
    preg_match_all('/^- (' . implode('|', array_keys(ERGEBNIS_ARTEN)) . '): /mu', $sp54, $m);
    return $m[1] === array_keys(ERGEBNIS_ARTEN);
})());
