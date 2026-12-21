"""Landesrecht: aus den PDF-Tabellen Einträge bilden, zusammenführen, Kärntner Verweise auflösen (zu gen_land.py)."""
import json, os, re
from land_laden import STICHTAG, inhalte, ordner
from land_lehrplaene import BS, FS, MOTOR, NICHT_GETEILT
from land_pdf_lesen import Tabelle
from land_pdf_themen import belegt, roh, themen_mit_stufen


def _meta(quellen, land, gnr, did):
    for x in json.load(open(os.path.join(ordner(quellen, land, gnr), 'liste.json'), encoding='utf-8')):
        if x['Data']['Metadaten']['Technisch']['ID'] == did:
            return x
    raise SystemExit('Dokument %s nicht in der Liste von %s %s' % (did, land, gnr))


def _pdf_url(quellen, land, gnr, did, pdf):
    """URL der PDF-Anlage aus der OGD-Liste (bzw. Landesgesetzblatt Kärnten)."""
    if '/lgbl/' in pdf:
        k = json.load(open(os.path.join(quellen, 'land', 'kaernten_lgbl.json'), encoding='utf-8'))
        name = os.path.basename(pdf).replace('70_2023_', '')            # Anlage_A_1.pdf
        for key, x in k.items():
            cr = x['Data']['Dokumentliste']['ContentReference']
            for c in (cr if isinstance(cr, list) else [cr]):
                us = c['Urls']['ContentUrl']
                for u in (us if isinstance(us, list) else [us]):
                    if u['Url'].endswith('/' + 'Anlage_' + name) and '20230918_70' in u['Url']:
                        return u['Url']
        raise SystemExit('LGBl-URL fehlt für ' + pdf)
    html, pdfs = inhalte(_meta(quellen, land, gnr, did))
    datei = os.path.basename(pdf)[len(did) + 1:]
    for n, u in pdfs:
        if u.endswith('/' + datei):
            return u
    raise SystemExit('PDF-URL fehlt für ' + pdf)


THEMA_VORSPANN = re.compile(r'^(?:\d+(?:\.\d+)*\.?\s+|[a-z]\)\s+|[-–•▪]\s*)')


def _thema(t):
    t2 = THEMA_VORSPANN.sub('', t).strip()
    return t2 if len(t2) >= 3 else t


def kein_lehrstoff(t):
    """Zeilen aus Nachbarspalten: Kompetenzformulierung („… beschreiben“) oder Rasterbezeichnung in Großbuchstaben."""
    return bool(re.match(r'^(\.\.\.|…)', t)) or (t.upper() == t and len(re.sub(r'[^A-ZÄÖÜ]', '', t)) >= 6) \
        or bool(re.match(r'^[A-Z]\.\.?\s*[A-ZÄÖÜ]', t)) \
        or bool(re.fullmatch(r'(Lehrstoff-?|zuordnung|zum (Jahr|Lehr)-?|gang|Jahrgang|Klasse|Wochenstunden|Grundsätze|Didaktische)', t.strip()))


def _stufen_eintraege(themen, jahre):
    """[(klasse|None, [themen], hinweis)] – je Klasse, wenn der Lehrplan Themen bestimmten Klassen zuordnet."""
    alle = set(range(1, jahre + 1)) if jahre else None
    if not any(s for _, s in themen):
        return [(None, [t for t, _ in themen], NICHT_GETEILT)]
    if alle and all(s and alle <= s for _, s in themen):
        return [(None, [t for t, _ in themen], 'Der Lehrplan ordnet den gesamten Lehrstoff allen Jahrgängen (1–%d) zu.' % jahre)]
    out = []
    ks = sorted(set(k for _, s in themen if s for k in s))
    for k in ks:
        out.append((k, [t for t, s in themen if s and k in s], None))
    ohne = [t for t, s in themen if not s]
    if ohne:
        out.append((None, ohne, 'Themen ohne Klassenangabe im Lehrplan.'))
    return out


def dedupe(xs):
    seen, out = set(), []
    for x in xs:
        if x not in seen:
            seen.add(x); out.append(x)
    return out


def trenn_verbinden(th, texte):
    """Silbentrennung über zwei Themen („Bezie-“ + „hungen“) wieder verbinden, nur wenn das Ergebnis wortgleich belegt ist."""
    out = []
    for t, s in th:
        if out and re.search(r'[a-zäöüß]-$', out[-1][0]) and re.match(r'^[a-zäöüß]', t):
            if re.match(r'^(und|oder|bzw\.|sowie)\s', t):
                kand = out[-1][0] + ' ' + t
            else:
                kand = out[-1][0][:-1] + t
            if belegt(kand, texte):
                out[-1] = (kand, out[-1][1] or s)
                continue
        out.append((t, s))
    return out


def _belegte_themen(f, fach, texte, protokoll, land, gnr, anlage):
    """Themen eines Gegenstands: nur wortgleich belegte Lehrstoffzeilen, verworfene und Nachbarspalten kommen ins Protokoll."""
    V = []
    th = themen_mit_stufen(f['zeilen'], texte=texte, verworfen=V)
    for v in V:
        protokoll.append('%s %s %s, %s: verworfen (nicht wortgleich im Text): %s' % (land, gnr, anlage, fach, v))
    for t, s_ in th:
        if kein_lehrstoff(_thema(t)):
            protokoll.append('%s %s %s, %s: keine Lehrstoffzeile (Nachbarspalte/Raster): %s' % (land, gnr, anlage, fach, t))
    return trenn_verbinden([(_thema(t), s) for t, s in th if belegt(_thema(t), texte) and not kein_lehrstoff(_thema(t))], texte)


def _eintrag(zeile, url, sch, f, fach, extra, klasse, themen, hinweis):
    """Ein Eintrag für einen Gegenstand einer Schule und Klasse."""
    land, gnr, did, pdf, anlage, schule = zeile
    schulstufe = klasse + 8 if (klasse and sch.get('plus8') and sch['schulart'] == FS) else None
    h = [hinweis] if hinweis else []
    if klasse and schulstufe is None:
        h.append('Klasse = %d. %s laut Lehrplan; keine Schulstufe angegeben, weil die Schule nicht unmittelbar an die '
                 '8. Schulstufe anschließt.' % (klasse, 'Lehrgang/Klasse der Berufsschule' if sch['schulart'] == BS else 'Jahrgang'))
    e = {
        'schulart': sch['schulart'], 'schulstufe': schulstufe, 'klasse': klasse, 'fach': fach,
        'themen': dedupe(themen),
        'quelle': {'bgbl': None, 'anlage': anlage + ((' (' + sch['teil'] + ')') if sch.get('teil') else ''),
                   'fassung': None, 'url': url, 'abgerufen': STICHTAG, 'gesetzesnummer': gnr, 'dokument': did},
        'bundesland': land, 'fachschule' if sch['schulart'] == FS else 'berufsschule': sch['fachschule'],
        'fachrichtung': sch['fachrichtung'],
    }
    if f.get('kat'):
        e['kategorie'] = f['kat']
    e.update(extra)
    if h:
        e['hinweis'] = ' '.join(h)
    return e


def pdf_eintraege(quellen, zeile, protokoll):
    land, gnr, did, pdf, anlage, schule = zeile
    pfad = os.path.join(quellen, 'land', pdf)
    kw = dict(MOTOR[schule.get('motor', land)]); marken = kw.pop('marken')(); kik = kw.pop('kik', False)
    T = Tabelle(pfad, marken, **kw)
    T.klasse_im_kopf = kik
    texte = roh(pfad)
    url = _pdf_url(quellen, land, gnr, did, pdf)
    teile = schule['teile'] if 'teile' in schule else [(0, schule)]
    out = []
    name_davor = None
    for f in T.lesen():
        fach = f['fach']
        if not f['zeilen']:
            if fach and fach.startswith('Ausbildungsschwerpunkt'):
                name_davor = fach
            if f.get('verweis'):
                out.append({'_verweis': f['verweis'], 'fach': fach, '_zeile': zeile})
            continue
        seite = f['zeilen'][0][1]
        sch = [s for ab, s in teile if ab <= seite][-1]
        if sch is None:
            protokoll.append('%s %s %s: „%s“ (Seite %d) liegt außerhalb der Lehrplanteile, nicht übernommen' % (land, gnr, anlage, fach, seite + 1))
            continue
        extra = {}
        if name_davor and name_davor.endswith(fach):
            extra['ausbildungsschwerpunkt'] = fach
            fach = name_davor
        name_davor = None
        if land == 'Oberösterreich' and fach.startswith('Ausbildungsschwerpunkt'):
            extra['ausbildungsschwerpunkt'] = re.sub(r'^Ausbildungsschwerpunkte?\s*-?\s*(fachrichtungsübergreifend\s*)?', '', fach).strip() or fach
        th = _belegte_themen(f, fach, texte, protokoll, land, gnr, anlage)
        if not th:
            protokoll.append('%s %s %s: „%s“ ohne belegte Themen, nicht übernommen' % (land, gnr, anlage, fach))
            continue
        for klasse, themen, hinweis in _stufen_eintraege(th, sch.get('jahre')):
            out.append(_eintrag(zeile, url, sch, f, fach, extra, klasse, themen, hinweis))
    return out


def zusammenfuehren(eintraege):
    """Einträge desselben Gegenstands (gleiche Schule, Anlage, Klasse, Kategorie) aus mehreren Tabellenblöcken vereinen."""
    out, index = [], {}
    for e in eintraege:
        if '_verweis' in e:
            out.append(e); continue
        k = json.dumps([e['bundesland'], e['schulart'], e.get('fachschule'), e.get('berufsschule'), e.get('fachrichtung'), e['fach'],
                        e['klasse'], e.get('kategorie'), e.get('ausbildungsschwerpunkt'), e['quelle']['anlage'], e['quelle']['url']],
                       ensure_ascii=False)
        if k in index:
            alt = index[k]
            alt['themen'] = dedupe(alt['themen'] + e['themen'])
        else:
            index[k] = e
            out.append(e)
    return out


def kaernten_verweise(eintraege, protokoll):
    """„Siehe Anlage B/1“: Lehrstoff des gleichnamigen Gegenstands der Anlage B/1 übernehmen (Quelle = Anlage B/1)."""
    out = []
    for e in eintraege:
        if '_verweis' not in e:
            out.append(e)
            continue
        land, gnr, did, pdf, anlage, schule = e['_zeile']
        ziel = 'Anlage ' + e['_verweis']
        kand = [x for x in eintraege if '_verweis' not in x and x['bundesland'] == land and x['quelle']['anlage'] == ziel]
        treffer = [x for x in kand if x['fach'].lower() == e['fach'].lower()]
        if not treffer and len({x['fach'] for x in kand if x['fach'].lower().startswith(e['fach'].lower() + ' ')}) == 1:
            treffer = [x for x in kand if x['fach'].lower().startswith(e['fach'].lower() + ' ')]
        if not treffer:
            protokoll.append('%s %s %s: „%s“ verweist auf %s, dort nicht gefunden – nicht übernommen' % (land, gnr, anlage, e['fach'], ziel))
            continue
        for t in treffer:
            n = json.loads(json.dumps(t))
            n['fachschule' if schule['schulart'] == FS else 'berufsschule'] = schule['fachschule']
            n.pop('fachschule' if schule['schulart'] != FS else 'berufsschule', None)
            n['schulart'] = schule['schulart']
            n['fachrichtung'] = schule['fachrichtung']
            if n['klasse'] and not (schule.get('plus8') and schule['schulart'] == FS):
                n['schulstufe'] = None
            n['fach'] = e['fach']
            n['hinweis'] = ('%s verweist für diesen Gegenstand auf %s (dort „%s“); Lehrstoff von dort übernommen. ' % (anlage, ziel, t['fach'])
                            + (n.get('hinweis') or '')).strip()
            out.append(n)
    return out
