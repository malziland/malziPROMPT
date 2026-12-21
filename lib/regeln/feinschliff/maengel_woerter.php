<?php
// Feinschliff: Mängel an Wörtern, weggefallen oder dazugekommen.

declare(strict_types=1);

/** Englisch Eingetipptes darf übersetzt werden: Wörter aus Sätzen mit mindestens zwei englischen Funktionswörtern zählen nicht. */
function fein_englisch(string $text): array
{
    $englisch = [];
    foreach (text_saetze(mb_strtolower($text)) as $satz) {
        $sw = muster_split('/[^\p{L}]+/u', $satz) ?: [];
        if (count(array_intersect($sw, ['the', 'and', 'of', 'for', 'my', 'about', 'with', 'to', 'is', 'in', 'a', 'short', 'please'])) >= 2) {
            $englisch += array_flip($sw);
        }
    }
    return $englisch;
}

/** Steht ein Wort des Rohentwurfs in der neuen Fassung (gleicher Anfang, auch als Teil eines längeren Worts)? */
function fein_wort_da(string $w, array $neu_woerter): bool
{
    // trennbare Verben: „eingeht“ steht als „geht … ein“ da
    if (array_filter(['ein', 'an', 'auf', 'aus', 'vor', 'zu', 'mit', 'nach', 'ab', 'durch', 'dar', 'her', 'hin', 'weg', 'zurück'],
        fn($p) => str_starts_with($w, $p) && mb_strlen($w) - mb_strlen($p) >= 3 && in_array($p, $neu_woerter, true)
            && array_filter($neu_woerter, fn($v) => str_starts_with($v, mb_substr($w, mb_strlen($p), 3))) !== []) !== []) {
        return true;
    }
    foreach ($neu_woerter as $v) {
        if (mb_strlen($v) >= 4 && (str_starts_with($v, mb_substr($w, 0, 4)) || str_contains($v, mb_substr($w, 0, 5)) || fein_stamm($v) === fein_stamm($w))) {
            return true;
        }
    }
    return false;
}

/**
 * Weggefallene Wörter: Jedes längere Wort des Rohentwurfs findet sich wieder (gleicher Anfang, auch als Teil eines
 * längeren Worts). Ausgenommen sind Füllwörter, Slang und die Wörter der festen Sätze, die die KI umformulieren darf.
 */
function feinschliff_maengel_weg(array $roh, string $neu_text, string $idee): array
{
    $alt_text = implode(' ', $roh);
    $englisch = fein_englisch($alt_text);
    $neu_woerter = fein_wortliste($neu_text);
    // Aus FORM, PASST WENN und WOZU (Anforderungen) zählt jedes Wort; aus AUFGABE und HINTERGRUND erst ab zwei Wörtern,
    // dort übersetzt die KI auch Englisches oder Slang.
    $streng = mb_strtolower($roh['form'] . ' ' . $roh['passt_wenn'] . ' ' . $roh['wozu']);
    $weg = [];
    $weg_streng = false;
    // Hauptwörter im HINTERGRUND (Fach, Anlass, Inhalte, nicht am Satzanfang) tragen Inhalt: Wegfall ist hart, auch einzeln
    muster_match_all('/(?:(?<=[\p{L},;:(]\s)|(?<=\p{L}-))\p{Lu}\p{L}+/u', (string)($roh['hintergrund'] ?? ''), $hn);
    $hg_nomen = array_flip(array_map('mb_strtolower', $hn[0]));
    foreach (array_unique(fein_wortliste($alt_text)) as $w) {
        if (mb_strlen($w) < 5 || in_array($w, FEIN_DARF_WEG, true) || muster_match(FEIN_FUELLWORT, $w) || isset($englisch[$w])) {
            continue;
        }
        if (!fein_wort_da($w, $neu_woerter)) {
            $weg[] = $w;
            // Wörter aus FORM, PASST WENN und WOZU und die eigenen Wörter der ersten Eingabe („matura englisch“) müssen bleiben
            $weg_streng = $weg_streng || muster_match('/(?<!\p{L})' . preg_quote($w, '/') . '(?!\p{L})/u', $streng . ' ' . mb_strtolower($idee)) === 1 || isset($hg_nomen[$w]);
        }
    }
    // Namen durch eine Rolle ersetzt („lena huber“ -> „meine Freundin“): bis zu zwei weggefallene Wörter sind dann der Name.
    $rolle = '/' . ROLLE_WORT . '/u';
    if ($weg !== [] && count($weg) <= 2 && muster_match($rolle, mb_strtolower($neu_text)) && !muster_match($rolle, mb_strtolower($alt_text))) {
        $weg = [];
        $weg_streng = false;
    }
    if ($weg_streng) {
        return ['Wörter aus dem Rohentwurf fehlen (' . implode(', ', $weg) . ')'];
    }
    return count($weg) >= 2 ? ['Wörter aus dem Rohentwurf fehlen in AUFGABE oder HINTERGRUND (' . implode(', ', $weg) . ')'] : [];
}

/**
 * PASST WENN für sich: jedes Wort eines Prüfpunkts bleibt dort (sonst ist der Punkt herausgewandert),
 * und es kommen höchstens zwei neue Wörter dazu (sonst ist ein neuer Prüfpunkt entstanden).
 */
function feinschliff_maengel_passt_wenn(array $neu, array $roh): array
{
    if (!is_string($neu['passt_wenn'] ?? null)) {
        return [];
    }
    $m = [];
    $erlaubt_pw = array_flip(array_map('fein_anfang', [...SATZ_ERLAUBT, ...FEIN_ERLAUBT]));
    $pw_neu = fein_wortliste($neu['passt_wenn']);
    $pw_alt = fein_wortliste($roh['passt_wenn']);
    $hat = fn(array $liste, string $w) => (bool)array_filter($liste, fn($v) => mb_strlen($v) >= 4
        && (str_starts_with($v, mb_substr($w, 0, 4)) || str_contains($v, mb_substr($w, 0, 5)) || str_contains($w, mb_substr($v, 0, 5)) || fein_stamm($v) === fein_stamm($w)));
    $raus = array_filter(array_unique($pw_alt), fn($w) => mb_strlen($w) >= 5 && !in_array($w, FEIN_DARF_WEG, true) && !muster_match(FEIN_FUELLWORT, $w) && !$hat($pw_neu, $w));
    // Inhalte aus dem HINTERGRUND dürfen genannt werden („Es kommen nur Tier- und Pflanzenzelle vor“)
    $pw_hg = [...$pw_alt, ...fein_wortliste($roh['hintergrund'])];
    $rein = array_filter(array_unique($pw_neu), fn($w) => mb_strlen($w) >= 5 && !isset($erlaubt_pw[fein_anfang($w)]) && !$hat($pw_hg, $w));
    if ($raus !== []) {
        $m[] = 'PASST WENN: Prüfpunkt fehlt oder ist in einen anderen Teil gewandert (' . implode(', ', $raus) . ')';
    }
    if (count($rein) > 2) {
        $m[] = 'PASST WENN: neuer Prüfpunkt (' . implode(', ', $rein) . ')';
    }
    return $m;
}

/** Wörter der neuen Fassung, die weder der Rohentwurf noch die Person kennt: 'nomen' (groß, nicht am Satzanfang) und 'sonst', je Wort => true. */
function feinschliff_neue_woerter(array $neu, array $roh, string $kontext): array
{
    $woerter = vorschlag_woerter(...);
    $stamm = fein_anfang(...);
    $quelle = [...SATZ_ERLAUBT, ...FEIN_ERLAUBT, ...$woerter($kontext), ...$woerter(implode(' ', $roh))];
    // beide Stammlängen: „formell“ (forme) und „formelles“ (formel) sind dasselbe Wort
    $erlaubt = array_flip([...array_map($stamm, $quelle), ...array_map(fn($w) => mb_substr($w, 0, 5), $quelle)]);
    $neue = [];
    foreach (array_keys(FEIN_FELDER) as $feld) {
        $n = $neu[$feld] ?? null;
        if (!is_string($n)) {
            continue;
        }
        muster_match_all('/(^|[.!?:]\s+|\s)(\p{L}+)/u', trim($n), $wm, PREG_SET_ORDER);
        foreach ($wm as $x) {
            $w = $x[2];
            $k = mb_strtolower($w);
            if (mb_strlen($k) < 4 || isset($erlaubt[$stamm($k)]) || isset($erlaubt[mb_substr($k, 0, 5)]) || isset(ZAHLWOERTER[$k])) {
                continue;
            }
            $nomen = trim($x[1]) === '' && $x[1] !== '' && muster_match('/^\p{Lu}/u', $w); // groß und nicht am Satzanfang
            $neue[$nomen ? 'nomen' : 'sonst'][$k] = true;
        }
    }
    return $neue;
}

/** Neue Nomen sind fast immer neuer Inhalt; neue Tätigkeits- und Eigenschaftswörter oft nur Umformulierung. */
function feinschliff_maengel_neue_woerter(array $neu, array $roh, string $kontext): array
{
    $neue = feinschliff_neue_woerter($neu, $roh, $kontext);
    $kuerzel = array_filter(fein_wortliste($kontext), fn($w) => mb_strlen($w) >= 3);
    foreach (array_keys($neue['nomen'] ?? []) as $w) {
        foreach ($kuerzel as $k) {
            if (str_starts_with($w, $k)) { // „bio“ -> „Biologie“, „geo“ -> „Geografie“
                unset($neue['nomen'][$w]);
                break;
            }
        }
    }
    if (count($neue['nomen'] ?? []) === 0 && count($neue['sonst'] ?? []) <= 6) {
        return [];
    }
    return ['neue Wörter (' . implode(', ', array_keys([...($neue['nomen'] ?? []), ...($neue['sonst'] ?? [])])) . ')'];
}
