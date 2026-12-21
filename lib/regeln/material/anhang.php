<?php
// Eigener Text unter dem Prompt: ob er da ist und ob ein Satz es schon sagt.

declare(strict_types=1);

// Wörter, die sagen, dass die eigene Arbeit schon unter dem Prompt steht („hab ich unten eingefügt“)
const EIGENER_TEXT_UNTEN = 'anhäng\p{L}*|angehängt\p{L}*|einfüg\p{L}*|eingefügt|kopier\p{L}*|reinkopier\p{L}*|unten|anbei|beigefügt|attached|below|pasted|here\s+is';
// Belege, dass es eine eigene Arbeit gibt: die Einfüge-Wörter oder Wörter, die nur sagen, dass sie existiert („hab schon“, „geschrieben“)
const EIGENER_TEXT_VORHANDEN = EIGENER_TEXT_UNTEN . '|geschrieben|hab\p{L}*\s+schon';
// Ein Satz sagt, dass die Arbeit unter dem Prompt oder im Anhang steht: ein Zeitwort des Beilegens mit seinem
// Ort im selben Satzteil („ich hänge meinen Aufsatz an“, „der Text steht unten“, „unter diesem Prompt“). Ein einzelnes Wort wie
// „kopiere“, „unten“ oder „eingefügt“ irgendwo in der Lage sagt das nicht („Ich kopiere oft Sätze aus dem Internet“, „Meine Note ist unten“).
// Die Person legt ihre Arbeit bei: „ich hänge meinen Aufsatz an“, „ich häng ihn dir an“, „meinen Aufsatz füge ich gleich ein“.
// Gruppe 1 ist das Genannte; es muss die Arbeit sein, von der die Aufgabe spricht (material_unten_schon()). Kein Zielort mit
// Verhältniswort dazwischen („in Word“, „an die tafel“, „beim ausflug“) und keine Aufforderung an die KI („füg meine fehler ein“).
const MATERIAL_ANHANG = '(?<!\p{L})(?:ich|wir)\s+(?:füg|kopier|häng)(?:e|en)?\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal)\s+){0,2}((?:mein\p{L}*|unser\p{L}*|den|die|das)\s+\p{L}+|ihn|sie)\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal|unten|darunter)\s+){0,2}(?:ein|an)(?=\s*[.,;!?]|\s*$)'
    . '|(?<!\p{L})(?:(?:ich|wir)\s+(?:\p{L}+\s+){1,6}?und|(?:ich|wir)\s+(?:\p{L}+\s+){0,3}?\p{L}+,)\s+(?:füg|kopier|häng)(?:e|en)?\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal)\s+){0,2}((?:mein\p{L}*|unser\p{L}*|den|die|das)\s+\p{L}+|ihn|sie)\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal|unten|darunter)\s+){0,2}(?:ein|an)(?=\s*[.,;!?]|\s*$)'
    . '|(?<!\p{L})(?:füg|kopier|häng)(?:e|en)?\s+(?:ich|wir)\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal)\s+){0,2}((?:mein\p{L}*|unser\p{L}*|den|die|das)\s+\p{L}+|ihn|sie)\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal|unten|darunter)\s+){0,2}(?:ein|an)(?=\s*[.,;!?]|\s*$)'
    . '|(?<!\p{L})((?:mein\p{L}*|unser\p{L}*|den|die|das)\s+\p{L}+)\s+(?:füg|kopier|häng)(?:e|en)?\s+(?:ich|wir)\s+(?:(?:dir|euch|hier|gleich|dann|noch|jetzt|mal|unten|darunter)\s+){0,2}(?:ein|an)(?=\s*[.,;!?]|\s*$)';

/** Sagt der Satz $s, dass die Arbeit unten oder im Anhang steht (MATERIAL_UNTEN_SCHON, MATERIAL_ANHANG mit der Arbeit der Aufgabe)? */
function material_unten_schon(string $s, array $w): bool
{
    if (muster_match('/(?<!\p{L})(?:' . MATERIAL_UNTEN_SCHON . ')/iu', $s) === 1) return true;
    if (muster_match('/' . MATERIAL_ANHANG . '/iu', $s, $m) !== 1) return false;
    $was = mb_strtolower(trim((string)(array_values(array_filter(array_slice($m, 1), fn($x) => $x !== ''))[0] ?? '')));
    if (in_array($was, ['ihn', 'sie'], true)) return true;
    $wort = (string)muster_replace('/^\p{L}+\s+/u', '', $was);
    $aufgabe = implode(' ', array_map('strval', [$w['idee'] ?? '', $w['aufgabe'] ?? '', $w['eigener_text'] ?? '']));
    return mb_strlen($wort) >= 3 && (zuordnung_sache_im_text($wort, $aufgabe) || muster_match('/^(?:arbeit|text|aufsatz|entwurf|datei|dokument)\p{L}*$/u', $wort) === 1);
}

const MATERIAL_UNTEN_SCHON = '(?:unter|nach)\s+(?:diesem|dem|den|diesen)\s+prompt|(?:füg|kopier|häng)(?:e|en)?\s+(?:[\p{L}\d-]+\s+){0,6}?(?:unten|darunter|dazu|rein|hinein)(?=\s*[.,;!?]|\s*$)'
    . '|(?:steht|stehen|kommt|kommen|folgt|folgen|findest)\s+(?:\p{L}+\s+){0,3}?(?:unten|darunter|im\s+anhang)|im\s+anhang|anbei|beigefügt'
    . '|(?:unten|darunter)\s+(?:\p{L}+\s+){0,2}?(?:eingefügt|angehängt|reinkopiert|kopiert|eingefuegt)|(?:eingefügt|angehängt|reinkopiert|kopiert)\s+(?:\p{L}+\s+){0,2}?(?:unten|darunter)';

/**
 * Hat die Person eine eigene Arbeit ($eigen: „meine Szene“) erwähnt, die unter den Prompt kommt? Ja, wenn in ihrer Eingabe ($kontext)
 * ein Besitzwort in Ich-, Wir- oder Du-Form (MATERIAL_BESITZ) höchstens zwei Wörter vor dem Hauptwort der Arbeit steht („mein deutsch
 * referat“), wenn ein Wort auf Vorhandenes zeigt (EIGENER_TEXT_VORHANDEN: „hab ich unten eingefügt“) oder wenn das Hauptwort im selben
 * Satzteil steht wie eine Tätigkeit, die ein vorliegendes Stück voraussetzt (MATERIAL_TUN_STUECK: „artikel über mikroplastik
 * zusammenfassen“; Entscheidung entscheidung-und-material). Ohne Beleg ist die Arbeit erfunden.
 */
function eigener_text_belegt(string $eigen, string $kontext): bool
{
    muster_match_all('/\p{L}{4,}/u', mb_strtolower($eigen), $x);
    $haupt = end($x[0]);
    if ($haupt === false) {
        return false;
    }
    $stamm = preg_quote(mb_substr($haupt, 0, 5), '/');
    if (muster_match('/(?<!\p{L})' . MATERIAL_BESITZ . '(?:\s+(?!' . MATERIAL_BESITZ_ENDE . ')\p{L}+){0,2}?\s+' . $stamm . '/iu', $kontext) === 1
        || muster_match('/(?<!\p{L})(?:' . EIGENER_TEXT_VORHANDEN . ')(?!\p{L})/iu', $kontext) === 1) {
        return true;
    }
    foreach ((array)muster_split(MATERIAL_SATZTEIL, $kontext) as $teil) {
        if (muster_match('/(?<!\p{L})' . $stamm . '/iu', (string)$teil) && muster_match('/(?<!\p{L})(?:' . MATERIAL_TUN_STUECK . ')(?!\p{L})|(?<!\p{L})zusammen\s*$/iu', trim((string)$teil))) {
            return true;
        }
    }
    return false;
}
