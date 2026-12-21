#!/usr/bin/env python3
"""Prüft ein gebautes Upload-Paket, bevor es jemand hochlädt: Es fehlt nichts, es ist nichts zu viel, und die Schutzschalter stehen richtig.

Schlüssel, Einstellungen und Zähler eines früheren Baus dürfen im Ordner liegen; sie werden nie gelesen.
Aufruf: python3 -I werkzeuge/paket_pruefen.py <ordner>       prüft
        python3 -I werkzeuge/paket_pruefen.py --selbsttest   macht Kopien von dist/malziprompt-probe kaputt; jede muss auffallen
"""
import base64, hashlib, json, pathlib, re, shutil, subprocess, sys, tempfile

WURZEL = pathlib.Path(__file__).resolve().parent.parent
GEHEIM = re.compile(r"intern/(?:schluessel(?:_mistral)?\.php|einstellungen\.php|daten/.*)")  # nie lesen
SEITEN = ("index.html", "impressum.html", "datenschutz.html")
OBEN = (*SEITEN, "api.php", "manifest.webmanifest", "robots.txt", "sitemap.xml", "llms.txt", ".htaccess", "version.txt")
INTERN = (".htaccess", "einstellungen.vorlage.php", "laden.php", "system-prompt.txt", "zuordnen.txt", "deuten.txt",
          "schluessel.vorlage.php", "schluessel_mistral.vorlage.php")
KOPF = ('Strict-Transport-Security "max-age=', 'X-Frame-Options "DENY"', "frame-ancestors 'none'", 'X-Content-Type-Options "nosniff"')
HOECHSTENS_EUR = 100  # Schutz vor einer Null zu viel, nicht das Limit selbst (das steht in der Vorlage)
SCHALTER = ("ini_set('display_errors', '0')", "ini_set('log_errors', '1')", "ini_set('zend.exception_ignore_args', '1')")


def php_json(code: str, *werte: str):
    lauf = subprocess.run(["php", "-r", code, *werte], capture_output=True, text=True, check=True)
    return json.loads(lauf.stdout)


def soll_dateien() -> set:
    """Alles, was api.php und die Seiten brauchen, aus den Quellen abgeleitet."""
    code = php_json('require $argv[1]; echo json_encode([...LADELISTE, ...SERVERLISTE]);', str(WURZEL / "lib/laden.php"))
    lehrplaene = re.findall(r'\("([a-z_]+)\.json", ', (WURZEL / "werkzeuge/lehrplan_bauen.py").read_text(encoding="utf-8"))
    web = [p.relative_to(WURZEL / "web").as_posix() for o in ("icons", "dokumente", ".well-known") for p in (WURZEL / "web" / o).rglob("*")
           if p.is_file() and p.name != ".DS_Store"]
    return {*OBEN, *web, *(f"intern/{n}" for n in (*INTERN, *code)), *(["intern/lehrplan_*"] if lehrplaene else [])}


def menge(ordner: pathlib.Path) -> list:
    da = {p.relative_to(ordner).as_posix() for p in ordner.rglob("*") if p.is_file()}
    da = {d for d in da if not GEHEIM.fullmatch(d)}
    lehrplan = {d for d in da if re.fullmatch(r"intern/lehrplan_[a-z_0-9]+\.json", d)}
    soll = soll_dateien() - {"intern/lehrplan_*"}
    vorbild = {p.relative_to(WURZEL / "dist/malziprompt-test").as_posix() for p in (WURZEL / "dist/malziprompt-test/intern").glob("lehrplan_*.json")}
    return [*(f"fehlt: {d}" for d in sorted((soll | vorbild) - da)), *(f"zu viel: {d}" for d in sorted(da - soll - lehrplan)),
            *(["keine Lehrpläne"] if not lehrplan else []),
            *(f"leer: {d}" for d in sorted(da) if (ordner / d).stat().st_size == 0)]


def seite(ordner: pathlib.Path, name: str) -> list:
    """CSP der Seite: nur die eingebetteten Skripte mit ihrem Hash, nichts von außen."""
    html = (ordner / name).read_text(encoding="utf-8")
    m = re.search(r'<meta http-equiv="Content-Security-Policy" content="([^"]*)">', html)
    if not m:
        return [f"{name}: keine Content-Security-Policy"]
    skripte = [(a, s) for a, s in re.findall(r"<script([^>]*)>(.*?)</script>", html, re.S) if "application/ld+json" not in a]
    hashes = ["'sha256-" + base64.b64encode(hashlib.sha256(s.encode()).digest()).decode() + "'" for _, s in skripte]
    regel = next((t.strip() for t in m.group(1).split(";") if t.strip().startswith("script-src")), "")
    return [*([f"{name}: script-src ist nicht genau die Liste der eigenen Skripte"] if regel.split()[1:] != (hashes or ["'none'"]) else []),
            *([f"{name}: default-src ist nicht 'none'"] if "default-src 'none'" not in m.group(1) else []),
            *([f"{name}: Skript von außen"] if any("src=" in a for a, _ in skripte) else []),
            *([f"{name}: Platzhalter nicht ersetzt"] if re.search(r"\{\{(?:SEITE |[A-Z_0-9]+\}\})", html) else [])]


def schalter(ordner: pathlib.Path) -> list:
    api, oben, innen = ((ordner / d).read_text(encoding="utf-8") for d in ("api.php", ".htaccess", "intern/.htaccess"))
    regeln = "\n".join(z for z in innen.splitlines() if not z.lstrip().startswith("#"))
    e = php_json('echo json_encode(require $argv[1]);', str(ordner / "intern/einstellungen.vorlage.php"))
    grenzen = ("tagesdeckel_antworten", "tageslimit_eur", "herkunft_je_tag")
    return [*(f"api.php: {s} fehlt" for s in SCHALTER if s not in api), *(f".htaccess: {k} fehlt" for k in KOPF if k not in oben),
            *(["intern/.htaccess sperrt den Ordner nicht"] if not re.search(r"Require all denied[\s\S]*Deny from all", regeln) else []),
            *(["Vorlage: schein_ki ist an"] if e.get("schein_ki") is not False else []),
            *(f"Vorlage: {g} fehlt oder ist 0" for g in grenzen if not e.get(g, 0) > 0),
            *([f"Vorlage: tageslimit_eur über {HOECHSTENS_EUR} €, ein Tippfehler?"] if e.get("tageslimit_eur", 0) > HOECHSTENS_EUR else [])]


def wie_quelle(ordner: pathlib.Path) -> list:
    """Server-Code, Anleitungen und Schutzdateien sind Byte für Byte die geprüften Quellen."""
    paare = {"api.php": "web/api.php", ".htaccess": "web/.htaccess", "intern/.htaccess": "web/intern/.htaccess", "intern/laden.php": "lib/laden.php",
             "intern/einstellungen.vorlage.php": "web/intern/einstellungen.vorlage.php",
             **{f"intern/{n}": f"prompts/{n}" for n in INTERN if n.endswith(".txt")},
             **{p.relative_to(ordner).as_posix(): "lib/" + p.relative_to(ordner / "intern").as_posix()
                for o in ("regeln", "ki", "server") for p in (ordner / "intern" / o).rglob("*.php")}}
    return [f"anders als {quelle}: {d}" for d, quelle in paare.items()
            if not (WURZEL / quelle).is_file() or (ordner / d).read_bytes() != (WURZEL / quelle).read_bytes()]


def syntax(ordner: pathlib.Path) -> list:
    dateien = [p for p in ordner.rglob("*.php") if not GEHEIM.fullmatch(p.relative_to(ordner).as_posix())]
    return [f"PHP-Syntax: {p.relative_to(ordner)}" for p in dateien if subprocess.run(["php", "-l", str(p)], capture_output=True).returncode]


def maengel(ordner: pathlib.Path) -> list:
    aus = menge(ordner)
    if any(m.startswith("fehlt") for m in aus):
        return aus
    return [*aus, *(m for s in SEITEN for m in seite(ordner, s)), *schalter(ordner), *wie_quelle(ordner), *syntax(ordner)]


def ersetzen(datei: str, alt: str, neu: str):
    def tun(o: pathlib.Path) -> None:
        text = (o / datei).read_text(encoding="utf-8")
        if alt not in text:
            raise SystemExit(f"Gegenprobe veraltet: {datei} enthält „{alt}“ nicht")
        (o / datei).write_text(text.replace(alt, neu, 1), encoding="utf-8")
    return tun


def vorlage_tageslimit(o: pathlib.Path, eur: int) -> None:
    p = o / "intern/einstellungen.vorlage.php"
    p.write_text(re.sub(r"('tageslimit_eur' => )\d+", rf"\g<1>{eur}", p.read_text(encoding="utf-8")), encoding="utf-8")


SABOTAGEN = {
    "Fehleranzeige an": ersetzen("api.php", "'display_errors', '0'", "'display_errors', '1'"),
    "Argumente im Stapel": ersetzen("api.php", "ini_set('zend.exception_ignore_args', '1');", ""),
    "Sperre von intern/ leer": ersetzen("intern/.htaccess", "Require all denied", "Require all granted"),
    "kein HSTS": ersetzen(".htaccess", "Strict-Transport-Security", "X-Nichts"),
    "Einbetten erlaubt": ersetzen(".htaccess", "frame-ancestors 'none'", "frame-ancestors *"),
    "jedes Skript erlaubt": ersetzen("index.html", "script-src 'sha256-", "script-src 'unsafe-inline' 'sha256-"),
    "Skript nach dem Bau geändert": ersetzen("index.html", "</script>\n</body>", ";1</script>\n</body>"),
    "Schein-KI eingeschaltet": ersetzen("intern/einstellungen.vorlage.php", "'schein_ki' => false", "'schein_ki' => true"),
    "Tageslimit mit einer Null zu viel": lambda o: vorlage_tageslimit(o, 2000),
    "Server-Code anders als in lib/": ersetzen("intern/server/zugang.php", "usleep(1500000);", ""),
    "Schein-KI im Paket": lambda o: (o / "intern/ki/schein_ki.php").write_text("<?php\n"),
    "Serverdatei fehlt": lambda o: (o / "intern/server/siegel.php").unlink(),
    "Lehrplan fehlt": lambda o: next(iter(sorted((o / "intern").glob("lehrplan_*.json")))).unlink(),
    "fremde Datei": lambda o: (o / "notiz.md").write_text("x"),
    "Syntaxfehler": ersetzen("intern/server/siegel.php", "<?php", "<?php ("),
}


def selbsttest(quelle: pathlib.Path) -> bool:
    heil = maengel(quelle)
    uebersehen = []
    with tempfile.TemporaryDirectory(prefix="pb-paket-") as tmp:
        for nr, (name, tun) in enumerate(SABOTAGEN.items()):
            kopie = pathlib.Path(tmp) / str(nr)
            shutil.copytree(quelle, kopie)
            tun(kopie)
            if not maengel(kopie):
                uebersehen.append(name)
    print(f"PAKET-GEGENPROBE: {len(SABOTAGEN) - len(uebersehen)} von {len(SABOTAGEN)} erkannt"
          + (f"; übersehen: {', '.join(uebersehen)}" if uebersehen else "") + (f"; heiles Paket beanstandet: {heil}" if heil else ""))
    return not uebersehen and not heil


if __name__ == "__main__":
    if sys.argv[1:] == ["--selbsttest"]:
        sys.exit(0 if selbsttest(WURZEL / "dist/malziprompt-probe") else 1)
    gefunden = maengel(pathlib.Path(sys.argv[1]).resolve())
    print("".join(f"  FEHLER {m}\n" for m in gefunden) + f"PAKET: {len(gefunden)} Mängel")
    sys.exit(1 if gefunden else 0)
