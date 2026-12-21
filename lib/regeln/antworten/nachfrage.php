<?php
// Antworten der KI: Nachfrage, Wahl zwischen zwei Fassungen, Auffüllen.

declare(strict_types=1);

/**
 * Neu fragen mit Rückmeldung: die erste Antwort und genau die Vorschläge, die der Server sonst kürzen oder streichen müsste
 * (PASST WENN nicht mit Ja oder Nein prüfbar oder kein Prompt-Satz, Inhalt im falschen Baustein, Rechenweg ohne Rechnen). So bleiben es
 * drei Knöpfe. $vorlage wie bei antwort_maengel(). $schema ist das Format, gegen das die Mängel geprüft wurden (bei einer selbst geschriebenen
 * AUFGABE mit luecke und eckdaten); ohne es wählt die Funktion es aus den Feldern, und Mängel nur dieses Formats fehlten in der Nachfrage.
 */
function antwort_nachfrage(array $nachrichten, array $daten, string $kontext = '', ?string $vorlage = null, ?array $schema = null): array
{
    $schema = $schema ?? (isset($daten['aufgabe']) ? start_schema() : (isset($daten['form']) ? form_schema() : (isset($daten['passt_wenn']) ? passt_schema() : rest_schema())));
    $punkte = [];
    foreach (array_filter(antwort_maengel($daten, $schema, $kontext, $vorlage), fn($m) => !str_contains($m, 'satz mehr als knopf')) as $m) {
        if (muster_match('/^(\w+) (\d+): (.*)$/u', $m, $t)) {
            $v = $daten[$t[1]]['vorschlaege'][(int)$t[2] - 1] ?? null;
            $wort = $t[1] === 'passt_wenn' && $v !== null && muster_match('/' . MUSTER_WEICH . '/iu', $v['knopf'] . ' ' . $v['satz'], $w) ? ' (Wort „' . $w[1] . '“)' : '';
            $punkte[] = "{$t[1]}: „" . ($v['knopf'] ?? '') . "“$wort – {$t[3]}";
        } else {
            $punkte[] = $m;
        }
    }
    if ($punkte === []) {
        return $nachrichten;
    }
    return [...$nachrichten,
        ['role' => 'assistant', 'content' => json_encode($daten, JSON_UNESCAPED_UNICODE)],
        ['role' => 'user', 'content' => 'Diese Vorschläge halten die Regeln nicht ein: ' . implode('; ', $punkte)
            . '. Ersetze genau diese durch neue Vorschläge, so dass es wieder so viele Vorschläge sind wie vorher: passt_wenn mit einem Merkmal, was die Antwort inhaltlich erklären, zeigen oder enthalten muss, oder einer Zahl, ohne Bewertungswörter und ohne Bezug auf die Person; '
            . 'aufgabe nur mit Tätigkeit und Gegenstand, ohne Anzahl, Länge, Stil, Sprache oder Lösungen (die gehören zu form); form ohne Zweck (der gehört zu wozu); '
            . 'inhalte konkret, nie ein Überbegriff, Platzhalter oder eine Kategorie wie „wichtige Daten“ oder „Thema der Arbeit“; form höchstens ein Dateiformat, ein Umfang nur passend zu den Eckdaten; hintergrund_satz nur Fach, Termin oder Sprache, kein Wunsch; '
            . 'wozu jeder Vorschlag ein ganzer Satz mit Anlass und Ziel, etwa „Ich lerne damit für den Test und will die Aufgaben sicher lösen können.“; haengt nur die Lage der Person in Ich-Form (schreibt ein Elternteil, über das Kind), ohne Termin oder Anlass, den sie nicht genannt hat; passt_wenn ohne eine Zahl, die schon in FORM oder den Eckdaten steht, keine zwei gleichen, und mindestens einer prüft, ob die Antwort dort hilft, wo die Person Hilfe braucht; jeder knopf nur lesbarer Text, ohne Anführungszeichen, Klammern oder Feldnamen. Alles andere bleibt gleich. Antworte wieder mit der ganzen Antwort im selben Format.']];
}

/**
 * Erste Antwort oder Antwort auf die Nachfrage ($zweite, null ohne Nachfrage), abgesichert: Es gilt die zweite, wenn sie weniger
 * Mängel hat, die einen Vorschlag kosten (maengel_neu_fragen(); „satz mehr als knopf“ kostet keinen). Was der Server bei der
 * geltenden streichen musste, füllt die andere abgesicherte Antwort auf drei auf; die Nachfrage hat genau diese Vorschläge ersetzt,
 * darum zählen ihre Ersatzvorschläge auch, wenn sie selbst nicht gilt. Keine Anfrage mehr, keine Wartezeit mehr.
 */
function antwort_waehlen(array $erste, ?array $zweite, array $schema, string $kontext, ?string $vorlage = null): array
{
    $a = antwort_absichern($erste, $schema, $kontext, $vorlage);
    if ($zweite === null) {
        return $a;
    }
    $teuer = fn(array $d) => count(array_filter(antwort_maengel($d, $schema, $kontext, $vorlage), fn($m) => !str_contains($m, 'satz mehr als knopf')));
    $b = antwort_absichern($zweite, $schema, $kontext, $vorlage);
    [$gilt, $andere] = $teuer($zweite) < $teuer($erste) ? [$b, $a] : [$a, $b];
    return vorschlaege_auffuellen($gilt, $andere);
}

/** Füllt Fragen, bei denen der Server Vorschläge streichen musste, aus einer anderen abgesicherten Antwort auf drei auf. */
function vorschlaege_auffuellen(array $a, array $ersatz): array
{
    foreach ($a as $feld => $f) {
        if (!is_array($f) || !isset($f['vorschlaege']) || count($f['vorschlaege']) >= 3 || isset($f['frage']) && trim((string)$f['frage']) === '') {
            continue; // eine leere Frage (der Schritt entfällt) bekommt keine Vorschläge
        }
        $da = array_flip(array_map(fn($v) => mb_strtolower($v['knopf']), $f['vorschlaege']));
        foreach ($ersatz[$feld]['vorschlaege'] ?? [] as $v) {
            if (count($a[$feld]['vorschlaege']) >= 3) {
                break;
            }
            if (!isset($da[mb_strtolower($v['knopf'])])) {
                $a[$feld]['vorschlaege'][] = $v;
                $da[mb_strtolower($v['knopf'])] = true;
            }
        }
    }
    return $a;
}

// Fragen, bei denen die Seite ohne Wahl den ersten Vorschlag nimmt: Sie brauchen mindestens einen Knopf. Inhalte, „Wobei brauchst du
// am meisten Hilfe?“ (Entscheidung fragen) und PASST WENN gehen auch ohne.
const VORSCHLAG_PFLICHT = ['aufgabe', 'wozu', 'form'];

// ein Ziel im WOZU-Vorschlag: was die Person (oder ihr Kind) damit erreichen will oder soll („… und will …“, „…, damit ich …“; „Ich lerne damit für den Test“ allein nennt keines)
const WOZU_ZIEL = '(?<!\\p{L})(?:will|wollen|möchte|möchten|soll|sollen|damit,?\\s+(?:ich|wir|er|sie|mein\\p{L}*))(?!\\p{L})';

/**
 * Die Pflicht-Fragen (VORSCHLAG_PFLICHT) des Antwortformats, die nach der Absicherung keinen Vorschlag mehr haben. Leer, wenn keine.
 * Eine leere Frage (FRAGE_DARF_LEER, schon beantwortet) fehlt nicht: Der Schritt entfällt.
 */
function vorschlaege_fehlen(array $a, array $schema): array
{
    return array_values(array_filter(VORSCHLAG_PFLICHT, fn($feld) => in_array($feld, $schema['required'], true)
        && !(in_array($feld, FRAGE_DARF_LEER, true) && trim((string)($a[$feld]['frage'] ?? '')) === '')
        && ($a[$feld]['vorschlaege'] ?? []) === []));
}

/**
 * Neu fragen lohnt bei allem, was antwort_absichern() sonst kürzen oder streichen müsste: Erfundenes im satz fängt sie
 * ohne Verlust ab (satz = knopf), der Rest kostet einen Knopf oder Inhalt. Nicht bei einem Umfang gegen eine getippte Zahl: Nennt die
 * Idee eine Anzahl oder Länge, ist sie der erste Umfang, und jede andere Spanne widerspräche ihr auch in der Nachfrage. Der Strich lässt
 * genau die Zahl der Person stehen, ohne zweite Anfrage.
 */
function maengel_neu_fragen(array $maengel): bool
{
    return (bool)array_filter($maengel, fn($m) => !str_contains($m, 'satz mehr als knopf')
        && !(str_starts_with($m, 'umfang ') && str_contains($m, 'Zahl widerspricht der Eingabe')));
}

// Wörter, die ein PASST-WENN-Punkt nicht tragen darf: Sie lassen sich nicht mit Ja oder Nein prüfen. Dazu Norm- und Häufigkeitswörter
// („typisch“, „üblich“, „nötig“) und jeder Bezug auf Bedarf, Wissen oder Empfinden der Person („was ich brauche“, „für mich“, „ich kann
// danach …“): Solche Punkte prüfen die Person, nicht die Antwort. Mit ganzen Wortfamilien
// (Eignung: „geeignet“, „eignen sich“; Gefallen und Stimmung: „locker“, „lustig“, „spannend“), nicht nur einer Form.
const MUSTER_WEICH = '(?<!\\p{L})(eign\\p{L}*|locker\\p{L}*|lustig\\p{L}*|witzig\\p{L}*|spannend\\p{L}*|cool\\p{L}*|angenehm\\p{L}*|freundlich\\p{L}*|entspannt\\p{L}*|lebendig\\p{L}*|unterhaltsam\\p{L}*|kreativ\\p{L}*|originell\\p{L}*|fröhlich\\p{L}*|humorvoll\\p{L}*|flüssig\\p{L}*|stimmig\\p{L}*|gelungen\\p{L}*|überzeugend\\p{L}*|professionell\\p{L}*|ansprech\\p{L}*|verständlich\\p{L}*|verstehe|klar|klare\\p{L}*|klarer|vollständig\\p{L}*|richtig\\p{L}*|genug|wichtig\\p{L}*|realistisch\\p{L}*|einfach\\p{L}*|gut|gute\\p{L}*|guter|sinnvoll\\p{L}*|konkret\\p{L}*|umsetzbar\\p{L}*|nachvollziehbar\\p{L}*|übersichtlich\\p{L}*|ansprechend\\p{L}*|interessant\\p{L}*|passend\\p{L}*|hilfreich\\p{L}*|sauber\\p{L}*|schön\\p{L}*|angemessen\\p{L}*|ausreichend\\p{L}*|gleichmäßig\\p{L}*|logisch\\p{L}*|strukturiert\\p{L}*|abwechslungsreich\\p{L}*|geeignet\\p{L}*|abgestimmt\\p{L}*|höflich\\p{L}*|fehlerfrei\\p{L}*|ähnlich\\p{L}*|passen|passt|leicht\\p{L}*|machbar\\p{L}*|motivier\\p{L}*|typisch\\p{L}*|üblich\\p{L}*|gängig\\p{L}*|häufigst\\p{L}*|relevant\\p{L}*|wesentlich\\p{L}*|nötig\\p{L}*|notwendig\\p{L}*|nützlich\\p{L}*|brauchbar\\p{L}*|für\\s+mich|(?:ich|mir|mich)\\s+(?:\\p{L}+\\s+){0,3}?(?:brauch\\p{L}*|benötig\\p{L}*|wünsch\\p{L}*|vorstell\\p{L}*|erwart\\p{L}*|versteh\\p{L}*|kenn\\p{L}*|kann|könnte|weiß|gefäll\\p{L}*|merk\\p{L}*)|(?:gefällt|hilft|reicht|taugt)\\s+mir)(?!\\p{L})';

// PASST WENN ist fertiger Prompt-Text (Entscheidung eckdaten-und-form): Ein angetippter Vorschlag steht wörtlich im Prompt. Darin ist „du“ die
// KI, die Person steht in der Ich-Form. Anrede der Person: „du“, „dir“, „dich“, „dein…“ als ganzes Wort; nicht in Anführungszeichen („Der
// Brief spricht den Freund mit „du“ an“), nicht als Teil eines Worts („Dutzend“, „Du-Form“, „Deinstallation“)
const PASST_DU = '/(?<![\p{L}\-„"\'‚»«“‘])(?:du|dir|dich|dein(?:e[mnrs]?)?)(?![\p{L}\-“"\'‘«»])/iu';
// Grenzwörter, die ein PASST-WENN-Vorschlag nur trägt, wenn die Person dieselbe Grenze genannt oder gewählt hat (Entscheidung eckdaten-und-form):
// Art => Wörter im Vorschlag. In der Vorlage zählt jedes Wort derselben Art (dazu ZUORDNUNG_GRENZWORT: „max 2 seiten“ deckt „höchstens
// 2 Seiten“). „etwa“ prüft der Server nicht: Aus „ca“ wird „etwa“, das ist keine neue Grenze.
const PASST_GRENZWORT = [
    'genau' => 'genau',
    'höchstens' => 'höchstens|maximal|max\.?|bis\s+zu|nicht\s+(?:mehr|länger)\s+als',
    'mindestens' => 'mindestens|wenigstens|nicht\s+(?:weniger|kürzer)\s+als',
];

/**
 * Taugt ein PASST-WENN-Vorschlag nicht als Satz im Prompt (Entscheidung eckdaten-und-form)? Er spricht die Person mit „du“ an (PASST_DU), oder
 * er trägt ein Grenzwort (PASST_GRENZWORT), dessen Art in keiner Eingabe der Person steht. $vorlage: nur was die Person getippt oder
 * gewählt hat (die Nachrichten der Person mit Idee, Lücken-Antwort, Eckdaten, Inhalten, Umfang und FORM-Wahl), nie die angebotenen
 * Knöpfe der KI. Ergebnis: der Grund oder ''.
 */
function passt_vorschlag_bruch(string $text, string $vorlage): string
{
    if (muster_match(PASST_DU, $text, $x)) {
        return 'spricht die Person mit „' . $x[0] . '“ an (im Prompt ist „du“ die KI, die Person steht in der Ich-Form)';
    }
    foreach (PASST_GRENZWORT as $art => $woerter) {
        $vorlage_art = $woerter . (isset(ZUORDNUNG_GRENZWORT[$art]) ? '|' . ZUORDNUNG_GRENZWORT[$art] : '');
        if (muster_match('/(?<!\p{L})(?:' . $woerter . ')(?!\p{L})/iu', $text, $x)
            && !muster_match('/(?<!\p{L})(?:' . $vorlage_art . ')(?!\p{L})/iu', $vorlage)) {
            return 'Grenzwort „' . $x[0] . '“, das die Person nicht genannt hat (die Zahl ohne Grenzwort, so wie die Person sie gewählt hat)';
        }
    }
    return '';
}
