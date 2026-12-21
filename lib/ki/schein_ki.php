<?php
// Schein-KI NUR für lokale Tests ohne Schlüssel und ohne Kosten.
// Liefert feste Antworten im echten Antwortformat für fünf Beispiele, erkannt an der Idee: Beruf vorstellen („beruf“), für einen Test
// lernen („test“), Bewerbung („bewerb“), Entscheidung zwischen Lehre und HTL („ oder “, „entscheid“; Entscheidung entscheidung-und-material), sonst London. Anfrage 1 (AUFGABE mit Lücke und Eckdaten), Anfrage 2 (Inhalte | Vorwissen,
// Hänger, WOZU), Anfrage 3 (FORM), Anfrage 4 (PASST WENN), Zuordnung (Entscheidung sieben-bausteine) und Deutung (Entscheidung ablauf). Ablauf: Entscheidungen ablauf, fragen.
// Wird nur benutzt, wenn in der Einstellungsdatei 'schein_ki' => true steht. Auf dem Webspace immer false.

declare(strict_types=1);

/** Welches Beispiel die Idee ist (nur für die Schein-KI). */
function schein_fall(array $nachrichten): string
{
    $idee = mb_strtolower((string)($nachrichten[0]['content'] ?? ''));
    return match (true) {
        str_contains($idee, 'bewerb') => 'bewerbung',
        str_contains($idee, 'beruf') => 'beruf',
        str_contains($idee, 'test') || str_contains($idee, 'vokabelkarten') => 'lernen',
        str_contains($idee, ' oder ') || str_contains($idee, 'entscheid') => 'entscheidung',
        default => 'london',
    };
}

function schein_anfrage(array $nachrichten, ?array $schema = null): array
{
    if ($schema !== null && in_array('wahl', $schema['required'], true)) {
        $a = schein_deutung((string)$nachrichten[0]['content']);
    } elseif ($schema !== null && in_array('lage', $schema['required'], true)) {
        $a = schein_zuordnung((string)$nachrichten[0]['content']);
    } elseif (count($nachrichten) === 1) {
        $a = schein_start(schein_fall($nachrichten));
        // tests/lauf_alle.php spielt mit PB_SCHEIN_EINDEUTIG=1 einen ganzen trockenen Lauf (tests/lauf.php) mit übernommener AUFGABE
        if (str_contains(mb_strtolower((string)($nachrichten[0]['content'] ?? '')), 'vokabelkarten') || getenv('PB_SCHEIN_EINDEUTIG') === '1') {
            $a['aufgabe'] = schein_eindeutig(); // eindeutige Idee (Entscheidung fragen): Frage leer, genau ein Vorschlag
        }
    } elseif (count($nachrichten) >= 5 || $schema !== null && (in_array('form', $schema['required'], true) || in_array('passt_wenn', $schema['required'], true))) {
        $a = schein_ziel(schein_fall($nachrichten), $nachrichten);
        // PASST WENN ohne drei neue Prüfpunkte (Entscheidung fragen): Idee mit „lernkarten“ oder PB_SCHEIN_PASST_LEER=1 (trockener Lauf in
        // tests/lauf_alle.php) liefert die Frage leer; Seite und tests/lauf.php lassen den Schritt aus, die Zuordnung schreibt die Prüfpunkte
        if (isset($a['passt_wenn']) && (str_contains(mb_strtolower((string)($nachrichten[0]['content'] ?? '')), 'lernkarten') || getenv('PB_SCHEIN_PASST_LEER') === '1')) {
            $a['passt_wenn'] = ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false];
        }
    } else {
        $a = schein_rest(schein_fall($nachrichten));
    }
    if ($schema !== null) { // nur die Felder, die dieser Teil verlangt, in seiner Reihenfolge
        $a = array_intersect_key(array_replace(array_flip($schema['required']), $a), $a, array_flip($schema['required']));
    }
    usleep(400000); // damit man die Ladeanzeige sieht
    return ['ok' => true, 'antwort' => [
        'content' => [['type' => 'text', 'text' => json_encode($a, JSON_UNESCAPED_UNICODE)]],
        'stop_reason' => 'end_turn',
        'usage' => ['input_tokens' => 0, 'output_tokens' => 0, 'cache_read_input_tokens' => 0, 'cache_creation_input_tokens' => 0],
        '_dauer_s' => 0.4,
    ]];
}

/** muster_match() für die Schein-KI: Text mit kaputtem UTF-8 ist kein Treffer statt einer Ausnahme, denn eine KI antwortet auch darauf. */
function schein_match(string $muster, string $text, mixed &$treffer = null): int
{
    $treffer = [];
    return mb_check_encoding($text, 'UTF-8') ? muster_match($muster, $text, $treffer) : 0;
}

/** Vorschläge, deren Satz gleich dem Knopf ist. */
function schein_v(string ...$t): array
{
    return array_map(fn($x) => ['knopf' => $x, 'satz' => $x], $t);
}

/** Eine Frage im Antwortformat. */
function schein_frage(string $frage, string $betont, string $warum, array $vorschlaege, bool $empfohlen = false): array
{
    return ['frage' => $frage, 'betont' => $betont, 'warum' => $warum, 'vorschlaege' => $vorschlaege, 'empfohlen' => $empfohlen];
}

/** Eine Eckdaten-Frage: Art, Frage, Werte als [Zahl, Einheit]. */
function schein_eck(string $art, string $frage, array $werte = [], string $bezug = ''): array
{
    return ['art' => $art, 'frage' => $frage, 'werte' => array_map(fn($w) => ['zahl' => $w[0], 'einheit' => $w[1]], $werte)]
        + ($bezug === '' ? [] : ['bezug' => $bezug]);
}

/**
 * Anfrage 2: Inhalte als Begriffe | Hinweis, was die KI über die Person wissen soll (je nach AUFGABE, Entscheidung fragen), WOZU
 * (schon zuerst: steht der Zweck fest, ist er der fertige Satz und die Frage leer; Entscheidung fragen).
 */
function schein_rest(string $fall): array
{
    $leer = ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false];
    $inhalte = fn(string ...$t) => schein_frage('Was soll vorkommen?', 'vorkommen?', 'Dann schreibt die KI über genau das.', schein_v(...$t)) + ['lehrplan' => ''];
    $wozu_schon = fn(string $s) => ['schon' => $s] + $leer;
    $wozu = fn(array $frage) => ['schon' => ''] + $frage;
    $vs = fn(array ...$p) => array_map(fn($x) => ['knopf' => $x[0], 'satz' => $x[1]], $p);
    $hilfe = fn(string $frage, string $anfang, string ...$t) => ['art' => 'lernen'] + schein_frage($frage, 'Hilfe', 'Dann hilft dir die KI genau dort.', schein_v(...$t)) + ['anfang' => $anfang];
    $vortrag = fn(string ...$t) => ['art' => 'vortrag'] + schein_frage('Wie hältst du deine Präsentation?', 'Präsentation', 'Dann passt alles zu deinem Vortrag.', schein_v(...$t)) + ['anfang' => ''];
    $a = match ($fall) {
        'beruf' => ['hinweis' => '', 'inhalte' => $inhalte('Arbeitsalltag', 'Lehrzeit', 'Berufsschule', 'Werkzeug', 'Lehrlingseinkommen', 'Weiterbildung'),
            'haengt' => $vortrag('Ich spreche frei mit Stichwortkarten', 'Ich lese einen fertigen Text vor', 'Meine Klasse kennt den Beruf noch kaum'),
            'wozu' => $wozu(schein_frage('Warum gerade dieser Beruf?', 'dieser', 'Dann zeigt die Präsentation, was dir wichtig ist.', $vs(
                ['Ich will ihn selbst lernen und zeigen, warum', 'Ich will den Beruf selbst lernen und der Klasse zeigen, warum.'],
                ['Jemand in meiner Familie arbeitet so, ich will zeigen, wie er wirklich ist', 'Jemand in meiner Familie arbeitet in dem Beruf, und ich will zeigen, wie er wirklich ist.'],
                ['Er wurde mir zugeteilt, ich will ihn trotzdem gut vorstellen', 'Der Beruf wurde mir zugeteilt, und ich will ihn trotzdem gut vorstellen.'])))],
        'lernen' => ['hinweis' => '', 'inhalte' => $inhalte('Ursachen', 'Generalstände', 'Sturm auf die Bastille', 'Menschenrechte', 'Schreckensherrschaft', 'Napoleon'),
            'haengt' => $hilfe('Wobei brauchst du beim Lernen am meisten Hilfe?', 'Ich fange beim Stoff bei null an',
                'Ich bring die Reihenfolge der Ereignisse durcheinander', 'Ich vergesse die Namen', 'Ich weiß nicht, was wichtig ist'),
            'wozu' => $wozu(schein_frage('Wird der Test benotet?', 'benotet?', 'Dann weiß die KI, wie gründlich der Plan sein muss.', $vs(
                ['Er zählt für die Note, ich will eine gute Note schaffen', 'Der Test zählt für die Note, und ich will eine gute Note schaffen.'],
                ['Er ist nur zur Übung, ich will sehen, was ich schon kann', 'Der Test ist nur zur Übung, und ich will sehen, was ich schon kann.'],
                ['Er entscheidet über die Zeugnisnote, ich will sie halten', 'Der Test entscheidet über meine Zeugnisnote, und ich will sie halten.'])))],
        'bewerbung' => ['hinweis' => '', 'inhalte' => $inhalte('Schnuppertage', 'Schrauben in der Freizeit', 'Fachbereich Metall im Poly', 'Pünktlichkeit', 'Teamarbeit', 'Führerschein-Pläne'),
            'haengt' => ['art' => 'nachricht'] + $leer + ['anfang' => ''],
            'wozu' => $wozu_schon('Ich bewerbe mich um diese Lehrstelle.')],
        // Entscheidung (Entscheidung entscheidung-und-material): die Hilfe-Frage fragt nach der Lage, die die Wahl verändert; WOZU ist die Wahl selbst
        'entscheidung' => ['hinweis' => '', 'inhalte' => $inhalte('Dauer der Ausbildung', 'Lehrlingseinkommen', 'Matura', 'Praxis im Betrieb', 'Theorie in der Schule', 'Chancen danach'),
            'haengt' => ['art' => 'entscheidung'] + schein_frage('Was soll die KI über dich wissen, damit sie zwischen Lehre und HTL abwägt?', 'über dich', 'Dann wägt die KI für deine Lage ab.',
                schein_v('Ich verdiene lieber bald eigenes Geld', 'Ich arbeite lieber mit den Händen als mit Theorie', 'Meine Eltern sind eher für die HTL'))
                + ['anfang' => 'Ich weiß noch nicht, worauf es mir bei der Wahl ankommt'],
            'wozu' => $wozu_schon('Ich entscheide mich danach zwischen Lehre und HTL.')],
        default => ['hinweis' => '', 'inhalte' => $inhalte('Big Ben', 'London Eye', 'Essen in London', 'Tower Bridge', 'Buckingham Palace', 'Die U-Bahn'),
            'haengt' => $vortrag('Ich spreche frei mit Stichwortkarten', 'Ich lese einen fertigen Text vor', 'Ein paar aus meiner Klasse waren schon in London'),
            'wozu' => $wozu(schein_frage('Wofür brauchst du die Präsentation?', 'Präsentation?', 'Weiß die KI, dass du vor der Klasse stehst, plant sie Einstieg und Schluss.', $vs(
                ['Referat vor der Klasse, wird benotet, ich will eine gute Note', 'Ich halte damit ein Referat vor der Klasse, das benotet wird, und will eine gute Note.'],
                ['Kurze Vorstellung im Unterricht, ich will, dass alle mitkommen', 'Ich stelle damit kurz etwas im Unterricht vor und will, dass alle mitkommen.'],
                ['Übung, weil ich frei reden lernen will', 'Ich übe damit, weil ich frei reden lernen will.']), true))],
    };
    // Fakten zu einer selbst geschriebenen AUFGABE (Entscheidung ablauf): wie beim ersten Vorschlag des Falls; nur gefragt, wenn das
    // Antwortformat sie verlangt (schein_anfrage() nimmt nur die Felder des Formats)
    $v1 = schein_start($fall)['aufgabe']['vorschlaege'][0];
    return $a + ['luecke' => $v1['luecke'], 'eckdaten' => $v1['eckdaten']];
}

/**
 * Anfragen 3 und 4: FORM und PASST WENN, passend zu den Eckdaten; schein_anfrage() nimmt nur die Felder des Formats. PASST WENN wiederholt
 * keine Zahl aus FORM oder den Eckdaten; hat die Person gesagt, wobei sie am meisten Hilfe braucht (Zeile ANFRAGE3_HILFE in den
 * Nachrichten), prüft der erste Punkt genau das (Entscheidung fragen).
 */
function schein_ziel(string $fall, array $nachrichten = []): array
{
    $hilfe = '';
    foreach ($nachrichten as $n) {
        if (is_string($n['content'] ?? null) && schein_match('/^' . preg_quote(ANFRAGE3_HILFE, '/') . '[ \t]*(.+)$/mu', $n['content'], $h) && trim($h[1]) !== 'keine Angabe') {
            $hilfe = rtrim(text_saetze(trim($h[1]))[0] ?? '', '.!?');
        }
    }
    // bei einer Entscheidung (Entscheidung entscheidung-und-material) ist die Angabe die Lage, und der Punkt prüft, ob die Empfehlung sich darauf stützt
    $punkt = $fall === 'entscheidung' ? ['knopf' => 'Die Empfehlung am Ende stützt sich darauf: ' . $hilfe, 'satz' => 'Die Empfehlung am Ende stützt sich darauf: ' . $hilfe . '.']
        : ['knopf' => 'Die Antwort hilft genau dort: ' . $hilfe, 'satz' => 'Die Antwort hilft genau dort: ' . $hilfe . '.'];
    $passt = fn(string ...$t) => ['passt_wenn' => schein_frage('Woran merkst du, dass es dir hilft?', 'hilft?', 'Die KI prüft ihre Antwort vor dem Abschicken dagegen.',
        [...($hilfe !== '' ? [$punkt] : []), ...schein_v(...array_slice($t, 0, $hilfe !== '' ? 2 : 3))])];
    $vs = fn(array ...$p) => array_map(fn($x) => ['knopf' => $x[0], 'satz' => $x[1]], $p);
    $form = fn(string $frage, array $v) => ['form' => schein_frage($frage, 'aussehen?', 'Sonst entscheidet die KI selbst über Länge und Aufbau.', $v)];
    // Umfang als eigene Einzelwahl (Entscheidung eckdaten-und-form): leer, wo ein Eckdatum ihn festlegt; London hat eine Reihe zum Ausprobieren
    $kein_umfang = ['umfang' => ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false]];
    $umfang = ['umfang' => schein_frage('Wie viele Folien sollen es sein?', 'Folien', 'Dann weiß die KI, wie viel sie liefert.',
        $vs(['6 Folien', 'Es sind 6 Folien.'], ['10 Folien', 'Es sind 10 Folien.'], ['15 Folien', 'Es sind 15 Folien.']))];
    return ($fall === 'london' || !in_array($fall, ['beruf', 'lernen', 'bewerbung', 'entscheidung'], true) ? $umfang : $kein_umfang) + match ($fall) {
        'beruf' => $form('Wie sollen die Folien aussehen?', $vs(['5 Folien, eine pro Inhalt, je höchstens 4 Stichpunkte', 'Es sind 5 Folien, eine pro Inhalt, mit je höchstens 4 Stichpunkten.'],
                ['Sprechtext: etwa 1 Minute pro Folie', 'Zu jeder Folie gibt es einen Sprechtext von etwa 1 Minute.'],
                ['Reihenfolge: Arbeitsalltag zuerst, Weiterbildung zum Schluss', 'Die Reihenfolge ist: Arbeitsalltag zuerst, Weiterbildung zum Schluss.']))
            + $passt('Alle gewählten Inhalte kommen vor', 'Ein Arbeitstag wird Schritt für Schritt beschrieben', 'Jede Folie hat eine klare Überschrift'),
        'lernen' => $form('Wie soll der Lernplan aussehen?', $vs(['7 Tage: Tag 1 bis 5 je ein Inhalt, Tag 6 Wiederholung, Tag 7 Probetest', 'Der Lernplan hat 7 Tage: Tag 1 bis 5 je ein Inhalt, Tag 6 Wiederholung, Tag 7 Probetest.'],
                ['Jeden Tag 20 Minuten lernen, dann 10 Minuten Fragen', 'Jeden Tag 20 Minuten lernen, dann 10 Minuten Fragen dazu.'],
                ['Eine Zeitleiste wächst jeden Tag um die neuen Ereignisse', 'Eine Zeitleiste wächst jeden Tag um die neuen Ereignisse.']))
            + $passt('Alle gewählten Inhalte kommen vor', 'Jeder Tag endet mit Fragen zum Stoff', 'Die Zeitleiste zeigt die Ereignisse in der richtigen Reihenfolge'),
        'bewerbung' => $form('Wie soll das Schreiben aussehen?', $vs(['Auf 1 Seite: Einstieg, 2 Absätze über mich, Schluss', 'Aufbau: Einstieg, 2 Absätze über mich, Schluss.'],
                ['Der erste Satz nennt die Schnuppertage, nicht „Hiermit bewerbe ich mich“', 'Der erste Satz nennt die Schnuppertage, nicht „Hiermit bewerbe ich mich“.'],
                ['Dazu 2 Sätze für den E-Mail-Text, das Schreiben als PDF im Anhang', 'Dazu kommen 2 Sätze für den E-Mail-Text, das Schreiben ist ein PDF im Anhang.']))
            + $passt('Alle gewählten Inhalte kommen vor', 'Der erste Satz nennt die Schnuppertage', 'Der Schluss bittet um ein Gespräch'),
        // Entscheidung (Entscheidung entscheidung-und-material): ein FORM-Vorschlag wägt gegen die Lage ab und endet mit einer Empfehlung, ein Prüfpunkt fragt danach
        'entscheidung' => $form('Wie soll der Vergleich aussehen?', $vs(['Tabelle mit Lehre und HTL nebeneinander', 'Lehre und HTL stehen in einer Tabelle nebeneinander.'],
                ['Am Ende eine Empfehlung, welche Möglichkeit zu meiner Lage passt, mit Begründung', 'Am Ende steht eine Empfehlung, welche Möglichkeit zu meiner Lage passt, mit Begründung.'],
                ['Zuerst Dauer und Geld, dann die Chancen danach', 'Zuerst kommen Dauer und Geld, dann die Chancen danach.']))
            + $passt('Am Ende steht eine Empfehlung mit Begründung', 'Die Tabelle nennt die Dauer bis zum Abschluss', 'Das Lehrlingseinkommen steht mit einem Betrag da'),
        default => $form('Wie sollen die Folien aussehen?', $vs(['Höchstens 5 Stichpunkte pro Folie, Sprechtext darunter', 'Pro Folie höchstens 5 Stichpunkte in einfachem Englisch, darunter der Sprechtext.'],
                ['Wenige Folien mit Bildideen', 'Wenige Folien, zu jeder eine Idee für ein Bild.'],
                ['Sprechtext mit Aussprachehilfe', 'Ein Sprechtext mit Aussprachehilfe bei schweren Wörtern.']))
            + $passt('Zu jeder Folie gibt es einen Sprechtext', 'Alle Inhalte kommen aus meinen Stichworten', 'Schwere Wörter haben eine Aussprachehilfe'),
    };
}

/**
 * Zuordnung ohne KI (Entscheidung sieben-bausteine): jedes Gesammelte bleibt im Baustein seines Schritts, der Vorschlag zur Lage wird die Lage,
 * wobei die Person am meisten Hilfe braucht (Entscheidung fragen; in älteren Ständen Vorwissen und wo sie hängt) kommt als Sätze dazu, die Inhalte werden der Stoff; nur „Erstell mir“ statt „Erstelle mir“ als sichtbare Änderung. Liest zuordnen_eingabe().
 * PASST WENN wie die Anweisung (Entscheidung eckdaten-und-form): angetippte Punkte setzt der Server, die Schein-KI nimmt nur die selbst getippten;
 * nur wenn beim Schritt PASST WENN nichts gewählt ist, kommt je Stoff-Angabe ein Punkt dazu („Die Antwort behandelt …“), bis
 * ZUORDNUNG_PASST_MIN erreicht ist; ohne genug Stoff bleiben es weniger (dann folgt wie bei der echten KI ein zweiter Versuch).
 */
function schein_zuordnung(string $text): array
{
    $a = ['aufgabe' => '', 'wozu' => '', 'lage' => '', 'stoff' => [], 'form' => '', 'passt_wenn' => []];
    $liste = '';
    $gewaehlt = false;
    $schluss = '';
    foreach (explode("\n", $text) as $zeile) {
        if (schein_match('/^Schritt ZUM SCHLUSS \([^)]*\): (.*)$/u', $zeile, $t)) { // Abschlussfrage (Entscheidung fragen): als Angabe in den Stoff
            $schluss = $t[1];
            $liste = '';
        } elseif (schein_match('/^Schritt PASST WENN, (ANGETIPPT|SELBST GETIPPT)/u', $zeile, $t)) {
            $gewaehlt = true;
            $liste = $t[1] === 'ANGETIPPT' ? 'kenntnis' : 'passt_wenn'; // angetippt: steht schon da, nicht wiederholen
        } elseif (schein_match('/^Schritt STICHWORT \(Antwort auf „[^“]*“, [^)]*\): (.*)$/u', $zeile, $t)) {
            $a['aufgabe'] = trim(satz($a['aufgabe']) . ' Gemeint ist: ' . rtrim($t[1], '.') . '.'); // Stichwort zur AUFGABE (Entscheidung ablauf)
            $liste = '';
        } elseif (schein_match('/^Schritt (AUFGABE|WOZU|FORM): (.*)$/u', $zeile, $t)) {
            $a[strtolower($t[1])] = $t[1] === 'AUFGABE' ? (string)muster_replace('/^Erstelle /u', 'Erstell ', $t[2]) : $t[2];
            $liste = '';
        } elseif (schein_match('/^Schritt ECKDATEN, SELBST GETIPPT [^:]*: (.*)$/u', $zeile, $t)) {
            $a['form'] = trim(satz($a['form']) . ' ' . satz($t[1])); // getippte Eckdaten: als Satz zur Form
            $liste = '';
        } elseif (schein_match('/^Vorschlag zur Lage: (.*)$/u', $zeile, $t)) {
            $a['lage'] = $t[1];
            $liste = '';
        } elseif (schein_match('/^Schritt (INHALTE|PASST WENN|WAS ICH SCHON KANN ODER HABE|WO ICH HÄNGE|WAS DIE KI ÜBER MICH WISSEN SOLL) /u', $zeile, $t)) {
            $liste = match ($t[1]) { 'INHALTE' => 'stoff', 'PASST WENN' => 'passt_wenn', default => 'lage' };
        } elseif ($liste === 'lage' && str_starts_with($zeile, '- ')) {
            $a['lage'] = trim($a['lage'] . ' ' . satz(substr($zeile, 2)));
        } elseif ($liste === 'kenntnis' && str_starts_with($zeile, '- ')) {
            continue;
        } elseif ($liste !== '' && str_starts_with($zeile, '- ')) {
            $a[$liste][] = substr($zeile, 2);
        } else {
            $liste = '';
        }
    }
    foreach ($gewaehlt ? [] : $a['stoff'] as $st) {
        if (count($a['passt_wenn']) >= ZUORDNUNG_PASST_MIN) {
            break;
        }
        $a['passt_wenn'][] = 'Die Antwort behandelt ' . $st . '.';
    }
    if ($schluss !== '') {
        $a['stoff'][] = $schluss;
    }
    return $a;
}

/**
 * Deutung ohne KI, grob nach Regeln (Entscheidung ablauf), damit Tests und Rauchtest den Weg über die Deutung gehen:
 * Zahlen am Anfang sind die Wahl, der Rest ist der zusatz; ein Fragezeichen am Ende ist eine Gegenfrage;
 * „brauch ich nicht“ mit einer bisher gewählten Kennung ist eine Rücknahme.
 */
function schein_deutung(string $text): array
{
    schein_match('/<<<(.*)>>>/su', $text, $m);
    $e = trim($m[1] ?? '');
    $anzahl = mb_check_encoding($text, 'UTF-8') ? muster_match_all('/^(\d+)\. /mu', $text) : 0;
    schein_match('/BISHER GEWÄHLT:\n(.*?)\nEINGABE/su', $text, $g);
    $gewaehlt = array_filter(array_map(fn($z) => strstr($z, ':', true) ?: '', explode("\n", $g[1] ?? '')));
    $a = ['wahl' => [], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'baustein' => ''];
    if (str_ends_with($e, '?')) {
        $a['frage'] = true;
        return $a;
    }
    if (schein_match('/(brauch\S* .*nicht|doch nicht|weg)/iu', $e)) {
        foreach ($gewaehlt as $id) {
            if (schein_match('/' . preg_quote(str_replace('_', ' ', $id), '/') . '/iu', $e)) {
                $a['zurueck'][] = $id;
            }
        }
        if ($a['zurueck'] !== []) {
            return $a;
        }
    }
    if (schein_match('/^((?:\d+\s*(?:,|und|unt|u|\+)?\s*)+)(.*)$/iu', $e, $t)) {
        muster_match_all('/\d+/', $t[1], $z);
        $a['wahl'] = array_values(array_filter(array_map('intval', $z[0]), fn($n) => $n >= 1 && $n <= $anzahl));
        $e = $t[2];
    }
    $a['zusatz'] = mb_check_encoding($e, 'UTF-8') ? trim((string)muster_replace('/^(?:aber|und|,)\s*/iu', '', trim($e)), ' ,') : '';
    return $a;
}
