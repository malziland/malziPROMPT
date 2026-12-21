<?php
// Der fertige Prompt: Bausteine, Absätze, Lücken.

declare(strict_types=1);

/**
 * Setzt den fertigen Prompt aus den gewählten oder selbst geschriebenen Teilen zusammen.
 * $w: aufgabe, wozu, form (Sätze), klasse (Wert der Klassenwahl), hintergrund_satz, inhalte (Liste), haengt (wobei die Person am
 * meisten Hilfe braucht, Entscheidung fragen; vorwissen nur als Altfeld älterer Stände; Listen von Sätzen in Ich-Form, Entscheidung fragen), eigener_text, passt_wenn (Liste), beispiel ('' = ohne Blatt, 'angabe' = Angabe der Schule angetippt, Entscheidung klassenwahl-und-lehrplan, 'anhang' = hängt selbst an,
 * sonst Beschreibung in Worten).
 */
function prompt_bauen(array $w): string
{
    // was die Person getippt hat und beim Zusammensetzen fehlt, setzt der Server als Zitat ein (Entscheidung nichts-geht-verloren)
    return getippt_einsetzen(prompt_text(prompt_teile($w)), $w, (string)($w['idee'] ?? ''));
}

/** Absätze „NAME: Text“ zu einem Prompt verbinden, je eine Leerzeile dazwischen. */
function prompt_text(array $abs): string
{
    $aus = [];
    foreach ($abs as $name => $text) {
        $aus[] = "$name: $text";
    }
    return implode("\n\n", $aus);
}

/** Die Absätze des Prompts als Liste NAME => Text, in der festen Reihenfolge. Rückfall ohne KI: bau_ordnen() ordnet nach Mustern. */
function prompt_teile(array $w): array
{
    $w = passt_wenn_mit_aussage($w); // eine Antwort ohne Aussage wird nie Prüfpunkt
    if (($rest = eckdaten_eigen_rest($w)) !== '') { // getippte Eckdaten ohne sichere Vorlage: ohne Zuordnung als Satz in FORM
        $w['form'] = trim(satz((string)($w['form'] ?? '')) . ' ' . satz($rest));
    }
    // jeder Inhalt in seinen Baustein (Baustein-Konzept), bevor die Sätze gebaut werden; die Abschlussfrage (Entscheidung fragen) wie eine Angabe,
    // ERST FRAGEN rechnet weiter mit den Inhalten allein (offene_fragen() bekommt $w)
    // ein eigener Wunsch zu ERST FRAGEN aus FORM oder „Zum Schluss“ (erst_fragen_belegt()) kommt wortgleich nach ERST FRAGEN statt des
    // festen Satzes, nicht in die Angaben (dieselbe Regel wie bei der Zuordnung, Entscheidung sieben-bausteine)
    // ein Prüfpunkt spricht über die Antwort, nie über die Person (zuordnen.txt, passt_wenn): Ein getippter Eintrag mit der Person als
    // Satzgegenstand („ich bekomm dann eine bessere Note“) ist ein Ziel und kommt ohne Zuordnung ins WOZU, wortgleich
    $ziele = array_values(array_filter(passt_getippt($w), fn($p) => passt_ziel((string)$p, $w)));
    if ($ziele !== []) {
        $w['passt_wenn'] = array_values(array_filter((array)$w['passt_wenn'], fn($p) => !in_array($p, $ziele, true)));
        $w['wozu'] = trim(satz((string)($w['wozu'] ?? '')) . ' ' . implode(' ', array_map('satz', $ziele)));
    }
    [$e, $wunsch_e] = erst_fragen_trennen(ergaenzung_text($w));
    [$w['form'], $wunsch_f] = erst_fragen_trennen((string)($w['form'] ?? ''));
    $wunsch = trim($wunsch_f . ' ' . $wunsch_e);
    $o = bau_ordnen($e === '' ? $w : ['inhalte' => [...(array)($w['inhalte'] ?? []), $e]] + $w);
    if (($s = trim((string)($w['stichwort'] ?? ''))) !== '') { // Pflicht-Stichwort (Entscheidung ablauf)
        $o['aufgabe'] = trim(satz((string)($o['aufgabe'] ?? '')) . ' ' . str_replace('{stichwort}', rtrim($s, '.!? '), SATZ_STICHWORT));
    }
    return prompt_absaetze($w, ['aufgabe' => (string)($o['aufgabe'] ?? ''), 'wozu' => (string)($o['wozu'] ?? ''), 'lage' => (string)($o['hintergrund_satz'] ?? ''),
        'vorwissen' => (array)($w['vorwissen'] ?? []), 'haengt' => (array)($w['haengt'] ?? []),
        'stoff' => (array)($o['inhalte'] ?? []), 'form' => (string)($o['form'] ?? ''), 'passt_wenn' => (array)($o['passt_wenn'] ?? []), 'erst_fragen' => $wunsch]);
}

/**
 * Ein Text in [Text ohne Wunsch zu ERST FRAGEN, Wunsch], wortgleich. Getrennt wird nur zwischen eigenständigen Teilen eines Satzes, die
 * ein Komma oder Strichpunkt trennt und von denen keiner ein Nebensatz ist („ohne lösungen am ende, frag mich nicht“: „ohne lösungen am
 * ende“ bleibt in FORM). Hängt ein Nebensatz daran („frag mich vorher, ob …“, „…, wenn etwas unklar ist, …“) oder
 * fehlt das Satzzeichen, bleibt der ganze Satz beim Wunsch wie bisher; nie fällt ein Wort weg.
 */
function erst_fragen_trennen(string $t): array
{
    $rest = [];
    $wunsch = [];
    foreach (text_saetze($t) as $s) {
        if (($s = trim($s)) === '') continue;
        if (!erst_fragen_belegt($s)) { $rest[] = $s; continue; }
        // mit Rede einer Dritten: der Teil davor wie sonst, ab der Sprecherin ein Stück
        $r = erst_fragen_rede_teilen($s);
        // getrennt wird nur, wenn der Teil vor der Sprecherin mit Komma oder Strichpunkt endet
        if ($r !== null && trim($r[0]) !== '' && !muster_match('/[,;]\s*$/u', $r[0])) { $wunsch[] = satz($s); continue; }
        $stuecke = array_values(array_filter(array_map('trim', muster_split('/[,;]/u', $r === null ? $s : $r[0]) ?: []), fn($x) => $x !== ''));
        if ($r !== null) $stuecke[] = trim($r[1]);
        $neben = fn(string $x) => !($r !== null && $x === trim($r[1])) && muster_match('/^(?:wenn|weil|dass|ob|ab|wann|wo|was|welch\p{L}*|damit|sodass|bevor|falls|obwohl|sondern|aber|und|oder|denn|wie(?!\s+(?:in|im|beim|bei|letzt\p{L}*|ein\p{L}*|der|die|das|immer|sonst)(?!\p{L})))(?!\p{L})/iu', $x) === 1; // „wie in der schule“ ist ein Vergleich
        // ein bloßes „keine fragen“, das im ganzen Satz ein Wunsch ist (erst_fragen_keine_fragen()), zählt auch als Stück
        $kf = erst_fragen_keine_fragen($s);
        $teile = array_map(fn($x) => ['text' => $x, 'wunsch' => $r !== null && $x === trim($r[1]) ? erst_fragen_belegt($x)
            : (erst_fragen_teil($x) || $kf && muster_match('/^(?:(?:bitte|also|und|aber|nein)\s+)*(?:keine|ohne)\s+fragen(?:\s+(?:bitte|mehr))?\s*[.!]*$/iu', $x) === 1)], $stuecke);
        if (count($teile) < 2 || array_filter($teile, fn($x) => $neben($x['text'])) !== [] || array_filter($teile, fn($x) => !$x['wunsch']) === []) {
            $wunsch[] = satz($s);
            continue;
        }
        $behalten = implode(', ', array_column(array_filter($teile, fn($x) => !$x['wunsch']), 'text'));
        $rest[] = muster_match('/[.!?]$/u', $behalten) ? $behalten : $behalten . '.';
        $wunsch[] = satz(implode(', ', array_column(array_filter($teile, fn($x) => $x['wunsch']), 'text')));
    }
    return [implode(' ', $rest), implode(' ', $wunsch)];
}

/** Der Satz mit den gewählten Inhalten, leer ohne Inhalte. */
function prompt_stoff(array $stoff): string
{
    // jeder Eintrag in der Schreibweise der Eingabe (Entscheidung wirkung-messen): kein Großschreiben („print()“ bleibt), kein
    // Streichen von Zeichen; ein als Beispiel markierter Eintrag behält seine Markierung („z. B. …“), damit er keine Vorgabe wird.
    // Ohne Verweise auf eine Angabe ohne Inhalt (angabe_verweis()). Trägt ein Eintrag selbst ein Komma oder einen Doppelpunkt, trennt
    // der Strichpunkt die Einträge, damit ihre Grenzen lesbar bleiben.
    $inhalte = array_values(array_filter(array_map(fn($x) => rtrim(trim((string)muster_replace('/\s{2,}/u', ' ', strtr((string)$x, ['[' => '(', ']' => ')']))), '.;, '),
        $stoff), fn($x) => $x !== '' && !angabe_verweis($x)));
    return $inhalte === [] ? ''
        : SATZ_ANGABEN . ' ' . implode(array_filter($inhalte, fn($x) => muster_match('/[,:;]/u', $x) === 1) !== [] ? '; ' : ', ', $inhalte) . '.';
}

/** Die Sätze des HINTERGRUNDs in ihrer Reihenfolge; $eckdaten: was davon eckdaten_einsetzen() dorthin setzt. Teile wie bei prompt_absaetze(). */
function prompt_hintergrund(array $w, array $t, array $eckdaten): array
{
    $hg = array_filter([bau_klasse($w)]);
    if (($h = satz((string)($t['lage'] ?? ''))) !== '') {
        $hg[] = $h;
    }
    foreach ([...(array)($t['vorwissen'] ?? []), ...(array)($t['haengt'] ?? [])] as $x) { // Lage in Ich-Form, je ein Satz (Entscheidung fragen)
        if (!angabe_verweis((string)$x) && ($x = satz((string)$x)) !== '') {
            $hg[] = $x;
        }
    }
    array_push($hg, ...$eckdaten);
    if (($stoff = prompt_stoff((array)($t['stoff'] ?? []))) !== '') { // ohne Inhalte kein Satz: Ist der Stoff offen, fragt ERST FRAGEN danach (Entscheidung fragen)
        $hg[] = $stoff;
    }
    if (($fw = trim((string)($t['fachwissen'] ?? ''))) !== '') { // Sachwissen der KI zur Aufgabe nach Lage und Stoff (Entscheidung klassenwahl-und-lehrplan)
        $hg[] = $fw;
    }
    // was die Person nicht weiß, je ein Satz, danach einmal der feste Satz, wie die KI damit umgeht (Entscheidung wirkung-messen)
    $offen = array_values(array_filter(array_map(fn($x) => satz((string)$x), (array)($t['offen'] ?? [])), fn($x) => muster_match('/\p{L}/u', $x) === 1));
    if ($offen !== []) {
        array_push($hg, ...[...$offen, SATZ_OFFEN]);
    }
    // was der Prompt verwendet, ohne dass sein Inhalt dasteht, je ein Satz, danach einmal der feste Satz (Entscheidung wirkung-messen);
    // liegt etwas unter dem Prompt, fehlt nichts (fehlt_mitgegeben(), Entscheidung fragen)
    $fehlt = fehlt_mitgegeben($w) ? [] : array_values(array_filter(array_map(fn($x) => satz((string)$x), (array)($t['fehlt'] ?? [])), fn($x) => muster_match('/\p{L}/u', $x) === 1));
    if ($fehlt !== []) {
        array_push($hg, ...[...$fehlt, SATZ_FEHLT]);
    }
    $eigen = trim((string)($w['eigener_text'] ?? ''));
    if ($eigen !== '') {
        $hg[] = satz($eigen . ' füge ich unter diesem Prompt ein');
    }
    // einmal, und nur, wenn kein Satzteil der Lage schon sagt, dass die Arbeit unten steht (material_unten_schon(); der Klassen-Satz zählt nicht)
    $material = $eigen === '' && material_satz($w) !== '' && array_filter(array_merge([], ...array_map('text_satzteile',
        text_saetze((string)muster_replace('/' . KLASSE_SATZ_MUSTER . '/u', ' ', implode(' ', array_filter($hg, fn($x) => $x !== $fw)))))), fn($s) => material_unten_schon($s, $w)) === [];
    // die Angabe der Schule vor dem Material-Satz: Ihr Satz „… jeden Punkt darin …“ zeigt so auf die Angabe, nicht auf die eigene Arbeit (A16)
    array_push($hg, ...angabe_saetze($w));
    if ($material) {
        $hg[] = SATZ_MATERIAL;
    }
    return $hg;
}

/**
 * Die Absätze aus den frei formulierten Teilen $t (aufgabe, wozu, lage, vorwissen und haengt als Listen, stoff als Liste, form,
 * passt_wenn als Liste; die Zuordnung schreibt Vorwissen und wo die Person hängt in die lage) und den
 * festen Sätzen vom Server: Klasse und eigener Text aus $w, „Halte dich an diese Angaben:“,
 * EHRLICHKEIT, Prüfsatz, ERST FRAGEN, BEISPIEL. Für die zusammengesetzte Fassung und für die Zuordnung der KI (Entscheidung sieben-bausteine).
 */
function prompt_absaetze(array $w, array $t): array
{
    // je Feld und Eintrag eine Zeile: Ein Stoff-Eintrag ohne Satzzeichen läuft so nicht in den nächsten Satz (eckdaten_wert_da() urteilt je Satzteil)
    $frei = implode("\n", array_map('strval', [$t['aufgabe'] ?? '', $t['wozu'] ?? '', $t['lage'] ?? '', ...(array)($t['offen'] ?? []), ...(array)($t['vorwissen'] ?? []), ...(array)($t['haengt'] ?? []),
        ...(array)($t['stoff'] ?? []), $t['form'] ?? '']));
    $eck = eckdaten_einsetzen($w, $frei); // jeder Eckdaten-Wert einmal als Angabe, im Baustein seines Zwecks (Entscheidung fragen)
    $passt = array_values(array_filter(array_map(fn($x) => satz((string)$x), (array)($t['passt_wenn'] ?? [])), fn($x) => $x !== ''));
    $wozu = satz((string)($t['wozu'] ?? ''));
    $abs = [
        'AUFGABE' => satz((string)($t['aufgabe'] ?? '')),
        'WOZU' => wozu_offen(['wozu' => $wozu]) && wozu_offen($w) ? SATZ_WOZU_OFFEN : $wozu,
        'HINTERGRUND' => implode(' ', prompt_hintergrund($w, $t, $eck['hintergrund'])),
        'FORM' => implode(' ', array_filter([...$eck['form'], satz((string)($t['form'] ?? ''))], fn($x) => $x !== '')),
        'EHRLICHKEIT' => FIXSATZ_EHRLICHKEIT,
        'PASST WENN' => implode(' ', [...$passt, FIXSATZ_PRUEFEN]),
    ];
    $abs['ERST FRAGEN'] = erst_fragen_satz($w, (string)($t['erst_fragen'] ?? ''));
    $b = trim((string)($w['beispiel'] ?? ''));
    if ($b === 'anhang') {
        $abs['BEISPIEL'] = SATZ_ANHANG . ' ' . FIXSATZ_VORBILD;
    } elseif ($b !== '' && $b !== BEISPIEL_ANGABE) { // die Angabe steht mit ihren Sätzen im HINTERGRUND (angabe_saetze()), kein Vorbild
        $abs['BEISPIEL'] = satz($b) . ' ' . FIXSATZ_VORBILD;
    }
    return $abs;
}

// Zeichen, die nicht in einen Prompt gehören (Markdown): eckige Klammern, Backtick, eine Raute als Überschrift am Zeilenanfang und ein
// Unterstrich oder Sternchen, das nicht mitten zwischen Buchstaben oder Ziffern steht: „_betont_“ und „**fett**“
// sind Markdown, „Bereich_Verweis“, „P = U*I“ und die Fehlermeldung „#NV“ sind Inhalt
const MARKDOWN_ZEICHEN = '/[\[\]`]|(?<![\p{L}\d])_|_(?![\p{L}\d])|\*\*|(?<![\p{L}\d)])\*[^\s*=+\-\/^][^*\n=+\/^]*?(?<![\s=+\-\/^])\*(?![\p{L}\d])|(?:^|\n)\s*\*\s|(?:^|\n)\s*#{1,6}\s/u';

/**
 * Fachwissen der Zuordnung (Entscheidung klassenwahl-und-lehrplan): Sachwissen der KI zur Aufgabe, kein Inhalt der Person, darum ohne Vorlage in einer Eingabe
 * erlaubt und von den Prüfungen auf Erfundenes ausgenommen. Der Server streicht ganze Sätze, die etwas tragen, das nur die Person
 * wissen kann: eine Zahl, die in keiner Eingabe steht (Dauer, Punkte, Termine ihrer Prüfung), oder Zeichen, die nicht in einen Prompt
 * gehören. Mehr als FACHWISSEN_SAETZE_MAX Sätze werden auf die ersten gekürzt.
 */
function fachwissen_saetze(string $t, array $w): string
{
    if ($t === '') {
        return '';
    }
    $da = zuordnung_zahlen_da(implode("\n", zuordnung_eingaben($w)) . ' ' . (string)bau_klasse($w));
    $gut = [];
    foreach (text_saetze($t) as $s) {
        $s = trim($s);
        if ($s === '' || muster_match(MARKDOWN_ZEICHEN, $s) || array_diff(zuordnung_zahlen($s), $da) !== []) {
            continue;
        }
        $gut[] = satz($s);
    }
    return implode(' ', array_slice($gut, 0, FACHWISSEN_SAETZE_MAX));
}

/** Was einem Prompt fehlt: leere Pflicht-Absätze oder eine Lücke in eckigen Klammern. Leer, wenn nichts. */
function prompt_luecken(string $prompt): array
{
    $fehlt = [];
    foreach (BAUSTEINE as $name) {
        if (!muster_match('/(^|\n)' . preg_quote($name, '/') . ': [^\s.]/u', $prompt)) {
            $fehlt[] = $name;
        }
    }
    if (muster_match('/(^|\n)PASST WENN: ([^\n]*)/u', $prompt, $pw) && !muster_match('/\p{L}/u', str_replace(PRUEFSAETZE, '', $pw[2])) && !in_array('PASST WENN', $fehlt, true)) {
        $fehlt[] = 'PASST WENN'; // nur der feste Prüfsatz: kein Prüfpunkt
    }
    if (muster_match('/\[[^\]]*\]/u', $prompt)) {
        $fehlt[] = 'Lücke in eckigen Klammern';
    }
    return $fehlt;
}
