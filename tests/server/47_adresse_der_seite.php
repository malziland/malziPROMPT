<?php
// Abschnitt der Server-Tests; einzeln: php tests/lauf_alle.php 47

declare(strict_types=1);

// Fehler auf der Live-Seite: Canonical, Teilen-Bild, Sitemap, robots.txt und llms.txt nannten eine Adresse, unter der
// die Seite nicht liegt (404). Maßgeblich ist die Canonical-Adresse der Startseite; alles andere muss dieselbe nennen. Ob sie wirklich
// antwortet, zeigt nur die Messung am Server (docs/RUNBOOK.md, Abschnitt 5).
echo "Adresse der Seite\n";
$ad_web = dirname(__DIR__, 2) . '/web';
$ad_text = fn(string $datei): string => (string)file_get_contents("$ad_web/$datei");
$ad_start = preg_match('#<link rel="canonical" href="(https://[^/"]+/)">#', $ad_text('index-vorlage.html'), $ad_m) === 1 ? $ad_m[1] : '';
$ad_soll = ['index-vorlage.html' => ['<meta property="og:url" content="%s">', '<meta property="og:image" content="%sicons/', '"@id": "%s#app"'],
    'datenschutz-vorlage.html' => ['<link rel="canonical" href="%sdatenschutz.html">'], 'impressum-vorlage.html' => ['<link rel="canonical" href="%simpressum.html">'],
    'sitemap.xml' => ['<loc>%s</loc>', '<loc>%simpressum.html</loc>', '<loc>%sdatenschutz.html</loc>'], 'robots.txt' => ['Sitemap: %ssitemap.xml'],
    'llms.txt' => ['Adresse: %s'], '.well-known/security.txt' => ['Canonical: %s.well-known/security.txt']];
$ad_fehlt = [];
foreach ($ad_soll as $ad_datei => $ad_stellen) {
    foreach ($ad_stellen as $ad_stelle) {
        if ($ad_start === '' || !str_contains($ad_text($ad_datei), sprintf($ad_stelle, $ad_start))) $ad_fehlt[] = "$ad_datei: $ad_stelle";
    }
}
pruefe('Canonical, og:url, Teilen-Bild, strukturierte Daten, Sitemap, robots.txt, llms.txt und security.txt nennen dieselbe Adresse', $ad_fehlt === [], "$ad_start | " . implode(' | ', $ad_fehlt));
