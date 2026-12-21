<?php
// Zuordnung: doppelte Angaben.

declare(strict_types=1);

// Jede Angabe hat genau einen Ort im Prompt (Entscheidung eckdaten-und-form). Ein Satz gilt als schon gesagt, wenn von seinen Inhaltswörtern
// (satz_inhaltswoerter(), ohne Tätigkeitswörter) mindestens ZUORDNUNG_DOPPELT_MIN und mindestens der Anteil ZUORDNUNG_DOPPELT_ANTEIL
// (einschließlich) schon an einer früheren Stelle stehen
const ZUORDNUNG_DOPPELT_MIN = 3;
const ZUORDNUNG_DOPPELT_ANTEIL = 0.8;

/**
 * Der eine Ort einer doppelten Angabe nach BAUSTEIN_DEFINITION, für die Nachfrage (Grundsatz: Eine Nachfrage nennt Angabe und
 * Zielbaustein und lässt nie offen, dass die Angabe ganz gestrichen wird). $b ist der spätere Baustein, $b2 der frühere, $teil sagt,
 * ob $b der Stoff ist. Inhalte stehen im Stoff (HINTERGRUND), Tätigkeit und Gegenstand in der AUFGABE, ein Zweck im WOZU; Aufbau und
 * Umfang in FORM. Der andere Baustein verweist darauf oder sagt nur, was er selbst festlegt.
 */
function zuordnung_doppelt_ort(string $b, string $b2, string $teil): string
{
    $paar = "$b2>$b";
    $ort = match (true) {
        $b === $b2 => "sie steht nur einmal in $b",
        $teil === 'stoff' => 'die Inhalte stehen nur im Stoff (HINTERGRUND), ' . ($b2 === 'AUFGABE' ? 'die AUFGABE nennt nur ihr gemeinsames Thema' : "$b2 sagt nur, was der Stoff nicht sagt"),
        $paar === 'HINTERGRUND>FORM' => 'Lage und Inhalte stehen nur im HINTERGRUND, FORM verweist darauf („jeder Teil des Stoffs“)',
        $paar === 'AUFGABE>FORM' => 'Inhalte stehen nur im Stoff (HINTERGRUND), Aufbau und Umfang nur in FORM, die AUFGABE nennt Tätigkeit und Gegenstand',
        $b === 'WOZU' && $b2 === 'AUFGABE' => 'Tätigkeit und Gegenstand stehen nur in der AUFGABE, das WOZU sagt, was ich damit tue, mit dem Anlass aus meinen Eingaben; nennt keine Eingabe einen, bleibt meine Eingabe zum WOZU',
        $b2 === 'AUFGABE' => "Tätigkeit und Gegenstand stehen nur in der AUFGABE, $b sagt nur, was die AUFGABE nicht sagt, oder bleibt leer",
        $b2 === 'WOZU' => "der Zweck steht nur im WOZU, $b sagt nur, was das WOZU nicht sagt",
        default => "sie steht nur in $b2",
    };
    return "Ort: $ort";
}

/**
 * Inhaltsgleiche Doppelung in einer Zuordnung, als Befund für die eine Nachfrage (nie hart; Entscheidung eckdaten-und-form). Grundsatz: Jede
 * Angabe hat genau einen Ort im Prompt. Was davon ganz durch einen einzelnen Satz eines anderen Bausteins gedeckt ist, streicht der
 * Server schon beim Glätten (zuordnung_gedeckte_streichen(), Entscheidung passt-wenn); gemeldet wird nur, was dann noch doppelt ist. Die Meldungen
 * kommen aus zuordnung_doppelt_funde().
 */
function zuordnung_doppelt(array $z, array $w): array
{
    return array_values(array_unique(array_column(zuordnung_doppelt_funde($z, $w), 'meldung')));
}

/** Alle Einheiten des Prompts in seiner Reihenfolge, je [Baustein, Text, von der KI, Teil des Bausteins, Feld, Nummer]. */
function zuordnung_doppelt_einheiten(array $z, array $w): array
{
    $frei = implode("\n", [$z['aufgabe'], $z['wozu'], $z['lage'], ...$z['stoff'], $z['form']]);
    $eck = eckdaten_einsetzen($w, $frei);
    $e = [];
    foreach (text_saetze($z['aufgabe']) as $i => $x) { $e[] = ['AUFGABE', $x, true, 'satz', 'aufgabe', $i]; }
    foreach (text_saetze($z['wozu']) as $i => $x) { $e[] = ['WOZU', $x, true, 'satz', 'wozu', $i]; }
    foreach ([...zuordnung_feste_saetze($w), ...$eck['hintergrund']] as $i => $x) { $e[] = ['HINTERGRUND', $x, false, 'satz', 'fest', $i]; }
    foreach (text_saetze($z['lage']) as $i => $x) { $e[] = ['HINTERGRUND', $x, true, 'satz', 'lage', $i]; }
    if ($z['stoff'] !== []) { $e[] = ['HINTERGRUND', implode(', ', $z['stoff']), true, 'stoff', 'stoff', null]; }
    foreach ($eck['form'] as $i => $x) { $e[] = ['FORM', $x, false, 'satz', 'fest', $i]; }
    foreach (text_saetze($z['form']) as $i => $x) { $e[] = ['FORM', $x, true, 'satz', 'form', $i]; }
    return $e;
}

/** Wo eine Angabe aus Baustein $b schon stehen kann, je [Baustein, Text klein]: frühere Sätze desselben Bausteins einzeln, andere Bausteine ganz. */
function zuordnung_doppelt_orte(array $frueher, string $b, string $teil, array $haengt): array
{
    $orte = [];
    foreach ($frueher as [$b2, $t2, , $teil2, $feld2]) {
        // FORM greift auf, wobei die Person am meisten Hilfe braucht (zuordnen_eingabe(): „Lage für lage, form greift sie auf“): Ein
        // Satz der Lage, der eine Antwort auf diese Frage wiedergibt, ist für FORM kein früherer Ort
        if ($b === 'FORM' && $feld2 === 'lage' && array_filter($haengt, function ($h) use ($t2) {
            $wo = satz_inhaltswoerter((string)$h);
            return $wo !== [] && count(array_filter($wo, fn($v) => inhaltswort_da($v, mb_strtolower($t2)))) >= ZUORDNUNG_DOPPELT_ANTEIL * count($wo);
        }) !== []) {
            continue;
        }
        if ($b2 === $b) {
            if ($teil2 === $teil) { // im eigenen Baustein je Satz; Lage und Stoff sagen Verschiedenes (was die Person kann, was gelten soll)
                $orte[] = [$b2, mb_strtolower($t2)];
            }
        } else {
            $orte[$b2] = [$b2, trim(($orte[$b2][1] ?? '') . ' ' . mb_strtolower($t2))]; // ein anderer Baustein als Ganzes
        }
    }
    return $orte;
}

/**
 * Die Doppelungen einer Zuordnung mit Ort, für die Meldung (zuordnung_doppelt()) und das Streichen (zuordnung_gedeckte_streichen()).
 * Verglichen werden die Einheiten in der Reihenfolge des Prompts: AUFGABE, WOZU, HINTERGRUND (feste Sätze des Servers, Lage je Satz,
 * Stoff als eine Einheit), FORM (Eckdaten-Sätze des Servers, dann je Satz). Ein Satz der KI ist doppelt,
 * - wenn seine Inhaltswörter fast ganz (ZUORDNUNG_DOPPELT_MIN, ZUORDNUNG_DOPPELT_ANTEIL) schon in einem früheren Baustein stehen oder in
 *   einem einzelnen früheren Satz desselben Bausteins (im HINTERGRUND nicht Lage gegen Stoff: „ich kenne X“ und „X soll gelten“ sind
 *   zwei Angaben); Tätigkeitswörter (FORM_TAETIGKEIT) zählen nicht, sie sind keine Angabe;
 * - oder wenn ein Eckdaten-Wert mit Zahl (eckdaten_wert_da()) schon in einer früheren Einheit steht.
 * Das Thema, mit dem die Person ihr Anliegen genannt hat (Inhaltswörter von Idee und Stichwort), ist Bezug und darf in jedem Baustein
 *   stehen (S5-DOPPELT-GEGENSTAND): „Ich halte die Präsentation über Datenschutz im Büro vor der Klasse“ wiederholt nicht die AUFGABE,
 *   „vor der Klasse“ ist dort neu. Doppelt ist ein Satz darum nur, wenn außer allen Inhaltswörtern (wie oben) auch eine seiner eigenen
 *   Sachen (Hauptwörter außer dem Thema) schon dasteht; nennt er außer dem Thema nur Neues, bezieht er sich und wiederholt nicht. Ein Satz
 *   ohne eigene Sache („Ich brauche das Bewerbungsschreiben für die Lehrstelle“) zählt wie bisher.
 * Was BAUSTEIN_DOPPELT erlaubt, zählt nicht: PASST WENN prüft, was andere Bausteine sagen, und ist nie Doppelung; der Stoff darf das Thema
 * der AUFGABE genauer sagen. Doppelt ist er nur, wenn jeder seiner Einträge schon dasteht (die ganze Liste in der AUFGABE; weil die
 * AUFGABE zuerst steht, wird es am Stoff gemeldet).
 * Je Fund: meldung, feld und nr (Feld der Zuordnung und Nummer des Satzes in text_saetze(); beim Stoff nr null), satz, eckdatum (true
 * beim Eckdaten-Wert), deckend: die früheren einzelnen Einheiten eines anderen Bausteins, die den Satz ganz decken (satz_gedeckt()),
 * je [feld ('fest' für einen Satz des Servers), nr, satz].
 */
function zuordnung_doppelt_funde(array $z, array $w): array
{
    $e = zuordnung_doppelt_einheiten($z, $w);
    $taetig = '/^(?:' . FORM_TAETIGKEIT . ')(?:e|en|st|t)?$/u';
    $werte = array_values(array_filter(eckdaten_werte($w), fn($x) => isset($x['zahl'])));
    $thema = mb_strtolower(trim((string)($w['idee'] ?? '') . ' ' . (string)($w['stichwort'] ?? '')));
    $aus = [];
    foreach ($e as $k => [$b, $satz, $ki, $teil, $feld, $nr]) {
        if (!$ki) {
            continue;
        }
        $frueher = array_slice($e, 0, $k);
        foreach ($werte as $wert) { // ein Eckdaten-Wert als Angabe an zwei Orten (Entscheidung fragen)
            if (eckdaten_wert_da($wert, $satz, $w) && ($vorn = array_values(array_filter($frueher, fn($x) => eckdaten_wert_da($wert, $x[1], $w)))) !== []) {
                // liegen beide Stellen im selben Baustein, heißt der Ort „in einem der beiden Sätze“
                $ort = !$vorn[0][2] ? "der feste Satz in {$vorn[0][0]}, $b nennt den Wert nicht noch einmal" : ($vorn[0][0] === $b ? "nur in einem der beiden Sätze in $b" : "nur einmal, in {$vorn[0][0]} oder $b");
                $aus[] = ['meldung' => "$b: Eckdatum an zwei Orten („" . eckdaten_wert_text($wert) . '“); Ort: ' . $ort,
                    'feld' => $feld, 'nr' => $nr, 'satz' => $satz, 'eckdatum' => true, 'deckend' => []];
            }
        }
        $woerter = array_values(array_unique(array_filter(satz_inhaltswoerter($satz), fn($v) => !muster_match($taetig, $v))));
        if (count($woerter) < ZUORDNUNG_DOPPELT_MIN) {
            continue;
        }
        $orte = zuordnung_doppelt_orte($frueher, $b, $teil, (array)($w['haengt'] ?? []));
        // der Stoff sagt das Thema genauer (BAUSTEIN_DOPPELT), solange ein Eintrag nicht schon dasteht: doppelt nur, wenn jeder dasteht
        $eintraege = $teil === 'stoff' ? array_map('satz_inhaltswoerter', $z['stoff']) : [$woerter];
        $gedeckt = fn(array $wo, string $text) => count(array_filter($wo, fn($v) => inhaltswort_da($v, $text))) >= ZUORDNUNG_DOPPELT_ANTEIL * count($wo);
        // ohne das Thema (Bezug): die Sachen, die der Satz selbst nennt (Hauptwörter, großgeschrieben nach dem ersten Wort; ein Verb wie
        // „brauche“ ist keine Angabe); ohne eigene Sache oder ohne Thema zählen alle Wörter
        muster_match_all('/(?<=[\s(„"\/-])\p{Lu}\p{L}*/u', $satz, $gross);
        $sachen = mb_strtolower(implode(' ', $gross[0]));
        $eigen = $teil === 'satz' && $thema !== '' ? array_values(array_filter($woerter, fn($v) => !inhaltswort_da($v, $thema) && inhaltswort_da($v, $sachen))) : $woerter;
        $eigen = $eigen === [] ? $woerter : $eigen;
        foreach ($orte as [$b2, $text]) {
            $da = count(array_filter($woerter, fn($v) => inhaltswort_da($v, $text)));
            $da_eigen = count(array_filter($eigen, fn($v) => inhaltswort_da($v, $text)));
            if ($da >= ZUORDNUNG_DOPPELT_MIN && $da >= ZUORDNUNG_DOPPELT_ANTEIL * count($woerter) && $da_eigen > 0
                && array_filter($eintraege, fn($wo) => !$gedeckt($wo, $text)) === []) {
                $deckend = array_values(array_map(fn($x) => [$x[4], $x[5], $x[1]],
                    array_filter($frueher, fn($x) => $x[0] !== $b && $b !== 'AUFGABE' && satz_gedeckt($satz, $x[1], $x[0] === 'AUFGABE' ? '' : $z['aufgabe']))));
                $aus[] = ['meldung' => "$b: Angabe steht schon in $b2 („" . rtrim($satz, ' .') . '“); ' . zuordnung_doppelt_ort($b, $b2, $teil),
                    'feld' => $feld, 'nr' => $nr, 'satz' => $satz, 'eckdatum' => false, 'deckend' => $deckend];
                break;
            }
        }
    }
    return $aus;
}

/**
 * Deckt der Satz $durch den Satz $satz ganz (für das Streichen einer Doppelung, Entscheidung passt-wenn)? Ja, wenn jedes Inhaltswort von $satz
 * (satz_inhaltswoerter() ohne Tätigkeitswörter und ohne Funktionswörter aus SATZ_ERLAUBT wie „dass“; mindestens ZUORDNUNG_DOPPELT_MIN)
 * in $durch steht (inhaltswort_da()) oder im Bezug $bezug (der Gegenstand der AUFGABE, der ohnehin im Prompt bleibt), mindestens eines
 * davon in $durch selbst, jede Zahl von $satz auch in $durch und jede Grenze von $satz (ZUORDNUNG_GRENZWORT: Verneinung, „nur“,
 * „mindestens“, „höchstens“) in $durch dieselbe Art hat. Strenger als die Meldung (alle Wörter statt ZUORDNUNG_DOPPELT_ANTEIL):
 * Gestrichen wird nur, was kein Wort kostet.
 */
function satz_gedeckt(string $satz, string $durch, string $bezug = ''): bool
{
    $leer = array_flip(SATZ_ERLAUBT);
    $woerter = array_values(array_unique(array_filter(satz_inhaltswoerter($satz),
        fn($v) => !isset($leer[$v]) && !muster_match('/^(?:' . FORM_TAETIGKEIT . ')(?:e|en|st|t)?$/u', $v))));
    $klein = mb_strtolower($durch);
    $bezug = mb_strtolower($bezug);
    if (count($woerter) < ZUORDNUNG_DOPPELT_MIN || array_filter($woerter, fn($v) => !inhaltswort_da($v, $klein) && !inhaltswort_da($v, $bezug)) !== []
        || array_filter($woerter, fn($v) => inhaltswort_da($v, $klein)) === [] || array_diff(zuordnung_zahlen($satz), zuordnung_zahlen($durch)) !== []) {
        return false;
    }
    return array_filter(array_keys(ZUORDNUNG_GRENZWORT), fn($art) => grenze_da($art, $satz) && !grenze_da($art, $durch)) === [];
}

/**
 * Jede Angabe hat genau einen Ort (Entscheidung passt-wenn): Einen Satz der KI, den zuordnung_doppelt_funde() als doppelt meldet und den ein einzelner
 * Satz eines anderen Bausteins ganz deckt (satz_gedeckt()), streicht der Server beim Glätten, statt deswegen ein zweites Mal zu fragen.
 * Welcher bleibt: der im Baustein, in den die Angabe nach BAUSTEIN_DEFINITION gehört; die Gestalt der Antwort (Menge, Sprache, Stil,
 * Lösungen, Aufbau: konzept_funde() wie in der AUFGABE) gehört in FORM, sonst bleibt der frühere (Lage und Inhalte im HINTERGRUND vor FORM,
 * der Zweck im WOZU vor dem HINTERGRUND). Der frühere Satz fällt nur weg, wenn ihn umgekehrt der spätere ganz deckt; sonst trägt er mehr
 * und bleibt, und der spätere fällt nur, wenn er nicht selbst am Ort seiner Angabe steht. Ein fester Satz des Servers bleibt immer.
 * Nie gestrichen: der Stoff (Inhalte stehen dort), die AUFGABE (ihr Gegenstand ist Bezug jeder Deckung), ein Satz, auf den ein anderer
 * verweist (satz_streichbar()), der letzte Satz von WOZU und FORM und der letzte Satz der Lage, wenn sonst nichts im HINTERGRUND stünde. Gestrichen wird nur ganz, nie umgeschrieben
 * (Entscheidung eckdaten-und-form). Dazu dieselbe Sprache des Ergebnisses in Lage und FORM (sprache_doppelt()).
 */
function zuordnung_gedeckte_streichen(array $z, array $w): array
{
    $streichbar = function (array $z, string $feld, int $nr) use ($w): bool {
        if (!in_array($feld, ['wozu', 'lage', 'form'], true)) {
            return false; // die AUFGABE ist Bezug jeder Deckung (satz_gedeckt()), ihr Satz bleibt
        }
        $saetze = text_saetze((string)$z[$feld]);
        $sonst_hintergrund = zuordnung_feste_saetze($w) !== [] || $z['stoff'] !== [];
        return isset($saetze[$nr]) && (count($saetze) > 1 || $feld === 'lage' && $sonst_hintergrund) && satz_streichbar($saetze, $nr);
    };
    $gestalt = fn(string $satz) => array_filter(konzept_funde($satz, 'aufgabe'), fn($x) => $x['nach'] === 'form') !== [];
    for ($runde = 0; $runde < 12; $runde++) {
        $weg = sprache_doppelt($z, $w);
        foreach ($weg === null ? zuordnung_doppelt_funde($z, $w) : [] as $f) {
            if ($f['eckdatum'] || $f['feld'] === 'stoff') {
                continue;
            }
            foreach ($f['deckend'] as [$feld2, $nr2, $satz2]) {
                $gegenseitig = !in_array($feld2, ['fest', 'stoff', 'aufgabe'], true) && satz_gedeckt($satz2, $f['satz'], $z['aufgabe']);
                $hier_zuhause = $f['feld'] === 'form' && $gestalt($f['satz']); // $feld2 ist nie FORM: deckend ist immer ein anderer Baustein
                if ($hier_zuhause && $gegenseitig && $streichbar($z, $feld2, $nr2)) {
                    $weg = [$feld2, $nr2]; // die Gestalt der Antwort bleibt in FORM, der frühere Satz sagt nichts anderes
                } elseif (!$hier_zuhause && $streichbar($z, $f['feld'], $f['nr'])) {
                    $weg = [$f['feld'], $f['nr']];
                }
                if ($weg !== null) {
                    break 2;
                }
            }
        }
        if ($weg === null) {
            break;
        }
        $saetze = text_saetze((string)$z[$weg[0]]);
        unset($saetze[$weg[1]]);
        $z[$weg[0]] = implode(' ', $saetze);
    }
    return $z;
}

/**
 * Dieselbe Sprache des Ergebnisses (sprachen_ergebnis()) in einem Satz der Lage und in FORM (Entscheidung passt-wenn): Die Sprache ist Gestalt der Antwort
 * und hat ihren Ort in FORM (wie zuordnung_aufgabe_form()). Gestrichen wird der Satz der Lage, der sie als Sprache des Ergebnisses nennt
 * („auf Englisch“, KONZEPT_SPRACHE; „Es ist für Spanisch.“ nennt das Fach und bleibt), wenn er außer der Sprache nur den
 * Gegenstand der AUFGABE nennt („Der Blog-Post ist auf Englisch.“): Jedes seiner Inhaltswörter (satz_inhaltswoerter()) ist die Sprache
 * oder steht in der AUFGABE. Ein Satz der Lage mit eigener Angabe bleibt. Ergebnis: [Feld, Nummer] des Satzes oder null.
 */
function sprache_doppelt(array $z, array $w): ?array
{
    $sprachen = sprachen_ergebnis($w);
    $lage = text_saetze((string)$z['lage']);
    if ($sprachen === [] || $lage === [] || (zuordnung_feste_saetze($w) === [] && $z['stoff'] === [] && count($lage) < 2)) {
        return null;
    }
    $form = mb_strtolower((string)$z['form']);
    $aufgabe = mb_strtolower((string)$z['aufgabe']);
    foreach ($sprachen as $s) {
        if (!zuordnung_sache_im_text($s, $form)) {
            continue;
        }
        foreach ($lage as $i => $satz) {
            $woerter = satz_inhaltswoerter($satz);
            if (muster_match('/(?<!\\p{L})auf\\s+' . preg_quote($s, '/') . '(?!\\p{L})/iu', $satz) && satz_streichbar($lage, $i)
                && array_filter($woerter, fn($v) => !zuordnung_sache_gleich($s, $v) && !inhaltswort_da($v, $aufgabe)) === []) {
                return ['lage', $i];
            }
        }
    }
    return null;
}

/**
 * Formangaben in der AUFGABE der Zuordnung (Anzahl, Länge, Stil, Sprache, Lösungen, Aufbau), als Befund für die eine Nachfrage
 * (Entscheidung eckdaten-und-form): Nach BAUSTEIN_DEFINITION gehört alles, wie das Ergebnis aussehen soll, in FORM. Dieselbe Erkennung wie die
 * Konzept-Vermerke (konzept_funde()); der Server verschiebt nichts.
 */
function zuordnung_aufgabe_form(array $z): array
{
    $aus = [];
    foreach (konzept_funde((string)$z['aufgabe'], 'aufgabe') as $f) {
        if ($f['nach'] === 'form') {
            $aus[] = "AUFGABE: {$f['art']} gehört in FORM („{$f['stueck']}“)";
        }
    }
    return array_values(array_unique($aus));
}
