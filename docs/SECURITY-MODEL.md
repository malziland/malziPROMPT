# Sicherheitsmodell

Was malziPROMPT schützt, wovor, wodurch, und welche Restrisiken das Projekt bewusst und begründet trägt. Wer eine der Abwägungen unten als Schwäche meldet, findet hier die Begründung, gegen die er argumentieren muss, und die Bedingung, unter der sie neu bewertet wird.

Nachbar-Dokumente: [ARCHITECTURE.md](ARCHITECTURE.md) (Ablauf), [VERIFICATION.md](VERIFICATION.md) (Nachweise), [RUNBOOK.md](RUNBOOK.md) (Betrieb). Meldeweg: [../SECURITY.md](../SECURITY.md). Grenzwerte stehen in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php) und als Konstanten in [`lib/server/`](../lib/server/), nicht hier.

## Schutzgüter (nach Rang)

1. **Eingaben der Jugendlichen.** Freitext von Minderjährigen. Er darf nur an den eingestellten KI-Anbieter gehen und nirgends gespeichert oder protokolliert werden.
2. **Der API-Schlüssel.** Wer ihn hat, kann auf Kosten des Betreibers beliebig viel abfragen.
3. **Das Kostenbudget.** Ein kostenloses Angebot ohne Konto; unbegrenzte KI-Kosten würden den Betrieb beenden.
4. **Verfügbarkeit im Unterricht.** Eine Klasse, die vor einer gesperrten Seite sitzt, ist der teuerste Ausfall.
5. **Verlässlichkeit des fertigen Prompts.** Die fixen Sätze müssen wörtlich drinstehen; sie sind der Lerninhalt.
6. **Glaubwürdigkeit der Zusagen** in Datenschutzerklärung, Infoteil und README.

## Angreifer und Bedrohungen

| Wer | Was | Realistisch? | Hauptgegenmittel |
|---|---|---|---|
| Neugierige Jugendliche | Seite austricksen, Grenzen testen, KI zu anderem bringen | häufig | System-Prompt, festes Antwortformat, Siegel, Grenzen |
| Unbekannte im Netz | Gratis-KI für eigene Zwecke, automatisierte Abfragen | möglich | Tagesdeckel, Euro-Limit, Begrenzung je Absender |
| Störer | Tagesbudget aufbrauchen, damit die Seite für alle zu ist | möglich | Begrenzung je Absender, Workshop-Codes als Umschalter |
| Scanner und Bots | `intern/`, Schlüssel, versteckte Dateien abrufen | täglich | `.htaccess`-Sperren, Schlüssel außerhalb des Browsers |
| Betreiber selbst | Fehler beim Bauen oder Hochladen | möglich | Paketbau nur nach grünen Tests, Versionskennung, Vor-Commit-Sperre, CI |

## Maßnahmen

**Eingaben und Speicherung**
- Kein Konto, keine Cookies, keine Tracker; der Browser verbindet sich nur mit `api.php` (CSP `connect-src 'self'`).
- Das Gespräch liegt im `sessionStorage` des Tabs. Der Server reicht es durch und schreibt es nirgends hin; das Fehlerprotokoll bekommt nur Status und Fehlerart, nie Text aus der Fehlerantwort des Anbieters.
- Die IP-Adresse geht nicht an den Anbieter. Für die Begrenzung je Absender speichert der Server nur einen HMAC-Kurzwert, der täglich wechselt.
- Bilder und andere Blockarten lehnt der Server ab; es gibt keinen Upload.

**Schlüssel**
- Der Schlüssel liegt in `intern/` am Server, nie im Browser, nie im Repository (`.gitignore`, gitleaks in Vor-Commit-Sperre und CI).
- `intern/` ist per `.htaccess` gesperrt; Schlüsseldateien im Paket haben die Rechte 600.
- `display_errors` aus und `zend.exception_ignore_args` an, dazu der Schlüssel-Parameter als `#[\SensitiveParameter]` (wirkt ab PHP 8.2): Der Schlüssel steht in keinem Stacktrace.
- Test-Adressen für die Attrappe (`claude_url`, `mistral_url`) wirken nur für `127.0.0.1` und `localhost`; jedes andere Ziel wird ignoriert, damit der Schlüssel nie woandershin geht als zum eingestellten Anbieter.

**Kosten**
- Tagesdeckel für Aufrufe mit KI und Euro-Limit pro Tag, beide global.
- Vor jeder Anfrage wird die Kosten-Obergrenze unter Dateisperre reserviert; viele gleichzeitige Anfragen können das Limit nicht überholen.
- Zurückgebucht wird nur bei klarer Ablehnung durch den Anbieter.
- Begrenzung je Absender: Euro und Aufrufe pro Tag (beide ohne Code) und Anfragen pro Minute. Bei IPv6 zählt der Anschluss (/64), nicht die einzelne Adresse.
- Deutungen laufen durch dieselben Zähler und dieselbe Reservierung wie jede KI-Anfrage, mit eigener, kleiner Ausgabe-Obergrenze und kurzer Zeitgrenze; abschaltbar mit dem Schalter `deuten`.
- Workshop-Codes (abschaltbar) mit Ablaufdatum, Höchstzahl an Bauten und Antworten je Bau.
- Zähler fail-closed: unlesbar oder nicht schreibbar heißt gesperrt, nicht zurückgesetzt.
- Außerhalb des Repositorys: Ausgabenlimit im Konto des Anbieters (siehe [VERIFICATION.md](VERIFICATION.md)).

**Integrität des Gesprächs**
- Siegel (HMAC-SHA256) über die gewählte Klasse und den Verlauf bis zu jeder KI-Antwort. Erfundene, veränderte oder verpflanzte Antworten werden abgelehnt ([Schutz der Schnittstelle](entscheidungen/schnittstelle.md)).
- Nachrichten streng abwechselnd, Länge und Anzahl begrenzt, keine Zusatzfelder. Steuerzeichen außer Tabulator und Zeilenwechsel nimmt der Server in keinem Text der Person an, weder in Nachrichten noch in Deutung oder Bau (`STEUERZEICHEN`). Die Seite entfernt sie schon beim Tippen und Einfügen.
- Die Klasse ist Pflicht und nur ein Wert aus der festen Klassenwahl (`klasse_gueltig()`); sie kommt nie als freier Text zur KI, und im Bau muss dieselbe stehen ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).
- Nur die eigene Seite fragt: `api.php` nimmt nur `Content-Type: application/json` an (415) und lehnt einen fremden `Origin` ab (403). Eine fremde Seite kann so keine Anfrage über den Browser ihrer Besucher auslösen (CSRF-artiger Kostenmissbrauch).

**Antworten der KI**
- Festes Antwortformat (JSON-Schema, strict) und Prüfung jeder Antwort (`antwort_pruefen()`); unbrauchbare Antworten erreichen die Seite nicht.
- Den fertigen Prompt ordnet und formuliert die KI aus dem Gewählten (Zuordnung, Entscheidung [Sieben Bausteine](entscheidungen/sieben-bausteine.md)). Die festen Sätze setzt immer der Server. Er prüft die Zuordnung und streicht Sätze mit Befund, wo das keinen Inhalt der Person kostet. Nur wenn keine Antwort alle Bausteine hat, setzt er den Prompt selbst zusammen (`prompt_bauen()`). Sonst liefert die KI nur Vorschläge in festen Antwortformaten.
- Alles von der KI wird im Browser maskiert eingesetzt (`esc()`), Skripte laufen nur mit passendem Hash (CSP).
- Die KI hat keine Werkzeuge und löst nichts aus; ihre Antwort wird nur angezeigt.
- Deutungen freier Eingaben ([Ablauf](entscheidungen/ablauf.md)) tragen kein Siegel und verändern keinen Verlauf. Die Anfrage ist in Feldern und Längen begrenzt (`deuten_anfrage_pruefen()`), die Eingabe steht zwischen festen Markierungen, nachgemachte Markierungen werden entfernt. `deutung_pruefen()` lässt nur Nummern innerhalb der Vorschläge, Rücknahmen früherer Schritte und Wörter und Zahlen aus der Eingabe selbst durch; alles andere verwirft der Server und antwortet mit einer Deutung allein aus der Eingabe (`deutung_ersatz()`), nie mit Rohtext.

**Auslieferung**
- `werkzeuge/paket.py` baut das Upload-Paket nur nach grünen Tests, `--live` nur aus sauberem Arbeitsbaum.
- `version.txt` und `generator`-Angabe ordnen jedes Paket einem Commit zu.
- Sicherheits-Kopfzeilen in `web/.htaccess`: HSTS, `nosniff`, `Referrer-Policy: no-referrer`, `frame-ancestors 'none'`, `X-Frame-Options`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`. Kein `X-Powered-By`. Versteckte Ordner und Dateien außer `.well-known` sind gesperrt, auch tiefer im Pfad.

## Bewusste Restrisiken

Diese Punkte sind Entscheidungen, keine Versäumnisse. Jeder nennt den Grund und die Bedingung, unter der er neu bewertet wird.

### 1. CSP mit `style-src 'unsafe-inline'`

Die Seiten tragen ihr CSS inline, samt eingebetteter Schrift, und die Oberfläche setzt Stile direkt. Skripte sind dagegen streng per Hash festgelegt.
*Warum hingenommen:* `unsafe-inline` bei Stilen erlaubt keine Skriptausführung. Ein Angreifer, der HTML einschleusen könnte, könnte höchstens das Aussehen verändern. Alles von der KI läuft durch `esc()`, und der Browser-Rauchtest wird rot, wenn `esc()` nicht mehr maskiert; im Audit wurde an allen `innerHTML`-Stellen kein XSS gefunden.
*Neu bewerten,* sobald irgendwo Inhalt ohne Maskierung als HTML eingesetzt wird oder das CSS ohnehin in eine eigene Datei wandert.

### 2. Kostengrenzen global, nicht pro Person

Tagesdeckel und Euro-Limit gelten für alle zusammen. Wer viele Absender hat (viele IP-Adressen), kann das Tagesbudget aufbrauchen; dann ist die Seite für alle bis zum nächsten Tag zu. Den billigsten Weg dazu, eine fremde Webseite, deren Besucher unbemerkt Anfragen schicken, sperrt der Server: nur JSON und nur der eigene `Origin`.
*Warum hingenommen:* Ohne Konto gibt es keine Person, nach der man zählen könnte, und ein Konto wäre für Jugendliche eine Hürde und ein Datenschutzproblem. Der Schaden ist Verfügbarkeit, nicht Geld: Eine Anfrage startet nur, wenn bisheriger Verbrauch und ihre reservierte Obergrenze zusammen das Euro-Limit des Tages nicht übersteigen. Darüber kommen die Kosten nur, wenn eine Anfrage mehr kostet als ihre geschätzte Obergrenze (siehe 4). Dass eine einzelne Herkunft alles verbraucht, verhindert die Zahl der Aufrufe je Herkunft und Tag (`herkunft_je_tag`); der Euro-Betrag allein tut das bei einem billigen Modell nicht. Für einen geplanten Workshop gibt es die Workshop-Codes.
*Neu bewerten,* sobald ein Aufbrauchen des Tagesbudgets beobachtet wird (Zähler zeigt das Limit früh am Tag erreicht). Dann `code_pflicht` einschalten.

### 3. Begrenzung je Absender hängt an `REMOTE_ADDR`

Eine ganze Schule hinter einer Adresse teilt sich eine Grenze; wer viele Adressen hat, umgeht sie. Ob `REMOTE_ADDR` beim Hoster die Adresse des Browsers oder die eines vorgeschalteten Proxys ist, ist am eigenen Server zu messen (etwa mit einer kurz hochgeladenen Datei, die `REMOTE_ADDR` ausgibt, aufgerufen von zwei bekannten Anschlüssen).
*Warum hingenommen:* Kopfzeilen wie `X-Forwarded-For` kann der Aufrufer selbst setzen; sie wären leichter zu fälschen. Die Grenze soll gewöhnliche Häufung bremsen, die harte Bremse ist das globale Limit.
*Neu bewerten,* wenn sich zeigt, dass alle Anfragen dieselbe Herkunft haben (dann wirkt die Grenze wie ein zweiter Tagesdeckel), oder wenn Klassen gemeldet werden, die ausgesperrt waren.

### 4. Reservierung im Fehlerfall und Schätzung der Obergrenze

Jede KI-Anfrage, auch ein zweiter Versuch, die Nachfrage nach Mängeln und jede Zuordnung, ist vor dem Absenden mit ihrer Obergrenze reserviert; trägt das Limit sie nicht, unterbleibt sie ([ARCHITECTURE.md](ARCHITECTURE.md), Zähler, Reservierung, Abrechnung). Bei Zeitüberschreitung oder unlesbarer Antwort bleibt die volle Reservierung als Kosten stehen, auch wenn der Anbieter weniger oder nichts berechnet hat. Das Limit greift dann früher als nötig. Umgekehrt schätzt die Reservierung die Eingabe-Token aus der Größe in Bytes; bei ungewöhnlichen Eingaben kann die echte Zahl darüber liegen.
*Warum hingenommen:* Lieber zu früh sperren als ein Limit, das sich über abgebrochene Anfragen umgehen lässt. Die Eingabe ist in Zeichen und Bytes begrenzt, eine Überschreitung der Schätzung bleibt klein gegenüber der reservierten Ausgabe.
*Neu bewerten,* wenn der Vergleich von Zähler und Rechnung des Anbieters eine dauerhafte Abweichung zeigt (Wiedervorlage im [RUNBOOK](RUNBOOK.md)).

### 5. Prompt-Injection über Freitext

Jugendliche können versuchen, die KI zu anderem zu bringen: den System-Prompt preisgeben, eine Hausübung lösen, unpassende Inhalte schreiben. Seit [Ablauf](entscheidungen/ablauf.md) geht jede unklare freie Eingabe zusätzlich an die Deutung; eine eingeschleuste Anweisung dort kann die Deutung verbiegen.
*Warum hingenommen:* Freitext ist der Zweck des Werkzeugs. Die Wirkung ist begrenzt: Der System-Prompt verbietet das Ausführen der Aufgabe, das feste Antwortformat lässt nur kurze Felder zu, die Antwort wird geprüft und maskiert angezeigt, die KI hat keine Werkzeuge, und die fixen Sätze setzt der Server. Bei der Deutung lässt der Server nur Nummern der gezeigten Vorschläge, Rücknahmen eigener früherer Schritte und Wörter aus der eigenen Eingabe durch; mehr als die eigene Wahl verändern kann eine verbogene Deutung nicht, und sie trifft nur die Person, die sie eintippt. Der System-Prompt liegt ohnehin offen im Repository, ihn preiszugeben verrät nichts. Kosten deckeln die Grenzen.
*Neu bewerten,* sobald ein Weg bekannt wird, der schädliche Inhalte an Jugendliche liefert, das Antwortformat bricht oder die fixen Sätze verändert.

### 6. Schutz von `intern/` hängt an `.htaccess`

Schlüssel, Einstellungen und Zähler liegen im Web-Verzeichnis und sind nur durch `intern/.htaccess` gesperrt.
*Warum hingenommen:* Einfacher Webspace erlaubt oft keinen Ordner außerhalb des Web-Verzeichnisses. Schlüssel, Einstellungen und Siegel-Geheimnis sind PHP-Dateien, die beim Abruf über PHP nichts ausgeben. Ohne wirksame Sperre lesbar wären `zaehler.json` und `zaehler.json.alt` (Zahlen und Kurzwerte, keine Gespräche) und die ohnehin offenen System-Prompts. Die Sperre wird nach jedem Hochladen gemessen ([RUNBOOK.md](RUNBOOK.md)).
*Neu bewerten,* bei einem Hoster, der Ordner außerhalb des Web-Verzeichnisses erlaubt, oder sobald eine Messung ein anderes Ergebnis als 403 zeigt.

### 7. Workshop-Codes: Bremse nur je Anfrage

Ein falscher Code verzögert die Antwort. Parallele Versuche bremst das nicht, und die Prüfung des Codes kommt vor der Begrenzung je Absender.
*Warum hingenommen:* Codes sind ein Werkzeug für Workshops, kein Passwort; ein erratener Code kostet höchstens dessen Grenzen. Empfohlen sind Codes, die man nicht leicht errät (etwa `LONDON-K7Q4` statt `LONDON7`).
Falsche Codes schreibt der Server nicht ins Fehlerprotokoll; ein Durchprobieren zeigt sich nur an vielen Aufrufen von `api.php` im Zugriffsprotokoll des Hosters.
*Neu bewerten,* sobald solche Häufungen oder ein fremd verbrauchter Code (Zähler je Code) auffallen.

### 8. Kein Alarm

Es gibt keine automatische Meldung, wenn Limits erreicht werden oder Fehler gehäuft auftreten.
*Warum hingenommen:* Ein-Personen-Betrieb auf einfachem Webspace ohne Zeitsteuerung; die harte Grenze ist das Euro-Limit pro Tag und das Ausgabenlimit beim Anbieter.
*Neu bewerten* bei regelmäßigem Einsatz in Workshops, wenn ein Ausfall unbemerkt bliebe.

### 9. Neues Siegel-Geheimnis beendet laufende Gespräche

Wird `intern/daten/geheimnis.php` gelöscht oder neu erzeugt, sind alle Siegel ungültig; laufende Gespräche müssen neu beginnen.
*Warum hingenommen:* Das ist zugleich der Weg, ein möglicherweise bekannt gewordenes Geheimnis zu wechseln. Es passiert nur durch einen Eingriff am Server.

## Verworfene Maßnahmen

| Maßnahme | Warum nicht |
|---|---|
| Konto oder Anmeldung für Jugendliche | Hürde und zusätzliche Personendaten von Minderjährigen ([Aufbau](entscheidungen/aufbau.md)) |
| IP-Adressen im Klartext speichern | widerspricht der Zusage, keine IP zu speichern; ein Kurzwert reicht für die Begrenzung |
| CAPTCHA | Dienste Dritter im Browser, Hürde für Jugendliche, widerspricht „keine Verbindungen zu Dritten“ |
| Gespräch am Server halten statt Siegel | bräuchte Speicherung der Eingaben ([Schutz der Schnittstelle](entscheidungen/schnittstelle.md)) |

## Pflege

Ein Abschnitt wird angepasst, sobald eine Änderung eine Maßnahme oder eine Begründung ungültig macht. Neue Restrisiken kommen mit Grund und Bedingung zur Neubewertung dazu; erledigte werden gestrichen, nicht als „behoben“ stehen gelassen.
