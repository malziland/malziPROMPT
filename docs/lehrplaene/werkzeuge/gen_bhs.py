"""Erzeugt htl.json, hak.json, hlw.json, fachschule.json (BMS) aus den RIS-Volltexten."""
import sys, re, os, json
sys.path.insert(0, os.path.dirname(__file__))
from common import *
import bhs
import stundentafel
import pdflines
from bhs_anlagen import LOG, PRUEF, PDFDIR, aus_stamm, dedupe_eintraege, fachname_bhs, anlagen, lauf, pdf_anlage, pruefen

OUT = sys.argv[1]

# ---------------- HTL ----------------
L = lines_of('20009288')
BG_HTL = 'BGBl. II Nr. 262/2015 (zuletzt geändert durch BGBl. II Nr. 2/2023)'
htl = []
an = anlagen(L, r'1(\.\d+)?')
for (a, b, bez, titel) in an:
    if bez == '1':
        fr = 'alle Fachrichtungen (gemeinsame Unterrichtsgegenstände)'
        anl = 'Anlage 1, Abschnitt VI (Bildungs- und Lehraufgaben sowie Lehrstoffe der gemeinsamen Unterrichtsgegenstände)'
    else:
        m = re.search(r'LEHRANSTALT FÜR (.*?)(?: I\. STUNDENTAFEL.*)?$', titel)
        fr = titel_fach(m.group(1)) if m else titel
        fr = fr.replace('–', '–')
        anl = 'Anlage %s (Lehrplan der Höheren Lehranstalt für %s), Abschnitt VII' % (bez, fr)
    r = lauf(L, a, b, 'Jahrgang', 'HTL', 8, BG_HTL, anl, '20009288', {'fachrichtung': fr}, [1, 2, 3, 4, 5],
             fachname=lambda t: (titel_fach(t) + ' (fachrichtungsspezifische Ergänzung zu Anlage 1)') if (bez != '1' and t.strip().upper() in ('ANGEWANDTE MATHEMATIK', 'NATURWISSENSCHAFTEN', 'ANGEWANDTE INFORMATIK')) else fachname_bhs(t))
    if not r:
        LOG.append('HTL Anlage %s (%s): keine Eintraege' % (bez, fr))
    pruefen(L, a, b, r + ([e for e in htl if e['fachrichtung'].startswith('alle')] if bez != '1' else []), 'HTL %s %s' % (bez, fr))
    htl += r
schreiben(os.path.join(OUT, 'htl.json'), htl)
HTL_AN = [(bez, titel) for (a, b, bez, titel) in an]

# ---------------- HAK / HAS ----------------
L = lines_of('10008944')
BG_HAK = 'BGBl. Nr. 895/1994 idF BGBl. II Nr. 209/2014 (zuletzt geändert durch BGBl. II Nr. 1/2022)'
hak = []
an_hak = anlagen(L, r'A\d+(\.\d+)?|B\d+[A-Z]?|2/01b')
for (a, b, bez, titel) in an_hak:
    if bez == 'A1':
        fr = 'Handelsakademie (Basislehrplan)'
    elif re.fullmatch(r'A1\.\d', bez):
        m = re.search(r'Handelsakademie\s*[–-]\s*(.*)$', titel)
        fr = 'Handelsakademie – ' + (m.group(1) if m else bez)
    elif bez == 'A3':
        fr = 'Zweisprachige Handelsakademie'
    else:
        continue
    anl = 'Anlage %s (%s)' % (bez, re.sub(r'\s*I\. Allgemeines Bildungsziel.*$', '', titel)[:120] or fr)
    PDF_HAK = {'A1.2': 'NOR40234937/II_191_2020_Anlage_A1EIB.pdf', 'A1.3': 'NOR40234938/II_191_2020_Anlage_A1KM.pdf',
               'A1.4': 'NOR40234939/II_191_2020_Anlage_A1IB.pdf', 'A1.5': 'NOR40234940/II_191_2020_Anlage_A1WR.pdf'}
    hak_a1 = [e for e in hak if e['fachrichtung'] == 'Handelsakademie (Basislehrplan)']
    def verweis_a1(name, text):
        if re.search(r'Anlage A1\b', text):
            return [e for e in hak_a1 if e['fach'] == name]
        return []
    if bez == 'A3':
        r = lauf(L, a, b, 'Jahrgang', 'HAK', 8, BG_HAK, anl, '10008944', {'fachrichtung': fr}, [1, 2, 3, 4, 5], fachname=fachname_bhs, verweis=verweis_a1)
    elif bez in PDF_HAK:
        r = pdf_anlage(PDF_HAK[bez], L, a, b, 'Jahrgang', 'HAK', 8, BG_HAK, anl, '10008944', {'fachrichtung': fr}, [1, 2, 3, 4, 5])
    else:
        r = lauf(L, a, b, 'Jahrgang', 'HAK', 8, BG_HAK, anl, '10008944', {'fachrichtung': fr}, [1, 2, 3, 4, 5], fachname=fachname_bhs)
    if not r:
        LOG.append('HAK Anlage %s (%s): keine Eintraege' % (bez, fr))
    pruefen(L, a, b, r, 'HAK %s %s' % (bez, fr))
    hak += r
schreiben(os.path.join(OUT, 'hak.json'), hak)
HAK_AN = [(bez, titel) for (a, b, bez, titel) in an_hak]

# Handelsschule (BMS) -> fachschule.json
fs = []
for (a, b, bez, titel) in an_hak:
    if bez == 'B1':
        r = lauf(L, a, b, 'Klasse', 'Fachschule', 8, BG_HAK, 'Anlage B1 (Lehrplan der Handelsschule)', '10008944',
                 {'fachschule': 'Handelsschule'}, [1, 2, 3], fachname=fachname_bhs)
        if not r:
            LOG.append('Handelsschule B1: keine Eintraege')
        fs += r

# ---------------- humanberufliche Schulen ----------------
L = lines_of('20009369')
BG_HUM = 'BGBl. II Nr. 340/2015 (zuletzt geändert durch BGBl. II Nr. 207/2023)'
hlw = []
hum_hoeher = []
an_hum = anlagen(L, r'[A-F]\d+[a-z]?')
NAMEN = {}
for (a, b, bez, titel) in an_hum:
    NAMEN[bez] = titel
    PDF_HUM = {'A10a': 'NOR40253874/II_51_2021_Anlage_A10a.pdf', 'C4a': 'NOR40253875/II_51_2021_Anlage_C4a.pdf',
               'A1a': 'NOR40253877/II_207_2023_Anlage_A1a.pdf', 'A5a': 'NOR40253878/II_207_2023_Anlage_A5a.pdf'}
    nm0 = re.sub(r'\s*I\. STUNDENTAFEL.*$', '', titel, flags=re.I).strip()
    if bez == 'E3':
        nm0 = 'HÖHERE LEHRANSTALT FÜR PFLEGE UND SOZIALBETREUUNG'
    def lauf_h(wort, schulart, extra, stufen, default=None):
        anl = 'Anlage %s (%s)' % (bez, titel_fach(nm0))
        if bez in PDF_HUM:
            return pdf_anlage(PDF_HUM[bez], L, a, b, wort, schulart, 8, BG_HUM, anl, '20009369', extra, stufen, default=default)
        return lauf(L, a, b, wort, schulart, 8, BG_HUM, anl, '20009369', extra, stufen, fachname=fachname_bhs, default=default)
    if bez in ('A5', 'A5a'):
        fr = 'Höhere Lehranstalt für wirtschaftliche Berufe (Grundform)' if bez == 'A5' else 'Zweisprachige Höhere Lehranstalt für wirtschaftliche Berufe (Deutsch/Slowenisch)'
        r = lauf_h('Jahrgang', 'HLW', {'fachrichtung': fr}, [1, 2, 3, 4, 5])
        r = dedupe_eintraege(r, 'HLW ' + bez)
        if bez == 'A5':
            r = aus_stamm(r, 'A5', '1154396', {'Unternehmens- und Dienstleistungsmanagement'}, {'fachrichtung': fr}, 'Jahrgang', 'HLW', [1, 2, 3, 4, 5],
                          'Abschnitt VI Unterabschnitt 7 (Unternehmens- und Dienstleistungsmanagement); stattdessen sind 5.3 bis 6.2 doppelt wiedergegeben')
        if not r:
            LOG.append('HLW Anlage %s: keine Eintraege' % bez)
        pruefen(L, a, b, r, 'HUM %s' % bez)
        hlw += r
    elif bez in ('A8', 'A9', 'A10', 'A10a', 'A11'):
        m = re.search(r'FACHRICHTUNG\s*„?([^“]+?)“?(?:\s+I\. STUNDENTAFEL.*)?$', titel)
        fr = 'HLW – Fachrichtung ' + (titel_fach(m.group(1).strip()) if m else bez)
        r = lauf_h('Jahrgang', 'HLW', {'fachrichtung': fr}, [1, 2, 3, 4, 5])
        if bez == 'A8':
            # Konsolidierte Fassung im RIS bricht in 2.2 Englisch ab und springt zu 3.5; fehlende Teile aus der Stammfassung
            FEHLT = {'Englisch', 'Zweite Lebende Fremdsprache', 'Globalwirtschaft, Wirtschaftsgeografie und Volkswirtschaft',
                     'Betriebswirtschaft und Projektmanagement', 'Rechnungswesen und Controlling', 'Recht'}
            r = [e for e in r if e['fach'] not in FEHLT]
            P = pdflines.umwandeln(open(os.path.join(PDFDIR, 'stamm340_A8.txt'), encoding='utf-8').read())
            r2 = lauf(P, 0, len(P), 'Jahrgang', 'HLW', 8, 'BGBl. II Nr. 340/2015 (Stammfassung, Anlage A8)',
                      'Anlage A8, Abschnitt VI – aus der authentischen Stammfassung (PDF), weil die konsolidierte Fassung im RIS diese Unterabschnitte nicht enthält',
                      '20009369', {'fachrichtung': fr}, [1, 2, 3, 4, 5], fachname=lambda t: (fachname_bhs(t) if fachname_bhs(t) in FEHLT else None))
            for e in r2:
                e['quelle']['url'] = 'https://ogd.ris.bka.gv.at/Dokumente/BgblAuth/BGBLA_2015_II_340/COO_2026_100_2_1154399.pdf'
                e['quelle']['fassung'] = 'Stammfassung BGBl. II Nr. 340/2015 (authentisch, PDF); spätere Änderungen an diesen Unterabschnitten nicht geprüft'
                e['hinweis'] = 'In der konsolidierten Fassung im RIS (Fassung vom 05.12.2026) fehlt Anlage A8 Abschnitt VI ab 2.2 Englisch (nach I. Jahrgang, Bildungs- und Lehraufgabe) bis einschließlich 3.4 Recht; Inhalt deshalb aus der Stammfassung.'
            LOG.append('HLW A8 aus Stammfassung ergaenzt: %s' % sorted(set(e['fach'] for e in r2)))
            r += r2
        if not r:
            LOG.append('HLW Anlage %s: keine Eintraege' % bez)
        pruefen(L, a, b, r, 'HUM %s' % bez)
        hlw += r
    elif bez in ('B3', 'C2', 'C4', 'C4a', 'D1', 'E3', 'F1'):
        r = lauf_h('Jahrgang', 'Höhere Lehranstalt (humanberuflich)', {'lehranstalt': titel_fach(nm0)}, [1, 2, 3, 4, 5])
        r = dedupe_eintraege(r, bez)
        if bez == 'D1':
            r = aus_stamm(r, 'D1', '1154414', {'Naturwissenschaften', 'Angewandte Mathematik'}, {'lehranstalt': titel_fach(nm0)}, 'Jahrgang', 'Höhere Lehranstalt (humanberuflich)', [1, 2, 3, 4, 5],
                          'Abschnitt VI Unterabschnitt 3 (3.1 Naturwissenschaften, 3.2 Angewandte Mathematik); stattdessen sind 2.2 und 2.3 doppelt wiedergegeben')
        if not r:
            LOG.append('Humanberufliche hoehere Lehranstalt %s: keine Eintraege' % bez)
        pruefen(L, a, b, r, 'HUM %s' % bez)
        hum_hoeher += r
    elif bez in ('A1', 'A1a', 'A2', 'A3', 'A4', 'B1', 'B2', 'C1', 'E1', 'E2'):
        nm = titel_fach(nm0) if nm0 else bez
        stufen = {'A1': [1], 'A1a': [1], 'A2': [1, 2]}.get(bez, [1, 2, 3])
        r = lauf_h('Klasse', 'Fachschule', {'fachschule': nm}, stufen, default=1 if bez in ('A1', 'A1a') else None)
        if not r:
            # manche Fachschulen gliedern nach Jahrgang
            r = lauf_h('Jahrgang', 'Fachschule', {'fachschule': nm}, stufen)
        if not r:
            LOG.append('Fachschule Anlage %s (%s): keine Eintraege' % (bez, nm))
        pruefen(L, a, b, r, 'HUM %s' % bez, nst=None if bez in ('A1', 'A1a', 'A2') else len(stufen))
        fs += r
# ---------------- technische, gewerbliche und kunstgewerbliche Fachschulen ----------------
L = lines_of('20009628')
BG_TFS = 'BGBl. II Nr. 240/2016 (zuletzt geändert durch BGBl. II Nr. 2/2023)'
an_tfs = anlagen(L, r'1(\.\d+)?')
TFS_AN = []
for (a, b, bez, titel) in an_tfs:
    if bez == '1':
        nm = 'alle technischen, gewerblichen und kunstgewerblichen Fachschulen (gemeinsame Unterrichtsgegenstände)'
        anl = 'Anlage 1, Abschnitt VII (Bildungs- und Lehraufgaben sowie Lehrstoffe der gemeinsamen Unterrichtsgegenstände)'
    else:
        m = re.search(r'LEHRPLAN DER (FACHSCHULE FÜR .*?)(?: mit Betriebspraxis| I\.| I\.1|$)', titel)
        nm = titel_fach(m.group(1)) if m else titel
        nm = nm.replace('Fachschule Für', 'Fachschule für')
        anl = 'Anlage %s (Lehrplan der %s), Abschnitt IX' % (bez, nm)
    TFS_AN.append((bez, nm))
    if bez == '1.9':
        LOG.append('Technische Fachschule Anlage 1.9 (Flugtechnik): verweist auf BGBl. II Nr. 205/2007 Anlage 1.1.8')
        continue
    r = lauf(L, a, b, 'Klasse', 'Fachschule', 8, BG_TFS, anl, '20009628', {'fachschule': nm}, [1, 2, 3, 4], fachname=fachname_bhs)
    r = dedupe_eintraege(r, 'TFS ' + bez)
    if not r:
        LOG.append('Technische Fachschule Anlage %s (%s): keine Eintraege' % (bez, nm))
    pruefen(L, a, b, r + ([e for e in fs if e.get('fachschule', '').startswith('alle technischen')] if bez != '1' else []), 'TFS %s %s' % (bez, nm), nst=4)
    fs += r

schreiben(os.path.join(OUT, 'hlw.json'), hlw)
schreiben(os.path.join(OUT, 'humanberufliche_hoehere_lehranstalten.json'), hum_hoeher)

json.dump({'htl': HTL_AN, 'hak': HAK_AN, 'hum': list(NAMEN.items()), 'tfs': TFS_AN}, open(os.path.join(os.path.dirname(__file__), 'anlagen_bhs.json'), 'w'), ensure_ascii=False, indent=1)
schreiben(os.path.join(OUT, 'fachschule.json'), fs)
open(os.path.join(os.path.dirname(__file__), 'log_bhs.txt'), 'w').write('\n'.join(LOG) + '\n')
print('Fachschule (Teil 1):', len(fs))
LOG.extend('Korrektur ' + k for k in bhs.KORR)
open(os.path.join(os.path.dirname(__file__), 'log_bhs.txt'), 'w').write('\n'.join(LOG) + '\n')
with open(os.path.join(os.path.dirname(__file__), 'pruef_bhs.txt'), 'w') as f:
    for label, n, fehl in PRUEF:
        f.write('%s | Stundentafel %d | fehlt: %s\n' % (label, n, '; '.join(fehl)))
print('\n'.join(LOG))
