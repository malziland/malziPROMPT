<?php
// Getipptes kommt an: Wörter vergleichen.

declare(strict_types=1);

/**
 * Die Wörter eines Teilsatzes, die eine Angabe tragen: Zahlen (auch Zahlwörter), Wörter ab vier Buchstaben ohne Füllwörter
 * (satz_inhaltswoerter(), GETIPPT_LEERWORT, FEIN_FUELLWORT, Gesprächswörter) und Kürzel (wort_selten(), kuerzel_klein(), kuerzel_vokal()).
 * Kein Wort ist eine Buchstabenfolge ab fünf Zeichen ohne Selbstlaut (Tastatursalat: „sdkfjsdf“).
 */
function getippt_inhaltswoerter(string $teil): array
{
    $aus = [];
    $klein = mb_strtolower($teil);
    $gross = muster_match_all('/\p{Lu}/u', $teil) > muster_match_all('/\p{Ll}/u', $teil);
    muster_match_all('/\d+(?:[.,]\d+)?|\p{L}+/u', $teil, $x);
    foreach ($x[0] as $wort) {
        $k = mb_strtolower($wort);
        // PASST_LEERWORT lässt nach „ein“, „kein“, „mach“ alles offen; ein längeres Wort ist dort Inhalt („einkaufsliste“)
        $leer = muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $k) || muster_match(GETIPPT_LEERWORT, $k)
            || muster_match(PASST_LEERWORT, $k) && !(mb_strlen($k) > 6 && muster_match('/^(?:ein|kein|mach)/u', $k));
        if (zahl_wert($k) !== null) {
            $aus[] = $k;
        } elseif (mb_strlen($k) >= 5 && !muster_match('/[aeiouäöüy]/u', $k)) {
            continue;
        } elseif (mb_strlen($k) >= 4) {
            if (!$leer && satz_inhaltswoerter($k) !== [] && !muster_match(FEIN_FUELLWORT, $k) && !muster_match(GETIPPT_KEIN_INHALT, $k)) {
                $aus[] = $k;
            }
        } elseif (mb_strlen($k) >= 2 && !$leer && (wort_selten($wort, $gross) || kuerzel_klein($k) || kuerzel_vokal($k, $klein))) {
            $aus[] = $k;
        }
    }
    return array_values(array_unique($aus));
}

/**
 * Ein Wort ohne Endung der Beugung (zuordnung_norm()): die längste Endung, nach der mindestens vier Buchstaben bleiben („übungen“ ->
 * „übung“, nicht „üb“; „lernen“ -> „lern“, „monate“ -> „monat“). Bleibt nach keiner Endung genug, ist das Wort sein eigener Stamm.
 */
function getippt_stamm(string $n): string
{
    foreach (['ungen', 'ung', 'ten', 'est', 'en', 'em', 'er', 'es', 'et', 'te', 'st', 'e', 'n', 's', 't'] as $endung) {
        if (str_ends_with($n, $endung) && mb_strlen($n) - mb_strlen($endung) >= 4) {
            return mb_substr($n, 0, mb_strlen($n) - mb_strlen($endung));
        }
    }
    return $n;
}

/**
 * Ist das getippte Wort $n (zuordnung_norm()) dasselbe wie das Wort $q des Prompts? Gleich, gebeugt („koch“ – „koche“, „gast“ – „gäste“,
 * „krank“ – „krankheit“, „üben“ – „übe“), mit gleichem Stamm („lernen“ – „lernzeit“, „übungen“ – „übungsblatt“), als Teil einer
 * Zusammensetzung („buffet“ in „schulbuffet“, „plan“ am Ende von „lernplan“), als getippte Kurzform („präsi“) oder mit einem Tippfehler
 * (ein Buchstabe, ab neun Buchstaben zwei, oder zwei vertauschte Nachbarn).
 */
function getippt_gleich(string $n, string $q): bool
{
    // gleich bis auf die Endung der Beugung („üben“ – „übe“, „koch“ – „koche“)
    $grund = fn(string $x) => (string)muster_replace('/(?:en|n|e|st|t)$/u', '', $x);
    if ($n === $q || mb_strlen($grund($n)) >= 2 && $grund($n) === $grund($q)) {
        return true;
    }
    $ln = mb_strlen($n);
    $lq = mb_strlen($q);
    [$kurz, $lang] = $ln <= $lq ? [$n, $q] : [$q, $n];
    if (mb_strlen($kurz) >= 4 && str_starts_with($lang, $kurz) && (mb_strlen($lang) - mb_strlen($kurz) <= 4 || mb_strlen($kurz) >= 6)) {
        return true;
    }
    // getippte Kurzform: der Anfang des Worts ab fünf Buchstaben („franz“ – „französisch“) oder ab vier mit „i“ oder „o“ dahinter
    // („präsi“ – „präsentation“)
    if ($ln >= 5 && $ln < $lq && (str_starts_with($q, $n) || muster_match('/[io]$/u', $n) && str_starts_with($q, mb_substr($n, 0, -1)))) {
        return true;
    }
    // Buchstabendreher ab vier Buchstaben („txet“ – „text“, „folein“ – „folien“)
    if ($ln === $lq && $ln >= 4) {
        $a = mb_str_split($n);
        $b = mb_str_split($q);
        $diff = array_keys(array_diff_assoc($a, $b));
        if (count($diff) === 2 && $diff[1] === $diff[0] + 1 && $a[$diff[0]] === $b[$diff[1]] && $a[$diff[1]] === $b[$diff[0]]) {
            return true;
        }
    }
    $st = getippt_stamm($n);
    if (mb_strlen($st) >= 4 && str_starts_with($q, $st)) {
        return true;
    }
    // Teil einer Zusammensetzung: irgendwo ab fünf Buchstaben, am Wortende ab vier („plan“ in „lernplan“, „woche“ in „sportwoche“)
    if ($ln >= 5 && str_contains($q, $n) || $ln >= 4 && $lq > $ln && (str_ends_with($q, $n) || str_ends_with($grund($q), $grund($n)) && mb_strlen($grund($n)) >= 4)) {
        return true;
    }
    return $ln >= 5 && $lq >= 5 && levenshtein($n, $q) <= ($ln >= 9 ? 2 : 1);
}

/**
 * Steht ein getipptes Inhaltswort (getippt_inhaltswoerter()) im Prompt? $p: 'roh' (Prompt ohne feste Sätze), 'klein', 'woerter'
 * (zuordnung_norm(), einmal), 'ganz' (die Wörter klein, als Schlüssel), 'zahlen' (zuordnung_zahlen_da()), 'eingaben' (alles Getippte,
 * klein). Zahlen als Zahl, Kürzel auch ausgeschrieben (kuerzel_klein_da()), Wörter nach getippt_gleich(), dazu eine getippte
 * Zusammensetzung aus Wörtern des Prompts („hotelküche“: „Küche eines Hotels“) und ein trennbares Verb („vorbereiten“: „bereite … vor“).
 */
function getippt_wort_da(string $k, array $p): bool
{
    if (($z = zahl_wert($k)) !== null) {
        return in_array($z, $p['zahlen'], true) || in_array(strtr($z, ',', '.'), $p['zahlen'], true) || in_array(strtr($z, '.', ','), $p['zahlen'], true);
    }
    $n = zuordnung_norm($k);
    $da = function (string $x) use ($p): bool {
        foreach ($p['woerter'] as $q) {
            if (getippt_gleich($x, $q)) {
                return true;
            }
        }
        return false;
    };
    if (mb_strlen($k) <= 3) {
        return isset($p['ganz'][$k]) || kuerzel_klein_da($k, $p['klein'], $p['eingaben'], muster_match('/[aeiouäöüy]/u', $k) === 1, $p['roh']);
    }
    if ($da($n)) {
        return true;
    }
    // Zusammensetzung: der Anfang beginnt ein Wort des Prompts, der Rest (ohne Fugenlaut) steht da
    for ($i = 3; $i <= mb_strlen($n) - 4; $i++) {
        $a = mb_substr($n, 0, $i);
        $b = mb_substr($n, $i);
        $anfang = array_filter($p['woerter'], fn($q) => str_starts_with($q, $a)) !== [];
        if ($anfang && ($da($b) || mb_strlen($b) >= 6 && $da((string)muster_replace('/^(?:es|s|n)/u', '', $b)))) {
            return true;
        }
    }
    // trennbares Verb: der Vorsatz steht als eigenes Wort im Prompt, der Rest als Wort
    if (muster_match('/^(vor|an|auf|aus|ab|ein|mit|nach|zu|zuruck|weg|her|hin|durch|fest|los|bei|um|wieder|zusammen|dar)(?:zu|ge)?(\p{L}{4,})$/u', $n, $m)
        && isset($p['ganz'][$m[1]]) && $da($m[2])) {
        return true;
    }
    return false;
}

/**
 * Die Größe, die eine Maßeinheit misst: alle Kennungen einer Art aus ECKDATEN_ARTEN (Minuten und Stunden; Tage, Wochen und Monate;
 * Wörter, Sätze, Absätze, Zeilen und Seiten einer Textlänge; Euro), sonst die Kennung allein. „10 min“ Redezeit und „in 10 Tagen“ sind
 * zwei Größen, „2 seiten“ und „500 wörter“ eine.
 */
function getippt_groesse(string $kennung): string
{
    foreach (ECKDATEN_ARTEN as $art) {
        $e = (array)($art['einheiten'] ?? []);
        if (array_key_exists($kennung, $e)) {
            $k = array_keys($e);
            sort($k);
            return implode('|', $k);
        }
    }
    return $kennung;
}
