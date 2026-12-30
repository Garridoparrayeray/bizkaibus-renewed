<?php
// Esquema de la base de datos y escritura de paradas, calendarios e información del feed. Lo usa build-database.php.

declare(strict_types=1);

namespace Build;

use PDO;
use Models\Search;

class Schema
{
    // Parte de las paradas de las dos líneas que tienen que compartir una de ayer y una de hoy para ser la misma.
    private const LINE_ALIAS_MIN_SHARED = 0.6;

    public static function createSchema(PDO $Pdo): void
    {
        $Pdo->exec('
            CREATE TABLE stops (
                id TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                name_normalized TEXT NOT NULL,
                area TEXT NOT NULL DEFAULT \'\',
                area_normalized TEXT NOT NULL DEFAULT \'\',
                lat REAL NOT NULL,
                lon REAL NOT NULL,
                station_id TEXT,
                platform_label TEXT,
                wheelchair_boarding INTEGER NOT NULL DEFAULT 0
            )
        ');
        $Pdo->exec('
            CREATE TABLE lines (
                id TEXT PRIMARY KEY,
                code TEXT NOT NULL,
                name TEXT NOT NULL,
                name_normalized TEXT NOT NULL,
                color TEXT,
                text_color TEXT
            )
        ');
        // Ids de línea que el operador ha cambiado: el viejo (favoritos, enlaces, buscadores) lleva al nuevo.
        $Pdo->exec('
            CREATE TABLE line_aliases (
                old_id TEXT PRIMARY KEY,
                line_id TEXT NOT NULL
            )
        ');
        // Ids de parada que el operador ha cambiado (Build\StopAliases): el viejo lleva a la parada de ahora.
        $Pdo->exec('
            CREATE TABLE stop_aliases (
                old_id TEXT PRIMARY KEY,
                stop_id TEXT NOT NULL
            )
        ');
        $Pdo->exec('
            CREATE TABLE journey_patterns (
                id TEXT PRIMARY KEY,
                line_id TEXT NOT NULL,
                headsign TEXT
            )
        ');
        $Pdo->exec('
            CREATE TABLE journey_pattern_stops (
                journey_pattern_id TEXT NOT NULL,
                seq_order INTEGER NOT NULL,
                stop_id TEXT NOT NULL
            )
        ');
        $Pdo->exec('
            CREATE TABLE service_journeys (
                id TEXT PRIMARY KEY,
                line_id TEXT NOT NULL,
                journey_pattern_id TEXT NOT NULL,
                trip_number TEXT,
                calendar_id TEXT NOT NULL,
                first_departure_seconds INTEGER,
                shape_id TEXT,
                wheelchair_accessible INTEGER NOT NULL DEFAULT 0
            )
        ');
        $Pdo->exec('
            CREATE TABLE passing_times (
                service_journey_id TEXT NOT NULL,
                seq_order INTEGER NOT NULL,
                stop_id TEXT NOT NULL,
                arrival_seconds INTEGER,
                departure_seconds INTEGER,
                dist_m REAL
            )
        ');
        // Los pasos en los que no se sube con normalidad (pickup_type 1, 2 o 3 de GTFS; los de 0 no van) y, en los de a
        // demanda, cómo se reserva: la regla de booking_rules.txt, una vez por contenido.
        $Pdo->exec('
            CREATE TABLE pickups (
                service_journey_id TEXT NOT NULL,
                seq_order INTEGER NOT NULL,
                pickup_type INTEGER NOT NULL,
                booking_rule_id TEXT,
                PRIMARY KEY (service_journey_id, seq_order)
            )
        ');
        $Pdo->exec('
            CREATE TABLE booking_rules (
                id TEXT PRIMARY KEY,
                booking_type INTEGER,
                prior_notice_last_day INTEGER,
                prior_notice_last_time TEXT,
                prior_notice_duration_min INTEGER,
                phone_number TEXT,
                url TEXT,
                message TEXT
            )
        ');
        $Pdo->exec('
            CREATE TABLE shapes (
                id TEXT PRIMARY KEY,
                points TEXT NOT NULL
            )
        ');
        $Pdo->exec('
            CREATE TABLE trip_aliases (
                trip_id TEXT PRIMARY KEY,
                service_journey_id TEXT NOT NULL
            )
        ');
        $Pdo->exec('
            CREATE TABLE service_calendars (
                id TEXT PRIMARY KEY,
                from_date TEXT NOT NULL,
                to_date TEXT NOT NULL,
                weekday_mask INTEGER NOT NULL
            )
        ');

        $Pdo->exec('
            CREATE TABLE service_calendar_exceptions (
                calendar_id TEXT NOT NULL,
                date TEXT NOT NULL,
                available INTEGER NOT NULL
            )
        ');
        $Pdo->exec('
            CREATE TABLE meta (
                key TEXT PRIMARY KEY,
                value TEXT NOT NULL
            )
        ');
    }

    // $sSource: «fallback» si el GTFS salió de la fuente de respaldo (el resumen del flujo diario lo avisa); «saved», si
    // es la copia guardada.
    // $sZipDate: el día del zip (Gtfs::zipDate), con el que se sabe lo viejo que es un respaldo.
    public static function insertMeta(
        PDO $Pdo,
        array $aFeedInfo,
        string $sSource = 'primary',
        string|null $sZipDate = null
    ): void {
        $sPublishedDate = date('Y-m-d');
        // La copia guardada se publicó el día de su zip, no hoy.
        if ($sSource === 'saved' && $sZipDate !== null) {
            $sPublishedDate = $sZipDate;
        }
        if (isset($aFeedInfo['feed_version']) && preg_match('/^\d{8}$/', $aFeedInfo['feed_version'])) {
            $sPublishedDate = Gtfs::gtfsDateToIso($aFeedInfo['feed_version']);
        }

        $Stmt = $Pdo->prepare('INSERT INTO meta (key, value) VALUES (?, ?)');
        $Stmt->execute(['schedule_source_published', $sPublishedDate]);
        $Stmt->execute(['schedule_source', $sSource]);
        if ($sZipDate !== null) {
            $Stmt->execute(['schedule_zip_date', $sZipDate]);
        }
        if (isset($aFeedInfo['feed_start_date']) && $aFeedInfo['feed_start_date'] !== '') {
            $Stmt->execute(['feed_start_date', Gtfs::gtfsDateToIso($aFeedInfo['feed_start_date'])]);
        }
        if (isset($aFeedInfo['feed_end_date']) && $aFeedInfo['feed_end_date'] !== '') {
            $Stmt->execute(['feed_end_date', Gtfs::gtfsDateToIso($aFeedInfo['feed_end_date'])]);
        }
    }

    // Nombra "Origen – Destino" las líneas que el operador publica sin nombre o sin uno de sus extremos ("-Karranza"),
    // con las paradas extremas de su patrón con más viajes.
    public static function nameLinesFromStops(PDO $Pdo): int
    {
        $aNames = $Pdo->query('SELECT id, name FROM lines')->fetchAll(PDO::FETCH_KEY_PAIR);
        $aLines = array_keys(array_filter($aNames, [self::class, 'lacksEnd']));
        $Pattern = $Pdo->prepare('
            SELECT journey_pattern_id FROM service_journeys WHERE line_id = ?
            GROUP BY journey_pattern_id ORDER BY COUNT(*) DESC LIMIT 1
        ');
        $Ends = $Pdo->prepare('
            SELECT s.name FROM journey_pattern_stops p JOIN stops s ON s.id = p.stop_id
            WHERE p.journey_pattern_id = ? ORDER BY p.seq_order
        ');
        $Update = $Pdo->prepare('UPDATE lines SET name = ?, name_normalized = ? WHERE id = ?');
        $iNamed = 0;
        foreach ($aLines as $sLineId) {
            $Pattern->execute([$sLineId]);
            $sPatternId = $Pattern->fetchColumn();
            if ($sPatternId === false) {
                continue;
            }
            $Ends->execute([$sPatternId]);
            $aNames = $Ends->fetchAll(PDO::FETCH_COLUMN);
            if (count($aNames) < 2) {
                continue;
            }
            $sName = $aNames[0] . ' – ' . end($aNames);
            $Update->execute([$sName, Search::normalize($sName), $sLineId]);
            $iNamed++;
        }
        return $iNamed;
    }

    // Las líneas de la base de ayer que hoy no están se apuntan con la de hoy que comparte más paradas (al menos
    // LINE_ALIAS_MIN_SHARED de todas las de las dos, y sin empate); las equivalencias de ayer siguen si su línea sigue.
    // Una línea que sigue en la base sin viajes hoy (la de los días de partido) no ha cambiado de id.
    public static function carryLineAliases(PDO $Pdo, string $sPreviousPath): int
    {
        $Previous = new PDO('sqlite:' . $sPreviousPath);
        $Previous->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $aOld = self::lineStops($Previous);
        $aNew = self::lineStops($Pdo);
        $aExisting = self::lineIds($Pdo);
        $aAliases = [];
        foreach (array_diff_key($aOld, $aExisting) as $sOldId => $aStops) {
            $sMatch = self::closestLine($aStops, $aNew);
            if ($sMatch !== null) {
                $aAliases[(string)$sOldId] = $sMatch;
            }
        }
        $bHadAliases = (bool)$Previous->query("SELECT 1 FROM sqlite_master WHERE name = 'line_aliases'")->fetchColumn();
        if ($bHadAliases) {
            foreach ($Previous->query('SELECT old_id, line_id FROM line_aliases')->fetchAll(PDO::FETCH_KEY_PAIR) as $sOldId => $sLineId) {
                $sTarget = $aAliases[$sLineId] ?? $sLineId;
                if (!isset($aExisting[$sOldId]) && isset($aNew[$sTarget])) {
                    $aAliases[(string)$sOldId] = $sTarget;
                }
            }
        }
        $Insert = $Pdo->prepare('INSERT OR REPLACE INTO line_aliases (old_id, line_id) VALUES (?, ?)');
        foreach ($aAliases as $sOldId => $sLineId) {
            $Insert->execute([$sOldId, $sLineId]);
        }
        return count($aAliases);
    }

    // Las equivalencias que la ficha apunta a mano (gtfs.line_aliases: un cambio de id que la base de ayer ya no
    // tenía), solo si la línea de destino existe y el id viejo no es una línea de hoy.
    public static function addLineAliases(PDO $Pdo, array $aAliases): int
    {
        $aLines = self::lineStops($Pdo);
        $aExisting = self::lineIds($Pdo);
        $Insert = $Pdo->prepare('INSERT OR REPLACE INTO line_aliases (old_id, line_id) VALUES (?, ?)');
        $iAdded = 0;
        foreach ($aAliases as $sOldId => $sLineId) {
            if (isset($aExisting[(string)$sOldId]) || !isset($aLines[(string)$sLineId])) {
                continue;
            }
            $Insert->execute([(string)$sOldId, (string)$sLineId]);
            $iAdded++;
        }
        return $iAdded;
    }

    // Cada línea con viajes y el conjunto de paradas de sus recorridos (como claves).
    private static function lineStops(PDO $Pdo): array
    {
        $aLines = [];
        $Rows = $Pdo->query('
            SELECT DISTINCT j.line_id, p.stop_id FROM service_journeys j
            JOIN journey_pattern_stops p ON p.journey_pattern_id = j.journey_pattern_id
        ');
        foreach ($Rows as $aRow) {
            $aLines[(string)$aRow['line_id']][(string)$aRow['stop_id']] = true;
        }
        return $aLines;
    }

    // Los ids de todas las líneas de la base, con viajes o sin ellos (como claves).
    private static function lineIds(PDO $Pdo): array
    {
        return array_fill_keys(array_map('strval', $Pdo->query('SELECT id FROM lines')->fetchAll(PDO::FETCH_COLUMN)), true);
    }

    private static function closestLine(array $aStops, array $aLines): string|null
    {
        $dBest = 0.0;
        $dSecond = 0.0;
        $sBest = null;
        foreach ($aLines as $sId => $aOther) {
            $iShared = count(array_intersect_key($aStops, $aOther));
            $dShare = $iShared / (count($aStops) + count($aOther) - $iShared);
            if ($dShare > $dBest) {
                $dSecond = $dBest;
                $dBest = $dShare;
                $sBest = (string)$sId;
            } elseif ($dShare > $dSecond) {
                $dSecond = $dShare;
            }
        }
        if ($dBest < self::LINE_ALIAS_MIN_SHARED || $dBest === $dSecond) {
            return null;
        }
        return $sBest;
    }

    public static function lacksEnd(string $sName): bool
    {
        $sName = trim($sName);
        return $sName === '' || str_starts_with($sName, '-') || str_ends_with($sName, '-');
    }

    // Deja solo los viajes en los que se sube en alguna de esas paradas, y de cada uno, esas paradas y su destino (para
    // saber a dónde va): el resto de paradas se quitan después con pruneUnservedStops. Devuelve los viajes que quedan.
    public static function keepStops(PDO $Pdo, array $aStopIds): int
    {
        $Pdo->exec('CREATE TEMP TABLE keep_stops (stop_id TEXT PRIMARY KEY)');
        $Insert = $Pdo->prepare('INSERT OR IGNORE INTO keep_stops VALUES (?)');
        foreach ($aStopIds as $sStopId) {
            $Insert->execute([(string)$sStopId]);
        }
        $Pdo->exec('
            DELETE FROM service_journeys WHERE id NOT IN (
                SELECT pt.service_journey_id FROM passing_times pt JOIN keep_stops k ON k.stop_id = pt.stop_id
                WHERE EXISTS (SELECT 1 FROM passing_times later WHERE later.service_journey_id = pt.service_journey_id AND later.seq_order > pt.seq_order)
            )
        ');
        $Pdo->exec('DELETE FROM passing_times WHERE service_journey_id NOT IN (SELECT id FROM service_journeys)');
        $Pdo->exec('DELETE FROM trip_aliases WHERE service_journey_id NOT IN (SELECT id FROM service_journeys)');
        $Pdo->exec('
            DELETE FROM passing_times WHERE stop_id NOT IN (SELECT stop_id FROM keep_stops)
              AND seq_order < (SELECT MAX(last.seq_order) FROM passing_times last WHERE last.service_journey_id = passing_times.service_journey_id)
        ');
        $Pdo->exec('DELETE FROM journey_patterns WHERE id NOT IN (SELECT journey_pattern_id FROM service_journeys)');
        $Pdo->exec('DELETE FROM journey_pattern_stops WHERE journey_pattern_id NOT IN (SELECT id FROM journey_patterns)');
        $Pdo->exec('
            DELETE FROM journey_pattern_stops WHERE stop_id NOT IN (SELECT stop_id FROM keep_stops)
              AND seq_order < (SELECT MAX(last.seq_order) FROM journey_pattern_stops last WHERE last.journey_pattern_id = journey_pattern_stops.journey_pattern_id)
        ');
        $Pdo->exec('DELETE FROM lines WHERE id NOT IN (SELECT line_id FROM service_journeys)');
        $Pdo->exec('DELETE FROM service_calendars WHERE id NOT IN (SELECT calendar_id FROM service_journeys)');
        $Pdo->exec('DELETE FROM service_calendar_exceptions WHERE calendar_id NOT IN (SELECT id FROM service_calendars)');
        $Pdo->exec('DELETE FROM shapes WHERE id NOT IN (SELECT shape_id FROM service_journeys WHERE shape_id IS NOT NULL)');
        $Pdo->exec('
            UPDATE service_journeys SET first_departure_seconds = (
                SELECT pt.departure_seconds FROM passing_times pt WHERE pt.service_journey_id = service_journeys.id
                ORDER BY pt.seq_order LIMIT 1
            )
        ');
        $Pdo->exec('DROP TABLE keep_stops');
        return (int)$Pdo->query('SELECT COUNT(*) FROM service_journeys')->fetchColumn();
    }

    // Un mismo tren publicado en varios viajes (uno por origen o por destino): con el mismo número de tren (los primeros
    // $iNumberLength caracteres del id) y calendario, el viaje contenido en otro más largo se junta con él.
    public static function mergeSameTrains(PDO $Pdo, int $iNumberLength): int
    {
        $Rows = $Pdo->query('SELECT service_journey_id, stop_id, arrival_seconds FROM passing_times ORDER BY service_journey_id, seq_order');
        $aStopsOf = [];
        foreach ($Rows as $aRow) {
            $aStopsOf[$aRow['service_journey_id']][$aRow['stop_id']] = $aRow['arrival_seconds'];
        }
        $aGroups = [];
        $aWheelchair = [];
        foreach ($Pdo->query('SELECT id, calendar_id, wheelchair_accessible FROM service_journeys') as $aRow) {
            $aGroups[substr($aRow['id'], 0, $iNumberLength) . '#' . $aRow['calendar_id']][] = $aRow['id'];
            $aWheelchair[$aRow['id']] = [(int)$aRow['wheelchair_accessible']];
        }
        $aDuplicates = [];
        foreach ($aGroups as $aIds) {
            usort($aIds, function ($sA, $sB) use ($aStopsOf) {
                $iByLength = count($aStopsOf[$sB] ?? []) <=> count($aStopsOf[$sA] ?? []);
                if ($iByLength !== 0) {
                    return $iByLength;
                }
                return strcmp($sA, $sB);
            });
            $aKept = [];
            foreach ($aIds as $sId) {
                $aOwn = $aStopsOf[$sId] ?? [];
                foreach ($aKept as $sKeptId) {
                    if (!empty($aOwn) && $aOwn === array_intersect_key($aStopsOf[$sKeptId], $aOwn)) {
                        $aDuplicates[$sId] = $sKeptId;
                        continue 2;
                    }
                }
                $aKept[] = $sId;
            }
        }
        $Alias = $Pdo->prepare('INSERT OR REPLACE INTO trip_aliases (trip_id, service_journey_id) VALUES (?, ?)');
        $Repoint = $Pdo->prepare('UPDATE trip_aliases SET service_journey_id = ? WHERE service_journey_id = ?');
        $Delete = $Pdo->prepare('DELETE FROM service_journeys WHERE id = ?');
        $DeleteTimes = $Pdo->prepare('DELETE FROM passing_times WHERE service_journey_id = ?');
        $SetWheelchair = $Pdo->prepare('UPDATE service_journeys SET wheelchair_accessible = ? WHERE id = ?');
        foreach ($aDuplicates as $sDuplicateId => $sKeptId) {
            $Repoint->execute([$sKeptId, $sDuplicateId]);
            $Alias->execute([$sDuplicateId, $sKeptId]);
            $DeleteTimes->execute([$sDuplicateId]);
            $Delete->execute([$sDuplicateId]);
            $aWheelchair[$sKeptId][] = $aWheelchair[$sDuplicateId][0];
        }
        foreach (array_unique($aDuplicates) as $sKeptId) {
            $SetWheelchair->execute([Gtfs::mergedWheelchair($aWheelchair[$sKeptId]), $sKeptId]);
        }
        $Pdo->exec('DELETE FROM journey_patterns WHERE id NOT IN (SELECT journey_pattern_id FROM service_journeys)');
        $Pdo->exec('DELETE FROM journey_pattern_stops WHERE journey_pattern_id NOT IN (SELECT id FROM journey_patterns)');
        $Pdo->exec('DELETE FROM lines WHERE id NOT IN (SELECT line_id FROM service_journeys)');
        return count($aDuplicates);
    }

    // Erratas del operador: un paso con hora anterior a la salida de la parada de antes se deja a esa hora, para que
    // dentro de un viaje el reloj nunca vaya hacia atrás. Devuelve cuántos pasos ha tocado.
    public static function fixBackwardTimes(PDO $Pdo): int
    {
        $sBackwards = '
            SELECT service_journey_id, seq_order, prev_departure FROM (
                SELECT service_journey_id, seq_order, arrival_seconds,
                       LAG(departure_seconds) OVER (PARTITION BY service_journey_id ORDER BY seq_order) AS prev_departure
                FROM passing_times
            ) WHERE prev_departure IS NOT NULL AND arrival_seconds < prev_departure
        ';
        $Update = $Pdo->prepare('
            UPDATE passing_times SET arrival_seconds = :at, departure_seconds = MAX(departure_seconds, :at)
            WHERE service_journey_id = :journey AND seq_order = :seq
        ');
        $iFixed = 0;
        $aRows = $Pdo->query($sBackwards)->fetchAll(PDO::FETCH_ASSOC);
        while (!empty($aRows)) {
            foreach ($aRows as $aRow) {
                $Update->execute(['at' => $aRow['prev_departure'], 'journey' => $aRow['service_journey_id'], 'seq' => $aRow['seq_order']]);
                $iFixed++;
            }
            $aRows = $Pdo->query($sBackwards)->fetchAll(PDO::FETCH_ASSOC);
        }
        return $iFixed;
    }

    // Acorta los tramos con el tiempo inflado (Gtfs::withoutInflatedSegments) con los metros ya medidos sobre el
    // trazado. Devuelve cuántos tramos ha acortado.
    public static function shortenInflatedSegments(PDO $Pdo): int
    {
        $Update = $Pdo->prepare('
            UPDATE passing_times SET arrival_seconds = ?, departure_seconds = ?
            WHERE service_journey_id = ? AND seq_order = ?
        ');
        $aJourneys = [];
        $Rows = $Pdo->query('
            SELECT service_journey_id, seq_order, arrival_seconds, departure_seconds, dist_m
            FROM passing_times ORDER BY service_journey_id, seq_order
        ');
        foreach ($Rows as $aRow) {
            $aDistance = null;
            if ($aRow['dist_m'] !== null) {
                $aDistance = (float)$aRow['dist_m'];
            }
            $aJourneys[$aRow['service_journey_id']][] = [
                'seqOrder' => (int)$aRow['seq_order'],
                'arrival' => (int)$aRow['arrival_seconds'],
                'departure' => (int)$aRow['departure_seconds'],
                'distance' => $aDistance,
            ];
        }
        $iShortened = 0;
        foreach ($aJourneys as $sJourney => $aRows) {
            $aFixed = Gtfs::withoutInflatedSegments($aRows);
            $iShift = 0;
            foreach ($aFixed as $iIndex => $aRow) {
                $iNewShift = $aRows[$iIndex]['arrival'] - $aRow['arrival'];
                if ($iNewShift > $iShift) {
                    $iShortened++;
                }
                $iShift = $iNewShift;
                if ($iShift > 0) {
                    $Update->execute([$aRow['arrival'], $aRow['departure'], $sJourney, $aRow['seqOrder']]);
                }
            }
        }
        return $iShortened;
    }

    // Las subidas y las reglas de reserva de los pasos y viajes que ya no están (keepStops, mergeSameTrains).
    public static function prunePickups(PDO $Pdo): void
    {
        $Pdo->exec('
            DELETE FROM pickups WHERE NOT EXISTS (
                SELECT 1 FROM passing_times pt
                WHERE pt.service_journey_id = pickups.service_journey_id AND pt.seq_order = pickups.seq_order
            )
        ');
        $Pdo->exec('DELETE FROM booking_rules WHERE id NOT IN (SELECT booking_rule_id FROM pickups WHERE booking_rule_id IS NOT NULL)');
    }

    public static function pruneUnservedStops(PDO $Pdo): int
    {
        $iDeletedQuays = $Pdo->exec('
            DELETE FROM stops
            WHERE station_id IS NOT NULL
              AND id NOT IN (SELECT DISTINCT stop_id FROM passing_times)
        ');
        $iDeletedStations = $Pdo->exec('
            DELETE FROM stops
            WHERE station_id IS NULL
              AND id NOT IN (SELECT DISTINCT stop_id FROM passing_times)
              AND id NOT IN (SELECT DISTINCT station_id FROM stops WHERE station_id IS NOT NULL)
        ');
        return $iDeletedQuays + $iDeletedStations;
    }

    public static function createIndexes(PDO $Pdo): void
    {
        $Pdo->exec('CREATE INDEX idx_passing_times_stop ON passing_times (stop_id, departure_seconds)');
        $Pdo->exec('CREATE INDEX IF NOT EXISTS idx_passing_times_journey ON passing_times (service_journey_id, seq_order)');
        $Pdo->exec('CREATE INDEX idx_journeys_line ON service_journeys (line_id, trip_number, first_departure_seconds)');
        $Pdo->exec('CREATE INDEX idx_journeys_calendar ON service_journeys (calendar_id)');
        $Pdo->exec('CREATE INDEX idx_pattern_stops ON journey_pattern_stops (journey_pattern_id, seq_order)');
        $Pdo->exec('CREATE INDEX idx_stops_normalized ON stops (name_normalized)');
        $Pdo->exec('CREATE INDEX idx_stops_station ON stops (station_id)');
        $Pdo->exec('CREATE INDEX idx_lines_normalized ON lines (name_normalized)');
        $Pdo->exec('CREATE INDEX idx_calendar_exceptions ON service_calendar_exceptions (calendar_id, date)');
    }

    public static function insertStops(PDO $Pdo, array $aStops): void
    {
        $Stmt = $Pdo->prepare('
            INSERT INTO stops (id, name, name_normalized, area, area_normalized, lat, lon, station_id, platform_label,
                wheelchair_boarding)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ');
        foreach ($aStops as $iId => $aStop) {
            $sArea = '';
            if (isset($aStop['area'])) {
                $sArea = $aStop['area'];
            }
            $sStationId = null;
            if (isset($aStop['stationId'])) {
                $sStationId = $aStop['stationId'];
            }
            $sPlatformLabel = null;
            if (isset($aStop['platformLabel'])) {
                $sPlatformLabel = $aStop['platformLabel'];
            }
            $Stmt->execute([
                $iId, $aStop['name'], Search::normalize($aStop['name']), $sArea, Search::normalize($sArea),
                $aStop['lat'], $aStop['lon'], $sStationId, $sPlatformLabel,
                $aStop['wheelchair'] ?? Gtfs::WHEELCHAIR_UNKNOWN,
            ]);
        }
    }

    public static function insertCalendars(PDO $Pdo, array $aCalendars): void
    {
        $Stmt = $Pdo->prepare('INSERT INTO service_calendars (id, from_date, to_date, weekday_mask) VALUES (?, ?, ?, ?)');
        $ExcludeStmt = $Pdo->prepare('INSERT INTO service_calendar_exceptions (calendar_id, date, available) VALUES (?, ?, 0)');
        $IncludeStmt = $Pdo->prepare('INSERT INTO service_calendar_exceptions (calendar_id, date, available) VALUES (?, ?, 1)');
        foreach ($aCalendars as $sId => $aCal) {
            $Stmt->execute([$sId, $aCal['from'], $aCal['to'], $aCal['weekdayMask']]);
            foreach ($aCal['excludedDates'] as $sDate) {
                $ExcludeStmt->execute([$sId, $sDate]);
            }
            foreach ($aCal['includedDates'] as $sDate) {
                $IncludeStmt->execute([$sId, $sDate]);
            }
        }
    }
}
