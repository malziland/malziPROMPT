<?php
// Konto eines Aufrufs. Grundsatz: Vor jeder KI-Anfrage ist ihre Obergrenze reserviert, danach wird auf die echten Kosten abgerechnet
// (anfrage_kosten()). „frei“ ist reserviert, aber an keine Anfrage mehr gebunden: nach einer Antwort der Teil über ihren echten Kosten, nach
// einer erstattbaren Fehlerantwort alles. Reicht „frei“ nicht, wird vorher nachreserviert; geht das nicht, unterbleibt die Anfrage.

declare(strict_types=1);

/** Korrigiert die Reservierung auf die tatsächlichen Kosten, nur am Tag der Reservierung. */
function abrechnen(string $tag, string $herkunft, string $code, float $reserve, float $eur): void
{
    zaehler(function (array &$z) use ($tag, $herkunft, $code, $reserve, $eur) {
        if ($z['tag']['datum'] === $tag) {
            $z['tag']['eur'] = max(0.0, round($z['tag']['eur'] - $reserve + $eur, 6));
            if (isset($z['tag']['herkunft'][$herkunft])) {
                $h = &$z['tag']['herkunft'][$herkunft];
                $h['eur'] = max(0.0, round($h['eur'] - $reserve + $eur, 6));
            }
        }
        if ($eur > 0) {
            $z['codes'][$code]['eur'] = round(($z['codes'][$code]['eur'] ?? 0) + $eur, 6);
        }
        return null;
    });
}

/** Reserviert einen weiteren Betrag für eine Anfrage desselben Aufrufs, nur wenn Tageslimit und Grenze je Herkunft ihn noch tragen. */
function nachreservieren(array $einst, string $herkunft, string $code, float $betrag): bool
{
    return zaehler(function (array &$z) use ($einst, $herkunft, $code, $betrag): bool {
        $limit = (float)($einst['tageslimit_eur'] ?? 0);
        $h_eur = $code === 'offen' ? (float)($einst['herkunft_tageslimit_eur'] ?? 5) : 0.0;
        $h = $z['tag']['herkunft'][$herkunft] ?? null;
        if ($limit > 0 && round($z['tag']['eur'] + $betrag, 6) > $limit || $h_eur > 0 && $h !== null && round($h['eur'] + $betrag, 6) > $h_eur) {
            return false;
        }
        $z['tag']['eur'] = round($z['tag']['eur'] + $betrag, 6);
        if ($h !== null) {
            $z['tag']['herkunft'][$herkunft]['eur'] = round($h['eur'] + $betrag, 6);
        }
        return true;
    });
}

/** Das Konto eines Aufrufs, dessen erste Reservierung gebucht ist (aufruf_zaehlen()). */
function konto_neu(array $einst, string $herkunft, string $code, float $reserve): array
{
    return ['einst' => $einst, 'herkunft' => $herkunft, 'code' => $code, 'tag' => date('Y-m-d'), 'reserviert' => $reserve, 'frei' => $reserve, 'kosten' => 0.0];
}

/** Bindet die Obergrenze einer KI-Anfrage an das Konto; false, wenn ein Limit sie nicht mehr trägt. */
function konto_reservieren(array &$konto, float $grenze): bool
{
    $fehlt = round($grenze - $konto['frei'], 6);
    if ($fehlt > 0) {
        if (!nachreservieren($konto['einst'], $konto['herkunft'], $konto['code'], $fehlt)) {
            return false;
        }
        $konto['reserviert'] += $fehlt;
        $konto['frei'] += $fehlt;
    }
    $konto['frei'] -= $grenze;
    return true;
}

/** Verbucht die echten Kosten einer KI-Anfrage, deren Obergrenze $grenze reserviert war. */
function konto_verbuchen(array &$konto, array $ergebnis, float $grenze): void
{
    $c = anfrage_kosten($ergebnis, $grenze);
    $konto['kosten'] += $c;
    $GLOBALS['kosten_aufruf'] += $c;
    $konto['frei'] += $grenze - $c;
}

/** Rechnet das Konto in den Zählern ab und leert es. */
function konto_abrechnen(array &$konto): void
{
    abrechnen($konto['tag'], $konto['herkunft'], $konto['code'], $konto['reserviert'], $konto['kosten']);
    $konto = ['reserviert' => 0.0, 'frei' => 0.0, 'kosten' => 0.0] + $konto;
}
