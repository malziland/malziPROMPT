#!/usr/bin/env python3
"""Riegel gegen wachsenden Code (Entscheidung aufbau), Teil der Prüfkette. Ohne Netz, ohne Kosten.

  Dateilänge       höchstens 300 Zeilen je Code-Datei, jede Zeile zählt
  Funktionslänge   höchstens 50 Zeilen je Funktion (PHP, JavaScript, Python), von der Signatur bis zur letzten Klammer
  Tote Funktionen  jede Funktion des Servers wird irgendwo im Code oder in einem Test benutzt
  Suchmuster       preg_* im Server-Code nur über die Hüllen muster_*()
  Landkarte        jede Datei unter lib/ und web/seite/ steht in docs/ARCHITECTURE.md
  Ladeliste        jede Datei in einem Ordner unter lib/ steht genau einmal in lib/laden.php, und dort steht keine, die es nicht gibt

Was heute noch zu groß ist, steht mit seinem Wert in ausnahmen.json. Die Liste darf nur kleiner werden: Wächst ein Wert, wird es rot;
sinkt einer, verlangt der Riegel, ihn nachzuziehen. Neue oder größere Einträge lehnt er gegen den ersten Stand der Liste in Git ab.

Aufruf: python3 -I werkzeuge/riegel/pruefen.py [--nachziehen]
"""
import json
import pathlib
import re
import subprocess
import sys

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
import lesen  # noqa: E402

ZEILEN_MAX = 300
FUNKTION_MAX = 50
LISTE = "werkzeuge/riegel/ausnahmen.json"
ARTEN = {"zeilen": "Dateilänge", "funktionen": "Funktionslänge", "muster": "Suchmuster", "tot": "Tote Funktion"}


def server_code(datei):
    return datei.endswith(".php") and datei.startswith(("lib/", "web/"))


def lange_funktionen(zerlegt):
    """Schlüssel -> Länge. PHP-Funktionen heißen im ganzen Projekt nur einmal und behalten ihren Schlüssel, wenn sie umziehen."""
    aus = {}
    for datei, d in zerlegt.items():
        for name, _, laenge in sorted(d["funktionen"], key=lambda f: f[1]):
            if laenge <= FUNKTION_MAX:
                continue
            basis = name if name and datei.endswith(".php") else f"{datei}::{name or '(ohne Namen)'}"
            schluessel, nr = basis, 2
            while schluessel in aus:
                schluessel, nr = f"{basis} #{nr}", nr + 1
            aus[schluessel] = laenge
    return aus


def tote_funktionen(zerlegt):
    benutzt = set().union(*(d.get("benutzt", []) for d in zerlegt.values()))
    return {n: 1 for d, z in zerlegt.items() if server_code(d) for n, _, _ in z["funktionen"] if n and n not in benutzt}


def messen(wurzel):
    """Alles, was heute über einer Grenze liegt, im Aufbau der Ausnahmeliste."""
    alle = lesen.dateien(wurzel)
    zerlegt = lesen.zerlegen(wurzel, alle)
    laengen = {d: lesen.zeilen(wurzel / d) for d in alle}
    return {
        "zeilen": {d: n for d, n in laengen.items() if n > ZEILEN_MAX},
        "funktionen": lange_funktionen(zerlegt),
        "muster": {d: len(z["muster"]) for d, z in zerlegt.items() if server_code(d) and z["muster"]},
        "tot": tote_funktionen(zerlegt),
    }, alle


def vergleichen(ist, liste):
    """Meldungen zu allem, was nicht genau der Ausnahmeliste entspricht."""
    aus = []
    for art, titel in ARTEN.items():
        for k in sorted(ist[art].keys() | liste[art].keys()):
            hat, darf = ist[art].get(k, 0), liste[art].get(k, 0)
            if hat > darf:
                aus.append(f"{titel}: {k} hat {hat}" + (f", erlaubt sind noch {darf}" if darf else ", steht nicht in der Ausnahmeliste"))
            elif hat < darf:
                aus.append(f"{titel}: {k} ist besser geworden ({darf} -> {hat}); Liste kürzen: python3 -I werkzeuge/riegel/pruefen.py --nachziehen")
    return aus


def erster_stand(wurzel):
    """Die Ausnahmeliste, wie sie zum ersten Mal committet wurde; None, solange sie es nicht ist."""
    git = lambda *a: subprocess.run(["git", *a], cwd=wurzel, capture_output=True, text=True, check=True).stdout
    staende = git("log", "--diff-filter=A", "--format=%H", "--", LISTE).split()
    return json.loads(git("show", f"{staende[-1]}:{LISTE}")) if staende else None


def gewachsen(liste, anfang):
    """Einträge, die es am Anfang nicht gab oder die größer sind als am Anfang."""
    return [f"{ARTEN[art]}: Ausnahme für {k} ist neu oder größer als am Anfang; die Liste darf nur kleiner werden"
            for art in ARTEN for k, n in liste[art].items() if n > anfang[art].get(k, 0)]


def landkarte(wurzel, alle):
    text = (wurzel / "docs/ARCHITECTURE.md").read_text(encoding="utf-8")
    return [f"Landkarte: {d} steht nicht in docs/ARCHITECTURE.md" for d in alle if d.startswith(("lib/", "web/seite/")) and d not in text]


def ladeliste(wurzel, alle):
    """Jede Datei in einem Ordner unter lib/ genau einmal in einer der Ladelisten."""
    pfad = wurzel / "lib/laden.php"
    steht = re.findall(r"^    '([^'/]+/[^']+)',$", pfad.read_text(encoding="utf-8"), re.M) if pfad.is_file() else []
    da = [d.removeprefix("lib/") for d in alle if d.startswith("lib/") and d.count("/") > 1]
    return [f"Ladeliste: lib/{d} steht {steht.count(d)}-mal in lib/laden.php, vorhanden: {'ja' if d in da else 'nein'}"
            for d in sorted({*da, *steht}) if steht.count(d) != 1 or d not in da]


def kuerzen(ist, liste):
    """Die Liste mit den heutigen, kleineren Werten; nie ein neuer oder größerer."""
    return {art: {k: min(n, ist[art][k]) for k, n in liste[art].items() if k in ist[art]} for art in ARTEN}


def pruefen(wurzel, nachziehen=False):
    pfad = wurzel / LISTE
    ist, alle = messen(wurzel)
    liste = json.loads(pfad.read_text(encoding="utf-8"))
    if nachziehen:
        liste = kuerzen(ist, liste)
        pfad.write_text(json.dumps(liste, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    anfang = erster_stand(wurzel)
    meldungen = vergleichen(ist, liste) + (gewachsen(liste, anfang) if anfang else []) + landkarte(wurzel, alle) + ladeliste(wurzel, alle)
    stand = ", ".join(f"{titel} {len(liste[art])}" for art, titel in ARTEN.items())
    return meldungen, f"RIEGEL: {len(alle)} Dateien, {len(meldungen)} Fehler; Ausnahmen noch offen: {stand}"


if __name__ == "__main__":
    fehler, satz = pruefen(pathlib.Path(__file__).resolve().parents[2], "--nachziehen" in sys.argv[1:])
    for f in fehler:
        print(f"  FEHLER {f}")
    print(satz)
    sys.exit(1 if fehler else 0)
