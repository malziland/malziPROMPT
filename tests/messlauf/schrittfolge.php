<?php
// Die Schritte der Seite in ihrer Reihenfolge (SCHRITTE, Entscheidung ablauf) und die Stelle, an der die Person gerade ist.

declare(strict_types=1);

final class Schrittfolge
{
    /**
     * Schritt => mehrere wählbar. Stichwort und Eckdaten kommen aus dem gewählten AUFGABE-Vorschlag, Inhalte bis WOZU aus Anfrage 2, FORM aus
     * Anfrage 3, PASST WENN aus Anfrage 4 (Entscheidung fragen, G7). „haengt“ ist seit Entscheidung fragen die eine Frage „Wobei brauchst du am meisten Hilfe?“
     * (früher „vorwissen“ und „haengt“), bei einer Entscheidung die Frage nach der Lage (Entscheidung entscheidung-und-material); derselbe Schritt wie auf der Seite, die
     * KI stellt die Frage.
     */
    public const MEHRERE = ['aufgabe' => false, 'stichwort' => false, 'eckdaten' => false, 'inhalte' => true, 'haengt' => true, 'wozu' => false,
        'form' => true, 'passt_wenn' => true];
    /** Schritte, bei denen Weiter ohne Wahl geht, mit der Beschriftung der Seite */
    public const LEER_GEHT = ['inhalte' => 'Die KI fragt zuerst, was drankommt', 'haengt' => ''];

    public int $i = 0;
    /** Nach einem Sprung zurück geht es dort weiter, wo die Person war; 0: kein Sprung */
    private int $rueck = 0;

    /** @return list<string> */
    public static function ids(): array
    {
        return array_keys(self::MEHRERE);
    }

    public function fertig(): bool
    {
        return $this->i >= count(self::MEHRERE);
    }

    public function id(): string
    {
        return self::ids()[$this->i];
    }

    public function weiter(): void
    {
        $this->i = max($this->i + 1, $this->rueck);
        $this->rueck = 0;
    }

    /** Zurück zu Schritt $ziel (Pflichtteil neu wählen); $beantwortet: der jetzige Schritt hat schon seine Antwort. */
    public function springen(int $ziel, bool $beantwortet): void
    {
        $this->rueck = max($this->rueck, $this->i + ($beantwortet ? 1 : 0));
        $this->i = $ziel;
    }
}
