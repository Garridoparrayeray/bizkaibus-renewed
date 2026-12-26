<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=errenteria.
return [
    'slug' => 'errenteria',
    'order' => 22,
    'db' => 'errenteria',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'bidasoa',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-errenteria',
        'theme_color' => '#048942',
        'title' => ['ERRENTERIA', ''],
        'logomark' => '<img src="/icons-errenteria/glyph.png" alt="Errenteria+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-errenteria/icon-192.png" alt="Errenteria+" aria-hidden="true">',
        'tile_color' => '#048942',
        'swatch_color' => '#048942',
        'palette' => [
            'bg' => '#eef2f0',
            'border' => '#d3dbd7',
            // Más oscuro que el de la marca: con él, los textos pequeños no llegaban al 4,5:1 sobre el fondo.
            'primary' => '#047E3D',
            'primary-light' => '#9ae1ea',
            'primary-dark' => '#025529',
            'primary-tint' => '#ebf6f0',
            'text' => '#1c2420',
            'text-secondary' => '#59635e',
            'backdrop' => 'rgba(0, 14, 7, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Errenteria+',
            'town' => 'Errenteria',
            'tile' => 'Autobuses de Errenteria',
            'switcher' => 'Horarios de Errenteria Urbanoa en Errenteria',
            'subtitle' => 'Horarios de Errenteria Urbanoa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Errenteria Urbanoa. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Errenteria+',
            'town' => 'Errenteria',
            'tile' => 'Errenteriako autobusak',
            'switcher' => 'Errenteria Urbanoaren ordutegiak Errenterian',
            'subtitle' => 'Errenteria Urbanoaren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Errenteria Urbanoarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Errenteria Urbanoa, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Errenteria+',
            'town' => 'Errenteria',
            'tile' => 'Errenteria buses',
            'switcher' => 'Errenteria Urbanoa timetables in Errenteria',
            'subtitle' => 'Errenteria Urbanoa timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Errenteria Urbanoa. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Errenteria Urbanoa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Errenteria+',
            'town' => 'Errenteria',
            'tile' => 'Bus d’Errenteria',
            'switcher' => 'Horaires d’Errenteria Urbanoa à Errenteria',
            'subtitle' => 'Horaires d’Errenteria Urbanoa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Errenteria Urbanoa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Errenteria Urbanoa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Errenteria Urbanoa',
        'title' => 'Errenteria+ · Horarios de Errenteria Urbanoa en Errenteria',
        'description' => 'Consulta los horarios de Errenteria Urbanoa en Errenteria por línea y parada, con el horario completo de cada línea y las próximas salidas.',
    ],
    'attribution' => 'Datos: Errenteria Urbanoa, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.08, 43.52, -2.12, -1.68],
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
        'price' => '1.65',
        'lines' => ['U1' => '2.10', 'U2' => '2.10'],
        'prices' => ['1.65', '2.10'],
        'table' => [
            ['label' => 'night', 'price' => '2.10'],
        ],
        'cards' => ['Mugi'],
        'source' => 'https://www.mugi.eus/index.php/es/tarjetas/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Urbano 2 de la ATTG (Mugi): 1,65 € y nocturnas (U1 y U2) 2,10 €. El GTFS dice 1,55, de antes.',
    ],

    'gtfs' => [
        // «Galtzaraborda-beraun-pontika» es «Galtzaraborda-Beraun-Pontika».
        'capital_after_hyphen' => true,
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Gipuzkoa',
            'municipality' => 'Errenteria',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/errenteria/gtfs_errenteriako_urbanoa.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/errenteria/gtfs_errenteriako_urbanoa.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
