"""Prüft die Lehrplan-Daten gegen die heute geltende Fassung im RIS (Letztfassungs-Nachweis).

Aufruf (aus docs/lehrplaene/):
    python3 -I werkzeuge/ris_pruefen.py                      # prüfen, Bericht nach stdout
    python3 -I werkzeuge/ris_pruefen.py --quelle-setzen      # zusätzlich quelle.bgbl/fassung aus dem RIS-Kopf setzen
    Optionen: --stichtag JJJJ-MM-TT (Standard: heute), --daten DIR, --cache DIR (nur zum Entwickeln),
              --protokoll DATEI (Einzelbefunde, Standard protokoll/ris_pruefung.txt)

Ablauf:
1. Je Verordnung (Gesetzesnummer) über die offene RIS-Schnittstelle (data.bka.gv.at, OGD v2.6, Bundesrecht
   konsolidiert) alle Dokumente in der am Stichtag geltenden Fassung und alle Fassungen überhaupt abfragen.
2. Jeden Eintrag einer RIS-Anlage zuordnen (Regeln in ris_anlage()) und das Dokument dieser Anlage laden
   (dasselbe Dokument, das die NormDokument-Seite des RIS zeigt). Kopf lesen: Kurztitel, Kundmachungsorgan
   („zuletzt geändert durch“), Inkrafttretens- und Außerkrafttretensdatum. Kopf und Schnittstelle müssen
   übereinstimmen; die Zuordnung gilt nur, wenn der Text mit der erwarteten Anlagenbezeichnung beginnt.
3. Später in Kraft tretende Fassungen derselben Anlage melden (mit Hinweis, ob noch im Schuljahr).
4. quelle.bgbl und quelle.fassung mit dem Kopf vergleichen (Sollwerte aus soll_quelle()).
5. Jedes Thema im Text der Anlage suchen (Vergleichsverfahren in norm() und varianten()).
6. Für Einträge aus PDF-Anlagen und aus der Stammfassung: Die Fassungskette der Anlage im RIS muss genau
   den Novellen entsprechen, die in NACHWEIS als geprüft eingetragen sind. Kommt eine neue Novelle dazu,
   gilt die Anlage als „nicht belegt“, bis die Novelle gelesen und hier eingetragen ist.
Rückgabewert 0 nur, wenn alle Anlagen „Letztfassung belegt“ sind.
"""
import argparse, datetime, json, os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
# Die Bausteine liegen in eigenen Dateien; die Namen bleiben über ris_pruefen erreichbar (themen_bereinigen.py nutzt sie).
from ris_abruf import Abruf, datum, meta  # noqa: F401
from ris_abgleich import anlage_abgleichen, bericht
from ris_konstanten import (DOK, EINZEL_ANLAGE, GELTEND, GESETZE, HIER, NACHWEIS, OGD, PDF_GESETZ, RELIGION,  # noqa: F401
                            RELIGION_ANLAGE_OHNE_NUMMER, STATISCH, UA)
from ris_laden import Lauf, anlage_laden, gruppen_bilden
from ris_text import (STRICH, ZEICHEN, Text, gefunden, kopf_lesen, norm, text_html, text_pdf, thema_kern, varianten,  # noqa: F401
                      zusammengezogen)
from ris_zuordnung import gesetz_von, quellart, ris_anlage, soll_quelle  # noqa: F401


# ----------------------------------------------------------------------------------------------- Hauptteil
def _argumente():
    ap = argparse.ArgumentParser()
    ap.add_argument('--daten', default=os.path.join(HIER, '..', 'daten'))
    ap.add_argument('--stichtag', default=datetime.date.today().isoformat())
    ap.add_argument('--cache')
    ap.add_argument('--quelle-setzen', action='store_true')
    ap.add_argument('--protokoll', default=os.path.join(HIER, '..', 'protokoll', 'ris_pruefung.txt'))
    return ap.parse_args()


def _daten_schreiben(verzeichnis, dateien, daten):
    for f in dateien:
        with open(os.path.join(verzeichnis, f), 'w', encoding='utf-8') as h:
            json.dump(daten[f], h, ensure_ascii=False, indent=1)
            h.write('\n')


def main():
    a = _argumente()
    if a.cache:
        os.makedirs(a.cache, exist_ok=True)
    ab = Abruf(a.cache)
    st = a.stichtag
    j = int(st[:4]) if st[5:] >= '09-01' else int(st[:4]) - 1
    schuljahr_ende = '%d-08-31' % (j + 1)
    start = datetime.datetime.now()

    dateien = sorted(f for f in os.listdir(a.daten) if f.endswith('.json'))
    daten = {f: json.load(open(os.path.join(a.daten, f), encoding='utf-8')) for f in dateien}
    gruppen, bez = gruppen_bilden(daten, dateien)

    heute, alle = {}, {}
    for gnr in sorted({g for g, _ in gruppen}):
        heute[gnr] = ab.ogd(gnr, st)
        alle[gnr] = ab.ogd(gnr)

    lz = Lauf(ab, st, schuljahr_ende, daten, a.quelle_setzen)
    lz.prot.extend(['RIS-Prüfung, Stichtag %s, Schuljahr bis %s, Start %s' % (st, schuljahr_ende, start.strftime('%Y-%m-%d %H:%M:%S')), ''])
    for (gnr, anl), eintr in gruppen.items():
        anlage_laden(lz, gnr, anl, eintr, heute[gnr], alle[gnr], bez[(gnr, anl)])
    # Themenabgleich, nachdem alle Anlagen geladen sind
    for o in lz.offen:
        anlage_abgleichen(lz, o)

    if a.quelle_setzen:
        _daten_schreiben(a.daten, dateien, daten)
    belegt = bericht(lz, start)
    os.makedirs(os.path.dirname(a.protokoll), exist_ok=True)
    open(a.protokoll, 'w', encoding='utf-8').write('\n'.join(lz.prot) + '\n')
    return 0 if belegt == len(lz.zeilen) else 1


if __name__ == '__main__':
    sys.exit(main())
