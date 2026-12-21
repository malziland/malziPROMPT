#!/usr/bin/env python3
"""Riegel gegen eine geschrumpfte Prüfmenge: Ein Lauf, der weniger prüft als verlangt oder ohne Ergebniszeile endet, ist rot.

Die Untergrenzen stehen nur hier, gemessen am veröffentlichten Stand; wer Prüfungen absichtlich streicht, senkt sie im selben Commit.
Im Arbeitsrepository, aus dem dieser Stand gebaut wird (dort liegen Zusatzschritte werkzeuge/pruefkette_*.sh), laufen mehr Prüfungen;
dort gelten die Werte aus ARBEITSREPOSITORY. Aufruf: python3 -I werkzeuge/riegel/sollmenge.py <lauf> "<letzte Zeile>"
"""
import pathlib
import re
import sys

SERVER_OEFFENTLICH = 1262  # gemessen am veröffentlichten Stand
ARBEITSREPOSITORY = {"server": [1085]}
# Lauf: (Muster der Ergebniszeile, Untergrenze je Zahl darin)
SOLL = {
    "server": (r"ERGEBNIS: (\d+) bestanden, 0 fehlgeschlagen", [SERVER_OEFFENTLICH]),
    "code": (r"CODE: (\d+) Konstanten, (\d+) Funktionen, 0 Abweichungen", [290, 500]),
    "pruefen": (r"GOLDEN: (\d+) Fälle in (\d+) Funktionen, 0 Fehler", [15000, 440]),
    "wiedergabe": (r"WIEDERGABE: (\d+) von 20 Fällen gleich", [20]),
    "antworten": (r"SERVER: (\d+) Antworten, 0 Fehler", [55]),
}
if any(pathlib.Path(__file__).resolve().parent.parent.glob("pruefkette_*.sh")):
    SOLL.update({lauf: (SOLL[lauf][0], grenzen) for lauf, grenzen in ARBEITSREPOSITORY.items()})


def mangel(lauf, zeile):
    """Grund, warum die Ergebniszeile nicht reicht, sonst leer."""
    muster, grenzen = SOLL[lauf]
    m = re.fullmatch(muster, zeile.strip())
    if not m:
        return f"{lauf}: keine grüne Ergebniszeile, gelesen: „{zeile.strip()[:120]}“"
    zu_klein = [f"{z} statt mindestens {g}" for z, g in zip(map(int, m.groups()), grenzen) if z < g]
    return f"{lauf}: geschrumpfte Prüfmenge ({', '.join(zu_klein)})" if zu_klein else ""


def selbsttest():
    g = SOLL["server"][1][0]
    proben = [("server", f"ERGEBNIS: {g} bestanden, 0 fehlgeschlagen", True), ("server", f"ERGEBNIS: {g - 1} bestanden, 0 fehlgeschlagen", False),
              ("server", "ERGEBNIS: 2000 bestanden, 1 fehlgeschlagen", False), ("server", "", False),
              ("pruefen", "GOLDEN: 17000 Fälle in 12 Funktionen, 0 Fehler", False), ("wiedergabe", "WIEDERGABE: 1 von 1 Fällen gleich", False)]
    falsch = [p for p in proben if (mangel(p[0], p[1]) == "") != p[2]]
    print(f"SOLLMENGE-GEGENPROBE: {len(proben) - len(falsch)} von {len(proben)} bestanden")
    return not falsch


if __name__ == "__main__":
    if sys.argv[1:] == ["--selbsttest"]:
        sys.exit(0 if selbsttest() else 1)
    grund = mangel(sys.argv[1], sys.argv[2])
    if grund:
        sys.exit("FEHLER " + grund)
