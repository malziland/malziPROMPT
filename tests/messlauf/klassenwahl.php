<?php
// Klassenwahl (Entscheidung klassenwahl-und-lehrplan): erster Bildschirm, Pflicht, nur Antippen. Die Person tippt Schule und Klasse aus dem an, was sie über sich weiß
// (ohne Angabe: was zu Alter und Lage passt); ein „fix“ gilt nur, wenn er ein gültiges Antippen ist. Nach 3 Bildschirmen ohne gültiges
// Antippen: Messabbruch mit Grund.

declare(strict_types=1);

function klassenwahl_spielen(Fallstand $stand, Person $person): void
{
    $fix = (string)($stand->fall['fix']['klasse'] ?? '');
    $fix = $fix !== '' && klassenwahl_antippen($fix) !== null ? $fix : null;
    $bild = bildschirm(klasse_frage(), false, '', true);
    for ($versuch = 1; $versuch <= 3; $versuch++) {
        $gezeigt = ($versuch > 1 ? "Hinweis: Hier geht nur Antippen: Schule, Komma, Klasse mit Punkt, etwa „AHS, 6.“, bei Poly nur „Poly“.\n" : '') . $bild;
        $antwort = $person->antworten('klasse', $gezeigt, [], null, $versuch === 1 ? $fix : null, 'AHS, 5.');
        if ($antwort === null) return;
        $person->festhalten('klasse', $gezeigt, [], $antwort, '-');
        echo '[klasse] ' . KLASSE_FRAGE . "\n  J: $antwort\n";
        $tipp = klassenwahl_antippen($antwort);
        if ($tipp !== null) {
            $stand->klasse = $tipp['wert'];
            echo "  -> $stand->klasse\n";
            return;
        }
    }
    $stand->abbrechen('Klassenwahl: nach 3 Bildschirmen kein gültiges Antippen');
    echo "MESSABBRUCH: $stand->abbruch_grund\n";
    $stand->protokollieren(['wer' => 'FEHLER', 'text' => $stand->abbruch_grund]);
}
