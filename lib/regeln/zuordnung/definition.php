<?php
// Zuordnung: Definition der Bausteine und Grenzen (Entscheidung sieben-bausteine).

declare(strict_types=1);

// Dritte Anfrage: Die KI bekommt alles Gesammelte je Schritt und schreibt jeden Inhalt in den Baustein seines Zwecks.
// Der Server prüft, was sich ohne Deutung prüfen lässt (zuordnung_maengel(): Zahlen, Verneinungen, Mengengrenzen, Aufbau;
// zuordnung_verschwunden(): spurlos verschwundene Kürzel und seltene Wörter), und fragt nur bei einem Befund ein zweites Mal
// (zuordnung_ablauf()). Er setzt alle festen Sätze selbst; prompt_bauen() gilt nur, wenn keine Zuordnung den Server besteht.
// Die frühere vierte Anfrage (KI-Prüfung der Konzepttreue) ist stillgelegt (Entscheidung sieben-bausteine).

/**
 * Definition der frei formulierten Bausteine, eine Quelle für die Zuordnung (ihr System-Prompt bekommt sie wörtlich über
 * baustein_definition()). Inhaltlich wie das Handbuch „Prompts in Bausteinen“ (Abschnitte 2.2 und 3).
 * Die ERKLAERUNG_*-Sätze sagen dasselbe für Jugendliche in der Du-Form und bleiben eigene, sichtbare Texte.
 * Logik wie im Handbuch: AUFGABE = Tätigkeit und Ergebnis mit Gegenstand; FORM = alles, wie das Ergebnis aussieht;
 * HINTERGRUND = Lage der Person und Stoff, der gelten soll. Was doppelt stehen darf, sagt BAUSTEIN_DOPPELT.
 */
const BAUSTEIN_DEFINITION = [
    'AUFGABE' => ['zweck' => 'Was die KI tun soll.',
        'hinein' => 'Ein Tätigkeitswort in Du-Form und das Ergebnis mit seinem Gegenstand oder Thema, etwa „Erklär mir die Nationalratswahl.“ oder „Erstell mir ein Quiz zur Ersten Republik.“',
        'nicht' => 'Alles, wie das Ergebnis aussehen soll (FORM), auch wenn es beim Schritt AUFGABE getippt wurde; der Grund und der Anlass, etwa „bis zur Schularbeit“ (WOZU); die Lage der Person und Listen von Stoff (HINTERGRUND); Prüfmerkmale (PASST WENN).'],
    'WOZU' => ['zweck' => 'Wofür die Person das Ergebnis braucht; daraus schließt die KI auf Schwierigkeit, Länge und Ton.',
        'hinein' => 'Anlass und Ziel in Ich-Form, etwa „Ich lerne damit für den Test.“',
        'nicht' => 'Gestaltung der Antwort (FORM), Lage und Vorwissen (HINTERGRUND), Aufträge an die KI (AUFGABE).'],
    'HINTERGRUND' => ['zweck' => 'Die Lage der Person und der Stoff, der gelten soll.',
        'hinein' => 'Lage in Ich-Form: Fach, Schule, was die Person kann, wo sie hängt, was schon da ist, Vorgaben, die nur die Arbeit messen, die sie ohne die Antwort selbst macht (die Wortzahl ihres Aufsatzes). Stoff: Themen, Fakten, Regeln und Wörter, die gelten sollen.',
        'nicht' => 'Wünsche an die KI (AUFGABE), der Grund (WOZU), Gestaltung der Antwort (FORM), was die Person selbst machen will und die KI ihr darum nicht abnehmen soll (FORM), Prüfmerkmale (PASST WENN).'],
    'FORM' => ['zweck' => 'Wie die Antwort der KI aussehen soll.',
        'hinein' => 'Länge, Anzahl, Aufbau und Teile (auch was jedes Stück der Antwort enthält), Reihenfolge, Sprache, Stil, Lösungen und Format (etwa eine Datei wie Word oder PDF), als Anweisung an die KI, nur so, wie die Person es genannt oder gewählt hat; dazu in ganzen Sätzen der Aufbau, der aus der Aufgabe folgt, ohne neue Zahlen, Grenzen, Bedingungen oder Inhalte. Auch was die Person selbst machen will und die KI ihr darum nicht abnehmen soll, als Grenze der Antwort.',
        'nicht' => 'der Grund (WOZU); die Lage der Person, Listen von Stoff und Vorgaben, die nur die Arbeit messen, die die Person ohne die Antwort selbst macht (HINTERGRUND); ein weiteres Ergebnis (AUFGABE).'],
    'PASST WENN' => ['zweck' => 'Woran die Person und die KI erkennen, dass die Antwort ihr hilft.',
        'hinein' => 'Merkmale, was die Antwort für das Ziel der Person inhaltlich leisten muss (Schwierigkeit, Anfangen, Nutzen, Richtigkeit), höchstens eines zur Gestalt, als Aussagen, die sich mit Ja oder Nein prüfen lassen.',
        'nicht' => 'Wünsche und Gründe ohne prüfbares Merkmal; bloß, welcher Stoff vorkommt (HINTERGRUND), und was FORM schon festlegt (FORM), außer die Person hat es selbst als Prüfpunkt getippt.'],
];
// Formal ist ein Prüfpunkt, der die Gestalt der Antwort prüft (wörtlich wie in prompts/system-prompt.txt, Anfrage 4, und prompts/zuordnen.txt)
const PASST_FORMAL = 'die Gestalt der Antwort prüft: Anzahl, Länge, Format oder wie jeder Teil aussieht';
const BAUSTEIN_DOPPELT = 'Doppelt stehen darf: das Thema als Gegenstand in AUFGABE und genauer als Stoff im HINTERGRUND; ein Merkmal als Anweisung in FORM und als Prüfpunkt in PASST WENN, '
    . 'aber nur als gewählter formaler Prüfpunkt und höchstens einer (formal ist ein Prüfpunkt, der ' . PASST_FORMAL . ').';
const BAUSTEIN_KEINER = 'In keinen Baustein gehören Gesprächsreste: Fragen an das Werkzeug oder an die KI, Erzählungen, Widerrufe („doch nicht …“) samt dem Widerrufenen, Unsicherheit als Antwort („weiß nicht“; was die Person beim Stoff nicht versteht, ist dagegen Lage im HINTERGRUND), Grüße, Füllwörter und Nummern von Vorschlägen.';

/** Die Definition als Text für die System-Prompts (Platzhalter {BAUSTEINE}). */
function baustein_definition(): string
{
    $aus = [];
    foreach (BAUSTEIN_DEFINITION as $name => $d) {
        $aus[] = "- $name: {$d['zweck']} Gehört hinein: {$d['hinein']} Gehört nicht hinein: {$d['nicht']}";
    }
    $aus[] = '- ' . BAUSTEIN_DOPPELT;
    $aus[] = '- ' . BAUSTEIN_KEINER;
    return implode("\n", $aus);
}

/** System-Prompt der Zuordnung mit der Definition an Stelle von {BAUSTEINE} und der Mindestzahl der Prüfpunkte an Stelle von {PASST_MIN}. */
function zuordnen_system(string $vorlage): string
{
    return str_replace(['{BAUSTEINE}', '{PASST_MIN}'], [baustein_definition(), (string)ZUORDNUNG_PASST_MIN], $vorlage);
}

// Der ganze Prompt ohne feste Sätze, ausformuliert (Entscheidung ablauf), dazu das Denken des Modells. Das Denken zählt mit: Haiku 5.5 brauchte
// bei Aufwand low bis 6.518 Token Denken und 7.375 Token insgesamt; mit 1.500 blieb nie Platz für den Prompt (Entscheidung ki-anbieter).
const ZUORDNEN_AUSGABE_TOKEN = 8000;
const ZUORDNEN_ZEIT_S = 30;          // eine Zuordnung, Zeitgrenze beim Anbieter (gemessen bis 29,4 s, Entscheidung ki-anbieter)
// Die Frist für den ganzen Schluss (bis zu zwei Zuordnungen) ist eine eigene Frist des Aufrufs: ki_frist_schluss_s in
// web/intern/einstellungen.vorlage.php, mindestens zwei Zuordnungen lang (Entscheidung ki-anbieter).
// Ausformulieren (Entscheidung ablauf): so viele Prüfpunkte schreibt die KI mindestens, wenn die Person beim Schritt PASST WENN nichts gewählt und
// nichts getippt hat, sonst ein Befund für den zweiten Versuch (zuordnung_passt_knapp()). Mit einem gewählten Punkt ist PASST WENN
// vollständig (Entscheidung eckdaten-und-form).
const ZUORDNUNG_PASST_MIN = 3;
// höchstens so viele Sätze Fachwissen der KI im HINTERGRUND (fachwissen_saetze(), Entscheidung klassenwahl-und-lehrplan)
const FACHWISSEN_SAETZE_MAX = 3;
