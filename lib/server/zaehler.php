<?php
// Zähler in intern/daten/zaehler.json: Antworten, Prompt-Bauten und Euro je Tag, Herkunft und Workshop-Code, fertige Prompts gesamt.
// Nie Inhalt, nur Zahlen und Kurzwerte; eine Dateisperre sorgt dafür, dass gleichzeitige Anfragen richtig zählen.

declare(strict_types=1);

// Obergrenze KI-Antworten pro Code = max_bauten × diesem Wert. Gezählt wird je Anfrage an api.php: je Prompt 6 (Idee, Anfrage 2
// in zwei gleichzeitigen Teilen, Anfrage 3 mit FORM, Anfrage 4 mit PASST WENN, Entscheidungen ablauf, fragen, und der Schluss mit Zuordnung,
// Entscheidung sieben-bausteine; seine bis zu zwei KI-Anfragen laufen in einer Anfrage und zählen einmal, ihre Kosten werden vorab ganz reserviert), dazu je
// selbst getipptem Schritt eine Deutung (Entscheidung ablauf), Gegenfragen, neue Anfragen 2 bis 4 nach einer Rücknahme und Wiederholungen nach
// Fehlern. 20 lässt dafür Luft; die Kosten begrenzen Tageslimit und Grenze je Herkunft, nicht diese Zahl.
const ANTWORTEN_JE_BAU = 20;

/** Ändert die Zähler unter der Dateisperre: $aendern bekommt den Stand als Verweis, sein Ergebnis kommt zurück. */
function zaehler(callable $aendern): mixed
{
    $ordner = INTERN . '/daten';
    if (!is_dir($ordner)) {
        mkdir($ordner, 0775, true);
    }
    $sperre = fopen("$ordner/zaehler.lock", 'c');
    if ($sperre === false || !flock($sperre, LOCK_EX)) {
        fehler(500, 'zaehler', 'Gerade geht es nicht. Versuch es gleich nochmal.');
    }
    $datei = "$ordner/zaehler.json";
    $z = [];
    if (is_file($datei)) {
        $z = json_decode((string)file_get_contents($datei), true);
        if (!is_array($z)) {
            // Kaputte Datei: lieber sperren als alle Grenzen auf null setzen
            error_log('malziPROMPT: intern/daten/zaehler.json ist unlesbar');
            flock($sperre, LOCK_UN);
            fehler(500, 'zaehler', 'Gerade geht es nicht. Versuch es gleich nochmal.');
        }
    }
    $heute = date('Y-m-d');
    if (($z['tag']['datum'] ?? '') !== $heute) {
        $z['tag'] = ['datum' => $heute, 'antworten' => 0, 'eur' => 0.0];
    }
    $ergebnis = $aendern($z);
    // erst vollständig in eine neue Datei schreiben, dann in einem Schritt ersetzen
    $tmp = "$datei.neu";
    $text = json_encode($z, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if (file_put_contents($tmp, $text) !== strlen($text) || !rename($tmp, $datei)) {
        error_log('malziPROMPT: Zähler konnte nicht geschrieben werden');
        flock($sperre, LOCK_UN);
        fehler(500, 'zaehler', 'Gerade geht es nicht. Versuch es gleich nochmal.');
    }
    // Zweite Ablage desselben Stands: Wird zaehler.json kaputt, ist sie der Weg zurück (RUNBOOK 8), ohne die Codes zu verlieren.
    // Immer der eben geschriebene Stand, nie ein älterer: Kurzwerte des Vortags liegen nirgends länger als in zaehler.json.
    @file_put_contents("$datei.alt", $text);
    flock($sperre, LOCK_UN);
    fclose($sperre);
    return $ergebnis;
}

/** Warum ein Aufruf nicht starten darf, als Argumente für fehler(); sonst null. $tag, $h, $c: Stand des Tages, der Herkunft und des Codes. */
function aufruf_grenze(array $tag, array $h, array $c, array $einst, array $zugang, float $reserve): ?array
{
    $deckel = (int)($einst['tagesdeckel_antworten'] ?? 3000);
    $limit = (float)($einst['tageslimit_eur'] ?? 0);
    // Grundsatz: Eine Anfrage startet nur, wenn bisheriger Verbrauch + Reservierung das Limit nicht übersteigen (genau am Limit geht noch),
    // wie bei nachreservieren(). Dieselbe Meldung, ob das Limit schon erreicht ist oder die Reservierung nicht mehr hineinpasst.
    if ($tag['antworten'] >= $deckel || ($limit > 0 && round($tag['eur'] + $reserve, 6) > $limit)) {
        return [429, 'deckel', 'Für heute ist der Baukasten ausgelastet. Morgen geht es wieder.'];
    }
    // Begrenzung je Absender: Eine einzelne Herkunft (auch eine ganze Schule hinter einer Adresse)
    // darf nicht das Tagesbudget aller aufbrauchen. Mit Workshop-Code gelten statt des Euro-Betrags
    // die Grenzen des Codes. Die Aufrufe je Tag (herkunft_je_tag) halten den Tagesdeckel für alle frei, der Euro-Betrag allein
    // täte das bei einem billigen Modell nicht. 0 = aus.
    $h_eur = $zugang['code'] === 'offen' ? (float)($einst['herkunft_tageslimit_eur'] ?? 5) : 0.0;
    $h_min = (int)($einst['herkunft_je_minute'] ?? 120);
    if ($h_eur > 0 && round($h['eur'] + $reserve, 6) > $h_eur) {
        return [429, 'herkunft', 'Von hier aus ist für heute genug gebaut. Morgen geht es wieder.'];
    }
    $h_tag = $zugang['code'] === 'offen' ? (int)($einst['herkunft_je_tag'] ?? 0) : 0;
    if ($h_tag > 0 && ($h['tag'] ?? 0) >= $h_tag) {
        return [429, 'herkunft', 'Von hier aus ist für heute genug gebaut. Morgen geht es wieder.'];
    }
    if ($h_min > 0 && $h['n'] >= $h_min) {
        return [429, 'herkunft_minute', 'Gerade kommen zu viele Anfragen von hier. Warte eine Minute.'];
    }
    $max_bauten = $zugang['max_bauten'];
    if ($max_bauten !== null && ($zugang['neuer_bau'] && $c['bauten'] >= $max_bauten || $c['antworten'] >= $max_bauten * ANTWORTEN_JE_BAU)) {
        return [429, 'code_aufgebraucht', 'Dieser Code ist aufgebraucht.'];
    }
    return null;
}

/**
 * Zählt einen Aufruf mit KI und reserviert seine Kosten vorab, damit gleichzeitige Anfragen weder Deckel noch Euro-Limit überholen.
 * Gibt die Argumente für fehler() zurück, wenn er nicht starten darf; eine Ablehnung bucht nichts (sie würde nie abgerechnet).
 */
function aufruf_zaehlen(array $einst, array $zugang, float $reserve, string $herkunft): ?array
{
    $einst += ['herkunft_je_tag' => einstellungen_vorlage()['herkunft_je_tag']]; // ältere einstellungen.php ohne die Zeile: die Vorgabe gilt
    return zaehler(function (array &$z) use ($einst, $zugang, $reserve, $herkunft): ?array {
        $h = $z['tag']['herkunft'][$herkunft] ?? ['eur' => 0.0, 'minute' => '', 'n' => 0, 'tag' => 0];
        $minute = date('H:i');
        if ($h['minute'] !== $minute) {
            $h['minute'] = $minute;
            $h['n'] = 0;
        }
        $c = $z['codes'][$zugang['code']] ?? ['bauten' => 0, 'antworten' => 0, 'eur' => 0.0];
        $grenze = aufruf_grenze($z['tag'], $h, $c, $einst, $zugang, $reserve);
        if ($grenze !== null) {
            return $grenze;
        }
        $h['n']++;
        $h['tag'] = (int)($h['tag'] ?? 0) + 1;
        $h['eur'] = round($h['eur'] + $reserve, 6);
        $z['tag']['herkunft'][$herkunft] = $h;
        $z['tag']['antworten']++;
        $z['tag']['eur'] = round($z['tag']['eur'] + $reserve, 6);
        $c['antworten']++;
        if ($zugang['neuer_bau']) {
            $c['bauten']++;
        }
        $z['codes'][$zugang['code']] = $c;
        return null;
    });
}

/** Gibt die gezählte Antwort (und den Bau) eines Codes zurück, wenn der Aufruf nichts gekostet hat (fehler(), $GLOBALS['code_zurueck']). */
function code_zurueckgeben(string $code, bool $neuer_bau): void
{
    unset($GLOBALS['code_zurueck']);
    if ($GLOBALS['kosten_aufruf'] > 0) {
        return;
    }
    zaehler(function (array &$z) use ($code, $neuer_bau) {
        if (isset($z['codes'][$code])) {
            $c = &$z['codes'][$code];
            $c['antworten'] = max(0, (int)($c['antworten'] ?? 0) - 1);
            if ($neuer_bau) {
                $c['bauten'] = max(0, (int)($c['bauten'] ?? 0) - 1);
            }
        }
        return null;
    });
}

/**
 * Ein fertiger Prompt geht an die Seite: gesamt eins weiterzählen, nur die Zahl, nie Inhalt. Derselbe Verlauf zählt einmal: Als Marke
 * dient ein Kurzwert des Siegels der letzten KI-Antwort (es deckt Klasse und ganzen Verlauf bis dorthin), gemerkt nur im Tagesabschnitt
 * und mit ihm am nächsten Tag ersetzt. Ein neuer Schluss desselben Gesprächs (etwa nach „zurück“ mit anderer Wahl) zählt nicht noch einmal.
 */
function prompt_fertig_zaehlen(string $letztes_siegel): void
{
    $marke = substr(hash('sha256', 'fertig|' . $letztes_siegel), 0, 16);
    zaehler(function (array &$z) use ($marke) {
        if (in_array($marke, $z['tag']['fertig'] ?? [], true)) {
            return null;
        }
        $z['tag']['fertig'][] = $marke;
        $z['prompts_fertig'] = (int)($z['prompts_fertig'] ?? 0) + 1;
        return null;
    });
}

/** Fertige Prompts gesamt, unter der geteilten Sperre gelesen; 0, wenn noch nichts gezählt ist, null, wenn die Datei unlesbar ist. Legt nichts an. */
function prompts_fertig_lesen(): ?int
{
    $datei = INTERN . '/daten/zaehler.json';
    if (!is_file($datei)) {
        return 0;
    }
    $fertig = null;
    $sperre = @fopen(INTERN . '/daten/zaehler.lock', 'c');
    if ($sperre !== false && flock($sperre, LOCK_SH)) {
        $z = json_decode((string)@file_get_contents($datei), true);
        $fertig = is_array($z) ? (int)($z['prompts_fertig'] ?? 0) : null;
        flock($sperre, LOCK_UN);
    }
    if ($sperre !== false) {
        fclose($sperre);
    }
    return $fertig;
}
