# Aufbau: PHP-Webspace, keine Datenbank, kleine Dateien

## Kontext

malziPROMPT soll an Schulen und in Workshops laufen, betrieben von Einzelpersonen, Vereinen oder kleinen Bildungsanbietern. Die meisten haben nur einen einfachen Webspace mit PHP, kein eigenes Rechenzentrum, keine Datenbank und keine Möglichkeit, Dienste dauerhaft laufen zu lassen. Jede Anfrage an eine KI kostet Geld; wer eine Installation betreibt, muss die Kosten begrenzen können.

Das Regelbuch des Servers ist groß. Ohne Grenze wächst es in wenigen Dateien weiter, bis niemand mehr eine Regel findet oder sicher ändern kann.

## Entscheidung

- **Ein PHP-Webspace genügt.** PHP 8.5 oder neuer mit cURL und OpenSSL, kein Composer, keine Datenbank, kein Dienst im Hintergrund. Einstieg ist eine Datei, [`web/api.php`](../../web/api.php). Zähler und Siegel-Geheimnis liegen als kleine Dateien in `intern/daten/` und werden mit Dateisperre geschrieben.
- **Drei Betriebsarten** über Einstellungen, ohne eigenen Code: offen mit Tagesdeckel, nur mit Workshop-Code (`code_pflicht`, `codes`) oder als eigene Installation mit eigenem Schlüssel. Die Werte stehen nur in [`web/intern/einstellungen.vorlage.php`](../../web/intern/einstellungen.vorlage.php).
- **Ausgeliefert wird ein Paket.** [`werkzeuge/paket.py`](../../werkzeuge/paket.py) baut aus den Quellen den Ordner `dist/malziprompt/` zum Hochladen. Bauwerkzeuge sind Python mit Standardbibliothek; am Server läuft nur PHP.
- **Kleine Dateien.** Höchstens 300 Zeilen je Datei und 50 Zeilen je Funktion, gezählt jede Zeile. Das gilt für PHP, JavaScript, Python, Shell, CSS und HTML-Vorlagen, auch für Tests. Ausgenommen sind Daten (Fallsammlungen, Lehrplandaten) und Doku.
- **Feste Ladeliste.** Das Regelbuch besteht aus Funktionen, nicht aus Klassen. [`lib/laden.php`](../../lib/laden.php) lädt jede Datei unter `lib/` in fester Reihenfolge; jede steht dort genau einmal. Eine neue Regel kommt in die Datei ihres Themas.
- **Statische Prüfung** mit PHPStan nur am Entwicklungsrechner und in der CI, nie am Server und nie im Paket.
- **Feste Antwortformate je Gruppe.** Claude bekommt bei den vier Anfragen eines Prompts immer das feste Format seiner Gruppe (`ANTWORTFORMAT_GRUPPEN`), Byte für Byte gleich. Jedes andere Format würde die lange Anleitung bei jeder Anfrage neu in den Zwischenspeicher des Anbieters schreiben, statt sie daraus zu lesen; das kostet Zeit und Geld. Welche Felder gelten, nennt eine Zeile `ANTWORTFORMAT:` am Ende der Nachricht. Geprüft wird die Antwort weiter gegen ihr einzelnes Format. Mistral bekommt das einzelne Format direkt.

## Folgen

- Jede Installation läuft auf billigem Webspace und lässt sich durch Hochladen eines Ordners erneuern.
- Es gibt keine Abfragen über mehrere Gespräche, keine Auswertung, keine Konten. Das ist gewollt (Entscheidung [Datenschutz](datenschutz.md)).
- Zähler mit Dateisperre reichen für Schulklassen und Workshops, nicht für sehr hohe Last.
- Eine neue Datei unter `lib/` muss in die Ladeliste und in [ARCHITECTURE.md](../ARCHITECTURE.md); sonst bricht die Prüfkette ab.
- Wer ein Teil-Format ändert, ändert das feste Format seiner Gruppe mit und prüft mit einer echten Anfrage, dass der Anbieter es annimmt; die Attrappe in den Tests prüft das nicht.

## Verworfene Wege

- **Datenbank oder eigener Server-Dienst:** auf einfachem Webspace oft nicht verfügbar, und es gäbe einen Ort, an dem Gespräche liegen könnten.
- **Composer und automatischer Lader:** lädt nur Klassen; das Regelbuch in Klassen umzuschreiben wäre kein mechanisches Verschieben, und am Webspace gäbe es einen Schritt mehr.
- **Große Dateien ohne Sperre teilen:** ohne Riegel wächst die nächste Datei genauso.
- **Ein einziges Antwortformat für alle Anfragen:** Der Anbieter lehnt ein so großes Format ab; optionale Felder statt Möglichkeiten (`anyOf`) hätten erlaubt, Pflichtfelder wegzulassen.

## Wo im Code geprüft

- Längen, Ladeliste, Landkarte in der Doku und Aufrufe der Mustermaschine: [`werkzeuge/riegel/pruefen.py`](../../werkzeuge/riegel/pruefen.py), Ausnahmen nur in [`werkzeuge/riegel/ausnahmen.json`](../../werkzeuge/riegel/ausnahmen.json).
- PHPStan: [`werkzeuge/riegel/phpstan.sh`](../../werkzeuge/riegel/phpstan.sh), Stufe in [`phpstan.neon`](../../phpstan.neon).
- Ladeliste: `LADELISTE`, `SERVERLISTE`, `SCHEINLISTE` in [`lib/laden.php`](../../lib/laden.php); im Paket [`tests/regelbuch_im_paket.php`](../../tests/regelbuch_im_paket.php).
- Paket: [`werkzeuge/paket.py`](../../werkzeuge/paket.py), [`werkzeuge/paket_pruefen.py`](../../werkzeuge/paket_pruefen.py).
- Antwortformate: `ANTWORTFORMAT_GRUPPEN`, `antwortformat_fuer()`, `antwortformat_zeile()` in [`lib/regeln/formate/antwortformate.php`](../../lib/regeln/formate/antwortformate.php); `schema_fuer()` in [`lib/regeln/formate/anfragen.php`](../../lib/regeln/formate/anfragen.php); Test [`tests/server/39_anbieter_claude.php`](../../tests/server/39_anbieter_claude.php).
