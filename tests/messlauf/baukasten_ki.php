<?php
// Anfragen 1 bis 4 an die Baukasten-KI, geprüft und nachgefragt wie in web/api.php. Bleibt eine ohne Antwort der Schnittstelle, ist der
// Fall ein Messabbruch mit Grund (Ausfall, kein Urteil über das Werkzeug; Entscheidung wirkung-messen).

declare(strict_types=1);

/** Eine Anfrage und was aus ihr wird. */
final class KiAuftrag
{
    /** @var list<string> Antworten der KI wörtlich, vor jeder Prüfung: Damit lässt sich eine geänderte Prüfung später ohne neue Anfrage nachrechnen */
    public array $roh = [];
    public mixed $daten = null;
    public ?string $problem = null;
    public array $maengel = [];
    public array $usage = [];
    public float $kosten = 0.0;
    public float $dauer = 0.0;
    public ?string $sha_nachfrage = null;

    /**
     * $verlauf: Gespräch wie von der Seite; $schema: Format zum Prüfen; $nachrichten und $format: was die KI bekommt; $sha: Fingerabdruck
     * der Anfrage, damit eine spätere KI-Wiedergabe eine geänderte Anfrage erkennt.
     */
    public function __construct(public readonly array $verlauf, public readonly string $teil, public readonly array $schema,
        public readonly array $nachrichten, public readonly array $format, public readonly string $sha)
    {
    }
}

final class BaukastenKi
{
    public function __construct(private readonly LaufEinstellungen $lauf, private readonly Fallstand $stand, private readonly KiWiedergabe $wiedergabe)
    {
    }

    /** Stellt eine Anfrage ($teil: Teil von Anfrage 2). ['daten', 'inhalt' (JSON für den Verlauf), 'dauer'] oder null ohne brauchbare Antwort. */
    public function fragen(array $verlauf, string $teil = '', bool $fakten = false): ?array
    {
        $auftrag = $this->auftrag($verlauf, $teil, $fakten);
        $r = $this->senden($auftrag);
        if (!$r['ok']) {
            $this->ausfall($r);
            return null;
        }
        $this->lesen($auftrag, $r['antwort']);
        if ($auftrag->problem !== null && !$this->lauf->ki_wiedergabe) $this->neuversuch($auftrag);
        if ($auftrag->problem === null) $this->absichern($auftrag);
        $this->festhalten($auftrag);
        return $auftrag->problem !== null ? null : ['daten' => $auftrag->daten,
            'inhalt' => json_encode($auftrag->daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'dauer' => $auftrag->dauer];
    }

    /** Wie web/api.php (Entscheidung ablauf): nach einer unbrauchbaren Antwort genau ein Neuversuch mit derselben Anfrage; aufgezeichnet wird die zweite. */
    private function neuversuch(KiAuftrag $auftrag): void
    {
        echo "  KI: Antwort unbrauchbar ($auftrag->problem), zweiter Versuch\n";
        $r = $this->senden($auftrag);
        if (!$r['ok']) return;
        $auftrag->roh = [];
        $this->lesen($auftrag, $r['antwort']);
    }

    private function auftrag(array $verlauf, string $teil, bool $fakten): KiAuftrag
    {
        $schema = schema_fuer($verlauf, $teil, $fakten);
        $kv = ki_verlauf($verlauf, $this->stand->klasse, LEHRPLAN_ORDNER); // wie web/api.php: die KI sieht die Klasse vor der Idee, Anfrage 2 den Lehrplan
        // wie web/api.php: Claude bekommt das feste Format der Gruppe und die Zeile, welches Teil-Schema gilt (Entscheidung aufbau); geprüft wird gegen $schema
        $format = $schema;
        $claude = $this->lauf->ki_wiedergabe ? $this->wiedergabe->von_claude() // Wiedergabe: wie aufgezeichnet
            : getenv('PB_ANBIETER') === 'claude' && $this->lauf->agent === '';
        if ($claude) {
            $kv = antwortformat_hinweise($kv, $schema);
            $format = antwortformat_fuer($schema);
        }
        return new KiAuftrag($verlauf, $teil, $schema, $kv, $format, ki_anfrage_sha($this->lauf->system, $kv, $format));
    }

    /** Wie web/api.php ($mit_zweitem_versuch): nach 5xx oder Netzfehler ein zweiter Versuch, nicht bei der Wiedergabe. */
    private function senden(KiAuftrag $auftrag): array
    {
        $r = $this->einmal($auftrag);
        if ($this->lauf->ki_wiedergabe || !ki_nochmal($r)) return $r;
        echo "  KI: {$r['fehler']}, zweiter Versuch\n";
        usleep((int)(KI_PAUSE_S * 1000000));
        return $this->einmal($auftrag);
    }

    private function einmal(KiAuftrag $auftrag): array
    {
        if ($this->lauf->trocken) {
            // PB_PROBE_AUSFALL=<HTTP-Status> (nur mit PB_TROCKEN=1, Selbsttest): die Schein-Schnittstelle antwortet mit diesem Fehler, ohne Netz und ohne Kosten
            $probe = (int)getenv('PB_PROBE_AUSFALL');
            return $probe >= 400 ? ['ok' => false, 'status' => $probe, 'fehler' => "Probe: HTTP $probe"] : schein_anfrage($auftrag->nachrichten, $auftrag->schema);
        }
        return $this->anfragen('ki', $auftrag, $auftrag->nachrichten, $auftrag->sha);
    }

    private function anfragen(string $art, KiAuftrag $auftrag, array $nachrichten, string $sha): array
    {
        return $this->lauf->ki_wiedergabe ? $this->wiedergabe->holen($art, $auftrag->teil, $sha)
            : ki_anfrage($this->lauf->ki_schluessel, $this->lauf->system, $nachrichten, MAX_AUSGABE_TOKEN, $auftrag->format, $this->lauf->ki_einstellungen);
    }

    /**
     * 4xx außer 429: Der Anbieter lehnt die vom Server gebaute Anfrage ab, auf der Seite ein Fehlschlag (kein Prompt, zählt); sonst (5xx,
     * Netz, 429, keine Antwort) ein Ausfall: Messabbruch mit Grund, kein Urteil über das Werkzeug.
     */
    private function ausfall(array $r): void
    {
        $status = (int)($r['status'] ?? 0);
        $this->stand->protokollieren(['wer' => 'FEHLER', 'text' => $r['fehler']]);
        $abgelehnt = $status >= 400 && $status < 500 && $status !== 429;
        echo "FEHLER: {$r['fehler']}" . ($abgelehnt ? '' : ', MESSABBRUCH') . "\n";
        if (!$abgelehnt) $this->stand->abbrechen("Schnittstelle ohne Antwort: {$r['fehler']}");
    }

    private function lesen(KiAuftrag $auftrag, array $antwort): void
    {
        $schema = $auftrag->schema;
        $auftrag->usage = $antwort['usage'];
        $this->zaehlen($auftrag, $antwort);
        $d = json_decode($auftrag->roh[0], true);
        $d = is_array($d) ? antwort_ergaenzen(code_reste_saeubern($d), $schema) : $d; // wie web/api.php: Code-Reste schneiden, Sätze gleich dem Knopf
        $problem = is_array($d) ? antwort_pruefen($d, $schema) : 'kein JSON';
        $auftrag->daten = $d;
        $auftrag->problem = $problem;
    }

    /** Antwort wörtlich aufheben, Kosten und Dauer zum Auftrag und zum Fall. */
    private function zaehlen(KiAuftrag $auftrag, array $antwort): void
    {
        $auftrag->roh[] = antwort_text($antwort);
        $kosten = $this->lauf->trocken || $this->lauf->ki_wiedergabe ? 0.0 : lauf_kosten_eur($antwort['usage']);
        $dauer = (float)$antwort['_dauer_s'];
        $auftrag->kosten += $kosten;
        $auftrag->dauer += $dauer;
        $this->stand->ki_kosten += $kosten;
        $this->stand->ki_zeit_s += $dauer;
    }

    /** Wie web/api.php: glätten, bei inhaltlichen Mängeln einmal neu fragen, dann absichern. */
    private function absichern(KiAuftrag $auftrag): void
    {
        $schema = $auftrag->schema;
        $der_person = array_map(fn($m) => (string)$m['content'], array_filter($auftrag->verlauf, fn($m) => $m['role'] === 'user'));
        // wie web/api.php: Kontext ohne die Eckdaten-Zeile von Anfrage 3; Vorlage für PASST WENN mit ihr, beides nur Nachrichten der
        // Person (Entscheidung eckdaten-und-form)
        $kontext = implode(' ', array_map(fn($t) => count($der_person) > 2 ? (string)preg_replace('/^' . ANFRAGE3_ECKDATEN . '.*$/mu', '', $t) : $t, $der_person));
        $vorlage = implode("\n", $der_person);
        $d = antwort_glaetten($auftrag->daten);
        $auftrag->maengel = antwort_maengel($d, $schema, $kontext, $vorlage);
        $zweite = $this->nachfragen($auftrag, $d, $kontext, $vorlage);
        $d = umfang_nach_art(antwort_waehlen($d, $zweite, $schema, $kontext, $vorlage), $auftrag->verlauf);
        $leer = vorschlaege_fehlen($d, $schema);
        if ($leer !== []) { // wie web/api.php: ohne lesbaren Vorschlag unbrauchbar
            $auftrag->problem = 'keine lesbaren Vorschläge ' . implode(', ', $leer);
        } elseif (isset($schema['properties']['aufgabe'])) { // wie web/api.php: Lücke und Eckdaten-Seite je AUFGABE-Vorschlag (Entscheidung ablauf)
            $d = aufgabe_fakten($d);
        } elseif (isset($schema['properties']['luecke'])) { // dasselbe zur selbst geschriebenen AUFGABE (Entscheidung ablauf)
            $d = anfrage2_fakten($d);
        }
        if ($auftrag->problem === null && isset($schema['properties']['inhalte'])) { // wie web/api.php: Herkunft der Inhalte-Knöpfe (Entscheidung klassenwahl-und-lehrplan)
            $d = lehrplan_ergaenzen($d, $auftrag->verlauf, $this->stand->klasse, LEHRPLAN_ORDNER);
        }
        $auftrag->daten = $d;
    }

    /** Bei Mängeln einmal neu fragen; die zweite Antwort geglättet oder null. Schein-KI und ihre Wiedergabe: ohne Nachfrage. */
    private function nachfragen(KiAuftrag $auftrag, array $d, string $kontext, string $vorlage): ?array
    {
        if (!maengel_neu_fragen($auftrag->maengel) || $this->lauf->trocken || $this->wiedergabe->von_schein_ki()) return null;
        $schema = $auftrag->schema;
        $kv = $auftrag->nachrichten;
        $nachrichten = antwort_nachfrage($kv, $d, $kontext, $vorlage, $schema);
        $auftrag->sha_nachfrage = ki_anfrage_sha($this->lauf->system, $nachrichten, $auftrag->format);
        $r = $this->anfragen('nachfrage', $auftrag, $nachrichten, $auftrag->sha_nachfrage);
        if (!$r['ok']) return null;
        $this->zaehlen($auftrag, $r['antwort']);
        $zweite = json_decode($auftrag->roh[1], true);
        if (!is_array($zweite)) return null;
        $zweite = antwort_ergaenzen(code_reste_saeubern($zweite), $schema);
        if (($r['antwort']['stop_reason'] ?? '') !== 'end_turn' || antwort_pruefen($zweite, $schema) !== null) return null;
        $zweite = antwort_glaetten($zweite);
        echo '  Mängel: ' . count($auftrag->maengel) . ', nach neuer Anfrage: ' . count(antwort_maengel($zweite, $schema, $kontext, $vorlage)) . "\n";
        return $zweite;
    }

    private function festhalten(KiAuftrag $auftrag): void
    {
        $this->stand->protokollieren(['wer' => 'KI'] + ($auftrag->teil !== '' ? ['anfrage2' => $auftrag->teil] : [])
            + ['dauer_s' => $auftrag->dauer, 'kosten_eur' => $auftrag->kosten, 'usage' => $auftrag->usage, 'json' => $auftrag->daten,
                'roh' => $auftrag->roh, 'problem' => $auftrag->problem, 'maengel' => $auftrag->maengel, 'anfrage_sha256' => $auftrag->sha]
            + (count($auftrag->roh) > 1 ? ['nachfrage_sha256' => $auftrag->sha_nachfrage] : []));
        echo "KI ($auftrag->dauer s, " . number_format($auftrag->kosten * 100, 2, ',', '') . ' Cent)'
            . ($auftrag->problem !== null ? " UNBRAUCHBAR: $auftrag->problem" : '')
            . ($auftrag->maengel !== [] ? ' Mängel: ' . implode('; ', $auftrag->maengel) : '') . "\n";
    }
}
