<?php
// Die Quelle der Startseite als ein Text: die Vorlage mit allen Dateien aus web/seite/ an ihrer Stelle, Platzhalter noch nicht
// ersetzt. Gebaut wird die Seite von werkzeuge/seiten_bauen.py; hier lesen nur Tests und der Messlauf mit.

declare(strict_types=1);

function seite_quelle(string $wurzel): string
{
    $text = preg_replace_callback('/^\{\{SEITE (.+)\}\}\n/m', function (array $m) use ($wurzel): string {
        $teil = file_get_contents("$wurzel/web/seite/$m[1]");
        if ($teil === false) { fwrite(STDERR, "web/seite/$m[1] fehlt.\n"); exit(1); }
        return $teil;
    }, (string)file_get_contents("$wurzel/web/index-vorlage.html"));
    return (string)$text;
}

// Abschlussfrage (Entscheidung fragen): Wortlaut aus der Quelle der Seite (ERGAENZUNG, ergaenzungSchritt() in web/seite/programm/), nicht abgeschrieben;
// fehlt ein Teil, bricht der Lauf vor dem ersten Bildschirm ab, statt der Person einen anderen Bildschirm zu zeigen
function ergaenzung_seite(string $html): array
{
    $r = function (string $muster, string $in, string $was): string {
        if (!preg_match($muster, $in, $m)) { fwrite(STDERR, "Abschlussfrage: $was nicht in web/seite/ gefunden.\n"); exit(1); }
        return trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    };
    if (!preg_match('/function ergaenzungSchritt\(sch\)\{(.*?)\n\}/su', $html, $fn)) { fwrite(STDERR, "Abschlussfrage: ergaenzungSchritt() nicht in web/seite/ gefunden.\n"); exit(1); }
    return ['frage' => $r("/const ERGAENZUNG=\\{frage:'([^'\\\\]*)'/u", $html, 'ERGAENZUNG.frage'),
        'warum' => $r('/<b>Warum\?<\/b>(.*?)<\/div>/su', $fn[1], 'Warum-Text'),
        'platzhalter' => $r("/\\bph='([^'\\\\]*)'/u", $fn[1], 'Platzhalter'),
        'knopf' => $r('/data-weiter>([^<$]*?)\s*\$\{/u', $fn[1], 'Knopf'),
        'salat' => $r("/s\\.hinweis='([^'\\\\]*)'/u", $fn[1], 'Hinweis bei Zeichensalat'),
        // die Seite nimmt die Länge beim Bauen aus DEUTEN_MAX_TEXT (seiten_bauen.py); hier dieselbe Quelle
        'max' => $r('/maxlength="(\{\{DEUTEN_TEXT_MAX\}\})"/u', $fn[1], 'maxlength') !== '' ? DEUTEN_MAX_TEXT : 0];
}
