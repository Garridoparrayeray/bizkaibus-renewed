<?php
// TEMPORAL (no se fusiona): ¿el enlace directo del NAP (downloadLink) es otro servidor con el mismo fichero?
declare(strict_types=1);
require_once __DIR__ . '/../api/autoload.php';
require_once __DIR__ . '/build/download.php';
use Build\Download;
putenv('BIDE_DOWNLOAD_WAIT=5');
$sKey = (string)getenv('NAP_API_KEY');
foreach ([1177 => 'villavesas', 1061 => 'bus', 1066 => 'metro'] as $iFile => $sRed) {
    $Ch = curl_init("https://nap.transportes.gob.es/api/Fichero/downloadLink/$iFile");
    curl_setopt_array($Ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => ['ApiKey: ' . $sKey]]);
    $sBody = (string)curl_exec($Ch);
    echo "ENLACE $sRed $iFile | http " . curl_getinfo($Ch, CURLINFO_HTTP_CODE) . ' | ' . substr($sBody, 0, 400) . "\n";
    if (!preg_match('#https?://[^"\s]+#', $sBody, $aM)) {
        continue;
    }
    $sLink = stripslashes($aM[0]);
    // Sin la clave: ¿se baja igual y es el mismo fichero que el de la API?
    putenv('NAP_API_KEY');
    [$bLinkOk, $sLinkPath] = Download::fetchWithRetries($sLink);
    putenv('NAP_API_KEY=' . $sKey);
    [$bApiOk, $sApiPath] = Download::fetchWithRetries("https://nap.transportes.gob.es/api/Fichero/download/$iFile");
    $sSame = 'no se pudo comparar';
    if ($bLinkOk && $bApiOk) {
        $sSame = hash_file('sha256', $sLinkPath) === hash_file('sha256', $sApiPath) ? 'IGUALES byte a byte' : 'distintos';
    }
    echo "COMPARA $sRed | host " . parse_url($sLink, PHP_URL_HOST) . ' | enlace ' . ($bLinkOk ? 'baja' : "no baja ($sLinkPath)") . ' | api ' . ($bApiOk ? 'baja' : "no baja ($sApiPath)") . " | $sSame\n";
}
