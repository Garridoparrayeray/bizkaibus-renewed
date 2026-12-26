<?php

declare(strict_types=1);

// El GTFS de Villavesas del 23-12-2026 (114.298 viajes, 131 MB de stop_times) pide unos 1.225 MB: con 1 GB no se
// construía. La máquina de GitHub tiene 16 GB.
ini_set('memory_limit', '2048M');
set_time_limit(0);
date_default_timezone_set('Europe/Madrid');

const MIN_OCCURRENCES_FOR_WEEKLY_PATTERN = 2;

require_once __DIR__ . '/../api/Core/Networks.php';
require_once __DIR__ . '/../api/Models/Search.php';

use Build\Calendars;
use Build\Changes;
use Build\Download;
use Build\Fares;
use Build\Geocode;
use Build\Gtfs;
use Build\Holidays;
use Build\Journeys;
use Build\Schema;
use Build\StopAliases;
use Models\Search;
require_once __DIR__ . '/build/geocode.php';
require_once __DIR__ . '/build/download.php';
require_once __DIR__ . '/build/gtfs.php';
require_once __DIR__ . '/build/calendars.php';
require_once __DIR__ . '/build/holidays.php';
require_once __DIR__ . '/build/journeys.php';
require_once __DIR__ . '/build/shapes.php';
require_once __DIR__ . '/build/schema.php';
require_once __DIR__ . '/build/fares.php';
require_once __DIR__ . '/build/stop-aliases.php';
require_once __DIR__ . '/build/changes.php';

// Valor de una variable de entorno, o el de por defecto si no está definida (o está vacía, con $bEmptyIsUnset).
function envOrDefault(string $sName, string|int $Default, bool $bEmptyIsUnset = false): string|int
{
    $sValue = getenv($sName);
    if ($sValue === false || ($bEmptyIsUnset && $sValue === '')) {
        return $Default;
    }
    return $sValue;
}

define('GEOCACHE_PATH', envOrDefault('GEOCACHE_PATH', __DIR__ . '/geocache.json', true));
const NOMINATIM_CONTACT = 'garridoparrayeraytx@gmail.com';
define('GEOCODE_MAX_NEW_LOOKUPS_PER_RUN', (int)envOrDefault('GEOCODE_MAX_NEW', 300));
define('GEOCODE_MAX_EMPTY_RETRIES_PER_RUN', (int)envOrDefault('GEOCODE_MAX_RETRIES', 40));
define('GEOCODE_PAUSE_MICROSECONDS', (int)envOrDefault('GEOCODE_PAUSE_US', 1_100_000));

function main(array $aArgv): void
{
    $GLOBALS['BUILD_ARGV'] = $aArgv;
    $aOptions = parseArgs($aArgv);
    $sNetwork = $aOptions['network'] ?? \Core\Networks::defaultSlug();
    if (!\Core\Networks::exists($sNetwork)) {
        fwrite(STDERR, "Unknown --network=\"$sNetwork\" (expected " . implode('|', \Core\Networks::slugs()) . ")\n");
        exit(1);
    }
    $aNetwork = \Core\Networks::get($sNetwork);
    $aGtfs = $aNetwork['gtfs'];

    $sSource = $aOptions['source'] ?? ($aGtfs['source'] ?? null);
    $sFallbackSource = $aGtfs['fallback_source'] ?? null;
    $sOutput = $aOptions['output'] ?? $aNetwork['db_path'];
    $bSkipGeocode = isset($aOptions['skip-geocode']) || !empty($aGtfs['skip_geocode']);
    $sAgencyId = $aGtfs['agency_id'] ?? null;
    $bMergeCalendars = !empty($aGtfs['merge_calendars']);

    $sLabel = \Core\Networks::text($aNetwork, 'name');
    echo "== $sLabel database build (GTFS, network=$sNetwork) ==\n\n";

    if ($sSource === null && !empty($aGtfs['sources'])) {
        echo "Merging " . count($aGtfs['sources']) . " GTFS exports (" . implode(', ', array_keys($aGtfs['sources'])) . ")\n";
        $aPaths = [];
        foreach ($aGtfs['sources'] as $sKey => $sUrl) {
            $aPaths[$sKey] = Download::resolveZipPath($sUrl, $aGtfs['fallback_sources'][$sKey] ?? null, $sNetwork . '-' . $sKey);
        }
        $sZipPath = Download::mergeGtfsZips($aPaths, $aGtfs['own_stop_ids'] ?? []);
    } else {
        echo "Reading GTFS export from: $sSource\n";
        $sZipPath = Download::resolveZipPath($sSource, $sFallbackSource, $sNetwork);
    }
    $Zip = new ZipArchive();
    if ($Zip->open($sZipPath) !== true) {
        fwrite(STDERR, "Could not open zip: $sZipPath\n");
        exit(1);
    }

    echo "Parsing routes.txt...\n";
    $aRoutes = Gtfs::loadRoutes($Zip, $sAgencyId, $aGtfs['route_id_prefixes'] ?? null, $aGtfs['line_code_pattern'] ?? null);
    echo '  ' . count($aRoutes) . " routes\n";

    echo "Parsing stops.txt...\n";
    $aStopLoaders = ['bus' => [Gtfs::class, 'loadStopsBus'], 'metro' => [Gtfs::class, 'loadStopsMetro'], 'euskotren' => [Gtfs::class, 'loadStopsEuskotren'], 'renfe' => [Gtfs::class, 'loadStopsRenfe'], 'generic' => [Gtfs::class, 'loadStopsMetro']];
    if (!isset($aStopLoaders[$aGtfs['stops']])) {
        fwrite(STDERR, "Unknown gtfs.stops=\"{$aGtfs['stops']}\" (expected " . implode('|', array_keys($aStopLoaders)) . ")\n");
        exit(1);
    }
    $aStops = Gtfs::withWheelchair($Zip, $aStopLoaders[$aGtfs['stops']]($Zip));
    echo '  ' . count($aStops) . " stops\n";

    echo "Resolving municipality/neighbourhood names (OpenStreetMap reverse geocoding, cached)...\n";
    $aStops = Geocode::geocodeStops($aStops, $bSkipGeocode);

    echo "Parsing calendar.txt / calendar_dates.txt...\n";
    $aCalendars = Calendars::loadCalendars($Zip, $bMergeCalendars);
    echo '  ' . count($aCalendars) . " service calendars\n";

    echo "Parsing trips.txt...\n";
    $aTrips = Gtfs::loadTrips($Zip, $aGtfs['headsign_pattern'] ?? null);
    echo '  ' . count($aTrips) . " trips\n";
    // Irunbus escribe «San Juan-artia» o «Fermín Calbetón-guilló»: con gtfs.capital_after_hyphen, «San Juan-Artia».
    if (!empty($aGtfs['capital_after_hyphen'])) {
        $aOnlyNames = [];
        if (is_array($aGtfs['capital_after_hyphen'])) {
            $aOnlyNames = $aGtfs['capital_after_hyphen'];
        }
        [$aRoutes, $aStops, $aTrips] = Gtfs::withCapitalAfterHyphen($aRoutes, $aStops, $aTrips, $aOnlyNames);
    }

    $aFeedInfo = Gtfs::loadFeedInfo($Zip);
    if (isset($aFeedInfo['feed_version'])) {
        echo "  feed_version: {$aFeedInfo['feed_version']} (start: {$aFeedInfo['feed_start_date']}, end: {$aFeedInfo['feed_end_date']})\n";
    }

    $sFeedEndIso = '';
    if (!empty($aFeedInfo['feed_end_date'])) {
        $sFeedEndIso = Gtfs::gtfsDateToIso($aFeedInfo['feed_end_date']);
    }
    if ($sFeedEndIso !== '' && $sFeedEndIso < date('Y-m-d')) {
        fwrite(STDERR, "ERROR: el GTFS terminó el $sFeedEndIso, hoy es " . date('Y-m-d') . ". Build abortado.\n");
        exit(1);
    }

    // La base de ayer de la red (aunque esta se escriba en otro sitio), para seguir sus líneas con id nuevo.
    $sPrevious = tempnam(sys_get_temp_dir(), 'previous');
    if (!is_file($aNetwork['db_path']) || !copy($aNetwork['db_path'], $sPrevious)) {
        unlink($sPrevious);
        $sPrevious = null;
    }
    // Se escribe al lado de la de destino y solo la sustituye si acaba bien: si se para a medias, la de antes sigue ahí
    // y lo temporal se borra.
    $sBuilding = $sOutput . '.construyendo-' . getmypid();
    register_shutdown_function(fn() => removeFiles([$sBuilding, $sBuilding . '-journal', (string)$sPrevious]));
    $Pdo = new PDO('sqlite:' . $sBuilding);
    $Pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $Pdo->exec('PRAGMA journal_mode = DELETE');
    $Pdo->exec('PRAGMA synchronous = OFF');

    Schema::createSchema($Pdo);

    $Pdo->beginTransaction();

    Schema::insertStops($Pdo, $aStops);
    Schema::insertCalendars($Pdo, $aCalendars);
    Schema::insertMeta($Pdo, $aFeedInfo, Download::$sLastSource, Gtfs::zipDate($Zip));
    // Sin feed_info ni fechas en calendar.txt (solo calendar_dates, como los del SAE del CTB), el periodo publicado va
    // también en meta: si no, Services\ScheduleRange lo sacaría de las fechas sueltas de la base, festivos incluidos.
    $aServiceless = [];
    $bDatedCalendars = !empty(array_filter($aCalendars, fn(array $aCal) => $aCal['exact']['from'] !== ''));
    if (empty($aFeedInfo['feed_start_date']) && !$bDatedCalendars) {
        $aWithTrips = Calendars::publishedWindow($aFeedInfo, $aCalendars);
        $aPublished = Calendars::fromPublicationDay($aWithTrips, Gtfs::zipDate($Zip));
        $aServiceless = \array_slice($aPublished, 0, \count($aPublished) - \count($aWithTrips));
        if ($aPublished !== []) {
            $InsertMeta = $Pdo->prepare('INSERT INTO meta (key, value) VALUES (?, ?)');
            $InsertMeta->execute(['feed_start_date', reset($aPublished)]);
            $InsertMeta->execute(['feed_end_date', end($aPublished)]);
        }
    }

    $InsertLine = $Pdo->prepare('INSERT OR IGNORE INTO lines (id, code, name, name_normalized, color, text_color) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($aRoutes as $iRouteId => $aRoute) {
        $InsertLine->execute([$iRouteId, $aRoute['code'], $aRoute['name'], Search::normalize($aRoute['name']), $aRoute['color'] ?? null, $aRoute['textColor'] ?? null]);
    }

    echo "Processing stop_times.txt (the big one, ~1.1M rows, two bounded-memory passes)...\n";
    $aTotals = ['patterns' => 0, 'journeys' => 0, 'passingTimes' => 0, 'tripAliases' => 0, 'shapes' => 0];
    $aWindow = [];
    if (!empty($aGtfs['feed_window'])) {
        $aWindow = Calendars::publishedWindow($aFeedInfo, $aCalendars);
    }
    Journeys::processStopTimes($Pdo, $Zip, $aTrips, $aRoutes, $aCalendars, $aTotals, $bMergeCalendars, $aWindow, $aStops);
    // Después de juntar los calendarios por días de la semana (merged_*), que son los que circularían esos días.
    Calendars::closeDays($Pdo, $aServiceless);

    $Pdo->commit();

    if (!empty($aGtfs['name_lines_from_stops'])) {
        echo '  ' . Schema::nameLinesFromStops($Pdo) . " lines named after their end stops\n";
    }
    $iMergeLength = (int)($aGtfs['merge_same_train_number'] ?? 0);
    if ($iMergeLength > 0) {
        echo '  ' . Schema::mergeSameTrains($Pdo, $iMergeLength) . " journeys that are the same train as a longer one merged\n";
    }
    if (!empty($aGtfs['keep_stops'])) {
        echo '  ' . Schema::keepStops($Pdo, $aGtfs['keep_stops']) . " journeys boarding at the network's own stops\n";
    }
    if ($iMergeLength > 0) {
        echo '  ' . Schema::mergeSameTrains($Pdo, $iMergeLength) . " journeys left identical inside the network merged\n";
    }
    Schema::prunePickups($Pdo);

    if (!empty($aGtfs['holidays'])) {
        $aHolidays = Holidays::forNetwork($sNetwork, $aGtfs['holidays'], date('Y-m-d'));
        $aPublished = Calendars::publishedWindow($aFeedInfo, $aCalendars);
        $bPublishesDates = !empty(array_filter($aCalendars, fn(array $aCal) => !empty($aCal['exact']['available']) || !empty($aCal['exact']['excluded'])));
        $bAddedSunday = !empty($aGtfs['holidays']['added_sunday_is_holiday']);
        $sEnd = (string)end($aPublished);
        $iBorrowed = Calendars::applyHolidays($Pdo, $aHolidays, $sEnd, $bPublishesDates, $bAddedSunday);
        echo '  ' . count($aHolidays) . " festivos en el calendario laboral; $iBorrowed con el servicio de domingo (el GTFS no dice nada de ellos)\n";
    }

    $iBackwards = Schema::fixBackwardTimes($Pdo);
    if ($iBackwards > 0) {
        echo "  AVISO: $iBackwards pasos con la hora anterior a la parada de antes (errata del GTFS), puestos a la hora de esa parada\n";
    }

    if (!empty($aGtfs['repair_slow_segments'])) {
        $iShortened = Schema::shortenInflatedSegments($Pdo);
        if ($iShortened > 0) {
            fwrite(STDERR, "AVISO: $iShortened tramos con el tiempo inflado en el GTFS (a menos de 10 km/h durante 5 minutos"
                . " o más) se han acortado a 20 km/h.\n");
        }
    }

    $iPruned = Schema::pruneUnservedStops($Pdo);
    if ($iPruned > 0) {
        echo "  pruned $iPruned stops with zero real service (e.g. tram/funicular-only stations filtered out by agencyId)\n";
    }

    $Previous = null;
    if ($sPrevious !== null) {
        echo '  ' . Schema::carryLineAliases($Pdo, $sPrevious) . " line ids from yesterday that now go to another line\n";
        $Previous = new PDO('sqlite:' . $sPrevious);
        $Previous->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }
    if (!empty($aGtfs['line_aliases'])) {
        echo '  ' . Schema::addLineAliases($Pdo, $aGtfs['line_aliases']) . " line ids changed by the operator, from the network sheet\n";
    }
    // Paradas renumeradas: frente a la de ayer, más las de ayer, las apuntadas y las sembradas (scripts/stop-aliases/). Con
    // un GTFS a mano (--source) no se apunta nada: puede ser uno viejo.
    $aStopChanges = StopAliases::save($Pdo, $Previous, StopAliases::seeds($sNetwork), StopAliases::seeds($sNetwork, StopAliases::LEARNED_DIR));
    if (!isset($aOptions['source'])) {
        StopAliases::remember($sNetwork, $aStopChanges['known']);
    }
    printf("  %d stop ids changed by the operator today, %d stops gone without a match, %d old stop ids in all\n",
        $aStopChanges['renumbered'], count($aStopChanges['lost']), $aStopChanges['aliases']);

    // Las tarifas del GTFS, para el coste del planificador (scripts/build-fares.php), en las redes que lo piden.
    if (!empty($aNetwork['fares']['gtfs'])) {
        $aFareRules = Fares::rules($Zip);
        $aStopIds = $Pdo->query('SELECT id FROM stops')->fetchAll(PDO::FETCH_COLUMN);
        Fares::save($Pdo, Fares::stopZones($Zip, $aStopIds), $aFareRules);
        echo '  ' . count($aFareRules) . " fare rules from the GTFS\n";
    }

    echo "Building indexes...\n";
    Schema::createIndexes($Pdo);
    if (!empty($aGtfs['keep_stops'])) {
        $Pdo->exec('VACUUM');
    }

    $Zip->close();

    echo "\n== Summary ==\n";
    $sGeocodedCount = $Pdo->query("SELECT COUNT(*) FROM stops WHERE area != ''")->fetchColumn();
    printf("  stops geocoded (municipality/suburb/neighbourhood): %d / %d\n", $sGeocodedCount, count($aStops));
    printf("  lines:            %d\n", count($aRoutes));
    printf("  patterns:         %d\n", $aTotals['patterns']);
    printf("  service_journeys: %d\n", $aTotals['journeys']);
    printf("  passing_times:    %d\n", $aTotals['passingTimes']);
    printf("  trip_aliases:     %d\n", $aTotals['tripAliases']);
    printf("  shapes:           %d\n", $aTotals['shapes']);

    // Un GTFS válido pero vacío, o sin servicio en los próximos días, no sustituye a la base de antes: esa red falla (en
    // la noche, una opcional se queda con la de ayer) en vez de parar después todo el despliegue.
    if (count(Calendars::daysWithoutService($Pdo, new DateTime())) === Calendars::COMING_DAYS) {
        fwrite(STDERR, 'ERROR: ningún viaje en los próximos ' . Calendars::COMING_DAYS . " días (GTFS vacío o sin servicio). Build abortado.\n");
        exit(1);
    }

    // Los cambios grandes frente a la base anterior, para los avisos de la reconstrucción diaria (rebuild-schedule.yml).
    if ($Previous !== null) {
        foreach (Changes::notes($sLabel, $Previous, $Pdo, $aStopChanges, new DateTime()) as $sNote) {
            fwrite(STDERR, 'CAMBIO: ' . $sNote . "\n");
        }
    }

    // Cerrada antes de moverla (en Windows no se puede mover un fichero abierto).
    unset($InsertLine, $Pdo, $Previous);
    if (!rename($sBuilding, $sOutput)) {
        fwrite(STDERR, "ERROR: no se ha podido poner la base nueva en $sOutput. Build abortado.\n");
        exit(1);
    }
    // Lo bajado hoy ha servido para construir la base: ya puede ser la copia guardada de mañana.
    Download::confirmCopies();
    echo "\nDatabase written to: $sOutput\n";
    printf("File size: %.1f MB\n", filesize($sOutput) / 1024 / 1024);
}

// Borra los que haya (lo que deja una construcción que se para a medias).
function removeFiles(array $aPaths): void
{
    foreach ($aPaths as $sPath) {
        if (is_file($sPath)) {
            unlink($sPath);
        }
    }
}

function parseArgs(array $aArgv): array
{
    $aOut = [];
    foreach ($aArgv as $sArg) {
        if (preg_match('/^--(network|source|output)=(.+)$/', $sArg, $aM)) {
            $aOut[$aM[1]] = $aM[2];
        } elseif ($sArg === '--skip-geocode') {
            $aOut['skip-geocode'] = true;
        }
    }
    return $aOut;
}

if (PHP_SAPI === 'cli' && isset($argv[0]) && realpath($argv[0]) === realpath(__FILE__)) {
    main(array_slice($argv, 1));
}
