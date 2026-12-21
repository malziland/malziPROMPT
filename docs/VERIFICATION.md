# Nachweise

Welche Zusage von malziPROMPT womit belegt ist, und was den Nachweis ungültig macht.

Diese Seite nennt keine Ergebnisse und keine Testanzahl. Der aktuelle Stand ergibt sich aus einem frischen Lauf des genannten Befehls oder aus dem letzten Lauf der CI ([`pruefung.yml`](https://github.com/malziland/malziPROMPT/actions/workflows/pruefung.yml)).

| Gesucht | Abschnitt |
|---|---|
| Was läuft automatisch, mit einem Befehl? | [Die Prüfkette](#die-prüfkette) |
| Welcher Test belegt welche Zusage? | [Zusagen im Repository](#zusagen-im-repository) |
| Was nur ein Mensch ansehen kann | [Handprüfungen im Repository](#handprüfungen-im-repository) |
| Was am Server zu messen ist | [Am Server prüfbar](#am-server-prüfbar) |
| Was außerhalb von Code und Server liegt | [Externe Kontrollen](#externe-kontrollen) |
| Ob eine Änderung die Prompts besser macht | [Vorher-nachher-Messung](#vorher-nachher-messung) |

**Für jeden Nachweis gilt:** Er gehört zu genau dem Stand, auf dem er lief. Jede Änderung danach macht ihn ungültig, bis er neu gelaufen ist.

## Die Prüfkette

```bash
sh werkzeuge/pruefkette.sh        # endet mit „PRÜFKETTE GRÜN“ oder bricht beim ersten roten Schritt ab
```

Sie kostet nichts (Schein-KI und Attrappe) und braucht keinen Schlüssel. Nötig sind PHP, Python, git, gitleaks, Chrome, Node und PHPStan; fehlt gitleaks, PHPStan, Chrome oder Node, ist die Kette rot, nicht übersprungen.

| Schritt | Was er nachweist | Einzeln aufrufen | Ungültig oder blind, wenn |
|---|---|---|---|
| 1 PHP-Syntax | keine PHP-Datei hat einen Syntaxfehler, auch noch nicht vorgemerkte | `php -l <Datei>` | er nur auf einer PHP-Version lief; alle unterstützten deckt erst die CI ab |
| 1b Riegel gegen wachsenden Code | Grenzen für Datei- und Funktionslänge, keine tote Funktion, keine direkten Suchmuster im Server-Code, jede Datei in Landkarte und Ladeliste (Entscheidung [Aufbau](entscheidungen/aufbau.md)) | `python3 -I werkzeuge/riegel/pruefen.py`, Gegenprobe `python3 -I werkzeuge/riegel/selbsttest.py` | jemand `werkzeuge/riegel/ausnahmen.json` von Hand erweitert; die Liste darf nur kürzer werden |
| 1b Riegel gegen Privates | keine Entscheidungsnummern alter Art, keine privaten Pfade, nur erlaubte E-Mail-Adressen und Namen, keine Euro-Beträge außerhalb der Kostenrechnung, kein Verweis ins Leere, keine echt aussehenden Betreiberdaten | `python3 -I werkzeuge/riegel/oeffentlich.py`, Gegenprobe mit `--selbsttest` | ein Muster zu eng ist; es findet, was es kennt, nicht jede Art von Privatem |
| 1c PHPStan | der Server-Code hat keine Fehler, die PHPStan auf der Stufe in [`phpstan.neon`](../phpstan.neon) findet | `sh werkzeuge/riegel/phpstan.sh` (einmalig vorher mit `--laden`) | Stufe oder Ausnahmen in `phpstan.neon` gelockert werden; geprüft sind `lib/` und `web/api.php`, nicht die Tests |
| 2 Testpaket und Upload-Paket | beide Pakete lassen sich bauen; im Upload-Paket fehlt nichts, nichts ist zu viel, die Schutzschalter stehen richtig | `python3 -I werkzeuge/paket.py --probe`, `python3 -I werkzeuge/paket_pruefen.py --selbsttest` | das Probe-Paket trägt Beispielwerte; ob die echten Betreiberdaten stimmen, prüft erst `--live` |
| 3 Server-Tests | die Zusagen der Tabellen unten; dazu, dass nicht weniger geprüft wird als verlangt | `php tests/lauf_alle.php`, einzelne Abschnitte `php tests/lauf_alle.php 14 35`; Untergrenzen in `werkzeuge/riegel/sollmenge.py` | nur einzelne Abschnitte liefen |
| 3b Goldene Ausgaben | ein Umbau ändert das Verhalten nicht: Wortlaut des Codes, Ausgaben je Funktion, aufgezeichnete Schulfälle, Server-Antworten ([tests/golden/README.md](../tests/golden/README.md)) | `php tests/golden/code.php`, `pruefen.php`, `wiedergabe.php`, `server.php` | die Aufzeichnung neu erzeugt wird; sie belegt Gleichheit mit dem aufgezeichneten Stand, nicht Richtigkeit |
| 3b Regelbuch im Paket | das Paket enthält den ganzen Server-Code, und der Server findet die Lehrpläne daneben | `php tests/regelbuch_im_paket.php` | das Testpaket älter ist als der Quellstand |
| 4 Geheimnisse | kein Schlüssel im Repository, auch nicht im Verlauf | `gitleaks git . --config .gitleaks.toml --redact` | der Verlauf unvollständig ist (flacher Klon) oder eine Ausnahme in `.gitleaks.toml` zu weit greift; noch nicht eingecheckte Dateien prüft der Vor-Commit-Hook |
| 5 Browser-Rauchtest | die gebaute Seite startet im Browser und der Ablauf geht bis zum fertigen Prompt | `sh tests/rauchtest.sh` | nur Chrome ohne Fenster, gegen die Schein-KI; andere Browser und `.htaccess` prüft er nicht |

**In der CI** läuft dieselbe Kette bei jedem Push und jedem Pull Request auf der kleinsten und der neuesten unterstützten PHP-Version ([`.github/workflows/pruefung.yml`](../.github/workflows/pruefung.yml)). Fremde Actions sind auf einen Commit festgelegt, gitleaks und PHPStan werden gegen eine Prüfsumme geladen.

**Vor jedem Commit** prüft [`.githooks/pre-commit`](../.githooks/pre-commit) die vorgemerkten Dateien auf Syntax und Schlüssel. Der Hook wirkt nur, wenn er in der eigenen Kopie eingeschaltet ist: `git config core.hooksPath .githooks`.

**Alte Pakete fallen auf:** Das Testpaket trägt die Prüfsummen aller Quellen (`intern/quellen.json`, Listen `QUELLORDNER` und `QUELLDATEIEN` in `werkzeuge/paket.py`). `tests/lauf_alle.php` rechnet sie nach und bricht ab, wenn das Paket nicht zum Quellstand passt. Eine Quelle, die auf keiner der Listen steht, fällt nicht auf; derzeit betrifft das einen Teil der Lehrpläne in `docs/lehrplaene/daten/` (Berufsschule, Fachschule, BAfEP, humanberufliche Lehranstalten). Nach einer Änderung dort das Testpaket von Hand neu bauen.

## Zusagen im Repository

Alle Zeilen prüft die Prüfkette; sie werden rot, wenn die Zusage nicht mehr stimmt. Die Zahl nennt den Abschnitt der Server-Tests (`tests/server/<Nr>_….php`), „Browser“ den Rauchtest (`tests/browser/`). Die letzte Spalte sagt, was der Test nicht sieht oder was ihn entwertet.

### Datenschutz und Sicherheit

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Ungültige Anfragen werden abgelehnt (Methode, Größe, Form, Blockarten, Zusatzfelder) | 01 | ein neues Feld ohne Test dazukommt |
| Nur die eigene Seite kann Anfragen auslösen: nur JSON, fremder `Origin` abgelehnt | 01 („Content-Type nicht JSON“, „fremder Origin“); Browser: die eigene Seite kommt durch | der Server HTTPS nicht erkennt; das zeigt erst die Messung am Server |
| Erfundene, veränderte oder verpflanzte KI-Antworten werden abgelehnt | 01 (Siegel), 03 (erfundener Verlauf) | das Format der Nachrichten sich ändert, das Siegel aber nicht |
| Der Zähler enthält kein Gespräch, keine IP-Adresse und kein Siegel-Geheimnis | 01 liest `zaehler.json` nach dem Gespräch; 46 für die Marken fertiger Prompts | der Server an eine neue Stelle schreibt |
| Im Fehlerprotokoll steht kein Text aus der Antwort des Anbieters | 04, 39 | ein neuer `error_log()`-Aufruf Text mitnimmt |
| Der Schlüssel geht nur an den eingestellten Anbieter; fremde Test-Adressen (`mistral_url`, `claude_url`) werden ignoriert | 04, 39 | |
| Ohne Schlüssel keine Details nach außen | 03 | |
| Was die KI liefert, erscheint als Text, nicht als HTML | Browser („esc() maskiert“) | eine Stelle HTML ohne `esc()` einsetzt; geprüft ist die Funktion, nicht jeder Aufruf |
| Nur eigene Skripte laufen in der Seite | Die Content-Security-Policy mit Hash entsteht beim Bauen (`werkzeuge/seiten_bauen.py`); ein falscher Hash lässt den Rauchtest am Start scheitern | indirekt: eine zu weite Regel fiele nicht auf |
| Das Stand-Datum von Datenschutzerklärung und Impressum ist nie älter als ihre letzte Änderung | 19 („Stand-Datum“) gegen `git log` der Vorlage | kein Git da ist; ob der Text inhaltlich stimmt, sieht der Test nicht |

### Kosten und Grenzen

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Tagesdeckel und Euro-Limit halten, auch bei gleichzeitigen Anfragen | 02 | |
| Eine kaputte Zählerdatei sperrt, statt zurückzusetzen | 01 | |
| Begrenzung je Absender (Euro und Aufrufe pro Tag, Anfragen pro Minute), IPv6 nach Anschluss gezählt | 04, 48 | der Hoster für alle dieselbe Adresse meldet (nur am Server sichtbar) |
| Workshop-Codes: Ablauf, Höchstzahl, Groß- und Kleinschreibung | 03 | |
| Vor jeder KI-Anfrage sind ihre Kosten reserviert, auch für Nachfrage und zweiten Versuch; trägt das Limit sie nicht, unterbleibt sie | 29 („Nachfrage reserviert vorher“, „Nachfrage nach nicht prüfbaren Vorschlägen“), 02, 04 | der Anbieter seine Preise ändert; die Preise selbst prüft nur der Vergleich mit der Rechnung |
| Claude: Modell und Aufwand aus den Einstellungen, Preis je Modell (unbekannt: teuerster), kein Ersatzmodell bei Haiku, dieselbe Nachfrage nach Mängeln wie Mistral | 39 gegen eine Attrappe in Claude-Form | der Anbieter seine Schnittstelle ändert |
| Mistral (Rückfall): richtiges Modell, strenges Antwortformat, Kosten richtig, Reservierung bleibt bei Abbruch | 04 gegen dieselbe Attrappe | wie oben |
| Zähler fertiger Prompts: derselbe Verlauf zählt einmal, Schein-KI zählt nicht; unter `zaehler_schwelle` verlässt die Zahl den Server nie, die Seite zeigt den festen Satz | 46 | |

### Frist, Fehler und Wiederholung

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Alle KI-Anfragen eines Aufrufs bleiben in einer Frist; hängt die KI, kommt „zu lange gebraucht“; die Frist lässt sich nur kürzen | 29 („Frist je Aufruf“, „Frist (Code-Prüfung)“, „keine feste Zeitgrenze“) | der Webspace früher abbricht (nur am Server messbar) |
| Unbrauchbare KI-Antwort: genau ein Neuversuch mit derselben Anfrage, nur wenn Frist und Reservierung reichen, beide abgerechnet, Protokoll ohne Text ([Ablauf](entscheidungen/ablauf.md)) | 29 gegen die Attrappe | wie oft es bei der echten KI greift, zeigt nur der Betrieb |
| Die Seite wartet nicht länger als die Frist plus Luft und bietet dann „Nochmal versuchen“ an | 29 („Wartegrenze“) | geprüft ist der Quelltext der Seite, nicht der Ablauf im Browser |
| Fehlerart „format“ und ein kaputter gespeicherter Stand führen zur Idee, nicht in eine Sackgasse | 29 („Fehlerart“, „kaputter gespeicherter Stand“) | wie oben |

### Fragen und Ablauf

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Eine Frage nur, wenn ihre Antwort das Ergebnis verändert, keine zweimal: Umfang nur ohne Größenfrage der Eckdaten, „weiß noch nicht“ wie „egal“, eine Hilfe-Frage, WOZU nur ohne `schon`, PASST WENN ohne Zahl aus FORM und ohne Doppel ([Fragen](entscheidungen/fragen.md)) | 42; Browser (Hilfe-Frage, Umfang nach Redezeit) | ob die echte KI sich daran hält, zeigt nur ein Lauf mit echter KI |
| Keine Frage, deren Antwort feststeht: bei eindeutiger Idee keine AUFGABE-Frage (leer nur mit genau einem Vorschlag, „zurück“ führt zur Idee); PASST WENN entfällt ohne drei neue Prüfpunkte, Schluss und Ersatzweg `bauen` nehmen den Bau trotzdem an ([Fragen](entscheidungen/fragen.md)) | 45 (mit trockenem Lauf von `tests/lauf.php`); Browser (eindeutige Idee, leere PASST-WENN-Frage) | wie oben |
| Die Eckdaten-Seite entfällt nie; der Umfang ist ohne Größenfrage eine eigene Einzelwahl; offen gelassene Eckdaten-Fragen erfährt Anfrage 3 | 30 („N4“, „N5“, „N7“); Browser | |
| Die Inhalte-Frage wiederholt nie die Lücke; die offene Inhalte-Frage steht in `offene_fragen()` im Wortlaut der Seite | 30 („N2“) | |
| PASST WENN kommt erst nach der FORM-Wahl, auf der Seite und im Ablauf-Simulator gleich | 22 („Anfrage 4 (G7)“), 01 (vier Anfragen, Siegel); Browser | |
| Bei einer Entscheidung fragt die Hilfe-Frage nach der Lage, FORM und PASST WENN schlagen eine Abwägung mit Empfehlung vor ([Entscheidung und Material](entscheidungen/entscheidung-und-material.md)) | 20 (Anleitung, Antwortformat, Ablauf der Schein-KI) | |
| Der Fortschrittsring zählt nur vorwärts; ein fester Satz passt für jede Zahl | 19 („Ring“), 26 („Einzahl/Mehrzahl“) | |

### Der fertige Prompt

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Fixe Sätze stehen wörtlich im Prompt, auch wenn die KI sie anders schreibt | 05 (Funktion), 07 (ganzer Durchlauf über den Server) | |
| ERST FRAGEN ist der fixe Satz; nur ein eigener, belegter Wunsch hat Vorrang; offene Fragen des Ablaufs kommen nicht hinein ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)). Welche Fragen offen sind, sagt nur der Ablauf; ein entfallener Schritt gilt als beantwortet ([Fragen](entscheidungen/fragen.md)) | 25 („ERST FRAGEN“, „ERST FRAGEN (G1, G2)“), 05 („Inhalte gesehen und leer“), 27 (Stichwort); Browser („Weiß ich noch nicht“, leere Inhalte) | |
| Auf jedem Weg stehen alle sieben Bausteine da | 42 („Sieben Bausteine“) | |
| Jeder Eckdaten-Wert steht genau einmal im Prompt, im Baustein seines Bezugs; das Gezählte steht in der Frage ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)) | 27 („Eckdaten (G3)“, „Eckdaten-Sätze (G4)“), 30 („N1“); Browser (fertiger Prompt) | |
| Der Server schreibt keinen Satz der KI um und hängt nichts an, außer Getipptem als Zitat, dem Zahltausch bei Eckdaten und dem Umstellen eines Prüfpunkts ([KI.md](KI.md)); eine verlorene Zahl löst die Nachfrage aus und bleibt sonst Befund | 15, 23 und 24 („N3“), 24 und 31 („Widerspruch“), 43 („Getippt, Regel 7“) | |
| Was die Person tippt, kommt an ([Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)): Prüfung je Teilsatz, Regeln 1 bis 7, Hauptweg und Rückfall | 43 („Getippt, Regel“), 15 („Server“) über die Attrappe | jemand anders schreibt als in den Testfällen |
| Eigenes Material erkennt der Server nach Grundsatz; Lage, Anlass und Neuanfertigung bekommen keinen Material-Satz ([Entscheidung und Material](entscheidungen/entscheidung-und-material.md)) | 20 („Material“) | |
| Konzept-Vermerk und Zuordnung urteilen über Gesprächsreste nach derselben Definition | 19, 24 („Gesprächsrest (G5)“) | |

Was die Regeln zum Getippten im Einzelnen verlangen, steht in der Entscheidung [Nichts geht verloren](entscheidungen/nichts-geht-verloren.md) und bei `getippt_fehlende()` in `lib/regeln/getipptes/fehlt.php`.

### Bedienung und Barrierefreiheit

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Die Klassenwahl geht mit Maus und Tastatur | Browser | |
| Fokus am Textfeld sichtbar, Fußzeilen-Links mindestens 24 px hoch (WCAG 2.2 AA) | Browser („Fokus sichtbar“, „mindestens 24“) | |
| Infoteil: „Schließen ✕“ und „Zurück zum Prompt“ schließen ihn und führen zurück zum Ablauf | Browser („Schließen ✕“, „Zurück zum Prompt“) | |
| Warten, neue Frage und Fehler werden für Screenreader angesagt | 29 („Live-Regionen“) | geprüft ist der Quelltext; ob ein Screenreader es vorliest, nicht |
| Sticker-Schrift und Platzhalter haben mindestens 4,5:1 Kontrast | 29 („Kontrast (WCAG“), gerechnet aus den Farben der Seite | andere Farbpaare nimmt der Test nicht |

### Auslieferung und Ablauf-Simulator

| Zusage | Nachweis | Ungültig oder blind, wenn |
|---|---|---|
| Upload-Paket nur aus grünem Stand | `paket.py` lässt die Server-Tests laufen und baut sonst nichts; zu sehen beim Bauen mit `python3 -I werkzeuge/paket.py` | geprüft werden die Server-Tests, nicht die ganze Prüfkette |
| Live-Paket nur aus sauberem Arbeitsbaum und mit Betreiberdaten | `python3 -I werkzeuge/paket.py --live` bricht bei Änderungen oder ohne `privat/betreiber.json` ab | |
| Der Ablauf-Simulator liest Knöpfe der Eckdaten-Seite wie die Seite | 27 („N6“) | |
| Die Wiedergabe im Ablauf-Simulator gibt dieselben Antworten der Person wieder; geänderte Bildschirme und fehlende Schritte werden frisch simuliert und gezählt | 28 | |

Die beiden ersten Zeilen prüft das Bauwerkzeug bei jedem Bau selbst, nicht die Prüfkette.

## Handprüfungen im Repository

Diese Nachweise sind nur so gut wie der Blick dessen, der sie macht. Sie werden nie von selbst rot.

| Zusage | Womit nachprüfen | Ungültig, wenn |
|---|---|---|
| Keine Cookies, keine Tracker, keine Verbindungen zu Dritten | `grep -rnE "cookie\|sendBeacon\|https?://" web/index-vorlage.html web/seite`, Treffer ansehen; dazu `connect-src 'self'` in der gebauten Seite | Seite oder Richtlinie sich ändert |
| Knöpfe einer Auswahl gleich hoch, Überschriften ohne Silbentrennung | Testpaket im Browser ansehen | sich die Gestaltung in `web/seite/` ändert |
| Läufe nebeneinander stören sich nicht: Server-Tests und Rauchtest holen sich je einen freien Port | `sh werkzeuge/pruefkette.sh` zweimal gleichzeitig | sich die Portwahl ändert |
| Der System-Prompt bleibt in der vorgesehenen Länge | `wc -w prompts/system-prompt.txt` vor und nach einer Änderung vergleichen | sich `prompts/` ändert |

## Am Server prüfbar

Nach jedem Hochladen; Befehle, Erwartung und was bei einer Abweichung zu tun ist, stehen in [RUNBOOK.md, Abschnitt 5](RUNBOOK.md#5-nachmessen). Jeder dieser Nachweise gilt nur bis zum nächsten Hochladen oder bis der Hoster etwas umstellt.

| Zusage | Nachweis | Wird von selbst rot |
|---|---|---|
| Am Server läuft der Stand aus dem Repository | `version.txt` gegen den Commit, kein `.geaendert` | ja, beim Vergleich |
| `intern/` und der Zähler sind von außen gesperrt | `403` auf `intern/einstellungen.vorlage.php` und `intern/daten/zaehler.json` | ja, beim Abruf |
| Sicherheits-Kopfzeilen gesetzt | `strict-transport-security`, `x-content-type-options`, `content-security-policy: frame-ancestors 'none'`, `referrer-policy` | ja, beim Abruf |
| Nur HTTPS | `301` von `http://` auf `https://` | ja, beim Abruf |
| Die eigene Seite kommt an `api.php` durch | `400` mit Fehlerart `format` auf eine leere Anfrage | ja, beim Abruf |
| Die KI antwortet | Seite öffnen, Schule und Klasse antippen, eine Idee antippen: nach einigen Sekunden kommt die erste Frage | nein, Handprüfung |
| Einstellungen wie in der Datenschutzerklärung | `intern/einstellungen.php` per FTP ansehen: `anbieter` ist `claude`, `claude_modell` wie in `einstellungen.vorlage.php` (Entscheidung [KI-Anbieter](entscheidungen/ki-anbieter.md)); ohne eigene Datei gilt die Vorlage | nein, Handprüfung |

## Externe Kontrollen

Diese Einstellungen liegen außerhalb des Repositorys. Der Quelltext kann sie weder belegen noch erzwingen; sie werden dort geprüft, wo sie eingestellt sind. Die Datenschutzerklärung stützt sich auf sie. Ungültig wird jede Zeile, sobald der Anbieter seine Bedingungen oder jemand das Konto ändert.

| Kontrolle | Handgriff | Erwartet | Folge, wenn nicht |
|---|---|---|---|
| Anbieter und Modell am Server wie in der Datenschutzerklärung | siehe „Am Server prüfbar“, letzte Zeile | Claude Haiku | Datenschutzerklärung, Impressum und Infoteil falsch |
| Auftragsverarbeitung mit Anthropic | Data Processing Addendum ist laut Commercial Terms (Abschnitt C) Teil des Vertrags; Fundstellen in [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 3 | gilt mit dem Konto | — |
| Kein Training mit API-Daten bei Anthropic | Commercial Terms, Abschnitt B; keine Einstellung im Konto nötig | unverändert in der aktuellen Fassung | Datenschutzerklärung falsch |
| Aufbewahrung bei Anthropic | Privacy Center und „API and data retention“ (Adressen in [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 3); ob Zero Data Retention vereinbart ist, zeigt der Vertrag | ohne ZDR bis zu 30 Tage, wie die Datenschutzerklärung sagt | Datenschutzerklärung falsch |
| Ausgabenlimit bei Anthropic | Konsole von Anthropic (platform.claude.com) | Monatsbetrag gesetzt | keine äußere Bremse, falls im Code etwas schiefgeht |
| Nur beim Rückfall Mistral: Zero Data Retention, kein Training, Ausgabenlimit | admin.mistral.ai › Privacy (ZDR, „Data usage for improving our services“), Konsole von Mistral | wie in [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 4 | Datenschutzerklärung falsch |
| Auftragsverarbeitung mit dem Hoster | AGB oder Vertrag des Hosters | eine Vereinbarung nach Art. 28 DSGVO besteht | Angabe in der Datenschutzerklärung unbelegt |
| Der Webspace wertet `.htaccess` aus | Messungen „Am Server prüfbar“ | `403` für `intern/`, Kopfzeilen da | der Zähler wäre abrufbar, und den Schlüssel schützte nur noch, dass PHP seine Datei ausführt statt ausliefert |
| Laufzeitgrenze des Webspace | [RUNBOOK.md](RUNBOOK.md#laufzeit-am-webspace), „Laufzeit am Webspace“ | Grenzen des Webspace länger als `ki_frist_schluss_s` | der fertige Prompt bricht mit einem Fehler des Webservers ab statt mit „Nochmal versuchen“ |
| Hauptzweig geschützt, Prüfung Pflicht | `gh api repos/malziland/malziPROMPT/branches/main/protection` | Prüfung aus `pruefung.yml` als Pflicht | ein roter Stand kann auf `main` landen |
| Private Vulnerability Reporting an | GitHub › Settings › Code security; lesend: `gh api repos/malziland/malziPROMPT/private-vulnerability-reporting` | eingeschaltet | Meldeweg in SECURITY.md ins Leere |

`zend.exception_ignore_args` (kein Schlüssel im Stacktrace) setzt `api.php` bei jedem Aufruf selbst; eine Einstellung beim Hoster ist dafür nicht nötig.

Die Bedingungen von Anthropic wurden am 14.12.2026 gelesen ([DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 3). Das eigene Konto (Ausgabenlimit, Arbeitsbereich, ZDR) prüft, wer betreibt, im Konto selbst.

## Vorher-nachher-Messung

Ob eine Änderung die fertigen Prompts besser macht, sagt kein Test dieser Seite. Dafür braucht es Antworten echter KIs auf den fertigen Prompt, blind bewertet, gegen den Satz, den Jugendliche ohne Werkzeug eintippen (Entscheidung [Wirkung messen](entscheidungen/wirkung-messen.md)). Die Messwerkzeuge dafür sind nicht Teil dieses Repositorys; die Messung des Betreibers steht in [WARUM-MALZIPROMPT.md](WARUM-MALZIPROMPT.md). Läufe mit echter KI kosten beim eigenen Anbieter Geld und starten nie von selbst.

**Ungültig ist ein Vergleich, wenn**

- der Unterschied nicht über der Streuung aus demselben Aufbau liegt,
- die Bewerter verschiedene Aufträge hatten,
- Prompts aus einer Wiedergabe verglichen werden, obwohl die Änderung die Anfragen an die KI berührt,
- er nur alt gegen neu zeigt und daraus eine Wirkung gegenüber dem Satz ohne malziPROMPT folgen soll; dafür braucht es die Vergleichsbasis ([WARUM-MALZIPROMPT.md](WARUM-MALZIPROMPT.md)).

## Was diese Nachweise nicht abdecken

- **Verhalten der echten KI.** Ob die eingestellte KI die Bausteine einhält, fremde Aufgaben verweigert oder etwas erfindet, sehen Schein-KI und Attrappe nicht. Dafür gibt es den Ablauf-Simulator mit eigenem Schlüssel, `PB_ANBIETER=claude php tests/lauf.php` (kostet beim Anbieter Geld; Aufruf im Kopf von `tests/lauf.php`), und die Messung an echten KIs ([WARUM-MALZIPROMPT.md](WARUM-MALZIPROMPT.md)).
- **Menschen.** Ob Jugendliche und jüngere Kinder die Fragen verstehen, zeigt nur ein Probelauf mit einer Gruppe. Ein echter Screenreader ist noch nicht geprüft.
- **Rechtliche Bewertung.** Die Nachweise zeigen, was die Software tut, nicht, ob das rechtlich trägt.

## Pflege

Eine Zeile wird angepasst, sobald ihr Nachweis durch eine Änderung nicht mehr stimmt. Neue Zusagen in Datenschutzerklärung, Infoteil oder README bekommen hier eine Zeile.
