<?php
// Eckdaten: Arten, Bezüge, Einheiten, Sachen.

declare(strict_types=1);

// Anfrage 1 schlägt je AUFGABE-Vorschlag bis zu ECKDATEN_FRAGEN_MAX Eckdaten-Fragen vor: die Art aus ECKDATEN_ARTEN, die Frage als
// ganzen Satz und bei Arten mit Zahl übliche Werte als Zahl und Einheit. Der Server prüft nur die Struktur (eckdaten_knoepfe()):
// ECKDATEN_WERTE Werte, verschieden, nach Umrechnung streng steigend, Einheit aus der Liste der Art. Fällt eine Frage durch, entfällt
// ihre Reihe; bleibt keine, zeigt die Seite die Frage nur mit dem Freifeld. Den Satz im Prompt setzt immer der Server (eckdaten_satz()).
const ECKDATEN_FRAGEN_MAX = 2;
const ECKDATEN_WERTE = [2, 3];       // so viele Werte hat eine Frage mit Zahl, einschließlich
const ECKDATEN_ZAHL_MAX = 10000;     // größere Zahlen nimmt der Server nicht an
const ECKDATEN_EIGEN_MAX = 300;      // Zeichen für „Anders, ich schreib's selbst“ auf der Eckdaten-Seite
// Überschrift der Seite bei zwei Fragen; bei einer ist die Frage selbst die Überschrift
const ECKDATEN_UEBERSCHRIFT = 'Noch zwei kurze Fragen';
const ECKDATEN_UEBERSCHRIFT_BETONT = 'Fragen';
// Die Eckdaten-Seite entfällt nie ganz (Entscheidung eckdaten-und-form): Hat die AUFGABE keine gültige Eckdaten-Frage, fragt die Seite mit dem Freifeld
// nach Zahlen, die nur die Person kennt. Diese Frage hat keine Art; offen gelassen, fragt ERST FRAGEN sie nicht.
const ECKDATEN_FRAGE_OFFEN = 'Gibt es Zahlen, die die KI wissen muss?';
const ECKDATEN_FRAGE_OFFEN_BETONT = 'Zahlen';
const ECKDATEN_WARUM_OFFEN = 'Etwa wie lang, wie viele, bis wann oder wie teuer. Wenn nicht, einfach weiter.';
// Neben gezielten Fragen steht immer auch die offene Frage nach weiteren Zahlen (Entscheidung fragen): Sonst nennt die Person nur, wonach gefragt ist,
// und Gehalt, Dienstzeiten oder Entfernung gehen verloren. Das Schreibfeld der Seite nimmt beides an.
const ECKDATEN_FRAGE_WEITERE = 'Gibt es noch andere Zahlen oder Termine, die die KI wissen muss?';
// Bezug einer Eckdaten-Frage in der Nachricht an die Zuordnung (zuordnen_eingabe())
const ECKDATEN_BEZUG_TEXT = ['antwort' => 'Größe der Antwort, gehört in form', 'material' => 'Größe der eigenen Arbeit der Person, gehört in lage',
    'lage' => 'Lage der Person, gehört in lage'];
// Wartekarte vor FORM (Entscheidung ablauf): die gewählten Werte, je Art in ihrer kurzen Form, sonst der zweite Satz
const SATZ_WARTEN_ECKDATEN = 'Gleich kommen Vorschläge, die zu {werte} passen.';
const SATZ_WARTEN = 'Gleich kommen Vorschläge, die zu deinen Antworten passen.';

// Bezug eines Eckdatums (Entscheidung eckdaten-und-form): wessen Größe die Frage misst. Der Baustein des festen Satzes folgt aus dem Bezug, nicht aus
// der Art: die Antwort der KI in FORM, das eigene Material und die Lage der Person im HINTERGRUND.
const ECKDATEN_BEZUG = ['antwort' => 'form', 'material' => 'hintergrund', 'lage' => 'hintergrund'];
// Einheiten: Kennung => [Einzahl, Mehrzahl, Mehrzahl im Dativ, falls anders]. Einzahl gilt bis einschließlich 1 („1 Woche“, „½ Seite“),
// darüber die Mehrzahl; der Dativ gilt in Sätzen mit „in“ („Der Test ist in 3 Tagen.“).
const ECKDATEN_EINHEITEN = [
    'minute' => ['Minute', 'Minuten'], 'stunde' => ['Stunde', 'Stunden'], 'tag' => ['Tag', 'Tage', 'Tagen'], 'woche' => ['Woche', 'Wochen'],
    'monat' => ['Monat', 'Monate', 'Monaten'], 'wort' => ['Wort', 'Wörter'], 'satz' => ['Satz', 'Sätze'], 'absatz' => ['Absatz', 'Absätze'],
    'zeile' => ['Zeile', 'Zeilen'], 'seite' => ['Seite', 'Seiten'], 'euro' => ['Euro', 'Euro'], 'aufgabe' => ['Aufgabe', 'Aufgaben'],
    'frage' => ['Frage', 'Fragen'], 'folie' => ['Folie', 'Folien'], 'beispiel' => ['Beispiel', 'Beispiele'],
    'lernkarte' => ['Lernkarte', 'Lernkarten'], 'vokabel' => ['Vokabel', 'Vokabeln'], 'idee' => ['Idee', 'Ideen'],
];
// Arten von Eckdaten (Entscheidung eckdaten-und-form). bezug: die Bezüge, die zur Art passen; der erste gilt, wenn die KI keinen passenden nennt. Der
// Baustein folgt aus dem Bezug (ECKDATEN_BEZUG). Mit Zahl: einheiten (Kennung => Faktor zur Umrechnung auf die kleinste Einheit; null:
// nicht umrechenbar, dann müssen alle Werte dieselbe Einheit haben) oder sache (das Gezählte nennt die KI mit dem Hauptwort ihrer Frage,
// eckdaten_sache_in_frage(); keine feste Liste, die die Sache verbiegt), satz je Bezug ({wert} wie „5 Minuten“; dativ: Mehrzahl im
// Dativ), warten (kurze Form für die Wartekarte). Einzahl und Mehrzahl (Entscheidung fragen): Der Wert ist in keinem Satz das Subjekt, und kein
// Verb oder Begleiter hängt an der Zahl. Grenzneutral: Kein Satz trägt eine Grenze („höchstens“, „mindestens“, „etwa“), denn ein Knopf
// sagt nur den Wert; eine Grenze steht nur, wo die Person sie nennt (getippt, eckdaten_eigen_rest()). Ohne Zahl: knoepfe (Knopftext => Satz im Prompt), nur für Fakten der Lage, die nur die Person
// kennt; die Werte der KI zählen dann nicht.
const ECKDATEN_ARTEN = [
    'redezeit' => ['bezug' => ['antwort'], 'einheiten' => ['minute' => 1, 'stunde' => 60], 'satz' => ['antwort' => 'Die Präsentation dauert {wert}.'], 'warten' => '{wert} Redezeit'],
    'gespraechsdauer' => ['bezug' => ['antwort'], 'einheiten' => ['minute' => 1, 'stunde' => 60], 'satz' => ['antwort' => 'Das Gespräch dauert {wert}.'], 'warten' => '{wert} Gesprächsdauer'],
    'textlaenge' => ['bezug' => ['antwort', 'material'], 'einheiten' => ['wort' => null, 'satz' => null, 'absatz' => null, 'zeile' => null, 'seite' => null],
        'satz' => ['antwort' => 'Der Text ist {wert} lang.', 'material' => 'Meine Arbeit ist {wert} lang.'], 'warten' => '{wert}'],
    'bis_test' => ['bezug' => ['lage'], 'einheiten' => ['tag' => 1, 'woche' => 7, 'monat' => 30], 'satz' => ['lage' => 'Der Test ist in {wert}.'], 'dativ' => true, 'warten' => '{wert} bis zum Test'],
    'bis_termin' => ['bezug' => ['lage'], 'einheiten' => ['tag' => 1, 'woche' => 7, 'monat' => 30], 'satz' => ['lage' => 'Der Termin ist in {wert}.'], 'dativ' => true, 'warten' => '{wert} bis zum Termin'],
    'zeitraum' => ['bezug' => ['lage'], 'einheiten' => ['tag' => 1, 'woche' => 7, 'monat' => 30], 'satz' => ['lage' => 'Der Zeitraum dafür ist {wert}.'], 'warten' => '{wert}'],
    'lernzeit_pro_tag' => ['bezug' => ['lage'], 'einheiten' => ['minute' => 1, 'stunde' => 60], 'satz' => ['lage' => 'Ich habe pro Tag {wert} zum Lernen.'], 'warten' => '{wert} pro Tag'],
    'zeit_pro_tag' => ['bezug' => ['lage'], 'einheiten' => ['minute' => 1, 'stunde' => 60], 'satz' => ['lage' => 'Ich habe pro Tag {wert} Zeit dafür.'], 'warten' => '{wert} pro Tag'],
    'tage_pro_woche' => ['bezug' => ['lage'], 'einheiten' => ['tag' => 1], 'satz' => ['lage' => 'Ich habe pro Woche an {wert} Zeit dafür.'], 'dativ' => true, 'warten' => '{wert} pro Woche'],
    'budget' => ['bezug' => ['lage'], 'einheiten' => ['euro' => 1], 'satz' => ['lage' => 'Das Budget ist {wert}.'], 'warten' => '{wert}'],
    'anzahl' => ['bezug' => ['antwort', 'material', 'lage'], 'sache' => true,
        'satz' => ['antwort' => 'Die Antwort umfasst {wert}.', 'material' => 'Meine Arbeit umfasst {wert}.', 'lage' => 'Dabei geht es um {wert}.'], 'warten' => '{wert}'],
    'wer_praesentiert' => ['bezug' => ['lage'], 'knoepfe' => ['allein' => 'Ich halte die Präsentation allein.', 'zu zweit' => 'Wir präsentieren zu zweit.',
        'Gruppe' => 'Wir präsentieren als Gruppe.']],
    'versand' => ['bezug' => ['lage'], 'knoepfe' => ['per E-Mail' => 'Ich schicke es per E-Mail.', 'per Post' => 'Ich schicke es per Post.',
        'persönlich' => 'Ich gebe es persönlich ab.']],
    // Keine Art für eine Wahl über die Antwort ohne Zahl (Entscheidung eckdaten-und-form): Worauf eine Rückmeldung achtet, ist keine Größe und kein
    // Fakt, den nur die Person kennt, sondern eine Wahl zu FORM; Anfrage 3 schlägt sie dort vor. Ein fester Satz dafür stünde ohne Bezug vorn in FORM.
];

/** Der Bezug eines Eckdatums der Art $art (Entscheidung eckdaten-und-form): der gewünschte, wenn er zur Art passt, sonst der erste der Art. */
function eckdaten_bezug(string $art, mixed $wunsch = ''): string
{
    $erlaubt = ECKDATEN_ARTEN[$art]['bezug'] ?? ['antwort'];
    return is_string($wunsch) && in_array($wunsch, $erlaubt, true) ? $wunsch : $erlaubt[0];
}

/** Der Baustein eines Eckdaten-Werts: aus seinem Bezug (ECKDATEN_BEZUG), nicht aus der Art. */
function eckdaten_baustein(array $e): string
{
    return ECKDATEN_BEZUG[eckdaten_bezug($e['art'], $e['bezug'] ?? '')];
}

/** Ist $wort als gezähltes Hauptwort zulässig (ein Wort aus Buchstaben, höchstens 30 Zeichen)? Nur Struktur. */
function eckdaten_sache_gueltig(mixed $wort): bool
{
    return is_string($wort) && muster_match('/^\p{L}[\p{L}-]{1,29}$/u', trim($wort)) === 1;
}

/** Ein Wort für den Vergleich gezählter Hauptwörter: klein, Umlaute ohne Punkte („Bücher“ -> „bucher“, damit es zu „Buch“ passt). */
function eckdaten_sache_klein(string $wort): string
{
    return strtr(mb_strtolower(trim($wort)), ['ä' => 'a', 'ö' => 'o', 'ü' => 'u']);
}

/** Der Stamm eines gezählten Hauptworts für den Vergleich: klein, ohne die letzten zwei Buchstaben, mindestens drei („Folien“ -> „foli“). */
function eckdaten_sache_stamm(string $wort): string
{
    $w = eckdaten_sache_klein($wort);
    return mb_substr($w, 0, max(3, mb_strlen($w) - 2));
}

/**
 * Ist $wort eine Form des gezählten Hauptworts $sache oder ein zusammengesetztes Wort, das auf ihm endet? Die eine Definition für Frage,
 * Knöpfe und Prompt (Entscheidung eckdaten-und-form). Eine Form beginnt mit dem Stamm der Sache („Folie“, „Folien“; „Buch“, „Bücher“). Ein zusammengesetztes
 * Wort endet auf dem Stamm („Übungsaufgaben“ zu „Aufgaben“); ist der Stamm kürzer als vier Buchstaben, nur auf der ganzen Sache
 * („Ausflugsorte“ zu „Orte“, nicht „Antworten“). Nur Struktur, keine Wortliste.
 */
function eckdaten_sache_wort(string $wort, string $sache): bool
{
    $w = eckdaten_sache_klein($wort);
    $stamm = eckdaten_sache_stamm($sache);
    if ($w === '' || $stamm === '') {
        return false;
    }
    return str_starts_with($w, $stamm)
        || (mb_strlen($stamm) >= 4 ? str_ends_with(eckdaten_sache_stamm($w), $stamm) : str_ends_with($w, eckdaten_sache_klein($sache)));
}

/**
 * Zählen zwei Hauptwörter dieselbe Sache (Einzahl und Mehrzahl: „1 Folie“, „3 Folien“, „1 Buch“, „2 Bücher“)? Ja, wenn das eine mit dem
 * Stamm des anderen beginnt und sie sich höchstens um drei Buchstaben am Ende unterscheiden („Rezepte“ und „Rezeptideen“ nicht).
 */
function eckdaten_sache_gleich(string $a, string $b): bool
{
    [$a, $b] = [eckdaten_sache_klein($a), eckdaten_sache_klein($b)];
    return abs(mb_strlen($a) - mb_strlen($b)) <= 3 && (str_starts_with($a, eckdaten_sache_stamm($b)) || str_starts_with($b, eckdaten_sache_stamm($a)));
}

/** Steht das gezählte Hauptwort ($sache) im Wortlaut der Frage (Entscheidung eckdaten-und-form)? Ja, wenn ein Wort der Frage eine Form davon ist (eckdaten_sache_wort()). */
function eckdaten_sache_in_frage(string $sache, string $frage): bool
{
    if (!eckdaten_sache_gueltig($sache)) {
        return false;
    }
    foreach (muster_split('/[^\p{L}-]+/u', $frage) ?: [] as $wort) {
        if (eckdaten_sache_wort($wort, $sache)) {
            return true;
        }
    }
    return false;
}
