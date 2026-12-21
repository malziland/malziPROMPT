<?php
// Antworten der KI: Form prüfen, Vorschläge zählen und kappen, Code-Reste entfernen.

declare(strict_types=1);

const VORSCHLAEGE_ANZAHL = 3; // so viele Vorschläge zeigt jede Frage (frage_schema(), antwort_pruefen()), die Inhalte bis zu INHALTE_ANZAHL[1]

/**
 * Höchstzahl der Vorschläge einer Frage: bei den Inhalten INHALTE_ANZAHL[1] (Entscheidung ablauf), bei „Wobei brauchst du am meisten Hilfe?“ die
 * drei Schwächen und die Möglichkeit für „ganz von vorn“ (Entscheidung fragen), sonst VORSCHLAEGE_ANZAHL.
 */
function vorschlaege_hoechstens(string $feld): int
{
    return match ($feld) { 'inhalte' => INHALTE_ANZAHL[1], 'haengt' => VORSCHLAEGE_ANZAHL + 1, default => VORSCHLAEGE_ANZAHL };
}

/**
 * Mehr als VORSCHLAEGE_ANZAHL Vorschläge (Mistral lieferte vereinzelt vier): die ersten gültigen, in der Reihenfolge
 * der KI. Gültig heißt, wie antwort_pruefen() es verlangt: knopf und satz nicht leer, höchstens 300 Zeichen, ohne eckige Klammer.
 * Sind es weniger gültige, bleibt die Liste, wie sie ist, und antwort_pruefen() meldet sie.
 */
function vorschlaege_kappen(array $v, int $hoechstens = VORSCHLAEGE_ANZAHL): array
{
    if (!array_is_list($v) || count($v) <= $hoechstens) {
        return $v;
    }
    $gut = fn($x) => is_array($x) && array_filter(['knopf', 'satz'], fn($k) => !is_string($x[$k] ?? null) || trim($x[$k]) === '' || mb_strlen($x[$k]) > 300 || str_contains($x[$k], '[')) === [];
    $gueltig = array_values(array_filter($v, $gut));
    return count($gueltig) >= $hoechstens ? array_slice($gueltig, 0, $hoechstens) : $v;
}

/** Prüft eine Antwort der KI auf das, was die Seite braucht. Gibt eine Fehlerbeschreibung oder null zurück. */
function antwort_pruefen_ungefangen(array $a, array $schema): ?string
{
    foreach ($schema['required'] as $feld) {
        if (in_array($feld, ['luecke', 'eckdaten'], true)) {
            continue; // Fakten zur selbst geschriebenen AUFGABE: prüft anfrage2_fakten() wie bei Anfrage 1, ein Mangel lässt sie nur weg
        }
        if (!array_key_exists($feld, $a)) {
            return "Feld $feld fehlt";
        }
        $teil = $schema['properties'][$feld];
        if ($teil['type'] === 'string') {
            if (!is_string($a[$feld]) || mb_strlen($a[$feld]) > 300 || str_contains($a[$feld], '[')) {
                return "Feld $feld";
            }
            continue;
        }
        $f = $a[$feld];
        if (in_array($feld, FRAGE_DARF_LEER, true) && is_array($f) && is_string($f['frage'] ?? null) && trim($f['frage']) === '') {
            continue; // der Schritt entfällt; antwort_glaetten() setzt die Vorschläge auf keine
        }
        if ($feld === 'wozu' && is_array($f) && is_string($f['schon'] ?? null) && muster_match('/\p{L}{3,}/u', $f['schon'])) {
            continue; // der Zweck steht schon fest (Entscheidung fragen): der Schritt entfällt, antwort_glaetten() leert die Frage
        }
        // leere Frage mit genau einem Vorschlag (Entscheidung fragen): die Seite nimmt ihn ohne Wahl; mit keinem oder mehreren ist unklar, welcher gilt
        $leer_eins = in_array($feld, FRAGE_LEER_EIN_VORSCHLAG, true) && is_array($f) && is_string($f['frage'] ?? null) && trim($f['frage']) === '';
        if ($leer_eins && (!is_array($f['vorschlaege'] ?? null) || count($f['vorschlaege']) !== 1)) {
            return "Vorschläge $feld";
        }
        if (!is_array($f) || !$leer_eins && trim((string)($f['frage'] ?? '')) === '' || !is_string($f['warum'] ?? null)) {
            return "Frage $feld";
        }
        $n = is_array($f['vorschlaege'] ?? null) ? count($f['vorschlaege']) : -1;
        // genau VORSCHLAEGE_ANZAHL; die Inhalte bis INHALTE_ANZAHL[1]; „Wobei brauchst du am meisten Hilfe?“ mit oder ohne „ganz von vorn“
        if (!$leer_eins && ($n < VORSCHLAEGE_ANZAHL || $n > vorschlaege_hoechstens($feld) || !in_array($feld, ['inhalte', 'haengt'], true) && $n !== VORSCHLAEGE_ANZAHL)) {
            return "Vorschläge $feld";
        }
        foreach ($f['vorschlaege'] as $v) {
            foreach (['knopf', 'satz'] as $k) {
                $t = $v[$k] ?? null;
                if (!is_string($t) || trim($t) === '' || mb_strlen($t) > 300 || str_contains($t, '[')) {
                    return "Vorschlag $feld";
                }
            }
        }
    }
    return null;
}

// Code-Reste in Vorschlägen (selten, aber beobachtet): Bei Fragen ohne satz (Entscheidung ablauf) schrieb die KI den Satz
// trotzdem, aber in den Knopftext („… Spirale.','satz':'Ursachen …“). Schlüsselnamen der Antwortformate:
const CODE_SCHLUESSEL = 'knopf|satz|frage|betont|warum|vorschlaege|vorschläge|empfohlen|hinweis';
// Ende eines Werts und Anfang des nächsten Schlüssels („','satz':'“, „", "satz": "“, „"}, {"knopf": "“): ab hier ist alles Code
const CODE_NAHT = '\s*["\']\s*[,;}\]]*\s*[{\[]?\s*["\']?\s*(?:' . CODE_SCHLUESSEL . ')\s*["\']?\s*:';
// Was nach dem Schneiden noch Code ist: Klammern, Rückstrich (auch „\n“ als Text), Anführungszeichen vor einem Doppelpunkt, ein
// Schlüssel direkt vor einem Anführungszeichen. Ein Apostroph im Wort („geht's“), Anführungszeichen um ein Wort („das Wort "Hallo"“)
// und ein Wort wie „Frage:“ am Anfang bleiben lesbar.
const CODE_REST = '[{}\[\]\\\\]|["\']\s*:|(?<!\p{L})(?:' . CODE_SCHLUESSEL . ')["\']';

/** Trägt ein Text Code-Reste (CODE_REST), die ein Mensch auf einem Knopf nicht lesen kann? */
function code_rest(string $t): bool
{
    return muster_match('/' . CODE_REST . '/iu', $t) === 1;
}

/**
 * Schneidet Code-Reste aus einem Vorschlagstext: „\n“ als Text wird Leerraum, ein Schlüssel am Anfang („{"knopf": "“) fällt weg,
 * ab der Naht zum nächsten Schlüssel (CODE_NAHT) alles, dazu Schlussklammern und ein Anführungszeichen ohne Gegenstück an Anfang
 * oder Ende. Was danach noch Code ist, prüft code_rest(); solche Vorschläge streicht antwort_absichern().
 */
function code_rest_schneiden(string $t): string
{
    $t = strtr($t, ['\\n' => ' ', '\\r' => ' ', '\\t' => ' ', '\\"' => '"', "\\'" => "'"]);
    $t = (string)muster_replace('/^\s*(?:[{\[]+\s*["\']?|["\'])\s*(?:' . CODE_SCHLUESSEL . ')\s*["\']?\s*:\s*["\']?/iu', '', $t); // „Frage: …“ bleibt
    if (muster_match('/' . CODE_NAHT . '/iu', $t, $m, PREG_OFFSET_CAPTURE)) {
        $t = substr($t, 0, $m[0][1]);
    }
    $t = trim((string)muster_replace('/\s*["\']?\s*[}\]]+\s*$/u', '', $t));
    if (substr_count($t, '"') % 2 === 1) { // ein Anführungszeichen ohne Gegenstück an Anfang oder Ende
        $t = trim($t, '" ');
    }
    // ein Hochkomma am Anfang oder nach dem Satzende ist kein Apostroph („geht's“ bleibt)
    $t = (string)muster_replace(['/^\s*\'+\s*/u', '/(?<=[.!?)])\s*\'+$/u'], '', $t);
    return trim((string)muster_replace('/\s+/u', ' ', $t));
}

/** Schneidet Code-Reste (code_rest_schneiden()) aus knopf und satz aller Vorschläge. Vor antwort_ergaenzen() und antwort_pruefen(). */
function code_reste_saeubern(array $a): array
{
    foreach ($a as $feld => $f) {
        if (!is_array($f) || !is_array($f['vorschlaege'] ?? null)) {
            continue;
        }
        foreach ($f['vorschlaege'] as $i => $v) {
            foreach (['knopf', 'satz'] as $k) {
                if (is_array($v) && is_string($v[$k] ?? null)) {
                    $a[$feld]['vorschlaege'][$i][$k] = code_rest_schneiden($v[$k]);
                }
            }
        }
    }
    return $a;
}

/** Entfernt Markdown-Zeichen (* und `) aus allen Texten einer Antwort. Sie würden auf dem Bildschirm und im Prompt sichtbar. */
function antwort_glaetten(array $a): array
{
    array_walk_recursive($a, function (&$w) {
        if (is_string($w)) {
            $w = trim((string)muster_replace(['/\s+/u', STEUERZEICHEN], ' ', strtr($w, ['*' => '', '`' => '']))); // Steuerzeichen nie, auch nicht aus der KI
        }
    });
    // WOZU (Entscheidung fragen): Trägt schon einen Zweck, entfällt die Frage, auch wenn die KI daneben eine geschrieben hat; schon entscheidet
    if (is_array($a['wozu'] ?? null) && is_string($a['wozu']['schon'] ?? null) && muster_match('/\p{L}{3,}/u', $a['wozu']['schon'])) {
        $a['wozu']['frage'] = '';
    }
    foreach (FRAGE_DARF_LEER as $feld) { // leere Frage: der Schritt entfällt, auch Vorschläge daneben gelten nicht
        if (is_array($a[$feld] ?? null) && trim((string)($a[$feld]['frage'] ?? '')) === '') {
            $a[$feld] = ['frage' => '', 'betont' => '', 'warum' => '', 'vorschlaege' => [], 'empfohlen' => false]
                + (array_key_exists('art', $a[$feld]) ? ['art' => $a[$feld]['art']] : []) // die Art des Ergebnisses braucht Anfrage 3 (umfang_nach_art())
                + (array_key_exists('schon', $a[$feld]) ? ['schon' => is_string($a[$feld]['schon']) ? $a[$feld]['schon'] : ''] : []);
        } elseif (is_array($a[$feld] ?? null) && array_key_exists('schon', $a[$feld])) {
            $a[$feld]['schon'] = ''; // ohne Zweck in schon gilt die Frage (Entscheidung ablauf)
        }
    }
    return $a;
}
