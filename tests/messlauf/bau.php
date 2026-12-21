<?php
// Was die Seite am Ende an den Server schickt, wie bauen() der Seite: alle Antworten, das Vorbild und die Angabe von der Schule.

declare(strict_types=1);

/** Die Angaben für den Bau des Prompts; setzt auch die Antwort auf die Frage nach dem Blatt. */
function bau_zusammenstellen(Fallstand $stand): array
{
    $angabe = blatt_waehlen($stand);
    $wahl = $stand->wahl;
    $k1 = $stand->k1;
    $luecke = $stand->luecke_frage();
    $mit_stichwort = trim($luecke) !== '';
    $inhalte_frage = (string)($stand->k2['inhalte']['frage'] ?? '');
    // wie bauen() der Seite (G1): die Inhalte-Frage war gestellt und blieb ohne Antwort
    $inhalte_offen = trim($inhalte_frage) !== '' && !fragen_gleich($inhalte_frage, $luecke) && ($wahl['inhalte'] ?? []) === [];
    return ['aufgabe' => $wahl['aufgabe'], 'wozu' => $wahl['wozu'], 'form' => bau_form($wahl), 'klasse' => $stand->klasse,
        'hintergrund_satz' => $k1['hintergrund_satz'], 'inhalte' => $wahl['inhalte'] ?? [], 'haengt' => $wahl['haengt'] ?? [],
        'eigener_text' => $k1['eigener_text'],
        'angabe' => $angabe, // Name der Angabe, wenn sie angetippt ist
        'kind' => (string)($k1['kind'] ?? ''),
        'passt_wenn' => $wahl['passt_wenn'] ?? [], 'beispiel' => $wahl['beispiel'],
        'ergaenzung' => $wahl['ergaenzung'], // Abschlussfrage (Entscheidung fragen)
        'stichwort_frage' => $mit_stichwort ? $luecke : '', 'stichwort' => $mit_stichwort ? (string)($wahl['stichwort'] ?? '') : '',
        'eckdaten' => $wahl['eckdaten']['werte'] ?? [], 'eckdaten_eigen' => $wahl['eckdaten']['eigen'] ?? '',
        'eckdaten_fragen' => eckdaten_fragen_seite($stand->fakt('eckdaten')), // wie eckFragen() der Seite
        'offen' => $inhalte_offen ? ['inhalte'] : [],
        'inhalte_frage' => $inhalte_offen ? mb_substr($inhalte_frage, 0, 200) : '']; // offene Frage im Wortlaut der Seite (Entscheidung eckdaten-und-form, N2), ERST FRAGEN bleibt fix (Entscheidung sieben-bausteine)
}

/** FORM ist Mehrfachwahl: die gewählten Sätze zusammen; der gewählte Umfang (Entscheidung eckdaten-und-form, N5) steht vorn. */
function bau_form(array $wahl): string
{
    $saetze = [$wahl['umfang'] ?? '', ...(is_array($wahl['form']) ? $wahl['form'] : [$wahl['form']])];
    $saetze = array_filter(array_map(fn($x) => trim((string)$x), $saetze), fn($x) => $x !== '');
    return implode(' ', array_map('satz_punkt', $saetze));
}

/**
 * Vorbild aus dem Fall und die Frage nach dem Blatt (Entscheidung klassenwahl-und-lehrplan): Die Person tippt „Ja, <Angabe>“ an, wenn ihr MATERIAL eine Vorgabe der
 * Schule ist (material_art des Falls nennt Angabe, Buchseite oder Arbeitsblatt). Ältere Fälle ohne material_art sagen nicht, ob ihr
 * MATERIAL eine Vorgabe oder eigene Arbeit ist (Mitschrift, Lohnzettel, Entwurf); dort tippt die Person wie vor Entscheidung klassenwahl-und-lehrplan nichts an.
 * Rückgabe: Name der Angabe, '' wenn nicht angetippt.
 */
function blatt_waehlen(Fallstand $stand): string
{
    $wahl = $stand->wahl;
    $fall = $stand->fall;
    $vorbild = $fall['vorbild'] ?? 'Nein, ohne Vorbild';
    $wahl['beispiel'] = match (true) {
        $stand->schnell || str_starts_with($vorbild, 'Nein') => '',
        str_contains($vorbild, 'häng') => 'anhang',
        default => preg_replace('/^Vorbild in Worten:\s*/u', '', $vorbild),
    };
    $angabe = '';
    if (str_contains((string)$fall['steckbrief'], "\nMATERIAL:\n") && preg_match('/angabe|buchseite|arbeitsblatt/iu', (string)($fall['material_art'] ?? '')) === 1) {
        $angabe = angabe_wortgruppe($stand->k1['angabe'] ?? '');
        $wahl['beispiel'] = BEISPIEL_ANGABE;
        $stand->protokollieren(['wer' => 'Seite', 'schritt' => 'beispiel', 'text' => 'Hast du ein Blatt dazu? -> Ja, ' . ($angabe ?: 'die Angabe oder ein Arbeitsblatt von der Schule')]);
    }
    $stand->wahl = $wahl;
    return $angabe;
}
