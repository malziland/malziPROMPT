<?php
// Prüfpunkte der Server-Tests: zählen und ausgeben. Die Zähler $ok und $fehl legt tests/lauf_alle.php an.

declare(strict_types=1);

function pruefe(string $name, bool $bedingung, string $info = ''): void
{
    global $ok, $fehl;
    if ($bedingung) { $ok++; echo "  ok    $name\n"; }
    else { $fehl++; echo "  FEHLER $name  $info\n"; }
}

/** ERST FRAGEN eines Prompts ist der fixe Satz vom Server (Entscheidung sieben-bausteine); offene Fragen des Ablaufs kommen nicht hinein. */
function erst_fragen_ok(string $prompt): bool
{
    return preg_match('/(?:^|\n)ERST FRAGEN: ' . preg_quote(FIXSATZ_ERST_FRAGEN, '/') . '(?:\n|$)/u', $prompt) === 1 && !str_contains($prompt, 'Frag mich zuerst:');
}
