<?php

declare(strict_types=1);

// Los viajes de cada día de un paquete del planificador, para que su puerta (planner-check.php) compare lo de hoy con
// lo de ayer en los mismos días. Quien lo carga pone antes engine/planner/tools/pack-format.php, con la forma del
// paquete.

// Una red que pierde más de un 30 % de sus viajes, o un índice de lugares que pierde un 30 % de sus entradas, no pasa.
const DROP_SHARE = 0.3;
// De la cabecera de un paquete (engine/planner/tools/pack-format.php): el primer día que cubre, cuántos son y cuántos
// calendarios trae. Cada viaje dice su calendario en la tercera de sus tablas, y cada calendario es un bit por día.
const PACK_BASE_DAY = 2;
const PACK_DAY_COUNT = 3;
const PACK_CALENDARS = 10;
const PACK_TRIP_CALENDARS = 2;
const DAYS_PER_WORD = 32;

// Cuántos viajes circulan cada día según un paquete: [día desde 1970 => viajes]; [] si no está.
function tripsPerDay(string $sPath): array
{
    $sBytes = (string)@file_get_contents($sPath);
    if ($sBytes === '') {
        return [];
    }
    $aHeader = packWords($sBytes, 0, PACK_HEADER_WORDS);
    $iTrips = $aHeader[PACK_HEADER_TRIPS];
    $iTripTables = PACK_HEADER_WORDS + PACK_STOP_TABLES * $aHeader[PACK_HEADER_STOPS] + PACK_LINE_TABLES * $aHeader[PACK_HEADER_LINES]
        + PACK_ROUTE_TABLES * $aHeader[PACK_HEADER_ROUTES] + PACK_ROUTE_OFFSET_TABLES * PACK_OFFSET_END + $aHeader[PACK_HEADER_ROUTE_STOPS];
    // Detrás de los viajes van los horarios y, de cada parada, sus rutas y el sitio que ocupa en ellas.
    $iCalendars = $iTripTables + PACK_TRIP_TABLES * $iTrips + $aHeader[PACK_HEADER_TIMINGS] + PACK_OFFSET_END
        + $aHeader[PACK_HEADER_TIMING_VALUES] + $aHeader[PACK_HEADER_STOPS] + PACK_OFFSET_END + 2 * $aHeader[PACK_HEADER_STOP_ROUTES];
    $iWords = intdiv($aHeader[PACK_DAY_COUNT] + DAYS_PER_WORD - 1, DAYS_PER_WORD);
    $aBits = packWords($sBytes, $iCalendars, $aHeader[PACK_CALENDARS] * $iWords);
    $aTripsByCalendar = array_count_values(packWords($sBytes, $iTripTables + PACK_TRIP_CALENDARS * $iTrips, $iTrips));
    $aDays = [];
    for ($iDay = 0; $iDay < $aHeader[PACK_DAY_COUNT]; $iDay++) {
        $iRunning = 0;
        foreach ($aTripsByCalendar as $iCalendar => $iCount) {
            $iRunning += $iCount * (($aBits[$iCalendar * $iWords + intdiv($iDay, DAYS_PER_WORD)] >> ($iDay % DAYS_PER_WORD)) & 1);
        }
        $aDays[$aHeader[PACK_BASE_DAY] + $iDay] = $iRunning;
    }
    return $aDays;
}

// Los viajes de dos paquetes de una red en los días que cubren los dos: por qué no es un recorte, o '' si lo es (o si
// falta el de ayer). Una red que ayer tampoco tenía viajes para esos días no los ha perdido hoy.
function sameDays(string $sToday, string $sYesterday): string
{
    $aToday = tripsPerDay($sToday);
    $aCommon = array_intersect_key(tripsPerDay($sYesterday), $aToday);
    if ($aCommon === []) {
        return '';
    }
    $iBefore = array_sum($aCommon);
    $iNow = array_sum(array_intersect_key($aToday, $aCommon));
    if ($iNow < $iBefore * (1 - DROP_SHARE)) {
        return '';
    }
    return "en los mismos días circulan $iNow y con los datos de ayer $iBefore";
}
