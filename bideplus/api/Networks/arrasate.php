<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=arrasate.
return [
    'slug' => 'arrasate',
    'order' => 28,
    'db' => 'arrasate',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'deba',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-arrasate',
        'theme_color' => '#6E4282',
        'title' => ['ARRASATE', ''],
        'logomark' => '<img src="/icons-arrasate/glyph.png" alt="Arrasate+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-arrasate/icon-192.png" alt="Arrasate+" aria-hidden="true">',
        'tile_color' => '#6E4282',
        'swatch_color' => '#6E4282',
        'palette' => [
            'bg' => '#f1f0f2',
            'border' => '#d9d7da',
            'primary' => '#6E4282',
            'primary-light' => '#beaac7',
            'primary-dark' => '#442951',
            'primary-tint' => '#f3f0f5',
            'text' => '#232024',
            'text-secondary' => '#615e63',
            'backdrop' => 'rgba(11, 7, 13, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Arrasate+',
            'town' => 'Arrasate',
            'tile' => 'Autobuses de Arrasate',
            'switcher' => 'Horarios de Arrasateko Hiribusa en Arrasate',
            'subtitle' => 'Horarios de Arrasateko Hiribusa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Arrasateko Hiribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Arrasate+',
            'town' => 'Arrasate',
            'tile' => 'Arrasateko autobusak',
            'switcher' => 'Arrasateko Hiribusaren ordutegiak Arrasaten',
            'subtitle' => 'Arrasateko Hiribusaren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Arrasateko Hiribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Arrasateko Hiribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Arrasate+',
            'town' => 'Arrasate',
            'tile' => 'Arrasate buses',
            'switcher' => 'Arrasateko Hiribusa timetables in Arrasate',
            'subtitle' => 'Arrasateko Hiribusa timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Arrasateko Hiribusa. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Arrasateko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Arrasate+',
            'town' => 'Arrasate',
            'tile' => 'Bus d’Arrasate',
            'switcher' => 'Horaires d’Arrasateko Hiribusa à Arrasate',
            'subtitle' => 'Horaires d’Arrasateko Hiribusa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Arrasateko Hiribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Arrasateko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Arrasateko Hiribusa',
        'title' => 'Arrasate+ · Horarios de Arrasateko Hiribusa en Arrasate',
        'description' => 'Consulta los horarios de Arrasateko Hiribusa en Arrasate por línea y parada, con el horario completo de cada línea y las próximas salidas.',
    ],
    'attribution' => 'Datos: Arrasateko Hiribusa, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [42.86, 43.27, -2.7, -2.27],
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
        'prices' => ['1.45'],
        'cards' => ['Mugi'],
        'source' => 'https://www.mugi.eus/index.php/es/tarjetas/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Urbano 3 de la ATTG (Mugi): 1,45 €. El GTFS dice 1,35, de antes.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Gipuzkoa',
            'municipality' => 'Mondragón',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/arrasate/gtfs_arrasate.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/arrasate/gtfs_arrasate.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
