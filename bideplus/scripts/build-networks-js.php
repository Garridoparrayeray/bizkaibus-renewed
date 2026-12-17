<?php

// Genera js/networks.js con la parte de api/Networks que necesita el navegador, y js/splashes.js con la pantalla de
// carga de cada red.
// Uso: php scripts/build-networks-js.php [--output=ruta] [--splashes=ruta]

declare(strict_types=1);

require __DIR__ . '/../api/autoload.php';
require __DIR__ . '/../api/Views/bide-components.php';

use Core\Lang;
use Core\Networks;
use Services\Calendar;
use Services\Fares;

$aOptions = getopt('', ['output:', 'splashes:']);
$sOutput = $aOptions['output'] ?? __DIR__ . '/../js/networks.js';
$sSplashesOutput = $aOptions['splashes'] ?? __DIR__ . '/../js/splashes.js';

$aOut = [];
foreach (Networks::all() as $sSlug => $aNetwork) {
    $aTexts = $aNetwork['texts'];
    $aTexts['es']['attribution'] ??= $aNetwork['attribution'];
    $aOut[$sSlug] = [
        'kind' => $aNetwork['kind'],
        'icons' => $aNetwork['brand']['icons'],
        // Tiene su símbolo sin fondo (glyph.png): va en la esquina de su tarjeta y el service worker lo guarda.
        'glyph' => is_file(__DIR__ . '/../' . $aNetwork['brand']['icons'] . '/glyph.png'),
        'themeColor' => $aNetwork['brand']['theme_color'],
        'title' => $aNetwork['brand']['title'],
        'favoritesKey' => $aNetwork['db'] . '_favorites',
        'operator' => $aNetwork['seo']['operator'],
        'live' => !empty($aNetwork['live']),
        'features' => $aNetwork['features'],
        'local' => $aNetwork['local'] ?? null,
        // El billete sencillo, para el coste del planificador (js/route/fares.js).
        'fares' => Fares::browser($aNetwork['fares'] ?? []),
        'texts' => $aTexts,
    ];
}

// Las comarcas de las redes locales (Networks::localPacks), con sus redes en orden.
$aPacks = [];
foreach (Networks::localPacks() as $sId => $aPack) {
    $aPacks[] = ['id' => $sId, 'territory' => $aPack['territory'], 'networks' => $aPack['networks']];
}

// Textos que no son de una red, por idioma: las listas de apps de las preguntas frecuentes (net.apps, net.apps.live…)
// y, de comarcas y territorios, nombre e iniciales (pack.<id>.name, pack.<id>.mark, territory.<id>.name).
$aTexts = [];
foreach (Lang::LANGS as $sLang) {
    foreach (Networks::APP_LISTS as $sList) {
        $aTexts[$sLang][$sList] = Lang::t($sList, $sLang);
    }
}
foreach (['pack' => Networks::localPacks(), 'territory' => Networks::localTerritories()] as $sKind => $aItems) {
    foreach ($aItems as $sId => $aItem) {
        foreach (['names' => 'name', 'marks' => 'mark'] as $sField => $sKey) {
            foreach ($aItem[$sField] ?? [] as $sLang => $sText) {
                $aTexts[$sLang][$sKind . '.' . $sId . '.' . $sKey] = $sText;
            }
        }
    }
}

$sJson = json_encode($aOut, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$sTexts = json_encode($aTexts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$sPacks = json_encode($aPacks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$sDefault = json_encode(Networks::defaultSlug());
$sTimeZone = json_encode(Calendar::TIME_ZONE, JSON_UNESCAPED_SLASHES);
$sJs = <<<JS
// Generado por scripts/build-networks-js.php a partir de api/Networks. No editar a mano.
(function (global) {
    const networks = $sJson;
    const texts = $sTexts;
    const packs = $sPacks;
    const order = Object.keys(networks);
    // Las comarcas de redes locales que ha activado la persona (Ajustes › Redes locales). En el service worker no hay
    // localStorage: ahí no hay ninguna.
    const PACKS_KEY = 'bide-local-packs';
    // Las comarcas activadas, en el orden de la configuración. Sin almacenamiento (o en el service worker), ninguna.
    function readPacks() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem(PACKS_KEY));
        } catch (e) {
            return [];
        }
        if (!Array.isArray(saved)) return [];
        return packs.filter(function (pack) { return saved.includes(pack.id); }).map(function (pack) { return pack.id; });
    }
    // Las redes generales siempre; las locales, si su comarca está entre las activadas.
    function activeIn(slug, active) {
        const network = networks[slug];
        if (!network) return false;
        if (!network.local) return true;
        return active.includes(network.local.pack);
    }
    global.BideNetworks = {
        DEFAULT: $sDefault,
        // La zona horaria de los horarios (Services\\Calendar::TIME_ZONE), sea cual sea la del móvil.
        TIME_ZONE: $sTimeZone,
        all: networks,
        slugs: order,
        get: function (slug) { return networks[slug] || networks[$sDefault]; },
        exists: function (slug) { return Object.prototype.hasOwnProperty.call(networks, slug); },
        packs: packs,
        activePacks: readPacks,
        isActive: function (slug) { return activeIn(slug, readPacks()); },
        // Las redes que se ven y se guardan sin conexión, en el orden de siempre.
        activeSlugs: function () {
            const active = readPacks();
            return order.filter(function (slug) { return activeIn(slug, active); });
        },
        // Devuelve si se ha podido guardar (sin almacenamiento, no).
        setPack: function (id, on) {
            const active = readPacks().filter(function (one) { return one !== id; });
            if (on) active.push(id);
            try {
                localStorage.setItem(PACKS_KEY, JSON.stringify(active));
            } catch (e) {
                return false;
            }
            if (global.dispatchEvent && typeof CustomEvent !== 'undefined') {
                global.dispatchEvent(new CustomEvent('bide:local-packs', { detail: { id: id, on: on } }));
            }
            return true;
        },
        // Un texto de la red (name, town…): en el idioma elegido si hay diccionario (páginas); en castellano si no
        // (service worker).
        text: function (slug, key) {
            if (!networks[slug]) return slug;
            if (global.I18n) return global.I18n.t('net.' + slug + '.' + key);
            return networks[slug].texts.es[key];
        },
        name: function (slug) { return global.BideNetworks.text(slug, 'name'); },
    };
    // Los textos de cada red entran en el diccionario como net.<red>.<clave>, y los demás (listas de apps, comarcas) con
    // su clave: aquí si js/i18n.js ya está y, si no (en las apps va con defer, después), los mete él al cargarse.
    global.BideNetworks.addTexts = function (i18n) {
        Object.keys(texts).forEach(function (lang) {
            i18n.extend(lang, texts[lang]);
        });
        order.forEach(function (slug) {
            Object.keys(networks[slug].texts).forEach(function (lang) {
                const table = {};
                Object.keys(networks[slug].texts[lang]).forEach(function (key) {
                    table['net.' + slug + '.' + key] = networks[slug].texts[lang][key];
                });
                i18n.extend(lang, table);
            });
        });
    };
    if (global.I18n && global.I18n.extend) global.BideNetworks.addTexts(global.I18n);
})(self);

JS;

file_put_contents($sOutput, $sJs);
echo 'networks.js: ' . count($aOut) . " redes\n";

// La pantalla de carga de cada red, la misma que pinta su página (bideAppSplash), y con «bide» la de Bide+
// (bideMenuSplash). Aparte de networks.js, que va en la cabecera sin defer: solo hace falta al tocar un enlace.
$aSplashes = ['bide' => bideMenuSplash()];
foreach (Networks::all() as $sSlug => $aNetwork) {
    $aSplashes[$sSlug] = bideAppSplash($aNetwork, $sSlug);
}
$sSplashes = json_encode($aSplashes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$sSplashesJs = <<<JS
// Generado por scripts/build-networks-js.php a partir de api/Networks. No editar a mano.
// El HTML de la pantalla de carga de cada red y, con «bide», el de la de Bide+: js/splash.js saca la de la página a la
// que se va.
self.BideSplashes = $sSplashes;

JS;
file_put_contents($sSplashesOutput, $sSplashesJs);
echo 'splashes.js: ' . count($aSplashes) . " pantallas de carga\n";
