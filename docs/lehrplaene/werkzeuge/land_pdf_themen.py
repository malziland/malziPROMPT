"""Landesrecht-PDFs: Zeilen der Lehrstoffspalte zu Themen mit Stufen zusammensetzen, Abgleich mit dem Rohtext (zu gen_land.py)."""
import re, subprocess


def stufen_wert(t):
    """„1 - 4“, „1-3“, „2“, „1,2“, „1. und 2.“ -> Menge der Stufen."""
    t = t.replace('–', '-')
    m = re.fullmatch(r'\s*(\d)\.?\s*-\s*(\d)\.?\s*', t)
    if m:
        return set(range(int(m.group(1)), int(m.group(2)) + 1))
    zs = re.findall(r'\d', t)
    if zs and re.fullmatch(r'[\d\s.,/+und-]+', t):
        return set(int(z) for z in zs)
    return None


def _verbinden(a, b):
    if re.search(r'[A-Za-zÄÖÜäöüß]-$', a) and re.match(r'^[a-zäöüß]', b) and not re.match(r'^(und|oder|bzw|sowie)\b', b):
        return a[:-1] + b
    return a + ' ' + b


def neu_teilen(gruppen, texte, verworfen):
    """Thema, das im Rohtext nicht zusammenhängend steht (Spalten vermischt): in die längsten belegten Zeilenfolgen teilen."""
    out = []
    for text, segs, mk in gruppen:
        if belegt(text, texte):
            out.append((text, segs, mk))
            continue
        cur, cs = None, []
        for si, g in segs:
            t = re.sub(r'^[-–•·▪]\s*', '', g.t.strip())
            if cur is not None and belegt(_verbinden(cur, t), texte):
                cur = _verbinden(cur, t); cs.append((si, g))
                continue
            if cur is not None:
                if belegt(cur, texte) and len(cur) > 2:
                    out.append((cur.strip(' ;,'), cs, mk))
                else:
                    verworfen.append(cur)
            cur, cs = t, [(si, g)]
        if cur is not None:
            if belegt(cur, texte) and len(cur) > 2:
                out.append((cur.strip(' ;,'), cs, mk))
            else:
                verworfen.append(cur)
    return out


def themen_mit_stufen(zeilen, n=150, texte=None, verworfen=None):
    """[(thema, stufen|None)] – Stufen aus Stufenspalte/Häkchen auf Höhe des Themas oder aus einer Stufenmarke."""
    gruppen = themen_gruppen(zeilen)
    if texte is not None:
        gruppen = neu_teilen(gruppen, texte, verworfen if verworfen is not None else [])
    marker = []   # (seite, y-Mitte, Stufenmenge)
    for art, si, g, nn in zeilen:
        if art == 'S' and stufen_wert(g.t):
            marker.append((si, (g.y0 + g.y1) / 2, stufen_wert(g.t)))
        elif art in ('H', 'T'):
            marker.append((si, (g.y0 + g.y1) / 2, {nn}))
    out = []
    vorher = None
    for text, segs, marke in gruppen:
        si = segs[0][0]
        y0 = min(g.y0 for s_, g in segs if s_ == si) - 2
        y1 = max(g.y1 for s_, g in segs if s_ == si) + 2
        st = set()
        kand = []
        for s2, m, v in marker:
            if s2 == si:
                kand.append((0 if y0 <= m <= y1 else min(abs(m - y0), abs(m - y1)), v))
        if kand:
            dmin = min(d for d, v in kand)
            if dmin <= 45:
                for d, v in kand:
                    if d <= dmin + 3:
                        st |= v
        if not st and marker and vorher:
            st = set(vorher)
        if not st and marke:
            st = set(marke)
        if st:
            vorher = st
        out.append((kurz(text, n), st or None))
    return out


VERB = re.compile(r'(?:\b(?:und|oder|bzw\.?|sowie|mit|von|der|die|das|des|dem|den|für|in|im|zur|zum|zu|auf|an|als|bei|nach|über|unter|vor|aus|'
                  r'einschließlich|inkl\.|ua\.?|zB|z\.B\.|wie|incl\.|durch|gegen|ohne|um|vom|am|beim)|[-–,(/&+])$')


def themen_gruppen(zeilen):
    """Zeilen der Spalte zu Themen zusammensetzen: Fortsetzung, wenn die Zeile mit Bindewort, Bindestrich, Komma oder
    kleinem Wort endet oder die nächste klein beginnt; neues Thema nach „;“ oder „.“ oder nach größerem Abstand.
    Liefert [(text, [(seite, seg)], stufenmarke)]."""
    themen = []
    cur = None; last = None; segs = []; marke = None
    for art, si, g, mk in zeilen:
        if art != 'L':
            continue
        t = g.t.strip()
        if not t or t in ('-', '–', '•', '·', '…', '✓') or re.fullmatch(r'[\d\s,.\-–✓]+', t):
            continue
        t = re.sub(r'^[-–•·▪]\s*', '', t)
        neu = cur is None
        if not neu:
            abstand = g.y0 - last.y1 if si == last.s else 0
            prev = cur
            fort = bool(VERB.search(prev) or re.match(r'^[a-zäöüß(„"]', t) or
                        (re.search(r'\b[a-zäöüß][\w-]*$', prev) and not re.search(r'[.;:!?]$', prev)))
            if re.search(r'[;.!?]$', prev) and not re.search(r'\b(zB|bzw|usw|ua|z\.B|inkl|ca|evtl|etc|Nr|Abs)\.$', prev):
                fort = False
            if abstand > max(g.h, 4) * 1.2 and not re.match(r'^[a-zäöüß]', t) and not re.search(r'[-–,]$', prev):
                fort = False
            if mk != marke:
                fort = False
            neu = not fort
        if neu:
            if cur:
                themen.append((cur, segs, marke))
            cur = t; segs = [(si, g)]; marke = mk
        else:
            if re.search(r'[A-Za-zÄÖÜäöüß]-$', cur) and re.match(r'^[a-zäöüß]', t) and not re.match(r'^(und|oder|bzw|sowie)\b', t):
                cur = cur[:-1] + t
            else:
                cur = cur + ' ' + t
            segs.append((si, g))
        last = g
    if cur:
        themen.append((cur, segs, marke))
    out = []
    for t, sg, mk in themen:
        t = re.sub(r'\s+', ' ', t).strip(' ;,')
        if len(t) < 2 or re.fullmatch(r'Lehrstoff.*|usw\.?|etc\.?|Die Schülerin.*kann.*', t):
            continue
        out.append((t, sg, mk))
    return out


def kurz(s, n=150):
    s = s.strip()
    if len(s) <= n:
        return s
    cut = s.rfind(';', 0, n)
    if cut > 60:
        return s[:cut].rstrip() + ' …'
    cut = s.rfind(' ', 0, n)
    return s[:cut].rstrip(' ,;') + ' …'



_ROH = {}


def _norm(t):
    return re.sub(r'\s+', '', t).lower()


def roh(pdf):
    if pdf not in _ROH:
        a = subprocess.run(['pdftotext', '-raw', pdf, '-'], capture_output=True, check=True).stdout.decode('utf-8', 'replace')
        b = subprocess.run(['pdftotext', '-layout', pdf, '-'], capture_output=True, check=True).stdout.decode('utf-8', 'replace')
        texte = []
        for t in (a, b):
            texte.append(_norm(t))
            texte.append(_norm(re.sub(r'(?<=[A-Za-zÄÖÜäöüß])-\s*\n\s*(?=[a-zäöüß])', '', t)))
        _ROH[pdf] = texte
    return _ROH[pdf]


def belegt(thema, texte):
    t = thema.split('…')[0].strip() if '…' in thema else thema
    t = _norm(t)
    return bool(t) and any(t in x for x in texte)
