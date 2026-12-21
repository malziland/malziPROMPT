"""Gemeinsamer Parser für Lehrpläne im Aufbau 2023 (Kompetenzbeschreibungen, Lehrplanzusätze, Freigegenstände,
unverbindliche Übungen, Förderunterricht, Deutschförderklassen). Genutzt von gen_sonderschule.py und gen_frei.py."""
import re
import basis_ergaenzung as B
import neu
from common import clean, titel_fach, ist_aufzaehlung, kuerzen

AKTIV = re.compile(r'Kompetenzbeschreibung|Angestrebte Kompetenzen|^Kompetenzbereiche \(|Lehrstoff|^Lernbereiche')
PASSIV = re.compile(r'^(Bildungs- und Lehraufgabe|Didaktische Grundsätze|Zentrale fachliche Konzepte|Kompetenzmodell|Hinweise|Schularbeiten)')
KATEG = [(re.compile(r'^[A-F]\.\s*FREIGEGENSTÄNDE UND UNVERBINDLICHE ÜBUNGEN', re.I), 'Freigegenstand oder unverbindliche Übung'),
         (re.compile(r'^[A-F]\.\s*PFLICHTGEGENST', re.I), 'Pflichtgegenstand'),
         (re.compile(r'^[A-F]\.\s*VERBINDLICHE ÜBUNG', re.I), 'Verbindliche Übung'),
         (re.compile(r'^[A-F]\.\s*UNVERBINDLICHE ÜBUNG', re.I), 'Unverbindliche Übung'),
         (re.compile(r'^[A-F]\.\s*FREIGEGENST', re.I), 'Freigegenstand'),
         (re.compile(r'^[A-F]\.\s*FÖRDERUNTERRICHT', re.I), 'Förderunterricht'),
         (re.compile(r'^[A-F]\.\s*UNTERRICHTSGEGENSTÄNDE DER DEUTSCHFÖRDERKLASSEN', re.I), 'Deutschförderklasse'),
         (re.compile(r'^[A-F]\.\s*(PRIMARSTUFE|SEKUNDARSTUFE|VORSCHULSTUFE|GRUNDSCHULE)', re.I), None)]
# Abschnittsköpfe, die die Stufen der folgenden Gegenstände festlegen (ohne eigene Stufenangabe im Gegenstand)
STUFENKOPF = [(re.compile(r'^[A-F]\.\s*VORSCHULSTUFE', re.I), ([0], 'schulstufe')),
              (re.compile(r'^[A-F]\.\s*(GRUNDSCHULE|PRIMARSTUFE)', re.I), 'standard'),
              (re.compile(r'^(?:[A-F]\.\s.*\s)?1\. Unterstufe$'), ([1, 2, 3, 4], 'klasse')),
              (re.compile(r'^(?:[A-F]\.\s.*\s)?2\. Oberstufe$'), ([5, 6, 7, 8], 'klasse'))]
SPANNE = re.compile(r'(Vorschulstufe(?:,| und)?\s*)?(\d)\.\s*(?:bis|und)\s*(\d)\.\s*(Schulstufe|Klasse)', re.I)
EINZEL = re.compile(r'\((\d)\.\s*(Schulstufe|Klasse)\)', re.I)
VERWEIS = re.compile(r'^(Siehe |Die Inhalte entsprechen dem Pflichtgegenstand)')
UEBERSPRINGEN = re.compile(r'^(\d\. (Unterstufe|Oberstufe)$|[a-z]{1,2}\) |LEHRPLAN FÖRDERSCHWERPUNKT|FACHLEHRPL|ERGÄNZENDE AUSFÜHRUNGEN|LEHRPLÄNE|Weitere Pflichtgegenstände|Freigegenstände und unverbindliche Übungen$|SEKUNDARSTUFE$)', re.I)


def spanne(text):
    m = SPANNE.search(text)
    if m:
        lo, hi = int(m.group(2)), int(m.group(3))
        return ([0] if m.group(1) else []) + list(range(lo, hi + 1)), m.group(4).lower()
    m = EINZEL.search(text)
    if m:
        return [int(m.group(1))], m.group(2).lower()
    return None


def marker(text):
    """Stufenmarke am Anfang eines Abschnitts → (stufen, art, resttext) oder None."""
    m = re.search(r'(?:^|:\s)(\d)\. (Klasse|Schulstufe):', text)
    if m:
        return [int(m.group(1))], m.group(2).lower(), text[m.end():].strip()
    m = re.search(r'(?:^|:\s)Grundstufe (I{1,2}):', text)
    if m:
        return ([1, 2] if m.group(1) == 'I' else [3, 4]), 'schulstufe', text[m.end():].strip()
    m = re.match(r'^(Vorschulstufe,\s*)?(\d)\. bis (\d)\. Schulstufe(?: bzw\. \d\. bis \d\. Lernjahr)?\s*', text)
    if m:
        return ([0] if m.group(1) else []) + list(range(int(m.group(2)), int(m.group(3)) + 1)), 'schulstufe', text[m.end():].strip()
    return None


def fachname(t):
    t = clean(t)
    m = re.match(r'^(?:LEHRPLANZUSATZ )?DEUTSCH ALS ZWEITSPRACHE FÜR (.*)$', t, re.I)
    if m:
        z = m.group(1).lower().replace('ausser', 'außer').replace('schülerinnen und schüler', 'Schülerinnen und Schüler')
        return 'Deutsch als Zweitsprache (Lehrplanzusatz für ' + z.replace('deutschförderkurs', 'Deutschförderkurs') + ')'
    t = re.sub(r'^\(ERSTE\)\s*', '', t)
    t = re.sub(r'\s*\((\d)\. UND (\d)\. SCHULSTUFE\)$', '', t)
    t = titel_fach(t)
    t = re.sub(r'/(\w)', lambda m: '/' + m.group(1).upper(), t)
    t = t.replace('Deutsch in der Deutschförderklasse', 'Deutsch in der Deutschförderklasse')
    return t


def bereich(L, a, b):
    """Fachlehrpläne: ab dem Teil, dessen Untertitel LEHRPL… bzw. FACHLEHRPL… lautet, einschließlich eines folgenden
    Teils UNTERRICHTSGEGENSTÄNDE DER DEUTSCHFÖRDERKLASSEN, bis zum nächsten Teil oder zu ergänzenden Ausführungen."""
    s, dfk = None, None
    for i in range(a, b):
        k, t = neu.heading(L[i])
        t = clean(t or '')
        k2, t2 = neu.heading(L[i + 1]) if i + 1 < b else (None, None)
        t2 = clean(t2 or '')
        if s is None and k == 'UeberschrG1' and re.match(r'^[A-ZÄÖÜ]+TER TEIL', t) and re.match(r'^LEHRPLÄNE DER EINZELNEN', t2):
            s = i + 2
            continue
        if s is None and k == 'UeberschrG2' and re.match(r'^FACHLEHRPL', t):
            s = i + 1
            continue
        if s and k == 'UeberschrG1' and re.match(r'^[A-ZÄÖÜ]+TER TEIL', t):
            if re.match(r'^UNTERRICHTSGEGENSTÄNDE DER DEUTSCHFÖRDERKLASSEN', t2):
                dfk = i
                continue
            return s, i, dfk
        if s and k == 'UeberschrG2' and re.match(r'^ERGÄNZENDE AUSFÜHRUNGEN', t):
            return s, i, dfk
    return s, b, dfk


def saetze(text):
    return [x.strip() for x in re.split(r'(?<=[a-zäöüß\)])\.\s+(?=[A-ZÄÖÜ])', text) if len(x.strip()) > 15]


def _fachliste(L, s, e, dfk, anl, standard, start_kat):
    """Gegenstände zwischen s und e: Name, Startzeile, Kategorie, Stufenspanne und Standardstufen je Überschrift."""
    kat = start_kat or ('Verbindliche Übung' if re.search(r'^Anlage [4-7]', anl) else 'Pflichtgegenstand')
    std = standard
    faecher = []
    for i in range(s, e):
        k, t = neu.heading(L[i])
        if k == 'ErlUeberschrL' and re.match(r'^LEHRPLANZUSATZ ', t or ''):
            k, t = 'UeberschrG1', re.sub(r'\s+(Bildungs- und Lehraufgabe|Didaktische Grundsätze)\b.*$', '', t)
        if k not in ('UeberschrG1', 'UeberschrG1-', 'UeberschrG1-AfterG2', 'UeberschrG2', 'ErlUeberschrZ'):
            continue
        x = clean(t)
        for rx, st_ in STUFENKOPF:
            if rx.search(x):
                std = standard if st_ == 'standard' else st_
        if k == 'ErlUeberschrZ':
            hit = [n for rx, n in KATEG if rx.match(x)]
            if hit and hit[0]:
                kat = hit[0]
            continue
        if dfk and i > dfk and k == 'UeberschrG2':
            kat = 'Deutschförderklasse'
            continue
        hit = [n for rx, n in KATEG if rx.match(x)]
        if hit:
            if hit[0]:
                kat = hit[0]
            continue
        if re.match(r'^[A-ZÄÖÜ]+TER TEIL$', x) or UEBERSPRINGEN.match(x):
            continue
        if x.startswith('('):
            if faecher and spanne(x):
                faecher[-1]['spanne'] = spanne(x)
            continue
        if k == 'UeberschrG2' and not faecher:
            continue
        if k == 'UeberschrG2':
            continue
        faecher.append(dict(name=fachname(x), start=i, kat='Lehrplanzusatz' if x.upper().startswith('LEHRPLANZUSATZ') else kat,
                            spanne=spanne(x), kopf=spanne(x), std=std))
    return faecher


def _fach_lesen(L, f, ende):
    """Zeilen eines Gegenstands nach (Stufen, Art) ordnen. Liefert (Eimer, Stufenspanne, Klartextzeilen, hat Überschrift)."""
    buckets, akt, stufen, art = {}, False, None, None
    f_spanne = f['spanne']
    klartext = []
    hat_ueberschrift = False
    for i in range(f['start'] + 1, ende):
        k, t = neu.heading(L[i])
        if L[i].strip().startswith('|') or L[i].startswith('## Beachte') or L[i].startswith(' zum gestaffelten'):
            continue
        text = clean(t if k else L[i])
        if k and k.startswith('Ueberschr'):
            hit = [n for rx, n in KATEG if rx.match(text)]
            if hit or UEBERSPRINGEN.match(text) or re.match(r'^[A-ZÄÖÜ]+TER TEIL$', text):
                break
        if k:
            hat_ueberschrift = True
            sp = spanne(text)
            if sp and f_spanne is None:
                f_spanne = sp
            if AKTIV.search(text):
                akt = True
                stufen, art = (sp or f_spanne or f['std'])
                text = re.sub(r'^.*?(Kompetenzbeschreibungen|Angestrebte Kompetenzen|Kompetenzbereiche|Lehrstoff|Lernbereiche)[^:]*:\s*', '', text)
            elif PASSIV.match(text):
                akt = False
                continue
        elif text:
            klartext.append(text)
        if not akt:
            continue
        m = marker(text)
        if m:
            stufen, art, text = m
            if not text:
                continue
        if not text or stufen is None:
            continue
        zeile = ('H' if k else ('A' if ist_aufzaehlung(L[i]) else 'P'), text)
        buckets.setdefault((tuple(stufen), art), []).append(zeile)
    return buckets, f_spanne, klartext, hat_ueberschrift


def _verweis_uebernehmen(out, erledigt, f, klartext, behalten, anl):
    """Gegenstand, der nur auf einen Pflichtgegenstand verweist: dessen bereits erfasste Einträge übernehmen."""
    basis = erledigt.get(re.sub(r' \(.*$', '', f['name']))
    if basis and behalten and not behalten(f['kat']):
        return
    if basis:
        for e0 in basis:
            if f['kopf'] and not set(e0.get('schulstufen') or [e0['schulstufe']]) <= set(f['kopf'][0]):
                continue
            x = dict(e0)
            x['kategorie'] = f['kat']
            x['hinweis'] = ('Der Lehrplan verweist auf den Pflichtgegenstand (Themen aus dem verwiesenen Abschnitt): „%s“ %s' % (
                kuerzen(klartext[0], 200), e0.get('hinweis') or '')).strip()
            out.append(x)
        return
    B.LOG.append('%s: %s nur Verweis „%s“' % (anl, f['name'], kuerzen(klartext[0], 120)))


def _eintraege(buckets, f, anl, gnr, extra, klassen_offset, schulart, hinweis_zusatz, vorgegeben):
    """Ein Eintrag je Stufengruppe des Gegenstands (einzelne Stufe oder gemeinsame Stufen ohne Aufteilung)."""
    neu_e = []
    for (st, art), zeilen in buckets.items():
        th = vorgegeben if zeilen is None else neu.themen_aus(zeilen, max_plain=150)
        if not th:
            B.LOG.append('%s: %s %s ohne Themen' % (anl, f['name'], st))
            continue
        x = dict(extra)
        x['kategorie'] = f['kat']
        hw = []
        name = f['name']
        if hinweis_zusatz:
            hw.append(hinweis_zusatz)
        if len(st) == 1:
            sst = st[0] + (klassen_offset if art == 'klasse' else 0)
            kl = st[0] if art == 'klasse' else (st[0] - 4 if klassen_offset and st[0] > 4 else st[0])
            neu_e.append(B.eintrag(schulart, sst, kl, name, th, anl, gnr, extra=x, hinweis=' '.join(hw) or None))
        else:
            sstufen = [s_ + (klassen_offset if art == 'klasse' else 0) for s_ in st]
            x['schulstufen'] = sstufen
            gs = {(1, 2): 'Grundstufe I', (3, 4): 'Grundstufe II'}.get(tuple(st))
            benennung = ', '.join('Vorschulstufe' if s_ == 0 else '%d.' % s_ for s_ in sstufen)
            hw.insert(0, 'Kompetenzen für %s%s Schulstufe gemeinsam, ohne Aufteilung auf einzelne Schulstufen.' % (
                (gs + ': ') if gs else '', benennung))
            neu_e.append(B.eintrag(schulart, None, None, name, th, anl, gnr, extra=x, hinweis=' '.join(hw)))
    return neu_e


def lp23(L, a, b, anl, extra, klassen_offset, standard, schulart, gnr, behalten=None, start_kat=None):
    """Fachlehrpläne eines Lehrplans im Aufbau 2023 (Kompetenzbeschreibungen) zwischen a und b.
    behalten: Funktion kategorie -> bool; nur diese Gegenstände ausgeben."""
    s, e, dfk = bereich(L, a, b)
    out = []
    if s is None:
        B.LOG.append('%s: kein Fachlehrplan-Teil gefunden' % anl)
        return out
    faecher = _fachliste(L, s, e, dfk, anl, standard, start_kat)
    erledigt = {}
    for j, f in enumerate(faecher):
        ende = faecher[j + 1]['start'] if j + 1 < len(faecher) else e
        buckets, f_spanne, klartext, hat_ueberschrift = _fach_lesen(L, f, ende)
        hinweis_zusatz = ''
        vorgegeben = None
        if not buckets and not hat_ueberschrift and klartext:
            if VERWEIS.match(klartext[0]):
                _verweis_uebernehmen(out, erledigt, f, klartext, behalten, anl)
                continue
            vorgegeben = [kuerzen(x) for p in klartext for x in saetze(p)]
            buckets[(tuple((f_spanne or f['std'])[0]), (f_spanne or f['std'])[1])] = None
            hinweis_zusatz = 'Der Lehrplan beschreibt diesen Gegenstand nur in einem kurzen Absatz; die Themen sind dessen Sätze.'
        if not buckets:
            B.LOG.append('%s: %s ohne Kompetenzbeschreibungen (Zeilen %d-%d)' % (anl, f['name'], f['start'], ende))
            continue
        if behalten and not behalten(f['kat']):
            erledigt.setdefault(f['name'], [])
        neu_e = _eintraege(buckets, f, anl, gnr, extra, klassen_offset, schulart, hinweis_zusatz, vorgegeben)
        erledigt.setdefault(f['name'], []).extend(neu_e)
        if f['kopf'] and f['kopf'][1] == 'schulstufe':
            # Kopf nennt die Stufen des Gegenstands (z. B. Lebende Fremdsprache 3. und 4. Schulstufe); Abschnitte für
            # andere Stufen gehören zu dem Gegenstand, der darauf verweist (verbindliche Übung 1. und 2. Schulstufe).
            neu_e = [x for x in neu_e if set(x.get('schulstufen') or [x['schulstufe']]) <= set(f['kopf'][0])]
        if behalten and not behalten(f['kat']):
            continue
        out += neu_e
    return out
