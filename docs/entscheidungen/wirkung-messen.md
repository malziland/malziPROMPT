# Wirkung wird an echten KIs gegen den Satz ohne Werkzeug gemessen

## Kontext

Ob malziPROMPT hilft, zeigt sich nicht am Prompt selbst, sondern an der Antwort, die eine echte KI darauf gibt. Ein Prompt kann alle sieben Bausteine haben und trotzdem zu einer schlechteren Antwort führen, etwa wenn er einen Wunsch der Person verliert. Vergleiche nur zwischen zwei Fassungen von malziPROMPT sagen nichts darüber, ob das Werkzeug überhaupt hilft. Und einzelne Läufe an KIs im Browser schwanken von Mal zu Mal.

## Entscheidung

- **Vergleichsbasis ist der Satz, den Jugendliche ohne Werkzeug eintippen**, wie Studien ihn beschreiben: kurz, ein Satz, ohne Nachbessern ([WARUM-MALZIPROMPT.md](../WARUM-MALZIPROMPT.md)).
- **Gemessen wird an der Antwort echter KIs**, die Jugendliche tatsächlich nutzen, ohne Anmeldung und ohne Hinweis, dass sie nachfragen sollen. Jeder Prompt und jeder Vergleichssatz geht an jede Ziel-KI; das Ergebnis steht je KI, nie als eine Zahl über alle.
- **Bewertet wird blind**, nach einem festen Bewertungsauftrag, von mehreren Bewertern je Antwort. Brauchbar ist eine Antwort, wenn sie nach der Mehrheit die Aufgabe ohne wesentliche Lücke erfüllt.
- **Als Unterschied zählt nur, was über der Streuung liegt.** Zahlen unter 20 Fällen sind ein Hinweis, keine Grundlage für eine Empfehlung.
- **Korrekturen an Anleitungen und Prüfungen erledigen eine gemessene Fehlerart als Ganzes**, nicht einen einzelnen Fall, und werden gemeinsam gemessen. Wer eine Prüfung lockert, misst danach.
- **Die Messwerkzeuge sind nicht Teil dieses Repositorys.** Sie brauchen bezahlte Zugänge und Browser-Konten und laufen beim Betreiber. Im Repository liegt der Ablauf-Simulator [`tests/lauf.php`](../../tests/lauf.php), der denselben Weg wie die Seite geht und mit Schein-KI kostenlos läuft.
- **Ergebnisse veröffentlicht der Betreiber als seine Messung**, mit Datum, Fallzahl, Zählweise und Grenzen, in [WARUM-MALZIPROMPT.md](../WARUM-MALZIPROMPT.md).

**Aus der Messung an der Antwort stammen mehrere geltende Regeln**, die in den Entscheidungen ihres Themas stehen:

- die Felder `offen` und `fehlt` im HINTERGRUND mit `SATZ_OFFEN` und `SATZ_FEHLT` (Entscheidung [Sieben Bausteine](sieben-bausteine.md));
- der Prüfsatz am Ende von PASST WENN, Punkt für Punkt, auch gegen FORM und HINTERGRUND (Entscheidung [PASST WENN](passt-wenn.md));
- je Art eine Eckdaten-Frage, und eine Frage, die die Seite nicht zeigen würde, löst die Nachfrage aus (Entscheidung [Eckdaten und FORM](eckdaten-und-form.md));
- das sichere Umstellen eines Nebensatzes in PASST WENN (Entscheidung [PASST WENN](passt-wenn.md)).

## Folgen

- Eine Änderung an [`prompts/`](../../prompts/) oder an den Prüfungen in [`lib/regeln/`](../../lib/regeln/) ist erst belegt, wenn sie an echten KIs gemessen ist. Die Tests im Repository prüfen Form und Regeln, nicht die Wirkung.
- Wer selbst messen will, braucht eigene Zugänge zu den Ziel-KIs und einen eigenen Fallsatz ohne echte Daten von Jugendlichen.
- Ergebnisse gelten für die gemessenen KIs am gemessenen Tag; die KIs im Browser haben keine feste Modellversion.

## Verworfene Wege

- **Nur den Prompt bewerten** (Bausteine gegen das Konzept): misst nicht, ob die Antwort besser wird.
- **Nur alte gegen neue Fassung vergleichen:** belegt keine Wirkung gegenüber dem Alltag.
- **Eine Zahl über alle KIs:** verdeckt, dass eine KI besser und eine andere schlechter werden kann.
- **Korrektur wegen eines einzelnen Falls:** neue Fälle bringen neue Fehler; eine Regel muss die ganze Fehlerart tragen.

## Wo im Code geprüft

- Ablauf-Simulator mit demselben Weg wie die Seite: [`tests/lauf.php`](../../tests/lauf.php), [`tests/eingabe.php`](../../tests/eingabe.php); Wiedergabe aufgezeichneter Antworten ohne Kosten: [`tests/ki_wiedergabe.php`](../../tests/ki_wiedergabe.php).
- Dass Seite und Simulator dieselben Regeln nutzen: [`tests/server/09_messlauf.php`](../../tests/server/09_messlauf.php), [`tests/server/44_personenwissen_und_messung.php`](../../tests/server/44_personenwissen_und_messung.php).
- Gleiches Verhalten nach Umbauten: goldene Ausgaben in [`tests/golden/`](../../tests/golden/).
