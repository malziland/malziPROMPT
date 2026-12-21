<?php
// Feinschliff: mischen, nachfragen, reparieren.

declare(strict_types=1);

/**
 * Die harten Mängel: alles außer der wiederholten Liste der Inhalte in der AUFGABE und Wortverlust in AUFGABE oder HINTERGRUND.
 * Jede Verschiebung von Inhalt zwischen Bausteinen („Inhalt verschoben“) ist hart: dann gilt die zusammengesetzte Fassung (Entscheidung ki-anbieter).
 * Eine Fassung mit nur weichen Mängeln ist besser als die ungeglättete Rohfassung.
 */
function feinschliff_hart(array $maengel): array
{
    return array_values(array_filter($maengel, fn($m) => !str_starts_with($m, 'AUFGABE wiederholt, was') && !str_contains($m, 'fehlen in AUFGABE oder HINTERGRUND')));
}

/**
 * Feinschliff je Teil: Hat auch der zweite Versuch harte Mängel, die Mischung mit den meisten geschliffenen Teilen aus beiden Versuchen ($alt: der erste),
 * deren übrige Teile aus dem Rohentwurf kommen und die als Ganzes keinen harten Mangel hat. Null, wenn keine passt.
 * Geprüft wird jede Mischung mit derselben feinschliff_maengel(), nichts wird gelockert.
 */
function feinschliff_mischen(array $neu, array $roh, string $kontext, string $idee = '', array $alt = []): ?array
{
    // Je Teil zur Wahl: letzter Versuch, früherer Versuch (falls vorhanden und anders), Rohentwurf
    $wahl = [];
    foreach (array_keys(FEIN_FELDER) as $f) {
        $r = (string)$roh[$f];
        $o = [];
        foreach ([$neu, $alt] as $q) {
            $t = (string)($q[$f] ?? '');
            if (array_key_exists($f, $q) && trim($t) !== trim($r) && !in_array($t, $o, true)) {
                $o[] = $t;
            }
        }
        $wahl[$f] = [...$o, $r]; // der Rohentwurf zuletzt
    }
    $beste = null;
    $beste_zahl = 0;
    $kombi = [[]];
    foreach ($wahl as $f => $o) { // alle Mischungen; gezählt werden geschliffene Teile, bei Gleichstand gilt die frühere (letzter Versuch zuerst)
        $n = [];
        foreach ($kombi as $k) {
            foreach ($o as $i => $t) {
                $n[] = $k + [$f => [$t, $i < count($o) - 1]];
            }
        }
        $kombi = $n;
    }
    foreach ($kombi as $k) {
        $zahl = count(array_filter($k, fn($x) => $x[1]));
        if ($zahl <= $beste_zahl || $k === array_map(fn($f) => [(string)($neu[$f] ?? ''), true], array_combine(array_keys(FEIN_FELDER), array_keys(FEIN_FELDER)))) {
            continue; // „alles aus dem letzten Versuch“ ist schon geprüft
        }
        $mix = array_map(fn($x) => $x[0], $k);
        if (feinschliff_hart(feinschliff_maengel($mix, $roh, $kontext, $idee)) === []) {
            $beste = $mix;
            $beste_zahl = $zahl;
        }
    }
    return $beste;
}

/**
 * Zweiter Versuch: die erste Fassung und genau die Punkte, an denen sie gescheitert ist.
 * Ist die erste Antwort unbrauchbar (kein JSON), wird die Anfrage unverändert wiederholt.
 */
function feinschliff_nachfrage(array $ki_nachrichten, mixed $daten, array $maengel): array
{
    if (!is_array($daten) || $maengel === []) {
        return $ki_nachrichten;
    }
    return [...$ki_nachrichten,
        ['role' => 'assistant', 'content' => json_encode($daten, JSON_UNESCAPED_UNICODE)],
        ['role' => 'user', 'content' => 'Diese Fassung hält die Regeln nicht ein: ' . implode('; ', $maengel)
            . '. „neue Wörter“ heißt: Diese Wörter stehen nicht im Rohentwurf, lass sie weg oder nimm die Wörter aus dem Rohentwurf. '
            . 'Steht bei einem Punkt ein Teil dabei, änderst du nur diesen Teil; dasselbe Wort in anderen Teilen bleibt stehen. '
            . '„PASST WENN: Prüfpunkt fehlt“ heißt: Jeder Prüfpunkt aus dem Rohentwurf steht wieder in passt_wenn. „PASST WENN: neuer Prüfpunkt“ heißt: Nimm diesen Punkt heraus. '
            . '„Wörter aus dem Rohentwurf fehlen“ heißt: Nimm diese Wörter oder ihre Aussage wieder auf. Streich im zweiten Versuch nichts, was im Rohentwurf steht. '
            . '„AUFGABE zu lang“ oder „AUFGABE wiederholt“ heißt: Die aufgabe sagt nur, was die KI tun soll; Inhalte, Zahlen und Prüfpunkte bleiben in ihren Teilen. '
            . '„Inhalt verschoben“ heißt: Dieser Inhalt steht im Rohentwurf in einem anderen Teil; lass ihn genau dort und nimm ihn aus dem Teil, in den du ihn geschrieben hast. '
            . 'Behebe genau diese Punkte und lass alles andere so, wie du es geschrieben hast. Antworte wieder mit allen fünf Feldern.']];
}

/**
 * Kleine Fehler, die der Server sicher selbst richtet, statt die ganze Fassung zu verwerfen:
 * ein „genau“ vor einer Zahl in einem Teil, in dem es im Rohentwurf nicht stand („genau 10 Fragen“ -> „10 Fragen“).
 */
function feinschliff_reparieren(array $neu, array $roh): array
{
    // gilt für „genau“, „mindestens“ und „höchstens“ vor einer Zahl oder einem Zahlwort, wenn das Wort im ganzen
    // Rohentwurf nicht vorkommt (frei erfunden). Steht „höchstens“ oder „mindestens“ in einem anderen Teil, ist das
    // neue eine Kopie davon (meist aus PASST WENN); gestrichen bliebe eine feste Zahl. Es bleibt stehen und gilt als Mangel.
    $g_alle = feinschliff_grenzen(implode(' ', $roh));
    $zahl = '(?=\d|(?:ein|eine|einen|zwei|drei|vier|fünf|sechs|sieben|acht|neun|zehn)(?!\p{L}))';
    foreach (array_keys(FEIN_FELDER) as $feld) {
        if (!is_string($neu[$feld] ?? null)) {
            continue;
        }
        $g = feinschliff_grenzen($roh[$feld]);
        foreach (['genau' => 'genau', 'mindestens' => 'mindestens|wenigstens', 'höchstens' => 'höchstens|maximal'] as $art => $woerter) {
            if ($g[$art] === 0 && ($art === 'genau' || $g_alle[$art] === 0)) {
                $neu[$feld] = (string)muster_replace('/(?<!\p{L})(?:' . $woerter . ')\s+' . $zahl . '/iu', '', $neu[$feld]);
            }
        }
    }
    return $neu;
}

/** Der fertige Prompt aus der geschliffenen Fassung: feste Absätze und Sätze vom Server. */
function feinschliff_prompt(array $w, array $neu): string
{
    $neu = feinschliff_reparieren($neu, feinschliff_roh($w));
    $t = prompt_teile($w);
    foreach (FEIN_FELDER as $feld => $name) {
        $t[$name] = trim((string)muster_replace('/\s+/u', ' ', (string)$neu[$feld]));
        $t[$name] = mb_strtoupper(mb_substr($t[$name], 0, 1)) . mb_substr($t[$name], 1); // kein kleiner Anfang nach dem Feinschliff
    }
    $t['PASST WENN'] .= ' ' . FIXSATZ_PRUEFEN;
    return prompt_text($t);
}
