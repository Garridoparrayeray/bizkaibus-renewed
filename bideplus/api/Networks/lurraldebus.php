<?php

return [
    'slug' => 'lurraldebus',
    'order' => 5,
    'db' => 'lurraldebus',
    'kind' => 'bus',

    'brand' => [
        'icons' => 'icons-lurraldebus',
        'theme_color' => '#2A9AB2',
        'title' => ['LURRALDEBUS', ''],
        'logomark' => '<img src="/icons-lurraldebus/glyph.png" alt="Lurraldebus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-lurraldebus/icon-192.png" alt="Lurraldebus+" aria-hidden="true">',
        // Colores (scripts/build-networks-css.php los pasa a css/style-networks.css): la ficha del menú, el cuadradito de
        // Bide+ y la paleta de la app. Sin paleta ni cuadradito, los de Bide+ (verde).
        'tile_color' => '#2A9AB2',
        'swatch_color' => '#2A9AB2',
        'palette' => [
            'bg' => '#f3f8f9',
            'border' => '#d4e6ea',
            'primary' => '#1E7C95',
            'primary-light' => '#8DC63F',
            'primary-dark' => '#145A6C',
            'primary-tint' => '#E2F2F5',
            'text' => '#152230',
            'text-secondary' => '#556372',
            'backdrop' => 'rgba(8, 16, 26, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'name' => 'Lurraldebus+',
            'tile' => 'Autobuses de Gipuzkoa',
            'switcher' => 'Horarios de Lurraldebus en Gipuzkoa',
            'subtitle' => 'Horarios de Lurraldebus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Lurraldebus ni con la Diputación Foral de Gipuzkoa. Las llegadas se calculan con la posición GPS de cada autobús; sin datos del autobús, horario oficial.',
            'dataPublished' => 'La posición GPS de cada autobús de sus 8 operadores, aunque a menudo llega vacía.',
            'dataMethod' => 'El mismo algoritmo que Bizkaibus.',
            'dataLimits' => 'Cuando su feed llega vacío, horario oficial.',
        ],
        'eu' => [
            'name' => 'Lurraldebus+',
            'tile' => 'Gipuzkoako autobusak',
            'switcher' => 'Lurraldebusen ordutegiak Gipuzkoan',
            'subtitle' => 'Lurraldebusen ordutegiak',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Lurraldebusekin eta Gipuzkoako Foru Aldundiarekin loturarik gabea. Iritsierak autobus bakoitzaren GPS kokapenarekin kalkulatzen dira; autobusaren daturik gabe, ordutegi ofiziala.',
            'dataPublished' => 'Autobus bakoitzaren GPS kokapena bere 8 operadoreetan, nahiz eta askotan hutsik iritsi.',
            'dataMethod' => 'Bizkaibusen algoritmo bera.',
            'dataLimits' => 'Jarioa hutsik datorrenean, ordutegi ofiziala.',
            'attribution' => 'Datuak: Lurraldebus / Gipuzkoako Foru Aldundia, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Lurraldebus+',
            'tile' => 'Gipuzkoa buses',
            'switcher' => 'Lurraldebus timetables in Gipuzkoa',
            'subtitle' => 'Lurraldebus timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Lurraldebus or with the Provincial Council of Gipuzkoa. Arrivals are calculated from the GPS position of every bus; without data from the bus, the official timetable.',
            'dataPublished' => 'The GPS position of every bus for its 8 operators, although it often comes empty.',
            'dataMethod' => 'The same algorithm as Bizkaibus.',
            'dataLimits' => 'When its feed comes empty, the official timetable.',
            'attribution' => 'Data: Lurraldebus / Provincial Council of Gipuzkoa, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Lurraldebus+',
            'tile' => 'Bus du Gipuzkoa',
            'switcher' => 'Horaires de Lurraldebus au Gipuzkoa',
            'subtitle' => 'Horaires de Lurraldebus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Lurraldebus ni avec la Députation forale du Gipuzkoa. Les arrivées sont calculées avec la position GPS de chaque bus ; sans données du bus, horaire officiel.',
            'dataPublished' => 'La position GPS de chaque bus de ses 8 opérateurs, même si elle arrive souvent vide.',
            'dataMethod' => 'Le même algorithme que Bizkaibus.',
            'dataLimits' => 'Quand son flux arrive vide, horaire officiel.',
            'attribution' => 'Données : Lurraldebus / Députation forale du Gipuzkoa, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Lurraldebus',
        'title' => 'Lurraldebus+ · Horarios de los autobuses de Gipuzkoa',
        'description' => 'Consulta los horarios de Lurraldebus en Gipuzkoa por línea y parada: Ekialdebus, Gipuzkoana, Goierrialdea, Pesa, TBH, Tolosaldea y Euskotren bus.',
    ],
    'attribution' => 'Datos: Lurraldebus / Diputación Foral de Gipuzkoa, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)',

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

    // Motor propio en engine/lurraldebus, que hereda el de Bizkaibus. Los feeds de los operadores llegan vacíos
    // (9/11/2026, los 8): mientras tanto la app enseña el horario oficial y el mapa no dice que siga a nadie.
    'live' => ['vehicle-monitoring'],
    // El feed llega vacío a ratos aunque haya servicio: «Vigilar el directo» lo apunta como aviso, no como fallo.
    'live_often_empty' => true,
    'engine' => 'lurraldebus',

    'siri' => [
        'vehicle_monitoring_urls' => [
            'ekialdebus' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/ekialdebus/siri_ekialdebus_vehicle_monitoring.xml',
            'goierrialdea' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/goierrialdea/siri_goierrialdea_vehicle_monitoring.xml',
            'gipuzkoana' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/guipuzkoana/siri_guipuzkoana_vehicle_monitoring.xml',
            'pesa' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/pesa/siri_pesa_vehicle_monitoring.xml',
            'tbh' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tbh/siri_tbh_vehicle_monitoring.xml',
            'euskotrenbus' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/euskotren_bus/siri_euskobus_vehicle_monitoring.xml',
            'tolosaldea' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tolosaldea/siri_tolosaldea_vehicle_monitoring.xml',
            'tolosa' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tolosa/siri_tolosa_vehicle_monitoring.xml',
        ],
        // Por operador, como los ids de sus líneas en la base («pesa:…»): sus avisos llevan el operador en la línea.
        'alerts_urls' => [
            'ekialdebus' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/ekialdebus/siri_ekialdebus_situation_exchange.xml',
            'goierrialdea' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/goierrialdea/siri_goierrialdea_situation_exchange.xml',
            'gipuzkoana' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/guipuzkoana/siri_guipuzkoana_situation_exchange.xml',
            'pesa' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/pesa/siri_pesa_situation_exchange.xml',
            'tbh' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tbh/siri_tbh_situation_exchange.xml',
            'euskotrenbus' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/euskotren_bus/siri_euskobus_situation_exchange.xml',
            'tolosaldea' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tolosaldea/siri_tolosaldea_situation_exchange.xml',
            'tolosa' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tolosa/siri_tolosa_situation_exchange.xml',
        ],
        'cache_ttl_seconds' => 25,
        'http_timeout_seconds' => 4,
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
        'note' => 'Sin fuente oficial comprobada: vale lo que diga el GTFS.',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'zones',
        'gtfs' => false,
        'prices' => ['1.45', '1.95', '2.90', '5.40', '7.90', '10.25', '13.65'],
        'cards' => ['Mugi'],
        'source' => 'https://www.mugi.eus/index.php/es/tarjetas/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Tarifa de la ATTG (Mugi) por saltos de zona: de 1,95 € sin salto a 13,65 € con 5; el urbano de '
            . 'Tolosa, 1,45 €. El GTFS no trae las zonas: en el planificador, sin precio.',
    ],

    // Un GTFS por operador; build-database.php los junta (ver mergeGtfsZips).
    'gtfs' => [
        // Tramos con el tiempo inflado en el GTFS (850 m en 16 minutos): se acortan (Gtfs::withoutInflatedSegments).
        'repair_slow_segments' => true,
        // Festivos de los que su GTFS no dice nada (sin calendar_dates o pasado su periodo), con el servicio
        // de domingo: los del calendario laboral (Build\Holidays) de toda Euskadi, del territorio y del
        // municipio; sin él, los que salen de las redes de respaldo.
        'holidays' => [
            'calendar' => 'euskadi', 'territory' => 'Gipuzkoa', 'municipality' => null,
            'fallback' => ['networks' => ['dbus', 'bilbobus', 'alavabus'], 'quorum' => 2],
        ],
        // Los operadores comparten la numeración de paradas, salvo los urbanos de Tolosa: sus ids chocan con paradas
        // de Donostia y Pasaia (el 1004 es Pasai San Pedro) y van con su clave delante (tolosa:1004).
        'own_stop_ids' => ['tolosa'],
        'sources' => [
            'ekialdebus' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/ekialdebus/gtfs_ekialdebus.zip',
            'euskotrenbus' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/euskotren_bus/gtfs_euskotren_bus.zip',
            'goierrialdea' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/goierrialdea/gtfs_goierrialdea.zip',
            'gipuzkoana' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/guipuzkoana/gtfs_guipuzkoana.zip',
            'pesa' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/pesa/gtfs_pesa.zip',
            'tbh' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tbh/gtfs_tbh.zip',
            'tolosaldea' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tolosaldea/gtfs_tolosaldea.zip',
            // El autobús urbano de Tolosa (Hiribusa), también de Lurraldebus.
            'tolosa' => 'https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/tolosa/gtfs_tolosa.zip',
        ],
        // Respaldo de cada una: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_sources' => [
            'ekialdebus' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/ekialdebus/gtfs_ekialdebus.zip',
            'euskotrenbus' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/euskotren_bus/gtfs_euskotren_bus.zip',
            'goierrialdea' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/goierrialdea/gtfs_goierrialdea.zip',
            'gipuzkoana' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/guipuzkoana/gtfs_guipuzkoana.zip',
            'pesa' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/pesa/gtfs_pesa.zip',
            'tbh' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/tbh/gtfs_tbh.zip',
            'tolosaldea' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/tolosaldea/gtfs_tolosaldea.zip',
            'tolosa' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/lurraldebus/tolosa/gtfs_tolosa.zip',
        ],
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        'required' => false,
    ],
];
