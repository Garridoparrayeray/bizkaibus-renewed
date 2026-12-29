<?php
// Pruebas unitarias del algoritmo (engine/, repositorio aparte): emparejado, capas, ritmo, tramos, SIRI y registro de
// pasos. Sin engine/ a mano no se ejecutan. Uso: php tests/engine-test.php

if (!is_dir(__DIR__ . '/../engine')) {
    echo "SKIP sin engine/: las pruebas del algoritmo no se ejecutan\n";
    exit(0);
}
require __DIR__ . '/unit-harness.php';

use Core\Config;
use Engine\Bizkaibus\BlockChains;
use Engine\Bizkaibus\FeedMemory;
use Engine\Bizkaibus\PaceFactors;
use Engine\Bizkaibus\PassageLog;
use Engine\Bizkaibus\RealtimeMatcher;
use Engine\Bizkaibus\SegmentTimes;
use Engine\Bizkaibus\SiriVehicleMonitoringClient;
use Engine\Bizkaibus\TripOffsets;
use Models\ServiceJourney;
/* ------------------------------------------------------------------ */
$Section('RealtimeMatcher: posición sobre el trazado');

$iGps = T0 + 240;
$aLive = live(1500, 0, 3, $iGps);
$M = matcher($aLive, $iGps + 30);
$aPos = $M->positionFor('J_LINE', $aLive);
$Expect('el GPS a mitad del tramo P2-P3 se sitúa con el trazado', $aPos !== null && $aPos['method'] === 'shape');
$Expect('T_pos se interpola por metros (08:04:30)', $aPos !== null && $aPos['scheduledSeconds'] === T0 + 270, positionText($aPos));
$Expect('el retraso es T_gps - T_pos (-30 s, adelantado)', $M->currentDelaySeconds('J_LINE', $aLive) === -30);

[$iEta, $iDelay, $bPositioned] = $M->etaForStop('J_LINE', T0 + 720, $aLive);
$Expect('ETA = T_gps + (T_destino - T_pos) con k = 1 (08:11:30)', $iEta === T0 + 690 && $bPositioned, hms($iEta));
$Expect('etaForStop devuelve el mismo retraso', $iDelay === -30);
[$iEta] = $M->etaForStop('J_LINE', T0 + 60, $aLive);
$Expect('una parada ya pasada por el bus cae en el pasado (no sale como llegando ahora)', $iEta < $iGps - 120, hms($iEta));

$Pace = new PaceFactors(['global' => ['laborable.punta_manana' => 0.9]]);
$M = matcher($aLive, $iGps + 30, $Pace);
[$iEta] = $M->etaForStop('J_LINE', T0 + 720, $aLive);
$Expect('k de la franja escala solo el horario restante (08:10:45)', $iEta === T0 + 645, hms($iEta));
$Expect('k no cambia el retraso mostrado', $M->currentDelaySeconds('J_LINE', $aLive) === -30);

$M = matcher($aLive, $iGps + 30, $Pace, 40.0, DATE_WEEKEND);
[$iEta] = $M->etaForStop('J_LINE', T0 + 720, $aLive);
$Expect('un factor de laborable no se aplica en fin de semana', $iEta === T0 + 690, hms($iEta));

/* Tramos aprendidos de las capturas (S1>S2, S2>S3); S3>S4 no tiene datos y usa el horario con k. */
$Segments = new SegmentTimes(['segments' => [
    'S1>S2' => ['n' => 5, 'all' => 60],
    'S2>S3' => ['n' => 5, 'all' => 100],
]]);
$M = matcher($aLive, $iGps + 30, null, 40.0, DATE_WEEKDAY, $Segments);
[$iEta, $iDelay] = $M->etaForStop('J_LINE', T0 + 720, $aLive);
$Expect('con tiempos por tramo: medio tramo de 60 s + 100 s + 180 s del horario (08:09:10)', $iEta === T0 + 550, hms($iEta));
$Expect('el retraso mostrado es la llegada estimada menos la hora publicada de esa parada (08:09:10 contra 08:12:00)', $iDelay === -170, (string)$iDelay);
// Cabecera y lista dicen lo mismo: el retraso que se enseña es el de la próxima parada, no el de la posición.
$Expect('sin tiempos aprendidos el retraso enseñado coincide con el de la posición (−30 s)', matcher($aLive, $iGps + 30)->displayDelaySeconds('J_LINE', $aLive) === -30);
[, $iDelayNext] = $M->etaForStop('J_LINE', T0 + 360, $aLive, 3);
$Expect('con tiempos aprendidos el retraso de la posición (−30 s) y el de la próxima parada (−90 s) son distintos', $M->currentDelaySeconds('J_LINE', $aLive) === -30 && $iDelayNext === -90, (string)$iDelayNext);
$Expect('el retraso enseñado es el de la próxima parada (−90 s), el mismo de la lista, no el de la posición', $M->displayDelaySeconds('J_LINE', $aLive) === -90, (string)$M->displayDelaySeconds('J_LINE', $aLive));
[$iEta] = $M->etaForStop('J_LINE', T0 + 360, $aLive);
$Expect('con tiempos por tramo solo se suman los tramos hasta la parada pedida (08:04:30)', $iEta === T0 + 270, hms($iEta));

$M = matcher($aLive, $iGps + 30, $Pace, 40.0, DATE_WEEKDAY, $Segments);
[$iEta] = $M->etaForStop('J_LINE', T0 + 720, $aLive);
$Expect('el factor k solo se aplica a los tramos sin datos (08:08:52)', $iEta === T0 + 532, hms($iEta));

$SegmentsBand = new SegmentTimes(['segments' => ['S1>S2' => ['n' => 9, 'all' => 60, 'laborable.punta_manana' => 120]]]);
$Expect('el tiempo de la franja manda sobre el general', $SegmentsBand->seconds('S1', 'S2', 'laborable.punta_manana') === 120.0 && $SegmentsBand->seconds('S1', 'S2', 'laborable.noche') === 60.0);
$Expect('un tramo sin datos no tiene tiempo aprendido', $SegmentsBand->seconds('S2', 'S1', 'laborable.noche') === null);

$aNear = live(1500, 30, 3, $iGps);
$Expect('a 30 m del trazado sigue en ruta', matcher($aNear, $iGps)->positionFor('J_LINE', $aNear) !== null);
$aFar = live(1500, 80, 3, $iGps);
$MFar = matcher($aFar, $iGps);
$Expect('a 80 m del trazado (> 50 m) queda fuera de ruta', $MFar->positionFor('J_LINE', $aFar) === null);
[$iEta, , $bPositioned] = $MFar->etaForStop('J_LINE', T0 + 720, $aFar);
$Expect('fuera de ruta la ETA es el horario + retraso del feed', $iEta === T0 + 720 && !$bPositioned, hms($iEta));
[$iEtaNext] = $MFar->etaForStop('J_LINE', T0 + 360, $aFar, 3);
$Expect('fuera de ruta el retraso mostrado sale de la parada registrada, igual que la ETA de la lista', $MFar->currentDelaySeconds('J_LINE', $aFar) === $iEtaNext - (T0 + 360), (string)$MFar->currentDelaySeconds('J_LINE', $aFar));

/* ------------------------------------------------------------------ */
$Section('RealtimeMatcher: cuándo no se fía del GPS');

$aStale = live(1500, 0, 3, $iGps);
$Expect('un dato GPS de hace 9 min todavía vale', matcher($aStale, $iGps + 9 * 60)->positionFor('J_LINE', $aStale) !== null);
$Expect('un dato GPS de hace 11 min (> 10) se descarta', matcher($aStale, $iGps + 11 * 60)->positionFor('J_LINE', $aStale) === null);

// Esperando en la primera parada el feed ya apunta a la segunda (orden 2).
$aWaiting = live(20, 0, 2, T0 - 600);
$MWaiting = matcher($aWaiting, T0 - 590);
$aWaitingPos = $MWaiting->positionFor('J_LINE', $aWaiting);
$Expect('un bus que espera en la primera parada antes de su hora ya se sitúa: sale a su hora', $aWaitingPos !== null && $aWaitingPos['method'] === 'origin' && $aWaitingPos['locationSeconds'] === T0, positionText($aWaitingPos));
[$iEta, $iDelay, $bPositioned] = $MWaiting->etaForStop('J_LINE', T0 + 720, $aWaiting);
$Expect('esperando en la primera parada, la llegada sale de su hora de salida y sin retraso (08:12:00)', $iEta === T0 + 720 && $iDelay === 0 && $bPositioned, hms($iEta));
$aFirstRow = ['service_journey_id' => 'J_LINE', 'line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'arrival_seconds' => T0, 'stop_seq' => 1];
$aFirstOut = $MWaiting->enrich([$aFirstRow])[0];
$Expect('en la primera parada sale «en directo» a su hora, no como ya pasado', $aFirstOut['status'] === 'live' && $aFirstOut['etaSeconds'] === T0, $aFirstOut['status'] . ' ' . hms((int)$aFirstOut['etaSeconds']));
$Expect('esperando en la primera parada, la fila lo dice (atOrigin) para enseñarlo «en la parada»', $aFirstOut['atOrigin'] === true);
$aSecondOut = $MWaiting->enrich([['service_journey_id' => 'J_LINE', 'line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'arrival_seconds' => T0 + 180, 'stop_seq' => 2]])[0];
$Expect('en la segunda parada no: el bus no está en ella', $aSecondOut['status'] === 'live' && $aSecondOut['atOrigin'] === false);
$aSameTimeOut = $MWaiting->enrich([['service_journey_id' => 'J_LINE', 'line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'arrival_seconds' => T0, 'stop_seq' => 2]])[0];
$Expect('ni aunque la segunda parada tenga la misma hora que la primera: cuenta el orden, no la hora', $aSameTimeOut['atOrigin'] === false);
$aOnRoute = live(1500, 0, 3, T0 + 240);
$aOnRouteOut = matcher($aOnRoute, T0 + 270)->enrich([['service_journey_id' => 'J_LINE', 'line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'arrival_seconds' => T0 + 720, 'stop_seq' => 5]])[0];
$Expect('un autobús en ruta no está en la cabecera', $aOnRouteOut['status'] === 'live' && $aOnRouteOut['atOrigin'] === false);
$SegmentsLearned = new SegmentTimes(['segments' => ['S0>S1' => ['n' => 9, 'all' => 200], 'S1>S2' => ['n' => 9, 'all' => 200]]]);
$MWaitingLearned = matcher($aWaiting, T0 - 590, null, 40.0, DATE_WEEKDAY, $SegmentsLearned);
[$iEta, , $bPositioned] = $MWaitingLearned->etaForStop('J_LINE', T0 + 360, $aWaiting, 3);
$Expect('con tramos aprendidos, esperando en la primera parada la llegada es la de la capa 3: salida + 1 min + tramos (08:07:40)', $iEta === T0 + 460 && $bPositioned, hms($iEta));
$aAway = live(600, 0, 2, T0 - 600);
$Expect('antes de su hora y lejos de la primera parada (600 m) no se sitúa: puede estar acabando otro viaje', matcher($aAway, T0 - 590)->positionFor('J_LINE', $aAway) === null);
$aTooEarly = live(0, 0, 2, T0 - 61 * 60);
$Expect('más de una hora antes de su salida no se sitúa', matcher($aTooEarly, T0 - 61 * 60)->positionFor('J_LINE', $aTooEarly) === null);
$aJustBefore = live(0, 0, 1, T0 - 30);
$Expect('30 s antes de la salida sí se sitúa (margen de 60 s)', matcher($aJustBefore, T0)->positionFor('J_LINE', $aJustBefore) !== null);

$aBadOrder = live(1500, 0, 42, $iGps);
$Expect('una próxima parada que no existe en el viaje descarta el GPS', matcher($aBadOrder, $iGps)->positionFor('J_LINE', $aBadOrder) === null);

$aWindow = live(500, 0, 5, $iGps);
$Expect('fuera de la ventana (3 tramos atrás) no se proyecta aunque esté sobre la ruta', matcher($aWindow, $iGps)->positionFor('J_LINE', $aWindow) === null);

// Bizkaibus: sin GPS utilizable (no lo manda o está fuera de la ruta) se muestra el horario oficial, sin estimar nada.
$aNoGps = live(1500, 0, 3, $iGps);
$aNoGps['lat'] = null;
$aNoGps['lon'] = null;
$aNoGps['locationSeconds'] = null;
$aNoGps['delaySeconds'] = 60;
$MNoGps = matcher($aNoGps, T0 + 300);
$Expect('Bizkaibus sin GPS: no cuenta como en vivo', !$MNoGps->isLive('J_LINE', $aNoGps));
[$iEta, $iDelay, $bPositioned] = $MNoGps->etaForStop('J_LINE', T0 + 720, $aNoGps);
$Expect('Bizkaibus sin GPS: la ETA es la hora oficial y no hay retraso', $iEta === T0 + 720 && $iDelay === 0 && !$bPositioned, hms($iEta));
$Expect('Bizkaibus sin GPS: el retraso mostrado es 0 aunque el feed diga otra cosa', $MNoGps->currentDelaySeconds('J_LINE', $aNoGps) === 0);
$aRowOfficial = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 720];
$aOfficial = $MNoGps->enrich([$aRowOfficial])[0];
$Expect('enrich: sin GPS la salida sale programada con su hora oficial', $aOfficial['status'] === 'scheduled' && $aOfficial['etaSeconds'] === T0 + 720 && $aOfficial['delaySeconds'] === 0, json_encode([$aOfficial['status'], $aOfficial['etaSeconds']]));
$aOffRouteBus = live(1500, 200, 3, $iGps);
$aOffRouteNoClock = $aOffRouteBus;
$aOffRouteNoClock['locationSeconds'] = null;
$Expect('Bizkaibus con GPS fuera de la ruta y sin hora del dato: horario oficial', !matcher($aOffRouteNoClock, $iGps + 30)->isLive('J_LINE', $aOffRouteNoClock) && matcher($aOffRouteNoClock, $iGps + 30)->enrich([$aRowOfficial])[0]['status'] === 'scheduled');
$Expect('Bizkaibus con GPS en ruta: en directo', matcher($aLive, $iGps + 30)->enrich([$aRowOfficial])[0]['status'] === 'live');

// Si el cálculo con GPS falla por lo que sea (base de datos rota, dato imposible), la salida cae al horario oficial en
// vez de romper la parada.
$PdoBroken = new PDO('sqlite::memory:');
$PdoBroken->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$PdoBroken->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$MBroken = new RealtimeMatcher(['3414|808' => [$aLive]], new ServiceJourney($PdoBroken), $iGps + 30, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$aBrokenOut = $MBroken->enrich([$aRowOfficial])[0];
$Expect('si el cálculo con GPS falla, la salida sale con el horario oficial', $aBrokenOut['status'] === 'scheduled' && $aBrokenOut['etaSeconds'] === T0 + 720 && $aBrokenOut['delaySeconds'] === 0, json_encode([$aBrokenOut['status'], $aBrokenOut['etaSeconds']]));
$Expect('si el cálculo con GPS falla, ni la posición ni el retraso rompen nada', $MBroken->positionFor('J_LINE', $aLive) === null && $MBroken->currentDelaySeconds('J_LINE', $aLive) === 0 && $MBroken->etaForStop('J_LINE', T0 + 720, $aLive) === [T0 + 720, 0, false]);

/* Otras redes con SIRI (Euskotren, tranvías) no cambian: sin GPS siguen en directo con el retraso del feed. */
Config::set('euskotren');
$MOtherNetwork = matcher($aNoGps, T0 + 300);
$Expect('en otra red, sin GPS, sigue en directo', $MOtherNetwork->isLive('J_LINE', $aNoGps));
[$iEta] = $MOtherNetwork->etaForStop('J_LINE', T0 + 720, $aNoGps);
$Expect('en otra red, sin GPS, la ETA es la de siempre (ahora + horario desde la próxima parada)', $iEta === T0 + 300 + 360, hms($iEta));
Config::set('bus');

$Expect('sin datos en vivo la ETA es el horario', matcher($aLive, $iGps)->etaForStop('J_LINE', T0 + 720, null) === [T0 + 720, 0, false]);

/* ------------------------------------------------------------------ */
$Section('Bizkaibus: fuente de los buses en directo');
$aBusConfig = \Core\Networks::get('bus');
$Expect('los buses en directo salen del feed GPS SIRI del CTB (posicion y hora del dato), sin el feed de trip-updates', str_starts_with($aBusConfig['siri']['vehicle_monitoring_url'], 'https://ctb-siri.s3.eu-south-2.amazonaws.com/bizkaibus-vehicle-positions'));
$Expect('su reserva es la copia del mismo feed GPS en Moveuskadi, no el de trip-updates del CTB (daba «En hora» a todos)', ($aBusConfig['siri']['vehicle_monitoring_fallback_url'] ?? '') === 'https://opendata.euskadi.eus/transport/moveuskadi/bizkaibus/siri_bizkaibus_vehicle_monitoring.xml');
// Si el del CTB no responde, los buses salen de la reserva (aquí, un fichero con un bus).
$sFallbackXml = sys_get_temp_dir() . '/bideplus_vm_reserva_' . getmypid() . '.xml';
file_put_contents($sFallbackXml, '<?xml version="1.0"?><Siri xmlns="http://www.siri.org.uk/siri"><ServiceDelivery><VehicleMonitoringDelivery>'
    . '<VehicleActivity><RecordedAtTime>' . DATE_WEEKDAY . 'T17:39:41+01:00</RecordedAtTime><MonitoredVehicleJourney>'
    . '<VehicleLocation><Longitude>-2.963542</Longitude><Latitude>43.282227</Latitude></VehicleLocation>'
    . '<LocationRecordedAtTime>' . DATE_WEEKDAY . 'T17:39:41+01:00</LocationRecordedAtTime>'
    . '<VehicleJourneyRef>trp_A3411_804_OP9FIN_61200_O9FI3411_341103_12</VehicleJourneyRef><VehicleRef>1102</VehicleRef>'
    . '<MonitoredCall><StopPointRef>162</StopPointRef><VisitNumber>26</VisitNumber></MonitoredCall></MonitoredVehicleJourney></VehicleActivity>'
    . '</VehicleMonitoringDelivery></ServiceDelivery></Siri>');
$aFallbackNetwork = ['network' => 'prueba_reserva_' . getmypid(), 'siri' => ['vehicle_monitoring_url' => 'http://127.0.0.1:1/caido.xml',
    'vehicle_monitoring_fallback_url' => 'file://' . $sFallbackXml, 'http_timeout_seconds' => 2, 'cache_ttl_seconds' => 25]];
$aFromFallback = (new SiriVehicleMonitoringClient($aFallbackNetwork))->fetchActiveTrips();
$Expect('con el del CTB caído, el bus sale de la reserva', count($aFromFallback) === 1, json_encode(array_keys($aFromFallback)));
foreach ([$sFallbackXml, sys_get_temp_dir() . '/bizkaibusplus_siri_vm_' . $aFallbackNetwork['network'] . '.json',
    sys_get_temp_dir() . '/bideplus_feed_memory_' . $aFallbackNetwork['network'] . '.json'] as $sFallbackFile) {
    @unlink($sFallbackFile);
}

$Section('Lurraldebus: lectura del feed en directo');
$sLurSiri = '<?xml version="1.0"?><Siri xmlns="http://www.siri.org.uk/siri"><ServiceDelivery><VehicleMonitoringDelivery>'
    . '<VehicleActivity><RecordedAtTime>' . DATE_WEEKDAY . 'T08:30:10+02:00</RecordedAtTime><MonitoredVehicleJourney><LineRef>7</LineRef>'
    . '<FramedVehicleJourneyRef><DataFrameRef>' . DATE_WEEKDAY . '</DataFrameRef><DatedVehicleJourneyRef>7_702_LJ_29700</DatedVehicleJourneyRef></FramedVehicleJourneyRef>'
    . '<OriginAimedDepartureTime>' . DATE_WEEKDAY . 'T08:15:00+02:00</OriginAimedDepartureTime>'
    . '<VehicleLocation><Longitude>-1.98</Longitude><Latitude>43.31</Latitude></VehicleLocation><VehicleRef>412</VehicleRef>'
    . '<MonitoredCall><StopPointRef>130</StopPointRef><Order>5</Order></MonitoredCall></MonitoredVehicleJourney></VehicleActivity>'
    . '</VehicleMonitoringDelivery></ServiceDelivery></Siri>';
$aLur = \Engine\Lurraldebus\Live::parseSnapshot($sLurSiri, 'pesa', DATE_WEEKDAY);
$aLurEntry = $aLur['pesa:7|pesa:7_702_LJ_29700'][0] ?? null;
$Expect('el viaje lleva el prefijo del operador, como en la base de datos', $aLurEntry !== null && $aLurEntry['tripRef'] === 'pesa:7_702_LJ_29700' && $aLurEntry['lineId'] === 'pesa:7');
$Expect('posición, parada, orden y hora del dato', $aLurEntry !== null && $aLurEntry['lat'] === 43.31 && $aLurEntry['currentStopId'] === '130' && $aLurEntry['order'] === 5 && $aLurEntry['locationSeconds'] === 8 * 3600 + 30 * 60 + 10);
$Expect('salida de cabecera desde OriginAimedDepartureTime', $aLurEntry !== null && $aLurEntry['departureSeconds'] === 8 * 3600 + 15 * 60);
$Expect('un feed vacío no trae buses', \Engine\Lurraldebus\Live::parseSnapshot('<Siri xmlns="http://www.siri.org.uk/siri"><ServiceDelivery><VehicleMonitoringDelivery/></ServiceDelivery></Siri>', 'pesa', DATE_WEEKDAY) === []);
// Si no responde ningún operador es un fallo, no un feed vacío: sale lo último bueno y se reintenta al minuto (Cache).
$aDownNetwork = ['network' => 'prueba_caida_' . getmypid(), 'siri' => ['vehicle_monitoring_urls' => ['pesa' => 'http://127.0.0.1:1/caido.xml'], 'http_timeout_seconds' => 2, 'cache_ttl_seconds' => 25]];
$sDownCache = sys_get_temp_dir() . '/bizkaibusplus_siri_vm_' . $aDownNetwork['network'] . '.json';
$aLastGood = ['pesa:7|pesa:7_702_LJ_29700' => [$aLurEntry]];
file_put_contents($sDownCache, json_encode($aLastGood));
touch($sDownCache, time() - 60);
$aDown = \Engine\Lurraldebus\Live::vehicles($aDownNetwork);
$Expect('si no responde ningún operador, sale lo último bueno y queda marcado el fallo (no se guarda un feed vacío)', $aDown == $aLastGood && is_file($sDownCache . '.fail') && json_decode((string)file_get_contents($sDownCache), true) == $aLastGood, json_encode($aDown));
foreach ([$sDownCache, $sDownCache . '.fail', sys_get_temp_dir() . '/bideplus_feed_memory_' . $aDownNetwork['network'] . '.json'] as $sDownFile) {
    @unlink($sDownFile);
}
$Expect('motores separados: Lurraldebus no lee los datos aprendidos de Bizkaibus', (new \ReflectionClassConstant(\Engine\Lurraldebus\SegmentTimes::class, 'FILE_PATH'))->getValue() !== (new \ReflectionClassConstant(\Engine\Bizkaibus\SegmentTimes::class, 'FILE_PATH'))->getValue());

$Section('RealtimeMatcher: capa 2, parada registrada sin GPS utilizable');

/* J_LINE: paradas seq 1..5 con llegadas T0, +180, +360, +540, +720. El feed da la parada 3 como próxima. */
$aRegistered = live(1500, 0, 3, $iGps);
$aRegistered['lat'] = null;
$aRegistered['lon'] = null;
$aRegistered['locationSeconds'] = null;
$aRegistered['recordedSeconds'] = T0 + 250;
$MReg = matcher($aRegistered, T0 + 300);
$Expect('sin GPS pero con parada y hora del dato, el bus cuenta como en vivo', $MReg->isLive('J_LINE', $aRegistered));
[$iEta, $iDelay, $bPositioned] = $MReg->etaForStop('J_LINE', T0 + 720, $aRegistered, 5);
$Expect('la ETA parte de la hora del dato, a mitad del tramo hasta la próxima, más lo que queda (08:11:40)', $iEta === T0 + 700 && !$bPositioned, hms($iEta));
$Expect('el retraso mostrado es la ETA menos el horario de la parada', $iDelay === -20);
$Expect('el retraso del recorrido sale de la parada registrada y no del campo Delay del feed', $MReg->currentDelaySeconds('J_LINE', array_merge($aRegistered, ['delaySeconds' => 720])) === -20);
[$iEta] = $MReg->etaForStop('J_LINE', T0 + 360, $aRegistered, 3);
$Expect('para la propia próxima parada solo cuenta la mitad del tramo (08:05:40)', $iEta === T0 + 340, hms($iEta));
$MRegFast = matcher($aRegistered, T0 + 300, new PaceFactors(['global' => ['laborable.punta_manana' => 0.5]]));
[$iEtaFar, $iDelayFar] = $MRegFast->etaForStop('J_LINE', T0 + 720, $aRegistered, 5);
$Expect('con parada registrada, el retraso mostrado de una parada es su llegada estimada menos su hora publicada', $iDelayFar === $iEtaFar - (T0 + 720), json_encode([$iEtaFar - (T0 + 720), $iDelayFar]));
$aRowFarEarly = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 720 + 3 * 3600, 'stop_seq' => 5];
$aFarOut = $MRegFast->enrich([$aRowFarEarly])[0];
$Expect('si la llegada estimada difiere más de 45 min de la hora publicada, sale estimada con su llegada estimada y sin afirmar retraso', $aFarOut['status'] === 'estimated' && $aFarOut['delaySeconds'] === 0 && $aFarOut['etaSeconds'] < T0 + 720 + 3 * 3600, json_encode([$aFarOut['status'], $aFarOut['delaySeconds']]));
[$iEta, , ] = $MReg->etaForStop('J_LINE', T0 + 720, $aRegistered);
$Expect('sin número de parada no se estima: horario oficial', $iEta === T0 + 720, hms($iEta));

$aRowPassed = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 180, 'stop_seq' => 2];
$aRowTarget = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 720, 'stop_seq' => 5];
$aEnriched = $MReg->enrich([$aRowPassed, $aRowTarget]);
$Expect('enrich: la fila de una parada ya pasada sale como salida, con la hora estimada en que el bus la pasó (la de la parada registrada)', $aEnriched[0]['status'] === 'departed' && $aEnriched[0]['etaSeconds'] === T0 + 250, json_encode($aEnriched[0]['etaSeconds']));
$Expect('enrich: sin GPS, la fila de una parada posterior sale estimada (no en directo) con la ETA de la parada registrada y sin adelanto ni retraso', $aEnriched[1]['status'] === 'estimated' && $aEnriched[1]['etaSeconds'] === T0 + 700 && $aEnriched[1]['delaySeconds'] === 0, json_encode([$aEnriched[1]['status'], $aEnriched[1]['etaSeconds']]));

$aWaiting = $aRegistered;
$aWaiting['recordedSeconds'] = T0 - 120;
$Expect('un bus que espera en cabecera (viaje sin empezar) no cuenta como en vivo', !matcher($aWaiting, T0 - 100)->isLive('J_LINE', $aWaiting));
$Expect('un dato de hace más de 10 min no sirve: horario oficial', !matcher($aRegistered, T0 + 250 + 11 * 60)->isLive('J_LINE', $aRegistered));
$aNoClock = $aRegistered;
$aNoClock['recordedSeconds'] = null;
$Expect('sin hora del dato no se estima nada: horario oficial', !matcher($aNoClock, T0 + 300)->isLive('J_LINE', $aNoClock));

$aOffRoute = live(1500, 200, 3, $iGps);
$aOffRoute['recordedSeconds'] = $iGps;
$MOff = matcher($aOffRoute, $iGps + 30);
$Expect('con GPS fuera de la ruta se usa la parada registrada', $MOff->isLive('J_LINE', $aOffRoute) && $MOff->enrich([$aRowPassed])[0]['status'] === 'departed');
[$iEta] = $MOff->etaForStop('J_LINE', T0 + 720, $aOffRoute, 5);
$Expect('con GPS fuera de la ruta la ETA sale de la parada registrada (08:12:00)', $iEta === $iGps + 90 + 360, hms($iEta));
$aOnRoute = live(1500, 0, 3, $iGps);
$Expect('con GPS en ruta manda el GPS y no se descarta nada por el orden del feed', matcher($aOnRoute, $iGps + 30)->enrich([$aRowTarget])[0]['status'] === 'live');

/* Con GPS: en cuanto el bus pasa una parada (el feed ya marca la siguiente), esa salida se retira al momento. */
$aGpsPassed = live(1500, 0, 3, $iGps);
$MGpsPassed = matcher($aGpsPassed, $iGps + 30);
$aRowStop2 = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 180, 'stop_seq' => 2];
$aRowStop3 = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 360, 'stop_seq' => 3];
$aOutPassed = $MGpsPassed->enrich([$aRowStop2, $aRowStop3]);
$Expect('con GPS, la parada que el bus ya pasó sale como salida, con la hora en que el bus estuvo en ella (08:02:30)', $aOutPassed[0]['status'] === 'departed' && $aOutPassed[0]['etaSeconds'] === T0 + 150, json_encode([$aOutPassed[0]['status'], $aOutPassed[0]['etaSeconds']]));
$Expect('con GPS, la próxima parada sigue en directo', $aOutPassed[1]['status'] === 'live', $aOutPassed[1]['status']);

/* Tramo largo (cabecera, espera): la parada registrada no dice dónde va el bus, así que no se estima. */
$aLongSegment = $aRegistered;
$aLongSegment['order'] = 3;
$MLong = matcher($aLongSegment, T0 + 300);
$Expect('tramos de 3 min sí se estiman', $MLong->isLive('J_LINE', $aLongSegment));
$aBigGap = array_merge($aRegistered, ['order' => 5, 'recordedSeconds' => T0 + 600]);
$Expect('con tramo hasta la próxima parada de 3 min (orden 5) se estima', matcher($aBigGap, T0 + 620)->isLive('J_LINE', $aBigGap));

// Capa 3: sin ningún dato del bus (ni GPS ni registro de pasos), la hora se estima con los tiempos aprendidos (salida
// de cabecera + lo que tardan los buses) y sale como estimada («estimated»): la app enseña al lado la hora oficial.
$SegLearned = new SegmentTimes(['segments' => [
    'S0>S1' => ['n' => 5, 'all' => 100, 'laborable.punta_manana' => 100],
    'S1>S2' => ['n' => 5, 'all' => 100, 'laborable.punta_manana' => 100],
    'S2>S3' => ['n' => 5, 'all' => 100, 'laborable.punta_manana' => 100],
    'S3>S4' => ['n' => 5, 'all' => 100, 'laborable.punta_manana' => 100],
]]);
$aRowNoBus = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 720, 'stop_seq' => 5];
$MNoBus = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, $SegLearned);
$aNoBus = $MNoBus->enrich([$aRowNoBus])[0];
$Expect('sin datos del bus, la llegada es la salida de cabecera + tiempos aprendidos + 1 min (08:07:40), marcada como estimada', $aNoBus['status'] === 'estimated' && $aNoBus['etaSeconds'] === T0 + 400 + 60 && $aNoBus['delaySeconds'] === 0, json_encode([$aNoBus['status'], hms($aNoBus['etaSeconds'])]));
$MNoBusLate = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 + 500, new PaceFactors(), DATE_WEEKDAY, $SegLearned);
$aNoBusLate = $MNoBusLate->enrich([$aRowNoBus])[0];
$Expect('si lo estimado ya queda en el pasado, se deja el horario publicado (no se esconde ni se deja en 0 min)', $aNoBusLate['status'] === 'scheduled' && $aNoBusLate['etaSeconds'] === T0 + 720);
// Horario mucho más lento que los buses (A3514 por San Juan, Amorebieta: 59 min en horario, 28 de verdad). J_SLOW
// hace el mismo recorrido con 15 min por tramo: con los tiempos aprendidos el bus ya pasó. No se esconde (es una
// estimación): sale como «probablemente ya pasó» con su hora oficial, y la app lo pone al final y en gris.
$PdoSlow = buildFixture(40);
$PdoSlow->exec("INSERT INTO service_journeys VALUES ('J_SLOW', '3414', 'P1', '808', 'C1', " . T0 . ", 'SH_LINE')");
for ($i = 0; $i < 5; $i++) {
    $PdoSlow->exec("INSERT INTO passing_times VALUES ('J_SLOW', " . ($i + 1) . ", 'S$i', " . (T0 + $i * 900) . ', ' . (T0 + $i * 900) . ', ' . ($i * 1000.0) . ')');
}
$aRowSlow = array_merge($aRowNoBus, ['service_journey_id' => 'J_SLOW', 'arrival_seconds' => T0 + 3600]);
$aSlowPassed = (new RealtimeMatcher([], new ServiceJourney($PdoSlow), T0 + 3000, new PaceFactors(), DATE_WEEKDAY, $SegLearned))->enrich([$aRowSlow])[0];
$Expect('horario mucho más lento que lo aprendido y el bus ya debió pasar: sale como «puede haber pasado», con la hora oficial y la estimada de paso', $aSlowPassed['status'] === 'likely_departed' && $aSlowPassed['etaSeconds'] === T0 + 3600 && $aSlowPassed['likelyPassedSeconds'] === T0 + 460, json_encode([$aSlowPassed['status'], hms($aSlowPassed['etaSeconds'])]));
$aSlowSoon = (new RealtimeMatcher([], new ServiceJourney($PdoSlow), T0 + 300, new PaceFactors(), DATE_WEEKDAY, $SegLearned))->enrich([$aRowSlow])[0];
$Expect('mismo viaje antes de la hora estimada: sale estimado, con la hora estimada', $aSlowSoon['status'] === 'estimated' && $aSlowSoon['etaSeconds'] === T0 + 460);
$aSlowJustPassed = (new RealtimeMatcher([], new ServiceJourney($PdoSlow), T0 + 600, new PaceFactors(), DATE_WEEKDAY, $SegLearned))->enrich([$aRowSlow])[0];
$Expect('si la hora estimada pasó hace menos de 3 min (el bus puede ir con retraso), se deja el horario publicado', $aSlowJustPassed['status'] === 'scheduled' && $aSlowJustPassed['etaSeconds'] === T0 + 3600 && !isset($aSlowJustPassed['likelyPassedSeconds']));
$aSlowPastMargin = (new RealtimeMatcher([], new ServiceJourney($PdoSlow), T0 + 700, new PaceFactors(), DATE_WEEKDAY, $SegLearned))->enrich([$aRowSlow])[0];
$Expect('pasados 3 min de la hora estimada ya «puede haber pasado» (A3515 a Bermeo por San Juan: estimada 11:58, horario 12:13)', $aSlowPastMargin['status'] === 'likely_departed' && $aSlowPastMargin['likelyPassedSeconds'] === T0 + 460, $aSlowPastMargin['status']);
$aSlowUnlearned = (new RealtimeMatcher([], new ServiceJourney($PdoSlow), T0 + 3000, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes(['segments' => ['S0>S1' => ['n' => 5, 'all' => 100]], 'lengthRatios' => ['3' => ['all' => 0.1]]])))->enrich([$aRowSlow])[0];
$Expect('si casi ningún tramo tiene tiempo aprendido, no se esconde el viaje', $aSlowUnlearned['status'] === 'scheduled' && $aSlowUnlearned['etaSeconds'] === T0 + 3600, json_encode([$aSlowUnlearned['status'], hms($aSlowUnlearned['etaSeconds'])]));
$MNoLearned = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$Expect('sin tiempos aprendidos, se deja el horario publicado', $MNoLearned->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 720);
// Tramos sin tiempo aprendido: la proporción tiempo real / horario depende del largo del tramo (en la fixture, 1000 m
// por tramo y 180 s de horario).
$SegOne = ['S0>S1' => ['n' => 5, 'all' => 100]];
$MNoRatio = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes(['segments' => $SegOne]));
$Expect('sin proporciones por largo, un tramo sin aprender usa k x horario (08:11:40)', $MNoRatio->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 60 + 100 + 3 * 180, (string)$MNoRatio->enrich([$aRowNoBus])[0]['etaSeconds']);
$MRatio = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes(['segments' => $SegOne, 'lengthRatios' => ['3' => ['all' => 0.5]]]));
$Expect('con proporciones por largo, el tramo sin aprender de 1000 m usa la de su cubo (0,5 x 180 s = 90 s)', $MRatio->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 60 + 100 + 3 * 90, (string)$MRatio->enrich([$aRowNoBus])[0]['etaSeconds']);
$MRatioOther = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes(['segments' => $SegOne, 'lengthRatios' => ['0' => ['all' => 0.5]]]));
$Expect('si el cubo de su largo no tiene proporción, se vuelve a k x horario', $MRatioOther->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 60 + 100 + 3 * 180);
$MRatioNoShape = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes(['segments' => $SegOne, 'lengthRatios' => ['3' => ['all' => 0.5]]]));
$aRowNoShape = array_merge($aRowNoBus, ['service_journey_id' => 'J_NOSHAPE', 'trip_number' => '809']);
$Expect('sin largo del tramo (viaje sin dist_m) se usa k x horario', $MRatioNoShape->enrich([$aRowNoShape])[0]['etaSeconds'] === T0 + 60 + 100 + 3 * 180);
$Ratios = new SegmentTimes(['lengthRatios' => ['0' => ['all' => 1.1], '5' => ['all' => 0.5, 'laborable.noche' => 0.4]]]);
$Expect('cubos de largo: 299 m -> 0, 300 m -> 1, 2999 m -> 4, 3000 m -> 5', SegmentTimes::lengthBucket(299) === 0 && SegmentTimes::lengthBucket(300) === 1 && SegmentTimes::lengthBucket(2999) === 4 && SegmentTimes::lengthBucket(3000) === 5);
$Expect('la proporción de la franja manda sobre la del cubo', abs($Ratios->fallbackSeconds(100.0, 4000.0, 'laborable.noche') - 40.0) < 1e-9 && abs($Ratios->fallbackSeconds(100.0, 4000.0, 'laborable.manana') - 50.0) < 1e-9);
$Expect('sin largo, sin proporciones o con largo no positivo no hay estimación', $Ratios->fallbackSeconds(100.0, null, 'x') === null && (new SegmentTimes())->fallbackSeconds(100.0, 1000.0, 'x') === null && $Ratios->fallbackSeconds(100.0, 0.0, 'x') === null);
Config::set('euskotren');
$MOtherNoBus = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, $SegLearned);
$Expect('en otras redes se deja el horario publicado', $MOtherNoBus->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 720);
Config::set('bus');

/* GPS y parada registrada que no cuadran (más de 6 min): no se fía de ninguna, horario oficial. */
$aDisagree = live(1500, 0, 5, $iGps);
$MDisagree = matcher($aDisagree, $iGps + 30, new PaceFactors(['global' => ['laborable.punta_manana' => 0.0]]));
$aDisagreeOut = $MDisagree->enrich([$aRowTarget]);
$Expect('GPS y parada registrada discrepan más de 6 min: la salida sale con el horario oficial', $aDisagreeOut[0]['status'] === 'scheduled', $aDisagreeOut[0]['status']);
$aAgreeOut = matcher($aGpsPassed, $iGps + 30)->enrich([$aRowTarget]);
$Expect('GPS y parada registrada que cuadran: sigue en vivo', $aAgreeOut[0]['status'] === 'live', $aAgreeOut[0]['status']);

// Un viaje del feed que no es el que hace el bus (50 min de diferencia con el horario): la llegada estimada sigue
// valiendo, el retraso no se afirma.
$iFarGps = T0 + 3300;
$aFar = live(1500, 0, 3, $iFarGps);
$MFarDelay = matcher($aFar, $iFarGps + 30);
$aFarGpsOut = $MFarDelay->enrich([$aRowTarget])[0];
$Expect('con GPS, 50 min de diferencia con el horario: sigue en vivo y el retraso queda sin afirmar', $aFarGpsOut['status'] === 'live' && $aFarGpsOut['delaySeconds'] === null, json_encode([$aFarGpsOut['status'], $aFarGpsOut['delaySeconds']]));
$Expect('el retraso para mostrar es null si pasa de 45 min y un entero si no', $MFarDelay->displayDelayMinutes(50 * 60) === null && $MFarDelay->displayDelayMinutes(40 * 60) === 40 && $MFarDelay->displayDelayMinutes(null) === null);
$aNear = live(1500, 0, 3, T0 + 240 + 40 * 60);
$Expect('40 min de retraso sí se muestran', matcher($aNear, T0 + 240 + 40 * 60 + 30)->isLive('J_LINE', $aNear));

/* Otras redes con SIRI no usan la parada registrada: siguen con el cálculo de siempre. */
Config::set('euskotren');
$MOtherNetwork = matcher($aRegistered, T0 + 300);
$Expect('en otra red no se da ninguna fila por pasada con la parada registrada', $MOtherNetwork->enrich([$aRowPassed])[0]['status'] !== 'departed');
[$iEta] = $MOtherNetwork->etaForStop('J_LINE', T0 + 720, $aRegistered, 5);
$Expect('en otra red, sin GPS, la ETA es la de siempre (ahora + horario desde la próxima parada)', $iEta === T0 + 300 + 360, hms($iEta));
Config::set('bus');

// Corrección por viaje. J_LINE (S0 a S4, sale a las 08:00) llega a S4 a las 08:07:40 con los tramos aprendidos.
if (class_exists(TripOffsets::class)) {
    $Section('TripOffsets: corrección por viaje');
    $sLineKey = TripOffsets::key('3414', 'S0', 'S4', T0, 5);
    $Expect('el viaje se reconoce por línea, primera y última parada, salida y número de paradas', $sLineKey === '3414|S0|S4|28800|5', $sLineKey);
    $Expect('tercios de un recorrido de 5 paradas: 0 y 1 en el primero, 2 y 3 en el segundo, 4 en el tercero', [TripOffsets::part(0, 5), TripOffsets::part(1, 5), TripOffsets::part(2, 5), TripOffsets::part(3, 5), TripOffsets::part(4, 5), TripOffsets::part(9, 5)] === [0, 0, 1, 1, 2, 2]);
    $Trips = new TripOffsets([
        'trips' => [$sLineKey => ['laborable' => [10, 20, 30]]],
        'lines' => ['3414' => ['laborable.punta_manana' => 50]],
        'global' => ['laborable.punta_manana' => 70, 'fin_semana.punta_manana' => 90],
    ]);
    $Expect('con datos del viaje se usa el de su tercio', $Trips->seconds($sLineKey, '3414', DATE_WEEKDAY, T0, 4, 5) === 30.0 && $Trips->seconds($sLineKey, '3414', DATE_WEEKDAY, T0, 2, 5) === 20.0);
    $Expect('sin datos del viaje, el de su línea y franja', $Trips->seconds('3414|S0|S9|28800|9', '3414', DATE_WEEKDAY, T0, 4, 9) === 50.0);
    $Expect('sin datos de la línea, el de la franja', $Trips->seconds('1|A|B|28800|3', '1', DATE_WEEKDAY, T0, 1, 3) === 70.0);
    $Expect('el viaje solo tiene datos de laborable: en fin de semana va a la franja de fin de semana', $Trips->seconds($sLineKey, '3414', DATE_WEEKEND, T0, 4, 5) === 90.0);
    $Expect('sin tabla, no se corrige nada', (new TripOffsets())->seconds($sLineKey, '3414', DATE_WEEKDAY, T0, 4, 5) === 0.0 && (new TripOffsets())->isEmpty());
    // El feed escribe la línea con ceros delante (0651) y el horario sin ellos (651): las dos formas son la misma línea.
    $Expect('la clave del viaje no cambia por un cero delante de la línea', TripOffsets::key('03414', 'S0', 'S4', T0, 5) === $sLineKey);
    $Expect('con la línea como la escribe el feed se encuentran el viaje y la línea', $Trips->seconds('03414|S0|S4|28800|5', '03414', DATE_WEEKDAY, T0, 4, 5) === 30.0 && $Trips->seconds('03414|S0|S9|28800|9', '03414', DATE_WEEKDAY, T0, 4, 9) === 50.0);
    $TripsFeed = new TripOffsets(['lines' => ['03414' => ['laborable.punta_manana' => 50]]]);
    $Expect('una tabla escrita con ceros delante vale para la línea del horario', $TripsFeed->seconds('3414|S0|S9|28800|9', '3414', DATE_WEEKDAY, T0, 4, 9) === 50.0);
    $PaceFeed = new PaceFactors(['lines' => ['0651' => ['laborable.punta_manana' => 0.8]]]);
    $Expect('el factor de ritmo de 0651 vale para la línea 651 del horario, y al revés', $PaceFeed->factor('651', DATE_WEEKDAY, T0) === 0.8 && (new PaceFactors(['lines' => ['651' => ['laborable.punta_manana' => 0.8]]]))->factor('0651', DATE_WEEKDAY, T0) === 0.8);

    $MTrip = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 600, new PaceFactors(), DATE_WEEKDAY, $SegLearned, $Trips);
    $aTrip = $MTrip->enrich([$aRowNoBus])[0];
    $Expect('sin datos del bus, a la hora estimada se suma la corrección del viaje en S4 (tercer tercio: 30 s, 08:08:10)', $aTrip['status'] === 'estimated' && $aTrip['etaSeconds'] === T0 + 460 + 30, hms($aTrip['etaSeconds']));
    $Expect('la hora estimada es lo aprendido más la corrección', $MTrip->learnedArrival('J_LINE', T0 + 720, '3414') === T0 + 460 && $MTrip->tripOffsetSeconds('J_LINE', 4, '3414') === 30);
    $aRowNoSeq = $aRowNoBus;
    unset($aRowNoSeq['stop_seq']);
    $aRowNoSeq['stop_id'] = 'S4';
    $Expect('sin el orden de la parada, se encuentra por parada y hora', $MTrip->enrich([$aRowNoSeq])[0]['etaSeconds'] === T0 + 460 + 30);
    $Expect('con tramos pasados a mano y sin tabla de viajes, no se lee la del fichero', $MNoBus->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 460);

    // Festivo entre semana: tramos y corrección de fin de semana (40 s en S4 en vez de 30). El jueves 1 va el domingo; el
    // viernes 2, laborable, también un viaje de domingo (C_NAV, como el A2161 de las 10:05 los laborables de Navidad); el
    // martes 6, festivo con servicio reducido (el 25-12): ese viaje de domingo, los de todos los días y dos propios.
    $PdoHoliday = buildFixture(40);
    $PdoHoliday->exec("
        CREATE TABLE service_calendars (id TEXT PRIMARY KEY, from_date TEXT NOT NULL, to_date TEXT NOT NULL, weekday_mask INTEGER NOT NULL);
        CREATE TABLE service_calendar_exceptions (calendar_id TEXT NOT NULL, date TEXT NOT NULL, available INTEGER NOT NULL);
        INSERT INTO service_calendars VALUES ('C_DOM', '2026-01-01', '2026-12-31', 64), ('C_NAV', '2026-01-01', '2026-12-31', 64),
            ('C_LAB', '2026-01-01', '2026-12-31', 31), ('C_DIA', '2026-01-01', '2026-12-31', 127), ('C_ESP', '2026-01-01', '2026-12-31', 0);
        INSERT INTO service_calendar_exceptions VALUES ('C_DOM', '" . DATE_WEEKDAY . "', 1), ('C_NAV', '" . DATE_WEEKDAY . "', 1), ('C_LAB', '" . DATE_WEEKDAY . "', 0),
            ('C_LAB', '2026-10-03', 1), ('C_NAV', '2026-10-02', 1), ('C_NAV', '2026-10-06', 1), ('C_LAB', '2026-10-06', 0), ('C_ESP', '2026-10-06', 1);
    ");
    $InsHolidayTrip = $PdoHoliday->prepare("INSERT INTO service_journeys VALUES (?, '3414', 'P1', ?, ?, " . T0 . ', NULL)');
    foreach (['C_DOM' => 4, 'C_NAV' => 1, 'C_LAB' => 6, 'C_DIA' => 2, 'C_ESP' => 2] as $sCalendar => $iTrips) {
        for ($i = 0; $i < $iTrips; $i++) {
            $InsHolidayTrip->execute(['J_' . $sCalendar . $i, (string)(900 + $i), $sCalendar]);
        }
    }
    $HolidayJourneys = new ServiceJourney($PdoHoliday);
    $Expect('festivo: el día que circula el servicio de domingo (todo lo que va ese día va también los domingos)', $HolidayJourneys->isHoliday(DATE_WEEKDAY) && !$HolidayJourneys->isHoliday('2026-10-03') && !$HolidayJourneys->isHoliday('2026-10-05'));
    $Expect('festivo: no lo es un laborable en el que va además un viaje de domingo (3 de 9 viajes van los domingos)', !$HolidayJourneys->isHoliday('2026-10-02'));
    $Expect('festivo: sí con servicio reducido, aunque se añada solo parte del domingo (3 de 5 viajes van los domingos)', $HolidayJourneys->isHoliday('2026-10-06'));
    $Expect('festivo: sin calendarios en la base, ningún día lo es', !(new ServiceJourney(buildFixture(40)))->isHoliday(DATE_WEEKDAY));
    $Expect('festivo: la capa 3 calcula con el domingo de esa semana', TripOffsets::serviceDate(DATE_WEEKDAY, true) === DATE_WEEKEND && TripOffsets::serviceDate(DATE_WEEKDAY, false) === DATE_WEEKDAY);
    $TripsBoth = new TripOffsets(['trips' => [$sLineKey => ['laborable' => [10, 20, 30], 'fin_semana' => [10, 20, 40]]]]);
    $MHoliday = new RealtimeMatcher([], $HolidayJourneys, T0 - 600, new PaceFactors(), DATE_WEEKDAY, $SegLearned, $TripsBoth);
    $aHoliday = $MHoliday->enrich([$aRowNoBus])[0];
    $Expect('festivo entre semana: la hora estimada lleva la corrección de fin de semana (08:08:20)', $MHoliday->serviceDate() === DATE_WEEKEND && $aHoliday['etaSeconds'] === T0 + 460 + 40, hms($aHoliday['etaSeconds']));
    $MWorkday = new RealtimeMatcher([], $HolidayJourneys, T0 - 600, new PaceFactors(), '2026-10-02', $SegLearned, $TripsBoth);
    $Expect('el día siguiente, laborable, la de laborable (08:08:10)', $MWorkday->enrich([$aRowNoBus])[0]['etaSeconds'] === T0 + 460 + 30);
}

/* ------------------------------------------------------------------ */
$Section('RealtimeMatcher: el bus que llega a la parada no desaparece antes de pasarla');

$aRowS2 = ['service_journey_id' => 'J_LINE', 'line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'arrival_seconds' => T0 + 360, 'stop_seq' => 3];
$iLate = T0 + 600;
$aAtStop = live(2020, 0, 3, $iLate - 70);
$aAtStopOut = matcher($aAtStop, $iLate)->enrich([$aRowS2])[0];
$Expect('a 20 m de la parada y con el feed aún hacia ella, sigue en directo y llega «ahora», aunque el GPS sea de hace 70 s', $aAtStopOut['status'] === 'live' && $aAtStopOut['etaSeconds'] === $iLate, $aAtStopOut['status'] . ' ' . hms((int)$aAtStopOut['etaSeconds']));
$Expect('su retraso es al menos lo que ya va tarde', $aAtStopOut['delaySeconds'] >= $iLate - (T0 + 360), (string)$aAtStopOut['delaySeconds']);
$aFeedNext = live(2020, 0, 4, $iLate - 70);
$Expect('si el feed ya apunta a la siguiente parada, está pasada', matcher($aFeedNext, $iLate)->enrich([$aRowS2])[0]['status'] === 'departed');
$aFarPast = live(2300, 0, 3, $iLate - 70);
$Expect('si el GPS está a más de 150 m después de la parada, está pasada aunque el feed no lo diga', matcher($aFarPast, $iLate)->enrich([$aRowS2])[0]['status'] === 'departed');
$aStuck = live(1950, 0, 3, $iLate - 300);
$aStuckOut = matcher($aStuck, $iLate)->enrich([$aRowS2])[0];
$Expect('con la llegada cumplida hace más de 3 min y sin confirmación, «puede que ya haya pasado», sin desaparecer', $aStuckOut['status'] === 'likely_departed' && $aStuckOut['etaSeconds'] === $iLate, $aStuckOut['status']);
$Expect('la ficha del viaje usa la misma regla', !matcher($aAtStop, $iLate)->hasPassed('J_LINE', $aAtStop, T0 + 360, 3) && matcher($aFeedNext, $iLate)->hasPassed('J_LINE', $aFeedNext, T0 + 360, 3));

$Section('RealtimeMatcher: sin trazado (tramos entre paradas)');

$aSeg = live(1500, 100, 3, $iGps, 'trp_A3414_809_X_28800_x');
$MSeg = new RealtimeMatcher(['3414|809' => [$aSeg]], new ServiceJourney(buildFixture(40)), $iGps, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$aPos = $MSeg->positionFor('J_NOSHAPE', $aSeg);
$Expect('sin shape se proyecta sobre la recta entre paradas', $aPos !== null && $aPos['method'] === 'segment');
$Expect('sin shape el pasillo es max(150 m, 15 %): 100 m vale', $aPos !== null && $aPos['scheduledSeconds'] === T0 + 270);
$aSegFar = live(1500, 200, 3, $iGps, 'trp_A3414_809_X_28800_x');
$Expect('sin shape a 200 m queda fuera de ruta', $MSeg->positionFor('J_NOSHAPE', $aSegFar) === null);

/* ------------------------------------------------------------------ */
$Section('RealtimeMatcher: trazados que vuelven sobre sí mismos');

$aOut = live(250, 0, 2, T0 + 60);
$aPos = matcher($aOut, T0 + 60)->positionFor('J_LOOP', $aOut);
$Expect('en la ida (próxima = P2) se queda en la ida', $aPos !== null && $aPos['scheduledSeconds'] === T0 + 45, positionText($aPos));

$aBack = live(250, 40, 2, T0 + 300);
$aPos = matcher($aBack, T0 + 300, null, 40.0)->positionFor('J_LOOP', $aBack);
$Expect('en la vuelta, 40 m más cerca, gana la vuelta aunque el feed diga P2', $aPos !== null && $aPos['scheduledSeconds'] === T0 + 315, positionText($aPos));

$aClose = live(250, 10, 2, T0 + 300);
$aPos = matcher($aClose, T0 + 300, null, 10.0)->positionFor('J_LOOP', $aClose);
$Expect('si la vuelta está a menos de 20 m de diferencia, manda la próxima parada del feed', $aPos !== null && $aPos['scheduledSeconds'] === T0 + 45, positionText($aPos));

/* ------------------------------------------------------------------ */
$Section('RealtimeMatcher: emparejar el feed con el horario y enrich()');

$M = matcher($aLive, $iGps + 30);
$Expect('el VehicleJourneyRef se empareja por trip_aliases', $M->lookup('3414', '808', T0, 'J_LINE') === $aLive);
$aVariant = live(1500, 0, 3, $iGps, 'trp_A3414_808_OP9LJIN_28800_x');
$MVariant = new RealtimeMatcher(['3414|808' => [$aVariant]], new ServiceJourney(buildFixture(40)), $iGps, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$Expect('una variante de calendario fusionada (OP9LJIN) apunta al mismo viaje', $MVariant->journeyIdFor($aVariant) === 'J_LINE' && $MVariant->lookup('3414', '808', T0, 'J_LINE') === $aVariant);

$aOld = ['3414|808' => [
    ['departureSeconds' => T0 + 200, 'tag' => 'lejos'],
    ['departureSeconds' => T0 + 60, 'tag' => 'cerca'],
]];
$MOld = new RealtimeMatcher($aOld, null, T0, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$aHit = $MOld->lookup('3414', '808', T0);
$Expect('sin alias, gana la salida más cercana dentro de 180 s', $aHit !== null && $aHit['tag'] === 'cerca');
$Expect('sin alias, más de 180 s de diferencia no empareja', $MOld->lookup('3414', '808', T0 + 600) === null);
$Expect('una línea sin buses en el feed no empareja', $MOld->lookup('9999', '808', T0) === null);

$aRow = ['service_journey_id' => 'J_LINE', 'line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'arrival_seconds' => T0 + 720];
$aOut = $M->enrich([$aRow])[0];
$Expect('enrich marca la salida como live con la ETA calculada', $aOut['status'] === 'live' && $aOut['etaSeconds'] === T0 + 690 && $aOut['vehicleRef'] === 'BUS1');
$Expect('enrich conserva los campos originales de la fila', $aOut['arrival_seconds'] === T0 + 720 && $aOut['trip_number'] === '808');

$aPassed = ['arrival_seconds' => T0] + $aRow;
$aOut = $M->enrich([$aPassed])[0];
$Expect('una parada que el bus ya dejó atrás sale como departed', $aOut['status'] === 'departed');

$aOther = ['service_journey_id' => 'J_NOSHAPE', 'trip_number' => '777'] + $aRow;
$aOut = $M->enrich([$aOther])[0];
$Expect('una salida sin bus en el feed queda programada', $aOut['status'] === 'scheduled' && $aOut['etaSeconds'] === T0 + 720 && $aOut['delaySeconds'] === 0);

$aOut = $MFar->enrich([$aRow])[0];
$Expect('un bus fuera de ruta deja la salida como programada', $aOut['status'] === 'scheduled');

/* ------------------------------------------------------------------ */
$Section('PaceFactors');

$Expect('jueves 07:30 es laborable.punta_manana', PaceFactors::bandFor(DATE_WEEKDAY, 7 * 3600 + 1800) === 'laborable.punta_manana');
$Expect('domingo 10:00 es fin_semana.manana', PaceFactors::bandFor(DATE_WEEKEND, 10 * 3600) === 'fin_semana.manana');
$Expect('16:00 en punto ya es punta_tarde', PaceFactors::bandFor(DATE_WEEKDAY, 16 * 3600) === 'laborable.punta_tarde');
$Expect('pasada la medianoche (25:10 GTFS) es madrugada', PaceFactors::bandFor(DATE_WEEKDAY, 25 * 3600 + 600) === 'laborable.madrugada');
$P = new PaceFactors(['global' => ['laborable.manana' => 0.9, 'laborable.noche' => 0.1, 'laborable.mediodia' => 5], 'lines' => ['A1' => ['laborable.manana' => 0.8]]]);
$Expect('el factor por línea tiene prioridad sobre el global', $P->factor('A1', DATE_WEEKDAY, 10 * 3600) === 0.8);
$Expect('otra línea usa el global', $P->factor('B2', DATE_WEEKDAY, 10 * 3600) === 0.9);
$Expect('sin valor para la franja, k = 1', $P->factor('B2', DATE_WEEKEND, 10 * 3600) === 1.0);
$Expect('k se limita por abajo a 0,6', $P->factor(null, DATE_WEEKDAY, 21 * 3600) === PaceFactors::MIN_FACTOR);
$Expect('k se limita por arriba a 1,2', $P->factor(null, DATE_WEEKDAY, 14 * 3600) === PaceFactors::MAX_FACTOR);
$Expect('un fichero que no existe da k = 1', PaceFactors::fromFile('/no/existe.json')->factor(null, DATE_WEEKDAY, 10 * 3600) === 1.0);
// Acumulado de muestras: tope por tipo de día (los laborables no echan a las de fin de semana).
$aPaceSamples = [];
foreach ([['2026-11-14', 'fin_semana.manana'], ['2026-11-15', 'fin_semana.noche'], ['2026-11-17', 'laborable.manana'],
    ['2026-11-18', 'laborable.manana'], ['2026-11-19', 'laborable.noche'], ['2026-11-20', 'laborable.manana']] as [$sDay, $sBand]) {
    $aPaceSamples[] = ['date' => $sDay, 'at' => 100, 'band' => $sBand, 'track' => $sDay];
}
$aCapped = PaceFactors::capSamples($aPaceSamples, ['laborable' => 2, 'fin_semana' => 1]);
$Expect('tope por tipo de día: se quedan los 2 laborables y el fin de semana más recientes, en orden de fecha',
    array_column($aCapped, 'date') === ['2026-11-15', '2026-11-19', '2026-11-20']);
$Expect('un tipo de día sin tope se queda entero', \count(PaceFactors::capSamples($aPaceSamples, ['laborable' => 1])) === 3);
// Recalibrado sin muestras de un tipo de día: sus franjas se quedan como estaban.
$aPaceBefore = ['global' => ['laborable.manana' => 0.9, 'fin_semana.manana' => 0.85], 'lines' => ['651' => ['laborable.manana' => 0.8, 'fin_semana.noche' => 0.95]],
    'meta' => ['global' => ['laborable.manana' => 300, 'fin_semana.manana' => 120], 'lines' => ['651' => ['laborable.manana' => 40, 'fin_semana.noche' => 30]]]];
$aPaceNew = ['global' => ['laborable.manana' => 0.88], 'lines' => [], 'meta' => ['global' => ['laborable.manana' => 310], 'lines' => []]];
[$aPaceMerged, $aPaceKept] = PaceFactors::carryOverDayTypes($aPaceNew, $aPaceBefore);
$Expect('recalibrado sin fin de semana: mantiene sus franjas globales y por línea; lo laborable es lo nuevo',
    $aPaceKept === ['fin_semana'] && $aPaceMerged['global'] === ['laborable.manana' => 0.88, 'fin_semana.manana' => 0.85]
    && $aPaceMerged['lines'] === ['651' => ['fin_semana.noche' => 0.95]] && $aPaceMerged['meta']['global']['fin_semana.manana'] === 120);
$Expect('con los dos tipos de día medidos no se mantiene nada', PaceFactors::carryOverDayTypes($aPaceBefore, $aPaceNew) === [$aPaceBefore, []]);

$aData = json_decode((string)file_get_contents(PaceFactors::defaultPath()), true);
$aBands = [];
foreach (['laborable', 'fin_semana'] as $sDay) {
    foreach (['madrugada', 'punta_manana', 'manana', 'mediodia', 'punta_tarde', 'noche'] as $sBand) {
        $aBands[] = $sDay . '.' . $sBand;
    }
}
$bValid = \is_array($aData) && isset($aData['global']) && \is_array($aData['global']);
$aBad = [];
if ($bValid) {
    $aAll = ['global' => $aData['global']];
    foreach ($aData['lines'] ?? [] as $sLine => $aLineBands) {
        $aAll['línea ' . $sLine] = $aLineBands;
    }
    foreach ($aAll as $sWhere => $aValues) {
        foreach ($aValues as $sBand => $dValue) {
            if (!\in_array($sBand, $aBands, true) || !is_numeric($dValue) || $dValue < PaceFactors::MIN_FACTOR || $dValue > PaceFactors::MAX_FACTOR) {
                $aBad[] = $sWhere . ':' . $sBand . '=' . json_encode($dValue);
            }
        }
    }
}
$Expect('engine/bizkaibus/data/pace-factors.json es válido (franjas conocidas, k entre 0,6 y 1,2)', $bValid && empty($aBad), implode(', ', $aBad));

$aSegmentsBad = [];
$sSegmentsPath = SegmentTimes::defaultPath();
if (is_file($sSegmentsPath)) {
    $aSegmentsFile = json_decode((string)file_get_contents($sSegmentsPath), true);
    if (!is_array($aSegmentsFile) || !is_array($aSegmentsFile['segments'] ?? null)) {
        $aSegmentsBad[] = 'formato';
    } else {
        foreach ($aSegmentsFile['segments'] as $sKey => $aSegment) {
            foreach ($aSegment as $sGroup => $Value) {
                $bGroupOk = $sGroup === 'n' || $sGroup === 'all' || \in_array($sGroup, $aBands, true);
                if (!preg_match('/^[^>]+>[^>]+$/', (string)$sKey) || !$bGroupOk || !is_int($Value) || $Value <= 0 || $Value > 3 * 3600) {
                    $aSegmentsBad[] = $sKey . ':' . $sGroup . '=' . json_encode($Value);
                }
            }
        }
    }
}
$Expect('engine/bizkaibus/data/segment-times.json es válido si existe (tramos desde>hasta, segundos entre 1 y 3 h)', empty($aSegmentsBad), implode(', ', array_slice($aSegmentsBad, 0, 5)));

/* ------------------------------------------------------------------ */
$Section('SIRI-VM (parseo del feed)');

$sXml = <<<XML
<Siri xmlns="http://www.siri.org.uk/siri"><ServiceDelivery><VehicleMonitoringDelivery>
<VehicleActivity><RecordedAtTime>2026-10-01T08:04:00+02:00</RecordedAtTime><MonitoredVehicleJourney>
  <VehicleJourneyRef>trp_A3414_808_OP9LSEPT_28800_abc</VehicleJourneyRef><Delay>PT1M30S</Delay><VehicleRef>4521</VehicleRef>
  <VehicleLocation><Longitude>-2.93</Longitude><Latitude>43.27</Latitude></VehicleLocation>
  <MonitoredCall><StopPointRef>0123</StopPointRef><VisitNumber>3</VisitNumber></MonitoredCall>
</MonitoredVehicleJourney></VehicleActivity>
<VehicleActivity><MonitoredVehicleJourney>
  <VehicleJourneyRef>trp_A3414_808_OP9LJIN_30000_abc</VehicleJourneyRef><Delay>-PT45S</Delay>
  <LocationRecordedAtTime>2026-09-30T23:59:00+02:00</LocationRecordedAtTime>
  <VehicleLocation><Longitude>-2.9</Longitude><Latitude>43.2</Latitude></VehicleLocation>
  <MonitoredCall><Order>7</Order></MonitoredCall>
</MonitoredVehicleJourney></VehicleActivity>
<VehicleActivity><MonitoredVehicleJourney><VehicleJourneyRef>referencia-rara</VehicleJourneyRef></MonitoredVehicleJourney></VehicleActivity>
</VehicleMonitoringDelivery></ServiceDelivery></Siri>
XML;
$aMap = SiriVehicleMonitoringClient::parse($sXml, DATE_WEEKDAY);
$aFirst = $aMap['3414|808'][0] ?? null;
$aSecond = $aMap['3414|808'][1] ?? null;
$Expect('agrupa por línea|número de viaje y descarta referencias que no encajan', array_keys($aMap) === ['3414|808'] && \count($aMap['3414|808']) === 2);
$Expect('lee la salida del VehicleJourneyRef (28800 s)', $aFirst !== null && $aFirst['departureSeconds'] === 28800);
$Expect('Delay PT1M30S = 90 s y -PT45S = -45 s', $aFirst !== null && $aSecond !== null && $aFirst['delaySeconds'] === 90 && $aSecond['delaySeconds'] === -45);
$Expect('lee GPS, hora del dato (08:04:00), parada y VisitNumber', $aFirst !== null && $aFirst['lat'] === 43.27 && $aFirst['locationSeconds'] === T0 + 240 && $aFirst['currentStopId'] === '0123' && $aFirst['order'] === 3);
$Expect('Order tiene prioridad y un GPS de otro día se descarta', $aSecond !== null && $aSecond['order'] === 7 && $aSecond['lat'] === null && $aSecond['locationSeconds'] === null);
$Expect('guarda la hora del dato (RecordedAtTime) aunque no haya GPS', $aFirst !== null && $aFirst['recordedSeconds'] === T0 + 240 && $aSecond !== null && $aSecond['recordedSeconds'] === null);
$Expect('un XML roto devuelve un mapa vacío', SiriVehicleMonitoringClient::parse('<Siri><roto', DATE_WEEKDAY) === []);
$sXmlZero = '<Siri xmlns="http://www.siri.org.uk/siri"><ServiceDelivery><VehicleMonitoringDelivery><VehicleActivity>'
    . '<RecordedAtTime>2026-10-01T08:04:00+02:00</RecordedAtTime><MonitoredVehicleJourney>'
    . '<VehicleJourneyRef>trp_A0651_738_OP43SIN_57900_x</VehicleJourneyRef><MonitoredCall><Order>4</Order></MonitoredCall>'
    . '</MonitoredVehicleJourney></VehicleActivity></VehicleMonitoringDelivery></ServiceDelivery></Siri>';
$aMapZero = SiriVehicleMonitoringClient::parse($sXmlZero, DATE_WEEKDAY);
$Expect('la línea A0651 del feed se lee como 651, igual que en el horario', array_keys($aMapZero) === ['651|738'] && ($aMapZero['651|738'][0]['lineId'] ?? '') === '651', implode(', ', array_keys($aMapZero)));

/* ------------------------------------------------------------------ */
$Section('Buses que faltan en una lectura del feed (FeedMemory)');
$iHeldGps = T0 + 240;
$aHeldBus = live(1500, 0, 3, $iHeldGps);
$aOtherBus = live(0, 0, 2, $iHeldGps);
$aOtherBus['vehicleRef'] = 'BUS2';
$aPrevious = ['3414|808' => [$aHeldBus]];
$aHeld = FeedMemory::withHeld([], $aPrevious, $iHeldGps + 60);
$Expect('un bus que falta se sigue usando con su último dato', ($aHeld['3414|808'][0]['vehicleRef'] ?? '') === 'BUS1' && !empty($aHeld['3414|808'][0]['held']));
$Expect('pasado HOLD_SECONDS ya no se guarda', FeedMemory::withHeld([], $aPrevious, $iHeldGps + FeedMemory::HOLD_SECONDS + 1) === []);
$aOtherTrip = live(0, 0, 1, $iHeldGps + 60, 'trp_A3414_809_OP9LSEPT_30600_x');
$Expect('si el bus ya va en otro viaje, el anterior no se guarda', FeedMemory::withHeld(['3414|809' => [$aOtherTrip]], $aPrevious, $iHeldGps + 60) === ['3414|809' => [$aOtherTrip]]);
$Expect('si su viaje ya lo lleva otro bus, no se duplica', FeedMemory::withHeld(['3414|808' => [$aOtherBus]], $aPrevious, $iHeldGps + 60) === ['3414|808' => [$aOtherBus]]);
// El número de viaje se repite a lo largo del día (el 3333|704 tiene 49 salidas): otro bus en otra salida no lo tapa.
$aLaterDeparture = array_merge($aOtherBus, ['tripRef' => 'trp_A3414_808_OP9LSEPT_30600_x', 'departureSeconds' => T0 + 1800]);
$aHeldBeside = FeedMemory::withHeld(['3414|808' => [$aLaterDeparture]], $aPrevious, $iHeldGps + 60)['3414|808'];
$Expect('si otro bus lleva otra salida con el mismo número, el que falta se guarda igual', \count($aHeldBeside) === 2 && ($aHeldBeside[1]['vehicleRef'] ?? '') === 'BUS1' && !empty($aHeldBeside[1]['held']), json_encode(array_column($aHeldBeside, 'vehicleRef')));
$Expect('sin hora del dato no se guarda', FeedMemory::withHeld([], ['3414|808' => [['vehicleRef' => 'BUS1']]], $iHeldGps) === []);
$MHeld = new RealtimeMatcher($aHeld, new ServiceJourney(buildFixture(40)), $iHeldGps + 60, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$aHeldRow = $MHeld->enrich([['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 720, 'stop_seq' => 5]])[0];
$Expect('con el dato guardado la parada sigue en directo, con la llegada de esa posición', $aHeldRow['status'] === 'live' && $aHeldRow['etaSeconds'] === T0 + 690, json_encode([$aHeldRow['status'], hms($aHeldRow['etaSeconds'])]));

/* ------------------------------------------------------------------ */
$Section('Registro de pasos (buses que ya pasaron aunque hayan salido del directo)');
$aVmPass = ['3414|808' => [
    ['tripRef' => 'trp_A', 'order' => 4, 'recordedSeconds' => T0 + 500, 'locationSeconds' => T0 + 490],
    ['tripRef' => 'trp_B', 'order' => null, 'recordedSeconds' => T0 + 500],
    ['tripRef' => 'trp_C', 'order' => 2, 'recordedSeconds' => null, 'locationSeconds' => T0 + 300],
    ['tripRef' => 'trp_D', 'order' => 3],
]];
$Expect('se apunta «parada a la que va:hora» de cada viaje con parada y hora', PassageLog::fields($aVmPass) === ['trp_A' => '4:' . (T0 + 500), 'trp_C' => '2:' . (T0 + 300)], json_encode(PassageLog::fields($aVmPass)));
$Expect('valores mal formados no cuentan', PassageLog::decode('x') === null && PassageLog::decode(null) === null && PassageLog::decode('4:100') === ['order' => 4, 'seconds' => 100]);
$Expect('de los alias de un viaje vale el que llegó más lejos', PassageLog::merge(['J1', 'J1', 'J2'], ['2:100', '5:200', null]) === ['J1' => ['order' => 5, 'seconds' => 200]]);
$Expect('la clave es por red y por día', PassageLog::key('bus', '2026-10-29') === 'bide:bus:pass:2026-10-29');
$Expect('historial: una entrada por viaje y parada, con la hora', PassageLog::stopFields($aVmPass) === ['trp_A#4' => (string)(T0 + 500), 'trp_C#2' => (string)(T0 + 300)], json_encode(PassageLog::stopFields($aVmPass)));
$aHistory = PassageLog::stopsFromHash(['trp_X#5' => '200', 'trp_X#3' => '100', 'trp_Y#1' => '50', 'mal' => '1', 'trp_Z#2' => 'x']);
$Expect('historial: se agrupa por viaje y se ordena por parada', $aHistory === ['trp_X' => [3 => 100, 5 => 200], 'trp_Y' => [1 => 50]], json_encode($aHistory));
$Expect('sin almacén configurado no se consulta nada', PassageLog::forJourneys(new ServiceJourney(buildFixture(40)), ['J_LINE'], 'bus', DATE_WEEKDAY) === []);
$Expect('nombres de un viaje en el directo: su id y sus alias', (new ServiceJourney(buildFixture(40)))->tripRefsForJourneys(['J_LINE'])['J_LINE'] === ['J_LINE', 'trp_A3414_808_OP9LJIN_28800_x', 'trp_A3414_808_OP9LSEPT_28800_x'] || (new ServiceJourney(buildFixture(40)))->tripRefsForJourneys(['J_LINE'])['J_LINE'] === ['J_LINE', 'trp_A3414_808_OP9LSEPT_28800_x', 'trp_A3414_808_OP9LJIN_28800_x']);

$aAsked = [];
$MPass = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 + 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$MPass->setPassageLoader(function (array $aIds) use (&$aAsked) {
    $aAsked = array_merge($aAsked, $aIds);
    return ['J_LINE' => ['order' => 4, 'seconds' => T0 + 500]];
});
$aPassRows = [
    ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 360, 'stop_seq' => 3],
    ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0 + 540, 'stop_seq' => 4],
];
$aPassOut = $MPass->enrich($aPassRows);
$Expect('el registro dice que el bus ya va hacia la parada 4: la 3 sale como pasada, con la hora del registro', $aPassOut[0]['status'] === 'departed' && $aPassOut[0]['etaSeconds'] === T0 + 500, json_encode([$aPassOut[0]['status'], $aPassOut[0]['etaSeconds']]));
$Expect('la parada a la que va todavía no ha pasado', $aPassOut[1]['status'] === 'scheduled', $aPassOut[1]['status']);
$Expect('el registro se pide una vez por consulta, sin repetir viajes', $aAsked === ['J_LINE'], json_encode($aAsked));
$MPass->enrich($aPassRows);
$Expect('lo ya leído no se vuelve a pedir', $aAsked === ['J_LINE'], json_encode($aAsked));

// Esperando en cabecera el feed ya apunta a la parada 2: el registro de las 07:55 no dice que haya salido. Si el bus
// desaparece del feed antes de su hora (cambio de bus), la salida de las 08:00 no se da por pasada.
$MPassWaiting = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 - 60, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$MPassWaiting->setPassageLoader(fn(array $aIds) => ['J_LINE' => ['order' => 2, 'seconds' => T0 - 300]]);
$aPassWaiting = $MPassWaiting->enrich([['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => T0, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => T0, 'stop_seq' => 1, 'stop_id' => 'S0']])[0];
$Expect('un registro anterior a la salida de cabecera no da la cabecera por pasada', $aPassWaiting['status'] === 'scheduled' && $aPassWaiting['etaSeconds'] === T0, json_encode([$aPassWaiting['status'], hms($aPassWaiting['etaSeconds'])]));
$aAskedLive = [];
$MPassLive = matcher(live(1500, 0, 3, T0 + 270), T0 + 300);
$MPassLive->setPassageLoader(function (array $aIds) use (&$aAskedLive) {
    $aAskedLive = array_merge($aAskedLive, $aIds);
    return [];
});
$MPassLive->enrich([$aPassRows[1]]);
$Expect('los viajes que están en el directo no se buscan en el registro', $aAskedLive === [], json_encode($aAskedLive));
$MPassBroken = new RealtimeMatcher([], new ServiceJourney(buildFixture(40)), T0 + 600, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$MPassBroken->setPassageLoader(function (array $aIds) {
    throw new RuntimeException('almacén caído');
});
$Expect('si el registro falla, se sigue con el horario', @$MPassBroken->enrich([$aPassRows[0]])[0]['status'] === 'scheduled');

/* ------------------------------------------------------------------ */
$Section('De madrugada: buses de viajes de ayer que pasan de las 24:00');

// El mismo recorrido que J_LINE, de ayer a las 26:00 (02:00 de hoy). El bus va a mitad del primer tramo a las 02:04:50:
// en horas de su horario, 26:04:50, unos 200 s tarde.
const NIGHT = 26 * 3600;
$PdoNight = buildFixture(40);
$PdoNight->exec('UPDATE passing_times SET arrival_seconds = arrival_seconds + ' . (NIGHT - T0) . ', departure_seconds = departure_seconds + ' . (NIGHT - T0));
$PdoNight->exec('UPDATE service_journeys SET first_departure_seconds = ' . NIGHT);
$iNightNow = 2 * 3600 + 300;
$aNightBus = ['departureSeconds' => NIGHT, 'recordedSeconds' => $iNightNow - 10] + live(500, 0, 2, $iNightNow - 10);
$aDayBus = ['vehicleRef' => 'BUS2', 'departureSeconds' => 2 * 3600] + live(0, 0, 1, $iNightNow - 10, 'trp_A3414_809_x');
$aNightMap = ['3414|808' => [$aNightBus], '3414|809' => [$aDayBus]];
$Expect('a las 02:05, el bus del viaje de las 23:30 o de las 26:00 de ayer es de ayer; el de las 02:00 de hoy, de hoy',
    RealtimeMatcher::daysAgo(['departureSeconds' => 84600], $iNightNow) === 1 && RealtimeMatcher::daysAgo($aNightBus, $iNightNow) === 1
    && RealtimeMatcher::daysAgo($aDayBus, $iNightNow) === 0);
$Expect('a las 23:58, el de las 24:10 del horario de hoy es de hoy; de día, uno de hace una hora también',
    RealtimeMatcher::daysAgo(['departureSeconds' => 87000], 86280) === 0 && RealtimeMatcher::daysAgo(['departureSeconds' => 46800], 50400) === 0
    && RealtimeMatcher::daysAgo(['departureSeconds' => 0], 50400) === 0);
$aYesterdayMap = RealtimeMatcher::vehiclesOfDay($aNightMap, $iNightNow, 1);
$Expect('los de ayer van con sus horas en las de ayer (+24 h); los de hoy, aparte y tal cual',
    array_keys($aYesterdayMap) === ['3414|808'] && $aYesterdayMap['3414|808'][0]['locationSeconds'] === $iNightNow - 10 + 86400
    && $aYesterdayMap['3414|808'][0]['recordedSeconds'] === $iNightNow - 10 + 86400 && RealtimeMatcher::vehiclesOfDay($aNightMap, $iNightNow, 0) === ['3414|809' => [$aDayBus]],
    json_encode($aYesterdayMap));
$aDayMap = ['3414|808' => [live(500, 0, 2, T0 + 80)], '3414|809' => [['vehicleRef' => 'BUS2', 'lat' => null, 'locationSeconds' => null, 'recordedSeconds' => T0 + 60] + live(0, 0, 1, T0)]];
$Expect('de día, los de hoy son todos y sin tocar', RealtimeMatcher::vehiclesOfDay($aDayMap, T0 + 90, 0) === $aDayMap && RealtimeMatcher::vehiclesOfDay($aDayMap, T0 + 90, 1) === []);

// De 23:58 a 05:00 el feed de Bizkaibus repite los buses de antes de medianoche (capturas del 1 y del 7 de noviembre):
// leídos pasada la medianoche no traen hora de hoy y no cuentan para nadie, ni hoy ni ayer.
$sFrozenXml = '<Siri><ServiceDelivery><VehicleMonitoringDelivery><VehicleActivity><RecordedAtTime>2026-11-06T23:58:26+01:00</RecordedAtTime>'
    . '<MonitoredVehicleJourney><VehicleJourneyRef>trp_A3136_668_OP40VIN_84600_O40VI3136_313603_12</VehicleJourneyRef>'
    . '<LocationRecordedAtTime>2026-11-06T23:58:26+01:00</LocationRecordedAtTime><VehicleLocation><Longitude>-2.9</Longitude><Latitude>43.2</Latitude></VehicleLocation>'
    . '<MonitoredCall><StopPointRef>0418</StopPointRef><Order>12</Order></MonitoredCall></MonitoredVehicleJourney></VehicleActivity>'
    . '</VehicleMonitoringDelivery></ServiceDelivery></Siri>';
$aFrozen = SiriVehicleMonitoringClient::parse($sFrozenXml, '2026-11-07');
$Expect('el feed congelado de madrugada: el bus de las 23:58 no lleva hora de hoy y no es de nadie',
    \count($aFrozen['3136|668'] ?? []) === 1 && !RealtimeMatcher::hasTime($aFrozen['3136|668'][0])
    && RealtimeMatcher::vehiclesOfDay($aFrozen, 3600, 0) === [] && RealtimeMatcher::vehiclesOfDay($aFrozen, 3600, 1) === [],
    json_encode($aFrozen));
$Expect('leído antes de medianoche, sí: de hoy y con su hora', RealtimeMatcher::vehiclesOfDay(SiriVehicleMonitoringClient::parse($sFrozenXml, '2026-11-06'), 86340, 0)['3136|668'][0]['recordedSeconds'] === 86306);

// Leído a las 23:59:50 y servido a las 00:00:10 (caché de 25 s, o la última copia buena si la fuente falla), el feed
// lleva las horas de ayer: un dato de las 86.390 s va por delante de ahora (10 s). Aquí J_LINE sale a las 00:02.
$PdoMidnight = buildFixture(40);
$PdoMidnight->exec('UPDATE passing_times SET arrival_seconds = arrival_seconds - ' . (T0 - 120) . ', departure_seconds = departure_seconds - ' . (T0 - 120));
$PdoMidnight->exec('UPDATE service_journeys SET first_departure_seconds = 120');
$aMidnightRow = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => 120, 'service_journey_id' => 'J_LINE', 'arrival_seconds' => 840, 'stop_seq' => 5];
$aBeforeMidnight = ['departureSeconds' => 120, 'recordedSeconds' => 86390] + live(0, 0, 2, 86390);
$aMidnightOut = (new RealtimeMatcher(RealtimeMatcher::vehiclesOfDay(['3414|808' => [$aBeforeMidnight]], 10, 0), new ServiceJourney($PdoMidnight), 10, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes()))->enrich([$aMidnightRow])[0];
$Expect('pasada la medianoche, un dato GPS con hora de antes no da una llegada «en directo» 24 h después', $aMidnightOut['status'] === 'scheduled' && $aMidnightOut['etaSeconds'] === 840, json_encode([$aMidnightOut['status'], hms($aMidnightOut['etaSeconds'])]));
$aNoGpsBeforeMidnight = array_merge($aBeforeMidnight, ['lat' => null, 'lon' => null, 'locationSeconds' => null, 'order' => 3]);
$aMidnightRegistered = (new RealtimeMatcher(['3414|808' => [$aNoGpsBeforeMidnight]], new ServiceJourney($PdoMidnight), 10, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes()))->enrich([$aMidnightRow])[0];
$Expect('ni con la parada registrada (sin GPS)', $aMidnightRegistered['status'] === 'scheduled' && $aMidnightRegistered['etaSeconds'] === 840, json_encode([$aMidnightRegistered['status'], hms($aMidnightRegistered['etaSeconds'])]));
$aSkewed = live(1500, 0, 3, T0 + 300);
$Expect('un dato unos segundos por delante del reloj (30 s) sí vale', matcher($aSkewed, T0 + 270)->positionFor('J_LINE', $aSkewed) !== null);

$MNight = new RealtimeMatcher($aYesterdayMap, new ServiceJourney($PdoNight), $iNightNow + 86400, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$aNightRow = ['line_id' => '3414', 'trip_number' => '808', 'first_departure_seconds' => NIGHT, 'service_journey_id' => 'J_LINE', 'stop_seq' => 3, 'stop_id' => 'S2', 'arrival_seconds' => NIGHT + 360];
$aNightOut = $MNight->enrich([$aNightRow])[0];
$Expect('con el emparejador de ayer, el bus de las 26:00 va en directo con su retraso (unos 200 s), no con 24 h',
    $aNightOut['status'] === 'live' && abs($aNightOut['delaySeconds'] - 200) <= 30 && $aNightOut['etaSeconds'] > $iNightNow + 86400 && $aNightOut['etaSeconds'] < $iNightNow + 86400 + 600,
    json_encode($aNightOut));
$aSheetStops = (new ServiceJourney($PdoNight))->stopsWithCoordinates('J_LINE');
$Expect('y la ficha lo sitúa en el primer tramo', positionText($MNight->positionFor('J_LINE', $aYesterdayMap['3414|808'][0])) !== 'null'
    && $MNight->hasPassed('J_LINE', $aYesterdayMap['3414|808'][0], (int)$aSheetStops[0]['arrival_seconds'], 1) && !$MNight->hasPassed('J_LINE', $aYesterdayMap['3414|808'][0], (int)$aSheetStops[2]['arrival_seconds'], 3));
$MNightOld = new RealtimeMatcher($aNightMap, new ServiceJourney($PdoNight), $iNightNow, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
$aNightOld = $MNightOld->enrich([['arrival_seconds' => NIGHT + 360 - 86400] + $aNightRow])[0];
$Expect('(con el de hoy y el bus tal cual, como antes, no sale en directo)', $aNightOld['status'] !== 'live', json_encode($aNightOld));

/* ------------------------------------------------------------------ */
$Section('Registro: cada red con motor tiene el suyo entero, con sus datos');

// Lo que hace falta para que una red aprenda sola (captura, recalibrado, horas estimadas sin conexión y en el mapa):
// sus cinco clases, sus datos aprendidos en su carpeta y su nombre en el emparejador. Lo crea new-engine.php. Un motor
// de horas por viaje (sin vehicle-monitoring: Renfe) no las lleva y tiene sus propias pruebas (engine/renfe/tests).
foreach (Core\Networks::all() as $sSlug => $aNet) {
    if (empty($aNet['engine']) || !Core\Networks::hasLive($aNet, 'vehicle-monitoring')) {
        continue;
    }
    $sSpace = 'Engine\\' . ucfirst($aNet['engine']) . '\\';
    $aMissing = array_filter(['Live', 'PaceFactors', 'SegmentTimes', 'TripOffsets', 'RealtimeMatcher'], fn($sClass) => !class_exists($sSpace . $sClass));
    $Expect("$sSlug: las cinco clases de su motor", $aMissing === [], implode(', ', $aMissing));
    if ($aMissing !== []) {
        continue;
    }
    $sDataDir = realpath(__DIR__ . '/../engine/' . $aNet['engine']) . '/data';
    $aWrongData = array_filter(['PaceFactors', 'SegmentTimes', 'TripOffsets'], fn($sClass) => dirname(($sSpace . $sClass)::defaultPath()) !== $sDataDir);
    $Expect("$sSlug: lo aprendido, en su carpeta y no en la de otra red", $aWrongData === [], implode(', ', $aWrongData));
    $sMatcherNetwork = (new ReflectionClassConstant($sSpace . 'RealtimeMatcher', 'NETWORK'))->getValue();
    $Expect("$sSlug: el emparejador lleva su nombre", $sMatcherNetwork === $sSlug, $sMatcherNetwork);
}

/* ------------------------------------------------------------------ */
$Section('Renfe: la hora desde el último paso real de cada tren (motor de horas por viaje)');

// El cron apunta el paso de un tren por una estación (PassageLog::record, contra un almacén falso) y la app le da las
// horas del motor en las que le quedan; uno sin pasos, o sin almacén, sigue con el retraso que publica Renfe.
$aEngineTimes = [];
foreach (['renfe', 'bus', 'metro'] as $sSlug) {
    Config::set($sSlug);
    $aEngineTimes[$sSlug] = Core\Live::hasEngineTimes();
}
$Expect('Renfe tiene motor de horas por viaje; Bizkaibus y Metro no', $aEngineTimes === ['renfe' => true, 'bus' => false, 'metro' => false], json_encode($aEngineTimes));
Config::set('renfe');
$PdoTrain = new PDO('sqlite::memory:');
$PdoTrain->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$PdoTrain->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$PdoTrain->exec('CREATE TABLE stops (id TEXT PRIMARY KEY, name TEXT)');
$PdoTrain->exec('CREATE TABLE passing_times (service_journey_id TEXT, seq_order INTEGER, stop_id TEXT, arrival_seconds INTEGER, departure_seconds INTEGER)');
$PdoTrain->exec('CREATE TABLE trip_aliases (trip_id TEXT PRIMARY KEY, service_journey_id TEXT)');
$PdoTrain->exec("INSERT INTO stops VALUES ('A', 'Abando'), ('B', 'Ametzola'), ('C', 'Zabalburu')");
foreach (['J1', 'J2'] as $iIndex => $sJourney) {
    foreach (['A', 'B', 'C'] as $iSeq => $sStop) {
        $iArrival = T0 + $iIndex * 600 + $iSeq * 120;
        $PdoTrain->exec("INSERT INTO passing_times VALUES ('$sJourney', $iSeq, '$sStop', $iArrival, $iArrival)");
    }
}
$PdoTrain->exec("INSERT INTO trip_aliases VALUES ('6005L1C1', 'J1'), ('6005L2C1', 'J2')");
$TrainRow = fn(string $sJourney, int $iSeq, int $iArrival) => ['service_journey_id' => $sJourney, 'trip_number' => $sJourney, 'stop_seq' => $iSeq, 'arrival_seconds' => $iArrival, 'status' => 'scheduled', 'etaSeconds' => $iArrival, 'delaySeconds' => 0];
// Las 08:06:20 del horario: J1 pasó por Ametzola a las 08:05:20 (200 s tarde; Renfe dice 150) y va a Zabalburu; J2
// aún no ha salido.
$iTrainMidnight = time() - (T0 + 380);
$sTrainDate = (new DateTime('@' . ($iTrainMidnight + 12 * 3600)))->setTimezone(new DateTimeZone('Europe/Madrid'))->format('Y-m-d');
$iPassed = (new DateTime($sTrainDate . ' ' . gmdate('H:i:s', T0 + 320), new DateTimeZone('Europe/Madrid')))->getTimestamp();
$aTrainFeed = [
    ['tripId' => '6005L1C1', 'stops' => [['C', 0]], 'delay' => 150],
    ['tripId' => '6005L2C1', 'stops' => [['B', 0]], 'delay' => 60],
];
$aStationIds = ['A' => true, 'B' => true, 'C' => true];
// La fila de un viaje en una estación (su orden en el viaje y su hora) con lo que le da la app, y el emparejador.
$TrainAt = function (string $sJourney, string $sStopId, int $iSeq, int $iArrival) use ($aTrainFeed, $PdoTrain, $iTrainMidnight, $TrainRow) {
    $Matcher = new Services\TripDelayMatcher($aTrainFeed, new ServiceJourney($PdoTrain), $iTrainMidnight);
    return [$Matcher->enrich($sStopId, [$TrainRow($sJourney, $iSeq, $iArrival)])[0] ?? null, $Matcher];
};
[$aNoStore] = $TrainAt('J1', 'C', 2, T0 + 240);
$Expect('sin almacén, la hora es la del retraso de Renfe', ($aNoStore['etaSeconds'] ?? null) === T0 + 240 + 150, json_encode($aNoStore));

$sTrainStore = tempnam(sys_get_temp_dir(), 'fake-upstash');
$iTrainPort = 19000 + random_int(0, 999);
$sTrainNull = '/dev/null';
if (PHP_OS_FAMILY === 'Windows') {
    $sTrainNull = 'NUL';
}
$TrainServer = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . $iTrainPort, __DIR__ . '/fixtures/fake-upstash.php'],
    [1 => ['file', $sTrainNull, 'w'], 2 => ['file', $sTrainNull, 'w']],
    $aTrainPipes,
    null,
    array_filter(array_merge($_SERVER, $_ENV), 'is_string') + ['FAKE_UPSTASH_FILE' => $sTrainStore]
);
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', $iTrainPort) === false; $i++) {
    usleep(100000);
}
try {
    putenv('UPSTASH_REDIS_REST_URL=http://127.0.0.1:' . $iTrainPort . '/');
    putenv('UPSTASH_REDIS_REST_TOKEN=token-de-prueba');
    [$aNoPassage] = $TrainAt('J1', 'C', 2, T0 + 240);
    $Expect('con almacén y sin ningún paso, también', ($aNoPassage['etaSeconds'] ?? null) === T0 + 240 + 150, json_encode($aNoPassage));
    $sTrain = \Engine\Renfe\Predictor::train('6005L1C1');
    $aStopped = ['tripId' => '6005L1C1', 'stopId' => 'B', 'stopStatus' => 'at', 'timestamp' => $iPassed];
    $Expect('el cron apunta el tren parado en una estación de la red', \Engine\Renfe\PassageLog::record([$aStopped, ['stopId' => 'X'] + $aStopped, ['stopStatus' => 'towards'] + $aStopped], time(), $aStationIds) === 1);
    $Expect('y se queda con la primera vez que lo vio allí', \Engine\Renfe\PassageLog::record([['timestamp' => $iPassed + 40] + $aStopped], time(), $aStationIds) === 0
        && \Engine\Renfe\PassageLog::forTrains($sTrainDate, [$sTrain => ['B']]) === [$sTrain => ['B' => T0 + 320]]);
    [$aEngine, $TrainMatcher] = $TrainAt('J1', 'C', 2, T0 + 240);
    $Expect('con su paso por Ametzola, llega a Zabalburu 2 min después (los del horario), no con el retraso de Renfe', ($aEngine['etaSeconds'] ?? null) === T0 + 440 && $aEngine['status'] === 'live' && $aEngine['delaySeconds'] === 200, json_encode($aEngine));
    $Expect('la comprobación de que se enseña lo del operador no cuenta las horas del motor', $TrainMatcher->diagnostics()['compared'] === 0, json_encode($TrainMatcher->diagnostics()));
    [$aNotLeft] = $TrainAt('J2', 'B', 1, T0 + 720);
    $Expect('el que aún no ha salido sigue con el retraso de Renfe', ($aNotLeft['etaSeconds'] ?? null) === T0 + 720 + 60, json_encode($aNotLeft));
} finally {
    putenv('UPSTASH_REDIS_REST_URL');
    putenv('UPSTASH_REDIS_REST_TOKEN');
    proc_terminate($TrainServer);
    proc_close($TrainServer);
    @unlink($sTrainStore);
    Config::set(Core\Networks::defaultSlug());
}

/* ------------------------------------------------------------------ */
$Section('Vuelta anterior del bus (BlockChains)');

// Un bus del día (216101) hace la vuelta 15 de U a A (llega a A a T0) y la 16 de A a C (sale de A a T0, sin margen),
// como el A2161 en el Puente Bizkaia. Cada viaje del horario junta varios tipos de día: el id del operador de hoy va en
// trip_aliases. $sPreviousEnd: dónde acaba la vuelta 15 (A, o la parada de enfrente). $sPreviousLine: su línea.
function chainFixture(string $sPreviousEnd = 'A', string $sPreviousLine = '2161'): PDO
{
    $Pdo = new PDO('sqlite::memory:');
    $Pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $Pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $Pdo->exec('
        CREATE TABLE stops (id TEXT PRIMARY KEY, name TEXT NOT NULL, name_normalized TEXT NOT NULL, area TEXT NOT NULL DEFAULT \'\', area_normalized TEXT NOT NULL DEFAULT \'\', lat REAL NOT NULL, lon REAL NOT NULL, station_id TEXT, platform_label TEXT);
        CREATE TABLE service_journeys (id TEXT PRIMARY KEY, line_id TEXT NOT NULL, journey_pattern_id TEXT NOT NULL, trip_number TEXT, calendar_id TEXT NOT NULL, first_departure_seconds INTEGER, shape_id TEXT);
        CREATE TABLE passing_times (service_journey_id TEXT NOT NULL, seq_order INTEGER NOT NULL, stop_id TEXT NOT NULL, arrival_seconds INTEGER, departure_seconds INTEGER, dist_m REAL);
        CREATE TABLE shapes (id TEXT PRIMARY KEY, points TEXT NOT NULL);
        CREATE TABLE trip_aliases (trip_id TEXT PRIMARY KEY, service_journey_id TEXT NOT NULL);
    ');
    $InsStop = $Pdo->prepare('INSERT INTO stops (id, name, name_normalized, lat, lon) VALUES (?, ?, ?, ?, ?)');
    foreach (['A' => 0, 'B' => 1000, 'C' => 2000] as $sStop => $iNorth) {
        $InsStop->execute([$sStop, $sStop, strtolower($sStop), LAT0 + $iNorth * M_LAT, LON0]);
    }
    foreach (['U' => 2000, 'M' => 1000] as $sStop => $iNorth) {
        $InsStop->execute([$sStop, $sStop, strtolower($sStop), LAT0 + $iNorth * M_LAT, LON0 + lonOffset(30)]);
    }
    $InsStop->execute(['A2', 'A enfrente', 'a enfrente', LAT0, LON0 + lonOffset(30)]);
    $aNext = [];
    $aPrevious = [];
    for ($iMeters = 0; $iMeters <= 2000; $iMeters += 250) {
        $aNext[] = [LAT0 + $iMeters * M_LAT, LON0, (float)$iMeters];
        $aPrevious[] = [LAT0 + (2000 - $iMeters) * M_LAT, LON0 + lonOffset(30), (float)$iMeters];
    }
    $Pdo->prepare('INSERT INTO shapes VALUES (?, ?)')->execute(['SH_NEXT', json_encode($aNext)]);
    $Pdo->prepare('INSERT INTO shapes VALUES (?, ?)')->execute(['SH_PREV', json_encode($aPrevious)]);
    $InsSj = $Pdo->prepare('INSERT INTO service_journeys VALUES (?, ?, ?, ?, ?, ?, ?)');
    $InsSj->execute(['J_PREV', $sPreviousLine, 'PP', '845', 'C1', T0 - 1800, 'SH_PREV']);
    $InsSj->execute(['J_NEXT', '2161', 'PN', '844', 'C1', T0, 'SH_NEXT']);
    $InsPt = $Pdo->prepare('INSERT INTO passing_times VALUES (?, ?, ?, ?, ?, ?)');
    $InsPt->execute(['J_PREV', 1, 'U', T0 - 1800, T0 - 1800, 0.0]);
    $InsPt->execute(['J_PREV', 2, 'M', T0 - 900, T0 - 900, 1000.0]);
    $InsPt->execute(['J_PREV', 3, $sPreviousEnd, T0, T0, 2000.0]);
    $InsPt->execute(['J_NEXT', 1, 'A', T0, T0, 0.0]);
    $InsPt->execute(['J_NEXT', 2, 'B', T0 + 300, T0 + 300, 1000.0]);
    $InsPt->execute(['J_NEXT', 3, 'C', T0 + 600, T0 + 600, 2000.0]);
    // El de hoy (lunes a jueves) y el de los viernes, con otro bus del día: solo el de hoy está en el feed.
    $Pdo->exec("INSERT INTO trip_aliases VALUES
        ('trp_A{$sPreviousLine}_845_OP42LJPPV_27000_O42LJP2161_216101_15', 'J_PREV'),
        ('trp_A2161_844_OP42LJPPV_28800_O42LJP2161_216101_16', 'J_NEXT'),
        ('trp_A2161_844_OP42VPPV_28800_O42VPP2161_216109_4', 'J_NEXT')");
    return $Pdo;
}

// El bus de la vuelta 15 visto a $iNorthLeft metros de A (por su recorrido) a la hora $iAt, yendo hacia A.
function chainBus(float $dMetersToEnd, int $iAt, string $sLine = '2161', string $sRef = 'trp_A2161_845_OP42LJPPV_27000_O42LJP2161_216101_15'): array
{
    return [
        'tripRef' => $sRef,
        'lineId' => $sLine,
        'departureSeconds' => T0 - 1800,
        'delaySeconds' => 0,
        'vehicleRef' => 'BUS7',
        'currentStopId' => 'M',
        'order' => 3,
        'lat' => LAT0 + $dMetersToEnd * M_LAT,
        'lon' => LON0 + lonOffset(30),
        'locationSeconds' => $iAt,
    ];
}

$ChainsTrusted = new BlockChains(['lines' => ['2161' => ['pairs' => 40, 'same' => 39]]]);
$ChainRow = fn(string $sStop, int $iSeq, int $iArrival) => ['service_journey_id' => 'J_NEXT', 'line_id' => '2161', 'trip_number' => '844', 'first_departure_seconds' => T0, 'arrival_seconds' => $iArrival, 'stop_seq' => $iSeq, 'stop_id' => $sStop];
$ChainMatcher = function (array $aVmMap, BlockChains $Chains, PDO|null $Pdo = null, int $iNow = T0 - 120) {
    $M = new RealtimeMatcher($aVmMap, new ServiceJourney($Pdo ?? chainFixture()), $iNow, new PaceFactors(), DATE_WEEKDAY, new SegmentTimes());
    $M->setChains($Chains);
    return $M;
};

$Expect('la clave lleva tipo de día, bus del día y vuelta', RealtimeMatcher::blockKey('trp_A2161_844_OP42LJPPV_56100_O42LJP2161_216101_16') === 'OP42LJPPV|216101|16');
$Expect('y la de la vuelta anterior', RealtimeMatcher::blockKey('trp_A2161_844_OP42LJPPV_56100_O42LJP2161_216101_16', -1) === 'OP42LJPPV|216101|15');
$Expect('la primera vuelta del día no tiene anterior', RealtimeMatcher::blockKey('trp_A2161_844_OP42LJPPV_25200_O42LJP2161_216101_1', -1) === null);
$Expect('un id con otra forma no da clave: no se usa', RealtimeMatcher::blockKey('trp_A3414_808_OP9LSEPT_28800_x') === null && RealtimeMatcher::blockKey('808') === null);
$Expect('una línea con 39 de 40 pares cumple; con 10 pares, no', $ChainsTrusted->isTrusted('2161') && !(new BlockChains(['lines' => ['2161' => ['pairs' => 10, 'same' => 10]]]))->isTrusted('2161'));
$Expect('con el 85 % no cumple', !(new BlockChains(['lines' => ['2161' => ['pairs' => 40, 'same' => 34]]]))->isTrusted('2161'));
// Recalibrado: con pocos pares en la ventana nueva (la captura de cadenas acaba de empezar) se queda lo que se sabía;
// con pares bastantes manda lo nuevo, también para dejar de cumplir.
$aChainsBefore = ['2161' => ['pairs' => 252, 'same' => 251], '3247' => ['pairs' => 60, 'same' => 59], '651' => ['pairs' => 30, 'same' => 30]];
$aChainsNew = ['2161' => ['pairs' => 6, 'same' => 6], '3247' => ['pairs' => 40, 'same' => 20], '3338' => ['pairs' => 25, 'same' => 25]];
[$aChainsMerged, $iChainsCarried] = BlockChains::carryOver($aChainsNew, $aChainsBefore);
$ChainsMerged = new BlockChains(['lines' => $aChainsMerged]);
$Expect('recalibrado: una línea con 6 pares nuevos sigue con los 252 de antes y cumple', $aChainsMerged['2161']['pairs'] === 252 && $ChainsMerged->isTrusted('2161'));
$Expect('recalibrado: una línea sin pares nuevos se queda como estaba', $aChainsMerged['651'] === ['pairs' => 30, 'same' => 30]);
$Expect('recalibrado: con 40 pares nuevos y la mitad con otro bus deja de cumplir', $aChainsMerged['3247']['pairs'] === 40 && !$ChainsMerged->isTrusted('3247'));
$Expect('recalibrado: una línea nueva entra con lo medido', $ChainsMerged->isTrusted('3338') && $iChainsCarried === 2 && $ChainsMerged->trustedCount() === [3, 4]);
$Expect('recalibrado: sin fichero en uso es lo medido, tal cual', BlockChains::carryOver($aChainsNew, [])[0] === ['2161' => ['pairs' => 6, 'same' => 6], '3247' => ['pairs' => 40, 'same' => 20], '3338' => ['pairs' => 25, 'same' => 25]]);
$Expect('solo en laborables', $ChainsTrusted->appliesOn('laborable') && !$ChainsTrusted->appliesOn('fin_semana'));

// El caso de Amaia 22: a T0 - 2 min el bus de la vuelta 15 va por M (1000 m antes de A), por donde tenía que pasar a
// T0 - 15 min: 13 min tarde. Llegará a A a T0 + 13 min y saldrá 30 s después: el viaje sale 13,5 min tarde.
$aLate = chainBus(1000, T0 - 120);
$MLate = $ChainMatcher(['2161|845' => [$aLate]], $ChainsTrusted);
$aOutB = $MLate->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('viaje sin bus y el de su vuelta anterior viene tarde: estimado con el motivo', $aOutB['status'] === 'estimated' && ($aOutB['reason'] ?? null) === 'previous_trip', json_encode($aOutB));
$Expect('sale 13,5 min tarde: llega a B a T0 + 18,5 min', $aOutB['etaSeconds'] === T0 + 1110 && $aOutB['delaySeconds'] === 810, hms((int)$aOutB['etaSeconds']));
$Expect('dice qué bus es', ($aOutB['previousVehicleRef'] ?? null) === 'BUS7');
$aOutA = $MLate->enrich([$ChainRow('A', 1, T0)])[0];
$Expect('en la primera parada: la hora a la que sale', $aOutA['etaSeconds'] === T0 + 810 && ($aOutA['reason'] ?? null) === 'previous_trip', hms((int)$aOutA['etaSeconds']));
$MWeekend = new RealtimeMatcher(['2161|845' => [$aLate]], new ServiceJourney(chainFixture()), T0 - 120, new PaceFactors(), DATE_WEEKEND, new SegmentTimes());
$MWeekend->setChains($ChainsTrusted);
$Expect('en fin de semana, como siempre', !isset($MWeekend->enrich([$ChainRow('B', 2, T0 + 300)])[0]['reason']));

// Más de 45 min tarde (pasa por M, prevista a T0 - 15 min, a T0 + 40 min): el motor no se cree ese retraso (el GPS
// lleva el número de otro viaje), así que el viaje siguiente no lo hereda.
$aTooLate = chainBus(1000, T0 + 2400);
$aOutTooLate = $ChainMatcher(['2161|845' => [$aTooLate]], $ChainsTrusted, null, T0 + 2420)->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('el bus anterior viene más de 45 min tarde: no se hereda ese retraso, como siempre', !isset($aOutTooLate['reason']) && $aOutTooLate['delaySeconds'] === 0, json_encode($aOutTooLate));
$aOutEdge = $ChainMatcher(['2161|845' => [chainBus(1000, T0 - 900 + 2685)]], $ChainsTrusted, null, T0 + 1800)->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('ni si es el retraso que pasaría a este viaje el que pasa de 45 min (44:45 del anterior + 30 s en cabecera)', !isset($aOutEdge['reason']), json_encode($aOutEdge));
$aOnTime = chainBus(1000, T0 - 900);
$aOutOnTime = $ChainMatcher(['2161|845' => [$aOnTime]], $ChainsTrusted, null, T0 - 890)->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('el bus anterior viene a su hora: como siempre', !isset($aOutOnTime['reason']) && $aOutOnTime['etaSeconds'] === T0 + 300, json_encode($aOutOnTime));
$aSlightly = chainBus(1000, T0 - 900 + 90);
$aOutSlightly = $ChainMatcher(['2161|845' => [$aSlightly]], $ChainsTrusted, null, T0 - 800)->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('llega a la cabecera 1,5 min tarde (menos de 2): como siempre', !isset($aOutSlightly['reason']), json_encode($aOutSlightly));

$aOutUntrusted = $ChainMatcher(['2161|845' => [$aLate]], new BlockChains(['lines' => ['2161' => ['pairs' => 40, 'same' => 30]]]))->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('línea que no cumple el plan: como siempre', !isset($aOutUntrusted['reason']) && $aOutUntrusted['status'] === 'scheduled', json_encode($aOutUntrusted));
$aOutNoFile = $ChainMatcher(['2161|845' => [$aLate]], new BlockChains())->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('sin fichero de cadenas: como siempre', !isset($aOutNoFile['reason']));

$aOutOtherStop = $ChainMatcher(['2161|845' => [$aLate]], $ChainsTrusted, chainFixture('A2'))->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('la vuelta anterior acaba en la parada de enfrente: como siempre', !isset($aOutOtherStop['reason']), json_encode($aOutOtherStop));

// Otro bus (un refuerzo) ya hace el viaje 16: manda el directo.
$aOwn = ['tripRef' => 'trp_A2161_844_OP42LJPPV_28800_O42LJP2161_216101_16', 'lineId' => '2161', 'departureSeconds' => T0, 'delaySeconds' => 0, 'vehicleRef' => 'BUS9', 'currentStopId' => 'A', 'order' => 2, 'lat' => LAT0, 'lon' => LON0, 'locationSeconds' => T0 - 120];
$aOutOwn = $ChainMatcher(['2161|845' => [$aLate], '2161|844' => [$aOwn]], $ChainsTrusted)->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('con otro bus ya en el viaje (refuerzo o cambio de bus): manda su directo', !isset($aOutOwn['reason']) && $aOutOwn['status'] === 'live' && $aOutOwn['vehicleRef'] === 'BUS9', json_encode($aOutOwn));

// El bus anterior del feed es de otro tipo de día con el mismo bus y vuelta: no es la vuelta anterior de hoy.
$aOtherDay = chainBus(1000, T0 - 120, '2161', 'trp_A2161_845_OP42VPPV_27000_O42VPP2161_216101_15');
$aOutOtherDay = $ChainMatcher(['2161|845' => [$aOtherDay]], $ChainsTrusted)->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('un viaje de otro tipo de día con el mismo número de bus y vuelta no cuenta', !isset($aOutOtherDay['reason']));

// EHU: la vuelta anterior es de otra línea que acaba en la parada del campus donde empieza esta (mismo bus del día).
$aEhu = chainBus(1000, T0 - 120, '3247', 'trp_A3247_845_OP42LJPPV_27000_O42LJP2161_216101_15');
$aOutEhu = $ChainMatcher(['3247|845' => [$aEhu]], $ChainsTrusted, chainFixture('A', '3247'))->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('EHU: la vuelta anterior de otra línea que acaba en la misma parada también vale', ($aOutEhu['reason'] ?? null) === 'previous_trip' && $aOutEhu['delaySeconds'] === 810, json_encode($aOutEhu));
$aOutEhuOpposite = $ChainMatcher(['3247|845' => [$aEhu]], $ChainsTrusted, chainFixture('A2', '3247'))->enrich([$ChainRow('B', 2, T0 + 300)])[0];
$Expect('EHU: si acaba en otra parada del campus, como siempre', !isset($aOutEhuOpposite['reason']));

/* ------------------------------------------------------------------ */
$Section('Herramienta de calibrado (realtime-backtest.php): muestras de tramo y corrección por viaje');

require __DIR__ . '/../engine/bizkaibus/tools/realtime-backtest.php';
selectToolNetwork(['--red=bus']);
// Como en Bizkaibus, cada parada sale 2 s después de llegar, y las posiciones de un tramo van de la salida de su parada
// a la llegada a la siguiente: el bus sale de S0 a T0 + 30 (sigue allí con la hora de salida) y pasa por S1 y S2.
$aToolStops = [];
foreach ([0, 180, 360] as $iIndex => $iOffset) {
    $aToolStops[] = ['seq_order' => $iIndex + 1, 'stop_id' => 'S' . $iIndex, 'arrival_seconds' => T0 + $iOffset, 'departure_seconds' => T0 + $iOffset + 2];
}
$aToolTrack = [['t' => T0 + 30, 'sched' => T0 + 2], ['t' => T0 + 120, 'sched' => T0 + 92], ['t' => T0 + 250, 'sched' => T0 + 250], ['t' => T0 + 380, 'sched' => T0 + 340], ['t' => T0 + 400, 'sched' => T0 + 360]];
$aToolInfo = ['journey' => 'J_LINE', 'line' => '3414', 'date' => DATE_WEEKDAY, 'serviceDate' => DATE_WEEKDAY];
$aToolSamples = trackSegmentSamples('BUS1|J_LINE', $aToolTrack, $aToolInfo, $aToolStops);
$Expect('el primer tramo también da muestra: el paso por la cabecera es su salida (T0 + 30), como en las posiciones', array_column($aToolSamples, 'from') === ['S0', 'S1'] && $aToolSamples[0]['at'] === T0 + 30, json_encode(array_column($aToolSamples, 'from')));
$Expect('la muestra de un laborable no lleva día de servicio aparte', !isset($aToolSamples[0]['serviceDate']));
// Un festivo pasado (el lunes 12-10): la base de hoy no lo sabe; la muestra lleva el día con el que calculó la capa 3.
$aHolidaySamples = trackSegmentSamples('BUS1|J_LINE', $aToolTrack, ['date' => '2026-10-12', 'serviceDate' => '2026-10-18'] + $aToolInfo, $aToolStops);
$Expect('la muestra de un festivo lleva el domingo de esa semana, el día con el que calculó la capa 3', $aHolidaySamples !== [] && array_unique(array_column($aHolidaySamples, 'serviceDate')) === ['2026-10-18'], json_encode($aHolidaySamples[0] ?? null));
$aHolidayResiduals = tripResiduals(tripPassages($aHolidaySamples), buildFixture(40), ['2026-10-12' => '2026-10-18']);
$Expect('calibrate-trips aprende ese festivo como fin de semana aunque la base de hoy no lo tenga', $aHolidayResiduals !== [] && array_unique(array_column($aHolidayResiduals, 'serviceDate')) === ['2026-10-18'], json_encode(array_column($aHolidayResiduals, 'serviceDate')));

/* ------------------------------------------------------------------ */
$Section('Puerta del planificador: los viajes de dos paquetes en los mismos días');
require_once __DIR__ . '/../engine/planner/tools/pack-format.php';
require_once __DIR__ . '/planner-days.php';
// Un paquete mínimo (una parada, una línea y una ruta) que empieza el día $iBaseDay y cubre 40: $aTrips dice el
// calendario de cada viaje y $aCalendars, los días (contados desde el base) en que circula cada calendario.
$MakePack = function (int $iBaseDay, array $aTrips, array $aCalendars): string {
    $iDays = 40;
    $iTrips = count($aTrips);
    $aHeader = array_fill(0, PACK_HEADER_WORDS, 1);
    $aHeader[PACK_BASE_DAY] = $iBaseDay;
    $aHeader[PACK_DAY_COUNT] = $iDays;
    $aHeader[PACK_HEADER_TRIPS] = $iTrips;
    $aHeader[PACK_CALENDARS] = count($aCalendars);
    $aBits = [];
    foreach ($aCalendars as $aActive) {
        $aWords = [0, 0];
        foreach ($aActive as $iDay) {
            $aWords[intdiv($iDay, DAYS_PER_WORD)] |= 1 << ($iDay % DAYS_PER_WORD);
        }
        array_push($aBits, ...$aWords);
    }
    $iBeforeTrips = PACK_STOP_TABLES + PACK_LINE_TABLES + PACK_ROUTE_TABLES + PACK_ROUTE_OFFSET_TABLES * PACK_OFFSET_END + 1;
    $iAfterTrips = 1 + PACK_OFFSET_END + 1 + 1 + PACK_OFFSET_END + 2;
    $aWords = array_merge($aHeader, array_fill(0, $iBeforeTrips, 7), array_fill(0, PACK_TRIP_CALENDARS * $iTrips, 7), $aTrips,
        array_fill(0, $iTrips, 7), array_fill(0, $iAfterTrips, 7), $aBits, [0]);
    $sPath = tempnam(sys_get_temp_dir(), 'paquete');
    file_put_contents($sPath, pack('V*', ...$aWords));
    return $sPath;
};
$sYesterdayPack = $MakePack(100, [0, 0, 0, 1], [range(0, 39), [0, 35]]);
$aPerDay = tripsPerDay($sYesterdayPack);
$Expect('viajes por día: los de cada calendario, también pasados los 32 primeros días', count($aPerDay) === 40 && $aPerDay[100] === 4 && $aPerDay[101] === 3 && $aPerDay[135] === 4,
    json_encode($aPerDay));
$sGrouped = $MakePack(101, [0, 0, 0, 0], [range(0, 39)]);
$Expect('los mismos o más viajes cada día no son un recorte', sameDays($sGrouped, $sYesterdayPack) !== '');
$sCut = $MakePack(101, [0], [range(0, 39)]);
$Expect('un tercio de los viajes en los mismos días sí lo es', sameDays($sCut, $sYesterdayPack) === '');
$sEnded = $MakePack(100, [0, 0], [[0]]);
$sNothing = $MakePack(101, [], [range(0, 39)]);
$Expect('sin viajes hoy y tampoco ayer para esos días: no los ha perdido', sameDays($sNothing, $sEnded) !== '');
$Expect('sin viajes hoy y ayer sí: recorte', sameDays($sNothing, $sYesterdayPack) === '');
$Expect('sin el paquete de ayer no se sabe: recorte', sameDays($sNothing, '/no/existe') === '');
array_map('unlink', [$sYesterdayPack, $sGrouped, $sCut, $sEnded, $sNothing]);

$Finish('algoritmo');
