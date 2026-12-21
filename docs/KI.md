# KI in malziPROMPT

Wo in malziPROMPT eine KI arbeitet, welche, was sie bekommt und wie ihre Antworten begrenzt werden. Für Lehrkräfte, Eltern, Betreibende und alle, die das Werkzeug prüfen.

| Frage | Abschnitt |
|---|---|
| Was macht die KI, was macht sie nicht? | [Was die KI tut](#was-die-ki-tut) |
| Welche KI ist es, wo werden Daten verarbeitet? | [Modell und Anbieter](#modell-und-anbieter) |
| Was erfährt sie über die Person? | [Was an die KI geht](#was-an-die-ki-geht) |
| Wer passt auf ihre Antworten auf? | [Fixe Sätze](#fixe-sätze), [Grenzen der Antworten](#grenzen-der-antworten), [Prompt-Injection](#prompt-injection) |
| Wie wird die Qualität gemessen? | [Qualität prüfen](#qualität-prüfen) |
| Wie stellt man auf eine andere KI um? | [Anbieter wechseln](#anbieter-wechseln) |

Warum es das Werkzeug gibt und wie seine Wirkung belegt wird: [WARUM-MALZIPROMPT.md](WARUM-MALZIPROMPT.md). Wie der Server die Antworten im Einzelnen prüft: [ARCHITECTURE.md](ARCHITECTURE.md).

## Was die KI tut

Die KI hat drei Aufgaben. Jede hat eine eigene Anleitung, die offen im Repository liegt.

| Aufgabe | Wann | Anleitung |
|---|---|---|
| **Vorschlagen** | vier Anfragen je Prompt, zu den Fragen auf der Seite | [`prompts/system-prompt.txt`](../prompts/system-prompt.txt) |
| **Deuten** | nur, wenn jemand selbst etwas tippt, das die Seite nicht eindeutig lesen kann | [`prompts/deuten.txt`](../prompts/deuten.txt) |
| **Zuordnen** | am Schluss: alles Gesammelte den Bausteinen zuordnen und ausformulieren | [`prompts/zuordnen.txt`](../prompts/zuordnen.txt) |

Was die KI **nicht** tut:

- Sie führt den fertigen Prompt nicht aus und löst keine Aufgaben, auch nicht auf Bitte.
- Sie fragt EHRLICHKEIT und ERST FRAGEN nicht ab und bestimmt deren Wortlaut nicht ([Fixe Sätze](#fixe-sätze)).
- Sie hat keine Werkzeuge, keinen Internetzugang über malziPROMPT und löst nichts aus. Ihre Antwort wird nur angezeigt.

### Vorschlagen: vier Anfragen

Jede Anfrage startet, sobald ihre tragenden Eingaben feststehen ([Fragen](entscheidungen/fragen.md)). Die KI liefert je Frage den Wortlaut, einen Satz „warum“ und Vorschläge; die Seite baut daraus den Bildschirm.

| Anfrage | Nach | Die KI schlägt vor |
|---|---|---|
| 1 | der Idee | AUFGABE; zu jedem Vorschlag die Lücke, die nur die Person füllen kann (etwa „Welcher Beruf?“), und bis zu zwei Eckdaten-Fragen |
| 2, Teil „inhalte“ | der Antwort auf die Lücke | was drankommt oder drinstehen soll |
| 2, Teil „lage“ | den Eckdaten, während die Person die Inhalte wählt | die Frage zur Person und WOZU |
| 3 | WOZU, oder dem Schritt davor, wenn WOZU entfällt | Umfang und FORM |
| 4 | der Wahl der FORM | PASST WENN |

Die zwei Teile von Anfrage 2 verlangen nur je ihre Felder; so sind sie früher fertig ([Ablauf](entscheidungen/ablauf.md)). Der Teil „lage“ kennt auch die Eckdaten und fragt darum nicht nach einem Test, der dort schon steht ([Fragen](entscheidungen/fragen.md)). Hat die Person ihre AUFGABE selbst geschrieben, läuft Anfrage 2 gleich danach, und der Teil „inhalte“ bringt Lücke und Eckdaten mit ([Ablauf](entscheidungen/ablauf.md)).

**Wann eine Frage kommt** ([Fragen](entscheidungen/fragen.md)): nur, wenn ihre Antwort noch nicht feststeht, auch nicht mit anderen Worten, und wenn sie das Ergebnis verändert. Kein Knopf wiederholt nur die Idee oder eine frühere Antwort. Gefragt wird nur, was die Person beantworten kann: keine Fachentscheidung wie Methode oder Reihenfolge, auch nicht an Eltern, und nie der Name eines anderen Menschen. Im Zweifel kommt die Frage.

**Wie die Vorschläge geschrieben sind:** als fertiger Prompt-Text. „Du“ ist darin immer die KI, die Person spricht in der Ich-Form. Sachverhalte und Fachbegriffe gelten für Schule und Alltag in Österreich; was die KI dafür nicht sicher weiß, nennt sie allgemein. Wörter und Satzlänge passen zur Schulstufe. Alle Vorschläge nach der AUFGABE beschreiben das verlangte Ergebnis in seiner Art und mit seinen Teilen (System-Prompt, Abschnitt „ZU DEN GEWÄHLTEN ANTWORTEN“).

### Die Fragen im Einzelnen

**AUFGABE** (Anfrage 1): drei verschiedene Arten von Ergebnis. Sagt die Idee schon eindeutig, was die KI tun soll und woran, bleibt die Frage leer; es gibt genau einen Vorschlag, den die Seite ohne Wahl übernimmt (`FRAGE_LEER_EIN_VORSCHLAG`). Ein Anlass wie ein Test macht eine Idee nicht mehrdeutig.

**Eckdaten** (Anfrage 1): Fragen nach Zahlen der Antwort, des eigenen Materials oder der Lage, mit üblichen Werten als Zahl und Einheit ([Ablauf](entscheidungen/ablauf.md), [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)). Bei einer Anzahl nennt die KI das Gezählte selbst. Gefragt wird nur, wenn jeder Wert das Ergebnis sichtbar ändert, und nie nach einer Zahl, die erst die Antwort herausfinden soll. Diese Bedingung steht nur in der Anleitung; der Server prüft sie nicht.

**Inhalte** (Anfrage 2): Begriffe, die im Ergebnis vorkommen. Geht es um Schulstoff, nimmt die KI sie aus dem Lehrplan-Auszug der Klasse, in Alltagssprache ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)). Soll sie eigenes Material prüfen, fragt sie nie, was darin steht, sondern höchstens, worauf sie achten soll, ohne Lehrplanthemen; sagen Idee oder Lücke das schon, entfällt die Frage.

**Die Frage zur Person** (Anfrage 2, Feld `haengt`): Sie fragt, was nur die Person weiß und das Ergebnis am stärksten verändert. Was das ist, hängt von der AUFGABE ab ([Fragen](entscheidungen/fragen.md)).

| Fall | Vorschläge |
|---|---|
| Die Person lernt, übt oder schreibt selbst einen Schultext | „Wobei brauchst du am meisten Hilfe?“: drei typische Schwächen und eine Möglichkeit für „ganz von vorn“ |
| Sie hält ein Referat oder eine Präsentation | „Wie hältst du dein Referat?“: frei oder abgelesen, was die Klasse schon weiß; in einer Gruppe der eigene Teil |
| Sie braucht einen Plan | Umstände, die ihn verändern; in einer Gruppe, wer was macht |
| Sie macht Lernkarten oder eine Zusammenfassung aus eigenem Material | was auf jeden Fall drauf muss |
| Sie wählt zwischen Möglichkeiten oder kauft etwas ([Entscheidung und Material](entscheidungen/entscheidung-und-material.md)) | drei Lagen, die diese Wahl verändern, und „Ich weiß noch nicht, worauf es mir dabei ankommt“ |
| Der Übungsstoff besteht aus einzelnen Teilen, etwa Vokabeln ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)) | zuerst der Stand („Ich kann erst einen Teil …“), dann Schwächen |
| Ein Elternteil schreibt | dieselben Vorschläge, über das Kind |
| Sie will eine Rückmeldung zu eigener Arbeit, eine Mail oder benutzt das Ergebnis nur, etwa eine Packliste | die Frage entfällt |

**WOZU** (Anfrage 2): Anlass und Ziel, etwa „Ich lerne für die Schularbeit und will Gleichungen sicher lösen können“. Bei einer Entscheidung ist der Anlass die Wahl selbst. Steht beides fest, oder wäre das Ergebnis für jeden typischen Anlass dasselbe und das Ziel klar, schreibt die KI den Satz selbst ins Feld `schon`, ohne ein Ereignis zu erfinden: Die Frage entfällt, der Satz steht trotzdem im Prompt ([Fragen](entscheidungen/fragen.md)). Gefragt wird, wenn Anlass oder Ziel das Ergebnis sichtbar verändern, etwa bei einem Plan, einer Präsentation, einem Text an jemanden oder einer Entscheidung.

**Umfang** (Anfrage 3): eine eigene Einzelwahl. Die Größe der Antwort wird nur einmal gefragt: Legt eine Zahl der Person sie fest oder stand auf der Eckdaten-Seite schon eine Frage danach, beantwortet oder offen, entfällt die Wahl (`umfang_entfaellt()`). Dasselbe gilt, wenn die Menge im Freifeld der Eckdaten steht („15 Stück“; `umfang_genannt()`) oder aus der Sache selbst folgt, etwa bei einer Umrechnung oder Rückmeldung. Für eine offen gelassene Eckdaten-Frage setzt kein Vorschlag einen Wert.

**FORM** (Anfrage 3): Mindestens ein Vorschlag legt fest, wie die Antwort auf das eingeht, was die Person über sich gesagt hat; bei einer Entscheidung, dass sie die Möglichkeiten gegen die Lage abwägt und mit einer Empfehlung endet.

**PASST WENN** (Anfrage 4): drei verschiedene Punkte auf die Frage „Woran merkst du, dass es dir hilft?“.

- Jeder ist ein fertiger Satz über die Antwort, der wörtlich in den Prompt kommt: ohne „du“ für die Person, mit einer Zahl oder Grenze nur so, wie die Person sie gewählt hat ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- Mindestens einer prüft, ob die Antwort bei der genannten Schwierigkeit hilft, bei einer Entscheidung, ob sie mit einer Empfehlung endet, die sich auf die Lage stützt.
- Höchstens einer ist formal (Anzahl, Länge, Format); die anderen prüfen je eine benannte Sache ([PASST WENN](entscheidungen/passt-wenn.md)).
- Gibt es keine drei Punkte, die etwas Neues festlegen, entfällt die Frage (`FRAGE_DARF_LEER`), auf der Seite wie in `tests/lauf.php`. Die Prüfpunkte schreibt dann die Zuordnung.

### Deuten: eigene Worte verstehen

Was jemand selbst tippt, liest zuerst die Seite (Nummern, „egal“, eigener Text). Ist es nicht eindeutig, fragt sie die KI in einer kurzen eigenen Anfrage: Welche Vorschläge sind gemeint, was soll dazukommen, was wird zurückgenommen, und ist es eine Frage an das Werkzeug ([Ablauf](entscheidungen/ablauf.md))? Die Einstellung `deuten` schaltet das ab; dann gelten nur die festen Muster. Wie die Seite eine Deutung anwendet: [REGELN.md](REGELN.md#deutung-freier-eingaben).

### Zuordnen: der fertige Prompt

Am Schluss ordnet die KI alles Gesammelte den Bausteinen zu und formuliert es aus ([Sieben Bausteine](entscheidungen/sieben-bausteine.md), [Ablauf](entscheidungen/ablauf.md)). Jeder Satz hat eine Eingabe der Person als Vorlage, dazu kommt nur Prompt-Handwerk wie Aufbau und Reihenfolge.

Die einzige Ausnahme ist das Feld `fachwissen`: wenige Sätze Sachwissen zur Aufgabe für den HINTERGRUND, etwa typische Fehler, nie über die Person. Sätze mit einer Zahl ohne Vorlage streicht der Server (`fachwissen_saetze()`, [Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).

Wer bei PASST WENN was schreibt:

| Prüfpunkt | Wer |
|---|---|
| angetippt | der Server, wörtlich |
| angetippt, widerspricht aber etwas Vorrangigem (vor allem Getipptem) oder ist an der ersten Antwort nicht prüfbar | die KI nennt ihn in `passt_weg`, der Server lässt ihn weg ([PASST WENN](entscheidungen/passt-wenn.md)) |
| selbst getippt | die KI, ausformuliert, ohne etwas zu ergänzen |
| nichts gewählt oder Schritt entfallen | die KI, zu benannten Sachen, nie formal; ohne solche Sache ein Punkt zur AUFGABE |

Mit einer Zuordnung bleibt PASST WENN so nie ohne Prüfpunkt. Was die Person nicht weiß (`offen`) und was der Prompt nennt, ohne dass der Inhalt dasteht (`fehlt`), liefert die KI getrennt; die festen Sätze dazu setzt der Server ([Wirkung messen](entscheidungen/wirkung-messen.md)).

### Wie die Anleitungen geschrieben sind

Alle drei folgen demselben Aufbau: Rolle und Aufgabe im ersten Satz, Abschnitte mit Überschriften, bedingte Regeln als Entscheidungsbaum („Wenn …: … / Sonst: …“, die erste passende Zeile gilt) und vollständige Beispiele im echten Antwortformat. Sie verlangen nie, Wörter zu zählen; Längen beschreiben sie mit Beispielen, die harten Grenzen setzt der Server in Zeichen. Der Aufbau stammt aus der Anleitung von Mistral und gilt für Claude genauso ([KI-Anbieter](entscheidungen/ki-anbieter.md)).

## Modell und Anbieter

Vorgabe ist **Claude Haiku von Anthropic**. Die Einstellungen stehen in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php).

| | Wo es steht |
|---|---|
| Anbieter | Einstellung `anbieter` |
| Modell und Aufwand beim Nachdenken | `claude_modell`, `claude_aufwand`, je Schritt `claude_aufwand_schritte` ([KI-Anbieter](entscheidungen/ki-anbieter.md)); Claude Sonnet ist dort als Rückfall beschrieben |
| Endpunkt | `api.anthropic.com`, fest in [`lib/ki/claude.php`](../lib/ki/claude.php) |
| Preise je Modell | `CLAUDE_PREISE_USD` in [`lib/ki/claude.php`](../lib/ki/claude.php) |

Warum Claude und warum Haiku, und welche Grenzen die Zuordnung dafür braucht: Entscheidung [KI-Anbieter](entscheidungen/ki-anbieter.md).

### Ort, Aufbewahrung und Training

- **Vertragspartner** im EWR ist Anthropic Ireland.
- **Ort:** Anthropic verarbeitet nicht in der EU.
- **Aufbewahrung:** Ein- und Ausgaben bleiben ohne Sondervereinbarung bis zu 30 Tage gespeichert. Zero Data Retention gibt es nur mit eigener Vereinbarung mit Anthropic; malziPROMPT setzt sie nicht voraus.
- **Training:** Laut Commercial Terms wird mit den Daten nicht trainiert; eine Einstellung im Konto ist dafür nicht nötig.

Wortlaut, Fundstellen und Ausnahmen: [DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 3. Was außerhalb des Repositorys zu prüfen ist: [VERIFICATION.md](VERIFICATION.md#externe-kontrollen).

### Rückfall Mistral

Mistral AI (Paris) lässt sich in den Einstellungen einschalten ([Anbieter wechseln](#anbieter-wechseln)). Ablauf, Anleitungen und Prüfungen sind dieselben.

- **Modell:** Einstellung `mistral_modell` ([KI-Anbieter](entscheidungen/ki-anbieter.md)). Wann Mistral es abschaltet, steht dort im Kommentar. Preise in [`lib/ki/mistral.php`](../lib/ki/mistral.php).
- **Endpunkt:** `api.eu.mistral.ai` (Einstellung `mistral_eu`). Er heißt EU-Endpunkt und kostet mehr; einen festen Ort der Verarbeitung haben wir in den Bedingungen von Mistral nicht zugesagt gefunden. Wer EU-Verarbeitung braucht, prüft das im eigenen Vertrag.
- **Aufbewahrung und Training:** Zero Data Retention und der Ausschluss vom Training sind dort Einstellungen im Konto ([DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 4).

## Was an die KI geht

Der Server baut jede Anfrage selbst ([`lib/server/ki_aufruf.php`](../lib/server/ki_aufruf.php)). Mit jeder gehen die passende Anleitung, das Antwortformat und technische Angaben mit (Modell, Ausgabe-Obergrenze, Aufwand).

| Anfrage | Was von der Person mitgeht |
|---|---|
| 1 | die Klasse als Satz („KLASSE: Ich gehe in Österreich in die …“) und die Idee, wie sie getippt wurde |
| 2 | dazu die Antwort der KI auf Anfrage 1, die gewählte AUFGABE und die Antwort auf die Lücke, oder dass sie noch offen ist |
| 3 | dazu der Teil „lage“ und alle Antworten seither: Eckdaten, offen gelassene Eckdaten-Fragen, Inhalte, Hilfe, WOZU |
| 4 | dazu die Antwort auf Anfrage 3 und die gewählte FORM |
| Deutung | kein Verlauf und keine Klasse: nur der Schritt, seine Frage und Vorschläge, die bisher gewählten Teile gekürzt und die Eingabe |
| Zuordnung | alles Gewählte und Getippte je Schritt samt Abschlussfrage ([Fragen](entscheidungen/fragen.md)), was davon selbst getippt ist ([PASST WENN](entscheidungen/passt-wenn.md)), die festen Sätze zur Kenntnis, die Idee; beim zweiten Versuch auch die erste Fassung und ihre Mängel |

- **Klasse:** Sie kommt aus der Klassenwahl, nie aus getipptem Text ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)). Schreibt ein Elternteil, nennt der Satz im fertigen Prompt das Kind ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).
- **Lehrplan:** Zu Anfrage 2 legt der Server einen Auszug aus dem Lehrplan dieser Klasse dazu: die Namen ihrer Fächer und die Themen der Fächer, die zur Idee passen (`lehrplan_auszug()`). Gibt es keinen, geht es ohne weiter. Woher die Knöpfe stammen, schreibt der Server selbst darüber (`lehrplan_herkunft()`).
- **Temperatur:** Claude bekommt keine. Für Mistral stehen die Werte in [`lib/ki/frage.php`](../lib/ki/frage.php) (`MISTRAL_TEMPERATUR`, für die Deutung `MISTRAL_TEMPERATUR_DEUTUNG`).

**Nicht an die KI gehen** IP-Adresse, Browser-Angaben, Workshop-Code, Zähler und Siegel.

**Das Vorbild** (BEISPIEL) geht nicht an die Zuordnung; der Server setzt es selbst in den Prompt. Beschreibt es jemand mit eigenen Worten, die die Seite nicht eindeutig lesen kann, gehen diese Worte wie jede andere Eingabe an die Deutung.

**Namen und Bilder:** Nennt die Person andere Menschen beim Namen, schlägt die KI in einem freundlichen Satz eine Umschreibung vor; bei Fotos und Schulbuchseiten bittet sie um die Inhalte in Stichworten. Gesperrt wird dabei nichts: Ein getippter Name ist dann schon bei der KI. Bilder nimmt der Server gar nicht an.

## Fixe Sätze

Drei Sätze sind der Kern dessen, was Jugendliche über gute Prompts lernen sollen, und stehen in jedem fertigen Prompt: EHRLICHKEIT, ERST FRAGEN und der Prüfsatz am Ende von PASST WENN. Weil eine KI sie in Tests umformuliert oder weggelassen hat, schreibt sie die KI nicht. Der Server setzt sie ein (`prompt_absaetze()` in [`lib/regeln/bausteine/prompt.php`](../lib/regeln/bausteine/prompt.php)); der Wortlaut steht in den Konstanten `FIXSATZ_…` in [`lib/regeln/saetze/feste_saetze.php`](../lib/regeln/saetze/feste_saetze.php) ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

ERST FRAGEN ersetzt nur ein eigener Wunsch der Person dazu (`erst_fragen_satz()`). Fragen, die im Ablauf offen blieben, kommen nicht in den Prompt; fehlt der Antwort-KI etwas Wichtiges, fragt sie nach dem fixen Satz selbst ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

Auch andere feste Sätze kommen vom Server, etwa zur Klasse, zu eigenem Material oder zur Ausgabe als Datei ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)): [REGELN.md](REGELN.md#feste-sätze).

## Grenzen der Antworten

### Festes Antwortformat

Die KI kann nur in einem vorgegebenen JSON-Format antworten. Der Server prüft jede Antwort zusätzlich selbst; Unbrauchbares erreicht die Seite nicht.

| Anfrage | Format | Prüfung |
|---|---|---|
| 1 bis 4 | `start_schema()`, `rest_schema()`, `form_schema()`, `passt_schema()` in [`lib/regeln/formate/anfragen.php`](../lib/regeln/formate/anfragen.php) | `antwort_pruefen()` |
| Deutung | `deuten_schema()` in [`lib/regeln/deutung/anfrage.php`](../lib/regeln/deutung/anfrage.php) | `deutung_pruefen()` |
| Zuordnung | `zuordnen_schema()` in [`lib/regeln/zuordnung/anfrage.php`](../lib/regeln/zuordnung/anfrage.php) | `zuordnung_maengel()` |

Claude bekommt das Format als `output_config.format`, Mistral als `response_format` im strengen Modus. Bei Anfrage 1 bis 4 bekommt Claude das feste Format einer ganzen Gruppe (`ANTWORTFORMAT_GRUPPEN`) und am Ende der Nachricht die Zeile `ANTWORTFORMAT:` mit den Feldern, die diesmal gelten (`antwortformat_hinweise()`). So bleibt die Anleitung im Zwischenspeicher von Anthropic; geprüft wird gegen das einzelne Format ([Aufbau](entscheidungen/aufbau.md)).

### Wenn eine Antwort nicht passt

| Was passiert | Was der Server tut |
|---|---|
| Fehler oder Zeitüberschreitung beim Anbieter | ein zweiter Versuch (`ki_nochmal()`) |
| Vorschläge mit Mängeln, etwa im falschen Baustein, mit einer anderen Zahl als getippt oder bei PASST WENN mit „du“ oder doppelt | einmal nachfragen, dann die bessere Antwort nehmen und falsche Vorschläge herausschneiden |
| Antwort bei Anfrage 1 bis 4 unbrauchbar | dieselbe Anfrage genau einmal neu ([Ablauf](entscheidungen/ablauf.md)), sonst eine Fehlermeldung |
| Deutung verworfen oder ausgefallen | Deutung allein aus der Eingabe (`deutung_ersatz()`): gültige Nummern und der gesäuberte Rest, nie Rohtext; bleibt nichts, fragt die Seite nach |
| Antwort abgelehnt oder abgeschnitten | verworfen, sie erreicht die Seite nicht |

Jede weitere Anfrage startet nur, wenn Zeit und Kostengrenze reichen ([Frist je Aufruf](ARCHITECTURE.md#frist-je-aufruf)). Nicht jeder Mangel streicht etwas: Greift kein Punkt bei PASST WENN die Hilfe auf (`passt_hilfe_maengel()`) oder prüfen zu wenige einen Inhalt (`passt_inhalt_maengel()`), fragt der Server nach und zeigt danach das Angebot in jedem Fall.

### Was der Server am fertigen Prompt prüft

Der Server prüft die Zuordnung nur auf das, was sich ohne Deutung prüfen lässt. Alle Regeln mit ihren Grenzfällen: [REGELN.md](REGELN.md#zuordnung).

- **Harte Mängel:** eine neue oder sicher verlorene Zahl, eine verlorene Sprache des Ergebnisses, ein erfundenes Fach, eine Verneinung, die dazukommt, wegfällt oder umgangen wird, eine Lücke im Aufbau. Eine erfundene Bedingung ist nur ein Befund.
- **Sprache des Ergebnisses** (`sprachen_ergebnis()`): Sie zählt mit „auf“ („auf Englisch“) oder als Eigenschaft dessen, was entsteht („englisch presentation“), nicht als Schulfach („Englisch-Schularbeit“) und nicht bei Deutsch.
- **Nachfrage:** Beanstandete Sätze streicht der Server ganz. Bleibt etwas, das die KI selbst beheben muss, fragt er höchstens einmal nach, auch wenn ein Kürzel oder eine Zahl spurlos fehlt.
- **Getipptes kommt an** ([Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)): Fehlt einem getippten Teilsatz eine Zahl, ein Termin oder mehr als ein Inhaltswort, löst das die Nachfrage aus. Ein einzelnes fehlendes Wort ist höchstens ein Befund. Bei der ersten Eingabe zählt nur eine Zahl mit Maßeinheit, deren Größe später niemand neu nennt.

**Was der Server selbst an den Sätzen ändert,** ist auf drei Fälle begrenzt. Sonst schreibt er keinen Satz der KI um und hängt nichts an ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)):

- Fehlt Getipptes auch nach der Nachfrage und liest es sich als Satz, setzt er es wortgleich als Zitat in den Baustein seines Schritts („Wichtig ist mir außerdem: „…“.“).
- Nennt ein Satz zu einem Eckdaten-Wert eine Zahl, die die Person nie genannt hat, tauscht er sie gegen den geltenden Wert. Es gilt die spätere eigene Angabe vor dem Knopf ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- Steht ein Prüfpunkt wie ein Nebensatz da („die Preise unter 15 Euro liegen“) und ist das Umstellen sicher, stellt er ihn zum ganzen Satz um, ohne neues Wort (`passt_hauptsatz()`).

**Welche Fassung gilt:** die mit allen Bausteinen und den wenigsten harten Mängeln, auch wenn jede einen hat. Nur wenn keine alle Bausteine hat, setzt der Server den Prompt aus den Eingaben zusammen (`prompt_bauen()`, [Ablauf](entscheidungen/ablauf.md)).

**Baustein-Konzept:** Server und KI arbeiten mit derselben Definition, welcher Inhalt in welchen Baustein gehört (`BAUSTEIN_DEFINITION`). Eine eigene KI-Prüfung der Konzepttreue gibt es nicht, weil sie überwiegend Fehlalarme meldete.

### Länge, Anzeige, Kosten

- **Länge:** je Anfrage eine Ausgabe-Obergrenze (`MAX_AUSGABE_TOKEN`, `DEUTEN_AUSGABE_TOKEN`, `ZUORDNEN_AUSGABE_TOKEN`). Das Nachdenken des Modells zählt mit.
- **Anzeige:** alles maskiert, kein HTML von der KI.
- **Kosten:** Tagesdeckel, Euro-Limit und Begrenzung je Absender ([ARCHITECTURE.md](ARCHITECTURE.md#zähler-reservierung-abrechnung)).

## Prompt-Injection

Die Eingaben sind Freitext von Jugendlichen. Wer will, kann versuchen, die KI zu etwas anderem zu bringen: die Anleitung auszugeben, eine Hausübung zu lösen, die Regeln zu ignorieren. Das lässt sich bei einem Sprachmodell nicht ausschließen. Begrenzt wird die Wirkung durch:

- die Anleitungen, die das Erledigen der Aufgabe untersagen,
- das feste Antwortformat mit kurzen Feldern und die Prüfung am Server,
- bei der Deutung feste Markierungen um die Eingabe, die sie nicht nachmachen kann (`deuten_eingabe()`),
- die fixen Sätze vom Server,
- die maskierte Anzeige und eine KI ohne Werkzeuge,
- die Kostengrenzen.

Die Anleitungen liegen offen im Repository; sie preiszugeben verrät nichts. Als bewusstes Restrisiko beschrieben in [SECURITY-MODEL.md](SECURITY-MODEL.md#5-prompt-injection-über-freitext), Meldeweg für Umgehungen in [SECURITY.md](../SECURITY.md).

## Kennzeichnung (AI Act, Art. 50)

Nach Art. 50 der KI-Verordnung (EU) 2024/1689 müssen Menschen erkennen können, dass sie mit einer KI interagieren. malziPROMPT nennt die KI an drei Stellen:

- im Infoteil unter dem Werkzeug („Welche KI stellt bei malziPROMPT die Fragen?“),
- im Impressum (Abschnitt „Einsatz von künstlicher Intelligenz“),
- in der Datenschutzerklärung.

Eine eigene Zeile auf dem Startbildschirm gibt es nicht; wer eine Installation betreibt, entscheidet selbst, ob er sie ergänzt. Das ist keine Rechtsbewertung.

## Qualität prüfen

| Werkzeug | Prüft | Kosten |
|---|---|---|
| Server-Tests (`php tests/lauf_alle.php`) | Server und Format, gegen eine Schein-KI und eine Attrappe in Claude- und Mistral-Form; nicht die Qualität der Fragen | keine |
| Ablauf-Simulator (`tests/lauf.php`) | den ganzen Ablauf mit einer simulierten Person, genau wie die Seite | mit Schein-KI oder Wiedergabe keine; mit echter KI zahlt man beim eigenen Anbieter |

Ob ein Prompt bei echten KIs zu besseren Antworten führt, misst der Betreiber mit eigenen Werkzeugen, die nicht Teil dieses Repositorys sind (Entscheidung [Wirkung messen](entscheidungen/wirkung-messen.md)); das Ergebnis steht in [WARUM-MALZIPROMPT.md](WARUM-MALZIPROMPT.md). Bezahlte Läufe starten nur bewusst, nie automatisch.

**So arbeitet der Ablauf-Simulator:** Die Baukasten-KI spricht mit einer zweiten KI, die eine Person nach einem Steckbrief aus `tests/faelle/` spielt. Den Steckbrief sieht die Baukasten-KI nie. Die Person spielt immer Mistral, gleich welche KI geprüft wird.

| Schalter | Wirkung |
|---|---|
| `PB_TROCKEN=1` | Schein-KI, ohne Schlüssel und Kosten |
| `PB_KI_WIEDERGABE=<Ordner>` | aufgezeichnete Antworten eines früheren Laufs, ohne Schlüssel und Kosten |
| `PB_ANBIETER=claude` | Claude mit Modell und Aufwand aus den Einstellungen, überschreibbar mit `PB_CLAUDE_MODELL` und `PB_AUFWAND`; braucht Schlüssel und kostet Geld |
| `PB_ANBIETER=mistral` | Mistral; braucht Schlüssel und kostet Geld |
| `PB_AGENT=<Ordner>` | die Antworten kommen über einen Ordner statt über eine Schnittstelle |

Ohne einen davon bricht der Lauf mit einer Meldung ab. Weitere Schalter stehen im Kopf der Datei.

**Was er meldet:** Jeden fertigen Prompt prüft er mit `konzept_maengel()` und meldet Verstöße als Befund „Konzept: …“, dazu in der Gesamtzeile die Zahl der Prompts ohne Befund. Trägt ein Fall das Feld `art` (`standard` oder `stoerfall`), zählt er auch getrennt. Antwortet die simulierte Person nicht, fragt er bis zu zweimal neu; danach bricht der Fall ab, bekommt keinen Prompt und zählt nicht in der Konzept-Zeile. Ergebnisse liegen in `tests/ergebnisse/`.

## Anbieter wechseln

Für Fachleute. `web/api.php` bleibt bei jedem Wechsel unverändert. Datenschutzerklärung, Impressum, Infoteil und `web/llms.txt` nennen Anbieter und Modell und gehen immer mit.

**Das Claude-Modell wechseln** (etwa auf Sonnet):

1. Die Texte oben anpassen.
2. `claude_modell` in `intern/einstellungen.php` setzen.
3. `herkunft_tageslimit_eur` prüfen: Mit Sonnet reserviert der Schluss ein Vielfaches, eine ganze Klasse kann dann an die Grenze stoßen ([KI-Anbieter](entscheidungen/ki-anbieter.md), „Kosten und Tageslimits“).

**Auf Mistral umschalten:**

1. Die Bedingungen von Mistral neu lesen ([DATENSCHUTZ-BETREIBER.md](DATENSCHUTZ-BETREIBER.md), Abschnitt 4) und die Texte oben auf Mistral umschreiben. `werkzeuge/paket.py` warnt beim Bauen, wenn `intern/einstellungen.php` auf Mistral steht.
2. `zsh werkzeuge/schluessel_eintragen.sh mistral`.
3. In `intern/einstellungen.php` `'anbieter' => 'mistral'`.
4. Nachmessen wie im [RUNBOOK](RUNBOOK.md#5-nachmessen). Laufende Gespräche laufen mit der anderen KI weiter.

**Einen dritten Anbieter anbinden:**

1. Rechtliches zuerst: Auftragsverarbeitung, Ort der Verarbeitung, Aufbewahrung, Training, Bedingungen für Minderjährige.
2. Neue Datei `lib/ki/<anbieter>.php` nach dem Vorbild von `lib/ki/mistral.php`: Anfrage mit festem Antwortformat nach JSON-Schema, Antwort in derselben Form (`content`, `stop_reason`, `usage`), Fehler mit `erstattbar` nur bei klarer Ablehnung, Fehlerprotokoll ohne Fremdtext, Schlüssel als `#[\SensitiveParameter]`, Kosten und Kosten-Obergrenze in Euro.
3. Die Datei in die Ladeliste in `lib/laden.php` eintragen, den Anbieter in `lib/ki/frage.php` (Anfrage, Kosten) und in `lib/server/zugang.php` (Schlüssel) ergänzen; `werkzeuge/paket.py` (Schlüssel-Vorlage) und `werkzeuge/schluessel_eintragen.sh` erweitern.
4. Attrappe und Tests nach dem Vorbild von `tests/mistral_attrappe.php`, `tests/server/04_anbieter_mistral.php` und `tests/server/39_anbieter_claude.php`.
5. Rechtstexte, diese Seite und die Entscheidung [KI-Anbieter](entscheidungen/ki-anbieter.md) neu schreiben.
