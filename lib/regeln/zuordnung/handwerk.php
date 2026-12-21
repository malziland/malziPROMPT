<?php
// Zuordnung: erfundenes Prompt-Handwerk und Brüche in der FORM.

declare(strict_types=1);

// Art der AUFGABE (Entscheidung ablauf): welches Prompt-Handwerk zur gewählten AUFGABE passt. Gesucht wird in AUFGABE, FORM,
// PASST WENN und der Idee, nie im WOZU („für den Test lernen“ macht aus einer Präsentation keine Übung). Mehrere Arten sind möglich.
const ZUORDNUNG_ART = [
    'üben' => 'übung\p{L}*|übungs\p{L}*|üben|(?<!haus)aufgaben?|quiz\p{L}*|abfrag\p{L}*|frag\p{L}*\s+mich|\p{L}*lernkarte\p{L}*|karteikarte\p{L}*|\p{L}*blatt|\p{L}*blätter|probe(?:test|schularbeit)\p{L}*|rechnungen',
    'lernen' => 'erklär\p{L}*|zusammenfass\p{L}*|lernzettel\p{L}*|lern\p{L}*|versteh\p{L}*|wiederhol\p{L}*',
    'vortrag' => 'präsentation\p{L}*|präsentier\p{L}*|referat\p{L}*|folie\p{L}*|vortrag\p{L}*|rede|plakat\p{L}*|handout\p{L}*',
    'text' => 'aufsatz\p{L}*|\p{L}*text\p{L}*|\p{L}*brief\p{L}*|e-?mail\p{L}*|mail\p{L}*|bewerbung\p{L}*|lebenslauf\p{L}*|\p{L}*schreiben|geschichte|erörterung\p{L}*|artikel\p{L}*|bericht\p{L}*|erzählung\p{L}*|gedicht\p{L}*|kommentar\p{L}*|schreib\p{L}*|diplomarbeit\p{L}*|abschlussarbeit\p{L}*|seminararbeit\p{L}*|facharbeit\p{L}*|hausarbeit\p{L}*|vwa',
    'rückmeldung' => 'rückmeldung\p{L}*|feedback|korrigier\p{L}*|korrektur\p{L}*|verbesser\p{L}*|überprüf\p{L}*|kontrollier\p{L}*|bewert\p{L}*',
    'plan' => '\p{L}*plan|\p{L}*pläne|etappe\p{L}*|planen',
];
// Prompt-Handwerk, das nur zu bestimmten Arten passt (zuordnung_handwerk_fremd()): Muster => Arten. 'rechnen' gilt, wenn gerechnet
// wird (MUSTER_MATHE in den Eingaben). Lösungen und Übungen nur beim Üben mit Aufgaben, Einstieg bis Schluss nur bei Vortrag und
// Text, Begründungen nur bei einer Rückmeldung. Was die Person selbst genannt hat, passt immer.
const ZUORDNUNG_HANDWERK_ART = [
    'lösungsweg\p{L}*|rechenweg\p{L}*' => ['rechnen'],
    'lösung(?:en)?|übung(?:en)?|übungsaufgabe(?:n)?|selbstkontrolle' => ['üben'],
    'einleitung|einstieg|hauptteil|(?<!zum\s)(?<!am\s)schluss|schlussteil' => ['vortrag', 'text'],
    'begründung(?:en)?' => ['rückmeldung'],
    'merksatz|merksätze(?:n)?' => ['lernen', 'üben'],
];
// Bedingungen, die die KI beim Ausformulieren gern erfindet (zuordnung_handwerk_fremd()): Muster => Arten, zu denen sie passen
// ([] = nie von selbst, nur wenn die Person es gesagt hat). Nur echte Einschränkungen: „direkt“, „Fließtext“ oder ein bloßes
// „zusätzlich“ sind meist harmloses Ausformulieren (Fehlalarme in Satz 10, Runde 3), „keine zusätzlichen Erklärungen“ nicht.
const ZUORDNUNG_BEDINGUNG = [
    'in\s+(?:ganzen|vollständigen)\s+sätzen|ganze[n]?\s+sätze|vollständige[n]?\s+sätze' => [],
    '(?:kein\p{L}*|ohne)\s+(?:\p{L}+\s+)?zusätzlich\p{L}*' => [],
    'beibehalt\p{L}*|behalt\p{L}*' => [],
    'direkt\s+(?:\p{L}+\s+)?(?:ablesen|ablesbar\p{L}*|abzulesen)|ablesen|ablesbar\p{L}*|abzulesen' => [],
    'schritt\s+für\s+schritt' => ['rechnen'],
    'begründ\p{L}*' => ['rückmeldung'],
    'getrennt\p{L}*|gesondert\p{L}*|separat\p{L}*' => ['üben'],
];
// Teile eines Aufbaus, nach denen die KI gern Inhalte aufzählt („Einstieg mit Lebensdaten, Hauptteil mit …“)
const ZUORDNUNG_GLIEDERUNG = 'einstieg|einleitung|hauptteil|schluss|schlussteil|teil';

/** Die Arten der AUFGABE (ZUORDNUNG_ART) und 'rechnen', wenn gerechnet wird. */
function zuordnung_art(array $w): array
{
    $t = mb_strtolower(implode("\n", [(string)($w['aufgabe'] ?? ''), (string)($w['form'] ?? ''), ...array_map('strval', (array)($w['passt_wenn'] ?? [])), (string)($w['idee'] ?? '')]));
    $arten = array_keys(array_filter(ZUORDNUNG_ART, fn($m) => muster_match('/(?<!\p{L})(?:' . $m . ')(?!\p{L})/u', $t) === 1));
    if (muster_match('/' . MUSTER_MATHE . '/iu', implode("\n", zuordnung_eingaben($w)))) {
        $arten[] = 'rechnen';
    }
    return $arten;
}

/**
 * Erfundenes Prompt-Handwerk in FORM und PASST WENN der Zuordnung, als Befund für den zweiten Versuch (nie hart; Entscheidung ablauf):
 * ein Teil, der nicht zur Art der AUFGABE passt (ZUORDNUNG_HANDWERK_ART: „Lösungen“ bei einer Präsentation, „Hauptteil“ bei Lernkarten,
 * „Lösungsweg“ ohne Rechnen); eine Bedingung, die niemand gesagt hat (ZUORDNUNG_BEDINGUNG: „in ganzen Sätzen“, „keine zusätzlichen
 * Erklärungen“, „Struktur beibehalten“, „direkt ablesen“, „Schritt für Schritt“ ohne Rechnen); ein Inhalt in einem Aufbau, der in keiner
 * Eingabe steht („Einstieg mit Lebensdaten“): Ein Wort passt nur zu einem Wort der Eingaben, das sein Anfang ist und höchstens drei Buchstaben kürzer, oder umgekehrt („Werken“ zu „Werke“, nicht „Lebensdaten“
 * zu „Leben“). Was die Person selbst geschrieben oder gewählt hat, ist nie ein Befund.
 */
function zuordnung_handwerk_fremd(array $z, array $w): array
{
    $arten = zuordnung_art($w);
    $eingaben = mb_strtolower(implode("\n", [...zuordnung_eingaben($w), (string)($w['hintergrund_satz'] ?? '')]));
    $aus = [];
    foreach (['FORM' => [(string)$z['form']], 'PASST WENN' => array_map('strval', $z['passt_wenn'])] as $name => $texte) {
        $t = implode("\n", $texte);
        foreach (ZUORDNUNG_HANDWERK_ART as $muster => $passt) {
            if (array_intersect($passt, $arten) !== [] || !muster_match_all('/(?<!\p{L})(?:' . $muster . ')(?!\p{L})/iu', $t, $x)) {
                continue;
            }
            foreach (array_unique(array_map('mb_strtolower', $x[0])) as $wort) {
                if (!zuordnung_sache_im_text($wort, $eingaben)) {
                    $aus[] = "$name: „{$wort}“ passt nicht zu dieser Aufgabe (nicht gewählt)";
                }
            }
        }
        foreach (ZUORDNUNG_BEDINGUNG as $muster => $passt) {
            $re = '/(?<!\p{L})(?:' . $muster . ')(?!\p{L})/iu';
            if (array_intersect($passt, $arten) !== [] || muster_match($re, $eingaben) || !muster_match_all($re, $t, $x)) {
                continue;
            }
            foreach (array_unique(array_map('mb_strtolower', $x[0])) as $wort) {
                $aus[] = "$name: Bedingung „{$wort}“ dazugekommen (steht in keiner Eingabe)";
            }
        }
    }
    // Inhalte in einem Aufbau („Hauptteil mit …“, „Einstieg: …“): jedes Hauptwort ab fünf Buchstaben aus den Eingaben
    muster_match_all('/\p{L}+/u', zuordnung_norm($eingaben), $q);
    $quelle = array_values(array_unique(array_filter($q[0], fn($v) => mb_strlen($v) >= 4)));
    $frei = array_flip([...FEIN_ERLAUBT, ...SATZ_ERLAUBT, ...DEUTEN_STOPPWORT, ...FORM_FUELLWORT, 'titel', 'bilder', 'bild']);
    $passt = fn(string $n) => array_filter($quelle, fn($v) => str_starts_with($n, $v) && mb_strlen($n) - mb_strlen($v) <= 3
        || str_starts_with($v, $n) && mb_strlen($v) - mb_strlen($n) <= 3) !== [];
    if (muster_match_all('/(?<!\p{L})(?:' . ZUORDNUNG_GLIEDERUNG . ')\s*(?:mit|über|zu[mr]?|:)\s+([^.;!?]+)/iu', (string)$z['form'], $seg)) {
        foreach ($seg[1] as $s) {
            muster_match_all('/(?<![\p{L}-])\p{Lu}[\p{L}-]*\p{Ll}/u', $s, $n);
            foreach (array_merge(...array_map(fn($x) => explode('-', mb_strtolower($x)), [...$n[0], ''])) as $wort) {
                if (mb_strlen($wort) < 5 || isset($frei[$wort]) || muster_match('/^(?:' . KONZEPT_EINHEIT . '|' . ZUORDNUNG_FORM_TEIL . '|' . ZUORDNUNG_HANDWERK . '|' . ZUORDNUNG_GLIEDERUNG . ')$/u', $wort)
                    || $passt(zuordnung_norm($wort))) {
                    continue;
                }
                $aus[] = "FORM: Inhalt „{$wort}“ im Aufbau dazugekommen (steht in keiner Eingabe)";
            }
        }
    }
    return array_values(array_unique($aus));
}

/**
 * Hängt ein „so“ ohne seinen Nebensatz? $nach: die Wörter nach „so“ bis zum Satzende. Ja, wenn nichts folgt, wenn sie auf ein Hilfs-
 * oder Tätigkeitswort des Aufbaus oder eine abgetrennte Vorsilbe enden („so aufgebaut sein“, „so gestalten“, „so an“) oder auf ein
 * Mittelwort in einem Satz mit „ist“, „soll“, „wird“ („Die Antwort ist so aufgebaut.“). „Mach es nicht so kompliziert.“ hängt nicht.
 */
function zuordnung_so_haengt(string $nach, string $satz): bool
{
    if ($nach === '') {
        return true;
    }
    $w = muster_split('/\s+/u', mb_strtolower($nach)) ?: [''];
    $letztes = end($w);
    return (bool)muster_match('/^(?:sein|werden|aussehen|wirken|an|aus|vor|ein|dar|auf|um|hin|machen|gestalten|aufbauen|schreiben|darstellen|formulieren|gliedern|ordnen)$/u', $letztes)
        || muster_match('/^(?:ge\p{L}+t|\p{L}+iert|\p{L}+gebaut|\p{L}+geteilt|\p{L}+gestellt|\p{L}+geordnet)$/u', $letztes)
            && muster_match('/(?<!\p{L})(?:ist|sind|soll|sollen|wird|werden|sein|bleibt|bleiben)(?!\p{L})/iu', $satz);
}

// Tätigkeitswörter, mit denen ein FORM-Satz an die KI beginnt (Du-Form, mit oder ohne -e): Ein Satz, der so beginnt, ist kein
// Bruchstück (zuordnung_form_bruch()). Wörter, die auch ein Hauptwort sind („Frage“, „Teile“, „Liste“), zählen nur ohne -e.
const FORM_TAETIGKEIT = 'erstell|gib|schreib|nenn|mach|erklär|zeig|glieder|beginn|ordn|fass|stell|füg|verwend|nutz|halt|setz|formulier|schließ|sortier|bau|gestalt|leg|prüf|markier|ergänz|wiederhol|lass|bring|nimm|benutz|bleib|sprich|antwort|unterteil|zähl|übersetz|korrigier|vergleich|bewert|wähl|trenn|gruppier|heb|kennzeichn|fang|sag|biet|zeichn|entwirf|führ|richt|begründ|überprüf|präsentier|verfass|liefer|notier|beschreib|vermeid|verzicht|denk|stütz|beschränk|berücksichtig|erzähl|lies|hilf|samml|such|plan|stell|füll|wechsel|wechsl|verbind|fett|kürz|teil|frag|list';
// Wörter ohne Tätigkeit: Artikel, Verhältnis- und Bindewörter, Zahlwörter, Mengenwörter
const FORM_OHNE_TAETIGKEIT = 'der|die|das|den|dem|des|ein|eine|einen|einem|einer|eines|mit|ohne|auf|in|im|am|an|zum|zur|zu|von|vom|aus|bei|für|über|unter|nach|vor|als|je|pro|jeweils|bis|und|oder|sowie|samt|plus|nur|genau|etwa|ca|circa|höchstens|mindestens|maximal|insgesamt|jede|jeder|jedes|jedem|jeden|zwei|drei|vier|fünf|sechs|sieben|acht|neun|zehn|elf|zwölf|zwanzig';

/**
 * Bruchstücke in FORM der Zuordnung, als Befund für den zweiten Versuch (nie hart; Entscheidung ablauf): ein Satz ohne Tätigkeit
 * („20 Lernkarten.“, „Auf Englisch.“: außer dem ersten Wort nur Hauptwörter, Zahlen und FORM_OHNE_TAETIGKEIT, und das erste Wort ist
 * kein Tätigkeitswort aus FORM_TAETIGKEIT und steht nicht vor „mir“, „mich“ …); ein hängendes „so“ („Die Tabelle soll so aufgebaut
 * sein.“: „so“ und danach bis zum Satzende höchstens vier Wörter ohne „wie“, „dass“, „als“ oder Komma).
 */
function zuordnung_form_bruch(array $z): array
{
    $aus = [];
    foreach (text_saetze((string)$z['form']) as $s) {
        $s = trim($s);
        if ($s === '') {
            continue;
        }
        $kern = rtrim($s, ' .!?');
        if (muster_match('/(?<!\p{L})so((?:\s+[\p{L}-]+){0,4})$/iu', $kern, $so) && !muster_match('/(?<!\p{L})(?:wie|dass|als|weiter)(?!\p{L})/iu', $so[0])
            && !muster_match('/^so$/iu', $kern) && zuordnung_so_haengt(trim($so[1]), $kern)) {
            $aus[] = "FORM: hängendes „so“ („{$kern}“)";
            continue;
        }
        muster_match_all('/[\p{L}-]+/u', $kern, $x);
        $woerter = $x[0];
        if ($woerter === []) {
            continue;
        }
        $erstes = mb_strtolower($woerter[0]);
        $zweites = mb_strtolower($woerter[1] ?? '');
        if (muster_match('/^(?:' . FORM_TAETIGKEIT . ')e?$/u', $erstes) && !muster_match('/^(?:frage|teile|liste)$/u', $erstes) || $erstes === 'achte'
            || muster_match('/^(?:mir|mich|dir|dich|uns|es|ihn|sie)$/u', $zweites)) {
            continue;
        }
        $taetig = array_filter(array_slice($woerter, 1), fn($v) => muster_match('/^\p{Ll}/u', $v) && !muster_match('/^(?:' . FORM_OHNE_TAETIGKEIT . ')$/u', $v));
        if ($taetig === [] && !muster_match('/^\p{Ll}/u', $woerter[0])) {
            $aus[] = "FORM: Satzbruchstück („{$kern}“)";
        }
    }
    return $aus;
}
