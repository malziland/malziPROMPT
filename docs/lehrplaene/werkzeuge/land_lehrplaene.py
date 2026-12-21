"""Landesrecht: Auswahl der Lehrpläne je Bundesland (Motoren, Schulen, Anlagenliste, Niederösterreich) (zu gen_land.py)."""
import os
from land_marken import m_alle, m_allein, m_ende, m_hoehe, m_nummer, m_text, m_ueber_kopf, m_unter_kopf


FS = 'Land- und forstwirtschaftliche Fachschule'
BS = 'Land- und forstwirtschaftliche Berufsschule'
NICHT_GETEILT = 'Der Lehrstoff ist im Lehrplan nicht auf Klassen bzw. Jahrgänge aufgeteilt.'

SEITE_STD = r'^([IVX]+\.\s|Anlage\b|Stundentafel)'
MOTOR = {
    'Burgenland': dict(marken=lambda: m_hoehe(13.5, ende_rx=r'^([IVX]+\.\s|Anlage\b|Stundentafel|Drei|Fachrichtung)')),
    'Niederösterreich': dict(marken=lambda: m_hoehe(12.6, 14.5, gross=True)),
    # NÖ D/3, D/4: Gegenstand in Großbuchstaben in Grundschrift („ETHIK“), allein in der Zeile
    'Niederösterreich-D': dict(marken=lambda: m_alle(m_hoehe(12.6, 14.5, gross=True),
                                                     m_allein(xmax=80, hmin=10.5, rx=r'^[A-ZÄÖÜ][A-ZÄÖÜß\s,/()–-]{2,}$', nicht_rx=r'^(?!)'))),
    # Burgenland, Anlagen 2 und 3 (2017): Gegenstand in Grundschrift unmittelbar über dem Tabellenkopf
    'Burgenland-2017': dict(marken=lambda: m_alle(
        m_hoehe(13.5, ende_rx=r'^([IVX]+\.\s|Anlage\b|Stundentafel|Drei|Fachrichtung)'),
        m_ueber_kopf(abstand=25, nicht_rx=r'^(Bildungs|Kompetenz|Die Schülerin|Schüler kann|[IVX]+\.\s|\.\.\.|…)'))),
    # Tirol, Anlage 2/4 (VBl. Nr. 69/2024): Gegenstandsnummer weiter eingerückt
    'Tirol-2/4': dict(marken=lambda: m_nummer(r'^\d+\.\d+\s+[A-ZÄÖÜ]', xmin=60, xmax=170, hmin=11), stufe=('haken', r'^Lehrstoff-$'),
                      band=(36, 16), links=28),
    'Kärnten': dict(marken=lambda: m_unter_kopf(), stufe=('spalte', r'^Schulstufe$'), band=(2, 2),
                    kopf_rx=r'^(Lehrstoff|Inhaltsdimension)\b'),
    'Salzburg': dict(marken=lambda: m_nummer(r'^\d+\.\d+\.?\s+[A-ZÄÖÜ]', xmin=190), band=(14, 14), links=32, rand='mitte', kik=True,
                     stufe=('text', r'aufgabe der (\d)\. Klasse')),
    'Tirol': dict(marken=lambda: m_nummer(r'^\d+\.\d+\s+[A-ZÄÖÜ]', xmin=60, xmax=140, hmin=11), stufe=('haken', r'^Lehrstoff-$'),
                  band=(36, 16), links=28),
    'Steiermark': dict(marken=lambda: m_alle(
        m_ueber_kopf(abstand=60, xmax=100, oberste=True,
                     nicht_rx=r'^([A-Z]{1,5}\s?\d|Gliede|Der/die|Die Schülerin|kann|Ein Aufsteigen|[IVX]+\.\s)'),
        m_ende(r'^(Teil \d|Stundentafel|Inhalt)', 12)), band=(25, 20)),
    'Oberösterreich': dict(marken=lambda: m_alle(
        m_allein(xmax=100, kat=False, nicht_rx=r'^(Bildungs|Kompetenz|Die Schülerin|Der Schüler|Lehrstoff|Didakt|Querverb|'
                                                r'Lernaufgabe|Stundentafel|Allgemein|Ausbildungsschwerpunkt|Fachrichtung)'),
        m_hoehe(9.5, 10.5, ende_rx=r'^(Stundentafel|Fachrichtung |Allgemeines Bildungsziel|Allgemeine didaktische|Anlage|Sonderform|\(|'
                                   r'Hinweise|Abkürzungen|Bildungsziel)',
                nicht_rx=r'^(Ausbildungsschwerpunkt|…|\.\.\.|[A-ZÄÖÜ][a-zäöü-]+ [a-zäöü-]+$)'),
        m_text(r'^Soziale und personale Kompetenzen$'),
        m_text(r'^Ausbildungsschwerpunkt', 9.5, praefix='Ausbildungsschwerpunkt')), band=(14, 14), links=50, rand='mitte'),   # zentrierte Köpfe: Spalte beginnt ~40 pt links vom Kopf
    'Vorarlberg': dict(marken=lambda: m_nummer(r'^\d+\.\d+(\.\d+)?\.?\s+[A-ZÄÖÜ]', xmax=60, hmin=11.5, abschnitt_kat='Pflichtgegenstand'),
                       kopf_rx=r'^Inhaltsdimension', stufe=('haken', r'^Jahrgang'), band=(4, 14)),
}


def fs(art, dauer, fr, plus8=True, jahre=None, name=None):
    """Kurzform für eine Schule: Schulart, Name, Fachrichtung, Schulstufe = Klasse + 8 (wenn an die 8. Schulstufe anschließend)."""
    return {'schulart': art, 'fachschule': name or '%s, Fachrichtung %s' % (dauer, fr), 'fachrichtung': fr,
            'plus8': plus8, 'jahre': jahre}


# Jede Zeile: Land, Gesetzesnummer, LrKons-Dokument, PDF (relativ zu QUELLEN/land/), Anlage, Schule(n);
# 'teile' = [(ab Seite (0-basiert), Schule)] für PDFs mit mehreren Lehrplänen.
K = 'Kärnten_20000290/lgbl/70_2023_Anlage_'
LEHRPLAENE = [
    # --- Burgenland: LGBl. Nr. 76/2017 idF 76/2021, Anlagen 1–5 ---------------------------------------------
    ('Burgenland', '20001157', 'LBG40024101', 'Burgenland_20001157/LBG40024101_LGBl_76-2021_Anlage_1_sig.pdf', 'Anlage 1',
     fs(FS, 'Drei- und vierjährige Landwirtschaftliche Fachschule', 'Landwirtschaft')),
    ('Burgenland', '20001157', 'LBG40019725', 'Burgenland_20001157/LBG40019725_LGBl_76-2017_Anlage_2_sig.pdf', 'Anlage 2',
     fs(FS, 'Drei- und vierjährige Landwirtschaftliche Fachschule', 'Landwirtschaft mit Wein-, Obst-, Pflanzen- und Gemüsebau')
     | {'motor': 'Burgenland-2017'}),
    ('Burgenland', '20001157', 'LBG40019726', 'Burgenland_20001157/LBG40019726_LGBl_76-2017_Anlage_3_sig.pdf', 'Anlage 3',
     fs(FS, 'Drei- und vierjährige Landwirtschaftliche Fachschule', 'Weinbau und Kellerwirtschaft') | {'motor': 'Burgenland-2017'}),
    ('Burgenland', '20001157', 'LBG40024102', 'Burgenland_20001157/LBG40024102_LGBl_76-2021_Anlage_4_sig.pdf', 'Anlage 4',
     fs(FS, 'Drei- und vierjährige Landwirtschaftliche Fachschule', 'Pferdewirtschaft')),
    ('Burgenland', '20001157', 'LBG40024103', 'Burgenland_20001157/LBG40024103_LGBl_76-2021_Anlage_5_sig.pdf', 'Anlage 5',
     fs(FS, 'Drei- und vierjährige Landwirtschaftliche Fachschule', 'Landwirtschaft mit Schwerpunkt Ökowirtschaft')),
    # --- Kärnten: Anl. 1 der K-LSchV verweist auf die Anlagen zu LGBl. Nr. 70/2023 ---------------------------
    ('Kärnten', '20000290', 'LKT40018353', K + 'A_1.pdf', 'Anlage A/1', fs(BS, 'Landwirtschaftliche Berufsschule', 'Landwirtschaft', False)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'A_2.pdf', 'Anlage A/2', fs(BS, 'Landwirtschaftliche Berufsschule', 'Betriebs- und Haushaltsmanagement', False)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'A_3.pdf', 'Anlage A/3', fs(BS, 'Landwirtschaftliche Berufsschule', 'Gartenbau', False)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_1.pdf', 'Anlage B/1', fs(FS, 'Dreijährige Landwirtschaftliche Fachschule', 'Landwirtschaft', jahre=3)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_1a.pdf', 'Anlage B/1a', fs(FS, 'Dreijährige landwirtschaftliche Fachschule', 'Pferdewirtschaft', jahre=3)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_1b.pdf', 'Anlage B/1b', fs(FS, 'Dreijährige landwirtschaftliche Fachschule Goldbrunnhof', 'Landwirtschaft', jahre=3)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_2.pdf', 'Anlage B/2', fs(FS, 'Dreijährige landwirtschaftliche Fachschule', 'Betriebs- und Haushaltsmanagement', jahre=3)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_3.pdf', 'Anlage B/3', fs(FS, 'Vierjährige landwirtschaftliche Fachschule A-HAK', 'Landwirtschaft', jahre=4)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_3a.pdf', 'Anlage B/3a', fs(FS, 'Vierjährige landwirtschaftliche Fachschule', 'Pferdewirtschaft', jahre=4)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_5.pdf', 'Anlage B/5', fs(FS, 'Vierjährige landwirtschaftliche Fachschule', 'Gartenbau', jahre=4)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_6.pdf', 'Anlage B/6', fs(FS, 'Fachschule für Erwachsene', 'Landwirtschaft', False)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_7.pdf', 'Anlage B/7', fs(FS, 'Fachschule für Erwachsene', 'Betriebs- und Haushaltsmanagement', False)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_8.pdf', 'Anlage B/8', fs(FS, 'Dreijährige landwirtschaftliche Fachschule', 'Gartenbau', jahre=3)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_9.pdf', 'Anlage B/9', fs(FS, 'Fachschule für Erwachsene', 'Pferdewirtschaft', False)),
    ('Kärnten', '20000290', 'LKT40018353', K + 'B_10.pdf', 'Anlage B/10', fs(FS, 'Fachschule für Erwachsene', 'Gartenbau', False)),
    # --- Salzburg: LGBl. Nr. 73/2015, Anlagen 1–4 -------------------------------------------------------------
    ('Salzburg', '20000971', 'LSB40017518', 'Salzburg_20000971/LSB40017518_Anlage_1.pdf', 'Anlage 1',
     fs(BS, 'Landwirtschaftliche Berufsschule', 'Gartenbau', False)),
    ('Salzburg', '20000971', 'LSB40017521', 'Salzburg_20000971/LSB40017521_Anlage_2.pdf', 'Anlage 2',
     fs(FS, 'Dreijährige Landwirtschaftliche Fachschule', 'Landwirtschaft', jahre=3)),
    ('Salzburg', '20000971', 'LSB40017520', 'Salzburg_20000971/LSB40017520_Anlage_3.pdf', 'Anlage 3',
     fs(FS, 'Dreijährige Landwirtschaftliche Fachschule', 'Ländliches Betriebs- und Haushaltsmanagement', jahre=3)),
    ('Salzburg', '20000971', 'LSB40017522', 'Salzburg_20000971/LSB40017522_Anlage_4.pdf', 'Anlage 4',
     fs(FS, 'Dreijährige Landwirtschaftliche Fachschule', 'Pferdewirtschaft', jahre=3)),
    # --- Tirol: VBl. Tirol Nr. 72/2023 (idF Nr. 69/2024) --------------------------------------------------------
    ('Tirol', '20000950', 'LTI40049336', 'Tirol_20000950/LTI40049336_Anlage_1.pdf', 'Anlage 1/0',
     fs(BS, 'Land- und forstwirtschaftliche Berufsschulen', 'alle Fachrichtungen (gemeinsame Lehrplanbestimmungen)', False)),
    ('Tirol', '20000950', 'LTI40049337', 'Tirol_20000950/LTI40049337_Anlage_2.pdf', 'Anlage 1/1',
     fs(BS, 'Fachberufsschule', 'Forstwirtschaft', False)),
    ('Tirol', '20000950', 'LTI40049338', 'Tirol_20000950/LTI40049338_Anlage_3.pdf', 'Anlage 1/2',
     fs(BS, 'Fachberufsschule', 'Gartenbau', False)),
    ('Tirol', '20000950', 'LTI40049339', 'Tirol_20000950/LTI40049339_Anlage_4.pdf', 'Anlage 2/0',
     fs(FS, 'Land- und forstwirtschaftliche Fachschulen', 'alle Fachrichtungen (gemeinsame Lehrplanbestimmungen)', jahre=3)),
    ('Tirol', '20000950', 'LTI40049340', 'Tirol_20000950/LTI40049340_Anlage_5.pdf', 'Anlage 2/1',
     fs(FS, 'Landwirtschaftliche Fachschule', 'Landwirtschaft', jahre=3)),
    ('Tirol', '20000950', 'LTI40049341', 'Tirol_20000950/LTI40049341_Anlage_6.pdf', 'Anlage 2/2',
     fs(FS, 'Landwirtschaftliche Fachschule', 'Ländliches Betriebs- und Haushaltsmanagement', jahre=3)),
    ('Tirol', '20000950', 'LTI40049342', 'Tirol_20000950/LTI40049342_Anlage_7.pdf', 'Anlage 2/3',
     fs(FS, 'Landwirtschaftliche Fachschule', 'Pferdewirtschaft', jahre=3)),
    ('Tirol', '20000950', 'LTI40050981', 'Tirol_20000950/LTI40050981_Anlage_69_Landw_LehrplanVO_Anlage.pdf', 'Anlage 2/4',
     fs(FS, 'Fachschule für Erwachsene', 'Landwirtschaft', False) | {'motor': 'Tirol-2/4'}),
    # --- Steiermark: LGBl. Nr. 64/2010 idF 117/2024 (A4) bzw. 72/2024 (B11); A4 und B11 enthalten mehrere Lehrpläne --
    ('Steiermark', '20000347', 'LST40033252', 'Steiermark_20000347/LST40033252_5025.01-08_AnlA4.pdf', 'Anlage A4', {'teile': [
        (0, fs(FS, '', '', name='3- und 4-jährige Fachschule für Land- und Ernährungswirtschaft und 3- und 5-jährige Fachschule für '
                                 'Land- und Ernährungswirtschaft (verschränkte Form)', jahre=None) | {'fachrichtung': 'Land- und Ernährungswirtschaft',
                                                                                                    'teil': 'Teil 1 und 2'}),
        (85, fs(FS, '', '', name='Vierjährige Fachschule für Land- und Ernährungswirtschaft in Kombination mit der höheren Lehranstalt '
                                  'für Pflege und Sozialbetreuung und dem Schwerpunkt Green Care') | {'fachrichtung': 'Land- und Ernährungswirtschaft',
                                                                                                    'teil': 'Teil 3'}),
        (133, fs(FS, '', '', False, name='1-jährige weiterführende Fachschule für Land- und Ernährungswirtschaft')
         | {'fachrichtung': 'Land- und Ernährungswirtschaft', 'teil': 'Teil 4'})]}),
    ('Steiermark', '20000347', 'LST40032842', 'Steiermark_20000347/LST40032842_5025.01-08_AnlB11.pdf', 'Anlage B11', {'teile': [
        (0, fs(FS, '', '', name='3-jährige Fachschule für Land- und Forsttechnik') | {'fachrichtung': 'Land- und Forsttechnik', 'teil': 'Teil 1'}),
        (75, fs(FS, '', '', name='3-jährige Fachschule für Land- und Forsttechnik, Mehrberufliche Ausbildung Metallbearbeitung')
         | {'fachrichtung': 'Land- und Forsttechnik', 'teil': 'Teil 2'}),
        (119, fs(FS, '', '', name='3- und 4-jährige Fachschule für Land- und Forstwirtschaft') | {'fachrichtung': 'Land- und Forstwirtschaft', 'teil': 'Teil 3'}),
        (182, fs(FS, '', '', False, name='Weiterführende, zweijährige Fachschule für Gartenbau') | {'fachrichtung': 'Gartenbau', 'teil': 'Teil 4'}),
        (218, fs(FS, '', '', False, name='1-jährige weiterführende Fachschule für Land- und Forstwirtschaft')
         | {'fachrichtung': 'Land- und Forstwirtschaft', 'teil': 'Teil 5'}),
        (248, fs(FS, '', '', False, name='Weiterführende, zweijährige Fachschule für Feldgemüsebau') | {'fachrichtung': 'Feldgemüsebau', 'teil': 'Teil 6'})]}),
    # --- Oberösterreich: Anlage 2 (LGBl. Nr. 71/2018), Anlagen B2–B8; Seitenbereiche aus den Kopfzeilen „Anlage B…“ --
    ('Oberösterreich', '10000559', 'LOO40019184', 'Oberösterreich_10000559/LOO40019184_ob_2018_071_anlage.pdf', 'Anlage 2', {'teile': [
        (9, fs(FS, '', '', name='Land- und forstwirtschaftliche Fachschulen, alle Fachrichtungen (Anlage B2: Soziale und personale Kompetenzen)')
         | {'fachrichtung': 'alle Fachrichtungen', 'teil': 'Anlage B2'}),
        (16, None),
        (21, fs(FS, '', '', name='Land- und forstwirtschaftliche Fachschulen, alle Fachrichtungen (Anlage B4: Allgemeinbildung und Unternehmensführung)')
         | {'fachrichtung': 'alle Fachrichtungen', 'teil': 'Anlage B4'}),
        (44, fs(FS, '', '', name='Land- und forstwirtschaftliche Fachschule, Fachrichtung Landwirtschaft') | {'fachrichtung': 'Landwirtschaft', 'teil': 'Anlage B5'}),
        (81, fs(FS, '', '', name='Land- und forstwirtschaftliche Fachschule, Fachrichtung Ländliches Betriebs- und Haushaltsmanagement')
         | {'fachrichtung': 'Ländliches Betriebs- und Haushaltsmanagement', 'teil': 'Anlage B6'}),
        (150, fs(FS, '', '', name='Land- und forstwirtschaftliche Fachschule, Fachrichtung Gartenbau') | {'fachrichtung': 'Gartenbau', 'teil': 'Anlage B7'}),
        (162, fs(FS, '', '', name='Land- und forstwirtschaftliche Fachschule, Fachrichtung Pferdewirtschaft') | {'fachrichtung': 'Pferdewirtschaft', 'teil': 'Anlage B8'})]}),
    # --- Vorarlberg: BDVBl. Nr. 5/2021 idF 8/2024 ------------------------------------------------------------
    ('Vorarlberg', '20001658', 'LVB40044022', 'Vorarlberg_20001658/LVB40044022_Anlage.pdf', 'Anlage',
     fs(FS, 'Landwirtschaftliche Fachschule', 'Landwirtschaft', jahre=3)),
    ('Vorarlberg', '20001659', 'LVB40044023', 'Vorarlberg_20001659/LVB40044023_Anlage.pdf', 'Anlage',
     fs(FS, 'Landwirtschaftliche Fachschule für Berufstätige', 'Landwirtschaft', False)),
    ('Vorarlberg', '20001660', 'LVB40044026', 'Vorarlberg_20001660/LVB40044026_Anlage.pdf', 'Anlage',
     fs(FS, 'Landwirtschaftliche Fachschule', 'Ländliche Hauswirtschaft', jahre=3)),
    ('Vorarlberg', '20001661', 'LVB40044028', 'Vorarlberg_20001661/LVB40044028_Anlage.pdf', 'Anlage',
     fs(FS, 'Landwirtschaftliche Fachschule für Berufstätige', 'Feldgemüsebau', False)),
]

NOE = [  # Anlage, Datei-Kennung, Schule
    ('A/1', 'A_01', BS, 'Landwirtschaftliche Berufsschule', 'Landwirtschaft'),
    ('A/2', 'A_02', BS, 'Landwirtschaftliche Berufsschule', 'Betriebs- und Haushaltsmanagement'),
    ('A/3', 'A_03', BS, 'Landwirtschaftliche Berufsschule', 'Feldgemüsebau'),
    ('A/4', 'A_04', BS, 'Landwirtschaftliche Berufsschule', 'Obstbau und Obstverwertung'),
    ('A/5', 'A_05', BS, 'Landwirtschaftliche Berufsschule', 'Pferdewirtschaft'),
    ('A/6', 'A_06', BS, 'Landwirtschaftliche Berufsschule', 'Geflügelwirtschaft'),
    ('A/7', 'A_07', BS, 'Landwirtschaftliche Berufsschule', 'Bienenwirtschaft'),
    ('A/8', 'A_08', BS, 'Landwirtschaftliche Berufsschule', 'Biomasseproduktion und land- und forstwirtschaftliche Bioenergiegewinnung'),
    ('A/9', 'A_09', BS, 'Landwirtschaftliche Berufsschule', 'Weinbau einschließlich Kellerwirtschaft'),
    ('A/10', 'A_10', BS, 'Landwirtschaftliche Berufsschule', 'Gartenbau'),
    ('B/1', 'B_01', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Landwirtschaft'),
    ('B/2', 'B_02', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Betriebs- und Haushaltsmanagement'),
    ('B/3', 'B_03', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Feldgemüsebau'),
    ('B/4', 'B_04', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Obstbau und Obstverwertung'),
    ('B/5', 'B_05', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Fischereiwirtschaft'),
    ('B/6', 'B_06', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Pferdewirtschaft'),
    ('B/7', 'B_07', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Geflügelwirtschaft'),
    ('B/8', 'B_08', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Bienenwirtschaft'),
    ('B/9', 'B_09', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Biomasseproduktion und land- und forstwirtschaftliche Bioenergiegewinnung'),
    ('B/10', 'B_10', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Weinbau einschließlich Kellerwirtschaft'),
    ('B/11', 'B_11', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Forstwirtschaft'),
    ('B/12', 'B_12', BS, 'Landwirtschaftliche Berufsschule Anschlusslehre', 'Landwirtschaftliche Lagerhaltung'),
    ('C/1', 'C1', FS, 'Schulpflichtersetzende Fachschule', 'Landwirtschaft'),
    ('C/1a', 'C1a', FS, 'Schulpflichtersetzende Fachschule', 'Landwirtschaft mit dem bedeutsamen Fachgebiet Kleintierhaltung'),
    ('C/1b', 'C1b_', FS, 'Schulpflichtersetzende Fachschule', 'Landwirtschaft mit dem bedeutsamen Fachgebiet Einzelhandel'),
    ('C/1c', 'C1c', FS, 'Schulpflichtersetzende Fachschule', 'Landwirtschaft mit dem bedeutsamen Fachgebiet Lebensmitteltechnik'),
    ('C/2', 'C2', FS, 'Schulpflichtersetzende Fachschule', 'Betriebs- und Haushaltsmanagement'),
    ('C/2a', 'C2a', FS, 'Schulpflichtersetzende Fachschule', 'Betriebs- und Haushaltsmanagement mit dem bedeutsamen Fachgebiet Tourismus'),
    ('C/2b', 'C2b', FS, 'Schulpflichtersetzende Fachschule', 'Betriebs- und Haushaltsmanagement mit dem bedeutsamen Fachgebiet Eco Design'),
    ('C/2c', 'C2c', FS, 'Schulpflichtersetzende Fachschule', 'Betriebs- und Haushaltsmanagement mit dem bedeutsamen Fachgebiet Einzelhandel'),
    ('C/2d', 'C2d', FS, 'Schulpflichtersetzende Fachschule', 'Betriebs- und Haushaltsmanagement für Sozialbetreuungsberufe im ländlichen Raum'),
    ('C/2e', 'C2e', FS, 'Schulpflichtersetzende Fachschule', 'Betriebs- und Haushaltsmanagement mit dem bedeutsamen Fachgebiet Lebensmitteltechnik'),
    ('C/3', 'C3', FS, 'Schulpflichtersetzende Fachschule', 'Gartenbau'),
    ('C/4', 'C4', FS, 'Schulpflichtersetzende Fachschule', 'Weinbau einschließlich Kellerwirtschaft'),
    ('C/5', 'C5', FS, 'Schulpflichtersetzende Fachschule', 'Pferdewirtschaft'),
    ('D/3', 'D3_', FS, 'Weiterführende Fachschule, Meisterinnen- und Meisterfachschule', 'Gartenbau'),
] + [('D/4', 'D4_FA_' + k, FS, 'Weiterführende Fachschule, Bauern- und Bäuerinnenschule', v) for k, v in [
    ('Betriebs-_und_Haushaltsmanagement', 'Betriebs- und Haushaltsmanagement'), ('Bienenwirtschaft', 'Bienenwirtschaft'),
    ('Biomasseproduktion_und_Bioenergiegewinnung', 'Biomasseproduktion und Bioenergiegewinnung'), ('Feldgemuesebau', 'Feldgemüsebau'),
    ('Fischereiwirtschaft', 'Fischereiwirtschaft'), ('Forstwirtschaft', 'Forstwirtschaft'), ('Gartenbau', 'Gartenbau'),
    ('Gefluegelhaltung', 'Geflügelhaltung'), ('Landwirtschaft', 'Landwirtschaft'), ('Obstbau_und_Obstverwertung', 'Obstbau und Obstverwertung'),
    ('Pferdewirtschaft', 'Pferdewirtschaft'), ('Weinbau_einschliesslich_Kellerwirtschaft_neu', 'Weinbau einschließlich Kellerwirtschaft')]]


def noe_eintraege(quellen):
    import glob as _g
    out = []
    for anl, kenn, art, schule, fr in NOE:
        p = _g.glob(os.path.join(quellen, 'land', 'Niederösterreich_20001353', 'LNO*_Anlage_%s.pdf' % kenn))
        if len(p) != 1:
            raise SystemExit('NÖ-Anlage %s nicht eindeutig: %s' % (anl, p))
        did = os.path.basename(p[0]).split('_')[0]
        out.append(('Niederösterreich', '20001353', did, os.path.relpath(p[0], os.path.join(quellen, 'land')), 'Anlage ' + anl,
                    fs(art, schule, fr, plus8=(art == FS and anl.startswith('C'))) | ({'motor': 'Niederösterreich-D'} if anl.startswith('D') else {})))
    return out
