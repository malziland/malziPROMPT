<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 03

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zaehler.php';

// ---------- Code-Schalter ----------
echo "Code-Pflicht (Variante B)\n";
$codes = ['LONDON7' => ['gueltig_bis' => date('Y-m-d'), 'max_bauten' => 2], 'ALT' => ['gueltig_bis' => $gestern, 'max_bauten' => 5]];
$o = kopie_mit(['code_pflicht' => true, 'codes' => $codes]); [$p, $url] = server($o);
[$s, $d] = anfrage($url, $start('x')); pruefe('ohne Code (401 code)', $s === 401 && $d['fehler'] === 'code', "Status $s");
[$s, $d] = anfrage($url, $start('x', 'FALSCH')); pruefe('falscher Code (401)', $s === 401, "Status $s");
[$s, $d] = anfrage($url, $start('x', 'alt')); pruefe('abgelaufener Code (401)', $s === 401 && str_contains($d['meldung'], 'abgelaufen'), "Status $s");
[$s, $d1] = anfrage($url, $start('bau 1', 'london7')); pruefe('Code klein geschrieben, heute gültig (200)', $s === 200, "Status $s");
[$s] = anfrage($url, $start('bau 2', 'LONDON7')); pruefe('Bau 2 von 2 geht', $s === 200, "Status $s");
[$s, $d] = anfrage($url, $start('bau 3', 'LONDON7')); pruefe('Bau 3 gesperrt (429 code_aufgebraucht)', $s === 429 && $d['fehler'] === 'code_aufgebraucht', "Status $s");
[$s] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'bau 1'], ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => '{}']]], ['role' => 'user', 'content' => 'weiter']], 'code' => 'LONDON7', 'siegel' => [str_repeat('a', 64)]]);
pruefe('erfundener Verlauf umgeht Bauten-Grenze nicht (400)', $s === 400, "Status $s");
[$s] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'bau 1'], ['role' => 'assistant', 'content' => $d1['inhalt']], ['role' => 'user', 'content' => 'weiter']], 'code' => 'LONDON7', 'siegel' => [$d1['siegel']]]);
pruefe('begonnener Bau darf fertig werden', $s === 200, "Status $s");
proc_terminate($p);

// ---------- Ohne Schlüssel ----------
echo "Echte KI eingestellt, aber kein Schlüssel\n";
$o = kopie_mit(['schein_ki' => false]); [$p, $url] = server($o);
[$s, $d] = anfrage($url, $start('x')); pruefe('meldet „nicht eingerichtet“ (503), verrät keine Details', $s === 503 && $d['fehler'] === 'nicht_eingerichtet' && !str_contains($d['meldung'], 'schluessel'), "Status $s");
proc_terminate($p);

// Jede Rücknahme, die der Server kennt (DEUTEN_RUECKNAHME), schickt die Seite zur Deutung (MUSTER_DEUTEN), statt sie als eigenen Text zu nehmen
$ruecknahmen = ['vergiss das', 'Vergesst es', 'streich das', 'nimm das zurück', 'das war quatsch', 'des is blödsinn', 'scratch that', 'never mind', 'nevermind', 'Nevermind!', 'forget it'];
pruefe('Rücknahmen gehen zur Deutung: jede Wendung aus DEUTEN_RUECKNAHME trifft auch MUSTER_DEUTEN',
    array_filter($ruecknahmen, fn($t) => !preg_match('/' . DEUTEN_RUECKNAHME . '/iu', $t) || !preg_match('/' . MUSTER_DEUTEN . '/iu', $t)) === [],
    implode(', ', array_filter($ruecknahmen, fn($t) => !preg_match('/' . MUSTER_DEUTEN . '/iu', $t))));
