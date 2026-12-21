<?php
// Feste Sätze des Servers und der Satz zur Ausgabe (Entscheidung eckdaten-und-form).

declare(strict_types=1);

// Die fixen Sätze stehen nur hier.
const FIXSATZ_EHRLICHKEIT = 'Wenn du dir bei etwas nicht sicher bist, sag es, statt zu raten. Bei Fakten sag dazu, woher du es hast.';
const FIXSATZ_ERST_FRAGEN = 'Wenn dir etwas Wichtiges fehlt, frag mich zuerst. Sonst leg los.';
// Prüfsatz am Ende von PASST WENN (Entscheidung wirkung-messen): Punkt für Punkt, auch gegen FORM, und an jedem einzelnen Teil. Nur „dagegen“ ließ die Ziel-KIs Punkte
// mit „jede“ nur teilweise erfüllen und Vorgaben aus FORM
// auslassen. Auch gegen die Angaben im HINTERGRUND (Entscheidung fragen): Was nur in „Halte dich an diese Angaben:“ stand, ließen die
// Ziel-KIs oft weg.
const FIXSATZ_PRUEFEN = 'Prüf deine Antwort vor dem Abschicken Punkt für Punkt dagegen, auch gegen die FORM und die Angaben im HINTERGRUND, an jedem einzelnen Teil, und ergänze, was fehlt.';
// Der frühere Prüfsatz: steht in älteren gespeicherten Prompts und Aufzeichnungen und gilt dort weiter als fester Satz
const FIXSATZ_PRUEFEN_FRUEHER = 'Prüf deine Antwort vor dem Abschicken Punkt für Punkt dagegen, auch gegen die FORM, an jedem einzelnen Teil, und ergänze, was fehlt.';
const PRUEFSAETZE = [FIXSATZ_PRUEFEN, FIXSATZ_PRUEFEN_FRUEHER];
const FIXSATZ_VORBILD = 'Übernimm den Aufbau, nicht den Inhalt.';
const SATZ_ANHANG = 'Im Anhang ist ein Blatt, das mir gefällt.';
// Pflicht-Stichwort (Entscheidung ablauf): die Antwort steht in der zusammengesetzten Fassung hinter der AUFGABE; bei „Weiß ich noch nicht“
// fragt die Antwort-KI nach dem fixen Satz in ERST FRAGEN selbst, wenn ihr das Wichtige fehlt (Entscheidung sieben-bausteine)
const SATZ_STICHWORT = 'Gemeint ist: {stichwort}.';
// Frühere Sätze für offene Fragen in ERST FRAGEN (abgelöst: ERST FRAGEN ist der fixe Satz, Entscheidung sieben-bausteine). Sie stehen
// nur noch hier, damit die Getippt-Prüfung ihre Wörter in älteren gespeicherten Prompts nicht als Beleg zählt (getippt_fehlende()).
const SATZ_ERST_FRAGEN_RUECK = 'Frag mich zuerst: {fragen}';
const SATZ_ERST_FRAGEN_VORSCHLAG = 'Schlag mir zu „{frage}“ zwei passende Möglichkeiten vor und lass mich wählen.';
const SATZ_ERST_FRAGEN_SELBST = 'Leg selbst passend fest: {fragen} Sag mir dazu, was du gewählt hast.';
const SATZ_ERST_FRAGEN_SCHLUSS = 'Wenn dir danach noch etwas Wichtiges fehlt, frag auch das. Dann leg los.';
// Frage nach dem Stoff, wenn die Person den Inhalte-Schritt gesehen und leer gelassen hat (Entscheidung fragen)
const FRAGE_INHALTE_OFFEN = 'Was genau kommt dran?';
// Schritte, deren Frage die Person gesehen und leer gelassen hat (Feld offen im Bau); ein entfallener Schritt ist beantwortet (G1)
const BAU_OFFEN = ['inhalte'];
// Knopf beim Pflicht-Stichwort (Entscheidung ablauf): die Antwort bleibt leer; ERST FRAGEN bleibt der feste Satz (Entscheidung sieben-bausteine)
const SATZ_WEISS_NICHT = 'Weiß ich noch nicht';
// Kästchen über den Kacheln im Fußbereich (Zähler fertiger Prompts, web/api.php, Anfrage „zaehler“). Bis zur Schwelle
// (zaehler_schwelle in den Einstellungen) und wenn die Abfrage scheitert gilt der feste Satz; seine erste Zahl steht in der Plakette.
// Ab der Schwelle der Satz mit der echten Zahl ({zahl}, deutsch gegliedert), sie steht in der Plakette.
const ZAEHLER_SATZ_FEST = 'Bereits 500+ geprüfte Prompts';
const ZAEHLER_SATZ_ZAHL = '{zahl} Prompts schon gebaut';
const SATZ_ANGABEN = 'Halte dich an diese Angaben:'; // vor den gewählten Inhalten im HINTERGRUND
// Nach dem, was die Person nicht weiß (Feld offen der Zuordnung), einmal im HINTERGRUND (Entscheidung wirkung-messen): Die Ziel-KIs übergingen einen bloßen
// Satz „Ich weiß nicht, ob …“ oder nahmen ihn als sicher.
const SATZ_OFFEN = 'Geh auf das, was ich nicht weiß, trotzdem kurz ein und sag dazu, was davon unsicher ist.';
// Nach dem, was der Prompt verwendet, ohne dass sein Inhalt dasteht (Feld fehlt der Zuordnung), einmal im HINTERGRUND (Entscheidung
// wirkung-messen, „Verweise ohne Inhalt“): Die Ziel-KIs rieten, erfanden ohne Kennzeichnung oder fragten nach.
const SATZ_FEHLT = 'Nimm für das, was hier fehlt, eine übliche Annahme und sag dazu, was du angenommen hast.';
// Eigenes Material ohne genannte Arbeit (eigener_text leer): Die KI erfährt immer, dass das Material unten steht
const SATZ_MATERIAL = 'Meine Arbeit füge ich unter diesem Prompt ein.';
// Angabe der Schule (Entscheidung klassenwahl-und-lehrplan): In der Frage nach dem Blatt (Schritt beispiel) tippt die Person „Ja, <angabe>“ an (beispiel 'angabe');
// dann setzt der Server diese Sätze in HINTERGRUND, mit dem Namen aus dem Feld angabe der ersten Anfrage oder ANGABE_ALLGEMEIN
// Wie die Person das Ergebnis bekommen will (Entscheidung eckdaten-und-form): Kennung => [Knopf auf der FORM-Seite, fester Satz am Ende von FORM]. Vorgewählt ist
// 'text'; dann kein Satz, denn jede KI antwortet ohnehin als Text. Jeder Datei-Satz hat einen Ausweg, weil nicht jede KI Dateien erstellt.
const AUSGABE_FRAGE = 'Wie willst du es bekommen?';
const AUSGABE = [
    'text' => ['Als Text im Chat', ''],
    'pdf' => ['Als PDF zum Ausdrucken', 'Gestalte das Ergebnis als Blatt zum Ausdrucken und gib es mir als PDF-Datei. Kannst du keine Datei erstellen, gib mir den Text so, dass ich ihn in Word oder Google Docs einfügen und als PDF speichern kann.'],
    'word' => ['Als Word-Datei', 'Gib mir das Ergebnis als Word-Datei. Kannst du keine Datei erstellen, gib mir den Text so, dass ich ihn in Word einfügen kann.'],
    'html' => ['Als Webseite (HTML)', 'Gib mir das Ergebnis als vollständige HTML-Datei in einem Codeblock, die ich speichern und im Browser öffnen kann.'],
];

/** Der feste Satz zur gewählten Ausgabe (Entscheidung eckdaten-und-form), leer bei Text im Chat oder ohne Wahl. */
function ausgabe_satz(array $w): string
{
    $a = $w['ausgabe'] ?? '';
    return is_string($a) && isset(AUSGABE[$a]) ? AUSGABE[$a][1] : '';
}

/** Setzt den Satz zur Ausgabe ans Ende von FORM, nach allen Prüfungen, damit ihn kein Schritt umschreibt (Entscheidung eckdaten-und-form). */
function ausgabe_einsetzen(string $prompt, array $w): string
{
    $s = ausgabe_satz($w);
    if ($s === '' || str_contains($prompt, $s)) {
        return $prompt;
    }
    $neu = muster_replace('/^(FORM: .*?)(?=\n\n|\z)/msu', '$1 ' . str_replace(['\\', '$'], ['\\\\', '\\$'], $s), $prompt, 1);
    return is_string($neu) && $neu !== $prompt ? $neu : $prompt;
}
