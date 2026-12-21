# Impressum und Datenschutzerklärung anlegen

malziPROMPT bringt Impressum und Datenschutzerklärung als Vorlagen mit: [`web/impressum-vorlage.html`](../web/impressum-vorlage.html) und [`web/datenschutz-vorlage.html`](../web/datenschutz-vorlage.html). Die Angaben zum Betreiber stehen darin als Platzhalter `{{BETREIBER_…}}`. Der Paketbau setzt sie aus einer eigenen Datei ein, die nie ins Repository kommt.

**Verantwortlich bist du, wenn du betreibst.** Die Vorlagen sind für ein eingetragenes Einzelunternehmen in Österreich geschrieben und ersetzen keine Rechtsberatung. Betreibst du die Seite als Verein, Schule, Privatperson oder in einem anderen Land, passt du sie an (Abschnitt 3).

## 1. Deine Angaben eintragen

```bash
mkdir -p privat
cp werkzeuge/betreiber.beispiel.json privat/betreiber.json
```

Öffne `privat/betreiber.json` mit einem einfachen Textprogramm und ersetze jeden Beispielwert durch deine Angabe. `privat/` steht in `.gitignore`. So landen Adresse, Telefonnummer oder UID nie im Repository; ein Riegel der Prüfkette sucht dort zusätzlich nach echt aussehenden Nummern.

| Schlüssel | Steht im Impressum | Steht in der Datenschutzerklärung |
|---|---|---|
| `BETREIBER_FIRMA` | Wer diese Seite betreibt, Medieninhaber | Wer ist verantwortlich? |
| `BETREIBER_NAME` | nach „Inhaber:“, Medieninhaber | nach „Inhaber:“ |
| `BETREIBER_STRASSE`, `BETREIBER_PLZ_ORT`, `BETREIBER_LAND` | Anschrift | Anschrift |
| `BETREIBER_EMAIL` | E-Mail, als Link | Kontakt, Fragen zum Datenschutz, Deine Rechte |
| `BETREIBER_TELEFON` | Telefon, so wie es angezeigt wird | – |
| `BETREIBER_TELEFON_LINK` | Ziel des Telefon-Links, ohne Leerzeichen, etwa `+43…` | – |
| `BETREIBER_WEB` | Web, als Link (mit `https://`) | – |
| `BETREIBER_GEWERBE`, `BETREIBER_GISA` | Firmendaten: Gewerbe, GISA-Nummer | – |
| `BETREIBER_FIRMENBUCH`, `BETREIBER_FIRMENBUCHGERICHT` | Firmendaten: Firmenbuchnummer und -gericht | – |
| `BETREIBER_UID` | Firmendaten: UID-Nummer | – |
| `BETREIBER_KAMMER`, `BETREIBER_AUFSICHT` | Kammer, Aufsichtsbehörde | – |
| `BETREIBER_GEGENSTAND` | Offenlegung: Unternehmensgegenstand | – |

**Jeder Platzhalter, der in einer Vorlage steht, braucht einen Wert.** Fehlt einer oder ist er leer, bricht der Bau mit „Betreiberdaten unvollständig“ ab. `paket.py --live` verweigert außerdem jeden Wert, der noch dem Beispiel gleicht. Die Werte werden HTML-sicher eingesetzt; Sonderzeichen wie `&` darfst du normal schreiben.

**Ansehen, bevor es live geht:** Erst `python3 -I werkzeuge/paket.py --test`, dann `python3 -I werkzeuge/paket.py`. Der zweite Befehl lässt die Server-Tests laufen und baut danach das Upload-Paket mit deinen Angaben, noch für Suchmaschinen gesperrt. Öffne danach `dist/malziprompt/impressum.html` und `dist/malziprompt/datenschutz.html` im Browser und lies beide ganz durch. Das ruft keine KI auf und kostet nichts.

## 2. Was in den Vorlagen fest steht

Diese Stellen sind Text, keine Platzhalter. Prüfe sie und ändere sie in der Vorlage, wenn sie für dich nicht stimmen.

| Stelle | Vorlage | Was dort steht |
|---|---|---|
| „Stand:“ unter der Überschrift | beide | Datum der Fassung; bei jeder Änderung neu setzen |
| Name des Werkzeugs, Fußzeile mit „powered by malziland“ | beide | malziPROMPT; für deine Fassung dein eigener Name ([TRADEMARK.md](../TRADEMARK.md)) |
| „Inhaber:“, Firmendaten, Berufsrecht nach Gewerbeordnung | Impressum | passt nur für ein Einzelunternehmen mit Gewerbe |
| Grundlegende Richtung | Impressum | Zweck des Werkzeugs |
| Einsatz von künstlicher Intelligenz | Impressum | Anbieter und Modell der KI |
| Anbieter der KI, Ort der Verarbeitung, Aufbewahrung, Training, Vertragspartner im EWR, Unterauftragsverarbeiter | Datenschutz | Claude von Anthropic; nach einem Wechsel des Anbieters oder Modells neu schreiben ([KI.md](KI.md#anbieter-wechseln)) |
| Der Hoster | Datenschutz: „Beim Hoster“, „Wer beteiligt ist“, „Rechtsgrundlagen“ | ein bestimmter Hoster mit Namen und Anschrift; durch deinen ersetzen |
| Wer Zugriffsprotokolle und den Schlüssel des Kurzwerts hat | Datenschutz: „Auf dem Server dieser Seite“, „Beim Hoster“ | nennt den Betreiber von malziprompt.at mit Namen; durch deinen Namen ersetzen |
| Altersgrenze 14 Jahre (§ 4 Abs. 4 DSG) | Datenschutz: „Wer malziPROMPT nutzen darf“, „Rechtsgrundlagen“ | gilt in Österreich; in anderen Ländern gelten andere Grenzen |
| Beschwerde bei der Österreichischen Datenschutzbehörde | Datenschutz: „Deine Rechte“ | gilt in Österreich |
| Rechtsgrundlagen | Datenschutz | Erbringung des Dienstes und berechtigtes Interesse; für deine Lage prüfen |

Nur in Österreich passen damit: die Altersgrenze, die Datenschutzbehörde, das Impressum nach E-Commerce-Gesetz und Mediengesetz und das Berufsrecht nach Gewerbeordnung.

## 3. Wenn du kein Einzelunternehmen bist

Der Bau verlangt nur die Platzhalter, die in der Vorlage stehen. Entfernst du eine Zeile samt Platzhalter, brauchst du den Schlüssel in `privat/betreiber.json` nicht mehr.

- **Verein:** Vereinsname bei `BETREIBER_FIRMA`, statt „Inhaber:“ die Funktion, etwa „Obfrau:“. Firmendaten und Berufsrecht entfernen und die ZVR-Zahl ergänzen; Vereine geben sie nach außen an (§ 18 Vereinsgesetz 2002).
- **Schule oder Behörde:** Schulerhalter und vertretungsbefugte Person eintragen, Firmendaten entfernen. Für öffentliche Stellen können andere Rechtsgrundlagen gelten als in der Vorlage.
- **Privatperson:** Firmendaten und Unternehmensgegenstand entfernen, „Inhaber:“ streichen.

Halte dich beim Ändern an den Text zwischen den Zeichen `<` und `>`: `<p>…</p>` ist ein Absatz, `<dt>…</dt><dd>…</dd>` eine Zeile in den Firmendaten, `<h2>…</h2>` eine Überschrift. Lösche immer ganze Zeilen, nie nur ein Zeichen. Danach neu bauen und die Seiten ansehen (Abschnitt 1).

Deine Änderungen an den Vorlagen sind eigene Commits in deiner Kopie des Repositorys. Bei einem Update führt git sie mit dem neuen Stand zusammen ([Veröffentlichen und aktualisieren](VEROEFFENTLICHEN.md#eine-installation-aktualisieren)). Lies danach beide Seiten noch einmal: Eine neue Version kann Zusagen der Vorlage ändern, und das steht dann im [CHANGELOG](../CHANGELOG.md).

## 4. Was du außerdem selbst erledigst

Verträge zur Auftragsverarbeitung mit Hoster und KI-Anbieter, Ausgabenlimit, Zero Data Retention, Pflichten bei Angeboten für Minderjährige, Auskunftsanfragen: Die Liste mit Gründen steht in [Datenschutz für Betreibende, Abschnitt 5](DATENSCHUTZ-BETREIBER.md#5-was-betreibende-selbst-erledigen). Welche Zusagen der Datenschutzerklärung sich außerhalb des Codes prüfen lassen und wo: [Nachweise, Externe Kontrollen](VERIFICATION.md#externe-kontrollen).
