"""Landesrecht-PDFs: Erkennung der Gegenstandsüberschriften je Land (Markierungen für die Tabelle) (zu gen_land.py)."""
import re
from land_pdf_lesen import KOPFWORT, SEITE
from land_pdf_themen import _verbinden


KAT_RX = re.compile(r'^(?:\d+\.\s*|[A-H]\.\s*)?(Alternative Pflichtgegenstände|Freigegenstände|Unverbindliche Übungen|Förderunterricht|'
                    r'Wahlpflichtgegenstände|Pflichtgegenstände)\b(?!\s*\d)')
KAT_NAME = {'Alternative Pflichtgegenstände': 'Alternativer Pflichtgegenstand', 'Freigegenstände': 'Freigegenstand',
            'Unverbindliche Übungen': 'Unverbindliche Übung', 'Förderunterricht': 'Förderunterricht',
            'Wahlpflichtgegenstände': 'Wahlpflichtgegenstand', 'Pflichtgegenstände': 'Pflichtgegenstand'}


def fachname(t):
    from common import titel_fach
    t = re.sub(r'\s*[*¹²³⁴]+\s*$', '', t.strip())
    t = re.sub(r'(?<=[a-zäöüß])\d\)?$', '', t)                 # Fußnotenziffer („Angewandte Informatik1“)
    t = re.sub(r'^\d+(\.\d+)*\.?\s+', '', t)
    t = re.sub(r'\s*\((?:[A-ZÄÖÜ]{1,5}|w[A-Z0-9]{1,4}|f[A-Z0-9]{1,4}|u[A-Z0-9]{1,4})\)$', '', t)
    return titel_fach(t).strip(' :,')


def m_hoehe(hmin, hmax=99.0, xmax=10000, gross=False, ende_rx=r'^([IVX]+\.\s|Anlage\b|Stundentafel)', nicht_rx=None):
    """Gegenstand = Segment mit Schrifthöhe in [hmin, hmax) (optional nur GROSSBUCHSTABEN)."""
    def f(S, si, koepfe):
        out = []
        for g in S[si]:
            if hmin <= g.h < hmax and g.x0 < xmax and not SEITE.match(g.t):
                if re.match(ende_rx, g.t):
                    out.append((si, g.y0, g.x0, 'ende', None))
                elif nicht_rx and re.match(nicht_rx, g.t):
                    continue
                elif gross and g.t.upper() != g.t:
                    continue
                elif re.search(r'\b(sollen|soll|ist|sind|werden|wird|kann|können)\b', g.t):
                    continue                     # Satz, keine Überschrift
                elif KAT_RX.match(g.t):
                    out.append((si, g.y0, g.x0, 'kat', KAT_NAME[KAT_RX.match(g.t).group(1)]))
                else:
                    out.append((si, g.y0, g.x0, 'fach', fachname(g.t)))
        return out
    return f


def m_nummer(rx, xmin=0, xmax=10000, hmin=0, ende_rx=r'^([IVX]+\.\s|Anlage\b|Inhaltsverzeichnis)', abschnitt_kat=None):
    """Gegenstand = nummerierte Überschrift („2.1. Deutsch“); Kategorien („7. Freigegenstände“) setzen die Kategorie."""
    r = re.compile(rx)

    def f(S, si, koepfe):
        out = []
        segs = S[si]
        for i, g in enumerate(segs):
            if not (xmin <= g.x0 < xmax and g.h >= hmin) or SEITE.match(g.t):
                continue
            t = g.t
            if re.fullmatch(r'\d+(\.\d+)+\.?', t):    # Nummer und Name als getrennte Segmente
                nb = [h for h in segs if abs(h.y0 - g.y0) < 2 and 0 < h.x0 - g.x1 < 60]
                if nb:
                    t = t + ' ' + nb[0].t
            if KAT_RX.match(t) and g.h >= hmin and (abschnitt_kat is None or re.match(r'^\d+\.\s', t)):
                out.append((si, g.y0, g.x0, 'kat', KAT_NAME[KAT_RX.match(t).group(1)]))
            elif abschnitt_kat and re.match(r'^\d+\.\s+[A-ZÄÖÜ]', t) and not re.search(r'\.{5,}', t):
                out.append((si, g.y0, g.x0, 'kat', abschnitt_kat))   # „3. Fachtheoretischer Unterricht“
            elif re.match(ende_rx, t) and g.h >= hmin:
                out.append((si, g.y0, g.x0, 'ende', None))
            elif re.match(ende_rx, g.t) and g.h >= hmin:
                out.append((si, g.y0, g.x0, 'ende', None))
            elif r.match(t) and not re.search(r'\.{5,}', t):
                if re.search(r'[a-zäöüß]-$', t):     # Silbentrennung: Fortsetzung in der nächsten Zeile
                    fo = [h for h in segs if 0 < h.y0 - g.y1 < 8 and g.x0 - 5 <= h.x0 < g.x1 and re.match(r'^[a-zäöüß]', h.t)]
                    if fo:
                        t = t[:-1] + min(fo, key=lambda h: h.y0).t
                out.append((si, g.y0, g.x0, 'fach', fachname(t)))
        return out
    return f


def m_unter_kopf(code_rx=r'^([A-Za-zÄÖÜ]{1,6}\s?\d|Der Schüler|Die Schüler|Bildungs- und)'):
    """Kärnten: der Gegenstand steht in der ersten Zeile unter dem Tabellenkopf (linke Spalte);
    „Siehe Anlage B/1“ unter einem Gegenstandsnamen ist ein Verweis."""
    def f(S, si, koepfe):
        out = []
        segs = S[si]
        for k in koepfe:
            (l, r), st, band = k[4][:3]
            unten = max(h.y1 for h in band)
            kand = sorted([h for h in segs if unten - 2 < h.y0 < unten + 9 and h.x0 < l - 10], key=lambda h: (h.y0, h.x0))
            if kand and not re.match(code_rx, kand[0].t) and len(kand[0].t) < 80:
                out.append((si, kand[0].y0 - 0.1, 0, 'fach', fachname(kand[0].t)))
        for i, g in enumerate(segs):
            m = re.match(r'^Siehe Anlage\s*([A-Z]\s*/?\s*\d+[a-z]?)\s*$', g.t)
            if m:
                vor = [h for h in segs if g.y0 - 12 < h.y0 < g.y0 - 1 and abs(h.x0 - g.x0) < 6]
                if vor and not re.match(r'^[IVX]+\.', vor[-1].t):
                    out.append((si, vor[-1].y0 - 0.1, 0, 'fach', fachname(vor[-1].t)))
                    out.append((si, g.y0, 0, 'verweis', re.sub(r'\s', '', m.group(1)).replace('B', 'B/').replace('//', '/')))
                    out.append((si, g.y0 + 0.1, 0, 'ende', None))
        return out
    return f


def m_ueber_kopf(abstand=45, nicht_rx=r'^(Bildungs|Kompetenz|Die Schülerin|Schüler kann|[IVX]+\.\s)', xmax=10000, oberste=False):
    """Gegenstand = Segment über dem Tabellenkopf (Oberösterreich, Steiermark): das nächste
    (oder mit oberste=True das oberste) im Fenster, das links in seiner Zeile steht und groß beginnt.
    Eine Überschrift, deren erste Zeile auf „-“, „,“, „und“ oder offene Klammer endet, wird verbunden."""
    def f(S, si, koepfe):
        out = []
        segs = S[si]
        for k in koepfe:
            y = k[1]
            kand = [h for h in segs if y - abstand < h.y0 < y - 1 and h.x0 < xmax and not SEITE.match(h.t)
                    and not re.match(nicht_rx, h.t) and not KOPFWORT.match(h.t) and h.t[:1].isupper()
                    and not any(abs(o.y0 - h.y0) < 2 and o.x0 < h.x0 for o in segs)]
            if not kand:
                continue
            g = min(kand, key=lambda h: h.y0) if oberste else max(kand, key=lambda h: h.y0)
            if len(g.t) >= 100 or re.search(r'\b(sollen|soll|ist|sind|werden|wird|kann|können)\b', g.t):
                continue
            t = g.t
            if re.search(r'(-|,|\bund|\([^)]*)$', t):
                nach = [h for h in segs if 0 < h.y0 - g.y0 < 1.6 * g.h and abs(h.x0 - g.x0) < 4 and h.y0 < y - 1]
                if nach:
                    t = _verbinden(t, nach[0].t)
            t = re.sub(r'\s*\([^)]*$', '', t)
            out.append((si, g.y0, g.x0, 'fach', fachname(t)))
        return out
    return f


def m_ende(rx, hmin=0):
    """Ende eines Lehrplanteils (z. B. „Teil 3“, „Stundentafel“) – schließt den laufenden Gegenstand."""
    r = re.compile(rx)

    def f(S, si, koepfe):
        return [(si, g.y0, g.x0, 'ende', None) for g in S[si] if g.h >= hmin and r.match(g.t)]
    return f


def m_allein(xmin=0, xmax=120, hmin=0, rx=r'^[A-ZÄÖÜ][a-zäöüß]', nicht_rx=r'^(Bildungs|Kompetenz|Die Schülerin|Der Schüler|Lehrstoff|Didakt|Querverb|Lernaufgabe|Stundentafel)', maxlen=70, kat=True):
    """Gegenstand = Überschrift allein in ihrer Zeile in der linken Spalte, auch mitten auf der Seite (Oberösterreich).
    Endet die Zeile auf „und“ oder „,“, wird die nächste allein stehende Zeile derselben Spalte angehängt."""
    r, n = re.compile(rx), re.compile(nicht_rx)

    def allein(g, segs):
        return not any(h is not g and abs(h.y0 - g.y0) < 3 for h in segs)

    def f(S, si, koepfe):
        out = []
        segs = S[si]
        weiter = set()
        if any(re.match(r'^(Pflichtpraktikum|GESAMTSTUNDENZAHL|Gegenstandsgruppen|Wochenstunden)', g.t) for g in segs):
            return out                       # Stundentafel-Seite: Gegenstandsnamen ohne Lehrstoff
        for g in segs:
            if id(g) in weiter or not (xmin <= g.x0 < xmax and g.h >= hmin and len(g.t) <= maxlen) or SEITE.match(g.t):
                continue
            if not r.match(g.t) or n.match(g.t) or re.search(r'\d|\.{3}|…|\.$', g.t) or not allein(g, segs):
                continue
            t = g.t
            while re.search(r'(\bund|,|-)$', t):
                nach = [h for h in segs if 0 < h.y0 - g.y0 < 1.8 * g.h * (1 + len(weiter)) and abs(h.x0 - g.x0) < 4
                        and id(h) not in weiter and h is not g and allein(h, segs)]
                if not nach:
                    break
                weiter.add(id(nach[0])); t = _verbinden(t, nach[0].t)
            if KAT_RX.match(t):
                if kat:
                    out.append((si, g.y0, g.x0, 'kat', KAT_NAME[KAT_RX.match(t).group(1)]))
            else:
                out.append((si, g.y0, g.x0, 'fach', fachname(t)))
        return out
    return f


def m_text(rx, hmin=0, art='fach', praefix=''):
    """Gegenstand (oder Ende) = Segment, dessen Text auf rx passt; mit praefix wird die folgende Zeile
    gleicher Schrifthöhe angehängt („Ausbildungsschwerpunkt“ / „ECO - Design“)."""
    r = re.compile(rx)

    def f(S, si, koepfe):
        out = []
        segs = S[si]
        for g in segs:
            if g.h < hmin or not r.match(g.t) or SEITE.match(g.t):
                continue
            if art != 'fach':
                out.append((si, g.y0, g.x0, art, None))
                continue
            t = g.t
            if praefix and re.fullmatch(praefix + r'(\s*-?\s*fachrichtungsübergreifend)?', t.strip()):
                nach = [h for h in segs if 0 < h.y0 - g.y0 < 2.2 * g.h and abs(h.h - g.h) < 0.3]
                if not nach:
                    continue
                t = t.strip() + ' ' + nach[0].t
            out.append((si, g.y0, g.x0, 'fach', re.sub(r'\s+', ' ', t).strip()))
        return out
    return f


def m_alle(*fs):
    def f(S, si, koepfe):
        out = []
        for x in fs:
            out += x(S, si, koepfe)
        return out
    return f
