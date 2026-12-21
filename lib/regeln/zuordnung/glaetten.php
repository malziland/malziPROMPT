<?php
// Zuordnung: Verteilung, Doppeltes streichen, glätten.

declare(strict_types=1);

// Wie weit eine Zahl vor dem Verteilungswort (oder nach „je/pro“) höchstens stehen darf, um verteilt zu sein, in Wörtern
const ZUORDNUNG_VERTEILUNG_ABSTAND = 3;

/** Muster für eine Zahl in Ziffern oder als Wort (ZAHLWOERTER). */
function zahlwort_muster(): string
{
    return '(?:\d|(?:' . implode('|', array_keys(ZAHLWOERTER)) . ')(?!\p{L}))';
}

/** Die nahe Umgebung eines Verteilungsworts: höchstens ZUORDNUNG_VERTEILUNG_ABSTAND Wörter vor ($vor: $x steht davor) oder nach dem Verteilungswort. */
function verteilt_umgebung(string $x, bool $vor): string
{
    $w = muster_split('/\s+/u', trim($x), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return implode(' ', $vor ? array_slice($w, -ZUORDNUNG_VERTEILUNG_ABSTAND) : array_slice($w, 0, ZUORDNUNG_VERTEILUNG_ABSTAND));
}

/** Zahlen, die ein Satz für verschiedene Sachen wiederholt (zuordnung_verteilt(), „Dazu eine Zahl …“). */
function verteilt_wiederholt(string $satz): array
{
    $ohne_frage = implode(',', array_filter(muster_split('/(?<!\d),|,(?!\d)/u', $satz) ?: [], fn($x) => !str_contains($x, '?')));
    $tok = zahl_woerter((string)muster_replace('/' . ZAHL_ORDNUNG . '/u', ' ', $ohne_frage)); // eine Ordnungszahl ist keine Menge
    $folge = [];
    foreach ($tok as $i => $w) {
        // nur gezählte Sachen („drei Pro- und drei Contra-Argumente“), keine Maße: „10 kWp … in 10 Tagen“ verteilt nichts
        if (($z = zahl_wert($w)) !== null && !in_array(eckdaten_kennung((string)($tok[$i + 1] ?? '')), eckdaten_masseinheiten(), true)) {
            $folge[$z][] = ($tok[$i + 1] ?? '') . ' ' . ($tok[$i + 2] ?? '');
        }
    }
    return array_map('strval', array_keys(array_filter($folge, fn($n) => count($n) > 1 && count(array_unique($n)) > 1)));
}

/** Welche Zahlen ein Verteilungswort verteilt: $wort an Stelle $pos im Satzteil $teile[$k] (text_satzteile() mit Trenner). */
function verteilt_zahlen(array $teile, int $k, string $wort, int $pos): array
{
    $zw = zahlwort_muster();
    $zahl_vorn = '/^\s*' . $zw . '/iu';
    // ein Glied einer Aufzählung, dessen Menge vorn steht („höchstens 6 Stichpunkte“), nicht „dann die 5 Aufgaben“
    $glied = '/^\s*(?:(?:' . implode('|', ZUORDNUNG_GRENZWORT) . '|genau|etwa|ca\.?|rund)\s+)?' . $zw . '/iu';
    $nach = substr($teile[$k][0], $pos + strlen($wort));
    if (muster_match('/^\s*(?:' . ZUORDNUNG_ARTIKEL . ')(?!\p{L})/iu', $nach)) {
        return [];
    }
    $danach = zuordnung_zahlen_folge($nach);
    $davor = zuordnung_zahlen_folge(verteilt_umgebung(substr($teile[$k][0], 0, $pos), true));
    $zaehlwort = muster_match('/^(?:jede|alle)/iu', $wort) === 1;
    if (muster_match('/^alle[mnr]?$/iu', $wort) && muster_match('/^\s*' . $zw . '\S*\s+(\p{L}+)(.*)$/isu', $nach, $ag)
        && !in_array(eckdaten_kennung($ag[1]), eckdaten_masseinheiten(), true)
        && !muster_match('/^\s*(?:(?:' . ZUORDNUNG_ARTIKEL . ')(?!\p{L})|' . $zw . ')/iu', $ag[2])) {
        return []; // „alle 5 Inhalte“ nennt die Gesamtheit (die fünf), es verteilt nichts
    }
    if ($zaehlwort && muster_match('/^\s*§/u', $nach)) { // „alle drei genannten Regeln“: verteilt ist höchstens eine Zahl danach
        $z = array_slice($danach, 0, 1);
    } elseif (muster_match($zahl_vorn, $nach)) {
        $z = array_slice($danach, 0, 1);
    } elseif ($zaehlwort || muster_match('/^jeweils$/iu', $wort)) {
        // „Jede Folie hat einen Titel, höchstens 6 Stichpunkte und …“: die Aufzählung nach der Einheit gehört zum Satzteil
        for ($j = $k + 1; $danach === [] && isset($teile[$j]) && in_array($teile[$j][1], [',', 'und', 'oder', 'sowie'], true)
            && muster_match_all('/[\p{L}\d]+/u', $teile[$j][0]) <= 4 && !muster_match('/' . ZUORDNUNG_VERTEILUNG . '|' . ZUORDNUNG_SUMME . '/iu', $teile[$j][0]); $j++) {
            $danach = muster_match($glied, $teile[$j][0]) ? zuordnung_zahlen_folge($teile[$j][0]) : [];
        }
        $z = $danach !== [] ? [$danach[0]] : ($davor !== [] ? [end($davor)] : []);
    } else {
        $z = $davor !== [] ? [end($davor)] : array_slice(zuordnung_zahlen_folge(verteilt_umgebung($nach, false)), 0, 1);
    }
    return $z;
}

/**
 * Welche Zahlen die Texte verteilen (Listenpunkte einzeln), als Liste von Zahlenmengen. Verteilt ist eine Menge je Einheit im eigenen
 * Satzteil (text_satzteile()) eines Verteilungsworts (ZUORDNUNG_VERTEILUNG):
 * - direkt danach („je 3“, „jeweils zwei“, „täglich 30 Minuten“);
 * - bei „je/pro/täglich“ vor der Einheit die letzte Zahl davor („3 Aufgaben pro Tag über 5 Tage“: die 3), sonst die erste danach;
 * - bei „jede/alle/jeweils“ vor der Einheit die erste Zahl danach („jeder Hauptpunkt hat mindestens zwei Unterpunkte“), auch in den
 *   Gliedern einer Aufzählung, die den Satzteil fortsetzt (nach Komma oder „und“, je höchstens vier Wörter: „Jede Folie hat einen
 *   Titel, höchstens 6 Stichpunkte und …“), sonst die letzte davor („3 Stichpunkte zu jeder Folie“). Ein Zählwort vor einer schon genannten Gesamtheit zählt sie und verteilt sie
 *   nicht: als Teil von („jede der 5 Folien“) oder mit Verweis („alle drei genannten Regeln“); verteilt ist dann nur eine Zahl
 *   danach („jede der 5 Folien hat 3 Punkte“). „alle N“ mit Einheit oder Sache ist ein Takt und verteilt, gleich welche Einheit: vor
 *   einer Maßeinheit (eckdaten_masseinheiten(): „alle 3 Tage“, „alle 4 Seiten“) oder wenn danach das Verteilte folgt (Artikel oder Zahl:
 *   „alle 3 Kapitel eine Pause“). Ohne folgendes Verteiltes nennt „alle N“ vor einer gezählten Sache die Gesamtheit („alle 5 Inhalte“).
 * Kein Verteilen: vor einem Artikel (eins je Stück: „15 Karten mit je einer Frage“), mit einem Summenwort (ZUORDNUNG_SUMME).
 * Dazu eine Zahl, die im selben Satz für verschiedene Sachen wiederholt steht („drei Pro- und drei Contra-Argumente“ = „jeweils
 * drei“); steht sie jedes Mal mit denselben zwei Wörtern danach, ist es dieselbe Sache zweimal genannt („4-Tage-Woche … 4-Tage-Woche“).
 * Vor einer Maßeinheit (eckdaten_masseinheiten(): „in 10 Tagen“) zählt sie dafür nicht mit, ein Maß wird nicht „jeweils“ gezählt.
 * Eine Zahl, die in einer Frage ans Werkzeug wiederholt wird („…, sind die 25 mit dabei?“), ist keine Verteilung.
 * Eine verteilte Zahl steht für ihre ganze Spanne (spanne_erweitern()): „3 bis 5 Sätze pro Punkt“ verteilt dieselbe Menge wie „jeder
 * Schritt in 3 bis 5 Sätzen“.
 */
function zuordnung_verteilt(array $texte): array
{
    $aus = [];
    $zw = zahlwort_muster();
    // eine genannte Gesamtheit: Teil von („jede der 5 Folien“, „eine der drei Angaben“) oder Verweis auf schon Genanntes („alle drei
    // genannten Regeln“); diese Zahl zählt, sie verteilt nie
    $gesamt = '/(?<!\p{L})(?:(?:der|dieser|meiner|deiner|unserer|eurer|ihrer)\s+' . $zw . '\S*|' . $zw . '\S*\s+(?=(?:genannt|erwähnt|vorgegeben|aufgezählt|besprochen|gewählt|obig|folgend)\p{L}*))/iu';
    foreach ($texte as $t) {
        foreach (text_saetze((string)$t) as $satz) {
            $doppelt = verteilt_wiederholt($satz);
            if ($doppelt !== []) {
                $aus[] = spanne_erweitern($doppelt, $satz);
            }
            $teile = text_satzteile($satz, true);
            $teile = array_map(fn($x) => [(string)muster_replace($gesamt, ' § ', $x[0]), $x[1]], $teile); // § steht für eine gezählte Gesamtheit
            foreach ($teile as $k => [$s]) {
                if (muster_match('/' . ZUORDNUNG_SUMME . '/iu', $s)) {
                    continue;
                }
                muster_match_all('/' . ZUORDNUNG_VERTEILUNG . '/iu', $s, $vm, PREG_OFFSET_CAPTURE);
                foreach ($vm[0] as [$wort, $pos]) {
                    $z = array_values(array_diff(verteilt_zahlen($teile, $k, $wort, $pos), ['1'])); // „je 1 Tag“ ist eins je Stück wie „je einen Tag“: keine Zahl verteilt
                    if ($z !== []) {
                        $aus[] = spanne_erweitern($z, $satz); // eine Spanne ist eine Menge: „je 30 bis 45 Minuten“ = „30 bis 45 Minuten pro Tag“
                    }
                }
            }
        }
    }
    return $aus;
}

/**
 * Doppelte Sätze repariert der Server: Ein Satz (über 15 Zeichen, ohne Groß- und Kleinschreibung und Schlusszeichen), der schon
 * vorher im Prompt steht, wird beim zweiten Vorkommen gestrichen; ein fester Satz zählt immer als erstes Vorkommen. Leert das
 * Streichen einen Baustein, fällt stattdessen das erste Vorkommen weg (wenn das keinen Baustein leert), sonst bleibt es
 * (zuordnung_maengel() meldet es). Gestrichen wird nur, wenn kein Satz auf den gestrichenen verweist (satz_streichbar()).
 * Reihenfolge wie im Prompt: AUFGABE, WOZU, Lage, was die Person nicht weiß (offen), FORM, PASST WENN.
 */
function zuordnung_doppelte_streichen(array $z, array $w): array
{
    $norm = fn(string $s) => mb_strtolower(trim($s, " \t.!?"));
    $saetze = fn(string $t) => text_saetze($t);
    $teile = [];
    foreach (['aufgabe', 'wozu', 'lage', 'offen', 'fehlt', 'form'] as $f) { // offen und fehlt (Entscheidung wirkung-messen) stehen im HINTERGRUND nach der Lage, vor FORM
        $teile[$f] = $f === 'offen' || $f === 'fehlt' ? (array)($z[$f] ?? []) : $saetze($z[$f]);
    }
    $teile['passt_wenn'] = $z['passt_wenn'];
    $gesehen = [];
    foreach ([...zuordnung_feste_saetze($w), FIXSATZ_EHRLICHKEIT, ...PRUEFSAETZE, FIXSATZ_ERST_FRAGEN] as $fest) {
        foreach ($saetze($fest) as $s) {
            $gesehen[$norm($s)] = null; // fester Satz: bleibt immer
        }
    }
    $darf_weg = fn(string $f, int $i) => ($f === 'lage' || $f === 'offen' || $f === 'fehlt' || count($teile[$f]) > 1) && ($f === 'passt_wenn' || $f === 'offen' || $f === 'fehlt' || satz_streichbar($teile[$f], $i));
    foreach (array_keys($teile) as $f) {
        foreach (array_keys($teile[$f]) as $i) {
            $n = $norm((string)$teile[$f][$i]);
            if (mb_strlen($n) <= 15) {
                continue;
            }
            if (!array_key_exists($n, $gesehen)) {
                $gesehen[$n] = [$f, $i];
            } elseif ($darf_weg($f, $i)) {
                unset($teile[$f][$i]);
            } elseif ($gesehen[$n] !== null && $darf_weg($gesehen[$n][0], $gesehen[$n][1])) {
                unset($teile[$gesehen[$n][0]][$gesehen[$n][1]]);
                $gesehen[$n] = [$f, $i];
            }
        }
    }
    foreach (['aufgabe', 'wozu', 'lage', 'form'] as $f) {
        $z[$f] = implode(' ', $teile[$f]);
    }
    $z['passt_wenn'] = array_values($teile['passt_wenn']);
    foreach (['offen', 'fehlt'] as $f) {
        if (isset($z[$f])) {
            $z[$f] = array_values($teile[$f]);
        }
    }
    return $z;
}

/**
 * Antwort der Zuordnung in fester Form: Texte ohne doppelten Leerraum, Listen ohne leere Punkte. Null, wenn die Form nicht stimmt.
 * Der Server streicht nur ganze Sätze und nie ein Wort mitten in einem Satz der KI (Entscheidung eckdaten-und-form): einen wortgleich doppelten
 * Satz beim zweiten Vorkommen, wenn kein Satz auf ihn verweist (zuordnung_doppelte_streichen()). Ein dazugeschriebenes Grenzwort bleibt
 * stehen und ist ein Mangel (zuordnung_maengel()). Einen festen Satz, den der Server selbst setzt (zuordnung_feste_saetze(), SATZ_ANGABEN
 * und die anderen festen Sätze), nimmt er aus jedem Feld (zuordnung_ohne_feste()); das ist sein eigener Text, kein Satz der KI.
 */
function zuordnung_glaetten(mixed $d, array $w): ?array
{
    if (!is_array($d)) {
        return null;
    }
    $z = [];
    foreach (['aufgabe', 'wozu', 'lage', 'form'] as $f) {
        if (!is_string($d[$f] ?? null)) {
            return null;
        }
        $z[$f] = zuordnen_zeile($d[$f]);
    }
    $d['offen'] ??= []; // was die Person nicht weiß (Entscheidung wirkung-messen); ohne das Feld (ältere Antwort, Attrappe) gibt es nichts
    $d['fehlt'] ??= []; // was dem Prompt fehlt (Entscheidung wirkung-messen); ebenso
    foreach (['offen', 'fehlt', 'stoff', 'passt_wenn'] as $f) {
        if (!is_array($d[$f] ?? null) || !array_is_list($d[$f]) || array_filter($d[$f], fn($x) => !is_string($x)) !== []) {
            return null;
        }
        // ein Eintrag ohne Buchstaben („.“, „—“) ist kein Satz und bekommt keinen festen Satz dazu
        $z[$f] = array_values(array_filter(array_map(fn($x) => $f === 'stoff' ? rtrim(zuordnen_zeile($x), '.;, ') : zuordnen_zeile($x), $d[$f]),
            fn($x) => $x !== '' && ($f === 'stoff' || $f === 'passt_wenn' || muster_match('/\p{L}/u', $x) === 1)));
    }
    // eigener Wunsch zu ERST FRAGEN (Entscheidung ablauf): nur, wenn eine Eingabe ihn trägt; sonst setzt der Server den Satz
    $ef = is_string($d['erst_fragen'] ?? null) ? zuordnen_zeile($d['erst_fragen']) : '';
    $z['erst_fragen'] = $ef !== '' && erst_fragen_belegt(implode("\n", zuordnung_eingaben($w))) ? $ef : '';
    $z['fachwissen'] = fachwissen_saetze(is_string($d['fachwissen'] ?? null) ? zuordnen_zeile($d['fachwissen']) : '', $w);
    $z = zuordnung_ohne_feste($z, $w);
    // angetippte Punkte, die die Zuordnung weglässt (Entscheidung passt-wenn): nur Punkte, die wörtlich angetippt sind; fehlt das Feld, gibt es keine
    $z['passt_weg'] = passt_weg_gueltig(is_array($d['passt_weg'] ?? null) ? $d['passt_weg'] : [], $w);
    $z['passt_wenn'] = zuordnung_passt_vorlage(array_map('passt_hauptsatz', $z['passt_wenn']), passt_weg_anwenden($w, $z)); // nur Getipptes (Entscheidung eckdaten-und-form)
    // ein dazugeschriebenes Grenzwort streicht der Server nicht aus dem Satz (Entscheidung eckdaten-und-form): Es bleibt Mangel, und die Reparatur
    // streicht höchstens den ganzen Satz (zuordnung_reparieren()). Einzige Änderung in einem Satz der KI: die Zahl zu einem Eckdatum (Entscheidung eckdaten-und-form)
    // eine Angabe an zwei Orten: der ganz gedeckte Satz fällt weg, statt ein zweites Mal zu fragen (Entscheidung passt-wenn)
    return zuordnung_gedeckte_streichen(zuordnung_doppelte_streichen(eckdaten_zahlen_tauschen($z, $w), $w), $w);
}

/**
 * Die Felder einer Zuordnung ohne die festen Sätze, die der Server selbst setzt: ohne Rücksicht auf Groß- und Kleinschreibung und
 * auf das Satzzeichen am Ende („halte dich an diese Angaben 4 Jahre“ wird „4 Jahre“).
 */
function zuordnung_ohne_feste(array $z, array $w): array
{
    // nur ganze Sätze: ein fester Satz fällt weg, wenn er am Satzanfang steht und dort endet; steht er als Teil
    // eines längeren Satzes der KI („Ich halte die Präsentation allein vor der ganzen Klasse …“), bleibt der Satz ganz. Ein Satz, der
    // mit Doppelpunkt eine Liste einleitet (SATZ_ANGABEN), fällt am Satzanfang auch ohne Doppelpunkt weg („halte dich an diese Angaben 4 Jahre“).
    $fest = array_values(array_unique(array_filter([...zuordnung_feste_saetze($w), ...server_feste_saetze()], fn($x) => trim($x, " .:!?") !== '')));
    $wort = fn(string $x) => muster_replace('/\\ /u', '\s+', preg_quote(trim($x, " .:!?"), '/'));
    $ganz = array_map($wort, array_filter($fest, fn($x) => !str_ends_with(trim($x), ':')));
    $vorn = array_map($wort, array_filter($fest, fn($x) => str_ends_with(trim($x), ':')));
    $anfang = '(?:^|(?<=[.!?;:]))\s*';
    $muster = ['/' . $anfang . '(?:' . implode('|', $ganz) . ')(?:[.!?:]+(?=\s|$)|\s*$)/iu'];
    if ($vorn !== []) {
        $muster[] = '/' . $anfang . '(?:' . implode('|', $vorn) . ')\s*:?/iu';
    }
    $weg = fn(string $t) => trim(zuordnen_zeile((string)muster_replace($muster, ' ', $t)), ' ,;');
    foreach (['aufgabe', 'wozu', 'lage', 'form', 'erst_fragen'] as $f) {
        if (isset($z[$f])) {
            $z[$f] = $weg($z[$f]);
        }
    }
    foreach (['offen', 'fehlt', 'stoff', 'passt_wenn'] as $f) {
        if (isset($z[$f])) {
            $z[$f] = array_values(array_filter(array_map(fn($x) => $f === 'stoff' ? rtrim($weg($x), '.;, ') : $weg($x), $z[$f]), fn($x) => $x !== ''));
        }
    }
    return $z;
}
