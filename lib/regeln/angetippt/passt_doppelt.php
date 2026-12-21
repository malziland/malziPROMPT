<?php
// PASST WENN: Punkte, die Inhalt, Zahl, FORM oder Hilfe nur wiederholen.

declare(strict_types=1);

// PASST WENN (Entscheidung passt-wenn: einer statt zwei): So viele Vorschläge der Anfrage 4 prüfen mindestens je eine Sache, die die Person gewählt oder gesagt hat
// (passt_sachen()); höchstens einer ist formal (PASST_FORMAL, prompts/system-prompt.txt). Mit weniger Sachen entfällt die Prüfung.
const PASST_INHALT_MIN = 1;

/**
 * Die Sachen, die die Person bis zur Anfrage 4 gewählt oder gesagt hat, aus ihren Nachrichten ($kontext wie bei antwort_maengel(), in
 * der Form von text2() und text3() der Seite): jeder gewählte Inhalt (INHALTE, durch Komma getrennt), die Antwort auf die Lücke
 * (STICHWORT) und wobei sie am meisten Hilfe braucht (ANFRAGE3_HILFE, je Satz; Entscheidung fragen). Ohne „keine Angabe“, ohne offene Lücke und ohne
 * Sache ohne Inhaltswort (passt_sache_woerter()). Kein Wortvergleich gegen Formulierungen: nur die Zeilen, die die Seite selbst schreibt.
 */
function passt_sachen(string $kontext): array
{
    $zeilen = function (string $kopf) use ($kontext): array {
        muster_match_all('/^' . $kopf . '[ \t]*(.*)$/mu', $kontext, $t);
        return $t[1] ?? [];
    };
    $aus = [];
    foreach ($zeilen('INHALTE:') as $x) {
        array_push($aus, ...explode(', ', $x));
    }
    foreach ($zeilen(ANFRAGE3_HILFE) as $x) {
        array_push($aus, ...text_saetze($x));
    }
    foreach ($zeilen('STICHWORT \(Antwort auf „[^“\n]*“\):') as $x) {
        $aus[] = $x;
    }
    // die nächste Nachricht hängt mit einem Leerzeichen an („Big Ben Gewählt:“); gilt für jede Zeile, nicht nur die Lücke
    $aus = array_map(fn($x) => trim((string)muster_replace('/\s+Gewählt:\s*$/u', '', $x)), $aus);
    return array_values(array_unique(array_filter($aus, fn($x) => $x !== '' && !muster_match('/^(?:keine Angabe|noch offen\b)/iu', $x) && passt_sache_woerter($x) !== [])));
}

/** Die Inhaltswörter einer Sache wie bei passt_punkt_traegt(): ab fünf Buchstaben, ohne Füllwörter und Gesprächsreste, klein. */
function passt_sache_woerter(string $sache): array
{
    muster_match_all('/\p{L}{5,}/u', mb_strtolower(zuordnung_ohne_gespraech($sache)), $x);
    return array_values(array_unique(array_filter($x[0], fn($wort) => !muster_match(FEIN_FUELLWORT, $wort))));
}

/**
 * Prüfen die PASST-WENN-Vorschläge der Anfrage 4 genug Inhalt (Entscheidung passt-wenn)? Ein Vorschlag prüft eine Sache (passt_sachen()), wenn sein
 * Knopf sie trägt wie ein Prüfpunkt einen gewählten Punkt (passt_punkt_traegt(): mindestens die Hälfte ihrer Inhaltswörter steht darin).
 * Prüfen weniger als PASST_INHALT_MIN Vorschläge eine Sache, obwohl es mindestens so viele Sachen gibt, ist das ein Mangel je
 * überzähligem Vorschlag ohne Sache (die späteren; der erste ohne Sache darf der eine formale sein). Er löst die eine neue Anfrage aus
 * (maengel_neu_fragen()), streicht aber nichts (antwort_absichern() kennt ihn nicht): Fehlt es danach weiter, steht das Angebot trotzdem.
 */
function passt_inhalt_maengel(array $vorschlaege, string $kontext): array
{
    $sachen = passt_sachen($kontext);
    if (count($sachen) < PASST_INHALT_MIN) {
        return [];
    }
    $ohne = [];
    foreach (array_values($vorschlaege) as $i => $v) {
        $text = mb_strtolower((string)($v['knopf'] ?? '')); // was die Person sieht und wählt; ein längerer satz wird ohnehin zum Knopf gekürzt, wenn er mehr trägt
        if (array_filter($sachen, fn($s) => passt_punkt_traegt($s, $text, 1)) === []) {
            $ohne[] = $i;
        }
    }
    $fehlen = PASST_INHALT_MIN - (count($vorschlaege) - count($ohne));
    if ($fehlen <= 0) {
        return [];
    }
    return array_map(fn($i) => 'passt_wenn ' . ($i + 1) . ': prüft keine gewählte Sache; höchstens ein Prüfpunkt ist formal, mindestens '
        . PASST_INHALT_MIN . ' prüft, wie die Antwort bei einem gewählten Inhalt, der Antwort auf die Lücke oder der Lage hilft', array_slice($ohne, -min($fehlen, count($ohne))));
}

/** Die Zeilen einer Nachricht der Seite, die mit $kopf beginnen, ohne den Kopf (wie in passt_sachen()). */
function nachricht_zeilen(string $text, string $kopf): array
{
    muster_match_all('/^' . preg_quote($kopf, '/') . '[ \t]*(.*)$/mu', $text, $t);
    return array_map('trim', $t[1] ?? []);
}

/**
 * Die geltende Eckdaten-Zeile: die letzte in den Nachrichten der Person. Ändert sie die Eckdaten nach „zurück“, kann in einer früheren
 * Nachricht noch der alte Stand stehen.
 */
function eckdaten_zeile(string $vorlage): string
{
    $z = nachricht_zeilen($vorlage, ANFRAGE3_ECKDATEN);
    return (string)end($z);
}

/**
 * PASST WENN wiederholt nur eine Zahl (Entscheidung fragen): Ein Vorschlag nennt eine Zahl, die schon in der gewählten FORM oder bei den Eckdaten
 * steht (Zeilen „FORM:“ und ANFRAGE3_ECKDATEN der Nachrichten der Person, $vorlage), und prüft keine gewählte Sache (passt_sachen()):
 * „Es sind 10 Übungsaufgaben“ steht schon in FORM. Nur Struktur: Zahlen (zuordnung_zahlen()) und die Zeilen, die die Seite schreibt.
 * Je Vorschlag ein Mangel; antwort_absichern() streicht ihn.
 */
function passt_zahl_doppelt_maengel(array $vorschlaege, string $vorlage, string $kontext): array
{
    $schon = zuordnung_zahlen(implode(' ', [...nachricht_zeilen($vorlage, 'FORM:'), eckdaten_zeile($vorlage)]));
    if ($schon === []) {
        return [];
    }
    $sachen = passt_sachen($kontext);
    $m = [];
    foreach (array_values($vorschlaege) as $i => $v) {
        $text = (string)($v['knopf'] ?? '') . ' ' . (string)($v['satz'] ?? '');
        $gleich = array_values(array_intersect(zuordnung_zahlen($text), $schon));
        if ($gleich !== [] && array_filter($sachen, fn($s) => passt_punkt_traegt($s, mb_strtolower((string)($v['knopf'] ?? '')), 1)) === []) {
            $m[] = 'passt_wenn ' . ($i + 1) . ': wiederholt nur eine Zahl aus FORM oder den Eckdaten (' . implode(', ', $gleich) . '); prüf stattdessen, ob die Antwort hilft';
        }
    }
    return $m;
}

/**
 * PASST WENN wiederholt nur die gewählte FORM (Entscheidung klassenwahl-und-lehrplan; Beispiel: „Auf keiner Stichwortkarte steht ein ganzer
 * Satz“ neben der FORM „eine Stichwortkarte …, auf der kein ganzer Satz steht“): Ein Vorschlag, dessen Inhaltswörter (passt_sache_woerter())
 * zu mindestens PASST_FORM_ANTEIL in den Zeilen „FORM:“ der Nachrichten der Person stehen (mindestens PASST_FORM_WOERTER Wörter, gleich
 * oder mit gleichem Anfang, getippt_gleich()), und der keine gewählte Sache prüft (passt_sachen()). Je Vorschlag ein Mangel;
 * antwort_absichern() streicht ihn wie eine wiederholte Zahl.
 */
function passt_form_doppelt_maengel(array $vorschlaege, string $vorlage, string $kontext): array
{
    $form = passt_sache_woerter(implode(' ', nachricht_zeilen($vorlage, 'FORM:')));
    if ($form === []) {
        return [];
    }
    $sachen = passt_sachen($kontext);
    $m = [];
    foreach (array_values($vorschlaege) as $i => $v) {
        // Verneinungs- und Mengenwörter („keiner“, „jede“) tragen keinen Inhalt: Die FORM sagt dasselbe oft mit „kein“ oder „je“
        $w = array_values(array_filter(passt_sache_woerter((string)($v['satz'] ?? '') !== '' ? (string)$v['satz'] : (string)($v['knopf'] ?? '')),
            fn($x) => !muster_match('/^(?:kein|nicht|jed|alle|steht|stehen)/u', $x)));
        if (count($w) < PASST_FORM_WOERTER) {
            continue;
        }
        $drin = array_filter($w, fn($x) => array_filter($form, fn($f) => getippt_gleich($x, $f)) !== []);
        if (count($drin) >= PASST_FORM_ANTEIL * count($w)
            && array_filter($sachen, fn($sa) => passt_punkt_traegt($sa, mb_strtolower((string)($v['knopf'] ?? '')), 1)) === []) {
            $m[] = 'passt_wenn ' . ($i + 1) . ': wiederholt nur, was die gewählte FORM festlegt; prüf stattdessen, ob die Antwort beim WOZU hilft';
        }
    }
    return $m;
}
// ab so vielen Inhaltswörtern und so einem Anteil davon in der gewählten FORM gilt ein PASST-WENN-Vorschlag als Wiederholung der FORM
const PASST_FORM_WOERTER = 2;
const PASST_FORM_ANTEIL = 0.8;

/**
 * Zwei PASST-WENN-Vorschläge prüfen dasselbe (Entscheidung fragen): Sie gleichen sich ohne Groß- und Kleinschreibung und Satzzeichen,
 * oder jeder gibt den anderen wieder (passt_gibt_wieder(), dieselbe Definition wie bei angetippten Punkten). Mangel am späteren;
 * antwort_absichern() streicht ihn.
 */
function passt_doppelt_maengel(array $vorschlaege): array
{
    $v = array_values(array_map(fn($x) => (string)($x['satz'] ?? $x['knopf'] ?? ''), $vorschlaege));
    $m = [];
    foreach ($v as $j => $b) {
        foreach (array_slice($v, 0, $j) as $i => $a) {
            if ($b !== '' && passt_gibt_wieder($a, $b) && passt_gibt_wieder($b, $a)) {
                $m[] = 'passt_wenn ' . ($j + 1) . ': doppelt, prüft dasselbe wie Vorschlag ' . ($i + 1);
                break;
            }
        }
    }
    return $m;
}

/**
 * Greift PASST WENN auf, wobei die Person am meisten Hilfe braucht (Entscheidung fragen)? Steht in der Nachricht zu Anfrage 3 bei ANFRAGE3_HILFE
 * eine Antwort mit Inhaltswörtern (passt_sache_woerter(); „Ich fang bei null an“ hat keine), muss mindestens ein Vorschlag sie tragen
 * wie einen gewählten Punkt (passt_punkt_traegt()). Sonst ein Mangel am letzten Vorschlag: Er löst die eine neue Anfrage aus
 * (maengel_neu_fragen()), streicht aber nichts.
 */
function passt_hilfe_maengel(array $vorschlaege, string $kontext): array
{
    $hilfe = [];
    foreach (nachricht_zeilen($kontext, ANFRAGE3_HILFE) as $x) {
        array_push($hilfe, ...array_filter(text_saetze($x), fn($s) => !muster_match('/^keine Angabe/iu', trim($s)) && passt_sache_woerter($s) !== []));
    }
    if ($hilfe === [] || $vorschlaege === []) {
        return [];
    }
    foreach ($vorschlaege as $v) {
        $text = mb_strtolower((string)($v['knopf'] ?? '') . ' ' . (string)($v['satz'] ?? ''));
        if (array_filter($hilfe, fn($s) => passt_punkt_traegt($s, $text, 1)) !== []) {
            return [];
        }
    }
    return ['passt_wenn ' . count($vorschlaege) . ': greift nicht auf, was die KI über die Person wissen soll („' . implode(' ', $hilfe)
        . '“); mindestens ein Punkt prüft, ob die Antwort genau darauf eingeht'];
}
