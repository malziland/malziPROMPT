<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 40

declare(strict_types=1);

// ---------- Messung n3, Fehlerkarte Rang 3 und 4, Simulation S6; Zahltausch (Entscheidung eckdaten-und-form) ----------
echo "\nn3: spätere Angabe ersetzt Eckdatum, Zahltausch, Sprache des Ergebnisses, Simulation\n";
$n3w = ['idee' => 'referat vulkane island geo', 'aufgabe' => 'Erstell mir die Folien für mein Referat über Vulkane auf Island.', 'wozu' => 'Ich halte damit das Referat vor der Klasse.',
    'form' => 'Jede Folie hat einen Titel und 3 Stichpunkte.', 'klasse' => klassenwahl_wert('AHS', 5), 'hintergrund_satz' => '', 'inhalte' => ['Vulkantypen auf Island', 'Geothermie'],
    'vorwissen' => [], 'haengt' => [], 'eigener_text' => '', 'passt_wenn' => [], 'beispiel' => '', 'ergaenzung' => '', 'stichwort_frage' => '', 'stichwort' => '',
    'eckdaten' => [['art' => 'redezeit', 'zahl' => '10', 'einheit' => 'minute', 'bezug' => 'antwort']], 'eckdaten_eigen' => '',
    'eckdaten_fragen' => [['art' => 'redezeit', 'frage' => 'Wie lange dauert dein Referat?', 'bezug' => 'antwort']], 'offen' => []];
$n3z = ['aufgabe' => 'Erstell mir die Folien für mein Referat über Vulkane auf Island.', 'wozu' => 'Ich halte damit das Referat vor der Klasse.', 'lage' => '',
    'stoff' => ['Vulkantypen auf Island', 'Geothermie'], 'form' => 'Jede Folie hat einen Titel und 3 Stichpunkte.', 'passt_wenn' => ['Eine Folie erklärt die Geothermie.']];
$n3 = function (string $erg, array $z = [], array $w = []) use ($n3w, $n3z): array {
    $w = ['ergaenzung' => $erg] + $w + $n3w;
    $zz = (array)zuordnung_glaetten($z + $n3z, $w);
    return ['saetze' => eckdaten_saetze($w), 'z' => $zz, 'm' => zuordnung_maengel($zz, $w, 'referat vulkane island geo ' . implode(' ', zuordnung_eingaben($w))),
        'p' => zuordnung_prompt($w, $zz), 'offen' => offene_fragen($w), 'befund' => zuordnung_eckdaten_widerspruch($zz, $w)];
};
$n3a = $n3('ca 12 minuten');
$n3b = $n3('ca 12 minuten', ['form' => 'Die Präsentation dauert etwa 12 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.']);
pruefe('n3 Rang 4: eine spätere Angabe der Person zur selben Sache ersetzt den angetippten Eckdaten-Wert (10 Minuten, dann „ca 12 minuten“): kein alter Satz, 10 nicht verloren, Frage bleibt beantwortet',
    $n3a['saetze'] === ['Die Präsentation dauert 12 Minuten.'] && $n3a['m'] === [] && $n3a['offen'] === []
    && str_contains($n3a['p'], 'Die Präsentation dauert 12 Minuten.') && !preg_match('/(?<!\d)10 Minuten/u', $n3a['p'])
    && $n3b['m'] === [] && $n3b['befund'] === [] && substr_count($n3b['p'], '12 Minuten') === 1 && !str_contains($n3b['p'], 'dauert 12 Minuten.'),
    json_encode([$n3a, $n3b], JSON_UNESCAPED_UNICODE));
$n3keep = array_map(fn($e) => $n3($e)['saetze'], ['max 12 minuten', '5 minuten pro folie', '2 minuten einleitung', '10 bis 12 minuten', 'ca 10 minuten', 'ich übe 20 minuten am abend']);
pruefe('n3 Rang 4 greift nicht: eine Grenze, eine Verteilung, eine andere Sache mit derselben Einheit, eine Spanne um den Wert oder derselbe Wert ersetzen nichts',
    array_unique(array_map('json_encode', $n3keep)) === [json_encode(['Die Präsentation dauert 10 Minuten.'])], json_encode($n3keep, JSON_UNESCAPED_UNICODE));
$n3c = $n3('ca 12 minuten, 4 stichpunkte pro folie', ['form' => 'Jede Folie hat einen Titel und Stichpunkte.'], ['form' => 'Jede Folie hat einen Titel.']);
pruefe('n3 Rang 4: eine echte verlorene Zahl rutscht nicht durch (die 4 Stichpunkte aus der Abschlussfrage fehlen: hart)',
    in_array('Zahl weggefallen (4)', $n3c['m'], true) && zuordnung_hart($n3c['m']) !== [], json_encode($n3c['m'], JSON_UNESCAPED_UNICODE));
$n3t1 = $n3('', ['form' => 'Die Präsentation dauert 8 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.']);
$n3t2 = $n3('ca 12 minuten', ['form' => 'Die Präsentation dauert etwa 10 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.']);
pruefe('Entscheidung eckdaten-und-form: der Server tauscht nur die Zahl eines KI-Satzes zur selben Sache gegen den geltenden Eckdaten-Wert (8 → 10; nach „ca 12 minuten“ 10 → 12), danach steht der Wert genau einmal',
    $n3t1['z']['form'] === 'Die Präsentation dauert 10 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.' && substr_count($n3t1['p'], '10 Minuten') === 1 && $n3t1['m'] === []
    && $n3t2['z']['form'] === 'Die Präsentation dauert etwa 12 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.' && substr_count($n3t2['p'], '12 Minuten') === 1
    && !preg_match('/(?<!\d)10 Minuten/u', $n3t2['p']) && $n3t2['befund'] === [] && $n3t2['m'] === [],
    json_encode([$n3t1['z']['form'], $n3t1['p'], $n3t2['z']['form'], $n3t2['m']], JSON_UNESCAPED_UNICODE));
$n3n1 = $n3('ca 12 minuten', ['form' => 'Plane 10 Minuten Vorbereitung ein. Jede Folie hat einen Titel und 3 Stichpunkte.']);
$n3n2 = $n3('', ['form' => 'Die Präsentation dauert 8 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.'], ['form' => 'Die Präsentation dauert 8 Minuten.']);
$n3n3 = $n3('', ['form' => 'Die Präsentation dauert zehn Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.']);
$n3n4 = $n3('', ['form' => 'Erstell 8 Folien. Jede Folie hat einen Titel und 3 Stichpunkte.']);
$n3n5 = $n3('', ['form' => 'Die Präsentation dauert höchstens 15 Minuten. Jede Folie hat einen Titel und 3 Stichpunkte.']);
pruefe('Entscheidung eckdaten-und-form tauscht nicht: andere Sache mit derselben Einheit („10 Minuten Vorbereitung“), eine Zahl, die die Person selbst genannt hat, ein Zahlwort, eine Zahl ohne die Einheit, eine Grenze',
    str_contains($n3n1['z']['form'], 'Plane 10 Minuten Vorbereitung ein.') && str_contains($n3n1['p'], 'Die Präsentation dauert 12 Minuten.')
    && str_contains($n3n2['z']['form'], 'dauert 8 Minuten') && str_contains($n3n3['z']['form'], 'zehn Minuten')
    && str_contains($n3n4['z']['form'], 'Erstell 8 Folien.') && str_contains($n3n5['z']['form'], 'höchstens 15 Minuten'),
    json_encode([$n3n1['z']['form'], $n3n2['z']['form'], $n3n3['z']['form'], $n3n4['z']['form'], $n3n5['z']['form']], JSON_UNESCAPED_UNICODE));
// Rang 3: Sprache des Ergebnisses aus der Idee (Fall 4)
$n3s = ['idee' => 'englisch presentation australia animals', 'aufgabe' => 'Gliederung mit Sprechtext für deine Präsentation', 'wozu' => 'Ich halte damit die Präsentation vor der Klasse.',
    'form' => 'Jeder Abschnitt hat eine Überschrift und darunter den Sprechtext.', 'klasse' => klassenwahl_wert('AHS', 5), 'hintergrund_satz' => '', 'inhalte' => ['Kängurus', 'Koalas'],
    'vorwissen' => [], 'haengt' => [], 'eigener_text' => '', 'passt_wenn' => [], 'beispiel' => '', 'ergaenzung' => ''];
$n3sz = ['aufgabe' => 'Erstell mir eine Gliederung mit Sprechtext für meine Präsentation über Tiere in Australien.', 'wozu' => 'Ich halte damit die Präsentation vor der Klasse.', 'lage' => '',
    'stoff' => ['Kängurus', 'Koalas'], 'form' => 'Jeder Abschnitt hat eine Überschrift und darunter den Sprechtext.', 'passt_wenn' => ['Ein Abschnitt erklärt die Kängurus.']];
$n3sm = fn(array $w, array $z = []) => zuordnung_maengel((array)zuordnung_glaetten($z + $n3sz, $w + $n3s), $w + $n3s, 'australia animals ' . implode(' ', zuordnung_eingaben($w + $n3s)));
pruefe('n3 Rang 3: eine Sprache des Ergebnisses aus der Idee („englisch presentation“) fehlt im Prompt: harter Mangel und Anlass für die Nachfrage; steht sie da, kein Mangel',
    $n3sm([]) === ['FORM: Sprache des Ergebnisses „Englisch“ fehlt'] && zuordnung_hart($n3sm([])) !== [] && zuordnung_nachfragen($n3sm([])) !== []
    && $n3sm([], ['form' => 'Schreib alles auf Englisch. Jeder Abschnitt hat eine Überschrift und darunter den Sprechtext.']) === []
    && sprachen_ergebnis(['idee' => 'präsentation auf englisch', 'aufgabe' => 'x']) === ['englisch']
    && sprachen_ergebnis(['idee' => 'Englisch-Präsentation über Haie', 'aufgabe' => 'Folien für meine Präsentation']) === ['englisch']
    && sprachen_ergebnis(['idee' => 'englische präsentation', 'aufgabe' => 'Folien für meine Präsentation']) === ['englisch'],
    json_encode([$n3sm([]), $n3sm([], ['form' => 'Schreib alles auf Englisch. Jeder Abschnitt hat eine Überschrift und darunter den Sprechtext.'])], JSON_UNESCAPED_UNICODE));
pruefe('n3 Rang 3 greift nicht beim Schulfach: Schulwort dahinter, Fachbezug, ohne Wort dahinter, Wort nicht in der AUFGABE, Deutsch',
    sprachen_ergebnis(['idee' => 'englisch schularbeit vokabeln lernen', 'aufgabe' => 'Erstell mir einen Lernplan für die Schularbeit']) === []
    && sprachen_ergebnis(['idee' => 'Englischtest if clauses', 'aufgabe' => 'Erstell mir Übungen für den Test']) === []
    && sprachen_ergebnis(['idee' => 'vokabeln lernen für englisch', 'aufgabe' => 'Erstell mir Lernkarten mit Vokabeln']) === []
    && sprachen_ergebnis(['idee' => 'vokabeln lernen englisch', 'aufgabe' => 'Erstell mir Lernkarten mit Vokabeln']) === []
    && sprachen_ergebnis(['idee' => 'englisch vokabeln', 'aufgabe' => 'Erstell mir einen Lernplan']) === []
    && sprachen_ergebnis(['idee' => 'deutsch referat auf deutsch', 'aufgabe' => 'Folien für mein Referat']) === []
    && $n3sm(['idee' => 'präsentation tiere australien für die englisch-schularbeit']) === []);
// S6: Regeln der simulierten Person (tests/lauf.php)
$n3l = messlauf_quelle();
pruefe('S6: die simulierte Person tippt nur Passendes, sagt ohne Angabe „weiter“ statt Vorschlag 1, wählt bei Einzelwahl einen Knopf je Zeile und nennt bei der Abschlussfrage, was fehlt',
    !str_contains($n3l, 'sonst nimm Vorschlag 1') && str_contains($n3l, 'tippst du nie an') && str_contains($n3l, 'statt den nächstgelegenen Knopf zu nehmen')
    && str_contains($n3l, 'Ohne „mehrere wählbar“ ist es eine Einzelwahl: genau eine Nummer') && str_contains($n3l, 'nie zwei Knöpfe derselben Zeile')
    && str_contains($n3l, 'Bei der Abschlussfrage') && str_contains($n3l, 'Nur wenn nichts fehlt, schreib'));
