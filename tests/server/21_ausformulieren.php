<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 21

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zuordnung.php';
require TESTS . '/hilfen/beispiele/ausformuliert.php';

// ---------- Zuordnen und Ausformulieren (Entscheidung ablauf) ----------
echo "Zuordnen und Ausformulieren\n";
$zs18 = zuordnen_system((string)file_get_contents("$wurzel/prompts/zuordnen.txt"));
pruefe('Anweisung: Zuordnen und Ausformulieren, Mindestzahl der Prüfpunkte aus einer Quelle, Handwerk statt Inhalt',
    str_contains($zs18, 'SO FORMULIERST DU AUS') && str_contains($zs18, 'mindestens ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte') && !str_contains($zs18, '{PASST_MIN}')
    && str_contains($zs18, 'Handwerk ordnet nur') && str_contains(zuordnen_schema()['properties']['passt_wenn']['description'], 'mindestens ' . ZUORDNUNG_PASST_MIN)
    && str_contains(BAUSTEIN_DEFINITION['FORM']['hinein'], 'der Aufbau, der aus der Aufgabe folgt'));
$e18 = zuordnung_ablauf($w18, 'englisch schularbeit', $k18, $fake([$z18]), microtime(true) + 30);
pruefe('Ausformuliert: Gegenstand statt „den Stoff“, Aufbau in ganzen Sätzen, abgeleitete Prüfpunkte: kein Mangel, kein Befund, eine Anfrage',
    zuordnung_maengel((array)zuordnung_glaetten($z18, $w18), $w18, $k18) === [] && $e18['fassung'] === 'zuordnung1' && $e18['maengel'] === [] && count($e18['schritte']) === 1,
    json_encode([$e18['fassung'], $e18['maengel']], JSON_UNESCAPED_UNICODE));
pruefe('Ausformuliert: erfundene Zahl, Grenze oder Verneinung wird weiter verworfen',
    zuordnung_hart(zuordnung_maengel((array)zuordnung_glaetten(['form' => $z18['form'] . ' Gib mir 5 Übungsaufgaben.'] + $z18, $w18), $w18, $k18)) === ['neue Zahl (5)']
    && zuordnung_hart(zuordnung_maengel((array)zuordnung_glaetten(['form' => $z18['form'] . ' Verwende keine Fachwörter.'] + $z18, $w18), $w18, $k18)) === ['„nicht/kein/ohne“ dazugekommen']);
pruefe('Ausformuliert: Platz für Handwerk, aber aufgebläht bleibt ein Mangel',
    !in_array('viel länger als die Eingaben', zuordnung_maengel((array)zuordnung_glaetten($z18, $w18), $w18, $k18), true)
    && in_array('viel länger als die Eingaben', zuordnung_maengel((array)zuordnung_glaetten(['form' => $z18['form'] . ' Erklär ' . str_repeat('sehr ', 200) . 'genau.'] + $z18, $w18), $w18, $k18), true));
pruefe('Verneinung der Person umgangen („ohne Lösungen“, dann „Lösungen am Ende“) ist hart; eine Verneinung in der Lage nicht',
    zuordnung_hart(zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Gib mir 10 Übungen, keine Lösungen. Stell die Lösungen ans Ende.'] + $z14v, $w14), $w14, $k14))
        === ['„nicht/kein/ohne“ umgangen („Lösungen“)']
    && zuordnung_maengel((array)zuordnung_glaetten($z14v, $w14), $w14, $k14) === []
    && zuordnung_maengel((array)zuordnung_glaetten(['passt_wenn' => ['Es sind 10 Übungen.', 'Jede Übung zeigt das Kürzen von Brüchen Schritt für Schritt.', 'Die Übungen behandeln das Addieren von Brüchen.']] + $z14v, $w14), $w14, $k14) === [],
    json_encode(zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Gib mir 10 Übungen, keine Lösungen. Stell die Lösungen ans Ende.'] + $z14v, $w14), $w14, $k14), JSON_UNESCAPED_UNICODE));
$w14k = ['form' => 'Vorne eine Frage, hinten die Antwort.', 'passt_wenn' => ['Keine Frage lässt sich nur mit Ja oder Nein beantworten.']] + $w14;
$z14k = ['form' => 'Schreib vorne eine Frage und hinten die Antwort.', 'passt_wenn' => ['Keine Frage lässt sich nur mit Ja oder Nein beantworten.']] + $z14v;
$w14b4 = ['form' => 'Ohne Lösungen.', 'passt_wenn' => ['Die Lösungen sind kurz.']] + $w14;
$w14b1 = ['form' => 'Ohne Beispiele aus dem Sport. Gib Beispiele aus dem Alltag.', 'passt_wenn' => []] + $w14;
$w14l = ['form' => 'Keine Lösungen.', 'passt_wenn' => ['Keine Frage lässt sich nur mit Ja oder Nein beantworten.']] + $w14;
pruefe('Schränkt die Verneinung der Person nur eine Eigenschaft ein („Keine Frage nur mit Ja oder Nein“) und nennt sie die Sache auch ohne Verneinung („Vorne eine Frage“), umgeht ein Satz ohne Verneinung nichts; eine Verneinung der Sache selbst („Ohne Lösungen“, „Ohne Beispiele aus dem Sport“) bleibt hart, auch wenn das Wort anderswo ohne Verneinung steht',
    preg_grep('/umgangen/u', zuordnung_maengel((array)zuordnung_glaetten($z14k, $w14k), $w14k, $k14)) === []
    && preg_grep('/umgangen/u', zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Stell die Lösungen ans Ende.'] + $z14k, $w14l), $w14l, $k14)) !== []
    && preg_grep('/umgangen/u', zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Gib mir keine Lösungen. Stell die Lösungen ans Ende.', 'passt_wenn' => ['Die Lösungen sind kurz.']] + $z14k, $w14b4), $w14b4, $k14)) !== []
    && preg_grep('/umgangen/u', zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Nimm keine Beispiele aus dem Sport, sondern aus dem Alltag. Bring Beispiele aus dem Sport am Ende.', 'passt_wenn' => []] + $z14k, $w14b1), $w14b1, $k14)) !== [],
    json_encode([zuordnung_maengel((array)zuordnung_glaetten($z14k, $w14k), $w14k, $k14), zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Gib mir keine Lösungen. Stell die Lösungen ans Ende.', 'passt_wenn' => ['Die Lösungen sind kurz.']] + $z14k, $w14b4), $w14b4, $k14), zuordnung_maengel((array)zuordnung_glaetten(['form' => 'Nimm keine Beispiele aus dem Sport, sondern aus dem Alltag. Bring Beispiele aus dem Sport am Ende.', 'passt_wenn' => []] + $z14k, $w14b1), $w14b1, $k14)], JSON_UNESCAPED_UNICODE));
$e18a = zuordnung_ablauf($w14o, 'brüche', $k14, $fake([$z14, $z14v]), microtime(true) + 30);
$e18b = zuordnung_ablauf($w14o, 'brüche', $k14, $fake([$z14]), microtime(true) + 30);
$e18c = zuordnung_ablauf($w14, 'brüche', $k14, $fake([$z14, $z14v]), microtime(true) + 30);
pruefe('Ohne Wahl bei PASST WENN sind zu wenige Prüfpunkte ein Befund (zweiter Versuch, nie hart); die ergänzte Fassung gilt, ohne sie die erste',
    zuordnung_passt_knapp($z14, $w14o) === ['PASST WENN: weniger als ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte'] && zuordnung_passt_knapp($z14v, $w14o) === []
    && zuordnung_hart(zuordnung_passt_knapp($z14, $w14o)) === [] && !zuordnung_verlust(zuordnung_passt_knapp($z14, $w14o))
    && $e18a['fassung'] === 'zuordnung2' && $e18a['maengel'] === [] && $e18b['fassung'] === 'zuordnung1' && $e18b['maengel'] === zuordnung_passt_knapp($z14, $w14o),
    json_encode([$e18a['fassung'], $e18a['maengel'], $e18b['fassung'], $e18b['maengel']], JSON_UNESCAPED_UNICODE));
pruefe('Mit einem gewählten Prüfpunkt ist PASST WENN vollständig (Entscheidung eckdaten-und-form): kein Befund „weniger als“, kein zweiter Versuch, die KI ergänzt nichts',
    zuordnung_passt_knapp($z14, $w14) === [] && zuordnung_passt_knapp($z14, [PASST_ANGEBOTEN => ['Es sind 10 Übungen']] + $w14) === []
    && $e18c['fassung'] === 'zuordnung1' && $e18c['maengel'] === [] && count($e18c['schritte']) === 1 && str_contains($e18c['prompt'], 'PASST WENN: Es sind 10 Übungen. ' . FIXSATZ_PRUEFEN),
    json_encode([$e18c['fassung'], $e18c['maengel'], $e18c['prompt']], JSON_UNESCAPED_UNICODE));
$nf18 = zuordnen_nachfrage([['role' => 'user', 'content' => 'x']], $z14, ['PASST WENN: weniger als 3 Prüfpunkte', '„nicht/kein/ohne“ umgangen („Lösungen“)'])[2]['content'];
pruefe('Rückmeldung: Prüfpunkte je benannter Sache aus Stoff oder Lage ohne neue Zahlen, Umgangenes herausnehmen oder verneinen',
    str_contains($nf18, 'Ergänze je einen Prüfpunkt zu einer benannten Sache aus Stoff oder Lage') && str_contains($nf18, 'ohne neue Zahlen oder Angaben') && str_contains($nf18, '„umgangen“: Die Person hat das ausgeschlossen'));
$sz18 = schein_zuordnung(zuordnen_eingabe($w14, 'mathe'));
$sz18o = schein_zuordnung(zuordnen_eingabe($w14o, 'mathe'));
$sz18a = schein_zuordnung(zuordnen_eingabe([PASST_ANGEBOTEN => ['Es sind 10 Übungen']] + $w14, 'mathe'));
pruefe('Schein-Zuordnung wie die Anweisung: getippte Punkte ausformuliert, angetippte nie (setzt der Server), ergänzt aus dem Stoff nur ohne Wahl',
    $sz18['passt_wenn'] === ['Es sind 10 Übungen'] && $sz18a['passt_wenn'] === []
    && $sz18o['passt_wenn'] === ['Die Antwort behandelt Brüche kürzen.', 'Die Antwort behandelt Brüche addieren.'],
    json_encode([$sz18['passt_wenn'], $sz18a['passt_wenn'], $sz18o['passt_wenn']], JSON_UNESCAPED_UNICODE));
// über den Server mit der Mistral-Attrappe
$attr18 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr18); $lauf_ordner[] = $attr18;
copy(TESTS . '/mistral_attrappe.php', "$attr18/index.php");
[$pa18, $attr18_url] = server($attr18);
$o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => str_replace('/api.php', '/index.php', $attr18_url), 'herkunft_tageslimit_eur' => 0, 'tageslimit_eur' => 0]);
file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
[$p18, $url] = server($o);
$g18 = vier_anfragen($url, 'brüche', $w14['klasse']); // Idee ohne Fach: die Attrappe nennt keins, Getipptes muss ankommen (Entscheidung nichts-geht-verloren)
$v18 = $g18['verlauf'];
$schluss18 = function (array $bau) use (&$url, $v18, $g18, $attr18, $w14): array {
    @unlink("$attr18/zuordnungen");
    [$s, $d] = anfrage($url, ['nachrichten' => [...$v18, ['role' => 'user', 'content' => json_encode($bau, JSON_UNESCAPED_UNICODE)]], 'siegel' => $g18['siegel'],
        'klasse' => $w14['klasse']]);
    return [$s, (string)($d['antwort']['prompt'] ?? ''), $d['antwort']['geschliffen'] ?? null, strlen((string)@file_get_contents("$attr18/zuordnungen"))];
};
$w18s = ['aufgabe' => 'Erstell mir Übungen zu Brüchen.', 'form' => 'Gib mir 10 Übungen, ohne Lösungen.'] + $w14;
[$s, $pz, $g, $nz] = $schluss18($w18s);
pruefe('Server (Entscheidung eckdaten-und-form): ein getippter Prüfpunkt wird ausformuliert, was die KI dazuschreibt, fällt weg; eine Anfrage', $s === 200 && $g === true && $nz === 1
    && str_contains($pz, 'PASST WENN: Es sind 10 Übungen. ' . FIXSATZ_PRUEFEN), "$s $nz $pz");
[$s, $pz, $g, $nz] = $schluss18(['passt_wenn' => ['Sprechtext']] + $w18s);
pruefe('Server (Entscheidung eckdaten-und-form): ein angetippter Vorschlag aus Anfrage 4 steht wörtlich in PASST WENN; die Kopie und die Zusätze der KI fallen weg',
    $s === 200 && $g === true && $nz === 1 && str_contains($pz, 'PASST WENN: Sprechtext. ' . FIXSATZ_PRUEFEN) && !str_contains($pz, 'Die Antwort behandelt'), "$s $nz $pz");
[$s, $pz, $g, $nz] = $schluss18(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe formuliert.'] + $w18s);
pruefe('Server: Aufbau in ganzen Sätzen (nur Handwerk) ist kein Befund, eine Anfrage', $s === 200 && $g === true && $nz === 1
    && str_contains($pz, 'zeig dann ein Beispiel Schritt für Schritt und schließ mit einer kurzen Zusammenfassung.'), "$s $nz $pz");
[$s, $pz, $g, $nz] = $schluss18(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe karg.'] + $w18s);
pruefe('Server: mit gewähltem Prüfpunkt gibt es keinen zweiten Versuch für die Zahl der Prüfpunkte', $s === 200 && $g === true && $nz === 1
    && str_contains($pz, 'PASST WENN: Es sind 10 Übungen. ' . FIXSATZ_PRUEFEN), "$s $nz $pz");
[$s, $pz, $g, $nz] = $schluss18(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe umgeht.'] + $w18s);
pruefe('Server (Entscheidung ablauf): umgangene Verneinung führt zum zweiten Versuch; bleibt sie, gilt die Zuordnung mit Befund, nie die zusammengesetzte Fassung',
    $s === 200 && $g === true && $nz === 2 && $pz !== prompt_bauen(['hintergrund_satz' => 'Ich verstehe das Kürzen nicht, attrappe umgeht.'] + $w18s), "$s $nz $pz");
proc_terminate($p18); proc_terminate($pa18);
