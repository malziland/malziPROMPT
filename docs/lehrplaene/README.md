# Österreichische Lehrpläne 2026/27 – strukturierte Themenliste

Themen der im Schuljahr 2026/27 geltenden Lehrpläne je Schulart, Schulstufe und Unterrichtsgegenstand.
Alle Einträge stammen maschinell aus amtlichen Volltexten: aus dem Rechtsinformationssystem des Bundes
(RIS), konsolidierte Fassung („Bundesrecht konsolidiert“ bzw. „Landesrecht konsolidiert“), und, wo das
RIS eine Anlage nur als PDF führt oder der konsolidierte Text fehlerhaft ist, aus der PDF-Anlage bzw. der
authentischen Stammfassung im Bundesgesetzblatt. Einzige Quelle außerhalb des RIS ist ein
Verordnungsblatt der Bildungsdirektion für Burgenland (Landeslehrplan der Berufsschule, siehe unten).

Dass jeder Eintrag der letzten geltenden Fassung seiner Anlage entspricht, prüfen
`werkzeuge/ris_pruefen.py` (Bundesrecht, `daten/*.json`) und `werkzeuge/landesrecht_pruefen.py`
(Landesrecht, `daten/landesrecht/`) gegen das RIS; Ergebnis, Verfahren und Korrekturen stehen in
[`PRUEFUNG.md`](PRUEFUNG.md). Diese Datei ist die kanonische Stelle für Fassung, Inkrafttreten und
Prüfstand je Anlage.

Die Themen sind kurze Stichworte nahe am Wortlaut (Abschnittsüberschriften, „Bereich …“,
„Kompetenzbereich …“, Lehrstoff-Zeilen). Längere Zeilen sind mit „…“ gekürzt. Sie ersetzen den
Lehrplan nicht; maßgeblich ist der Text an der angegebenen Fundstelle.

## Datenaufbau

Ein Eintrag je Unterrichtsgegenstand und Stufe (bei der Berufsschule je Gegenstand und Lehrberuf):

```json
{
 "schulart": "HTL",
 "schulstufe": 10,
 "klasse": 2,
 "fach": "Angewandte Mathematik",
 "themen": ["…", "…"],
 "quelle": {
  "bgbl": "BGBl. II Nr. 262/2015 zuletzt geändert durch BGBl. II Nr. …",
  "anlage": "Anlage 1.16 (Lehrplan der Höheren Lehranstalt für Maschinenbau), Abschnitt VII",
  "fassung": "Bundesrecht konsolidiert, Anl. 1/16 in der Fassung BGBl. II Nr. …, in Kraft seit …",
  "url": "https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=…",
  "abgerufen": "2026-12-05"
 }
}
```

- `quelle.bgbl` und `quelle.fassung` geben den Kopf des RIS-Dokuments der jeweiligen Anlage wieder
  (Kundmachungsorgan „zuletzt geändert durch“, RIS-Bezeichnung der Anlage, Inkrafttretens- und
  gegebenenfalls Außerkrafttretensdatum, eine bereits kundgemachte spätere Fassung). Gesetzt werden sie von
  `werkzeuge/ris_pruefen.py --quelle-setzen`, nicht von Hand. Bei PDF- und Stammfassungs-Einträgen nennt
  `fassung` zusätzlich den Textstand und die geprüften späteren Novellen.
- `schulstufe`: österreichische Schulstufe (Volksschule 1–4, Sekundarstufe I 5–8, ab der 9. Schulstufe
  fortlaufend). `klasse`: Klasse bzw. Jahrgang innerhalb der Schulart (HTL/HAK/HLW: Jahrgang I–V als 1–5).
  Bei der Berufsschule sind beide `null` (siehe unten).
- `schulstufen`: Liste der Schulstufen, wenn ein Lehrplan mehrere Stufen ungeteilt zusammenfasst (Sonderschule,
  einzelne Freigegenstände); `schulstufe` ist dann `null`, 0 steht für die Vorschulstufe.
- Zusatzfelder, nur wo sie zutreffen:
  - `fachrichtung` (HTL, HAK, HLW, land- und forstwirtschaftliche Schulen), `fachschule` (Fachschulen),
    `lehranstalt` (sonstige humanberufliche höhere Lehranstalten), `lehrberuf` (Berufsschule),
    `berufsschule` (land- und forstwirtschaftliche Berufsschule)
  - `sonderform` (Kolleg, Aufbaulehrgang, Schule bzw. Aufbaulehrgang für Berufstätige, Vorbereitungslehrgang),
    `lehrgang` (Kollegs und Lehrgänge der Bildungsanstalten), `semester` (Sonderformen mit Semester- bzw.
    Modulgliederung; dort sind `schulstufe` und `klasse` `null`)
  - `ausbildungsschwerpunkt`: Gegenstand gehört nur zu einem Ausbildungsschwerpunkt oder Modul
  - `kategorie`: Pflichtgegenstand, alternativer Pflichtgegenstand, Wahlpflichtgegenstand, verbindliche Übung,
    Freigegenstand, unverbindliche Übung, „Freigegenstand oder unverbindliche Übung“ (wo der Lehrplan beides
    zusammen regelt), Förderunterricht, Deutschförderklasse, Lehrplanzusatz (Deutsch als Zweitsprache,
    Förderbereiche der Sonderschule), Pflichtpraktikum usw.
  - `cluster` (Polytechnische Schule), `unterrichtsbereich` (Berufsschule: Betriebswirtschaftlicher
    Unterricht, Fachunterricht)
  - `schulform` und `gilt_fuer` (Bewegung und Sport, siehe dort; bei Religion: Geltungsbereich laut Titel
    der Bekanntmachung)
  - Sonderschule: `lehrplan` (Name des Lehrplans bzw. Lehrplanzusatzes), `stufe` (Primar-, Sekundarstufe),
    `in_kraft_ab` bzw. `gilt_bis` (je Schulstufe, siehe unten)
  - Religion: `bekenntnis`, `gleichlautend_mit` (gleichlautende Kundmachung für eine andere Schulart)
  - Landesrecht: `bundesland`; `quelle.gesetzesnummer` und `quelle.dokument` (RIS Landesrecht)
  - `hinweis`: Geltung, Übergang, Verweis oder Korrektur in Worten

## Dateien

| Datei | Inhalt |
|---|---|
| `daten/volksschule.json` | Volksschule, 1.–4. Schulstufe |
| `daten/mittelschule.json` | Mittelschule, 1.–4. Klasse |
| `daten/ahs.json` | AHS, 1.–8. Klasse (Unterstufe, Oberstufe, Wahlpflichtgegenstände, verbindliche Übungen) |
| `daten/polytechnische_schule.json` | Polytechnische Schule (9. Schulstufe) |
| `daten/berufsschule.json` | Berufsschule, Rahmenlehrpläne aller 210 geltenden Lehrberufs-Anlagen |
| `daten/fachschule.json` | Handelsschule, humanberufliche und technische, gewerbliche und kunstgewerbliche Fachschulen |
| `daten/hak.json` | Handelsakademie mit allen Fachrichtungen |
| `daten/hlw.json` | Höhere Lehranstalt für wirtschaftliche Berufe mit allen Fachrichtungen |
| `daten/htl.json` | Höhere technische Lehranstalt, alle geltenden Fachrichtungen |
| `daten/humanberufliche_hoehere_lehranstalten.json` | Tourismus, Mode, Modedesign, Hairstyling, Kunst und Gestaltung, Pflege und Sozialbetreuung, Produktmanagement |
| `daten/bewegung_und_sport.json` | Eigener Lehrplan Bewegung und Sport für AHS-Oberstufe, BMS und BHS |
| `daten/sonderformen.json` | Sonderformen HAK/Handelsschule (Berufstätige, Aufbaulehrgang, Kolleg, Vorbereitungslehrgang, Handelsschule für Berufstätige), humanberufliche Schulen (Kollegs, Aufbaulehrgänge, Berufstätige), Fachschule Mechatronik für Berufstätige (Anlage 2, 2.1) |
| `daten/bafep.json` | Bildungsanstalten für Elementar- und Sozialpädagogik mit Kollegs, Aufbaulehrgang und Lehrgängen |
| `daten/land_und_forstwirtschaft.json` | Höhere land- und forstwirtschaftliche Lehranstalten mit Aufbaulehrgängen, Forstfachschule (Bundesschulen) |
| `daten/fachschule_flugtechnik.json` | Fachschule für Flugtechnik (statischer Verweis, siehe unten) |
| `daten/berufsvorbereitungsjahr.json` | Berufsvorbereitungsjahr (Polytechnische Schule, Anlage 2/BVJ) |
| `daten/sonderschule.json` | Sonderschulen: neuer Lehrplan (Anlagen 1–7) und die noch geltenden Stufen der alten Anlagen C 1–C 4 |
| `daten/freigegenstaende_foerderung.json` | Freigegenstände, unverbindliche Übungen, Förderunterricht, Deutsch als Zweitsprache, Deutschförderklassen und verbindliche Übungen der Vorschulstufe zu Volksschule, Mittelschule, AHS, Polytechnischer Schule, HTL, HAK/Handelsschule und technischen Fachschulen |
| `daten/religion.json` | Lehrpläne für den Religionsunterricht, soweit im RIS kundgemacht |
| `daten/landesrecht/land_und_forstwirtschaft_landesrecht.json` | Land- und forstwirtschaftliche Berufs- und Fachschulen nach Landesrecht (alle neun Länder geprüft) |
| `daten/landesrecht/berufsschule_landeslehrplaene.json` | Landeslehrpläne der Berufsschule (Stufenaufteilung), soweit amtlich im Volltext gefunden |
| `PRUEFUNG.md` | Prüfbericht Letztfassung: Tabelle je Anlage, Verfahren, Korrekturen, letzter Prüflauf |
| `protokoll/` | Protokolle: Erzeugung (`log_*.txt`: übersprungene Abschnitte, nicht erfasste Teile; Stundentafel-Abgleich `pruef_bhs.txt`), RIS-Prüfung (`ris_pruefung.txt`, `landesrecht_pruefung.txt`), Themenkorrekturen (`themen_korrekturen.txt`, `themen_korrekturen_ergaenzung.txt`) |
| `werkzeuge/` | Erzeugungsskripte (`gen_*.py`), `themen_bereinigen.py`, die Prüfskripte `ris_pruefen.py` und `landesrecht_pruefen.py` (Python, Standardbibliothek; für PDF-Anlagen `pdftotext`) |

`daten/landesrecht/` ist ein eigener Ordner, weil `ris_pruefen.py` und `themen_bereinigen.py` jede
JSON-Datei direkt in `daten/` als Bundesrecht lesen. Die Landesrecht-Dateien haben ein anderes
Kundmachungsorgan und werden von `landesrecht_pruefen.py` geprüft.

Reihenfolge beim Neuerzeugen:

1. Rohtexte laden (sie liegen nicht im Repository; Befehle im Kopf von `werkzeuge/basis_ergaenzung.py`,
   Landesrecht mit `python3 -I werkzeuge/gen_land.py --laden QUELLEN`).
2. Erzeugungsskripte: die älteren (`gen_neu.py`, `gen_kb.py`, `gen_bhs.py`, `gen_bus.py`) und die Ergänzungen
   `python3 -I werkzeuge/gen_<sonderformen|bundes|sonderschule|frei|religion>.py QUELLEN daten`,
   `python3 -I werkzeuge/gen_land.py QUELLEN daten/landesrecht`.
3. `python3 -I werkzeuge/themen_bereinigen.py`
4. `python3 -I werkzeuge/ris_pruefen.py --quelle-setzen`, dann `python3 -I werkzeuge/ris_pruefen.py` (muss mit
   Rückgabewert 0 enden).
5. `python3 -I werkzeuge/landesrecht_pruefen.py --daten daten/landesrecht --quelle-setzen`, dann ohne
   `--quelle-setzen` (muss mit Rückgabewert 0 enden).

Die Fassungsangaben in den Erzeugungsskripten sind überholt; maßgeblich ist der Schritt `--quelle-setzen`.

Die Eintragszahlen je Datei ergeben sich aus den Dateien selbst und stehen bewusst nicht hier.

## Quellen und geltende Fassung 2026/27

Alle Verordnungen im RIS unter
`https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=<Nummer>`.
Welche Novelle jede einzelne Anlage zuletzt geändert hat und seit wann sie in Kraft ist, steht je Anlage in
[`PRUEFUNG.md`](PRUEFUNG.md) und in `quelle.fassung` jedes Eintrags. Die Anlagen einer Verordnung haben
oft verschiedene Stände; die Angabe im Kopf der Gesamtverordnung (§ 0) gilt nicht für jede Anlage.

| Schulart | Verordnung, Anlage | Gesetzesnummer | Geltung im Schuljahr 2026/27 |
|---|---|---|---|
| Volksschule | BGBl. Nr. 134/1963, Anlage A (RIS: Anl. 1), Neunter Teil | 10009275 | Lehrplan 2023 für alle Schulstufen in Kraft. Englisch als Unterrichtssprache (bilingual, BGBl. II Nr. 204/2024) schulstufenweise ab 2024/25: 4. Schulstufe erst ab 1.9.2027, daher nicht erfasst (§ 5 Abs. 31). |
| Mittelschule | BGBl. II Nr. 185/2012, Anlage 1, Achter Teil | 20007850 | Lehrplan 2023 für alle Klassen in Kraft. |
| AHS | BGBl. Nr. 88/1985, Anlage A (RIS: Anl. 1), Achter Teil | 10008568 | Für 2026/27 gilt die Fassung, die am 31.08.2027 außer Kraft tritt; die schon kundgemachte Änderung BGBl. II Nr. 323/2026 gilt erst ab 1.9.2027 und ist nicht eingearbeitet. Österreichische Gebärdensprache (BGBl. II Nr. 204/2024) ab 1.9.2026 nur 5. Klasse (Art. III § 2 Abs. 32 Z 7). |
| Polytechnische Schule | BGBl. II Nr. 236/1997, Anlage 1/PTS | 10010046 | Geltende Fassung. |
| Berufsschule | BGBl. II Nr. 211/2016, Anlagen 1–228 | 20009625 | § 6 Abs. 8: neue Lehrstoff-Teile aufsteigend, für die 4. Klasse ab 1.9.2026; 2026/27 gilt damit in allen Stufen die neue Fassung. Siehe Unsicherheiten (§ 6 Abs. 1). |
| HTL | BGBl. II Nr. 262/2015, Anlage 1 und 1.1–1.34 | 20009288 | Alle Jahrgänge in Kraft. Anlagen 1.23 und 1.29 außer Kraft. |
| HAK, Handelsschule | BGBl. Nr. 895/1994, Anlagen A1, A1.1–A1.5, A3, B1 | 10008944 | Alle Jahrgänge in Kraft. A1.2–A1.5 im RIS nur als PDF (Textstand BGBl. II Nr. 191/2020). |
| HLW, humanberufliche Schulen | BGBl. II Nr. 340/2015 | 20009369 | Alle Jahrgänge in Kraft. A1a, A5a, A10a, C4a im RIS nur als PDF. |
| Technische, gewerbliche und kunstgewerbliche Fachschulen | BGBl. II Nr. 240/2016 | 20009628 | § 4: alle Anlagen in Kraft; Anlage 1.15 aufsteigend ab 2022/23 (2026/27 vollständig). |
| Bewegung und Sport (AHS-Oberstufe, BMS, BHS) | BGBl. Nr. 37/1989, Anlage | 10009684 | § 3 Abs. 3: aufsteigend ab 2016/17, 2026/27 in allen Stufen. |
| Sonderformen HAK/Handelsschule | BGBl. Nr. 895/1994, Anlagen A2–A6.2, B2B, 2/01b | 10008944 | 2/01b (Handelsschule für Berufstätige) im RIS nur als PDF (BGBl. II Nr. 1/2022). |
| Sonderformen humanberuflich | BGBl. II Nr. 340/2015, Anlagen A6, A7, A12, A13, B4, B4a, B5, C3, C5–C7, D2 | 20009369 | B4a im RIS nur als PDF (BGBl. II Nr. 207/2023). |
| Fachschule Mechatronik für Berufstätige | BGBl. II Nr. 240/2016, Anlagen 2 und 2.1 | 20009628 | |
| Fachschule für Flugtechnik | BGBl. II Nr. 240/2016, Anlage 1.9 → BGBl. II Nr. 205/2007, Anlagen 1 und 1.1.8 | 20009628 | Statischer Verweis; der verwiesene Text ist im RIS seit 31.08.2019 außer Kraft gesetzt, gilt über den Verweis aber weiter. Nachweis in `PRUEFUNG.md`. |
| Polytechnische Schule, Berufsvorbereitungsjahr | BGBl. II Nr. 236/1997, Anlage 2/BVJ | 10010046 | |
| Bildungsanstalt für Elementarpädagogik | BGBl. II Nr. 204/2016 | 20009623 | |
| Kolleg der Bildungsanstalten | BGBl. II Nr. 239/2017 | 20009975 | |
| Aufbaulehrgang BAfEP | BGBl. II Nr. 183/2023 | 20012287 | |
| Lehrgang BAfEP für Absolventinnen und Absolventen der BASOP | BGBl. II Nr. 240/2023 | 20012333 | |
| Lehrgang für Inklusive Elementarpädagogik | BGBl. II Nr. 354/1999 | 20000090 | |
| Lehrgang für Früherziehung | BGBl. II Nr. 395/2021 | 20011657 | |
| Bildungsanstalt für Sozialpädagogik | BGBl. Nr. 355/1985 | 10008880 | |
| Höhere land- und forstwirtschaftliche Lehranstalten | BGBl. II Nr. 201/2016 | 20009603 | |
| Forstfachschule | BGBl. II Nr. 232/2017 | 20009968 | |
| Sonderschule, neuer Lehrplan | BGBl. II Nr. 280/2024, Anlagen 1–7 | 20012709 | Schulstufenweise in Kraft (§ 3): 1. und 5. Schulstufe ab 1.9.2025, 2. und 6. ab 1.9.2026, 3. und 7. ab 1.9.2027, 4. und 8. ab 1.9.2028, 9. ab 1.9.2029. Feld `in_kraft_ab`. |
| Sonderschule, alter Lehrplan | BGBl. Nr. 134/1963, Anlagen C 1–C 5 (RIS: Anl. 3/1–3/5) | 10009275 | Gilt für die Stufen, für die der neue Lehrplan noch nicht in Kraft ist; tritt schulstufenweise außer Kraft (Art. 1 § 5 Abs. 32), zuletzt am 31.08.2029. Erfasst sind nur Stufen, die am Stichtag noch gelten; Feld `gilt_bis`. C 5 hat keinen eigenen Lehrstoff (Verweis auf Volksschule, Mittelschule, C 1, Polytechnische Schule). |
| Religion | Bekanntmachungen nach § 2 Abs. 2 Religionsunterrichtsgesetz, eigene Gesetzesnummern sowie Anlagen in AHS (10008568) und Sportlehrer-Ausbildung (10009845) | Liste in `PRUEFUNG.md` | Alle im RIS am Stichtag geltenden Religionslehrpläne mit Lehrstoff. |

PDF-Anlagen (Pfad unter `https://www.ris.bka.gv.at/Dokumente/Bundesnormen/`):
`NOR40234937/II_191_2020_Anlage_A1EIB.pdf`, `NOR40234938/…A1KM.pdf`, `NOR40234939/…A1IB.pdf`,
`NOR40234940/…A1WR.pdf` (HAK), `NOR40253874/II_51_2021_Anlage_A10a.pdf`,
`NOR40253875/II_51_2021_Anlage_C4a.pdf`, `NOR40253877/II_207_2023_Anlage_A1a.pdf`,
`NOR40253878/II_207_2023_Anlage_A5a.pdf`. Die im HTML stehende Novellierungsanweisung zum Gegenstand
Ethik ist bei diesen Anlagen zusätzlich übernommen (eigene Einträge, im Feld `quelle.anlage` vermerkt).
Dass spätere Novellen den Lehrstoff dieser PDF-Anlagen nicht geändert haben, ist mit Fundstellen in
[`PRUEFUNG.md`](PRUEFUNG.md) belegt.

Stammfassung BGBl. II Nr. 340/2015 (authentisch):
`https://ogd.ris.bka.gv.at/Dokumente/BgblAuth/BGBLA_2015_II_340/COO_2026_100_2_<Nummer>.pdf`
(A5 = 1154396, A8 = 1154399, D1 = 1154414).

### Landesrecht

Land- und forstwirtschaftliche Berufs- und Fachschulen sind Landessache. Erfasst aus „Landesrecht konsolidiert“
(RIS, Applikation LrKons), je Land die Lehrplanverordnung mit Gesetzesnummer: Burgenland 20001157, Kärnten
20000290, Niederösterreich 20001353, Oberösterreich 10000559, Salzburg 20000971, Steiermark 20000346 und 20000347,
Tirol 20000950, Vorarlberg 20001658–20001661. Wien: kein landesrechtlicher Lehrplan gefunden (siehe Lückenliste).
Fassung und Kundmachungsorgan je Anlage stehen in `PRUEFUNG.md` und in `quelle.fassung`.

Die Felder sind hier uneinheitlich, weil die Länder unterschiedlich gliedern: Wo der Lehrplan nach Klassen oder
Schulstufen teilt, sind `klasse` und `schulstufe` gesetzt; bei Berufsschulen meist nur `klasse` oder beides `null`;
bei Gliederung nach Semestern oder Ausbildungsschwerpunkten beide `null`, die Gliederung steht dann in `fach`,
`ausbildungsschwerpunkt` oder `hinweis`. `kategorie` ist nur gesetzt, wo der Lehrplan sie nennt.

Landeslehrpläne der Berufsschule (Aufteilung der Rahmenlehrpläne auf die Schulstufen durch die
Bildungsdirektion) werden nicht im RIS kundgemacht. Gefunden und erfasst ist nur der Landeslehrplan Burgenland
für den Lehrberuf Elektrotechnik: Verordnungsblatt der Bildungsdirektion für Burgenland, Jahrgang 2024, Stück 13,
Nr. 68 (amtliches PDF der Bildungsdirektion). Jedes Thema ist gegen den Text des PDF (`pdftotext -raw`) geprüft;
das Prüfskript `landesrecht_pruefen.py` deckt diese Datei nicht ab (Verfahren in `PRUEFUNG.md`).

### Sonderschule

Der neue Lehrplan (BGBl. II Nr. 280/2024) gilt schulstufenweise; für die übrigen Stufen gilt bis zu ihrem
Wechsel der alte Lehrplan (Anlagen C 1–C 4 des Volksschul-Lehrplans). Beide stehen in `sonderschule.json`:
Einträge des neuen Lehrplans tragen `in_kraft_ab` (Datum je Schulstufe) und nennen im `hinweis`, welche Stufen
2026/27 noch nicht gelten; Einträge des alten Lehrplans tragen `gilt_bis`. Für 2026/27 maßgeblich: neuer
Lehrplan für die 1., 2., 5. und 6. Schulstufe, alter Lehrplan für die übrigen Stufen. Die Vorschulstufe der alten
Anlagen ist mit Hinweis erfasst.

### Religion

Die Lehrpläne erlassen die Kirchen und Religionsgesellschaften; der Bund macht sie bekannt. Erfasst sind alle
im RIS am Stichtag geltenden Bekanntmachungen mit eigenem Lehrstoff. Gleichlautende Kundmachungen für
verschiedene Schularten stehen getrennt (Feld `gleichlautend_mit`). Einige Einträge tragen eine Sammel-Schulart
aus dem Titel der Bekanntmachung (etwa „Schulen der Sekundarstufe II“, „Berufsbildende mittlere und höhere
Schule“), nicht die einzelne Schulart.

### Bewegung und Sport

Für AHS-Oberstufe, BMS und BHS gilt eine eigene Verordnung mit drei-, vier- und fünfjähriger Form.
Die Einträge stehen in `bewegung_und_sport.json` und zusätzlich in den Schularten-Dateien
(`schulform`, `gilt_fuer`): AHS 5.–8. Klasse vierjährige Form; HTL, HAK, HLW und humanberufliche
höhere Lehranstalten fünfjährige Form; Fachschulen drei- bzw. vierjährige Form je nach Dauer.
Wo eine Anlage eigenen Lehrstoff festlegt (HTL 1.32, humanberuflich E3, einzelne Fachschulen),
steht dieser zusätzlich mit seiner eigenen Fundstelle. Ein- und zweijährige Schulformen erstellen laut
Verordnung einen schulautonomen Lehrplan nach dem Muster der dreijährigen Form.

### Berufsschule

Die Rahmenlehrpläne teilen den Lehrstoff nicht auf Schulstufen auf; das tut die Bildungsdirektion
(§ 3 Abs. 1). Diese Landeslehrpläne stehen nicht im Bundesrecht. Deshalb sind `schulstufe` und
`klasse` `null`, und jeder Eintrag trägt den Lehrberuf. Die allgemeinbildenden Gegenstände wurden
maschinell über alle Anlagen verglichen: Deutsch und Kommunikation ist in allen 210 Anlagen gleich,
Berufsbezogene Fremdsprache kommt in zwei Fassungen vor (168/42), Politische Bildung in fünf
(122/84/2/1/1). Sie stehen daher je Lehrberuf, nicht nur einmal.

Im Text nicht mehr vorhandene (außer Kraft getretene) Anlagen: 16, 27, 34, 62, 63, 74, 83, 89, 90,
91, 100, 118, 119, 123, 124, 135, 145, 169. Anlagen mit mehreren Stundentafeln (Lehrberufe mit Modulen
oder Schwerpunkten, etwa 6, 32, 33, 47, 56, 64, 73, 78, 88, 96, 162): Die Gegenstände sind je Anlage
einmal erfasst; die Schwerpunkt- bzw. Modulangabe steht im Feld `lehrberuf`.

## Lückenliste

Nicht erfasst, mit Grund und Fundort. „Nicht gefunden“ heißt: an den genannten Stellen gesucht und nicht
gefunden, nicht: gibt es nicht.

| Was | Fundstelle | Grund |
|---|---|---|
| Sonderformen der Mittelschule (Anlagen 2–8: Musik-, Sport-, Skimittelschule, Minderheitensprachen, bilingual) und der AHS (Anlagen A/e bis A/zbrgo, B Oberstufenrealgymnasium, B/m1, B/m2, B/sp, C Aufbaugymnasium, D Berufstätige) | 20007850, 10008568 | Noch nicht erfasst. Diese Anlagen enthalten nur ihre abweichenden Gegenstände (übrige „wie Anlage A“); die Oberstufe ist nach Semestern gegliedert, die Fachköpfe stehen anders als in der Regelform. Ein Probelauf mit dem vorhandenen Parser ergab Einträge ohne Stufe und falsche Fachnamen; deshalb nicht übernommen. Wo eine dieser Anlagen auf die Regelform verweist, gilt deren Lehrstoff in `ahs.json` bzw. `mittelschule.json`; der eigene Lehrstoff der Anlagen fehlt. |
| Landeslehrpläne der Berufsschule außer Burgenland (Elektrotechnik) | Verordnungsblätter der Bildungsdirektionen (Webseiten der Bildungsdirektionen), RIS Landesrecht | Kein amtlicher Volltext gefunden. Wien und Tirol machen Verordnungen über „zusätzliche Lehrplanbestimmungen“ je Lehrberuf im Verordnungsblatt kund (z. B. Wien Nr. 39–41/2026, Tirol Nr. 18/2024), dort stehen aber nur Titel bzw. Liste der Anlagen, nicht der Lehrplantext. In den geladenen Stücken von Niederösterreich, Salzburg, Vorarlberg und Kärnten keine solche Kundmachung (Kärnten gibt nur die Bundesnovelle wieder). Oberösterreich macht „durch Anschlag“ kund (kein Volltext); Steiermark nur nicht amtliche Volltexte auf den Seiten der Berufsschulen (nicht übernommen). |
| Land- und forstwirtschaftliche Berufsschulen Oberösterreich, Anlagen A1–A10 | LGBl. Nr. 92/1997 | Nur als Bild-PDF bzw. „zur Einsicht aufgelegt“, kein Volltext. |
| Land- und forstwirtschaftliche Schulen Wien | RIS Landesrecht Wien | Kein landesrechtlicher Lehrplan gefunden; nur Berufsausbildungsordnung (20000369) und Art.-15a-Vereinbarung (20000457). |
| Weitere Landesnormen ohne Lehrstoff | Burgenland 10000210, 10000211 (Errichtung), 10000524 (Schulversuch, nur Stundentafel); Niederösterreich 20000802, 20000803, 20001386 (Schulversuche); Steiermark 20000347 Anl. A1a (nur Stundentafel); Kärnten 20000290 Anl. C/1, C/2, D (Zeugnisformulare), 20000716 und Tirol 20000719 (Kurse, keine Schulen) | Kein Lehrstoff. Einzelheiten in `protokoll/log_land.txt`. |
| Religion: Lehrpläne ohne geltende Fassung im RIS | 10009606, 10009820, 10009765, 20007366, 10009530, 10009554, 20004593, 20001607, 10009681, 10009555, 20009141, 20004147, 10009787, 10009643, 10009657, 10009716 | Am Stichtag keine geltende Fassung in der RIS-Schnittstelle (abgefragt mit `Fassung.FassungVom=2026-12-08`). |
| Religion: evangelischer Lehrplan Hauptschule und AHS-Unterstufe 1993 | 10009874 (BGBl. Nr. 492/1993) | Im RIS ohne Außerkrafttretensdatum; für denselben Geltungsbereich sind die späteren Bekanntmachungen 20001986 und 20010867 erfasst, eine Aufhebung von 492/1993 nicht gefunden. Offen (`PRUEFUNG.md`). |
| Religion: Anlagen ohne eigenen Lehrstoff | 20003080 Anl. 7, 20007378 Anl. 1 und 8, 20009503 Wahlpflichtgegenstand und Anl. 2 | Nur Verweis, allgemeine Bestimmungen oder Zitatsammlung. |
| Religion: Lehrpläne, die nicht im RIS kundgemacht sind | Kirchen und Religionsgesellschaften | Außerhalb des RIS nicht gesucht (Auftrag: „soweit im RIS kundgemacht“). |
| Freigegenstände, unverbindliche Übungen und Förderunterricht der HLW und humanberuflichen Schulen | 20009369 | Kein eigener Lehrstoff: allgemeine Bildungs- und Lehraufgabe, Förderunterricht „wie im entsprechenden Pflichtgegenstand“. Ausnahmen mit Lehrstoff in den PDF-Anlagen sind erfasst. |
| Sonderschule Anlage C 5 (alt) | 10009275 | Kein eigener Lehrstoff, Verweis auf andere Lehrpläne. |
| Sonderschule, alter Lehrplan: Stufen, die schon außer Kraft sind | 10009275 Anlagen C 1–C 4 | Gilt 2026/27 nicht mehr (1., 2., 5. und 6. Schulstufe nach neuem Lehrplan). |
| Volksschule bilingual (Englisch als Unterrichtssprache), 4. Schulstufe | 10009275 | Erst ab 1.9.2027 (§ 5 Abs. 31). |
| Formeln und Tabellen im Lehrstoff | jeweilige Anlage | Hoch- und Tiefstellung nur vereinfacht, Tabellen nicht übernommen. |

Restbefunde des Stundentafel-Abgleichs (Einzelheiten in `protokoll/pruef_bhs.txt` und `protokoll/log_bhs.txt`):

- Technische Fachschulen: Anlage 1 enthält Lehrstoff für Geografie, Geschichte und Politische Bildung nur
  für die 1. und 2. Klasse, für Naturwissenschaftliche Grundlagen und Angewandte Informatik nur für die
  1. Klasse, obwohl einzelne Stundentafeln weitere Stunden ausweisen. Die Daten folgen dem Lehrstoff-Text.
  Weitere Meldungen „Stufen [4]“ bei dreijährigen Fachschulen sind die Summenspalte der Stundentafel.
- HTL 1.6 und 1.17 Laboratorium 3. Jahrgang, 1.13 Angewandte Informatik 3. Jahrgang: gemeinsame
  Gegenstände nach Anlage 1; deren Stufenzuordnung gilt.
- Humanberuflich A4 Ernährung (1. Klasse), A4 Betriebsorganisation (3. Klasse), E1 Reflexion und
  Dokumentation (2. Klasse): laut Stundentafel vorhanden, im Lehrstoff nicht als eigene Stufe gefunden;
  Ursache nicht geklärt.
- E2 4.2a Erweiterte Fachtheorie in der Pflege: nur Verweis auf schulautonome Lehrplanbestimmungen.
- B1/B3 Wahlpflichtbereich Spezialisierung: als Module erfasst. HAK-Seminare und Ausbildungsschwerpunkte
  ohne Jahrgangsangabe im Text.
- Abschnitte ohne eigene Stufengliederung (z. B. Betriebspraxis, Unternehmensführung,
  Vertiefung Allgemeinbildung in Fachschul-Anlagen, einzelne Ausbildungsschwerpunkte der HTL) sind
  meist Verweise oder Wiederholungen; einzeln in `protokoll/log_bhs.txt` mit Zeilennummer.
- Berufsschule: Schwerpunkt- und Modulzeilen ohne Lehrstoff in `protokoll/log_kb.txt`.

## Korrekturen gegenüber dem RIS-Text

- HLW A8 (Kommunikations- und Mediendesign): Im konsolidierten Text bricht Englisch nach dem
  I. Jahrgang ab; 2.3 und 3.1–3.4 fehlen. Aus der Stammfassung ergänzt (1154399).
- HLW A5: Abschnitte 5.3–6.2 doppelt, „7. Unternehmens- und Dienstleistungsmanagement“ fehlt;
  Doppelung entfernt, 7. aus der Stammfassung ergänzt (1154396). Alle späteren Novellen dieser Anlage
  ändern den Abschnitt nicht (Nachweis in `PRUEFUNG.md`); dasselbe gilt für A8 und D1.
- D1 (Kunst und Gestaltung): 2.2 und 2.3 doppelt, 3.1 Naturwissenschaften und 3.2 Angewandte
  Mathematik fehlen; ergänzt aus der Stammfassung (1154414).
- Technische Fachschule 1.4: doppelter Abschnitt Chemische Verfahrens- und Prozesstechnik entfernt.
- HTL Chemie (1.8): „III. Jahrgang“ mit 7. Semester als 4. Jahrgang eingeordnet; humanberuflich E3
  Angewandte Mathematik: „V. Jahrgang“ mit 1./2. Semester als 1. Jahrgang eingeordnet.
- Tippfehler der Quelle (etwa „Erährung und Diät“ in E1) bleiben stehen.
- Beim Auslesen verfälschte Themen (Seitenkopf-Reste, mit der folgenden Zwischenüberschrift verbundene
  Lehrstoffzeilen in PDF-Anlagen, RIS-Anmerkungen in Ethik-Einträgen, abweichende Schreibweise
  „Kompetenzmodul“) sind wortgetreu berichtigt: Regeln in `werkzeuge/themen_bereinigen.py`, jede
  Einzeländerung in `protokoll/themen_korrekturen.txt`.

## Unsicherheiten

- Maschinelle Extraktion: Die Zuordnung zu Gegenstand und Stufe folgt den Überschriften des RIS-Textes.
  Fehlende Stufen wurden gegen die Stundentafeln geprüft (BHS und Fachschulen); bei Volksschule,
  Mittelschule, AHS, Polytechnischer Schule und Berufsschule gibt es keinen solchen Abgleich.
- Themen sind gekürzt; Lehrstoff-Absätze über 150–170 Zeichen enden mit „…“.
- Ergänzungen aus der Stammfassung bilden den Stand 2015 ab; dass keine spätere Novelle diese Abschnitte
  geändert hat, ist geprüft (`PRUEFUNG.md`). Kommt eine neue Novelle dazu, meldet `ris_pruefen.py` die
  Anlage als „nicht belegt“.
- Berufsschule: Die Bildungsdirektion kann das Inkrafttreten um bis zu ein Jahr verschieben
  (§ 6 Abs. 1). Ob das für 2026/27 in einem Land geschehen ist, steht nicht im Bundesrecht und ist
  nicht geprüft.
- Sonderformen und Ergänzungen (Stand 08.12.2026) sind ebenfalls maschinell zugeordnet; ein
  Stundentafel-Abgleich wie bei den BHS-Regelformen fehlt dort. Abschnitte ohne eigene Stufengliederung stehen
  je Erzeuger in `protokoll/log_*.txt`.
- Landesrecht: Das RIS führt die Anlagen meist nur als PDF; die Zuordnung zu Klasse oder Semester ist je Land
  verschieden und nicht gegen Stundentafeln abgeglichen.
- Die konsolidierte Fassung im RIS ist laut eigenem Hinweis nicht authentisch; die oben genannten
  Fehler zeigen, dass sie lückenhaft sein kann. Weitere, nicht durch die Stundentafel auffällige
  Lücken sind möglich.
