<?php
// Getipptes kommt an: jeder Teilsatz gegen den Prompt.

declare(strict_types=1);

/**
 * Wogegen getippt_fehlende() vergleicht: Text und Wörter des Prompts, Zahlen darin, alle Eingaben; dazu rolle (eine Rolle im Prompt, die
 * die Person nicht getippt hat: Die KI hat einen Namen ersetzt), abgewaehlt (getippt_abgewaehlt()) und spaeter (getippt_spaeter()).
 */
function getippt_vergleich(array $w, string $idee, string $prompt): array
{
    // der Prompt ohne die festen Sätze des Servers, damit ihre Wörter nichts belegen
    // ohne den Klassen-Satz, aber mit der Klasse selbst („1. Klasse Volksschule“): Sie hat die Person gewählt, getippt „in der 1. klasse“ ist da
    $roh = (string)muster_replace(['/' . KLASSE_SATZ_MUSTER . '/u', '/(?:^|\n)[A-ZÄÖÜ ]+: /u'], ' ', $prompt)
        . (muster_match('/' . KLASSE_SATZ_MUSTER . '/u', $prompt, $km) && muster_match('/\(([^)]*)\)/u', $km[0], $kk) ? ' ' . $kk[1] : '');
    $roh = str_replace([...server_feste_saetze(), ...server_satz_stuecke()], ' ', $roh); // eine Quelle (server_feste_saetze()), auch SATZ_OFFEN und SATZ_FEHLT
    muster_match_all('/\p{L}+/u', mb_strtolower($roh), $pw);
    $pn = array_map('zuordnung_norm', $pw[0]);
    // dazu je zwei benachbarte Wörter zusammen („Hip-Hop“ ist „hiphop“)
    $paare = array_map(fn($i) => $pn[$i] . $pn[$i + 1], array_keys(array_slice($pn, 1)));
    $p = ['roh' => $roh, 'klein' => mb_strtolower($roh), 'woerter' => array_values(array_unique([...$pn, ...$paare])),
        'ganz' => array_flip(array_map('zuordnung_norm', $pw[0])), 'zahlen' => zuordnung_zahlen_da($roh),
        'eingaben' => mb_strtolower(implode(' ', [$idee, ...zuordnung_eingaben($w)]))];
    $p['rolle'] = muster_match('/' . ROLLE_WORT . '/u', $p['klein']) === 1 && muster_match('/' . ROLLE_WORT . '/u', $p['eingaben']) !== 1;
    return $p + ['abgewaehlt' => getippt_abgewaehlt($w), 'spaeter' => getippt_spaeter($w)];
}

/** Wörter der ersten Eingabe, die ein anderer AUFGABE-Vorschlag trug als der gewählte. */
function getippt_abgewaehlt(array $w): array
{
    $abgewaehlt = [];
    $norm = fn(string $x) => mb_strtolower(trim((string)muster_replace('/\s+/u', ' ', $x), " \t.!?;,"));
    $vor = (array)(($w[GETIPPT_ANGEBOTEN] ?? [])['aufgabe'] ?? []);
    $gewaehlt = array_values(array_filter($vor, fn($v) => in_array($norm((string)($w['aufgabe'] ?? '')), array_map($norm, (array)$v), true)));
    if ($gewaehlt !== []) {
        $gw = array_map('zuordnung_norm', getippt_inhaltswoerter(implode(' ', $gewaehlt[0])));
        foreach ($vor as $v) {
            foreach (getippt_inhaltswoerter(implode(' ', (array)$v)) as $x) {
                $x = zuordnung_norm($x);
                if (array_filter($gw, fn($g) => getippt_gleich($x, $g)) === []) {
                    $abgewaehlt[] = $x;
                }
            }
        }
    }
    return $abgewaehlt;
}

/**
 * Größen, die eine spätere Angabe der Person mit einer Zahl nennt (getippt oder angetippt: Stichwort, die Schritte nach den Eckdaten,
 * Prüfpunkte, die Eckdaten-Werte und der eigene Rest der Eckdaten-Seite): Eine Zahl mit Maßeinheit aus der ersten Eingabe ist dann
 * nicht hart, weil die spätere Angabe derselben Größe gilt (getippt_groesse()). Vorschläge, die die Idee nur wiedergeben (AUFGABE,
 * hintergrund_satz), sind keine spätere Angabe.
 */
function getippt_spaeter(array $w): array
{
    $spaeter = [];
    $spaeter_texte = array_map('strval', [$w['stichwort'] ?? '', ...array_merge([], ...array_map(fn($f) => (array)($w[$f] ?? []), ECKDATEN_NACH)),
        ...(array)($w['passt_wenn'] ?? []), ...eckdaten_saetze($w), eckdaten_eigen_rest($w)]);
    foreach ($spaeter_texte as $x) {
        foreach (zahl_einheiten($x) as $kennungen) {
            foreach ($kennungen as $k) {
                $spaeter[getippt_groesse($k)] = true;
            }
        }
    }
    return $spaeter;
}

/** Teilsätze aller Texte (getippt_texte()) in der Reihenfolge des Ablaufs, je mit Nummer des Texts, Feld, Stelle und getippt_teilsatz(). */
function getippt_teile(array $texte, array $p): array
{
    $teile = [];
    foreach ($texte as $nr => [$feld, $t]) {
        $ab = 0;
        foreach (text_saetze($t) as $satz) {
            foreach (muster_split('/,\s+|;\s*|\s+[-–]\s+/u', $satz) ?: [] as $stueck) {
                $stueck = trim($stueck);
                if ($stueck === '') {
                    continue;
                }
                $pos = mb_strpos($t, $stueck, $ab);
                $pos = $pos === false ? $ab : $pos;
                $ab = $pos + mb_strlen($stueck);
                // „selbst: 40 min“ auf der Eckdaten-Seite: das Wort davor ist nur die Art der Eingabe
                if (muster_match('/^\s*selbst\s*:\s*/iu', $stueck, $s)) {
                    $pos += mb_strlen($s[0]);
                    $stueck = mb_substr($stueck, mb_strlen($s[0]));
                }
                $teile[] = ['text' => $nr, 'feld' => $feld, 'von' => $pos, 'bis' => $ab] + getippt_teilsatz($feld, $stueck, $satz, $p);
            }
        }
    }
    return $teile;
}

/** Die Inhaltswörter eines Teilsatzes: [alle, die der Prompt tragen muss, die fehlen, ob ein Name darin steht]. $ganzer_satz: der Satz um ihn. */
function getippt_teilsatz_woerter(string $feld, string $stueck, string $ganzer_satz, array $p): array
{
    $kern = zuordnung_ohne_gespraech($stueck);
    $woerter = getippt_ohne_angabe($stueck) || muster_match(GETIPPT_ABSCHWEIF, $stueck) === 1 ? [] : getippt_inhaltswoerter($kern);
    $namen = [];
    if (muster_match_all(GETIPPT_ANREDE, $stueck, $an)) {
        $namen = array_map('mb_strtolower', [...$an[1], ...$an[2]]);
    }
    $englisch = !muster_match(GETIPPT_DEUTSCH, $stueck)
        && array_filter(muster_split('/[^\p{L}]+/u', mb_strtolower($stueck)) ?: [], fn($x) => muster_match(GETIPPT_ENGLISCH, $x) === 1) !== [];
    $gefragt = array_values(array_filter($woerter, fn($x) => !in_array($x, $namen, true) && !($englisch && zahl_wert($x) === null)));
    // die alte Zahl einer Korrektur ist überholt, nicht verloren („15 statt 10 aufgaben“, wie in zuordnung_maengel())
    // am ganzen Satz gelesen („15 aufgaben, nicht 10“ ist eine Korrektur, das Stück „nicht 10“ allein nicht)
    $ub = array_filter(korrektur_alte_zahlen($ganzer_satz), fn($x) => muster_match_all('/(?<![\d.,])' . preg_quote($x, '/') . '(?![\d])/u', $ganzer_satz) === 1);
    $gefragt = array_values(array_filter($gefragt, fn($x) => !in_array($x, $ub, true)));
    // eine Zahl mit Einheit fehlt auch, wenn sie im Prompt nur mit einer anderen Einheit steht (zahl_einheit_fehlt())
    $einheit = zahl_einheit_fehlt($stueck, $p['roh']);
    $fehlt = array_values(array_filter($gefragt, fn($x) => (!getippt_wort_da($x, $p)
        || zahl_wert($x) !== null && isset($einheit[strtr((string)zahl_wert($x), ',', '.')]))
        && !($feld === 'idee' && array_filter($p['abgewaehlt'], fn($a) => getippt_gleich(zuordnung_norm($x), $a)) !== [])));
    // bis zu zwei fehlende Wörter neben einer Rolle, die nur der Prompt nennt, während der Rest des Teilsatzes dasteht: der ersetzte Name
    $name = $namen !== [] || $p['rolle'] && $fehlt !== [] && count($fehlt) <= 2 && count($fehlt) < count($gefragt)
        && array_filter($fehlt, fn($x) => zahl_wert($x) !== null) === [];
    if ($name && $namen === []) {
        $fehlt = [];
    }
    $name = $name || muster_match(GETIPPT_NAME_SUBJEKT, $stueck) === 1;
    return [$woerter, $gefragt, $fehlt, $name];
}

/** Ein Teilsatz gegen den Prompt: woerter, fehlt, hart, termin, frist, name und stand ('leer', 'fehlt' oder 'da'); Regeln bei getippt_fehlende(). */
function getippt_teilsatz(string $feld, string $stueck, string $ganzer_satz, array $p): array
{
    [$woerter, $gefragt, $fehlt, $name] = getippt_teilsatz_woerter($feld, $stueck, $ganzer_satz, $p);
    $mass = eckdaten_masseinheiten();
    $zahl = array_filter($fehlt, fn($x) => zahl_wert($x) !== null) !== [];
    // Frist nur, wenn ein Wort der Frist selbst fehlt („nach einem jahr“ steht da, nur „gemacht“ ist anders gesagt: kein Termin)
    $frist = false;
    if ($fehlt !== [] && muster_match_all(GETIPPT_FRIST, $stueck, $fm)) {
        $fristwoerter = muster_split('/[^\p{L}\d]+/u', mb_strtolower(implode(' ', $fm[0]))) ?: [];
        $frist = array_filter($fehlt, fn($x) => in_array(mb_strtolower($x), $fristwoerter, true)) !== [];
    }
    // aus der ersten Eingabe hart nur eine Zahl mit Maßeinheit (Zeit, Umfang, Geld), die im Prompt fehlt oder nur mit einer
    // anderen Einheit steht, und deren Größe keine spätere Eingabe neu nennt (Entscheidung nichts-geht-verloren)
    $mass_weg = $feld === 'idee' && array_filter($fehlt, function ($x) use ($stueck, $mass, $p) {
        $z = zahl_wert($x);
        if ($z === null) {
            return false;
        }
        $k = array_intersect(zahl_einheiten($stueck)[strtr((string)$z, ',', '.')] ?? [], $mass);
        return $k !== [] && array_filter($k, fn($e) => isset($p['spaeter'][getippt_groesse($e)])) === [];
    }) !== [];
    $hart = $feld !== 'idee' && ($zahl || $frist || count($fehlt) >= 2) || $mass_weg;
    // Befund ohne Zahl, Termin und zweites Wort: die ganze Angabe ist weg (jedes ihrer Inhaltswörter fehlt) oder einem ganzen
    // Satz fehlt ein Wort; ein einzelnes Wort einer Stichwortkette ist meist nur anders gesagt (verlorene Hauptwörter meldet
    // zuordnung_getippt_verloren()). Aus der ersten Eingabe zählt nur, was sonst hart wäre.
    $satz = muster_match(GETIPPT_SATZ, $stueck) === 1 && muster_match_all('/\p{L}+/u', $stueck) >= 4;
    $zaehlt = $fehlt !== [] && ($zahl || $frist || count($fehlt) >= 2 || $feld !== 'idee' && (count($fehlt) === count($gefragt) || $satz));
    return ['woerter' => $woerter, 'fehlt' => $fehlt, 'offen' => array_values(array_filter($woerter, fn($x) => !getippt_wort_da($x, $p)
            && !($feld === 'idee' && array_filter($p['abgewaehlt'], fn($a) => getippt_gleich(zuordnung_norm($x), $a)) !== []))),
        'hart' => $hart, 'termin' => $zahl || $frist, 'frist' => $frist && !$zahl, 'name' => $name,
        'stand' => $woerter === [] ? 'leer' : ($zaehlt ? 'fehlt' : 'da')];
}

/** Korrekturen: Was sie ersetzen, ist überholt. */
function getippt_ueberholt(array $teile, array $texte): array
{
    foreach ($teile as $i => $k) {
        $t = mb_strtolower(mb_substr($texte[$k['text']][1], $k['von'], $k['bis'] - $k['von']));
        if (!muster_match('/' . GETIPPT_KORREKTUR . '/iu', $t) && !muster_match('/' . GETIPPT_KORREKTUR_ANFANG . '/iu', $t)) {
            continue;
        }
        $kw = array_map('zuordnung_norm', array_filter($k['woerter'], fn($x) => zahl_wert($x) === null));
        for ($j = 0; $j < $i; $j++) {
            $gemeinsam = array_filter($teile[$j]['woerter'], fn($x) => zahl_wert($x) === null && array_filter($kw, fn($y) => getippt_gleich(zuordnung_norm($x), $y)) !== []) !== [];
            $davor = $j === $i - 1 && $teile[$j]['text'] === $k['text'] && muster_match('/' . GETIPPT_KORREKTUR_ANFANG . '/iu', $t);
            if ($gemeinsam || $davor) {
                $teile[$j]['stand'] = 'überholt';
            }
        }
    }
    return $teile;
}

/** Der Eintrag für einen Lauf fehlender Teilsätze (getippt_fehlende()), wortgleich; null, wenn nur Satzzeichen bleiben. */
function getippt_eintrag(array $lauf, array $texte, array $p): ?array
{
    $z = (string)muster_replace('/^[\s,;:.\-–]+|[\s,;:.\-–]+$/u', '', mb_substr($texte[$lauf['text']][1], $lauf['von'], $lauf['bis'] - $lauf['von']));
    if ($z === '') {
        return null;
    }
    $einheit = zahl_einheit_fehlt($z, $p['roh']);
    // schon da heißt: jede Zahl des Teilsatzes steht im Prompt; fehlt eine („15 statt 10 aufgaben für 10 tage“: „10 tage“), kommt
    // das Zitat
    $zz = zuordnung_zahlen($z);
    $schon = $zz !== [] && array_filter($zz, fn($x) => !in_array($x, $p['zahlen'], true) || isset($einheit[strtr($x, ',', '.')])) === [];
    $n = muster_match_all('/\p{L}+|\d+/u', $z);
    // ein Termin ohne Menge gehört zur Lage, auch wenn er auf der Eckdaten-Seite oder bei FORM getippt ist
    $baustein = $lauf['frist'] && in_array($lauf['feld'], ['form', 'eckdaten'], true) ? 'HINTERGRUND' : (GETIPPT_BAUSTEIN[$lauf['feld']] ?? 'HINTERGRUND');
    return ['feld' => $lauf['feld'], 'text' => $z, 'fehlt' => array_values(array_unique($lauf['fehlt'])), 'hart' => $lauf['hart'],
        // lesbar ist jede kurze getippte Angabe, auch eine Aufzählung von Sachen ohne Satzform („textaufgaben (leiter an wand,
        // bildschirmdiagonale)“): Die Grenze ist die Länge (GETIPPT_ZITAT_WOERTER), nicht die Satzform
        'zitat' => !$lauf['name'] && !$schon && $n <= GETIPPT_ZITAT_WOERTER, 'baustein' => $baustein];
}
