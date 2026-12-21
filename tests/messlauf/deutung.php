<?php
// Eigene Eingaben wie auf der Seite (tests/eingabe.php): Eindeutiges sofort, alles andere deutet die KI (Entscheidung ablauf, im trockenen Lauf die
// Schein-KI) mit gleicher Anfrage, gleichem Format und gleicher Prüfung wie web/api.php; ohne gültige Deutung der Ersatz allein aus der Eingabe.

declare(strict_types=1);

// Name des Bausteins je Schritt, wie ihn die Seite im Ring zeigt (für die Erklärung bei einer Gegenfrage)
const BAUSTEIN = ['aufgabe' => 'AUFGABE', 'stichwort' => 'AUFGABE', 'inhalte' => 'HINTERGRUND', 'haengt' => 'HINTERGRUND', 'wozu' => 'WOZU', 'form' => 'FORM',
    'passt_wenn' => 'PASST WENN', 'beispiel' => 'BEISPIEL', 'eckdaten' => 'FORM'];

final class Deutung
{
    public function __construct(private readonly LaufEinstellungen $lauf, private readonly Fallstand $stand, private readonly KiWiedergabe $wiedergabe)
    {
    }

    /**
     * „selbst:“ ist auf jedem Bildschirm das Schreibfeld der Seite (G6): Ohne Knöpfe davor geht der Text wie getippt in eigene(); bei
     * Mehrfachwahl gelten angetippte Nummern davor zusätzlich (eigene() der Seite mit schonGewaehlt); bei Einzelwahl gilt eine angetippte
     * Nummer mit dem Getippten zusammen wie „1, …“ (Entscheidung nichts-geht-verloren). Das Präfix kommt nie in ein Feld des Baus.
     */
    public function selbst_eingabe(string $id, array $f, string $antwort, bool $mehr, array $zeig): array
    {
        $eingabe = $this->eingabe(...);
        ['knoepfe' => $vor, 'eigen' => $eigen] = selbst_teilen($antwort);
        if ($eigen === null) return $eingabe($id, $f, $antwort, $mehr, $zeig);
        if ($eigen === '') return $eingabe($id, $f, $vor, $mehr, $zeig);
        // Einzelwahl: ein angetippter Knopf und Getipptes zählen beide, wie auf der Seite (mitKnopf(), Entscheidung nichts-geht-verloren), nicht beim Blatt
        $n1 = !$mehr && $id !== 'beispiel' && $vor !== '' ? nummern_text($vor) : null;
        if ($n1 !== null && $n1['text'] === '' && count(array_unique($n1['nr'])) === 1 && trim((string)($f['vorschlaege'][$n1['nr'][0] - 1]['satz'] ?? '')) !== ''
            && eigener_text($eigen)) {
            return $eingabe($id, $f, $n1['nr'][0] . ', ' . $eigen, $mehr, $zeig);
        }
        $e = $eingabe($id, $f, $eigen, $mehr, $zeig);
        $nn = $mehr && $vor !== '' ? nummern_text($vor) : null;
        if ($nn === null || $nn['text'] !== '' || !isset($e['wert']) || !is_array($e['wert'])) return $e;
        $schon = array_values(array_filter(array_map(fn($n) => $f['vorschlaege'][$n - 1] ?? null, array_unique($nn['nr']))));
        $neu = array_values(array_filter(array_column($schon, 'satz'), fn($x) => !in_array($x, $e['wert'], true)));
        return ['wert' => [...$neu, ...$e['wert']],
            'zeig' => implode(', ', array_filter([...array_column($schon, 'knopf'), (string)$e['zeig']], fn($x) => $x !== ''))] + $e;
    }

    /** Eingabe wie die Seite: sofort, über die Deutung oder nach Muster. */
    private function eingabe(string $id, array $f, string $t, bool $mehr, array $zeig): array
    {
        $l = eingabe_lokal($id, $f, $t, $mehr);
        if (!isset($l['deuten'])) return $l + ['raus' => [], 'neu_waehlen' => []];
        $d = $this->deuten($id, $f, $l['deuten'], $zeig);
        $a = $d !== null ? deutung_anwenden($id, $f, $d, $mehr, $zeig, BAUSTEIN[$id]) : null;
        return $a ?? (eingabe_muster($f, $l['deuten'], $mehr, $l['nn']) + ['raus' => [], 'neu_waehlen' => []]);
    }

    private function deuten(string $id, array $f, string $t, array $zeig): ?array
    {
        $anfrage = $this->anfrage($id, $f, $t, $zeig);
        if (deuten_anfrage_pruefen($anfrage) !== null) return null;
        $nachrichten = [['role' => 'user', 'content' => deuten_eingabe($anfrage)]];
        $sha = ki_anfrage_sha($this->lauf->system_deuten, $nachrichten, deuten_schema($id));
        $beginn = microtime(true);
        $r = $this->senden($id, $nachrichten, $sha, $beginn);
        $this->stand->deutungen++;
        if ($r['ok']) return $this->pruefen($id, $anfrage, $r['antwort'], $sha);
        $ersatz = deutung_ersatz($anfrage); // wie web/api.php: Ersatz allein aus der Eingabe, gesäubert
        echo "  Deutung: FEHLER {$r['fehler']}, Ersatz aus der Eingabe\n";
        $this->stand->protokollieren(['wer' => 'Deutung', 'fehler' => $r['fehler'], 'ersatz' => $ersatz]);
        $this->stand->warten_s += microtime(true) - $beginn;
        return $ersatz;
    }

    /** Was die Seite zur Deutung schickt: Schritt, Frage, Vorschläge, bisher Gewähltes und die Eingabe. */
    private function anfrage(string $id, array $f, string $t, array $zeig): array
    {
        $schritte = array_keys(DEUTEN_SCHRITTE);
        $davor = array_slice($schritte, 0, array_search($id, $schritte, true));
        $kurz = fn(string $x) => mb_substr($x, 0, DEUTEN_MAX_TEXT);
        return ['schritt' => $id, 'frage' => $kurz($f['frage']),
            'vorschlaege' => array_map(fn($v) => ['knopf' => $kurz($v['knopf']), 'satz' => $kurz($v['satz'])], array_slice($f['vorschlaege'], 0, vorschlaege_hoechstens($id))),
            'gewaehlt' => array_map(fn($x) => mb_substr((string)$x, 0, 200), array_intersect_key($zeig, array_flip($davor))),
            'eingabe' => mb_substr($t, 0, DEUTEN_MAX_EINGABE)];
    }

    /** Wie web/api.php: nach einem Ausfall ein zweiter Versuch in der übrigen Zeit. */
    private function senden(string $id, array $nachrichten, string $sha, float $beginn): array
    {
        $schema = deuten_schema($id);
        $einmal = fn(int $s) => $this->lauf->trocken ? schein_anfrage($nachrichten, $schema)
            : ($this->lauf->ki_wiedergabe ? $this->wiedergabe->holen('deutung', $id, $sha)
            : ki_anfrage($this->lauf->ki_schluessel, $this->lauf->system_deuten, $nachrichten, DEUTEN_AUSGABE_TOKEN, $schema, $this->lauf->ki_einstellungen, $s, 0.0));
        $r = $einmal(DEUTEN_ZEIT_S);
        if (!ki_nochmal($r)) return $r;
        $rest = DEUTEN_ZEIT_S - (int)ceil(microtime(true) - $beginn + KI_PAUSE_S) - 1;
        if ($rest < 2) return $r;
        echo "  Deutung: {$r['fehler']}, zweiter Versuch\n";
        usleep((int)(KI_PAUSE_S * 1000000));
        return $einmal($rest);
    }

    private function pruefen(string $id, array $anfrage, array $a, string $sha): ?array
    {
        $kosten = $this->lauf->trocken || $this->lauf->ki_wiedergabe ? 0.0 : lauf_kosten_eur($a['usage']);
        $dauer = (float)$a['_dauer_s'];
        $this->stand->ki_kosten += $kosten;
        $this->stand->deutung_kosten += $kosten;
        $this->stand->ki_zeit_s += $dauer;
        $this->stand->warten_s += $dauer; // die Seite wartet auf die Deutung
        $d = ($a['stop_reason'] ?? '') === 'end_turn' ? json_decode(antwort_text($a), true) : null;
        $p = deutung_pruefen($d, $anfrage);
        $ersatz = is_array($p) ? null : deutung_ersatz($anfrage);
        $this->stand->protokollieren(['wer' => 'Deutung', 'schritt' => $id, 'dauer_s' => $dauer, 'kosten_eur' => $kosten, 'json' => $d, 'geprueft' => $p,
            'ersatz' => $ersatz, 'anfrage_sha256' => $sha]);
        echo "  Deutung ($dauer s, " . number_format($kosten * 100, 3, ',', '') . ' Cent): ' . (is_array($p) ? json_encode($p, JSON_UNESCAPED_UNICODE)
            : "verworfen ($p), " . ($ersatz !== null ? 'Ersatz aus der Eingabe: ' . json_encode($ersatz, JSON_UNESCAPED_UNICODE) : 'Muster')) . "\n";
        return is_array($p) ? $p : $ersatz;
    }
}
