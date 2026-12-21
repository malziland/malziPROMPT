# Betrieb: bauen, hochladen, nachmessen, zurück

Für den Betrieb einer Installation auf einem Apache-Webspace mit PHP, ohne Datenbank. Wer eine eigene Installation aufsetzt, beginnt mit [SELF-HOSTING.md](SELF-HOSTING.md) und nutzt danach diese Seite.

Die Befehle unten verwenden die Adresse der eigenen Installation als Variable:

```bash
ADRESSE=https://example.org      # eigene Adresse, ohne Schrägstrich am Ende
```

Wer betreibt, legt fest, wer hochladen, live schalten und löschen darf. Diese Seite beschreibt, wie es geht.

| Anlass | Abschnitte |
|---|---|
| Neue Fassung ausliefern | [1 Paket bauen](#1-paket-bauen), [4 Hochladen](#4-hochladen), [5 Nachmessen](#5-nachmessen) |
| Schlüssel eintragen oder wechseln | [2 Schlüssel](#2-schlüssel-eintragen) |
| Grenzen, Modell oder Workshop-Codes ändern | [3 Einstellungen](#3-einstellungen) |
| Etwas geht schief | [8 Notschalter](#8-notschalter), [6 Zurück](#6-zurück-auf-die-vorige-fassung) |
| Laufender Betrieb | [7 Kosten](#7-kosten-beobachten), [9 Gespeichertes](#9-was-gespeichert-wird), [Wiedervorlage](#wiedervorlage) |

Die Werte aller Grenzen und Schalter stehen mit Erklärung in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php); hier stehen nur ihre Namen.

## 1. Paket bauen

Am eigenen Rechner im Repository:

```bash
git status                                   # muss sauber sein, sonst verweigert --live
python3 -I werkzeuge/paket.py --live         # Testpaket, Server-Tests, dann dist/malziprompt/ ohne noindex
```

- Ohne `--live` entsteht dasselbe Paket mit `noindex` (Suchmaschinen nehmen die Seite nicht auf), etwa für eine Probe am Server vor dem Livegang.
- Sind die Server-Tests rot, entsteht kein Upload-Paket.
- Schlüssel und `einstellungen.php` übernimmt `paket.py` aus dem früheren Bau in `dist/malziprompt/`. Zähler und Siegel-Geheimnis (`intern/daten/`) kommen nie ins Paket.

Was im Paket liegt: [ARCHITECTURE.md, Dateien am Server](ARCHITECTURE.md#dateien-am-server). Wie es gebaut wird: [ARCHITECTURE.md, Paketbau](ARCHITECTURE.md#paketbau).

## 2. Schlüssel eintragen

Einmalig, und wieder, wenn der Schlüssel gewechselt wird:

```bash
zsh werkzeuge/schluessel_eintragen.sh claude     # Vorgabe: Anthropic
zsh werkzeuge/schluessel_eintragen.sh mistral    # Rückfall Mistral, und für den Ablauf-Simulator mit echter KI
```

Ohne Angabe nimmt das Werkzeug `claude`; für Mistral den Anbieter dazuschreiben. Der Schlüssel wird verdeckt eingefügt; einen Claude-Schlüssel nimmt das Werkzeug nur an, wenn er mit `sk-ant-` beginnt.

| Anbieter | Dateien (Rechte 600) | Konsole |
|---|---|---|
| Anthropic | `geheim/schluessel.php`, `dist/malziprompt/intern/schluessel.php` | platform.claude.com |
| Mistral | `geheim/schluessel_mistral.php`, `dist/malziprompt/intern/schluessel_mistral.php` | console.mistral.ai |

- Die Datei unter `geheim/` braucht `tests/lauf.php`. Dort spielt immer Mistral die simulierte Person, auch wenn Claude die Fragen stellt.
- Beim Wechsel zuerst den neuen Schlüssel eintragen und hochladen, dann den alten in der Konsole löschen.
- Gehört der Schlüssel der ganzen Organisation statt einem Arbeitsbereich, braucht der Server zusätzlich `claude_arbeitsbereich` (Abschnitt 3).
- Den Schlüssel nie in einen Chat, eine Mail oder ein Issue kopieren.

## 3. Einstellungen

Ohne eigene Datei gelten die Werte der Vorlage. Abweichen: in `dist/malziprompt/intern/` die Datei `einstellungen.vorlage.php` kopieren, die Kopie `einstellungen.php` nennen und dort ändern. `paket.py` übernimmt sie bei jedem Neubau; ein Update ersetzt nur die Vorlage.

Die Kennung des Arbeitsbereichs (`claude_arbeitsbereich`) steht nur in `intern/einstellungen.php` am Server, nicht im Repository.

**Anbieter oder Modell wechseln.** Datenschutzerklärung, Impressum, Infoteil und `llms.txt` nennen Claude Haiku (Entscheidung [KI-Anbieter](entscheidungen/ki-anbieter.md)). Wer auf Claude Sonnet oder auf Mistral umstellt, ändert diese Texte mit; die Schritte stehen in [KI.md](KI.md#anbieter-wechseln). Bei Sonnet dazu `herkunft_tageslimit_eur` prüfen: Mit Sonnet reserviert der Schluss ein Vielfaches. `paket.py` warnt, wenn `einstellungen.php` auf Mistral steht.

**Workshop-Code einschalten.** In `einstellungen.php` `code_pflicht` auf `true` stellen und unter `codes` je Code den letzten gültigen Tag und die Höchstzahl an Bauten eintragen (Beispiel in der Vorlage).

- Codes nehmen, die man nicht leicht errät.
- Die Seite fragt den Code nur, wenn der Server ihn verlangt, und merkt ihn sich auf dem Gerät.
- Ist die Höchstzahl an Bauten erreicht, darf ein schon begonnener Bau noch fertig werden. Ein abgelaufener Code gilt sofort nicht mehr.

## 4. Hochladen

Vorher notieren, welche Fassung läuft (`curl -s $ADRESSE/version.txt`); ihr Commit ist der Rückweg (Abschnitt 6).

1. **Direkt davor neu bauen** (Abschnitt 1) und prüfen: `ls dist/malziprompt/intern/daten` muss „No such file or directory“ melden.
2. Den **Inhalt** von `dist/malziprompt/` per SFTP (zur Not FTP) in das Verzeichnis laden, auf das die eigene Adresse zeigt. Zuerst `intern/` ganz, dann `api.php` und die Seiten.
3. Versteckte Dateien mitnehmen: `.htaccess`, `intern/.htaccess`, `.well-known/`. Manche Programme blenden sie aus.
4. Nachmessen (Abschnitt 5).

**Warum neu bauen:** Ein frisches Paket enthält nie `intern/daten/`, ein Update lässt Zähler und Siegel-Geheimnis am Server also stehen. Lief aber ein lokaler Server auf `dist/malziprompt/` (Test mit echter KI), hat er dort `intern/daten/` angelegt. Käme es mit hoch, ersetzte der Zähler vom eigenen Rechner den Tageszähler mit dem Kostendeckel, und jedes laufende Gespräch würde abgewiesen, weil das Siegel-Geheimnis wechselt.

**Warum `intern/` zuerst:** `api.php` braucht `intern/laden.php`, `intern/regeln/`, `intern/ki/` und `intern/server/`. Fehlt eines davon, antwortet jede Anfrage mit einem Fehler.

**Voraussetzungen am Server:** Die Seite liegt direkt unter der eigenen Adresse, nicht in einem Unterordner, sonst stimmen Sitemap und Suchdaten nicht (dass alle Dateien dieselbe Adresse nennen, prüft `tests/server/47_adresse_der_seite.php`). Der Webserver darf in `intern/` schreiben; `intern/daten/` entsteht beim ersten Aufruf.

**Alte Dateien** bleiben am Server liegen, bis sie jemand löscht. Ein Werkzeug für den Abgleich gibt es nicht; die Liste der Paketdateien gibt `paket.py` am Ende aus.

## 5. Nachmessen

Gleich nach dem Hochladen. Der Test-Server am eigenen Rechner (`php -S`) wertet `.htaccess` nicht aus. Ein lokaler Apache kann sie vorprüfen; die Punkte des Hosters (Module, TLS vor Apache, Zeitgrenzen) zeigt nur der Server selbst.

```bash
curl -s $ADRESSE/version.txt                       # Kennung
git rev-parse --short HEAD                                            # muss zum Commit in version.txt passen
curl -s -o /dev/null -w "%{http_code}\n" $ADRESSE/intern/einstellungen.vorlage.php   # 403
curl -s -o /dev/null -w "%{http_code}\n" $ADRESSE/intern/daten/zaehler.json         # 403
curl -sI $ADRESSE/ | grep -iE "strict-transport|content-security|x-content-type|referrer"
curl -s $ADRESSE/ | grep -o 'rel="canonical" href="[^"]*"'   # die eigene Adresse mit Schrägstrich
curl -sI "http://${ADRESSE#https://}/" | head -3              # 301 auf https
curl -sI $ADRESSE/ | head -1                        # 200, nicht 301 (sonst Umleitung im Kreis)
curl -s -o /dev/null -w "%{http_code}\n" $ADRESSE/.git/config   # 403
curl -s -X POST -H 'Content-Type: application/json' -H "Origin: $ADRESSE" --data '{}' $ADRESSE/api.php   # 400 „format“, kostet nichts
```

| Prüfung | Erwartet | Wenn nicht |
|---|---|---|
| `version.txt` | `malziPROMPT <Version>+<Commit>` ohne `.geaendert` | falsches Paket hochgeladen, neu bauen |
| `intern/` | `403` | **sofort** den Schlüssel in der Konsole des Anbieters löschen (Anthropic, beim Rückfall Mistral), Ursache klären, bevor Jugendliche die Seite nutzen |
| Kopfzeilen | alle vier vorhanden | `mod_headers` beim Hoster prüfen |
| `https://…/` | `200` | `301` heißt: TLS endet vor Apache ohne `X-Forwarded-Proto`. Die Seite ist nicht erreichbar. Die Regel in `.htaccess` an die Angabe des Hosters anpassen |
| versteckter Ordner | `403` | `mod_rewrite` beim Hoster prüfen |
| `api.php` mit `{}` | `400`, Fehlerart `format` | `403` mit `fremd` heißt: Der Server erkennt HTTPS nicht (weder `HTTPS` noch `X-Forwarded-Proto`), und jede Anfrage der Seite scheitert. Beim Hoster erfragen, wie PHP HTTPS erfährt |
| Seite | Startbildschirm „In welche Klasse gehst du?“ | Browser-Konsole und Fehlerprotokoll des Hosters ansehen |
| KI | nach Schule, Klasse und Idee die erste Frage | Fehlerprotokoll: `malziPROMPT: …` |
| Laufzeit | ein ganzer Durchlauf bis zum fertigen Prompt ohne „Die KI hat zu lange gebraucht“ und ohne Fehler 500, 502 oder 504 vom Webserver selbst | siehe „Laufzeit am Webspace“ |

Wer eine eigene Fassung pflegt, datiert danach den Stand im eigenen Änderungsprotokoll.

### Laufzeit am Webspace

Ein Aufruf von `api.php` darf so lange dauern wie `ki_frist_s`, der Schluss mit den Zuordnungen so lange wie `ki_frist_schluss_s`. Der Schluss hat die längere Frist; sie ist für den Webspace maßgeblich. Danach bricht der Server selbst ab. Die Seite wartet noch etwas länger (`SEITE_LUFT_S` in `lib/ki/frage.php`). Der Webspace darf den Aufruf nicht vorher beenden.

| Grenze | Was gelten muss |
|---|---|
| `max_execution_time` | Der Server setzt sie selbst auf die Frist plus Luft zum Abrechnen (`frist_setzen()` in `lib/server/vorgaben.php`). Steht `set_time_limit` in `disable_functions`, muss die PHP-Konfiguration des Hosters mindestens diesen Wert haben. Auf Linux zählt die Wartezeit auf die KI ohnehin nicht mit |
| Zeitgrenze des Webservers für PHP (FastCGI, `request_terminate_timeout` von PHP-FPM, Proxy) | Sie zählt die Wartezeit mit und muss länger sein als die Frist. Den Wert nennt die Doku oder der Support des Hosters |

**Nachweis:** eine Datei mit `<?php phpinfo();` kurz hochladen, `max_execution_time` und `disable_functions` ablesen, Datei sofort wieder löschen. Dann einen Durchlauf mit einer langen Idee machen und die Dauer des Schlussaufrufs in den Entwicklerwerkzeugen des Browsers ablesen.

**Ist eine Grenze kürzer,** `ki_frist_s` und `ki_frist_schluss_s` in einer eigenen `intern/einstellungen.php` darunter setzen. Kürzer geht, länger nicht ([ARCHITECTURE.md, Frist je Aufruf](ARCHITECTURE.md#frist-je-aufruf)).

## 6. Zurück auf die vorige Fassung

Zurück geht es, indem man den Commit der vorigen Fassung in einem eigenen Arbeitsordner baut und hochlädt. Den Commit nennt das `version.txt`, das vor dem Hochladen am Server lag (Abschnitt 4), oder der Tag der Fassung, wenn einer gesetzt ist.

```bash
git worktree add ../malziprompt-zurueck <Commit oder Tag>
cd ../malziprompt-zurueck
zsh werkzeuge/schluessel_eintragen.sh claude       # der neue Ordner hat noch keinen Schlüssel (mistral, wenn die alte Fassung auf Mistral steht)
python3 -I werkzeuge/paket.py --live
```

1. Gibt es am Server eine eigene `intern/einstellungen.php`, sie nach `dist/malziprompt/intern/` mitnehmen.
2. `dist/malziprompt/` aus diesem Ordner hochladen (Abschnitt 4) und nachmessen (Abschnitt 5).
3. Den Ordner mit `git worktree remove ../malziprompt-zurueck` entfernen. Er enthält eine Kopie des Schlüssels.

Zähler und Siegel-Geheimnis bleiben dabei erhalten. Hat die alte Fassung ein anderes Siegel-Format, müssen laufende Gespräche neu beginnen.

## 7. Kosten beobachten

| Wo | Was | Wie oft |
|---|---|---|
| `intern/daten/zaehler.json` (per FTP herunterladen) | Antworten und Euro des Tages, je Code Bauten, Antworten und Euro, gesamt fertige Prompts (`prompts_fertig`) | nach einem Workshop, sonst wöchentlich |
| Konsole von Anthropic (platform.claude.com), Verbrauch | tatsächliche Kosten | monatlich, gegen die Summe der Zähler |
| Konsole von Anthropic, Ausgabenlimit | Monatsbetrag gesetzt | nach jeder Änderung am Konto |
| Fehlerprotokoll des Hosters | Einträge `malziPROMPT: …`; darin darf kein Text aus einem Gespräch stehen | eine Woche nach dem Livegang, dann gelegentlich |

Der Zähler rechnet mit den Preisen je Modell in `CLAUDE_PREISE_USD` (`lib/ki/claude.php`), beim Rückfall mit `MISTRAL_PREISE_USD` (`lib/ki/mistral.php`). Weicht die Rechnung dauerhaft vom Zähler ab, die Preise dort prüfen ([SECURITY-MODEL.md](SECURITY-MODEL.md), Restrisiko 4). Beim Rückfall gelten die Zeilen zur Konsole für die von Mistral.

## 8. Notschalter

| Lage | Handgriff | Wirkung |
|---|---|---|
| Kosten laufen davon, Missbrauch | in `intern/einstellungen.php` am Server `'tagesdeckel_antworten' => 0` | jede Anfrage an die KI bekommt sofort „Für heute ist der Baukasten ausgelastet“, die KI wird nicht gefragt |
| wie oben, ohne Einstellungsdatei | `einstellungen.vorlage.php` als `einstellungen.php` kopieren, dann wie oben | wie oben |
| Schlüssel möglicherweise bekannt geworden | Schlüssel in der Konsole von Anthropic löschen, `intern/schluessel.php` am Server entfernen (beim Rückfall: Konsole von Mistral, `intern/schluessel_mistral.php`) | Seite meldet „noch nicht fertig eingerichtet“; danach neuen Schlüssel eintragen (Abschnitt 2) |
| Ein Workshop-Code wird fremd verbraucht | Code in `einstellungen.php` löschen oder `gueltig_bis` auf gestern | Code geht nicht mehr |
| Nur noch mit Code | `'code_pflicht' => true` und Codes eintragen | offene Nutzung ohne Code endet |
| `zaehler.json` beschädigt (Seite antwortet mit „Gerade geht es nicht“) | `zaehler.json.alt` (zweite Ablage des letzten Stands) über `zaehler.json` kopieren. Nur wenn auch sie fehlt oder kaputt ist: `zaehler.json` löschen; dann beginnen auch die Bauten aller Workshop-Codes und die Zahl fertiger Prompts bei null | Seite geht wieder; Ursache im Fehlerprotokoll suchen |
| Siegel-Geheimnis möglicherweise bekannt geworden | `intern/daten/geheimnis.php` löschen | neues Geheimnis beim nächsten Aufruf; laufende Gespräche beginnen neu |

Zurück in den Normalbetrieb: den alten Wert wieder eintragen. Die Einstellungsdatei wird bei jeder Anfrage neu gelesen; ein Neustart ist nicht nötig.

## 9. Was gespeichert wird

Gespräche werden nicht gespeichert. In `intern/daten/` liegen vier Dateien:

| Datei | Inhalt |
|---|---|
| `zaehler.json` | **je Tag:** Antworten und Euro; je Herkunft ein Kurzwert mit Euro, Aufrufen des Tages und Anfragen der laufenden Minute; je gezähltem Prompt eine Marke gegen Doppelzählung ohne Text (`tag.fertig`). **Je Code:** Name, Bauten, Antworten und Euro. **Gesamt:** fertige Prompts (`prompts_fertig`, auf der Startseite ab `zaehler_schwelle` sichtbar) |
| `zaehler.json.alt` | zweite Ablage des zuletzt geschriebenen Stands, gleicher Inhalt, für den Notschalter in Abschnitt 8 |
| `zaehler.lock` | leere Datei für die Sperre, auch für das erste Anlegen von `geheimnis.php` |
| `geheimnis.php` | Zufallswert für Siegel und Herkunfts-Kurzwerte, beim ersten Aufruf erzeugt |

Beim Schreiben entstehen für Bruchteile einer Sekunde `zaehler.json.neu` und `geheimnis.php.neu`; sie werden sofort umbenannt. Wie gezählt wird: [ARCHITECTURE.md](ARCHITECTURE.md#zähler-reservierung-abrechnung) und [Zähler fertiger Prompts](ARCHITECTURE.md#zähler-fertiger-prompts). Die Zugriffsprotokolle des Webservers legt der Hoster an, nicht malziPROMPT. Was das für den Datenschutz heißt: [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md).

## Wiedervorlage

- **Nach dem ersten Hochladen:** alle Messungen aus Abschnitt 5 und die [externen Kontrollen](VERIFICATION.md#externe-kontrollen).
- **Eine Woche nach dem Livegang:** Fehlerprotokoll, Zähler gegen die Rechnung von Anthropic.
- **Bei jeder Änderung von Modell, Preisen oder Bedingungen beim Anbieter:** Preise in `lib/ki/claude.php` (beim Rückfall `lib/ki/mistral.php`), Altersregel und Wortlaut der Datenschutzerklärung, [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md).
- **Vor jeder Ausgabe mit geänderten Anleitungen in `prompts/`:** die Wirkung an echten KIs prüfen (Entscheidung [Wirkung messen](entscheidungen/wirkung-messen.md)).
- **Nur beim Rückfall Mistral:** Das eingestellte Modell hat ein Abschaltdatum; es steht bei `mistral_modell` in der Einstellungsvorlage. Vorher umstellen und neu messen.
