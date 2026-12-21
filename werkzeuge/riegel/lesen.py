"""Liest die Code-Dateien des Repositorys für die Riegel (pruefen.py): welche zählen, wie lang sie und ihre Funktionen sind."""
import ast
import json
import pathlib
import subprocess
import warnings

ENDUNGEN = {".php", ".js", ".mjs", ".cjs", ".css", ".py", ".sh", ".html"}
HIER = pathlib.Path(__file__).resolve().parent


def zaehlt(datei):
    """Geltungsbereich laut Entscheidung aufbau, Punkt 1. Unter docs/ zählen nur die Lehrplan-Skripte;
    tests/faelle/ sind Daten, an deren Prüfsumme gespeicherte Messläufe hängen (tests/faelle/README.md)."""
    if pathlib.PurePosixPath(datei).suffix not in ENDUNGEN or datei.startswith(("prototyp/", "dist/", "tests/faelle/")):
        return False
    return not datei.startswith("docs/") or datei.startswith("docs/lehrplaene/werkzeuge/")


def dateien(wurzel):
    """Alle Code-Dateien, auch neue, die noch nicht vorgemerkt sind; ohne ignorierte und gelöschte."""
    r = subprocess.run(["git", "ls-files", "-z", "--cached", "--others", "--exclude-standard"], cwd=wurzel, capture_output=True, check=True)
    alle = sorted({d for d in r.stdout.decode().split("\0") if d and zaehlt(d) and (wurzel / d).is_file()})
    if not alle:
        raise SystemExit("FEHLER Riegel: keine Code-Datei gefunden, die Messung selbst ist kaputt")
    return alle


def zeilen(pfad):
    """Anzahl der Zeilen; eine letzte Zeile ohne Zeilenende zählt mit."""
    return len(pfad.read_bytes().splitlines())


def _fremd(befehl, wurzel, auswahl):
    if not auswahl:
        return {}
    r = subprocess.run([*befehl, *auswahl], cwd=wurzel, capture_output=True, text=True)
    if r.returncode != 0:
        raise SystemExit(f"FEHLER Riegel: {befehl[0]} kann eine Datei nicht lesen\n{r.stderr[-800:]}")
    return json.loads(r.stdout)


def _python(pfad):
    with warnings.catch_warnings():  # Warnungen zum gelesenen Skript gehören nicht in die Ausgabe des Riegels
        warnings.simplefilter("ignore")
        baum = ast.parse(pfad.read_text(encoding="utf-8"))
    arten = (ast.FunctionDef, ast.AsyncFunctionDef)
    return [[k.name, k.lineno, k.end_lineno - k.lineno + 1] for k in ast.walk(baum) if isinstance(k, arten)]


def zerlegen(wurzel, alle):
    """Je Datei {'funktionen': [[Name, Zeile, Länge]], bei PHP dazu 'benutzt' und 'muster'}."""
    nach = lambda *e: [d for d in alle if d.endswith(e)]
    aus = _fremd(["php", str(HIER / "funktionen.php")], wurzel, nach(".php"))
    aus |= _fremd(["node", "--no-warnings", "--expose-internals", str(HIER / "funktionen.cjs")], wurzel, nach(".js", ".mjs", ".cjs", ".html"))
    return aus | {d: {"funktionen": _python(wurzel / d)} for d in nach(".py")}
