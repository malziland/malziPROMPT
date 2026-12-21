"""Gemeinsame Hilfen der Ergänzungs-Erzeuger (Stand 08.12.2026): Sonderformen, weitere Bundes-Verordnungen,
Freigegenstände/Förderung, Religion, Landesrecht.

Die Rohtexte liegen nicht im Repository. Sie werden so erzeugt (Verzeichnis frei wählbar, hier QUELLEN):
    curl -A 'Mozilla/5.0' -o QUELLEN/gf/gf_<Gesetzesnummer>.html \
      'https://www.ris.bka.gv.at/GeltendeFassung.wxe?Abfrage=Bundesnormen&Gesetzesnummer=<Gesetzesnummer>&FassungVom=<Datum>'
    python3 -I werkzeuge/html2txt.py QUELLEN/gf/gf_<Nummer>.html QUELLEN/gf/gf_<Nummer>.txt
PDF-Anlagen: QUELLEN/pdf/<Datei>.pdf, daneben pdftotext -layout <Datei>.pdf <Datei>.txt.
Aufruf der Erzeuger: python3 -I werkzeuge/gen_<…>.py QUELLEN daten/
"""
import json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import common
from common import clean, titel_fach, dedupe
import bhs
import pdflines

ABGERUFEN = '2026-12-08'
common.ABGERUFEN = ABGERUFEN
common.FASSUNG = 'Bundesrecht konsolidiert, Fassung vom 08.12.2026'
RIS = 'https://www.ris.bka.gv.at/Dokumente/Bundesnormen/'
LOG = []


def zeilen(quellen, gnr):
    return open(os.path.join(quellen, 'gf', 'gf_%s.txt' % gnr), encoding='utf-8').read().split('\n')


def pdf_zeilen(quellen, datei):
    return pdflines.umwandeln(open(os.path.join(quellen, 'pdf', datei.replace('.pdf', '.txt')), encoding='utf-8').read())


def eintrag(schulart, schulstufe, klasse, fach, themen, anlage, gnr, extra=None, hinweis=None, url=None):
    e = common.eintrag(schulart, schulstufe, klasse, fach, themen, '', anlage, gnr, extra=extra, hinweis=hinweis)
    if url:
        e['quelle']['url'] = url
    return e


def anlagen(L, prefix_rx, kopf=r'Anlage', art=r'Anlagenbez'):
    """Liste (start, ende, bezeichnung, titel) der Anlagen, deren Bezeichnung prefix_rx trifft."""
    out = []
    for i, l in enumerate(L):
        m = re.match(r'^## \[' + art + r'\] ' + kopf + r' ?([A-Z]?\d+(?:[./]\d+)*[a-zA-Z]*(?:/[A-Z]+)?)\b ?(.*)$', l)
        if m:
            titel = m.group(2).strip()
            j = i + 1
            while j < len(L) and j < i + 4 and (not titel or re.search(r'(FÜR|–|-|UND)$', titel)):
                k, t = bhs.heading(L[j])
                if not k and titel and L[j].strip() and L[j].strip().upper() == L[j].strip():
                    t = L[j].strip()   # umbrochener Titel als Klartextzeile
                if t and not re.match(r'^(I\.|1\.)\s', t):
                    titel = (titel + ' ' + t).strip()
                j += 1
            out.append([i, m.group(1), clean(titel)])
    res = []
    for n, (i, bez, titel) in enumerate(out):
        e = out[n + 1][0] if n + 1 < len(out) else len(L)
        if re.fullmatch(prefix_rx, bez):
            res.append((i, e, bez, titel))
    return res


def fachname(t):
    t = t.strip()
    # zusammengesetzte Überschrift „7b. … UND SEMINARE 7b.1 UNTERNEHMENS- …“, „4.a.2 SERVICEORGANISATION …“: letzter Teil
    teile = list(re.finditer(r'(?:^|\s)\d+[a-z]?(?:\.[a-z0-9]+)+\.?\s+(?=[A-ZÄÖÜ])', t))
    if teile:
        t = t[teile[-1].end():]
    t = re.sub(r'^A\.\s*2\.?\s*Schulautonome Vertiefung(?:en)?\s+', '', t)
    t = re.sub(r'\s+Bildungs- und Lehraufgaben?\b.*$', '', t)
    t = re.sub(r'^\d+(\.\d+)*\.?(-\d+)?\s+(?=[A-ZÄÖÜ])', '', t)
    ma = re.search(r'\s(Ausbildungsschwerpunkt [A-ZÄÖÜ][a-zäöü].*)$', t)
    if ma and t[:ma.start()].upper() == t[:ma.start()]:
        t = ma.group(1)
    mv = re.match(r'^Vertiefung Allgemeinbildung\s+(.*)$', t)
    if mv:
        t = mv.group(1)
    t = titel_fach(t)
    t = re.sub(r'\s*\((mit Übungen|einschließlich[^)]*)\)$', lambda m: ' (' + m.group(1) + ')', t)
    return t


PFLICHT = ('Pflichtgegenstand', 'Verbindliche Übung', 'Ausbildungsschwerpunkt (schulautonomer Erweiterungsbereich)',
           'Seminar (schulautonomer Erweiterungsbereich)')
FREI = ('Freigegenstand', 'Unverbindliche Übung')
FOERDER = ('Förderunterricht', 'Deutschförderklasse')


def lauf(L, a, b, wort, schulart, stufe_von, anlage_txt, gnr, extra, alle, kategorien=PFLICHT, fn=fachname,
         default=None, url=None, start_kat='Pflichtgegenstand', verweis=None, kinds=('UeberschrG1', 'ErlUeberschrZ')):
    """Einträge je Gegenstand und Stufe. stufe_von(n) -> (schulstufe, klasse, zusatz)."""
    out = []
    for t, s, e, kat, sp in bhs.faecher(L, a, b, kinds=kinds, start_kat=start_kat):
        name = fn(t)
        if name is None or kat not in kategorien:
            continue
        bk = bhs.segmente(L, s, e, wort, default=default)
        if not bk and verweis:
            kopie = verweis(name, ' '.join(L[s:e]), kat)
            for x in kopie or []:
                x = json.loads(json.dumps(x))
                x.update(extra)
                x['kategorie'] = kat
                x['quelle']['anlage'] = anlage_txt
                if url:
                    x['quelle']['url'] = url
                out.append(x)
            if kopie:
                continue
        if not bk:
            if 'Bewegung und Sport' not in name:
                LOG.append('%s %s: %s (%s) ohne Stufengliederung, Zeilen %d-%d' % (schulart, extra, name, kat, s, e))
            continue
        for n in sorted(bk):
            if n not in alle:
                continue
            th, quelle = bhs.themen_stufe(bk[n])
            if not th:
                LOG.append('%s %s: %s Stufe %d ohne Themen' % (schulart, extra, name, n))
                continue
            x = dict(extra)
            x['kategorie'] = kat
            if sp:
                x['ausbildungsschwerpunkt'] = sp
            if quelle == 'bl':
                x['themen_aus'] = 'Bildungs- und Lehraufgabe (kein eigener Lehrstoff-Abschnitt)'
            schulstufe, klasse, zusatz = stufe_von(n)
            x.update(zusatz)
            out.append(eintrag(schulart, schulstufe, klasse, name, th, anlage_txt, gnr, extra=x, url=url))
    return out


def verweis_anlage(sammlung, label='Anlage'):
    """Gegenstand ohne eigenen Lehrstoff mit „Siehe Anlage X.“ / „Wie Anlage X“: Einträge desselben Gegenstands aus Anlage X
    übernehmen. sammlung: dict Anlagenbezeichnung -> Liste der Einträge."""
    def f(name, text, kat):
        m = re.search(r'(?:Siehe|Wie(?: im Lehrplan)?(?: in)?)\s+(?:die\s+)?%s\s+([A-Z]?\d+(?:\.\d+)*[a-z]?)\b' % label, text)
        if not m or m.group(1) not in sammlung:
            return []
        ziel = [e for e in sammlung[m.group(1)] if norm_fach(e['fach']) == norm_fach(name)]
        out = []
        for e in ziel:
            x = json.loads(json.dumps(e))
            x['fach'] = name
            x['hinweis'] = 'Laut Lehrplan „%s“ – Inhalt aus der verwiesenen %s %s übernommen.' % (m.group(0).strip(), label, m.group(1))
            out.append(x)
        return out
    return f


def norm_fach(x):
    return re.sub(r'[^a-zäöüß]', '', x.lower().replace('ß', 'ss'))


def dedupe_eintraege(r, label):
    seen = set(); out = []
    for e in r:
        k = (e['fach'], e['klasse'], e.get('semester'), json.dumps(e['themen'], ensure_ascii=False), e.get('ausbildungsschwerpunkt'))
        if k in seen:
            LOG.append('%s: doppelter Abschnitt im RIS-Text entfernt: %s, Stufe %s' % (label, e['fach'], e['klasse'] or e.get('semester')))
            continue
        seen.add(k); out.append(e)
    return out


def schreiben(pfad, eintraege):
    common.schreiben(pfad, eintraege)


def log_schreiben(name):
    p = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'protokoll', name)
    open(p, 'w', encoding='utf-8').write('\n'.join(LOG) + '\n')
