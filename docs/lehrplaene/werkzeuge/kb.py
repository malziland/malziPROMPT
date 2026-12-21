"""Parser fuer Lehrplaene mit Gliederung nach Kompetenzbereichen ohne Stufenzuordnung
(Berufsschul-Rahmenlehrplaene, Polytechnische Schule):
'## [ErlUeberschrZ] [Gruppe] FACH Kompetenzbereich X Bildungs- und Lehraufgabe:' ... 'Lehrstoff:' ..."""
import re
from common import clean, kuerzen, dedupe, titel_fach
import bhs

HEAD = re.compile(r'^## \[([A-Za-z0-9-]+)\] ?(.*)$')
GRUPPE = re.compile(r'^(Betriebswirtschaftlicher Unterricht|Fachunterricht|CLUSTER [A-ZÄÖÜ]+)\s+')
STOP = re.compile(r'^(FREIGEGENSTÄNDE|UNVERBINDLICHE ÜBUNGEN?|FÖRDERUNTERRICHT|XVII\. UNTERRICHTSGEGENSTÄNDE IN DER DEUTSCHFÖRDERKLASSE)\b')


def lehrstoff_teile(text):
    out = []
    for p in bhs.satzteile(text):
        p = kuerzen(p, 150)
        if p and not re.match(r'^[–-]$', p):
            out.append(p)
    return out


class _Lesen:
    """Zustand beim Lesen der Gegenstände: laufendes Fach, Gruppe, Abschnittsart (bl, ls, vt) und Stopp nach den Pflichtgegenständen."""

    def __init__(self):
        self.faecher = []
        self.cur = None
        self.gruppe = None
        self.spez = None
        self.kb = None
        self.mode = None
        self.stop = False

    def neu(self, name, zeile):
        self.cur = {'fach': name, 'gruppe': self.gruppe, 'spezifikation': self.spez, 'themen': [], 'zeile': zeile}
        self.faecher.append(self.cur)

    def ueberschrift(self, kind, t, i):
        if kind == 'ErlUeberschrZ' or kind == 'UeberschrG1':
            self.fach_ueberschrift(t, i)
        elif not (self.stop or self.cur is None) and kind == 'ErlUeberschrL':
            self.abschnitt_ueberschrift(t)

    def fach_ueberschrift(self, t, i):
        """Abschnittsueberschrift XI./XII. ... PFLICHTGEGENSTÄNDE <FACH> ..."""
        t2 = re.sub(r'^X[IV]*\.\s+BILDUNGS- UND LEHRAUFGABEN SOWIE LEHRSTOFF DER EINZELNEN UNTERRICHTSGEGENSTÄNDE\s+PFLICHTGEGENSTÄNDE\s*', '', t)
        if t2 == 'PFLICHTGEGENSTÄNDE' or t2 == 'ALTERNATIVE PFLICHTGEGENSTÄNDE':
            return
        if STOP.match(t2):
            self.stop = True
            self.cur = None
            return
        if re.match(r'^[IVX]+\.\s', t2):
            if not t2.startswith('XVI. BILDUNGS'):
                self.cur = None
            return
        if self.stop:
            return
        mg = GRUPPE.match(t2)
        if mg:
            g = mg.group(1)
            self.gruppe = titel_fach(g) if g.startswith('CLUSTER') else g
            self.spez = None
            t2 = t2[mg.end():]
        mk = re.search(r'\s*\bKompetenzbereich\s+(.*?)(?:\s+Bildungs- und Lehraufgabe:?)?$', t2)
        name = t2[:mk.start()] if mk else re.sub(r'\s*Bildungs- und Lehraufgabe:?$', '', t2)
        name = name.strip()
        if not name:
            return
        self.spez = None if not mg else self.spez
        self.neu(titel_fach(name), i)
        if mk:
            self.kb = 'Kompetenzbereich ' + mk.group(1).strip()
            self.cur['themen'].append(self.kb)
        self.mode = 'bl'

    def abschnitt_ueberschrift(self, t):
        """Kompetenzbereich, Lehrstoff oder Lehrstoff der Vertiefung innerhalb eines Gegenstands."""
        if re.match(r'^Kompetenzbereich\s', t):
            self.kb = re.sub(r'\s*Bildungs- und Lehraufgabe:?$', '', t).strip()
            self.cur['themen'].append(self.kb)
            self.mode = 'bl'
            return
        if re.match(r'^Lehrstoff der Vertiefung', t):
            self.mode = 'vt'
            return
        if re.match(r'^Lehrstoff', t):
            self.mode = 'ls'
            rest = re.sub(r'^Lehrstoff:?\s*', '', t)
            if rest:
                self.cur['themen'].extend(lehrstoff_teile(rest))
            return
        self.mode = None

    def zeile(self, line):
        if self.stop or self.cur is None:
            return
        x = clean(line)
        if not x:
            return
        ms = re.match(r'^((?:Zusätzliche )?Spezifikationen? für .*?):?$', x)
        if ms and len(x) < 160:
            self.cur['themen'].append(ms.group(1))
            self.mode = None
            return
        if self.mode == 'ls':
            self.cur['themen'].extend(lehrstoff_teile(re.sub(r'^- ', '', x)))
        elif self.mode == 'vt':
            self.cur['themen'].extend('Vertiefung: ' + p for p in lehrstoff_teile(re.sub(r'^- ', '', x)))


def parse(L, a, b):
    """Liefert Liste von dicts: fach, gruppe, spezifikation, themen, ab_zeile."""
    p = _Lesen()
    for i in range(a, b):
        m = HEAD.match(L[i])
        if m:
            p.ueberschrift(m.group(1), clean(m.group(2)), i)
        else:
            p.zeile(L[i])
    faecher = p.faecher
    for f in faecher:
        f['themen'] = dedupe([t for t in f['themen'] if t])
    return [f for f in faecher if any(not t.startswith('Kompetenzbereich') for t in f['themen'])], [f for f in faecher if not any(not t.startswith('Kompetenzbereich') for t in f['themen'])]
