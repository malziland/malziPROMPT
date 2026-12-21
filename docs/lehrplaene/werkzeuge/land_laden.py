"""Land- und forstwirtschaftliche Schulen nach Landesrecht: Rohtexte der Verordnungen aus dem RIS laden (OGD-Schnittstelle) (zu gen_land.py)."""
import json, os, re, subprocess, sys, time, urllib.parse, urllib.request
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))

STICHTAG = '2026-12-08'
UA = {'User-Agent': 'Mozilla/5.0 (Lehrplan-Pruefung)'}
OGD = 'https://data.bka.gv.at/ris/api/v2.6/Landesrecht'

# (Bundesland, Gesetzesnummer, Kurzname im Protokoll)
NORMEN = [
    ('Burgenland', '20001157', 'Landwirtschaftliche Fachschul-Lehrpläneverordnung 2017'),
    ('Burgenland', '10000210', 'Landwirtschaftliche Berufsschule, „Landwirtschaft“'),
    ('Burgenland', '10000211', 'Landwirtschaftliche Berufsschule, „Ländliche Hauswirtschaft“'),
    ('Kärnten', '20000290', 'Kärntner landwirtschaftliche Schulverordnung'),
    ('Kärnten', '20000716', 'Kärntner Fischereilehrplanverordnung'),
    ('Niederösterreich', '20001353', 'NÖ Landwirtschaftliche Schulorganisations- und Lehrplanverordnung'),
    ('Oberösterreich', '10000559', 'Oö. Lehrpläne für land- und forstwirtschaftliche Berufs- und Fachschulen'),
    ('Salzburg', '20000971', 'Landwirtschaftliche Lehrpläneverordnung 2015'),
    ('Steiermark', '20000346', 'Land- und forstwirtschaftliche Berufsschulverordnung'),
    ('Steiermark', '20000347', 'Land- und forstwirtschaftliche Fachschulverordnung'),
    ('Tirol', '20000950', 'Tiroler Landwirtschaftliche Lehrplanverordnung 2023'),
    ('Tirol', '20000719', 'Tiroler Forstliche Lehrplanverordnung'),
    ('Vorarlberg', '20001658', 'Lehrplan Landwirtschaftliche Fachschule, Fachrichtung Landwirtschaft'),
    ('Vorarlberg', '20001659', 'Lehrplan Landwirtschaftliche Fachschule für Berufstätige, Fachrichtung Landwirtschaft'),
    ('Vorarlberg', '20001660', 'Lehrplan Landwirtschaftliche Fachschule, Fachrichtung Ländliche Hauswirtschaft'),
    ('Vorarlberg', '20001661', 'Lehrplan Landwirtschaftliche Fachschule für Berufstätige, Fachrichtung Feldgemüsebau'),
]


def ogd_docs(gnr, land, fv=STICHTAG):
    """Alle Dokumente einer Landesnorm in der Fassung vom fv (Gesetzesnummern sind nur je Land eindeutig)."""
    out, s, gesamt = [], 1, 0
    while True:
        p = {'Applikation': 'LrKons', 'Gesetzesnummer': gnr, 'DokumenteProSeite': 'OneHundred', 'Seitennummer': s}
        if fv:
            p['Fassung.FassungVom'] = fv
        d = json.load(urllib.request.urlopen(urllib.request.Request(OGD + '?' + urllib.parse.urlencode(p), headers=UA), timeout=60))
        r = d['OgdSearchResult'].get('OgdDocumentResults')
        if not r:
            break
        refs = r.get('OgdDocumentReference', [])
        refs = [refs] if isinstance(refs, dict) else refs
        gesamt += len(refs)
        out += [x for x in refs if x['Data']['Metadaten']['Landesrecht']['Bundesland'] == land]
        if gesamt >= int(r['Hits']['#text']) or not refs:
            break
        s += 1
    return out


def inhalte(x):
    """(Hauptdokument-HTML-URL, [(Name, PDF-URL)] der Anlagen)."""
    cr = x['Data'].get('Dokumentliste', {}).get('ContentReference')
    crs = cr if isinstance(cr, list) else [cr]
    html, pdfs = None, []
    for c in crs:
        if not c:
            continue
        cu = c['Urls']['ContentUrl']
        cu = cu if isinstance(cu, list) else [cu]
        if c.get('ContentType') == 'MainDocument':
            html = next((u['Url'] for u in cu if u['DataType'] == 'Html'), None)
        else:
            for u in cu:
                if u['DataType'] == 'Pdf':
                    pdfs.append((c.get('Name') or '', u['Url']))
    return html, pdfs


def holen(url, ziel):
    if os.path.exists(ziel) and os.path.getsize(ziel) > 0:
        return
    for versuch in range(3):
        try:
            data = urllib.request.urlopen(urllib.request.Request(url, headers=UA), timeout=120).read()
            open(ziel, 'wb').write(data)
            time.sleep(0.3)
            return
        except Exception as ex:   # noqa: BLE001 – Netz: dreimal versuchen
            if versuch == 2:
                raise
            time.sleep(2)


def ordner(quellen, land, gnr):
    return os.path.join(quellen, 'land', '%s_%s' % (land, gnr))


def laden(quellen):
    html2txt = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'html2txt.py')
    for land, gnr, name in NORMEN:
        o = ordner(quellen, land, gnr)
        os.makedirs(o, exist_ok=True)
        docs = ogd_docs(gnr, land)
        json.dump(docs, open(os.path.join(o, 'liste.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
        n_pdf = 0
        for x in docs:
            did = x['Data']['Metadaten']['Technisch']['ID']
            html, pdfs = inhalte(x)
            if html:
                holen(html, os.path.join(o, did + '.html'))
                t = os.path.join(o, did + '.txt')
                if not os.path.exists(t):
                    subprocess.run([sys.executable, '-I', html2txt, os.path.join(o, did + '.html'), t], check=True)
            for name_a, u in pdfs:
                datei = os.path.join(o, did + '_' + os.path.basename(urllib.parse.urlparse(u).path))
                holen(u, datei)
                t = datei[:-4] + '.txt'
                if not os.path.exists(t):
                    subprocess.run(['pdftotext', '-layout', datei, t], check=True)
                n_pdf += 1
        print(land, gnr, name, len(docs), 'Dokumente,', n_pdf, 'PDF-Anlagen')



