<?php
// Feinschliff: Mängel.

declare(strict_types=1);

/** Wertungen und Zielformeln, die der Feinschliff-Prompt verbietet: immer ein Mangel, wenn sie nicht schon dastanden. */
function feinschliff_maengel_wertung(string $vorher, string $nachher): array
{
    if (!muster_match_all('/(?<!\p{L})(' . FEIN_VERBOTEN . ')(?!\p{L})/u', $nachher, $vb)) {
        return [];
    }
    // gleicher Wortstamm zählt als schon da: „bereite mich damit auf … vor“ zu „Ich bereite mich auf … vor“ oder „vorbereiten“
    $wstamm = fn(string $x) => mb_substr((string)muster_replace('/^vor(?=bereit)/u', '', (string)strtok($x, ' ')), 0, 5);
    $vb = array_unique(array_filter($vb[1], fn($x) => !muster_match('/(?<!\p{L})' . preg_quote($x, '/') . '(?!\p{L})/u', $vorher)
        && !muster_match('/(?<!\p{L})(vor)?' . preg_quote($wstamm($x), '/') . '/u', $vorher)));
    return $vb === [] ? [] : ['verbotene Wertung (' . implode(', ', $vb) . ')'];
}

/** Je Baustein: fehlt, zu lang, Markdown oder Überschrift. */
function feinschliff_maengel_felder(array $neu, array $roh): array
{
    $m = [];
    foreach (FEIN_FELDER as $feld => $name) {
        $n = $neu[$feld] ?? null;
        $r = $roh[$feld];
        if (!is_string($n) || trim($n) === '') {
            $m[] = "$name fehlt";
            continue;
        }
        if (mb_strlen($n) > 1.6 * mb_strlen($r) + 80) {
            $m[] = "$name zu lang";
        }
        if ((muster_match(MARKDOWN_ZEICHEN, $n) || muster_match('/\n|^\s*[-•]/u', $n))) {
            $m[] = "$name mit Zeichen, die nicht in einen Prompt gehören";
        }
        if (muster_match('/(^|\s)(' . implode('|', array_map(fn($x) => preg_quote($x, '/'), BAUSTEINE)) . '|BEISPIEL):/u', $n)) {
            $m[] = "$name enthält eine Überschrift";
        }
    }
    return $m;
}

/**
 * Einschränkungen über den ganzen Prompt: Verneinungen, „nur“, „jeweils/pro“, „genau“, „mindestens“, „höchstens“
 * dürfen weder dazukommen noch wegfallen. „nicht mehr/länger als“ zählt wie „höchstens“.
 */
function feinschliff_maengel_grenzen(array $neu, array $roh, string $neu_text): array
{
    $m = [];
    // Die Rückmeldung nennt die Teile, in denen sich die Anzahl geändert hat; sonst streicht die KI im
    // zweiten Versuch das Wort auch dort, wo es hingehört.
    $wo = function (string $art, int $richtung) use ($roh, $neu): string {
        $teile = [];
        foreach (FEIN_FELDER as $feld => $name) {
            $d = feinschliff_grenzen(is_string($neu[$feld] ?? null) ? $neu[$feld] : '')[$art] - feinschliff_grenzen($roh[$feld])[$art];
            if ($d * $richtung > 0) {
                $teile[] = $name;
            }
        }
        return $teile === [] ? '' : ' in ' . implode(', ', $teile);
    };
    foreach (feinschliff_grenzen(implode(' ', $roh)) as $art => $anzahl) {
        $jetzt = feinschliff_grenzen($neu_text)[$art];
        if ($jetzt < $anzahl) {
            $m[] = "„{$art}“ weggefallen" . $wo($art, -1);
        } elseif ($jetzt > $anzahl) {
            $m[] = "„{$art}“ dazugekommen" . $wo($art, 1);
        }
    }
    return $m;
}

/** Die AUFGABE wiederholt nicht, was in HINTERGRUND, FORM oder PASST WENN steht. */
function feinschliff_maengel_aufgabe(array $neu, array $roh, string $listen_zahl): array
{
    if (!is_string($neu['aufgabe'] ?? null)) {
        return [];
    }
    $m = [];
    $zahlen = fn(string $t) => fein_zahlen($t, $listen_zahl);
    $stamm = fein_anfang(...);
    $woerter = vorschlag_woerter(...);
    $in_aufgabe = array_flip(array_map($stamm, $woerter($roh['aufgabe'])));
    $anderswo = array_flip(array_map($stamm, $woerter($roh['hintergrund'] . ' ' . $roh['form'] . ' ' . $roh['passt_wenn'] . ' ' . $roh['wozu'])));
    $doppelt = [];
    foreach ($woerter($neu['aufgabe']) as $w) {
        $s = $stamm($w);
        if (!isset($in_aufgabe[$s]) && isset($anderswo[$s]) && !in_array($s, array_map($stamm, ['aufgabe', 'aufgaben', 'thema', 'themen', 'ende', 'eine', 'einem', 'einer', 'einen', 'eines', 'diese', 'dieser']), true)) {
            $doppelt[$w] = true;
        }
    }
    // Eine Zahl aus FORM, WOZU oder PASST WENN in der AUFGABE ist verschoben oder gedoppelt: harter Mangel (Baustein-Konzept)
    $z_neu = array_values(array_intersect(array_diff($zahlen($neu['aufgabe']), $zahlen($roh['aufgabe']), $zahlen($roh['hintergrund'])),
        $zahlen($roh['form'] . ' ' . $roh['wozu'] . ' ' . $roh['passt_wenn'])));
    if ($z_neu !== []) {
        $m[] = 'Inhalt verschoben: AUFGABE übernimmt eine Zahl aus einem anderen Teil (' . implode(', ', $z_neu) . ')';
    }
    if (count($doppelt) >= 4) { // das Thema darf in die AUFGABE, die ganze Liste der Inhalte nicht
        $m[] = 'AUFGABE wiederholt, was schon in anderen Teilen steht (' . implode(', ', array_keys($doppelt)) . ')';
    }
    return $m;
}

/**
 * Baustein-Konzept: Jede Zahl aus FORM bleibt in FORM; kein Inhalt kommt in einen Baustein, dessen Zweck er nicht erfüllt.
 * Die zusammengesetzte Fassung ist schon geordnet (bau_ordnen); was die Umformulierung neu falsch einordnet, ist hart.
 */
function feinschliff_maengel_verschoben(array $neu, array $roh, array $text, string $listen_zahl): array
{
    $m = [];
    $zahlen = fn(string $t) => fein_zahlen($t, $listen_zahl);
    $fz = array_diff($zahlen($roh['form']), $zahlen((string)($neu['form'] ?? '')));
    if (is_string($neu['form'] ?? null) && $fz !== []) {
        $m[] = 'Inhalt verschoben: Zahl aus FORM steht nicht mehr in FORM (' . implode(', ', $fz) . ')';
    }
    // Länge, Anzahl, Stil, Sprache und Lösungen aus FORM bleiben in FORM (auch kurze Wörter wie „kurz“, die die Wortprüfung nicht sieht)
    foreach (konzept_funde($roh['form'], 'aufgabe') as $x) {
        if ($x['nach'] === 'form' && $x['art'] !== 'Menge' && is_string($neu['form'] ?? null) && !konzept_schon_da($x['stueck'], $neu['form'])) { // Zahlen: siehe oben
            $m[] = "Inhalt verschoben: {$x['art']} aus FORM steht nicht mehr in FORM ({$x['stueck']})";
        }
    }
    $als_teile = fn(array $x) => ['AUFGABE' => (string)($x['aufgabe'] ?? ''), 'WOZU' => (string)($x['wozu'] ?? ''), 'HINTERGRUND' => (string)($x['hintergrund'] ?? ''),
        'FORM' => (string)($x['form'] ?? ''), 'PASST WENN' => (string)($x['passt_wenn'] ?? '')];
    $k_roh = konzept_arten(konzept_maengel($als_teile($roh)));
    $k_neu = konzept_maengel($als_teile($text));
    foreach (konzept_arten($k_neu) as $art => $n) {
        if ($n > ($k_roh[$art] ?? 0)) {
            $m[] = 'Inhalt verschoben: ' . implode('; ', muster_grep('/^' . preg_quote($art, '/') . '/u', $k_neu));
        }
    }
    return $m;
}

/** Zahlen in PASST WENN und im ganzen Prompt; dazu Anfang der AUFGABE und feste Sätze. */
function feinschliff_maengel_zahlen(array $neu, array $roh, string $neu_text, string $listen_zahl): array
{
    $m = [];
    $zahlen = fn(string $t) => fein_zahlen($t, $listen_zahl);
    // PASST WENN für sich: Prüfpunkte dürfen ihn nicht verlassen (Zahlen und Mengenwörter bleiben dort)
    // Zahlen aus dem HINTERGRUND („Kapitel 4“) darf PASST WENN nennen.
    $pw_zahl_neu = array_values(array_diff($zahlen($neu['passt_wenn'] ?? ''), array_diff($zahlen($roh['hintergrund']), $zahlen($roh['passt_wenn']))));
    if (is_string($neu['passt_wenn'] ?? null) && ($zahlen($roh['passt_wenn']) !== $pw_zahl_neu
        || feinschliff_grenzen($roh['passt_wenn'])['höchstens'] + feinschliff_grenzen($roh['passt_wenn'])['mindestens'] + feinschliff_grenzen($roh['passt_wenn'])['genau']
        !== feinschliff_grenzen($neu['passt_wenn'])['höchstens'] + feinschliff_grenzen($neu['passt_wenn'])['mindestens'] + feinschliff_grenzen($neu['passt_wenn'])['genau'])) {
        $m[] = 'PASST WENN: ein Prüfpunkt fehlt oder ist dazugekommen';
    }
    // Zahlen über den ganzen Prompt: keine neue, keine verlorene (eine Zahl darf in einen anderen Teil wandern)
    $zr = $zahlen(implode(' ', $roh));
    $zn = $zahlen($neu_text);
    if ($zr !== $zn) {
        $m[] = 'Zahlen geändert (' . implode(', ', $zr) . ' / ' . implode(', ', $zn) . ')';
    }
    if (is_string($neu['aufgabe'] ?? null) && !muster_match('/^\p{Lu}\p{Ll}+(\s|,)/u', trim($neu['aufgabe']))) {
        $m[] = 'AUFGABE beginnt nicht mit einem Wort';
    }
    if (is_string($neu['hintergrund'] ?? null)) {
        foreach (feinschliff_fest($roh['hintergrund']) as $s) {
            if (!str_contains($neu['hintergrund'], $s)) {
                $m[] = "HINTERGRUND: fester Satz fehlt ($s)";
            }
        }
    }
    if (is_string($neu['passt_wenn'] ?? null) && array_filter(PRUEFSAETZE, fn($p) => str_contains($neu['passt_wenn'], $p)) !== []) {
        $m[] = 'PASST WENN enthält den festen Prüfsatz';
    }
    return $m;
}

/**
 * Was an der geschliffenen Fassung nicht stimmt. Leer, wenn sie verwendet werden darf.
 * $neu: Antwort der KI, $roh: feinschliff_roh(), $kontext: alles, was die Person geschrieben oder gewählt hat.
 */
function feinschliff_maengel(array $neu, array $roh, string $kontext, string $idee = ''): array
{
    $neu = feinschliff_reparieren($neu, $roh);
    // „alle vier Zonen“: die Anzahl der Angaben darf als Zahl dazukommen
    $listen_zahl = muster_match('/' . preg_quote(SATZ_ANGABEN, '/') . ' (.+?)\.(?:\s|$)/u', $roh['hintergrund'], $lz) ? (string)count(explode(', ', $lz[1])) : '';
    $text = array_map(fn($x) => is_string($x) ? $x : '', $neu);
    $neu_text = implode(' ', $text);
    $m = [
        ...feinschliff_maengel_wertung(mb_strtolower($kontext . ' ' . implode(' ', $roh)), mb_strtolower($neu_text)),
        ...feinschliff_maengel_felder($neu, $roh),
        ...feinschliff_maengel_grenzen($neu, $roh, $neu_text),
        ...feinschliff_maengel_aufgabe($neu, $roh, $listen_zahl),
        ...feinschliff_maengel_verschoben($neu, $roh, $text, $listen_zahl),
        ...feinschliff_maengel_zahlen($neu, $roh, $neu_text, $listen_zahl),
        ...feinschliff_maengel_weg($roh, $neu_text, $idee),
        ...feinschliff_maengel_passt_wenn($neu, $roh),
    ];
    // Kein Satz steht zweimal
    $saetze = array_filter(array_map(fn($x) => mb_strtolower(trim($x)), text_saetze($neu_text)), fn($x) => mb_strlen($x) > 15);
    if (count($saetze) !== count(array_unique($saetze))) {
        $m[] = 'ein Satz steht doppelt';
    }
    return [...$m, ...feinschliff_maengel_neue_woerter($neu, $roh, $kontext)];
}
