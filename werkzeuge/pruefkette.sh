#!/bin/sh
# Prüfkette vor jedem Commit, dieselbe wie in der CI: Syntax aller PHP-Dateien, Riegel gegen wachsenden Code und gegen Privates,
# PHPStan, Testpaket und Upload-Paket bauen, Server-Tests, goldene Ausgaben, Geheimnis-Suche, Browser-Rauchtest.
# Kostet nichts (Schein-KI und Attrappe, kein Schlüssel). Bricht beim ersten roten Schritt ab.
# Geheimnis-Suche nur über die Git-Geschichte: geheim/, privat/ und dist/ sind ausgeschlossen und werden nicht gelesen.
# Zusatzschritte: Liegen daneben weitere werkzeuge/pruefkette_*.sh (etwa im Arbeitsrepository, aus dem dieser Stand gebaut wird),
# laufen sie danach; der Riegel gegen Privates prüft dort den gebauten Stand statt des Arbeitsbaums.
# Aufruf: sh werkzeuge/pruefkette.sh
set -eu
cd "$(dirname "$0")/.."
echo "1. PHP-Syntax"
# jede PHP-Datei im Repository, auch in Unterordnern und noch nicht vorgemerkte; eine leere Liste ist ein Fehler, kein Erfolg
PHP_DATEIEN=$(git ls-files --cached --others --exclude-standard '*.php')
[ -n "$PHP_DATEIEN" ] || { echo "FEHLER keine PHP-Datei gefunden" >&2; exit 1; }
for f in $PHP_DATEIEN; do
  [ ! -f "$f" ] || php -l "$f" >/dev/null || { echo "FEHLER Syntax: $f" >&2; exit 1; }
done
echo "  ok"
echo "1b. Riegel gegen wachsenden Code (Dateilänge, Funktionslänge, tote Funktionen, Suchmuster, Landkarte) und gegen Privates"
python3 -I werkzeuge/riegel/selbsttest.py
python3 -I werkzeuge/riegel/sollmenge.py --selbsttest
python3 -I werkzeuge/riegel/pruefen.py
python3 -I werkzeuge/riegel/oeffentlich.py --selbsttest
ZUSATZ=$(ls werkzeuge/pruefkette_*.sh 2>/dev/null || true)
if [ -z "$ZUSATZ" ]; then python3 -I werkzeuge/riegel/oeffentlich.py; else echo "  Privates: prüft der Zusatzschritt am gebauten Stand"; fi
echo "1c. PHPStan (Stufe in phpstan.neon)"
sh werkzeuge/riegel/phpstan.sh
echo "2. Testpaket und Upload-Paket"
python3 -I werkzeuge/paket.py --probe | tail -1
python3 -I werkzeuge/paket_pruefen.py --selbsttest
echo "  ok"
echo "3. Server-Tests"
ERG=$(php tests/lauf_alle.php) || { printf '%s\n' "$ERG" | grep -E "FEHLER|ERGEBNIS" >&2; exit 1; }
printf '%s\n' "$ERG" | tail -1
python3 -I werkzeuge/riegel/sollmenge.py server "$(printf '%s\n' "$ERG" | tail -1)"
echo "3b. Goldene Ausgaben (Code-Fingerabdruck, Funktionen, 20 aufgezeichnete Schulfälle, Server-Antworten; tests/golden/README.md)"
for g in code pruefen wiedergabe server; do
  GO=$(php "tests/golden/$g.php") || { printf '%s\n' "$GO" >&2; echo "FEHLER goldene Ausgaben ($g)" >&2; exit 1; }
  printf '%s\n' "$GO" | tail -1
  python3 -I werkzeuge/riegel/sollmenge.py "$([ $g = server ] && echo antworten || echo $g)" "$(printf '%s\n' "$GO" | tail -1)"
done
php tests/regelbuch_im_paket.php
echo "4. Geheimnisse (gitleaks)"
if command -v gitleaks >/dev/null 2>&1; then
  gitleaks git . --config .gitleaks.toml --no-banner --redact >/dev/null 2>&1 || { echo "FEHLER gitleaks hat etwas gefunden" >&2; exit 1; }
  echo "  ok"
else
  echo "FEHLER gitleaks nicht installiert" >&2; exit 1
fi
echo "5. Browser-Rauchtest"
sh tests/rauchtest.sh
for z in $ZUSATZ; do
  sh "$z"
done
echo "PRÜFKETTE GRÜN"
