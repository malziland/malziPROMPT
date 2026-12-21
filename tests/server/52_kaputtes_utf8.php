<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 52
// Kaputtes UTF-8 in einer Eingabe. Der Server lehnt sie vorher ab; die Funktionen dahinter
// sollen sich trotzdem wie vor der Sanierung verhalten.

declare(strict_types=1);

echo "Kaputtes UTF-8\n";
laden(SCHEINLISTE);
$kaputt52 = "kürzer \xC3\x28";
[$deutung52, $zuordnung52, $ziel52] = muster_pruefung(fn() => [schein_deutung("1. a\n2. b\nBISHER GEWÄHLT:\nform: Text\nEINGABE <<<{$kaputt52}>>>"),
    schein_zuordnung("Schritt WOZU: Ich übe.\nSchritt FORM: $kaputt52"),
    schein_ziel('london', [['content' => ANFRAGE3_HILFE . " $kaputt52"]])], fn(string $art) => [$art, $art, $art]);
pruefe('Schein-KI: kaputter Text ist kein Treffer, die Antwort kommt trotzdem, Heiles daneben bleibt',
    $deutung52 === ['wahl' => [], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'baustein' => '']
    && ($zuordnung52['wozu'] ?? '') === 'Ich übe.' && isset($ziel52['passt_wenn'], $ziel52['form']), json_encode([$deutung52, $zuordnung52], JSON_INVALID_UTF8_SUBSTITUTE) ?: '');
$anfrage52 = ['schritt' => 'form', 'frage' => 'Wie?', 'vorschlaege' => [['knopf' => 'Kurz', 'satz' => 'Kurz.']], 'gewaehlt' => [], 'eingabe' => $kaputt52];
pruefe('Deutung: zuerst zählen die Felder der Antwort, dann erst die Eingabe', deutung_pruefen(null, $anfrage52) === 'Felder' && deutung_pruefen(['wahl' => [1]], $anfrage52) === 'Felder'
    && str_starts_with((string)json_encode(deutung_pruefen(['wahl' => [1], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'baustein' => ''], $anfrage52), JSON_UNESCAPED_UNICODE), '"' . MUSTER_NICHT_MOEGLICH));
[$p, $url] = server(kopie_mit([]));
$antwort52 = file_get_contents($url, false, stream_context_create(['http' => ['method' => 'POST', 'header' => 'Content-Type: application/json', 'ignore_errors' => true,
    'content' => '{"nachrichten":[{"role":"user","content":"' . $kaputt52 . '"}],"siegel":[],"klasse":"6. Klasse AHS"}']]));
pruefe('Server: kaputtes UTF-8 wird mit 400 abgelehnt', str_contains($http_response_header[0] ?? '', ' 400 ') && str_contains((string)$antwort52, '"format"'), (string)$antwort52);
proc_terminate($p);
