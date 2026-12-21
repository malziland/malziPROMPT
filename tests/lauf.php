<?php
// Testlauf: Baukasten-KI (System-Prompt) gegen eine simulierte Jugendliche, im Ablauf der Seite. Dieser Einstieg liest die Einstellungen,
// spielt jeden gewählten Fall und fasst zusammen; die Teile liegen in tests/messlauf/ (Ablauf eines Falls: fallspiel.php).
// Eigene Eingaben behandelt tests/eingabe.php genau wie die Seite. Beide Rollen laufen als getrennte Gespräche: Die Baukasten-KI sieht den
// Steckbrief nie.
// Aufruf:  PB_ANBIETER=mistral php tests/lauf.php     alle Fälle, echte KI (kostet Geld)
//          PB_ANBIETER=mistral php tests/lauf.php 2   nur Fall 2
//          PB_ANBIETER=claude php tests/lauf.php 2    Baukasten-KI ist Claude (kostet Geld; die simulierte Person bleibt Mistral):
//                                                     Modell und Aufwand aus web/intern/einstellungen.vorlage.php ('claude_modell',
//                                                     'claude_aufwand'), für Messungen überschreibbar mit PB_CLAUDE_MODELL und PB_AUFWAND
//          PB_TROCKEN=1 php tests/lauf.php                              ohne Schlüssel und Kosten: Schein-KI, Jugendliche tippt 1
//                                                                        (Abschlussfrage: fester Text, damit das Feld im Bau steht)
//          PB_ERGEBNISSE=/pfad …                                         Ergebnisse dort statt unter tests/ergebnisse/
//          PB_WIEDERGABE=tests/ergebnisse/<Ordner> …                     die Person antwortet wie in jenem Lauf (tests/wiedergabe.php):
//                                                                        je Schritt dieselbe Wahl, nur auf unverändertem Bildschirm;
//                                                                        geänderte Bildschirme und Schritte ohne alte Antwort frisch
//                                                                        simuliert (im trockenen Lauf: 1)
//          PB_KI_WIEDERGABE=<Messlauf oder Ergebnisordner> …             ohne Schlüssel und Kosten: Antworten der Baukasten-KI, ihrer
//                                                                        Nachfragen, der Deutungen und der Zuordnung aus jenem Lauf in
//                                                                        der aufgezeichneten Reihenfolge (tests/ki_wiedergabe.php); die
//                                                                        Person antwortet wie dort (PB_WIEDERGABE gleicher Ordner), nie
//                                                                        frisch simuliert. Fragt der Server anders als aufgezeichnet,
//                                                                        ist der Fall „nicht abspielbar“ (Entscheidung wirkung-messen)
//          PB_KI_ECHT=zuordnung PB_ANBIETER=claude PB_KI_WIEDERGABE=… … Probe „eine KI fragt, eine andere schreibt“: alles wie in der
//                                                                        Aufzeichnung, nur die Zuordnung (der fertige Prompt und ihr
//                                                                        zweiter Versuch) geht echt an Claude PB_CLAUDE_MODELL (kostet
//                                                                        Geld); mit PB_KI_ECHT_PROBE=1 ohne Schlüssel und ohne Senden:
//                                                                        jede Zuordnung meldet nur „ginge echt an …“ (Trockenprüfung)

declare(strict_types=1);
require __DIR__ . '/../lib/laden.php';
// Lehrplan wie auf der Seite (Entscheidung klassenwahl-und-lehrplan): Im Paket liegt laden.php in intern/ neben den lehrplan_*.json (ki_verlauf(), Vorgabe LEHRPLAN_ORT)
const LEHRPLAN_ORDNER = __DIR__ . '/../dist/malziprompt-test/intern';
require __DIR__ . '/eingabe.php';
require __DIR__ . '/hilfen/seite.php';
require __DIR__ . '/wiedergabe.php';
require __DIR__ . '/ki_wiedergabe.php';
require __DIR__ . '/person_wissen.php'; // die Person kennt alles, wogegen bewertet wird (person_steckbrief())
foreach (['ki_weiche', 'einstellungen', 'fallstand', 'wiedergaben', 'person_texte', 'person', 'anfragetexte', 'baukasten_ki', 'deutung', 'anfragen',
    'schrittfolge', 'klassenwahl', 'eckdaten', 'einzelwahl', 'vorschlagsschritt', 'abschlussfrage', 'bau', 'zuordnung', 'fallspiel', 'ergebnis',
    'zusammenfassung'] as $teil) {
    require __DIR__ . "/messlauf/$teil.php";
}

$lauf = new LaufEinstellungen(dirname(__DIR__), $argv);
$gesamt = [];
foreach ($lauf->nummern as $nr) {
    $spiel = new Fallspiel($lauf, $nr);
    $spiel->spielen();
    $gesamt[] = ergebnis_ablegen($lauf, $spiel);
}
zusammenfassung_zeigen($lauf, $gesamt);
