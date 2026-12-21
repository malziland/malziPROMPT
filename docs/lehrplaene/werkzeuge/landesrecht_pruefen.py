"""Prüft die Landesrecht-Lehrplandaten (land- und forstwirtschaftliche Berufs- und Fachschulen) gegen das RIS.

Aufruf (aus docs/lehrplaene/):
    python3 -I werkzeuge/landesrecht_pruefen.py --daten DIR [--cache DIR] [--quelle-setzen] [--protokoll DATEI]
                                                 [--stichtag JJJJ-MM-TT]

Ablauf je RIS-Dokument (quelle.gesetzesnummer + quelle.dokument, Landesrecht konsolidiert):
1. Über die offene RIS-Schnittstelle (data.bka.gv.at, OGD v2.6, Applikation LrKons) alle Dokumente der Norm in der
   am Stichtag geltenden Fassung abfragen (Fassung.FassungVom) und nach Bundesland filtern – die Gesetzesnummern
   sind nur je Land eindeutig. Das Dokument muss darunter sein.
2. Den Kopf des Dokuments (HTML des RIS) lesen: Kundmachungsorgan („zuletzt geändert durch“), Inkrafttretens- und
   Außerkrafttretensdatum. Kopf und Schnittstelle müssen übereinstimmen; in Kraft am Stichtag, nicht außer Kraft.
3. Alle Fassungen der Norm abfragen (ohne Fassung.FassungVom): eine bereits kundgemachte spätere Fassung desselben
   §/derselben Anlage (Inkrafttreten nach dem Stichtag) gilt als Befund.
4. --quelle-setzen: quelle.bgbl = Kundmachungsorgan, quelle.fassung = „Landesrecht konsolidiert <Land>, <Anlage> in der
   Fassung …, in Kraft seit …“ aus dem Kopf. Ohne die Option müssen beide Felder diesem Sollwert gleichen.
5. Jedes Thema muss im Text stehen, aus dem es stammt (quelle.url: PDF-Anlage über pdftotext -raw und -layout, sonst
   der HTML-Text des Dokuments): Vergleich ohne Leerraum und ohne Groß-/Kleinschreibung, getrennte Wörter am
   Zeilenende auch zusammengezogen; bei Themen mit „…“ zählt der Teil davor.
Rückgabewert 0 nur, wenn alle Dokumente belegt sind.
"""
import argparse, collections, datetime, json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
# Die Bausteine liegen in landesrecht_bausteine.py; die Namen bleiben über landesrecht_pruefen erreichbar.
from landesrecht_bausteine import (OGD, UA, ZEICHEN, Abruf, datum, gefunden, kern, kopf_lesen, meta, norm, soll_quelle,  # noqa: F401
                                   text_html, text_pdf, varianten)

DATEI = 'land_und_forstwirtschaft_landesrecht.json'


class _Lauf:
    """Zustand eines Prüflaufs: Abruf, Stichtag, Daten, gelesene Texte, Zeilen, Zähler und Protokoll."""

    def __init__(self, ab, st, daten, quelle_setzen):
        self.ab, self.st, self.daten, self.quelle_setzen = ab, st, daten, quelle_setzen
        self.texte = {}
        self.zeilen, self.gesamt = [], collections.Counter()
        self.prot = []


def _dokument_befunde(lz, dok, k, alle_g):
    """Kopf gegen die Schnittstelle, Geltung am Stichtag und später kundgemachte Fassungen."""
    befund = []
    st = lz.st
    if k.get('Kundmachungsorgan') != dok['kundmachung'] or k.get('Inkrafttretensdatum') != datum(dok['ab']) \
            or k.get('Außerkrafttretensdatum', '') != datum(dok['bis']):
        befund.append('Kopf weicht von der Schnittstelle ab: %s' % {x: k.get(x) for x in ('Kundmachungsorgan', 'Inkrafttretensdatum',
                                                                                           'Außerkrafttretensdatum')})
    if (dok['ab'] or '9999') > st:
        befund.append('noch nicht in Kraft (%s)' % datum(dok['ab']))
    if dok['bis'] and dok['bis'] < st:
        befund.append('außer Kraft seit %s' % datum(dok['bis']))
    spaeter = sorted((d for d in alle_g if d['anlage'] == dok['anlage'] and (d['ab'] or '') > st), key=lambda d: d['ab'])
    if spaeter:
        befund.append('spätere Fassung kundgemacht: ' + ', '.join('%s ab %s' % (d['kundmachung'], datum(d['ab'])) for d in spaeter))
    return befund


def _text_varianten(lz, u, dok, roh, did):
    """Vergleichstexte der Quelle u (HTML des Dokuments, PDF-Anlage oder anderes HTML); je Adresse einmal gelesen."""
    ab, texte = lz.ab, lz.texte
    if u not in texte:
        if u == dok['html']:
            texte[u] = varianten([text_html(roh)])
        elif u.lower().endswith('.pdf'):
            name = re.sub(r'[^A-Za-z0-9._-]', '_', '/'.join(u.split('/')[-2:]))
            texte[u] = varianten(text_pdf(ab.holen(u, name, binaer=True)))
        else:
            texte[u] = varianten([text_html(ab.holen(u, re.sub(r'[^A-Za-z0-9._-]', '_', u[-60:])))])
    return texte[u]


def _themen_abgleichen(lz, land, gnr, did, dok, roh, idx, soll_b, soll_f):
    """Themen der Einträge im Text suchen, Quellenangaben prüfen oder setzen; liefert (gefunden, nicht gefunden, falsche Quellen)."""
    gef = nicht = falsch_q = 0
    for i in idx:
        e = lz.daten[i]
        vs = _text_varianten(lz, e['quelle']['url'], dok, roh, did)
        for th in e['themen']:
            if gefunden(th, vs):
                gef += 1
            else:
                nicht += 1
                lz.prot.append('NICHT GEFUNDEN %s %s %s | %s | %s | %s' % (land, gnr, did, e['fach'], e.get('klasse'), th))
        if lz.quelle_setzen:
            e['quelle']['bgbl'], e['quelle']['fassung'] = soll_b, soll_f
            e['quelle']['abgerufen'] = lz.st
        if (e['quelle']['bgbl'], e['quelle']['fassung']) != (soll_b, soll_f):
            falsch_q += 1
    return gef, nicht, falsch_q


def _dokument_pruefen(lz, land, gnr, did, idx, heute_g, alle_g):
    """Ein RIS-Dokument prüfen und seine Zeile ablegen."""
    dok = [d for d in heute_g if d['id'] == did]
    if len(dok) != 1:
        lz.zeilen.append(dict(land=land, gnr=gnr, did=did, n=len(idx), gef=0, ges=0, kund='–', geltung='–',
                              status='nicht belegt: Dokument gilt am Stichtag nicht (%d Treffer)' % len(dok)))
        return
    dok = dok[0]
    roh = lz.ab.holen(dok['html'], did + '.html')
    k = kopf_lesen(roh)
    befund = _dokument_befunde(lz, dok, k, alle_g)
    soll_b, soll_f = soll_quelle(land, dok, k)
    gef, nicht, falsch_q = _themen_abgleichen(lz, land, gnr, did, dok, roh, idx, soll_b, soll_f)
    if falsch_q:
        befund.append('%d Einträge mit abweichender Fassungsangabe (quelle.bgbl/fassung)' % falsch_q)
    if nicht:
        befund.append('%d Themen nicht im Text gefunden' % nicht)
    geltung = 'seit ' + datum(dok['ab']) + (' bis ' + datum(dok['bis']) if dok['bis'] else '')
    lz.zeilen.append(dict(land=land, gnr=gnr, did=did, anl=dok['anlage'], n=len(idx), gef=gef, ges=gef + nicht,
                          kund=dok['kundmachung'], geltung=geltung,
                          status='belegt' if not befund else 'nicht belegt: ' + '; '.join(befund)))
    lz.gesamt['einträge'] += len(idx)
    lz.gesamt['gef'] += gef
    lz.gesamt['ges'] += gef + nicht
    lz.prot.append('%s %s %s %s | %s | %s' % (land, gnr, did, dok['anlage'], dok['kundmachung'], lz.zeilen[-1]['status']))


def _bericht(lz, start):
    """Bericht nach stdout; liefert die Zahl der belegten Dokumente."""
    zeilen, gesamt = lz.zeilen, lz.gesamt
    print('Stichtag %s, Prüflauf %s bis %s' % (lz.st, start.strftime('%d.%m.%Y %H:%M'), datetime.datetime.now().strftime('%H:%M')))
    print()
    print('| Bundesland | Gesetzesnr. | Dokument | Kundmachung (RIS-Kopf) | Geltung | Einträge | Themen gefunden | Ergebnis |')
    print('|---|---|---|---|---|---|---|---|')
    for z in zeilen:
        print('| %s | %s | %s %s | %s | %s | %d | %d/%d | %s |' % (z['land'], z['gnr'], z['did'], z.get('anl', ''), z['kund'], z['geltung'],
                                                                 z['n'], z['gef'], z['ges'], z['status']))
    belegt = sum(1 for z in zeilen if z['status'] == 'belegt')
    print()
    print('Dokumente: %d, belegt: %d, nicht belegt: %d. Einträge: %d. Themen gefunden: %d von %d.' % (
        len(zeilen), belegt, len(zeilen) - belegt, gesamt['einträge'], gesamt['gef'], gesamt['ges']))
    if lz.quelle_setzen:
        print('quelle.bgbl und quelle.fassung aus dem RIS-Kopf gesetzt.')
    return belegt


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--daten', required=True)
    ap.add_argument('--cache')
    ap.add_argument('--stichtag', default=datetime.date.today().isoformat())
    ap.add_argument('--quelle-setzen', action='store_true')
    ap.add_argument('--protokoll', required=True)
    a = ap.parse_args()
    if a.cache:
        os.makedirs(a.cache, exist_ok=True)
    ab = Abruf(a.cache)
    st = a.stichtag
    start = datetime.datetime.now()
    pfad = os.path.join(a.daten, DATEI)
    daten = json.load(open(pfad, encoding='utf-8'))

    gruppen = collections.OrderedDict()   # (land, gnr, dokument) -> [index]
    for i, e in enumerate(daten):
        q = e['quelle']
        gruppen.setdefault((e['bundesland'], q['gesetzesnummer'], q['dokument']), []).append(i)

    heute, alle = {}, {}
    for land, gnr in sorted({(l, g) for l, g, _ in gruppen}):
        heute[(land, gnr)] = ab.ogd(gnr, land, st)
        alle[(land, gnr)] = ab.ogd(gnr, land)

    lz = _Lauf(ab, st, daten, a.quelle_setzen)
    lz.prot.extend(['Landesrecht-Prüfung, Stichtag %s, Start %s, Daten %s' % (st, start.strftime('%Y-%m-%d %H:%M:%S'), pfad), ''])
    for (land, gnr, did), idx in gruppen.items():
        _dokument_pruefen(lz, land, gnr, did, idx, heute[(land, gnr)], alle[(land, gnr)])

    if a.quelle_setzen:
        with open(pfad, 'w', encoding='utf-8') as h:
            json.dump(daten, h, ensure_ascii=False, indent=1)
            h.write('\n')

    belegt = _bericht(lz, start)
    os.makedirs(os.path.dirname(os.path.abspath(a.protokoll)), exist_ok=True)
    open(a.protokoll, 'w', encoding='utf-8').write('\n'.join(lz.prot) + '\n')
    return 0 if belegt == len(lz.zeilen) else 1


if __name__ == '__main__':
    sys.exit(main())
