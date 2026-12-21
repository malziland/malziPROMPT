#!/usr/bin/env python3
"""Gegenprobe der Riegel (pruefen.py): In einem kleinen Wegwerf-Repository muss jeder Verstoß rot und jeder Grenzwert grün sein.

Aufruf: python3 -I werkzeuge/riegel/selbsttest.py
"""
import json
import pathlib
import subprocess
import sys
import tempfile

sys.path.insert(0, str(pathlib.Path(__file__).resolve().parent))
import pruefen  # noqa: E402

LEER = {"zeilen": {}, "funktionen": {}, "muster": {}, "tot": {}}
PHP = "<?php\n"
LADEN = PHP + "const L = [\n    'regeln/a.php',\n];\n"


def php(zeilen, name="f"):
    return PHP + f"function {name}()\n{{\n" + "    $x = 1;\n" * (zeilen - 3) + f"}}\n{name}();\n"


def js(zeilen):
    return "const f = () => {\n" + "  g();\n" * (zeilen - 2) + "};\n"


def py(zeilen):
    return "def f():\n" + "    x = 1\n" * (zeilen - 1)


# Name, Dateien, Ausnahmeliste, erwarteter Anfang der einzigen Meldung (None: grün)
FAELLE = [
    ("300 Zeilen sind erlaubt", {"web/a.css": "a{}\n" * 300}, {}, None),
    ("301 Zeilen sind zu viel", {"web/a.css": "a{}\n" * 301}, {}, "Dateilänge: web/a.css hat 301, steht nicht"),
    ("letzte Zeile ohne Zeilenende zählt", {"web/a.css": "a{}\n" * 300 + "a{}"}, {}, "Dateilänge: web/a.css hat 301"),
    ("Dokumente zählen nicht", {"docs/a.html": "x\n" * 400, "prototyp/a.html": "x\n" * 400, "web/a.css": "a{}\n"}, {}, None),
    ("Fallsammlungen sind Daten", {"web/a.css": "a{}\n", "tests/faelle/a.php": PHP + "// x\n" * 400}, {}, None),
    ("Lehrplan-Skripte zählen", {"docs/lehrplaene/werkzeuge/a.py": "x = 1\n" * 301}, {}, "Dateilänge: docs/lehrplaene"),
    ("PHP-Funktion mit 50 Zeilen", {"tests/a.php": php(50)}, {}, None),
    ("PHP-Funktion mit 51 Zeilen", {"tests/a.php": php(51)}, {}, "Funktionslänge: f hat 51"),
    ("Klammer als Textstück zählt nicht", {"tests/a.php": php(51).replace("    $x = 1;\n", '    $y = "{$x}}";\n', 1)}, {}, "Funktionslänge: f hat 51"),
    ("JavaScript-Funktion mit 50 Zeilen", {"web/a.js": js(50)}, {}, None),
    ("JavaScript-Funktion mit 51 Zeilen", {"web/a.js": js(51)}, {}, "Funktionslänge: web/a.js::f hat 51"),
    ("Skript in einer Seite", {"web/a.html": "<p>{{A}}</p>\n<script>\nlet a = {{A}};\n" + js(51) + "</script>\n"}, {}, "Funktionslänge: web/a.html::f hat 51"),
    ("Programmteil der Startseite mit Platzhalter", {"web/seite/a.js": "let a = {{A}};\n" + js(51)}, {}, "Funktionslänge: web/seite/a.js::f hat 51"),
    ("Seite, die Programmteile einbindet", {"web/a.html": "<script>\n{{SEITE a.js}}\n</script>\n"}, {}, None),
    ("Datei der Startseite fehlt in der Landkarte", {"web/seite/neu.css": "a{}\n"}, {}, "Landkarte: web/seite/neu.css"),
    ("Python-Funktion mit 50 Zeilen", {"werkzeuge/a.py": py(50)}, {}, None),
    ("Python-Funktion mit 51 Zeilen", {"werkzeuge/a.py": py(51)}, {}, "Funktionslänge: werkzeuge/a.py::f hat 51"),
    ("Ausnahme trägt den heutigen Wert", {"web/a.css": "a{}\n" * 310}, {"zeilen": {"web/a.css": 310}}, None),
    ("Ausnahme wächst", {"web/a.css": "a{}\n" * 311}, {"zeilen": {"web/a.css": 310}}, "Dateilänge: web/a.css hat 311, erlaubt sind noch 310"),
    ("Ausnahme nicht nachgezogen", {"web/a.css": "a{}\n" * 305}, {"zeilen": {"web/a.css": 310}}, "Dateilänge: web/a.css ist besser"),
    ("tote Funktion", {"web/a.php": PHP + "function nie() {}\n"}, {}, "Tote Funktion: nie hat 1"),
    ("Funktion nur im Test benutzt", {"web/a.php": PHP + "function da() {}\n", "tests/a.php": PHP + "da();\n"}, {}, None),
    ("Funktion nur als Name übergeben", {"web/a.php": PHP + "function da() {}\narray_map('da', []);\n"}, {}, None),
    ("direktes Suchmuster", {"web/a.php": PHP + "preg_match('/a/', 'a');\n"}, {}, "Suchmuster: web/a.php hat 1"),
    ("Suchmuster in der Hülle", {"web/a.php": PHP + "function muster_match() { return preg_match('/a/', 'a'); }\nmuster_match(); preg_quote('a');\n"}, {}, None),
    ("Landkarte kennt die Datei", {"lib/da.php": PHP}, {}, None),
    ("Datei fehlt in der Landkarte", {"lib/neu.php": PHP}, {}, "Landkarte: lib/neu.php"),
    ("Regeldatei in der Ladeliste", {"lib/laden.php": LADEN, "lib/regeln/a.php": PHP}, {}, None),
    ("Regeldatei fehlt in der Ladeliste", {"lib/laden.php": PHP, "lib/regeln/a.php": PHP}, {}, "Ladeliste: lib/regeln/a.php steht 0-mal"),
    ("Serverdatei fehlt in der Ladeliste", {"lib/laden.php": PHP, "lib/server/b.php": PHP}, {}, "Ladeliste: lib/server/b.php steht 0-mal"),
    ("Regeldatei steht zweimal", {"lib/laden.php": LADEN + LADEN[5:], "lib/regeln/a.php": PHP}, {}, "Ladeliste: lib/regeln/a.php steht 2-mal"),
    ("Ladeliste nennt eine Datei, die es nicht gibt", {"lib/laden.php": LADEN}, {}, "Ladeliste: lib/regeln/a.php steht 1-mal"),
]


def schreiben(wurzel, inhalt, liste):
    for datei, text in {**inhalt, "docs/ARCHITECTURE.md": "web/seite/a.js lib/da.php lib/laden.php lib/regeln/a.php lib/server/b.php\n", pruefen.LISTE: json.dumps(LEER | liste)}.items():
        (wurzel / datei).parent.mkdir(parents=True, exist_ok=True)
        (wurzel / datei).write_text(text, encoding="utf-8")


def git(wurzel, *a):
    subprocess.run(["git", "-c", "user.name=t", "-c", "user.email=t@example.org", "-c", "core.hooksPath=/dev/null", *a],
                   cwd=wurzel, check=True, capture_output=True)


def fall(inhalt, liste):
    with tempfile.TemporaryDirectory() as o:
        wurzel = pathlib.Path(o)
        git(wurzel, "init", "-q")
        git(wurzel, "commit", "-q", "--allow-empty", "-m", "leer")
        schreiben(wurzel, inhalt, liste)
        return pruefen.pruefen(wurzel)[0]


def spaetere_ausnahme():
    """Wer die Liste nach dem ersten Commit vergrößert, macht es trotz passendem Eintrag rot; Nachziehen kürzt sie."""
    with tempfile.TemporaryDirectory() as o:
        wurzel = pathlib.Path(o)
        git(wurzel, "init", "-q")
        git(wurzel, "commit", "-q", "--allow-empty", "-m", "leer")
        schreiben(wurzel, {"web/a.css": "a{}\n" * 310}, {"zeilen": {"web/a.css": 310}})
        git(wurzel, "add", "-A")
        git(wurzel, "commit", "-qm", "Anfang")
        schreiben(wurzel, {"web/a.css": "a{}\n" * 320}, {"zeilen": {"web/a.css": 320}})
        git(wurzel, "commit", "-qam", "Liste vergrößert")
        rot = pruefen.pruefen(wurzel)[0]
        schreiben(wurzel, {"web/a.css": "a{}\n" * 302}, {"zeilen": {"web/a.css": 310}})
        gruen = pruefen.pruefen(wurzel, nachziehen=True)[0]
        wert = json.loads((wurzel / pruefen.LISTE).read_text())["zeilen"]
        return len(rot) == 1 and "größer als am Anfang" in rot[0] and gruen == [] and wert == {"web/a.css": 302}


def main():
    fehler = 0
    for name, inhalt, liste, soll in FAELLE:
        m = fall(inhalt, liste)
        if (m == []) if soll is None else (len(m) == 1 and m[0].startswith(soll)):
            continue
        fehler += 1
        print(f"  FEHLER {name}: erwartet {soll}, bekommen {m}")
    if not spaetere_ausnahme():
        fehler += 1
        print("  FEHLER spätere Vergrößerung der Ausnahmeliste")
    print(f"RIEGEL-GEGENPROBE: {len(FAELLE) + 1 - fehler} von {len(FAELLE) + 1} bestanden")
    return 1 if fehler else 0


if __name__ == "__main__":
    sys.exit(main())
