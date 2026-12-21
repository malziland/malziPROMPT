<?php
// Anfragen ohne KI, ohne Kosten und ohne Code: Prompt zusammensetzen und Zähler fertiger Prompts.

declare(strict_types=1);

/** Setzt den Prompt aus dem zusammen, was die Person gewählt oder geschrieben hat (Klasse Pflicht, bau_pruefen()). */
function bauen_beantworten(mixed $wahl): never
{
    if (bau_pruefen($wahl) !== null) {
        fehler(400, 'format', 'Ungültige Anfrage.');
    }
    antworten(200, ['ok' => true, 'prompt' => prompt_bauen($wahl)]);
}

/**
 * Zähler fertiger Prompts für das Kästchen auf der Startseite; zählt selbst nichts. Unter der Schwelle (zaehler_schwelle) verlässt die Zahl
 * den Server nie: Die Antwort sagt dann nur „nicht anzeigen“, die Seite zeigt den festen Satz. Ebenso, wenn die Datei unlesbar ist.
 */
function zaehler_beantworten(array $anfrage, array $einst): never
{
    if ($anfrage !== ['zaehler' => true]) {
        fehler(400, 'format', 'Ungültige Anfrage.');
    }
    $fertig = prompts_fertig_lesen();
    $schwelle = (int)($einst['zaehler_schwelle'] ?? einstellungen_vorlage()['zaehler_schwelle']);
    antworten(200, $fertig !== null && $fertig >= $schwelle ? ['ok' => true, 'anzeigen' => true, 'zahl' => $fertig] : ['ok' => true, 'anzeigen' => false]);
}

/** Beantwortet eine Anfrage, die keine KI braucht; sonst geht es mit auftrag_lesen() weiter. */
function ohne_ki_beantworten(mixed $anfrage, array $einst): void
{
    if (is_array($anfrage) && isset($anfrage['bauen'])) {
        bauen_beantworten($anfrage['bauen']);
    }
    if (is_array($anfrage) && array_key_exists('zaehler', $anfrage)) {
        zaehler_beantworten($anfrage, $einst);
    }
}
