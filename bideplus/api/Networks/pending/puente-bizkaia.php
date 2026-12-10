<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=puente-bizkaia.
return [
    'slug' => 'puente-bizkaia',
    'order' => 34,
    'db' => 'puente-bizkaia',
    'kind' => 'train',
    // Una red solo va en una comarca: Margen izquierda, que solo tiene Kbus (la derecha ya tiene Erandio y Lejoan).
    // Su pueblo son las dos orillas, así que el buscador de Ajustes › Redes locales la encuentra por los dos.
    'local' => [
        'pack' => 'ezkerraldea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-puente-bizkaia',
        'theme_color' => '#C2443D',
        'title' => ['PUENTE', 'BIZKAIA'],
        'logomark' => '<img src="/icons-puente-bizkaia/glyph.png" alt="Puente Bizkaia+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-puente-bizkaia/icon-192.png" alt="Puente Bizkaia+" aria-hidden="true">',
        'tile_color' => '#C2443D',
        'swatch_color' => '#C2443D',
        'palette' => [
            'bg' => '#f3f0ef',
            'border' => '#ded7d6',
            'primary' => '#C2443D',
            'primary-light' => '#e4aba8',
            'primary-dark' => '#782a26',
            'primary-tint' => '#faf0ef',
            'text' => '#282020',
            'text-secondary' => '#685e5d',
            'backdrop' => 'rgba(19, 7, 6, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Puente Bizkaia+',
            'town' => 'Portugalete–Getxo',
            'tile' => 'Puente Colgante',
            'switcher' => 'Horarios del Puente Bizkaia entre Portugalete y Getxo',
            'subtitle' => 'Horarios del Puente Bizkaia',
            'liveEmpty' => 'Busca Portugalete o Las Arenas para ver la próxima góndola.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con el Puente Bizkaia. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Bizkaia Zubia+',
            'town' => 'Portugalete–Getxo',
            'tile' => 'Zubi esekia',
            'switcher' => 'Bizkaia Zubiaren ordutegiak Portugalete eta Getxo artean',
            'subtitle' => 'Bizkaia Zubiaren ordutegiak',
            'liveEmpty' => 'Bilatu Portugalete edo Areeta hurrengo gondola ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Bizkaia Zubiarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Bizkaia Zubia / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Puente Bizkaia+',
            'town' => 'Portugalete–Getxo',
            'tile' => 'Transporter bridge',
            'switcher' => 'Bizkaia Bridge timetables between Portugalete and Getxo',
            'subtitle' => 'Bizkaia Bridge timetables',
            'liveEmpty' => 'Search for Portugalete or Las Arenas to see the next gondola.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with the Bizkaia Bridge. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Puente Bizkaia / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Puente Bizkaia+',
            'town' => 'Portugalete–Getxo',
            'tile' => 'Pont transbordeur',
            'switcher' => 'Horaires du pont de Biscaye entre Portugalete et Getxo',
            'subtitle' => 'Horaires du pont de Biscaye',
            'liveEmpty' => 'Cherchez Portugalete ou Las Arenas pour voir la prochaine nacelle.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec le pont de Biscaye. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Puente Bizkaia / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'Puente Bizkaia',
        'title' => 'Puente Bizkaia+ · Horarios del Puente Colgante | Bide+',
        'description' => 'Consulta los horarios del Puente Bizkaia, el Puente Colgante entre Portugalete y Las Arenas (Getxo): las próximas salidas de la góndola desde cada orilla.',
    ],
    'attribution' => 'Datos: Puente Bizkaia / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.12, 43.52, -3.22, -2.82],
    ],
    'features' => [
        'platforms' => false,
        // Su GTFS pone los rótulos al revés (GETXO en las que van a Portugalete): el destino, su última parada.
        'headsign_from_last_stop' => true,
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
    'gtfs' => [
        // Los festivos de Euskadi y de Bizkaia: los locales de Portugalete o de Getxo no valen para las dos orillas.
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => null,
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        // El del CTB (data.ctb.eus, «Horarios Puente Colgante»): todo en frequencies.txt. Sin respaldo comprobado: el
        // del NAP (fichero 1270) era el mismo byte a byte en la copia de MobilityDatabase del 7-11-2025, pero el de hoy
        // no se ha podido bajar sin su clave; antes de ponerlo, que lo compare scripts/check-sources.php.
        'source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/puentebizkaia.zip',
        'fallback_source' => null,
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
