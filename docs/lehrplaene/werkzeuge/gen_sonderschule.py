"""Erzeugt daten/sonderschule.json aus den Lehrplänen der Sonderschulen (BGBl. II Nr. 280/2024, Gesetzesnummer 20012709,
Anlagen 1–7; Kopf und Fassung setzt ris_pruefen.py --quelle-setzen).

Aufbau wie die Lehrpläne 2023 (Volksschule, Mittelschule): Fachlehrpläne im Achten Teil (Anlagen 1–3) bzw. Siebenten
Teil (Lehrplanzusätze, Anlagen 4–7). Themen aus den Abschnitten „Kompetenzbeschreibungen“/„Angestrebte Kompetenzen“.
Stufen:
- „1. Klasse:“ (Anlage 2, Sekundarstufe) → schulstufe 5–8, klasse 1–4
- „Grundstufe I/II“ (Anlage 1) → schulstufe null, schulstufen [1, 2] bzw. [3, 4]
- ohne Aufteilung (z. B. „1. bis 9. Schulstufe“, „Vorschulstufe, 1. bis 9. Schulstufe“) → schulstufe null,
  schulstufen = Liste (0 = Vorschulstufe)

Aufruf: python3 -I werkzeuge/gen_sonderschule.py QUELLEN daten/
"""
import os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import basis_ergaenzung as B
import neu
from common import clean, titel_fach, ist_aufzaehlung, kuerzen

Q, OUT = sys.argv[1], sys.argv[2]
GNR = '20012709'

from lp2023 import *
import lp2023


SCHULART = 'Sonderschule'


# ------------------------------------------------------------------ Inkrafttreten (§ 3 der Verordnung BGBl. II Nr. 280/2024)
NEU_AB = {1: '2025-09-01', 5: '2025-09-01', 2: '2026-09-01', 6: '2026-09-01', 3: '2027-09-01', 7: '2027-09-01',
          4: '2028-09-01', 8: '2028-09-01', 9: '2029-09-01'}
STICHTAG = '2026-12-08'


def stufen_von(e):
    return e.get('schulstufen') or [e['schulstufe']]


def neu_kennzeichnen(e):
    st = stufen_von(e)
    e['in_kraft_ab'] = {str(x): NEU_AB[x] for x in st if x in NEU_AB}
    offen = [x for x in st if x in NEU_AB and NEU_AB[x] > STICHTAG]
    if offen:
        satz = ('Schulstufenweise in Kraft (§ 3): %s. Bis dahin gilt für %s der bisherige Lehrplan (BGBl. Nr. 134/1963, '
                'Anlagen C 1 bis C 5, siehe Einträge mit „gilt_bis“).') % (
            ', '.join('%d. Schulstufe ab %s' % (x, B.common.datum_de(NEU_AB[x]) if hasattr(B.common, 'datum_de') else NEU_AB[x]) for x in offen),
            'diese Schulstufen' if len(offen) > 1 else 'diese Schulstufe')
        e['hinweis'] = ((e.get('hinweis') or '') + ' ' + satz).strip()
    if 0 in st:
        e['hinweis'] = ((e.get('hinweis') or '') + ' Die Vorschulstufe nennt § 3 nicht eigens.').strip()



# ------------------------------------------------------------------ bisheriger Lehrplan, BGBl. Nr. 134/1963 Anlagen C 1 bis C 5
ALT_GNR = '10009275'
ALT_BIS = {1: '2025-08-31', 5: '2025-08-31', 2: '2026-08-31', 6: '2026-08-31', 3: '2027-08-31', 7: '2027-08-31',
           4: '2028-08-31', 8: '2028-08-31', 9: '2029-08-31'}
FACH_ZEILE = re.compile(r'^(.+?)\s+(Bildungs- und Lehraufgabe|Lehrstoff|Didaktische Grundsätze)\b.*$')


def alt_stufen(text, standard):
    t = text
    m = re.search(r'(\d)\.\s*(?:und|bis)\s*(\d)\.\s*Schulstufe', t)
    if m:
        return list(range(int(m.group(1)), int(m.group(2)) + 1))
    m = re.search(r'(\d)\.\s*Schulstufe', t)
    if m:
        return [int(m.group(1))]
    if re.search(r'Grundstufe I und II', t):
        return [1, 2, 3, 4]
    if re.search(r'Grundstufe II\b', t):
        return [3, 4]
    if re.search(r'Grundstufe I\b', t):
        return [1, 2]
    if re.search(r'Sekundarstufe I\b', t):
        return [5, 6, 7, 8]
    if re.search(r'Vorschulstufe', t, re.I):
        return [0]
    return standard


def _alt_kategorie(x, kat, std):
    """Kategorie und Standardstufen nach einer Überschrift (Großbuchstaben-Abschnitte, „9 A)“ usw.)."""
    if x.upper() == x and re.search(r'PFLICHTGEGENSTÄNDE UND VERBINDLICHE ÜBUNGEN', x):
        kat = 'Pflichtgegenstand oder verbindliche Übung'
    elif x.upper() == x and re.search(r'VERBINDLICHEN UND UNVERBINDLICHEN ÜBUNGEN', x):
        kat = 'Verbindliche oder unverbindliche Übung'
    elif x.upper() == x and re.search(r'VERBINDLICHE(N)? ÜBUNG', x) and not re.search(r'UNVERBINDLICH', x):
        kat = 'Verbindliche Übung'
    elif x.upper() == x and re.search(r'PFLICHTGEGENSTÄNDE', x):
        kat = 'Pflichtgegenstand'
    if re.search(r'^(\d+\. .*DER )?(UNVERBINDLICHE(N)? ÜBUNG|FREIGEGENST)', x) and x.upper() == x:
        kat = 'Freigegenstand oder unverbindliche Übung'
    if re.search(r'DEUTSCHFÖRDERKLASSE', x) and x.upper() == x:
        kat = 'Deutschförderklasse'
    if re.match(r'^9 A\)', x):
        std = [0]
    elif re.match(r'^9 [BbCc]\)', x):
        std = list(range(1, 9))
        kat = 'Pflichtgegenstand oder verbindliche Übung' if re.match(r'^9 [Bb]', x) else 'Freigegenstand oder unverbindliche Übung'
    return kat, std


def _alt_name(k, x, fach_kinds):
    """Gegenstandsname einer Überschrift (je nach Überschriftsart) oder None."""
    name = None
    m = FACH_ZEILE.match(x)
    if m and k == 'ErlUeberschrZ':
        name = m.group(1)
    elif k == 'ErlUeberschrL' and 'ErlUeberschrL' in fach_kinds:
        m2 = re.match(r'^\d+(?:\.\d+)?\.?\s+(?!Strukturgitter)([A-ZÄÖÜ].*?)(?:\s*\(.*)?:?$', x)
        if m2:
            name = m2.group(1)
    elif k in ('UeberschrG1', 'ErlUeberschrZ') and not re.match(r'^(\d|[a-z]\)|[A-Z]\.|9 )', x) and x.upper() != x \
            and not re.match(r'^(Lehrplanzusatz|Weitere Pflichtgegenstände|Freigegenstände und unverbindliche|Pflichtgegenstände und verbindliche|Handlungsfelder)', x):
        name = x
    return name


def _alt_fachliste(L, s, b, standard, fach_kinds):
    """Gegenstände des bisherigen Lehrplans ab Zeile s: Name, Startzeile, Kategorie, Standardstufen."""
    kat, std = 'Pflichtgegenstand', standard
    faecher = []
    for i in range(s + 1, b):
        k, t = neu.heading(L[i])
        if not k:
            continue
        x = clean(t)
        kat, std = _alt_kategorie(x, kat, std)
        if re.match(r'^[A-ZÄÖÜ]+TER TEIL$', x):
            kat = {'SECHSTER TEIL': 'Pflichtgegenstand', 'SIEBENTER TEIL': 'Unverbindliche Übung'}.get(x, kat)
            continue
        if k not in fach_kinds:
            continue
        name = _alt_name(k, x, fach_kinds)
        if name:
            if name.upper() == name:
                name = titel_fach(name)
            name = re.sub(r'^Deutsch, Lesen, Schreiben,? \(1\. bis 4\. Schulstufe\),?.*$', 'Deutsch, Lesen, Schreiben bzw. Deutsch', name)
            faecher.append(dict(name=clean(name.rstrip(',: ')), start=i, kat=kat, std=std))
    return faecher


def _alt_fach_lesen(L, f, ende, alles_aktiv):
    """Zeilen eines Gegenstands nach Stufen ordnen (Abschnitt „Lehrstoff“ schaltet die Aufnahme ein)."""
    buckets, akt, st = {}, alles_aktiv, f['std']
    kopf = clean(neu.heading(L[f['start']])[1])
    if 'Lehrstoff' in kopf:
        akt, st = True, alt_stufen(kopf, f['std'])
    for i in range(f['start'] + 1, ende):
        if L[i].strip().startswith('|') or L[i].startswith('## Beachte') or L[i].startswith(' zum gestaffelten'):
            continue
        k, t = neu.heading(L[i])
        text = clean(t if k else L[i])
        if k and (re.match(r'^[A-ZÄÖÜ]+TER TEIL$', text) or re.match(r'^9 [A-Ca-c]\)', text)
                  or (text.upper() == text and re.match(r'^\d+\.? [A-ZÄÖÜ]{3}', text))):
            break
        schalter = k or re.match(r'^(Lehrstoff|Bildungs- und Lehraufgabe|Didaktische Grundsätze|Lernziele)\b[^.]{0,60}:?$', text)
        if schalter:
            if re.search(r'Lehrstoff|^Handlungsfelder', text):
                akt, st = True, alt_stufen(text, f['std'])
                text = re.sub(r'^.*?Lehrstoff[^:]*:?\s*(\d\.\s*(?:und|bis)\s*\d\.\s*Schulstufe|\d\.\s*Schulstufe)?\s*', '', text)
                if not k or re.match(r'^Handlungsfelder$', text):
                    continue
            elif re.match(r'^(Didaktische Grundsätze|Bildungs- und Lehraufgabe|Lernziele)', text):
                akt = alles_aktiv
                continue
        if not akt or not text or re.match(r'^Lerninhalte/Lernziele$', text):
            continue
        zeile = ('H' if k else ('A' if ist_aufzaehlung(L[i]) else 'P'), text)
        buckets.setdefault(tuple(st), []).append(zeile)
    return buckets


def _alt_eintraege(buckets, f, anl, extra0):
    """Ein Eintrag je Stufengruppe; nur Schulstufen, für die der bisherige Lehrplan am Stichtag noch gilt."""
    out = []
    for st, zeilen in buckets.items():
        th = [x for x in neu.themen_aus(zeilen, max_plain=150) if not re.match(r'^(Beispielsweise|Handlungsfelde?r?)$', x)]
        kurz = False
        if not th and zeilen and all(a_ == 'P' for a_, _ in zeilen):
            th, kurz = [kuerzen(x) for _, p_ in zeilen for x in saetze(p_)], True
        if not th:
            B.LOG.append('%s: %s %s ohne Themen' % (anl, f['name'], st))
            continue
        gilt = [x for x in st if x == 0 or ALT_BIS.get(x, '0') >= STICHTAG]
        if not gilt:
            continue    # für diese Schulstufen bereits durch BGBl. II Nr. 280/2024 ersetzt
        x = dict(extra0)
        x['kategorie'] = f['kat']
        x['gilt_bis'] = {str(n): ALT_BIS[n] for n in gilt if n in ALT_BIS}
        hw = ['Bisheriger Lehrplan; tritt schulstufenweise außer Kraft (Art. 1 § 5 Abs. 32): %s.' % ', '.join(
            '%d. Schulstufe mit Ablauf des %s' % (n, ALT_BIS[n]) for n in gilt if n in ALT_BIS) if any(n in ALT_BIS for n in gilt)
              else 'Bisheriger Lehrplan.']
        if 0 in gilt:
            hw.append('Die Vorschulstufe nennt Art. 1 § 5 Abs. 32 nicht eigens.')
        if kurz:
            hw.append('Der Lehrstoff steht nur als kurzer Absatz im Lehrplan; die Themen sind dessen Sätze.')
        if len(gilt) < len(st):
            hw.append('Der Lehrstoff gilt laut Lehrplan für %s; für %s gilt bereits der neue Lehrplan.' % (
                ', '.join('Vorschulstufe' if n == 0 else '%d.' % n for n in st) + ' Schulstufe',
                ', '.join('%d.' % n for n in st if n not in gilt) + ' Schulstufe'))
        if len(gilt) == 1:
            out.append(B.eintrag(SCHULART, gilt[0], None, f['name'], th, anl, ALT_GNR, extra=x, hinweis=' '.join(hw)))
        else:
            x['schulstufen'] = gilt
            out.append(B.eintrag(SCHULART, None, None, f['name'], th, anl, ALT_GNR, extra=x, hinweis=' '.join(hw)))
    return out


def alt_anlage(L, a, b, bez, titel, start_rx, standard, fach_kinds, alles_aktiv=False):
    anl = 'Anlage %s (%s)' % (bez, titel)
    extra0 = {'lehrplan': titel}
    s = next((i for i in range(a, b) if re.search(start_rx, L[i])), None)
    if s is None:
        B.LOG.append('%s: Startpunkt nicht gefunden' % anl)
        return []
    faecher = _alt_fachliste(L, s, b, standard, fach_kinds)
    out = []
    for j, f in enumerate(faecher):
        ende = faecher[j + 1]['start'] if j + 1 < len(faecher) else b
        buckets = _alt_fach_lesen(L, f, ende, alles_aktiv)
        if not buckets:
            B.LOG.append('%s: %s ohne Lehrstoff (Zeilen %d-%d)' % (anl, f['name'], f['start'], ende))
            continue
        out += _alt_eintraege(buckets, f, anl, extra0)
    return out


def alt():
    L2 = B.zeilen(Q, ALT_GNR)
    titel = {'C 1': 'Lehrplan der Allgemeinen Sonderschule', 'C 2': 'Lehrplan der Sonderschule für gehörlose Kinder',
             'C 3': 'Lehrplan der Sonderschule für blinde Kinder', 'C 4': 'Lehrplan der Sonderschule für Kinder mit erhöhtem Förderbedarf',
             'C 5': 'Lehrplan der Sondererziehungsschule'}
    pos = [(i, re.match(r'^## \[Anlagenbez\] Anlage (C ?\d)', l).group(1).replace('C5', 'C 5')) for i, l in enumerate(L2)
           if re.match(r'^## \[Anlagenbez\] Anlage C ?\d', l)]
    out = []
    for n, (i, bez) in enumerate(pos):
        e = pos[n + 1][0] if n + 1 < len(pos) else len(L2)
        if bez == 'C 1':
            r = alt_anlage(L2, i, e, bez, titel[bez], r'\] 7\. BILDUNGS- UND LEHRAUFGABEN', list(range(1, 9)), ('ErlUeberschrZ', 'UeberschrG1'))
        elif bez in ('C 2', 'C 3'):
            r = alt_anlage(L2, i, e, bez, titel[bez], r'\] 8\. BILDUNGS- UND LEHRAUFGABEN', list(range(0, 9)), ('ErlUeberschrZ', 'UeberschrG1'))
        elif bez == 'C 4':
            r = alt_anlage(L2, i, e, bez, titel[bez], r'\] SECHSTER TEIL', list(range(1, 10)), ('ErlUeberschrL',))
        else:
            B.LOG.append('Anlage C 5: kein eigener Lehrstoff; der Lehrplan verweist auf Volksschule, Mittelschule, '
                         'Allgemeine Sonderschule (C 1) und Polytechnische Schule.')
            r = []
        out += r
    return out

L = B.zeilen(Q, GNR)
alle = []
for a, b, bez, titel in B.anlagen(L, r'[1-7]'):
    k, t = neu.heading(L[a + 1])
    k2, t2 = neu.heading(L[a + 2])
    lp = clean(t or '')
    if bez == '6':
        lp = clean(t + ' ' + t2)
    lp_name = re.sub(r'/(\w)', lambda m: '/' + m.group(1).upper(), titel_fach(lp))
    stufe = {'1': 'Primarstufe (1. bis 4. Schulstufe)', '2': 'Sekundarstufe I (5. bis 8. Schulstufe)'}.get(bez)
    extra = {'lehrplan': lp_name}
    if stufe:
        extra['stufe'] = stufe
    anl = 'Anlage %s (%s)' % (bez, lp_name)
    standard = {'1': ([1, 2, 3, 4], 'schulstufe'), '2': ([1, 2, 3, 4], 'klasse'),
                '3': (list(range(1, 10)), 'schulstufe')}.get(bez, ([0] + list(range(1, 10)), 'schulstufe'))
    r = lp23(L, a, b, anl, extra, 4 if bez == '2' else 0, standard, SCHULART, GNR)
    if not r:
        B.LOG.append('Anlage %s: keine Einträge' % bez)
    alle += r
for e in alle:
    neu_kennzeichnen(e)
alle += alt()
B.schreiben(os.path.join(OUT, 'sonderschule.json'), alle)
B.log_schreiben('log_sonderschule.txt')
print('\n'.join(B.LOG[:60]))
