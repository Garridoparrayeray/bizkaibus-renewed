<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera e inglés), el aviso de
// «disclaimer» y las funciones (features).
return [
    'slug' => 'navarra',
    'order' => 17,
    'db' => 'navarra',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-12-24',

    'brand' => [
        'icons' => 'icons-navarra',
        'theme_color' => '#E40520',
        'title' => ['NAVARRA BUS', ''],
        'logomark' => '<img src="/icons-navarra/glyph.png" alt="Navarra bus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-navarra/icon-192.png" alt="Navarra bus+" aria-hidden="true">',
        // El rojo de NBUS, la marca del interurbano de Navarra. En los textos y botones, uno más oscuro que se lee mejor
        // sobre el fondo de la app (4,9:1).
        'tile_color' => '#E40520',
        'swatch_color' => '#E40520',
        'palette' => [
            'bg' => '#f4eeef',
            'border' => '#dfd3d4',
            'primary' => '#D0041D',
            'primary-light' => '#ea8e99',
            'primary-dark' => '#810212',
            'primary-tint' => '#fbebed',
            'text' => '#291c1e',
            'text-secondary' => '#69595b',
            'backdrop' => 'rgba(21, 0, 3, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'name' => 'Navarra bus+',
            'tile' => 'Horarios del autobús de Navarra',
            'switcher' => 'Horarios del autobús de Navarra',
            'subtitle' => 'Horarios del autobús de Navarra',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Gobierno de Navarra. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones. Algunas paradas son a demanda: hay que reservar.',
        ],
        'eu' => [
            'name' => 'Navarra bus+',
            'tile' => 'Nafarroako autobusen ordutegiak',
            'switcher' => 'Nafarroako autobusen ordutegiak',
            'subtitle' => 'Nafarroako autobusen ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Nafarroako Gobernuarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe. Geraleku batzuk eskaripekoak dira: aldez aurretik erreserbatu behar da.',
            'attribution' => 'Datuak: Nafarroako Gobernua (GTFS)',
        ],
        'en' => [
            'name' => 'Navarra bus+',
            'tile' => 'Navarra bus timetables',
            'switcher' => 'Navarra bus timetables',
            'subtitle' => 'Navarra bus timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Gobierno de Navarra. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations. Some stops are on demand: you have to book.',
            'attribution' => 'Data: Gobierno de Navarra (GTFS)',
        ],
        'fr' => [
            'name' => 'Navarra bus+',
            'tile' => 'Horaires des bus de Navarre',
            'switcher' => 'Horaires des bus de Navarre',
            'subtitle' => 'Horaires des bus de Navarre',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec le Gobierno de Navarra. Horaire théorique officiel : il ne reflète ni les retards ni les suppressions.',
            'dataPublished' => 'Seulement son horaire.',
            'dataMethod' => 'Horaire officiel.',
            'dataLimits' => 'Ni retards ni suppressions. Certains arrêts sont à la demande : il faut réserver.',
            'attribution' => 'Données : Gobierno de Navarra (GTFS)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Navarra',
        'country' => 'ES',
        'operator' => 'Navarra bus',
        'title' => 'Navarra bus+ · Horarios del autobús de Navarra',
        'description' => 'Horarios de los autobuses interurbanos de Navarra por línea y parada, con las próximas salidas, el recorrido de cada línea y cómo llegar.',
    ],
    'attribution' => 'Datos: Gobierno de Navarra (GTFS)',

    // Llega a Zaragoza (estación de autobuses, María Agustín y San Juan Bosco), fuera del recuadro por defecto.
    'checks' => [
        'bounds' => [41.5, 43.5, -2.8, -0.8],
    ],
    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => false,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'stops',
        'alerts' => 'network',
        'alerts_detail' => true,
    ],

    // Sin datos en directo: el horario oficial.
    'live' => [],

    // Hueco del directo: cuando el operador publique sus feeds (o dé una clave), se ponen aquí sus direcciones y se añade
    // 'trip-updates' y 'vehicle-positions' a live. Sin más cambios.
    'gtfs_rt' => [
        'trip_updates_url' => null,
        'vehicle_positions_url' => null,
        'alerts_url' => null,
        'matching' => 'trip',
        'cache_ttl_seconds' => 30,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 300,
    ],

    // Sin fuente oficial comprobada de accesibilidad: vale lo que diga el GTFS.
    'accessibility' => [
        'fleet' => 'unknown',
        'stops' => 'unknown',
        'gtfs' => 'trust',
        'unknown_stops_with_accessible_fleet' => 'no',
        'source' => null,
        'checked' => null,
        'note' => 'Sin fuente oficial comprobada: vale lo que diga el GTFS.',
    ],
    // El GTFS trae el precio entre cada par de paradas en GTFS Fares v2 (fare_products y fare_leg_rules: de 0,35 a
    // 30,00 €, por tipo de viajero), que la construcción aún no lee (scripts/build/fares.php lee la v1).
    'fares' => [
        'kind' => 'none',
        'source' => 'https://nbus.navarra.es/es/',
        'checked' => '2026-12-24',
        'note' => 'Precio entre cada par de paradas en el GTFS (Fares v2, aún sin leer): en el planificador, sin precio.',
    ],
    'gtfs' => [
        'source' => 'https://datosabiertos.navarra.es/dataset/ebfb5edd-0cd9-4b31-b0d9-8bc2d25e2493/resource/d3c1c89a-5d4c-4c25-97b5-66da663d3691/download/gtfs.zip',
        // datosabiertos.navarra.es corta las conexiones de GitHub: casa lo baja tal cual y lo sube a la release «gtfs-casa»
        // (infra/serverplusa/bideplus/bin/gtfs-casa.sh).
        'fallback_source' => 'https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/gtfs-casa/navarra.zip',
        'agency_id' => null,
        // Los códigos llevan el del contrato («NAV002L322», «L370NAV004»): se enseña solo el número de la línea.
        'line_code_pattern' => '/^(?:NAV\d+)?L(\d+)(?:NAV\d+)?$/',
        'stops' => 'generic',
        'skip_geocode' => false,
        // Cada viaje, con las fechas exactas del periodo que publica el operador (y una comprobación contra el GTFS).
        'feed_window' => true,
        'required' => false,
    ],
];
