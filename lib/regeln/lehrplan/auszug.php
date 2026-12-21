<?php
// Lehrplan: Verlauf für die KI, Auszug für Anfrage 2, Herkunft der Knöpfe (Entscheidung klassenwahl-und-lehrplan).

declare(strict_types=1);

/**
 * Was die Baukasten-KI bei Anfrage 1 und 2 sieht: der Verlauf, die erste Nachricht mit der gewählten Klasse davor (Entscheidung klassenwahl-und-lehrplan).
 * Der Verlauf der Seite und sein Siegel bleiben ohne diesen Vorspann; die Klasse geht als eigenes Feld mit und steckt im Siegel.
 */
function ki_verlauf(array $nachrichten, string $klasse, string $ordner = LEHRPLAN_ORT): array
{
    // Anfrage 2 bekommt den Auszug aus dem Lehrplan der Klasse an die letzte Nachricht (Entscheidung klassenwahl-und-lehrplan); ohne Lehrplan bleibt sie, wie sie ist
    $auszug = count($nachrichten) === LEHRPLAN_NACHRICHTEN && is_string($nachrichten[2]['content'] ?? null)
        ? lehrplan_auszug($klasse, lehrplan_texte($nachrichten), $ordner) : null;
    if (isset($nachrichten[0]['content']) && is_string($nachrichten[0]['content'])) {
        $nachrichten[0]['content'] = 'KLASSE: ' . klasse_satz($klasse) . "\nIDEE: " . $nachrichten[0]['content'];
    }
    if ($auszug !== null) {
        $nachrichten[2]['content'] .= "\n\n" . $auszug['text'];
    }
    return $nachrichten;
}

// Herkunft über den Inhalte-Knöpfen, die aus dem Lehrplan kommen; die Seite zeigt den Text klein über den Knöpfen (Entscheidung klassenwahl-und-lehrplan).
// {klasse}: „4. Klasse“ (bei Poly „der Polytechnischen Schule“), {fach}: Fach laut Lehrplan
const LEHRPLAN_HERKUNFT_FACH = 'Aus dem Lehrplan {klasse}, {fach}';
// Lehrplan-Auszug für Anfrage 2: Themen von höchstens so vielen Fächern, zusammen höchstens so vielen Zeichen
const LEHRPLAN_FAECHER_MAX = 2;
const LEHRPLAN_ZEICHEN_MAX = 7000;
// so viele Inhalte-Knöpfe müssen sich auf die Themen des Fachs stützen, damit die Herkunft darüber steht
const LEHRPLAN_KNOEPFE_MIN = 2;

// ---------- Lehrplan (Entscheidung klassenwahl-und-lehrplan): Auszug für Anfrage 2 und Herkunft der Inhalte-Knöpfe ----------
// Die Lehrpläne liegen je Schule der Klassenwahl als intern/lehrplan_<schule>.json im Paket (werkzeuge/lehrplan_bauen.py aus
// docs/lehrplaene/daten/), mit allen Fachrichtungen, Lehrberufen und Lehranstalten der Schule (Entscheidung klassenwahl-und-lehrplan): Die Klassenwahl
// fragt keine Fachrichtung, das Fachfach findet lehrplan_auszug() am Thema. Ohne Datei oder ohne Klasse darin geht es ohne Lehrplan weiter.

/** Schule der Klassenwahl und Nummer der Klasse (0 bei Poly) zu einem gewählten Wert; null, wenn es die Wahl nicht gibt. */
function klassenwahl_schule(string $wert): ?array
{
    foreach (array_keys(KLASSENWAHL) as $schule) {
        foreach (klassen_der_schule($schule) as $nr) {
            if (klassenwahl_wert($schule, $nr) === $wert) {
                return [$schule, $nr];
            }
        }
    }
    return null;
}

/** Name der Lehrplan-Datei einer Schule wie in werkzeuge/lehrplan_bauen.py: klein, ohne Umlautpunkte, alles außer Buchstaben wird „_“. */
function lehrplan_datei(string $schule): string
{
    $n = strtr(mb_strtolower($schule), ['ä' => 'a', 'ö' => 'o', 'ü' => 'u', 'ß' => 'ss']);
    return 'lehrplan_' . trim((string)muster_replace('/[^a-z]+/u', '_', $n), '_') . '.json';
}

/** Die Lehrplan-Datei einer Schule (einmal je Aufruf gelesen); null, wenn es keine gibt oder sie unlesbar ist. */
function lehrplan_laden(string $schule, string $ordner): ?array
{
    static $schon = [];
    $datei = $ordner . '/' . lehrplan_datei($schule);
    if (!array_key_exists($datei, $schon)) {
        $d = is_file($datei) ? json_decode((string)file_get_contents($datei), true) : null;
        $schon[$datei] = is_array($d) && is_array($d['klassen'] ?? null) && is_string($d['lehrplan'] ?? null) ? $d : null;
    }
    return $schon[$datei];
}

/** Wörter eines Texts für den Vergleich mit dem Lehrplan: ab drei Buchstaben, ohne Wörter ohne Inhalt, klein und ohne Umlautpunkte. */
function lehrplan_woerter(string $t): array
{
    muster_match_all('/\p{L}+/u', mb_strtolower($t), $x);
    return array_values(array_unique(array_map('zuordnung_norm', array_filter($x[0], fn($w) => mb_strlen($w) >= 3 && !muster_match(GETIPPT_LEERWORT, $w)))));
}

/** Was die Person bisher gesagt hat (Idee, gewählte AUFGABE und Stichwort): die Nachrichten der Person bis Anfrage 2. */
function lehrplan_texte(array $nachrichten): array
{
    return array_map(fn($m) => (string)$m['content'], array_filter($nachrichten, fn($m) => ($m['role'] ?? '') === 'user' && is_string($m['content'] ?? null)));
}

/** Die passenden Fächer (Stelle in $faecher => Gewicht), das beste zuerst: genannte, sonst die mit den meisten Wörtern in ihren Themen. */
function lehrplan_treffer(array $faecher, array $woerter): array
{
    $treffer = [];
    foreach ($faecher as $i => $f) {
        foreach ($woerter as $w) {
            // gleich, getippte Kurzform („mathe“ – „mathematik“) oder Zusammensetzung („deutschschularbeit“); kein Tippfehler-Vergleich,
            // sonst wäre „bewerbung“ das Fach „Bewegung“
            if (array_filter($f['woerter'], fn($s) => $w === $s || mb_strlen($w) >= 4 && str_starts_with($s, $w)
                || mb_strlen($s) >= 6 && str_starts_with($w, $s)) !== []) {
                $treffer[$i] = isset($f['richtung']) ? PHP_INT_MAX - 1 : PHP_INT_MAX; // Fach genannt, gemeinsames Fach vor Fachfach
                break;
            }
        }
    }
    if ($treffer === []) {
        // dasselbe Wort, nur anders gebeugt („klimazone“ – „klimazonen“); kein Stammvergleich: „bewerbung“ ist nicht „bewerbe“
        $grund = fn(string $x) => (string)muster_replace('/(?:es|en|er|e|n|s)$/u', '', $x);
        $lang = array_map($grund, array_filter($woerter, fn($w) => mb_strlen($w) >= 5));
        foreach ($faecher as $i => $f) {
            $tw = array_flip(array_map($grund, array_filter(lehrplan_woerter(implode(' ', $f['themen'])), fn($q) => mb_strlen($q) >= 5)));
            $n = count(array_filter($lang, fn($w) => isset($tw[$w])));
            if ($n > 0) {
                $treffer[$i] = $n;
            }
        }
    }
    arsort($treffer);
    return $treffer;
}

/**
 * Der Auszug aus dem Lehrplan der gewählten Klasse für Anfrage 2 (ki_verlauf()): alle Fächer der Klasse mit Namen, die Angaben für die ganze Schule
 * (etwa die Leistungsniveaus der Mittelschule) und die Themen der Fächer, die zur Idee passen. Passend ist ein Fach, dessen Name oder
 * Alltagswort („mathe“, „englisch“) die Person nennt; nennt sie keines, die Fächer, in deren Themen ihre Wörter am häufigsten stehen.
 * Höchstens LEHRPLAN_FAECHER_MAX Fächer, Themen zusammen höchstens LEHRPLAN_ZEICHEN_MAX Zeichen. Null ohne Lehrplan für die Klasse.
 * Rückgabe: ['text', 'faecher' => [Fach => Themen im Auszug], 'allgemein' => [Name => Werte], 'klasse', 'lehrplan'].
 */
function lehrplan_auszug(string $klasse, array $texte, string $ordner = LEHRPLAN_ORT): ?array
{
    $wahl = klassenwahl_schule($klasse);
    $lp = $wahl === null ? null : lehrplan_laden($wahl[0], $ordner);
    // Fächer der Klasse und Fächer ohne Klasse (Rahmenlehrplan der Berufsschule), die in jeder Klasse gelten
    $faecher = $lp === null ? [] : [...(array)($lp['klassen'][(string)$wahl[1]] ?? []), ...(array)($lp['klassen']['alle'] ?? [])];
    if ($faecher === []) {
        return null;
    }
    $woerter = lehrplan_woerter(implode(' ', $texte));
    $treffer = lehrplan_treffer($faecher, $woerter);
    $klasse_text = $wahl[1] === 0 ? $lp['lehrplan'] : $wahl[1] . '. Klasse';
    $allgemein = [];
    $zeilen_allg = [];
    foreach ((array)($lp['allgemein'] ?? []) as $a) {
        if (!isset($a['klassen']) || in_array($wahl[1], $a['klassen'], true)) {
            $allgemein[$a['name']] = $a['werte'];
            $zeilen_allg[] = $a['name'] . (isset($a['zu']) ? ' (' . $a['zu'] . ')' : '') . ': ' . implode('; ', $a['werte']);
        }
    }
    // genannt werden die gemeinsamen Fächer; Fachfächer einer Fachrichtung nur, wenn sie zum Thema passen (unten)
    $gemeinsam = array_column(array_filter($faecher, fn($f) => !isset($f['richtung'])), 'fach');
    $t = 'LEHRPLAN (' . $klasse . ', Lehrplan 2026/27):' . "\nFächer: " . implode('; ', $gemeinsam)
        . (count($gemeinsam) < count($faecher) ? '; dazu Fachfächer je Fachrichtung oder Lehrberuf' : '');
    foreach ($zeilen_allg as $z) {
        $t .= "\nFür die ganze Schule: " . $z;
    }
    $im_auszug = [];
    $zeichen = 0;
    foreach (array_slice(array_keys($treffer), 0, LEHRPLAN_FAECHER_MAX) as $i) {
        $themen = [];
        foreach ($faecher[$i]['themen'] as $thema) {
            if ($zeichen + mb_strlen($thema) > LEHRPLAN_ZEICHEN_MAX) {
                break;
            }
            $zeichen += mb_strlen($thema);
            $themen[] = $thema;
        }
        if ($themen !== []) {
            $im_auszug[$faecher[$i]['fach']] = $themen;
            $t .= "\nThemen in " . $faecher[$i]['fach'] . (isset($faecher[$i]['richtung']) ? ' (' . $faecher[$i]['richtung'] . ')' : '') . ":\n" . implode("\n", array_map(fn($x) => '- ' . $x, $themen));
        }
    }
    return ['text' => $t, 'faecher' => $im_auszug, 'allgemein' => $allgemein, 'klasse' => $klasse_text, 'lehrplan' => $lp['lehrplan']];
}

/**
 * Die Herkunft über den Inhalte-Knöpfen (Entscheidung klassenwahl-und-lehrplan): nur, wenn die KI im Feld lehrplan ein Fach aus dem Auszug nennt und mindestens
 * LEHRPLAN_KNOEPFE_MIN Knöpfe sich auf seine Themen stützen (ein Wort ab vier Buchstaben aus den Themen). Sonst leer; die Knöpfe
 * bleiben dann ohne Herkunft. Den Text setzt nur der Server.
 */
function lehrplan_herkunft(array $knoepfe, ?array $auszug, string $angabe): string
{
    $norm = fn(string $t) => trim((string)muster_replace('/[^\p{L}\p{N}]+/u', ' ', zuordnung_norm(trim($t))));
    $name = $norm($angabe);
    if ($auszug === null || $name === '') {
        return '';
    }
    foreach ($auszug['faecher'] as $fach => $themen) {
        $n = $norm($fach);
        if ($n === $name || mb_strlen($name) >= 6 && str_starts_with($n, $name)) {
            $tw = lehrplan_woerter(implode(' ', $themen));
            $belegt = array_filter($knoepfe, fn($k) => array_filter(lehrplan_woerter((string)$k), fn($w) => mb_strlen($w) >= 4
                && array_filter($tw, fn($q) => mb_strlen($q) >= 4 && getippt_gleich($w, $q)) !== []) !== []);
            return count($belegt) >= LEHRPLAN_KNOEPFE_MIN ? strtr(LEHRPLAN_HERKUNFT_FACH, ['{klasse}' => $auszug['klasse'], '{fach}' => $fach]) : '';
        }
    }
    return '';
}

/**
 * Antwort von Anfrage 2 mit der Herkunft der Inhalte-Knöpfe (Entscheidung klassenwahl-und-lehrplan): Der Server setzt inhalte.herkunft aus dem Feld lehrplan der KI
 * und dem Auszug, den die KI bekommen hat (lehrplan_auszug()); das Feld lehrplan selbst geht nicht an die Seite. Web und tests/lauf.php
 * rufen dasselbe auf. $ordner: wo die Lehrplan-Dateien liegen (im Paket neben dieser Datei).
 */
function lehrplan_ergaenzen(array $d, array $nachrichten, string $klasse, string $ordner = LEHRPLAN_ORT): array
{
    if (!isset($d['inhalte']) || !is_array($d['inhalte'])) {
        return $d;
    }
    $angabe = is_string($d['inhalte']['lehrplan'] ?? null) ? $d['inhalte']['lehrplan'] : '';
    unset($d['inhalte']['lehrplan']);
    $knoepfe = array_map(fn($v) => is_array($v) ? (string)($v['knopf'] ?? '') : '', (array)($d['inhalte']['vorschlaege'] ?? []));
    $d['inhalte']['herkunft'] = count($nachrichten) === LEHRPLAN_NACHRICHTEN
        ? lehrplan_herkunft($knoepfe, lehrplan_auszug($klasse, lehrplan_texte($nachrichten), $ordner), $angabe) : '';
    return $d;
}

// Anfrage 2 hat so viele Nachrichten (Idee, Antwort 1, gewählte AUFGABE): nur dort bekommt die KI den Lehrplan-Auszug (ki_verlauf())
const LEHRPLAN_NACHRICHTEN = 3;
