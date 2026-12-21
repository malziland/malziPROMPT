<?php
// ERST FRAGEN: hat die Person selbst einen Wunsch dazu getippt?.

declare(strict_types=1);

// WOZU, wenn die Person keinen Zweck genannt hat (leer oder nur „egal“, „weiß nicht“): fester Satz statt eines erfundenen Zwecks.
// Er lädt die KI selbst zur Frage ein; ERST FRAGEN wiederholt sie nicht (ein Fakt, ein Ort: Entscheidung fragen).
const SATZ_WOZU_OFFEN = 'Wofür ich das Ergebnis brauche, sage ich dir, wenn du fragst.';

// Lernen ohne Übungsform (antwort_maengel()): Arten der Idee, bei denen keine Übungsform nötig ist, und Übungsformen
const LERNEN_ANDERE_ART = 'präsentation\p{L}*|präsentier\p{L}*|referat\p{L}*|vortrag\p{L}*|rede|folien?|präsi|powerpoint|ppt'
    . '|(?!lehrpl)\p{L}*plan|(?!lehrpl)\p{L}*pläne|planen|zeitplan\p{L}*|etappe\p{L}*|\p{L}*ablauf|\p{L}*abläufe|einteil\p{L}*|einzuteil\p{L}*|\p{L}*einteilung\p{L}*'
    . '|aufsatz\p{L}*|\p{L}*brief\p{L}*|e-?mail\p{L}*|mail\p{L}*|bewerbung\p{L}*|anschreiben|bericht\p{L}*|artikel\p{L}*|erzählung\p{L}*|geschichte|gedicht\p{L}*|zusammenfassung\p{L}*|text|texte|\p{L}+text'
    . '|rückmeldung\p{L}*|feedback|korrigier\p{L}*|korrektur\p{L}*|überprüf\p{L}*|kontrollier\p{L}*|bewert\p{L}*';
const LERNEN_UEBUNG = 'übung\p{L}*|übungs\p{L}*|üben|(?<!haus)aufgaben|quiz\p{L}*|abfrag\p{L}*|frag\p{L}*\s+mich\s+(?:\p{L}+\s+){0,4}?ab|\p{L}*lernkarte\p{L}*|karteikarte\p{L}*|arbeitsblatt\p{L}*|probe(?:test|schularbeit)\p{L}*';

// ---------- ERST FRAGEN aus den offenen Fragen des Ablaufs (Entscheidung fragen) ----------
// Welche Angaben eine Aufgabe braucht, sagt eine einzige Quelle: die Fragen, die im Ablauf wirklich gestellt wurden (Pflicht-Stichwort und
// Eckdaten-Fragen der KI zum gewählten Vorschlag, der Inhalte-Schritt). ERST FRAGEN fragt nur, was dort gefragt und nicht beantwortet
// wurde; einen Schritt, der entfallen ist, weil sein Inhalt schon feststand, fragt es nie (G1). Keine Wortregeln je Art der Aufgabe.
// Ein eigener Wunsch der Person zu ERST FRAGEN (Feld erst_fragen der Zuordnung) gilt nur, wenn eine Eingabe ihn trägt
// Grundsatz: ein Wunsch braucht die Aufforderung an die KI, wie sie mit dem Fragen umgeht: ein Frage-Zeitwort mit
// „mich/mir“ und einer Zeitangabe, eine Verneinung des Fragens, „keine/ohne Rückfragen“ oder „leg los“. Ein Hauptwort allein („Angebot und
// Nachfrage“, „Rückfragetechnik“) ist nie ein Wunsch, „frag mich nicht ab“ (Abfragen) auch nicht.
const ERST_FRAGEN_WUNSCH = '(?<!\p{L})(?:(?:frag|fragst|fragen)\s+(?:mich|mir)\s+(?:\p{L}+\s+){0,2}?(?:zuerst|vorher|erst|zuvor|bevor|vorab)'
    . '|(?<!die\s)(?<!der\s)(?<!den\s)(?:frag|fragen)\s+(?:mich\s+)?(?:nicht|nix|nichts|keine)(?![^.,;!?\n]*\sab(?!\p{L}))'
    . '|(?:keine|ohne)\s+(?:rück|nach|gegen)fragen|(?:keine|ohne)\s+fragen\s+(?:an\s+mich|stellen|zu\s+stellen)'
    . '|(?:stell|stelle|stellst)\s+(?:mir\s+)?(?:bitte\s+)?keine\s+(?:rück|nach|gegen)?fragen|(?:nicht|nie)\s+(?:nach|rück|zurück)?fragen(?!\s+zu)'
    . '|(?:leg|fang)\p{L}*\s+(?:\p{L}+\s+){0,2}?los|(?:leg|fang)\p{L}*\s+(?:gleich|sofort|direkt|einfach)\s+an|(?:gleich|sofort|direkt|einfach)\s+(?:los|anfangen|loslegen))(?!\p{L})';
const ERST_FRAGEN_TEILE = '[,;:]+|\s(?:und|aber|sondern|damit|weil|dass|wenn)\s'; // Satzteile für den Wunsch zu ERST FRAGEN

// Sprecherin ist nur eine Person (Lehrkraft, Familie, Freundeskreis, Anrede), nie ein Schriftstück („die hausübung sagt“)
const ERST_FRAGEN_SPRECHER = '(?<!\p{L})(?:(?:mein\p{L}*|unser\p{L}*|die|der|eine?r?)\s+(?:\p{L}+\s+)?(?:\p{L}*lehrer\p{L}*|prof\p{L}*|professor\p{L}*|mama|mami|mutter|papa|vater|eltern|bruder|schwester|oma|opa|tante|onkel|cousin\p{L}*|freund\p{L}*|kolleg\p{L}*|trainer\p{L}*|chef\p{L}*|klassenvorst\p{L}*|kv|direktor\p{L}*|betreuer\p{L}*|nachhilfe\p{L}*|mitschüler\p{L}*|klasse|tutor\p{L}*)|frau\s+\p{L}+|herr\s+\p{L}+|prof\p{L}*\s+\p{L}+)\s+(?:sagt|sagte|meint|meinte|hat\s+gesagt|hat\s+gemeint)(?:\s+(?:immer|oft|mal|auch|zu\s+mir))?\s*[:,]';

/** [Teil vor der Sprecherin, Rest ab der Sprecherin] oder null ohne Rede einer Dritten (ERST_FRAGEN_SPRECHER: nur Personen). */
function erst_fragen_rede_teilen(string $s): ?array
{
    if (muster_match('/' . ERST_FRAGEN_SPRECHER . '/iu', $s, $rede, PREG_OFFSET_CAPTURE) !== 1) return null;
    // „ich versteh nicht, was mein lehrer meint, …“: eine indirekte Frage, keine Rede
    if (muster_match('/(?<!\p{L})(?:was|wie|wenn|ob|dass)\s*$/iu', substr($s, 0, (int)$rede[0][1])) === 1) return null;
    return [substr($s, 0, (int)$rede[0][1]), substr($s, (int)$rede[0][1]), strlen($rede[0][0])];
}

/**
 * Der Satz ohne wiedergegebene Rede einer Dritten: Nach der Sprecherin („meine lehrerin sagt immer: …“, „mein
 * trainer sagt, …“) gehört alles zur Rede, bis ein eigener Teil kommt: mit Anschlusswort („also“, „deshalb“, „trotzdem“, „aber“) oder mit
 * „mich/mir“ an die KI. „wie gesagt“ ist keine Rede (keine Sprecherin).
 */
function erst_fragen_ohne_rede(string $s): string
{
    if (($r = erst_fragen_rede_teilen($s)) === null) return $s;
    [$vor, $ab, $kopf] = $r;
    $teile = muster_split('/,/u', substr($ab, $kopf)) ?: [];
    $eigen = [];
    foreach ($teile as $i => $t) {
        // eigen ist ein Teil mit Anschlusswort, mit „mich/mir“, mit „bitte“ oder „keine rückfragen“; sonst läuft die Rede weiter, auch in der
        // Du-Form, in der Lehrkräfte und Eltern sprechen („meine lehrerin sagt immer: nicht lange überlegen, fang einfach an“)
        if ($eigen !== [] || $i > 0 && muster_match('/^\s*(?:also|deshalb|darum|deswegen|daher|trotzdem|aber|drum|bitte)(?!\p{L})|(?<!\p{L})(?:mich|mir|bitte)(?!\p{L})|(?<!\p{L})(?:keine|ohne)\s+(?:rück|nach|gegen)fragen/iu', $t) === 1) $eigen[] = $t;
    }
    return trim($vor . ' ' . implode(',', $eigen));
}

/**
 * Ein bloßes „keine/ohne fragen“ ist ein Wunsch, wenn es den Satz eröffnet (davor höchstens bitte, also, und, aber …: „Keine Fragen,
 * schreib einfach.“, „Aber keine Fragen.“), wenn „bitte“ oder ein Anschlusswort davorsteht („…, bitte keine fragen“, „… deshalb keine
 * fragen“), mit Wunsch-Zeitwort („ich will keine fragen“) oder am Ende einer Aufforderung („erklär mir das einfach ohne fragen“). Als
 * letztes Glied nach Inhalten der Antwort ist es keiner („lernkarten mit begriff und erklärung, keine fragen“), ebenso „ich habe keine
 * fragen“, „keine fragen zu grammatik“.
 */
function erst_fragen_keine_fragen(string $s): bool
{
    $kopf = '(?:(?:bitte|also|und|aber|deshalb|darum|daher|deswegen|dann|drum|nein)\s+)*';
    $ende = '(?:\s+(?:bitte|mehr|stellen))?\s*[.!]*$'; // nichts Näheres danach: „keine fragen über autos“ ist Inhalt
    $befehl = '(?:mach|schreib|erklär|gib|erstell|hilf|zeig|sag|fang|leg|bring|fass|formulier|übersetz|korrigier|rechne|lös|mal)\p{L}*';
    // Dinge, die selbst Fragen enthalten können: Dort ist „keine/ohne fragen“ eine Vorgabe an den Inhalt
    $behaelter = '(?<!\p{L})\p{L}*(?:quiz|lernkarte|karteikarte|arbeitsblatt|übungsblatt|fragebogen|test|übung|aufgabe|kärtchen|karten)\p{L}*';
    $teile = array_values(array_filter(array_map('trim', muster_split('/[,;]/u', $s) ?: []), fn($x) => $x !== ''));
    foreach ($teile as $i => $t) {
        if (muster_match('/(?<!\p{L})(?:will|möchte|möcht|brauch\p{L}*)\s+(?:\p{L}+\s+)?keine\s+fragen' . $ende . '/iu', $t) === 1) return true;
        // „keine fragen, sondern aufgaben zum rechnen“, „…, aber viele beispiele“: eine andere Art von Inhalt danach; nicht „nur die antwort“,
        // „aber erklär es einfach“, „sondern gleich die übungen“
        $nach = (string)($teile[$i + 1] ?? '');
        if (muster_match('/^(?:sondern|aber|nur|dafür|stattdessen)\s+(?!(?:die|den|das|der|dem|gleich|einfach|bitte|erklär|schreib|mach|gib|sag|zeig)(?!\p{L}))/iu', $nach) === 1) continue;
        $bloss = muster_match('/^' . $kopf . '(?:keine|ohne)\s+fragen' . $ende . '/iu', $t) === 1;
        if ($bloss && ($i === 0 || muster_match('/^(?:bitte|also|aber|deshalb|darum|daher|deswegen|drum)(?!\p{L})|(?<!\p{L})bitte(?!\p{L})/iu', $t) === 1
            || muster_match('/^' . $befehl . '(?!\p{L})/iu', $teile[0]) === 1 && muster_match('/' . $behaelter . '/iu', $teile[0]) !== 1)) return true; // „mach es kurz, keine fragen“
        if (!$bloss && muster_match('/(?<!\p{L})(?:bitte|deshalb|darum|also|daher|deswegen|aber)\s+(?:keine|ohne)\s+fragen' . $ende . '/iu', $t) === 1) return true;
        // am Ende einer Aufforderung („erklär mir das einfach ohne fragen“, „schreib mir den aufsatz ohne fragen“), außer das Ding kann selbst
        // Fragen enthalten („erstell mir ein arbeitsblatt ohne fragen“)
        if ($i === 0 && muster_match('/^' . $befehl . '(?!\p{L}).*\sohne\s+fragen\s*[.!]*$/iu', $t) === 1 && muster_match('/' . $behaelter . '/iu', $t) !== 1
            && muster_match('/(?<!\p{L})zusammenfassung\p{L}*/iu', $t) !== 1) return true;
    }
    return false;
}

/** Trägt eine Eingabe einen eigenen Wunsch zu ERST FRAGEN („frag mich vorher nach …“, „frag nicht, leg gleich los“)? */
function erst_fragen_belegt(string $eingaben): bool
{
    foreach (text_saetze($eingaben) as $s) {
        // wiedergegebene Rede einer dritten Person ist keine Aufforderung an die KI („meine lehrerin sagt immer: frag nicht so viel“)
        // nur der Teil vor der Sprecherin zählt („…, meine lehrerin sagt, das hilft“); „wie/ehrlich/kurz gesagt“ ist keine Rede
        $s = erst_fragen_ohne_rede($s);
        if (erst_fragen_keine_fragen($s)) return true;
        foreach (muster_split('/' . ERST_FRAGEN_TEILE . '/iu', $s) ?: [] as $teil) {
            if (erst_fragen_teil($teil)) return true;
        }
    }
    return false;
}

/**
 * Ist dieser Satzteil eine Aufforderung an die KI, wie sie mit dem Fragen umgeht? Grundsatz nach der Satzrolle:
 * Handelt vor der Aufforderung „ich“ oder „wir“, ist es eine Aussage über die Person („einen plan, mit dem ich sofort anfangen kann“,
 * „ich trau mich nicht fragen“), keine Aufforderung; ein „ich“ dahinter ist Begründung oder Nebensache („keine rückfragen ich brauch es
 * heute“, „frag mich vorher ob ich lösungen will“) und hebt sie nicht auf, ebenso wenig ein Wunsch-Zeitwort („ich will keine rückfragen“)
 * oder ein neuer Anschluss („… also leg gleich los“). Ums Abfragen geht es, wenn „ab“ zum Frage-Zeitwort gehört
 * („frag mich zuerst die vokabeln ab bitte“), nicht bei „frag mich vorher, ab wann …“.
 */
function erst_fragen_teil(string $teil): bool
{
    if (muster_match('/' . ERST_FRAGEN_WUNSCH . '/iu', $teil, $m, PREG_OFFSET_CAPTURE) !== 1) return false;
    // was vor der Aufforderung steht, ab dem letzten Anschluss („ich hab wenig zeit also leg gleich los“: nach „also“ beginnt sie neu)
    $davor = (string)muster_replace('/^.*(?<!\p{L})(?:also|darum|deshalb|deswegen|drum|daher)(?!\p{L})/isu', '', substr($teil, 0, (int)$m[0][1]));
    // „ich“ oder „wir“ als Handelnde des Fragens oder Anfangens heben den Wunsch auf; ein Wunsch-Zeitwort dazwischen nicht („ich will keine
    // rückfragen“)
    // Das gilt nur für die Hauptwort-Form („keine/ohne rückfragen“); ist der Treffer ein Zeitwort mit „ich/wir“ davor („ich möchte gleich
    // anfangen“), ist es eine Aussage über die Person
    if (muster_match('/(?<!\p{L})(?:ich|i|wir)(?!\p{L})/iu', $davor) === 1
        && !(muster_match('/^(?:keine|ohne)(?!\p{L})/iu', $m[0][0]) === 1
            && muster_match('/(?<!\p{L})(?:will|wollen|möcht\p{L}*|mag|brauch\p{L}*|hätt\p{L}*|wünsch\p{L}*)(?!\p{L})/iu', $davor) === 1)) return false;
    // Abfragen: „ab“ gehört zum Frage-Zeitwort, außer es leitet eine Zeit oder Zahl ein („frag mich vorher, ab wann …“, „ab montag“)
    return !(muster_match('/^(?:frag|fragst|fragen)(?!\p{L})/iu', $m[0][0]) === 1
        && muster_match('/(?<!\p{L})ab(?!\p{L})(?!\s+(?:wann|wo|welch\p{L}*|wieviel\p{L}*|\d|montag|dienstag|mittwoch|donnerstag|freitag|samstag|sonntag|morgen|heute|jetzt|sofort|nächst\p{L}*|kommend\p{L}*))/iu', $teil) === 1);
}
