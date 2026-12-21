<?php
// Eckdaten: spätere Angaben ersetzen frühere.

declare(strict_types=1);

/**
 * Hat die Person die Zahl des Eckdaten-Werts $e später selbst anders angegeben? Regel wie in prompts/zuordnen.txt und der Nachfrage
 * (zuordnen_nachfrage()): Die konkretere Angabe gilt, bei gleich konkreten die spätere. Ersetzt wird nur durch eine Angabe über dieselbe
 * Sache (eckdaten_teil_widerspruch()) in einem Satzteil (text_satzteile()) eines Schritts aus ECKDATEN_NACH, der Größen dieses Bezugs
 * festlegen kann. Ergebnis: die neue Zahl oder null; gibt es mehrere, gilt die letzte.
 */
function eckdaten_ersetzt(array $e, array $w): ?string
{
    $neu = null;
    // getippt wie die Satzteile unten ohne Gesprächsreste gelesen („nicht 10 sondern 15 aufgaben“)
    $getippt = array_merge([], ...array_map(fn($x) => [mb_strtolower(zuordnen_zeile((string)$x[1])), mb_strtolower(zuordnen_zeile(zuordnung_ohne_reste((string)$x[1])))],
        getippt_texte($w, '')));
    foreach (ECKDATEN_NACH as $schritt) {
        if (!in_array(eckdaten_bezug($e['art'], $e['bezug'] ?? ''), ECKDATEN_SPAETER[$schritt] ?? ['antwort', 'material', 'lage'], true)) {
            continue;
        }
        foreach (array_map('strval', (array)($w[$schritt] ?? [])) as $text) {
            // weiter (eckdaten_teil_wert()) nur bei dem, was die Person selbst getippt hat (getippt_texte()): Ein angetippter Vorschlag
            // geht dem Eckdatum nach der Rangfolge nicht vor (zuordnen.txt, „Eine Angabe beim Schritt ECKDATEN gilt, außer …“)
            // eine Aufteilung („5 aufgaben zu brüchen und 5 zu dezimalzahlen“) nennt mehr als eine Menge im Satz: dann ersetzt der weitere Weg
            // nichts; Ordnungszahlen, Zahlen einer eigenen Sache und Verweisnummern zählen nicht (eckdaten_mengen())
            $eine_zahl = fn(string $satz) => eckdaten_mengen($satz) <= 1;
            foreach (array_merge([], ...array_map(fn($s) => array_map(fn($x) => [$x, $eine_zahl($s)], text_satzteile($s)), text_saetze(zuordnung_ohne_reste($text)))) as [$teil, $allein]) {
                $selbst = $allein && array_filter($getippt, fn($g) => str_contains($g, mb_strtolower(zuordnen_zeile($teil)))) !== [];
                if (($x = eckdaten_teil_widerspruch($e, $w, $teil) ?? ($selbst ? eckdaten_teil_wert($e, $w, $teil) : null)) !== null) {
                    $neu = $x['getippt'];
                }
            }
            // eine selbst getippte Aufteilung derselben gezählten Sache nennt die Menge als Summe, aber nur in der
            // reinen Form „N … und M … SACHE“ (eckdaten_aufteilung_summe(); sonst nichts ersetzen)
            foreach (!empty(ECKDATEN_ARTEN[$e['art']]['sache']) ? text_saetze($text) : [] as $satz) { // mit „und“ (ohne_reste streicht es)
                $klein = mb_strtolower(zuordnen_zeile($satz));
                if (array_filter($getippt, fn($g) => str_contains($g, $klein)) !== [] && ($su = eckdaten_aufteilung_summe($satz, (string)$e['einheit'])) !== null) {
                    $neu = $su;
                }
            }
        }
    }
    return $neu;
}

/**
 * Zahltausch in der Zuordnung (Entscheidung eckdaten-und-form, dort als Ausnahme vom Grundsatz „kein Umschreiben“): Nennt ein Satz der
 * KI zu einem Eckdaten-Wert mit Zahl eine andere Zahl, tauscht der Server nur diese Zahl gegen den Wert, der für die Person gilt
 * (eckdaten_werte(), mit einer späteren eigenen Angabe), wenn alles gilt:
 * - der Satzteil meint dieselbe Sache mit derselben Einheit (eckdaten_teil_widerspruch());
 * - die Person hat die Zahl der KI zu dieser Sache selbst nie genannt (keine Eingabe trägt sie mit derselben Sache, zuordnung_zahlen_inhalt()
 *   und zuordnung_sache_gleich(); „10 Folien“ in FORM erlaubt den Tausch von „10 Minuten“). Ein ersetzter Knopf (eckdaten_ersetzt()) ist
 *   keine Eingabe mehr;
 * - die Zahl steht als Ziffer genau einmal im Satzteil, und der Satzteil genau einmal im Feld; keine der beiden Zahlen ist 1 oder ½
 *   (Einzahl und Mehrzahl der Einheit).
 * Sonst bleibt der Satz, wie er ist, und die Prüfung meldet den Widerspruch wie bisher (zuordnung_eckdaten_widerspruch()). Kein anderes
 * Wort wird geändert, kein Satz gestrichen oder angehängt.
 */
function eckdaten_zahlen_tauschen(array $z, array $w): array
{
    $werte = array_values(array_filter(eckdaten_werte($w), fn($e) => isset($e['zahl'])));
    if ($werte === []) {
        return $z;
    }
    $person = []; // Zahl => Sachen, wie die Person sie genannt hat
    foreach (zuordnung_eingaben($w) as $x) {
        zuordnung_zahlen_inhalt($x, $x, $x, $person);
    }
    // die Summe einer getippten Aufteilung hat die Person genannt („5 leichte und 10 schwere aufgaben“ sind 15)
    $summen = [];
    foreach (zuordnung_eingaben($w) as $x) {
        foreach (text_saetze($x) as $satz) {
            foreach ($werte as $e) {
                if (!empty(ECKDATEN_ARTEN[$e['art']]['sache']) && ($su = eckdaten_aufteilung_summe($satz, (string)($e['einheit'] ?? ''))) !== null) $summen[] = (float)$su;
            }
        }
    }
    $tausch = function (string $feld) use ($werte, $w, $person, $summen): string {
        foreach (array_merge([], ...array_map('text_satzteile', text_saetze($feld))) as $teil) {
            foreach ($werte as $e) {
                $x = eckdaten_teil_widerspruch($e, $w, $teil);
                $alt = $x['getippt'] ?? '';
                $zahl = '/(?<![\p{L}\d.,])' . preg_quote($alt, '/') . '(?![\d½]|[.,]\d)/u';
                if ($x === null || array_filter($person[$alt] ?? [], fn($s) => zuordnung_sache_gleich($s, $x['sache'])) !== [] || in_array($alt, ['1', '0.5'], true)
                    || array_filter($summen, fn($su) => abs($su - (float)(eckdaten_zahl($alt) ?? -1)) < 0.001) !== [] || in_array(trim($e['zahl']), ['1', '½'], true)
                    || muster_match_all($zahl, $teil) !== 1 || substr_count($feld, $teil) !== 1) {
                    continue;
                }
                $feld = str_replace($teil, (string)muster_replace($zahl, trim($e['zahl']), $teil, 1), $feld);
                break;
            }
        }
        return $feld;
    };
    foreach (['aufgabe', 'wozu', 'lage', 'form'] as $f) {
        $z[$f] = $tausch((string)$z[$f]);
    }
    foreach (['offen', 'fehlt', 'stoff', 'passt_wenn'] as $f) {
        if (isset($z[$f])) {
            $z[$f] = array_map(fn($x) => $tausch((string)$x), $z[$f]);
        }
    }
    return $z;
}

/**
 * Die Einheit zu einem getippten Wort, nur aus ECKDATEN_EINHEITEN: gleich einer ihrer Formen oder deren eindeutiger Anfang ab 3
 * Buchstaben („min“, „Seiten“, „woch“), ohne Groß- und Kleinschreibung. null, wenn keine oder mehr als eine Einheit passt.
 */
function eckdaten_einheit_von(string $wort): ?string
{
    $w = mb_strtolower(rtrim($wort, '.'));
    if (mb_strlen($w) < 3) {
        return null;
    }
    $treffer = [];
    foreach (ECKDATEN_EINHEITEN as $kennung => $formen) {
        foreach ($formen as $f) {
            if (str_starts_with(mb_strtolower($f), $w)) {
                $treffer[$kennung] = true;
            }
        }
    }
    return count($treffer) === 1 ? (string)array_key_first($treffer) : null;
}

/**
 * Getippte Eckdaten, die so verbindlich sind wie ein Knopf (Entscheidung ablauf): Der Text auf der Eckdaten-Seite ($w['eckdaten_eigen'])
 * wird an Komma, Strichpunkt und „und“ geteilt. Ist jedes Stück genau Zahl und Einheit (eckdaten_zahl(), eckdaten_einheit_von()) und
 * passt die Einheit zu genau einer gestellten Frage mit Zahl (eckdaten_fragen()), die noch keinen Knopf hat, wird
 * jedes Stück ein Wert dieser Art wie ein Knopf, mit dem Bezug der Frage. Bei einer Zählfrage ist die Einheit das gezählte Hauptwort
 * der Frage (eckdaten_sache_in_frage(), Entscheidung eckdaten-und-form). Sonst bleibt der ganze Text frei ('rest') und geht mit seiner Frage an die
 * Zuordnung (zuordnen_eingabe()). Nur Struktur, keine Wortliste.
 * ['werte' => Werte wie in eckdaten_knoepfe(), 'rest' => Text für die Zuordnung].
 */
function eckdaten_getippt(array $w): array
{
    $text = trim((string)($w['eckdaten_eigen'] ?? ''));
    $frei = ['werte' => [], 'rest' => $text];
    $gewaehlt = array_column(array_filter((array)($w['eckdaten'] ?? []), 'is_array'), 'art');
    $offen = array_values(array_filter(eckdaten_fragen($w),
        fn($f) => (isset(ECKDATEN_ARTEN[$f['art']]['einheiten']) || !empty(ECKDATEN_ARTEN[$f['art']]['sache'])) && !in_array($f['art'], $gewaehlt, true)));
    if ($text === '' || $offen === []) {
        return $frei;
    }
    $werte = [];
    foreach (muster_split('/\s*(?:[,;]|\sund\s)\s*/u', rtrim($text, ' .!')) as $stueck) {
        if (!muster_match('/^(\S+?)\s*(\p{L}+\.?)$/u', trim($stueck), $m) || eckdaten_zahl($m[1]) === null) {
            return $frei;
        }
        $passt = [];
        foreach ($offen as $f) {
            if (($einheit = eckdaten_einheit_fuer($f, $m[2])) !== null) {
                $passt[] = ['art' => $f['art'], 'zahl' => $m[1], 'einheit' => $einheit, 'bezug' => eckdaten_bezug($f['art'], $f['bezug'])];
            }
        }
        if (count($passt) !== 1 || isset($werte[$passt[0]['art']])) {
            return $frei; // keine oder mehrere passende Fragen, oder zwei Werte für dieselbe: nicht eindeutig
        }
        $werte[$passt[0]['art']] = $passt[0];
    }
    return ['werte' => array_values($werte), 'rest' => ''];
}

/**
 * Die Einheit, die ein Wort hinter einer Zahl für die gestellte Frage $f (eckdaten_fragen()) bedeutet, sonst null: bei einer Zählfrage
 * das Wort selbst, wenn es das gezählte Hauptwort der Frage ist (eckdaten_sache_in_frage()), sonst eine Einheit der Art
 * (eckdaten_einheit_von()). Die eine Definition für getippte Werte (eckdaten_getippt()) und für Werte aus späteren Schritten
 * (eckdaten_frage_spaeter_beantwortet()).
 */
function eckdaten_einheit_fuer(array $f, string $wort): ?string
{
    $wort = rtrim($wort, '.');
    $art = ECKDATEN_ARTEN[$f['art']] ?? [];
    if (!empty($art['sache'])) {
        return eckdaten_sache_in_frage($wort, (string)$f['frage']) ? $wort : null;
    }
    return isset($art['einheiten']) && ($x = eckdaten_einheit_von($wort)) !== null && array_key_exists($x, $art['einheiten']) ? $x : null;
}

// Welche Schritte den Wert welcher Größe festlegen können (Entscheidung eckdaten-und-form): FORM (mit der Wahl beim Umfang) die Größe der
// Antwort, die Schritte zur Lage die Größe der eigenen Arbeit und der Lage, Idee, AUFGABE, Stichwort und Inhalte jede. PASST WENN legt
// keinen Wert fest, es prüft dagegen (Entscheidung fragen); die Werte anderer Eckdaten-Fragen beantworten nur ihre eigene.
const ECKDATEN_SPAETER = ['form' => ['antwort'], 'vorwissen' => ['material', 'lage'], 'haengt' => ['material', 'lage'], 'wozu' => ['material', 'lage'],
    'hintergrund_satz' => ['material', 'lage'], 'idee' => ['antwort', 'material', 'lage'], 'aufgabe' => ['antwort', 'material', 'lage'],
    'stichwort' => ['antwort', 'material', 'lage'], 'inhalte' => ['antwort', 'material', 'lage']];

/**
 * Legt ein anderer Schritt den Wert der gestellten Eckdaten-Frage $f fest (Entscheidung eckdaten-und-form: eine Frage gilt als beantwortet, sobald
 * irgendein Schritt ihren Wert festlegt)? Ja, wenn in einem Schritt aus ECKDATEN_SPAETER, der Größen ihres Bezugs festlegt, eine Zahl
 * steht und in den nächsten drei Wörtern eine Einheit dieser Frage (eckdaten_einheit_fuer(); bei einer Zählfrage nur ein Inhaltswort,
 * grenz_inhaltswort()): „8 bis 10 Folien“ beim Umfang für „Wie viele Folien sollen es sein?“, nicht „3 Teile sollen“. Nur Struktur.
 */
function eckdaten_frage_spaeter_beantwortet(array $f, array $w): bool
{
    $sache = !empty(ECKDATEN_ARTEN[$f['art']]['sache']); // ein gezähltes Hauptwort ist ein Inhaltswort, eine Einheit aus der festen Liste ohnehin
    foreach (ECKDATEN_SPAETER as $schritt => $bezuege) {
        if (!in_array($f['bezug'], $bezuege, true)) {
            continue;
        }
        foreach (array_map('strval', (array)($w[$schritt] ?? [])) as $text) {
            foreach (text_saetze($text) as $satz) {
                $woerter = zahl_woerter($satz);
                foreach ($woerter as $i => $wort) {
                    if ((eckdaten_zahl($wort) !== null || zahl_wert($wort) !== null)
                        && array_filter(array_slice($woerter, $i + 1, 3), fn($x) => !muster_match('/^\d/u', $x) && (!$sache || grenz_inhaltswort($x, false, false)) && eckdaten_einheit_fuer($f, $x) !== null) !== []) {
                        return true;
                    }
                }
            }
        }
    }
    return false;
}

/**
 * Was jemand auf der Eckdaten-Seite selbst tippt, wenn es eine Aussage hat (eingabe_ohne_aussage()); sonst ''. Der Server deutet es
 * nicht: Es ist eine freie Eingabe wie andere, die Zuordnung formuliert es aus (zuordnen_eingabe()), die zusammengesetzte Fassung
 * hängt es als Satz an FORM.
 */
function eckdaten_eigen_rest(array $w): string
{
    $rest = eckdaten_getippt($w)['rest'];
    $bezug = implode("\n", array_map('strval', [$w['aufgabe'] ?? '', $w['form'] ?? '', $w['idee'] ?? '', ...(array)($w['inhalte'] ?? [])]));
    return $rest !== '' && !eingabe_ohne_aussage($rest, $bezug) ? $rest : '';
}
