<?php
// Zuordnung: verschwundene und verlorene Angaben.

declare(strict_types=1);

/**
 * Seltene Inhaltswörter, die spurlos aus dem Prompt verschwunden sind: Wörter mit mindestens zwei Großbuchstaben (Kürzel) oder mit
 * einer Ziffer nach einem Buchstaben, aus den Eingaben und der Idee ohne Gesprächsreste.
 * Verschwunden heißt: steht im Prompt nicht als ganzes Wort (Groß- und Kleinschreibung egal, Mehrzahl auf -s oder -n zählt mit).
 * Dazu klein getippte Kürzel ohne Selbstlaut (kuerzel_klein()) und mit Selbstlaut in Stichwortlisten (kuerzel_vokal()); sie dürfen
 * auch ausgeschrieben dastehen (kuerzel_klein_da()), und direkt nach einer Zahl sind sie deren Einheit und da, wenn die Zahl im Prompt
 * steht. Roh eingesetzt zählt nicht: Ein Wort ist nur in einer Einheit da (Satz, Angabe, Prüfpunkt; text_einheiten()), die außer ihm
 * noch ein Wort ab vier Buchstaben hat, außer die Einheit steht genau so in den Eingaben.
 * Eine Eingabe, die großteils in Großbuchstaben getippt ist, hat keine Kürzel. Befund für den zweiten Versuch und die Auswahl,
 * kein Verwerfen: Ob das Wort Inhalt ist, entscheidet die Zuordnung.
 */
function zuordnung_verschwunden(array $w, string $idee, string $prompt): array
{
    $texte = [$idee, ...zuordnung_eingaben($w)];
    $eingaben = mb_strtolower(implode(' ', $texte));
    $roh = array_flip(array_map(fn($x) => mb_strtolower(trim($x, " .;,")), $texte));
    $einheiten = text_einheiten(implode("\n", prompt_zerlegen($prompt)));
    // die Einheiten, in denen ein Wort zählt: mit noch einem Wort ab vier Buchstaben oder genau so in den Eingaben
    $wo = function (string $wort) use ($einheiten, $roh): string {
        return implode("\n", array_filter($einheiten, function ($e) use ($wort, $roh) {
            muster_match_all('/\p{L}{4,}/u', $e, $x);
            return array_filter($x[0], fn($w) => mb_strtolower($w) !== mb_strtolower($wort)) !== [] || isset($roh[mb_strtolower(trim($e, " .;,"))]);
        }));
    };
    $zahlen = zuordnung_zahlen($prompt);
    $aus = [];
    foreach ($texte as $t) {
        $t = zuordnung_ohne_reste($t);
        // ein klein getipptes Kürzel direkt nach einer Zahl ist ihre Einheit („2. jg“, „5 bsp“): da, wenn die Zahl da ist
        muster_match_all('/(\d+)\s*\.?\s*(\p{L}+)/u', mb_strtolower($t), $einheit, PREG_SET_ORDER);
        $nach_zahl = array_column(array_filter($einheit, fn($e) => in_array($e[1], $zahlen, true)), 2);
        $gross = muster_match_all('/\p{Lu}/u', $t) > muster_match_all('/\p{Ll}/u', $t);
        foreach (muster_split('/[,;:.!?()\n]+/u', $t) ?: [] as $teil) {
            muster_match_all('/[\p{L}\d]+/u', $teil, $x);
            foreach ($x[0] as $wort) {
                $vokal = kuerzel_vokal($wort, $teil);
                if (!(wort_selten($wort, $gross) || kuerzel_klein($wort) || $vokal) || muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $wort)
                    || muster_match(PASST_LEERWORT, mb_strtolower($wort)) || muster_match('/^(?:ki|ai)$/iu', $wort)) {
                    // kein seltenes Wort, ein Gesprächswort („WTF“, „sec“), ein Leerwort ohne Inhalt (Slang wie „bro“, PASST_LEERWORT) oder der
                    // Empfänger des Prompts („die KI“ in einem Vorschlag): Im Prompt heißt er „du“
                    continue;
                }
                $da = $wo($wort);
                $klein = mb_strtolower($da);
                // ein Kürzel aus Großbuchstaben (bis fünf, ohne Ziffer) darf wie ein klein getipptes ausgeschrieben dastehen („BWL“)
                $aus_k = !muster_match('/\d/u', $wort) && mb_strlen($wort) <= 5
                    && kuerzel_klein_da(mb_strtolower($wort), $klein, $eingaben, (bool)muster_match('/[aeiouäöüy]/iu', $wort), $da);
                if (wort_selten($wort, $gross) && !$aus_k && !muster_match('/(?<![\p{L}\d])' . preg_quote(mb_strtolower($wort), '/') . '[sn]?(?![\p{L}\d])/u', $klein)
                    || (kuerzel_klein($wort) || $vokal) && !in_array($wort, $nach_zahl, true) && !kuerzel_klein_da($wort, $klein, $eingaben, $vokal, $da)) {
                    $aus[$wort] = "EINGABEN: „{$wort}“ fehlt (steht nirgends im Prompt)";
                }
            }
        }
    }
    return array_values($aus);
}

// Hauptwort an der Endung erkennbar, auch klein getippt („aufteilung“, „gesundheit“, „physik“, „energie“)
const GETIPPT_HAUPTWORT = '/(?:ung|ungen|heit|heiten|keit|keiten|schaft|schaften|tion|tionen|nis|nisse|tät|täten|ismus|ment|mente|ik|iken|ie|ien|ling|linge|tum|tümer)$/u';
// Wörter über das Anliegen selbst, kein Inhalt, der im Prompt stehen muss
const GETIPPT_KEIN_INHALT = '/^(?:vorbereitung\p{L}*|unterstützung|ahnung|hilfe|bitte|danke)$/u';

/**
 * Selbst getippte Hauptwörter, die spurlos aus dem Prompt verschwunden sind (Befund, nie hart: der zweite Versuch holt sie nach,
 * verworfen wird nichts). Selbst getippt sind die Idee und jede Eingabe, die klein beginnt (angetippte Vorschläge sind ganze Sätze
 * mit großem Anfang und dürfen umformuliert werden). Hauptwort: ab fünf Buchstaben großgeschrieben mitten im Satz oder mit einer
 * Hauptwortendung (GETIPPT_HAUPTWORT); keine Einheit einer Menge (KONZEPT_EINHEIT), kein Gesprächsrest. Verschwunden: kein Wort
 * derselben Sache im Prompt, weder mit gleichem Anfang (zuordnung_sache_gleich()) noch richtig geschrieben (ein Wort mit
 * demselben ersten Buchstaben, das die übrigen in derselben Reihenfolge enthält, wie ein ausgeschriebenes Kürzel in kuerzel_klein_da()).
 */
function zuordnung_getippt_verloren(array $w, string $idee, string $prompt): array
{
    $texte = array_filter([$idee, ...zuordnung_eingaben($w)], fn($t) => muster_match('/^\s*\p{Ll}/u', $t) === 1 || $t === $idee);
    $aus = [];
    foreach ($texte as $t) {
        $t = zuordnung_ohne_reste($t);
        muster_match_all('/(?<![\p{L}\d-])\p{L}{5,}(?![\p{L}\d-])/u', $t, $x, PREG_OFFSET_CAPTURE);
        foreach ($x[0] as [$wort, $pos]) {
            $k = mb_strtolower($wort);
            $gross = muster_match('/^\p{Lu}\p{Ll}/u', $wort) && $pos > 0 && !muster_match('/[.!?:]\s*$/u', substr($t, 0, $pos));
            if (!($gross || muster_match(GETIPPT_HAUPTWORT, $k)) || muster_match(GETIPPT_KEIN_INHALT, $k) || muster_match(FEIN_FUELLWORT, $k)
                || muster_match('/^' . KONZEPT_EINHEIT . '$/u', $k) || muster_match('/^' . DEUTEN_GESPRAECH . '$/iu', $k) || zuordnung_sache_im_text($k, $prompt)
                || muster_match('/(?<![\p{L}\d])' . implode('\p{L}*', array_map(fn($x) => preg_quote($x, '/'), mb_str_split($k))) . '/u', mb_strtolower($prompt))) {
                continue; // da ist auch die richtig geschriebene Form: ein Wort mit demselben Anfangsbuchstaben, das die übrigen in derselben Reihenfolge enthält (wie ein ausgeschriebenes Kürzel, kuerzel_klein_da(): „zsmfassung“ in „Zusammenfassung“)
            }
            $aus[$k] = "EINGABEN: „{$k}“ fehlt (steht nirgends im Prompt)";
        }
    }
    return array_values($aus);
}

// Rolle statt Name („lena huber“ -> „meine Freundin“, prompts/zuordnen.txt): eine Rolle im Text, die die Person nicht getippt hat
const ROLLE_WORT = '(?<!\p{L})(?:freund|freundin|lehrer|lehrerin|mitschüler|mitschülerin|mutter|vater|schwester|bruder|klassenkamerad\p{L}*|kollegin|kollege|chef|chefin|trainer|trainerin|nachbar|nachbarin)(?!\p{L})';
