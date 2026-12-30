<?php
// Descarga del GTFS de cada red y unión de los GTFS de varios operadores en uno. Lo usa build-database.php.

declare(strict_types=1);

namespace Build;

use ZipArchive;

require_once __DIR__ . '/trimmed.php';

class Download
{
    // De dónde salió el último GTFS bajado: «fallback» si la fuente principal falló y se usó la de respaldo.
    public static string $sLastSource = 'primary';
    // GTFS completos que están en el repositorio, para las redes cuya copia guardada ya era un recorte (Build\Trimmed).
    public static string $sCompleteDir = __DIR__ . '/../gtfs-completos';

    // Intentos por fuente y espera antes de cada reintento: una caída de unos segundos (los 500 del NAP, una descarga
    // cortada) ya no deja la red sin reconstruir. Con BIDE_DOWNLOAD_WAIT (segundos) la espera es esa (las pruebas, 0).
    private const ATTEMPTS = 3;
    private const WAITS = [15, 45];
    // Las copias de lo bajado que esperan a que la base se construya (confirmCopies): [ruta temporal => la buena].
    private static array $aPending = [];

    /*
     * $sSavedName: el nombre de su copia guardada (la red, o «red-fuente» en las que juntan varios GTFS).
     * Cada GTFS con el que se construye la base se copia tal cual a BIDE_GTFS_NUEVOS, y el despliegue lo sube a la
     * release «gtfs-guardados». Si un día no responde ni la fuente ni su respaldo, se usa la última copia guardada (la
     * baja el despliegue a BIDE_GTFS_GUARDADOS): es el fichero exacto que publicó el operador, y si es tan viejo
     * que ya no trae viajes en los próximos días, build-database.php lo rechaza como a cualquier otro. También se usa
     * si lo de hoy es un recorte de ella (fullOf). Con BIDE_SOLO_GUARDADOS=1 no se baja nada y se va a ella: lo pide el
     * despliegue si con lo de hoy no sale la base.
     */
    public static function resolveZipPath(string $sSource, ?string $sFallbackSource = null, ?string $sSavedName = null): string
    {
        if (getenv('BIDE_SOLO_GUARDADOS') === '1') {
            $sSaved = self::savedCopy($sSavedName);
            if ($sSaved === null) {
                fwrite(STDERR, "No hay copia guardada de $sSavedName\n");
                exit(1);
            }
            self::$sLastSource = 'saved';
            fwrite(STDERR, "AVISO: $sSavedName: lo que publica hoy no sirve (vacío, caducado o roto); se usa su copia guardada del GTFS\n");
            return $sSaved;
        }
        if (preg_match('#^(https?|ftp)://#i', $sSource)) {
            echo "  -> Downloading from primary source: $sSource\n";
            [$bOk, $sResult] = self::fetchWithRetries($sSource);
            if ($bOk) {
                self::$sLastSource = 'primary';
                self::notePrimary($sResult, $sSavedName);
                return self::fullOf($sResult, $sSavedName);
            }

            fwrite(STDERR, "  -> Primary download failed: $sResult\n");

            if ($sFallbackSource && preg_match('#^(https?|ftp)://#i', $sFallbackSource)) {
                echo "  -> Trying backdoor fallback source: $sFallbackSource\n";
                [$bFallbackOk, $sFallbackResult] = self::fetchWithRetries($sFallbackSource);
                if ($bFallbackOk) {
                    self::$sLastSource = 'fallback';
                    return self::fullOf($sFallbackResult, $sSavedName);
                }
                fwrite(STDERR, "  -> Fallback download failed: $sFallbackResult\n");
            }

            // Del NAP, su enlace directo: el mismo fichero en su almacén (S3), firmado para 15 minutos, así que se pide en
            // el momento. Sirve cuando falla la descarga por su API (los 500 del NAP); Villavesas solo está en el NAP.
            $sNapLink = self::napLink($sSource);
            if ($sNapLink !== null) {
                echo "  -> Trying the NAP direct link\n";
                [$bLinkOk, $sLinkResult] = self::fetchWithRetries($sNapLink);
                if ($bLinkOk) {
                    self::$sLastSource = 'nap-link';
                    return self::fullOf($sLinkResult, $sSavedName);
                }
                fwrite(STDERR, "  -> NAP direct link failed: $sLinkResult\n");
            }

            $sSaved = self::savedCopy($sSavedName);
            if ($sSaved !== null) {
                self::$sLastSource = 'saved';
                fwrite(STDERR, "AVISO: $sSavedName: no responde ni la fuente ni su respaldo; se usa su copia guardada del GTFS\n");
                return $sSaved;
            }

            exit(1);
        }

        if (!file_exists($sSource)) {
            fwrite(STDERR, "Source file not found: $sSource\n");
            exit(1);
        }
        return $sSource;
    }

    // Lo bajado hoy, que se copia para guardarlo; o, si es un recorte de la copia guardada (Build\Trimmed), esa copia,
    // que sigue guardada: con el recorte, los días que le faltan se quedaban sin salidas.
    private static function fullOf(string $sPath, ?string $sSavedName): string
    {
        $sSaved = self::savedPath($sSavedName);
        $aMissing = [];
        if ($sSaved !== null) {
            $aMissing = Trimmed::missingWeekdays($sPath, $sSaved);
        }
        if ($aMissing === []) {
            self::keepCopy($sPath, $sSavedName);
            return $sPath;
        }
        self::$sLastSource = 'saved';
        fwrite(STDERR, "AVISO: $sSavedName: lo que publica hoy es un recorte (le falta: " . implode(', ', $aMissing) . "); se usa su copia guardada del GTFS\n");
        return self::workingCopy($sSaved);
    }

    // El enlace directo de un fichero del NAP («…/api/Fichero/download/1177» -> «…/downloadLink/1177»), o null si la
    // fuente no es del NAP o el NAP no lo da («Archivo no encontrado» en los que el NAP no aloja).
    private static function napLink(string $sSource): string|null
    {
        if (!preg_match('#^(https?://[^/]+/api/Fichero/)download/(\d+)$#', $sSource, $aM)) {
            return null;
        }
        $Ch = curl_init($aM[1] . 'downloadLink/' . $aM[2]);
        $aHeaders = [];
        $sNapKey = getenv('NAP_API_KEY');
        if ($sNapKey) {
            $aHeaders[] = 'ApiKey: ' . $sNapKey;
        }
        curl_setopt_array($Ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 30, CURLOPT_TIMEOUT => 60, CURLOPT_HTTPHEADER => $aHeaders]);
        $sBody = (string)curl_exec($Ch);
        if (!preg_match('#https?://[^"\s]+#', $sBody, $aLink)) {
            return null;
        }
        return stripslashes($aLink[0]);
    }

    // Deja una copia exacta del GTFS recién bajado en BIDE_GTFS_NUEVOS, para guardarla (si se pide). Con «.pendiente»
    // hasta que la base salga bien: un GTFS vacío o caducado no puede sustituir a la última copia buena.
    private static function keepCopy(string $sPath, ?string $sSavedName): void
    {
        $sDir = getenv('BIDE_GTFS_NUEVOS');
        if ($sSavedName === null || $sDir === false || $sDir === '' || !is_dir($sDir)) {
            return;
        }
        $sCopy = $sDir . '/' . $sSavedName . '.zip';
        if (copy($sPath, $sCopy . '.pendiente')) {
            self::$aPending[$sCopy . '.pendiente'] = $sCopy;
        }
    }

    // La base ha salido bien con lo que se ha bajado: sus copias, a guardar.
    public static function confirmCopies(): void
    {
        foreach (self::$aPending as $sWaiting => $sCopy) {
            rename($sWaiting, $sCopy);
        }
        self::$aPending = [];
    }

    // Apunta la huella (sha256) de lo que dio la fuente principal en BIDE_GTFS_NUEVOS/principales.tsv. El despliegue las
    // junta en principales.json (release «gtfs-guardados») y scripts/check-sources.php reconoce con ellas un respaldo
    // que copia con retraso (el de Renfe en MoveUskadi, un día después).
    private static function notePrimary(string $sPath, ?string $sSavedName): void
    {
        $sDir = getenv('BIDE_GTFS_NUEVOS');
        if ($sSavedName === null || $sDir === false || $sDir === '' || !is_dir($sDir)) {
            return;
        }
        file_put_contents($sDir . '/principales.tsv', $sSavedName . "\t" . hash_file('sha256', $sPath) . "\n", FILE_APPEND);
    }

    /*
     * Junta las huellas de principales.tsv con las que ya había (principales.json): por cada copia guardada, cada
     * versión de su fuente principal con el último día (UTC) en que se bajó. Quedan las de los últimos $iKeepDays días.
     * [nombre => [sha256 => 'AAAA-MM-DD']]
     */
    public static function mergePrimaryHashes(array $aOld, string $sTsv, string $sToday, int $iKeepDays = 14): array
    {
        $aHashes = $aOld;
        foreach (preg_split('/\R/', $sTsv, -1, PREG_SPLIT_NO_EMPTY) as $sLine) {
            $aParts = explode("\t", trim($sLine));
            if (count($aParts) === 2 && preg_match('/^[0-9a-f]{64}$/', $aParts[1])) {
                $aHashes[$aParts[0]][$aParts[1]] = $sToday;
            }
        }
        $sOldest = (new \DateTimeImmutable($sToday))->modify("-$iKeepDays days")->format('Y-m-d');
        foreach ($aHashes as $sName => $aSeen) {
            $aHashes[$sName] = array_filter($aSeen, fn(string $sDay): bool => $sDay >= $sOldest);
            if ($aHashes[$sName] === []) {
                unset($aHashes[$sName]);
            }
        }
        ksort($aHashes);
        return $aHashes;
    }

    // Cuántos días hace que la principal dio, byte a byte, el fichero $sPath ($aSeen: [sha256 => último día]); o null
    // si nunca lo dio.
    public static function primaryVersionAge(string $sPath, array $aSeen, string $sToday): int|null
    {
        $sDay = $aSeen[hash_file('sha256', $sPath)] ?? null;
        if (!is_string($sDay)) {
            return null;
        }
        return (int)(new \DateTimeImmutable($sDay))->diff(new \DateTimeImmutable($sToday))->days;
    }

    // Una copia de trabajo de la copia guardada del GTFS, si la hay y es un GTFS; o null.
    private static function savedCopy(?string $sSavedName): string|null
    {
        $sSaved = self::savedPath($sSavedName);
        if ($sSaved === null) {
            return null;
        }
        return self::workingCopy($sSaved);
    }

    private static function workingCopy(string $sSaved): string
    {
        $sTmp = tempnam(sys_get_temp_dir(), 'bbgtfs') . '.zip';
        copy($sSaved, $sTmp);
        return $sTmp;
    }

    private static function savedPath(?string $sSavedName): string|null
    {
        $sDir = getenv('BIDE_GTFS_GUARDADOS');
        if ($sSavedName === null || $sDir === false || $sDir === '') {
            return null;
        }
        $sSaved = $sDir . '/' . $sSavedName . '.zip';
        if (!is_file($sSaved) || self::notGtfs($sSaved) !== null) {
            return null;
        }
        $sComplete = self::$sCompleteDir . '/' . $sSavedName . '.zip';
        if (is_file($sComplete) && Trimmed::missingWeekdays($sSaved, $sComplete) !== []) {
            return $sComplete;
        }
        return $sSaved;
    }

    /*
     * [true, ruta del zip] o [false, el último error], tras ATTEMPTS intentos. Un servidor que ya los ha agotado con
     * otra red de la misma reconstrucción (BIDE_SERVIDORES_CAIDOS, un fichero con uno por línea) tiene uno solo: 28 de
     * las 39 descargas salen de opendata.euskadi.eus, y repitiendo todas las esperas en cada una el despliegue se
     * quedaba sin tiempo y no salía ninguna.
     */
    public static function fetchWithRetries(string $sUrl): array
    {
        $sError = '';
        $sHost = (string)parse_url($sUrl, PHP_URL_HOST);
        $iAttempts = self::ATTEMPTS;
        if (in_array($sHost, self::downHosts(), true)) {
            $iAttempts = 1;
        }
        for ($iAttempt = 1; $iAttempt <= $iAttempts; $iAttempt++) {
            [$bOk, $sResult] = self::fetchOnce($sUrl);
            if ($bOk) {
                self::noteHost($sHost, false);
                return [true, $sResult];
            }
            $sError = $sResult;
            if ($iAttempt < $iAttempts) {
                $iWait = self::waitBefore($iAttempt);
                fwrite(STDERR, "  -> Intento $iAttempt de $iAttempts fallido ($sError): otra vez en {$iWait} s\n");
                sleep($iWait);
            }
        }
        self::noteHost($sHost, true);
        return [false, $sError];
    }

    private static function downHosts(): array
    {
        $sFile = (string)getenv('BIDE_SERVIDORES_CAIDOS');
        if ($sFile === '' || !is_file($sFile)) {
            return [];
        }
        return array_filter(explode("\n", (string)file_get_contents($sFile)));
    }

    private static function noteHost(string $sHost, bool $bDown): void
    {
        $sFile = (string)getenv('BIDE_SERVIDORES_CAIDOS');
        $aHosts = self::downHosts();
        if ($sFile === '' || in_array($sHost, $aHosts, true) === $bDown) {
            return;
        }
        $aHosts = array_diff($aHosts, [$sHost]);
        if ($bDown) {
            $aHosts[] = $sHost;
        }
        file_put_contents($sFile, implode("\n", $aHosts) . "\n");
    }

    private static function waitBefore(int $iAttempt): int
    {
        $sWait = getenv('BIDE_DOWNLOAD_WAIT');
        if ($sWait !== false && $sWait !== '') {
            return max(0, (int)$sWait);
        }
        return self::WAITS[$iAttempt - 1] ?? end(self::WAITS);
    }

    // Una descarga: [true, ruta] si llega entera y es un GTFS (un zip con stops.txt), o [false, por qué no]. Una página
    // de error servida con 200 o un zip cortado cuentan como fallo, y se reintenta o se va a la de respaldo.
    private static function fetchOnce(string $sUrl): array
    {
        $sTmp = tempnam(sys_get_temp_dir(), 'bbgtfs') . '.zip';
        $Ch = curl_init($sUrl);
        $Fp = fopen($sTmp, 'wb');

        $aCurlOptions = [
            CURLOPT_FILE => $Fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_TIMEOUT => 300,
            // Una descarga que se queda casi parada (menos de 1 KB/s durante un minuto) se corta y se reintenta.
            CURLOPT_LOW_SPEED_LIMIT => 1024,
            CURLOPT_LOW_SPEED_TIME => 60,
            CURLOPT_FAILONERROR => true,
            CURLOPT_USERAGENT => 'BizkaibusMetroApp/1.0',
        ];

        $sNapKey = getenv('NAP_API_KEY');
        if ($sNapKey && str_contains(strtolower($sUrl), 'nap.transportes.gob.es')) {
            $aCurlOptions[CURLOPT_HTTPHEADER] = ['ApiKey: ' . $sNapKey];
        }

        curl_setopt_array($Ch, $aCurlOptions);
        $bOk = curl_exec($Ch);
        $sError = '';
        if ($bOk === false) {
            $sError = curl_error($Ch);
        }
        fclose($Fp);

        if ($bOk === false) {
            unlink($sTmp);
            return [false, $sError];
        }
        $sNotGtfs = self::notGtfs($sTmp);
        if ($sNotGtfs !== null) {
            unlink($sTmp);
            return [false, $sNotGtfs];
        }
        return [true, $sTmp];
    }

    // Por qué el fichero no es un GTFS (no es un zip, o no trae stops.txt), o null si lo es.
    private static function notGtfs(string $sPath): string|null
    {
        $Zip = new ZipArchive();
        if ($Zip->open($sPath) !== true) {
            return 'lo bajado no es un zip (' . filesize($sPath) . ' bytes)';
        }
        $bStops = $Zip->locateName('stops.txt', ZipArchive::FL_NODIR) !== false;
        $Zip->close();
        if (!$bStops) {
            return 'el zip no trae stops.txt';
        }
        return null;
    }

    // Columnas cuyos ids se repiten entre operadores y llevan delante «<clave>:». Las paradas no: comparten numeración
    // (la misma parada física tiene el mismo id en todos) y así una parada muestra todas sus líneas.
    private const PREFIXED_COLUMNS = [
        'agency.txt' => ['agency_id'],
        'routes.txt' => ['route_id', 'agency_id'],
        'trips.txt' => ['route_id', 'service_id', 'trip_id', 'shape_id', 'block_id'],
        'stop_times.txt' => ['trip_id', 'pickup_booking_rule_id', 'drop_off_booking_rule_id'],
        'calendar.txt' => ['service_id'],
        'calendar_dates.txt' => ['service_id'],
        'shapes.txt' => ['shape_id'],
        'stops.txt' => [],
        'booking_rules.txt' => ['booking_rule_id'],
        'frequencies.txt' => ['trip_id'],
    ];

    // Los que puede no traer un GTFS de los que se juntan.
    private const OPTIONAL_FILES = ['calendar.txt', 'calendar_dates.txt', 'shapes.txt', 'booking_rules.txt',
        'frequencies.txt'];

    // Las columnas de parada, para los operadores con numeración propia de paradas ($aOwnStops).
    private const OWN_STOP_COLUMNS = ['stops.txt' => ['stop_id', 'parent_station'], 'stop_times.txt' => ['stop_id']];

    // Junta varios GTFS (un operador cada uno) en un único zip temporal. Las paradas son comunes salvo las de los
    // operadores de $aOwnStops, con su clave delante. Sin trip_headsign se usa trip_short_name. feed_info queda con la
    // fecha de inicio más temprana y la de fin más tardía.
    public static function mergeGtfsZips(array $aPathsByKey, array $aOwnStops = []): string
    {
        $aHeaders = [];
        $aRows = [];
        $aSeenStops = [];
        $aFeedStart = [];
        $aFeedEnd = [];
        foreach ($aPathsByKey as $sKey => $sPath) {
            $Zip = new ZipArchive();
            if ($Zip->open($sPath) !== true) {
                fwrite(STDERR, "Could not open zip for $sKey: $sPath\n");
                exit(1);
            }
            foreach (self::PREFIXED_COLUMNS as $sFile => $aColumns) {
                foreach (Gtfs::readCsv($Zip, $sFile, !in_array($sFile, self::OPTIONAL_FILES, true)) as $aRow) {
                    $aPrefixed = $aColumns;
                    if (in_array($sKey, $aOwnStops, true)) {
                        $aPrefixed = array_merge($aColumns, self::OWN_STOP_COLUMNS[$sFile] ?? []);
                    }
                    $aRow = self::prefixedRow($aRow, $sFile, $sKey, $aPrefixed);
                    if (self::repeatedStop($sFile, $aRow, $aSeenStops)) {
                        continue;
                    }
                    foreach (array_keys($aRow) as $sColumn) {
                        $aHeaders[$sFile][$sColumn] = true;
                    }
                    $aRows[$sFile][] = $aRow;
                }
            }
            foreach (Gtfs::readCsv($Zip, 'feed_info.txt', false) as $aRow) {
                if (!empty($aRow['feed_start_date'])) {
                    $aFeedStart[] = $aRow['feed_start_date'];
                }
                if (!empty($aRow['feed_end_date'])) {
                    $aFeedEnd[] = $aRow['feed_end_date'];
                }
            }
            $Zip->close();
        }

        $sOut = tempnam(sys_get_temp_dir(), 'bbmerged') . '.zip';
        $Out = new ZipArchive();
        $Out->open($sOut, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($aRows as $sFile => $aFileRows) {
            $aColumns = array_keys($aHeaders[$sFile]);
            $Fp = fopen('php://temp', 'w+');
            fputcsv($Fp, $aColumns, ',', '"', '');
            foreach ($aFileRows as $aRow) {
                fputcsv($Fp, array_map(fn($sColumn) => $aRow[$sColumn] ?? '', $aColumns), ',', '"', '');
            }
            rewind($Fp);
            $Out->addFromString($sFile, stream_get_contents($Fp));
            fclose($Fp);
        }
        if ($aFeedStart && $aFeedEnd) {
            $Out->addFromString('feed_info.txt', "feed_publisher_name,feed_publisher_url,feed_lang,feed_start_date,feed_end_date,feed_version\n"
                . 'Bide+,' . (require __DIR__ . '/../../api/Config/site.php')['url'] . ',es,' . min($aFeedStart) . ',' . max($aFeedEnd) . ',' . date('YmdHis') . "\n");
        }
        $Out->close();
        foreach ($aRows as $sFile => $aFileRows) {
            echo "  merged $sFile: " . count($aFileRows) . " rows\n";
        }
        return $sOut;
    }

    // Una parada que ya trajo otro operador (comparten numeración) no se repite; las nuevas se apuntan.
    private static function repeatedStop(string $sFile, array $aRow, array &$aSeen): bool
    {
        if ($sFile !== 'stops.txt') {
            return false;
        }
        if (isset($aSeen[$aRow['stop_id']])) {
            return true;
        }
        $aSeen[$aRow['stop_id']] = true;
        return false;
    }

    // Una fila del GTFS de un operador: sus ids con la clave delante y el rótulo y el nombre de línea arreglados.
    private static function prefixedRow(array $aRow, string $sFile, string $sKey, array $aColumns): array
    {
        foreach ($aColumns as $sColumn) {
            if (isset($aRow[$sColumn]) && $aRow[$sColumn] !== '') {
                $aRow[$sColumn] = $sKey . ':' . $aRow[$sColumn];
            }
        }
        if ($sFile === 'trips.txt' && ($aRow['trip_headsign'] ?? '') === '' && ($aRow['trip_short_name'] ?? '') !== '') {
            $aRow['trip_headsign'] = $aRow['trip_short_name'];
        }
        if ($sFile === 'trips.txt' && ($aRow['trip_headsign'] ?? '') !== '') {
            $aRow['trip_headsign'] = Gtfs::tidyHeadsign($aRow['trip_headsign']);
        }
        if ($sFile === 'routes.txt') {
            $aRow['route_long_name'] = Gtfs::tidyRouteName($aRow['route_long_name'] ?? '', $aRow['route_short_name'] ?? '');
        }
        return $aRow;
    }
}
