# Selbst hosten: eine eigene Installation aufsetzen

Diese Anleitung ist für alle, die malziPROMPT auf dem eigenen Webspace mit dem eigenen KI-Schlüssel betreiben wollen, etwa eine Schule, ein Verein oder eine Trainerin. Der Betrieb danach (Updates, Nachmessen, Notschalter) steht in [RUNBOOK.md](RUNBOOK.md).

Wer sich die Einrichtung allein nicht zutraut: [Installation mit KI-Hilfe](INSTALLATION-MIT-KI.md).

> **Name und Icon ersetzen.** Die MIT-Lizenz gilt für den Code, nicht für den Namen malziPROMPT, die Wortmarke und das Icon in `web/icons/` ([TRADEMARK.md](../TRADEMARK.md)). Eine eigene Installation bekommt einen eigenen Namen und ein eigenes Icon.

> **Eigene Rechtstexte.** Impressum und Datenschutzerklärung im Repository sind Vorlagen. Die Angaben zum Betreiber setzt der Paketbau aus einer eigenen Datei ein (Abschnitt 2); den übrigen Text prüft und verantwortet, wer betreibt. Welche Angaben wohin kommen und welche Stellen der Vorlagen du selbst ändern musst: [RECHTSTEXTE.md](RECHTSTEXTE.md). Hinweise zum Datenschutz (keine Rechtsberatung): [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md).

## Voraussetzungen

**Am Webspace**
- PHP 8.5 oder neuer mit den Erweiterungen `curl` und `mbstring`
- Apache, der `.htaccess` auswertet (`mod_authz_core` für die Sperre von `intern/`, `mod_headers` für die Sicherheits-Kopfzeilen, `mod_rewrite` für die Weiterleitung auf HTTPS)
- HTTPS für die eigene Adresse
- Schreibrecht des Webservers im Ordner `intern/`
- keine Datenbank, kein Composer

Läuft der Webspace mit nginx oder einem anderen Server ohne `.htaccess`, muss der Zugriff auf `intern/` und auf versteckte Dateien dort von Hand gesperrt und die Kopfzeilen aus `web/.htaccess` übernommen werden. Ohne diese Sperre ist der Zähler von außen lesbar, und den Schlüssel schützt nur noch, dass PHP seine Datei ausführt statt ausliefert.

**Am eigenen Rechner (zum Bauen)**
- Python 3.9 oder neuer
- PHP 8.5 oder neuer auf der Kommandozeile
- git
- für `werkzeuge/schluessel_eintragen.sh`: zsh (auf dem Mac vorhanden)
- ein FTP- oder SFTP-Programm

**Beim KI-Anbieter**
- ein Konto bei Anthropic mit Zahlungsmittel und ein API-Schlüssel (platform.claude.com); nur wer den Rückfall nutzt: ein Konto bei Mistral (console.mistral.ai)

## 1. Holen und ausprobieren

```bash
git clone https://github.com/malziland/malziPROMPT.git meinprompt
cd meinprompt
python3 -I werkzeuge/paket.py --test             # Testpaket mit Schein-KI
php tests/lauf_alle.php                          # alle Server-Tests, ohne Kosten
php -S localhost:8765 -t dist/malziprompt-test   # im Browser: http://localhost:8765/
```

Die Schein-KI kennt wenige feste Beispiele, erkannt an der Idee; welche, steht im Kopf von [`lib/ki/schein_ki.php`](../lib/ki/schein_ki.php). Damit lässt sich alles ausprobieren, ohne Schlüssel und ohne Kosten. Das Testpaket nie hochladen.

## 2. Name, Adresse und Betreiber anpassen

**Angaben zum Betreiber.** Impressum und Datenschutzerklärung tragen Platzhalter (`{{BETREIBER_…}}`). Die Werte kommen aus `privat/betreiber.json`:

```bash
mkdir -p privat
cp werkzeuge/betreiber.beispiel.json privat/betreiber.json   # dann die eigenen Angaben eintragen
```

`privat/` steht in `.gitignore` und kommt nie ins Repository. Test- und Probepaket nehmen die erfundenen Beispielwerte; `paket.py --live` baut ohne `privat/betreiber.json` nicht. Welcher Schlüssel auf welcher Seite steht und welche Sätze der Vorlagen fest einen Betreiber oder Hoster nennen: [RECHTSTEXTE.md](RECHTSTEXTE.md).

**Name und Adresse.** Diese Dateien nennen malziPROMPT, malziland oder malziprompt.at und müssen angepasst werden:

| Datei | Was |
|---|---|
| `web/index-vorlage.html` | Titel, Beschreibung, `canonical`, Open-Graph-Angaben, JSON-LD (Name, Adresse, Betreiber), Infoteil |
| `web/seite/programm/oberflaeche.js` | Wortmarke im Kopf (`kopf()`) |
| `web/impressum-vorlage.html` | Text des Impressums prüfen; Betreiberangaben kommen aus `privat/betreiber.json` |
| `web/datenschutz-vorlage.html` | Text der Datenschutzerklärung prüfen, vor allem Anbieter und Hoster; Betreiberangaben kommen aus `privat/betreiber.json` |
| `web/manifest.webmanifest` | Name |
| `web/robots.txt`, `web/sitemap.xml` | Adresse |
| `web/llms.txt` | Beschreibung, Adresse, Betreiber |
| `web/.well-known/security.txt` | eigener Kontakt, eigene Adresse, eigenes Ablaufdatum |
| `lib/regeln/deutung/woerter.php` | der feste Satz über den Kacheln der Startseite (`ZAEHLER_SATZ_FEST`): Er nennt die Zahl fertiger Prompts von malziprompt.at |
| `web/icons/` | eigenes Icon in allen Größen (`favicon.svg` ist die Quelle) |
| `web/dokumente/*.pdf` | Begleithefte von malziland mit Marke und Herausgeber: durch eigene ersetzen oder weglassen (Verweise in `web/index-vorlage.html` mitnehmen) |

Mit `grep -rn "malzi" web/` lassen sich die Stellen unter `web/` finden. Die Schrift Poppins und die Lucide-Icons in `assets/` dürfen bleiben (siehe [LIZENZEN.md](LIZENZEN.md)).

Hinweis zu den Icons: `werkzeuge/icons_bauen.py` erwartet derzeit einen Ordner des malziland-Design-Systems. Für ein eigenes Icon die PNG-Dateien mit einem eigenen Werkzeug erzeugen und unter denselben Namen ablegen.

## 3. KI-Anbieter einrichten

Vorgabe ist Claude von Anthropic, Modell Haiku (Entscheidung [KI-Anbieter](entscheidungen/ki-anbieter.md)).

1. Konto unter platform.claude.com anlegen, Zahlungsmittel hinterlegen.
2. API-Schlüssel anlegen. Er wird nur einmal angezeigt. Gehört er der ganzen Organisation, braucht der Server die Kennung des Arbeitsbereichs (`claude_arbeitsbereich`, Abschnitt 4).
3. **Ausgabenlimit** im Konto setzen. Das ist die harte Obergrenze, falls im Code etwas schiefgeht.
4. Training: Anthropic trainiert laut Commercial Terms nicht mit Daten der Schnittstelle; dafür ist keine Einstellung nötig.
5. **Zero Data Retention** beim Vertrieb von Anthropic anfragen, wenn die Datenschutzerklärung zusagen soll, dass Anthropic nichts aufhebt. Ohne ZDR hebt Anthropic Ein- und Ausgaben bis zu 30 Tage auf.
6. Bedingungen, Data Processing Addendum und die Vorgaben für Produkte mit Minderjährigen lesen: [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 3.

**Rückfall Mistral** (nur wer `anbieter` auf `mistral` stellt): Konto unter console.mistral.ai, Ausgabenlimit setzen, unter admin.mistral.ai › Privacy das Training für die API ausschalten und bei Bedarf Zero Data Retention beantragen; Einzelheiten in [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 4.

## 4. Einstellungen

Alle Einstellungen stehen mit Erklärung in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php). Das ist die einzige Quelle für ihre Vorgaben; diese Anleitung nennt nur, was sie bewirken.

| Einstellung | Bewirkt |
|---|---|
| `code_pflicht` | offen für alle mit Tagesdeckel, oder nur mit Workshop-Code |
| `anbieter` | welche KI antwortet: `claude` (Vorgabe) oder `mistral` (Rückfall) |
| `mistral_eu` | Mistral über den EU-Endpunkt `api.eu.mistral.ai` (laut Mistral teurer) |
| `mistral_modell` | welches Mistral-Modell antwortet |
| `mistral_denken` | wie lange das Modell vor jeder Antwort nachdenkt (nur bei Modellen, die denken) |
| `claude_modell` | welches Claude-Modell antwortet (nur bei `anbieter` = `claude`) |
| `claude_aufwand` | wie gründlich Claude nachdenkt: `low`, `medium` oder `high` |
| `claude_aufwand_schritte` | Schritte, bei denen Claude gründlicher nachdenkt als sonst |
| `claude_arbeitsbereich` | Kennung des Arbeitsbereichs, nur bei einem Schlüssel der ganzen Organisation |
| `deuten` | selbst getippte Antworten von der KI deuten lassen, oder nur nach den festen Mustern der Seite |
| `tagesdeckel_antworten` | Aufrufe mit KI pro Kalendertag für alle zusammen |
| `tageslimit_eur` | Euro pro Kalendertag für alle zusammen, `0` = aus |
| `herkunft_tageslimit_eur` | Euro pro Tag je Absender (ohne Code) |
| `herkunft_je_tag` | Aufrufe mit KI pro Tag je Absender, nur ohne Workshop-Code, `0` = aus |
| `herkunft_je_minute` | Anfragen pro Minute je Absender, `0` = aus |
| `codes` | Workshop-Codes mit letztem gültigem Tag und Höchstzahl an Bauten |
| `ki_frist_s` | wie lange ein Aufruf für alle KI-Anfragen zusammen brauchen darf; in `einstellungen.php` nur kürzer |
| `ki_frist_schluss_s` | dasselbe für den Aufruf, der den fertigen Prompt schreibt (bis zu zwei Zuordnungen); in `einstellungen.php` nur kürzer |
| `zaehler_schwelle` | ab wie vielen fertigen Prompts die Startseite die echte Zahl zeigt, darunter den festen Satz |
| `zeitzone` | wann der Tag wechselt |
| `schein_ki` | nur für Tests; am Webspace immer `false` |

Eigene Werte kommen in eine Kopie namens `einstellungen.php` im selben Ordner des gebauten Pakets (`dist/malziprompt/intern/`). Den Ordner gibt es erst nach dem ersten Bauen (Abschnitt 5); danach übernimmt `paket.py` die Datei bei jedem Neubau ([RUNBOOK.md, Abschnitt 3](RUNBOOK.md#3-einstellungen)). Wer den Anbieter oder den Endpunkt ändert, passt die Datenschutzerklärung an.

## 5. Bauen, Schlüssel eintragen, hochladen

```bash
git add -A && git commit -m "Eigene Installation: Name, Adresse, Rechtstexte"
python3 -I werkzeuge/paket.py --live           # nur bei grünen Tests und sauberem Arbeitsbaum
zsh werkzeuge/schluessel_eintragen.sh claude   # Schlüssel verdeckt einfügen (mistral für den Rückfall)
```

Dann den Inhalt von `dist/malziprompt/` in das Verzeichnis der eigenen Adresse hochladen, samt versteckter Dateien. Danach nachmessen wie in [RUNBOOK.md, Abschnitt 5](RUNBOOK.md#5-nachmessen), mit der eigenen Adresse. Besonders wichtig: `intern/` muss `403` liefern.

Lokal mit echter KI ausprobieren (kostet): `php -S localhost:8765 -t dist/malziprompt`. Danach vor dem Hochladen neu bauen: Der lokale Lauf legt in `dist/malziprompt/intern/daten/` eigene Zähler und ein eigenes Siegel-Geheimnis an, die nicht auf den Server gehören ([RUNBOOK.md, Abschnitt 4](RUNBOOK.md#4-hochladen)).

## 6. Updates

Neuen Stand holen (`git pull`), eigene Anpassungen zusammenführen, `python3 -I werkzeuge/paket.py --live`, hochladen, nachmessen. Schlüssel und `einstellungen.php` im Paket bleiben erhalten, `intern/daten/` am Server ebenso. Änderungen stehen im [CHANGELOG](../CHANGELOG.md). Schritt für Schritt: [Eine Installation aktualisieren](VEROEFFENTLICHEN.md#eine-installation-aktualisieren).

## Installation mit KI-Assistent

Ein KI-Assistent kann durch die ganze Einrichtung führen, im Projektordner oder in einem Chat. Die fertigen Texte zum Einfügen und was du dabei selbst erledigst: [INSTALLATION-MIT-KI.md](INSTALLATION-MIT-KI.md).
