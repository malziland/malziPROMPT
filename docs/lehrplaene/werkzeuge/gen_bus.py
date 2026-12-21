"""Lehrplan Bewegung und Sport (BGBl. 37/1989 idF 217/2016): eigene Datei und Ergaenzung der Schularten."""
import sys, re, os, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from common import *
OUT = sys.argv[1]
L = lines_of('10009684')
BG = 'BGBl. Nr. 37/1989 idF BGBl. II Nr. 217/2016'
FORMEN = [('dreijährige Schulformen', 'Bewegung und Sport in dreijährigen'), ('vierjährige Schulformen', 'Bewegung und Sport in vierjährigen'),
          ('fünfjährige Schulformen', 'Bewegung und Sport in fünfjährigen')]
starts = [next(i for i, l in enumerate(L) if t in l) for _, t in FORMEN]
ende = next(i for i, l in enumerate(L) if l.startswith('## [UeberschrG1-] II. Unverbindliche'))
grenzen = starts + [ende]
MK = re.compile(r'^(?:## \[ErlUeberschrL\] )?(9|10|11|12|13)\. Schulstufe\b(.*)$')
SEM = re.compile(r'(\d+)\. (?:und (\d+)\. )?Semester')
res = {}
for k, (form, _) in enumerate(FORMEN):
    a, b = grenzen[k], grenzen[k + 1]
    stufe = None; sem = ''; im_lehrstoff = False
    data = {}
    i = a + 1
    while i < b:
        l = L[i].strip()
        m = MK.match(l)
        if m:
            stufe = int(m.group(1)); rest = m.group(2)
            if not SEM.search(rest) and i + 1 < b and SEM.search(L[i + 1]):
                rest += ' ' + L[i + 1]; i += 1
            ms = SEM.search(rest); sem = ms.group(0) if ms else ''
            km = re.search(r'Kompetenzmodul \d+', rest)
            sem = sem + (' (' + km.group(0) + ')' if km else '')
            im_lehrstoff = False
            data.setdefault(stufe, []).append(sem.strip() or 'ganze Schulstufe')
            i += 1; continue
        if l.startswith('Lehrstoff:'):
            im_lehrstoff = True; i += 1; continue
        if l.startswith('Bildungs- und Lehraufgabe'):
            im_lehrstoff = False
        if stufe and im_lehrstoff and l and not l.startswith('## '):
            x = clean(l.lstrip('- ').strip())
            if x in ('–', '-', ''):
                i += 1; continue
            if x.startswith('Bereich '):
                data[stufe].append(x)
            else:
                data[stufe].append(kuerzen(x, 150))
        i += 1
    res[form] = data
URLQ = url('10009684')
def ein(schulart, form, stufe, klasse, extra=None):
    th = dedupe(res[form][stufe])
    e = eintrag(schulart, stufe, klasse, 'Bewegung und Sport', th, BG,
                'Anlage (Lehrpläne für Bewegung und Sport), I. Pflichtgegenstand, Bewegung und Sport in ' + form, '10009684',
                extra=dict({'schulform': form}, **(extra or {})),
                hinweis='Eigene Verordnung für den Pflichtgegenstand Bewegung und Sport (AHS-Oberstufe, BMS, BHS); die Fassung BGBl. II Nr. 217/2016 trat ab 2016/17 semesterweise aufsteigend in Kraft (§ 3 Abs. 3) und gilt 2026/27 für alle Stufen. Ein- und zweijährige Schulformen erstellen einen schulautonomen Lehrplan am Muster der dreijährigen Form.')
    return e
alle = []
for form, data in res.items():
    for st in sorted(data):
        alle.append(ein('AHS-Oberstufe, BMS und BHS', form, st, st - 8))
schreiben(os.path.join(OUT, 'bewegung_und_sport.json'), alle)
# Ergaenzung der Schularten-Dateien (idempotent)
ZU = [('ahs.json', 'AHS', 'vierjährige Schulformen', lambda st: st - 4, {'gilt_fuer': 'Oberstufe (5. bis 8. Klasse)'}),
      ('htl.json', 'HTL', 'fünfjährige Schulformen', lambda st: st - 8, {'gilt_fuer': 'alle Fachrichtungen, soweit die Anlage keinen eigenen Lehrstoff festlegt (eigener Lehrstoff: Anlage 1.32)'}),
      ('hak.json', 'HAK', 'fünfjährige Schulformen', lambda st: st - 8, {'gilt_fuer': 'alle Schwerpunkte'}),
      ('hlw.json', 'HLW', 'fünfjährige Schulformen', lambda st: st - 8, {'gilt_fuer': 'alle Schwerpunkte'}),
      ('humanberufliche_hoehere_lehranstalten.json', 'Höhere Lehranstalt (humanberuflich)', 'fünfjährige Schulformen', lambda st: st - 8, {'gilt_fuer': 'alle fünfjährigen humanberuflichen Lehranstalten, soweit die Anlage nichts Eigenes regelt (eigener Lehrstoff: Anlage E3)'}),
      ('fachschule.json', 'Fachschule', 'dreijährige Schulformen', lambda st: st - 8, {'gilt_fuer': 'dreijährige Fachschulen, soweit die Anlage nichts Eigenes regelt'}),
      ('fachschule.json', 'Fachschule', 'vierjährige Schulformen', lambda st: st - 8, {'gilt_fuer': 'vierjährige Fachschulen, soweit die Anlage nichts Eigenes regelt'})]
geladen = {}
for f, sa, form, kl, ex in ZU:
    p = os.path.join(OUT, f)
    if f not in geladen:
        geladen[f] = [e for e in json.load(open(p)) if '10009684' not in e['quelle']['url']]
    for st in sorted(res[form]):
        if f == 'ahs.json' and st > 12: continue
        e = ein(sa, form, st, kl(st), ex)
        e['schulstufe'] = st
        geladen[f].append(e)
for f, d in geladen.items():
    schreiben(os.path.join(OUT, f), d)
for form, data in res.items():
    print(form, {k: len(v) for k, v in data.items()})
print(json.dumps(res['vierjährige Schulformen'][9][:14], ensure_ascii=False, indent=0))
