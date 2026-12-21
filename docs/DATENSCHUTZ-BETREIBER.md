# Datenschutz für Betreibende

Für alle, die malziPROMPT selbst betreiben, und für alle, die den Datenschutz einer Installation prüfen. Diese Seite sagt, welche Daten malziPROMPT verarbeitet, wo, wie lange, was an den KI-Anbieter geht und was Betreibende selbst erledigen müssen.

> **Keine Rechtsberatung.** Diese Seite beschreibt, was die Software tut, und nennt Stellen in den Bedingungen des KI-Anbieters, die beim Einrichten auffallen. Ob ein Einsatz rechtlich trägt, klären Betreibende selbst, bei Bedarf mit einer Juristin oder einem Juristen.

Die Datenschutzerklärung im Repository ist eine Vorlage ([`web/datenschutz-vorlage.html`](../web/datenschutz-vorlage.html)): Die Angaben zum Verantwortlichen setzt der Paketbau aus einer eigenen Datei ein ([SELF-HOSTING.md](SELF-HOSTING.md), Abschnitt 2). Der übrige Text kann als Ausgangspunkt dienen; die Angaben zu Hoster, Konto beim KI-Anbieter und Rechtsgrundlagen muss prüfen, wer betreibt.

Welcher Anbieter antwortet, legt die Einstellung `anbieter` in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php) fest. Vorgabe ist Claude von Anthropic, das Modell steht in `claude_modell` derselben Datei (Entscheidung [KI-Anbieter](entscheidungen/ki-anbieter.md)). Mistral ist weiter einstellbar (`anbieter` = `mistral`, [`lib/ki/mistral.php`](../lib/ki/mistral.php)); was dann gilt, steht in Abschnitt 4.

## 1. Was wo liegt

| Daten | Ort | Personenbezug | Wie lange |
|---|---|---|---|
| Laufendes Gespräch (Eingaben und KI-Antworten) samt Siegeln, gewählte Klasse (`pb_klasse`), eine getippte Idee bis zur ersten Antwort (`pb_idee`), ein eigener Text, solange seine Deutung läuft (`pb_deuten`) | Browser-Tab (`sessionStorage`) | möglich, je nachdem, was eingetippt wird | bis der Tab geschlossen wird |
| Workshop-Code (nur bei `code_pflicht`) | Browser (`localStorage`) | nein | bis die Websitedaten gelöscht werden |
| Gespräch am Server | nirgends; wird nur an die KI durchgereicht | — | — |
| Zähler: Antworten und Euro je Tag, je Code Bauten, Antworten, Euro | `intern/daten/zaehler.json` | nein | Tageswerte bis zum ersten Zählen an einem der folgenden Tage, Code-Werte bis zum Löschen |
| Zähler: fertige Prompts gesamt (eine Zahl) | `intern/daten/zaehler.json` | nein | bis die Datei gelöscht wird |
| Marke je gezähltem Prompt gegen Doppelzählung (Kurzwert aus dem Siegel, kein Text) | `intern/daten/zaehler.json`, Tagesabschnitt | nein | bis zum ersten Zählen an einem der folgenden Tage |
| Kurzwert je Herkunft mit Euro und Anfragen der Minute | `intern/daten/zaehler.json`, Tagesabschnitt | HMAC der IP-Adresse mit geheimem Schlüssel und Datum; ohne den Schlüssel nicht zurückzurechnen | bis zum ersten Zählen an einem der folgenden Tage; ohne Anfrage (Wochenende, Ferien) entsprechend länger |
| Zweite Ablage des Zählers, derselbe Stand mit denselben Daten | `intern/daten/zaehler.json.alt` | wie `zaehler.json` | wird bei jedem Schreiben mit ersetzt |
| Siegel-Geheimnis | `intern/daten/geheimnis.php` | nein | bis es gelöscht wird |
| Fehlerprotokoll | Fehlerprotokoll von PHP beim Hoster | nein; nur Status und Fehlerart, kein Gesprächstext | legt der Hoster fest |
| Zugriffsprotokolle des Webservers (IP, Zeit, Datei, Browser) | beim Hoster | ja | legt der Hoster fest |
| Eingaben und Antworten beim KI-Anbieter | Anthropic (Vorgabe) oder Mistral | möglich | bei Anthropic bis zu 30 Tage, Ausnahmen in Abschnitt 3 |

Die IP-Adresse geht nicht an den KI-Anbieter, ebenso keine Kennung der Person: Die Anfrage an Anthropic ([`lib/ki/claude.php`](../lib/ki/claude.php)) trägt nur Modell, Anleitung (System-Prompt), Gespräch, Antwortformat und den Schlüssel des Betreibers, bei einem Schlüssel der ganzen Organisation dazu die Kennung des Arbeitsbereichs. Cookies, Tracker oder Verbindungen zu Dritten aus dem Browser gibt es nicht.

## 2. Wer die Daten sieht

| Wer | Sieht |
|---|---|
| Betreibende (per FTP) | Zähler, Einstellungen, Schlüssel; kein Gespräch |
| Hoster | alle Dateien am Webspace und die Zugriffsprotokolle |
| KI-Anbieter (Anthropic, bei Umstellung Mistral) | das Gespräch, die Schulstufe und den System-Prompt, nicht die IP-Adresse |
| Jugendliche | nur ihr eigenes Gespräch im eigenen Tab |

## 3. Anthropic: Stellen in den Bedingungen

Gelesen am 14.12.2026. Bedingungen ändern sich; vor dem Einsatz die aktuelle Fassung lesen. Zitiert wird englisch, wie veröffentlicht.

| Quelle | Adresse | Stand laut Seite |
|---|---|---|
| Commercial Terms of Service | anthropic.com/legal/commercial-terms | 17.06.2025 |
| Data Processing Addendum (DPA) | anthropic.com/legal/data-processing-addendum | 24.02.2025 |
| Speicherdauer für Organisationen (Privacy Center) | privacy.claude.com/en/articles/7996866-how-long-do-you-store-my-organization-s-data | 01.07.2026 |
| API and data retention | platform.claude.com/docs/en/manage-claude/api-and-data-retention | ohne Datum |
| Data residency | platform.claude.com/docs/en/manage-claude/data-residency | ohne Datum |
| Unterauftragsverarbeiter | trust.anthropic.com/subprocessors (Weiterleitung von anthropic.com/subprocessors) | ohne Datum |
| Usage Policy | anthropic.com/legal/aup | 08.12.2026 |
| Guidelines for Organizations Serving Minors | support.claude.com/en/articles/9307344 | 16.03.2026 |
| Privacy Policy | anthropic.com/legal/privacy | 10.12.2026 |

**Vertragspartner und Rolle.** Für Kunden mit Sitz im EWR ist der Vertragspartner „Anthropic Ireland, Limited“ (Commercial Terms, Einleitung). Die Commercial Terms gelten für geschäftliche Nutzung: „Services under these Terms are not for consumer use.“ Das DPA ist Teil des Vertrags (Commercial Terms, Abschnitt C: „incorporated into these Terms by reference“). Darin ist der Betreiber Verantwortlicher und Anthropic Auftragsverarbeiter: „Customer is the controller and Anthropic is Customer’s processor“ (DPA, B.1); verarbeitet wird nur „in compliance with Customer’s documented instructions“ (DPA, B.2). Die allgemeine Privacy Policy von Anthropic gilt für diese Daten nicht: „This Privacy Policy does not apply to content that we process on behalf of customers of our business offerings“.

**Kein Training.** „Anthropic may not train models on Customer Content from Services.“ (Commercial Terms, Abschnitt B). Die Seite „API and data retention“ sagt dazu: „Retained data is never used for model training without your express permission.“ Eine Einstellung im Konto ist dafür nicht nötig.

**Speicherdauer.** Ohne Sondervereinbarung löscht Anthropic Ein- und Ausgaben der Schnittstelle „within 30 days of receipt or generation“ (Privacy Center, Speicherdauer für Organisationen). Ausnahmen, ebenda und auf der Seite „API and data retention“ unter „Retention regardless of arrangement“:

- Markieren die automatischen Prüfsysteme von Anthropic eine Anfrage als Verstoß gegen die Usage Policy, bleiben Ein- und Ausgaben „for up to 2 years“, die Bewertungen der Prüfung („trust and safety classification scores“) „for up to 7 years“.
- „we may retain your chats or sessions as required by law“.
- Kürzer nur bei abweichender Vereinbarung („When you and we have agreed otherwise“), siehe Zero Data Retention.

Zwei technische Zwischenspeicher betreffen malziPROMPT, weil [`lib/ki/claude.php`](../lib/ki/claude.php) Prompt-Caching und ein festes Antwortformat nutzt. Laut „API and data retention“, Tabelle „Platform features“: Beim Prompt-Caching werden „KV cache representations and cryptographic hashes … held in memory for the cache TTL“, Eingaben und Antworten selbst nicht gespeichert. Beim festen Antwortformat (Structured outputs) wird „Only the JSON schema“ bis zu 24 Stunden zwischengespeichert. Das Schema kommt aus dem Repository und enthält nichts von den Jugendlichen.

**Zero Data Retention (ZDR).** Mit ZDR speichert Anthropic Ein- und Ausgaben nach der Antwort nicht („does not store customer prompts or responses at rest after the API response is returned“). ZDR gibt es nur über den Vertrieb („contact the Anthropic sales team“), je Organisation. Haiku 5.5 und Sonnet 5.5 stehen nicht auf der Liste der „Covered Models“, die 30 Tage Aufbewahrung verlangen; ZDR ist für sie also möglich. Auch mit ZDR gelten die Ausnahmen für markierte Inhalte und gesetzliche Pflichten (bis zu 2 Jahre). Für malziprompt.at ist ZDR nicht vereinbart ([KI-Anbieter](entscheidungen/ki-anbieter.md), „Folgen“); die Datenschutzerklärung nennt deshalb die 30 Tage. Wer zusagen will, dass bei Anthropic nichts aufgehoben wird, braucht ZDR.

**Ort der Verarbeitung.** Eine Verarbeitung in der EU bietet Anthropic nicht an. Wo gerechnet wird, steuert `inference_geo`: „global“ (Vorgabe, „Inference may run in any available geography“) oder „us“; „Only "us" and "global" are available“ (Data residency, „Current limitations“). malziPROMPT setzt `inference_geo` nicht, es gilt also die Vorgabe des Arbeitsbereichs, ohne eigene Einstellung „global“. Gespeichert wird nach dem „Workspace geo“, und davon gibt es nur einen Wert: „Only "us" is currently available.“ Eine Beschränkung auf die USA kostet laut derselben Seite das 1,1-Fache und bringt keine EU-Verarbeitung; malziPROMPT nutzt sie nicht.

**Übermittlung in Drittländer.** Das DPA stützt die Übermittlung auf die Standardvertragsklauseln der EU-Kommission, „Module Two (controller to processor) and/or Module Three (processor to processor)“ (DPA, I.1), mit irischem Recht (DPA, Schedule 3, A.1.c). Das EU-US Data Privacy Framework nennt das DPA nicht. Einen festen Ort der Verarbeitung sagt das DPA nicht zu.

**Unterauftragsverarbeiter.** Die Liste führt Anthropic unter trust.anthropic.com/subprocessors (DPA, Schedule 4). Mit dem DPA sind die dort genannten allgemein genehmigt (C.1). Neue kündigt Anthropic vorher an, widersprechen kann man „within fifteen (15) days“ (C.3). Für die Schnittstelle nennt die Liste am Abrufzeitpunkt unter anderem Google Cloud Platform, Amazon Web Services und Microsoft Azure („Cloud infrastructure“, „Worldwide“) sowie Cloudflare („Traffic Routing (CDN)“, „Worldwide (Local to Customer)“); weitere Einträge betreffen Abrechnung, Anmeldung, Kundendienst und Missbrauchserkennung, meist in den USA. Welche davon Inhalte der Anfragen sehen, sagt die Liste nicht.

**Ende des Vertrags.** Innerhalb von 30 Tagen nach Vertragsende gibt Anthropic die Daten auf Verlangen heraus und löscht alle Kopien, auch bei Unterauftragsverarbeitern, mit Ausnahmen etwa für gesetzliche Aufbewahrung (DPA, H.1).

**Minderjährige.** Die Commercial Terms enthalten keine Altersregel. Die Usage Policy zählt „Products serving minors“ zu den Anwendungen mit zusätzlichen Pflichten und definiert: „We define a minor or child to be any individual under the age of 18 years old, regardless of jurisdiction.“ Die Guidelines for Organizations Serving Minors verlangen:

- „Organizations must disclose to their users that they are interacting with an AI system rather than a human.“ malziPROMPT nennt die KI im Infoteil der Seite, im Impressum und in der Datenschutzerklärung, eine eigene Zeile auf dem Startbildschirm gibt es nicht ([KI.md](KI.md#kennzeichnung-ai-act-art-50)).
- „comply with all applicable child safety and data privacy regulations“; die Einhaltung soll öffentlich erklärt werden, etwa auf der Website.
- eigene Schutzmaßnahmen passend zum Einsatz; genannt werden als Beispiele Altersprüfung, Inhaltsfilter, Überwachung und Meldewege sowie Hinweise zur sicheren Nutzung. Einen „child-safety system prompt“ stellt Anthropic laut Seite unter Umständen bereit („we may provide“).

Ein Mindestalter nennt Anthropic nicht. Anthropic prüft die Einhaltung stichprobenartig und kann bei Verstößen das Konto sperren (Guidelines; Commercial Terms, I.3). Die Vorlage der Datenschutzerklärung stützt die Nutzung ab 14 Jahren auf § 4 Abs. 4 DSG; das ist eine Frage des Datenschutzrechts und berührt die Pflichten aus der Usage Policy nicht. Wie malziPROMPT die Antworten der KI begrenzt, steht in [SECURITY-MODEL.md](SECURITY-MODEL.md) (Restrisiko 5) und [KI.md](KI.md). Ob das die Erwartung von Anthropic an „additional safety features“ erfüllt, ist nicht geprüft.

## 4. Mistral als Rückfall

Mistral bleibt umschaltbar (`anbieter` = `mistral`). Die folgenden Angaben beruhen auf den Bedingungen von Mistral, gelesen am 23.11.2026, und sind seither nicht neu gelesen. Wer umschaltet, liest die aktuelle Fassung unter legal.mistral.ai und ändert Datenschutzerklärung, Impressum und Startseite mit ([KI.md](KI.md#anbieter-wechseln)); `werkzeuge/paket.py` warnt beim Bauen, wenn `intern/einstellungen.php` auf Mistral steht.

- **Minderjährige:** Die Commercial Terms of Service (gültig ab 25.09.2026, Abschnitt 2.2(c)) verlangen für Minderjährige „legally adequate consent from their parent or guardian“ und verbieten Daten von Kindern unter 13 Jahren bzw. unter dem „applicable age of digital consent“. Mistral könnte das strenger auslegen als § 4 Abs. 4 DSG und nach Abschnitt 11.3 den Zugang sperren.
- **Auftragsverarbeitung:** Mistral verarbeitet als Auftragsverarbeiter nach Art. 28 DSGVO; das Data Processing Addendum ist Teil des Vertrags, Unterauftragsverarbeiter unter trust.mistral.ai/subprocessors.
- **Speicherdauer:** ohne Zero Data Retention 30 Tage zur Prüfung auf Missbrauch; ZDR auf Antrag, danach im Admin-Bereich unter „Privacy“ sichtbar.
- **Training:** admin.mistral.ai › Privacy › „Data usage for improving our services“ für die API ausschalten.
- **Ort:** `mistral_eu` schickt die Anfragen an `api.eu.mistral.ai`; einen festen Ort der Verarbeitung haben wir in den Bedingungen nicht zugesagt gefunden.

## 5. Was Betreibende selbst erledigen

| Aufgabe | Warum |
|---|---|
| Eigene Datenschutzerklärung und eigenes Impressum | Verantwortlicher ist, wer betreibt |
| Rechtsgrundlagen prüfen | Die Vorlage der Datenschutzerklärung stützt die Übermittlung an den KI-Anbieter auf Art. 6 Abs. 1 lit. b (Erbringung des Dienstes) und Zähler, Kurzwert und Fehlerprotokoll auf lit. f; das ist für die eigene Lage zu prüfen |
| Auftragsverarbeitungsvertrag mit dem Hoster | der Hoster verarbeitet Zugriffsprotokolle |
| Konto bei Anthropic: Ausgabenlimit setzen, ZDR beim Vertrieb anfragen, wenn die Erklärung „nichts aufgehoben“ zusagen soll | siehe Abschnitt 3 und [VERIFICATION.md](VERIFICATION.md#externe-kontrollen) |
| Pflichten für Produkte mit Minderjährigen erfüllen: KI kennzeichnen, Einhaltung des Datenschutzes öffentlich erklären, eigene Schutzmaßnahmen | Usage Policy und Guidelines for Organizations Serving Minors, Abschnitt 3 |
| Altersregel an die Nutzenden weitergeben | Datenschutzerklärung, Abschnitt „Wer malziPROMPT nutzen darf“ |
| Sperre von `intern/` nach jedem Hochladen messen | sonst wäre der Zähler öffentlich ([RUNBOOK.md](RUNBOOK.md#5-nachmessen)) |
| Bei Anbieter- oder Modellwechsel alle Texte anpassen | die Datenschutzerklärung nennt Anbieter und Modell ([KI.md](KI.md#anbieter-wechseln)) |
| Auskunftsanfragen beantworten | am Server liegt nichts, was einer Person zugeordnet werden kann; die Antwort ist meist kurz |

## 6. Was bewusst nicht gespeichert wird

- kein Gespräch, weder in einer Datei noch im Protokoll
- keine IP-Adresse im Klartext
- keine Namen, kein Konto, keine Kennung über den Tab hinaus
- keine Statistik über einzelne Nutzende

Wer an der Software etwas ändert, das eine dieser Zusagen berührt, ändert die Datenschutzerklärung mit und bespricht es vorher ([CONTRIBUTING.md](../CONTRIBUTING.md)).
