<?php
// Vorschläge: Zahlen, die den getippten widersprechen.

declare(strict_types=1);

// Kurzformen einer Einheit direkt nach einer Zahl => ausgeschrieben, damit „10 min“, „10-minütig“, „dreitägig“ und „900€“ dieselbe Sache
// sind wie „10 Minuten“, „3 Tage“ und „900 Euro“
const EINHEIT_KURZ = ['min\\.?|mins|minütig\\p{L}*' => 'Minuten', 'std\\.?|h|stündig\\p{L}*' => 'Stunden', 'sek\\.?|sec|sekündig\\p{L}*' => 'Sekunden',
    'slides?' => 'Folien', 'words?' => 'Wörter', 'seitig\\p{L}*' => 'Seiten', 'tägig\\p{L}*' => 'Tage', 'wöchig\\p{L}*' => 'Wochen',
    'monatig\\p{L}*' => 'Monate', 'zeilig\\p{L}*' => 'Zeilen', 'sätzig\\p{L}*' => 'Sätze', '€|eur' => 'Euro'];

/** Text mit ausgeschriebenen Einheiten nach Zahlen (EINHEIT_KURZ): „präsi 10min“ -> „präsi 10 Minuten“, „€ 900“ -> „900 Euro“. */
function einheit_lang(string $t): string
{
    $t = (string)muster_replace('/(?<![\p{L}\d])(?:€|eur)\s*(\d+(?:[.,]\d+)?)(?![\d\p{L}])/iu', '$1 Euro', $t); // das Zeichen vor der Zahl
    foreach (EINHEIT_KURZ as $kurz => $lang) {
        $t = (string)muster_replace('/(?<![\p{L}\d])(\d+|' . implode('|', array_keys(ZAHLWOERTER)) . ')\s*-?\s*(?:' . $kurz . ')(?!\p{L})/iu', '$1 ' . $lang, $t);
    }
    return $t;
}

/**
 * Widerspricht ein Vorschlag einer Zahl, die die Person schon getippt hat? Ja, wenn er zu einer Sache eine andere Zahl nennt als
 * die Eingaben ($kontext), die zu derselben Sache (gleicher Anfang aus fünf Buchstaben oder ein Buchstabe anders) genau eine Zahl nennen: „10 Aufgaben“ gegen „6 aufgaben“.
 * Ergebnis: „10 aufgaben, getippt 6“ oder ''. Die Bestimmung selbst steht in zahl_widerspruch().
 */
function vorschlag_zahl_widerspruch(string $vorschlag, string $kontext): string
{
    $x = zahl_widerspruch($vorschlag, $kontext);
    return $x === null ? '' : "{$x['zahl']} {$x['sache']}, getippt {$x['getippt']}";
}

/**
 * Die eine Definition, wann zwei Texte zu derselben Sache verschiedene Zahlen nennen (vorschlag_zahl_widerspruch(), eckdaten_ersetzt()):
 * ['zahl' => Zahl in $vorschlag, 'sache' => ihre Sache, 'getippt' => die eine Zahl derselben Sache in $kontext] oder null.
 */
function zahl_widerspruch(string $vorschlag, string $kontext): ?array
{
    [$vorschlag, $kontext] = [einheit_lang($vorschlag), einheit_lang($kontext)];
    $sk = $sv = [];
    zuordnung_zahlen_inhalt($kontext, $kontext, $kontext, $sk);
    zuordnung_zahlen_inhalt($vorschlag, $vorschlag, $vorschlag, $sv);
    // strenger als zuordnung_sache_gleich(): ein Widerspruch streicht einen Vorschlag, kurze Wörter („menü“, „minuten“) sind nie gleich
    $gleich = function (string $a, string $b): bool {
        [$a, $b] = [zuordnung_norm($a), zuordnung_norm($b)];
        return $a === $b || mb_strlen($a) >= 5 && mb_strlen($b) >= 5 && (mb_substr($a, 0, 5) === mb_substr($b, 0, 5) || levenshtein($a, $b) <= 1);
    };
    foreach ($sv as $zv => $sachen_v) {
        foreach ($sachen_v as $s) {
            $getippt = [];
            foreach ($sk as $zk => $sachen_k) {
                foreach ($sachen_k as $x) {
                    if ($gleich($s, $x)) {
                        $getippt[(string)$zk] = true;
                    }
                }
            }
            $zk = (string)array_key_first($getippt);
            // eine Grenze, die zur getippten Zahl passt, ist kein Widerspruch („mindestens drei“ bei 15, „höchstens 20“ bei 15)
            $zahl = '(?:' . preg_quote((string)$zv, '/') . '|' . implode('|', array_keys(ZAHLWOERTER, (int)$zv, true)) . ')(?!\p{L}|\d)';
            $passt = (int)$zv < (int)$zk && muster_match('/(?<!\p{L})(?:' . ZUORDNUNG_GRENZWORT['mindestens'] . ')\s+' . $zahl . '/iu', $vorschlag)
                || (int)$zv > (int)$zk && muster_match('/(?<!\p{L})(?:' . ZUORDNUNG_GRENZWORT['höchstens'] . ')\s+' . $zahl . '/iu', $vorschlag);
            if (count($getippt) === 1 && !isset($getippt[(string)$zv]) && !$passt) {
                return ['zahl' => (string)$zv, 'sache' => $s, 'getippt' => $zk];
            }
        }
    }
    return null;
}

// Fächer, in denen gerechnet wird: nur dort darf ein Vorschlag einen Rechenweg verlangen
const MUSTER_MATHE = 'mathe|rechn|gleichung|bruch|brüch|prozent|geometr|algebra|physik|chemie|formel|rewe|buchung|kalkul|bwl|statistik|stöchiometr|vektor|pythagoras';

/** Was in einem Text gezählt oder gemessen ist: je Zahl das Wort direkt danach, kleingeschrieben und ohne Mehrzahl-Endung („15 Karten“ → „kart“). */
function gezaehlte_sachen(string $t): array
{
    $aus = [];
    $woerter = zahl_woerter(einheit_lang($t));
    foreach ($woerter as $i => $w) {
        if (zahl_wert($w) !== null && isset($woerter[$i + 1]) && zahl_wert($woerter[$i + 1]) === null
            && !muster_match(ZUORDNUNG_ZAHL_BINDE, mb_strtolower($woerter[$i + 1]))) {
            $aus[] = (string)muster_replace('/(?<=\p{L}{3})(?:en|er|e|n)$/u', '', mb_strtolower($woerter[$i + 1]));
        }
    }
    return array_values(array_unique($aus));
}

/** Bezug (antwort, material, lage) eines Satzes, den der Server zu einem Eckdatum setzt (ECKDATEN_ARTEN), oder '' bei getipptem Text. */
function eckdaten_satz_bezug(string $satz): string
{
    foreach (ECKDATEN_ARTEN as $art) {
        foreach ($art['satz'] ?? [] as $bezug => $vorlage) {
            if (str_starts_with(trim($satz), explode('{wert}', $vorlage)[0])) {
                return $bezug;
            }
        }
    }
    return '';
}

/**
 * Sachen, deren Menge die Eckdaten-Zeile für die Antwort nennt: Teilsätze, die nur aus Menge und Sache bestehen („etwa 15 stück“,
 * „max 6 folien“). Sagt ein Teilsatz mehr („das buch hat 200 seiten“), ist offen, was die Zahl misst; dann zählt er nicht.
 * Sätze des Servers zählen nur mit dem Bezug „antwort“. Ein Zeitraum („abgabe in 16 wochen“) zählt immer: Aus ihm folgt die Länge eines Plans.
 */
function eckdaten_sachen_antwort(string $zeile): array
{
    $aus = [];
    foreach ((array)muster_split('/(?<=\.)\s+|[,;]\s*/u', $zeile) as $teil) {
        $sachen = gezaehlte_sachen((string)$teil);
        $rest = array_filter(zahl_woerter(einheit_lang((string)$teil)), fn($w) => zahl_wert($w) === null && !muster_match(FEIN_FUELLWORT, mb_strtolower($w))
            && !muster_match(ZUORDNUNG_ZAHL_BINDE, mb_strtolower($w)) && !muster_match('/^(?:' . implode('|', ZUORDNUNG_GRENZWORT) . ')$/iu', $w));
        $bezug = eckdaten_satz_bezug((string)$teil);
        if ($bezug === 'antwort' || $bezug === '' && count($rest) <= count($sachen)) {
            array_push($aus, ...$sachen);
        } elseif (!muster_match('/(?<!\p{L})(?:pro|je|jeden|jede)(?!\p{L})/iu', (string)$teil)) {
            array_push($aus, ...array_intersect($sachen, ['tag', 'woch', 'monat']));
        }
    }
    return array_values(array_unique($aus));
}

/** Dieselbe gezählte Sache: gleich, oder die eine ist das Grundwort der anderen („karten“, „Lernkarten“), nie ein Zufall am Wortende („Absätze“). */
function gezaehlt_gleich(string $a, string $b): bool
{
    [$kurz, $lang] = mb_strlen($a) <= mb_strlen($b) ? [$a, $b] : [$b, $a];
    return $kurz === $lang || mb_strlen($kurz) >= 4 && mb_strlen($lang) >= mb_strlen($kurz) + 4 && str_ends_with($lang, $kurz);
}

/**
 * Steht die Größe, nach der die Umfang-Vorschläge fragen, schon bei den Eckdaten (Entscheidung fragen)? Ja, wenn dort dieselbe Sache gezählt ist
 * („15 karten“ neben „20 Lernkarten“, „16 wochen“ neben „10 Wochen“) oder eine Stückzahl ohne Sache („15 stück“) neben einer gezählten
 * Sache. $vorlage: die Nachrichten der Person, gelesen wird nur die letzte Zeile ANFRAGE3_ECKDATEN (eckdaten_zeile()). Im Zweifel nein.
 */
function umfang_genannt(array $vorschlaege, string $vorlage): bool
{
    $da = eckdaten_sachen_antwort(eckdaten_zeile($vorlage));
    foreach (gezaehlte_sachen(implode(', ', array_column($vorschlaege, 'knopf'))) as $sache) {
        foreach ($da as $x) {
            if (gezaehlt_gleich($sache, $x) || in_array($x, ['stück', 'stk'], true) && !muster_match('/^(?:wört|wort|seit|minut|stund|tag|woch|monat)$/u', $sache)) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Nennt ein Umfang-Knopf genau eine Menge, die schon in der Idee steht („10 Minuten“ neben „präsentieren 10 min“)? Dann ist die Antwort
 * bekannt. Zahl und Sache müssen gleich sein, sonst misst die Zahl der Idee etwas anderes.
 */
function umfang_in_idee(array $vorschlaege, string $vorlage): bool
{
    $idee = einheit_lang((string)strtok($vorlage, "\n"));
    foreach ($vorschlaege as $v) {
        $knopf = einheit_lang((string)($v['knopf'] ?? ''));
        if (muster_match('/^\s*(\d+)\s+(\p{L}{4,}?)(?:en|er|e|n)?[ .!]*$/u', $knopf, $m) === 1
            && muster_match('/(?<![\d.,\-–])' . $m[1] . '\s*' . preg_quote($m[2], '/') . '(?:en|er|e|n)?(?!\p{L})(?!\s+(?:pro|je|am|jeden)(?!\p{L}))/iu', $idee) === 1) {
            return true;
        }
    }
    return false;
}

/**
 * Unterscheiden sich die Umfang-Knöpfe nur in der Menge („15 Karten“, „20 Karten“)? Fragen sie auch nach der Art („5 Wochen mit
 * Tagesplan“, „5 Wochen mit Wochenplan“), ist die Frage keine Wiederholung. „Weiß ich noch nicht“ zählt nicht mit.
 */
function umfang_nur_menge(array $vorschlaege): bool
{
    $arten = [];
    foreach ($vorschlaege as $v) {
        $knopf = trim((string)($v['knopf'] ?? ''), " .!?");
        if (mb_strtolower($knopf) === mb_strtolower(SATZ_WEISS_NICHT)) {
            continue;
        }
        $rest = array_filter(zahl_woerter(einheit_lang($knopf)), fn($w) => zahl_wert($w) === null && !muster_match(ZUORDNUNG_ZAHL_BINDE, mb_strtolower($w)));
        $arten[implode(' ', array_map(fn($w) => (string)muster_replace('/(?<=\p{L}{3})(?:en|er|e|n)$/u', '', mb_strtolower($w)), $rest))] = true;
    }
    return count($arten) === 1;
}

/**
 * Die Umfang-Frage ohne Doppeltes (Entscheidung fragen): Steht die Menge schon bei den Eckdaten (umfang_genannt()) und fragen die Knöpfe nur nach ihr
 * (umfang_nur_menge()), entfällt sie. Einen Knopf
 * „Weiß ich noch nicht“ setzt die Seite selbst; liefert ihn auch die KI oder liefert sie einen Knopf zweimal, bleibt einer.
 */
function umfang_bereinigen(array $umfang, string $vorlage): array
{
    $vorschlaege = (array)($umfang['vorschlaege'] ?? []);
    if (umfang_nur_menge($vorschlaege) && (umfang_genannt($vorschlaege, $vorlage) || umfang_in_idee($vorschlaege, $vorlage))) {
        return ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false];
    }
    $da = [mb_strtolower(SATZ_WEISS_NICHT) => true];
    $umfang['vorschlaege'] = array_values(array_filter($vorschlaege, function ($v) use (&$da): bool {
        $k = mb_strtolower(trim((string)($v['knopf'] ?? ''), " .!?"));
        $neu = !isset($da[$k]);
        $da[$k] = true;
        return $neu;
    }));
    return $umfang;
}
