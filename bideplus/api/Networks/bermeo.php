<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=bermeo.
return [
    'slug' => 'bermeo',
    'order' => 31,
    'db' => 'bermeo',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'kostaldea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-bermeo',
        'theme_color' => '#014171',
        'title' => ['BERMEO', ''],
        'logomark' => '<img src="/icons-bermeo/glyph.png" alt="Bermeo+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-bermeo/icon-192.png" alt="Bermeo+" aria-hidden="true">',
        'tile_color' => '#014171',
        'swatch_color' => '#014171',
        'palette' => [
            'bg' => '#eef0f1',
            'border' => '#d3d6d9',
            'primary' => '#014171',
            'primary-light' => '#8daabf',
            'primary-dark' => '#012846',
            'primary-tint' => '#ebf0f4',
            'text' => '#1c2023',
            'text-secondary' => '#585e61',
            'backdrop' => 'rgba(0, 7, 11, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Bermeo+',
            'town' => 'Bermeo',
            'tile' => 'Autobuses de Bermeo',
            'switcher' => 'Horarios de Bermibusa en Bermeo',
            'subtitle' => 'Horarios de Bermibusa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Bermibusa. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Bermeo+',
            'town' => 'Bermeo',
            'tile' => 'Bermeoko autobusak',
            'switcher' => 'Bermibusaren ordutegiak Bermeon',
            'subtitle' => 'Bermibusaren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Bermibusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Bermibusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Bermeo+',
            'town' => 'Bermeo',
            'tile' => 'Bermeo buses',
            'switcher' => 'Bermibusa timetables in Bermeo',
            'subtitle' => 'Bermibusa timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Bermibusa. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Bermibusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Bermeo+',
            'town' => 'Bermeo',
            'tile' => 'Bus de Bermeo',
            'switcher' => 'Horaires de Bermibusa à Bermeo',
            'subtitle' => 'Horaires de Bermibusa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Bermibusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Bermibusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Bermibusa',
        'title' => 'Bermeo+ · Horarios de Bermibusa en Bermeo | Bide+',
        'description' => 'Consulta los horarios de Bermibusa en Bermeo por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: Bermibusa, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.22, 43.62, -2.93, -2.52],
    ],
    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => false,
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
        'kind' => 'none',
        'source' => null,
        'checked' => '2026-12-17',
        'note' => 'El GTFS dice 1,00 €, pero ni el Ayuntamiento ni el Consorcio de Transportes de Bizkaia publican '
            . 'la tarifa: sin comprobar.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => 'Bermeo',
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/bermibusa/gtfs_bermibusa.zip',
        // Respaldo: la copia del CTB (Consorcio de Transportes de Bizkaia), en otro servidor. Igual byte a byte el
        // 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/bermibusa.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
