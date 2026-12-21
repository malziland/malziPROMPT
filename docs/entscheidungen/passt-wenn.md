# PASST WENN: kurze, prüfbare Punkte

## Kontext

PASST WENN sagt der Antwort-KI, woran ein gutes Ergebnis zu erkennen ist, und lässt sie ihre Antwort vor dem Abschicken dagegen prüfen. Lange Gütesätze („Die Antwort ist hilfreich und verständlich“) prüfen nichts. Punkte, die nur eine Zahl aus FORM wiederholen, bringen nichts Neues. Ein angetippter Punkt kann dem widersprechen, was die Person später selbst getippt hat.

## Entscheidung

- **Jeder Punkt ist kurz und mit Ja oder Nein prüfbar**, an einer Tatsache der Antwort, nicht an der Person.
- **Die Punkte prüfen Inhalt.** Mindestens einige Punkte prüfen je eine Sache, die die Person gewählt oder gesagt hat; einer greift auf, was sie über sich gesagt hat. Ohne gewählte Sache prüfen die Punkte die Wirkung.
- **Jede Angabe steht an einem Ort.** Ein Punkt, der nur eine Zahl aus FORM oder den Eckdaten oder die gewählte FORM wiederholt, fällt weg; ebenso einer, der dasselbe prüft wie ein anderer. Ein Punkt darf ein Merkmal aus FORM prüfen, wenn er mehr sagt („Die Lösungen der fünf Aufgaben zeigen den Rechenweg“).
- **Angetippte Punkte stehen wörtlich im Prompt**, in ihrer Reihenfolge und vorn. Getippte Punkte formuliert die Zuordnung aus, je Eingabe einen.
- **Getipptes geht dem Angetippten vor.** Widerspricht ein angetippter Punkt etwas, das die Person selbst getippt hat, oder lässt er sich an der ersten Antwort nicht prüfen, nennt ihn die Zuordnung im Feld `passt_weg`. Der Server prüft nur, dass es ein angetippter Punkt ist, und lässt ihn dann weg, als wäre er nie gewählt.
- **Bei einer Verwechslung prüfen die Punkte beide Fälle**, nie nur einen.
- **Am Ende steht immer der feste Prüfsatz** (`FIXSATZ_PRUEFEN`): Die Antwort-KI prüft Punkt für Punkt, auch gegen FORM und die Angaben im HINTERGRUND, und ergänzt, was fehlt.
- **Wurde nichts gewählt**, schreibt die Zuordnung selbst einige Punkte zu benannten Sachen aus Stoff oder Lage, nie einen formalen.
- **Einen Nebensatz** macht der Server nur dort zum ganzen Satz, wo das ohne Deutung sicher ist; sonst bleibt er Befund.

## Folgen

- Das Angebot an Prüfpunkten wird streng gefiltert; manchmal bleiben wenige Knöpfe, und der Schritt entfällt.
- Die Antwort-KI bekommt eine kurze Liste, die sie wirklich abhaken kann.

## Verworfene Wege

- **Formale Prüfpunkte am Wortlaut erkennen** (Zahl, „Länge“, „Seite“): Eine Zahl macht einen Punkt nicht formal; das wäre eine Wortregel.
- **Doppelung schon bei großer Wortüberlappung streichen:** Dann fielen Punkte weg, die eine eigene Tätigkeit verlangen.
- **Einen angetippten Punkt still umschreiben:** Der Server schreibt keinen Satz um; er lässt einen Punkt nur ganz weg.
- **Lange Gütesätze:** nicht prüfbar.

## Wo im Code geprüft

- Angebot der Anfrage 4: `passt_inhalt_maengel()` und weitere in [`lib/regeln/angetippt/passt_doppelt.php`](../../lib/regeln/angetippt/passt_doppelt.php); `MUSTER_WEICH` und Nachfrage in [`lib/regeln/antworten/nachfrage.php`](../../lib/regeln/antworten/nachfrage.php).
- Angetippt und `passt_weg`: `passt_angetippt()`, `passt_weg_gueltig()`, `passt_weg_anwenden()` in [`lib/regeln/angetippt/passt_wenn.php`](../../lib/regeln/angetippt/passt_wenn.php).
- Nebensatz: `passt_hauptsatz()` in [`lib/regeln/zuordnung/fassung.php`](../../lib/regeln/zuordnung/fassung.php).
- Prüfsatz: `FIXSATZ_PRUEFEN` in [`lib/regeln/saetze/feste_saetze.php`](../../lib/regeln/saetze/feste_saetze.php).
- Tests: [`tests/server/35_angetippt_woertlich.php`](../../tests/server/35_angetippt_woertlich.php), [`41_ein_ort_je_angabe.php`](../../tests/server/41_ein_ort_je_angabe.php).
