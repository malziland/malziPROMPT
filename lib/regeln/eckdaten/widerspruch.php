<?php
// Eckdaten: Widersprüche zwischen Werten, Mengen und Aufteilung.

declare(strict_types=1);

// Schritte nach der Eckdaten-Seite, deren Angabe einen Eckdaten-Wert ersetzen kann (eckdaten_ersetzt()), mit den Bezügen aus
// ECKDATEN_SPAETER; die Abschlussfrage (Entscheidung fragen) kann jeden ersetzen. Idee, AUFGABE und Stichwort kommen vor der Eckdaten-Seite, der
// Vorschlag zur Lage (hintergrund_satz) ist keine Angabe der Person.
const ECKDATEN_NACH = ['inhalte', 'vorwissen', 'haengt', 'wozu', 'form', 'ergaenzung'];

/**
 * Spricht der Satzteil $teil von derselben Sache wie der Eckdaten-Wert $e, nennt aber eine andere Zahl? Die eine Definition für eine
 * spätere Angabe der Person (eckdaten_ersetzt()) und für den Zahltausch in der Zuordnung (eckdaten_zahlen_tauschen()). Alle drei gelten:
 * - zahl_widerspruch() zwischen dem Satz des Werts (eckdaten_satz()) und dem Satzteil: dieselbe Sache (Einheit), genau eine andere Zahl
 *   („ca 12 minuten“ gegen „Die Präsentation dauert 10 Minuten.“). Eine Spanne um den Wert legt nichts fest („10 bis 12 Minuten“);
 * - keine Mengengrenze (grenz_treffer(): „max 12 minuten“ lässt 10 gelten) und keine Verteilung, wenn der Satz keine hat
 *   (zuordnung_verteilt(): „5 minuten pro folie“ ist eine andere Größe);
 * - der Satzteil spricht von nichts anderem: Jedes Inhaltswort (satz_inhaltswoerter(), ohne Füllwörter und KONZEPT_MENGE_VORWORT) steht
 *   im Satz des Werts oder im Wortlaut seiner Frage („die präsentation dauert 12 minuten“), nicht „10 Minuten Vorbereitung“ zu
 *   „Die Präsentation dauert 12 Minuten.“ und nicht „ich hab 2 tage gelernt“ zu „Der Test ist in 5 Tagen.“ Im Zweifel nein.
 * Ergebnis: zahl_widerspruch() mit 'getippt' = die Zahl im Satzteil, oder null.
 */
function eckdaten_teil_widerspruch(array $e, array $w, string $teil): ?array
{
    $satz = (string)eckdaten_satz($e);
    $frage = implode(' ', array_column(array_filter(eckdaten_fragen($w), fn($f) => $f['art'] === $e['art']), 'frage'));
    $bezug = mb_strtolower($satz . ' ' . $frage);
    $x = zahl_widerspruch($satz, $teil);
    if ($x === null || eckdaten_zahl($x['getippt']) === null
        || array_filter(grenz_treffer($teil), fn($g) => in_array($g['art'], ['mindestens', 'höchstens'], true)) !== []
        || (zuordnung_verteilt([$teil]) !== []) !== (zuordnung_verteilt([$satz]) !== [])) {
        return null;
    }
    $woerter = satz_inhaltswoerter((string)muster_replace('/(?<!\p{L})(?:' . KONZEPT_MENGE_VORWORT . ')(?!\p{L})/iu', ' ', $teil));
    return array_filter($woerter, fn($v) => !muster_match('/^\d/u', $v) && !muster_match(FEIN_FUELLWORT, $v) && !inhaltswort_da($v, $bezug)) === [] ? $x : null;
}

/**
 * Die alten Zahlen echter Korrekturen einer Menge: „15 statt 10“, „statt 10 lieber 15“, „nicht 10 sondern 15“.
 * Ein bloßes „nicht 3 tage“ ist eine verneinte Angabe, keine Korrektur.
 */
function korrektur_alte_zahlen(string $t): array
{
    $z = '(\d+(?:[.,]\d+)?)(?![\d.,]?\d)';
    muster_match_all('/(?<![\d.,])\d+(?:[.,]\d+)?\s+(?:\p{L}+\s+)?(?:statt|anstatt)\s+' . $z . '/iu', $t, $a);
    muster_match_all('/(?<!\p{L})(?:statt|anstatt)\s+' . $z . '\s+(?:\p{L}+\s+){0,2}?\d/iu', $t, $b);
    muster_match_all('/(?<!\p{L})nicht\s+' . $z . '\s*(?:\p{L}+\s*)?,?\s*sondern\s+\d/iu', $t, $c); // auch mit Komma
    muster_match_all('/(?<![\d.,])\d+(?:[.,]\d+)?\s+\p{L}+\s*,\s*(?:aber\s+)?nicht\s+' . $z . '(?![^\S\n]*\p{L})/iu', $t, $d); // „15 aufgaben, nicht 10“
    return array_values(array_unique([...$a[1], ...$b[1], ...$c[1], ...$d[1]]));
}

/**
 * Wie viele Mengen nennt ein Text? Eine Aufteilung nennt mehr als eine, auch verkürzt („5 aufgaben zu brüchen und 5 zu dezimalzahlen“,
 * „3 zum aufwärmen dann 10 schwere“). Keine Menge sind Ordnungszahlen („für die 2. schularbeit“) und was eckdaten_menge_hier() ausnimmt
 *; eine Zahl am Ende nach „und“, „plus“ oder „dann“ zählt mit („… und ohne lösung 6“). Eine Quelle für eckdaten_teil_wert() (Satzteil) und eckdaten_ersetzt() (ganzer Satz).
 */
function eckdaten_mengen(string $text): int
{
    return count(eckdaten_mengen_liste($text));
}

/**
 * Summe einer reinen Aufteilung derselben gezählten Sache: höchstens eine Anweisung davor, dann „N [Eigenschaft] und|plus|sowie M
 * [Eigenschaft] SACHE“ und nichts danach („gib mir 5 leichte und 10 schwere aufgaben“, „mit 5 leichten und 10 schweren aufgaben“).
 * Alles andere (Alter, Tage, Noten, Wahl, Korrektur, Faktor, Verweis) ist keine Aufteilung: null.
 */
function eckdaten_aufteilung_summe(string $satz, string $einheit): ?string
{
    $t = trim(mb_strtolower(zuordnen_zeile($satz)), " .!?"); // eine echte Frage („kannst du …“) passt nie in die reine Form
    $anfang = '(?:(?:gib|mach|mache|erstell\p{L}*|schreib\p{L}*|bitte|lieber|doch|mir|mit|nein|ok|okay)\s+){0,4}';
    if (!muster_match('/^' . $anfang . '(\d{1,3})(?:\s+(\p{L}+))?(\s*,\s*(?:und\s+)?|\s+(?:und|plus|sowie)\s+)(\d{1,3})\s+(?:(\p{L}+)\s+)?(\p{L}+)$/u', $t, $m)) return null;
    $komma = str_contains($m[3], ',');
    $m = [$m[0], $m[1], $m[2], $m[4], $m[5], $m[6]];
    $sache = fn(string $x) => eckdaten_sache_wort($x, $einheit) || str_ends_with($x, mb_strtolower($einheit));
    if (!$sache($m[5])) return null;
    // beide Teile zählen dieselbe Sache: das Wort nach der ersten Zahl fehlt oder ist eine Form der Sache („3 textaufgaben und 7 …“), oder
    // beide Teile haben je ein Eigenschaftswort der Schwierigkeit oder Art („5 leichte und 10 schwere“); ein anderes Hauptwort („1 beispiel
    // und 10 ähnliche aufgaben“) nicht
    // Eigenschaftswort: aus der Liste oder am Wortbau (Ableitungssilbe, Mittelwort) mit Beugungsendung („unregelmäßige“, „schriftliche“,
    // „englische“, „geschlossene“); ein Hauptwort wie „beispiel“ hat beides nicht
    $eigenschaft = fn(string $x) => muster_match('/^(?:leicht|schwer|einfach|schwierig|kurz|lang|offen|geschlossen|neu|alt|gemischt|ähnlich|mittel|mittler|knifflig|anspruchsvoll|leichter|schwerer|normal|klein|groß|gross|analog|gemeinsam|eigen)(?:e|en|er|es|em)?$/u', $x) === 1
        || muster_match('/^\p{L}{2,}(?:ig|lich|isch|mäßig|bar|haft|iv|ell|al)(?:er)?(?:e|en|er|es|em)$/u', $x) === 1; // „kreative“, „schwierigere“
    // beide Eigenschaftswörter mit derselben Beugungsendung („6 leichte und 6 kreative“); „2 tabellen und 10 kurze“ nicht
    $endung = fn(string $x) => (string)muster_replace('/^.*?(e|en|er|es|em)$/u', '$1', $x);
    $paar = $m[2] !== '' && $m[4] !== '' && $eigenschaft($m[2]) && $eigenschaft($m[4]) && $endung($m[2]) === $endung($m[4]);
    if ($m[2] !== '' && !$sache($m[2]) && !$paar) return null;
    // mit Komma nur zwei Eigenschaftswörter („4 leichte, 3 schwere“), nie „15 aufgaben, 5 davon …“ (Teil der Menge)
    if ($komma && !$paar) return null;
    $m = [$m[0], $m[1], $m[3]];
    return (string)((int)$m[1] + (int)$m[2]);
}

/** Die Mengen eines Texts als Zahlen (eckdaten_mengen()). */
function eckdaten_mengen_liste(string $text): array
{
    muster_match_all('/\d+(?:[.,]\d+)?(?:\.(?!\d)(?=\s*\p{L}))?|\p{L}+/u', mb_strtolower(einheit_lang($text)), $t);
    $tok = $t[0];
    $zahl = fn($v) => muster_match('/^\d/u', $v) || isset(ZAHLWOERTER[$v]) && !in_array($v, ['eine', 'einen', 'einer', 'eins'], true);
    $aus = [];
    foreach ($tok as $i => $x) {
        if (!$zahl($x) || str_ends_with($x, '.') || !eckdaten_menge_hier($tok, $i)) continue; // Ordnungszahl behält ihren Punkt
        $aus[] = (float)(eckdaten_zahl($x) ?? ZAHLWOERTER[$x] ?? 0);
    }
    return $aus;
}

// Verhältniswörter, nach denen eine Zahl eine eigene Sache zählt („mit 2 musterbeispielen“, „für 2 personen“, „mit je 2 teilaufgaben“),
// und Hauptwörter, nach denen sie eine Verweisnummer ist („aus kapitel 4“, „zu kapitel 3 bitte“, „aufgabe 7“)
const ECKDATEN_ZAHL_EIGEN = 'mit|ohne|aus|in|im|von|vom|bei|beim|samt|nach|seit|um|auf|an|am|unter|über|inklusive|inkl|für|zu|zum|zur|je|pro';
const ECKDATEN_VERWEIS = 'kapitel|seite|s|nr|nummer|aufgabe|übung|lektion|unit|absatz|zeile|folie|teil|punkt|abschnitt|beispiel|klasse|stufe|band|heft';

/** Ist die Zahl an Stelle $i der Wortliste eine Menge des Satzteils? Nicht nach einem Verhältniswort oder Verweis-Hauptwort, nicht nach
 *  „statt“ (die alte Menge einer Korrektur: „15 statt 10 aufgaben“) und nicht vor „davon“ (ein Teil der Menge: „5 davon textaufgaben“). */
function eckdaten_menge_hier(array $tok, int $i): bool
{
    $vor = rtrim((string)($tok[$i - 1] ?? ''), '.');
    $nach = array_slice($tok, $i + 1, 3);
    // mit einer weiteren Zahl nebengeordnet („mit 5 leichten und 10 schweren“) ist sie Teil einer Aufteilung, auch nach einem
    // Verhältniswort; nach „bis/ab“ hinter einer Zahl, die selbst keine Menge ist, ist sie das Ende eines Bereichs
    // („seite 45 bis 52“); nach „bis/ab“ ohne Zahl davor ein Zeitpunkt („bis 12.3.“); vor „sondern“ die alte Menge einer Korrektur
    $neben = (bool)array_filter(array_keys($nach), fn($k) => in_array($nach[$k], ['und', 'oder', 'dann', 'plus'], true)
        && muster_match('/^\d/u', (string)($nach[$k + 1] ?? $nach[$k + 2] ?? '')));
    // Spanne „10 bis 15“: beide Zahlen sind Mengen (keine einzelne ersetzt etwas, Entscheidung eckdaten-und-form)
    if (in_array($vor, ['bis', 'ab'], true)) return muster_match('/^\d/u', (string)($tok[$i - 2] ?? '')) === 1 && eckdaten_menge_hier($tok, $i - 2);
    if (in_array($nach[0] ?? '', ['davon', 'sondern'], true)) return false;
    return !muster_match('/^(?:' . ECKDATEN_VERWEIS . '|statt|anstatt|nicht)$/u', $vor) && ($neben || !muster_match('/^(?:' . ECKDATEN_ZAHL_EIGEN . ')$/u', $vor));
}

// Wörter ohne Sachinhalt vor oder nach einer getippten Menge: Höflichkeit, Vorliebe, Korrektur und Zeitpunkt der Korrektur („doch 15
// aufgaben“, „nein lieber 15“, „ist jetzt in 3 wochen“). Sie sagen nichts darüber, wessen Menge es ist (dazu die
// offene Korrektur einer Maßeinheit).
const ECKDATEN_OHNE_SACHE = 'lieber|gerne|gern|bitte|insgesamt|genau|etwa|doch|eher|eigentlich|stattdessen|statt|anstatt|nicht|nein|nee|nö|ne|ah|oh|äh|ähm|ach|also|ok|okay|sondern|dann|mal|einfach|jetzt|nun|nur|noch|schon|halt|erst';

/** Nennt ein Wort die Einheit von $e? Bei einer Zählfrage ist „Stück“ ein Zählwort ohne eigene Sache und meint die gezählte („doch lieber 15 stück“). */
function eckdaten_einheit_passt(string $wort, array $e, bool $sache, array $formen): bool
{
    return $sache ? eckdaten_sache_wort($wort, (string)$e['einheit']) || str_ends_with($wort, mb_strtolower((string)$e['einheit'])) || in_array($wort, ['stück', 'stk'], true)
        : array_filter($formen, fn($f) => $wort === $f || str_ends_with($wort, $f) && mb_strlen($wort) > mb_strlen($f) + 2) !== [];
}

/** Spricht ein Satzteil ($tok: seine Wörter) rund um eine Menge von etwas anderem? $i: Stelle der Zahl, $ende: Stelle ihrer Einheit. */
function eckdaten_rest_fremd(array $tok, int $i, int $ende, string $teil, string $bezug, bool $sache): bool
{
    if (!$sache) {
        $nach = $tok[$ende + 1] ?? '';
        return $nach !== '' && mb_strlen($nach) >= 4 && !in_array($nach, KUERZEL_KEIN, true) && !in_array($nach, DEUTEN_STOPPWORT, true)
            && !muster_match(FEIN_FUELLWORT, $nach) && !muster_match('/^(?:' . ECKDATEN_OHNE_SACHE . ')$/iu', $nach) && !inhaltswort_da($nach, $bezug);
    }
    // bei einer Zählfrage spricht der Satzteil von nichts anderem (Beispiele: „bei der schularbeit kommen meistens
    // 5 aufgaben“, „ich hab 12 aufgaben im buch nicht verstanden“): kein Inhaltswort vor der Zahl außer einer Anweisung an die KI,
    // nach der Einheit nur eine Eigenschaft der Antwort mit Verhältniswort („mit lösungen“, „zum kürzen“)
    $vor = array_slice($tok, 0, $i);
    $hinten = array_slice($tok, $ende + 1);
    // „in 3 schwierigkeitsstufen“ teilt die Antwort ein (Eigenschaft); „im buch nicht verstanden“ erzählt von der Person
    // „bis/ab“ danach nennt einen Zeitpunkt oder Seitenbereich der Arbeit, keine andere gezählte Sache („bis seite 30“, „bis 3. märz“)
    $eigenschaft = isset($hinten[0]) && (muster_match('/^(?:mit|ohne|zum|zur|zu|für|über|aus|samt|inklusive|inkl|bis|ab|' . ECKDATEN_VERWEIS . ')$/u', $hinten[0])
        || muster_match('/^(?:in|im)$/u', $hinten[0]) && muster_match('/^\d/u', (string)($hinten[1] ?? '')));
    $rest = [...$vor, ...($eigenschaft ? [] : $hinten)];
    $anweisung = !muster_match(PERSON_WORT, $teil);
    return array_filter($rest, fn($v) => mb_strlen($v) >= 4 && !muster_match('/^\d/u', $v) && !in_array($v, KUERZEL_KEIN, true) && !in_array($v, DEUTEN_STOPPWORT, true)
        && !muster_match(FEIN_FUELLWORT, $v) && !muster_match('/^(?:' . KONZEPT_MENGE_VORWORT . '|' . ECKDATEN_OHNE_SACHE . ')$/iu', $v)
        && !($anweisung && muster_match('/^(?:' . FORM_TAETIGKEIT . ')(?:e|en|st|t)?$/u', $v)) && !inhaltswort_da($v, $bezug)) !== [];
}

/** Die Zahlen eines Satzteils, die als neuer Wert zu $e passen. */
function eckdaten_teil_zahlen(array $e, array $tok, string $teil, string $bezug, bool $sache, array $formen): array
{
    $treffer = [];
    foreach ($tok as $i => $x) {
        if (!muster_match('/^\d/u', $x) || eckdaten_zahl($x) === null || muster_match('/^(?:statt|anstatt|nicht)$/u', (string)($tok[$i - 1] ?? '')) || in_array($tok[$i + 1] ?? '', ['davon', 'sondern'], true)
            || ($sache && !eckdaten_menge_hier($tok, $i))) { // bei einer Zählfrage zählt „mit je 2 teilaufgaben“ eine eigene Sache
            continue; // die alte Menge einer Korrektur und ein Teil der Menge sind kein neuer Wert
        }
        foreach ([1, 2, 3] as $d) {
            if (isset($tok[$i + $d]) && eckdaten_einheit_passt($tok[$i + $d], $e, $sache, $formen)) {
                if (!eckdaten_rest_fremd($tok, $i, $i + $d, $teil, $bezug, $sache)) {
                    $treffer[] = $x;
                }
                break;
            }
        }
    }
    return $treffer;
}

/**
 * Nennt ein späterer Satzteil der Person für die Sache des Eckdaten-Werts $e eine andere Zahl, auch mit Zusätzen zur Antwort
 * („mach bitte 15 aufgaben mit lösungen“ gegen angetippte 10 Aufgaben)? Weiter als eckdaten_teil_widerspruch(), das auch
 * Sätze der KI tauscht und darum jedes fremde Wort ausschließt: Hier zählt nur die Wortgruppe der Zahl. Sie hat eine Einheit der Art
 * (bei einer Zählfrage das gezählte Hauptwort, auch als Ende eines zusammengesetzten Worts: „übungsaufgaben“) höchstens zwei Wörter nach
 * der Zahl. Bei einer Maßeinheit spricht der ganze Satzteil von nichts anderem als der Wert, außer Anweisungen an die KI („10 minuten
 * vorbereitung“ und „ich übe 20 minuten am abend“ zählen nicht, „mach es für 12 minuten redezeit“ schon). Keine Mengengrenze (mindestens, höchstens) und ein Verteilungswort nur, wenn der Satz des Werts eines hat. Sonst null.
 * Ergebnis wie eckdaten_teil_widerspruch(): ['getippt' => die neue Zahl].
 */
function eckdaten_teil_wert(array $e, array $w, string $teil): ?array
{
    $art = ECKDATEN_ARTEN[$e['art'] ?? ''] ?? [];
    if (!isset($e['zahl'], $e['einheit']) || array_filter(grenz_treffer($teil), fn($g) => in_array($g['art'], ['mindestens', 'höchstens'], true)) !== []) {
        return null;
    }
    $satz = (string)eckdaten_satz($e);
    if ((muster_match('/' . ZUORDNUNG_VERTEILUNG . '/iu', $teil) === 1) && !muster_match('/' . ZUORDNUNG_VERTEILUNG . '/iu', $satz)) {
        return null;
    }
    $bezug = eckdaten_bezug_text($e, $satz, $w);
    $sache = !empty($art['sache']);
    $formen = array_keys(eckdaten_formen($sache ? [] : array_keys($art['einheiten'] ?? [])));
    // „statt 10 aufgaben bitte 15“: die neue Zahl einer Korrektur steht ohne Einheit, die alte nennt die Sache
    if ($sache && muster_match('/(?<!\p{L})(?:statt|anstatt)\s+(\d+)\s+(\p{L}+)\s+(?:(?!(?:' . ECKDATEN_ZAHL_EIGEN . '|' . ECKDATEN_VERWEIS . ')(?!\p{L}))\p{L}+\s+){0,3}(\d+)\s*[.!]?\s*$/iu', mb_strtolower(trim($teil)), $kr)
        && eckdaten_einheit_passt($kr[2], $e, $sache, $formen) && abs((float)$kr[3] - (float)eckdaten_zahl($e['zahl'])) > 0.001) {
        return ['getippt' => $kr[3]];
    }
    // bei einer Maßeinheit (Zeit, Länge, Geld) sagt die Einheit nicht, wessen Größe es ist: Dann spricht der ganze Satzteil von nichts
    // anderem, außer Anweisungen an die KI („mach es für 12 minuten redezeit“), Füll- und Mengenwörtern („ich übe 20 minuten am abend“ zählt nicht)
    if (!$sache) {
        $anweisung = !muster_match(PERSON_WORT, $teil);
        $fremd = array_filter(satz_inhaltswoerter($teil), fn($v) => !muster_match('/^\d/u', $v) && !eckdaten_einheit_passt($v, $e, $sache, $formen) && !in_array($v, $formen, true)
            && !muster_match('/' . ZUORDNUNG_VERTEILUNG . '/iu', $v) && !muster_match(FEIN_FUELLWORT, $v) && !muster_match('/^(?:' . KONZEPT_MENGE_VORWORT . '|' . ECKDATEN_OHNE_SACHE . ')$/iu', $v)
            && !($anweisung && muster_match('/^(?:' . FORM_TAETIGKEIT . ')(?:e|en|st|t)?$/u', $v)) && !inhaltswort_da($v, $bezug));
        if ($fremd !== []) {
            return null;
        }
    }
    muster_match_all('/\d+(?:[.,]\d+)?(?:\.(?!\d)(?=\s*\p{L}))?|\p{L}+/u', mb_strtolower(einheit_lang($teil)), $t);
    $tok = array_map(fn($v) => rtrim($v, '.'), $t[0]);
    $treffer = eckdaten_teil_zahlen($e, $tok, $teil, $bezug, $sache, $formen);
    // eine Zahl, und keine Aufteilung (Beispiele: „5 aufgaben zu brüchen und 5 zu dezimalzahlen“, „3 zum aufwärmen dann 10 schwere“
    // teilen auf und ersetzen nichts); sie ist eine andere als der Wert. Aufteilung heißt: eine weitere Menge im Satzteil zählt mit, auch
    // verkürzt. Keine Menge sind Ordnungszahlen („für die 2. schularbeit“), Zahlen nach einem Verhältniswort, die eine eigene Sache nennen
    // („mit 2 musterbeispielen“, „in 3 schwierigkeitsstufen“), und Verweisnummern am Ende hinter einem Wort („aus kapitel 4“)
    return count($treffer) >= 1 && count(array_unique($treffer)) === 1 && eckdaten_mengen($teil) <= 1 && abs((float)eckdaten_zahl($treffer[0]) - (float)eckdaten_zahl($e['zahl'])) > 0.001
        && ($sache || array_filter(array_slice($tok, (int)array_search($treffer[0], $tok, true) + 1, 3), fn($v) => eckdaten_kennung($v) === $e['einheit']) !== [])
        ? ['getippt' => $treffer[0]] : null;
}
