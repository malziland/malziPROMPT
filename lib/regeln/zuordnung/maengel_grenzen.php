<?php
// Zuordnung: Verneinungen und Mengengrenzen, dazu, weg oder umgangen.

declare(strict_types=1);

/**
 * Verneinungen und Mengengrenzen: nicht dazu, nicht weg, nicht umgedreht (Gesprächsreste dürfen ihre Verneinung mitnehmen).
 * Alle Grenzen kommen aus grenz_treffer(). Dazugekommen ist eine Grenze, wenn es mehr dieser Art gibt als in den Eingaben und
 * eine davon ohne Vorlage ist: ihre Sache steht in keiner Einheit der Eingaben mit derselben Art (zuordnung_grenze_bei()), und
 * kein Satzteil der Eingaben deckt sie (grenze_teil_gedeckt()). Weggefallen, wenn weniger dieser Art bleiben und eine Grenze der
 * Eingaben, deren Sache im Prompt steht, dort so nirgends steht und kein Satzteil des Prompts sie deckt.
 * Ein dazugeschriebenes Grenzwort hat zuordnung_glaetten() schon gestrichen, wo das ging.
 */
function zuordnung_maengel_grenzen(array $z, array $liste, array $fest, string $neu_b, string $prompt_b): array
{
    $m = [];
    $eingaben = implode("\n", $liste); // Zeilen: eine Grenze sucht ihre Sache nie in der nächsten Eingabe
    $rein = implode("\n", array_map('zuordnung_ohne_reste', $liste));
    // offen zählt wie jedes Feld, das im Prompt steht: Eine Verneinung der Eingaben, deren Sache dort steht, ist
    // nicht weggefallen. Die Form des Felds („Ich weiß nicht, ob …“, zuordnen.txt) ist keine Verneinung der Person und zählt nicht als dazugekommen.
    $offen_g = array_map(fn($o) => (string)muster_replace('/^\s*(?:ich|wir|mein\p{L}*\s+\p{L}+)\s+(?:weiß|weiss|wissen|wei(?:ß|ss)t)\s+(?:noch\s+|selbst\s+|auch\s+)*nicht(?!\p{L})\s*,?/iu', '', (string)$o), (array)($z['offen'] ?? []));
    $neu_g = trim(zuordnung_text(['fehlt' => [], 'offen' => $offen_g] + $z) . "\n" . implode("\n", $fest));
    $g_alt = zuordnung_grenzen($eingaben);
    $g_neu = zuordnung_grenzen($neu_g); // für „dazugekommen“: ohne die Form von offen
    $g_neu_weg = zuordnung_grenzen($neu_b); // für „weggefallen“: offen ganz
    $g_rein = zuordnung_grenzen($rein);
    $f_alt = zuordnung_grenz_folge($eingaben);
    $e_alt = array_merge(...array_map('text_einheiten', [...$liste, '']));
    $e_neu = array_merge(...array_map('text_einheiten', [$z['aufgabe'], $z['wozu'], $z['lage'], ...(array)($z['offen'] ?? []), $z['form'], ...$z['stoff'], ...$z['passt_wenn'], ...$fest, '']));
    $t_alt = grenz_treffer($eingaben);
    $t_rein = grenz_treffer($rein);
    $t_neu = grenz_treffer($neu_g);
    $t_neu_weg = grenz_treffer($neu_b);
    foreach (array_keys(ZUORDNUNG_GRENZWORT) as $art) {
        // eine Grenze der Eingaben, deren Sache im Prompt steht, dort aber ohne Grenzwort derselben Art und ohne deckenden Satzteil
        $fehlt = array_filter($t_rein, fn($g) => $g['art'] === $art && zuordnung_sache_da($g['sache'], $neu_b, $prompt_b)
            && !zuordnung_grenze_bei($art, $g['sache'], $e_neu) && array_filter($t_neu_weg, fn($p) => grenze_teil_gedeckt($g, $p)) === []
            && !grenze_menge_gedeckt($g, $t_neu_weg, $prompt_b));
        // eine Grenze im Prompt, deren Sache in keiner Eingabe mit derselben Art steht und die kein Satzteil der Eingaben deckt
        $ov_treffer = array_values(array_filter($t_neu, fn($p) => $p['art'] === $art
            && ($p['sache'] === '' ? !in_array('', $f_alt[$art], true) : !zuordnung_grenze_bei($art, $p['sache'], $e_alt))
            && array_filter($t_alt, fn($g) => grenze_teil_gedeckt($g, $p)) === []));
        $ohne_vorlage = array_values(array_unique(array_map(fn($p) => $p['sache'], $ov_treffer)));
        if ($g_neu[$art] > $g_alt[$art] && $ohne_vorlage !== []) {
            $m[] = "„{$art}“ dazugekommen";
        } elseif ($art === 'nicht/kein/ohne' && ($mit = array_values(array_filter($ov_treffer, fn($p) => $p['sache'] !== ''))) !== []) {
            // gleich viele Verneinungen, aber eine im Prompt hat ihre Sache in keiner Eingabe mit Verneinung: Eine Verneinung der
            // Eingaben (auch ein Gesprächswort wie „checkt keiner“) deckt keine erfundene. Weich, weil eine Umschreibung dieselbe Sache
            // mit einem anderen Wort nennen kann. Die Meldung nennt den ganzen Satzteil, nie den Wortanfang der Sache: So sieht die KI,
            // was gemeint ist, und die Reparatur findet den Satz.
            $m[] = 'Verneinung ohne Vorlage („' . trim((string)$mit[0]['teil'], " \t\n,.;:") . '“)';
        } elseif ($g_neu_weg[$art] < $g_rein[$art] && $fehlt !== []) {
            // eine Verneinung über die Person, deren Sache im Prompt nur in der Lage steht, ist dort anders gesagt, nicht verloren
            // („Ich kann Brüche noch nicht kürzen“ – „Beim Kürzen von Brüchen bin ich unsicher“; Entscheidung eckdaten-und-form): nur ein Befund
            $person = array_values(array_filter($fehlt, fn($g) => zuordnung_verneinung_person($g, $z)));
            $m[] = count($person) === count($fehlt) ? 'Verneinung über die Person anders gesagt („' . grenz_sache_wort($person[0]['sache'], $eingaben) . '“)' : "„{$art}“ weggefallen";
        }
    }
    return $m;
}

/**
 * Ausformulieren darf Aufbau ergänzen, aber keine Verneinung der Person umgehen (Entscheidung ablauf): Eine Sache, die eine Eingabe zu FORM
 * oder PASST WENN verneint („ohne Lösungen“), steht in FORM und PASST WENN der Zuordnung in keinem Satz ohne Verneinung
 * („Lösungen am Ende“). Hart wie eine gedrehte Verneinung. Nur diese beiden Schritte: Eine Verneinung in der Lage („ich verstehe
 * keine Brüche“) beschreibt die Person, nicht die Antwort.
 */
function zuordnung_maengel_umgangen(array $z, array $w): array
{
    $form_rein = zuordnung_ohne_reste(implode("\n", [(string)($w['form'] ?? ''), ...array_map('strval', (array)($w['passt_wenn'] ?? []))]));
    $e_form = array_merge(...array_map('text_einheiten', [$z['form'], ...$z['passt_wenn'], '']));
    // schränkt die Verneinung der Person nur eine Eigenschaft der Sache ein („Keine Frage nur mit Ja oder Nein“) und nennt sie dieselbe
    // Sache selbst auch ohne Verneinung („Vorne eine Frage“), verneint sie die Sache nicht: Ein Satz ohne Verneinung umgeht dann nichts.
    // Eine Verneinung der Sache selbst („Ohne Lösungen“) bleibt geschützt, auch wenn das Wort anderswo ohne Verneinung vorkommt.
    $e_rein = array_merge(...array_map('text_einheiten', [...(muster_split('/\n/u', $form_rein) ?: []), '']));
    $nur_eigenschaft = fn(string $s) => ($neg = array_filter($e_rein, fn($e) => zuordnung_sache_im_text($s, $e) && grenze_da('nicht/kein/ohne', $e))) !== []
        && array_filter($neg, fn($e) => muster_match('/(?<!\p{L})nur(?!\p{L})/iu', $e) !== 1) === []
        && array_filter($e_rein, fn($e) => zuordnung_sache_im_text($s, $e) && !grenze_da('nicht/kein/ohne', $e)) !== [];
    foreach (zuordnung_grenz_folge($form_rein)['nicht/kein/ohne'] as $s) {
        if ($s !== '' && !muster_match('/^\d/u', $s) && !$nur_eigenschaft($s)
            && array_filter($e_form, fn($e) => zuordnung_sache_im_text($s, $e) && !grenze_da('nicht/kein/ohne', $e)) !== []) {
            return ['„nicht/kein/ohne“ umgangen („' . grenz_sache_wort($s, $form_rein) . '“)'];
        }
    }
    return [];
}
