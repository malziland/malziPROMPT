<?php
// Zuordnung: Sprache des Ergebnisses, Stichwort, Kürzel.

declare(strict_types=1);

/** Die Sprachen des Ergebnisses, die ein Text nennt, klein (die beiden Fälle in sprachen_ergebnis()). */
function sprachen_genannt(string $t, string $aufgabe): array
{
    $hier = [];
    if (muster_match_all('/' . KONZEPT_SPRACHE . '/iu', $t, $a)) {
        foreach ($a[0] as $x) {
            $hier[] = mb_strtolower((string)muster_replace('/^auf\s+/iu', '', $x));
        }
    }
    muster_match_all('/(?<!\p{L})(' . SPRACHEN . ')(?:e[nmrs]?)?(?:\s+|\s*-\s*|(?=\p{L}{4}))(\p{L}+)/iu', $t, $b, PREG_SET_ORDER);
    foreach ($b as [, $sprache, $wort]) {
        if (mb_strlen($wort) >= 4 && !muster_match('/^' . SCHULFACH_SCHULWORT . '/u', $wort) && zuordnung_sache_im_text($wort, $aufgabe)) {
            $hier[] = mb_strtolower($sprache);
        }
    }
    return $hier;
}

/**
 * Die Sprachen des Ergebnisses, die eine Eingabe der Person nennt (zuordnung_eingaben(), mit der Idee), klein, ohne Deutsch (der Prompt
 * ist deutsch, das ist ohnehin die Sprache der Antwort). Entscheidungsregel, nur Struktur (SPRACHEN, SCHULFACH_SCHULWORT):
 * - „auf“ vor der Sprache (KONZEPT_SPRACHE: „auf Englisch“): immer die Sprache des Ergebnisses;
 * - die Sprache als Eigenschaft eines Worts direkt dahinter, getrennt, mit Bindestrich oder zusammengeschrieben („englisch presentation“,
 *   „englische Präsentation“, „Englisch-Präsentation“), wenn dieses Wort dieselbe Sache ist wie ein Wort der AUFGABE (zuordnung_sache_im_text():
 *   das, woran die KI arbeitet) und kein Schulwort (SCHULFACH_SCHULWORT: „Englisch-Schularbeit“, „Englischtest“, „Englisch-Referat“).
 * Keine Sprache des Ergebnisses ist das Schulfach: mit Fachbezug („für Englisch“, „in Englisch“), vor einem Schulwort, ohne Wort dahinter
 * („vokabeln lernen englisch“) oder vor einem Wort, das nicht in der AUFGABE steht („englisch vokabeln“ bei einem Lernplan).
 */
function sprachen_ergebnis(array $w): array
{
    $aufgabe = (string)($w['aufgabe'] ?? '');
    $aus = [];
    // in der Reihenfolge der Eingaben (Idee zuerst): Nennt eine spätere Eingabe mit einer Korrektur („nein doch lieber auf deutsch“) eine
    // Sprache des Ergebnisses, ist jede frühere überholt, wie bei eckdaten_ersetzt(); Deutsch zählt dafür mit
    foreach (zuordnung_eingaben($w) as $t) {
        $hier = sprachen_genannt($t, $aufgabe);
        $korrektur = muster_match('/' . GETIPPT_KORREKTUR . '/iu', $t) === 1 || muster_match('/' . GETIPPT_KORREKTUR_ANFANG . '/iu', $t) === 1;
        // nach einem Korrekturwort ist auch eine Sprache ohne „auf“ die neue Sprache des Ergebnisses („nein lieber deutsch“)
        if ($korrektur && muster_match_all('/(?<!\p{L})(?:lieber|doch|eher|nein|sondern|eigentlich)\s+(?:(?:auf|in)\s+)?(' . SPRACHEN . ')(?!\p{L})/iu', $t, $neu_sp)) {
            $hier = array_values(array_unique([...$hier, ...array_map('mb_strtolower', $neu_sp[1])]));
        }
        // nennt ein Satzteil nur die Sache, woran die KI arbeitet (keine andere Sache außer Sprachen, Füll- und Korrekturwörtern)
        $nur_sache = fn(string $teil) => array_filter(satz_inhaltswoerter($teil), fn($v) => !muster_match('/^(?:' . SPRACHEN . ')\p{L}*$/iu', $v)
            && !muster_match(FEIN_FUELLWORT, $v) && !muster_match('/^(?:doch|lieber|eher|nein|bitte|eigentlich|dann|halt|mehr|nicht|statt|anstatt|sondern)$/iu', $v) && !zuordnung_sache_im_text($v, $aufgabe)) === [];
        // eine verneinte Sprache nimmt die Sprache des Ergebnisses zurück („nicht mehr englisch sondern deutsch“), aber nur
        // als Sprache für sich (nicht „ohne englische fachwörter“) und in einem Satzteil, der nur dieselbe Sache nennt (nicht „die notizen
        // für mich nicht auf englisch“)
        foreach ($korrektur ? text_satzteile($t) : [] as $teil) {
            $teil = (string)muster_replace('/\s(?:weil|da|denn|wegen|obwohl|sonst)\s.*$/iu', '', $teil); // Begründung wie unten
            if (muster_match_all('/(?<!\p{L})(?:nicht(?:\s+mehr)?|statt|anstatt)\s+(?:(?:auf|in)\s+)?(' . SPRACHEN . ')(?!\p{L})/iu', $teil, $nein) && $nur_sache($teil)) {
                $hier = array_values(array_diff($hier, array_map('mb_strtolower', $nein[1])));
                $aus = array_values(array_diff($aus, array_map('mb_strtolower', $nein[1]))); // ausdrücklich zurückgenommen
            }
        }
        // überholt nur für dieselbe Sache: Der Satzteil mit der neuen Sprache nennt nichts außer dem, woran die KI arbeitet
        // („nein doch lieber auf deutsch“); „aber die tipps dazu bitte auf deutsch“ nennt eine andere Sache und kommt dazu
        $dieselbe = false;
        foreach (text_satzteile($t) as $teil) {
            // eine Begründung danach nennt keine andere Sache („nein doch lieber auf deutsch weil ich das besser kann“)
            $teil = (string)muster_replace('/\s(?:weil|da|denn|wegen|obwohl|sonst)\s.*$/iu', '', $teil);
            if (muster_match('/(?<!\p{L})(?:' . SPRACHEN . ')/iu', $teil) && array_filter(satz_inhaltswoerter($teil), fn($v) => !muster_match('/^(?:' . SPRACHEN . ')\p{L}*$/iu', $v)
                && !muster_match(FEIN_FUELLWORT, $v) && !muster_match('/^(?:doch|lieber|eher|nein|bitte|eigentlich|dann|halt)$/iu', $v) && !zuordnung_sache_im_text($v, $aufgabe)) === []) {
                $dieselbe = true;
            }
        }
        $aus = $hier !== [] && $korrektur && $dieselbe ? $hier : [...$aus, ...$hier];
    }
    return array_values(array_diff(array_unique($aus), ['deutsch']));
}

/**
 * Nichts verloren: Eine Sprache des Ergebnisses aus einer Eingabe der Person (sprachen_ergebnis()) steht im Prompt, als Wort mit denselben
 * ersten fünf Buchstaben (zuordnung_sache_im_text(): „Englisch“, „englische“, „English“). Fehlt sie, ist das ein harter Mangel wie eine
 * verlorene Zahl (zuordnung_hart(): endet auf „fehlt“) und Anlass für die eine Nachfrage.
 */
function sprache_verloren(array $w, string $prompt): array
{
    return array_values(array_map(fn($s) => 'FORM: Sprache des Ergebnisses „' . mb_convert_case($s, MB_CASE_TITLE) . '“ fehlt',
        array_filter(sprachen_ergebnis($w), fn($s) => !zuordnung_sache_im_text($s, $prompt))));
}

/**
 * Die Antwort auf die Lücke ist verloren (Entscheidung eckdaten-und-form): Die Person hat das Stichwort getippt oder gewählt, aber keines seiner
 * Inhaltswörter steht im Prompt (zuordnung_sache_im_text()). Inhaltswort: ab fünf Buchstaben, nach zuordnung_ohne_reste(), kein
 * Füll-, Gesprächs-, Funktions- oder Grenzwort. So fällt auch eine Beschreibung statt eines Namens auf („roman über zwei jugendliche
 * …“), die zuordnung_getippt_verloren() nicht sieht (klein getippt, keine Hauptwortendung). Nie bei offener Antwort (leer, „Weiß ich
 * noch nicht“) oder einer Antwort ohne Inhaltswort („Bio“). Die Meldung endet wie jeder Verlust (zuordnung_verlust()): Anlass für die
 * eine Nachfrage, bleibt sie, steht sie als Befund da; hart ist sie nicht (zuordnung_hart()).
 */
function zuordnung_stichwort_verloren(array $w, string $prompt): array
{
    $roh = zuordnen_zeile((string)($w['stichwort'] ?? ''));
    if ($roh === '' || mb_strtolower($roh) === mb_strtolower(SATZ_WEISS_NICHT)) {
        return [];
    }
    muster_match_all('/\p{L}+/u', mb_strtolower(zuordnung_ohne_reste($roh)), $x);
    $woerter = array_values(array_unique(array_filter($x[0], fn($k) => mb_strlen($k) >= 5 && !muster_match(FEIN_FUELLWORT, $k)
        && !muster_match(GETIPPT_KEIN_INHALT, $k) && !muster_match(ZUORDNUNG_GRENZ_LEER, $k) && !muster_match(grenzwort_muster(), $k)
        && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $k))));
    if ($woerter === [] || array_filter($woerter, fn($k) => zuordnung_sache_im_text($k, $prompt)) !== []) {
        return [];
    }
    $frage = zuordnen_zeile((string)($w['stichwort_frage'] ?? ''));
    return ['AUFGABE: Antwort auf die Lücke' . ($frage !== '' ? " ($frage)" : '') . " „{$roh}“ fehlt (steht nirgends im Prompt)"];
}

/**
 * Seltenes Wort: mindestens zwei Großbuchstaben (Kürzel) oder eine Ziffer nach einem Buchstaben. $gross: Der Text ist großteils in
 * Großbuchstaben getippt, dann ist ein Wort aus Großbuchstaben kein Kürzel.
 */
function wort_selten(string $wort, bool $gross = false): bool
{
    return (!$gross && muster_match('/\p{Lu}.*\p{Lu}/u', $wort)) || muster_match('/^\p{L}+\d/u', $wort);
}

/**
 * Klein getipptes Kürzel: zwei bis vier lateinische Kleinbuchstaben ohne Selbstlaut („bt“, „dgb“, „bsp“); Gesprächs- und
 * Füllwörter („pls“, „nr“, „hm“) zählen nicht.
 */
function kuerzel_klein(string $wort): bool
{
    return muster_match('/^[bcdfghjklmnpqrstvwxzß]{2,4}$/u', $wort) && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $wort) && !muster_match(DEUTEN_FUELLWORT, $wort)
        && !in_array($wort, KUERZEL_KEIN, true);
}

// Kurze Wörter, die in Stichwörtern vorkommen und keine Kürzel sind: Funktionswörter auf Deutsch, Englisch und in Mundart, dazu
// kurze Wörter, die für sich stehen (gut, neu, alt). Ergänzt DEUTEN_STOPPWORT, SATZ_ERLAUBT, DEUTEN_GESPRAECH und DEUTEN_FUELLWORT.
const KUERZEL_KEIN = ['und', 'oder', 'aber', 'mit', 'für', 'von', 'vom', 'zum', 'zur', 'auf', 'aus', 'bei', 'bis', 'als', 'wie', 'was',
    'wer', 'wo', 'wie', 'ein', 'eine', 'den', 'dem', 'des', 'die', 'der', 'das', 'ist', 'is', 'bin', 'hab', 'hat', 'war', 'sei', 'net',
    'ned', 'nix', 'oda', 'wos', 'au', 'eh', 'no', 'nu', 'ma', 'mi', 'di', 'i', 'a', 'o', 'e', 'u', 'gut', 'neu', 'alt', 'viel', 'all',
    'the', 'and', 'for', 'of', 'to', 'on', 'at', 'are', 'you', 'my', 'me', 'it', 'or', 'but', 'not', 'yes', 'all', 'any', 'can', 'get',
    'got', 'let', 'too', 'its', 'our', 'was', 'has', 'had', 'may', 'new', 'old', 'one', 'two', 'six', 'ten', 'per', 'via', 'pro', 'je',
    'ich', 'du', 'er', 'es', 'sie', 'wir', 'ihr', 'nur', 'auch', 'noch', 'mal', 'ja', 'nö', 'ne', 'an', 'am', 'im', 'in', 'um', 'zu',
    'ab', 'ob', 'so', 'nee', 'nein', 'naa', 'nen', 'nem', 'ner', 'tag', 'uhr', 'art', 'ort', 'weg', 'see', 'eis', 'ei', 'top', 'ok', 'etc', 'usw', 'bzw', 'ca', 'zb', 'eher', 'sehr'];

// Kurze Wörter, die für sich stehen und keine Kürzel sind, über KUERZEL_KEIN hinaus: Fürwörter, Hilfs- und Umstandswörter, die in
// getippten Sätzen oft klein und allein vorkommen. Gilt nur für kuerzel_vokal() (Kürzel mit Selbstlaut, zwei bis vier Buchstaben).
const KUERZEL_KEIN_VOKAL = ['dich', 'dein', 'sein', 'euch', 'uns', 'ihm', 'ihn', 'man', 'wenn', 'weil', 'denn', 'doch', 'mehr', 'gern',
    'habe', 'hast', 'seit', 'beim', 'ins', 'ans', 'aufs', 'fürs', 'vor', 'nach', 'muss', 'darf', 'tun', 'tue', 'geht', 'gibt', 'mach',
    'mache', 'sag', 'neue', 'alte', 'gute', 'ganz', 'fast', 'oft', 'etwa', 'bald', 'heut', 'hier', 'dort', 'wohl', 'echt', 'voll', 'mega',
    'nett', 'lieb', 'bloß', 'eure', 'ihre', 'jene', 'wäre', 'hätt', 'kein', 'eins', 'zwei', 'drei', 'vier', 'acht', 'zehn', 'elf', 'null',
    'mein', 'meins', 'deins', 'unter', 'über', 'ohne', 'mit', 'zum', 'zur', 'aber', 'weiß', 'kurz', 'lang', 'viel', 'alle', 'jede'];

/**
 * Ist ein Wort ein klein getipptes Kürzel mit Selbstlaut („be“, „ag“, „gwk“, „reli“)? Zwei bis vier lateinische Kleinbuchstaben mit
 * Selbstlaut, kein Funktions-, Gesprächs- oder kurzes Alltagswort (KUERZEL_KEIN, KUERZEL_KEIN_VOKAL und die übrigen Wortlisten), und
 * eine dieser Lagen im Satzteil ($teil):
 * - Stichwortliste (zwei bis drei Buchstaben): kein Funktionswort und noch ein Wort ab vier Buchstaben („fluchtpunkt perspektive
 *   zeichnen be“);
 * - nur Kurzwörter: jedes Wort hat höchstens vier Buchstaben, keine Ziffer, kein Funktionswort („sa“, „sa do“, „abc xy“);
 * - direkt nach „für, in, im, zu, zum, zur, aus, über“ („lernzettel für reli“).
 * Kein Kürzel: „das mach ich so“, ein Wort neben Nummern („dnu 3“), „nee“.
 */
function kuerzel_vokal(string $wort, string $teil): bool
{
    $kein = fn(string $x) => in_array($x, KUERZEL_KEIN, true) || in_array($x, DEUTEN_STOPPWORT, true) || in_array($x, SATZ_ERLAUBT, true)
        || muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $x) || muster_match(DEUTEN_FUELLWORT, $x)
        || muster_match('/^(?:' . implode('|', ZUORDNUNG_GRENZWORT) . ')$/iu', $x) // Grenzwörter („max“, „nie“) sind keine Kürzel
        || muster_match('/^' . MUSTER_BIND . '$/iu', $x); // Bindewörter auch vertippt („unt“, „un“)
    $kein_kurz = fn(string $x) => $kein($x) || in_array($x, KUERZEL_KEIN_VOKAL, true);
    if (!muster_match('/^(?=[a-zäöü]*[aeiouäöüy])[a-zäöü]{2,4}$/u', $wort) || $kein_kurz($wort)) {
        return false;
    }
    // vier Buchstaben in der Form einer deutschen Silbe – Mitlaute, ein Selbstlaut oder Doppellaut, Mitlaute am Ende („baum“, „bild“,
    // „heft“) – sind ein gewöhnliches Wort; Kürzel enden meist auf einen Selbstlaut („reli“, „info“) oder haben keine Silbenform
    if (mb_strlen($wort) === 4 && muster_match('/^[bcdfghjklmnpqrstvwxzß]{1,3}(?:[aeiouäöü]|ei|ie|au|eu|äu|ai)[bcdfghjklmnpqrstvwxzß]{1,2}$/u', $wort)) {
        return false;
    }
    muster_match_all('/\p{L}+|\d+/u', mb_strtolower($teil), $x);
    $liste = mb_strlen($wort) <= 3 && array_filter($x[0], fn($w) => $w !== $wort && $kein($w)) === [] && array_filter($x[0], fn($w) => mb_strlen($w) >= 4) !== [];
    $nur_kurz = array_filter($x[0], fn($w) => mb_strlen($w) > 4 || ctype_digit($w) || $kein_kurz($w)) === [];
    $nach = muster_match('/(?<!\p{L})(?:für|in|im|zu|zum|zur|aus|über)\s+' . preg_quote($wort, '/') . '(?!\p{L})/u', mb_strtolower($teil)) === 1;
    return $liste || $nur_kurz || $nach;
}

/**
 * Die Einheiten eines Textes: seine Sätze, die Angaben nach SATZ_ANGABEN einzeln (zuordnung_maengel(), zuordnung_verschwunden()).
 */
function text_einheiten(string $t): array
{
    $aus = [];
    // Sätze nach der einen Definition (text_saetze()); der Satz mit den Angaben zerfällt in seine Angaben
    foreach (text_saetze($t) as $s) {
        if (str_starts_with($s, SATZ_ANGABEN)) {
            array_push($aus, ...(muster_split('/,\s+/u', trim(rtrim(substr($s, strlen(SATZ_ANGABEN)), '.'))) ?: []));
        } elseif (trim($s) !== '') {
            $aus[] = $s;
        }
    }
    return $aus;
}

/**
 * Steht ein klein getipptes Kürzel im Prompt ($klein, klein geschrieben)? Ja, wenn es dort als Wort steht (auch mit Punkten:
 * „z. b.“) oder ausgeschrieben: ein Wort des Prompts beginnt mit seinem ersten Buchstaben und enthält die übrigen in derselben
 * Reihenfolge („bsp“ in „Beispiele“), oder ein Wort, das in keiner Eingabe steht ($eingaben, klein), enthält alle seine Buchstaben in
 * derselben Reihenfolge („xl“ in „Excel“). Ein Kürzel mit Selbstlaut ($vokal) ist enger da: als Wort, als Anfangsbuchstaben
 * aufeinanderfolgender Wörter („be“ in „Bildnerische Erziehung“) oder als Anfang eines Wortes, das in keiner Eingabe steht (bei zwei
 * Buchstaben nur ein großgeschriebenes Wort mitten im Satz, $prompt: wie getippt).
 */
function kuerzel_klein_da(string $wort, string $klein, string $eingaben = '', bool $vokal = false, string $prompt = ''): bool
{
    $b = array_map(fn($x) => preg_quote($x, '/'), mb_str_split($wort));
    if (muster_match('/(?<![\p{L}\d])' . implode('\.?\s*', $b) . '\.?[sn]?(?![\p{L}\d])/u', $klein)) {
        return true;
    }
    $da = array_flip(muster_split('/[^\p{L}]+/u', $eingaben) ?: []);
    if ($vokal) {
        // Anfangsbuchstaben aufeinanderfolgender großgeschriebener Wörter („Bildnerische Erziehung“)
        $gb = array_map(fn($x) => preg_quote(mb_strtoupper($x), '/') . '\p{L}{2,}', mb_str_split($wort));
        if (muster_match('/(?<![\p{L}\d])' . implode('[\s-]+', $gb) . '/u', $prompt)) {
            return true;
        }
        // Anfang eines Wortes, das in keiner Eingabe steht, bei zwei Buchstaben großgeschrieben mitten im Satz; ab drei Buchstaben
        // auch ausgeschrieben wie ein Kürzel ohne Selbstlaut (erster Buchstabe am Wortanfang, die übrigen in derselben Reihenfolge:
        // „ibk“ in „Innsbruck“)
        muster_match_all('/(?<![\p{L}\d])\p{L}+/u', $prompt, $x, PREG_OFFSET_CAPTURE);
        foreach ($x[0] as [$w, $pos]) {
            $k = mb_strtolower($w);
            $mitten = muster_match('/\p{L},?[ \t]$/u', substr($prompt, 0, $pos)) === 1;
            // bei zwei Buchstaben auch ausgeschrieben als großgeschriebenes Wort mitten im Satz, das mit dem ersten beginnt und den
            // zweiten enthält („sa“ in „Schularbeit“)
            if ($k !== $wort && (!isset($da[$k]) && str_starts_with($k, $wort) && (mb_strlen($wort) >= 3 || muster_match('/^\p{Lu}/u', $w) && $mitten)
                || mb_strlen($wort) >= 3 && muster_match('/^' . implode('\p{L}*', $b) . '/u', $k)
                || mb_strlen($wort) === 2 && !isset($da[$k]) && muster_match('/^\p{Lu}/u', $w) && $mitten && muster_match('/^' . implode('\p{L}+', $b) . '/u', $k))) {
                return true;
            }
        }
        return false;
    }
    if (muster_match('/(?<![\p{L}\d])' . $b[0] . '[\p{L}-]*' . implode('[\p{L}-]*', array_slice($b, 1)) . '/u', $klein)) { // auch über Bindestriche
        return true;
    }
    muster_match_all('/\p{L}+/u', $klein, $x);
    foreach (array_unique($x[0]) as $w) {
        if (!isset($da[$w]) && muster_match('/' . implode('\p{L}*', $b) . '/u', $w)) {
            return true;
        }
    }
    return false;
}
