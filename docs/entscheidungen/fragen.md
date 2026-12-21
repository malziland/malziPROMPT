# Fragen nur mit Wirkung, keine doppelten, Vorschläge zum Antippen

## Kontext

Jede Frage kostet Zeit und Geduld. Jugendliche brechen ab, wenn sie dasselbe zweimal gefragt werden, wenn eine Frage nichts mit ihrer Idee zu tun hat oder wenn sie die Antwort nicht wissen können. Fragen ohne passende Vorschläge zum Antippen sind kaum brauchbar: Wer tippen muss, schreibt wenig oder gar nichts. Andererseits verliert ein Prompt Wichtiges, wenn nach etwas, das nur die Person weiß, nie gefragt wird.

## Entscheidung

- **Eine Frage kommt nur, wenn ihre Antwort das Ergebnis verändert.** Steht die Antwort schon fest, aus der Idee, einer früheren Antwort oder der Art des Ergebnisses, liefert die KI die Frage leer, und die Seite überspringt den Schritt. Ein entfallener Schritt gilt als beantwortet.
- **Keine Frage zweimal**, auch nicht mit anderen Wörtern oder in einer anderen Einheit. Kein Knopf wiederholt nur die Idee oder eine frühere Antwort. Nicht gewählte Inhalte kommen bei der Frage zur Person nicht wieder.
- **Nur Beantwortbares.** Gefragt wird, was die Person wissen kann, auch als Elternteil. Nie nach dem Namen eines anderen Menschen.
- **Was nur die Person weiß, wird gefragt.** Nennt die Idee eine Sache, deren Inhalt das Ergebnis bestimmt und die nur die Person kennt, fragt der nächste passende Schritt danach.
- **Die Art des Ergebnisses bestimmt die Frage zur Person.** Die KI legt zuerst die Art fest (`ERGEBNIS_ARTEN`). Beim Lernen fragt sie nach Schwächen, beim Referat nach dem Vortrag, beim Plan nach den Umständen, bei eigenem Material nach dem Schwerpunkt, bei einer Entscheidung nach der Lage. Bei einer Mail, einer Bewerbung und anderem Fertigen fragt sie nach der Lage, die im Ergebnis vorkommen muss (an wen, was vorgefallen ist), nie „Wobei brauchst du Hilfe?“. Bei Rückmeldung und Rechnung entfällt sie. Der Server setzt das unabhängig vom Wortlaut durch.
- **Zuerst aufschreiben, was bekannt ist, dann fragen.** Jede Frage mit Auswahl hat vorn ein Feld `bekannt`, in dem die KI festhält, was sie schon weiß. Das Feld bleibt am Server.
- **Vorschläge zum Antippen, immer mit Ausweg.** Jede Frage hat Knöpfe und ein Schreibfeld. „Weiß ich noch nicht“ gilt wie „egal“; dieselbe Frage kommt nicht noch einmal. Wo die KI einen sinnvollen Vorschlag machen kann, macht sie ihn; wo sie raten müsste (Frist, Budget), nicht.
- **Am Ende eine Abschlussfrage** „Fehlt noch etwas Wichtiges?“, ohne Anfrage an die KI.
- **Grundsätze statt Wortregeln.** Keine Regel gegen eine einzelne Formulierung. Was gefragt wird, steht als Grundsatz mit fremdem Beispiel in der Anleitung; der Server prüft Struktur und Herkunft, nicht Wörter. Je Begriff gilt eine Definition, an jeder Stelle dieselbe.
- **Gründlicher, wo es zählt.** Die Anfragen mit den Inhalten und mit Umfang und FORM laufen mit höherem Denkaufwand (Entscheidung [KI-Anbieter](ki-anbieter.md)).
- **Fortschritt zählt nur vorwärts.**

## Folgen

- Die Zahl der Bildschirme hängt von der Idee ab. Eine klare Idee kommt mit wenigen Fragen aus.
- Die Anleitung in [`prompts/system-prompt.txt`](../../prompts/system-prompt.txt) trägt den größten Teil dieser Regeln; der Server sichert nur, was sich ohne Deutung prüfen lässt.
- Neue Arten von Aufgaben brauchen keine neue Regel, solange die Grundsätze sie abdecken.

## Verworfene Wege

- **Eine Höchstzahl an Fragen:** kürzt an der falschen Stelle; Maßstab ist die Wirkung jeder Frage.
- **Fragen und Knöpfe nach Wörtern sperren** („welche“, „wie viele“, Lernzeit bei Erklärungen): eine Liste von Einzelfällen, die beim nächsten Fall versagt.
- **Den Zweck am Server aus Wörtern der Idee erkennen:** eine Wortregel; die KI nennt den Zweck im Feld `schon`.
- **„Was kannst du schon?“ und „Wo hängst du?“ als zwei Fragen:** zwei Fragen zur selben Sache.
- **Für jede offene Frage einen Vorschlag der KI:** Eine Frist oder ein Budget kann sie nicht wissen.
- **Freitext-Fragen ohne Knöpfe:** werden kaum beantwortet.

## Wo im Code geprüft

- Art des Ergebnisses: `ERGEBNIS_ARTEN`, `frage_nach_art()`, `umfang_nach_art()`, `frage_bekannt()` in [`lib/regeln/formate/ergebnisart.php`](../../lib/regeln/formate/ergebnisart.php).
- Leere Fragen und Auslassen: `FRAGE_DARF_LEER`, `aufgabe_fest()`, `umfang_entfaellt()` in [`lib/regeln/formate/anfragen.php`](../../lib/regeln/formate/anfragen.php); `umfang_genannt()` in [`lib/regeln/antworten/zahlen.php`](../../lib/regeln/antworten/zahlen.php); Seite `entfaellt()` in [`web/seite/programm/schrittfolge.js`](../../web/seite/programm/schrittfolge.js).
- Offene Fragen: `offene_fragen()` in [`lib/regeln/erst_fragen/offen.php`](../../lib/regeln/erst_fragen/offen.php).
- Mängel an Vorschlägen und eine Nachfrage: `antwort_maengel()` in [`lib/regeln/text/muster.php`](../../lib/regeln/text/muster.php), [`lib/regeln/antworten/`](../../lib/regeln/antworten/).
- Abschlussfrage: [`web/seite/programm/abschlussfrage.js`](../../web/seite/programm/abschlussfrage.js).
- Tests: [`tests/server/42_keine_frage_zweimal.php`](../../tests/server/42_keine_frage_zweimal.php), [`45_antwort_steht_fest.php`](../../tests/server/45_antwort_steht_fest.php), [`53_ohne_doppelte_knoepfe.php`](../../tests/server/53_ohne_doppelte_knoepfe.php), [`54_fragen_nach_art.php`](../../tests/server/54_fragen_nach_art.php), [`55_fragen_ohne_verlust.php`](../../tests/server/55_fragen_ohne_verlust.php), [`19_hilfe_frage_und_form.php`](../../tests/server/19_hilfe_frage_und_form.php).
