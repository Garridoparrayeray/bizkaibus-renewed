<?php
// Las tarifas del GTFS (fare_attributes.txt y fare_rules.txt, GTFS Fares v1) para el coste del planificador: la zona
// de cada parada y el precio por línea y zonas de origen y destino. build-database.php las guarda en la base de las
// redes con fares.gtfs en su ficha y scripts/build-fares.php las pasa al planificador con los precios comprobados.

declare(strict_types=1);

namespace Build;

use PDO;
use ZipArchive;

class Fares
{
    // Una regla sin línea o sin zona vale para cualquiera.
    public const ANY = '';

    // La zona de cada parada de $aStopIds (los ids de la base): la suya en stops.txt o, sin ella, la de su estación.
    public static function stopZones(ZipArchive $Zip, array $aStopIds): array
    {
        $aOwn = [];
        $aParent = [];
        foreach (Gtfs::readCsv($Zip, 'stops.txt') as $aRow) {
            // Metro Bilbao da el mismo id a la estación («1») y a su andén («1.0»): vale la que trae zona.
            $sId = Gtfs::stripFloatIdSuffix($aRow['stop_id']);
            if (($aRow['zone_id'] ?? self::ANY) !== self::ANY) {
                $aOwn[$sId] = $aRow['zone_id'];
            }
            if (($aRow['parent_station'] ?? self::ANY) !== self::ANY) {
                $aParent[$sId] = Gtfs::stripFloatIdSuffix($aRow['parent_station']);
            }
        }
        $aZones = [];
        foreach ($aStopIds as $Id) {
            $sId = (string)$Id;
            $sZone = $aOwn[$sId] ?? self::ANY;
            if ($sZone === self::ANY) {
                $sZone = $aOwn[$aParent[$sId] ?? self::ANY] ?? self::ANY;
            }
            if ($sZone !== self::ANY) {
                $aZones[$sId] = $sZone;
            }
        }
        return $aZones;
    }

    // Las reglas como [línea, zona de origen, zona de destino, precio con dos decimales], sin repetir. Sin
    // fare_attributes.txt o sin fare_rules.txt, ninguna.
    public static function rules(ZipArchive $Zip): array
    {
        $aPrices = [];
        foreach (Gtfs::readCsv($Zip, 'fare_attributes.txt', false) as $aRow) {
            $aPrices[$aRow['fare_id']] = self::price($aRow['price']);
        }
        $aRules = [];
        foreach (Gtfs::readCsv($Zip, 'fare_rules.txt', false) as $aRow) {
            if (!isset($aPrices[$aRow['fare_id']])) {
                continue;
            }
            $aRule = [$aRow['route_id'] ?? self::ANY, $aRow['origin_id'] ?? self::ANY,
                $aRow['destination_id'] ?? self::ANY, $aPrices[$aRow['fare_id']]];
            $aRules[implode("\t", $aRule)] = $aRule;
        }
        return array_values($aRules);
    }

    // «2.2» o «  2.20000» del GTFS como «2.20».
    public static function price(string $sPrice): string
    {
        return number_format((float)$sPrice, 2, '.', '');
    }

    public static function save(PDO $Pdo, array $aZones, array $aRules): void
    {
        $Pdo->exec('CREATE TABLE fare_zones (stop_id TEXT PRIMARY KEY, zone_id TEXT NOT NULL)');
        $Pdo->exec('CREATE TABLE fare_rules (line_id TEXT NOT NULL, origin_zone TEXT NOT NULL, '
            . 'destination_zone TEXT NOT NULL, price TEXT NOT NULL)');
        $InsertZone = $Pdo->prepare('INSERT INTO fare_zones (stop_id, zone_id) VALUES (?, ?)');
        foreach ($aZones as $sStop => $sZone) {
            $InsertZone->execute([(string)$sStop, $sZone]);
        }
        $InsertRule = $Pdo->prepare('INSERT INTO fare_rules (line_id, origin_zone, destination_zone, price) '
            . 'VALUES (?, ?, ?, ?)');
        foreach ($aRules as $aRule) {
            $InsertRule->execute($aRule);
        }
    }

    // Lo que el planificador necesita de una red con fares.gtfs ($aFares, de su ficha): las reglas de sus líneas con un
    // precio comprobado (prices) y, si alguna regla tiene zona, la de cada parada ([zona => [ids]]). Una regla con
    // otro precio o con dos precios para lo mismo no va, y $Warn lo dice. Null si la base no trae tarifas.
    public static function plannerData(PDO $Pdo, array $aFares, callable $Warn): array|null
    {
        $aTables = $Pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE 'fare_%'")
            ->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('fare_rules', $aTables, true) || !in_array('fare_zones', $aTables, true)) {
            return null;
        }
        $aLines = array_flip($Pdo->query('SELECT id FROM lines')->fetchAll(PDO::FETCH_COLUMN));
        $aVerified = array_flip($aFares['prices'] ?? []);
        $aNow = self::renewed($Pdo, $aFares);
        $aByKey = [];
        foreach ($Pdo->query('SELECT line_id, origin_zone, destination_zone, price FROM fare_rules') as $aRow) {
            $sLine = (string)$aRow['line_id'];
            if ($sLine !== self::ANY && !isset($aLines[$sLine])) {
                continue;
            }
            $sPrice = self::price((string)$aRow['price']);
            $aRule = [$sLine, (string)$aRow['origin_zone'], (string)$aRow['destination_zone'], $aNow[$sPrice] ?? $sPrice];
            if (!isset($aVerified[$aRule[3]])) {
                $Warn('el GTFS da ' . $aRule[3] . ' € (línea «' . $sLine . '») y no está entre los precios comprobados');
                continue;
            }
            $aByKey[implode("\t", \array_slice($aRule, 0, 3))][$aRule[3]] = $aRule;
        }
        $aRules = [];
        foreach ($aByKey as $sKey => $aPrices) {
            if (\count($aPrices) > 1) {
                $Warn('dos precios para lo mismo (' . str_replace("\t", ' ', $sKey) . '): ' . implode(', ', array_keys($aPrices)));
                continue;
            }
            $aRules[] = reset($aPrices);
        }
        if ($aRules === []) {
            return null;
        }
        return self::withZones($Pdo, $aRules);
    }

    // Los precios de las reglas de sus líneas que no están entre los comprobados de la ficha, de menor a mayor.
    public static function unverifiedPrices(PDO $Pdo, array $aFares): array
    {
        $aTables = $Pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'fare_rules'")->fetchAll();
        if ($aTables === []) {
            return [];
        }
        $aNow = self::renewed($Pdo, $aFares);
        $aSeen = array_map(fn(string $sPrice) => $aNow[$sPrice] ?? $sPrice, self::seenPrices($Pdo));
        $aNew = array_values(array_unique(array_diff($aSeen, $aFares['prices'] ?? [])));
        sort($aNew, SORT_NUMERIC);
        return $aNew;
    }

    // Los precios de las reglas de sus líneas, sin repetir y con dos decimales.
    private static function seenPrices(PDO $Pdo): array
    {
        $aSeen = $Pdo->query("SELECT DISTINCT price FROM fare_rules WHERE line_id = '' OR line_id IN (SELECT id FROM lines)")
            ->fetchAll(PDO::FETCH_COLUMN);
        return array_values(array_unique(array_map(fn($Price) => self::price((string)$Price), $aSeen)));
    }

    // Las tarifas que el operador ya ha subido pero su GTFS no: gtfs_before de la ficha, [el de antes => el de ahora].
    // Solo mientras todos los del GTFS sean de antes: en cuanto trae otro, ya se ha puesto al día y valen los suyos.
    private static function renewed(PDO $Pdo, array $aFares): array
    {
        $aBefore = $aFares['gtfs_before'] ?? [];
        if (array_diff(self::seenPrices($Pdo), array_map('strval', array_keys($aBefore))) !== []) {
            return [];
        }
        return $aBefore;
    }

    // Las redes con precio cuya ficha se comprobó antes de ese año: las tarifas cambian en enero.
    public static function checkedBefore(array $aNetworks, string $sYear): array
    {
        $aOld = array_filter($aNetworks, fn(array $aNetwork) => ($aNetwork['fares']['kind'] ?? 'none') !== 'none'
            && substr((string)($aNetwork['fares']['checked'] ?? ''), 0, 4) < $sYear);
        return array_keys($aOld);
    }

    // Las reglas y, si hacen falta, las zonas. Con una sola zona en toda la red, las reglas no la llevan (las de otra
    // zona no valen) y las zonas no van.
    private static function withZones(PDO $Pdo, array $aRules): array
    {
        $aZones = [];
        foreach ($Pdo->query('SELECT z.stop_id, z.zone_id FROM fare_zones z JOIN stops s ON s.id = z.stop_id') as $aRow) {
            $aZones[(string)$aRow['zone_id']][] = (string)$aRow['stop_id'];
        }
        if (\count($aZones) === 1) {
            $aRules = self::withoutZone($aRules, (string)array_key_first($aZones));
        }
        $bZoned = false;
        foreach ($aRules as $aRule) {
            $bZoned = $bZoned || $aRule[1] !== self::ANY || $aRule[2] !== self::ANY;
        }
        sort($aRules);
        if (!$bZoned) {
            return ['rules' => $aRules];
        }
        ksort($aZones, SORT_STRING);
        return ['rules' => $aRules, 'zones' => $aZones];
    }

    // Las reglas de una red con una sola zona ($sZone), sin ella: las que piden otra zona no van.
    private static function withoutZone(array $aRules, string $sZone): array
    {
        $aKept = [];
        foreach ($aRules as $aRule) {
            if (\in_array($aRule[1], [self::ANY, $sZone], true) && \in_array($aRule[2], [self::ANY, $sZone], true)) {
                $aKept[] = [$aRule[0], self::ANY, self::ANY, $aRule[3]];
            }
        }
        return $aKept;
    }
}
