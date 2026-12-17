<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=artxanda.
return [
    'slug' => 'artxanda',
    'order' => 32,
    'db' => 'artxanda',
    'kind' => 'train',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'bilbo-inguruak',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-artxanda',
        'theme_color' => '#E30613',
        'title' => ['ARTXANDA', 'BILBAO'],
        'logomark' => '<img src="/icons-artxanda/glyph.png" alt="Artxanda+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-artxanda/icon-192.png" alt="Artxanda+" aria-hidden="true">',
        'tile_color' => '#E30613',
        'swatch_color' => '#E30613',
        'palette' => [
            'bg' => '#f4eeee',
            'border' => '#e0d3d4',
            'primary' => '#E30613',
            'primary-light' => '#f28f95',
            'primary-dark' => '#8d040c',
            'primary-tint' => '#fdebec',
            'text' => '#2a1d1d',
            'text-secondary' => '#6a595a',
            'backdrop' => 'rgba(23, 1, 2, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Artxanda+',
            'town' => 'Bilbao',
            'tile' => 'Funicular de Bilbao',
            'switcher' => 'Horarios del Funicular de Artxanda en Bilbao',
            'subtitle' => 'Horarios del Funicular de Artxanda',
            'liveEmpty' => 'Busca una estación para ver el próximo funicular.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con el Funicular de Artxanda. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Artxanda+',
            'town' => 'Bilbo',
            'tile' => 'Bilboko funikularra',
            'switcher' => 'Artxandako Funikularraren ordutegiak Bilbon',
            'subtitle' => 'Artxandako Funikularraren ordutegiak',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo funikularra ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Artxandako Funikularrarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Artxandako Funikularra, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Artxanda+',
            'town' => 'Bilbao',
            'tile' => 'Bilbao funicular',
            'switcher' => 'Artxanda Funicular timetables in Bilbao',
            'subtitle' => 'Artxanda Funicular timetables',
            'liveEmpty' => 'Search for a station to see the next funicular.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with the Artxanda Funicular. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Funicular de Artxanda, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Artxanda+',
            'town' => 'Bilbao',
            'tile' => 'Funiculaire de Bilbao',
            'switcher' => 'Horaires du funiculaire d’Artxanda à Bilbao',
            'subtitle' => 'Horaires du funiculaire d’Artxanda',
            'liveEmpty' => 'Cherchez une station pour voir le prochain funiculaire.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec le funiculaire d’Artxanda. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Funicular de Artxanda, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Funicular de Artxanda',
        'title' => 'Artxanda+ · Horarios del Funicular de Artxanda en Bilbao',
        'description' => 'Consulta los horarios del Funicular de Artxanda en Bilbao, entre Castaños y Artxanda: las próximas salidas desde cada estación y el horario de cada día.',
    ],
    'attribution' => 'Datos: Funicular de Artxanda, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.07, 43.47, -3.13, -2.72],
    ],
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
        'price' => '3.50',
        'prices' => ['3.50'],
        'cards' => ['Barik'],
        'source' => 'https://www.ctb.eus/es/tarifas-funiculares',
        'checked' => '2026-12-17',
        'note' => 'Ocasional 3,50 € (Comisión de Precios de Euskadi, BOPV del 14-4-2026, y Consorcio de '
            . 'Transportes de Bizkaia). El GTFS dice 3,00, de antes.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => 'Bilbao',
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/funicular_artxanda/gtfs_funicular_artxanda.zip',
        // Respaldo: la copia del CTB (Consorcio de Transportes de Bizkaia), en otro servidor. Igual byte a byte el
        // 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/funicularartxanda.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
