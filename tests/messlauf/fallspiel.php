<?php
// Ein Fall von der Klassenwahl bis zum fertigen Prompt, im Ablauf der Seite (web/seite/programm/, Entscheidungen ablauf, fragen):
// Klassenwahl -> Idee -> Anfrage 1 (mit der Klasse, ki_verlauf(); je AUFGABE-Vorschlag Lücke und Eckdaten) -> AUFGABE -> Pflicht-Stichwort
// (nur bei Lücke) -> Anfrage 2 im Hintergrund in zwei gleichzeitigen Teilen „inhalte“ und „lage“ (Entscheidung ablauf) -> Eckdaten -> Inhalte ->
// „Wobei brauchst du am meisten Hilfe?“ (entfällt ohne Frage, Entscheidung fragen) -> WOZU (entfällt, wenn schon feststeht) -> Anfrage 3 (sichtbar:
// Umfang, nur ohne Größenfrage der Eckdaten, und FORM) -> FORM (mehrere wählbar) -> Anfrage 4 (sichtbar: PASST WENN zur gewählten FORM) ->
// PASST WENN -> Vorbild -> Abschlussfrage (Entscheidung fragen) -> Zuordnung (Entscheidung sieben-bausteine).

declare(strict_types=1);

const BILDSCHIRME_MAX = 30;

final class Fallspiel
{
    public readonly Fallstand $stand;
    public readonly PersonWiedergabe $person_wiedergabe;
    public readonly KiWiedergabe $ki_wiedergabe;
    private readonly Person $person;
    private readonly Deutung $deutung;
    private readonly Anfragen $anfragen;
    private readonly Schrittfolge $folge;

    public function __construct(private readonly LaufEinstellungen $lauf, int $nr)
    {
        $this->stand = new Fallstand($nr, $lauf->faelle[$nr]);
        $this->person_wiedergabe = new PersonWiedergabe($lauf->wiedergabe !== '', $lauf->person_antworten[$nr] ?? []);
        $this->ki_wiedergabe = new KiWiedergabe($lauf->ki_wiedergabe, $lauf->ki_antworten[$nr] ?? []);
        $this->person = new Person($lauf, $this->stand, $this->person_wiedergabe);
        $this->deutung = new Deutung($lauf, $this->stand, $this->ki_wiedergabe);
        $this->anfragen = new Anfragen($this->stand, new BaukastenKi($lauf, $this->stand, $this->ki_wiedergabe));
        $this->folge = new Schrittfolge();
    }

    /** Spielt den Fall; KiWiedergabeAbbruch beendet ihn als „nicht abspielbar“. */
    public function spielen(): void
    {
        $stand = $this->stand;
        echo "=== Fall $stand->nr: {$stand->fall['titel']} ===\n";
        if ($this->lauf->wiedergabe !== '' && !isset($this->lauf->person_antworten[$stand->nr])) {
            echo "  Wiedergabe: Fall $stand->nr fehlt in {$this->lauf->wiedergabe}, alle Schritte neu simuliert\n";
        }
        if ($this->ki_wiedergabe->warnung() !== '') echo "  KI-Wiedergabe WARNUNG: {$this->ki_wiedergabe->warnung()}\n";
        try {
            $this->ki_wiedergabe->beginn_pruefen();
            $this->ablaufen();
            $this->ki_wiedergabe->ende_pruefen();
        } catch (KiWiedergabeAbbruch $x) {
            $this->ki_wiedergabe->grund = $x->getMessage();
            $stand->fertig = false;
            $stand->abbrechen("KI-Wiedergabe nicht abspielbar: {$x->getMessage()}");
            echo "NICHT ABSPIELBAR: {$x->getMessage()}\n";
            $stand->protokollieren(['wer' => 'FEHLER', 'text' => $stand->abbruch_grund]);
        }
        if ($stand->warten_s > 120) $stand->befunde[] = 'Wartezeit über 2 Minuten';
    }

    private function ablaufen(): void
    {
        $stand = $this->stand;
        klassenwahl_spielen($stand, $this->person);
        if ($stand->messabbruch || !$this->idee()) return;
        $this->schritte();
        foreach (['aufgabe', 'wozu', 'form'] as $pflicht) {
            $stand->wahl[$pflicht] ??= '';
        }
        $stand->waehlen('ergaenzung', '', '');
        if (!$stand->k2 || $stand->messabbruch) return;
        abschlussfrage_spielen($stand, $this->person, $this->lauf->abschlussfrage);
        if ($stand->messabbruch) return;
        $stand->bau = bau_zusammenstellen($stand);
        (new Zuordnung($this->lauf, $stand, $this->ki_wiedergabe))->spielen();
    }

    private function idee(): bool
    {
        $idee = $this->stand->fall['erste_eingabe'];
        $this->person->erinnern('(Jetzt fragt das Werkzeug: Was brauchst du? Schreib, was du brauchst.)', $idee);
        echo "J: $idee\n";
        $this->stand->protokollieren(['wer' => 'Jugendliche/r', 'text' => $idee]);
        return $this->anfragen->idee($idee);
    }

    /** Alle Schritte von der AUFGABE bis PASST WENN; endet früher, wenn eine Anfrage oder die Person ohne Antwort bleibt. */
    private function schritte(): void
    {
        for ($runde = 1; !$this->folge->fertig(); $runde++) {
            if ($runde > BILDSCHIRME_MAX) {
                $this->stand->befunde[] = 'Ablauf nach ' . BILDSCHIRME_MAX . ' Bildschirmen abgebrochen';
                return;
            }
            if (!$this->anfragen->bis_schritt($this->folge->i, Schrittfolge::ids()) || !$this->schritt($this->folge->id())) return;
        }
    }

    private function schritt(string $id): bool
    {
        $stand = $this->stand;
        if ($id === 'eckdaten' || $id === 'stichwort') {
            $beantwortet = $id === 'eckdaten' ? eckdaten_spielen($stand, $this->person) : stichwort_spielen($stand, $this->person);
            if ($beantwortet) $this->folge->weiter();
            return $beantwortet;
        }
        if (($stand->k2['hinweis'] ?? '') !== '') { // wie hinweis2 der Seite: einmal, beim ersten Schritt nach dem Teil „lage“
            $stand->hinweis = $stand->k2['hinweis'];
            $stand->k2['hinweis'] = '';
        }
        if ($id === 'form' && umfang_gefragt($stand) && !umfang_spielen($stand, $this->person)) return false;
        return (new Vorschlagsschritt($stand, $this->folge, $this->person, $this->deutung))->spielen();
    }
}
