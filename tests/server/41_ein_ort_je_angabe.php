<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 41

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';

// ---------- n4 (Entscheidung passt-wenn): PASST WENN prüft Inhalt, eine Angabe hat einen Ort, Sprache an einem Ort ----------
// Je Grundsatz ein Fall, der greifen muss, und einer, der nicht greifen darf. Erfundene Sätze.
echo "\nn4: PASST WENN mit Inhalt, gedeckte Doppelung, Sprache\n";
$n4k = fn(string $inhalte, string $stichwort = 'irland') => implode(' ', ["KLASSE: x\nIDEE: blog post englisch austausch",
    "Gewählt:\nAUFGABE: Schreib mir einen Blog-Post über meinen Austausch.\nSTICHWORT (Antwort auf „In welches Land ging dein Austausch?“): $stichwort",
    "Gewählt:\nINHALTE: $inhalte\nWAS ICH SCHON KANN ODER HABE: keine Angabe\nWO ICH HÄNGE: keine Angabe\nWOZU: Ich veröffentliche ihn.",
    "Gewählt:\nFORM: Einleitung, dann die Themen nacheinander"]);
$n4p = fn(array $knoepfe) => ['passt_wenn' => ['frage' => 'Woran erkennst du einen passenden Blog-Post?', 'betont' => 'erkennst', 'warum' => 'Dann prüft die KI.',
    'vorschlaege' => array_map(fn($k) => ['knopf' => $k, 'satz' => "$k."], $knoepfe), 'empfohlen' => false]];
$n4m = fn(array $knoepfe, string $kontext) => array_values(array_filter(antwort_maengel($n4p($knoepfe), passt_schema(), $kontext, $kontext), fn($m) => str_contains($m, 'gewählte Sache')));
$n4formal = ['Der Blog-Post ist etwa 250 Wörter lang', 'Es gibt einen Abschnitt über die Schule in Irland', 'Der Blog-Post endet mit einem Fazit'];
$n4inhalt = ['Der Blog-Post ist etwa 250 Wörter lang', 'Es gibt einen Abschnitt über die Schule in Irland', 'Die Gastfamilie kommt in einem Absatz vor'];
$n4kx = $n4k('Meine Gastfamilie, Die Schule in Irland, Ausflüge und Reisen');
pruefe('n4 PASST WENN: die gewählten Sachen kommen aus den Zeilen der Seite (Inhalte je Komma, Antwort auf die Lücke ohne die nächste Nachricht), ohne „keine Angabe“',
    passt_sachen($n4kx) === ['Meine Gastfamilie', 'Die Schule in Irland', 'Ausflüge und Reisen', 'irland'], json_encode(passt_sachen($n4kx), JSON_UNESCAPED_UNICODE));
$n4drei = ['Der Blog-Post ist etwa 250 Wörter lang', 'Der Blog-Post endet mit einem Fazit', 'Jeder Absatz hat eine Überschrift'];
pruefe('n4 PASST WENN greift : drei Vorschläge ohne gewählte Sache sind ein Mangel am letzten; er löst die neue Anfrage aus und streicht nichts',
    $n4m($n4drei, $n4kx) === ['passt_wenn 3: prüft keine gewählte Sache; höchstens ein Prüfpunkt ist formal, mindestens 1 prüft, wie die Antwort bei einem gewählten Inhalt, der Antwort auf die Lücke oder der Lage hilft']
    && maengel_neu_fragen($n4m($n4drei, $n4kx))
    && count(antwort_absichern(antwort_glaetten($n4p($n4drei)), passt_schema(), $n4kx, $n4kx)['passt_wenn']['vorschlaege']) === 3,
    json_encode($n4m($n4drei, $n4kx), JSON_UNESCAPED_UNICODE));
pruefe('n4 PASST WENN greift nicht (der Server prüft nur Struktur, keine Wortregel): ein Vorschlag mit gewählter Sache reicht, die anderen dürfen die Wirkung prüfen; die Antwort auf die Lücke zählt als Sache',
    $n4m($n4formal, $n4kx) === [] && $n4m($n4inhalt, $n4kx) === []
    && $n4m(['Der Blog-Post ist etwa 250 Wörter lang', 'Der Blog-Post endet mit einem Fazit', 'Ein Ausflug in Irland ist beschrieben'], $n4k('Meine Gastfamilie')) === []);
pruefe('n4 PASST WENN (vorbeugend, im Ablauf ist INHALTE nie die letzte Zeile): das „Gewählt:“ der nächsten Nachricht gehört zu keiner Sache',
    passt_sachen("Gewählt:\nINHALTE: Big Ben Gewählt:\nFORM: Folien") === [] && passt_sachen("Gewählt:\nINHALTE: Der Tower Gewählt:\nFORM: Folien") === ['Der Tower']);
pruefe('n4 PASST WENN: ohne gewählte Sache entfällt die Prüfung, mit einer greift sie',
    $n4m($n4drei, $n4k('keine Angabe', 'noch offen, die Person weiß es noch nicht')) === []
    && count($n4m($n4drei, $n4k('Meine Gastfamilie', 'noch offen, die Person weiß es noch nicht'))) === 1);
$n4w = $gw(['klasse' => klassenwahl_wert('AHS', 5)]);
$n4zw = fn(array $x) => (array)zuordnung_glaetten($gz($x), $n4w);
$n4wo = 'Gib mir eine Liste mit kurzen Sätzen. Berücksichtige, dass ich am Wochenende mehr Zeit habe.';
pruefe('n4 Doppelung greift: ein FORM-Satz, den ein Satz der Lage ganz deckt, fällt beim Glätten weg (Lage gehört in den HINTERGRUND); keine Meldung, kein zweiter Versuch',
    $n4zw(['lage' => 'Am Wochenende habe ich mehr Zeit.', 'form' => $n4wo])['form'] === 'Gib mir eine Liste mit kurzen Sätzen.'
    && $n4zw(['lage' => 'Am Wochenende habe ich mehr Zeit.', 'form' => $n4wo])['lage'] === 'Am Wochenende habe ich mehr Zeit.'
    && zuordnung_doppelt($n4zw(['lage' => 'Am Wochenende habe ich mehr Zeit.', 'form' => $n4wo]), $n4w) === [],
    json_encode($n4zw(['lage' => 'Am Wochenende habe ich mehr Zeit.', 'form' => $n4wo]), JSON_UNESCAPED_UNICODE));
pruefe('n4 Doppelung greift nicht: ein Satz mit einem Wort, das der andere nicht hat, bleibt; FORM wird nie leer gestrichen',
    str_contains($n4zw(['lage' => 'Am Wochenende habe ich mehr Zeit.', 'form' => 'Gib mir eine Liste mit kurzen Sätzen. Berücksichtige, dass ich am Wochenende mehr Zeit für Übungen habe.'])['form'], 'Übungen')
    && $n4zw(['lage' => 'Am Wochenende habe ich mehr Zeit.', 'form' => 'Berücksichtige, dass ich am Wochenende mehr Zeit habe.'])['form'] === 'Berücksichtige, dass ich am Wochenende mehr Zeit habe.');
$n4wz = ['wozu' => 'Ich halte die Rede bei der Abschlussfeier der 4. Klasse.', 'lage' => 'Die Rede ist für die Abschlussfeier der 4. Klasse.'];
pruefe('n4 Doppelung: ein Satz der Lage, den das WOZU ganz deckt, fällt weg; der feste Satz des Servers bleibt im HINTERGRUND',
    $n4zw($n4wz)['lage'] === '' && str_contains(zuordnung_prompt($n4w, $n4zw($n4wz)), 'Ich gehe in Österreich in die 9. Schulstufe (5. Klasse AHS).'));
pruefe('n4 Doppelung greift nicht: ohne festen Satz und ohne Stoff wird die Lage nie leer gestrichen; eine abweichende Zahl schützt den Satz',
    ((array)zuordnung_glaetten($gz($n4wz + ['stoff' => []]), $gw(['klasse' => ''])))['lage'] === 'Die Rede ist für die Abschlussfeier der 4. Klasse.'
    && $n4zw(['wozu' => 'Ich halte die Rede bei der Abschlussfeier der 4. Klasse.', 'lage' => 'Die Rede ist für die Abschlussfeier der 3. Klasse.'])['lage'] === 'Die Rede ist für die Abschlussfeier der 3. Klasse.',
    json_encode((array)zuordnung_glaetten($gz($n4wz + ['stoff' => []]), $gw(['klasse' => ''])), JSON_UNESCAPED_UNICODE));
pruefe('n4 Doppelung: der Gegenstand der AUFGABE ist Bezug („Die Aufgaben …“ wiederholt nur den Stoff), die AUFGABE selbst wird nie gestrichen',
    $n4zw(['aufgabe' => 'Erstell mir Übungsaufgaben zu Bewegungen.', 'stoff' => ['Gleichförmige Bewegung', 'Weg-Zeit-Diagramm'],
        'form' => 'Gib mir 8 Übungsaufgaben. Die Aufgaben sollen gleichförmige Bewegung und Weg-Zeit-Diagramme enthalten.'])['form'] === 'Gib mir 8 Übungsaufgaben.'
    && $n4zw(['aufgabe' => 'Erstell mir Übungsaufgaben zu Bewegungen.', 'stoff' => ['Gleichförmige Bewegung', 'Weg-Zeit-Diagramm'],
        'form' => 'Gib mir 8 Übungsaufgaben. Die Aufgaben sollen gleichförmige Bewegung und Weg-Zeit-Diagramme enthalten.'])['aufgabe'] === 'Erstell mir Übungsaufgaben zu Bewegungen.');
$n4sw = $gw(['klasse' => klassenwahl_wert('HAK', 3), 'idee' => 'blog post englisch austausch', 'aufgabe' => 'Schreib mir einen Blog-Post über meinen Austausch.',
    'hintergrund_satz' => 'Der Blog-Post ist auf Englisch.', 'inhalte' => ['Meine Gastfamilie'], 'stichwort' => 'irland', 'stichwort_frage' => 'In welches Land?']);
$n4sz = fn(array $x) => (array)zuordnung_glaetten($gz($x + ['aufgabe' => 'Schreib mir einen Blog-Post über meinen Austausch in Irland.', 'stoff' => ['Meine Gastfamilie']]), $n4sw);
pruefe('n4 Sprache: steht sie in Lage und FORM, fällt der Satz der Lage weg, der außer der Sprache nur den Gegenstand nennt; die Sprache bleibt in FORM',
    $n4sz(['lage' => 'Ich war eine Woche dort. Der Blog-Post ist auf Englisch.', 'form' => 'Der Text ist etwa 250 Wörter lang und auf Englisch.'])['lage'] === 'Ich war eine Woche dort.'
    && sprache_verloren($n4sw, zuordnung_prompt($n4sw, $n4sz(['lage' => 'Ich war eine Woche dort. Der Blog-Post ist auf Englisch.', 'form' => 'Der Text ist etwa 250 Wörter lang und auf Englisch.']))) === []);
pruefe('n4 Sprache: steht sie nur im HINTERGRUND, ist sie da (kein Mangel) und bleibt; „Es ist für Spanisch.“ nennt das Fach und bleibt',
    sprache_verloren($n4sw, zuordnung_prompt($n4sw, $n4sz(['lage' => 'Der Blog-Post ist auf Englisch.', 'form' => 'Der Text ist etwa 250 Wörter lang.']))) === []
    && $n4sz(['lage' => 'Der Blog-Post ist auf Englisch.', 'form' => 'Der Text ist etwa 250 Wörter lang.'])['lage'] === 'Der Blog-Post ist auf Englisch.'
    && sprache_doppelt(['lage' => 'Es ist für Englisch.', 'form' => 'Schreib alles auf Englisch.', 'aufgabe' => 'Schreib mir einen Blog-Post.', 'stoff' => []], $n4sw) === null);
