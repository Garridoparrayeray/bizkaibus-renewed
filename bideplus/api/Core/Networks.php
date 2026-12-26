<?php

namespace Core;

// Registro de redes: cada fichero de api/Networks describe una. Añadir una red es añadir su fichero.
class Networks
{
    // Cuántas redes salen en «Tus redes» mientras no se ha elegido ninguna: las primeras, sin las locales.
    private const DEFAULT_FAVORITES = 4;
    // Las listas de apps de las preguntas frecuentes (appList), como claves del diccionario.
    public const APP_LISTS = ['net.apps', 'net.apps.live', 'net.apps.reduced'];

    private static array|null $aAll = null;
    private static string|null $sDefault = null;
    private static array|null $aLocalConfig = null;

    // La red por defecto (default_network en api/Config/site.php): se abre en «/» y sus direcciones no llevan ?red=.
    // Si esa red no existe, la primera.
    public static function defaultSlug(): string
    {
        if (self::$sDefault === null) {
            $sSlug = (require __DIR__ . '/../Config/site.php')['default_network'] ?? null;
            if (!isset(self::all()[$sSlug])) {
                $sSlug = array_key_first(self::all());
            }
            self::$sDefault = $sSlug;
        }
        return self::$sDefault;
    }

    public static function all(): array
    {
        if (self::$aAll === null) {
            $aAll = [];
            foreach (glob(__DIR__ . '/../Networks/*.php') as $sPath) {
                $aNetwork = require $sPath;
                $aNetwork['network'] = $aNetwork['slug'];
                $aNetwork['db_path'] = __DIR__ . '/../../data/' . $aNetwork['db'] . '.sqlite';
                $aNetwork['schedule_source_published'] ??= date('Y-m-d');
                $aNetwork['live'] ??= [];
                $aNetwork['brand']['card_logomark'] ??= $aNetwork['brand']['logomark'];
                $aAll[$aNetwork['slug']] = $aNetwork;
            }
            uasort($aAll, fn($aA, $aB) => $aA['order'] <=> $aB['order']);
            self::$aAll = $aAll;
        }
        return self::$aAll;
    }

    public static function slugs(): array
    {
        return array_keys(self::all());
    }

    // «Tus redes» por defecto (las del inicio y las del planificador mientras no se han elegido).
    public static function defaultFavorites(): array
    {
        $aMain = array_filter(self::all(), fn($aNetwork) => !self::isLocal($aNetwork));
        return array_slice(array_keys($aMain), 0, self::DEFAULT_FAVORITES);
    }

    // Una red local (los autobuses urbanos de un pueblo): la que lleva su comarca en la clave local.
    public static function isLocal(array $aNetwork): bool
    {
        return isset($aNetwork['local']);
    }

    // api/Config/local-packs.php: territories y packs, todos, tengan redes o no.
    public static function localConfig(): array
    {
        self::$aLocalConfig ??= require __DIR__ . '/../Config/local-packs.php';
        return self::$aLocalConfig;
    }

    // Las comarcas con alguna red, en el orden de la configuración, cada una con sus redes (sus slugs) en el orden del
    // registro. Una red con una comarca que no existe no sale (tests/code-quality.php lo avisa).
    public static function localPacks(): array
    {
        $aPacks = self::localConfig()['packs'];
        foreach ($aPacks as $sId => $aPack) {
            $aPacks[$sId]['networks'] = [];
        }
        foreach (array_filter(self::all(), [self::class, 'isLocal']) as $sSlug => $aNetwork) {
            if (isset($aPacks[$aNetwork['local']['pack']])) {
                $aPacks[$aNetwork['local']['pack']]['networks'][] = $sSlug;
            }
        }
        return array_filter($aPacks, fn($aPack) => $aPack['networks'] !== []);
    }

    // Los territorios de esas comarcas, en el orden de la configuración.
    public static function localTerritories(): array
    {
        $aUsed = array_column(self::localPacks(), 'territory');
        return array_filter(self::localConfig()['territories'], fn($sId) => in_array($sId, $aUsed, true), ARRAY_FILTER_USE_KEY);
    }

    public static function exists(string|null $sSlug): bool
    {
        return $sSlug !== null && isset(self::all()[$sSlug]);
    }

    // La ficha de una red que existe; si no, error, nunca otra red en su lugar. Lo que llega de fuera (?red=) pasa antes
    // por fromQuery(), que sí cae en la red por defecto.
    public static function get(string $sSlug): array
    {
        if (!self::exists($sSlug)) {
            throw new \InvalidArgumentException("Red desconocida: «{$sSlug}»");
        }
        return self::all()[$sSlug];
    }

    // ?red=... válido, o la red por defecto.
    public static function fromQuery(string|null $sSlug): string
    {
        if (self::exists($sSlug)) {
            return $sSlug;
        }
        return self::defaultSlug();
    }

    // Sufijo de las URL públicas: la red por defecto no lo lleva.
    public static function urlSuffix(string $sSlug): string
    {
        if ($sSlug === self::defaultSlug()) {
            return '';
        }
        return '?red=' . $sSlug;
    }

    public static function hasLive(array $aNetwork, string $sSource): bool
    {
        return in_array($sSource, $aNetwork['live'] ?? [], true);
    }

    // Directo del GTFS-Realtime: horas previstas (Trip Updates) o, sin ellas, solo las posiciones de los vehículos, con
    // las que la app estima el retraso de cada viaje (Services\VehicleDelays).
    public static function hasFeedLive(array $aNetwork): bool
    {
        return self::hasLive($aNetwork, 'trip-updates') || self::hasLive($aNetwork, 'vehicle-positions');
    }

    // Una red recién llegada (added en su ficha, el día que llegó): su ficha del menú lleva «Nuevo» unos días (NewBadge).
    public static function isNew(array $aNetwork): bool
    {
        return NewBadge::isNew($aNetwork['added'] ?? null);
    }

    // Las paradas que se buscan y salen en el mapa y en los avisos (gtfs.keep_stops), como [id => true]: las demás de su
    // base solo son destino de un tren. Null si son todas.
    public static function listedStops(array $aNetwork): array|null
    {
        if (empty($aNetwork['gtfs']['keep_stops'])) {
            return null;
        }
        return array_fill_keys(array_map('strval', $aNetwork['gtfs']['keep_stops']), true);
    }

    public static function feature(array $aNetwork, string $sFeature): mixed
    {
        return $aNetwork['features'][$sFeature] ?? false;
    }

    public static function text(array $aNetwork, string $sKey, string $sLang = 'es'): string
    {
        return $aNetwork['texts'][$sLang][$sKey] ?? $aNetwork['texts']['es'][$sKey] ?? '';
    }

    // El color de la ficha de la red en el inicio (y del fondo de su pantalla de carga): el suyo o, sin él, el de la app.
    public static function tileColor(array $aNetwork): string
    {
        if (isset($aNetwork['brand']['tile_color'])) {
            return $aNetwork['brand']['tile_color'];
        }
        return $aNetwork['brand']['theme_color'];
    }

    // Los nombres de las apps en el idioma pedido, en el orden del menú, como «A+, B+ y C+» ($sAnd, la «y»): las
    // listas de las preguntas frecuentes (APP_LISTS). Salen del registro: una red nueva entra sola.
    public static function appList(string $sLang, string $sAnd, string $sList = 'net.apps'): string
    {
        $aNames = [];
        foreach (self::all() as $aNetwork) {
            if (self::inList($aNetwork, $sList)) {
                $aNames[] = self::text($aNetwork, 'name', $sLang);
            }
        }
        return self::sentence($aNames, $sAnd);
    }

    // Si su directo dice algo más que el horario. El de Euskotren solo lo repite (live_repeats_schedule): no se anuncia
    // como tiempo real en las listas, en los buscadores ni en llms.txt.
    public static function hasOwnLive(array $aNetwork): bool
    {
        return !empty($aNetwork['live']) && empty($aNetwork['live_repeats_schedule']);
    }

    // Todas (net.apps), las que tienen directo (net.apps.live) o las que notan solas el servicio reducido por el
    // directo (net.apps.reduced, con reduced_service.live).
    private static function inList(array $aNetwork, string $sList): bool
    {
        if ($sList === 'net.apps.live') {
            return self::hasOwnLive($aNetwork);
        }
        if ($sList === 'net.apps.reduced') {
            return isset($aNetwork['reduced_service']['live']);
        }
        return true;
    }

    // Las marcas de las redes para los buscadores (la del mapa o el nombre sin el «+»), separadas por comas.
    public static function brandList(string $sLang): string
    {
        $aNames = [];
        foreach (self::all() as $aNetwork) {
            $aNames[] = $aNetwork['map']['label'] ?? rtrim(self::text($aNetwork, 'name', $sLang), '+');
        }
        return implode(', ', $aNames);
    }

    private static function sentence(array $aItems, string $sAnd): string
    {
        $sLast = (string)array_pop($aItems);
        if ($aItems === []) {
            return $sLast;
        }
        return implode(', ', $aItems) . ' ' . $sAnd . ' ' . $sLast;
    }
}
