<?php
// Zuordnung: Widersprüche, offener Stoff, beantwortete Fragen.

declare(strict_types=1);

// Eine Menge mit Einheit: Zahl (Ziffern oder Zahlwort), höchstens zwei Wörter, Einheit (Wortanfang wie KONZEPT_EINHEIT, dazu Zeit)
const ZUORDNUNG_MENGE_EINHEIT = '(?<![\p{L}\d.,])(\d+|zwei|drei|vier|fünf|sechs|sieben|acht|neun|zehn|elf|zwölf|fünfzehn|zwanzig|dreißig)\s+(?:[\p{L}-]+\s+){0,2}?(\p{L}*(?:aufgabe|frage|beispiel|wörter|wort|sätze|satz|seite|folie|punkt|absätz|absatz|zeile|übung|vokabel|karte|thema|themen|idee|tipp|schritt|rechnung|minute|stunde|woche|tag|monat|etappe)\p{L}*)';

/**
 * Befunde zu Widersprüchen in der Zuordnung (Entscheidung ablauf): Ein Prüfpunkt nennt zu einer Einheit eine andere Zahl als FORM
 * oder AUFGABE, die diese Zahl nicht nennt („genau 8 Fragen“ gegen „10 Quizfragen“; nur Zahlen ohne Grenzwort und außerhalb einer
 * Spanne: „höchstens 200 Wörter“ oder „150 bis 200 Wörter“ und „150 Wörter“ widersprechen sich nicht); FORM verlangt zugleich kurz und ausführlich.
 * Nicht gemeldet wird, was schon in den Eingaben ($w: FORM, AUFGABE, PASST WENN) genauso widersprüchlich steht.
 */
function zuordnung_widerspruch(array $z, array $w = []): array
{
    $mengen = function (string $t): array {
        muster_match_all('/(?<!höchstens\s)(?<!mindestens\s)(?<!maximal\s)(?<!bis\szu\s)(?<!bis\s)(?<!etwa\s)(?<!ca\.\s)(?<!-)(?<!–)(?<!–\s)' . ZUORDNUNG_MENGE_EINHEIT . '/iu', $t, $x, PREG_SET_ORDER);
        return array_map(fn($y) => [(string)zahl_wert($y[1]), mb_substr(mb_strtolower($y[2]), 0, 5), $y[2]], $x);
    };
    // Paare [Zahl im Prüfpunkt, Einheit] mit anderer Zahl vorn (AUFGABE, FORM)
    $paare = function (string $vorn_text, array $punkte) use ($mengen): array {
        $vorne = $mengen($vorn_text);
        $aus = [];
        foreach ($punkte as $p) {
            foreach ($mengen((string)$p) as [$zahl, $einheit, $wort]) {
                $gleich = array_values(array_filter($vorne, fn($v) => $v[1] === $einheit));
                if ($gleich !== [] && !in_array($zahl, array_column($gleich, 0), true)) {
                    $aus["$zahl $einheit"] = "PASST WENN: „{$zahl} {$wort}“ widerspricht FORM („" . $gleich[0][0] . ' ' . $gleich[0][2] . '“)';
                }
            }
        }
        return $aus;
    };
    // ein Widerspruch, der schon in den Eingaben steht (die Person hat beides gewählt), ist keine Nachfrage: die KI kann ihn nicht auflösen
    $schon = $paare((string)($w['aufgabe'] ?? '') . ' ' . (string)($w['form'] ?? ''), (array)($w['passt_wenn'] ?? []));
    $aus = array_values(array_diff_key($paare($z['aufgabe'] . ' ' . $z['form'], $z['passt_wenn']), $schon));
    $kurz_lang = fn(string $t) => muster_match('/(?<!\p{L})(?:kurz\p{L}*|knapp\p{L}*)/iu', $t) && muster_match('/(?<!\p{L})ausführlich\p{L}*/iu', $t);
    if ($kurz_lang($z['form']) && !$kurz_lang((string)($w['form'] ?? ''))) {
        $aus[] = 'FORM: widersprüchliche Länge (kurz und ausführlich)';
    }
    return array_values(array_unique($aus));
}

// Zeichen und Wörter, mit denen jemand eine Sache als unsicher nennt („xverweis?“, „material unbekannt“, „zeichnungen unklar“)
// „unklar“, „unbekannt“, „unsicher“ nur als nachgestellte Aussage über die Sache, nicht als Teil ihres Namens („gleichungen mit 2 unbekannten“)
const STOFF_UNSICHER = '/\?|(?<!\p{L})(?:wei(?:ß|ss)\s+(?:\p{L}+\s+){0,2}?nicht|keine\s+ahnung|vielleicht|eventuell|evtl)(?!\p{L})|(?<!\p{L})(?:unklar|unbekannt|unsicher)[\s.!)]*$/iu';

/**
 * Befund: Ein Eintrag im stoff ist etwas, das die Person nicht sicher weiß. Erkannt über die Herkunft, nicht
 * über Wörter der KI: (1) Jedes Inhaltswort des Eintrags steht auch in einem Satz in offen („Buchaufgaben“ neben „Ich weiß nicht, welche
 * Buchaufgaben drankommen“), oder (2) der Eintrag gibt einen selbst getippten Teil wieder, den die Person als unsicher genannt hat
 * (STOFF_UNSICHER: „p=u*i?“, „xverweis?“, „material unbekannt“). Was unsicher ist, steht nach „Halte dich an diese Angaben:“ sonst als
 * Vorgabe da. Im Fall (1) sagt die Meldung „ist offen, keine Angabe (steht in offen)“: zuordnung_reparieren() darf den Eintrag streichen.
 * Im Fall (2) ist der Eintrag die einzige Stelle mit der Sache der Person: nur Befund, die Nachfrage holt ihn nach offen.
 */
function zuordnung_stoff_offen(array $z, array $w, string $idee): array
{
    $offen = mb_strtolower(implode(' ', (array)($z['offen'] ?? [])));
    $kern = fn(string $x) => (string)muster_replace('/[^\p{L}\d]+/u', '', mb_strtolower($x));
    $sichere = [];
    foreach ([(string)($w['stichwort'] ?? ''), ...array_map('strval', (array)($w['inhalte'] ?? []))] as $e) {
        foreach (muster_split('/[,;\n]+/u', $e) ?: [] as $teil) {
            if (trim($teil) !== '' && !muster_match(STOFF_UNSICHER, $teil)) {
                $sichere[] = mb_strtolower($teil);
            }
        }
    }
    $unsicher = []; // je unsicher getipptem Teil: [Teil, Wörter ab drei Buchstaben ohne die Wörter des Unsicherseins, Kern aus Buchstaben und Ziffern]
    foreach (getippt_texte($w, $idee) as [$feld, $text]) {
        if ($feld === 'idee') {
            continue; // ein Fragezeichen in der ersten Eingabe ist eine Bitte („photosynthese?“), keine Unsicherheit über den Stoff
        }
        foreach (muster_split('/[,;\n]+|(?<=[.!])\s+/u', $text) ?: [] as $teil) {
            if (!muster_match(STOFF_UNSICHER, $teil)) {
                continue;
            }
            $ohne = (string)muster_replace(STOFF_UNSICHER, ' ', $teil);
            $x = [array_values(array_filter(satz_inhaltswoerter($ohne), fn($v) => !muster_match('/^\d/u', $v)))];
            if (($k = $kern($ohne)) !== '' && count($x[0]) <= 4) {
                $unsicher[] = [trim($teil), $x[0], $k];
            }
        }
    }
    $aus = [];
    foreach ((array)($z['stoff'] ?? []) as $s) {
        $wo = satz_inhaltswoerter((string)$s);
        // Fall (1) nur, wenn keine Eingabe ohne Zeichen von Unsicherheit die Sache trägt (Beispiel: „zellteilung, mitose,
        // meiose“ angetippt bleibt Stoff, auch wenn offen fragt, ob Mitose und Meiose beide drankommen)
        $sicher = array_filter($sichere, fn($e) => array_filter($wo, fn($v) => !inhaltswort_da($v, $e)) === []) !== [];
        $grund = !$sicher && $offen !== '' && $wo !== [] && array_filter($wo, fn($v) => !inhaltswort_da($v, $offen)) === [] ? 'steht in offen' : '';
        $klein = mb_strtolower((string)$s);
        foreach ($grund === '' ? $unsicher : [] as [$teil, $tw, $k]) {
            if ($tw !== [] ? array_filter($tw, fn($v) => !inhaltswort_da($v, $klein)) === [] : mb_strlen($k) >= 3 && str_contains($kern((string)$s), $k)) {
                $grund = "getippt als unsicher: „{$teil}“";
                break;
            }
        }
        if ($grund !== '') {
            // steht die Sache schon in offen, darf die Reparatur den Eintrag streichen (nichts geht verloren); sonst holt die Nachfrage
            // ihn nach offen, denn der Eintrag ist die einzige Stelle, an der die Sache der Person steht
            $aus[] = 'HINTERGRUND: stoff „' . $s . '“ ' . ($grund === 'steht in offen' ? 'ist offen, keine Angabe (steht in offen)' : "ist unsicher, gehört nach offen ($grund)");
        }
    }
    return $aus;
}

/**
 * Befund: Ein Satz in offen gibt eine Eckdaten-Frage wieder, die die Person beantwortet hat („Ich weiß nicht, wie
 * lange mein Pflichtpraktikum dauert.“ neben dem angetippten Wert „12 Wochen“). Erkannt über die Frage, nicht über Wörter: Jedes
 * Inhaltswort des Satzes (ohne die Wörter des Nichtwissens) steht in der Frage oder im Satz des Werts. Die Meldung sagt „widerspricht den
 * Eckdaten“: zuordnung_reparieren() darf den Eintrag streichen, sonst holt die Nachfrage ihn heraus.
 */
function zuordnung_offen_beantwortet(array $z, array $w): array
{
    $werte = [];
    foreach (eckdaten_werte($w) as $e) {
        $werte[$e['art']] = $e;
    }
    $aus = [];
    foreach (eckdaten_fragen($w) as $f) {
        $wert = $werte[$f['art']] ?? null;
        if ($f['frage'] === '' || $wert === null && !eckdaten_frage_spaeter_beantwortet($f, $w)) {
            continue;
        }
        $bezug = mb_strtolower($f['frage'] . ' ' . ($wert !== null ? (string)eckdaten_satz($wert) : ''));
        foreach ((array)($z['offen'] ?? []) as $o) {
            if (muster_match('/(?<!\p{L})ob(?!\p{L})/iu', (string)$o)) {
                continue; // ein „ob“ fragt nach Ja oder Nein („ob meine Präsentation zu lange dauert“), nicht nach dem Wert
            }
            $woerter = array_filter(satz_inhaltswoerter(zuordnung_ohne_reste((string)$o)), fn($v) => !muster_match('/^(?:weiß|weiss|wissen|nicht|unsicher|sicher|unklar|genau|keine|ahnung|(?:mein|dein|sein|ihr|unser|euer|eur)\p{L}*)$/u', $v)
                && !muster_match(FEIN_FUELLWORT, $v));
            if ($woerter !== [] && array_filter($woerter, fn($v) => !inhaltswort_da($v, $bezug)) === []) {
                $aus[] = 'HINTERGRUND: „' . rtrim((string)$o, ' .') . '“ widerspricht den Eckdaten (die Frage „' . $f['frage'] . '“ ist beantwortet' . ($wert !== null ? ': ' . eckdaten_wert_text($wert) : '') . ')';
            }
        }
    }
    // eine offene Eckdaten-Frage, die ein Satz der KI mit einem Wert beantwortet, den keine Eingabe trägt („Der Termin ist in 4 Monaten.“,
    // gefragt war „Wie lange ist es noch bis zur Abgabe?“, angetippt nur der Zeitraum): erfunden, über die Herkunft erkannt
    $eingaben = implode("\n", array_filter(zuordnung_eingaben($w), fn($x) => !in_array($x, eckdaten_saetze($w), true)));
    foreach (eckdaten_fragen($w) as $f) {
        $art = ECKDATEN_ARTEN[$f['art']] ?? [];
        if ($f['frage'] === '' || isset($werte[$f['art']]) || empty($art['einheiten']) || eckdaten_frage_spaeter_beantwortet($f, $w)) {
            continue;
        }
        foreach (['lage' => 'HINTERGRUND', 'form' => 'FORM'] as $feld => $name) {
            foreach (text_saetze((string)($z[$feld] ?? '')) as $s) {
                muster_match_all('/(\d+(?:[.,]\d+)?)\s+(\p{L}+)/u', einheit_lang($s), $x, PREG_SET_ORDER);
                foreach ($x as [, $zahl, $wort]) {
                    $k = eckdaten_einheit_von($wort);
                    $v = ['art' => $f['art'], 'zahl' => $zahl, 'einheit' => (string)$k, 'bezug' => $f['bezug']];
                    if ($k !== null && array_key_exists($k, $art['einheiten']) && eckdaten_wert_da($v, $s, $w) && !eckdaten_wert_da($v, $eingaben, $w)
                        && !in_array($zahl, zuordnung_zahlen_da($eingaben), true)) {
                        $aus[] = "$name: „" . rtrim($s, ' .') . '“ widerspricht den Eckdaten (die Frage „' . $f['frage'] . '“ hat die Person offen gelassen)';
                    }
                }
            }
        }
    }
    return array_values(array_unique($aus));
}

/**
 * Befunde, wenn die Zuordnung zu einer Einheit der Eckdaten (eckdaten_saetze()) eine andere Menge nennt (Entscheidung eckdaten-und-form):
 * „Erstell 10 bis 15 Übungsaufgaben“ neben „Es sind 10 Aufgaben.“, „für 4 bis 6 Wochen“ neben „… in 4 Wochen.“ Gezählt wird eine Zahl,
 * die in keinem Eckdaten-Satz zu dieser Einheit steht, wenn sie Teil einer Spanne oder größer als jede Eckdaten-Zahl dieser Einheit
 * ist; eine kleinere Einzelzahl („die ersten 2 Wochen Grundlagen“) ist eine Einteilung, kein Widerspruch. Einheit: der Kern des
 * Worts, und zwar der letzte („Übungsaufgaben“ = „Aufgaben“, nicht „Übung“).
 */
function zuordnung_eckdaten_widerspruch(array $z, array $w): array
{
    $kern = fn(string $wort) => muster_match('/^.*(aufgabe|frage|beispiel|wörter|wort|sätze|satz|seite|folie|punkt|absätz|absatz|zeile|übung|vokabel|karte|minute|stunde|woche|tag|monat)/iu', $wort, $k)
        ? strtr(mb_strtolower($k[1]), ['wörter' => 'wort', 'sätze' => 'satz', 'absätz' => 'absatz']) : '';
    $zahl = fn(string $x) => (string)(ZAHLWOERTER[mb_strtolower($x)] ?? $x);
    $fest = []; // Einheit => Zahlen der Eckdaten
    foreach (eckdaten_saetze($w) as $s) {
        if (muster_match_all('/' . ZUORDNUNG_MENGE_EINHEIT . '/iu', $s, $x, PREG_SET_ORDER)) {
            foreach ($x as $y) {
                $fest[$kern($y[2])][] = $zahl($y[1]);
                if (muster_match('/(\d+)\s*(?:bis|–|-)\s*' . preg_quote($y[1], '/') . '/u', $s, $v)) {
                    $fest[$kern($y[2])][] = $v[1];
                }
            }
        }
    }
    unset($fest['']);
    if ($fest === []) {
        return [];
    }
    $aus = [];
    foreach (['AUFGABE' => [$z['aufgabe']], 'FORM' => [$z['form']], 'PASST WENN' => $z['passt_wenn']] as $name => $texte) {
        foreach ($texte as $t) {
            muster_match_all('/' . ZUORDNUNG_MENGE_EINHEIT . '/iu', (string)$t, $x, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($x as $y) {
                $e = $kern($y[2][0]);
                $n = $zahl($y[1][0]);
                if (!isset($fest[$e]) || in_array($n, $fest[$e], true)) {
                    continue;
                }
                $spanne = muster_match('/(?:\d+|' . implode('|', array_keys(ZAHLWOERTER)) . ')\s*(?:bis|–|-)\s*$/iu', substr((string)$t, max(0, $y[0][1] - 20), min(20, $y[0][1])));
                if ($spanne || (int)$n > max(array_map('intval', $fest[$e]))) {
                    $aus[] = "$name: „{$y[0][0]}“ widerspricht den Eckdaten (" . implode(', ', array_filter(eckdaten_saetze($w), fn($s) => $kern($s) === $e || str_contains(mb_strtolower($s), $e))) . ')';
                }
            }
        }
    }
    return array_values(array_unique($aus));
}
