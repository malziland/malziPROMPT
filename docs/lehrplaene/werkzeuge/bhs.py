"""Parser fuer Lehrplaene der berufsbildenden Schulen (HAK, HAS, HLW, FW, HTL) mit
Jahrgangs- bzw. Klassengliederung und Abschnitten 'Bildungs- und Lehraufgabe' / 'Lehrstoff'."""
import re
from common import clean, kuerzen, ist_aufzaehlung, aufz_inhalt, LEER_AUFZ, dedupe
from bhs_themen import split_top, ABK, satzteile, GEN, themen, themen_stufe  # noqa: F401  (weiterhin über bhs erreichbar)

HEAD = re.compile(r'^## \[([A-Za-z0-9-]+)\] ?(.*)$')
ROEM = {'I': 1, 'II': 2, 'III': 3, 'IV': 4, 'V': 5, 'VI': 6}
NACHSATZ = re.compile(r'\s+(Ergänzung der Bildungs- und Lehraufgabe|Zusätzliche Bildungs- und Lehraufgabe|Ergänzende Bildungs- und Lehraufgabe|Bildungs- und Lehraufgabe|Didaktische Grundsätze|Kompetenzbereich|Lehrstoff|Schularbeiten)\b.*$')


def heading(line):
    m = HEAD.match(line)
    return (m.group(1), m.group(2).strip()) if m else (None, None)


def fachtitel(t):
    t = clean(t).lstrip('„"')
    lab = bool(re.search(r'(Ergänzung der|Zusätzliche) Bildungs- und Lehraufgabe im Bereich Laboratorium', t))
    r_ = _fachtitel(t)
    return r_ + ' (Laboratorium)' if lab else r_


def _fachtitel(t):
    mm = re.search(r'\.\s*([A-ZÄÖÜ][A-ZÄÖÜ ,\-–]{5,})$', t)
    if mm and re.search(r'[a-zäöü]', t[:mm.start()]):
        t = mm.group(1)
    t = NACHSATZ.sub('', t)
    t = re.sub(r'^(\d+\.\d+)\.([a-z])\s', r'\1\2 ', t)
    t = re.sub(r'^(\d+\.\d+)([a-z])\s', r'\1 ', t)
    t = re.sub(r'^(\d+)[a-z](\.\d+)\s', r'\1\2 ', t)
    t = re.sub(r'^A\.\s*2\.?\s*Schulautonome Vertiefungen?\s+', '', t)
    t = re.sub(r'^[A-Z]\.\d+\s+(?=[A-ZÄÖÜ]{3})', '', t)
    t = re.sub(r'^(\d+)\.([a-z])\s', r'\1. ', t)
    t = re.sub(r'\s+(?:[IVX]+\.(?:\s*(?:und|bis)\s*[IVX]+\.)*\s*Jahrgang|\d\.(?:\s*(?:und|bis)\s*\d\.)*\s*Klasse)\b.*$', '', t)
    t = re.sub(r'^(\d+(?:\.\d+)*\.)(?=[A-ZÄÖÜ])', r'\1 ', t)
    t = re.sub(r'(?<=[A-ZÄÖÜ])\d+$', '', t)
    parts = re.findall(r'(?:^|\s)(\d+(?:\.\d+)*(?:-\d+)?\.?)\s+([^\d]+?)(?=\s+\d+(?:\.\d+)*(?:-\d+)?\.?\s|$)', t)
    if parts:
        return parts[-1][1].strip().rstrip(':')
    return t.rstrip(':')


KATW = [
    ('Verbindliche Übung', r'(?<!n)Verbindliche Übung(?:en)?'),
    ('Unverbindliche Übung', r'Unverbindliche Übung(?:en)?'),
    ('Freigegenstand', r'Freigegenst(?:ä|a)nde?'),
    ('Förderunterricht', r'Förderunterricht'),
    ('Pflichtpraktikum', r'Pflichtpraktikum'),
    ('Deutschförderklasse', r'Deutsch in der Deutschförderklasse|Deutschförderkurs'),
    ('Pflichtgegenstand', r'(?:Allgemeinbildende |Weitere )?Pflichtgegenstände(?: der alternativen Ausbildungsschwerpunkte)?|Fachtheorie und Fachpraxis'),
]
KATRX = re.compile('|'.join('(?P<k%d>%s)' % (i, rx) for i, (n, rx) in enumerate(KATW)), re.I)
GROSS = re.compile(r'[A-ZÄÖÜ]{3,}')
SCHWERP = re.compile(r'\b[B-Z]\.(\d+)\s+([A-ZÄÖÜ][a-zäöüß].*?)(?=\s+\d+\.\d+\.?\s|$)')
SCHWERP_GROSS = re.compile(r'^B\.(\d+)\s+([A-ZÄÖÜ][A-ZÄÖÜ ,\-–]+)$')
STRUKT = re.compile(r'^(LERNERGE?BNISSE|[IVX]+\. [A-ZÄÖÜ])')


def klassifiziere(t):
    """(kategorie|None, rest, schwerpunkt|None)"""
    x = clean(t)
    m = SCHWERP.search(x)
    sp = m.group(2).strip() if m else None
    last = None
    for mm in KATRX.finditer(x):
        if x[:mm.start()].endswith('('):
            continue
        last = mm
    if last:
        k = [i for i in range(len(KATW)) if last.group('k%d' % i)][0]
        return KATW[k][0], x[last.end():].strip(' ,'), sp
    return None, x, sp


def m_stufen(text, wort):
    """Erkennt 'II. Jahrgang:' / 'III. und IV. Jahrgang:' / '1. Klasse:' am Zeilenanfang."""
    if wort == 'Jahrgang':
        m = re.match(r'^((?:I|II|III|IV|V)\.?(?:\s*(?:und|bis|,)\s*(?:I|II|III|IV|V)\.?)*)\s+Jahrgang\s*(\([^)]*\))?\s*(?:[–-]\s*Kompetenzmodul\s*\d+)?\s*:?\s*$', text)
        if not m:
            return None
        ns = [ROEM[x] for x in re.findall(r'(IV|V|III|II|I)\.?(?=\s|$)', m.group(1))]
        if 'bis' in m.group(1) and len(ns) == 2:
            ns = list(range(ns[0], ns[1] + 1))
        return ns
    elif wort == 'Semester':
        # Sonderformen (Kolleg, Aufbaulehrgang, für Berufstätige): „3. Semester – Kompetenzmodul 3:“, „5. Semester:“
        m = re.match(r'^((?:\d{1,2})\.(?:\s*(?:und|bis|,)\s*\d{1,2}\.)*)\s*Semester\s*(\([^)]*\))?\s*(?:[–-]?\s*Kompetenzmodul\s*\d+)?\s*:?\s*$', text)
        if not m:
            # Fachschule für Berufstätige: „Kompetenzmodul 1 und 2:“ (Kompetenzmodul = Semester)
            mk = re.match(r'^Kompetenzmodul(?:e)?\s*(\d{1,2}(?:\s*(?:und|bis|,)\s*\d{1,2})*)\s*:?\s*$', text)
            if not mk:
                return None
            ns = [int(x) for x in re.findall(r'\d{1,2}', mk.group(1))]
            if 'bis' in mk.group(1) and len(ns) == 2:
                ns = list(range(ns[0], ns[1] + 1))
            return ns
        ns = [int(x) for x in re.findall(r'(\d{1,2})\.', m.group(1))]
        if 'bis' in m.group(1) and len(ns) == 2:
            ns = list(range(ns[0], ns[1] + 1))
        return ns
    else:
        m = re.match(r'^((?:\d)\.(?:\s*(?:und|bis|,)\s*\d\.)*)\s*Klasse\s*(\([^)]*\))?\s*(?:[–-]\s*Kompetenzmodul\s*\d+)?\s*:?\s*$', text)
        if not m:
            return None
        ns = [int(x) for x in re.findall(r'(\d)\.', m.group(1))]
        if 'bis' in m.group(1) and len(ns) == 2:
            ns = list(range(ns[0], ns[1] + 1))
        return ns


def _titel_verbinden(lines, i, b, t):
    """Umbrochener Titel: Folgezeile (Klartext in Grossbuchstaben) anhaengen."""
    if re.search(r'\b(UND|FÜR|SOWIE|,)$', t.strip()) and i + 1 < b and not lines[i + 1].startswith('## ') and lines[i + 1].strip() and lines[i + 1].strip().upper() == lines[i + 1].strip():
        t = t.strip() + ' ' + lines[i + 1].strip()
    return t


def _sonderueberschrift(x, k, sp):
    """Überschriften, die weder Kategorie noch Fachtitel setzen: (Schwerpunkt, erledigt, Titel)."""
    malt = re.match(r'^(?:[A-Z]\./[A-Z]\. )?Alternative Pflichtgegenstände\s*(.*?)(?:\s+[A-ZÄÖÜ]{3}.*)?$', x)
    if malt:
        sp = 'Alternative Pflichtgegenstände' + (' – ' + malt.group(1) if malt.group(1) else '')
    mfr = re.match(r'^\d+[a-z]\. Fachrichtung (.+)$', x)
    if mfr:
        return 'Fachrichtung ' + mfr.group(1), True, None
    if re.match(r'^(Ausbildungsschwerpunkt [A-ZÄÖÜ]|Modul\s*[–-]\s*„)', x) and k == 'ErlUeberschrZ':
        return sp, True, x
    if STRUKT.match(x) and not re.search(r'Pflichtgegenst|Übung|Fachtheorie', x):
        return sp, True, None
    return sp, False, None


def _kategorie_der_ueberschrift(t, x, k, kat, sp):
    """Kategorie und Schwerpunkt nach einer Überschrift: (Titel oder None, Kategorie, Schwerpunkt)."""
    kk, rest, s2 = klassifiziere(t)
    if kk:
        kat = kk
        if kk != 'Pflichtgegenstand':
            sp = None
    if s2:
        sp = s2
        rest = SCHWERP.sub('', rest).strip()
        rest = re.sub(r'^.*?\b' + re.escape(s2) + r'\s*', '', rest) if s2 in rest else rest
    elif kk == 'Pflichtgegenstand' and re.search(r'Allgemeinbildende|Fachtheorie', x):
        sp = None
    rest_t = NACHSATZ.sub('', rest).strip().rstrip(':')
    if re.match(r'^A\.\s*2\.?\s*1\b.*Ausbildungsschwerpunkt', x):
        return None, 'Ausbildungsschwerpunkt (schulautonomer Erweiterungsbereich)', sp
    if re.match(r'^2\.2 Seminare$', x):
        return None, 'Seminar (schulautonomer Erweiterungsbereich)', sp
    if re.match(r'^A\.\s*2\b.*Erweiterungsbereich', x):
        return None, kat, sp
    if not rest_t or (k != 'UeberschrG1' and not GROSS.search(rest_t) and not re.match(r'^\d+(\.\d+)*(-\d+)?\.?\s+[A-ZÄÖÜ]', rest_t)):
        return None, kat, sp
    return fachtitel(rest_t), kat, sp


def faecher(lines, a, b, kinds=('UeberschrG1', 'ErlUeberschrZ'), start_kat='Pflichtgegenstand'):
    """Liefert (titel, start, ende, kategorie, schwerpunkt)."""
    idx = []
    kat = start_kat
    sp = None
    for i in range(a, b):
        k, t = heading(lines[i])
        if k == 'UeberschrG2' and re.match(r'^\d+(\.\d+)+\.?[a-z]?\s+[A-ZÄÖÜ]', clean(t or '')):
            k = 'UeberschrG1'
        if k not in kinds:
            continue
        t = _titel_verbinden(lines, i, b, t)
        x = clean(t)
        sp, erledigt, titel = _sonderueberschrift(x, k, sp)
        if not erledigt:
            titel, kat, sp = _kategorie_der_ueberschrift(t, x, k, kat, sp)
        idx.append((i, titel, kat, sp))
    out = []
    for j, (i, t, kt, spp) in enumerate(idx):
        e = idx[j + 1][0] if j + 1 < len(idx) else b
        if t:
            out.append((t, i, e, kt, spp))
    return out


KORR = []


def _ablegen(bk, cur, mode, zeile):
    for n in cur:
        bk.setdefault(n, {'ls': [], 'bl': [], 'so': []})[mode].append(zeile)


def _stufe_in_ueberschrift(lines, a, wort, default):
    """Stufenmarker in der Fach-Ueberschrift selbst (zB '5. GEOLOGIE ... I. Jahrgang (1. und 2. Semester): Bildungs- und Lehraufgabe:').
    Liefert (Stufen, Modus) zu Beginn des Fachs."""
    cur = [default] if default else None
    mode = 'so' if default else None
    k0, t0 = heading(lines[a])
    if t0:
        x0 = clean(t0)
        rx = r'((?:I|II|III|IV|V)\.(?:\s*(?:und|bis)\s*(?:I|II|III|IV|V)\.)*)\s*Jahrgang' if wort == 'Jahrgang' else (
            r'(\d{1,2}\.(?:\s*(?:und|bis)\s*\d{1,2}\.)*)\s*Semester' if wort == 'Semester' else r'(\d\.(?:\s*(?:und|bis)\s*\d\.)*)\s*Klasse')
        m0 = re.search(r'\s' + rx + r'\s*(\([^)]*\))?\s*:(.*)$', x0)
        if m0:
            st0 = m_stufen(m0.group(1) + ' ' + wort + ':', wort)
            if st0:
                cur = st0
                mode = 'bl' if 'Bildungs- und Lehraufgabe' in m0.group(3) else ('ls' if 'Lehrstoff' in m0.group(3) else 'so')
    return cur, mode


def _semester_korrigieren(text, cur, wort, frisch):
    """Jahrgang aus dem Semester ableiten, wenn die Überschrift ihn falsch nennt (Korrektur im Protokoll KORR)."""
    msem = re.match(r'^(\d+)\. (?:und \d+\. )?Semester\b', text)
    if msem and cur and len(cur) == 1 and wort == 'Jahrgang' and frisch:
        soll = (int(msem.group(1)) + 1) // 2
        if soll != cur[0] and 1 <= soll <= 5:
            KORR.append('Jahrgang %d laut Überschrift, aber %s. Semester -> Jahrgang %d' % (cur[0], msem.group(1), soll))
            cur = [soll]
    return cur


def _abschnittswechsel(bk, text, cur, mode):
    """Zwischenüberschrift: Modus wechseln (Lehrstoff, Bildungs- und Lehraufgabe, ausgeschlossen) oder als Überschrift ablegen."""
    if re.match(r'^Lehrstoff(?! der Vertiefung)', text):
        mode = 'ls'
        rest = re.sub(r'^Lehrstoff[^:]*:\s*', '', text)
        if rest and cur:
            _ablegen(bk, cur, mode, ('P', rest))
        return mode
    if re.match(r'^Bildungs- und Lehraufgaben?', text):
        return 'bl'
    if re.match(r'^(Schularbeiten|Didaktische Grundsätze|Lehrstoff der Vertiefung)', text):
        return None
    # andere Zwischenueberschrift (zB "Bereich ..." als Ueberschrift)
    if cur and mode:
        _ablegen(bk, cur, mode, ('H', text))
    return mode


def segmente(lines, a, b, wort, default=None):
    """dict stufe -> {'ls': [...], 'bl': [...]} (Lehrstoff- bzw. Bildungs-und-Lehraufgabe-Zeilen)."""
    bk = {}
    frisch = False
    cur, mode = _stufe_in_ueberschrift(lines, a, wort, default)
    for i in range(a + 1, b):
        L = lines[i]
        if L.strip().startswith('|'):
            continue
        k, t = heading(L)
        text = clean(t if k else L)
        st = m_stufen(text, wort)
        if st:
            cur = st; mode = 'so'; frisch = True
            continue
        cur = _semester_korrigieren(text, cur, wort, frisch)
        frisch = False
        if not k and re.match(r'^(Lehrstoff(?! der Vertiefung)|Bildungs- und Lehraufgaben?|Schularbeiten|Didaktische Grundsätze)[^:]{0,40}:', text):
            k = 'P'
        if k:
            mode = _abschnittswechsel(bk, text, cur, mode)
            continue
        if cur and mode:
            _ablegen(bk, cur, mode, ('A' if ist_aufzaehlung(L) else 'P', text))
    return bk
