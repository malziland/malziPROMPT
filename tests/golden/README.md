# Goldene Ausgaben

Beweisen, dass ein Umbau das Verhalten nicht ändert (Entscheidung [aufbau](../../docs/entscheidungen/aufbau.md)). Alles läuft ohne Netz, ohne Schlüssel und ohne Kosten; `werkzeuge/pruefkette.sh` führt alle vier Prüfungen aus.

| Prüfung | Was gleich bleiben muss | Daten |
|---|---|---|
| `code.php` | Wert jeder Konstante und Wortlaut jeder Funktion unter `lib/`, ohne Leerraum und Kommentare | `code.json` |
| `pruefen.php` | Ausgabe jeder Funktion unter `lib/` zu festen Eingaben | `funktionen.jsonl.gz`, `eingaben-von-hand.jsonl`; Funktionen ohne Fall mit Grund in `ohne-fall.json` |
| `wiedergabe.php` | fertiger Prompt, Bausteine, Befunde und jede Anfrage an die KI für 20 Schulfälle mit aufgezeichneten echten KI-Antworten | `aufzeichnung/` (ein Lauf mit Claude Haiku über `tests/lauf.php`, erdachte Personen; Fallsatz 40, Teil A) |
| `server.php` | Status, Kopfzeilen und Text der Antworten von `api.php` mit der Schein-KI, auch der Ablehnungen | `server.json` |

**Woher die Eingaben kommen:** Eine Wegwerf-Kopie hielt jeden Aufruf jeder Funktion fest, während die Server-Tests, die 20 Schulfälle und die Trockenläufe der Fallsammlungen liefen. Je Funktion sind höchstens 30 Fälle ausgewählt, bevorzugt mit verschiedenen Ausgaben; für lange Funktionen bis zu 400. Teile, die später aus einer Funktion herausgelöst wurden, haben eigene Fälle: Aufrufe, die beim Durchspielen derselben Eingaben entstanden sind.

**Was das Netz bemerkt** (Verfälschungsprobe am Code beim Festhalten): jede von 273 einzeln verfälschten Konstanten; 153 von 180 zufällig verdrehten Vergleichen in den 24 langen Funktionen (nur `pruefen.php` und `wiedergabe.php`; `code.php` bemerkt jede Änderung am Wortlaut). Wer nur verschiebt, ist damit vollständig abgesichert. Wer eine lange Funktion aufteilt, vergleicht zusätzlich die alte mit der neuen Fassung an allen aufgezeichneten und an zufällig abgewandelten Eingaben und hält erst danach `code.php` neu fest. Dabei nie eine Funktion mit abgewandelten Eingaben aufrufen, die eine Anfrage verschickt (`ki_senden()`, `claude_anfrage()`, `mistral_anfrage()`, `ki_frage()`): Ist die Testadresse verfälscht, geht die Anfrage an den echten Anbieter. Diese Teile an einer Attrappe auf diesem Rechner vergleichen.

**Neu festhalten** nur nach einer gewollten Änderung des Verhaltens, nie in einem Umbauschritt: `php tests/golden/pruefen.php --festhalten` und `php tests/golden/server.php --festhalten`. Die Aufzeichnung der Schulfälle braucht einen neuen Messlauf mit echter KI (kostet Geld).

**Code neu festhalten:** `php tests/golden/code.php --festhalten`, wenn eine Funktion geplant geändert, ergänzt oder entfernt ist; die Commit-Nachricht nennt sie.

**Neue Funktion:** eine Eingabe in `eingaben-von-hand.jsonl` ergänzen und neu festhalten, oder den Grund in `ohne-fall.json` eintragen.

**Felder der Aufzeichnung:** Die Kostenfelder (`kosten_eur`, `ki_kosten_eur` …) und der Vermerk „simuliert“ sind technische Protokollfelder des Laufs; verglichen werden sie nicht (`GLEICHE_FELDER` in `wiedergabe.php`). `anleitungen` ist der Fingerabdruck der Anleitungen, die ins Paket kommen, und der Lehrpläne: Ändert sich einer, ist die Aufzeichnung nicht mehr abspielbar.
