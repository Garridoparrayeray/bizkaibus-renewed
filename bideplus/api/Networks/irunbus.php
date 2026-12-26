<?php

// Creada con scripts/new-network.php. Revisa los textos (sobre todo los de euskera y francés) y, tras cualquier
// cambio, php scripts/new-network.php --rehacer=irunbus.
return [
    'slug' => 'irunbus',
    'order' => 21,
    'db' => 'irunbus',
    'kind' => 'bus',
    // Su comarca (api/Config/local-packs.php), para Ajustes › Redes locales y el inicio; su pueblo, en texts (town).
    'local' => [
        'pack' => 'bidasoa',
    ],
    'added' => '2026-12-10',
    'brand' => [
        'icons' => 'icons-irunbus',
        'theme_color' => '#FF4537',
        'title' => ['IRUNBUS', 'IRUN'],
        // El autobús del logo de Irunbus, a color (sin el «+», que va en el nombre).
        'logomark' => '<svg viewBox="73 78 372 372" fill="none"><g transform="rotate(-7 244 280)"><g fill="#C92A21"><ellipse cx="250" cy="414" rx="124" ry="15"/></g><path d="M96 424C176 415 304 420 400 412" fill="none" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="12"/><g fill="#1A1A1A"><rect x="160" y="350" width="54" height="62" rx="16"/><rect x="274" y="350" width="54" height="62" rx="16"/><ellipse cx="122" cy="232" rx="19" ry="29"/><ellipse cx="366" cy="232" rx="19" ry="29"/></g><path d="M170 152V100H206V124H226V90H262V124H282V100H318V152Z" fill="#FFFFFF" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="14"/><path d="M164 146H322Q344 146 345 168L356 350Q357 374 333 374H155Q131 374 132 350L141 168Q142 146 164 146Z" fill="#FFFFFF"/><path d="M137 274Q150 236 246 234Q338 234 352 274L354 348Q355 367 333 367H156Q136 367 137 348Z" fill="#E2342A"/><path d="M164 146H322Q344 146 345 168L356 350Q357 374 333 374H155Q131 374 132 350L141 168Q142 146 164 146Z" fill="none" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="16"/><path d="M150 160H338L340 238Q246 224 147 240Z" fill="#E4E4E4"/><path d="M150 240Q246 224 342 238" fill="none" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="13"/><ellipse cx="208" cy="203" rx="24" ry="27" fill="#1A1A1A"/><circle cx="198" cy="199" r="11" fill="#FFFFFF"/><path d="M206 171Q188 167 181 186" fill="none" stroke="#1A1A1A" stroke-width="11" stroke-linecap="round"/><ellipse cx="288" cy="201" rx="24" ry="27" fill="#1A1A1A"/><circle cx="278" cy="197" r="11" fill="#FFFFFF"/><path d="M286 169Q268 165 261 184" fill="none" stroke="#1A1A1A" stroke-width="11" stroke-linecap="round"/><path d="M178 304Q230 332 302 292" fill="none" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="14"/><path d="M268 254Q282 278 302 292" fill="none" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="12"/><path d="M226 330Q250 354 276 326Q250 340 226 330Z" fill="#1A1A1A" stroke="#1A1A1A" stroke-linecap="round" stroke-linejoin="round" stroke-width="3"/></g></svg>',
        'card_logomark' => '<img src="/icons-irunbus/icon-192.png" alt="Irunbus+" aria-hidden="true">',
        'tile_color' => '#FF4537',
        'swatch_color' => '#FF4537',
        'palette' => [
            'bg' => '#f5f0ef',
            'border' => '#e2d7d6',
            // Más oscuro que el de la marca: con él, los textos pequeños no llegaban al 4,5:1 sobre el fondo.
            'primary' => '#C9372B',
            'primary-light' => '#ffaba5',
            'primary-dark' => '#9e2b22',
            'primary-tint' => '#fff0ef',
            'text' => '#2c2020',
            'text-secondary' => '#6d5e5d',
            'backdrop' => 'rgba(26, 7, 6, .5)',
        ],
    ],
    'texts' => [
        'es' => [
            'name' => 'Irunbus+',
            'town' => 'Irun',
            'tile' => 'Autobuses de Irun',
            'switcher' => 'Horarios de Irunbus en Irun',
            'subtitle' => 'Horarios de Irunbus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Irunbus ni con el Ayuntamiento de Irun. Horario programado oficial: no refleja retrasos ni cancelaciones.',
            'dataPublished' => 'Solo su horario.',
            'dataMethod' => 'Horario oficial.',
            'dataLimits' => 'Sin retrasos ni cancelaciones.',
        ],
        'eu' => [
            'name' => 'Irunbus+',
            'town' => 'Irun',
            'tile' => 'Irungo autobusak',
            'switcher' => 'Irunbusen ordutegiak Irunen',
            'subtitle' => 'Irunbusen ordutegiak',
            'liveEmpty' => 'Bilatu geraleku bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Irunbusekin eta Irungo Udalarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.',
            'dataPublished' => 'Bere ordutegia bakarrik.',
            'dataMethod' => 'Ordutegi ofiziala.',
            'dataLimits' => 'Atzerapenik eta bertan behera utzitakorik gabe.',
            'attribution' => 'Datuak: Irunbus / Open Data Euskadi, Moveuskadiren bidez (CC-BY 4.0)',
        ],
        'en' => [
            'name' => 'Irunbus+',
            'town' => 'Irun',
            'tile' => 'Irun buses',
            'switcher' => 'Irunbus timetables in Irun',
            'subtitle' => 'Irunbus timetables',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Irunbus or with Irun City Council. Official scheduled timetable: it does not reflect delays or cancellations.',
            'dataPublished' => 'Only its timetable.',
            'dataMethod' => 'The official timetable.',
            'dataLimits' => 'No delays or cancellations.',
            'attribution' => 'Data: Irunbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)',
        ],
        'fr' => [
            'name' => 'Irunbus+',
            'town' => 'Irun',
            'tile' => 'Bus d’Irun',
            'switcher' => 'Horaires d’Irunbus à Irun',
            'subtitle' => 'Horaires d’Irunbus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Irunbus ni avec la mairie d’Irun. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.',
            'dataPublished' => 'Seulement ses horaires.',
            'dataMethod' => 'Les horaires officiels.',
            'dataLimits' => 'Ni retards ni suppressions.',
            'attribution' => 'Données : Irunbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)',
        ],
    ],
    'seo' => [
        'region' => 'Gipuzkoa',
        'country' => 'ES',
        'operator' => 'Irunbus',
        'title' => 'Irunbus+ · Horarios de Irunbus en Irun | Bide+',
        'description' => 'Consulta los horarios de Irunbus en Irun por línea y parada, con el horario completo de cada línea y las próximas salidas desde cada parada.',
    ],
    'attribution' => 'Datos: Irunbus / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0)',
    'checks' => [
        'bounds' => [43.12, 43.54, -2.04, -1.56],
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
        'lines' => ['GA' => '2.10'],
        'prices' => ['1.65', '2.10'],
        'table' => [
            ['label' => 'night', 'price' => '2.10'],
        ],
        'cards' => ['Mugi'],
        'source' => 'https://www.mugi.eus/index.php/es/tarjetas/tarifas',
        'checked' => '2026-12-17',
        'note' => 'Urbano 2 de la ATTG (Mugi): 1,65 € y Gautxori (noche) 2,10 €. El GTFS no trae tarifas.',
    ],

    'gtfs' => [
        'holidays' => [
            'calendar' => 'euskadi',
            'territory' => 'Gipuzkoa',
            'municipality' => 'Irun',
            'fallback' => [
                'networks' => ['lurraldebus', 'dbus'],
                'quorum' => 2,
            ],
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/irunbus/gtfs_irunbus.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/irunbus/gtfs_irunbus.zip',
        'agency_id' => null,
        'stops' => 'generic',
        // Nombres como «San Juan-artia» o «Fermín Calbetón-guilló»: mayúscula tras el guion (Gtfs::capitalAfterHyphen).
        'capital_after_hyphen' => true,
        'skip_geocode' => false,
        'feed_window' => true,
        'required' => false,
    ],
];
