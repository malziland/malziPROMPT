# Architektur

Wie malziPROMPT aufgebaut ist und was bei einer Anfrage passiert. Was der Server am Prompt sichert, steht in [REGELN.md](REGELN.md).

Grenzwerte stehen hier bewusst nicht. Schalter und Grenzen des Betriebs stehen in [`web/intern/einstellungen.vorlage.php`](../web/intern/einstellungen.vorlage.php), alles andere als Konstante an der genannten Stelle.

| Ich suche … | Wo |
|---|---|
| Überblick in fünf Minuten | [Überblick](#überblick), [Weg eines Prompts](#weg-eines-prompts) |
| wer wen laden darf | [Schichten](#schichten) |
| die Seite im Browser | [Browser](#browser) |
| was `api.php` der Reihe nach tut | [Server](#server) |
| Siegel, Zähler, Frist, Grenzen | [Siegel](#siegel-über-den-verlauf), [Zähler](#zähler-reservierung-abrechnung), [Frist](#frist-je-aufruf), [Absender](#begrenzung-je-absender) |
| eine bestimmte Datei | [Landkarte](#landkarte) |
| die Stelle für eine Änderung | [Wo ändere ich was?](#wo-ändere-ich-was) |

Nachbarn: [SECURITY-MODEL.md](SECURITY-MODEL.md) (was geschützt wird und wovor), [RUNBOOK.md](RUNBOOK.md) (Betrieb), [KI.md](KI.md) (Modell und Anbieter), [entscheidungen/](entscheidungen/README.md) (warum es so gebaut ist).

## Überblick

Drei Beteiligte, eine Richtung:

- **Browser:** eine einzige Seite (`index.html`). Sie hält das Gespräch im Tab und baut jeden Bildschirm aus der Antwort des Servers.
- **Server:** PHP auf einfachem Webspace, Einstieg `api.php`. Nur er kennt den Schlüssel und redet mit der KI.
- **KI-Anbieter:** Claude von Anthropic als Vorgabe (Modell in `claude_modell`, [KI-Anbieter](entscheidungen/ki-anbieter.md)), Mistral über den EU-Endpunkt als umschaltbarer Rückfall. Welcher antwortet, sagt die Einstellung `anbieter`.

Es gibt keine Datenbank, kein Konto und keine Sitzung am Server. Jede Anfrage bringt das ganze bisherige Gespräch mit. Der Server speichert und protokolliert es nie.

```mermaid
sequenceDiagram
    autonumber
    participant B as Browser (index.html)
    participant S as Server (api.php)
    participant D as intern/daten/
    participant K as KI (Claude, Rückfall Mistral)

    B->>S: POST {nachrichten, klasse, siegel[], code?}
    S->>S: Absender, Größe, Form und Klasse prüfen
    S->>D: Siegel-Geheimnis lesen (beim ersten Aufruf anlegen)
    S->>S: jedes Siegel gegen den Verlauf prüfen, dann den Code
    S->>D: unter Sperre: Grenzen prüfen, zählen, Höchstkosten reservieren
    S->>K: Anleitung, Verlauf, Antwortformat
    K-->>S: JSON-Antwort und Token-Verbrauch
    S->>S: Antwort prüfen, bei Mängeln einmal nachfragen
    S->>D: unter Sperre: Reservierung durch echte Kosten ersetzen
    S-->>B: {antwort, inhalt, siegel}
    B->>B: Bildschirm bauen, Stand im Tab speichern
```

## Weg eines Prompts

Die KI macht nur Vorschläge, in vier Anfragen. Ein Schluss ordnet alles und formuliert es aus ([Ablauf](entscheidungen/ablauf.md), [Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

```mermaid
flowchart TD
    K[Klasse] --> I[Idee]
    I --> A1([Anfrage 1])
    A1 --> AU[AUFGABE, Stichwort, Eckdaten]
    AU --> A2([Anfrage 2: Teile inhalte und lage])
    A2 --> HG[Inhalte, Frage zur Person, WOZU]
    HG --> A3([Anfrage 3])
    A3 --> F[Umfang, FORM, Ausgabe]
    F --> A4([Anfrage 4])
    A4 --> P[PASST WENN]
    P --> V[Blatt dazu, Abschlussfrage]
    V --> Z([Schluss: Zuordnung])
    Z --> FP[fertiger Prompt]
```

| Anfrage | Nachrichten im Verlauf | Startet | Bringt |
|---|---|---|---|
| 1 | 1 | nach der Idee | AUFGABE, je Vorschlag die Lücke (Stichwort) und die Eckdaten-Fragen |
| 2 | 3 | Teil „inhalte“ nach dem Stichwort im Hintergrund, bei eigener AUFGABE gleich nach ihr; Teil „lage“ nach den Eckdaten | Teil „inhalte“: Inhalte, bei eigener AUFGABE auch Lücke und Eckdaten; Teil „lage“: Hinweis, Frage zur Person, WOZU |
| 3 | 5 | nach WOZU | Umfang und FORM |
| 4 | 7 | nach der Wahl der FORM | PASST WENN |
| Schluss | 9 (`BAU_NACHRICHTEN`) | nach der Abschlussfrage | den fertigen Prompt |

- **So früh wie möglich.** Jede Anfrage startet, sobald die Eingaben feststehen, die ihr Ergebnis verändern ([Fragen](entscheidungen/fragen.md)).
- **Zwei Teile.** Von Anfrage 2 startet „inhalte“ nach dem Stichwort und „lage“ nach den Eckdaten, die sie kennt ([Ablauf](entscheidungen/ablauf.md), [Fragen](entscheidungen/fragen.md)); im Verlauf steht danach nur „lage“ (`ANFRAGE2_TEILE`).
- **Dazwischen** kann eine [Deutung](REGELN.md#deutung-freier-eingaben) laufen, wenn jemand etwas Uneindeutiges tippt.
- **Ohne KI am Schluss.** Scheitert der Schluss, setzt der Ersatzweg `bauen` den Prompt aus den gewählten Sätzen zusammen (`prompt_bauen()`).

Wann ein Schritt entfällt, steht in [REGELN.md](REGELN.md#wann-ein-schritt-kommt). `tests/lauf.php` geht denselben Weg wie die Seite.

## Schichten

| Schicht | Ordner | Aufgabe | Darf benutzen |
|---|---|---|---|
| Seite | `web/seite/` | Bildschirme, Stand im Tab, freie Eingaben | nur `api.php` über `api()` |
| Einstieg | `web/api.php` | ruft die Schritte des Servers der Reihe nach auf | alles unter `lib/` |
| Server | `lib/server/` | Anfrage, Siegel, Zähler, Kosten, Antworten | KI-Anbindung und Regelbuch |
| KI-Anbindung | `lib/ki/` | Anfrage an den Anbieter, Preise, Schein-KI | Regelbuch |
| Regelbuch | `lib/regeln/` | alle Regeln, festen Sätze und Formate | nur sich selbst, dazu `LEHRPLAN_ORT` aus `lib/laden.php` |

Geladen wird nur über die festen Listen in [`lib/laden.php`](../lib/laden.php), es gibt keinen automatischen Lader ([Aufbau](entscheidungen/aufbau.md)):

| Liste | Inhalt | Wer lädt sie |
|---|---|---|
| `LADELISTE` | Regelbuch und KI-Anbindung | jeder, der `lib/laden.php` einbindet, auch Tests und Ablauf-Simulator |
| `SERVERLISTE` | `lib/server/` | nur `web/api.php` |
| `SCHEINLISTE` | Schein-KI | nur mit eingeschalteter Schein-KI, also im Testpaket |

Im Paket liegt alles unter `intern/` in denselben Ordnern. Werte, die Seite und Server brauchen, setzt der [Paketbau](#paketbau) aus PHP in die Seite ein; sie stehen nie zweimal im Quelltext.

## Browser

Quelle ist [`web/index-vorlage.html`](../web/index-vorlage.html) mit den Dateien aus `web/seite/`. Ausgeliefert wird eine einzige Seite mit eingebetteter Schrift, Icons und Content-Security-Policy.

### Stand im Tab

| Ort | Schlüssel | Inhalt |
|---|---|---|
| `sessionStorage` | `pb_stand8` | Gespräch, Siegel, Wahl, Schritt |
| `sessionStorage` | `pb_klasse` | gewählte Klasse |
| `sessionStorage` | `pb_idee` | getippte Idee, bis Anfrage 1 antwortet |
| `sessionStorage` | `pb_deuten` | eigener Text samt angetippten Vorschlägen, solange die Deutung läuft |
| `localStorage` | `pb_code` | Workshop-Code, falls der Server einen verlangt |

Der Stand überlebt ein Neuladen, nicht das Schließen des Tabs. Ein Stand ohne gültige Klasse gilt nicht. Lehnt der Server den Stand ab (Fehlerart `format`) oder ist er unlesbar, behält die Seite die Klasse, beginnt bei der Idee und sagt es dazu (`SATZ_NEU`).

„Neuen Prompt bauen“ verwirft den Stand und behält die Klasse. Das Logo beginnt ganz von vorn.

### Schritte

Reihenfolge, Quelle und Ring jedes Schritts stehen in `SCHRITTE` (`schritte.js`). `entfaellt()` in `schrittfolge.js` lässt Schritte aus, `naechster()` in `anfragen.js` sucht den nächsten und prüft nach Anfrage 4 noch einmal.

- **Klassenwahl** ist der Startbildschirm und Pflicht: erst die Schule, dann die Klasse, nur durch Antippen, ohne Ring ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).
- **Idee:** frei getippt oder eine der festen Beispiel-Ideen (`IDEEN`), deren Antippen sofort sendet.
- **Stichwort** (`stichwortSchritt()`): Beispiele aus Anfrage 1 und „Weiß ich noch nicht“ als Einzelwahl, darunter das Schreibfeld. Getipptes gilt wörtlich.
- **Eckdaten** (`eckdatenSchritt()`): je Frage eine Reihe Knöpfe; „Weiter“ geht auch ohne Wahl. Ohne gültige Werte steht nur die Frage mit Schreibfeld da. Die Seite kostet keine Anfrage.
- **FORM** hat zusätzlich die Reihen Umfang ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)) und Ausgabe ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)); Text im Chat ist vorgewählt. Der gewählte Umfang steht vorn in FORM.
- **Blatt dazu** (`vorbildFrage()`) und **Abschlussfrage** (`ERGAENZUNG`, [Fragen](entscheidungen/fragen.md)) stellt die Seite selbst, ohne Anfrage.
- EHRLICHKEIT und ERST FRAGEN haben keinen Bildschirm; ihre Sätze setzt der Server.

**Fakten zur AUFGABE.** Stichwort und Eckdaten gehören zum gewählten Vorschlag (`fakt()`, Kennung `aufgabeNr`). Bei selbst geschriebener AUFGABE (`eigeneAufgabe()`) bringt sie der Teil „inhalte“ von Anfrage 2 (`mitFakten()`); die Seite wartet darauf (`teilNoetig()`). Das Stichwort steht dann in Anfrage 3, weil Anfrage 2 es nicht kannte ([Ablauf](entscheidungen/ablauf.md)).

**Was die Seite schickt.** Anfrage 2 bis 4 bauen `text2()`, `text3()` und `text4()`; Anfrage 3 nennt dabei Eckdaten, offene Fragen und die Antwort auf die Frage zur Person, Anfrage 4 die gewählte FORM. Zum Schluss gehen neben den Antworten auch die gestellten Fragen mit: `stichwort_frage`, `eckdaten_fragen` (Art, Wortlaut, Bezug) und `inhalte_frage`, dazu leer gelassene Inhalte als `offen`. So weiß der Server, was gefragt und nicht beantwortet ist ([Fragen](entscheidungen/fragen.md)).

### Wählen und weitergehen

- Antippen markiert nur (`aria-pressed`). Weiter geht es mit „Weiter“, gesperrt ohne Wahl, außer bei Schritten, die leer bleiben dürfen.
- Einzelwahl zeigt Kreise, ein neues Antippen ersetzt die Markierung und leert ein offenes Schreibfeld. Mehrfachwahl zeigt Kästchen und „Mehrere möglich“: Inhalte, Frage zur Person, FORM, PASST WENN. Gewählte FORM-Sätze verbindet die Seite zu einem Text.
- Ist das Schreibfeld offen, steht statt „Weiter“ der Knopf unter dem Feld (`bindeSelbst()`). Ob ein Knopf mitzählt, sagt eine Zeile darunter (`knopfZeile()`, [Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)).
- Getipptes liest die Seite selbst, wenn es eindeutig ist (`muster()` in `eingabe.js`), sonst fragt sie den Server ([Deutung](REGELN.md#deutung-freier-eingaben)).
- Der Ring zählt ab der Idee und nur vorwärts ([Fragen](entscheidungen/fragen.md)). „danach:“ nennt den Baustein des nächsten Schritts, der wirklich kommt (`ringVon()`).

### Zurück

„← zurück“ steht auf jedem Bildschirm außer der Klassenwahl und kostet keine Anfrage.

| Von | Wohin |
|---|---|
| einem Schritt | zum vorigen, der wirklich kam (`zurueck()`), mit der früheren Wahl |
| der AUFGABE oder dem ersten Schritt nach einer übernommenen AUFGABE | zur Idee mit ihrem Text (`zurIdee()`) |
| der Idee | zur Klassenwahl (`zurKlasse()`); Klasse und Stand sind dann vergessen |
| dem fertigen Prompt | zum letzten Schritt (`zurFertig()`), Verlauf und Siegel bleiben |
| Code- und Grenz-Bildschirm | zum Schritt davor (`zurVorFehler()`) |
| einer Wartekarte | Anfrage abbrechen, zuletzt gezeigter Schritt (`standZurueck()`) |
| einer laufenden Deutung | Deutung abbrechen, der Text steht wieder im Feld |

- **Geänderte Antwort.** Die Seite holt die Anfragen neu, die daran hängen, und verwirft die Wahl daraus. Eine neue AUFGABE setzt den Verlauf auf den Stand vor Anfrage 2 zurück (`aufgabeNeu()`).
- **Anfrage 2** bleibt nur, solange der Stand noch die AUFGABE und das Stichwort trägt, zu denen sie gefragt wurde (`k2Weg()`). Ihr Teil „lage“ kommt neu, wenn sich die Eckdaten ändern, solange keine seiner Fragen beantwortet ist (`vorab2()`).
- **Eigener Text**, der keinem Vorschlag entspricht, steht wieder im offenen Feld und wird unverändert ohne neue Deutung übernommen.
- **Neuer Code.** Er wiederholt dieselbe Anfrage; gibt es keine, führt er dorthin zurück, wo die Person war.

### Warten und Fehler

- Jede Anfrage geht über `api()` in `verbindung.js` und wartet höchstens die [Frist](#frist-je-aufruf) plus `SEITE_LUFT_S`, eine Deutung höchstens `DEUTEN_ZEIT_S`.
- Scheitert sie an Zeit, Netz oder KI, bleibt die Seite beim Schritt davor und bietet „Nochmal versuchen“ für genau diese Anfrage an (`nochmalLos`). Nach einem Neuladen fehlt der Knopf, darum zeigt sie die Meldung dann nicht mehr.
- Eigene Bildschirme gibt es für den Workshop-Code und die Tagesgrenzen (gesamt und je Herkunft). Ist eine Anfrage zu lang oder lehnt die KI sie ab, bleiben Idee und Antworten: Bei der Idee steht sie mit Hinweis wieder im Feld, sonst kommt der Schritt davor mit dem Hinweis. „Nochmal versuchen“ fehlt dann, dieselbe Anfrage brächte dasselbe Ergebnis.
- Nach einem Hinweis zur Eingabe („Fotos … kann ich nicht nehmen“) stehen Text und Häkchen wieder da (`textWieder()`).
- **Längen** kommen aus einer Quelle: Schreibfeld `DEUTEN_MAX_EINGABE`, Nachricht `MAX_EINGABE_ZEICHEN` (`lib/server/anfrage.php`), Feld im Bau `BAU_FELD_MAX`. Nur darüber kappt die Seite (`kappe()`).

### Bedienung und Darstellung

- **Ansagen.** Warten, neue Frage und Kopieren gehen in eine höfliche Live-Region, Fehler in eine dringende (`ansagen()`). Hinweise sind über `aria-describedby` verbunden.
- **Doppeltipp.** Kurz nach jedem Bildschirmwechsel nimmt die Seite keinen Zeiger-Klick an (`KLICKSPERRE_MS`); die Tastatur gilt immer.
- **Ton.** Beim Weitergehen klingt ein kurzer Ton aus der Seite selbst (`tropfen()`).
- **Knöpfe im Raster** sind gleich breit und gleich hoch. Überschriften trennen keine Silben; lange Wörter trennt der Browser nur in der Anzeige, nie im kopierten Text.
- **Fußzeile** mit drei Kacheln auf allen drei Seiten, darüber auf der Startseite der Zähler. „Was ist malziPROMPT?“ öffnet den Infoteil (`ueber()`), `./#ueber` beim Laden; zwei Knöpfe schließen ihn.
- **Sicherheit.** Alles von der KI wird vor dem Einsetzen maskiert (`esc()`). Die Seite verbindet sich nur mit `api.php` (CSP `connect-src 'self'`).

## Server

[`web/api.php`](../web/api.php) ist nur der Einstieg und ruft die Schritte aus `lib/server/` auf. Die Reihenfolge ist Absicht: billige Prüfungen zuerst, gezählt wird erst eine gültige Anfrage, gefragt wird die KI erst mit reservierten Kosten.

| Nr. | Schritt | Funktion | Scheitert mit |
|---|---|---|---|
| 1 | Einstellungen, Zeitzone, Frist | `einstellungen_laden()`, `frist_setzen()` | 500 |
| 2 | Form der Anfrage | `absender_pruefen()`, `koerper_lesen()`, `auftrag_lesen()` | 400, 403, 405, 413, 415 |
| 3 | Siegel | `siegel_pruefen()` | 400 |
| 4 | Workshop-Code | `code_pruefen()` | 401 |
| 5 | Anbieter und Schlüssel | `anbieter_waehlen()` | 503 |
| 6 | Zähler und Reservierung | `aufruf_zaehlen()` | 429, 500 |
| 7 | Anfrage an die KI | `ki_mit_zweitem_versuch()` | 502, 504 |
| 8 | Abrechnung | `konto_abrechnen()` | |
| 9 | Antwort prüfen | `antwort_auswerten()` | 422, 502 |
| 10 | Neuversuch | `vorschlaege_neuversuch()` | 502 |
| 11 | Antwort an die Seite | `vorschlaege_beantworten()` | |

**Zu 2, Absender.** Nur POST und nur `Content-Type: application/json`. Ein mitgeschickter `Origin` muss Schema, Host und Port der Anfrage tragen (`origin_eigen()`); HTTPS gilt auch hinter einem Proxy (`X-Forwarded-Proto`). So löst keine fremde Seite über den Browser ihrer Besucher Anfragen aus: Ein JSON-POST braucht eine CORS-Vorabprüfung, und die scheitert.

**Zu 2, Verlauf.** Nachrichten wechseln streng zwischen `user` und `assistant`, beginnen und enden mit `user`, haben nur bekannte Blockarten und keine Zusatzfelder (`nachrichten_pruefen()`). Erlaubt sind nur die Längen aus [Weg eines Prompts](#weg-eines-prompts). Jede Anfrage trägt eine gültige `klasse`; im Bau steht dieselbe ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).

**Zu 2, Sonderwege:**

| Anfrage | Was passiert |
|---|---|
| `bauen` | setzt den Prompt ohne KI und ohne Zähler zusammen und endet (`bauen_beantworten()`) |
| `zaehler` | liest die Zahl fertiger Prompts und endet (`zaehler_beantworten()`) |
| `deuten` | läuft ohne Verlauf und Siegel weiter; ist der Schalter `deuten` aus, kommt sofort „keine Deutung“, ohne Zähler |

**Zu 4.** Nur bei `code_pflicht`. Ein falscher Code bremst die Antwort.

**Zu 7.** Anleitung ist `intern/system-prompt.txt`, bei der Deutung `intern/deuten.txt`, beim Schluss `intern/zuordnen.txt`. `ki_verlauf()` setzt Klasse und Lehrplan-Auszug nur in die Kopie für die KI; der Verlauf und sein Siegel bleiben ohne. Das Antwortformat erklärt [REGELN.md](REGELN.md#antwortformate).

**Zu 8.** Abgerechnet wird nach jeder KI-Anfrage, auch nach Nachfrage und Neuversuch.

**Zu 9.** Lehnt das Modell ab, folgt 422, bei abgeschnittener Antwort 502. Sonst prüfen die [Regeln für Vorschläge](REGELN.md#vorschläge-der-ki) Form und Inhalt, mit höchstens einer Nachfrage. Danach bringen `aufgabe_fakten()`, `anfrage2_fakten()` und `lehrplan_ergaenzen()` die Antwort in die Form der Seite.

**Zu 10** ([Ablauf](entscheidungen/ablauf.md)). Ist die Antwort unbrauchbar, schickt der Server dieselbe Anfrage genau einmal neu, wenn Zeit und Reservierung reichen. Sie geht durch dieselbe Auswertung. Scheitert auch sie, kommt 502 mit der Bitte, es nochmal zu versuchen. Ins Protokoll kommen nur Grund und Ausgang.

**Zu 11.** Die Seite bekommt den Bildschirm, den unveränderten Inhalt für den nächsten Verlauf und das neue Siegel.

Fehlermeldungen enthalten keine Interna. Ins Fehlerprotokoll gehen nur Status und Fehlerart, nie Text aus dem Gespräch oder vom Anbieter. Scheitert eine Deutung oder besteht sie die Prüfung nicht, gilt eine Deutung allein aus der Eingabe (`deutung_ersatz()`): nur Nummern und gesäuberte Wörter, nie Rohtext.

### Zuordnung

Beim Schluss trägt die neunte Nachricht alle gewählten Teile als JSON. `bau_pruefen()` prüft Felder, Längen, Klasse und ob der Prompt eine Lücke hätte. Dann läuft `zuordnung_ablauf()`: zuordnen, glätten, prüfen, reparieren, höchstens einmal nachfragen, die bessere Fassung wählen.

Der Schluss liefert immer einen Prompt: Ohne brauchbare Antwort der KI gilt die zusammengesetzte Fassung (`prompt_bauen()`). Alle Regeln dazu: [REGELN.md, Zuordnung](REGELN.md#zuordnung).

### Siegel über den Verlauf

Der Verlauf liegt im Browser und könnte dort verändert werden. Darum trägt jede KI-Antwort ein Siegel: `HMAC-SHA256` über Kennung, gewählte Klasse und den ganzen Verlauf bis einschließlich dieser Antwort (`siegel()` in `lib/server/siegel.php`, [Schutz der Schnittstelle](entscheidungen/schnittstelle.md)).

- Der Server prüft bei jeder Anfrage jedes Siegel. Eine echte Antwort lässt sich so auch nicht an eine andere Stelle, in ein anderes Gespräch oder zu einer anderen Klasse verpflanzen.
- Der geheime Wert liegt in `intern/daten/geheimnis.php`, entsteht beim ersten Aufruf aus Zufallsbytes und wird nie verschickt. Wird die Datei gelöscht, müssen alle laufenden Gespräche neu beginnen.
- Wer das Format der Nachrichten ändert, ändert die Kennung des Siegels und den Schlüssel des Stands im Tab mit.

### Zähler, Reservierung, Abrechnung

`intern/daten/zaehler.json` hält:

- je Kalendertag (Einstellung `zeitzone`) Aufrufe mit KI und Kosten;
- je Code Bauten, Antworten und Kosten;
- je Herkunft Kosten des Tages und Anfragen der laufenden Minute;
- gesamt die Zahl fertiger Prompts.

Jede Änderung läuft unter `flock` auf `zaehler.lock`, wird erst in eine neue Datei geschrieben und dann in einem Schritt ersetzt.

**Grundsatz:** Vor jeder KI-Anfrage ist ihre Obergrenze reserviert, danach wird abgerechnet.

1. **Davor** prüft `aufruf_zaehlen()` Tagesdeckel (`tagesdeckel_antworten`), Euro-Limit (`tageslimit_eur`), Absendergrenzen und Code. Verbrauch plus Höchstkosten dürfen die Grenze erreichen, nicht übersteigen. So überholen auch viele gleichzeitige Anfragen das Limit nicht.
2. **Danach** ersetzen die echten Kosten die Reservierung, solange noch derselbe Tag ist.
3. **Bei einem Fehler** wird nur zurückgebucht, wenn der Anbieter klar abgelehnt hat oder keine Verbindung zustande kam. Nach Zeitüberschreitung, unlesbarer Antwort oder ohne Verbrauchsangabe zählt die Obergrenze (`anfrage_kosten()`).
4. **Unlesbarer Zähler:** Der Server antwortet mit 500 und fragt die KI nicht.

**Mehrere KI-Anfragen je Aufruf** (zweiter Versuch, Nachfrage, Neuversuch, Zuordnungen) teilen sich ein Konto (`konto_reservieren()`, `konto_verbuchen()`, `konto_abrechnen()` in `lib/server/kosten.php`). Nicht gebrauchtes Geld nutzt die nächste Anfrage; reicht es nicht, reserviert `nachreservieren()` den Rest unter denselben Grenzen. Geht das nicht, unterbleibt sie. Gezählt wird der Aufruf nur einmal.

**Schluss und Deutung.** Der Schluss reserviert vorab beide Zuordnungen. Eine Deutung zählt wie jede Anfrage, beim Code gegen `ANTWORTEN_JE_BAU`, nicht als neuer Bau.

**Code.** Kam keine Antwort und hat der Aufruf nichts gekostet, bekommt der Code Antwort und Bau zurück (`code_zurueckgeben()`). Was Geld kostete, zählt immer.

**Schätzung.** Die Obergrenze rechnet Eingabegröße und Ausgabe-Grenze (`MAX_AUSGABE_TOKEN`, `DEUTEN_AUSGABE_TOKEN`, `ZUORDNEN_AUSGABE_TOKEN`) mit den Preisen aus `lib/ki/`. Eingabe-Token aus Bytes zu schätzen ist keine harte Obergrenze ([SECURITY-MODEL.md](SECURITY-MODEL.md), Restrisiken).

### Zähler fertiger Prompts

Geht nach dem Schluss ein Prompt an die Seite, zählt `prompt_fertig_zaehlen()` ihn. Gespeichert wird nur die Zahl, gesamt und ohne Tagesgrenze.

- **Nicht doppelt.** Je gezähltem Prompt merkt sich der Tagesabschnitt eine Marke: den Anfang eines SHA-256 über das letzte Siegel. Aus ihr lässt sich nichts ablesen; die erste Anfrage an die KI an einem späteren Tag löscht sie. Derselbe Schluss nach Mitternacht zählt darum noch einmal, zwei wortgleiche Gespräche am selben Tag zählen einmal.
- **Nicht gezählt** werden Schein-KI und der Ersatzweg `bauen`: Er trägt kein Siegel und ließe sich beliebig oft aufrufen.
- **Anzeige.** Ab `zaehler_schwelle` (eingeschlossen) liefert der Server die Zahl, die Seite zeigt `ZAEHLER_SATZ_ZAHL`. Darunter, ohne Zählerdatei oder bei einem Fehler verlässt keine Zahl den Server, und die Seite zeigt `ZAEHLER_SATZ_FEST`. Die Abfrage legt nichts an und zählt sich nicht selbst.

### Frist je Aufruf

Jeder Aufruf hat ein Zeitbudget ab dem Eingang der Anfrage: `ki_frist_s`, beim Schluss `ki_frist_schluss_s`, das zwei ganze Zuordnungen trägt ([KI-Anbieter](entscheidungen/ki-anbieter.md)). Jede KI-Anfrage bekommt beim Anbieter nur, was davon übrig ist (`frist_rest()`), eine Deutung höchstens `DEUTEN_ZEIT_S`, eine Zuordnung höchstens `ZUORDNEN_ZEIT_S`.

| Weitere Anfrage | Startet nur, wenn |
|---|---|
| zweiter Versuch nach 5xx oder Zeitüberschreitung (`ki_nochmal()`), nach `KI_PAUSE_S` | mindestens `KI_REST_MIN_S` übrig ist |
| Nachfrage nach Mängeln | so viel übrig ist, wie die erste Anfrage brauchte; sonst gilt die erste Antwort |
| Neuversuch | ebenso, mindestens `KI_REST_MIN_S` |

Alle brauchen dazu ihre Reservierung. Ist die Frist um, bevor eine Antwort da ist, kommt 504 mit der Fehlerart `zeit`.

Eine eigene `einstellungen.php` kann beide Fristen nur kürzen. Die Seite bekommt ihre Wartezeit beim Bauen aus der Vorlage, plus `SEITE_LUFT_S`. `set_time_limit()` gibt PHP die Frist und etwas Luft zum Abrechnen. Ob der Webspace einen Aufruf so lange laufen lässt, wird nach dem Hochladen geprüft ([RUNBOOK.md](RUNBOOK.md)).

### Begrenzung je Absender

Damit nicht eine Herkunft das Tagesbudget aller aufbraucht, zählt der Server je Herkunft die Kosten und die Aufrufe pro Tag (`herkunft_tageslimit_eur`, `herkunft_je_tag`, beide nur ohne Workshop-Code) und die Anfragen pro Minute (`herkunft_je_minute`).

Herkunft ist nicht die IP-Adresse, sondern ein Kurzwert: der Anfang eines HMAC über Datum und Anschluss mit dem geheimen Wert (`herkunft()`). Der Anschluss ist bei IPv4 die Adresse, bei IPv6 ihr /64-Bereich (`anschluss()`). Er lässt sich ohne ihn nicht zurückrechnen und ist am nächsten Tag ein anderer. Eine Schulklasse hinter einer gemeinsamen Adresse teilt sich diese Grenzen ([Schutz der Schnittstelle](entscheidungen/schnittstelle.md)).

## Anbieter

[`lib/ki/claude.php`](../lib/ki/claude.php) und [`lib/ki/mistral.php`](../lib/ki/mistral.php) sprechen die Schnittstelle direkt über `curl`, ohne SDK, und geben die Antwort in derselben Form zurück. Jede KI-Anfrage geht durch die Weiche `ki_frage()`, jede Obergrenze durch `ki_kosten_obergrenze_eur()`, beide in `lib/ki/frage.php`. Der Ablauf ist damit für beide gleich.

Unterschiede: Claude bekommt [feste Antwortformate](REGELN.md#antwortformate) und keine Temperatur; nur für Mistral gelten `MISTRAL_TEMPERATUR` und der Schalter für den EU-Endpunkt (`mistral_eu`). Mehr in [KI.md](KI.md).

Die Schein-KI liefert feste Antworten im echten Format, ohne Netz und Kosten, und kommt nur ins Testpaket.

## Dateien am Server

| Pfad | Inhalt | Herkunft |
|---|---|---|
| `index.html`, `impressum.html`, `datenschutz.html` | Seiten mit eingebetteter Schrift, Icons und CSP | Paket |
| `api.php` | Einstieg des Servers | Paket |
| `version.txt` | Version, Commit, Bauzeit | Paket |
| `.htaccess` | Zeichensatz, HTTPS, Sicherheits-Kopfzeilen, keine Verzeichnislisten | Paket |
| `.well-known/security.txt` | Meldeweg für Sicherheitslücken | Paket |
| `icons/`, `manifest.webmanifest`, `robots.txt`, `sitemap.xml`, `llms.txt` | Icon, Handy, Suchmaschinen | Paket |
| `dokumente/` | PDFs: Kurzanleitung, Konzept und Belege | Paket |
| `intern/.htaccess` | sperrt den Ordner für Aufrufe von außen | Paket |
| `intern/*.php`, `intern/regeln/`, `intern/ki/`, `intern/server/` | Ladelisten, Regelbuch, KI-Anbindung, Server, Vorlagen für Einstellungen und Schlüssel | Paket |
| `intern/*.txt` | Anleitungen für Vorschläge, Zuordnung und Deutung | Paket |
| `intern/lehrplan_*.json` | Lehrplan je Schule der Klassenwahl | Paket |
| `intern/schluessel.php`, `intern/schluessel_mistral.php` | API-Schlüssel | vom Betreiber eingetragen |
| `intern/einstellungen.php` | eigene Einstellungen (optional) | vom Betreiber angelegt |
| `intern/daten/zaehler.json`, `zaehler.json.alt`, `zaehler.lock`, `geheimnis.php` | Zähler, zweite Ablage desselben Stands, Sperre, Siegel-Geheimnis | entsteht am Server |

## Paketbau

[`werkzeuge/paket.py`](../werkzeuge/paket.py) baut alles, was hochgeladen wird. Ausgeliefert wird nur, was es nach `dist/` schreibt.

1. **Kennung** aus `VERSION` und dem kurzen Commit, mit `.geaendert`, wenn der Arbeitsbaum nicht sauber ist.
2. **Seiten:** [`werkzeuge/seiten_bauen.py`](../werkzeuge/seiten_bauen.py) setzt `web/seite/`, Schrift, Icons und die Werte aus PHP in die Vorlagen ein. Jede Datei steht in der Vorlage genau einmal als Zeile `{{SEITE <datei>}}`; fehlt eine oder steht sie doppelt, bricht der Bau ab.
3. **CSP** als `meta`-Angabe: `default-src 'none'`, `script-src` nur mit dem Hash jedes eingebetteten Skripts, `connect-src 'self'`. Was per `meta` nicht geht (`frame-ancestors`, HSTS), setzt `web/.htaccess`.
4. **Lehrpläne:** [`werkzeuge/lehrplan_bauen.py`](../werkzeuge/lehrplan_bauen.py) macht aus `docs/lehrplaene/daten/` je Schule eine Datei.
5. **Testpaket** `dist/malziprompt-test/` mit Schein-KI und Prüfsummen der Quellen (`intern/quellen.json`). Daran erkennen die Tests ein veraltetes Paket.
6. **Riegel:** `php tests/lauf_alle.php` gegen das Testpaket. Nur bei Grün entsteht das **Upload-Paket** `dist/malziprompt/`. `--live` verlangt einen sauberen Arbeitsbaum und nimmt die `noindex`-Zeile heraus.

Schlüssel und eigene Einstellungen eines früheren Baus bleiben im Ordner; `intern/daten/` kommt nie ins Upload-Paket. `dist/` steht in `.gitignore`, weil die Pakete Schlüssel enthalten können.

## Tests

Alles hier läuft ohne Netz und ohne Kosten, außer `tests/lauf.php`. Nachweise und Stand: [VERIFICATION.md](VERIFICATION.md).

| Ort | Was |
|---|---|
| `tests/lauf_alle.php`, `tests/server/` | Server-Tests in nummerierten Abschnitten gegen das Testpaket; einzelne per Nummer |
| `tests/seite/` | Ablauf der Seite mit node, ohne Browser: späte Antworten, „zurück“ im Warten, geänderte Eckdaten (läuft in den Server-Tests mit) |
| `tests/golden/` | goldene Ausgaben: Der Umbau muss sie Byte für Byte wiedergeben ([README](../tests/golden/README.md)) |
| `tests/rauchtest.sh`, `tests/browser_klassenwahl.mjs`, `tests/browser/` | Ablauf im echten Browser mit Schein-KI |
| `tests/lauf.php`, `tests/messlauf/` | Ablauf-Simulator: spielt ein Gespräch mit denselben Anfragen und Regeln wie die Seite. Mit Schein-KI (`PB_TROCKEN=1`) oder Wiedergabe kostenlos; mit echter KI **kostet er beim eigenen Anbieter Geld** |
| `tests/faelle/` | Fallsammlungen für Ablauf-Simulator und Tests, ohne echte Daten von Jugendlichen; an ihrer Prüfsumme hängen aufgezeichnete Läufe ([README](../tests/faelle/README.md)) |
| `tests/hilfen/` | gemeinsame Helfer: Testserver, Vergleich, Paketstand, Aufräumen und Riegel gegen einen Abbruch vor dem Ergebnis |
| `tests/eingabe.php` | Nachbau der Eingabe-Logik der Seite für den Ablauf-Simulator |
| `tests/mistral_attrappe.php`, `tests/ki_wiedergabe.php` | Anbieter-Attrappe und Wiedergabe aufgezeichneter Antworten |
| `tests/wiedergabe.php`, `tests/person_wissen.php` | Ablauf-Simulator: die simulierte Person antwortet wie in einem früheren Lauf; was die Person über den Fall weiß |
| `tests/zuordnung_nachlauf.php` | rechnet nur den Schluss eines gespeicherten Laufs neu, an denselben Wahlen |
| `tests/regelbuch_im_paket.php` | Regelbuch im Paket gleich Quelle |

## Werkzeuge

| Ort | Was |
|---|---|
| `werkzeuge/pruefkette.sh` | alles wie in der CI: Syntax, Riegel, PHPStan, Testpaket, Tests, goldene Ausgaben, gitleaks, Browser |
| `werkzeuge/paket.py`, `werkzeuge/seiten_bauen.py`, `werkzeuge/lehrplan_bauen.py` | Paket bauen, Seiten mit CSP bauen, Lehrplandaten je Schule bauen ([Paketbau](#paketbau)) |
| `werkzeuge/betreiber.beispiel.json` | erfundene Betreiberdaten für Test- und Probepaket; Vorlage für `privat/betreiber.json`, aus der der Paketbau Impressum und Datenschutzerklärung füllt |
| `werkzeuge/riegel/` | Datei- und Funktionslänge, tote Funktionen, verbotene Suchmuster, Landkarte, Ladeliste, PHPStan, Untergrenzen der Prüfmenge (`sollmenge.py`) ([Aufbau](entscheidungen/aufbau.md)); Ausnahmen in `ausnahmen.json` |
| `werkzeuge/paket_pruefen.py` | Prüfung des Upload-Pakets: vollständig, nichts zu viel, Schutzschalter richtig; mit Gegenprobe |
| `werkzeuge/schluessel_eintragen.sh` | Schlüssel verdeckt eintragen, nur durch den Menschen |
| `werkzeuge/icons_bauen.py`, `werkzeuge/readme_bilder.mjs` | Icons, Bilder der README |

Die CI (`.github/workflows/pruefung.yml`) prüft mit der kleinsten und der neuesten PHP-Version. `.githooks/pre-commit` prüft Syntax und Geheimnisse vor jedem Commit.

## Wo ändere ich was?

Nach jeder Änderung an einer Quelle des Pakets zuerst das Testpaket neu bauen. Für Länge und Aufbau der Dateien gelten die Regeln in [AGENTS.md](../AGENTS.md) und die Entscheidung [Aufbau](entscheidungen/aufbau.md).

| Ich will … | Stelle |
|---|---|
| eine Grenze oder einen Schalter des Betriebs | `web/intern/einstellungen.vorlage.php` |
| einen festen Satz im Prompt | `lib/regeln/saetze/feste_saetze.php`; ERST FRAGEN und WOZU auch `lib/regeln/erst_fragen/wunsch.php` |
| Vorschläge oder Fragen der KI | `prompts/system-prompt.txt`, Format in `lib/regeln/formate/anfragen.php` |
| die Formulierung des fertigen Prompts | `prompts/zuordnen.txt`, Definition in `lib/regeln/zuordnung/definition.php` |
| eine Prüfung der Vorschläge | `lib/regeln/antworten/` |
| eine Prüfung des fertigen Prompts | `lib/regeln/zuordnung/`, gemeinsame Begriffe in `lib/regeln/text/` |
| das Verstehen freier Eingaben | `prompts/deuten.txt`, `lib/regeln/deutung/`, Seite `eingabe.js`, dazu `tests/eingabe.php` |
| Schulen und Klassen | `KLASSENWAHL` in `lib/regeln/klassenwahl/klassen.php` |
| Lehrpläne | `docs/lehrplaene/daten/` |
| Reihenfolge oder Ring der Schritte | `web/seite/programm/schritte.js`, dazu `tests/messlauf/` |
| wann ein Schritt entfällt | `web/seite/programm/schrittfolge.js`, Struktur in `lib/regeln/formate/anfragen.php`, dazu `tests/messlauf/` |
| Aussehen | `web/seite/gestaltung/` |
| Texte außerhalb der Schritte | `web/index-vorlage.html`, Impressum und Datenschutz in `web/` |
| Modell, Preise, Schnittstelle | `lib/ki/claude.php`, `lib/ki/mistral.php` |
| das Format der Nachrichten | `lib/server/anfrage.php`, dazu Kennung in `lib/server/siegel.php` und `pb_stand8` |
| eine neue Datei unter `lib/` | Ladeliste `lib/laden.php` und [Landkarte](#landkarte) |

## Landkarte

Jede Datei unter `lib/` und `web/seite/` steht hier mit einer Zeile; das prüft `werkzeuge/riegel/pruefen.py`.

### Startseite: Dateien

Die Reihenfolge der Zeilen `{{SEITE <datei>}}` in der Vorlage ist die Reihenfolge in der fertigen Seite.

| Datei | Inhalt |
|---|---|
| `web/seite/gestaltung/grundlagen.css` | Schrift, Farben, Grundeinstellungen |
| `web/seite/gestaltung/aufbau.css` | Aufbau der Seite, Kopf mit Wortmarke und Klasse |
| `web/seite/gestaltung/infoteil.css` | Infoteil „Was ist malziPROMPT?“ |
| `web/seite/gestaltung/fusszeile.css` | Kacheln, Rechtliches, Zähler fertiger Prompts |
| `web/seite/gestaltung/schritt.css` | Frage, Vorschläge, Schreibfeld, Fortschrittsring, „zurück“ |
| `web/seite/gestaltung/fertig.css` | fertiger Prompt, Knöpfe, Wartekarte |
| `web/seite/gestaltung/umbruch.css` | Trennung und Umbruch langer Wörter |
| `web/seite/gestaltung/klassenwahl.css` | Schulen und Klassen |
| `web/seite/gestaltung/eckdaten.css` | Reihen der Eckdaten-Seite, ruhige Fassung ohne Bewegung |
| `web/seite/gestaltung/uebergang.css` | Übergang von der Klassenwahl zur Idee |
| `web/seite/programm/grundlagen.js` | Werte, die beim Bauen aus `lib/` kommen, kleine Helfer |
| `web/seite/programm/schritte.js` | Reihenfolge der Schritte, feste Fragen (Blatt, Abschlussfrage) |
| `web/seite/programm/zustand.js` | Stand im Tab, laufende Anfrage, Abbruch, Speichern |
| `web/seite/programm/oberflaeche.js` | Ring, Kopf, Frage, Ansagen, Ton, Wechsel des Bildschirms |
| `web/seite/programm/verbindung.js` | eine Anfrage an `api.php` mit Wartegrenze |
| `web/seite/programm/schreibfeld.js` | Schreibfeld und „ich schreib's selbst“ |
| `web/seite/programm/start.js` | Anfang und Neubeginn, Logo |
| `web/seite/programm/fussbereich.js` | Infoteil öffnen und schließen, Zähler fertiger Prompts |
| `web/seite/programm/klassenwahl.js` | Schule und Klasse wählen, Übergang zur Idee |
| `web/seite/programm/idee.js` | Idee eingeben und abschicken |
| `web/seite/programm/schrittfolge.js` | welche Schritte kommen oder entfallen, Kopf eines Schritts |
| `web/seite/programm/vorschlaege.js` | Schritt mit Vorschlägen, Umfang und Ausgabe |
| `web/seite/programm/stichwort.js` | Pflicht-Stichwort |
| `web/seite/programm/abschlussfrage.js` | „Fehlt noch etwas Wichtiges?“ |
| `web/seite/programm/eckdaten.js` | Eckdaten-Seite |
| `web/seite/programm/zurueck.js` | ein Schritt zurück, neue AUFGABE |
| `web/seite/programm/eingabe.js` | Getipptes ohne KI deuten (Nummern, „egal“, eigener Text) |
| `web/seite/programm/deutung.js` | Getipptes von der KI deuten lassen |
| `web/seite/programm/auswahl.js` | Wahl übernehmen oder zurücknehmen, weiter |
| `web/seite/programm/anfragen.js` | Anfragen 2 bis 4, nächster Schritt |
| `web/seite/programm/fertig.js` | Prompt bauen lassen und anzeigen |
| `web/seite/programm/code_und_grenzen.js` | Workshop-Code, Tagesgrenze, Weg zurück danach |
| `web/seite/programm/ki_fragen.js` | sichtbar auf die KI warten, Antwort oder Fehler |
| `web/seite/programm/los.js` | Anfang beim Laden, weiter nach dem Neuladen |

### Server und KI-Anbindung: Dateien

| Datei | Inhalt |
|---|---|
| `lib/laden.php` | Ladelisten und Laden in fester Reihenfolge |
| `lib/server/fehler.php` | Antworten an die Seite: Erfolg, Fehler, unerwartete Ausnahme |
| `lib/server/vorgaben.php` | Einstellungen des Betreibers, Frist je Aufruf |
| `lib/server/zaehler.php` | `zaehler.json`: lesen und schreiben unter Sperre, Aufruf zählen und reservieren, fertige Prompts |
| `lib/server/siegel.php` | Siegel über den Verlauf, Kurzwert der Herkunft, geheimer Wert |
| `lib/server/anfrage.php` | Form der Anfrage: Methode, Origin, Größe, Aufbau des Verlaufs |
| `lib/server/zugang.php` | Workshop-Code, Anbieter und Schlüssel |
| `lib/server/ohne_ki.php` | Anfragen ohne KI: `bauen` und `zaehler` |
| `lib/server/auftrag.php` | was die KI tun soll: Deutung, Vorschläge einer Stufe oder Schluss |
| `lib/server/kosten.php` | Konto eines Aufrufs: reservieren, verbuchen, abrechnen |
| `lib/server/ki_aufruf.php` | Anleitung, Nachrichten und Format für die KI, Obergrenze, zweiter Versuch |
| `lib/server/deutung.php` | Deutung fragen und antworten |
| `lib/server/schluss.php` | Schluss mit den Zuordnungen |
| `lib/server/auswerten.php` | Vorschläge auswerten, Nachfrage bei Mängeln |
| `lib/server/vorschlaege.php` | Anfrage 1 bis 4, Neuversuch, gesiegelte Antwort |
| `lib/ki/frage.php` | Weiche zwischen den Anbietern, Senden, Kosten je Anfrage, Temperatur, Pausen |
| `lib/ki/claude.php` | Anfrage an Anthropic, Preise je Modell |
| `lib/ki/mistral.php` | Anfrage an Mistral, Preise |
| `lib/ki/schein_start.php` | Schein-KI: Antworten auf Anfrage 1 (nur Testpaket) |
| `lib/ki/schein_ki.php` | Schein-KI: alle anderen Antworten (nur Testpaket) |

### Regelbuch: Dateien

Die Reihenfolge der Tabelle ist die Ladereihenfolge. Die Regeln selbst erklärt [REGELN.md](REGELN.md).

Der Feinschliff ist im Betrieb abgelöst durch die Zuordnung ([Sieben Bausteine](entscheidungen/sieben-bausteine.md), [Ablauf](entscheidungen/ablauf.md)). Aus seinem Ordner braucht der Betrieb noch die Prüfung des Baus, die Abschlussfrage und Wortlisten; den Rest rufen nur Tests auf.

| Datei | Thema |
|---|---|
| `lib/regeln/text/muster.php` | Mustermaschine: Hüllen um preg_* und die eine Fangstelle je Prüfung |
| `lib/regeln/gemeinsam/grundwerte.php` | Bausteine, Ausgabe-Obergrenze und die Muster für eigene Eingaben, die auch die Seite benutzt, Zahlwörter, `ergaenzung_text()` |
| `lib/regeln/formate/anfragen.php` | Antwortformate der Anfragen 1 bis 4 |
| `lib/regeln/formate/ergebnisart.php` | Art des Ergebnisses: welche Fragen dazu passen ([Fragen](entscheidungen/fragen.md)) |
| `lib/regeln/formate/antwortformate.php` | Feste Antwortformate für die Anfragen mit derselben Anleitung ([Aufbau](entscheidungen/aufbau.md)) |
| `lib/regeln/antworten/pruefen.php` | Antworten der KI: Form prüfen, Vorschläge zählen und kappen, Code-Reste entfernen |
| `lib/regeln/antworten/maengel.php` | Antworten der KI: Mängel im Inhalt |
| `lib/regeln/antworten/inhalte.php` | Vorschläge für AUFGABE und Inhalte: Verweise, Platzhalter, Oberbegriffe, Sorten |
| `lib/regeln/antworten/zahlen.php` | Vorschläge: Zahlen, die den getippten widersprechen, Umfang ohne doppelte Frage |
| `lib/regeln/material/anhang.php` | Eigener Text unter dem Prompt: ob er da ist und ob ein Satz es schon sagt |
| `lib/regeln/antworten/absichern.php` | Antworten der KI absichern: Erfundenes streichen, Vorschläge kürzen |
| `lib/regeln/antworten/nachfrage.php` | Antworten der KI: Nachfrage, Wahl zwischen zwei Fassungen, Auffüllen |
| `lib/regeln/saetze/feste_saetze.php` | Feste Sätze des Servers, der Satz zur Ausgabe ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)), die Sätze zum Zähler |
| `lib/regeln/saetze/angaben.php` | Sätze zu Angaben, die die Person noch einträgt |
| `lib/regeln/material/erkennen.php` | Eigenes Material erkennen und der Satz dazu |
| `lib/regeln/erst_fragen/wunsch.php` | ERST FRAGEN: hat die Person selbst einen Wunsch dazu getippt? |
| `lib/regeln/erst_fragen/offen.php` | ERST FRAGEN: was im Ablauf offen geblieben ist, als Satz |
| `lib/regeln/eckdaten/arten.php` | Eckdaten: Arten, Bezüge, Einheiten, Sachen |
| `lib/regeln/eckdaten/werte.php` | Eckdaten: Werte prüfen, als Text, Satz und Knopf |
| `lib/regeln/eckdaten/seite.php` | Eckdaten: Seite, Lücke und Fakten für die Anfragen |
| `lib/regeln/eckdaten/einsetzen.php` | Eckdaten: steht ein Wert schon da, sonst einsetzen |
| `lib/regeln/eckdaten/widerspruch.php` | Eckdaten: Widersprüche zwischen Werten, Mengen und Aufteilung |
| `lib/regeln/eckdaten/ersetzt.php` | Eckdaten: spätere Angaben ersetzen frühere |
| `lib/regeln/klassenwahl/klassen.php` | Klassenwahl: Schulen, Klassen und Klassensatz ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)) |
| `lib/regeln/lehrplan/auszug.php` | Lehrplan: Verlauf für die KI, Auszug für Anfrage 2, Herkunft der Knöpfe ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)) |
| `lib/regeln/bausteine/prompt.php` | Der fertige Prompt: Bausteine, Absätze, Lücken |
| `lib/regeln/bausteine/konzept_muster.php` | Baustein-Konzept: Muster, woran ein Inhalt seinen Baustein erkennt |
| `lib/regeln/bausteine/konzept.php` | Baustein-Konzept: jeder Inhalt in dem Baustein, dessen Zweck er erfüllt |
| `lib/regeln/feinschliff/woerter.php` | Feinschliff: Grenzen des Baus und Wortlisten |
| `lib/regeln/feinschliff/bau.php` | Feinschliff: `bau_pruefen()` und Grenzwörter, im Betrieb benutzt; Eingabe und Format nur noch für Tests |
| `lib/regeln/feinschliff/maengel_woerter.php` | Feinschliff: Mängel an Wörtern (nur noch für Tests) |
| `lib/regeln/feinschliff/maengel.php` | Feinschliff: Mängel (nur noch für Tests) |
| `lib/regeln/feinschliff/ablauf.php` | Feinschliff: mischen, nachfragen, reparieren (nur noch für Tests) |
| `prompts/feinschliff.txt` | Anleitung des Feinschliffs, stillgelegt: kein Code lädt sie, sie wird nicht ausgeliefert; die Wortliste in `lib/regeln/feinschliff/woerter.php` verweist auf sie |
| `lib/regeln/zuordnung/definition.php` | Zuordnung: Definition der Bausteine und Grenzen ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)) |
| `lib/regeln/angetippt/passt_wenn.php` | PASST WENN: Angetipptes setzt der Server wörtlich ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)) |
| `lib/regeln/angetippt/passt_doppelt.php` | PASST WENN: Punkte, die Inhalt, Zahl, FORM oder Hilfe nur wiederholen |
| `lib/regeln/zuordnung/anfrage.php` | Zuordnung: Antwortformat, Eingabe und feste Sätze |
| `lib/regeln/text/saetze.php` | Gemeinsame Begriffe: Satz und Satzteil |
| `lib/regeln/text/grenzen.php` | Gemeinsame Begriffe: Grenze („höchstens“, „mindestens“) |
| `lib/regeln/text/zahlen.php` | Gemeinsame Begriffe: Zahl, Einheit und Spanne |
| `lib/regeln/zuordnung/grenzen.php` | Zuordnung: Grenzen und Zahlen im Inhalt |
| `lib/regeln/zuordnung/glaetten.php` | Zuordnung: Verteilung, Doppeltes streichen, glätten |
| `lib/regeln/zuordnung/fassung.php` | Zuordnung: Nebensätze, Belege und der Prompt aus der Zuordnung |
| `lib/regeln/zuordnung/maengel_zahlen.php` | Zuordnung: weggefallene Zahlen |
| `lib/regeln/zuordnung/maengel_grenzen.php` | Zuordnung: Verneinungen und Mengengrenzen, dazu, weg oder umgangen |
| `lib/regeln/zuordnung/maengel.php` | Zuordnung: Mängel |
| `lib/regeln/zuordnung/sprache.php` | Zuordnung: Sprache des Ergebnisses, Stichwort, Kürzel |
| `lib/regeln/zuordnung/verschwunden.php` | Zuordnung: verschwundene und verlorene Angaben |
| `lib/regeln/getipptes/angaben.php` | Getipptes kommt an: was die Person selbst geschrieben hat ([Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)) |
| `lib/regeln/getipptes/woerter.php` | Getipptes kommt an: Wörter vergleichen |
| `lib/regeln/getipptes/teilsaetze.php` | Getipptes kommt an: jeder Teilsatz gegen den Prompt |
| `lib/regeln/getipptes/fehlt.php` | Getipptes kommt an: was fehlt, und als Zitat einsetzen |
| `lib/regeln/zuordnung/form.php` | Zuordnung: PASST WENN knapp, erfundenes Schulfach, leere FORM |
| `lib/regeln/zuordnung/doppelt.php` | Zuordnung: doppelte Angaben |
| `lib/regeln/zuordnung/handwerk.php` | Zuordnung: erfundenes Prompt-Handwerk und Brüche in der FORM |
| `lib/regeln/zuordnung/ablauf.php` | Zuordnung: Ablauf mit Prüfung und zweitem Versuch |
| `lib/regeln/zuordnung/reparieren.php` | Zuordnung: verlorene Lage ([Ablauf](entscheidungen/ablauf.md)), Nachfragen, Reparieren |
| `lib/regeln/zuordnung/proben.php` | Zuordnung: Proben ohne einzelne Sätze, Eingaben ohne Aussage |
| `lib/regeln/zuordnung/widerspruch.php` | Zuordnung: Widersprüche, offener Stoff, beantwortete Fragen |
| `lib/regeln/deutung/woerter.php` | Deutung: Schritte, Grenzen, Muster und Sätze der Seite ([Ablauf](entscheidungen/ablauf.md)) |
| `lib/regeln/deutung/belegt.php` | Deutung: ist die gedeutete Wahl belegt? |
| `lib/regeln/deutung/ergaenzen.php` | Deutung: Teilsätze, säubern, ergänzen |
| `lib/regeln/deutung/anfrage.php` | Deutung: unsichere Eingabe, Ersatz, Anfrage und Antwortformat |
| `lib/regeln/deutung/zahlen.php` | Deutung: Zahlen, Nummern und Zurückgenommenes |
| `lib/regeln/deutung/pruefen.php` | Deutung: Prüfung der Antwort |
| `lib/regeln/deutung/zeichen.php` | Deutung: Antworten nur aus Zeichen des Stoffs („h+ und oh-“) |
