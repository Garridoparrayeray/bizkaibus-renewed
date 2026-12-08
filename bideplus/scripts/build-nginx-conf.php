<?php

// Las rutas y cabeceras de nginx para el servidor de casa (infra/serverplusa), sacadas de vercel.json: las mismas, en
// el mismo orden, para que casa y Vercel sirvan lo mismo. Si vercel.json trae algo que no sabe traducir, para con un
// error y no escribe nada. Uso: php scripts/build-nginx-conf.php --output-dir=<carpeta> [--commit=<sha>]

const FUNCTIONS = ['/api/index.php', '/api/shell.php'];
const ROUTE_KEYS = ['src', 'dest', 'headers', 'continue', 'status', 'has', 'handle'];
const HEADER_MAP_PREFIX = '$bide_h_';
// Lo que pone Vercel a un fichero sin regla de Cache-Control. Las funciones traen la suya, que nginx.conf de casa
// reparte entre el navegador y Cloudflare.
const STATIC_CACHE_CONTROL = 'public, max-age=0, must-revalidate';

// Una regla de vercel.json va anclada a toda la ruta (sin el «?» y lo que sigue): aquí, con ^ y $ explícitos.
function anchored(string $sSource): string
{
    return '^' . preg_replace(['/^\^/', '/\$$/'], '', $sSource) . '$';
}

// Entre comillas dobles nginx quita la barra a «\\» y «\"»: se doblan para que la expresión llegue tal cual.
function quoted(string $sValue): string
{
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $sValue) . '"';
}

function fail(string $sMessage): never
{
    fwrite(STDERR, 'build-nginx-conf: ' . $sMessage . PHP_EOL);
    exit(1);
}

// «/(.*)» vale para todas las rutas: su cabecera va siempre, sin tabla.
function matchesEverything(string $sRegex): bool
{
    return in_array($sRegex, ['^/(.*)$', '^/.*$'], true);
}

function headerVariable(string $sName): string
{
    return HEADER_MAP_PREFIX . strtolower(str_replace('-', '_', $sName));
}

// Las cabeceras: la de la última regla que coincide es la que queda, como en Vercel. Una que vale para todas las rutas
// va tal cual; las demás, en una tabla (map) por cabecera, con la regla más tardía primero.
function headerDirectives(array $aHeaderRules): array
{
    $aByName = [];
    foreach ($aHeaderRules as [$sRegex, $aHeaders]) {
        foreach ($aHeaders as $sName => $sValue) {
            if (str_contains((string)$sValue, '$')) {
                fail('la cabecera ' . $sName . ' lleva «$», que nginx tomaría por una variable');
            }
            $aByName[$sName][] = [$sRegex, (string)$sValue];
        }
    }
    // Cache-Control, siempre: sin reglas de vercel.json también lleva la de Vercel por defecto.
    if (!in_array('cache-control', array_map('strtolower', array_keys($aByName)), true)) {
        $aByName['Cache-Control'] = [];
    }
    $aMaps = [];
    $aServer = [];
    foreach ($aByName as $sName => $aRules) {
        $sDefault = null;
        $aEntries = [];
        if (strcasecmp($sName, 'Cache-Control') === 0) {
            $sDefault = STATIC_CACHE_CONTROL;
            $sFunctions = implode('|', array_map(fn($sFunction) => preg_quote($sFunction, '#'), FUNCTIONS));
            $aEntries[] = '    ' . quoted('~^(' . $sFunctions . ')$') . ' "";';
        }
        foreach (array_reverse($aRules) as [$sRegex, $sValue]) {
            if (matchesEverything($sRegex)) {
                $sDefault = $sValue;
                break;
            }
            $aEntries[] = '    ' . quoted('~' . $sRegex) . ' ' . quoted($sValue) . ';';
        }
        if ($aEntries === []) {
            $aServer[] = 'add_header ' . $sName . ' ' . quoted($sDefault) . ' always;';
            continue;
        }
        $sVariable = headerVariable($sName);
        $aMaps[] = 'map $uri ' . $sVariable . " {\n    default " . quoted($sDefault ?? '') . ";\n" . implode("\n", $aEntries) . "\n}";
        $aServer[] = 'add_header ' . $sName . ' ' . $sVariable . ' always;';
    }
    return [$aMaps, $aServer];
}

function routeDirective(array $aRoute, string $sRegex, bool $bAfterFilesystem): string
{
    if (isset($aRoute['status'])) {
        $aHeaders = $aRoute['headers'] ?? [];
        if ($bAfterFilesystem || array_keys($aHeaders) !== ['Location'] || str_contains($aHeaders['Location'], '$')) {
            fail('redirección que no sé traducir: ' . $aRoute['src']);
        }
        return 'if ($uri ~ ' . quoted($sRegex) . ') {' . "\n    return " . (int)$aRoute['status'] . ' ' . quoted($aHeaders['Location']) . ";\n}";
    }
    if (!isset($aRoute['dest']) || isset($aRoute['headers'])) {
        fail('ruta que no sé traducir: ' . $aRoute['src']);
    }
    if ($bAfterFilesystem && !in_array($aRoute['dest'], FUNCTIONS, true)) {
        fail('tras «filesystem» solo sé llevar a ' . implode(' o ', FUNCTIONS) . ': ' . $aRoute['src']);
    }
    return 'rewrite ' . quoted($sRegex) . ' ' . quoted($aRoute['dest']) . ' last;';
}

// Cada función de Vercel es aquí una location interna: solo se llega a ella desde las rutas de arriba.
function functionLocation(string $sFunction, string $sCommit): string
{
    $sLines = "location = {$sFunction} {\n    internal;\n";
    $sLines .= "    fastcgi_param SCRIPT_FILENAME \$realpath_root{$sFunction};\n";
    $sLines .= "    fastcgi_param SCRIPT_NAME {$sFunction};\n";
    if ($sCommit !== '') {
        $sLines .= "    fastcgi_param VERCEL_GIT_COMMIT_SHA {$sCommit};\n";
    }
    return $sLines . "    include /etc/nginx/bideplus/php.conf;\n}";
}

function build(array $aVercel, string $sCommit): array
{
    $aHeaderRules = [];
    $aBefore = [];
    $aAfter = [];
    $bAfterFilesystem = false;
    foreach ($aVercel['routes'] ?? [] as $aRoute) {
        $aUnknown = array_diff(array_keys($aRoute), ROUTE_KEYS);
        if ($aUnknown !== []) {
            fail('ruta con ' . implode(', ', $aUnknown) . ', que no sé traducir');
        }
        if (isset($aRoute['handle'])) {
            if ($aRoute['handle'] !== 'filesystem' || $bAfterFilesystem) {
                fail('«handle: ' . $aRoute['handle'] . '» no sé traducirlo');
            }
            $bAfterFilesystem = true;
            continue;
        }
        // Las rutas de un dominio concreto (la copia de prueba de Vercel) no tocan a casa, que solo sirve el principal.
        if (isset($aRoute['has'])) {
            foreach ($aRoute['has'] as $aCondition) {
                if (($aCondition['type'] ?? '') !== 'host') {
                    fail('condición «' . ($aCondition['type'] ?? '?') . '» que no sé traducir: ' . $aRoute['src']);
                }
            }
            continue;
        }
        $sRegex = anchored((string)($aRoute['src'] ?? ''));
        if (!empty($aRoute['continue'])) {
            if ($bAfterFilesystem || isset($aRoute['dest']) || isset($aRoute['status']) || empty($aRoute['headers'])) {
                fail('regla con «continue» que no es solo de cabeceras: ' . $aRoute['src']);
            }
            $aHeaderRules[] = [$sRegex, $aRoute['headers']];
            continue;
        }
        if ($bAfterFilesystem) {
            $aAfter[] = '    ' . routeDirective($aRoute, $sRegex, true);
            continue;
        }
        $aBefore[] = routeDirective($aRoute, $sRegex, false);
    }
    if (!$bAfterFilesystem || $aAfter === []) {
        fail('falta «handle: filesystem» o lo que va después');
    }
    [$aMaps, $aHeaders] = headerDirectives($aHeaderRules);

    $sNotice = "# Generado por bideplus/scripts/build-nginx-conf.php desde vercel.json: no lo edites a mano.\n";
    $sHttp = $sNotice . implode("\n\n", $aMaps) . "\n";
    $aServer = [$sNotice . implode("\n", $aHeaders), '# Las rutas de antes de «handle: filesystem», en orden.', implode("\n", $aBefore)];
    foreach (FUNCTIONS as $sFunction) {
        $aServer[] = functionLocation($sFunction, $sCommit);
    }
    $aServer[] = "location / {\n    try_files \$uri @vercel;\n}";
    $aServer[] = "# Lo que no es un fichero: las rutas de después de «handle: filesystem», en orden.\nlocation @vercel {\n" . implode("\n", $aAfter) . "\n    return 404;\n}";
    return [$sHttp, implode("\n\n", $aServer) . "\n"];
}

$aOptions = getopt('', ['output-dir:', 'commit:', 'vercel:']);
$sOutputDir = (string)($aOptions['output-dir'] ?? '');
$sCommit = (string)($aOptions['commit'] ?? '');
$sVercelFile = (string)($aOptions['vercel'] ?? __DIR__ . '/../vercel.json');
if ($sOutputDir === '' || !is_dir($sOutputDir)) {
    fail('falta --output-dir con una carpeta que exista');
}
if ($sCommit !== '' && !preg_match('/^[0-9a-f]{7,40}$/', $sCommit)) {
    fail('--commit no es un commit de git');
}
$aVercel = json_decode((string)file_get_contents($sVercelFile), true);
if (!is_array($aVercel)) {
    fail('no se puede leer ' . $sVercelFile);
}
[$sHttp, $sServer] = build($aVercel, $sCommit);
file_put_contents($sOutputDir . '/nginx-http.conf', $sHttp);
file_put_contents($sOutputDir . '/nginx-server.conf', $sServer);
echo 'nginx-http.conf y nginx-server.conf en ' . $sOutputDir . PHP_EOL;
