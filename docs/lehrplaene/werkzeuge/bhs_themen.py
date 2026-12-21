"""Themen aus den Zeilen eines Lehrplanabschnitts (Berufsbildende Schulen): Satzteile, Themenliste je Stufe.
Aus bhs.py ausgelagert; über bhs weiterhin erreichbar."""
import re
from common import kuerzen, aufz_inhalt, LEER_AUFZ, dedupe


def split_top(s, seps):
    out, depth, cur = [], 0, ''
    i = 0
    while i < len(s):
        ch = s[i]
        if ch in '([':
            depth += 1
        elif ch in ')]':
            depth = max(0, depth - 1)
        hit = None
        if depth == 0:
            for sp in seps:
                if s.startswith(sp, i):
                    hit = sp; break
        if hit:
            out.append(cur); cur = ''; i += len(hit); continue
        cur += ch; i += 1
    out.append(cur)
    return [x.strip() for x in out if x.strip()]


ABK = re.compile(r'(?:\b\d{1,2}|\b(ua|zB|bzw|usw|etc|dh|ca|Nr|Abs|inkl|ggf|evtl|z|B|d|h|u|a))\.$')


def satzteile(s):
    # an "; " und an Satzgrenzen ". " (nicht nach Abkuerzungen) teilen
    teile = []
    for t in split_top(s, ['; ']):
        buf = ''
        for p in re.split(r'(?<=\.)\s+(?=[A-ZÄÖÜ])', t):
            if buf and ABK.search(buf):
                buf += ' ' + p
            else:
                if buf:
                    teile.append(buf)
                buf = p
        if buf:
            teile.append(buf)
    return teile


GEN = re.compile(r'^(\d+\. (?:und \d+\. )?Semester.*|\d+\. Semester bis .*|Die Schülerinnen und Schüler.*|Lehrstoff:?|Bildungs- und Lehraufgabe:?|durch den Einsatz von Fallstudien|Kompetenzbereiche?:?)$')


def themen(zeilen, bl=False):
    out = []
    for art, x in zeilen:
        if not x:
            continue
        if art == 'A':
            c = aufz_inhalt(x)
            if not c or LEER_AUFZ.match(c):
                continue
            if bl:
                out.append(kuerzen(c, 150))
            else:
                out.extend(kuerzen(p, 150) for p in satzteile(c))
            continue
        if GEN.match(x):
            continue
        if x.endswith(':') and len(x) < 120:
            out.append(x.rstrip(':').strip())
            continue
        if bl:
            if re.match(r'^(Bereich|Kompetenzbereich|Themenbereich)\b', x) and len(x) < 150:
                out.append(x.rstrip(':'))
            continue
        # Lehrstoff-Zeile: "Kopf: Inhalt" beibehalten, sonst in Satzteile zerlegen
        m = re.match(r'^([^:;.]{3,60}):\s+(.*)$', x)
        if m:
            out.append(m.group(1).strip())
            out.extend(kuerzen(p, 150) for p in satzteile(m.group(2)))
        else:
            out.extend(kuerzen(p, 150) for p in satzteile(x))
    return dedupe([o for o in out if o and not LEER_AUFZ.match(o)])


def themen_stufe(d):
    t = themen(d['ls'])
    if t:
        return t, 'ls'
    t = themen(d['so'])
    if t:
        return t, 'so'
    return themen(d['bl'], bl=True), 'bl'
