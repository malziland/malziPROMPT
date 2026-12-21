# Mitmachen

Fehlerberichte, Rückmeldungen aus dem Unterricht und Verbesserungen sind willkommen. Sicherheitsrelevantes bitte nicht öffentlich, sondern wie in [SECURITY.md](SECURITY.md) beschrieben.

Alle Anleitungen nach Zweck geordnet: [docs/README.md](docs/README.md). Fragen zur Bedienung und zum Betrieb beantworten oft schon die [häufigen Fragen](docs/HAEUFIGE-FRAGEN.md).

## Was bleibt, wie es ist

Drei Dinge sind Grundentscheidungen. Vorschläge, die daran rühren, bitte zuerst als Issue besprechen:

- kein Konto, keine Cookies, keine Tracker; das Gespräch bleibt im Browser-Tab und wird am Server nicht gespeichert
- malziPROMPT führt den Prompt nie selbst aus
- die fixen Sätze (EHRLICHKEIT, ERST FRAGEN, Prüfsatz bei PASST WENN) setzt der Server, nicht die KI

## Entwicklungsumgebung

Gebraucht werden Python 3.9 oder neuer, PHP 8.1 oder neuer auf der Kommandozeile (mit `curl` und `mbstring`) und git. Für die ganze Prüfkette zusätzlich PHPStan (einmalig `sh werkzeuge/riegel/phpstan.sh --laden`), [gitleaks](https://github.com/gitleaks/gitleaks), Node.js und Google Chrome oder Chromium (Browser-Rauchtest; ein anderer Pfad über `CHROME=…`). Fehlt eines davon, ist die Prüfkette rot, wie in der CI. Composer und eine Datenbank braucht es nicht.

```bash
git clone https://github.com/malziland/malziPROMPT.git
cd malziPROMPT
git config core.hooksPath .githooks              # Vor-Commit-Sperre: Schlüsselsuche und php -l
python3 -I werkzeuge/paket.py --test             # Testpaket dist/malziprompt-test/ bauen
php tests/lauf_alle.php                          # Server-Tests
php -S localhost:8765 -t dist/malziprompt-test   # ausprobieren: http://localhost:8765/
```

### Ohne Schlüssel arbeiten: die Schein-KI

Das Testpaket antwortet mit einer Schein-KI (`lib/ki/schein_ki.php`): feste Antworten zum Beispiel „Präsentation über London“, im echten Antwortformat, ohne Netz und ohne Kosten. Damit lassen sich Seite, Server, Zähler und Grenzen vollständig ausprobieren. Die Server-Tests haben zusätzlich eine Attrappe (`tests/mistral_attrappe.php`), die wie die echte Schnittstelle antwortet, in der Form von Claude (Vorgabe) und von Mistral (Rückfall).

Ein echter Schlüssel ist nur für den Ablauf-Simulator `tests/lauf.php` mit echter KI nötig. Das kostet beim eigenen Anbieter Geld und läuft nur bewusst, nie automatisch. Ohne Schlüssel und Kosten geht es trocken (`PB_TROCKEN=1 php tests/lauf.php 1`) oder mit aufgezeichneten Antworten (`PB_KI_WIEDERGABE`, siehe [docs/KI.md](docs/KI.md), Abschnitt „Qualität prüfen“).

Das Testpaket **nie** hochladen.

## Wo was liegt

| Du willst ändern | Ort |
|---|---|
| was auf der Startseite zu sehen ist oder passiert | `web/seite/` |
| eine Regel, eine Prüfung, einen festen Satz | `lib/regeln/`, nach Thema in Unterordnern |
| den Ablauf einer Anfrage am Server | `lib/server/` |
| die Anbindung an die KI | `lib/ki/` |
| die Anweisungen an die KI | `prompts/` |
| einen Server-Test | `tests/server/` |

Jede Datei mit einem Satz dazu steht in der Landkarte in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md). Was die KI tut und was nicht: [docs/KI.md](docs/KI.md).

## Damit der Code überschaubar bleibt

Ein paar Regeln prüft die Prüfkette von selbst (Entscheidung [Aufbau](docs/entscheidungen/aufbau.md)). Schnell und einzeln geht das mit `python3 -I werkzeuge/riegel/pruefen.py`.

- **Kurze Dateien, kurze Funktionen:** höchstens 300 Zeilen je Datei und 50 je Funktion. Wird es mehr, teile nach Thema. Die Ausnahmen in `werkzeuge/riegel/ausnahmen.json` werden nur kürzer, nie länger.
- **Neue Datei:** unter `lib/` oder `web/seite/` bekommt sie eine Zeile in der Landkarte, unter `lib/` dazu einen Platz in der Ladeliste `lib/laden.php`.
- **Keine toten Funktionen:** Was niemand aufruft, kommt weg.
- **Suchmuster** in PHP laufen über `muster_match()` und die anderen Funktionen in `lib/regeln/text/muster.php`, nicht direkt über `preg_…`.

**Neue oder geänderte Funktion unter `lib/`:** Die goldenen Ausgaben halten fest, was jede Funktion zu festen Eingaben liefert. Ergänze eine Eingabe in `tests/golden/eingaben-von-hand.jsonl` (oder den Grund in `tests/golden/ohne-fall.json`) und halte neu fest. Die Befehle stehen in [tests/golden/README.md](tests/golden/README.md). Beim reinen Umbauen wird nie neu festgehalten: Dann muss alles gleich bleiben.

**Umbau und Inhalt nie im selben Commit.** Fällt dir beim Umbauen ein Fehler auf, melde ihn als Issue oder behebe ihn in einem eigenen Commit. Frag bei einer Idee für eine neue Funktion am besten zuerst in einem Issue.

## Eine neue Entscheidung

Die Gründe der wichtigsten Entscheidungen stehen in [docs/entscheidungen/](docs/entscheidungen/README.md), je Thema eine Datei mit Kontext, Entscheidung, Folgen, verworfenen Wegen und den Stellen, an denen der Code sie prüft. Schreib die passende Datei neu oder lege eine neue an, bevor du baust, wenn deine Änderung

- von einer der festen Annahmen in [AGENTS.md](AGENTS.md) abweicht,
- eine bestehende Entscheidung ändert oder
- eine der drei Grundentscheidungen oben berührt.

Wie das geht, steht im Abschnitt „Eine neue Entscheidung“ in [docs/entscheidungen/README.md](docs/entscheidungen/README.md). Im Code verweist man auf eine Entscheidung mit „Entscheidung <Dateiname ohne .md>“.

## Definition of Done

Ein Beitrag ist fertig, wenn:

1. **die Prüfkette grün ist:** `sh werkzeuge/pruefkette.sh` (php -l, Riegel gegen wachsenden Code und gegen Privates, PHPStan, Test- und Upload-Paket, Server-Tests, goldene Ausgaben, Schlüsselsuche mit gitleaks, Browser-Rauchtest; dieselben Schritte wie die CI in `.github/workflows/pruefung.yml`, Einzelheiten in [docs/VERIFICATION.md](docs/VERIFICATION.md)), Ausgabe im Pull Request.
2. **eine Sicherheitskorrektur ihre Rückbauprobe hat:** Ein Test, der die Lücke zeigt, wird mit der Korrektur grün und ohne sie rot. Beides ausprobieren und im Pull Request nennen.
3. **neue Regeln und Funktionen ihren Test haben** und die goldenen Ausgaben dazu passen ([oben](#damit-der-code-überschaubar-bleibt)).
4. **die Doku der Ein-Quellen-Regel folgt:** Jeder veränderliche Wert (Grenzen, Preise, Testanzahl, Wortzahl, Version) steht an genau einer Stelle. Andere Stellen verweisen darauf oder lassen ihn weg. Die Grenzen stehen in `web/intern/einstellungen.vorlage.php`, die Version in `VERSION`, die fixen Sätze in `lib/regeln/saetze/feste_saetze.php`.
5. **sichtbare Änderungen zuerst gezeigt wurden:** Was man sieht oder spürt (Aussehen, Anordnung, Wortlaut, Ablauf), kommt zuerst als Entwurf oder Bild ins Issue, gebaut wird nach dem Okay.
6. **Änderungen an `prompts/` ihre Wirkung belegen:** Eine Anleitung an die KI wird nur geändert, wenn das eine ganze Art von Fehler behebt, nicht einen einzelnen Fall, und die Wirkung an den Antworten echter KIs gezeigt ist (Entscheidung [Wirkung messen](docs/entscheidungen/wirkung-messen.md)).
7. **keine echten Daten drin sind:** keine echten Namen, Texte oder Fotos von Schülerinnen und Schülern in Issues, Tests, Testfällen, Screenshots oder Beispielen. Erfundene Beispiele sind als erfunden erkennbar.
8. **der Abschnitt „Unveröffentlicht“ im [CHANGELOG](CHANGELOG.md) ergänzt ist**, sofern sich für Nutzende oder Betreibende etwas ändert.

## Sprache und Stil

- Oberfläche, Doku, Kommentare und Commit-Nachrichten auf Deutsch, mit österreichischen Begriffen (Schularbeit, Hausübung, Klasse statt Klassenarbeit, Hausaufgabe, Jahrgang). Bezeichner im Code ebenfalls deutsch, wie im Bestand.
- Kurze Sätze, sachlich. Keine Belehrungen und keine Hinweise auf Beratungsstellen in den Texten für Jugendliche.
- Commit-Nachrichten: eine Zeile mit Bereich und Inhalt, etwa `Server: Siegel über den Verlauf, Begrenzung je Absender`, bei Bedarf darunter ein Absatz zum Warum. Ein Commit, eine Sache.
- PHP: `declare(strict_types=1)`, keine Sprachmerkmale über PHP 8.1 hinaus, keine Zusatzpakete.
- Python: nur Standardbibliothek, Aufruf mit `python3 -I`.

## Pull Requests

Die Vorlage fragt die Punkte der Definition of Done ab. Kleine Pull Requests werden schneller durchgesehen als große. Was ein Pull Request ändert, sollte der Text sagen; was er bewusst nicht ändert, auch.

## Version und Ausgabe

Ausgaben macht der Projektinhaber, Ablauf in [docs/VEROEFFENTLICHEN.md](docs/VEROEFFENTLICHEN.md). Eine Ausgabe bekommt einen Tag `vX.Y.Z`. Dazu werden `VERSION`, der Kopf von `CHANGELOG.md` und `version` in `CITATION.cff` gemeinsam angehoben; `CITATION.cff` ist die einzige zweite Stelle mit der Versionsnummer, weil das Format sie verlangt. Ablauf am Server: [docs/RUNBOOK.md](docs/RUNBOOK.md).
