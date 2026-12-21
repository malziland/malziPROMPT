"""Gemeinsame Hilfen: Text laden, saeubern, Themen bilden, Eintraege schreiben."""
import json, re, os

RAW = os.path.join(os.path.dirname(__file__), '..', 'raw')
ABGERUFEN = '2026-12-05'
FASSUNG = 'Bundesrecht konsolidiert, Fassung vom 05.12.2026'


def url(gnr):
    return 'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=%s' % gnr


def lines_of(gnr):
    return open(os.path.join(RAW, 'gf_%s.txt' % gnr), encoding='utf-8').read().split('\n')


EINHEIT = re.compile(r'(?:[kcdm]?m|ℝ|R|N|Z|Q|C)$')


def clean(s):
    def hoch(m):
        x = m.group(1).strip()
        vor = s_[:m.start()]
        if x in ('2', '3') and EINHEIT.search(vor):
            return '²' if x == '2' else '³'
        if re.fullmatch(r'[\d ,*)]+', x):
            return ''
        return '^' + x
    s_ = s
    s = re.sub('\x01([^\x02]*)\x02', hoch, s)
    s = s.replace('\x01', '').replace('\x02', '')
    s = re.sub(r'\s+', ' ', s).strip()
    s = re.sub(r'\s+([,;.:])', r'\1', s)
    return s


def kuerzen(s, n=170):
    s = s.strip().rstrip(';,').strip()
    if s.endswith('.') and not s.endswith('..') and not re.search(r'\b(zB|usw|bzw|ua|etc|dh|z\. ?B|Nr|Abs|lit)\.$', s):
        s = s[:-1]
    if len(s) <= n:
        return s
    # bevorzugt an Semikolon kuerzen
    cut = s.rfind(';', 0, n)
    if cut > 60:
        return s[:cut].rstrip() + ' …'
    cut = s.rfind(' ', 0, n)
    return s[:cut].rstrip(' ,;') + ' …'


def ist_aufzaehlung(line):
    return line.startswith('- ')


def aufz_inhalt(line):
    t = line
    while t.startswith('- '):
        t = t[2:]
    return t.strip()


LEER_AUFZ = re.compile(r'^(–|-|•|·|\d+[a-z]?\.|[a-z]\)|[a-z]\.|\([a-z0-9]+\)|[ivx]+\.)$')


def dedupe(xs):
    seen = set(); out = []
    for x in xs:
        k = x.lower()
        if x and k not in seen:
            seen.add(k); out.append(x)
    return out


def eintrag(schulart, schulstufe, klasse, fach, themen, bgbl, anlage, gnr, extra=None, hinweis=None):
    e = {
        'schulart': schulart,
        'schulstufe': schulstufe,
        'klasse': klasse,
        'fach': fach,
        'themen': themen,
        'quelle': {
            'bgbl': bgbl,
            'anlage': anlage,
            'fassung': FASSUNG,
            'url': url(gnr),
            'abgerufen': ABGERUFEN,
        },
    }
    if extra:
        e.update(extra)
    if hinweis:
        e['hinweis'] = hinweis
    return e


def schreiben(pfad, eintraege):
    os.makedirs(os.path.dirname(pfad), exist_ok=True)
    with open(pfad, 'w', encoding='utf-8') as f:
        json.dump(eintraege, f, ensure_ascii=False, indent=1)
        f.write('\n')
    print('geschrieben', pfad, len(eintraege), 'Eintraege')


def titel_fach(s):
    """GROSSBUCHSTABEN-Titel in Normalschreibung bringen (nur Darstellung)."""
    s = clean(s)
    zus = ''
    if ' (' in s and s.split(' (')[0].upper() == s.split(' (')[0]:
        s, zus = s.split(' (', 1)
        zus = ' (' + zus
    if s.upper() == s:
        klein = {'UND', 'FÜR', 'DER', 'DIE', 'DAS', 'IN', 'MIT', 'ALS', 'IM', 'VON', 'BZW.', 'ZU', 'AUF', 'DES', 'SOWIE', 'ODER', 'AN', 'ZUR', 'ZUM', 'AUS', 'BEI', 'NACH', 'OHNE', 'ÜBER', 'UM', 'DEN', 'DEM', 'AM', 'VOM', 'EINSCHLIESSLICH', 'WÄHREND'}
        w = []
        for i, x in enumerate(s.split(' ')):
            if i > 0 and x in klein:
                w.append(x.lower())
            else:
                w.append(x[:1] + x[1:].lower())
        s = ' '.join(w)
    return s + zus
