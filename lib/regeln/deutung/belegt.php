<?php
// Deutung: ist die gedeutete Wahl belegt?.

declare(strict_types=1);

/** Inhaltswörter eines Texts (ohne Stoppwörter und Füllwörter), klein. Zahlen zählen. */
function deuten_inhaltswoerter(string $t): array
{
    return array_values(array_filter(deuten_woerter($t), fn($w) => (ctype_digit($w) || mb_strlen($w) >= 3)
        && !in_array($w, [...DEUTEN_STOPPWORT, ...SATZ_ERLAUBT], true)));
}

/**
 * Nennt ein Zusatz eine Angabe? Nein, wenn außer Wahl- und Widerrufswörtern („lieber“, „doch“), Füllwörtern und Gesprächsresten nur
 * Platzhalter für einen Gegenstand bleiben: „anders“, „anderes“, „etwas“, oder ein Wort ohne Gegenstand nach „etwas“, „was“, „nichts“
 * („etwas Wichtiges“, INHALTE_UNBESTIMMT). „lieber was anderes“ sagt, dass etwas anderes gemeint ist, aber nicht was: Dann fragt die
 * Seite nach. Eine Eigenschaft oder Richtung der Antwort ist immer eine Angabe, auch ohne Hauptwort
 * („genauer“, „konkreter“, „aktuelle“).
 */
function deuten_ohne_angabe(string $zusatz, string $eingabe = ''): bool
{
    $rest = (string)muster_replace(['/' . DEUTEN_WIDERRUF . '|(?<!\p{L})(?:lieber|eher|stattdessen|anstatt|statt)(?!\p{L})/iu',
        '/(?<!\p{L})(?:etwas|was|irgendwas|irgendetwas|sowas|nichts)\s+' . INHALTE_UNBESTIMMT . '(?!\p{L})/u'], ' ', mb_strtolower($zusatz));
    // Ein Wort aus zwei Buchstaben ist nur als Kürzel eine Angabe, erkennbar an der Großschreibung in der Eingabe („MS“, „IT“);
    // klein geschrieben ist es meist Chat („ka“, „ty“) oder ein Bindewort („or“).
    // Steht alles in Großbuchstaben, auch längere Wörter („ICH WILL DIE 3“), sagt die Schreibweise nichts.
    $alles_gross = muster_match('/\p{Ll}/u', $eingabe) === 0 && muster_match('/\p{Lu}{3,}/u', $eingabe) === 1;
    $kuerzel = fn($w) => mb_strlen($w) !== 2 || (!$alles_gross && muster_match('/(?<!\p{L})' . preg_quote(mb_strtoupper($w), '/') . '(?!\p{L})/u', $eingabe));
    return array_filter(deuten_woerter($rest), fn($w) => (ctype_digit($w) || (mb_strlen($w) >= 2 && $kuerzel($w))) && !in_array($w, [...DEUTEN_STOPPWORT, ...SATZ_ERLAUBT], true)
        && !muster_match(DEUTEN_FUELLWORT, $w) && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $w)
        && !muster_match('/^(?:etwas|irgendwas|irgendetwas|sowas|was|anders|andere[snm]?)$/u', $w)) === [];
}

/** Kommt ein Wort (gleicher Anfang) in einer Wortliste vor? „lösung“ = „lösungen“, „klima“ in „klimadiagramm“. */
function deuten_wort_da(string $w, array $liste): bool
{
    if (ctype_digit($w)) {
        return in_array($w, $liste, true);
    }
    $s = mb_substr($w, 0, 5);
    foreach ($liste as $x) {
        if (!ctype_digit($x) && (str_starts_with($x, $s) || (mb_strlen($x) >= 4 && str_starts_with($w, mb_substr($x, 0, 5))))) {
            return true;
        }
    }
    return false;
}

/** Inhaltswörter, die in einem Text direkt hinter einer Verneinung stehen („ohne lösung“ -> lösung). */
function deuten_verneint(string $t): array
{
    $w = deuten_woerter((string)muster_replace('/' . MUSTER_UNSICHER . '/iu', ' ', $t));
    $aus = [];
    foreach ($w as $i => $x) {
        if (muster_match('/^' . DEUTEN_VERNEINUNG . '$/u', $x)) {
            foreach (array_slice($w, $i + 1, 3) as $y) {
                if (deuten_inhaltswoerter($y) !== []) {
                    $aus[] = $y;
                }
            }
        }
    }
    return $aus;
}

/**
 * Darf eine Wahl ohne Nummer in der Eingabe gelten? Nur wenn jedes Inhaltswort des Vorschlags in der Eingabe steht und
 * keine Verneinung widerspricht („nur die aufgaben ohne lösung“ ist nicht „Kurze Aufgaben, nur Lösungen“).
 */
function deuten_wahl_belegt(array $v, string $eingabe): bool
{
    $ein = deuten_woerter($eingabe);
    $ziel = deuten_inhaltswoerter($v['knopf']);
    if ($ziel === []) {
        return false;
    }
    foreach ($ziel as $w) {
        if (!deuten_wort_da($w, $ein)) {
            return false;
        }
    }
    $neg_e = deuten_verneint($eingabe);
    $neg_v = deuten_verneint($v['knopf'] . ' ' . ($v['satz'] ?? ''));
    foreach ($ziel as $w) {
        if (deuten_wort_da($w, $neg_e) !== deuten_wort_da($w, $neg_v)) {
            return false;
        }
    }
    return true;
}

/** Räumt einen Zusatz auf: Unsicherheit, Nummernreste, Füllwörter und Widerruf am Rand fallen weg. Nur Streichen, nichts Neues. */
function deuten_zusatz_saeubern(string $z, array $wahl = []): string
{
    $z = (string)muster_replace(['/' . MUSTER_UNSICHER . '/iu', '/(?<!\p{L})(?:' . DEUTEN_RUECKNAHME . ')(?!\p{L})/iu'], ' ', $z); // „vergiss das“ ist nie Inhalt
    // Nummer einer Wahl am Anfang („1. physik“ -> „physik“), nie eine Menge („10 stück“)
    if (muster_match('/^\s*(?:(?:die|den|das|nummer|nr\.?)\s*)?(\d+)\s*(?:\.|,|und|\+)?\s+(?=\p{L})/iu', $z, $nr) && in_array((int)$nr[1], $wahl, true)
        && !muster_match(konzept_muster('MENGE', 'form'), $z)) {
        $z = mb_substr($z, mb_strlen($nr[0]));
    }
    // Gesprächsreste nie in einen Baustein: Erzählung in Klammern, Fragen an die KI, „eh“ mitten im Satz
    $z = (string)muster_replace(['/' . KONZEPT_KLAMMER . '/iu', '/' . KONZEPT_FRAGE . '/iu', '/(?<=\s)eh(?=\s)/iu'], ' ', $z);
    $rand = '(?:bitte|danke|thx|ok|okay|oke|passt|jo|ja|lol|xd|halt|eh|also|und|aber|doch|lieber|eher|einfach|so)';
    do {
        $vorher = $z;
        $z = trim((string)muster_replace(['/^\s*' . $rand . '(?!\p{L})[\s,;:.!-]*/iu', '/[\s,;:-]*(?<!\p{L})' . $rand . '[\s.!]*$/iu'], '', $z), " \t,;:-–");
    } while ($z !== $vorher);
    // Nummernreste („and 3“, „ohne 3“, „5“): ein Teilsatz nur aus Nummern und Binde- oder Ausschlusswörtern ist kein Inhalt
    $teile = deuten_teilsaetze($z);
    $nummer = fn(string $t) => muster_match('/\d/u', $t) && !muster_match('/\d\s*\.?\s*' . DEUTEN_EINHEIT . '/iu', $t) && !muster_match(DEUTEN_WERT, $t)
        && array_filter(deuten_woerter($t), fn($w) => !ctype_digit($w) && !muster_match('/^' . DEUTEN_NUMMERNWORT . '$/iu', $w)
            && !in_array($w, DEUTEN_STOPPWORT, true)) === [];
    if (array_filter($teile, $nummer) !== []) {
        $z = implode(', ', array_filter($teile, fn($t) => !$nummer($t)));
    }
    return trim((string)muster_replace('/\s+/u', ' ', $z));
}

/**
 * Ziel-Baustein eines Zusatzes: Was nach den Konzept-Mustern ganz in einen anderen Baustein gehört, kommt dorthin (die Regel
 * gilt vor der KI). Sagen die Muster nichts, gilt der Baustein der KI, wenn der Zusatz dort keinem Muster widerspricht.
 * Nie in die AUFGABE (sie ist schon gewählt und trägt Anfrage 2). Leer heißt: in den Baustein des Schritts.
 */
function deuten_ziel(string $zusatz, string $schritt, string $ki): string
{
    $hier = DEUTEN_SCHRITT_BAUSTEIN[$schritt] ?? '';
    if ($zusatz === '' || $hier === '') {
        return '';
    }
    if ($hier === 'passt_wenn' && muster_match(konzept_muster('MENGE', 'aufgabe'), $zusatz)) {
        return ''; // eine Zahl ist ein gültiger Prüfpunkt (ERKLAERUNG_PASST_WENN)
    }
    $funde = konzept_funde($zusatz, in_array($schritt, ['inhalte', 'haengt'], true) ? $schritt : $hier);
    if ($funde !== []) {
        $rest = $zusatz;
        foreach ($funde as $x) {
            $rest = konzept_ohne($rest, $x['stueck']); // ganz: „10 stück“ ist nur Menge
        }
        $nach = $funde[0]['nach'];
        return !konzept_inhalt($rest, $hier) && $nach !== '' && $nach !== 'aufgabe' && $nach !== $hier ? $nach : '';
    }
    if (!in_array($ki, ['wozu', 'hintergrund', 'form', 'passt_wenn'], true) || $ki === $hier) {
        return '';
    }
    foreach (konzept_funde($zusatz, 'aufgabe') as $x) { // breiteste Regeln: zeigt ein Muster woandershin, gilt die KI nicht
        if ($x['nach'] !== $ki) {
            return '';
        }
    }
    return konzept_funde($zusatz, $ki) === [] ? $ki : '';
}

/**
 * Der gültige Wille: der Text nach dem letzten Widerruf, wenn dort noch etwas steht; sonst der ganze Text. „nicht A, sondern B“ ist ein
 * Gegensatz im selben Satzteil und kein Widerruf des Texts davor: Steht vor dem verneinten Teilsatz noch Inhalt, bleibt alles stehen.
 */
function deuten_gueltig(string $t): string
{
    if (muster_match('/^(.*[,;.!?])[^,;.!?]*(?:' . DEUTEN_VERNEINUNG . ')[^;.!?]*?,?\s*sondern(?!\p{L})/isu', $t, $m) && deuten_inhaltswoerter($m[1]) !== []
        && !muster_match('/' . DEUTEN_WIDERRUF . '/iu', str_ireplace('sondern', ' ', $t))) {
        return $t;
    }
    if (muster_match_all('/' . DEUTEN_WIDERRUF . '/iu', $t, $m, PREG_OFFSET_CAPTURE)) {
        $letzt = end($m[0]);
        $rest = trim(substr($t, $letzt[1] + strlen($letzt[0])), " \t,;:.-–");
        if (deuten_woerter($rest) !== []) {
            return $rest;
        }
    }
    return $t;
}
