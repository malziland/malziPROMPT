<?php
// Der Server-Code im gebauten Paket: vollständig, gleich wie in lib/ und mit den Lehrplänen daneben. Ohne Angabe eines Ordners sucht
// ki_verlauf() sie neben der Ladeliste (LEHRPLAN_ORT), wie bei jedem Aufruf von api.php; fände es sie nicht, ginge es still ohne weiter.
// Aufruf: php tests/regelbuch_im_paket.php   (vorher: python3 -I werkzeuge/paket.py --test)

declare(strict_types=1);
$wurzel = dirname(__DIR__);
$intern = "$wurzel/dist/malziprompt-test/intern";
require "$intern/laden.php";

$fehler = [];
foreach ($dateien = ['laden.php', ...LADELISTE, ...SERVERLISTE, ...SCHEINLISTE] as $datei) {
    if (@file_get_contents("$intern/$datei") !== file_get_contents("$wurzel/lib/$datei")) {
        $fehler[] = "$datei fehlt im Paket oder ist anders als in lib/";
    }
}
$verlauf = [['role' => 'user', 'content' => 'mathe schularbeit gleichungen'], ['role' => 'assistant', 'content' => '{}'], ['role' => 'user', 'content' => 'Erklär mir Gleichungen.']];
$klasse = klassenwahl_wert('Mittelschule', 3);
$letzte = ki_verlauf($verlauf, $klasse)[2]['content'];
if (!str_contains($letzte, 'LEHRPLAN') || $letzte !== ki_verlauf($verlauf, $klasse, $intern)[2]['content']) {
    $fehler[] = 'ki_verlauf() findet ohne Angabe des Ordners keinen Lehrplan';
}
echo implode('', array_map(fn($f) => "  FEHLER $f\n", $fehler)), 'SERVER-CODE IM PAKET: ', count($dateien), ' Dateien, ', count($fehler), " Fehler\n";
exit($fehler === [] ? 0 : 1);
