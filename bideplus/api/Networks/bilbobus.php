<?php

// Bilbobus, los autobuses urbanos de Bilbao. Horario y directo (SIRI) del Consorcio de Transportes de Bizkaia, con el
// motor de Bizkaibus. Sus feeds llegan vacíos también en hora punta (3/11/2026): horario oficial hasta que traigan
// autobuses; entonces el motor los usa y la captura (cada 10 minutos) aprende sus tramos.
return [
    'slug' => 'bilbobus',
    'order' => 8,
    'db' => 'bilbobus',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-02',

    'brand' => [
        'icons' => 'icons-bilbobus',
        'theme_color' => '#C0362C',
        'title' => ['BILBOBUS', 'BILBAO'],
        'logomark' => '<img src="/icons-bilbobus/glyph.png" alt="Bilbobus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-bilbobus/icon-192.png" alt="Bilbobus+" aria-hidden="true">',
        'tile_color' => '#C0362C',
        'swatch_color' => '#C0362C',
        'palette' => [
            'bg' => '#f3efef',
            'border' => '#ded6d5',
            'primary' => '#C0362C',
            'primary-light' => '#e3a5a0',
            'primary-dark' => '#77211b',
            'primary-tint' => '#faefee',
            'text' => '#281f1f',
            'text-secondary' => '#685d5c',
            'backdrop' => 'rgba(19, 5, 4, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'name' => 'Bilbobus+',
            'tile' => 'Autobuses de Bilbao',
            'switcher' => 'Horarios de Bilbobus en Bilbao',
            'subtitle' => 'Horarios de Bilbobus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Bilbobus ni con el Ayuntamiento de Bilbao. Las llegadas se calculan con la posición GPS de cada autobús; sin datos del autobús, horario oficial.',
            'dataPublished' => 'La posición GPS de cada autobús, con cortes frecuentes.',
            'dataMethod' => 'El mismo algoritmo que Bizkaibus.',
            'dataLimits' => 'Cuando su feed llega vacío, horario oficial.',
        ],
        'eu' => [
            'name' => 'Bilbobus+',
            'tile' => 'Bilboko autobusak',
            'switcher' => 'Bilbobusen ordutegiak Bilbon',
            'subtitle' => 'Bilbobusen ordutegiak',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Bilbobusekin eta Bilboko Udalarekin loturarik gabea. Iritsierak autobus bakoitzaren GPS kokapenarekin kalkulatzen dira; autobusaren daturik gabe, ordutegi ofiziala.',
            'dataPublished' => 'Autobus bakoitzaren GPS kokapena, sarritan etenda.',
            'dataMethod' => 'Bizkaibusen algoritmo bera.',
            'dataLimits' => 'Jarioa hutsik datorrenean, ordutegi ofiziala.',
            'attribution' => 'Datuak: Bilbobus / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Bilbobus+',
            'tile' => 'Bilbao buses',
            'switcher' => 'Bilbobus timetables in Bilbao',
            'subtitle' => 'Bilbobus timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Bilbobus or with Bilbao City Council. Arrivals are calculated from the GPS position of every bus; without data from the bus, the official timetable.',
            'dataPublished' => 'The GPS position of every bus, with frequent outages.',
            'dataMethod' => 'The same algorithm as Bizkaibus.',
            'dataLimits' => 'When its feed comes empty, the official timetable.',
            'attribution' => 'Data: Bilbobus / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Bilbobus+',
            'tile' => 'Bus de Bilbao',
            'switcher' => 'Horaires de Bilbobus à Bilbao',
            'subtitle' => 'Horaires de Bilbobus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Bilbobus ni avec la mairie de Bilbao. Les arrivées sont calculées avec la position GPS de chaque bus ; sans données du bus, horaire officiel.',
            'dataPublished' => 'La position GPS de chaque bus, avec des coupures fréquentes.',
            'dataMethod' => 'Le même algorithme que Bizkaibus.',
            'dataLimits' => 'Quand son flux arrive vide, horaire officiel.',
            'attribution' => 'Données : Bilbobus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Bilbobus',
        'title' => 'Bilbobus+ · Horarios de los autobuses de Bilbao',
        'description' => 'Consulta los horarios de Bilbobus, los autobuses urbanos de Bilbao, por línea y parada, con el recorrido de cada línea en el mapa.',
    ],
    'attribution' => 'Datos: Bilbobus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',

    'features' => [
        // Publica los nombres en mayúsculas: en la app y en los buscadores van en formato título (Core\DisplayName).
        'title_case_names' => ['keep' => ['UPV', 'EHU', 'BBK', 'BEC', 'BBVA', 'CC', 'IMQ', 'IES', 'CIFP']],
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => true,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'vehicle',
        'alerts' => 'network',
        'alerts_detail' => true,
    ],

    'live' => ['vehicle-monitoring'],
    // El feed llega vacío a ratos aunque haya servicio: «Vigilar el directo» lo apunta como aviso, no como fallo.
    'live_often_empty' => true,
    'engine' => 'bilbobus',

    // Primero el de Open Data Euskadi, que se actualiza; el del CTB, de respaldo: no cambia desde el 03-10-2024 (un
    // fichero vacío que siempre responde, así que delante tapaba al otro). Avisos: el CTB no publica ninguno.
    'siri' => [
        'vehicle_monitoring_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/bilbobus/'
            . 'siri_bilbobus_vehicle_monitoring.xml',
        'vehicle_monitoring_fallback_url' => 'https://ctb-siri.s3.eu-south-2.amazonaws.com/'
            . 'bilbobus-vehicle-positions.xml',
        'cache_ttl_seconds' => 25,
        'http_timeout_seconds' => 8,
    ],

    // Silla de ruedas, para el planificador (build-packs): fleet y stops, all|some|unknown; gtfs, trust|ignore.
    // El GTFS (1 o 2) manda salvo con ignore, y esto nunca dice «no». Con unknown_stops_with_accessible_fleet = yes,
    // las paradas sin dato de una flota toda accesible cuentan como accesibles.
    'accessibility' => [
        'fleet' => 'unknown',
        'stops' => 'unknown',
        'gtfs' => 'trust',
        'unknown_stops_with_accessible_fleet' => 'no',
        'source' => null,
        'checked' => null,
        'note' => 'Su GTFS marca todas las paradas y todos los viajes como accesibles.',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'flat',
        'gtfs' => false,
        'price' => '1.90',
        'lines' => [
            'G1' => null, 'G2' => null, 'G3' => null, 'G4' => null, 'G5' => null, 'G6' => null, 'G7' => null,
            'G8' => null, 'BT' => null,
        ],
        'prices' => ['1.90'],
        'cards' => ['Barik'],
        'source' => 'https://www.ctb.eus/es/tarifas-bilbobus',
        'checked' => '2027-01-01',
        'note' => 'Ocasional 1,90 € desde el 1-1-2027 (Ayuntamiento de Bilbao, por Europa Press; la página de '
            . 'bilbao.eus no se deja leer y la del Consorcio aún tiene las de 2026). El GTFS dice 1,30, de antes de '
            . '2025. Los Gautxori (G) y el Bus Turístico, sin precio comprobado.',
    ],

    // El GTFS del CTB es la versión más reciente; el de Open Data Euskadi, la misma con un par de días de retraso.
    'gtfs' => [
        // Festivos de los que su GTFS no dice nada (sin calendar_dates o pasado su periodo), con el servicio
        // de domingo: los del calendario laboral (Build\Holidays) de toda Euskadi, del territorio y del
        // municipio; sin él, los que salen de las redes de respaldo.
        'holidays' => [
            'calendar' => 'euskadi', 'territory' => 'Bizkaia', 'municipality' => 'Bilbao',
            'fallback' => ['networks' => ['dbus', 'alavabus'], 'quorum' => 2],
        ],
        'source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/bilbobus.zip',
        'fallback_source' => 'https://opendata.euskadi.eus/transport/moveuskadi/bilbobus/gtfs_bilbobus.zip',
        'agency_id' => null,
        'stops' => 'generic',
        // Los rótulos llevan delante el tipo de horario: «PT-Semana / (PLAZA BIRIBILA)».
        'headsign_pattern' => '/\(([^)]+)\)\s*$/',
        'skip_geocode' => true,
        'feed_window' => true,
        'required' => false,
    ],
];
