<?php
// Was die KI tun soll, gelesen aus der geprüften Anfrage: Deutung, Vorschläge einer Stufe oder Schluss.

declare(strict_types=1);

/**
 * Der Auftrag einer Anfrage mit KI: nachrichten, schema (Antwortformat), klasse, siegel, frist (Ende), dazu deuten (die Eingabe, nur bei
 * einer Deutung) und bau (die gewählten Teile, nur beim Schluss). Eine ungültige Anfrage endet hier.
 */
function auftrag_lesen(mixed $anfrage, array $einst, float $frist): array
{
    $deuten = is_array($anfrage) ? $anfrage['deuten'] ?? null : null;
    if ($deuten !== null) {
        return auftrag_deutung($deuten, $einst, $frist);
    }
    if (!is_array($anfrage) || !isset($anfrage['nachrichten']) || !is_array($anfrage['nachrichten'])) {
        fehler(400, 'format', 'Ungültige Anfrage.');
    }
    return auftrag_gespraech($anfrage, array_values($anfrage['nachrichten']), $einst, $frist);
}

/**
 * Eine freie Eingabe deuten (Entscheidung ablauf): kurze eigene KI-Anfrage ohne Verlauf und ohne Siegel. Sie liefert nur Nummern, Kennungen und
 * Wörter aus der Eingabe; deutung_pruefen() verwirft alles andere. Code, Zähler und Kosten wie bei jeder KI-Anfrage.
 */
function auftrag_deutung(mixed $deuten, array $einst, float $frist): array
{
    $problem = deuten_anfrage_pruefen($deuten);
    if ($problem !== null) {
        fehler(400, 'format', 'Ungültige Anfrage: ' . $problem);
    }
    if (($einst['deuten'] ?? true) === false) { // fehlt der Schalter (ältere einstellungen.php), ist sie an
        antworten(200, ['ok' => true, 'deutung' => null]); // ausgeschaltet: die Seite nimmt ihre Muster, nichts gezählt
    }
    $deuten['gewaehlt'] ??= [];
    return ['nachrichten' => [['role' => 'user', 'content' => deuten_eingabe($deuten)]], 'schema' => deuten_schema($deuten['schritt']),
        'klasse' => '', 'siegel' => [], // die Deutung braucht die Klasse nicht
        'frist' => min($frist, frist_ende(DEUTEN_ZEIT_S)), // die Seite wartet auf eine Deutung nur DEUTEN_ZEIT_S
        'deuten' => $deuten, 'bau' => null];
}

/**
 * Eine Stufe des Gesprächs. Fünf je Prompt (Entscheidungen ablauf, fragen): die Idee (1 Nachricht), die gewählte AUFGABE mit Stichwort (3
 * Nachrichten; mit „teil“ nur die Felder eines Teils, die Seite schickt beide Teile gleichzeitig, Entscheidung ablauf), die Antworten bis WOZU (5
 * Nachrichten: FORM), die gewählte FORM (7 Nachrichten: PASST WENN) und der Schluss (9 Nachrichten, die letzte trägt alle gewählten Teile
 * als JSON): Zuordnung (Entscheidung sieben-bausteine). Das Siegel deckt den Verlauf; welcher Teil von Anfrage 2 an Stelle 4 steht, ändert danach nichts.
 */
function auftrag_gespraech(array $anfrage, array $nachrichten, array $einst, float $frist): array
{
    $problem = nachrichten_pruefen($nachrichten);
    if ($problem !== null) {
        fehler(400, 'format', 'Ungültige Anfrage: ' . $problem);
    }
    // Die Klasse aus der Klassenwahl geht mit jeder Anfrage mit und ist Pflicht (Entscheidung klassenwahl-und-lehrplan); die KI sieht sie von Anfang an (ki_verlauf()).
    $klasse = $anfrage['klasse'] ?? null;
    if (!klasse_gueltig($klasse)) {
        fehler(400, 'format', 'Ungültige Anfrage: Klasse');
    }
    $teil = $anfrage['teil'] ?? '';
    if (!is_string($teil)) {
        fehler(400, 'format', 'Ungültige Anfrage: Teil');
    }
    // Hat die Person ihre AUFGABE selbst geschrieben, bringt der Teil „inhalte“ Lücke und Eckdaten dazu (Entscheidung ablauf)
    $fakten = $anfrage['fakten'] ?? false;
    if (!is_bool($fakten)) {
        fehler(400, 'format', 'Ungültige Anfrage: Fakten');
    }
    $schema = schema_fuer($nachrichten, $teil, $fakten);
    $siegel = siegel_pruefen($anfrage['siegel'] ?? [], $nachrichten, $klasse); // vor dem Bau: Ihn zu prüfen kostet Rechenzeit
    $bau = null;
    if (count($nachrichten) === BAU_NACHRICHTEN) {
        $bau = json_decode($nachrichten[BAU_NACHRICHTEN - 1]['content'], true);
        if (bau_pruefen($bau) !== null || $bau['klasse'] !== $klasse) {
            fehler(400, 'format', 'Ungültige Anfrage: Bau');
        }
        $schema = zuordnen_schema();
        $frist = frist_setzen($einst, 'ki_frist_schluss_s'); // eigene Frist: zwei Zuordnungen von je bis zu ZUORDNEN_ZEIT_S (Entscheidung ki-anbieter)
    }
    if ($schema === null) {
        fehler(400, 'format', 'Ungültige Anfrage: Anzahl');
    }
    return ['nachrichten' => $nachrichten, 'schema' => $schema, 'klasse' => $klasse,
        'siegel' => $siegel, 'frist' => $frist, 'deuten' => null, 'bau' => $bau];
}
