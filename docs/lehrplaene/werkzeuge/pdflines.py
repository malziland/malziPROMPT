"""Wandelt pdftotext -layout-Text einer RIS-Anlage (PDF) in das Zeilenformat von html2txt.py um."""
import re

KOPF = re.compile(r'^\s*(www\.ris\.bka\.gv\.at|BGBl\. II - Ausgegeben am .*\d+ von \d+)\s*$')


def umwandeln(text):
    roh = text.split('\n')
    bloecke = []  # (art, text, indent)
    leer = True
    for z in roh:
        if KOPF.match(z) or '\f' in z and not z.strip('\f').strip():
            continue
        z = z.replace('\f', '')
        if not z.strip():
            leer = True
            continue
        ind = len(z) - len(z.lstrip())
        t = z.strip()
        zentriert = (((ind >= 8 or re.match(r'^\d+\.\d+ [A-ZÄÖÜ]', t)) and not re.search(r'[a-zäöüß]{2}', t) and re.search(r'[A-ZÄÖÜ]{3}', t)) or (ind >= 15 and re.match(r'^[A-H]\. [A-ZÄÖÜ]', t))) and not t.startswith('-') and len(t) < 110
        nummer_titel = ind >= 5 and re.match(r'^(\d+\.\d+|A\.\d+(\.\d+)?)\s+[A-ZÄÖÜ„]', t) and not re.search(r'\s{3,}\S', t) and not re.search(r'[.;,:]$', t) and len(t) < 110
        if zentriert or nummer_titel:
            if bloecke and bloecke[-1][0] == 'H' and not leer:
                bloecke[-1][1] += ' ' + t
            else:
                bloecke.append(['H', t, ind])
        elif t.startswith('- ') or t.startswith('– '):
            bloecke.append(['A', t[2:].strip(), ind])
        else:
            prev = bloecke[-1] if bloecke else None
            if prev and prev[0] == 'H' and not leer and ind >= 20 and not re.search(r'[.;:]$', t) and len(t) < 60:
                prev[1] += ' ' + t
                leer = False
                continue
            if prev and prev[0] == 'A' and ind > prev[2] and not re.search(r'[.;:]$', prev[1]):
                prev[1] += ' ' + t
            elif prev and prev[0] == 'P' and not re.search(r'[.:;]$', prev[1]) and not re.match(r'^(?:[IV]+\. Jahrgang|\d+\. (?:und \d+\. )?Semester|\d\. Klasse|Lehrstoff|Bildungs- und Lehraufgabe)', t):
                prev[1] += ' ' + t
            elif prev and prev[0] == 'A' and ind > prev[2]:
                prev[1] += ' ' + t
            else:
                bloecke.append(['P', t, ind])
        leer = False
    out = []
    for art, t, ind in bloecke:
        t = re.sub(r'(\w)- (?=[a-zäöü])', r'\1', t) if False else t
        if art == 'H':
            kind = 'UeberschrG1' if re.match(r'^([A-H]\. |A\.2 Erweiterungsbereich)', t) else 'ErlUeberschrZ'
            out.append('## [%s] %s' % (kind, t))
        elif art == 'A':
            out.append('- ' + t)
        else:
            out.append(t)
    return out
