<?php

require __DIR__ . '/../scripts/build-database.php';
require_once __DIR__ . '/../scripts/build/expiry.php';
require_once __DIR__ . '/../api/autoload.php';
require __DIR__ . '/expect.php';

use Build\Calendars;
use Build\Download;
use Build\Expiry;
use Build\Fares;
use Build\Gtfs;
use Build\Journeys;
use Build\Schema;
use Build\Shapes;
use Build\Trimmed;

/*
 * Dos viajes a la misma hora se fusionan en un solo viaje con la unión de sus calendarios.
 * Lunes 2026-10-05: el calendario de lunes a viernes circula y el de fin de semana (que también
 * incluye el lunes) tiene ese día anulado.
 */
$aSignatures = [
    'laborable' => ['weekdayMask' => 31, 'includedDates' => [], 'excludedDates' => []],
    'finde' => ['weekdayMask' => 97, 'includedDates' => [], 'excludedDates' => ['2026-10-05']],
    'finde_anulado' => ['weekdayMask' => 96, 'includedDates' => [], 'excludedDates' => ['2026-10-04']],
    'especial' => ['weekdayMask' => 0, 'includedDates' => ['2026-10-04'], 'excludedDates' => []],
];
$Group = fn(array $aMembers) => [
    'memberTripIds' => $aMembers,
    'excludedDates' => array_fill_keys(array_merge(...array_map(fn($sSignature) => $aSignatures[$sSignature]['excludedDates'], $aMembers)), true),
];

$Expect('un día anulado en un calendario no anula el viaje fusionado si otro calendario circula ese día', Calendars::excludedDatesForGroup($Group(['laborable', 'finde']), $aSignatures) === []);
$Expect('si ningún calendario fusionado circula ese día, el día sigue anulado', Calendars::excludedDatesForGroup($Group(['finde']), $aSignatures) === ['2026-10-05' => true]);
$Expect('una fecha incluida a mano en otro calendario también cuenta como que circula', Calendars::excludedDatesForGroup($Group(['finde_anulado', 'especial']), $aSignatures) === []);
$Expect('signatureRunsOn: lunes en L-V sí, domingo no', Calendars::signatureRunsOn($aSignatures['laborable'], '2026-10-05') && !Calendars::signatureRunsOn($aSignatures['laborable'], '2026-10-04'));

// Bizkaibus publica el mismo viaje (línea, número, paradas y salida) con horas de paso distintas según el día: el de
// laborable tarda más que el de festivo. Solo se fusionan si las horas coinciden.
$StopTimes = fn(array $aArrivals) => array_map(fn($iArrival) => ['arrival' => $iArrival, 'departure' => $iArrival + 2], $aArrivals);
$aLaborable = $StopTimes([52200, 53880, 54060]);
$aFestivo = $StopTimes([52200, 53160, 53280]);
$aLaborableUnMinutoDespues = $StopTimes([52260, 53940, 54120]);
$Expect('viajes con distintas horas de paso no se fusionan', Journeys::timingKeyFor($aLaborable, 52200) !== Journeys::timingKeyFor($aFestivo, 52200));
$Expect('viajes con las mismas horas de paso relativas sí se fusionan', Journeys::timingKeyFor($aLaborable, 52200) === Journeys::timingKeyFor($aLaborableUnMinutoDespues, 52260));
$Expect('las paradas sin hora no rompen la clave', Journeys::timingKeyFor([['arrival' => 100, 'departure' => 100], ['arrival' => null, 'departure' => null]], 100) !== '');

/*
 * Metro Bilbao (CTB): un calendario Lun-Jue (obranegvia2) y otro solo por fechas (obranegvia1) que lo
 * sustituye esos días. Las fechas sueltas no son un patrón semanal: deducir «todos los jueves» de dos
 * jueves duplicaba todos los trenes los jueves sin sustitución.
 */
$sZipPath = tempnam(sys_get_temp_dir(), 'gtfs');
$Zip = new ZipArchive();
$Zip->open($sZipPath, ZipArchive::OVERWRITE);
$Zip->addFromString('calendar.txt', "service_id,monday,tuesday,wednesday,thursday,friday,saturday,sunday,start_date,end_date\nbase,1,1,1,1,0,0,0,20261008,20261108\n");
$Zip->addFromString('calendar_dates.txt', "service_id,date,exception_type\nbase,20261008,2\nsustituto,20261008,1\nbase,20261013,2\nsustituto,20261013,1\nbase,20261015,2\nsustituto,20261015,1\n");
$Zip->close();
$Zip->open($sZipPath);
$aLiteral = Calendars::loadCalendars($Zip, true);
$aInferred = Calendars::loadCalendars($Zip, false);
$Zip->close();
unlink($sZipPath);
$Expect('Metro: un calendario solo por fechas no recibe días de la semana', $aLiteral['sustituto']['weekdayMask'] === 0);
$Expect('Metro: sus fechas quedan tal cual (8, 13 y 15 de octubre)', $aLiteral['sustituto']['includedDates'] === ['2026-10-08', '2026-10-13', '2026-10-15']);
$Expect('Metro: el calendario Lun-Jue conserva su máscara y sus días anulados', $aLiteral['base']['weekdayMask'] === 15 && $aLiteral['base']['excludedDates'] === ['2026-10-08', '2026-10-13', '2026-10-15']);
$Expect('loadCalendars sin modo literal sigue deduciendo el patrón semanal (lo usan otras redes; en Bizkaibus los viajes usan el calendario exacto)', $aInferred['sustituto']['weekdayMask'] === 8);

// Bizkaibus: el calendario de cada viaje es exacto dentro del periodo publicado. Antes, dos fechas de un mismo día de
// la semana bastaban para deducir «todos esos días», y el viaje salía también en festivos y semanas en las que no va.
$aWindow = Calendars::datesBetween('2026-10-14', '2026-12-14');
$Expect('datesBetween: 62 fechas del 14 oct al 14 dic, ambas incluidas', count($aWindow) === 62 && $aWindow[0] === '2026-10-14' && $aWindow[61] === '2026-12-14');
$Runs = fn(array $aDates) => Calendars::exactServiceDates(['mask' => 0, 'from' => '', 'to' => '', 'available' => $aDates, 'excluded' => []], $aWindow);

// Lunes a jueves todo el periodo salvo el festivo del martes 8 de diciembre (no figura en calendar_dates).
$aMonThu = [];
foreach ($aWindow as $sDate) {
    if ((int)(new DateTime($sDate))->format('N') <= 4 && $sDate !== '2026-12-08') {
        $aMonThu[] = $sDate;
    }
}
[$iMask, $aInc, $aExc] = Calendars::exactCalendarForWindow($Runs($aMonThu), $aWindow);
$Expect('lunes a jueves con el 8 de diciembre sin servicio: máscara L-J y ese festivo excluido', $iMask === 15 && $aInc === [] && $aExc === ['2026-12-08']);

// Solo dos viernes de nueve: no se deduce «todos los viernes».
[$iMask, $aInc, $aExc] = Calendars::exactCalendarForWindow($Runs(['2026-10-16', '2026-10-23']), $aWindow);
$Expect('solo dos viernes de nueve: sin máscara semanal, solo esas dos fechas', $iMask === 0 && $aInc === ['2026-10-16', '2026-10-23'] && $aExc === []);

// Todos los viernes del periodo: patrón semanal puro, sin fechas sueltas.
$aFridays = array_values(array_filter($aWindow, fn($sDay) => (int)(new DateTime($sDay))->format('N') === 5));
[$iMask, $aInc, $aExc] = Calendars::exactCalendarForWindow($Runs($aFridays), $aWindow);
$Expect('todos los viernes del periodo: máscara de viernes y ninguna fecha suelta', $iMask === 16 && $aInc === [] && $aExc === []);

// Un servicio que empieza a mitad de periodo no se rellena hacia atrás.
$aFromLater = array_values(array_filter($aMonThu, fn($sDay) => $sDay >= '2026-10-19'));
[$iMask, $aInc, $aExc] = Calendars::exactCalendarForWindow($Runs($aFromLater), $aWindow);
$Expect('servicio que empieza el lunes 19: el 14 y el 15 de octubre quedan excluidos', $iMask === 15 && in_array('2026-10-14', $aExc, true) && in_array('2026-10-15', $aExc, true));

// El calendario de calendar.txt cuenta dentro de su rango y las anulaciones lo recortan.
$aBase = Calendars::exactServiceDates(['mask' => 1, 'from' => '2026-10-19', 'to' => '2026-11-02', 'available' => [], 'excluded' => ['2026-10-26']], $aWindow);
$Expect('calendar.txt: los lunes de su rango menos el anulado (19 oct y 2 nov)', array_keys($aBase) === ['2026-10-19', '2026-11-02']);

// Variantes fusionadas (lunes a jueves + viernes): se unen sin perder el festivo.
$aUnion = $Runs($aMonThu) + $Runs($aFridays);
[$iMask, $aInc, $aExc] = Calendars::exactCalendarForWindow($aUnion, $aWindow);
$Expect('variantes L-J y V fusionadas: lunes a viernes menos el 8 de diciembre', $iMask === 31 && $aExc === ['2026-12-08'] && $aInc === []);

// Huella de sw.js (scripts/stamp-sw.php, la pone el despliegue): la misma si no cambia nada, otra si cambia un
// fichero, y cubre todo lo que el service worker guarda para no volver a pedirlo.
$sStampScript = __DIR__ . '/../scripts/stamp-sw.php';
$Stamp = function (string $sRoot, string $sArgs = '') use ($sStampScript): string {
    return (string)shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($sStampScript) . ' --root=' . escapeshellarg($sRoot) . ' ' . $sArgs . ' 2>&1');
};
$ReadHash = function (string $sRoot): string {
    preg_match("/^const SHELL_HASH = '([0-9a-f]*)';$/m", (string)file_get_contents($sRoot . '/sw.js'), $aMatch);
    return $aMatch[1] ?? 'sin línea';
};
$sWorker = (string)file_get_contents(__DIR__ . '/../sw.js');
$Expect('sw.js va al repositorio sin huella (la pone el despliegue)', preg_match("/^const SHELL_HASH = '';$/m", $sWorker) === 1);

$sStampDir = sys_get_temp_dir() . '/bide-stamp-' . getmypid();
mkdir($sStampDir . '/js', 0777, true);
mkdir($sStampDir . '/api/Config', 0777, true);
file_put_contents($sStampDir . '/api/Config/shell-hash.php', "<?php\n\nreturn '';\n");
copy(__DIR__ . '/../sw.js', $sStampDir . '/sw.js');
file_put_contents($sStampDir . '/js/a.js', 'uno');
file_put_contents($sStampDir . '/style-a.css', 'a {}');
$Stamp($sStampDir);
$sFirstHash = $ReadHash($sStampDir);
$Stamp($sStampDir);
$Expect('huella: 12 caracteres y la misma si no cambia nada', \strlen($sFirstHash) === 12 && $ReadHash($sStampDir) === $sFirstHash);
$Expect('huella: las páginas llevan la misma que sw.js', (require $sStampDir . '/api/Config/shell-hash.php') === $sFirstHash);
$Expect('la huella de las páginas va al repositorio vacía', (require __DIR__ . '/../api/Config/shell-hash.php') === '');
file_put_contents($sStampDir . '/js/a.js', 'dos');
$Stamp($sStampDir);
$Expect('huella: cambia si cambia un fichero de la app', $ReadHash($sStampDir) !== $sFirstHash);
array_map('unlink', [$sStampDir . '/sw.js', $sStampDir . '/js/a.js', $sStampDir . '/style-a.css', $sStampDir . '/api/Config/shell-hash.php']);
rmdir($sStampDir . '/js');
rmdir($sStampDir . '/api/Config');
rmdir($sStampDir . '/api');
rmdir($sStampDir);

$aStamped = array_flip(array_filter(explode("\n", $Stamp(__DIR__ . '/..', '--list'))));
preg_match('/SHELL_FILES = \[(.*?)\];/s', $sWorker, $aShell);
preg_match_all("/^\s*'\/([^']+)',$/m", $aShell[1] ?? '', $aShellPaths);
foreach (Core\Networks::all() as $aNetwork) {
    $aShellPaths[1][] = $aNetwork['brand']['icons'] . '/icon-192.png';
    $aShellPaths[1][] = $aNetwork['brand']['icons'] . '/icon-512.png';
}
$aUncovered = array_values(array_filter($aShellPaths[1], fn($sPath) => !isset($aStamped[$sPath])));
$sCoverage = 'huella: cubre todo lo que guarda el service worker (' . \count($aShellPaths[1]) . ' ficheros)';
if ($aUncovered !== []) {
    $sCoverage .= ': faltan ' . implode(', ', $aUncovered);
}
$Expect($sCoverage, \count($aShellPaths[1]) > 50 && $aUncovered === []);

// Sin feed_info.txt (Renfe), el periodo publicado es el que cubren los calendarios: del primer día al último.
$aSpanCalendars = [
    'L' => ['exact' => ['from' => '2026-11-02', 'to' => '2026-11-30', 'available' => []]],
    'X' => ['exact' => ['from' => '', 'to' => '', 'available' => ['2026-12-01']]],
];
$aSpan = Calendars::publishedWindow([], $aSpanCalendars);
$Expect('sin feed_info, el periodo publicado va del primer al último día de los calendarios', ($aSpan[0] ?? null) === '2026-11-02' && end($aSpan) === '2026-12-01' && count($aSpan) === 30);
// Solo fechas sueltas (CTB) y publicado un día sin servicio: el periodo empieza el día de la publicación.
$aCtbWindow = ['2026-12-09', '2026-12-10'];
$Expect('publicado un festivo sin servicio, el periodo empieza ese día', Calendars::fromPublicationDay($aCtbWindow, '2026-12-08') === ['2026-12-08', '2026-12-09', '2026-12-10']);
$Expect('publicado el día del primer viaje o después, el periodo no cambia', Calendars::fromPublicationDay($aCtbWindow, '2026-12-09') === $aCtbWindow && Calendars::fromPublicationDay($aCtbWindow, '2026-12-10') === $aCtbWindow);
$Expect('publicado con más de un puente de antelación, el periodo no cambia', Calendars::fromPublicationDay($aCtbWindow, '2026-12-01') === $aCtbWindow && Calendars::fromPublicationDay($aCtbWindow, null) === $aCtbWindow);
$PdoClosed = new PDO('sqlite::memory:');
$PdoClosed->exec("CREATE TABLE service_calendars (id TEXT, from_date TEXT, to_date TEXT, weekday_mask INTEGER);
    CREATE TABLE service_calendar_exceptions (calendar_id TEXT, date TEXT, available INTEGER);
    INSERT INTO service_calendars VALUES ('merged_63', '', '', 63), ('S', '', '', 64);
    INSERT INTO service_calendar_exceptions VALUES ('S', '2026-12-08', 1)");
Calendars::closeDays($PdoClosed, ['2026-12-08']);
$aClosed = $PdoClosed->query("SELECT calendar_id || ':' || available FROM service_calendar_exceptions ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
$Expect('el día sin viajes delante del periodo se cierra en los calendarios sin excepción ese día', $aClosed === ['S:1', 'merged_63:0'], implode(',', $aClosed));
$Expect('con feed_info, el periodo es el suyo', Calendars::publishedWindow(['feed_start_date' => '20261102', 'feed_end_date' => '20261104'], $aSpanCalendars) === ['2026-11-02', '2026-11-03', '2026-11-04']);

// GTFS de otros operadores: cabeceras con BOM (Álavabus), sin calendar.txt (Tuvisa) y rótulos con el destino entre
// paréntesis (Bilbobus). Un viaje sin rótulo va hacia su última parada.
$Stream = fopen('php://memory', 'r+');
fwrite($Stream, "\xEF\xBB\xBFtrip_id,arrival_time\n1,08:00:00\n");
rewind($Stream);
$Expect('la cabecera de un CSV con BOM se lee sin él', Gtfs::readCsvHeader($Stream) === ['trip_id', 'arrival_time']);
fclose($Stream);

$sZipPath = tempnam(sys_get_temp_dir(), 'bide-gtfs-');
$Zip = new ZipArchive();
$Zip->open($sZipPath, ZipArchive::OVERWRITE);
$Zip->addFromString('calendar_dates.txt', "service_id,date,exception_type\nLAB,20261102,1\nLAB,20261103,1\n");
$Zip->close();
$Zip->open($sZipPath);
$aDatesOnly = Calendars::loadCalendars($Zip);
$Zip->close();
unlink($sZipPath);
$Expect('sin calendar.txt, cada servicio sale de calendar_dates.txt', isset($aDatesOnly['LAB']) && $aDatesOnly['LAB']['activeDateCount'] === 2);

// Tarifas del GTFS (Build\Fares): la zona de cada parada (la de su estación si no trae) y las reglas sin repetir, con
// dos decimales; para el planificador, solo las de líneas que existen y con un precio comprobado de la ficha.
$sZipPath = tempnam(sys_get_temp_dir(), 'bide-gtfs-');
$Zip = new ZipArchive();
$Zip->open($sZipPath, ZipArchive::OVERWRITE);
$Zip->addFromString('stops.txt', "stop_id,stop_name,zone_id,location_type,parent_station\n1,Ariz,B0,1,\n1.0,Ariz,,0,1\n"
    . "7.0,Moyua,A,0,7\n9,Sin zona,,0,\n");
$Zip->addFromString('fare_attributes.txt', "fare_id,price,currency_type\nUNA,   2.00000,EUR\nDOS,2.2,EUR\n");
$Zip->addFromString('fare_rules.txt', "fare_id,route_id,origin_id,destination_id\nUNA,MB,A,A\nDOS,MB,A,B0\nDOS,MB,A,B0\n"
    . "NO,MB,B0,B0\n");
$Zip->close();
$Zip->open($sZipPath);
$aFareZones = Fares::stopZones($Zip, ['1', '7', '9']);
$aFareRules = Fares::rules($Zip);
$Zip->close();
unlink($sZipPath);
$Expect('tarifas: la zona de cada parada de la base, la de su estación si no trae la suya, y sin zona no sale',
    $aFareZones === ['1' => 'B0', '7' => 'A']);
$Expect('tarifas: cada regla una vez, con su precio en dos decimales, y sin las de una tarifa que no existe',
    $aFareRules === [['MB', 'A', 'A', '2.00'], ['MB', 'A', 'B0', '2.20']]);
$FarePdo = new PDO('sqlite::memory:');
$FarePdo->exec('CREATE TABLE stops (id TEXT PRIMARY KEY)');
$FarePdo->exec('CREATE TABLE lines (id TEXT PRIMARY KEY)');
$FarePdo->exec("INSERT INTO stops VALUES ('1'), ('7'), ('8')");
$FarePdo->exec("INSERT INTO lines VALUES ('MB'), ('L5')");
$aFareWarnings = [];
$FareWarn = function (string $sText) use (&$aFareWarnings): void {
    $aFareWarnings[] = $sText;
};
$Expect('tarifas: una base sin ellas no da nada al planificador', Fares::plannerData($FarePdo, ['prices' => ['2.00']], $FareWarn) === null);
Fares::save($FarePdo, ['1' => 'B0', '7' => 'A', '8' => 'A', '99' => 'A'], [['MB', 'A', 'A', '2.00'], ['MB', 'A', 'B0', '2.20'],
    ['MB', 'B0', 'B0', '1.30'], ['XX', 'A', 'A', '2.00'], ['L5', 'A', 'A', '2.00'], ['L5', 'A', 'A', '2.25']]);
$aFarePlan = Fares::plannerData($FarePdo, ['prices' => ['2.00', '2.20', '2.25']], $FareWarn);
$Expect('tarifas para el planificador: sin el precio que no está comprobado, sin la línea que no existe ni la que tiene dos precios',
    $aFarePlan['rules'] === [['MB', 'A', 'A', '2.00'], ['MB', 'A', 'B0', '2.20']] && count($aFareWarnings) === 2);
$Expect('tarifas para el planificador: las zonas de las paradas que existen', $aFarePlan['zones'] === ['A' => ['7', '8'], 'B0' => ['1']]);
// El operador ha subido las tarifas y su GTFS aún no: gtfs_before, mientras todos los suyos sean de antes.
$aRaised = ['prices' => ['1.40', '2.10', '2.30', '2.35'],
    'gtfs_before' => ['1.30' => '1.40', '2.00' => '2.10', '2.20' => '2.30', '2.25' => '2.35']];
$Expect('tarifas subidas que el GTFS aún no trae: las de ahora, y no hay ninguna sin comprobar',
    Fares::plannerData($FarePdo, $aRaised, $FareWarn)['rules'] === [['MB', 'A', 'A', '2.10'], ['MB', 'A', 'B0', '2.30'], ['MB', 'B0', 'B0', '1.40']]
    && Fares::unverifiedPrices($FarePdo, $aRaised) === []);
$FarePdo->exec("UPDATE fare_rules SET price = '2.30' WHERE price = '2.20'");
$Expect('en cuanto el GTFS trae uno que no es de antes, valen los suyos y los viejos salen como no comprobados',
    Fares::plannerData($FarePdo, $aRaised, $FareWarn)['rules'] === [['MB', 'A', 'B0', '2.30']]
    && Fares::unverifiedPrices($FarePdo, $aRaised) === ['1.30', '2.00', '2.25']);
$FarePdo->exec("UPDATE fare_rules SET price = '2.20' WHERE price = '2.30'");
$FarePdo->exec("UPDATE fare_zones SET zone_id = '1'");
$FarePdo->exec("UPDATE fare_rules SET origin_zone = '1', destination_zone = '1' WHERE origin_zone = 'A' AND destination_zone = 'A'");
$Expect('tarifas para el planificador: con una sola zona en la red, solo el precio de cada línea y sin zonas',
    Fares::plannerData($FarePdo, ['prices' => ['2.00', '2.20', '2.25']], $FareWarn) === ['rules' => [['MB', '', '', '2.00']]]);

$Expect('nombre de línea con su código delante: sin él', Gtfs::withoutCode('L1 - Zaisa-ospitalea', 'L1') === 'Zaisa-ospitalea'
    && Gtfs::withoutCode('uk01-azkoitia', 'UK01') === 'azkoitia');
$Expect('nombre de línea sin su código delante o que es solo el código: igual', Gtfs::withoutCode('L10 - Behobia', 'L1') === 'L10 - Behobia'
    && Gtfs::withoutCode('L1 -', 'L1') === 'L1 -' && Gtfs::withoutCode('Gautxori', '') === 'Gautxori');

$sNavarraCodes = Core\Networks::get('navarra')['gtfs']['line_code_pattern'];
$Expect('código de línea: el número sin el del contrato (Navarra); lo que no casa o sin patrón, igual',
    Gtfs::lineCode('NAV002L322', $sNavarraCodes) === '322' && Gtfs::lineCode('L370NAV004', $sNavarraCodes) === '370'
    && Gtfs::lineCode('400', $sNavarraCodes) === '400' && Gtfs::lineCode('NAV002', $sNavarraCodes) === 'NAV002' && Gtfs::lineCode('L1', null) === 'L1');
$sCodesZip = sys_get_temp_dir() . '/bide-line-codes-' . getmypid() . '.zip';
$CodesZip = new ZipArchive();
$CodesZip->open($sCodesZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$CodesZip->addFromString('routes.txt', "route_id,route_short_name,route_long_name\n322,NAV002L322,Tafalla - Pamplona/Iruña\n377,L377NAV004,L377NAV004 SF Fuegos\n");
$CodesZip->close();
$CodesZip->open($sCodesZip);
$aCodeRoutes = Gtfs::loadRoutes($CodesZip, null, null, $sNavarraCodes);
$aRawRoutes = Gtfs::loadRoutes($CodesZip, null);
$CodesZip->close();
unlink($sCodesZip);
$Expect('líneas con line_code_pattern: el número en el código y sin el código largo en el nombre; sin él, como las da el operador',
    array_column($aCodeRoutes, 'name', 'code') === [322 => 'Tafalla - Pamplona/Iruña', 377 => 'SF Fuegos']
    && array_column($aRawRoutes, 'code') === ['NAV002L322', 'L377NAV004']);

// Irunbus escribe «San Juan-artia» o «Fermín Calbetón-guilló»: mayúscula tras «letra + -» y nada más.
$Expect('mayúscula tras «letra + -»: «San Juan-Artia», «Fermín Calbetón-Guilló», «San Juan-Ventas-Txingudi Mg»',
    Gtfs::capitalAfterHyphen('San Juan-artia') === 'San Juan-Artia' && Gtfs::capitalAfterHyphen('Fermín Calbetón-guilló') === 'Fermín Calbetón-Guilló'
    && Gtfs::capitalAfterHyphen('San Juan-ventas-txingudi Mg') === 'San Juan-Ventas-Txingudi Mg' && Gtfs::capitalAfterHyphen('Zaisa-ñ') === 'Zaisa-Ñ');
$Expect('mayúscula tras el guion: ni tras un espacio, ni en «letra - letra», ni tras un número, ni en lo que ya la lleva',
    Gtfs::capitalAfterHyphen('Iglesia-dario De Regoyos, 4 (irun)') === 'Iglesia-Dario De Regoyos, 4 (irun)'
    && Gtfs::capitalAfterHyphen('Irun - Fermín Calbetón Kalea 3') === 'Irun - Fermín Calbetón Kalea 3'
    && Gtfs::capitalAfterHyphen('Deba - N-634- trenbide') === 'Deba - N-634- trenbide' && Gtfs::capitalAfterHyphen('Lasarte-Oria') === 'Lasarte-Oria');
$Expect('nombre de línea: mayúscula tras «letra + -», sin tocar las palabras pequeñas ni lo que va tras un espacio',
    Gtfs::tidyRouteName('L3 - San Juan-artia', 'L3') === 'San Juan-Artia' && Gtfs::tidyRouteName('Zaisa-ospitalea por el centro', 'L1') === 'Zaisa-Ospitalea por el centro'
    && Gtfs::tidyRouteName('Uk01-azkoitia>azpeitia>zestoa', 'UK01') === 'Azkoitia - Azpeitia - Zestoa');
[$aCapRoutes, $aCapStops, $aCapTrips] = Gtfs::withCapitalAfterHyphen(
    ['3' => ['code' => 'L3', 'name' => 'San Juan-artia']],
    ['1592' => ['name' => 'Fermín Calbetón-guilló', 'lat' => 43.3]],
    ['t1' => ['routeId' => '3', 'headsign' => 'Irun-txingudi Merkatalgunea'], 't2' => ['routeId' => '3', 'headsign' => '']]
);
$Expect('con gtfs.capital_after_hyphen: en los nombres de línea y de parada y en los rótulos, sin tocar lo demás',
    $aCapRoutes['3'] === ['code' => 'L3', 'name' => 'San Juan-Artia'] && $aCapStops['1592'] === ['name' => 'Fermín Calbetón-Guilló', 'lat' => 43.3]
    && $aCapTrips['t1']['headsign'] === 'Irun-Txingudi Merkatalgunea' && $aCapTrips['t2']['headsign'] === '');
$Expect('mayúscula tras el guion solo en unos nombres: «Lasarte-Oria - Goiegi», y «Sasoeta-ko» se queda', Gtfs::capitalAfterHyphen('Lasarte-oria - Goiegi', ['Lasarte-Oria']) === 'Lasarte-Oria - Goiegi'
    && Gtfs::capitalAfterHyphen('Sasoeta-ko geltokia', ['Lasarte-Oria']) === 'Sasoeta-ko geltokia');
$CapitalAfterHyphen = fn(string $sNetwork) => !empty(Core\Networks::get($sNetwork)['gtfs']['capital_after_hyphen']);
$Expect('mayúscula tras el guion en Irunbus, y no donde está bien escrito: «Cambo-les-Bains» (SNCF, Txik Txak), «Sasoeta-ko» (Lasarte, solo el nombre del pueblo)',
    $CapitalAfterHyphen('irunbus') && $CapitalAfterHyphen('errenteria') && !$CapitalAfterHyphen('sncf') && !$CapitalAfterHyphen('txiktxak')
    && Core\Networks::get('lasarte')['gtfs']['capital_after_hyphen'] === ['Lasarte-Oria']);

$sBilbobusPattern = '/\(([^)]+)\)\s*$/';
$Expect('rótulo con patrón: el destino es su primer grupo', Gtfs::headsignByPattern($sBilbobusPattern, 'PT-Semana / (PLAZA BIRIBILA)') === 'PLAZA BIRIBILA');
$Expect('rótulo que no encaja en el patrón: vacío, para usar la última parada', Gtfs::headsignByPattern($sBilbobusPattern, 'PT-Semana/Incorporación') === '');

$aNightBus = Gtfs::withoutDayJumps([
    ['seqOrder' => 2, 'stopId' => 'B', 'arrival' => 1330, 'departure' => 1330, 'distance' => null],
    ['seqOrder' => 1, 'stopId' => 'A', 'arrival' => 0, 'departure' => 0, 'distance' => null],
    ['seqOrder' => 3, 'stopId' => 'C', 'arrival' => 87790, 'departure' => 87790, 'distance' => null],
]);
$Expect('una hora escrita como del día siguiente («24:23» tras «00:22») se corrige', array_column($aNightBus, 'arrival') === [0, 1330, 1390]);
$aLateNight = Gtfs::withoutDayJumps([
    ['seqOrder' => 1, 'stopId' => 'A', 'arrival' => 85800, 'departure' => 85800, 'distance' => null],
    ['seqOrder' => 2, 'stopId' => 'B', 'arrival' => 87000, 'departure' => 87000, 'distance' => null],
]);
$Expect('un viaje que de verdad pasa la medianoche no cambia', array_column($aLateNight, 'arrival') === [85800, 87000]);

$PdoStops = new PDO('sqlite::memory:');
$PdoStops->exec('CREATE TABLE stops (id TEXT PRIMARY KEY, name TEXT)');
$PdoStops->exec("INSERT INTO stops VALUES ('9', 'Atxuri')");
$LastStopName = $PdoStops->prepare('SELECT name FROM stops WHERE id = ?');
$Expect('un viaje sin rótulo va hacia su última parada', Journeys::patternHeadsign('', '9', $LastStopName) === 'Atxuri');
$Expect('un viaje con rótulo lo conserva', Journeys::patternHeadsign('Miribilla', '9', $LastStopName) === 'Miribilla');

/*
 * Trazados del GTFS que no casan con sus paradas: una línea recta hacia el norte, 4 paradas cada 1000 m. Un trazado
 * dibujado del final al principio se pone del derecho, y unos metros del GTFS que no caen sobre la parada se miden de
 * nuevo sobre el trazado.
 */
$ShapeFixture = function (bool $bReversed, array $aStopMeters): PDO {
    $Pdo = new PDO('sqlite::memory:');
    $Pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $Pdo->exec('
        CREATE TABLE stops (id TEXT PRIMARY KEY, lat REAL, lon REAL);
        CREATE TABLE service_journeys (id TEXT PRIMARY KEY, shape_id TEXT);
        CREATE TABLE passing_times (service_journey_id TEXT, seq_order INTEGER, stop_id TEXT, dist_m REAL);
        CREATE TABLE shapes (id TEXT PRIMARY KEY, points TEXT);
    ');
    $dLatPerMeter = 1 / 111320;
    $aPoints = [];
    for ($iMeters = 0; $iMeters <= 3000; $iMeters += 100) {
        $aPoints[] = [43.2 + $iMeters * $dLatPerMeter, -2.9, (float)$iMeters];
    }
    if ($bReversed) {
        $aPoints = array_map(fn($aPoint) => [43.2 + (3000 - $aPoint[2]) * $dLatPerMeter, -2.9, $aPoint[2]], $aPoints);
    }
    $Pdo->prepare('INSERT INTO shapes VALUES (?, ?)')->execute(['SH', json_encode($aPoints)]);
    $Pdo->exec("INSERT INTO service_journeys VALUES ('J', 'SH')");
    foreach ($aStopMeters as $i => $dMeters) {
        $Pdo->prepare('INSERT INTO stops VALUES (?, ?, ?)')->execute(['S' . $i, 43.2 + $i * 1000 * $dLatPerMeter, -2.9]);
        $Pdo->prepare('INSERT INTO passing_times VALUES (?, ?, ?, ?)')->execute(['J', $i + 1, 'S' . $i, $dMeters]);
    }
    return $Pdo;
};
$Distances = fn(PDO $Pdo) => array_map(fn($dMeters) => (int)round((float)$dMeters), $Pdo->query("SELECT dist_m FROM passing_times ORDER BY seq_order")->fetchAll(PDO::FETCH_COLUMN));
$FirstPoint = fn(PDO $Pdo) => json_decode((string)$Pdo->query("SELECT points FROM shapes")->fetchColumn(), true)[0];

$Pdo = $ShapeFixture(false, [0, 1000, 2000, 3000]);
$aTotals = Shapes::align($Pdo);
$Expect('un trazado que casa con sus paradas no se toca', $aTotals === ['reversed' => 0, 'remeasured' => 0, 'measured' => 0, 'orphaned' => 0] && $Distances($Pdo) === [0, 1000, 2000, 3000]);

$Pdo = $ShapeFixture(false, [0, 1000, 2000, 3000]);
$Pdo->exec("UPDATE service_journeys SET shape_id = 'NO-EXISTE'");
$aTotals = Shapes::align($Pdo);
$Expect('un viaje con un trazado que el GTFS no trae se queda sin trazado', $aTotals['orphaned'] === 1 && $Pdo->query("SELECT shape_id FROM service_journeys")->fetchColumn() === null);

$Pdo = $ShapeFixture(true, [0, 1000, 2000, 3000]);
$aTotals = Shapes::align($Pdo);
$aFirst = $FirstPoint($Pdo);
$Expect('un trazado dibujado al revés se pone del derecho: empieza en la primera parada', $aTotals['reversed'] === 1 && abs($aFirst[0] - 43.2) < 1e-6 && $aFirst[2] == 0);
$Expect('con el trazado del derecho, cada parada cae a sus metros', $Distances($Pdo) === [0, 1000, 2000, 3000]);

$Pdo = $ShapeFixture(false, [null, null, null, null]);
$aTotals = Shapes::align($Pdo);
$Expect('un viaje sin metros en el GTFS los recibe, medidos sobre su trazado', $aTotals['remeasured'] === 1 && $Distances($Pdo) === [0, 1000, 2000, 3000]);

// Un GTFS sin metros en el trazado (todos a 0) ni en las paradas: el trazado los recibe sumando de punto a punto, y
// las paradas, medidas sobre él; también si está dibujado al revés.
$WithoutMeters = function (PDO $Pdo): void {
    $aPoints = json_decode((string)$Pdo->query('SELECT points FROM shapes')->fetchColumn(), true);
    $Pdo->prepare('UPDATE shapes SET points = ?')->execute([json_encode(array_map(fn($aPoint) => [$aPoint[0], $aPoint[1], 0], $aPoints))]);
};
$LastPoint = function (PDO $Pdo): array {
    $aPoints = json_decode((string)$Pdo->query('SELECT points FROM shapes')->fetchColumn(), true);
    return $aPoints[\count($aPoints) - 1];
};
$Pdo = $ShapeFixture(false, [null, null, null, null]);
$WithoutMeters($Pdo);
$aTotals = Shapes::align($Pdo);
$Expect('un trazado sin metros los recibe: 3000 m al final', $aTotals['measured'] === 1 && abs($LastPoint($Pdo)[2] - 3000) < 1);
$Expect('y sus paradas, medidas sobre él', $Distances($Pdo) === [0, 1000, 2000, 3000]);
$Pdo = $ShapeFixture(false, [null, null, null, null]);
$aPoints = json_decode((string)$Pdo->query('SELECT points FROM shapes')->fetchColumn(), true);
$aPoints = array_map(fn($aPoint) => [$aPoint[0], $aPoint[1], 0], $aPoints);
$aPoints[\count($aPoints) - 1][2] = 3000;
$Pdo->prepare('UPDATE shapes SET points = ?')->execute([json_encode($aPoints)]);
$aTotals = Shapes::align($Pdo);
$Expect('metros a 0 salvo el último (Bilbobus) cuentan como sin metros', $aTotals['measured'] === 1 && $Distances($Pdo) === [0, 1000, 2000, 3000]);
$Pdo = $ShapeFixture(true, [null, null, null, null]);
$WithoutMeters($Pdo);
$aTotals = Shapes::align($Pdo);
$Expect('un trazado sin metros y al revés se pone del derecho y se mide', $aTotals['measured'] === 1 && $aTotals['reversed'] === 1 && abs($FirstPoint($Pdo)[0] - 43.2) < 1e-6 && $Distances($Pdo) === [0, 1000, 2000, 3000]);

$Pdo = $ShapeFixture(false, [0, 700, 1500, 2600]);
$aTotals = Shapes::align($Pdo);
$Expect('unos metros del GTFS que no caen sobre la parada se miden de nuevo sobre el trazado', $aTotals['remeasured'] === 1 && $Distances($Pdo) === [0, 1000, 2000, 3000]);


// Un tren publicado en varios viajes: el contenido en otro más largo del mismo número y calendario se junta con él.
$MergePdo = new PDO('sqlite::memory:');
Build\Schema::createSchema($MergePdo);
$InsertJourney = $MergePdo->prepare('INSERT INTO service_journeys (id, line_id, journey_pattern_id, trip_number,
    calendar_id, wheelchair_accessible) VALUES (?, ?, ?, ?, ?, ?)');
$InsertTime = $MergePdo->prepare('INSERT INTO passing_times (service_journey_id, seq_order, stop_id, arrival_seconds, departure_seconds) VALUES (?, ?, ?, ?, ?)');
$aJourneys = [
    ['0001112026-11-09', 'c1', [['A', 100], ['B', 200], ['C', 300]], 1],
    ['0001122026-11-09', 'c1', [['B', 200], ['C', 300]], 1],
    ['0001132026-11-09', 'c1', [['A', 100], ['B', 200]], 0],
    ['0001142026-11-09', 'c1', [['B', 250], ['C', 300]], 1],
    ['0001212026-11-09', 'c1', [['B', 200], ['C', 300]], 1],
    ['0001162026-11-09', 'c2', [['B', 200], ['C', 300]], 2],
];
foreach ($aJourneys as [$sId, $sCalendar, $aStops, $iWheelchair]) {
    $InsertJourney->execute([$sId, 'L', 'P', $sId, $sCalendar, $iWheelchair]);
    foreach ($aStops as $iSeq => [$sStop, $iTime]) {
        $InsertTime->execute([$sId, $iSeq + 1, $sStop, $iTime, $iTime]);
    }
}
$iMerged = Build\Schema::mergeSameTrains($MergePdo, 5);
$aLeft = $MergePdo->query('SELECT id FROM service_journeys ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
$aAliases = $MergePdo->query('SELECT trip_id, service_journey_id FROM trip_aliases ORDER BY trip_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$Expect('mismo tren: los tramos contenidos en el largo se juntan con él', $iMerged === 2 && $aAliases === ['0001122026-11-09' => '0001112026-11-09', '0001132026-11-09' => '0001112026-11-09']);
$Expect('otra hora, otro número de tren u otro calendario: viaje aparte', $aLeft === ['0001112026-11-09', '0001142026-11-09', '0001162026-11-09', '0001212026-11-09']);
$aMergedWheelchair = $MergePdo->query('SELECT id, wheelchair_accessible FROM service_journeys ORDER BY id')
    ->fetchAll(PDO::FETCH_KEY_PAIR);
$Expect('mismo tren: accesible (1) junto con uno sin dato (0) queda sin dato; los que no se juntan, como venían',
    $aMergedWheelchair === ['0001112026-11-09' => 0, '0001142026-11-09' => 1, '0001162026-11-09' => 2,
        '0001212026-11-09' => 1]);
$Expect('viajes fusionados: accesible solo si lo son todos, no accesible si uno no lo es, y si no, sin dato',
    Gtfs::mergedWheelchair([1, 1]) === 1 && Gtfs::mergedWheelchair([1, 2, 0]) === 2
    && Gtfs::mergedWheelchair([1, 0]) === 0 && Gtfs::mergedWheelchair([0]) === 0);

// Una variante sin nombre o sin uno de sus extremos se nombra con sus paradas extremas; las demás, como vienen.
$NamePdo = new PDO('sqlite::memory:');
Build\Schema::createSchema($NamePdo);
$InsertNameLine = $NamePdo->prepare('INSERT INTO lines (id, code, name, name_normalized) VALUES (?, ?, ?, ?)');
$InsertNameStop = $NamePdo->prepare('INSERT INTO stops (id, name, name_normalized, lat, lon) VALUES (?, ?, ?, 0, 0)');
$InsertNamePattern = $NamePdo->prepare('INSERT INTO journey_pattern_stops (journey_pattern_id, seq_order, stop_id) VALUES (?, ?, ?)');
$InsertNameJourney = $NamePdo->prepare('INSERT INTO service_journeys (id, line_id, journey_pattern_id, calendar_id)
    VALUES (?, ?, ?, ?)');
foreach (['K' => 'Karrantza', 'M' => 'Muskiz', 'B' => 'Bilbao la Concordia'] as $sStop => $sStopName) {
    $InsertNameStop->execute([$sStop, $sStopName, $sStopName]);
}
foreach (['P' => ['K', 'M', 'B'], 'Q' => ['B', 'K']] as $sPattern => $aPatternStops) {
    foreach ($aPatternStops as $iSeq => $sStop) {
        $InsertNamePattern->execute([$sPattern, $iSeq + 1, $sStop]);
    }
}
foreach (['L1' => '-Bilbao La Concordia', 'L2' => 'Bilbao La Concordia -', 'L3' => '-', 'L4' => 'Abando -Santurtzi'] as $sLine => $sLineName) {
    $InsertNameLine->execute([$sLine, 'C5', $sLineName, $sLineName]);
}
foreach ([['J1', 'L1', 'P'], ['J2', 'L2', 'Q'], ['J3', 'L4', 'P']] as [$sJourney, $sLine, $sPattern]) {
    $InsertNameJourney->execute([$sJourney, $sLine, $sPattern, 'c']);
}
$iLinesNamed = Build\Schema::nameLinesFromStops($NamePdo);
$aLineNames = $NamePdo->query('SELECT id, name FROM lines ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
$Expect('variante sin un extremo: se nombra con sus paradas extremas; sin viajes o con nombre entero, como viene',
    $iLinesNamed === 2 && $aLineNames === ['L1' => 'Karrantza – Bilbao la Concordia', 'L2' => 'Bilbao la Concordia – Karrantza',
        'L3' => '-', 'L4' => 'Abando -Santurtzi']);

// Una línea que el operador publica con otro id y el mismo recorrido: su id viejo lleva a la nueva. Una que desaparece
// no lleva a ninguna; una equivalencia de ayer sigue si su línea sigue, y las de la ficha valen si la línea existe.
$AliasDb = function (string $sPath, array $aLines): PDO {
    $Pdo = new PDO('sqlite:' . $sPath);
    Build\Schema::createSchema($Pdo);
    $InsertLine = $Pdo->prepare('INSERT INTO lines (id, code, name, name_normalized) VALUES (?, ?, ?, ?)');
    $InsertStop = $Pdo->prepare('INSERT INTO journey_pattern_stops (journey_pattern_id, seq_order, stop_id) VALUES (?, ?, ?)');
    $InsertJourney = $Pdo->prepare('INSERT INTO service_journeys (id, line_id, journey_pattern_id, calendar_id) VALUES (?, ?, ?, ?)');
    foreach ($aLines as $sLine => $aStops) {
        $InsertLine->execute([$sLine, $sLine, $sLine, $sLine]);
        foreach ($aStops as $iSeq => $sStop) {
            $InsertStop->execute(['P' . $sLine, $iSeq + 1, $sStop]);
        }
        $InsertJourney->execute(['J' . $sLine, $sLine, 'P' . $sLine, 'c']);
    }
    return $Pdo;
};
$sAliasDir = sys_get_temp_dir() . '/alias-' . getmypid();
mkdir($sAliasDir);
$Yesterday = $AliasDb($sAliasDir . '/ayer.sqlite', ['E1' => ['A', 'B', 'C', 'D'], 'GONE' => ['X', 'Y'], 'SAME' => ['M', 'N']]);
$Yesterday->exec("INSERT INTO line_aliases (old_id, line_id) VALUES ('OLDEST', 'E1'), ('DEAD', 'NONE')");
$Today = $AliasDb($sAliasDir . '/hoy.sqlite', ['L62' => ['A', 'B', 'C', 'E'], 'SAME' => ['M', 'N'], 'OTHER' => ['X', 'Q', 'R', 'S']]);
// IDLE sigue en la base sin viajes hoy: comparte las paradas de L62, pero no ha cambiado de id.
$Yesterday->exec("INSERT INTO lines (id, code, name, name_normalized) VALUES ('IDLE', 'IDLE', 'IDLE', 'IDLE')");
$Yesterday->exec("INSERT INTO journey_pattern_stops (journey_pattern_id, seq_order, stop_id) VALUES ('PIDLE', 1, 'A'), ('PIDLE', 2, 'B'), ('PIDLE', 3, 'C'), ('PIDLE', 4, 'E')");
$Yesterday->exec("INSERT INTO service_journeys (id, line_id, journey_pattern_id, calendar_id) VALUES ('JIDLE', 'IDLE', 'PIDLE', 'c')");
$Today->exec("INSERT INTO lines (id, code, name, name_normalized) VALUES ('IDLE', 'IDLE', 'IDLE', 'IDLE')");
$iCarried = Build\Schema::carryLineAliases($Today, $sAliasDir . '/ayer.sqlite');
$iManual = Build\Schema::addLineAliases($Today, ['MANUAL' => 'SAME', 'SAME' => 'L62', 'LOST' => 'NOPE', 'IDLE' => 'L62']);
$aAliases = $Today->query('SELECT old_id, line_id FROM line_aliases ORDER BY old_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$Expect('línea con id nuevo y el mismo recorrido: el viejo lleva a la nueva, también la equivalencia de ayer que iba a él',
    $iCarried === 2 && $aAliases['E1'] === 'L62' && $aAliases['OLDEST'] === 'L62');
$Expect('línea que desaparece o equivalencia sin línea: sin equivalencia',
    !isset($aAliases['GONE']) && !isset($aAliases['DEAD']));
$Expect('una línea que sigue en la base sin viajes hoy no se apunta como otra (ni a mano)', !isset($aAliases['IDLE']));
$Expect('ficha (gtfs.line_aliases): vale si la línea existe y el id viejo no es una línea de hoy',
    $iManual === 1 && $aAliases['MANUAL'] === 'SAME' && !isset($aAliases['SAME']) && !isset($aAliases['LOST']));
$aAliasLine = (new Models\LineModel($Today))->find('E1');
$Expect('LineModel::find con el id viejo da la línea de ahora, con su id nuevo',
    $aAliasLine !== null && $aAliasLine['id'] === 'L62' && (new Models\LineModel($Today))->find('GONE') === null);
// Renfe larga distancia: el id del viaje lleva la fecha de su versión del GTFS; el directo, a veces la de otra.
$Dated = $AliasDb($sAliasDir . '/fechas.sqlite', ['L' => ['A', 'B']]);
$Dated->exec("INSERT INTO service_calendars (id, from_date, to_date, weekday_mask) VALUES ('NOV', '', '', 0), ('DIC', '', '', 0)");
$Dated->exec("INSERT INTO service_calendar_exceptions (calendar_id, date, available) VALUES ('NOV', '2026-11-22', 1), ('DIC', '2026-12-13', 1)");
$Dated->exec("INSERT INTO service_journeys (id, line_id, journey_pattern_id, calendar_id) VALUES ('T-NOV', 'L', 'PL', 'NOV'), ('T-DIC', 'L', 'PL', 'DIC')");
$Dated->exec("INSERT INTO trip_aliases (trip_id, service_journey_id) VALUES ('0053012026-11-22', 'T-NOV'), ('0053012026-12-13', 'T-DIC')");
$DatedModel = new Models\ServiceJourney($Dated);
$aDatedIds = $DatedModel->journeyIdsForTripRefs(['0053012026-11-21', '0099012026-11-21'], new DateTime('2026-11-22'));
$Expect('id con la fecha de otra versión del GTFS: el tren de la base que circula ese día; otro tren, nada',
    $aDatedIds === ['0053012026-11-21' => 'T-NOV']);
$Expect('sin el día, el id con otra fecha no casa', $DatedModel->journeyIdsForTripRefs(['0053012026-11-21']) === []);
$Dated = null;
$DatedModel = null;
$Yesterday = null;
$Today = null;
array_map('unlink', glob($sAliasDir . '/*'));
rmdir($sAliasDir);

// ===== Paradas renumeradas (stop_aliases): el id viejo lleva a la parada de ahora =====
// Cada parada: [nombre, metros al norte de Irun, metros al este, estación, andén].
$StopsDb = function (string $sPath, array $aStops): PDO {
    $Pdo = new PDO('sqlite:' . $sPath);
    $Pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $Pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    Build\Schema::createSchema($Pdo);
    $Insert = $Pdo->prepare('INSERT INTO stops (id, name, name_normalized, lat, lon, station_id, platform_label) VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($aStops as $sId => $aStop) {
        [$sName, $dNorth, $dEast] = $aStop;
        $Insert->execute([(string)$sId, $sName, Models\Search::normalize($sName), 43.3393 + $dNorth / 111320, -1.7882 + $dEast / 81000,
            $aStop[3] ?? null, $aStop[4] ?? null]);
    }
    return $Pdo;
};
$sRenumberDir = sys_get_temp_dir() . '/renumeradas-' . getmypid();
mkdir($sRenumberDir);
$RenumberYesterday = $StopsDb($sRenumberDir . '/ayer.sqlite', [
    '1592' => ['Fermín Calbetón-guilló', 0, 0], '1517' => ['Irun - Fermín Calbetón Kalea 3', 0, 60],
    'LEJOS' => ['Plaza', 1000, 0], 'CERCA' => ['Calle Estación, 7', 2000, 0], 'MEDIO' => ['Kalea', 3000, 0],
    'ACERA1' => ['Plaza Bi', 4000, 0], 'ACERA2' => ['Plaza Bi', 4025, 0], 'SIGUE' => ['Elizatxo', 5020, 0],
    'QUITADA' => ['Elizatxo', 5000, 0], 'ANDEN1' => ['Abando', 6000, 0, 'EST', '1'], 'ANDEN2' => ['Abando', 6000, 0, 'EST', '2'],
    'EST' => ['Abando', 6000, 0],
]);
$RenumberYesterday->exec("INSERT INTO stop_aliases (old_id, stop_id) VALUES ('MUYVIEJA', '1592'), ('MUERTA', 'NINGUNA'), ('VUELVE', '1517')");
$RenumberToday = $StopsDb($sRenumberDir . '/hoy.sqlite', [
    '12004' => ['Fermín Calbetón-Guilló', 0, 0], '1517' => ['Irun - Fermín Calbetón Kalea 3', 0, 60],
    'LEJOS2' => ['Plaza', 1200, 0], 'CERCA2' => ['Geltoki Kalea 7', 2005, 0], 'MEDIO2' => ['Beste Kalea', 3030, 0],
    'T1' => ['Plaza bi', 4026, 0], 'T2' => ['Plaza bi', 4000, 0], 'SIGUE' => ['Elizatxo', 5020, 0],
    'ANDEN-B' => ['Abando', 6000, 0, 'EST', '2'], 'ANDEN-A' => ['Abando', 6000, 0, 'EST', '1'], 'EST' => ['Abando', 6000, 0],
    'ABANDO' => ['Abando', 6001, 0], 'VUELVE' => ['Lejos de todo', 9000, 0],
]);
$aRenumberSeeds = ['MEDIO' => 'MEDIO2', 'SEMBRADA' => '1517', '1517' => '12004', 'SINDESTINO' => 'NOPE'];
$aRenumbered = Build\StopAliases::save($RenumberToday, $RenumberYesterday, $aRenumberSeeds);
$aStopAliases = $RenumberToday->query('SELECT old_id, stop_id FROM stop_aliases ORDER BY old_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$Expect('parada renumerada con el mismo nombre (sin contar mayúsculas) en el mismo sitio: el id viejo lleva a la nueva (1592 → 12004)',
    ($aStopAliases['1592'] ?? null) === '12004');
$Expect('con otro nombre, solo a muy pocos metros (5 m sí, 30 m no) y con el mismo nombre, no lejos (200 m)',
    ($aStopAliases['CERCA'] ?? null) === 'CERCA2' && !isset($aStopAliases['LEJOS']) && $aRenumbered['lost'] === ['LEJOS', 'MEDIO', 'QUITADA']);
$Expect('dos aceras que se llaman igual, renumeradas a la vez: cada una con la suya, la más cercana',
    ($aStopAliases['ACERA1'] ?? null) === 'T2' && ($aStopAliases['ACERA2'] ?? null) === 'T1');
$Expect('un andén va con el andén del mismo número, no con el otro ni con la parada de al lado',
    ($aStopAliases['ANDEN1'] ?? null) === 'ANDEN-A' && ($aStopAliases['ANDEN2'] ?? null) === 'ANDEN-B');
$Expect('una parada quitada no va a la que ya estaba ayer al lado con su mismo nombre (la otra acera)', !isset($aStopAliases['QUITADA']));
$Expect('se arrastran las de ayer, con su destino al día si se ha renumerado hoy; sin destino, fuera',
    ($aStopAliases['MUYVIEJA'] ?? null) === '12004' && !isset($aStopAliases['MUERTA']));
$Expect('un id viejo que vuelve a ser una parada de verdad deja de llevar a otra', !isset($aStopAliases['VUELVE']));
$Expect('las sembradas valen si su destino existe y el id viejo no es una parada de hoy',
    ($aStopAliases['MEDIO'] ?? null) === 'MEDIO2' && ($aStopAliases['SEMBRADA'] ?? null) === '1517' && !isset($aStopAliases['1517'])
    && !isset($aStopAliases['SINDESTINO']));
$Expect('recuento: 6 renumeradas hoy y 9 equivalencias en la base', $aRenumbered['renumbered'] === 6 && $aRenumbered['aliases'] === 9
    && count($aStopAliases) === 9, json_encode($aRenumbered));
$aCarriedAgain = Build\StopAliases::save($StopsDb($sRenumberDir . '/manana.sqlite', [
    '12004' => ['Fermín Calbetón-Guilló', 0, 0], '1517' => ['Irun - Fermín Calbetón Kalea 3', 0, 60], '1592' => ['Otra', 8000, 0],
]), $RenumberToday, []);
$Expect('al día siguiente se arrastran; el 1592 vuelve a existir y deja de ser equivalencia', $aCarriedAgain['renumbered'] === 0
    && $aCarriedAgain['aliases'] === 2, json_encode($aCarriedAgain));
$Expect('sin base de ayer, solo las sembradas', Build\StopAliases::save($StopsDb($sRenumberDir . '/nueva.sqlite', ['1517' => ['A', 0, 0]]), null,
    ['VIEJA' => '1517'])['aliases'] === 1);
// Las encontradas se apuntan en un fichero: al día siguiente valen aunque falte la base de ayer, y una cuyo destino
// falte un día (una parada sin viajes esa noche) vuelve cuando vuelve la parada.
$sLearnedDir = $sRenumberDir . '/apuntadas';
Build\StopAliases::remember('irunbus', $aRenumbered['known'], $sLearnedDir);
$aLearned = Build\StopAliases::seeds('irunbus', $sLearnedDir);
$aWithoutYesterday = Build\StopAliases::save($StopsDb($sRenumberDir . '/sin-ayer.sqlite', [
    '12004' => ['Fermín Calbetón-Guilló', 0, 0], 'CERCA2' => ['Geltoki Kalea 7', 2005, 0],
]), null, [], $aLearned);
$Expect('sin la base de ayer, las apuntadas siguen llevando a la parada de ahora; las que hoy no tienen destino no salen, pero siguen apuntadas',
    ($aLearned['1592'] ?? null) === '12004' && $aWithoutYesterday['aliases'] === 3 && $aWithoutYesterday['known'] == $aLearned
    && isset($aLearned['ACERA1']), json_encode([$aWithoutYesterday, $aLearned]));
$Expect('las sembradas no se apuntan otra vez', !isset($aLearned['SEMBRADA']));
$iLearnedTime = filemtime($sLearnedDir . '/irunbus.json');
touch($sLearnedDir . '/irunbus.json', $iLearnedTime - 100);
clearstatcache();
Build\StopAliases::remember('irunbus', array_reverse($aLearned, true), $sLearnedDir);
clearstatcache();
$Expect('si no cambia ninguna, el fichero no se toca', filemtime($sLearnedDir . '/irunbus.json') === $iLearnedTime - 100);
unlink($sLearnedDir . '/irunbus.json');
rmdir($sLearnedDir);

$aSeedFiles = glob(__DIR__ . '/../scripts/stop-aliases/*.json');
$bSeedsOk = !empty($aSeedFiles);
foreach ($aSeedFiles as $sSeedFile) {
    $sSeedNetwork = basename($sSeedFile, '.json');
    $bSeedsOk = $bSeedsOk && \Core\Networks::exists($sSeedNetwork) && !empty(Build\StopAliases::seeds($sSeedNetwork));
}
$Expect('cada fichero de scripts/stop-aliases es de una red y se entiende', $bSeedsOk);
$Expect('Irunbus: la 1592 renumerada el 21-12-2026 lleva a la 12004 (sembrada)', (Build\StopAliases::seeds('irunbus')['1592'] ?? null) === '12004');
file_put_contents($sRenumberDir . '/rota.json', '{"stops": ["1592"');
$bBrokenSeed = false;
try {
    Build\StopAliases::seeds('rota', $sRenumberDir);
} catch (RuntimeException $Ex) {
    $bBrokenSeed = str_contains($Ex->getMessage(), 'rota.json');
}
$Expect('un fichero sembrado que no se entiende hace fallar la construcción', $bBrokenSeed);

// La API con un id viejo: la parada de ahora, y el id viejo en oldId para que la app cambie sus favoritos.
$aStopFound = (new Models\Stop($RenumberToday))->find('1592');
$Expect('Stop::find con el id viejo: la parada de ahora con su id nuevo y el viejo en oldId',
    $aStopFound !== null && $aStopFound['id'] === 12004 && $aStopFound['oldId'] === 1592 && $aStopFound['name'] === 'Fermín Calbetón-Guilló');
$Expect('Stop::find con un id de verdad no lleva oldId; con uno que no es nada, null', !isset((new Models\Stop($RenumberToday))->find('1517')['oldId'])
    && (new Models\Stop($RenumberToday))->find('LEJOS') === null);
$aNoLive = array_filter(\Core\Networks::all(), fn(array $aNetwork) => empty($aNetwork['live']));
$aApiNetwork = ['network' => 'prueba-renumeradas', 'db_path' => $sRenumberDir . '/hoy.sqlite'] + reset($aNoLive);
$ConfigCurrent = new ReflectionProperty(\Core\Config::class, 'aCurrent');
$ConfigCurrent->setValue(null, $aApiNetwork);
set_error_handler(fn(int $iError, string $sMessage) => str_contains($sMessage, 'headers already sent'));
$Api = function (string $sStopId): array|null {
    ob_start();
    (new Controllers\StopsController())->show(new \Core\Request(), ['id' => $sStopId]);
    return json_decode((string)ob_get_clean(), true);
};
$aShownOld = $Api('1592');
$aShownNew = $Api('12004');
restore_error_handler();
$Expect('/api/stops/{id viejo}: la parada nueva con oldId; con el nuevo, oldId null', ($aShownOld['id'] ?? null) === 12004
    && ($aShownOld['oldId'] ?? null) === 1592 && array_key_exists('oldId', $aShownNew ?? []) && $aShownNew['oldId'] === null, json_encode($aShownOld));
$aDeparturesOld = (new Controllers\StopsController())->departuresData('1592', 8);
$Expect('/api/stops/{id viejo}/departures: las salidas de la nueva, con oldId', ($aDeparturesOld['stop'] ?? null) === ['id' => 12004,
    'name' => 'Fermín Calbetón-Guilló', 'oldId' => 1592], json_encode($aDeparturesOld['stop'] ?? null));
$ConfigCurrent->setValue(null, null);

// Avisos de la reconstrucción: solo lo grande (un cambio de números de 52 de 78 paradas, no 1 de 3000).
$Expect('aviso: 52 de 78 paradas renumeradas, con las que se van sin pareja', Build\Changes::stopsNote(52, 3, 78)
    === '52 paradas han cambiado de número; se han creado 52 redirecciones; 3 paradas desaparecen sin pareja');
$Expect('aviso: una parada renumerada en una red grande no se avisa; en una de 5 paradas, sí y en singular',
    Build\Changes::stopsNote(1, 0, 3000) === '' && Build\Changes::stopsNote(1, 0, 5) === '1 parada ha cambiado de número; se ha creado 1 redirección');
$Expect('aviso: paradas que se van sin pareja, solo muchas', Build\Changes::stopsNote(0, 3, 3000) === ''
    && Build\Changes::stopsNote(0, 12, 3000) === '12 paradas desaparecen sin pareja');
$Expect('aviso: un 25 % menos de viajes sí; un 15 % o una red casi sin viajes, no', Build\Changes::tripsNote(1000, 750)
    === 'un 25 % menos de viajes en los próximos 7 días que con la base anterior (1000 → 750)' && Build\Changes::tripsNote(1000, 850) === ''
    && Build\Changes::tripsNote(40, 0) === '');
// Cada línea, id => código.
$ChangesDb = function (string $sPath, array $aLines, int $iTripsPerLine, array $aLineAliases = []) use ($StopsDb): PDO {
    $Pdo = $StopsDb($sPath, ['A' => ['A', 0, 0]]);
    $Pdo->exec("INSERT INTO service_calendars (id, from_date, to_date, weekday_mask) VALUES ('todos', '', '', 127)");
    $InsertJourney = $Pdo->prepare("INSERT INTO service_journeys (id, line_id, journey_pattern_id, calendar_id) VALUES (?, ?, 'p', 'todos')");
    foreach ($aLines as $sLine => $sCode) {
        $Pdo->prepare('INSERT INTO lines (id, code, name, name_normalized) VALUES (?, ?, ?, ?)')->execute([$sLine, $sCode, $sLine, $sLine]);
        for ($iTrip = 0; $iTrip < $iTripsPerLine; $iTrip++) {
            $InsertJourney->execute([$sLine . '-' . $iTrip, $sLine]);
        }
    }
    foreach ($aLineAliases as $sOldId => $sLineId) {
        $Pdo->prepare('INSERT INTO line_aliases (old_id, line_id) VALUES (?, ?)')->execute([$sOldId, $sLineId]);
    }
    return $Pdo;
};
$aBeforeLines = ['1' => 'L1', '2' => 'L2', '3' => 'L3', '4' => 'L4', '5' => 'L5', '6' => 'L6', '7' => 'L7', '7B' => 'L7', '8' => 'L8'];
$ChangesBefore = $ChangesDb($sRenumberDir . '/cambios-ayer.sqlite', $aBeforeLines, 2);
$ChangesAfter = $ChangesDb($sRenumberDir . '/cambios-hoy.sqlite', ['1' => 'L1', '2' => 'L2', '3' => 'L3', '4' => 'L4', '5' => 'L5',
    '77' => 'L7', '88' => 'L88'], 3, ['8' => '88']);
$aNotes = Build\Changes::notes('Red+', $ChangesBefore, $ChangesAfter, ['renumbered' => 0, 'lost' => []], new DateTime('2026-12-21'));
$Expect('aviso: en una red de 8 líneas, una que desaparece sí; ni la que pierde una variante ni la que cambia de id o de código (line_aliases)',
    $aNotes === ['Red+: desaparece 1 línea (L6)'], json_encode($aNotes, JSON_UNESCAPED_UNICODE));
$ChangesFewer = $ChangesDb($sRenumberDir . '/cambios-menos.sqlite', $aBeforeLines, 1);
$aNotes = Build\Changes::notes('Red+', $ChangesBefore, $ChangesFewer, ['renumbered' => 0, 'lost' => []], new DateTime('2026-12-21'));
$Expect('aviso: la mitad de viajes en los próximos 7 días', $aNotes === ['Red+: un 50 % menos de viajes en los próximos 7 días que con la'
    . ' base anterior (126 → 63)'], json_encode($aNotes, JSON_UNESCAPED_UNICODE));
$Expect('aviso: sin cambios, nada', Build\Changes::notes('Red+', $ChangesBefore, $ChangesBefore, ['renumbered' => 0, 'lost' => []],
    new DateTime('2026-12-21')) === []);
$RenumberYesterday = null;
$RenumberToday = null;
$ChangesBefore = null;
$ChangesAfter = null;
$ChangesFewer = null;
array_map('unlink', glob($sRenumberDir . '/*'));
rmdir($sRenumberDir);

// Accesibilidad de las paradas (wheelchair_boarding): un andén sin dato toma el de su estación; con dato, el suyo.
$sZipPath = tempnam(sys_get_temp_dir(), 'gtfs');
$Zip = new ZipArchive();
$Zip->open($sZipPath, ZipArchive::OVERWRITE);
$Zip->addFromString('stops.txt', "stop_id,stop_name,stop_lat,stop_lon,location_type,parent_station,wheelchair_boarding"
    . "\n"
    . "E,Estación,43.2,-2.9,1,,1\nE_Q1,Andén,43.2,-2.9,0,E,0\nE_Q2,Andén,43.2,-2.9,0,E,2\nF,Otra,43.3,-2.9,1,,\n"
    . "F_Q1,Andén,43.3,-2.9,0,F,\nS.0,Suelta,43.4,-2.9,0,,1\n");
$Zip->close();
$Zip->open($sZipPath);
$aWheelchairStops = Gtfs::withWheelchair($Zip, Gtfs::loadStopsEuskotren($Zip) + Gtfs::loadStopsMetro($Zip));
$Zip->close();
unlink($sZipPath);
$Expect('paradas: el andén sin dato hereda de su estación, el que tiene dato se queda el suyo; sin nada, sin dato',
    array_map(fn(array $aStop) => $aStop['wheelchair'], $aWheelchairStops)
    === ['E' => 1, 'F' => 0, 'E_Q1' => 1, 'E_Q2' => 2, 'F_Q1' => 0, 'S' => 1]);

// Una errata del operador (un paso antes que el anterior) se deja a la hora del anterior, y lo de detrás no se toca.
$TimesPdo = new PDO('sqlite::memory:');
Build\Schema::createSchema($TimesPdo);
$InsertBack = $TimesPdo->prepare('INSERT INTO passing_times (service_journey_id, seq_order, stop_id, arrival_seconds, departure_seconds) VALUES (?, ?, ?, ?, ?)');
foreach ([[1, 'A', 100, 100], [2, 'B', 400, 420], [3, 'C', 60, 60], [4, 'D', 500, 500]] as [$iSeq, $sStop, $iArrival, $iDeparture]) {
    $InsertBack->execute(['J', $iSeq, $sStop, $iArrival, $iDeparture]);
}
$iBackFixed = Build\Schema::fixBackwardTimes($TimesPdo);
$aBackTimes = $TimesPdo->query('SELECT arrival_seconds, departure_seconds FROM passing_times ORDER BY seq_order')->fetchAll(PDO::FETCH_NUM);
$Expect('una hora que va hacia atrás se deja a la de la parada anterior', $iBackFixed === 1 && $aBackTimes === [[100, 100], [400, 420], [420, 420], [500, 500]]);

// Festivo entre semana: el martes 2026-12-08 dos redes de la zona van como un domingo (quitan el laborable y añaden
// el de domingo) y en Nochebuena, con servicio especial, no. Una red cuyo GTFS no dice nada de festivos lo coge.
$CalendarDb = function (string $sPath, array $aCalendars, array $aExceptions): PDO {
    $Pdo = new PDO('sqlite:' . $sPath);
    $Pdo->exec('CREATE TABLE service_calendars (id TEXT PRIMARY KEY, from_date TEXT NOT NULL, to_date TEXT NOT NULL, weekday_mask INTEGER NOT NULL);
        CREATE TABLE service_calendar_exceptions (calendar_id TEXT NOT NULL, date TEXT NOT NULL, available INTEGER NOT NULL);
        CREATE TABLE service_journeys (id TEXT PRIMARY KEY, calendar_id TEXT NOT NULL)');
    foreach ($aCalendars as $sId => [$iMask, $iJourneys]) {
        $Pdo->prepare('INSERT INTO service_calendars VALUES (?, \'\', \'\', ?)')->execute([$sId, $iMask]);
        for ($iJourney = 0; $iJourney < $iJourneys; $iJourney++) {
            $Pdo->prepare('INSERT INTO service_journeys VALUES (?, ?)')->execute([$sId . $iJourney, $sId]);
        }
    }
    foreach ($aExceptions as [$sId, $sDate, $iAvailable]) {
        $Pdo->prepare('INSERT INTO service_calendar_exceptions VALUES (?, ?, ?)')->execute([$sId, $sDate, $iAvailable]);
    }
    return $Pdo;
};
$aRefPaths = [];
foreach (['a', 'b'] as $sRef) {
    $aRefPaths[] = $sRefPath = sys_get_temp_dir() . '/bide-festivos-' . $sRef . '-' . getmypid() . '.sqlite';
    $CalendarDb($sRefPath, ['lv' => [31, 10], 'd' => [64, 4], 'nochebuena' => [0, 2], 'reyes' => [0, 1]], [['lv', '2026-12-08', 0], ['d', '2026-12-08', 1], ['nochebuena', '2026-12-24', 1], ['lv', '2027-01-06', 0]]);
}
$aHolidays = Calendars::referenceHolidays($aRefPaths, 2, '2026-11-14');
$aOneRef = Calendars::referenceHolidays([$aRefPaths[0], sys_get_temp_dir() . '/bide-no-existe.sqlite'], 2, '2026-11-14');
array_map('unlink', $aRefPaths);
$Expect('festivo de respaldo: el martes 8 de diciembre y Reyes sin viajes y con anulaciones, no Nochebuena', $aHolidays === ['2026-12-08', '2027-01-06']);
$Expect('festivo de respaldo: con una sola red no hay quórum', $aOneRef === []);
// El calendario laboral de Euskadi tal como lo publica (fechas «2026/12/08» y «2027/1/6»): los de toda Euskadi, los
// del territorio y los del municipio de la red; los de otros municipios y los domingos, no.
$aEuskadiRows = [
    ['date' => '2026/12/08', 'territory' => 'Todos/denak', 'municipalityEs' => 'CAE'],
    ['date' => '2027/1/6', 'territory' => 'Todos/denak', 'municipalityEs' => 'CAE'],
    ['date' => '2027/7/31', 'territory' => 'Gipuzkoa', 'municipalityEs' => 'Gipuzkoa'],
    ['date' => '2027/1/20', 'territory' => 'Gipuzkoa', 'municipalityEs' => 'Donostia-San Sebastian  '],
    ['date' => '2027/4/28', 'territory' => 'Álava - Araba', 'municipalityEs' => 'Álava - Araba'],
    ['date' => '2026/12/06', 'territory' => 'Todos/denak', 'municipalityEs' => 'CAE'],
    ['date' => '2026/01/01', 'territory' => 'Todos/denak', 'municipalityEs' => 'CAE'],
];
$aEuskadi = ['url' => 'prueba-{year}', 'date' => 'date', 'territory' => 'territory', 'municipality' => 'municipalityEs', 'everywhere' => 'Todos/denak'];
$Expect('calendario laboral: toda la comunidad y el territorio para una red de Gipuzkoa', Build\Holidays::fromCalendar($aEuskadiRows, $aEuskadi, 'Gipuzkoa', null, '2026-11-14') === ['2026-12-08', '2027-01-06', '2027-07-31']);
$Expect('calendario laboral: y el del municipio para la red de Donostia', Build\Holidays::fromCalendar($aEuskadiRows, $aEuskadi, 'Gipuzkoa', 'Donostia-San Sebastian', '2026-11-14') === ['2026-12-08', '2027-01-06', '2027-07-31', '2027-01-20']);
$Expect('calendario laboral: una red de toda Euskadi, solo los de toda la comunidad', Build\Holidays::fromCalendar($aEuskadiRows, $aEuskadi, null, null, '2026-11-14') === ['2026-12-08', '2027-01-06']);
array_map('unlink', glob(sys_get_temp_dir() . '/bizkaibusplus_holidays_prueba_*.json'));
$aHolidayConfig = ['calendars' => ['prueba' => $aEuskadi], 'cache_seconds' => 3600, 'http_timeout_seconds' => 1];
$aFetched = Build\Holidays::forNetwork('prueba', ['calendar' => 'prueba', 'territory' => 'Gipuzkoa', 'municipality' => null, 'fallback' => ['networks' => [], 'quorum' => 1]], '2026-11-14', fn(string $sUrl) => match ($sUrl) {
    'prueba-2026' => json_encode(array_slice($aEuskadiRows, 0, 1)),
    default => null,
}, $aHolidayConfig);
array_map('unlink', glob(sys_get_temp_dir() . '/bizkaibusplus_holidays_prueba_*.json'));
$Expect('calendario laboral: se baja año a año; el que no está sale del respaldo (aquí, sin redes: ninguno)', $aFetched === ['2026-12-08']);
// Una red de respaldo que ya no está en api/Networks no cuenta: no se leen los festivos de otra en su lugar.
$aGoneFallback = Build\Holidays::forNetwork('prueba', ['calendar' => 'prueba', 'territory' => 'Gipuzkoa', 'municipality' => null,
    'fallback' => ['networks' => ['red-retirada'], 'quorum' => 1]], '2026-11-14', fn(string $sUrl) => null, $aHolidayConfig);
$Expect('festivos de respaldo: una red que no existe no cuenta', $aGoneFallback === []);
$Target = fn() => $CalendarDb(':memory:', ['lv' => [31, 10], 'd' => [64, 4], 'todos' => [127, 1]], []);
$Silent = $Target();
$iApplied = Calendars::applyHolidays($Silent, ['2026-12-08'], '2027-02-08', false);
$Expect('festivo: sin calendar_dates, ese martes va con el de domingo y lo diario sigue', $iApplied === 1
    && Calendars::journeysOn($Silent, new DateTime('2026-12-08')) === 5 && Calendars::journeysOn($Silent, new DateTime('2026-12-01')) === 11);
$Publishes = fn() => $CalendarDb(':memory:', ['lv' => [31, 10], 'd' => [64, 4], 'todos' => [127, 1]], [['lv', '2026-10-12', 0]]);
$Expect('festivo: si el operador publica calendar_dates, dentro de su periodo manda él', Calendars::applyHolidays($Publishes(), ['2026-12-08'], '2026-12-23', true) === 0);
// Artxanda: su periodo llega a mayo de 2027, pero solo lista los festivos de 2026.
$NextYear = $Publishes();
$Expect('festivo: de un año del que no trae ninguna fecha no dice nada, y se coge el de la zona', Calendars::applyHolidays($NextYear, ['2026-12-08', '2027-01-01', '2027-01-06'], '2027-05-31', true) === 2
    && Calendars::journeysOn($NextYear, new DateTime('2027-01-01')) === 5 && Calendars::journeysOn($NextYear, new DateTime('2027-01-06')) === 5
    && Calendars::journeysOn($NextYear, new DateTime('2027-01-08')) === 11 && Calendars::journeysOn($NextYear, new DateTime('2026-12-08')) === 11);
$Expect('festivo: pasado su periodo, se coge el de la zona', Calendars::applyHolidays($Target(), ['2026-12-08'], '2026-12-01', true) === 1);
// Álavabus: dentro de su periodo, el GTFS solo añade el domingo el martes festivo y no quita el laborable.
$Ambiguous = fn() => $CalendarDb(':memory:', ['lv' => [31, 10], 'd' => [64, 4], 'todos' => [127, 1], 'lv-especial' => [31, 2]], [['d', '2026-12-08', 1], ['lv-especial', '2026-12-08', 1]]);
$AlavaHoliday = $Ambiguous();
$iAmbiguous = Calendars::applyHolidays($AlavaHoliday, ['2026-12-08'], '2027-01-14', true, true);
$Expect('festivo ambiguo: solo el domingo añadido y en el calendario laboral, va como festivo (sin lo laborable sin excepción)', $iAmbiguous === 1
    && Calendars::journeysOn($AlavaHoliday, new DateTime('2026-12-08')) === 7 && Calendars::journeysOn($AlavaHoliday, new DateTime('2026-12-01')) === 13);
$Expect('festivo ambiguo: un día que no está en el calendario laboral no se toca', Calendars::applyHolidays($Ambiguous(), [], '2027-01-14', true, true) === 0);
$Expect('festivo ambiguo: sin la opción de la ficha, dentro de su periodo manda el GTFS', Calendars::applyHolidays($Ambiguous(), ['2026-12-08'], '2027-01-14', true) === 0);
// El 25-12 (viernes) Álavabus añade el domingo y quita uno laborable: ya dice cómo es y se deja como lo publica.
$Christmas = $CalendarDb(':memory:', ['lv' => [31, 10], 'd' => [64, 4], 'lv-otro' => [31, 3]], [['d', '2026-12-25', 1], ['lv', '2026-12-25', 0]]);
$iChristmas = Calendars::applyHolidays($Christmas, ['2026-12-08', '2026-12-25'], '2027-01-14', true, true);
$Expect('festivo ambiguo: el 25-12, con algo quitado por el GTFS, se queda como lo publica el operador', $iChristmas === 0
    && Calendars::journeysOn($Christmas, new DateTime('2026-12-25')) === 7, (string)Calendars::journeysOn($Christmas, new DateTime('2026-12-25')));

// Caducidad del horario publicado (resumen del flujo diario, scripts/published-schedule.php).
$aRequired = ['gtfs' => ['required' => true]];
$aOptional = ['gtfs' => ['required' => false]];
$aRolling = ['gtfs' => ['required' => true, 'expiry_alert_days' => 2]];
$Row = fn(string|null $sTo, string $sSource = 'primary', string $sPublished = '2026-11-10')
    => ['to' => $sTo, 'source' => $sSource, 'published' => $sPublished];
[$aErr, $aWarn] = Expiry::problems($aRequired, $Row('2026-11-21'), false, '2026-11-15');
$Expect('caducidad: una red obligatoria con 6 días falla', count($aErr) === 1 && $aWarn === []);
[$aErr, $aWarn] = Expiry::problems($aOptional, $Row('2026-11-21'), false, '2026-11-15');
$Expect('caducidad: una opcional con 6 días solo avisa', $aErr === [] && count($aWarn) === 1);
[$aErr, $aWarn] = Expiry::problems($aOptional, $Row('2026-11-21'), true, '2026-11-15');
$Expect('caducidad: una opcional sin reconstruir hoy cuya última base caduca en 6 días: falla', count($aErr) === 1);
// Del 1 de enero de 2027: nueve redes locales caducadas a la vez ponían en rojo cada reconstrucción.
$aLocal = $aOptional + ['local' => ['pack' => 'donostialdea']];
[$aErr, $aWarn] = Expiry::problems($aLocal, $Row('2026-11-14'), true, '2026-11-15');
$Expect('caducidad: una red local ya caducada y sin reconstruir solo avisa, una vez', $aErr === [] && count($aWarn) === 1 && str_contains($aWarn[0], 'caducó el 2026-11-14'), json_encode([$aErr, $aWarn]));
[$aErr, $aWarn] = Expiry::problems($aLocal, $Row('2026-11-15'), true, '2026-11-15');
$Expect('caducidad: una red local sin reconstruir en su último día aún falla', count($aErr) === 1, json_encode([$aErr, $aWarn]));
[$aErr, $aWarn] = Expiry::problems($aOptional, $Row('2026-11-14'), true, '2026-11-15');
$Expect('caducidad: una opcional que no es local (Dbus), caducada y sin reconstruir, falla', count($aErr) === 1, json_encode([$aErr, $aWarn]));
[$aErr, $aWarn] = Expiry::problems(['local' => []] + $aRequired, $Row('2026-11-14'), false, '2026-11-15');
$Expect('caducidad: una obligatoria caducada falla siempre', count($aErr) === 1, json_encode([$aErr, $aWarn]));
[$aErr, $aWarn] = Expiry::problems($aRolling, $Row('2026-11-20'), false, '2026-11-15');
$Expect('caducidad: Euskotren, que publica solo los próximos días, con 5 días no avisa', $aErr === [] && $aWarn === []);
[$aErr, $aWarn] = Expiry::problems($aRequired, $Row('2027-01-09', 'fallback', '2026-11-10'), false, '2026-11-15');
$Expect('respaldo reciente: avisa «fuente principal caída, se usa el respaldo»',
    $aErr === [] && $aWarn === ['fuente principal caída, se usa el respaldo']);
[$aErr, $aWarn] = Expiry::problems($aRequired, $Row('2027-01-09', 'fallback', '2026-09-01'), false, '2026-11-15');
$Expect('respaldo de hace más de ' . Expiry::FALLBACK_MAX_AGE_DAYS . ' días: falla', count($aErr) === 1);
// schedule_source_published puede ser el día de la compilación: manda el día del zip (o su feed_start_date).
$aOldCopy = ['issued' => '2026-09-01'] + $Row('2027-01-09', 'fallback', '2026-11-15');
[$aErr, $aWarn] = Expiry::problems($aRequired, $aOldCopy, false, '2026-11-15');
$Expect('respaldo con zip de hace más de ' . Expiry::FALLBACK_MAX_AGE_DAYS . ' días y compilado hoy: falla', count($aErr) === 1, json_encode($aErr));
[$aErr, $aWarn] = Expiry::problems($aRequired, ['issued' => '2026-11-12'] + $Row('2027-01-09', 'fallback', '2026-11-15'), false, '2026-11-15');
$Expect('respaldo con zip reciente: solo el aviso', $aErr === [] && count($aWarn) === 1);
$sZipFile = tempnam(sys_get_temp_dir(), 'bide-zip-');
$DatedZip = new ZipArchive();
$DatedZip->open($sZipFile, ZipArchive::OVERWRITE);
$DatedZip->addFromString('stops.txt', "stop_id\n");
$DatedZip->addFromString('trips.txt', "trip_id\n");
$DatedZip->setMtimeName('stops.txt', (int)strtotime('2026-09-01 10:00'));
$DatedZip->setMtimeName('trips.txt', (int)strtotime('2026-09-03 10:00'));
$DatedZip->close();
$DatedZip->open($sZipFile);
$Expect('el día del zip es el de su fichero más nuevo', Gtfs::zipDate($DatedZip) === '2026-09-03', (string)Gtfs::zipDate($DatedZip));
$DatedZip->close();
unlink($sZipFile);
// Con el cron de la 01:17 Euskotren puede bajar el fichero del día anterior (+4 días): conservado, no falla.
[$aErr, $aWarn] = Expiry::problems($aRolling, $Row('2026-11-19'), true, '2026-11-15');
$Expect('caducidad: Euskotren sin reconstruir hoy con 4 días: aviso, con el umbral de su ficha', $aErr === [] && count($aWarn) === 1, json_encode([$aErr, $aWarn]));
[$aErr, $aWarn] = Expiry::problems($aRolling, $Row('2026-11-19'), false, '2026-11-15');
$Expect('caducidad: Euskotren con el fichero del día anterior (4 días): ni aviso', $aErr === [] && $aWarn === []);

// Filas CSV descuadradas: una coma de más al final vale recortada; otro número de columnas en los ficheros de viajes,
// paradas de paso y días para la construcción (antes se perdían en silencio: una parada o una anulación de menos).
$sCsvZip = tempnam(sys_get_temp_dir(), 'csvrows') . '.zip';
$CsvZip = new ZipArchive();
$CsvZip->open($sCsvZip, ZipArchive::CREATE);
$CsvZip->addFromString('stop_times.txt', "trip_id,arrival_time,departure_time,stop_id,stop_sequence\nT1,08:00:00,08:00:00,A,1\nT1,08:05:00,08:05:00,B,2,\nT1,08:10:00,08:10:00,C,3\n");
$CsvZip->addFromString('calendar_dates.txt', "service_id,date,exception_type\nS1,20261225,2\nS1,20270101,2,\n");
$CsvZip->addFromString('trips.txt', "route_id,service_id,trip_id\nR1,S1,T1\nR1,S1,T2,sobra\n");
$CsvZip->addFromString('stops.txt', "stop_id,stop_name\nA,\"Plaza \"\"Nueva\"\"\"\nB,Uno,dos\n");
$CsvZip->close();
$CsvZip->open($sCsvZip);
$aCsvStops = [];
foreach (Gtfs::streamStopTimesByTrip($CsvZip) as $aCsvRows) {
    $aCsvStops = array_column($aCsvRows, 'stopId');
}
$Expect('CSV: una coma de más al final de stop_times no quita la parada', $aCsvStops === ['A', 'B', 'C'], json_encode($aCsvStops));
// Un tramo inflado (1.052 m en 16 minutos) se deja a 20 km/h y las paradas siguientes se adelantan lo mismo.
$aSlowTrip = [
    ['seqOrder' => 1, 'stopId' => 'A', 'arrival' => 23400, 'departure' => 23405, 'distance' => 0.0],
    ['seqOrder' => 2, 'stopId' => 'B', 'arrival' => 24400, 'departure' => 24405, 'distance' => 1052.0],
    ['seqOrder' => 3, 'stopId' => 'C', 'arrival' => 24500, 'departure' => 24500, 'distance' => 1700.0],
];
$aFast = Gtfs::withoutInflatedSegments($aSlowTrip);
$Expect('tramo inflado: llega a B a 20 km/h (189 s)', $aFast[1]['arrival'] === 23594 && $aFast[1]['departure'] === 23599, json_encode($aFast[1]));
$Expect('tramo inflado: las paradas siguientes se adelantan lo mismo', $aFast[2]['arrival'] === 23694, json_encode($aFast[2]));
$aNormal = [
    ['seqOrder' => 1, 'stopId' => 'A', 'arrival' => 100, 'departure' => 100, 'distance' => 0.0],
    ['seqOrder' => 2, 'stopId' => 'B', 'arrival' => 700, 'departure' => 700, 'distance' => 3000.0],
    ['seqOrder' => 3, 'stopId' => 'C', 'arrival' => 1500, 'departure' => 1500, 'distance' => null],
];
$Expect('tramo normal o sin distancia: no se toca', Gtfs::withoutInflatedSegments($aNormal) === $aNormal);
// Un paso a una parada que stops.txt no define (su fila venía descuadrada) se quita del viaje; si son muchos, se para.
$sManyRows = "trip_id,arrival_time,departure_time,stop_id,stop_sequence\n";
for ($i = 1; $i <= 1000; $i++) {
    $sManyRows .= "T$i,08:00:00,08:00:00,A,1\nT$i,08:05:00,08:05:00,B,2\n";
}
$sManyRows .= "T1,08:10:00,08:10:00,X,3\n";
$sManyZip = tempnam(sys_get_temp_dir(), 'manyrows') . '.zip';
$ManyZip = new ZipArchive();
$ManyZip->open($sManyZip, ZipArchive::CREATE);
$ManyZip->addFromString('stop_times.txt', $sManyRows);
$ManyZip->close();
$ManyZip->open($sManyZip);
$aKnownRows = [];
foreach (Gtfs::streamStopTimesByTrip($ManyZip, ['A' => [], 'B' => []] + array_fill_keys(range(1, 100), [])) as $sKnownTrip => $aKnownTrip) {
    if ($sKnownTrip === 'T1') {
        $aKnownRows = array_column($aKnownTrip, 'stopId');
    }
}
$Expect('CSV: un paso a una parada que no existe se quita del viaje', $aKnownRows === ['A', 'B'], json_encode($aKnownRows));
$sUnknownError = '';
try {
    Gtfs::reportUnknownStops(array_fill_keys(range(1, 20), 5), 1000, 400);
} catch (RuntimeException $Error) {
    $sUnknownError = $Error->getMessage();
}
$Expect('CSV: más de un 2 % de paradas que no existen para la construcción', str_contains($sUnknownError, 'Build abortado') && str_contains($sUnknownError, '1: 5'), $sUnknownError);
$sUnknownOk = '';
try {
    Gtfs::reportUnknownStops(['192' => 1415, '193' => 506, '178' => 506, '293' => 254], 346465, 526);
    $sUnknownOk = 'sin error';
} catch (RuntimeException $Error) {
    $sUnknownOk = $Error->getMessage();
}
$Expect('CSV: un paso suelto a una parada que no existe solo avisa', $sUnknownOk === 'sin error', $sUnknownOk);
$Expect('CSV: una coma de más al final de calendar_dates no quita la anulación', count(iterator_to_array(Gtfs::readCsv($CsvZip, 'calendar_dates.txt'), false)) === 2);
$sCsvError = '';
try {
    iterator_to_array(Gtfs::readCsv($CsvZip, 'trips.txt'), false);
} catch (RuntimeException $Error) {
    $sCsvError = $Error->getMessage();
}
$Expect('CSV: una fila de trips.txt con otro número de columnas (la mitad del fichero) para la construcción', str_contains($sCsvError, 'trips.txt: 1 de 2 filas'), $sCsvError);
$aCsvNames = array_column(iterator_to_array(Gtfs::readCsv($CsvZip, 'stops.txt'), false), 'stop_name');
$Expect('CSV: en stops.txt la fila descuadrada se descarta con aviso y las comillas dobles se leen como en RFC 4180', $aCsvNames === ['Plaza "Nueva"'], json_encode($aCsvNames));
$CsvZip->close();
unlink($sCsvZip);
// Una suelta entre 2.000 (menos del 0,1 %) no para la construcción: aviso y fuera.
$sCsvZip = tempnam(sys_get_temp_dir(), 'csvrows') . '.zip';
$CsvZip = new ZipArchive();
$CsvZip->open($sCsvZip, ZipArchive::CREATE);
$sManyTrips = "route_id,service_id,trip_id\n";
for ($iTrip = 0; $iTrip < 2000; $iTrip++) {
    $sManyTrips .= "R1,S1,T$iTrip\n";
}
$CsvZip->addFromString('trips.txt', $sManyTrips . "R1,S1,T9999,sobra\n");
$CsvZip->close();
$CsvZip->open($sCsvZip);
$sCsvError = '';
$iManyTrips = 0;
try {
    $iManyTrips = count(iterator_to_array(Gtfs::readCsv($CsvZip, 'trips.txt'), false));
} catch (RuntimeException $Error) {
    $sCsvError = $Error->getMessage();
}
$Expect('CSV: una fila descuadrada entre 2.000 de trips.txt no para la construcción (aviso y fuera)', $sCsvError === '' && $iManyTrips === 2000, $sCsvError);
$CsvZip->close();
unlink($sCsvZip);

// frequencies.txt (el Puente Bizkaia, las líneas 3 y 4 de Sopelbus): la plantilla sale una vez por cada salida, de
// start_time cada headway_secs sin llegar a end_time, con sus horas corridas; un viaje sin frecuencia, tal cual.
$sFreqZip = tempnam(sys_get_temp_dir(), 'frecuencias') . '.zip';
$FreqZip = new ZipArchive();
$FreqZip->open($sFreqZip, ZipArchive::CREATE);
$FreqZip->addFromString('trips.txt', "route_id,service_id,trip_id,shape_id\nR1,S1,T1,F1\nR1,S1,T2,\n");
$FreqZip->addFromString('stop_times.txt', "trip_id,arrival_time,departure_time,stop_id,stop_sequence\n"
    . "T1,04:53:00,05:00:00,A,1\nT1,05:07:00,05:10:00,B,2\nT2,09:00:00,09:00:00,A,1\nT2,09:10:00,09:10:00,B,2\n");
$FreqZip->addFromString('frequencies.txt', "trip_id,start_time,end_time,headway_secs,exact_times\n"
    . "T1,05:00:00,05:30:01,600,0\nT1,23:50:00,23:50:01,600,0\nT2,10:00:00,10:00:00,600,0\n");
$FreqZip->close();
$FreqZip->open($sFreqZip);
$aFreqTrips = Gtfs::loadTrips($FreqZip);
$aFreqTimes = [];
foreach (Gtfs::streamStopTimesByTrip($FreqZip) as $sFreqTrip => $aFreqRows) {
    $aFreqTimes[$sFreqTrip] = array_map(fn(array $aRow) => [$aRow['arrival'], $aRow['departure']], $aFreqRows);
}
$FreqZip->close();
unlink($sFreqZip);
$aFreqIds = ['T1_0500', 'T1_0510', 'T1_0520', 'T1_0530', 'T1_2350'];
$Expect('frecuencias: un viaje por salida, también la de las 05:30 (antes de end_time) y la suelta de las 23:50', array_keys($aFreqTimes) === array_merge($aFreqIds, ['T2']), json_encode(array_keys($aFreqTimes)));
$Expect('frecuencias: cada viaje con los datos de la plantilla y la plantilla sola no', array_keys($aFreqTrips) === array_merge(['T2'], $aFreqIds) && $aFreqTrips['T1_0510']['shapeId'] === 'F1', json_encode(array_keys($aFreqTrips)));
$Expect('frecuencias: las horas de la plantilla, corridas hasta su salida (la llegada antes de salir, también)', $aFreqTimes['T1_0510'] === [[18180, 18600], [19020, 19200]] && $aFreqTimes['T1_2350'][1] === [86220, 86400], json_encode($aFreqTimes['T1_0510']));
$Expect('frecuencias: una franja sin salidas (end_time igual que start_time) deja el viaje como está', $aFreqTimes['T2'] === [[32400, 32400], [33000, 33000]], json_encode($aFreqTimes['T2']));
$Expect('frecuencias: el id lleva los segundos si la salida los tiene', Gtfs::frequencyTripId('402', 18630) === '402_051030');

// build-database.php escribe al lado de la base y solo la sustituye si acaba bien: si se para, la de antes sigue y no
// queda nada a medias. Con una red sin festivos (no baja el calendario laboral) y un GTFS de una línea que va a diario.
$sBuildNetwork = array_key_first(array_filter(Core\Networks::all(), fn(array $aNetwork) => $aNetwork['gtfs']['stops'] === 'generic'
    && empty($aNetwork['gtfs']['holidays']) && empty($aNetwork['gtfs']['keep_stops'])));
$sBuildTarget = sys_get_temp_dir() . '/bide-destino-' . getmypid() . '.sqlite';
$aBuildGtfs = [
    'agency.txt' => "agency_id,agency_name,agency_url,agency_timezone\nA,Prueba,https://example.org,Europe/Madrid\n",
    'routes.txt' => "route_id,agency_id,route_short_name,route_long_name,route_type\nR1,A,1,Uno,3\n",
    'stops.txt' => "stop_id,stop_name,stop_lat,stop_lon\nS1,Una,43.26,-2.93\nS2,Otra,43.27,-2.94\n",
    'trips.txt' => "route_id,service_id,trip_id\nR1,C1,T1\n",
    'stop_times.txt' => "trip_id,arrival_time,departure_time,stop_id,stop_sequence\nT1,08:00:00,08:00:00,S1,1\nT1,08:10:00,08:10:00,S2,2\n",
    'calendar.txt' => "service_id,monday,tuesday,wednesday,thursday,friday,saturday,sunday,start_date,end_date\nC1,1,1,1,1,1,1,1,"
        . date('Ymd', strtotime('-1 day')) . ',' . date('Ymd', strtotime('+1 year')) . "\n",
];
// [código de salida, lo que hay en el destino, lo que queda al lado]
$BuildFrom = function (array $aFiles) use ($sBuildNetwork, $sBuildTarget): array {
    $sZip = sys_get_temp_dir() . '/bide-gtfs-' . getmypid() . '.zip';
    $Zip = new ZipArchive();
    $Zip->open($sZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    foreach ($aFiles as $sName => $sBody) {
        $Zip->addFromString($sName, $sBody);
    }
    $Zip->close();
    file_put_contents($sBuildTarget, 'la de antes');
    $aOutput = [];
    exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../scripts/build-database.php') . ' --skip-geocode'
        . ' --network=' . escapeshellarg($sBuildNetwork) . ' --source=' . escapeshellarg($sZip)
        . ' --output=' . escapeshellarg($sBuildTarget) . ' 2>&1', $aOutput, $iCode);
    unlink($sZip);
    $aBuilt = [$iCode, file_get_contents($sBuildTarget), glob($sBuildTarget . '.*')];
    unlink($sBuildTarget);
    return $aBuilt;
};
[$iCode, $sTarget, $aLeft] = $BuildFrom(['stop_times.txt' => $aBuildGtfs['stop_times.txt'] . "T1,08:20:00,08:20:00,S1,3,sobra\n"] + $aBuildGtfs);
$Expect('construcción que se para a medias: la base de antes sigue y no queda nada al lado', $iCode !== 0 && $sTarget === 'la de antes' && $aLeft === [], "salida $iCode");
[$iCode, $sTarget, $aLeft] = $BuildFrom($aBuildGtfs);
$Expect('construcción que acaba bien: sustituye a la de antes y no queda nada al lado', $iCode === 0 && str_starts_with($sTarget, 'SQLite format 3') && $aLeft === [], "salida $iCode");
// Un GTFS válido pero vacío, o sin servicio en los próximos días, falla: en la noche, una opcional va con la de ayer.
$aEmptyGtfs = array_map(fn(string $sBody) => explode("\n", $sBody)[0] . "\n", $aBuildGtfs);
$aEmptyGtfs['agency.txt'] = $aBuildGtfs['agency.txt'];
[$iCode, $sTarget, $aLeft] = $BuildFrom($aEmptyGtfs);
$Expect('GTFS válido pero vacío: falla y la base de antes sigue', $iCode !== 0 && $sTarget === 'la de antes' && $aLeft === [], "salida $iCode");
$sCancelled = "service_id,date,exception_type\n";
for ($i = 0; $i < Calendars::COMING_DAYS; $i++) {
    $sCancelled .= 'C1,' . date('Ymd', strtotime("+$i days")) . ",2\n";
}
[$iCode, $sTarget, $aLeft] = $BuildFrom(['calendar_dates.txt' => $sCancelled] + $aBuildGtfs);
$Expect('GTFS sin ningún viaje en los próximos ' . Calendars::COMING_DAYS . ' días: falla y la base de antes sigue', $iCode !== 0 && $sTarget === 'la de antes' && $aLeft === [], "salida $iCode");

/*
 * Paradas a demanda (pickup_type 2 con su regla de booking_rules.txt, 3 avisando al conductor) y sin subida (1). A las
 * 08:00, el normal (lunes a viernes) y dos iguales a demanda en la B (fin de semana y diario), con dos reglas de
 * mismo contenido; a las 10:00, uno con la B avisando al conductor y la C solo para bajar.
 */
$aDemandGtfs = [
    'agency.txt' => $aBuildGtfs['agency.txt'],
    'routes.txt' => $aBuildGtfs['routes.txt'],
    'stops.txt' => "stop_id,stop_name,stop_lat,stop_lon\nA,Una,43.26,-2.93\nB,Dos,43.27,-2.94\nC,Tres,43.28,-2.95\nD,Cuatro,43.29,-2.96\n",
    'trips.txt' => "route_id,service_id,trip_id\nR1,LAB,NORMAL\nR1,FIN,DEMANDA\nR1,DIARIO,DEMANDA_OTRA\nR1,DIARIO,BAJADA\n",
    'stop_times.txt' => "trip_id,arrival_time,departure_time,stop_id,stop_sequence,pickup_type,pickup_booking_rule_id\n",
    'booking_rules.txt' => "booking_rule_id,booking_type,prior_notice_last_day,prior_notice_last_time,message,pickup_message,phone_number,info_url,booking_url\n"
        . "NORMAL-B,0,,,Laborable,,,,\nR-1,2,1,20:00:00,Laborable,Parada a demanda,607151257,https://example.org/info,https://example.org/reservas\n"
        . "R-2,2,1,20:00:00,Laborable,Parada a demanda,607151257,https://example.org/info,https://example.org/reservas\n",
    'calendar.txt' => "service_id,monday,tuesday,wednesday,thursday,friday,saturday,sunday,start_date,end_date\n"
        . 'LAB,1,1,1,1,1,0,0,' . date('Ymd', strtotime('-1 day')) . ',' . date('Ymd', strtotime('+1 year')) . "\n"
        . 'FIN,0,0,0,0,0,1,1,' . date('Ymd', strtotime('-1 day')) . ',' . date('Ymd', strtotime('+1 year')) . "\n"
        . 'DIARIO,1,1,1,1,1,1,1,' . date('Ymd', strtotime('-1 day')) . ',' . date('Ymd', strtotime('+1 year')) . "\n",
];
$aDemandPickups = ['NORMAL' => ['0,', '0,NORMAL-B', '0,', '0,'], 'DEMANDA' => ['0,', '2,R-1', '0,', '0,'],
    'DEMANDA_OTRA' => ['0,', '2,R-2', '0,', '0,'], 'BAJADA' => ['0,', '3,', '1,', '0,']];
foreach ($aDemandPickups as $sTrip => $aPickups) {
    $iHour = 8;
    if ($sTrip === 'BAJADA') {
        $iHour = 10;
    }
    foreach (['A', 'B', 'C', 'D'] as $iIndex => $sStop) {
        $sTime = sprintf('%02d:%02d:00', $iHour, $iIndex * 10);
        $aDemandGtfs['stop_times.txt'] .= "$sTrip,$sTime,$sTime,$sStop," . ($iIndex + 1) . ',' . $aPickups[$iIndex] . "\n";
    }
}
$sDemandZip = tempnam(sys_get_temp_dir(), 'demanda') . '.zip';
$DemandZip = new ZipArchive();
$DemandZip->open($sDemandZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
foreach ($aDemandGtfs as $sName => $sBody) {
    $DemandZip->addFromString($sName, $sBody);
}
$DemandZip->close();
$DemandZip->open($sDemandZip);
$aDemandRules = Gtfs::loadBookingRules($DemandZip);
$Expect('booking_rules.txt: tipo, día y hora límite (sin segundos), teléfono, la web de reservas antes que la de información y el mensaje de la subida (no el general)',
    $aDemandRules['R-1'] === ['type' => 2, 'lastDay' => 1, 'lastTime' => '20:00', 'noticeMinutes' => null, 'phone' => '607151257',
        'url' => 'https://example.org/reservas', 'message' => 'Parada a demanda'] && $aDemandRules['NORMAL-B']['message'] === null,
    json_encode($aDemandRules));
$NoRulesZip = new ZipArchive();
$sNoRulesZip = tempnam(sys_get_temp_dir(), 'sinreglas') . '.zip';
$NoRulesZip->open($sNoRulesZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$NoRulesZip->addFromString('stops.txt', $aDemandGtfs['stops.txt']);
$NoRulesZip->close();
$NoRulesZip->open($sNoRulesZip);
$Expect('booking_rules.txt: sin el archivo, ninguna regla', Gtfs::loadBookingRules($NoRulesZip) === []);
$NoRulesZip->close();
unlink($sNoRulesZip);
$DemandPdo = new PDO('sqlite::memory:');
$DemandPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$DemandPdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
Build\Schema::createSchema($DemandPdo);
$aDemandStops = Gtfs::loadStopsMetro($DemandZip);
$aDemandCalendars = Calendars::loadCalendars($DemandZip);
Build\Schema::insertStops($DemandPdo, $aDemandStops);
Build\Schema::insertCalendars($DemandPdo, $aDemandCalendars);
$DemandPdo->exec("INSERT INTO lines (id, code, name, name_normalized) VALUES ('R1', '1', 'Uno', 'uno')");
$aDemandTotals = ['patterns' => 0, 'journeys' => 0, 'passingTimes' => 0, 'tripAliases' => 0, 'shapes' => 0];
ob_start();
Journeys::processStopTimes($DemandPdo, $DemandZip, Gtfs::loadTrips($DemandZip), Gtfs::loadRoutes($DemandZip, null), $aDemandCalendars, $aDemandTotals, false, [], $aDemandStops);
$sDemandLog = (string)ob_get_clean();
$DemandZip->close();
unlink($sDemandZip);
$aDemandAliases = $DemandPdo->query('SELECT trip_id, service_journey_id FROM trip_aliases ORDER BY trip_id')->fetchAll(PDO::FETCH_KEY_PAIR);
$Expect('a demanda: el viaje normal y el que solo cambia en la parada a demanda no se juntan; los dos a demanda iguales, sí',
    count(array_unique($aDemandAliases)) === 3 && $aDemandAliases['NORMAL'] === 'NORMAL' && $aDemandAliases['DEMANDA_OTRA'] === $aDemandAliases['DEMANDA'],
    json_encode($aDemandAliases));
$aDemandRows = $DemandPdo->query('SELECT service_journey_id, seq_order, pickup_type, booking_rule_id FROM pickups ORDER BY service_journey_id, seq_order')->fetchAll(PDO::FETCH_NUM);
$sDemandJourney = $aDemandAliases['DEMANDA'];
$Expect('a demanda: se guardan los pasos que no son normales (2 con su regla, 3 y 1 sin ella) y los normales no',
    array_map(fn(array $aRow) => [$aRow[0], (int)$aRow[1], (int)$aRow[2], $aRow[3] !== null], $aDemandRows)
        === [['BAJADA', 2, 3, false], ['BAJADA', 3, 1, false], [$sDemandJourney, 2, 2, true]], json_encode($aDemandRows));
$aSavedRules = $DemandPdo->query('SELECT booking_type, prior_notice_last_day, prior_notice_last_time, prior_notice_duration_min, phone_number, url, message FROM booking_rules')->fetchAll(PDO::FETCH_NUM);
$Expect('a demanda: dos reglas con el mismo contenido se guardan una vez',
    $aSavedRules === [[2, 1, '20:00', null, '607151257', 'https://example.org/reservas', 'Parada a demanda']], json_encode($aSavedRules));
$Expect('a demanda: el registro de la construcción cuenta los pasos de cada tipo', str_contains($sDemandLog, 'pasos a demanda avisando al operador: 1; al conductor: 1; sin subida: 1'), $sDemandLog);
$Expect('a demanda: un viaje sin pickup_type (o con todo a 0) no cambia la clave con la que se juntan los viajes',
    Journeys::pickupKeyFor([['arrival' => 1], ['arrival' => 2]], []) === '' && Journeys::pickupKeyFor([['pickupType' => 0, 'bookingRuleId' => 'NORMAL-B']], $aDemandRules) === '');
$DemandJourneys = new Models\ServiceJourney($DemandPdo);
$aDemandStopsOut = $DemandJourneys->stopsForJourney($sDemandJourney);
$Expect('a demanda: las paradas del viaje llevan su subida a demanda con su regla, y las demás ninguna',
    Services\OnDemand::forOutput($aDemandStopsOut[1]['pickup']) === ['pickup' => 'agency', 'bookingType' => 2, 'lastDay' => 1, 'lastTime' => '20:00',
        'noticeMinutes' => null, 'phone' => '607151257', 'url' => 'https://example.org/reservas', 'message' => 'Parada a demanda']
    && $aDemandStopsOut[0]['pickup'] === null && $aDemandStopsOut[2]['pickup'] === null, json_encode($aDemandStopsOut));
$aDriverStop = $DemandJourneys->stopsForJourney('BAJADA')[1]['pickup'];
$Expect('a demanda: avisando al conductor (3), sin regla', Services\OnDemand::forOutput($aDriverStop)['pickup'] === 'driver' && Services\OnDemand::forOutput($aDriverStop)['phone'] === null);
$DemandDay = new DateTime('next wednesday');
$TimesAt = fn(string $sStopId) => array_column($DemandJourneys->timetableForLine('R1', $DemandDay, 0, 86400, $sStopId), 'service_journey_id');
$Sorted = function (array $aIds): array {
    sort($aIds);
    return $aIds;
};
$Expect('pickup_type 1: en la C del viaje de las 10:00 solo se baja y no sale en su horario; en la B, que se sube avisando, sí',
    $Sorted($TimesAt('C')) === ['DEMANDA', 'NORMAL'] && $Sorted($TimesAt('B')) === ['BAJADA', 'DEMANDA', 'NORMAL'], json_encode([$TimesAt('C'), $TimesAt('B')]));
// La construcción entera: con estas columnas, sus tablas llenas; sin ellas (el GTFS de antes), vacías y la red igual.
$Built = function (array $aFiles) use ($BuildFrom): array {
    [$iCode, $sTarget] = $BuildFrom($aFiles);
    $sCopy = tempnam(sys_get_temp_dir(), 'construida');
    file_put_contents($sCopy, $sTarget);
    $Pdo = new PDO('sqlite:' . $sCopy);
    $aCounts = [$iCode];
    foreach (['pickups', 'booking_rules', 'service_journeys'] as $sTable) {
        $aCounts[] = (int)$Pdo->query("SELECT COUNT(*) FROM $sTable")->fetchColumn();
    }
    unset($Pdo);
    unlink($sCopy);
    return $aCounts;
};
$aBuiltDemand = $Built($aDemandGtfs);
$aBuiltPlain = $Built($aBuildGtfs);
$Expect('construcción entera con paradas a demanda: sus pasos y su regla en la base', $aBuiltDemand[0] === 0 && $aBuiltDemand[1] >= 3 && $aBuiltDemand[2] === 1, json_encode($aBuiltDemand));
$Expect('construcción entera de un GTFS sin pickup_type: las tablas, vacías', $aBuiltPlain === [0, 0, 0, 1], json_encode($aBuiltPlain));
// Un GTFS con erratas en lo de subir no deja a la red sin su base nueva: un paso repetido (dos filas con el mismo
// stop_sequence), booking_rules.txt vacío o un mensaje que no está en UTF-8.
$aRepeated = $aDemandGtfs;
$aRepeated['stop_times.txt'] .= "BAJADA,10:20:00,10:20:00,C,3,1,\n";
$aBuiltRepeated = $Built($aRepeated);
$Expect('construcción con un paso repetido donde solo se baja: acaba, y el paso cuenta una vez', $aBuiltRepeated[0] === 0 && $aBuiltRepeated[1] === $aBuiltDemand[1], json_encode([$aBuiltRepeated, $aBuiltDemand]));
$aBuiltNoRules = $Built(['booking_rules.txt' => ''] + $aDemandGtfs);
$Expect('construcción con booking_rules.txt vacío: como si no estuviera', $aBuiltNoRules[0] === 0 && $aBuiltNoRules[1] === $aBuiltDemand[1] && $aBuiltNoRules[2] === 0, json_encode($aBuiltNoRules));
$aLatin = ['booking_rules.txt' => mb_convert_encoding(str_replace('Parada a demanda', 'Línea a demanda', $aDemandGtfs['booking_rules.txt']), 'Windows-1252', 'UTF-8')] + $aDemandGtfs;
$aBuiltLatin = $Built($aLatin);
$Expect('construcción con un mensaje que no está en UTF-8: acaba, con su regla', $aBuiltLatin === $aBuiltDemand, json_encode($aBuiltLatin));
$sLatinZip = tempnam(sys_get_temp_dir(), 'latin') . '.zip';
$LatinZip = new ZipArchive();
$LatinZip->open($sLatinZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$LatinZip->addFromString('booking_rules.txt', $aLatin['booking_rules.txt']);
$LatinZip->close();
$LatinZip->open($sLatinZip);
$Expect('y el mensaje se lee con sus tildes', Gtfs::loadBookingRules($LatinZip)['R-1']['message'] === 'Línea a demanda');
$LatinZip->close();
unlink($sLatinZip);

// Descargas: un 500 de un momento se reintenta, y una página de error servida con 200 no pasa por GTFS (se va a la de
// respaldo). Con un servidor local que falla las dos primeras veces.
$sServeDir = sys_get_temp_dir() . '/bide-descargas-' . getmypid();
@mkdir($sServeDir);
$sGoodZip = $sServeDir . '/bueno.zip';
$ZipGood = new ZipArchive();
$ZipGood->open($sGoodZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
$ZipGood->addFromString('stops.txt', "stop_id,stop_name,stop_lat,stop_lon\n1,A,43.3,-2.9\n");
$ZipGood->close();
// Un urbano que publica «de hoy a fin de año»: la copia guardada, del miércoles 23 al jueves 31; lo de hoy, del 29
// al 31.
$UntilNewYear = function (string $sName, string $sFrom, string $sTo = '20261231', string $sHour = '08:00:00') use ($sServeDir): string {
    $sPath = $sServeDir . '/' . $sName . '.zip';
    $Zip = new ZipArchive();
    $Zip->open($sPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $Zip->addFromString('stops.txt', "stop_id,stop_name,stop_lat,stop_lon\nA,A,43.3,-2.1\nB,B,43.3,-2.2\n");
    $Zip->addFromString('calendar.txt', "service_id,monday,tuesday,wednesday,thursday,friday,saturday,sunday,start_date,end_date\n"
        . "LAB,1,1,1,1,1,0,0,$sFrom,$sTo\nFIN,0,0,0,0,0,1,1,$sFrom,$sTo\n");
    $Zip->addFromString('trips.txt', "route_id,service_id,trip_id\n1,LAB,T1\n2,FIN,T2\n");
    $Zip->addFromString('stop_times.txt', "trip_id,arrival_time,departure_time,stop_id,stop_sequence\nT1,$sHour,$sHour,A,1\nT1,08:10:00,08:10:00,B,2\n"
        . "T2,10:00:00,10:00:00,A,1\nT2,10:10:00,10:10:00,B,2\n");
    $Zip->close();
    return $sPath;
};
$sWholeWeek = $UntilNewYear('semana', '20261223');
$sTrimmed = $UntilNewYear('recorte', '20261229');
$Expect('recorte: del martes 29 al jueves 31, con los viajes de la copia, le faltan los demás días de la semana',
    Trimmed::missingWeekdays($sTrimmed, $sWholeWeek) === ['lunes', 'viernes', 'sábado', 'domingo'], json_encode(Trimmed::missingWeekdays($sTrimmed, $sWholeWeek)));
$Expect('no es un recorte si cambia la hora de un viaje: manda lo de hoy', Trimmed::missingWeekdays($UntilNewYear('cambio', '20261229', '20261231', '08:05:00'), $sWholeWeek) === []);
$Expect('ni si trae un día que la copia no tenía (el horario nuevo)', Trimmed::missingWeekdays($UntilNewYear('nuevo', '20261229', '20270102'), $sWholeWeek) === []);
$Expect('ni si trae la semana entera, o los mismos días que la copia',
    Trimmed::missingWeekdays($UntilNewYear('entera', '20261225'), $sWholeWeek) === [] && Trimmed::missingWeekdays($sTrimmed, $sTrimmed) === []);
$Expect('ni un zip sin calendarios', Trimmed::missingWeekdays($sGoodZip, $sWholeWeek) === []);
file_put_contents($sServeDir . '/router.php', '<?php
$sDir = __DIR__;
$sPath = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if ($sPath === "/flaky") {
    $iHits = (int)@file_get_contents("$sDir/hits") + 1;
    file_put_contents("$sDir/hits", (string)$iHits);
    if ($iHits < 3) { http_response_code(500); echo "error"; return true; }
    header("Content-Type: application/zip"); readfile("$sDir/bueno.zip"); return true;
}
if ($sPath === "/html") { header("Content-Type: text/html"); echo "<html>mantenimiento</html>"; return true; }
if ($sPath === "/recorte") { header("Content-Type: application/zip"); readfile("$sDir/recorte.zip"); return true; }
if ($sPath === "/bueno") { header("Content-Type: application/zip"); readfile("$sDir/bueno.zip"); return true; }
if ($sPath === "/api/Fichero/download/5") { http_response_code(500); echo "error"; return true; }
if ($sPath === "/api/Fichero/downloadLink/5") { echo "http://" . $_SERVER["HTTP_HOST"] . "/bueno"; return true; }
http_response_code(404);
return true;
');
$iServePort = 18000 + getmypid() % 1000;
$Server = proc_open(['php', '-S', '127.0.0.1:' . $iServePort, $sServeDir . '/router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $aPipes);
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $iServePort) === false; $i++) {
    usleep(100000);
}
putenv('BIDE_DOWNLOAD_WAIT=0');
ob_start();
$sFlaky = Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/flaky');
$sFromHtml = Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/html', 'http://127.0.0.1:' . $iServePort . '/bueno');
$sHtmlSource = Download::$sLastSource;
[$bHtmlOk, $sHtmlWhy] = Download::fetchWithRetries('http://127.0.0.1:' . $iServePort . '/html');
// La copia guardada: lo bajado bien se copia a BIDE_GTFS_NUEVOS, y sin fuente ni respaldo se usa la de
// BIDE_GTFS_GUARDADOS.
@mkdir($sServeDir . '/nuevos');
@mkdir($sServeDir . '/guardados');
putenv('BIDE_GTFS_NUEVOS=' . $sServeDir . '/nuevos');
putenv('BIDE_GTFS_GUARDADOS=' . $sServeDir . '/guardados');
Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/bueno', null, 'prueba');
$bWaits = !is_file($sServeDir . '/nuevos/prueba.zip');
Download::confirmCopies();
$bKept = $bWaits && is_file($sServeDir . '/nuevos/prueba.zip') && hash_file('sha256', $sServeDir . '/nuevos/prueba.zip') === hash_file('sha256', $sGoodZip);
copy($sGoodZip, $sServeDir . '/guardados/prueba.zip');
$sFromSaved = Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/no-existe', 'http://127.0.0.1:' . $iServePort . '/html', 'prueba');
$sSavedSource = Download::$sLastSource;
// Si lo de hoy es un recorte de la copia, se usa la copia, que no se cambia por él.
copy($sWholeWeek, $sServeDir . '/guardados/urbano.zip');
$sFromTrimmed = Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/recorte', null, 'urbano');
$sTrimmedSource = Download::$sLastSource;
Download::confirmCopies();
$bTrimmedKept = is_file($sServeDir . '/nuevos/urbano.zip');
// Si la copia guardada ya era un recorte, vale la completa del repositorio, también cuando no responde la fuente.
@mkdir($sServeDir . '/completos');
copy($sWholeWeek, $sServeDir . '/completos/urbano.zip');
copy($sTrimmed, $sServeDir . '/guardados/urbano.zip');
$sRepositoryDir = Download::$sCompleteDir;
Download::$sCompleteDir = $sServeDir . '/completos';
$aFromComplete = array_map(fn(string $sPage) => hash_file('sha256', Download::resolveZipPath('http://127.0.0.1:' . $iServePort . $sPage, null, 'urbano')), ['/recorte', '/no-existe']);
Download::$sCompleteDir = $sRepositoryDir;
// Solo lo que da la fuente principal apunta su huella; lo bajado del respaldo no.
Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/no-existe', 'http://127.0.0.1:' . $iServePort . '/bueno', 'prueba-respaldo');
$sPrimaryTsv = (string)@file_get_contents($sServeDir . '/nuevos/principales.tsv');
// Del NAP: si falla su API, su enlace directo (el mismo fichero).
$sFromNapLink = Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/api/Fichero/download/5');
$sNapLinkSource = Download::$sLastSource;
// Si con lo de hoy no sale la base, el despliegue la pide solo con la copia guardada: no se baja nada.
putenv('BIDE_SOLO_GUARDADOS=1');
$sOnlySaved = Download::resolveZipPath('http://127.0.0.1:' . $iServePort . '/bueno', null, 'prueba');
$sOnlySavedSource = Download::$sLastSource;
putenv('BIDE_SOLO_GUARDADOS');
putenv('BIDE_GTFS_NUEVOS');
putenv('BIDE_GTFS_GUARDADOS');
// Un servidor que ya ha agotado sus intentos con otra red tiene uno solo, hasta que vuelve a responder.
$sDownFile = $sServeDir . '/caidos';
putenv('BIDE_SERVIDORES_CAIDOS=' . $sDownFile);
@unlink($sServeDir . '/hits');
Download::fetchWithRetries('http://127.0.0.1:' . $iServePort . '/no-existe');
$sDownNoted = trim((string)@file_get_contents($sDownFile));
[$bOneTry] = Download::fetchWithRetries('http://127.0.0.1:' . $iServePort . '/flaky');
$iHitsWhenDown = (int)file_get_contents($sServeDir . '/hits');
Download::fetchWithRetries('http://127.0.0.1:' . $iServePort . '/bueno');
$sDownAfter = trim((string)file_get_contents($sDownFile));
putenv('BIDE_SERVIDORES_CAIDOS');
file_put_contents($sServeDir . '/hits', '3');
ob_end_clean();
putenv('BIDE_DOWNLOAD_WAIT');
proc_terminate($Server);
$Expect('copia guardada: con BIDE_SOLO_GUARDADOS se usa ella, sin bajar nada', $sOnlySavedSource === 'saved' && hash_file('sha256', $sOnlySaved) === hash_file('sha256', $sGoodZip));
$Expect('servidor caído: apuntado tras agotar los intentos, luego uno solo por fichero, y fuera de la lista en cuanto responde',
    $sDownNoted === '127.0.0.1' && !$bOneTry && $iHitsWhenDown === 1 && $sDownAfter === '', json_encode([$sDownNoted, $bOneTry, $iHitsWhenDown, $sDownAfter]));
$Expect('descarga: dos 500 seguidos y al tercer intento baja el GTFS de la fuente principal', is_file($sFlaky) && (int)file_get_contents($sServeDir . '/hits') === 3);
$Expect('descarga: una página de error con 200 no cuenta como GTFS y se usa la de respaldo', is_file($sFromHtml) && $sHtmlSource === 'fallback');
$Expect('descarga: lo que no es un zip falla con su motivo', $bHtmlOk === false && str_contains($sHtmlWhy, 'no es un zip'));
$Expect('copia guardada: un GTFS bajado bien se copia tal cual para guardarlo', $bKept);
$Expect('copia guardada: si lo de hoy es un recorte de ella, se usa ella y no se cambia por él',
    $sTrimmedSource === 'saved' && hash_file('sha256', $sFromTrimmed) === hash_file('sha256', $sWholeWeek) && !$bTrimmedKept);
$sWholeHash = hash_file('sha256', $sWholeWeek);
$Expect('copia guardada: si ya era un recorte, se usa la completa del repositorio, responda o no la fuente', $aFromComplete === [$sWholeHash, $sWholeHash]);
$MetaPdo = new PDO('sqlite::memory:');
$MetaPdo->exec('CREATE TABLE meta (key TEXT PRIMARY KEY, value TEXT)');
Schema::insertMeta($MetaPdo, [], 'saved', '2026-12-23');
$Expect('copia guardada: su fecha de publicación es la de su zip, no la de hoy',
    $MetaPdo->query("SELECT value FROM meta WHERE key = 'schedule_source_published'")->fetchColumn() === '2026-12-23');
$Expect('NAP: si su API falla, se baja el mismo fichero por su enlace directo', is_file($sFromNapLink) && $sNapLinkSource === 'nap-link');
$Expect('copia guardada: sin fuente ni respaldo que respondan, se usa la copia guardada', is_file($sFromSaved) && $sSavedSource === 'saved' && hash_file('sha256', $sFromSaved) === hash_file('sha256', $sGoodZip));
$sGoodHash = hash_file('sha256', $sGoodZip);
$Expect('huellas: lo que da la principal se apunta con su nombre; lo del respaldo o la copia guardada, no', $sPrimaryTsv === "prueba\t$sGoodHash\n" . str_repeat("urbano\t" . hash_file('sha256', $sTrimmed) . "\n", 2), json_encode($sPrimaryTsv));
$aMerged = Download::mergePrimaryHashes(['renfe' => ['aaa' => '2026-12-01', 'bbb' => '2026-12-19'], 'vieja' => ['ccc' => '2026-11-01']],
    "renfe\tbbbb" . str_repeat('0', 60) . "\nprueba\t$sGoodHash\nmal\tno-es-huella\n", '2026-12-21');
$Expect('huellas: se juntan con las de antes, con el día de hoy, y se olvidan las de hace más de 14 días',
    $aMerged === ['prueba' => [$sGoodHash => '2026-12-21'], 'renfe' => ['bbb' => '2026-12-19', 'bbbb' . str_repeat('0', 60) => '2026-12-21']], json_encode($aMerged));
$Expect('huellas: un fichero que dio la principal hace 2 días tiene 2 días; uno que nunca dio, null',
    Download::primaryVersionAge($sGoodZip, [$sGoodHash => '2026-12-19'], '2026-12-21') === 2 && Download::primaryVersionAge($sGoodZip, ['otra' => '2026-12-21'], '2026-12-21') === null);
foreach (['nuevos', 'guardados', 'completos'] as $sSub) {
    array_map('unlink', glob($sServeDir . '/' . $sSub . '/*'));
    @rmdir($sServeDir . '/' . $sSub);
}
array_map('unlink', glob($sServeDir . '/*'));
@rmdir($sServeDir);

$Finish('construcción');
