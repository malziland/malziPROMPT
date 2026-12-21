<?php
// Feinschliff: Felder, Grenzen und erlaubte Wörter.

declare(strict_types=1);

// Die KI formuliert AUFGABE, WOZU, HINTERGRUND, FORM und die PASST-WENN-Punkte flüssig um.
// EHRLICHKEIT, ERST FRAGEN, den Prüfsatz und BEISPIEL setzt der Server unverändert dazu.
// Hält die neue Fassung eine Regel nicht ein, gilt die zusammengesetzte Fassung (feinschliff_maengel).

const FEIN_FELDER = ['aufgabe' => 'AUFGABE', 'wozu' => 'WOZU', 'hintergrund' => 'HINTERGRUND', 'form' => 'FORM', 'passt_wenn' => 'PASST WENN'];
// Der Schluss ist die Anfrage mit so vielen Nachrichten: vier Fragerunden (je Nachricht und Antwort, Entscheidungen ablauf, fragen), dann das Bau-JSON
const BAU_NACHRICHTEN = 9;
// Zeichen je Feld im Bau. Die Seite setzt vor den eigenen Text (DEUTEN_MAX_EINGABE) noch Umfang und gewählte Vorschläge; was sie
// so aus erlaubten Eingaben zusammensetzt, nimmt der Server an. Nur darüber kappt die Seite (bauen()), damit nie eine Sackgasse entsteht.
const BAU_FELD_MAX = 2000;
// Steuerzeichen (außer Tabulator und Zeilenwechsel) sind nie Inhalt: Die Seite entfernt sie beim Tippen und Einfügen, der Server nimmt keine an
const STEUERZEICHEN = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/';
const MAX_BAU_ZEICHEN = 16 * BAU_FELD_MAX; // die letzte Nachricht des Schlusses trägt alle gewählten Teile als JSON

// Wörter, die beim Umformulieren neu dazukommen dürfen, ohne Inhalt hinzuzufügen.
/** Wörter des Rohentwurfs, die beim Feinschliff wegfallen dürfen: Füllwörter, Slang, Teile der festen Sätze. */
const FEIN_DARF_WEG = ['diese', 'dieser', 'dieses', 'angaben', 'verwende', 'kommen', 'kommt', 'steht', 'stehen', 'dabei', 'damit',
    'einfach', 'erstell', 'erstelle', 'schreib', 'schreibe', 'gewählt', 'beides', 'genannt', 'genannten', 'thema', 'themen', 'mathe', 'bitte',
    'irgendwie', 'wurscht', 'schaun', 'drunter', 'bissl', 'alles', 'deine', 'macht', 'keine', 'kein', 'genau', 'mindestens',
    'höchstens', 'gewählten', 'nicht', 'halt', 'echt', 'voll', 'eigentlich', 'brauche', 'möchte', 'haben', 'machen', 'mache', 'gibt',
    // englische Füll- und Höflichkeitswörter aus der Eingabe
    'please', 'thanks', 'maybe', 'really', 'actually', 'something', 'stuff', 'basically', 'kinda', 'gonna', 'wanna'];

// Wortarten ohne Inhalt, die beim Glätten wegfallen dürfen: Hilfs- und Modalverben, Grußformeln, Füllwörter
const FEIN_FUELLWORT = '/^(kann|kannst|könnt\\p{L}*|würde|würdest|würden|soll|sollst|sollte|solltest|sollen|sollten|will|willst|wollte|wolltest|muss|musst|müsste|müsstest|darf|darfst|dürfte|möchte|möchtest|möchten|hätte|hättest|wäre|wärst|wären|habe|hast|werde|wirst|geehrt\\p{L}*|liebe|lieber|hallo|servus|danke|dankeschön|gerne|bitte|bitten|grüße|grüßen|also|nochmal|endlich|okay|irgendwas|irgendwie|vielleicht|eigentlich|wirklich|hilfe|helfen|welch\\p{L}*|solch\\p{L}*|manch\\p{L}*|jemand\\p{L}*|immer|(mein|dein|sein|ihr|unser|euer|eur)(e|en|em|er|es))$/u';

/** Grober Stamm für den Wortvergleich des Feinschliffs: ohne „ge“ am Anfang, die ersten vier Buchstaben („geschrieben“ ~ „schreiben“). */
function fein_stamm(string $w): string
{
    return mb_substr(mb_strlen($w) >= 7 && str_starts_with($w, 'ge') ? mb_substr($w, 2) : $w, 0, 4);
}

const FEIN_ERLAUBT = ['bitte', 'dabei', 'darin', 'davon', 'dafür', 'darauf', 'darum', 'deshalb', 'jeweils', 'sowie', 'außerdem',
    'zusätzlich', 'zuerst', 'danach', 'anschließend', 'zuletzt', 'jede', 'jeder', 'jedes', 'jeden', 'jedem', 'folgende', 'folgenden',
    'folgendes', 'diese', 'dieser', 'dieses', 'diesen', 'diesem', 'welche', 'welcher', 'welches', 'damit', 'sodass', 'wobei',
    'beschränk', 'beschränke', 'halte', 'halt', 'verwende', 'verwend', 'nutze', 'stütz', 'stütze', 'berücksichtige', 'achte',
    'gestalte', 'formuliere', 'liefere', 'liefer', 'erstelle', 'erstell', 'schreibe', 'schreib', 'erkläre', 'erklär', 'gib',
    'angaben', 'angegebenen', 'genannten', 'folgende', 'punkte', 'themen', 'inhalte', 'ausschließlich', 'lediglich', 'jeweils',
    'insgesamt', 'mithilfe', 'anhand', 'sowohl', 'beziehungsweise', 'etwas', 'meinem', 'meinen', 'meiner', 'meines', 'deine',
    'deinen', 'deiner', 'antwort', 'ergebnis', 'enthält', 'enthalten', 'besteht', 'bestehen', 'umfasst', 'umfassen', 'gliedere',
    'aufgebaut', 'aufbau', 'eingefügt', 'unten', 'darunter', 'darüber', 'hierfür', 'hierzu', 'brauche', 'benötige', 'möchte',
    'gehe', 'besuche', 'schule', 'stehen', 'steht', 'kommen', 'kommt', 'vorkommen', 'gelten', 'gilt', 'erfüllt', 'erfüllen',
    'material', 'informationen', 'thema', 'themen', 'text', 'texte', 'plan', 'vortragstext', 'sprechtext', 'fließtext', 'lernzeit',
    'lerneinheit', 'einheit', 'aufgabe', 'aufgaben', 'übung', 'übungen', 'lösung', 'lösungen', 'beispiel',
    'beispiele', 'beispielen', 'erklärung', 'zusammenfassung', 'klasse', 'punkt', 'punkte', 'liste', 'abschnitt', 'teil',
    'maximal', 'höchstens', 'mindestens', 'genau', 'insgesamt', 'jeweils', 'täglich', 'nächsten', 'kurz', 'kurzen', 'enthält',
    'verfasse', 'formuliere', 'füge', 'darf', 'dürfen', 'soll', 'sollen', 'muss', 'müssen', 'zugehörigen', 'dich', 'sich', 'mehr', 'sein'];
// Wertungen und Zielformeln, die der Feinschliff nicht dazuschreiben darf (siehe prompts/feinschliff.txt)
const FEIN_VERBOTEN = 'bereite\p{L}*(?:\s+\p{L}+){0,5}\s+vor|gezielt\p{L}*|prägnant\p{L}*|detailliert\p{L}*|strikt\p{L}*|unnötig\p{L}*|passend\p{L}*|vorbereit\p{L}*|vorzubereiten|klar|klare\p{L}*|klarer|korrekt\p{L}*|optimal\p{L}*|effektiv\p{L}*|effizient\p{L}*|relevant\p{L}*|sinnvoll\p{L}*|lehrplan\p{L}*';
/** Zahlen als Menge, Zahlwörter wie Ziffern („zehn“ = „10“); „eine/einen“ zählt nur, wo es im Rohentwurf als 1 steht. $listen_zahl zählt nie (feinschliff_maengel()). */
function fein_zahlen(string $t, string $listen_zahl): array
{
    muster_match_all('/(?<![\p{L}\d])\d+(?:[.,]\d+)?(?!\p{L})|\p{L}+/u', mb_strtolower($t), $z);
    $aus = [];
    foreach ($z[0] as $w) {
        if (muster_match('/^\d/u', $w)) {
            if (muster_match('/\p{L}/u', $w)) {
                continue;
            }
            $aus[] = $w;
        } elseif (isset(ZAHLWOERTER[$w]) && !in_array($w, ['eine', 'einen', 'einer'], true)) {
            $aus[] = (string)ZAHLWOERTER[$w];
        }
    }
    $aus = array_values(array_diff(array_unique($aus), [$listen_zahl]));
    sort($aus);
    return $aus;
}

/** Anfang eines Worts zum Vergleichen; „Unterschied“ ist nicht „unter“. */
function fein_anfang(string $w): string
{
    return mb_substr($w, 0, mb_strlen($w) >= 8 ? 6 : 5);
}

/** Die Wörter eines Texts, klein, ohne Ziffern. */
function fein_wortliste(string $t): array
{
    return muster_split('/[^\p{L}]+/u', mb_strtolower($t)) ?: [];
}
