"""Hilfen zum Erzeugen der berufsbildenden Lehrpläne (gen_bhs.py): Anlagen finden, Gegenstände je Stufe lesen,
Stundentafel-Abgleich, PDF- und Stammfassungs-Anlagen. LOG und PRUEF sammeln die Befunde für gen_bhs.py."""
import sys, re, os, json
sys.path.insert(0, os.path.dirname(__file__))
from common import *
import bhs
import stundentafel
PRUEF = []


def norm(x):
    x = re.sub(r'\(.*?\)', '', x.lower()).replace('ß', 'ss')
    x = x.replace('u.', 'und').replace('–', '-')
    return re.sub(r'[^a-zäöüß]', '', x)


def pruefen(L, a, b, eintraege, label, nst=5):
    soll = stundentafel.gegenstaende(L, a, b)
    ist = set(norm(e['fach']) for e in eintraege)
    fehl = []
    for nr, nm, std in soll:
        n = norm(nm)
        if re.search(r'religion|bewegungundsport', n):
            continue
        treffer = [e for e in eintraege if (lambda i: n[:14] in i or i[:14] in n)(norm(e['fach']))]
        if not treffer:
            fehl.append('%s %s' % (nr, nm))
            continue
        kl = set(e['klasse'] for e in treffer)
        soll_kl = [j + 1 for j, h in enumerate(std[:nst]) if h] if nst else []
        if soll_kl and set(soll_kl) - kl:
            fehl.append('%s %s: Stufen %s ohne Eintrag' % (nr, nm, sorted(set(soll_kl) - kl)))
    PRUEF.append((label, len(soll), fehl))

LOG = []
MITNEHMEN = ('Pflichtgegenstand', 'Verbindliche Übung', 'Ausbildungsschwerpunkt (schulautonomer Erweiterungsbereich)', 'Seminar (schulautonomer Erweiterungsbereich)')


def anlagen(L, prefix_rx):
    """Liste (start, bezeichnung, titelzeile) der Anlagen, deren Bezeichnung prefix_rx trifft."""
    out = []
    for i, l in enumerate(L):
        m = re.match(r'^## \[\w+\] Anlage ([A-Z]?\d+(?:\.\d+)?[a-zA-Z]*)\b ?(.*)$', l)
        if m:
            titel = m.group(2).strip()
            if (re.search(r'(FÜR|–|-|FÜR WIRTSCHAFTLICHE BERUFE –)$', titel) or L[i + 1].startswith('FACHRICHTUNG')) and i + 1 < len(L):
                titel = titel + ' ' + L[i + 1].strip()
            j = i + 1
            while not titel and j < i + 4:
                k, t = bhs.heading(L[j])
                if t and 'LEHRPLAN' in t.upper():
                    titel = t
                j += 1
            out.append([i, m.group(1), clean(titel)])
    res = []
    for n, (i, bez, titel) in enumerate(out):
        e = out[n + 1][0] if n + 1 < len(out) else len(L)
        if re.fullmatch(prefix_rx, bez):
            res.append((i, e, bez, titel))
    return res


def lauf(L, a, b, wort, schulart, offset, bgbl, anlage_txt, gnr, extra, alle, fachname=None, default=None, verweis=None):
    out = []
    for t, s, e, kat, sp in bhs.faecher(L, a, b):
        name = fachname(t) if fachname else titel_fach(t)
        if name is None:
            continue
        if kat not in MITNEHMEN:
            continue
        bk = bhs.segmente(L, s, e, wort, default=default)
        if not bk and verweis:
            kopie = verweis(name, ' '.join(L[s:e]))
            if kopie:
                for k_ in kopie:
                    x = json.loads(json.dumps(k_))
                    x.update(extra)
                    x['hinweis'] = 'Laut %s: „%s“ – Inhalt deshalb aus der verwiesenen Anlage übernommen.' % (anlage_txt.split(' (')[0], re.sub(r'^.*?((?:Wie|Siehe)[^.]*?Anlage [^.)]*\)?).*$', r'\1', ' '.join(L[s + 1:e]))[:160])
                    out.append(x)
                continue
        if not bk:
            if 'Bewegung und Sport' in name:
                continue  # eigener Lehrplan, siehe bewegung_und_sport
            LOG.append('%s %s: %s (%s) ohne Stufengliederung, Zeilen %d-%d' % (schulart, extra.get('fachrichtung', ''), name, kat, s, e))
            continue
        for n in sorted(bk):
            if n not in alle:
                continue
            th, quelle = bhs.themen_stufe(bk[n])
            if not th:
                LOG.append('%s %s: %s Stufe %d ohne Themen' % (schulart, extra.get('fachrichtung', ''), name, n))
                continue
            x = dict(extra)
            x['kategorie'] = kat
            if sp:
                x['ausbildungsschwerpunkt'] = sp
            if quelle == 'bl':
                x['themen_aus'] = 'Bildungs- und Lehraufgabe (kein eigener Lehrstoff-Abschnitt)'
            out.append(eintrag(schulart, n + offset, n, name, th, bgbl, anlage_txt, gnr, extra=x))
    return out


import pdflines
PDFDIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'pdf')
RIS = 'https://www.ris.bka.gv.at/Dokumente/Bundesnormen/'


def pdf_anlage(pdfpfad, L_html, a_html, b_html, wort, schulart, offset, bgbl, anlage_txt, gnr, extra, alle, default=None):
    """Anlage, die im RIS nur als PDF dokumentiert ist: Inhalt aus dem PDF, Ethik aus den im HTML
    wiedergegebenen, nicht eingearbeiteten Novellierungsanweisungen."""
    nor, datei = pdfpfad.split('/')
    P = pdflines.umwandeln(open(os.path.join(PDFDIR, datei.replace('.pdf', '.txt')), encoding='utf-8').read())
    r = lauf(P, 0, len(P), wort, schulart, offset, bgbl, anlage_txt + ' – im RIS als PDF dokumentiert', gnr, extra, alle, fachname=fachname_bhs, default=default)
    for e in r:
        e['quelle']['url'] = RIS + pdfpfad
        e['quelle']['fassung'] = 'PDF-Anlage %s (Stand der Kundmachung); im RIS als PDF dokumentiert, spätere Novellierungsanweisungen nur im HTML der geltenden Fassung (Fassung vom 05.12.2026)' % datei
    hat_ethik = any(e['fach'] == 'Ethik' for e in r)
    if not hat_ethik and L_html is not None:
        r2 = lauf(L_html, a_html, b_html, wort, schulart, offset, bgbl, anlage_txt + ' – Unterabschnitt Ethik, eingefügt durch Novellierungsanweisung (im RIS nicht in die PDF-Anlage eingearbeitet)', gnr, extra, alle,
                  fachname=lambda t: 'Ethik' if 'ETHIK' in t.upper() else None)
        r += r2
    return r


STAMM340 = 'https://ogd.ris.bka.gv.at/Dokumente/BgblAuth/BGBLA_2015_II_340/COO_2026_100_2_%s.pdf'


def aus_stamm(r, bez, nr, fehlt, extra, wort, schulart, stufen, was):
    """Ersetzt bzw. ergaenzt Faecher, die in der konsolidierten Fassung fehlen, aus der Stammfassung BGBl. II Nr. 340/2015."""
    r = [e for e in r if e['fach'] not in fehlt]
    txt = os.path.join(PDFDIR, 's340_%s.txt' % nr)
    if not os.path.exists(txt):
        os.system('pdftotext -layout %s %s' % (os.path.join(PDFDIR, 's340_%s.pdf' % nr), txt))
    P = pdflines.umwandeln(open(txt, encoding='utf-8').read())
    r2 = lauf(P, 0, len(P), wort, schulart, 8, 'BGBl. II Nr. 340/2015 (Stammfassung, Anlage %s)' % bez,
              'Anlage %s, Abschnitt VI – aus der authentischen Stammfassung (PDF), weil die konsolidierte Fassung im RIS diese Unterabschnitte nicht enthält' % bez,
              '20009369', extra, stufen, fachname=lambda t: (fachname_bhs(t) if fachname_bhs(t) in fehlt else None))
    for e in r2:
        e['quelle']['url'] = STAMM340 % nr
        e['quelle']['fassung'] = 'Stammfassung BGBl. II Nr. 340/2015 (authentisch, PDF); spätere Änderungen an diesen Unterabschnitten in den Novellen nicht festgestellt, aber nicht vollständig geprüft'
        e['hinweis'] = 'In der konsolidierten Fassung im RIS (Fassung vom 05.12.2026) fehlt in Anlage %s: %s. Inhalt deshalb aus der Stammfassung.' % (bez, was)
    LOG.append('%s aus Stammfassung ergaenzt: %s' % (bez, sorted(set(e['fach'] for e in r2))))
    return r + r2


def dedupe_eintraege(r, label):
    seen = set(); out = []
    for e in r:
        k = (e['fach'], e['klasse'], json.dumps(e['themen'], ensure_ascii=False), e.get('ausbildungsschwerpunkt'))
        if k in seen:
            LOG.append('%s: doppelter Abschnitt im RIS-Text entfernt: %s, Stufe %s' % (label, e['fach'], e['klasse']))
            continue
        seen.add(k); out.append(e)
    return out


def fachname_bhs(t):
    t = re.sub(r'^\d+(\.\d+)*\.?\s+(?=[A-ZÄÖÜ])', '', t.strip())
    ma = re.search(r'\s(Ausbildungsschwerpunkt [A-ZÄÖÜ][a-zäöü].*)$', t)
    if ma and t[:ma.start()].upper() == t[:ma.start()]:
        t = ma.group(1)
    mv = re.match(r'^Vertiefung Allgemeinbildung\s+(.*)$', t)
    if mv:
        t = mv.group(1)
    t = titel_fach(t)
    t = re.sub(r'\s*\((mit Übungen|einschließlich[^)]*)\)$', lambda m: ' (' + m.group(1) + ')', t)
    return t
