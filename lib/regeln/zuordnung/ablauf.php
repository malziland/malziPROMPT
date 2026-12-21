<?php
// Zuordnung: Ablauf mit Prüfung und zweitem Versuch.

declare(strict_types=1);

/**
 * Zweiter Versuch der Zuordnung: die erste Antwort und genau die Befunde des Servers. Bei unbrauchbarer erster Antwort: dieselbe
 * Anfrage noch einmal.
 */
function zuordnen_nachfrage(array $nachrichten, mixed $vorher, array $maengel): array
{
    if (!is_array($vorher) || $maengel === []) {
        return $nachrichten;
    }
    return [...$nachrichten,
        ['role' => 'assistant', 'content' => json_encode($vorher, JSON_UNESCAPED_UNICODE)],
        ['role' => 'user', 'content' => "Diese Zuordnung hat Mängel:\n- " . implode("\n- ", $maengel) . "\n"
            . '„selbst getippt … fehlt“: Das hat die Person selbst geschrieben. Bau genau diese Angabe als ganzen, sauberen Satz in den Baustein ein, zu dessen Zweck sie gehört, mit ihren Wörtern und jeder Zahl und jedem Termin daraus; erfinde nichts dazu und ändere sonst nichts. '
            . 'Namen von Personen und Betrieben bleiben, wie sie getippt sind. Englisch Getipptes schreibst du deutsch. '
            . '„ist nicht im Prompt“: Sagt der Prompt das genannte Wort schon mit anderen Worten, lass es; sonst nimm es in den Satz auf, zu dessen Sache es gehört, mit demselben Sinn. '
            . '„nur zum Teil im Prompt“: Steht das genannte Wort schon mit anderen Worten da, lass es; sonst nimm es in den Satz auf, zu dessen Sache es gehört. '
            . '„neue Zahl“ oder „dazugekommen“: Das steht in keiner Eingabe, lass es weg. '
            . '„fehlt“ oder „weggefallen“: Ist es Inhalt, nimm es wieder auf, in dem Satz, zu dessen Sache es gehört, nie allein als eigene Angabe oder eigener Prüfpunkt; '
            . 'ein Kürzel schreibst du aus, wenn klar ist, wofür es steht, sonst lässt du es, wie es getippt ist. '
            . '„ohne Vorlage“: Diese Verneinung hat niemand verlangt, lass sie weg. '
            . '„Fach dazugekommen“: Dieses Schulfach hat die Person nicht genannt; lass es weg und nenn kein anderes. '
            . '„ohne neue Festlegung“: Streich diesen Satz aus form; jeder Satz in form legt etwas Neues fest. '
            . '„umgangen“: Die Person hat das ausgeschlossen; nimm es aus FORM und PASST WENN heraus oder schreib es verneint wie sie. '
            . '„passt nicht zu dieser Aufgabe“: Diesen Teil hat niemand gewählt, und er gehört nicht zu dieser Art von Aufgabe; lass ihn weg. '
            . '„Bedingung … dazugekommen“ oder „im Aufbau dazugekommen“: Ordne nur, was gewählt oder gesagt ist; keine neuen Bedingungen, Teile oder Inhalte. '
            . '„steht schon in“ oder „an zwei Orten“: Jede Angabe hat genau einen Ort, die Meldung nennt ihn („Ort:“). Dort bleibt sie vollständig, mit jeder Zahl und jedem Inhalt; im anderen Baustein steht statt ihrer ein Verweis oder nur, was er selbst festlegt. Streich sie nie aus dem Ort, den die Meldung nennt. '
            . '„gehört in FORM“: Anzahl, Länge, Stil, Sprache, Lösungen und Aufbau stehen nur in form; nimm sie aus der aufgabe heraus und schreib sie in form, wenn sie dort noch fehlen. '
            . '„Gesprächsrest“: Das ist kein Inhalt; lass den Satz weg und erfinde nichts an seiner Stelle. '
            . '„widerspricht“ oder „widersprüchlich“: Nimm die konkretere Angabe der Person, bei gleich konkreten die spätere, und lass die andere weg. '
            . '„Satzbruchstück“ oder „hängendes so“: Schreib einen ganzen Satz mit Tätigkeitswort, etwa „Schreib die Antwort auf Englisch.“, oder bau es in einen anderen Satz ein. '
            . '„weniger als ' . ZUORDNUNG_PASST_MIN . ' Prüfpunkte“: Ergänze je einen Prüfpunkt zu einer benannten Sache aus Stoff oder Lage, der prüft, ob die Antwort der Person dort hilft, nie bloß, ob sie vorkommt, mit ihren Wörtern, ohne neue Zahlen oder Angaben. '
            . 'Nie einen aus FORM und nie einen formalen (formal ist ein Prüfpunkt, der ' . PASST_FORMAL . '). Gibt es zu wenige Sachen, bleiben es weniger Punkte. '
            . 'Ist es ein Gesprächsrest im Sinn der Definition oder ein Tippfehler-Bruchstück, lass es weg, auch wenn es oben als fehlend steht. '
            . 'Behebe genau diese Punkte, lass alles andere, wie es ist, und antworte wieder mit allen Feldern.']];
}

/**
 * Ein Stück als ganzer FORM-Satz mit Tätigkeitswort (Entscheidung ablauf), nie als Bruchstück; nur noch für gedeutete Zusätze, nie für Sätze der KI (Entscheidung eckdaten-und-form): „15 Lernkarten“ ->
 * „Gib mir 15 Lernkarten.“, „10 Minuten“ -> „Die Dauer ist 10 Minuten.“, „auf Englisch“ -> „Schreib die Antwort auf Englisch.“,
 * „und Lösungen“ -> „Schreib die Antwort mit Lösungen.“, „Lösungen am Ende“ -> „Schreib die Lösungen am Ende.“
 * Nur noch von Tests benutzt; der Server ruft sie nicht.
 */
function zuordnung_konzept_satz(string $art, string $stueck): string
{
    $s = trim($stueck, " ,;.");
    $dauer = '/(?:minute|stunde|sekunde)n?(?!\p{L})/iu';
    if ($art === 'Lösungen') {
        $s = (string)muster_replace('/^(?:und|plus|sowie|samt|inkl\.?|inklusive)\s+/iu', 'mit ', $s);
        return muster_match('/^(?:mit|ohne)\s/iu', $s) ? satz('Schreib die Antwort ' . $s) : satz('Schreib ' . muster_replace('/^(?:die\s+)?/iu', 'die ', $s, 1));
    }
    if ($art === 'Menge') {
        if (muster_match('/^(?:mit|von|aus|zu|in)\s+(.*)$/iu', $s, $m)) {
            return muster_match($dauer, $s) ? satz('Die Dauer ist ' . $m[1]) : satz('Schreib die Antwort ' . $s);
        }
        return muster_match($dauer, $s) ? satz('Die Dauer ist ' . $s) : satz('Gib mir ' . $s);
    }
    return satz('Schreib die Antwort ' . $s); // Stil, Sprache, Aufbau
}

/**
 * Die eine Prüfung einer Zuordnung (für zuordnung_ablauf() und die Reparatur): die Mängel des Servers (zuordnung_maengel()), die Befunde
 * und die Konzept-Vermerke, die nur im Protokoll stehen. $w mit der Idee ($w['idee']). Ergebnis: fn(array $z): array mit prompt,
 * zuordnung, server_maengel, befunde, vermerke.
 */
function zuordnung_pruefer(array $w, string $idee, string $kontext): callable
{
    return function (array $z) use ($w, $idee, $kontext): array {
        // die eine Fangstelle der Server-Prüfung: scheitert die Mustermaschine, ist das ein harter Mangel (zuordnung_hart()), nie „kein
        // Mangel“; ohne gebauten Prompt ist die Fassung nicht nutzbar
        return muster_pruefung(function () use ($w, $idee, $kontext, $z): array {
            $w = passt_weg_anwenden($w, $z); // ein weggelassener angetippter Punkt zählt wie nie gewählt (Entscheidung passt-wenn)
            $prompt = zuordnung_prompt($w, $z);
            $beleg = zuordnung_beleg($w, $z); // ohne die Sätze in fehlt
            // selbst Getipptes, dem eine Zahl, ein Termin oder zwei Inhaltswörter fehlen, ist hart und Anlass für die eine Nachfrage;
            // ein einzelnes Wort ist Befund (Entscheidung nichts-geht-verloren), aber auch Anlass für sie (Entscheidung nichts-geht-verloren)
            return ['prompt' => $prompt, 'zuordnung' => $z, 'server_maengel' => [...zuordnung_maengel($z, $w, $kontext), ...zuordnung_getippt_fehlt($w, $idee, $beleg)],
            'befunde' => array_values(array_unique([...zuordnung_verschwunden($w, $idee, $beleg), ...zuordnung_getippt_verloren($w, $idee, $beleg), ...zuordnung_getippt_teil($w, $idee, $beleg), ...zuordnung_getippt_wort($w, $idee, $beleg),
                ...zuordnung_handwerk_fremd($z, $w), ...zuordnung_passt_knapp($z, $w), ...zuordnung_form_leer($z),
                ...zuordnung_form_bruch($z), ...zuordnung_gespraechsrest($z), ...zuordnung_widerspruch($z, $w), ...zuordnung_eckdaten_widerspruch($z, $w), ...zuordnung_offen_beantwortet($z, $w), ...zuordnung_stoff_offen($z, $w, $idee), ...zuordnung_passt_verloren($z, $w),
                ...zuordnung_lage_verloren($z, $w), ...zuordnung_doppelt($z, $w), ...zuordnung_aufgabe_form($z), ...zuordnung_passt_nebensatz($z)])), 'vermerke' => konzept_maengel($prompt)];
        }, fn($art) => ['prompt' => '', 'zuordnung' => $z, 'server_maengel' => [muster_befund($art)], 'befunde' => [], 'vermerke' => ['Konzept: ' . muster_befund($art)]]);
    };
}

/** Die höchstens zwei Versuche von zuordnung_ablauf() mit Prüfung ($pruefen aus zuordnung_pruefer()) und Reparatur, je ein Eintrag fürs Protokoll. */
function zuordnung_versuche(array $w, string $idee, callable $pruefen, callable $frage, float $frist): array
{
    $rest = fn() => (int)floor($frist - microtime(true));
    $nachrichten = [['role' => 'user', 'content' => zuordnen_eingabe($w, $idee)]];
    $schritte = [];
    $vorher = null;
    $rueck = [];
    for ($versuch = 1; $versuch <= 2; $versuch++) {
        if ($rest() < 4) {
            $schritte[] = ['versuch' => $versuch, 'ausgelassen' => 'Zeit'];
            break;
        }
        $d = $frage('zuordnen', $versuch === 1 ? $nachrichten : zuordnen_nachfrage($nachrichten, $vorher, $rueck), min(ZUORDNEN_ZEIT_S, $rest()));
        $vorher = $d;
        $z = zuordnung_glaetten($d, $w);
        $sm = ['unbrauchbar'];
        $s = ['versuch' => $versuch, 'zuordnung' => $z, 'server_maengel' => $sm, 'befunde' => []];
        if ($z !== null) {
            $s = $pruefen($z) + $s;
            // keine Konzept-Absicherung mehr (Entscheidung eckdaten-und-form): der Server schreibt keinen Satz der KI um; Funde stehen nur als Vermerk da
            // Reparatur (Entscheidung ablauf): Sätze mit Befund streichen oder angleichen, statt die Fassung zu verwerfen
            [$s, $repariert] = zuordnung_reparieren($s, $pruefen, $w);
            if ($repariert !== []) {
                $s['repariert'] = $repariert;
            }
            $sm = $s['server_maengel'];
        }
        $schritte[] = $s;
        $rueck = $sm === ['unbrauchbar'] ? [] : [...$sm, ...$s['befunde']];
        // ein zweiter Versuch nur für das, was die KI selbst beheben muss (zuordnung_nachfragen()); der Rest ist Stil und bleibt Befund
        if ($sm !== ['unbrauchbar'] && zuordnung_nachfragen($rueck) === []) {
            break;
        }
    }
    return $schritte;
}

/** Welche Fassung gilt (Regeln bei zuordnung_ablauf()): prompt, versuch, maengel, zuordnung und nr des Schritts; null, wenn keine nutzbar ist. */
function zuordnung_fassung_wahl(array $schritte): ?array
{
    $gilt = null;
    $verluste = fn(array $m) => count(array_filter($m, fn($x) => zuordnung_verlust([$x])));
    // hart für die Wahl der Fassung: ohne „selbst getippt … fehlt“ (Entscheidung nichts-geht-verloren, dafür gibt es den Rückfall)
    $hart = fn(array $m) => zuordnung_hart(array_values(array_filter($m, fn($x) => !getippt_meldung($x))));
    foreach ($schritte as $nr => $s) {
        if (!isset($s['prompt']) || $hart($s['server_maengel']) !== []) {
            continue; // unbrauchbar: keine Antwort oder ein harter Mangel
        }
        $maengel = [...$s['server_maengel'], ...$s['befunde']];
        // es gilt eine echte Teilmenge der Befunde oder die Fassung mit weniger Verlust bei nicht mehr Befunden
        if ($gilt === null || count($maengel) < count($gilt['maengel']) && array_diff($maengel, $gilt['maengel']) === []
            && (zuordnung_nachfragen($gilt['maengel']) !== [] || zuordnung_nur_befund_geaendert($gilt['zuordnung'], $s['zuordnung'], $gilt['maengel']))
            || $verluste($maengel) < $verluste($gilt['maengel']) && count($maengel) <= count($gilt['maengel'])) {
            $gilt = ['prompt' => $s['prompt'], 'versuch' => $s['versuch'], 'maengel' => $maengel, 'zuordnung' => $s['zuordnung'], 'nr' => $nr];
        }
    }
    // jede Fassung mit hartem Mangel (Entscheidung ablauf): die nutzbare mit den wenigsten harten Mängeln, bei Gleichstand die frühere
    foreach ($gilt === null ? $schritte : [] as $nr => $s) {
        if (isset($s['prompt']) && prompt_luecken($s['prompt']) === []
            && ($gilt === null || count($hart($s['server_maengel'])) < count($hart($schritte[$gilt['nr']]['server_maengel'])))) {
            $gilt = ['prompt' => $s['prompt'], 'versuch' => $s['versuch'], 'maengel' => [...$s['server_maengel'], ...$s['befunde']], 'zuordnung' => $s['zuordnung'], 'nr' => $nr];
        }
    }
    return $gilt;
}

/**
 * Der ganze Ablauf nach dem letzten Schritt (Entscheidungen sieben-bausteine, ablauf): Zuordnen und Ausformulieren in einer Anfrage, dann die
 * Server-Prüfung; ein zweiter Versuch nur, wenn der Server etwas findet, das die KI selbst beheben muss (zuordnung_nachfragen()): einen
 * Mangel (zuordnung_maengel()), ein verlorenes Wort oder einen verlorenen Punkt, erfundenes Handwerk (zuordnung_handwerk_fremd()),
 * zu wenige Prüfpunkte, einen Widerspruch, ein Bruchstück oder einen Gesprächsrest.
 * Je Versuch streicht zuordnung_reparieren() die Sätze mit einem Befund, wo das keinen Inhalt der Person kostet.
 * Welche Fassung gilt: Es gilt die erste ohne harten Mangel (zuordnung_hart()); die zweite nur, wenn sie weniger Mängel und Befunde hat,
 * keinen neuen, und – solange die erste nur Dazugekommenes oder Weiches hat, nichts Verlorenes – außer den Sätzen mit Befund nichts
 * ändert (zuordnung_nur_befund_geaendert()). Hat jede Fassung einen harten Mangel, gilt die nutzbare mit den wenigsten harten Mängeln,
 * mit ihrem Befund (Entscheidung ablauf); nutzbar ist eine Antwort mit allen Bausteinen. Der Server schreibt keinen Satz der KI um (Entscheidung eckdaten-und-form):
 * keine Konzept-Absicherung, kein Anhängen; nur selbst Getipptes, das nach der Nachfrage noch hart fehlt und als Zitat lesbar ist, setzt er
 * als Zitatsatz ein (Entscheidung nichts-geht-verloren). „Selbst getippt … fehlt“ ist Anlass für die Nachfrage, zählt bei der Wahl der Fassung aber nicht als hart:
 * Es macht keine Fassung unbrauchbar und entscheidet keinen Gleichstand unter harten Mängeln. Eine verlorene Zahl ist harter Mangel und damit immer Anlass für die eine Nachfrage; bei
 * der Wahl der Fassung zählt sie als Verlust. Eine Zahl der Eckdaten setzt der Server ohnehin selbst (eckdaten_einsetzen()).
 * prompt_bauen() nur, wenn keine Antwort nutzbar ist.
 * Die Wortmuster (konzept_maengel()) stehen nur als Vermerk im Protokoll.
 * $frage(string $art, array $nachrichten, int $sekunden): ?array – 'zuordnen', liefert das JSON der KI oder null
 *   (Fehler, Ablehnung, abgeschnitten). Kosten, Reservierung und zweiter Versuch nach 5xx regelt der Aufrufer.
 * $frist: Zeitpunkt (microtime), bis zu dem alles fertig sein muss; eine Anfrage startet nur, wenn ihr genug Zeit bleibt.
 * Ergebnis: prompt, fassung ('zuordnung1', 'zuordnung2' oder 'zusammengesetzt'), maengel (Mängel und Befunde der geltenden Fassung),
 * schritte (Protokoll).
 */
function zuordnung_ablauf(array $w, string $idee, string $kontext, callable $frage, float $frist, array $angeboten = [], ?array $vorschlaege = null): array
{
    $w['idee'] = $idee; // die erste Eingabe zählt in allen Prüfungen mit (zuordnung_eingaben())
    $w = passt_wenn_mit_aussage($w); // eine Antwort ohne Aussage sieht die KI gar nicht als Prüfpunkt
    $w[PASST_ANGEBOTEN] = $angeboten; // was davon angetippt ist, setzt der Server wörtlich (Entscheidung eckdaten-und-form)
    if ($vorschlaege !== null) {
        $w[GETIPPT_ANGEBOTEN] = $vorschlaege; // was davon angetippt ist, ist nicht getippt (Entscheidung nichts-geht-verloren)
    }
    $schritte = zuordnung_versuche($w, $idee, zuordnung_pruefer($w, $idee, $kontext), $frage, $frist);
    $gilt = zuordnung_fassung_wahl($schritte);
    if ($gilt === null) {
        // auch die zusammengesetzte Fassung wird geprüft: Lücken im Aufbau und Getipptes, das trotz Zitat fehlt, stehen als Befund da
        $p = ausgabe_einsetzen(prompt_bauen($w), $w);
        $m = [...array_map(fn($l) => "$l fehlt", prompt_luecken($p)), ...zuordnung_getippt_fehlt($w, $idee, $p), ...zuordnung_getippt_teil($w, $idee, $p)];
        return ['prompt' => $p, 'fassung' => 'zusammengesetzt', 'maengel' => array_values(array_unique($m)), 'schritte' => $schritte];
    }
    // Rückfall (Entscheidung nichts-geht-verloren): was die Person getippt hat, nach der Nachfrage noch hart fehlt und als Zitat lesbar ist, setzt der Server ein;
    // im Befund steht dann, dass er es eingesetzt hat, nicht mehr, dass es fehlt. Was nicht lesbar wäre, bleibt Befund.
    // Beleg ohne die Sätze in fehlt (zuordnung_beleg()); eingesetzt wird in den ganzen Prompt
    $beleg = str_replace(zuordnung_prompt(passt_weg_anwenden($w, $gilt['zuordnung']), $gilt['zuordnung']), zuordnung_beleg(passt_weg_anwenden($w, $gilt['zuordnung']), $gilt['zuordnung']), $gilt['prompt']);
    // mit demselben $w wie der Prüfer (zuordnung_pruefer()): ein weggelassener angetippter Punkt zählt wie nie gewählt (Entscheidung passt-wenn)
    [$prompt, $rein] = getippt_einsetzen_mit($gilt['prompt'], passt_weg_anwenden($w, $gilt['zuordnung']), $idee, $beleg);
    $maengel = array_map(fn($m) => in_array($m, array_map(fn($t) => 'EINGABEN: selbst getippt „' . $t . '“ fehlt', $rein), true)
        ? (string)muster_replace('/ fehlt$/u', ' vom Server als Zitat eingesetzt', $m) : $m, $gilt['maengel']);
    return ['prompt' => ausgabe_einsetzen($prompt, $w), 'fassung' => 'zuordnung' . $gilt['versuch'], 'maengel' => $maengel, 'schritte' => $schritte];
}

/**
 * Selbst getippte PASST-WENN-Punkte, die in der Zuordnung verloren sind (Entscheidung ablauf): Der Punkt ist von PASST WENN und FORM
 * der Zuordnung nicht getragen (passt_punkt_traegt()). Angetippte setzt der Server wörtlich, sie fehlen nie (Entscheidung eckdaten-und-form).
 * Befund, nie hart: Der zweite Versuch holt den Punkt nach.
 */
function zuordnung_passt_verloren(array $z, array $w): array
{
    // ein getipptes Ziel der Person (passt_ziel()) steht nach zuordnen.txt im wozu: nur für ein solches zählt das wozu
    $ziel = mb_strtolower(implode(' ', [...$z['passt_wenn'], $z['form']]));
    $aus = [];
    foreach (passt_getippt($w) as $p) { // angetippte setzt der Server wörtlich, sie fehlen nie (Entscheidung eckdaten-und-form)
        if (!passt_punkt_traegt((string)$p, passt_ziel((string)$p, $w) ? $ziel . ' ' . mb_strtolower($z['wozu']) : $ziel)) {
            $aus[] = 'PASST WENN: gewählter Prüfpunkt „' . trim((string)$p, " .") . '“ fehlt';
        }
    }
    return $aus;
}
