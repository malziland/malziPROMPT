<?php
// Baustein-Konzept: Muster, woran ein Inhalt seinen Baustein erkennt.

declare(strict_types=1);

// Zweck der Bausteine: ERKLAERUNG_* weiter unten. AUFGABE sagt nur Tätigkeit und Gegenstand; Menge, Länge, Stil, Aufbau,
// Sprache und Lösungen der Antwort gehören in FORM; ein Zweck in WOZU; Person, Klasse, Vorwissen und Lage in HINTERGRUND;
// Prüfmerkmale in PASST WENN. konzept_funde() erkennt Inhalt im falschen Baustein nach festen Mustern (keine KI),
// konzept_ordnen() verschiebt ihn, wo das sicher geht, konzept_maengel() meldet, was falsch steht.
// Die Muster stehen nur hier; Vorschläge (antwort_absichern), Prompt (prompt_teile), Feinschliff und Deutung nutzen sie.

// Zahl als Menge: Ziffern (keine Ordnungszahl „3.“) oder Zahlwort
// Eine Jahreszahl (1000 bis 2100) ist keine Menge („1848 als Beispiel“), außer direkt vor Wörtern oder Zeichen
const KONZEPT_ZAHL = '(?:(?!(?:1\d{3}|20\d{2}|2100)(?![\d.,])(?!\s+(?:wörter|worte|zeichen)))\d+(?:[.,]\d+)?(?![\d.])|zwei|drei|vier|fünf|sechs|sieben|acht|neun|zehn|elf|zwölf|fünfzehn|zwanzig|dreißig|vierzig|fünfzig|hundert|ein paar)';
// Einheiten, in denen die Antwort der KI gemessen wird („10 Quizfragen“, „300 Wörter“, „drei Themen“)
const KONZEPT_EINHEIT = '(?:\p{L}*(?:aufgaben?|fragen?|beispiel(?:e|en)?|wörter(?:n)?|worte?|sätze(?:n)?|satz|seiten?|folien?|punkte?n?|absätze(?:n)?|absatz|zeilen?|übungen?|vokabeln?|karten?|themen?|thema|ideen?|tipps?|schritte?n?|rechnungen?|texte?n?|minuten?|stichworte?n?)|stück)';
// Lösungen als Bestandteil der Antwort („mit Lösungen“, „Lösungen am Ende“), nicht als Gegenstand („Gib mir die Lösungen“)
const KONZEPT_LOESUNG = '(?<!\p{L})(?:(?:mit|ohne|samt|inkl\.?|inklusive|und|plus|sowie)\s+(?:den\s+|allen\s+|der\s+)?\p{L}*lösung\p{L}*(?:\s+(?:am ende|am schluss|dazu|darunter|danach|unten|getrennt))?|(?:die\s+)?lösungen\s+(?:am ende|am schluss|darunter|getrennt|unten))(?!\p{L})';
// Länge und Stil der Antwort. Ein bloßes „einfach“ vor Artikel oder Fürwort ist ein Füllwort („gib mir einfach die Lösungen“).
const KONZEPT_STIL = '(?<!\p{L})(?:in\s+(?:ganz\s+|sehr\s+)?(?:einfache[nr]?|leichte[nr]?|kurze[nr]?|eigene[nr]?)\s+(?:worten|wörtern|sprache|sätzen)|schritt\s+für\s+schritt|in\s+stich(?:punkten|worten)|als\s+(?:stichpunkte|tabelle|liste|fließtext)|in\s+tabellenform'
    . '|(?:sehr\s+|ganz\s+)?(?:kurz|knapp|ausführlich|einfach)e[nmrs]?|(?:sehr\s+|ganz\s+)?(?:kurz|knapp|ausführlich)(?:\s+und\s+(?:kurz|knapp|einfach|verständlich))?'
    . '|(?:sehr\s+|ganz\s+)?einfach(?:\s+und\s+(?:kurz|knapp|verständlich))?(?!\s+(?:die|den|das|der|dem|des|ein\p{L}*|mal|nur|so|alle\p{L}*|irgend\p{L}*|mein\p{L}*|dein\p{L}*|mir|mich|was|etwas|sagen|machen)(?!\p{L})))(?!\p{L})';
// Wörter vor einer Menge, die ihre Genauigkeit oder Grenze sagen („etwa 12 Minuten“, „max. 3 Seiten“): eine Quelle für konzept_muster(),
// konzept_funde() und eckdaten_ersetzt()
const KONZEPT_MENGE_VORWORT = 'genau|etwa|ca\.|circa|ungefähr|rund|höchstens|maximal|max\.|mindestens|bis zu|nur';
// Sprachen, in denen ein Ergebnis stehen kann: eine Quelle für KONZEPT_SPRACHE und sprachen_ergebnis()
const SPRACHEN = 'englisch|deutsch|französisch|latein|spanisch|italienisch';
const KONZEPT_SPRACHE = '(?<!\p{L})auf\s+(?:' . SPRACHEN . ')(?!\p{L})';
// Zweck als Nebensatz („damit ich selber üben kann“, „sodass ich es nachvollziehen kann“, „um mich vorzubereiten“). Nach der Bedeutung:
// Ein Zweck ist ein Ziel der Person, darum steht sie in „damit“ und „sodass“ als Handelnde („sodass jede Lösung alle Formen enthält“
// beschreibt die Antwort, kein Ziel). Ein Grund („weil ich zu viel Stoff habe“, „da ich …“) ist Lage oder Anlass, kein Zweck.
// „dass ich“ direkt nach einem Zeitwort in der Er-Form („nennt, dass ich …“, „zeigt, dass ich …“) ist der Inhalt des Sagens, kein Zweck
//: Die Absicherung schnitte sonst den Gegenstand aus dem Vorschlag und ließe „Der erste Satz der Mail nennt“ stehen
const KONZEPT_ZWECK = '(?<!\p{L})(?:(?:damit|so\s*dass|sodass)\s+(?:ich|wir|man|du)|(?<!\p{L}t,\s)(?<!\p{L}t\s)dass\s+ich|(?<!geht\s)(?<!gehts\s)um\s+[^,.!?]*?(?:(?<!\p{L})zu\s+\p{L}+|\p{L}+zu\p{L}{3,}en))(?!\p{L})[^.!?;]*';
// Ich-Satz am Satz- oder Teilsatzanfang über das eigene Tun (WOZU) oder die eigene Lage (HINTERGRUND)
const KONZEPT_ICH_TUN = '(?:(?<=^)|(?<=[,.!?;] )|(?<=[,.!?;]))\s*ich\s+(?:(?:will|möchte|muss|kann|soll|werde|darf)\s+)?(?:(?:eh|selber|selbst|dann|nur|noch|gern|gerne|auch|halt|lieber|später)\s+){0,2}'
    . '(?:rechn(?:e|en)|lern(?:e|en)|üb(?:e|en)|bereite|vorbereiten|präsentier(?:e|en)|halt(?:e|en)|les(?:e|en)|kontrollier(?:e|en)|test(?:e|en)|arbeit(?:e|en))(?!\p{L})[^.!?,;]*';
// Reihenfolge und Gliederung der Antwort („geordnet nach Tagen“, „nach Wochen sortiert“)
const KONZEPT_AUFBAU = '(?<!\p{L})(?:(?:geordnet|sortiert|gegliedert|aufgeteilt|eingeteilt)\s+nach\s+[\p{L}-]+|nach\s+[\p{L}-]+\s+(?:geordnet|sortiert|gegliedert|aufgeteilt|eingeteilt))(?!\p{L})';
// Gesprächsreste: Frage an die KI („Kannst du …“, jeder Satz mit Fragezeichen) und Erzählung in Klammern (mindestens vier Wörter).
// Nach der Bedeutung, nicht nach dem Satzzeichen: Eine Aufzählung von Sachen in Klammern (zwei oder mehr Glieder, getrennt mit Komma
// oder „und“, „oder“, „sowie“, jedes Glied beliebig lang: „(Brüche, Prozentrechnung, Gleichungen mit einer Unbekannten lösen)“,
// „(leiter an wand, bildschirmdiagonale)“) nennt Inhalte und ist keine Erzählung; schon mit zwei Gliedern
// (Entscheidung nichts-geht-verloren: getippte Beispiele gingen in der Deutung verloren). Erzählung bleibt sie, sobald ein Glied über die Person spricht: mit einem Fürwort der Person oder
// als Satz in der ersten Person ohne Fürwort, der mit einem Hilfs- oder Modalverb beginnt („war krank, hab nix verstanden“), oder als
// eigene Unsicherheit („keine Ahnung, was noch kommt“).
const KLAMMER_PERSON = '(?:ich|du|wir|man|mir|mich|dir|dich|uns|mein\p{L}*|dein\p{L}*|unser\p{L}*)(?!\p{L})';
const KLAMMER_ICH_VERB = '(?:(?:keine|ka|koa)\s+ahnung|(?:kein|koan)\s+plan|bin|war|hab|habe|hatte|hätte|kann|konnte|könnte|muss|musste|müsste|will|wollte|soll|sollte|darf|durfte|mag|möchte|weiß|wusste|werd|werde|wurde)(?!\p{L})';
const KLAMMER_TRENNER = '(?:\s*[,;]\s*|\s+(?:und|oder|sowie)\s+)';
const KLAMMER_GLIED = '(?!' . KLAMMER_ICH_VERB . ')(?!' . KLAMMER_PERSON . ')[^\s(),;]+(?:\s+(?!(?:und|oder|sowie)\s)(?!' . KLAMMER_PERSON . ')[^\s(),;]+)*';
const KONZEPT_FRAGE = '(?:(?<=^)|(?<=[.!?;] )|(?<=[.!?;])|(?<=\s[-–] ))\s*(?:(?:kannst|könntest|würdest|machst|gibst|hast|bist|weißt)\s+du(?!\p{L})(?:(?!\s[-–]\s)[^.!?])*[.!?]?|(?:(?!\s[-–]\s)[^.!?])*\?)';
const KONZEPT_KLAMMER = '\s*\((?!\s*(?:z\.\s*b\.|zb|zum beispiel|etwa|d\.\s*h\.|bzw|also|ca\.))(?!\s*' . KLAMMER_GLIED . '(?:' . KLAMMER_TRENNER . KLAMMER_GLIED . ')+\s*\))[^()]*?(?:\S+\s+){3,}[^()]*\)';
const KONZEPT_ICH_LAGE = '(?:(?<=^)|(?<=[,.!?;] )|(?<=[,.!?;]))\s*ich\s+(?:bin|gehe|habe|hab|hatte|verstehe|kenne|weiß)(?!\p{L})[^.!?,;]*';
// Wunsch nach dem Ergebnis im HINTERGRUND („Ich brauche einen Lernplan …“); „Ich brauche Hilfe in …“ ist Lage, auch die Antwort
// auf „Wobei brauchst du am meisten Hilfe?“ („Ich brauche am meisten Hilfe bei …“, Entscheidung fragen), die im HINTERGRUND steht
const KONZEPT_WUNSCH = '(?<!\p{L})ich\s+(?:brauche|möchte|will|hätte\s+gern\p{L}*|wünsche\s+mir)(?!\s+(?:\p{L}+\s+){0,2}hilfe)(?!\p{L})[^.!?]*';
// Unsicherheit („weiß nicht“, „keine Ahnung“): kein Inhalt, keine Verneinung eines Inhalts.
// Nicht Unsicherheit, sondern Lage (Entscheidung fragen): mit einer Sache danach, die nicht die eigene Wahl ist („weiß nicht, wie man Brüche erweitert“).
const MUSTER_UNSICHER = '(?:(?<!\p{L})(?:(?:ich|i)\s+)?(?:wei(?:ß|ss)|wa(?:ß|ss)|woa(?:ß|ss|s)?|wos)\s+(?:(?:ich|i)\s+)?(?:es\s+)?(?:(?:noch|echt|halt|eh|wirklich|grad)\s+){0,2}(?:nicht|ned|net|nit)(?:\s+so\s+genau)?|(?:keine|ka|kei|koa)\s+ahnung|(?:kein|keinen|koan)\s+plan|keine\s+idee|idk|dunno(?!\p{L}))'
    . '(?!\s*,?\s*(?:wie|was|wann|warum|wieso|weshalb|ob|welche\p{L}*|wo|wofür|womit|woher)\s+(?!(?:ich|i)(?!\p{L}))\p{L})';

// Gesprächsreste, die als Satz im Prompt nichts verloren haben (Entscheidung ablauf): Verweigerung und Gleichgültigkeit und grober
// Slang; dazu Unsicherheit ohne Gegenstand (GESPRAECHSREST, Entscheidung fragen)
// Beschimpfung und Abwertung ohne Inhalt, auch österreichisch umgangssprachlich („bist du deppert“, „du Hirsch“, „is ma blunzn“, „passt eh“).
// Nur Wendungen, die nie selbst eine Anforderung sind: „nicht langweilig“ oder „kein Blödsinn“ bleiben Prüfpunkte.
const MUSTER_ABWERTUNG = '(?<!\p{L})(?:(?:bist|seid|bisch)\s+(?:du|ihr|du\s+jetzt)\s+(?:\p{L}+\s+){0,2}?(?:dumm|blöd|deppert|teppert|deppat|behindert|bescheuert|gestört|narrisch|lost|wahnsinnig)\p{L}*'
    . '|(?:du|ihr)\s+(?:bist\s+(?:ein\p{L}*\s+)?)?(?:voll\s*)?(?:depp|idiot|trottel|vollidiot|kek|opfer|hirsch|koffer|oasch\p{L}*|arsch\p{L}*|lappen|spast\p{L}*|wappler|dodl|heisl|loser|noob|nervensäge)\p{L}*'
    . '|halt\s+(?:die|dei|deine)\s+(?:klappe|goschn|gosch\p{L}*|pappn|fresse|schnauze)|leck\s+mich|fick\s+dich|schleich\s+di(?:ch)?|geh\s+schei(?:ß|ss)en|schei(?:ß|ss)\s+(?:drauf|egal)'
    . '|(?:is|ist)?\s*(?:mir|ma)\s+(?:doch\s+|eh\s+|voll\s+)?(?:egal|wurscht|wurst|blunzn|powidl|latte|schnuppe)|(?:interessiert|juckt)\s+(?:mi|mich)\s+(?:nicht|ned|net|nit)|was\s+(?:wei(?:ß|ss)|wa(?:ß|ss)|woa(?:ß|ss|s)?)\s+(?:ich|i)'
    . '|passt\s+(?:eh|scho)|(?:geht|reicht)\s+(?:eh|scho)|(?:is|ist)\s+(?:eh|scho)\s+(?:gut|ok|okay|fein))(?!\p{L})';
const ZUORDNUNG_GESPRAECH = '(?<!\p{L})(?:egal|wurscht|mach\s+(?:es\s+|das\s+)?einfach|keine\s+lust|kein\s+bock|null\s+bock|whatever|passt\s+schon|abkacken|verkacken|abloosen)(?!\p{L})|' . MUSTER_ABWERTUNG;
// Unsicherheit ohne Gegenstand (Entscheidung fragen): „weiß nicht“, „keine Ahnung“ als ganzer Satzteil. Folgt in höchstens drei Wörtern ein
// Gegenstand (Nebensatz mit Fragewort, „dass“, „ob“, oder ein Objekt mit „von“, „für“, „über“, „zu“, „bei“, „mit“), ist es Lage der
// Person („Ich weiß nicht, wie ich anfangen soll“, „keine Ahnung von Brüchen“) und gehört in den HINTERGRUND. Die Deutung von Eingaben
// nimmt weiter MUSTER_UNSICHER: dort heißt „weiß nicht, was ich nehmen soll“ beim Antippen „keine Wahl“.
const UNSICHER_OHNE_GEGENSTAND = '(?:' . MUSTER_UNSICHER . ')(?!(?:\s+\p{L}+){0,2}\s*,?\s*(?:wie|was|wann|warum|wieso|weshalb|ob|dass|welche\p{L}*|wo\p{L}*|wer|wen|wem|von|vom|für|über|zu|zum|zur|bei|beim|mit)(?!\p{L}))';
// Zustimmung ohne Gegenstand (S5-GESPRAECHSREST): ein Urteil über alles Übrige („der Rest mega, wenn alles stimmt“, „alles andere passt“)
// prüft nichts Bestimmtes; wie Unsicherheit ohne Gegenstand ist es kein Prüfpunkt und keine Lage. Nur als ganzer Satzteil (danach
// Satzende, Komma oder eine Bedingung): „Der Rest ist gut gegliedert“ und „der Rest des Textes ist gut“ haben einen Gegenstand.
const ZUSTIMMUNG_OHNE_GEGENSTAND = '(?<!\p{L})(?:der\s+rest|alles\s+andere|das\s+andere|sonst\s+alles|alles\s+sonst)\s+(?:(?:ist|is|wäre|wär|wird|passt|find\s+ich|finde\s+ich)\s+)?'
    . '(?:(?:eh|voll|schon|scho|dann|echt|total)\s+)*(?:mega|super|gut|ok|okay|top|cool|fein|toll|geil|nice|perfekt|passt|passend)(?=\s*(?:$|[,.!;]|(?:wenn|solange|falls|dann)(?!\p{L})))'
    // eine Bedingung, die selbst nur pauschal urteilt („wenn alles stimmt“), gehört dazu
    . '(?:\s*,?\s*(?:wenn|solange|falls)\s+(?:alles|es|das)\s+(?:stimmt|passt|richtig\s+ist|korrekt\s+ist|gut\s+ist)(?!\p{L}))?';
// Gesprächsrest im fertigen Prompt, eine Definition für alle Prüfungen am Server (Entscheidung fragen): Vermerk (konzept_maengel()) und
// Befund der Zuordnung (zuordnung_gespraechsrest())
const GESPRAECHSREST = ZUORDNUNG_GESPRAECH . '|' . UNSICHER_OHNE_GEGENSTAND . '|' . ZUSTIMMUNG_OHNE_GEGENSTAND;

// Was in welchem Baustein gesucht wird: Art => [Muster, Ziel-Baustein]
const KONZEPT_REGELN = [
    'aufgabe' => ['Lösungen' => [KONZEPT_LOESUNG, 'form'], 'Menge' => ['MENGE', 'form'], 'Stil' => [KONZEPT_STIL, 'form'], 'Sprache' => [KONZEPT_SPRACHE, 'form'],
        'Zweck' => [KONZEPT_ZWECK, 'wozu'], 'eigenes Tun' => [KONZEPT_ICH_TUN, 'wozu'], 'Lage' => [KONZEPT_ICH_LAGE, 'hintergrund'], 'Aufbau' => [KONZEPT_AUFBAU, 'form']],
    'wozu' => ['Menge' => ['MENGE', 'form'], 'Frage' => [KONZEPT_FRAGE, ''], 'Erzählung' => [KONZEPT_KLAMMER, '']], // „mit den Lösungen vergleichen“ ist ein Zweck, kein Aufbau
    'form' => ['Zweck' => [KONZEPT_ZWECK, 'wozu'], 'eigenes Tun' => [KONZEPT_ICH_TUN, 'wozu'], 'Lage' => [KONZEPT_ICH_LAGE, 'hintergrund'], 'Frage' => [KONZEPT_FRAGE, ''], 'Erzählung' => [KONZEPT_KLAMMER, '']],
    'passt_wenn' => ['Zweck' => [KONZEPT_ZWECK, 'wozu'], 'Frage' => [KONZEPT_FRAGE, ''], 'Erzählung' => [KONZEPT_KLAMMER, '']],
    'hintergrund' => ['Zweck' => [KONZEPT_ZWECK, 'wozu'], 'Wunsch' => [KONZEPT_WUNSCH, 'aufgabe'], 'Gesprächsrest' => [GESPRAECHSREST, ''], 'Frage' => [KONZEPT_FRAGE, ''], 'Erzählung' => [KONZEPT_KLAMMER, '']],
    'inhalte' => ['Lösungen' => [KONZEPT_LOESUNG, 'form'], 'Menge' => ['MENGE', 'form'], 'Gesprächsrest' => [GESPRAECHSREST, '']],
    // Vorwissen und wo die Person hängt (Entscheidung fragen): Lage wie der HINTERGRUND; „ich verstehe nicht …“ ist hier Inhalt, keine Unsicherheit
    'vorwissen' => ['Zweck' => [KONZEPT_ZWECK, 'wozu'], 'Wunsch' => [KONZEPT_WUNSCH, 'aufgabe'], 'Frage' => [KONZEPT_FRAGE, ''], 'Erzählung' => [KONZEPT_KLAMMER, '']],
    'haengt' => ['Zweck' => [KONZEPT_ZWECK, 'wozu'], 'Wunsch' => [KONZEPT_WUNSCH, 'aufgabe'], 'Frage' => [KONZEPT_FRAGE, ''], 'Erzählung' => [KONZEPT_KLAMMER, '']],
];
const KONZEPT_NAME = ['aufgabe' => 'AUFGABE', 'wozu' => 'WOZU', 'hintergrund' => 'HINTERGRUND', 'inhalte' => 'HINTERGRUND', 'vorwissen' => 'HINTERGRUND', 'haengt' => 'HINTERGRUND',
    'form' => 'FORM', 'passt_wenn' => 'PASST WENN', '' => 'nirgends'];
