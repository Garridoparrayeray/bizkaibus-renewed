<?php

namespace Models;

use Services\Calendar;

// Consultas de viajes del horario: próximas salidas en una parada, horario de una línea y los datos de un
// viaje concreto. Los calendarios (qué días circula cada viaje) se resuelven aquí.
class ServiceJourney
{
    // Un id de viaje con la fecha de la versión del GTFS detrás (Renfe larga distancia): el tren y la fecha.
    private const DATED_TRIP_ID = '/^(.+)\\d{4}-\\d{2}-\\d{2}$/';

    private const DEDUPE_TOLERANCE_SECONDS = 90;

    private const PAST_GRACE_SECONDS = 900;

    private const COUNTED_PAST_SECONDS = 120;
    // Ningún viaje dura más (el más largo, un Bizkaibus de noche, ronda las 2 h): acota los que pueden ir en marcha.
    private const LONGEST_TRIP_SECONDS = 6 * 3600;

    private const SUNDAY_ONLY_MASK = 0b1000000;
    // Parte de los viajes del día que van también los domingos a partir de la cual es festivo (isHoliday).
    private const HOLIDAY_SUNDAY_SHARE = 0.5;

    private const LAST_STOP_NAME_SUBQUERY = '(
        SELECT s2.name FROM passing_times pt2
        JOIN stops s2 ON s2.id = pt2.stop_id
        WHERE pt2.service_journey_id = sj.id
        ORDER BY pt2.seq_order DESC LIMIT 1
    )';

    // El calendario de un viaje circula el día :day (con su bit de día de la semana :weekdayBit). También lo usa
    // tests/planner-check.php.
    public const RUNS_ON_DAY = '
        sc.id != \'PRUEBA\'
        AND ((sc.weekday_mask & :weekdayBit) != 0 OR EXISTS (
            SELECT 1 FROM service_calendar_exceptions sce_inc
            WHERE sce_inc.calendar_id = sc.id AND sce_inc.date = :day2 AND sce_inc.available = 1
        ))
        AND NOT EXISTS (
            SELECT 1 FROM service_calendar_exceptions sce
            WHERE sce.calendar_id = sc.id AND sce.date = :day AND sce.available = 0
        )';

    // Un paso en el que no se sube (pickup_type 1 del GTFS, tabla pickups) no es una salida de esa parada.
    private const BOARDING = '
        AND NOT EXISTS (
            SELECT 1 FROM pickups pk
            WHERE pk.service_journey_id = pt.service_journey_id AND pk.seq_order = pt.seq_order AND pk.pickup_type = 1
        )';
    // Las subidas a demanda: avisando antes al operador (pickup_type 2) o al conductor (3).
    private const ON_DEMAND_TYPES = [2, 3];

    private array $aTableExists = [];
    private bool|null $bOnDemand = null;

    public function __construct(private \PDO $Pdo)
    {
    }

    // La hora (segundos desde medianoche) de la próxima salida de hoy desde la parada, o null si no queda ninguna.
    public function nextDepartureSeconds(int|string $iStopId): int|null
    {
        $sToday = Calendar::todayMadrid()->format('Y-m-d');
        $Stmt = $this->Pdo->prepare('
            SELECT MIN(pt.departure_seconds)
            FROM passing_times pt
            JOIN service_journeys sj ON sj.id = pt.service_journey_id
            JOIN service_calendars sc ON sc.id = sj.calendar_id
            WHERE pt.stop_id = :stopId
              AND sc.id != \'PRUEBA\'
              AND pt.departure_seconds > :now' . $this->boardingCondition() . '
              AND (
                  (sc.weekday_mask & :weekdayBit) != 0
                  OR EXISTS (
                      SELECT 1 FROM service_calendar_exceptions sce_inc
                      WHERE sce_inc.calendar_id = sc.id AND sce_inc.date = :today2 AND sce_inc.available = 1
                  )
              )
              AND NOT EXISTS (
                  SELECT 1 FROM service_calendar_exceptions sce
                  WHERE sce.calendar_id = sc.id AND sce.date = :today AND sce.available = 0
              )
        ');
        $Stmt->execute([
            'stopId' => $iStopId,
            'now' => Calendar::nowSecondsSinceMidnight(),
            'weekdayBit' => Calendar::todayWeekdayBit(),
            'today' => $sToday,
            'today2' => $sToday,
        ]);
        $Next = $Stmt->fetchColumn();
        if ($Next === false || $Next === null) {
            return null;
        }
        return (int)$Next;
    }

    // Con $iDaysAhead = 1, las de mañana con su calendario, en las mismas horas que hoy (+24 h): 07:00 de mañana es 31:00.
    // Con -1, las de ayer que pasan de las 24:00 (el metro de la noche del viernes), en horas de hoy: 26:00 es 02:00.
    // Con $bWithDropOff, también los pasos donde solo se baja: no son salidas, pero su tren está en el feed.
    public function upcomingAtStop(int|string $iStopId, int $iLimit = 8, int $iWindowSeconds = 4 * 3600, int $iDaysAhead = 0, int|null $iPastSeconds = null, bool $bWithDropOff = false): array
    {
        $sBoarding = $this->boardingCondition();
        if ($bWithDropOff) {
            $sBoarding = '';
        }
        $iShift = $iDaysAhead * 86400;
        $iNow = Calendar::nowSecondsSinceMidnight() - $iShift;
        $Day = Calendar::todayMadrid()->modify(sprintf('%+d day', $iDaysAhead));
        $sToday = $Day->format('Y-m-d');

        $Stmt = $this->Pdo->prepare('
            SELECT sj.line_id, sj.trip_number, sj.id AS service_journey_id, sj.first_departure_seconds,
                   l.code AS line_code, l.name AS line_name, jp.id AS journey_pattern_id, jp.headsign,
                   pt.arrival_seconds, pt.departure_seconds, pt.seq_order AS stop_seq,
                   ' . self::LAST_STOP_NAME_SUBQUERY . ' AS last_stop_name
            FROM passing_times pt
            JOIN service_journeys sj ON sj.id = pt.service_journey_id
            JOIN service_calendars sc ON sc.id = sj.calendar_id
            JOIN lines l ON l.id = sj.line_id
            JOIN journey_patterns jp ON jp.id = sj.journey_pattern_id
            WHERE pt.stop_id = :stopId
              AND sc.id != \'PRUEBA\'
              AND EXISTS (
                  SELECT 1 FROM passing_times pt2
                  WHERE pt2.service_journey_id = pt.service_journey_id AND pt2.seq_order > pt.seq_order
              )
              AND pt.departure_seconds BETWEEN :windowStart AND :windowEnd' . $sBoarding . '
              AND (
                  (sc.weekday_mask & :weekdayBit) != 0
                  OR EXISTS (
                      SELECT 1 FROM service_calendar_exceptions sce_inc
                      WHERE sce_inc.calendar_id = sc.id AND sce_inc.date = :today2 AND sce_inc.available = 1
                  )
              )
              AND NOT EXISTS (
                  SELECT 1 FROM service_calendar_exceptions sce
                  WHERE sce.calendar_id = sc.id AND sce.date = :today AND sce.available = 0
              )
            ORDER BY pt.departure_seconds ASC
        ');
        $Stmt->execute([
            'stopId' => $iStopId,
            'weekdayBit' => Calendar::weekdayBitFor($Day),
            'today' => $sToday,
            'today2' => $sToday,
            'windowStart' => $iNow - ($iPastSeconds ?? self::PAST_GRACE_SECONDS),
            'windowEnd' => $iNow + $iWindowSeconds,
        ]);

        $aRows = $this->dedupeByTrip($Stmt->fetchAll(), $iLimit + 5, $iNow - self::COUNTED_PAST_SECONDS);
        $aRows = $this->withPickups($aRows, 'stop_seq');
        if ($iShift === 0) {
            return $aRows;
        }
        foreach ($aRows as &$aRow) {
            $aRow['arrival_seconds'] = (int)$aRow['arrival_seconds'] + $iShift;
            $aRow['departure_seconds'] = (int)$aRow['departure_seconds'] + $iShift;
        }
        unset($aRow);
        return $aRows;
    }

    public function directionsByPattern(int|string $iStopId, int|string $iReferenceStopId): array
    {
        $Stmt = $this->Pdo->prepare('
            SELECT jp.id AS pattern_id,
                   j.seq_order AS stop_seq,
                   (SELECT jr.seq_order FROM journey_pattern_stops jr
                    WHERE jr.journey_pattern_id = jp.id AND jr.stop_id = :ref LIMIT 1) AS ref_seq,
                   last_stop.name AS last_name,
                   last_stop.lon AS last_lon
            FROM journey_patterns jp
            JOIN journey_pattern_stops j ON j.journey_pattern_id = jp.id AND j.stop_id = :stop
            JOIN stops last_stop ON last_stop.id = (
                SELECT jl.stop_id FROM journey_pattern_stops jl
                WHERE jl.journey_pattern_id = jp.id ORDER BY jl.seq_order DESC LIMIT 1
            )
        ');
        $Stmt->execute(['ref' => $iReferenceStopId, 'stop' => $iStopId]);
        $aRows = $Stmt->fetchAll();
        if (empty($aRows)) {
            return [];
        }

        $LonStmt = $this->Pdo->prepare('SELECT lon FROM stops WHERE id = ?');
        $LonStmt->execute([$iStopId]);
        $dStopLon = (float)$LonStmt->fetchColumn();
        $LonStmt->execute([$iReferenceStopId]);
        $dReferenceLon = (float)$LonStmt->fetchColumn();

        $aDirections = [];
        foreach ($aRows as $aRow) {
            $bSameSideAsReference = ((float)$aRow['last_lon'] - $dStopLon) * ($dReferenceLon - $dStopLon) > 0;
            if ($aRow['ref_seq'] !== null && (int)$aRow['stop_seq'] !== (int)$aRow['ref_seq']) {
                $bToward = (int)$aRow['stop_seq'] < (int)$aRow['ref_seq'];
            } elseif ((string)$iStopId === (string)$iReferenceStopId) {
                $bToward = (float)$aRow['last_lon'] > $dStopLon;
            } else {
                $bToward = $bSameSideAsReference;
            }
            $sDirection = 'away_from_reference';
            if ($bToward) {
                $sDirection = 'toward_reference';
            }
            $aDirections[$aRow['pattern_id']] = [
                'direction' => $sDirection,
                'terminus' => $aRow['last_name'],
            ];
        }
        return $aDirections;
    }

    public function timetableForLine(int|string $iLineId, \DateTime $Date, int $iHourFromSeconds, int $iHourToSeconds, int|string|null $iStopId = null): array
    {
        $iWeekdayBit = Calendar::weekdayBitFor($Date);
        $sDateStr = $Date->format('Y-m-d');

        $sStopCondition = 'pt.seq_order = (SELECT MIN(first.seq_order) FROM passing_times first WHERE first.service_journey_id = pt.service_journey_id)';
        if ($iStopId !== null) {
            $sStopCondition = 'pt.stop_id IN (SELECT id FROM stops WHERE id = :stopId OR station_id = :stopIdAsStation)
                AND EXISTS (
                    SELECT 1 FROM passing_times pt2
                    WHERE pt2.service_journey_id = pt.service_journey_id AND pt2.seq_order > pt.seq_order
                )' . $this->boardingCondition();
        }

        $Stmt = $this->Pdo->prepare('
            SELECT sj.line_id, sj.trip_number, sj.first_departure_seconds, sj.id AS service_journey_id,
                   jp.headsign, jp.id AS journey_pattern_id, pt.departure_seconds,
                   ' . self::LAST_STOP_NAME_SUBQUERY . ' AS last_stop_name
            FROM passing_times pt
            JOIN service_journeys sj ON sj.id = pt.service_journey_id
            JOIN service_calendars sc ON sc.id = sj.calendar_id
            JOIN journey_patterns jp ON jp.id = sj.journey_pattern_id
            WHERE sj.line_id = :lineId
              AND ' . $sStopCondition . '
              AND sc.id != \'PRUEBA\'
              AND (
                  (sc.weekday_mask & :weekdayBit) != 0
                  OR EXISTS (
                      SELECT 1 FROM service_calendar_exceptions sce_inc
                      WHERE sce_inc.calendar_id = sc.id AND sce_inc.date = :dateStr2 AND sce_inc.available = 1
                  )
              )
              AND NOT EXISTS (
                  SELECT 1 FROM service_calendar_exceptions sce
                  WHERE sce.calendar_id = sc.id AND sce.date = :dateStr AND sce.available = 0
              )
              AND pt.departure_seconds BETWEEN :hourFrom AND :hourTo
            ORDER BY pt.departure_seconds ASC
        ');
        $aParams = [
            'lineId' => $iLineId,
            'weekdayBit' => $iWeekdayBit,
            'dateStr' => $sDateStr,
            'dateStr2' => $sDateStr,
            'hourFrom' => $iHourFromSeconds,
            'hourTo' => $iHourToSeconds,
        ];
        if ($iStopId !== null) {
            $aParams['stopId'] = $iStopId;
            $aParams['stopIdAsStation'] = $iStopId;
        }
        $Stmt->execute($aParams);

        return $this->dedupeByTrip($Stmt->fetchAll(), 2000);
    }

    public function findByLineAndTrip(int|string $iLineId, string $sTripNumber, int $iFirstDepartureSeconds): array|null
    {
        $aVariants = $this->variantsByLineAndTrip($iLineId, $sTripNumber, $iFirstDepartureSeconds);
        if (empty($aVariants)) {
            return null;
        }
        return $aVariants[0];
    }

    // Un mismo número de viaje y primera salida puede existir en varios calendarios (L-J y V) con horas distintas.
    // Salen primero los que circulan hoy (o el día $Day), los que puede seguir el directo; si no, la ficha podía quedarse
    // con la variante de otro día y decir «sin seguimiento» de un bus que sí iba en directo.
    public function variantsByLineAndTrip(int|string $iLineId, string $sTripNumber, int $iFirstDepartureSeconds, \DateTime|null $Day = null): array
    {
        $Day ??= Calendar::todayMadrid();
        $sToday = $Day->format('Y-m-d');
        $Stmt = $this->Pdo->prepare('
            SELECT sj.id, sj.line_id, sj.trip_number, sj.first_departure_seconds, sj.journey_pattern_id,
                   l.code AS line_code, l.name AS line_name, jp.headsign,
                   ' . self::LAST_STOP_NAME_SUBQUERY . ' AS last_stop_name,
                   CASE WHEN sc.id IS NOT NULL AND (
                       (sc.weekday_mask & :weekdayBit) != 0
                       OR EXISTS (
                           SELECT 1 FROM service_calendar_exceptions sce_inc
                           WHERE sce_inc.calendar_id = sc.id AND sce_inc.date = :today2 AND sce_inc.available = 1
                       )
                   ) AND NOT EXISTS (
                       SELECT 1 FROM service_calendar_exceptions sce
                       WHERE sce.calendar_id = sc.id AND sce.date = :today AND sce.available = 0
                   ) THEN 1 ELSE 0 END AS runs_today
            FROM service_journeys sj
            JOIN lines l ON l.id = sj.line_id
            JOIN journey_patterns jp ON jp.id = sj.journey_pattern_id
            LEFT JOIN service_calendars sc ON sc.id = sj.calendar_id
            WHERE sj.line_id = :lineId AND sj.trip_number = :tripNumber AND sj.first_departure_seconds = :firstDeparture
            ORDER BY runs_today DESC, sj.id ASC
        ');
        $Stmt->execute([
            'weekdayBit' => Calendar::weekdayBitFor($Day),
            'today' => $sToday,
            'today2' => $sToday,
            'lineId' => $iLineId,
            'tripNumber' => $sTripNumber,
            'firstDeparture' => $iFirstDepartureSeconds,
        ]);
        return $Stmt->fetchAll();
    }

    // Las variantes de ayer del viaje que pasan de las 24:00 y aún no han terminado: su última parada, en horas de ayer
    // (26:00), no queda más de $iGraceSeconds por detrás de ahora. De madrugada, la ficha del viaje es la de esas.
    public function lateVariants(int|string $iLineId, string $sTripNumber, int $iFirstDepartureSeconds, int $iGraceSeconds): array
    {
        $iNow = Calendar::nowSecondsSinceMidnight() + Calendar::DAY_SECONDS;
        $aLate = [];
        foreach ($this->variantsByLineAndTrip($iLineId, $sTripNumber, $iFirstDepartureSeconds, Calendar::yesterdayMadrid()) as $aVariant) {
            if ((int)$aVariant['runs_today'] === 1 && $this->lastArrivalSeconds((string)$aVariant['id']) >= $iNow - $iGraceSeconds) {
                $aLate[] = $aVariant;
            }
        }
        return $aLate;
    }

    // Cuántos viajes deberían ir en marcha ahora según el horario: los de hoy entre su salida y su llegada, y los de ayer
    // que pasan de las 24:00. Lo usa el diagnóstico del directo: sin nada en marcha, un feed vacío no es un fallo.
    public function runningCount(): int
    {
        $iNow = Calendar::nowSecondsSinceMidnight();
        return $this->runningOn(Calendar::todayMadrid(), $iNow) + $this->runningOn(Calendar::yesterdayMadrid(), $iNow + Calendar::DAY_SECONDS);
    }

    private function runningOn(\DateTime $Day, int $iNowSeconds): int
    {
        $sDay = $Day->format('Y-m-d');
        $Stmt = $this->Pdo->prepare('
            SELECT COUNT(*) FROM service_journeys sj
            JOIN service_calendars sc ON sc.id = sj.calendar_id
            WHERE ' . self::RUNS_ON_DAY . '
              AND sj.first_departure_seconds BETWEEN :from AND :now
              AND EXISTS (SELECT 1 FROM passing_times pt WHERE pt.service_journey_id = sj.id AND pt.arrival_seconds >= :now2)
        ');
        $Stmt->execute([
            'from' => $iNowSeconds - self::LONGEST_TRIP_SECONDS,
            'now' => $iNowSeconds,
            'now2' => $iNowSeconds,
            'weekdayBit' => Calendar::weekdayBitFor($Day),
            'day' => $sDay,
            'day2' => $sDay,
        ]);
        return (int)$Stmt->fetchColumn();
    }

    public function lastArrivalSeconds(string $sServiceJourneyId): int
    {
        $Stmt = $this->Pdo->prepare('SELECT MAX(arrival_seconds) FROM passing_times WHERE service_journey_id = ?');
        $Stmt->execute([$sServiceJourneyId]);
        return (int)$Stmt->fetchColumn();
    }

    public function arrivalSecondsAtOrder(string $sServiceJourneyId, int $iSeqOrder): int|null
    {
        $Stmt = $this->Pdo->prepare('
            SELECT arrival_seconds FROM passing_times
            WHERE service_journey_id = ? AND seq_order = ?
        ');
        $Stmt->execute([$sServiceJourneyId, $iSeqOrder]);
        $sValue = $Stmt->fetchColumn();
        if ($sValue === false) {
            return null;
        }
        return (int)$sValue;
    }

    // Con $DatedDay, el id que no está tal cual se busca sin la fecha de su versión del GTFS (datedTripRefs()).
    public function journeyIdsForTripRefs(array $aTripRefs, \DateTime|null $DatedDay = null): array
    {
        if (empty($aTripRefs) || !$this->hasTable('trip_aliases')) {
            return [];
        }
        $aResult = [];
        foreach (array_chunk(array_values(array_unique($aTripRefs)), 500) as $aChunk) {
            $Stmt = $this->Pdo->prepare('
                SELECT trip_id, service_journey_id FROM trip_aliases
                WHERE trip_id IN (' . implode(',', array_fill(0, \count($aChunk), '?')) . ')
            ');
            $Stmt->execute($aChunk);
            foreach ($Stmt->fetchAll() as $aRow) {
                $aResult[$aRow['trip_id']] = $aRow['service_journey_id'];
            }
        }
        if ($DatedDay !== null) {
            $aResult += $this->datedTripRefs(array_diff(array_unique($aTripRefs), array_keys($aResult)), $DatedDay);
        }
        return $aResult;
    }

    /*
     * Renfe larga distancia pone a cada id de viaje la fecha de la versión del GTFS que lo publicó (0053012026-11-21) y
     * su directo sigue a veces con la de otra versión que la de la base: sin la fecha, el tren es el viaje de la base
     * con el mismo principio que circula ese día; si circulan dos, ninguno.
     */
    private function datedTripRefs(array $aTripRefs, \DateTime $Day): array
    {
        $aResult = [];
        foreach ($aTripRefs as $sTripRef) {
            if (!preg_match(self::DATED_TRIP_ID, (string)$sTripRef, $aMatch)) {
                continue;
            }
            $Stmt = $this->Pdo->prepare("SELECT DISTINCT service_journey_id FROM trip_aliases WHERE trip_id GLOB ?");
            $Stmt->execute([$aMatch[1] . '[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9]']);
            $aRunning = $this->runningOf($Stmt->fetchAll(\PDO::FETCH_COLUMN), $Day);
            if (\count($aRunning) === 1) {
                $aResult[$sTripRef] = $aRunning[0];
            }
        }
        return $aResult;
    }

    // De unos viajes (ids), los que circulan ese día según su calendario. Una base sin calendarios no los filtra.
    public function runningOf(array $aJourneyIds, \DateTime $Day): array
    {
        if (!$this->hasTable('service_calendars')) {
            return array_map('strval', array_values($aJourneyIds));
        }
        $aRunning = [];
        $sDay = $Day->format('Y-m-d');
        foreach (array_chunk(array_values(array_unique(array_map('strval', $aJourneyIds))), 500) as $aChunk) {
            $aMarks = [];
            $aParams = ['weekdayBit' => Calendar::weekdayBitFor($Day), 'day' => $sDay, 'day2' => $sDay];
            foreach ($aChunk as $iIndex => $sJourneyId) {
                $aMarks[] = ':j' . $iIndex;
                $aParams['j' . $iIndex] = $sJourneyId;
            }
            $Stmt = $this->Pdo->prepare('SELECT sj.id FROM service_journeys sj JOIN service_calendars sc ON sc.id = sj.calendar_id
                WHERE sj.id IN (' . implode(',', $aMarks) . ') AND ' . self::RUNS_ON_DAY);
            $Stmt->execute($aParams);
            array_push($aRunning, ...array_map('strval', $Stmt->fetchAll(\PDO::FETCH_COLUMN)));
        }
        return $aRunning;
    }

    // Los viajes del mismo recorrido que otro que ese día llegan a su parada de orden $iSeqOrder entre dos horas:
    // [id => hora de llegada], sin el propio.
    public function samePatternAt(string $sJourneyId, int $iSeqOrder, int $iFrom, int $iTo, \DateTime $Day): array
    {
        $Stmt = $this->Pdo->prepare('
            SELECT sj.id, pt.arrival_seconds
            FROM service_journeys sj
            JOIN passing_times pt ON pt.service_journey_id = sj.id AND pt.seq_order = :seqOrder
            WHERE sj.journey_pattern_id = (SELECT journey_pattern_id FROM service_journeys WHERE id = :id)
                AND sj.id <> :own AND pt.arrival_seconds BETWEEN :from AND :to
        ');
        $Stmt->execute(['seqOrder' => $iSeqOrder, 'id' => $sJourneyId, 'own' => $sJourneyId, 'from' => $iFrom, 'to' => $iTo]);
        $aArrivals = array_map('intval', $Stmt->fetchAll(\PDO::FETCH_KEY_PAIR));
        return array_intersect_key($aArrivals, array_flip($this->runningOf(array_keys($aArrivals), $Day)));
    }

    // Los viajes de unas líneas que ese día van en marcha a $iNowSeconds (de su salida, menos $iBefore, a su llegada,
    // más $iAfter): [línea => [ids]]. Con ellos se casa un vehículo del directo que no trae su viaje, solo su línea.
    public function runningOfLines(array $aLineIds, \DateTime $Day, int $iNowSeconds, int $iBefore, int $iAfter): array
    {
        $aLineIds = array_values(array_unique(array_filter(array_map('strval', $aLineIds), fn($sId) => $sId !== '')));
        if (empty($aLineIds)) {
            return [];
        }
        $aParams = ['from' => $iNowSeconds - self::LONGEST_TRIP_SECONDS, 'start' => $iNowSeconds + $iBefore,
            'end' => $iNowSeconds - $iAfter];
        $aMarks = [];
        foreach ($aLineIds as $iIndex => $sLineId) {
            $aMarks[] = ':l' . $iIndex;
            $aParams['l' . $iIndex] = $sLineId;
        }
        $sCalendar = '';
        if ($this->hasTable('service_calendars')) {
            $sCalendar = 'AND sj.calendar_id IN (SELECT sc.id FROM service_calendars sc WHERE '
                . self::RUNS_ON_DAY . ')';
            $sDay = $Day->format('Y-m-d');
            $aParams += ['weekdayBit' => Calendar::weekdayBitFor($Day), 'day' => $sDay, 'day2' => $sDay];
        }
        $Stmt = $this->Pdo->prepare('SELECT sj.line_id, sj.id FROM service_journeys sj
            WHERE sj.line_id IN (' . implode(',', $aMarks) . ')
              AND sj.first_departure_seconds BETWEEN CAST(:from AS INTEGER) AND CAST(:start AS INTEGER)
              ' . $sCalendar . '
              AND (SELECT MAX(pt.arrival_seconds) FROM passing_times pt WHERE pt.service_journey_id = sj.id)
                  >= CAST(:end AS INTEGER)');
        $Stmt->execute($aParams);
        $aOut = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $aOut[(string)$aRow['line_id']][] = (string)$aRow['id'];
        }
        return $aOut;
    }

    // Nombres con los que el directo puede llamar a cada viaje (sus alias y su propio id).
    public function tripRefsForJourneys(array $aJourneyIds): array
    {
        $aResult = [];
        foreach ($aJourneyIds as $sJourneyId) {
            $aResult[(string)$sJourneyId] = [(string)$sJourneyId];
        }
        if (empty($aResult) || !$this->hasTable('trip_aliases')) {
            return $aResult;
        }
        foreach (array_chunk(array_keys($aResult), 500) as $aChunk) {
            $Stmt = $this->Pdo->prepare('
                SELECT trip_id, service_journey_id FROM trip_aliases
                WHERE service_journey_id IN (' . implode(',', array_fill(0, \count($aChunk), '?')) . ')
            ');
            $Stmt->execute(array_map('strval', $aChunk));
            foreach ($Stmt->fetchAll() as $aRow) {
                if (!in_array($aRow['trip_id'], $aResult[$aRow['service_journey_id']], true)) {
                    $aResult[$aRow['service_journey_id']][] = $aRow['trip_id'];
                }
            }
        }
        return $aResult;
    }

    public function shapePointsForJourney(string $sServiceJourneyId): array
    {
        if (!$this->hasTable('shapes')) {
            return [];
        }
        $Stmt = $this->Pdo->prepare('
            SELECT s.points FROM service_journeys sj
            JOIN shapes s ON s.id = sj.shape_id
            WHERE sj.id = ?
        ');
        $Stmt->execute([$sServiceJourneyId]);
        $sPoints = $Stmt->fetchColumn();
        if ($sPoints === false) {
            return [];
        }
        $aPoints = json_decode($sPoints, true);
        if (!\is_array($aPoints)) {
            return [];
        }
        return $aPoints;
    }

    public function stopsWithCoordinates(string $sServiceJourneyId): array
    {
        $sDistanceColumn = 'NULL AS dist_m';
        if ($this->hasTable('shapes')) {
            $sDistanceColumn = 'pt.dist_m';
        }
        $Stmt = $this->Pdo->prepare('
            SELECT pt.seq_order, pt.stop_id, pt.arrival_seconds, pt.departure_seconds, s.lat, s.lon, ' . $sDistanceColumn . '
            FROM passing_times pt
            JOIN stops s ON s.id = pt.stop_id
            WHERE pt.service_journey_id = ?
            ORDER BY pt.seq_order
        ');
        $Stmt->execute([$sServiceJourneyId]);
        return $Stmt->fetchAll();
    }

    // Bizkaibus publica los festivos añadiendo ese día sus calendarios de solo domingo, y entonces más de la mitad de lo
    // que circula va también los domingos (el 8-12, todo; el 25-12, el 59 %). Solo con lo primero, un viaje de domingo
    // que va además los laborables de Navidad los hacía festivos (en esos días, el 20 %; en un laborable, el 29 %).
    public function isHoliday(string $sDate): bool
    {
        if (!$this->hasTable('service_calendars') || !$this->hasTable('service_calendar_exceptions')) {
            return false;
        }
        $Stmt = $this->Pdo->prepare('
            SELECT 1
            FROM service_calendar_exceptions sce
            JOIN service_calendars sc ON sc.id = sce.calendar_id
            WHERE sce.date = ? AND sce.available = 1 AND sc.weekday_mask = ?
            LIMIT 1
        ');
        $Stmt->execute([$sDate, self::SUNDAY_ONLY_MASK]);
        if ($Stmt->fetchColumn() === false) {
            return false;
        }
        $Stmt = $this->Pdo->prepare('
            SELECT COUNT(*) AS trips, COALESCE(SUM((sc.weekday_mask & :sunday) != 0), 0) AS sunday_trips
            FROM service_journeys sj
            JOIN service_calendars sc ON sc.id = sj.calendar_id
            WHERE ' . self::RUNS_ON_DAY);
        $Stmt->execute(['sunday' => self::SUNDAY_ONLY_MASK, 'weekdayBit' => Calendar::weekdayBitFor(new \DateTime($sDate)), 'day' => $sDate, 'day2' => $sDate]);
        $aCount = $Stmt->fetch();
        return (int)$aCount['sunday_trips'] > self::HOLIDAY_SUNDAY_SHARE * (int)$aCount['trips'];
    }

    private function hasTable(string $sTable): bool
    {
        if (!isset($this->aTableExists[$sTable])) {
            $Stmt = $this->Pdo->prepare('SELECT 1 FROM sqlite_master WHERE type = \'table\' AND name = ?');
            $Stmt->execute([$sTable]);
            $this->aTableExists[$sTable] = $Stmt->fetchColumn() !== false;
        }
        return $this->aTableExists[$sTable];
    }

    public function stopSequencesForPatterns(array $aPatternIds): array
    {
        if (empty($aPatternIds)) {
            return [];
        }
        $sPlaceholders = implode(',', array_fill(0, \count($aPatternIds), '?'));
        $Stmt = $this->Pdo->prepare("SELECT journey_pattern_id, stop_id FROM journey_pattern_stops WHERE journey_pattern_id IN ($sPlaceholders) ORDER BY journey_pattern_id, seq_order");
        $Stmt->execute(array_values($aPatternIds));
        $aSequences = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $aSequences[$aRow['journey_pattern_id']][] = (string)$aRow['stop_id'];
        }
        return $aSequences;
    }

    // Los recorridos que pasan por la parada sin acabar en ella, uno por recorrido, con los datos de línea y destino que
    // lleva una salida del horario. Sirven para dar línea y destino a un tren que el horario no tiene.
    public function patternsAtStop(int|string $iStopId): array
    {
        $Stmt = $this->Pdo->prepare('
            SELECT jp.id AS journey_pattern_id, jp.headsign, jp.line_id, l.code AS line_code, l.name AS line_name,
                   (SELECT COUNT(*) FROM service_journeys sj WHERE sj.journey_pattern_id = jp.id) AS trips,
                   (SELECT s2.name FROM journey_pattern_stops jl
                    JOIN stops s2 ON s2.id = jl.stop_id
                    WHERE jl.journey_pattern_id = jp.id ORDER BY jl.seq_order DESC LIMIT 1) AS last_stop_name
            FROM journey_patterns jp
            JOIN lines l ON l.id = jp.line_id
            WHERE EXISTS (
                SELECT 1 FROM journey_pattern_stops j
                WHERE j.journey_pattern_id = jp.id AND j.stop_id = :stop
                  AND EXISTS (SELECT 1 FROM journey_pattern_stops later
                              WHERE later.journey_pattern_id = jp.id AND later.seq_order > j.seq_order)
            )
        ');
        $Stmt->execute(['stop' => $iStopId]);
        return $Stmt->fetchAll();
    }

    // Los nombres de las paradas: [id => nombre].
    public function stopNames(array $aStopIds): array
    {
        if (empty($aStopIds)) {
            return [];
        }
        $sPlaceholders = implode(',', array_fill(0, \count($aStopIds), '?'));
        $Stmt = $this->Pdo->prepare("SELECT id, name FROM stops WHERE id IN ($sPlaceholders)");
        $Stmt->execute(array_values($aStopIds));
        $aNames = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $aNames[(string)$aRow['id']] = $aRow['name'];
        }
        return $aNames;
    }

    // Lo que tarda un tren de una parada a la siguiente de su recorrido, en segundos, media de todos los viajes del
    // horario: ['paradaA|paradaB' => segundos]. Completa el recorrido de un tren sin horario (ExtraSheet).
    public function segmentSeconds(): array
    {
        $Stmt = $this->Pdo->query('
            SELECT a.stop_id AS from_stop, b.stop_id AS to_stop, AVG(b.arrival_seconds - a.arrival_seconds) AS seconds
            FROM passing_times a
            JOIN passing_times b ON b.service_journey_id = a.service_journey_id AND b.seq_order = a.seq_order + 1
            GROUP BY a.stop_id, b.stop_id
        ');
        $aSegments = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $aSegments[$aRow['from_stop'] . '|' . $aRow['to_stop']] = (int)round((float)$aRow['seconds']);
        }
        return $aSegments;
    }

    public function lineOfJourney(string $sServiceJourneyId): array|null
    {
        $Stmt = $this->Pdo->prepare('
            SELECT l.id, l.code
            FROM service_journeys sj
            JOIN journey_patterns jp ON jp.id = sj.journey_pattern_id
            JOIN lines l ON l.id = jp.line_id
            WHERE sj.id = ?
        ');
        $Stmt->execute([$sServiceJourneyId]);
        $aLine = $Stmt->fetch();
        if ($aLine === false) {
            return null;
        }
        return $aLine;
    }

    // [id de la parada => [lat, lon]]; vacío si la base no tiene coordenadas.
    public function stopCoordinates(array $aStopIds): array
    {
        $aIds = array_values(array_unique(array_map('strval', $aStopIds)));
        if (empty($aIds)) {
            return [];
        }
        try {
            $Stmt = $this->Pdo->prepare('SELECT id, lat, lon FROM stops WHERE id IN (' . implode(',', array_fill(0, \count($aIds), '?')) . ')');
            $Stmt->execute($aIds);
        } catch (\PDOException $Ex) {
            return [];
        }
        $aCoords = [];
        foreach ($Stmt->fetchAll() as $aRow) {
            $aCoords[(string)$aRow['id']] = [(float)$aRow['lat'], (float)$aRow['lon']];
        }
        return $aCoords;
    }

    public function stopsForJourney(string $sServiceJourneyId): array
    {
        $Stmt = $this->Pdo->prepare('
            SELECT pt.seq_order, s.id AS stop_id, s.name, pt.arrival_seconds, pt.departure_seconds, pt.service_journey_id
            FROM passing_times pt
            JOIN stops s ON s.id = pt.stop_id
            WHERE pt.service_journey_id = ?
            ORDER BY pt.seq_order
        ');
        $Stmt->execute([$sServiceJourneyId]);
        return $this->withPickups($Stmt->fetchAll(), 'seq_order');
    }

    // Las filas (de un viaje y su paso, en $sSeqKey) con 'pickup' en las que se sube a demanda: su pickup_type y su
    // regla de reserva. Sin nada a demanda en la red (o con una base de antes), tal cual.
    public function withPickups(array $aRows, string $sSeqKey): array
    {
        if (empty($aRows) || !$this->hasOnDemand()) {
            return $aRows;
        }
        $aIds = array_values(array_unique(array_map('strval', array_column($aRows, 'service_journey_id'))));
        $Stmt = $this->Pdo->prepare('
            SELECT pk.service_journey_id, pk.seq_order, pk.pickup_type, br.booking_type, br.prior_notice_last_day,
                   br.prior_notice_last_time, br.prior_notice_duration_min, br.phone_number, br.url, br.message
            FROM pickups pk
            LEFT JOIN booking_rules br ON br.id = pk.booking_rule_id
            WHERE pk.pickup_type IN (' . implode(',', self::ON_DEMAND_TYPES) . ')
              AND pk.service_journey_id IN (' . implode(',', array_fill(0, \count($aIds), '?')) . ')
        ');
        $Stmt->execute($aIds);
        $aPickups = [];
        foreach ($Stmt->fetchAll() as $aPickup) {
            $aPickups[$aPickup['service_journey_id'] . '|' . $aPickup['seq_order']] = $aPickup;
        }
        foreach ($aRows as &$aRow) {
            $aRow['pickup'] = $aPickups[($aRow['service_journey_id'] ?? '') . '|' . ($aRow[$sSeqKey] ?? '')] ?? null;
        }
        unset($aRow);
        return $aRows;
    }

    // ¿Hay en la base algún paso a demanda? Una base de antes no tiene la tabla.
    private function hasOnDemand(): bool
    {
        if ($this->bOnDemand === null) {
            $this->bOnDemand = $this->hasTable('pickups') && $this->Pdo->query('SELECT 1 FROM pickups
                WHERE pickup_type IN (' . implode(',', self::ON_DEMAND_TYPES) . ') LIMIT 1')->fetchColumn() !== false;
        }
        return $this->bOnDemand;
    }

    // La condición de que en un paso (pt) se sube, o nada con una base de antes, sin la tabla de las subidas.
    public function boardingCondition(): string
    {
        if (!$this->hasTable('pickups')) {
            return '';
        }
        return self::BOARDING;
    }

    private function dedupeByTrip(array $aRows, int $iLimit, int $iCountFromSeconds = PHP_INT_MIN): array
    {
        $aKept = [];
        $aResult = [];
        $iCounted = 0;
        foreach ($aRows as $aRow) {
            $sKey = $aRow['line_id'] . '|' . $aRow['trip_number'];
            $iDeparture = (int)$aRow['departure_seconds'];
            // Mismo viaje en dos calendarios: misma hora en la parada y misma salida de cabecera. Dos viajes distintos del mismo
            // número pueden pasar a la vez por la parada si uno lleva un horario más lento (A3514 por San Juan, Amorebieta).
            $iFirst = (int)($aRow['first_departure_seconds'] ?? 0);
            foreach ($aKept[$sKey] ?? [] as [$iKeptDeparture, $iKeptFirst]) {
                if (abs($iDeparture - $iKeptDeparture) <= self::DEDUPE_TOLERANCE_SECONDS && abs($iFirst - $iKeptFirst) <= self::DEDUPE_TOLERANCE_SECONDS) {
                    continue 2;
                }
            }
            $aKept[$sKey][] = [$iDeparture, $iFirst];
            $aResult[] = $aRow;
            if ($iDeparture >= $iCountFromSeconds) {
                $iCounted++;
            }
            if ($iCounted >= $iLimit) {
                break;
            }
        }
        return $aResult;
    }
}
