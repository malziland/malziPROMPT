"""Parser fuer die kompetenzorientierten Lehrplaene nach BGBl. II Nr. 1/2023
(Volksschule, Mittelschule, AHS-Unterstufe) und - mit Varianten - AHS-Oberstufe."""
import re
from common import clean, kuerzen, ist_aufzaehlung, aufz_inhalt, LEER_AUFZ, dedupe

HEAD = re.compile(r'^## \[([A-Za-z0-9-]+)\] ?(.*)$')


def heading(line):
    m = HEAD.match(line)
    return (m.group(1), m.group(2).strip()) if m else (None, None)


def faecher(lines, a, b, stop_titles=()):
    """Teilt lines[a:b] an UeberschrG1-Zeilen in Faecher. Liefert (titel, start, ende)."""
    idx = []
    for i in range(a, b):
        k, t = heading(lines[i])
        if k == 'UeberschrG1':
            idx.append([i, t])
        elif k == 'UeberschrG1-' and idx and idx[-1][0] >= i - 1:
            idx[-1][1] += ' (' + t + ')'
            idx[-1][0] = i
    out = []
    for j, (i, t) in enumerate(idx):
        e = idx[j + 1][0] if j + 1 < len(idx) else b
        out.append((t, i, e))
    return out


SPAN = re.compile(r'\(([^()]*?(Klasse|Schulstufe|Semester)[^()]*)\)\s*:?')
NUM = re.compile(r'(\d)\.')


def span_stufen(text, alle):
    m = SPAN.search(text)
    if not m:
        return None
    inner = m.group(1)
    nums = [int(x) for x in NUM.findall(inner)]
    if not nums:
        return None
    if 'bis' in inner or '–' in inner or '-' in inner:
        lo, hi = min(nums), max(nums)
        return [x for x in alle if lo <= x <= hi]
    return [x for x in nums if x in alle]


IGNOR_ABSCHNITT = re.compile(r'integrativer Führung|Leistungsniveau|Lehrplanzusatz', re.I)


def _stufenmarke(buckets, text, k, mk, alle, var):
    """Stufenmarken der Zeile (ms) und, wenn die letzte eine gesuchte Stufe nennt, diese Stufe (sonst None);
    dann wird der Rest der Zeile abgelegt."""
    ms = list(mk.finditer(text))
    if not ms:
        return ms, None
    n = int(ms[-1].group(1))
    if n not in alle:
        return ms, None
    rest = text[ms[-1].end():].strip()
    if rest:
        buckets.setdefault((var, n), []).append(('H' if k else 'P', rest))
    return ms, n


def segmente(lines, a, b, alle, wort, marker_re=None):
    """Ordnet Zeilen eines Faches den Stufen zu. wort: 'Klasse' oder 'Schulstufe'.
    Liefert dict stufe -> [zeilen] und die Spanne des Faches."""
    mk = marker_re or re.compile(r'(?:^|[:\]] |^## \[[A-Za-z]+\] )(\d)\. ' + wort + r'(?: \([^)]*\))?:')
    buckets = {}
    cur = None
    ignor = False
    fachspanne = None
    lehrstoff_begonnen = False
    var = ''
    for i in range(a + 1, b):
        L = lines[i]
        if L.strip().startswith('|'):
            cur = None
            continue
        k, t = heading(L)
        text = t if k else L
        if k == 'UeberschrG1-':
            var = t; cur = None; continue
        if k:
            if IGNOR_ABSCHNITT.search(text) and not mk.search(text):
                ignor = True; cur = None; continue
            sp = span_stufen(text, alle)
            if sp and fachspanne is None:
                fachspanne = sp
            if re.search(r'Kompetenzbeschreibung|Lehrstoff|Anwendungsbereich|Kompetenzbereiche \(', text):
                lehrstoff_begonnen = True
                ignor = False
            elif sp is not None:
                # anderer Abschnitt mit Stufenspanne (Didaktische Grundsaetze usw.) beendet Zuordnung
                if not mk.search(text):
                    cur = None
                    lehrstoff_begonnen = False
                    continue
        if ignor:
            continue
        ms, n = _stufenmarke(buckets, text, k, mk, alle, var)
        if n is not None:
            cur = [n]
            continue
        if k and sp is not None and lehrstoff_begonnen and not ms:
            # Abschnittsbeginn "Kompetenzbeschreibungen ... (1. bis 4. Klasse):" ohne Marker
            cur = None
            rest = SPAN.split(text)[-1].strip() if SPAN.search(text) else ''
            pending_span = sp
            continue
        if cur:
            for n in cur:
                buckets.setdefault((var, n), []).append(('H' if k else ('A' if ist_aufzaehlung(L) else 'P'), text))
    return buckets, fachspanne


GENERISCH = re.compile(r'^(\d\. Semester.*|.*Kompetenzmodul \d.*|\d\. Klasse.*|Kompetenzbeschreibungen?|Anwendungsbereiche?|Lehrstoff|Präzisierung der Kompetenzbeschreibungen|Kompetenzbeschreibungen und Anwendungsbereiche.*|Anwendungsbereiche und Lehrstoff|Die Schülerinnen und Schüler.*)[:.]?$')


MUELL = re.compile(r'^[–-]?\s*\(?(\d\.|[IVX]+\.) ?(und|bis|Semester|Jahrgang).*\)?$|^[–-]? ?\d\. Semester bis .*|^(Lerninhalte|Themenbereiche|Lehrstoff|Kompetenzbereiche|Kompetenzen|Inhalte)$')


def themen_aus(zeilen, max_plain=95):
    return [x for x in _themen_aus(zeilen, max_plain) if not MUELL.match(x.strip())]


def _themen_aus(zeilen, max_plain=95):
    out = []
    for art, text in zeilen:
        x = clean(text)
        if not x:
            continue
        if art == 'A':
            c = aufz_inhalt(x)
            if not c or LEER_AUFZ.match(c):
                continue
            out.append(kuerzen(c))
        elif art == 'H':
            x = re.sub(r'^.*\b\d\. (Klasse|Schulstufe):\s*', '', x)
            if GENERISCH.match(x) or not x:
                continue
            out.append(kuerzen(x.rstrip(':')))
        else:
            if GENERISCH.match(x):
                continue
            if re.match(r'^(Kompetenzbereich|Anwendungsbereich|Bereich|Themenbereich|Themenfeld)', x):
                out.append(kuerzen(x.rstrip(':')))
            elif re.match(r'^[^:.;]{3,70}: \S', x):
                out.append(kuerzen(x))
            elif len(x) <= max_plain and not re.search(r'[.;,]$', x) and not x.startswith('Die Schülerinnen') and not x.startswith('Im '):
                out.append(kuerzen(x.rstrip(':')))
    return dedupe(out)
