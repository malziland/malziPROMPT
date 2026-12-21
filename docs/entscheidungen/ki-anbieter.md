# KI-Anbieter: Claude Haiku als Vorgabe, umschaltbar auf Sonnet und Mistral (EU)

## Kontext

malziPROMPT braucht eine KI, die verlässlich ein festes Antwortformat einhält, gute Vorschläge in österreichischem Schuldeutsch macht und schnell genug antwortet, damit Jugendliche nicht abspringen. Jede Anfrage kostet Geld. Manche Betreiber verlangen, dass Daten in der EU verarbeitet werden. Anbieter ändern Modelle, Preise und Bedingungen; ein einziger Anbieter ohne Ausweg wäre ein Risiko.

## Entscheidung

- **Vorgabe ist Claude von Anthropic, Modell Haiku**, mit geringem Denkaufwand (`claude_aufwand`). Für die Anfragen mit den Inhalten und mit Umfang und FORM gilt ein höherer Aufwand (`claude_aufwand_schritte`), weil die Vorschläge dort sonst öfter nicht passen; überall sonst würde mehr Aufwand nur die Wartezeit verlängern.
- **Umschaltbar ohne Code.** In [`web/intern/einstellungen.vorlage.php`](../../web/intern/einstellungen.vorlage.php) wählt der Betreiber Anbieter (`anbieter`), Modell (`claude_modell`, `mistral_modell`) und bei Mistral den EU-Endpunkt (`mistral_eu`). Claude Sonnet ist der Rückfall, wenn Haiku nicht reicht; Mistral Large über den EU-Endpunkt ist der Weg für Betreiber, die Verarbeitung in der EU brauchen.
- **Feste Modellkennungen**, keine „neueste“-Aliase. Ein Modellwechsel ist eine bewusste Änderung der Einstellung.
- **Preise stehen im Code des Anbieters** (`CLAUDE_PREISE_USD` in [`lib/ki/claude.php`](../../lib/ki/claude.php), `MISTRAL_PREISE_USD` in [`lib/ki/mistral.php`](../../lib/ki/mistral.php)) und rechnen die Kosten-Reserve (Entscheidung [Schutz der Schnittstelle](schnittstelle.md)).
- **Anleitungen in Schritten und Grundsätzen**, nach den Hinweisen der Anbieter: Gliederung in Abschnitte, Beispiele, keine Wortzählung, niedrige Temperatur bei Mistral. Die Anleitungen liegen in [`prompts/`](../../prompts/).
- **Zeit und Ausgabe des Schlusses** sind eigens begrenzt (`ZUORDNEN_ZEIT_S`, `ZUORDNEN_AUSGABE_TOKEN`, eigene Frist `ki_frist_schluss_s`), weil die Zuordnung die längste Antwort schreibt und das Denken des Modells mitzählt.
- **Schein-KI für Tests und Vorführung.** Mit `schein_ki` antwortet ein fester Ersatz ohne Netz und ohne Kosten; das Testpaket ist immer so gebaut.

## Folgen

- Mit der Vorgabe verarbeitet Anthropic die Anfragen in den USA. Betreiber, die das nicht wollen, schalten auf Mistral mit EU-Endpunkt. Was das für den Datenschutz heißt, steht in [KI.md](../KI.md) und [DATENSCHUTZ-BETREIBER.md](../DATENSCHUTZ-BETREIBER.md).
- Ein Wechsel des Modells kann die Qualität der Vorschläge ändern. Wer wechselt, prüft vorher an echten Gesprächen (Entscheidung [Wirkung messen](wirkung-messen.md)).
- Sonnet kostet mehr je Anfrage; wer darauf umschaltet, prüft das Limit je Absender.
- Kündigt ein Anbieter ein Modell ab, braucht es eine neue Kennung in der Einstellung und einen neuen Preis im Code.

## Verworfene Wege

- **Nur ein Anbieter, Anbindung des anderen entfernen:** Die zweite Anbindung ist getestet und kostet nichts, solange sie ausgeschaltet ist; sie hält einen Ausweg offen.
- **Kleinere, billigere Modelle als Vorgabe:** hielten das Antwortformat und die Führung der Jugendlichen nicht gleichwertig ein.
- **Überall höherer Denkaufwand:** brachte bei der ersten Anfrage und bei PASST WENN keine besseren Vorschläge, aber deutlich längere Wartezeit.

## Wo im Code geprüft

- Auswahl und Aufruf: `anbieter_waehlen()` in [`lib/server/zugang.php`](../../lib/server/zugang.php); `ki_frage()`, `ki_nochmal()`, `ki_kosten_obergrenze_eur()` in [`lib/ki/frage.php`](../../lib/ki/frage.php).
- Claude: `claude_modell()`, `claude_aufwand()`, `claude_koerper()`, `claude_anfrage()`, `kosten_eur()` in [`lib/ki/claude.php`](../../lib/ki/claude.php).
- Mistral: `mistral_ziel()`, `mistral_koerper()`, `mistral_anfrage()`, `mistral_kosten_eur()` in [`lib/ki/mistral.php`](../../lib/ki/mistral.php).
- Schein-KI: [`lib/ki/schein_ki.php`](../../lib/ki/schein_ki.php), [`lib/ki/schein_start.php`](../../lib/ki/schein_start.php); Attrappe der Anbieter in [`tests/mistral_attrappe.php`](../../tests/mistral_attrappe.php).
- Tests: [`tests/server/04_anbieter_mistral.php`](../../tests/server/04_anbieter_mistral.php), [`tests/server/39_anbieter_claude.php`](../../tests/server/39_anbieter_claude.php).
