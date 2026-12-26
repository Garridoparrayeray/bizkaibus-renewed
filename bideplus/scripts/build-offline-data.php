<?php

declare(strict_types=1);

/*
 * Horario oficial de cada red para usarlo sin conexión: offline-data/<red>.json y offline-data/index.json.
 * Con el motor (engine/), cada viaje lleva también su hora estimada en laborable y en fin de semana.
 *
 * Uso: php scripts/build-offline-data.php [--out=dir]
 */

ini_set('memory_limit', '1024M');
date_default_timezone_set('Europe/Madrid');

require_once __DIR__ . '/../api/autoload.php';

use Core\DisplayName;
use Core\Networks;
use Services\OnDemand;

const OFFLINE_FORMAT = 2;
// Como el motor sin datos del bus: la salida real de cabecera va un minuto después de la publicada.
const ESTIMATE_ORIGIN_OFFSET_SECONDS = 60;
// Por debajo de este reparto de tiempo aprendido hasta la parada, no basta para decir que un bus ya pasó.
const ESTIMATE_TRUSTED_SHARE = 0.8;
const ESTIMATE_DAYS = ['laborable' => '2026-11-04', 'fin_semana' => '2026-11-07'];
const ESTIMATE_DAY_BITS = ['laborable' => 0b0011111, 'fin_semana' => 0b1100000];
// [máscara de días de la semana, días que se añaden, días que se quitan]
const CALENDAR_WEEKDAYS = 0;
const CALENDAR_ADDED_DAYS = 1;
const CALENDAR_REMOVED_DAYS = 2;
// Cómo se sube en cada paso («boardings»): 0, con normalidad; 1, no se sube; de 2 en adelante, a demanda con la regla
// «onDemand» de esa posición menos 2.
const BOARDING_NONE = 1;
const BOARDING_FIRST_RULE = 2;

$sOut = __DIR__ . '/../offline-data';
foreach ($argv as $sArg) {
    if (str_starts_with($sArg, '--out=')) {
        $sOut = substr($sArg, 6);
    }
}
if (!is_dir($sOut)) {
    mkdir($sOut, 0775, true);
}

$aIndex = [];
foreach (Networks::all() as $sSlug => $aNetwork) {
    if (!is_file($aNetwork['db_path'])) {
        fwrite(STDERR, "  $sSlug: sin base de datos, se omite\n");
        continue;
    }
    $aData = offlineDisplayNames(buildOfflineNetwork($sSlug, $aNetwork), $aNetwork);
    $sJson = json_encode($aData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    file_put_contents("$sOut/$sSlug.json", $sJson);
    // lines: cuántas líneas tiene (Ajustes › Redes locales lo enseña en cada red).
    $aIndex[] = ['slug' => $sSlug, 'bytes' => \strlen($sJson), 'generated' => $aData['generated'], 'lines' => \count($aData['lines'])];
    printf("  %s: %d viajes, %d recorridos, %d horas estimadas, %.0f KB\n", $sSlug, \count($aData['trips']), \count($aData['patterns']), \count($aData['estimates']), \strlen($sJson) / 1024);
}
file_put_contents("$sOut/index.json", json_encode(['format' => OFFLINE_FORMAT, 'networks' => $aIndex], JSON_UNESCAPED_SLASHES));

function buildOfflineNetwork(string $sSlug, array $aNetwork): array
{
    $Pdo = new PDO('sqlite:' . $aNetwork['db_path']);
    $Pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    [$aLines, $aLineIndex] = offlineLines($Pdo);
    [$aCalendars, $aCalendarIndex] = offlineCalendars($Pdo);
    $aJourneys = offlineJourneys($Pdo, $aLineIndex, $aCalendarIndex);
    $Estimator = offlineEstimator($aNetwork);

    $Patterns = new IndexedList();
    $Timings = new IndexedList();
    $Dwells = new IndexedList();
    $Boardings = new IndexedList();
    [$aPickups, $aRules] = offlinePickups($Pdo);
    $Estimates = new IndexedList();
    $aTrips = [];
    $aStopsUsed = [];
    foreach (journeyStopTimes($Pdo) as [$sJourneyId, $aStops, $aTimes, $aMeters, $iFirstDeparture, $aDepartures, $aOrders]) {
        if (!isset($aJourneys[$sJourneyId]) || \count($aStops) < 2) {
            continue;
        }
        $aJourney = $aJourneys[$sJourneyId];
        $iFirst = $aTimes[0];
        $sPatternKey = $aJourney['line_id'] . '|' . $aJourney['headsign'] . '|' . implode(',', $aStops);
        if (!$Patterns->has($sPatternKey)) {
            foreach ($aStops as $sStopId) {
                $aStopsUsed[$sStopId] = true;
            }
        }
        $iPattern = $Patterns->add($sPatternKey, [$aLineIndex[$aJourney['line_id']], (string)$aJourney['headsign'], $aStops]);
        $aOffsets = array_map(fn($iTime) => $iTime - $iFirst, $aTimes);
        $aDwell = array_map(fn($iDeparture, $iTime) => $iDeparture - $iTime, $aDepartures, $aTimes);
        $aBoarding = array_map(fn($iOrder) => $aPickups[$sJourneyId][$iOrder] ?? 0, $aOrders);
        $sTimingKey = implode(',', $aOffsets) . '|' . implode(',', $aDwell) . '|' . implode(',', $aBoarding);
        $iTiming = $Timings->add($sTimingKey, $aOffsets);
        $Dwells->add($sTimingKey, $aDwell);
        $Boardings->add($sTimingKey, $aBoarding);
        $iCalendar = $aCalendarIndex[$aJourney['calendar_id']];
        $aTrip = [$iPattern, $iTiming, $iFirst, $iCalendar, (string)$aJourney['trip_number'], (int)$aJourney['first_departure_seconds']];
        if ($Estimator !== null) {
            $iDeparture = $iFirstDeparture ?? $iFirst;
            array_push($aTrip, ...estimateSlots($Estimator, $Estimates, $aCalendars[$iCalendar], (string)$aJourney['line_id'], $aStops, $aOffsets, $aMeters, $iFirst, $iDeparture));
        }
        $aTrips[] = $aTrip;
    }
    [$aStopsOut, $aAllStops] = offlineStops($Pdo, array_keys($aStopsUsed));
    [$sReference, $aLon] = directionLongitudes($aNetwork, $aStopsOut, $aAllStops);

    return [
        'format' => OFFLINE_FORMAT,
        'network' => $sSlug,
        'generated' => date('Y-m-d'),
        'headsignFromLastStop' => (bool)($aNetwork['features']['headsign_from_last_stop'] ?? false),
        // Sin andenes en la red, las paradas de una estación (SNCF: una por tipo de tren) dan sus salidas juntas.
        'stationPlatforms' => (bool)($aNetwork['features']['platforms'] ?? false),
        'directionReference' => $sReference,
        'lon' => (object)$aLon,
        'stops' => $aStopsOut,
        'areas' => (object)offlineAreas($aStopsOut, $aAllStops),
        'unlisted' => unlistedStops($aNetwork, $aStopsOut),
        'lines' => $aLines,
        'hiddenLineCodes' => $aNetwork['hidden_line_codes'] ?? [],
        'calendars' => $aCalendars,
        'patterns' => $Patterns->values(),
        'timings' => $Timings->values(),
        // Lo que espera en cada parada (salida menos llegada), 0 si nunca espera: la hora de salida del horario.
        'dwells' => array_map('listOrZero', $Dwells->values()),
        // Dónde no se sube o se sube a demanda (la tabla pickups), 0 si en todas las paradas se sube con normalidad.
        'boardings' => array_map('listOrZero', $Boardings->values()),
        'onDemand' => $aRules,
        'trips' => $aTrips,
        'estimates' => array_column($Estimates->values(), 0),
        'estimateTrusted' => array_column($Estimates->values(), 1),
    ];
}

// Los nombres como los da la API (Core\DisplayName): paradas, zonas, líneas y destinos de los recorridos.
function offlineDisplayNames(array $aData, array $aNetwork): array
{
    if (DisplayName::keep($aNetwork) === null) {
        return $aData;
    }
    foreach ($aData['stops'] as $sStopId => $aStop) {
        $aData['stops'][$sStopId][0] = DisplayName::of($aStop[0], $aNetwork);
    }
    $aData['areas'] = (object)array_map(fn($sArea) => DisplayName::of($sArea, $aNetwork), (array)$aData['areas']);
    foreach ($aData['lines'] as $iLine => $aLine) {
        $aData['lines'][$iLine][2] = DisplayName::of($aLine[2], $aNetwork);
    }
    foreach ($aData['patterns'] as $iPattern => $aPattern) {
        $aData['patterns'][$iPattern][1] = DisplayName::of($aPattern[1], $aNetwork);
    }
    return $aData;
}

function listOrZero(array $aValues): array|int
{
    if (max(array_map('abs', $aValues)) === 0) {
        return 0;
    }
    return $aValues;
}

// [viaje => [orden => cómo se sube (BOARDING_*)], las reglas a demanda distintas, como las da la API]. Sin la tabla
// (una base de antes), nada.
function offlinePickups(PDO $Pdo): array
{
    $aPickups = [];
    $aRules = [];
    if (!$Pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'pickups'")->fetchColumn()) {
        return [$aPickups, $aRules];
    }
    $Statement = $Pdo->query('
        SELECT pk.service_journey_id, pk.seq_order, pk.pickup_type, br.booking_type, br.prior_notice_last_day,
               br.prior_notice_last_time, br.prior_notice_duration_min, br.phone_number, br.url, br.message
        FROM pickups pk
        LEFT JOIN booking_rules br ON br.id = pk.booking_rule_id
    ', PDO::FETCH_ASSOC);
    foreach ($Statement as $aRow) {
        $iCode = BOARDING_NONE;
        if ((int)$aRow['pickup_type'] !== 1) {
            $aRule = OnDemand::forOutput($aRow);
            $iRule = array_search($aRule, $aRules, true);
            if ($iRule === false) {
                $iRule = \count($aRules);
                $aRules[] = $aRule;
            }
            $iCode = BOARDING_FIRST_RULE + $iRule;
        }
        $aPickups[$aRow['service_journey_id']][(int)$aRow['seq_order']] = $iCode;
    }
    return [$aPickups, $aRules];
}

// Cada valor distinto se guarda una vez y los viajes lo nombran por su posición.

final class IndexedList
{
    private array $aIndex = [];
    private array $aValues = [];

    public function has(string $sKey): bool
    {
        return isset($this->aIndex[$sKey]);
    }

    public function add(string $sKey, array $aValue): int
    {
        if (!isset($this->aIndex[$sKey])) {
            $this->aIndex[$sKey] = \count($this->aValues);
            $this->aValues[] = $aValue;
        }
        return $this->aIndex[$sKey];
    }

    public function values(): array
    {
        return $this->aValues;
    }
}

function offlineLines(PDO $Pdo): array
{
    $aLines = [];
    $aIndex = [];
    foreach ($Pdo->query('SELECT id, code, name FROM lines ORDER BY code') as $aRow) {
        $aIndex[$aRow['id']] = \count($aLines);
        $aLines[] = [(string)$aRow['id'], $aRow['code'], $aRow['name']];
    }
    return [$aLines, $aIndex];
}

function offlineCalendars(PDO $Pdo): array
{
    $aCalendars = [];
    $aIndex = [];
    foreach ($Pdo->query("SELECT id, weekday_mask FROM service_calendars WHERE id != 'PRUEBA' ORDER BY id") as $aRow) {
        $aIndex[$aRow['id']] = \count($aCalendars);
        $aCalendars[] = [(int)$aRow['weekday_mask'], [], []];
    }
    foreach ($Pdo->query('SELECT calendar_id, date, available FROM service_calendar_exceptions ORDER BY date') as $aRow) {
        if (!isset($aIndex[$aRow['calendar_id']])) {
            continue;
        }
        $iSlot = CALENDAR_REMOVED_DAYS;
        if ((int)$aRow['available'] === 1) {
            $iSlot = CALENDAR_ADDED_DAYS;
        }
        $aCalendars[$aIndex[$aRow['calendar_id']]][$iSlot][] = $aRow['date'];
    }
    return [$aCalendars, $aIndex];
}

function offlineJourneys(PDO $Pdo, array $aLineIndex, array $aCalendarIndex): array
{
    $aJourneys = [];
    $Statement = $Pdo->query('
        SELECT sj.id, sj.line_id, sj.trip_number, sj.calendar_id, sj.first_departure_seconds, jp.headsign
        FROM service_journeys sj
        JOIN journey_patterns jp ON jp.id = sj.journey_pattern_id
    ');
    foreach ($Statement as $aRow) {
        if (isset($aCalendarIndex[$aRow['calendar_id']], $aLineIndex[$aRow['line_id']])) {
            $aJourneys[$aRow['id']] = $aRow;
        }
    }
    return $aJourneys;
}

// [id, paradas, horas de llegada, metros desde la cabecera, salida de la cabecera, horas de salida, orden de cada paso]
function journeyStopTimes(PDO $Pdo): Generator
{
    $sMeters = 'NULL';
    foreach ($Pdo->query('PRAGMA table_info(passing_times)') as $aColumn) {
        if ($aColumn['name'] === 'dist_m') {
            $sMeters = 'dist_m';
        }
    }
    $sCurrent = null;
    $aStops = [];
    $aTimes = [];
    $aMeters = [];
    $iFirstDeparture = null;
    $aDepartures = [];
    $aOrders = [];
    $Statement = $Pdo->query("SELECT service_journey_id, seq_order, stop_id, arrival_seconds, departure_seconds, $sMeters AS dist_m FROM passing_times ORDER BY service_journey_id, seq_order");
    foreach ($Statement as $aRow) {
        if ($aRow['service_journey_id'] !== $sCurrent) {
            if ($sCurrent !== null) {
                yield [$sCurrent, $aStops, $aTimes, $aMeters, $iFirstDeparture, $aDepartures, $aOrders];
            }
            $sCurrent = $aRow['service_journey_id'];
            $aStops = [];
            $aTimes = [];
            $aMeters = [];
            $iFirstDeparture = null;
            $aDepartures = [];
            $aOrders = [];
        }
        $iTime = $aRow['arrival_seconds'] ?? $aRow['departure_seconds'];
        if ($iTime === null) {
            continue;
        }
        if ($aStops === [] && $aRow['departure_seconds'] !== null) {
            $iFirstDeparture = (int)$aRow['departure_seconds'];
        }
        $aStops[] = (string)$aRow['stop_id'];
        $aTimes[] = (int)$iTime;
        $aDepartures[] = (int)($aRow['departure_seconds'] ?? $iTime);
        $aMeters[] = $aRow['dist_m'];
        $aOrders[] = (int)$aRow['seq_order'];
    }
    if ($sCurrent !== null) {
        yield [$sCurrent, $aStops, $aTimes, $aMeters, $iFirstDeparture, $aDepartures, $aOrders];
    }
}

// Posiciones 6 y 7: índice en «estimates» en laborable y en fin de semana (-1 si no circula).
function estimateSlots(Closure $Estimator, IndexedList $Estimates, array $aCalendar, string $sLineId, array $aStops, array $aOffsets, array $aMeters, int $iFirst, int $iDeparture): array
{
    $aSlots = [];
    $bHasAddedDays = !empty($aCalendar[CALENDAR_ADDED_DAYS]);
    foreach (ESTIMATE_DAY_BITS as $sDayType => $iDayBits) {
        $iSlot = -1;
        if (($aCalendar[CALENDAR_WEEKDAYS] & $iDayBits) !== 0 || $bHasAddedDays) {
            [$aEstimate, $sTrusted] = $Estimator($sLineId, $aStops, $aOffsets, $aMeters, $iFirst, $iDeparture, ESTIMATE_DAYS[$sDayType]);
            $iSlot = $Estimates->add(implode(',', $aEstimate) . '|' . $sTrusted, [$aEstimate, $sTrusted]);
        }
        $aSlots[] = $iSlot;
    }
    return $aSlots;
}

// Las estaciones con andenes (Metro, Euskotren) se abren por la estación.
function offlineStops(PDO $Pdo, array $aUsed): array
{
    $aAll = [];
    foreach ($Pdo->query('SELECT id, name, area, station_id, platform_label, lon FROM stops') as $aRow) {
        $aAll[(string)$aRow['id']] = $aRow;
    }
    $aStops = [];
    foreach ($aUsed as $sStopId) {
        if (!isset($aAll[$sStopId])) {
            continue;
        }
        $aStop = $aAll[$sStopId];
        $aStops[$sStopId] = [$aStop['name']];
        if ($aStop['station_id'] !== null && $aStop['station_id'] !== '') {
            $sStationId = (string)$aStop['station_id'];
            $aStops[$sStopId][] = $sStationId;
            $aStops[$sStopId][] = (string)($aStop['platform_label'] ?? '');
            if (isset($aAll[$sStationId]) && !isset($aStops[$sStationId])) {
                $aStops[$sStationId] = [$aAll[$sStationId]['name']];
            }
        }
    }
    return [$aStops, $aAll];
}

// Las paradas que solo son destino de un tren (las que no están en gtfs.keep_stops): no se buscan.
function unlistedStops(array $aNetwork, array $aStops): array
{
    $aListed = \Core\Networks::listedStops($aNetwork);
    if ($aListed === null) {
        return [];
    }
    return array_values(array_map('strval', array_diff(array_keys($aStops), array_keys($aListed))));
}

// El pueblo de cada parada que se puede buscar (las que no son andén de una estación), para el buscador sin conexión.
function offlineAreas(array $aStops, array $aAll): array
{
    $aAreas = [];
    foreach ($aStops as $sStopId => $aStop) {
        $sArea = (string)($aAll[$sStopId]['area'] ?? '');
        if (\count($aStop) === 1 && $sArea !== '') {
            $aAreas[$sStopId] = $sArea;
        }
    }
    return $aAreas;
}

// Como ServiceJourney::directionsByPattern.
function directionLongitudes(array $aNetwork, array $aStops, array $aAll): array
{
    if (!isset($aNetwork['direction_reference_stop_id'])) {
        return [null, []];
    }
    $sReference = (string)$aNetwork['direction_reference_stop_id'];
    $aLon = [];
    foreach (array_keys($aStops) as $sStopId) {
        $aLon[$sStopId] = round((float)$aAll[$sStopId]['lon'], 6);
    }
    if (isset($aAll[$sReference])) {
        $aLon[$sReference] = round((float)$aAll[$sReference]['lon'], 6);
    }
    return [$sReference, $aLon];
}

// La hora estimada sin datos del bus, como el motor: salida + 1 min + tramos aprendidos + corrección del viaje.
// Null si la red no usa el motor o no está a mano.
function offlineEstimator(array $aNetwork): \Closure|null
{
    $sEngine = $aNetwork['engine'] ?? null;
    if ($sEngine === null) {
        return null;
    }
    $sSegmentsClass = 'Engine\\' . ucfirst($sEngine) . '\\SegmentTimes';
    $sPaceClass = 'Engine\\' . ucfirst($sEngine) . '\\PaceFactors';
    if (!class_exists($sSegmentsClass) || !class_exists($sPaceClass)) {
        if (!is_dir(__DIR__ . '/../engine')) {
            fwrite(STDERR, "  {$aNetwork['network']}: sin el motor (engine/), solo horario oficial\n");
        }
        return null;
    }
    $Segments = $sSegmentsClass::fromFile();
    if ($Segments->isEmpty()) {
        return null;
    }
    $Pace = $sPaceClass::fromFile();
    $sTripsClass = 'Engine\\' . ucfirst($sEngine) . '\\TripOffsets';
    $Trips = null;
    if (class_exists($sTripsClass)) {
        $Trips = $sTripsClass::fromFile();
    }
    // $iFirst es la llegada a la cabecera (de ella cuentan las horas del fichero) y $iDeparture su salida (de ella
    // cuenta el motor).
    return function (string $sLineId, array $aStops, array $aOffsets, array $aMeters, int $iFirst, int $iDeparture, string $sDate) use ($Segments, $Pace, $sPaceClass, $Trips, $sTripsClass): array {
        // Lo que tarda cada tramo en cada franja, con lo aprendido o, si no hay, la proporción por largo o el ritmo.
        $aSegmentCache = [];
        $SegmentSeconds = function (int $i, string $sBand, float $dFactor) use ($Segments, $aStops, $aOffsets, $aMeters, &$aSegmentCache): array {
            $sKey = $i . '|' . $sBand . '|' . $dFactor;
            if (!isset($aSegmentCache[$sKey])) {
                $iScheduled = $aOffsets[$i + 1] - $aOffsets[$i];
                $dSeconds = $Segments->seconds($aStops[$i], $aStops[$i + 1], $sBand);
                $bLearned = $dSeconds !== null;
                if (!$bLearned) {
                    $dMeters = null;
                    if ($aMeters[$i] !== null && $aMeters[$i + 1] !== null) {
                        $dMeters = (float)$aMeters[$i + 1] - (float)$aMeters[$i];
                    }
                    $dSeconds = $Segments->fallbackSeconds((float)$iScheduled, $dMeters, $sBand) ?? $dFactor * $iScheduled;
                }
                $aSegmentCache[$sKey] = [$dSeconds, $bLearned, $iScheduled];
            }
            return $aSegmentCache[$sKey];
        };
        // Como el motor: la franja y el ritmo de cada parada son los del punto medio entre la salida y esa parada.
        $aEstimate = [0];
        $sTrusted = '0';
        $iCount = \count($aStops);
        $sTripKey = '';
        if ($Trips !== null) {
            $sTripKey = $sTripsClass::key($sLineId, $aStops[0], $aStops[$iCount - 1], $iDeparture, $iCount);
        }
        for ($iTarget = 1; $iTarget < $iCount; $iTarget++) {
            $iMid = intdiv($iDeparture + $iFirst + $aOffsets[$iTarget], 2);
            $sBand = $sPaceClass::bandFor($sDate, $iMid);
            $dFactor = $Pace->factor($sLineId, $sDate, $iMid);
            $dCumulative = (float)($iDeparture - $iFirst + ESTIMATE_ORIGIN_OFFSET_SECONDS);
            $iScheduledTotal = 0;
            $iLearnedTotal = 0;
            for ($i = 0; $i < $iTarget; $i++) {
                [$dSeconds, $bLearned, $iScheduled] = $SegmentSeconds($i, $sBand, $dFactor);
                $dCumulative += $dSeconds;
                $iScheduledTotal += $iScheduled;
                if ($bLearned) {
                    $iLearnedTotal += $iScheduled;
                }
            }
            $sTrusted .= (string)(int)($iScheduledTotal > 0 && $iLearnedTotal / $iScheduledTotal >= ESTIMATE_TRUSTED_SHARE);
            $iEstimate = (int)round($dCumulative);
            if ($Trips !== null) {
                $iEstimate += (int)round($Trips->seconds($sTripKey, $sLineId, $sDate, $iDeparture, $iTarget, $iCount));
            }
            $aEstimate[] = $iEstimate;
        }
        return [$aEstimate, $sTrusted];
    };
}
