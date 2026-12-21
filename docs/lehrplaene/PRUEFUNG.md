# Prüfung der Lehrplan-Daten gegen die Letztfassung im RIS

Dieser Bericht belegt, dass jeder Eintrag in `daten/*.json` und `daten/landesrecht/*.json` aus der Fassung einer
Lehrplan-Anlage stammt, die im Schuljahr 2026/27 gilt, und dass jedes Thema wortgetreu in dieser Fassung steht.
Erzeugt wird der Beleg von den Prüfskripten `werkzeuge/ris_pruefen.py` (Bundesrecht) und
`werkzeuge/landesrecht_pruefen.py` (Landesrecht); die Tabellen unten sind ihre wörtliche Ausgabe. Der
Landeslehrplan der Berufsschule Burgenland ist mit einem eigenen Verfahren geprüft (Abschnitt „Landesrecht“).

## Stand

- Prüfläufe: 08.12.2026, Bundesrecht 12:33 bis 12:38, Landesrecht 12:39 bis 12:40 (Systemzeit), ohne
  Zwischenspeicher, alle Daten frisch aus dem RIS geladen.
- Stichtag 08.12.2026, geprüft wird bis zum Ende des Schuljahrs (31.08.2027).
- Repository: Commit a23d140, Arbeitsbaum mit den hier beschriebenen, noch nicht committeten Änderungen in
  `docs/lehrplaene/`.

## Befehl und Ergebnis

```bash
cd docs/lehrplaene
python3 -I werkzeuge/ris_pruefen.py
python3 -I werkzeuge/landesrecht_pruefen.py --daten daten/landesrecht --protokoll protokoll/landesrecht_pruefung.txt
```

Ergebnis wörtlich (erste und letzte Zeile der Ausgabe, Rückgabewert):

```
Stichtag 2026-12-08 (Schuljahr bis 2027-08-31), Prüflauf 08.12.2026 12:33 bis 12:38
Anlagen: 438, Letztfassung belegt: 438, nicht belegt: 0. Einträge: 10620. Themen gefunden: 137549 von 137549.
exit 0

Stichtag 2026-12-08, Prüflauf 08.12.2026 12:39 bis 12:40
Dokumente: 72, belegt: 72, nicht belegt: 0. Einträge: 1952. Themen gefunden: 32046 von 32046.
exit 0
```

Die Protokolle stehen in `protokoll/ris_pruefung.txt` und `protokoll/landesrecht_pruefung.txt` (eine Zeile je Anlage
mit Kopf und Status). `ris_pruefung.txt` enthält keine Zeile „NICHT GEFUNDEN“ und zwei Zeilen „ÜBER
ZWISCHENÜBERSCHRIFT“ (siehe „Themen“ unten).

## Verfahren

1. **Fassungen aus der Schnittstelle.** Je Verordnung fragt das Skript die offene RIS-Schnittstelle ab
   (`https://data.bka.gv.at/ris/api/v2.6/Bundesrecht`, Applikation `BrKons`): einmal mit
   `Fassung.FassungVom=<Stichtag>` für die geltende Fassung, einmal ohne Datum für alle Fassungen einschließlich
   bereits kundgemachter künftiger.
2. **Zuordnung.** Jeder Eintrag wird über seine Anlagenbezeichnung genau einer RIS-Anlage zugeordnet (Regeln im
   Skript, Funktion `ris_anlage`). Das Skript prüft, dass die Bezeichnung auch im Text des RIS-Dokuments steht.
3. **Kopf.** Je Anlage lädt es das RIS-Dokument und liest den Kopf (Kurztitel, Kundmachungsorgan mit „zuletzt
   geändert durch“, Inkrafttretens- und Außerkrafttretensdatum). Der Kopf muss mit der Schnittstelle übereinstimmen.
4. **Spätere Fassungen.** Jede Fassung, die nach dem Stichtag in Kraft tritt, wird gemeldet. Tritt sie noch im
   Schuljahr in Kraft, gilt die Anlage als nicht belegt. Einzige spätere Fassung: AHS Anl. 1, BGBl. II Nr. 323/2026
   ab 01.09.2027, also erst nach dem Schuljahr.
5. **PDF- und Stammfassungs-Anlagen.** Wo der Lehrstoff im RIS nur als PDF-Anlage einer Novelle oder nur in der
   authentischen Stammfassung steht, vergleicht das Skript die ganze Fassungskette der Anlage mit der Tabelle
   `NACHWEIS` im Skript. Dort ist jede spätere Novelle mit Fundstelle und Inhalt eingetragen; keine ändert den
   übernommenen Lehrstoff:
   - HAK A1.2 bis A1.5 (PDF aus BGBl. II Nr. 191/2020): danach 393/2020 (Art. 1 Z 29–32, nur neue
     Anlagenbezeichnung) und 250/2021 (Art. 3 Z 10–25, nur Religion/Ethik).
   - Humanberufliche Schulen A10a und C4a (PDF aus 51/2021): danach 207/2023 (Art. 1 Z 7–9 bzw. 11–13, nur Ethik).
   - Humanberufliche Schulen A5a und A1a: Das PDF ist selbst die Fassung 207/2023.
   - Humanberufliche Schulen A5, A8 und D1 (Abschnitte aus der Stammfassung 340/2015): danach 235/2019 (Art. 4,
     nur Stundentafel, Deutschförderklasse, bei A5 Dauer des Pflichtpraktikums), 395/2019 (Art. 7, nur
     Religionslehrpläne) und 250/2021 (Art. 4, nur Ethik).
   Kommt eine neue Novelle in die Kette, meldet das Skript die Anlage als nicht belegt, bis die Novelle gelesen und
   in `NACHWEIS` eingetragen ist.
6. **Fassungsangabe.** `quelle.bgbl` und `quelle.fassung` jedes Eintrags müssen der Sollform aus dem RIS-Kopf
   entsprechen. Gesetzt werden sie mit `python3 -I werkzeuge/ris_pruefen.py --quelle-setzen`.
7. **Statischer Verweis (Fachschule für Flugtechnik).** Anlage 1.9 von BGBl. II Nr. 240/2016 verweist auf die
   Anlagen 1 und 1.1.8 von BGBl. II Nr. 205/2007 in der Fassung BGBl. II Nr. 170/2011 und der Bekanntmachung
   BGBl. II Nr. 284/2014. Das Skript prüft die Fassungskette von Anl. 1/9 (Tabelle `NACHWEIS`: 250/2021 lässt den
   Verweis unverändert), dass die Dokumente NOR40090648 (Anl. 1/1.8) und NOR40165909 (Anl. 1) die verwiesene Fassung
   sind (im RIS 2007 bzw. 2014 bis 31.08.2019, danach nur noch über den Verweis wirksam), und sucht die Themen in
   diesen Dokumenten.
8. **Neue PDF-Anlagen.** HAK 2/01b (Handelsschule für Berufstätige, BGBl. II Nr. 1/2022) und humanberuflich B4a
   (BGBl. II Nr. 207/2023): Das PDF ist die einzige Fassung der Anlage; das Skript prüft, dass die Fassungskette
   keine spätere Novelle enthält.
9. **Sonderschule mit zwei Lehrplänen.** Neuer Lehrplan 20012709 (BGBl. II Nr. 280/2024) wie jede andere Anlage.
   Die alten Anlagen C 1–C 4 (10009275, RIS Anl. 3/1–3/4) sind am Stichtag in Kraft und treten nach Art. 1 § 5
   Abs. 32 schulstufenweise bis 31.08.2029 außer Kraft; das Skript ordnet „Anlage C N“ der RIS-Anlage 3/N zu.
   Dass nur noch geltende Stufen erfasst sind, legt der Erzeuger fest (Felder `in_kraft_ab`, `gilt_bis`).
10. **Religion.** Jede Bekanntmachung hat eine eigene Gesetzesnummer (Liste `RELIGION` im Skript) und wird wie
   eine Anlage geprüft; bei Bekanntmachungen ohne Anlagennummer (20006276) gilt das Dokument selbst. Dass keine im
   RIS geltende Religions-Bekanntmachung fehlt, wurde am 08.12.2026 gesondert geprüft: Titelsuche
   „Religionsunterricht“, „Religion“ in der Schnittstelle (`BrKons`), jede der 16 nicht erfassten Religions-Gesetzesnummern
   mit `Fassung.FassungVom=2026-12-08` abgefragt; keine hat eine geltende Fassung (Gegenprobe mit einer erfassten
   Nummer: Treffer). Ausnahme 10009874, siehe „Offen“.
11. **Themen.** Jedes Thema muss im Text der Anlage stehen. Verglichen wird ohne Leerraum, Anführungszeichen,
   weiche Trennzeichen und Groß-/Kleinschreibung; Fußnoten-Hochstellungen werden in beiden Lesarten geprüft
   (weggelassen und mitgelesen), Formelbilder ausgeblendet, Silbentrennung am Zeilenende getilgt. Ein Thema der Form
   „A: B“ oder „A – B“ gilt, wenn jeder Teil steht. Bei Einträgen mit Verweis-Hinweis („wie im“, „verwiesen“) wird
   auch in den übrigen Anlagen derselben Verordnung gesucht. Im PDF-Text entfernt das Skript Seitenkopf und
   Seitenfuß und markiert Zwischenüberschriften; ein Thema, das über eine solche Grenze hinweg zusammengesetzt ist,
   wird im Protokoll gemeldet.

## Korrekturen

### Fassungsangaben

Alle 6401 Einträge haben `quelle.bgbl`, `quelle.fassung` und `quelle.abgerufen` neu aus dem RIS-Kopf ihrer Anlage
bekommen. Inhaltlich falsch war vorher die Novelle „zuletzt geändert durch“ in diesen Fällen (alt → neu, Anzahl
Einträge):

| Schulart | alt | neu laut RIS | Einträge |
| --- | --- | --- | --- |
| Volksschule | BGBl. II Nr. 280/2024 | BGBl. II Nr. 178/2025 | 39 |
| AHS | BGBl. II Nr. 323/2026 (gilt erst ab 01.09.2027) | BGBl. II Nr. 204/2024, in Kraft 01.09.2026 bis 31.08.2027; Hinweis auf 323/2026 ab 01.09.2027 | 137 |
| Berufsschule (Anl. 35 und 76) | BGBl. II Nr. 296/2023 | BGBl. II Nr. 349/2020 | 18 |
| HTL | BGBl. II Nr. 2/2023 | 250/2021 (818), 383/2021 (723), 250/2020 (30, Anl. 1/21) | 1571 |
| HAK | BGBl. II Nr. 1/2022 | BGBl. II Nr. 250/2021 | 529 |
| Humanberufliche Schulen (Datei `humanberufliche_hoehere_lehranstalten.json`) | 207/2023 bzw. 340/2015 | 250/2021 (418), 150/2023 (91) | 509 |
| HLW (Datei `hlw.json`) | 207/2023 bzw. 340/2015 | 250/2021 | 359 |
| Technische Fachschulen | 2/2023, 207/2023 bzw. 1/2022 | 250/2021 (912), 383/2021 (104), 150/2023 (42) | 1058 |

Unverändert richtig waren Mittelschule und Polytechnische Schule (178/2025), die übrigen Berufsschul-Anlagen
(296/2023), Bewegung und Sport (217/2016) sowie die Einträge, deren Anlage tatsächlich auf 2/2023 oder 207/2023
steht. Neu ist in jeder Fassungsangabe das Inkrafttreten der Fassung, bei PDF- und Stammfassungs-Anlagen zusätzlich
der Hinweis, woher der Text stammt und dass die späteren Novellen geprüft sind.

### Themen

Bereinigt mit `python3 -I werkzeuge/themen_bereinigen.py`. Jede Einzeländerung steht mit altem und neuem Wortlaut in
`protokoll/themen_korrekturen.txt`. Anzahl je Regel:

| Regel | Änderungen |
| --- | --- |
| PDF: Lehrstoffzeile und Zwischenüberschrift getrennt (PDF-Anlagen neu ausgelesen) | 509 |
| PDF: Seitenkopf-Rest entfernt („II - Ausgegeben am … N von M“, „ … BGBl“, Thema „BGBl“) | 77 |
| PDF: Seitenkopf-Rest entfernt und getrennt | 2 |
| Ethik: angehängte RIS-Anmerkung entfernt (Themen ab „Anlagen“) | 33 |
| Ethik: schließende Klammer der Anmerkung entfernt | 6 |
| Bewegung und Sport: „N. Semester (Kompetenzmodul N)“ → „N. Semester – Kompetenzmodul N“ | 56 |
| beim Satzende getrennter Verweis „Siehe die Verordnung BGBl. Nr. 37/1989 …“ wieder verbunden | 2 |
| Dublette im selben Eintrag entfernt (entstand meist durch das Trennen) | 111 |
| nicht zerlegbar, unverändert | 0 |

Die Themenzahl stieg dadurch von 92377 auf 92724, weil verbundene Themen in zwei geteilt wurden. Kein Thema wurde
inhaltlich verändert oder erfunden; jedes neue Stück steht wortgleich im PDF.

### Ergänzung 08.12.2026

Die neuen Dateien bekamen ihre Fassungsangaben ausschließlich über `--quelle-setzen`. In den bisherigen Dateien
änderte der Lauf nur `quelle.abgerufen` (05.12. → 08.12.2026); Kopf und Fassung blieben gleich.

Themen der neuen Dateien bereinigt mit
`python3 -I werkzeuge/themen_bereinigen.py --protokoll protokoll/themen_korrekturen_ergaenzung.txt`
(betrifft nur die PDF-Anlagen 2/01b und B4a in `sonderformen.json`; die übrigen Dateien blieben unverändert):

| Regel | Änderungen |
| --- | --- |
| PDF: Seitenkopf-Rest entfernt | 22 |
| nicht zerlegbar bzw. Hervorhebung im Fließtext, unverändert (Liste „OFFEN“ im Protokoll) | 301 |

Neu in `themen_bereinigen.py`: Ein Thema wird nicht mehr an einer markierten „Zwischenüberschrift“ geteilt, wenn
dabei ein Stück klein beginnt oder ein einzelnes Wort nach einem klein endenden Stück übrig bliebe. Im PDF 2/01b und
B4a sind einzelne Wörter im Fließtext hervorgehoben; die alte Regel hätte daraus Schnipsel wie „sowie“, „in“,
„Themen“ gemacht (5 Fälle). Gegen alle 511 Trennungen vom 05.12. geprüft: Die neue Bedingung trifft keine davon.
Die zwei Themen aus B4a, die über eine solche Hervorhebung reichen, meldet `ris_pruefen.py` als „ÜBER
ZWISCHENÜBERSCHRIFT“; sie stehen wortgleich im PDF.

Die 301 unveränderten Themen (OFFEN im Protokoll) sind keine Fehler: Sie stehen im PDF, aber nicht zusammenhängend
ohne Hervorhebungsgrenze; `ris_pruefen.py` findet sie alle (Ergebnis oben).

## Landesrecht

### Verfahren

`werkzeuge/landesrecht_pruefen.py`, je RIS-Dokument (Gesetzesnummer und Dokumentnummer im Feld `quelle`):

1. Schnittstelle `https://data.bka.gv.at/ris/api/v2.6/Landesrecht`, Applikation `LrKons`: alle Dokumente der Norm
   in der am Stichtag geltenden Fassung, gefiltert nach Bundesland (die Gesetzesnummern sind nur je Land eindeutig).
   Das Dokument muss darunter sein.
2. Kopf des RIS-Dokuments lesen (Kundmachungsorgan „zuletzt geändert durch“, Inkrafttreten, Außerkrafttreten);
   Kopf und Schnittstelle müssen übereinstimmen, in Kraft am Stichtag.
3. Alle Fassungen der Norm abfragen: Eine bereits kundgemachte spätere Fassung derselben Anlage ist ein Befund.
4. `--quelle-setzen` schreibt `quelle.bgbl` und `quelle.fassung` aus dem Kopf; ohne die Option müssen beide gleich sein.
5. Jedes Thema muss im Text stehen, aus dem es stammt (PDF-Anlage über `pdftotext -raw` und `-layout`, sonst HTML
   des Dokuments); Vergleich ohne Leerraum und Groß-/Kleinschreibung, Trennungen am Zeilenende zusammengezogen.

Rückgabewert 0 nur, wenn alle Dokumente belegt sind.

### Landeslehrplan Berufsschule Burgenland

`daten/landesrecht/berufsschule_landeslehrplaene.json` stammt aus dem Verordnungsblatt der Bildungsdirektion für
Burgenland, Jahrgang 2024, Stück 13, Nr. 68 (amtliches PDF der Bildungsdirektion, URL in `quelle.url`), nicht aus dem
RIS; `landesrecht_pruefen.py` deckt die Datei nicht ab. Geprüft am 08.12.2026: `pdftotext -raw` des PDF, Vergleich
ohne Leerraum und Groß-/Kleinschreibung, Trennungen am Zeilenende zusammengezogen, bei „…“ der Teil davor. Ergebnis:
34 Einträge, 251 von 251 Themen gefunden. Ob eine spätere Kundmachung besteht: Alle von der Seite der
Bildungsdirektion geladenen Stücke des Verordnungsblatts (2024: 27, 2025: 23, 2026: 19) mit `pdftotext` nach
„Lehrplan“ durchsucht; Treffer nur in Stück 13/2024. Ob die Seite alle Stücke führt, ist nicht geprüft.

### Tabelle Landesrecht

| Bundesland | Gesetzesnr. | Dokument | Kundmachung (RIS-Kopf) | Geltung | Einträge | Themen gefunden | Ergebnis |
|---|---|---|---|---|---|---|---|
| Burgenland | 20001157 | LBG40024101 Anl. 1 | LGBl.Nr. 76/2017 zuletzt geändert durch LGBl.Nr. 76/2021 | seit 24.11.2021 | 16 | 619/619 | belegt |
| Burgenland | 20001157 | LBG40019725 Anl. 2 | LGBl.Nr. 76/2017 | seit 04.09.2017 | 19 | 157/157 | belegt |
| Burgenland | 20001157 | LBG40019726 Anl. 3 | LGBl.Nr. 76/2017 | seit 04.09.2017 | 19 | 186/186 | belegt |
| Burgenland | 20001157 | LBG40024102 Anl. 4 | LGBl.Nr. 76/2017 zuletzt geändert durch LGBl.Nr. 76/2021 | seit 24.11.2021 | 18 | 567/567 | belegt |
| Burgenland | 20001157 | LBG40024103 Anl. 5 | LGBl.Nr. 76/2017 zuletzt geändert durch LGBl.Nr. 76/2021 | seit 24.11.2021 | 17 | 596/596 | belegt |
| Kärnten | 20000290 | LKT40018353 Anl. 1 | LGBl.Nr. 56/2016 zuletzt geändert durch LGBl.Nr. 70/2023 | seit 01.09.2023 | 246 | 2164/2164 | belegt |
| Salzburg | 20000971 | LSB40017518 Anl. 1 | LGBl Nr 73/2015 | seit 14.09.2015 | 14 | 221/221 | belegt |
| Salzburg | 20000971 | LSB40017521 Anl. 2 | LGBl Nr 73/2015 | seit 14.09.2015 | 25 | 1033/1033 | belegt |
| Salzburg | 20000971 | LSB40017520 Anl. 3 | LGBl Nr 73/2015 | seit 13.09.2015 | 20 | 926/926 | belegt |
| Salzburg | 20000971 | LSB40017522 Anl. 4 | LGBl Nr 73/2015 | seit 14.09.2015 | 24 | 930/930 | belegt |
| Tirol | 20000950 | LTI40049337 Anl. 1-1 | VBl. Tirol Nr. 72/2023 | seit 01.09.2023 | 45 | 576/576 | belegt |
| Tirol | 20000950 | LTI40049338 Anl. 1-2 | VBl. Tirol Nr. 72/2023 | seit 01.09.2023 | 43 | 548/548 | belegt |
| Tirol | 20000950 | LTI40049340 Anl. 2-1 | VBl. Tirol Nr. 72/2023 | seit 01.09.2023 | 49 | 943/943 | belegt |
| Tirol | 20000950 | LTI40049341 Anl. 2-2 | VBl. Tirol Nr. 72/2023 | seit 01.09.2023 | 46 | 706/706 | belegt |
| Tirol | 20000950 | LTI40049342 Anl. 2-3 | VBl. Tirol Nr. 72/2023 | seit 01.09.2023 | 48 | 809/809 | belegt |
| Tirol | 20000950 | LTI40050981 Anl. 2-4 | VBl. Tirol Nr. 72/2023 zuletzt geändert durch VBl. Tirol Nr. 69/2024 | seit 01.09.2024 | 14 | 201/201 | belegt |
| Steiermark | 20000347 | LST40033252 Anl. 4/A4 | LGBl. Nr. 64/2010 zuletzt geändert durch LGBl. Nr. 117/2024 | seit 15.11.2024 | 41 | 1172/1172 | belegt |
| Steiermark | 20000347 | LST40032842 Anl. 15/B11 | LGBl. Nr. 64/2010 zuletzt geändert durch LGBl. Nr. 72/2024 | seit 01.09.2024 | 63 | 1553/1553 | belegt |
| Oberösterreich | 10000559 | LOO40019184 Anl. 2 | LGBl.Nr. 92/1997 | seit 14.09.2018 | 59 | 1805/1805 | belegt |
| Vorarlberg | 20001658 | LVB40044022 Anl. 1 | BDVBl. Nr. 5/2021 zuletzt geändert durch BDVBl. Nr. 8/2024 | seit 01.05.2024 | 99 | 1189/1189 | belegt |
| Vorarlberg | 20001659 | LVB40044023 Anl. 1 | BDVBl. Nr. 5/2021 zuletzt geändert durch BDVBl. Nr. 8/2024 | seit 01.05.2024 | 38 | 316/316 | belegt |
| Vorarlberg | 20001660 | LVB40044026 Anl. 1 | BDVBl. Nr. 5/2021 zuletzt geändert durch BDVBl. Nr. 8/2024 | seit 01.05.2024 | 89 | 849/849 | belegt |
| Vorarlberg | 20001661 | LVB40044028 Anl. 1 | BDVBl. Nr. 5/2021 zuletzt geändert durch BDVBl. Nr. 8/2024 | seit 01.05.2024 | 30 | 266/266 | belegt |
| Niederösterreich | 20001353 | LNO40062904 Anl. 1 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 16 | 298/298 | belegt |
| Niederösterreich | 20001353 | LNO40062905 Anl. 2 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 17 | 255/255 | belegt |
| Niederösterreich | 20001353 | LNO40062906 Anl. 3 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 14 | 198/198 | belegt |
| Niederösterreich | 20001353 | LNO40062907 Anl. 4 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 16 | 220/220 | belegt |
| Niederösterreich | 20001353 | LNO40062908 Anl. 5 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 20 | 273/273 | belegt |
| Niederösterreich | 20001353 | LNO40062909 Anl. 6 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 16 | 280/280 | belegt |
| Niederösterreich | 20001353 | LNO40062910 Anl. 7 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 16 | 208/208 | belegt |
| Niederösterreich | 20001353 | LNO40062911 Anl. 8 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 16 | 220/220 | belegt |
| Niederösterreich | 20001353 | LNO40062912 Anl. 9 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 17 | 278/278 | belegt |
| Niederösterreich | 20001353 | LNO40062913 Anl. 10 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 19 | 289/289 | belegt |
| Niederösterreich | 20001353 | LNO40062914 Anl. 11 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 11 | 240/240 | belegt |
| Niederösterreich | 20001353 | LNO40062915 Anl. 12 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 12 | 204/204 | belegt |
| Niederösterreich | 20001353 | LNO40062916 Anl. 13 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 10 | 148/148 | belegt |
| Niederösterreich | 20001353 | LNO40062917 Anl. 14 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 9 | 135/135 | belegt |
| Niederösterreich | 20001353 | LNO40062918 Anl. 15 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 10 | 131/131 | belegt |
| Niederösterreich | 20001353 | LNO40062919 Anl. 16 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 16 | 223/223 | belegt |
| Niederösterreich | 20001353 | LNO40062920 Anl. 17 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 12 | 289/289 | belegt |
| Niederösterreich | 20001353 | LNO40062921 Anl. 18 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 13 | 158/158 | belegt |
| Niederösterreich | 20001353 | LNO40062922 Anl. 19 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 12 | 172/172 | belegt |
| Niederösterreich | 20001353 | LNO40062923 Anl. 20 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 11 | 212/212 | belegt |
| Niederösterreich | 20001353 | LNO40062924 Anl. 21 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 12 | 216/216 | belegt |
| Niederösterreich | 20001353 | LNO40062925 Anl. 22 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 11 | 137/137 | belegt |
| Niederösterreich | 20001353 | LNO40062926 Anl. 23 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 18 | 376/376 | belegt |
| Niederösterreich | 20001353 | LNO40062927 Anl. 24 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 21 | 499/499 | belegt |
| Niederösterreich | 20001353 | LNO40062928 Anl. 25 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 25 | 397/397 | belegt |
| Niederösterreich | 20001353 | LNO40062929 Anl. 26 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 27 | 554/554 | belegt |
| Niederösterreich | 20001353 | LNO40062930 Anl. 27 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 19 | 357/357 | belegt |
| Niederösterreich | 20001353 | LNO40062931 Anl. 28 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 24 | 493/493 | belegt |
| Niederösterreich | 20001353 | LNO40062932 Anl. 29 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 26 | 464/464 | belegt |
| Niederösterreich | 20001353 | LNO40062933 Anl. 30 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 26 | 387/387 | belegt |
| Niederösterreich | 20001353 | LNO40062934 Anl. 31 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 35 | 494/494 | belegt |
| Niederösterreich | 20001353 | LNO40062935 Anl. 32 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 30 | 582/582 | belegt |
| Niederösterreich | 20001353 | LNO40062936 Anl. 33 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 28 | 424/424 | belegt |
| Niederösterreich | 20001353 | LNO40062937 Anl. 34 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 17 | 403/403 | belegt |
| Niederösterreich | 20001353 | LNO40062938 Anl. 35 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 20 | 481/481 | belegt |
| Niederösterreich | 20001353 | LNO40062939 Anl. 36 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 26 | 514/514 | belegt |
| Niederösterreich | 20001353 | LNO40062940 Anl. 37 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 13 | 195/195 | belegt |
| Niederösterreich | 20001353 | LNO40062941 Anl. 38 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 9 | 121/121 | belegt |
| Niederösterreich | 20001353 | LNO40062942 Anl. 39 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 9 | 146/146 | belegt |
| Niederösterreich | 20001353 | LNO40062943 Anl. 40 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 8 | 135/135 | belegt |
| Niederösterreich | 20001353 | LNO40062944 Anl. 41 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 8 | 109/109 | belegt |
| Niederösterreich | 20001353 | LNO40062945 Anl. 42 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 6 | 161/161 | belegt |
| Niederösterreich | 20001353 | LNO40062946 Anl. 43 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 15 | 216/216 | belegt |
| Niederösterreich | 20001353 | LNO40062947 Anl. 44 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 9 | 211/211 | belegt |
| Niederösterreich | 20001353 | LNO40062948 Anl. 45 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 7 | 188/188 | belegt |
| Niederösterreich | 20001353 | LNO40062949 Anl. 46 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 6 | 137/137 | belegt |
| Niederösterreich | 20001353 | LNO40062950 Anl. 47 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 12 | 197/197 | belegt |
| Niederösterreich | 20001353 | LNO40062951 Anl. 48 | LGBl. Nr. 53/2022 | seit 26.08.2022 | 7 | 217/217 | belegt |
| Steiermark | 20000346 | LST40007079 Anl. 1 | LGBl. Nr. 23/1999 zuletzt geändert durch LGBl. Nr. 79/2013 | seit 01.09.2013 | 113 | 472/472 | belegt |

## Offen

- **HTL Anl. 1/21:** Der RIS-Kopf nennt „BGBl. II Nr. 250/2020“ als letzte Änderung, in Kraft seit 01.09.2021.
  Wahrscheinlich ein Tippfehler im RIS für 250/2021. Die Daten übernehmen den RIS-Wortlaut. Prüfen lässt sich das
  nur beim RIS selbst; für den Inhalt der Anlage spielt es keine Rolle, weil der Text aus dem geltenden RIS-Dokument
  stammt.
- **Religion, 10009874** (evangelisch, Hauptschule und AHS-Unterstufe, BGBl. Nr. 492/1993): im RIS ohne
  Außerkrafttretensdatum, für denselben Geltungsbereich gibt es die späteren Bekanntmachungen BGBl. II Nr. 201/2002
  (20001986) und BGBl. II Nr. 395/2019 Anlage 2 (20010867), die erfasst sind; eine ausdrückliche Aufhebung von
  492/1993 ist nicht gefunden. Nicht erfasst. Entscheidungsfrage im Bericht an den Auftraggeber.
- **Sonderformen MS und AHS:** nicht erfasst (Lückenliste in `README.md`).
- **Berufsschule, Verschiebung durch die Bildungsdirektion:** Nach § 6 Abs. 1 der Verordnung kann die
  Bildungsdirektion das Inkrafttreten um bis zu ein Jahr verschieben. Ob das für 2026/27 in einem Land geschehen ist,
  steht nicht im Bundesrecht und ist mit dieser Prüfung nicht prüfbar.

## Tabelle je Anlage (Bundesrecht)

„in Kraft“ nennt den Geltungsbeginn der geprüften Fassung, bei befristeten Fassungen den Zeitraum und die
Folgefassung. „Abruf“ ist die Zeit, zu der das RIS-Dokument im Schlusslauf geladen wurde.

| Schulart | Anlage | Gesetzesnr. | RIS-Dokument | zuletzt geändert durch (RIS) | in Kraft | Abruf | Einträge | Themen gefunden | Status |
|---|---|---|---|---|---|---|---|---|---|
| AHS | Anlage A | 10008568 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40264238/NOR40264238.html) | BGBl. II Nr. 204/2024 | 01.09.2026–31.08.2027; ab 01.09.2027: BGBl. II Nr. 323/2026 | 08.12.2026 12:34 | 163 | 3733/3733 | Letztfassung belegt |
| Bewegung und Sport | Anlage | 10009684 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40186436/NOR40186436.html) | BGBl. II Nr. 217/2016 | seit 01.09.2016 | 08.12.2026 12:34 | 43 | 1062/1062 | Letztfassung belegt |
| Bildungsanstalten für Elementar- und Sozialpädagogik | Anlage 1 | 20009623 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40252443/NOR40252443.html) | BGBl. II Nr. 121/2023 | seit 01.09.2023 | 08.12.2026 12:34 | 119 | 1639/1639 | Letztfassung belegt |
| Bildungsanstalten für Elementar- und Sozialpädagogik | Anlage 2 | 20009623 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234933/NOR40234933.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:34 | 103 | 1420/1420 | Letztfassung belegt |
| Kollegs der Bildungsanstalten | Anlage 1 | 20009975 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40252445/NOR40252445.html) | BGBl. II Nr. 121/2023 | seit 01.09.2023 | 08.12.2026 12:34 | 81 | 751/751 | Letztfassung belegt |
| Kollegs der Bildungsanstalten | Anlage 2 | 20009975 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40252446/NOR40252446.html) | BGBl. II Nr. 121/2023 | seit 01.09.2023 | 08.12.2026 12:34 | 97 | 867/867 | Letztfassung belegt |
| Kollegs der Bildungsanstalten | Anlage 3 | 20009975 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234957/NOR40234957.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:34 | 65 | 497/497 | Letztfassung belegt |
| Aufbaulehrgang BAfEP | Anlage | 20012287 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253443/NOR40253443.html) | BGBl. II Nr. 183/2023 | seit 01.09.2023 | 08.12.2026 12:34 | 120 | 1204/1204 | Letztfassung belegt |
| Lehrgang BAfEP für Absolventen der BASOP | Anlage | 20012333 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40255165/NOR40255165.html) | BGBl. II Nr. 240/2023 | seit 01.09.2023 | 08.12.2026 12:34 | 20 | 247/247 | Letztfassung belegt |
| Lehrgang für Inklusive Elementarpädagogik | Anlage | 20000090 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40192080/NOR40192080.html) | BGBl. II Nr. 90/2017 | seit 01.04.2017 | 08.12.2026 12:34 | 26 | 344/344 | Letztfassung belegt |
| Lehrgang für Früherziehung | Anlage | 20011657 | [Art. 1 Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40246674/NOR40246674.html) | BGBl. II Nr. 299/2022 | seit 01.09.2022 | 08.12.2026 12:34 | 10 | 85/85 | Letztfassung belegt |
| Lehrgang für Inklusive Sozialpädagogik | Anlage III | 10008880 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40186226/NOR40186226.html) | BGBl. II Nr. 204/2016 | seit 01.09.2016 | 08.12.2026 12:34 | 52 | 385/385 | Letztfassung belegt |
| Berufsschule | Anlage 1 | 20009625 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256038/NOR40256038.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 200/200 | Letztfassung belegt |
| Berufsschule | Anlage 2 | 20009625 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256039/NOR40256039.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 235/235 | Letztfassung belegt |
| Berufsschule | Anlage 3 | 20009625 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256040/NOR40256040.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 182/182 | Letztfassung belegt |
| Berufsschule | Anlage 4 | 20009625 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256041/NOR40256041.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 175/175 | Letztfassung belegt |
| Berufsschule | Anlage 5 | 20009625 | [Anl. 5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256042/NOR40256042.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 172/172 | Letztfassung belegt |
| Berufsschule | Anlage 6 | 20009625 | [Anl. 6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256044/NOR40256044.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 236/236 | Letztfassung belegt |
| Berufsschule | Anlage 7 | 20009625 | [Anl. 7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256045/NOR40256045.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 160/160 | Letztfassung belegt |
| Berufsschule | Anlage 8 | 20009625 | [Anl. 8](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256046/NOR40256046.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 220/220 | Letztfassung belegt |
| Berufsschule | Anlage 9 | 20009625 | [Anl. 9](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256047/NOR40256047.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 182/182 | Letztfassung belegt |
| Berufsschule | Anlage 10 | 20009625 | [Anl. 10](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256048/NOR40256048.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 217/217 | Letztfassung belegt |
| Berufsschule | Anlage 11 | 20009625 | [Anl. 11](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256049/NOR40256049.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 175/175 | Letztfassung belegt |
| Berufsschule | Anlage 12 | 20009625 | [Anl. 12](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256050/NOR40256050.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 198/198 | Letztfassung belegt |
| Berufsschule | Anlage 13 | 20009625 | [Anl. 13](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256051/NOR40256051.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 185/185 | Letztfassung belegt |
| Berufsschule | Anlage 14 | 20009625 | [Anl. 14](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256052/NOR40256052.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 216/216 | Letztfassung belegt |
| Berufsschule | Anlage 15 | 20009625 | [Anl. 15](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256053/NOR40256053.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 175/175 | Letztfassung belegt |
| Berufsschule | Anlage 17 | 20009625 | [Anl. 17](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256054/NOR40256054.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 178/178 | Letztfassung belegt |
| Berufsschule | Anlage 18 | 20009625 | [Anl. 18](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256055/NOR40256055.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 206/206 | Letztfassung belegt |
| Berufsschule | Anlage 19 | 20009625 | [Anl. 19](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256056/NOR40256056.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 219/219 | Letztfassung belegt |
| Berufsschule | Anlage 20 | 20009625 | [Anl. 20](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256057/NOR40256057.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 220/220 | Letztfassung belegt |
| Berufsschule | Anlage 21 | 20009625 | [Anl. 21](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256060/NOR40256060.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 224/224 | Letztfassung belegt |
| Berufsschule | Anlage 22 | 20009625 | [Anl. 22](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256061/NOR40256061.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 183/183 | Letztfassung belegt |
| Berufsschule | Anlage 23 | 20009625 | [Anl. 23](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256062/NOR40256062.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 172/172 | Letztfassung belegt |
| Berufsschule | Anlage 24 | 20009625 | [Anl. 24](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256063/NOR40256063.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 197/197 | Letztfassung belegt |
| Berufsschule | Anlage 25 | 20009625 | [Anl. 25](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256064/NOR40256064.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 177/177 | Letztfassung belegt |
| Berufsschule | Anlage 26 | 20009625 | [Anl. 26](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256065/NOR40256065.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 176/176 | Letztfassung belegt |
| Berufsschule | Anlage 28 | 20009625 | [Anl. 28](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256066/NOR40256066.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 247/247 | Letztfassung belegt |
| Berufsschule | Anlage 29 | 20009625 | [Anl. 29](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256067/NOR40256067.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 232/232 | Letztfassung belegt |
| Berufsschule | Anlage 30 | 20009625 | [Anl. 30](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256068/NOR40256068.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 214/214 | Letztfassung belegt |
| Berufsschule | Anlage 31 | 20009625 | [Anl. 31](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256069/NOR40256069.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 178/178 | Letztfassung belegt |
| Berufsschule | Anlage 32 | 20009625 | [Anl. 32](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256070/NOR40256070.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 334/334 | Letztfassung belegt |
| Berufsschule | Anlage 33 | 20009625 | [Anl. 33](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256071/NOR40256071.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 263/263 | Letztfassung belegt |
| Berufsschule | Anlage 35 | 20009625 | [Anl. 35](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40225811/NOR40225811.html) | BGBl. II Nr. 349/2020 | seit 01.09.2020 | 08.12.2026 12:34 | 9 | 233/233 | Letztfassung belegt |
| Berufsschule | Anlage 36 | 20009625 | [Anl. 36](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256072/NOR40256072.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 174/174 | Letztfassung belegt |
| Berufsschule | Anlage 37 | 20009625 | [Anl. 37](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256073/NOR40256073.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 186/186 | Letztfassung belegt |
| Berufsschule | Anlage 38 | 20009625 | [Anl. 38](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256074/NOR40256074.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 194/194 | Letztfassung belegt |
| Berufsschule | Anlage 39 | 20009625 | [Anl. 39](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256075/NOR40256075.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 179/179 | Letztfassung belegt |
| Berufsschule | Anlage 40 | 20009625 | [Anl. 40](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256076/NOR40256076.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 178/178 | Letztfassung belegt |
| Berufsschule | Anlage 41 | 20009625 | [Anl. 41](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256077/NOR40256077.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 185/185 | Letztfassung belegt |
| Berufsschule | Anlage 42 | 20009625 | [Anl. 42](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256078/NOR40256078.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 180/180 | Letztfassung belegt |
| Berufsschule | Anlage 43 | 20009625 | [Anl. 43](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256079/NOR40256079.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 161/161 | Letztfassung belegt |
| Berufsschule | Anlage 44 | 20009625 | [Anl. 44](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256080/NOR40256080.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 160/160 | Letztfassung belegt |
| Berufsschule | Anlage 45 | 20009625 | [Anl. 45](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256081/NOR40256081.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 157/157 | Letztfassung belegt |
| Berufsschule | Anlage 46 | 20009625 | [Anl. 46](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256082/NOR40256082.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 173/173 | Letztfassung belegt |
| Berufsschule | Anlage 47 | 20009625 | [Anl. 47](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256083/NOR40256083.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 251/251 | Letztfassung belegt |
| Berufsschule | Anlage 48 | 20009625 | [Anl. 48](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256084/NOR40256084.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 170/170 | Letztfassung belegt |
| Berufsschule | Anlage 49 | 20009625 | [Anl. 49](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256085/NOR40256085.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 168/168 | Letztfassung belegt |
| Berufsschule | Anlage 50 | 20009625 | [Anl. 50](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256086/NOR40256086.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 202/202 | Letztfassung belegt |
| Berufsschule | Anlage 51 | 20009625 | [Anl. 51](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256087/NOR40256087.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 172/172 | Letztfassung belegt |
| Berufsschule | Anlage 52 | 20009625 | [Anl. 52](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256088/NOR40256088.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 186/186 | Letztfassung belegt |
| Berufsschule | Anlage 53 | 20009625 | [Anl. 53](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256089/NOR40256089.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 157/157 | Letztfassung belegt |
| Berufsschule | Anlage 54 | 20009625 | [Anl. 54](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256090/NOR40256090.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 154/154 | Letztfassung belegt |
| Berufsschule | Anlage 55 | 20009625 | [Anl. 55](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256091/NOR40256091.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 154/154 | Letztfassung belegt |
| Berufsschule | Anlage 56 | 20009625 | [Anl. 56](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256092/NOR40256092.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 206/206 | Letztfassung belegt |
| Berufsschule | Anlage 57 | 20009625 | [Anl. 57](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256093/NOR40256093.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 167/167 | Letztfassung belegt |
| Berufsschule | Anlage 58 | 20009625 | [Anl. 58](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256094/NOR40256094.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 182/182 | Letztfassung belegt |
| Berufsschule | Anlage 59 | 20009625 | [Anl. 59](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256095/NOR40256095.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 195/195 | Letztfassung belegt |
| Berufsschule | Anlage 60 | 20009625 | [Anl. 60](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256096/NOR40256096.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 193/193 | Letztfassung belegt |
| Berufsschule | Anlage 61 | 20009625 | [Anl. 61](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256097/NOR40256097.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 177/177 | Letztfassung belegt |
| Berufsschule | Anlage 64 | 20009625 | [Anl. 64](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256098/NOR40256098.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 302/302 | Letztfassung belegt |
| Berufsschule | Anlage 65 | 20009625 | [Anl. 65](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256099/NOR40256099.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 165/165 | Letztfassung belegt |
| Berufsschule | Anlage 66 | 20009625 | [Anl. 66](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256100/NOR40256100.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 225/225 | Letztfassung belegt |
| Berufsschule | Anlage 67 | 20009625 | [Anl. 67](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256101/NOR40256101.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 193/193 | Letztfassung belegt |
| Berufsschule | Anlage 68 | 20009625 | [Anl. 68](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256102/NOR40256102.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 224/224 | Letztfassung belegt |
| Berufsschule | Anlage 69 | 20009625 | [Anl. 69](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256103/NOR40256103.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 168/168 | Letztfassung belegt |
| Berufsschule | Anlage 70 | 20009625 | [Anl. 70](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256104/NOR40256104.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 176/176 | Letztfassung belegt |
| Berufsschule | Anlage 71 | 20009625 | [Anl. 71](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256105/NOR40256105.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 275/275 | Letztfassung belegt |
| Berufsschule | Anlage 72 | 20009625 | [Anl. 72](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256106/NOR40256106.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 162/162 | Letztfassung belegt |
| Berufsschule | Anlage 73 | 20009625 | [Anl. 73](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256107/NOR40256107.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 231/231 | Letztfassung belegt |
| Berufsschule | Anlage 75 | 20009625 | [Anl. 75](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256108/NOR40256108.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 193/193 | Letztfassung belegt |
| Berufsschule | Anlage 76 | 20009625 | [Anl. 76](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40225852/NOR40225852.html) | BGBl. II Nr. 349/2020 | seit 01.09.2020 | 08.12.2026 12:34 | 9 | 195/195 | Letztfassung belegt |
| Berufsschule | Anlage 77 | 20009625 | [Anl. 77](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256109/NOR40256109.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 164/164 | Letztfassung belegt |
| Berufsschule | Anlage 78 | 20009625 | [Anl. 78](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256110/NOR40256110.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 248/248 | Letztfassung belegt |
| Berufsschule | Anlage 79 | 20009625 | [Anl. 79](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256111/NOR40256111.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 171/171 | Letztfassung belegt |
| Berufsschule | Anlage 80 | 20009625 | [Anl. 80](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256112/NOR40256112.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 222/222 | Letztfassung belegt |
| Berufsschule | Anlage 81 | 20009625 | [Anl. 81](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256113/NOR40256113.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 250/250 | Letztfassung belegt |
| Berufsschule | Anlage 82 | 20009625 | [Anl. 82](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256114/NOR40256114.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 184/184 | Letztfassung belegt |
| Berufsschule | Anlage 84 | 20009625 | [Anl. 84](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256115/NOR40256115.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 278/278 | Letztfassung belegt |
| Berufsschule | Anlage 85 | 20009625 | [Anl. 85](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256116/NOR40256116.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 86 | 20009625 | [Anl. 86](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256117/NOR40256117.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 162/162 | Letztfassung belegt |
| Berufsschule | Anlage 87 | 20009625 | [Anl. 87](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256118/NOR40256118.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 237/237 | Letztfassung belegt |
| Berufsschule | Anlage 88 | 20009625 | [Anl. 88](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256119/NOR40256119.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 374/374 | Letztfassung belegt |
| Berufsschule | Anlage 92 | 20009625 | [Anl. 92](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256120/NOR40256120.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 189/189 | Letztfassung belegt |
| Berufsschule | Anlage 93 | 20009625 | [Anl. 93](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256121/NOR40256121.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 164/164 | Letztfassung belegt |
| Berufsschule | Anlage 94 | 20009625 | [Anl. 94](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256122/NOR40256122.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 160/160 | Letztfassung belegt |
| Berufsschule | Anlage 95 | 20009625 | [Anl. 95](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256123/NOR40256123.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 96 | 20009625 | [Anl. 96](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256124/NOR40256124.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 269/269 | Letztfassung belegt |
| Berufsschule | Anlage 97 | 20009625 | [Anl. 97](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256125/NOR40256125.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 150/150 | Letztfassung belegt |
| Berufsschule | Anlage 98 | 20009625 | [Anl. 98](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256126/NOR40256126.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 243/243 | Letztfassung belegt |
| Berufsschule | Anlage 99 | 20009625 | [Anl. 99](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256127/NOR40256127.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 185/185 | Letztfassung belegt |
| Berufsschule | Anlage 101 | 20009625 | [Anl. 101](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256140/NOR40256140.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 192/192 | Letztfassung belegt |
| Berufsschule | Anlage 102 | 20009625 | [Anl. 102](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256141/NOR40256141.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 165/165 | Letztfassung belegt |
| Berufsschule | Anlage 103 | 20009625 | [Anl. 103](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256142/NOR40256142.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 176/176 | Letztfassung belegt |
| Berufsschule | Anlage 104 | 20009625 | [Anl. 104](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256143/NOR40256143.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 197/197 | Letztfassung belegt |
| Berufsschule | Anlage 105 | 20009625 | [Anl. 105](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256144/NOR40256144.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 178/178 | Letztfassung belegt |
| Berufsschule | Anlage 106 | 20009625 | [Anl. 106](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256145/NOR40256145.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 166/166 | Letztfassung belegt |
| Berufsschule | Anlage 107 | 20009625 | [Anl. 107](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256146/NOR40256146.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 187/187 | Letztfassung belegt |
| Berufsschule | Anlage 108 | 20009625 | [Anl. 108](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256147/NOR40256147.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 167/167 | Letztfassung belegt |
| Berufsschule | Anlage 109 | 20009625 | [Anl. 109](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256148/NOR40256148.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 177/177 | Letztfassung belegt |
| Berufsschule | Anlage 110 | 20009625 | [Anl. 110](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256149/NOR40256149.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 181/181 | Letztfassung belegt |
| Berufsschule | Anlage 111 | 20009625 | [Anl. 111](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256150/NOR40256150.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 209/209 | Letztfassung belegt |
| Berufsschule | Anlage 112 | 20009625 | [Anl. 112](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256151/NOR40256151.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 246/246 | Letztfassung belegt |
| Berufsschule | Anlage 113 | 20009625 | [Anl. 113](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256152/NOR40256152.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 178/178 | Letztfassung belegt |
| Berufsschule | Anlage 114 | 20009625 | [Anl. 114](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256153/NOR40256153.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 167/167 | Letztfassung belegt |
| Berufsschule | Anlage 115 | 20009625 | [Anl. 115](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256154/NOR40256154.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 116 | 20009625 | [Anl. 116](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256155/NOR40256155.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 203/203 | Letztfassung belegt |
| Berufsschule | Anlage 117 | 20009625 | [Anl. 117](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256156/NOR40256156.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 235/235 | Letztfassung belegt |
| Berufsschule | Anlage 120 | 20009625 | [Anl. 120](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256167/NOR40256167.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 174/174 | Letztfassung belegt |
| Berufsschule | Anlage 121 | 20009625 | [Anl. 121](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256168/NOR40256168.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 198/198 | Letztfassung belegt |
| Berufsschule | Anlage 122 | 20009625 | [Anl. 122](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256169/NOR40256169.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 169/169 | Letztfassung belegt |
| Berufsschule | Anlage 125 | 20009625 | [Anl. 125](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256170/NOR40256170.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 168/168 | Letztfassung belegt |
| Berufsschule | Anlage 126 | 20009625 | [Anl. 126](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256171/NOR40256171.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 168/168 | Letztfassung belegt |
| Berufsschule | Anlage 127 | 20009625 | [Anl. 127](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256172/NOR40256172.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 194/194 | Letztfassung belegt |
| Berufsschule | Anlage 128 | 20009625 | [Anl. 128](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256173/NOR40256173.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 184/184 | Letztfassung belegt |
| Berufsschule | Anlage 129 | 20009625 | [Anl. 129](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256174/NOR40256174.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 215/215 | Letztfassung belegt |
| Berufsschule | Anlage 130 | 20009625 | [Anl. 130](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256175/NOR40256175.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 208/208 | Letztfassung belegt |
| Berufsschule | Anlage 131 | 20009625 | [Anl. 131](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256176/NOR40256176.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 218/218 | Letztfassung belegt |
| Berufsschule | Anlage 132 | 20009625 | [Anl. 132](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256177/NOR40256177.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 133 | 20009625 | [Anl. 133](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256178/NOR40256178.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 176/176 | Letztfassung belegt |
| Berufsschule | Anlage 134 | 20009625 | [Anl. 134](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256183/NOR40256183.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 218/218 | Letztfassung belegt |
| Berufsschule | Anlage 136 | 20009625 | [Anl. 136](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256184/NOR40256184.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 190/190 | Letztfassung belegt |
| Berufsschule | Anlage 137 | 20009625 | [Anl. 137](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256185/NOR40256185.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 179/179 | Letztfassung belegt |
| Berufsschule | Anlage 138 | 20009625 | [Anl. 138](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256186/NOR40256186.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 158/158 | Letztfassung belegt |
| Berufsschule | Anlage 139 | 20009625 | [Anl. 139](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256187/NOR40256187.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 179/179 | Letztfassung belegt |
| Berufsschule | Anlage 140 | 20009625 | [Anl. 140](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256188/NOR40256188.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 141 | 20009625 | [Anl. 141](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256189/NOR40256189.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 172/172 | Letztfassung belegt |
| Berufsschule | Anlage 142 | 20009625 | [Anl. 142](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256190/NOR40256190.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 209/209 | Letztfassung belegt |
| Berufsschule | Anlage 143 | 20009625 | [Anl. 143](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256191/NOR40256191.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 182/182 | Letztfassung belegt |
| Berufsschule | Anlage 144 | 20009625 | [Anl. 144](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256192/NOR40256192.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 170/170 | Letztfassung belegt |
| Berufsschule | Anlage 146 | 20009625 | [Anl. 146](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256238/NOR40256238.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 297/297 | Letztfassung belegt |
| Berufsschule | Anlage 147 | 20009625 | [Anl. 147](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256239/NOR40256239.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 197/197 | Letztfassung belegt |
| Berufsschule | Anlage 148 | 20009625 | [Anl. 148](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256240/NOR40256240.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 242/242 | Letztfassung belegt |
| Berufsschule | Anlage 149 | 20009625 | [Anl. 149](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256241/NOR40256241.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 213/213 | Letztfassung belegt |
| Berufsschule | Anlage 150 | 20009625 | [Anl. 150](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256242/NOR40256242.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 204/204 | Letztfassung belegt |
| Berufsschule | Anlage 151 | 20009625 | [Anl. 151](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256243/NOR40256243.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 204/204 | Letztfassung belegt |
| Berufsschule | Anlage 152 | 20009625 | [Anl. 152](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256244/NOR40256244.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 192/192 | Letztfassung belegt |
| Berufsschule | Anlage 153 | 20009625 | [Anl. 153](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256245/NOR40256245.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 154 | 20009625 | [Anl. 154](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256246/NOR40256246.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 174/174 | Letztfassung belegt |
| Berufsschule | Anlage 155 | 20009625 | [Anl. 155](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256247/NOR40256247.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 203/203 | Letztfassung belegt |
| Berufsschule | Anlage 156 | 20009625 | [Anl. 156](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256248/NOR40256248.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 183/183 | Letztfassung belegt |
| Berufsschule | Anlage 157 | 20009625 | [Anl. 157](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256249/NOR40256249.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 172/172 | Letztfassung belegt |
| Berufsschule | Anlage 158 | 20009625 | [Anl. 158](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256250/NOR40256250.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 191/191 | Letztfassung belegt |
| Berufsschule | Anlage 159 | 20009625 | [Anl. 159](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256251/NOR40256251.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 160 | 20009625 | [Anl. 160](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256252/NOR40256252.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 183/183 | Letztfassung belegt |
| Berufsschule | Anlage 161 | 20009625 | [Anl. 161](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256253/NOR40256253.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 157/157 | Letztfassung belegt |
| Berufsschule | Anlage 162 | 20009625 | [Anl. 162](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256255/NOR40256255.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 166/166 | Letztfassung belegt |
| Berufsschule | Anlage 163 | 20009625 | [Anl. 163](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256256/NOR40256256.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 253/253 | Letztfassung belegt |
| Berufsschule | Anlage 164 | 20009625 | [Anl. 164](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256257/NOR40256257.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 193/193 | Letztfassung belegt |
| Berufsschule | Anlage 165 | 20009625 | [Anl. 165](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256258/NOR40256258.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 206/206 | Letztfassung belegt |
| Berufsschule | Anlage 166 | 20009625 | [Anl. 166](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256259/NOR40256259.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 190/190 | Letztfassung belegt |
| Berufsschule | Anlage 167 | 20009625 | [Anl. 167](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256260/NOR40256260.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 169/169 | Letztfassung belegt |
| Berufsschule | Anlage 168 | 20009625 | [Anl. 168](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256261/NOR40256261.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 214/214 | Letztfassung belegt |
| Berufsschule | Anlage 170 | 20009625 | [Anl. 170](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256262/NOR40256262.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 171 | 20009625 | [Anl. 171](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256263/NOR40256263.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 212/212 | Letztfassung belegt |
| Berufsschule | Anlage 172 | 20009625 | [Anl. 172](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256264/NOR40256264.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 240/240 | Letztfassung belegt |
| Berufsschule | Anlage 173 | 20009625 | [Anl. 173](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256265/NOR40256265.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 204/204 | Letztfassung belegt |
| Berufsschule | Anlage 174 | 20009625 | [Anl. 174](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256266/NOR40256266.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 212/212 | Letztfassung belegt |
| Berufsschule | Anlage 175 | 20009625 | [Anl. 175](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256267/NOR40256267.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 167/167 | Letztfassung belegt |
| Berufsschule | Anlage 176 | 20009625 | [Anl. 176](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256268/NOR40256268.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 171/171 | Letztfassung belegt |
| Berufsschule | Anlage 177 | 20009625 | [Anl. 177](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256269/NOR40256269.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 159/159 | Letztfassung belegt |
| Berufsschule | Anlage 178 | 20009625 | [Anl. 178](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256270/NOR40256270.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 190/190 | Letztfassung belegt |
| Berufsschule | Anlage 179 | 20009625 | [Anl. 179](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256271/NOR40256271.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 227/227 | Letztfassung belegt |
| Berufsschule | Anlage 180 | 20009625 | [Anl. 180](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256272/NOR40256272.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 171/171 | Letztfassung belegt |
| Berufsschule | Anlage 181 | 20009625 | [Anl. 181](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256285/NOR40256285.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 186/186 | Letztfassung belegt |
| Berufsschule | Anlage 182 | 20009625 | [Anl. 182](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256286/NOR40256286.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 180/180 | Letztfassung belegt |
| Berufsschule | Anlage 183 | 20009625 | [Anl. 183](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256287/NOR40256287.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 167/167 | Letztfassung belegt |
| Berufsschule | Anlage 184 | 20009625 | [Anl. 184](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256288/NOR40256288.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 172/172 | Letztfassung belegt |
| Berufsschule | Anlage 185 | 20009625 | [Anl. 185](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256289/NOR40256289.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 187/187 | Letztfassung belegt |
| Berufsschule | Anlage 186 | 20009625 | [Anl. 186](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256290/NOR40256290.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 163/163 | Letztfassung belegt |
| Berufsschule | Anlage 187 | 20009625 | [Anl. 187](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256291/NOR40256291.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 181/181 | Letztfassung belegt |
| Berufsschule | Anlage 188 | 20009625 | [Anl. 188](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256292/NOR40256292.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 211/211 | Letztfassung belegt |
| Berufsschule | Anlage 189 | 20009625 | [Anl. 189](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256293/NOR40256293.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 168/168 | Letztfassung belegt |
| Berufsschule | Anlage 190 | 20009625 | [Anl. 190](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256294/NOR40256294.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 181/181 | Letztfassung belegt |
| Berufsschule | Anlage 191 | 20009625 | [Anl. 191](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256304/NOR40256304.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 207/207 | Letztfassung belegt |
| Berufsschule | Anlage 192 | 20009625 | [Anl. 192](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256305/NOR40256305.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 189/189 | Letztfassung belegt |
| Berufsschule | Anlage 193 | 20009625 | [Anl. 193](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256306/NOR40256306.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 171/171 | Letztfassung belegt |
| Berufsschule | Anlage 194 | 20009625 | [Anl. 194](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256307/NOR40256307.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 178/178 | Letztfassung belegt |
| Berufsschule | Anlage 195 | 20009625 | [Anl. 195](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256308/NOR40256308.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 9 | 192/192 | Letztfassung belegt |
| Berufsschule | Anlage 196 | 20009625 | [Anl. 196](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256309/NOR40256309.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 182/182 | Letztfassung belegt |
| Berufsschule | Anlage 197 | 20009625 | [Anl. 197](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256310/NOR40256310.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 189/189 | Letztfassung belegt |
| Berufsschule | Anlage 198 | 20009625 | [Anl. 198](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256311/NOR40256311.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 195/195 | Letztfassung belegt |
| Berufsschule | Anlage 199 | 20009625 | [Anl. 199](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256312/NOR40256312.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 191/191 | Letztfassung belegt |
| Berufsschule | Anlage 200 | 20009625 | [Anl. 200](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256313/NOR40256313.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 7 | 169/169 | Letztfassung belegt |
| Berufsschule | Anlage 201 | 20009625 | [Anl. 201](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256314/NOR40256314.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 8 | 231/231 | Letztfassung belegt |
| Berufsschule | Anlage 202 | 20009625 | [Anl. 202](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256315/NOR40256315.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:34 | 10 | 226/226 | Letztfassung belegt |
| Berufsschule | Anlage 203 | 20009625 | [Anl. 203](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256316/NOR40256316.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 312/312 | Letztfassung belegt |
| Berufsschule | Anlage 204 | 20009625 | [Anl. 204](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256317/NOR40256317.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 8 | 249/249 | Letztfassung belegt |
| Berufsschule | Anlage 205 | 20009625 | [Anl. 205](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256318/NOR40256318.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 199/199 | Letztfassung belegt |
| Berufsschule | Anlage 206 | 20009625 | [Anl. 206](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256319/NOR40256319.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 218/218 | Letztfassung belegt |
| Berufsschule | Anlage 207 | 20009625 | [Anl. 207](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256320/NOR40256320.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 271/271 | Letztfassung belegt |
| Berufsschule | Anlage 208 | 20009625 | [Anl. 208](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256321/NOR40256321.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 204/204 | Letztfassung belegt |
| Berufsschule | Anlage 209 | 20009625 | [Anl. 209](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256322/NOR40256322.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 209/209 | Letztfassung belegt |
| Berufsschule | Anlage 210 | 20009625 | [Anl. 210](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256323/NOR40256323.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 239/239 | Letztfassung belegt |
| Berufsschule | Anlage 211 | 20009625 | [Anl. 211](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256324/NOR40256324.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 248/248 | Letztfassung belegt |
| Berufsschule | Anlage 212 | 20009625 | [Anl. 212](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256325/NOR40256325.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 180/180 | Letztfassung belegt |
| Berufsschule | Anlage 213 | 20009625 | [Anl. 213](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256326/NOR40256326.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 237/237 | Letztfassung belegt |
| Berufsschule | Anlage 214 | 20009625 | [Anl. 214](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256327/NOR40256327.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 253/253 | Letztfassung belegt |
| Berufsschule | Anlage 215 | 20009625 | [Anl. 215](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256328/NOR40256328.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 203/203 | Letztfassung belegt |
| Berufsschule | Anlage 216 | 20009625 | [Anl. 216](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256329/NOR40256329.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 8 | 189/189 | Letztfassung belegt |
| Berufsschule | Anlage 217 | 20009625 | [Anl. 217](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256330/NOR40256330.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 242/242 | Letztfassung belegt |
| Berufsschule | Anlage 218 | 20009625 | [Anl. 218](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256331/NOR40256331.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 293/293 | Letztfassung belegt |
| Berufsschule | Anlage 219 | 20009625 | [Anl. 219](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256332/NOR40256332.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 8 | 188/188 | Letztfassung belegt |
| Berufsschule | Anlage 220 | 20009625 | [Anl. 220](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256333/NOR40256333.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 173/173 | Letztfassung belegt |
| Berufsschule | Anlage 221 | 20009625 | [Anl. 221](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256334/NOR40256334.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 8 | 222/222 | Letztfassung belegt |
| Berufsschule | Anlage 222 | 20009625 | [Anl. 222](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256335/NOR40256335.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 187/187 | Letztfassung belegt |
| Berufsschule | Anlage 223 | 20009625 | [Anl. 223](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256336/NOR40256336.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 231/231 | Letztfassung belegt |
| Berufsschule | Anlage 224 | 20009625 | [Anl. 224](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256337/NOR40256337.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 183/183 | Letztfassung belegt |
| Berufsschule | Anlage 225 | 20009625 | [Anl. 225](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256338/NOR40256338.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 9 | 191/191 | Letztfassung belegt |
| Berufsschule | Anlage 226 | 20009625 | [Anl. 226](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256339/NOR40256339.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 10 | 246/246 | Letztfassung belegt |
| Berufsschule | Anlage 227 | 20009625 | [Anl. 227](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256340/NOR40256340.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 7 | 185/185 | Letztfassung belegt |
| Berufsschule | Anlage 228 | 20009625 | [Anl. 228](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40256341/NOR40256341.html) | BGBl. II Nr. 296/2023 | seit 05.10.2023 | 08.12.2026 12:35 | 8 | 195/195 | Letztfassung belegt |
| Polytechnische Schule | Anlage 2/BVJ | 10010046 | [Anl. 2/BVJ](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40266104/NOR40266104.html) | BGBl. II Nr. 298/2024 | seit 01.09.2025 | 08.12.2026 12:35 | 35 | 672/672 | Letztfassung belegt |
| HAK, Handelsschule | Anlage B1 | 10008944 | [Anl. 2/01](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234952/NOR40234952.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 74 | 455/455 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A1 | 20009369 | [Anl. 1/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235020/NOR40235020.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 12 | 168/168 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A1a (Text: pdf) | 20009369 | [Anl. 1/1a](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253877/NOR40253877.html) | BGBl. II Nr. 207/2023 | seit 01.09.2023 | 08.12.2026 12:35 | 14 | 193/193 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A2 | 20009369 | [Anl. 1/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235021/NOR40235021.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 22 | 327/327 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A3 | 20009369 | [Anl. 1/3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235022/NOR40235022.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 40 | 548/548 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A4 | 20009369 | [Anl. 1/4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235023/NOR40235023.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 43 | 531/531 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage B1 | 20009369 | [Anl. 2/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235033/NOR40235033.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 43 | 379/379 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage B2 | 20009369 | [Anl. 2/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235034/NOR40235034.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 38 | 407/407 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C1 | 20009369 | [Anl. 3/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235040/NOR40235040.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 44 | 440/440 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage E1 | 20009369 | [Anl. 5/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235049/NOR40235049.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 41 | 529/529 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage E2 | 20009369 | [Anl. 5/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253030/NOR40253030.html) | BGBl. II Nr. 150/2023 | seit 01.09.2023 | 08.12.2026 12:35 | 42 | 544/544 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1 | 20009628 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237788/NOR40237788.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 34 | 342/342 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.1 | 20009628 | [Anl. 1/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234901/NOR40234901.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 21 | 139/139 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.10 | 20009628 | [Anl. 1/10](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234910/NOR40234910.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 22 | 83/83 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.11 | 20009628 | [Anl. 1/11](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237809/NOR40237809.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 23 | 347/347 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.12 | 20009628 | [Anl. 1/12](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234912/NOR40234912.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 47 | 170/170 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.13 | 20009628 | [Anl. 1/13](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237818/NOR40237818.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 16 | 110/110 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.14 | 20009628 | [Anl. 1/14](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237853/NOR40237853.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 49 | 298/298 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.15 | 20009628 | [Anl. 1/15](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40250548/NOR40250548.html) | BGBl. II Nr. 2/2023 | seit 05.09.2022 | 08.12.2026 12:35 | 37 | 385/385 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.16 | 20009628 | [Anl. 1/16](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234916/NOR40234916.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 42 | 244/244 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.17 | 20009628 | [Anl. 1/17](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234917/NOR40234917.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 13 | 103/103 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.18 | 20009628 | [Anl. 1/18](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234918/NOR40234918.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 27 | 285/285 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.19 | 20009628 | [Anl. 1/19](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234919/NOR40234919.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 49 | 261/261 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.2 | 20009628 | [Anl. 1/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234902/NOR40234902.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 11 | 121/121 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.20 | 20009628 | [Anl. 1/20](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234920/NOR40234920.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 44 | 279/279 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.21 | 20009628 | [Anl. 1/21](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234921/NOR40234921.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 42 | 275/275 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.22 | 20009628 | [Anl. 1/22](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234922/NOR40234922.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 23 | 306/306 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.23 | 20009628 | [Anl. 1/23](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234923/NOR40234923.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 33 | 231/231 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.24 | 20009628 | [Anl. 1/24](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234924/NOR40234924.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 18 | 134/134 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.25 | 20009628 | [Anl. 1/25](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234925/NOR40234925.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 17 | 148/148 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.26 | 20009628 | [Anl. 1/26](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234926/NOR40234926.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 23 | 108/108 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.27 | 20009628 | [Anl. 1/27](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234927/NOR40234927.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 11 | 126/126 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.28 | 20009628 | [Anl. 1/28](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234928/NOR40234928.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 42 | 250/250 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.3 | 20009628 | [Anl. 1/3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234903/NOR40234903.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 19 | 101/101 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.4 | 20009628 | [Anl. 1/4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234904/NOR40234904.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 34 | 144/144 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.5 | 20009628 | [Anl. 1/5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234905/NOR40234905.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 28 | 162/162 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.6 | 20009628 | [Anl. 1/6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234906/NOR40234906.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 17 | 138/138 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.7 | 20009628 | [Anl. 1/7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234907/NOR40234907.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 37 | 285/285 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.8 | 20009628 | [Anl. 1/8](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234908/NOR40234908.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 17 | 152/152 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 1.9 (Text: statisch) | 20009628 | [Anl. 1/9](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234909/NOR40234909.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 72 | 617/617 | Letztfassung belegt |
| Volksschule | Anlage A | 10009275 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40271469/NOR40271469.html) | BGBl. II Nr. 178/2025 | seit 01.09.2025 | 08.12.2026 12:35 | 64 | 1720/1720 | Letztfassung belegt |
| Mittelschule | Anlage 1 | 20007850 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40271471/NOR40271471.html) | BGBl. II Nr. 178/2025 | seit 01.09.2025 | 08.12.2026 12:35 | 64 | 1727/1727 | Letztfassung belegt |
| Polytechnische Schule | Anlage 1/PTS | 10010046 | [Anl. 1/PTS](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40271474/NOR40271474.html) | BGBl. II Nr. 178/2025 | seit 01.09.2025 | 08.12.2026 12:35 | 22 | 465/465 | Letztfassung belegt |
| HTL | Anlage 1 | 20009288 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237785/NOR40237785.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 44 | 755/755 | Letztfassung belegt |
| HTL | Anlage 1.7 | 20009288 | [Anl. 1.7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234869/NOR40234869.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 35 | 405/405 | Letztfassung belegt |
| HTL | Anlage 1.13 | 20009288 | [Anl. 1/13](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237793/NOR40237793.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 36 | 250/250 | Letztfassung belegt |
| HTL | Anlage 1.14 | 20009288 | [Anl. 1/14](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234876/NOR40234876.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 41 | 412/412 | Letztfassung belegt |
| HTL | Anlage 1.15 | 20009288 | [Anl. 1/15](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234877/NOR40234877.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 37 | 363/363 | Letztfassung belegt |
| HTL | Anlage 1.16 | 20009288 | [Anl. 1/16](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237794/NOR40237794.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 134 | 985/985 | Letztfassung belegt |
| HTL | Anlage 1.17 | 20009288 | [Anl. 1/17](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40250527/NOR40250527.html) | BGBl. II Nr. 2/2023 | seit 05.09.2022 | 08.12.2026 12:35 | 55 | 602/602 | Letztfassung belegt |
| HTL | Anlage 1.18 | 20009288 | [Anl. 1/18](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237804/NOR40237804.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 92 | 1145/1145 | Letztfassung belegt |
| HTL | Anlage 1.20 | 20009288 | [Anl. 1/20](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234882/NOR40234882.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 41 | 199/199 | Letztfassung belegt |
| HTL | Anlage 1.21 | 20009288 | [Anl. 1/21](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234883/NOR40234883.html) | BGBl. II Nr. 250/2020 | seit 01.09.2021 | 08.12.2026 12:35 | 32 | 210/210 | Letztfassung belegt |
| HTL | Anlage 1.22 | 20009288 | [Anl. 1/22](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234884/NOR40234884.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 44 | 310/310 | Letztfassung belegt |
| HTL | Anlage 1.24 | 20009288 | [Anl. 1/24](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234885/NOR40234885.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 42 | 298/298 | Letztfassung belegt |
| HTL | Anlage 1.25 | 20009288 | [Anl. 1/25](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234886/NOR40234886.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 45 | 248/248 | Letztfassung belegt |
| HTL | Anlage 1.26 | 20009288 | [Anl. 1/26](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234887/NOR40234887.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 41 | 218/218 | Letztfassung belegt |
| HTL | Anlage 1.27 | 20009288 | [Anl. 1/27](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234888/NOR40234888.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 40 | 252/252 | Letztfassung belegt |
| HTL | Anlage 1.28 | 20009288 | [Anl. 1/28](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234889/NOR40234889.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 43 | 286/286 | Letztfassung belegt |
| HTL | Anlage 1.30 | 20009288 | [Anl. 1/30](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234890/NOR40234890.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 39 | 224/224 | Letztfassung belegt |
| HTL | Anlage 1.31 | 20009288 | [Anl. 1/31](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234891/NOR40234891.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 43 | 310/310 | Letztfassung belegt |
| HTL | Anlage 1.33 | 20009288 | [Anl. 1/33](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237808/NOR40237808.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 65 | 397/397 | Letztfassung belegt |
| HTL | Anlage 1.34 | 20009288 | [Anl. 1/34](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237811/NOR40237811.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 65 | 423/423 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A1 | 10008944 | [Anl. 1/01](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234935/NOR40234935.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 184 | 1907/1907 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A1.1 | 10008944 | [Anl. 1/01.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234936/NOR40234936.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 72 | 717/717 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A1.2 (Text: pdf) | 10008944 | [Anl. 1/01.2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234937/NOR40234937.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 71 | 688/688 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A1.3 (Text: pdf) | 10008944 | [Anl. 1/01.3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234938/NOR40234938.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 68 | 645/645 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A1.4 (Text: pdf) | 10008944 | [Anl. 1/01.4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234939/NOR40234939.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 62 | 663/663 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A1.5 (Text: pdf) | 10008944 | [Anl. 1/01.5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234940/NOR40234940.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 69 | 669/669 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A3 | 10008944 | [Anl. 1/03](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234943/NOR40234943.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 10 | 168/168 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A10 | 20009369 | [Anl. 1/10](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235029/NOR40235029.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 74 | 943/943 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A10a (Text: pdf) | 20009369 | [Anl. 1/10a](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253874/NOR40253874.html) | BGBl. II Nr. 207/2023 | seit 01.09.2023 | 08.12.2026 12:35 | 72 | 917/917 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A11 | 20009369 | [Anl. 1/11](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235030/NOR40235030.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 72 | 1004/1004 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A5 (Text: stammfassung) | 20009369 | [Anl. 1/5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235024/NOR40235024.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 72 | 922/922 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A5a (Text: pdf) | 20009369 | [Anl. 1/5a](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253878/NOR40253878.html) | BGBl. II Nr. 207/2023 | seit 01.09.2023 | 08.12.2026 12:35 | 75 | 1057/1057 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A8 (Text: stammfassung) | 20009369 | [Anl. 1/8](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235027/NOR40235027.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 69 | 939/939 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A9 | 20009369 | [Anl. 1/9](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235028/NOR40235028.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 72 | 930/930 | Letztfassung belegt |
| HTL | Anlage 1.1 | 20009288 | [Anl. 1.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237786/NOR40237786.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 188 | 2157/2157 | Letztfassung belegt |
| HTL | Anlage 1.2 | 20009288 | [Anl. 1.2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234862/NOR40234862.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 60 | 777/777 | Letztfassung belegt |
| HTL | Anlage 1.3 | 20009288 | [Anl. 1.3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234863/NOR40234863.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 70 | 656/656 | Letztfassung belegt |
| HTL | Anlage 1.4 | 20009288 | [Anl. 1.4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234866/NOR40234866.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 61 | 534/534 | Letztfassung belegt |
| HTL | Anlage 1.5 | 20009288 | [Anl. 1.5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234867/NOR40234867.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 32 | 292/292 | Letztfassung belegt |
| HTL | Anlage 1.6 | 20009288 | [Anl. 1.6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237789/NOR40237789.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 47 | 415/415 | Letztfassung belegt |
| HTL | Anlage 1.8 | 20009288 | [Anl. 1.8](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234870/NOR40234870.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 37 | 308/308 | Letztfassung belegt |
| HTL | Anlage 1.9 | 20009288 | [Anl. 1.9](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237791/NOR40237791.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 31 | 404/404 | Letztfassung belegt |
| HTL | Anlage 1.10 | 20009288 | [Anl. 1/10](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237792/NOR40237792.html) | BGBl. II Nr. 383/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 34 | 196/196 | Letztfassung belegt |
| HTL | Anlage 1.11 | 20009288 | [Anl. 1/11](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40250526/NOR40250526.html) | BGBl. II Nr. 2/2023 | seit 05.09.2022 | 08.12.2026 12:35 | 50 | 539/539 | Letztfassung belegt |
| HTL | Anlage 1.12 | 20009288 | [Anl. 1/12](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234874/NOR40234874.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 51 | 475/475 | Letztfassung belegt |
| HTL | Anlage 1.19 | 20009288 | [Anl. 1/19](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40237805/NOR40237805.html) | BGBl. II Nr. 383/2021 | seit 04.09.2021 | 08.12.2026 12:35 | 28 | 292/292 | Letztfassung belegt |
| HTL | Anlage 1.32 | 20009288 | [Anl. 1/32](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234892/NOR40234892.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 42 | 392/392 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage B3 | 20009369 | [Anl. 2/3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235035/NOR40235035.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 75 | 750/750 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C2 | 20009369 | [Anl. 3/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235041/NOR40235041.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 82 | 821/821 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C4 | 20009369 | [Anl. 3/4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235043/NOR40235043.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 119 | 1222/1222 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C4a (Text: pdf) | 20009369 | [Anl. 3/4a](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253875/NOR40253875.html) | BGBl. II Nr. 207/2023 | seit 01.09.2023 | 08.12.2026 12:35 | 70 | 938/938 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage D1 (Text: stammfassung) | 20009369 | [Anl. 4/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235047/NOR40235047.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 69 | 849/849 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage E3 | 20009369 | [Anl. 5/3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253031/NOR40253031.html) | BGBl. II Nr. 150/2023 | seit 01.09.2023 | 08.12.2026 12:35 | 91 | 1906/1906 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage F1 | 20009369 | [Anl. 6/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235050/NOR40235050.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 73 | 840/840 | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1 | 20009603 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40238146/NOR40238146.html) | BGBl. II Nr. 415/2021 | seit 01.10.2021 | 08.12.2026 12:35 | 48 | 429/429 | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.1 | 20009603 | [Anl. 1.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234961/NOR40234961.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 63 | 668/668 (334 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.10 | 20009603 | [Anl. 1.10](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40238152/NOR40238152.html) | BGBl. II Nr. 415/2021 | seit 01.10.2021 | 08.12.2026 12:35 | 60 | 603/603 (203 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.2 | 20009603 | [Anl. 1.2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234962/NOR40234962.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 69 | 726/726 (331 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.3 | 20009603 | [Anl. 1.3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40238147/NOR40238147.html) | BGBl. II Nr. 415/2021 | seit 01.10.2021 | 08.12.2026 12:35 | 68 | 653/653 (326 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.4 | 20009603 | [Anl. 1.4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234964/NOR40234964.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 62 | 633/633 (396 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.5 | 20009603 | [Anl. 1.5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234965/NOR40234965.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 72 | 630/630 (238 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.6 | 20009603 | [Anl. 1.6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234966/NOR40234966.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 75 | 776/776 (303 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.7 | 20009603 | [Anl. 1.7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234967/NOR40234967.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 71 | 729/729 (438 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.8 | 20009603 | [Anl. 1.8](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234968/NOR40234968.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 66 | 750/750 (321 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 1.9 | 20009603 | [Anl. 1.9](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234969/NOR40234969.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 71 | 708/708 (423 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 2 | 20009603 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40238148/NOR40238148.html) | BGBl. II Nr. 415/2021 | seit 01.10.2021 | 08.12.2026 12:35 | 33 | 300/300 | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 2.1 | 20009603 | [Anl. 2.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234971/NOR40234971.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 48 | 507/507 (260 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 2.2 | 20009603 | [Anl. 2.2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234972/NOR40234972.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 51 | 567/567 (211 in verwiesener Anlage) | Letztfassung belegt |
| Höhere land- und forstwirtschaftliche Lehranstalten | Anlage 2.3 | 20009603 | [Anl. 2.3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234973/NOR40234973.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 53 | 606/606 (386 in verwiesener Anlage) | Letztfassung belegt |
| Forstfachschule | Anlage | 20009968 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219850/NOR40219850.html) | BGBl. II Nr. 395/2019 | seit 11.12.2019 | 08.12.2026 12:35 | 44 | 249/249 | Letztfassung belegt |
| Religion katholisch (Berufsvorbereitungsjahr) | Anlage | 20001606 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40024448/NOR40024448.html) | BGBl. II Nr. 364/2001 | seit 10.10.2001 | 08.12.2026 12:35 | 1 | 84/84 | Letztfassung belegt |
| Religion katholisch (Lehrgang Inklusive Elementarpädagogik) | Anlage | 20009655 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40187042/NOR40187042.html) | BGBl. II Nr. 278/2016 | seit 11.10.2016 | 08.12.2026 12:35 | 1 | 16/16 | Letztfassung belegt |
| Religion Kirche Jesu Christi der Heiligen der Letzten Tage | Anlage | 10009666 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR12122287/NOR12122287.html) | BGBl. Nr. 239/1988 | seit 18.05.1988 | 08.12.2026 12:35 | 13 | 113/113 | Letztfassung belegt |
| Religion katholisch (Kolleg BHS) | Anlage | 20011124 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40222734/NOR40222734.html) | BGBl. II Nr. 136/2020 | seit 01.09.2020 | 08.12.2026 12:35 | 2 | 32/32 | Letztfassung belegt |
| Religion katholisch (Kolleg BAfEP) | Anlage | 20009666 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40187303/NOR40187303.html) | BGBl. II Nr. 299/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 4 | 39/39 | Letztfassung belegt |
| Religion katholisch (Kolleg BASOP) | Anlage | 20009669 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40187319/NOR40187319.html) | BGBl. II Nr. 300/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 4 | 37/37 | Letztfassung belegt |
| Religion katholisch (BAfEP) | Anlage | 20009665 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40187297/NOR40187297.html) | BGBl. II Nr. 297/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 9 | 205/205 | Letztfassung belegt |
| Religion katholisch (BASOP) | Anlage | 20009664 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40187293/NOR40187293.html) | BGBl. II Nr. 298/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 9 | 209/209 | Letztfassung belegt |
| Religion katholisch (Polytechnische Schule) | Anlage | 20009936 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40195192/NOR40195192.html) | BGBl. II Nr. 198/2017 | seit 01.09.2017 | 08.12.2026 12:35 | 1 | 36/36 | Letztfassung belegt |
| Religion katholisch (AHS-Oberstufe) | Anlage 1 | 20009503 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40180521/NOR40180521.html) | BGBl. II Nr. 75/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 16 | 85/85 | Letztfassung belegt |
| Religion orthodox (AHS-Oberstufe, BMHS) | Anlage 1 | 20009533 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40181228/NOR40181228.html) | BGBl. II Nr. 114/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 9 | 121/121 | Letztfassung belegt |
| Religion orthodox (AHS-Oberstufe, BMHS) | Anlage 2 | 20009533 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40181229/NOR40181229.html) | BGBl. II Nr. 114/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 9 | 146/146 | Letztfassung belegt |
| Religion evangelisch (alle Schularten) | Anlage 1 | 20010867 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219798/NOR40219798.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 4 | 188/188 | Letztfassung belegt |
| Religion evangelisch (alle Schularten) | Anlage 2 | 20010867 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219799/NOR40219799.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 4 | 84/84 | Letztfassung belegt |
| Religion evangelisch (alle Schularten) | Anlage 3 | 20010867 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219800/NOR40219800.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 7 | 28/28 | Letztfassung belegt |
| Religion evangelisch (alle Schularten) | Anlage 4 | 20010867 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219801/NOR40219801.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 9 | 35/35 | Letztfassung belegt |
| Religion evangelisch (alle Schularten) | Anlage 5 | 20010867 | [Anl. 5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219802/NOR40219802.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 9 | 34/34 | Letztfassung belegt |
| Religion evangelisch (HS, AHS-Unterstufe) | Anlage | 20001986 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219795/NOR40219795.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 4 | 84/84 | Letztfassung belegt |
| Religion evangelisch (Berufsvorbereitungslehrgang) | Anlage | 20001732 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219808/NOR40219808.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 4 | 84/84 | Letztfassung belegt |
| Religion evangelisch (AHS-Oberstufe) | Anlage | 20009660 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219807/NOR40219807.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 7 | 28/28 | Letztfassung belegt |
| Religion evangelisch (BMHS, Fachschule päd. Assistenzberufe) | Anlage | 20006276 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219809/NOR40219809.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 9 | 35/35 | Letztfassung belegt |
| Religion evangelisch (BMHS, Fachschule päd. Assistenzberufe) | Anlage | 20006276 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40219810/NOR40219810.html) | BGBl. II Nr. 395/2019 | seit 01.09.2020 | 08.12.2026 12:35 | 9 | 34/34 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 1 | 20003080 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269413/NOR40269413.html) | BGBl. II Nr. 92/2025 | seit 01.09.2025 | 08.12.2026 12:35 | 1 | 12/12 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 2 | 20003080 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269393/NOR40269393.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 4 | 24/24 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 3 | 20003080 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269394/NOR40269394.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 4 | 28/28 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 4 | 20003080 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269414/NOR40269414.html) | BGBl. II Nr. 92/2025 | seit 01.09.2025 | 08.12.2026 12:35 | 8 | 98/98 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 5 | 20003080 | [Anl. 5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269415/NOR40269415.html) | BGBl. II Nr. 92/2025 | seit 01.09.2025 | 08.12.2026 12:35 | 1 | 12/12 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 6 | 20003080 | [Anl. 6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269395/NOR40269395.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 9 | 229/229 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 8 | 20003080 | [Anl. 8](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269402/NOR40269402.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 4 | 40/40 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 9 | 20003080 | [Anl. 9](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269403/NOR40269403.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 1 | 27/27 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 10 | 20003080 | [Anl. 10](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269404/NOR40269404.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 2 | 53/53 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 11 | 20003080 | [Anl. 11](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269405/NOR40269405.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 5 | 78/78 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 12 | 20003080 | [Anl. 12](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269406/NOR40269406.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 7 | 96/96 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 13 | 20003080 | [Anl. 13](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269407/NOR40269407.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 3 | 38/38 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 14 | 20003080 | [Anl. 14](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269408/NOR40269408.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 2 | 19/19 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 15 | 20003080 | [Anl. 15](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269409/NOR40269409.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 6 | 118/118 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 16 | 20003080 | [Anl. 16](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269410/NOR40269410.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 1 | 17/17 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 17 | 20003080 | [Anl. 17](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269411/NOR40269411.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 5 | 96/96 | Letztfassung belegt |
| Religion katholisch (alle Schularten) | Anlage 18 | 20003080 | [Anl. 18](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40269412/NOR40269412.html) | BGBl. II Nr. 92/2025 | seit 24.05.2025 | 08.12.2026 12:35 | 9 | 154/154 | Letztfassung belegt |
| Religion buddhistisch | Anlage 1 | 20005883 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40266265/NOR40266265.html) | BGBl. II Nr. 311/2024 | seit 14.11.2024 | 08.12.2026 12:35 | 4 | 125/125 | Letztfassung belegt |
| Religion buddhistisch | Anlage 2 | 20005883 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40266267/NOR40266267.html) | BGBl. II Nr. 311/2024 | seit 14.11.2024 | 08.12.2026 12:35 | 12 | 110/110 | Letztfassung belegt |
| Religion buddhistisch | Anlage 3 | 20005883 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40266269/NOR40266269.html) | BGBl. II Nr. 311/2024 | seit 14.11.2024 | 08.12.2026 12:35 | 8 | 16/16 | Letztfassung belegt |
| Religion orthodox (Sekundarstufe I, PTS) | Anlage | 20006870 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40121086/NOR40121086.html) | BGBl. II Nr. 243/2010 | seit 01.09.2010 | 08.12.2026 12:35 | 5 | 117/117 | Letztfassung belegt |
| Religion orthodox (Volksschule) | Anlage | 20005887 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40100183/NOR40100183.html) | BGBl. II Nr. 248/2008 | seit 01.09.2008 | 08.12.2026 12:35 | 4 | 114/114 | Letztfassung belegt |
| Religion orientalisch-orthodox | Anlage 1 | 20003341 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40052061/NOR40052061.html) | BGBl. II Nr. 201/2004 | seit 11.05.2004 | 08.12.2026 12:35 | 13 | 173/173 | Letztfassung belegt |
| Religion orientalisch-orthodox | Anlage 2 | 20003341 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40052062/NOR40052062.html) | BGBl. II Nr. 201/2004 | seit 11.05.2004 | 08.12.2026 12:35 | 11 | 88/88 | Letztfassung belegt |
| Religion orientalisch-orthodox | Anlage 3 | 20003341 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40052063/NOR40052063.html) | BGBl. II Nr. 201/2004 | seit 11.05.2004 | 08.12.2026 12:35 | 11 | 85/85 | Letztfassung belegt |
| Religion orientalisch-orthodox | Anlage 4 | 20003341 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40252238/NOR40252238.html) | BGBl. II Nr. 96/2023 | seit 19.04.2023 | 08.12.2026 12:35 | 2 | 23/23 | Letztfassung belegt |
| Religion Freikirchen | Anlage 1 | 20008912 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40164285/NOR40164285.html) | BGBl. II Nr. 194/2014 | seit 07.08.2014 | 08.12.2026 12:35 | 4 | 502/502 | Letztfassung belegt |
| Religion Freikirchen | Anlage 2 | 20008912 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40164286/NOR40164286.html) | BGBl. II Nr. 194/2014 | seit 07.08.2014 | 08.12.2026 12:35 | 5 | 187/187 | Letztfassung belegt |
| Religion Freikirchen | Anlage 3 | 20008912 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40226199/NOR40226199.html) | BGBl. II Nr. 380/2020 | seit 01.09.2020 | 08.12.2026 12:35 | 9 | 155/155 | Letztfassung belegt |
| Religion islamisch | Anlage 2 | 20007378 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40130389/NOR40130389.html) | BGBl. II Nr. 234/2011 | seit 26.07.2011 | 08.12.2026 12:35 | 4 | 132/132 | Letztfassung belegt |
| Religion islamisch | Anlage 3 | 20007378 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40130390/NOR40130390.html) | BGBl. II Nr. 234/2011 | seit 26.07.2011 | 08.12.2026 12:35 | 4 | 208/208 | Letztfassung belegt |
| Religion islamisch | Anlage 4 | 20007378 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40130391/NOR40130391.html) | BGBl. II Nr. 234/2011 | seit 26.07.2011 | 08.12.2026 12:35 | 1 | 67/67 | Letztfassung belegt |
| Religion islamisch | Anlage 5 | 20007378 | [Anl. 5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40130392/NOR40130392.html) | BGBl. II Nr. 234/2011 | seit 26.07.2011 | 08.12.2026 12:35 | 4 | 50/50 | Letztfassung belegt |
| Religion islamisch | Anlage 6 | 20007378 | [Anl. 6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40130393/NOR40130393.html) | BGBl. II Nr. 234/2011 | seit 26.07.2011 | 08.12.2026 12:35 | 5 | 193/193 | Letztfassung belegt |
| Religion islamisch | Anlage 7 | 20007378 | [Anl. 7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40130394/NOR40130394.html) | BGBl. II Nr. 234/2011 | seit 26.07.2011 | 08.12.2026 12:35 | 8 | 537/537 | Letztfassung belegt |
| Religion neuapostolisch | Anlage | 20009528 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40180991/NOR40180991.html) | BGBl. II Nr. 108/2016 | seit 01.09.2016 | 08.12.2026 12:35 | 16 | 396/396 | Letztfassung belegt |
| Religion alevitisch | Anlage 1 | 20008767 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40160927/NOR40160927.html) | BGBl. II Nr. 14/2014 | seit 28.01.2014 | 08.12.2026 12:35 | 5 | 64/64 | Letztfassung belegt |
| Religion alevitisch | Anlage 2 | 20008767 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40160928/NOR40160928.html) | BGBl. II Nr. 14/2014 | seit 28.01.2014 | 08.12.2026 12:35 | 4 | 41/41 | Letztfassung belegt |
| Religion alevitisch | Anlage 3 | 20008767 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40170157/NOR40170157.html) | BGBl. II Nr. 89/2015 | seit 01.09.2015 | 08.12.2026 12:35 | 7 | 32/32 | Letztfassung belegt |
| Religion alevitisch | Anlage 4 | 20008767 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40170158/NOR40170158.html) | BGBl. II Nr. 89/2015 | seit 01.09.2015 | 08.12.2026 12:35 | 5 | 16/16 | Letztfassung belegt |
| Religion alevitisch | Anlage 5 | 20008767 | [Anl. 5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40170159/NOR40170159.html) | BGBl. II Nr. 89/2015 | seit 01.09.2015 | 08.12.2026 12:35 | 10 | 38/38 | Letztfassung belegt |
| Religion katholisch (Sonderschule erhöhter Förderbedarf) | Anlage | 20009935 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40195187/NOR40195187.html) | BGBl. II Nr. 197/2017 | seit 01.09.2017 | 08.12.2026 12:35 | 1 | 344/344 | Letztfassung belegt |
| Religion im Lehrgang zur Ausbildung von Sportlehrern | Anlage A.1 | 10009845 | [Anl. 1/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40133295/NOR40133295.html) | BGBl. II Nr. 362/2011 | seit 01.10.2011 | 08.12.2026 12:35 | 5 | 43/43 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A2 | 10008944 | [Anl. 1/02](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234941/NOR40234941.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 112 | 968/968 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A2.1 | 10008944 | [Anl. 1/02.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234942/NOR40234942.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:35 | 85 | 734/734 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A4 | 10008944 | [Anl. 1/04](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234944/NOR40234944.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 166 | 870/870 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A4.1 | 10008944 | [Anl. 1/04.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234945/NOR40234945.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 151 | 849/849 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A5 | 10008944 | [Anl. 1/05](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234946/NOR40234946.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 58 | 602/602 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A5.1 | 10008944 | [Anl. 1/05.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234947/NOR40234947.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 44 | 342/342 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A5.2 | 10008944 | [Anl. 1/05.2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234948/NOR40234948.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 39 | 300/300 | Letztfassung belegt |
| HAK, Handelsschule | Anlage A6 | 10008944 | [Anl. 1/06](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234949/NOR40234949.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 58 | 600/600 (546 in verwiesener Anlage) | Letztfassung belegt |
| HAK, Handelsschule | Anlage A6.1 | 10008944 | [Anl. 1/06.1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234950/NOR40234950.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 36 | 272/272 (257 in verwiesener Anlage) | Letztfassung belegt |
| HAK, Handelsschule | Anlage A6.2 | 10008944 | [Anl. 1/06.2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234951/NOR40234951.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 39 | 300/300 (294 in verwiesener Anlage) | Letztfassung belegt |
| HAK, Handelsschule | Anlage B2B | 10008944 | [Anl. 2/02b](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40234953/NOR40234953.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 20 | 168/168 | Letztfassung belegt |
| HAK, Handelsschule | Anlage 2/01b (Text: pdf) | 10008944 | [Anl. 2/01b](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40241525/NOR40241525.html) | BGBl. II Nr. 1/2022 | seit 04.01.2022 | 08.12.2026 12:36 | 35 | 317/317 (299 in verwiesener Anlage) | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A12 | 20009369 | [Anl. 1/12](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235031/NOR40235031.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 42 | 410/410 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A13 | 20009369 | [Anl. 1/13](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235032/NOR40235032.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 36 | 298/298 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A6 | 20009369 | [Anl. 1/6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235025/NOR40235025.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 73 | 668/668 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage A7 | 20009369 | [Anl. 1/7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235026/NOR40235026.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 78 | 702/702 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage B4 | 20009369 | [Anl. 2/4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235036/NOR40235036.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 83 | 614/614 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage B5 | 20009369 | [Anl. 2/5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235037/NOR40235037.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 58 | 389/389 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C3 | 20009369 | [Anl. 3/3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235042/NOR40235042.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 94 | 671/671 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C5 | 20009369 | [Anl. 3/5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253876/NOR40253876.html) | BGBl. II Nr. 207/2023 | seit 01.09.2023 | 08.12.2026 12:36 | 43 | 271/271 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C6 | 20009369 | [Anl. 3/6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235045/NOR40235045.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 52 | 306/306 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage C7 | 20009369 | [Anl. 3/7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235046/NOR40235046.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 48 | 300/300 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage D2 | 20009369 | [Anl. 4/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40235048/NOR40235048.html) | BGBl. II Nr. 250/2021 | seit 01.09.2021 | 08.12.2026 12:36 | 64 | 235/235 | Letztfassung belegt |
| Humanberufliche Schulen | Anlage B4a (Text: pdf) | 20009369 | [Anl. 2/4a](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253879/NOR40253879.html) | BGBl. II Nr. 207/2023 | seit 01.09.2023 | 08.12.2026 12:36 | 66 | 615/615 (2 über Zwischenüberschrift) | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 2 | 20009628 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40250550/NOR40250550.html) | BGBl. II Nr. 2/2023 | seit 05.09.2022 | 08.12.2026 12:36 | 45 | 414/414 | Letztfassung belegt |
| Techn., gewerbl. und kunstgewerbl. Fachschulen | Anlage 2.1 | 20009628 | [Anl. 2/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40250551/NOR40250551.html) | BGBl. II Nr. 2/2023 | seit 05.09.2022 | 08.12.2026 12:36 | 25 | 332/332 | Letztfassung belegt |
| Sonderschulen | Anlage 1 | 20012709 | [Anl. 1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265814/NOR40265814.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 31 | 647/647 | Letztfassung belegt |
| Sonderschulen | Anlage 2 | 20012709 | [Anl. 2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265815/NOR40265815.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 51 | 994/994 | Letztfassung belegt |
| Sonderschulen | Anlage 3 | 20012709 | [Anl. 3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265816/NOR40265816.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 20 | 368/368 | Letztfassung belegt |
| Sonderschulen | Anlage 4 | 20012709 | [Anl. 4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265817/NOR40265817.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 1 | 117/117 | Letztfassung belegt |
| Sonderschulen | Anlage 5 | 20012709 | [Anl. 5](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265818/NOR40265818.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 3 | 145/145 | Letztfassung belegt |
| Sonderschulen | Anlage 6 | 20012709 | [Anl. 6](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265819/NOR40265819.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 1 | 58/58 | Letztfassung belegt |
| Sonderschulen | Anlage 7 | 20012709 | [Anl. 7](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40265820/NOR40265820.html) | BGBl. II Nr. 280/2024 | seit 01.09.2025 | 08.12.2026 12:36 | 1 | 42/42 | Letztfassung belegt |
| Volksschule | Anlage C 1 | 10009275 | [Anl. 3/1](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253200/NOR40253200.html) | BGBl. Nr. 134/1963 aufgehoben durch BGBl. II Nr. 280/2024 | 01.09.2023–31.08.2029 | 08.12.2026 12:36 | 32 | 510/510 | Letztfassung belegt |
| Volksschule | Anlage C 2 | 10009275 | [Anl. 3/2](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253201/NOR40253201.html) | BGBl. Nr. 134/1963 aufgehoben durch BGBl. II Nr. 280/2024 | 01.09.2023–31.08.2029 | 08.12.2026 12:36 | 14 | 428/428 | Letztfassung belegt |
| Volksschule | Anlage C 3 | 10009275 | [Anl. 3/3](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40253202/NOR40253202.html) | BGBl. Nr. 134/1963 aufgehoben durch BGBl. II Nr. 280/2024 | 01.09.2023–31.08.2029 | 08.12.2026 12:36 | 19 | 360/360 | Letztfassung belegt |
| Volksschule | Anlage C 4 | 10009275 | [Anl. 3/4](https://www.ris.bka.gv.at/Dokumente/Bundesnormen/NOR40226206/NOR40226206.html) | BGBl. Nr. 134/1963 aufgehoben durch BGBl. II Nr. 280/2024 | 01.09.2020–31.08.2029 | 08.12.2026 12:36 | 16 | 663/663 | Letztfassung belegt |
