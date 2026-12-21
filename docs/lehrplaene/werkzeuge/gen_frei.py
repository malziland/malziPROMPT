"""Erzeugt daten/freigegenstaende_foerderung.json (Ergänzung 08.12.2026): Freigegenstände, unverbindliche Übungen,
Förderunterricht, Lehrplanzusätze Deutsch als Zweitsprache und Unterrichtsgegenstände der Deutschförderklassen aus den
Verordnungen, deren Pflichtgegenstände schon in den übrigen Dateien stehen:
  Volksschule (10009275 Anlage A), Mittelschule (20007850 Anlage 1), AHS (10008568 Anlage A),
  Polytechnische Schule (10010046 Anlage 1/PTS), HTL (20009288), HAK und Handelsschule (10008944),
  humanberufliche Schulen (20009369), technische, gewerbliche und kunstgewerbliche Fachschulen (20009628).
Die Sonderformen, BAfEP, land- und forstwirtschaftliche Schulen und Sonderschulen enthalten diese Gegenstände in
ihren eigenen Dateien.

Aufruf: python3 -I werkzeuge/gen_frei.py QUELLEN daten/
"""
import os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import basis_ergaenzung as B
import neu
import lp2023
from common import clean, titel_fach

Q, OUT = sys.argv[1], sys.argv[2]
NICHT_PFLICHT = ('Lehrplanzusatz', 'Freigegenstand', 'Unverbindliche Übung', 'Freigegenstand oder unverbindliche Übung',
                 'Förderunterricht', 'Deutschförderklasse')
KAT = B.FREI + B.FOERDER
# „Religion“ unter den Gegenständen der Deutschförderklasse ist nur ein Verweis auf die Religionslehrpläne
FN = lambda t: None if re.match(r'^RELIGION\b', t.strip(), re.I) else B.fachname(t)
alle = []


def anfang(L, rx, ab=0):
    return next(i for i in range(ab, len(L)) if re.match(rx, L[i]))


# ---------------- Volksschule, Mittelschule, AHS: Aufbau 2023 ----------------
L = B.zeilen(Q, '10009275')
a = anfang(L, r'^## \[Anlagenbez\] Anlage A$')
b = anfang(L, r'^## \[Anlagenbez\] Anlage C ?1', a)
n9 = anfang(L, r'^## \[UeberschrG1\] NEUNTER TEIL', a)
# Achter Teil: verbindliche Übungen der Vorschulstufe (in volksschule.json nicht enthalten)
vor = lp2023.lp23(L, a, n9, 'Anlage A (Lehrplan der Volksschule)', {}, 0, ([0], 'schulstufe'), 'Volksschule', '10009275',
                  start_kat='Verbindliche Übung')
vor = [e for e in vor if e['kategorie'] != 'Lehrplanzusatz']   # dort nur Verweis auf den Neunten Teil
for e in vor:
    e['hinweis'] = ((e.get('hinweis') or '') + ' Vorschulstufe (Achter Teil: verbindliche Übungen der Vorschulstufe).').strip()
alle += vor
alle += lp2023.lp23(L, n9, b, 'Anlage A (Lehrplan der Volksschule)', {}, 0, ([1, 2, 3, 4], 'schulstufe'),
                    'Volksschule', '10009275', behalten=lambda k: k in NICHT_PFLICHT)

L = B.zeilen(Q, '20007850')
a = anfang(L, r'^## \[Anlagenbez\] Anlage 1$')
b = anfang(L, r'^## \[Anlagenbez\] Anlage 2$', a)
alle += lp2023.lp23(L, a, b, 'Anlage 1 (Lehrplan der Mittelschule)', {}, 4, ([1, 2, 3, 4], 'klasse'),
                    'Mittelschule', '20007850', behalten=lambda k: k in NICHT_PFLICHT)

L = B.zeilen(Q, '10008568')
a = anfang(L, r'^## \[Anlagenbez\] Anlage A$')
b = anfang(L, r'^## \[Anlagenbez\] Anlage A/e', a)
alle += lp2023.lp23(L, a, b, 'Anlage A (Lehrplan der allgemeinbildenden höheren Schule)', {}, 4, ([1, 2, 3, 4], 'klasse'),
                    'AHS', '10008568', behalten=lambda k: k in NICHT_PFLICHT)

# ---------------- Polytechnische Schule ----------------
L = B.zeilen(Q, '10010046')
a0, b0, bez, titel = B.anlagen(L, r'1/PTS')[0]
a = anfang(L, r'^## \[UeberschrG1\] XVI\. BILDUNGS- UND LEHRAUFGABEN', a0)
r = B.lauf(L, a, b0, 'Klasse', 'Polytechnische Schule', lambda n: (9, 1, {}), 'Anlage 1/PTS (Lehrplan der Polytechnischen Schule)',
           '10010046', {}, [1], kategorien=KAT, default=1, fn=FN)
alle += B.dedupe_eintraege(r, 'PTS')

# ---------------- BHS und Fachschulen ----------------
jg = lambda n: (n + 8, n, {})


def bhs_lauf(L, a, b, wort, schulart, anl, gnr, extra, stufen, pdf=None, default=None):
    if pdf:
        nor, datei = pdf.split('/')
        P = B.pdf_zeilen(Q, datei)
        r = B.lauf(P, 0, len(P), wort, schulart, jg, anl + ' – im RIS als PDF dokumentiert', gnr, extra, stufen,
                   kategorien=KAT, url=B.RIS + pdf, default=default, fn=FN)
    else:
        r = B.lauf(L, a, b, wort, schulart, jg, anl, gnr, extra, stufen, kategorien=KAT, default=default, fn=FN)
    return B.dedupe_eintraege(r, anl)


# HTL
L = B.zeilen(Q, '20009288')
for a, b, bez, titel in B.anlagen(L, r'1(\.\d+)?', art=r'\w+'):   # Anlage 1.18 steht im RIS als Zwischenüberschrift
    if bez == '1':
        fr, anl = 'alle Fachrichtungen (gemeinsame Unterrichtsgegenstände)', 'Anlage 1, Abschnitt VI'
    else:
        m = re.search(r'LEHRANSTALT FÜR (.*?)(?: I\. STUNDENTAFEL.*)?$', titel)
        fr = titel_fach(m.group(1)) if m else titel
        anl = 'Anlage %s (Lehrplan der Höheren Lehranstalt für %s), Abschnitt VII' % (bez, fr)
    alle += bhs_lauf(L, a, b, 'Jahrgang', 'HTL', anl, '20009288', {'fachrichtung': fr}, [1, 2, 3, 4, 5])

# HAK, Handelsschule
L = B.zeilen(Q, '10008944')
PDF_HAK = {'A1.2': 'NOR40234937/II_191_2020_Anlage_A1EIB.pdf', 'A1.3': 'NOR40234938/II_191_2020_Anlage_A1KM.pdf',
           'A1.4': 'NOR40234939/II_191_2020_Anlage_A1IB.pdf', 'A1.5': 'NOR40234940/II_191_2020_Anlage_A1WR.pdf'}
for a, b, bez, titel in B.anlagen(L, r'A1(\.\d)?|A3|B1'):
    if bez == 'A1':
        fr = 'Handelsakademie (Basislehrplan)'
    elif bez == 'A3':
        fr = 'Zweisprachige Handelsakademie'
    elif bez == 'B1':
        alle += bhs_lauf(L, a, b, 'Klasse', 'Fachschule', 'Anlage B1 (Lehrplan der Handelsschule)', '10008944',
                         {'fachschule': 'Handelsschule'}, [1, 2, 3])
        continue
    else:
        m = re.search(r'Handelsakademie\s*[–-]\s*(.*)$', titel)
        fr = 'Handelsakademie – ' + (m.group(1) if m else bez)
    anl = 'Anlage %s (%s)' % (bez, re.sub(r'\s*I\. Allgemeines Bildungsziel.*$', '', titel)[:120] or fr)
    alle += bhs_lauf(L, a, b, 'Jahrgang', 'HAK', anl, '10008944', {'fachrichtung': fr}, [1, 2, 3, 4, 5], pdf=PDF_HAK.get(bez))

# humanberufliche Schulen
L = B.zeilen(Q, '20009369')
PDF_HUM = {'A10a': 'NOR40253874/II_51_2021_Anlage_A10a.pdf', 'C4a': 'NOR40253875/II_51_2021_Anlage_C4a.pdf',
           'A1a': 'NOR40253877/II_207_2023_Anlage_A1a.pdf', 'A5a': 'NOR40253878/II_207_2023_Anlage_A5a.pdf'}
for a, b, bez, titel in B.anlagen(L, r'[A-F]\d+[a-z]?'):
    nm0 = re.sub(r'\s*I\. STUNDENTAFEL.*$', '', titel, flags=re.I).strip()
    if bez == 'E3':
        nm0 = 'HÖHERE LEHRANSTALT FÜR PFLEGE UND SOZIALBETREUUNG'
    anl = 'Anlage %s (%s)' % (bez, titel_fach(nm0))
    pdf = PDF_HUM.get(bez)
    if bez in ('A5', 'A5a'):
        fr = 'Höhere Lehranstalt für wirtschaftliche Berufe (Grundform)' if bez == 'A5' else \
            'Zweisprachige Höhere Lehranstalt für wirtschaftliche Berufe (Deutsch/Slowenisch)'
        alle += bhs_lauf(L, a, b, 'Jahrgang', 'HLW', anl, '20009369', {'fachrichtung': fr}, [1, 2, 3, 4, 5], pdf=pdf)
    elif bez in ('A8', 'A9', 'A10', 'A10a', 'A11'):
        m = re.search(r'FACHRICHTUNG\s*„?([^“]+?)“?(?:\s+I\. STUNDENTAFEL.*)?$', titel)
        fr = 'HLW – Fachrichtung ' + (titel_fach(m.group(1).strip()) if m else bez)
        alle += bhs_lauf(L, a, b, 'Jahrgang', 'HLW', anl, '20009369', {'fachrichtung': fr}, [1, 2, 3, 4, 5], pdf=pdf)
    elif bez in ('B3', 'C2', 'C4', 'C4a', 'D1', 'E3', 'F1'):
        alle += bhs_lauf(L, a, b, 'Jahrgang', 'Höhere Lehranstalt (humanberuflich)', anl, '20009369',
                         {'lehranstalt': titel_fach(nm0)}, [1, 2, 3, 4, 5], pdf=pdf)
    elif bez in ('A1', 'A1a', 'A2', 'A3', 'A4', 'B1', 'B2', 'C1', 'E1', 'E2'):
        stufen = {'A1': [1], 'A1a': [1], 'A2': [1, 2]}.get(bez, [1, 2, 3])
        r = bhs_lauf(L, a, b, 'Klasse', 'Fachschule', anl, '20009369', {'fachschule': titel_fach(nm0)}, stufen, pdf=pdf,
                     default=1 if bez in ('A1', 'A1a') else None)
        if not r:
            r = bhs_lauf(L, a, b, 'Jahrgang', 'Fachschule', anl, '20009369', {'fachschule': titel_fach(nm0)}, stufen, pdf=pdf)
        alle += r

# technische, gewerbliche und kunstgewerbliche Fachschulen
L = B.zeilen(Q, '20009628')
for a, b, bez, titel in B.anlagen(L, r'1(\.\d+)?'):
    if bez == '1.9':
        continue    # Flugtechnik: eigene Datei
    if bez == '1':
        nm, anl = 'alle technischen, gewerblichen und kunstgewerblichen Fachschulen (gemeinsame Unterrichtsgegenstände)', 'Anlage 1, Abschnitt VII'
    else:
        m = re.search(r'LEHRPLAN DER (FACHSCHULE FÜR .*?)(?: mit Betriebspraxis| I\.| I\.1|$)', titel)
        nm = (titel_fach(m.group(1)) if m else titel).replace('Fachschule Für', 'Fachschule für')
        anl = 'Anlage %s (Lehrplan der %s), Abschnitt IX' % (bez, nm)
    alle += bhs_lauf(L, a, b, 'Klasse', 'Fachschule', anl, '20009628', {'fachschule': nm}, [1, 2, 3, 4])

B.schreiben(os.path.join(OUT, 'freigegenstaende_foerderung.json'), alle)
B.log_schreiben('log_frei.txt')
print('\n'.join(B.LOG[:80]))
