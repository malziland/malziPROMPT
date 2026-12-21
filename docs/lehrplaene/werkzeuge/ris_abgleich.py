"""Prüfung gegen das RIS: Themen der Einträge im geltenden Text suchen, Quellenangaben prüfen, Bericht ausgeben (zu ris_pruefen.py)."""
import collections, datetime
from ris_abruf import datum
from ris_konstanten import GESETZE
from ris_text import gefunden, text_pdf, varianten, zusammengezogen
from ris_zuordnung import soll_quelle


def _vergleichstexte(lz, o, e, art):
    """Texte, in denen die Themen eines Eintrags gesucht werden; liefert (Varianten, PDF-Text)."""
    pdftext = ''
    if art == 'html':
        vs = o['vs_html']
    elif art == 'statisch':
        vs = lz.statisch_texte.get(e['quelle']['url'], [])
    elif art == 'pdf':
        pdftext = o['pdftexte'].get(e['quelle']['url'].rsplit('/', 1)[1], '')
        vs = varianten(pdftext) + o['vs_html']
    else:
        stf = e['quelle']['url']
        if stf not in lz.stammtexte:
            lz.stammtexte[stf] = text_pdf(lz.ab.holen(stf, stf.rsplit('/', 1)[1], binaer=True))
        pdftext = lz.stammtexte[stf]
        vs = varianten(pdftext)
    return vs, pdftext


def _themen_suchen(lz, o, f, e, vs, pdftext, zaehl):
    """Jedes Thema eines Eintrags suchen; zählt in zaehl (gef, nicht, verwiesen, zusammen) und schreibt Einzelbefunde ins Protokoll."""
    gnr, anl = o['gnr'], o['anl']
    verweis = 'wie im' in e.get('hinweis', '').lower() or 'verwiesen' in e.get('hinweis', '').lower()
    for th in e['themen']:
        if gefunden(th, vs):
            zaehl['gef'] += 1
            if pdftext and zusammengezogen(th, pdftext):
                zaehl['zusammen'] += 1
                lz.prot.append('ÜBER ZWISCHENÜBERSCHRIFT %s %s | %s | %s %s | %s' % (gnr, anl, f, e['fach'], e.get('schulstufe'), th))
        elif verweis and gefunden(th, lz.texte[gnr]):
            zaehl['gef'] += 1
            zaehl['verwiesen'] += 1
        else:
            zaehl['nicht'] += 1
            lz.prot.append('NICHT GEFUNDEN %s %s | %s | %s %s | %s' % (gnr, anl, f, e['fach'], e.get('schulstufe'), th))


def anlage_abgleichen(lz, o):
    """Themenabgleich einer geladenen Anlage: zuerst im Text der eigenen Anlage; bei Einträgen, deren Lehrstoff laut
    Verordnung „wie Anlage …“ gilt, zusätzlich in den übrigen Anlagen derselben Verordnung. Legt die Berichtszeile ab."""
    gnr, anl, eintr, dok, befund, nw, spaeter = o['gnr'], o['anl'], o['eintr'], o['dok'], o['befund'], o['nw'], o['spaeter']
    zaehl = collections.Counter()
    falsch_q = 0
    for f, i, art in eintr:
        e = lz.daten[f][i]
        vs, pdftext = _vergleichstexte(lz, o, e, art)
        _themen_suchen(lz, o, f, e, vs, pdftext, zaehl)
        soll_b, soll_f = soll_quelle(dok, art, nw, spaeter)
        if lz.quelle_setzen:
            e['quelle']['bgbl'], e['quelle']['fassung'] = soll_b, soll_f
            e['quelle']['abgerufen'] = lz.st
        if (e['quelle']['bgbl'], e['quelle']['fassung']) != (soll_b, soll_f):
            falsch_q += 1
    gef, nicht, verwiesen, zusammen = zaehl['gef'], zaehl['nicht'], zaehl['verwiesen'], zaehl['zusammen']
    if falsch_q:
        befund.append('%d Einträge mit abweichender Fassungsangabe (quelle.bgbl/fassung)' % falsch_q)
    if nicht:
        befund.append('%d Themen nicht im geltenden Text gefunden' % nicht)
    lz.zeilen.append(dict(gnr=gnr, anl=anl, bez=o['bez'], dok=dok, url=o['url'], zeit=lz.ab.zeiten[o['url']],
                          n=len(eintr), gef=gef, ges=gef + nicht, verwiesen=verwiesen, zusammen=zusammen, arten=o['arten'], spaeter=spaeter,
                          kette=o['kette'], status='Letztfassung belegt' if not befund else 'nicht belegt: ' + '; '.join(befund)))
    lz.gesamt['einträge'] += len(eintr)
    lz.gesamt['gef'] += gef
    lz.gesamt['ges'] += gef + nicht
    lz.prot.append('%s %s %s | %s | %s' % (gnr, anl, dok['nor'], dok['kundmachung'], lz.zeilen[-1]['status']))


def _zeile_drucken(z):
    """Eine Tabellenzeile des Berichts."""
    if 'dok' not in z:
        print('| %s | %s | %s | – | – | – | – | %d | – | %s |' % (GESETZE[z['gnr']], z['anl'], z['gnr'], z['n'], z['status']))
        return
    d = z['dok']
    zeit = 'seit ' + datum(d['ab']) if not d['bis'] else '%s–%s' % (datum(d['ab']), datum(d['bis']))
    if z['spaeter']:
        zeit += '; ab %s: %s' % (datum(z['spaeter'][0]['ab']), z['spaeter'][0]['novelle'])
    quelle = '' if z['arten'] == {'html'} else ' (Text: ' + ', '.join(sorted(z['arten'] - {'html'})) + ')'
    gefstr = '%d/%d' % (z['gef'], z['ges']) + (' (%d in verwiesener Anlage)' % z['verwiesen'] if z['verwiesen'] else '') \
        + (' (%d über Zwischenüberschrift)' % z['zusammen'] if z['zusammen'] else '')
    print('| %s | %s%s | %s | [%s](%s) | %s | %s | %s | %d | %s | %s |' % (
        GESETZE[z['gnr']], z['bez'], quelle, z['gnr'], z['anl'], z['url'],
        d['novelle'] if d['beziehung'] == 'zuletzt geändert durch' else d['kundmachung'],
        zeit, z['zeit'].strftime('%d.%m.%Y %H:%M'), z['n'], gefstr, z['status']))


def bericht(lz, start):
    """Bericht nach stdout; liefert die Zahl der belegten Anlagen."""
    zeilen, gesamt = lz.zeilen, lz.gesamt
    print('Stichtag %s (Schuljahr bis %s), Prüflauf %s bis %s' % (lz.st, lz.schuljahr_ende, start.strftime('%d.%m.%Y %H:%M'),
                                                                   datetime.datetime.now().strftime('%H:%M')))
    print()
    print('| Schulart | Anlage | Gesetzesnr. | RIS-Dokument | zuletzt geändert durch (RIS) | in Kraft | Abruf | Einträge | Themen gefunden | Status |')
    print('|---|---|---|---|---|---|---|---|---|---|')
    for z in zeilen:
        _zeile_drucken(z)
    belegt = sum(1 for z in zeilen if z['status'] == 'Letztfassung belegt')
    print()
    print('Anlagen: %d, Letztfassung belegt: %d, nicht belegt: %d. Einträge: %d. Themen gefunden: %d von %d.' % (
        len(zeilen), belegt, len(zeilen) - belegt, gesamt['einträge'], gesamt['gef'], gesamt['ges']))
    if lz.quelle_setzen:
        print('quelle.bgbl und quelle.fassung aus dem RIS-Kopf gesetzt.')
    return belegt
