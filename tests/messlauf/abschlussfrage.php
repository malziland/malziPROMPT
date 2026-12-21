<?php
// Abschlussfrage „ZUM SCHLUSS“ (Entscheidung fragen), letzter Schritt nach dem Vorbild, ohne Anfrage an die KI: Frage, Warum, Platzhalter und Knopf im
// Wortlaut der Seite. Freiwillig: „weiter“ ist „Prompt fertigstellen“ ohne Text. Wiedergabe: alte Läufe haben den Schritt nicht, dann
// antwortet die Person frisch („neu“).

declare(strict_types=1);

/** $texte: Wortlaut der Seite (ergaenzung_seite()). */
function abschlussfrage_spielen(Fallstand $stand, Person $person, array $texte): void
{
    $id = 'ergaenzung';
    $stand->hinweis = ''; // weiter() der Seite leert den Hinweis vor dem Schritt
    $fix = isset($stand->fall['fix'][$id]) ? (string)$stand->fall['fix'][$id] : null;
    for ($versuch = 1; $versuch <= 3; $versuch++) {
        $bild = abschlussfrage_bild($texte, $stand->hinweis);
        $antwort = $person->antworten($id, $bild, [], $stand->schnell ? 'weiter' : null, $versuch === 1 ? $fix : null,
            'selbst: bitte mit beispielen aus dem alltag'); // Text statt leer, damit der trockene Lauf das Feld im Bau zeigt
        if ($antwort === null) break;
        $person->festhalten($id, $bild, [], $antwort, 'weiter');
        $person->zeigen($id, $texte['frage'], $antwort);
        $t = abschlussfrage_lesen($antwort);
        if ($t !== '' && preg_match('/' . MUSTER_SALAT . '/iu', $t)) {
            $stand->hinweis = $texte['salat'];
            echo "  Seite: $stand->hinweis\n";
            continue;
        }
        if (preg_match('/' . MUSTER_EGAL . '/iu', $t) || preg_match('/' . MUSTER_FERTIG . '/iu', $t)) $t = '';
        $t = mb_substr($t, 0, $texte['max']);
        $stand->waehlen($id, $t, $t);
        $stand->hinweis = '';
        $stand->gelesen($t);
        echo '  -> ' . ($t !== '' ? $t : '(leer)') . "\n";
        break;
    }
    if ($stand->hinweis !== '') {
        $stand->befunde[] = 'Abschlussfrage nach 3 Versuchen ohne gültige Antwort, leer gelassen';
        $stand->hinweis = '';
    }
}

function abschlussfrage_bild(array $texte, string $hinweis): string
{
    return implode("\n", [...($hinweis !== '' ? ['Hinweis: ' . $hinweis] : []), 'Frage: ' . $texte['frage'], 'Warum? ' . $texte['warum'],
        'Schreibfeld (grau darin, bis du tippst): ' . $texte['platzhalter'], 'Knopf: ' . $texte['knopf'],
        '(freiwillig: selbst schreiben, oder „weiter“ für „' . $texte['knopf'] . '“ ohne Text)']);
}

/** Getipptes wie los() in ergaenzungSchritt(): „selbst:“ ist das Schreibfeld, ohne Präfix gilt die ganze Antwort als getippt; '' ist der Knopf ohne Text. */
function abschlussfrage_lesen(string $antwort): string
{
    $st = selbst_teilen($antwort);
    $t = trim((string)preg_replace('/\s+/u', ' ', $st['eigen'] ?? $st['knoepfe']));
    return $st['eigen'] === null && preg_match('/^(?:weiter|-)[.!]?$/iu', $t) ? '' : $t;
}
