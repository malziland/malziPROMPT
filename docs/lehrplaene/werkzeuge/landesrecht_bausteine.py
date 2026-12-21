"""Prüfung der Landesrecht-Lehrplandaten gegen das RIS: Abruf der OGD-Schnittstelle, Kopf und Text lesen, Vergleich der Themen (zu landesrecht_pruefen.py)."""
import datetime, html, json, os, re, subprocess, tempfile, time
import urllib.parse, urllib.request

OGD = 'https://data.bka.gv.at/ris/api/v2.6/Landesrecht'
UA = {'User-Agent': 'Mozilla/5.0 (Lehrplan-Pruefung, Python urllib)'}


class Abruf:
    def __init__(s, cache):
        s.cache = cache
        s.zeiten = {}

    def holen(s, url, name=None, binaer=False):
        p = os.path.join(s.cache, name) if (s.cache and name) else None
        if p and os.path.exists(p):
            daten = open(p, 'rb').read()
            s.zeiten[url] = datetime.datetime.fromtimestamp(os.path.getmtime(p))
        else:
            for versuch in range(4):
                try:
                    daten = urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=180).read()
                    break
                except Exception as fehler:  # Netz: dreimal neu versuchen
                    if versuch == 3:
                        raise RuntimeError('Abruf gescheitert: %s (%s)' % (url, fehler))
                    time.sleep(5 * (versuch + 1))
            s.zeiten[url] = datetime.datetime.now()
            if p:
                open(p, 'wb').write(daten)
        return daten if binaer else daten.decode('utf-8', errors='replace')

    def ogd(s, gnr, land, fassung_vom=None):
        docs, seite, gesamt = [], 1, 0
        while True:
            q = {'Applikation': 'LrKons', 'Gesetzesnummer': gnr, 'DokumenteProSeite': 'OneHundred', 'Seitennummer': seite}
            if fassung_vom:
                q['Fassung.FassungVom'] = fassung_vom
            url = OGD + '?' + urllib.parse.urlencode(q)
            name = 'ogd_%s_%s_%d.json' % (gnr, fassung_vom or 'alle', seite)
            erg = json.loads(s.holen(url, name))['OgdSearchResult'].get('OgdDocumentResults')
            if not erg:
                break
            refs = erg.get('OgdDocumentReference', [])
            refs = [refs] if isinstance(refs, dict) else refs
            gesamt += len(refs)
            docs += [meta(r) for r in refs if r['Data']['Metadaten']['Landesrecht']['Bundesland'] == land]
            if not refs or gesamt >= int(erg['Hits']['#text']):
                break
            seite += 1
        return docs


def meta(r):
    m = r['Data']['Metadaten']
    b = m['Landesrecht']['LrKons']
    cr = r['Data']['Dokumentliste']['ContentReference']
    cr = [cr] if isinstance(cr, dict) else cr
    html_url, pdfs = None, []
    for c in cr:
        u = c['Urls']['ContentUrl']
        u = [u] if isinstance(u, dict) else u
        if c['ContentType'] == 'MainDocument':
            html_url = next((x['Url'] for x in u if x['DataType'] == 'Html'), None)
        else:
            pdfs += [x['Url'] for x in u if x['DataType'] == 'Pdf']
    return {'id': m['Technisch']['ID'], 'anlage': b.get('ArtikelParagraphAnlage'), 'land': m['Landesrecht']['Bundesland'],
            'kurztitel': (m['Landesrecht'].get('Kurztitel') or '').strip(),
            'kundmachung': re.sub(r'\s+', ' ', b['Kundmachungsorgan']).strip(),
            'ab': b.get('Inkrafttretensdatum'), 'bis': b.get('Ausserkrafttretensdatum'), 'html': html_url, 'pdfs': pdfs}


def datum(iso):
    return '.'.join(reversed(iso.split('-'))) if iso else ''


def kopf_lesen(roh):
    """Kopf des RIS-Dokuments: Überschrift (h1.Titel) und Wert; der Text für Bildschirmleser (sr-only) bleibt weg."""
    k = {}
    for m in re.finditer(r'<h1 class="Titel[^"]*">(.*?)</h1>(.*?)</div>', roh, re.S):
        name = re.sub(r'<span class="sr-only">.*?</span>|<[^>]+>', '', m.group(1)).strip()
        wert = re.sub(r'<span class="sr-only">.*?</span>', '', m.group(2), flags=re.S)
        wert = html.unescape(re.sub(r'<[^>]+>', ' ', wert))
        k[html.unescape(name)] = re.sub(r'\s+', ' ', wert).strip()
    return k


def text_html(roh):
    t = re.sub(r'<span class="sr-only">.*?</span>', '', roh, flags=re.S)
    t = re.sub(r'<(script|style)\b.*?</\1>', '', t, flags=re.S)
    t = re.sub(r'<(br|p|div|li|tr|h\d|table)\b[^>]*>', '\n', t)
    return html.unescape(re.sub(r'<[^>]+>', ' ', t))


def text_pdf(daten):
    """Zwei Lesarten der PDF: -raw (Tabellenzellen zusammenhängend) und -layout."""
    out = []
    with tempfile.TemporaryDirectory() as d:
        open(os.path.join(d, 'a.pdf'), 'wb').write(daten)
        for art in ('-raw', '-layout'):
            subprocess.run(['pdftotext', art, os.path.join(d, 'a.pdf'), os.path.join(d, 'a.txt')], check=True)
            out.append(open(os.path.join(d, 'a.txt'), encoding='utf-8', errors='replace').read())
    return out


ZEICHEN = dict.fromkeys(map(ord, '\xad'), None)


def norm(s):
    return re.sub(r'\s+', '', s.translate(ZEICHEN)).casefold()


def varianten(texte):
    v = []
    for t in texte:
        v.append(norm(t))
        v.append(norm(re.sub(r'(\w)-[ \t]*\n\s*(?=[a-zäöüß])', r'\1', t)))   # Silbentrennung am Zeilenende
    return v


def kern(th):
    return th.split('…')[0] if '…' in th else th


def gefunden(th, vs):
    k = norm(kern(th))
    return bool(k) and any(k in v for v in vs)


def soll_quelle(land, dok, kopf):
    bgbl = kopf.get('Kundmachungsorgan', dok['kundmachung'])
    f = 'Landesrecht konsolidiert %s, %s in der Fassung %s, in Kraft seit %s' % (
        land, dok['anlage'], bgbl, kopf.get('Inkrafttretensdatum', datum(dok['ab'])))
    if dok['bis']:
        f += ', außer Kraft mit Ablauf des %s' % datum(dok['bis'])
    return bgbl, f
