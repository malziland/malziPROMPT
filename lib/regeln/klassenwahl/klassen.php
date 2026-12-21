<?php
// Klassenwahl: Schulen, Klassen und Klassensatz (Entscheidung klassenwahl-und-lehrplan).

declare(strict_types=1);

// Frage und Warum des Bildschirms; die Seite (seiten_bauen.py) und tests/lauf.php bekommen sie von hier.
const KLASSE_FRAGE = 'In welche Klasse gehst du?';
const KLASSE_BETONT = 'Klasse';
const KLASSE_WARUM = 'Dann passt die KI Wörter und Satzlänge an.';
// Schulen in der Reihenfolge der Knöpfe (zeilenweise, zwei Spalten): Knopf => [Zahl der Klassen, Schulform im gewählten Wert,
// plus zur Schulstufe]. 0 Klassen: Antippen der Schule wählt sofort, die Zahl ist dann die Schulstufe selbst. Welche Klassen eine
// Schule anbietet, liefert klassen_der_schule(). Den gewählten Wert liest klasse_satz(), siehe klassenwahl_wert().
const KLASSENWAHL = [
    'Volksschule' => [4, 'Volksschule', 0],
    'Mittelschule' => [4, 'Mittelschule', 4],
    'Poly' => [0, 'Polytechnische Schule', 9],
    'Berufsschule' => [4, 'Berufsschule', 9],
    'Fachschule' => [4, 'Fachschule', 8],
    'AHS' => [8, 'AHS', 4],
    'HLW' => [5, 'HLW', 8],
    'HAK' => [5, 'HAK', 8],
    'HTL' => [5, 'HTL', 8],
    'BAfEP' => [5, 'BAfEP', 8],
    'Land- und Forstwirtschaft' => [5, 'land- und forstwirtschaftliche Schule', 8],
];

/**
 * Die Klassen, die eine Schule auf der Seite anbietet: alle von 1 bis zur Zahl der Klassen (Entscheidung klassenwahl-und-lehrplan). Bei einer Schule
 * ohne Klassen (Poly) [0]. Leer: die Schule gibt es nicht.
 */
function klassen_der_schule(string $schule): array
{
    if (!isset(KLASSENWAHL[$schule])) {
        return [];
    }
    $anzahl = KLASSENWAHL[$schule][0];
    return $anzahl === 0 ? [0] : range(1, $anzahl);
}

/** Der Wert, den die Seite beim Antippen speichert: „6. Klasse AHS“, bei Poly „Polytechnische Schule“. Null, wenn es die Wahl nicht gibt. */
function klassenwahl_wert(string $schule, int $nr): ?string
{
    if (!in_array($nr, klassen_der_schule($schule), true)) {
        return null;
    }
    $form = KLASSENWAHL[$schule][1];
    return $nr === 0 ? $form : "$nr. Klasse $form";
}

/** Der Klassenbildschirm im Format einer Frage (ohne Vorschläge), wie ihn die Seite zeigt. Auf dem Server ruft sie niemand: Sie hält für Tests und tests/lauf.php fest, was die Seite selbst in JavaScript macht. */
function klasse_frage(): array
{
    return ['frage' => KLASSE_FRAGE, 'betont' => KLASSE_BETONT, 'warum' => KLASSE_WARUM, 'empfohlen' => false, 'vorschlaege' => []];
}

/** Ein eigener Text als Satz: Leerraum zusammengefasst, eckige Klammern zu runden, Großbuchstabe am Anfang, Punkt am Ende. */
function satz(string $t): string
{
    $t = trim((string)muster_replace('/\s+/u', ' ', strtr($t, ['[' => '(', ']' => ')'])));
    if ($t === '') {
        return '';
    }
    if (!muster_match('/\p{Ll}/u', $t) && muster_match_all('/\p{L}{2,}/u', $t) >= 2) {
        $t = mb_strtolower($t); // „FÜR EINE MÜNDLICHE PRÜFUNG“ -> „Für eine mündliche Prüfung“
    }
    $t = mb_strtoupper(mb_substr($t, 0, 1)) . mb_substr($t, 1);
    return muster_match('/[.!?:]$/u', $t) ? $t : $t . '.';
}

/**
 * Der Klassensatz des Prompts aus dem Wert der Klassenwahl (klassenwahl_wert()): Schulstufe ist Klasse plus KLASSENWAHL[…][2],
 * bei der Polytechnischen Schule die 9. Schulstufe. Leer, wenn der Wert keine Wahl der Klassenwahl ist.
 */
function klasse_satz(string $wert): string
{
    foreach (KLASSENWAHL as $schule => [, $form, $plus]) {
        foreach (klassen_der_schule($schule) as $nr) {
            if (klassenwahl_wert($schule, $nr) === $wert) {
                return $nr === 0 ? "Ich gehe in Österreich in die $plus. Schulstufe ($form)." : 'Ich gehe in Österreich in die ' . ($nr + $plus) . ". Schulstufe ($wert).";
            }
        }
    }
    return '';
}

/** Ist das ein Wert der Klassenwahl? Ohne gültige Klasse lehnt der Server Anfragen und Bauten ab (Entscheidung klassenwahl-und-lehrplan). */
function klasse_gueltig(mixed $wert): bool
{
    return is_string($wert) && klasse_satz($wert) !== '';
}

/** Der Klassensatz des Prompts aus den gewählten Teilen. */
function bau_klasse(array $w): string
{
    $satz = klasse_satz((string)($w['klasse'] ?? ''));
    $kind = kind_wortgruppe($w['kind'] ?? '');
    return $satz !== '' && $kind !== '' ? mb_strtoupper(mb_substr($kind, 0, 1)) . mb_substr($kind, 1) . ' geht' . mb_substr($satz, mb_strlen('Ich gehe')) : $satz;
}
