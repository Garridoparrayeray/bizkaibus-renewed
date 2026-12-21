<?php
// Junta las huellas de los GTFS que dio cada fuente principal en este despliegue (NUEVOS/principales.tsv, de
// Build\Download) con las de la release «gtfs-guardados» (GUARDADOS/principales.json) y deja el resultado en
// NUEVOS/principales.json. Sale con 0 si ha cambiado (hay que subirlo) y con 3 si sigue igual.
// Uso: php scripts/gtfs-principales.php GUARDADOS NUEVOS

declare(strict_types=1);

require_once __DIR__ . '/../api/autoload.php';
require_once __DIR__ . '/build/download.php';

use Build\Download;

[, $sSavedDir, $sNewDir] = $argv + [null, null, null];
if ($sSavedDir === null || $sNewDir === null || !is_dir($sNewDir)) {
    fwrite(STDERR, "Uso: php scripts/gtfs-principales.php GUARDADOS NUEVOS\n");
    exit(1);
}
$aOld = [];
if (is_file($sSavedDir . '/principales.json')) {
    $aOld = json_decode((string)file_get_contents($sSavedDir . '/principales.json'), true);
}
if (!is_array($aOld)) {
    $aOld = [];
}
$sTsv = '';
if (is_file($sNewDir . '/principales.tsv')) {
    $sTsv = (string)file_get_contents($sNewDir . '/principales.tsv');
}
$aNew = Download::mergePrimaryHashes($aOld, $sTsv, gmdate('Y-m-d'));
file_put_contents($sNewDir . '/principales.json', json_encode($aNew, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
if ($aNew === $aOld) {
    exit(3);
}
exit(0);
