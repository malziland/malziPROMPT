<?php
// Zuordnung: verlorene Lage (Entscheidung ablauf), Nachfragen, Reparieren.

declare(strict_types=1);

/**
 * Gewählte Punkte zu „Wobei brauchst du am meisten Hilfe?“ (Entscheidung fragen; in älteren Ständen Vorwissen und „Wo hängst du?“), die im
 * HINTERGRUND der Zuordnung verloren sind (Entscheidung ablauf), wie
 * zuordnung_passt_verloren(): Von den Wörtern ab fünf Buchstaben (ohne Füllwörter und Gesprächsreste) steht weniger als die Hälfte
 * in Lage und Stoff. Befund (Verlust): Der zweite Versuch holt den Punkt nach, danach bleibt er Befund (Entscheidung eckdaten-und-form).
 */
function zuordnung_lage_verloren(array $z, array $w): array
{
    $ziel = mb_strtolower(implode(' ', [$z['lage'], ...$z['stoff']]));
    $aus = [];
    foreach (['vorwissen', 'haengt'] as $f) {
        foreach ((array)($w[$f] ?? []) as $p) {
            muster_match_all('/\p{L}{5,}/u', mb_strtolower(zuordnung_ohne_gespraech((string)$p)), $x);
            $woerter = array_values(array_unique(array_filter($x[0], fn($wort) => !muster_match(FEIN_FUELLWORT, $wort))));
            if (count($woerter) >= 2 && count(array_filter($woerter, fn($wort) => zuordnung_sache_im_text($wort, $ziel))) * 2 < count($woerter)) {
                $aus[] = 'HINTERGRUND: gewählter Punkt „' . trim((string)$p, " .") . '“ fehlt';
            }
        }
    }
    return $aus;
}

/** Ist unter den Mängeln und Befunden etwas Verlorenes (ein Wort fehlt, eine Zahl oder Grenze ist weggefallen)? */
function zuordnung_verlust(array $maengel): bool
{
    return muster_grep('/fehlt(?: \(steht nirgends im Prompt\))?$|weggefallen/u', $maengel) !== [];
}

/**
 * Hat die zweite Fassung ($z2) außer den Sätzen mit Befund nichts geändert? Jeder Satz der ersten ($z1, text_einheiten() je Feld),
 * der kein Wort aus einem Befund trägt (das Wort in „…“ der Meldung, Zahlen in Klammern), steht in der zweiten wieder (ohne Rücksicht
 * auf Groß- und Kleinschreibung, Leerraum und Schlusszeichen).
 */
function zuordnung_nur_befund_geaendert(array $z1, array $z2, array $maengel): bool
{
    $woerter = [];
    foreach ($maengel as $m) {
        muster_match_all('/„([^“]+)“/u', $m, $q);
        foreach ($q[1] as $x) {
            array_push($woerter, ...array_filter(muster_split('/[\/\s]+/u', $x) ?: [], fn($w) => $w !== ''));
        }
        if (muster_match('/\(([\d, .]+)\)/u', $m, $n)) {
            array_push($woerter, ...array_filter(array_map('trim', explode(',', $n[1]))));
        }
    }
    $saetze = fn(array $z) => text_einheiten(implode("\n", [$z['aufgabe'], $z['wozu'], $z['lage'], ...$z['stoff'], $z['form'], ...$z['passt_wenn']]));
    $norm = fn(string $x) => mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', $x), " .!?"));
    $neu = array_flip(array_map($norm, $saetze($z2)));
    foreach ($saetze($z1) as $satz) {
        $betroffen = array_filter($woerter, fn($w) => muster_match('/^\d/u', $w) ? in_array($w, zuordnung_zahlen_da($satz), true)
            : (mb_strlen($w) < 5 ? muster_match('/(?<!\p{L})' . preg_quote($w, '/') . '/iu', $satz) === 1 : zuordnung_sache_im_text($w, $satz)));
        if ($betroffen === [] && !isset($neu[$norm($satz)])) {
            return false;
        }
    }
    return true;
}

/**
 * Die harten Mängel einer Zuordnung: eine neue oder sicher verlorene Zahl, ein erfundenes Schulfach, eine Verneinung dazu, weg oder umgangen, eine Lücke im Aufbau (leerer
 * Baustein, Zeichen, Überschrift) oder eine unbrauchbare Antwort. Weich sind doppelte Sätze, Länge, Mengengrenzen, Verteilung und
 * eine Zahl, die vielleicht weggefallen ist (widerrufen oder einer anderen Eingabe widersprechend, zuordnung_maengel()).
 */
function zuordnung_hart(array $maengel): array
{
    return array_values(array_filter($maengel, fn($m) => muster_match('/^(?:neue Zahl|Zahl weggefallen|Fach dazugekommen|„nicht\/kein\/ohne“|unbrauchbar|' . MUSTER_NICHT_MOEGLICH . ')|fehlt$|mit Zeichen|Überschrift/u', $m) === 1));
}

/**
 * Was einen zweiten Versuch der Zuordnung rechtfertigt (Entscheidung ablauf): harte Mängel (zuordnung_hart()), Verlorenes
 * (zuordnung_verlust()), Erfundenes (ein Wort, eine Grenze, eine Wertung oder eine Verneinung dazu), Widersprüche, Bruchstücke,
 * Gesprächsreste, die sich nicht ohne Inhalt streichen lassen, zu wenige Prüfpunkte, eine Angabe an zwei Orten und eine Formangabe in
 * der AUFGABE (Entscheidung eckdaten-und-form).
 * Kein zweiter Versuch für Stil: ein Satz ohne Festlegung, eine erfundene Bedingung, ein Teil, der nicht zur Aufgabe passt, Länge,
 * ein wortgleich doppelter Satz, eine Verneinung über die Person, die die Lage anders sagt. Was davon zuordnung_reparieren() nicht
 * streichen konnte, bleibt Befund der geltenden Fassung.
 */
function zuordnung_nachfragen(array $maengel): array
{
    $stil = '/ohne neue Festlegung|Bedingung „|passt nicht zu dieser Aufgabe|viel länger|steht doppelt|Verneinung über die Person anders gesagt/u';
    return array_values(array_filter($maengel, fn($m) => zuordnung_hart([$m]) !== [] || zuordnung_verlust([$m]) || !muster_match($stil, $m)));
}

/**
 * Repariert eine geprüfte Zuordnung ($s aus zuordnung_ablauf(), $pruefen prüft eine Zuordnung neu), statt sie zu verwerfen: Je Runde
 * wird jeder Satz (AUFGABE und WOZU nur, wenn dort mehr als ein Satz steht; Lage und FORM je Satz; Stoff und PASST WENN je Eintrag)
 * probeweise ganz gestrichen, der trägt, was eine Meldung beanstandet (das Zitat in „…“, bei einer Grenze ihre Grenzwörter, eine neue
 * Zahl, ein erfundenes Fach), und auf den kein anderer Satz verweist (satz_streichbar()). Umgeschrieben, ergänzt oder mitten im Satz
 * gekürzt wird kein Satz (Entscheidung eckdaten-und-form). Es gilt die Probe mit den wenigsten Mängeln und Befunden, wenn sie weniger hat
 * und keinen neuen (auch kein verlorenes Wort und keine verlorene Zahl). Bleibt ein Mangel, steht er als Befund da. Höchstens acht
 * Runden. Ergebnis: [$s, Liste der Reparaturen].
 */
function zuordnung_reparieren(array $s, callable $pruefen, array $w = []): array
{
    if (!isset($s['prompt'])) {
        return [$s, []];
    }
    $alle = fn(array $x) => [...$x['server_maengel'], ...$x['befunde']];
    // kein Wort der Person (ab fünf Buchstaben, Wortstamm) darf mit dem gestrichenen Satz verschwinden, außer es ist Teil eines Gesprächsrests
    muster_match_all('/\p{L}{5,}/u', mb_strtolower(implode(' ', zuordnung_eingaben($w))), $q);
    $rest = [];
    foreach ($alle($s) as $m) {
        if (muster_match('/Gesprächsrest \(„([^“]+)“/u', $m, $g)) {
            muster_match_all('/\p{L}+/u', mb_strtolower($g[1]), $r);
            array_push($rest, ...$r[0]);
        }
    }
    $eigene = array_values(array_unique(array_map(fn($v) => mb_substr($v, 0, 5), array_diff($q[0], $rest))));
    // kurze Inhaltswörter der Person („don't“, „mA“, „kΩ“, „b und d“) als ganzes Wort, ohne Fürwörter und Füllwörter (Entscheidung nichts-geht-verloren)
    muster_match_all('/(?<![\p{L}\p{N}])[\p{L}\p{N}]{2,4}(?![\p{L}\p{N}])/u', mb_strtolower(implode(' ', zuordnung_eingaben($w))), $kq);
    $kurz = array_values(array_unique(array_filter(array_diff($kq[0], $rest), fn($v) => !muster_match('/^\d+$/u', $v)
        && !muster_match(PASST_LEERWORT, $v) && !muster_match(FEIN_FUELLWORT, $v) && !in_array($v, DEUTEN_STOPPWORT, true)
        && !in_array($v, ZUORDNUNG_KURZ_LEER, true))));
    // die angetippten Prüfpunkte stehen im Prompt, ohne Teil der Zuordnung zu sein (Entscheidung eckdaten-und-form): ihr Wort trägt schon der Server
    $fest = mb_strtolower(implode("\n", passt_angetippt(passt_weg_anwenden($w, $s['zuordnung'] ?? []))));
    $traeger = function (array $z) use ($eigene, $kurz, $fest): array {
        $t = mb_strtolower(zuordnung_text(['fehlt' => []] + $z)) . "\n" . $fest; // ein Satz in fehlt trägt kein Wort der Person
        return [...array_filter($eigene, fn($st) => str_contains($t, $st)),
            ...array_filter($kurz, fn($k) => muster_match('/(?<![\p{L}\p{N}])' . preg_quote($k, '/') . '(?![\p{L}\p{N}])/u', $t) === 1)];
    };
    $getan = [];
    for ($runde = 0; $runde < 8 && ($m = $alle($s)) !== []; $runde++) {
        $best = null;
        foreach (zuordnung_proben($s['zuordnung'], $m) as [$was, $z2]) {
            if (array_diff($traeger($s['zuordnung']), $traeger($z2)) !== []) {
                continue; // die Probe nähme Inhalt der Person mit
            }
            $k = $pruefen($z2);
            $mk = $alle($k);
            if (count($mk) < count($m) && array_diff($mk, $m) === [] && ($best === null || count($mk) < count($alle($best[1])))) {
                $best = [$was, $k];
            }
        }
        if ($best === null) {
            break;
        }
        $getan[] = $best[0];
        $s = $best[1] + $s;
    }
    return [$s, $getan];
}
