<?php
// Lädt den Server-Code in fester Reihenfolge; die einzige Stelle mit Ladelisten (Entscheidung aufbau). Eine Konstante muss vor der Datei stehen, die
// sie beim Laden braucht; Funktionen dürfen einander überall aufrufen. Jede Datei unter lib/ steht genau einmal hier, das prüft
// werkzeuge/riegel/pruefen.py. Wer diese Datei einbindet, bekommt Regelbuch und KI-Anbindung; den Server lädt nur web/api.php dazu
// (laden(SERVERLISTE)), die Schein-KI nur, wer sie braucht (laden(SCHEINLISTE)). Im Paket liegt alles in intern/.
//
// Ablauf (Entscheidung ablauf, „Fakten zuerst, Werte nach Aufgabe, keine Frage zweimal“; Entscheidung fragen: „eine Anfrage startet,
// sobald die Eingaben feststehen, die ihr Ergebnis verändern“): Die KI macht nur Vorschläge, in vier Anfragen je Prompt. Den Prompt setzt
// prompt_bauen() aus dem zusammen, was die Person angetippt oder selbst geschrieben hat; am Schluss ordnet die KI alles den Bausteinen
// zu (Entscheidung sieben-bausteine).
//   Anfrage 1 (Idee)                  -> AUFGABE-Vorschläge, je Vorschlag die Lücke (Pflicht-Stichwort) und die Eckdaten-Fragen mit
//                                        Werten als Zahl und Einheit (start_schema); der Server prüft die Werte (eckdaten_seite())
//   Anfrage 2 („Gewählt: AUFGABE …“)  -> nach dem Stichwort, im Hintergrund, als zwei gleichzeitige Teile mit demselben Verlauf:
//                                        „inhalte“ (6 bis 8 Begriffe) und „lage“ (Hinweis, was die KI über die Person wissen soll, WOZU; Entscheidung fragen)
//   Anfrage 3 („Gewählt: ECKDATEN …“) -> nach WOZU (oder dem Schritt davor, wenn WOZU entfällt), sichtbar: FORM (form_schema)
//   Anfrage 4 („Gewählt: FORM …“)     -> nach der FORM-Wahl, sichtbar: PASST WENN zur gewählten FORM (passt_schema)
// Jede Anfrage kennt alle bisherigen Antworten; eine Frage, deren Inhalt schon beantwortet ist, liefert die KI leer (FRAGE_DARF_LEER),
// die Seite überspringt sie. Die Klasse wählt die Person vor der Idee aus festen Knöpfen (KLASSENWAHL, Pflicht, Entscheidung klassenwahl-und-lehrplan); die KI
// bekommt sie mit der ersten Nachricht (ki_verlauf()) und schlägt keine vor.

declare(strict_types=1);

// Ordner mit den lehrplan_<schule>.json: im Paket intern/, dort liegt diese Datei daneben. In lib/ liegen keine (dann ohne Lehrplan).
const LEHRPLAN_ORT = __DIR__;

const LADELISTE = [
    'regeln/text/muster.php',
    'regeln/gemeinsam/grundwerte.php',
    'regeln/formate/ergebnisart.php',
    'regeln/formate/anfragen.php',
    'regeln/formate/antwortformate.php',
    'regeln/antworten/pruefen.php',
    'regeln/antworten/maengel.php',
    'regeln/antworten/inhalte.php',
    'regeln/antworten/zahlen.php',
    'regeln/material/anhang.php',
    'regeln/antworten/absichern.php',
    'regeln/antworten/nachfrage.php',
    'regeln/saetze/feste_saetze.php',
    'regeln/saetze/angaben.php',
    'regeln/material/erkennen.php',
    'regeln/erst_fragen/wunsch.php',
    'regeln/erst_fragen/offen.php',
    'regeln/eckdaten/arten.php',
    'regeln/eckdaten/werte.php',
    'regeln/eckdaten/seite.php',
    'regeln/eckdaten/einsetzen.php',
    'regeln/eckdaten/widerspruch.php',
    'regeln/eckdaten/ersetzt.php',
    'regeln/klassenwahl/klassen.php',
    'regeln/lehrplan/auszug.php',
    'regeln/bausteine/prompt.php',
    'regeln/bausteine/konzept_muster.php',
    'regeln/bausteine/konzept.php',
    'regeln/feinschliff/woerter.php',
    'regeln/feinschliff/bau.php',
    'regeln/feinschliff/maengel_woerter.php',
    'regeln/feinschliff/maengel.php',
    'regeln/feinschliff/ablauf.php',
    'regeln/zuordnung/definition.php',
    'regeln/angetippt/passt_wenn.php',
    'regeln/angetippt/passt_doppelt.php',
    'regeln/zuordnung/anfrage.php',
    'regeln/text/saetze.php',
    'regeln/text/grenzen.php',
    'regeln/text/zahlen.php',
    'regeln/zuordnung/grenzen.php',
    'regeln/zuordnung/glaetten.php',
    'regeln/zuordnung/fassung.php',
    'regeln/zuordnung/maengel_zahlen.php',
    'regeln/zuordnung/maengel_grenzen.php',
    'regeln/zuordnung/maengel.php',
    'regeln/zuordnung/sprache.php',
    'regeln/zuordnung/verschwunden.php',
    'regeln/getipptes/angaben.php',
    'regeln/getipptes/woerter.php',
    'regeln/getipptes/teilsaetze.php',
    'regeln/getipptes/fehlt.php',
    'regeln/zuordnung/form.php',
    'regeln/zuordnung/doppelt.php',
    'regeln/zuordnung/handwerk.php',
    'regeln/zuordnung/ablauf.php',
    'regeln/zuordnung/reparieren.php',
    'regeln/zuordnung/proben.php',
    'regeln/zuordnung/widerspruch.php',
    'regeln/deutung/woerter.php',
    'regeln/deutung/belegt.php',
    'regeln/deutung/ergaenzen.php',
    'regeln/deutung/anfrage.php',
    'regeln/deutung/zahlen.php',
    'regeln/deutung/pruefen.php',
    'regeln/deutung/zeichen.php',
    'ki/frage.php',
    'ki/claude.php',
    'ki/mistral.php',
];

const SERVERLISTE = [
    'server/fehler.php',
    'server/vorgaben.php',
    'server/zaehler.php',
    'server/siegel.php',
    'server/anfrage.php',
    'server/zugang.php',
    'server/ohne_ki.php',
    'server/auftrag.php',
    'server/kosten.php',
    'server/ki_aufruf.php',
    'server/deutung.php',
    'server/schluss.php',
    'server/auswerten.php',
    'server/vorschlaege.php',
];

// Nur im Testpaket, nie im Upload-Paket
const SCHEINLISTE = [
    'ki/schein_start.php',
    'ki/schein_ki.php',
];

/** Bindet die Dateien einer Liste ein. Eine Funktion, damit die Schleife keine Variable der Datei überschreibt, die diese hier einbindet. */
function laden(array $liste): void
{
    foreach ($liste as $datei) {
        require_once __DIR__ . '/' . $datei;
    }
}

laden(LADELISTE);
