<?php
// Zusammenfassung am Ende des Laufs: Prüfpunkte je Fall, Konzepttreue, Abbrüche, Wiedergaben, Schluss und Kosten.

declare(strict_types=1);

/** @param list<array> $gesamt Ergebnisse aller Fälle (ergebnis_ablegen()) */
function zusammenfassung_zeigen(LaufEinstellungen $lauf, array $gesamt): void
{
    echo "\nPRÜFPUNKTE\n";
    foreach ($gesamt as $g) {
        $ausgang = $g['fertiger_prompt'] ? 'fertig' : ($g['messabbruch'] ? "MESSABBRUCH ({$g['messabbruch_grund']})" : 'NICHT fertig');
        echo "Fall {$g['fall']} ({$g['titel']}): $ausgang, {$g['ki_anfragen']} KI-Anfragen, Wartezeit {$g['warten_s']} s"
            . ($g['befunde'] ? "\n  - " . implode("\n  - ", $g['befunde']) : ', keine Befunde') . "\n";
    }
    konzept_zeigen($gesamt);
    $abbruch = array_filter($gesamt, fn($g) => $g['messabbruch']);
    printf("MESSABBRUCH: %d Fälle%s (Simulation abgebrochen, Schnittstelle ohne Antwort, keine gültige Klassenwahl oder KI-Wiedergabe nicht abspielbar; kein Prompt gebaut, nicht in KONZEPT gezählt)\n",
        count($abbruch), $abbruch === [] ? '' : ' (' . implode(', ', array_column($abbruch, 'fall')) . ')');
    wiedergaben_zeigen($lauf, $gesamt);
    schluss_zeigen($gesamt);
    kosten_zeigen($lauf, $gesamt);
}

function faelle_zaehlen(array $faelle, callable $bedingung): int
{
    return count(array_filter($faelle, $bedingung));
}

function konzept_zeigen(array $gesamt): void
{
    $treu = fn($g) => $g['konzepttreu'];
    $fertig = fn($g) => $g['fertiger_prompt'];
    printf("KONZEPT: %d von %d fertigen Prompts ohne Befund „Konzept: …“\n", faelle_zaehlen($gesamt, $treu), faelle_zaehlen($gesamt, $fertig));
    foreach (['standard', 'stoerfall'] as $art) { // getrennt, wenn der Fallsatz die Art angibt
        $teil = array_filter($gesamt, fn($g) => $g['art'] === $art);
        if ($teil !== []) printf("KONZEPT %s: %d von %d fertigen Prompts\n", $art, faelle_zaehlen($teil, $treu), faelle_zaehlen($teil, $fertig));
    }
}

function wiedergaben_zeigen(LaufEinstellungen $lauf, array $gesamt): void
{
    if ($lauf->wiedergabe !== '') {
        $summe = fn(string $k) => array_sum(array_map(fn($g) => $g['wiedergabe'][$k], $gesamt));
        printf("WIEDERGABE: %d Schritte gleich, %d geändert und frisch simuliert, %d neu simuliert (aus %s)\n",
            $summe('gleich'), $summe('geaendert'), $summe('neu'), $lauf->wiedergabe);
    }
    if (!$lauf->ki_wiedergabe) return;
    $kiw = array_column($gesamt, 'ki_wiedergabe');
    printf("KI-WIEDERGABE: Prompt gleich wie aufgezeichnet %d, ungleich %d, nicht abspielbar %d (aus %s)\n",
        faelle_zaehlen($kiw, fn($k) => $k['prompt_gleich'] === true), faelle_zaehlen($kiw, fn($k) => $k['abspielbar'] && $k['prompt_gleich'] !== true),
        faelle_zaehlen($kiw, fn($k) => !$k['abspielbar']), $lauf->ki_ordner);
    foreach (array_unique(array_filter(array_column($kiw, 'warnung'))) as $warnung) {
        echo "KI-WIEDERGABE WARNUNG: $warnung\n";
    }
}

function schluss_zeigen(array $gesamt): void
{
    $schluss = array_filter(array_column($gesamt, 'schluss'), fn($s) => $s !== null);
    $fassung = fn(string $name) => faelle_zaehlen($schluss, fn($s) => $s['fassung'] === $name);
    printf("SCHLUSS: Zuordnung im 1. Versuch %d, im 2. Versuch %d, zusammengesetzt %d; zweiter Versuch nötig in %d von %d\n",
        $fassung('zuordnung1'), $fassung('zuordnung2'), $fassung('zusammengesetzt'), faelle_zaehlen($schluss, fn($s) => $s['zweiter_versuch']), count($schluss));
    printf("SERVER-BEFUNDE: %d von %d ohne Befund\n", faelle_zaehlen($gesamt, fn($g) => $g['ohne_server_befund']), faelle_zaehlen($gesamt, fn($g) => $g['fertiger_prompt']));
}

function kosten_zeigen(LaufEinstellungen $lauf, array $gesamt): void
{
    $summe = fn(string $feld) => array_sum(array_column($gesamt, $feld));
    $ki = $summe('ki_kosten_eur');
    $person = $summe('jugend_sim_kosten_eur');
    printf("GESAMT: KI %.2f Cent (davon %d Deutungen %.2f Cent, %d Zuordnungen %.2f Cent), Simulation %.2f Cent, zusammen %.2f Cent. Ergebnisse in %s\n",
        $ki * 100, $summe('deutungen'), $summe('deutung_kosten_eur') * 100, $summe('zuordnung_anfragen'), $summe('zuordnung_kosten_eur') * 100,
        $person * 100, ($ki + $person) * 100, $lauf->ergebnisordner);
}
