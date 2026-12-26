<?php

namespace Core;

use Models\ServiceJourney;
use Services\Calendar;
use Services\GtfsRealtimeClient;
use Services\ScheduleOnlyMatcher;
use Services\PlatformMatcher;
use Services\StopArrivalTrips;
use Services\TripDelayMatcher;
use Services\TripUpdatesMatcher;

// Elige el motor de llegadas de la red activa (clave «engine» de su ficha). Sin motor, sin directo o sin engine/ a
// mano (el algoritmo es un repositorio aparte), devuelve uno sin datos en vivo: el horario oficial pasa tal cual.
// Una red con horas previstas por viaje y posiciones (Renfe) puede tener también motor: apunta los pasos de sus trenes
// cada minuto y da sus horas a TripDelayMatcher (engineTimes).
class Live
{
    private static function engineClass(string $sName, string $sLive = 'vehicle-monitoring'): string|null
    {
        $sEngine = Config::current()['engine'] ?? null;
        if ($sEngine === null || !Config::hasLive($sLive)) {
            return null;
        }
        $sClass = 'Engine\\' . ucfirst($sEngine) . '\\' . $sName;
        if (!class_exists($sClass)) {
            return null;
        }
        return $sClass;
    }

    public static function vehicles(): array
    {
        $sClass = self::engineClass('Live');
        if ($sClass === null) {
            return [];
        }
        return $sClass::vehicles(Config::current());
    }

    // Si el directo trae algún vehículo con hora de hoy. De 23:58 a 05:00, el feed de Bizkaibus repite los buses de antes
    // de medianoche: trae vehículos, pero ninguno sirve (ni para el mapa ni para decir que a un viaje le falta bus).
    public static function isFresh(array $aVehicles): bool
    {
        foreach ($aVehicles as $aEntries) {
            foreach ($aEntries as $aEntry) {
                if (isset($aEntry['locationSeconds']) || isset($aEntry['recordedSeconds'])) {
                    return true;
                }
            }
        }
        return false;
    }

    // Apunta por dónde va cada vehículo del directo en todas las redes con motor (lo llama un cron cada minuto, una sola
    // vez para todas): [red => vehículos apuntados, o null si falló]. Al acabar se vuelve a la red de la llamada.
    public static function recordAll(): array
    {
        $sCurrent = Config::network();
        $aRecorded = [];
        try {
            foreach (Networks::all() as $sSlug => $aNetwork) {
                Config::set($sSlug);
                $sClass = self::engineClass('Live');
                // Con motor de horas por viaje, record() lee él mismo las posiciones.
                $bPositions = $sClass === null;
                $sClass ??= self::engineClass('Live', 'vehicle-positions');
                if ($sClass === null || !method_exists($sClass, 'record')) {
                    continue;
                }
                $aRecorded[$sSlug] = 0;
                // record() vuelve a pedir el feed, pero lo encuentra en la caché de esta lectura.
                if ($bPositions || !empty(self::vehicles())) {
                    $aRecorded[$sSlug] = $sClass::record(Config::current());
                }
            }
        } finally {
            Config::set($sCurrent);
        }
        return $aRecorded;
    }

    // Hora de paso por cada parada de los viajes de una línea en un día (los últimos 3 días). Null si no hay registro.
    public static function history(string $sDate, string $sLineId): array|null
    {
        $sClass = self::engineClass('Live');
        if ($sClass === null || !method_exists($sClass, 'history')) {
            return null;
        }
        return $sClass::history(Config::current(), $sDate, $sLineId);
    }

    // El motor de horas por viaje de la red (Renfe), o null si no tiene.
    private static function timesEngine(): string|null
    {
        $sClass = self::engineClass('Live', 'vehicle-positions');
        if ($sClass === null || !method_exists($sClass, 'times')) {
            return null;
        }
        return $sClass;
    }

    public static function hasEngineTimes(): bool
    {
        return self::timesEngine() !== null;
    }

    // Las horas del motor para los viajes del directo que solo traen un retraso: [id del viaje => [parada =>
    // segundos]], desde el último paso real de cada tren. Vacío sin motor de horas por viaje: siguen con el retraso.
    public static function engineTimes(array $aTrips, ServiceJourney $JourneyModel, \DateTime $Today): array
    {
        $sClass = self::timesEngine();
        if ($sClass === null || empty($aTrips)) {
            return [];
        }
        $sDate = $Today->format('Y-m-d');
        return $sClass::times($aTrips, $sDate, $JourneyModel->isHoliday($sDate));
    }

    // Horas previstas (GTFS-Realtime) de la red, o null si no tiene: por viaje o por paradas y hora; con ids de otro
    // horario y gtfs_rt.platform_matching (Metro), por andén y destino. Con solo posiciones, por el mismo camino: el
    // retraso de cada viaje sale del GPS de su vehículo y su horario (VehicleDelays).
    public static function tripMatcher(ServiceJourney $JourneyModel, int|null $iMidnight = null): object|null
    {
        if (!Config::hasFeedLive()) {
            return null;
        }
        $aConfig = Config::current();
        if (!Config::hasLive('trip-updates')) {
            $aVehicles = (new GtfsRealtimeClient($aConfig))->fetchVehiclePositions();
            return new TripDelayMatcher([], $JourneyModel, $iMidnight, $aVehicles);
        }
        $aTrips = (new GtfsRealtimeClient($aConfig))->fetchTripUpdates();
        if (($aConfig['gtfs_rt']['matching'] ?? 'stops') === 'trip') {
            $aVehicles = [];
            if (Config::hasLive('vehicle-positions')) {
                $aVehicles = (new GtfsRealtimeClient($aConfig))->fetchVehiclePositions();
            }
            $TripMatcher = new TripDelayMatcher($aTrips, $JourneyModel, $iMidnight, $aVehicles);
            $TripMatcher->noteGone((new GtfsRealtimeClient($aConfig))->goneTrips(), $JourneyModel);
            if ($TripMatcher->matchedJourneys() > 0 && self::tripIdsCover($aConfig, $TripMatcher->matchedJourneys(), count($aTrips))) {
                return $TripMatcher;
            }
            if (isset($aConfig['gtfs_rt']['platform_matching'])) {
                return self::platformMatcher($aConfig, $JourneyModel, $aTrips) ?? $TripMatcher;
            }
            // Sin match_tolerance_seconds en la ficha (Renfe) no se casa por paradas: sin viajes casados, el horario.
            if (empty($aTrips) || !isset($aConfig['gtfs_rt']['match_tolerance_seconds'])) {
                return $TripMatcher;
            }
        }
        return new TripUpdatesMatcher($aTrips, $JourneyModel, $aConfig['gtfs_rt']['match_tolerance_seconds'], $iMidnight);
    }

    // Con platform_matching.min_trip_share (Metro), los ids del feed valen solo si casa esa parte de sus viajes: un
    // horario nuevo puede compartir unos pocos por casualidad, y con ellos el resto saldría con el horario.
    public static function tripIdsCover(array $aConfig, int $iMatched, int $iFeedTrips): bool
    {
        $dMinShare = $aConfig['gtfs_rt']['platform_matching']['min_trip_share'] ?? null;
        if ($dMinShare === null) {
            return true;
        }
        return $iMatched >= $iFeedTrips * $dMinShare;
    }

    // Los trenes del GTFS-Realtime casados por andén o, si no trae ninguno, los del SIRI de llegadas (con
    // gtfs_rt.siri_fallback). Null si no hay trenes de ninguno.
    // Con la medianoche por reloj de pared, como las horas del horario (el día del cambio de hora no es la real).
    private static function platformMatcher(array $aConfig, ServiceJourney $JourneyModel, array $aTrips): PlatformMatcher|null
    {
        $sSource = PlatformMatcher::SOURCE_TRIP_UPDATES;
        if (empty($aTrips)) {
            $aTrips = self::siriTrains($aConfig, $JourneyModel);
            $sSource = PlatformMatcher::SOURCE_SIRI;
        }
        if (empty($aTrips)) {
            return null;
        }
        $iMidnight = Calendar::wallMidnight();
        $aSegments = (new StopArrivalTrips($aConfig, $JourneyModel))->segments();
        return new PlatformMatcher($aTrips, $sSource, $JourneyModel, $iMidnight, $aConfig['gtfs_rt']['platform_matching'], $aSegments);
    }

    // Los trenes del SIRI de llegadas de la red. Vacío si la ficha no lo pide o si el SIRI no responde.
    private static function siriTrains(array $aConfig, ServiceJourney $JourneyModel): array
    {
        try {
            return (new StopArrivalTrips($aConfig, $JourneyModel))->trains(time());
        } catch (\Throwable $Ex) {
            return [];
        }
    }

    // El emparejador de los autobuses para los viajes de hoy o, con $iDaysAgo = 1, para los de ayer que pasan de las
    // 24:00: ese trabaja con las horas de su horario (26:00 para las 02:00) y solo con sus buses.
    public static function matcher(ServiceJourney|null $JourneyModel, array|null $aVehicles = null, int $iDaysAgo = 0): object
    {
        $sClass = self::engineClass('Live');
        if ($sClass === null) {
            return new ScheduleOnlyMatcher();
        }
        return $sClass::matcher($aVehicles ?? self::vehicles(), $JourneyModel, $iDaysAgo);
    }
}
