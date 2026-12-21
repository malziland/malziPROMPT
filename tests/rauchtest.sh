#!/bin/sh
# Rauchtest der Oberfläche: Startet das Testpaket (Schein-KI) und lässt einen echten Browser (Chrome headless)
# die Startseite ausführen. Grün nur, wenn das Skript lief und die Klassenwahl als Startbildschirm dasteht (Entscheidung klassenwahl-und-lehrplan).
# Fängt eine Seite, die gar nicht startet (Syntaxfehler, CSP blockiert das Skript, Fehler beim Start).
# Danach klickt tests/browser_klassenwahl.mjs die Klassenwahl mit Maus und Tastatur durch, bis zur Idee und den
# Inhalten (node, DevTools-Protokoll).
# Aufruf: sh tests/rauchtest.sh   (vorher: python3 -I werkzeuge/paket.py --test)
#         sh tests/rauchtest.sh <befehl …>   statt des Klick-Tests eine eigene Prüfung gegen dieselbe Seite; sie bekommt die Adresse angehängt
set -eu
cd "$(dirname "$0")/.."
CHROME="${CHROME:-}"
for c in "$CHROME" google-chrome google-chrome-stable chromium chromium-browser \
         "/Applications/Google Chrome.app/Contents/MacOS/Google Chrome"; do
  [ -n "$c" ] && command -v "$c" >/dev/null 2>&1 && { CHROME="$c"; break; }
done
if [ -z "$CHROME" ] || ! command -v "$CHROME" >/dev/null 2>&1; then
  echo "RAUCHTEST FEHLT: kein Chrome/Chromium gefunden (CHROME=… setzen)." >&2
  exit 2
fi
[ -d dist/malziprompt-test ] || { echo "Testpaket fehlt: python3 -I werkzeuge/paket.py --test" >&2; exit 1; }
# Kein fester Port: Das System nennt einen freien (Socket auf Port 0), damit Läufe nebeneinander nicht kollidieren. Hat ein anderer
# Prozess ihn inzwischen genommen, endet unser Server sofort; dann mit einem neuen Port noch einmal (bis zu fünfmal).
frei() { php -r '$s=stream_socket_server("tcp://127.0.0.1:0");$n=stream_socket_get_name($s,false);echo substr($n,strrpos($n,":")+1);'; }
SERVER=""
trap '[ -n "$SERVER" ] && kill $SERVER 2>/dev/null || true' EXIT
for versuch in 1 2 3 4 5; do
  PORT=$(frei)
  php -S "127.0.0.1:$PORT" -t dist/malziprompt-test >/dev/null 2>&1 &
  SERVER=$!
  i=0; until curl -s -o /dev/null "http://127.0.0.1:$PORT/" || ! kill -0 $SERVER 2>/dev/null; do i=$((i+1)); [ $i -gt 50 ] && break; sleep 0.1; done
  kill -0 $SERVER 2>/dev/null && curl -s -o /dev/null "http://127.0.0.1:$PORT/" && break
  kill $SERVER 2>/dev/null || true; SERVER=""
done
[ -n "$SERVER" ] || { echo "RAUCHTEST: Testserver startet nicht" >&2; exit 1; }
DOM=$("$CHROME" --headless=new --disable-gpu --no-sandbox --virtual-time-budget=4000 --dump-dom "http://127.0.0.1:$PORT/" 2>/dev/null)
# Nur den Inhalt von <main id="inhalt"> prüfen: Das Skript selbst enthält dieselben Muster als Text.
INHALT=$(printf '%s' "$DOM" | tr '\n' ' ' | sed -n 's/.*<main class="inhalt" id="inhalt"[^>]*>\(.*\)<\/main>.*/\1/p')
fehler=0
pruefe() { if printf '%s' "$INHALT" | grep -q "$2"; then echo "  ok    $1"; else echo "  FEHLER $1"; fehler=1; fi; }
pruefe "Startbildschirm gezeichnet (Frage-Überschrift)" '<h2'
pruefe "Schulen als Knöpfe da" 'class="chip" data-schule="0"'
if printf '%s' "$INHALT" | grep -q 'class="ring'; then echo "  FEHLER kein Fortschrittsring vor der Idee"; fehler=1; else echo "  ok    kein Fortschrittsring vor der Idee"; fi
printf '%s' "$DOM" | grep -q 'id="ueber"' && echo "  ok    Infoteil da" || { echo "  FEHLER Infoteil da"; fehler=1; }
if [ $# -gt 0 ]; then
  "$@" "http://127.0.0.1:$PORT/" || fehler=1
else
  CHROME="$CHROME" node tests/browser_klassenwahl.mjs "http://127.0.0.1:$PORT/" || fehler=1
fi
[ $fehler -eq 0 ] && echo "RAUCHTEST: bestanden" || echo "RAUCHTEST: fehlgeschlagen"
exit $fehler
