"""Prüfung gegen das RIS: Einträge zu Anlagen gruppieren, je Anlage das geltende RIS-Dokument laden und Kopf, Text, Fassungskette prüfen (zu ris_pruefen.py)."""
import collections, re
from ris_abruf import datum
from ris_konstanten import DOK, NACHWEIS
from ris_text import kopf_lesen, norm, text_html, text_pdf, varianten
from ris_zuordnung import gesetz_von, quellart, ris_anlage


class Lauf:
    """Zustand eines Prüflaufs: Abruf, Stichtag, Daten, geladene Anlagen und Texte, Zeilen und Protokoll."""

    def __init__(self, ab, st, schuljahr_ende, daten, quelle_setzen):
        self.ab, self.st, self.schuljahr_ende = ab, st, schuljahr_ende
        self.daten, self.quelle_setzen = daten, quelle_setzen
        self.zeilen, self.texte, self.offen, self.stammtexte, self.statisch_texte = [], {}, [], {}, {}
        self.gesamt = collections.Counter()
        self.prot = []


def gruppen_bilden(daten, dateien):
    """Einträge nach (Gesetzesnummer, RIS-Anlage) gruppieren; liefert (gruppen, Anlagenbezeichnungen)."""
    gruppen = collections.OrderedDict()   # (gnr, ris_anl) -> [(datei, index, art)]
    bez = {}
    for f in dateien:
        for i, e in enumerate(daten[f]):
            gnr = gesetz_von(e['quelle'])
            anl, b = ris_anlage(gnr, e['quelle']['anlage'])
            gruppen.setdefault((gnr, anl), []).append((f, i, quellart(e['quelle'])))
            bez[(gnr, anl)] = b
    return gruppen, bez


def _kopf_text_befunde(roh, dok, bez_anl):
    """Kopf des Dokuments gegen die Schnittstelle und Anfang des Textes gegen die Anlagenbezeichnung prüfen; (Befunde, Text)."""
    befund = []
    k = kopf_lesen(roh)
    if k.get('Kundmachungsorgan') != dok['kundmachung'] or k.get('Inkrafttretensdatum') != datum(dok['ab']) \
            or k.get('Außerkrafttretensdatum', '') != datum(dok['bis']) or k.get('Kurztitel') != dok['kurztitel'].strip():  # OGD liefert manche Kurztitel mit Leerzeichen am Ende
        befund.append('Kopf des Dokuments weicht von der Schnittstelle ab: %s' % k)
    txt = text_html(roh)
    if not re.match(r'\s*' + re.escape(bez_anl).replace('\\ ', r'\s*') + r'(?![0-9.a-z])', txt.replace('\xa0', ' ')):
        befund.append('Text beginnt nicht mit „%s“: %r' % (bez_anl, txt.strip()[:60]))
    return befund, txt


def _zeit_befunde(lz, dok, alle_g, anl):
    """Später in Kraft tretende Fassungen und Fassungskette; liefert (Befunde, später, Kette)."""
    befund = []
    st = lz.st
    spaeter = sorted((d for d in alle_g if d['anlage'] == anl and (d['ab'] or '') > st), key=lambda d: d['ab'])
    im_jahr = [d for d in spaeter if d['ab'] <= lz.schuljahr_ende]
    if im_jahr:
        befund.append('neue Fassung tritt noch im Schuljahr in Kraft: ' + ', '.join('%s ab %s' % (d['novelle'], datum(d['ab'])) for d in im_jahr))
    if dok['bis'] and dok['bis'] < lz.schuljahr_ende and not spaeter:
        befund.append('tritt am %s außer Kraft, keine Nachfolgefassung' % datum(dok['bis']))
    kette = [d['novelle'] or d['kundmachung'] for d in sorted((d for d in alle_g if d['anlage'] == anl and (d['ab'] or '') <= st),
                                                               key=lambda d: d['ab'] or '')]
    kette = [x for i, x in enumerate(kette) if x not in kette[:i]]
    return befund, spaeter, kette


def _statisch_befunde(lz, nw, txt):
    """Statisch verwiesene Dokumente: Verweis im Text und Kopfdaten prüfen, Texte für den Themenabgleich merken."""
    befund = []
    ab = lz.ab
    if norm(nw['verweis']) not in norm(txt):
        befund.append('Verweis „%s…“ steht nicht mehr im Text der Anlage' % nw['verweis'][:60])
    for nor, (anl_s, von, bis) in nw['dokumente'].items():
        u = DOK % (nor, nor)
        roh_s = ab.holen(u, nor + '.html')
        k_s = kopf_lesen(roh_s)
        if (k_s.get('Inkrafttretensdatum'), k_s.get('Außerkrafttretensdatum')) != (von, bis):
            befund.append('%s: Kopf %s–%s statt %s–%s' % (nor, k_s.get('Inkrafttretensdatum'), k_s.get('Außerkrafttretensdatum'), von, bis))
        lz.statisch_texte[u] = varianten(text_html(roh_s))
    return befund


def _nachweis_befunde(lz, nw, arten, kette, pdftexte, txt):
    """Einträge aus PDF-Anlagen und Stammfassung: Fassungskette gegen die geprüften Novellen in NACHWEIS."""
    befund = []
    if not nw:
        return ['PDF/Stammfassung ohne Nachweis-Eintrag']
    rest = [x for x in kette if x not in nw['kette'] and x != nw['stand']]
    if rest or (kette and kette[-1] != nw['kette'][-1]):
        befund.append('Fassungskette im RIS %s enthält ungeprüfte Novelle(n): %s' % (kette, rest or kette[-1:]))
    if nw['art'] == 'pdf' and nw['datei'] not in pdftexte:
        befund.append('PDF %s hängt nicht mehr an der geltenden Fassung (%s)' % (nw['datei'], list(pdftexte)))
    if nw['art'] == 'statisch':
        befund += _statisch_befunde(lz, nw, txt)
    return befund


def anlage_laden(lz, gnr, anl, eintr, heute_g, alle_g, bez_anl):
    """Eine RIS-Anlage laden und prüfen; legt eine Zeile (nicht belegt) oder einen offenen Eintrag in lz ab."""
    ab = lz.ab
    dok = [d for d in heute_g if d['anlage'] == anl]
    if len(dok) != 1:
        lz.zeilen.append(dict(gnr=gnr, anl=anl, status='nicht belegt: %d geltende Dokumente im RIS' % len(dok), n=len(eintr)))
        return
    dok = dok[0]
    url = DOK % (dok['nor'], dok['nor'])
    roh = ab.holen(url, dok['nor'] + '.html')
    befund, txt = _kopf_text_befunde(roh, dok, bez_anl)
    pdftexte = {}
    for u in dok['pdfs']:
        pdftexte[u.rsplit('/', 1)[1]] = text_pdf(ab.holen(u, u.rsplit('/', 1)[1], binaer=True))
    b_zeit, spaeter, kette = _zeit_befunde(lz, dok, alle_g, anl)
    befund += b_zeit
    nw = NACHWEIS.get((gnr, anl))
    arten = {x[2] for x in eintr}
    if arten - {'html'}:
        befund += _nachweis_befunde(lz, nw, arten, kette, pdftexte, txt)
    vs_html = varianten(txt)
    lz.texte.setdefault(gnr, []).extend(vs_html)
    lz.offen.append(dict(gnr=gnr, anl=anl, bez=bez_anl, eintr=eintr, dok=dok, url=url, befund=befund, vs_html=vs_html,
                         pdftexte=pdftexte, spaeter=spaeter, kette=kette, nw=nw, arten=arten))
