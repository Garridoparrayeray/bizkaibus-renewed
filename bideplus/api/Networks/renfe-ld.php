<?php

// Trenes de larga y media distancia de Renfe que pasan por Euskadi y Navarra (Alvia, Intercity, Media Distancia,
// Regional, AVE…). El horario es el que publica Moveuskadi y el directo, el GTFS-Realtime de Renfe para esos trenes.
return [
    'slug' => 'renfe-ld',
    'order' => 13,
    'db' => 'renfe-ld',
    'kind' => 'train',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-09',

    'brand' => [
        'icons' => 'icons-renfe-ld',
        'theme_color' => '#74349A',
        'title' => ['RENFE LD', ''],
        'logomark' => '<img src="/icons-renfe-ld/glyph.png" alt="Renfe LD+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-renfe-ld/icon-192.png" alt="Renfe LD+" aria-hidden="true">',
        'tile_color' => '#74349A',
        'swatch_color' => '#74349A',
        'palette' => [
            'bg' => '#f8f4fa',
            'border' => '#e6dbec',
            'primary' => '#74349A',
            'primary-light' => '#B98BD1',
            'primary-dark' => '#4A1D66',
            'primary-tint' => '#F3EAF8',
            'text' => '#24192b',
            'text-secondary' => '#65596c',
            'backdrop' => 'rgba(18, 10, 22, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'liveSource' => 'Renfe',
            'name' => 'Renfe LD+',
            'tile' => 'Larga y media distancia en Euskadi y Navarra',
            'switcher' => 'Horarios y tiempo real de los trenes de larga y media distancia',
            'subtitle' => 'Larga y media distancia en tiempo real',
            'liveEmpty' => 'Busca una estación para ver el próximo tren.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Renfe. Los retrasos y los trenes cancelados son los que publica Renfe en directo.',
            'dataPublished' => 'El retraso de cada tren, los cancelados y su posición, en un directo de toda España.',
            'dataMethod' => 'El retraso que publica Renfe, en los trenes que salen de Euskadi y Navarra.',
            'dataLimits' => 'Algunos trenes no salen en su directo y van con su horario.',
        ],
        'eu' => [
            'liveSource' => 'Renfek',
            'name' => 'Renfe LD+',
            'tile' => 'Distantzia luzeko eta ertaineko trenak Euskadin eta Nafarroan',
            'switcher' => 'Distantzia luzeko eta ertaineko trenen ordutegiak eta denbora errealean',
            'subtitle' => 'Distantzia luzeko eta ertaineko trenak denbora errealean',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo trena ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Renferekin loturarik gabea. Atzerapenak eta bertan behera utzitako trenak Renfek zuzenean argitaratzen dituenak dira.',
            'dataPublished' => 'Tren bakoitzaren atzerapena, bertan behera utzitakoak eta haren kokapena, Espainia osoko zuzeneko batean.',
            'dataMethod' => 'Renfek argitaratzen duen atzerapena, Euskaditik eta Nafarroatik ateratzen diren trenetan.',
            'dataLimits' => 'Tren batzuk ez daude zuzenekoan eta beren ordutegiarekin doaz.',
            'attribution' => 'Datuak: Renfe, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Renfe',
            'name' => 'Renfe LD+',
            'tile' => 'Long and medium distance trains in the Basque Country and Navarre',
            'switcher' => 'Long and medium distance train timetables and real time',
            'subtitle' => 'Long and medium distance trains in real time',
            'liveEmpty' => 'Search for a station to see the next train.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Renfe. Delays and cancelled trains are those Renfe publishes live.',
            'dataPublished' => 'Each train\'s delay, cancellations and its position, in a live feed for all of Spain.',
            'dataMethod' => 'The delay Renfe publishes, for the trains leaving the Basque Country and Navarre.',
            'dataLimits' => 'Some trains are missing from the live feed and show their timetable.',
            'attribution' => 'Data: Renfe, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Renfe',
            'name' => 'Renfe LD+',
            'tile' => 'Longue et moyenne distance en Euskadi et en Navarre',
            'switcher' => 'Horaires et temps réel des trains de longue et moyenne distance',
            'subtitle' => 'Longue et moyenne distance en temps réel',
            'liveEmpty' => 'Cherchez une gare pour voir le prochain train.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Renfe. Les retards et les trains supprimés sont ceux que Renfe publie en direct.',
            'dataPublished' => 'Le retard de chaque train, les trains supprimés et leur position, dans un flux en direct pour toute l’Espagne.',
            'dataMethod' => 'Le retard publié par Renfe, pour les trains au départ d’Euskadi et de Navarre.',
            'dataLimits' => 'Certains trains n’apparaissent pas dans le flux et suivent leur horaire.',
            'attribution' => 'Données : Renfe, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'country' => 'ES',
        'operator' => 'Renfe',
        'title' => 'Renfe LD+ · Trenes de larga y media distancia en directo',
        'description' => 'Horarios y retrasos en tiempo real de los trenes de larga y media distancia de Renfe que pasan por Euskadi y Navarra, por estación y por tren.',
    ],
    'attribution' => 'Datos: Renfe, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)',

    // Para la prueba de integridad: la zona de sus paradas y, si hace falta, lo que dura como mucho un viaje.
    'checks' => ['max_trip_hours' => 16],

    'features' => [
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => false,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'vehicle',
        'alerts' => 'stops',
        'alerts_detail' => true,
    ],

    'live' => ['trip-updates', 'vehicle-positions'],

    // El workflow «Ritmo de los buses» guarda este directo para que el motor aprenda de él, como en Renfe Cercanías.
    'capture' => 'gtfs-rt',

    // Sus trenes se retrasan de verdad hasta horas y no llevan tope: lo que se enseña es el retraso del operador, y la
    // vigilancia del directo no lo da por increíble.
    'live_delays_are_operators' => true,

    // Directo de Renfe para estos trenes (GTFS-Realtime): el retraso de cada uno y dónde va. Sus viajes son los del
    // horario (con su fecha), así que se empareja por viaje.
    'gtfs_rt' => [
        'trip_updates_url' => 'https://gtfsrt.renfe.com/trip_updates_LD.pb',
        'vehicle_positions_url' => 'https://gtfsrt.renfe.com/vehicle_positions_LD.pb',
        'matching' => 'trip',
        // Cada id de viaje lleva detrás la fecha de su versión del GTFS, y el directo usa a veces la de otra versión.
        'dated_trip_ids' => true,
        'cache_ttl_seconds' => 30,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 300,
        // La cabecera de sus posiciones va una hora atrasada (9/11/2026; la de los retrasos, no): vale la hora de la
        // cabecera y también la corregida, por si Renfe lo arregla.
        'clock_offset_seconds' => 3600,
    ],

    // Los avisos de Renfe (uno para todos sus trenes): los de sus estaciones de aquí y los trenes cancelados, como en
    // Renfe Cercanías.
    'renfe_alerts' => [
        'url' => 'https://gtfsrt.renfe.com/alerts.json',
        'cache_ttl_seconds' => 120,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 2 * 86400,
        // Renfe no publica avisos de estos trenes: una huelga de toda Renfe se ve en los de Cercanías, con la misma
        // fecha en min_areas núcleos o más (el número del núcleo abre el id de la línea: 60T0001C1 es de Bilbao). El
        // texto del aviso, el de Bilbao o Donostia si lo hay.
        'operator_wide' => ['area_pattern' => '/^(\d+)T/', 'min_areas' => 3, 'home_areas' => ['60', '61']],
    ],

    // Silla de ruedas, para el planificador (build-packs): fleet y stops, all|some|unknown; gtfs, trust|ignore.
    // El GTFS (1 o 2) manda salvo con ignore, y esto nunca dice «no». Con unknown_stops_with_accessible_fleet = yes,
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
        'source' => 'https://www.renfe.com/es/es',
        'checked' => '2026-12-17',
        'note' => 'Precio por trayecto, tren y día: sin precio fijo.',
    ],

    'gtfs' => [
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/renfe_media/gtfs_renfe_media.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/renfe_media/gtfs_renfe_media.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        'name_lines_from_stops' => true,
        // Un tren con varios orígenes o destinos viene en un viaje por cada uno: se juntan por el número de tren (5 cifras).
        'merge_same_train_number' => 5,
        // Las estaciones de la red: las de Euskadi y Navarra. Al construir la base quedan solo los trenes en los que se
        // sube en ellas, con esas estaciones y su destino; el destino de fuera no se busca ni sale en el mapa ni en avisos.
        'keep_stops' => [
            '11600', // Irun
            '11515', // Pasaia
            '11511', // San Sebastián-Donostia
            '11516', // Lezo-Rentería
            '05457', // Zorrotza Zorrozgoiti
            '11507', // Hernani-Erdia
            '05459', // Santa Águeda
            '05451', // Bilbao la Concordia
            '13200', // Bilbao-Intermod. Abando Indalecio Prieto
            '05455', // Basurto Hospital
            '05460', // Kastrexana
            '13206', // Ametzola
            '05461', // Irauregui
            '05497', // Karrantza
            '05489', // Artzentales
            '05487', // Traslaviña
            '05463', // Zaramillo
            '05465', // La Quadra
            '05484', // Mimetiz
            '11504', // Andoain-Centro
            '05475', // Zalla
            '05477', // Colegio
            '05473', // Aranguren
            '05474', // Aranguren-Apeadero
            '05471', // Güeñes
            '05470', // Lambarri
            '05479', // Ibarra
            '05481', // La Herrera
            '05467', // Sodupe
            '05469', // Artxube
            '05483', // Balmaseda
            '11503', // Billabona-Zizurkil
            '13106', // Llodio
            '11501', // Tolosa-Centro
            '11500', // Tolosa
            '11400', // Zumarraga
            '11405', // Ordizia
            '11306', // Legazpi
            '11404', // Beasain
            '11402', // Ormáiztegui
            '11305', // Brinkola
            '11213', // Araia
            '11210', // Alegría-Dulantzi
            '11212', // Agurain-Salvatierra de Álava
            '11208', // Vitoria-Gasteiz
            '80100', // Pamplona/Iruña
            '11205', // Nanclares-Langraiz
            '11203', // Manzanos
            '11300', // Altsasu
            '81202', // Tudela de Navarra
            '81200', // Castejón de Ebro
            '80108', // Tafalla
            '81205', // Cortes de Navarra
            '81203', // Ribaforada
            '80115', // Villafranca de Navarra
            '80114', // Marcilla de Navarra
            '80109', // Olite-Erriberri
            '80005', // Uharte-Arakil
            '80003', // Etxarri-Aranatz
            '80001', // Altsasu-Pueblo
            '81106', // Féculas-Navarra
        ],
        // Cada viaje, con las fechas exactas del periodo que publica el operador (y una comprobación contra el GTFS).
        'feed_window' => true,
        'required' => false,
    ],
];
