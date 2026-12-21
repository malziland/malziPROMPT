#!/usr/bin/env python3
"""Baut den Ordner zum Hochladen von malziPROMPT.

Aufruf:
  python3 -I werkzeuge/paket.py            Testpaket bauen, alle Tests laufen lassen, nur bei Grün das Upload-Paket
                                           dist/malziprompt/ bauen (mit noindex, für eine Probe am Server)
  python3 -I werkzeuge/paket.py --live     wie oben, ohne noindex; verlangt einen sauberen Arbeitsbaum
  python3 -I werkzeuge/paket.py --probe    Testpaket und dazu das Upload-Paket als dist/malziprompt-probe/ (ohne Schlüssel), nur zum Prüfen
  python3 -I werkzeuge/paket.py --test     nur das Testpaket dist/malziprompt-test/ (Schein-KI, für tests/ und CI)

Quellen (je genau eine):
  web/*-vorlage.html               Seiten (Schrift, Icons und CSP setzt werkzeuge/seiten_bauen.py ein)
  web/seite/                       Gestaltung und Programm der Startseite, beim Bauen in die Seite eingesetzt, nie einzeln ausgeliefert
  web/api.php                      Server-Datei
  web/intern/                      Einstellungs-Vorlage und Zugriffssperre
  lib/                             Server-Code mit Ladelisten (laden.php), im Paket unter intern/: Regelbuch (regeln/), KI-Anbindung (ki/),
                                   Ablauf des Servers (server/); die Schein-KI (ki/schein_*.php) nur im Testpaket
  prompts/*.txt                    Anleitungen der KI: system-prompt.txt (Vorschläge), zuordnen.txt, deuten.txt; nur diese kommen ins Paket
  docs/lehrplaene/daten/*.json     Lehrpläne; werkzeuge/lehrplan_bauen.py macht daraus intern/lehrplan_<schule>.json (Entscheidung klassenwahl-und-lehrplan)
  geheim/*.vorlage.php             Vorlagen für die Schlüssel
  privat/betreiber.json            Angaben des Betreibers für Impressum und Datenschutz (nicht im Repository; Schlüssel wie in
                                   werkzeuge/betreiber.beispiel.json). Test- und Probe-Paket nehmen die erfundenen Beispielwerte, das
                                   Upload-Paket die Datei, falls da (sonst Beispielwerte mit Hinweis); --live verweigert ohne sie.
  VERSION                          Versionsnummer

Schlüssel und eigene Einstellungen (intern/schluessel*.php, intern/einstellungen.php) übernimmt das Werkzeug aus
einem früheren Bau desselben Ordners, damit sie beim Neubauen nicht verloren gehen; ins Repository kommen sie nie.
Zähler und Siegel-Geheimnis (intern/daten/) kommen nie ins Upload-Paket.
"""
import hashlib, json, os, pathlib, re, shutil, subprocess, sys
from datetime import datetime

sys.dont_write_bytecode = True
wurzel = pathlib.Path(__file__).resolve().parent.parent
argumente = sys.argv[1:]
unbekannt = [a for a in argumente if a not in ("--test", "--live", "--probe")]
if unbekannt:
    sys.exit(f"Unbekannt: {unbekannt}. Erlaubt: --test, --probe oder --live (siehe Kopf dieser Datei).")
nur_test = "--test" in argumente
live = "--live" in argumente


def git(*befehl: str) -> str:
    try:
        return subprocess.run(["git", *befehl], cwd=wurzel, capture_output=True, text=True, check=True).stdout.strip()
    except (OSError, subprocess.CalledProcessError):
        return ""


version = (wurzel / "VERSION").read_text(encoding="utf-8").strip()
commit = git("rev-parse", "--short", "HEAD") or "ohne-git"
geaendert = bool(git("status", "--porcelain"))
kennung = f"{version}+{commit}" + (".geaendert" if geaendert else "")


# Alles, woraus ein Paket entsteht: diese Ordner ganz und diese Dateien. Das Testpaket trägt ihre Prüfsummen (intern/quellen.json);
# tests/lauf_alle.php rechnet sie am Quellstand nach und läuft nicht gegen ein älteres Paket (auch nach einer Änderung nur an einer
# Seite, an der Schrift oder an diesem Werkzeug). Die Schlüssel in geheim/ gehören nicht dazu, nur ihre Vorlagen.
QUELLORDNER = ("web", "lib", "prompts", "assets")
# die Lehrpläne, die lehrplan_bauen.py ins Paket nimmt (dort die einzige Liste)
LEHRPLANDATEN = re.findall(r'\("([a-z_]+\.json)", ', (wurzel / "werkzeuge/lehrplan_bauen.py").read_text(encoding="utf-8"))
QUELLDATEIEN = ("VERSION", "werkzeuge/paket.py", "werkzeuge/seiten_bauen.py", "werkzeuge/lehrplan_bauen.py", "werkzeuge/betreiber.beispiel.json",
                "geheim/schluessel.vorlage.php", "geheim/schluessel_mistral.vorlage.php",
                *(f"docs/lehrplaene/daten/{n}" for n in LEHRPLANDATEN))


def quellen() -> dict:
    dateien = [p for o in QUELLORDNER for p in (wurzel / o).rglob("*") if p.is_file() and p.name != ".DS_Store"]
    dateien += [wurzel / d for d in QUELLDATEIEN]
    return {"ordner": list(QUELLORDNER), "dateien": list(QUELLDATEIEN),
            "sha256": {p.relative_to(wurzel).as_posix(): hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(dateien)}}


def server_code(intern: pathlib.Path, test: bool) -> None:
    """Regelbuch, KI-Anbindung und Server aus lib/; die Schein-KI nur im Testpaket."""
    weg = [".DS_Store"] if test else [".DS_Store", "schein_*.php"]
    for ordner in ("regeln", "ki", "server"):
        shutil.copytree(wurzel / "lib" / ordner, intern / ordner, ignore=shutil.ignore_patterns(*weg))


def ordner_neu(ziel: pathlib.Path, test: bool) -> tuple:
    """Legt den Zielordner neu an. Schlüssel und eigene Einstellungen stehen danach wieder darin.

    Gibt die behaltenen Dateien und (nur im Testpaket) das Siegel-Geheimnis zurück."""
    intern = ziel / "intern"
    # Schlüssel und eigene Einstellungen eines früheren Baus sichern, bevor der Ordner neu entsteht.
    behalten = {}
    for name in ("schluessel.php", "schluessel_mistral.php", "einstellungen.php"):
        p = intern / name
        if p.exists():
            behalten[name] = p.read_bytes()
    daten = intern / "daten"
    daten_kopie = None
    # Ein neues Testpaket startet mit leerem Tageszähler (sonst bleibt ein voller Deckel aus früheren Läufen bis Mitternacht stehen
    # und der Browser-Rauchtest wird rot ohne Fehler); nur das Siegel-Geheimnis bleibt, damit offene Gespräche gültig bleiben.
    # Nie im Upload-Paket.
    if test and daten.exists():
        daten_kopie = {p.name: p.read_bytes() for p in daten.iterdir() if p.is_file() and p.name == "geheimnis.php"}
    if ziel.exists():
        if ziel.parent != wurzel / "dist":  # erst prüfen, dann löschen
            sys.exit(f"Ziel liegt nicht in dist/: {ziel}. Nichts geändert.")
        shutil.rmtree(ziel)
    intern.mkdir(parents=True)
    for name, inhalt in behalten.items():  # sofort zurückschreiben, damit ein späterer Abbruch nichts verliert
        (intern / name).write_bytes(inhalt)
    return behalten, daten_kopie


BETREIBER = wurzel / "privat" / "betreiber.json"


def betreiber_angabe(echt: bool) -> list:
    """Argumente für seiten_bauen.py: im Upload-Paket die echten Betreiberdaten (beim Livegang streng), sonst die Beispielwerte."""
    if live and echt:
        return [str(BETREIBER), "streng"]
    return [str(BETREIBER)] if echt and BETREIBER.is_file() else []


def dateien_einsetzen(ziel: pathlib.Path, test: bool, echt: bool = False) -> None:
    """Seiten, Server-Code, Anleitungen und Lehrpläne."""
    intern = ziel / "intern"
    for seite in ("index", "impressum", "datenschutz"):
        lauf = subprocess.run([sys.executable, "-I", str(wurzel / "werkzeuge" / "seiten_bauen.py"), str(wurzel / "web" / f"{seite}-vorlage.html"),
                               str(ziel / f"{seite}.html"), kennung, *betreiber_angabe(echt and not test)])
        if lauf.returncode:
            sys.exit(f"Seite {seite} nicht gebaut, Paket unvollständig: {ziel}")
    shutil.copy(wurzel / "web" / "api.php", ziel / "api.php")
    for name in ("manifest.webmanifest", "robots.txt", "sitemap.xml", "llms.txt", ".htaccess"):
        shutil.copy(wurzel / "web" / name, ziel / name)
    for ordner in ("icons", "dokumente", ".well-known"):
        shutil.copytree(wurzel / "web" / ordner, ziel / ordner)
    (ziel / "version.txt").write_text(
        f"malziPROMPT {kennung}\ngebaut {datetime.now().astimezone().isoformat(timespec='seconds')}\n", encoding="utf-8")
    for quelle in ("web/intern/.htaccess", "web/intern/einstellungen.vorlage.php", "lib/laden.php",
                   "prompts/system-prompt.txt", "prompts/zuordnen.txt", "prompts/deuten.txt",
                   "geheim/schluessel.vorlage.php",
                   "geheim/schluessel_mistral.vorlage.php"):
        shutil.copy(wurzel / quelle, intern / pathlib.Path(quelle).name)
    server_code(intern, test)
    # Lehrpläne für den Auszug an Anfrage 2 (Entscheidung klassenwahl-und-lehrplan): je Schule der Klassenwahl eine kompakte Datei in intern/
    subprocess.run([sys.executable, "-I", str(wurzel / "werkzeuge" / "lehrplan_bauen.py"), str(intern)], check=True)


def live_schalten(ziel: pathlib.Path) -> None:
    """Nimmt die noindex-Zeile aus der Startseite."""
    seite = (ziel / "index.html").read_text(encoding="utf-8")
    zeile = '<meta name="robots" content="noindex"><!-- fällt beim Livegang weg (paket.py, Schalter live) -->\n'
    if zeile not in seite:
        sys.exit("noindex-Zeile nicht gefunden, Paket nicht live geschaltet.")
    (ziel / "index.html").write_text(seite.replace(zeile, ""), encoding="utf-8")


def bauen(ziel: pathlib.Path, test: bool, echt: bool = False) -> None:
    intern = ziel / "intern"
    behalten, daten_kopie = ordner_neu(ziel, test)
    dateien_einsetzen(ziel, test, echt)
    if test:
        (intern / "quellen.json").write_text(json.dumps(quellen(), ensure_ascii=False, indent=1), encoding="utf-8")
        if "einstellungen.php" not in behalten:
            vorlage = (intern / "einstellungen.vorlage.php").read_text(encoding="utf-8")
            (intern / "einstellungen.php").write_text(
                vorlage.replace("'schein_ki' => false", "'schein_ki' => true"), encoding="utf-8")
    if daten_kopie:
        (intern / "daten").mkdir()
        for name, inhalt in daten_kopie.items():
            (intern / "daten" / name).write_bytes(inhalt)
    for name in ("schluessel.php", "schluessel_mistral.php"):  # nur der Besitzer darf den Schlüssel lesen
        if (intern / name).exists():
            os.chmod(intern / name, 0o600)

    if live:
        live_schalten(ziel)


testpaket = wurzel / "dist" / "malziprompt-test"
bauen(testpaket, test=True)
print(f"Testpaket fertig: {testpaket} ({kennung})")
if nur_test:
    sys.exit(0)


def paket_pruefen(ordner: pathlib.Path) -> None:
    """Riegel: ein Upload-Paket, dem etwas fehlt oder das etwas zu viel hat, ist kein fertiges Paket (werkzeuge/paket_pruefen.py)."""
    if subprocess.run([sys.executable, "-I", str(wurzel / "werkzeuge/paket_pruefen.py"), str(ordner)]).returncode:
        sys.exit(f"Paket mit Mängeln, nicht hochladen: {ordner}")


if "--probe" in argumente:
    probe = wurzel / "dist" / "malziprompt-probe"
    bauen(probe, test=False)
    paket_pruefen(probe)
    sys.exit(0)

# Riegel: Das Upload-Paket entsteht nur, wenn alle Tests gegen genau diesen Stand grün sind.
if live and not BETREIBER.is_file():
    sys.exit("--live braucht die Betreiberdaten in privat/betreiber.json (Schlüssel wie in werkzeuge/betreiber.beispiel.json).")
if live and geaendert:
    sys.exit("--live nur mit sauberem Arbeitsbaum (erst committen), damit die Kennung im Paket stimmt.")
lauf = subprocess.run(["php", str(wurzel / "tests" / "lauf_alle.php")], cwd=wurzel)
if lauf.returncode != 0:
    sys.exit(f"Tests rot (rc={lauf.returncode}). Kein Upload-Paket gebaut.")

ziel = wurzel / "dist" / "malziprompt"
bauen(ziel, test=False, echt=True)
if not BETREIBER.is_file():
    print("ACHTUNG: privat/betreiber.json fehlt; Impressum und Datenschutz tragen die Beispielwerte. Für den Livegang anlegen.")
paket_pruefen(ziel)
einst = ziel / "intern" / "einstellungen.php"
if einst.exists() and re.search(r"""['"]anbieter['"]\s*=>\s*['"]mistral['"]""", einst.read_text(encoding="utf-8")):
    print("ACHTUNG: intern/einstellungen.php steht auf Mistral. Datenschutzerklärung, Impressum, Startseite "
          "(„Welche KI stellt bei malziPROMPT die Fragen?“) und llms.txt nennen Claude (Entscheidung ki-anbieter).")
print(f"Upload-Paket fertig: {ziel} ({kennung}{', live' if live else ', noindex'})")
for p in sorted(ziel.rglob("*")):
    if p.is_file():
        print(f"  {p.relative_to(ziel)}  {p.stat().st_size // 1024 or 1} KB")
