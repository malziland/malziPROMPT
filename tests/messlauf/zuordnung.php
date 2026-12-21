<?php
// Schluss eines Falls wie web/api.php (Entscheidung sieben-bausteine): Rohfassung, zuordnung_ablauf() mit denselben Anfragen, Zeitgrenzen und zweiten Versuchen,
// Befunde und der fertige Prompt.

declare(strict_types=1);

final class Zuordnung
{
    public function __construct(private readonly LaufEinstellungen $lauf, private readonly Fallstand $stand, private readonly KiWiedergabe $wiedergabe)
    {
    }

    public function spielen(): void
    {
        $stand = $this->stand;
        $bau = $stand->bau;
        $roh_prompt = prompt_bauen($bau);
        foreach (prompt_luecken($roh_prompt) as $l) $stand->befunde[] = "Rohfassung unvollständig: $l";
        $stand->protokollieren(['wer' => 'Seite', 'text' => "ROHFASSUNG:\n$roh_prompt"]);
        $verlauf = $stand->verlauf;
        $idee = $verlauf[0]['content'];
        $kontext = implode(' ', [$idee, ...zuordnung_eingaben($bau)]);
        $sekunden = (require $this->lauf->wurzel . '/web/intern/einstellungen.vorlage.php')['ki_frist_schluss_s']; // Frist des Schlusses wie auf dem Server (Entscheidung ki-anbieter)
        $stand->schluss = zuordnung_ablauf($bau, $idee, $kontext, $this->fragen(...), microtime(true) + $sekunden,
            passt_angeboten($verlauf), vorschlaege_angeboten($verlauf)); // angetippte Prüfpunkte wörtlich (Entscheidung eckdaten-und-form), Getipptes muss ankommen (Entscheidung nichts-geht-verloren), wie web/api.php
        $this->festhalten($stand->schluss);
    }

    /** Eine Anfrage der Zuordnung in höchstens $sekunden, mit zweitem Versuch in der übrigen Zeit; für zuordnung_ablauf(). */
    private function fragen(string $art, array $nachrichten, int $sekunden): ?array
    {
        $sha = ki_anfrage_sha($this->lauf->system_zuordnen, $nachrichten, zuordnen_schema());
        $beginn = microtime(true);
        $r = $this->einmal($art, $nachrichten, $sha, $sekunden);
        if (ki_nochmal($r)) {
            $rest = $sekunden - (int)ceil(microtime(true) - $beginn + KI_PAUSE_S);
            if ($rest >= 2) {
                echo "  $art: {$r['fehler']}, zweiter Versuch\n";
                usleep((int)(KI_PAUSE_S * 1000000));
                $r = $this->einmal($art, $nachrichten, $sha, $rest);
            }
        }
        $dauer = microtime(true) - $beginn;
        $this->stand->zuordnungen++;
        $this->stand->warten_s += $dauer;
        $this->stand->ki_zeit_s += $dauer;
        if ($r['ok']) return $this->lesen($art, $r['antwort'], $sha, $dauer);
        echo "  $art: FEHLER {$r['fehler']}\n";
        $this->stand->protokollieren(['wer' => 'KI', 'teil' => $art, 'fehler' => $r['fehler']]);
        return null;
    }

    private function einmal(string $art, array $nachrichten, string $sha, int $sekunden): array
    {
        $lauf = $this->lauf;
        $schema = zuordnen_schema();
        if ($lauf->trocken) return schein_anfrage($nachrichten, $schema);
        if ($lauf->ki_wiedergabe && $lauf->ki_echt === '') return $this->wiedergabe->holen('zuordnung', $art, $sha);
        if ($lauf->ki_probe) { // ohne status: kein zweiter Versuch
            return ['ok' => false, 'fehler' => "Probe: ginge echt an Claude {$lauf->ki_einstellungen['claude_modell']}, nicht gesendet"];
        }
        return ki_anfrage($lauf->ki_schluessel, $lauf->system_zuordnen, $nachrichten, ZUORDNEN_AUSGABE_TOKEN, $schema, $lauf->ki_einstellungen, $sekunden, MISTRAL_TEMPERATUR);
    }

    private function lesen(string $art, array $a, string $sha, float $dauer): ?array
    {
        $ohne_kosten = $this->lauf->trocken || $this->lauf->ki_wiedergabe && $this->lauf->ki_echt === '';
        $kosten = $ohne_kosten ? 0.0 : lauf_kosten_eur($a['usage']);
        $this->stand->ki_kosten += $kosten;
        $this->stand->zuordnung_kosten += $kosten;
        $d = ($a['stop_reason'] ?? '') === 'end_turn' ? json_decode(antwort_text($a), true) : null;
        $this->stand->protokollieren(['wer' => 'KI', 'teil' => $art, 'dauer_s' => round($dauer, 2), 'kosten_eur' => $kosten, 'usage' => $a['usage'],
            'json' => $d, 'anfrage_sha256' => $sha]);
        echo '  ' . strtoupper($art) . ' (' . round($dauer, 1) . ' s, ' . number_format($kosten * 100, 3, ',', '') . " Cent)\n";
        return is_array($d) ? $d : null;
    }

    /** Welche Fassung gilt, mit allen Befunden, und der fertige Prompt. */
    private function festhalten(array $schluss): void
    {
        $stand = $this->stand;
        $prompt = $schluss['prompt'];
        $stand->prompt = $prompt;
        $stand->geschliffen = $schluss['fassung'] !== 'zusammengesetzt';
        foreach ($schluss['schritte'] as $schritt) {
            echo "ZUORDNUNG {$schritt['versuch']}: " . $this->urteil($schritt) . "\n";
        }
        echo "GILT: {$schluss['fassung']}\n";
        $stand->protokollieren(['wer' => 'Seite', 'text' => 'SCHLUSS: gilt ' . $schluss['fassung'], 'schritte' => $schluss['schritte']]);
        if (!$stand->geschliffen) $stand->befunde[] = 'Zuordnung verworfen, zusammengesetzte Fassung';
        foreach ($schluss['maengel'] as $m) $stand->befunde[] = 'Server-Befund: ' . $m;
        foreach (prompt_luecken($prompt) as $l) $stand->befunde[] = "Prompt unvollständig: $l";
        // Baustein-Konzept: jeder Inhalt in dem Baustein, dessen Zweck er erfüllt (konzept_maengel), in jeder Messung gezählt; die
        // Eckdaten-Sätze stehen im Baustein ihres Zwecks (Entscheidung fragen, G4; vorher Entscheidung ablauf)
        foreach (konzept_maengel($prompt) as $k) $stand->befunde[] = $k;
        $stand->fertig = true;
        $stand->protokollieren(['wer' => 'Seite', 'text' => "FERTIGER PROMPT:\n$prompt"]);
        echo "FERTIGER PROMPT:\n$prompt\n";
    }

    private function urteil(array $schritt): string
    {
        if (isset($schritt['ausgelassen'])) return 'ausgelassen (Zeit)';
        if (($schritt['server_maengel'] ?? []) !== []) return 'Server verwirft: ' . implode('; ', $schritt['server_maengel']);
        return 'Server ok' . (($schritt['befunde'] ?? []) === [] ? ', ohne Befund' : ', Befunde: ' . implode('; ', $schritt['befunde']));
    }
}
