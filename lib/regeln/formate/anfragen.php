<?php
// Antwortformate der Anfragen 1 bis 4.

declare(strict_types=1);

/**
 * Eine Frage mit Vorschlägen. Jeder Vorschlag hat einen Knopftext und den Satz, der so in den Prompt kommt.
 * $satz null: Der Satz ist gleich dem Knopftext; die KI schreibt ihn nicht (spart Ausgabe und Wartezeit, Entscheidung ablauf),
 * antwort_ergaenzen() setzt ihn am Server. $anzahl: Beschreibung der Zahl der Vorschläge. $extra: weitere Felder der Frage.
 */
function frage_schema(string $wofuer, string $knopf, ?string $satz, string $anzahl = 'Genau 3 Vorschläge.', array $extra = [], array $zuerst = []): array
{
    $text = fn(string $b) => ['type' => 'string', 'description' => $b];
    $vorschlag = $satz === null ? ['required' => ['knopf'], 'properties' => ['knopf' => $text($knopf)]]
        : ['required' => ['knopf', 'satz'], 'properties' => ['knopf' => $text($knopf), 'satz' => $text($satz)]];
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => [...array_keys($zuerst), 'frage', 'betont', 'warum', 'vorschlaege', 'empfohlen', ...array_keys($extra)],
        'description' => $wofuer,
        'properties' => $zuerst + [
            'frage' => $text('Genau eine Frage zu einer Sache, die Wörter aus der Idee aufnimmt, etwa „Was kommt beim Test dran?“.'),
            'betont' => $text('Ein Wort, das genau so in der Frage vorkommt und hervorgehoben wird.'),
            'warum' => $text('Ein Satz, warum die Frage wichtig ist, etwa „Dann fängt die KI nicht bei null an.“'),
            'vorschlaege' => [
                'type' => 'array',
                'description' => $anzahl,
                'items' => ['type' => 'object', 'additionalProperties' => false] + $vorschlag,
            ],
            'empfohlen' => ['type' => 'boolean', 'description' => 'true, wenn der erste Vorschlag klar die beste Wahl ist.'],
        ] + $extra,
    ];
}

/**
 * Antwortformat von Lücke (Pflicht-Stichwort) und Eckdaten zu einer AUFGABE (Entscheidung ablauf): je AUFGABE-Vorschlag in Anfrage 1, für eine
 * selbst geschriebene AUFGABE im Teil „inhalte“ von Anfrage 2 (Entscheidung ablauf). ['luecke' => …, 'eckdaten' => …].
 */
function fakten_schemata(): array
{
    $text = fn(string $b) => ['type' => 'string', 'description' => $b];
    $liste = fn(string $b, array $items) => ['type' => 'array', 'description' => $b, 'items' => $items];
    $objekt = fn(array $p) => ['type' => 'object', 'additionalProperties' => false, 'required' => array_keys($p), 'properties' => $p];
    $luecke = $objekt([
        'frage' => $text('Die Frage nach dem einen Stichwort, ohne das die KI raten müsste und das nur die Person kennt, nur Fragewort und Sache wie „Welcher Beruf?“ oder „Welches Buch?“. Leer, wenn der Vorschlag und die bisherigen Antworten es schon nennen.'),
        'betont' => $text('Ein Wort, das genau so in der Frage vorkommt. Leer ohne Frage.'),
        'warum' => $text('Ein Satz, warum nur die Person das weiß, etwa „Den Betrieb kennst nur du.“ Leer ohne Frage.'),
        'beispiele' => $liste('Genau ' . LUECKE_BEISPIELE . ' typische Antworten, je ein Name oder Begriff wie „Tischler/in“. Leer ohne Frage oder wenn nur die Person die Antwort kennen kann, etwa einen Betrieb.', ['type' => 'string']),
    ]);
    $eckdaten = $objekt([
        'warum' => $text('Ein Satz, wofür die KI diese Angaben braucht, etwa „Dann weiß die KI, wie viele Folien passen.“ Leer ohne Fragen.'),
        'fragen' => $liste('Höchstens ' . ECKDATEN_FRAGEN_MAX . ' Fragen nach Fakten mit Zahl, die nur die Person kennt und die Umfang, Ablauf oder Inhalt der Antwort bestimmen, auch Zahlen ihrer Lage wie Kosten, Budget, Zeitraum oder Gruppengröße. Keine Frage, die schon beantwortet ist. Leer, wenn keine nötig ist.', $objekt([
            'art' => ['type' => 'string', 'enum' => array_keys(ECKDATEN_ARTEN), 'description' => 'Die Art der Angabe aus der festen Liste.'],
            'frage' => $text('Die Frage als ganzer Satz an die Person, mit Wörtern aus der Aufgabe, etwa „Wie lange dauert deine Präsentation?“ oder „Wie viele Folien soll die Präsentation haben?“.'),
            'bezug' => ['type' => 'string', 'enum' => array_keys(ECKDATEN_BEZUG), 'description' => 'Wessen Größe die Frage misst: antwort (was die KI liefert), material (die eigene Arbeit der Person, die sie mitgibt) oder lage (die Lage der Person: Frist, Zeit, Geld, Gruppe).'],
            'werte' => $liste('Bei Arten mit Zahl 2 oder 3 klar verschiedene Werte, aufsteigend, wie ein Mensch sie in dieser Lage nennen würde, passend zu Art, Zweck und Klasse. Bei Arten ohne Zahl leer.', $objekt([
                'zahl' => $text('Die Zahl in Ziffern, etwa „5“, „30“ oder „½“.'),
                'einheit' => $text('Bei anzahl das gezählte Hauptwort genau so, wie es in der Frage steht, in der Form, die zur Zahl passt („1 Folie“, „5 Folien“). Sonst eine Einheit aus dieser Liste: ' . implode(', ', array_keys(ECKDATEN_EINHEITEN)) . '.'),
            ])),
        ])),
    ]);
    return ['luecke' => $luecke, 'eckdaten' => $eckdaten];
}

/**
 * Anfrage 1 zur Idee: AUFGABE-Vorschläge und was die Idee sonst verrät. Je AUFGABE-Vorschlag die Lücke (das Pflicht-Stichwort, ohne
 * das die KI raten müsste; frage leer, wenn es keine gibt) und die Eckdaten-Fragen mit Werten als Zahl und Einheit (Entscheidung ablauf). Art und
 * Einheit kommen aus festen Listen (ECKDATEN_ARTEN, ECKDATEN_EINHEITEN); den Satz im Prompt setzt der Server.
 */
function start_schema(): array
{
    $text = fn(string $b) => ['type' => 'string', 'description' => $b];
    ['luecke' => $luecke, 'eckdaten' => $eckdaten] = fakten_schemata();
    // Entscheidung fragen: Sagt die Idee schon, was die KI tun soll und woran, bleibt die Frage leer und es gibt genau einen Vorschlag
    $aufgabe = frage_schema('AUFGABE: was die KI liefern soll. Sagt die Idee schon eindeutig, was die KI tun soll und woran: frage, betont und warum leer, genau 1 Vorschlag.',
        'Was die KI liefert, als Wortgruppe wie „Übungsaufgaben zum Wasserkreislauf“.',
        'Derselbe Inhalt als ganzer Satz an die KI, beginnt mit einem Tätigkeitswort in Du-Form, etwa „Erstell mir …“.',
        'Genau 3 Vorschläge, drei verschiedene Arten von Ergebnis, keiner wiederholt nur die Idee. Ist die Idee schon eindeutig: genau 1 Vorschlag.',
        [], frage_bekannt('was die KI laut Idee tun soll und woran.'));
    $aufgabe['properties']['vorschlaege']['items']['required'] = ['knopf', 'satz', 'luecke', 'eckdaten'];
    $aufgabe['properties']['vorschlaege']['items']['properties'] += ['luecke' => $luecke, 'eckdaten' => $eckdaten];
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['hinweis', 'aufgabe', 'hintergrund_satz', 'eigener_text', 'angabe', 'kind'],
        'properties' => [
            'hinweis' => $text('Ein Satz nur bei Namen anderer Personen, Fotos oder Schulbuchseiten in der Idee. Sonst leer.'),
            'aufgabe' => $aufgabe,
            'hintergrund_satz' => $text('Ein Satz nur mit Angaben aus der Idee wie Fach, Termin oder Sprache des Ergebnisses, kein Anlass und kein Zweck. Sonst leer.'),
            'eigener_text' => $text('Wenn die KI etwas sehen muss, das es schon gibt und das die Person hat oder bekommen hat (eigene Arbeit, Arbeitsblatt, Lohnzettel, Artikel): was, im Akkusativ, etwa „meinen Aufsatz“ oder „den Artikel“. Sonst leer.'),
            'angabe' => $text('Wenn die Aufgabe von der Schule kommt und es dazu meist eine schriftliche Vorgabe gibt, die die Idee nicht wiedergibt (Angabe, Arbeitsauftrag, Arbeitsblatt, Buchseite): was, mit „die“, „das“ oder „den“, etwa „die Angabe zum Praxisbericht“. Die Seite bietet sie in der Frage nach einem Blatt als Knopf an. Sonst leer.'),
            'kind' => $text('Wenn nicht die Person selbst zur Schule geht, sondern ihr Kind (ein Elternteil schreibt): wer, als „mein Sohn“, „meine Tochter“ oder „mein Kind“. Sonst leer.'),
        ],
    ];
}

// Fragen, die die KI leer lassen darf (frage leer, keine Vorschläge), weil ihr Inhalt schon beantwortet ist oder sie nicht passt:
// Dann entfällt der Schritt auf der Seite (Entscheidungen fragen, ablauf). FORM kommt immer. PASST WENN entfällt als Frage, wenn es keine drei
// Prüfpunkte gibt, die etwas Neues festlegen (Entscheidung fragen): Dann ist bei PASST WENN nichts gewählt, und die Zuordnung schreibt
// mindestens ZUORDNUNG_PASST_MIN Prüfpunkte zu Stoff und Lage selbst; der Baustein bleibt im Prompt.
const FRAGE_DARF_LEER = ['inhalte', 'haengt', 'wozu', 'umfang', 'passt_wenn'];
// Fragen, die die KI leer lassen darf, wenn die Antwort schon feststeht, aber mit genau einem Vorschlag: Die Seite und tests/lauf.php
// nehmen ihn ohne Wahl (aufgabe_fest()), der Schritt entfällt (Entscheidung fragen). Ist die Idee eindeutig, kommt so keine AUFGABE-Frage, deren
// erster Knopf nur die Idee wiederholt. Nur Struktur: leere Frage und genau ein Vorschlag, kein Wort.
const FRAGE_LEER_EIN_VORSCHLAG = ['aufgabe'];
// Schritte, die man auf der Seite ohne Wahl verlassen darf (LEER der Seite): Bringt die KI dort zu wenige Knöpfe, entfällt der Schritt,
// statt die Antwort unbrauchbar zu machen (antwort_ergaenzen())
const SCHRITT_OHNE_WAHL = ['inhalte', 'haengt'];
// Inhalte als Begriffe (Entscheidung ablauf): so viele Vorschläge verlangt das Antwortformat; angenommen werden VORSCHLAEGE_ANZAHL bis zum zweiten Wert
const INHALTE_ANZAHL = [6, 8];
// So viele Beispiele zeigt die Frage nach dem Pflicht-Stichwort, dazu kommt auf der Seite „Weiß ich noch nicht“ (Entscheidung ablauf)
const LUECKE_BEISPIELE = 2;
// Anfang der Zeile mit den gewählten Eckdaten in der Nachricht zu Anfrage 3 (Entscheidung ablauf); web/api.php nimmt sie aus dem Vergleich mit
// getippten Zahlen (vorschlag_zahl_widerspruch()), die Seite schreibt sie so
const ANFRAGE3_ECKDATEN = 'ECKDATEN:';
// Zeile mit den offen gelassenen Eckdaten-Fragen in der Nachricht zu Anfrage 3 (Entscheidung eckdaten-und-form): Kein umfang- und kein FORM-Vorschlag
// setzt einen Wert dafür. Im fertigen Prompt stellt sie niemand mehr ausdrücklich (Entscheidung sieben-bausteine). Die Größe der Antwort wird nur einmal gefragt (Entscheidung fragen): Stand eine
// Eckdaten-Frage mit Bezug „antwort“ auf der Seite, kommt keine Wahl beim Umfang (umfang_entfaellt())
const ANFRAGE3_OFFEN = 'ECKDATEN OFFEN GELASSEN (kein umfang- und kein form-Vorschlag setzt einen Wert dafür; danach fragt die KI am Ende selbst):';
// Zeile mit der Antwort auf „haengt“ (Schwäche, Vortrag, Umstände oder Lage; Entscheidung fragen) in der Nachricht zu Anfrage 3: FORM und PASST WENN greifen
// sie auf; passt_hilfe_maengel() prüft PASST WENN dagegen. Die Seite und tests/lauf.php schreiben sie so.
const ANFRAGE3_HILFE = 'WAS DIE KI ÜBER MICH WISSEN SOLL:';

/**
 * Sind zwei gestellte Fragen dieselbe (Entscheidung eckdaten-und-form)? Verglichen wird nur der Wortlaut ohne Groß- und Kleinschreibung, Satzzeichen und
 * Leerraum, keine Wortliste. Fragt der Inhalte-Schritt wörtlich die Frage der Lücke, entfällt er und gilt als beantwortet (G1).
 */
function fragen_gleich(string $a, string $b): bool
{
    $n = fn(string $x) => (string)muster_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($x));
    return $n($a) !== '' && $n($a) === $n($b);
}

// Anfrage 2 in zwei Teilen (Entscheidungen ablauf, fragen): „inhalte“ startet nach dem Stichwort, „lage“ nach den Eckdaten und kennt sie. Im Verlauf
// steht „lage“. „haengt“ ist die eine Frage nach dem, was nur die Person weiß; was sie fragt, hängt von der Art des Ergebnisses ab.
const ANFRAGE2_TEILE = ['inhalte' => ['inhalte'], 'lage' => ['hinweis', 'haengt', 'wozu']];

/**
 * Der eine Vorschlag einer Frage aus FRAGE_LEER_EIN_VORSCHLAG, die die KI leer gelassen hat, weil die Idee die Antwort schon sagt
 * (Entscheidung fragen): Die Seite (aufgabeFest()) und tests/lauf.php nehmen ihn ohne Wahl, der Schritt entfällt. null, wenn die Frage gestellt ist
 * oder nicht genau ein Vorschlag da ist. Nur Struktur.
 */
function aufgabe_fest(mixed $f): ?array
{
    if (!is_array($f) || trim((string)($f['frage'] ?? '')) !== '' || !is_array($f['vorschlaege'] ?? null) || count($f['vorschlaege']) !== 1) {
        return null;
    }
    $v = $f['vorschlaege'][0] ?? null;
    return is_array($v) && is_string($v['satz'] ?? null) && trim($v['satz']) !== '' ? $v : null;
}

// „Ich fange bei … bei null an“ (Feld anfang) passt nur, wo es etwas zu lernen gibt (Entscheidung fragen). In Idee oder AUFGABE der Person: ein
// Vortrag, ein Zeitplan oder die eigene Mitschrift; MUSTER_LERNSTOFF hebt das auf („Lernplan“, „Übungen zu …“). Nicht bei einer
// Rückmeldung: Dort sagt der Knopf etwas („Ich weiß noch nicht, worauf es bei einem Complaint Letter ankommt“)
const MUSTER_OHNE_STOFF = '(?<!\\p{L})(?:präsentation\\p{L}*|präsentier\\p{L}*|präsi|referat\\p{L}*|vortrag\\p{L}*|folien?|powerpoint|ppt|\\p{L}*plan|\\p{L}*pläne|planen|mein\\p{L}*\\s+(?:mitschrift\\p{L}*|notizen|unterlagen|heft))(?!\\p{L})';
const MUSTER_LERNSTOFF = '(?<!\\p{L})(?:\\p{L}*lern\\p{L}*|übung\\p{L}*|übungs\\p{L}*|üben|erklär\\p{L}*|versteh\\p{L}*)(?!\\p{L})';

/**
 * Zeigt die Seite den letzten Knopf „von vorn“ bei der Hilfe-Frage (Entscheidung fragen)? Nur die Anzeige: Die Antwort der KI und der Verlauf bleiben
 * gleich. Die Seite rechnet dasselbe (anfangPasst()); auf dem Server ruft sie niemand, sie hält es für Tests und tests/lauf.php fest.
 */
function anfang_passt(string $idee, string $aufgabe): bool
{
    $t = $idee . ' ' . $aufgabe;
    return muster_match('/' . MUSTER_OHNE_STOFF . '/iu', $t) !== 1 || muster_match('/' . MUSTER_LERNSTOFF . '/iu', $t) === 1;
}

/**
 * Entfällt die Wahl beim Umfang (Entscheidung fragen)? Ja, wenn auf der Eckdaten-Seite eine Frage mit Bezug „antwort“ stand ($eck_fragen wie
 * eckFragen() der Seite: je [art, frage, bezug]), beantwortet oder offen gelassen: Die Größe der Antwort wird nur einmal gefragt.
 * Nur Struktur: der Bezug der gestellten Frage (eckdaten_bezug()), kein Wort.
 * Auf dem Server ruft sie niemand: Sie hält für Tests und tests/lauf.php fest, was die Seite selbst in JavaScript macht.
 */
function umfang_entfaellt(array $eck_fragen): bool
{
    foreach ($eck_fragen as $f) {
        if (is_array($f) && is_string($f['art'] ?? null) && isset(ECKDATEN_ARTEN[$f['art']]) && eckdaten_bezug($f['art'], (string)($f['bezug'] ?? '')) === 'antwort') {
            return true;
        }
    }
    return false;
}

/**
 * Antwortformat von WOZU in Anfrage 2 (Entscheidung fragen): zuerst entscheidet die KI im Feld schon, ob der Zweck schon aus Idee, AUFGABE oder
 * Lücke folgt, und schreibt ihn dann als fertigen Satz; erst danach kommt die Frage. Ist schon nicht leer, entfällt der Schritt
 * (antwort_glaetten()), auch wenn die KI daneben eine Frage geschrieben hat: Das Feld entscheidet, kein Wort am Server.
 */
function wozu_schema(): array
{
    $s = frage_schema('WOZU: nur, was am Zweck noch offen ist. Steht der Anlass schon in Idee, AUFGABE, Lücke oder ECKDATEN: schon ist dieser Zweck, frage leer, keine Vorschläge.',
        'Anlass und Ziel als ein Satz in Ich-Form wie „Ich lerne damit für den Test und will jede Aufgabe ohne Hilfe schaffen“.', 'Derselbe Inhalt als ganzer Satz in Ich-Form.');
    $s['required'] = ['schon', ...$s['required']];
    $s['properties'] = ['schon' => ['type' => 'string', 'description' => 'Zuerst entscheiden: Nennen Idee, AUFGABE, Lücke oder ECKDATEN schon, was die Person danach mit dem Ergebnis tut (für die Schularbeit lernen, das Referat halten, die Mail abschicken)? Dann dieser Anlass als ganzer Satz in Ich-Form mit dem Ziel, das die Person nennt oder das dabei jede hat (den Stoff sicher können), und frage bleibt leer. Sonst leer.']]
        + $s['properties'];
    return $s;
}

/**
 * Antwortformat von Anfrage 2: ganz ($teil leer) oder nur ein Teil aus ANFRAGE2_TEILE. Mit $fakten (die Person hat ihre AUFGABE selbst
 * geschrieben, Entscheidung ablauf) bringt der Teil mit den Inhalten zusätzlich Lücke und Eckdaten zu dieser AUFGABE, im Format von
 * Anfrage 1 (fakten_schemata()).
 */
function rest_schema(string $teil = '', bool $fakten = false): array
{
    $alle = [
        'inhalte' => frage_schema('HINTERGRUND, Inhalte: was drankommt, als Begriffe, mehrere wählbar. Ist der Inhalt schon ganz beantwortet: frage leer, keine Vorschläge.',
            'Ein Thema oder Inhalt als Begriff oder Name wie „Verdunstung“ oder „Sturm auf die Bastille“.', null, INHALTE_ANZAHL[0] . ' bis ' . INHALTE_ANZAHL[1] . ' Vorschläge.',
            ['lehrplan' => ['type' => 'string', 'description' => 'Das Fach aus LEHRPLAN, aus dessen Themen die Vorschläge stammen, genau wie es dort heißt; leer, wenn es keinen LEHRPLAN gibt oder die Vorschläge nicht daraus stammen.']],
            frage_bekannt('was vom Inhalt schon genannt ist, auch Termine und Zahlen, und was die KI im mitgegebenen Material selbst sieht.')),
        'hinweis' => ['type' => 'string', 'description' => 'Ein Satz nur bei Namen anderer Personen in den Angaben. Sonst leer.'],
        // Eine Frage statt „Was kannst du schon?“ und „Wo hängst du?“ (Entscheidung fragen); art steht vorn, damit die KI zuerst entscheidet (Entscheidung fragen).
        // anfang ist die Möglichkeit für „ganz von vorn“, der Server hängt sie als letzten Vorschlag an (antwort_ergaenzen())
        'haengt' => frage_schema('HINTERGRUND: was nur die Person weiß und das Ergebnis am stärksten verändert, je nach art, mehrere wählbar. Bei nachricht und fertiges nur die Lage, die im Ergebnis vorkommen muss. Bei rueckmeldung und rechnung, oder wenn es schon beantwortet ist: frage leer, keine Vorschläge, anfang leer.',
            'Je nach art eine Schwäche, eine Lage, ein Umstand oder wie die Person vorträgt, als ein Satz in Ich-Form (schreibt ein Elternteil, über das Kind), konkret zu genau dieser AUFGABE; bei Übungsstoff aus einzelnen Teilen, von denen die KI nur bekannte einsetzen darf (Buchstaben, Vokabelliste), als erster der Stand.', null, 'Genau 3 Vorschläge.',
            ['anfang' => ['type' => 'string', 'description' => 'Die Möglichkeit für jemanden, der ganz von vorn anfängt, als ein Satz in Ich-Form mit der Sache aus der AUFGABE, etwa „Ich fange bei Gleichungen bei null an“, bei einer Entscheidung „Ich weiß noch nicht, worauf es mir dabei ankommt“. Nur bei lernen und entscheidung, sonst leer.']],
            ['art' => ['type' => 'string', 'enum' => array_keys(ERGEBNIS_ARTEN), 'description' => 'Zuerst entscheiden: die Art des Ergebnisses, die erste aus der Anleitung, die passt.']]
                + frage_bekannt('was die Person über ihre Lage, ihre Zeit und ihr Können schon gesagt hat, auch was sie offen gelassen hat.')),
        'wozu' => wozu_schema(),
    ];
    $felder = ANFRAGE2_TEILE[$teil] ?? array_keys($alle);
    if ($fakten && in_array('inhalte', $felder, true)) {
        $f = fakten_schemata();
        $f['luecke']['description'] = 'Lücke der selbst geschriebenen AUFGABE: das eine Stichwort, das nur die Person kennt. Felder leer, wenn die AUFGABE es schon nennt.';
        $f['eckdaten']['description'] = 'Eckdaten der selbst geschriebenen AUFGABE: Fragen nach Fakten, die Umfang oder Ablauf bestimmen. Fragen leer, wenn keine nötig ist.';
        $alle += $f;
        $felder = [...$felder, 'luecke', 'eckdaten'];
    }
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => $felder,
        'properties' => array_intersect_key($alle, array_flip($felder)),
    ];
}

/**
 * Antwortformat von Anfrage 3 (Entscheidungen ablauf, fragen): FORM, mit allen Antworten bis WOZU im Auftrag. Dazu der Umfang als eigene
 * Einzelwahl (Entscheidung eckdaten-und-form): leer, wenn ein Eckdatum mit Zahl zur Antwort ihn schon festlegt; die Seite zeigt ihn auf dem FORM-Bildschirm
 * über den FORM-Vorschlägen, der gewählte Satz geht vorn in FORM.
 */
function form_schema(): array
{
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['umfang', 'form'],
        'properties' => [
            'umfang' => frage_schema('UMFANG: wie viel die KI liefert, eine Menge wählbar. Legt ein Eckdatum mit Zahl zur Antwort den Umfang schon fest oder folgt die Menge aus der Sache selbst: frage leer, keine Vorschläge.',
                'Der Umfang als genaue Zahl mit Einheit, nie eine Spanne, sonst nichts, etwa „8 Folien“.', 'Derselbe Umfang als ganzer Satz, etwa „Es sind 8 Folien.“'),
            'form' => frage_schema('FORM: wie die Antwort der KI aussehen soll (Aufbau, Umfang aus den Eckdaten abgeleitet, Sprache, Format), mehrere wählbar.',
                'Beschreibt eine Seite der Antwort der KI, etwa „Lösungen getrennt am Ende“.', 'Derselbe Inhalt als ganzer Satz.', 'Genau 3 Vorschläge.',
                [], frage_bekannt('was zu Aufbau, Menge, Art und Inhalt der Antwort schon gesagt oder gewählt ist.')),
        ],
    ];
}

/**
 * Antwortformat von Anfrage 4 (Entscheidung fragen): PASST WENN zum gewählten Ergebnis, mit allen bisherigen Antworten im Auftrag. Ein angetippter
 * satz steht wörtlich im Prompt (Entscheidung eckdaten-und-form); was ihn dafür untauglich macht, prüft passt_vorschlag_bruch().
 */
function passt_schema(): array
{
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['passt_wenn'],
        'properties' => [
            'passt_wenn' => frage_schema('PASST WENN: woran man das gewählte Ergebnis erkennt, höchstens ein Punkt zur gewählten FORM, die anderen zu gewählten Inhalten oder zur Lage, mehrere wählbar.',
                'Ein Punkt, der sich mit Ja oder Nein prüfen lässt, etwa „Zu jeder Folie steht ein Sprechtext“.', 'Derselbe Punkt als ganzer Satz über die Antwort, wie er wörtlich im Prompt steht; die Person in der Ich-Form.',
                'Genau 3 Vorschläge, die je etwas Neues festlegen; gibt es keine drei, frage leer und keine Vorschläge (der Baustein bleibt, die Prüfpunkte setzt die Seite).',
                [], frage_bekannt('was FORM, Inhalte und Lage schon festlegen, und welche Knöpfe früherer Fragen die Person nicht gewählt hat.')),
        ],
    ];
}

/**
 * Welches Antwortformat zu einem Verlauf gehört: 1 Nachricht = Idee, 3 Nachrichten = gewählte AUFGABE mit Stichwort (ganz oder ein Teil
 * aus ANFRAGE2_TEILE, Entscheidung ablauf; mit $fakten Lücke und Eckdaten zur selbst geschriebenen AUFGABE), 5 Nachrichten = Anfrage 3 (FORM,
 * Entscheidung ablauf), 7 Nachrichten = Anfrage 4 (PASST WENN zur gewählten FORM, Entscheidung fragen). Sonst null, auch bei einem Teil, den es nicht gibt, oder einem
 * Teil zu einer anderen Anfrage als 2.
 */
function schema_fuer(array $nachrichten, string $teil = '', bool $fakten = false): ?array
{
    if ($teil !== '' && (count($nachrichten) !== 3 || !isset(ANFRAGE2_TEILE[$teil]))) {
        return null;
    }
    if ($fakten && (count($nachrichten) !== 3 || !in_array('inhalte', ANFRAGE2_TEILE[$teil] ?? ['inhalte'], true))) {
        return null; // Fakten zur selbst geschriebenen AUFGABE nur im Teil mit den Inhalten
    }
    return match (count($nachrichten)) { 1 => start_schema(), 3 => rest_schema($teil, $fakten), 5 => form_schema(), 7 => passt_schema(), default => null };
}
