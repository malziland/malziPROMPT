<?php
// Gestriges Datum und die Kosten einer Attrappen-Antwort, für die Zählerdatei.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

$gestern = date('Y-m-d', strtotime('-1 day'));
$soll = round((0.50 + 1.50) / USD_JE_EUR, 4);
