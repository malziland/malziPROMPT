<?php
// Zuordnung: Proben ohne einzelne Sätze, Eingaben ohne Aussage.

declare(strict_types=1);

// Meldungen, deren Satz der Server streichen darf: Erfundenes und Stil (dazu eine neue Zahl, ein Fach und eine Grenze, je eigens in
// zuordnung_proben()). Nicht: Bruchstücke (sie tragen gewählten Inhalt) und Verlorenes (das fehlt im Prompt ohnehin).
// Kurze Funktionswörter ohne eigenen Inhalt, die den Schutz in zuordnung_reparieren() nicht auslösen (Entscheidung nichts-geht-verloren)
const ZUORDNUNG_KURZ_LEER = ['ohne', 'über', 'bis', 'zur', 'zum', 'nach', 'vor', 'viel', 'hier', 'dort', 'ok', 'oke', 'dazu', 'mehr', 'auf', 'aus', 'bei', 'von',
    'für', 'mit', 'als', 'auch', 'noch', 'nur', 'oft', 'gar', 'beim', 'vom', 'ins', 'am', 'im', 'den', 'dem', 'des', 'ihm', 'ihn', 'mal', 'eh', 'pro', 'je',
    'wann', 'wer', 'wen', 'wem', 'wo', 'ob', 'bzw', 'usw', 'dann', 'denn', 'weil', 'sehr', 'kaum', 'bald', 'heut', 'erst', 'neu', 'alt', 'gut',
    // Füllwörter, die nie selbst Stoff sind (Entscheidung nichts-geht-verloren); Fürwörter, „nie“ und englische Wörter bleiben geschützt, sie sind oft der Stoff („its/it's“)
    'gern', 'fast', 'eher', 'nun', 'eben', 'naja', 'etwa', 'bloß', 'paar', 'wohl', 'eig', 'evtl'];

// Eine erfundene Bedingung (Wortliste „Schritt für Schritt“, „getrennt“, „in ganzen Sätzen“ …) streicht keinen Satz mehr: Die Liste nahm
// den Gehalt wieder heraus, den die KI ausformuliert (Entscheidung klassenwahl-und-lehrplan); sie bleibt Befund. Gestrichen wird
// weiter ein Teil, der nicht zur Art der Aufgabe passt (Lösungen bei einer Präsentation), und ein Satz ohne Festlegung.
const ZUORDNUNG_REPARABEL = 'passt nicht zu dieser Aufgabe|im Aufbau dazugekommen|ohne neue Festlegung|Gesprächsrest|Verneinung ohne Vorlage|widerspricht FORM|widerspricht den Eckdaten|ist offen, keine Angabe \\(steht in offen\\)';

/** Die Proben für zuordnung_reparieren(): Liste von [Beschreibung, geänderte Zuordnung]. */
function zuordnung_proben(array $z, array $maengel): array
{
    $treffer = []; // je Meldung ein Test: Trägt ein Satz das, was sie beanstandet?
    foreach ($maengel as $m) {
        if (muster_match('/^„([^“]+)“ dazugekommen$|^„(nicht\/kein\/ohne)“ umgangen/u', $m, $g) && isset(ZUORDNUNG_GRENZWORT[$g[1] !== '' ? $g[1] : $g[2]])) {
            $art = $g[1] !== '' ? $g[1] : $g[2];
            $treffer[] = fn(string $t) => grenze_da($art, $t);
        } elseif (muster_match('/^neue Zahl \(([^)]+)\)$/u', $m, $g)) {
            $zahlen = array_map('trim', explode(',', $g[1])); // der Satz, der die neue Zahl trägt (Entscheidung ablauf)
            $treffer[] = fn(string $t) => array_intersect(zuordnung_zahlen($t), $zahlen) !== [];
        } elseif (muster_match('/^Fach dazugekommen \(„([^“]+)“\)/u', $m, $g)) {
            $fach = '/(?<!\p{L})' . preg_quote($g[1], '/') . '(?!\p{L})/iu'; // der Satz, der das erfundene Fach trägt, ganz
            $treffer[] = fn(string $t) => muster_match($fach, $t) === 1;
        } elseif (muster_match('/' . ZUORDNUNG_REPARABEL . '/u', $m) && muster_match_all('/„([^“]+)“/u', $m, $q)) {
            foreach ($q[1] as $x) {
                $woerter = array_values(array_filter(muster_split('/[^\p{L}\d]+/u', mb_strtolower($x)) ?: [], fn($v) => mb_strlen($v) >= 3));
                $phrase = '/(?<!\p{L})' . muster_replace('/\s+/u', '\s+', preg_quote(mb_strtolower(trim($x)), '/')) . '(?!\p{L})/iu';
                $treffer[] = fn(string $t) => muster_match($phrase, $t) === 1
                    || count($woerter) > 1 && array_filter($woerter, fn($v) => !str_contains(mb_strtolower($t), $v)) === [];
            }
        }
    }
    $proben = [];
    $traegt = fn(string $t) => array_filter($treffer, fn($f) => $f($t)) !== [];
    foreach (['aufgabe', 'wozu', 'lage', 'form'] as $f) {
        $saetze = text_einheiten((string)$z[$f]);
        if (count($saetze) < 2 && $f !== 'lage' && $f !== 'form') {
            continue;
        }
        foreach ($saetze as $i => $satz) {
            if ($traegt($satz) && satz_streichbar($saetze, $i)) {
                $proben[] = ["$f: Satz gestrichen („{$satz}“)", [$f => implode(' ', array_diff_key($saetze, [$i => true]))] + $z];
            }
        }
    }
    foreach (['offen', 'fehlt', 'stoff', 'passt_wenn'] as $f) {
        foreach ((array)($z[$f] ?? []) as $i => $e) {
            if ($traegt((string)$e)) {
                $proben[] = ["$f: Eintrag gestrichen („{$e}“)", [$f => array_values(array_diff_key($z[$f], [$i => true]))] + $z];
            }
        }
    }
    // kein Umschreiben (Entscheidung eckdaten-und-form) und kein Wort mitten im Satz: ein Bruchstück in FORM, eine Zahl in PASST WENN, die FORM
    // widerspricht, und ein erfundenes Fach in einem Satz mit Inhalt der Person bleiben der KI (Nachfrage)
    return $proben;
}

// Wörter ohne Inhalt für einen Prüfpunkt: Fürwörter, Hilfs- und Füllwörter, Slang („oida“, „leiwand“, „nice“)
const PASST_LEERWORT = '/^(?:ich|i|du|er|sie|es|wir|ihr|man|mir|mich|dir|dich|uns|euch|ma|mi|di|der|die|das|den|dem|des|dass|ein\p{L}*|kein\p{L}*|und|oder|aber|wenn|weil|denn|ist|is|sind|bin|bist|war|wird|werden|sein|hat|haben|tu|tun|mach\p{L}*|gibt|geht|passt|nicht|nix|nichts|ned|net|nit|doch|ja|jo|nein|nö|na|voll|echt|ganz|sehr|so|schon|scho|eh|halt|mal|wie|was|wos|da|dann|jetzt|alles|alle|bissl|bisschen|oida|alter|digga|bro|bruh|brudi|leiwand|nice|cool|geil|krass|lit|safe|sheesh|top|super|gut|fein|fertig|klar|sicher|richtig|gscheit|gscheid|lol|xd|halt|wurscht|egal|hm+|äh+m*|öh+|nope|jaja|jep|yep|ok|okay|müde|lust)$/u';

/**
 * Hat eine freie Eingabe keine prüfbare Aussage zum Ergebnis (Beschimpfung, Abwertung, Slang ohne Inhalt, nur Satzzeichen oder Emojis,
 * sehr kurz ohne Hauptwort)? $bezug: Idee, AUFGABE, FORM und Inhalte; ein Wort daraus ist immer Inhalt, ebenso eine Zahl und ein
 * Hauptwort (groß mitten im Satz oder mit Hauptwort-Endung). Ohne Inhalt bleibt ein Text, wenn nach Abzug von Gesprächsrest
 * (ZUORDNUNG_GESPRAECH, MUSTER_UNSICHER) und Leerwörtern (PASST_LEERWORT, FEIN_FUELLWORT) nichts übrig ist, wenn eine Abwertung
 * höchstens zwei Wörter übrig lässt oder wenn höchstens drei Wörter dastehen und keines fünf Buchstaben hat („kurz halt“).
 */
function eingabe_ohne_aussage(string $x, string $bezug = ''): bool
{
    $x = trim($x);
    if (!muster_match('/[\p{L}\d]/u', $x) || muster_match('/' . MUSTER_EGAL . '/iu', $x) || muster_match('/' . MUSTER_NICHTS . '/iu', $x)) {
        return true;
    }
    $rest = (string)muster_replace('/' . ZUORDNUNG_GESPRAECH . '|' . MUSTER_UNSICHER . '/iu', ' ', $x, -1, $abwertung);
    if (muster_match('/\d/u', $rest)) {
        return false;
    }
    muster_match_all('/\p{L}+/u', $rest, $w, PREG_OFFSET_CAPTURE);
    $alle = $w[0];
    $inhalt = array_values(array_filter($alle, fn($v) => !muster_match(PASST_LEERWORT, $k = mb_strtolower($v[0])) && !muster_match(FEIN_FUELLWORT, $k)));
    if ($inhalt === []) {
        return true;
    }
    $bezug = mb_strtolower($bezug);
    foreach ($inhalt as [$wort, $pos]) {
        $k = mb_strtolower($wort);
        $gross = muster_match('/^\p{Lu}\p{Ll}/u', $wort) && $pos > 0 && !muster_match('/[.!?:]\s*$/u', substr($rest, 0, $pos));
        if (mb_strlen($k) >= 4 && zuordnung_sache_im_text($k, $bezug) || $gross || muster_match(GETIPPT_HAUPTWORT, $k) && mb_strlen($k) >= 6) {
            return false;
        }
    }
    if ($abwertung > 0) {
        return count($inhalt) <= 2;
    }
    // ohne Aussage ist nur, was nach Leer-, Füll- und Gesprächswörtern kein Inhaltswort hat: Ein Bindewort, Verhältniswort
    // oder Fürwort (KUERZEL_KEIN, DEUTEN_STOPPWORT) und ein Wort aus zwei Buchstaben („ok“, „ka“) tragen nichts; jedes andere Wort trägt eine
    // Aussage, auch kurz und klein getippt („als quiz“, „mit bild“, „als pdf“). Die Wortlänge ist kein Maß dafür.
    return array_filter($inhalt, fn($v) => mb_strlen($v[0]) >= 3 && !in_array($k = mb_strtolower($v[0]), KUERZEL_KEIN, true) && !in_array($k, DEUTEN_STOPPWORT, true)) === [];
}

/**
 * Die gewählten Teile ohne Prüfpunkte ohne Aussage (eingabe_ohne_aussage(), Entscheidung ablauf): Eine freche oder leere freie
 * Antwort auf die PASST-WENN-Frage wird nie Prüfpunkt, weder in der Zuordnung noch in der zusammengesetzten Fassung; dann gelten die
 * übrigen Prüfpunkte, sonst der feste Prüfsatz.
 */
function passt_wenn_mit_aussage(array $w): array
{
    if (!is_array($w['passt_wenn'] ?? null)) {
        return $w;
    }
    $bezug = implode(' ', array_map('strval', [$w['idee'] ?? '', $w['aufgabe'] ?? '', $w['form'] ?? '', ...(array)($w['inhalte'] ?? [])]));
    $w['passt_wenn'] = array_values(array_filter($w['passt_wenn'], fn($p) => !is_string($p) || !eingabe_ohne_aussage($p, $bezug)));
    return $w;
}

/**
 * Befund: ein Gesprächsrest steht wörtlich in einem Baustein der Zuordnung („Plf nächste Woche, will nicht wieder abkacken.“, „Ist mir
 * egal.“). zuordnung_reparieren() streicht den Satz; Inhalt daneben bleibt nur, wenn ihn die Zuordnung neu formuliert. Unsicherheit
 * („Ich habe keine Idee für …“, „Ich weiß nicht, wie …“) ist kein Gesprächsrest: In der Lage beschreibt sie, wo die Person hängt (Entscheidung ablauf).
 */
function zuordnung_gespraechsrest(array $z): array
{
    $aus = [];
    foreach (['AUFGABE' => [$z['aufgabe']], 'WOZU' => [$z['wozu']], 'HINTERGRUND' => [$z['lage'], ...$z['stoff']], 'FORM' => [$z['form']], 'PASST WENN' => $z['passt_wenn']] as $name => $texte) {
        foreach ($texte as $t) {
            if (muster_match('/' . GESPRAECHSREST . '/iu', (string)$t, $x)) { // dieselbe Definition wie der Vermerk (Entscheidung fragen)
                $aus[] = "$name: Gesprächsrest („" . trim($x[0]) . '“)';
            }
        }
    }
    return array_values(array_unique($aus));
}
