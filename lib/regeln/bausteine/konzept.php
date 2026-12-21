<?php
// Baustein-Konzept: jeder Inhalt in dem Baustein, dessen Zweck er erfüllt.

declare(strict_types=1);

/** Muster einer Konzept-Art; MENGE als Zahl mit Einheit, mit Präposition davor als ganzes Stück („mit 300 Wörtern“). */
function konzept_muster(string $m, string $feld): string
{
    if ($m !== 'MENGE') {
        return '/' . $m . '/iu';
    }
    $einheit = $feld === 'wozu' ? '(?:(?!\p{L}*minuten?(?!\p{L}))' . KONZEPT_EINHEIT . ')' : KONZEPT_EINHEIT; // „Referat von 10 Minuten“ ist Lage
    return '/(?<![\p{L}\d])(?:(?:mit|von|aus|zu|in|je|pro|à)\s+)?(?:(?:' . KONZEPT_MENGE_VORWORT . ')\s+)?'
        . KONZEPT_ZAHL . '(?:\s*(?:bis|-|–|oder)\s*' . KONZEPT_ZAHL . ')?(?:\s+[\p{L}-]+){0,2}?\s+' . $einheit . '(?!\p{L})/iu';
}

/**
 * Inhalt im falschen Baustein in einem Text: Liste [art, nach, stueck (wörtlich), rest (was im Text bleiben soll)].
 * Bei einer Menge als Satzglied („Erstell mir 10 Quizfragen“) bleibt der Gegenstand stehen, nur die Zahl wandert.
 */
function konzept_funde(string $text, string $feld): array
{
    $funde = [];
    foreach (KONZEPT_REGELN[$feld] ?? [] as $art => [$m, $nach]) {
        if ($art === 'Sprache' && muster_match('/übersetz/iu', $text)) {
            continue; // „Übersetz ihn auf Englisch“ ist die Tätigkeit
        }
        if (!muster_match_all(konzept_muster($m, $feld), $text, $t)) {
            continue;
        }
        foreach ($t[0] as $stueck) {
            if (trim($stueck) === '') {
                continue;
            }
            $rest = '';
            if ($m === 'MENGE' && !muster_match('/^(?:mit|von|aus|zu|in|je|pro|à)\s/iu', $stueck)) {
                $rest = trim((string)muster_replace('/^(?:(?:' . KONZEPT_MENGE_VORWORT . ')\s+)?' . KONZEPT_ZAHL
                    . '(?:\s*(?:bis|-|–|oder)\s*' . KONZEPT_ZAHL . ')?\s+/iu', '', $stueck));
            }
            $funde[] = ['art' => $art, 'nach' => $nach, 'stueck' => trim($stueck), 'rest' => $rest];
        }
        $text = (string)muster_replace(konzept_muster($m, $feld), ' ', $text); // dasselbe Stück nicht zweimal
    }
    return $funde;
}

/** Text ohne ein Stück: Leerraum und Satzzeichen danach aufgeräumt. */
function konzept_ohne(string $text, string $stueck, string $rest = ''): string
{
    $pos = mb_stripos($text, $stueck);
    if ($pos === false) {
        return $text;
    }
    $t = mb_substr($text, 0, $pos) . $rest . mb_substr($text, $pos + mb_strlen($stueck));
    $t = (string)muster_replace(['/\s+([,.!?;:])/u', '/,\s*([.!?]|$)/u', '/^\s*[,;:]\s*/u', '/([.!?])\s*[,;]\s*/u', '/\s{2,}/u', '/\s+(?:und|oder|mit|sowie)\s*([.!?]|$)/u'],
        ['$1', '$1', '', '$1 ', ' ', '$1'], $t);
    return trim((string)muster_replace('/(?<=[.!?])\.+/u', '', $t)); // „Mit Lösungen. .“ -> „Mit Lösungen.“
}

/** Ein Stück als eigener Satz für den Ziel-Baustein: „und Lösungen“ -> „Mit Lösungen.“, „kurze“ -> „Kurz.“ */
function konzept_satz(string $stueck, string $art): string
{
    $s = trim($stueck, " ,;");
    if ($art === 'Lösungen') {
        $s = (string)muster_replace('/^(?:und|plus|sowie|samt|inkl\.?|inklusive)\s+/iu', 'mit ', $s);
    }
    if ($art === 'Stil') {
        $s = (string)muster_replace('/^((?:sehr\s+|ganz\s+)?(?:kurz|knapp|ausführlich|einfach))e[nmrs]?$/iu', '$1', $s); // „kurze“ -> „Kurz.“
    }
    $s = (string)muster_replace('/^(?:,\s*)/u', '', $s);
    return satz($s);
}

/** Steht ein Stück (Wortstämme) schon im Ziel? Dann wird nichts angehängt, nur aus der Quelle genommen. */
function konzept_schon_da(string $stueck, string $ziel): bool
{
    $w = array_filter(deuten_woerter($stueck), fn($x) => (mb_strlen($x) >= 3 || ctype_digit($x)) && !in_array($x, ['mit', 'und', 'von', 'aus', 'die', 'der', 'das', 'den', 'ich', 'sehr', 'ganz', 'genau'], true));
    $z = deuten_woerter($ziel);
    foreach ($w as $x) {
        if (!array_filter($z, fn($y) => str_starts_with($y, mb_substr($x, 0, max(3, min(5, mb_strlen($x) - 1)))) || (mb_strlen($x) >= 7 && fein_stamm($y) === fein_stamm($x)))) {
            return false;
        }
    }
    return $w !== [];
}

/** Hat ein Text nach dem Verschieben noch Inhalt? Für die AUFGABE: Tätigkeit und Gegenstand (mindestens zwei Wörter). */
function konzept_inhalt(string $t, string $feld): bool
{
    // Füllwörter allein („Eh.“, „Halt so.“) sind kein Inhalt: Ein Baustein, dem nur sie blieben, behält den Fund.
    $t = (string)muster_replace('/\b(?:eh|halt|so|also|aber|und|oder|bitte|ja|ok|okay|naja|mal|auch|dann|schon|ganz)\b/iu', '', $t);
    return muster_match_all('/\p{L}{2,}/u', $t) >= ($feld === 'aufgabe' ? 2 : 1);
}

/** Hängt ein Stück für den Baustein $nach an $neu an, wenn es dort noch nicht steht. $fertig: schon ein ganzer Satz. */
function konzept_anhaengen(array &$neu, array $f, string $nach, string $stueck, string $art, bool $fertig = false): void
{
    if ($nach === '' || $nach === 'aufgabe') {
        return; // Unsicherheit fällt weg; ein Wunsch im HINTERGRUND, der schon in der AUFGABE steht, auch
    }
    $ziel = is_array($f[$nach]) ? implode(' ', $f[$nach]) : $f[$nach];
    if (!konzept_schon_da($stueck, $ziel . ' ' . implode(' ', $neu[$nach]))) {
        $s = $fertig ? $stueck : konzept_satz($stueck, $art);
        $neu[$nach][] = $nach === 'passt_wenn' ? rtrim($s, '.') : $s;
    }
}

/** konzept_ordnen() für ein Feld aus Sätzen: ändert $f, $neu (was in andere Bausteine kommt) und $funde. */
function konzept_ordnen_saetze(string $feld, array &$f, array &$neu, array &$funde, ?callable $wie): void
{
    foreach (konzept_funde($f[$feld], $feld) as $x) {
        $nach = $x['nach'];
        $ohne = konzept_ohne($f[$feld], $x['stueck'], $x['rest']);
        // Bliebe von seinem Satz nur ein Rest ohne Inhalt („Gib die Lösungen getrennt aus.“ -> „Gib aus.“: nach dem ersten Wort
        // keines ab vier Buchstaben), wandert der ganze Satz, sonst nichts (Entscheidung ablauf)
        $satz = array_values(array_filter(text_saetze($f[$feld]), fn($t) => mb_stripos($t, $x['stueck']) !== false))[0] ?? '';
        $rest = konzept_ohne($satz, $x['stueck'], $x['rest']);
        $ganz = muster_match('/\p{L}/u', $rest) && !muster_match('/\p{L}{4,}/u', (string)muster_replace('/^\P{L}*\p{L}+/u', '', $rest));
        $ohne = $ganz ? konzept_ohne($f[$feld], $satz) : $ohne;
        // Ein Wunsch im HINTERGRUND darf nur weg, wenn die AUFGABE ihn schon sagt
        $sicher = $nach === 'aufgabe' ? konzept_schon_da((string)muster_replace('/^ich\s+\p{L}+\s+/iu', '', $x['stueck']), $f['aufgabe'])
            : ($feld === 'hintergrund' && !$ganz || konzept_inhalt($ohne, $feld));
        $tun = $sicher ? ($wie === null ? 'verschieben' : $wie($feld, $x['art'], $x['stueck'])) : null;
        $tun = $ganz && is_array($tun) ? ['satz', satz($satz)] : $tun;
        $funde[] = [$feld, $nach, $x['art'], $ganz ? $satz : $x['stueck'], $tun !== null];
        if ($tun !== null) {
            $f[$feld] = $ohne;
            if ($tun !== 'streichen') {
                konzept_anhaengen($neu, $f, $nach, is_array($tun) ? $tun[1] : ($ganz ? $satz : $x['stueck']), $x['art'], is_array($tun) && $tun[0] === 'satz');
            }
        }
    }
}

/** konzept_ordnen() für ein Feld aus Punkten (Inhalte, PASST WENN), sonst wie konzept_ordnen_saetze(). */
function konzept_ordnen_liste(string $feld, array &$f, array &$neu, array &$funde, ?callable $wie): void
{
    $liste = [];
    foreach (array_values($f[$feld]) as $i => $punkt) {
        $punkt = (string)$punkt;
        foreach (konzept_funde($punkt, $feld) as $x) {
            $ohne = konzept_ohne($punkt, $x['stueck'], $x['rest']);
            // ein Punkt, der nur aus Menge besteht („10 Aufgaben“), wandert ganz; in PASST WENN bleibt mindestens einer
            $rest_da = konzept_inhalt($ohne, $feld) && !($x['art'] === 'Menge' && $x['rest'] !== '' && $feld === 'inhalte');
            $sicher = $feld === 'inhalte' || $rest_da || count($f[$feld]) > 1;
            $tun = $sicher ? ($wie === null ? 'verschieben' : $wie($feld, $x['art'], $x['stueck'])) : null;
            $funde[] = [$feld, $x['nach'], $x['art'], $x['stueck'], $tun !== null];
            if ($tun !== null) {
                if ($tun !== 'streichen') {
                    konzept_anhaengen($neu, $f, $x['nach'], is_array($tun) ? $tun[1] : ($x['art'] === 'Menge' && !$rest_da ? $punkt : $x['stueck']), $x['art'], is_array($tun) && $tun[0] === 'satz');
                }
                $punkt = $rest_da ? $ohne : '';
                if ($x['art'] === 'Unsicherheit') {
                    $punkt = trim((string)muster_replace('/^(?:einfach|halt|so|also|eh|aber|und)\s+/iu', '', $ohne), " ,;.");
                }
            }
        }
        if (trim($punkt) !== '') {
            $liste[] = $punkt;
        }
    }
    $f[$feld] = $liste;
}

/**
 * Prüft und ordnet die Teile eines Prompts nach dem Baustein-Konzept.
 * $f: aufgabe, wozu, hintergrund (freie Sätze ohne feste Sätze), inhalte (Liste), form, passt_wenn (Liste).
 * Gibt [geordnete Teile, Funde] zurück. Jeder Fund: [von, nach, art, stueck, verschoben (bool)].
 * Verschoben wird nur, wenn der Quell-Baustein danach noch Inhalt hat (eine Liste: noch einen Punkt, Inhalte dürfen leer werden)
 * und das Ziel bekannt ist; sonst bleibt der Text, der Fund ist ein Mangel.
 * $wie (optional): fn(feld, art, stueck): 'verschieben', ['verschieben', Text fürs Ziel], ['satz', fertiger Satz fürs Ziel], 'streichen' (aus der Quelle nehmen, nichts
 * anhängen) oder null (Text bleibt, der Fund ist ein Mangel). Ohne $wie wird jeder sichere Fund verschoben (Rohfassung, Prüfung).
 */
function konzept_ordnen(array $f, ?callable $wie = null): array
{
    $f += ['aufgabe' => '', 'wozu' => '', 'hintergrund' => '', 'inhalte' => [], 'form' => '', 'passt_wenn' => []];
    $neu = ['aufgabe' => [], 'wozu' => [], 'hintergrund' => [], 'form' => [], 'passt_wenn' => []];
    $funde = [];
    foreach (['aufgabe', 'wozu', 'form', 'hintergrund'] as $feld) {
        konzept_ordnen_saetze($feld, $f, $neu, $funde, $wie);
    }
    foreach (['inhalte', 'passt_wenn'] as $feld) {
        konzept_ordnen_liste($feld, $f, $neu, $funde, $wie);
    }
    foreach (['aufgabe', 'wozu', 'form', 'hintergrund'] as $feld) { // derselbe Satz zweimal in einem Baustein ist ein Gesprächsrest
        $saetze = text_saetze($f[$feld]);
        $gesehen = [];
        foreach ($saetze as $i => $satz_i) {
            $k = mb_strtolower(trim($satz_i, " .!?"));
            if ($k !== '' && isset($gesehen[$k])) {
                $funde[] = [$feld, '', 'Wiederholung', $satz_i, true];
                unset($saetze[$i]);
            }
            $gesehen[$k] = true;
        }
        $f[$feld] = implode(' ', $saetze);
    }
    foreach (['aufgabe', 'wozu', 'form', 'hintergrund'] as $feld) {
        if ($neu[$feld] !== []) {
            $f[$feld] = trim(implode(' ', array_filter([satz($f[$feld]), ...$neu[$feld]])));
        }
    }
    $f['passt_wenn'] = [...$f['passt_wenn'], ...$neu['passt_wenn']];
    return [$f, $funde];
}

/** Die Teile eines fertigen Prompts (NAME => Text) als Felder für konzept_ordnen(): feste Sätze aus dem HINTERGRUND heraus. */
function konzept_felder(array $teile): array
{
    $hg = (string)($teile['HINTERGRUND'] ?? '');
    $inhalte = [];
    if (muster_match('/' . preg_quote(SATZ_ANGABEN, '/') . '\s*(.+?)\.(?=\s|$)/u', $hg, $m)) {
        $inhalte = array_map('trim', muster_split('/,\s*/u', $m[1]) ?: []);
        $hg = str_replace($m[0], ' ', $hg);
    }
    $hg = (string)muster_replace(['/' . KLASSE_SATZ_MUSTER . '/u',
        '/Mein\w* ' . NAME_ZEICHEN . '+? füge ich unter diesem Prompt ein\./u'], ' ', $hg);
    $pw = trim(str_replace(PRUEFSAETZE, '', (string)($teile['PASST WENN'] ?? '')));
    return ['aufgabe' => (string)($teile['AUFGABE'] ?? ''), 'wozu' => (string)($teile['WOZU'] ?? ''), 'hintergrund' => trim((string)muster_replace('/\s+/u', ' ', $hg)),
        'inhalte' => $inhalte, 'form' => (string)($teile['FORM'] ?? ''), 'passt_wenn' => array_values(array_filter(array_map('trim', text_saetze($pw))))];
}

/** Ein Prompt als Text in seine Teile NAME => Text. */
function prompt_zerlegen(string $prompt): array
{
    $t = [];
    foreach (muster_split('/\n\n(?=[A-ZÄÖÜ ]+: )/u', trim($prompt)) ?: [] as $abs) {
        [$name, $text] = explode(': ', $abs, 2) + [1 => ''];
        $t[$name] = $text;
    }
    return $t;
}

/**
 * Inhaltliche Konzepttreue eines Prompts (Text oder Teile NAME => Text). Leer, wenn jeder gefundene Inhalt in seinem
 * Baustein steht. Meldungen: „Konzept: AUFGABE: Menge gehört in FORM (15 gemischten Aufgaben)“.
 * Dazu: ein Anhang als Vorbild, obwohl die AUFGABE ein Material bearbeitet, das nirgends eingeplant ist.
 * Die Eckdaten-Sätze des Servers stehen im Baustein ihres Zwecks (Entscheidung fragen) und brauchen darum keine Ausnahme.
 */
function konzept_maengel_ungefangen(array|string $prompt): array
{
    $teile = is_string($prompt) ? prompt_zerlegen($prompt) : $prompt;
    // der Zitatsatz des Servers (Entscheidung nichts-geht-verloren) gibt wortgleich wieder, was die Person geschrieben hat; er steht im Baustein ihres Schritts
    [$vor, $nach] = explode('{zitate}', SATZ_SELBST_GESCHRIEBEN);
    $teile = array_map(fn($t) => trim((string)muster_replace('/\s*' . preg_quote($vor, '/') . '„[^“]*“(?:(?:, | und )„[^“]*“)*' . preg_quote($nach, '/') . '/u', '', (string)$t)), $teile);
    [, $funde] = konzept_ordnen(konzept_felder($teile));
    $m = array_map(fn($x) => 'Konzept: ' . KONZEPT_NAME[$x[0]] . ': ' . $x[2] . ' gehört ' . ($x[1] === '' ? 'nicht in den Prompt' : 'in ' . KONZEPT_NAME[$x[1]]) . ' (' . $x[3] . ')', $funde);
    if (str_starts_with((string)($teile['BEISPIEL'] ?? ''), SATZ_ANHANG) && !str_contains((string)($teile['HINTERGRUND'] ?? ''), 'füge ich unter diesem Prompt ein')
        && muster_match('/(?<!\p{L})(?:analysier|interpretier|korrigier|prüf|beschreib|bewerte|verbesser|übersetz|untersuch)/iu', (string)($teile['AUFGABE'] ?? ''))
        && muster_match('/(?<!\p{L})(?:die|diese[nmrs]?|meine[nmrs]?|das|den|eine[nmrs]?)\s+(\p{L}*(?:quelle|bild|karikatur|grafik|gedicht|text|aufsatz|brief|foto|statistik|tabelle))(?!\p{L})/iu', (string)($teile['AUFGABE'] ?? ''), $mat)) {
        $m[] = "Konzept: BEISPIEL: Anhang als Vorbild, die AUFGABE bearbeitet aber ein Material ({$mat[1]})";
    }
    return $m;
}

/** Art und Ort je Konzept-Mangel, ohne Zitat (zum Vergleich zweier Fassungen). */
function konzept_arten(array $maengel): array
{
    $a = [];
    foreach ($maengel as $x) {
        $k = (string)muster_replace('/\s*\(.*\)$/u', '', $x);
        $a[$k] = ($a[$k] ?? 0) + 1;
    }
    return $a;
}

/** Die gewählten Teile ($w aus bau/prompt_bauen) nach dem Konzept geordnet. */
function bau_ordnen(array $w): array
{
    [$f] = konzept_ordnen(['aufgabe' => (string)($w['aufgabe'] ?? ''), 'wozu' => (string)($w['wozu'] ?? ''), 'hintergrund' => (string)($w['hintergrund_satz'] ?? ''),
        'inhalte' => array_map('strval', (array)($w['inhalte'] ?? [])), 'form' => (string)($w['form'] ?? ''), 'passt_wenn' => array_map('strval', (array)($w['passt_wenn'] ?? []))]);
    return ['aufgabe' => $f['aufgabe'], 'wozu' => $f['wozu'], 'hintergrund_satz' => $f['hintergrund'], 'inhalte' => $f['inhalte'], 'form' => $f['form'], 'passt_wenn' => $f['passt_wenn']] + $w;
}
