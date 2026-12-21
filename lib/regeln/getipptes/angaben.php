<?php
// Getipptes kommt an: was die Person selbst geschrieben hat (Entscheidung nichts-geht-verloren).

declare(strict_types=1);

// Was die Person selbst getippt hat (eigene Antworten, der eigene Rest der Eckdaten-Seite, eigener Text in „Zum Schluss“), steht im
// fertigen Prompt. Geprüft wird je Teilsatz (getippt_fehlende()). Hart und Anlass für die eine Nachfrage ist nur, was eine Angabe
// verliert: eine Zahl, einen Termin oder mindestens zwei Inhaltswörter (zuordnung_getippt_fehlt()). Ein einzelnes fehlendes Wort ist
// meist anders gesagt und nur Befund (zuordnung_getippt_teil()); die erste Eingabe ist eine Stichwortkette, die die KI zur AUFGABE
// ausformuliert, und nie hart. Fehlt Hartes nach der Nachfrage noch, setzt der Server es als Zitat in einen Satz im Baustein seines
// Schritts, aber nur, wenn es dort lesbar ist (getippt_einsetzen()); sonst bleibt es Befund.

// Der Satz, mit dem der Server fehlendes Getipptes einsetzt; {zitate}: „…“, „…“ und „…“ (getippt_einsetzen())
const SATZ_SELBST_GESCHRIEBEN = 'Wichtig ist mir außerdem: {zitate}.';
// Schlüssel in $w, nur vom Server gesetzt (wie PASST_ANGEBOTEN): die Vorschläge aus dem gesiegelten Verlauf (vorschlaege_angeboten())
const GETIPPT_ANGEBOTEN = 'vorschlaege_angeboten';
// Baustein je Schritt, in den der Server eine fehlende getippte Angabe setzt; was keinen eigenen hat, kommt in den HINTERGRUND
const GETIPPT_BAUSTEIN = ['wozu' => 'WOZU', 'form' => 'FORM', 'eckdaten' => 'FORM', 'passt_wenn' => 'PASST WENN'];
// Wörter ohne eigene Angabe über satz_inhaltswoerter() hinaus, als geschlossene Wortarten mit ihren Beugungsendungen (nie offen: „meinung“,
// „schreibwettbewerb“ sind Inhalt): Hilfs- und Modalverben, Füll-, Bitte-,
// Bezugs- und Fragewörter, Verhältniswörter („wegen“, „laut“, „vs“), Umstandswörter des Orts, der Richtung und der Reihenfolge („drin“,
// „zurück“, „später“) und Gesprächswörter an die KI („hoff“, „frag“).
// Verneinungen fehlen hier nicht, weil sie unwichtig wären: Eine verlorene Verneinung ist schon ein harter Mangel (zuordnung_maengel()).
const GETIPPT_LEERWORT = '/^(?:gern|gerne|halt|voll|mega|echt|grad|gerade|schon|bissl|bisschen|etwas|einfach|irgendwie|wirklich|eigentlich|vielleicht|bitte(?:schön|sehr)?|danke(?:schön|sehr)?|hilfe|helfen|hilf|unterstützung|unterstützen|okay|mache|machen|machst|brauch|brauche|brauchen|brauchst|möcht(?:e|en|est|et)?|will|willst|wollen|wollte|hätte|hätt|habe|hast|haben|hatte|kann|kannst|könnte|können|muss|musst|müssen|müsste|sollte|soll|darf|dürfen|geht|gehen|gibt|geben|wird|werden|wäre|waren|nicht|nichts|kein(?:e|en|em|er|es)?|noch|auch|dann|denn|weil|wenn|dass|aber|oder|sondern|doch|also|eben|ganz|sehr|mehr|viel|viele|vielen|alles|alle|allen|diese[nmrs]?|jetzt|immer|wieder|nochmal|weiß|wissen|glaub(?:e|en|st|t)?|finde|find|mein(?:e|en|em|er|es)?|dein(?:e|en|em|er|es)?|sein|seine[nmrs]?|ihre[nmrs]?|unser(?:e|en|em|er|es)?|euer|eure[nmrs]?|welch(?:e|en|em|er|es)?|warum|wieso|weshalb|womit|wofür|wobei|worum|irgendwas|sowas|dabei|dazu|damit|darum|daher|deshalb|trotzdem|über|unter|ohne|gegen|durch|zwischen|während|seit|beim|wegen|trotz|laut|gemäß|bezüglich|betreffend|inklusive|samt|außer|innerhalb|außerhalb|anhand|mittels|versus|vs|drin|drinnen|dran|drauf|drüber|darin|daran|darauf|darüber|davon|dafür|zurück|später|vorher|nachher|danach|davor|zuerst|zuletzt|sofort|bald|übrigens|hoff(?:e|en|st|t|entlich)?|frag|wichtig(?:e|en|em|er|es)?|schreib(?:e|en|st|t)?|erstell(?:e|en|st|t)?|bekomm(?:e|en|st|t)?)$/u';
// Korrektur einer früheren Angabe („die mail geht doch an …“, „statt …“, „keine übungen“ nach „übungen …“): Was sie ersetzt, kommt
// nicht zurück (getippt_fehlende())
const GETIPPT_KORREKTUR = '(?<!\p{L})(?:doch|statt|anstatt|stattdessen|sondern|lieber|eigentlich|nicht\s+mehr|kein\p{L}*|ohne|korrigier\p{L}*|korrektur|falsch|vergiss|vergesst|geändert|ändert)(?!\p{L})';
// Korrektur am Anfang eines Teilsatzes („…, nein 5 seiten“): Sie ersetzt auch den Teilsatz direkt davor
const GETIPPT_KORREKTUR_ANFANG = '^\s*(?:(?:ah|oh|äh|ähm|ach|und|also|ok|okay)\s*,?\s*)*(?:nein|nee|nö|ne|doch|lieber|sondern|stattdessen|eigentlich|ich\s+mein\p{L}*|oder\s+doch|korrektur)(?!\p{L})';
// Termin oder Frist: ein Tag für sich („übermorgen“, „am freitag“, „12.5.“) oder ein Verhältniswort der Zeit, bis zu zwei Wörter, dann
// ein Zeitwort („bis ende des monats“, „vor den ferien“). Fehlt aus einem solchen Teilsatz ein Wort, fehlt der Termin.
const GETIPPT_FRIST = '/(?<!\p{L})(?:heute|morgen|übermorgen|montag|dienstag|mittwoch|donnerstag|freitag|samstag|sonntag|wochenende)(?!\p{L})|(?<![\d.])\d{1,2}\.\s*(?:\d{1,2}\.|jänner|januar|februar|feber|märz|april|mai|juni|juli|august|september|oktober|november|dezember)|(?<!\p{L})(?:bis|ab|vor|nach|seit|spätestens|innerhalb|binnen|am|zum|zur|in|für|ende|anfang|mitte)\s+(?:\p{L}+\s+){0,2}(?:jänner|januar|februar|feber|märz|april|mai|juni|juli|august|september|oktober|november|dezember|ferien|schulschluss|\p{L}*(?:woche|monat|jahr|semester)\p{L}*)(?!\p{L})/iu';
// Englisch getippt: ein englisches Funktionswort oder ein Wort auf Mitlaut und „y“ („easy“). Der Prompt ist deutsch; die KI übersetzt,
// das Wort steht dann nie wörtlich da (getippt_fehlende()).
const GETIPPT_ENGLISCH = '/^(?:the|and|of|with|about|from|my|your|our|is|are|be|if|or|but|not|to|on|at|it|this|that|please|some|very|\p{L}*[bcdfghjklmnpqrstvwxz]y)$/u';
// Deutsches Funktionswort oder Umlaut: Der Teilsatz ist deutsch, auch wenn ein englisches Wort darin steht („if clauses üben“)
const GETIPPT_DEUTSCH = '/[äöüß]|(?<!\p{L})(?:und|oder|mit|für|von|der|die|das|den|dem|ein|eine|einen|ich|nicht|zu|zum|zur|im|auf|bei|wie|als|ist|sind|bitte)(?!\p{L})/iu';
// Abschweifung: Ein Teilsatz, der so beginnt („übrigens hab ich …“, „nebenbei …“), gehört nicht zur Aufgabe und hat keine Angabe
const GETIPPT_ABSCHWEIF = '/^\s*(?:(?:und|aber|ach)\s+)?(?:übrigens|nebenbei|apropos|btw|by\s+the\s+way|off\s*topic)(?!\p{L})/iu';
// Anrede vor einem Namen („frau huber“, „hr. maier“): Das Wort danach ist ein Name, die KI ersetzt ihn durch die Rolle
const GETIPPT_ANREDE = '/(?<!\p{L})(frau|herrn?|(?:fr|hr|mag|dr|prof)\.)\s*(\p{L}+)/iu';
// Ein ganzer Satz: ein Fürwort als Satzgegenstand und mindestens vier Wörter („keiner sagt, wen ich wählen soll“). Als Zitat lesbar ist
// er bis GETIPPT_ZITAT_WOERTER Wörter; was länger ist, wäre im Baustein ein Absatz in fremder Stimme und bleibt Befund.
const GETIPPT_SATZ = '/(?<!\p{L})(?:ich|du|er|sie|es|wir|ihr|man|keiner|niemand|jemand|jeder|mir|mich|uns)(?!\p{L})/iu';
const GETIPPT_ZITAT_WOERTER = 20;
// Satzgegenstand ohne Artikel vor einem Hilfs- oder Sagewort („lena hat mir …“, „max meint …“): klein getippt ein Name. Nur gegen das
// Zitat, nicht gegen die Prüfung („mathe ist schwer“ bleibt eingefordert).
const GETIPPT_NAME_SUBJEKT = '/(?:^|(?<!\p{L})(?:und|aber|weil|dass|oder)\s+)(?!(?:ich|du|er|sie|es|wir|ihr|man|das|der|die|den|dem|des|ein\p{L}*|mein\p{L}*|dein\p{L}*|sein\p{L}*|unser\p{L}*|euer|eure\p{L}*|ihre\p{L}*|jede\p{L}*|kein\p{L}*|niemand|jemand|alle\p{L}*|wer|was|wen|wie|da|dann)(?!\p{L}))\p{L}{2,}\s+(?:hat|hatte|ist|war|wird|will|wollte|kann|konnte|muss|musste|soll|sollte|darf|mag|meint|sagt|findet|möchte|geht|kommt|macht|schreibt|hilft|braucht)(?!\p{L})/iu';

/**
 * Die Vorschläge aus dem gesiegelten Verlauf (wie passt_angeboten()): 'alle' jeder Text in einer Antwort der KI (Knöpfe, Sätze,
 * Beispiele, „schon“), 'aufgabe' die AUFGABE-Vorschläge der Anfrage 1 je als Liste ihrer Texte, 'inhalte' true, wenn die
 * Inhalte-Vorschläge im Verlauf stehen (der Teil „inhalte“ der Anfrage 2 steht nicht im gesiegelten Verlauf, Entscheidung ablauf). Leer ohne Verlauf.
 */
function vorschlaege_angeboten(array $nachrichten): array
{
    $alle = [];
    $aufgabe = null;
    $inhalte = false;
    $sammeln = function (mixed $x) use (&$sammeln, &$alle): void {
        if (is_string($x)) {
            if (trim($x) !== '') {
                $alle[] = trim($x);
            }
        } elseif (is_array($x)) {
            array_walk($x, fn($y) => $sammeln($y));
        }
    };
    foreach ($nachrichten as $n) {
        if (!is_array($n) || ($n['role'] ?? '') !== 'assistant') {
            continue;
        }
        $c = $n['content'] ?? '';
        $text = is_string($c) ? $c : implode('', array_map(fn($b) => is_array($b) && ($b['type'] ?? '') === 'text' ? (string)($b['text'] ?? '') : '', is_array($c) ? $c : []));
        $d = json_decode($text, true);
        if (!is_array($d)) {
            continue;
        }
        $sammeln($d);
        $inhalte = $inhalte || is_array($d['inhalte']['vorschlaege'] ?? null);
        if ($aufgabe === null && is_array($d['aufgabe']['vorschlaege'] ?? null)) {
            $aufgabe = array_values(array_map(fn($v) => is_array($v) ? array_values(array_filter(array_map(fn($y) => is_string($y) ? $y : '',
                [$v['knopf'] ?? '', $v['satz'] ?? '']))) : [], $d['aufgabe']['vorschlaege']));
        }
    }
    return ['alle' => array_values(array_unique($alle)), 'aufgabe' => $aufgabe ?? [], 'inhalte' => $inhalte];
}

/** Ein Text zum Vergleich: klein, einfache Leerzeichen, ohne Satzzeichen am Rand. */
function getippt_norm(string $x): string
{
    return mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', $x), " \t.!?;,"));
}

/** Alle angebotenen Vorschläge (GETIPPT_ANGEBOTEN) und ihre einzelnen Sätze als Schlüssel (getippt_norm()). */
function getippt_bekannt(mixed $ang): array
{
    $bekannt = [];
    foreach (is_array($ang) ? (array)($ang['alle'] ?? []) : [] as $x) {
        $bekannt[getippt_norm((string)$x)] = true;
        foreach (text_saetze((string)$x) as $s) {
            $bekannt[getippt_norm($s)] = true;
        }
    }
    return $bekannt;
}

/**
 * Die selbst getippten Texte in der Reihenfolge des Ablaufs, je [Schritt, Text]: die erste Eingabe, eigene Antworten (alles, was kein
 * angebotener Vorschlag ist, GETIPPT_ANGEBOTEN; ohne Verlauf, was nicht groß beginnt), der eigene Rest der Eckdaten-Seite und der Text in
 * „Zum Schluss“. Nicht: der Vorschlag zur Lage, Eckdaten-Werte (setzt der Server), Material, Vorbild, „egal“, „weiß ich nicht“, „fertig“.
 * Gewählte Inhalte nur, wenn ihre Vorschläge bekannt sind (GETIPPT_ANGEBOTEN 'inhalte'); sonst lässt sich Angetipptes nicht von
 * Getipptem trennen. Ein Feld aus angetippten Sätzen und eigenem Text („Satz. Eigener Text.“) gibt nur seine eigenen Sätze.
 */
function getippt_texte(array $w, string $idee): array
{
    $ang = $w[GETIPPT_ANGEBOTEN] ?? null;
    $norm = getippt_norm(...);
    $bekannt = getippt_bekannt($ang);
    // ohne Verlauf (Weg „bauen“, ältere Läufe) gilt die Regel von zuordnung_getippt_verloren(): angetippte Vorschläge sind ganze Sätze
    // mit großem Anfang, Getipptes beginnt klein oder mit einer Zahl
    $angetippt = fn(string $x) => $norm($x) === '' || $norm($x) === $norm(SATZ_WEISS_NICHT)
        || (is_array($ang) ? isset($bekannt[$norm($x)]) : muster_match('/^\s*\p{Lu}/u', $x) === 1);
    $aus = [];
    $nimm = function (string $feld, string $t, bool $frei = false) use (&$aus, $angetippt): void {
        $t = zuordnen_zeile($t);
        if ($t === '' || getippt_ohne_angabe($t) || !$frei && $angetippt($t)) {
            return;
        }
        $saetze = text_saetze($t);
        if ($frei || array_filter($saetze, $angetippt) === []) {
            $aus[] = [$feld, $t];
            return;
        }
        foreach ($saetze as $s) {
            if (!$angetippt($s)) {
                $aus[] = [$feld, $s];
            }
        }
    };
    $nimm('idee', $idee, true);
    foreach (['aufgabe', 'stichwort'] as $f) {
        $nimm($f, (string)($w[$f] ?? ''));
    }
    $nimm('eckdaten', eckdaten_eigen_rest($w), true);
    foreach (['inhalte', 'vorwissen', 'haengt'] as $f) {
        // Inhalte-Vorschläge ohne Verlauf (Entscheidung ablauf): getippt ist dann nur, was nicht groß beginnt; die Knöpfe der KI beginnen groß,
        // die Deutung lässt den Zusatz, wie er getippt ist (Entscheidung nichts-geht-verloren)
        $unbekannt = $f === 'inhalte' && !(is_array($ang) && ($ang['inhalte'] ?? false) === true);
        foreach ((array)($w[$f] ?? []) as $x) {
            if (!($unbekannt && muster_match('/^\s*\p{Lu}/u', (string)$x) === 1) && !angabe_verweis((string)$x)) {
                $nimm($f, (string)$x);
            }
        }
    }
    $nimm('wozu', (string)($w['wozu'] ?? ''));
    $nimm('form', (string)($w['form'] ?? ''));
    foreach (passt_getippt($w) as $x) {
        $nimm('passt_wenn', (string)$x);
    }
    $nimm('ergaenzung', ergaenzung_text($w), true);
    return $aus;
}

/** Hat ein Text oder Teilsatz keine Angabe, weil er ganz „egal“, „nichts“, „fertig“ oder Tastatursalat ist (MUSTER_EGAL usw.)? */
function getippt_ohne_angabe(string $t): bool
{
    $t = (string)muster_replace('/^[\s.!?;,:\-–]+|[\s.!?;,:\-–]+$/u', '', $t);
    return array_filter([MUSTER_EGAL, MUSTER_NICHTS, MUSTER_FERTIG, MUSTER_SALAT], fn($m) => muster_match('/' . $m . '/iu', $t) === 1) !== [];
}
