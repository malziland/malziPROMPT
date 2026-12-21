<?php
// Nachbau der Eingabe-Verarbeitung von web/seite/programm/ (eigene(), nummernText(), muster(), deutungTeil(),
// deutungAnwenden(), Klassenwahl schuleWaehlen(), Eckdaten-Seite eckdatenSchritt()) für tests/lauf.php und tests/lauf_alle.php. Wer die Seite ändert, ändert diese Datei mit;
// tests/lauf_alle.php prüft nummernText() der Seite mit node gegen nummern_text() hier.
// Braucht lib/regeln/ (Muster und Sätze).
// Kennung statt Text: Jedes Ergebnis mit 'wert' trägt 'nr', den Index (ab 0) des Vorschlags, wenn genau einer unverändert gewählt ist,
// sonst null. Lücke und Eckdaten der AUFGABE hängen an dieser Kennung (aufgabe_fakt()), nie am Satztext und seinen Satzzeichen.

declare(strict_types=1);

/** Wie nummernText() der Seite: ['nr' => [...], 'text' => '…'] oder null. text '' heißt: nur Nummern. */
function nummern_text(string $t): ?array
{
    $b = MUSTER_BIND;
    $r = '(?:\s*[-–]\s*|\s+(?:bis|to)\s+)'; // Bereich zwischen zwei Nummern („1-3“, „1 bis 3“): ausgeschrieben
    $n = '(\d+(?:\s*' . $b . '\s*\d+|\s+\d+)*)';
    if (preg_match('/^\d+((\s*' . $b . '\s*|\s+|' . $r . ')\d+)*\s*\.?$/iu', $t)) {
        $t = (string)preg_replace_callback('/(\d+)' . $r . '(\d+)/iu',
            fn($x) => (int)$x[1] < (int)$x[2] && (int)$x[2] - (int)$x[1] <= 10 ? implode(' ', range((int)$x[1], (int)$x[2])) : $x[1] . ' ' . $x[2], $t);
        preg_match_all('/\d+/', $t, $z);
        return ['nr' => array_map('intval', $z[0]), 'text' => ''];
    }
    // Nummerngruppe gierig ohne Rückwärtssuche wie auf der Seite: „1 und 3 kürzer“ ist 1 und 3 mit „kürzer“, nicht 1 mit „3 kürzer“
    if (preg_match('/^(?=(' . $n . '))\1\s*\.?\s*(?:[,;:+(]|und|and|aber|[-–](?=\s))\s*(\S.*?)\)?$/iu', $t, $m)
        || preg_match('/^' . $n . '\s*\.?\s+(?!' . MUSTER_MENGE . ')(?!(?:und|and|aber)\s)(\p{L}.*)$/iu', $t, $m)
        // eine Nummer, dann Komma, Leerzeichen und eine Menge oder Spanne („2, 3 Beispiele dazu“, „1, 10 bis 15 Minuten“, so schickt die Seite Knopf und Getipptes): die Menge gehört
        // zum Text; ohne Leerzeichen ist es eine Dezimalzahl („1,5 Stunden“)
        || preg_match('/^(\d+)\s*,\s+(\d+(?:\s*(?:[-–]|bis|oder|und|to|or|and)\s*\d+)?\s*\.?\s*(?!(?:bis|oder|zu)(?!\p{L}))' . MUSTER_MENGE . '.*)$/iu', $t, $m)) {
        preg_match_all('/\d+/', $m[1], $z);
        return ['nr' => array_map('intval', $z[0]), 'text' => $m[count($m) - 1]];
    }
    return null;
}

/** Wie eigenerText() der Seite: Getipptes ist eigener Text, kein Steuerwort und keine Nummernwahl (Entscheidung nichts-geht-verloren). */
function eigener_text(string $t): bool
{
    $t = trim($t);
    if (mb_strlen($t) < 2) return false;
    foreach ([MUSTER_FERTIG, MUSTER_EGAL, MUSTER_FOTO, MUSTER_SALAT] as $m) {
        if (preg_match('/' . $m . '/iu', $t)) return false;
    }
    if (preg_match('/^(beides|beide|alle|alle drei|alle 3)( bitte)?\s*[.!]?$/iu', $t)) return false;
    $t = trim((string)preg_replace('/\s+/u', ' ', (string)preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}]/u', '', $t)));
    return nummern_text($t) === null;
}

/**
 * Der Teil von eigene(), den die Seite ohne KI sofort entscheidet. Gibt ein Ergebnis zurück
 * (['wert','zeig','hinweis','schnell','nr'] oder ['bleib' => Hinweis]) oder ['deuten' => bereinigter Text, 'nn' => nummern_text()],
 * wenn die KI deuten soll.
 */
function eingabe_lokal(string $id, array $f, string $t, bool $mehr): array
{
    $t = trim($t);
    $v = $f['vorschlaege'];
    $ok = fn($wert, string $zeig, string $hinweis = '', bool $schnell = false, ?int $nr = null) => ['wert' => $wert, 'zeig' => $zeig, 'hinweis' => $hinweis, 'schnell' => $schnell, 'nr' => $nr];
    $std = function (string $hinweis, bool $schnell = false) use ($id, $v, $ok): array {
        return match ($id) {
            'inhalte' => $ok([], 'Die KI fragt zuerst, was drankommt', $hinweis, $schnell),
            'haengt' => $ok([], '', $hinweis, $schnell), // freiwillig: ohne Wahl fällt der Teil weg (Entscheidung fragen)
            'passt_wenn' => $ok(array_column(array_slice($v, 0, 2), 'satz'), implode(', ', array_column(array_slice($v, 0, 2), 'knopf')), $hinweis, $schnell),
            default => $ok($v[0]['satz'], $v[0]['knopf'], $hinweis, $schnell, 0),
        };
    };
    if (preg_match('/' . MUSTER_FERTIG . '/iu', $t)) return $std('Dann mach ich den Rest mit den ersten Vorschlägen fertig.', true);
    if (preg_match('/' . MUSTER_EGAL . '/iu', $t)) return $std($id === 'inhalte' ? 'Dann fragt dich die KI zuerst, was drankommt.' : ($id === 'passt_wenn' ? 'Dann nehm ich die ersten zwei Vorschläge.' : ($id === 'haengt' ? '' : 'Dann nehm ich den ersten Vorschlag.')));
    if (preg_match('/' . MUSTER_FOTO . '/iu', $t) && in_array($id, ['aufgabe', 'inhalte'], true)) return ['bleib' => 'Fotos und Buchseiten kann ich nicht nehmen. Schreib die Inhalte in ein paar Stichworten.'];
    if (preg_match('/^(beides|beide|alle|alle drei|alle 3)( bitte)?\s*[.!]?$/iu', $t)) {
        if ($mehr) return $ok(array_column($v, 'satz'), implode(', ', array_column($v, 'knopf')));
        return ['bleib' => 'Welche meinst du? Schreib die Nummern, etwa „1 und 2“.'];
    }
    if (preg_match('/' . MUSTER_SALAT . '/iu', $t)) return ['bleib' => 'Schreib ein paar Wörter dazu oder tipp einen Vorschlag an.'];
    $t = trim((string)preg_replace('/\s+/u', ' ', (string)preg_replace('/[\p{Extended_Pictographic}\x{FE0F}\x{200D}]/u', '', $t))); // „1 🙌“ wie „1“
    $nn = nummern_text($t);
    if ($nn !== null && $nn['text'] === '') { // reine Nummern wie Antippen
        // eine zu große Nummer fällt weg, die gültigen bleiben gewählt; nur ohne gültige Nummer fragt die Seite nach
        $gueltig = array_values(array_filter(array_unique($nn['nr']), fn($n) => isset($v[$n - 1])));
        $wahl = array_map(fn($n) => $v[$n - 1], $gueltig);
        if ($wahl === []) return ['bleib' => 'Da gibt es nur ' . count($v) . ' Vorschläge. Tipp einen an oder schreib ein paar Wörter.'];
        if ($mehr) return $ok(array_column($wahl, 'satz'), implode(', ', array_column($wahl, 'knopf')));
        if (count($wahl) === 1) return $ok($wahl[0]['satz'], $wahl[0]['knopf'], '', false, $gueltig[0] - 1); // wie Antippen (waehlen() der Seite): Satz unverändert
        return $ok(implode(' ', array_map(fn($x) => satz_punkt($x['satz']), $wahl)), implode(', ', array_column($wahl, 'knopf')));
    }
    if (mb_strlen($t) < 2) return ['bleib' => 'Schreib ein paar Wörter dazu oder tipp einen Vorschlag an.'];
    // ohne Anlass keine Deutung: sofort eigener Text (MUSTER_DEUTEN, aehnlich() der Seite)
    if (!preg_match('/' . MUSTER_DEUTEN . '/iu', $t) && !eingabe_aehnlich($t, $v)) return eingabe_muster($f, $t, $mehr, $nn);
    return ['deuten' => $t, 'nn' => $nn];
}

/**
 * Wie die Klassenwahl der Seite (schuleWaehlen()): Antippen von Schule und Klasse, als Text „AHS, 6.“ oder „Poly“.
 * Gibt ['wert', 'zeig'] wie beim Antippen zurück, oder null, wenn der Text kein gültiges Antippen ist (freies Eintippen gibt es nicht).
 */
function klassenwahl_antippen(string $t): ?array
{
    if (!preg_match('/^\s*(\p{L}[\p{L} -]*?)\s*(?:,\s*(\d{1,2})\s*\.?)?\s*$/u', $t, $m)) return null; // auch „Land- und Forstwirtschaft, 2.“
    $schule = null;
    foreach (array_keys(KLASSENWAHL) as $k) {
        if (mb_strtolower($k) === mb_strtolower($m[1])) $schule = $k;
    }
    $w = $schule === null ? null : klassenwahl_wert($schule, (int)($m[2] ?? 0));
    return $w === null ? null : ['wert' => $w, 'zeig' => $w];
}

/** Wie aehnlich() der Seite: ein Wort ab 5 Buchstaben der Eingabe beginnt wie ein Wort eines Vorschlags. */
function eingabe_aehnlich(string $t, array $v): bool
{
    $w = function (string $x): array {
        preg_match_all('/\p{L}+/u', mb_strtolower($x), $m);
        return array_map(fn($y) => mb_substr($y, 0, 5), array_filter($m[0], fn($y) => mb_strlen($y) >= 5 && !preg_match('/' . DEUTEN_ALLTAG . '/iu', $y)));
    };
    $e = array_flip($w($t));
    foreach ($v as $x) {
        foreach ($w($x['knopf']) as $y) {
            if (isset($e[$y])) return true;
        }
    }
    return false;
}

function satz_punkt(string $x): string
{
    return preg_match('/[.!?]$/u', $x) ? $x : $x . '.';
}

function gross_anfang(string $x): string
{
    return mb_strtoupper(mb_substr($x, 0, 1)) . mb_substr($x, 1);
}

/** Wie muster() der Seite: Musterlogik ohne KI, wenn es keine Deutung gibt. */
function eingabe_muster(array $f, string $t, bool $mehr, ?array $nn): array
{
    $v = $f['vorschlaege'];
    if ($nn !== null && $nn['text'] !== '') {
        $wv = array_map(fn($n) => $v[$n - 1] ?? null, $nn['nr']);
        if (!in_array(null, $wv, true)) {
            $zeig = implode(', ', [...array_column($wv, 'knopf'), $nn['text']]);
            return ['wert' => $mehr ? [...array_column($wv, 'satz'), $nn['text']] : implode(' ', array_map('satz_punkt', [...array_column($wv, 'satz'), gross_anfang($nn['text'])])),
                'zeig' => $zeig, 'hinweis' => '', 'schnell' => false, 'nr' => null];
        }
    }
    return ['wert' => $mehr ? [$t] : $t, 'zeig' => $t, 'hinweis' => '', 'schnell' => false, 'nr' => null];
}

/** Wie deutungTeil() der Seite: ['wert','zeig','nr'] für den Schritt oder null. Ein Zusatz bleibt im Baustein seines Schritts (Entscheidung sieben-bausteine). */
function deutung_teil(string $id, array $f, array $d, bool $mehr): ?array
{
    $nrn = array_values(array_filter($d['wahl'], fn($n) => isset($f['vorschlaege'][$n - 1])));
    $v = array_map(fn($n) => $f['vorschlaege'][$n - 1], $nrn);
    $z = $d['zusatz'];
    if ($id === 'beispiel') return $z !== '' ? ['wert' => $z, 'zeig' => $z, 'nr' => null] : ($v ? ['wert' => $v[0]['satz'], 'zeig' => $v[0]['knopf'], 'nr' => $nrn[0] - 1] : null);
    if ($v === [] && $z === '') return null;
    if ($mehr) {
        return ['wert' => [...array_column($v, 'satz'), ...($z !== '' ? [$z] : [])], 'zeig' => implode(', ', [...array_column($v, 'knopf'), ...($z !== '' ? [$z] : [])]), 'nr' => null];
    }
    if (count($v) === 1 && $z === '') return ['wert' => $v[0]['satz'], 'zeig' => $v[0]['knopf'], 'nr' => $nrn[0] - 1];
    if ($v === []) return ['wert' => $z, 'zeig' => $z, 'nr' => null];
    return ['wert' => implode(' ', array_map('satz_punkt', [...array_column($v, 'satz'), ...($z !== '' ? [gross_anfang($z)] : [])])),
        'zeig' => implode(', ', [...array_column($v, 'knopf'), ...($z !== '' ? [$z] : [])]), 'nr' => null];
}

/**
 * Lücke oder Eckdaten des gewählten AUFGABE-Vorschlags wie fakt() der Seite, über die Kennung des Vorschlags ($nr aus dem Ergebnis
 * der Wahl, Index ab 0), nie über den Satztext. null bei eigenem oder abgewandeltem Text ($nr null) oder ohne diese Angabe.
 */
function aufgabe_fakt(array $k1, ?int $nr, string $name): ?array
{
    $v = $nr === null ? null : ($k1['aufgabe']['vorschlaege'][$nr] ?? null);
    return is_array($v) && is_array($v[$name] ?? null) ? $v[$name] : null;
}

/**
 * Wie deutungAnwenden() der Seite, ohne Zustand: was mit der Deutung geschieht. null: keine Wirkung, die Musterlogik gilt.
 * Sonst ['bleib' => Hinweis] (Gegenfrage oder nur Rücknahme) oder ein Ergebnis mit 'wert', 'zeig', 'hinweis',
 * jeweils mit 'raus' (Kennungen, die leer werden) und 'neu_waehlen' (Pflichtteile, die neu gewählt werden).
 * $zeig: bisher gewählte Teile (Kennung => Anzeigetext), $baustein: Name des Bausteins dieses Schritts (Ring der Seite).
 */
function deutung_anwenden(string $id, array $f, array $d, bool $mehr, array $zeig, string $baustein): ?array
{
    // Unsicher ohne Gegenstand („weiß noch nicht“, deutung_unsicher()): wie „egal“ (MUSTER_EGAL), nie dieselbe Frage nochmal (Entscheidung fragen)
    if (!empty($d['offen']) && $d['wahl'] === [] && ($d['zusatz'] ?? '') === '' && $d['zurueck'] === []) {
        return ['raus' => [], 'neu_waehlen' => []] + eingabe_lokal($id, $f, 'egal', $mehr);
    }
    if ($d['frage']) {
        return ['bleib' => strtr(SATZ_GEGENFRAGE, ['{baustein}' => $baustein, '{erklaerung}' => constant('ERKLAERUNG_' . strtoupper($id))]), 'raus' => [], 'neu_waehlen' => []];
    }
    $teil = deutung_teil($id, $f, $d, $mehr);
    $raus = []; $neu = []; $namen = [];
    foreach ($d['zurueck'] as $zid) {
        if (!array_key_exists($zid, $zeig)) continue;
        $namen[] = rtrim((string)$zeig[$zid], '.!?');
        if (in_array($zid, ['aufgabe', 'wozu', 'form'], true)) $neu[] = $zid; else $raus[] = $zid;
    }
    if ($teil === null && $namen === []) return null;
    $hinweis = $namen !== [] ? strtr(SATZ_RAUSGENOMMEN, ['{teile}' => implode(', ', $namen)]) : '';
    $aus = ['raus' => $raus, 'neu_waehlen' => $neu];
    if ($teil === null) return $aus + ['bleib' => $hinweis];
    return $aus + $teil + ['hinweis' => $hinweis, 'schnell' => false];
}

/**
 * „selbst:“ steht in der Antwort der simulierten Person für das Schreibfeld der Seite,
 * auf jedem Bildschirm: Davor stehen angetippte Knöpfe, danach der getippte Text. ['knoepfe' => Text davor, 'eigen' => Text danach
 * oder null ohne „selbst:“]. Das Präfix selbst kommt nie in ein Feld des Baus.
 */
function selbst_teilen(string $a): array
{
    // ein zweites „selbst:“ („selbst: 5 Wochen, selbst: 4x/Woche“) ist dasselbe Schreibfeld und kommt nie in den Text
    return preg_match('/^(.*?)(?:^|[\s,;]*)selbst\s*:\s*(.*)$/isu', trim($a), $s) ? ['knoepfe' => trim($s[1], " \t\n,;"),
        'eigen' => trim((string)preg_replace('/\s*[,;]\s*selbst\s*:\s*/iu', ', ', $s[2]), " \t\n,;")] : ['knoepfe' => trim($a), 'eigen' => null];
}

/** Wie eckFragen() der Seite: die Fragen der Eckdaten-Seite (Reihen und Freifeld) mit Art, Wortlaut und Bezug (Entscheidung eckdaten-und-form, N1). */
function eckdaten_fragen_seite(?array $e): array
{
    if ($e === null) return [];
    return array_slice([...array_map(fn($x) => ['art' => $x['art'], 'frage' => $x['frage'], 'bezug' => $x['bezug'] ?? eckdaten_bezug($x['art'])], $e['fragen'] ?? []),
        ...(($e['frei_art'] ?? '') !== '' ? [['art' => $e['frei_art'], 'frage' => $e['frei'], 'bezug' => $e['frei_bezug'] ?? eckdaten_bezug($e['frei_art'])]] : [])], 0, 2);
}

/**
 * Die Eckdaten-Seite (Entscheidung ablauf, eckdaten_seite()) als Text: je Frage eine Reihe Knöpfe, durchgehend mit Großbuchstaben bezeichnet
 * (A, B, C …), damit eine getippte Zahl nie als Knopf gelesen wird; fiel jede Reihe durch, nur die Frage mit dem Schreibfeld.
 * Liefert [Bild, Knöpfe je Buchstabe].
 */
function eckdaten_bildschirm(array $e): array
{
    $t = ['Frage: ' . $e['titel']];
    if (($e['warum'] ?? '') !== '') $t[] = 'Warum? ' . $e['warum'];
    $nr = []; $n = 0;
    foreach ($e['fragen'] as $fi => $f) {
        $z = [];
        foreach ($f['knoepfe'] as $k) { $b = chr(ord('A') + $n++); $nr[$b] = ['teil' => $fi] + $k; $z[] = "$b. " . trim($k['gross'] . ' ' . $k['klein']); }
        $t[] = $f['frage'] . ': ' . implode('   ', $z); // „Zeile: Knöpfe“ wie wiedergabe_knoepfe_aus_bild() es liest
    }
    if (($e['weitere'] ?? '') !== '') $t[] = $e['weitere'] . ' (selbst schreiben)'; // eigene Zeile wie auf der Seite (Entscheidung fragen), ohne Knöpfe
    $t[] = $nr === [] ? '(selbst schreiben, etwa „7 Minuten“; keine Angabe geht auch: „weiter“)'
        : '(je Zeile einen Knopf antippen, etwa „B und E“; keiner geht auch: „weiter“; selbst schreiben nach „selbst:“, etwa „selbst: 7 min“; beides geht: „A, selbst: zu dritt“)';
    return [implode("\n", $t), $nr];
}

/**
 * Antwort auf die Eckdaten-Seite wie auf der echten Seite, wo jede Zeile eigene Knöpfe hat und das Schreibfeld getrennt ist (Entscheidung eckdaten-und-form, N6):
 * Jeder alleinstehende Großbuchstabe aus $nr ist ein Knopf seiner Zeile (je Zeile gilt der letzte), Text nach „selbst:“ ist das
 * Schreibfeld, „weiter“ an jeder Stelle ist Weiter ohne Wahl für die übrigen Zeilen. Was danach an Inhalt übrig bleibt (auch eine bloße
 * Zahl), ist eigener Text, nie ein Knopf: So kommt jede getippte Zahl an wie auf der Seite. werte gehen in den Bau, saetze in Anfrage 3.
 */
function eckdaten_antwort(string $a, array $nr): array
{
    $a = trim($a);
    if (preg_match('/^(?:weiter|egal|keine ahnung|fertig|-)?[.!]?$/iu', $a)) return ['werte' => [], 'saetze' => [], 'eigen' => '', 'zeig' => ''];
    ['knoepfe' => $knoepfe, 'eigen' => $eigen] = selbst_teilen($a);
    $eigen ??= '';
    $je = [];
    if ($nr !== []) {
        $buchstaben = '[' . implode('', array_keys($nr)) . ']';
        // Ein Teil des Geschriebenen, der nur aus Knopf-Buchstaben besteht („selbst: wohnung gedeckt, F“), ist ein angetippter Knopf: Auf
        // der Seite tippt man den Knopf, einen Buchstaben als Wert gibt es dort nicht. Sonst ginge der gewählte Wert verloren (F39, Lauf 2).
        $teile = preg_split('/\s*(?:(?<!\d),|,(?!\d)|;)\s*/u', $eigen) ?: []; // ein Komma zwischen Ziffern trennt nichts („1,5 h“), wie text_satzteile()
        $knopf = fn(string $t) => preg_match('/^' . $buchstaben . '(?:\s*(?:und|&|\+|\s)\s*' . $buchstaben . ')*[.!]?$/u', $t) === 1;
        if (array_filter($teile, $knopf) !== []) {
            $knoepfe = trim($knoepfe . ' ' . implode(' ', array_filter($teile, $knopf)));
            $eigen = implode(', ', array_filter($teile, fn($t) => $t !== '' && !$knopf($t)));
        }
        preg_match_all('/(?<![\p{L}\d])(' . $buchstaben . ')(?![\p{L}\d])/u', $knoepfe, $m);
        foreach ($m[1] as $x) { $je[$nr[$x]['teil']] = $nr[$x]; }
        ksort($je);
        if ($je !== []) { // die Knöpfe sind gelesen; was sonst dasteht, ohne Bindewörter und „weiter“, ist eigener Text
            $knoepfe = (string)preg_replace('/(?<![\p{L}\d])(?:' . $buchstaben . '|und|weiter|&|\+)(?![\p{L}\d])/u', ' ', $knoepfe);
        }
    }
    $rest = trim((string)preg_replace('/^[\s,.;:!-]+|[\s,.;:!-]+$/u', '', preg_replace('/(?<!\p{L})weiter(?!\p{L})/iu', ' ', $knoepfe)));
    if (preg_match('/[\p{L}\d]/u', $rest)) {
        $eigen = trim($rest . ($eigen !== '' ? ', ' . $eigen : ''));
    }
    $eigen = mb_substr($eigen, 0, ECKDATEN_EIGEN_MAX);
    return ['werte' => array_values(array_column($je, 'wert')), 'saetze' => array_values(array_column($je, 'satz')), 'eigen' => $eigen,
        'zeig' => implode(', ', [...array_map(fn($k) => trim($k['gross'] . ' ' . $k['klein']), $je), ...($eigen !== '' ? [$eigen] : [])])];
}
