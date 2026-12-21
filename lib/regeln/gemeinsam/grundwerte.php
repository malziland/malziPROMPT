<?php
// Bausteine, Ausgabe-Obergrenze und die Muster für eigene Eingaben, die auch die Seite benutzt.

declare(strict_types=1);

// Höchstzahl Ausgabe-Token je KI-Antwort, Denken eingeschlossen. 4000 reichte bei Mistral Large (EU)
// für lange Antworten nicht immer: Die Antwort war leer, weil das Denken alles aufbrauchte.
const MAX_AUSGABE_TOKEN = 8000;

const BAUSTEINE = ['AUFGABE', 'WOZU', 'HINTERGRUND', 'FORM', 'EHRLICHKEIT', 'PASST WENN', 'ERST FRAGEN'];

// Eigene Eingaben, die die Seite nicht in den Prompt übernimmt (JavaScript-Regex, case-insensitiv; die Seite bekommt
// sie beim Bauen, tests/lauf.php nutzt dieselben). EGAL: Die Seite nimmt den ersten Vorschlag. FERTIG: Die Seite nimmt
// für alles Restliche den ersten Vorschlag. FOTO (nur bei AUFGABE und Inhalten): Fotos und Buchseiten gehen nicht, die Seite bittet um Stichworte.
const MUSTER_EGAL = '^(egal|(is )?(mir|ma) egal|wurscht|wurst|(keine|ka|kei|koa|null) ahnung|keine idee|(kein|keinen|koan) plan|((ich|i) )?(wei(ß|ss)|wa(ß|ss)|woa(ß|ss|s)?|wos) ((ich|i) )?(es )?((noch|echt|halt|eh|wirklich|grad) ){0,2}(nicht|ned|net|nit)( so genau)?|k\\.?a\\.?|idk|dunno|kp|passt( schon)?|whatever)[.!]*$';
// Eingaben ohne Inhalt: Lachen, Tastatursalat, nur Satzzeichen. Die Seite bittet dann um ein paar Wörter.
const MUSTER_SALAT = '^(lol|xd+|haha+|hä+|asdf\\S*|qwer\\S*|yxcv\\S*|jklö\\S*|ghjk\\S*|-\\d+|[^\\p{L}\\p{N}]+)$';
const MUSTER_FERTIG = '^(mach( einfach)? fertig|reicht( schon)?|fertig|einfach fertig machen)[.!]*$';
// Nummernwahl mit Text („1 kürzer bitte“, „2 (ohne Lösungen)“, „1 unt 2“): BIND trennt Nummern, auch vertippt.
// MENGE: Bildet die Zahl mit dem nächsten Wort eine Menge oder einen Bereich („2 Seiten“, „3 bis 5“, „8 Rechenbeispiele“,
// „3. Klasse“), ist es keine Wahl, sondern eigener Text.
const MUSTER_BIND = '(?:,|und|and|&|\\+|u|un|unt|udn|n|\\/)';
const MUSTER_MENGE = '(?:\\p{L}*(?:seiten?|sätze?|satz|sätzen|aufgaben?|beispiele?|wörter|wörtern|worte?|minuten?|stunden?|folien?|fragen?|punkte?|absätze?|absatz|tage?|wochen?|zeilen?|übungen?|vokabeln?|karten?|kapitel|teile?|schritte?|ideen?|sekunden?|monate?|jahre?|klassen?|stufen?|personen?|lektionen?|einheiten?)|mal|stück|x|min|std|euro|prozent|leute|bis|oder|zu)(?!\\p{L})';
// Foto oder Buchseite statt Text. Es zählt, wenn die Eingabe nur von einem Foto spricht („hab 2 Fotos“, „das steht auf dem Foto“), eine
// Vorlage zeigt („Handyfoto vom Heft“) oder ein Foto schickt. Ein Thema ist kein Foto: „Fotosynthese“, „Bild von van Gogh“, „Ich habe ein
// Bild gemalt und will es beschreiben“. Ohne Lookbehind und ohne \p{L}: Die Seite nimmt das Muster als RegExp mit nur „i“, auch auf
// älteren Browsern. Zwischen zwei Füllwörtern stehen nie Ziffern, eine Zahl ist selbst ein Füllwort: Sonst passte jede
// Ziffer an zwei Stellen, und die Laufzeit wüchse mit jeder weiteren Zahl auf ein Vielfaches (Abschnitt 06 der Server-Tests misst sie)
const MUSTER_FOTO = '(?:^[^a-zäöüß\\d]*(?:(?:nur|hier|da|ist|sind|ein|eine|einen|das|die|der|den|paar|mein|meine|meinem|meiner|meinen|unser|unserem|unserer|dem|dir|euch|ich|dazu|gleich|noch|schon|siehe|schau|steht|stehen|es|alles|auf|im|am|und|hab|habe|kann|darf|soll|schick|schicke|\\d+)[^a-zäöüß\\d]+)*(?:(?:[a-zäöüß]*fotos?|screenshots?|bild(?:er)?)|buchseiten?)(?:[^a-zäöüß]+(?:anbei|angehängt|hochgeladen|hochladen|schicken|geschickt|senden|dazu|hier|unten|oben|bitte))*[^a-zäöüß]*$|(?:^|[^a-zäöüß])(?:[a-zäöüß]*fotos?|screenshots?|bild(?:er)?)[^a-zäöüß]+(?:von|vom|aus|der|meiner|meines)[^a-zäöüß\\d]+(?:(?:nur|hier|da|ist|ein|eine|einen|das|die|der|den|paar|mein|meine|meinem|meiner|meinen|unser|unserem|unserer|dem|dir|euch|ich|dazu|gleich|noch|schon|\\d+)[^a-zäöüß\\d]+)*(?:[a-zäöüß]*(?:heft|heftseite|buchseite|arbeitsblatt|zettel|mitschrift)|(?:schul|lehr|mathe|englisch|deutsch|arbeits|übungs)?buch|seite|blatt|tafel|angabe|aufgaben?|notizen|unterlagen)(?![a-zäöüß])|(?:^|[^a-zäöüß])(?:schick|schicke|lade|häng|hänge|sende)[^a-zäöüß\\d]+(?:(?:nur|hier|da|ist|ein|eine|einen|das|die|der|den|paar|mein|meine|meinem|meiner|meinen|unser|unserem|unserer|dem|dir|euch|ich|dazu|gleich|noch|schon|\\d+)[^a-zäöüß\\d]+)*(?:[a-zäöüß]*fotos?|screenshots?|bild(?:er)?)(?![a-zäöüß])|abfotografier|(?:^|[^a-zäöüß])(?:[a-zäöüß]*(?:heft|heftseite|buchseite|arbeitsblatt|zettel|mitschrift)|(?:schul|lehr|mathe|englisch|deutsch|arbeits|übungs)?buch|seite|blatt|tafel|angabe|aufgaben?|notizen|unterlagen)[^a-zäöüß]+fotografiert|(?:^|[^a-zäöüß])(?:auf|von|aus|siehe)[^a-zäöüß\\d]+(?:(?:nur|hier|da|ist|ein|eine|einen|das|die|der|den|paar|mein|meine|meinem|meiner|meinen|unser|unserem|unserer|dem|dir|euch|ich|dazu|gleich|noch|schon|\\d+)[^a-zäöüß\\d]+)*buchseiten?(?![a-zäöüß])|seite aus dem buch)';
// Wann die Seite eine freie Eingabe deuten lässt (Entscheidung ablauf): nur bei Nummer, Frage, Rücknahme, Verneinung, Bezug aufs Werkzeug,
// Zweck oder einem Wort, das auf einem Vorschlag steht (DEUTEN_ALLTAG zählt dabei nicht). Sonst nimmt sie die Eingabe sofort
// als eigenen Text: Die Deutung hätte nur denselben Text als Zusatz geliefert, die Person wartet nicht.
// Gesprächsreste (eigene Lage, Ausruf, Mundart-Verneinung, Gesprächswort, „!“): lieber deuten als roh übernehmen; nur Klassen, die PHP und JavaScript gleich lesen
const MUSTER_DEUTEN = '\\d|\\?|(?:^|[^\\p{L}])(?:doch|lieber|statt|anstatt|zurück|weg|raus|vergiss|vergess\\p{L}*|forget|streich\\p{L}*|nimm|scratch|never(?:\\s*mind)?|falsch|quatsch|blödsinn|nicht|nichts|kein\\p{L}*|ohne|nur|beide|beides|erste\\p{L}*|zweite\\p{L}*|dritte\\p{L}*|letzte\\p{L}*|was|wie|wozu|warum|wieso|weshalb|hä+h?|meinst|heißt|du|dir|dich|dein\\p{L}*|regel\\p{L}*|prompt\\p{L}*|damit|dass|weil|um|ich|i|bin|hab|habe|mir|mich|mein\\p{L}*|kann|muss|soll|will|nimma|nimmer|ned|net|nit|ah+|oh+|äh+|ähm+|ach|naja|na|hm+|uff|boah|pl[sz]|please|thx|danke|bitte|ok|okay|tamam)(?![\\p{L}])|!';
const DEUTEN_ALLTAG = '^(?:damit|meine\\p{L}*|deine\\p{L}*|einen|einem|einer|eines|diese\\p{L}*|bitte|schon|immer|einfach|alles|etwas|machen|haben|werden|brauche|möchte|keine\\p{L}*|nochmal|wieder)$';

// Zahlwörter, die beim Vergleich der Zahlen wie Ziffern zählen
const ZAHLWOERTER = ['null' => 0, 'eins' => 1, 'eine' => 1, 'einen' => 1, 'einer' => 1, 'zwei' => 2, 'drei' => 3, 'vier' => 4, 'fünf' => 5,
    'sechs' => 6, 'sieben' => 7, 'acht' => 8, 'neun' => 9, 'zehn' => 10, 'elf' => 11, 'zwölf' => 12, 'fünfzehn' => 15, 'zwanzig' => 20,
    'dreißig' => 30, 'vierzig' => 40, 'fünfzig' => 50, 'hundert' => 100];

// Antwort auf die Abschlussfrage, die nichts hinzufügt („nein“, „nichts“, „passt so“, „weiter“): kein Wunsch, kein Inhalt (Entscheidung fragen).
// Gleichgültigkeit und „fertig“ prüfen MUSTER_EGAL und MUSTER_FERTIG; die Seite bekommt alle drei beim Bauen (werkzeuge/seiten_bauen.py).
const MUSTER_NICHTS = '^(?:nein|nö|nee|na|ne|no|nope|nix|nichts|nichts mehr|gar nichts|nichts weiter|sonst nichts|nein danke|nö danke|alles (?:gut|klar|passt|da)|passt so|passt alles|so passt es|weiter|ok|okay)[.!]*$';

/** Der Text der Abschlussfrage (Entscheidung fragen), leer, wenn er nichts hinzufügt (MUSTER_NICHTS, MUSTER_EGAL, MUSTER_FERTIG). */
function ergaenzung_text(array $w): string
{
    $e = trim((string)($w['ergaenzung'] ?? ''));
    // ohne jeden Buchstaben („2“) ist die Ergänzung keine Angabe: Auf dem letzten Bildschirm steht keine Frage, auf die eine bloße Zahl antwortet
    return $e === '' || muster_match('/\p{L}/u', $e) !== 1
        || array_filter([MUSTER_NICHTS, MUSTER_EGAL, MUSTER_FERTIG], fn($m) => muster_match('/' . $m . '/iu', $e) === 1) !== [] ? '' : $e;
}
