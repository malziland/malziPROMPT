<?php
// Zuordnung: Grenzen und Zahlen im Inhalt.

declare(strict_types=1);

// Unbestimmter Artikel: vor seiner Sache steht er für eine 1 („ein Beispiel“ = „1 Beispiel“), ist aber nie selbst eine neue Zahl
const ZUORDNUNG_ARTIKEL = 'ein|eine|einen|einem|einer|eines';

/** Die Sachen hinter einem unbestimmten Artikel (die nächsten zwei Wörter ab vier Buchstaben, wie getippt): „ein kurzes Beispiel“. */
function zuordnung_artikel_sachen(string $t): array
{
    muster_match_all('/(?<!\p{L})(?:' . ZUORDNUNG_ARTIKEL . ')\s+(\p{L}+)(?:\s+(\p{L}+))?/iu', $t, $m, PREG_SET_ORDER);
    $aus = [];
    foreach ($m as $x) {
        foreach (array_slice($x, 1) as $w) {
            if (mb_strlen($w) >= 4) {
                $aus[] = $w;
            }
        }
    }
    return $aus;
}

/** Wort für den Vergleich: klein, ß als ss, Umlaut als Grundlaut. */
function zuordnung_norm(string $w): string
{
    return strtr(mb_strtolower($w), ['ß' => 'ss', 'ä' => 'a', 'ö' => 'o', 'ü' => 'u']);
}

/**
 * Ist ein Wort dieselbe Sache ($sache: Wortanfang)? Ja, wenn die ersten fünf Buchstaben (zuordnung_norm()) gleich sind oder sich um
 * höchstens einen Buchstaben unterscheiden: „fliestext“ ist „Fließtext“.
 */
function zuordnung_sache_gleich(string $sache, string $wort): bool
{
    $a = mb_substr(zuordnung_norm($sache), 0, 5);
    $b = mb_substr(zuordnung_norm($wort), 0, mb_strlen($a));
    return $a !== '' && ($a === $b || mb_strlen($a) >= 4 && mb_strlen($b) === mb_strlen($a) && levenshtein($a, $b) <= 1);
}

/** Steht ein Wort derselben Sache (zuordnung_sache_gleich()) im Text? */
function zuordnung_sache_im_text(string $sache, string $t): bool
{
    muster_match_all('/\p{L}+/u', $t, $x);
    foreach ($x[0] as $w) {
        if (zuordnung_sache_gleich($sache, $w)) {
            return true;
        }
    }
    return false;
}

// Verteilungswörter sind eine Klasse gleichbedeutender Wörter („je 3“ = „3 pro“ = „jeweils 3“ = „jede … 3“ = „täglich 3“);
// „Pro-“ mit Bindestrich ist Teil eines Worts (Pro-Argumente), keine Verteilung. Geprüft wird die Klasse nur an Zahlen
// (zuordnung_verteilt()): Ohne Zahl ändert eine Verteilung keine Menge.
const ZUORDNUNG_VERTEILUNG = '(?<!\p{L})(?:je|pro|jeweils|jede[mnrs]?|alle[mnr]?|täglich\p{L}*|wöchentlich\p{L}*)(?![\p{L}-])';
// Summe statt Verteilung: Ein Satzteil damit verteilt nichts, auch mit „alle“ („max 30 euro alles zusammen“, „insgesamt 3 seiten für alle“)
const ZUORDNUNG_SUMME = '(?<!\p{L})(?:zusammen|zam|zsamm|insgesamt|gesamt\p{L}*|in\s+summe|total|alles\s+in\s+allem)(?!\p{L})';

/**
 * Verneinungen und Mengengrenzen eines Textes als Anzahl je Art (feinschliff_grenzen()), dazu die Verteilungswörter als eine Art.
 * „genau“ zählt nicht: „genau 12“ und „12“ sind dieselbe Zahl.
 */
function zuordnung_grenzen(string $t): array
{
    $g = feinschliff_grenzen($t);
    unset($g['jeweils/pro'], $g['genau']);
    $g['verteilung'] = muster_match_all('/' . ZUORDNUNG_VERTEILUNG . '/iu', $t);
    return $g;
}

// Grenzwörter je Art wie in feinschliff_grenzen(), ohne „genau“ und ohne Verteilungswörter (die prüft zuordnung_verteilt()). Eine
// Grenze ist ihre Bedeutung, nicht ihr Wort: Eine Mengengrenze gilt auch als Anfang einer Zusammensetzung oder als Eigenschaftswort
// („Maximalbudget von 450 €“ = „max 450 €“, „Mindestlänge“, „die maximale Dauer“).
const ZUORDNUNG_GRENZWORT = [
    'nicht/kein/ohne' => 'nicht|nichts|kein\p{L}*|ohne|nie|niemals|niemand\p{L}*|nirgend\p{L}*|weder|vermeid\p{L}*|verzicht\p{L}*|statt|anstatt|anstelle',
    'nur' => 'nur|ausschließlich|lediglich|allein',
    'mindestens' => 'mindest\p{L}*|wenigstens|zumindest|nicht\s+weniger\s+als',
    'höchstens' => 'höchstens|maximal\p{L}*|max\.?|bis zu|nicht\s+(?!weniger)(?:mehr|\p{L}+er)\s+als|nicht\s+über|überschreit\p{L}*',
];

// Wörter ab vier Buchstaben, die nie die Sache einer Grenze sind, Fürwörter eingeschlossen („ohne dass du die Lösungen …“: die Sache ist
// „Lösungen“; „ohne jemanden bloßzustellen“: „bloßzustellen“)
const ZUORDNUNG_GRENZ_LEER = '/^(?:dass|dich|mich|sich|euch|jemand\p{L}*|irgend\p{L}*|diese\p{L}*|deine\p{L}*|meine\p{L}*|seine\p{L}*|ihre\p{L}*|unsere\p{L}*|eure\p{L}*|jede\p{L}*|alle\p{L}*|etwas|mehr|sehr|ganz|wird|werden|wurde|sind|soll\p{L}*|muss\p{L}*|kann\p{L}*|darf\p{L}*|will|habe\p{L}*|hast|sein|gibt|geben|mach\p{L}*|immer|wieder|also|dann|noch|schon|auch|denn|weil|wenn|aber|oder|sowie|dabei|einfach)$/u';

// Eine Partikel direkt nach dem Grenzwort macht es zum Füllwort („nur so ein Moment“, „nur mal schauen“), außer „so“ leitet eine
// Menge ein („nur so viele“)
const ZUORDNUNG_PARTIKEL = '/^\s*(?:mal|eben|halt|eh|so(?!\s+(?:viel|wenig|lang|kurz|weit|groß|oft|klein)\p{L}*))(?!\p{L})/iu';

/**
 * Jede Grenze eines Textes als Art => Liste ihrer Sachen ('' ohne Sache), nach grenz_treffer(). So bleibt „mindestens 12“ dieselbe
 * Grenze, ob sie in FORM und PASST WENN steht, „ohne die Lösungen“ dieselbe wie „keine Lösungen“ und „Ideen nur für Figuren“
 * dieselbe wie „nur Ideen für Figuren“ (zuordnung_grenze_bei()).
 */
function zuordnung_grenz_folge(string $t): array
{
    $aus = array_fill_keys(array_keys(ZUORDNUNG_GRENZWORT), []);
    foreach (grenz_treffer($t) as $g) {
        $aus[$g['art']][] = $g['sache'];
    }
    return array_map(fn($x) => array_values(array_unique($x)), $aus);
}

/** Steht eine Grenze der Art $art mit ihrer Sache ($sache: zuordnung_grenz_folge()) zusammen in einer der Einheiten? */
function zuordnung_grenze_bei(string $art, string $sache, array $einheiten): bool
{
    foreach ($einheiten as $e) {
        if (grenze_da($art, $e)
            && ($sache === '' || (muster_match('/^\d/u', $sache) ? in_array($sache, zuordnung_zahlen($e), true) || $sache === '1' && zuordnung_artikel_sachen($e) !== []
                : zuordnung_sache_im_text($sache, $e)))) {
            return true;
        }
    }
    return false;
}

/**
 * Steht die Sache einer Zahl oder Grenze im Prompt? $sache: Wortanfang (klein) oder Ziffer; $neu: was die KI geschrieben hat,
 * $prompt: der ganze Prompt (für Ziffern). Leer heißt: keine Sache (Nummer zum Antippen, Ende eines Gesprächsrests).
 */
function zuordnung_sache_da(string $sache, string $neu, string $prompt): bool
{
    if ($sache === '') {
        return false;
    }
    if (muster_match('/^\d/u', $sache)) {
        return in_array($sache, zuordnung_zahlen($prompt), true);
    }
    return zuordnung_sache_im_text($sache, $neu);
}

// Gebeugtes Eigenschaftswort vor einer Sache („kurze“, „schwierigen“, „mündliche“): Endung -e/-en/-er/-es/-em an einem häufigen
// Eigenschaftswort oder an einer Eigenschaftsendung (-ig, -lich, -isch, -bar, -sam, -los, -haft, -iv, -ell). Ein Hauptwort wie
// „seiten“ oder „aufgaben“ trifft es nicht.
const ZUORDNUNG_EIGENSCHAFT = '/^(?:kurz|lang|leicht|schwer|einfach|neu|alt|groß|gross|klein|gut|offen|ganz|frei|weiter|verschieden|bunt|knapp|eigen|echt|fest|falsch|gemischt|gleich|kompliziert|ausführlich|schnell|spannend|deutsch|englisch|ander|\p{L}+(?:ig|lich|isch|bar|sam|los|haft|iv|ell))(?:e|en|er|es|em)$/u';

// Ordnungswörter („ersten“, „dritte“, „zehntes“): Die Zahl steht da (zuordnung_zahlen_da()), als neue Zahl zählt ein Ordnungswort nie
// („zum ersten Mal“). Ohne „acht“ als Stamm, weil „achte/achten“ auch ein Tätigkeitswort ist.
const ORDNUNGSWOERTER = ['erst' => 1, 'zweit' => 2, 'dritt' => 3, 'viert' => 4, 'fünft' => 5, 'sechst' => 6, 'siebt' => 7, 'siebent' => 7,
    'neunt' => 9, 'zehnt' => 10, 'elft' => 11, 'zwölft' => 12, 'zwanzigst' => 20];

// Wörter, die zwei Zahlen nur verbinden („3 bis 5“, „2 oder 3“, „10 plus 2“): zwischen zwei Zahlen sind sie keine Sache
const ZUORDNUNG_ZAHL_BINDE = '/^(?:und|oder|bis|sowie|plus|minus|mal|statt|anstatt|bzw|beziehungsweise|nein|eher|lieber|zwischen|and|or|to|maximal|höchstens|mindestens|ca|circa|cirka|zirka|etwa|ungefähr|rund|knapp|fast)$/u';

/**
 * Die Zahlen eines Textes, die Inhalt sind: Eine Zahl hängt an ihrer Sache, dem Wort danach (sonst dem Wort davor) im selben
 * Satzteil, ab vier Buchstaben; ein Bindewort zwischen zwei Zahlen (ZUORDNUNG_ZAHL_BINDE: „1 und 3“, „3 bis 5“) ist keine Sache, jedes
 * andere Wort direkt nach einer Zahl schon („1 seite 8 fragen“). „+“, „&“ und „/“ trennen Satzteile wie ein Komma („1 seite + 8 fragen“),
 * „/“ zwischen Ziffern nicht („3/4“). Inhalt ist die Zahl, wenn ihre Sache auch im Prompt
 * steht ($neu, zuordnung_sache_da()). Eine Zahl ohne Sache (Nummer zum Antippen: „1 und 3“, „ich nehm 2“) oder deren ganzer Satzteil
 * fehlt (Erzählung: „mein Handy ist bei 23 Prozent“) ist kein Inhalt, den der Server einfordert.
 * Steht die Sache danach nicht im Prompt, wohl aber das Wort davor im selben Satzteil („übersetzung 120 wörter“, im Prompt nur
 * „Übersetzung“), ist der Bezug der Ziffer im Prompt, aber nicht sicher ihre Sache: Sie kommt nach $weich (Zahl => Wort davor), nicht
 * in die Inhalte; zuordnung_maengel() meldet sie, wenn sie fehlt, als „vielleicht weggefallen“ (S5-UEBERSEHEN).
 */
function zuordnung_zahlen_inhalt(string $t, string $neu, string $prompt, array &$sachen = [], array &$ordnung = [], array &$weich = []): array
{
    $aus = [];
    // Satzteile wie in jeder Prüfung (text_saetze(), text_satzteile())
    foreach (array_merge([], ...array_map('text_satzteile', text_saetze(mb_strtolower($t)))) as $teil) {
        // Ordnungszahl: Ziffer mit Punkt direkt vor einem Wort („2. kapitel“, „3.kap“) ist keine Menge. Sie fällt aus den Mengen und
        // kommt mit dem Wort danach nach $ordnung (zuordnung_maengel(): fehlt sie, ist das nur weich).
        if (muster_match_all('/' . ZAHL_ORDNUNG . '\s*(\p{L}+)/u', $teil, $o, PREG_SET_ORDER)) {
            foreach ($o as $x) {
                $ordnung[$x[1]][] = $x[2];
            }
            $teil = (string)muster_replace('/' . ZAHL_ORDNUNG . '/u', ' ', $teil);
        }
        $tok = zahl_woerter($teil);
        $zahl = fn(int $i) => isset($tok[$i]) && zahl_wert($tok[$i]) !== null;
        $sache = function (int $i, int $schritt) use ($tok, $zahl): string {
            for ($j = $i + $schritt; isset($tok[$j]); $j += $schritt) {
                if ($zahl($j) || $zahl($j + $schritt) && muster_match(ZUORDNUNG_ZAHL_BINDE, $tok[$j]) || mb_strlen($tok[$j]) < 4) {
                    continue; // Zahl, Bindewort zwischen zwei Zahlen oder kurzes Wort ohne Sache (der, mit, und)
                }
                // ein Eigenschaftswort zwischen Zahl und Sache wird übersprungen („5 kurze Fragen“: Sache „fragen“)
                if ($schritt === 1 && isset($tok[$j + 1]) && !$zahl($j + 1) && mb_strlen($tok[$j + 1]) >= 4 && muster_match(ZUORDNUNG_EIGENSCHAFT, $tok[$j])) {
                    continue;
                }
                return $tok[$j];
            }
            return '';
        };
        foreach (array_keys($tok) as $i) {
            if (!$zahl($i)) {
                continue;
            }
            $s = $sache($i, 1);
            $ziffer = muster_match('/^\d/u', $tok[$i]) === 1;
            // die Sache davor nur bei Ziffern („Seiten: 3“); ein Zahlwort ohne Sache danach ist keine Menge („versteh ich null“)
            $s = $s !== '' || !$ziffer ? $s : $sache($i, -1);
            if (zuordnung_sache_da($s, $neu, $prompt)) {
                $z = (string)zahl_wert($tok[$i]);
                $aus[] = $z;
                $sachen[$z][] = $s;
            } elseif ($ziffer && $s !== '' && ($v = $sache($i, -1)) !== $s && zuordnung_sache_da($v, $neu, $prompt)) {
                $weich[(string)zahl_wert($tok[$i])][] = $v;
            }
        }
    }
    $aus = array_values(array_unique($aus));
    sort($aus);
    return $aus;
}
