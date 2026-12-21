"""Prüfung gegen das RIS: Einträge einer Gesetzesnummer und RIS-Anlage zuordnen, Quellenart, Sollwerte (zu ris_pruefen.py)."""
import re
from ris_abruf import datum
from ris_konstanten import EINZEL_ANLAGE, GESETZE, NACHWEIS, PDF_GESETZ, RELIGION, RELIGION_ANLAGE_OHNE_NUMMER, STATISCH


def gesetz_von(q):
    m = re.search(r'Gesetzesnummer=(\d+)', q['url'])
    if m:
        return m.group(1)
    m = re.search(r'/(NOR\d+)/\1\.html$', q['url'])
    if m and m.group(1) in STATISCH:
        return STATISCH[m.group(1)]
    for k, g in PDF_GESETZ.items():
        if k in q['url'] or k.replace('BGBLA_', '') in q['url']:
            return g
    raise ValueError('keine Gesetzesnummer: %s' % q['url'])


def ris_anlage(gnr, anlage):
    """Anlagenbezeichnung im Text → Dokumentbezeichnung im RIS (‚Anl. …‘)."""
    if gnr in EINZEL_ANLAGE:
        return EINZEL_ANLAGE[gnr], 'Anlage'
    if gnr == '10009845':
        assert anlage.startswith('Anlage A.1 '), anlage
        return 'Anl. 1/1', 'Anlage A.1'
    if gnr in RELIGION:
        n = re.match(r'Anlage(?: (\d+))?(?![0-9])', anlage).group(1)
        if gnr in RELIGION_ANLAGE_OHNE_NUMMER:
            return 'Anl. ' + n, 'Anlage'
        return 'Anl. ' + (n or '1'), 'Anlage' + (' ' + n if n else '')
    if gnr == '10008880':
        assert anlage.startswith('Anlage III'), anlage
        return 'Anl. 3', 'Anlage III'
    m = re.match(r'Anlage\s*([A-Z]?\d*(?:[./]\d+)*[a-z]?(?:/PTS|/BVJ)?)', anlage)
    b = m.group(1) if m else ''
    if gnr == '10008944' and re.match(r'Anlage (B2B|2/01b)\b', anlage):
        b = re.match(r'Anlage (B2B|2/01b)', anlage).group(1)
        return ('Anl. 2/02b' if b == 'B2B' else 'Anl. 2/01b'), 'Anlage ' + b
    if gnr == '10009275' and re.match(r'Anlage C ?\d', anlage):
        n = re.match(r'Anlage C ?(\d)', anlage).group(1)
        return 'Anl. 3/' + n, 'Anlage C ' + n
    if gnr in ('10009275', '10008568'):
        assert b == 'A', anlage
        return 'Anl. 1', 'Anlage A'
    if gnr == '10009684':
        assert b == '', anlage
        return 'Anl. 1', 'Anlage'
    if gnr in ('20007850', '20009625', '10010046', '20009603', '20009623', '20009975', '20012709'):
        return 'Anl. ' + b, 'Anlage ' + b
    if gnr in ('20009288', '20009628'):
        if '.' not in b:
            return 'Anl. ' + b, 'Anlage ' + b
        h, n = b.split('.')[0], int(b.split('.')[1])
        return ('Anl. 1.%d' % n if gnr == '20009288' and n < 10 else 'Anl. %s/%d' % (h, n)), 'Anlage ' + b
    if gnr == '10008944':
        m2 = re.match(r'([AB])(\d)(?:\.(\d))?$', b)
        x = '%d/%02d' % ('AB'.index(m2.group(1)) + 1, int(m2.group(2))) + ('.' + m2.group(3) if m2.group(3) else '')
        return 'Anl. ' + x, 'Anlage ' + b
    if gnr == '20009369':
        return 'Anl. %d/%s' % (ord(b[0]) - 64, b[1:]), 'Anlage ' + b
    raise ValueError(gnr)


def quellart(q):
    m = re.search(r'/(NOR\d+)/\1\.html$', q['url'])
    if m and m.group(1) in STATISCH:
        return 'statisch'
    if 'BgblAuth' in q['url']:
        return 'stammfassung'
    if q['url'].endswith('.pdf'):
        return 'pdf'
    return 'html'


def soll_quelle(dok, art, nw, spaeter):
    """Sollwerte für quelle.bgbl und quelle.fassung aus dem RIS-Kopf der Anlage."""
    bgbl = dok['kundmachung']
    zeit = 'in Kraft seit %s' % datum(dok['ab']) if not dok['bis'] else 'in Kraft %s bis %s' % (datum(dok['ab']), datum(dok['bis']))
    kopf = '%s in der Fassung %s, %s' % (dok['anlage'], dok['novelle'] or bgbl, zeit)
    if spaeter:
        kopf += '; danach %s (nicht eingearbeitet)' % '; '.join('ab %s Fassung %s' % (datum(x['ab']), x['novelle']) for x in spaeter)
    if art == 'html':
        return bgbl, 'Bundesrecht konsolidiert, ' + kopf
    if art == 'pdf':
        nach = '; '.join('%s: %s' % (k, v) for k, v in nw['geprueft'].items()) or 'keine spätere Änderung'
        return bgbl, '%s; Text im RIS nur als PDF-Anlage %s (Stand %s); spätere Änderungen dieser Anlage geprüft – %s' % (
            kopf, nw['datei'], nw['stand'], nach)
    nach = '; '.join('%s: %s' % (k, v) for k, v in nw['geprueft'].items())
    if art == 'statisch':
        return bgbl, ('%s; die Anlage verweist statisch: „%s“; Lehrstoff aus den RIS-Dokumenten dieser Fassung (%s); '
                      'Änderungen geprüft – %s') % (kopf, nw['verweis'], ', '.join('%s %s, in Kraft %s bis %s' % (n, a, v, b)
                                                    for n, (a, v, b) in nw['dokumente'].items()), nach)
    return bgbl, ('%s; %s fehlt im konsolidierten Text, daher aus der authentischen Stammfassung BGBl. II Nr. 340/2015; '
                  'alle späteren Änderungen dieser Anlage geprüft, keine betrifft diesen Abschnitt – %s') % (kopf, nw['abschnitt'], nach)
