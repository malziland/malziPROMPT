<?php
// Gewöhnlicher Schritt mit Vorschlägen der KI (AUFGABE, Inhalte, Hilfe-Frage, WOZU, FORM, PASST WENN): antippen oder selbst schreiben, mit
// Rücknahme früherer Angaben und Sprung zurück.

declare(strict_types=1);

final class Vorschlagsschritt
{
    private readonly string $id;
    private readonly bool $mehr;
    private readonly array $f;

    public function __construct(private readonly Fallstand $stand, private readonly Schrittfolge $folge, private readonly Person $person, private readonly Deutung $deutung)
    {
        $id = $folge->id();
        $this->id = $id;
        $this->mehr = Schrittfolge::MEHRERE[$id];
        $this->f = match ($id) {
            'aufgabe' => $stand->k1['aufgabe'],
            'form' => $stand->k3[$id],
            'passt_wenn' => $stand->k4[$id],
            default => $stand->k2[$id],
        };
    }

    /** false: die Person blieb ohne Antwort (Messabbruch), der Ablauf endet. */
    public function spielen(): bool
    {
        if ($this->entfaellt()) {
            $this->folge->weiter();
            return true;
        }
        for ($versuch = 1; $versuch <= 3; $versuch++) {
            $antwort = $this->fragen($versuch);
            if ($antwort === null) return false;
            if ($this->uebernehmen($this->lesen($antwort))) return true;
        }
        $this->ohne_antwort();
        return true;
    }

    /** Schritt ohne Frage, wie auf der Seite. */
    private function entfaellt(): bool
    {
        $id = $this->id;
        $f = $this->f;
        $stand = $this->stand;
        // eindeutige Idee (Entscheidung fragen): AUFGABE-Frage leer mit genau einem Vorschlag, den die Seite ohne Wahl nimmt (aufgabeFest() der Seite)
        $fest = $id === 'aufgabe' ? aufgabe_fest($f) : null;
        if ($fest !== null) {
            echo "[aufgabe] entfällt, übernommen: {$fest['knopf']}\n";
            $stand->protokollieren(['wer' => 'Seite', 'schritt' => $id, 'text' => 'entfällt (Idee eindeutig, AUFGABE ohne Wahl übernommen): ' . $fest['knopf']]);
            $stand->waehlen($id, $fest['satz'], $fest['knopf']);
            $stand->aufgabe_nr = 0;
            return true;
        }
        // die KI liefert keine Frage, oder der Inhalte-Schritt wiederholt die Frage der Lücke (Entscheidung eckdaten-und-form, N2): der Schritt entfällt wie auf der Seite (leerWert())
        if (trim((string)($f['frage'] ?? '')) === '' || $id === 'inhalte' && fragen_gleich((string)$f['frage'], $stand->luecke_frage())) {
            echo "[$id] entfällt\n";
            $stand->protokollieren(['wer' => 'Seite', 'schritt' => $id, 'text' => 'entfällt (keine Frage)']);
            $stand->waehlen($id, $id === 'wozu' ? trim((string)($f['schon'] ?? '')) : [], '');
            return true;
        }
        return false;
    }

    /** Zeigt den Bildschirm; Antwort der Person oder null. */
    private function fragen(int $versuch): ?string
    {
        $id = $this->id;
        $stand = $this->stand;
        $f = $this->f;
        if ($id === 'haengt' && !anfang_passt((string)$stand->fall['erste_eingabe'], (string)($stand->wahl['aufgabe'] ?? ''))) {
            $f['vorschlaege'] = array_slice($f['vorschlaege'], 0, VORSCHLAEGE_ANZAHL); // ausgeblendet wie auf der Seite (Entscheidung fragen)
        }
        if ($id === 'haengt') { // wie abgewaehlt() der Seite (Entscheidung fragen); die Nummern bleiben
            $weg = abgewaehlte_sachen(array_column($f['vorschlaege'], 'knopf'), array_column($stand->k2['inhalte']['vorschlaege'] ?? [], 'knopf'), (array)($stand->wahl['inhalte'] ?? []),
                $stand->fall['erste_eingabe'] . ' ' . ($stand->wahl['aufgabe'] ?? ''));
            $f['vorschlaege'] = array_diff_key($f['vorschlaege'], array_flip($weg));
        }
        $bild = bildschirm($f, $this->mehr, $stand->hinweis, false, isset(Schrittfolge::LEER_GEHT[$id]));
        $knoepfe = array_map(fn($v) => (string)$v['knopf'], $this->f['vorschlaege']);
        $fix = $versuch === 1 && !array_key_exists($id, $stand->wahl) ? ($stand->fall['fix'][$id] ?? null) : null;
        $antwort = $this->person->antworten($id, $bild, $knoepfe, $stand->schnell ? 'egal' : null, $fix, $this->mehr ? '1 und 3' : '1');
        if ($antwort === null) return null;
        $this->person->festhalten($id, $bild, $knoepfe, $antwort, '1');
        $this->person->zeigen($id, $this->f['frage'], $antwort);
        return $antwort;
    }

    /** Was die Seite aus der Antwort macht (eingabe_lokal(), deutung_anwenden() in tests/eingabe.php). */
    private function lesen(string $antwort): array
    {
        $id = $this->id; $f = $this->f; $mehr = $this->mehr;
        $zeig = $this->stand->zeig;
        $leer_geht = Schrittfolge::LEER_GEHT;
        $selbst_eingabe = $this->deutung->selbst_eingabe(...);
        // „weiter“ ist der Weiter-Knopf ohne Wahl (nur, wo leer geht); sonst wie auf der Seite
        $e = isset($leer_geht[$id]) && preg_match('/^\s*weiter[.!]?\s*$/iu', $antwort)
            ? ['wert' => [], 'zeig' => $leer_geht[$id], 'hinweis' => '', 'schnell' => false, 'nr' => null, 'raus' => [], 'neu_waehlen' => []]
            : $selbst_eingabe($id, $f, $antwort, $mehr, $zeig);
        // so gelesen, wie es auf der Seite ankommt (bei „bleib“ derselbe Bildschirm mit Hinweis, nichts übernommen); Weiter ohne Wahl
        // ist übersprungen (''), nie die Beschriftung der Seite („Die KI fragt zuerst, was drankommt“), sonst stünde sie im Teil-A-Bogen
        // als selbst getippt (Prüfrunde 3, R3-6)
        $this->stand->gelesen(isset($e['bleib']) ? null : (($e['wert'] === [] || $e['wert'] === '') ? '' : $e['zeig']));
        return $e;
    }

    /** Wirkung der Antwort auf den Stand; false: derselbe Bildschirm noch einmal, mit Hinweis. */
    private function uebernehmen(array $e): bool
    {
        $stand = $this->stand;
        $sprung = $this->zuruecknehmen($e['raus'], $e['neu_waehlen']);
        if (isset($e['bleib'])) {
            $stand->hinweis = $e['bleib'];
            echo "  Seite: {$e['bleib']}\n";
            if ($sprung !== null) $this->folge->springen($sprung, false);
            return $sprung !== null;
        }
        $stand->waehlen($this->id, $e['wert'], $e['zeig']);
        $stand->hinweis = $e['hinweis'];
        $stand->schnell = $stand->schnell || $e['schnell'];
        if ($this->id === 'aufgabe') $stand->aufgabe_nr = $e['nr'] ?? null; // Kennung des Vorschlags; eigener oder abgewandelter Text: keine
        echo '  -> ' . (is_array($e['wert']) ? implode(' | ', $e['wert']) : $e['wert']) . "\n";
        if ($sprung !== null) $this->folge->springen($sprung, true);
        else $this->folge->weiter();
        return true;
    }

    /** Rücknahmen wie auf der Seite: freiwillige Teile werden leer, Pflichtteile neu gewählt. Rückgabe: der früheste davon oder null. */
    private function zuruecknehmen(array $raus, array $neu_waehlen): ?int
    {
        $stand = $this->stand;
        foreach ($raus as $r) {
            $stand->waehlen($r, in_array($r, ['inhalte', 'haengt', 'passt_wenn'], true) ? [] : '', '');
        }
        $sprung = null;
        foreach ($neu_waehlen as $r) {
            unset($stand->wahl[$r], $stand->zeig[$r]);
            $sprung = min($sprung ?? PHP_INT_MAX, (int)array_search($r, Schrittfolge::ids(), true));
            if ($r === 'aufgabe') $stand->aufgabe_vergessen();
        }
        $alle = implode(', ', [...$raus, ...$neu_waehlen]);
        if ($raus !== [] || $neu_waehlen !== []) {
            echo "  Rücknahme: $alle\n";
            $stand->protokollieren(['wer' => 'Seite', 'text' => "RÜCKNAHME: $alle"]);
        }
        return $sprung;
    }

    private function ohne_antwort(): void
    {
        $id = $this->id;
        if (!array_key_exists($id, $this->stand->wahl)) {
            $this->stand->befunde[] = "Schritt $id nach 3 Versuchen ohne Antwort";
            $this->stand->wahl[$id] = in_array($id, ['inhalte', 'haengt', 'passt_wenn'], true) ? [] : '';
        }
        $this->folge->weiter();
    }
}
