<?php
// Feinschliff: Bau prüfen, Eingabe und feste Teile.

declare(strict_types=1);

/** bau_pruefen() für das, was die Person gefragt wurde, gewählt oder offen gelassen hat: das erste ungültige Feld oder null. */
function bau_pruefen_schritte(array $w): ?string
{
    // Die gestellten Eckdaten-Fragen, je {art, frage} (ältere Form: nur die Art), freiwillig: für getippte Werte (eckdaten_getippt()) und
    // für ERST FRAGEN (offene_fragen())
    $fr = $w['eckdaten_fragen'] ?? [];
    $frage_ok = fn($f) => is_string($f) ? isset(ECKDATEN_ARTEN[$f]) : is_array($f) && count($f) === 2 + (array_key_exists('bezug', $f) ? 1 : 0)
        && is_string($f['art'] ?? null) && isset(ECKDATEN_ARTEN[$f['art']]) && is_string($f['frage'] ?? null) && mb_strlen($f['frage']) <= DEUTEN_MAX_TEXT
        && (!array_key_exists('bezug', $f) || is_string($f['bezug']) && in_array($f['bezug'], ECKDATEN_ARTEN[$f['art']]['bezug'], true));
    if (!is_array($fr) || !array_is_list($fr) || count($fr) > ECKDATEN_FRAGEN_MAX || array_filter($fr, fn($f) => !$frage_ok($f)) !== []) {
        return 'eckdaten_fragen';
    }
    // Ausgabe (Entscheidung eckdaten-und-form), freiwillig: leer oder ein Schlüssel aus AUSGABE
    $au = $w['ausgabe'] ?? '';
    if (!is_string($au) || $au !== '' && !isset(AUSGABE[$au])) {
        return 'ausgabe';
    }
    // Schritte, die die Person gesehen und leer gelassen hat (BAU_OFFEN), freiwillig
    $of = $w['offen'] ?? [];
    if (!is_array($of) || !array_is_list($of) || array_diff($of, BAU_OFFEN) !== [] || count(array_unique($of)) !== count($of)) {
        return 'offen';
    }
    return null;
}

/** bau_pruefen() für Eckdaten und Stichwort: das erste ungültige Feld oder null. */
function bau_pruefen_angaben(array $w): ?string
{
    // Eckdaten-Seite (Entscheidung ablauf), freiwillig: nur gültige Werte (eckdaten_wert_gueltig()), höchstens ECKDATEN_FRAGEN_MAX, je Art einer,
    // dazu ein kurzer eigener Text
    $eck = $w['eckdaten'] ?? [];
    if (!is_array($eck) || !array_is_list($eck) || count($eck) > ECKDATEN_FRAGEN_MAX || array_filter($eck, fn($e) => !eckdaten_wert_gueltig($e)) !== []
        || count(array_unique(array_column($eck, 'art'))) !== count($eck)) {
        return 'eckdaten';
    }
    // das Gezählte einer Zählfrage steht im Wortlaut ihrer Frage (Entscheidung eckdaten-und-form); ohne gestellte Frage gibt es keinen Wert dieser Art
    $wortlaut = array_column(eckdaten_fragen($w), 'frage', 'art');
    foreach ($eck as $e) {
        if (!empty(ECKDATEN_ARTEN[$e['art']]['sache']) && !eckdaten_sache_in_frage($e['einheit'], $wortlaut[$e['art']] ?? '')) {
            return 'eckdaten';
        }
    }
    // Pflicht-Stichwort (Entscheidung ablauf): die Frage aus Anfrage 1 und die Antwort, beide kurz; „Weiß ich noch nicht“ ist eine leere Antwort.
    // Dazu die Frage des Inhalte-Schritts (Entscheidung eckdaten-und-form), kurz, für ERST FRAGEN
    foreach (['stichwort_frage', 'stichwort', 'inhalte_frage'] as $f) {
        if (!is_string($w[$f] ?? '') || mb_strlen($w[$f] ?? '') > DEUTEN_MAX_TEXT) {
            return $f;
        }
    }
    if (($w['stichwort'] ?? '') !== '' && ($w['stichwort_frage'] ?? '') === '') {
        return 'stichwort';
    }
    if (!is_string($w['eckdaten_eigen'] ?? '') || mb_strlen($w['eckdaten_eigen'] ?? '') > ECKDATEN_EIGEN_MAX) {
        return 'eckdaten_eigen';
    }
    return null;
}

function bau_pruefen_ungefangen(mixed $w): ?string
{
    $felder = ['aufgabe', 'wozu', 'form', 'klasse', 'hintergrund_satz', 'eigener_text', 'beispiel', 'ergaenzung', 'angabe', 'kind', 'ausgabe']; // ergaenzung, angabe, kind, ausgabe freiwillig (Entscheidungen fragen, klassenwahl-und-lehrplan, eckdaten-und-form)
    // haengt freiwillig (Entscheidung fragen): „Wobei brauchst du am meisten Hilfe?“ (Entscheidung fragen); vorwissen nur noch als Altfeld älterer Stände und Läufe
    $listen = ['inhalte', 'vorwissen', 'haengt', 'passt_wenn'];
    if (!is_array($w) || array_is_list($w) && $w !== [] || array_diff(array_keys($w), [...$felder, ...$listen, 'eckdaten', 'eckdaten_eigen', 'eckdaten_fragen', 'stichwort_frage', 'stichwort', 'offen', 'inhalte_frage']) !== []) {
        return 'Felder';
    }
    if (($fehler = bau_pruefen_schritte($w) ?? bau_pruefen_angaben($w)) !== null) {
        return $fehler;
    }
    foreach ($felder as $f) {
        if (!is_string($w[$f] ?? '') || mb_strlen($w[$f] ?? '') > BAU_FELD_MAX || muster_match(STEUERZEICHEN, $w[$f] ?? '')) {
            return $f;
        }
    }
    if (!klasse_gueltig($w['klasse'] ?? null)) { // Pflicht, nur ein Wert der Klassenwahl (Entscheidung klassenwahl-und-lehrplan)
        return 'klasse';
    }
    foreach ($listen as $f) {
        $l = $w[$f] ?? [];
        if (!is_array($l) || !array_is_list($l) || count($l) > 12 || array_filter($l, fn($x) => !is_string($x) || mb_strlen($x) > BAU_FELD_MAX || muster_match(STEUERZEICHEN, $x)) !== []) {
            return $f;
        }
    }
    // Bei PASST WENN nichts gewählt ist gültig: Die Frage kann entfallen (Entscheidung fragen), dann schreibt die Zuordnung die
    // Prüfpunkte; ohne Zuordnung bleibt der Baustein mit dem festen Prüfsatz, wie in der zusammengesetzten Fassung (zuordnung_ablauf()).
    // Vorher lehnte der Server diesen Bau ab, und die Seite zeigte im letzten Schritt „Ungültige Anfrage.“.
    $luecken = prompt_luecken(prompt_bauen($w));
    if (array_filter((array)($w['passt_wenn'] ?? []), fn($x) => trim((string)$x) !== '') === []) {
        $luecken = array_values(array_diff($luecken, ['PASST WENN']));
    }
    return $luecken === [] ? null : 'Lücken';
}

/** Die Teile, die die KI umformulieren darf: Feld => Text. PASST WENN ohne den festen Prüfsatz. */
function feinschliff_roh(array $w): array
{
    $t = prompt_teile($w);
    $t['PASST WENN'] = trim(str_replace(PRUEFSAETZE, '', $t['PASST WENN']));
    $roh = [];
    foreach (FEIN_FELDER as $feld => $name) {
        $roh[$feld] = $t[$name];
    }
    return $roh;
}

/** Was die KI für den Feinschliff bekommt: der Rohentwurf und die erste Idee der Person in ihren eigenen Worten. */
function feinschliff_eingabe(array $w, string $idee): string
{
    $aus = ['ROHENTWURF'];
    foreach (feinschliff_roh($w) as $feld => $text) {
        $aus[] = "$feld: $text";
    }
    $fest = feinschliff_fest(feinschliff_roh($w)['hintergrund']);
    $saetze = array_filter($fest, fn($x) => !str_ends_with($x, ':'));
    $anfaenge = array_filter($fest, fn($x) => str_ends_with($x, ':'));
    if ($fest !== []) {
        $aus[] = '';
    }
    if ($saetze !== []) {
        $aus[] = 'Wortgleich im hintergrund: ' . implode(' ', $saetze);
    }
    foreach ($anfaenge as $x) {
        $aus[] = "Wortgleich beginnt ein Satz im hintergrund mit „{$x}“, danach die Angaben.";
    }
    $aus[] = '';
    $aus[] = 'IDEE DER PERSON (nur zum Verstehen, nichts daraus dazunehmen, was nicht im Rohentwurf steht): ' . trim($idee);
    return implode("\n", $aus);
}

/** Zählt Verneinungen und Mengenwörter in einem Text, je Art (Grenzen nach grenz_treffer()). */
function feinschliff_grenzen(string $t): array
{
    $n = array_count_values(array_column(grenz_treffer($t), 'art')); // Verneinungen und Mengengrenzen nach der einen Definition
    $w = fn(string $muster) => '/(?<!\p{L})(' . $muster . ')(?!\p{L})/u';
    return [
        'nicht/kein/ohne' => $n['nicht/kein/ohne'] ?? 0,
        'nur' => $n['nur'] ?? 0,
        'jeweils/pro' => muster_match_all($w('jeweils|je|pro|täglich\p{L}*|wöchentlich\p{L}*'), mb_strtolower($t)),
        'genau' => muster_match_all($w('genau'), mb_strtolower($t)),
        'mindestens' => $n['mindestens'] ?? 0,
        'höchstens' => $n['höchstens'] ?? 0,
    ];
}

/** Feste Sätze, die im HINTERGRUND wortgleich bleiben müssen, wenn sie im Rohentwurf stehen. */
function feinschliff_fest(string $hintergrund): array
{
    $fest = array_filter([SATZ_ANGABEN], fn($s) => str_contains($hintergrund, $s));
    $ganz = $hintergrund;
    if (muster_match('/' . KLASSE_SATZ_MUSTER . '/u', $hintergrund, $m)) {
        $fest[] = $m[0];
        $hintergrund = str_replace($m[0], ' ', $hintergrund); // „Meine Tochter geht …“ ist kein Satz zum eigenen Material
    }
    if (muster_match('/(Mein\w* ' . NAME_ZEICHEN . '+? füge ich unter diesem Prompt ein\.)/u', $hintergrund, $m)) {
        $fest[] = $m[1];
    }
    // die Sätze zur Angabe der Schule (angabe_saetze(), Entscheidung klassenwahl-und-lehrplan): Name bis zum Satzende, ohne über eine Satzgrenze zu greifen
    if (muster_match('/(?:^|(?<=[.!?] ))((?:Die|Das|Den) ' . NAME_ZEICHEN . '{1,' . ANGABE_MAX . '}?' . preg_quote(SATZ_ANGABE_UNTEN, '/') . ') ' . preg_quote(SATZ_ANGABE_PUNKTE, '/') . '/u', $ganz, $m)) {
        array_push($fest, $m[1], SATZ_ANGABE_PUNKTE);
    }
    return $fest;
}
