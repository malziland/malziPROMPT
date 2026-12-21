"""Landesrecht-PDFs: Wörter mit Lage, Segmente je Zeile, Spalte „Lehrstoff“ der Tabellen lesen (zu gen_land.py)."""
import re, subprocess


import html as _html

LUECKE = 9.0     # waagrechter Abstand (pt) zwischen Wörtern, ab dem ein neues Segment (andere Spalte) beginnt


class Seg:
    __slots__ = ('s', 'x0', 'y0', 'x1', 'y1', 't', 'h')

    def __init__(self, s, x0, y0, x1, y1, t):
        self.s, self.x0, self.y0, self.x1, self.y1, self.t = s, x0, y0, x1, y1, t
        self.h = y1 - y0

    def __repr__(self):
        return '<S%d %.0f/%.0f %r>' % (self.s, self.x0, self.y0, self.t)


_CACHE = {}


def segmente_pdf(pdf):
    """Liste der Seiten; je Seite Segmente (zusammenhängende Wortgruppen einer Zeile), nach y, x sortiert."""
    if pdf in _CACHE:
        return _CACHE[pdf]
    roh = subprocess.run(['pdftotext', '-bbox-layout', pdf, '-'], capture_output=True, check=True).stdout.decode('utf-8', 'replace')
    seiten = []
    for pi, pg in enumerate(re.findall(r'<page [^>]*>(.*?)</page>', roh, re.S)):
        segs = []
        for ln in re.findall(r'<line [^>]*>(.*?)</line>', pg, re.S):
            ws = [(float(a), float(b), float(c), float(d), _html.unescape(w)) for a, b, c, d, w in
                  re.findall(r'<word xMin="([\d.]+)" yMin="([\d.]+)" xMax="([\d.]+)" yMax="([\d.]+)">(.*?)</word>', ln, re.S)]
            ws.sort()
            cur = []
            for w in ws:
                if cur and w[0] - cur[-1][2] > LUECKE:
                    segs.append(_seg(pi, cur))
                    cur = []
                cur.append(w)
            if cur:
                segs.append(_seg(pi, cur))
        segs.sort(key=lambda g: (round(g.y0 / 3), g.x0))
        seiten.append(segs)
    _CACHE[pdf] = seiten
    return seiten


def _seg(pi, ws):
    return Seg(pi, min(w[0] for w in ws), min(w[1] for w in ws), max(w[2] for w in ws), max(w[3] for w in ws),
               ' '.join(w[4] for w in ws).strip())


KOPFWORT = re.compile(r'^(Bildungs-?|Kompetenz|Didakt|Hinweis|Anmerk|Querverb|Schulstufe|Semester|Klasse|Gegenstand|Lernergebnis|Themen|'
                      r'Inhalt|Methodisch|Lehrstoff|Unterrichtsgegenstand|Ziele?|Zeit|Stunden|Teil|Sonstige|Lehraufgabe|Grundsätze|Handlungs|Struktur|'
                      r'Jahrgang|Gliederungs|Zusatz|Kompetenzkatalog)', re.I)


def zeile_von(segs, g, tol=6):
    return [h for h in segs if abs(h.y0 - g.y0) < tol]


ROEMISCH = re.compile(r'^[IVX]+\.\s')
SEITE = re.compile(r'^(www\.ris\.bka\.gv\.at|Seite \d+( von \d+)?|elektronisch signiert|VBl\. Tirol - Kundgemacht.*|\d+ von \d+|\d{1,3}|.*LGBl\. Nr\. \d+/\d{4} - [Aa]usgegeben am.*|Anlage [A-Z]?/?\d+[a-z]?( [A-Z]{2,})*( BS)?|'
                   r'Das elektronische Original.*|elektronischen Signatur.*|\[Geben Sie .*)$')


class Tabelle:
    """Liest eine Spalte („Lehrstoff“ bzw. „Inhaltsdimension“) aller Tabellen einer PDF-Anlage.

    marken(S, si, koepfe) liefert Ereignisse (seite, y, x, art, text): art 'fach' (neuer Gegenstand, text = Name),
    'ende' (Tabellenbereich endet), 'kat' (Kategorie, z. B. Freigegenstände), 'stufe' (Stufe für folgende Zeilen).
    stufe: None, ('spalte', rx) = Spalte mit Stufenangabe („1 - 4“), ('haken', rx) = Häkchen-Spalten unter „1. 2. 3.“."""

    def __init__(self, pdf, marken, kopf_rx=r'^Lehrstoff\b', stufe=None, band=(14, 14), links=6, rand=3):
        self.pdf, self.marken, self.kopf_rx, self.stufe, self.band = pdf, marken, re.compile(kopf_rx), stufe, band
        self.links, self.rand = links, rand   # rand: Abstand der rechten Spaltengrenze vor dem nächsten Kopf;
        # 'mitte' = Mitte zwischen Ende des Lehrstoff-Kopfs und nächstem Kopf (bei zentrierten Köpfen, deren Nachbarspalte links vom Kopf beginnt)
        self.klasse_im_kopf = False
        self.S = segmente_pdf(pdf)

    def ist_kopf(self, g, segs):
        if not self.kopf_rx.match(g.t) or len(g.t) > 60:
            return False
        return any(h is not g and KOPFWORT.match(h.t) for h in zeile_von(segs, g))

    def koepfe(self):
        out = []
        for si, segs in enumerate(self.S):
            for g in segs:
                if self.ist_kopf(g, segs):
                    bandz = [h for h in segs if -self.band[0] <= h.y0 - g.y0 <= self.band[1]]
                    rechts = [h.x0 for h in bandz if h.x0 > g.x0 + 20 and KOPFWORT.match(h.t)] or \
                             [h.x0 for h in bandz if h.x0 > g.x0 + 20]
                    spalte = (g.x0 - self.links, ((g.x1 + min(rechts)) / 2 if self.rand == 'mitte' else min(rechts) - self.rand) if rechts else 10000)
                    st = None
                    if self.stufe:
                        art, rx = self.stufe
                        sh = sorted([h for h in bandz if re.match(rx, h.t)], key=lambda h: h.x0)
                        if sh and art == 'spalte':
                            r2 = [h.x0 for h in bandz if h.x0 > sh[0].x0 + 15]
                            st = ('spalte', sh[0].x0 - 14, (min(r2) - 3) if r2 else 10000)
                        elif art == 'haken':
                            unter = [h for h in segs if 0 <= h.y0 - g.y0 < 45 and re.fullmatch(r'\d\.?', h.t) and h.x0 > g.x0]
                            if not unter:   # „1.   2.   3.“ als ein Segment
                                unter = []
                                for h in segs:
                                    if 0 <= h.y0 - g.y0 < 45 and re.fullmatch(r'(\d\.\s*){2,}', h.t):
                                        teile = h.t.split()
                                        w = (h.x1 - h.x0) / max(1, len(teile))
                                        unter += [Seg(si, h.x0 + i * w, h.y0, h.x0 + (i + 1) * w, h.y1, t) for i, t in enumerate(teile)]
                            if unter:
                                st = ('haken', [(int(h.t.rstrip('.')), h.x0, h.x1) for h in sorted(unter, key=lambda h: h.x0)])
                    km = [re.match(r'^(\d)\.\s*(?:Klasse|Jahrgang|Schulstufe)$', h.t) for h in bandz]
                    km = [int(m.group(1)) for m in km if m]
                    out.append((si, g.y0, g.x0, 'kopf', (spalte, st, [h for h in bandz], km)))
        return out

    def _ereignis(self, e, st, out):
        """Ein Ereignis (Gegenstand, Ende, Kategorie, Stufe, Verweis, Kopf) in den Lesezustand st und die Gegenstandsliste out einarbeiten."""
        if e[3] == 'fach':
            if e[4] and out and out[-1]['fach'] == e[4] and out[-1]['kat'] == st['kat']:
                st['fach'] = out[-1]          # derselbe Gegenstand auf der Folgeseite
            elif e[4]:
                st['fach'] = {'fach': e[4], 'zeilen': [], 'kat': st['kat'], 'marke': e}
                out.append(st['fach'])
            else:
                st['fach'] = None
            st['stufe'] = None
        elif e[3] == 'ende':
            st['fach'] = None; st['aktiv'] = None
        elif e[3] == 'kat':
            st['kat'] = e[4]; st['fach'] = None
        elif e[3] == 'stufe':
            st['stufe'] = e[4]
        elif e[3] == 'verweis' and st['fach'] is not None:
            st['fach']['verweis'] = e[4]
        elif e[3] == 'kopf':
            st['aktiv'] = e[4][:3]
            if self.klasse_im_kopf:
                st['stufe'] = tuple(e[4][3]) or None

    def lesen(self):
        """Liste der Gegenstände: {'fach', 'zeilen': [(art, seite, seg)], 'kat', 'stufe_marke'}; art 'L' Spalte, 'S' Stufe."""
        koepfe = self.koepfe()
        ereignisse = list(koepfe)
        for si in range(len(self.S)):
            ereignisse += self.marken(self.S, si, [k for k in koepfe if k[0] == si])
        ereignisse.sort(key=lambda e: (e[0], e[1], e[2]))
        out = []
        st = {'fach': None, 'aktiv': None, 'kat': None, 'stufe': None}

        marken = set((e[0], round(e[1], 1), round(e[2], 1)) for e in ereignisse if e[3] != 'kopf')
        for si, segs in enumerate(self.S):
            evs = [e for e in ereignisse if e[0] == si]
            for g in segs:
                while evs and (evs[0][1] < g.y0 - 0.5 or (abs(evs[0][1] - g.y0) <= 0.5 and evs[0][2] <= g.x0)):
                    self._ereignis(evs.pop(0), st, out)
                f, akt = st['fach'], st['aktiv']
                if f is None or akt is None:
                    continue
                (l, r), stf, band = akt
                if any(g is h for h in band) or SEITE.match(g.t) or (si, round(g.y0, 1), round(g.x0, 1)) in marken:
                    continue
                if l <= g.x0 < r:
                    f['zeilen'].append(('L', si, g, st['stufe']))
                elif stf and stf[0] == 'spalte' and stf[1] <= g.x0 < stf[2]:
                    f['zeilen'].append(('S', si, g, None))
                elif self.stufe and self.stufe[0] == 'text' and g.x0 >= r - 2 and re.search(self.stufe[1], g.t):
                    f['zeilen'].append(('T', si, g, int(re.search(self.stufe[1], g.t).group(1))))
                elif stf and stf[0] == 'haken' and re.fullmatch(r'[✓✔xX√]', g.t):
                    for n, x0, x1 in stf[1]:
                        if x0 - 8 <= g.x0 <= x1 + 8:
                            f['zeilen'].append(('H', si, g, n))
            for e in evs:
                self._ereignis(e, st, out)
        return out
