<?php
// Antworten der KI absichern: Erfundenes streichen, Vorschläge kürzen.

declare(strict_types=1);

/** Was vor der Prüfung feststeht: Code-Reste, unbelegte eigene Arbeit, Angabe und Kind; ein zur Idee passender AUFGABE-Vorschlag rückt nach vorn. */
function antwort_bereinigen(array $a, string $kontext): array
{
    // Code-Reste (code_rest()) fallen ganz weg, auch der letzte Vorschlag: Kein Knopf zeigt Code. Fehlt danach ein Knopf, wo die
    // Seite einen braucht, fragt api.php neu oder meldet einen Fehler (vorschlaege_fehlen()).
    foreach ($a as $feld => $f) {
        if (is_array($f) && is_array($f['vorschlaege'] ?? null)) {
            $rest = array_filter($f['vorschlaege'], fn($v) => code_rest($v['knopf'] . ' ' . $v['satz']));
            if ($rest !== []) {
                $a[$feld]['vorschlaege'] = array_values(array_diff_key($f['vorschlaege'], $rest));
                $a[$feld]['empfohlen'] = isset($rest[0]) ? false : ($f['empfohlen'] ?? false);
            }
        }
    }
    if (is_string($a['eigener_text'] ?? null) && trim($a['eigener_text']) !== '' && !eigener_text_belegt($a['eigener_text'], $kontext)) {
        $a['eigener_text'] = '';
    }
    if (array_key_exists('angabe', $a)) { // Knopf „Ja, <angabe>“ in der Frage nach dem Blatt, im Prompt „<Angabe> füge ich unter diesem Prompt ein“
        $a['angabe'] = angabe_wortgruppe($a['angabe']);
    }
    if (array_key_exists('kind', $a)) { // Klassen-Satz in der Kind-Form (Entscheidung klassenwahl-und-lehrplan); nur, wenn die Person ihr Kind selbst nennt
        $k = kind_wortgruppe($a['kind']);
        $a['kind'] = $k !== '' && muster_match('/(?<!\p{L})' . KIND_BELEG[explode(' ', mb_strtolower($k), 2)[1]] . '(?!\p{L})/iu', $kontext) ? $k : '';
    }
    // der erste AUFGABE-Vorschlag folgt der Idee (aufgabe_passend()): passt er nicht, ein anderer aber schon, rückt dieser nach vorn
    $av = $a['aufgabe']['vorschlaege'] ?? [];
    if ($av !== [] && !aufgabe_passend($av[0], $kontext)) {
        foreach ($av as $i => $v) {
            if (aufgabe_passend($v, $kontext)) {
                array_splice($av, $i, 1);
                $a['aufgabe']['vorschlaege'] = [$v, ...$av];
                break;
            }
        }
    }
    return $a;
}

/**
 * Ordnet die Mängel (antwort_maengel()) danach, was mit dem Vorschlag geschieht; ein satz mit mehr als seinem knopf wird gleich ersetzt.
 * Ergebnis: [$a, PASST WENN, Platzhalter in INHALTE, zweites Dateiformat, Widerspruch je Feld, erfundene Lage je Feld], je Nummer => true.
 */
function antwort_maengel_ordnen(array $a, array $maengel): array
{
    [$weg, $platzhalter, $format, $widerspruch, $erfunden] = [[], [], [], [], []];
    foreach ($maengel as $mangel) {
        if (muster_match('/^(\w+) (\d+): satz mehr als knopf/u', $mangel, $t)) {
            $a[$t[1]]['vorschlaege'][(int)$t[2] - 1]['satz'] = $a[$t[1]]['vorschlaege'][(int)$t[2] - 1]['knopf'];
        } elseif (muster_match('/^passt_wenn (\d+): (?:nicht|kein Prompt-Satz|wiederholt nur|doppelt)/u', $mangel, $t)) {
            $weg[(int)$t[1] - 1] = true; // Entscheidung fragen: eine wiederholte Zahl aus FORM oder den Eckdaten und ein doppelter Punkt fallen auch weg
        } elseif (muster_match('/^(\w+) (\d+): Zahl widerspricht/u', $mangel, $t)) {
            $widerspruch[$t[1]][(int)$t[2] - 1] = true;
        } elseif (muster_match('/^inhalte (\d+): Platzhalter/u', $mangel, $t)) {
            $platzhalter[(int)$t[1] - 1] = true;
        } elseif (muster_match('/^form (\d+): zweites Dateiformat/u', $mangel, $t)) {
            $format[(int)$t[1] - 1] = true;
        } elseif (muster_match('/^(haengt) (\d+): (?:erfundene Angabe|Verweis ohne Inhalt)/u', $mangel, $t)) {
            $erfunden[$t[1]][(int)$t[2] - 1] = true;
        }
    }
    return [$a, $weg, $platzhalter, $format, $widerspruch, $erfunden];
}

/**
 * Baustein-Konzept: Was in einen anderen Baustein gehört, wird aus knopf und satz geschnitten („Erstell mir 10 Quizfragen“
 * -> „Erstell mir Quizfragen“); bleibt zu wenig, fällt der Vorschlag weg (api.php fragt vorher neu und füllt auf).
 */
function antwort_konzept_schneiden(array $a): array
{
    foreach (['aufgabe', 'haengt', 'wozu', 'form', 'passt_wenn'] as $feld) {
        $raus = [];
        foreach ($a[$feld]['vorschlaege'] ?? [] as $i => $v) {
            $funde = konzept_funde($v['knopf'] . '. ' . $v['satz'], $feld);
            if ($funde === []) {
                continue;
            }
            foreach ($funde as $x) {
                foreach (['knopf', 'satz'] as $k) {
                    $v[$k] = konzept_ohne($v[$k], $x['stueck'], $x['rest']);
                }
            }
            $v['satz'] = $v['satz'] !== '' && !muster_match('/[.!?]$/u', $v['satz']) ? $v['satz'] . '.' : $v['satz'];
            if (!konzept_inhalt($v['knopf'], 'knopf') || !konzept_inhalt($v['satz'], $feld) || konzept_funde($v['knopf'] . '. ' . $v['satz'], $feld) !== []) {
                $raus[$i] = true;
                continue;
            }
            $a[$feld]['vorschlaege'][$i] = $v;
        }
        $a = vorschlaege_streichen($a, $feld, $raus);
    }
    return $a;
}

/** Der hintergrund_satz ohne Wunsch nach dem Ergebnis und ohne erfundene Angaben. */
function antwort_hintergrund_pruefen(array $a, string $kontext): array
{
    if (is_string($a['hintergrund_satz'] ?? null) && muster_match('/' . KONZEPT_WUNSCH . '/iu', $a['hintergrund_satz'])) {
        // „Ich brauche einen Lernplan für Geschichte.“: der Wunsch steht in der AUFGABE; Fach, Termin und Sprache bleiben, der Rest fällt weg
        $a['hintergrund_satz'] = muster_match('/(?<!\p{L})für\s+(\p{Lu}[\p{L}-]+)/u', $a['hintergrund_satz'], $fach) && !muster_match('/' . KONZEPT_EINHEIT . '/iu', $fach[1])
            ? 'Es geht um ' . $fach[1] . '.' : '';
    }
    // Erfundene Angaben im hintergrund_satz: Ein Termin oder Anlass, den die Person nicht getippt hat, verwirft den ganzen Satz (er
    // steht auf keinem Fragebildschirm und lässt sich nicht abwählen; ein Satz ohne die Angabe wäre oft ein Bruchstück)
    // dasselbe für ein Schulfach, das die Person nicht genannt hat (schulfach_erfunden())
    if (is_string($a['hintergrund_satz'] ?? null) && (hintergrund_erfunden($a['hintergrund_satz'], $kontext) !== []
        || schulfach_erfunden($a['hintergrund_satz'], $kontext) !== [])) {
        $a['hintergrund_satz'] = '';
    }
    return $a;
}

/** Erfundene Termine: Zeitangaben in WOZU nur, wenn die Person sie genannt hat. Die Zeitangabe fällt weg, der Rest bleibt. */
function antwort_termine_kuerzen(array $a, string $kontext): array
{
    $zeitwoerter = 'heute|morgen|übermorgen|montag|dienstag|mittwoch|donnerstag|freitag|samstag|sonntag|wochenende|nächste\p{L}*\s+woche';
    $fremd = [];
    if (muster_match_all('/(?<!\p{L})(' . $zeitwoerter . ')(?!\p{L})/iu', implode(' ', array_map(fn($v) => $v['knopf'] . ' ' . $v['satz'], $a['wozu']['vorschlaege'] ?? [])), $z)) {
        foreach ($z[1] as $w) {
            if (!muster_match('/(?<!\p{L})' . preg_quote(mb_strtolower($w), '/') . '(?!\p{L})/u', mb_strtolower($kontext))) {
                $fremd[mb_strtolower($w)] = preg_quote(mb_strtolower($w), '/');
            }
        }
    }
    if ($fremd === []) {
        return $a;
    }
    $fremd = implode('|', $fremd);
    return vorschlaege_kuerzen($a, 'wozu', '/(?<!\p{L})(' . $fremd . ')(?!\p{L})/iu',
        '/\s*(?:schon\s+|bereits\s+)?(?:am|bis|ab|für|zum|vor|übers|über|kommende\p{L}*|diese\p{L}*)?\s*(?:dem|den|das)?\s*(?:kommende\p{L}*\s+)?(?<!\p{L})(?:' . $fremd . ')(?!\p{L})/iu');
}

/**
 * Ersetzt jeden satz, der mehr enthält als sein knopf, durch den knopf: Im Prompt steht nur, was auf dem Knopf stand.
 * PASST-WENN-Vorschläge, die sich nicht mit Ja oder Nein prüfen lassen oder kein Prompt-Satz sind (passt_vorschlag_bruch(), $vorlage:
 * die Eingaben der Person, ohne Angabe $kontext), fallen weg; träfe es alle, bleiben alle stehen (vorschlaege_streichen()).
 * Eine eigene Arbeit (eigener_text) ohne Beleg in der Eingabe fällt weg (eigener_text_belegt()).
 */
function antwort_absichern(array $a, array $schema, string $kontext, ?string $vorlage = null): array
{
    $a = antwort_bereinigen($a, $kontext);
    [$a, $weg, $platzhalter, $format, $widerspruch, $erfunden] = antwort_maengel_ordnen($a, antwort_maengel($a, $schema, $kontext, $vorlage));
    // ein INHALTE-Vorschlag ohne Angabe fällt weg (api.php fragt vorher neu und füllt auf)
    $a = vorschlaege_streichen($a, 'inhalte', $platzhalter);
    // ein zweites Dateiformat fällt weg (api.php fragt vorher neu und füllt auf); ein Widerspruch zu einer getippten Zahl in FORM im selben
    // Zug, sonst träfe der spätere Strich nach dem Nachrücken den falschen Vorschlag
    $a = vorschlaege_streichen($a, 'form', $format + ($widerspruch['form'] ?? []));
    unset($widerspruch['form']);
    // erfundene Lage fällt ganz weg, auch der letzte Vorschlag: Die Schritte sind freiwillig, selbst schreiben geht immer
    foreach ($erfunden as $feld => $raus) {
        $a[$feld]['vorschlaege'] = array_values(array_diff_key($a[$feld]['vorschlaege'], $raus));
    }
    foreach ($widerspruch as $feld => $raus) { // ein Vorschlag gegen eine getippte Zahl fällt weg (api.php fragt vorher neu und füllt auf)
        $a = $feld === 'passt_wenn' ? $a : vorschlaege_streichen($a, $feld, $raus);
        $weg += $feld === 'passt_wenn' ? $raus : [];
    }
    // „Rechenweg“ nur, wenn es um Mathe geht (in PASST WENN und FORM)
    if (!muster_match('/' . MUSTER_MATHE . '/iu', $kontext)) {
        foreach ($a['passt_wenn']['vorschlaege'] ?? [] as $i => $v) {
            if (muster_match('/rechenweg/iu', $v['knopf'] . ' ' . $v['satz'])) {
                $weg[$i] = true;
            }
        }
        $a = vorschlaege_kuerzen($a, 'form', '/rechenweg/iu',
            '/(?:\s*,)?\s*(?:mit|und|samt|inkl\.?|inklusive|plus)?\s*(?:dem|den|einem|vollständigem|ganzem|ausführlichem)?\s*\p{L}*rechenweg\p{L}*/iu');
    }
    if (isset($a['umfang'])) {
        $a['umfang'] = umfang_bereinigen($a['umfang'], (string)$vorlage);
    }
    $a = antwort_konzept_schneiden($a);
    if ($weg !== []) {
        $a = vorschlaege_streichen($a, 'passt_wenn', $weg);
    }
    return antwort_termine_kuerzen(antwort_hintergrund_pruefen($a, $kontext), $kontext);
}

// Termine und Anlässe, die im hintergrund_satz nur stehen dürfen, wenn die Person sie getippt hat: Muster im Satz => Muster, das in
// der Eingabe dasselbe belegt (auch als Kürzel oder verwandtes Wort: „sa“ für Schularbeit, „hü“ für Hausübung)
const HINTERGRUND_ANGABEN = [
    'heute' => 'heute', 'übermorgen' => 'übermorgen', 'morgen' => 'morgen',
    'montag' => 'montag|mo', 'dienstag' => 'dienstag|di', 'mittwoch' => 'mittwoch|mi', 'donnerstag' => 'donnerstag|do',
    'freitag' => 'freitag|fr', 'samstag' => 'samstag|sa', 'sonntag' => 'sonntag|so',
    '(?:nächste|kommende|diese|übernächste)\p{L}*\s+woche|wochenende|in\s+\S+\s+(?:tagen|wochen)' => 'woche\p{L}*|\p{L}*tag\p{L}*',
    'jänner|januar|februar|feber|märz|april|mai|juni|juli|august|september|oktober|november|dezember' => 'jänner|januar|februar|feber|märz|april|mai|juni|juli|august|september|oktober|november|dezember',
    '\d{1,2}\.\s*\d{1,2}\.?' => '\d{1,2}\.\s*\d{1,2}',
    '\p{L}*(?:semester|schuljahr|ferien|zeugnis)\p{L}*' => '\p{L}*(?:semester|schuljahr|ferien|zeugnis)\p{L}*',
    '\p{L}*(?:test|schularbeit|prüfung|klausur|matura|lernzielkontrolle)\p{L}*' => '\p{L}*(?:test|schularbeit|schuarbeit|prüfung|klausur|matura|lernziel)\p{L}*|sa|lzk|exam\p{L}*|quiz\p{L}*',
    '\p{L}*(?:referat|präsentation|vortrag)\p{L}*' => '\p{L}*(?:referat|präsentation|vortrag|folie)\p{L}*|präsi|ppt|powerpoint',
    '\p{L}*(?:abgabe|hausübung|hausaufgabe|frist|termin)\p{L}*' => '\p{L}*(?:abgab|hausüb|hausaufg|frist|termin)\p{L}*|hü|deadline',
];

/**
 * Termine und Anlässe im hintergrund_satz, die nicht in der Eingabe der Person stehen (HINTERGRUND_ANGABEN): Wochentage, „morgen“,
 * „nächste Woche“, Monate, Datumsangaben, Schuljahr und Ferien, Tests und Schularbeiten, Referate, Abgaben. Leer, wenn alles belegt ist.
 * Belegt heißt: ein Wort derselben Angabe steht irgendwo in der Eingabe ($kontext), als ganzes Wort oder Teil einer Zusammensetzung.
 */
function hintergrund_erfunden(string $satz, string $kontext): array
{
    $aus = [];
    foreach (HINTERGRUND_ANGABEN as $im_satz => $beleg) {
        if (muster_match('/(?<![\p{L}\d])(?:' . $im_satz . ')(?![\p{L}\d])/iu', $satz, $x)
            && !muster_match('/(?<![\p{L}\d])(?:' . $beleg . ')(?![\p{L}\d])/iu', $kontext)) {
            $aus[] = mb_strtolower($x[0]);
        }
    }
    return $aus;
}

/**
 * Schneidet aus den Vorschlägen das Teilstück, das nicht passt ($ausschnitt), statt den ganzen Vorschlag zu streichen;
 * so bleiben es drei Knöpfe. Gestrichen wird ein Vorschlag nur, wenn danach weniger als zwei Wörter bleiben,
 * er einem anderen gleicht oder das Wort noch drinsteht.
 */
function vorschlaege_kuerzen(array $a, string $feld, string $treffer, string $ausschnitt): array
{
    $weg = [];
    $gesehen = [];
    foreach ($a[$feld]['vorschlaege'] ?? [] as $i => $v) {
        if (!muster_match($treffer, $v['knopf'] . ' ' . $v['satz'])) {
            $gesehen[mb_strtolower($v['knopf'])] = true;
            continue;
        }
        $neu = [];
        $anfang = false; // am Satzanfang bliebe ein Rest ohne Anfang („Morgen ist der Test“ -> „ist der Test“)
        foreach (['knopf', 'satz'] as $k) {
            if (muster_match($ausschnitt, $v[$k], $x, PREG_OFFSET_CAPTURE) && trim(substr($v[$k], 0, $x[0][1])) === '') {
                $anfang = true;
            }
            $t = (string)muster_replace($ausschnitt, '', $v[$k]);
            $t = trim((string)muster_replace(['/\s+([,.!?])/u', '/,\s*([.!?]|$)/u', '/^\s*,\s*/u', '/\s{2,}/u'], ['$1', '$1', '', ' '], $t));
            $neu[$k] = $t;
        }
        $neu['satz'] = muster_match('/[.!?]$/u', $neu['satz']) || $neu['satz'] === '' ? $neu['satz'] : $neu['satz'] . '.';
        $woerter = fn($x) => muster_match_all('/\p{L}+/u', $x);
        if ($anfang || $woerter($neu['knopf']) < 2 || $woerter($neu['satz']) < 2 || muster_match($treffer, $neu['knopf'] . ' ' . $neu['satz'])
            || isset($gesehen[mb_strtolower($neu['knopf'])])) {
            $weg[$i] = true;
            continue;
        }
        $gesehen[mb_strtolower($neu['knopf'])] = true;
        $a[$feld]['vorschlaege'][$i] = $neu + $v;
    }
    return vorschlaege_streichen($a, $feld, $weg);
}

/** Streicht die Vorschläge mit diesen Nummern, solange einer bleibt; fällt der erste weg, ist keiner mehr empfohlen. */
function vorschlaege_streichen(array $a, string $feld, array $weg): array
{
    if ($weg === [] || count($weg) >= count($a[$feld]['vorschlaege'] ?? [])) {
        return $a;
    }
    $a[$feld]['vorschlaege'] = array_values(array_diff_key($a[$feld]['vorschlaege'], $weg));
    if (isset($weg[0]) && isset($a[$feld]['empfohlen'])) {
        $a[$feld]['empfohlen'] = false;
    }
    return $a;
}
