<?php
// Zwei Bildschirme mit Einzelwahl, „Weiß ich noch nicht“ und Schreibfeld ohne Deuten: das Pflicht-Stichwort zur Lücke der AUFGABE und der
// Umfang vor FORM.

declare(strict_types=1);

/** Pflicht-Stichwort (Entscheidung ablauf): Beispiele und „Weiß ich noch nicht“, Getipptes gilt wörtlich. false: die Person blieb ohne Antwort. */
function stichwort_spielen(Fallstand $stand, Person $person): bool
{
    $id = 'stichwort';
    $luecke = $stand->fakt('luecke');
    if (trim($stand->luecke_frage()) === '') {
        echo "[stichwort] entfällt\n";
        $stand->protokollieren(['wer' => 'Seite', 'schritt' => $id, 'text' => 'entfällt (keine Lücke)']);
        $stand->waehlen($id, '', '');
        return true;
    }
    $beispiele = array_map(fn($b) => ['knopf' => $b, 'satz' => $b], $luecke['beispiele'] ?? []);
    $f = $luecke + ['empfohlen' => false, 'vorschlaege' => [...$beispiele, ['knopf' => SATZ_WEISS_NICHT, 'satz' => '']]];
    $bild = bildschirm($f, false, $stand->hinweis);
    $knoepfe = array_column($f['vorschlaege'], 'knopf');
    $fix = array_key_exists($id, $stand->wahl) ? null : ($stand->fall['fix'][$id] ?? null);
    $antwort = $person->antworten($id, $bild, $knoepfe, $stand->schnell ? 'egal' : null, $fix, '1');
    if ($antwort === null) return false;
    $person->festhalten($id, $bild, $knoepfe, $antwort, '1');
    $person->zeigen($id, $f['frage'], $antwort);
    [$t, $v] = einzelwahl_lesen($antwort, $f['vorschlaege']);
    [$wert, $zeig] = match (true) {
        $v !== null => [$v['satz'], $v['knopf']],
        $t === '' || preg_match('/' . MUSTER_EGAL . '/iu', $t) === 1 => ['', SATZ_WEISS_NICHT],
        default => [mb_substr($t, 0, DEUTEN_MAX_TEXT), mb_substr($t, 0, DEUTEN_MAX_TEXT)],
    };
    $stand->waehlen($id, $wert, $zeig);
    $stand->hinweis = '';
    $stand->gelesen($zeig);
    echo "  -> $zeig\n";
    return true;
}

/** [getippter Text, angetippter Vorschlag oder null]: „selbst:“ ist das Schreibfeld; Getipptes ersetzt die Wahl wie auf der Seite. */
function einzelwahl_lesen(string $antwort, array $vorschlaege): array
{
    $st = selbst_teilen($antwort);
    $eigen = (string)$st['eigen'];
    $t = trim((string)preg_replace('/\s+/u', ' ', $eigen !== '' ? $eigen : $st['knoepfe']));
    $nummer = $eigen === '' && preg_match('/^(\d+)[.!]?$/u', $t, $m) ? (int)$m[1] : null;
    return [$t, $nummer !== null ? ($vorschlaege[$nummer - 1] ?? null) : null];
}

/**
 * Fragt die Seite vor FORM nach dem Umfang? Stand eine Eckdaten-Frage zur Größe der Antwort auf der Seite, entfällt er (Entscheidung fragen,
 * umfang_entfaellt(), umfangEntfaellt() der Seite).
 */
function umfang_gefragt(Fallstand $stand): bool
{
    $fakt = $stand->fakt(...);
    $umfang = $stand->k3['umfang'] ?? [];
    return !umfang_entfaellt(eckdaten_fragen_seite($fakt('eckdaten')))
        && trim((string)($umfang['frage'] ?? '')) !== '' && ($umfang['vorschlaege'] ?? []) !== [] && !array_key_exists('umfang', $stand->wahl);
}

/**
 * Umfang (Entscheidung eckdaten-und-form, N5): auf der Seite eine Einzelwahl oben auf dem FORM-Bildschirm, hier dieselbe Wahl als eigener Bildschirm davor: die
 * Vorschläge der KI und „Weiß ich noch nicht“, eine Nummer wählt, „weiter“ lässt ihn offen, Getipptes gilt wörtlich. false: ohne Antwort.
 */
function umfang_spielen(Fallstand $stand, Person $person): bool
{
    $f = $stand->k3['umfang'];
    $f['vorschlaege'] = [...array_slice($f['vorschlaege'], 0, VORSCHLAEGE_ANZAHL), ['knopf' => SATZ_WEISS_NICHT, 'satz' => '']];
    $f['empfohlen'] = false;
    $bild = bildschirm($f, false, $stand->hinweis);
    $knoepfe = array_map(fn($v) => (string)$v['knopf'], $f['vorschlaege']);
    $antwort = $person->antworten('umfang', $bild, $knoepfe, $stand->schnell ? 'weiter' : null, $stand->fall['fix']['umfang'] ?? null, '1');
    if ($antwort === null) return false;
    $person->festhalten('umfang', $bild, $knoepfe, $antwort, 'weiter');
    [$t, $v] = einzelwahl_lesen($antwort, $f['vorschlaege']);
    $wahl = []; $zeig = [];
    [$wahl['umfang'], $zeig['umfang']] = match (true) {
        $v !== null => [$v['satz'], $v['knopf']],
        $t === '' || preg_match('/^weiter[.!]?$/iu', $t) === 1 || preg_match('/' . MUSTER_EGAL . '/iu', $t) === 1 => ['', SATZ_WEISS_NICHT],
        default => [mb_substr($t, 0, DEUTEN_MAX_TEXT), mb_substr($t, 0, DEUTEN_MAX_TEXT)],
    };
    $stand->waehlen('umfang', $wahl['umfang'], $zeig['umfang']);
    $stand->gelesen($wahl['umfang'] === '' ? '' : $zeig['umfang']); // ohne Wahl übersprungen (R3-6)
    $person->zeigen('umfang', $f['frage'], $antwort);
    echo "  -> {$zeig['umfang']}\n";
    return true;
}
