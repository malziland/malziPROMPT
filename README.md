<div align="center">

# malziPROMPT

**Mit einfachen Fragen zum guten Prompt.**<br>
Jugendliche bauen Schritt für Schritt einen Auftrag an ihre eigene KI, in sieben Bausteinen und ohne Konto.

[![Prüfkette](https://img.shields.io/github/actions/workflow/status/malziland/malziPROMPT/pruefung.yml?branch=main&style=flat-square&label=Pr%C3%BCfkette&logo=githubactions&logoColor=white)](https://github.com/malziland/malziPROMPT/actions/workflows/pruefung.yml)
[![Version](https://img.shields.io/github/v/release/malziland/malziPROMPT?style=flat-square&label=Version&color=17677f)](https://github.com/malziland/malziPROMPT/releases/latest)
[![Lizenz: MIT](https://img.shields.io/badge/Lizenz-MIT-17677f?style=flat-square)](LICENSE)
[![Letzte Änderung](https://img.shields.io/github/last-commit/malziland/malziPROMPT?style=flat-square&label=Letzte%20%C3%84nderung&color=17677f)](https://github.com/malziland/malziPROMPT/commits/main)<br>
[![PHP ab 8.1](https://img.shields.io/badge/PHP-ab%208.1-777BB4?style=flat-square&logo=php&logoColor=white)](docs/SELF-HOSTING.md#voraussetzungen)
[![Ohne Datenbank](https://img.shields.io/badge/Datenbank-keine-17677f?style=flat-square)](docs/ARCHITECTURE.md)
[![PHPStan in der Prüfkette](https://img.shields.io/badge/PHPStan-in%20der%20Pr%C3%BCfkette-17677f?style=flat-square)](docs/VERIFICATION.md#die-prüfkette)
[![Geheimnis-Suche mit gitleaks](https://img.shields.io/badge/gitleaks-Geheimnis--Suche-17677f?style=flat-square)](docs/VERIFICATION.md#die-prüfkette)
[![Dependabot aktiv](https://img.shields.io/badge/Dependabot-aktiv-17677f?style=flat-square&logo=dependabot&logoColor=white)](.github/dependabot.yml)<br>
[![Verhaltensregeln](https://img.shields.io/badge/Verhaltensregeln-vorhanden-17677f?style=flat-square)](CODE_OF_CONDUCT.md)
[![Zitierbar](https://img.shields.io/badge/zitierbar-CITATION.cff-17677f?style=flat-square)](CITATION.cff)

**[Ausprobieren auf malziprompt.at](https://malziprompt.at/)** · [Selbst betreiben](#selbst-betreiben) · [Alle Anleitungen](docs/README.md) · [Häufige Fragen](docs/HAEUFIGE-FRAGEN.md) · [English](README.en.md)

<img src="docs/bilder/02-frage.png" width="300" alt="Eine Frage von malziPROMPT am Handy: oben warum sie wichtig ist, darunter drei Vorschläge zum Antippen und ein Feld für eine eigene Antwort">

</div>

## Wozu?

Studien zeigen: Jugendliche geben einer KI meist einen kurzen Auftrag in einem Satz und bessern kaum nach, und gängige KIs fragen dabei kaum von selbst nach Klasse, Umfang oder Zweck. malziPROMPT holt diese Angaben vorher ein. Studien, Messung und deren Grenzen: [Warum es malziPROMPT gibt](docs/WARUM-MALZIPROMPT.md).

**Für wen:** Für Schülerinnen und Schüler, die KI in der Schule und beim Lernen nutzen, und für alle, die mit ihnen arbeiten: Lehrkräfte, Eltern, Workshop-Leitungen, Jugendarbeit. Die Klassenwahl bietet alle Schulen und Klassen an, von der Volksschule bis zur Matura, weil Eltern und Lehrkräfte das Werkzeug auch für jüngere Kinder nutzen. Wer es selbst nutzen darf, sagt die Datenschutzerklärung (siehe [Sicherheit und Datenschutz](#sicherheit-und-datenschutz)).

Gedacht ist malziPROMPT vorerst für Österreich: Die Klassenwahl kennt die österreichischen Schulen, die Vorschläge zum Stoff kommen aus den österreichischen Lehrplänen, und der Prompt sagt der KI, dass die Person in Österreich zur Schule geht.

## Was es kann

**Für Jugendliche**

- **Kein Konto, nichts zu installieren:** Seite öffnen, Schule und Klasse antippen, loslegen.
- **Fragen mit Vorschlägen zum Antippen:** Eine eigene Antwort geht immer. Gefragt wird nur, was das Ergebnis verändert, und nichts zweimal.
- **Ein langer, ausformulierter Prompt** in sieben Bausteinen zum Kopieren in die eigene KI, etwa ChatGPT, Gemini, Claude oder Le Chat.
- **Im Browser, am Handy wie am Computer.** Warten, neue Frage und Fehler werden für Screenreader angesagt; ein Test mit einem echten Screenreader steht noch aus.

**Für Lehrkräfte und Workshop-Leitungen**

- **Passend zur Klasse:** Die KI kennt die Klasse von Anfang an, Vorschläge zum Stoff kommen aus den Lehrplänen.
- **Nichts wird mitgelesen:** Am Server wird kein Gespräch gespeichert, auch nicht für Lehrkräfte.
- **Workshop-Codes:** Eine Installation kann nur Gruppen mit Code zulassen, je Code mit letztem gültigem Tag und eigenem Kontingent.
- **Begleithefte als PDF:** Kurzanleitung und Handbuch, verlinkt in der Fußzeile der Seite.

**Für den Betrieb**

- **Einfacher Webspace reicht:** PHP ohne Datenbank und ohne Composer.
- **Kosten im Griff:** Grenzen je Tag, je Absender und je Workshop-Code, Notschalter ohne Neustart.
- **Eigene Angaben getrennt vom Code:** Impressum und Datenschutzerklärung bekommen die Betreiberdaten beim Bauen aus einer eigenen Datei.
- **Nachprüfbar:** Jede Installation nennt unter `/version.txt` Version und Commit.

## So läuft es ab

1. **Schule und Klasse antippen.** Das ist der erste Schritt und geht nur durch Antippen. Die KI kennt die Klasse von Anfang an und passt Wörter und Satzlänge an.
2. **Die Idee.** Ein paar Wörter reichen, etwa „Präsentation über Fast Fashion“.
3. **Fragen mit Vorschlägen.** Die Seite zeigt Frage für Frage, je mit einem Satz, warum sie wichtig ist, und mit Vorschlägen der KI zum Antippen; eine eigene Antwort geht immer. Gefragt wird nur, was noch nicht feststeht und das Ergebnis verändert, und nichts zweimal. Zuerst kommen die Eckdaten als genaue Werte, etwa Redezeit oder Zeit bis zum Test.
4. **Der fertige Prompt.** Am Schluss ordnet die KI alles Gesammelte den sieben Bausteinen zu und formuliert es aus, ohne etwas über die Person zu erfinden. Der Server setzt die festen Sätze ein und prüft, dass nichts verloren geht, was die Person angegeben hat.

| | |
|---|---|
| ![Klassenwahl: Schule und Klasse antippen](docs/bilder/05-handy.png) | ![Idee nach der Klassenwahl: Was brauchst du?](docs/bilder/01-start.png) |
| Der Start: Schule und Klasse antippen | Nach der Klassenwahl: die Idee |
| ![Eine Frage mit drei Vorschlägen](docs/bilder/02-frage.png) | ![FORM mit Mehrfachauswahl](docs/bilder/03-fix.png) |
| Eine Frage mit drei Vorschlägen und eigener Antwort | FORM mit Mehrfachauswahl; EHRLICHKEIT setzt der Server fest ein |
| ![Der fertige Prompt zum Kopieren](docs/bilder/04-fertig.png) | ![Infoteil mit Fragen und Antworten](docs/bilder/06-infoteil.png) |
| Der fertige Prompt zum Kopieren | Infoteil mit Fragen und Antworten unter dem Werkzeug |

Alle Bilder zeigen Beispieldaten aus dem Testpaket mit Schein-KI, im Handy-Format (neu aufnehmen: [`werkzeuge/readme_bilder.mjs`](werkzeuge/readme_bilder.mjs)).

**Die sieben Bausteine**

| Baustein | Inhalt |
|---|---|
| AUFGABE | was die KI liefern soll |
| WOZU | Anlass und Ziel |
| HINTERGRUND | Klasse, Schule, was man schon kann, wo man hängt, die eigenen Inhalte, Fachwissen zur Aufgabe |
| FORM | Länge, Aufbau, Sprache, Format |
| EHRLICHKEIT | fester Satz: Unsicheres zugeben statt raten |
| PASST WENN | kurze Prüfpunkte, die man mit ja oder nein beantworten kann |
| ERST FRAGEN | fester Satz: zuerst nachfragen, wenn etwas Wichtiges fehlt; ein eigener Wunsch ersetzt ihn |

Auf Wunsch kommt ein BEISPIEL als Vorbild dazu. malziPROMPT führt den Prompt nie selbst aus: Die Jugendlichen kopieren ihn in ihre eigene KI. Wie der Ablauf im Einzelnen geht und warum: [KI in malziPROMPT](docs/KI.md) und [Entscheidungen](docs/entscheidungen/README.md).

## So arbeitet es

```
Browser (index.html)  ──POST──>  api.php  ──HTTPS──>  Claude (api.anthropic.com)
   Gespräch im Tab                 prüft, zählt, versiegelt
```

Das Gespräch liegt im Browser-Tab. Bei jedem Schritt schickt der Browser es an `api.php` auf dem eigenen Webspace. Der Server baut daraus genau eine Anfrage an die KI, prüft die Antwort, zählt die Kosten und versiegelt den Verlauf, damit niemand fremde Antworten unterschiebt. Den fertigen Prompt setzt er aus den Feldern der KI und seinen festen Sätzen zusammen. Es gibt keinen zentralen Dienst dazwischen: Jede Installation spricht direkt mit ihrem KI-Anbieter. Ablauf, Siegel, Zähler und Begrenzungen: [Architektur](docs/ARCHITECTURE.md).

## Selbst betreiben

**Das brauchst du:** einen einfachen Webspace mit PHP 8.1 oder neuer (mit `curl` und `mbstring`), HTTPS und Apache, der `.htaccess` auswertet. Keine Datenbank, kein Composer. Dazu einen eigenen API-Schlüssel bei Anthropic (oder, als Rückfall, bei Mistral) und am eigenen Rechner git, Python 3.9 oder neuer und PHP auf der Kommandozeile, denn gebaut wird dort.

| Schritt | Anleitung |
|---|---|
| 1. Holen und ohne Kosten ausprobieren | [In fünf Minuten lokal](#in-fünf-minuten-lokal) |
| 2. Eigener Name, eigenes Icon, eigene Adresse | [Selbst hosten, Abschnitt 2](docs/SELF-HOSTING.md#2-name-adresse-und-betreiber-anpassen) |
| 3. Impressum und Datenschutzerklärung | [Impressum und Datenschutzerklärung](docs/RECHTSTEXTE.md) |
| 4. KI-Anbieter und Einstellungen | [Selbst hosten, Abschnitte 3 und 4](docs/SELF-HOSTING.md#3-ki-anbieter-einrichten) |
| 5. Bauen, Schlüssel eintragen, hochladen, nachmessen | [Selbst hosten, Abschnitt 5](docs/SELF-HOSTING.md#5-bauen-schlüssel-eintragen-hochladen), [Betrieb](docs/RUNBOOK.md) |
| 6. Später aktualisieren | [Veröffentlichen und aktualisieren](docs/VEROEFFENTLICHEN.md#eine-installation-aktualisieren) |

Wenig technische Erfahrung? Ein KI-Assistent kann dich [Schritt für Schritt begleiten](docs/INSTALLATION-MIT-KI.md).

> **Verantwortung und Marke:** Wer eine Installation betreibt, ist selbst für Impressum, Datenschutzerklärung und die Kosten beim KI-Anbieter verantwortlich. Name und Icon von malziPROMPT gehören nicht zur MIT-Lizenz: Deine Fassung bekommt einen eigenen Namen und ein eigenes Icon ([TRADEMARK.md](TRADEMARK.md)).

### In fünf Minuten lokal

Gebraucht werden git, Python 3.9 oder neuer und PHP 8.1 oder neuer auf der Kommandozeile (mit `curl` und `mbstring`). Kein Schlüssel, keine Kosten: Das Testpaket antwortet mit einer Schein-KI, die einige feste Beispiele kennt (etwa „Präsentation über London“; welche, steht im Kopf von [`lib/ki/schein_ki.php`](lib/ki/schein_ki.php)).

```bash
git clone https://github.com/malziland/malziPROMPT.git
cd malziPROMPT
python3 -I werkzeuge/paket.py --test             # Testpaket mit Schein-KI bauen
php -S localhost:8765 -t dist/malziprompt-test   # im Browser: http://localhost:8765/
```

## Sicherheit und Datenschutz

Die Nutzenden sind zum Großteil minderjährig. Darauf ist der Aufbau ausgerichtet:

- **Kein Konto, keine Cookies, keine Tracker**, keine Verbindungen zu Dritten aus dem Browser.
- **Das Gespräch liegt nur im Browser-Tab** (`sessionStorage`) und ist weg, wenn der Tab zu ist. Nur ein Workshop-Code, falls einer verlangt wird, bleibt im Browser gespeichert.
- **Was eingetippt wird, geht über den Server an die KI**, in der Vorgabe Claude Haiku von Anthropic. Der Server reicht es nur durch und schreibt es nirgends hin. Die IP-Adresse geht nicht an die KI. Als Rückfall lässt sich Mistral über den EU-Endpunkt einschalten ([KI in malziPROMPT](docs/KI.md)).
- **Der Server speichert nur Zähler** (Aufrufe und Euro je Tag, je Workshop-Code, fertige Prompts) und für die Begrenzung je Absender einen pseudonymen Kurzwert der IP-Adresse (HMAC mit geheimem Schlüssel und Datum), den die erste Anfrage an einem späteren Tag löscht.
- **Bei Anthropic** gilt der Vertrag für geschäftliche Kunden mit Auftragsverarbeitung; mit den Eingaben wird nicht trainiert. Ohne Zero Data Retention hebt Anthropic Ein- und Ausgaben bis zu 30 Tage auf. Fundstellen: [Datenschutz für Betreibende](docs/DATENSCHUTZ-BETREIBER.md), Abschnitt 3.
- **Die Schnittstelle schützt sich selbst:** Sie nimmt nur Anfragen der eigenen Seite an, prüft das Siegel über den Verlauf, reserviert Kosten vor jeder Anfrage und begrenzt je Absender und Tag. Die Seiten tragen eine Content-Security-Policy mit dem Hash jedes Skripts; kein Skript und keine Schrift kommt von fremden Servern.

Verbindlich ist die Datenschutzerklärung der jeweiligen Installation. Die Vorlage liegt in [`web/datenschutz-vorlage.html`](web/datenschutz-vorlage.html); wer selbst betreibt, liest [Datenschutz für Betreibende](docs/DATENSCHUTZ-BETREIBER.md). Schutzgüter, Maßnahmen und bewusste Restrisiken: [Sicherheitsmodell](docs/SECURITY-MODEL.md). Eine Lücke gefunden? Bitte [vertraulich melden](SECURITY.md).

## Technik und Qualität

PHP 8.1 ohne Framework und ohne Zusatzpakete, Bauwerkzeuge in Python nur mit der Standardbibliothek, JavaScript ohne Framework. Die Seiten entstehen beim Bauen aus Vorlagen, mit eingebetteter Schrift und Content-Security-Policy.

Jede Änderung durchläuft dieselbe Prüfkette, am eigenen Rechner wie in der CI auf der kleinsten und der neuesten unterstützten PHP-Version: Syntax, Riegel gegen wachsenden Code und gegen Privates, statische Analyse mit PHPStan, Bau von Test- und Upload-Paket, Server-Tests, goldene Ausgaben, Suche nach Schlüsseln mit gitleaks und ein Durchlauf im echten Browser bis zum fertigen Prompt. Sie kostet nichts: Schein-KI und Attrappe statt echter KI.

```bash
python3 -I werkzeuge/paket.py --test   # Testpaket bauen
php tests/lauf_alle.php                # Server-Tests gegen das Testpaket, ohne Kosten
sh werkzeuge/pruefkette.sh             # alles wie in der CI: Syntax, Riegel, PHPStan, Pakete, Tests, goldene Ausgaben, gitleaks, Browser
git config core.hooksPath .githooks    # einmalig: Schlüsselsuche und php -l vor jedem Commit
```

`php tests/lauf_alle.php` bricht ab, wenn das Testpaket nicht zum Quellstand passt. Das Upload-Paket entsteht nur, wenn diese Tests grün sind. Die Zahl der Tests nennt der Lauf selbst. Was die Prüfkette nachweist und was nicht: [Nachweise](docs/VERIFICATION.md).

| Ort | Inhalt |
|---|---|
| `web/` | Seiten als Vorlagen, `api.php`, `.htaccess`, Icons, Begleithefte als PDF |
| `web/seite/` | Gestaltung und Programm der Seite, beim Bauen eingesetzt |
| `web/intern/` | Vorlage der Einstellungen und Zugriffssperre; am Server liegen hier auch Schlüssel und Zähler |
| `lib/server/` | Schritte einer Anfrage an `api.php`: Zugang, Zähler, Kosten, Auswertung |
| `lib/regeln/` | Regelbuch: Antwortformate, Prüfung der Antworten, Bausteine und feste Sätze, nach Thema geordnet |
| `lib/ki/` | Anbindung an Claude, Mistral als Rückfall, Schein-KI für Tests |
| `prompts/` | Anleitungen an die KI: Fragen, Zuordnung, Deutung |
| `assets/` | Schrift und Icons, die beim Bauen eingebettet werden |
| `werkzeuge/` | Paketbau, Seitenbau mit Content-Security-Policy, Schlüssel eintragen, Prüfkette und Riegel |
| `tests/` | Server-Tests, goldene Ausgaben, Browser-Tests, Ablauf-Simulator mit erfundenen Fällen |
| `docs/` | Doku, Entscheidungen, Lehrplandaten, Bildschirmfotos |

Welche Datei was tut und wo man was ändert: [Architektur](docs/ARCHITECTURE.md). Alle Anleitungen und Dokumente nach Zweck geordnet: [docs/README.md](docs/README.md).

## Was es nicht ist

- **Keine KI, die Aufgaben löst.** malziPROMPT baut nur den Auftrag. Die Antwort holen sich die Jugendlichen in ihrer eigenen KI.
- **Kein Speicher für Prompts.** Es gibt keinen Verlauf und kein Konto; was im Tab war, ist nach dem Schließen weg.
- **Kein Werkzeug zum Mitlesen.** Lehrkräfte, Eltern und Betreibende sehen nicht, was eingetippt wurde.
- **Keine fertige Datei zum Hochladen.** Eine eigene Installation wird am eigenen Rechner gebaut, mit den eigenen Angaben.

## Grenzen

- Die Qualität der Fragen hängt an der KI. Sie kann sich irren, Vorschläge daneben setzen oder etwas erfinden. Feste Sätze, feste Antwortformate und die Prüfungen des Servers begrenzen das, verhindern es nicht.
- Die automatischen Tests laufen ohne echte KI (Schein-KI und Attrappe). Ob die fertigen Prompts bei echten KIs zu besseren Antworten führen, zeigt nur eine Messung mit echten KIs; die des Betreibers steht mit ihren Grenzen in [Warum es malziPROMPT gibt](docs/WARUM-MALZIPROMPT.md).
- Pro Tag gibt es eine gemeinsame Obergrenze für alle. Ist sie erreicht, geht es am nächsten Tag weiter.
- Die Seite ist nur auf Deutsch und kennt nur österreichische Schulen und Lehrpläne.
- Ein Probelauf mit einer echten Klasse und ein Test mit einem echten Screenreader stehen noch aus.

## Läuft wirklich, was hier offen liegt?

Jedes Paket trägt seine Kennung: Version aus [`VERSION`](VERSION) und Commit.

```bash
curl -s https://malziprompt.at/version.txt   # „malziPROMPT <Version>+<Commit>“
git rev-parse --short HEAD                   # im Repository, auf dem Stand des Tags
```

Stimmt der Commit überein, wurde das Paket aus genau diesem Stand gebaut. Ein Zusatz `.geaendert` hieße: gebaut mit nicht committeten Änderungen; `--live` verweigert das. Dass die Dateien am Server seither unverändert sind, beweist das nicht.

malziprompt.at läuft derzeit noch mit einem Stand aus der Zeit vor der Veröffentlichung; ab dem nächsten Upload trägt die Seite eine Kennung aus diesem Repository.

## Wie es entstanden ist

Code und Doku von malziPROMPT sind mit Unterstützung des KI-Assistenten Claude Code (Anthropic) entstanden; jede Änderung läuft durch dieselbe Prüfkette wie jeder andere Beitrag. Warum es so gebaut ist, steht in den [Entscheidungen](docs/entscheidungen/README.md), was sich geändert hat, im [CHANGELOG](CHANGELOG.md). Die Versionsnummer steht in [`VERSION`](VERSION).

## Mitmachen

Fehler, Rückmeldungen aus dem Unterricht und Verbesserungen sind willkommen: [Mitmachen](CONTRIBUTING.md) · [Hilfe bekommen](SUPPORT.md) · [Verhaltensregeln](CODE_OF_CONDUCT.md) · [Änderungen](CHANGELOG.md)

Sicherheitslücken bitte nicht öffentlich melden: [SECURITY.md](SECURITY.md). Keine echten Namen oder Daten von Schülerinnen und Schülern in Issues, Tests oder Beispielen.

## Zitieren

Angaben zum Zitieren stehen in [CITATION.cff](CITATION.cff); GitHub zeigt sie auch unter „Cite this repository“.

## Lizenz und Marke

[MIT](LICENSE) – © 2026 malziland – learning | training | consulting e.U. (Christoph Krieger)

**Name und Zeichen sind ausgenommen** ([TRADEMARK.md](TRADEMARK.md)): Der Code darf weiterverwendet werden, der Name malziPROMPT, die Wortmarke und das Icon nicht. Die Begleithefte als PDF stehen unter CC BY 4.0, Schrift und Icons von anderen unter ihren eigenen Lizenzen; alles je Bestandteil in [Lizenzen](docs/LIZENZEN.md).

ChatGPT, Gemini, Claude und Mistral sind Marken ihrer jeweiligen Inhaber. malziPROMPT ist ein unabhängiges Projekt und mit keinem dieser Unternehmen verbunden.

## Haftungsausschluss

malziPROMPT wird ohne Gewähr bereitgestellt (siehe [LICENSE](LICENSE)). Was die KI schreibt, kann Fehler enthalten. Wer malziPROMPT selbst betreibt, ist für den eigenen Betrieb, die eigenen Rechtstexte und die Kosten beim KI-Anbieter selbst verantwortlich. Die Dokumente in diesem Repository beschreiben, was die Software tut; eine Rechtsberatung sind sie nicht.
