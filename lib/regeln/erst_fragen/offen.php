<?php
// ERST FRAGEN: was im Ablauf offen geblieben ist, als Satz.

declare(strict_types=1);

/** Hat die Person keinen Zweck genannt (leer, „egal“, „weiß nicht“)? Dann gilt SATZ_WOZU_OFFEN statt eines erfundenen WOZU. */
function wozu_offen(array $w): bool
{
    $x = trim((string)($w['wozu'] ?? ''));
    return $x === '' || muster_match('/' . MUSTER_EGAL . '/iu', $x) === 1 || !muster_match('/\p{L}{3,}/u', zuordnung_ohne_reste($x));
}

/**
 * Die gestellten Eckdaten-Fragen aus dem Bau ($w['eckdaten_fragen']): Liste von [art, frage]. Die Seite schickt je Frage Art und Wortlaut;
 * eine reine Art (ältere Form) hat keinen Wortlaut. Ungültiges fällt weg (bau_pruefen() hat es schon abgelehnt).
 */
function eckdaten_fragen(array $w): array
{
    $aus = [];
    foreach ((array)($w['eckdaten_fragen'] ?? []) as $f) {
        [$art, $frage, $bezug] = is_string($f) ? [$f, '', ''] : (is_array($f) ? [$f['art'] ?? null, $f['frage'] ?? '', $f['bezug'] ?? ''] : [null, '', '']);
        if (is_string($art) && isset(ECKDATEN_ARTEN[$art]) && is_string($frage)) {
            $aus[] = ['art' => $art, 'frage' => trim($frage), 'bezug' => eckdaten_bezug($art, $bezug)];
        }
    }
    return $aus;
}

/**
 * Die Fragen, die im Ablauf gestellt und nicht beantwortet wurden (Entscheidung fragen), als ganze Sätze in der Reihenfolge des Ablaufs:
 * das Pflicht-Stichwort bei „Weiß ich noch nicht“, die Inhalte, wenn die Person den Schritt gesehen und leer gelassen hat ($w['offen']),
 * jede Eckdaten-Frage, zu deren Art kein Knopf gewählt ist. Hat die Person auf der Eckdaten-Seite etwas getippt, gilt die ganze Seite als
 * beantwortet, auch wenn der Text nur einen Wert trägt: So urteilt auch die Seite, wenn sie Anfrage 3 die offenen Fragen nennt (text3(),
 * ANFRAGE3_OFFEN). Sonst dürfte FORM einen Wert setzen, nach dem ERST FRAGEN noch fragt (Entscheidung eckdaten-und-form).
 * Eine Frage gilt als beantwortet, sobald irgendein Schritt ihren Wert festlegt (Entscheidung eckdaten-und-form): etwa eine eigene Angabe bei
 * FORM („8 bis 10 Folien“ beantwortet „Wie viele Folien …?“, eckdaten_frage_spaeter_beantwortet()). Die Wahl beim Umfang kommt neben
 * einer solchen Frage nicht mehr (Entscheidung fragen, umfang_entfaellt()). Kurzform für Tests; der Server nimmt offene_fragen_wege().
 */
function offene_fragen(array $w): array
{
    return array_column(offene_fragen_wege($w), 'frage');
}

/**
 * Die offenen Fragen (offene_fragen()) mit ihrem Weg in ERST FRAGEN (Entscheidung fragen), nur nach der Struktur der Frage, nie nach Wörtern:
 * 'vorschlag' für den Gegenstand (Lücke, Inhalte), 'selbst' für eine Eckdaten-Frage mit Bezug „antwort“ (Größe der Antwort),
 * 'rueck' für eine Eckdaten-Frage mit Bezug „lage“ oder „material“ (das kennt nur die Person).
 */
function offene_fragen_wege(array $w): array
{
    $fragen = [];
    if (($f = trim((string)($w['stichwort_frage'] ?? ''))) !== '' && trim((string)($w['stichwort'] ?? '')) === '') {
        $fragen[] = [$f, 'vorschlag'];
    }
    // Inhalte offen: die Frage, die die Seite gestellt hat (Entscheidung eckdaten-und-form), sonst der feste Satz; nie die Frage der Lücke ein zweites Mal
    $inhalte_frage = trim((string)($w['inhalte_frage'] ?? ''));
    if (in_array('inhalte', (array)($w['offen'] ?? []), true) && array_filter((array)($w['inhalte'] ?? []), fn($x) => trim((string)$x) !== '') === []
        && !fragen_gleich($inhalte_frage, (string)($w['stichwort_frage'] ?? ''))) {
        $fragen[] = [$inhalte_frage !== '' ? $inhalte_frage : FRAGE_INHALTE_OFFEN, 'vorschlag'];
    }
    if (trim((string)($w['eckdaten_eigen'] ?? '')) === '') {
        $da = array_column(eckdaten_werte($w), 'art');
        foreach (eckdaten_fragen($w) as $e) {
            if ($e['frage'] !== '' && !in_array($e['art'], $da, true) && !eckdaten_frage_spaeter_beantwortet($e, $w)) {
                $fragen[] = [$e['frage'], $e['bezug'] === 'antwort' ? 'selbst' : 'rueck'];
            }
        }
    }
    $aus = [];
    foreach ($fragen as [$f, $weg]) {
        $f = muster_match('/[.!?]$/u', $f) ? $f : $f . '?';
        if (!in_array($f, array_column($aus, 'frage'), true)) {
            $aus[] = ['frage' => $f, 'weg' => $weg];
        }
    }
    return $aus;
}

/**
 * ERST FRAGEN ist ein fixer Satz (Bausteinkonzept, Kurzanleitung Baustein 7; Entscheidung sieben-bausteine): FIXSATZ_ERST_FRAGEN, außer die Person hat selbst
 * einen Wunsch dazu getippt ($wunsch, aus der Zuordnung, nur wenn belegt). Fragen, die malziPROMPT im Ablauf gestellt hat und die offen
 * blieben, kommen nicht als Frage an die Antwort-KI: Überspringen heißt „entscheide du“; fehlt der KI etwas Wichtiges, fragt sie nach dem
 * fixen Satz selbst. $w bleibt für den Aufruf gleich, damit prompt_bauen() unverändert ruft.
 */
function erst_fragen_satz(array $w, string $wunsch = ''): string
{
    return ($wunsch = satz($wunsch)) !== '' ? $wunsch : FIXSATZ_ERST_FRAGEN;
}
