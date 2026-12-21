# Veröffentlichen und aktualisieren

Zwei Abläufe: eine neue Version von malziPROMPT herausgeben (Projektinhaber) und eine eigene Installation auf eine neue Version bringen (alle, die betreiben).

## Eine neue Version herausgeben

Versionen folgen [SemVer](https://semver.org/lang/de/). Die Nummer steht nur in [`VERSION`](../VERSION); [`CITATION.cff`](../CITATION.cff) wiederholt sie, weil das Format es verlangt.

1. **Changelog schreiben.** Im [CHANGELOG](../CHANGELOG.md) wird aus „Unveröffentlicht“ ein Abschnitt mit der neuen Nummer. Was Betreibende selbst nachziehen müssen (neue Einstellung, geänderte Platzhalter oder Zusagen in den Rechtstexten), steht dort ausdrücklich.
2. **Nummer anheben.** `VERSION`, die Überschrift im Changelog und `version` in `CITATION.cff` im selben Commit.
3. **Prüfen.** `python3 -I werkzeuge/paket.py --test`, dann `sh werkzeuge/pruefkette.sh`. Die Kette muss mit „PRÜFKETTE GRÜN“ enden. Was sie prüft: [Nachweise](VERIFICATION.md#die-prüfkette).
4. **Hochladen und warten,** bis die [Prüfung auf GitHub](https://github.com/malziland/malziPROMPT/actions/workflows/pruefung.yml) grün ist.
5. **Tag `vX.Y.Z`** auf genau diesen Commit setzen und auf GitHub ein Release anlegen. Der Text des Releases ist der Abschnitt aus dem Changelog. Ein fertiges Paket hängt nicht daran: Das Upload-Paket enthält die Angaben des jeweiligen Betreibers und entsteht deshalb bei jedem selbst ([Selbst hosten](SELF-HOSTING.md#5-bauen-schlüssel-eintragen-hochladen)).
6. **malziprompt.at** wird aus genau diesem Tag mit `python3 -I werkzeuge/paket.py --live` gebaut, hochgeladen und nachgemessen ([Betrieb](RUNBOOK.md#1-paket-bauen)). Danach nennt `https://malziprompt.at/version.txt` dieselbe Version und denselben Commit wie der Tag.

## Prüfungen auf GitHub

- **Bei jedem Hochladen und jedem Pull Request** läuft dieselbe Prüfkette wie am eigenen Rechner, auf der kleinsten und der neuesten unterstützten PHP-Version ([`pruefung.yml`](../.github/workflows/pruefung.yml)). Sie kostet nichts: Schein-KI und Attrappe, kein Schlüssel.
- **Kein Zeitplan.** Ohne Änderung läuft nichts; eine Pause nach langer Ruhe gibt es deshalb nicht.
- **Dependabot** hält nur die GitHub-Actions aktuell, einmal im Monat in einem gemeinsamen Pull Request ([`dependabot.yml`](../.github/dependabot.yml)). Übernommen wird nichts von selbst. Das Projekt hat keine weiteren Abhängigkeiten: kein Composer, kein npm, Python nur mit der Standardbibliothek.
- **gitleaks und PHPStan** werden mit fester Version gegen eine Prüfsumme geladen und aktualisieren sich nicht von selbst. Version und Prüfsumme stehen in `pruefung.yml` und in [`werkzeuge/riegel/phpstan.sh`](../werkzeuge/riegel/phpstan.sh).

## Eine Installation aktualisieren

1. **Lesen, was sich ändert:** den [CHANGELOG](../CHANGELOG.md) ab deiner Version. Steht dort etwas zu Einstellungen oder Rechtstexten, ziehst du es in deiner `einstellungen.php` und deinen Vorlagen nach.
2. **Neuen Stand holen:** `git pull` in deiner Kopie. Deine eigenen Commits (Name, Icon, Rechtstexte) führt git dabei zusammen. Meldet git einen Konflikt, entscheide Zeile für Zeile, oder lass dir von einem [KI-Assistenten](INSTALLATION-MIT-KI.md) helfen.
3. **Bauen:** `python3 -I werkzeuge/paket.py --test`, dann committen und `python3 -I werkzeuge/paket.py --live`. Sind die Tests rot oder ist der Arbeitsbaum nicht sauber, entsteht kein Paket. Schlüssel und deine `einstellungen.php` übernimmt der Bau aus dem letzten Paket.
4. **Hochladen und nachmessen** wie in [Betrieb, Abschnitte 4 und 5](RUNBOOK.md#4-hochladen). Zähler und Siegel-Geheimnis in `intern/daten/` am Server bleiben stehen, weil sie nie im Paket sind. `version.txt` nennt danach die neue Version.
5. **Rechtstexte ansehen:** Impressum und Datenschutzerklärung einmal ganz lesen ([Impressum und Datenschutzerklärung](RECHTSTEXTE.md)).

Dateien, die es in der neuen Version nicht mehr gibt, bleiben am Server liegen, bis du sie löschst; die Liste der Paketdateien gibt `paket.py` am Ende aus.

**Zurück zur alten Version:** den Commit der alten Version in einem eigenen Arbeitsordner bauen und genauso hochladen ([Betrieb, Abschnitt 6](RUNBOOK.md#6-zurück-auf-die-vorige-fassung)).
