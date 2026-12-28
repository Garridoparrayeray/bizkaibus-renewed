<?php

// Bizkaibus. Cada red de Bide+ se describe en un fichero como este: de aquí salen la API,
// la página de la app, el menú, el sitemap y la reconstrucción diaria de horarios.

return [
    'slug' => 'bus',
    'order' => 1,
    'db' => 'bizkaibus',
    'kind' => 'bus',

    'brand' => [
        'icons' => 'icons-pro',
        'theme_color' => '#01573C',
        'title' => ['BizkaiBus', ''],
        'logomark' => '<svg viewBox="0 0 24 24" fill="none"><path d="M12 2.5C7 4 4 8.8 4 13.5A8 8 0 0 0 12 21.5A8 8 0 0 0 20 13.5C20 8.8 17 4 12 2.5Z" fill="#9CCD64"/><path d="M12 6V19" stroke="#01573C" stroke-width="1.3" stroke-linecap="round"/></svg>',
        // Colores (scripts/build-networks-css.php los pasa a css/style-networks.css): la ficha del menú, el cuadradito de
        // Bide+ y la paleta de la app. Sin paleta ni cuadradito, los de Bide+ (verde).
        'tile_color' => '#0B6E4C',
    ],

    'texts' => [
        'es' => [
            'name' => 'Bizkaibus+',
            'tile' => 'Horarios y tiempo real',
            'switcher' => 'Horarios y tiempo real de Bizkaibus',
            'subtitle' => 'Horarios y tiempo real de Bizkaibus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Bizkaibus ni con la Diputación Foral de Bizkaia. Las llegadas se calculan con la posición GPS de cada autobús.',
            'dataPublished' => 'La posición GPS de cada autobús, cada minuto.',
            'dataMethod' => 'Algoritmo propio: dónde va cada autobús y lo que tardan de verdad los autobuses en cada tramo.',
            'dataLimits' => 'Sin GPS de un autobús, hora estimada con lo aprendido. De 23:58 a 05:00 el operador repite datos viejos: horario oficial.',
        ],
        'eu' => [
            'name' => 'Bizkaibus+',
            'tile' => 'Ordutegiak eta zuzenekoa',
            'switcher' => 'Bizkaibusen ordutegiak eta zuzenekoa',
            'subtitle' => 'Bizkaibusen ordutegiak eta zuzenekoa',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Bizkaibusekin eta Bizkaiko Foru Aldundiarekin loturarik gabea. Iritsierak autobus bakoitzaren GPS kokapenarekin kalkulatzen dira.',
            'dataPublished' => 'Autobus bakoitzaren GPS kokapena, minuturo.',
            'dataMethod' => 'Algoritmo propioa: autobus bakoitza non doan eta autobusek tarte bakoitzean benetan behar dutena.',
            'dataLimits' => 'Autobus baten GPSrik gabe, ikasitakoarekin kalkulatutako ordua. 23:58etik 05:00etara operadoreak datu zaharrak errepikatzen ditu: ordutegi ofiziala.',
            'attribution' => 'Datuak: Bizkaibus / Open Data Bizkaia (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Bizkaibus+',
            'tile' => 'Timetables and real time',
            'switcher' => 'Bizkaibus timetables and real time',
            'subtitle' => 'Bizkaibus timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Bizkaibus or with the Provincial Council of Bizkaia. Arrivals are calculated from the GPS position of every bus.',
            'dataPublished' => 'The GPS position of every bus, every minute.',
            'dataMethod' => 'Our own algorithm: where each bus is and how long buses really take on each stretch.',
            'dataLimits' => 'Without a bus\'s GPS, an estimated time from what it has learned. From 23:58 to 05:00 the operator repeats old data: official timetable.',
            'attribution' => 'Data: Bizkaibus / Open Data Bizkaia (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Bizkaibus+',
            'tile' => 'Horaires et temps réel',
            'switcher' => 'Horaires et temps réel de Bizkaibus',
            'subtitle' => 'Horaires et temps réel de Bizkaibus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Bizkaibus ni avec la Députation forale de Bizkaia. Les arrivées sont calculées avec la position GPS de chaque bus.',
            'dataPublished' => 'La position GPS de chaque bus, chaque minute.',
            'dataMethod' => 'Algorithme propre : où se trouve chaque bus et le temps que les bus mettent réellement sur chaque tronçon.',
            'dataLimits' => 'Sans GPS d’un bus, heure estimée avec ce qui a été appris. De 23 h 58 à 5 h 00, l’opérateur répète d’anciennes données : horaire officiel.',
            'attribution' => 'Données : Bizkaibus / Open Data Bizkaia (CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Bizkaibus',
        'title' => 'Bizkaibus+ · Horarios y tiempo real de Bizkaibus',
        'description' => 'Horarios de Bizkaibus por línea y parada, con las próximas salidas y las llegadas en tiempo real de cada autobús de Bizkaia en el mapa.',
    ],
    'attribution' => 'Datos: Bizkaibus / Open Data Bizkaia (CC-BY 4.0)',

    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => true,
        'line_map' => true,
        'schedule_text' => true,
        'trip_detail' => 'vehicle',
        'alerts' => 'lines',
        'alerts_detail' => true,
        // Los nombres del operador van en mayúsculas: en la app y en los buscadores, en formato título
        // (Core\DisplayName), salvo estas palabras, que se escriben así.
        'title_case_names' => [
            'keep' => ['UPV', 'EHU', 'BBK', 'BBKren', 'BEC', 'BBVA', 'IES', 'CIFP', 'IMQ', 'CC', 'McDonalds',
                "O'Donnell"],
            // «AV» y «AV.» (avenida) salen «Av.».
            'abbreviations' => ['AV' => 'Av.'],
        ],
    ],

    // Fuentes en directo: 'vehicle-monitoring' (SIRI, con el motor de engine/<engine>) y 'trip-updates' (GTFS-RT).
    'live' => ['vehicle-monitoring'],

    // Servicio reducido por el directo (Services\ReducedService): de los viajes en marcha según el horario,
    // falta en el feed el 60 % o más (lo normal ronda el 10 %) durante 15 min, con 40 o más en marcha.
    'reduced_service' => [
        'live' => ['min_expected' => 40, 'missing_share' => 0.6, 'confirm_seconds' => 900],
    ],

    'engine' => 'bizkaibus',

    'siri' => [
        'vehicle_monitoring_url' => 'https://ctb-siri.s3.eu-south-2.amazonaws.com/bizkaibus-vehicle-positions.xml',
        // Si el del CTB no responde, su copia en Moveuskadi: los mismos buses (GPS, hora, viaje) un minuto después.
        'vehicle_monitoring_fallback_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/bizkaibus/siri_bizkaibus_vehicle_monitoring.xml',
        // Avisos solo de Open Data Euskadi: trae GPS, hora del dato y retraso. El feed del CTB
        // (bizkaibus-trip-updates.xml) no trae ninguno de los tres y daba «En hora» a todos los buses.
        'alerts_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/bizkaibus/siri_bizkaibus_situation_exchange.xml',
        'alerts_fallback_url' => 'https://ctb-siri.s3.eu-south-2.amazonaws.com/bizkaibus-service-alerts.xml',
        'cache_ttl_seconds' => 25,
        'http_timeout_seconds' => 8,
    ],

    'schedule_text' => [
        'url' => 'https://apps.bizkaia.eus/BBOA000M/rest/BBOA/GetLineasHorarios',
        'cache_ttl_seconds' => 3600,
        'http_timeout_seconds' => 8,
    ],

    // Silla de ruedas, para el planificador (build-packs): fleet y stops, all|some|unknown; gtfs, trust|ignore.
    // El GTFS (1 o 2) manda salvo con ignore, y esto nunca dice «no». Con unknown_stops_with_accessible_fleet = yes,
    // las paradas sin dato de una flota toda accesible cuentan como accesibles.
    'accessibility' => [
        'fleet' => 'all',
        'stops' => 'some',
        'gtfs' => 'trust',
        'unknown_stops_with_accessible_fleet' => 'no',
        'source' => null,
        'checked' => null,
        'note' => 'El GTFS marca todos los viajes como accesibles y parte de las paradas; las paradas sin dato no '
            . 'cuentan.',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'zones',
        'gtfs' => true,
        'prices' => ['2.00', '2.20', '2.25', '3.40', '4.50', '5.00'],
        'table' => [
            ['zones' => 1, 'price' => '2.00'],
            ['zones' => 2, 'price' => '2.20'],
            ['zones' => 3, 'price' => '2.25'],
            ['zones' => 4, 'price' => '3.40'],
            ['zones' => 5, 'price' => '4.50'],
            ['label' => 'airport', 'price' => '5.00'],
        ],
        'cards' => ['Barik'],
        'source' => 'https://www.bizkaia.eus/es/web/bizkaibus/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Billete ocasional por las zonas que incluye el viaje (tarifas del 20-4-2026) y 5 € en la A3247 '
            . 'al aeropuerto. El GTFS coincide.',
    ],

    'gtfs' => [
        // Festivos de los que su GTFS no dice nada (sin calendar_dates o pasado su periodo), con el servicio
        // de domingo: los del calendario laboral (Build\Holidays) de toda Euskadi, del territorio y del
        // municipio; sin él, los que salen de las redes de respaldo.
        'holidays' => [
            'calendar' => 'euskadi', 'territory' => 'Bizkaia', 'municipality' => null,
            'fallback' => ['networks' => ['dbus', 'bilbobus', 'alavabus'], 'quorum' => 2],
        ],
        'source' => 'https://nap.transportes.gob.es/api/Fichero/download/1061',
        'fallback_source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/bizkaibus.zip',
        'agency_id' => '200',
        'stops' => 'bus',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => true,
    ],
];
