<?php
// Eigenes Material erkennen und der Satz dazu.

declare(strict_types=1);

// Die Wörter für eigenes Material, eine Liste für MATERIAL_EIGEN und MATERIAL_VERNEINT
const MATERIAL_WORT = '(?:\p{L}*text|\p{L}*texte|\p{L}*textes|notiz\p{L}*|\p{L}*mitschrift\p{L}*|lebenslauf\p{L}*|lebensläuf\p{L}*|präsentation\p{L}*|präsi|folien|entwurf\p{L}*|entwürf\p{L}*|hausübung\p{L}*|hü|aufsatz\p{L}*|aufsätz\p{L}*'
    . '|referat\p{L}*|zusammenfassung\p{L}*|unterlagen|skript\p{L}*|lernzettel\p{L}*|arbeit|(?:haus|seminar|fach|diplom|abschluss|projekt|gruppen)arbeit\p{L}*|vwa|bewerbung\p{L}*|motivationsschreiben|anschreiben'
    . '|gedicht\p{L}*|rede|brief\p{L}*|e-?mail\p{L}*|protokoll\p{L}*|hefteintr\p{L}*|heft|notes|essay|draft)(?!\p{L})';
// Besitz- oder Bezugswort in Ich-, Wir- oder Du-Form (Entscheidung entscheidung-und-material): Die Knöpfe sprechen die Person mit du an („Feedback zu deinem
// Verkaufsgespräch“), ihre Sätze stehen in der Ich-Form („mein Lohnzettel“)
const MATERIAL_BESITZ = '(?:mein|meine|meinen|meinem|meiner|meines|meins|mei|unser|unsere|unseren|unserem|unserer|unseres|dein|deine|deinen|deinem|deiner|deines|deins'
    . '|euer|eure|euren|eurem|eurer|eures|my|our|your)';
// Verhältnis-, Geschlechts- und Bindewörter: Danach gehört ein Hauptwort nicht mehr zum Besitzwort davor („meine Lehrerin zur Hausübung“)
const MATERIAL_BESITZ_ENDE = '(?:in|im|an|am|auf|aus|bei|beim|mit|nach|von|vom|zu|zum|zur|über|für|fürs|durch|gegen|ohne|um|wegen|und|oder|aber|dass|der|die|das|den|dem|des|ein|eine|einen|einem|einer|eines)(?!\p{L})';
// Bezug auf eigenes Material („aus meiner Mitschrift“, „meine Notizen“, „bei meinem Lebenslauf“): Besitzwort, höchstens zwei Wörter, Material
const MATERIAL_EIGEN = '(?<!\p{L})' . MATERIAL_BESITZ . '(?:\s+(?!' . MATERIAL_BESITZ_ENDE . ')\p{L}+){0,2}?\s+' . MATERIAL_WORT;
// Tätigkeiten an etwas, das schon da ist und gelesen werden muss (Entscheidung entscheidung-und-material): lesen, zusammenfassen, prüfen, korrigieren, übersetzen,
// kürzen, überarbeiten, verbessern, bewerten, Rückmeldung, Fehler. Keine Neuanfertigung und keine Planung (MATERIAL_NEU, MATERIAL_PLAN).
const MATERIAL_TUN_STUECK = '(?:durch|gegen)?(?:les|lese|lesen|liest|lies)|zusammenfass\p{L}*|zusammengefasst|(?:über)?prüf(?:e|en|st|t)?|überprüfung|kontrollier\p{L}*'
    . '|korrigier\p{L}*|korrektur\p{L}*|durchschau\p{L}*|durchgeh\p{L}*|check(?:e|en|st|t)?|übersetz\p{L}*|kürz(?:e|en|st|t)?|überarbeit\p{L}*|verbesser\p{L}*'
    . '|bewert\p{L}*|analysier\p{L}*|feedback|rückmeldung\p{L}*|fehler\p{L}*';
// Dazu Erklären: Es setzt nur mit Besitzwort etwas Vorhandenes voraus („erklär mir meinen Lohnzettel“, nicht „erklär mir die Photosynthese“).
// „zusammen“ am Ende des Satzteils ist der zweite Teil von „fass … zusammen“.
const MATERIAL_TUN = '(?<!\p{L})(?:' . MATERIAL_TUN_STUECK . '|erklär\p{L}*)(?!\p{L})|(?<!\p{L})zusammen\s*$';
// Was die Person selbst ist, kann, will oder vor sich hat, ist ihre Lage und kein Material, auch mit einer Tätigkeit davor
// („verbessere meine Note“, „erklär mir meine Möglichkeiten“, „prüf mein Wissen“, „den Stoff meiner Schularbeit“)
const MATERIAL_LAGE = '(?:wissen|kenntnis\p{L}*|noten?|stärke\p{L}*|schwäche\p{L}*|fähigkeit\p{L}*|möglichkeit\p{L}*|chance\p{L}*|option\p{L}*|rechte?|pflicht\p{L}*|zukunft'
    . '|ziele?|interessen?|leistung\p{L}*|aussprache|meinung|gefühle?|entscheidung|wahl|lage|situation|zeit|\p{L}*(?:test|schularbeit|prüfung|klausur|matura|lernzielkontrolle)\p{L}*)';
// Wörter, die eine Nennung nach dem Besitzwort beenden: Präpositionen, Artikel, Bindewörter, Fürwörter, Hilfsverben
const MATERIAL_GRUPPE_ENDE = '(?:in|im|an|am|auf|aus|bei|beim|mit|nach|von|vom|zu|zum|zur|über|für|fürs|durch|gegen|ohne|um|und|oder|aber|der|die|das|den|dem|des|ein|eine|einen|einem|einer|eines'
    . '|mir|mich|dir|dich|uns|es|ich|du|bitte|nicht|kurz|ganz|genau|noch|ist|sind|war|hat|habe|hab|kann|soll|muss|will|zusammen)';
// Ein Satzteil endet an Satzzeichen und vor einem Nebensatz („erklär mir, warum mein Freund sauer ist“: der Freund ist kein Material)
const MATERIAL_SATZTEIL = '/[.,;:!?\n]+|(?=(?<!\p{L})(?:warum|wieso|weshalb|wie|was|ob|dass|weil|wenn|wann|wo|damit|obwohl)(?!\p{L}))/iu';
// Material, das die Person verneint („Ich habe noch keine fertige Präsentation“, „ohne Notizen“): Es gibt nichts mitzugeben.
const MATERIAL_VERNEINT = '(?<!\p{L})(?:kein|keine|keinen|keinem|keiner|ohne|no)(?:\s+\p{L}+){0,2}?\s+' . MATERIAL_WORT;
// Vor dem Besitzwort: Das Material entsteht erst („schreib mir meinen Lebenslauf“), ist nur der Zweck oder Anlass („für mein Referat“,
// „wegen meiner Diplomarbeit“, „über meine VWA“) oder nur das, was die KI neu plant („den Aufbau meiner Präsentation“, „Ideen zu meinem
// Referat“). In allen drei Fällen gibt die Person nichts mit.
// MATERIAL_ENTSTEHT sind die ersten beiden Fälle; sie gelten auch nach einer Tätigkeit am Vorhandenen (material_bearbeitet()).
const MATERIAL_ENTSTEHT = '(?<!\p{L})(?:schreib\p{L}*|erstell\p{L}*|verfass\p{L}*|entwirf|entwerf\p{L}*|mach\p{L}*\s+(?:mir|uns))(?:\s+(?:mir|uns|bitte|einfach|noch))*'
    . '|(?<!\p{L})(?:für|fürs|zum|zur|wegen|über|bezüglich)';
const MATERIAL_NEU = '(?:' . MATERIAL_ENTSTEHT . '|(?<!\p{L})(?:aufbau|gliederung|struktur|idee|ideen|konzept|thema|themen|titel|plan)(?:\s+(?:für|zu|von|in))?)\s*$';

// Nach dem Material im selben Satzteil: Es wird erst geplant oder neu gemacht („wie ich mein Referat über Hip-Hop aufbauen kann“,
// „meine Präsentation gestalten“, „meinen Lebenslauf zu schreiben“, „mit meiner VWA anfangen“). Nur Grundform oder zu-Form am Ende des
// Satzteils, kein neues Ding dazwischen („aus meinen Notizen ein Referat schreiben“: die Notizen sind Material) und kein „neu“,
// „nochmal“, „besser“ davor (das überarbeitet Vorhandenes). Überarbeiten, prüfen, kürzen, verbessern zählen nie.
const MATERIAL_PLAN = '^(?:\s+(?!(?:ein|eine|einen|einem|einer|eines)(?!\p{L}))[\p{L}\d-]+){0,5}?\s+(?<!neu\s)(?<!nochmal\s)(?<!besser\s)(?<!anders\s)(?<!neu\szu\s)(?<!nochmal\szu\s)(?<!besser\szu\s)(?<!anders\szu\s)'
    . '(?:auf(?:zu)?bauen|an(?:zu)?fangen|an(?:zu)?gehen|vor(?:zu)?bereiten|auf(?:zu)?ziehen|(?:zu\s+)?(?:gestalten|schreiben|beginnen|gliedern|strukturieren|planen|starten|entwerfen|erstellen|verfassen|machen|halten))'
    . '(?:\s+(?:kann|könnte|soll|sollte|muss|will|möchte|kann\?|soll\?))?\s*(?:[.,;:!?]|$)';
// Vor dem Material: Präposition einer Quelle („aus meinen Notizen“, „anhand meiner Mitschrift“) – dann ist es Material, auch mit Planungsverb
const MATERIAL_QUELLE = '(?<!\p{L})(?:aus|anhand|von|mit\s+hilfe|mithilfe|basierend\s+auf|nach)\s*$';
// Ein Wort, das auch eine Tätigkeit nennt („meine Arbeit im Stall“, Entscheidung fragen): Allein mit Besitzwort belegt es kein Material, nur als
// Quelle (MATERIAL_QUELLE: „aus meiner Arbeit“) oder wenn die KI etwas daran tut (material_bearbeitet(): „Feedback zu meiner Arbeit“).
// Zusammengesetzte Wörter („Seminararbeit“, „Hausarbeit“) nennen immer ein Schriftstück.
const MATERIAL_AUCH_TUN = '(?:arbeit)';
// Was gelernt oder geübt wird („mit meinem Sohn lesen üben“, „das Lesen lernen“), ist eine Fähigkeit, keine Tätigkeit an etwas Vorhandenem
// (Entscheidung fragen): die Tätigkeit direkt vor einem Lern-Zeitwort, höchstens ein Wort dazwischen
const MATERIAL_GEUEBT = '(?<!\p{L})(?:' . MATERIAL_TUN_STUECK . ')(?=(?:\s+(?!und|oder)\p{L}+)?\s+(?:lern\p{L}*|üb(?:e|en|st|t)|geübt|gelernt)(?!\p{L}))';
// Eine Nachricht an jemanden („Mail an meine Lehrerin“): Sie entsteht neu, und eigene Arbeit, die sie erwähnt, ist ihr Thema
const MATERIAL_NACHRICHT = '(?:\p{L}*mail|\p{L}*nachricht|\p{L}*brief|sms|anfrage)\s+an(?!\p{L})';

/**
 * Nennt die Person eigenes Material, das sie mitgibt? Zwei Wege, ein Grundsatz (Entscheidung entscheidung-und-material): Die Aufgabe bezieht sich auf etwas, das schon
 * existiert und das die Person hat oder bekommen hat. (1) Ein Besitzwort vor einer Arbeit (MATERIAL_EIGEN) irgendwo in dem, was sie
 * getippt oder angetippt hat: Idee, AUFGABE, Inhalte, Vorwissen, wo sie hängt. (2) In Idee oder AUFGABE eine Tätigkeit am Vorhandenen
 * an etwas mit Besitzwort, gleich welches Ding (material_bearbeitet(): „Erklär mir meinen Lohnzettel“, „Feedback zu deinem
 * Verkaufsgespräch“). Der hintergrund_satz zählt nicht: Ihn schreibt die KI, er steht auf keinem Bildschirm, und ein „wegen meiner
 * Diplomarbeit“ darin ist ihr Wort, nicht das der Person. Nicht, wenn das Material erst entsteht, nur Zweck oder Anlass ist oder die KI es
 * erst plant: davor (MATERIAL_NEU) oder danach im selben Satzteil (MATERIAL_PLAN, außer nach einer Quelle, MATERIAL_QUELLE). Nicht, wenn
 * die Person dasselbe Material verneint (MATERIAL_VERNEINT: „Ich habe noch keine fertige Präsentation“). Bei einer neuen Nachricht an
 * jemanden zählt (1) nur nach einer Quelle (material_nachricht()).
 */
function material_eigen(array $w): bool
{
    if (material_bearbeitet((string)($w['idee'] ?? '')) || material_bearbeitet((string)($w['aufgabe'] ?? ''))) {
        return true;
    }
    $t = implode("\n", array_map('strval', [$w['idee'] ?? '', $w['aufgabe'] ?? '',
        ...(array)($w['inhalte'] ?? []), ...(array)($w['vorwissen'] ?? []), ...(array)($w['haengt'] ?? [])]));
    // verneintes Material (MATERIAL_VERNEINT): Dasselbe Wort mit Besitzwort ist keine Vorlage für den Material-Satz (die Person sagt, es gibt es nicht)
    muster_match_all('/' . MATERIAL_VERNEINT . '/iu', $t, $nein);
    $verneint = array_map(fn($s) => (string)muster_replace('/^.*\s/su', '', $s), $nein[0] ?? []);
    $nachricht = material_nachricht(($w['idee'] ?? '') . "\n" . ($w['aufgabe'] ?? ''));
    muster_match_all('/' . MATERIAL_EIGEN . '/iu', $t, $x, PREG_OFFSET_CAPTURE);
    foreach ($x[0] as [$treffer, $pos]) {
        $wort = (string)muster_replace('/^.*\s/su', '', $treffer);
        if (array_filter($verneint, fn($v) => eckdaten_sache_gleich($v, $wort)) !== []) {
            continue;
        }
        // die 60 Byte davor an Zeichengrenzen: ein halbes „ä“ am Anfang ließe preg_match scheitern, und das zählte als Material
        $davor = mb_strcut($t, max(0, $pos - 60), min(60, $pos), 'UTF-8');
        $danach = (string)muster_replace('/[\n].*$/su', '', substr($t, $pos + strlen($treffer)));
        $quelle = muster_match('/' . MATERIAL_QUELLE . '/iu', $davor) === 1;
        if (muster_match('/' . MATERIAL_NEU . '/iu', $davor) || !$quelle && ($nachricht || muster_match('/' . MATERIAL_PLAN . '/iu', $danach)
            || muster_match('/^' . MATERIAL_AUCH_TUN . '$/iu', $wort) === 1)) {
            continue;
        }
        return true;
    }
    return false;
}

/** Soll eine neue Nachricht an jemanden entstehen (MATERIAL_NACHRICHT)? Mit Besitzwort davor („meinen Brief an die Firma“) gibt es sie schon. */
function material_nachricht(string $text): bool
{
    $neu = (string)muster_replace('/(?<!\p{L})' . MATERIAL_BESITZ . '(?:\s+\p{L}+){0,2}?\s+' . MATERIAL_NACHRICHT . '/iu', ' ', $text);
    return muster_match('/(?<!\p{L})' . MATERIAL_NACHRICHT . '/iu', $neu) === 1;
}

/**
 * Satzteile (MATERIAL_SATZTEIL), dazu getrennt vor „und/oder“ mit neuer Besitz-Nennung: Eine Tätigkeit gehört zu ihrer eigenen
 * Nennung („meine Noten verbessern und meine Lehrerin überzeugen“, Entscheidung entscheidung-und-material). Ein Satzteil, der mit
 * einer Tätigkeit am Vorhandenen und einem Rückverweis beginnt („prüf ihn“), gehört zum Satzteil davor („Mein Code funktioniert nicht, prüf ihn“).
 */
function material_satzteile(string $text): array
{
    $teile = [];
    foreach ((array)muster_split(MATERIAL_SATZTEIL, $text) as $st) {
        foreach ((array)muster_split('/\s(?:und|oder|sowie)\s(?=(?:' . MATERIAL_BESITZ . ')\s)/iu', (string)$st) as $x) {
            $x = trim((string)$x);
            if ($teile !== [] && muster_match('/^(?:' . MATERIAL_TUN_STUECK . ')\p{L}*\s+(?:ihn|sie|es|das|den|die)(?!\p{L})/iu', $x)) {
                $teile[count($teile) - 1] .= ' ' . $x;
            } else {
                $teile[] = $x;
            }
        }
    }
    return $teile;
}

/** Die Wörter der Nennung nach dem Besitzwort, bis die Gruppe endet (MATERIAL_GRUPPE_ENDE) oder eine Tätigkeit kommt. */
function material_gruppe(string $nennung): array
{
    $gruppe = [];
    $woerter = (array)muster_split('/\s+/u', trim($nennung));
    foreach ($woerter as $i => $wort) {
        // ein Mittelwort als Eigenschaft vor einem Hauptwort („meiner korrigierten Schularbeit“) gehört zur Nennung, keine Tätigkeit
        $eigenschaft = isset($woerter[$i + 1]) && muster_match('/^' . MATERIAL_ZURUECK . '$/iu', $wort) && muster_match('/^\p{Lu}/u', (string)$woerter[$i + 1]);
        if (muster_match('/^(?:' . MATERIAL_GRUPPE_ENDE . ')$/iu', $wort) || !$eigenschaft && muster_match('/^(?:' . MATERIAL_TUN . ')/iu', $wort)) {
            break;
        }
        $gruppe[] = $wort;
    }
    return $gruppe;
}

/**
 * ein Empfänger im Wemfall nach „erklär“ oder „zeig“ („Erklär meinem Bruder die Bruchrechnung“, „Erklär meiner Schwester, wie …“):
 * Ihm wird erklärt, er wird nicht bearbeitet (Entscheidung entscheidung-und-material)
 */
function material_empfaenger(string $davor, string $besitz, string $danach): bool
{
    return muster_match('/(?<!\p{L})(?:erklär|zeig|bring)\p{L}*\s+(?:\p{L}+\s+)?$/iu', $davor) && muster_match('/^(?:meinem|meiner|unserem|unserer|deinem|deiner|eurem|eurer)$/iu', (string)muster_replace('/\s.*$/su', '', ltrim($besitz)))
        && muster_match('/^\s*(?:$|,|(?:der|die|das|den|dem|ein|eine|einen|mein\p{L}*|dein\p{L}*|unser\p{L}*|wie|was|warum|wieso|ob|dass)(?!\p{L}))/iu', $danach);
}

/**
 * Bearbeitet ein Text (Idee oder AUFGABE) etwas Vorhandenes mit Besitzwort (Entscheidung entscheidung-und-material)? Ja, wenn in einem Satzteil (MATERIAL_SATZTEIL)
 * eine Tätigkeit am Vorhandenen steht (MATERIAL_TUN) und ein Besitzwort in Ich-, Wir- oder Du-Form (MATERIAL_BESITZ, dazu „eigene“) mit
 * einer Nennung danach (bis zu drei Wörter bis MATERIAL_GRUPPE_ENDE), die nicht die Lage der Person ist (MATERIAL_LAGE). Nicht, wenn das
 * Ding erst entsteht oder nur Zweck ist (MATERIAL_ENTSTEHT direkt davor), erst geplant wird (MATERIAL_PLAN danach, außer nach einer
 * Quelle) oder der Text eine Abfrage ist („Frag mich ab und korrigier meine Antworten“: die Antworten entstehen erst). Welches Ding es
 * ist, spielt keine Rolle: Lohnzettel, Artikel, Arbeitsblatt, Code, Handyrechnung.
 */
function material_bearbeitet(string $text): bool
{
    if (trim($text) === '' || muster_match('/(?<!\p{L})(?:quiz\p{L}*|abfrag\p{L}*|frag\p{L}*\s+mich)(?!\p{L})/iu', $text)) {
        return false;
    }
    foreach (material_satzteile($text) as $teil) {
        $teil = trim((string)$teil);
        // die Nennung als Vorausblick: Eine zweite Nennung in den drei Wörtern danach („mein Lehrer kann meine Arbeit nicht lesen“) zählt
        // eigens; für sie gilt nur die Tätigkeit nach der vorigen Nennung („Erklär mir meine Rechte gegenüber meinem Chef“ ist kein Material)
        if (!muster_match_all('/(?<!\p{L})(?:' . MATERIAL_BESITZ . '|eigene|eigenen|eigenem|eigener|eigenes)\s+(?=((?:[\p{L}\d-]+\s*){1,3}))/iu', $teil, $x, PREG_OFFSET_CAPTURE | PREG_SET_ORDER)) {
            continue;
        }
        $vorher_ende = 0;
        foreach ($x as $treffer) {
            $tun_ab = $vorher_ende;
            $vorher_ende = $treffer[1][1] + strlen((string)muster_replace('/\s.*$/su', '', $treffer[1][0]));
            $gruppe = material_gruppe($treffer[1][0]);
            $davor = substr($teil, 0, $treffer[0][1]);
            // eine Prüfung oder Schularbeit ist Lage, außer sie liegt korrigiert vor („meine Schularbeit korrigiert zurückbekommen“,
            // „meine korrigierte Schularbeit“): Dann hat die Person sie und gibt sie mit (Entscheidung entscheidung-und-material)
            $vorhanden = muster_match('/^\s*(?:\p{L}+\s+)?' . MATERIAL_ZURUECK . '/iu', substr($teil, $treffer[1][1] + strlen(implode(' ', $gruppe))))
                || array_filter($gruppe, fn($g) => muster_match('/^' . MATERIAL_ZURUECK . '$/iu', $g) === 1) !== [];
            if ($gruppe === [] || !$vorhanden && array_filter($gruppe, fn($g) => muster_match('/^' . MATERIAL_LAGE . '$/iu', $g) === 1) !== []) {
                continue;
            }
            if (material_empfaenger($davor, $treffer[0][0], substr($teil, $treffer[1][1] + strlen(implode(' ', $gruppe))))) {
                $vorher_ende = $tun_ab; // die Tätigkeit davor gilt dann für die nächste Nennung („Erklär meinem Bruder meinen Lohnzettel“)
                continue;
            }
            if (material_handelnd($davor, $treffer[0][0], substr($teil, $treffer[1][1] + strlen($gruppe[0])))) {
                continue;
            }
            $nach_gruppe = substr($teil, $treffer[1][1] + strlen(implode(' ', $gruppe)));
            $ohne_gruppe = substr($davor, $tun_ab) . ' ' . $nach_gruppe; // die Tätigkeit steht außerhalb der Nennung („meine Zusammenfassung“ ist keine)
            $ohne_gruppe = (string)muster_replace('/' . MATERIAL_GEUEBT . '/iu', ' ', $ohne_gruppe); // geübt, nicht an der Nennung getan
            if (!muster_match('/' . MATERIAL_TUN . '/iu', trim($ohne_gruppe))
                || muster_match('/(?:' . MATERIAL_ENTSTEHT . ')\s*$/iu', $davor)
                || !muster_match('/' . MATERIAL_QUELLE . '/iu', $davor) && muster_match('/' . MATERIAL_PLAN . '/iu', $nach_gruppe)) {
                continue;
            }
            return true;
        }
    }
    return false;
}

// Wer eine Tätigkeit lernt, kann oder soll, ist kein Material (Entscheidung entscheidung-und-material): „mein Sohn
// lernt lesen“. Bindewörter, die vor dem Satzgegenstand am Anfang eines Satzteils stehen dürfen; Besitzwörter, die Satzgegenstand sein können
// (Werfall); Zeitwörter, die eine Grundform regieren, in Er-Form und Mehrzahl: lernen und üben, deren Satzgegenstand immer der Lernende ist
// („lernt die Uhr lesen“), und Modal- und Hilfszeitwörter, die nur ohne Ergänzung dazwischen zählen („kann noch nicht lesen“, nicht „mein Code
// kann die Datei nicht lesen“); Umstands- und Verneinungswörter, die dazwischen stehen dürfen; ein anderer Satzgegenstand dazwischen
const MATERIAL_BINDEWORT = '(?:und|aber|denn|weil|dass|wenn|ob|da|doch|also|oder|sondern|warum|wieso|weshalb|wie|was|wann|wo|damit|obwohl)';
const MATERIAL_WERFALL = '(?:mein|meine|mei|unser|unsere|dein|deine|euer|eure|my|our|your)';
const MATERIAL_LERNT = '(?:lernt|lernen|übt|üben)';
const MATERIAL_REGIERT = '(?:kann|können|will|wollen|muss|müssen|soll|sollen|darf|dürfen|möchte|möchten|mag|mögen|versucht|versuchen|probiert|probieren|hat|haben|wird|werden|fängt|fangen|beginnt|beginnen)';
const MATERIAL_UMSTAND = '(?:noch|nicht|nie|gar|kaum|schon|gerade|richtig|gut|besser|endlich|jetzt|erst|so|sehr|ganz|immer|wieder|allein|alleine|selbst|selber|auch|bald|langsam|morgen|heute|zu|an)';
const MATERIAL_ANDERER = '(?:ich|du|wir|ihr|man)';
// Mittelwörter, die sagen, dass eine Prüfung oder Arbeit schon korrigiert vorliegt (material_bearbeitet())
const MATERIAL_ZURUECK = '(?:korrigiert\p{L}*|benotet\p{L}*|bewertet\p{L}*|zurückbekommen|zurückgegeben|ausgebessert\p{L}*)';

/**
 * Ist eine Besitz-Nennung der Handelnde statt des bearbeiteten Dings (Entscheidung entscheidung-und-material)?
 * Material ist etwas, das die Person hat und das bearbeitet wird; wer eine Tätigkeit lernt, kann oder soll, ist es nicht: Sie ist dann eine
 * Fähigkeit, keine Tätigkeit an Vorhandenem. Nach dem Satzbau, nicht nach einer Liste von Personen: Die Nennung eröffnet ihren Satzteil
 * ($davor nur Bindewörter), ihr Besitzwort kann Satzgegenstand sein ($nennung beginnt mit MATERIAL_WERFALL), und in $danach (nach dem ersten
 * Wort der Nennung) steht die Tätigkeit (MATERIAL_TUN) als Grundform nach einem Zeitwort, das sie regiert: nach lernen oder üben
 * (MATERIAL_LERNT: „lernt lesen“, „lernt die Uhr lesen“) oder nach einem Modal- oder Hilfszeitwort nur mit Umstandswörtern dazwischen
 * (MATERIAL_REGIERT, MATERIAL_UMSTAND: „kann noch nicht lesen“; „mein Code kann die Datei nicht lesen“ und „hat mich gebeten, ihren Text zu
 * korrigieren“ bleiben, wie sie sind), ohne anderen Satzgegenstand davor (MATERIAL_ANDERER: „mein Text ist zu lang, kannst du ihn kürzen“) und ohne
 * „du“ oder „ihr“ dahinter. Eine Tätigkeit in der Er-Form („meine Lehrerin korrigiert“, „mein Code prüft die Eingabe nicht“) und ein
 * Mittelwort („soll verbessert werden“) entscheiden nichts: Ob dort eine Person oder ein Ding handelt, sagt der Satzbau nicht; im Zweifel
 * gilt die Nennung wie bisher.
 */
function material_handelnd(string $davor, string $nennung, string $danach): bool
{
    if (!muster_match('/^\s*(?:' . MATERIAL_BINDEWORT . '\s+)*$/iu', $davor) || !muster_match('/^' . MATERIAL_WERFALL . '\s/iu', $nennung)
        || !muster_match('/' . MATERIAL_TUN . '/iu', $danach, $t, PREG_OFFSET_CAPTURE)) {
        return false;
    }
    $tun = trim($t[0][0]);
    $zwischen = substr($danach, 0, $t[0][1]);
    // wer Rückmeldung gibt, handelt („Mein Lehrer gibt mir nie Feedback“, Entscheidung entscheidung-und-material): „gibt“ mit dem Hauptwort als Ergänzung
    if (muster_match('/(?<!\p{L})(?:gibt|geben|gab|gaben)(?!\p{L})/iu', $zwischen) && muster_match('/^(?:feedback|rückmeldung\p{L}*)$/iu', $tun)) {
        return true;
    }
    if (!muster_match('/n$/iu', $tun) || muster_match('/(?<!\p{L})' . MATERIAL_ANDERER . '(?!\p{L})/iu', $zwischen)
        || muster_match('/^\s*(?:du|ihr)(?!\p{L})/iu', substr($danach, $t[0][1] + strlen($t[0][0])))) {
        return false; // nur eine Grundform; „kannst du ihn kürzen“, „liest du“: die KI tut es
    }
    if (muster_match('/(?<!\p{L})' . MATERIAL_LERNT . '(?!\p{L})/iu', $zwischen)) {
        return true;
    }
    return muster_match('/(?<!\p{L})' . MATERIAL_REGIERT . '(?:\s+' . MATERIAL_UMSTAND . ')*\s*$/iu', $zwischen) === 1;
}

/**
 * Der feste Material-Satz (SATZ_MATERIAL), wenn keine eigene Arbeit genannt ist (eigener_text leer) und die Person sich auf eigenes
 * Material bezieht (material_eigen()); sonst leer.
 */
function material_satz(array $w): string
{
    if (trim((string)($w['eigener_text'] ?? '')) !== '') {
        return '';
    }
    return material_eigen($w) ? SATZ_MATERIAL : '';
}
