<?php

// Genera plusa-shortcuts.json: los atajos que Plusa (plusa.es, el lanzador de las apps «+») enseña de Bide+, uno por
// red de api/Networks, con el nombre, el texto, el color y el icono de su ficha en el inicio.
// Uso: php scripts/build-plusa-shortcuts.php [--output=ruta]

declare(strict_types=1);

require __DIR__ . '/../api/autoload.php';

use Core\Lang;
use Core\Networks;

// Cómo conoce Plusa a Bide+.
const APP_ID = 'bide-plus';
// El texto de las fichas va en blanco sobre su color (.tile de css/style-menu.css; tests/static-checks.py lo compara).
const TEXT_COLOR = '#FFFFFF';
// Lo que Plusa admite en cada atajo.
const MAX_NAME_LENGTH = 30;
const MAX_ICON_BYTES = 65536;

$aOptions = getopt('', ['output:']);
$sOutput = __DIR__ . '/../plusa-shortcuts.json';
if (isset($aOptions['output'])) {
    $sOutput = $aOptions['output'];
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

// Un texto de la ficha en cada idioma de Bide+.
function texts(array $aNetwork, string $sKey): array
{
    $aTexts = [];
    foreach (Lang::LANGS as $sLang) {
        $aTexts[$sLang] = Networks::text($aNetwork, $sKey, $sLang);
    }
    return $aTexts;
}

$aShortcuts = [];
foreach (Networks::all() as $sSlug => $aNetwork) {
    $aNames = texts($aNetwork, 'name');
    foreach ($aNames as $sName) {
        if ($sName === '' || mb_strlen($sName) > MAX_NAME_LENGTH) {
            throw new LengthException($sSlug . ': nombre vacío o de más de ' . MAX_NAME_LENGTH . ' caracteres');
        }
    }
    if (!preg_match('/^[a-z0-9-]+$/', $sSlug)) {
        throw new InvalidArgumentException('Red con un nombre interno que no vale de id: ' . $sSlug);
    }
    $aShortcuts[] = [
        'id' => $sSlug,
        'name' => $aNames,
        'description' => texts($aNetwork, 'tile'),
        'url' => '/?red=' . $sSlug,
        'color' => hexColor(Networks::tileColor($aNetwork)),
        'text_color' => TEXT_COLOR,
        'icon' => tileIcon($aNetwork),
    ];
}

$aJson = ['version' => 1, 'app' => APP_ID, 'shortcuts' => $aShortcuts];
file_put_contents($sOutput, json_encode($aJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
echo 'plusa-shortcuts.json: ' . count($aShortcuts) . " redes\n";
