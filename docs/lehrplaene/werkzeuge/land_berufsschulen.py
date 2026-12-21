"""Landesrecht: Berufsschul-Lehrpläne Steiermark (RIS-Text) und Burgenland (Verordnungsblatt) (zu gen_land.py)."""
import os, re, subprocess
from land_eintraege import _meta, dedupe
from land_laden import STICHTAG, inhalte, ordner
from land_lehrplaene import BS, NICHT_GETEILT
from land_pdf_themen import kurz


STMK_BS = {'A': ['Landwirtschaft', 'Gartenbau', 'Bienenwirtschaft', 'Forstwirtschaft'], 'B': ['Ländliche Hauswirtschaft']}


def _saetze(zeile):
    """Eine Lehrstoffzeile in Themen teilen: an „. “ und „; “ (Text bleibt wortgleich)."""
    teile = re.split(r'(?<=[.;])\s+(?=[A-ZÄÖÜ])', zeile.strip())
    return [kurz(t.strip()) for t in teile if len(t.strip()) > 2]


def _stmk_abschluss(out, protokoll, kopf, gruppe, frs, fach, stoff):
    """Gegenstand abschließen: Lehrstoff je Lehrgang in Sätze teilen und je Fachrichtung einen Eintrag anlegen."""
    land, gnr, did, html_url = kopf
    if not fach or not stoff:
        if fach and fach != 'Religion':
            protokoll.append('%s %s Anl. 1: „%s“ ohne Lehrstoff, nicht übernommen' % (land, gnr, fach))
        return
    je = {}
    for k, t in stoff:
        je.setdefault(k, []).extend(_saetze(t))
    for k, themen in sorted(je.items(), key=lambda a: (a[0] is not None, a[0] or 0)):
        for fr in frs:
            e = {'schulart': BS, 'schulstufe': None, 'klasse': k, 'fach': fach, 'themen': dedupe(themen),
                 'quelle': {'bgbl': None, 'anlage': 'Anl. 1, 2. Abschnitt, Z 2 (%s)' % gruppe, 'fassung': None, 'url': html_url,
                            'abgerufen': STICHTAG, 'gesetzesnummer': gnr, 'dokument': did},
                 'bundesland': land, 'berufsschule': 'Land- und forstwirtschaftliche Berufsschule', 'fachrichtung': fr}
            e['hinweis'] = (NICHT_GETEILT if k is None else
                            'Klasse = %d. Lehrgang der Berufsschule laut Lehrplan; Schulstufe nicht angegeben.' % k)
            out.append(e)


def stmk_bs_eintraege(quellen, protokoll):
    land, gnr, did = 'Steiermark', '20000346', 'LST40007079'
    o = ordner(quellen, land, gnr)
    zeilen = open(os.path.join(o, did + '.txt'), encoding='utf-8').read().split('\n')
    html_url = inhalte(_meta(quellen, land, gnr, did))[0]
    start = next(i for i, z in enumerate(zeilen) if z.startswith('2. Bildungs- und Lehraufgabe der einzelnen Unterrichtsgegenstände'))
    kopf = (land, gnr, did, html_url)
    out = []
    gruppe, frs, fach, modus, lehrgang, stoff = None, [], None, None, None, []

    for z in zeilen[start + 1:]:
        z = z.strip()
        m = re.match(r'^([AB])\. Fachrichtung', z)
        if m:
            _stmk_abschluss(out, protokoll, kopf, gruppe, frs, fach, stoff); fach = None
            gruppe, frs = z, STMK_BS[m.group(1)]
            continue
        m = re.match(r'^[a-e]\) Fachrichtung (.+?)(,.*)?$', z)
        if m:
            _stmk_abschluss(out, protokoll, kopf, gruppe, frs, fach, stoff); fach = None
            gruppe = z
            frs = [m.group(1).strip()]
            continue
        m = re.match(r'^## \[ErlUeberschrL\] (.+?):?\s*$', z)
        if m:
            _stmk_abschluss(out, protokoll, kopf, gruppe, frs, fach, stoff)
            fach = titel_fach_stmk(m.group(1))
            modus, lehrgang, stoff = None, None, []
            continue
        if z.startswith('## '):
            continue
        if z in ('Lehrstoff:',):
            modus = 'stoff'; lehrgang = None; continue
        if re.match(r'^(Bildungs- und Lehraufgabe|Didaktische Grundsätze)\s*:', z):
            modus = None; continue
        if modus != 'stoff' or not z or z == '|':
            continue
        m = re.match(r'^- (\d)\.$', z)
        if m:
            lehrgang = int(m.group(1)); continue
        if z in ('- Lehrgang:', '- Klasse:'):
            continue
        stoff.append((lehrgang, z.lstrip('- ').strip()))
    _stmk_abschluss(out, protokoll, kopf, gruppe, frs, fach, stoff)
    return out


def titel_fach_stmk(t):
    t = re.sub(r'^Praktischer Unterricht:\s*', 'Praktischer Unterricht – ', t.strip().rstrip(':'))
    return t



BGLD_BS = {
    'datei': 'bs-land/bd/vbl_bgld/2024-Stueck-13-2024.pdf_',
    'url': 'https://www.bildung-bgld.gv.at/fileadmin/user_upload/Downloads/Verordnungsblatt/2024/Stueck-13-2024.pdf',
    'bgbl': 'Verordnungsblatt der Bildungsdirektion für Burgenland, Jahrgang 2024, Stück 13, Nr. 68 (Zahl BD/PS-PD-2-691/3-2024)',
    'anlage': 'Anlage zu § 1 – Lehrberuf Elektrotechnik, Abschnitt XII',
    'fassung': 'Stammfassung, ausgegeben am 14. Juni 2024; in Kraft klassenweise aufsteigend (1. Klasse ab 05.10.2023, '
               '2. Klasse ab 01.09.2024, weitere Klassen jeweils 1. September der Folgejahre); kundgemacht durch Anschlag '
               'an der Amtstafel der Sprengelberufsschule (§ 3)',
    'lehrberuf': 'Elektrotechnik',
}
BGLD_KAT = {'PFLICHTGEGENSTÄNDE': 'Pflichtgegenstand', 'FREIGEGENSTÄNDE': 'Freigegenstand',
            'UNVERBINDLICHE ÜBUNGEN': 'Unverbindliche Übung', 'FÖRDERUNTERRICHT': 'Förderunterricht'}


def _flach(t):
    return re.sub(r'\s+', '', t).casefold()


def _bgld_stundentafel(zeilen):
    """Schreibweise der Gegenstände aus der Stundentafel (Abschnitt I)."""
    tafel = {}
    for z in zeilen[:zeilen.index(next(z for z in zeilen if re.match(r'^\s*II\.\s+STUNDENTAFEL', z)))]:
        m = re.match(r'^\s*([A-ZÄÖÜ][^\d]+?)\s{2,}\d', z)
        if m:
            tafel[_flach(m.group(1))] = m.group(1).strip()
    return tafel


def _bgld_lehrstoff_text(zeilen, i, z, fuss):
    """Lehrstoffblock ab Zeile i (Beginn „Lehrstoff:“) zu einem Text verbinden; liefert (Text, nächste Zeile)."""
    teil = [z[len('Lehrstoff:'):].strip()]
    i += 1
    while i < len(zeilen):
        w = zeilen[i]
        if fuss.match(w):
            i += 1
            continue
        if not w.strip() or re.match(r'^(Kompetenzbereich|Bildungs- und Lehraufgabe:|\d\. Klasse:)', w) or \
                (w.startswith('   ') and re.fullmatch(r'[A-ZÄÖÜ][A-ZÄÖÜ \-]{3,}', w.strip())):
            break
        teil.append(w.strip())
        i += 1
    text = ''
    for t in teil:
        if not t:
            continue
        if re.search(r'[a-zäöüß]-$', text) and re.match(r'^[a-zäöüß]', t) and not re.match(r'^(und|oder|bzw\.|sowie)\s', t):
            text = text[:-1] + t
        else:
            text = (text + ' ' + t).strip()
    return text, i


def _bgld_merken(stoff, protokoll, rohtext, schluessel, text):
    """Sätze des Lehrstoffs unter (Fach, Kategorie, Klasse) merken, nur wortgleich belegte."""
    fach = schluessel[0]
    teile = [t.strip().rstrip('.').strip() for t in re.split(r'(?<=[^\s.]{3})\.\s+(?=[A-ZÄÖÜ])', text) if t.strip()]
    for t in teile:
        if _flach(t) in rohtext:
            stoff.setdefault(schluessel, []).append(t)
        else:
            protokoll.append('Burgenland VBl 13/2024 Nr. 68, %s: verworfen (nicht wortgleich im Text): %s' % (fach, t))


def _bgld_eintraege(stoff):
    """Ein Eintrag je (Fach, Kategorie, Klasse) des Landeslehrplans."""
    out = []
    for (fach_, kat_, klasse_), themen in stoff.items():
        h = ['Landeslehrplan (zusätzliche Lehrplanbestimmungen nach § 6 SchOG) zum Rahmenlehrplan des Bundes, BGBl. II Nr. 211/2016; '
             'Klasse = Klasse der Berufsschule, keine Schulstufe angegeben.']
        if klasse_ is None:
            h.append('Der Landeslehrplan ordnet diesen Lehrstoff keiner einzelnen Klasse zu.')
        e = {'schulart': 'Berufsschule', 'schulstufe': None, 'klasse': klasse_, 'fach': fach_,
             'themen': dedupe(themen),
             'quelle': {'bgbl': BGLD_BS['bgbl'], 'anlage': BGLD_BS['anlage'], 'fassung': BGLD_BS['fassung'],
                        'url': BGLD_BS['url'], 'abgerufen': STICHTAG},
             'bundesland': 'Burgenland', 'lehrberuf': BGLD_BS['lehrberuf'], 'kategorie': kat_, 'hinweis': ' '.join(h)}
        out.append(e)
    return out


def bgld_bs_eintraege(quellen, protokoll):
    pfad = os.path.join(quellen, BGLD_BS['datei'])
    lay = subprocess.run(['pdftotext', '-layout', pfad, '-'], capture_output=True, check=True).stdout.decode('utf-8', 'replace')
    rohtext = _flach(subprocess.run(['pdftotext', '-raw', pfad, '-'], capture_output=True, check=True).stdout.decode('utf-8', 'replace'))
    zeilen = lay.split('\n')
    tafel = _bgld_stundentafel(zeilen)
    start = next(i for i, z in enumerate(zeilen) if re.match(r'^XII\.\s+BILDUNGS- UND LEHRAUFGABEN', z))
    fuss = re.compile(r'^\s*(\d{1,3}|Seite \d+ von \d+|Bildungsdirektion für Burgenland •.*)\s*$')
    out, fach, kat, klasse, i = [], None, None, None, start + 2
    stoff = {}

    while i < len(zeilen):
        z = zeilen[i]
        roh_z = z.strip()
        if fuss.match(z) or not roh_z:
            i += 1
            continue
        if roh_z in BGLD_KAT and z.startswith('  '):
            kat = BGLD_KAT[roh_z]
            if roh_z == 'FÖRDERUNTERRICHT':
                fach, klasse = 'Förderunterricht', None
            i += 1
            continue
        if z.startswith('   ') and re.fullmatch(r'[A-ZÄÖÜ][A-ZÄÖÜ \-]{3,}', roh_z):
            fach, klasse = tafel.get(_flach(roh_z), roh_z), None
            i += 1
            continue
        m = re.match(r'^(\d)\. Klasse:\s*$', z)
        if m:
            klasse = int(m.group(1))
            i += 1
            continue
        if z.startswith('Lehrstoff:'):
            text, i = _bgld_lehrstoff_text(zeilen, i, z, fuss)
            _bgld_merken(stoff, protokoll, rohtext, (fach, kat, klasse), text)
            continue
        i += 1
    return _bgld_eintraege(stoff)
