# Datenschutz: kein Speichern am Server, kein Konto, keine Tracker

## Kontext

malziPROMPT richtet sich an Jugendliche. Was sie eintippen, kann Persönliches enthalten: Noten, Schwierigkeiten, Namen, Pläne. Ein Werkzeug, das solche Eingaben sammelt, braucht Einwilligungen, Löschfristen und Schutz gegen Abfluss. Wer es an einer Schule einsetzt, will das nicht verantworten müssen.

## Entscheidung

- **Das Gespräch wird am Server nie gespeichert und nie protokolliert.** Jede Anfrage bringt den ganzen bisherigen Verlauf mit; der Server prüft ihn, schickt ihn an die KI und vergisst ihn.
- **Das Fehlerprotokoll bekommt nur Status und Fehlerart**, nie Text der Person oder der KI.
- **Kein Konto, keine Anmeldung, kein Cookie.** Der Stand des Gesprächs mit der gewählten Klasse liegt nur im Browser (`sessionStorage`, endet mit dem Tab). Nur ein eingegebener Workshop-Code bleibt länger im Browser (`localStorage`), damit man ihn nicht jedes Mal neu tippt.
- **Keine Tracker, keine Schriften oder Skripte von fremden Servern.** Die Seiten bringen alles selbst mit; die Content-Security-Policy erlaubt nichts anderes (Entscheidung [Schutz der Schnittstelle](schnittstelle.md)).
- **Am Server liegen nur Zähler:** Kosten und Aufrufe je Tag, je Workshop-Code und je Absender. Der Absender ist ein Kurzwert aus Adresse und Datum (HMAC), nie die Adresse selbst; er gilt nur für einen Tag.
- **Die KI des Anbieters sieht den Verlauf.** Wer eine Installation betreibt, wählt den Anbieter und schließt mit ihm den nötigen Vertrag. Was die Anbieter mit den Daten tun, steht in [KI.md](../KI.md); was ein Betreiber dafür braucht, in [DATENSCHUTZ-BETREIBER.md](../DATENSCHUTZ-BETREIBER.md).

## Folgen

- Es gibt nichts, was man nach einem Gespräch löschen, herausgeben oder verlieren könnte.
- Fehler lassen sich nur an Status und Fehlerart erkennen, nicht am Inhalt. Wer einen Fehler nachstellen will, braucht die Eingaben von der Person selbst oder einen Testfall.
- Ein Neuladen nach dem Schließen des Tabs beginnt von vorn.
- Eine Auswertung, welche Ideen Jugendliche eintippen, ist ausgeschlossen.

## Verworfene Wege

- **Gespräch am Server halten (Sitzung):** bräuchte Speicherung der Eingaben von Minderjährigen.
- **Konten oder Anmeldung:** mehr Daten, mehr Pflichten, und eine Hürde für den Einsatz in der Klasse.
- **Begrenzung je Gerät über Cookie oder Kennung im Browser:** lässt sich löschen, und es gäbe ein Cookie.
- **Webanalyse oder fremde Schriften:** schicken Daten an Dritte und brauchen eine Einwilligung.

## Wo im Code geprüft

- Nur Status und Fehlerart im Protokoll: `fehler()` und `ausnahme_beantworten()` in [`lib/server/fehler.php`](../../lib/server/fehler.php).
- Absender als Kurzwert: `herkunft()` und `anschluss()` in [`lib/server/siegel.php`](../../lib/server/siegel.php).
- Zähler ohne Inhalt: [`lib/server/zaehler.php`](../../lib/server/zaehler.php), [`lib/server/kosten.php`](../../lib/server/kosten.php).
- Stand im Browser: `sitzung` und `dauer` in [`web/seite/programm/zustand.js`](../../web/seite/programm/zustand.js).
- Content-Security-Policy mit Hash je Skript: [`werkzeuge/seiten_bauen.py`](../../werkzeuge/seiten_bauen.py).
- Gitleaks und Paketprüfung in der Prüfkette: [`werkzeuge/pruefkette.sh`](../../werkzeuge/pruefkette.sh), [`werkzeuge/paket_pruefen.py`](../../werkzeuge/paket_pruefen.py).
