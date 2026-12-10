<?php

namespace Services;

// Quita las salidas que ya pasaron: con un margen corto si iban en directo y 5 min si solo eran horario (no se sabe si
// han pasado y a menudo llegan un par de minutos tarde; la app las enseña en gris, «debería haber pasado»). Lo
// comparten los tres emparejadores de horas previstas: TripUpdatesMatcher (por paradas), TripDelayMatcher (por viaje)
// y PlatformMatcher (por andén).
trait DepartedRows
{
    public const LIVE_DEPARTED_AFTER_SECONDS = 45;
    private const SCHEDULED_DEPARTED_AFTER_SECONDS = 300;

    public function withoutDeparted(array $aRows, int $iNowSeconds): array
    {
        return array_values(array_filter($aRows, function ($aRow) use ($iNowSeconds) {
            $iGrace = self::SCHEDULED_DEPARTED_AFTER_SECONDS;
            if (($aRow['status'] ?? 'scheduled') === 'live') {
                $iGrace = self::LIVE_DEPARTED_AFTER_SECONDS;
            }
            return (int)$aRow['etaSeconds'] - $iNowSeconds >= -$iGrace;
        }));
    }
}
