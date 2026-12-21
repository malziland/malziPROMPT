#!/bin/sh
# PHPStan (Entscheidung aufbau, Punkt 4): prüft Typen und Fehler im Server-Code mit der Stufe aus phpstan.neon. Das Programm liegt nie im Repository
# und nie im Paket, sondern unter ~/.cache/phpstan/<Fassung>/. Jeder Aufruf vergleicht zuerst die Prüfsumme; fehlt die Datei oder stimmt
# sie nicht, ist das ein Fehler und kein übersprungener Schritt. Fassung und Prüfsumme stehen nur hier.
# Aufruf: sh werkzeuge/riegel/phpstan.sh            prüfen
#         sh werkzeuge/riegel/phpstan.sh --laden    einmalig herunterladen (github.com/phpstan/phpstan, rund 32 MB)
set -eu
cd "$(dirname "$0")/../.."
FASSUNG=2.4.0
SUMME=1c11abdb3f030d51decea6c533be6d1f7145c672a06bb1213e466857c2a57b76
PHAR="$HOME/.cache/phpstan/$FASSUNG/phpstan.phar"
if [ "${1:-}" = "--laden" ]; then
  mkdir -p "$(dirname "$PHAR")"
  curl -sSfL -o "$PHAR" "https://github.com/phpstan/phpstan/releases/download/$FASSUNG/phpstan.phar"
fi
[ -f "$PHAR" ] || { echo "FEHLER PHPStan fehlt. Einmalig: sh werkzeuge/riegel/phpstan.sh --laden" >&2; exit 1; }
IST=$(php -r 'echo hash_file("sha256", $argv[1]);' "$PHAR")
[ "$IST" = "$SUMME" ] || { echo "FEHLER PHPStan: Prüfsumme stimmt nicht ($PHAR), nicht ausgeführt" >&2; exit 1; }
[ "${1:-}" != "--laden" ] || { echo "PHPStan $FASSUNG liegt bereit"; exit 0; }
STUFE=$(sed -n 's/^ *level: *//p' phpstan.neon)
MINDESTENS=5 # steigt, sinkt nie; sonst ließe sich ein Fund durch eine kleinere Stufe wegschalten
[ "${STUFE:-0}" -ge "$MINDESTENS" ] || { echo "FEHLER PHPStan: Stufe ${STUFE:-fehlt} in phpstan.neon, verlangt ist mindestens $MINDESTENS" >&2; exit 1; }
! grep -Eq 'ignoreErrors|excludePaths|baseline' phpstan.neon || { echo "FEHLER PHPStan: phpstan.neon blendet Funde aus" >&2; exit 1; }
AUS=$(php "$PHAR" analyse -c phpstan.neon --no-progress --no-ansi --memory-limit=2G --error-format=raw 2>&1) || { printf '%s\n' "$AUS" >&2; echo "FEHLER PHPStan, Stufe $STUFE" >&2; exit 1; }
echo "PHPSTAN: Stufe $STUFE ohne Fehler"
