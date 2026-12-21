<?php
// Gemeinsame Begriffe: Zahl, Einheit und Spanne.

declare(strict_types=1);

/**
 * Beschreibt eine Verneinung der Eingaben ($g aus grenz_treffer()) die Person, und steht ihre Sache im Prompt nur in der Lage? Dann
 * sagt die Lage sie anders (positiv umformuliert), statt sie zu verlieren (Entscheidung eckdaten-und-form). Über die Person heißt wie in
 * grenze_teil_gedeckt(): ihr Satz hat ein PERSON_WORT. Anders gesagt heißt: mit einem neuen Wort; ohne neues Wort ist sie gedreht und bleibt
 * hart. Eine Verneinung über die Antwort („ohne Lösungen“) steht in FORM oder PASST WENN
 * und bleibt hart („umgangen“, „weggefallen“).
 */
function zuordnung_verneinung_person(array $g, array $z): bool
{
    if ($g['art'] !== 'nicht/kein/ohne' || $g['sache'] === '' || muster_match('/^\d/u', $g['sache']) || !muster_match(PERSON_WORT, $g['satz'])) {
        return false;
    }
    $ausser_lage = implode("\n", [$z['aufgabe'], $z['wozu'], $z['form'], ...$z['stoff'], ...$z['passt_wenn']]);
    if (!zuordnung_sache_im_text($g['sache'], $z['lage']) || zuordnung_sache_im_text($g['sache'], $ausser_lage)) {
        return false;
    }
    // anders gesagt heißt mit einem neuen Wort gesagt: Jeder Satz der Lage mit der Sache hat ein Inhaltswort, das im Satz der Eingabe
    // nicht steht („unsicher“ für „kann nicht“). Derselbe Satz ohne Verneinung („Ich verstehe das Kürzen.“) ist gedreht, nicht anders gesagt.
    $klein = mb_strtolower($g['satz']);
    $mit_sache = array_filter(text_saetze($z['lage']), fn($s) => zuordnung_sache_im_text($g['sache'], $s));
    return $mit_sache !== [] && array_filter($mit_sache, fn($s) => array_filter(satz_inhaltswoerter($s), fn($v) => !inhaltswort_da($v, $klein)) === []) === [];
}

/** Ein Text ohne Gesprächsreste (zuordnung_ohne_reste(), dazu GESPRAECHSREST): was nie Lage, Prüfpunkt oder Inhalt ist. */
function zuordnung_ohne_gespraech(string $t): string
{
    return (string)muster_replace('/' . GESPRAECHSREST . '/iu', ' ', zuordnung_ohne_reste($t));
}

/**
 * Zahlen und Wörter eines Textes, klein, in ihrer Reihenfolge: die eine Zerlegung für zuordnung_zahlen(), zuordnung_zahlen_folge()
 * und zuordnung_zahlen_inhalt(). Eine Ziffernfolge zählt ganz, auch mit Buchstaben dahinter („1970er“: „1970“, „er“); ein Wort, das
 * mit einem Buchstaben beginnt, behält seine Ziffern („mp3“, „co2“).
 */
function zahl_woerter(string $t): array
{
    muster_match_all('/\d+(?:[.,]\d+)?|\p{L}[\p{L}\d]*/u', mb_strtolower($t), $z);
    return $z[0];
}

/** Zahlen eines Textes als Menge: Ziffern und Zahlwörter wie Ziffern („zehn“ = „10“); „eine/einen/einer“ zählt nicht. */
function zuordnung_zahlen(string $t): array
{
    $aus = array_values(array_unique(array_filter(array_map('zahl_wert', zahl_woerter($t)), fn($z) => $z !== null)));
    sort($aus);
    return $aus;
}

// Zahlwort als Anfang einer Zusammensetzung („zweitägig“, „dreiteilig“, „Vierergruppe“, „fünfmal“): Die Zahl steht da. Nur mit
// einem Wortteil, der eine Menge, Dauer oder Teilung bildet, damit „Achtung“ oder „Elfen“ nie als Zahl zählen.
const ZUORDNUNG_ZAHL_ZUSAMMEN = '/(?<![\p{L}\d])(zwei|drei|vier|fünf|sechs|sieben|acht|neun|zehn|elf|zwölf|zwanzig)(?:er|fach|mal|malig|tägig|wöchig|wöchentlich|stündig|minütig|seitig|teilig|jährig|monatig|zeilig|stufig|spaltig|sätzig|gliedrig|sprachig|stimmig|köpfig|eckig|farbig|gängig|bändig|zimmer)\p{L}*/u';

/**
 * Die Zahlen, die in einem Text dastehen, auch als Anfang einer Zusammensetzung (ZUORDNUNG_ZAHL_ZUSAMMEN), als Ordnungswort und
 * „beide“ als 2. Nur zum Nachsehen, ob eine Zahl noch da ist; als neue Zahl zählt keine dieser Schreibweisen (zuordnung_zahlen()).
 */
function zuordnung_zahlen_da(string $t): array
{
    muster_match_all(ZUORDNUNG_ZAHL_ZUSAMMEN, mb_strtolower($t), $x);
    muster_match_all('/(?<![\p{L}\d])(' . implode('|', array_keys(ORDNUNGSWOERTER)) . ')(?:e|en|er|es|em)(?!\p{L})/u', mb_strtolower($t), $o);
    $beide = muster_match('/(?<!\p{L})beide[nmrs]?(?!\p{L})/iu', $t) ? ['2'] : []; // „beide Listen“ = „2 Listen“
    $aus = array_values(array_unique([...zuordnung_zahlen($t), ...array_map(fn($w) => (string)ZAHLWOERTER[$w], $x[1]),
        ...array_map(fn($w) => (string)ORDNUNGSWOERTER[$w], $o[1]), ...$beide]));
    sort($aus);
    return $aus;
}

/**
 * Die Einheit eines Worts: die Kennung aus ECKDATEN_EINHEITEN, wenn das Wort eine ihrer Formen ist, auch gebeugt („wörtern“, „tages“);
 * nie der Anfang einer Zusammensetzung („folienplan“, „tagesplan“). $kopf: sonst auch als letztes Glied einer Zusammensetzung, das ihre
 * Bedeutung trägt („lückensätze“ sind Sätze). Das ganze Wort geht vor seinem letzten Glied („absätze“ sind Absätze, nicht Sätze), und
 * unter den letzten Gliedern das längste („lückenabsätze“ sind Absätze). Sonst null.
 */
function zahl_einheit_wort(string $wort, bool $kopf = false): ?string
{
    $wort = mb_strtolower($wort);
    $treffer = null;
    $laenge = 0;
    foreach ([true, false] as $ganz) {
        if (!$ganz && !$kopf) {
            break;
        }
        foreach (ECKDATEN_EINHEITEN as $kennung => $formen) {
            foreach ($formen as $f) {
                $f = mb_strtolower($f);
                if (mb_strlen($f) > $laenge && muster_match('/' . ($ganz ? '^' : '') . preg_quote($f, '/') . '(?:n|en|s|es)?$/u', $wort) === 1) {
                    [$treffer, $laenge] = [$kennung, mb_strlen($f)];
                }
            }
        }
        if ($treffer !== null) {
            return $treffer;
        }
    }
    return null;
}

/**
 * Mit welchen Einheiten (zahl_einheit_wort()) die Zahlen eines Textes stehen: Zahl (Komma als Punkt) => Kennungen. Kurzformen schreibt
 * einheit_lang() vorher aus („10 min“ = „10 Minuten“, „900€“ = „900 Euro“). Die Einheit steht direkt nach der Zahl, bei einer Spanne
 * nach ihrer letzten Zahl („5-7 min“, „5 bis 7 Minuten“: beide Zahlen in Minuten). Eine Spanne sind zwei Zahlen nur mit einem Bindewort
 * (ZUORDNUNG_ZAHL_BINDE) oder einem Binde- oder Gedankenstrich dazwischen; zwei Zahlen nur mit Leerzeichen oder Punkt dazwischen sind
 * zwei Angaben („Klasse 3 10 min“, „am 15.3. 10 min“). Ein Datum (Ziffern mit Punkt dazwischen und dahinter: „15.3.“) ist keine Menge.
 * $nah (für den Prompt, damit eine anders gestellte Einheit nie als verloren gilt): bis zu drei Wörter dazwischen im selben Satzteil,
 * nie über die nächste Zahl hinweg („10 kurze Minuten“), die Einheit auch als letztes Glied einer Zusammensetzung („20 Lückensätze“),
 * und ein unbestimmter Artikel vor einer Einheit ist die 1 („eine Stunde“).
 */
function zahl_einheiten(string $t, bool $nah = false): array
{
    $aus = [];
    foreach (array_merge([], ...array_map('text_satzteile', text_saetze(einheit_lang($t)))) as $teil) {
        // wie zahl_woerter(), mit der Stelle jedes Worts; eine Ordnungszahl ist keine Menge
        $teil = mb_strtolower((string)muster_replace('/' . ZAHL_ORDNUNG . '/u', ' ', $teil));
        muster_match_all('/\d+(?:[.,]\d+)?|\p{L}[\p{L}\d]*/u', $teil, $x, PREG_OFFSET_CAPTURE);
        $tok = array_column($x[0], 0);
        $bis = fn(int $i) => $x[0][$i][1] + strlen($tok[$i]); // Ende des Worts $i im Satzteil
        $datum = fn(int $i) => muster_match('/^\d+\.\d+$/u', $tok[$i]) === 1 && substr($teil, $bis($i), 1) === '.';
        $zahl = fn(int $i) => isset($tok[$i]) && zahl_wert($tok[$i]) !== null && !$datum($i);
        $strich = fn(int $i) => muster_match('/^\s*[-‐‑–—]\s*$/u', substr($teil, $bis($i), $x[0][$i + 1][1] - $bis($i))) === 1;
        foreach (array_keys($tok) as $i) {
            $wert = $zahl($i) ? (string)zahl_wert($tok[$i]) : ($nah && muster_match('/^ein(?:e|er|en|em|es)?$/u', $tok[$i]) ? '1' : null);
            if ($wert === null) {
                continue;
            }
            $j = $i;
            while ($zahl($j + 1) && $strich($j) || isset($tok[$j + 1]) && $zahl($j + 2) && muster_match(ZUORDNUNG_ZAHL_BINDE, $tok[$j + 1])) {
                $j += $zahl($j + 1) ? 1 : 2; // die übrigen Zahlen einer Spanne
            }
            for ($k = $j + 1; $k <= $j + 1 + ($nah ? 3 : 0) && isset($tok[$k]) && !$zahl($k); $k++) {
                if (($e = zahl_einheit_wort($tok[$k], $nah)) !== null) {
                    $aus[strtr($wert, ',', '.')][] = $e;
                    break;
                }
            }
        }
    }
    return array_map(fn($x) => array_values(array_unique($x)), $aus);
}

/**
 * Zahlen mit Maßeinheit aus $getippt, die in $prompt zwar als Zahl, aber nicht mit derselben Einheit stehen (zahl_einheiten(); „10 min“
 * gegen „10 Tagen“ und „10 kWp“): Zahl (Komma als Punkt) => „10 Minuten“ (Dezimalkomma: „1,5 Stunden“). Die eine Definition für
 * zuordnung_maengel() und getippt_fehlende(). Streng geprüft werden nur Maßeinheiten (eckdaten_masseinheiten(): Zeit, Umfang, Geld);
 * eine gezählte Sache („10 Aufgaben“) darf die KI anders nennen („10 Übungen“), dort gilt nur die Zahl. Eine Zahl, die im Prompt ganz
 * fehlt, meldet die Zahlenprüfung selbst; eine Einheit, deren Zahl anders umgerechnet dasteht („1 Stunde“ als „60 Minuten“), gilt als
 * verloren wie die Zahl.
 */
function zahl_einheit_fehlt(string $getippt, string $prompt): array
{
    // derselbe Prompt kommt für jeden Teilsatz wieder: nur einmal lesen, sonst wächst die Rechenzeit mit dem Quadrat der Länge
    static $gelesen = null, $da = [], $zahlen = [];
    if ($gelesen !== $prompt) {
        $da = zahl_einheiten($prompt, true);
        $zahlen = array_map(fn($z) => strtr($z, ',', '.'), zuordnung_zahlen_da($prompt));
        $gelesen = $prompt;
    }
    $mass = eckdaten_masseinheiten();
    $aus = [];
    foreach (zahl_einheiten($getippt) as $z => $kennungen) {
        foreach (array_intersect($kennungen, $mass) as $k) {
            if (in_array((string)$z, $zahlen, true) && !in_array($k, $da[$z] ?? [], true)) {
                $formen = ECKDATEN_EINHEITEN[$k];
                $aus[(string)$z] = strtr((string)$z, '.', ',') . ' ' . ((float)$z <= 1 ? $formen[0] : $formen[1]);
            }
        }
    }
    return $aus;
}

/** Die Zahlen eines Textes in ihrer Reihenfolge, Zahlwörter als Ziffer, ohne Artikel (wie zuordnung_zahlen()). */
function zuordnung_zahlen_folge(string $t): array
{
    return array_values(array_filter(array_map('zahl_wert', zahl_woerter($t)), fn($z) => $z !== null));
}

/**
 * Die Spannen eines Textes („3 bis 5 Sätze“, „6-8 Folien“, „zwischen 250 und 300 Wörtern“): Eine Spanne ist eine Menge, nicht zwei.
 * Je Spanne ['von', 'bis' (Zahlwörter als Ziffer), 'sache' (das erste Wort ab vier Buchstaben danach im Satzteil, klein, sonst ''),
 * 'text' (die Spanne, wie sie dasteht)]. Die eine Definition für die Verteilung (zuordnung_verteilt()) und für verlorene Zahlen
 * (zuordnung_spanne_festgelegt()).
 */
function zahl_spannen(string $t): array
{
    $n = '(\d+(?:[.,]\d+)?|(?:' . implode('|', array_filter(array_keys(ZAHLWOERTER), fn($w) => zahl_wert($w) !== null)) . ')(?!\p{L}))';
    $aus = [];
    foreach (text_saetze($t) as $satz) {
        foreach (text_satzteile($satz) as $teil) {
            muster_match_all('/(?<![\p{L}\d.,-])(?:zwischen\s+' . $n . '\s+und\s+' . $n . '|' . $n . '\s*(?:bis(?:\s+zu)?|-|–)\s*' . $n . ')/iu',
                $teil, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($m as $x) {
                [$von, $bis] = ($x[1][0] ?? '') !== '' ? [$x[1][0], $x[2][0]] : [$x[3][0], $x[4][0]];
                muster_match('/\p{L}{4,}/u', substr($teil, $x[0][1] + strlen($x[0][0])), $s);
                $aus[] = ['von' => (string)zahl_wert($von), 'bis' => (string)zahl_wert($bis), 'sache' => mb_strtolower($s[0] ?? ''), 'text' => $x[0][0]];
            }
        }
    }
    return $aus;
}

/** Zahlen ($zahlen, Ziffern) mit den anderen Zahlen ihrer Spannen im Text $t (zahl_spannen()): „3“ aus „3 bis 5“ ist die Menge 3 bis 5. */
function spanne_erweitern(array $zahlen, string $t): array
{
    foreach (zahl_spannen($t) as $sp) {
        if (array_intersect([$sp['von'], $sp['bis']], $zahlen) !== []) {
            array_push($zahlen, $sp['von'], $sp['bis']);
        }
    }
    return array_values(array_unique($zahlen));
}

/**
 * Die Zahlen von Spannen der Eingaben, die nicht verloren sind, weil die Person die Spanne in derselben Aussage über dieselbe Sache auf
 * einen Wert festlegt und der Prompt diesen Wert nennt (die spätere oder konkretere Angabe gilt): „5 bis 7 Folien … Am Ende sind es 5
 * Folien“ in derselben Eingabe, „15 bis 20 Aufgaben“ und auf die Frage „Wie viele Aufgaben …?“ nur „20“. Festgelegt heißt: eine Zahl
 * außerhalb jeder Spanne, die in der Spanne liegt, in derselben Eingabe mit derselben Sache (zuordnung_sache_gleich()) oder in der
 * Antwort auf die Eckdaten-Frage nach dieser Größe: mit derselben Sache („max 2 seiten“ zu „1 bis 2 Seiten“) oder, wenn sie nur aus
 * der Zahl besteht, mit der Sache im Wortlaut einer gestellten Eckdaten-Frage. Eine Zahl in einer anderen Eingabe ist eine andere
 * Aussage, auch wenn sie in der Spanne liegt („10 bis 15 Vokabeln pro Tag“ und in der Lage „Ich kann schon 12 Vokabeln“). Ohne Sache
 * (die Spanne steht ohne Wort danach) ist nichts festgelegt.
 */
function zuordnung_spanne_festgelegt(array $w, string $prompt): array
{
    $liste = zuordnung_eingaben($w);
    $fragen = mb_strtolower(implode(' ', array_map(fn($f) => (string)($f['frage'] ?? ''), (array)($w['eckdaten_fragen'] ?? []))));
    $da = zuordnung_zahlen_da($prompt);
    $wert = fn(string $z) => (float)str_replace(',', '.', $z);
    // Einzelwerte je Eingabe ($n): [Zahl, Sache, Eingabe], Spannen herausgenommen; eine Antwort auf die Eckdaten-Frage trägt 'eck'
    $einzeln = [];
    $eck = array_values(array_filter(array_map('strval', [...eckdaten_saetze($w), eckdaten_eigen_rest($w)]), fn($x) => trim($x) !== ''));
    foreach ($liste as $n_e => $e) {
        $n = in_array($e, $eck, true) ? 'eck' : $n_e;
        $rest = str_replace(array_column(zahl_spannen($e), 'text'), ' ', $e);
        if (muster_match('/^\s*(\d+(?:[.,]\d+)?)\s*$/u', $rest, $nur)) {
            $einzeln[] = [$nur[1], null, $n]; // nur die Zahl: Antwort auf eine Frage
            continue;
        }
        foreach (array_merge([], ...array_map('text_satzteile', text_saetze($rest))) as $teil) {
            $tok = zahl_woerter($teil);
            foreach ($tok as $i => $t) {
                if (($z = zahl_wert($t)) === null) {
                    continue;
                }
                $sache = '';
                foreach (array_slice($tok, $i + 1) as $u) {
                    if (zahl_wert($u) === null && mb_strlen($u) >= 4 && !muster_match(ZUORDNUNG_EIGENSCHAFT, $u)) {
                        $sache = $u;
                        break;
                    }
                }
                $einzeln[] = [$z, $sache, $n];
            }
        }
    }
    $aus = [];
    foreach ($liste as $n => $e) {
        foreach (zahl_spannen($e) as $sp) {
            if ($sp['sache'] === '') {
                continue;
            }
            foreach ($einzeln as [$z, $sache, $n_z]) {
                if (in_array($z, $da, true) && $wert($z) >= $wert($sp['von']) && $wert($z) <= $wert($sp['bis'])
                    && ($sache === null ? inhaltswort_da(mb_substr($sp['sache'], 0, 5), $fragen)
                        : ($n_z === $n || $n_z === 'eck') && $sache !== '' && zuordnung_sache_gleich($sp['sache'], $sache))) {
                    array_push($aus, $sp['von'], $sp['bis']);
                }
            }
        }
    }
    return array_values(array_unique($aus));
}
