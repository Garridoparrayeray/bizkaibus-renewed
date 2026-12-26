<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera e inglés), el aviso de
// «disclaimer» y las funciones (features).
return [
    'slug' => 'txiktxak',
    'order' => 14,
    'db' => 'txiktxak',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-09',

    'brand' => [
        'icons' => 'icons-txiktxak',
        'theme_color' => '#268991',
        'title' => ['TXIK TXAK', ''],
        'logomark' => '<img src="/icons-txiktxak/glyph.png" alt="Txik Txak+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-txiktxak/icon-192.png" alt="Txik Txak+" aria-hidden="true">',
        'tile_color' => '#268991',
        'swatch_color' => '#268991',
        'palette' => [
            'bg' => '#eef4f4',
            'border' => '#d3e0e1',
            // Más oscuro que el de la marca: con él, los textos pequeños no llegaban al 4,5:1 sobre el fondo.
            'primary' => '#217980',
            'primary-light' => '#8cc7cc',
            'primary-dark' => '#14555b',
            'primary-tint' => '#e8f5f6',
            'text' => '#1c292a',
            'text-secondary' => '#586a6b',
            'backdrop' => 'rgba(0, 20, 22, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'liveSource' => 'el Syndicat des Mobilités Pays Basque-Adour',
            'name' => 'Txik Txak+',
            'tile' => 'Autobuses de Iparralde',
            'switcher' => 'Horarios y tiempo real de los autobuses de Iparralde',
            'subtitle' => 'Horarios y tiempo real',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Syndicat des Mobilités Pays Basque-Adour. Los tiempos en directo son una previsión del operador.',
            'dataPublished' => 'La hora prevista de cada autobús en cada parada, sin su posición.',
            'dataMethod' => 'La previsión del operador.',
            'dataLimits' => 'Sin posición GPS: no se ve por dónde va el autobús.',
        ],
        'eu' => [
            'liveSource' => 'Syndicat des Mobilités Pays Basque-Adour erakundeak',
            'name' => 'Txik Txak+',
            'tile' => 'Iparraldeko autobusak',
            'switcher' => 'Iparraldeko autobusen ordutegiak eta denbora errealean',
            'subtitle' => 'Ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Syndicat des Mobilités Pays Basque-Adour erakundearekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.',
            'dataPublished' => 'Autobus bakoitzaren aurreikusitako ordua geltoki bakoitzean, kokapenik gabe.',
            'dataMethod' => 'Operadorearen aurreikuspena.',
            'dataLimits' => 'GPS kokapenik gabe: ezin da ikusi autobusa non doan.',
            'attribution' => 'Datuak: Syndicat des Mobilités Pays Basque-Adour, transport.data.gouv.fr-en bidez (Open Database License, ODbL 1.0)',
        ],
        'en' => [
            'liveSource' => 'the Syndicat des Mobilités Pays Basque-Adour',
            'name' => 'Txik Txak+',
            'tile' => 'Buses in the Northern Basque Country',
            'switcher' => 'Timetables and real time for buses in the Northern Basque Country',
            'subtitle' => 'Timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Syndicat des Mobilités Pays Basque-Adour. Live times are the operator\'s forecast.',
            'dataPublished' => 'The predicted time of each bus at each stop, without its position.',
            'dataMethod' => 'The operator\'s forecast.',
            'dataLimits' => 'No GPS position: you cannot see where the bus is.',
            'attribution' => 'Data: Syndicat des Mobilités Pays Basque-Adour, via transport.data.gouv.fr (Open Database License, ODbL 1.0)',
        ],
        'fr' => [
            'liveSource' => 'le Syndicat des Mobilités Pays Basque-Adour',
            'name' => 'Txik Txak+',
            'tile' => 'Bus d’Iparralde',
            'switcher' => 'Horaires et temps réel des bus d’Iparralde',
            'subtitle' => 'Horaires et temps réel',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec le Syndicat des Mobilités Pays Basque-Adour. Les temps en direct sont une prévision de l’opérateur.',
            'dataPublished' => 'L’heure prévue de chaque bus à chaque arrêt, sans sa position.',
            'dataMethod' => 'La prévision de l’opérateur.',
            'dataLimits' => 'Sans position GPS : on ne voit pas où se trouve le bus.',
            'attribution' => 'Données : Syndicat des Mobilités Pays Basque-Adour, via transport.data.gouv.fr (Open Database License, ODbL 1.0)',
        ],
    ],

    'seo' => [
        // Una red de Iparralde: la versión en francés es la de quien no habla ninguno de los cuatro (x-default).
        'default_lang' => 'fr',
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Pyrénées-Atlantiques',
        'country' => 'FR',
        'operator' => 'Txik Txak',
        'title' => 'Txik Txak+ · Horarios de los autobuses de Iparralde',
        'description' => 'Horarios y tiempo real de los autobuses Txik Txak de Iparralde (Baiona, Angelu, Biarritz y la costa vasca) por línea y por parada.',
    ],
    'attribution' => 'Datos: Syndicat des Mobilités Pays Basque-Adour, vía transport.data.gouv.fr (Open Database License, ODbL 1.0)',

    // Para la prueba de integridad: la zona de sus paradas y, si hace falta, lo que dura como mucho un viaje.
    'checks' => ['bounds' => [42.9, 43.8, -1.9, -0.7]],

    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => false,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'vehicle',
        'alerts' => 'network',
        'alerts_detail' => true,
    ],

    'live' => ['trip-updates'],

    // Servicio reducido por el directo (Services\ReducedService): en las 6 paradas con más pasos (40 salidas de
    // cada una), de las de los próximos 20 min cuyo viaje ya ha salido, falta el 60 % o más durante 15 min (lo
    // normal no llega al 20 %).
    'reduced_service' => [
        'live' => [
            'sample_stops' => 6, 'rows_per_stop' => 40, 'window_seconds' => 1200,
            'min_expected' => 8, 'missing_share' => 0.6, 'confirm_seconds' => 900,
        ],
    ],

    'gtfs_rt' => [
        // Sin posiciones publicadas: cuando las haya, su dirección va aquí y 'vehicle-positions' se añade a live.
        'vehicle_positions_url' => null,
        'trip_updates_url' => 'https://www.data.gouv.fr/api/1/datasets/r/a228fac6-b0ab-44f5-b2e8-a6e47b9c1b98',
        'alerts_url' => 'https://www.data.gouv.fr/api/1/datasets/r/29c3470e-5846-42d2-a9d6-e1168287143e',
        'matching' => 'trip',
        // El feed sigue dando las paradas por las que el bus ya ha pasado: la siguiente es la primera con hora por venir.
        'keeps_passed_stops' => true,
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
        'note' => 'La web y el GTFS no casan: el GTFS marca la mayoría de los viajes como no accesibles y la web '
            . 'del operador dice otra cosa. Se respeta el GTFS hasta aclararlo.',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'flat',
        'gtfs' => false,
        'price' => '1.40',
        'transfer_minutes' => 90,
        'prices' => ['1.40'],
        'cards' => ['Pass Liberté'],
        'source' => 'https://www.txiktxak.fr/titres-et-tarifs/titres-occasionnels/',
        'checked' => '2026-12-17',
        'note' => 'Ticket 1 voyage, 1,40 €: vale 1 h 30 desde que se valida, con transbordos, salvo para volver '
            . 'por la misma línea.',
    ],

    'gtfs' => [
        'source' => 'https://www.data.gouv.fr/api/1/datasets/r/a6c39f5b-9e05-4dc6-be13-f2620ff73216',
        // Respaldo: el fichero del productor, al que redirige data.gouv.fr: el feed de Mecatran, con la clave pública
        // que publica el propio data.gouv.fr. Igual byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://app.mecatran.com/utw/ws/gtfsfeed/static/txiktxak?apiKey=0f64273f070b7d4621002040646e180d374e5373',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        // Cada viaje, con las fechas exactas del periodo que publica el operador (y una comprobación contra el GTFS).
        'feed_window' => true,
        'required' => false,
    ],
];
