"""Erzeugt volksschule.json, mittelschule.json und ahs.json."""
import sys, re, os, json
sys.path.insert(0, os.path.dirname(__file__))
from common import *
from neu import *

OUT = sys.argv[1]
LOG = []

STRUKTUR = re.compile(r'^(ACHTER TEIL|NEUNTER TEIL|[A-E]\. [A-ZÄÖÜ ]+|\d\. (Unterstufe|Oberstufe)|[a-e]\) .*|LEHRPLANZUSATZ.*)$', re.I)


def idx(L, prefix, nach=0, nr=0):
    t = [i for i, l in enumerate(L) if l.startswith(prefix) and i >= nach]
    return t[nr]


def bauen(L, a, b, alle, wort, schulart, offset, bgbl, anlage_fn, gnr, mk=None, fachname=None,
          extra_fach=None, nur_stufen=None, abschnitt=''):
    out = []
    for titel, s, e in faecher(L, a, b):
        if STRUKTUR.match(titel):
            continue
        name = fachname(titel) if fachname else titel_fach(titel)
        if name is None:
            continue
        bk, sp = segmente(L, s, e, alle, wort, marker_re=mk)
        if not bk:
            LOG.append('%s: %s ohne Stufenzuordnung (Zeilen %d-%d)' % (schulart, name, s, e))
            continue
        for (var, n) in sorted(bk, key=lambda x: (x[0], x[1])):
            th = themen_aus(bk[(var, n)])
            if not th:
                LOG.append('%s: %s Stufe %s ohne Themen' % (schulart, name, n))
                continue
            if nur_stufen and name in nur_stufen and n not in nur_stufen[name]:
                LOG.append('%s: %s Stufe %s 2026/27 noch nicht in Kraft, ausgelassen' % (schulart, name, n))
                continue
            fach = name + (' (' + var + ')' if var else '')
            if extra_fach:
                fach = extra_fach(fach)
            out.append(eintrag(schulart, n + offset, n, fach, th, bgbl, anlage_fn(titel) + abschnitt, gnr))
    return out


# ---------------- Volksschule ----------------
L = lines_of('10009275')
a = idx(L, '## [UeberschrG1] NEUNTER TEIL')
b = idx(L, '## [UeberschrG1] CHORGESANG', a)
# Englisch (bilingual) aus "Lebende Fremdsprache" herausloesen: Grenze als UeberschrG1 markieren
eng = [i for i in range(a, b) if L[i].startswith('## [ErlUeberschrZ] ENGLISCH Bildungs- und Lehraufgabe')]
for i in eng:
    L[i] = '## [UeberschrG1] ENGLISCH (bei Englisch als Unterrichtssprache, bilinguale Führung)\n'
    # Rest der Zeile (Bildungs- und Lehraufgabe ...) als Abschnittsueberschrift einfuegen
L2 = []
for l in L:
    L2.extend(l.split('\n') if '\n' in l else [l])
L = L2
if eng:
    L.insert(eng[0] + 1, '## [ErlUeberschrL] Bildungs- und Lehraufgabe (1. bis 4. Schulstufe):')
b = idx(L, '## [UeberschrG1] CHORGESANG', a)
BG_VS = 'BGBl. Nr. 134/1963 idF BGBl. II Nr. 1/2023 (zuletzt geändert durch BGBl. II Nr. 280/2024)'


def vs_name(t):
    if t.startswith('LEBENDE FREMDSPRACHE'):
        return 'Lebende Fremdsprache'
    if t.startswith('ENGLISCH'):
        return 'Englisch (bei Englisch als Unterrichtssprache, bilinguale Führung)'
    return titel_fach(t)


vs = bauen(L, a, b, [1, 2, 3, 4], 'Schulstufe', 'Volksschule', 0, BG_VS,
           lambda t: 'Anlage A, Neunter Teil (Lehrpläne der einzelnen Unterrichtsgegenstände, 1. bis 4. Schulstufe)', '10009275',
           fachname=vs_name)
for e in vs:
    if e['fach'] == 'Lebende Fremdsprache' and e['klasse'] in (1, 2):
        e['hinweis'] = 'In der 1. und 2. Schulstufe verbindliche Übung; der Lehrplan verweist auf den Pflichtgegenstand Lebende Fremdsprache (Neunter Teil, B. Verbindliche Übungen).'
    if e['fach'] == 'Verkehrs- und Mobilitätsbildung':
        e['hinweis'] = 'Verbindliche Übung (Neunter Teil, B.).'
    if e['fach'].startswith('Englisch'):
        e['hinweis'] = 'Abschnitt eingefügt durch BGBl. II Nr. 204/2024; tritt laut § 5 Abs. 31 schulstufenweise ab 2024/25 in Kraft (4. Schulstufe erst 1.9.2027).'
# Englisch 4. Schulstufe gilt 2026/27 noch nicht
vs = [e for e in vs if not (e['fach'].startswith('Englisch') and e['klasse'] == 4)]
LOG.append('Volksschule: Englisch (bilingual) 4. Schulstufe ausgelassen, erst ab 1.9.2027 in Kraft (BGBl. II Nr. 204/2024, § 5 Abs. 31)')
schreiben(os.path.join(OUT, 'volksschule.json'), vs)

# ---------------- Mittelschule ----------------
L = lines_of('20007850')
a = idx(L, '## [UeberschrG1] ACHTER TEIL')
c = [i for i, l in enumerate(L) if i > a and l.startswith('## [UeberschrG1] C. ')]
b = c[0] if c else idx(L, '## [Anlagenbez] Anlage 2', a)
BG_MS = 'BGBl. II Nr. 185/2012 idF BGBl. II Nr. 1/2023 (zuletzt geändert durch BGBl. II Nr. 178/2025)'
ms = bauen(L, a, b, [1, 2, 3, 4], 'Klasse', 'Mittelschule', 4, BG_MS,
           lambda t: 'Anlage 1 (Lehrplan der Mittelschule), Achter Teil (Lehrpläne der einzelnen Unterrichtsgegenstände)', '20007850',
           fachname=lambda t: 'Lebende Fremdsprache (erste)' if t.startswith('(ERSTE)') else ('Lebende Fremdsprache (zweite)' if t.startswith('(ZWEITE)') else titel_fach(t)))
for e in ms:
    if e['fach'] == 'Bildungs- und Berufsorientierung':
        e['hinweis'] = 'Verbindliche Übung (Achter Teil, B.).'
schreiben(os.path.join(OUT, 'mittelschule.json'), ms)

# ---------------- AHS ----------------
L = lines_of('10008568')
A = idx(L, '## [Anlagenbez] Anlage A')
AE = idx(L, '## [Anlagenbez] Anlage A/e')
a = idx(L, '## [UeberschrG1] ACHTER TEIL', A)
o = idx(L, '## [UeberschrG1] 2. Oberstufe', a)
wp = idx(L, '## [UeberschrG1] b) Wahlpflichtgegenstände', o)
vb = idx(L, '## [UeberschrG1] B. VERBINDLICHE ÜBUNGEN', o)
fg = idx(L, '## [UeberschrG1] C. FREIGEGENSTÄNDE', vb)
BG_AHS = 'BGBl. Nr. 88/1985 idF BGBl. II Nr. 1/2023 und BGBl. II Nr. 239/2023 (zuletzt geändert durch BGBl. II Nr. 323/2026; diese Änderung erst ab 1.9.2027 wirksam)'
ANL = 'Anlage A (Lehrplan der allgemeinbildenden höheren Schule), Achter Teil, '


def ahs_name(t):
    t2 = titel_fach(t)
    t2 = t2.replace('Erste Lebende Fremdsprache', 'Erste lebende Fremdsprache').replace('Zweite Lebende Fremdsprache', 'Zweite lebende Fremdsprache')
    return t2


def chem_zusatz(L, s):
    nxt = L[s + 1] if s + 1 < len(L) else ''
    if 'vierstündigen' in nxt:
        return 'Chemie (vierstündig, Wirtschaftskundliches Realgymnasium, 3. und 4. Klasse)'
    if 'zweistündigen' in nxt:
        return 'Chemie (zweistündig, 4. Klasse)'
    return 'Chemie'


us = []
for titel, s, e in faecher(L, a, o):
    pass
# Unterstufe: Chemie-Zusatz ueber Zeilenkontext
unter = bauen(L, a, o, [1, 2, 3, 4], 'Klasse', 'AHS', 4, BG_AHS,
              lambda t: ANL + 'A. Pflichtgegenstände, 1. Unterstufe', '10008568', fachname=ahs_name)
# Chemie-Eintraege unterscheiden: Reihenfolge entspricht Reihenfolge im Text
chem_titles = [chem_zusatz(L, s) for (t, s, e) in faecher(L, a, o) if t == 'CHEMIE']
ci = -1; last = None
for e_ in unter:
    if e_['fach'] == 'Chemie':
        # neuer Block, wenn Klasse nicht aufsteigt
        if last is None or e_['klasse'] <= last:
            ci += 1
        last = e_['klasse']
        e_['fach'] = chem_titles[ci]
mk_os = re.compile(r'^(?:## \[[A-Za-z]+\] )?([5-8])\. Klasse\b')
ober = bauen(L, o, wp, [5, 6, 7, 8], 'Klasse', 'AHS', 4, BG_AHS,
             lambda t: ANL + 'A. Pflichtgegenstände, 2. Oberstufe, a) Pflichtgegenstände', '10008568', mk=mk_os,
             fachname=lambda t: None if t.startswith('LEBENDE FREMDSPRACHE (Erste') else ahs_name(t),
             nur_stufen={'Österreichische Gebärdensprache I (Anfänger)': [5], 'Österreichische Gebärdensprache II (Fortgeschrittene)': [5]})
for e_ in ober:
    if e_['fach'].startswith('Österreichische Gebärdensprache'):
        e_['hinweis'] = 'Eingefügt durch BGBl. II Nr. 204/2024; laut Art. III § 2 Abs. 32 Z 7 ab 1.9.2026 für die 5. Klassen, danach klassenweise aufsteigend. Im Schuljahr 2026/27 daher nur 5. Klasse.'
wahl = bauen(L, wp, vb, [6, 7, 8], 'Klasse', 'AHS', 4, BG_AHS,
             lambda t: ANL + 'A. Pflichtgegenstände, 2. Oberstufe, b) Wahlpflichtgegenstände', '10008568', mk=mk_os,
             fachname=ahs_name,
             nur_stufen={'Österreichische Gebärdensprache I (Anfänger)': [], 'Österreichische Gebärdensprache II (Fortgeschrittene)': []})
for e_ in wahl:
    e_['fach'] = e_['fach'] + ' (Wahlpflichtgegenstand)'
verb = bauen(L, vb, fg, [1, 2, 3, 4], 'Klasse', 'AHS', 4, BG_AHS,
             lambda t: ANL + 'B. Verbindliche Übungen', '10008568', fachname=ahs_name)
for e_ in verb:
    e_['hinweis'] = 'Verbindliche Übung.'
ahs = unter + ober + wahl + verb
schreiben(os.path.join(OUT, 'ahs.json'), ahs)

open(os.path.join(os.path.dirname(__file__), 'log_neu.txt'), 'w').write('\n'.join(LOG) + '\n')
print('\n'.join(LOG))
