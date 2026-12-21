# Änderungen

Format nach [Keep a Changelog](https://keepachangelog.com/de/1.1.0/), Versionierung nach [SemVer](https://semver.org/lang/de/). Die aktuelle Versionsnummer steht nur in der Datei [`VERSION`](VERSION). Das Datum einer Ausgabe kommt dazu, wenn sie ihren Tag bekommt.

## [Unveröffentlicht]

## [1.0.0]

Erste öffentliche Fassung.

- Browser-Werkzeug, das Schülerinnen und Schüler mit Fragen und Vorschlägen zum Antippen zu einem Prompt in sieben Bausteinen führt (AUFGABE, WOZU, HINTERGRUND, FORM, EHRLICHKEIT, PASST WENN, ERST FRAGEN), auf Wunsch mit BEISPIEL.
- Klassenwahl für alle österreichischen Schulen und Klassen, mit Auszügen aus den Lehrplänen.
- KI im Hintergrund: Claude Haiku von Anthropic als Vorgabe, Mistral über den EU-Endpunkt als umschaltbarer Rückfall ([docs/KI.md](docs/KI.md)).
- Feste Sätze und die Prüfung des fertigen Prompts auf verlorene Angaben setzt der Server, nicht die KI ([docs/REGELN.md](docs/REGELN.md)).
- Kein Konto, keine Cookies, keine Tracker; das Gespräch bleibt im Browser-Tab, der Server speichert nur Zähler.
- Kostengrenzen je Tag und je Absender, Workshop-Codes, Notschalter ([docs/RUNBOOK.md](docs/RUNBOOK.md)).
- Selbst betreibbar auf einfachem PHP-Webspace ohne Datenbank ([docs/SELF-HOSTING.md](docs/SELF-HOSTING.md)); Angaben zum Betreiber kommen beim Bauen aus einer eigenen Datei.
- Prüfkette ohne Kosten mit Schein-KI, auch in der CI ([docs/VERIFICATION.md](docs/VERIFICATION.md)).
- Die Gründe der wichtigsten Entscheidungen stehen in [docs/entscheidungen/](docs/entscheidungen/README.md).
- Anleitungen nach Zweck geordnet ([docs/README.md](docs/README.md)), mit häufigen Fragen, Installation mit KI-Hilfe, eigenen Rechtstexten und dem Ablauf für Veröffentlichung und Update.
