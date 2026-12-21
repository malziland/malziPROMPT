<?php
// Stand eines Falls: was gewählt ist, die Antworten der KI, Protokoll, Befunde, Kosten, Wartezeit und Abbruch.

declare(strict_types=1);

final class Fallstand
{
    /** @var list<array> Protokoll in der Reihenfolge des Ablaufs (steht im Ergebnis) */
    public array $protokoll = [];
    /** @var list<string> */
    public array $befunde = [];

    public float $ki_kosten = 0.0;
    public float $person_kosten = 0.0;
    public float $deutung_kosten = 0.0;
    public float $zuordnung_kosten = 0.0;
    public int $deutungen = 0;
    public int $zuordnungen = 0;
    /** Spürbare Wartezeit wie auf der Seite und reine Rechenzeit der KI, in Sekunden */
    public float $warten_s = 0.0;
    public float $ki_zeit_s = 0.0;

    public bool $messabbruch = false;
    public string $abbruch_grund = '';
    public string $klasse = '';

    /** Gespräch mit der Baukasten-KI, wie die Seite es schickt */
    public array $verlauf = [];
    /** Gewählte Werte je Schritt und ihr Anzeigetext */
    public array $wahl = [];
    public array $zeig = [];
    public string $hinweis = '';
    /** „fertig“ getippt: der Rest läuft mit den ersten Vorschlägen */
    public bool $schnell = false;

    /** Antworten auf Anfrage 1 bis 4; $k3_text und $k4_text: Text, mit dem Anfrage 3 und 4 gestellt wurden */
    public ?array $k1 = null;
    public ?array $k2 = null;
    public ?array $k3 = null;
    public ?array $k4 = null;
    public string $k3_text = '';
    public string $k4_text = '';
    /** Kennung des gewählten AUFGABE-Vorschlags (Index ab 0), null bei eigenem oder abgewandeltem Text */
    public ?int $aufgabe_nr = null;

    /** Ergebnis von zuordnung_ablauf(), was hineinging (wie bauen() der Seite) und der fertige Prompt */
    public ?array $schluss = null;
    public array $bau = [];
    public string $prompt = '';
    public bool $geschliffen = false;
    public bool $fertig = false;

    public function __construct(public readonly int $nr, public readonly array $fall)
    {
    }

    public function protokollieren(array $eintrag): void
    {
        $this->protokoll[] = $eintrag;
    }

    /** So gelesen, wie es auf der Seite ankommt (Teil-A-Bogen, eine Lesart); steht beim letzten Eintrag des Protokolls. */
    public function gelesen(?string $text): void
    {
        $this->protokoll[count($this->protokoll) - 1]['gelesen'] = $text;
    }

    /** Messabbruch: kein Prompt, getrennt gezählt; das Werkzeug hat nichts falsch gemacht. */
    public function abbrechen(string $grund): void
    {
        $this->messabbruch = true;
        $this->abbruch_grund = $grund;
    }

    /** Wahl eines Schritts und ihr Anzeigetext. */
    public function waehlen(string $id, mixed $wert, string $zeig): void
    {
        $this->wahl[$id] = $wert;
        $this->zeig[$id] = $zeig;
    }

    /** Antworten verwerfen, die an der AUFGABE hängen: Stichwort, Eckdaten und alles danach. */
    public function aufgabe_vergessen(): void
    {
        $this->k2 = null;
        $this->k3 = null;
        $this->k4 = null;
        $this->aufgabe_nr = null;
    }

    public function eigene_aufgabe(): bool
    {
        $aufgabe = $this->wahl['aufgabe'] ?? null;
        return $this->aufgabe_nr === null && is_string($aufgabe) && $aufgabe !== '';
    }

    /**
     * Lücke oder Eckdaten zur AUFGABE wie fakt() der Seite: beim gewählten Vorschlag über seine Kennung (aufgabe_fakt()), nicht über
     * den Text; bei selbst geschriebener AUFGABE aus dem Teil „inhalte“ von Anfrage 2 (Entscheidung ablauf).
     */
    public function fakt(string $name): ?array
    {
        if (!$this->eigene_aufgabe()) return aufgabe_fakt($this->k1, $this->aufgabe_nr, $name);
        return is_array($this->k2[$name] ?? null) ? $this->k2[$name] : null;
    }

    /** Frage der Lücke zur AUFGABE, '' ohne Lücke. */
    public function luecke_frage(): string
    {
        return (string)($this->fakt('luecke')['frage'] ?? '');
    }
}
