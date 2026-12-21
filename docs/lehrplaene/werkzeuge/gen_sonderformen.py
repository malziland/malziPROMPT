"""Erzeugt daten/sonderformen.json: Sonderformen (Kolleg, Aufbaulehrgang, Schulen und Lehrgänge für Berufstätige)
der HAK/Handelsschule (10008944), der humanberuflichen Schulen (20009369) und der technischen Fachschulen (20009628).

Aufruf: python3 -I werkzeuge/gen_sonderformen.py QUELLEN daten/
Gliederung nach Semestern (Kompetenzmodulen): schulstufe und klasse sind null, das Feld semester nennt das Semester.
"""
import os, re, sys, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import basis_ergaenzung as B
from common import clean, titel_fach

Q, OUT = sys.argv[1], sys.argv[2]
KAT = B.PFLICHT + B.FREI + B.FOERDER   # alle Gegenstände: Pflicht, verbindliche Übungen, Freigegenstände, unverbindliche Übungen, Förderunterricht
SEM = list(range(1, 11))


def sem(n):
    return None, None, {'semester': n}


def sonderform(titel):
    t = titel.lower()
    if 'kolleg' in t:
        return 'Kolleg'
    if 'vorbereitungslehrgang' in t:
        return 'Vorbereitungslehrgang'
    if 'aufbaulehrgang' in t:
        return 'Aufbaulehrgang' + (' für Berufstätige' if 'berufstätige' in t else '')
    if 'berufstätige' in t:
        return 'Schule für Berufstätige'
    return 'Sonderform'


def ohne_stufenzeilen(r):
    """Stufenmarken, die bei Semester-Gliederung als Text durchrutschen („I. Jahrgang“), sind kein Thema."""
    for e in r:
        e['themen'] = [t for t in e['themen'] if not re.match(r'^(?:[IVX]+\.\s*Jahrgang|[IVX]+\. Jahrgang\s*[–-]\s*Kompetenzmodul \d+)\s*:?$', t)]
    return [e for e in r if e['themen']]


def verweis_auf(alle_eintraege, schluessel):
    """Gegenstand ohne eigenen Lehrstoff, Text „Wie im Lehrplan … (siehe Anlage X)“: Einträge aus Anlage X übernehmen."""
    def f(name, text, kat):
        m = re.search(r'Wie im (?:Unterrichtsgegenstand „([^“]+)“ im )?Lehrplan[^.]*?\((?:siehe )?Anlage ([A-Z]\d+(?:\.\d)?)\)', text)
        if not m:
            return []
        ziel_fach = m.group(1) or name
        quelle = [e for e in alle_eintraege if e[schluessel + '_bez'] == m.group(2) and e['fach'] == ziel_fach]
        out = []
        for e in quelle:
            x = {k: v for k, v in e.items() if not k.endswith('_bez')}
            x = json.loads(json.dumps(x))
            x['fach'] = name
            x['hinweis'] = 'Laut Lehrplan: „%s“ – Inhalt deshalb aus Anlage %s übernommen.' % (m.group(0)[:150], m.group(2))
            out.append(x)
        return out
    return f


alle = []
# ---------------- HAK / Handelsschule ----------------
L = B.zeilen(Q, '10008944')
an = B.anlagen(L, r'A[2456](\.\d)?|B2B')
hak = []
for a, b, bez, titel in an:
    original = re.sub(r'\s*I\. Allgemeines Bildungsziel.*$', '', titel, flags=re.I).strip()
    if bez == 'A6':
        original = 'Kolleg der Handelsakademie für Berufstätige'
    nm = re.sub(r'^Lehrplan (der|des) ', '', original, flags=re.I).strip()
    nm = re.sub(r'^Aufbaulehrganges', 'Aufbaulehrgang', re.sub(r'^Kollegs', 'Kolleg', nm))
    if bez == 'B2B':
        nm = 'Zweisemestriger Vorbereitungslehrgang für Berufstätige für den Eintritt in den III. Jahrgang der Handelsakademie für Berufstätige'
        original = 'Lehrplan des zweisemestrigen Vorbereitungslehrganges für Berufstätige für den Eintritt in den III. Jahrgang der Handelsakademie für Berufstätige'
    form = sonderform(nm)
    schulart = 'HAK'
    extra = {'fachrichtung': nm, 'sonderform': form}
    anl = 'Anlage %s (%s)' % (bez, original)
    r = B.lauf(L, a, b, 'Semester', schulart, sem, anl, '10008944', extra, SEM, kategorien=KAT,
               verweis=verweis_auf(hak, 'hak'))
    r = ohne_stufenzeilen(B.dedupe_eintraege(r, 'HAK ' + bez))
    for e in r:
        e['hak_bez'] = bez
    if not r:
        B.LOG.append('HAK %s (%s): keine Einträge' % (bez, nm))
    hak += r

# Handelsschule für Berufstätige: im RIS nur PDF-Anlage (BGBl. II Nr. 1/2022, Anlage 2/01b, im Text „Anlage B1B“).
P = B.pdf_zeilen(Q, 'II_1_2022_Anlage_2_01b.pdf')
URL_B1B = B.RIS + 'NOR40241525/II_1_2022_Anlage_2_01b.pdf'
r = B.lauf(P, 0, len(P), 'Semester', 'Fachschule', sem, 'Anlage 2/01b (Lehrplan der Handelsschule für Berufstätige; im Text „Anlage B1B“) – im RIS als PDF dokumentiert',
           '10008944', {'fachschule': 'Handelsschule für Berufstätige', 'sonderform': 'Schule für Berufstätige'}, [1, 2, 3, 4],
           url=URL_B1B, verweis=verweis_auf(hak, 'hak'), kategorien=KAT)
# Gegenstände, deren Semester-Abschnitte nur „Wie im Lehrplan der Handelsakademie für Berufstätige (Anlage A2)“ lauten
b1b = []
for e in r:
    if e['themen'] and all(re.match(r'^Wie im (Unterrichtsgegenstand „[^“]+“ im )?Lehrplan der Handelsakademie für Berufstätige', t) for t in e['themen']):
        m = re.search(r'Unterrichtsgegenstand „([^“]+)“', ' '.join(e['themen']))
        ziel = m.group(1) if m else e['fach']
        kopie = [x for x in hak if x['hak_bez'] == 'A2' and x['fach'] == ziel and x['semester'] == e['semester']]
        if not kopie:
            B.LOG.append('Handelsschule für Berufstätige: %s %s. Semester – Verweis auf A2 ohne Gegenstück' % (e['fach'], e['semester']))
        for k in kopie:
            x = json.loads(json.dumps({kk: v for kk, v in k.items() if kk != 'hak_bez'}))
            x['fach'] = e['fach']
            x['schulart'] = 'Fachschule'
            x.pop('fachrichtung', None)
            x['fachschule'] = 'Handelsschule für Berufstätige'
            x['quelle']['anlage'] = e['quelle']['anlage']
            x['quelle']['url'] = URL_B1B
            x['hinweis'] = 'Laut Anlage 2/01b: „%s“ – Inhalt deshalb aus Anlage A2 übernommen.' % e['themen'][0][:150]
            b1b.append(x)
    else:
        b1b.append(e)
for e in hak:
    e.pop('hak_bez', None)
alle += hak + ohne_stufenzeilen(b1b)

# ---------------- humanberufliche Schulen ----------------
L = B.zeilen(Q, '20009369')
an = B.anlagen(L, r'A6|A7|A12|A13|B4|B5|C[3567]|D2')
hum = []
for a, b, bez, titel in an:
    nm = re.sub(r'\s*I\. STUNDENTAFEL.*$', '', titel, flags=re.I).strip()
    nm = titel_fach(nm)
    form = sonderform(nm)
    schulart = 'HLW' if 'Wirtschaftliche Berufe' in nm else 'Höhere Lehranstalt (humanberuflich)'
    extra = {'lehranstalt': nm, 'sonderform': form} if schulart != 'HLW' else {'fachrichtung': nm, 'sonderform': form}
    anl = 'Anlage %s (%s)' % (bez, nm)
    r = B.lauf(L, a, b, 'Semester', schulart, sem, anl, '20009369', extra, SEM, kategorien=KAT)
    r = ohne_stufenzeilen(B.dedupe_eintraege(r, 'HUM ' + bez))
    if not r:
        B.LOG.append('HUM %s (%s): keine Einträge' % (bez, nm))
    hum += r
# B4a: im RIS nur PDF-Anlage (BGBl. II Nr. 207/2023)
P = B.pdf_zeilen(Q, 'II_207_2023_Anlage_B4a.pdf')
r = B.lauf(P, 0, len(P), 'Semester', 'Höhere Lehranstalt (humanberuflich)', sem,
           'Anlage B4a (Höhere Lehranstalt für Tourismus – Aufbaulehrgang für Berufstätige) – im RIS als PDF dokumentiert', '20009369',
           {'lehranstalt': 'Höhere Lehranstalt für Tourismus – Aufbaulehrgang für Berufstätige', 'sonderform': 'Aufbaulehrgang für Berufstätige'},
           SEM, url=B.RIS + 'NOR40253879/II_207_2023_Anlage_B4a.pdf', kategorien=KAT)
hum += ohne_stufenzeilen(B.dedupe_eintraege(r, 'HUM B4a'))
alle += hum

# ---------------- technische Fachschulen für Berufstätige ----------------
L = B.zeilen(Q, '20009628')
L = [x for l in L for x in (['## [ErlUeberschrL] Lehrstoff:', 'Kompetenzmodul ' + l.split('Kompetenzmodul ', 1)[1]]
                            if re.match(r'^## \[\w+\] Lehrstoff Kompetenzmodul \d', l) else [l])]
an = B.anlagen(L, r'2(\.1)?')
for a, b, bez, titel in an:
    if bez == '2':
        nm = 'alle technischen, gewerblichen und kunstgewerblichen Fachschulen für Berufstätige (gemeinsame Unterrichtsgegenstände)'
        anl = 'Anlage 2, Abschnitt V (Gemeinsame Unterrichtsgegenstände der Fachschulen für Berufstätige)'
    else:
        nm = 'Fachschule für Berufstätige für Mechatronik'
        anl = 'Anlage 2.1 (Lehrplan der Fachschule für Berufstätige für Mechatronik), Abschnitt VI'
    r = B.lauf(L, a, b, 'Semester', 'Fachschule', sem, anl, '20009628', {'fachschule': nm, 'sonderform': 'Schule für Berufstätige'}, SEM, kategorien=KAT)
    r = ohne_stufenzeilen(B.dedupe_eintraege(r, 'TFS ' + bez))
    if not r:
        B.LOG.append('TFS %s: keine Einträge' % bez)
    alle += r

B.schreiben(os.path.join(OUT, 'sonderformen.json'), alle)
B.log_schreiben('log_sonderformen.txt')
print('\n'.join(B.LOG[:80]))
