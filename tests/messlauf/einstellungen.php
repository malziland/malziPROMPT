<?php
// Einstellungen eines Messlaufs aus der Umgebung (PB_…) und dem Aufruf: welche KI antwortet, Schlüssel, Fälle, Wiedergaben, Ergebnisordner.
// Ein falscher Schalter bricht hier ab, bevor etwas kostet.

declare(strict_types=1);

const BILDSCHIRM_S = 5.0; // Annahme: so lange braucht jemand mindestens für einen Bildschirm (lesen, antippen)

/** Beendet den Lauf mit einer Meldung auf der Fehlerausgabe. */
function lauf_beenden(string $meldung): never
{
    fwrite(STDERR, $meldung . "\n");
    exit(1);
}

final class LaufEinstellungen
{
    public readonly bool $trocken;
    /** PB_AGENT=<Ordner>: Statt Mistral antworten Agenten über Dateien (Anfrage als JSON in <Ordner>/ki bzw. <Ordner>/person,
     *  Antwort als .antwort.txt daneben); kein Schlüssel, keine Kosten, kein Aufruf ins Netz */
    public readonly string $agent;
    public readonly bool $claude;

    /** PB_KI_WIEDERGABE=<Ordner>: keine Anfrage an eine KI, kein Schlüssel; die Antworten kommen aus der Aufzeichnung (tests/ki_wiedergabe.php) */
    public readonly bool $ki_wiedergabe;
    public readonly string $ki_ordner;
    /** PB_KI_ECHT=zuordnung: die Zuordnung echt an Claude, alles andere aus der Aufzeichnung; PB_KI_ECHT_PROBE=1: nichts senden, nur melden */
    public readonly string $ki_echt;
    public readonly bool $ki_probe;

    /** PB_WIEDERGABE=<Ordner>: die Person antwortet wie in jenem Lauf; leer: keine Wiedergabe */
    public readonly string $wiedergabe;
    /** @var array<int, ?array> Antworten der Person je Fall (wiedergabe_laden()) */
    public readonly array $person_antworten;
    /** @var array<int, array> Antworten der KI je Fall (ki_wiedergabe_laden()) */
    public readonly array $ki_antworten;

    public readonly string $person_schluessel;
    public readonly string $ki_schluessel;
    public readonly array $ki_einstellungen;

    public readonly string $satz;
    public readonly array $faelle;
    /** @var list<int> Nummern der gewählten Fälle */
    public readonly array $nummern;

    /** Fingerabdruck der Anleitungen dieses Stands: steht in jedem Ergebnis, eine spätere KI-Wiedergabe vergleicht ihn (tests/ki_wiedergabe.php) */
    public readonly array $anleitungen;
    public readonly string $system;
    public readonly string $system_zuordnen;
    public readonly string $system_deuten;
    /** Wortlaut der Abschlussfrage aus der Seite (ergaenzung_seite()) */
    public readonly array $abschlussfrage;
    public readonly string $ergebnisordner;

    public function __construct(public readonly string $wurzel, array $argumente)
    {
        $this->weiche_lesen();
        $this->schluessel_laden();
        $this->faelle_waehlen((string)($argumente[1] ?? ''));
        $this->wiedergaben_laden();
        $this->anleitungen_laden();
        $this->ergebnisordner_anlegen();
    }

    /** Welche KI antwortet: genau eine Möglichkeit, unverträgliche Schalter brechen ab. */
    private function weiche_lesen(): void
    {
        $this->trocken = getenv('PB_TROCKEN') === '1';
        if ($this->trocken) laden(SCHEINLISTE);
        $this->agent = (string)getenv('PB_AGENT');
        if ($this->agent !== '' && ($this->trocken || !is_dir($this->agent))) lauf_beenden("PB_AGENT: Ordner $this->agent fehlt oder PB_TROCKEN gesetzt.");
        $ordner = (string)getenv('PB_KI_WIEDERGABE');
        $this->ki_wiedergabe = $ordner !== '';
        if ($this->ki_wiedergabe && ($this->trocken || $this->agent !== '' || !is_dir($ordner))) {
            lauf_beenden("PB_KI_WIEDERGABE: Ordner $ordner fehlt, oder PB_TROCKEN bzw. PB_AGENT gesetzt.");
        }
        $this->ki_ordner = $this->ki_wiedergabe ? ki_wiedergabe_ordner($ordner) : '';
        $this->ki_echt = (string)getenv('PB_KI_ECHT');
        $this->ki_probe = getenv('PB_KI_ECHT_PROBE') === '1';
        $anbieter = getenv('PB_ANBIETER');
        if ($this->ki_echt !== '' && ($this->ki_echt !== 'zuordnung' || !$this->ki_wiedergabe || $anbieter !== 'claude')) {
            lauf_beenden('PB_KI_ECHT: nur „zuordnung“, nur mit PB_KI_WIEDERGABE und PB_ANBIETER=claude.');
        }
        $ohne_schnittstelle = $this->trocken || $this->agent !== '' || $this->ki_wiedergabe;
        $this->claude = $anbieter === 'claude' && !$ohne_schnittstelle;
        if ($anbieter !== 'mistral' && !$this->claude && !$ohne_schnittstelle) {
            lauf_beenden('Nur mit PB_ANBIETER=mistral, PB_ANBIETER=claude, PB_AGENT=<Ordner>, PB_KI_WIEDERGABE=<Ordner> oder PB_TROCKEN=1.');
        }
    }

    /** Schlüssel und Modell: Die Person ist immer Mistral; die Baukasten-KI bei Claude mit eigenem Schlüssel, sonst wie die Person. */
    private function schluessel_laden(): void
    {
        $schluessel = $this->trocken || $this->agent !== '' || $this->ki_wiedergabe ? '' : mistral_schluessel_laden($this->wurzel . '/geheim/schluessel_mistral.php');
        if ($schluessel === null) lauf_beenden('Kein Mistral-Schlüssel gefunden. Eintragen mit: zsh werkzeuge/schluessel_eintragen.sh mistral');
        $this->person_schluessel = $schluessel;
        if ($this->claude || $this->ki_echt !== '') {
            $this->claude_einstellen();
            return;
        }
        $denken = (string)getenv('PB_MISTRAL_DENKEN');
        $this->ki_schluessel = $schluessel;
        $this->ki_einstellungen = ['mistral_modell' => getenv('PB_MISTRAL_MODELL') ?: MISTRAL_MODELL,
            'mistral_denken' => $denken === 'aus' ? '' : ($denken ?: ''), // leer oder 'aus': ohne reasoning_effort (Large 3)
            'mistral_eu' => getenv('PB_MISTRAL_EU') !== '0']; // wie am Webspace: EU-Endpunkt
    }

    /** Claude als Baukasten-KI oder (PB_KI_ECHT) nur für die Zuordnung: Modell und Aufwand aus der Vorlage, überschreibbar. */
    private function claude_einstellen(): void
    {
        $vorlage = require $this->wurzel . '/web/intern/einstellungen.vorlage.php';
        $modell = getenv('PB_CLAUDE_MODELL') ?: claude_modell($vorlage);
        $aufwand = getenv('PB_AUFWAND') ?: claude_aufwand($vorlage);
        $this->ki_einstellungen = ['claude_modell' => $modell, 'claude_aufwand' => $aufwand,
            'claude_aufwand_schritte' => $aufwand === claude_aufwand($vorlage) ? (array)($vorlage['claude_aufwand_schritte'] ?? []) : [], // ein anderer Aufwand gilt überall
            'claude_arbeitsbereich' => getenv('PB_CLAUDE_ARBEITSBEREICH') ?: (string)($vorlage['claude_arbeitsbereich'] ?? '')];
        if (claude_aufwand($this->ki_einstellungen) !== $aufwand) lauf_beenden("PB_AUFWAND=$aufwand gibt es nicht (low, medium, high).");
        $schluessel = $this->ki_probe ? '' : schluessel_laden($this->wurzel . '/geheim/schluessel.php'); // Probe: kein Schlüssel, nichts gesendet
        if ($schluessel === null) {
            lauf_beenden('Kein Claude-Schlüssel gefunden (geheim/schluessel.php). Eintragen mit: zsh werkzeuge/schluessel_eintragen.sh claude');
        }
        $this->ki_schluessel = $schluessel;
        echo $this->ki_echt !== ''
            ? "Zuordnung: Claude $modell, Aufwand $aufwand" . ($this->ki_probe ? ' (PROBE, nichts gesendet)' : ' (ECHT, kostet)') . "; alles andere aus der Aufzeichnung\n"
            : "Baukasten-KI: Claude $modell, Aufwand $aufwand; simulierte Person: Mistral\n";
    }

    /** Fallsatz und Auswahl: „php tests/lauf.php 3“ oder „php tests/lauf.php 7-20“, ohne Angabe alle Fälle. */
    private function faelle_waehlen(string $auswahl): void
    {
        // Weitere Sätze mit PB_FAELLE=2 bis 21, 40 und 41 (tests/faelle/testfaelle2.php … testfaelle21.php, testfaelle40.php: Schulfälle mit
        // Muss-Punkten), sonst der erste
        $saetze = ['2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '40', '41'];
        $satz = getenv('PB_FAELLE');
        $this->satz = in_array($satz, $saetze, true) ? $satz : '';
        if ($this->satz === '' && !in_array($satz, [false, '', '1'], true)) lauf_beenden("PB_FAELLE=$satz gibt es nicht."); // nie still Satz 1 messen
        $this->faelle = require $this->wurzel . '/tests/faelle/testfaelle' . $this->satz . '.php';
        $nummern = array_keys($this->faelle);
        if (preg_match('/^(\d+)(?:-(\d+))?$/', $auswahl, $bm)) {
            $nummern = array_values(array_filter($nummern, fn($n) => $n >= (int)$bm[1] && $n <= (int)($bm[2] ?? $bm[1])));
        }
        $this->nummern = $nummern;
    }

    /** Wiedergabe: alle gewählten Fälle vor dem ersten Bildschirm laden, damit ein falscher Ordner nichts kostet. */
    private function wiedergaben_laden(): void
    {
        $wiedergabe = (string)getenv('PB_WIEDERGABE');
        if ($this->ki_wiedergabe) { // die Person antwortet wie in der Aufzeichnung der KI, nie aus einem anderen Lauf
            if ($wiedergabe !== '' && realpath($wiedergabe) !== realpath($this->ki_ordner)) lauf_beenden('PB_WIEDERGABE und PB_KI_WIEDERGABE nennen verschiedene Läufe.');
            $wiedergabe = $this->ki_ordner;
        }
        $this->wiedergabe = $wiedergabe;
        $this->anleitungen = ki_anleitungen($this->wurzel, LEHRPLAN_ORDNER);
        if ($wiedergabe !== '' && !is_dir($wiedergabe)) lauf_beenden("PB_WIEDERGABE: Ordner $wiedergabe fehlt.");
        $person = []; $ki = [];
        try {
            foreach ($wiedergabe !== '' ? $this->nummern : [] as $n) $person[$n] = wiedergabe_laden($wiedergabe, $n, $this->faelle[$n]['titel']);
            foreach ($this->ki_wiedergabe ? $this->nummern : [] as $n) {
                $ki[$n] = ki_wiedergabe_laden($this->ki_ordner, $n, $this->faelle[$n]['titel'], $this->anleitungen, $this->wurzel);
                if ($this->ki_echt !== '') $ki[$n] = ki_wiedergabe_ohne($ki[$n], $this->ki_echt); // diese Anfragen gehen echt an die KI
            }
        } catch (RuntimeException $e) {
            lauf_beenden(($this->ki_wiedergabe ? 'PB_KI_WIEDERGABE: ' : 'PB_WIEDERGABE: ') . $e->getMessage());
        }
        $this->person_antworten = $person;
        $this->ki_antworten = $ki;
    }

    private function anleitungen_laden(): void
    {
        $this->system = (string)file_get_contents($this->wurzel . '/prompts/system-prompt.txt');
        $this->system_zuordnen = zuordnen_system((string)file_get_contents($this->wurzel . '/prompts/zuordnen.txt'));
        $this->system_deuten = (string)file_get_contents($this->wurzel . '/prompts/deuten.txt');
        $this->abschlussfrage = ergaenzung_seite(seite_quelle($this->wurzel));
    }

    /** Ordner mit Zeit, Anbieter, Satz und Art des Laufs im Namen. */
    private function ergebnisordner_anlegen(): void
    {
        $art = $this->ki_wiedergabe ? '_kiwiedergabe' . ($this->ki_echt !== '' ? "_echt-$this->ki_echt" : '') : ($this->wiedergabe !== '' ? '_wiedergabe' : '');
        $this->ergebnisordner = (getenv('PB_ERGEBNISSE') ?: $this->wurzel . '/tests/ergebnisse') . '/' . date('Y-m-d_H-i')
            . ($this->claude ? '_claude' : '_mistral') . ($this->satz !== '' ? '_satz' . $this->satz : '') . ($this->trocken ? '_trocken' : '') . $art;
        @mkdir($this->ergebnisordner, 0777, true);
    }
}
