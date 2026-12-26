<?php

// Los precios del billete sencillo para el planificador (planificador/build/data/fares.json): por cada red con
// fares.gtfs en su ficha, sus reglas y sus zonas, de su base (Build\Fares::plannerData). Las demás no van: su precio
// está en la ficha (js/networks.js). Lo lanza build-planner.php; una red sin base o sin tarifas en ella no entra.
//
// Con BIDE_AVISOS (el fichero de avisos de la reconstrucción diaria), apunta los precios del GTFS que no están entre
// los comprobados y, los lunes, las tarifas que siguen comprobadas de otro año.

declare(strict_types=1);

require __DIR__ . '/../api/autoload.php';
require_once __DIR__ . '/build/gtfs.php';
require_once __DIR__ . '/build/fares.php';

use Build\Fares;
use Core\Networks;

const USAGE = 'Uso: php scripts/build-fares.php --databases=carpeta --out=fares.json [--skip=slug,slug]';

$aOptions = getopt('', ['databases:', 'out:', 'skip::']);
if (!isset($aOptions['databases'], $aOptions['out'])) {
    fwrite(STDERR, USAGE . "\n");
    exit(1);
}
$aSkipped = array_filter(explode(',', $aOptions['skip'] ?? ''));
$aNetworks = [];
$aNotes = [];
foreach (Networks::all() as $sSlug => $aNetwork) {
    $sPath = rtrim($aOptions['databases'], '/') . '/' . $aNetwork['db'] . '.sqlite';
    if (empty($aNetwork['fares']['gtfs']) || in_array($sSlug, $aSkipped, true) || !is_file($sPath)) {
        continue;
    }
    $Warn = function (string $sText) use ($sSlug): void {
        fwrite(STDERR, $sSlug . ': ' . $sText . "\n");
    };
    // Una base rota deja esa red sin precio, no al planificador sin construir.
    try {
        $Pdo = new PDO('sqlite:' . $sPath);
        $aData = Fares::plannerData($Pdo, $aNetwork['fares'], $Warn);
        $aNew = Fares::unverifiedPrices($Pdo, $aNetwork['fares']);
        if ($aNew !== []) {
            $aNotes[] = 'Tarifas de ' . $sSlug . ': su GTFS da ' . implode(', ', $aNew) . ' € y no están entre los precios'
                . ' comprobados: esos viajes salen sin precio (api/Networks/' . $sSlug . '.php, fares.prices)';
        }
    } catch (Throwable $Error) {
        $Warn('no se pueden leer sus tarifas (' . $Error->getMessage() . ')');
        $aData = null;
    }
    if ($aData === null) {
        $Warn('en el planificador, sin precio');
        continue;
    }
    $aNetworks[$sSlug] = $aData;
    echo sprintf("%-16s %4d reglas %5d paradas con zona\n", $sSlug, count($aData['rules']),
        array_sum(array_map('count', $aData['zones'] ?? [])));
}
$sJson = json_encode(['networks' => $aNetworks], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if (file_put_contents($aOptions['out'], $sJson . "\n") === false) {
    fwrite(STDERR, 'No se puede escribir ' . $aOptions['out'] . "\n");
    exit(1);
}

$aOld = Fares::checkedBefore(Networks::all(), date('Y'));
if ($aOld !== [] && date('N') === '1') {
    $aNotes[] = 'Tarifas comprobadas antes de ' . date('Y') . ', sin mirar aún las de este año: ' . implode(', ', $aOld);
}
$sNotesFile = (string)getenv('BIDE_AVISOS');
if ($sNotesFile !== '' && $aNotes !== []) {
    file_put_contents($sNotesFile, '- ' . implode("\n- ", $aNotes) . "\n", FILE_APPEND);
}
