# Häufige Fragen

Kurze Antworten. Was eine Installation genau zusagt, steht in ihrer Datenschutzerklärung; was die Software tut, in den [Anleitungen](README.md).

## Beim Bauen eines Prompts

**Brauche ich ein Konto?** Nein. Es gibt kein Konto, keine Anmeldung und keine Cookies.

**Kostet es etwas?** Auf malziprompt.at nicht. Wer malziPROMPT selbst betreibt, zahlt den KI-Anbieter selbst (siehe [Betrieb](#betrieb)).

**Wo verwende ich den fertigen Prompt?** In deiner eigenen KI, etwa ChatGPT, Gemini, Claude, Copilot oder Le Chat von Mistral: kopieren, einfügen, abschicken. malziPROMPT führt den Prompt nie selbst aus.

**Ich habe eigenes Material, etwa einen Text oder ein Foto vom Arbeitsblatt.** Die Seite nimmt keine Dateien an. Erwähnst du im Gespräch eigenes Material, sagt dir die Seite, dass es unter den Prompt kommt: Du fügst es in deiner KI unter dem Prompt ein.

**Was passiert, wenn ich die Seite neu lade oder den Tab schließe?** Neu laden geht: Das Gespräch liegt im Browser-Tab und geht weiter. Schließt du den Tab, ist es weg.

**Was passiert mit dem, was ich eintippe?** Es geht über den Server der Seite an die KI, die die Fragen stellt. Der Server reicht es nur durch und speichert es nicht. Was der KI-Anbieter wie lange aufhebt, steht in der Datenschutzerklärung der Seite. Namen und Privates braucht ein guter Prompt nicht.

**Ab welchem Alter?** Das legt die Datenschutzerklärung der jeweiligen Installation fest. Die Vorlage im Repository sagt: ab 14 Jahren selbst, für Jüngere bedient ein Elternteil die Seite. Deshalb lassen sich auch Volksschule und Unterstufe wählen.

**Die Seite fragt nach einem Code.** Dann nimmt diese Installation nur Gruppen mit einem Workshop-Code an. Den Code bekommst du von deiner Lehrkraft oder der Workshop-Leitung. Dein Browser merkt ihn sich.

**Die Seite sagt „Für heute ist Schluss“.** Jede Installation hat eine Obergrenze pro Tag, damit die Kosten im Rahmen bleiben. Am nächsten Tag geht es weiter. „Von hier aus ist für heute genug gebaut“ heißt: Von diesem Internetanschluss kam heute schon viel, oft weil eine ganze Schule über dieselbe Adresse ins Netz geht.

**Es dauert lange, dann kommt „Nochmal versuchen“.** Die KI hat nicht rechtzeitig geantwortet. Deine Idee und deine Antworten bleiben, ein Klick schickt die Anfrage noch einmal.

**Kann der Prompt Fehler haben?** Ja. Die KI kann sich irren oder einen Vorschlag daneben setzen. Lies den fertigen Prompt einmal durch, bevor du ihn verwendest. Feste Sätze und die Prüfung, dass nichts von deinen Angaben verloren geht, kommen vom Server, nicht von der KI ([KI in malziPROMPT](KI.md)).

**Geht es auch auf Englisch?** Die Seite ist nur auf Deutsch. In welcher Sprache die KI später antworten soll, kannst du im Gespräch angeben.

**Wem gehört der fertige Prompt?** Dir. Mehr dazu in den [Lizenzen](LIZENZEN.md#was-die-ki-schreibt).

## Im Unterricht und im Workshop

**Sehe ich, was meine Klasse eingetippt hat?** Nein. Am Server wird kein Gespräch gespeichert, auch nicht für Lehrkräfte oder Betreibende.

**Reicht es für eine ganze Klasse?** Ja, solange die Tagesgrenzen der Installation nicht erreicht sind. Weil eine Schule oft über eine einzige Adresse ins Netz geht, gibt es neben der gemeinsamen Grenze eine je Absender. Für Workshops kann, wer betreibt, Workshop-Codes mit eigenem Kontingent vergeben ([Selbst hosten, Abschnitt 4](SELF-HOSTING.md#4-einstellungen)).

**Passt es zum Lehrplan?** Fragt die KI nach dem Stoff, kommen ihre Vorschläge aus Auszügen der österreichischen Lehrpläne zur gewählten Klasse ([Lehrplandaten](lehrplaene/README.md)). Für Berufsschulen und Fachschulen gibt es keine Lehrplandaten; dann geht es ohne.

**Gibt es Unterlagen für den Unterricht?** Ja, eine Kurzanleitung und ein Handbuch als PDF, verlinkt in der Fußzeile der Seite.

## Betrieb

**Was brauche ich für eine eigene Installation?** Einen Webspace mit PHP 8.5 oder neuer, Apache mit `.htaccess` und HTTPS, keine Datenbank. Dazu einen API-Schlüssel bei einem KI-Anbieter und am eigenen Rechner git, Python und PHP zum Bauen. Alles in [Selbst hosten](SELF-HOSTING.md).

**Gibt es eine fertige ZIP-Datei zum Hochladen?** Nein. Das Paket entsteht am eigenen Rechner, weil der Paketbau deine Angaben für Impressum und Datenschutz einsetzt und vorher die Tests laufen lässt. Dafür braucht es ein Terminal. Wenig Erfahrung damit? Ein [KI-Assistent kann dich begleiten](INSTALLATION-MIT-KI.md).

**Was kostet der Betrieb?** Webspace und die Anfragen beim KI-Anbieter. Grenzen für Aufrufe und Euro je Tag, je Absender und je Workshop-Code stehen mit Erklärung in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php). Setz zusätzlich im Konto beim Anbieter ein Ausgabenlimit. Wie du die Kosten beobachtest: [Betrieb, Abschnitt 7](RUNBOOK.md#7-kosten-beobachten).

**Geht es mit einer KI in der EU?** Claude von Anthropic bietet keine Verarbeitung nur in der EU an. Als Rückfall lässt sich Mistral über den EU-Endpunkt einstellen; dann passt du die Datenschutzerklärung an ([KI in malziPROMPT](KI.md#rückfall-mistral)).

**Darf ich den Namen malziPROMPT verwenden?** Für deine Installation nicht: Der Code steht unter MIT, Name, Wortmarke und Icon nicht. Deine Fassung bekommt einen eigenen Namen und ein eigenes Icon ([TRADEMARK.md](../TRADEMARK.md)).

**Wer ist für Impressum und Datenschutzerklärung verantwortlich?** Du, wenn du betreibst. Wie du die Vorlagen anpasst: [Impressum und Datenschutzerklärung](RECHTSTEXTE.md).

**Läuft es mit nginx?** Ja, wenn du die Sperren und Kopfzeilen aus `web/.htaccess` von Hand überträgst. Ohne diese Sperre ist der Ordner `intern/` von außen erreichbar ([Selbst hosten, Voraussetzungen](SELF-HOSTING.md#voraussetzungen)).

**Etwas läuft schief, etwa Kosten oder ein verlorener Schlüssel.** Die Notschalter wirken ohne Neustart: [Betrieb, Abschnitt 8](RUNBOOK.md#8-notschalter).

**Welche Version läuft?** `https://<deine-adresse>/version.txt` nennt Version und Commit. Wie du eine Installation aktualisierst: [Veröffentlichen und aktualisieren](VEROEFFENTLICHEN.md#eine-installation-aktualisieren).

**Darf ich den Code verändern?** Ja, unter der [MIT-Lizenz](../LICENSE). Beiträge zum Projekt selbst sind willkommen: [Mitmachen](../CONTRIBUTING.md).
