<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 31

declare(strict_types=1);

require TESTS . '/hilfen/beispiele/schlusspruefung.php';

// ---------- Gemeinsame Begriffe der Prüfungen ----------
// Je Grundsatz ein Fall, der weiter gemeldet wird, und einer, der nicht mehr gemeldet wird. Erfundene Sätze.
pruefe('Gemeinsame Begriffe: die Grundfassung hat keinen Mangel', $gm($gz(), $gw()) === [], implode('; ', $gm($gz(), $gw())));
// Satzgrenze: eine Funktion, die Abkürzungen kennt; Listeneinträge enden wie ein Satz
pruefe('Satzgrenze: nach „ca.“, „z. B.“ und einer Ordnungszahl endet kein Satz, nach einem gewöhnlichen Punkt schon',
    text_saetze('Die Rede dauert ca. 5 Minuten. Danach kommt z. B. eine Frage zur 3. Etappe.') === ['Die Rede dauert ca. 5 Minuten.', 'Danach kommt z. B. eine Frage zur 3. Etappe.']
    && text_saetze("Erster Teil.\nZweiter Teil") === ['Erster Teil.', 'Zweiter Teil']);
pruefe('Satzgrenze: „ca. 5 Minuten“ ist kein Bruchstück in FORM, „20 Lernkarten.“ bleibt eins',
    zuordnung_form_bruch(['form' => 'Die Rede dauert ca. 5 Minuten.']) === [] && zuordnung_form_bruch(['form' => 'Schreib die Rede. 20 Lernkarten.']) !== []);
$w_l = $gw(['inhalte' => ['Was an Vulkanen gefährlich ist und was nicht', 'Wie Lava entsteht']]);
pruefe('Satzgrenze: ein Listeneintrag mit Verneinung am Ende greift nicht in den nächsten Eintrag; eine erfundene Verneinung bleibt gemeldet',
    $gm($gz(['stoff' => $w_l['inhalte']]), $w_l) === []
    && preg_grep('/^„nicht\/kein\/ohne“ dazugekommen|^Verneinung ohne Vorlage/u', $gm($gz(['stoff' => $w_l['inhalte'], 'form' => 'Gib mir eine Liste ohne Bilder.']), $w_l)) !== [],
    implode('; ', $gm($gz(['stoff' => $w_l['inhalte']]), $w_l)));
// Grenze: eine Höchstgrenze ist keine Verneinung; die Sache einer Verneinung ist ein Inhaltswort
pruefe('Grenze: „nicht länger als 10 Minuten“ ist eine Höchstgrenze, keine Verneinung; „überschreitet … nicht“ ebenso; „mit und ohne“ verneint nichts',
    zuordnung_grenz_folge('Der Vortrag ist nicht länger als 10 Minuten.')['nicht/kein/ohne'] === [] && zuordnung_grenz_folge('Der Vortrag ist nicht länger als 10 Minuten.')['höchstens'] === ['10']
    && feinschliff_grenzen('Der Text überschreitet 200 Wörter nicht.')['nicht/kein/ohne'] === 0 && zuordnung_grenz_folge('Je Regel ein Satz mit und ohne Beistrich.')['nicht/kein/ohne'] === []
    && zuordnung_grenz_folge('Gib mir keine Lösungen.')['nicht/kein/ohne'] === ['lösun']);
pruefe('Grenze: die Sache ist das Hauptwort, nicht ein Beiwort oder Grenzwort davor („keine fertige Skizze“: „skizz“, „nicht genau“: keine Sache)',
    zuordnung_grenz_folge('Ich habe noch keine fertige Skizze.')['nicht/kein/ohne'] === ['skizz'] && zuordnung_grenz_folge('Ich weiß nicht genau, wie das geht.')['nicht/kein/ohne'] === ['']);
$w_g = $gw(['vorwissen' => ['Ich habe noch keine Skizze']]);
pruefe('Grenze: dieselbe Verneinung mit Beiwort ist gedeckt; eine Verneinung mit einer neuen Sache bleibt gemeldet',
    $gm($gz(['lage' => 'Ich habe noch keine fertige Skizze.']), $w_g) === []
    && preg_grep('/Verneinung ohne Vorlage|„nicht\/kein\/ohne“ dazugekommen/u', $gm($gz(['lage' => 'Ich habe noch keine fertige Skizze.', 'form' => 'Gib mir eine Liste ohne weitere Teile.']), $w_g)) !== [],
    implode('; ', $gm($gz(['lage' => 'Ich habe noch keine fertige Skizze.']), $w_g)));
// Zahl in jeder Schreibweise dieselbe: „beide“ ist die 2, aber nie eine neue Zahl
$w_b = $gw(['form' => 'Als 2 Listen mit kurzen Sätzen.']);
pruefe('Zahl: „beide Listen“ trägt die 2 einer Eingabe weiter; fehlt die 2 ganz, bleibt sie weggefallen; „beide“ allein ist keine neue Zahl',
    in_array('2', zuordnung_zahlen_da('beide Listen'), true) && zuordnung_zahlen('beide Listen') === []
    && preg_grep('/Zahl weggefallen/u', $gm($gz(['form' => 'Gib mir beide Listen mit kurzen Sätzen.']), $w_b)) === []
    && preg_grep('/^Zahl weggefallen \(2\)/u', $gm($gz(['form' => 'Gib mir Listen mit kurzen Sätzen.']), $w_b)) !== []);
// Verneinung nach Bedeutung: „vermeide“, „niemand“, „verzichte“ verneinen
$w_v = $gw(['form' => 'Als Liste, kein Fachjargon.']);
pruefe('Verneinung nach Bedeutung: „Vermeide Fachjargon“ trägt „kein Fachjargon“ weiter; ein erfundenes „Vermeide Wiederholungen“ ist eine Verneinung dazu',
    zuordnung_grenzen('Vermeide Fachjargon. Niemand soll raten.')['nicht/kein/ohne'] === 2
    && preg_grep('/nicht\/kein\/ohne|Verneinung/u', $gm($gz(['form' => 'Gib mir eine Liste. Vermeide Fachjargon.']), $w_v)) === []
    && preg_grep('/^„nicht\/kein\/ohne“ dazugekommen|^Verneinung ohne Vorlage/u', $gm($gz(['form' => 'Gib mir eine Liste. Vermeide Fachjargon und vermeide Wiederholungen.']), $w_v)) !== [],
    implode('; ', $gm($gz(['form' => 'Gib mir eine Liste. Vermeide Fachjargon.']), $w_v)));
// Verteilung: eine Menge je Einheit im eigenen Satzteil; ein Zählwort vor einer genannten Gesamtheit verteilt nicht
pruefe('Verteilung: „jede der 5 Karten“ und „alle drei genannten Arten“ zählen, „jede der 5 Karten hat 2 Fragen“ verteilt die 2, „3 Fragen pro Tag über 5 Tage“ die 3',
    zuordnung_verteilt(['Jede der 5 Karten zeigt einen Begriff.']) === [] && zuordnung_verteilt(['Die Liste deckt alle drei genannten Arten ab.']) === []
    && zuordnung_verteilt(['Jede der 5 Karten hat 2 Fragen.']) === [['2']] && zuordnung_verteilt(['Lern 3 Fragen pro Tag über 5 Tage.']) === [['3']]
    && zuordnung_verteilt(['Jeder Abschnitt der Liste hat mindestens zwei Beispiele.']) === [['2']]
    && zuordnung_verteilt(['Jede Karte hat einen Titel, höchstens 4 Stichpunkte und ein Bild.']) === [['4']]);
pruefe('Verteilung: dieselbe Zahl zweimal mit derselben Sache verteilt nicht („die 3-Minuten-Regel … der 3-Minuten-Regel“), für zwei Sachen schon',
    zuordnung_verteilt(['Erklär die 3-Minuten-Regel und gib ein Beispiel zur 3-Minuten-Regel.']) === [] && zuordnung_verteilt(['Gib mir drei Vorteile und drei Nachteile.']) === [['3']]);
$w_t = $gw(['form' => 'Als Liste mit 5 Karten.']);
pruefe('Verteilung: „jede der 5 Karten“ ist kein „je“ dazu; „je 2 Beispiele“ ohne Vorlage bleibt gemeldet',
    preg_grep('/je\/pro\/jede/u', $gm($gz(['form' => 'Gib mir eine Liste mit 5 Karten.', 'passt_wenn' => ['Jeder Begriff ist erklärt.', 'Jede der 5 Karten zeigt einen Begriff.']]), $w_t)) === []
    && preg_grep('/^„je\/pro\/jede“ dazugekommen/u', $gm($gz(['form' => 'Gib mir eine Liste mit 5 Karten, je Karte 2 Beispiele.']), $w_t + ['inhalte' => []])) !== [],
    implode('; ', $gm($gz(['form' => 'Gib mir eine Liste mit 5 Karten.', 'passt_wenn' => ['Jeder Begriff ist erklärt.', 'Jede der 5 Karten zeigt einen Begriff.']]), $w_t)));
// Widerspruch, der schon in den Eingaben steht, ist keine Nachfrage
$w_w = $gw(['form' => 'Als Liste mit 10 Karten.', 'passt_wenn' => ['Es sind 12 Karten.']]);
pruefe('Widerspruch: steht er schon so in den Eingaben, meldet ihn die Prüfung nicht; einen neuen meldet sie',
    zuordnung_widerspruch($gz(['form' => 'Gib mir 10 Karten.', 'passt_wenn' => ['Es sind 12 Karten.']]), $w_w) === []
    && zuordnung_widerspruch($gz(['form' => 'Gib mir 10 Karten.', 'passt_wenn' => ['Es sind 8 Karten.']]), $w_w) !== []);
// Gesprächsrest ist nie ein Prüfpunkt
$w_r = $gw(['passt_wenn' => ['Tabelle mit Spalten, interessiert mich nicht, scheiß drauf']]);
pruefe('Gesprächsrest: seine Wörter fehlen einem Prüfpunkt nie; fehlt der Inhalt des Punkts, bleibt er gemeldet',
    zuordnung_passt_verloren($gz(['passt_wenn' => ['Die Tabelle hat Spalten.']]), $w_r) === []
    && zuordnung_passt_verloren($gz(['passt_wenn' => ['Die Antwort ist kurz.']]), $gw(['passt_wenn' => ['Tabelle mit Spalten und Farben']])) !== []);
// Anzahl einer aufgezählten Menge ist nie neu
$w_a = $gw(['inhalte' => ['Aufbau eines Vulkans', 'Arten von Ausbrüchen', 'Folgen für Menschen']]);
pruefe('Neue Zahl: die Anzahl der gewählten Inhalte oder einer Aufzählung aus drei und mehr Gliedern ist nicht neu, eine andere Zahl schon',
    preg_grep('/^neue Zahl/u', $gm($gz(['stoff' => ['Aufbau und Arten von Ausbrüchen', 'Folgen für Menschen'], 'form' => 'Gib mir eine Liste zu den drei Themen.']), $w_a)) === []
    && preg_grep('/^neue Zahl/u', $gm($gz(['form' => 'Gib mir eine Liste zu den drei Arten.']), $gw(['vorwissen' => ['Schildvulkan, Schichtvulkan, Calderen']]))) === []
    && preg_grep('/^neue Zahl \(4\)/u', $gm($gz(['form' => 'Gib mir eine Liste mit 4 Beispielen.']), $w_a)) !== []);
// Höchstgrenze als Grundsatz: „nicht“ mit Vergleich („nicht kürzer/länger/mehr als“, auch vertippt) und „ohne … zu überschreiten“
pruefe('Grenze: „nicht lenger als 5 Seiten“ (vertippt) und „ohne 20 Minuten zu überschreiten“ sind Höchstgrenzen, „nicht weniger als 3“ ist mindestens, „nicht lang“ bleibt Verneinung',
    zuordnung_grenz_folge('Der Text ist nicht lenger als 5 Seiten.')['nicht/kein/ohne'] === [] && zuordnung_grenz_folge('Der Text ist nicht lenger als 5 Seiten.')['höchstens'] === ['5']
    && zuordnung_grenz_folge('Lern täglich, ohne 20 Minuten zu überschreiten.')['nicht/kein/ohne'] === []
    && zuordnung_grenz_folge('Gib mir nicht weniger als 3 Beispiele.')['mindestens'] === ['3'] && zuordnung_grenz_folge('Gib mir nicht weniger als 3 Beispiele.')['nicht/kein/ohne'] === []
    && zuordnung_grenz_folge('Der Text soll nicht lang sein.')['nicht/kein/ohne'] !== []);
// Ordnungszahl ist keine Menge, auch nicht in der Verteilung; „von 5 bis 10“ ist keine genannte Gesamtheit
pruefe('Verteilung: „4. Klasse … 4 Jahre“ ist keine wiederholte Zahl, „4 Vorteile und 4 Nachteile“ schon; „von 5 bis 10 Fragen pro Tag“ verteilt die Spanne vor „pro“ (eine Menge)',
    zuordnung_verteilt(['Die Rede für die 4. Klasse handelt von den 4 Jahren.']) === [] && zuordnung_verteilt(['Nenn 4 Vorteile und 4 Nachteile.']) === [['4']]
    && zuordnung_verteilt(['Lern von 5 bis 10 Fragen pro Tag.']) === [['10', '5']]);
// Nähe: verteilt ist die nahe Zahl, eine Zahl weiter weg gehört zu einer anderen Sache; „je 1“ ist eins je Stück wie „je ein“
pruefe('Verteilung: „Die drei zusätzlichen Beispiele zeigen jeden Schritt“ verteilt nichts, „3 Beispiele zu jedem Schritt“ die 3; „je 1 Seite“ wie „je eine Seite“',
    zuordnung_verteilt(['Die drei zusätzlichen Beispiele zeigen jeden Rechenschritt.']) === [] && zuordnung_verteilt(['Gib 3 Beispiele zu jedem Rechenschritt.']) === [['3']]
    && zuordnung_verteilt(['Mach je 1 Seite für jedes Thema.']) === [] && zuordnung_verteilt(['Mach je eine Seite für jedes Thema.']) === []);
pruefe('Verteilung: nach „jede“ setzt nur ein Aufzählungsglied mit vorn stehender Menge fort („höchstens 4 Stichpunkte“), nicht „dann die 5 Aufgaben“',
    zuordnung_verteilt(['Jede Regel mit Beispiel und dann die 5 Aufgaben.']) === [] && zuordnung_verteilt(['Jede Karte hat einen Titel, höchstens 4 Stichpunkte und ein Bild.']) === [['4']]);
// Deckung über den Satzteil: eine Verneinung über die Person ist mit anderem Wort gedeckt, eine Verneinung über die Antwort nicht
$w_d = $gw(['vorwissen' => ['Ich kenne die Ausbruchsarten nicht genau']]);
pruefe('Verneinung über die Person: „die Ausbruchsarten sind mir nicht genau bekannt“ ist gedeckt; ein erfundenes „ohne Bilder“ in FORM bleibt gemeldet',
    $gm($gz(['lage' => 'Die Ausbruchsarten sind mir nicht genau bekannt.']), $w_d) === []
    && preg_grep('/^„nicht\/kein\/ohne“ dazugekommen|^Verneinung ohne Vorlage/u', $gm($gz(['lage' => 'Die Ausbruchsarten sind mir nicht genau bekannt.', 'form' => 'Gib mir eine Liste ohne Bilder.']), $w_d)) !== [],
    implode('; ', $gm($gz(['lage' => 'Die Ausbruchsarten sind mir nicht genau bekannt.']), $w_d)));
