<?php

// Puerta del planificador antes de desplegar: el manifiesto (redes, andar, accesible, lugares y lo del mapa del viaje)
// y las consultas de planner-queries.json con la consola del motor (el mismo WebAssembly que producción), frente a las
// de --previous. Con --previous-data (los datos de ayer), lo que parece peor se compara para los mismos días: así un
// festivo o un operador que agrupa sus viajes de otra forma no dejan el planificador parado.
// Uso: php tests/planner-check.php --data=dir [--engine=planner] [--except=slug] [--previous=a.json]
//      [--previous-data=dir] [--out=b.json]

declare(strict_types=1);

require __DIR__ . '/../api/autoload.php';
require __DIR__ . '/planner-days.php';

use Core\Networks;
use Models\ServiceJourney;
use Models\Stop;
use Services\Calendar;

const QUERIES_FILE = __DIR__ . '/planner-queries.json';
const DEFAULT_ENGINE = __DIR__ . '/../engine/planner';
const CONSOLE_TOOL = '/tools/planner.mjs';
// Una consulta colgada no puede parar el flujo: se corta a los 60 segundos y cuenta como error.
const QUERY_TIMEOUT_SECONDS = '60';
// Se consulta el primer martes después del día base de los paquetes: laborable y casi siempre el mismo que ayer.
const QUERY_WEEKDAY = 'tuesday';
const SECONDS_PER_MINUTE = 60;
const SECONDS_PER_HOUR = 3600;
const WORSE_MINUTES = 15;
const WORSE_SHARE = 0.25;
const WALK_KEYS = ['walk' => false, 'walk_accessible' => true];
// Lo del mapa del viaje: los recorridos de los vehículos y las calles. Cada uno, un índice con su huella.
const MAP_KEYS = ['shapes', 'walk_graph'];
const PLACE_LINE = '/^-?\d+\.\d+,-?\d+\.\d+\t/m';
// La consulta propia de una red que no está en planner-queries.json: a las 9, en su recorrido con más viajes (de 6
// paradas o más, si tiene), de la primera parada a la más lejana, el primer día (desde el de las demás y en dos semanas
// como mucho) en que circula ese recorrido.
const OWN_QUERY_TIME = '09:00';
const OWN_QUERY_MIN_STOPS = 6;
const OWN_QUERY_DAYS = 14;
const EXIT_FAILED = 1;

// La consola del motor con estos argumentos: su salida, o '' si no ha respondido.
function runConsole(string $sEngine, string $sData, array $aArguments): string
{
    $aCommand = array_merge(['timeout', QUERY_TIMEOUT_SECONDS, 'node', $sEngine . CONSOLE_TOOL, '--data', $sData], $aArguments);
    $Process = proc_open($aCommand, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $aPipes);
    $sOutput = (string)stream_get_contents($aPipes[1]);
    stream_get_contents($aPipes[2]);
    proc_close($Process);
    return $sOutput;
}

// El recorrido con más viajes de una base: sus paradas (lat y lon), en orden, y el primer día desde $sFrom en que
// circula; [] si la base no está o el recorrido no circula en esos días.
function busiestRoute(string $sDatabase, string $sFrom): array
{
    if (!is_file($sDatabase)) {
        return [];
    }
    $Pdo = new PDO('sqlite:' . $sDatabase);
    $sPattern = $Pdo->query('
        SELECT sj.journey_pattern_id
        FROM service_journeys sj
        JOIN (SELECT journey_pattern_id, COUNT(*) AS stops FROM journey_pattern_stops GROUP BY journey_pattern_id) p
            USING (journey_pattern_id)
        GROUP BY sj.journey_pattern_id
        ORDER BY MAX(p.stops) >= ' . OWN_QUERY_MIN_STOPS . ' DESC, COUNT(*) DESC, sj.journey_pattern_id
        LIMIT 1')->fetchColumn();
    $sDay = firstServiceDay($Pdo, (string)$sPattern, $sFrom);
    if ($sDay === null) {
        return [];
    }
    $Stops = $Pdo->prepare('
        SELECT s.lat, s.lon
        FROM journey_pattern_stops p
        JOIN stops s ON s.id = p.stop_id
        WHERE p.journey_pattern_id = ?
        ORDER BY p.seq_order');
    $Stops->execute([$sPattern]);
    return ['stops' => $Stops->fetchAll(PDO::FETCH_ASSOC), 'date' => $sDay];
}

// El primer día desde $sFrom, en OWN_QUERY_DAYS como mucho, en que circula algún viaje del recorrido; null si ninguno.
function firstServiceDay(PDO $Pdo, string $sPattern, string $sFrom): string|null
{
    $Runs = $Pdo->prepare('
        SELECT 1 FROM service_journeys sj
        JOIN service_calendars sc ON sc.id = sj.calendar_id
        WHERE sj.journey_pattern_id = :pattern AND ' . ServiceJourney::RUNS_ON_DAY . '
        LIMIT 1');
    $Day = new DateTime($sFrom);
    for ($iDay = 0; $iDay < OWN_QUERY_DAYS; $iDay++) {
        $sDay = $Day->format('Y-m-d');
        $Runs->execute(['pattern' => $sPattern, 'weekdayBit' => Calendar::weekdayBitFor($Day), 'day' => $sDay, 'day2' => $sDay]);
        if ($Runs->fetchColumn() !== false) {
            return $sDay;
        }
        $Day->modify('+1 day');
    }
    return null;
}

// La consulta propia (solo en esa red) de las redes que no la tienen en planner-queries.json, sacada de su base: una
// red nueva entra sola. Una red sin recorridos no tiene; esa ya no pasa el manifiesto.
function ownQueries(array $aQueries, array $aExcept, string $sDate): array
{
    $aOwn = [];
    foreach (array_diff(Networks::slugs(), $aExcept, array_column($aQueries, 'network')) as $sSlug) {
        $aRoute = busiestRoute(Networks::get($sSlug)['db_path'], $sDate);
        if (count($aRoute['stops'] ?? []) < 2) {
            continue;
        }
        [$aFrom] = $aStops = $aRoute['stops'];
        $aDistances = array_map(fn(array $aStop): float => Stop::distanceMeters((float)$aFrom['lat'], (float)$aFrom['lon'],
            (float)$aStop['lat'], (float)$aStop['lon']), $aStops);
        $aTo = $aStops[array_search(max($aDistances), $aDistances, true)];
        $aOwn[] = [
            'id' => 'red-' . $sSlug,
            'from' => sprintf('%.4f,%.4f', $aFrom['lat'], $aFrom['lon']),
            'to' => sprintf('%.4f,%.4f', $aTo['lat'], $aTo['lon']),
            'date' => $aRoute['date'],
            'time' => OWN_QUERY_TIME,
            'network' => $sSlug,
        ];
    }
    return $aOwn;
}

// Lanza una consulta y devuelve su respuesta, o un estado de error si no ha podido.
function plan(string $sEngine, string $sData, string $sDate, array $aQuery): array
{
    $aArguments = ['--from', $aQuery['from'], '--to', $aQuery['to'], '--date', $aQuery['date'] ?? $sDate, '--time',
        $aQuery['time'], '--json'];
    if (!empty($aQuery['arrive'])) {
        $aArguments[] = '--arrive';
    }
    if (!empty($aQuery['accessible'])) {
        $aArguments[] = '--accessible';
    }
    if (isset($aQuery['network'])) {
        array_push($aArguments, '--only', $aQuery['network']);
    }
    $aAnswer = json_decode(runConsole($sEngine, $sData, $aArguments), true);
    if (!is_array($aAnswer)) {
        return ['status' => 'error', 'error' => 'la consola no responde', 'options' => []];
    }
    return $aAnswer;
}

// Lo que se compara de una respuesta: opciones, las que van en transporte (o en la red pedida) y minutos de la mejor.
function summary(array $aQuery, array $aAnswer): array
{
    $aOptions = $aAnswer['options'] ?? [];
    $aRides = array_filter($aOptions, static fn(array $aOption): bool => $aOption['rides'] > 0);
    if (isset($aQuery['network'])) {
        $aRides = array_filter($aRides, static fn(array $aOption): bool => in_array($aQuery['network'], array_column($aOption['legs'], 'network'), true));
    }
    [$iHours, $iMinutes] = array_map('intval', explode(':', $aQuery['time']));
    $iAsked = $iHours * SECONDS_PER_HOUR + $iMinutes * SECONDS_PER_MINUTE;
    $iMinutesNeeded = null;
    if ($aOptions !== [] && !empty($aQuery['arrive'])) {
        $iMinutesNeeded = intdiv($iAsked - max(array_column($aOptions, 'depart')), SECONDS_PER_MINUTE);
    } elseif ($aOptions !== []) {
        $iMinutesNeeded = intdiv(min(array_column($aOptions, 'arrive')) - $iAsked, SECONDS_PER_MINUTE);
    }
    return [
        'status' => $aAnswer['status'] ?? 'error',
        'error' => $aAnswer['error'] ?? '',
        'options' => count($aOptions),
        'transit' => count($aRides),
        'minutes' => $iMinutesNeeded,
    ];
}

// Por qué no vale una consulta, o '' si vale.
function problem(array $aQuery, array $aToday, array|null $aYesterday): string
{
    if ($aToday['status'] !== 'ok') {
        return 'error del planificador: ' . strtok((string)($aToday['error'] ?? ''), "\n");
    }
    if ($aToday['options'] === 0) {
        return 'sin opciones';
    }
    if ($aToday['transit'] === 0 && isset($aQuery['network'])) {
        return 'ninguna opción va en ' . $aQuery['network'];
    }
    if ($aToday['transit'] === 0 && empty($aQuery['walk_only_ok'])) {
        return 'solo andando';
    }
    if ($aYesterday === null || $aYesterday['status'] !== 'ok' || $aYesterday['minutes'] === null) {
        return '';
    }
    $dAllowed = $aYesterday['minutes'] + max(WORSE_MINUTES, $aYesterday['minutes'] * WORSE_SHARE);
    if ($aToday['minutes'] > $dAllowed) {
        return 'empeora: ' . $aToday['minutes'] . ' min y ayer ' . $aYesterday['minutes'];
    }
    return '';
}

// Que un fichero del manifiesto esté y tenga los bytes que dice.
function fileProblem(string $sData, array $aEntry): string
{
    $sPath = $sData . '/' . $aEntry['file'];
    if (!is_file($sPath) || filesize($sPath) !== $aEntry['bytes']) {
        return 'falta ' . $aEntry['file'] . ' o no tiene los bytes del manifiesto';
    }
    return '';
}

// Lo que falla del manifiesto: redes que faltan o pierden viajes, y la tabla de andar, la accesible o los lugares.
function manifestProblems(array $aManifest, string $sData, array $aExcept, array $aPrevious, string $sPreviousData): array
{
    $aProblems = [];
    $aPacks = array_column($aManifest['networks'], null, 'slug');
    foreach (array_diff(Networks::slugs(), $aExcept) as $sSlug) {
        $aPack = $aPacks[$sSlug] ?? null;
        $iBefore = $aPrevious['networks'][$sSlug] ?? 0;
        if ($aPack === null) {
            $aProblems[] = $sSlug . ': no está en los paquetes';
        } elseif (fileProblem($sData, $aPack) !== '') {
            $aProblems[] = $sSlug . ': ' . fileProblem($sData, $aPack);
        } elseif ($aPack['trips'] === 0 || $aPack['trips'] < $iBefore * (1 - DROP_SHARE)) {
            $sDrop = 'no tiene viajes';
            if ($aPack['trips'] > 0) {
                $sDrop = $aPack['trips'] . ' viajes y ayer ' . $iBefore;
            }
            $sSame = sameDays($sData . '/' . $aPack['file'], $sPreviousData . '/' . $aPack['file']);
            if ($sSame !== '') {
                echo "$sSlug: $sDrop, pero $sSame\n";
                continue;
            }
            $aProblems[] = $sSlug . ': ' . $sDrop;
        }
    }
    // Una red de --except que aparece es que el motor no la ha dejado fuera: no se despliega.
    foreach (array_intersect($aExcept, array_keys($aPacks)) as $sSlug) {
        $aProblems[] = $sSlug . ': está en los paquetes y debía quedar fuera';
    }
    foreach (WALK_KEYS as $sKey => $bStepFree) {
        if (!isset($aManifest[$sKey]) || $aManifest[$sKey]['step_free'] !== $bStepFree) {
            $aProblems[] = 'el manifiesto no trae ' . $sKey;
        } elseif (fileProblem($sData, $aManifest[$sKey]) !== '') {
            $aProblems[] = $sKey . ': ' . fileProblem($sData, $aManifest[$sKey]);
        }
    }
    foreach (MAP_KEYS as $sKey) {
        $sIndex = $sData . '/' . ($aManifest[$sKey]['index'] ?? '');
        $aIndex = json_decode((string)@file_get_contents($sIndex), true);
        if (!isset($aManifest[$sKey]) || !is_array($aIndex) || ($aIndex['build'] ?? '') !== $aManifest[$sKey]['build']) {
            $aProblems[] = $sKey . ': falta su índice o no es el del manifiesto';
        }
    }
    $iPlacesBefore = $aPrevious['places'] ?? 0;
    if (!isset($aManifest['places'])) {
        $aProblems[] = 'el manifiesto no trae places';
    } elseif (fileProblem($sData, $aManifest['places']) !== '') {
        $aProblems[] = 'places: ' . fileProblem($sData, $aManifest['places']);
    } elseif ($aManifest['places']['count'] < $iPlacesBefore * (1 - DROP_SHARE)) {
        $aProblems[] = 'places: ' . $aManifest['places']['count'] . ' lugares y ayer ' . $iPlacesBefore;
    }
    return $aProblems;
}

$aOptions = getopt('', ['data:', 'engine::', 'except::', 'previous::', 'previous-data::', 'out::']);
if (!isset($aOptions['data'])) {
    fwrite(STDERR, "Falta --data=carpeta con manifest.json\n");
    exit(EXIT_FAILED);
}
$sData = rtrim($aOptions['data'], '/');
$sEngine = rtrim($aOptions['engine'] ?? DEFAULT_ENGINE, '/');
$sPreviousData = rtrim($aOptions['previous-data'] ?? '', '/');
require_once $sEngine . '/tools/pack-format.php';
$aManifest = json_decode((string)@file_get_contents($sData . '/manifest.json'), true);
if (!is_array($aManifest) || !isset($aManifest['base_date'])) {
    fwrite(STDERR, 'No hay paquetes en ' . $sData . "\n");
    exit(EXIT_FAILED);
}
$aPrevious = [];
if (isset($aOptions['previous']) && is_file($aOptions['previous'])) {
    $aPrevious = json_decode((string)file_get_contents($aOptions['previous']), true);
}
$aExcept = array_filter(explode(',', $aOptions['except'] ?? ''));
$aFailures = manifestProblems($aManifest, $sData, $aExcept, $aPrevious, $sPreviousData);
$sDate = (new DateTimeImmutable($aManifest['base_date']))->modify('next ' . QUERY_WEEKDAY)->format('Y-m-d');
$aChecks = json_decode((string)file_get_contents(QUERIES_FILE), true);
$aResults = [];
$aRows = ['| Consulta | Opciones | Minutos | Ayer | Resultado |', '|---|---|---|---|---|'];
$dStart = microtime(true);
foreach (array_merge($aChecks['queries'], ownQueries($aChecks['queries'], $aExcept, $sDate)) as $aQuery) {
    $aToday = summary($aQuery, plan($sEngine, $sData, $sDate, $aQuery));
    $aYesterday = $aPrevious['queries'][$aQuery['id']] ?? null;
    // Una consulta que ha cambiado de sitios (la propia de una red, si cambia su horario) no se compara con la de ayer.
    $aPlaces = [$aQuery['from'], $aQuery['to']];
    if ($aYesterday !== null && [$aYesterday['from'] ?? $aPlaces[0], $aYesterday['to'] ?? $aPlaces[1]] !== $aPlaces) {
        $aYesterday = null;
    }
    $sProblem = problem($aQuery, $aToday, $aYesterday);
    // Lo de ayer era de otro martes: si con los datos de ayer sale igual para este día, no ha empeorado nada.
    if ($sProblem !== '' && $aYesterday !== null && is_file($sPreviousData . '/manifest.json')) {
        $aSameDay = summary($aQuery, plan($sEngine, $sPreviousData, $sDate, $aQuery));
        if ($aToday['status'] === 'ok' && $aSameDay['status'] === 'ok' && $aToday['options'] > 0 && problem($aQuery, $aToday, $aSameDay) === '') {
            $sProblem = '';
            $aYesterday = $aSameDay;
        }
    }
    $aResults[$aQuery['id']] = $aToday + ['from' => $aQuery['from'], 'to' => $aQuery['to']];
    $sResult = 'bien';
    if ($sProblem !== '') {
        $aFailures[] = $aQuery['id'] . ' (' . $sProblem . ')';
        $sResult = '**' . $sProblem . '**';
    }
    // La que ha tenido que ir a otro día lo dice.
    $sId = $aQuery['id'];
    if (($aQuery['date'] ?? $sDate) !== $sDate) {
        $sId .= ' (' . $aQuery['date'] . ')';
    }
    $aRows[] = sprintf('| %s | %d | %s | %s | %s |', $sId, $aToday['options'], $aToday['minutes'] ?? '-', $aYesterday['minutes'] ?? '-', $sResult);
}
// Las búsquedas por nombre: cada una tiene que encontrar algún lugar del índice (no solo paradas).
foreach ($aChecks['places'] as $aPlace) {
    $iFound = preg_match_all(PLACE_LINE, runConsole($sEngine, $sData, ['--find', $aPlace['text']]));
    $sResult = 'bien';
    if ($iFound === 0) {
        $aFailures[] = $aPlace['id'] . ' (no encuentra «' . $aPlace['text'] . '»)';
        $sResult = '**no lo encuentra**';
    }
    $aRows[] = sprintf('| %s | %d | - | - | %s |', $aPlace['id'], $iFound, $sResult);
}
$sTable = '### Planificador: ' . count($aResults) . ' consultas del ' . $sDate . "\n\n";
if ($aFailures !== []) {
    $sTable .= 'No pasan: ' . implode('; ', $aFailures) . "\n\n";
}
$sTable .= implode("\n", $aRows) . "\n";
echo $sTable . sprintf("\n%.1f s\n", microtime(true) - $dStart);
if (getenv('GITHUB_STEP_SUMMARY')) {
    file_put_contents((string)getenv('GITHUB_STEP_SUMMARY'), $sTable, FILE_APPEND);
}
if (isset($aOptions['out'])) {
    $aSaved = [
        'date' => $sDate,
        'base_date' => $aManifest['base_date'],
        'networks' => array_column($aManifest['networks'], 'trips', 'slug'),
        'places' => $aManifest['places']['count'] ?? 0,
        'queries' => $aResults,
    ];
    file_put_contents($aOptions['out'], json_encode($aSaved, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
}
if ($aFailures !== []) {
    fwrite(STDERR, 'No pasan ' . count($aFailures) . ': ' . implode(', ', $aFailures) . "\n");
    exit(EXIT_FAILED);
}
