"""Land- und forstwirtschaftliche Berufs- und Fachschulen nach LANDESRECHT (Ergänzung 08.12.2026).

Quellen: RIS, Landesrecht konsolidiert (OGD-Schnittstelle v2.6, Applikation LrKons), Fassung vom 08.12.2026.
Je Verordnung werden alle Dokumente (§§ und Anlagen) als HTML geladen, PDF-Anlagen dazu (pdftotext -layout).

  python3 -I werkzeuge/gen_land.py --laden QUELLEN     lädt die Rohtexte nach QUELLEN/land/<Land>_<Gesetzesnummer>/
  python3 -I werkzeuge/gen_land.py QUELLEN AUSGABE     erzeugt AUSGABE/land_und_forstwirtschaft_landesrecht.json

Die Rohtexte liegen nicht im Repository. Geprüft werden die Einträge mit werkzeuge/landesrecht_pruefen.py.
"""
import os, sys, json
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from land_berufsschulen import bgld_bs_eintraege, stmk_bs_eintraege
from land_eintraege import kaernten_verweise, pdf_eintraege, zusammenfuehren
from land_laden import STICHTAG, laden
from land_lehrplaene import LEHRPLAENE, noe_eintraege


NICHT_ERFASST = [
    'NICHT ERFASST Burgenland 10000210, 10000211: Errichtungsverordnungen, kein Lehrplan',
    'NICHT ERFASST Burgenland 10000524: Schulversuch, nur Stundentafel',
    'NICHT ERFASST Kärnten 20000290 Anl. C/1, C/2, D (LGBl 56/2016): Zeugnisformulare; LGBl 71/2026 ändert nur Paragraphen, keine Anlage',
    'NICHT ERFASST Kärnten 20000716: Fischerei-Fachkurs, keine Schule',
    'NICHT ERFASST Niederösterreich 20000802, 20000803, 20001386: Schulversuche, nur Stundentafeln',
    'NICHT ERFASST Oberösterreich Berufsschul-Anlagen A1–A10: nur Bild-PDF LGBl 92/1997 bzw. zur Einsicht aufgelegt, kein Volltext',
    'NICHT ERFASST Steiermark 20000347 Anl. A1a: nur Stundentafel',
    'NICHT ERFASST Tirol Anl. 1/0, 2/0: gemeinsame Bestimmungen ohne Lehrstoff (0 Einträge); Anl. 3/0: Kompetenzmodell ohne Lehrstoff je Gegenstand',
    'NICHT ERFASST Tirol 20000719: Waldaufseher-Lehrgänge, keine Schule',
    'NICHT GEFUNDEN Wien: kein landesrechtlicher Lehrplan; nur 20000369 (Berufsausbildungsordnung) und 20000457 (15a-Vereinbarung)',
]


def erzeugen(quellen, ausgabe, log_pfad):
    protokoll = ['Land- und forstwirtschaftliche Berufs- und Fachschulen nach Landesrecht – Erzeugung %s' % STICHTAG]
    eintraege = []
    for zeile in LEHRPLAENE + noe_eintraege(quellen):
        n0 = len(eintraege)
        eintraege += pdf_eintraege(quellen, zeile, protokoll)
        protokoll.append('ERFASST %s %s %s %s: %d Einträge' % (zeile[0], zeile[1], zeile[2], zeile[4], len(eintraege) - n0))
        print(zeile[0], zeile[4], len(eintraege) - n0, flush=True)
    eintraege = zusammenfuehren(kaernten_verweise(eintraege, protokoll))
    n0 = len(eintraege)
    eintraege += stmk_bs_eintraege(quellen, protokoll)
    protokoll.append('ERFASST Steiermark 20000346 LST40007079 Anl. 1: %d Einträge' % (len(eintraege) - n0))
    protokoll += NICHT_ERFASST
    os.makedirs(ausgabe, exist_ok=True)
    ziel = os.path.join(ausgabe, 'land_und_forstwirtschaft_landesrecht.json')
    with open(ziel, 'w', encoding='utf-8') as f:
        json.dump(eintraege, f, ensure_ascii=False, indent=1)
        f.write('\n')
    with open(log_pfad, 'w', encoding='utf-8') as f:
        f.write('\n'.join(protokoll) + '\n')
    bs = bgld_bs_eintraege(quellen, protokoll)
    protokoll.append('ERFASST Landeslehrplan Berufsschule Burgenland VBl 13/2024 Nr. 68 (Elektrotechnik): %d Einträge, %d Themen'
                     % (len(bs), sum(len(e['themen']) for e in bs)))
    with open(os.path.join(ausgabe, 'berufsschule_landeslehrplaene.json'), 'w', encoding='utf-8') as f:
        json.dump(bs, f, ensure_ascii=False, indent=1)
        f.write('\n')
    with open(log_pfad, 'w', encoding='utf-8') as f:
        f.write('\n'.join(protokoll) + '\n')
    print('geschrieben', ziel, len(eintraege), 'Einträge; Berufsschul-Landeslehrpläne', len(bs), 'Einträge; Protokoll', log_pfad)


if __name__ == '__main__':
    if len(sys.argv) == 3 and sys.argv[1] == '--laden':
        laden(sys.argv[2])
    elif len(sys.argv) == 3:
        log = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'protokoll', 'log_land.txt')
        erzeugen(sys.argv[1], sys.argv[2], log)
    else:
        raise SystemExit(__doc__)
