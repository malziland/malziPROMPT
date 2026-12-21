<?php
// Wiedergabe eines früheren Laufs in einem Fall: die Antworten der Person (tests/wiedergabe.php) und der KI (tests/ki_wiedergabe.php).

declare(strict_types=1);

/**
 * Alte Antworten der Person je Schritt: Jeder gezeigte Bildschirm verbraucht die nächste alte Antwort seines Schritts, auch wenn 'fix'
 * oder „schnell“ antwortet, damit die Reihenfolge zum alten Lauf passt.
 */
final class PersonWiedergabe
{
    /** Schritte nach Art der Antwort */
    public array $zahl = ['gleich' => 0, 'geaendert' => 0, 'neu' => 0];
    public string $herkunft = '';

    public function __construct(public readonly bool $an, private array $antworten)
    {
    }

    public function holen(string $schritt): ?array
    {
        return ($this->antworten[$schritt] ?? []) === [] ? null : array_shift($this->antworten[$schritt]);
    }

    /** Alte Antwort auf den jetzigen Bildschirm übertragen; null: frisch simulieren. */
    public function uebertragen(string $schritt, ?array $alt, array $knoepfe): ?string
    {
        if ($alt === null) { // den Schritt gab es im alten Lauf (so oft) nicht
            $this->zahl['neu']++;
            return null;
        }
        $u = wiedergabe_antwort($schritt, $alt['text'], $alt['knoepfe'], $knoepfe);
        if ($u === null) { // Bildschirm geändert
            $this->zahl['geaendert']++;
            return null;
        }
        $this->zahl[$u['art']]++;
        $this->herkunft = 'wiedergabe: ' . $u['art'];
        return $u['text'];
    }
}

/** Aufgezeichnete Antworten der KI als Schlange: Jede Anfrage nimmt die nächste, wenn Art und Teil passen. */
final class KiWiedergabe
{
    /** Warum der Fall nicht abspielbar ist; leer: abspielbar */
    public string $grund = '';

    /** $w: Aufzeichnung des Falls (ki_wiedergabe_laden()) */
    public function __construct(public readonly bool $an, private array $w)
    {
        $this->w += ['schlange' => [], 'anzahl' => 0, 'claude' => false, 'trocken' => false, 'fehler' => '', 'warnung' => '', 'prompt' => null];
    }

    /** Nächste aufgezeichnete Antwort; KiWiedergabeAbbruch, wenn der Server anders fragt als aufgezeichnet. */
    public function holen(string $art, string $teil, string $sha): array
    {
        return ki_wiedergabe_holen($this->w, $art, $teil, $sha);
    }

    /** Fehler in der Aufzeichnung: der Fall ist von Anfang an nicht abspielbar. */
    public function beginn_pruefen(): void
    {
        if ($this->an && $this->w['fehler'] !== '') throw new KiWiedergabeAbbruch($this->w['fehler']);
    }

    /** Weniger Anfragen als aufgezeichnet: der Server hat anders gefragt. */
    public function ende_pruefen(): void
    {
        if (!$this->an || $this->w['schlange'] === []) return;
        $e = $this->w['schlange'][0];
        throw new KiWiedergabeAbbruch(count($this->w['schlange']) . ' aufgezeichnete Antworten nicht abgefragt, zuerst ' . $e['art'] . ($e['teil'] !== '' ? " ({$e['teil']})" : ''));
    }

    /** Die Aufzeichnung kam von Claude (festes Format der Anfragen, Entscheidung aufbau). */
    public function von_claude(): bool
    {
        return $this->w['claude'];
    }

    /** Die Aufzeichnung kam aus der Schein-KI: dort fragt der Lauf nie nach. */
    public function von_schein_ki(): bool
    {
        return $this->an && $this->w['trocken'];
    }

    public function warnung(): string
    {
        return $this->w['warnung'];
    }

    public function anzahl(): int
    {
        return $this->w['anzahl'];
    }

    /** Fertiger Prompt der Aufzeichnung; null: keiner oder nicht vergleichbar. */
    public function prompt(): ?string
    {
        return $this->w['prompt'];
    }
}
