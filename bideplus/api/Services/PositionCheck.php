<?php

namespace Services;

use Models\ServiceJourney;

/*
 * El GPS como prueba de las horas del feed (gtfs_rt.check_positions). El 29-12-2026 el operador de Kbus daba a un
 * autobús 57 min de retraso en una parada que había dejado atrás, y a otro por acabado cuando iba por la 19 de 26.
 * Medido ese día, en los demás el retraso del feed y el del GPS se apartan 4 min como mucho.
 */
final class PositionCheck
{
    // Solo se duda de un retraso así de grande, y si el GPS da otro que se aparta otro tanto.
    private const MAX_GAP_SECONDS = 20 * 60;
    // Lo que le tiene que quedar de viaje, por su GPS, para no creer al feed que lo da por acabado.
    private const MIN_LEFT_SECONDS = 180;
    // Con el GPS fuera de estos márgenes el vehículo puede ir en otro viaje: el suyo sale con su horario.
    private const MAX_EARLY_SECONDS = 600;
    private const MAX_LATE_SECONDS = 45 * 60;

    // id del viaje en el feed => su vehículo.
    private array $aVehicles = [];

    public function __construct(array $aVehicles, private JourneyStops $Stops, private ServiceJourney $JourneyModel, private int $iNowSeconds)
    {
        if (!empty(\Core\Config::current()['gtfs_rt']['check_positions'])) {
            $this->aVehicles = array_column($aVehicles, null, 'tripId');
        }
    }

    // Dónde va el vehículo del viaje: ['order' de la parada a la que va, 'delay', 'left' (lo que le queda)], o null si no
    // se sabe (sin GPS o lejos del recorrido).
    public function locate(string $sTripId, string $sJourneyId, int $iShift): array|null
    {
        $aVehicle = $this->aVehicles[$sTripId] ?? null;
        $aStops = array_values($this->Stops->of($sJourneyId));
        if (!isset($aVehicle['lat'], $aVehicle['lon']) || $aStops === []) {
            return null;
        }
        $iNow = $this->iNowSeconds + $iShift;
        $aCoords = $this->JourneyModel->stopCoordinates(array_column($aStops, 'stop_id'));
        $aLocated = RoutePosition::locate($aStops, $aCoords, (float)$aVehicle['lat'], (float)$aVehicle['lon'], $iNow, $aVehicle['bearing'] ?? null);
        if ($aLocated === null) {
            return null;
        }
        return [
            'order' => (int)$aStops[$aLocated['index']]['seq_order'],
            'delay' => $iNow - $aLocated['seconds'],
            'left' => (int)end($aStops)['arrival_seconds'] - $aLocated['seconds'],
        ];
    }

    // Lo que dice el feed del viaje no cuadra con dónde está su vehículo.
    public function contradicts(string $sJourneyId, array $aLive, bool $bFinished, array $aPosition): bool
    {
        if ($bFinished) {
            return $aPosition['left'] > self::MIN_LEFT_SECONDS;
        }
        $iTime = $aLive['times'][$aLive['nextOrder'] ?? -1] ?? null;
        if ($iTime === null) {
            return false;
        }
        $iDelay = $iTime - (int)$this->Stops->arrivalAt($sJourneyId, $aLive['nextOrder']);
        return abs($iDelay) > self::MAX_GAP_SECONDS && abs($iDelay - $aPosition['delay']) > self::MAX_GAP_SECONDS;
    }

    // El viaje con el retraso de su GPS, como los de VehicleDelays, o null si tampoco vale.
    public function entry(array $aLive, array $aPosition): array|null
    {
        if ($aPosition['delay'] < -self::MAX_EARLY_SECONDS || $aPosition['delay'] > self::MAX_LATE_SECONDS) {
            return null;
        }
        return ['delay' => max(0, $aPosition['delay']), 'times' => [], 'nextOrder' => $aPosition['order'], 'canceled' => false,
            'shift' => $aLive['shift']];
    }
}
