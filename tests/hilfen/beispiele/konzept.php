<?php
// Ein richtiger Bau und die Prüfung eines fertigen Prompts auf das Baustein-Konzept.
// Nur Variablen; jeder Abschnitt in tests/server/ bindet ein, was er braucht. Erfundene Daten.

declare(strict_types=1);

/** Prüft den fertigen Prompt gegen das Baustein-Konzept; leer heißt: passt. $marken: Wort => Baustein, in dem es allein stehen muss. */
$konzept = function (string $prompt, array $marken = []): array {
    $m = [];
    preg_match_all('/^([A-ZÄÖÜ ]+): /mu', $prompt, $k);
    $namen = $k[1];
    if (end($namen) === 'BEISPIEL') array_pop($namen);
    if ($namen !== BAUSTEINE) $m[] = 'Bausteine: ' . implode(', ', $k[1]);
    if (($l = prompt_luecken($prompt)) !== []) $m[] = 'Lücke: ' . implode(', ', $l);
    if (!str_contains($prompt, "\nEHRLICHKEIT: " . FIXSATZ_EHRLICHKEIT . "\n")) $m[] = 'EHRLICHKEIT nicht wortgleich';
    if (!erst_fragen_ok($prompt)) $m[] = 'ERST FRAGEN nicht vom Server';
    if (!preg_match('/^PASST WENN: .* ' . preg_quote(FIXSATZ_PRUEFEN, '/') . '$/mu', $prompt)) $m[] = 'Prüfsatz fehlt am Ende von PASST WENN';
    $abs = [];
    foreach (explode("\n\n", $prompt) as $a) { [$n, $t] = explode(': ', $a, 2) + [1 => '']; $abs[$n] = $t; }
    foreach ($marken as $wort => $baustein) {
        $wo = array_keys(array_filter($abs, fn($t) => mb_stripos($t, $wort) !== false));
        if ($wo !== [$baustein]) $m[] = "„{$wort}“ steht in " . (implode(', ', $wo) ?: 'keinem Baustein') . " statt in $baustein";
    }
    return $m;
};
$basis = ['aufgabe' => 'Erstell mir ein Übungsblatt.', 'wozu' => 'Ich lerne damit für den Test.', 'form' => 'Lösungen am Ende.', 'klasse' => '4. Klasse Mittelschule',
    'hintergrund_satz' => '', 'inhalte' => ['Bruchrechnen'], 'eigener_text' => '', 'passt_wenn' => ['Jede Aufgabe hat eine Nummer'], 'beispiel' => ''];
$teil = fn(string $prompt, string $name) => prompt_zerlegen($prompt)[$name] ?? '';
