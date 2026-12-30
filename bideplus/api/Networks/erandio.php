<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=erandio.
return [
    'slug' => 'erandio',
    'order' => 19,
    'db' => 'erandio',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'eskuinaldea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-erandio',
        'theme_color' => '#AC3D3E',
        'title' => ['ERANDIO', ''],
        'logomark' => '<img src="/icons-erandio/glyph.png" alt="Erandio+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-erandio/icon-192.png" alt="Erandio+" aria-hidden="true">',
        'tile_color' => '#AC3D3E',
        'swatch_color' => '#AC3D3E',
        'palette' => [
            'bg' => '#f3eff0',
            'border' => '#ddd6d6',
            'primary' => '#AC3D3E',
            'primary-light' => '#daa8a8',
            'primary-dark' => '#6b2626',
            'primary-tint' => '#f8eff0',
            'text' => '#272020',
            'text-secondary' => '#665d5d',
            'backdrop' => 'rgba(17, 6, 6, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'liveSource' => 'Erandio Busa',
            'name' => 'Erandio+',
            'town' => 'Erandio',
            'tile' => 'Autobuses de Erandio',
            'switcher' => 'Horarios y tiempo real de Erandio Busa en Erandio',
            'subtitle' => 'Horarios y tiempo real de Erandio Busa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Erandio Busa ni con el Ayuntamiento de Erandio. Los tiempos en directo son una previsión del operador.',
            'dataPublished' => 'La hora prevista de cada vehículo.',
            'dataMethod' => 'La previsión del operador.',
            'dataLimits' => 'Sin limitaciones conocidas.',
        ],
        'eu' => [
            'liveSource' => 'Erandio Busak',
            'name' => 'Erandio+',
            'town' => 'Erandio',
            'tile' => 'Erandioko autobusak',
            'switcher' => 'Erandio Busaren ordutegiak eta denbora errealean Erandion',
            'subtitle' => 'Erandio Busaren ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Erandio Busarekin eta Erandioko Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.',
            'dataPublished' => 'Ibilgailu bakoitzaren aurreikusitako ordua.',
            'dataMethod' => 'Operadorearen aurreikuspena.',
            'dataLimits' => 'Ez dago muga ezagunik.',
            'attribution' => 'Datuak: Erandio Busa / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Erandio Busa',
            'name' => 'Erandio+',
            'town' => 'Erandio',
            'tile' => 'Erandio buses',
            'switcher' => 'Erandio Busa timetables and real time in Erandio',
            'subtitle' => 'Erandio Busa timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Erandio Busa or with Erandio City Council. Live times are the operator\'s forecast.',
            'dataPublished' => 'The predicted time of each vehicle.',
            'dataMethod' => 'The operator\'s forecast.',
            'dataLimits' => 'No known limitations.',
            'attribution' => 'Data: Erandio Busa / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Erandio Busa',
            'name' => 'Erandio+',
            'town' => 'Erandio',
            'tile' => 'Bus d’Erandio',
            'switcher' => 'Horaires et temps réel d’Erandio Busa à Erandio',
            'subtitle' => 'Horaires et temps réel d’Erandio Busa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Erandio Busa ni avec la mairie d’Erandio. Les temps en direct sont une prévision de l’opérateur.',
            'dataPublished' => 'L’heure prévue de chaque véhicule.',
            'dataMethod' => 'La prévision de l’opérateur.',
            'dataLimits' => 'Aucune limite connue.',
            'attribution' => 'Données : Erandio Busa / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Erandio Busa',
        'title' => 'Erandio+ · Horarios y tiempo real de Erandio Busa en Erandio',
        'description' => 'Consulta los horarios de Erandio Busa en Erandio y cuándo llega el próximo en tiempo real, por línea y parada, con el horario completo de cada línea.',
    ],
    'attribution' => 'Datos: Erandio Busa / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.09, 43.54, -3.19, -2.74],
    ],
    'features' => [
        // El operador escribe todo en mayúsculas («ENEKURI»): en formato título, menos las siglas.
        'title_case_names' => ['keep' => ['UPV', 'EHU', 'BEC', 'CC', 'IES', 'CIFP']],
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
    // Servicio reducido por el directo (Services\ReducedService), con los valores de tuvisa.php: allí se explican.
    'reduced_service' => [
        'live' => [
            'sample_stops' => 6,
            'rows_per_stop' => 40,
            'window_seconds' => 1200,
            'min_expected' => 8,
            'missing_share' => 0.6,
            'confirm_seconds' => 900,
        ],
    ],
    // gtfs_rt.platform_matching (por andén y destino, como metro.php) solo si los viajes del feed no son los del
    // horario: lo avisa la validación; --platform-matching lo copia.
    'gtfs_rt' => [
        'trip_updates_url' => 'https://data.ctb.eus/saeopendata/erandiobusa/FeedTripUpdates.pb',
        'vehicle_positions_url' => 'https://data.ctb.eus/saeopendata/erandiobusa/FeedVehicles.pb',
        'alerts_url' => 'https://data.ctb.eus/saeopendata/erandiobusa/FeedAlerts.pb',
        'matching' => 'trip',
        // CTB deja en el feed paradas por las que el bus ya ha pasado: la siguiente es la primera con hora por venir.
        'keeps_passed_stops' => true,
        'cache_ttl_seconds' => 30,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 300,
        // Un viaje con las horas de otro no es creíble: sale sin dato (como Dbus, Tuvisa y Txik Txak).
        'max_feed_gap_seconds' => 90 * 60,
        // Más adelantado que esto, el autobús lleva el número de otro viaje (Services\SwappedTrips).
        'max_early_seconds' => 30 * 60,
        // Unas horas que no cuadran con dónde está el autobús no valen: va con su GPS (Services\PositionCheck).
        'check_positions' => true,
    ],
    // Silla de ruedas, para el planificador (build-packs): fleet y stops, all|some|unknown; gtfs, trust|ignore. El
    // GTFS (1 o 2) manda salvo con ignore, y esto nunca dice «no». Con unknown_stops_with_accessible_fleet = yes,
    // las paradas sin dato de una flota toda accesible cuentan como accesibles.
    'accessibility' => [
        'fleet' => 'unknown',
        'stops' => 'unknown',
        'gtfs' => 'trust',
        'unknown_stops_with_accessible_fleet' => 'no',
        'source' => null,
        'checked' => null,
        'note' => 'Sin fuente oficial comprobada: vale lo que diga el GTFS.',
    ],
    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'od',
        'gtfs' => false,
        'prices' => ['0.66', '0.78', '0.99', '1.25'],
        'cards' => ['Barik'],
        'source' => 'https://www.ctb.eus/es/otras-tarifas',
        'checked' => '2026-12-17',
        'note' => 'Billete ordinario de 0,66 a 1,25 € según el tramo (tarifas 1 a 4, Consorcio de Transportes de '
            . 'Bizkaia). El GTFS no dice qué tarifa es cada viaje: en el planificador, sin precio.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => 'Erandio',
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://data.ctb.eus/saeopendata/erandiobusa/GTFS/erandiobusa.zip',
        // Respaldo: la copia de Open Data Euskadi (Moveuskadi), por si el SAE del CTB no responde.
        // Sin respaldo: la copia de MoveUskadi (y la del CTB en S3) es otro GTFS, más viejo y con otros ids de paradas,
        // líneas y viajes (comprobado el 10-12-2026): rompería favoritos y enlaces. Si la fuente falla, queda la de ayer.
        'fallback_source' => null,
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
