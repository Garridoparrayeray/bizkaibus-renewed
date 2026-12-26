<?php

namespace Services;

use Core\Live;
use Models\ServiceJourney;

// Ficha de un viaje con horas previstas (GTFS-Realtime): se empareja el viaje con el feed como en las salidas de una
// parada (mismo reparto) y se devuelve el recorrido con esas horas. Las paradas que ya no aparecen en el feed, antes de
// la primera que sí, ya están pasadas; las que no vienen después de ella llevan el retraso de la primera.
class TrainSheet
{
    // Con $iDaysAgo = 1, un viaje de ayer que pasa de las 24:00: la ficha va en las horas de su horario (02:00 son 26:00).
    public static function build(ServiceJourney $JourneyModel, array $aJourney, string|null $sPreferredStopId, int $iDaysAgo = 0): array
    {
        $aStops = $JourneyModel->stopsForJourney($aJourney['id']);
        $iShift = $iDaysAgo * Calendar::DAY_SECONDS;
        $iNow = Calendar::nowSecondsSinceMidnight() + $iShift;
        $iMidnight = Calendar::wallMidnight();
        $TripMatcher = Live::tripMatcher($JourneyModel, $iMidnight);
        $aPredicted = self::predictedSeconds($JourneyModel, $TripMatcher, $aJourney, $aStops, $sPreferredStopId, $iNow, $iMidnight - $iShift);
        $iFirstPredictedOrder = null;
        foreach ($aStops as $aStop) {
            if (isset($aPredicted[(int)$aStop['seq_order']])) {
                $iFirstPredictedOrder = (int)$aStop['seq_order'];
                break;
            }
        }
        $bLive = $iFirstPredictedOrder !== null;

        $iDelaySeconds = 0;
        $bCurrentSet = false;
        $aStopsOut = [];
        foreach ($aStops as $aStop) {
            [$iEta, $bPast] = self::eta($aStop, $aPredicted, $bLive, $iFirstPredictedOrder, $iDelaySeconds, $iNow);
            // El retraso del tren es el de la primera parada que le queda según el feed.
            if (!$bPast && !$bCurrentSet && isset($aPredicted[(int)$aStop['seq_order']])) {
                $iDelaySeconds = $iEta - (int)$aStop['arrival_seconds'];
            }
            $bCurrent = !$bPast && !$bCurrentSet;
            $bCurrentSet = $bCurrentSet || $bCurrent;
            $aStopsOut[] = TripSheet::stopEntry($aStop, $iEta, $bPast, $bCurrent, $iNow);
        }

        $iDelayMinutes = 0;
        if (abs($iDelaySeconds) >= 60) {
            $iDelayMinutes = (int)round($iDelaySeconds / 60);
        }
        $sStatus = TripSheet::status($bLive, $aStops, $iNow);
        // Renfe publica los trenes cancelados: la ficha lo dice en vez de enseñar el horario como si fuera a pasar.
        if ($TripMatcher !== null && method_exists($TripMatcher, 'isCancelled') && $TripMatcher->isCancelled((string)$aJourney['id'])) {
            $sStatus = 'cancelled';
        }
        return TripSheet::sheet($aJourney, $sStatus, null, $iDelayMinutes, $aStopsOut, ['feedTimes' => true]);
    }

    // Hora prevista por el feed en cada parada que le queda al tren, por su orden en el viaje (segundos desde
    // $iMidnight, la medianoche del día del viaje), o [] si no está.
    private static function predictedSeconds(ServiceJourney $JourneyModel, object|null $TripMatcher, array $aJourney, array $aStops, string|null $sPreferredStopId, int $iNow, int $iMidnight): array
    {
        $sAnchorStopId = self::anchorStopId($aStops, $sPreferredStopId, $iNow);
        if ($sAnchorStopId === null && $TripMatcher instanceof TripDelayMatcher && !empty($aStops)) {
            $sAnchorStopId = (string)$aStops[\count($aStops) - 1]['stop_id'];
        }
        if ($sAnchorStopId === null || $TripMatcher === null || !$TripMatcher->hasData()) {
            return [];
        }
        // Las salidas de la parada como en su tarjeta: de madrugada, con las de ayer que pasan de las 24:00 delante.
        $aRows = $JourneyModel->upcomingAtStop($sAnchorStopId, 40, 3 * 3600);
        $aYesterday = $JourneyModel->upcomingAtStop($sAnchorStopId, 40, 3 * 3600, -1);
        if (!empty($aYesterday)) {
            $aRows = array_merge($aYesterday, $aRows);
            usort($aRows, fn(array $aA, array $aB) => (int)$aA['departure_seconds'] <=> (int)$aB['departure_seconds']);
        }
        foreach ($aRows as $iRow => $aRow) {
            $aRows[$iRow]['status'] = 'scheduled';
        }
        $aFeedStops = $TripMatcher->liveTrip($sAnchorStopId, $aRows, $aJourney['id']);
        $aPredicted = [];
        // TripDelayMatcher da también el orden: un viaje circular pasa dos veces por la misma parada.
        $aOrderOf = array_column(array_reverse($aStops), 'seq_order', 'stop_id');
        foreach ($aFeedStops ?? [] as $aFeedStop) {
            $iOrder = $aFeedStop[2] ?? $aOrderOf[$aFeedStop[0]] ?? null;
            if ($iOrder !== null) {
                $aPredicted[(int)$iOrder] = $aFeedStop[1] - $iMidnight;
            }
        }
        return $aPredicted;
    }

    // La parada desde la que se empareja con el feed: la de la ficha si es del recorrido, o la próxima según el horario.
    private static function anchorStopId(array $aStops, string|null $sPreferredStopId, int $iNow): string|null
    {
        $aStopIds = array_map(fn($aStop) => (string)$aStop['stop_id'], $aStops);
        if ($sPreferredStopId !== null && in_array($sPreferredStopId, $aStopIds, true)) {
            return $sPreferredStopId;
        }
        foreach ($aStops as $aStop) {
            if ((int)$aStop['arrival_seconds'] >= $iNow - TripSheet::PASSED_MARGIN_SECONDS) {
                return (string)$aStop['stop_id'];
            }
        }
        return null;
    }

    // Llegada prevista a una parada del tren y si ya la ha pasado: [segundos desde medianoche o null, pasada].
    private static function eta(array $aStop, array $aPredicted, bool $bLive, int|null $iFirstPredictedOrder, int $iDelaySeconds, int $iNow): array
    {
        $iOrder = (int)$aStop['seq_order'];
        $iScheduled = (int)$aStop['arrival_seconds'];
        if (!$bLive) {
            if ($iScheduled < $iNow - TripSheet::PASSED_MARGIN_SECONDS) {
                return [null, true];
            }
            return [$iScheduled, false];
        }
        if (isset($aPredicted[$iOrder])) {
            // El feed mantiene una parada hasta ~110 s después de su hora prevista: el tren ya la ha dejado.
            if ($aPredicted[$iOrder] < $iNow - TripUpdatesMatcher::LIVE_DEPARTED_AFTER_SECONDS) {
                return [null, true];
            }
            return [$aPredicted[$iOrder], false];
        }
        if ($iOrder < $iFirstPredictedOrder) {
            return [null, true];
        }
        return [$iScheduled + $iDelaySeconds, false];
    }
}
