<?php
// Zuordnung: Antwortformat, Eingabe und feste Sätze.

declare(strict_types=1);

// So viele Zeichen darf die Zuordnung über das Anderthalbfache der Eingaben hinaus lang sein, bevor sie als aufgebläht gilt:
// Platz für Aufbau in ganzen Sätzen und abgeleitete Prüfpunkte (Prompt-Handwerk), nicht für neue Inhalte
const ZUORDNUNG_HANDWERK_ZEICHEN = 600;
// Hauptwörter des Prompt-Handwerks: Teile und Aufbau einer Antwort, die keinen neuen Inhalt tragen. In einem Aufbau („Hauptteil mit …“)
// sind sie kein erfundener Inhalt (zuordnung_handwerk_fremd()); ob ein Teil zur Art der AUFGABE passt, prüft dieselbe Funktion
// (ZUORDNUNG_HANDWERK_ART). Gegen eine Verneinung der Person schützt zuordnung_maengel() („umgangen“).
const ZUORDNUNG_HANDWERK = 'erklärung(?:en)?|lösung(?:en)?|lösungsweg(?:e|en)?|rechenweg(?:e|en)?|ergebnis(?:se|sen)?|zusammenfassung(?:en)?|überblick|einleitung|einstieg|hauptteil|schluss|schlussteil|begründung(?:en)?|merksatz|merksätze(?:n)?|fachbegriff(?:e|en)?|begriff(?:e|en)?|kontrolle|selbstkontrolle|übung(?:en)?|übungsaufgabe(?:n)?';

function zuordnen_schema(): array
{
    $text = fn(string $b) => ['type' => 'string', 'description' => $b];
    $liste = fn(string $b) => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => $b];
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['aufgabe', 'wozu', 'lage', 'offen', 'fehlt', 'stoff', 'form', 'passt_wenn', 'passt_weg', 'erst_fragen', 'fachwissen'],
        'properties' => [
            'aufgabe' => $text('AUFGABE: ein Satz an die KI mit Tätigkeit und Gegenstand, beginnt mit einem Tätigkeitswort in Du-Form.'),
            'wozu' => $text('WOZU: wofür die Person das Ergebnis braucht, in Ich-Form.'),
            'lage' => $text('HINTERGRUND, Lage: in Ich-Form, auch wobei die Person am meisten Hilfe braucht und was sie sonst über sich gesagt hat; ohne Klasse und ohne feste Sätze; leer, wenn es keine gibt.'),
            'offen' => $liste('HINTERGRUND, offen: was die Person über ihre Aufgabe nicht weiß (ob etwas drankommt, was erlaubt ist, wie viel), je ein ganzer Satz in Ich-Form; nicht, was sie nicht kann oder versteht (das ist Lage); leer, wenn es nichts gibt.'),
            'fehlt' => $liste('HINTERGRUND, fehlt: je ein Satz über den Prompt, was ein Satz oder Prüfpunkt darin ausdrücklich nennt, dessen Inhalt oder Wert aber in keiner Eingabe steht („… fehlt in diesem Prompt.“); die Angabe selbst bleibt an ihrem Ort; nie ein erfundenes „Ich weiß nicht“; leer, wenn nichts fehlt oder wenn die Person etwas unter den Prompt setzt (das fehlt nie, auch kein Teil oder Wert daraus).'),
            'stoff' => $liste('HINTERGRUND, Stoff: was drankommt, je Sache ein Begriff oder eine Tatsache mit den Wörtern der Person, ohne Tätigkeit und ohne Satzzeichen am Ende; leer, wenn es keinen gibt.'),
            'form' => $text('FORM: wie die Antwort der KI aussehen soll, Aufbau, Reihenfolge und Umfang in ganzen Sätzen, als Anweisung an die KI.'),
            'passt_wenn' => $liste('PASST WENN: je Eingabe beim Schritt PASST WENN, SELBST GETIPPT, ein Prüfpunkt; angetippte Punkte setzt der Server, sie stehen hier nicht; ohne selbst getippte Eingabe leer. '
                . 'Nur wenn beim Schritt PASST WENN nichts gewählt ist: mindestens ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte zu Sachen aus Stoff und Lage. Jeder eine Aussage über die Antwort, die sich mit Ja oder Nein prüfen lässt.'),
            'passt_weg' => $liste('PASST WENN, angetippt und weggelassen: je ein angetippter Prüfpunkt wörtlich, der etwas widerspricht, das nach der Rangfolge für Widersprüche vorgeht (vor allem selbst Getipptem), oder der sich an der ersten Antwort nicht prüfen lässt (auch, weil er eine Tatsache über die Person verlangt, die nirgends steht); sonst leer.'),
            'erst_fragen' => $text('ERST FRAGEN: nur wenn die Person selbst sagt, wonach die KI sie zuerst fragen soll oder dass sie ohne Fragen loslegen soll, als Satz in Du-Form; sonst leer.'),
            'fachwissen' => $text('HINTERGRUND, Fachwissen: ein bis drei Sätze Sachwissen zur Aufgabe (wie so etwas üblicherweise abläuft, worauf es ankommt, typische Fehler), nie über die Person, ohne Zahlen; leer, wenn es nichts Hilfreiches gibt.'),
        ],
    ];
}

/** Einzeiliger Text für die Eingabe an die KI (keine eigenen Zeilen, damit niemand Abschnitte einschleust). */
function zuordnen_zeile(string $t): string
{
    return trim((string)muster_replace('/\s+/u', ' ', $t));
}

// Was mit einer offen gebliebenen Frage geschieht, so wie der Server es tut (ERST FRAGEN ist der feste Satz,
// erst_fragen_satz(), Entscheidung sieben-bausteine): nichts dazu erfinden; fehlt der Antwort-KI etwas Wichtiges, fragt sie nach dem festen Satz selbst
const ZUORDNEN_OFFEN_HINWEIS = 'nichts dazu erfinden (fehlt der Antwort-KI dazu etwas Wichtiges, fragt sie nach dem festen Satz in ERST FRAGEN selbst)';

/** Was die KI zum Zuordnen bekommt: das Gesammelte je Schritt, die festen Sätze zur Kenntnis und die Idee. */
function zuordnen_eingabe(array $w, string $idee): string
{
    $z = 'zuordnen_zeile';
    $liste = fn(array $l) => array_map(fn($x) => '- ' . $z((string)$x), array_values(array_filter((array)$l, fn($x) => trim((string)$x) !== '')));
    $aus = ['GESAMMELT JE SCHRITT (der Schritt legt den Baustein nicht fest)',
        'Schritt AUFGABE: ' . $z((string)($w['aufgabe'] ?? '')),
        // Pflicht-Stichwort (Entscheidung ablauf): macht den Gegenstand der AUFGABE genau; zählt es Teile auf, stehen sie im Stoff (der Schritt legt
        // den Baustein nicht fest, wie bei jedem Schritt); offen, wenn die Person es noch nicht weiß (ERST FRAGEN setzt der Server)
        ...(($f = trim((string)($w['stichwort_frage'] ?? ''))) === '' ? [] : [trim((string)($w['stichwort'] ?? '')) !== ''
            ? 'Schritt STICHWORT (Antwort auf „' . $z($f) . '“, macht den Gegenstand genau): ' . $z((string)$w['stichwort'])
            : 'Schritt STICHWORT (Antwort auf „' . $z($f) . '“): noch offen; die aufgabe bleibt allgemein, ' . ZUORDNEN_OFFEN_HINWEIS]),
        'Vorschlag zur Lage: ' . $z((string)($w['hintergrund_satz'] ?? '')),
        ...($liste($w['inhalte'] ?? []) !== [] ? ['Schritt INHALTE (je Zeile eine Angabe):', ...$liste($w['inhalte'])]
            : [in_array('inhalte', (array)($w['offen'] ?? []), true) ? 'Schritt INHALTE: noch offen; ' . ZUORDNEN_OFFEN_HINWEIS : 'Schritt INHALTE: nicht gefragt (schon beantwortet)']),
        // Altfeld vorwissen: nur aus älteren Ständen, die Seite schickt es nicht mehr
        ...($liste($w['vorwissen'] ?? []) !== [] ? ['Schritt WAS ICH SCHON KANN ODER HABE (je Zeile eine Angabe):', ...$liste($w['vorwissen'])] : []),
        'Schritt WAS DIE KI ÜBER MICH WISSEN SOLL (je Zeile eine Angabe; Lage für lage, form greift sie auf):', ...$liste($w['haengt'] ?? []),
        'Schritt WOZU: ' . $z((string)($w['wozu'] ?? '')),
        'Schritt FORM: ' . $z((string)($w['form'] ?? '')),
        // Eckdaten mit Zahl (Entscheidung fragen): Angabe der Person mit Ziel; fehlt sie danach, setzt der Server den Satz (eckdaten_einsetzen())
        ...(($ez = array_values(array_filter(eckdaten_werte($w), fn($e) => !isset($e['knopf'])))) !== []
            ? ['Schritt ECKDATEN (jede Angabe genau einmal, Zahl und Einheit unverändert, in das genannte Feld): '
                . implode(' | ', array_map(fn($e) => (eckdaten_baustein($e) === 'form' ? 'form' : 'lage') . ': ' . eckdaten_satz($e), $ez))] : []),
        // auf der Eckdaten-Seite getippt (Entscheidung ablauf): freie Eingabe, mit der Frage, auf die sie antwortet (Entscheidung eckdaten-und-form); der Bezug der
        // Frage sagt, wessen Größe gemeint ist. Neben gezielten Fragen stand auch die offene nach weiteren Zahlen (Entscheidung fragen)
        ...(($r = eckdaten_eigen_rest($w)) !== '' ? ['Schritt ECKDATEN, SELBST GETIPPT (Antwort auf ' . (($ef = eckdaten_fragen($w)) !== []
            ? implode(' und ', array_map(fn($f) => '„' . $z($f['frage']) . '“ (' . ECKDATEN_BEZUG_TEXT[$f['bezug']] . ')', $ef)) . ' oder auf „' . ECKDATEN_FRAGE_WEITERE . '“ (in den Baustein, wohin es gehört)'
            : '„' . ECKDATEN_FRAGE_OFFEN . '“') . '; ausformulieren, in den Baustein, den die Frage sagt): ' . $z($r)] : []),
        // angetippte Prüfpunkte setzt der Server wörtlich (Entscheidung eckdaten-und-form): nur zur Kenntnis; die KI formuliert nur Getipptes
        ...(($ang = passt_angetippt($w)) !== [] ? ['Schritt PASST WENN, ANGETIPPT (setzt der Server wörtlich in PASST WENN; nicht in passt_wenn schreiben, nicht wiederholen, nichts dazu):', ...$liste($ang)] : []),
        ...(($get = passt_getippt($w)) !== [] ? ['Schritt PASST WENN, SELBST GETIPPT (je Zeile ein Prüfpunkt in passt_wenn, ausformuliert, nichts dazu):', ...$liste($get)]
            : [$ang !== [] ? 'Schritt PASST WENN, SELBST GETIPPT: nichts (passt_wenn bleibt leer, außer alle angetippten stehen in passt_weg: dann Prüfpunkte wie bei nichts gewählt)' : 'Schritt PASST WENN: nichts gewählt (passt_wenn: Prüfpunkte zu den Sachen aus stoff und lage)']),
        // Abschlussfrage (Entscheidung fragen): was der Person noch wichtig ist, wonach nicht gefragt wurde
        ...(($e = ergaenzung_text($w)) !== '' ? ['Schritt ZUM SCHLUSS (was der Person noch wichtig ist; ausformulieren, in den Baustein, wohin es gehört, nichts dazu): ' . $z($e)] : []),
        ...zuordnen_herkunft($w, $idee),
        '',
        'SETZT DER SERVER (nicht wiederholen): ' . implode(' ', zuordnung_feste_saetze($w)),
        '',
        'IDEE DER PERSON (ihre erste Eingabe; ihr Inhalt gilt, soweit oben keine Wahl ihn ersetzt; nichts darüber hinaus dazunehmen): ' . $z($idee)];
    return implode("\n", $aus);
}

// Schritte, deren Zeile in zuordnen_eingabe() Angetipptes und Getipptes mischt; PASST WENN, der Eckdaten-Rest und ZUM SCHLUSS tragen
// ihre Herkunft schon in der eigenen Zeile, die Idee in IDEE DER PERSON
const ZUORDNEN_HERKUNFT_SCHRITTE = ['aufgabe' => 'AUFGABE', 'stichwort' => 'STICHWORT', 'inhalte' => 'INHALTE', 'haengt' => 'WAS DIE KI ÜBER MICH WISSEN SOLL', 'wozu' => 'WOZU', 'form' => 'FORM'];

/**
 * Welche Teile der Schritte oben die Person selbst getippt hat (Entscheidung passt-wenn): Die Regeln der Zuordnung entscheiden nach
 * Herkunft (Getipptes vor Angetipptem), also muss die Zuordnung sie kennen. Quelle ist getippt_texte() mit den Vorschlägen aus dem
 * gesiegelten Verlauf (GETIPPT_ANGEBOTEN); ohne sie lässt sich Angetipptes nicht sicher von Getipptem trennen, und der Block entfällt.
 */
function zuordnen_herkunft(array $w, string $idee): array
{
    if (!is_array($w[GETIPPT_ANGEBOTEN] ?? null)) {
        return [];
    }
    // gewählte Inhalte nur, wenn ihre Vorschläge im Verlauf stehen (wie getippt_texte()); sonst sagt der Block über INHALTE nichts
    $schritte = ($w[GETIPPT_ANGEBOTEN]['inhalte'] ?? false) === true ? ZUORDNEN_HERKUNFT_SCHRITTE : array_diff_key(ZUORDNEN_HERKUNFT_SCHRITTE, ['inhalte' => true]);
    $get = array_values(array_filter(getippt_texte($w, $idee), fn($t) => isset($schritte[$t[0]])));
    $gilt = implode(', ', $schritte);
    return $get === [] ? ["SELBST GETIPPT IN DEN SCHRITTEN $gilt: nichts; alles dort ist angetippt"]
        : ["SELBST GETIPPT IN DEN SCHRITTEN $gilt (diese Teile hat die Person selbst geschrieben; alles andere in diesen Schritten hat sie angetippt):",
            ...array_map(fn($t) => '- Schritt ' . $schritte[$t[0]] . ': ' . zuordnen_zeile($t[1]), $get)];
}

/**
 * Die festen Sätze des Servers ohne Inhalt der Person, eine Quelle für jede Prüfung, die Text des Servers vom Text der Person trennt
 * (Entscheidung wirkung-messen): zuordnung_ohne_feste() streicht sie als ganze Sätze aus der Zuordnung, getippt_fehlende()
 * zählt ihre Wörter nicht als Beleg für Getipptes („unsicher“ in SATZ_OFFEN belegt nie „ich bin unsicher bei …“). Die früheren Sätze
 * für ERST FRAGEN (SATZ_ERST_FRAGEN_*, Entscheidung fragen) stehen in älteren gespeicherten Prompts und zählen darum mit.
 */
function server_feste_saetze(): array
{
    return [FIXSATZ_EHRLICHKEIT, FIXSATZ_ERST_FRAGEN, ...PRUEFSAETZE, FIXSATZ_VORBILD, SATZ_ANHANG, SATZ_WOZU_OFFEN, SATZ_ANGABEN,
        SATZ_OFFEN, SATZ_FEHLT, SATZ_MATERIAL, SATZ_ANGABE_PUNKTE, SATZ_ERST_FRAGEN_SCHLUSS];
}

/** Die Stücke der Satzvorlagen des Servers ohne Platzhalter, ab acht Zeichen („ füge ich unter diesem Prompt ein.“, „Wichtig ist mir außerdem: “). */
function server_satz_stuecke(): array
{
    $aus = [SATZ_ANGABE_UNTEN];
    foreach ([SATZ_ERST_FRAGEN_RUECK, SATZ_ERST_FRAGEN_VORSCHLAG, SATZ_ERST_FRAGEN_SELBST, SATZ_SELBST_GESCHRIEBEN, SATZ_STICHWORT] as $vorlage) {
        array_push($aus, ...array_filter(muster_split('/\{[a-z]+\}/u', $vorlage) ?: [], fn($x) => mb_strlen(trim($x)) >= 8));
    }
    return $aus;
}

/** Die festen Sätze, die der Server um die Zuordnung herum setzt (Klasse, eigener Text, Material, Eckdaten ohne Zahl). */
function zuordnung_feste_saetze(array $w): array
{
    $s = array_filter([bau_klasse($w)]);
    $eigen = trim((string)($w['eigener_text'] ?? ''));
    if ($eigen !== '') {
        $s[] = satz($eigen . ' füge ich unter diesem Prompt ein');
    }
    return array_values(array_filter([...$s, material_satz($w), ...angabe_saetze($w), ...eckdaten_feste_saetze($w)]));
}

/** Die Texte, die die KI zuordnet (ohne feste Sätze), mit der ersten Eingabe, wenn sie dabei ist ($w['idee'], zuordnung_ablauf()). */
function zuordnung_eingaben(array $w): array
{
    return array_values(array_filter(array_map('strval', [$w['idee'] ?? '', $w['aufgabe'] ?? '', $w['stichwort'] ?? '', $w['wozu'] ?? '', $w['hintergrund_satz'] ?? '', $w['form'] ?? '',
        ...(array)($w['inhalte'] ?? []), ...(array)($w['vorwissen'] ?? []), ...(array)($w['haengt'] ?? []), ...(array)($w['passt_wenn'] ?? []),
        ...eckdaten_saetze($w), eckdaten_eigen_rest($w), ergaenzung_text($w)]), fn($x) => trim($x) !== '')); // die Eckdaten (Entscheidung eckdaten-und-form) sind Eingabe, auch wenn der Server sie setzt
}

/**
 * Text ohne Gesprächsreste, die in keinen Baustein gehören und darum fehlen dürfen: Frage an die KI, Erzählung in Klammern,
 * Unsicherheit, Widerruf (dieselben Muster wie konzept_funde() und die Deutung).
 */
function zuordnung_ohne_reste(string $t): string
{
    foreach ([KONZEPT_FRAGE, KONZEPT_KLAMMER, MUSTER_UNSICHER, DEUTEN_WIDERRUF] as $m) {
        $t = (string)muster_replace('/' . $m . '/iu', ' ', $t);
    }
    return zahl_korrektur($t); // eine selbst korrigierte Zahl fordert der Server nicht ein
}
