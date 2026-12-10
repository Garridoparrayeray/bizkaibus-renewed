<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=sopelbus.
return [
    'slug' => 'sopelbus',
    'order' => 33,
    'db' => 'sopelbus',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php): Uribe Kosta, en la costa y fuera del Bilbao metropolitano que se
    // reparten las tres comarcas de la ría, como Bermeo.
    'local' => [
        'pack' => 'kostaldea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-sopelbus',
        'theme_color' => '#137BBD',
        'title' => ['SOPELBUS', 'SOPELA'],
        'logomark' => '<img src="/icons-sopelbus/glyph.png" alt="Sopelbus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-sopelbus/icon-192.png" alt="Sopelbus+" aria-hidden="true">',
        'tile_color' => '#137BBD',
        'swatch_color' => '#137BBD',
        'palette' => [
            'bg' => '#eef1f3',
            'border' => '#d4dade',
            'primary' => '#137BBD',
            'primary-light' => '#95c4e1',
            'primary-dark' => '#0c4c75',
            'primary-tint' => '#ecf4fa',
            'text' => '#1d2428',
            'text-secondary' => '#5a6267',
            'backdrop' => 'rgba(2, 12, 19, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Sopelbus+',
            'town' => 'Sopela',
            'tile' => 'Autobuses de Sopela',
            'switcher' => 'Horarios de Sopelbus en Sopela',
            'subtitle' => 'Horarios de Sopelbus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Sopelbus. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Sopelbus+',
            'town' => 'Sopela',
            'tile' => 'Sopelako autobusak',
            'switcher' => 'Sopelbusen ordutegiak Sopelan',
            'subtitle' => 'Sopelbusen ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Sopelbusekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Sopelbus / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Sopelbus+',
            'town' => 'Sopela',
            'tile' => 'Sopela buses',
            'switcher' => 'Sopelbus timetables in Sopela',
            'subtitle' => 'Sopelbus timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Sopelbus. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Sopelbus / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Sopelbus+',
            'town' => 'Sopela',
            'tile' => 'Bus de Sopela',
            'switcher' => 'Horaires de Sopelbus à Sopela',
            'subtitle' => 'Horaires de Sopelbus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Sopelbus. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Sopelbus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Sopelbus',
        'title' => 'Sopelbus+ · Horarios de Sopelbus en Sopela | Bide+',
        'description' => 'Consulta los horarios de Sopelbus en Sopela por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: Sopelbus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.17, 43.59, -3.2, -2.77],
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
    // Su directo (sopelbus-vehicle-positions.pb del CTB) llega vacío: sin directo hasta que traiga vehículos.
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
    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => 'Sopela',
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        // El del CTB (data.ctb.eus, «Horarios Sopelbus»), el mismo consorcio que da su directo. Respaldo: la copia de
        // MoveUskadi, igual byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/sopelbus.zip',
        'fallback_source' => 'https://opendata.euskadi.eus/transport/moveuskadi/sopelbus/gtfs_sopelbus.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
