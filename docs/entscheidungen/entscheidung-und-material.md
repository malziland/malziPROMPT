# Entscheidungen abwägen, eigenes Material unter den Prompt

## Kontext

Zwei Arten von Aufgaben gingen ohne eigene Regel schief:

- **Eine Wahl treffen** (Lehre oder HTL, welches Handy, welches Thema): Ohne Lage der Person liefert die Antwort-KI nur eine Liste von Vor- und Nachteilen, keine Abwägung und keine Empfehlung.
- **Eigenes Material bearbeiten** (einen Aufsatz prüfen, eine Mitschrift zusammenfassen, einen Lohnzettel erklären): Der Prompt muss sagen, dass das Material unter dem Prompt eingefügt wird. Eine feste Liste von Dingen („Aufsatz“, „Referat“) erkannte vieles nicht und schlug bei anderem falsch an.

## Entscheidung

**Entscheidung abwägen**

- Will die Person zwischen Möglichkeiten wählen oder etwas kaufen, ist das eine eigene Art der Aufgabe. Es gibt keinen neuen Schritt.
- Die Frage zur Person fragt nach ihrer Lage als Zustand („Ich verdiene lieber bald eigenes Geld“), nicht als Wunsch, und je Möglichkeit mit ihrem Namen.
- WOZU ist die Wahl selbst und steht damit meist schon fest.
- FORM schlägt eine Abwägung gegen diese Lage mit Empfehlung vor, PASST WENN einen Punkt, ob am Ende eine begründete Empfehlung steht. Beides bleibt ein Vorschlag zum Antippen.

**Eigenes Material nach Grundsatz**

- Material ist, was die Aufgabe als Vorhandenes bearbeitet und was die Person hat oder bekommen hat. Erkannt wird es an zwei Wegen: einer Arbeit mit Besitzwort („meinen Aufsatz“) oder einer Tätigkeit am Vorhandenen im selben Satzteil („Erklär mir meinen Lohnzettel“), gleich welches Ding.
- Kein Material ist die Lage der Person („meine Note“), was erst entsteht oder geplant ist („Checkliste für meine Party“), was selbst handelt („mein Sohn lernt lesen“) und was verneint ist.
- Die KI nennt Material im Feld `eigener_text` beziehungsweise `material`; der Server lässt es nur gelten, wenn die Eingaben es belegen.
- Der Prompt sagt dann mit einem festen Satz am Ende des HINTERGRUNDS, dass die Arbeit unter dem Prompt steht (`SATZ_MATERIAL`). Er behauptet nie, dass etwas beiliegt, wenn nichts beiliegt.
- **Angabe der Schule und Vorbild:** Nennt Anfrage 1 eine Angabe der Schule, fragt die Seite einmal „Hast du ein Blatt dazu?“ mit Nein, Angabe und Vorbild. Eine Angabe kommt mit eigenen Sätzen in den HINTERGRUND, ein Vorbild als Block BEISPIEL, von dem nur der Aufbau gilt.
- Liegt Inhalt der Person unter dem Prompt, meldet der Prompt nichts davon als fehlend (Entscheidung [Sieben Bausteine](sieben-bausteine.md)).

## Folgen

- Bei einer Wahl bekommt die Antwort-KI die Lage, gegen die sie abwägen soll.
- Material wird auch bei Dingen erkannt, die in keiner Liste stehen.
- Grenzen des Grundsatzes bleiben: Ob „mein Code macht Fehler“ Material oder Lage ist, lässt sich am Satzbau nicht immer unterscheiden. Im Zweifel gilt es nicht als Material, und ERST FRAGEN lässt die Antwort-KI nachfragen.

## Verworfene Wege

- **Ein eigener Schritt für Entscheidungen:** eine Frage mehr; die Lage passt in die bestehende Frage zur Person.
- **Eine wachsende Wortliste für Material:** jede neue Aufgabe bräuchte ein neues Wort.
- **Die Abwägung erzwingen:** Die Person soll auch eine Tabelle wählen können.
- **Material am Wortvergleich mit dem Beigelegten prüfen:** Der Server kennt nur, dass etwas beiliegt, nicht was darin steht.

## Wo im Code geprüft

- Material: `material_eigen()`, `material_bearbeitet()`, `material_handelnd()`, `material_nachricht()`, `material_satz()` in [`lib/regeln/material/erkennen.php`](../../lib/regeln/material/erkennen.php); Anhang in [`lib/regeln/material/anhang.php`](../../lib/regeln/material/anhang.php).
- Angabe der Schule: `angabe_saetze()`, `fehlt_mitgegeben()` in [`lib/regeln/saetze/angaben.php`](../../lib/regeln/saetze/angaben.php).
- Art der Aufgabe: `ERGEBNIS_ARTEN`, `frage_nach_art()` in [`lib/regeln/formate/ergebnisart.php`](../../lib/regeln/formate/ergebnisart.php); Anleitung in [`prompts/system-prompt.txt`](../../prompts/system-prompt.txt).
- Tests: [`tests/server/20_entscheidung_und_material.php`](../../tests/server/20_entscheidung_und_material.php), [`55_fragen_ohne_verlust.php`](../../tests/server/55_fragen_ohne_verlust.php).
