# Regeln

Was der Server an Fragen, Vorschlägen und am fertigen Prompt sichert. Je Regel steht hier, was gilt, welche Funktion es tut und in welcher [Entscheidung](entscheidungen/README.md) der Grund steht. Wie eine Anfrage durch das System läuft, steht in [ARCHITECTURE.md](ARCHITECTURE.md).

Schwellen, Wortlisten und der Wortlaut fester Sätze stehen nur im Code; hier steht der Name der Konstante. Eine Funktion findest du mit `grep -rn "function name" lib`, die Datei zum Thema nennt jeder Abschnitt.

| Ich suche … | Abschnitt |
|---|---|
| was für alle Regeln gilt | [Grundsätze](#grundsätze) |
| wann eine Frage kommt oder entfällt | [Fragen](#fragen) |
| Klassen, Kind, Lehrplan | [Klassenwahl und Lehrplan](#klassenwahl-und-lehrplan) |
| wie Vorschläge der KI geprüft werden | [Vorschläge der KI](#vorschläge-der-ki) |
| Antwortformat und Zwischenspeicher | [Antwortformate](#antwortformate) |
| Dauer, Menge, Frist, Budget | [Eckdaten](#eckdaten) |
| welcher Inhalt in welchen Baustein gehört | [Baustein-Konzept](#baustein-konzept) |
| was der Server wörtlich setzt | [Feste Sätze](#feste-sätze) |
| eigener Text, Blatt der Schule | [Material und Angabe der Schule](#material-und-angabe-der-schule) |
| Prüfpunkte | [PASST WENN](#passt-wenn) |
| Schluss: aus Antworten wird der Prompt | [Zuordnung](#zuordnung) |
| Zahlen, Grenzen, Verteilung, Sprache | [Prüfungen der Zuordnung](#prüfungen-der-zuordnung) |
| selbst Geschriebenes geht nicht verloren | [Getipptes](#getipptes) |
| freie Eingaben verstehen | [Deutung freier Eingaben](#deutung-freier-eingaben) |
| Fehler der Mustermaschine | [Mustermaschine](#mustermaschine) |

## Grundsätze

| Grundsatz | Entscheidung |
|---|---|
| Die KI schlägt vor, der Server setzt den Prompt zusammen. Er gibt immer einen Prompt zurück, notfalls ohne KI (`prompt_bauen()`). | [Ablauf](entscheidungen/ablauf.md) |
| Grundsätze statt Wortregeln: keine Regel gegen eine einzelne Formulierung dazubauen. Geurteilt wird nach Bedeutung, Herkunft und Satzbau. | [Fragen](entscheidungen/fragen.md), [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md) |
| Je Begriff eine Definition, an jeder Stelle dieselbe: Satz, Zahl, Grenze, Gesprächsrest, Material. | [Fragen](entscheidungen/fragen.md), [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md) |
| Der Server schreibt keinen Satz der KI um und hängt nichts an. Er streicht höchstens ganze Sätze. Ausnahmen: der [Zahltausch](#spätere-angabe-und-zahltausch) und das sichere [Umstellen eines Nebensatzes](#passt-wenn). | [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md) |
| Angetipptes und feste Sätze setzt der Server wörtlich, die KI formuliert nur Getipptes. | [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md) |
| Was die Person tippt, kommt im Prompt an. Es geht dem Angetippten vor. | [Nichts geht verloren](entscheidungen/nichts-geht-verloren.md), [PASST WENN](entscheidungen/passt-wenn.md) |
| Jede Angabe steht an genau einem Ort, im Baustein ihres Zwecks. | [Fragen](entscheidungen/fragen.md), [PASST WENN](entscheidungen/passt-wenn.md) |
| Eine Frage kommt nur, wenn ihre Antwort das Ergebnis verändert, und nie zweimal. | [Fragen](entscheidungen/fragen.md) |
| Ein entfallener Schritt gilt als beantwortet. | [Fragen](entscheidungen/fragen.md) |
| Ein fester Satz passt für jede Zahl und trägt keine Grenze. | [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md) |
| Ein Fehler der Mustermaschine ist nie „kein Mangel“. | [Mustermaschine](#mustermaschine) |

Wer eine Prüfung lockert, prüft danach die Wirkung an den Antworten echter KIs ([Wirkung messen](entscheidungen/wirkung-messen.md)).

**Gemeinsame Begriffe** für alle Prüfungen, in `lib/regeln/text/`:

| Begriff | Funktion | Was gilt |
|---|---|---|
| Satz | `text_saetze()` | kein Satzende nach Abkürzung (`SATZ_KUERZEL`), Einzelbuchstabe oder Ordnungszahl |
| Satzteil | `text_satzteile()` | getrennt an Satzzeichen, „und/oder/sowie/aber/sondern“, „+“, „&“ und „/“; nicht zwischen zwei Zahlen und nicht nach einem Ergänzungsstrich („Vor- und Nachteile“ ist eine Sache) |
| Zahl | `zahl_wert()`, `zahl_woerter()` | Ziffer oder Zahlwort; „1970er“ ist 1970, „mp3“ ist ein Wort; eine Ordnungszahl (`ZAHL_ORDNUNG`) ist keine Menge |
| Spanne | `zahl_spannen()` | „3 bis 5“, „3–5“, „zwischen 3 und 5“ sind eine offene Menge |
| Grenze | `grenz_treffer()` | Grenzwort samt seiner Sache, je Satzteil |
| Verweis | `SATZ_VERWEIS`, `satz_streichbar()` | beginnt der nächste Satz mit „Dabei …“, „Diese …“, „Außerdem …“, bleibt der Satz davor stehen |
| Gesprächsrest | `GESPRAECHSREST` | Verweigerung, Gleichgültigkeit, Slang, Unsicherheit oder Zustimmung ohne Gegenstand |

## Fragen

Dateien: `lib/regeln/formate/anfragen.php`, `web/seite/programm/schrittfolge.js`. Die Seite entscheidet mit `entfaellt()`, der Ablauf-Simulator `tests/lauf.php` nach denselben Regeln.

### Wann ein Schritt kommt

| Schritt | Entfällt, wenn | Was dann gilt |
|---|---|---|
| AUFGABE | die Idee eindeutig sagt, was die KI woran tun soll: Anfrage 1 liefert die Frage leer mit genau einem Vorschlag (`aufgabe_fest()`, Seite `aufgabeFest()`) | der Vorschlag gilt ohne Wahl, samt seiner Lücke und seinen Eckdaten; „zurück“ führt zur Idee |
| Stichwort | die AUFGABE keine Lücke hat | nichts offen |
| Eckdaten | nie | ohne brauchbare Frage der KI steht die feste Frage nach Zahlen da (`ECKDATEN_FRAGE_OFFEN`); neben gezielten Fragen steht immer die offene nach weiteren Zahlen und Terminen als eigene Zeile (`ECKDATEN_FRAGE_WEITERE`, [Fragen](entscheidungen/fragen.md)) |
| Inhalte, Frage zur Person | die KI keine Frage liefert, zu wenige Knöpfe bringt (`SCHRITT_OHNE_WAHL`) oder die Inhalte-Frage die Frage der Lücke wiederholt (`fragen_gleich()`, Seite `fragenGleich()`) | beantwortet |
| WOZU | die KI in `schon` einen Zweck nennt, auch neben einer Frage (`antwort_glaetten()`) | der Satz aus `schon` steht als WOZU im Prompt |
| Umfang | die Eckdaten-Seite die Größe der Antwort gefragt hat, beantwortet oder offen (`umfang_entfaellt()`, Seite `umfangEntfaellt()`) oder die Menge aus der Art des Ergebnisses folgt, etwa bei einer Mail oder Rückmeldung (`umfang_nach_art()`) | keine zweite Größenfrage |
| Umfang | die Person die Menge schon bei den Eckdaten genannt hat und die Knöpfe nur nach ihr fragen (`umfang_genannt()`, `umfang_nur_menge()`, am Server `umfang_bereinigen()`) | keine zweite Größenfrage ([Fragen](entscheidungen/fragen.md)) |
| Knopf „… bei null an“ | Idee oder AUFGABE ein Vortrag, ein Zeitplan oder die eigene Mitschrift ist und nichts zu lernen nennt (`anfang_passt()`, Seite `anfangPasst()`) | nur der Knopf ausgeblendet, die Frage bleibt ([Fragen](entscheidungen/fragen.md)) |
| PASST WENN | Anfrage 4 die Frage leer liefert, weil es zu wenige Prüfpunkte gibt, die etwas Neues festlegen | die Zuordnung schreibt die Prüfpunkte; der Baustein bleibt |
| Blatt dazu | die KI im Feld `angabe` keine Angabe der Schule nennt | kein BEISPIEL |

Entscheidungen: [Ablauf](entscheidungen/ablauf.md), [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md), [Fragen](entscheidungen/fragen.md), [Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md), [Wirkung messen](entscheidungen/wirkung-messen.md), [Fragen](entscheidungen/fragen.md).

Einen Zweck in `schon` nennt die KI, wenn Idee, AUFGABE, Lücke oder Eckdaten den Anlass sagen oder wenn das Ergebnis für jeden typischen Anlass dasselbe wäre ([Fragen](entscheidungen/fragen.md)).

### Was gefragt wird

- **Nichts Doppeltes.** Kein Knopf wiederholt nur die Idee oder eine frühere Antwort ([Fragen](entscheidungen/fragen.md)).
- **Nur Beantwortbares.** Gefragt wird, was die Person wissen kann, auch als Elternteil; nie nach dem Namen eines anderen Menschen ([Fragen](entscheidungen/fragen.md)).
- **Was nur die Person weiß.** Nennt die Idee oder eine Antwort eine Sache, deren Inhalt das Ergebnis bestimmt und die nur die Person kennt, fragt der nächste passende Schritt danach, innerhalb der bestehenden Grenzen ([Fragen](entscheidungen/fragen.md)).
- **Eigenes Material.** Prüft die KI einen Text der Person, fragen die Inhalte nur, worauf sie achten soll, nie, was darin steht ([Fragen](entscheidungen/fragen.md)).
- **Passend zur AUFGABE.** Die Frage zur Person fragt beim Lernen nach Schwächen, beim Referat nach der Art des Vortrags, beim Plan nach den Umständen, bei eigenem Material nach dem Schwerpunkt, in einer Gruppe nach dem eigenen Teil. Bei einer Mail, einer Bewerbung oder anderem Fertigen fragt sie nie nach Hilfe, sondern nach der Lage, die im Ergebnis vorkommen muss (Erlebnisse, Personen und Rollen, Umstände); bei einer Rückmeldung oder Rechnung entfällt sie. Steht eine Sache nur allgemein da, ist sie nicht beantwortet. Die KI legt die Art zuerst fest, der Server streicht danach (`ERGEBNIS_ARTEN`, `frage_nach_art()`) ([Fragen](entscheidungen/fragen.md)).
- **Stand.** Nach dem Stand fragt nur die Frage zur Person mit, und nur bei Übungsstoff aus einzelnen Teilen (Buchstaben, Vokabelliste), nach den Teilen selbst ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- **Entscheidung.** Wählt oder kauft die Person etwas, fragt die Frage zur Person nach ihrer Lage als Zustand, nie als Wunsch. FORM und PASST WENN schlagen eine Abwägung gegen diese Lage mit Empfehlung vor, nur als Vorschlag ([Entscheidung und Material](entscheidungen/entscheidung-und-material.md)).

Diese Punkte stehen als Anleitung in [`prompts/system-prompt.txt`](../prompts/system-prompt.txt); der Server prüft davon nur die Struktur. Das Feld `vorwissen` im Bau ist ein Altfeld älterer Stände; die Seite fragt es nicht mehr.

### „Weiß noch nicht“ und offene Fragen

- Eine Eingabe, die nur Unsicherheit sagt, gilt wie „egal“ (`MUSTER_EGAL`, ohne KI auch `deutung_unsicher()`). Dieselbe Frage kommt nicht noch einmal ([Fragen](entscheidungen/fragen.md)).
- Was offen blieb, bestimmt nur der Ablauf: `offene_fragen()` in `lib/regeln/erst_fragen/offen.php`. Offen sind das Stichwort bei „Weiß ich noch nicht“, gesehene und leer gelassene Inhalte (`BAU_OFFEN`) und Eckdaten-Fragen ohne Antwort ([Fragen](entscheidungen/fragen.md), [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- Eine Frage ist beantwortet, sobald ein späterer Schritt ihren Wert festlegt: eine Zahl mit einer Einheit der Frage in einem Schritt aus `ECKDATEN_SPAETER` (`eckdaten_frage_spaeter_beantwortet()`). PASST WENN legt keinen Wert fest. Hat die Person auf der Eckdaten-Seite etwas getippt, gilt die ganze Seite als beantwortet ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- Offene Fragen gehen nicht als Frage an die Antwort-KI ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)). Anfrage 3 bekommt die offenen Eckdaten-Fragen in der Zeile `ANFRAGE3_OFFEN`, damit kein FORM-Vorschlag dafür einen Wert setzt.

## Klassenwahl und Lehrplan

Dateien: `lib/regeln/klassenwahl/klassen.php`, `lib/regeln/lehrplan/auszug.php`, `lib/regeln/saetze/angaben.php`.

- **Eine Liste.** `KLASSENWAHL` nennt Schulen und Klassen. `klassen_der_schule()` liefert sie, `werkzeuge/seiten_bauen.py` setzt dieselbe Liste in die Seite ein; ein Server-Test vergleicht beide. Alle Schulen und Klassen sind wählbar, auch die Volksschule; es gibt keine Altersgrenze ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).
- **Pflicht.** Ohne gültigen Wert (`klassenwahl_wert()`, `klasse_gueltig()`) lehnt der Server jede Anfrage ab ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).
- **Klassen-Satz.** `klasse_satz()` rechnet die Schulstufe aus; der Satz steht immer zuerst im HINTERGRUND (`bau_klasse()`).
- **Kind statt Ich.** Schreibt ein Elternteil, heißt der Satz „Mein Sohn geht …“. Das Feld `kind` gilt nur in den Formen von `KIND_MUSTER` und nur, wenn die Person genau dieses Wort getippt hat (`kind_wortgruppe()`, `KIND_BELEG`). Alle Prüfungen erkennen den Satz an `KLASSE_SATZ_MUSTER` ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).

**Lehrplan** ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)): Anfrage 2 bekommt einen Auszug aus dem Lehrplan der Klasse an die letzte Nachricht (`ki_verlauf()`, `lehrplan_auszug()`).

- Der Auszug nennt die gemeinsamen Fächer der Klasse, Angaben für die ganze Schule und die Themen der passenden Fächer. Passend ist ein genanntes Fach, sonst das Fach, in dessen Themen die Wörter der Person am häufigsten stehen (`lehrplan_treffer()`). Grenzen: `LEHRPLAN_FAECHER_MAX`, `LEHRPLAN_ZEICHEN_MAX`.
- Jede Schule der Klassenwahl hat einen Lehrplan mit allen Fachrichtungen, Lehrberufen und Lehranstalten. Die Klassenwahl fragt keine Fachrichtung; das Fachfach findet der Server am Thema ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).
- Die Herkunft über den Inhalte-Knöpfen setzt nur der Server (`lehrplan_ergaenzen()`, `lehrplan_herkunft()`): wenn die KI ein Fach aus dem Auszug nennt und sich genug Knöpfe (`LEHRPLAN_KNOEPFE_MIN`) auf seine Themen stützen. Sonst stehen die Knöpfe ohne Herkunft da.
- Fehlt die Datei oder die Klasse darin, geht es ohne Lehrplan weiter.

## Vorschläge der KI

Dateien: `lib/regeln/antworten/`, Ablauf in `lib/server/auswerten.php` und `lib/server/vorschlaege.php`. Der Ablauf-Simulator `tests/lauf.php` wertet mit denselben Regeln aus.

### Form

1. `antwort_ergaenzen()` setzt einen fehlenden `satz` gleich dem Knopf und nimmt von zu vielen Vorschlägen die ersten gültigen (`vorschlaege_kappen()`).
2. `code_reste_saeubern()` schneidet Reste des Antwortformats aus Knopf und Satz. Steht danach noch Code da (`code_rest()`), fällt der Vorschlag weg, auch als letzter ([Ablauf](entscheidungen/ablauf.md)).
3. `antwort_pruefen()` verlangt je gestellter Frage `VORSCHLAEGE_ANZAHL` Vorschläge, bei den Inhalten bis `INHALTE_ANZAHL` (`vorschlaege_hoechstens()`), und keine eckigen Klammern.
4. Leer dürfen nur die Fragen in `FRAGE_DARF_LEER` sein, ohne Vorschläge, und die in `FRAGE_LEER_EIN_VORSCHLAG` (AUFGABE), mit genau einem Vorschlag ([Fragen](entscheidungen/fragen.md)).

### Mängel am Inhalt

`antwort_maengel()` sammelt alles, was ein Vorschlag nicht haben soll:

| Feld | Mangel | Funktion | Entscheidung |
|---|---|---|---|
| alle | der Satz sagt mehr als der Knopf und die Nachrichten der Person | `vorschlag_maengel()` | [Sieben Bausteine](entscheidungen/sieben-bausteine.md) |
| alle | Inhalt gehört in einen anderen Baustein | `konzept_funde()` | [Sieben Bausteine](entscheidungen/sieben-bausteine.md) |
| alle | andere Zahl zu einer Sache, als die Person getippt hat | `vorschlag_zahl_widerspruch()` | [Ablauf](entscheidungen/ablauf.md) |
| AUFGABE | am Anliegen vorbei: nur fertige Texte, obwohl die Person selbst schreiben will; keine Übungsform beim Lernen (nicht bei nur einem Vorschlag) | `aufgabe_maengel()` | [Ablauf](entscheidungen/ablauf.md), [Fragen](entscheidungen/fragen.md) |
| Eckdaten | eine Frage, die die Seite nicht zeigen würde | `eckdaten_verworfen()` | [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md) |
| Inhalte | Verweis ohne Inhalt, Platzhalter, Oberbegriff, Sorte statt Stoff, fremdes Fach | `inhalte_mangel()` | [Ablauf](entscheidungen/ablauf.md) |
| Frage zur Person | erfundener Termin oder Anlass, Verweis ohne Inhalt | `hintergrund_erfunden()`, `angabe_verweis()` | [Ablauf](entscheidungen/ablauf.md) |
| WOZU | nur Anlass, kein Ziel | `WOZU_ZIEL` | [Fragen](entscheidungen/fragen.md) |
| FORM | ein zweites Dateiformat | `FORM_DATEIFORMAT` | [Ablauf](entscheidungen/ablauf.md) |
| FORM, PASST WENN | Rechenweg, obwohl nicht gerechnet wird | `MUSTER_MATHE` | [Ablauf](entscheidungen/ablauf.md) |
| PASST WENN | siehe [Angebot der Prüfpunkte](#angebot-der-prüfpunkte) | | |

Verglichen wird mit zwei Texten aus `antwort_bezug()`: dem Kontext ohne die Eckdaten-Zeile von Anfrage 3 (`ANFRAGE3_ECKDATEN`) und der Vorlage mit ihr. Beide enthalten nur Nachrichten der Person, nie Knöpfe der KI ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).

### Nachfrage, Wahl, Auffüllen

- **Eine Nachfrage.** Bei Mängeln fragt der Server genau einmal nach (`antwort_nachfrage()`), bei Claude und Mistral gleich; nur bei der Schein-KI gilt die erste Antwort.
- **Keine Nachfrage beim Umfang** gegen eine Zahl der Idee: Die falschen Spannen fallen weg, denn jede andere Spanne widerspräche auch beim zweiten Mal (`maengel_neu_fragen()`).
- **Wahl.** `antwort_waehlen()` nimmt die Antwort mit weniger Mängeln, die einen Vorschlag kosten.
- **Absichern.** `antwort_absichern()` schneidet heraus, was noch falsch ist, oder streicht den Vorschlag. Die andere abgesicherte Antwort füllt auf (`vorschlaege_auffuellen()`); hat sie nichts Neues, bleiben es weniger.
- **Unbrauchbar.** Bleibt bei AUFGABE, WOZU oder FORM kein Vorschlag (`VORSCHLAG_PFLICHT`, `vorschlaege_fehlen()`), gilt die Antwort als unbrauchbar. Dann folgt der [Neuversuch](ARCHITECTURE.md#server) ([Ablauf](entscheidungen/ablauf.md)).

### Erfundenes über die Person

`antwort_absichern()` leert, was die Idee nicht belegt:

- `hintergrund_satz` mit einem Termin oder Anlass, den niemand genannt hat (`hintergrund_erfunden()`, `HINTERGRUND_ANGABEN`);
- `eigener_text`, wenn die Idee keine vorhandene Arbeit nennt (`eigener_text_belegt()`);
- `angabe`, wenn sie keine Wortgruppe mit „die“, „das“ oder „den“ ist (`angabe_wortgruppe()`, [Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md));
- `kind`, wenn die Person das Wort nicht getippt hat (`kind_wortgruppe()`, [Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).

## Antwortformate

Dateien: `lib/regeln/formate/`.

- **Einzelnes Format.** `schema_fuer()` wählt nach Zahl der Nachrichten und dem Feld `teil`: `start_schema()`, `rest_schema()`, `form_schema()` oder `passt_schema()`. Dagegen wird geprüft, bei jedem Anbieter.
- **Claude.** Claude bekommt bei Anfrage 1 bis 4 und ihren Nachfragen nie das einzelne Format, sondern das feste Format seiner Gruppe (`ANTWORTFORMAT_GRUPPEN`, `antwortformat_fuer()`), Byte für Byte gleich bei jedem Aufruf. Die Zeile `ANTWORTFORMAT:` am Ende der Nachrichten nennt die geltenden Felder (`antwortformat_hinweise()`).
- **Warum.** Jedes andere Format schriebe die Anleitung neu in den Zwischenspeicher, statt sie daraus zu lesen ([Aufbau](entscheidungen/aufbau.md)).
- **Mistral** bekommt das einzelne Format ohne diese Zeile.

Deutung und Zuordnung haben eigene Formate (`deuten_schema()`, `zuordnen_schema()`).

## Eckdaten

Dateien: `lib/regeln/eckdaten/`. Ein Eckdatum ist **Frage, Sache und Wert** ([Fragen](entscheidungen/fragen.md), [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).

### Bezug, Baustein, Satz

Jede Frage trägt einen Bezug (`ECKDATEN_BEZUG`). Er bestimmt den Baustein (`eckdaten_baustein()`) und den festen Satz (`ECKDATEN_ARTEN`), nie die Art allein.

| Bezug | Beispiele | Ort |
|---|---|---|
| `antwort` | Dauer, Länge, Anzahl des Ergebnisses | Anfang von FORM |
| `material` | Länge der eigenen Arbeit | HINTERGRUND, nach der Lage |
| `lage` | Frist, Zeitraum, Zeit pro Tag, Budget, wer präsentiert, Abgabe | HINTERGRUND, nach der Lage |

Ein fester Satz passt für jede Zahl: Der Wert ist nie Subjekt, nur die Einheit folgt der Zahl (`eckdaten_wert_text()`). Er trägt keine Grenze („höchstens“, „etwa“); eine Grenze steht nur, wo die Person sie nennt ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)). Worauf eine Rückmeldung achten soll, ist kein Eckdatum, sondern eine Wahl zur FORM ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).

### Fragen und Knöpfe prüfen

Der Server prüft nur die Struktur (`eckdaten_seite()`, `eckdaten_knoepfe()`):

- Je Art höchstens eine Frage, insgesamt höchstens `ECKDATEN_FRAGEN_MAX`. Werte, die von einer Möglichkeit abhängen, klärt die Lücke.
- Eine Einheit gilt in jeder Form aus `ECKDATEN_EINHEITEN` als ihre Kennung (`eckdaten_kennung()`), Groß- und Kleinschreibung egal.
- Bei `anzahl` nennt die KI das Gezählte selbst; es muss in der Frage stehen (`eckdaten_sache_in_frage()`). Was das Gezählte ist, entscheidet überall `eckdaten_sache_wort()`; „1 Folie“ und „3 Folien“ sind dieselbe Sache (`eckdaten_sache_gleich()`, [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- Nennt die Frage eine Einheit, misst jeder Wert in ihr oder in einer umrechenbaren. Seiten auf eine Frage nach Wörtern fallen durch; die Frage steht dann mit dem Freifeld da.
- Eine Frage, die die Seite nicht zeigen würde, fällt nicht still weg, sondern löst die Nachfrage aus (`eckdaten_verworfen()`): eine zweite derselben Art, eine zu viel, eine ohne gültige Werte neben einer mit Knöpfen ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).

`aufgabe_fakten()` und `anfrage2_fakten()` bringen Lücke und Eckdaten in die Form der Seite, bevor die Antwort versiegelt wird ([Ablauf](entscheidungen/ablauf.md)).

### Was die Person tippt

- Nur Zahl und Einheit, passend zu genau einer gestellten Frage: gilt wie ein Knopf (`eckdaten_getippt()`).
- Alles andere deutet der Server nicht. Es geht mit Frage und Baustein an die Zuordnung ([Ablauf](entscheidungen/ablauf.md)).

### Genau einmal im Prompt

Werte mit Zahl gehen mit ihrem Ziel-Feld an die Zuordnung. Der Server setzt den festen Satz nur, wenn der Wert dort noch nicht steht (`eckdaten_einsetzen()`). Ob er dasteht, sagt `eckdaten_wert_da()`: je Satzteil, nach Umrechnung in der Art, bei Zeit, Länge und Geld nur für dieselbe Sache. Ein Prüfpunkt in PASST WENN zählt nicht. Werte ohne Zahl (wer präsentiert, Abgabe) setzt der Server immer selbst.

### Spätere Angabe und Zahltausch

- **Die spätere Angabe gilt.** Nennt die Person in einem Schritt aus `ECKDATEN_NACH` dieselbe Sache mit einer anderen Zahl, trägt der Wert ihre neue Zahl (`eckdaten_ersetzt()`, [Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)). Das gilt auch für Getipptes mit Zusätzen zur Antwort (`eckdaten_teil_wert()`, [PASST WENN](entscheidungen/passt-wenn.md)).
- **Dieselbe Sache** heißt: dieselbe Einheit, ohne Grenze, ohne fremde Verteilung und ohne Inhaltswort, das nicht zu Satz oder Frage des Werts gehört (`eckdaten_teil_widerspruch()`). Teile, die zusammen den Wert ergeben, sind kein Widerspruch (`eckdaten_aufteilung_summe()`).
- **Zahltausch.** Nennt ein Satz der KI zu dieser Sache eine andere Zahl, die die Person nie genannt hat, tauscht der Server nur diese Zahl (`eckdaten_zahlen_tauschen()`). Im Zweifel bleibt der Satz, und der Widerspruch ist Befund ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).

## Baustein-Konzept

Dateien: `lib/regeln/bausteine/`, Definition in `lib/regeln/zuordnung/definition.php`. Jeder Inhalt gehört in den Baustein, dessen Zweck er erfüllt ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

| Baustein | Was hineingehört |
|---|---|
| AUFGABE | Tätigkeit und Ergebnis mit Gegenstand oder Thema, ein kurzer Satz |
| WOZU | Zweck: Anlass und Ziel der Person |
| HINTERGRUND | Lage der Person und der Stoff, der gelten soll |
| FORM | wie das Ergebnis aussehen soll: Länge, Anzahl, Aufbau, Sprache, Stil, Lösungen, Format; auch wenn es bei der AUFGABE getippt wurde |
| EHRLICHKEIT | fester Satz |
| PASST WENN | Prüfmerkmale |
| ERST FRAGEN | fester Satz oder eigener Wunsch der Person |

Das sind die sieben Bausteine (`BAUSTEINE`). BEISPIEL ist ein Zusatz und steht nur da, wenn die Person ein Vorbild mitgibt.

Die Definition steht einmal in `BAUSTEIN_DEFINITION`, dazu, was doppelt stehen darf (`BAUSTEIN_DOPPELT`) und was nirgends hingehört (`BAUSTEIN_KEINER`). Für Jugendliche sagen es die `ERKLAERUNG_…`. Die Muster stehen einmal in `KONZEPT_REGELN` und den anderen Konstanten `KONZEPT_…` in `lib/regeln/bausteine/konzept_muster.php`.

### Wie geurteilt wird

Nach der Bedeutung, nicht nach Satzzeichen oder Einzelwort:

- **Zweck** (`KONZEPT_ZWECK`) ist ein Ziel der Person („damit ich …“, „um mich … vorzubereiten“). Ein Grund („weil ich …“) ist Lage, eine Folge über die Antwort („sodass jede Lösung …“) gehört zu FORM oder PASST WENN.
- **Klammern.** Eine Aufzählung von Sachen (`KLAMMER_GLIED`) ist Inhalt. Eine Erzählung wird sie, sobald ein Glied über die Person spricht (`KLAMMER_PERSON`) oder ohne Fürwort in der ersten Person erzählt („war krank“, `KLAMMER_ICH_VERB`, [Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)).
- **Gesprächsrest** (`GESPRAECHSREST`) gehört in keinen Baustein: „egal“, „keine Lust“, grober Slang, „weiß nicht“ ohne Gegenstand, Zustimmung ohne Gegenstand (`ZUSTIMMUNG_OHNE_GEGENSTAND`). „Ich weiß nicht, wie ich anfangen soll“ und „keine Ahnung von Brüchen“ sind Lage ([Fragen](entscheidungen/fragen.md)).
- Eine Jahreszahl ist keine Menge.

### Wo es wirkt

| Stelle | Wirkung |
|---|---|
| Vorschläge | `konzept_funde()` meldet einen Mangel ([oben](#mängel-am-inhalt)) |
| Deutung | `deuten_ziel()` bestimmt den Baustein eines Zusatzes |
| Zuordnung | die KI ordnet zu; `konzept_maengel()` schreibt nur Vermerke |
| Fassung ohne KI | `bau_ordnen()` verschiebt in `prompt_teile()`, aber nur, wenn der Quell-Baustein danach noch Inhalt hat und das Stück im Ziel noch nicht steht |

`prompt_luecken()` wertet ein PASST WENN, das nur den festen Prüfsatz enthält, als leer. Eine KI-Prüfung der Konzepttreue ist stillgelegt, weil sie überwiegend Fehlalarme meldete ([Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

## Feste Sätze

Dateien: `lib/regeln/saetze/`, zusammengesetzt von `prompt_absaetze()` in `lib/regeln/bausteine/prompt.php`. Feste Sätze kommen immer vom Server, gleich ob die übrigen Teile von der Zuordnung oder aus `prompt_bauen()` stammen ([Sieben Bausteine](entscheidungen/sieben-bausteine.md), [Ablauf](entscheidungen/ablauf.md), [Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

| Baustein | Satz | Wann |
|---|---|---|
| AUFGABE | `SATZ_STICHWORT` | nur in der Fassung ohne KI, wenn das Stichwort beantwortet ist |
| WOZU | `SATZ_WOZU_OFFEN` | niemand nennt einen Zweck |
| HINTERGRUND | `klasse_satz()` | immer, zuerst |
| HINTERGRUND | `SATZ_ANGABEN` | vor dem Stoff |
| HINTERGRUND | `SATZ_OFFEN` | einmal nach dem, was die Person nicht weiß (Feld `offen`, [Sieben Bausteine](entscheidungen/sieben-bausteine.md)) |
| HINTERGRUND | `SATZ_FEHLT` | einmal nach dem, was der Prompt nennt, ohne dass sein Inhalt dasteht (Feld `fehlt`, [Sieben Bausteine](entscheidungen/sieben-bausteine.md)); nie, wenn etwas unter dem Prompt liegt (`fehlt_mitgegeben()`, [Fragen](entscheidungen/fragen.md)) |
| HINTERGRUND | `SATZ_ANGABE_UNTEN`, `SATZ_ANGABE_PUNKTE`, `SATZ_MATERIAL` | [Material und Angabe der Schule](#material-und-angabe-der-schule) |
| FORM | Satz aus `AUSGABE` | zuletzt, außer bei Text im Chat |
| EHRLICHKEIT | `FIXSATZ_EHRLICHKEIT` | immer |
| PASST WENN | `FIXSATZ_PRUEFEN` | immer, am Ende |
| BEISPIEL | `SATZ_ANHANG`, `FIXSATZ_VORBILD` | nur mit Vorbild |
| ERST FRAGEN | `FIXSATZ_ERST_FRAGEN` | immer, außer bei eigenem Wunsch |

**Reihenfolge im HINTERGRUND** (`prompt_hintergrund()`): Klassen-Satz, Lage, Hilfe-Antwort, Eckdaten, Stoff, Fachwissen, Offenes, Fehlendes, Satz zum eigenen Text, Angabe der Schule, Material.

**Prüfsatz.** `FIXSATZ_PRUEFEN` verlangt die Prüfung Punkt für Punkt, auch gegen FORM ([PASST WENN](entscheidungen/passt-wenn.md)) und gegen die Angaben im HINTERGRUND ([Fragen](entscheidungen/fragen.md)).

**Ausgabe** ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)). Die Wahl (Text, PDF, Word, HTML) kommt als fester Satz ans Ende von FORM (`ausgabe_einsetzen()`), nach allen Prüfungen, damit ihn kein Schritt umschreibt.

### ERST FRAGEN

Dateien: `lib/regeln/erst_fragen/`. Es gilt immer der feste Satz, außer die Person hat selbst gesagt, wonach die KI zuerst fragen soll oder dass sie ohne Fragen loslegen soll (`erst_fragen_satz()`, [Sieben Bausteine](entscheidungen/sieben-bausteine.md)).

- Ein Wunsch ist eine Aufforderung an die KI, wie sie mit dem Fragen umgeht (`ERST_FRAGEN_WUNSCH`), nie ein bloßes Hauptwort wie „Nachfrage“.
- Das Feld `erst_fragen` der Zuordnung zählt nur, wenn eine Eingabe den Wunsch trägt (`erst_fragen_belegt()`).
- Auch ohne KI steht der Wunsch wortgleich in ERST FRAGEN statt bei den Angaben (`erst_fragen_trennen()`, [Sieben Bausteine](entscheidungen/sieben-bausteine.md)).
- Was im Ablauf offen blieb, wird hier nicht zur Frage. Fehlt der Antwort-KI etwas Wichtiges, fragt sie nach dem festen Satz selbst.

## Material und Angabe der Schule

Dateien: `lib/regeln/material/`, `lib/regeln/saetze/angaben.php`.

### Eigenes Material

Nennt die KI eine vorhandene Arbeit (`eigener_text`), sagt der Prompt, dass sie unten steht. Ohne sie setzt `material_satz()` den Satz `SATZ_MATERIAL`, wenn sich die Aufgabe auf etwas bezieht, das es schon gibt und das die Person hat oder bekommen hat (`material_eigen()`, [Entscheidung und Material](entscheidungen/entscheidung-und-material.md)):

- eine Arbeit mit Besitzwort in Ich-, Wir- oder Du-Form („meinen Aufsatz“, `MATERIAL_EIGEN`); ein Wort, das auch eine Tätigkeit nennt („meine Arbeit im Stall“), nur als Quelle („aus meiner Arbeit“, `MATERIAL_AUCH_TUN`, [Fragen](entscheidungen/fragen.md)), oder
- Idee oder AUFGABE bearbeiten im selben Satzteil etwas mit Besitzwort, gleich welches Ding: lesen, zusammenfassen, prüfen, übersetzen, erklären … (`material_bearbeitet()`, `MATERIAL_TUN`; „Erklär mir meinen Lohnzettel“).

**Kein Material** ist:

| Fall | Beispiel | Erkannt an |
|---|---|---|
| Lage der Person | „meine Note“ | `MATERIAL_LAGE` |
| entsteht erst, ist Zweck oder Anlass | „Checkliste für meine Party“ | `MATERIAL_ENTSTEHT` |
| ist erst geplant | „wie ich mein Referat aufbauen kann“ | `MATERIAL_PLAN` |
| handelt selbst | „mein Sohn lernt lesen“ | `material_handelnd()` |
| ist verneint | „noch keine fertige Präsentation“ | `MATERIAL_VERNEINT` |
| steht nur im Lagesatz der KI | | zählt nie als Beleg |

Entscheidungen: [Entscheidung und Material](entscheidungen/entscheidung-und-material.md). Der Satz fehlt, wenn ein Satzteil der Lage schon sagt, dass die Arbeit unten steht (`MATERIAL_UNTEN_SCHON`). Er steht nach den Sätzen zur Angabe der Schule.

### Angabe der Schule

Nach dem, was die Person selbst dazugibt, fragt die Seite höchstens einmal: „Hast du ein Blatt dazu?“ mit Nein, der Angabe der Schule und einem Vorbild ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)). Die Frage kommt nur, wenn die KI im Feld `angabe` der ersten Anfrage eine Angabe der Schule nennt.

Ist die Angabe angetippt, setzt der Server ihre Sätze in HINTERGRUND (`angabe_saetze()`) und keinen Block BEISPIEL. `tests/lauf.php` tippt sie an, wenn das Material des Falls eine Vorgabe ist.

## PASST WENN

Dateien: `lib/regeln/angetippt/`, `lib/regeln/antworten/nachfrage.php`.

### Angebot der Prüfpunkte

Ein angetippter Punkt steht wörtlich im Prompt. Darum prüft der Server das Angebot der Anfrage 4 streng:

| Regel | Funktion | Folge |
|---|---|---|
| mit Ja oder Nein prüfbar | `MUSTER_WEICH` | fällt weg |
| spricht die Person nicht mit „du“ an und trägt kein Grenzwort, das keine Eingabe der Person mit derselben Art nennt | `passt_vorschlag_bruch()` | fällt weg ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)) |
| wiederholt nicht nur eine Zahl aus FORM oder den Eckdaten | `passt_zahl_doppelt_maengel()` | fällt weg ([Fragen](entscheidungen/fragen.md)) |
| wiederholt nicht nur die gewählte FORM | `passt_form_doppelt_maengel()` | fällt weg ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)) |
| prüft nicht dasselbe wie ein anderer Punkt | `passt_doppelt_maengel()` | fällt weg ([Fragen](entscheidungen/fragen.md)) |
| mindestens `PASST_INHALT_MIN` Punkte prüfen je eine Sache, die die Person gewählt oder gesagt hat (`passt_sachen()`, getragen nach `passt_punkt_traegt()`) | `passt_inhalt_maengel()` | nur Nachfrage ([PASST WENN](entscheidungen/passt-wenn.md)) |
| ein Punkt greift auf, was die Person über sich gesagt hat (Zeile `ANFRAGE3_HILFE`) | `passt_hilfe_maengel()` | nur Nachfrage ([Fragen](entscheidungen/fragen.md)) |

Weggefallen wird erst nach der Nachfrage. Träfe es alle Punkte, bleiben alle stehen (`vorschlaege_streichen()`). Ohne gewählte Sache entfällt die Prüfung auf Inhalt; die Punkte prüfen dann die Wirkung ([PASST WENN](entscheidungen/passt-wenn.md)).

### Punkte im fertigen Prompt

- **Angetippt** ist ein Eintrag, der wörtlich einem Vorschlag aus Anfrage 4 im gesiegelten Verlauf gleicht (`passt_angeboten()`, `passt_angetippt()`). Der Server setzt diese Punkte wörtlich und in ihrer Reihenfolge nach vorn (`zuordnung_prompt()`). Die Zuordnung sieht sie nur zur Kenntnis ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).
- **Getippt** (`passt_getippt()`): Die Zuordnung schreibt zu jeder Eingabe einen ausformulierten Punkt und sonst keinen. `zuordnung_passt_vorlage()` verwirft Wiedergaben der angetippten und behält höchstens einen Punkt je Eingabe. Ein getipptes Ziel („damit ich …“, `passt_ziel()`) darf auch ins WOZU.
- **Ohne Aussage.** Eine freche oder leere Antwort wird nie Prüfpunkt (`passt_wenn_mit_aussage()`, [Ablauf](entscheidungen/ablauf.md)).
- **Nichts gewählt**, auch weil der Schritt entfiel: Die KI schreibt selbst mindestens `ZUORDNUNG_PASST_MIN` Punkte, je einen zu einer benannten Sache aus Stoff oder Lage, nie einen formalen. Ohne solche Sache schreibt sie einen Punkt zur AUFGABE, der an einer Tatsache der Antwort prüft, ob sie hilft. `bau_pruefen()` zählt ein leeres PASST WENN nicht als Lücke ([Fragen](entscheidungen/fragen.md)).
- **Vollständig** ist PASST WENN mit mindestens einem gewählten Punkt. So urteilen auch `offene_fragen()`, `konzept_maengel()` und `prompt_bauen()`.
- **Nebensatz.** Einen Punkt als Nebensatz ohne „dass“ macht der Server nur dort zum ganzen Satz, wo das sicher ist (`passt_hauptsatz()`); sonst ist er Befund (`zuordnung_passt_nebensatz()`, [PASST WENN](entscheidungen/passt-wenn.md)).

Ein Punkt darf ein Merkmal aus FORM mit derselben Zahl prüfen (`BAUSTEIN_DOPPELT`). Eine Zahl macht ihn nicht formal: „Die Lösungen der fünf Aufgaben zeigen den Rechenweg“ prüft Inhalt.

### Angetippter Punkt fällt weg

Die Zuordnung nennt einen angetippten Punkt wörtlich im Feld `passt_weg`, wenn er

- etwas widerspricht, das nach der Rangfolge in [`prompts/zuordnen.txt`](../prompts/zuordnen.txt) vorgeht, vor allem selbst Getipptem, oder
- sich an der ersten Antwort nicht prüfen lässt, auch weil er eine Tatsache über die Person verlangt, die nirgends steht.

Der Server prüft dabei nur die Herkunft (`passt_weg_gueltig()`): Es muss ein angetippter Punkt sein. Dann gilt er in Prompt und Prüfungen wie nie gewählt (`passt_weg_anwenden()`, [PASST WENN](entscheidungen/passt-wenn.md)).

## Zuordnung

Dateien: `lib/regeln/zuordnung/`, Ablauf in `zuordnung_ablauf()`, Aufruf in `lib/server/schluss.php`. Am Schluss ordnet die KI alles Gesammelte den Bausteinen zu und formuliert es in derselben Anfrage aus ([Sieben Bausteine](entscheidungen/sieben-bausteine.md), [Ablauf](entscheidungen/ablauf.md)).

### Eingabe

Anleitung ist [`prompts/zuordnen.txt`](../prompts/zuordnen.txt) mit der Definition der Bausteine (`zuordnen_system()`), das Format `zuordnen_schema()`. `zuordnen_eingabe()` gibt der KI:

- das Gesammelte je Schritt, jede Eingabe einzeilig, und die Idee;
- die festen Sätze und die angetippten Prüfpunkte zur Kenntnis;
- die Eckdaten-Werte mit Zahl samt Ziel-Feld, den getippten Rest eigens;
- welche Teile die Person selbst getippt hat (`zuordnen_herkunft()`, nur wenn die Vorschläge aus dem Verlauf bekannt sind, [PASST WENN](entscheidungen/passt-wenn.md)).

### Was die KI schreibt

| Feld | Inhalt |
|---|---|
| `aufgabe` | ein kurzer Satz aus Tätigkeit und Gegenstand; das Stichwort macht den Gegenstand genau |
| `wozu` | Zweck; wiederholt es nur die AUFGABE, bleibt es leer statt erfunden |
| `lage` | Lage der Person, auch Vorlieben und Schwierigkeiten |
| `stoff` | nur, was drankommt, in den Worten der Person |
| `form` | Gestalt der Antwort, auch was sie mit einer Sache tun soll, in ganzen Sätzen |
| `passt_wenn`, `passt_weg` | [Punkte im fertigen Prompt](#punkte-im-fertigen-prompt) |
| `offen` | was die Person nicht weiß |
| `fehlt` | was der Prompt nennt, ohne dass sein Inhalt in einer Eingabe steht, als Satz über den Prompt, nie als erfundenes „Ich weiß nicht“; leer, wenn etwas unter dem Prompt liegt (das fehlt nie, auch kein Teil oder Wert daraus) |
| `fachwissen` | Sachwissen der KI für den HINTERGRUND |
| `erst_fragen` | eigener Wunsch der Person |

Jeder Satz hat eine Eingabe als Vorlage. Prompt-Handwerk ordnet nur und setzt keine Bedingung, Verneinung, Grenze, Wertung oder keinen Zweck dazu. Ein Verbot steht nur, wo die Person etwas ausgeschlossen hat. Zählt das Stichwort Teile auf, stehen sie im Stoff; ein gemeinsames Thema ohne Vorlage erfindet die KI nicht. Aus der Idee gilt, was keine spätere Wahl ersetzt hat.

- **Fachwissen** ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)) ist von der Prüfung auf Erfundenes ausgenommen und belegt darum nichts der Person (`zuordnung_beleg()`). Sätze mit einer Zahl ohne Vorlage oder mit Markdown streicht `fachwissen_saetze()`; höchstens `FACHWISSEN_SAETZE_MAX`.
- **`fehlt`** belegt nie Getipptes, eine Zahl oder ein Eckdatum (`zuordnung_beleg()`).
- **Stoff** setzt der Server in der Schreibweise der Zuordnung, ohne Großschreiben und ohne Zeichen zu streichen (`prompt_stoff()`).

### Ablauf

1. **Glätten** (`zuordnung_glaetten()`): Form prüfen, feste Sätze aus den Feldern der KI nehmen, wenn sie ganz dastehen (`zuordnung_ohne_feste()`, Quelle `server_feste_saetze()`), Zahl zu einem Eckdatum tauschen, [Doppeltes](#jede-angabe-an-einem-ort) streichen.
2. **Prüfen** (`zuordnung_pruefer()`): `zuordnung_maengel()` und die Befunde aus [Prüfungen der Zuordnung](#prüfungen-der-zuordnung).
3. **Reparieren** (`zuordnung_reparieren()`): probeweise den ganzen beanstandeten Satz oder Punkt streichen (`ZUORDNUNG_REPARABEL`).
4. **Nachfragen**, höchstens einmal (`zuordnung_nachfragen()`, `zuordnen_nachfrage()`): Die KI bekommt ihre Fassung und genau die offenen Punkte zurück. Die neue Fassung geht wieder durch 1 bis 3.
5. **Wählen** (`zuordnung_fassung_wahl()`).
6. **Getipptes einsetzen**, das noch fehlt ([Rückfall](#rückfall-als-zitat)), zuletzt den Satz zur Ausgabe.

**Reparatur.** Eine Probe gilt nur, wenn sie weniger Meldungen hat, keine neue und kein Wort der Person verliert. Dazu zählen auch kurze Inhaltswörter („don't“, „mA“), außer `ZUORDNUNG_KURZ_LEER` ([Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)). Verweist der nächste Satz auf den gestrichenen, bleibt er. Bruchstücke in FORM, eine Zahl in PASST WENN gegen FORM und dazugeschriebene Grenzwörter bleiben Befund ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)).

**Nachfrage.** Sie kommt bei Hartem, Verlorenem, Erfundenem, Widersprüchen, Bruchstücken, Gesprächsresten, zu wenigen Prüfpunkten, einer Angabe an zwei Orten und einer Formangabe in der AUFGABE. Reiner Stil bleibt Befund: erfundene Bedingung, fremder Teil, Länge, wortgleich doppelter Satz, Verneinung über die Person anders gesagt.

**Wahl der Fassung** ([Ablauf](entscheidungen/ablauf.md)):

- Es gilt die Fassung ohne harten Mangel mit den wenigsten Meldungen. Die zweite gewinnt nur ohne neue Meldung und mit weniger, oder mit weniger Verlust bei nicht mehr Befunden.
- Ist jede Fassung hart bemängelt, gilt die mit den wenigsten harten Mängeln, samt Befund.
- Fehlendes Getipptes zählt hier nicht als hart.
- `prompt_bauen()` gilt nur, wenn keine Antwort alle Bausteine hat: Fehler, Ablehnung, abgeschnittene Antwort, Zeitgrenze, Lücke.

Zeit und Ausgabe je Zuordnung begrenzen `ZUORDNEN_ZEIT_S` und `ZUORDNEN_AUSGABE_TOKEN`; das Denken des Modells zählt mit ([KI-Anbieter](entscheidungen/ki-anbieter.md)). Ins Protokoll gehen nur Status, Fehlerart und welche Fassung gilt.

## Prüfungen der Zuordnung

Geprüft wird über den ganzen Prompt und nur, was sich ohne Deutung prüfen lässt. Alle Eingaben zählen, auch die Idee (`zuordnung_eingaben()`); Gesprächsreste dürfen fehlen (`zuordnung_ohne_reste()`).

### Hart oder weich

**Hart** (`zuordnung_hart()`) sind:

- neue oder sicher verlorene Zahlen;
- eine verlorene Sprache des Ergebnisses;
- selbst Getipptes, dem eine Zahl, ein Termin oder mehrere Inhaltswörter fehlen;
- ein erfundenes Schulfach;
- eine Verneinung, die dazukam, wegfiel oder umgangen ist;
- Lücken, Markdown-Zeichen und Überschriften;
- eine Prüfung, die an der Mustermaschine scheitert.

Alles andere ist weich. Eine erfundene Bedingung ist nur Befund und streicht keinen Satz ([Klassenwahl und Lehrplan](entscheidungen/klassenwahl-und-lehrplan.md)).

### Zahlen

Dateien: `lib/regeln/zuordnung/maengel_zahlen.php`, `lib/regeln/text/zahlen.php`.

- **Keine neue** Zahl gegenüber den Eingaben.
- **Keine verlorene**, wenn ihre Sache im Prompt steht (`zuordnung_zahlen_inhalt()`). Die Sache ist das Wort direkt danach, bei Ziffern sonst davor; ein gebeugtes Eigenschaftswort dazwischen zählt nicht mit (`ZUORDNUNG_EIGENSCHAFT`).
- **Nicht eingefordert** wird eine Zahl ohne Sache (eine Nummer zum Antippen) oder eine, deren ganzer Satzteil als Erzählung wegfiel.
- **Mit Einheit.** Steht eine Zahl mit Maßeinheit nur noch mit einer anderen Einheit da, gilt sie als verloren (`zahl_einheit_fehlt()`, [Sieben Bausteine](entscheidungen/sieben-bausteine.md)).
- **Andere Schreibweise** zählt als da: „ein/eine“ vor derselben Sache, „dreitägig“, „dritte“ (`ORDNUNGSWOERTER`, `zuordnung_zahlen_da()`).
- **Beleg** ist nur, was aus den Eingaben kommt. Der Klassen-Satz des Servers deckt keine verlorene Menge.
- **Selbst korrigiert** („bis 12, nein bis 15“): Es zählt die neue Zahl (`zahl_korrektur()`).
- **Hart** fehlt eine Zahl nur, wenn eine Eingabe sie ohne Widerruf und ohne Widerspruch zu einer anderen trägt. Sonst ist sie „vielleicht weggefallen“ und weich, ebenso eine Ordnungszahl oder eine Ziffer, deren Bezug noch dasteht („übersetzung 120 wörter“ zu „Übersetzung“).
- **Spanne.** Ihre Zahlen fehlen nicht, wenn die Person sie in derselben Aussage über dieselbe Sache auf einen Wert festlegt und der im Prompt steht (`zuordnung_spanne_festgelegt()`): in derselben Eingabe oder in der Antwort auf die Eckdaten-Frage nach dieser Größe.

### Verneinungen und Grenzen

Dateien: `lib/regeln/zuordnung/maengel_grenzen.php`, `lib/regeln/zuordnung/grenzen.php`, `lib/regeln/text/grenzen.php`. Nicht, kein, ohne, nur, mindestens und höchstens kommen nicht dazu, werden nicht umgedreht und fallen nicht weg, solange ihre Sache im Prompt steht.

- **Nach Bedeutung** (`ZUORDNUNG_GRENZWORT`): „Mindestlänge“ und „nicht weniger als“ sind mindestens, „Maximalbudget“, „bis zu“ und „nicht länger als“ höchstens. Verneinung sind auch „niemand“, „weder“, „vermeide“; keine sind „mit und ohne“ und „ohne … zu überschreiten“.
- **Sache.** Das erste Hauptwort oder die erste Zahl nach dem Grenzwort im Satzteil, sonst das erste Inhaltswort, sonst keine. Füllwörter überspringt `ZUORDNUNG_PARTIKEL`, Funktionswörter stehen in `ZUORDNUNG_GRENZ_LEER`. Gleich sind zwei Sachen nach Wortanfang oder fast gleicher Schreibung (`zuordnung_sache_gleich()`).
- **Dazugekommen:** mehr Grenzen dieser Art als in den Eingaben, und eine davon hat dort keine Vorlage an derselben Sache (`zuordnung_grenze_bei()`). Hart nur bei nicht/kein/ohne. **Weggefallen** ist das Gegenstück.
- **Ohne Vorlage.** Eine solche Verneinung ist auch bei gleicher Anzahl ein weicher Mangel.
- **Umgangen** (`zuordnung_maengel_umgangen()`, hart): Was eine Eingabe zu FORM oder PASST WENN verneint, steht dort in einem Satz ohne Verneinung. Verneinungen in der Lage zählen nicht.
- **Über die Person** (`PERSON_WORT`). „Ich kenne die Eigenschaften nicht genau“ deckt „die Eigenschaften sind mir nicht genau bekannt“: Genug gemeinsame Inhaltswörter im Satzteil reichen (`grenze_teil_gedeckt()`). Eine Verneinung über die Antwort braucht ihre Sache.
- **Anders gesagt.** Aus „Ich kann noch keine Gleichungen umformen“ wird „beim Umformen bin ich unsicher“: nur Befund (`zuordnung_verneinung_person()`). Derselbe Satz ohne Verneinung und ohne neues Wort ist gedreht und bleibt hart.
- **Grenze einer Menge.** Steht dieselbe Grenze bei derselben Menge an einem anderen Wort, ist sie gedeckt (`grenze_menge_gedeckt()`).
- **Mindestens eins** grenzt bei einer gezählten Sache nichts ein („mindestens ein Beispiel“). Bei Maßeinheit (`eckdaten_masseinheiten()`), Häufigkeit („mindestens einmal üben“) oder in einer Zusammensetzung („Mindestlänge 1 Seite“) bleibt es eine Grenze.
- „genau“ vor einer Zahl zählt nicht; dieselbe Grenze in FORM und PASST WENN ist keine neue.

Jede Meldung nennt, was im Prompt steht, mit ganzem Satzteil oder ganzem Wort (`grenz_sache_wort()`). So versteht die KI sie, und die Reparatur findet den Satz.

### Verteilung

Datei: `lib/regeln/zuordnung/glaetten.php`, `zuordnung_verteilt()`. „Je“, „pro“, „jeweils“, „jede“, „alle“, „täglich“ … (`ZUORDNUNG_VERTEILUNG`) bedeuten dasselbe und zählen nur an Zahlen. Verteilt der Prompt eine Menge, muss eine Eingabe sie auch verteilen, und umgekehrt.

| Form | Verteilt ist |
|---|---|
| „je 3 Fragen“ | die Zahl direkt danach |
| „10 Fragen pro Tag“ | die letzte nahe Zahl davor, sonst die erste danach (`ZUORDNUNG_VERTEILUNG_ABSTAND`) |
| „Jede Folie hat höchstens 6 Punkte“ | die erste Zahl danach im Satzteil, sonst ein Aufzählungsglied, das mit seiner Menge beginnt, sonst die nahe Zahl davor |
| „alle 2 Tage“, „alle 3 Kapitel eine Pause“ | ein Takt: vor Maßeinheit oder wenn das Verteilte folgt |
| „5 bis 10 Fragen pro Tag“ | die ganze Spanne (`spanne_erweitern()`) |
| „drei Pro- und drei Contra-Argumente“ | dieselbe Zahl für verschiedene Sachen im selben Satz |

Nicht verteilt ist eine Gesamtheit („jede der 5 Folien“, „alle 5 Inhalte“), die 1, ein Verteilungswort vor einem Artikel, ein Satzteil mit Summenwort (`ZUORDNUNG_SUMME`), eine wiederholte Zahl vor einer Maßeinheit, mit denselben Wörtern danach, als Ordnungszahl oder in einer Frage.

### Sprache des Ergebnisses

Datei: `lib/regeln/zuordnung/sprache.php`. `sprachen_ergebnis()` erkennt eine Sprache mit „auf“ („auf Englisch“) oder als Eigenschaft des Ergebnisses („englische Präsentation“); Liste `SPRACHEN`. Das Schulfach („Englisch-Schularbeit“, `SCHULFACH_SCHULWORT`) und Deutsch zählen nicht. Sie gilt als da, wenn sie irgendwo im Prompt steht; sonst meldet `sprache_verloren()` sie für FORM, ihren Ort ([PASST WENN](entscheidungen/passt-wenn.md)).

### Erfundenes

| Prüfung | Funktion | Gewicht |
|---|---|---|
| Schulfach ohne Beleg (`SCHULFAECHER`) | `schulfach_erfunden()` | hart ([Ablauf](entscheidungen/ablauf.md)) |
| fremder Teil oder Bedingung in FORM und PASST WENN („Lösungen“ bei einer Präsentation) | `zuordnung_handwerk_fremd()` | Befund ([Ablauf](entscheidungen/ablauf.md)) |
| aufgebläht: viel länger als die Eingaben (`ZUORDNUNG_HANDWERK_ZEICHEN`) | `zuordnung_maengel()` | weich |

### Verlorenes

| Prüfung | Funktion |
|---|---|
| Antwort auf die Lücke: kein Inhaltswort davon steht im Prompt; nie bei offener Antwort | `zuordnung_stichwort_verloren()` ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md)) |
| Kürzel, Wörter mit Ziffer und andere seltene Wörter fehlen spurlos; ausgeschrieben gilt als da | `zuordnung_verschwunden()`, `kuerzel_klein()`, `kuerzel_klein_da()` |
| selbst getippte Hauptwörter, auch vertippt oder abgekürzt („zsmfassung“) | `zuordnung_getippt_verloren()` |
| Lage der Person | `zuordnung_lage_verloren()` ([Ablauf](entscheidungen/ablauf.md)) |
| getippte Prüfpunkte | `zuordnung_passt_verloren()` |

Bindewörter, die Wörter in `KUERZEL_KEIN` und `KUERZEL_KEIN_VOKAL` und Wörter in der Form einer deutschen Silbe sind keine Kürzel. Angetippte Vorschläge dürfen umformuliert werden und zählen nicht als verlorenes Getipptes.

### Widersprüche und Unsicheres

- `zuordnung_widerspruch()`: PASST WENN nennt zu derselben Einheit eine andere Zahl als FORM oder AUFGABE, oder FORM verlangt zugleich kurz und ausführlich; nicht, wenn es schon so in den Eingaben steht.
- `zuordnung_eckdaten_widerspruch()`: eine andere Menge als das Eckdatum.
- `zuordnung_stoff_offen()`: Unsicheres steht als Vorgabe im Stoff.
- `zuordnung_offen_beantwortet()`: Ein Satz in `offen` fragt, was die Person schon beantwortet hat.

### Form der Bausteine

- `zuordnung_form_bruch()`: ein Satz in FORM ohne Tätigkeit oder ein hängendes „so“.
- `zuordnung_form_leer()`: ein Satz in FORM ohne neue Festlegung.
- `zuordnung_aufgabe_form()`: eine Formangabe in der AUFGABE; gehört in FORM und löst die Nachfrage aus.
- `zuordnung_passt_knapp()`: zu wenige Prüfpunkte, nur wenn nichts gewählt ist und Stoff und Lage genug Sachen nennen. Ergänzt wird je ein Punkt zu einer Sache, nie ein formaler (`PASST_FORMAL`).
- `zuordnung_gespraechsrest()`: Gesprächsrest in einem Baustein, nach derselben Definition wie im [Baustein-Konzept](#wie-geurteilt-wird).
- `zuordnung_maengel_aufbau()`: Lücken, Markdown, Überschriften, doppelte Sätze.

### Jede Angabe an einem Ort

Datei: `lib/regeln/zuordnung/doppelt.php` ([Eckdaten und FORM](entscheidungen/eckdaten-und-form.md), [PASST WENN](entscheidungen/passt-wenn.md)).

**Streichen beim Glätten:**

- Ein wortgleich doppelter Satz fällt beim zweiten Vorkommen weg, beim ersten, wenn sonst ein Baustein leer würde (`zuordnung_doppelte_streichen()`).
- Ein Satz, den ein einzelner Satz eines anderen Bausteins ganz deckt, fällt weg (`zuordnung_gedeckte_streichen()`). Gedeckt heißt: jedes Inhaltswort, jede Zahl und jede Grenze steht dort oder im Gegenstand der AUFGABE (`satz_gedeckt()`).
- Es bleibt der Satz am richtigen Ort: die Gestalt der Antwort in FORM, sonst der frühere.
- Dieselbe Sprache in Lage und FORM bleibt nur in FORM (`sprache_doppelt()`).
- Nie gestrichen werden Stoff, AUFGABE, feste Sätze, ein Satz, auf den ein anderer verweist, der letzte Satz von WOZU und FORM und der letzte der Lage, wenn sonst nichts im HINTERGRUND stünde.

**Melden, was doppelt bleibt** (`zuordnung_doppelt()`): einen Satz, dessen Inhaltswörter großteils schon in einem früheren Baustein oder in einem früheren Satz derselben Art stehen (`ZUORDNUNG_DOPPELT_ANTEIL`, `ZUORDNUNG_DOPPELT_MIN`), den Stoff nur, wenn jeder Eintrag gedeckt ist, und ein Eckdatum an zwei Orten.

- Jede Meldung nennt den einen Ort (`zuordnung_doppelt_ort()`). Die Nachfrage lässt die Angabe dort vollständig und erlaubt nie, sie ganz zu streichen.
- Lage und Stoff werden nicht gegeneinander verglichen: Vorwissen über eine Sache ist keine zweite Nennung.
- Das Thema der Person (Idee und Stichwort) darf in jedem Baustein stehen. Doppelt ist ein Satz nur, wenn auch eine seiner eigenen Sachen schon dasteht.
- Tätigkeitswörter (`FORM_TAETIGKEIT`) zählen nicht. PASST WENN darf wiederholen, was die Antwort enthalten muss.

## Getipptes

Dateien: `lib/regeln/getipptes/` ([Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)). Was die Person selbst schreibt, kommt im Prompt an; umformuliert zählt.

### Was geprüft wird

`getippt_fehlende()` prüft je Teilsatz: erste Eingabe, eigene Antworten, eigener Eckdaten-Rest und die Abschlussfrage ([Fragen](entscheidungen/fragen.md)). Angetippte Vorschläge kennt der Server aus dem Verlauf (`vorschlaege_angeboten()`). Gewählte Inhalte ohne bekannte Vorschläge zählen als getippt, wenn sie nicht groß beginnen.

Nicht eingefordert werden „egal“, „weiter“, Tastatursalat, Abschweifung, Gesprächsreste, Funktionswörter, Englisches und was eine spätere Korrektur ersetzt.

| Was fehlt | Folge |
|---|---|
| eine Zahl, ein Termin oder mehr als ein Inhaltswort | hart, löst die Nachfrage aus (`zuordnung_getippt_fehlt()`) |
| aus der ersten Eingabe | hart nur eine Zahl mit Maßeinheit, deren Größe keine spätere Eingabe neu nennt (`getippt_groesse()`, [Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)) |
| eine ganze Angabe ohne Härte, ein Satz mit Lücke | Befund „nur zum Teil im Prompt“, löst die Nachfrage aus (`zuordnung_getippt_teil()`) |
| ein einzelnes Wort, auch ein Name | Befund „ist nicht im Prompt“, löst die Nachfrage aus (`zuordnung_getippt_wort()`, [Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)) |

Fehlendes Getipptes ist nie ein Grund, eine Fassung zu verwerfen.

### Rückfall als Zitat

Fehlt nach der Wahl der Fassung noch etwas hart, setzt der Server es wortgleich als Zitat ein (`getippt_einsetzen()`, `SATZ_SELBST_GESCHRIEBEN`), auch in `prompt_bauen()`.

- **Nur Lesbares:** ein ganzer Satz, eine lesbare Aufzählung oder die fehlende Zahl oder der Termin; kein Name, keine schon genannte Zahl, höchstens `GETIPPT_ZITAT_WOERTER` Wörter. Sonst bleibt es Befund.
- **Ort:** der Baustein seines Schritts (`GETIPPT_BAUSTEIN`), je Baustein ein Satz; ein Termin ohne Menge kommt in den HINTERGRUND, in PASST WENN steht das Zitat vor dem Prüfsatz.
- `konzept_maengel()` liest den Zitatsatz nicht als Inhalt im falschen Baustein.

### Knopf und eigener Text

Bei einer Einzelwahl zählt ein auf diesem Bildschirm angetippter Knopf mit eigenem Text zusammen, als stünde die Nummer davor (`mitKnopf()`, `eigenerText()`; im Ablauf-Simulator `eigener_text()`). Die Seite sagt das unter dem Schreibfeld. Steuerwörter, Nummern und eine Markierung nach „zurück“ zählen allein ([Nichts geht verloren](entscheidungen/nichts-geht-verloren.md)).

## Deutung freier Eingaben

Dateien: `lib/regeln/deutung/`, Aufruf in `lib/server/deutung.php`, Seite `web/seite/programm/deutung.js` ([Ablauf](entscheidungen/ablauf.md)).

### Wann die KI deutet

Eindeutiges liest die Seite selbst: Antippen, reine Nummern, „egal“, „fertig“, Tastatursalat und freien Text ohne Nummer, Frage, Verneinung oder Zweck (`MUSTER_DEUTEN`) und ohne ein Wort eines Vorschlags. Alles andere geht an den Server, auch Freitext mit Gesprächsresten. Klasse, Stichwort und Eckdaten werden nie gedeutet.

Die Anfrage trägt Schritt, Frage, Vorschläge, die bisherige Wahl (gekürzt) und die Eingabe (`deuten_anfrage_pruefen()`). `deuten_eingabe()` setzt die Eingabe zwischen feste Markierungen und entfernt vorher alles, was so aussieht.

Antwort (`deuten_schema()`): `wahl` (Nummern), `zusatz` (was die Person darüber hinaus will), `baustein` (Ort des Zusatzes), `zurueck` (zurückgenommene Schritte), `frage` (Frage an das Werkzeug).

### Was die Prüfung annimmt

`deutung_pruefen()` verwirft Erfundenes und Verdrehtes. Fehlendes verwirft sie nicht, sondern ergänzt es.

**Nummern** (`deuten_nummern()`):

- Keine Nummer ist eine Ziffer in einer Zahl, einem Wert oder vor einer Einheit (`DEUTEN_EINHEIT`).
- Eine Zahl der Sache wählt nichts und bleibt im Text („kapitel 3 und 4“, „bin in der 4a“, „um 4 am nachmittag“). Ob sie zur Sache gehört, sagt ihr Teilsatz: `deuten_zahl_ist_sache()`; Wahlsätze wie „ich glaub 3“ erkennt `DEUTEN_WAHLREDE`.
- Wählt die KI eine Nummer, die frei in der Eingabe steht, gilt sie auch dann: Sie kennt den Sinn.
- „1 bis 3“ wählt alle darin, „ohne 2“ nimmt heraus. Ordnungszahlen gelten mit Endung („erste“, nie „erst“) und in den Sprachen von `DEUTEN_ORDNUNG_FREMD`.
- „alle/beide“ wählt alles nur als Antwort auf die Vorschläge (`deuten_alle_wahl()`).
- Eine zu große Nummer verwirft die gültigen daneben nicht.
- Eine Wahl ohne Nummer gilt nur, wenn die Wörter des Vorschlags in der Eingabe stehen und keine Verneinung widerspricht (`deuten_wahl_belegt()`).

**Rücknahme** (`deutung_zurueck()`): nur für Schritte davor und nur für den Teil, den die Eingabe eindeutig nennt. Ohne Ziel („vergiss das“) gilt der zuletzt beantwortete Schritt; nennt sie etwas nicht Gewähltes, fragt die Seite nach. Direkt nach einer Nummer („2, vergiss das, …“) nimmt die Wendung diese Nummer zurück (`deuten_zurueckgenommen()`) und wird nie Zusatz.

**Zusatz:**

- Nur Wörter und Zahlen der Eingabe (`deuten_aus_eingabe()`), sonst gilt die Deutung nicht.
- Was die KI weglässt, hängt `deuten_ergaenzen()` als gesäuberten Teilsatz an. Den letzten Teilsatz und ein Randwort nur, wenn sie Gewicht haben: eine Angabe mit eigenem Baustein, eine Verneinung, eine Zahl, ein Wort aus Frage, Vorschlägen oder Wahl oder ein langes Wort.
- Fehlen dürfen Gesprächswörter (`DEUTEN_GESPRAECH`), Erzählung, Fragen, Widerrufenes (nach `DEUTEN_WIDERRUF` zählt der letzte Wille) und ausgeschlossene Nummern. Aus dem Zusatz der KI nehmen sie `deuten_zusatz_saeubern()` und `deuten_saeubern()`.
- Eine verneinte Aussage bleibt verneint, sonst gilt die Deutung nicht (`deutung_verneinung_verloren()`).
- Ein Platzhalter („lieber was anderes“) ist keine Angabe (`deuten_ohne_angabe()`), eine Eigenschaft der Antwort („genauer“) schon. Ein Wort aus zwei Buchstaben zählt nur als großgeschriebenes Kürzel.

**Frage.** Sie gilt nur, wenn sie sich ans Werkzeug richtet und wie eine Frage gebaut ist (`MUSTER_GEGENFRAGE`, Nebensätze `DEUTEN_NEBENSATZ`). Eine gültige Nummer bleibt daneben gewählt; der Fragetext wird nie Inhalt.

**Baustein des Zusatzes** (`deuten_ziel()`): zuerst die Konzept-Muster, das Feld der KI nur, wenn sie schweigen; nie die AUFGABE eines späteren Schritts. Im Schritt AUFGABE ohne Wahl bleibt der Zusatz dort. Eine Zahl im Schritt PASST WENN bleibt in PASST WENN.

### Wenn die Deutung ausfällt

Fällt die Prüfung durch oder antwortet der Anbieter nicht, deutet `deutung_ersatz()` allein aus der Eingabe: gültige Nummern, auch als Ordnungszahl in einem Teilsatz, der nur wählt (`deuten_ordnung_als_nummer()`), und der gesäuberte Rest. Ein Teilsatz mit einer Zahl der Sache bleibt immer erhalten (`deuten_mit_zahlen()`). Bleibt nur Gespräch, fragt die Seite nach. Ohne brauchbare Antwort des Servers gilt die Musterlogik der Seite. Ein Fehler der Deutung ist nie ein Fehler für die Person.

### Was die Seite daraus macht

- **Frage:** Sie bleibt beim Schritt und erklärt den Baustein (`SATZ_GEGENFRAGE` mit `ERKLAERUNG_…`).
- **Wahl und Zusatz:** wie Antippen und Selbstschreiben zusammen. Der Zusatz bleibt beim Schritt; wohin er gehört, entscheidet am Schluss die Zuordnung.
- **Rücknahme:** Freiwillige Teile werden leer, Pflichtteile (AUFGABE, WOZU, FORM) neu gefragt; `SATZ_RAUSGENOMMEN` nennt, was rausfiel. Fällt die AUFGABE, fällt alles, was an ihr hing (`aufgabeNeu()`).

[`tests/eingabe.php`](../tests/eingabe.php) bildet die Logik der Seite in PHP nach, damit `tests/lauf.php` Eingaben genauso verarbeitet.

## Mustermaschine

Datei: `lib/regeln/text/muster.php`. Server-Code ruft `preg_*` nur über Hüllen auf: `muster_match()`, `muster_match_all()`, `muster_replace()`, `muster_replace_callback()`, `muster_split()`, `muster_grep()`. Nur `preg_quote()` ist frei; das prüft `werkzeuge/riegel/pruefen.py`.

- **Fehler werden laut.** Scheitert die Maschine (Backtrack- oder JIT-Grenze, kaputtes UTF-8), werfen die Hüllen `MusterFehler`. Ins Fehlerprotokoll kommt nur die Fehlerart, nie Muster oder Text.
- **Eine Fangstelle je Prüfung.** `muster_pruefung()` fängt ihn in `antwort_pruefen()`, `antwort_maengel()`, `konzept_maengel()`, `bau_pruefen()`, `deutung_pruefen()` und `zuordnung_pruefer()` und meldet `MUSTER_NICHT_MOEGLICH`. In der Zuordnung ist das ein harter Mangel.
- **Sonst Abbruch.** Außerhalb dieser Prüfungen bricht der Fehler die Anfrage ab, statt mit einem still falschen Ergebnis weiterzurechnen.
