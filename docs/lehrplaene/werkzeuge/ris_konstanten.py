"""Prüfung gegen das RIS: Adressen, Gesetzesnummern, Religions-Bekanntmachungen und geprüfte Novellen (zu ris_pruefen.py)."""
import os

HIER = os.path.dirname(os.path.abspath(__file__))
OGD = 'https://data.bka.gv.at/ris/api/v2.6/Bundesrecht'
DOK = 'https://www.ris.bka.gv.at/Dokumente/Bundesnormen/%s/%s.html'
GELTEND = 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=%s'
UA = {'User-Agent': 'Mozilla/5.0 (Lehrplan-Pruefung, Python urllib)'}

GESETZE = {
    '10009275': 'Volksschule', '20007850': 'Mittelschule', '10008568': 'AHS', '10010046': 'Polytechnische Schule',
    '20009625': 'Berufsschule', '20009288': 'HTL', '10008944': 'HAK, Handelsschule',
    '20009369': 'Humanberufliche Schulen', '20009628': 'Techn., gewerbl. und kunstgewerbl. Fachschulen',
    '10009684': 'Bewegung und Sport',
    # Ergänzung 08.12.2026
    '20009603': 'Höhere land- und forstwirtschaftliche Lehranstalten', '20009968': 'Forstfachschule',
    '20009623': 'Bildungsanstalten für Elementar- und Sozialpädagogik', '20009975': 'Kollegs der Bildungsanstalten',
    '20012287': 'Aufbaulehrgang BAfEP', '20012333': 'Lehrgang BAfEP für Absolventen der BASOP',
    '20000090': 'Lehrgang für Inklusive Elementarpädagogik', '20011657': 'Lehrgang für Früherziehung',
    '10008880': 'Lehrgang für Inklusive Sozialpädagogik', '20012709': 'Sonderschulen',
}
# Ergänzung 08.12.2026: Lehrpläne für den Religionsunterricht (Bekanntmachungen nach § 2 Abs. 2 Religionsunterrichtsgesetz)
RELIGION = {
    '20003080': 'Religion katholisch (alle Schularten)', '20001606': 'Religion katholisch (Berufsvorbereitungsjahr)',
    '20009655': 'Religion katholisch (Lehrgang Inklusive Elementarpädagogik)', '20011124': 'Religion katholisch (Kolleg BHS)',
    '20009666': 'Religion katholisch (Kolleg BAfEP)', '20009669': 'Religion katholisch (Kolleg BASOP)',
    '20009665': 'Religion katholisch (BAfEP)', '20009664': 'Religion katholisch (BASOP)',
    '20009936': 'Religion katholisch (Polytechnische Schule)', '20009503': 'Religion katholisch (AHS-Oberstufe)',
    '20009935': 'Religion katholisch (Sonderschule erhöhter Förderbedarf)',
    '20010867': 'Religion evangelisch (alle Schularten)', '20001986': 'Religion evangelisch (HS, AHS-Unterstufe)',
    '20001732': 'Religion evangelisch (Berufsvorbereitungslehrgang)', '20009660': 'Religion evangelisch (AHS-Oberstufe)',
    '20006276': 'Religion evangelisch (BMHS, Fachschule päd. Assistenzberufe)',
    '20009533': 'Religion orthodox (AHS-Oberstufe, BMHS)', '20006870': 'Religion orthodox (Sekundarstufe I, PTS)',
    '20005887': 'Religion orthodox (Volksschule)', '20003341': 'Religion orientalisch-orthodox',
    '20007378': 'Religion islamisch', '20008767': 'Religion alevitisch', '20005883': 'Religion buddhistisch',
    '20008912': 'Religion Freikirchen', '20009528': 'Religion neuapostolisch',
    '10009666': 'Religion Kirche Jesu Christi der Heiligen der Letzten Tage',
    '10009845': 'Religion im Lehrgang zur Ausbildung von Sportlehrern',
}
GESETZE.update(RELIGION)
# Religion: RIS-Text nennt die Anlagen nur „Anlage“, das RIS zählt sie als Anl. 1, Anl. 2 …
RELIGION_ANLAGE_OHNE_NUMMER = {'20006276'}
# Verordnungen mit einer einzigen, unnummerierten Anlage: RIS-Dokumentbezeichnung
EINZEL_ANLAGE = {'20009968': 'Anl. 1', '20012287': 'Anl. 1', '20012333': 'Anl. 1', '20000090': 'Anl. 1',
                 '20011657': 'Art. 1 Anl. 1'}
# Statisch verwiesene, außer Kraft getretene RIS-Dokumente (Text gilt kraft Verweises einer geltenden Anlage)
STATISCH = {'NOR40090648': '20009628', 'NOR40165909': '20009628'}
PDF_GESETZ = {'II_191_2020': '10008944', 'II_1_2022': '10008944', 'II_207_2023': '20009369', 'II_51_2021': '20009369',
              'BGBLA_2015_II_340': '20009369'}

# Geprüfte Novellen für Anlagen, deren Text nur als PDF (Kundmachungsstand) oder aus der Stammfassung kommt.
# kette: Fassungskette der Anlage im RIS (Novellen in zeitlicher Folge), die vollständig gelesen wurde.
# Jede Novelle nach dem Textstand ist mit Fundstelle und Inhalt beschrieben.
_ETHIK = 'nur Religion/Ethik (Stundentafel-Zeile, Fußnote, eingefügter Unterabschnitt Ethik; Ethik als eigene Einträge aus dem RIS-HTML erfasst)'
NACHWEIS = {
    ('10008944', 'Anl. 1/01.2'): dict(art='pdf', datei='II_191_2020_Anlage_A1EIB.pdf', stand='BGBl. II Nr. 191/2020',
        kette=['BGBl. II Nr. 393/2020', 'BGBl. II Nr. 250/2021'],
        geprueft={'BGBl. II Nr. 393/2020': 'Art. 1 Z 29: nur neue Anlagenbezeichnung A1.2 (vorher A1EIB)',
                  'BGBl. II Nr. 250/2021': 'Art. 3 Z 10–13: ' + _ETHIK}),
    ('10008944', 'Anl. 1/01.3'): dict(art='pdf', datei='II_191_2020_Anlage_A1KM.pdf', stand='BGBl. II Nr. 191/2020',
        kette=['BGBl. II Nr. 393/2020', 'BGBl. II Nr. 250/2021'],
        geprueft={'BGBl. II Nr. 393/2020': 'Art. 1 Z 30: nur neue Anlagenbezeichnung A1.3 (vorher A1KM)',
                  'BGBl. II Nr. 250/2021': 'Art. 3 Z 14–17: ' + _ETHIK}),
    ('10008944', 'Anl. 1/01.4'): dict(art='pdf', datei='II_191_2020_Anlage_A1IB.pdf', stand='BGBl. II Nr. 191/2020',
        kette=['BGBl. II Nr. 393/2020', 'BGBl. II Nr. 250/2021'],
        geprueft={'BGBl. II Nr. 393/2020': 'Art. 1 Z 31: nur neue Anlagenbezeichnung A1.4 (vorher A1IB)',
                  'BGBl. II Nr. 250/2021': 'Art. 3 Z 18–21: ' + _ETHIK}),
    ('10008944', 'Anl. 1/01.5'): dict(art='pdf', datei='II_191_2020_Anlage_A1WR.pdf', stand='BGBl. II Nr. 191/2020',
        kette=['BGBl. II Nr. 393/2020', 'BGBl. II Nr. 250/2021'],
        geprueft={'BGBl. II Nr. 393/2020': 'Art. 1 Z 32: nur neue Anlagenbezeichnung A1.5 (vorher A1WR)',
                  'BGBl. II Nr. 250/2021': 'Art. 3 Z 22–25: ' + _ETHIK}),
    ('20009369', 'Anl. 1/10a'): dict(art='pdf', datei='II_51_2021_Anlage_A10a.pdf', stand='BGBl. II Nr. 51/2021',
        kette=['BGBl. II Nr. 51/2021', 'BGBl. II Nr. 207/2023'],
        geprueft={'BGBl. II Nr. 207/2023': 'Art. 1 Z 7–9: ' + _ETHIK}),
    ('20009369', 'Anl. 3/4a'): dict(art='pdf', datei='II_51_2021_Anlage_C4a.pdf', stand='BGBl. II Nr. 51/2021',
        kette=['BGBl. II Nr. 51/2021', 'BGBl. II Nr. 207/2023'],
        geprueft={'BGBl. II Nr. 207/2023': 'Art. 1 Z 11–13: ' + _ETHIK}),
    ('20009369', 'Anl. 1/5a'): dict(art='pdf', datei='II_207_2023_Anlage_A5a.pdf', stand='BGBl. II Nr. 207/2023',
        kette=['BGBl. II Nr. 207/2023'], geprueft={}),
    ('20009369', 'Anl. 1/1a'): dict(art='pdf', datei='II_207_2023_Anlage_A1a.pdf', stand='BGBl. II Nr. 207/2023',
        kette=['BGBl. II Nr. 207/2023'], geprueft={}),
    # Sonderformen (Ergänzung 08.12.2026): Das PDF ist selbst die einzige Fassung der Anlage.
    ('10008944', 'Anl. 2/01b'): dict(art='pdf', datei='II_1_2022_Anlage_2_01b.pdf', stand='BGBl. II Nr. 1/2022',
        kette=['BGBl. II Nr. 1/2022'], geprueft={}),
    ('20009369', 'Anl. 2/4a'): dict(art='pdf', datei='II_207_2023_Anlage_B4a.pdf', stand='BGBl. II Nr. 207/2023',
        kette=['BGBl. II Nr. 207/2023'], geprueft={}),
    # Fachschule für Flugtechnik: Anl. 1/9 (240/2016) verweist statisch auf BGBl. II Nr. 205/2007 Anlagen 1 und 1.1.8.
    ('20009628', 'Anl. 1/9'): dict(
        art='statisch', stand='BGBl. II Nr. 240/2016',
        kette=['BGBl. II Nr. 240/2016', 'BGBl. II Nr. 250/2021'],
        verweis='Siehe die Anlagen 1 und 1.1.8 der Verordnung über die Lehrpläne für technische, gewerbliche und '
                'kunstgewerbliche Fachschulen, BGBl. II Nr. 205/2007, in der Fassung der Verordnung BGBl. II Nr. 170/2011 und '
                'der Bekanntmachung BGBl. II Nr. 284/2014',
        dokumente={'NOR40090648': ('Anl. 1/1.8', '01.09.2007', '31.08.2019'),
                   'NOR40165909': ('Anl. 1', '12.11.2014', '31.08.2019')},
        geprueft={'BGBl. II Nr. 250/2021': 'Art. 2 Z 44–46: Ethik und Religion/Ethik in der Stundentafel; der Verweis auf '
                  '205/2007 Anlagen 1 und 1.1.8 bleibt',
                  'BGBl. II Nr. 170/2011': 'Art. 1 Z 3: in Anlage 1 nur das Zitat BGBl. Nr. 37/1989 bei Bewegung und Sport; '
                  'Anlage 1.1.8 unverändert (einzige Fassung im RIS 01.09.2007–31.08.2019)',
                  'BGBl. II Nr. 284/2014': 'nur Lehrpläne für den katholischen Religionsunterricht'}),
}
_STF = {
    'BGBl. II Nr. 235/2019': 'Art. 4 Z %s: nur Stundentafel und Unterabschnitt Deutschförderklasse%s',
    'BGBl. II Nr. 395/2019': 'Art. 7: nur Abschnitt V (Lehrpläne für den Religionsunterricht), Unterabschnitt b',
    'BGBl. II Nr. 250/2021': 'Art. 4 Z %s: ' + _ETHIK,
}
for anl, bez, z235, extra, z250, abschnitt in [
        ('Anl. 1/5', 'A5', '12–14', ', dazu Unterabschnitt C Pflichtpraktikum („3 Monate“)', '14–16',
         'Abschnitt VI, A. Pflichtgegenstände, 7. Unternehmens- und Dienstleistungsmanagement'),
        ('Anl. 1/8', 'A8', '19–20', '', '23–25', 'Abschnitt VI, Englisch ab 2.3 und 3.1–3.4'),
        ('Anl. 4/1', 'D1', '47–48', '', '77–79', 'Abschnitt VI, 2.2, 2.3, 3.1 Naturwissenschaften, 3.2 Angewandte Mathematik')]:
    NACHWEIS[('20009369', anl)] = dict(
        art='stammfassung', datei='BGBl. II Nr. 340/2015 (authentisch, PDF)', stand='BGBl. II Nr. 340/2015',
        abschnitt=abschnitt,
        kette=['BGBl. II Nr. 340/2015', 'BGBl. II Nr. 235/2019', 'BGBl. II Nr. 395/2019', 'BGBl. II Nr. 250/2021'],
        geprueft={'BGBl. II Nr. 235/2019': _STF['BGBl. II Nr. 235/2019'] % (z235, extra),
                  'BGBl. II Nr. 395/2019': _STF['BGBl. II Nr. 395/2019'],
                  'BGBl. II Nr. 250/2021': _STF['BGBl. II Nr. 250/2021'] % z250})
