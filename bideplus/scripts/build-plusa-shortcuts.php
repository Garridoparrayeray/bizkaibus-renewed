<?php

// Genera plusa-shortcuts.json: los atajos que Plusa (plusa.es, el lanzador de las apps «+») enseña de Bide+. Primero
// sus funciones (FUNCTIONS), con su pictograma de la app pasado a un icono en icons-bide-rojo/atajos/, y después una
// por red de api/Networks, con el nombre, el texto, el color y el icono de su ficha en el inicio.
// Uso: php scripts/build-plusa-shortcuts.php [--output=ruta del JSON] [--icons=carpeta de los iconos de las funciones]

declare(strict_types=1);

require __DIR__ . '/../api/autoload.php';
require __DIR__ . '/../api/Views/bide-components.php';

use Core\Lang;
use Core\Networks;

// Cómo conoce Plusa a Bide+.
const APP_ID = 'bide-plus';
// El texto va en blanco sobre su color, como en las fichas (.tile de css/style-menu.css) y en el verde de Bide+.
const TEXT_COLOR = '#FFFFFF';
// Lo que Plusa admite en cada atajo.
const MAX_NAME_LENGTH = 30;
const MAX_ICON_BYTES = 65536;
// Las funciones, delante de las redes: dirección (en la web y con la app instalada), claves de js/i18n.js de nombre y
// texto, pictograma de BIDE_ICONS y si enseña lo guardado en el móvil (personal: en iPhone, Plusa no lo ofrece porque
// lo abre fuera de la app instalada). tests/static-checks.py vigila las direcciones.
const FUNCTIONS = [
    'favoritos' => ['/#favoritos', 'app.favorites.title', 'app.favorites.empty', 'favoritos', true],
    'avisos' => ['/#avisos', 'bide.alerts.title', 'app.myLinesIncidents', 'avisos', true],
    'planificador' => ['/#planificador', 'menu.planner.title', 'route.title', 'intercambiar', false],
    'mapa' => ['/mapa', 'map.title', 'map.subtitle', 'mapa', false],
    'estado' => ['/estado', 'status.title', 'status.subtitle', 'estado', false],
];
const FUNCTION_ICONS = '/icons-bide-rojo/atajos/';

$aOptions = getopt('', ['output:', 'icons:']);
$sOutput = __DIR__ . '/../plusa-shortcuts.json';
if (isset($aOptions['output'])) {
    $sOutput = $aOptions['output'];
}
$sIconsDir = __DIR__ . '/..' . FUNCTION_ICONS;
if (isset($aOptions['icons'])) {
    $sIconsDir = rtrim($aOptions['icons'], '/\\') . '/';
}

function hexColor(string $sColor): string
{
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $sColor)) {
        throw new InvalidArgumentException('Color que no es #RRGGBB: ' . $sColor);
    }
    return strtoupper($sColor);
}

// El icono de la ficha (el mismo de su marca de agua y de la lista de apps): cuadrado y ligero, o el atajo no vale.
function tileIcon(array $aNetwork): string
{
    $sPath = '/' . $aNetwork['brand']['icons'] . '/icon-192.png';
    $sFile = __DIR__ . '/..' . $sPath;
    $aSize = false;
    if (is_file($sFile)) {
        $aSize = getimagesize($sFile);
    }
    if ($aSize === false || $aSize[0] !== $aSize[1] || filesize($sFile) > MAX_ICON_BYTES) {
        throw new RuntimeException('Icono que falta, no es cuadrado o pasa de 64 KB: ' . $sPath);
    }
    return $sPath;
}

// El pictograma de una función como icono cuadrado: el SVG de la app tal cual, del color del texto sobre el de fondo.
function functionIcon(string $sSvg, string $sBackground): string
{
    $sMark = str_replace([' aria-hidden="true"', 'currentColor'], ['', TEXT_COLOR], $sSvg);
    $sMark = preg_replace('/^<svg /', '<svg x="40" y="40" width="112" height="112" ', $sMark, 1);
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 192 192" width="192" height="192">'
        . '<rect width="192" height="192" fill="' . $sBackground . '"/>' . $sMark . "</svg>\n";
}

// Un texto de la ficha de una red en cada idioma de Bide+.
function networkTexts(array $aNetwork, string $sKey): array
{
    $aTexts = [];
    foreach (Lang::LANGS as $sLang) {
        $aTexts[$sLang] = Networks::text($aNetwork, $sKey, $sLang);
    }
    return $aTexts;
}

// Un texto de la interfaz (js/i18n.js) en cada idioma de Bide+.
function interfaceTexts(string $sKey): array
{
    $aTexts = [];
    foreach (Lang::LANGS as $sLang) {
        $aTexts[$sLang] = Lang::t($sKey, $sLang);
    }
    return $aTexts;
}

// El atajo, si su id y sus nombres caben en lo que admite Plusa.
function shortcut(string $sId, array $aNames, array $aDescriptions, string $sUrl, string $sColor, string $sIcon, bool $bPersonal = false): array
{
    if (!preg_match('/^[a-z0-9-]+$/', $sId)) {
        throw new InvalidArgumentException('Id que no vale: ' . $sId);
    }
    foreach ($aNames as $sName) {
        if ($sName === '' || mb_strlen($sName) > MAX_NAME_LENGTH) {
            throw new LengthException($sId . ': nombre vacío o de más de ' . MAX_NAME_LENGTH . ' caracteres');
        }
    }
    $aShortcut = [
        'id' => $sId,
        'name' => $aNames,
        'description' => $aDescriptions,
        'url' => $sUrl,
        'color' => hexColor($sColor),
        'text_color' => TEXT_COLOR,
        'icon' => $sIcon,
    ];
    if ($bPersonal) {
        $aShortcut['personal'] = true;
    }
    return $aShortcut;
}

$aShortcuts = [];
if (!is_dir($sIconsDir)) {
    mkdir($sIconsDir, 0777, true);
}
$sGreen = hexColor(bideSite()['brand_color']);
foreach (FUNCTIONS as $sId => [$sUrl, $sNameKey, $sDescriptionKey, $sPictogram, $bPersonal]) {
    file_put_contents($sIconsDir . $sId . '.svg', functionIcon(BIDE_ICONS[$sPictogram], $sGreen));
    $sIcon = FUNCTION_ICONS . $sId . '.svg';
    $aShortcuts[] = shortcut($sId, interfaceTexts($sNameKey), interfaceTexts($sDescriptionKey), $sUrl, $sGreen, $sIcon, $bPersonal);
}
foreach (Networks::all() as $sSlug => $aNetwork) {
    $aNames = networkTexts($aNetwork, 'name');
    $sUrl = '/?red=' . $sSlug;
    $aShortcuts[] = shortcut($sSlug, $aNames, networkTexts($aNetwork, 'tile'), $sUrl, Networks::tileColor($aNetwork), tileIcon($aNetwork));
}

$aJson = ['version' => 1, 'app' => APP_ID, 'shortcuts' => $aShortcuts];
file_put_contents($sOutput, json_encode($aJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
echo 'plusa-shortcuts.json: ' . count(FUNCTIONS) . ' funciones y ' . (count($aShortcuts) - count(FUNCTIONS)) . " redes\n";
