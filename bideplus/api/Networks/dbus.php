<?php

// Dbus, los autobuses urbanos de Donostia / San Sebastián. Horario y directo de Open Data Euskadi (Moveuskadi): el
// retraso de cada autobús y dónde va cada uno.
return [
    'slug' => 'dbus',
    'order' => 10,
    'db' => 'dbus',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-02',

    'brand' => [
        'icons' => 'icons-dbus',
        'theme_color' => '#0141AD',
        'title' => ['DBUS', 'DONOSTIA'],
        'logomark' => '<img src="/icons-dbus/glyph.png" alt="Dbus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-dbus/icon-192.png" alt="Dbus+" aria-hidden="true">',
        'tile_color' => '#0141AD',
        'swatch_color' => '#0141AD',
        'palette' => [
            'bg' => '#eef0f3',
            'border' => '#d3d6dd',
            'primary' => '#0141AD',
            'primary-light' => '#8daada',
            'primary-dark' => '#01286b',
            'primary-tint' => '#ebf0f8',
            'text' => '#1c2027',
            'text-secondary' => '#585e66',
            'backdrop' => 'rgba(0, 6, 17, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'liveSource' => 'Dbus',
            'name' => 'Dbus+',
            'tile' => 'Autobuses de Donostia',
            'switcher' => 'Horarios y tiempo real de Dbus en Donostia',
            'subtitle' => 'Horarios y tiempo real de Dbus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Dbus ni con el Ayuntamiento de Donostia / San Sebastián. Los tiempos en directo son una previsión del operador.',
            'dataPublished' => 'La hora prevista y la posición GPS de cada autobús.',
            'dataMethod' => 'La previsión del operador.',
            'dataLimits' => 'Sin limitaciones conocidas.',
        ],
        'eu' => [
            'liveSource' => 'Dbusek',
            'name' => 'Dbus+',
            'tile' => 'Donostiako autobusak',
            'switcher' => 'Dbusen ordutegiak eta denbora errealean Donostian',
            'subtitle' => 'Dbusen ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Dbusekin eta Donostiako Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.',
            'dataPublished' => 'Autobus bakoitzaren aurreikusitako ordua eta GPS kokapena.',
            'dataMethod' => 'Operadorearen aurreikuspena.',
            'dataLimits' => 'Ez dago muga ezagunik.',
            'attribution' => 'Datuak: Dbus / Open Data Euskadi, Moveuskadiren bidez (CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Dbus',
            'name' => 'Dbus+',
            'tile' => 'Donostia buses',
            'switcher' => 'Dbus timetables and real time in Donostia',
            'subtitle' => 'Dbus timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Dbus or with Donostia / San Sebastián City Council. Live times are the operator\'s forecast.',
            'dataPublished' => 'The predicted time and GPS position of every bus.',
            'dataMethod' => 'The operator\'s forecast.',
            'dataLimits' => 'No known limitations.',
            'attribution' => 'Data: Dbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Dbus',
            'name' => 'Dbus+',
            'tile' => 'Bus de Donostia',
            'switcher' => 'Horaires et temps réel de Dbus à Donostia',
            'subtitle' => 'Horaires et temps réel de Dbus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Dbus ni avec la mairie de Donostia / Saint-Sébastien. Les temps en direct sont une prévision de l’opérateur.',
            'dataPublished' => 'L’heure prévue et la position GPS de chaque bus.',
            'dataMethod' => 'La prévision de l’opérateur.',
            'dataLimits' => 'Aucune limite connue.',
            'attribution' => 'Données : Dbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Dbus',
        'title' => 'Dbus+ · Autobuses de Donostia en tiempo real',
        'description' => 'Consulta los próximos autobuses de Dbus en Donostia / San Sebastián en tiempo real, sus horarios por línea y parada y dónde va cada autobús en el mapa.',
    ],
    'attribution' => 'Datos: Dbus / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0)',

    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => true,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'vehicle',
        'alerts' => 'network',
        'alerts_detail' => true,
    ],

    'live' => ['trip-updates', 'vehicle-positions'],

    // Servicio reducido por el directo (Services\ReducedService): en las 6 paradas con más pasos (40 salidas de
    // cada una), de las de los próximos 20 min cuyo viaje ya ha salido, falta el 60 % o más durante 15 min (lo
    // normal no llega al 20 %).
    'reduced_service' => [
        'live' => [
            'sample_stops' => 6, 'rows_per_stop' => 40, 'window_seconds' => 1200,
            'min_expected' => 8, 'missing_share' => 0.6, 'confirm_seconds' => 900,
        ],
    ],

    // El directo trae el viaje del horario de cada autobús: se empareja por viaje.
    'gtfs_rt' => [
        'trip_updates_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/dbus/gtfsrt_dbus_trip_updates.pb',
        'vehicle_positions_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/dbus/gtfsrt_dbus_vehicle_positions.pb',
        'alerts_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/dbus/gtfsrt_dbus_alerts.pb',
        'matching' => 'trip',
        'cache_ttl_seconds' => 30,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 300,
        // Un retraso de más de 90 min es de otro viaje con ese número, aunque el feed diga que es de hoy: el viaje sale
        // sin dato. Hasta ahí sale tal cual (un bus urbano puede ir 46 u 80 min tarde de verdad).
        'max_feed_gap_seconds' => 90 * 60,
    ],

    // Silla de ruedas, para el planificador (build-packs): fleet y stops, all|some|unknown; gtfs, trust|ignore.
    // El GTFS (1 o 2) manda salvo con ignore, y esto nunca dice «no». Con unknown_stops_with_accessible_fleet = yes,
    // las paradas sin dato de una flota toda accesible cuentan como accesibles.
    'accessibility' => [
        'fleet' => 'all',
        'stops' => 'unknown',
        'gtfs' => 'trust',
        'unknown_stops_with_accessible_fleet' => 'yes',
        'source' => 'https://dbus.eus/es/autobuses-accesibles/',
        'checked' => '2026-11-15',
        'note' => 'Todos los autobuses son de piso bajo y llevan rampa; las paradas tienen guiado NaviLens. Sin dato '
            . 'oficial parada a parada: cuentan como accesibles con «Autobús accesible; parada sin confirmar».',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'flat',
        'gtfs' => true,
        'price' => '1.95',
        'prices' => ['1.95', '2.65'],
        'table' => [
            ['label' => 'night', 'price' => '2.65'],
        ],
        'cards' => ['Mugi', 'BAT', 'Barik'],
        'source' => 'https://dbus.eus/es/usuarios/tarifas-y-precios/',
        'checked' => '2026-12-17',
        'note' => 'Billete ocasional 1,95 € y nocturno 2,65 € (tarifas 2026 de Dbus y de Mugi). El GTFS coincide.',
    ],

    'gtfs' => [
        // Festivos de los que su GTFS no dice nada (sin calendar_dates o pasado su periodo), con el servicio
        // de domingo: los del calendario laboral (Build\Holidays) de toda Euskadi, del territorio y del
        // municipio; sin él, los que salen de las redes de respaldo.
        'holidays' => [
            'calendar' => 'euskadi', 'territory' => 'Gipuzkoa', 'municipality' => 'Donostia-San Sebastian',
            'fallback' => ['networks' => ['bilbobus', 'alavabus'], 'quorum' => 2],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/dbus/gtfs_dbus.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/dbus/gtfs_dbus.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        'feed_window' => true,
        'required' => false,
    ],
];
