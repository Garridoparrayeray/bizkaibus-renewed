<?php
// Un GTFS que el operador va recortando: los urbanos de Gipuzkoa publican solo «de hoy a fin de año» y, los últimos
// días, su fichero trae menos de una semana. La app perdía los días que faltan hasta el horario siguiente. Lo usa
// Build\Download.

declare(strict_types=1);

namespace Build;

use DateTime;
use ZipArchive;

require_once __DIR__ . '/gtfs.php';
require_once __DIR__ . '/calendars.php';

final class Trimmed
{
    private const WEEK_DAYS = 7;
    private const WEEKDAY_NAMES = [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 7 => 'domingo'];

    // Los días de la semana con viajes en la copia guardada que el GTFS de hoy ya no trae, si es un recorte de ella:
    // menos de una semana y, en cada uno de sus días, los mismos viajes que la copia. Si no lo es, [] (un horario
    // nuevo, o un cambio en uno de esos días, manda siempre sobre la copia).
    public static function missingWeekdays(string $sToday, string $sSaved): array
    {
        $aDays = self::window($sToday);
        if ($aDays === [] || \count($aDays) >= self::WEEK_DAYS) {
            return [];
        }
        $aToday = self::tripsByDay($sToday, $aDays);
        $aSaved = self::tripsByDay($sSaved, self::window($sSaved));
        foreach ($aDays as $sDay) {
            if (($aToday[$sDay] ?? []) !== ($aSaved[$sDay] ?? [])) {
                return [];
            }
        }
        return array_values(array_diff_key(self::weekdaysOf($aSaved), self::weekdaysOf($aToday)));
    }

    private static function open(string $sPath): ZipArchive
    {
        $Zip = new ZipArchive();
        $Zip->open($sPath);
        return $Zip;
    }

    // Los días que cubren sus calendarios, no los que dice su feed_info.txt (el de Navarra decía un año de más).
    private static function window(string $sPath): array
    {
        return Calendars::publishedWindow([], Calendars::loadCalendars(self::open($sPath), true));
    }

    // [fecha => sus viajes, cada uno la huella de sus paradas y sus horas, en orden], solo las fechas con viajes.
    private static function tripsByDay(string $sPath, array $aDays): array
    {
        $Zip = self::open($sPath);
        $aByService = [];
        $aTrips = Gtfs::loadTrips($Zip);
        foreach (Gtfs::streamStopTimesByTrip($Zip) as $sTripId => $aStops) {
            if (!isset($aTrips[$sTripId])) {
                continue;
            }
            usort($aStops, fn(array $aFirst, array $aSecond) => $aFirst['seqOrder'] <=> $aSecond['seqOrder']);
            $aByService[$aTrips[$sTripId]['serviceId']][] = md5(json_encode(array_map(fn(array $aStop) => [$aStop['stopId'], $aStop['departure']], $aStops)));
        }
        $aByDay = [];
        foreach (Calendars::loadCalendars($Zip, true) as $sServiceId => $aCalendar) {
            foreach (array_keys(Calendars::exactServiceDates($aCalendar['exact'], $aDays)) as $sDay) {
                $aByDay[$sDay] = array_merge($aByDay[$sDay] ?? [], $aByService[$sServiceId] ?? []);
            }
        }
        return array_map(function (array $aDay) {
            sort($aDay);
            return $aDay;
        }, array_filter($aByDay));
    }

    // [1 => 'lunes'...], los días de la semana de unas fechas.
    private static function weekdaysOf(array $aByDay): array
    {
        $aWeekdays = array_map(fn(string $sDay) => (int)(new DateTime($sDay))->format('N'), array_keys($aByDay));
        return array_intersect_key(self::WEEKDAY_NAMES, array_flip($aWeekdays));
    }
}
