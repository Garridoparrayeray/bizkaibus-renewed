<?php

namespace Models;

use Core\Config;
use Core\Ids;
use Core\Networks;

// Consultas de paradas: buscar, las más cercanas, los andenes de una estación y las líneas que pasan.
class Stop
{
    public function __construct(private \PDO $Pdo)
    {
    }

    // Con un id que el operador ha cambiado (stop_aliases), la parada de ahora, con su id nuevo y el viejo en oldId.
    public function find(int|string $iId): array|null
    {
        $Stmt = $this->safeQuery(
            'SELECT id, name, area, lat, lon FROM stops WHERE id = ?',
            'SELECT id, name, \'\' AS area, lat, lon FROM stops WHERE id = ?',
            [(string)$iId]
        );
        $aRow = $Stmt->fetch();
        if (!$aRow && is_numeric($iId) && strlen((string)$iId) < 5) {
            $Stmt = $this->safeQuery(
                'SELECT id, name, area, lat, lon FROM stops WHERE id = ?',
                'SELECT id, name, \'\' AS area, lat, lon FROM stops WHERE id = ?',
                [str_pad((string)$iId, 5, '0', STR_PAD_LEFT)]
            );
            $aRow = $Stmt->fetch();
        }
        if (!$aRow) {
            $aRow = $this->renumbered((string)$iId);
        }
        if (!$aRow) {
            return null;
        }
        $aRow['id'] = Ids::forOutput($aRow['id']);
        return $aRow;
    }

    // La parada de ahora de un id viejo, con él en oldId, o null. Las bases de antes de stop_aliases no tienen la tabla.
    private function renumbered(string $sOldId): array|null
    {
        if (!$this->Pdo->query("SELECT 1 FROM sqlite_master WHERE name = 'stop_aliases'")->fetchColumn()) {
            return null;
        }
        $Stmt = $this->safeQuery(
            'SELECT s.id, s.name, s.area, s.lat, s.lon FROM stop_aliases a JOIN stops s ON s.id = a.stop_id WHERE a.old_id = ?',
            'SELECT s.id, s.name, \'\' AS area, s.lat, s.lon FROM stop_aliases a JOIN stops s ON s.id = a.stop_id WHERE a.old_id = ?',
            [$sOldId]
        );
        $aRow = $Stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$aRow) {
            return null;
        }
        $aRow['oldId'] = Ids::forOutput($sOldId);
        return $aRow;
    }

    public function search(string $sQuery, int $iLimit = 10): array
    {
        $sNormalized = Search::normalize($sQuery);
        $aWords = Search::words($sQuery);
        if (empty($aWords)) {
            return [];
        }
        // Cada palabra puede estar en el nombre o en el pueblo; primero lo que más se parece a lo escrito.
        [$sWhere, $aWhereArgs] = Search::wordsCondition($aWords, "(name_normalized || ' ' || COALESCE(area_normalized, ''))");
        [$sFallbackWhere, $aFallbackArgs] = Search::wordsCondition($aWords, 'name_normalized');
        $sRank = 'CASE WHEN name_normalized = ? THEN 0 WHEN name_normalized LIKE ? THEN 1 WHEN name_normalized LIKE ? THEN 2 ELSE 3 END';
        $aRankArgs = [$sNormalized, $sNormalized . '%', '%' . $sNormalized . '%'];
        [$sListed, $aListedArgs] = self::listedCondition();
        $Stmt = $this->safeQuery(
            'SELECT id, name, area, lat, lon FROM stops
             WHERE ' . $sWhere . ' AND station_id IS NULL' . $sListed . '
             ORDER BY ' . $sRank . ', LENGTH(name) ASC, area ASC LIMIT ?',
            'SELECT id, name, \'\' AS area, lat, lon FROM stops
             WHERE ' . $sFallbackWhere . $sListed . '
             ORDER BY ' . $sRank . ', LENGTH(name) ASC LIMIT ?',
            [...$aWhereArgs, ...$aListedArgs, ...$aRankArgs, $iLimit],
            [...$aFallbackArgs, ...$aListedArgs, ...$aRankArgs, $iLimit]
        );
        $aRows = $Stmt->fetchAll();
        foreach ($aRows as &$aRow) {
            $aRow['id'] = Ids::forOutput($aRow['id']);
        }
        return $aRows;
    }

    public function platformsFor(string $sStationId): array
    {
        $Stmt = $this->Pdo->prepare('SELECT id, platform_label FROM stops WHERE station_id = ? ORDER BY id');
        $Stmt->execute([$sStationId]);
        $aRows = $Stmt->fetchAll();
        return array_map(fn($aRow) => ['id' => Ids::forOutput($aRow['id']), 'label' => $aRow['platform_label']], $aRows);
    }

    // ¿Está el punto en la zona de la red? La de sus paradas, con unos 5 km de margen: Renfe llega a León y Renfe larga
    // distancia, a toda España.
    public function covers(float $dLat, float $dLon): bool
    {
        [$sListed, $aListedArgs] = self::listedCondition();
        $Box = $this->Pdo->prepare('SELECT MIN(lat) AS min_lat, MAX(lat) AS max_lat, MIN(lon) AS min_lon, MAX(lon) AS max_lon FROM stops WHERE 1 = 1' . $sListed);
        $Box->execute($aListedArgs);
        $aBox = $Box->fetch();
        if (empty($aBox) || $aBox['min_lat'] === null) {
            return false;
        }
        $dMargin = 0.05;
        return $dLat >= $aBox['min_lat'] - $dMargin && $dLat <= $aBox['max_lat'] + $dMargin
            && $dLon >= $aBox['min_lon'] - $dMargin && $dLon <= $aBox['max_lon'] + $dMargin;
    }

    public function nearest(float $dLat, float $dLon, int $iLimit = 5, int $iRadiusMeters = 2000): array
    {
        $dLatDelta = $iRadiusMeters / 111320;
        $dLonDelta = $iRadiusMeters / (111320 * max(cos(deg2rad($dLat)), 0.01));
        [$sListed, $aListedArgs] = self::listedCondition();
        $Stmt = $this->Pdo->prepare('
            SELECT id, name, area, lat, lon FROM stops
            WHERE station_id IS NULL AND lat BETWEEN ? AND ? AND lon BETWEEN ? AND ?' . $sListed . '
        ');
        $Stmt->execute([$dLat - $dLatDelta, $dLat + $dLatDelta, $dLon - $dLonDelta, $dLon + $dLonDelta, ...$aListedArgs]);

        $aNearby = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $iDistance = (int)round(self::distanceMeters($dLat, $dLon, (float)$aRow['lat'], (float)$aRow['lon']));
            if ($iDistance > $iRadiusMeters) {
                continue;
            }
            $aRow['id'] = Ids::forOutput($aRow['id']);
            $aRow['distanceM'] = $iDistance;
            $aNearby[] = $aRow;
        }
        usort($aNearby, fn($aA, $aB) => $aA['distanceM'] <=> $aB['distanceM']);
        return array_slice($aNearby, 0, $iLimit);
    }

    /*
     * ¿Solo terminan viajes en la parada (o en los andenes de la estación)? Pasa alguno y en todos es la última: no
     * sale ninguno. Irunbus 1592, «Fermín Calbetón-guilló»: la L3 y la L4 acaban ahí y salen de la 1517, a 60 m. Como
     * en las próximas salidas (ServiceJourney::upcomingAtStop), sale el que tiene otra parada después.
     */
    public function terminusOnly(string $sStopId): bool
    {
        [$sIn, $aIds] = $this->stopAndPlatforms($sStopId);
        $Stmt = $this->Pdo->prepare('SELECT EXISTS (SELECT 1 FROM passing_times pt WHERE pt.stop_id IN (' . $sIn . '))');
        $Stmt->execute($aIds);
        return (bool)$Stmt->fetchColumn() && !$this->departsFrom($sIn, $aIds, '');
    }

    // ¿Pasan viajes que siguen, pero en ninguno se puede subir (pickup_type 1 del GTFS)? Las paradas de Lurraldebus en
    // Donostia donde la línea que llega de fuera solo deja bajar (Zurriola, Kursaal).
    public function dropOffOnly(string $sStopId): bool
    {
        $sBoarding = (new ServiceJourney($this->Pdo))->boardingCondition();
        if ($sBoarding === '') {
            return false;
        }
        [$sIn, $aIds] = $this->stopAndPlatforms($sStopId);
        return $this->departsFrom($sIn, $aIds, '') && !$this->departsFrom($sIn, $aIds, $sBoarding);
    }

    // ¿Sale de esas paradas algún viaje (con otra parada después) que cumpla la condición?
    private function departsFrom(string $sIn, array $aIds, string $sCondition): bool
    {
        $Stmt = $this->Pdo->prepare('
            SELECT EXISTS (
                SELECT 1 FROM passing_times pt
                JOIN service_journeys sj ON sj.id = pt.service_journey_id
                WHERE pt.stop_id IN (' . $sIn . ') AND sj.calendar_id != \'PRUEBA\'
                  AND EXISTS (SELECT 1 FROM passing_times later
                              WHERE later.service_journey_id = pt.service_journey_id AND later.seq_order > pt.seq_order)' . $sCondition . '
            )
        ');
        $Stmt->execute($aIds);
        return (bool)$Stmt->fetchColumn();
    }

    // La parada más cercana a $aStop (a $iRadiusMeters como mucho) de la que sale alguna de $aLines, con las que salen
    // de ella: ['id', 'name', 'distanceM', 'lineCodes'], o null si no hay ninguna.
    public function nearestDeparture(array $aStop, array $aLines, int $iRadiusMeters): array|null
    {
        $aLineIds = array_map(fn($aLine) => (string)$aLine['id'], $aLines);
        if (empty($aLineIds)) {
            return null;
        }
        $sLines = implode(',', array_fill(0, \count($aLineIds), '?'));
        $sBoarding = (new ServiceJourney($this->Pdo))->boardingCondition();
        foreach ($this->nearest((float)$aStop['lat'], (float)$aStop['lon'], PHP_INT_MAX, $iRadiusMeters) as $aNear) {
            if ((string)$aNear['id'] === (string)$aStop['id']) {
                continue;
            }
            [$sIn, $aIds] = $this->stopAndPlatforms((string)$aNear['id']);
            $Stmt = $this->Pdo->prepare('
                SELECT DISTINCT l.code FROM passing_times pt
                JOIN service_journeys sj ON sj.id = pt.service_journey_id
                JOIN lines l ON l.id = sj.line_id
                WHERE pt.stop_id IN (' . $sIn . ') AND sj.line_id IN (' . $sLines . ') AND sj.calendar_id != \'PRUEBA\'
                  AND EXISTS (SELECT 1 FROM passing_times later
                              WHERE later.service_journey_id = pt.service_journey_id AND later.seq_order > pt.seq_order)' . $sBoarding . '
                ORDER BY l.code
            ');
            $Stmt->execute([...$aIds, ...$aLineIds]);
            $aCodes = $Stmt->fetchAll(\PDO::FETCH_COLUMN);
            if (!empty($aCodes)) {
                return ['id' => $aNear['id'], 'name' => $aNear['name'], 'distanceM' => $aNear['distanceM'], 'lineCodes' => $aCodes];
            }
        }
        return null;
    }

    // La parada y sus andenes, si es una estación: ['?, ?, …', sus ids], para un «stop_id IN (…)».
    private function stopAndPlatforms(string $sStopId): array
    {
        $aIds = [$sStopId, ...array_map(fn($aPlatform) => (string)$aPlatform['id'], $this->platformsFor($sStopId))];
        return [implode(',', array_fill(0, \count($aIds), '?')), $aIds];
    }

    // Con gtfs.keep_stops en la ficha, solo esas paradas: [' AND id IN (?, …)', sus ids], o ['', []] si son todas.
    private static function listedCondition(): array
    {
        $aListed = Networks::listedStops(Config::current());
        if ($aListed === null) {
            return ['', []];
        }
        return [' AND id IN (' . implode(',', array_fill(0, \count($aListed), '?')) . ')', array_map('strval', array_keys($aListed))];
    }

    // Metros en línea recta entre dos puntos. También lo usa tests/planner-check.php.
    public static function distanceMeters(float $dLat1, float $dLon1, float $dLat2, float $dLon2): float
    {
        $dPhi1 = deg2rad($dLat1);
        $dPhi2 = deg2rad($dLat2);
        $dA = sin(($dPhi2 - $dPhi1) / 2) ** 2 + cos($dPhi1) * cos($dPhi2) * sin(deg2rad($dLon2 - $dLon1) / 2) ** 2;
        return 2 * 6371000 * asin(min(1, sqrt($dA)));
    }

    // Hacia dónde van los recorridos que pasan por cada parada (sin contar los que acaban en ella): su rótulo o, con
    // $bFromLastStop (redes cuyo GTFS no trae un rótulo útil), el nombre de su última parada.
    public function headsignsForMany(array $aStopIds, int $iLimitPerStop = 2, bool $bFromLastStop = false): array
    {
        if (empty($aStopIds)) {
            return [];
        }
        $sHeadsign = 'jp.headsign';
        if ($bFromLastStop) {
            $sHeadsign = '(SELECT s.name FROM journey_pattern_stops lastStop JOIN stops s ON s.id = lastStop.stop_id
                WHERE lastStop.journey_pattern_id = jps.journey_pattern_id ORDER BY lastStop.seq_order DESC LIMIT 1)';
        }
        $sPlaceholders = implode(',', array_fill(0, count($aStopIds), '?'));
        $Stmt = $this->Pdo->prepare('
            SELECT DISTINCT stop_id, headsign FROM (
                SELECT jps.stop_id, ' . $sHeadsign . ' AS headsign
                FROM journey_pattern_stops jps
                JOIN journey_patterns jp ON jp.id = jps.journey_pattern_id
                WHERE jps.stop_id IN (' . $sPlaceholders . ')
                  AND jps.seq_order < (SELECT MAX(last.seq_order) FROM journey_pattern_stops last WHERE last.journey_pattern_id = jps.journey_pattern_id)
            )
            WHERE headsign IS NOT NULL AND headsign != \'\'
        ');
        $Stmt->execute(array_values($aStopIds));
        $aByStop = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $aByStop[$aRow['stop_id']][] = $aRow['headsign'];
        }
        return array_map(fn($aHeadsigns) => array_slice($aHeadsigns, 0, $iLimitPerStop), $aByStop);
    }

    // Las paradas (no andenes) con ese nombre y esa zona: si hay más de una, su página dice cuál es.
    public function sameName(string $sName, string $sArea): array
    {
        $Stmt = $this->safeQuery(
            "SELECT id FROM stops WHERE name = ? AND COALESCE(area, '') = ? AND station_id IS NULL ORDER BY id",
            'SELECT id FROM stops WHERE name = ? ORDER BY id',
            [$sName, $sArea],
            [$sName]
        );
        return array_map(fn($Id) => (string)Ids::forOutput($Id), $Stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    public function linesServing(int|string $iStopId): array
    {
        $Stmt = $this->safeQuery(
            'SELECT DISTINCT l.id, l.code, l.name
             FROM journey_pattern_stops jps
             JOIN journey_patterns jp ON jp.id = jps.journey_pattern_id
             JOIN lines l ON l.id = jp.line_id
             WHERE jps.stop_id = ? OR jps.stop_id IN (SELECT id FROM stops WHERE station_id = ?)
             ORDER BY l.code',
            'SELECT DISTINCT l.id, l.code, l.name
             FROM journey_pattern_stops jps
             JOIN journey_patterns jp ON jp.id = jps.journey_pattern_id
             JOIN lines l ON l.id = jp.line_id
             WHERE jps.stop_id = ?
             ORDER BY l.code',
            [$iStopId, $iStopId],
            [$iStopId]
        );
        $aRows = $Stmt->fetchAll();
        foreach ($aRows as &$aRow) {
            $aRow['id'] = Ids::forOutput($aRow['id']);
        }
        return Config::withoutHiddenLines($aRows);
    }

    private function safeQuery(string $sSql, string $sFallbackSql, array $aArgs, array|null $aFallbackArgs = null): \PDOStatement
    {
        try {
            $Stmt = $this->Pdo->prepare($sSql);
            $Stmt->execute($aArgs);
            return $Stmt;
        } catch (\PDOException $Ex) {
            if (!str_contains($Ex->getMessage(), 'no such column')) {
                throw $Ex;
            }
            $Stmt = $this->Pdo->prepare($sFallbackSql);
            if (isset($aFallbackArgs)) {
                $Stmt->execute($aFallbackArgs);
            } else {
                $Stmt->execute($aArgs);
            }
            return $Stmt;
        }
    }
}
