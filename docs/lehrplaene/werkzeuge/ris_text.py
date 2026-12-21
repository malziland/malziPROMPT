"""Prüfung gegen das RIS: Text und Kopf der RIS-Dokumente lesen, Vergleichsverfahren für Themen (zu ris_pruefen.py)."""
import html, html.parser, os, re, subprocess, tempfile


# ----------------------------------------------------------------------------------------------- Text
class Text(html.parser.HTMLParser):
    """Wie werkzeuge/html2txt.py: Hochstellungen als \\x01…\\x02, Bilder als [Formelbild], sr-only weg."""
    BLOCK = {'p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'tr', 'br', 'table'}

    def __init__(s):
        super().__init__(convert_charrefs=True)
        s.out, s.stack, s.skip = [], [], 0

    def handle_starttag(s, t, a):
        a = dict(a)
        c = a.get('class') or ''
        sk = t in ('script', 'style') or any(x in c.split() for x in ('sr-only', 'onlyScreenreader'))
        if t not in ('br', 'img', 'meta', 'link', 'input', 'hr'):
            s.stack.append((t, sk, c))
            s.skip += sk
        if s.skip:
            return
        if t in s.BLOCK:
            s.out.append('\n')
        if t in ('td', 'th'):
            s.out.append(' | ')
        if t == 'span' and c == 'Hoch':
            s.out.append('\x01')
        if t == 'img':
            s.out.append('[Formelbild]')

    def handle_endtag(s, t):
        cls = ''
        for i in range(len(s.stack) - 1, -1, -1):
            if s.stack[i][0] == t:
                cls = s.stack[i][2]
                s.skip -= sum(1 for x in s.stack[i:] if x[1])
                del s.stack[i:]
                break
        if s.skip:
            return
        if t == 'span' and cls == 'Hoch':
            s.out.append('\x02')
        if t in s.BLOCK:
            s.out.append('\n')

    def handle_data(s, d):
        if not s.skip:
            s.out.append(d)


def kopf_lesen(roh):
    """Kopf des RIS-Dokuments: Titel-Überschrift (h1.Titel) und Wert (folgendes p), sr-only ausgelassen."""
    k = {}
    for m in re.finditer(r'<h1 class="Titel[^"]*">(.*?)</h1>(.*?)</div>', roh, re.S):
        name = re.sub(r'<span class="sr-only">.*?</span>|<[^>]+>', '', m.group(1)).strip()
        wert = re.sub(r'<span class="sr-only">.*?</span>', '', m.group(2), flags=re.S)
        wert = html.unescape(re.sub(r'<[^>]+>', ' ', wert))
        k[html.unescape(name)] = re.sub(r'\s+', ' ', wert).strip()
    return k


def text_html(roh):
    p = Text()
    p.feed(roh)
    t = ''.join(p.out)
    i = t.find('\nText\n')
    return t[i + 6:] if i >= 0 else t


def text_pdf(daten):
    with tempfile.TemporaryDirectory() as d:
        open(os.path.join(d, 'a.pdf'), 'wb').write(daten)
        subprocess.run(['pdftotext', '-layout', os.path.join(d, 'a.pdf'), os.path.join(d, 'a.txt')], check=True)
        roh = open(os.path.join(d, 'a.txt'), encoding='utf-8', errors='replace').read()
    # Seitenkopf und -fuß des Bundesgesetzblatts sind kein Lehrplantext: entfernen, damit ein über den
    # Seitenwechsel laufender Satz zusammenhängt und Kopfreste in Themen auffallen.
    zeilen = []
    for z in roh.replace('\f', '\n').split('\n'):
        if re.match(r'^\s*(www\.ris\.bka\.gv\.at|BGBl\. II - Ausgegeben am .*|\d+ von \d+)\s*$', z):
            continue
        # Zwischenüberschrift (wenig eingerückt, endet mit Doppelpunkt) markieren: Ein Thema, das über eine
        # solche Zeile hinweg reicht, wird gezählt (zusammengezogen()), gilt aber als gefunden, weil der Wortlaut
        # zusammenhängend im Text steht.
        # Fortsetzung einer mehrzeiligen Überschrift (klein beginnend oder nach „und“, „,“, „-“) ist keine Grenze.
        vor = next((x for x in reversed(zeilen) if x.strip()), '')
        if re.match(r'^\s{0,4}[A-ZÄÖÜ„].*:\s*$', z) and not re.search(r'(\bund|\boder|\bsowie|\bbzw\.|[,\-–])\s*$', vor):
            z = '\x03' + z
        zeilen.append(z)
    return '\n'.join(zeilen)


# Vergleichsverfahren -------------------------------------------------------------------------------
STRICH = dict.fromkeys(map(ord, '‐‑‒–—―−'), '-')
ZEICHEN = dict.fromkeys(map(ord, '„“”"‚‘’\'«»‹›'), None)
ZEICHEN.update({ord('²'): '2', ord('³'): '3', ord('^'): None, 0xad: None, ord('…'): None})


def norm(s, mit_grenze=False):
    """Ohne Leerraum, Anführungszeichen, Trennzeichen, Hochstellungszeichen; Striche vereinheitlicht; casefold."""
    s = s.replace('[Formelbild]', '').translate(STRICH).translate(ZEICHEN)
    if not mit_grenze:
        s = s.replace('\x03', '')
    return re.sub(r'\s+', '', s).casefold()


def varianten(text):
    """Zwei Lesarten: Hochstellungen weggelassen (Fußnotenziffern) und Hochstellungen im Fließtext (Formeln).
    Dazu je die Fassung mit getilgter Zeilentrennung („Ver-\\nständnis“ → „Verständnis“) für PDF-Text."""
    ohne = re.sub('\x01[^\x02]*\x02', '', text)
    mit = text.replace('\x01', '').replace('\x02', '')
    v = []
    for t in (ohne, mit):
        v.append(norm(t))
        v.append(norm(re.sub(r'(\w)-[ \t]*\n\s*(?=[a-zäöüß])', r'\1', t)))
    return v


def zusammengezogen(th, text):
    """Thema steht im PDF-Text nur über eine Zwischenüberschrift hinweg (Zeile und folgende Überschrift beim
    Auslesen zu einem Thema verbunden)."""
    k = norm(thema_kern(th))
    t = re.sub('\x01[^\x02]*\x02', '', text)
    return k not in norm(t, True) and k in norm(t)


def thema_kern(th):
    """Thema für die Suche: abschließendes „…“ weg; eigene Kennzeichen der Erzeugung weg."""
    t = th.strip()
    t = re.sub(r'\s*…\s*$', '', t)
    return t


def gefunden(th, vs):
    k = norm(thema_kern(th))
    if not k:
        return True
    if any(k in v for v in vs):
        return True
    # Thema, das die Erzeugung aus zwei Textstellen zusammengesetzt hat („A: B“, „A – B“): jeder Teil muss vorkommen.
    teile = [norm(x) for x in re.split(r'(?<=\S):\s+|\s+[-–]\s+', thema_kern(th)) if norm(x)]
    return len(teile) > 1 and all(any(t in v for v in vs) for t in teile)
