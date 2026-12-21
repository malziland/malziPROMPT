# Klassenwahl als erster Schritt, Lehrplan als Quelle für den Stoff

## Kontext

Ob eine Antwort passt, hängt stark davon ab, für welche Schulstufe sie ist. Getippte Klassenangaben („4b“, „2. HAK“, „Oberstufe“) sind mehrdeutig, und eine KI rät daraus oft falsch. Ohne Angabe des Landes nehmen Antwort-KIs ein anderes Schulsystem an, etwa beim Wahlrecht oder im Rechnungswesen. Vorschläge für den Stoff, die eine KI frei erfindet, passen oft nicht zu dem, was in dieser Klasse tatsächlich drankommt.

## Entscheidung

- **Die Klassenwahl ist der Startbildschirm und Pflicht.** Erst die Schule, dann die Klasse, nur durch Antippen. Ohne gültige Klasse lehnt der Server jede Anfrage ab.
- **Eine Liste für Seite und Server.** `KLASSENWAHL` nennt alle Schulen und Klassen; der Paketbau setzt dieselbe Liste in die Seite ein. Alle Schulen und Klassen sind wählbar, auch die Volksschule; im Ablauf gibt es keine Altersgrenze.
- **Vorerst nur Österreich.** Die Liste kennt österreichische Schulen. Der Klassen-Satz nennt das Land und die Schulstufe („Ich gehe in Österreich in die 9. Schulstufe …“) und steht immer zuerst im HINTERGRUND.
- **Ein Elternteil schreibt für sein Kind.** Hat die Person das Wort getippt („mein Sohn“), heißt der Klassen-Satz „Mein Sohn geht …“. Erfunden wird das Kind nie.
- **Die KI bekommt die Klasse von Anfang an** mit der ersten Nachricht und schlägt keine vor. Das Siegel deckt die Klasse mit (Entscheidung [Schutz der Schnittstelle](schnittstelle.md)).
- **Lehrplan als Quelle.** Anfrage 2 bekommt einen Auszug aus dem Lehrplan der gewählten Klasse: die Fächer der Klasse und die Themen der passenden Fächer. Die KI nimmt die Inhalte-Knöpfe daraus, in Alltagssprache. Eine Fachrichtung wird nie gefragt; das passende Fach findet der Server am Thema.
- **Die Herkunft über den Knöpfen setzt nur der Server**, und nur, wenn die KI ein Fach aus dem Auszug nennt und genug Knöpfe sich auf seine Themen stützen. Ohne Lehrplandaten für eine Schule geht es ohne Lehrplan weiter.
- **Fachwissen der KI ist erlaubt.** Die Zuordnung schreibt ein bis drei Sätze Sachwissen zur Aufgabe in den HINTERGRUND (Feld `fachwissen`). Es betrifft nie die Person: Sätze mit einer Zahl ohne Vorlage oder mit Markdown streicht der Server, und das Feld belegt nichts, was die Person gesagt haben soll.
- **Die Lehrplandaten** werden aus dem Rechtsinformationssystem des Bundes (RIS) gebaut, mit Werkzeugen und Protokollen in [`docs/lehrplaene/`](../lehrplaene/).

## Folgen

- Jeder Prompt sagt der Antwort-KI Land und Schulstufe.
- Wer weitere Länder anbietet, braucht eine Länderfrage, eigene Schullisten, Lehrplandaten und einen Klassen-Satz je Land; dann wird diese Entscheidung neu geschrieben.
- Ändert sich ein Lehrplan, werden die Daten neu gebaut; die Knöpfe folgen ohne Codeänderung.

## Verworfene Wege

- **Klasse frei tippen und deuten lassen:** mehrdeutig, und eine falsch geratene Stufe verdirbt den ganzen Prompt.
- **Klasse als späterer Schritt im Ablauf:** dann kennen die ersten Vorschläge die Stufe nicht.
- **Ein Hinweis auf Österreich direkt über den Schulen:** zu auffällig; das Land steht im Klassen-Satz und in den Erklärungen.
- **Eine Frage nach der Fachrichtung:** eine Frage mehr, die viele nicht genau beantworten können; das Thema verrät das Fach.

## Wo im Code geprüft

- Liste und Satz: `KLASSENWAHL`, `klassen_der_schule()`, `klassenwahl_wert()`, `klasse_satz()`, `klasse_gueltig()` in [`lib/regeln/klassenwahl/klassen.php`](../../lib/regeln/klassenwahl/klassen.php).
- Kind: `kind_wortgruppe()` in [`lib/regeln/saetze/angaben.php`](../../lib/regeln/saetze/angaben.php).
- Lehrplan: `ki_verlauf()`, `lehrplan_auszug()`, `lehrplan_herkunft()`, `lehrplan_ergaenzen()` in [`lib/regeln/lehrplan/auszug.php`](../../lib/regeln/lehrplan/auszug.php); Daten bauen mit [`werkzeuge/lehrplan_bauen.py`](../../werkzeuge/lehrplan_bauen.py).
- Fachwissen: `fachwissen_saetze()` in [`lib/regeln/bausteine/prompt.php`](../../lib/regeln/bausteine/prompt.php).
- Seite: [`web/seite/programm/klassenwahl.js`](../../web/seite/programm/klassenwahl.js); Browser-Test [`tests/browser/klassenwahl.mjs`](../../tests/browser/klassenwahl.mjs).
- Server-Test: [`tests/server/13_klassenwahl.php`](../../tests/server/13_klassenwahl.php), [`06_prompt_klasse_und_absichern.php`](../../tests/server/06_prompt_klasse_und_absichern.php).
