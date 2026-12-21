<?php
// Zuordnung: PASST WENN knapp, erfundenes Schulfach, leere FORM.

declare(strict_types=1);

// Wörter, die nur Teile einer Form benennen (Tabelle: Spalten, Zeilen; Liste: Punkte; Text: Abschnitte): kein neuer Inhalt
const ZUORDNUNG_FORM_TEIL = 'spalten?|zeilen?|kategorien?|abschnitte?n?|überschriften?|stichpunkte?n?|rubriken?|felder?n?|kästchen|einträge?n?|absätze?n?|dauer|umfang|länge|fließtext\p{L}*|grundlagen?|reihenfolge|abfolge|darstellung|anfang|beginn|ende|teile?n?|inhalte?n?|inhalts|aspekte?n?|platz|stoff(?:e|es|s)?';

/**
 * Befund nur, wenn die Person beim Schritt PASST WENN nichts gewählt und nichts getippt hat (Entscheidung eckdaten-und-form: mit einem gewählten
 * Punkt ist PASST WENN vollständig, die KI ergänzt nichts):
 * PASST WENN der Zuordnung hat weniger als ZUORDNUNG_PASST_MIN Prüfpunkte (Entscheidung ablauf), obwohl Stoff und Lage zusammen mindestens
 * so viele benannte Sachen haben (je Eintrag im Stoff, je Satz der Lage). Ergänzt wird nur je ein Punkt zu einer solchen Sache, nie ein
 * formaler (PASST_FORMAL) und nie einer aus FORM; gibt es weniger Sachen, bleiben es weniger Punkte, ohne Befund (keine Füllpunkte,
 * Entscheidung eckdaten-und-form). Ein Befund für den zweiten Versuch, nie ein Verwerfen. Ob ein Prüfpunkt der Zuordnung formal ist, prüft der Server nicht:
 * Eine Zahl im Prüfpunkt macht ihn nicht formal („Die Lösungen der fünf Aufgaben zeigen den Rechenweg“ prüft Inhalt). Die Grenze
 * „höchstens ein formaler Punkt, nur gewählt“ steht in der Anweisung und in BAUSTEIN_DOPPELT; am Angebot der Anfrage 4 prüft der Server
 * nur, ob genug Knöpfe eine gewählte Sache tragen (passt_inhalt_maengel(), Entscheidung passt-wenn). Ein gewählter formaler Punkt, der ein Merkmal aus
 * FORM prüft, ist keine Doppelung (zuordnung_doppelt()).
 */
function zuordnung_passt_knapp(array $z, array $w = []): array
{
    if (passt_angetippt($w) !== [] || passt_getippt_punkte($w) !== []) {
        return []; // gewählt oder getippt (ein getipptes Ziel zählt nicht, passt_ziel()): PASST WENN ist vollständig, die KI ergänzt nichts (Entscheidung eckdaten-und-form)
    }
    // ein getipptes Ziel, das die Zuordnung als Tatsache der Antwort zum Prüfpunkt gemacht hat (zuordnen.txt), ist getippt
    $pw = mb_strtolower(implode(' ', array_map('strval', (array)($z['passt_wenn'] ?? []))));
    if ($pw !== '' && array_filter(passt_getippt($w), fn($p) => muster_match('/\p{L}{5,}/u', zuordnung_ohne_gespraech((string)$p)) === 1 && passt_punkt_traegt((string)$p, $pw, 1)) !== []) { // mindestens ein Inhaltswort
        return [];
    }
    $sachen = count(array_filter(array_map('strval', (array)($z['stoff'] ?? [])), fn($x) => trim($x) !== ''))
        + (trim((string)($z['lage'] ?? '')) !== '' ? count(text_saetze((string)$z['lage'])) : 0);
    return count($z['passt_wenn']) < ZUORDNUNG_PASST_MIN && $sachen >= ZUORDNUNG_PASST_MIN ? ['PASST WENN: weniger als ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte'] : [];
}

// Schulfächer (österreichische Gegenstände und gängige Kurzformen), eine Quelle für schulfach_erfunden(). Je Fach:
// 'eindeutig' = Namen, die im Prompt immer das Fach meinen (großgeschrieben, auch als Anfang einer Zusammensetzung: „Biologietest“);
// 'kurz' = Kurzformen, die nur allein oder vor einem Schulwort zählen („Bio“, „Bio-Test“, nicht „Bio-Joghurt“);
// 'mehrdeutig' = Namen, die auch ein gewöhnliches Wort sind („eine Geschichte“, „auf Deutsch“): Sie zählen nur mit Fachbezug
// („in Geschichte“, „für Englisch“) oder vor einem Schulwort („Deutschunterricht“, „Englisch-Schularbeit“);
// 'beleg' = was in den Eingaben dasselbe Fach belegt, als ganzes Wort (Wortfamilie und Kürzel: „bio“, „bu“, „gw“, „reli“).
const SCHULFAECHER = [
    ['eindeutig' => 'Biologie', 'kurz' => 'Bio', 'mehrdeutig' => '', 'beleg' => 'bio\p{L}*|bu|biu|bus'],
    ['eindeutig' => 'Mathematik', 'kurz' => 'Mathe', 'mehrdeutig' => '', 'beleg' => 'math\p{L}*|mat|m|am'],
    ['eindeutig' => 'Chemie', 'kurz' => '', 'mehrdeutig' => '', 'beleg' => 'chem\p{L}*|ch'],
    ['eindeutig' => 'Physik', 'kurz' => '', 'mehrdeutig' => '', 'beleg' => 'phys\p{L}*|ph'],
    ['eindeutig' => 'Geografie|Geographie|Erdkunde', 'kurz' => 'Geo', 'mehrdeutig' => '', 'beleg' => 'geo\p{L}*|erdkunde\p{L}*|gw|gwk|gwb'],
    ['eindeutig' => 'Politische Bildung', 'kurz' => '', 'mehrdeutig' => 'Geschichte|Geschichts', 'beleg' => 'ge?s?ch?icht\p{L}*|gs|gsk|gspb|gp|ggp|pb|politi\p{L}*|history'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Deutsch', 'beleg' => 'deutsch\p{L}*|d|dt|german'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Englisch', 'beleg' => 'engl\p{L}*|e|en|english'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Französisch', 'beleg' => 'franz\p{L}*|f|fr|french'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Italienisch', 'beleg' => 'ital\p{L}*|it'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Spanisch', 'beleg' => 'span\p{L}*|sp|spa'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Latein', 'beleg' => 'latein\p{L}*|lat|l'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Russisch', 'beleg' => 'russ\p{L}*|ru'],
    ['eindeutig' => 'Informatik|Digitale Grundbildung', 'kurz' => '', 'mehrdeutig' => '', 'beleg' => 'info\p{L}*|inf|edv|it|digi\p{L}*|dgb|grundbildung'],
    ['eindeutig' => 'Musikerziehung', 'kurz' => '', 'mehrdeutig' => 'Musik', 'beleg' => 'musik\p{L}*|me|mu'],
    ['eindeutig' => 'Bildnerische Erziehung|Kunst und Gestaltung', 'kurz' => '', 'mehrdeutig' => 'Kunst', 'beleg' => 'bild\p{L}*|be|bne|kunst\p{L}*|zeichnen'],
    ['eindeutig' => 'Bewegung und Sport|Leibesübungen', 'kurz' => '', 'mehrdeutig' => 'Sport|Turnen|Turn', 'beleg' => 'sport\p{L}*|turn\p{L}*|bsp|leibes\p{L}*'],
    ['eindeutig' => 'Religionsunterricht', 'kurz' => 'Reli', 'mehrdeutig' => 'Religion', 'beleg' => 'reli\p{L}*|rk|rel'],
    ['eindeutig' => '', 'kurz' => '', 'mehrdeutig' => 'Ethik', 'beleg' => 'ethik\p{L}*|eth'],
    ['eindeutig' => 'Psychologie und Philosophie', 'kurz' => '', 'mehrdeutig' => 'Psychologie|Philosophie', 'beleg' => 'psych\p{L}*|philo\p{L}*|pup|pp'],
    ['eindeutig' => 'Technisches Werken|Textiles Werken|Technik und Design', 'kurz' => '', 'mehrdeutig' => 'Werken', 'beleg' => 'werk\p{L}*|tw|tex\p{L}*|td|techni\p{L}*'],
    ['eindeutig' => 'Ernährung und Haushalt|Ernährungslehre', 'kurz' => '', 'mehrdeutig' => 'Ernährung|Ernährungs', 'beleg' => 'ernähr\p{L}*|eh|haushalt\p{L}*'],
    ['eindeutig' => 'Rechnungswesen', 'kurz' => 'ReWe', 'mehrdeutig' => '', 'beleg' => 'rechnungsw\p{L}*|rewe|rw|buchhalt\p{L}*|buchung\p{L}*'],
    ['eindeutig' => 'Betriebswirtschaft|BWL', 'kurz' => '', 'mehrdeutig' => '', 'beleg' => 'betriebsw\p{L}*|bwl|bw|bwp|bwk'],
    ['eindeutig' => 'Volkswirtschaft|VWL', 'kurz' => '', 'mehrdeutig' => '', 'beleg' => 'volksw\p{L}*|vwl|vw'],
];
// Wörter, vor denen eine Kurzform oder ein mehrdeutiger Name als Schulfach zählt („Bio-Test“, „Geschichteschularbeit“)
const SCHULFACH_SCHULWORT = '-?(?i:test|schularbeit|stunde|unterricht|lehrer|professor|prüfung|matura|referat|hausübung|heft|lernzielkontrolle|mitarbeit|aufgabe)';
// Fachbezug vor einem mehrdeutigen Namen („in Geschichte“, „für das Fach Deutsch“), nicht „auf Deutsch“ oder „eine Geschichte“
const SCHULFACH_BEZUG = '(?<!\p{L})(?:in|im|für|aus|zum|zur|Fach|Gegenstand|Schulfach|Unterrichtsfach)\s+(?:(?:den|das|dem|die|der)\s+)?(?:(?:Fach|Gegenstand)\s+)?';

/**
 * Schulfächer im Text, die in keiner Eingabe stehen (SCHULFAECHER), wie sie im Text stehen; leer, wenn alles belegt ist.
 * Belegt ist ein Fach, wenn ein Wort seines Belegs in $eingaben steht oder ein Wort der Eingaben bis auf zwei Buchstaben einem
 * seiner Namen gleicht (Tippfehler: „gechichte“, „biologi“). Für die Zuordnung und den hintergrund_satz der ersten Anfrage.
 */
function schulfach_erfunden(string $text, string $eingaben): array
{
    muster_match_all('/\p{L}+/u', mb_strtolower($eingaben), $ew);
    $aus = [];
    foreach (SCHULFAECHER as $f) {
        $muster = [];
        if ($f['eindeutig'] !== '') {
            $muster[] = '(?<![\p{L}-])(?:' . $f['eindeutig'] . ')\p{L}*';
        }
        if ($f['kurz'] !== '') {
            $muster[] = '(?<![\p{L}-])(?:' . $f['kurz'] . ')(?=' . SCHULFACH_SCHULWORT . '|(?![\p{L}-]))\p{L}*';
        }
        if ($f['mehrdeutig'] !== '') {
            $muster[] = '(?<![\p{L}-])(?:' . $f['mehrdeutig'] . ')' . SCHULFACH_SCHULWORT . '\p{L}*';
            $muster[] = SCHULFACH_BEZUG . '\K(?:' . $f['mehrdeutig'] . ')(?![\p{L}-])';
        }
        if (!muster_match_all('/' . implode('|', $muster) . '/u', $text, $treffer)) {
            continue;
        }
        if (muster_match('/(?<!\p{L})(?:' . $f['beleg'] . ')(?!\p{L})/u', mb_strtolower($eingaben))) {
            continue;
        }
        $namen = array_map('mb_strtolower', muster_split('/\|/u', implode('|', array_filter([$f['eindeutig'], $f['mehrdeutig']]))) ?: []);
        $vertippt = array_filter($ew[0], fn($w) => mb_strlen($w) >= 5
            && array_filter($namen, fn($n) => !str_contains($n, ' ') && levenshtein($w, $n) <= 2) !== []);
        if ($vertippt === []) {
            array_push($aus, ...$treffer[0]);
        }
    }
    return array_values(array_unique($aus));
}

// FORM ohne Füllsätze (prompts/zuordnen.txt, KURZ UND SAUBER): Wörter ohne eigenen Inhalt in einem FORM-Satz und leere Stilwörter
const FORM_FUELLWORT = ['antwort', 'ergebnis', 'soll', 'sollen', 'sollte', 'sollst', 'enthält', 'enthalten', 'enthalte', 'umfasst', 'umfassen', 'umfasse',
    'besteht', 'bestehen', 'halte', 'gestalte', 'achte', 'darauf', 'angaben', 'inhalte', 'inhalt', 'alle', 'allen', 'alles', 'dabei', 'sowie',
    'außerdem', 'immer', 'jeweils', 'folgende', 'folgenden', 'genannten', 'gewählten', 'diese', 'dieser', 'dieses', 'diesen', 'deine', 'deiner',
    'muss', 'müssen', 'sein', 'sind', 'wird', 'werden', 'haben', 'geben', 'mach', 'mache', 'insgesamt', 'darin', 'davon'];
const FORM_STILWORT_LEER = 'klar|klare[nmrs]?|klarer|klarheit|übersichtlich\p{L}*|verständlich\p{L}*|gut|gute[nmrs]?|ansprechend\p{L}*|sauber\p{L}*|ordentlich\p{L}*|strukturiert\p{L}*|anschaulich\p{L}*|präzise?[nmrs]?';

/**
 * Die Inhaltswörter eines Satzes, klein, in ihrer Reihenfolge: Zahlen und Wörter ab vier Buchstaben ohne FORM_FUELLWORT, DEUTEN_STOPPWORT
 * und leere Stilwörter (FORM_STILWORT_LEER). Die eine Zerlegung für den Vergleich ganzer Sätze: Füllsatz (zuordnung_form_leer()) und
 * Doppelung (zuordnung_doppelt()).
 */
function satz_inhaltswoerter(string $satz): array
{
    $leer = array_flip([...FORM_FUELLWORT, ...DEUTEN_STOPPWORT]);
    muster_match_all('/\p{L}+|\d+/u', mb_strtolower($satz), $x);
    return array_values(array_filter($x[0], fn($v) => muster_match('/^\d/u', $v)
        || mb_strlen($v) >= 4 && !isset($leer[$v]) && !muster_match('/^(?:' . FORM_STILWORT_LEER . ')$/u', $v)));
}

/** Steht ein Inhaltswort (satz_inhaltswoerter()) im Text $klein (klein)? Eine Zahl als ganze Zahl, ein Wort mit seinen ersten fünf Buchstaben, auch in einer Zusammensetzung. */
function inhaltswort_da(string $wort, string $klein): bool
{
    return muster_match('/^\d/u', $wort) ? muster_match('/(?<!\d)' . $wort . '(?!\d)/u', $klein) === 1
        : str_contains($klein, mb_strlen($wort) >= 5 ? mb_substr($wort, 0, 5) : $wort);
}

/**
 * Füllsätze in FORM der Zuordnung, als Befund für den zweiten Versuch (nie hart): ein Satz, dessen Inhaltswörter (satz_inhaltswoerter())
 * alle schon in einem anderen FORM-Satz stehen („Die Antwort soll die Stichpunkte umfassen.“) oder der keines hat („Halte die Angaben
 * klar und übersichtlich.“). Im Befund stehen die Wörter des Satzes ab fünf Buchstaben. Ein einzelnes Stilwort in einem Satz mit
 * Festlegung ist kein Befund (Entscheidung ablauf).
 */
function zuordnung_form_leer(array $z): array
{
    $saetze = text_saetze((string)$z['form']);
    $aus = [];
    foreach ($saetze as $i => $s) {
        $rest = mb_strtolower(implode(' ', array_diff_key($saetze, [$i => true])));
        $neu = array_filter(satz_inhaltswoerter($s), fn($v) => !inhaltswort_da($v, $rest));
        if ($neu === []) {
            muster_match_all('/\p{L}{5,}/u', $s, $lang);
            $aus[] = 'FORM: Satz ohne neue Festlegung („' . implode(' ', $lang[0]) . '“)';
        }
    }
    return array_values(array_unique($aus));
}
