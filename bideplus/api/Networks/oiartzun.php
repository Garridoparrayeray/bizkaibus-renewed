<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=oiartzun.
return [
    'slug' => 'oiartzun',
    'order' => 23,
    'db' => 'oiartzun',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'bidasoa',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-oiartzun',
        'theme_color' => '#588102',
        'title' => ['OIARTZUN', ''],
        'logomark' => '<img src="/icons-oiartzun/glyph.png" alt="Oiartzun+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-oiartzun/icon-192.png" alt="Oiartzun+" aria-hidden="true">',
        'tile_color' => '#588102',
        'swatch_color' => '#588102',
        'palette' => [
            'bg' => '#f0f2ee',
            'border' => '#d8dad3',
            'primary' => '#588102',
            'primary-light' => '#bcde74',
            'primary-dark' => '#375001',
            'primary-tint' => '#f2f5eb',
            'text' => '#21241c',
            'text-secondary' => '#5f6358',
            'backdrop' => 'rgba(9, 13, 0, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Oiartzun+',
            'town' => 'Oiartzun',
            'tile' => 'Autobuses de Oiartzun',
            'switcher' => 'Horarios de Xorrola en Oiartzun',
            'subtitle' => 'Horarios de Xorrola',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Xorrola. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Oiartzun+',
            'town' => 'Oiartzun',
            'tile' => 'Oiartzungo autobusak',
            'switcher' => 'Xorrolaren ordutegiak Oiartzunen',
            'subtitle' => 'Xorrolaren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Xorrolarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Xorrola, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Oiartzun+',
            'town' => 'Oiartzun',
            'tile' => 'Oiartzun buses',
            'switcher' => 'Xorrola timetables in Oiartzun',
            'subtitle' => 'Xorrola timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Xorrola. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Xorrola, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Oiartzun+',
            'town' => 'Oiartzun',
            'tile' => 'Bus d’Oiartzun',
            'switcher' => 'Horaires de Xorrola à Oiartzun',
            'subtitle' => 'Horaires de Xorrola',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Xorrola. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Xorrola, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Xorrola',
        'title' => 'Oiartzun+ · Horarios de Xorrola en Oiartzun | Bide+',
        'description' => 'Consulta los horarios de Xorrola en Oiartzun por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: Xorrola, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.09, 43.51, -2.08, -1.66],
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
        'note' => 'Urbano 3 de la ATTG (Mugi): 1,45 €. El GTFS no trae tarifas.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Gipuzkoa',
            'municipality' => 'Oiartzun',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/oiartzun/gtfs_xorrola_oiartzun.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/oiartzun/gtfs_xorrola_oiartzun.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
