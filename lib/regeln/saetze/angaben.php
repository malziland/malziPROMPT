<?php
// Sätze zu Angaben, die die Person noch einträgt.

declare(strict_types=1);

const BEISPIEL_ANGABE = 'angabe';
const ANGABE_ALLGEMEIN = 'die Angabe der Schule';
const SATZ_ANGABE_UNTEN = ' füge ich unter diesem Prompt ein.';
// Wie die Angabe zu benutzen ist, sagen AUFGABE und FORM: „Rechne meine Aufgabe nicht vor, sondern zeig es an einem
// ähnlichen Beispiel“ geht dem festen Satz vor, darum nennt er die Rangfolge selbst
const SATZ_ANGABE_PUNKTE = 'Halte dich an jeden Punkt darin, außer AUFGABE oder FORM sagen etwas anderes.';
const ANGABE_MAX = 80; // Zeichen der Wortgruppe
// Wenn nicht die Person selbst zur Schule geht, sondern ihr Kind (ein Elternteil tippt, Entscheidung klassenwahl-und-lehrplan): das Feld kind der ersten Anfrage
// („mein Sohn“, „meine Tochter“, „mein Kind“; auch unser/unsere, Enkel, Enkelin). Der Klassen-Satz sagt dann, wer in die Schulstufe geht.
const KIND_MUSTER = '(?:(?:mein|unser) (?:sohn|bub|kind|enkel)|(?:meine|unsere) (?:tochter|enkelin))';
// Ein Zeichen eines Namens im Satz: kein Satzende, außer ein Punkt an einer Zahl („zur 2. Schularbeit“, „Kap. 4“)
const NAME_ZEICHEN = '(?:(?![.!?] ).|(?<=\\d)\\. |\\. (?=\\d))';
// Der Klassen-Satz des Servers, in beiden Formen (Ich-Form und Kind-Form), für alle Stellen, die ihn erkennen müssen
const KLASSE_SATZ_MUSTER = '(?:Ich gehe|(?:Mein|Unser) (?:Sohn|Bub|Kind|Enkel) geht|(?:Meine|Unsere) (?:Tochter|Enkelin) geht) in Österreich in die \\d{1,2}\\. Schulstufe(?: \\([^)]*\\))?\\.';

// Welche getippten Wörter das Feld kind belegen (Einzahl und Mehrzahl); ein anderes Kind-Wort belegt es nicht
const KIND_BELEG = ['sohn' => '(?:sohn|söhne|sohnes)', 'bub' => '(?:bub|buben|bua)', 'kind' => '(?:kind|kinder|kindes)',
    'tochter' => '(?:tochter|töchter)', 'enkel' => '(?:enkel|enkels)', 'enkelin' => '(?:enkelin|enkelinnen)'];

/** Das Kind als Wortgruppe („mein Sohn“), nur in den Formen von KIND_MUSTER, sonst leer. */
function kind_wortgruppe(mixed $k): string
{
    $k = mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', is_string($k) ? $k : ''), " .,;:!?"));
    if (!muster_match('/^' . KIND_MUSTER . '$/u', $k)) {
        return '';
    }
    [$besitz, $wer] = explode(' ', $k, 2);
    return $besitz . ' ' . mb_strtoupper(mb_substr($wer, 0, 1)) . mb_substr($wer, 1);
}

/** Die Angabe der Schule als Wortgruppe mit bestimmtem Artikel („die Angabe zum Praxisbericht“), sonst leer. */
function angabe_wortgruppe(mixed $a): string
{
    $a = trim((string)muster_replace('/\s+/u', ' ', is_string($a) ? $a : ''), " .,;:!?");
    return mb_strlen($a) <= ANGABE_MAX && muster_match('/^(?:die|das|den)\s+\p{L}/u', $a) === 1 && !muster_match('/[?!:;"„“]/u', $a)
        && muster_match('/^' . NAME_ZEICHEN . '+$/u', $a) === 1 ? $a : ''; // kein „. “ außer bei Zahlen („Prof. Huber“), sonst fände feinschliff_fest() die Sätze nicht
}

/** Die festen Sätze zur Angabe der Schule, wenn die Person sie angetippt hat (beispiel 'angabe'), sonst keine. */
function angabe_saetze(array $w): array
{
    if (trim((string)($w['beispiel'] ?? '')) !== BEISPIEL_ANGABE) {
        return [];
    }
    $a = angabe_wortgruppe($w['angabe'] ?? '') ?: ANGABE_ALLGEMEIN;
    return [mb_strtoupper(mb_substr($a, 0, 1)) . mb_substr($a, 1) . SATZ_ANGABE_UNTEN, SATZ_ANGABE_PUNKTE];
}

/**
 * Liegt Inhalt der Person unter dem Prompt (Angabe der Schule, eigener Text oder eigenes Material, material_satz())? Dann fehlt nichts
 * (Entscheidung fragen): weder das Beigelegte selbst noch ein Teil oder Wert daraus, und kein Satz aus fehlt bleibt stehen. Der Server kennt nur,
 * dass etwas beiliegt, nicht, was darin steht; ein Vergleich der Wörter fand „die 4 Punkte der Vorgabe“ zur „Angabe“
 * nicht. Was dann noch wirklich fehlt, fragt die Ziel-KI nach dem festen Satz in ERST FRAGEN. Ein
 * Vorbild (Blatt im Anhang) zählt nicht: Von ihm gilt nur der Aufbau, nicht der Inhalt (FIXSATZ_VORBILD).
 */
function fehlt_mitgegeben(array $w): bool
{
    return angabe_saetze($w) !== [] || trim((string)($w['eigener_text'] ?? '')) !== '' || material_satz($w) !== '';
}
