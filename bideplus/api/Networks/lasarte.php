<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=lasarte.
return [
    'slug' => 'lasarte',
    'order' => 25,
    'db' => 'lasarte',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'donostialdea',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-lasarte',
        'theme_color' => '#D10101',
        'title' => ['LASARTE', 'LASARTE-ORIA'],
        'logomark' => '<img src="/icons-lasarte/glyph.png" alt="Lasarte+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-lasarte/icon-192.png" alt="Lasarte+" aria-hidden="true">',
        'tile_color' => '#D10101',
        'swatch_color' => '#D10101',
        'palette' => [
            'bg' => '#f4eeee',
            'border' => '#dfd3d3',
            'primary' => '#D10101',
            'primary-light' => '#ea8d8d',
            'primary-dark' => '#820101',
            'primary-tint' => '#fbebeb',
            'text' => '#291c1c',
            'text-secondary' => '#695858',
            'backdrop' => 'rgba(21, 0, 0, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Lasarte+',
            'town' => 'Lasarte-Oria',
            'tile' => 'Autobuses de Lasarte-Oria',
            'switcher' => 'Horarios de Muittu Manttangorri en Lasarte-Oria',
            'subtitle' => 'Horarios de Muittu Manttangorri',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Muittu Manttangorri. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Lasarte+',
            'town' => 'Lasarte-Oria',
            'tile' => 'Lasarte-Oriako autobusak',
            'switcher' => 'Muittu Manttangorriren ordutegiak Lasarte-Orian',
            'subtitle' => 'Muittu Manttangorriren ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Muittu Manttangorrirekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Muittu Manttangorri, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Lasarte+',
            'town' => 'Lasarte-Oria',
            'tile' => 'Lasarte-Oria buses',
            'switcher' => 'Muittu Manttangorri timetables in Lasarte-Oria',
            'subtitle' => 'Muittu Manttangorri timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Muittu Manttangorri. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Muittu Manttangorri, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Lasarte+',
            'town' => 'Lasarte-Oria',
            'tile' => 'Bus de Lasarte-Oria',
            'switcher' => 'Horaires de Muittu Manttangorri à Lasarte-Oria',
            'subtitle' => 'Horaires de Muittu Manttangorri',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Muittu Manttangorri. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Muittu Manttangorri, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Muittu Manttangorri',
        'title' => 'Lasarte+ · Horarios de Muittu Manttangorri en Lasarte-Oria',
        'description' => 'Consulta los horarios de Muittu Manttangorri en Lasarte-Oria por línea y parada, con el horario completo de cada línea y las próximas salidas.',
    ],
    'attribution' => 'Datos: Muittu Manttangorri, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.05, 43.47, -2.22, -1.81],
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
        'lines' => ['L4G' => '2.10'],
        'prices' => ['1.45', '2.10'],
        'table' => [
            ['label' => 'night', 'price' => '2.10'],
        ],
        'cards' => ['Mugi'],
        'source' => 'https://www.mugi.eus/index.php/es/tarjetas/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Urbano 3 de la ATTG (Mugi): 1,45 € y Gautxori (L4G) 2,10 €. El GTFS dice 1,35, de antes.',
    ],

    'gtfs' => [
        // Solo el nombre del pueblo («Lasarte-oria»): «Sasoeta-ko» está bien escrito.
        'capital_after_hyphen' => ['Lasarte-Oria'],
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Gipuzkoa',
            'municipality' => 'Lasarte-Oria',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/muittu_manttangorri_lasarte/gtfs_muittu_manttangorri_lasarte.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/muittu_manttangorri_lasarte/gtfs_muittu_manttangorri_lasarte.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
