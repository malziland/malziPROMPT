<?php
// Passt das Testpaket zum Quellstand? Sonst prüfen die Tests einen alten Stand.

declare(strict_types=1);

/**
 * Quelldateien, in denen Testpaket und Quellstand auseinandergehen; leer heißt: passt. Welche Quellen ein Paket hat, steht nur in
 * werkzeuge/paket.py; das Testpaket trägt ihre Prüfsummen (intern/quellen.json). Verglichen wird jede Datei der Quellordner, auch
 * neue und gelöschte, dazu die einzelnen Quelldateien.
 */
function paket_veraltet(string $wurzel, string $paket): array
{
    $veraltet = [];
    $quellen = json_decode((string)@file_get_contents("$paket/intern/quellen.json"), true);
    if (!is_array($quellen) || !isset($quellen['ordner'], $quellen['dateien'], $quellen['sha256']['web/index-vorlage.html'])) {
        $veraltet[] = 'intern/quellen.json fehlt';
    } else {
        $jetzt = [];
        foreach ($quellen['ordner'] as $ordner) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$wurzel/$ordner", FilesystemIterator::SKIP_DOTS)) as $f) {
                if ($f->isFile() && $f->getFilename() !== '.DS_Store') {
                    $jetzt[substr($f->getPathname(), strlen($wurzel) + 1)] = hash_file('sha256', $f->getPathname());
                }
            }
        }
        foreach ($quellen['dateien'] as $datei) {
            $jetzt[$datei] = @hash_file('sha256', "$wurzel/$datei");
        }
        foreach (array_unique([...array_keys($jetzt), ...array_keys($quellen['sha256'])]) as $datei) {
            if (($jetzt[$datei] ?? null) !== ($quellen['sha256'][$datei] ?? null)) {
                $veraltet[] = $datei;
            }
        }
    }
    return $veraltet;
}
