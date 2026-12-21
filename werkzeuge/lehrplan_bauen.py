#!/usr/bin/env python3
"""Baut aus den Lehrplandaten (docs/lehrplaene/daten/, nur gelesen) die kompakten Lehrplan-Dateien für den Server (Entscheidung fragen).

Aufruf (macht werkzeuge/paket.py beim Bauen):
  python3 -I werkzeuge/lehrplan_bauen.py <zielordner>

Schreibt je Schule der Klassenwahl (KLASSENWAHL in lib/regeln/) mit Lehrplandaten eine Datei lehrplan_<schule>.json in den
Zielordner (im Paket: intern/). Der Server liest daraus den Auszug für klaeren (lehrplan_auszug() in lib/regeln/).

Welche Daten zu welcher Schule der Klassenwahl gehören, steht in QUELLEN: je Schule alle Fachrichtungen, Lehrberufe und
Lehranstalten (Entscheidung klassenwahl-und-lehrplan). Fächer ohne Klasse (Rahmenlehrplan der Berufsschule) stehen unter „alle“ und gelten in
jeder Klasse. Schulautonome Ausbildungsschwerpunkte bleiben weg.

Je Fach: Name, Themen (ohne [Formelbild], Leerraum zusammengefasst) und Suchwörter (Wörter des Namens und die kurzen
Alltagswörter aus ALLTAGSWOERTER), mit denen der Server das zur Idee passende Fach findet.
"""
import json, pathlib, re, sys

sys.dont_write_bytecode = True
wurzel = pathlib.Path(__file__).resolve().parent.parent
daten = wurzel / "docs" / "lehrplaene" / "daten"

# Schule der Klassenwahl -> (Liste von (Datei, Feld der Fachrichtung), Lehrplan im Genitiv für die Herkunft über den Knöpfen).
# Fachrichtungen, Lehrberufe und Lehranstalten kennt die Klassenwahl nicht (Entscheidung klassenwahl-und-lehrplan): Die gemeinsamen Fächer sind in
# allen gleich, die Fachfächer findet der Server am Thema. Darum kommen alle Fachrichtungen einer Schule in ihre Datei.
QUELLEN = {
    "Volksschule": ([("volksschule.json", None)], "der Volksschule"),
    "Mittelschule": ([("mittelschule.json", None)], "der Mittelschule"),
    "Poly": ([("polytechnische_schule.json", None)], "der Polytechnischen Schule"),
    "Berufsschule": ([("berufsschule.json", "lehrberuf")], "der Berufsschule"),
    "Fachschule": ([("fachschule.json", "fachschule")], "der Fachschule"),
    "AHS": ([("ahs.json", None)], "der AHS"),
    "HLW": ([("hlw.json", "fachrichtung"), ("humanberufliche_hoehere_lehranstalten.json", "lehranstalt")], "der HLW"),
    "HAK": ([("hak.json", "fachrichtung")], "der HAK"),
    "HTL": ([("htl.json", "fachrichtung")], "der HTL"),
    "BAfEP": ([("bafep.json", None)], "der BAfEP"),
    "Land- und Forstwirtschaft": ([("land_und_forstwirtschaft.json", "fachrichtung")], "der land- und forstwirtschaftlichen Schule"),
}
# Fachrichtungen, deren Fächer für alle gelten (Grundform, Basislehrplan, gemeinsame Unterrichtsgegenstände)
GEMEINSAM = ("alle Fachrichtungen (gemeinsame Unterrichtsgegenstände)", "Handelsakademie (Basislehrplan)",
             "Höhere Lehranstalt für wirtschaftliche Berufe (Grundform)")

# Angaben für die ganze Schulart, die nicht in den Themen stehen: Der Lehrplan der Mittelschule führt Deutsch, Mathematik und die
# erste lebende Fremdsprache in den Leistungsniveaus „Standard“ und „Standard AHS“ (die Erzeugung der Daten überspringt diese
# Abschnitte, docs/lehrplaene/werkzeuge/neu.py, IGNOR_ABSCHNITT). Gewählter Entwurf der Fragestrecke.
ALLGEMEIN = {
    "Mittelschule": [{"name": "Leistungsniveau", "werte": ["Standard", "Standard AHS"],
                      "zu": "Deutsch, Mathematik, Lebende Fremdsprache", "klassen": [2, 3, 4]}],
}

# Kurze Wörter, mit denen Jugendliche ein Fach nennen, je Teil des Fachnamens (klein, ohne Umlautpunkte wie zuordnung_norm()).
ALLTAGSWOERTER = {
    "mathematik": ["mathe", "mathematik", "rechnen"],
    "deutsch": ["deutsch", "lesen", "aufsatz", "grammatik", "rechtschreibung", "diktat"],
    "englisch": ["englisch", "english"],
    "fremdsprache": ["englisch", "english", "franzosisch", "franz", "italienisch", "spanisch", "russisch", "vokabel", "vokabeln"],
    "geografie": ["geo", "geografie", "geographie", "erdkunde"],
    "geographie": ["geo", "geografie", "geographie", "erdkunde"],
    "biologie": ["bio", "biologie"],
    "geschichte": ["geschichte", "gschichte"],
    "sport": ["sport", "turnen"],
    "grundbildung": ["computer", "digi"],
    "informatik": ["informatik", "computer", "programmieren"],
    "kunst": ["zeichnen", "malen", "kunst"],
    "technik": ["werken"],
    "musik": ["musik", "singen", "lied", "instrument"],
    "sachunterricht": ["sachunterricht"],
    "unternehmensrechnung": ["rechnungswesen", "rewe", "buchhaltung", "bilanz"],
    "rechnungswesen": ["rechnungswesen", "rewe", "buchhaltung", "bilanz"],
    "betriebswirtschaft": ["bwl", "betriebswirtschaft"],
}
FUELLWOERTER = {"und", "der", "die", "das", "mit", "fur", "bei", "als", "von", "erste", "zweite", "lebende", "angewandte",
                "angewandtes", "bildung", "bildungs", "einschliesslich", "schulen", "schule", "klasse", "oberstufe", "unterstufe",
                "cluster", "grundlagen", "ubungen"}


def norm(t: str) -> str:
    return t.lower().replace("ß", "ss").replace("ä", "a").replace("ö", "o").replace("ü", "u")


def themen_saeubern(themen: list) -> list:
    aus = []
    for t in themen:
        t = re.sub(r"\s*\[Formelbild\]\s*", " ", str(t))
        t = re.sub(r"\(\s*(?:zB|z\. B\.)?\s*,?\s*\)", "", t)
        t = re.sub(r"\s+", " ", t).strip(" ,;")
        if t and t not in aus:
            aus.append(t)
    return aus


def suchwoerter(fach: str) -> list:
    w = [x for x in re.findall(r"[a-zß]+", norm(fach)) if len(x) >= 4 and x not in FUELLWOERTER]
    for teil in list(w):
        for schluessel, liste in ALLTAGSWOERTER.items():
            if schluessel in teil:
                w += liste
    return sorted(set(w))


def datei_name(schule: str) -> str:
    """Dateiname wie lehrplan_datei() in lib/regeln/: klein, alles außer Buchstaben wird „_“."""
    return "lehrplan_" + re.sub(r"[^a-z]+", "_", norm(schule)).strip("_") + ".json"


def schule_bauen(schule: str) -> dict:
    """Je Klasse die Fächer; „alle“: Fächer ohne Klasse (Rahmenlehrplan der Berufsschule, Teile der BAfEP), gelten in jeder Klasse.
    Ein Fach gleichen Namens aus mehreren Fachrichtungen ist ein Fach mit allen Themen."""
    dateien, genitiv = QUELLEN[schule]
    klassen: dict = {}
    for datei, feld in dateien:
        for e in json.loads((daten / datei).read_text(encoding="utf-8")):
            if str(e.get("kategorie") or "").startswith("Ausbildungsschwerpunkt"):
                continue  # schulautonom, je Schule anders
            nr = "0" if schule == "Poly" else (str(int(e["klasse"])) if e.get("klasse") is not None else "alle")
            liste = klassen.setdefault(nr, [])
            name = re.sub(r"\s+", " ", e["fach"]).strip()
            zusatz = e.get("cluster")
            if zusatz and any(f["fach"] == name for f in liste):
                name = f"{name} ({zusatz})"
            richtung = e.get(feld) if feld else None
            alt = next((f for f in liste if f["fach"] == name), None)
            themen = themen_saeubern(e["themen"])
            if not alt:
                alt = {"fach": name, "woerter": suchwoerter(name), "themen": [], "_r": set()}
                liste.append(alt)
            alt["themen"] += [t for t in themen if t not in alt["themen"]]
            alt["_r"].add(None if not richtung or richtung in GEMEINSAM else richtung)
    # gemeinsam: aus dem Lehrplan ohne Fachrichtungen oder den gemeinsamen Fächern; hat die Schule keine solchen (Fachschule,
    # Berufsschule), ein Fach aus mindestens zwei Fachrichtungen. Sonst steht die Fachrichtung dabei.
    alle = [f for liste in klassen.values() for f in liste]
    mit_gemeinsam = any(None in f["_r"] for f in alle)
    for f in alle:
        r = f.pop("_r")
        if None in r or not mit_gemeinsam and len(r) >= 2:
            continue
        f["richtung"] = next(iter(r)) if len(r) == 1 else "mehrere Fachrichtungen"
    return {"schule": schule, "lehrplan": genitiv,
            "quelle": "Lehrpläne 2026/27 aus dem RIS (docs/lehrplaene/, Prüfbericht PRUEFUNG.md)",
            "allgemein": ALLGEMEIN.get(schule, []), "klassen": klassen}


def main() -> None:
    if len(sys.argv) != 2:
        sys.exit("Aufruf: python3 -I werkzeuge/lehrplan_bauen.py <zielordner>")
    ziel = pathlib.Path(sys.argv[1])
    ziel.mkdir(parents=True, exist_ok=True)
    for schule in QUELLEN:
        inhalt = schule_bauen(schule)
        if not inhalt["klassen"]:
            sys.exit(f"Keine Lehrplandaten für {schule}")
        (ziel / datei_name(schule)).write_text(
            json.dumps(inhalt, ensure_ascii=False, separators=(",", ":")), encoding="utf-8")


if __name__ == "__main__":
    main()
