<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=hernani.
return [
    'slug' => 'hernani',
    'order' => 24,
    'db' => 'hernani',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'donostialdea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-hernani',
        'theme_color' => '#231f20',
        'title' => ['HERNANI', ''],
        'logomark' => '<img src="/icons-hernani/glyph.png" alt="Hernani+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-hernani/icon-192.png" alt="Hernani+" aria-hidden="true">',
        'tile_color' => '#231f20',
        'swatch_color' => '#231f20',
        'palette' => [
            'bg' => '#efefef',
            'border' => '#d5d4d4',
            'primary' => '#231f20',
            'primary-light' => '#5db32b',
            'primary-dark' => '#161314',
            'primary-tint' => '#ededed',
            'text' => '#1e1e1e',
            'text-secondary' => '#5b5b5b',
            'backdrop' => 'rgba(4, 3, 3, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Hernani+',
            'town' => 'Hernani',
            'tile' => 'Autobuses de Hernani',
            'switcher' => 'Horarios de Hernaniko Hiribusa en Hernani',
            'subtitle' => 'Horarios de Hernaniko Hiribusa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Hernaniko Hiribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Hernani+',
            'town' => 'Hernani',
            'tile' => 'Hernaniko autobusak',
            'switcher' => 'Hernaniko Hiribusaren ordutegiak Hernanin',
            'subtitle' => 'Hernaniko Hiribusaren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Hernaniko Hiribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Hernaniko Hiribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Hernani+',
            'town' => 'Hernani',
            'tile' => 'Hernani buses',
            'switcher' => 'Hernaniko Hiribusa timetables in Hernani',
            'subtitle' => 'Hernaniko Hiribusa timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Hernaniko Hiribusa. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Hernaniko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Hernani+',
            'town' => 'Hernani',
            'tile' => 'Bus d’Hernani',
            'switcher' => 'Horaires d’Hernaniko Hiribusa à Hernani',
            'subtitle' => 'Horaires d’Hernaniko Hiribusa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Hernaniko Hiribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Hernaniko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Hernaniko Hiribusa',
        'title' => 'Hernani+ · Horarios de Hernaniko Hiribusa en Hernani | Bide+',
        'description' => 'Consulta los horarios de Hernaniko Hiribusa en Hernani por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: Hernaniko Hiribusa, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.06, 43.47, -2.18, -1.76],
    ],
    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => true,
        'stop_hints' => true,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'stops',
        'alerts' => 'network',
        'alerts_detail' => true,
    ],
    'live' => [],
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
        'price' => '1.45',
        'lines' => ['SIDRERIAS' => null],
        'prices' => ['1.45'],
        'cards' => ['Mugi'],
        'source' => 'https://www.mugi.eus/index.php/es/tarjetas/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Urbano 3 de la ATTG (Mugi): 1,45 €. El GTFS dice 0,70, que no está en ninguna tarifa oficial de '
            . 'hoy. La línea de las sidrerías, sin precio comprobado.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Gipuzkoa',
            'municipality' => 'Hernani',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/hernaniko_hiribusa/gtfs_hernaniko_hiribusa.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/hernaniko_hiribusa/gtfs_hernaniko_hiribusa.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
