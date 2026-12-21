# Fallsammlungen

Erfundene Testfälle, keine Daten von Jugendlichen. `testfaelle.php` ist Satz 1, `testfaelleNN.php` Satz NN; `tests/lauf.php` (Ablauf-Simulator) wählt ihn mit `PB_FAELLE=NN`.

| Satz | Wofür |
|---|---|
| 1, 2, 3 | Schulfälle und Störfälle (Tippfehler, nur Großbuchstaben, widersprüchliche Mengen …), von den Server-Tests gelesen |
| 21 | Schule, Alltag, Entscheidungen, Bewerbung, Nachrichten; Fälle mit eigenem Material |
| 40 | Schulfälle von der Volksschule bis zur Matura mit erwartetem Ergebnis und Muss-Punkten; die goldene Wiedergabe (`tests/golden/wiedergabe.php`) spielt 20 davon ab |

Felder: `steckbrief` (nur das weiß die gespielte Person, die KI sieht ihn nie), `fix` (feste Antworten je Schritt), `sonderauftrag` (Störungen, die die Person selbst einbaut), `vorbild` (Antwort auf die Frage nach einem Vorbild). Eigenes Material steht am Ende des Steckbriefs nach der Zeile `MATERIAL:`.

Die Dateien sind Daten, kein Code: Ein Lauf hält die SHA-256-Prüfsumme seines Fallsatzes fest, damit sich Läufe nur am selben Satz vergleichen lassen. Ein Satz bleibt deshalb Zeichen für Zeichen gleich; neue Fälle kommen in einen neuen Satz. Die Längengrenze der Riegel gilt hier nicht.
