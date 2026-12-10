<?php

namespace Services;

use Models\ServiceJourney;

// Directo por viaje (GTFS-Realtime): cada vehículo trae su viaje del horario y su hora en las paradas que le quedan o
// un retraso; sin horas (o en una red con solo posiciones), el de su GPS sobre su horario (VehicleDelays).
// Se empareja por el viaje, los que ya pasaron por la parada no salen y los cancelados se marcan.
class TripDelayMatcher
{
    use DepartedRows;

    private const ON_TIME_SECONDS = 60;
    private const DUE_SECONDS = 60;
    private const STALE_PREDICTION_SECONDS = 60;
    private const OFF_OPERATOR_SECONDS = 120;
    private const MAX_STALE_PREDICTION_SECONDS = 3600;
    private const EARLY_MORNING_SECONDS = 4 * 3600;

    // id del viaje => ['delay', 'times' => [parada => segundos], 'nextStopId', 'canceled', 'shift']. 'times' va en las
    // horas del horario del viaje; 'shift' se suma a las de hoy para llegar a ellas (24 h de madrugada en un viaje de
    // ayer que pasa de las 24:00, 0 el resto del día).
    private array $aByJourney = [];
    // Los viajes del feed con un retraso que no se cree (implausible): salen sin dato, no a su hora.
    private array $aNoData = [];
    // Los viajes con las horas del motor (Renfe) y no del feed: la comprobación de offOperator no los cuenta.
    private array $aEngineTimed = [];
    private int $iMidnight;
    private int $iZone = 0;
    private int $iShifted = 0;
    private bool $bRail;
    private int $iMatched = 0;
    private bool $bCopiesSchedule = false;
    private bool $bContradictsVehicles = false;
    private JourneyStops $Stops;
    private FeedTrust $Trust;

    public function __construct(array $aTrips, ServiceJourney $JourneyModel, int|null $iMidnight = null, array $aVehicles = [])
    {
        // La medianoche «de pared» (Calendar::wallMidnight), la de las horas del horario: el día del cambio de hora la
        // real va una hora desfasada y los trenes salían como pasados o con 60 min de retraso.
        $this->iMidnight = $iMidnight ?? Calendar::wallMidnight();
        $this->bRail = \in_array(\Core\Config::current()['kind'] ?? 'bus', ['train', 'metro'], true);
        $this->Stops = new JourneyStops($JourneyModel);
        $this->Trust = new FeedTrust($this->Stops, $this->nowSeconds());
        $Today = (new \DateTime('@' . ($this->iMidnight + 12 * 3600)))->setTimezone(new \DateTimeZone('Europe/Madrid'));
        // gtfs_rt.dated_trip_ids (Renfe larga distancia): el id lleva la fecha de su versión del GTFS (ServiceJourney).
        $DatedDay = null;
        if (!empty(\Core\Config::current()['gtfs_rt']['dated_trip_ids'])) {
            $DatedDay = $Today;
        }
        $aJourneyIds = $this->runningJourneys($JourneyModel, $JourneyModel->journeyIdsForTripRefs(array_column($aTrips, 'tripId'), $DatedDay));
        $aVehicleJourneys = $JourneyModel->journeyIdsForTripRefs(array_column($aVehicles, 'tripId'), $DatedDay);
        $Vehicles = new VehicleDelays($aVehicles, $aVehicleJourneys, $this->Stops, $JourneyModel, $this->nowSeconds(),
            $Today);
        $this->iZone = (new \DateTime('now', new \DateTimeZone('Europe/Madrid')))->getOffset();
        foreach ($aTrips as $aTrip) {
            $sJourneyId = $aJourneyIds[$aTrip['tripId']] ?? null;
            if ($sJourneyId === null || !$this->ofToday($aTrip) || $Vehicles->overrides((string)$sJourneyId)) {
                continue;
            }
            $aLive = $this->liveFromTrip($aTrip, (string)$sJourneyId);
            if ($this->finished($aLive)) {
                continue;
            }
            if ($this->implausible((string)$sJourneyId, $aLive)) {
                $this->aNoData[(string)$sJourneyId] = true;
                continue;
            }
            $this->aByJourney[(string)$sJourneyId] = $aLive;
        }
        $this->iMatched = \count($this->aByJourney);
        $this->bCopiesSchedule = $this->Trust->copiesSchedule($this->aByJourney);
        $this->bContradictsVehicles = $this->Trust->contradictsVehicles($this->aByJourney, $aVehicles, $aVehicleJourneys);
        if ($this->bCopiesSchedule || $this->bContradictsVehicles) {
            $this->aByJourney = array_filter($this->aByJourney, fn(array $aLive) => $aLive['canceled']);
        }
        $this->withEngineTimes($aTrips, $aJourneyIds, $JourneyModel, $Today);
        $this->aByJourney += $Vehicles->entries();
        // Donde manda el GPS (solo posiciones o prefer_vehicles), uno fuera del tope no deja el viaje «a su hora».
        foreach ($Vehicles->rejected() as $sRejected) {
            $this->aNoData[(string)$sRejected] = true;
        }
    }

    // Con motor de horas por viaje (Renfe), los viajes que solo traen un retraso llevan las horas del motor desde el
    // último paso real de su tren; los que aún no tienen ninguno siguen con el retraso, y los de ayer que pasan de las
    // 24:00 también (sus pasos se apuntan en el día en que ocurren, no en el de su horario).
    private function withEngineTimes(array $aTrips, array $aJourneyIds, ServiceJourney $JourneyModel, \DateTime $Today): void
    {
        if (!\Core\Live::hasEngineTimes()) {
            return;
        }
        $aAsk = [];
        foreach ($aTrips as $aTrip) {
            $sJourneyId = (string)($aJourneyIds[$aTrip['tripId']] ?? '');
            $aLive = $this->aByJourney[$sJourneyId] ?? null;
            if ($aLive === null || $aLive['canceled'] || !empty($aLive['times']) || $aLive['shift'] !== 0) {
                continue;
            }
            $aStops = array_map(fn(array $aStop) => [(string)$aStop['stop_id'], (int)$aStop['arrival_seconds']],
                $this->Stops->of($sJourneyId));
            $aAsk[$sJourneyId] = ['tripId' => $aTrip['tripId'], 'stops' => $aStops, 'now' => $this->nowSeconds()];
        }
        foreach (\Core\Live::engineTimes($aAsk, $JourneyModel, $Today) as $sJourneyId => $aTimes) {
            $this->aByJourney[(string)$sJourneyId]['times'] = $aTimes;
            $this->aEngineTimed[(string)$sJourneyId] = true;
        }
    }

    // Solo valen los viajes que circulan hoy (o ayer, de madrugada): el feed de Metro trae a veces ids que en el horario
    // son de otro calendario, y casarlos pondría su hora a otro tren. Sin ninguno, la red pasa a casar por paradas.
    private function runningJourneys(ServiceJourney $JourneyModel, array $aJourneyIds): array
    {
        $Today = (new \DateTime('@' . ($this->iMidnight + 12 * 3600)))->setTimezone(new \DateTimeZone('Europe/Madrid'));
        $aRunning = $JourneyModel->runningOf($aJourneyIds, $Today);
        if ($this->nowSeconds() < self::EARLY_MORNING_SECONDS) {
            array_push($aRunning, ...$JourneyModel->runningOf($aJourneyIds, (clone $Today)->modify('-1 day')));
        }
        return array_filter($aJourneyIds, fn($JourneyId) => \in_array((string)$JourneyId, $aRunning, true));
    }

    // Las paradas del feed con su id. Kbus y Erandio (CTB) mandan solo el orden de cada una en el viaje: se traduce a la
    // parada del horario que tiene ese orden. Si el feed trae ids de parada, mandan ellos.
    private static function feedStops(array $aTrip, array $aStops): array
    {
        $aFeedStops = $aTrip['stops'] ?? [];
        if (!empty($aFeedStops) || empty($aTrip['bySequence'])) {
            return $aFeedStops;
        }
        $aStopBySequence = array_column($aStops, 'stop_id', 'seq_order');
        foreach ($aTrip['bySequence'] as [$iSequence, $iTime]) {
            if (isset($aStopBySequence[$iSequence])) {
                $aFeedStops[] = [(string)$aStopBySequence[$iSequence], $iTime];
            }
        }
        return $aFeedStops;
    }

    private function liveFromTrip(array $aTrip, string $sJourneyId): array
    {
        $aStops = $this->Stops->of($sJourneyId);
        // Las paradas del feed en el orden del viaje: la que llega con el id de otra (Metro manda Urduliz como Gobela)
        // se arregla o se quita, para que no ponga su hora a una estación por la que el tren ya ha pasado.
        $aFeedStops = FeedStopOrder::fit(self::feedStops($aTrip, $aStops), array_map(fn(array $aStop) => (string)$aStop['stop_id'], $aStops));
        $sNextStopId = $aTrip['nextStopId'] ?? null;
        // En la cabecera cuenta cuándo sale el vehículo, no cuándo llega a esperar su hora.
        $sOrigin = (string)($aStops[0]['stop_id'] ?? '');
        foreach ($aFeedStops as $iIndex => $aFeedStop) {
            if ((string)$aFeedStop[0] === $sOrigin && isset($aFeedStop[2])) {
                $aFeedStops[$iIndex][1] = $aFeedStop[2];
            }
        }
        if (!empty($aFeedStops)) {
            $sNextStopId = self::nextFeedStop($aFeedStops);
        }
        $iShift = ServiceDay::shiftFromNow((int)($aStops[0]['arrival_seconds'] ?? 0), $this->nowSeconds());
        $aTimes = [];
        if (!isset($aTrip['delay'])) {
            $iClock = FeedClock::shift($aFeedStops, $aStops, $this->iMidnight, $this->iZone);
            if ($iClock > 0) {
                $this->iShifted++;
            }
            $aArrivals = array_column($aStops, 'arrival_seconds', 'stop_id');
            foreach ($aFeedStops as $iIndex => [$sStopId, $iTime]) {
                $iToday = (int)$iTime - $this->iMidnight - $iClock;
                if ($iIndex === 0 && isset($aArrivals[$sStopId])) {
                    $iShift = ServiceDay::shift((int)$aArrivals[$sStopId], $iToday);
                }
                $aTimes[(string)$sStopId] = $iToday + $iShift;
            }
        }
        return ['delay' => (int)($aTrip['delay'] ?? 0), 'times' => $aTimes, 'nextStopId' => $sNextStopId, 'canceled' => !empty($aTrip['canceled']), 'shift' => $iShift];
    }

    // Con gtfs_rt.keeps_passed_stops, un viaje con todas las horas de sus paradas ya pasadas ha terminado (o ha salido
    // de las estaciones de la red) y sigue en el feed: no cuenta.
    private function finished(array $aLive): bool
    {
        if (empty(\Core\Config::current()['gtfs_rt']['keeps_passed_stops']) || empty($aLive['times'])) {
            return false;
        }
        return max($aLive['times']) - $aLive['shift'] < $this->nowSeconds() - self::STALE_PREDICTION_SECONDS;
    }

    // La parada a la que va: la primera del feed. Con gtfs_rt.keeps_passed_stops (Txik Txak sigue dando las paradas por
    // las que el bus ya ha pasado, con la hora a la que pasó), la primera cuya hora aún no ha llegado.
    private static function nextFeedStop(array $aFeedStops): string
    {
        if (empty(\Core\Config::current()['gtfs_rt']['keeps_passed_stops'])) {
            return (string)$aFeedStops[0][0];
        }
        foreach ($aFeedStops as [$sStopId, $iTime]) {
            if ((int)$iTime >= time()) {
                return (string)$sStopId;
            }
        }
        return (string)end($aFeedStops)[0];
    }

    // Un viaje de otro día (Álavabus deja en su feed viajes de días pasados, alguno de hace más de un año) no vale; de
    // madrugada, sí los de ayer que pasan de las 24:00.
    private function ofToday(array $aTrip): bool
    {
        if (!isset($aTrip['startDate'])) {
            return true;
        }
        $Today = (new \DateTime('@' . ($this->iMidnight + 12 * 3600)))->setTimezone(new \DateTimeZone('Europe/Madrid'));
        if ($aTrip['startDate'] === $Today->format('Ymd')) {
            return true;
        }
        return $this->nowSeconds() < self::EARLY_MORNING_SECONDS && $aTrip['startDate'] === $Today->modify('-1 day')->format('Ymd');
    }

    // Un retraso de más de gtfs_rt.max_feed_gap_seconds (90 min en bus urbano) no es creíble aunque el feed diga que
    // el viaje es de hoy: sale sin dato, no a su hora. Cuenta también el de la parada a la que va, con lo que lleva de
    // más si no ha llegado.
    private function implausible(string $sJourneyId, array $aLive): bool
    {
        $iMaxGap = \Core\Config::current()['gtfs_rt']['max_feed_gap_seconds'] ?? null;
        if ($iMaxGap === null) {
            return false;
        }
        $iNextOrder = null;
        if ($aLive['nextStopId'] !== null) {
            $iNextOrder = $this->Stops->orderOf($sJourneyId, (string)$aLive['nextStopId']);
        }
        if ($iNextOrder !== null) {
            $iNextArrival = $this->Stops->arrivalAt($sJourneyId, $iNextOrder);
            if (abs($this->etaAt($sJourneyId, $iNextOrder, $iNextArrival, $aLive) - $iNextArrival) > $iMaxGap) {
                return true;
            }
        }
        foreach ($this->Stops->of($sJourneyId) as $aStop) {
            $iTime = $aLive['times'][(string)$aStop['stop_id']] ?? null;
            if ($iTime !== null) {
                return abs($iTime - (int)$aStop['arrival_seconds']) > $iMaxGap;
            }
        }
        return abs($aLive['delay']) > $iMaxGap;
    }

    public function hasData(): bool
    {
        return !empty($this->aByJourney);
    }

    public function matchedJourneys(): int
    {
        return $this->iMatched;
    }

    public function diagnostics(): array
    {
        $aDelays = [];
        foreach ($this->aByJourney as $sJourneyId => $aLive) {
            $iDelay = $this->nextStopDelay((string)$sJourneyId, $aLive);
            if ($iDelay !== null) {
                $aDelays[] = $iDelay;
            }
        }
        [$iCompared, $iOff] = $this->offOperator();
        $aOut = [
            'matched' => $this->iMatched,
            'clockShifted' => $this->iShifted,
            'copiesSchedule' => $this->bCopiesSchedule,
            'contradictsVehicles' => $this->bContradictsVehicles,
            'live' => \count($aDelays),
            'cancelled' => \count($this->cancelledJourneyIds()),
            'compared' => $iCompared,
            'offOperator' => $iOff,
        ];
        $aSummary = DelayStats::summary($aDelays);
        if ($aSummary !== null) {
            $aOut['delayMinutes'] = $aSummary;
        }
        return $aOut;
    }

    private function nextStopDelay(string $sJourneyId, array $aLive): int|null
    {
        if ($aLive['canceled'] || $aLive['nextStopId'] === null || !$this->Trust->hasRealData($sJourneyId, $aLive)) {
            return null;
        }
        $iOrder = $this->Stops->orderOf($sJourneyId, $aLive['nextStopId']);
        if ($iOrder === null) {
            return null;
        }
        $iArrival = $this->Stops->arrivalAt($sJourneyId, $iOrder);
        return $this->etaAt($sJourneyId, $iOrder, $iArrival, $aLive) - $iArrival;
    }

    // Comprobación de que lo que se enseña es lo que publica el operador: de los viajes con horas del feed, en cuántos
    // la llegada a su primera parada con hora por venir se aparta dos minutos o más de esa hora. Las horas del motor no
    // son del operador y no cuentan.
    private function offOperator(): array
    {
        $iCompared = 0;
        $iOff = 0;
        foreach ($this->aByJourney as $sJourneyId => $aLive) {
            if ($aLive['canceled'] || empty($aLive['times']) || isset($this->aEngineTimed[(string)$sJourneyId])) {
                continue;
            }
            foreach ($this->Stops->of((string)$sJourneyId) as $aStop) {
                $iTime = $aLive['times'][(string)$aStop['stop_id']] ?? null;
                if ($iTime === null || $iTime < $this->nowSeconds() + $aLive['shift']) {
                    continue;
                }
                $iCompared++;
                $iEta = $this->etaAt((string)$sJourneyId, (int)$aStop['seq_order'], (int)$aStop['arrival_seconds'], $aLive);
                $iOff += (int)(abs($iEta - $iTime) >= self::OFF_OPERATOR_SECONDS);
                break;
            }
        }
        return [$iCompared, $iOff];
    }

    public function isCancelled(string $sServiceJourneyId): bool
    {
        return !empty($this->aByJourney[$sServiceJourneyId]['canceled']);
    }

    public function cancelledJourneyIds(): array
    {
        $aIds = [];
        foreach ($this->aByJourney as $sJourneyId => $aLive) {
            if ($aLive['canceled']) {
                $aIds[] = (string)$sJourneyId;
            }
        }
        return $aIds;
    }

    public function enrich(string $sStopId, array $aRows): array
    {
        $aOut = [];
        foreach ($aRows as $aRow) {
            $aEnriched = $this->enrichRow($aRow);
            if ($aEnriched !== null) {
                $aOut[] = $aEnriched;
            }
        }
        if ($this->hasData() && !empty($aOut)) {
            usort($aOut, fn($aA, $aB) => $aA['etaSeconds'] <=> $aB['etaSeconds']);
        }
        return $aOut;
    }

    private function enrichRow(array $aRow): array|null
    {
        $sJourneyId = (string)$aRow['service_journey_id'];
        $aLive = $this->aByJourney[$sJourneyId] ?? null;
        $bNoData = isset($this->aNoData[$sJourneyId]) && ($aRow['status'] ?? 'scheduled') === 'scheduled';
        if ($aLive === null && ($bNoData || $this->missingFromFeed($aRow))) {
            return ['status' => 'likely_departed', 'etaSeconds' => (int)$aRow['arrival_seconds'], 'delaySeconds' => 0] + $aRow;
        }
        if ($aLive === null || ($aRow['status'] ?? 'scheduled') !== 'scheduled') {
            return $aRow;
        }
        if ($aLive['canceled']) {
            return ['status' => 'cancelled', 'etaSeconds' => (int)$aRow['arrival_seconds'], 'delaySeconds' => 0] + $aRow;
        }
        if (!$this->Trust->hasRealData($sJourneyId, $aLive)) {
            return $aRow;
        }
        $iEtaSeconds = $this->etaAt($sJourneyId, (int)$aRow['stop_seq'], (int)$aRow['arrival_seconds'], $aLive);
        if ($this->passed($sJourneyId, (int)$aRow['stop_seq'], $aLive['nextStopId'], $iEtaSeconds)) {
            return null;
        }
        $iDelay = $iEtaSeconds - (int)$aRow['arrival_seconds'];
        if (abs($iDelay) < self::ON_TIME_SECONDS) {
            $iDelay = 0;
        }
        return ['status' => 'live', 'etaSeconds' => $iEtaSeconds, 'delaySeconds' => $iDelay] + $aRow;
    }

    // Hora prevista (marca de tiempo) en cada estación que le queda al tren: desde la siguiente y las que aún no ha
    // alcanzado por la hora (la de origen, si aún no ha salido). Null si no va en directo.
    public function liveTrip(string $sStopId, array $aRows, string $sServiceJourneyId): array|null
    {
        $aLive = $this->aByJourney[$sServiceJourneyId] ?? null;
        if ($aLive === null || $aLive['canceled'] || !$this->Trust->hasRealData($sServiceJourneyId, $aLive)) {
            return null;
        }
        $iFromOrder = 0;
        if ($aLive['nextStopId'] !== null) {
            $iFromOrder = $this->Stops->orderOf($sServiceJourneyId, $aLive['nextStopId']) ?? 0;
        }
        $aStops = [];
        foreach ($this->Stops->of($sServiceJourneyId) as $aStop) {
            $iEtaSeconds = $this->etaAt($sServiceJourneyId, (int)$aStop['seq_order'], (int)$aStop['arrival_seconds'], $aLive);
            if ((int)$aStop['seq_order'] >= $iFromOrder || $iEtaSeconds > $this->nowSeconds() + $aLive['shift']) {
                $aStops[] = [(string)$aStop['stop_id'], $this->iMidnight + $iEtaSeconds - $aLive['shift']];
            }
        }
        return $aStops;
    }

    private function missingFromFeed(array $aRow): bool
    {
        if (!$this->bRail || !$this->hasData() || ($aRow['status'] ?? 'scheduled') !== 'scheduled') {
            return false;
        }
        return (int)$aRow['arrival_seconds'] <= $this->nowSeconds() + self::DUE_SECONDS;
    }

    private function etaAt(string $sServiceJourneyId, int $iStopOrder, int $iArrivalSeconds, array $aLive): int
    {
        $iEta = $this->feedEtaAt($sServiceJourneyId, $iStopOrder, $iArrivalSeconds, $aLive);
        $iNextOrder = null;
        if ($aLive['nextStopId'] !== null) {
            $iNextOrder = $this->Stops->orderOf($sServiceJourneyId, $aLive['nextStopId']);
        }
        if ($iNextOrder === null || $iStopOrder < $iNextOrder) {
            return $iEta;
        }
        $iNextArrival = $this->Stops->arrivalAt($sServiceJourneyId, $iNextOrder);
        $iLate = $this->nowSeconds() + $aLive['shift'] - $this->feedEtaAt($sServiceJourneyId, $iNextOrder, $iNextArrival, $aLive);
        if ($iLate < self::STALE_PREDICTION_SECONDS || $iLate > self::MAX_STALE_PREDICTION_SECONDS) {
            return $iEta;
        }
        return $iEta + $iLate;
    }

    private function feedEtaAt(string $sServiceJourneyId, int $iStopOrder, int $iArrivalSeconds, array $aLive): int
    {
        if (empty($aLive['times'])) {
            return $iArrivalSeconds + $aLive['delay'];
        }
        foreach ($this->Stops->of($sServiceJourneyId) as $aStop) {
            $sStopId = (string)$aStop['stop_id'];
            if ((int)$aStop['seq_order'] >= $iStopOrder && isset($aLive['times'][$sStopId])) {
                return $aLive['times'][$sStopId] - ((int)$aStop['arrival_seconds'] - $iArrivalSeconds);
            }
        }
        return $iArrivalSeconds + $aLive['delay'];
    }

    // Ya pasó por la parada si la estación a la que va está después en su recorrido y su hora prevista en la parada ya ha
    // llegado: Renfe da a los trenes que esperan en la estación de origen la segunda como siguiente.
    private function passed(string $sServiceJourneyId, int $iStopOrder, string|null $sNextStopId, int $iEtaSeconds): bool
    {
        if ($sNextStopId === null || $iEtaSeconds > $this->nowSeconds()) {
            return false;
        }
        $iNextOrder = $this->Stops->orderOf($sServiceJourneyId, $sNextStopId);
        return $iNextOrder !== null && $iNextOrder > $iStopOrder;
    }

    private function nowSeconds(): int
    {
        return time() - $this->iMidnight;
    }
}
