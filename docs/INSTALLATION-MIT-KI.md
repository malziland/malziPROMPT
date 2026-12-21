# Installation mit KI-Hilfe

Ein KI-Assistent kann dich durch die ganze Einrichtung aus [Selbst hosten](SELF-HOSTING.md) führen. Ohne Assistent ist jene Seite dieselbe Anleitung.

## Welcher Assistent

- **Am bequemsten:** einer, der im Projektordner auf deinem Rechner Dateien lesen und Befehle ausführen kann, etwa Claude Code. Er passt die Dateien an und lässt Tests und Paketbau selbst laufen.
- **Es geht auch mit einem Chat**, etwa Claude, ChatGPT oder Le Chat. Dann hängst du die Anleitungen an und kopierst die Befehle selbst ins Terminal.

## Mit einem Assistenten im Projektordner

1. Das Repository holen ([Selbst hosten, Abschnitt 1](SELF-HOSTING.md#1-holen-und-ausprobieren)) und den Assistenten im Ordner starten.
2. Diesen Text als erste Nachricht einfügen:

> Ich möchte malziPROMPT auf meinem eigenen Webspace unter meiner eigenen Adresse betreiben und habe wenig technische Erfahrung. Führe mich Schritt für Schritt durch `docs/SELF-HOSTING.md`. Lies vorher `AGENTS.md` und halte dich an die Regeln dort. Erkläre jeden Schritt in einfachen Worten und geh immer nur einen Schritt auf einmal, dann wartest du auf meine Rückmeldung. Frag mich nach allem, was du brauchst: meine Adresse, den Namen für meine Fassung, meine Angaben für Impressum und Datenschutz (`docs/RECHTSTEXTE.md`). Pass die Dateien aus Abschnitt 2 für mich an, zeig mir jede Änderung, bevor du sie speicherst, und führ die Befehle zum Testen und Bauen aus. Den API-Schlüssel tippe ich selbst mit `zsh werkzeuge/schluessel_eintragen.sh claude` ein; frag nie danach und lies keine Schlüsseldatei. Wo ich selbst beim KI-Anbieter oder bei meinem Hoster klicken muss, sag mir genau, wo. Lade nichts hoch und lösch nichts, ohne mich vorher zu fragen. Am Ende prüfen wir gemeinsam die Punkte aus `docs/RUNBOOK.md`, Abschnitt 5.

3. Mitgehen: Fragen beantworten, Änderungen ansehen, Befehle bestätigen.

## Mit einem Chat

1. Hänge diese Dateien an oder kopiere ihren Inhalt in den Chat: [SELF-HOSTING.md](SELF-HOSTING.md), [RECHTSTEXTE.md](RECHTSTEXTE.md), [RUNBOOK.md](RUNBOOK.md) und [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php).
2. Schicke dazu diesen Text:

> Ich möchte malziPROMPT auf meinem eigenen Webspace betreiben und habe wenig technische Erfahrung. Führe mich anhand der angehängten Anleitungen durch. Erkläre immer nur einen Schritt in einfachen Worten, sag mir genau, welchen Befehl ich ins Terminal tippe oder wo ich klicken muss, und warte auf meine Antwort. Frag mich zuerst, welches Betriebssystem ich habe und bei welchem Webhoster ich bin.

## Was du selbst machst

- den API-Schlüssel eintippen, nur mit `werkzeuge/schluessel_eintragen.sh`. **Gib nie einen Schlüssel oder ein Passwort in einen Chat ein**, auch nicht „nur kurz“.
- im Konto beim KI-Anbieter und beim Hoster klicken: Ausgabenlimit, bei Bedarf Zero Data Retention, HTTPS, Adresse
- Impressum und Datenschutzerklärung inhaltlich verantworten
- das Hochladen freigeben

**Was der Assistent übernehmen kann:** Dateien anpassen, Tests laufen lassen, das Paket bauen, Fehlermeldungen deuten, die Messungen nach dem Hochladen ausführen.
