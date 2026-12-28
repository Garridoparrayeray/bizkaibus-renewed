<?php

// Tuvisa, los autobuses urbanos de Vitoria-Gasteiz. Horario y directo de Open Data Euskadi (Moveuskadi): el retraso de
// cada autobús, sus incidencias y dónde va cada uno.
return [
    'slug' => 'tuvisa',
    'order' => 9,
    'db' => 'tuvisa',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-02',

    'brand' => [
        'icons' => 'icons-tuvisa',
        'theme_color' => '#00755B',
        'title' => ['TUVISA', 'VITORIA-GASTEIZ'],
        'logomark' => '<img src="/icons-tuvisa/glyph.png" alt="Tuvisa+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-tuvisa/icon-192.png" alt="Tuvisa+" aria-hidden="true">',
        'tile_color' => '#00755B',
        'swatch_color' => '#00755B',
        'palette' => [
            'bg' => '#eef1f0',
            'border' => '#d3dad8',
            'primary' => '#00755B',
            'primary-light' => '#8cc1b5',
            'primary-dark' => '#004938',
            'primary-tint' => '#ebf4f2',
            'text' => '#1c2322',
            'text-secondary' => '#586260',
            'backdrop' => 'rgba(0, 12, 9, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'liveSource' => 'Tuvisa',
            'name' => 'Tuvisa+',
            'tile' => 'Autobuses de Vitoria-Gasteiz',
            'switcher' => 'Horarios y tiempo real de Tuvisa en Vitoria-Gasteiz',
            'subtitle' => 'Horarios y tiempo real de Tuvisa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Tuvisa ni con el Ayuntamiento de Vitoria-Gasteiz. Los tiempos en directo son una previsión del operador.',
            'dataPublished' => 'La hora prevista y la posición GPS de cada autobús.',
            'dataMethod' => 'La previsión del operador.',
            'dataLimits' => 'Sin limitaciones conocidas.',
        ],
        'eu' => [
            'liveSource' => 'Tuvisak',
            'name' => 'Tuvisa+',
            'tile' => 'Gasteizko autobusak',
            'switcher' => 'Tuvisaren ordutegiak eta denbora errealean Gasteizen',
            'subtitle' => 'Tuvisaren ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Tuvisarekin eta Vitoria-Gasteizko Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.',
            'dataPublished' => 'Autobus bakoitzaren aurreikusitako ordua eta GPS kokapena.',
            'dataMethod' => 'Operadorearen aurreikuspena.',
            'dataLimits' => 'Ez dago muga ezagunik.',
            'attribution' => 'Datuak: Tuvisa / Open Data Euskadi, Moveuskadiren bidez (CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Tuvisa',
            'name' => 'Tuvisa+',
            'tile' => 'Vitoria-Gasteiz buses',
            'switcher' => 'Tuvisa timetables and real time in Vitoria-Gasteiz',
            'subtitle' => 'Tuvisa timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Tuvisa or with Vitoria-Gasteiz City Council. Live times are the operator\'s forecast.',
            'dataPublished' => 'The predicted time and GPS position of every bus.',
            'dataMethod' => 'The operator\'s forecast.',
            'dataLimits' => 'No known limitations.',
            'attribution' => 'Data: Tuvisa / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Tuvisa',
            'name' => 'Tuvisa+',
            'tile' => 'Bus de Vitoria-Gasteiz',
            'switcher' => 'Horaires et temps réel de Tuvisa à Vitoria-Gasteiz',
            'subtitle' => 'Horaires et temps réel de Tuvisa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Tuvisa ni avec la mairie de Vitoria-Gasteiz. Les temps en direct sont une prévision de l’opérateur.',
            'dataPublished' => 'L’heure prévue et la position GPS de chaque bus.',
            'dataMethod' => 'La prévision de l’opérateur.',
            'dataLimits' => 'Aucune limite connue.',
            'attribution' => 'Données : Tuvisa / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Araba/Álava',
        'country' => 'ES',
        'operator' => 'Tuvisa',
        'title' => 'Tuvisa+ · Autobuses de Vitoria-Gasteiz en tiempo real',
        'description' => 'Próximos autobuses de Tuvisa en Vitoria-Gasteiz en tiempo real, con los horarios de cada línea y parada y dónde va cada autobús en el mapa.',
    ],
    'attribution' => 'Datos: Tuvisa / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0)',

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
        'trip_updates_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/tuvisa/gtfsrt_tuvisa_trip_updates.pb',
        'vehicle_positions_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/tuvisa/gtfsrt_tuvisa_vehicle_positions.pb',
        'alerts_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/tuvisa/gtfsrt_tuvisa_alerts.pb',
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
        'source' =>
            'https://www.vitoria-gasteiz.org/wb021/was/contenidoAction.do?idioma=es&uid=u18e83a19_15c2f36bc17__7f1f',
        'checked' => '2026-11-15',
        'note' => 'El 100 % de los autobuses son accesibles y llevan rampa; las marquesinas se mejoran con plataformas '
            . 'de acceso (nota de prensa del 21-07-2025). Sin dato parada a parada: cuentan como accesibles con '
            . '«Autobús accesible; parada sin confirmar».',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'flat',
        'gtfs' => true,
        'price' => '1.40',
        // La 11 (Zabalgana-Lakua) es diurna y el GTFS no trae su regla.
        'lines' => ['11' => '1.40'],
        'prices' => ['1.40', '1.85'],
        'table' => [
            ['label' => 'night', 'price' => '1.85'],
        ],
        'cards' => ['BAT', 'Barik', 'Mugi'],
        'source' => 'https://www.vitoria-gasteiz.org/wb021/was/contenidoAction.do?idioma=es&uid=5ba1b04d_11cdab178fb__7fb8',
        'checked' => '2026-12-17',
        'note' => 'Billete 1,40 € y Gautxori (noche) 1,85 € (Ayuntamiento de Vitoria-Gasteiz, 29-12-2025). El GTFS '
            . 'coincide; las especiales nocturnas (N) no tienen regla: sin precio.',
    ],

    'gtfs' => [
        // Festivos de los que su GTFS no dice nada (sin calendar_dates o pasado su periodo), con el servicio
        // de domingo: los del calendario laboral (Build\Holidays) de toda Euskadi, del territorio y del
        // municipio; sin él, los que salen de las redes de respaldo.
        'holidays' => [
            'calendar' => 'euskadi', 'territory' => 'Álava - Araba', 'municipality' => 'Vitoria-Gasteiz',
            'fallback' => ['networks' => ['dbus', 'bilbobus', 'alavabus'], 'quorum' => 2],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/tuvisa/gtfs_tuvisa.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/tuvisa/gtfs_tuvisa.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        'feed_window' => true,
        'required' => false,
    ],
];
