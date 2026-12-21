#!/usr/bin/env python3
"""Riegel gegen Privates im veröffentlichten Stand, Teil der Prüfkette (Schritt 1b) und damit der CI. Ohne Netz, ohne Kosten.

Geprüft wird jede Datei des Stands (versioniert und neu, ohne ignorierte), Textdateien ganz, Binärdateien nur auf private Pfade:
  Entscheidungen      Verweise nur als docs/entscheidungen/<name>.md oder „Entscheidung <name>“, keine Nummern alter Art
  private Pfade       kein Pfad mit dem Benutzernamen eines Rechners
  E-Mail-Adressen     nur die in ADRESSEN
  Name des Inhabers   (aus der Copyright-Zeile in LICENSE) nur in NAME_ERLAUBT
  Freigaben, Zitate   keine Spuren der Zusammenarbeit: wer wann etwas freigab, auswählte oder äußerte (Muster in REGELN)
  Euro-Beträge        nur in EURO_ERLAUBT, mit Grund
  Verweise            jeder Pfad im Text zeigt auf eine Datei oder einen Ordner des Stands; LAUFZEIT entsteht erst beim Lauf
  Betreiberdaten      keine echt aussehende Telefon-, UID-, Firmenbuch- oder GISA-Nummer; echte Werte setzt erst der Paketbau ein
Was nur das Arbeitsrepository betrifft, aus dem der veröffentlichte Stand gebaut wird, steht dort zwischen NUR_PRIVAT-Marken und
fällt beim Bauen weg; der Riegel übergeht es.

Aufruf: python3 -I werkzeuge/riegel/oeffentlich.py [--selbsttest]
"""
import pathlib
import re
import subprocess
import sys
import tempfile

WURZEL = pathlib.Path(__file__).resolve().parent.parent.parent
NUR_PRIVAT = re.compile(r"^<!-- nur privat -->.*?<!-- /nur privat -->\n+| ?(?<!`)<!-- nur privat -->.*?<!-- /nur privat -->(?!`)", re.S | re.M)
# Ein privater Pfad ist einer mit Namen dahinter; gekürzte Angaben („/Users/…/“) verraten nichts.
PRIVATE_PFADE = [rb"/Users/[A-Za-z0-9_]", rb"local-agent-mode-sessions/[0-9a-f]", rb"/private/var/folders/[a-z0-9]", rb"/home/[a-z]",
                 rb"-Users-[A-Za-z0-9]", rb"/private/tmp/[c]laude"]
ADRESSEN = {
    "t@example.org": "Beispieladresse (reservierte Domain) in Selbsttests",
    "info@malziland.at": "Kontaktadresse des Betreibers (LICENSE, SECURITY, CODE_OF_CONDUCT)",
    "privacy@mistral.ai": "öffentliche Datenschutzadresse von Mistral in der Datenschutzerklärung",
}
BEISPIEL_DOMAINS = ("example.org", "example.com", "example.net")  # reservierte Domains (RFC 2606), etwa in betreiber.beispiel.json
NAME_ERLAUBT = {"LICENSE": "Urheber", "TRADEMARK.md": "Markeninhaber", "CITATION.cff": "Zitierangabe",
                "CODE_OF_CONDUCT.md": "Ansprechperson", "README.md": "Lizenzzeile", "README.en.md": "Lizenzzeile"}
EURO_ERLAUBT = {
    "lib/ki/": "Preise der Anbieter und Kostenrechnung je Anfrage",
    "lib/server/": "Kostenbremse (Reservieren, Abrechnen, Tagesgrenze)",
    "web/intern/einstellungen.vorlage.php": "Grenzen der Kostenbremse",
    "tests/": "Prüfungen der Kostenrechnung und Kostenbremse",
    "lib/regeln/": "Beträge als Beispiele für Zahlen mit Einheit in Eingaben (Erkennung, keine Kosten)",
    "docs/": "Erklärung der Kosten für Betreiber (Selbst hosten, Betrieb, KI)",
    "README.md": "Kosten für Betreiber", "README.en.md": "Kosten für Betreiber",
}
VERWEIS_OHNE = {"werkzeuge/riegel/selbsttest.py": "Gegenprobe mit erfundenen Pfaden in einem Wegwerf-Repository",
                "werkzeuge/riegel/oeffentlich.py": "Suchmuster und Proben dieses Riegels"}
LAUFZEIT = ("dist/", "privat/", "geheim/", "tests/ergebnisse/", "werkzeuge/icons-erzeugen.html")  # entsteht beim Bauen, beim Lauf oder liegt nur beim Betreiber
WURZELORDNER = ("docs", "lib", "tests", "web", "werkzeuge", "prompts", "assets", "geheim", "privat", "dist", r"\.github", r"\.githooks")
VERWEIS = re.compile(r"(?<![\w./@-])((?:" + "|".join(WURZELORDNER) + r")/[^\s`'\"()<>\[\]{},;|]*)")
REGELN = {
    "Entscheidung mit Nummer": [r"\bA[D]R[- ]?\d", r"docs/a[d]r\b"],
    "Freigabe oder Zitat": [r"freigegebe[n] (von|durch|am)\b", r"\bFreigab[e] (von|durch|des Betreibers|des Inhabers|am \d)",
                            r"gewähl[t] von\b", r"Auftra[g] des (Betreibers|Inhabers)", r"im Auftra[g] von\b", r"(?<![|(])\bsagt[e]\b",
                            r"bestätig[t] am\b[^\n]{0,60}\bdurch\b", r"wörtlich bestätig[t]", r"„Passe[n] so“"],
    "Betreiberdaten": [r"\bATU ?(?!0{8})\d{8}\b", r"\+43[ /-]?(?!0[ 0]*\b)\d[\d /-]{6,}", r"\bFN ?(?!0+ ?[a-z]\b)\d{3,7} ?[a-z]\b",
                       r"GIS[A][^\n\d]{0,25}(?!0+\b)\d{6,}"],
}
EURO = re.compile(r"(?<![\w.])\d+(?:[.,]\d+)?\s?(?:€|EUR\b|Euro\b)|€\s?\d")
ADRESSE = re.compile(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}")


def dateien(ordner: pathlib.Path) -> list:
    """Dateien des Stands: aus git (versioniert und neu, ohne ignorierte), sonst alles außer .git/."""
    lauf = subprocess.run(["git", "ls-files", "-z", "--cached", "--others", "--exclude-standard"], cwd=ordner, capture_output=True)
    if lauf.returncode == 0:
        return sorted(d for d in lauf.stdout.decode().split("\0") if d and (ordner / d).is_file())
    return sorted(p.relative_to(ordner).as_posix() for p in ordner.rglob("*") if p.is_file() and ".git" not in p.relative_to(ordner).parts)


def inhaber(inhalt: dict) -> list:
    """Teile des Namens aus der Copyright-Zeile in LICENSE („Copyright (c) Jahr Firma (Vorname Nachname)“)."""
    m = re.search(r"Copyright \([cC]\) \d{4}[^\n]*\(([^()\n]+)\)\s*$", inhalt.get("LICENSE", b"").decode("utf-8", "replace"), re.M)
    return [t for t in (m.group(1).split() if m else []) if len(t) >= 4]


def erlaubt(pfad: str, liste: dict) -> bool:
    return any(pfad == e or (e.endswith("/") and pfad.startswith(e)) for e in liste)


def verweis_da(ziel: str, von: str, alle: set, ordner: set) -> bool:
    """Gibt es, worauf der Pfad zeigt? Von der Wurzel aus oder vom Ordner der Datei und seinen Eltern; ein angefangener Name
    („tests/server/42“) zählt, wenn eine Datei so beginnt."""
    ziel = ziel.split("#")[0].rstrip(".:")
    if any(z in ziel for z in ("*", "$", "…", "%", "\\")) or ziel.startswith(LAUFZEIT) or ziel.rstrip("/") + "/" in LAUFZEIT:
        return True
    for basis in [str(p) for p in pathlib.PurePosixPath(von).parents]:
        z = ziel if basis == "." else f"{basis}/{ziel}"
        if z in alle or z.rstrip("/") in ordner or (not z.endswith("/") and any(d.startswith(z) for d in alle)):
            return True
    return False


def textbefunde(pfad: str, text: str, name: list, alle: set, ordner: set) -> list:
    """Befunde einer Textdatei als (Regel, Fundstelle)."""
    text = NUR_PRIVAT.sub("", text)
    funde = [(regel, m.group(0)) for regel, muster in REGELN.items() for mu in muster for m in re.finditer(mu, text, re.I)]
    funde += [("E-Mail-Adresse", a) for a in ADRESSE.findall(text) if a.lower() not in ADRESSEN and a.lower().split("@")[1] not in BEISPIEL_DOMAINS]
    if name and pfad not in NAME_ERLAUBT:
        funde += [("Name des Inhabers", m.group(0)) for m in re.finditer(r"\b(" + "|".join(map(re.escape, name)) + r")\b", text)]
    if not erlaubt(pfad, EURO_ERLAUBT):
        funde += [("Euro-Betrag", m.group(0)) for m in EURO.finditer(text)]
    if pfad not in VERWEIS_OHNE:
        funde += [("Verweis ins Leere", v) for v in VERWEIS.findall(text) if not verweis_da(v, pfad, alle, ordner)]
    return funde


def pruefen(ordner: pathlib.Path, liste=None, inhalt=None) -> list:
    """Alle Befunde als Zeilen „Datei: Regel: Fundstelle“; leer heißt grün."""
    liste = dateien(ordner) if liste is None else liste
    inhalt = inhalt if inhalt is not None else {d: (ordner / d).read_bytes() for d in liste}
    alle = set(liste)
    unter = {str(p) for d in liste for p in pathlib.PurePosixPath(d).parents}
    name, befunde = inhaber(inhalt), []
    for d in liste:
        roh = inhalt[d]
        befunde += [f"{d}: privater Pfad: {m.decode()}" for m in PRIVATE_PFADE if re.search(m, roh)]
        if b"\0" in roh[:8000] or d.endswith((".gz", ".pdf", ".woff2", ".png", ".jpg", ".ico")):
            continue
        befunde += [f"{d}: {regel}: {fund}" for regel, fund in textbefunde(d, roh.decode("utf-8", "replace"), name, alle, unter)]
    if not name:
        befunde.append("LICENSE: Name des Inhabers in der Copyright-Zeile nicht lesbar, die Namensprüfung liefe leer")
    return befunde


PROBEN = {  # je Regel eine eingeschmuggelte Zeile; jede muss rot werden
    "Entscheidung mit Nummer": "// siehe A" + "DR-0001",
    "Entscheidung mit Nummer (Ordner)": "// do" + "cs/a" + "dr/0001-x.md",
    "privater Pfad": "// /Use" + "rs/x/Projekte",
    "E-Mail-Adresse": "// jemand@" + "firma.at",
    "Name des Inhabers": "// Vorname" + " Nachname",
    "Freigabe": "// Entwurf freigegeben" + " von X am 1.1.",
    "Zitat": "// er sag" + "te: passt",
    "Euro-Betrag": "// kostete 3,50" + " €",
    "Verweis ins Leere": "// siehe do" + "cs/qualitaet/bericht.md",
    "Betreiberdaten": "// UID ATU" + "12345678",
}
GRUEN = ("<?php\n// Grundsatz steht in docs/entscheidungen/ablauf.md (Entscheidung ablauf); Kontakt t@example.org\n"
         "// Abschnitt: docs/entscheidungen/ablauf.md#folgen\n")


def probe_repo(ordner: pathlib.Path, zusatz: str = "") -> list:
    (ordner / "docs/entscheidungen").mkdir(parents=True, exist_ok=True)
    (ordner / "docs/entscheidungen/ablauf.md").write_text("# Ablauf\n", encoding="utf-8")
    (ordner / "LICENSE").write_text("Copyright (c) 2026 Firma (Vorname Nachname)\n", encoding="utf-8")
    (ordner / "a.php").write_text(GRUEN + zusatz + "\n", encoding="utf-8")
    return pruefen(ordner, ["LICENSE", "a.php", "docs/entscheidungen/ablauf.md"])


def selbsttest() -> bool:
    with tempfile.TemporaryDirectory() as t:
        gruen = probe_repo(pathlib.Path(t))
        rot = {n: probe_repo(pathlib.Path(t), p) for n, p in PROBEN.items()}
        privat = probe_repo(pathlib.Path(t), "<!-- nur privat -->A" + "DR-0001<!-- /nur privat -->")
    falsch = [f"grün erwartet: {gruen}"] if gruen else []
    falsch += [f"{n}: nicht erkannt" for n, b in rot.items() if not b]
    falsch += [f"nur privat: {privat}"] if privat else []
    print(f"OEFFENTLICH-GEGENPROBE: {len(PROBEN) + 2 - len(falsch)} von {len(PROBEN) + 2} bestanden")
    for f in falsch:
        print("  FEHLER " + f)
    return not falsch


if __name__ == "__main__":
    if sys.argv[1:] == ["--selbsttest"]:
        sys.exit(0 if selbsttest() else 1)
    befunde = pruefen(WURZEL)
    for b in befunde:
        print("  FEHLER " + b)
    print(f"OEFFENTLICH: {len(dateien(WURZEL))} Dateien, {len(befunde)} Befunde")
    sys.exit(1 if befunde else 0)
