<?php
// TEMPORAL (no se fusiona): construye la base de Villavesas desde el NAP y la cuenta como las de la release «bases».
declare(strict_types=1);
$sOut = sys_get_temp_dir() . '/villavesas.sqlite';
passthru('php ' . escapeshellarg(__DIR__ . '/build-database.php') . ' --network=villavesas --skip-geocode --output=' . escapeshellarg($sOut) . ' 2>&1 | tail -5', $iCode);
echo "CONSTRUIDA salida=$iCode\n";
$Db = new PDO('sqlite:' . $sOut);
$iLines = (int)$Db->query('SELECT COUNT(DISTINCT line_id) FROM service_journeys')->fetchColumn();
$iStops = (int)$Db->query('SELECT COUNT(DISTINCT stop_id) FROM journey_pattern_stops WHERE journey_pattern_id IN (SELECT DISTINCT journey_pattern_id FROM service_journeys)')->fetchColumn();
echo "VILLAVESAS lineas=$iLines paradas=$iStops\n";
