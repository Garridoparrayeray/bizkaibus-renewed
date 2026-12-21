<?php

// Siembra las equivalencias de paradas de una red (scripts/stop-aliases/<red>.json) comparando una base de antes de un
// cambio de números con una de después, con las mismas reglas que la construcción (Build\StopAliases). Hace falta
// cuando la construcción ya no lo ve: la base de ayer ya trae los números nuevos. Lo que ya hubiera en el fichero se
// queda, salvo las parejas nuevas que lo cambien. Las bases se hacen con build-database.php --source=<gtfs> --output=…
// Uso: php scripts/seed-stop-aliases.php --red=irunbus --previous=antes.sqlite [--current=después.sqlite] [--note=…]

declare(strict_types=1);

require_once __DIR__ . '/../api/Core/Networks.php';
require_once __DIR__ . '/build/stop-aliases.php';

use Build\StopAliases;

const SEEDS_DIR = __DIR__ . '/stop-aliases';
const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT;

function openDatabase(string $sPath): PDO
{
    if (!is_file($sPath)) {
        fwrite(STDERR, "No existe la base $sPath\n");
        exit(1);
    }
    $Db = new PDO('sqlite:' . $sPath);
    $Db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $Db;
}

$aOptions = getopt('', ['red:', 'previous:', 'current::', 'note::']);
if (!isset($aOptions['red'], $aOptions['previous']) || !\Core\Networks::exists($aOptions['red'])) {
    fwrite(STDERR, "Uso: php scripts/seed-stop-aliases.php --red=<red> --previous=antes.sqlite [--current=después.sqlite] [--note=…]\n");
    exit(1);
}
$sNetwork = $aOptions['red'];
$sCurrent = $aOptions['current'] ?? \Core\Networks::get($sNetwork)['db_path'];
[$aMatched, $aLost] = StopAliases::compare(openDatabase($aOptions['previous']), openDatabase($sCurrent));

$sPath = SEEDS_DIR . '/' . $sNetwork . '.json';
$aSeed = ['note' => '', 'stops' => []];
if (is_file($sPath)) {
    $aStops = StopAliases::seeds($sNetwork, SEEDS_DIR);
    $aSeed = ['note' => json_decode((string)file_get_contents($sPath), true)['note'] ?? '', 'stops' => $aStops];
}
$aSeed['note'] = $aOptions['note'] ?? $aSeed['note'];
$aSeed['stops'] = array_map('strval', $aMatched + $aSeed['stops']);
ksort($aSeed['stops'], SORT_NATURAL);
@mkdir(SEEDS_DIR, 0775, true);
file_put_contents($sPath, json_encode($aSeed, JSON_FLAGS) . "\n");
printf("%s: %d paradas renumeradas, %d sin pareja (%s); %d equivalencias en %s\n", $sNetwork, count($aMatched), count($aLost),
    implode(', ', $aLost), count($aSeed['stops']), $sPath);
