<?php
// PASST WENN: Angetipptes setzt der Server wörtlich (Entscheidung eckdaten-und-form).

declare(strict_types=1);

// Angetippt ist ein Eintrag der PASST-WENN-Wahl, der wörtlich ein Vorschlag der Anfrage 4 ist: ein fertiger Satz der KI, den die Person
// so gewählt hat. Der Server setzt ihn wörtlich in PASST WENN (zuordnung_prompt()); die Zuordnung sieht ihn nur zur Kenntnis und
// formuliert nur, was die Person dort selbst getippt hat (zuordnen_eingabe(), zuordnung_passt_vorlage()). Die angebotenen Sätze liest
// zuordnung_ablauf() aus dem gesiegelten Verlauf (passt_angeboten()); die Seite kann den Schlüssel nicht setzen (bau_pruefen()).
const PASST_ANGEBOTEN = 'passt_angeboten';

/**
 * Die Sätze der PASST-WENN-Vorschläge der Anfrage 4 aus dem Verlauf: die letzte Antwort der KI, die solche Vorschläge hat. Leer, wenn
 * keine (etwa ohne Verlauf). Die Antwort steht im Verlauf als Text (JSON) oder als Liste von Textblöcken, wie web/api.php sie ausgibt.
 */
function passt_angeboten(array $nachrichten): array
{
    foreach (array_reverse($nachrichten) as $n) {
        if (!is_array($n) || ($n['role'] ?? '') !== 'assistant') {
            continue;
        }
        $c = $n['content'] ?? '';
        $text = is_string($c) ? $c : implode('', array_map(fn($b) => is_array($b) && ($b['type'] ?? '') === 'text' ? (string)($b['text'] ?? '') : '', is_array($c) ? $c : []));
        $d = json_decode($text, true);
        $v = is_array($d) && is_array($d['passt_wenn'] ?? null) ? ($d['passt_wenn']['vorschlaege'] ?? null) : null;
        if (is_array($v)) {
            return array_values(array_filter(array_map(fn($x) => is_array($x) && is_string($x['satz'] ?? null) ? trim($x['satz']) : '', $v), fn($x) => $x !== ''));
        }
    }
    return [];
}

/** Die angetippten Prüfpunkte: Einträge der PASST-WENN-Wahl, die wörtlich (ohne Leerraum am Rand) ein angebotener Satz sind. */
function passt_angetippt(array $w): array
{
    $angeboten = array_map(fn($x) => trim((string)$x), (array)($w[PASST_ANGEBOTEN] ?? []));
    return array_values(array_filter(array_map(fn($x) => trim((string)$x), (array)($w['passt_wenn'] ?? [])), fn($x) => $x !== '' && in_array($x, $angeboten, true)));
}

/** Die selbst getippten Einträge der PASST-WENN-Wahl: alle, die kein angebotener Satz sind. */
function passt_getippt(array $w): array
{
    $ang = passt_angetippt($w);
    return array_values(array_filter(array_map(fn($x) => trim((string)$x), (array)($w['passt_wenn'] ?? [])), fn($x) => $x !== '' && !in_array($x, $ang, true)));
}

/**
 * Angetippte Prüfpunkte, die die Zuordnung weglässt (Entscheidung passt-wenn): Sie nennt sie im Feld passt_weg, weil sie etwas widersprechen, das die
 * Person selbst getippt hat, oder weil sie sich an der ersten Antwort nicht prüfen lassen. Ob das so ist, urteilt die KI wie über jeden
 * Inhalt; der Server prüft nur die Herkunft: Es gilt nur ein Eintrag, der ohne Groß- und Kleinschreibung, Leerraum und Satzzeichen am
 * Rand genau ein angetippter Punkt ist. Ein selbst getippter Punkt fällt so nie weg, und kein Punkt wird umgeschrieben.
 * Ergebnis: die angetippten Punkte im Wortlaut der Wahl.
 */
function passt_weg_gueltig(array $eintraege, array $w): array
{
    $norm = fn(string $s) => mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', $s), " \t.!?;,"));
    $weg = array_map($norm, array_filter($eintraege, 'is_string'));
    return array_values(array_filter(passt_angetippt($w), fn($a) => in_array($norm($a), $weg, true)));
}

/**
 * Die Wahl ohne die angetippten Prüfpunkte, die die Zuordnung weglässt ($z['passt_weg'], Entscheidung passt-wenn): Sie gelten dann wie nie gewählt,
 * für den Prompt und für jede Prüfung der Zuordnung. Sind danach weder angetippte noch getippte Punkte übrig, gilt PASST WENN als
 * nicht gewählt (die Prüfpunkte der Zuordnung zählen, zuordnung_passt_vorlage()).
 */
function passt_weg_anwenden(array $w, array $z): array
{
    $weg = passt_weg_gueltig((array)($z['passt_weg'] ?? []), $w);
    if ($weg === []) {
        return $w;
    }
    $w['passt_wenn'] = array_values(array_filter((array)($w['passt_wenn'] ?? []), fn($x) => !in_array(trim((string)$x), $weg, true)));
    return $w;
}

/**
 * Gibt ein Prüfpunkt der KI einen angetippten wieder? Ja, wenn er ihm ohne Groß- und Kleinschreibung und Satzzeichen am Rand gleicht oder
 * wenn er die Inhaltswörter des angetippten nach derselben Definition wie zuordnung_doppelt() trägt (mindestens ZUORDNUNG_DOPPELT_MIN,
 * davon der Anteil ZUORDNUNG_DOPPELT_ANTEIL): „Es sind genau 8 bis 10 Folien“ gibt „Es sind 8 bis 10 Folien.“ wieder.
 */
function passt_gibt_wieder(string $punkt, string $angetippt): bool
{
    $norm = fn(string $s) => mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', $s), " \t.!?;,"));
    if ($norm($punkt) === $norm($angetippt)) {
        return true;
    }
    $woerter = array_values(array_unique(satz_inhaltswoerter($angetippt)));
    $klein = mb_strtolower($punkt);
    return count($woerter) >= ZUORDNUNG_DOPPELT_MIN
        && count(array_filter($woerter, fn($v) => inhaltswort_da($v, $klein))) >= ZUORDNUNG_DOPPELT_ANTEIL * count($woerter);
}

// Ein getipptes Ziel der Person, das man an der Antwort nicht sieht („ich bekomm eine bessere Note“, „ich kann dann mitreden“, „damit ich
// mitreden kann“). Ein Wunsch an die Antwort („ich will 3 beispiele mit lösung“) ist keines.
// Ziel ist, was die Person danach erreicht (damit/so dass, oder ich kann, bekomme, schaffe, bin …), nicht, was sie an der Antwort hat
// („ich weiß dann, womit ich anfange“, „ich hab dann 3 beispiele“: Tatsachen der Antwort, Prüfpunkte nach zuordnen.txt)
const PASST_ZIEL = '/^\s*(?:damit\s+(?:ich|wir)|so\s*dass\s+(?:ich|wir)|(?:ich|wir)\s+(?:kann|können|bekomm\p{L}*|krieg\p{L}*|schaff\p{L}*|bin|sind)(?!\p{L}))/iu';

/**
 * Ist ein getippter PASST-WENN-Eintrag ein Ziel der Person (PASST_ZIEL)? Dann gehört er nach
 * prompts/zuordnen.txt ins WOZU, außer er zeigt sich an einer Tatsache der Antwort; welches von beiden, entscheidet die Zuordnung, und
 * der Server nimmt beides an (zuordnung_passt_verloren(), zuordnung_passt_knapp()). Kein Ziel ist
 * nur ein Eintrag, der eine Menge der Antwort nennt: eine Zahl mit einer Einheit, die auch die FORM oder ein Eckdatum der Antwort nennt.
 */
function passt_ziel(string $p, array $w = []): bool
{
    if (muster_match(PASST_ZIEL, $p) !== 1) return false;
    $antwort = mb_strtolower(implode(' ', [(string)($w['form'] ?? ''), ...array_map(fn($e) => (string)eckdaten_satz($e),
        array_filter((array)($w['eckdaten'] ?? []), fn($e) => is_array($e) && eckdaten_bezug((string)($e['art'] ?? ''), (string)($e['bezug'] ?? '')) === 'antwort'))]));
    foreach (ECKDATEN_EINHEITEN as $formen) {
        $f = implode('|', array_map(fn($x) => preg_quote(mb_strtolower($x), '/'), $formen));
        if (muster_match('/\d+(?:[.,]\d+)?\s*(?:' . $f . ')(?!\p{L})/iu', $p) === 1 && muster_match('/(?<!\p{L})(?:' . $f . ')(?!\p{L})/iu', $antwort) === 1) return false;
    }
    return true;
}

/** Die selbst getippten Prüfpunkte ohne getippte Ziele (passt_ziel()): eine Definition für Vorlage, Vollständigkeit und Verlust. */
function passt_getippt_punkte(array $w): array
{
    return array_values(array_filter(passt_getippt($w), fn($p) => !passt_ziel((string)$p, $w)));
}

/**
 * Die Prüfpunkte der KI, die gelten (Entscheidung eckdaten-und-form): Hat die Person beim Schritt PASST WENN nichts gewählt und nichts getippt,
 * alle (die KI schreibt sie zu den Sachen aus Stoff und Lage). Sonst nur ausformulierte getippte Einträge: ohne Wiedergabe eines
 * angetippten (der steht schon, vom Server gesetzt) und höchstens einer je getipptem Eintrag, in der Reihenfolge der KI. Ohne getippten
 * Eintrag bleibt nichts: Die KI ergänzt nichts. Wie beim Wunsch zu ERST FRAGEN (zuordnung_glaetten()) gilt ein Feld der KI nur mit
 * Vorlage in einer Eingabe; der Server schreibt dabei keinen Satz um.
 */
function zuordnung_passt_vorlage(array $punkte, array $w): array
{
    $ang = passt_angetippt($w);
    $get = passt_getippt_punkte($w);
    if ($ang === [] && $get === []) {
        return $punkte;
    }
    $eigen = array_values(array_filter($punkte, fn($p) => array_filter($ang, fn($a) => passt_gibt_wieder((string)$p, $a)) === []));
    // höchstens einer je getipptem Eintrag: zuerst die, die einen getippten tragen (passt_punkt_traegt()), dann die übrigen in ihrer Reihenfolge
    $traegt = array_filter($eigen, fn($p) => array_filter($get, fn($g) => passt_punkt_traegt($g, mb_strtolower((string)$p), 1)) !== []);
    $nummern = array_slice([...array_keys($traegt), ...array_keys(array_diff_key($eigen, $traegt))], 0, count($get));
    sort($nummern);
    return array_map(fn($i) => $eigen[$i], $nummern);
}

/**
 * Trägt ein Text einen gewählten Punkt? Ja, wenn von dessen Wörtern ab fünf Buchstaben (ohne Füllwörter und Gesprächsreste) mindestens
 * die Hälfte im Text steht; ein Punkt mit weniger als $mindest solchen Wörtern gilt als getragen (für einen Verlust braucht es zwei
 * Wörter, für den Vorrang eines Punkts der KI eines). Dieselbe Definition für verlorene Prüfpunkte (zuordnung_passt_verloren()) und für
 * die Wahl der Prüfpunkte der KI (zuordnung_passt_vorlage()). $text klein geschrieben.
 */
function passt_punkt_traegt(string $punkt, string $text, int $mindest = 2): bool
{
    muster_match_all('/\p{L}{5,}/u', mb_strtolower(zuordnung_ohne_gespraech($punkt)), $x);
    $woerter = array_values(array_unique(array_filter($x[0], fn($wort) => !muster_match(FEIN_FUELLWORT, $wort))));
    return count($woerter) < $mindest || count(array_filter($woerter, fn($wort) => zuordnung_sache_im_text($wort, $text))) * 2 >= count($woerter);
}
