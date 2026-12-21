<?php
// Anfragen 1 bis 4 zur richtigen Zeit im Ablauf, wie die Seite sie stellt, und die Wartezeit, die man auf der Seite spürt.

declare(strict_types=1);

final class Anfragen
{
    private float $dauer1 = 0.0;
    private bool $erste_anfrage2 = true;
    private float $warten_inhalte = 0.0;

    public function __construct(private readonly Fallstand $stand, private readonly BaukastenKi $ki)
    {
    }

    /** Anfrage 1: die Idee. false: keine brauchbare Antwort. */
    public function idee(string $eingabe): bool
    {
        $r = $this->fragen([], $eingabe);
        if ($r === null) return false;
        $this->dauer1 = $r['dauer'];
        $this->stand->k1 = $r['daten'];
        $this->stand->hinweis = $r['daten']['hinweis'];
        return true;
    }

    /** Stellt vor Schritt $i die Anfragen, die er braucht (Nummern aus $ids). false: eine blieb ohne brauchbare Antwort, der Ablauf endet. */
    public function bis_schritt(int $i, array $ids): bool
    {
        $stand = $this->stand;
        // Anfrage 2, Teil „inhalte“ nach dem Stichwort (neu nach Rücknahme der AUFGABE); bei eigener AUFGABE gleich nach ihr, mit Fakten.
        // Teil „lage“ nach den Eckdaten (Entscheidung fragen)
        $eigene = $stand->eigene_aufgabe();
        $faellig = $i >= array_search('eckdaten', $ids, true) || $eigene && $i > array_search('aufgabe', $ids, true);
        if ($faellig && $stand->k2 === null && !$this->anfrage2_inhalte($eigene)) return false;
        if ($i > array_search('eckdaten', $ids, true) && !isset($stand->k2['wozu']) && !$this->anfrage2_lage()) return false;
        $text = text3($stand->wahl, $stand->eigene_aufgabe() ? $stand->fakt('luecke') : null, eckdaten_fragen_seite($stand->fakt('eckdaten')));
        // Anfrage 3, sichtbar vor FORM; neu, wenn sich eine Antwort geändert hat
        if ($i >= array_search('form', $ids, true) && ($stand->k3 === null || $text !== $stand->k3_text) && !$this->anfrage3($text)) return false;
        $k4 = $stand->k4;
        $k4_text = $stand->k4_text;
        $wahl = $stand->wahl;
        if ($i >= array_search('passt_wenn', $ids, true) && ($k4 === null || text4($wahl) !== $k4_text)) { // Anfrage 4 nach der FORM-Wahl (Entscheidung fragen, G7)
            return $this->anfrage4(text4($wahl));
        }
        return true;
    }

    /** Hängt die Nachricht an den Verlauf, fragt und hängt bei Erfolg die Antwort an. */
    private function fragen(array $verlauf, string $text): ?array
    {
        $verlauf[] = ['role' => 'user', 'content' => $text];
        $this->stand->verlauf = $verlauf;
        $r = $this->ki->fragen($verlauf);
        if ($r !== null) $this->stand->verlauf[] = ['role' => 'assistant', 'content' => $r['inhalt']];
        return $r;
    }

    private function anfrage2_inhalte(bool $eigene): bool
    {
        $stand = $this->stand;
        $stand->verlauf = array_slice($stand->verlauf, 0, 2);
        $verlauf = [...$stand->verlauf, ['role' => 'user', 'content' => mb_substr(text2($stand->wahl, $eigene ? null : $stand->fakt('luecke')), 0, 1500)]];
        echo '--- Anfrage 2, Teil inhalte (im Hintergrund' . ($eigene ? ', mit Fakten zur eigenen AUFGABE' : '') . ") ---\n";
        $inhalte = $this->ki->fragen($verlauf, 'inhalte', $eigene);
        if ($inhalte === null) return false;
        $stand->k2 = $inhalte['daten'];
        $stand->k3 = null;
        $stand->k3_text = '';
        $stand->k4 = null;
        $stand->k4_text = '';
        $this->warten_inhalte = $this->wartezeit_inhalte($inhalte['dauer'], $eigene);
        $stand->warten_s += $this->warten_inhalte;
        $this->erste_anfrage2 = false;
        return true;
    }

    private function anfrage2_lage(): bool
    {
        $stand = $this->stand;
        $verlauf = array_slice($stand->verlauf, 0, 2);
        $verlauf[] = ['role' => 'user', 'content' => mb_substr(text2($stand->wahl, $stand->fakt('luecke'), true), 0, 1500)];
        echo "--- Anfrage 2, Teil lage (im Hintergrund, mit den Eckdaten) ---\n";
        $lage = $this->ki->fragen($verlauf, 'lage');
        if ($lage === null) return false;
        $stand->k2 = [...$stand->k2, ...$lage['daten']];
        $stand->verlauf = [...$verlauf, ['role' => 'assistant', 'content' => $lage['inhalt']]]; // wie die Seite: der Teil „lage“ steht im Verlauf und unter dem Siegel
        // sie läuft, während die Person auf „inhalte“ wartet und den Bildschirm Inhalte liest
        $warten = max(0.0, $lage['dauer'] - ($stand->eigene_aufgabe() ? 0.0 : $this->warten_inhalte) - BILDSCHIRM_S);
        printf("  Wartezeit Anfrage 2: lage %.1f s\n", $warten);
        $stand->warten_s += $warten;
        return true;
    }

    /**
     * Spürbare Wartezeit wie auf der Seite: Anfrage 1 ganz, „inhalte“ nach der Eckdaten-Seite (wenn es sie gibt, mindestens BILDSCHIRM_S).
     * Eine neue Anfrage 2 nach Rücknahme der AUFGABE zählt ganz, ebenso die zur eigenen AUFGABE: Die Seite wartet dort gleich auf sie.
     */
    private function wartezeit_inhalte(float $inhalte, bool $eigene): float
    {
        if (!$this->erste_anfrage2) return $inhalte;
        $warten = $eigene ? $inhalte : max(0.0, $inhalte - ($this->stand->fakt('eckdaten') !== null ? BILDSCHIRM_S : 0));
        printf("  Wartezeit Anfrage 2: inhalte %.1f s\n", $warten);
        return $this->dauer1 + $warten;
    }

    private function anfrage3(string $text): bool
    {
        $stand = $this->stand;
        $stand->k3_text = $text;
        echo "--- Anfrage 3 (FORM) ---\n";
        $r = $this->fragen(array_slice($stand->verlauf, 0, 4), mb_substr($text, 0, 1500));
        if ($r === null) return false;
        $stand->k3 = $r['daten'];
        $stand->k4 = null;
        $stand->k4_text = '';
        foreach (['form', 'passt_wenn', 'umfang'] as $id) {
            unset($stand->wahl[$id], $stand->zeig[$id]);
        }
        $stand->warten_s += $r['dauer']; // die Seite wartet mit der Wartekarte
        return true;
    }

    private function anfrage4(string $text): bool
    {
        $stand = $this->stand;
        $stand->k4_text = $text;
        $verlauf = $stand->verlauf;
        $verlauf = array_slice($verlauf, 0, 6);
        echo "--- Anfrage 4 (PASST WENN zur gewählten FORM) ---\n";
        $r = $this->fragen($verlauf, mb_substr($text, 0, 1500));
        if ($r === null) return false;
        $stand->k4 = $r['daten'];
        unset($stand->wahl['passt_wenn'], $stand->zeig['passt_wenn']);
        $stand->warten_s += $r['dauer']; // die Seite wartet mit der Wartekarte
        return true;
    }
}
