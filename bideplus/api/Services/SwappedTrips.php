<?php

namespace Services;

use Models\ServiceJourney;

/*
 * Vehículos con el número de otro viaje. El 29-12-2026 el operador de Kbus dio a dos autobuses el del viaje de una hora
 * después: salían «69 min antes», su viaje de verdad salía además con su horario y el del número, aún por salir, ya no
 * salía. Nadie va tan adelantado: con gtfs_rt.max_early_seconds en la ficha, el vehículo pasa al viaje de su mismo
 * recorrido que a esa hora pasa por la misma parada.
 */
final class SwappedTrips
{
    private const MAX_GAP_SECONDS = 15 * 60;

    // Los viajes que ya tienen vehículo: los del feed y los que se van dando aquí.
    private array $aTaken;

    public function __construct(private JourneyStops $Stops, private ServiceJourney $JourneyModel, private \DateTime $Today, array $aFeedJourneyIds)
    {
        $this->aTaken = array_map('strval', array_values($aFeedJourneyIds));
    }

    // Se mira en la última parada del feed: en la cabecera, la hora nunca es antes de la del horario.
    public function tooEarly(string $sJourneyId, array $aLive): bool
    {
        $iMaxEarly = \Core\Config::current()['gtfs_rt']['max_early_seconds'] ?? null;
        if ($iMaxEarly === null || $aLive['canceled'] || empty($aLive['times'])) {
            return false;
        }
        $iOrder = array_key_last($aLive['times']);
        return $this->Stops->arrivalAt($sJourneyId, $iOrder) - $aLive['times'][$iOrder] > $iMaxEarly;
    }

    // El viaje que está haciendo de verdad, o null si no hay ninguno libre que cuadre.
    public function realJourney(string $sJourneyId, array $aLive): string|null
    {
        $iOrder = array_key_last($aLive['times']);
        $iTime = $aLive['times'][$iOrder];
        $aArrivals = $this->JourneyModel->samePatternAt($sJourneyId, $iOrder, $iTime - self::MAX_GAP_SECONDS,
            $iTime + self::MAX_GAP_SECONDS, $this->Today);
        $sReal = null;
        foreach (array_diff_key($aArrivals, array_flip($this->aTaken)) as $sCandidate => $iArrival) {
            if ($sReal === null || abs($iArrival - $iTime) < abs($aArrivals[$sReal] - $iTime)) {
                $sReal = (string)$sCandidate;
            }
        }
        if ($sReal !== null) {
            $this->aTaken[] = $sReal;
        }
        return $sReal;
    }
}
