<?php
// Feste Antwortformate für die Anfragen mit derselben Anleitung (Entscheidung aufbau).

declare(strict_types=1);

// Claude setzt das Antwortformat (output_config.format) vor die Anleitung; jedes andere Format machte den Zwischenspeicher der
// Anleitung ungültig (dann schreiben die meisten Anfragen eines Prompts sie neu). Darum bekommt Claude statt des
// Teil-Schemas ein festes Format seiner Gruppe: alle Teil-Schemas der Gruppe als Möglichkeiten (anyOf). Welche gilt, sagt die Zeile
// ANTWORTFORMAT_ZEILE am Ende der Nachricht. Geprüft wird jede Antwort weiter gegen ihr Teil-Schema (antwort_ergaenzen(),
// antwort_pruefen(), antwort_maengel() …). Mistral bekommt weiter das Teil-Schema und keine Zeile.
// Ein Format für alle Anfragen lehnt Claude ab („The compiled grammar is too large“), darum zwei Gruppen, je
// [Anzahl der Nachrichten, Teil, Fakten] wie schema_fuer(): Anfrage 1 und die gleichzeitigen Teile von Anfrage 2 (so lesen beide, was
// Anfrage 1 geschrieben hat), dann Anfrage 3, Anfrage 4 und der Inhalte-Teil zur selbst geschriebenen AUFGABE. Je Prompt wird die
// Anleitung so höchstens zweimal geschrieben. Eine Anfrage, die in keiner Gruppe steht (Anfrage 2 ohne Teil, die die Seite nie
// schickt), bekommt ihr Teil-Schema.
const ANTWORTFORMAT_GRUPPEN = [
    [[1, '', false], [3, 'inhalte', false], [3, 'lage', false]],
    [[3, 'inhalte', true], [5, '', false], [7, '', false]],
];
const ANTWORTFORMAT_ZEILE = 'ANTWORTFORMAT:';

/**
 * Die festen Antwortformate, eines je Gruppe aus ANTWORTFORMAT_GRUPPEN, in fester Reihenfolge. Bei jedem Aufruf byte-gleich (nur aus
 * Konstanten gebaut), sonst schriebe Claude die Anleitung wieder neu.
 */
function antwortformate(): array
{
    static $formate = null;
    $formate ??= array_map(fn(array $gruppe) => ['anyOf' => array_map(fn(array $a) => schema_fuer(array_fill(0, $a[0], []), $a[1], $a[2]), $gruppe)],
        ANTWORTFORMAT_GRUPPEN);
    return $formate;
}

/** Was Claude als Antwortformat bekommt: das feste Format der Gruppe, in der $schema vorkommt, sonst $schema selbst. */
function antwortformat_fuer(array $schema): array
{
    foreach (antwortformate() as $format) {
        if (in_array($schema, $format['anyOf'], true)) {
            return $format;
        }
    }
    return $schema;
}

/** Die Zeile, die Claude sagt, welches Teil-Schema gilt: die Felder der Antwort in ihrer Reihenfolge. */
function antwortformat_zeile(array $schema): string
{
    return ANTWORTFORMAT_ZEILE . ' ' . implode(', ', array_keys($schema['properties']));
}

/**
 * Hängt an die Nachrichten der Person, was Claude zum festen Format braucht ($kv aus ki_verlauf()): an die letzte die Zeile zu
 * $schema, an frühere die Zeile ihrer eigenen Anfrage, damit der Verlauf byte-gleich bleibt und Claude ihn aus dem Zwischenspeicher
 * liest. Nicht an die Nachricht zu Anfrage 2, wenn sie nicht die letzte ist: Welcher Teil dort galt, steht nicht im Verlauf, und ihr
 * Lehrplan-Auszug fehlt dort ohnehin (ki_verlauf()).
 */
function antwortformat_hinweise(array $kv, array $schema): array
{
    $letzte = count($kv) - 1;
    foreach ($kv as $i => $m) {
        if ($m['role'] !== 'user' || !is_string($m['content'])) {
            continue;
        }
        $s = $i === $letzte ? $schema : ($i + 1 === LEHRPLAN_NACHRICHTEN ? null : schema_fuer(array_slice($kv, 0, $i + 1)));
        if ($s !== null) {
            $kv[$i]['content'] .= "\n\n" . antwortformat_zeile($s);
        }
    }
    return $kv;
}

/**
 * Setzt bei Fragen, deren Vorschläge laut Antwortformat keinen Satz haben (frage_schema() mit $satz null), den Satz gleich dem
 * Knopftext. Danach hat jede Antwort für die Seite dasselbe Format wie früher. Liefert die KI mehr als drei Vorschläge, gelten die
 * ersten drei gültigen (vorschlaege_kappen()). Vor antwort_pruefen(); web/api.php und tests/lauf.php rufen sie gleich auf.
 */
function antwort_ergaenzen(array $a, array $schema): array
{
    foreach ($schema['properties'] as $feld => $teil) {
        if (is_array($a[$feld] ?? null)) {
            unset($a[$feld][FRAGE_BEKANNT]); // nur für die KI (frage_bekannt()), nie auf der Seite oder im Verlauf
        }
        $item = $teil['properties']['vorschlaege']['items'] ?? null;
        if (!is_array($item) || !is_array($a[$feld]['vorschlaege'] ?? null)) {
            continue;
        }
        if ($feld === 'haengt') { // eine Frage, die zur Art des Ergebnisses nicht passt, entfällt (Entscheidung fragen)
            $a[$feld] = frage_nach_art($a[$feld]);
        }
        if (!isset($item['properties']['satz'])) {
            foreach ($a[$feld]['vorschlaege'] as $i => $v) {
                if (is_array($v) && is_string($v['knopf'] ?? null)) {
                    $a[$feld]['vorschlaege'][$i]['satz'] = $v['knopf'];
                }
            }
        }
        $a[$feld]['vorschlaege'] = vorschlaege_kappen($a[$feld]['vorschlaege'], VORSCHLAEGE_ANZAHL + ($feld === 'inhalte' ? INHALTE_ANZAHL[1] - VORSCHLAEGE_ANZAHL : 0));
        // „Wobei brauchst du am meisten Hilfe?“ (Entscheidung fragen): die Möglichkeit für „ganz von vorn“ kommt als letzter Vorschlag dazu
        if (array_key_exists('anfang', $teil['properties'] ?? [])) {
            $anfang = is_string($a[$feld]['anfang'] ?? null) ? trim($a[$feld]['anfang']) : '';
            unset($a[$feld]['anfang']);
            if ($anfang !== '' && $a[$feld]['vorschlaege'] !== [] && !in_array(mb_strtolower($anfang), array_map(fn($v) => mb_strtolower((string)($v['knopf'] ?? '')), $a[$feld]['vorschlaege']), true)) {
                $a[$feld]['vorschlaege'][] = ['knopf' => $anfang, 'satz' => $anfang];
            }
        }
        // Ein Schritt, den man ohne Wahl verlassen darf (SCHRITT_OHNE_WAHL), macht die Antwort nie unbrauchbar: Hat seine Frage keine
        // Knöpfe oder zu wenige, entfällt er, wie bei leerer Frage (Beispiel: „Welche Sachen aus deiner Mitschrift …?“
        // ohne Knopf, weil der Stoff im eigenen Material steht; der ganze Prompt fiel aus)
        // Ebenso der Umfang: Ein einzelner Knopf ist keine Wahl, und an ihm darf nicht die ganze FORM hängen
        if (in_array($feld, [...SCHRITT_OHNE_WAHL, 'umfang'], true) && is_string($a[$feld]['frage'] ?? null) && trim($a[$feld]['frage']) !== '' && count($a[$feld]['vorschlaege']) < VORSCHLAEGE_ANZAHL) {
            $a[$feld]['frage'] = '';
            $a[$feld]['vorschlaege'] = [];
        }
        // Ein einziger Vorschlag ist keine Wahl (Entscheidung fragen): Er gilt wie bei leerer Frage
        if (in_array($feld, FRAGE_LEER_EIN_VORSCHLAG, true) && count($a[$feld]['vorschlaege']) === 1) {
            $a[$feld]['frage'] = '';
        }
    }
    return $a;
}
