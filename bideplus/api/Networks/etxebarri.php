<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=etxebarri.
return [
    'slug' => 'etxebarri',
    'order' => 30,
    'db' => 'etxebarri',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'bilbo-inguruak',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-etxebarri',
        'theme_color' => '#2745AF',
        'title' => ['ETXEBARRI', ''],
        'logomark' => '<img src="/icons-etxebarri/glyph.png" alt="Etxebarri+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-etxebarri/icon-192.png" alt="Etxebarri+" aria-hidden="true">',
        'tile_color' => '#2745AF',
        'swatch_color' => '#2745AF',
        'palette' => [
            'bg' => '#eff0f3',
            'border' => '#d5d7dd',
            'primary' => '#2745AF',
            'primary-light' => '#ef7b79',
            'primary-dark' => '#182b6d',
            'primary-tint' => '#eef0f9',
            'text' => '#1f2027',
            'text-secondary' => '#5b5e66',
            'backdrop' => 'rgba(4, 7, 18, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Etxebarri+',
            'town' => 'Etxebarri',
            'tile' => 'Autobuses de Etxebarri',
            'switcher' => 'Horarios de EtxeBarriBus en Etxebarri',
            'subtitle' => 'Horarios de EtxeBarriBus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con EtxeBarriBus. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Etxebarri+',
            'town' => 'Etxebarri',
            'tile' => 'Etxebarriko autobusak',
            'switcher' => 'EtxeBarriBusen ordutegiak Etxebarrin',
            'subtitle' => 'EtxeBarriBusen ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, EtxeBarriBusekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: EtxeBarriBus, opendata.euskadi.eus-en bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Etxebarri+',
            'town' => 'Etxebarri',
            'tile' => 'Etxebarri buses',
            'switcher' => 'EtxeBarriBus timetables in Etxebarri',
            'subtitle' => 'EtxeBarriBus timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with EtxeBarriBus. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: EtxeBarriBus, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Etxebarri+',
            'town' => 'Etxebarri',
            'tile' => 'Bus d’Etxebarri',
            'switcher' => 'Horaires d’EtxeBarriBus à Etxebarri',
            'subtitle' => 'Horaires d’EtxeBarriBus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec EtxeBarriBus. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : EtxeBarriBus, via opendata.euskadi.eus (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Bizkaia',
        'country' => 'ES',
        'operator' => 'EtxeBarriBus',
        'title' => 'Etxebarri+ · Horarios de EtxeBarriBus en Etxebarri | Bide+',
        'description' => 'Consulta los horarios de EtxeBarriBus en Etxebarri por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: EtxeBarriBus, vía opendata.euskadi.eus (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.04, 43.46, -3.1, -2.68],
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
        'kind' => 'flat',
        'gtfs' => false,
        'price' => '0.70',
        'prices' => ['0.70'],
        'cards' => ['Barik'],
        'source' => 'https://www.ctb.eus/es/otras-tarifas',
        'checked' => '2026-12-17',
        'note' => 'Billete ordinario 0,70 € (Consorcio de Transportes de Bizkaia). El GTFS coincide.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Bizkaia',
            'municipality' => 'Etxebarri',
            'fallback' => [
                'networks' => ['bus', 'metro', 'tranvia-bilbao', 'bilbobus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/etxebarribus/gtfs_etxebarribus.zip',
        // Respaldo: la copia del CTB (Consorcio de Transportes de Bizkaia), en otro servidor. Igual byte a byte el
        // 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://ctb-gtfs.s3.eu-south-2.amazonaws.com/etxebarribus.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
