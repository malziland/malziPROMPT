"""Erzeugt polytechnische_schule.json und berufsschule.json."""
import sys, re, os, json, collections
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *
import kb

OUT = sys.argv[1]
LOG = []

# ---------------- Polytechnische Schule ----------------
L = lines_of('10010046')
a = [i for i, l in enumerate(L) if l.startswith('## [Anlagenbez] Anlage 1/PTS')][0]
b = [i for i, l in enumerate(L) if l.startswith('## [Anlagenbez] Anlage 2/BVJ')][0]
ok, leer = kb.parse(L, a, b)
BG_PTS = 'BGBl. II Nr. 236/1997 idF BGBl. II Nr. 298/2024 (zuletzt geändert durch BGBl. II Nr. 178/2025)'
pts = []
ALT = {'Digitale Grundbildung'}
for f in ok:
    x = {}
    if f['gruppe']:
        x['cluster'] = f['gruppe']
        x['kategorie'] = 'Alternativer Pflichtgegenstand (Fachbereich des Clusters)'
    elif f['fach'] in ALT:
        x['kategorie'] = 'Alternativer Pflichtgegenstand'
    else:
        x['kategorie'] = 'Pflichtgegenstand'
    pts.append(eintrag('Polytechnische Schule', 9, 1, f['fach'], f['themen'], BG_PTS,
                       'Anlage 1/PTS, Abschnitt XVI (Bildungs- und Lehraufgaben sowie Lehrstoff der einzelnen Unterrichtsgegenstände)', '10010046',
                       extra=x, hinweis='Einjährige Schulform (9. Schulstufe); der Lehrplan gliedert nach Kompetenzbereichen, nicht nach Semestern.'))
for f in leer:
    LOG.append('PTS ohne Lehrstoff: %s' % f['fach'])
schreiben(os.path.join(OUT, 'polytechnische_schule.json'), pts)

# ---------------- Berufsschule ----------------
L = lines_of('20009625')
BG_BS = 'BGBl. II Nr. 211/2016 (zuletzt geändert durch BGBl. II Nr. 296/2023)'
idx = [i for i, l in enumerate(L) if l.startswith('## [Anlagenbez] Anlage ')]
bs = []
VERZ = []
ALLG = collections.defaultdict(collections.Counter)
for n, i in enumerate(idx):
    e = idx[n + 1] if n + 1 < len(idx) else len(L)
    m = re.match(r'^## \[Anlagenbez\] Anlage (\S+) ?(.*)$', L[i])
    bez, titel = m.group(1), clean(m.group(2))
    if bez == 'Rel-LP':
        continue
    j = i + 1
    while 'STUNDENTAFEL' not in titel and j < i + 4 and L[j].strip() and not L[j].startswith('## '):
        titel += ('' if titel.endswith(('/', '-')) else ' ') + clean(L[j]); j += 1
    mm = re.search(r'RAHMENLEHRPLAN FÜR (?:DEN|DIE) LEHRBERUFE? (.*?)(?:\s+I\.\s*STUNDENTAFEL.*)?$', titel)
    beruf = mm.group(1).strip() if mm else titel
    beruf_n = titel_fach(beruf)
    ok, leer = kb.parse(L, i, e)
    VERZ.append((bez, beruf_n, len(ok)))
    for f in leer:
        LOG.append('Berufsschule Anlage %s (%s): %s ohne Lehrstoff' % (bez, beruf_n, f['fach']))
    if not ok:
        LOG.append('Berufsschule Anlage %s (%s): keine Unterrichtsgegenstände erkannt' % (bez, beruf_n))
    for f in ok:
        x = {'lehrberuf': beruf_n}
        if f['gruppe']:
            x['unterrichtsbereich'] = f['gruppe']
        if f['fach'] in ('Politische Bildung', 'Deutsch und Kommunikation', 'Berufsbezogene Fremdsprache'):
            ALLG[f['fach']][json.dumps(f['themen'], ensure_ascii=False)] += 1
        bs.append(eintrag('Berufsschule', None, None, f['fach'], f['themen'], BG_BS,
                          'Anlage %s (Rahmenlehrplan für den Lehrberuf %s), Abschnitt „Bildungs- und Lehraufgaben sowie Lehrstoff der einzelnen Unterrichtsgegenstände“' % (bez, beruf_n),
                          '20009625', extra=x,
                          hinweis='Rahmenlehrplan ohne Aufteilung auf Schulstufen: Die Bildungsdirektion teilt den Lehrstoff auf die einzelnen Schulstufen auf (§ 3 Abs. 1 der Verordnung); diese Landeslehrpläne sind nicht im Bundesrecht.'))
schreiben(os.path.join(OUT, 'berufsschule.json'), bs)
here = os.path.dirname(os.path.abspath(__file__))
json.dump(VERZ, open(os.path.join(here, 'verz_bs.json'), 'w'), ensure_ascii=False, indent=0)
with open(os.path.join(here, 'log_kb.txt'), 'w') as fh:
    fh.write('\n'.join(LOG) + '\n')
    for fach, c in ALLG.items():
        fh.write('ALLGEMEIN %s: %d Fassungen, Haeufigkeiten %s\n' % (fach, len(c), sorted(c.values(), reverse=True)))
print('Anlagen Berufsschule:', len(VERZ))
print('\n'.join(LOG[:40]))
for fach, c in ALLG.items():
    print('ALLGEMEIN', fach, len(c), sorted(c.values(), reverse=True)[:10])
