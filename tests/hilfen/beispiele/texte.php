<?php
// Die Seite (gebaut und als Vorlage) und die Anleitungen der KI als Text.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

require_once TESTS . '/hilfen/seite.php';
$seite_a = seite_quelle($wurzel);
$seite = (string)file_get_contents("$paket/index.html");
$zt40 = (string)file_get_contents("$wurzel/prompts/zuordnen.txt");
$sp_txt = (string)file_get_contents($wurzel . '/prompts/system-prompt.txt');
$sp20 = (string)file_get_contents("$wurzel/prompts/system-prompt.txt");
$zu20 = (string)file_get_contents("$wurzel/prompts/zuordnen.txt");
