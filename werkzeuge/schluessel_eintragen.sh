#!/bin/zsh
# Trägt einen API-Schlüssel in beide Schlüsseldateien ein (Testlauf am Mac und Upload-Paket).
# Aufruf: zsh werkzeuge/schluessel_eintragen.sh claude   (ohne Angabe; oder: mistral)
# Der Schlüssel wird verdeckt eingegeben, erscheint nirgends auf dem Bildschirm und nicht im Verlauf des Terminals.

cd "${0:A:h}/.." || exit 1
art="${1:-claude}"
if [[ "$art" == "mistral" ]]; then
  name="schluessel_mistral.php"
elif [[ "$art" == "claude" ]]; then
  name="schluessel.php"
else
  echo "Bitte 'mistral' oder 'claude' angeben."; exit 1
fi

echo "Füge jetzt den ${art}-Schlüssel ein (cmd+V) und drück Enter."
echo "Man sieht beim Einfügen nichts, das ist Absicht."
read -rs schluessel
echo
schluessel="${schluessel//[[:space:]]/}"
if [[ ${#schluessel} -lt 20 ]]; then
  echo "Das sieht nicht nach einem Schlüssel aus (zu kurz). Nichts geändert."; exit 1
fi
if [[ "$art" == "claude" && "$schluessel" != sk-ant-* ]]; then
  echo "Ein Claude-Schlüssel beginnt mit sk-ant-. Nichts geändert."; exit 1
fi

mkdir -p dist/malziprompt/intern
for ziel in "geheim/$name" "dist/malziprompt/intern/$name"; do
  SCHLUESSEL="$schluessel" php -r '
    $inhalt = "<?php\n// API-Schlüssel. Nie weitergeben, nie in einen Chat oder eine Mail kopieren.\nreturn " . var_export(getenv("SCHLUESSEL"), true) . ";\n";
    file_put_contents($argv[1], $inhalt);' "$ziel" && echo "eingetragen: $ziel"
done
chmod 600 "geheim/$name" "dist/malziprompt/intern/$name"
unset schluessel
echo "Fertig."
