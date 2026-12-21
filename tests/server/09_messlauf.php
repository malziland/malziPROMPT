<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 09

declare(strict_types=1);

// ---------- Messlauf ----------
echo "Messlauf\n";
pruefe('tests/lauf.php kennt Satz 2 bis 21, 40 und 41', str_contains(messlauf_quelle(), "['2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '40', '41']"));
$pw_probe = ['steckbrief' => 'Du willst 3 Folien mit Sprechtext.', 'ergebnis' => 'Folien mit Sprechtext', 'muss' => [['punkt' => '3 Folien'], ['punkt' => 'Quellen am Ende']]];
pruefe('Personenwissen: nur Fehlendes wird angehängt, Bekanntes nicht', person_steckbrief($pw_probe) === 'Du willst 3 Folien mit Sprechtext. ' . PERSON_WISSEN_MUSS . 'Quellen am Ende.');
pruefe('Personenwissen: andere Zahl gilt als fehlend', !person_weiss('Du hast 13 Minuten.', '3 Minuten') && person_weiss('Du hast 3 Minuten.', '3 Minuten'));
pruefe('Personenwissen: Fall ohne Ergebnis und Muss bleibt gleich', person_steckbrief(['steckbrief' => "A.\n\nMATERIAL:\nB"]) === "A.\n\nMATERIAL:\nB");
pruefe('tests/lauf.php gibt der Person ihr Wissen mit Personenwissen, ohne das Wort „Steckbrief“ (person_rolle(), A10)', str_contains(messlauf_quelle(), "'Das weißt du über dich und deine Aufgabe: ' . person_rolle(\$fall)"));
