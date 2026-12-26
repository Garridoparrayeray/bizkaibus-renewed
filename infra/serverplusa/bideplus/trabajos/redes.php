<?php

declare(strict_types=1);

// Lo que captura serverplusa, sacado del registro de la app (api/Networks): una red nueva entra sola. Una fila por
// línea, con los campos separados por tabuladores. La copia de la app es la de RAIZ (/srv/apps/bideplus-trabajos).

// php redes.php motor (<red>: con motor y directo SIRI de vehículos), directo (<red> <segundos>: con GTFS-Realtime),
// avisos (<nombre> <formato> <url>: incidencias, gtfs-rt o siri) o gtfs (<nombre> <url> <respaldo>: horarios; «-», sin
// respaldo). Una fuente que comparten varias redes sale una vez.

$sRaiz = getenv('RAIZ') ?: '/srv/apps/bideplus-trabajos';
require $sRaiz . '/bideplus/api/Core/Networks.php';

use Core\Networks;

// Renfe cambia su directo cada 20 s más o menos: leyéndolo cada 10 no se pierde ninguna versión. Las demás, cada 30.
const DIRECT_SECONDS = 30;
const DIRECT_SECONDS_BY_NETWORK = ['renfe' => 10, 'renfe-ld' => 10];

function motorNetworks(): array
{
    $aRows = [];
    foreach (Networks::all() as $sSlug => $aNetwork) {
        if (!empty($aNetwork['engine']) && Networks::hasLive($aNetwork, 'vehicle-monitoring')) {
            $aRows[] = [$sSlug];
        }
    }
    return $aRows;
}

function directNetworks(): array
{
    $aRows = [];
    foreach (Networks::all() as $sSlug => $aNetwork) {
        $aGtfsRt = $aNetwork['gtfs_rt'] ?? [];
        if (!empty($aGtfsRt['trip_updates_url']) || !empty($aGtfsRt['vehicle_positions_url'])) {
            $aRows[] = [$sSlug, (string)(DIRECT_SECONDS_BY_NETWORK[$sSlug] ?? DIRECT_SECONDS)];
        }
    }
    return $aRows;
}

// Varias redes comparten fuente (la de Euskotren es también la de los tranvías): se queda con el nombre de la primera.
function addOnce(array &$aRows, array &$aSeen, string $sUrl, array $aRow): void
{
    if ($sUrl === '' || isset($aSeen[$sUrl])) {
        return;
    }
    $aSeen[$sUrl] = true;
    $aRows[] = $aRow;
}

function alertSources(): array
{
    $aRows = [];
    $aSeen = [];
    foreach (Networks::all() as $sSlug => $aNetwork) {
        $sGtfsRt = (string)($aNetwork['gtfs_rt']['alerts_url'] ?? '');
        addOnce($aRows, $aSeen, $sGtfsRt, [$sSlug, 'gtfs-rt', $sGtfsRt]);
        $aSiri = $aNetwork['siri'] ?? [];
        $sMain = (string)($aSiri['alerts_url'] ?? '');
        addOnce($aRows, $aSeen, $sMain, [$sSlug, 'siri', $sMain]);
        $sFallback = (string)($aSiri['alerts_fallback_url'] ?? '');
        addOnce($aRows, $aSeen, $sFallback, [$sSlug . '-respaldo', 'siri', $sFallback]);
        foreach ($aSiri['alerts_urls'] ?? [] as $sSource => $sUrl) {
            addOnce($aRows, $aSeen, (string)$sUrl, [$sSlug . '-' . $sSource, 'siri', (string)$sUrl]);
        }
    }
    return $aRows;
}

function gtfsSources(): array
{
    $aRows = [];
    $aSeen = [];
    foreach (Networks::all() as $sSlug => $aNetwork) {
        $aGtfs = $aNetwork['gtfs'] ?? [];
        $sMain = (string)($aGtfs['source'] ?? '');
        addOnce($aRows, $aSeen, $sMain, [$sSlug, $sMain, (string)($aGtfs['fallback_source'] ?? '') ?: '-']);
        foreach ($aGtfs['sources'] ?? [] as $sSource => $sUrl) {
            $sFallback = (string)($aGtfs['fallback_sources'][$sSource] ?? '');
            addOnce($aRows, $aSeen, (string)$sUrl, [$sSlug . '-' . $sSource, (string)$sUrl, $sFallback ?: '-']);
        }
    }
    return $aRows;
}

$aLists = [
    'motor' => 'motorNetworks',
    'directo' => 'directNetworks',
    'avisos' => 'alertSources',
    'gtfs' => 'gtfsSources',
];
$sList = $argv[1] ?? '';
if (!isset($aLists[$sList])) {
    fwrite(STDERR, "Uso: php redes.php motor|directo|avisos|gtfs\n");
    exit(1);
}
foreach ($aLists[$sList]() as $aRow) {
    echo implode("\t", $aRow), "\n";
}
