<?php

namespace Services;

use Models\ServiceJourney;

class JourneyStops
{
    private array $aStopsByJourney = [];

    public function __construct(private ServiceJourney $JourneyModel)
    {
    }

    public function of(string $sServiceJourneyId): array
    {
        if (!isset($this->aStopsByJourney[$sServiceJourneyId])) {
            $this->aStopsByJourney[$sServiceJourneyId] = $this->JourneyModel->stopsForJourney($sServiceJourneyId);
        }
        return $this->aStopsByJourney[$sServiceJourneyId];
    }

    // El orden de una parada en el viaje. Un viaje circular pasa dos veces por la misma (KBus1 empieza y acaba en Altos
    // Hornos 26): con $iSeconds vale la vez cuya hora del horario queda más cerca de esa; sin ella, la primera.
    public function orderOf(string $sServiceJourneyId, string $sStopId, int|null $iSeconds = null): int|null
    {
        $iOrder = null;
        $iBest = null;
        foreach ($this->of($sServiceJourneyId) as $aStop) {
            if ((string)$aStop['stop_id'] !== $sStopId) {
                continue;
            }
            if ($iSeconds === null) {
                return (int)$aStop['seq_order'];
            }
            $iGap = abs((int)$aStop['arrival_seconds'] - $iSeconds);
            if ($iBest === null || $iGap < $iBest) {
                $iBest = $iGap;
                $iOrder = (int)$aStop['seq_order'];
            }
        }
        return $iOrder;
    }

    // La primera parada del viaje (la cabecera), o null si no tiene paradas.
    public function firstOrder(string $sServiceJourneyId): int|null
    {
        $aStops = $this->of($sServiceJourneyId);
        if (empty($aStops)) {
            return null;
        }
        return (int)$aStops[0]['seq_order'];
    }

    // El orden de la parada que viene después de la de orden $iOrder, o null si es la última.
    public function after(string $sServiceJourneyId, int $iOrder): int|null
    {
        foreach ($this->of($sServiceJourneyId) as $aStop) {
            if ((int)$aStop['seq_order'] > $iOrder) {
                return (int)$aStop['seq_order'];
            }
        }
        return null;
    }

    public function arrivalAt(string $sServiceJourneyId, int $iOrder): int
    {
        $aStops = $this->of($sServiceJourneyId);
        foreach ($aStops as $aStop) {
            if ((int)$aStop['seq_order'] === $iOrder) {
                return (int)$aStop['arrival_seconds'];
            }
        }
        return (int)($aStops[0]['arrival_seconds'] ?? 0);
    }
}
