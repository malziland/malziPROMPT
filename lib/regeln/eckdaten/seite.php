<?php
// Eckdaten: Seite, Lücke und Fakten für die Anfragen.

declare(strict_types=1);

/**
 * Die Eckdaten-Seite zu einer AUFGABE (Feld eckdaten aus Anfrage 1 oder Anfrage 2), so wie die Seite sie zeigt (Entscheidungen ablauf, eckdaten-und-form):
 * titel und betont (bei zwei Fragen ECKDATEN_UEBERSCHRIFT, bei einer die Frage selbst), warum, fragen (je art, frage, bezug, knoepfe),
 * frei (die Frage für das Freifeld, wenn keine Reihe die Prüfung besteht, sonst leer), frei_art und frei_bezug (Art und Bezug dieser
 * Frage, für getippte Werte, eckdaten_getippt()), weitere (neben jeder gezielten Frage die offene nach weiteren Zahlen und Terminen,
 * ECKDATEN_FRAGE_WEITERE, Entscheidung fragen; sonst leer). Doppelte Arten zählen einmal; was so wegfällt, meldet eckdaten_verworfen() als Mangel. Die Seite entfällt nie ganz (N4): Ohne gültige Frage
 * steht die feste Frage nach Zahlen (ECKDATEN_FRAGE_OFFEN) mit dem Freifeld da, ohne Art.
 */
function eckdaten_seite(mixed $roh): array
{
    $fragen = is_array($roh) && is_array($roh['fragen'] ?? null) && array_is_list($roh['fragen']) ? $roh['fragen'] : [];
    [$gut, $frei, $frei_art, $frei_bezug, $arten] = [[], '', '', '', []];
    foreach (array_slice($fragen, 0, ECKDATEN_FRAGEN_MAX) as $f) {
        $frage = is_array($f) && is_string($f['frage'] ?? null) ? trim($f['frage']) : '';
        $art = is_array($f) && is_string($f['art'] ?? null) ? $f['art'] : '';
        if ($frage === '' || !isset(ECKDATEN_ARTEN[$art]) || isset($arten[$art]) || mb_strlen($frage) > DEUTEN_MAX_TEXT) {
            continue;
        }
        $arten[$art] = true;
        $bezug = eckdaten_bezug($art, $f['bezug'] ?? '');
        $knoepfe = eckdaten_knoepfe($art, $f['werte'] ?? null, $frage, $bezug);
        if ($knoepfe === []) {
            [$frei, $frei_art, $frei_bezug] = $frei === '' ? [$frage, $art, $bezug] : [$frei, $frei_art, $frei_bezug];
            continue;
        }
        $gut[] = ['art' => $art, 'frage' => $frage, 'bezug' => $bezug, 'knoepfe' => $knoepfe];
    }
    $warum = is_array($roh) && is_string($roh['warum'] ?? null) ? trim($roh['warum']) : '';
    if ($gut === [] && $frei === '') {
        return ['titel' => ECKDATEN_FRAGE_OFFEN, 'betont' => ECKDATEN_FRAGE_OFFEN_BETONT, 'warum' => ECKDATEN_WARUM_OFFEN, 'fragen' => [],
            'frei' => ECKDATEN_FRAGE_OFFEN, 'frei_art' => '', 'frei_bezug' => '', 'weitere' => ''];
    }
    $zwei = count($gut) === 2;
    return ['titel' => $zwei ? ECKDATEN_UEBERSCHRIFT : ($gut[0]['frage'] ?? $frei), 'betont' => $zwei ? ECKDATEN_UEBERSCHRIFT_BETONT : '',
        'warum' => $warum, 'fragen' => $gut, 'frei' => $gut === [] ? $frei : '', 'frei_art' => $gut === [] ? $frei_art : '', 'frei_bezug' => $gut === [] ? $frei_bezug : '',
        'weitere' => ECKDATEN_FRAGE_WEITERE];
}

/**
 * Die Lücke eines AUFGABE-Vorschlags (Pflicht-Stichwort, Entscheidung ablauf), so wie die Seite sie zeigt: frage, betont, warum, beispiele (nur
 * Texte, höchstens LUECKE_BEISPIELE). Null, wenn es keine Frage gibt; betont gilt nur, wenn es in der Frage vorkommt.
 */
function luecke_seite(mixed $roh): ?array
{
    $frage = is_array($roh) && is_string($roh['frage'] ?? null) ? trim($roh['frage']) : '';
    if ($frage === '' || mb_strlen($frage) > DEUTEN_MAX_TEXT) {
        return null;
    }
    $betont = is_string($roh['betont'] ?? null) && $roh['betont'] !== '' && str_contains($frage, $roh['betont']) ? $roh['betont'] : '';
    $beispiele = array_values(array_unique(array_filter(array_map(fn($b) => is_string($b) ? trim($b) : '', is_array($roh['beispiele'] ?? null) ? $roh['beispiele'] : []),
        fn($b) => $b !== '' && mb_strlen($b) <= DEUTEN_MAX_TEXT && !code_rest($b))));
    return ['frage' => $frage, 'betont' => $betont, 'warum' => is_string($roh['warum'] ?? null) ? trim($roh['warum']) : '',
        'beispiele' => array_slice($beispiele, 0, LUECKE_BEISPIELE)];
}

/**
 * Anfrage 1 für die Seite (Entscheidung ablauf): je AUFGABE-Vorschlag die Lücke (luecke_seite()) und die Eckdaten-Seite (eckdaten_seite()) in
 * der Form, die die Seite zeigt; die Rohwerte der KI fallen weg. So steht beides im Verlauf und unter dem Siegel.
 */
function aufgabe_fakten(array $a): array
{
    foreach ($a['aufgabe']['vorschlaege'] ?? [] as $i => $v) {
        $a['aufgabe']['vorschlaege'][$i]['luecke'] = luecke_seite($v['luecke'] ?? null);
        $a['aufgabe']['vorschlaege'][$i]['eckdaten'] = eckdaten_seite($v['eckdaten'] ?? null);
    }
    return $a;
}

/**
 * Anfrage 2 mit Fakten zur selbst geschriebenen AUFGABE (Entscheidung ablauf): Lücke und Eckdaten in derselben Form wie bei einem
 * AUFGABE-Vorschlag (luecke_seite(), eckdaten_seite()), mit derselben Prüfung. Ohne diese Felder unverändert.
 */
function anfrage2_fakten(array $a): array
{
    if (array_key_exists('luecke', $a) || array_key_exists('eckdaten', $a)) {
        $a['luecke'] = luecke_seite($a['luecke'] ?? null);
        $a['eckdaten'] = eckdaten_seite($a['eckdaten'] ?? null);
    }
    return $a;
}

/**
 * Die Sätze aller Eckdaten-Werte (eckdaten_werte()), wie der Server sie formulieren würde: für die Zuordnung Eingabe
 * (zuordnung_eingaben()), für die Prüfungen der Maßstab der Zahlen (zuordnung_eckdaten_widerspruch()). Wo sie im Prompt stehen, legt
 * eckdaten_einsetzen() fest. Der getippte Text ist keiner davon (eckdaten_eigen_rest()).
 */
function eckdaten_saetze(array $w): array
{
    return array_values(array_map('eckdaten_satz', eckdaten_werte($w)));
}

/** Die Eckdaten-Sätze der Werte ohne Zahl (Knöpfe wie „allein“): Sie setzt der Server immer selbst, die Zuordnung wiederholt sie nicht. */
function eckdaten_feste_saetze(array $w): array
{
    return array_values(array_map('eckdaten_satz', array_filter(eckdaten_werte($w), fn($e) => isset($e['knopf']))));
}
