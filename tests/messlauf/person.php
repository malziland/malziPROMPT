<?php
// Die simulierte Person eines Falls: antwortet auf jeden Bildschirm, fest vorgegeben, aus einer Wiedergabe, trocken oder frisch simuliert.

declare(strict_types=1);

final class Person
{
    /** Gespräch der Person: Bildschirme und ihre Antworten */
    private array $verlauf = [];
    private string $herkunft = '';

    public function __construct(private readonly LaufEinstellungen $lauf, private readonly Fallstand $stand, public readonly PersonWiedergabe $wiedergabe)
    {
    }

    /**
     * Antwort auf einen Bildschirm, in dieser Reihenfolge: $schnell (die Person will fertig werden), $fix (der Fall gibt sie vor),
     * Wiedergabe, $trocken (Schein-KI), sonst simuliert. null: keine Antwort, der Fall ist ein Messabbruch.
     */
    public function antworten(string $schritt, string $bild, array $knoepfe, ?string $schnell, ?string $fix, string $trocken): ?string
    {
        $alt = $this->wiedergabe->holen($schritt);
        if ($schnell !== null) return $this->von('schnell', $schnell);
        if ($fix !== null) return $this->von('fix', $fix);
        $alte = $this->wiedergabe->an ? $this->wiedergabe->uebertragen($schritt, $alt, $knoepfe) : null;
        if ($alte !== null) return $this->von($this->wiedergabe->herkunft, $alte);
        if ($this->lauf->trocken) return $this->von('trocken', $trocken);
        return $this->von('simuliert', $this->simulieren($bild));
    }

    private function von(string $herkunft, ?string $antwort): ?string
    {
        $this->herkunft = $herkunft;
        return $antwort;
    }

    /** Bildschirm und Antwort im Gespräch der Person und im Protokoll; $leer steht im Gespräch für eine leere Antwort. */
    public function festhalten(string $schritt, string $bild, array $knoepfe, string $antwort, string $leer): void
    {
        $this->erinnern($bild, $antwort !== '' ? $antwort : $leer);
        $this->stand->protokollieren(['wer' => 'Seite', 'schritt' => $schritt, 'bildschirm' => $bild, 'knoepfe' => $knoepfe]);
        $this->stand->protokollieren(['wer' => 'Jugendliche/r', 'text' => $antwort, 'herkunft' => $this->herkunft]);
    }

    public function erinnern(string $bild, string $antwort): void
    {
        $this->verlauf[] = ['role' => 'user', 'content' => $bild];
        $this->verlauf[] = ['role' => 'assistant', 'content' => $antwort];
    }

    /** Frage und Antwort auf der Ausgabe, bei einer Wiedergabe mit Herkunft. */
    public function zeigen(string $schritt, string $frage, string $antwort): void
    {
        echo "[$schritt] $frage\n  J: $antwort" . ($this->wiedergabe->an ? " ($this->herkunft)" : '') . "\n";
    }

    /**
     * Bricht die Simulation ab oder kommt keine Antwort (leer: Das Modell hat die Token-Grenze beim Nachdenken verbraucht, etwa bei einem
     * Sonderauftrag „viele Tippfehler“ gegen „nur antippen“), bis zu zweimal nach kurzer Pause neu fragen, mit doppelter Grenze; sonst ist
     * der Fall ein Messabbruch. Jeder Versuch kostet und wird gezählt.
     */
    private function simulieren(string $bild): ?string
    {
        // KI-Wiedergabe: ein Bildschirm ohne passende alte Antwort hieße frisch simulieren (Kosten, Zufall); der Fall ist nicht abspielbar
        if ($this->lauf->ki_wiedergabe) {
            throw new KiWiedergabeAbbruch('Person: Bildschirm „' . mb_substr(strtok($bild, "\n") ?: '', 0, 80) . '“ ohne passende Antwort in der Aufzeichnung');
        }
        $verlauf = [...$this->verlauf, ['role' => 'user', 'content' => $bild]];
        $fehler = '';
        for ($versuch = 0; $versuch <= 2; $versuch++) {
            if ($versuch > 0) { echo "  Simulation: $fehler, neuer Versuch $versuch\n"; usleep((int)(KI_PAUSE_S * 1000000)); }
            $r = ki_anfrage($this->lauf->person_schluessel, jugend_system($this->stand->fall), $verlauf, 3000 * 2 ** $versuch, null,
                ['mistral_modell' => 'mistral-large-latest', 'mistral_denken' => 'low', 'mistral_eu' => true],
                temperatur: 0.3, rolle: 'person'); // die simulierte Person bleibt bei 0,3 wie in allen früheren Läufen
            if (!$r['ok']) { $fehler = $r['fehler']; continue; }
            $a = $r['antwort'];
            $this->stand->person_kosten += lauf_kosten_eur($a['usage']);
            $text = trim(antwort_text($a));
            if ($text !== '' && $a['stop_reason'] === 'end_turn') return $text;
            $fehler = "keine Antwort ({$a['stop_reason']}, {$a['usage']['ausgabe']} Token)";
        }
        echo "FEHLER Jugend: $fehler, MESSABBRUCH\n";
        $this->stand->protokollieren(['wer' => 'FEHLER', 'text' => "Simulation: $fehler"]);
        $this->stand->abbrechen("Simulation: $fehler");
        return null;
    }
}
