<?php
// Eckdaten: Werte prüfen, als Text, Satz und Knopf.

declare(strict_types=1);

/** Eine Zahl, wie die KI oder die Seite sie schreibt („5“, „0,5“, „½“, „1½“), als Wert; null, wenn sie keine gültige Zahl ist. */
function eckdaten_zahl(mixed $z): ?float
{
    if (!is_string($z) || !muster_match('/^(\d{1,5})?(?:[.,](\d{1,2}))?(½)?$/u', $z = trim($z), $t) || $z === '' || ($t[1] ?? '') === '' && ($t[3] ?? '') === '') {
        return null;
    }
    $x = (float)(($t[1] ?? '') === '' ? 0 : $t[1]) + (($t[2] ?? '') === '' ? 0 : (float)('0.' . $t[2])) + (($t[3] ?? '') === '' ? 0 : 0.5);
    return $x > 0 && $x <= ECKDATEN_ZAHL_MAX && !(($t[2] ?? '') !== '' && ($t[3] ?? '') !== '') ? $x : null;
}

/** Ist $e ein gültiger Eckdaten-Wert: {art, zahl, einheit} bei einer Art mit Zahl oder {art, knopf} bei einer Art ohne Zahl? */
function eckdaten_wert_gueltig(mixed $e): bool
{
    if (!is_array($e) || !is_string($e['art'] ?? null) || !isset(ECKDATEN_ARTEN[$e['art']])) {
        return false;
    }
    $art = ECKDATEN_ARTEN[$e['art']];
    // der Bezug ist freiwillig; steht er da, muss er zur Art passen (Entscheidung eckdaten-und-form)
    $n = count($e) - (array_key_exists('bezug', $e) ? 1 : 0);
    if (array_key_exists('bezug', $e) && (!is_string($e['bezug']) || !in_array($e['bezug'], $art['bezug'], true))) {
        return false;
    }
    if (isset($art['knoepfe'])) {
        return $n === 2 && is_string($e['knopf'] ?? null) && isset($art['knoepfe'][$e['knopf']]);
    }
    return $n === 3 && eckdaten_zahl($e['zahl'] ?? null) !== null && is_string($e['einheit'] ?? null)
        && (!empty($art['sache']) ? eckdaten_sache_gueltig($e['einheit']) : array_key_exists($e['einheit'], $art['einheiten']));
}

/** Der Wert als Text: „5 Minuten“, „½ Seite“, „1 Woche“, „allein“; mit $dativ „3 Tagen“. Setzt einen gültigen Wert voraus (eckdaten_wert_gueltig()). */
function eckdaten_wert_text(array $e, bool $dativ = false): string
{
    if (isset($e['knopf'])) {
        return $e['knopf'];
    }
    if (!empty(ECKDATEN_ARTEN[$e['art']]['sache'])) {
        return trim($e['zahl']) . ' ' . trim($e['einheit']); // das Hauptwort der Frage, in der Form, die die KI zur Zahl gewählt hat
    }
    // Einzahl nur bei „1“ und „½“ („1 Seite“, „½ Seite“); Dezimalzahlen und alles über 1 in der Mehrzahl („0,5 Seiten“, „1½ Seiten“)
    $formen = ECKDATEN_EINHEITEN[$e['einheit']];
    return trim($e['zahl']) . ' ' . (in_array(trim($e['zahl']), ['1', '½'], true) ? $formen[0] : ($dativ ? $formen[2] ?? $formen[1] : $formen[1]));
}

/** Der Satz im Prompt zu einem Wert (ECKDATEN_ARTEN); null, wenn der Wert nicht gültig ist. */
function eckdaten_satz(mixed $e): ?string
{
    if (!eckdaten_wert_gueltig($e)) {
        return null;
    }
    $art = ECKDATEN_ARTEN[$e['art']];
    if (isset($art['knoepfe'])) {
        return $art['knoepfe'][$e['knopf']];
    }
    return str_replace('{wert}', eckdaten_wert_text($e, !empty($art['dativ'])), $art['satz'][eckdaten_bezug($e['art'], $e['bezug'] ?? '')]);
}

/**
 * Die Maßeinheiten (Zeit, Länge, Geld): jede Kennung aus ECKDATEN_EINHEITEN, mit der eine Art aus ECKDATEN_ARTEN misst. Die übrigen
 * Kennungen (Aufgabe, Folie, Beispiel …) zählen Sachen. Eine Stelle für Grenzen (grenz_treffer()) und Takte (zuordnung_verteilt()).
 */
function eckdaten_masseinheiten(): array
{
    return array_values(array_unique(array_merge(...array_map(fn($a) => array_keys($a['einheiten'] ?? []), array_values(ECKDATEN_ARTEN)))));
}

/**
 * Die Kennung einer Einheit aus ECKDATEN_EINHEITEN zu einer ihrer Formen, wie die KI sie schreibt: die Kennung selbst oder eine Form
 * der Liste (Einzahl, Mehrzahl, Dativ), ohne Groß- und Kleinschreibung, nur genau so („Minuten“ und „minute“ sind „minute“, „Tagen“ ist
 * „tag“). Kein Raten nach dem Wortanfang (das tut nur eckdaten_einheit_von() für Getipptes); sonst null. Werte aus Anfrage 1 gehen
 * über diese eine Stelle, bevor sie geprüft werden (eckdaten_knoepfe()).
 */
function eckdaten_kennung(string $einheit): ?string
{
    $k = mb_strtolower(trim($einheit));
    foreach (ECKDATEN_EINHEITEN as $kennung => $formen) {
        if ($k === $kennung || in_array($k, array_map('mb_strtolower', $formen), true)) {
            return $kennung;
        }
    }
    return null;
}

/** Die Einheiten der Art, die im Wortlaut der Frage stehen, als Kennungen (eckdaten_kennung()). */
function eckdaten_einheiten_in_frage(array $art, string $frage): array
{
    // Frage, Sache und Wert in derselben Einheit: Nennt die Frage eine Einheit der Art („Wie viele Wörter …?“), misst jeder Wert in ihr
    // oder in einer, die sich in sie umrechnen lässt (Tage und Wochen), nie in einer anderen (Seiten auf eine Frage nach Wörtern)
    return array_values(array_filter(array_unique(array_map('eckdaten_kennung', muster_split('/[^\p{L}]+/u', $frage) ?: [])),
        fn($k) => $k !== null && array_key_exists($k, $art['einheiten'])));
}

/**
 * Die Knöpfe einer Eckdaten-Frage, wie die Seite sie zeigt: je gross (Zahl oder Knopftext), klein (Einheit oder Sache, sonst leer), wert (für den Bau, mit
 * dem Bezug der Frage), satz (für Anfrage 3; im Prompt setzt ihn der Server neu) und warten (kurze Form für die Wartekarte, sonst leer). Bei einer Art
 * mit Zahl nur, wenn die Werte die Prüfung bestehen: ECKDATEN_WERTE Werte, Einheit aus der Liste der Art oder (Art mit sache, Entscheidung eckdaten-und-form) ein
 * Hauptwort, das im Wortlaut der Frage steht (eckdaten_sache_in_frage()); eine Einheit in einer ihrer Formen gilt als ihre Kennung (eckdaten_kennung()), verschieden, nach Umrechnung streng steigend; nicht umrechenbare
 * Einheiten und Sachen nur einheitlich; nennt die Frage eine Einheit der Art, misst jeder Wert in ihr oder in einer umrechenbaren (Frage, Sache
 * und Wert in derselben Einheit). Sonst [] (die Frage entfällt).
 */
function eckdaten_knoepfe(string $art_name, mixed $werte, string $frage = '', string $bezug = ''): array
{
    $art = ECKDATEN_ARTEN[$art_name] ?? null;
    if ($art === null) {
        return [];
    }
    $bezug = eckdaten_bezug($art_name, $bezug);
    if (isset($art['knoepfe'])) {
        return array_map(fn($k) => ['gross' => $k, 'klein' => '', 'wert' => ['art' => $art_name, 'knopf' => $k, 'bezug' => $bezug], 'satz' => $art['knoepfe'][$k], 'warten' => ''], array_keys($art['knoepfe']));
    }
    if (!is_array($werte) || !array_is_list($werte) || count($werte) < ECKDATEN_WERTE[0] || count($werte) > ECKDATEN_WERTE[1]) {
        return [];
    }
    $aus = [];
    $vorher = null;
    $erste = null;
    $einheiten = [];
    $sache = !empty($art['sache']);
    $in_frage = $sache ? [] : eckdaten_einheiten_in_frage($art, $frage);
    foreach ($werte as $v) {
        $einheit = is_string($v['einheit'] ?? null) ? trim($v['einheit']) : null;
        $e = is_array($v) ? ['art' => $art_name, 'zahl' => is_string($v['zahl'] ?? null) ? trim($v['zahl']) : null,
            'einheit' => $sache || $einheit === null ? $einheit : (eckdaten_kennung($einheit) ?? $einheit), 'bezug' => $bezug] : null;
        if ($e === null || !eckdaten_wert_gueltig($e) || $sache && !eckdaten_sache_in_frage($e['einheit'], $frage)) {
            return []; // das Gezählte muss die Sache der Frage sein, nicht eine Einheit, die sie umbenennt
        }
        // dieselbe Sache in Einzahl und Mehrzahl („1 Folie“, „3 Folien“) zählt als eine (eckdaten_sache_gleich())
        $erste ??= $e['einheit'];
        $einheiten[$sache ? (eckdaten_sache_gleich($e['einheit'], $erste) ? $erste : $e['einheit']) : $e['einheit']] = true;
        $faktor = $sache ? null : $art['einheiten'][$e['einheit']];
        if ($in_frage !== [] && !in_array($e['einheit'], $in_frage, true)
            && ($faktor === null || array_filter($in_frage, fn($k) => $art['einheiten'][$k] !== null) === [])) {
            return []; // die Frage misst in einer anderen Einheit als der Wert
        }
        if (count($einheiten) > 1 && ($sache || in_array(null, array_intersect_key($art['einheiten'], $einheiten), true))) {
            return []; // gemischte Einheiten, die sich nicht umrechnen lassen
        }
        $wert = eckdaten_zahl($e['zahl']) * ($faktor ?? 1);
        if ($vorher !== null && $wert <= $vorher) {
            return []; // nicht streng steigend, damit auch nicht verschieden
        }
        $vorher = $wert;
        $text = eckdaten_wert_text($e);
        $aus[] = ['gross' => $e['zahl'], 'klein' => mb_substr($text, mb_strlen($e['zahl']) + 1), 'wert' => $e,
            'satz' => eckdaten_satz($e), 'warten' => str_replace('{wert}', $text, $art['warten'])];
    }
    return $aus;
}
