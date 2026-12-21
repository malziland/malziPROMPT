<?php
// Attrappe der Mistral-API für tests/lauf_alle.php: merkt sich die letzte Anfrage und antwortet in Mistral-Form.
// Steuerung über die letzte Eingabe: "zu lang" -> finish_reason length, "kaputt" -> Status 500 (Fehlertext mit
// Teilen der Eingabe, wie es eine echte API tun kann), "kaputt200" -> Status 200 ohne JSON (wie ein Abbruch mitten
// in der Antwort), "unbrauchbar" -> gültige Antwort ohne Inhalt, sonst eine gültige Antwort (Anfrage 1, 2 oder 3).
// Anfragen in Claude-Form (Messages API: System oben, Format in output_config) beantwortet sie ebenso, in Claude-Form: Die Anfrage wird
// unten in die Mistral-Form gebracht, die Antwort beim Senden zurück (ob_start). So prüft tests/lauf_alle.php beide Anbieter mit denselben Wörtern.
$roh = file_get_contents('php://input');
$k = json_decode($roh, true);
file_put_contents(__DIR__ . '/letzte_anfrage.json', json_encode([
    'auth' => $_SERVER['HTTP_AUTHORIZATION'] ?? '',
    'x_api_key' => $_SERVER['HTTP_X_API_KEY'] ?? '',
    'beta' => $_SERVER['HTTP_ANTHROPIC_BETA'] ?? '',
    'arbeitsbereich' => $_SERVER['HTTP_ANTHROPIC_WORKSPACE_ID'] ?? '',
    'pfad' => $_SERVER['REQUEST_URI'] ?? '',
    'koerper' => $k,
], JSON_UNESCAPED_UNICODE));
file_put_contents(__DIR__ . '/anfragen.jsonl', json_encode($k, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND); // alle Anfragen, je eine Zeile (Entscheidung aufbau)
header('Content-Type: application/json');
if (is_array($k) && isset($k['output_config'])) {
    $text = fn($c) => is_array($c) ? implode("\n", array_map(fn($b) => ($b['type'] ?? '') === 'text' ? (string)$b['text'] : '', $c)) : (string)$c;
    $k['messages'] = [['role' => 'system', 'content' => $text($k['system'] ?? '')],
        ...array_map(fn($m) => ['role' => $m['role'], 'content' => $text($m['content'])], $k['messages'] ?? [])];
    $schema = $k['output_config']['format']['schema'] ?? null;
    // Festes Format mit Möglichkeiten (anyOf, Entscheidung aufbau): Die Attrappe nimmt wie Claude die Möglichkeit, die die letzte Zeile
    // „ANTWORTFORMAT: …“ im Gespräch nennt (bei der Nachfrage steht sie an der Nachricht davor), und nimmt die Zeilen aus dem Text.
    // Ohne passende Zeile Fehler 400: So fällt jede Anfrage auf, deren Zeile nicht zu einer Möglichkeit führt. „attrappe falsch“ im
    // Gespräch: die letzte andere Möglichkeit, wie eine KI, die die Zeile übersieht (der Server prüft gegen das Teil-Schema).
    if (is_array($schema) && isset($schema['anyOf'])) {
        $alles = implode("\n", array_column($k['messages'], 'content'));
        preg_match_all('/\n\nANTWORTFORMAT: ([^\n]*)$/mu', $alles, $zeilen);
        $zeile = end($zeilen[1]);
        $schema = null;
        foreach ($k['output_config']['format']['schema']['anyOf'] as $s) {
            if ($zeile !== false && implode(', ', array_keys($s['properties'])) === $zeile) {
                $schema = $s;
            }
        }
        if ($schema !== null && str_contains($alles, 'attrappe falsch')) {
            $andere = array_values(array_filter($k['output_config']['format']['schema']['anyOf'], fn($s) => $s !== $schema));
            $schema = end($andere);
        }
        if ($schema === null) {
            http_response_code(400);
            echo json_encode(['object' => 'error', 'type' => 'invalid_request_error', 'message' => 'Attrappe: keine Möglichkeit zur Zeile ANTWORTFORMAT']);
            exit;
        }
        file_put_contents(__DIR__ . '/moeglichkeit', implode(', ', array_keys($schema['properties']))); // welche Möglichkeit die Attrappe nahm
        $k['messages'] = array_map(fn($m) => ['role' => $m['role'], 'content' => (string)preg_replace('/\n\nANTWORTFORMAT: [^\n]*$/u', '', $m['content'])], $k['messages']);
    }
    if (is_array($schema)) {
        $k['response_format'] = ['type' => 'json_schema', 'json_schema' => ['schema' => $schema]];
    }
    ob_start(function (string $aus): string {
        $d = json_decode($aus, true);
        if (!is_array($d)) {
            return $aus; // „kaputt200“: kein JSON, wie ein Abbruch
        }
        if (($d['object'] ?? '') === 'error') {
            return (string)json_encode(['type' => 'error', 'error' => ['type' => $d['type'] ?? '', 'message' => $d['message'] ?? '']], JSON_UNESCAPED_UNICODE);
        }
        $w = $d['choices'][0] ?? [];
        return (string)json_encode(['id' => 'attrappe', 'type' => 'message', 'role' => 'assistant', 'model' => $d['model'] ?? '',
            'content' => [['type' => 'thinking', 'thinking' => '', 'signature' => 'attrappe'], ['type' => 'text', 'text' => (string)($w['message']['content'] ?? '')]],
            'stop_reason' => ($w['finish_reason'] ?? '') === 'length' ? 'max_tokens' : 'end_turn']
            + (isset($d['usage']) ? ['usage' => ['input_tokens' => $d['usage']['prompt_tokens'], 'output_tokens' => $d['usage']['completion_tokens'],
                'cache_read_input_tokens' => 0, 'cache_creation_input_tokens' => 0]] : []), JSON_UNESCAPED_UNICODE);
    });
}
$letzte = end($k['messages'])['content'] ?? '';
$letzte = (string)preg_replace('/^KLASSE: [^\n]*\nIDEE: /u', '', $letzte); // Anfrage 1: Klasse vor der Idee (ki_verlauf())
if ($letzte === 'kaputt') {
    http_response_code(500);
    echo json_encode(['object' => 'error', 'type' => 'internal_error', 'message' => 'Attrappe: interner Fehler bei Eingabe GEHEIMTEXT']);
    exit;
}
if ($letzte === 'kaputt200') {
    echo '<br />abgebrochen';
    exit;
}
$felder = $k['response_format']['json_schema']['schema']['required'] ?? null;
// Deutung (Entscheidung ablauf): Steuerung über die Eingabe zwischen <<< und >>>. „erfinden“ -> zusatz mit fremdem Wort,
// „nummer9“ -> Wahl 9, „einmal503“ -> erst Fehler 503, „zurueck form“ -> Rücknahme eines nicht gewählten Teils, sonst Wahl 1 mit dem Rest als zusatz.
if (is_array($felder) && in_array('wahl', $felder, true)) {
    preg_match('/<<<(.*)>>>/su', $letzte, $m);
    $e = $m[1] ?? '';
    file_put_contents(__DIR__ . '/aufrufe', 'x', FILE_APPEND); // zählt die Deutungs-Anfragen (zweiter Versuch)
    if (str_contains($e, 'immer503') || str_contains($e, 'einmal503') && !is_file(__DIR__ . '/einmal503')) { // „einmal503“: erst Fehler 503, beim zweiten Versuch gültig
        touch(__DIR__ . '/einmal503');
        http_response_code(503);
        echo json_encode(['object' => 'error', 'type' => 'service_unavailable', 'message' => 'Attrappe: überlastet']);
        exit;
    }
    $d = ['wahl' => [1], 'zusatz' => trim((string)preg_replace('/^\d+\s*/u', '', $e)), 'zurueck' => [], 'frage' => false, 'baustein' => ''];
    if (str_contains($e, 'erfinden')) { $d['zusatz'] = 'erfinden mit Zauberwort'; }
    if (str_contains($e, 'nummer9')) { $d = ['wahl' => [9], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'baustein' => '']; }
    if (str_contains($e, 'zurueck form')) { $d = ['wahl' => [], 'zusatz' => '', 'zurueck' => ['form'], 'frage' => false, 'baustein' => '']; }
    echo json_encode(['id' => 'attrappe', 'object' => 'chat.completion', 'model' => $k['model'] ?? '',
        'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => json_encode($d, JSON_UNESCAPED_UNICODE)], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 1000000, 'completion_tokens' => 1000000, 'total_tokens' => 2000000]], JSON_UNESCAPED_UNICODE);
    exit;
}
// Zuordnung (Entscheidung sieben-bausteine): Steuerung über Wörter im Gesammelten. Jedes Gesammelte bleibt im Baustein seines Schritts;
// „attrappe erfindet“ -> neues Nomen in der AUFGABE, „attrappe dreht“ -> „ohne“ wird „mit“, „attrappe verliert“ -> Stoff fehlt,
// „attrappe verschiebt“ -> die Menge aus der AUFGABE wandert in FORM, „attrappe vergisst“ -> nur die erste Zuordnung lässt die Lage
// weg (samt Kürzel darin), „attrappe schweigt“ -> jede Zuordnung lässt die Lage weg, „attrappe offen“ -> ein Satz in offen (Entscheidung wirkung-messen). Ausformulieren (Entscheidung ablauf): Fehlen Prüfpunkte, kommt je Stoff-Angabe einer dazu, bis es
// ZUORDNUNG_PASST_MIN (3) sind; eine FORM als Bruchstück wird ein ganzer Satz; „attrappe karg“ -> keiner dazu, „attrappe formuliert“ -> Aufbau in ganzen Sätzen in FORM
// (nur Wörter des Prompt-Handwerks), „attrappe umgeht“ -> „Lösungen am Ende“ trotz „ohne Lösungen“. Zählt in zuordnungen.
$antwort = function (array $d) use ($k): never {
    echo json_encode(['id' => 'attrappe', 'object' => 'chat.completion', 'model' => $k['model'] ?? '',
        'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => json_encode($d, JSON_UNESCAPED_UNICODE)], 'finish_reason' => 'stop']],
        'usage' => ['prompt_tokens' => 1000000, 'completion_tokens' => 1000000, 'total_tokens' => 2000000]], JSON_UNESCAPED_UNICODE);
    exit;
};
$erste = (string)($k['messages'][1]['content'] ?? ''); // die Eingabe der ersten Zuordnung, auch beim zweiten Versuch
if (is_array($felder) && in_array('lage', $felder, true)) {
    $zn = strlen((string)@file_get_contents(__DIR__ . '/zuordnungen'));
    file_put_contents(__DIR__ . '/zuordnungen', 'x', FILE_APPEND);
    if (str_contains($erste, 'attrappe zoegert')) { // Frist des Schlusses (Entscheidung ki-anbieter): jede Zuordnung braucht 2 s
        sleep(2);
    }
    $z = ['aufgabe' => '', 'wozu' => '', 'lage' => '', 'stoff' => [], 'form' => '', 'passt_wenn' => []];
    $liste = '';
    foreach (explode("\n", $erste) as $zeile) {
        if (preg_match('/^Schritt (AUFGABE|WOZU|FORM): (.*)$/u', $zeile, $t)) { $z[strtolower($t[1])] = $t[2]; $liste = ''; }
        elseif (preg_match('/^Vorschlag zur Lage: (.*)$/u', $zeile, $t)) { $z['lage'] = $t[1]; $liste = ''; }
        elseif (preg_match('/^Schritt (INHALTE|PASST WENN|WAS ICH SCHON KANN ODER HABE|WO ICH HÄNGE)[ ,]/u', $zeile, $t)) { $liste = match ($t[1]) { 'INHALTE' => 'stoff', 'PASST WENN' => 'passt_wenn', default => 'lage' }; }
        elseif ($liste === 'lage' && str_starts_with($zeile, '- ')) { $z['lage'] = trim($z['lage'] . ' ' . substr($zeile, 2) . '.'); } // Vorwissen und wo die Person hängt (Entscheidung fragen)
        elseif ($liste !== '' && str_starts_with($zeile, '- ')) { $z[$liste][] = substr($zeile, 2); }
        else { $liste = ''; }
    }
    // ausformulieren wie die KI: eine FORM, die als Bruchstück getippt ist („Ohne Lösungen.“), wird ein ganzer Satz
    if (preg_match('/^(?:Ohne|Mit|Auf|In|Als)\s/u', $z['form'])) { $z['form'] = 'Schreib die Antwort ' . lcfirst($z['form']); }
    if (!str_contains($erste, 'attrappe karg')) {
        foreach ($z['stoff'] as $st) {
            if (count($z['passt_wenn']) < 3) { $z['passt_wenn'][] = "Die Antwort behandelt $st."; }
        }
    }
    if (str_contains($erste, 'attrappe formuliert')) { $z['form'] .= ' Erklär jeden Teil zuerst kurz, zeig dann ein Beispiel Schritt für Schritt und schließ mit einer kurzen Zusammenfassung.'; }
    if (str_contains($erste, 'attrappe umgeht')) { $z['form'] .= ' Stell die Lösungen ans Ende.'; }
    if (str_contains($erste, 'attrappe erfindet')) { $z['aufgabe'] .= ' Nimm auch Wurzelrechnungen dazu.'; }
    if (str_contains($erste, 'attrappe dreht')) { $z['form'] = str_replace(['Ohne', 'ohne'], ['Mit', 'mit'], $z['form']); }
    if (str_contains($erste, 'attrappe verliert')) { $z['stoff'] = []; }
    if (str_contains($erste, 'attrappe vergisst') && $zn === 0) { $z['lage'] = ''; }
    if (str_contains($erste, 'attrappe schweigt')) { $z['lage'] = ''; }
    if (str_contains($erste, 'attrappe offen')) { $z['offen'] = ['Ich weiß nicht, ob Brüche mit Variablen kommen.']; } // was die Person nicht weiß (Entscheidung wirkung-messen)
    if (str_contains($erste, 'attrappe verschiebt') && preg_match('/ (\d+) (\p{L}+)/u', $z['aufgabe'], $mm)) {
        $z['aufgabe'] = str_replace(" {$mm[1]} ", ' ', $z['aufgabe']);
        $z['form'] .= " Gib mir {$mm[1]} {$mm[2]}.";
    }
    $antwort($z);
}
// Frist und Nachfrage (web/api.php): „attrappe haengt“ irgendwo im Gespräch -> jede Antwort braucht 8 s, „attrappe langsam“ -> 2 s;
// „attrappe weich“ -> PASST WENN mit nicht prüfbaren Vorschlägen (löst die Nachfrage aus). Jede solche Anfrage zählt in bildschirme.
$gespraech = (string)json_encode($k['messages'] ?? [], JSON_UNESCAPED_UNICODE);
file_put_contents(__DIR__ . '/bildschirme', 'x', FILE_APPEND);
if (str_contains($gespraech, 'attrappe haengt')) {
    sleep(8);
} elseif (str_contains($gespraech, 'attrappe langsam')) {
    sleep(2);
}
$v = fn(string ...$t) => array_map(fn($x) => ['knopf' => $x, 'satz' => $x], $t);
$frage = fn(string $f) => ['frage' => $f, 'betont' => 'Was', 'warum' => 'Damit die KI weiß, was rauskommt.', 'empfohlen' => true,
    'vorschlaege' => $v('Folien', 'Handout', 'Sprechtext')];
$ohne_fakten = ['luecke' => ['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => []], 'eckdaten' => ['warum' => '', 'fragen' => []]];
$bildschirm = ['hinweis' => '', 'aufgabe' => ['vorschlaege' => array_map(fn($x) => $x + $ohne_fakten, $v('Folien', 'Handout', 'Sprechtext'))] + $frage('Was soll die KI liefern?'),
    'hintergrund_satz' => '', 'eigener_text' => '', 'angabe' => '', 'kind' => '']; // keine Klassen-Vorschläge: die Klasse kommt aus der festen Klassenwahl
if (count($k['messages'] ?? []) >= 4) { // System, Idee, Antwort, Gewählt: Anfrage 2 (Entscheidung ablauf)
    $bildschirm = ['hinweis' => '', 'inhalte' => $frage('Was kommt dran?'), 'haengt' => $frage('Wobei brauchst du am meisten Hilfe?'), 'wozu' => ['schon' => '', 'vorschlaege' => $v('Ich halte ein Referat und will eine gute Note', 'Ich lerne damit und will den Test schaffen', 'Ich übe und will frei reden können')] + $frage('Wofür?')];
    if (str_contains((string)($k['messages'][1]['content'] ?? ''), 'flohmarkt')) { // nichts selbst zu tun: die Hilfe-Frage entfällt (Entscheidung fragen)
        $bildschirm['haengt'] = ['frage' => '', 'betont' => '', 'warum' => '', 'empfohlen' => false, 'vorschlaege' => []];
    }
    if (str_contains((string)($k['messages'][1]['content'] ?? ''), 'attrappe ohne knoepfe')) { // Inhalte-Frage ohne Knopf
        $bildschirm['inhalte']['vorschlaege'] = [];
    }
}
if (count($k['messages'] ?? []) >= 6) { // dazu die Antwort und die Wahl bis WOZU: Anfrage 3 (FORM); mit der gewählten FORM Anfrage 4 (PASST WENN, Entscheidung fragen)
    $bildschirm = ['umfang' => ['vorschlaege' => $v('4 bis 6 Folien', '8 bis 10 Folien', '12 bis 15 Folien')] + $frage('Wie viel?'), // Umfang als Einzelwahl (Entscheidung eckdaten-und-form, N5)
        'form' => ['vorschlaege' => $v('Folien', 'Handout', '4 bis 6 Folien')] + $frage('Wie?'), 'passt_wenn' => $frage('Woran?')];
}
if (str_contains($gespraech, 'attrappe weich') && isset($bildschirm['passt_wenn'])) {
    $bildschirm['passt_wenn']['vorschlaege'] = $v('Die Antwort ist verständlich', 'Die Folien sind übersichtlich', 'Es passt für mich');
}
// Neuversuch nach unbrauchbarer Antwort (Entscheidung ablauf): „attrappe einmal wirr“ -> nur die erste Anfrage mit genau diesem Gespräch bekommt „{}“
// (unbrauchbar für antwort_pruefen()), dieselbe Anfrage noch einmal eine gültige; „attrappe immer wirr“ -> jede. „attrappe einmal code“ und
// „attrappe immer code“ -> ebenso, aber die AUFGABE-Knöpfe sind nur Code-Reste: antwort_pruefen() besteht, nach antwort_waehlen() bleibt
// kein lesbarer Knopf (vorschlaege_fehlen()). „Erstes Mal“ gilt je Gespräch (Marke mit seinem Hash), eine Nachfrage ist ein anderes Gespräch.
$einmal = str_contains($gespraech, 'attrappe einmal ') && !is_file(__DIR__ . '/einmal-' . md5($gespraech));
if ($einmal) {
    touch(__DIR__ . '/einmal-' . md5($gespraech));
}
$wirr = str_contains($gespraech, 'attrappe immer wirr') || $einmal && str_contains($gespraech, 'attrappe einmal wirr');
if ((str_contains($gespraech, 'attrappe immer code') || $einmal && str_contains($gespraech, 'attrappe einmal code')) && isset($bildschirm['aufgabe'])) {
    foreach (['Erklär {mir} Inflation', 'Erstell "Lernkarten": zu Inflation', 'Mach {ein} Quiz'] as $i => $code) {
        $bildschirm['aufgabe']['vorschlaege'][$i] = ['knopf' => $code, 'satz' => "$code."] + $bildschirm['aufgabe']['vorschlaege'][$i];
    }
}
if (is_array($felder)) { // nur die Felder, die das verlangte Format hat (AUFGABE oder Hintergrund)
    $bildschirm = array_intersect_key($bildschirm, array_flip($felder));
}
echo json_encode([
    'id' => 'attrappe', 'object' => 'chat.completion', 'model' => $k['model'] ?? '',
    'choices' => [[
        'index' => 0,
        'message' => ['role' => 'assistant', 'content' => $letzte === 'unbrauchbar' || $wirr ? '{}' : json_encode($bildschirm, JSON_UNESCAPED_UNICODE)],
        'finish_reason' => $letzte === 'zu lang' ? 'length' : 'stop',
    ]],
] + ($letzte === 'ohne usage' ? [] : ['usage' => ['prompt_tokens' => 1000000, 'completion_tokens' => 1000000, 'total_tokens' => 2000000]]), // „ohne usage“: Antwort ohne Verbrauchsangaben
JSON_UNESCAPED_UNICODE);
