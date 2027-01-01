<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera e inglés), el aviso de
// «disclaimer» y las funciones (features).
return [
    'slug' => 'villavesas',
    'order' => 16,
    'db' => 'villavesas',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-09',

    'brand' => [
        'icons' => 'icons-villavesas',
        'theme_color' => '#006634',
        'title' => ['VILLAVESAS', ''],
        'logomark' => '<img src="/icons-villavesas/glyph.png" alt="Villavesas+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-villavesas/icon-192.png" alt="Villavesas+" aria-hidden="true">',
        'tile_color' => '#006634',
        'swatch_color' => '#006634',
        'palette' => [
            'bg' => '#eef1ef',
            'border' => '#d3d9d6',
            'primary' => '#006634',
            'primary-light' => '#8cbaa4',
            'primary-dark' => '#003f20',
            'primary-tint' => '#ebf3ef',
            'text' => '#1c221f',
            'text-secondary' => '#58605c',
            'backdrop' => 'rgba(0, 10, 5, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'name' => 'Villavesas+',
            'tile' => 'Autobuses de Pamplona',
            'switcher' => 'Horarios de las villavesas de la Comarca de Pamplona',
            'subtitle' => 'Horarios de la Comarca de Pamplona',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Mancomunidad de la Comarca de Pamplona (TCC). Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Villavesas+',
            'tile' => 'Iruñeko autobusak',
            'switcher' => 'Iruñerriko billabesen ordutegiak',
            'subtitle' => 'Iruñerriko ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Mancomunidad de la Comarca de Pamplona (TCC) erakundearekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Mancomunidad de la Comarca de Pamplona (TCC), Garraio Multimodalaren Sarbide Puntu Nazionalaren bidez (Garraio eta Mugikortasun Jasangarriaren Ministerioaren datu irekien lizentzia)',
        ],
        'en' => [
            'name' => 'Villavesas+',
            'tile' => 'Pamplona buses',
            'switcher' => 'Timetables for the Pamplona area buses',
            'subtitle' => 'Pamplona area timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Mancomunidad de la Comarca de Pamplona (TCC). Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Mancomunidad de la Comarca de Pamplona (TCC), via the Spanish National Access Point for Multimodal Transport (Open Data Licence of the Ministry of Transport and Sustainable Mobility)',
        ],
        'fr' => [
            'name' => 'Villavesas+',
            'tile' => 'Bus de Pampelune',
            'switcher' => 'Horaires des villavesas de l’agglomération de Pampelune',
            'subtitle' => 'Horaires de l’agglomération de Pampelune',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec la Mancomunidad de la Comarca de Pamplona (TCC). Horaire théorique officiel : il ne reflète ni les retards ni les suppressions.',
            'dataPublished' => 'Seulement son horaire.',
            'dataMethod' => 'Horaire officiel.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Mancomunidad de la Comarca de Pamplona (TCC), via le Point d’accès national espagnol aux données de transport multimodal (licence de données ouvertes du ministère des Transports et de la Mobilité durable)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Navarra',
        'country' => 'ES',
        'operator' => 'Villavesas',
        'title' => 'Villavesas+ · Horarios de las villavesas de Pamplona',
        'description' => 'Horarios de las villavesas de la Comarca de Pamplona / Iruñerria por línea y parada, con las próximas salidas y el recorrido de cada línea.',
    ],
    'attribution' => 'Datos: Mancomunidad de la Comarca de Pamplona (TCC), vía el Punto de Acceso Nacional de Transporte Multimodal (Licencia de datos abiertos del Ministerio de Transportes y Movilidad Sostenible)',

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
        // Un retraso de más de 90 min es de otro viaje con ese número, aunque el feed diga que es de hoy: el viaje sale
        // sin dato. Hasta ahí sale tal cual (un bus urbano puede ir 46 u 80 min tarde de verdad).
        'max_feed_gap_seconds' => 90 * 60,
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
        'kind' => 'flat',
        'gtfs' => false,
        'price' => '1.75',
        'prices' => ['1.75'],
        'cards' => [],
        'source' => 'https://www.pamplona.es/node/80040',
        'checked' => '2027-01-01',
        'note' => 'Billete sencillo en metálico 1,75 € desde el 1-1-2027 (Mancomunidad de la Comarca de Pamplona, '
            . 'por la prensa); del 6 al 14 de julio (San Fermín), 2,05 €. Fuera del planificador.',
    ],

    'gtfs' => [
        'source' => 'https://nap.transportes.gob.es/api/Fichero/download/1177',
        'fallback_source' => null,
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        // Cada viaje, con las fechas exactas del periodo que publica el operador (y una comprobación contra el GTFS).
        'feed_window' => true,
        'required' => false,
    ],
];
