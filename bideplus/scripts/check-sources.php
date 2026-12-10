<?php
// Vigila que el respaldo de cada red (gtfs.fallback_source, o gtfs.fallback_sources en las que juntan varios GTFS) sea
// de verdad el mismo dato que la fuente principal: los baja los dos y los compara. Mismos bytes, o los mismos ids de
// paradas, líneas y viajes y el mismo último día de servicio, vale; cualquier otra cosa es un respaldo que daría datos
// distintos (otros ids rompen favoritos y enlaces) y sale como fallo. Un respaldo que no se puede bajar, también.
// Lo corre cada semana .github/workflows/check-sources.yml (con NAP_API_KEY para las fuentes del NAP).
// Uso: php scripts/check-sources.php [--red=slug] [--resumen=fichero.md]

declare(strict_types=1);

require_once __DIR__ . '/../api/autoload.php';
require_once __DIR__ . '/build/download.php';

use Build\Download;

$aOptions = getopt('', ['red:', 'resumen:']);
// También las fichas preparadas de api/Networks/pending: su respaldo ya tiene que ser el mismo dato al publicarlas.
$aNetworks = \Core\Networks::all();
foreach (glob(__DIR__ . '/../api/Networks/pending/*.php') as $sPending) {
    $aPending = require $sPending;
    $aNetworks[$aPending['slug']] ??= $aPending;
}
$aPairs = [];
foreach ($aNetworks as $sSlug => $aNetwork) {
    if (isset($aOptions['red']) && $aOptions['red'] !== $sSlug) {
        continue;
    }
    $aGtfs = $aNetwork['gtfs'] ?? [];
    if (!empty($aGtfs['source']) && !empty($aGtfs['fallback_source'])) {
        $aPairs[] = [$sSlug, $aGtfs['source'], $aGtfs['fallback_source']];
    }
    foreach ($aGtfs['fallback_sources'] ?? [] as $sKey => $sFallback) {
        if (!empty($aGtfs['sources'][$sKey])) {
            $aPairs[] = ["$sSlug/$sKey", $aGtfs['sources'][$sKey], $sFallback];
        }
    }
}

// Lo que se compara de un GTFS: sus ids y su último día de servicio.
function gtfsFacts(string $sPath): array
{
    $Zip = new ZipArchive();
    $Zip->open($sPath);
    $Ids = function (string $sFile, string $sColumn) use ($Zip): array {
        $aIds = [];
        foreach (csvRows($Zip, $sFile) as $aRow) {
            $aIds[(string)($aRow[$sColumn] ?? '')] = true;
        }
        ksort($aIds);
        return array_keys($aIds);
    };
    $sLast = '';
    foreach (csvRows($Zip, 'calendar.txt') as $aRow) {
        $sLast = max($sLast, (string)($aRow['end_date'] ?? ''));
    }
    foreach (csvRows($Zip, 'calendar_dates.txt') as $aRow) {
        $sLast = max($sLast, (string)($aRow['date'] ?? ''));
    }
    $aFacts = ['stops' => $Ids('stops.txt', 'stop_id'), 'routes' => $Ids('routes.txt', 'route_id'), 'trips' => $Ids('trips.txt', 'trip_id'), 'last' => $sLast];
    $Zip->close();
    return $aFacts;
}

function csvRows(ZipArchive $Zip, string $sFile): Generator
{
    $iIndex = $Zip->locateName($sFile, ZipArchive::FL_NODIR);
    if ($iIndex === false) {
        return;
    }
    $Stream = $Zip->getStream((string)$Zip->getNameIndex($iIndex));
    $aHeader = null;
    while (($aLine = fgetcsv($Stream, 0, ',', '"', '')) !== false) {
        if ($aHeader === null) {
            $aHeader = array_map(fn($sName) => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string)$sName)), $aLine);
            continue;
        }
        if (count($aLine) === count($aHeader)) {
            yield array_combine($aHeader, $aLine);
        }
    }
    fclose($Stream);
}

// «iguales» (mismos bytes), «mismos datos» (mismos ids y último día) o por qué no.
function compareGtfs(string $sPrimary, string $sFallback): array
{
    if (hash_file('sha256', $sPrimary) === hash_file('sha256', $sFallback)) {
        return [true, 'iguales byte a byte'];
    }
    $aA = gtfsFacts($sPrimary);
    $aB = gtfsFacts($sFallback);
    $aDiff = [];
    foreach (['stops' => 'paradas', 'routes' => 'líneas', 'trips' => 'viajes'] as $sKey => $sLabel) {
        if ($aA[$sKey] !== $aB[$sKey]) {
            $iCommon = count(array_intersect($aA[$sKey], $aB[$sKey]));
            $aDiff[] = "$sLabel distintas (" . count($aA[$sKey]) . ' / ' . count($aB[$sKey]) . ", $iCommon en común)";
        }
    }
    if ($aA['last'] !== $aB['last']) {
        $aDiff[] = "último día {$aA['last']} / {$aB['last']}";
    }
    if ($aDiff === []) {
        return [true, 'mismos datos (mismas paradas, líneas y viajes)'];
    }
    return [false, implode('; ', $aDiff)];
}

// Entre reintentos, 10 s (salvo que se pida otra espera).
if (getenv('BIDE_DOWNLOAD_WAIT') === false) {
    putenv('BIDE_DOWNLOAD_WAIT=10');
}
$aLines = ['| Red | Principal | Respaldo | Resultado |', '|---|---|---|---|'];
$iBad = 0;
foreach ($aPairs as [$sName, $sPrimary, $sFallback]) {
    [$bPrimaryOk, $sPrimaryPath] = Download::fetchWithRetries($sPrimary);
    [$bFallbackOk, $sFallbackPath] = Download::fetchWithRetries($sFallback);
    $sHostA = (string)parse_url($sPrimary, PHP_URL_HOST);
    $sHostB = (string)parse_url($sFallback, PHP_URL_HOST);
    if (!$bFallbackOk) {
        $iBad++;
        $sResult = "MAL: el respaldo no se puede bajar ($sFallbackPath)";
    } elseif (!$bPrimaryOk) {
        // Con la principal caída no hay con qué comparar; que el respaldo responda es justo lo que hace falta hoy.
        $sResult = "AVISO: la principal no responde ($sPrimaryPath); el respaldo sí";
    } else {
        [$bSame, $sWhy] = compareGtfs($sPrimaryPath, $sFallbackPath);
        $sResult = $sWhy;
        if (!$bSame) {
            $iBad++;
            $sResult = "MAL: $sWhy";
        }
    }
    foreach ([$sPrimaryPath, $sFallbackPath] as $sPath) {
        if (is_file($sPath)) {
            unlink($sPath);
        }
    }
    echo str_pad($sName, 24) . " $sResult\n";
    $aLines[] = "| $sName | $sHostA | $sHostB | $sResult |";
}
if (isset($aOptions['resumen'])) {
    file_put_contents($aOptions['resumen'], "### Respaldos de los GTFS\n\n" . implode("\n", $aLines) . "\n", FILE_APPEND);
}
if ($iBad > 0) {
    echo "\nRESULTADO respaldos: $iBad MAL de " . count($aPairs) . "\n";
    exit(1);
}
echo "\nRESULTADO respaldos: " . count($aPairs) . " bien\n";
exit(0);
