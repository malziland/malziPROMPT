<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 12

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/deutung.php';
require TESTS . '/hilfen/beispiele/konzept.php';
require TESTS . '/hilfen/beispiele/texte.php';

// ---------- Konzept-Lücken und Säuberung (Runde 20) ----------
echo "Konzept-Lücken und Säuberung\n";
$kp = fn(array $t) => konzept_maengel($t + ['AUFGABE' => 'Erstell mir einen Lernplan für Geschichte.', 'WOZU' => 'Für die Schularbeit.', 'HINTERGRUND' => '',
    'FORM' => 'Mit Lösungen.', 'PASST WENN' => 'Keine Fangfragen. ' . FIXSATZ_PRUEFEN]);
pruefe('Konzept-Lücken: Gegenprobe ohne Befund', $kp([]) === [], implode('; ', $kp([])));
pruefe('Konzept-Lücken: Ich-Satz mit Modalverb und Füllwort in FORM gehört in WOZU', (bool)preg_grep('/FORM: eigenes Tun gehört in WOZU/u', $kp(['FORM' => 'Mit Lösungen. Ich will eh selber üben.'])));
pruefe('Konzept-Lücken: Reihenfolge in der AUFGABE gehört in FORM', (bool)preg_grep('/AUFGABE: Aufbau gehört in FORM/u', $kp(['AUFGABE' => 'Erstell mir einen Lernplan für Geschichte, geordnet nach Tagen.'])));
pruefe('Konzept-Lücken: Frage an die KI und Erzählung in Klammern sind Gesprächsreste', (bool)preg_grep('/PASST WENN: Frage/u', $kp(['PASST WENN' => 'Keine Fangfragen. Kannst du die Einleitung gleich schreiben. ' . FIXSATZ_PRUEFEN]))
    && (bool)preg_grep('/PASST WENN: Erzählung/u', $kp(['PASST WENN' => 'Keine Fangfragen (herr mayer stellt immer welche). ' . FIXSATZ_PRUEFEN])));
pruefe('Konzept-Lücken: kurze Klammer und „z. B.“ bleiben (Gegenprobe)', $kp(['HINTERGRUND' => 'Es geht um Physik (Stromkreise).', 'FORM' => 'Mit Beispielen (z. B. aus dem Alltag oder der Schule).']) === []);
pruefe('Konzept-Lücken: wiederholter Satz fällt auf und wird beim Ordnen entfernt', (bool)preg_grep('/FORM: Wiederholung/u', $kp(['FORM' => 'Genau 20 Fragen. Genau 20 Fragen. Genau 20 Fragen.']))
    && bau_ordnen(['form' => 'Genau 20 Fragen. Genau 20 Fragen.'])['form'] === 'Genau 20 Fragen.');
pruefe('Konzept-Lücken: Jahreszahl ist keine Menge, „1500 Wörter“ schon', konzept_funde('Analysiere die Karikatur zur Revolution 1848 als Beispiel.', 'aufgabe') === []
    && konzept_funde('Schreib einen Aufsatz mit 1500 Wörtern.', 'aufgabe') !== []);
$p_leer = preg_replace('/PASST WENN: [^\n]*\n/u', 'PASST WENN: ' . FIXSATZ_PRUEFEN . "\n", prompt_bauen($basis));
pruefe('Lücke: PASST WENN nur mit dem festen Satz ist leer; mit Prüfpunkt nicht (Gegenprobe)', in_array('PASST WENN', prompt_luecken($p_leer), true) && prompt_luecken(prompt_bauen($basis)) === [], $p_leer);
pruefe('Deutung: eine Zahl im Schritt PASST WENN bleibt dort, im Schritt FORM nicht (Gegenprobe)', deuten_ziel('genau 20 fragen', 'passt_wenn', 'form') === '' && deuten_ziel('damit ich selber üben kann', 'form', '') === 'wozu');
pruefe('Feinschliff: Beugung („geschrieben“/„schreiben“) und Fürwort („welche“) zählen nicht als verloren', fein_stamm('geschrieben') === fein_stamm('schreiben') && preg_match(FEIN_FUELLWORT, 'welche') === 1
    && fein_stamm('lernplan') !== fein_stamm('lösung'));
$fr = deutung_pruefen($dt(['wahl' => [1], 'frage' => true, 'zusatz' => 'kannst du die einleitung gleich schreiben']), $af('passt_wenn', '1 kannst du die einleitung gleich schreiben'));
pruefe('Deutung: Frage mit Nummer: die Wahl gilt, der Fragetext wird kein Inhalt', is_array($fr) && $fr['wahl'] === [1] && $fr['zusatz'] === '', json_encode($fr, JSON_UNESCAPED_UNICODE));
$vl = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => '']), $af('form', '1 und dazu ein quiz über vulkane'));
$vg = deutung_pruefen($dt(['wahl' => [1], 'zusatz' => 'ein quiz über vulkane']), $af('form', '1 und dazu ein quiz über vulkane'));
// geändert (Blindsätze 4 und 5): fehlender Inhalt verwirft die Deutung nicht mehr, er wird aus der Eingabe angehängt
pruefe('Deutung: Inhaltswort der Eingabe weder in Wahl noch Zusatz wird angehängt; vollständig bleibt sie, wie sie ist (Gegenprobe)', is_array($vl) && str_contains($vl['zusatz'], 'quiz über vulkane')
    && is_array($vg) && $vg['zusatz'] === 'ein quiz über vulkane', json_encode([$vl, $vg], JSON_UNESCAPED_UNICODE));

pruefe('Säuberung: Erzählung in Klammern, Frage an die KI und „eh“ kommen nicht in den Zusatz; „z. B.“-Klammer bleibt (Gegenprobe)',
    deuten_zusatz_saeubern('keine fangfragen (herr mayer stellt immer welche)') === 'keine fangfragen' && deuten_zusatz_saeubern('1 kannst du die einleitung eh gleich schreiben', [1]) === ''
    && deuten_zusatz_saeubern('mit beispielen (z. B. aus dem alltag)') === 'mit beispielen (z. B. aus dem alltag)' && deuten_zusatz_saeubern('nur eh kurze sätze') === 'nur kurze sätze');

// Deutung prüft nur gegen Erfundenes; Gesprächsreste kommen nie in einen Baustein (Blindsätze 4 und 5, allgemeine Klassen)
$dp = fn($d, string $e, string $schritt = 'form') => deutung_pruefen($dt($d), $af($schritt, $e));
pruefe('Deutung: Gesprächswort jeder Sprache darf fehlen (Höflichkeit, Zustimmung, Ausruf, andere Schrift)', ($dp(['wahl' => [2]], '2 pls')['zusatz'] ?? null) === ''
    && ($dp(['wahl' => [1]], '1, evet')['zusatz'] ?? null) === '' && ($dp(['wahl' => [1]], '1, i guess')['zusatz'] ?? null) === '' && ($dp(['wahl' => [1, 3]], '1 und 3, спасибо')['zusatz'] ?? null) === ''
    && ($dp(['wahl' => [1]], '1, ok danke')['zusatz'] ?? null) === '');
pruefe('Deutung: Widerruf: nur der letzte Wille zählt, die widerrufene Nummer darf fehlen', ($dp(['wahl' => [2]], '3, ach nee 2')['wahl'] ?? null) === [2]
    && ($dp(['wahl' => [3]], '1, nee warte 3')['zusatz'] ?? null) === '' && ($dp(['zusatz' => 'doch keine tabelle, lieber stichpunkte'], 'doch keine tabelle, lieber stichpunkte')['zusatz'] ?? null) === 'stichpunkte');
pruefe('Deutung: ausgeschlossene Nummer („alle außer 2“) und Erzählung dürfen fehlen', ($dp(['wahl' => [1, 3]], 'alle außer 2')['wahl'] ?? null) === [1, 3]
    && ($dp(['wahl' => [1]], 'gestern hab ich verschlafen und musste rennen, 1')['zusatz'] ?? null) === '');
pruefe('Deutung: Erfundenes wird weiter verworfen (Gegenprobe)', $dp(['wahl' => [1], 'zusatz' => 'kürzer mit quiz'], '1 kürzer') === 'zusatz erfunden'
    && $dp(['wahl' => [4]], '1 kürzer') === 'wahl' && $dp(['wahl' => [1], 'zusatz' => 'kürzer 7'], '1 kürzer') === 'zusatz erfunden');
pruefe('Deutung: Erzählung im Zusatz der KI wird gesäubert', ($dp(['wahl' => [1], 'zusatz' => 'heute war ich müde, mit beispielen'], 'heute war ich müde, 1 mit beispielen')['zusatz'] ?? null) === 'mit beispielen');
pruefe('Deutung: im Schritt AUFGABE ohne Wahl bleibt der Zusatz in der AUFGABE, auch wenn er eine Menge nennt', ($dp(['zusatz' => 'ein quiz mit 10 fragen', 'baustein' => 'form'], 'ein quiz mit 10 fragen', 'aufgabe')['ziel'] ?? null) === ''
    && ($dp(['wahl' => [1], 'zusatz' => '10 fragen'], '1 und 10 fragen', 'wozu')['ziel'] ?? null) === 'form');
$er = fn(string $e, string $schritt = 'form') => deutung_ersatz($af($schritt, $e));
pruefe('Ersatz ohne KI: gültige Nummern ohne Widerrufenes und Ausgeschlossenes, gesäuberter Rest', $er('3, ach nee 2') === ['wahl' => [2], 'zusatz' => '', 'zurueck' => [], 'frage' => false, 'ziel' => '']
    && ($er('alle außer 2')['wahl'] ?? null) === [1, 3] && ($er('1 aber nur 5 seiten')['zusatz'] ?? null) === 'nur 5 seiten' && ($er('2 pls, danke')['zusatz'] ?? null) === ''
    && ($er('nee warte, lieber mit lösungen')['zusatz'] ?? null) === 'mit lösungen', json_encode([$er('3, ach nee 2'), $er('1 aber nur 5 seiten')], JSON_UNESCAPED_UNICODE));
pruefe('Ersatz ohne KI: allein stehende Ordnungszahlen sind Nummern, vor einem Wort gehören sie zur Sache', ($er('die erste')['wahl'] ?? null) === [1]
    && ($er('nimm die zweite und die dritte')['wahl'] ?? null) === [2, 3] && ($er('die letzte bitte')['wahl'] ?? null) === [3] && $er('the first')['wahl'] === [1] && $er('the first')['zusatz'] === ''
    && ($er('alle außer der letzten')['wahl'] ?? null) === [1, 2] && ($er('die erste, aber kürzer')['zusatz'] ?? null) === 'kürzer'
    && ($er('die erste stunde ist frei')['wahl'] ?? null) === [] && ($er('erst mal schauen')['wahl'] ?? null) === []
    // Review: verbundene Ordnungszahlen vor einem Hauptwort, nachgestellte und Daten sind Sache
    && array_filter(['erste und zweite stunde', 'für die zweite und dritte stunde', 'Weltkrieg, der zweite', 'weltkrieg der erste', 'test am ersten',
        'mathe zweite', 'karl der große und otto der erste'], fn($e) => ($er($e, 'aufgabe')['wahl'] ?? null) !== []) === []
    && ($er('den ersten und den dritten')['wahl'] ?? null) === [1, 3],
    json_encode([$er('die erste'), $er('die erste stunde ist frei')], JSON_UNESCAPED_UNICODE));
pruefe('Zusatz ohne Angabe („lieber was anderes“): kein Satz im Prompt, die Seite fragt nach; mit Gegenstand bleibt er (F3)',
    deuten_ohne_angabe('lieber was anderes') && deuten_ohne_angabe('etwas Wichtiges') && !deuten_ohne_angabe('was mit Vulkanen') && !deuten_ohne_angabe('weitere Beispiele')
    && !deuten_ohne_angabe('lieber Karteikarten') && array_filter(['genauer', '2 aber genauer', '1, aber konkreter', 'lieber allgemein', 'aktuelle',
        '1, aber anders erklärt', 'was anderes, mehr Bilder'], 'deuten_ohne_angabe') === [] // Eigenschaft oder Richtung der Antwort ist eine Angabe (Review)
    && ($er('2, vergiss das, lieber was anderes', 'inhalte')['frage'] ?? null) === true
    && ($er('2, vergiss das, lieber was anderes', 'inhalte')['zusatz'] ?? null) === '', json_encode($er('2, vergiss das, lieber was anderes', 'inhalte'), JSON_UNESCAPED_UNICODE));
pruefe('Wort aus zwei Buchstaben: als Kürzel in der Eingabe groß geschrieben eine Angabe („MS“, „IT“), klein Chat oder Bindewort („ka“, „ty“, „or“); bei durchgehender Großschreibung zählt die Schreibweise nicht (Review Nachtlauf)',
    !deuten_ohne_angabe('ms', 'MS, 1.') && !deuten_ohne_angabe('it', '3 IT') && deuten_ohne_angabe('ka', 'ka') && deuten_ohne_angabe('ty', '3 ty')
    && ($er('MS, 1.')['zusatz'] ?? null) === 'ms' && ($er('ka')['frage'] ?? null) === true && ($er('3 ty')['zusatz'] ?? null) === ''
    && ($er('1 or 2')['zusatz'] ?? null) === '' && ($er('3 aber auf EN')['zusatz'] ?? null) === 'auf en'
    && ($er('ICH WILL DIE 3 OB')['zusatz'] ?? null) === '' && ($er('DIE 3 KA')['zusatz'] ?? null) === '', // alles groß: Schreibweise sagt nichts
    json_encode([$er('MS, 1.'), $er('ka'), $er('3 ty'), $er('1 or 2'), $er('ICH WILL DIE 3 OB')], JSON_UNESCAPED_UNICODE));
pruefe('Sitemap ohne lastmod: ein von Hand gepflegtes Datum veraltet mit dem nächsten Commit (Nachtlauf)',
    !str_contains((string)file_get_contents("$wurzel/web/sitemap.xml"), 'lastmod') && substr_count((string)file_get_contents("$wurzel/web/sitemap.xml"), '<loc>') === 3);
pruefe('Steuerzeichen aus der KI (etwa „\\beta“ ungeschützt im JSON) entfernt der Server, bevor die Seite sie zurückschickt (Review P3)',
    !preg_match(STEUERZEICHEN, antwort_glaetten(['a' => json_decode('"mit \\beta"')])['a']));
pruefe('Ersatz ohne KI: bleibt nur Gespräch, fragt die Seite nach statt Rohtext zu nehmen', ($er('bin so nervös')['frage'] ?? null) === true
    && ($er('ok lol')['frage'] ?? null) === true);
pruefe('Vorfilter: Gesprächsreste ohne Signalwort gehen zur Deutung, sauberer Freitext nicht (Gegenprobe)', isset(eingabe_lokal('wozu', ['vorschlaege' => $vf], 'bin so nervös', false)['deuten'])
    && isset(eingabe_lokal('form', ['vorschlaege' => $vf], 'kann nimma', false)['deuten']) && isset(eingabe_lokal('form', ['vorschlaege' => $vf], 'voll schwer!!', false)['deuten'])
    && !isset(eingabe_lokal('form', ['vorschlaege' => $vf], 'Folien zum Klimawandel', false)['deuten']));
