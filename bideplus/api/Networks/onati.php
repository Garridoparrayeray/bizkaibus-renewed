<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=onati.
return [
    'slug' => 'onati',
    'order' => 29,
    'db' => 'onati',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'deba',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-onati',
        'theme_color' => '#28454F',
        'title' => ['OÑATI', ''],
        'logomark' => '<img src="/icons-onati/glyph.png" alt="Oñati+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-onati/icon-192.png" alt="Oñati+" aria-hidden="true">',
        'tile_color' => '#28454F',
        'swatch_color' => '#28454F',
        'palette' => [
            'bg' => '#eff0f0',
            'border' => '#d5d7d7',
            'primary' => '#28454F',
            'primary-light' => '#00aeef',
            'primary-dark' => '#192b31',
            'primary-tint' => '#eef0f1',
            'text' => '#1f2021',
            'text-secondary' => '#5c5e5f',
            'backdrop' => 'rgba(4, 7, 8, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Oñati+',
            'town' => 'Oñati',
            'tile' => 'Autobuses de Oñati',
            'switcher' => 'Horarios de Oñatiko Herribusa en Oñati',
            'subtitle' => 'Horarios de Oñatiko Herribusa',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Oñatiko Herribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Oñati+',
            'town' => 'Oñati',
            'tile' => 'Oñatiko autobusak',
            'switcher' => 'Oñatiko Herribusaren ordutegiak Oñatin',
            'subtitle' => 'Oñatiko Herribusaren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Oñatiko Herribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Oñatiko Herribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Oñati+',
            'town' => 'Oñati',
            'tile' => 'Oñati buses',
            'switcher' => 'Oñatiko Herribusa timetables in Oñati',
            'subtitle' => 'Oñatiko Herribusa timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Oñatiko Herribusa. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Oñatiko Herribusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Oñati+',
            'town' => 'Oñati',
            'tile' => 'Bus d’Oñati',
            'switcher' => 'Horaires d’Oñatiko Herribusa à Oñati',
            'subtitle' => 'Horaires d’Oñatiko Herribusa',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Oñatiko Herribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Oñatiko Herribusa, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Oñatiko Herribusa',
        'title' => 'Oñati+ · Horarios de Oñatiko Herribusa en Oñati | Bide+',
        'description' => 'Consulta los horarios de Oñatiko Herribusa en Oñati por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: Oñatiko Herribusa, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [42.78, 43.24, -2.63, -2.2],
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
            'municipality' => 'Oñati',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/onati/gtfs_onati.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/onati/gtfs_onati.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
