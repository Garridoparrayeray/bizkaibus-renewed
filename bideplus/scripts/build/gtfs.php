<?php
// Lectura de los archivos del GTFS: líneas, paradas, viajes, horas de paso e información del feed. Lo usa
// build-database.php.

declare(strict_types=1);

namespace Build;

use Generator;
use ZipArchive;
use RuntimeException;

class Gtfs
{
    // Accesibilidad en silla de ruedas, como en GTFS (wheelchair_boarding y wheelchair_accessible).
    public const WHEELCHAIR_UNKNOWN = 0;
    public const WHEELCHAIR_YES = 1;
    public const WHEELCHAIR_NO = 2;

    // Cómo se sube en cada parada, como en GTFS (pickup_type): con normalidad, no se sube, avisando antes al operador
    // (a demanda, con su regla de booking_rules.txt) o avisando al conductor.
    public const PICKUP_REGULAR = 0;
    public const PICKUP_NONE = 1;
    public const PICKUP_AGENCY = 2;
    public const PICKUP_DRIVER = 3;

    // Tramos inflados (withoutInflatedSegments): solo con la red que lo pide en su 'gtfs' (repair_slow_segments).
    public const SLOW_SEGMENT_SECONDS = 300;
    public const SLOW_SEGMENT_KMH = 10;
    public const REPAIRED_SEGMENT_KMH = 20;

    // «Azkoitia(altzibar» -> «Azkoitia (Altzibar)»: espacio antes del paréntesis, paréntesis cerrado y mayúscula
    // inicial en cada palabra que empieza en minúscula (también tras «-» y «(»).
    public static function tidyHeadsign(string $sHeadsign): string
    {
        $sHeadsign = preg_replace('/\s*\(\s*/u', ' (', trim($sHeadsign));
        if (substr_count($sHeadsign, '(') > substr_count($sHeadsign, ')')) {
            $sHeadsign = rtrim($sHeadsign) . ')';
        }
        return preg_replace_callback('/(^|[\s(\-\/])(\p{Ll})/u', fn($aM) => $aM[1] . mb_strtoupper($aM[2]), $sHeadsign);
    }

    // «L1 - Zaisa-ospitalea», de la línea L1 -> «Zaisa-ospitalea»: la app ya enseña el código delante del nombre. Un
    // nombre que es solo el código se queda como está.
    public static function withoutCode(string $sName, string $sCode): string
    {
        if ($sCode === '') {
            return $sName;
        }
        $sWithout = (string)preg_replace('/^' . preg_quote($sCode, '/') . '\s*-\s*/iu', '', $sName);
        if ($sWithout === '') {
            return $sName;
        }
        return $sWithout;
    }

    // El código que se enseña de una línea: con gtfs.line_code_pattern en la ficha de la red, lo que captura
    // («NAV002L322» -> «322»). Si no casa, el del operador.
    public static function lineCode(string $sCode, string|null $sPattern): string
    {
        if ($sPattern !== null && preg_match($sPattern, $sCode, $aMatch)) {
            return $aMatch[1];
        }
        return $sCode;
    }

    // «Uk01-azkoitia>azpeitia>zestoa» -> «Azkoitia - Azpeitia - Zestoa»: sin el código delante y con mayúscula inicial
    // (y tras «letra + -», como en «San Juan-Artia»).
    public static function tidyRouteName(string $sName, string $sCode): string
    {
        $aParts = array_map('trim', explode('>', self::withoutCode($sName, $sCode)));
        $aParts = array_map(function ($sPart) {
            if ($sPart === mb_strtolower($sPart)) {
                return mb_convert_case($sPart, MB_CASE_TITLE);
            }
            return self::capitalAfterHyphen(mb_strtoupper(mb_substr($sPart, 0, 1)) . mb_substr($sPart, 1));
        }, $aParts);
        return implode(' - ', array_filter($aParts, fn($sPart) => $sPart !== ''));
    }

    // «San Juan-artia» -> «San Juan-Artia», «Fermín Calbetón-guilló» -> «Fermín Calbetón-Guilló»: mayúscula en la
    // minúscula que va justo detrás de «letra + -». Nada más: ni tras un espacio ni en «N-634» o «Irun - Behobia».
    // Con $aOnly, solo en esos nombres, escritos como van («Lasarte-Oria»).
    public static function capitalAfterHyphen(string $sName, array $aOnly = []): string
    {
        if ($aOnly !== []) {
            return str_ireplace($aOnly, $aOnly, $sName);
        }
        return (string)preg_replace_callback('/(?<=\p{L}-)\p{Ll}/u', fn($aM) => mb_strtoupper($aM[0]), $sName);
    }

    /*
     * Con gtfs.capital_after_hyphen en la ficha de la red (Irunbus), capitalAfterHyphen en los nombres de línea y de
     * parada y en los rótulos de los viajes. No va en todas las redes: «Cambo-les-Bains» (SNCF) o «Sasoeta-ko»
     * (Lasarte) están bien escritos; en Lasarte, solo en el nombre del pueblo ($aOnly).
     */
    public static function withCapitalAfterHyphen(array $aRoutes, array $aStops, array $aTrips, array $aOnly = []): array
    {
        foreach ($aRoutes as &$aRoute) {
            $aRoute['name'] = self::capitalAfterHyphen($aRoute['name'], $aOnly);
        }
        unset($aRoute);
        foreach ($aStops as &$aStop) {
            $aStop['name'] = self::capitalAfterHyphen($aStop['name'], $aOnly);
        }
        unset($aStop);
        foreach ($aTrips as &$aTrip) {
            $aTrip['headsign'] = self::capitalAfterHyphen($aTrip['headsign'], $aOnly);
        }
        unset($aTrip);
        return [$aRoutes, $aStops, $aTrips];
    }

    // La cabecera de un CSV, sin espacios ni la marca BOM que algunos ficheros llevan al principio; [] si está vacío.
    public static function readCsvHeader($Stream): array
    {
        $aHeader = fgetcsv($Stream, 0, ',', '"', '');
        if ($aHeader === false || $aHeader === [null]) {
            return [];
        }
        $aHeader = array_map('trim', $aHeader);
        $aHeader[0] = preg_replace('/^\xEF\xBB\xBF/', '', $aHeader[0]);
        return $aHeader;
    }

    public static function readCsv(ZipArchive $Zip, string $sName, bool $bRequired = true): Generator
    {
        $Stream = $Zip->getStream($sName);
        if ($Stream === false) {
            if ($bRequired) {
                throw new RuntimeException("Could not open $sName from zip");
            }
            return;
        }
        $aHeader = self::readCsvHeader($Stream);
        if ($aHeader === []) {
            fclose($Stream);
            if ($bRequired) {
                throw new RuntimeException("$sName está vacío");
            }
            fwrite(STDERR, "AVISO: $sName está vacío: como si no estuviera\n");
            return;
        }
        $iDropped = 0;
        $iRows = 0;
        while (($aRow = fgetcsv($Stream, 0, ',', '"', '')) !== false) {
            if ($aRow === null || $aRow === [null]) {
                continue;
            }
            $iRows++;
            $aRow = self::fitRow($aRow, count($aHeader));
            if ($aRow === null) {
                $iDropped++;
                continue;
            }
            yield array_combine($aHeader, array_map('trim', $aRow));
        }
        fclose($Stream);
        self::reportDropped($sName, $iDropped, $iRows);
    }

    // Una fila con columnas vacías de más (una coma al final, típica de las exportaciones a mano) vale recortada; con
    // cualquier otro número de columnas no se sabe qué valor va en cada una: null.
    public static function fitRow(array $aRow, int $iColumns): array|null
    {
        if (count($aRow) > $iColumns && trim(implode('', array_slice($aRow, $iColumns))) === '') {
            $aRow = array_slice($aRow, 0, $iColumns);
        }
        if (count($aRow) !== $iColumns) {
            return null;
        }
        return $aRow;
    }

    // Las filas descuadradas no se pierden en silencio: siempre un aviso en el registro, y en los ficheros de los que
    // salen los viajes, sus paradas y sus días la construcción se para si son más del 0,1 % (un fichero roto). Una
    // suelta no para el despliegue de todas las redes.
    public const STRICT_FILES = ['stop_times.txt', 'trips.txt', 'calendar.txt', 'calendar_dates.txt'];
    public const MAX_DROPPED_SHARE = 0.001;

    // Un paso a una parada que stops.txt no define (casi siempre, su fila viene rota en el origen) no se puede mostrar:
    // se quita del viaje con un aviso. Se para si son más del 2 % de las paradas distintas (un stops.txt cortado), no
    // por los pasos: unas pocas paradas rotas en una línea muy usada suman más del 0,1 % de los pasos.
    public const MAX_UNKNOWN_STOPS_SHARE = 0.02;

    public static function reportUnknownStops(array $aUnknown, int $iRows, int $iKnownStops): void
    {
        $iUnknown = array_sum($aUnknown);
        if ($iUnknown === 0) {
            return;
        }
        arsort($aUnknown);
        $aTop = array_slice($aUnknown, 0, 5, true);
        $sTop = implode(', ', array_map(fn($sId, $iCount) => "$sId: $iCount", array_keys($aTop), $aTop));
        $sMessage = "stop_times.txt: $iUnknown de $iRows pasos a " . count($aUnknown) . " paradas que stops.txt no define ($sTop)";
        if (count($aUnknown) > self::MAX_UNKNOWN_STOPS_SHARE * ($iKnownStops + count($aUnknown))) {
            throw new RuntimeException($sMessage . '. Build abortado.');
        }
        fwrite(STDERR, "AVISO: $sMessage (quitados de sus viajes)\n");
    }

    public static function reportDropped(string $sName, int $iDropped, int $iRows): void
    {
        if ($iDropped === 0) {
            return;
        }
        $sMessage = "$sName: $iDropped de $iRows filas con un número de columnas distinto del de la cabecera";
        if (in_array($sName, self::STRICT_FILES, true) && $iDropped > self::MAX_DROPPED_SHARE * $iRows) {
            throw new RuntimeException($sMessage . '. Build abortado.');
        }
        fwrite(STDERR, "AVISO: $sMessage (descartadas)\n");
    }

    public static function gtfsColor(string|null $sValue): string|null
    {
        $sValue = strtoupper(ltrim(trim((string)$sValue), '#'));
        if (!preg_match('/^[0-9A-F]{6}$/', $sValue)) {
            return null;
        }
        return '#' . $sValue;
    }

    // El día del fichero más nuevo del zip (cuando lo exportó el operador; null si no lo dice): no es el día de la
    // compilación, así que dice lo vieja que es una copia de respaldo.
    public static function zipDate(ZipArchive $Zip): string|null
    {
        $iNewest = 0;
        for ($iIndex = 0; $iIndex < $Zip->numFiles; $iIndex++) {
            $iNewest = max($iNewest, (int)($Zip->statIndex($iIndex)['mtime'] ?? 0));
        }
        if ($iNewest === 0) {
            return null;
        }
        return date('Y-m-d', $iNewest);
    }

    public static function gtfsDateToIso(string $sYmd): string
    {
        return substr($sYmd, 0, 4) . '-' . substr($sYmd, 4, 2) . '-' . substr($sYmd, 6, 2);
    }

    public static function loadRoutes(ZipArchive $Zip, string|null $sExpectedAgencyId, array|null $aRouteIdPrefixes = null, string|null $sCodePattern = null): array
    {
        $aRoutes = [];
        foreach (self::readCsv($Zip, 'routes.txt') as $aRow) {
            $sAgencyId = '';
            if (isset($aRow['agency_id'])) {
                $sAgencyId = $aRow['agency_id'];
            }
            if ($sExpectedAgencyId !== null && $sAgencyId !== $sExpectedAgencyId) {
                fwrite(STDERR, "  WARNING: skipping route {$aRow['route_id']} with unexpected agency_id \"{$aRow['agency_id']}\"\n");
                continue;
            }
            if ($aRouteIdPrefixes !== null) {
                $bMatchesPrefix = false;
                foreach ($aRouteIdPrefixes as $sPrefix) {
                    if (str_starts_with($aRow['route_id'], $sPrefix)) {
                        $bMatchesPrefix = true;
                        break;
                    }
                }
                if (!$bMatchesPrefix) {
                    continue;
                }
            }
            $sRouteId = $aRow['route_id'];
            $sCode = $aRow['route_short_name'];
            if ($sCode === '') {
                $sCode = $aRow['route_id'];
            }
            $sName = trim(preg_replace('/ {2,}/', ' ', $aRow['route_long_name']));
            $sShownCode = self::lineCode($sCode, $sCodePattern);
            if ($sShownCode !== $sCode) {
                $sName = trim(str_replace($sCode, '', $sName));
            }
            $aRoutes[$sRouteId] = [
                'code' => $sShownCode,
                'name' => self::withoutCode($sName, $aRow['route_short_name']),
                // Colores del operador (route_color / route_text_color) para el mapa de la red; null si no los publica.
                'color' => self::gtfsColor($aRow['route_color'] ?? null),
                'textColor' => self::gtfsColor($aRow['route_text_color'] ?? null),
            ];
        }
        return $aRoutes;
    }

    public static function realStopRows(ZipArchive $Zip): Generator
    {
        foreach (self::readCsv($Zip, 'stops.txt') as $aRow) {
            $sLocationType = '';
            if (isset($aRow['location_type'])) {
                $sLocationType = $aRow['location_type'];
            }
            if ($sLocationType !== '' && $sLocationType !== '0') {
                continue;
            }
            yield $aRow;
        }
    }

    public static function loadStopsRenfe(ZipArchive $Zip): array
    {
        $aStops = [];
        foreach (self::realStopRows($Zip) as $aRow) {
            $aStops[$aRow['stop_id']] = [
                'name' => $aRow['stop_name'],
                'lat' => (float)$aRow['stop_lat'],
                'lon' => (float)$aRow['stop_lon'],
            ];
        }
        return $aStops;
    }

    public static function loadStopsBus(ZipArchive $Zip): array
    {
        $aStops = [];
        foreach (self::realStopRows($Zip) as $aRow) {
            $sId = $aRow['stop_id'];
            $sName = $aRow['stop_name'];
            $sStripped = preg_replace('/\s*\(' . preg_quote((string)$sId, '/') . '\)$/', '', $sName);
            if ($sStripped === $sName && is_numeric($sId)) {
                fwrite(STDERR, "  WARNING: stop $sId name \"$sName\" lacked the expected trailing \"($sId)\" suffix\n");
            } else {
                $sName = $sStripped;
            }

            $aStops[$sId] = [
                'name' => $sName,
                'lat' => (float)$aRow['stop_lat'],
                'lon' => (float)$aRow['stop_lon'],
            ];
        }
        return $aStops;
    }

    public static function loadStopsMetro(ZipArchive $Zip): array
    {
        $aStops = [];
        foreach (self::realStopRows($Zip) as $aRow) {
            $sId = self::stripFloatIdSuffix($aRow['stop_id']);
            $aStops[$sId] = [
                'name' => $aRow['stop_name'],
                'lat' => (float)$aRow['stop_lat'],
                'lon' => (float)$aRow['stop_lon'],
            ];
        }
        return $aStops;
    }

    public static function loadStopsEuskotren(ZipArchive $Zip): array
    {
        $aStations = [];
        $aQuaysByParent = [];

        foreach (self::readCsv($Zip, 'stops.txt') as $aRow) {
            $sLocationType = '';
            if (isset($aRow['location_type'])) {
                $sLocationType = $aRow['location_type'];
            }

            if ($sLocationType === '1') {
                $aStations[$aRow['stop_id']] = [
                    'name' => $aRow['stop_name'],
                    'lat' => (float)$aRow['stop_lat'],
                    'lon' => (float)$aRow['stop_lon'],
                ];
                continue;
            }

            if ($sLocationType === '0') {
                $sParentId = '';
                if (isset($aRow['parent_station'])) {
                    $sParentId = $aRow['parent_station'];
                }
                if ($sParentId !== '') {
                    $aQuaysByParent[$sParentId][] = $aRow;
                }
            }
        }

        $aStops = $aStations;
        foreach ($aQuaysByParent as $sParentId => $aQuays) {
            if (!isset($aStations[$sParentId])) {
                continue;
            }

            usort($aQuays, fn($aA, $aB) => $aA['stop_id'] <=> $aB['stop_id']);

            $iIndex = 1;
            foreach ($aQuays as $aQuay) {
                $sLabel = 'Andén ' . $iIndex;
                if (preg_match('/_Q(\d+):$/', $aQuay['stop_id'], $aM)) {
                    $sLabel = 'Andén ' . $aM[1];
                }
                $aStops[$aQuay['stop_id']] = [
                    'name' => $aStations[$sParentId]['name'],
                    'lat' => (float)$aQuay['stop_lat'],
                    'lon' => (float)$aQuay['stop_lon'],
                    'stationId' => $sParentId,
                    'platformLabel' => $sLabel,
                ];
                $iIndex++;
            }
        }

        return $aStops;
    }

    // 1 y 2 de GTFS tal cual; vacío, 0 o cualquier otra cosa es «sin dato».
    public static function wheelchairValue(string|null $sValue): int
    {
        $iValue = (int)$sValue;
        if ($iValue === self::WHEELCHAIR_YES || $iValue === self::WHEELCHAIR_NO) {
            return $iValue;
        }
        return self::WHEELCHAIR_UNKNOWN;
    }

    // Un viaje hecho de varios del GTFS: accesible si lo son todos, no accesible si uno no lo es, y si no, sin dato.
    public static function mergedWheelchair(array $aValues): int
    {
        if (in_array(self::WHEELCHAIR_NO, $aValues, true)) {
            return self::WHEELCHAIR_NO;
        }
        if (array_unique($aValues) === [self::WHEELCHAIR_YES]) {
            return self::WHEELCHAIR_YES;
        }
        return self::WHEELCHAIR_UNKNOWN;
    }

    // wheelchair_boarding de cada parada de stops.txt; como manda GTFS, un andén sin dato toma el de su estación.
    public static function stopWheelchair(ZipArchive $Zip): array
    {
        $aOwn = [];
        $aParent = [];
        foreach (self::readCsv($Zip, 'stops.txt') as $aRow) {
            $sId = self::stripFloatIdSuffix($aRow['stop_id']);
            $aOwn[$sId] = self::wheelchairValue($aRow['wheelchair_boarding'] ?? null);
            $aParent[$sId] = self::stripFloatIdSuffix($aRow['parent_station'] ?? '');
        }
        $aValues = $aOwn;
        foreach ($aOwn as $sId => $iValue) {
            if ($iValue === self::WHEELCHAIR_UNKNOWN && isset($aOwn[$aParent[$sId]])) {
                $aValues[$sId] = $aOwn[$aParent[$sId]];
            }
        }
        return $aValues;
    }

    // Las paradas de un cargador con su wheelchair_boarding (stopWheelchair).
    public static function withWheelchair(ZipArchive $Zip, array $aStops): array
    {
        $aValues = self::stopWheelchair($Zip);
        foreach ($aStops as $Id => $aStop) {
            $aStops[$Id]['wheelchair'] = $aValues[self::stripFloatIdSuffix((string)$Id)] ?? self::WHEELCHAIR_UNKNOWN;
        }
        return $aStops;
    }

    // 1, 2 y 3 de GTFS tal cual; vacío, 0 o cualquier otra cosa es que se sube con normalidad.
    public static function pickupValue(string|null $sValue): int
    {
        $iValue = (int)$sValue;
        if (in_array($iValue, [self::PICKUP_NONE, self::PICKUP_AGENCY, self::PICKUP_DRIVER], true)) {
            return $iValue;
        }
        return self::PICKUP_REGULAR;
    }

    // booking_rules.txt: cómo se reserva una parada a demanda, [id => regla] con lo que enseña la app (la web para
    // reservar o, si no, la de información). El mensaje es el de la subida (pickup_message): message es el de subir y
    // bajar a demanda, y hay quien pone ahí el nombre del calendario («Laborable»). Sin el archivo, [].
    public static function loadBookingRules(ZipArchive $Zip): array
    {
        $aRules = [];
        foreach (self::readCsv($Zip, 'booking_rules.txt', false) as $aRow) {
            $sLastTime = null;
            if (preg_match('/^(\d{1,2}):(\d{2})/', $aRow['prior_notice_last_time'] ?? '', $aMatch)) {
                $sLastTime = sprintf('%02d:%s', (int)$aMatch[1], $aMatch[2]);
            }
            $aRules[$aRow['booking_rule_id']] = [
                'type' => self::intOrNull($aRow['booking_type'] ?? ''),
                'lastDay' => self::intOrNull($aRow['prior_notice_last_day'] ?? ''),
                'lastTime' => $sLastTime,
                'noticeMinutes' => self::intOrNull($aRow['prior_notice_duration_min'] ?? ''),
                'phone' => self::firstText([$aRow['phone_number'] ?? '']),
                'url' => self::firstText([$aRow['booking_url'] ?? '', $aRow['info_url'] ?? '']),
                'message' => self::firstText([$aRow['pickup_message'] ?? '']),
            ];
        }
        return $aRules;
    }

    // La regla de reserva de un paso a demanda (pickup_type 2 o 3), o null si no es a demanda o el GTFS no la trae.
    public static function pickupRule(array $aRow, array $aBookingRules): array|null
    {
        if (!in_array($aRow['pickupType'] ?? self::PICKUP_REGULAR, [self::PICKUP_AGENCY, self::PICKUP_DRIVER], true)) {
            return null;
        }
        return $aBookingRules[$aRow['bookingRuleId'] ?? ''] ?? null;
    }

    private static function intOrNull(string $sValue): int|null
    {
        if (!is_numeric($sValue)) {
            return null;
        }
        return (int)$sValue;
    }

    // El primero de los textos que no está vacío, o null. Si no viene en UTF-8, como manda el GTFS, se lee como el de
    // Windows: «Línea» y no unos signos raros en la app.
    private static function firstText(array $aValues): string|null
    {
        foreach ($aValues as $sValue) {
            if (trim($sValue) === '') {
                continue;
            }
            if (!mb_check_encoding($sValue, 'UTF-8')) {
                $sValue = mb_convert_encoding($sValue, 'UTF-8', 'Windows-1252');
            }
            return trim($sValue);
        }
        return null;
    }

    public static function headsignByPattern(string $sPattern, string $sHeadsign): string
    {
        if (preg_match($sPattern, $sHeadsign, $aMatch)) {
            return trim($aMatch[1]);
        }
        return '';
    }

    // Con $sHeadsignPattern, el destino es su primer grupo (Bilbobus pone «PT-Semana / (PLAZA BIRIBILA)»); el rótulo que no
    // encaja se deja vacío y el viaje va hacia su última parada.
    public static function loadTrips(ZipArchive $Zip, string|null $sHeadsignPattern = null): array
    {
        $aTrips = [];
        foreach (self::readCsv($Zip, 'trips.txt') as $aRow) {
            $sTripId = $aRow['trip_id'];
            $sTripNumber = null;
            if (preg_match('/^trp_[A-Za-z]*\d+_(\d+)_/', $sTripId, $aM)) {
                $sTripNumber = $aM[1];
            }
            $sHeadsign = '';
            if (isset($aRow['trip_headsign'])) {
                $sHeadsign = $aRow['trip_headsign'];
            }
            if ($sHeadsignPattern !== null) {
                $sHeadsign = self::headsignByPattern($sHeadsignPattern, $sHeadsign);
            }
            $sShapeId = null;
            if (isset($aRow['shape_id']) && $aRow['shape_id'] !== '') {
                $sShapeId = $aRow['shape_id'];
            }
            $aTrips[$sTripId] = [
                'routeId' => (string)$aRow['route_id'],
                'serviceId' => $aRow['service_id'],
                'headsign' => $sHeadsign,
                'tripNumber' => $sTripNumber,
                'shapeId' => $sShapeId,
                'wheelchair' => self::wheelchairValue($aRow['wheelchair_accessible'] ?? null),
            ];
        }
        // Un viaje por frecuencia (frequencies.txt) es la plantilla de todos los que salen con él: va uno por salida,
        // con los datos de la plantilla, y la plantilla sola no.
        foreach (self::loadFrequencies($Zip) as $sTripId => $aDepartures) {
            if (!isset($aTrips[$sTripId])) {
                continue;
            }
            foreach ($aDepartures as $iDeparture) {
                $aTrips[self::frequencyTripId((string)$sTripId, $iDeparture)] = $aTrips[$sTripId];
            }
            unset($aTrips[$sTripId]);
        }
        return $aTrips;
    }

    // frequencies.txt: viaje plantilla => la hora (segundos desde medianoche) de cada salida desde su primera parada,
    // de start_time cada headway_secs mientras no llegue a end_time (como dice GTFS: end_time no tiene salida). Con
    // exact_times 0 (cada tantos minutos, sin horas fijas) también: la app enseña esas horas. Sin el archivo, [].
    public static function loadFrequencies(ZipArchive $Zip): array
    {
        $aDepartures = [];
        foreach (self::readCsv($Zip, 'frequencies.txt', false) as $aRow) {
            $iEnd = self::timeToSeconds($aRow['end_time']);
            $iHeadway = (int)$aRow['headway_secs'];
            if ($iHeadway <= 0) {
                continue;
            }
            for ($iTime = self::timeToSeconds($aRow['start_time']); $iTime < $iEnd; $iTime += $iHeadway) {
                $aDepartures[$aRow['trip_id']][$iTime] = true;
            }
        }
        foreach ($aDepartures as $sTripId => $aTimes) {
            ksort($aTimes);
            $aDepartures[$sTripId] = array_keys($aTimes);
        }
        return $aDepartures;
    }

    // El id de cada viaje que sale de una plantilla de frequencies.txt: el de la plantilla y su hora de salida
    // («402_0510»; con segundos si los tiene, «402_051030»).
    public static function frequencyTripId(string $sTripId, int $iDeparture): string
    {
        $sId = sprintf('%s_%02d%02d', $sTripId, intdiv($iDeparture, 3600), intdiv($iDeparture % 3600, 60));
        if ($iDeparture % 60 !== 0) {
            $sId .= sprintf('%02d', $iDeparture % 60);
        }
        return $sId;
    }

    public static function stripFloatIdSuffix(string $sId): string
    {
        return preg_replace('/\.0$/', '', $sId);
    }

    public static function streamStopTimesByTrip(ZipArchive $Zip, array|null $aKnownStops = null): Generator
    {
        $Stream = $Zip->getStream('stop_times.txt');
        if ($Stream === false) {
            fwrite(STDERR, "Could not open stop_times.txt stream\n");
            exit(1);
        }
        $aHeader = self::readCsvHeader($Stream);

        $aByTrip = [];

        $iDropped = 0;
        $iRows = 0;
        $aUnknownStops = [];
        while (($aRow = fgetcsv($Stream, 0, ',', '"', '')) !== false) {
            if ($aRow === null || $aRow === [null]) {
                continue;
            }
            $iRows++;
            $aRow = self::fitRow($aRow, count($aHeader));
            if ($aRow === null) {
                $iDropped++;
                continue;
            }
            $aAssoc = array_combine($aHeader, array_map('trim', $aRow));
            $sTripId = $aAssoc['trip_id'];
            $sStopId = self::stripFloatIdSuffix($aAssoc['stop_id']);
            if ($aKnownStops !== null && !isset($aKnownStops[$sStopId])) {
                $aUnknownStops[$sStopId] = ($aUnknownStops[$sStopId] ?? 0) + 1;
                continue;
            }

            $iArrival = null;
            if ($aAssoc['arrival_time'] !== '') {
                $iArrival = self::timeToSeconds($aAssoc['arrival_time']);
            }
            $iDeparture = $iArrival;
            if ($aAssoc['departure_time'] !== '') {
                $iDeparture = self::timeToSeconds($aAssoc['departure_time']);
            }
            if ($iArrival === null) {
                $iArrival = $iDeparture;
            }
            $dDistance = null;
            if (isset($aAssoc['shape_dist_traveled']) && $aAssoc['shape_dist_traveled'] !== '') {
                $dDistance = (float)$aAssoc['shape_dist_traveled'];
            }

            $aByTrip[$sTripId][] = [
                'seqOrder' => (int)$aAssoc['stop_sequence'],
                'stopId' => $sStopId,
                'arrival' => $iArrival,
                'departure' => $iDeparture,
                'distance' => $dDistance,
                'pickupType' => self::pickupValue($aAssoc['pickup_type'] ?? null),
                'bookingRuleId' => $aAssoc['pickup_booking_rule_id'] ?? '',
            ];
        }
        fclose($Stream);
        self::reportDropped('stop_times.txt', $iDropped, $iRows);
        self::reportUnknownStops($aUnknownStops, $iRows, count($aKnownStops ?? []));

        $aFrequencies = self::loadFrequencies($Zip);
        foreach ($aByTrip as $sTripId => $aBuffer) {
            $aBuffer = self::withoutDayJumps($aBuffer);
            unset($aByTrip[$sTripId]);
            if (!isset($aFrequencies[$sTripId])) {
                yield $sTripId => $aBuffer;
                continue;
            }
            // Las horas de la plantilla valen por lo que duran sus tramos: cada salida las corre hasta su hora.
            $iTemplateStart = $aBuffer[0]['departure'] ?? $aBuffer[0]['arrival'] ?? 0;
            foreach ($aFrequencies[$sTripId] as $iDeparture) {
                yield self::frequencyTripId((string)$sTripId, $iDeparture) => self::shiftedTimes($aBuffer, $iDeparture - $iTemplateStart);
            }
        }
    }

    // Las filas de un viaje con todas sus horas corridas $iShift segundos (las que no tienen hora siguen sin ella).
    public static function shiftedTimes(array $aBuffer, int $iShift): array
    {
        foreach ($aBuffer as &$aRow) {
            foreach (['arrival', 'departure'] as $sKey) {
                if ($aRow[$sKey] !== null) {
                    $aRow[$sKey] += $iShift;
                }
            }
        }
        unset($aRow);
        return $aBuffer;
    }

    // Una hora que salta más de 12 horas sobre la parada anterior es la del día siguiente mal escrita: Bilbobus pone
    // «24:23» en la última parada de un búho que sale a las 00:00. Se le quitan las 24 horas.
    public static function withoutDayJumps(array $aBuffer): array
    {
        usort($aBuffer, fn($aA, $aB) => $aA['seqOrder'] <=> $aB['seqOrder']);
        $iPrevious = null;
        foreach ($aBuffer as &$aRow) {
            foreach (['arrival', 'departure'] as $sKey) {
                if ($aRow[$sKey] !== null && $iPrevious !== null && $aRow[$sKey] - $iPrevious > 12 * 3600) {
                    $aRow[$sKey] -= 86400;
                }
            }
            if ($aRow['departure'] !== null) {
                $iPrevious = $aRow['departure'];
            }
        }
        unset($aRow);
        return $aBuffer;
    }

    // Un tramo de 5 minutos o más a menos de 10 km/h no es de un autobús (Lurraldebus: 850 m en 16 minutos). Se deja
    // a 20 km/h y las paradas siguientes se adelantan lo mismo; la espera en la parada no se toca. Filas: arrival,
    // departure y distance (metros sobre el trazado).
    public static function withoutInflatedSegments(array $aBuffer): array
    {
        $iSaved = 0;
        $aPrevious = null;
        foreach ($aBuffer as &$aRow) {
            $iDwell = $aRow['departure'] - $aRow['arrival'];
            $aRow['arrival'] -= $iSaved;
            if ($aPrevious !== null) {
                $iExcess = self::inflatedSeconds($aPrevious, $aRow);
                $aRow['arrival'] -= $iExcess;
                $iSaved += $iExcess;
            }
            $aRow['departure'] = $aRow['arrival'] + $iDwell;
            $aPrevious = $aRow;
        }
        unset($aRow);
        return $aBuffer;
    }

    // Los segundos que sobran entre la salida de $aFrom y la llegada a $aTo, o 0 si el tramo es normal o sin distancia.
    private static function inflatedSeconds(array $aFrom, array $aTo): int
    {
        if ($aFrom['distance'] === null || $aTo['distance'] === null || $aTo['distance'] <= $aFrom['distance']) {
            return 0;
        }
        $iSeconds = $aTo['arrival'] - $aFrom['departure'];
        $dMeters = $aTo['distance'] - $aFrom['distance'];
        if ($iSeconds < self::SLOW_SEGMENT_SECONDS || $dMeters / $iSeconds * 3.6 >= self::SLOW_SEGMENT_KMH) {
            return 0;
        }
        return $iSeconds - (int)round($dMeters / (self::REPAIRED_SEGMENT_KMH / 3.6));
    }

    public static function timeToSeconds(string $sHms): int
    {
        [$iH, $iM, $iS] = array_map('intval', explode(':', $sHms));
        return $iH * 3600 + $iM * 60 + $iS;
    }

    public static function loadFeedInfo(ZipArchive $Zip): array
    {
        if ($Zip->locateName('feed_info.txt') === false) {
            return [];
        }
        foreach (self::readCsv($Zip, 'feed_info.txt') as $aRow) {
            $sFeedVersion = '';
            if (isset($aRow['feed_version'])) {
                $sFeedVersion = $aRow['feed_version'];
            }
            $sFeedStartDate = '';
            if (isset($aRow['feed_start_date'])) {
                $sFeedStartDate = $aRow['feed_start_date'];
            }
            $sFeedEndDate = '';
            if (isset($aRow['feed_end_date'])) {
                $sFeedEndDate = $aRow['feed_end_date'];
            }
            return [
                'feed_version' => $sFeedVersion,
                'feed_start_date' => $sFeedStartDate,
                'feed_end_date' => $sFeedEndDate,
            ];
        }
        return [];
    }
}
