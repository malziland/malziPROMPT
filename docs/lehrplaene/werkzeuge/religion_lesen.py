"""Religion-Lehrpläne lesen: Stufenmarken, Themen und Lehrstoff-Bereiche einer Anlage (zu gen_religion.py)."""
import re
from common import clean, kuerzen, dedupe, LEER_AUFZ

HEAD = re.compile(r'^## \[([A-Za-z0-9-]+)\] ?(.*)$')
ROEM = {'I': 1, 'II': 2, 'III': 3, 'IV': 4, 'V': 5, 'VI': 6}

# ------------------------------------------------------------------------------------------------ Stufenmarken
_ZAHLEN = r'(\d+)\.?(?:\s*(?:,|und|bis|–|-)\s*(\d+)\.?)?(?:\s*(?:,|und|bis|–|-)\s*(\d+)\.?)?'


def _liste(m, text):
    z = [int(x) for x in m.groups() if x]
    if len(z) == 2 and re.search(r'bis|–|-', text[m.start():m.end()]):
        return list(range(z[0], z[1] + 1))
    return z


MARKEN = [
    ('schulstufe', re.compile(_ZAHLEN.replace(r'(\d+)\.?(?:', r'(\d+)\.\s*(?:', 1) + r'\s*SCHULSTUFE\b', re.I)),
    ('klasse', re.compile(r'(\d+)\.\s*KLASSE\b', re.I)),
    ('jahrgang', re.compile(r'\b([IV]+)\.?\s*JAHRGANG\b|(\d)\.\s*JAHRGANG\b', re.I)),
    ('semester', re.compile(r'(\d+)\.\s*(?:(?:und|bis|–|-)\s*(\d+)\.\s*)?SEME?STER\b', re.I)),
    ('semester', re.compile(r'SEMESTER\s+(\d+)(?:\s*(?:und|bis|–|-)\s*(\d+))?', re.I)),
]
SATZ = re.compile(r'\b(gilt|gelten|werden|wird|umfasst|sind|ist|soll|sollen|kann|können|obliegt|bestehen|besteht|entsprechen|entspricht)\b')


def marken(text, max_len=170, ueberschrift=False):
    """Stufenmarken einer Zeile: dict art -> Liste, Rest der Zeile nach der letzten Marke. Nur kurze Zeilen,
    die kein Satz sind (Verweise im Fließtext auf andere Stufen sind keine Marken)."""
    t = clean(text)
    if not ueberschrift and (len(t) > max_len or SATZ.search(re.sub(r'\([^)]*\)', '', t))):
        return None, None
    st, ende = {}, 0
    if re.match(r'^(VORSCHULSTUFE|Vorschulstufe)\b', t):
        st['schulstufe'] = [0]
        ende = len('Vorschulstufe')
    for art, rx in MARKEN:
        for m in rx.finditer(t):
            if art == 'jahrgang':
                n = ROEM.get(m.group(1)) if m.group(1) else int(m.group(2))
                st['jahrgang'] = [n]
            elif art == 'schulstufe':
                st['schulstufe'] = _liste(m, t)
            elif art == 'semester' and 'semester' in st:
                continue
            else:
                z = [int(x) for x in m.groups() if x]
                st[art] = list(range(z[0], z[-1] + 1)) if len(z) == 2 and re.search(r'bis|–|-', m.group(0)) else z
            ende = max(ende, m.end())
    if not st:
        return None, None
    # „Vorschulstufe“ am Anfang ist selbst die Marke; eine weitere gibt es dann nicht immer
    if not ueberschrift and not re.match(r'^(VORSCHULSTUFE|Vorschulstufe)', t) \
            and min(m.start() for _, rx in MARKEN for m in rx.finditer(t)) > 20:
        return None, None
    rest = t[ende:]
    rest = re.sub(r'^\s*[\]):]*\s*', '', rest)
    if re.fullmatch(r'\([^()]*\):?', rest):
        rest = ''
    return st, rest


# ------------------------------------------------------------------------------------------------ Themen
GENERISCH = re.compile(
    r'^(Lehrstoff|LEHRSTOFF|Kernbereich\s*\d*|Erweiterungsbereich|Themen|Inhalte|Kompetenzen|Lerninhalte|Lehrinhalte|'
    r'LEITMOTIV|Leitmotiv|ZIELE|Ziele|INHALTE ?/ ?KERNBEREICH|Kompetenzbereich .*|Anwendungsbereiche?|'
    r'Die Schülerinnen und Schüler(?: können| sollen)?|Die Schüler und Schülerinnen sollen|Schülerinnen und Schüler|'
    r'(?:\d+\.\s*)?Themenbereiche und an Kompetenzen orientierte Einzelthemen.*|Kompetenzmodul \d+|'
    r'.*Kompetenzbeschreibungen und Anwendungsbereiche, Lehrstoff.*|Lehrstoff und Kompetenzen|'
    r'Grundstufe I+|KERNTHEMEN|ERWEITERUNGSTHEMEN|Weitere Themen|der Oberstufe\)?|Inhalte [A-E]|Gemeinsame Lehrinhalte für A und B|Semester|Vorschläge zu(?:m Inhalt|r Auswahl)|Die Lernenden|KOMPETENZEN|Unterrichtshinweis – Kommentar|Inhaltliche Schwerpunkte – Lernziele|Auswählbare biblische Schriftstellen ua|Lehrstoff – inhaltliche Schwerpunkte'
    r')[:.]?$')
VORSPANN = re.compile(r'^(?:(?:\d+\.)+\d*\.?\s+|\d+\.\s+(?=[A-ZÄÖÜ„])|[a-z]\)\s+|[A-Z]\.\s+(?=[A-ZÄÖÜ])|'
                      r'Lernschwerpunkt:\s*|Kernbereich\s*\d+:\s*|Lehrstoff:?\s+|THEMENBEREICH\s*\d+:\s*|Themenbereich\s*\d+:\s*|'
                      r'LEITMOTIV:\s*|Leitmotiv:\s*|INHALTE ?/ ?KERNBEREICH:\s*|–\s+)+')
NACHSPANN = re.compile(r'\s*\((?:I{1,3}|1)\s+[psfzr]\s+\d\)$|\s*\(Kompetenz(?:en)?\s+[IVXL]+[^()]*\)\s*$|\s+Kompetenz\s+\d+(?:,\s*Kompetenz\s+\d+)*$|(?<=[a-zäöüß])\d{1,2}$|\s*\((?:K|TK|Kompetenz)\s*\d[^()]*\)\s*[.;,]?$|\s*–\s*Kompetenzmodul\s*\d+$|\s*\(Kompetenzmodul\s*\d+\)$')
BIBELSTELLE = re.compile(r'^(?:\d\s?)?[A-ZÄÖÜ][a-zäöü]{0,5}\.?\s?\d+(?:[\d,.;:\s–\-]|ff?\b|[ab]\b)*$')


def thema(x):
    x = clean(x)
    for _ in range(3):
        x = VORSPANN.sub('', x).strip()
        x = NACHSPANN.sub('', x).strip()
    x = x.strip(' :;,')
    if not x or GENERISCH.match(x) or LEER_AUFZ.match(x) or re.fullmatch(r'[\d.\s]+|[–\-•□·]+', x) \
            or BIBELSTELLE.match(x) or len(x) < 4:
        return None
    return kuerzen(x)


def saetze(text):
    return [x.strip() for x in re.split(r'(?<=[a-zäöüß\)])[.!]\s+(?=[A-ZÄÖÜ„])', text) if len(x.strip()) > 3]


def themen_aus(tok, modus):
    out = []
    for art, text in tok:
        x = clean(text)
        if modus == 'kurz' and art == 'H' and len(x) > 60 and re.match(r'^(Die Schülerinnen|Die Absolventinnen)', x):
            continue
        if art == 'P' and modus == 'kurz':
            if len(x) > 130 or (x.endswith('.') and len(x) > 60) or re.match(r'^(Die Schülerinnen|Schülerinnen und Schüler|Diese |Es |Im |In der |Für |Bei )', x):
                continue
            teile = [x]
        elif art == 'P' and modus == 'saetze' and len(x) > 170:
            teile = saetze(x)
        else:
            teile = [x]
        for t in teile:
            t = thema(t)
            if t:
                out.append(t)
    return dedupe(out)


# ------------------------------------------------------------------------------------------------ Lesen
def tokens(L, a, b):
    """(index, art, text, tag): art H Überschrift, A Listenpunkt, P Zeile."""
    for i in range(a, b):
        l = L[i]
        if 'Seitenanfang' in l or l.startswith('## Beachte'):
            break
        s = l.strip()
        if not s or re.fullmatch(r'[|\s]+', s):
            continue
        m = HEAD.match(l)
        if m:
            yield i, 'H', m.group(2).strip(), m.group(1)
            continue
        if l.startswith('- '):
            c = l
            while c.startswith('- '):
                c = c[2:]
            c = c.strip()
            if not c or LEER_AUFZ.match(c) or re.fullmatch(r'[\d.]+|[–\-•□·]|„?\d+[\d.]*', c):
                continue
            yield i, 'A', c, None
            continue
        if re.fullmatch(r'[–\-•□·]|„?\d+(\.\d+)*\.?|[a-z]\)', s):
            continue
        yield i, 'P', s, None


START = r'^(?:\d+(?:\.\d+)*\.?\s*)?(?:Lehrstoff|LEHRSTOFF)|Themenbereiche und an Kompetenzen orientierte Einzelthemen|INHALTE ?/ ?KERNBEREICH|' \
        r'Kompetenzen und ihnen zugeordnete Einzelthemen|Kompetenzbeschreibungen und Anwendungsbereiche'
STOP = r'^(?:\d+(?:\.\d+)*\.?\s*)?(Bildungs- ?und Lehraufgaben?|BILDUNGS- UND LEHRAUFGABEN?|Didaktische Grundsätze|' \
       r'DIDAKTISCHE|ALLGEMEINE DIDAKTISCHE|Allgemeindidaktische|Religionsdidaktische|Religionspädagogische Prinzipien|' \
       r'ZIELE|Ziele|Kompetenzmodell|Präambel|Grundkompetenzen|Zentrales fachliches Konzept|Zentrale fachliche|' \
       r'Kompetenzbeschreibungen pro Schulstufe|Interreligiös vereinbarte|Anwendungsbereiche?$|BILDUNGSZIEL|' \
       r'Art des Lehrplanes|Kompetenzen:?$|Kompetenzen \(|Semesterübergreifendes)'


class _Leser:
    """Zustand beim Lesen eines Lehrstoff-Bereichs: Stufenstand, laufende Gruppe, Schalter „aktiv“."""

    def __init__(self, cfg):
        self.cfg = cfg
        self.start = re.compile(cfg.get('start', START))
        self.stop = re.compile(cfg.get('stop', STOP))
        self.aktiv = cfg.get('aktiv', False)
        self.stand = dict(cfg.get('stand', {}))
        self.gruppen = []
        self.akt = None

    def neue_gruppe(self):
        self.akt = (dict(self.stand), [])
        self.gruppen.append(self.akt)

    def marke_der_zeile(self, art, text):
        """Stufenmarke der Zeile (aus MARKEN, „extra_marken“, abzüglich „keine_marke“) und der Rest der Zeile."""
        cfg = self.cfg
        st, rest = marken(text, cfg.get('marke_max', 170), art == 'H') if art in ('H', 'P') else (None, None)
        if art == 'H' and re.match(r'(?i)^lehrplan\b', text):
            st = None  # Titel der Anlage: Stufenangaben dort nennen den Geltungsbereich
        for rx, z in cfg.get('extra_marken', ()):
            m = re.search(rx, text) if art in ('H', 'P') else None
            if m:
                st, rest = dict(z), text[m.end():].strip(' :')
        if st is not None and cfg.get('keine_marke') and re.search(cfg['keine_marke'], text):
            st = None
        return st, rest

    def start_zeile(self, art, text, st):
        """Zeile, die den Lehrstoff-Bereich beginnt. True, wenn sie damit erledigt ist (ohne eigene Stufenmarke)."""
        if not (art in ('H', 'P') and self.start.search(text) and len(text) < 260):
            return False
        self.aktiv = True
        if st is not None:
            return False
        m = self.start.search(text)
        rest = text[m.end():].strip(' :')
        if self.cfg.get('start_ganz'):
            rest = text
        if rest and not self.cfg.get('start_rest', True):
            rest = ''
        if rest:
            if self.akt is None:
                self.neue_gruppe()
            self.akt[1].append(('H', rest))
        return True

    def marke_uebernehmen(self, st, rest):
        """Neue Stufenmarke: Stand fortschreiben, neue Gruppe beginnen, Rest der Zeile als Überschrift ablegen."""
        cfg = self.cfg
        self.aktiv = self.aktiv or bool(cfg.get('marke_aktiviert'))
        if cfg.get('marke_stop') and re.search(cfg['marke_stop'], rest or ''):
            self.aktiv, rest = False, ''
        if self.akt is not None and not self.akt[1] and set(st) == {'semester'} and self.akt[0].get('semester'):
            # zwei Semestermarken ohne Text dazwischen („1. Semester“, „2. Semester“): gemeinsamer Stoff
            st = {'semester': sorted(set(self.akt[0]['semester']) | set(st['semester']))}
        neu = dict(self.stand)
        if set(st) & {'schulstufe', 'klasse', 'jahrgang'}:
            for k in ('semester',) + (('klasse', 'jahrgang', 'schulstufe') if cfg.get('marken_ersetzen', True) else ()):
                neu.pop(k, None)
        neu.update(st)
        self.stand = neu
        self.neue_gruppe()
        rest = re.sub(r'^\s*(?:–\s*)?Kompetenzmodul\s*\d+\s*', '', rest or '')
        rest = re.sub(r'^(?:LEITMOTIV|Leitmotiv):?\s*', '', rest)
        if rest:
            self.akt[1].append(('H', rest))

    def zeile(self, art, text):
        """Eine Zeile verarbeiten: Bereich beenden, Marke setzen oder Zeile der laufenden Gruppe anhängen."""
        if art in ('H', 'P') and self.stop.search(text) and not self.start.search(text) and len(text) < 200:
            self.aktiv = False
            self.akt = None
            return
        st, rest = self.marke_der_zeile(art, text)
        if self.start_zeile(art, text, st):
            return
        if st is not None:
            self.marke_uebernehmen(st, rest)
            return
        if not self.aktiv:
            return
        if self.akt is None and self.cfg.get('nur_mit_marke'):
            return
        if self.akt is None:
            self.neue_gruppe()
        self.akt[1].append((art, text))


def lesen(L, a, b, cfg):
    """Liefert Liste (stand, [(art,text)]) in Textfolge; stand = dict art -> Liste."""
    leser = _Leser(cfg)
    for i, art, text, tag in tokens(L, a, b):
        if cfg.get('bis') and re.search(cfg['bis'], text):
            break
        if art == 'H' and tag == 'Anlagenbez' and i == a:
            text = re.sub(r'^Anlage\s*\d*\s*', '', text)
            if not text:
                continue
        leser.zeile(art, text)
    return leser.gruppen
