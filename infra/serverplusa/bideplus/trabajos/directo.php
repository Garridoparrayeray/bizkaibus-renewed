<?php

declare(strict_types=1);

// Captura en serverplusa de lo que no pasa por el motor: cada fuente se guarda cuando cambia, hasta una hora, en la
// carpeta del bloque que abre y cierra captura.sh. Los mismos nombres que engine/renfe/tools/capture.php (tu_, vp_),
// con el feed recortado a los viajes de la red igual que allí, pero vale para las redes que no tienen las dos fuentes.

// php directo.php directo <carpeta> --red=<red> --hasta=<hora unix> [--intervalo=30]: tu_<AAAAMMDD_HHMMSS>.pb (horas
// previstas) y vp_<…>.pb (posiciones). php directo.php avisos <carpeta> --hasta=<hora unix> [--intervalo=60]: las
// incidencias de todas las redes (redes.php avisos), en <carpeta>/<nombre>/al_<…>.pb o sx_<…>.xml.

date_default_timezone_set('Europe/Madrid');

$sRaiz = getenv('RAIZ') ?: '/srv/apps/bideplus-trabajos';
require $sRaiz . '/bideplus/api/autoload.php';

use Core\Config;
use Core\Database;
use Core\Http;

const FEEDS = ['tu' => 'trip_updates_url', 'vp' => 'vehicle_positions_url'];
const HTTP_TIMEOUT_SECONDS = 20;
// El recorte del motor de Renfe (repositorio privado): sin él, o sin la base de la red, se guarda el feed entero.
const FEED_FILTER = 'Engine\\Renfe\\FeedFilter';
// Campos de un FeedMessage de GTFS-Realtime: la cabecera (con la hora del feed) y las entidades.
const FEED_HEADER = 1;
const FEED_ENTITY = 2;
const WIRE_VARINT = 0;
const WIRE_FIXED64 = 1;
const WIRE_BYTES = 2;
const WIRE_FIXED32 = 5;
const VARINT_MORE = 0x80;
const VARINT_BITS = 0x7F;
const FIXED_BYTES = [WIRE_FIXED64 => 8, WIRE_FIXED32 => 4];
// Lo que cambia en cada lectura de un SIRI aunque no haya nada nuevo.
const SIRI_CLOCKS = '#<((?:\w+:)?(?:ResponseTimestamp|ValidUntil|ShortestPossibleCycle))>[^<]*</\1>#';

function option(array $aArgv, string $sName, string $sDefault): string
{
    foreach ($aArgv as $sArg) {
        if (str_starts_with($sArg, '--' . $sName . '=')) {
            return substr($sArg, strlen($sName) + 3);
        }
    }
    return $sDefault;
}

function readVarint(string $sData, int &$iPos): int
{
    $iValue = 0;
    $iShift = 0;
    do {
        if ($iPos >= strlen($sData)) {
            throw new RuntimeException('protobuf cortado');
        }
        $iByte = ord($sData[$iPos++]);
        $iValue |= ($iByte & VARINT_BITS) << $iShift;
        $iShift += 7;
    } while ($iByte & VARINT_MORE);
    return $iValue;
}

// Un GTFS-Realtime sin su cabecera (y cuántas entidades trae): si solo cambia la hora del feed, no hay nada nuevo.
function withoutHeader(string $sFeed, int &$iEntities = 0): string
{
    $sRest = '';
    $iEntities = 0;
    $iPos = 0;
    $iLength = strlen($sFeed);
    while ($iPos < $iLength) {
        $iStart = $iPos;
        $iTag = readVarint($sFeed, $iPos);
        $iWire = $iTag & 7;
        if ($iWire === WIRE_VARINT) {
            readVarint($sFeed, $iPos);
        } elseif ($iWire === WIRE_BYTES) {
            $iPos += readVarint($sFeed, $iPos);
        } elseif (isset(FIXED_BYTES[$iWire])) {
            $iPos += FIXED_BYTES[$iWire];
        } else {
            throw new RuntimeException("protobuf con un campo de tipo $iWire");
        }
        if ($iTag >> 3 !== FEED_HEADER) {
            $sRest .= substr($sFeed, $iStart, $iPos - $iStart);
            $iEntities += (int)($iTag >> 3 === FEED_ENTITY);
        }
    }
    return $sRest;
}

// El recorte de la red: sus viajes (con los fusionados en ellos) y sus paradas, de su base. Null para guardarlo entero.
function networkFilter(): object|null
{
    if (!class_exists(FEED_FILTER) || !is_file(Config::current()['db_path'])) {
        $sNetwork = Config::network();
        fwrite(STDERR, date('H:i:s') . " sin el recorte del motor o sin la base de $sNetwork: se guarda entero\n");
        return null;
    }
    $Pdo = Database::connection();
    $sTrips = 'SELECT id FROM service_journeys';
    if ($Pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'trip_aliases'")->fetchColumn()) {
        $sTrips .= ' UNION SELECT trip_id FROM trip_aliases';
    }
    $aTrips = array_flip($Pdo->query($sTrips)->fetchAll(PDO::FETCH_COLUMN));
    $aStops = array_flip($Pdo->query('SELECT id FROM stops')->fetchAll(PDO::FETCH_COLUMN));
    $sClass = FEED_FILTER;
    return new $sClass($aTrips, $aStops);
}

// [lo que se guarda, lo que se compara con la vez anterior, entidades que quedan, entidades que había].
function directPiece(string $sFeed, object|null $Filter): array
{
    if ($Filter !== null) {
        return $Filter->filter($sFeed);
    }
    $iKept = 0;
    $sEntities = withoutHeader($sFeed, $iKept);
    return [$sFeed, $sEntities, $iKept, $iKept];
}

function alertPiece(string $sBody, string $sFormat): array
{
    if ($sFormat === 'gtfs-rt') {
        return [$sBody, withoutHeader($sBody), 'al', 'pb'];
    }
    return [$sBody, (string)preg_replace(SIRI_CLOCKS, '', $sBody), 'sx', 'xml'];
}

// Lee cada fuente cada $iInterval segundos hasta $iEnd y llama a $Save con lo leído. La última espera se acorta para
// acabar a esa hora: el bloque siguiente empieza justo donde acaba este.
function loop(array $aSources, int $iEnd, int $iInterval, callable $Save): int
{
    $iSaved = 0;
    while (time() < $iEnd) {
        foreach ($aSources as $sName => $sUrl) {
            try {
                $iSaved += $Save($sName, Http::get($sUrl, HTTP_TIMEOUT_SECONDS));
            } catch (RuntimeException $Ex) {
                fwrite(STDERR, date('H:i:s') . " $sName: " . $Ex->getMessage() . "\n");
            }
        }
        $iWait = min($iInterval, $iEnd - time());
        if ($iWait > 0) {
            sleep($iWait);
        }
    }
    return $iSaved;
}

function captureDirect(string $sDir, string $sNetwork, int $iEnd, int $iInterval): int
{
    Config::set($sNetwork);
    $aSources = [];
    foreach (FEEDS as $sPrefix => $sKey) {
        $sUrl = (string)(Config::current()['gtfs_rt'][$sKey] ?? '');
        if ($sUrl !== '') {
            $aSources[$sPrefix] = $sUrl;
        }
    }
    $Filter = networkFilter();
    $aLastHash = [];
    $Save = function (string $sPrefix, string $sFeed) use ($sDir, $Filter, &$aLastHash): int {
        [$sKept, $sCompared, $iKept, $iTotal] = directPiece($sFeed, $Filter);
        $sHash = md5($sCompared);
        if ($iKept === 0 || $sHash === ($aLastHash[$sPrefix] ?? '')) {
            return 0;
        }
        $aLastHash[$sPrefix] = $sHash;
        file_put_contents($sDir . '/' . $sPrefix . '_' . date('Ymd_His') . '.pb', $sKept);
        echo date('H:i:s') . " $sPrefix: $iKept de $iTotal\n";
        return 1;
    };
    return loop($aSources, $iEnd, $iInterval, $Save);
}

function captureAlerts(string $sDir, int $iEnd, int $iInterval): int
{
    $aSources = [];
    $aFormats = [];
    exec('php ' . escapeshellarg(__DIR__ . '/redes.php') . ' avisos', $aRows);
    foreach ($aRows as $sRow) {
        [$sName, $sFormat, $sUrl] = explode("\t", $sRow);
        $aSources[$sName] = $sUrl;
        $aFormats[$sName] = $sFormat;
    }
    $aLastHash = [];
    $Save = function (string $sName, string $sBody) use ($sDir, $aFormats, &$aLastHash): int {
        [$sKept, $sCompared, $sPrefix, $sExtension] = alertPiece($sBody, $aFormats[$sName]);
        $sHash = md5($sCompared);
        if ($sHash === ($aLastHash[$sName] ?? '')) {
            return 0;
        }
        $aLastHash[$sName] = $sHash;
        if (!is_dir("$sDir/$sName")) {
            mkdir("$sDir/$sName", 0777, true);
        }
        file_put_contents("$sDir/$sName/{$sPrefix}_" . date('Ymd_His') . ".$sExtension", $sKept);
        echo date('H:i:s') . " $sName: " . strlen($sKept) . " bytes\n";
        return 1;
    };
    return loop($aSources, $iEnd, $iInterval, $Save);
}

$sMode = $argv[1] ?? '';
$sDir = $argv[2] ?? '';
$iEnd = (int)option($argv, 'hasta', '0');
if (!in_array($sMode, ['directo', 'avisos'], true) || $sDir === '' || str_starts_with($sDir, '--') || $iEnd <= time()) {
    fwrite(STDERR, "Uso: php directo.php directo <carpeta> --red=<red> --hasta=<hora unix> [--intervalo=30]\n");
    fwrite(STDERR, "     php directo.php avisos <carpeta> --hasta=<hora unix> [--intervalo=60]\n");
    exit(1);
}
if (!is_dir($sDir)) {
    mkdir($sDir, 0777, true);
}
if ($sMode === 'directo') {
    $iSaved = captureDirect($sDir, option($argv, 'red', ''), $iEnd, (int)option($argv, 'intervalo', '30'));
} else {
    $iSaved = captureAlerts($sDir, $iEnd, (int)option($argv, 'intervalo', '60'));
}
echo "$iSaved capturas en $sDir\n";
