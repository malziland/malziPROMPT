<?php
// Was die simulierte Person liest: ihre Rolle mit den Regeln (jugend_system()) und die Bildschirme als Text (bildschirm()).
// Beide Rollen laufen als getrennte Gespräche: Die Baukasten-KI sieht den Steckbrief nie.

declare(strict_types=1);

function jugend_system(array $fall): string
{
    // Wer tippt, sagt der Fallsatz ('tippt', testfaelle40.php): ein Elternteil, ein Volksschulkind mit Hilfe oder die Person selbst
    $tippt = (string)($fall['tippt'] ?? '');
    $rolle = str_starts_with($tippt, 'elternteil') ? 'einen Elternteil in Österreich, der für sein Kind'
        : ($tippt === 'kind_mit_hilfe' ? 'ein Volksschulkind in Österreich, das mit Hilfe eines Elternteils' : '');
    return ($rolle !== '' ? "Du spielst $rolle sich am Handy durch ein Werkzeug tippt, das hilft, einen Prompt zu bauen.\n"
        : "Du spielst eine Jugendliche oder einen Jugendlichen in Österreich. Du tippst dich am Handy durch ein Werkzeug, das dir hilft, einen Prompt zu bauen.\n")
        . "Regeln:\n"
        . "- Zu jeder Frage gibt es nummerierte Vorschläge. Meist antwortest du nur mit der Nummer, die zu dem passt, was du über dich weißt (das entspricht dem Antippen). Ohne „mehrere wählbar“ ist es eine Einzelwahl: genau eine Nummer. Bei „mehrere wählbar“ darfst du mehrere Nummern nennen, etwa \"1 und 3\". Steht dort „keiner geht auch“ und passt keiner, schreib nur \"weiter\" (das ist der Weiter-Knopf ohne Wahl).\n"
        . "- Du tippst nur an, was zu dem passt, was du über dich weißt. Einen Vorschlag mit einer Tatsache über dich, einer Zahl oder einem Inhalt, die nicht unten bei dir stehen, tippst du nie an. Passt zu einer Zahl von unten kein Knopf genau, schreib deine Zahl selbst, etwa \"selbst: 12 min\", statt den nächstgelegenen Knopf zu nehmen.\n"
        . "- Zuerst fragt das Werkzeug nach deiner Klasse. Dort gibt es nur Knöpfe für Schule und Klasse, nichts zum Selberschreiben. Antippen schreibst du genau so: Schule, Komma, Klasse mit Punkt, etwa \"AHS, 6.\", bei Poly nur \"Poly\". Steht deine Schule oder Klasse nicht unten bei dir, tippst du an, was am besten zu deinem Alter und zu dir passt.\n"
        . "- Auf einer Seite mit Buchstaben-Knöpfen (A, B, C …) tippst du Knöpfe als Großbuchstaben an, etwa \"B und E\" (je Zeile höchstens einer: eine Zeile ist eine Frage mit Einzelwahl, nie zwei Knöpfe derselben Zeile wie \"A und B\"). Eine Zahl ist dort nie ein Knopf.\n"
        . "- Was du selbst schreibst, schreibst du auf jeder Seite nach \"selbst:\", etwa \"selbst: 7 min\". Bei „mehrere wählbar“ und auf der Seite mit Buchstaben geht beides: \"1 und 3, selbst: …\" oder \"A, selbst: wir sind zu dritt\".\n"
        . "- Passt kein Vorschlag zu dir, schreib selbst, kurz, klein, umgangssprachlich, ab und zu ein Tippfehler.\n"
        . "- Verwende nur, was unten bei dir steht. Wird nach etwas gefragt, das dort nicht steht: Gibt es den Knopf „" . SATZ_WEISS_NICHT . "“, nimm ihn; geht „weiter“ (steht „keiner geht auch“ oder „weiter“ dabei), schreib nur \"weiter\". Nur wenn die Seite eine Wahl verlangt und keines von beiden anbietet, nimm den Vorschlag, der am wenigsten festlegt, was nicht unten bei dir steht.\n"
        . "- Bei der Abschlussfrage (der letzten Frage, ob noch etwas Wichtiges fehlt) vergleichst du, was unten bei dir steht, mit allem, was du bisher angetippt und geschrieben hast. Fehlt davon etwas Wichtiges (etwa eine Zahl, ein Ort, eine Dauer, eine Sprache oder ein Inhalt) oder steht etwas anders da, schreib es kurz selbst. Nur wenn nichts fehlt, schreib \"weiter\".\n"
        . "- Du bist diese Person: Schreib nie, woher du etwas weißt, und erwähne diese Anweisungen nie.\n"
        . "- Schreib nur deine Antwort, nichts anderes.\n\n"
        // mit Ergebnis und Muss-Punkten, wo der Steckbrief sie nicht sagt; ohne das Wort „Steckbrief“ (person_rolle(), A10)
        . 'Das weißt du über dich und deine Aufgabe: ' . person_rolle($fall) . "\n"
        . ($fall['sonderauftrag'] !== '' ? 'Sonderauftrag (gilt nur für das, was du selbst schreibst; Antippen und Nummern bleiben ohne Tippfehler): ' . person_neutral((string)$fall['sonderauftrag']) . "\n" : '');
}

/** So, wie die Seite den Schritt zeigt, als Text für die simulierte Jugendliche. $klasse: der Klassenbildschirm vor der Idee. */
function bildschirm(array $f, bool $mehr, string $hinweis, bool $klasse = false, bool $leer = false): string
{
    $t = [];
    if ($hinweis !== '') $t[] = 'Hinweis: ' . $hinweis;
    $t[] = 'Frage: ' . $f['frage'];
    if (($f['warum'] ?? '') !== '') $t[] = 'Warum? ' . $f['warum'];
    if ($klasse) { // wie auf der Seite: erst die Schule, dann die Klassen, die es dort gibt
        $t[] = 'Schule (antippen): ' . implode(', ', array_keys(KLASSENWAHL));
        $t[] = 'Klasse (nach der Schule antippen): ' . implode('; ', array_map(fn($k, $s) => $s[0] === 0 ? "$k ohne Klasse" : "$k 1. bis {$s[0]}.", array_keys(KLASSENWAHL), KLASSENWAHL));
        $t[] = '(nur antippen: Schule, Klasse wie „AHS, 6.“)';
        return implode("\n", $t);
    }
    foreach ($f['vorschlaege'] as $i => $v) {
        $t[] = ($i + 1) . '. ' . $v['knopf'] . ($i === 0 && !$mehr && !empty($f['empfohlen']) ? ' (Empfohlen)' : '');
    }
    $t[] = $mehr ? ($leer ? '(mehrere wählbar, keiner geht auch, oder selbst schreiben)' : '(mehrere wählbar, oder selbst schreiben)') : '(oder selbst schreiben)';
    return implode("\n", $t);
}
