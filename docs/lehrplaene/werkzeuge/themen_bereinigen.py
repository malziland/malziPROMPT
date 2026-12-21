"""Bereinigt Themen, die beim ersten Auslesen verfälscht wurden, wortgetreu gegen den geltenden RIS-Text.

Aufruf (aus docs/lehrplaene/):  python3 -I werkzeuge/themen_bereinigen.py [--cache DIR] [--protokoll DATEI]
Schreibt daten/*.json neu und jede Änderung (alt → neu) ins Protokoll (Standard protokoll/themen_korrekturen.txt).
Das Skript ist idempotent: Ein zweiter Lauf ändert nichts mehr.

Regeln:
1. PDF- und Stammfassungs-Einträge: Jedes Thema, das im PDF-Text (ohne Seitenkopf, mit markierten
   Zwischenüberschriften, siehe ris_pruefen.text_pdf) nicht zusammenhängend steht, wird neu aus dem PDF gelesen:
   Seitenkopf-Reste („BGBl. II - Ausgegeben am … N von M“, „ … BGBl“) fallen weg; der Rest wird in die längsten
   Stücke zerlegt, die im PDF ohne Überschriftsgrenze zusammenhängend stehen (Lehrstoffzeile und Zwischenüberschrift
   werden so getrennt). Ein Doppelpunkt am Ende einer Überschrift entfällt; ein „…“ bleibt am letzten Stück.
   Nicht getrennt wird, wenn ein späteres Stück klein beginnt oder als einzelnes Wort auf ein klein endendes Stück
   folgt: Dann ist die „Überschrift“ Hervorhebung im Fließtext (etwa HAS-B 2/01b, HLT-B B4a); das Thema bleibt
   unverändert und steht unter „OFFEN“ im Protokoll.
2. Ethik-Einträge aus Novellierungsanweisungen (HAK A1.2–A1.5, HLW A10a, C4a): angehängte RIS-Anmerkungen ab dem
   Thema „Anlagen“ entfallen; das schließende „“)“ der Anmerkung am letzten Lehrstoff-Thema entfällt.
3. Bewegung und Sport: „N. Semester (Kompetenzmodul N)“ → „N. Semester – Kompetenzmodul N“ (Wortlaut im RIS).
4. „Siehe die Verordnung BGBl“ + „Nr. 37/1989 …“ (beim Satzende getrennt) → ein Thema.
Danach Dubletten im selben Eintrag entfernen.
"""
import argparse, json, os, re, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import ris_pruefen as rp

KOPF_VORN = re.compile(r'^(?:BGBl\.\s*)?II - Ausgegeben am .*? - Nr\. \d+\s+\d+ von \d+\s*|^\d+ von \d+\s+(?=\S)')
KOPF_HINTEN = re.compile(r'\s+BGBl$')


def streng(text):
    t = re.sub('\x01[^\x02]*\x02', '', text)
    return [rp.norm(t, True), rp.norm(re.sub(r'(\w)-[ \t]*\n\s*(?=[a-zäöüß])', r'\1', t), True)]


def da(stueck, vs):
    k = rp.norm(stueck, True)
    return bool(k) and any(k in v for v in vs)


def zerlegen(th, vs):
    """Längste zusammenhängende Stücke; None, wenn ein Wort nirgends steht."""
    ell = th.rstrip().endswith('…')
    w = rp.thema_kern(th).split(' ')
    teile, i = [], 0
    while i < len(w):
        j = max([k for k in range(i + 1, len(w) + 1) if da(' '.join(w[i:k]), vs)] or [0])
        if not j:
            return None
        teile.append(' '.join(w[i:j]))
        i = j
    teile = [t.rstrip(':').rstrip() if t.endswith(':') else t for t in teile]
    teile = [t for t in teile if t]
    if ell and teile:
        teile[-1] += ' …'
    return teile


def fliesstext(teile):
    """Stücke, die mitten im Satz getrennt wären (Hervorhebung im Fließtext, keine Zwischenüberschrift)."""
    for i in range(1, len(teile)):
        if teile[i][:1].islower():
            return True
        if len(teile[i].split()) == 1 and re.search(r'(?:^|\s)[a-zäöüß]\w*$', teile[i - 1]):
            return True
    return False


class _Lauf:
    """Zustand eines Laufs: Abruf, gelesene PDF-Texte, Protokollzeilen, offene Fälle, Zähler je Art."""

    def __init__(self, cache):
        self.ab = rp.Abruf(cache)
        self.texte = {}
        self.log, self.offen = [], []
        self.zaehler = {}

    def notiz(self, art, f, e, alt, neu):
        self.zaehler[art] = self.zaehler.get(art, 0) + 1
        self.log.append('%s | %s | %s | %s %s | %r → %r' % (art, f, e['quelle']['anlage'][:40], e['fach'], e.get('schulstufe'), alt, neu))


def _regel_ethik(lz, f, e, th):
    """Regel 2: RIS-Anmerkung am Ende des Ethik-Unterabschnitts entfernen."""
    if 'Unterabschnitt Ethik, eingefügt durch Novellierungsanweisung' in e['quelle']['anlage'] and 'Anlagen' in th:
        k = th.index('Anlagen')
        for x in th[k:]:
            lz.notiz('Ethik: RIS-Anmerkung entfernt', f, e, x, None)
        th = th[:k]
        if th and th[-1].endswith('“)'):
            lz.notiz('Ethik: Klammer der Anmerkung entfernt', f, e, th[-1], th[-1][:-2])
            th[-1] = th[-1][:-2]
    return th


def _regel_bewegung(lz, f, e, th):
    """Regel 3: Wortlaut der Semesterangaben in Bewegung und Sport."""
    if 'Gesetzesnummer=10009684' in e['quelle']['url']:
        for k, x in enumerate(th):
            m = re.fullmatch(r'(\d+)\. Semester \(Kompetenzmodul (\d+)\)', x)
            if m:
                th[k] = '%s. Semester – Kompetenzmodul %s' % m.groups()
                lz.notiz('Bewegung und Sport: Wortlaut', f, e, x, th[k])
    return th


def _regel_satz_verbinden(lz, f, e, th):
    """Regel 4: zerrissenen Satz „Siehe die Verordnung BGBl“ + „Nr. 37/1989 …“ wieder verbinden."""
    for k in range(len(th) - 1):
        if th[k] == 'Siehe die Verordnung BGBl' and th[k + 1].startswith('Nr. 37/1989'):
            neu = 'Siehe die Verordnung BGBl. ' + th[k + 1]
            lz.notiz('Satz wieder verbunden', f, e, th[k] + ' | ' + th[k + 1], neu)
            th[k], th[k + 1] = neu, None
    return [x for x in th if x is not None]


def _thema_aus_pdf(lz, f, e, x, vs, neu_th):
    """Ein Thema eines PDF-Eintrags gegen den PDF-Text prüfen und bei Bedarf zerlegen (Ergebnis in neu_th)."""
    if da(rp.thema_kern(x), vs) or not rp.norm(rp.thema_kern(x)):
        neu_th.append(x)
        return
    y = KOPF_HINTEN.sub('', KOPF_VORN.sub('', x)).strip()
    if not y or y == 'BGBl':
        lz.notiz('PDF: Seitenkopf entfernt', f, e, x, None)
        return
    teile = zerlegen(y, vs)
    if teile is None or (y == x and fliesstext(teile)):
        lz.offen.append('%s | %s %s | %r' % (f, e['fach'], e.get('schulstufe'), x))
        neu_th.append(x)
        return
    art = 'PDF: Seitenkopf entfernt' if y != x and len(teile) == 1 else \
          'PDF: an Zwischenüberschrift getrennt' if y == x else 'PDF: Seitenkopf entfernt und getrennt'
    lz.notiz(art, f, e, x, teile)
    neu_th.extend(teile)


def _regel_pdf(lz, f, e, th):
    """Regel 1: Themen aus PDF-Anlagen und Stammfassungen gegen den PDF-Text prüfen (Seitenköpfe, Zwischenüberschriften)."""
    q = e['quelle']
    if rp.quellart(q) in ('pdf', 'stammfassung'):
        url = q['url']
        if url not in lz.texte:
            lz.texte[url] = streng(rp.text_pdf(lz.ab.holen(url, url.rsplit('/', 1)[1], binaer=True)))
        vs = lz.texte[url]
        neu_th = []
        for x in th:
            _thema_aus_pdf(lz, f, e, x, vs, neu_th)
        th = neu_th
    return th


def _dubletten(lz, f, e, th):
    """Dubletten im selben Eintrag entfernen (ohne Beachtung der Groß-/Kleinschreibung)."""
    gesehen, ohne = set(), []
    for x in th:
        if x.casefold() in gesehen:
            lz.notiz('Dublette entfernt', f, e, x, None)
            continue
        gesehen.add(x.casefold())
        ohne.append(x)
    return ohne


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--daten', default=os.path.join(rp.HIER, '..', 'daten'))
    ap.add_argument('--cache')
    ap.add_argument('--protokoll', default=os.path.join(rp.HIER, '..', 'protokoll', 'themen_korrekturen.txt'))
    a = ap.parse_args()
    lz = _Lauf(a.cache)
    for f in sorted(x for x in os.listdir(a.daten) if x.endswith('.json')):
        p = os.path.join(a.daten, f)
        daten = json.load(open(p, encoding='utf-8'))
        for e in daten:
            th = list(e['themen'])
            th = _regel_ethik(lz, f, e, th)
            th = _regel_bewegung(lz, f, e, th)
            th = _regel_satz_verbinden(lz, f, e, th)
            th = _regel_pdf(lz, f, e, th)
            e['themen'] = _dubletten(lz, f, e, th)
        with open(p, 'w', encoding='utf-8') as h:
            json.dump(daten, h, ensure_ascii=False, indent=1)
            h.write('\n')
    os.makedirs(os.path.dirname(a.protokoll), exist_ok=True)
    with open(a.protokoll, 'w', encoding='utf-8') as h:
        h.write('\n'.join(lz.log + ['OFFEN (nicht zerlegbar) | ' + x for x in lz.offen]) + '\n')
    for k, v in sorted(lz.zaehler.items()):
        print('%5d  %s' % (v, k))
    print('%5d  nicht zerlegbar (unverändert, einzeln prüfen)' % len(lz.offen))


if __name__ == '__main__':
    main()
