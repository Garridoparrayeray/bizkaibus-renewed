<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=kbus.
return [
    'slug' => 'kbus',
    'order' => 18,
    'db' => 'kbus',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'ezkerraldea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-kbus',
        'theme_color' => '#189743',
        'title' => ['KBUS', 'BARAKALDO'],
        'logomark' => '<img src="/icons-kbus/glyph.png" alt="Kbus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-kbus/icon-192.png" alt="Kbus+" aria-hidden="true">',
        'tile_color' => '#189743',
        'swatch_color' => '#189743',
        'palette' => [
            'bg' => '#eef2f0',
            'border' => '#d4dcd7',
            // Más oscuro que el de la marca: con él, los textos pequeños no llegaban al 4,5:1 sobre el fondo.
            'primary' => '#147D38',
            'primary-light' => '#97d0aa',
            'primary-dark' => '#0f5e2a',
            'primary-tint' => '#edf7f0',
            'text' => '#1e2520',
            'text-secondary' => '#5a645e',
            'backdrop' => 'rgba(2, 15, 7, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'liveSource' => 'Kbus',
            'name' => 'Kbus+',
            'town' => 'Barakaldo',
            'tile' => 'Autobuses de Barakaldo',
            'switcher' => 'Horarios y tiempo real de Kbus en Barakaldo',
            'subtitle' => 'Horarios y tiempo real de Kbus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Kbus ni con el Ayuntamiento de Barakaldo. Los tiempos en directo son una previsión del operador.',
            'dataPublished' => 'La hora prevista de cada vehículo.',
            'dataMethod' => 'La previsión del operador.',
            'dataLimits' => 'Sin limitaciones conocidas.',
        ],
        'eu' => [
            'liveSource' => 'Kbusek',
            'name' => 'Kbus+',
            'town' => 'Barakaldo',
            'tile' => 'Barakaldoko autobusak',
            'switcher' => 'Kbusen ordutegiak eta denbora errealean Barakaldon',
            'subtitle' => 'Kbusen ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Kbusekin eta Barakaldoko Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.',
            'dataPublished' => 'Ibilgailu bakoitzaren aurreikusitako ordua.',
            'dataMethod' => 'Operadorearen aurreikuspena.',
            'dataLimits' => 'Ez dago muga ezagunik.',
            'attribution' => 'Datuak: Kbus / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Kbus',
            'name' => 'Kbus+',
            'town' => 'Barakaldo',
            'tile' => 'Barakaldo buses',
            'switcher' => 'Kbus timetables and real time in Barakaldo',
            'subtitle' => 'Kbus timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Kbus or with Barakaldo City Council. Live times are the operator\'s forecast.',
            'dataPublished' => 'The predicted time of each vehicle.',
            'dataMethod' => 'The operator\'s forecast.',
            'dataLimits' => 'No known limitations.',
            'attribution' => 'Data: Kbus / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Kbus',
            'name' => 'Kbus+',
            'town' => 'Barakaldo',
            'tile' => 'Bus de Barakaldo',
            'switcher' => 'Horaires et temps réel de Kbus à Barakaldo',
            'subtitle' => 'Horaires et temps réel de Kbus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Kbus ni avec la mairie de Barakaldo. Les temps en direct sont une prévision de l’opérateur.',
            'dataPublished' => 'L’heure prévue de chaque véhicule.',
            'dataMethod' => 'La prévision de l’opérateur.',
            'dataLimits' => 'Aucune limite connue.',
            'attribution' => 'Données : Kbus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Kbus',
        'title' => 'Kbus+ · Horarios y tiempo real de Kbus en Barakaldo | Bide+',
        'description' => 'Consulta los horarios de Kbus en Barakaldo y cuándo llega el próximo en tiempo real, por línea y parada, con el horario completo de cada línea.',
    ],
    'attribution' => 'Datos: Kbus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.06, 43.5, -3.22, -2.77],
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
        'trip_updates_url' => 'https://data.ctb.eus/saeopendata/kbus/FeedTripUpdates.pb',
        'vehicle_positions_url' => 'https://data.ctb.eus/saeopendata/kbus/FeedVehicles.pb',
        'alerts_url' => 'https://data.ctb.eus/saeopendata/kbus/FeedAlerts.pb',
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
        'kind' => 'flat',
        'gtfs' => false,
        'price' => '1.42',
        'prices' => ['1.42'],
        'cards' => ['Barik'],
        'source' => 'https://www.ctb.eus/es/otras-tarifas',
        'checked' => '2026-12-17',
        'note' => 'Billete ordinario 1,42 € (Consorcio de Transportes de Bizkaia). El GTFS no trae tarifas.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => 'Barakaldo',
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://data.ctb.eus/saeopendata/kbus/GTFS/kbus.zip',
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
