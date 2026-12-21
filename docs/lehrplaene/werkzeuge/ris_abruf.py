"""Prüfung gegen das RIS: Abruf der OGD-Schnittstelle und der Dokumente, Metadaten (zu ris_pruefen.py)."""
import datetime, json, os, re, time
import urllib.parse, urllib.request
from ris_konstanten import OGD, UA


# ----------------------------------------------------------------------------------------------- Abruf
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

    def ogd(s, gnr, fassung_vom=None):
        docs, seite = [], 1
        while True:
            q = {'Applikation': 'BrKons', 'Gesetzesnummer': gnr, 'DokumenteProSeite': 'OneHundred', 'Seitennummer': seite}
            if fassung_vom:
                q['Fassung.FassungVom'] = fassung_vom
            url = OGD + '?' + urllib.parse.urlencode(q)
            name = 'ogd_%s_%s_%d.json' % (gnr, fassung_vom or 'alle', seite)
            erg = json.loads(s.holen(url, name))['OgdSearchResult'].get('OgdDocumentResults')
            if not erg:
                break
            refs = erg.get('OgdDocumentReference', [])
            refs = [refs] if isinstance(refs, dict) else refs
            docs += [meta(r) for r in refs]
            if not refs or len(docs) >= int(erg['Hits']['#text']):
                break
            seite += 1
        return docs


def meta(r):
    m = r['Data']['Metadaten']
    b = m['Bundesrecht']['BrKons']
    anh = r['Data']['Dokumentliste']['ContentReference']
    anh = [anh] if isinstance(anh, dict) else anh
    pdfs = []
    for c in anh:
        if c['ContentType'] == 'Attachment':
            u = c['Urls']['ContentUrl']
            u = [u] if isinstance(u, dict) else u
            pdfs += [x['Url'] for x in u if x['DataType'] == 'Pdf']
    return {'nor': m['Technisch']['ID'], 'anlage': b['ArtikelParagraphAnlage'], 'kurztitel': m['Bundesrecht']['Kurztitel'],
            'kundmachung': re.sub(r'\s+', ' ', b['Kundmachungsorgan']).strip(),
            'novelle': ('%s %s' % (b.get('NovellenPublikationsorgan', ''), b.get('NovellenBgblnummer', ''))).strip(),
            'beziehung': b.get('NovellenBeziehung', ''),
            'ab': b.get('Inkrafttretensdatum'), 'bis': b.get('Ausserkrafttretensdatum'), 'pdfs': pdfs}


def datum(iso):
    return '.'.join(reversed(iso.split('-'))) if iso else ''
