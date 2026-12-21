# Ablauf: Die KI fragt und schlägt vor, die Seite baut den Prompt

## Kontext

Lässt man eine KI das Gespräch frei führen und am Ende den Prompt schreiben, braucht sie viele Anfragen, die Wartezeit wird lang, und der fertige Prompt enthält Dinge, die niemand gewählt hat, oder vergisst Gewähltes. Jugendliche brechen ab, wenn sie lange warten. Ein fehlerhafter Prompt schadet dem Vertrauen in das Werkzeug mehr als ein fehlender Vorschlag.

## Entscheidung

- **Die KI macht nur Vorschläge, in vier Anfragen je Prompt.** Anfrage 1 nach der Idee bringt AUFGABE mit Stichwort-Lücke und Eckdaten-Fragen; Anfrage 2 in zwei gleichzeitigen Teilen die Inhalte und die Frage zur Person mit WOZU; Anfrage 3 Umfang und FORM; Anfrage 4 PASST WENN. Jede Anfrage kennt alle bisherigen Antworten.
- **Jede Anfrage startet, sobald die Eingaben feststehen, die ihr Ergebnis verändern**, und läuft im Hintergrund, während die Person noch an früheren Schritten ist. Fakten (Stichwort, Eckdaten) kommen vor den Werten, die von ihnen abhängen.
- **Jeder Bildschirm ist gleich aufgebaut:** Frage, kurze Begründung, Vorschläge zum Antippen, Schreibfeld für Eigenes. Ein Vorschlag hat einen kurzen Knopftext und einen ganzen Satz für den Prompt.
- **Am Schluss ordnet die KI alles den Bausteinen zu und formuliert es aus**, in einer Anfrage (Zuordnung). Der Server prüft das Ergebnis, streicht höchstens ganze beanstandete Sätze, fragt höchstens einmal nach und wählt die bessere Fassung. Er schreibt keinen Satz der KI um.
- **Es gibt immer einen Prompt.** Die Zuordnung gilt auch mit hartem Mangel, samt Befund. Nur wenn keine Antwort alle Bausteine hat (Fehler, Ablehnung, abgeschnitten, Zeit um), setzt der Server den Prompt ohne KI aus dem Gewählten zusammen (`prompt_bauen()`).
- **Freie Eingaben deutet die KI, der Server prüft die Deutung.** Was die Seite nicht eindeutig lesen kann („2, aber kürzer“), geht an eine kleine Deutungs-Anfrage. Der Server nimmt nur an, was in der Eingabe steht, und ergänzt, was die KI wegließ. Fällt die Deutung aus, gilt eine Deutung allein aus der Eingabe; ein Fehler der Deutung ist nie ein Fehler für die Person.
- **Ein Neuversuch nach unbrauchbarer Antwort.** Liefert die KI bei Anfrage 1 bis 4 eine Antwort, die der Server nicht brauchen kann, fragt er genau einmal mit derselben Anfrage neu, wenn Zeit und Reserve reichen. Erst danach sieht die Person eine Meldung.
- **Seite und Ablauf-Simulator gehen denselben Weg.** [`tests/lauf.php`](../../tests/lauf.php) spielt das Gespräch einer simulierten Person mit denselben Anfragen, Regeln und Auslassungen wie die Seite.

## Folgen

- Im Prompt steht nur, was gewählt oder geschrieben wurde, dazu feste Sätze und das Fachwissen der Zuordnung (Entscheidung [Klassenwahl und Lehrplan](klassenwahl-und-lehrplan.md)).
- Die Wartezeit liegt meist in den Anfragen, die im Hintergrund laufen; sichtbar wartet man vor allem auf die erste Anfrage, auf FORM, PASST WENN und den Schluss.
- Ein Aufruf kann mit Nachfrage und Neuversuch bis zu vier KI-Anfragen auslösen, jede vorher reserviert und in der Frist.
- Wer einen Schritt dazubaut, muss ihn in Seite, Server und Ablauf-Simulator gleich bauen.

## Verworfene Wege

- **Freies Gespräch, die KI schreibt den Prompt:** viele Anfragen, lange Wartezeit, nicht Gewähltes im Prompt.
- **Eine eigene Anfrage nur für die AUFGABE:** nicht schneller, fast doppelt so teuer.
- **Ein eigener KI-Aufruf zum Ausformulieren nach der Zuordnung:** eine Anfrage und Wartezeit mehr, und der Server müsste zwei Fassungen gegeneinander prüfen.
- **Zerlegen statt Ausformulieren:** Den Prompt am Server aus den Stücken der Eingabe zusammenzusetzen ergab Bruchstücke, Tippfehler im Prompt und verschluckte Inhalte. Dieser Weg ist nicht Teil des ausgelieferten Pakets.
- **Nacharbeit des Servers an Sätzen der KI** (Verneinung streichen, Eingabe anhängen): jede wäre eine Sonderregel neben den Prüfungen; der Server streicht nur ganze Sätze oder fragt nach.
- **Ein dritter Versuch nach unbrauchbarer Antwort:** würde die Frist sprengen.

## Wo im Code geprüft

- Anfragen und Formate: `schema_fuer()`, `aufgabe_fest()`, `umfang_entfaellt()` in [`lib/regeln/formate/anfragen.php`](../../lib/regeln/formate/anfragen.php); Ablauf der Seite in [`web/seite/programm/anfragen.js`](../../web/seite/programm/anfragen.js) und [`web/seite/programm/schrittfolge.js`](../../web/seite/programm/schrittfolge.js).
- Vorschläge, Nachfrage und Neuversuch: `vorschlaege_fragen()`, `vorschlaege_neuversuch()` in [`lib/server/vorschlaege.php`](../../lib/server/vorschlaege.php); `antwort_auswerten()` in [`lib/server/auswerten.php`](../../lib/server/auswerten.php); `antwort_waehlen()`, `vorschlaege_fehlen()` in [`lib/regeln/antworten/nachfrage.php`](../../lib/regeln/antworten/nachfrage.php).
- Schluss: `schluss_beantworten()` in [`lib/server/schluss.php`](../../lib/server/schluss.php); `zuordnung_ablauf()`, `zuordnung_fassung_wahl()` in [`lib/regeln/zuordnung/ablauf.php`](../../lib/regeln/zuordnung/ablauf.php); `prompt_bauen()` in [`lib/regeln/bausteine/prompt.php`](../../lib/regeln/bausteine/prompt.php).
- Deutung: `deutung_beantworten()` in [`lib/server/deutung.php`](../../lib/server/deutung.php); `deutung_pruefen()` in [`lib/regeln/text/muster.php`](../../lib/regeln/text/muster.php); `deutung_ersatz()` in [`lib/regeln/deutung/anfrage.php`](../../lib/regeln/deutung/anfrage.php).
- Tests: [`tests/server/01_anfragen_und_gespraech.php`](../../tests/server/01_anfragen_und_gespraech.php), [`07_ganzer_durchlauf.php`](../../tests/server/07_ganzer_durchlauf.php), [`08_deutung.php`](../../tests/server/08_deutung.php), [`15_zuordnung_ablauf.php`](../../tests/server/15_zuordnung_ablauf.php), [`22_gleichzeitige_anfragen.php`](../../tests/server/22_gleichzeitige_anfragen.php); Ablauf der Seite in [`tests/seite/ablauf.mjs`](../../tests/seite/ablauf.mjs) und [`tests/browser/`](../../tests/browser/).
