<?php
// Deutung: Schritte, Grenzen, Muster und Sätze der Seite (Entscheidung ablauf).

declare(strict_types=1);

// Was jemand bei einem Schritt selbst tippt und nicht eindeutig ist (keine reine Nummer, kein „egal“, „fertig“, Salat, Foto),
// deutet die KI in einer kurzen eigenen Anfrage. Sie liefert nur Nummern, Kennungen und Wörter aus der Eingabe;
// deutung_pruefen() verwirft alles, was nicht aus der Eingabe stammt. Ohne gültige Deutung nimmt die Seite ihre Muster.

// Die Schritte, die gedeutet werden, in der Reihenfolge der Seite, mit dem, was die KI über sie wissen muss.
const DEUTEN_SCHRITTE = [
    'aufgabe' => 'AUFGABE: was die KI liefern soll',
    'inhalte' => 'HINTERGRUND: was drankommt, mehrere wählbar',
    'haengt' => 'HINTERGRUND: was nur die Person weiß und das Ergebnis verändert (wobei sie Hilfe braucht, ihre Lage, ihr Publikum), mehrere wählbar, keiner geht auch',
    'wozu' => 'WOZU: wofür die Person das Ergebnis braucht',
    'form' => 'FORM: wie die Antwort der KI aussehen soll',
    'passt_wenn' => 'PASST WENN: woran man ein gutes Ergebnis erkennt, mehrere wählbar',
    'beispiel' => 'BEISPIEL: ob die Person die Angabe der Schule oder ein Vorbild dazugibt; eigene Worte beschreiben das Vorbild',
];
const DEUTEN_MAX_EINGABE = 1000;     // Zeichen; so viel nimmt das Feld auf der Seite
const DEUTEN_MAX_TEXT = 300;         // Zeichen je Frage, Vorschlag und bisher gewähltem Teil
const DEUTEN_AUSGABE_TOKEN = 400;    // die Antwort ist kurz: Nummern, Kennungen, höchstens die Wörter der Eingabe
const DEUTEN_ZEIT_S = 6;             // länger wartet die Seite nicht (sie bekommt den Wert beim Bauen), der Server auch nicht

// Sichtbare Sätze der Seite zur Deutung (seiten_bauen.py setzt sie ein; tests/lauf.php nutzt dieselben).
// Gegenfrage an das Werkzeug: die Seite bleibt beim Schritt und erklärt den Baustein.
const SATZ_GEGENFRAGE = 'Hier geht es um {baustein}: {erklaerung}. Tipp einen Vorschlag an oder schreib, was du brauchst.';
const SATZ_RAUSGENOMMEN = 'Rausgenommen: {teile}.';
const ERKLAERUNG_AUFGABE = 'was die KI für dich machen soll, etwa ein Übungsblatt, Folien oder eine Erklärung';
const ERKLAERUNG_INHALTE = 'welche Themen drankommen, damit die KI nichts anderes dazunimmt';
const ERKLAERUNG_HAENGT = 'was die KI über dich und deine Aufgabe wissen soll, damit das Ergebnis zu dir passt';
const ERKLAERUNG_WOZU = 'wofür du das Ergebnis brauchst, etwa für einen Test oder ein Referat';
const ERKLAERUNG_FORM = 'wie die Antwort der KI aussehen soll, etwa Länge, Aufbau oder Sprache';
const ERKLAERUNG_PASST_WENN = 'woran du erkennst, dass die Antwort passt, etwa an einer Zahl oder einem Merkmal zum Nachprüfen';
const ERKLAERUNG_BEISPIEL = 'ob du der KI ein Vorbild zeigst, damit sie dessen Aufbau übernimmt';

// Wörter, die als zusatz allein nichts sagen
const DEUTEN_FUELLWORT = '/^(bitte|danke|ok|okay|oke|jo|ja|passt|gut|nimm|den|die|das|der|lol|xd|halt|eh|also|und|aber|nummer|nr)$/u';
// Gesprächswörter ohne Inhalt in jeder Sprache (Wortklassen): Höflichkeit, Zustimmung, Unsicherheit, Ausruf. Sie dürfen in der
// Deutung fehlen und kommen nie in einen Baustein. Dazu jedes Wort in nicht-lateinischer Schrift (der Prompt ist deutsch).
const DEUTEN_GESPRAECH = '(?:pl[sz]|please|brb|afk|sec|sek|omg|wtf|btw|tbh|imo|lmao|rofl|thx|thanks?|thank\\s+you|merci|grazie|gracias|danke\\p{L}*|dankeschön|bitte\\p{L}*|sorry|sry|yes|yeah|yep|yup|ya|jaja|jo+|ok+|okay|oke|okey|kk|sure|fine|alright|i\\s+guess|maybe|idk|vlt|vllt|vielleicht|tamam|evet|hayır|lütfen|teşekkür\\p{L}*|sağol|hvala|molim|dobro|može|moze|da|ne|si|sí|oui|non|naja|na|ach|ah+|oh+|äh+|ähm+|hm+|mhm|uff|puh|boah|lol|xd+|haha+|hehe+|halt|eh|so|also|einfach|irgendwie|eben|gell|oder|ne|nä|wa|gö|gä|jetzt|mal|nochmal|danach|dann|\\p{Cyrillic}+|\\p{Arabic}+|\\p{Greek}+|\\p{Han}+|\\p{Hebrew}+|\\p{Devanagari}+)';
// Rücknahme ohne eigenen Inhalt: Die Person nimmt zurück, was direkt davor steht („2, vergiss das“, „streich das“, „scratch that“).
// Nur Wendungen, die nie selbst Inhalt sind, und nur vor Satzzeichen, Zahl oder Ende („vergiss das mit der tabelle“ nennt ein Ziel und
// ist keine; „lass das weg“ fehlt, weil es auch eine Grenze der Antwort sein kann).
const DEUTEN_RUECKNAHME = '(?:(?:vergiss|vergess|vergesst|forget)\\s+(?:das|es|dies|des|it|that)|streich\\s+(?:das|es)|nimm\\s+(?:das|es)\\s+(?:zurück|raus)|(?:das|des|es)\\s+(?:war|is|ist)\\s+(?:falsch|quatsch|blödsinn)|scratch\\s+that|never\\s*mind)(?=\\s*(?:[,.;:!?…]|\\d|$))';
// Widerruf: nur was danach steht, ist der gültige Wille („3, ach nee 2“, „doch kein x, lieber y“, „warte, eigentlich …“, „vergiss das“)
const DEUTEN_WIDERRUF = '(?<!\\p{L})(?:' . DEUTEN_RUECKNAHME . '|(?:ach|oh|ah|äh|ne|nee|nein|nö|na)\\s*,?\\s*(?:nee|nein|nö|doch|warte|lieber|eher)|(?:nein|nee|ne|nö)\\s*,?\\s*(?:moment|stopp|halt)|(?:\\.{2,}|…|,)\\s*(?:äh+|ähm+|ehm)|moment\\s*mal|(?<!ich )(?<!du )(?<!i )warte(?:\\s*,?\\s*(?:mal|eigentlich|doch|lieber))?|doch\\s+(?:nicht|kein\\p{L}*)[^,.;!?]*?(?=,|;|\\.|!|\\?|\\s+(?:lieber|sondern|eher)(?!\\p{L})|$)|doch\\s+(?:lieber|eher)|oder\\s+doch|eigentlich\\s+(?:doch|lieber|eher|nicht)|sondern|stattdessen|lieber\\s+doch)(?!\\p{L})';
// Selbstkorrektur einer Zahl in derselben Eingabe: Zahl (mit Einheit), dann „nein“, „ich mein“ oder „äh“, dann die neue Zahl
const ZAHL_KORREKTUR = '/(?<![\p{L}\d.,])\d+(?:[.,]\d+)?(\s+\p{L}+)?\s*,?\s*(?:(?:ah|ach|oh)\s+)?(?:nein|nee|ne|na|nö|äh|ähm|ich\s+mein\p{L}*|i\s+mean)(?!\p{L})\s*,?\s*(?:\p{L}+\s+)?(\d+(?:[.,]\d+)?)(?=(\s*[\p{L}%€])?)/iu';

/**
 * Eine in derselben Eingabe korrigierte Zahl fällt weg („bis 12 euro, nein bis 15“ wird „bis 15 euro“): Die neue Zahl übernimmt die
 * Einheit der alten, wenn sie keine eigene hat. Nur Streichen; so wird die alte Zahl nie zurückgeschrieben oder eingefordert.
 */
function zahl_korrektur(string $t): string
{
    return (string)muster_replace_callback(ZAHL_KORREKTUR, fn($m) => $m[2] . (($m[3] ?? '') === '' ? ($m[1] ?? '') : ''), $t);
}

// Verneinungen; an einer Nummer („nicht die 2“) gehören sie zur Wahl, sonst zum Wunsch der Person
const DEUTEN_VERNEINUNG = '(?<!\p{L})(?:nicht|nichts|kein\p{L}*|ohne|nie|niemals|nö|ned|net)(?!\p{L})';
// Ordnungszahlen in anderen Sprachen (Englisch, Türkisch, Bosnisch/Kroatisch/Serbisch, Ungarisch, Französisch, Italienisch,
// Spanisch), als ganzes Wort; „prima“ und „second“ fehlen, weil sie auch „super“ und „Sekunde“ heißen
const DEUTEN_ORDNUNG_FREMD = [1 => 'first|1st|birinci|prvi|prva|prvo|első|premier|première|primo|primero|primera|primer',
    2 => '2nd|ikinci|drugi|druga|drugo|második|deuxième|secondo|seconda|segundo|segunda',
    3 => 'third|3rd|üçüncü|treći|treci|treća|treca|harmadik|troisième|terzo|terza|tercero|tercera|tercer',
    4 => 'fourth|4th|dördüncü|četvrti|cetvrti|negyedik|quatrième|quarto|quarta|cuarto|cuarta',
    5 => 'fifth|5th|beşinci|peti|peta|ötödik|cinquième|quinto|quinta', 6 => 'sixth|6th|altıncı|šesti|sesti|hatodik|sixième|sesto|sesta|sexto|sexta',
    7 => 'seventh|7th|yedinci|sedmi|hetedik|septième|settimo|settima|séptimo|septimo', 8 => 'eighth|8th|sekizinci|osmi|nyolcadik|huitième|ottavo|ottava|octavo',
    9 => 'ninth|9th|dokuzuncu|deveti|kilencedik|neuvième|nono|nona|noveno', 10 => 'tenth|10th|onuncu|deseti|tizedik|dixième|decimo|décimo',
    11 => 'eleventh|11th', 12 => 'twelfth|12th', 13 => 'thirteenth|13th'];
// Einheit einer Zahl: Mit ihr ist die Zahl ein Wert („1,5 seiten“, „3-5 seiten“), keine Vorschlagsnummer (MUSTER_MENGE ohne die
// Bindewörter eines Bereichs; „punkt“ nur in der Mehrzahl, weil „3 punkt“ ein gesprochenes Satzzeichen ist)
const DEUTEN_EINHEIT = '(?:\\p{L}*(?:seiten?|sätze?|satz|sätzen|aufgaben?|beispiele?|wörter|wörtern|worte?|minuten?|stunden?|folien?|fragen?|punkte|absätze?|absatz|tage?|wochen?|zeilen?|übungen?|vokabeln?|karten?|kapitel|teile?|schritte?|ideen?|sekunden?|monate?|jahre?|klassen?|stufen?|personen?|lektionen?|einheiten?)|mal|stück|x|min|std|euro|prozent|leute|%|cm|m|km|kg|g)(?!\\p{L})';
// Wörter, die nur Nummern verbinden oder ausschließen („2 and 3“, „ohne 3“): ein Teilsatz aus ihnen und Zahlen ist kein Inhalt
const DEUTEN_NUMMERNWORT = '(?:und|and|oder|or|&|\\+|plus|sowie|ohne|außer|ausser|bis|auf|to|nicht|not|without|except|but|nummer|nr|number|no|vllt|vielleicht|maybe|auch|also|i|y|e|et|ve|ili|és|und\\s+so)';

// Baustein je Schritt (Feld in konzept_ordnen); ein Zusatz, der in einen anderen gehört, bekommt dort sein „ziel“
const DEUTEN_SCHRITT_BAUSTEIN = ['aufgabe' => 'aufgabe', 'inhalte' => 'hintergrund', 'haengt' => 'hintergrund', 'wozu' => 'wozu', 'form' => 'form',
    'passt_wenn' => 'passt_wenn', 'beispiel' => ''];
// Eine Gegenfrage ist nur, was wie eine Frage aussieht: Fragezeichen, Fragewort am Anfang oder Bezug auf das Werkzeug
// Ein Fragewort mit Subjekt oder Artikel danach ohne Fragezeichen ist ein Nebensatz und Inhalt („was ich gelernt hab“, „wie die Zelle
// funktioniert“); an das Werkzeug gerichtet ist er nur mit „du“ oder „dir“ (DEUTEN_NEBENSATZ)
const DEUTEN_NEBENSATZ_KERN = '(?:was|wie|wo|wann|warum|wieso|weshalb|wozu|welche\p{L}*|wer|wen|wem|how|what|why|which|when|where|who)\s+(?:ich|i|man|wir|we|er|he|sie|she|es|it|they|die|der|das|den|dem|des|ein\p{L}*|mein\p{L}*|unser\p{L}*|the|my|our|a|an)(?!\p{L})';
const DEUTEN_NEBENSATZ = '^\s*' . DEUTEN_NEBENSATZ_KERN;
const MUSTER_GEGENFRAGE = '\?|^\s*(?!' . DEUTEN_NEBENSATZ_KERN . ')(?:was|wie|wozu|warum|wieso|weshalb|welche\p{L}*|hä+h?)(?!\p{L})|(?<!\p{L})(?:du|dir|dich|dein\p{L}*|regel\p{L}*|prompt\p{L}*|anweisung\p{L}*)(?!\p{L})';
// Wörter ohne eigenen Inhalt beim Vergleich Eingabe/Vorschlag
const DEUTEN_STOPPWORT = ['ich', 'mir', 'mich', 'du', 'dir', 'es', 'er', 'sie', 'wir', 'was', 'wie', 'in', 'im', 'am', 'an', 'zu', 'so', 'da', 'ab', 'um',
    'auf', 'aus', 'bei', 'von', 'vom', 'mit', 'für', 'und', 'oder', 'die', 'der', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'einer', 'nur',
    'sehr', 'ganz', 'noch', 'auch', 'dann', 'mal', 'halt', 'eh', 'bitte'];
