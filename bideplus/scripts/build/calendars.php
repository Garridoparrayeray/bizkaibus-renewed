<?php
// Calendarios de servicio: días de la semana, excepciones y fechas exactas de cada viaje. Lo usa build-database.php.

declare(strict_types=1);

namespace Build;

use PDO;
use ZipArchive;
use DateTime;

class Calendars
{
    private const SUNDAY_ONLY_MASK = 0b1000000;
    private const SUNDAY_WEEKDAY = 7;
    // Las semanas de antes y de después con las que se compara un día para saber lo normal.
    private const NEIGHBOUR_WEEKS = [-2, -1, 1, 2];
    // Los días que se miran por delante: sin ningún viaje en ellos la base no se publica (build-database.php), y
    // new-network.php avisa de cada uno que quede vacío.
    public const COMING_DAYS = 14;
    // Los días sin servicio que puede haber entre la publicación y el primer viaje en un GTFS de solo fechas sueltas:
    // un puente (Semana Santa, de jueves a lunes). Más, es un horario publicado por adelantado.
    private const SERVICELESS_START_MAX_DAYS = 5;

    // Festivos de la zona según otras redes (respaldo de Build\Holidays): las fechas de lunes a sábado, desde $sFrom,
    // con excepciones en el calendario y en las que al menos $iQuorum de esas bases van como un domingo.
    public static function referenceHolidays(array $aDbPaths, int $iQuorum, string $sFrom): array
    {
        $aCounts = [];
        foreach ($aDbPaths as $sPath) {
            if (!is_file($sPath)) {
                continue;
            }
            $Ref = new PDO('sqlite:' . $sPath);
            $Stmt = $Ref->prepare('SELECT DISTINCT date FROM service_calendar_exceptions WHERE date >= ?');
            $Stmt->execute([$sFrom]);
            foreach ($Stmt->fetchAll(PDO::FETCH_COLUMN) as $sDate) {
                if (self::runsLikeSunday($Ref, new DateTime($sDate))) {
                    $aCounts[$sDate] = ($aCounts[$sDate] ?? 0) + 1;
                }
            }
        }
        $aHolidays = array_keys(array_filter($aCounts, fn(int $iCount) => $iCount >= $iQuorum));
        sort($aHolidays);
        return $aHolidays;
    }

    // Un día de lunes a sábado más cerca, en viajes, del domingo de esa semana que de lo normal (la mediana de ese día
    // dos semanas antes y después; Nochebuena, con servicio especial, no lo es), o sin viajes y con anulaciones.
    private static function runsLikeSunday(PDO $Pdo, DateTime $Day): bool
    {
        $iWeekday = (int)$Day->format('N');
        if ($iWeekday === self::SUNDAY_WEEKDAY) {
            return false;
        }
        $iDay = self::journeysOn($Pdo, $Day);
        $iSunday = self::journeysOn($Pdo, (clone $Day)->modify('+' . (self::SUNDAY_WEEKDAY - $iWeekday) . ' days'));
        $aNear = array_map(fn(int $iWeeks) => self::journeysOn($Pdo, (clone $Day)->modify(sprintf('%+d days', 7 * $iWeeks))), self::NEIGHBOUR_WEEKS);
        sort($aNear);
        $iMiddle = intdiv(\count($aNear), 2);
        $iUsual = intdiv($aNear[$iMiddle - 1] + $aNear[$iMiddle], 2);
        if ($iDay === 0) {
            $Stmt = $Pdo->prepare('SELECT 1 FROM service_calendar_exceptions WHERE date = ? AND available = 0 LIMIT 1');
            $Stmt->execute([$Day->format('Y-m-d')]);
            return $iUsual > 0 && $Stmt->fetchColumn() !== false;
        }
        return $iUsual > $iSunday && abs($iDay - $iSunday) < abs($iDay - $iUsual);
    }

    // Los viajes que circulan un día, como lo cuenta la app (Models\ServiceJourney).
    public static function journeysOn(PDO $Pdo, DateTime $Day): int
    {
        $sDay = $Day->format('Y-m-d');
        $Stmt = $Pdo->prepare('SELECT COUNT(*) FROM service_journeys sj JOIN service_calendars sc ON sc.id = sj.calendar_id
            WHERE ((sc.weekday_mask & ?) != 0 OR EXISTS (SELECT 1 FROM service_calendar_exceptions e WHERE e.calendar_id = sc.id AND e.date = ? AND e.available = 1))
            AND NOT EXISTS (SELECT 1 FROM service_calendar_exceptions e WHERE e.calendar_id = sc.id AND e.date = ? AND e.available = 0)');
        $Stmt->execute([1 << ((int)$Day->format('N') - 1), $sDay, $sDay]);
        return (int)$Stmt->fetchColumn();
    }

    // Los días, de los COMING_DAYS desde $From, en los que no circula ningún viaje («Y-m-d»).
    public static function daysWithoutService(PDO $Pdo, DateTime $From): array
    {
        $aEmpty = [];
        $Day = clone $From;
        for ($i = 0; $i < self::COMING_DAYS; $i++) {
            if (self::journeysOn($Pdo, $Day) === 0) {
                $aEmpty[] = $Day->format('Y-m-d');
            }
            $Day->modify('+1 day');
        }
        return $aEmpty;
    }

    /*
     * Los festivos de los que el GTFS no dice nada van con el servicio de domingo (lo que circula los dos días sigue).
     * Tampoco dice nada de los de un año del que no trae ninguna fecha suelta, aunque su periodo llegue hasta ahí: el
     * del funicular de Artxanda va hasta mayo de 2027 y solo lista los festivos de 2025 y 2026.
     * Con $bAddedSunday (Álavabus), si ese día solo añade el domingo y no quita nada, se quitan los de ese día sin
     * excepción. Devuelve cuántos festivos se han puesto.
     */
    public static function applyHolidays(
        PDO $Pdo,
        array $aHolidays,
        string $sPublishedEnd,
        bool $bPublishesDates,
        bool $bAddedSunday = false
    ): int {
        $iApplied = 0;
        $sMissing = 'NOT EXISTS (SELECT 1 FROM service_calendar_exceptions e WHERE e.calendar_id = sc.id AND e.date = ?)';
        $Exclude = $Pdo->prepare('INSERT INTO service_calendar_exceptions (calendar_id, date, available) SELECT sc.id, ?, 0
            FROM service_calendars sc WHERE (sc.weekday_mask & ?) != 0 AND (sc.weekday_mask & ?) = 0 AND ' . $sMissing);
        $Include = $Pdo->prepare('INSERT INTO service_calendar_exceptions (calendar_id, date, available) SELECT sc.id, ?, 1
            FROM service_calendars sc WHERE (sc.weekday_mask & ?) != 0 AND (sc.weekday_mask & ?) = 0 AND ' . $sMissing);
        $AddsSunday = $Pdo->prepare('SELECT 1 FROM service_calendar_exceptions e
            JOIN service_calendars sc ON sc.id = e.calendar_id
            WHERE e.date = ? AND e.available = 1 AND sc.weekday_mask = ? LIMIT 1');
        // Si el GTFS quita algo ese día (el 25-12 de Álavabus), ya dice cómo es: se deja como lo publica.
        $RemovesAny = $Pdo->prepare('SELECT 1 FROM service_calendar_exceptions WHERE date = ? AND available = 0 LIMIT 1');
        $aYears = $Pdo->query('SELECT DISTINCT substr(date, 1, 4) FROM service_calendar_exceptions')->fetchAll(PDO::FETCH_COLUMN);
        foreach ($aHolidays as $sDate) {
            $iWeekday = 1 << ((int)(new DateTime($sDate))->format('N') - 1);
            $bSpeaksOfYear = $bPublishesDates && \in_array(substr($sDate, 0, 4), $aYears, true);
            if ($bSpeaksOfYear && ($sPublishedEnd === '' || $sDate <= $sPublishedEnd)) {
                $AddsSunday->execute([$sDate, self::SUNDAY_ONLY_MASK]);
                $RemovesAny->execute([$sDate]);
                $bRemoves = $RemovesAny->fetchColumn() !== false;
                if ($bAddedSunday && $AddsSunday->fetchColumn() !== false && !$bRemoves) {
                    $Exclude->execute([$sDate, $iWeekday, self::SUNDAY_ONLY_MASK, $sDate]);
                    if ($Exclude->rowCount() > 0) {
                        $iApplied++;
                    }
                }
                continue;
            }
            $Exclude->execute([$sDate, $iWeekday, self::SUNDAY_ONLY_MASK, $sDate]);
            $Include->execute([$sDate, self::SUNDAY_ONLY_MASK, $iWeekday, $sDate]);
            $iApplied++;
        }
        return $iApplied;
    }

    /*
     * Con $bLiteralDates (Metro Bilbao) las fechas de calendar_dates.txt valen exactamente por esas fechas:
     * no se deduce un patrón semanal de ellas. El CTB publica las obras de vía como un calendario Lun-Jue
     * (obranegvia2) y otro solo por fechas (obranegvia1) que sustituye al primero esos días; deducir «todos los
     * jueves» de las fechas de este último duplicaba todos los trenes los jueves sin sustitución.
     */
    public static function loadCalendars(ZipArchive $Zip, bool $bLiteralDates = false): array
    {
        $aRanges = [];
        $aBaseWeekdayMask = [];
        $aWeekdayColumns = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        // Sin calendar.txt (Tuvisa), cada servicio está en calendar_dates.txt, fecha a fecha.
        foreach (Gtfs::readCsv($Zip, 'calendar.txt', false) as $aRow) {
            $aRanges[$aRow['service_id']] = [
                'from' => Gtfs::gtfsDateToIso($aRow['start_date']),
                'to' => Gtfs::gtfsDateToIso($aRow['end_date']),
            ];
            $iMask = 0;
            foreach ($aWeekdayColumns as $iIndex => $sColumn) {
                $iColumnValue = 0;
                if (isset($aRow[$sColumn])) {
                    $iColumnValue = (int)$aRow[$sColumn];
                }
                if ($iColumnValue === 1) {
                    $iMask |= (1 << $iIndex);
                }
            }
            $aBaseWeekdayMask[$aRow['service_id']] = $iMask;
        }

        $aActiveDates = [];
        foreach (Gtfs::readCsv($Zip, 'calendar_dates.txt', false) as $aRow) {
            $sDate = Gtfs::gtfsDateToIso($aRow['date']);
            $aActiveDates[$aRow['service_id']][$sDate] = ((int)$aRow['exception_type']) === 1;
        }

        $aCalendars = [];
        foreach (array_unique(array_merge(array_keys($aRanges), array_keys($aActiveDates))) as $sId) {
            $aDates = [];
            if (isset($aActiveDates[$sId])) {
                $aDates = $aActiveDates[$sId];
            }
            $iBaseMask = 0;
            $bHasCalendarRow = isset($aBaseWeekdayMask[$sId]);
            if ($bHasCalendarRow) {
                $iBaseMask = $aBaseWeekdayMask[$sId];
            }

            $aExcludedDates = [];
            $aAvailableDates = [];
            foreach ($aDates as $sDate => $bIsAvailable) {
                if ($bIsAvailable) {
                    $aAvailableDates[$sDate] = true;
                } else {
                    $aExcludedDates[] = $sDate;
                }
            }

            $aIncludedDates = [];
            if ($bLiteralDates) {
                $iWeekdayMask = $iBaseMask;
                $aIncludedDates = array_keys($aAvailableDates);
            } elseif ($iBaseMask !== 0) {
                $iWeekdayMask = $iBaseMask | self::computeWeekdayMask($aAvailableDates);
            } else {
                $iWeekdayMask = self::computeWeekdayMaskFromEvidence($aAvailableDates, $aIncludedDates);
            }

            $sFrom = '';
            $sTo = '';
            if (isset($aRanges[$sId])) {
                $sFrom = $aRanges[$sId]['from'];
                $sTo = $aRanges[$sId]['to'];
            }

            $aCalendars[$sId] = [
                'from' => $sFrom,
                'to' => $sTo,
                'weekdayMask' => $iWeekdayMask,
                'activeDateCount' => count(array_filter($aDates)),
                'excludedDates' => $aExcludedDates,
                'includedDates' => $aIncludedDates,
                // Lo que dice el GTFS tal cual, sin deducir patrones: para saber exactamente en qué fechas circula el servicio.
                'exact' => [
                    'mask' => $iBaseMask,
                    'from' => $sFrom,
                    'to' => $sTo,
                    'available' => array_keys($aAvailableDates),
                    'excluded' => $aExcludedDates,
                ],
            ];
        }
        return $aCalendars;
    }

    // El periodo que publica el operador, día a día: el de feed_info.txt o, si no lo trae (Renfe), el que cubren sus
    // calendarios, del primer día al último.
    public static function publishedWindow(array $aFeedInfo, array $aCalendars): array
    {
        if (!empty($aFeedInfo['feed_start_date']) && !empty($aFeedInfo['feed_end_date'])) {
            return self::datesBetween(Gtfs::gtfsDateToIso($aFeedInfo['feed_start_date']), Gtfs::gtfsDateToIso($aFeedInfo['feed_end_date']));
        }
        $aDates = [];
        foreach ($aCalendars as $aCalendar) {
            foreach ([$aCalendar['exact']['from'], $aCalendar['exact']['to']] as $sDate) {
                if ($sDate !== '') {
                    $aDates[] = $sDate;
                }
            }
            array_push($aDates, ...$aCalendar['exact']['available']);
        }
        if (empty($aDates)) {
            return [];
        }
        return self::datesBetween(min($aDates), max($aDates));
    }

    // Un GTFS de solo fechas sueltas (los del SAE del CTB) va de su primer día con viajes al último: si se publica un
    // domingo o festivo sin servicio (Erandio), el periodo empieza el día de la publicación ($sPublishedOn, la fecha
    // del zip), que es el que cubre, y ese día sale sin viajes y no «sin publicar».
    public static function fromPublicationDay(array $aWindow, string|null $sPublishedOn): array
    {
        if ($aWindow === [] || $sPublishedOn === null || $sPublishedOn >= $aWindow[0]) {
            return $aWindow;
        }
        $aGap = self::datesBetween($sPublishedOn, $aWindow[0]);
        if (\count($aGap) - 1 > self::SERVICELESS_START_MAX_DAYS) {
            return $aWindow;
        }
        return array_merge(\array_slice($aGap, 0, -1), $aWindow);
    }

    // Los días sin ningún viaje que fromPublicationDay pone delante: cerrados en todos los calendarios, porque los que
    // se juntan por días de la semana (merged_*) circularían (el festivo en que se publicó el de Erandio).
    public static function closeDays(PDO $Pdo, array $aDates): void
    {
        $Close = $Pdo->prepare('INSERT INTO service_calendar_exceptions (calendar_id, date, available) SELECT sc.id, ?, 0
            FROM service_calendars sc
            WHERE NOT EXISTS (SELECT 1 FROM service_calendar_exceptions e WHERE e.calendar_id = sc.id AND e.date = ?)');
        foreach ($aDates as $sDate) {
            $Close->execute([$sDate, $sDate]);
        }
    }

    /*
     * Fechas en las que un servicio circula de verdad según el GTFS, dentro del periodo publicado: las fechas añadidas
     * (calendar_dates, tipo 1) más los días de calendar.txt dentro de su rango, menos las anuladas (tipo 2).
     * $aWindow es la lista de fechas «Y-m-d» del periodo. Devuelve [fecha => true].
     */
    public static function exactServiceDates(array $aExact, array $aWindow): array
    {
        $aAvailable = array_flip($aExact['available']);
        $aExcluded = array_flip($aExact['excluded']);
        $aRuns = [];
        foreach ($aWindow as $sDate) {
            $bRuns = isset($aAvailable[$sDate]);
            if (!$bRuns && $aExact['mask'] !== 0
                && ($aExact['from'] === '' || $sDate >= $aExact['from'])
                && ($aExact['to'] === '' || $sDate <= $aExact['to'])) {
                $bRuns = ($aExact['mask'] & (1 << ((int)(new DateTime($sDate))->format('N') - 1))) !== 0;
            }
            if ($bRuns && !isset($aExcluded[$sDate])) {
                $aRuns[$sDate] = true;
            }
        }
        return $aRuns;
    }

    /*
     * Calendario exacto dentro del periodo publicado para un conjunto de fechas en las que circula un viaje: un patrón
     * semanal compacto (los días de la semana en los que circula al menos la mitad de las veces) más las fechas
     * sueltas que lo corrigen (incluidas y excluidas). Así el viaje circula exactamente en esas fechas, ni una más:
     * un festivo entre semana o un servicio que empieza a mitad de semana no se rellena con el patrón.
     * Fuera del periodo publicado el patrón semanal sigue siendo la mejor suposición.
     * @return array{0: int, 1: string[], 2: string[]} máscara, fechas incluidas, fechas excluidas
     */
    public static function exactCalendarForWindow(array $aRunsOn, array $aWindow): array
    {
        $aOccurrences = array_fill(1, 7, 0);
        $aCovered = array_fill(1, 7, 0);
        $aWeekdayOf = [];
        foreach ($aWindow as $sDate) {
            $iWeekday = (int)(new DateTime($sDate))->format('N');
            $aWeekdayOf[$sDate] = $iWeekday;
            $aOccurrences[$iWeekday]++;
            if (isset($aRunsOn[$sDate])) {
                $aCovered[$iWeekday]++;
            }
        }
        $iMask = 0;
        foreach ($aOccurrences as $iWeekday => $iCount) {
            if ($aCovered[$iWeekday] > 0 && $aCovered[$iWeekday] * 2 >= $iCount) {
                $iMask |= 1 << ($iWeekday - 1);
            }
        }
        $aIncluded = [];
        $aExcluded = [];
        foreach ($aWindow as $sDate) {
            $bInMask = ($iMask & (1 << ($aWeekdayOf[$sDate] - 1))) !== 0;
            $bRuns = isset($aRunsOn[$sDate]);
            if ($bRuns && !$bInMask) {
                $aIncluded[] = $sDate;
            } elseif (!$bRuns && $bInMask) {
                $aExcluded[] = $sDate;
            }
        }
        return [$iMask, $aIncluded, $aExcluded];
    }

    /** Lista de fechas «Y-m-d» entre dos fechas ISO, ambas incluidas. */
    public static function datesBetween(string $sFromIso, string $sToIso): array
    {
        $aDates = [];
        $Day = new DateTime($sFromIso);
        $End = new DateTime($sToIso);
        while ($Day <= $End) {
            $aDates[] = $Day->format('Y-m-d');
            $Day->modify('+1 day');
        }
        return $aDates;
    }

    public static function computeWeekdayMask(array $aDateAvailability): int
    {
        $iMask = 0;
        foreach ($aDateAvailability as $sDate => $bIsAvailable) {
            if (!$bIsAvailable) {
                continue;
            }
            $iWeekday = (int)(new DateTime($sDate))->format('N');
            $iMask |= (1 << ($iWeekday - 1));
        }
        return $iMask;
    }

    public static function computeWeekdayMaskFromEvidence(array $aDateAvailability, array &$aUnbackedDates): int
    {
        $aByWeekday = [];
        foreach ($aDateAvailability as $sDate => $bIsAvailable) {
            if (!$bIsAvailable) {
                continue;
            }
            $iWeekday = (int)(new DateTime($sDate))->format('N');
            $aByWeekday[$iWeekday][] = $sDate;
        }

        $iMask = 0;
        foreach ($aByWeekday as $iWeekday => $aDates) {
            if (count($aDates) >= MIN_OCCURRENCES_FOR_WEEKLY_PATTERN) {
                $iMask |= (1 << ($iWeekday - 1));
            } else {
                foreach ($aDates as $sDate) {
                    $aUnbackedDates[] = $sDate;
                }
            }
        }
        return $iMask;
    }

    public static function excludedDatesForGroup(array $aGroup, array $aSignatures): array
    {
        $aExcluded = [];
        foreach (array_keys($aGroup['excludedDates']) as $sDate) {
            $bAnyMemberRuns = false;
            foreach ($aGroup['memberTripIds'] as $sTripId) {
                if (self::signatureRunsOn($aSignatures[$sTripId], $sDate)) {
                    $bAnyMemberRuns = true;
                    break;
                }
            }
            if (!$bAnyMemberRuns) {
                $aExcluded[$sDate] = true;
            }
        }
        return $aExcluded;
    }

    public static function signatureRunsOn(array $aSig, string $sDate): bool
    {
        if (in_array($sDate, $aSig['includedDates'], true)) {
            return true;
        }
        if (in_array($sDate, $aSig['excludedDates'], true)) {
            return false;
        }
        $iWeekdayBit = 1 << ((int)(new DateTime($sDate))->format('N') - 1);
        return ($aSig['weekdayMask'] & $iWeekdayBit) !== 0;
    }

    public static function calendarGroupKeyFor(bool $bMergeCalendars, string $sServiceId, array $aCalendars): string
    {
        if (!$bMergeCalendars) {
            return '';
        }
        if (!isset($aCalendars[$sServiceId])) {
            return '';
        }
        $aCal = $aCalendars[$sServiceId];
        if ($aCal['from'] !== '') {
            return $sServiceId;
        }
        if ($aCal['weekdayMask'] === 0 && !empty($aCal['includedDates'])) {
            return $sServiceId;
        }
        return '';
    }

    // Comprobación de punta a punta: para cada viaje insertado, las fechas del periodo en las que la app lo mostraría
    // (máscara semanal o fecha incluida, menos las excluidas, como lo consultan las pantallas) contra las fechas exactas
    // del GTFS. Debe dar cero diferencias; si no, un viaje se muestra un día que no circula (o al revés).
    public static function auditExactCalendars(PDO $Pdo, array $aRepresentatives, array $aWindow): array
    {
        $aMask = [];
        foreach ($Pdo->query('SELECT id, weekday_mask FROM service_calendars') as $aRow) {
            $aMask[$aRow['id']] = (int)$aRow['weekday_mask'];
        }
        $aIncluded = [];
        $aExcluded = [];
        foreach ($Pdo->query('SELECT calendar_id, date, available FROM service_calendar_exceptions') as $aRow) {
            if ((int)$aRow['available'] === 1) {
                $aIncluded[$aRow['calendar_id']][$aRow['date']] = true;
            } else {
                $aExcluded[$aRow['calendar_id']][$aRow['date']] = true;
            }
        }
        $aWeekdayOf = [];
        foreach ($aWindow as $sDate) {
            $aWeekdayOf[$sDate] = (int)(new DateTime($sDate))->format('N');
        }
        $aResult = ['checked' => 0, 'differences' => 0, 'extra' => 0, 'missing' => 0, 'examples' => []];
        foreach ($aRepresentatives as $sTripId => $aGroup) {
            if (!isset($aGroup['exactRunsOn'])) {
                continue;
            }
            $aResult['checked']++;
            $sCalendarId = $aGroup['calendarId'];
            $iMask = $aMask[$sCalendarId] ?? 0;
            $aExtra = [];
            $aMissing = [];
            foreach ($aWindow as $sDate) {
                $bApp = ((($iMask >> ($aWeekdayOf[$sDate] - 1)) & 1) === 1 || isset($aIncluded[$sCalendarId][$sDate])) && !isset($aExcluded[$sCalendarId][$sDate]);
                $bTruth = isset($aGroup['exactRunsOn'][$sDate]);
                if ($bApp && !$bTruth) {
                    $aExtra[] = $sDate;
                } elseif (!$bApp && $bTruth) {
                    $aMissing[] = $sDate;
                }
            }
            if ($aExtra || $aMissing) {
                $aResult['differences']++;
                $aResult['extra'] += count($aExtra);
                $aResult['missing'] += count($aMissing);
                if (count($aResult['examples']) < 10) {
                    $aResult['examples'][] = $sTripId . ' (calendario ' . $sCalendarId . '): de más ' . implode(',', array_slice($aExtra, 0, 3)) . ' | faltan ' . implode(',', array_slice($aMissing, 0, 3));
                }
            }
        }
        return $aResult;
    }
}
