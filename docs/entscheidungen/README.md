# Entscheidungen

Hier steht, warum malziPROMPT so gebaut ist, wie es ist. Jede Datei hält eine Entscheidung fest, die für den Code gilt, mit den Wegen, die verworfen wurden, und den Stellen, an denen der Code sie prüft. Wie das System läuft, steht in [ARCHITECTURE.md](../ARCHITECTURE.md), die einzelnen Regeln in [REGELN.md](../REGELN.md).

Stand: Version 1.0.0 (Datei [`VERSION`](../../VERSION)).

## Übersicht

| Entscheidung | Worum es geht |
|---|---|
| [Aufbau](aufbau.md) | PHP-Webspace ohne Datenbank, kleine Dateien, feste Ladeliste, feste Antwortformate |
| [Datenschutz](datenschutz.md) | nichts am Server speichern, kein Konto, keine Tracker |
| [Schutz der Schnittstelle](schnittstelle.md) | eigene Herkunft, Siegel über den Verlauf, Grenzen je Absender und Tag, Kosten reservieren |
| [KI-Anbieter](ki-anbieter.md) | Claude Haiku als Vorgabe, umschaltbar auf Sonnet und auf Mistral in der EU |
| [Sieben Bausteine](sieben-bausteine.md) | der Aufbau des Prompts und die festen Sätze vom Server |
| [Ablauf](ablauf.md) | die KI fragt und schlägt vor, der Server baut den Prompt |
| [Klassenwahl und Lehrplan](klassenwahl-und-lehrplan.md) | Klasse als erster Schritt, Lehrplan als Quelle für den Stoff |
| [Fragen](fragen.md) | nur Fragen mit Wirkung, keine doppelten, Vorschläge zum Antippen |
| [Eckdaten und FORM](eckdaten-und-form.md) | genaue Werte, Umfang, Art der Ausgabe |
| [PASST WENN](passt-wenn.md) | kurze, mit Ja oder Nein prüfbare Punkte |
| [Nichts geht verloren](nichts-geht-verloren.md) | Getipptes kommt im Prompt an |
| [Entscheidung und Material](entscheidung-und-material.md) | Abwägung bei einer Wahl, eigenes Material unter den Prompt |
| [Wirkung messen](wirkung-messen.md) | gemessen wird an echten KIs gegen den Satz ohne Werkzeug |

## Form

Jede Datei hat dieselben fünf Abschnitte:

1. **Kontext** – welche Lage oder welcher Fehler die Entscheidung nötig macht.
2. **Entscheidung** – was gilt, in kurzen, prüfbaren Sätzen.
3. **Folgen** – was dadurch leichter, schwerer oder ausgeschlossen ist.
4. **Verworfene Wege** – was erwogen wurde und warum es nicht gilt.
5. **Wo im Code geprüft** – Dateien, Funktionen und Tests, an denen die Entscheidung hängt.

Eine Entscheidung beschreibt den geltenden Stand, keinen Verlauf. Veränderliche Werte (Grenzen, Preise, Modellnamen, Zahl der Tests) stehen nicht hier, sondern an ihrer einen Quelle: Grenzen und Schalter in [`web/intern/einstellungen.vorlage.php`](../../web/intern/einstellungen.vorlage.php), Preise in [`lib/ki/`](../../lib/ki/), feste Sätze in [`lib/regeln/saetze/`](../../lib/regeln/saetze/), die Version in [`VERSION`](../../VERSION). Im Fließtext verweist eine Entscheidung auf eine andere mit ihrem Titel, etwa „Entscheidung [Ablauf](ablauf.md)“. Im Code verweisen Kommentare mit „Entscheidung <name>“ auf diese Dateien; der Name ist immer der Dateiname ohne `.md`, etwa „Entscheidung ablauf“ für [ablauf.md](ablauf.md) oder „Entscheidung klassenwahl-und-lehrplan“ für [klassenwahl-und-lehrplan.md](klassenwahl-und-lehrplan.md).

## Eine neue Entscheidung

Eine Entscheidung braucht es, wenn eine Änderung von einer festen Annahme in [AGENTS.md](../../AGENTS.md) abweicht, einen neuen Anbieter, eine neue Art von Daten oder einen neuen Schritt im Ablauf bringt, oder wenn sie etwas ausschließt, das jemand später wieder vorschlagen könnte.

- Passt sie zu einem Thema oben, wird die Datei dieses Themas neu geschrieben: der betroffene Abschnitt ganz, nicht als angehängter Nachtrag.
- Ist das Thema neu, kommt eine neue Datei in derselben Form dazu, mit einem kurzen Dateinamen aus Kleinbuchstaben und Bindestrichen, und eine Zeile in die Übersicht oben.
- Weicht die Änderung von einer festen Annahme ab, ändert derselbe Pull-Request auch die Liste in [AGENTS.md](../../AGENTS.md).
- Ändert sie, was man auf der Seite sieht, nennt die Entscheidung den gezeigten Entwurf und jede Abweichung davon.

Wie ein Beitrag abläuft, steht in [CONTRIBUTING.md](../../CONTRIBUTING.md).
