#!/usr/bin/env python3
"""Baut eine Seite von malziPROMPT aus ihrer Vorlage.

Setzt die Dateien aus web/seite/ in die Zeilen {{SEITE <datei>}} der Vorlage ein, die Schrift (assets/fonts, SIL Open Font License) und die Icons (assets/icons, Lucide, ISC-Lizenz)
in die Platzhalter {{F300}}, {{F400}}, {{F700}} und {{I_…}} ein, die Angaben des Betreibers und des Hosters in {{BETREIBER_…}} und {{HOSTER_…}} (Impressum, Datenschutz)
und schreibt eine Content-Security-Policy mit dem Hash jedes eingebetteten Skripts in die Seite.

Betreiberdaten: aus <betreiber.json> (Schlüssel wie die Platzhalter, Werte als Text, HTML-sicher eingesetzt); ohne Angabe die
erfundenen Werte aus werkzeuge/betreiber.beispiel.json. Mit „streng“ (Upload-Paket für den Livegang) verweigert der Bau eine fehlende
Datei, einen fehlenden Schlüssel und jeden Wert, der noch der Beispielwert ist.

Aufruf: python3 -I werkzeuge/seiten_bauen.py <vorlage.html> <ziel.html> [<version> [<betreiber.json> [streng]]]
Braucht nichts außer Python 3.9+ und den Dateien im Repository.
"""
import base64, hashlib, html as html_text, json, pathlib, re, sys

sys.dont_write_bytecode = True
wurzel = pathlib.Path(__file__).resolve().parent.parent
assets = wurzel / "assets"
quelle, ziel = pathlib.Path(sys.argv[1]), pathlib.Path(sys.argv[2])
version = sys.argv[3] if len(sys.argv) > 3 else "lokal"
BEISPIEL = wurzel / "werkzeuge" / "betreiber.beispiel.json"


def betreiber(vorlage: str, datei: str, streng: bool) -> dict:
    """Werte für die Platzhalter {{BETREIBER_…}} und {{HOSTER_…}} der Vorlage, HTML-sicher; bricht mit klarer Meldung ab, wenn etwas fehlt."""
    namen = sorted(set(re.findall(r"\{\{((?:BETREIBER|HOSTER)_[A-Z_]+)\}\}", vorlage)))
    if not namen:
        return {}
    beispiel = json.loads(BEISPIEL.read_text(encoding="utf-8"))
    pfad = pathlib.Path(datei) if datei else BEISPIEL
    if not pfad.is_file():
        sys.exit(f"Betreiberdaten fehlen: {pfad}. Für den Livegang die Datei mit diesen Schlüsseln anlegen "
                 f"(Vorlage werkzeuge/betreiber.beispiel.json): {', '.join(namen)}")
    werte = json.loads(pfad.read_text(encoding="utf-8"))
    fehlt = [n for n in namen if not str(werte.get(n, "")).strip()]
    if fehlt:
        sys.exit(f"Betreiberdaten unvollständig in {pfad.name}: {', '.join(fehlt)}")
    noch_beispiel = [n for n in namen if werte[n] == beispiel.get(n)]
    if streng and noch_beispiel:
        sys.exit(f"Betreiberdaten sind noch Beispielwerte ({', '.join(noch_beispiel)}). Kein Paket für den Livegang.")
    return {n: html_text.escape(str(werte[n]), quote=True) for n in namen}



def zusammensetzen(vorlage: str) -> str:
    """Setzt jede Datei aus web/seite/ an ihre Zeile {{SEITE <datei>}}; die Reihenfolge steht nur in der Vorlage."""
    ordner = wurzel / "web" / "seite"
    zeile = re.compile(r"^\{\{SEITE (.+)\}\}\n", re.M)
    genannt = zeile.findall(vorlage)
    if not genannt:  # Impressum und Datenschutz stehen ganz in ihrer Vorlage
        return vorlage
    vorhanden = sorted(p.relative_to(ordner).as_posix() for p in ordner.rglob("*") if p.is_file() and not p.name.startswith("."))
    if sorted(genannt) != vorhanden:
        sys.exit(f"{quelle.name}: jede Datei in web/seite/ gehört genau einmal in die Vorlage: {sorted({*genannt} ^ {*vorhanden}) or 'doppelt genannt'}")
    return zeile.sub(lambda m: (ordner / m.group(1)).read_text(encoding="utf-8"), vorlage)


html = zusammensetzen(quelle.read_text(encoding="utf-8"))
ersatz_betreiber = betreiber(html, sys.argv[4] if len(sys.argv) > 4 else "", sys.argv[5:6] == ["streng"])


def schrift(gewicht: int) -> str:
    return base64.b64encode((assets / "fonts" / f"poppins-latin-{gewicht}-normal.woff2").read_bytes()).decode()


def icon(name: str) -> str:
    svg = (assets / "icons" / f"{name}.svg").read_text(encoding="utf-8")
    innen = re.search(r"<svg[^>]*>(.*)</svg>", svg, re.S).group(1).strip()
    return '<svg class="i" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + innen + "</svg>"


ersatz = {
    "F300": schrift(300), "F400": schrift(400), "F700": schrift(700),
    "I_ARROW": icon("arrow-right"), "I_CHECK": icon("check"), "I_COPY": icon("copy"),
    "I_INFO": icon("info"), "I_PENCIL": icon("pencil"), "I_RESET": icon("rotate-ccw"),
    "I_BACK": icon("arrow-left"), "I_MEHR": icon("square-check-big"),
    "VERSION": version, **ersatz_betreiber,
}
# Muster für eigene Eingaben: stehen nur in lib/regeln/, die Seite bekommt sie als JavaScript-Zeichenkette.
schema = "\n".join(d.read_text(encoding="utf-8") for d in sorted((wurzel / "lib" / "regeln").rglob("*.php")))


def php_text(roh: str) -> str:
    return roh.replace("\\\\", "\\").replace("\\'", "'")


for name in ("MUSTER_EGAL", "MUSTER_FERTIG", "MUSTER_NICHTS", "MUSTER_FOTO", "MUSTER_SALAT", "MUSTER_BIND", "MUSTER_MENGE", "MUSTER_DEUTEN",
             "DEUTEN_ALLTAG", "SATZ_GEGENFRAGE", "SATZ_RAUSGENOMMEN", "KLASSE_FRAGE", "KLASSE_BETONT", "KLASSE_WARUM",
             "SATZ_WARTEN_ECKDATEN", "SATZ_WARTEN", "SATZ_WEISS_NICHT", "MUSTER_OHNE_STOFF", "MUSTER_LERNSTOFF", "ANFRAGE3_ECKDATEN", "ANFRAGE3_OFFEN", "ANFRAGE3_HILFE",
             "ZAEHLER_SATZ_FEST", "ZAEHLER_SATZ_ZAHL"):
    m = re.search(r"const " + name + r" = '((?:[^'\\]|\\.)*)';", schema)
    if not m:
        sys.exit(f"{name} fehlt in lib/regeln/")
    ersatz[name] = json.dumps(php_text(m.group(1)))
# Deutung freier Eingaben (Entscheidung ablauf): Zeitgrenze der Seite und Erklärung je Baustein bei einer Gegenfrage
m = re.search(r"const DEUTEN_ZEIT_S = (\d+);", schema)
if not m:
    sys.exit("DEUTEN_ZEIT_S fehlt in lib/regeln/")
ersatz["DEUTEN_ZEIT_MS"] = str(int(m.group(1)) * 1000)
# Wartegrenze der Seite für KI-Anfragen: Frist des Servers je Aufruf (ki_frist_s in der Vorlage der Einstellungen) plus Luft
# (SEITE_LUFT_S in lib/ki/frage.php). Danach bricht die Seite ab und bietet „Nochmal versuchen“ an.
m = re.search(r"'ki_frist_s' => (\d+),", (wurzel / "web" / "intern" / "einstellungen.vorlage.php").read_text(encoding="utf-8"))
luft = re.search(r"const SEITE_LUFT_S = (\d+);", (wurzel / "lib" / "ki" / "frage.php").read_text(encoding="utf-8"))
if not m or not luft:
    sys.exit("ki_frist_s (web/intern/einstellungen.vorlage.php) oder SEITE_LUFT_S (lib/ki/frage.php) fehlt")
ersatz["KI_WARTEN_S"] = str(int(m.group(1)) + int(luft.group(1)))
ersatz["KI_WARTEN_MS"] = str((int(m.group(1)) + int(luft.group(1))) * 1000)
# Wartegrenze für den Aufruf, der den fertigen Prompt schreibt: eigene Frist ki_frist_schluss_s plus dieselbe Luft (Entscheidung ki-anbieter)
m = re.search(r"'ki_frist_schluss_s' => (\d+),", (wurzel / "web" / "intern" / "einstellungen.vorlage.php").read_text(encoding="utf-8"))
if not m:
    sys.exit("ki_frist_schluss_s (web/intern/einstellungen.vorlage.php) fehlt")
ersatz["KI_WARTEN_SCHLUSS_MS"] = str((int(m.group(1)) + int(luft.group(1))) * 1000)
# Eckdaten-Seite (Entscheidungen eckdaten-und-form, ablauf): Länge des eigenen Texts
m = re.search(r"const ECKDATEN_EIGEN_MAX = (\d+);", schema)
if not m:
    sys.exit("ECKDATEN_EIGEN_MAX fehlt in lib/regeln/")
ersatz["ECKDATEN_EIGEN_MAX"] = m.group(1)
# Längen: Schreibfeld (DEUTEN_MAX_EINGABE), kurze Felder und Teile einer Deutung (DEUTEN_MAX_TEXT), ein Feld im Bau (BAU_FELD_MAX), eine Nachricht an die KI (MAX_EINGABE_ZEICHEN in lib/server/anfrage.php)
for name, quelle, text in (("FELD_MAX", "DEUTEN_MAX_EINGABE", schema), ("DEUTEN_TEXT_MAX", "DEUTEN_MAX_TEXT", schema),
                           ("VORSCHLAEGE_ANZAHL", "VORSCHLAEGE_ANZAHL", schema), ("BAU_FELD_MAX", "BAU_FELD_MAX", schema),
                           ("NACHRICHT_MAX", "MAX_EINGABE_ZEICHEN", (wurzel / "lib" / "server" / "anfrage.php").read_text(encoding="utf-8"))):
    m = re.search(r"const " + quelle + r" = (\d+);", text)
    if not m:
        sys.exit(quelle + " fehlt")
    ersatz[name] = m.group(1)
# Höchstzahl der Inhalte-Vorschläge (zweiter Wert von INHALTE_ANZAHL)
m = re.search(r"const INHALTE_ANZAHL = \[\d+, (\d+)\];", schema)
if not m:
    sys.exit("INHALTE_ANZAHL fehlt in lib/regeln/")
ersatz["INHALTE_MAX"] = m.group(1)
erklaerung = {k.lower(): php_text(v) for k, v in re.findall(r"const ERKLAERUNG_([A-Z_]+) = '((?:[^'\\]|\\.)*)';", schema)}
if len(erklaerung) < 6:
    sys.exit("ERKLAERUNG_… in lib/regeln/ unvollständig")
ersatz["ERKLAERUNG"] = json.dumps(erklaerung)
# Eckdaten (Entscheidungen eckdaten-und-form, fragen): erlaubte Bezüge je Art wie ECKDATEN_ARTEN in lib/regeln/, der erste gilt ohne gültigen Wunsch
# (eckdaten_bezug()). Die Seite rechnet damit wie umfang_entfaellt(), ob die Wahl beim Umfang entfällt.
m = re.search(r"const ECKDATEN_ARTEN = \[(.*?)\n\];", schema, re.S)
bezuege = {art: re.findall(r"'([a-z]+)'", liste) for art, liste in re.findall(r"\n    '([a-z_]+)' => \['bezug' => \[([^\]]*)\]", m.group(1))} if m else {}
if len(bezuege) < 2 or not all(bezuege.values()):
    sys.exit("ECKDATEN_ARTEN fehlt in lib/regeln/")
ersatz["ECKDATEN_BEZUEGE"] = json.dumps(bezuege)
# Klassenwahl (Entscheidung klassenwahl-und-lehrplan): Schulen in Knopf-Reihenfolge als [Knopf, angebotene Klassen, Schulform im gewählten Wert]. Angeboten werden
# wie in klassen_der_schule() (lib/regeln/) alle Klassen der Schule; eine Schule ohne Klassen (Poly) hat [].
# Die Schulstufe rechnet der Server; tests/server/13_klassenwahl.php vergleicht die Liste mit klassen_der_schule().
m = re.search(r"const KLASSENWAHL = \[(.*?)\n\];", schema, re.S)
schulen = re.findall(r"'([^']+)' => \[(\d+), '([^']+)', \d+\]", m.group(1)) if m else []
if len(schulen) < 2:
    sys.exit("KLASSENWAHL fehlt in lib/regeln/")
angebot = [[knopf, list(range(1, int(anzahl) + 1)), form] for knopf, anzahl, form in schulen]
ersatz["KLASSENWAHL"] = json.dumps(angebot, ensure_ascii=False)
# Ausgabe (Entscheidung eckdaten-und-form): Knöpfe in Reihenfolge als [Schlüssel, Knopf]; den Satz dazu setzt nur der Server (ausgabe_einsetzen()).
m = re.search(r"const AUSGABE = \[(.*?)\n\];", schema, re.S)
ausgabe = re.findall(r"\n    '([a-z]+)' => \['((?:[^'\\]|\\.)*)', ", m.group(1)) if m else []
f = re.search(r"const AUSGABE_FRAGE = '((?:[^'\\]|\\.)*)';", schema)
if len(ausgabe) < 2 or not f:
    sys.exit("AUSGABE oder AUSGABE_FRAGE fehlt in lib/regeln/")
ersatz["AUSGABE"] = json.dumps([[k, php_text(t)] for k, t in ausgabe], ensure_ascii=False)
ersatz["AUSGABE_FRAGE"] = json.dumps(php_text(f.group(1)), ensure_ascii=False)
for k, v in ersatz.items():
    html = html.replace("{{" + k + "}}", v)
rest = re.findall(r"\{\{(?:SEITE [^}]*|[A-Z_0-9]+)\}\}", html)
if rest:
    sys.exit(f"Nicht ersetzt in {quelle.name}: {rest}")

# Content-Security-Policy: nur die eigenen, eingebetteten Skripte dürfen laufen (Hash), nur api.php wird gefragt.
# frame-ancestors geht nicht per meta, das setzt web/.htaccess.
hashes = []
for attribute, inhalt in re.findall(r"<script([^>]*)>(.*?)</script>", html, re.S):
    if "application/ld+json" in attribute:
        continue  # Daten, kein Skript
    hashes.append("'sha256-" + base64.b64encode(hashlib.sha256(inhalt.encode("utf-8")).digest()).decode() + "'")
csp = ("default-src 'none'; script-src " + (" ".join(hashes) if hashes else "'none'")
       + "; style-src 'unsafe-inline'; img-src 'self' data:; font-src data:; connect-src 'self';"
       + " manifest-src 'self'; base-uri 'none'; form-action 'none'")
meta = f'<meta http-equiv="Content-Security-Policy" content="{csp}">'
if '<meta charset="utf-8">' not in html:
    sys.exit(f"{quelle.name}: <meta charset=\"utf-8\"> fehlt, CSP kann nicht gesetzt werden")
html = html.replace('<meta charset="utf-8">', '<meta charset="utf-8">\n' + meta, 1)

ziel.write_text(html, encoding="utf-8")
print(f"{ziel.name}: {len(html.encode()) // 1024} KB, {len(hashes)} Skript(e) in der CSP")
