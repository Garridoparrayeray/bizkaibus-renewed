<?php

// Datos del mapa de la red (map/): un JSON por red con sus líneas (color, recorridos y paradas en orden) y un índice.
// Sale de las bases ya construidas: se rehace con ellas en cada reconstrucción diaria, sin tocarlo a mano.
//
// Uso: php scripts/build-network-map.php [--out=map-data]

require_once __DIR__ . '/../api/autoload.php';

use Core\Networks;

const SIMPLIFY_METERS = 2.0;
const MAX_PATTERNS_PER_LINE = 6;

// Por encima de esta luminancia un trazo se pierde sobre el mapa (el verde claro de Bizkaibus es 0,52).
const MAX_LINE_LUMINANCE = 0.5;

$sOut = __DIR__ . '/../map-data';
foreach ($argv as $sArg) {
    if (str_starts_with($sArg, '--out=')) {
        $sOut = substr($sArg, 6);
    }
}
if (!is_dir($sOut)) {
    mkdir($sOut, 0775, true);
}

$aIndex = [];
foreach (Networks::all() as $sSlug => $aNetwork) {
    if (!is_file($aNetwork['db_path'])) {
        fwrite(STDERR, "  $sSlug: sin base de datos, se omite\n");
        continue;
    }
    $aData = buildNetwork($sSlug, $aNetwork);
    $sJson = json_encode($aData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    file_put_contents("$sOut/$sSlug.json", $sJson);
    $aIndex[] = [
        'slug' => $sSlug,
        'name' => networkLabel($aNetwork, 'es'),
        'nameEu' => networkLabel($aNetwork, 'eu'),
        'kind' => $aNetwork['kind'] ?? null,
        'color' => $aNetwork['brand']['theme_color'] ?? '#555555',
        'lines' => array_map(fn($aLine) => [$aLine['id'], $aLine['code'], $aLine['name'], $aLine['color']], $aData['lines']),
        'bytes' => \strlen($sJson),
    ] + mapPack($aNetwork);
    printf("  %s: %d líneas, %d paradas, %.0f KB\n", $sSlug, \count($aData['lines']), \count($aData['stops']), \strlen($sJson) / 1024);
}
file_put_contents("$sOut/index.json", json_encode(['generated' => date('c'), 'networks' => $aIndex], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

// Una red local (local.pack en su ficha) va en la pestaña «Locales» del mapa, debajo de su comarca: ['pack' => id,
// nombres y marcas por idioma, color y su orden en la lista de comarcas]. Las demás, nada.
function mapPack(array $aNetwork): array
{
    $sPack = $aNetwork['local']['pack'] ?? null;
    if ($sPack === null) {
        return [];
    }
    $aPacks = Networks::localConfig()['packs'];
    if (!isset($aPacks[$sPack])) {
        return [];
    }
    $aPack = $aPacks[$sPack];
    return ['pack' => ['id' => $sPack, 'name' => $aPack['names'], 'mark' => $aPack['marks'], 'color' => $aPack['color'],
        'order' => array_search($sPack, array_keys($aPacks), true)]];
}

// Nombre de la red en el mapa: el de su ficha (map.label) o el de la app sin el «+» («Euskotren+» → «Euskotren»).
function networkLabel(array $aNetwork, string $sLang): string
{
    if (isset($aNetwork['map']['label'])) {
        return $aNetwork['map']['label'];
    }
    $sName = $aNetwork['texts'][$sLang]['name'] ?? $aNetwork['texts']['es']['name'] ?? $aNetwork['slug'];
    return rtrim($sName, '+ ');
}

function buildNetwork(string $sSlug, array $aNetwork): array
{
    $Segments = learnedSegments($aNetwork);
    $Source = MapSource::open($aNetwork['db_path'], $Segments);
    $sThemeColor = $aNetwork['brand']['theme_color'] ?? '#555555';
    $aStopsUsed = [];
    if (isset($aNetwork['map']['splits'])) {
        $aLines = splitLines($aNetwork, $sThemeColor, $Source, $aStopsUsed);
    } else {
        $aLines = operatorLines($aNetwork, $sThemeColor, $Source, $aStopsUsed);
    }
    $aLines = namedByEnds(mergeDirections($aLines), $Source->aStops);
    $aStops = usedStops($aStopsUsed, $Source->aStops);
    $aListed = \Core\Networks::listedStops($aNetwork);
    $aUnlisted = [];
    if ($aListed !== null) {
        $aUnlisted = array_values(array_map('strval', array_diff(array_keys($aStops), array_keys($aListed))));
    }
    // Los nombres como los da la API (Core\DisplayName): líneas, destinos y paradas.
    $aLines = \Core\DisplayName::inData($aLines, $aNetwork);
    foreach ($aStops as $sStopId => $aStop) {
        $aStops[$sStopId][0] = \Core\DisplayName::of($aStop[0], $aNetwork);
    }
    return ['network' => $sSlug, 'hasLearnedMins' => $Segments !== null, 'lines' => $aLines, 'stops' => $aStops, 'unlisted' => $aUnlisted];
}

// Lo que tarda de verdad cada tramo, aprendido por el motor, si la red lo usa y está a mano (engine/).
function learnedSegments(array $aNetwork): object|null
{
    $sEngine = $aNetwork['engine'] ?? null;
    if ($sEngine === null) {
        return null;
    }
    $sClass = 'Engine\\' . ucfirst($sEngine) . '\\SegmentTimes';
    if (!class_exists($sClass)) {
        return null;
    }
    $Segments = $sClass::fromFile();
    if ($Segments->isEmpty()) {
        return null;
    }
    return $Segments;
}

// Las columnas de color y los trazados solo los tienen algunas redes.
final class MapSource
{
    public function __construct(
        public readonly PDO $Pdo,
        public readonly array $aLines,
        public readonly array $aPatternsByLine,
        public readonly array $aPatternStops,
        public readonly array $aPatternTrips,
        public readonly array $aPatternShape,
        public readonly array $aStops,
        public readonly PDOStatement|null $ShapeStatement,
        public readonly object|null $Segments,
    ) {
    }

    public static function open(string $sPath, object|null $Segments): self
    {
        $Pdo = new PDO('sqlite:' . $sPath);
        $Pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $Pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $aLineColumns = array_column($Pdo->query('PRAGMA table_info(lines)')->fetchAll(), 'name');
        $sColor = 'NULL AS color';
        if (\in_array('color', $aLineColumns, true)) {
            $sColor = 'color';
        }
        $sTextColor = 'NULL AS text_color';
        if (\in_array('text_color', $aLineColumns, true)) {
            $sTextColor = 'text_color';
        }
        $aLines = $Pdo->query("SELECT id, code, name, $sColor, $sTextColor FROM lines ORDER BY code")->fetchAll();

        // El recorrido más usado de cada línea va primero y da el esquema.
        $aPatternTrips = [];
        foreach ($Pdo->query('SELECT journey_pattern_id, COUNT(*) AS n FROM service_journeys GROUP BY journey_pattern_id') as $aRow) {
            $aPatternTrips[$aRow['journey_pattern_id']] = (int)$aRow['n'];
        }
        $bHasShapes = (bool)$Pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'shapes'")->fetchColumn();
        $aJourneyColumns = array_column($Pdo->query('PRAGMA table_info(service_journeys)')->fetchAll(), 'name');
        $aPatternShape = [];
        if ($bHasShapes && \in_array('shape_id', $aJourneyColumns, true)) {
            $sSql = 'SELECT journey_pattern_id, shape_id, COUNT(*) AS n FROM service_journeys WHERE shape_id IS NOT NULL GROUP BY journey_pattern_id, shape_id ORDER BY n DESC';
            foreach ($Pdo->query($sSql) as $aRow) {
                $aPatternShape[$aRow['journey_pattern_id']] ??= $aRow['shape_id'];
            }
        }
        $aPatternsByLine = [];
        foreach ($Pdo->query('SELECT id, line_id, headsign FROM journey_patterns') as $aRow) {
            $aPatternsByLine[$aRow['line_id']][] = $aRow;
        }
        $aPatternStops = [];
        foreach ($Pdo->query('SELECT journey_pattern_id, stop_id FROM journey_pattern_stops ORDER BY journey_pattern_id, seq_order') as $aRow) {
            $aPatternStops[$aRow['journey_pattern_id']][] = (string)$aRow['stop_id'];
        }
        $aStops = [];
        foreach ($Pdo->query('SELECT id, name, lat, lon FROM stops') as $aRow) {
            $aStops[(string)$aRow['id']] = $aRow;
        }
        $ShapeStatement = null;
        if ($bHasShapes) {
            $ShapeStatement = $Pdo->prepare('SELECT points FROM shapes WHERE id = ?');
        }
        return new self($Pdo, $aLines, $aPatternsByLine, $aPatternStops, $aPatternTrips, $aPatternShape, $aStops, $ShapeStatement, $Segments);
    }

    public function trips(string|int $PatternId): int
    {
        return $this->aPatternTrips[$PatternId] ?? 0;
    }

    public function pattern(array $aPattern, array $aStops): array
    {
        $aMinutes = patternMinutes($this->Pdo, $aPattern['id'], \count($aStops));
        $aPatternData = [
            'headsign' => $aPattern['headsign'],
            'stops' => $aStops,
            'path' => patternPath($aPattern['id'], $aStops, $this->aStops, $this->aPatternShape, $this->ShapeStatement),
            'mins' => $aMinutes,
        ];
        if ($this->Segments !== null && $aMinutes !== null) {
            $aPatternData['minsLearned'] = learnedMinutes($this->Segments, $aStops);
        }
        return $aPatternData;
    }
}

// Redes que publican varias líneas como una sola (map.splits de su ficha): cada línea del mapa es el recorrido más
// usado entre sus dos extremos, con su trazado, y enlaza a la línea de la app (map.splits.*.line).
function splitLines(array $aNetwork, string $sThemeColor, MapSource $Source, array &$aStopsUsed): array
{
    $sSlug = $aNetwork['slug'];
    $aLines = [];
    foreach ($aNetwork['map']['splits'] as $aSplit) {
        $aBest = busiestPatternBetween($Source, $aSplit['ends']);
        if ($aBest === null) {
            fwrite(STDERR, "  $sSlug: no hay recorrido {$aSplit['ends'][0]} - {$aSplit['ends'][1]} para {$aSplit['code']}\n");
            continue;
        }
        $aStops = $Source->aPatternStops[$aBest['id']];
        foreach ($aStops as $sId) {
            $aStopsUsed[$sId] = true;
        }
        $aLines[] = [
            'id' => $aSplit['code'],
            'code' => $aSplit['code'],
            'name' => $aSplit['name'],
            'appLine' => $aSplit['line'],
            'color' => $aNetwork['map']['colors'][$aSplit['code']] ?? $sThemeColor,
            'textColor' => null,
            'patterns' => [$Source->pattern($aBest, $aStops)],
        ];
    }
    return $aLines;
}

function busiestPatternBetween(MapSource $Source, array $aEnds): array|null
{
    sort($aEnds);
    $aBest = null;
    foreach ($Source->aPatternsByLine as $aPatterns) {
        foreach ($aPatterns as $aPattern) {
            $aStops = $Source->aPatternStops[$aPattern['id']] ?? [];
            if (\count($aStops) < 2 || !isset($Source->aStops[$aStops[0]], $Source->aStops[end($aStops)])) {
                continue;
            }
            $aPatternEnds = [$Source->aStops[$aStops[0]]['name'], $Source->aStops[end($aStops)]['name']];
            sort($aPatternEnds);
            if ($aPatternEnds !== $aEnds) {
                continue;
            }
            if ($aBest === null || $Source->trips($aPattern['id']) > $Source->trips($aBest['id'])) {
                $aBest = $aPattern;
            }
        }
    }
    return $aBest;
}

function operatorLines(array $aNetwork, string $sThemeColor, MapSource $Source, array &$aStopsUsed): array
{
    $sSlug = $aNetwork['slug'];
    $aLines = [];
    foreach ($Source->aLines as $aLine) {
        $aPatterns = coveringPatterns($Source, $Source->aPatternsByLine[$aLine['id']] ?? [], $aStopsUsed);
        if (empty($aPatterns)) {
            continue;
        }
        [$sColor, $sTextColor] = lineColors($aNetwork, $aLine, $sThemeColor);
        $aLines[] = [
            'id' => (string)$aLine['id'],
            'code' => $aLine['code'],
            'name' => $aLine['name'],
            'color' => $sColor,
            'textColor' => $sTextColor,
            'patterns' => $aPatterns,
        ];
    }
    return $aLines;
}

// Se quedan los recorridos que añaden paradas nuevas, hasta MAX_PATTERNS_PER_LINE.
function coveringPatterns(MapSource $Source, array $aPatterns, array &$aStopsUsed): array
{
    usort($aPatterns, fn($aA, $aB) => $Source->trips($aB['id']) <=> $Source->trips($aA['id']));
    $aCovered = [];
    $aChosen = [];
    foreach ($aPatterns as $aPattern) {
        $aStops = array_values(array_filter($Source->aPatternStops[$aPattern['id']] ?? [], fn($sId) => isset($Source->aStops[$sId])));
        if (\count($aStops) < 2) {
            continue;
        }
        if (!empty($aChosen) && \count(array_diff($aStops, array_keys($aCovered))) === 0) {
            continue;
        }
        foreach ($aStops as $sId) {
            $aCovered[$sId] = true;
            $aStopsUsed[$sId] = true;
        }
        $aChosen[] = $Source->pattern($aPattern, $aStops);
        if (\count($aChosen) >= MAX_PATTERNS_PER_LINE) {
            break;
        }
    }
    return $aChosen;
}

// Los colores del plano del operador (map.colors de su ficha) mandan sobre los del GTFS: algunos operadores publican
// el mismo color para todas sus líneas (Euskotren). Sin color propio, el del GTFS y, si no hay, el de la red.
function lineColors(array $aNetwork, array $aLine, string $sThemeColor): array
{
    $sColor = $aNetwork['map']['colors'][$aLine['code']] ?? null;
    if ($sColor !== null) {
        return [$sColor, null];
    }
    return mapLineColors($aLine['color'] ?? null, $aLine['text_color'] ?? null, $sThemeColor);
}

function namedByEnds(array $aLines, array $aStops): array
{
    foreach ($aLines as &$aLine) {
        if (isset($aLine['ends'])) {
            $aLine['name'] = lineNameForEnds($aLine['names'], $aStops[$aLine['ends'][0]]['name'], $aStops[$aLine['ends'][1]]['name']);
            unset($aLine['ends']);
        }
        unset($aLine['names']);
    }
    unset($aLine);
    return $aLines;
}

// Coordenadas con 5 decimales (un metro).
function usedStops(array $aStopsUsed, array $aStops): array
{
    $aUsed = [];
    foreach (array_keys($aStopsUsed) as $sId) {
        $aStop = $aStops[$sId];
        $aUsed[$sId] = [$aStop['name'], round((float)$aStop['lat'], 5), round((float)$aStop['lon'], 5)];
    }
    return $aUsed;
}

// Color del trazo de una línea con los colores del GTFS. Un color muy claro (el blanco de Lurraldebus, el verde claro
// de Bizkaibus) no se ve sobre el mapa: entonces va el color del texto de la línea si es oscuro, y si no el de la red.
function mapLineColors(string|null $sColor, string|null $sTextColor, string $sNetworkColor): array
{
    if ($sColor === null) {
        return [$sNetworkColor, null];
    }
    if (luminance($sColor) <= MAX_LINE_LUMINANCE) {
        return [$sColor, $sTextColor];
    }
    if ($sTextColor !== null && luminance($sTextColor) <= MAX_LINE_LUMINANCE) {
        return [$sTextColor, null];
    }
    return [$sNetworkColor, null];
}

// Luminancia relativa (WCAG) de un color #RRGGBB: 0 el negro, 1 el blanco.
function luminance(string $sHex): float
{
    $dTotal = 0.0;
    foreach ([0.2126, 0.7152, 0.0722] as $iIndex => $dWeight) {
        $dChannel = hexdec(substr($sHex, 1 + $iIndex * 2, 2)) / 255;
        if ($dChannel <= 0.03928) {
            $dChannel = $dChannel / 12.92;
        } else {
            $dChannel = (($dChannel + 0.055) / 1.055) ** 2.4;
        }
        $dTotal += $dWeight * $dChannel;
    }
    return $dTotal;
}

function mergeDirections(array $aLines): array
{
    $aGroups = [];
    foreach ($aLines as $aLine) {
        $sKey = $aLine['code'] . '|' . $aLine['color'] . '|' . substr($aLine['id'], 0, 3);
        if (!isset($aGroups[$sKey])) {
            $aGroups[$sKey] = $aLine;
            $aGroups[$sKey]['names'] = [$aLine['name']];
            continue;
        }
        $aGroups[$sKey]['names'][] = $aLine['name'];
        $aCovered = [];
        foreach ($aGroups[$sKey]['patterns'] as $aPattern) {
            foreach ($aPattern['stops'] as $sId) {
                $aCovered[$sId] = true;
            }
        }
        foreach ($aLine['patterns'] as $aPattern) {
            if (\count(array_diff($aPattern['stops'], array_keys($aCovered))) > 0 && \count($aGroups[$sKey]['patterns']) < MAX_PATTERNS_PER_LINE) {
                $aGroups[$sKey]['patterns'][] = $aPattern;
                foreach ($aPattern['stops'] as $sId) {
                    $aCovered[$sId] = true;
                }
            }
        }
        $aGroups[$sKey]['merged'] = true;
    }
    // Una línea unida se llama por los extremos de su recorrido más largo («Irun - Brinkola»).
    foreach ($aGroups as &$aGroup) {
        if (!empty($aGroup['merged'])) {
            $aLongest = $aGroup['patterns'][0];
            foreach ($aGroup['patterns'] as $aPattern) {
                if (\count($aPattern['stops']) > \count($aLongest['stops'])) {
                    $aLongest = $aPattern;
                }
            }
            $aGroup['ends'] = [$aLongest['stops'][0], end($aLongest['stops'])];
        }
        unset($aGroup['merged']);
    }
    unset($aGroup);
    return array_values($aGroups);
}

// Entre los nombres que publica el operador para cada sentido, el que nombra los dos extremos del recorrido más largo
// («Irun -Brincola» para Irun - Brinkola); si ninguno encaja, los nombres de las dos paradas.
function lineNameForEnds(array $aNames, string $sFirst, string $sLast): string
{
    $sBest = null;
    $dBestScore = 0.0;
    foreach ($aNames as $sName) {
        $aSides = array_map('trim', explode('-', $sName, 2));
        if (\count($aSides) < 2 || $aSides[0] === '' || $aSides[1] === '') {
            continue;
        }
        $dScore = max(sideScore($aSides[0], $sFirst) + sideScore($aSides[1], $sLast), sideScore($aSides[0], $sLast) + sideScore($aSides[1], $sFirst));
        if ($dScore > $dBestScore) {
            $dBestScore = $dScore;
            $sBest = $aSides[0] . ' - ' . $aSides[1];
        }
    }
    if ($sBest !== null && $dBestScore >= 1.2) {
        return $sBest;
    }
    return $sFirst . ' - ' . $sLast;
}

function sideScore(string $sSide, string $sStop): float
{
    similar_text(mb_strtolower($sSide), mb_strtolower($sStop), $dPercent);
    $dScore = $dPercent / 100;
    if (str_contains(mb_strtolower($sStop), mb_strtolower($sSide))) {
        $dScore = 1.0;
    }
    return $dScore;
}

// Minutos entre cada parada y la siguiente según el horario: la mediana de hasta 40 viajes del recorrido. Null si los
// pasos no cuadran con las paradas del recorrido.
function patternMinutes(PDO $Pdo, string $sPatternId, int $iStops): array|null
{
    $Stmt = $Pdo->prepare('
        SELECT pt.service_journey_id, pt.arrival_seconds, pt.departure_seconds
        FROM passing_times pt
        WHERE pt.service_journey_id IN (SELECT id FROM service_journeys WHERE journey_pattern_id = ? LIMIT 40)
        ORDER BY pt.service_journey_id, pt.seq_order
    ');
    $Stmt->execute([$sPatternId]);
    $aByJourney = [];
    foreach ($Stmt->fetchAll() as $aRow) {
        $aByJourney[$aRow['service_journey_id']][] = $aRow;
    }
    $aGaps = array_fill(0, max(0, $iStops - 1), []);
    foreach ($aByJourney as $aTimes) {
        if (\count($aTimes) !== $iStops) {
            continue;
        }
        for ($i = 1; $i < $iStops; $i++) {
            $aGaps[$i - 1][] = (int)$aTimes[$i]['arrival_seconds'] - (int)$aTimes[$i - 1]['departure_seconds'];
        }
    }
    if (empty($aGaps) || empty($aGaps[0])) {
        return null;
    }
    $aOut = [];
    foreach ($aGaps as $aValues) {
        sort($aValues);
        $aOut[] = (int)round($aValues[intdiv(\count($aValues), 2)] / 60);
    }
    return $aOut;
}

// Minutos que tardan de verdad los buses en cada tramo, aprendidos por el motor (todo el día). Null donde no hay datos.
function learnedMinutes(object $Segments, array $aStops): array
{
    $aOut = [];
    for ($i = 1; $i < \count($aStops); $i++) {
        $dSeconds = $Segments->seconds($aStops[$i - 1], $aStops[$i], 'all');
        $iMinutes = null;
        if ($dSeconds !== null) {
            $iMinutes = (int)round($dSeconds / 60);
        }
        $aOut[] = $iMinutes;
    }
    return $aOut;
}

// El trazado real si la red lo publica (simplificado); si no, la línea entre paradas.
function patternPath(string $sPatternId, array $aStops, array $aStopsAll, array $aPatternShape, PDOStatement|null $ShapeStmt): array
{
    $aPoints = [];
    if ($ShapeStmt !== null && isset($aPatternShape[$sPatternId])) {
        $ShapeStmt->execute([$aPatternShape[$sPatternId]]);
        $sPoints = $ShapeStmt->fetchColumn();
        $aDecoded = null;
        if (\is_string($sPoints)) {
            $aDecoded = json_decode($sPoints, true);
        }
        if (\is_array($aDecoded)) {
            foreach ($aDecoded as $aPoint) {
                $aPoints[] = [(float)$aPoint[0], (float)$aPoint[1]];
            }
        }
    }
    if (\count($aPoints) < 2) {
        $aPoints = [];
        foreach ($aStops as $sId) {
            $aPoints[] = [(float)$aStopsAll[$sId]['lat'], (float)$aStopsAll[$sId]['lon']];
        }
    }
    $aSimple = simplify($aPoints, SIMPLIFY_METERS);
    return array_map(fn($aP) => [round($aP[0], 5), round($aP[1], 5)], $aSimple);
}

// Douglas-Peucker en metros (aproximación plana, suficiente a escala de una provincia).
function simplify(array $aPoints, float $dTolerance): array
{
    $iCount = \count($aPoints);
    if ($iCount < 3) {
        return $aPoints;
    }
    $dLat0 = deg2rad($aPoints[0][0]);
    $aXY = array_map(fn($aP) => [$aP[1] * 111320 * cos($dLat0), $aP[0] * 110540], $aPoints);
    $aKeep = array_fill(0, $iCount, false);
    $aKeep[0] = true;
    $aKeep[$iCount - 1] = true;
    $aStack = [[0, $iCount - 1]];
    while ($aStack) {
        [$iA, $iB] = array_pop($aStack);
        $dMax = 0.0;
        $iMax = -1;
        for ($i = $iA + 1; $i < $iB; $i++) {
            $dDist = pointSegmentDistance($aXY[$i], $aXY[$iA], $aXY[$iB]);
            if ($dDist > $dMax) {
                $dMax = $dDist;
                $iMax = $i;
            }
        }
        if ($iMax !== -1 && $dMax > $dTolerance) {
            $aKeep[$iMax] = true;
            $aStack[] = [$iA, $iMax];
            $aStack[] = [$iMax, $iB];
        }
    }
    $aOut = [];
    foreach ($aPoints as $i => $aPoint) {
        if ($aKeep[$i]) {
            $aOut[] = $aPoint;
        }
    }
    return $aOut;
}

function pointSegmentDistance(array $aP, array $aA, array $aB): float
{
    $dDx = $aB[0] - $aA[0];
    $dDy = $aB[1] - $aA[1];
    $dLen = $dDx * $dDx + $dDy * $dDy;
    if ($dLen == 0.0) {
        return hypot($aP[0] - $aA[0], $aP[1] - $aA[1]);
    }
    $dT = max(0.0, min(1.0, (($aP[0] - $aA[0]) * $dDx + ($aP[1] - $aA[1]) * $dDy) / $dLen));
    return hypot($aP[0] - ($aA[0] + $dT * $dDx), $aP[1] - ($aA[1] + $dT * $dDy));
}
