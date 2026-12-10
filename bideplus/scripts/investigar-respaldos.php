<?php
// TEMPORAL (no se fusiona): busca respaldos idénticos byte a byte para las redes que no tienen. Lo corre el flujo
// investigar-respaldos.yml en su PR, con la clave del NAP.
declare(strict_types=1);
require_once __DIR__ . '/../api/autoload.php';
require_once __DIR__ . '/build/download.php';
use Build\Download;
putenv('BIDE_DOWNLOAD_WAIT=5');

function hashOf(string $sUrl): array
{
    [$bOk, $sPath] = Download::fetchWithRetries($sUrl);
    if (!$bOk) {
        return [null, $sPath, 0];
    }
    $aOut = [hash_file('sha256', $sPath), $sPath, filesize($sPath)];
    return $aOut;
}

function compare(string $sName, string $sA, string $sB): void
{
    [$hA, $pA, $nA] = hashOf($sA);
    [$hB, $pB, $nB] = hashOf($sB);
    $sResult = 'no se pudo comparar';
    if ($hA === null) {
        $sResult = "la principal no baja ($pA)";
    } elseif ($hB === null) {
        $sResult = "el candidato no baja ($pB)";
    } elseif ($hA === $hB) {
        $sResult = "IGUALES byte a byte ($nA bytes, " . substr($hA, 0, 12) . ')';
    } else {
        $sResult = "distintos ($nA / $nB bytes)";
    }
    echo "PAREJA $sName | $sA | $sB | $sResult\n";
}

// 1. Las francesas: data.gouv.fr redirige al fichero del productor.
compare('sncf', 'https://www.data.gouv.fr/api/1/datasets/r/9ae758ec-cd7a-40cd-a890-bb3963224942', 'https://eu.ftp.opendatasoft.com/sncf/plandata/Export_OpenData_SNCF_GTFS_NewTripId.zip');
compare('txiktxak', 'https://www.data.gouv.fr/api/1/datasets/r/a6c39f5b-9e05-4dc6-be13-f2620ff73216', 'https://app.mecatran.com/utw/ws/gtfsfeed/static/txiktxak?apiKey=0f64273f070b7d4621002040646e180d374e5373');
// 2. Bizkaibus: el NAP (principal) y el CTB (respaldo), cuando el NAP responde.
compare('bus', 'https://nap.transportes.gob.es/api/Fichero/download/1061', 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/bizkaibus.zip');

// 3. El catálogo del NAP: los conjuntos de las redes sin respaldo.
$sKey = (string)getenv('NAP_API_KEY');
$Ch = curl_init('https://nap.transportes.gob.es/api/Fichero/GetList');
curl_setopt_array($Ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 120, CURLOPT_HTTPHEADER => ['ApiKey: ' . $sKey, 'Accept: application/json']]);
$sList = (string)curl_exec($Ch);
echo 'CATALOGO http ' . curl_getinfo($Ch, CURLINFO_HTTP_CODE) . ', ' . strlen($sList) . " bytes\n";
$aList = json_decode($sList, true);
if (!is_array($aList)) {
    echo 'CATALOGO no es JSON: ' . substr($sList, 0, 300) . "\n";
    exit(0);
}
$aItems = $aList['conjuntosDatoDto'] ?? $aList['conjuntosDato'] ?? $aList;
if (isset($aItems[0])) {
    echo 'CLAVES ' . implode(',', array_keys($aItems[0])) . "\n";
}
$aPrimary = [
    'kbus' => 'https://data.ctb.eus/saeopendata/kbus/GTFS/kbus.zip',
    'erandio' => 'https://data.ctb.eus/saeopendata/erandiobusa/GTFS/erandiobusa.zip',
    'villavesas' => 'https://nap.transportes.gob.es/api/Fichero/download/1177',
];
$aWords = ['kbus' => '/kbus|barakaldo/i', 'erandio' => '/erandio/i', 'villavesas' => '/villavesa|pamplona|iruña|iruna|mancomunidad|tcc|navarra/i'];
$aPrimaryHash = [];
foreach ($aPrimary as $sRed => $sUrl) {
    $aPrimaryHash[$sRed] = hashOf($sUrl)[0];
}
// Los ids de fichero de un conjunto, busquen donde estén en su JSON.
$FileIds = function (array $aNode) use (&$FileIds): array {
    $aIds = [];
    foreach ($aNode as $sKey => $Value) {
        if (is_array($Value)) {
            array_push($aIds, ...$FileIds($Value));
        } elseif (is_string($sKey) && preg_match('/^ficheroId$/i', $sKey) && is_numeric($Value)) {
            $aIds[] = (int)$Value;
        }
    }
    return array_values(array_unique($aIds));
};
foreach ($aItems as $aSet) {
    if (!is_array($aSet)) {
        continue;
    }
    $sText = json_encode($aSet, JSON_UNESCAPED_UNICODE);
    foreach ($aWords as $sRed => $sRegex) {
        if (!preg_match($sRegex, $sText)) {
            continue;
        }
        echo "CONJUNTO $sRed | " . substr($sText, 0, 700) . "\n";
        foreach ($FileIds($aSet) as $iFile) {
            $sUrl = 'https://nap.transportes.gob.es/api/Fichero/download/' . $iFile;
            [$sHash, , $iSize] = hashOf($sUrl);
            $sSame = 'no baja';
            if ($sHash !== null) {
                $sSame = ($sHash === $aPrimaryHash[$sRed]) ? 'IGUAL a la principal' : 'distinto';
            }
            echo "FICHERO $sRed | $iFile | $iSize bytes | $sSame\n";
        }
    }
}
