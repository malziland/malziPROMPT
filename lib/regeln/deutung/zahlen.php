<?php
// Deutung: Zahlen, Nummern und Zurückgenommenes.

declare(strict_types=1);

// Klassenzahlen als Wort („zweite“, „drei“); „ein“ zählt nicht, es ist meist Artikel
const DEUTEN_ZAHLWORT = [1 => 'erste[nmrs]?|eins', 2 => 'zweite[nmrs]?|zwei', 3 => 'dritte[nmrs]?|drei', 4 => 'vierte[nmrs]?|vier', 5 => 'fünfte[nmrs]?|fünf',
    6 => 'sechste[nmrs]?|sechs', 7 => 'siebe?nte[nmrs]?|siebte[nmrs]?|sieben', 8 => 'achte[nmrs]?|acht', 9 => 'neunte[nmrs]?|neun', 10 => 'zehnte[nmrs]?|zehn',
    11 => 'elfte[nmrs]?|elf', 12 => 'zwölfte[nmrs]?|zwölf', 13 => 'dreizehnte[nmrs]?|dreizehn'];

/** Die verschiedenen Zahlen von 1 bis 13 eines Textes, als Ziffer oder Wort (DEUTEN_ZAHLWORT); Teile von Dezimalzahlen zählen nicht. */
function deuten_zahlen(string $klein): array
{
    $aus = [];
    muster_match_all('/(?<![\p{L}\d.,])\d{1,2}(?![\d,]\d|\.\d)|\p{L}+/u', $klein, $m);
    foreach ($m[0] as $w) {
        if (ctype_digit($w)) {
            if ((int)$w >= 1 && (int)$w <= 13) {
                $aus[(int)$w] = true;
            }
            continue;
        }
        foreach (DEUTEN_ZAHLWORT as $n => $muster) {
            if (muster_match('/^(?:' . $muster . '|' . DEUTEN_ORDNUNG_FREMD[$n] . ')$/u', $w)) {
                $aus[$n] = true;
                break;
            }
        }
    }
    return array_keys($aus);
}

// Wörter, mit denen jemand über die Vorschläge spricht („ich glaub 3“, „variante 2 wär super“, „kann ich 2 und 3 nehmen“): nie die Sache selbst
const DEUTEN_WAHLREDE = '/^(?:selbst|nimm|nehme?n?|will|möchte|hätte|gerne?|bitte|nein|nee|ne|na|nö|ach|ah|oh|äh|ähm|hm+|moment|warte|doch|lieber|eher|mal|alle|alles|beide|nur|statt|glaube?|denke?|finde?|mag|g[e]?f[aä]ll(?:t|en)|würde?|sag(?:e|en)?|wahrscheinlich|besten|jeden|fall|vorschl[aä]ge?|varianten?|optionen|option|antwort|knopf|kann|können|könnte|gehe?n?|geht|ginge|zuerst|zusammen|wär|wäre|wären|klingt|klingen|reicht|reichen|brauche?|erstens|zweitens|drittens|kurz|i|de|meine?|ned|net|nit)$/u';

/**
 * Gehört eine Zahl zur Sache? $vor und $nach: der Teilsatz um sie herum, $erster: es ist der erste. Eine Zahl wählt nur dann einen Knopf,
 * wenn vor ihr nichts als Wahl-, Binde- und Füllwörter stehen, oder wenn sie allein am Ende steht („die 2“, „mit bildern und 2“, „tabelle (1)“).
 * Ein Wert, eine Klasse („4a“), ein Zeitpunkt („um 4“) und eine Menge („ich hab 2 geschwister“) gehören immer zur Sache.
 */
function deuten_zahl_ist_sache(string $vor, string $zahl, string $nach, bool $erster): bool
{
    $wahlwort = fn(string $w) => ctype_digit($w) || in_array($w, DEUTEN_STOPPWORT, true) || muster_match('/^' . DEUTEN_NUMMERNWORT . '$/iu', $w)
        || muster_match(DEUTEN_WAHLREDE, $w) || muster_match(DEUTEN_FUELLWORT, $w) || muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $w) || muster_match(DEUTEN_WAHLWORT, $w);
    $inhalt = fn(string $x) => array_filter(deuten_woerter($x), fn($w) => !$wahlwort($w)) !== [];
    if (muster_match('/\p{L}$/u', $vor) || muster_match('/^(?!und|oder|u\d)\p{L}/u', $nach) // „h2o“, „4a“
        || muster_match(DEUTEN_WERT, $zahl . $nach, $m, PREG_OFFSET_CAPTURE) && $m[0][1] < strlen($zahl)
        || muster_match('/(?<!\p{L})(?:um|am|ab|seit|gegen|vom|unter|über|in)\s+$/u', $vor)
        || muster_match('/(?<!\p{L})von\s+(?:\S+\s+auf\s+)?$/u', $vor) && muster_match('/^\s*(?:auf\s|bis\s|\p{L}+$)/u', $nach)
        || muster_match('/(?<!\p{L})zu\s+$/u', $vor) && str_starts_with($nach, '.')
        || muster_match('/^\s*(?:hoch(?!\p{L})|\^|=)/u', $nach) || str_contains($vor . $nach, '/') && muster_match('/[+*=]/u', $vor . $nach)) {
        return true;
    }
    if (str_starts_with($nach, ')') && !str_contains($vor, '(') || muster_match('/\($/u', $vor) && muster_match('/^\)\s*$/u', $nach)) {
        return false; // „1) kurz“, „tabelle (1)“
    }
    if (!$inhalt($nach) && (muster_match('/(?:^|\s)(?:die|de|den|das|nummer|nr\.?|also|brauche?|nehme?|nimm|will|möchte|bin\s+für)\s+$/u', $vor)
            && !($inhalt($vor) && muster_match('/[\d\x{E000}-\x{E009}].*n(?:ummer|r\.?)\s+$/u', $vor)) // „s. 42 nr 3“
        || muster_match('/(?<!\p{L})(?:und|plus|dazu)\s+$/u', $vor) && !muster_match('/[\d\x{E000}-\x{E009}]/u', $vor))) {
        return false;
    }
    $rede = array_filter(deuten_woerter($vor), fn($w) => !ctype_digit($w) && !muster_match('/^' . DEUTEN_NUMMERNWORT . '$/iu', $w)) !== [];
    $artikel = muster_match('/(?:^|\s)(?:die|de|den|das|nummer|nr\.?|vorschlag|variante|option|antwort|knopf)\s+$/u', $vor) === 1;
    $menge = (!$erster || $rede && !$artikel) && muster_match('/^\s+(?!(?:weil|denn|wegen|ohne|dann|sonst|damit|aber|dazu)(?!\p{L}))(\p{L}{4,})/u', $nach, $w) === 1 && !$wahlwort($w[1]);
    return $menge || $inhalt($vor);
}

/**
 * Zahlen, die zur Sache gehören (deuten_zahl_ist_sache(): „kapitel 3 und 4“, „range(1,10)“), mit Ersatzzeichen statt Ziffern: Sie wählen
 * keinen Knopf und verschwinden nicht. deuten_inhalt_zurueck() macht es rückgängig.
 */
function deuten_inhalt_schuetzen(string $klein): string
{
    $teile = muster_split('/((?:(?<!\ss|^s|\snr|^nr|kap)[,;.!?…:]+(?=\s|$))|\s+(?:aber|sondern|but)\s+)/u', $klein, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$klein];
    $aus = '';
    foreach ($teile as $k => $teil) {
        $aus .= $k % 2 === 1 ? $teil : muster_replace_callback('/\d+(?:[.,]\d+)*/u', function (array $m) use ($teil, $k): string {
            [$zahl, $ab] = $m[0];
            return deuten_zahl_ist_sache(substr($teil, 0, $ab), $zahl, substr($teil, $ab + strlen($zahl)), $k === 0) ? strtr($zahl, DEUTEN_ZIFFER_ERSATZ) : $zahl;
        }, $teil, -1, $anzahl, PREG_OFFSET_CAPTURE);
    }
    return $aus;
}

/** Listen und Bereiche aus Nummern der Vorschläge ausgeschrieben („1,3,4“, „1-3“), für den Ersatz ohne KI. $n: Anzahl der Vorschläge. */
function deuten_listen_ausschreiben(string $t, int $n): string
{
    $ende = '(?![\d\p{L}]|[.,]\d|\s*\.?\s*' . MUSTER_MENGE . ')';
    $t = (string)muster_replace_callback('/(?<![\d.,\p{L}(])\d{1,2}(?:,\d{1,2})+' . $ende . '/iu',
        fn($m) => max(array_map('intval', explode(',', $m[0]))) <= $n ? str_replace(',', ', ', $m[0]) : $m[0], $t);
    return (string)muster_replace_callback('/(?<![\d.,\p{L}(])(\d{1,2})\s*(?:-|–|bis)\s*(\d{1,2})' . $ende . '/iu',
        fn($m) => $m[1] >= 1 && $m[1] < $m[2] && $m[2] <= $n ? implode(', ', range((int)$m[1], (int)$m[2])) : $m[0], $t);
}

/** Ein Wert mit Zeichen oder kurzer Maßeinheit: nie eine Knopfnummer. */
const DEUTEN_WERT = '/\d\s*(?:[%€$°]|(?:h|mg|ml|cl|dl|l|kb|mb|gb|kw|kwh|kwp|ha|uhr|grad|cent|km|cm|mm|kg|min|sek|std)(?!\p{L}))/iu';

/** Ersatzzeichen je Ziffer (privater Unicode-Bereich, kommt in Getipptem nicht vor). */
const DEUTEN_ZIFFER_ERSATZ = ['0' => "\u{E000}", '1' => "\u{E001}", '2' => "\u{E002}", '3' => "\u{E003}", '4' => "\u{E004}",
    '5' => "\u{E005}", '6' => "\u{E006}", '7' => "\u{E007}", '8' => "\u{E008}", '9' => "\u{E009}"];

/** Macht deuten_inhalt_schuetzen() rückgängig. */
function deuten_inhalt_zurueck(string $t): string
{
    return strtr($t, array_map('strval', array_flip(DEUTEN_ZIFFER_ERSATZ)));
}

/**
 * Die Nummern einer Eingabe ($klein, klein geschrieben), wie die Person sie meint:
 * - Eine Zahl mit Einheit (DEUTEN_EINHEIT) ist ein Wert, keine Nummer, auch als Dezimalzahl oder Bereich („1,5 seiten“, „3-5 seiten“);
 *   eine Ziffer in einer Zahl ist nie eine Nummer.
 * - „2,4“ ohne Einheit ist eine Liste (2 und 4); ein Bereich ohne Einheit („1-3“, „1 bis 3“, „1 to 3“) zählt jede Nummer darin.
 * - Nach „ohne“, „außer“, „bis auf“, „nicht“, „without“, „except“ ist eine Nummer ausgeschlossen.
 * - Selbstkorrektur „A, nein B“: nur B zählt.
 * $streng false: jede frei stehende Zahl, auch wenn sie zur Sache gehören könnte; nur um eine Wahl der KI zu belegen.
 * Ergebnis: nr (gewählt, mit den Nummern der Bereiche), bereich (nur die Nummern aus Bereichen), ohne (ausgeschlossen).
 */
function deuten_nummern(string $klein, bool $streng = true): array
{
    $zahl = '\d{1,3}(?:[.,]\d+)?';
    // Selbstkorrektur: die Zahl vor „nein“ gilt nicht
    $klein = (string)muster_replace('/(?<![\p{L}\d.,])' . $zahl . '\s*,?\s*(?:(?:ah|ach|oh)\s+)?(?:nein|nee|ne|na|nö|no|äh|ähm|i mean|ich mein\p{L}*)\s*,?\s*(?=\d)/iu', ' ', $klein);
    $klein = $streng ? deuten_inhalt_schuetzen($klein) : $klein; // Zahlen im Inhalt wählen nichts
    $nr = [];
    $bereich = [];
    $ohne = [];
    muster_match_all('/(?<![\p{L}\d.,])(' . $zahl . ')(?:\s*(?:-|–|bis|to)\s*(' . $zahl . '))?(?![\d])/iu', $klein, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($m as $x) {
        $nach = substr($klein, $x[0][1] + strlen($x[0][0]));
        $vor = substr($klein, 0, $x[0][1]);
        if (muster_match('/^\s*\.?\s*' . DEUTEN_EINHEIT . '/iu', $nach) || muster_match('/^[.,]\d/u', $nach)) {
            continue; // ein Wert
        }
        $aus = muster_match('/(?<!\p{L})(?:ohne|außer|ausser|bis\s+auf|nicht|not|without|except|but\s+not)\s+(?:(?:die|den|das|nummer|nr\.?|number)\s*)?$/iu', $vor) === 1;
        $liste = array_map('intval', muster_split('/[.,]/u', $x[1][0]) ?: []);
        if (isset($x[2]) && $x[2][1] >= 0) {
            $a = (int)$x[1][0];
            $b = (int)$x[2][0];
            $liste = $a < $b && $b - $a <= 10 && !str_contains($x[1][0] . $x[2][0], ',') && !str_contains($x[1][0] . $x[2][0], '.') ? range($a, $b) : [];
            if (!$aus) {
                array_push($bereich, ...$liste);
            }
        }
        foreach ($liste as $n) {
            if ($aus) {
                $ohne[] = $n;
            } else {
                $nr[] = $n;
            }
        }
    }
    return ['nr' => array_values(array_unique($nr)), 'bereich' => array_values(array_unique($bereich)), 'ohne' => array_values(array_unique($ohne))];
}

// Eine Nummer mit ihrer Rücknahme direkt danach („2, vergiss das“, „3 doch nicht“)
const DEUTEN_NUMMER_ZURUECK = '/(?<![\p{L}\d.,])(\d{1,2})(?![\d.,]\d)\s*[,.]?\s*(?:(?:nee|nein|ne|nö)\s*,?\s*)?(?:' . DEUTEN_RUECKNAHME . '|doch\s+nicht|lieber\s+nicht|eher\s+nicht|(?:war|ist|is)\s+falsch)(?!\p{L})/iu';

/**
 * Nummern, die die Person in derselben Eingabe zurücknimmt: direkt nach der Nummer eine Rücknahme (DEUTEN_RUECKNAHME, „doch nicht“,
 * „lieber nicht“), und die Nummer steht danach nicht noch einmal („2, vergiss das, 7 lieder …“ nimmt die 2 zurück; „2, ach nee, doch
 * nicht, 2 und 3“ nicht). $klein: klein geschrieben.
 */
function deuten_zurueckgenommen(string $klein): array
{
    $aus = [];
    muster_match_all(DEUTEN_NUMMER_ZURUECK, $klein, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($m as $x) {
        $danach = substr($klein, $x[0][1] + strlen($x[0][0]));
        if (!in_array((int)$x[1][0], deuten_nummern($danach)['nr'], true)) {
            $aus[] = (int)$x[1][0];
        }
    }
    return array_values(array_unique($aus));
}

/** Wörter (Buchstaben und Ziffern) eines Textes, klein geschrieben. */
function deuten_woerter(string $t): array
{
    muster_match_all('/\p{L}+|\p{N}+/u', mb_strtolower($t), $m); // „8th“ ist „8“ und „th“: die Zahl zählt
    return $m[0];
}

/** Ein Text, der nur aus Wörtern und Zeichen der Eingabe besteht (kein neues Wort, keine neue Zahl, kein neues Zeichen)? */
function deuten_aus_eingabe(string $text, string $eingabe): bool
{
    $woerter = array_flip(deuten_woerter($eingabe));
    foreach (deuten_woerter($text) as $w) {
        if (!isset($woerter[$w])) {
            return false;
        }
    }
    $zeichen = array_flip(mb_str_split(mb_strtolower($eingabe)));
    foreach (mb_str_split(mb_strtolower((string)muster_replace('/\s+/u', '', $text))) as $z) {
        if (!isset($zeichen[$z])) {
            return false;
        }
    }
    return true;
}
