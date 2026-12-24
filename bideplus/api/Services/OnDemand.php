<?php

namespace Services;

// Una salida o un paso a demanda (pickup_type 2 o 3 del GTFS, ServiceJourney::withPickups) para la API: a quién hay
// que avisar y, si el GTFS trae su regla de reserva (booking_rules.txt), cuándo y cómo.
class OnDemand
{
    private const PICKUP_DRIVER = 3;

    // Null si se sube con normalidad.
    public static function forOutput(array|null $aPickup): array|null
    {
        if ($aPickup === null) {
            return null;
        }
        $sPickup = 'agency';
        if ((int)$aPickup['pickup_type'] === self::PICKUP_DRIVER) {
            $sPickup = 'driver';
        }
        return [
            'pickup' => $sPickup,
            'bookingType' => self::intOrNull($aPickup['booking_type']),
            'lastDay' => self::intOrNull($aPickup['prior_notice_last_day']),
            'lastTime' => $aPickup['prior_notice_last_time'],
            'noticeMinutes' => self::intOrNull($aPickup['prior_notice_duration_min']),
            'phone' => $aPickup['phone_number'],
            'url' => $aPickup['url'],
            'message' => $aPickup['message'],
        ];
    }

    private static function intOrNull(int|string|null $Value): int|null
    {
        if ($Value === null) {
            return null;
        }
        return (int)$Value;
    }
}
