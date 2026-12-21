# Sieben Bausteine und feste Sätze vom Server

## Kontext

Ein guter Prompt sagt einer KI, was sie tun soll, wozu, mit welchem Hintergrund, in welcher Form, wie ehrlich sie sein soll, woran man ein gutes Ergebnis erkennt und dass sie zuerst nachfragen darf. Jugendliche lassen die meisten dieser Teile weg. malziPROMPT soll ihnen einen vollständigen Prompt bauen und zugleich zeigen, aus welchen Teilen er besteht.

Eine KI hält feste Wortlaute nicht verlässlich ein: Sie formuliert Sätze um, lässt sie weg oder stellt sie an die falsche Stelle.

## Entscheidung

- **Jeder fertige Prompt hat sieben Bausteine** in fester Reihenfolge: AUFGABE, WOZU, HINTERGRUND, FORM, EHRLICHKEIT, PASST WENN, ERST FRAGEN (`BAUSTEINE`). Ein Block BEISPIEL kommt nur dazu, wenn die Person ein Vorbild mitgibt. Es gibt keine Kurzfassung und keine Rolle („Du bist …“).
- **Jeder Inhalt gehört in den Baustein, dessen Zweck er erfüllt.** Die Definition steht einmal im Code (`BAUSTEIN_DEFINITION`), dazu, was doppelt stehen darf (`BAUSTEIN_DOPPELT`) und was nirgends hingehört (`BAUSTEIN_KEINER`). Alle Prüfungen urteilen nach dieser einen Definition.
- **Feste Sätze setzt immer der Server**, wörtlich, gleich welche KI und gleich ob die Zuordnung oder die Fassung ohne KI den Rest liefert: EHRLICHKEIT, der Prüfsatz am Ende von PASST WENN, ERST FRAGEN, der Klassen-Satz zuerst im HINTERGRUND, der Satz zur Art der Ausgabe am Ende von FORM, die Sätze zum Material und zum Vorbild. Die KI fragt diese Bausteine nicht ab.
- **ERST FRAGEN ist immer der feste Satz** (`FIXSATZ_ERST_FRAGEN`), außer die Person hat selbst einen Wunsch dazu getippt („frag mich nichts, leg los“). Was im Ablauf offen blieb, wird nicht zur Frage an die Antwort-KI; fehlt ihr etwas, fragt sie nach dem festen Satz selbst.
- **Was offen blieb und was fehlt, sagt der HINTERGRUND einmal.** Die Zuordnung schreibt in das Feld `offen`, was die Person nicht weiß, und in das Feld `fehlt`, was der Prompt nennt, ohne dass sein Inhalt in einer Eingabe steht, als Satz über den Prompt. Der Server setzt danach je einmal `SATZ_OFFEN` und `SATZ_FEHLT`. Liegt etwas unter dem Prompt (eigener Text, Angabe der Schule, Material), fehlt nichts davon, und `SATZ_FEHLT` entfällt. Ein Satz in `fehlt` belegt nie etwas, was die Person gesagt haben soll.
- **Der Prompt ist reiner Text**, je Baustein ein Absatz „NAME: Text“, ohne Markdown, damit keine Sternchen in der KI der Jugendlichen landen. Ich-Form für alles über die Person, Du-Form an die KI.
- **malziPROMPT führt den Prompt nie aus**, auch nicht auf Bitte. Am Ende stehen „Prompt kopieren“ und „Neuen Prompt bauen“.
- **Konzepttreue prüft der Server nur mit Vermerken** (`konzept_maengel()`). Eine zusätzliche KI-Prüfung der Konzepttreue ist stillgelegt, weil sie überwiegend Fehlalarme meldete.

## Folgen

- Kein Baustein kann fehlen; die festen Sätze sind in jedem Prompt gleich und lassen sich nur im Code ändern, mit Test.
- Wer einen festen Satz ändert, ändert ihn an einer Stelle in [`lib/regeln/saetze/`](../../lib/regeln/saetze/) und prüft, ob die Anleitungen für Jugendliche in [`web/dokumente/`](../../web/dokumente/) ihn zitieren.
- Prompts werden länger als das, was Jugendliche selbst schreiben. Das ist gewollt: Ein ausformulierter Prompt mit allen Bausteinen ist das Ziel, nicht ein knapper.

## Verworfene Wege

- **Die KI schreibt den ganzen Prompt:** Sie ergänzte nicht Gewähltes, vergaß Teile und hielt feste Sätze nicht ein.
- **Kurzfassung für kleine Aufgaben:** Der Lerneffekt kommt gerade daher, dass alle sieben Bausteine dastehen.
- **Rolle am Anfang des Prompts** („Du bist …“): gehört nicht zu den sieben Bausteinen; was die Antwort-KI wissen muss, steht in HINTERGRUND und FORM.
- **Eigene Fassungen von EHRLICHKEIT und ERST FRAGEN je Aufgabe:** nicht prüfbar; offene Fragen als Hinweis im HINTERGRUND wären eine Frage an anderer Stelle.
- **Eine KI-Prüfung der Konzepttreue nach der Zuordnung:** kostete eine Anfrage mehr und meldete überwiegend Fehlalarme. Sie ist nicht Teil des ausgelieferten Pakets.

## Wo im Code geprüft

- Bausteine und Definition: `BAUSTEINE` in [`lib/regeln/gemeinsam/grundwerte.php`](../../lib/regeln/gemeinsam/grundwerte.php), `BAUSTEIN_DEFINITION` in [`lib/regeln/zuordnung/definition.php`](../../lib/regeln/zuordnung/definition.php); Muster in [`lib/regeln/bausteine/konzept_muster.php`](../../lib/regeln/bausteine/konzept_muster.php).
- Zusammensetzen: `prompt_absaetze()` und `prompt_bauen()` in [`lib/regeln/bausteine/prompt.php`](../../lib/regeln/bausteine/prompt.php).
- Feste Sätze: [`lib/regeln/saetze/feste_saetze.php`](../../lib/regeln/saetze/feste_saetze.php), `ausgabe_einsetzen()`.
- Offen und fehlt: `SATZ_OFFEN`, `SATZ_FEHLT` in [`lib/regeln/saetze/`](../../lib/regeln/saetze/), `fehlt_mitgegeben()` in [`lib/regeln/saetze/angaben.php`](../../lib/regeln/saetze/angaben.php).
- ERST FRAGEN: `erst_fragen_satz()` in [`lib/regeln/erst_fragen/offen.php`](../../lib/regeln/erst_fragen/offen.php), `erst_fragen_belegt()` in [`lib/regeln/erst_fragen/wunsch.php`](../../lib/regeln/erst_fragen/wunsch.php).
- Konzepttreue: `konzept_maengel()` in [`lib/regeln/text/muster.php`](../../lib/regeln/text/muster.php), Regeln in [`lib/regeln/bausteine/konzept.php`](../../lib/regeln/bausteine/konzept.php).
- Tests: [`tests/server/05_prompt_bauen.php`](../../tests/server/05_prompt_bauen.php), [`10_konzept_durchlauf.php`](../../tests/server/10_konzept_durchlauf.php), [`11_konzept_inhalt.php`](../../tests/server/11_konzept_inhalt.php), [`12_konzept_luecken.php`](../../tests/server/12_konzept_luecken.php), [`38_prompt_grundsaetze.php`](../../tests/server/38_prompt_grundsaetze.php).
