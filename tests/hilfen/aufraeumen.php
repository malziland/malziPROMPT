<?php
// Räumt am Ende eines Testlaufs auf, auch nach einem Abbruch: beendet die Testserver, die dieser Lauf gestartet hat, löscht seine
// Ordner im System-Temp und macht einen Lauf rot, der vor seinem Ergebnis endet (ein „exit“ im geprüften Code sähe sonst grün aus).

declare(strict_types=1);

$lauf_server = [];   // Prozessnummer => Adresse, nur selbst gestartete
$lauf_ordner = [];
$lauf_fertig = false;

/** Merkt einen selbst gestarteten PHP-Server samt seinen Arbeitern (PHP_CLI_SERVER_WORKERS); die überleben proc_terminate(). */
function server_merken(mixed $prozess, string $adresse): void
{
    $pid = (int)proc_get_status($prozess)['pid'];
    exec("pgrep -P $pid", $arbeiter);
    foreach ([$pid, ...array_map('intval', $arbeiter)] as $nr) {
        $GLOBALS['lauf_server'][$nr] = $adresse;
    }
}

/** Beendet die gemerkten Server. Eine Nummer, die inzwischen einem anderen Programm gehört, bleibt unberührt. */
function server_beenden(): void
{
    foreach ($GLOBALS['lauf_server'] as $pid => $adresse) {
        if ($pid > 1 && str_contains((string)shell_exec("ps -o command= -p $pid"), "-S $adresse ")) {
            exec("kill $pid 2>/dev/null");
        }
    }
    $GLOBALS['lauf_server'] = [];
}

/** Löscht einen Ordner dieses Laufs: nur unter dem System-Temp und nur mit dem Namensanfang der Tests. */
function ordner_loeschen(string $ordner): void
{
    if (!is_dir($ordner) || dirname($ordner) !== rtrim(sys_get_temp_dir(), '/') || preg_match('/^pb[-_]/', basename($ordner)) !== 1) {
        return;
    }
    $alle = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($ordner, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($alle as $f) {
        $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($ordner);
}

register_shutdown_function(function (): void {
    server_beenden();
    array_map('ordner_loeschen', $GLOBALS['lauf_ordner']);
    if (!$GLOBALS['lauf_fertig']) {
        fwrite(STDERR, "FEHLER Der Lauf endete vor seinem Ergebnis.\n");
        exit(1);
    }
});
