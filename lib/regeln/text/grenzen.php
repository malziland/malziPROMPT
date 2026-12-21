<?php
// Gemeinsame Begriffe: Grenze („höchstens“, „mindestens“).

declare(strict_types=1);

/** Alle Grenzwörter als ein Muster: ein Grenzwort ist nie selbst die Sache einer Grenze („nicht genau“, „keine maximal …“). */
function grenzwort_muster(): string
{
    return '/^(?:' . implode('|', [...array_values(ZUORDNUNG_GRENZWORT), 'genau', 'je|pro|jeweils|jede[mnrs]?|alle[mnrs]?']) . ')$/iu';
}

/**
 * Ist ein Wort ein Inhaltswort, das Sache einer Grenze sein kann? Mindestens vier Buchstaben, kein Funktionswort (ZUORDNUNG_GRENZ_LEER),
 * kein Grenzwort. $haupt: nur ein Hauptwort. In einem Satz mit Großschreibung ist das ein großes Wort, sonst ein Wort, das kein gebeugtes Eigenschaftswort (ZUORDNUNG_EIGENSCHAFT) und kein Füllwort ist.
 */
function grenz_inhaltswort(string $wort, bool $haupt, bool $gross): bool
{
    $k = mb_strtolower($wort);
    if (mb_strlen($k) < 4 || muster_match(ZUORDNUNG_GRENZ_LEER, $k) || muster_match(grenzwort_muster(), $k) || muster_match('/^\d/u', $k)) {
        return false;
    }
    if (!$haupt) {
        return true;
    }
    if ($gross) {
        return muster_match('/^\p{Lu}/u', $wort) === 1;
    }
    return !muster_match(ZUORDNUNG_EIGENSCHAFT, $k) && !muster_match(FEIN_FUELLWORT, $k);
}

/** Das ganze Wort, mit dem eine Grenz-Sache (Wortanfang aus grenz_treffer()) in $text steht, für Meldungen; sonst der Wortanfang. */
function grenz_sache_wort(string $sache, string $text): string
{
    if ($sache === '' || !muster_match('/(?<![\p{L}\d])' . preg_quote($sache, '/') . '[\p{L}\d-]*/iu', $text, $g)) {
        return $sache;
    }
    return $g[0];
}

/** Ein Satzteil ohne das „nicht“ und „ohne“ einer Höchstgrenze („nicht länger als“, „ohne … zu überschreiten“): Sie verneinen nichts. */
function grenz_ohne_hoechst(string $teil): string
{
    $hoechst = '(?:nicht\s+(?:mehr|\p{L}+er)\s+als|nicht\s+über)(?!\p{L})'; // Grenze mit „nicht“ und Vergleich: höchstens, „nicht weniger als“ mindestens
    return (string)muster_replace(['/(?<!\p{L})' . $hoechst . '/iu', '/(?<!\p{L})(überschreit\p{L}*(?:\s+\S+){0,5}?\s+)nicht(?!\p{L})/iu',
        '/(?<!\p{L})(?:nicht|ohne)(?=(?:\s+\S+){0,6}?\s+(?:zu\s+)?überschreit)/iu'], [' ', '$1', ' '], $teil);
}

/**
 * Ein nachgestelltes „nicht“ verneint das Zeitwort davor, wenn ohne Satzzeichen eine Frage oder Bitte anschließt
 * („versteh ich nicht kannst du …“, „weiß nicht wie viele …“): Sache ist dann das Zeitwort, nie
 * ein Hilfs- oder Modalverb. Steht danach nichts mehr im Satzteil („Ich verstehe nicht, was …“), bleibt die Sache leer.
 * Kein Anschluss ist ein Vergleich: „schreib es nicht wie ein lexikon“, „nicht wie im buch“: ein Vergleich, dann bleibt die Sache dahinter.
 * $woerter: was danach kommt, $vor: der Satzteil davor. Das Zeitwort oder null.
 */
function grenz_zeitwort(array $woerter, string $vor): ?string
{
    $anschluss = $woerter !== [] && muster_match('/^(?:wie|ob|was|wann|warum|wieso|welche\p{L}*|wo\p{L}*|kannst|kann|könntest|bitte|und|aber)$/iu', $woerter[0])
        && !(mb_strtolower($woerter[0]) === 'wie' && muster_match('/^(?:ein\p{L}*|der|die|das|den|dem|im|in|am|auf|bei|beim|vom|zum)$/iu', (string)($woerter[1] ?? '')));
    return $anschluss && (muster_match('/(?:^|[^\p{L}])(\p{L}{3,})\s+(?:ich|i|du|er|sie|es|wir|ihr|man)\s+(?:\p{L}+\s+)?$/iu', $vor, $v)
        || muster_match('/(?:^|[^\p{L}])(?:ich|i|du|er|sie|es|wir|ihr|man)\s+(\p{L}{3,})\s+(?:\p{L}+\s+)?$/iu', $vor, $v)
        || muster_match('/^\s*(\p{L}{3,})\s+$/u', $vor, $v))
        && !muster_match(FEIN_FUELLWORT, mb_strtolower($v[1])) && !muster_match('/^(?:' . ZUORDNUNG_ARTIKEL . '|der|die|das|den|dem|des|dass|weil|wenn|ob|was|wie|bin|bist|ist|sind|war|hab|hat|haben|tu|tut)$/iu', $v[1]) ? $v[1] : null;
}

/** [Sache einer Grenze aus den Wörtern danach (leer ohne), ob sie eine 1 vor einer gezählten Sache ist]; Regeln bei grenz_treffer(). */
function grenz_sache(array $woerter, string $art, bool $gross): array
{
    $sache = '';
    $eins_gezaehlt = false; // eine 1 vor einer gezählten Sache (Artikel oder Zahl, danach keine Maßeinheit)
    foreach ($woerter as $i => $w) {
        if (muster_match('/^(?:' . ZUORDNUNG_ARTIKEL . ')$/iu', $w)) {
            if ($art === 'nicht/kein/ohne') {
                continue;
            }
            $sache = '1';
            $eins_gezaehlt = grenz_gezaehlt(array_slice($woerter, $i + 1, 2));
            break;
        }
        if (mb_strtolower($w) === 'einmal') { // eine Häufigkeit ist ihre Sache: „mindestens einmal üben“ bleibt eine Grenze
            $sache = 'einma';
            break;
        }
        if (($zw = zahl_wert($w)) !== null) {
            $sache = $zw;
            $eins_gezaehlt = $zw === '1' && grenz_gezaehlt(array_slice($woerter, $i + 1, 2));
            break;
        }
        if (grenz_inhaltswort($w, true, $gross)) {
            $sache = mb_substr(mb_strtolower($w), 0, 5);
            break;
        }
    }
    if ($sache === '') {
        foreach ($woerter as $w) {
            if (grenz_inhaltswort($w, false, $gross)) {
                $sache = mb_substr(mb_strtolower($w), 0, 5);
                break;
            }
        }
    }
    return [$sache, $eins_gezaehlt];
}

/**
 * Jede Grenze eines Texts (Verneinung, nur, mindestens, höchstens; ZUORDNUNG_GRENZWORT) mit ihrer Sache, als Liste von
 * ['art' => …, 'sache' => …, 'teil' => Satzteil, 'satz' => Satz]. Die eine Definition für Zählen (zuordnung_grenzen(), feinschliff_grenzen()), Sachen
 * (zuordnung_grenz_folge()) und Fundstellen (zuordnung_grenze_bei(), „umgangen“, Reparatur).
 * - Verneinung nach Bedeutung: auch „niemand“, „nirgends“, „weder“, „vermeide“, „verzichte“. Keine Verneinung ist eine Höchstgrenze
 *   mit „nicht“ und Vergleich („nicht länger als 10 Minuten“, auch
 *   vertippt, „nicht weniger als“ ist mindestens) oder „überschreitet … nicht“ („ohne … zu überschreiten“) und „mit und ohne“ (beides: „ein Beispiel mit und ohne Komma“).
 * - Eine Mindestgrenze von eins ist nur bei einer gezählten Sache keine Grenze: „mindestens ein Beispiel“ und „mindestens eine
 *   Quelle angeben“ sagen dasselbe wie „ein Beispiel“ und „eine Quelle angeben“ (es gibt eine, mehr sind nicht verboten). Eine Grenze
 *   bleibt sie bei einer Maßeinheit (eckdaten_masseinheiten(): „mindestens 1 Stunde pro Tag“, „mindestens eine Seite“), bei einer
 *   Häufigkeit („mindestens einmal üben“) und als Mindestanforderung in einem zusammengesetzten Wort („Mindestlänge 1 Seite“).
 *   Nach einer Füllpartikel ist ein Grenzwort keine Grenze („nur so ein Moment“, ZUORDNUNG_PARTIKEL).
 * - Sache: im eigenen Satzteil (text_satzteile()) das erste Hauptwort oder die erste Zahl nach dem Grenzwort („keine fertige Liste“:
 *   „liste“; „ohne die 3 Aufgaben“: „3“), sonst das erste Inhaltswort danach, sonst '' („ansprechpartner noch nicht“: ob die Sache
 *   bei der Verneinung steht, prüft zuordnung_grenze_bei() an der ganzen Einheit). Ein Artikel ist bei einer Mengengrenze die 1 („maximal einer Seite“). Sache ist der Wortanfang (fünf Buchstaben, klein).
 */
function grenz_treffer(string $t): array
{
    $aus = [];
    foreach (text_saetze($t) as $ganz) {
        $gross = satz_mit_grossschreibung($ganz);
        $satz = (string)muster_replace('/(?<!\p{L})mit\s+(?:und|oder|bzw\.?)\s+ohne(?!\p{L})/iu', 'mit', $ganz);
        foreach (text_satzteile($satz) as $teil) {
            foreach (ZUORDNUNG_GRENZWORT as $art => $m) {
                $suche = $art === 'nicht/kein/ohne' ? grenz_ohne_hoechst($teil) : $teil; // das „nicht“ einer Höchstgrenze verneint nichts
                muster_match_all('/(?<!\p{L})(?:' . $m . ')(?!\p{L})/iu', $suche, $x, PREG_OFFSET_CAPTURE);
                foreach ($x[0] as [$wort, $pos]) {
                    $nach = substr($suche, $pos + strlen($wort));
                    if (muster_match(ZUORDNUNG_PARTIKEL, $nach)) {
                        continue;
                    }
                    muster_match_all('/\d+(?:[.,]\d+)?|\p{L}[\p{L}\d]*/u', $nach, $tn);
                    // „statt X“ verneint X wie „nicht X“ („schreib locker statt wie ein lexikon“ umgeht „nicht wie ein lexikon“
                    // nicht); vor einer Zahl ist es eine Korrektur der Menge („10 statt 5 aufgaben“), keine Verneinung
                    if (muster_match('/^(?:statt|anstatt|anstelle)$/iu', $wort) && muster_match('/^\d/u', (string)($tn[0][0] ?? ''))) {
                        continue;
                    }
                    if ($art === 'nicht/kein/ohne' && mb_strtolower($wort) === 'nicht' && ($v = grenz_zeitwort($tn[0], substr($suche, 0, $pos))) !== null) {
                        $aus[] = ['art' => $art, 'sache' => mb_substr(mb_strtolower($v), 0, 5), 'teil' => $teil, 'satz' => $ganz];
                        continue;
                    }
                    [$sache, $eins_gezaehlt] = grenz_sache($tn[0], $art, $gross);
                    if ($art === 'mindestens' && $eins_gezaehlt && muster_match('/^(?:mindestens|wenigstens|zumindest|nicht\s+weniger\s+als)$/iu', $wort)) {
                        continue; // „mindestens ein Beispiel“ sagt nur, dass es ein Beispiel gibt: keine Grenze
                    }
                    $aus[] = ['art' => $art, 'sache' => $sache, 'teil' => $teil, 'satz' => $ganz];
                }
            }
        }
    }
    return $aus;
}

/**
 * Zählen die Wörter nach einer 1 ($nach, die nächsten zwei) eine Sache, statt zu messen? Nein, wenn eines davon eine Maßeinheit ist
 * (eckdaten_masseinheiten(): „1 Stunde“, „eine ganze Seite“).
 */
function grenz_gezaehlt(array $nach): bool
{
    foreach ($nach as $w) {
        if (in_array(eckdaten_kennung((string)$w), eckdaten_masseinheiten(), true)) {
            return false;
        }
    }
    return true;
}

/** Hat ein Text eine Grenze der Art $art (grenz_treffer())? */
function grenze_da(string $art, string $t): bool
{
    return array_filter(grenz_treffer($t), fn($g) => $g['art'] === $art) !== [];
}

// Wörter, mit denen ein Satzteil die Person selbst beschreibt (Lage), nicht die Antwort
const PERSON_WORT = '/(?<!\p{L})(?:ich|mir|mich|mein\p{L}*|wir|uns|unser\p{L}*)(?!\p{L})/iu';

/**
 * Deckt eine Grenze der Eingaben ($e, aus grenz_treffer()) eine Grenze im Prompt ($p) über ihren Satzteil, auch mit anderer Sache?
 * Nur eine Verneinung über die Person (beide Sätze mit PERSON_WORT): „Ich kenne die Eigenschaften nicht genau“ deckt „die
 * Eigenschaften sind mir nicht genau bekannt“, wenn mindestens die Hälfte der Inhaltswörter (grenz_inhaltswort()) des Eingabe-Satzteils
 * im Satzteil des Prompts steht. Hat der Satzteil der Eingabe kein Inhaltswort („…, aber nicht alles“), ist die kleinste Einheit mit
 * Inhalt der ganze Satz: „Ich verstehe Dialoge, aber nicht alles“ deckt „Ich verstehe Dialoge, aber nicht jedes Detail“.
 * Eine Verneinung über die Antwort („ohne Lösungen“) braucht ihre Sache (zuordnung_grenze_bei()).
 */
function grenze_teil_gedeckt(array $e, array $p): bool
{
    if ($e['art'] !== 'nicht/kein/ohne' || $p['art'] !== $e['art'] || !muster_match(PERSON_WORT, $e['satz']) || !muster_match(PERSON_WORT, $p['satz'])) {
        return false;
    }
    $inhalt = function (string $t): array {
        muster_match_all('/\p{L}+/u', $t, $x);
        return array_values(array_unique(array_map(fn($w) => mb_substr(mb_strtolower($w), 0, 5), array_filter($x[0], fn($w) => grenz_inhaltswort($w, false, false)))));
    };
    [$woerter, $ziel] = $inhalt($e['teil']) !== [] ? [$inhalt($e['teil']), $p['teil']] : [$inhalt($e['satz']), $p['satz']];
    $da = array_filter($woerter, fn($w) => zuordnung_sache_im_text($w, $ziel));
    return $woerter !== [] && 2 * count($da) >= count($woerter);
}

/**
 * Deckt der Prompt eine Grenze an einer Zahl ($g: „kennt nur diese 14 Buchstaben“) an einem anderen Wort derselben Menge?
 * Ja, wenn die Zahl im Prompt steht und ein Satzteil des Prompts ($neu, grenz_treffer()) dieselbe Grenze trägt und ein
 * Inhaltswort mit dem Satzteil der Eingabe teilt („Verwende nur Wörter aus den Buchstaben, die mein Sohn kennt“).
 */
function grenze_menge_gedeckt(array $g, array $neu, string $prompt): bool
{
    if (!muster_match('/^\d/u', $g['sache']) || !in_array($g['sache'], zuordnung_zahlen_da($prompt), true)) {
        return false;
    }
    muster_match_all('/\p{L}{5,}/u', mb_strtolower($g['teil']), $x);
    $woerter = array_values(array_filter($x[0], fn($v) => grenz_inhaltswort($v, false, false)));
    return array_filter($neu, fn($p) => $p['art'] === $g['art'] && array_filter($woerter, fn($v) => zuordnung_sache_im_text($v, $p['teil'])) !== []) !== [];
}
