<?php

// Genera css/style-networks.css con los colores de cada red de api/Networks.
// Uso: php scripts/build-networks-css.php [--output=ruta]

declare(strict_types=1);

require __DIR__ . '/../api/Core/Networks.php';

use Core\Networks;

$aOptions = getopt('', ['output:']);
$sOutput = $aOptions['output'] ?? __DIR__ . '/../css/style-networks.css';

// Solo colores, nombres de variable y los verdes de Bide+: nada que pueda romper el CSS.
function cssValue(string $sValue): string
{
    if (!preg_match('/^(#[0-9a-fA-F]{3,8}|rgba?\([0-9., ]+\)|var\(--bide-green(-light)?\))$/', $sValue)) {
        throw new InvalidArgumentException('Color no válido: ' . $sValue);
    }
    return $sValue;
}

function cssRule(string $sSelector, array $aDeclarations): string
{
    $sRule = $sSelector . " {\n";
    foreach ($aDeclarations as $sProperty => $sValue) {
        $sRule .= '    ' . $sProperty . ': ' . cssValue($sValue) . ";\n";
    }
    return $sRule . '}';
}

// Los colores de la pantalla de carga con el nombre (fondo, y ciudad y «+») de una red sin paleta: los de Bide+, como
// en :root de css/style-app.css.
const SPLASH_DEFAULTS = ['primary' => 'var(--bide-green)', 'primary-light' => 'var(--bide-green-light)'];

$aTiles = [];
$aSplashes = [];
$aSwatches = [];
$aPalettes = [];
foreach (Networks::all() as $sSlug => $aNetwork) {
    $aBrand = $aNetwork['brand'];
    $aTiles[] = cssRule('.tile--' . $sSlug, ['--c' => Networks::tileColor($aNetwork)]);
    // Con su logo, su fondo; con el nombre, sus colores, que no son los de la página cuando se va a ella desde otra red o
    // desde el inicio (js/splash.js).
    if (Networks::splashLogoPath($aNetwork) !== null) {
        $aSplashes[] = cssRule('.splash--' . $sSlug, ['background' => Networks::tileColor($aNetwork)]);
    } else {
        $aSplashVars = [];
        foreach (SPLASH_DEFAULTS as $sName => $sDefault) {
            $aSplashVars['--' . $sName] = $aBrand['palette'][$sName] ?? $sDefault;
        }
        $aSplashes[] = cssRule('.splash--' . $sSlug, $aSplashVars);
    }
    if (isset($aBrand['swatch_color'])) {
        $aSwatches[] = cssRule('html.bide .bide-swatch--' . $sSlug, ['background' => $aBrand['swatch_color']]);
    }
    if (!empty($aBrand['palette'])) {
        $aVars = [];
        foreach ($aBrand['palette'] as $sName => $sValue) {
            if (!preg_match('/^[a-z][a-z-]*$/', $sName)) {
                throw new InvalidArgumentException('Variable no válida: ' . $sName);
            }
            $aVars['--' . $sName] = $sValue;
        }
        $aPalettes[] = cssRule('html.is-' . $sSlug, $aVars);
    }
}

// Las comarcas de las redes locales (api/Config/local-packs.php): su ficha, su chip y las fichas de sus redes en el
// inicio.
$aPacks = [];
foreach (Networks::localPacks() as $sId => $aPack) {
    $aPacks[] = cssRule('.bide-pack--' . $sId, ['--pack' => $aPack['color']]);
}

$aSite = require __DIR__ . '/../api/Config/site.php';
$sCss = "/* Generado por scripts/build-networks-css.php: no lo edites a mano. */\n\n"
    . "/* ===== Los verdes de Bide+ (brand_color y brand_color_light de api/Config/site.php) ===== */\n"
    . cssRule(':root', ['--bide-green' => $aSite['brand_color'], '--bide-green-light' => $aSite['brand_color_light']]) . "\n\n"
    . "/* ===== Ficha de cada red en el inicio ===== */\n" . implode("\n", $aTiles) . "\n\n"
    . "/* ===== Pantalla de carga de cada red: el fondo de las de logo propio y los colores de las de nombre ===== */\n" . implode("\n", $aSplashes) . "\n\n"
    . "/* ===== Cuadradito de cada red en Bide+ ===== */\n" . implode("\n", $aSwatches) . "\n\n"
    . "/* ===== Paleta de la app de cada red ===== */\n" . implode("\n", $aPalettes) . "\n\n"
    . "/* ===== Color de cada comarca de redes locales ===== */\n" . implode("\n", $aPacks) . "\n";

file_put_contents($sOutput, $sCss);
echo 'css/style-networks.css: ' . count($aTiles) . " redes\n";
