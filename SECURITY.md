# Sicherheit

## Lücke melden

Bitte **nicht** als öffentliches Issue. Zwei Wege:

1. **GitHub Private Vulnerability Reporting:** <https://github.com/malziland/malziPROMPT/security/advisories/new>
2. **E-Mail:** <info@malziland.at>, Betreff „Sicherheit malziPROMPT“

Hilfreich sind: was die Lücke ist, wie man sie nachstellt (Befehl oder Anfrage), welche Fassung (`https://malziprompt.at/version.txt` oder Commit) und was im schlimmsten Fall passiert. Bitte keine echten Daten von Jugendlichen mitschicken und beim Nachstellen keine echten Kosten verursachen: Für Proben gibt es das Testpaket mit Schein-KI (`python3 -I werkzeuge/paket.py --test`).

## Reaktionszeiten

| Schritt | Frist |
|---|---|
| Eingangsbestätigung | innerhalb von 48 Stunden |
| Erste Einschätzung (bestätigt oder nicht, Schwere, nächster Schritt) | innerhalb von 7 Tagen |
| Behebung | je nach Schwere; Stand und Zeitplan stehen in der Einschätzung |

Wer meldet, wird auf Wunsch im CHANGELOG genannt.

## Unterstützte Fassungen

Unterstützt wird nur die jeweils neueste Fassung auf `main` und das, was unter <https://malziprompt.at/> läuft. Ältere Fassungen bekommen keine Korrekturen. Wer selbst betreibt, zieht Korrekturen selbst nach ([docs/RUNBOOK.md](docs/RUNBOOK.md)).

## Was dazugehört

- **Daten der Nutzenden:** alles, wodurch Eingaben der Jugendlichen gespeichert, protokolliert, an Dritte oder an eine andere Stelle als den eingestellten KI-Anbieter gehen könnten
- **Schlüssel und interne Dateien:** Zugriff auf `intern/` (Schlüssel, Einstellungen, Zähler, Siegel-Geheimnis, System-Prompt) von außen
- **Kostenmissbrauch:** Wege, Tagesdeckel, Euro-Limit, Begrenzung je Absender oder Workshop-Codes zu umgehen, oder die Reservierung so zu treiben, dass Kosten entstehen, die nicht gezählt werden
- **Siegel:** erfundene, veränderte oder verpflanzte KI-Antworten, die der Server annimmt
- **Prompt-Injection:** Eingaben, die die KI dazu bringen, Inhalte des System-Prompts preiszugeben, das Antwortformat zu verlassen, die fixen Sätze im fertigen Prompt zu verändern oder Antworten zu liefern, die für Jugendliche schädlich sind
- **Seite:** Cross-Site-Scripting, Umgehen der Content-Security-Policy, Einbetten in fremde Seiten

## Was nicht als Lücke zählt

- dass die KI etwas Falsches, Unpassendes oder Erfundenes in eine Frage schreibt, solange das Antwortformat hält und die fixen Sätze stimmen (das ist ein Fehler, bitte als normales Issue)
- dass die KI für Fragen außerhalb des Zwecks benutzt werden kann, innerhalb der Kostengrenzen: das ist ein bewusst getragenes Restrisiko ([docs/SECURITY-MODEL.md](docs/SECURITY-MODEL.md))
- dass eine ganze Schule hinter einer IP-Adresse dieselbe Absendergrenze teilt
- dass der Tagesdeckel für alle gilt und durch viele Anfragen aufgebraucht werden kann (Verfügbarkeit, nicht Geld; siehe Sicherheitsmodell)
- fehlende Kopfzeilen oder Einstellungen, die in `docs/SECURITY-MODEL.md` als bewusste Entscheidung stehen, etwa `style-src 'unsafe-inline'`
- Befunde aus automatischen Scannern ohne nachgestellten Angriffsweg
- Lücken in einer selbst betriebenen Installation, die aus deren eigener Einrichtung kommen (etwa ein Server, der `.htaccess` nicht auswertet)

## Weiterführend

- Schutzgüter, Angreifer, Maßnahmen und bewusste Restrisiken: [docs/SECURITY-MODEL.md](docs/SECURITY-MODEL.md)
- Wie sich die Zusagen prüfen lassen: [docs/VERIFICATION.md](docs/VERIFICATION.md)
- Maschinenlesbar: [`web/.well-known/security.txt`](web/.well-known/security.txt), am Server unter `https://malziprompt.at/.well-known/security.txt`
