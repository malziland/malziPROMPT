<?php
// Wiedergabe für tests/lauf.php (PB_WIEDERGABE=<Ergebnisordner>): Die simulierte Person antwortet wie in einem früheren Lauf,
// damit ein Vorher-nachher-Vergleich nicht vom Zufall der Simulation abhängt. Schlüssel ist je Fall der Schritt (klasse,
// aufgabe, stichwort, eckdaten, inhalte, vorwissen, haengt, wozu, form, passt_wenn), nicht der Wortlaut des Bildschirms; zeigt die Seite
// einen Schritt mehrmals (Nachfrage, Rücknahme), gelten die Antworten in der Reihenfolge des alten Laufs.
// Die Wiedergabe taugt nur, solange der Ablauf gleich bleibt: Übertragen wird eine Antwort nur auf einen unveränderten Bildschirm.
// Eine Knopfwahl gilt, wenn jeder gewählte Knopf mit gleichem Text wieder dasteht (an anderer Stelle mit neuer Nummer oder neuem
// Buchstaben); eigener Text und „weiter“ gelten nur, wenn die Knöpfe dieselben sind wie damals. Sonst simuliert lauf.php den
// Bildschirm frisch („geändert“), statt eine alte Wahl als getippten Text weiterzugeben: Das würde den Ablauf selbst ändern (Deutung,
// eigene AUFGABE ohne Lücke und Eckdaten, kein fester Satz). Schritte ohne alte Antwort simuliert lauf.php ebenfalls frisch („neu“).
// Braucht tests/eingabe.php (nummern_text()) und lib/regeln/.

declare(strict_types=1);

/**
 * Knöpfe aus einem gespeicherten Bildschirm, für Läufe ohne das Feld 'knoepfe'. Gewöhnlicher Schritt: Liste der Knopftexte
 * (Index 0 ist Nummer 1); Eckdaten: Buchstabe => „Zeile: Knopf“; Klassenwahl: leer (feste Knöpfe).
 */
function wiedergabe_knoepfe_aus_bild(string $schritt, string $bild): array
{
    $k = [];
    if ($schritt === 'klasse') return $k;
    foreach (explode("\n", $bild) as $z) {
        if (preg_match('/^(?:Hinweis|Frage|Warum)[:?]/u', $z)) continue;
        if ($schritt === 'eckdaten') { // „Zeile: Knöpfe“; die Zeile ist die Frage (Entscheidung ablauf), früher der Titel der Reihe
            if (!preg_match('/^(.+?): ((?:[A-Z]|\d+)\. .*)$/u', $z, $m)) continue; // Läufe vor dem: Nummern statt Buchstaben
            foreach (preg_split('/ {3}/u', $m[2]) as $teil) {
                if (preg_match('/^([A-Z]|\d+)\. (.+)$/u', trim($teil), $t)) $k[$t[1]] = $m[1] . ': ' . trim($t[2]);
            }
        } elseif (preg_match('/^(\d+)\. (.+?)(?: \(Empfohlen\))?$/u', $z, $m)) {
            $k[(int)$m[1] - 1] = $m[2];
        }
    }
    return $k;
}

/** Knöpfe der Eckdaten-Seite (Entscheidung ablauf) im selben Format wie wiedergabe_knoepfe_aus_bild(): Buchstabe => „Frage: Knopf“. */
function wiedergabe_eck_knoepfe(array $eckdaten, array $nr): array
{
    return array_map(fn($k) => $eckdaten['fragen'][$k['teil']]['frage'] . ': ' . trim($k['gross'] . ' ' . $k['klein']), $nr);
}

/**
 * Antworten eines früheren Laufs je Schritt: [schritt => [['text' => …, 'knoepfe' => […]], …]] in der Reihenfolge des Laufs.
 * null, wenn der Fall im Ordner fehlt. Wirft eine Ausnahme, wenn die Datei kein Ergebnis von tests/lauf.php ist oder der Fall
 * dort anders heißt (anderer Satz).
 */
function wiedergabe_laden(string $ordner, int $nr, string $titel): ?array
{
    $p = rtrim($ordner, '/') . "/fall-$nr.json";
    if (!is_file($p)) return null;
    $d = json_decode((string)file_get_contents($p), true);
    if (!is_array($d) || !is_array($d['protokoll'] ?? null)) throw new RuntimeException("$p ist kein Ergebnis von tests/lauf.php");
    if (($d['titel'] ?? '') !== $titel) throw new RuntimeException("Fall $nr heißt in $p „" . ($d['titel'] ?? '') . "“, im Satz „{$titel}“ (anderer Satz?)");
    $aus = []; $seite = null;
    foreach ($d['protokoll'] as $e) {
        if (($e['wer'] ?? '') === 'Seite' && isset($e['schritt'], $e['bildschirm'])) { $seite = $e; continue; }
        if (($e['wer'] ?? '') === 'Jugendliche/r' && $seite !== null) {
            $aus[$seite['schritt']][] = ['text' => (string)$e['text'],
                'knoepfe' => is_array($seite['knoepfe'] ?? null) ? $seite['knoepfe'] : wiedergabe_knoepfe_aus_bild($seite['schritt'], (string)$seite['bildschirm'])];
        }
        $seite = null;
    }
    return $aus;
}

function wiedergabe_norm(string $t): string
{
    return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $t), " \t.!"));
}

/** Stelle (Index oder Buchstabe) des Knopfs mit gleichem Text auf dem neuen Bildschirm, sonst null. */
function wiedergabe_finden(string $knopf, array $neu): int|string|null
{
    foreach ($neu as $i => $k) {
        if (wiedergabe_norm((string)$k) === wiedergabe_norm($knopf)) return $i;
    }
    return null;
}

/** Gleiche Knöpfe wie damals (gleiche Texte, Reihenfolge egal)? */
function wiedergabe_knoepfe_gleich(array $alt_k, array $neu_k): bool
{
    $n = fn(array $k) => (function (array $x) { sort($x); return $x; })(array_map(fn($y) => wiedergabe_norm((string)$y), array_values($k)));
    return $n($alt_k) === $n($neu_k);
}

/**
 * Überträgt die alte Antwort auf den neuen Bildschirm. Gibt ['text' => Antwort, 'art' => 'gleich'] oder null: Der Bildschirm hat sich
 * geändert, lauf.php simuliert ihn frisch.
 */
function wiedergabe_antwort(string $schritt, string $alt, array $alt_k, array $neu_k): ?array
{
    if ($schritt === 'klasse') return ['text' => $alt, 'art' => 'gleich']; // feste Knöpfe, gleicher Wortlaut
    return $schritt === 'eckdaten' ? wiedergabe_eckdaten($alt, $alt_k, $neu_k) : wiedergabe_nummern($alt, $alt_k, $neu_k);
}

/** Gewöhnlicher Schritt: Nummern (wie nummern_text() der Seite) über den Knopftext auf die neuen Nummern umrechnen. */
function wiedergabe_nummern(string $alt, array $alt_k, array $neu_k): ?array
{
    $nn = nummern_text(trim((string)preg_replace('/\s+/u', ' ', $alt)));
    $gewaehlt = $nn === null ? [] : array_values(array_unique(array_filter($nn['nr'], fn($n) => isset($alt_k[$n - 1]))));
    if ($gewaehlt === []) { // eigener Text, „weiter“, „egal“ oder schon damals ungültige Nummer: nur auf denselben Knöpfen
        return wiedergabe_knoepfe_gleich($alt_k, $neu_k) ? ['text' => $alt, 'art' => 'gleich'] : null;
    }
    $neu = [];
    foreach ($gewaehlt as $n) {
        $j = wiedergabe_finden((string)$alt_k[$n - 1], $neu_k);
        if ($j === null) return null; // ein gewählter Knopf fehlt: frisch simulieren, nie als getippter Text
        $neu[] = (int)$j + 1;
    }
    if ($neu === $gewaehlt) return ['text' => $alt, 'art' => 'gleich'];
    return ['text' => implode(' und ', $neu) . ($nn['text'] !== '' ? ', ' . $nn['text'] : ''), 'art' => 'gleich'];
}

/**
 * Eckdaten-Seite: Buchstaben über „Zeile: Knopf“ umrechnen (Zeile ist die Frage). Fehlt ein gewählter Knopf oder hat sich die Zeile
 * geändert, ist es ein anderer Bildschirm: frisch simulieren. Eigener Text und „weiter“ nur auf denselben Knöpfen.
 */
function wiedergabe_eckdaten(string $alt, array $alt_k, array $neu_k): ?array
{
    $a = trim($alt);
    $gleich = fn() => wiedergabe_knoepfe_gleich($alt_k, $neu_k) ? ['text' => $alt, 'art' => 'gleich'] : null;
    if ($alt_k === [] || preg_match('/^(?:weiter|egal|keine ahnung|fertig|-)?[.!]?$/iu', $a)) return $gleich();
    [$kn, $eigen] = preg_match('/^(.*?)(?:^|[\s,;]*)selbst\s*:\s*(.*)$/isu', $a, $s) ? [$s[1], trim($s[2])] : [$a, ''];
    $keys = array_map('strval', array_keys($alt_k));
    usort($keys, fn($x, $y) => strlen($y) <=> strlen($x)); // „12“ vor „1“
    $b = '(?:' . implode('|', array_map(fn($x) => preg_quote($x, '/'), $keys)) . ')';
    if (!preg_match('/^\s*(?:' . $b . '(?:\s*(?:,|und|&|\+)\s*' . $b . ')*)?\s*[.,]?\s*$/u', $kn)) return $gleich(); // alles eigener Text
    preg_match_all('/(?<![\p{L}\d])(' . $b . ')(?![\p{L}\d])/u', $kn, $m);
    $alt_b = array_values(array_unique($m[1]));
    if ($alt_b === []) return $gleich(); // nur „selbst: …“
    $neu = [];
    foreach ($alt_b as $x) {
        $j = wiedergabe_finden((string)$alt_k[$x], $neu_k);
        if ($j === null) return null;
        $neu[] = (string)$j;
    }
    if ($neu === $alt_b) return ['text' => $alt, 'art' => 'gleich'];
    $knoepfe = implode(' und ', $neu);
    return ['text' => $eigen === '' ? $knoepfe : "$knoepfe, selbst: $eigen", 'art' => 'gleich'];
}
