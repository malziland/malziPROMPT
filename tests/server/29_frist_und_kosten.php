<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 29

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/zaehler.php';

// ---------- Frist je Aufruf, Kosten-Konto, Ausweg und Ansagen der Seite ----------
echo "Frist je Aufruf, Reservierung vor jeder Anfrage, Ausweg bei „format“, Ansagen\n";
$vorlage19 = require "$wurzel/web/intern/einstellungen.vorlage.php";
$attr19 = sys_get_temp_dir() . '/pb-attrappe-' . bin2hex(random_bytes(4));
mkdir($attr19); $lauf_ordner[] = $attr19;
copy(TESTS . '/mistral_attrappe.php', "$attr19/index.php");
[$pa19, $attr19_url] = server($attr19);
$attr19_url = str_replace('/api.php', '/index.php', $attr19_url);
$mistral19 = function (array $mehr) use ($attr19_url): string {
    $o = kopie_mit(['schein_ki' => false, 'anbieter' => 'mistral', 'mistral_eu' => false, 'mistral_url' => $attr19_url, 'herkunft_tageslimit_eur' => 0] + $mehr);
    file_put_contents("$o/intern/schluessel_mistral.php", SCHLUESSELDATEI_MISTRAL);
    return $o;
};
$aufrufe19 = fn() => strlen((string)@file_get_contents("$attr19/bildschirme"));
// Anfragen 1 bis 3 wie die Seite, dann Anfrage 4 mit eigenem Text: gibt Status, Antwort, Dauer der Anfrage 4 und die Zahl der KI-Aufrufe dafür
$anfrage4 = function (string $url, string $text4) use ($aufrufe19): array {
    $g = vier_anfragen($url, 'präsentation englisch');
    $v = [...array_slice($g['verlauf'], 0, 6), ['role' => 'user', 'content' => $text4]];
    $vorher = $aufrufe19();
    $t = microtime(true);
    [$s, $d] = anfrage($url, ['nachrichten' => $v, 'siegel' => array_slice($g['siegel'], 0, 3)]);
    return [$s, $d, microtime(true) - $t, $aufrufe19() - $vorher];
};
$o = $mistral19([]); [$p19, $url] = server($o);
[$s, $d, , $n] = $anfrage4($url, "Gewählt:\nFORM: Folien. attrappe weich");
$zj = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Nachfrage nach nicht prüfbaren Vorschlägen: eigene KI-Anfrage (2 Aufrufe), Kosten verbucht, Reservierungen ganz aufgelöst',
    $s === 200 && $n === 2 && abs($zj['tag']['eur'] - $zj['tag']['antworten'] * $soll - $soll) < 0.001, "Status $s, $n Aufrufe, " . json_encode($zj['tag']));
proc_terminate($p19);
// Tageslimit trägt die erste Antwort von Anfrage 4, aber keine weitere Reservierung: Die Nachfrage unterbleibt, die erste Antwort gilt
$o = $mistral19(['tageslimit_eur' => 4.5 * $soll]); [$p19, $url] = server($o); // vier_anfragen() verbraucht 4 × $soll
[$s, $d, , $n] = $anfrage4($url, "Gewählt:\nFORM: Folien. attrappe weich");
$zj = json_decode((string)file_get_contents("$o/intern/daten/zaehler.json"), true);
pruefe('Nachfrage reserviert vorher: Trägt das Tageslimit ihre Obergrenze nicht, unterbleibt sie (1 Aufruf), die Antwort gilt trotzdem',
    $s === 200 && $n === 1 && isset($d['antwort']['passt_wenn']) && abs($zj['tag']['eur'] - 5 * $soll) < 0.001, "Status $s, $n Aufrufe, " . json_encode($zj['tag']));
proc_terminate($p19);
// Frist 4 s: Anfrage 4 braucht 2 s, für die Nachfrage bleibt nicht so viel, wie die erste Antwort brauchte
$o = $mistral19(['ki_frist_s' => 4]); [$p19, $url] = server($o);
[$s, $d, $dauer19, $n] = $anfrage4($url, "Gewählt:\nFORM: Folien. attrappe weich attrappe langsam");
pruefe('Frist je Aufruf: Die Nachfrage startet nur in der übrigen Zeit; der Aufruf bleibt in der Frist', $s === 200 && $n === 1 && $dauer19 < 4.5,
    sprintf('Status %d, %d Aufrufe, %.1f s', $s, $n, $dauer19));
$t = microtime(true);
[$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => 'attrappe haengt']]]);
$dauer19 = microtime(true) - $t;
pruefe('Frist je Aufruf: Hängt die KI, kommt nach der Frist „zu lange gebraucht“ (504 zeit), ohne zweiten Versuch über die Frist hinaus',
    $s === 504 && ($d['fehler'] ?? '') === 'zeit' && $dauer19 < 5.5, sprintf('Status %d, %.1f s, %s', $s, $dauer19, json_encode($d, JSON_UNESCAPED_UNICODE)));
proc_terminate($p19);
// Neuversuch nach unbrauchbarer Antwort (Entscheidung ablauf): dieselbe Anfrage genau einmal neu, bevor „Da ist etwas durcheinandergekommen“ kommt.
// (a) antwort_pruefen() scheitert („attrappe … wirr“), (b) nach antwort_waehlen() kein lesbarer AUFGABE-Knopf („attrappe … code“, mit der
// Mängel-Nachfrage dazwischen). Je Fall eine frische Kopie ohne Tageslimit: Kosten = Zahl der KI-Aufrufe × Preis einer Attrappen-Antwort.
// Das Fehlerprotokoll des Servers landet in einer Datei; darin nur Grund und Versuch, nie Text der Person oder der KI.
$neuversuch19 = function (string $idee, array $mehr = []) use ($mistral19, $aufrufe19): array {
    $o = $mistral19(['tageslimit_eur' => 0] + $mehr);
    [$p, $url] = server($o, 1, "$o/server.log");
    $vorher = $aufrufe19();
    [$s, $d] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => $idee]]]);
    $n = $aufrufe19() - $vorher;
    $eur = (float)(json_decode((string)@file_get_contents("$o/intern/daten/zaehler.json"), true)['tag']['eur'] ?? -1);
    $s2 = null; // die Antwort aus dem Neuversuch trägt ein gültiges Siegel: Anfrage 2 darauf geht durch
    if ($s === 200) {
        [$s2] = anfrage($url, ['nachrichten' => [['role' => 'user', 'content' => $idee], ['role' => 'assistant', 'content' => $d['inhalt'] ?? null],
            ['role' => 'user', 'content' => "Gewählt:\nAUFGABE: x"]], 'siegel' => [$d['siegel'] ?? '']]);
    }
    proc_terminate($p);
    usleep(100000);
    return [$s, $d, $n, $eur, (string)@file_get_contents("$o/server.log"), $s2];
};
$ohne_text19 = fn(string $log) => !str_contains($log, 'Vulkan') && !str_contains($log, 'Geheimwort') && !str_contains($log, 'Inflation') && !str_contains($log, 'Lernkarten')
    && !str_contains($log, 'Folien');
$durcheinander19 = fn(int $s, ?array $d) => $s === 502 && ($d['fehler'] ?? '') === 'ki' && ($d['meldung'] ?? '') === 'Da ist etwas durcheinandergekommen. Versuch es nochmal.';
[$s, $d, $n, $eur, $log, $s2] = $neuversuch19('Geheimwort Vulkanreferat attrappe einmal wirr');
pruefe('Neuversuch (a): erste Antwort unbrauchbar, zweite gut → 200 mit der zweiten, 2 KI-Aufrufe, beide abgerechnet, Siegel gültig, Protokoll nur Grund',
    $s === 200 && array_column($d['antwort']['aufgabe']['vorschlaege'] ?? [], 'knopf') === ['Folien', 'Handout', 'Sprechtext'] && $n === 2 && abs($eur - 2 * $soll) < 0.001
    && $s2 === 200 && str_contains($log, 'malziPROMPT: Antwort unbrauchbar (') && str_contains($log, ', zweiter Versuch') && !str_contains($log, 'gescheitert') && $ohne_text19($log),
    "Status $s/$s2, $n Aufrufe, $eur € | $log");
[$s, $d, $n, $eur, $log] = $neuversuch19('Geheimwort Vulkanreferat attrappe immer wirr');
pruefe('Neuversuch (a): beide Antworten unbrauchbar → 502 „durcheinandergekommen“ wie bisher, kein dritter Versuch (2 Aufrufe), beide abgerechnet, Protokoll ohne Text',
    $durcheinander19($s, $d) && $n === 2 && abs($eur - 2 * $soll) < 0.001 && str_contains($log, ', zweiter Versuch gescheitert') && $ohne_text19($log),
    "Status $s, $n Aufrufe, $eur € | $log");
[$s, $d, $n, $eur, $log, $s2] = $neuversuch19('Geheimwort Vulkanreferat attrappe einmal code');
pruefe('Neuversuch (b): nach Nachfrage und Wahl kein lesbarer AUFGABE-Knopf, Neuversuch gut → 200 (erste, Nachfrage, Neuversuch: 3 Aufrufe, alle abgerechnet)',
    $s === 200 && array_column($d['antwort']['aufgabe']['vorschlaege'] ?? [], 'knopf') === ['Folien', 'Handout', 'Sprechtext'] && $n === 3 && abs($eur - 3 * $soll) < 0.001
    && $s2 === 200 && str_contains($log, 'malziPROMPT: Antwort unbrauchbar (keine lesbaren Vorschläge aufgabe), zweiter Versuch') && !str_contains($log, 'gescheitert') && $ohne_text19($log),
    "Status $s/$s2, $n Aufrufe, $eur € | $log");
[$s, $d, $n, $eur, $log] = $neuversuch19('Geheimwort Vulkanreferat attrappe immer code');
pruefe('Neuversuch (b): auch der Neuversuch ohne lesbaren Knopf → 502 wie bisher, kein dritter Versuch (je Versuch Antwort und Nachfrage: 4 Aufrufe, alle abgerechnet)',
    $durcheinander19($s, $d) && $n === 4 && abs($eur - 4 * $soll) < 0.001
    && str_contains($log, 'malziPROMPT: Antwort unbrauchbar (keine lesbaren Vorschläge aufgabe), zweiter Versuch gescheitert') && $ohne_text19($log),
    "Status $s, $n Aufrufe, $eur € | $log");
// Frist 4 s, die erste Antwort braucht 2 s: Für den Neuversuch bleibt nicht so viel, wie sie brauchte
$t = microtime(true);
[$s, $d, $n, $eur, $log] = $neuversuch19('Geheimwort Vulkanreferat attrappe immer wirr attrappe langsam', ['ki_frist_s' => 4]);
pruefe('Neuversuch: ohne genug Zeit kein Neuversuch (1 Aufruf), 502 wie bisher, in der Frist, Protokoll nennt den Grund',
    $durcheinander19($s, $d) && $n === 1 && abs($eur - $soll) < 0.001 && microtime(true) - $t < 4.5 + 1
    && str_contains($log, 'malziPROMPT: Antwort unbrauchbar (') && str_contains($log, 'kein zweiter Versuch (Frist oder Limit)') && $ohne_text19($log),
    "Status $s, $n Aufrufe, $eur € | $log");
$o = $mistral19(['ki_frist_s' => 10 * $vorlage19['ki_frist_s']]);
pruefe('Frist (Code-Prüfung): einstellungen.php kann die Frist nur kürzen, die Vorlage begrenzt sie, denn die Seite wartet nur so lange, wie die Vorlage sagt',
    str_contains($server_quelle, 'min((int)($einst[$name] ?? 0) ?: PHP_INT_MAX, (int)einstellungen_vorlage()[$name])')
    && str_contains($server_quelle, "\$frist = frist_setzen(\$einstellungen, 'ki_frist_s');") && str_contains($server_quelle, "\$frist = frist_setzen(\$einst, 'ki_frist_schluss_s');"));
// Entscheidung ki-anbieter: Haiku 5.5 brauchte bei einer Zuordnung bis 7.375 Ausgabe-Token (6.518 davon Denken) und bis 29,4 s; mit 1.500 Token blieb
// in 40 von 40 Zuordnungen nichts für den Prompt übrig, mit 18 s liefen 4 von 20 in die Zeitgrenze. Wer die Grenzen senkt, misst vorher neu.
pruefe('Grenzen der Zuordnung (Entscheidung ki-anbieter): ZUORDNEN_AUSGABE_TOKEN mindestens 8000, ZUORDNEN_ZEIT_S mindestens 30',
    ZUORDNEN_AUSGABE_TOKEN >= 8000 && ZUORDNEN_ZEIT_S >= 30, ZUORDNEN_AUSGABE_TOKEN . ' Token, ' . ZUORDNEN_ZEIT_S . ' s');
pruefe('Frist des Schlusses (Entscheidung ki-anbieter): Platz für zwei ganze Zuordnungen und 2 s Prüfung; die Seite wartet dabei höchstens 75 s',
    $vorlage19['ki_frist_schluss_s'] >= 2 * ZUORDNEN_ZEIT_S + 2 && $vorlage19['ki_frist_schluss_s'] + SEITE_LUFT_S <= 75 && $vorlage19['ki_frist_schluss_s'] > $vorlage19['ki_frist_s'],
    "ki_frist_schluss_s {$vorlage19['ki_frist_schluss_s']}");
proc_terminate($pa19);
exec('pkill -f ' . escapeshellarg('127.0.0.1:' . parse_url($attr19_url, PHP_URL_PORT))); // die schlafende Attrappe mit beenden
// Kein Aufruf und keine Anfrage ohne Grenze: weder im Server noch auf der Seite
$seite19 = (string)file_get_contents("$paket/index.html");
pruefe('Server: keine feste Zeitgrenze mehr neben der Frist (kein 150, kein BAU_FRIST_S), jede KI-Anfrage bekommt die übrige Zeit',
    !preg_match('/\b150\b/', $server_quelle) && !str_contains($server_quelle, 'BAU_FRIST_S') && !defined('BAU_FRIST_S')
    && str_contains($server_quelle, '$r = $einmal(frist_rest($frist));') && str_contains($server_quelle, "ki_einmal(['nachrichten' => \$n2] + \$ki, \$auftrag['schema'], \$sek, MISTRAL_TEMPERATUR)"));
pruefe('Seite: Wartegrenze = Frist der Vorlage + SEITE_LUFT_S, für jede Anfrage an api.php; danach „Nochmal versuchen“',
    str_contains($seite19, 'const KI_WARTEN_MS=' . ($vorlage19['ki_frist_s'] + SEITE_LUFT_S) * 1000 . ';')
    && substr_count($seite19, "fetch('api.php'") === 1 && str_contains($seite19, 'animation:fuellen ' . ($vorlage19['ki_frist_s'] + SEITE_LUFT_S) . 's')
    && str_contains($seite19, 'Nochmal versuchen') && str_contains($seite19, "nochmalLos=aendern?null:()=>{s.schritt=vor;s.hinweis='';merken();nochmal()}"));
pruefe('Seite (Entscheidung ki-anbieter): Der Schluss wartet ki_frist_schluss_s + SEITE_LUFT_S, nur der Aufruf mit den Zuordnungen',
    str_contains($seite19, 'const KI_WARTEN_SCHLUSS_MS=' . ($vorlage19['ki_frist_schluss_s'] + SEITE_LUFT_S) * 1000 . ';')
    && substr_count($seite19, 'KI_WARTEN_SCHLUSS_MS') === 3 && str_contains($seite19, 'code:code()},l.stopp.signal,KI_WARTEN_SCHLUSS_MS);'));
// Balken der Wartekarte beim Schluss: läuft so lange, wie die Seite wartet (dieselbe Konstante), nicht die kürzere Dauer aus dem CSS.
// Alle anderen Anfragen behalten die Dauer aus dem CSS (ki_frist_s + SEITE_LUFT_S).
preg_match('/ladeAnzeige\(([^;]*?)\);\s*const \{antwort:a\}=await api\(\{nachrichten:\[\.\.\.s\.verlauf[^;]*?,l\.stopp\.signal,(\w+)\);/', $seite19, $balken19);
pruefe('Seite (Entscheidung ki-anbieter): Der Balken beim Schluss läuft so lange wie die Wartegrenze des Schlusses (KI_WARTEN_SCHLUSS_MS), sonst die Dauer aus dem CSS',
    ($balken19[2] ?? '') === 'KI_WARTEN_SCHLUSS_MS' && str_ends_with($balken19[1] ?? '', ',' . $balken19[2])
    && str_contains($seite19, "function ladeAnzeige(text,unten,ms){")
    && str_contains($seite19, "if(ms) k.querySelector('.balken i').style.animationDuration=(ms/1000)+'s'")
    && substr_count($seite19, 'ladeAnzeige(') === 5 && substr_count($seite19, 'KI_WARTEN_SCHLUSS_MS);') === 2,
    json_encode($balken19, JSON_UNESCAPED_UNICODE));
pruefe('Seite: Fehlerart „format“ ist keine Sackgasse: Stand verwerfen, Klasse bleibt, weiter bei der Idee mit Hinweis',
    str_contains($seite19, "if(art==='format'){const t=s?s.idee:anzeige, k=s?s.ideeKnopf:!!knopf;zurIdee(t,k,SATZ_NEU);return null}")
    && (bool)preg_match('/function zurIdee\(t,knopf,warnung\)\{\s*s=null;k2Weg\(\);vergessen\(\);/', $seite19));
pruefe('Seite: kaputter gespeicherter Stand führt nicht zur leeren Seite (try/catch beim Start, Stand verwerfen)',
    str_contains($seite19, 'try{if(s.prompt)fertig();else naechster().') && str_contains($seite19, '.catch(kaputt)}catch(_){kaputt()}}'));
pruefe('Seite: Live-Regionen für Warten, neue Frage und Fehler; Wartekarte ohne eigene Region; Klicksperre nach jedem Bildschirmwechsel',
    str_contains($seite19, 'id="ansage" role="status" aria-live="polite"') && str_contains($seite19, 'id="alarm" role="alert" aria-live="assertive"')
    && !str_contains($seite19, 'class="wartekarte" role="status"') && str_contains($seite19, "ansagen('Ich bau das ein. '")
    && str_contains($seite19, 'gesperrtBis=performance.now()+KLICKSPERRE_MS') && str_contains($seite19, "ansagen('Prompt kopiert.')"));
$kontrast = function (string $a, string $b): float {
    $l = function (string $h): float { $c = array_map(fn($i) => hexdec(substr($h, $i, 2)) / 255, [1, 3, 5]);
        $c = array_map(fn($x) => $x <= 0.03928 ? $x / 12.92 : (($x + 0.055) / 1.055) ** 2.4, $c); return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2]; };
    [$x, $y] = [$l($a), $l($b)];
    return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
};
preg_match('/\.sticker\{[^}]*background:(#[0-9a-f]{6});color:(#[0-9a-f]{6})/', $seite19, $st);
preg_match('/\.grossfeld\{[^}]*background:(#[0-9a-f]{6})/', $seite19, $gf);
preg_match('/\.grossfeld::placeholder\{color:(#[0-9a-f]{6})\}/', $seite19, $ph);
pruefe('Kontrast (WCAG AA, 4,5:1): Sticker-Schrift und Platzhalter', isset($st[2], $gf[1], $ph[1]) && $kontrast($st[2], $st[1]) >= 4.5 && $kontrast($ph[1], $gf[1]) >= 4.5,
    json_encode([$st, $gf[1] ?? null, $ph[1] ?? null]));
