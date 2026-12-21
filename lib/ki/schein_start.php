<?php
// Schein-KI: die Antworten auf Anfrage 1 (AUFGABE mit Lücke und Eckdaten) je Beispiel. Nur für Tests, siehe schein_ki.php.

declare(strict_types=1);

const SCHEIN_OHNE_LUECKE = ['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => []];
const SCHEIN_ZIEL = 'Je klarer das Ergebnis, desto weniger muss die KI raten.';

/** Ein AUFGABE-Vorschlag mit Lücke und Eckdaten. */
function schein_aufgabe(string $knopf, string $satz, array $luecke, array $eckdaten): array
{
    return ['knopf' => $knopf, 'satz' => $satz, 'luecke' => $luecke, 'eckdaten' => $eckdaten];
}

/** Eckdaten einer Präsentation. */
function schein_redezeit(): array
{
    return ['warum' => 'Dann weiß die KI, wie viele Folien passen.', 'fragen' => [
        schein_eck('redezeit', 'Wie lange dauert deine Präsentation?', [['3', 'minute'], ['5', 'minute'], ['10', 'minute']]),
        schein_eck('wer_praesentiert', 'Präsentierst du allein oder mit anderen?')]];
}

/**
 * Anfrage 1: AUFGABE-Vorschläge, je mit Lücke und Eckdaten. Zum Testen der Wertprüfung (Entscheidung ablauf) hat beim Beruf der zweite
 * Vorschlag fallende Werte und in London der zweite zwei gleiche: Dort bleibt nur das Freifeld. Wie bei der echten KI enden manche
 * Sätze ohne Schlusspunkt (Beruf 1, Lernen 1, London 2): Lücke und Eckdaten hängen an der Kennung des Vorschlags, nicht am Satzzeichen.
 */
function schein_start(string $fall): array
{
    return match ($fall) {
        'beruf' => schein_start_beruf(),
        'lernen' => schein_start_lernen(),
        'bewerbung' => schein_start_bewerbung(),
        'entscheidung' => schein_start_entscheidung(),
        default => schein_start_london(),
    };
}

/** Anfrage 1: Beruf vorstellen. */
function schein_start_beruf(): array
{
    $beruf = ['frage' => 'Welcher Beruf?', 'betont' => 'Beruf?', 'warum' => 'Den Beruf weißt nur du. Sonst rät die KI.', 'beispiele' => ['Tischler/in', 'Friseur/in']];
    return ['hinweis' => '', 'hintergrund_satz' => 'Ich stelle in Berufsorientierung einen Lehrberuf vor.', 'eigener_text' => '', 'angabe' => '', 'kind' => '',
        'aufgabe' => schein_frage('Was soll die KI für deine Präsentation liefern?', 'liefern', SCHEIN_ZIEL, [
            schein_aufgabe('Präsentation über einen Lehrberuf, Folie für Folie', 'Erstell mir eine Präsentation über einen Lehrberuf, Folie für Folie', $beruf, schein_redezeit()),
            schein_aufgabe('Nur den Sprechtext zum Beruf', 'Schreib mir einen Sprechtext über einen Lehrberuf.', $beruf,
                ['warum' => 'Dann passt die Länge.', 'fragen' => [schein_eck('redezeit', 'Wie lange sprichst du?', [['10', 'minute'], ['5', 'minute']])]]),
            schein_aufgabe('Fragen, die die Klasse stellen könnte', 'Schreib mir Fragen, die die Klasse zum Beruf stellen könnte.', SCHEIN_OHNE_LUECKE, ['warum' => '', 'fragen' => []]),
        ], true)];
}

/** Anfrage 1: für einen Test lernen. */
function schein_start_lernen(): array
{
    $stoff = ['frage' => 'Welcher Stoff?', 'betont' => 'Stoff?', 'warum' => 'Den Stoff weißt nur du. Sonst rät die KI.', 'beispiele' => ['Französische Revolution', 'Erster Weltkrieg']];
    return ['hinweis' => '', 'hintergrund_satz' => 'Ich lerne für einen Geschichte-Test.', 'eigener_text' => '', 'angabe' => '', 'kind' => '',
        'aufgabe' => schein_frage('Wobei soll dir die KI helfen?', 'helfen', SCHEIN_ZIEL, [
            schein_aufgabe('Lernplan für den Geschichte-Test', 'Hilf mir, für den Geschichte-Test zu lernen', $stoff,
                ['warum' => 'Dann weiß die KI, wie viel pro Tag geht.', 'fragen' => [
                    schein_eck('bis_test', 'Wie lange hast du noch bis zum Test?', [['3', 'tag'], ['1', 'woche'], ['2', 'woche']]),
                    schein_eck('lernzeit_pro_tag', 'Wie viel Zeit hast du jeden Tag zum Lernen?', [['15', 'minute'], ['30', 'minute'], ['60', 'minute']])]]),
            schein_aufgabe('Übungsfragen zum Stoff mit Lösungen', 'Erstell mir Übungsfragen zum Stoff mit Lösungen.', $stoff,
                ['warum' => 'Dann weiß die KI, wie viele Fragen passen.', 'fragen' => [schein_eck('anzahl', 'Wie viele Fragen willst du?', [['10', 'Fragen'], ['20', 'Fragen']])]]),
            schein_aufgabe('Kurze Erklärung zum Stoff', 'Erklär mir den Stoff kurz.', $stoff, ['warum' => '', 'fragen' => []]),
        ], true)];
}

/** Anfrage 1: Bewerbung. */
function schein_start_bewerbung(): array
{
    return ['hinweis' => '', 'hintergrund_satz' => 'Ich bewerbe mich um eine Lehrstelle als Kfz-Techniker.', 'eigener_text' => '', 'angabe' => '', 'kind' => '',
        'aufgabe' => schein_frage('Was soll die KI für deine Bewerbung liefern?', 'liefern', SCHEIN_ZIEL, [
            schein_aufgabe('Bewerbungsschreiben für die Lehrstelle als Kfz-Techniker', 'Schreib mir ein Bewerbungsschreiben für eine Lehrstelle als Kfz-Techniker.',
                ['frage' => 'Bei welchem Betrieb?', 'betont' => 'Betrieb?', 'warum' => 'Den Betrieb weißt nur du.', 'beispiele' => []],
                ['warum' => 'Dann weiß die KI, wie lang es werden darf.', 'fragen' => [
                    schein_eck('textlaenge', 'Wie lang soll die Bewerbung sein?', [['½', 'seite'], ['1', 'seite']]),
                    schein_eck('versand', 'Wie schickst du die Bewerbung ab?')]]),
            schein_aufgabe('Rückmeldung zu meinem Bewerbungsschreiben', 'Gib mir Rückmeldung zu meinem Bewerbungsschreiben.', SCHEIN_OHNE_LUECKE,
                ['warum' => 'Dann weiß die KI, wie lang dein Text ist.', 'fragen' => [schein_eck('textlaenge', 'Wie lang ist dein Bewerbungsschreiben?', [['½', 'seite'], ['1', 'seite']], 'material')]]),
            schein_aufgabe('Lebenslauf für die Bewerbung', 'Erstell mir einen Lebenslauf für die Bewerbung.', SCHEIN_OHNE_LUECKE, ['warum' => '', 'fragen' => []]),
        ], true)];
}

/** Anfrage 1: Entscheidung zwischen Lehre und HTL (Entscheidung entscheidung-und-material): Die Lücke fragt, welche Lehre; keine Zahl bestimmt das Ergebnis. */
function schein_start_entscheidung(): array
{
    return ['hinweis' => '', 'hintergrund_satz' => '', 'eigener_text' => '', 'angabe' => '', 'kind' => '',
        'aufgabe' => schein_frage('Was soll die KI für deine Entscheidung machen?', 'Entscheidung', SCHEIN_ZIEL, [
            schein_aufgabe('Vergleich zwischen Lehre und HTL', 'Vergleiche mir die Lehre mit der HTL.',
                ['frage' => 'Welche Lehre?', 'betont' => 'Lehre?', 'warum' => 'Welche Lehre, weißt nur du.', 'beispiele' => ['Elektriker/in', 'Kfz-Techniker/in']], ['warum' => '', 'fragen' => []]),
            schein_aufgabe('Fragen, die dir bei der Entscheidung helfen', 'Stell mir Fragen, die mir bei der Entscheidung zwischen Lehre und HTL helfen.', SCHEIN_OHNE_LUECKE, ['warum' => '', 'fragen' => []]),
            schein_aufgabe('Checkliste für deine Entscheidung', 'Erstell mir eine Checkliste für die Entscheidung zwischen Lehre und HTL.', SCHEIN_OHNE_LUECKE, ['warum' => '', 'fragen' => []]),
        ], true)];
}

/** Anfrage 1: Präsentation über London. */
function schein_start_london(): array
{
    return ['hinweis' => '', 'hintergrund_satz' => 'Die Präsentation ist für Englisch.', 'eigener_text' => '', 'angabe' => 'die Angabe zum Referat', 'kind' => '',
        'aufgabe' => schein_frage('Was soll die KI für deine Präsentation liefern?', 'liefern', SCHEIN_ZIEL, [
            schein_aufgabe('Folien mit Stichpunkten und Sprechtext pro Folie', 'Erstell mir Folien mit Stichpunkten und einen Sprechtext pro Folie.', SCHEIN_OHNE_LUECKE, schein_redezeit()),
            schein_aufgabe('Nur die Folien mit Stichpunkten', 'Erstell mir Folien mit Stichpunkten', SCHEIN_OHNE_LUECKE,
                ['warum' => 'Dann weiß die KI, wie viele Folien passen.', 'fragen' => [schein_eck('anzahl', 'Wie viele Folien sollen es sein?', [['5', 'Folien'], ['5', 'Folien']])]]),
            schein_aufgabe('Nur einen Sprechtext, die Folien mache ich selbst', 'Schreib mir einen Sprechtext, die Folien mache ich selbst.', SCHEIN_OHNE_LUECKE, ['warum' => '', 'fragen' => []]),
        ], true)];
}

/**
 * AUFGABE bei einer eindeutigen Idee (Entscheidung fragen, Idee mit „vokabelkarten“): Frage leer, genau ein Vorschlag, den die Seite ohne Wahl nimmt;
 * ohne Lücke, mit einer Eckdaten-Frage zur Zahl der Karten.
 */
function schein_eindeutig(): array
{
    return schein_frage('', '', '', [[
        'knopf' => 'Vokabelkarten zum Stoff', 'satz' => 'Erstell mir Vokabelkarten zum Stoff.',
        'luecke' => ['frage' => '', 'betont' => '', 'warum' => '', 'beispiele' => []],
        'eckdaten' => ['warum' => 'Dann weiß die KI, wie viele Karten sie schreibt.', 'fragen' => [
            schein_eck('anzahl', 'Wie viele Vokabelkarten brauchst du?', [['10', 'Vokabelkarten'], ['20', 'Vokabelkarten'], ['30', 'Vokabelkarten']], 'antwort')]],
    ]], true);
}
