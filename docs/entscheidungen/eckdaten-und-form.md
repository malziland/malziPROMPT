# Eckdaten und FORM: genaue Werte, Umfang, Art der Ausgabe

## Kontext

Viele Aufgaben hängen an Zahlen und Terminen: wie lange ein Referat dauert, wie viele Übungsaufgaben, bis wann etwas fertig sein muss, wie viel Geld zur Verfügung steht. Fehlt eine solche Angabe, rät die Antwort-KI. Spannen („3 bis 5 Minuten“) als Knöpfe lassen offen, was gilt. Eine Zahl, die an zwei Stellen im Prompt verschieden steht, verwirrt jede KI. Und nicht jede KI kann Dateien erzeugen; wer ein PDF oder ein Word-Dokument braucht, muss das sagen können.

## Entscheidung

- **Eine eigene Eckdaten-Seite nach der AUFGABE.** Anfrage 1 liefert zu jedem AUFGABE-Vorschlag die passenden Eckdaten-Fragen mit Werten zum Antippen. Die Seite kostet keine eigene Anfrage. Sie entfällt nie: Ohne brauchbare Frage der KI steht eine feste offene Frage nach Zahlen und Terminen da, und neben gezielten Fragen steht immer die offene nach weiteren Zahlen und Terminen.
- **Ein Eckdatum ist Frage, Sache und Wert.** Sein Bezug (Antwort, eigenes Material, Lage) bestimmt den Baustein und den festen Satz: Länge und Anzahl des Ergebnisses kommen an den Anfang von FORM, Frist, Zeitraum, Budget und Ähnliches in den HINTERGRUND.
- **Genaue Werte statt Spannen**, mit Ausweg-Knöpfen wie „Weiß ich noch nicht“ statt Spannen als Knöpfe. Je Art höchstens eine Frage; eine Einheit gilt in jeder Schreibweise.
- **Ein fester Satz passt für jede Zahl** und trägt keine Grenze („höchstens“, „etwa“); eine Grenze steht nur, wo die Person sie nennt.
- **Jeder Wert steht genau einmal im Prompt.** Der Server setzt den festen Satz nur, wenn die Zuordnung den Wert nicht schon geschrieben hat.
- **Die spätere eigene Angabe gilt.** Nennt die Person später dieselbe Sache mit einer anderen Zahl, gilt die neue. Nennt ein Satz der KI zu dieser Sache eine Zahl, die die Person nie genannt hat, tauscht der Server nur diese Zahl (Zahltausch). Das ist eine der zwei Ausnahmen vom Grundsatz, dass der Server keinen Satz der KI umschreibt (die andere steht in Entscheidung [PASST WENN](passt-wenn.md)). Im Zweifel bleibt der Satz, und der Widerspruch ist Befund.
- **Umfang einmal.** Die FORM-Seite fragt den Umfang nur, wenn die Eckdaten ihn nicht schon gefragt haben, die Menge nicht aus der Art folgt (Mail, Rückmeldung) und kein fester Zeitraum eines Plans ihn festlegt.
- **Bei Übungsstoff aus einzelnen Teilen** (Buchstaben, Vokabeln) fragt die Frage zur Person nach dem Stand, nach den Teilen selbst.
- **Art der Ausgabe auf der FORM-Seite:** Text im Chat (vorgewählt), PDF, Word oder Webseite. Der Satz dazu kommt als fester Satz zuletzt in FORM, mit Ausweg für KIs ohne Dateien. Text im Chat setzt keinen Satz.

## Folgen

- Zahlen der Person stehen verlässlich und nur einmal im Prompt.
- Die Seite hat einen Schritt mehr, der dafür ohne Wartezeit auskommt.
- Ein Wert ohne Zahl (wer präsentiert, Abgabe) setzt der Server immer selbst.

## Verworfene Wege

- **Eckdaten als eine Zeile mit Knöpfen in der FORM-Frage:** zu spät; FORM kennt die Zahlen dann erst beim Antippen.
- **Feste Spannen je Art:** passen nicht zu Aufgabe und Schulstufe.
- **Getippte Eckdaten am Server deuten:** bräuchte Wortregeln. Der Server erkennt nur Zahl und Einheit passend zu einer gestellten Frage; alles andere formuliert die Zuordnung aus.
- **Einheitenliste für Gezähltes erweitern:** eine Wortliste. Die KI nennt das Gezählte, der Server prüft nur, ob es in der Frage steht.
- **Den Empfänger eines Textes als Eckdatum:** lässt sich nicht als feste Knöpfe anbieten.
- **Zwei Werte je Art auf der Seite:** würde Seite, Siegel und den festen Satz ändern; ein Wert je Möglichkeit gehört in die Frage zur Person.

## Wo im Code geprüft

- Seite und Werte: `eckdaten_seite()` in [`lib/regeln/eckdaten/seite.php`](../../lib/regeln/eckdaten/seite.php); Arten, Bezug und feste Fragen (`ECKDATEN_FRAGE_WEITERE`) in [`lib/regeln/eckdaten/arten.php`](../../lib/regeln/eckdaten/arten.php); Werte in [`lib/regeln/eckdaten/werte.php`](../../lib/regeln/eckdaten/werte.php).
- Einsetzen und einmal: `eckdaten_einsetzen()` in [`lib/regeln/eckdaten/einsetzen.php`](../../lib/regeln/eckdaten/einsetzen.php).
- Spätere Angabe und Zahltausch: `eckdaten_ersetzt()`, `eckdaten_zahlen_tauschen()`, `eckdaten_eigen_rest()` in [`lib/regeln/eckdaten/ersetzt.php`](../../lib/regeln/eckdaten/ersetzt.php); Widerspruch in [`lib/regeln/eckdaten/widerspruch.php`](../../lib/regeln/eckdaten/widerspruch.php).
- Ausgabe: `AUSGABE`, `ausgabe_einsetzen()` in [`lib/regeln/saetze/feste_saetze.php`](../../lib/regeln/saetze/feste_saetze.php).
- Seite: [`web/seite/programm/eckdaten.js`](../../web/seite/programm/eckdaten.js); Browser-Test [`tests/browser/eckdaten.mjs`](../../tests/browser/eckdaten.mjs).
- Tests: [`tests/server/26_eckdaten.php`](../../tests/server/26_eckdaten.php), [`27_eckdaten_seite.php`](../../tests/server/27_eckdaten_seite.php), [`40_zahltausch.php`](../../tests/server/40_zahltausch.php), [`24_handwerk_und_eckdaten.php`](../../tests/server/24_handwerk_und_eckdaten.php).
