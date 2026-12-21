"""Religion-Lehrpläne: Anlagen einer Bekanntmachung finden, Gruppen zu Einträgen machen (zu gen_religion.py).
Gemeinsamer Zustand: Quellenordner Q (erstes Argument), gesammelte Einträge ERGEBNIS und Übersicht STATISTIK."""
import os, re, sys, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import basis_ergaenzung as B
from common import clean, titel_fach
from religion_lesen import HEAD, lesen, themen_aus

Q = sys.argv[1]

# ------------------------------------------------------------------------------------------------ Anlagen
def anlagen_von(L):
    """[(start, ende, label, titel)] aller Anlagen der Bekanntmachung."""
    idx = [i for i, l in enumerate(L) if l.startswith('## [Anlagenbez]')]
    ende = next((i for i, l in enumerate(L) if 'Seitenanfang' in l), len(L))
    out = []
    for k, i in enumerate(idx):
        e = idx[k + 1] if k + 1 < len(idx) else ende
        m = re.match(r'^## \[Anlagenbez\] (Anlage(?: \d+)?)\s*(.*)$', L[i])
        titel = m.group(2).strip()
        j = i + 1
        while not titel and j < e:
            hm = HEAD.match(L[j])
            if hm and (hm.group(1).startswith('Ueberschr') or hm.group(1) == 'Titel'
                       or (hm.group(1) == 'ErlUeberschrZ' and re.match(r'(?i)lehrplan', hm.group(2)))):
                titel = hm.group(2).strip()
                if re.match(r'^(Lehrplan|LEHRPLAN)$', titel):
                    titel = ''
            elif hm:
                break
            j += 1
        out.append((i, e, m.group(1), titel))
    return out


def gilt_text(titel):
    t = clean(titel)
    t = re.sub(r'\s+(Bildungs- und Lehraufgaben?|Erläuterungen zu den Lehrplänen|Anforderungsbereich, Kompetenzen).*$', '', t)
    t = re.sub(r':$', '', t)
    if t.upper() == t:
        t = titel_fach(t)
        t = t[:1].upper() + t[1:]
    return t


ERGEBNIS = []
STATISTIK = []


NUR = set(filter(None, os.environ.get('RELIGION_NUR', '').split(',')))


def _anlage_finden(L, gnr, label):
    """(Start, Ende, Bezeichnung, Titel) der Anlage mit dieser Bezeichnung, sonst None (mit Eintrag im Protokoll)."""
    alle = anlagen_von(L)
    an = [x for x in alle if x[2] == label]
    m = re.match(r'Anlage (\d+)$', label)
    if not an and m and all(x[2] == 'Anlage' for x in alle) and int(m.group(1)) <= len(alle):
        # RIS-Text nennt alle Anlagen nur „Anlage“; das RIS-Dokument „Anl. n“ ist die n-te.
        an = [alle[int(m.group(1)) - 1]]
    if len(an) != 1:
        B.LOG.append('%s %s: Anlage nicht eindeutig gefunden' % (gnr, label))
        return None
    return an[0]


def _nach_ziel_sammeln(gnr, label, cfg, gruppen):
    """Gruppen je Ziel (Schulart, Stufe, Klasse, Zusatz) zusammenfassen; Gruppen ohne Stufe verwerfen und protokollieren."""
    ziel = cfg['ziel']
    sammel = {}
    for stand, tok in gruppen:
        z = ziel(stand)
        if z is None:
            if any(t for t in themen_aus(tok, cfg.get('modus', 'kurz'))):
                B.LOG.append('%s %s: Themen ohne Stufe verworfen (Stand %s): %s' % (
                    gnr, label, stand, themen_aus(tok, cfg.get('modus', 'kurz'))[:3]))
            continue
        k = json.dumps(z, sort_keys=True, ensure_ascii=False)
        sammel.setdefault(k, (z, []))[1].extend(tok)
    return sammel


def _eintraege_bilden(sammel, gnr, label, bekenntnis, cfg, anl, gilt):
    """Ein Eintrag je Ziel mit seinen Themen (Filter „themen_filter“, Zusätze „extra“, „hinweis“)."""
    out = []
    for k, (z, tok) in sammel.items():
        schulart, schulstufe, klasse, x = z
        th = themen_aus(tok, cfg.get('modus', 'kurz'))
        if cfg.get('themen_filter'):
            th = [t for t in th if cfg['themen_filter'](t)]
        if not th:
            B.LOG.append('%s %s: %s %s %s ohne Themen' % (gnr, label, schulart, schulstufe, x))
            continue
        extra = {'bekenntnis': bekenntnis, 'kategorie': cfg.get('kategorie', 'Pflichtgegenstand'), 'gilt_fuer': gilt}
        extra.update(x)
        extra.update(cfg.get('extra', {}))
        e = B.eintrag(schulart, schulstufe, klasse, 'Religion (%s)' % bekenntnis, th, anl, gnr, extra=extra,
                      hinweis=cfg.get('hinweis'))
        out.append(e)
    return out


def erfassen(gnr, bekenntnis, label, cfg, L=None, a=None, b=None, titel=None):
    if NUR and gnr not in NUR:
        return []
    L = L or B.zeilen(Q, gnr)
    if a is None:
        anlage = _anlage_finden(L, gnr, label)
        if anlage is None:
            return []
        a, b, _, titel = anlage
    if cfg.get('von'):
        a = next(i for i in range(a, b) if re.search(cfg['von'], L[i]))
    if cfg.get('bis_zeile'):
        b = next((i for i in range(a + 1, b) if re.search(cfg['bis_zeile'], L[i])), b)
    gilt = cfg.get('gilt_fuer') or gilt_text(titel or '')
    gruppen = lesen(L, a, b, cfg)
    sammel = _nach_ziel_sammeln(gnr, label, cfg, gruppen)
    anl = '%s (%s)' % (label, gilt) if gilt else label
    out = _eintraege_bilden(sammel, gnr, label, bekenntnis, cfg, anl, gilt)
    STATISTIK.append((gnr, label, cfg.get('teil', ''), len(out), sum(len(e['themen']) for e in out)))
    if not out:
        B.LOG.append('%s %s %s: keine Einträge' % (gnr, label, cfg.get('teil', '')))
    ERGEBNIS.extend(out)
    return out



def nicht_erfasst(gnr, grund):
    B.LOG.append('NICHT ERFASST %s: %s' % (gnr, grund))
    STATISTIK.append((gnr, '-', 'nicht erfasst', 0, 0))


KATH = 'katholisch'
EVANG = 'evangelisch A.B. und H.B.'
ORTH = 'griechisch-orientalisch (orthodox)'
