<?php
// Deutung: Teilsätze, säubern, ergänzen.

declare(strict_types=1);

/** Teilsätze eines Texts: getrennt an Satzzeichen und „aber“; Komma und Punkt zwischen zwei Ziffern („0,05“, „1.5“) trennen nie. */
function deuten_teilsaetze(string $t): array
{
    return array_values(array_filter(array_map('trim', muster_split('/(?:[;!?]|(?<!\d),|,(?!\d))+|(?:(?<!\d)\.|\.(?!\d))(?!\s*\p{Ll}\.)|\s+(?:aber|but)\s+/iu', $t)), fn($x) => $x !== ''));
}

/**
 * Teilsätze wie deuten_teilsaetze(), aber ein Nebensatz mit Fragewort („wie ich anfange“) bleibt beim Teilsatz davor („ich weiß bei
 * textaufgaben, wie ich anfange“): getrennt fiele der Teilsatz davor als Erzählung weg und mit ihm der Bezug („bei textaufgaben“).
 * Nicht angehängt wird, wenn „du/dir/dich“ in einem der beiden Teile steht (Verweis auf das Gespräch, „wie ich es dir gezeigt hab“; „mach du
 * mir …“ bliebe sonst als Ganzes Gespräch), und an einen
 * Teilsatz ohne Inhalt (nur Nummern, Gesprächs- und Füllwörter: „2, wie gesagt“). Nur für deuten_saeubern() und deuten_ergaenzen().
 */
function deuten_teilsaetze_mit_nebensatz(string $t): array
{
    $zusammen = [];
    foreach (deuten_teilsaetze($t) as $x) {
        $vorher = $zusammen === [] ? '' : $zusammen[count($zusammen) - 1];
        $inhalt_vorher = array_filter(deuten_woerter($vorher), fn($w) => !ctype_digit($w) && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $w)
            && !muster_match(DEUTEN_FUELLWORT, $w) && !in_array($w, DEUTEN_STOPPWORT, true) && !muster_match('/^' . DEUTEN_NUMMERNWORT . '$/iu', $w));
        if ($inhalt_vorher !== [] && muster_match('/' . DEUTEN_NEBENSATZ . '/iu', $x) && !muster_match('/(?<!\p{L})(?:du|dir|dich)(?!\p{L})/iu', $vorher . ' ' . $x)) {
            $zusammen[count($zusammen) - 1] .= ', ' . $x;
        } else {
            $zusammen[] = $x;
        }
    }
    return $zusammen;
}

/**
 * Ist ein Teilsatz nur Gespräch: Gesprächs- und Füllwörter, Nummern (auch mit Binde- und Ausschlusswort: „2 and 3“, „ohne 3“),
 * Erzählung über die eigene Lage oder über andere? Ein Nebensatz mit Fragewort („was ich gelernt hab“) ist Inhalt.
 */
function deuten_gespraech(string $teil): bool
{
    $w = deuten_woerter((string)muster_replace('/' . MUSTER_UNSICHER . '/iu', ' ', $teil));
    $inhalt = array_filter($w, fn($x) => !ctype_digit($x) && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $x) && !muster_match(DEUTEN_FUELLWORT, $x)
        && !in_array($x, DEUTEN_STOPPWORT, true));
    if (muster_match(DEUTEN_WERT, $teil)) {
        return false; // „20%“, „22,30 €“, „3 h“: ein Wert ist Inhalt
    }
    if ($inhalt === [] || array_filter($w, 'ctype_digit') !== [] && !muster_match('/\d\s*\.?\s*' . DEUTEN_EINHEIT . '/iu', $teil)
        && array_filter($inhalt, fn($x) => !muster_match('/^' . DEUTEN_NUMMERNWORT . '$/iu', $x)) === []) {
        return true;
    }
    if (muster_match('/(?:^|,)\s*' . DEUTEN_NEBENSATZ_KERN . '/iu', $teil) && !muster_match('/\?|(?<!\p{L})(?:du|dir|dich)(?!\p{L})/iu', $teil)) {
        return false;
    }
    // ebenso ein Nebensatz mit „ob“ („… und ob ich die Aufträge erfüllt hab“), außer er hängt an einer Unsicherheit („weiß nicht, ob …“)
    if (muster_match('/(?<!\p{L})ob\s+(?:ich|wir|es|das|die|der|mein\p{L}*|unser\p{L}*)(?!\p{L})/iu', $teil)
        && !muster_match('/' . MUSTER_UNSICHER . '|\?|(?<!\p{L})(?:du|dir|dich)(?!\p{L})/iu', $teil)) {
        return false;
    }
    // Erzählung: eigene Lage oder Gefühl („bin so nervös“, „ich hab gestern …“), Bericht über andere („meine lehrerin hat gesagt …“)
    return (bool)muster_match('/^\s*(?:(?:ich|i)\s+)?(?:bin|war|hab|habe|hatte|hätte|kann\s+(?:nimma|nimmer|nicht|ned|net|nit|mehr)|weiß|fühl\p{L}*|find\p{L}*)(?!\p{L})(?!\s+\d)/iu', $teil)
        && !muster_match(konzept_muster('MENGE', 'form'), $teil)
        || (bool)muster_match('/^\s*(?:mein\p{L}*|unser\p{L}*|die|der)\s+\p{L}+\s+(?:hat|ist|war|sagt\p{L}*|meint\p{L}*|will|wollte|\p{L}+t)(?!\p{L})/iu', $teil)
        // Bericht in der Vergangenheit („heute hab ich … vergessen“, „dann musste ich …“), ohne Menge
        || muster_match('/(?<!\p{L})(?:hab|habe|hatte|hatten|war|waren|musste|mussten|wollte|wollt|wollten|konnte|ging|gingen)(?!\p{L})/iu', $teil)
        && !muster_match(konzept_muster('MENGE', 'form'), $teil);
}

/**
 * Der Text ohne Fragen an das Werkzeug (KONZEPT_FRAGE). Eine Aufzählung mit Fragezeichen am Ende ist keine Frage als Ganzes: Nur ihr letztes
 * Glied fällt weg, und auch das nur, wenn es wie eine Frage gebaut ist („…, was meinst du damit?“). „nur x ändern, leere eingaben checken?“ bleibt Inhalt.
 */
function deuten_ohne_frage(string $t): string
{
    return (string)muster_replace_callback('/' . KONZEPT_FRAGE . '/iu', function (array $m): string {
        $glieder = muster_split('/,\s+/u', trim($m[0])) ?: [];
        if (count($glieder) < 2) {
            return ' ';
        }
        $frage = '/^\s*(?:was|wie|wozu|warum|wieso|weshalb|wer|wo|wann|welche\p{L}*|hä+h?|oder|ok(?:ay)?|ja|ne|gell|geht|kann|ist|sind|soll|darf|muss|gibt|macht|passt|stimmt)(?!\p{L})|(?<!\p{L})(?:du|dir|dich|dein\p{L}*)(?!\p{L})/iu';
        $bleibt = array_filter($glieder, fn($x) => !muster_match($frage, $x));
        return ' ' . rtrim(implode(', ', $bleibt), '? ') . ' ';
    }, $t);
}

/** Gesprächsreste weg: Klammer-Erzählung, Fragen, Teilsätze ohne Inhalt, Gesprächswörter am Rand. Nur Streichen, nichts Neues. */
function deuten_saeubern(string $t, array $wahl = []): string
{
    $t = deuten_ohne_frage((string)muster_replace('/' . KONZEPT_KLAMMER . '/iu', ' ', $t));
    $teile = [];
    foreach (deuten_teilsaetze_mit_nebensatz($t) as $x) {
        if (deuten_gespraech($x)) {
            continue;
        }
        $x = deuten_zusatz_saeubern($x, muster_match('/\d+\s*' . MUSTER_MENGE . '/iu', $x) ? [] : $wahl); // „3 tage“ ist eine Menge, keine Nummer
        do {
            $vorher = $x;
            $x = trim((string)muster_replace(['/^' . DEUTEN_GESPRAECH . '(?!\p{L})[\s,;:.!-]*/iu', '/[\s,;:-]*(?<!\p{L})' . DEUTEN_GESPRAECH . '[\s.!]*$/iu'], '', $x), " \t,;:-–");
        } while ($x !== $vorher);
        if ($x !== '' && !deuten_gespraech($x)) {
            $teile[] = $x;
        }
    }
    return implode(', ', $teile);
}

// Wortanfänge, die eine Wahl begleiten und kein Inhalt sind („nimm alle“, „passt so“, „brauch beide“)
const DEUTEN_WAHLWORT = '/^(?:erst|zweit|dritt|beide|alle|auß|auss|nimm|nehm|passt|gut|super|cool|genau|nein|auch|noch|dazu|egal|nicht|kein|brauch|möcht|woll|will|soll|muss|hätt|wünsch)/u';

/**
 * Steht „alle/alles/beide“ als Antwort auf die Vorschläge da? Nur, wenn ein Teilsatz damit sonst nur aus Nummern, Gesprächs-,
 * Füll- und Wahlwörtern (DEUTEN_WAHLWORT) oder Wörtern der Frage und der Vorschläge besteht; „alles aufbauen“ in einer Erzählung
 * ist keine Wahl.
 */
function deuten_alle_wahl(string $klein, array $anfrage): bool
{
    $bezug = deuten_woerter(implode(' ', [$anfrage['frage'] ?? '', ...array_map(fn($v) => $v['knopf'] . ' ' . ($v['satz'] ?? ''), $anfrage['vorschlaege'])]));
    foreach (deuten_teilsaetze($klein) as $teil) {
        if (!muster_match('/(?<!\p{L})(?:alle|alles|beide|beides)(?!\p{L})/u', $teil)) {
            continue;
        }
        $rest = array_filter(deuten_woerter($teil), fn($w) => !ctype_digit($w) && !muster_match(DEUTEN_WAHLWORT, $w)
            && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $w) && !muster_match('/^' . DEUTEN_NUMMERNWORT . '$/iu', $w)
            && !muster_match(DEUTEN_FUELLWORT, $w) && !in_array($w, DEUTEN_STOPPWORT, true) && !deuten_zahlen($w)
            && !(mb_strlen($w) >= 4 && deuten_wort_da($w, $bezug)));
        if ($rest === []) {
            return true;
        }
    }
    return false;
}

/**
 * Ein Satz über die Person selbst oder über andere ist Beiwerk, außer er nennt ein Wort der Frage, eines Vorschlags oder des
 * bisher Gewählten, oder eine Angabe mit eigenem Baustein (Menge, Stil, Sprache, Lösungen, Aufbau), oder er ist ein Nebensatz
 * mit Fragewort („was ich gelernt hab“, DEUTEN_NEBENSATZ)
 */
function deuten_beiwerk(string $teil, array $fehlt, array $bezug): bool
{
    return muster_match('/(?<!\p{L})(?:ich|i|mich|mir|mein\p{L}*|wir|uns|unser\p{L}*|er|sie|ihr|ihre\p{L}*|hoffe|glaub\p{L}*)(?!\p{L})/iu', $teil)
        && !(muster_match('/(?:^|,)\s*' . DEUTEN_NEBENSATZ_KERN . '/iu', $teil) && !muster_match('/(?<!\p{L})(?:du|dir|dich)(?!\p{L})/iu', $teil))
        && array_filter($fehlt, fn($w) => deuten_wort_da($w, $bezug)) === []
        && !muster_match(konzept_muster('MENGE', 'form'), $teil)
        && !muster_match('/' . KONZEPT_STIL . '|' . KONZEPT_SPRACHE . '|' . KONZEPT_LOESUNG . '|' . KONZEPT_AUFBAU . '/iu', $teil);
}

/**
 * Der letzte Teilsatz und der Rest eines Teilsatzes, den die KI schon zum Teil übernommen hat, sind oft ein Gesprächsrest in
 * fremder Sprache, Jugendsprache oder ein diktiertes Satzzeichen: Das Fehlende kommt nur zurück, wenn es eine Angabe mit eigenem
 * Baustein (Menge, Stil, Sprache, Lösungen, Aufbau, was die Person selbst tut), ein Wort der Frage, eines Vorschlags oder des
 * Gewählten, eine Zahl oder ein langes Wort (ab 7 Buchstaben) trägt
 * $inhalte: Anzahl der Inhaltswörter des Teilsatzes; $letzter: ob er der letzte ist.
 */
function deuten_rest_ohne_angabe(string $teil, array $fehlt, array $bezug, int $inhalte, bool $letzter): bool
{
    $tw = deuten_woerter($teil);
    $teilweise = count($fehlt) === 1 && $inhalte > 1 && in_array(reset($fehlt), [reset($tw), end($tw)], true); // ein Wort am Rand
    $pruef = $teilweise ? implode(' ', $fehlt) : $teil;
    return ($letzter || $teilweise) && !muster_match('/' . DEUTEN_VERNEINUNG . '/u', $pruef) && array_filter($fehlt, fn($w) => ctype_digit($w) || deuten_wort_da($w, $bezug) || mb_strlen($w) >= 7) === []
        && !muster_match(konzept_muster('MENGE', 'form'), $pruef)
        && !muster_match('/' . KONZEPT_STIL . '|' . KONZEPT_SPRACHE . '|' . KONZEPT_LOESUNG . '|' . KONZEPT_AUFBAU . '|' . KONZEPT_ICH_TUN . '/iu', $pruef);
}

/**
 * Ergänzt den Zusatz der Deutung um Teilsätze des gültigen Willens, deren Inhaltswörter weder in der Wahl noch im Zusatz stehen.
 * Was die KI weglässt, geht so nicht verloren; Gespräch, Erzählung, Widerrufenes und Nummern bleiben draußen.
 */
function deuten_ergaenzen(string $zusatz, array $wahl, array $anfrage): string
{
    $t = zahl_korrektur(mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', $anfrage['eingabe']))));
    $g = trim((string)muster_replace(DEUTEN_NUMMER_ZURUECK, ' ', deuten_gueltig($t))); // eine zurückgenommene Nummer samt Rücknahme ist kein Inhalt
    $g = deuten_ohne_frage((string)muster_replace(['/' . MUSTER_UNSICHER . '/iu', '/' . KONZEPT_KLAMMER . '/iu'], ' ', $g));
    $inhalt = fn(string $x) => array_values(array_filter(deuten_inhaltswoerter($x), fn($w) => !muster_match(DEUTEN_FUELLWORT, $w)
        && !muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $w)));
    // Der Zusatz der KI ohne Gesprächsreste; nach einem Widerruf nur, was zum gültigen Willen gehört
    $stuecke = [];
    foreach (deuten_teilsaetze(deuten_saeubern($zusatz, $wahl)) as $x) {
        if ($g === $t || array_filter($inhalt($x), fn($w) => deuten_wort_da($w, deuten_woerter($g))) !== []) {
            $stuecke[] = $x;
        }
    }
    $bezug = array_filter(deuten_inhaltswoerter(implode(' ', [$anfrage['frage'], ...array_map(fn($v) => $v['knopf'] . ' ' . ($v['satz'] ?? ''), $anfrage['vorschlaege']),
        ...array_values($anfrage['gewaehlt'] ?? [])])), fn($w) => !ctype_digit($w) && mb_strlen($w) >= 4);
    $wahl_w = deuten_woerter(implode(' ', array_map(fn($nr) => $anfrage['vorschlaege'][$nr - 1]['knopf'] . ' ' . ($anfrage['vorschlaege'][$nr - 1]['satz'] ?? ''), $wahl)));
    $teile = deuten_teilsaetze_mit_nebensatz($g);
    $letzter = end($teile);
    foreach ($teile as $teil) {
        if (deuten_gespraech($teil)) {
            continue;
        }
        $da = [...$wahl_w, ...deuten_woerter(implode(' ', $stuecke))];
        $fehlt = array_filter($inhalt($teil), fn($w) => !deuten_wort_da($w, $da) && (!ctype_digit($w) || muster_match('/(?<!\d)' . $w . '\s*' . MUSTER_MENGE . '/iu', $teil))
            && !muster_match(DEUTEN_WAHLWORT, $w));
        if ($fehlt === []) {
            continue;
        }
        if (deuten_beiwerk($teil, $fehlt, $bezug) || deuten_rest_ohne_angabe($teil, $fehlt, $bezug, count($inhalt($teil)), $teil === $letzter)) {
            continue;
        }
        $x = deuten_saeubern($teil, $wahl);
        if ($x === '') {
            continue;
        }
        // ein Stück, das ganz im neuen Teilsatz steht, wird von ihm ersetzt (keine Dopplung)
        $xw = deuten_woerter($x);
        $stuecke = array_values(array_filter($stuecke, fn($y) => array_filter($inhalt($y), fn($w) => !deuten_wort_da($w, $xw)) !== []));
        $stuecke[] = $x;
    }
    return implode(', ', $stuecke);
}

/**
 * Ordnungszahlen, die auf einen Vorschlag zeigen („die erste“, „die zweite und die dritte“, „die letzte“, „the first“), als Nummer.
 * Auf einen Vorschlag zeigt eine Ordnungszahl wie bei deuten_alle_wahl() nur, wenn ihr Teilsatz sonst nur aus Artikeln, Bindewörtern,
 * Nummern, Wahl-, Füll- und Gesprächswörtern besteht und kein Teilsatz davor Inhalt trägt. Sonst gehört sie zur Sache: „erste und
 * zweite Stunde“, „Weltkrieg, der zweite“, „Test am ersten“. Für den Ersatz ohne KI (deutung_ersatz()).
 */
function deuten_ordnung_als_nummer(string $klein, int $n): string
{
    $muster = [];
    for ($i = 1; $i <= min($n, 13); $i++) {
        $muster[$i] = explode('|', DEUTEN_ZAHLWORT[$i])[0] . ($i === 7 ? '|siebte[nmrs]?' : '') . '|' . DEUTEN_ORDNUNG_FREMD[$i] . ($i === $n ? '|letzte[nmrs]?|last' : '');
    }
    $alle = '(?<![\p{L}\d])(?:' . implode('|', $muster) . ')(?!\p{L})';
    $wahl = fn(string $w) => ctype_digit($w) || muster_match('/^(?:die|den|das|der|dem|the|und|oder|and|or|bitte|pls|ich|i|will|möchte|hätte|gern|gerne|lieber|doch|eher|auch)$/u', $w)
        || muster_match(DEUTEN_FUELLWORT, $w) || muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $w) || muster_match(DEUTEN_WAHLWORT, $w);
    $teile = muster_split('/([,;.!?…]+|\s+(?:aber|sondern|but)\s+)/u', $klein, -1, PREG_SPLIT_DELIM_CAPTURE);
    $aus = '';
    $davor_inhalt = false;
    foreach ($teile as $k => $teil) {
        if ($k % 2 === 1) { // Trenner
            $aus .= $teil;
            continue;
        }
        $ohne = (string)muster_replace('/' . $alle . '/u', ' ', $teil);
        $nur_wahl = array_filter(muster_split('/[^\p{L}\d]+/u', $ohne, -1, PREG_SPLIT_NO_EMPTY), fn($w) => !$wahl($w)) === [];
        if ($nur_wahl && !$davor_inhalt && muster_match('/' . $alle . '/u', $teil)) {
            foreach ($muster as $i => $m) {
                $teil = (string)muster_replace('/(?<![\p{L}\d])(?:(?:die|den|das|der|the)\s+)?(?:' . $m . ')(?!\p{L})/u', (string)$i, $teil);
            }
        }
        $davor_inhalt = $davor_inhalt || !$nur_wahl;
        $aus .= $teil;
    }
    return $aus;
}
