"""Erzeugt aus weiteren Bundes-Lehrplanverordnungen (Ergänzung 08.12.2026):
  daten/land_und_forstwirtschaft.json  Höhere land- und forstwirtschaftliche Lehranstalten (20009603), Forstfachschule (20009968)
  daten/bafep.json                     Bildungsanstalten für Elementar- und Sozialpädagogik mit Kollegs und Lehrgängen
                                       (20009623, 20009975, 20012287, 20012333, 20000090, 20011657, 10008880)
  daten/berufsvorbereitungsjahr.json   Berufsvorbereitungsjahr (10010046 Anlage 2/BVJ)
  daten/fachschule_flugtechnik.json    Fachschule für Flugtechnik (20009628 Anlage 1.9, statischer Verweis auf
                                       BGBl. II Nr. 205/2007 Anlagen 1 und 1.1.8)
Pflichtgegenstände, verbindliche Übungen, Freigegenstände, unverbindliche Übungen und Förderunterricht
(Feld kategorie).

Aufruf: python3 -I werkzeuge/gen_bundes.py QUELLEN daten/
"""
import os, re, sys, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import basis_ergaenzung as B
import bhs
from common import clean, titel_fach

Q, OUT = sys.argv[1], sys.argv[2]
ALLE_KAT = B.PFLICHT + B.FREI + B.FOERDER + ('Alternativer Pflichtgegenstand',)


def ganz(L):
    i = next(i for i, l in enumerate(L) if l.startswith('## [Anlagenbez] Anlage'))
    return i, len(L)


def ohne_stufenzeilen(r):
    for e in r:
        e['themen'] = [t for t in e['themen'] if not re.match(r'^(?:[IVX]+\.\s*Jahrgang|\d\. Klasse|\d+\. Semester)\b.{0,40}$', t)]
    return [e for e in r if e['themen']]


def jahrgang(offset):
    return lambda n: (n + offset if offset is not None else None, n, {})


def sem(n):
    return None, None, {'semester': n}


def gesamt(n):
    return None, None, {}


def kat_anpassen(r):
    """Kategorie aus der Überschrift „B. Alternative Pflichtgegenstände“ u. ä."""
    return r


# ---------------- Höhere land- und forstwirtschaftliche Lehranstalten ----------------
L = B.zeilen(Q, '20009603')
lfw = []
HLFS = {}
for a, b, bez, titel in B.anlagen(L, r'\d(\.\d+)?'):
    t = re.sub(r'\s*I\. STUNDENTAFEL.*$', '', titel).strip()
    if bez in ('1', '2'):
        fr = 'alle Fachrichtungen (gemeinsame Unterrichtsgegenstände)' if bez == '1' else 'alle Aufbaulehrgänge (gemeinsame Unterrichtsgegenstände)'
        anl = 'Anlage %s (Allgemeines Bildungsziel, didaktische Grundsätze, schulautonome Lehrplanbestimmungen und gemeinsame Unterrichtsgegenstände)' % bez
    else:
        m = re.search(r'(HÖHERE[N]? LEHRANSTALT FÜR .*)$', t)
        fr = titel_fach(re.sub(r'^HÖHEREN', 'HÖHERE', m.group(1))) if m else titel_fach(t)
        fr = fr.replace('Höhere Lehranstalt für', 'Höhere Lehranstalt für')
        anl = 'Anlage %s (%s)' % (bez, titel_fach(t))
    extra = {'fachrichtung': fr}
    aufbau = bez.startswith('2')
    if aufbau:
        extra['sonderform'] = 'Aufbaulehrgang'
    r = B.lauf(L, a, b, 'Jahrgang', 'Höhere land- und forstwirtschaftliche Lehranstalt', jahrgang(None if aufbau else 8), anl,
               '20009603', extra, [1, 2, 3, 4, 5], kategorien=ALLE_KAT, verweis=B.verweis_anlage(HLFS))
    r = ohne_stufenzeilen(B.dedupe_eintraege(r, 'HLFS ' + bez))
    for e in r:
        if e['quelle']['anlage'] != anl or e.get('fachrichtung') != fr:
            e['quelle']['anlage'] = anl
            e['fachrichtung'] = fr
            if aufbau:
                e['sonderform'] = 'Aufbaulehrgang'
                e['schulstufe'] = None
            else:
                e.pop('sonderform', None)
    HLFS[bez] = r
    if not r:
        B.LOG.append('HLFS %s: keine Einträge' % bez)
    lfw += r

# ---------------- Forstfachschule ----------------
L = B.zeilen(Q, '20009968')
a, b = ganz(L)
r = B.lauf(L, a, b, 'Klasse', 'Fachschule (land- und forstwirtschaftlich, Bundesschule)', jahrgang(8),
           'Anlage (Lehrplan der zweijährigen Forstfachschule)', '20009968', {'fachschule': 'Zweijährige Forstfachschule'}, [1, 2],
           kategorien=ALLE_KAT)
lfw += ohne_stufenzeilen(B.dedupe_eintraege(r, 'Forstfachschule'))
B.schreiben(os.path.join(OUT, 'land_und_forstwirtschaft.json'), lfw)

# ---------------- Bildungsanstalten für Elementar- und Sozialpädagogik ----------------
baf = []
L = B.zeilen(Q, '20009623')
for a, b, bez, titel in B.anlagen(L, r'[12]'):
    schulart = 'Bildungsanstalt für Elementarpädagogik' if bez == '1' else 'Bildungsanstalt für Sozialpädagogik'
    r = B.lauf(L, a, b, 'Jahrgang', schulart, jahrgang(8), 'Anlage %s (Lehrplan der %s)' % (bez, schulart), '20009623', {}, [1, 2, 3, 4, 5],
               kategorien=ALLE_KAT)
    baf += ohne_stufenzeilen(B.dedupe_eintraege(r, schulart))

L = B.zeilen(Q, '20009975')
for a, b, bez, titel in B.anlagen(L, r'[123]'):
    nm = {'1': 'Kolleg der Bildungsanstalt für Elementarpädagogik',
          '2': 'Kolleg der Bildungsanstalt für Elementarpädagogik (einschließlich der Qualifikation für Hortpädagogik)',
          '3': 'Kolleg der Bildungsanstalt für Sozialpädagogik'}[bez]
    schulart = 'Bildungsanstalt für Sozialpädagogik' if bez == '3' else 'Bildungsanstalt für Elementarpädagogik'
    r = B.lauf(L, a, b, 'Semester', schulart, sem, 'Anlage %s (Lehrplan: %s)' % (bez, nm), '20009975',
               {'lehrgang': nm, 'sonderform': 'Kolleg'}, list(range(1, 9)), kategorien=ALLE_KAT)
    baf += ohne_stufenzeilen(B.dedupe_eintraege(r, nm))

for gnr, nm, form, schulart in [
        ('20012287', 'Aufbaulehrgang der Bildungsanstalt für Elementarpädagogik (einschließlich des Aufbaulehrgangs für Berufstätige)',
         'Aufbaulehrgang', 'Bildungsanstalt für Elementarpädagogik'),
        ('20012333', 'Lehrgang der Bildungsanstalt für Elementarpädagogik für Absolventinnen und Absolventen der Bildungsanstalt für Sozialpädagogik',
         'Lehrgang', 'Bildungsanstalt für Elementarpädagogik'),
        ('20000090', 'Lehrgang für Inklusive Elementarpädagogik (einschließlich Lehrgänge für Berufstätige)', 'Lehrgang',
         'Bildungsanstalt für Elementarpädagogik'),
        ('20011657', 'Lehrgang für Früherziehung (einschließlich des Lehrgangs für Berufstätige)', 'Lehrgang',
         'Bildungsanstalt für Elementarpädagogik'),
        ('10008880', 'Lehrgang für Inklusive Sozialpädagogik (einschließlich Lehrgänge für Berufstätige)', 'Lehrgang',
         'Bildungsanstalt für Sozialpädagogik')]:
    L = B.zeilen(Q, gnr)
    # „A. Pflichtgegenstände, Verbindliche Übungen“ ist der Abschnitt der Pflichtgegenstände (die verbindlichen Übungen folgen als A.2)
    L = [l.replace('Pflichtgegenstände, Verbindliche Übungen', 'Pflichtgegenstände') if l.startswith('## ') else l for l in L]
    a, b = ganz(L)
    bez = re.match(r'^## \[Anlagenbez\] (Anlage\s*[IVX0-9.]*)', L[a]).group(1).strip()
    anl = '%s (Lehrplan: %s)' % (bez, nm)
    r = B.lauf(L, a, b, 'Semester', schulart, sem, anl, gnr, {'lehrgang': nm, 'sonderform': form}, list(range(1, 9)),
               kategorien=ALLE_KAT, kinds=('UeberschrG1', 'ErlUeberschrZ', 'UeberschrG2') if gnr == '10008880' else ('UeberschrG1', 'ErlUeberschrZ'))
    if not r:
        # ohne Semestergliederung: Lehrstoff gilt für den ganzen Lehrgang (Aufteilung schulautonom)
        r = B.lauf(L, a, b, 'Semester', schulart, gesamt, anl, gnr, {'lehrgang': nm, 'sonderform': form}, [1],
                   kategorien=ALLE_KAT, default=1)
        for e in r:
            e['hinweis'] = 'Lehrstoff ohne Aufteilung auf Semester; die Aufteilung erfolgt laut Lehrplan durch schulautonome Lehrplanbestimmungen.'
    r = ohne_stufenzeilen(B.dedupe_eintraege(r, nm))
    if not r:
        B.LOG.append('%s: keine Einträge' % nm)
    baf += r
B.schreiben(os.path.join(OUT, 'bafep.json'), baf)

# ---------------- Berufsvorbereitungsjahr ----------------
L = B.zeilen(Q, '10010046')
a, b, bez, titel = B.anlagen(L, r'2/BVJ')[0]
a = next(i for i in range(a, b) if L[i].startswith('## [UeberschrG1] XVII. BILDUNGS- UND LEHRAUFGABEN'))
b = next((i for i in range(a, b) if L[i].startswith('## [UeberschrG1] Artikel II')), b)   # Bekanntmachung nach der Anlage
r = B.lauf(L, a, b, 'Klasse', 'Berufsvorbereitungsjahr', gesamt, 'Anlage 2/BVJ (Lehrplan für das Berufsvorbereitungsjahr)', '10010046',
           {}, [1], kategorien=ALLE_KAT, default=1)
for e in r:
    e['hinweis'] = 'Berufsvorbereitungsjahr der Sonderschule (einjährig); der Lehrplan teilt den Lehrstoff nicht auf Schulstufen auf.'
B.schreiben(os.path.join(OUT, 'berufsvorbereitungsjahr.json'), ohne_stufenzeilen(B.dedupe_eintraege(r, 'BVJ')))

# ---------------- Fachschule für Flugtechnik ----------------
# 20009628 Anlage 1.9 verweist statisch auf BGBl. II Nr. 205/2007 Anlagen 1 und 1.1.8 (in der Fassung 170/2011 und 284/2014).
# Text: RIS-Dokumente dieser Fassung (Bundesrecht konsolidiert, Gesetzesnummer 20005430): Anl. 1/1.8 NOR40090648
# (einzige Fassung 01.09.2007–31.08.2019) und Anl. 1 NOR40165909 (Fassung 12.11.2014–31.08.2019).
flug = []
for nor, datei, nm, anl in [
        ('NOR40090648', 'nor_NOR40090648.txt', 'Fachschule für Flugtechnik',
         'Anlage 1.9 (Lehrplan der Fachschule für Flugtechnik): verweist auf BGBl. II Nr. 205/2007 Anlage 1.1.8'),
        ('NOR40165909', 'nor_NOR40165909.txt', 'Fachschule für Flugtechnik (gemeinsame Unterrichtsgegenstände nach Anlage 1 der Verordnung BGBl. II Nr. 205/2007)',
         'Anlage 1.9 (Lehrplan der Fachschule für Flugtechnik): verweist auf BGBl. II Nr. 205/2007 Anlage 1, Abschnitt V')]:
    L = open(os.path.join(Q, 'gf', datei), encoding='utf-8').read().split('\n')
    a = next((i for i, l in enumerate(L) if l.startswith('## [Anlagenbez]')), 0)
    r = B.lauf(L, a, len(L), 'Klasse', 'Fachschule', jahrgang(8), anl, '20009628', {'fachschule': 'Fachschule für Flugtechnik'}, [1, 2, 3, 4],
               kategorien=ALLE_KAT, url=B.RIS + '%s/%s.html' % (nor, nor))
    for e in r:
        e['hinweis'] = ('Lehrstoff laut Anlage 1.9 der Verordnung BGBl. II Nr. 240/2016 aus der Verordnung BGBl. II Nr. 205/2007 '
                        '(Fassung BGBl. II Nr. 170/2011 und Bekanntmachung BGBl. II Nr. 284/2014); Text aus dem RIS-Dokument %s dieser Fassung.' % nor)
    flug += ohne_stufenzeilen(B.dedupe_eintraege(r, 'Flugtechnik ' + nor))
B.schreiben(os.path.join(OUT, 'fachschule_flugtechnik.json'), flug)

B.log_schreiben('log_bundes.txt')
print('\n'.join(x for x in B.LOG if 'ohne Stufengliederung' not in x)[:6000])
print(sum(1 for x in B.LOG if 'ohne Stufengliederung' in x), 'Abschnitte ohne Stufengliederung (siehe Protokoll)')
