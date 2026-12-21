<?php
// Texte der Anfragen 2 bis 4 an die Baukasten-KI, wie text2(), text3() und text4() der Seite.

declare(strict_types=1);

/** Text der Anfrage 2 wie text2() der Seite: die AUFGABE und, wenn ihr Vorschlag eine Lücke hat, das Stichwort (Entscheidung ablauf). */
function text2(array $wahl, ?array $luecke, bool $lage = false): string
{
    $frage = trim((string)($luecke['frage'] ?? ''));
    $eck = $lage ? "\n" . ANFRAGE3_ECKDATEN . ' ' . (implode(' ', eckdaten_saetze_text($wahl)) ?: 'keine Angabe') : '';
    return "Gewählt:\nAUFGABE: {$wahl['aufgabe']}" . ($frage === '' ? ''
        : "\nSTICHWORT (Antwort auf „{$luecke['frage']}“): " . (($wahl['stichwort'] ?? '') !== '' ? $wahl['stichwort'] : 'noch offen, die Person weiß es noch nicht')) . $eck;
}

/** Was auf der Eckdaten-Seite angetippt und getippt ist, als Sätze; wie eckSaetze() der Seite. */
function eckdaten_saetze_text(array $w): array
{
    $e = is_array($w['eckdaten'] ?? null) ? $w['eckdaten'] : [];
    return [...($e['saetze'] ?? []), ...(($e['eigen'] ?? '') !== '' ? [$e['eigen']] : [])];
}

/**
 * Text der Anfrage 3 wie text3() der Seite: alle Antworten seit dem Stichwort, die Eckdaten-Zeile beginnt mit ANFRAGE3_ECKDATEN.
 * $luecke_eigen: Lücke einer selbst geschriebenen AUFGABE; dann lief Anfrage 2 vor dem Stichwort, und es steht hier (Entscheidung ablauf).
 */
function text3(array $w, ?array $luecke_eigen = null, array $eck_fragen = []): string
{
    $liste = fn($x) => is_array($x) && $x !== [] ? implode(' ', $x) : 'keine Angabe';
    $e = is_array($w['eckdaten'] ?? null) ? $w['eckdaten'] : [];
    $eck = eckdaten_saetze_text($w);
    // offen gelassene Eckdaten-Fragen wie text3() der Seite (Entscheidung eckdaten-und-form, N7)
    $da = array_column(array_filter((array)($e['werte'] ?? []), 'is_array'), 'art');
    $offen = ($e['eigen'] ?? '') !== '' ? [] : array_values(array_map(fn($q) => $q['frage'], array_filter($eck_fragen, fn($q) => !in_array($q['art'], $da, true))));
    $sw = trim((string)($luecke_eigen['frage'] ?? '')) === '' ? []
        : ["STICHWORT (Antwort auf „{$luecke_eigen['frage']}“): " . (($w['stichwort'] ?? '') !== '' ? $w['stichwort'] : 'noch offen, die Person weiß es noch nicht')];
    return implode("\n", ['Gewählt:', ...$sw, ANFRAGE3_ECKDATEN . ' ' . ($eck !== [] ? implode(' ', $eck) : 'keine Angabe'),
        ...($offen !== [] ? [ANFRAGE3_OFFEN . ' ' . implode(' | ', $offen)] : []),
        'INHALTE: ' . (is_array($w['inhalte'] ?? null) && $w['inhalte'] !== [] ? implode(', ', $w['inhalte']) : 'keine Angabe'),
        ANFRAGE3_HILFE . ' ' . $liste($w['haengt'] ?? []), // „Wobei brauchst du am meisten Hilfe?“ (Entscheidung fragen)
        'WOZU: ' . (($w['wozu'] ?? '') !== '' ? $w['wozu'] : 'keine Angabe')]);
}

/** Text der Anfrage 4 wie text4() der Seite: die gewählte FORM (Entscheidung fragen, G7). */
function text4(array $w): string
{
    // der gewählte Umfang (Entscheidung eckdaten-und-form, N5) vorn, wie text4() der Seite
    $f = array_values(array_filter(array_map(fn($x) => trim((string)$x), [$w['umfang'] ?? '', ...(is_array($w['form'] ?? '') ? $w['form'] : [$w['form'] ?? ''])]), fn($x) => $x !== ''));
    return "Gewählt:\nFORM: " . ($f !== [] ? implode(' ', $f) : 'keine Angabe');
}
