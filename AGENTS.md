# AGENTS.md – Regeln für Mitwirkende und KI-Assistenten

malziPROMPT: Web-Werkzeug für Jugendliche, das mit einer KI (Vorgabe Claude Haiku, umschaltbar auf Sonnet oder Mistral; Entscheidung [KI-Anbieter](docs/entscheidungen/ki-anbieter.md)) Schritt für Schritt einen Prompt in sieben Bausteinen baut. PHP 8.5+ ohne Composer und ohne Datenbank auf einfachem Webspace; Bauwerkzeuge in Python (nur Standardbibliothek). Oberfläche, Doku, Kommentare und Commits auf Deutsch.

Diese Regeln gelten für Menschen und KI-Assistenten gleich. Wie man beiträgt, steht in [CONTRIBUTING.md](CONTRIBUTING.md).

## Befehle

```bash
python3 -I werkzeuge/paket.py --test             # Testpaket dist/malziprompt-test/ (Schein-KI, kostenlos)
php tests/lauf_alle.php                          # Server-Tests; bricht ab, wenn das Testpaket nicht zum Quellstand passt
sh werkzeuge/pruefkette.sh                       # alles wie in der CI: php -l, Riegel, PHPStan, Pakete, Tests, goldene Ausgaben, gitleaks, Browser-Rauchtest
python3 -I werkzeuge/paket.py                    # Upload-Paket dist/malziprompt/ (noindex), nur bei grünen Tests
python3 -I werkzeuge/paket.py --live             # Upload-Paket ohne noindex, nur mit sauberem Arbeitsbaum und privat/betreiber.json
php -S localhost:8765 -t dist/malziprompt-test   # lokal ausprobieren mit Schein-KI
PB_TROCKEN=1 php tests/lauf.php 1                # Ablauf-Simulator mit Schein-KI, kostenlos
```

Nach jeder Änderung an einer Quelle des Pakets (`web/`, `lib/`, `prompts/`, `assets/` und die Dateien in `QUELLDATEIEN`, Liste in `werkzeuge/paket.py`) zuerst das Testpaket neu bauen, sonst verweigern die Tests den Lauf.

## Unverhandelbare Regeln

1. **Schlüssel nie lesen, nie ausgeben.** `geheim/` und `dist/*/intern/schluessel*.php` nicht öffnen, nicht anzeigen, nicht in Befehle, Logs, Commits oder Antworten kopieren. Schlüssel trägt nur der Mensch ein: `zsh werkzeuge/schluessel_eintragen.sh claude` für die Vorgabe, `… mistral` für den Rückfall (verdeckte Eingabe). Dasselbe gilt für `privat/betreiber.json` und `intern/einstellungen.php`.
2. **Keine Kosten ohne Auftrag.** `tests/lauf.php` mit echter KI und `-t dist/malziprompt` kosten beim Anbieter Geld und laufen nur, wenn der Mensch es ausdrücklich verlangt. Für alles andere: Schein-KI, Wiedergabe und Attrappe.
3. **Tests vor jedem Commit.** `sh werkzeuge/pruefkette.sh` muss grün sein; Ergebnis mit Befehl, Stand und wörtlicher Ausgabe nennen. Keine Behauptung „grün“ ohne echten Lauf.
4. **Kein Push, kein Merge, kein Tag, kein Upload, kein Löschen** ohne ausdrücklichen Auftrag des Menschen. Lokale Commits sind erlaubt.
5. **Sichtbares zuerst zeigen.** Alles, was man sieht oder spürt (Aussehen, Anordnung, Wortlaut, Ablauf), zuerst als Entwurf in den Farben und Schriften des Projekts zeigen; gebaut wird erst nach dem Okay.
6. **Ein-Quellen-Regel.** Jeder veränderliche Wert steht an genau einer Stelle: Grenzen und Schalter in `web/intern/einstellungen.vorlage.php`, feste Sätze in `lib/regeln/`, Preise in `lib/ki/mistral.php` und `lib/ki/claude.php`, Version in `VERSION`. Doku verweist darauf und schreibt Werte nicht ab. Testanzahl und Wortzahl des System-Prompts nie in die Doku schreiben.
7. **Keine echten Daten von Jugendlichen** in Tests, Testfällen, Issues oder Beispielen.
8. **Kein Bemuttern.** In Texten für Jugendliche keine Belehrungen, keine Hinweise auf Beratungsstellen, keine erfundenen Schutzregeln.
9. **Ganze Fehlerarten statt Einzelfälle.** Änderungen an `prompts/` oder an der Prüfung in `lib/regeln/` nur, wenn sie eine ganze Art von Fehler erledigen (Stufe, Anzahl, Grundsatz), nie wegen eines einzelnen Falls; die Wirkung zeigt sich an den Antworten echter KIs (Entscheidung [Wirkung messen](docs/entscheidungen/wirkung-messen.md)).
10. **Wirkung gegen die Alltagslage.** Ob malziPROMPT hilft, zeigt nur der Vergleich mit dem Satz, den Jugendliche ohne Werkzeug eintippen, an echten KIs ohne Hinweis zum Nachfragen; Vergleiche nur alt gegen neu belegen keine Wirkung ([docs/WARUM-MALZIPROMPT.md](docs/WARUM-MALZIPROMPT.md)).
11. **Aufbau in kleinen Dateien** (Entscheidung [Aufbau](docs/entscheidungen/aufbau.md)). Höchstens 300 Zeilen je Datei und 50 je Funktion; die Prüfkette sperrt jede Überschreitung (`werkzeuge/riegel/pruefen.py`). Was heute noch größer ist, steht in `werkzeuge/riegel/ausnahmen.json`; die Liste wird nur kürzer (`--nachziehen`), nie von Hand erweitert. Eine neue Datei unter `lib/` kommt in `docs/ARCHITECTURE.md`; eine neue unter `lib/regeln/` auch in die Ladeliste `lib/laden.php`; eine neue Regel kommt in die Datei ihres Themas. Umbau und Inhalt nie im selben Commit.

## Feste Annahmen im Code

Wer von einer dieser Annahmen abweicht, schreibt vorher die genannte Entscheidung in `docs/entscheidungen/` neu und ändert diese Liste und den verlinkten Abschnitt im selben Commit. Baut die Änderung einen gezeigten und bestätigten Entwurf, nennt die Entscheidung die Abweichungen vom Entwurf (auch „keine“). Im Code verweist man mit „Entscheidung <Dateiname ohne .md>“.

**Server** (mehr in `docs/ARCHITECTURE.md`)

- **Nichts speichern.** Das Gespräch wird am Server nie gespeichert und nie protokolliert. Das Fehlerprotokoll bekommt nur Status und Fehlerart (Entscheidung [Datenschutz](docs/entscheidungen/datenschutz.md)).
- **Keine fremden Seiten.** `web/api.php` nimmt nur `Content-Type: application/json` an und lehnt jeden fremden `Origin` ab (`origin_eigen()` in `lib/server/anfrage.php`, mit Schema, Host und Port; Entscheidung [Schutz der Schnittstelle](docs/entscheidungen/schnittstelle.md)).
- **Siegel.** Jede KI-Antwort trägt ein Siegel über Klasse und Verlauf (`siegel()` in `lib/server/siegel.php`). Wer das Format der Nachrichten ändert, ändert das Siegel mit (Entscheidung [Schutz der Schnittstelle](docs/entscheidungen/schnittstelle.md)). → [Siegel](docs/ARCHITECTURE.md#siegel-über-den-verlauf)
- **Kosten.** Vor jeder KI-Anfrage wird reserviert, danach abgerechnet; zurückgebucht wird nur bei klarer Ablehnung des Anbieters (Entscheidung [Schutz der Schnittstelle](docs/entscheidungen/schnittstelle.md)). → [Zähler](docs/ARCHITECTURE.md#zähler-reservierung-abrechnung)
- **Auslieferung.** Ausgeliefert wird nur, was `werkzeuge/paket.py` nach `dist/` baut. Zähler und Siegel-Geheimnis (`intern/daten/`) kommen nie ins Upload-Paket; die Angaben zum Betreiber setzt der Paketbau aus `privat/betreiber.json` ein (Entscheidung [Aufbau](docs/entscheidungen/aufbau.md)). → [Paketbau](docs/ARCHITECTURE.md#paketbau)
- **CSP.** Die Seiten bekommen ihre Content-Security-Policy beim Bauen (`werkzeuge/seiten_bauen.py`) mit dem Hash jedes Skripts. Kein Skript von außen, kein `fetch` an fremde Adressen (Entscheidung [Datenschutz](docs/entscheidungen/datenschutz.md)).

**Ablauf und Fragen**

- **Vier Anfragen, dann der Schluss.** Die KI schlägt nur vor; jede Anfrage startet, sobald ihre tragenden Eingaben feststehen. Den Prompt setzt der Server zusammen, nicht die KI. Seite und `tests/lauf.php` haben denselben Ablauf (Entscheidung [Ablauf](docs/entscheidungen/ablauf.md)). → [Weg eines Prompts](docs/ARCHITECTURE.md#weg-eines-prompts)
- **Fragen nur mit Wirkung.** Eine Frage kommt nur, wenn ihre Antwort das Ergebnis verändert, keine kommt zweimal, auch nicht in anderer Einheit, und gefragt wird nur, was die Person beantworten kann. Was die Frage zur Person (`haengt`) wissen will, hängt von der Art des Ergebnisses ab, die die KI zuerst festlegt (`ERGEBNIS_ARTEN`); der Server streicht, was nicht passt; bei Mail, Bewerbung und anderem Fertigen fragt sie nach der Lage, die im Ergebnis vorkommen muss, bei Rückmeldung und Rechnung gar nicht; der Teil „lage“ von Anfrage 2 startet erst nach den Eckdaten und kennt sie. Ein entfallener Schritt gilt als beantwortet. „Weiß noch nicht“ gilt wie „egal“ (Entscheidung [Fragen](docs/entscheidungen/fragen.md)). → [Fragen](docs/REGELN.md#fragen)
- **Fortschritt** zählt nur vorwärts (Entscheidung [Fragen](docs/entscheidungen/fragen.md)).
- **Klassenwahl.** Alle Schulen und Klassen sind wählbar, auch die Volksschule; Seite und Server haben dieselbe Liste (`klassen_der_schule()`), im Ablauf gibt es keine Altersgrenze. Schreibt ein Elternteil, nennt der Klassen-Satz das Kind (Entscheidung [Klassenwahl und Lehrplan](docs/entscheidungen/klassenwahl-und-lehrplan.md)). → [Klassenwahl und Lehrplan](docs/REGELN.md#klassenwahl-und-lehrplan)
- **Lehrplan.** Anfrage 2 bekommt den Auszug zur Klasse (`lehrplan_auszug()`). Die Herkunft über den Knöpfen setzt nur der Server; eine Fachrichtung wird nie gefragt (Entscheidung [Klassenwahl und Lehrplan](docs/entscheidungen/klassenwahl-und-lehrplan.md)). → [Klassenwahl und Lehrplan](docs/REGELN.md#klassenwahl-und-lehrplan)
- **Antwortformate.** Claude bekommt bei Anfrage 1 bis 4 immer das feste Format seiner Gruppe, byte-gleich, dazu die Zeile `ANTWORTFORMAT:`. Geprüft wird gegen das einzelne Format (`schema_fuer()`); nur Mistral bekommt dieses direkt (Entscheidung [Aufbau](docs/entscheidungen/aufbau.md)). → [Antwortformate](docs/REGELN.md#antwortformate)

**Prompt**

- **Grundsätze statt Wortregeln.** Keine Wortregeln gegen einzelne Formulierungen dazubauen. Alle Prüfungen urteilen nach derselben Definition (Entscheidung [Nichts geht verloren](docs/entscheidungen/nichts-geht-verloren.md)). → [Grundsätze](docs/REGELN.md#grundsätze)
- **Feste Sätze und angetippte Prüfpunkte** setzt immer der Server, wörtlich; ein fester Satz passt für jede Zahl. Ein angetippter Punkt fällt nur weg, wenn die Zuordnung ihn in `passt_weg` nennt. Der Satz zur Ausgabe kommt zuletzt in FORM (Entscheidung [PASST WENN](docs/entscheidungen/passt-wenn.md)). → [Feste Sätze](docs/REGELN.md#feste-sätze), [PASST WENN](docs/REGELN.md#passt-wenn)
- **ERST FRAGEN** ist immer `FIXSATZ_ERST_FRAGEN`, außer die Person hat selbst einen Wunsch dazu getippt. Offene Fragen aus dem Ablauf kommen nicht als Frage an die Antwort-KI (Entscheidung [Sieben Bausteine](docs/entscheidungen/sieben-bausteine.md)). → [ERST FRAGEN](docs/REGELN.md#erst-fragen)
- **Eckdaten.** Ein Eckdatum ist Frage, Sache und Wert; sein Bezug bestimmt Baustein und Satz. Jeder Wert steht genau einmal im Prompt, die spätere eigene Angabe gilt. Die Eckdaten-Seite entfällt nie; neben gezielten Fragen steht immer die offene nach weiteren Zahlen und Terminen (Entscheidung [Eckdaten und FORM](docs/entscheidungen/eckdaten-und-form.md)). → [Eckdaten](docs/REGELN.md#eckdaten)
- **Eigenes Material** erkennt der Server nach Grundsatz, nicht nach einer Liste von Dingen (`material_eigen()`). Nach einem Blatt fragt die Seite höchstens einmal, und nur bei einer Angabe der Schule (Entscheidung [Entscheidung und Material](docs/entscheidungen/entscheidung-und-material.md)). → [Material](docs/REGELN.md#material-und-angabe-der-schule)
- **Der Server schreibt keinen Satz der KI um** und hängt nichts an. Er streicht nur ganze beanstandete Sätze und fragt höchstens einmal nach. Ausnahmen: die Zahl zu einem Eckdatum (`eckdaten_zahlen_tauschen()`) und ein sicher umstellbarer Nebensatz (`passt_hauptsatz()`) (Entscheidung [Eckdaten und FORM](docs/entscheidungen/eckdaten-und-form.md)). → [Zuordnung](docs/REGELN.md#zuordnung)
- **Immer ein Prompt.** Die Zuordnung gilt auch mit hartem Mangel; die Fassung ohne KI (`prompt_bauen()`) gilt nur, wenn keine Antwort alle Bausteine hat (Entscheidung [Ablauf](docs/entscheidungen/ablauf.md)). Was hart ist, steht unter [Hart oder weich](docs/REGELN.md#hart-oder-weich).
- **Getipptes kommt an.** Fehlt es nach der Nachfrage noch und liest es sich als Satz, setzt der Server es wortgleich als Zitat ein (`getippt_einsetzen()`, Entscheidung [Nichts geht verloren](docs/entscheidungen/nichts-geht-verloren.md)). → [Getipptes](docs/REGELN.md#getipptes)
- **Fachwissen der KI** (`fachwissen`) ist von der Prüfung auf Erfundenes ausgenommen und belegt darum nichts der Person. Auch ein Satz im Feld `fehlt` belegt nichts; liegt etwas unter dem Prompt, fehlt nichts, weder es selbst noch ein Teil oder Wert daraus (Entscheidung [Sieben Bausteine](docs/entscheidungen/sieben-bausteine.md)). → [Was die KI schreibt](docs/REGELN.md#was-die-ki-schreibt)
- **Konzepttreue.** `konzept_maengel()` gibt nur Vermerke; eine Prüfung durch die KI gibt es nicht (Entscheidung [Sieben Bausteine](docs/entscheidungen/sieben-bausteine.md)). → [Baustein-Konzept](docs/REGELN.md#baustein-konzept)
- **Lockern nur mit Beleg.** Wer eine Prüfung lockert, zeigt danach die Wirkung an den Antworten echter KIs (Entscheidung [Wirkung messen](docs/entscheidungen/wirkung-messen.md)).

## Doku

| Thema | Datei |
|---|---|
| Aufbau, Dateien, „Wo ändere ich was?“ | `docs/ARCHITECTURE.md` |
| Regeln für Fragen, Vorschläge und Prompt | `docs/REGELN.md` |
| Entscheidungen und ihre Gründe | `docs/entscheidungen/` |
| KI und Anbieter | `docs/KI.md` |
| Betrieb | `docs/RUNBOOK.md` |
| Eigene Installation | `docs/SELF-HOSTING.md` |
| Sicherheit | `docs/SECURITY-MODEL.md` |
| Nachweise | `docs/VERIFICATION.md` |
| Beiträge | `CONTRIBUTING.md` |
