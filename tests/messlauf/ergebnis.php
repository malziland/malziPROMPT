<?php
// Ergebnis eines Falls (fall-N.json) und seine Zeilen auf der Ausgabe.

declare(strict_types=1);

/** Baut das Ergebnis, schreibt fall-N.json und meldet den Fall. */
function ergebnis_ablegen(LaufEinstellungen $lauf, Fallspiel $spiel): array
{
    $stand = $spiel->stand;
    $ergebnis = ergebnis_ablauf($stand) + ergebnis_urteil($lauf, $spiel) + ergebnis_fallangaben($stand->fall) + [
        'wiedergabe' => $lauf->wiedergabe !== '' ? ['quelle' => $lauf->wiedergabe] + $spiel->person_wiedergabe->zahl : null,
        'ki_wiedergabe' => $lauf->ki_wiedergabe ? ergebnis_ki_wiedergabe($lauf, $spiel) : null,
    ];
    wiedergabe_melden($lauf, $ergebnis);
    file_put_contents("$lauf->ergebnisordner/fall-$stand->nr.json", json_encode($ergebnis, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    printf("--> Fall %d: %s, %d KI-Anfragen, spürbare Wartezeit %.1f s (KI rechnet %.1f s), KI-Kosten %.2f Cent, Simulation %.2f Cent\n\n",
        $stand->nr, $stand->fertig ? 'Prompt fertig' : 'KEIN Prompt', $ergebnis['ki_anfragen'], $stand->warten_s, $stand->ki_zeit_s,
        $stand->ki_kosten * 100, $stand->person_kosten * 100);
    return $ergebnis;
}

function ergebnis_ablauf(Fallstand $stand): array
{
    return ['fall' => $stand->nr, 'titel' => $stand->fall['titel'], 'fertiger_prompt' => $stand->fertig, 'geschliffen' => $stand->geschliffen,
        'ki_anfragen' => count(array_filter($stand->protokoll, fn($p) => $p['wer'] === 'KI')),
        'warten_s' => round($stand->warten_s, 1), 'ki_zeit_s' => round($stand->ki_zeit_s, 1), 'ki_kosten_eur' => $stand->ki_kosten,
        'deutungen' => $stand->deutungen, 'deutung_kosten_eur' => $stand->deutung_kosten, 'jugend_sim_kosten_eur' => $stand->person_kosten,
        'befunde' => $stand->befunde, 'protokoll' => $stand->protokoll];
}

function ergebnis_urteil(LaufEinstellungen $lauf, Fallspiel $spiel): array
{
    $stand = $spiel->stand;
    $schluss = $stand->schluss;
    return ['konzepttreu' => $stand->fertig && !preg_grep('/^Konzept: /u', $stand->befunde),
        'messabbruch' => $stand->messabbruch,
        // Schein-KI: ohne Nachfrage (BaukastenKi); eine KI-Wiedergabe dieses Laufs folgt demselben Ablauf. Die Wiedergabe eines trockenen
        // Laufs hat denselben Ablauf und trägt das weiter, damit auch ihre Wiedergabe so abgespielt wird (Kette)
        'trocken' => $lauf->trocken || $spiel->ki_wiedergabe->von_schein_ki(),
        'anleitungen' => $lauf->anleitungen, // Fingerabdruck der Anleitungen dieses Stands (KI-Wiedergabe)
        'messabbruch_grund' => $stand->abbruch_grund,
        'art' => $stand->fall['art'] ?? null, // 'standard' oder 'stoerfall', wenn der Fallsatz es angibt
        'schluss' => $schluss === null ? null : ['fassung' => $schluss['fassung'], 'zweiter_versuch' => count($schluss['schritte']) > 1,
            'befunde' => $schluss['maengel']],
        'ohne_server_befund' => $stand->fertig && $schluss !== null && $schluss['fassung'] !== 'zusammengesetzt' && $schluss['maengel'] === [],
        'bau' => $schluss === null ? null : ['idee' => $stand->verlauf[0]['content']] + $stand->bau, // zum kostenlosen Nachspielen der Zuordnung (Antworten im protokoll)
        'zuordnung_anfragen' => $stand->zuordnungen, 'zuordnung_kosten_eur' => $stand->zuordnung_kosten];
}

/** Angaben des Fallsatzes für die spätere Bewertung (testfaelle40.php: Hälfte, Muss-Punkte usw.), unverändert mitgespeichert. */
function ergebnis_fallangaben(array $fall): array
{
    $ergebnis = [];
    foreach (['teil', 'schwierigkeit', 'fach', 'aufgabenart', 'material_art', 'ergebnis', 'tippt', 'muss'] as $feld) {
        if (isset($fall[$feld])) {
            $ergebnis[$feld] = $fall[$feld];
        }
    }
    return $ergebnis + ['steckbrief' => $fall['steckbrief'], 'erste_eingabe' => $fall['erste_eingabe']]; // Bewerter lesen beides mit
}

/** KI-Wiedergabe: abspielbar? Fertiger Prompt byte-gleich mit dem aufgezeichneten (Abnahme: gleicher Stand ergibt gleiche Prompts)? */
function ergebnis_ki_wiedergabe(LaufEinstellungen $lauf, Fallspiel $spiel): array
{
    $aufzeichnung = $spiel->ki_wiedergabe;
    $vergleichbar = $aufzeichnung->grund === '' && $spiel->stand->fertig && $aufzeichnung->prompt() !== null;
    return ['quelle' => $lauf->ki_ordner, 'abspielbar' => $aufzeichnung->grund === '', 'grund' => $aufzeichnung->grund,
        'warnung' => $aufzeichnung->warnung(), 'antworten' => $aufzeichnung->anzahl(),
        'echt' => $lauf->ki_echt !== '' ? ['teil' => $lauf->ki_echt, 'modell' => $lauf->ki_einstellungen['claude_modell'], 'probe' => $lauf->ki_probe] : null,
        'prompt_gleich' => $vergleichbar ? $spiel->stand->prompt === $aufzeichnung->prompt() : null];
}

function wiedergabe_melden(LaufEinstellungen $lauf, array $ergebnis): void
{
    $kiw = $ergebnis['ki_wiedergabe'];
    if ($kiw !== null) {
        echo '  KI-Wiedergabe: ' . match (true) {
            !$kiw['abspielbar'] => "nicht abspielbar ({$kiw['grund']})",
            $lauf->ki_echt !== '' => "Prompt nicht verglichen ($lauf->ki_echt echt)",
            $kiw['prompt_gleich'] === true => 'Prompt byte-gleich wie aufgezeichnet',
            default => 'Prompt anders als aufgezeichnet',
        } . "\n";
    }
    $zahl = $ergebnis['wiedergabe'];
    if ($zahl !== null) printf("  Wiedergabe: %d Schritte gleich, %d geändert und frisch simuliert, %d neu simuliert\n", $zahl['gleich'], $zahl['geaendert'], $zahl['neu']);
}
