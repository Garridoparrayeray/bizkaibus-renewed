<?php

return [
    'slug' => 'renfe',
    'order' => 4,
    'db' => 'renfe',
    'kind' => 'train',

    'brand' => [
        'icons' => 'icons-renfe',
        'theme_color' => '#74349A',
        'title' => ['RENFE', ''],
        // Lo que lleva debajo el nombre en la pantalla de carga (las demás redes, la segunda parte del título).
        'splash_city' => 'CERCANÍAS',
        'logomark' => '<img src="/icons-renfe/glyph.png" alt="Renfe Cercanías+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-renfe/icon-192.png" alt="Renfe Cercanías+" aria-hidden="true">',
        // Colores (scripts/build-networks-css.php los pasa a css/style-networks.css): la ficha del menú, el cuadradito de
        // Bide+ y la paleta de la app. Sin paleta ni cuadradito, los de Bide+ (verde).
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
            'name' => 'Renfe Cercanías+',
            'tile' => 'Cercanías en Bilbao y Donostia',
            'switcher' => 'Horarios y tiempo real de Cercanías en Bilbao y Donostia',
            'subtitle' => 'Horarios y tiempo real de Cercanías',
            'liveEmpty' => 'Busca una parada para ver el próximo tren.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Renfe. Los trenes cancelados son los que publica Renfe en directo; la hora de llegada sale de su retraso y de por dónde va cada tren.',
            'dataPublished' => 'El retraso de cada tren, los cancelados y su posición.',
            'dataMethod' => 'Desde la última estación por la que ha pasado cada tren, con lo que suelen tardar los trenes en cada tramo; sin ella, el retraso que publica Renfe.',
            'dataLimits' => 'Hasta que sale de su primera estación, un tren va con su horario: Renfe lo publica sin retraso.',
        ],
        'eu' => [
            'liveSource' => 'Renfek',
            'name' => 'Renfe Aldiriak+',
            'tile' => 'Bilbo eta Donostiako aldiriak',
            'switcher' => 'Bilbo eta Donostiako Aldirien ordutegiak eta denbora errealean',
            'subtitle' => 'Aldirien ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo trena ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Renferekin loturarik gabea. Bertan behera utzitako trenak Renfek zuzenean argitaratzen dituenak dira; iristeko ordua tren bakoitzaren atzerapenetik eta non doan ikusita kalkulatzen da.',
            'dataPublished' => 'Tren bakoitzaren atzerapena, bertan behera utzitakoak eta haren kokapena.',
            'dataMethod' => 'Tren bakoitza igaro den azken geltokitik, trenek tarte bakoitzean ohi duten denborarekin; hori gabe, Renfek argitaratzen duen atzerapena.',
            'dataLimits' => 'Lehen geltokitik irten arte, trena bere ordutegiarekin doa: Renfek atzerapenik gabe argitaratzen du.',
            'attribution' => 'Datuak: Renfe Aldiriak / data.renfe.com (CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Renfe',
            'name' => 'Renfe Cercanías+',
            'tile' => 'Commuter trains in Bilbao and Donostia',
            'switcher' => 'Commuter train timetables and real time in Bilbao and Donostia',
            'subtitle' => 'Commuter train timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next train.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Renfe. Cancelled trains are those Renfe publishes live; arrival times come from each train\'s delay and where it is.',
            'dataPublished' => 'Each train\'s delay, cancellations and its position.',
            'dataMethod' => 'From the last station each train has passed, with how long trains usually take on each section; without it, the delay Renfe publishes.',
            'dataLimits' => 'Until it leaves its first station, a train runs on its timetable: Renfe publishes it with no delay.',
            'attribution' => 'Data: Renfe Cercanías / data.renfe.com (CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Renfe',
            'name' => 'Renfe Cercanías+',
            'tile' => 'Trains de banlieue à Bilbao et Donostia',
            'switcher' => 'Horaires et temps réel des Cercanías à Bilbao et Donostia',
            'subtitle' => 'Horaires et temps réel des Cercanías',
            'liveEmpty' => 'Cherchez une gare pour voir le prochain train.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Renfe. Les trains supprimés sont ceux que Renfe publie en direct ; l’heure d’arrivée est calculée à partir du retard de chaque train et de sa position.',
            'dataPublished' => 'Le retard de chaque train, les trains supprimés et leur position.',
            'dataMethod' => 'À partir de la dernière gare où chaque train est passé, avec le temps que mettent habituellement les trains sur chaque tronçon ; sinon, le retard publié par Renfe.',
            'dataLimits' => 'Tant qu’il n’a pas quitté sa première gare, un train suit son horaire : Renfe le publie sans retard.',
            'attribution' => 'Données : Renfe Cercanías / data.renfe.com (CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Euskadi',
        'country' => 'ES',
        'operator' => 'Renfe Cercanías',
        'title' => 'Renfe Cercanías+ · Cercanías de Bilbao y Donostia',
        'description' => 'Consulta los horarios de Cercanías Renfe en Bilbao y Donostia/Irun por parada, con los retrasos y los trenes cancelados en tiempo real.',
    ],
    'attribution' => 'Datos: Renfe Cercanías / data.renfe.com (CC-BY 4.0)',

    'features' => [
        'platforms' => true,
        'line_buttons' => true,
        'headsign_from_last_stop' => true,
        'stop_hints' => false,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'vehicle',
        'alerts' => 'stops',
        'alerts_detail' => true,
    ],

    'live' => ['trip-updates', 'vehicle-positions'],

    // El workflow «Ritmo de los buses» guarda este directo para que el motor aprenda de él (engine/renfe), que se
    // recalibra cada noche con sus capturas. El motor apunta los pasos de cada tren y da la hora desde el último
    // (engine/renfe/README.md); sin pasos, la app sigue con el retraso del feed.
    'capture' => 'gtfs-rt',
    'engine' => 'renfe',

    // Directo de Renfe (GTFS-Realtime, cada minuto): el retraso de cada tren, los cancelados y dónde va cada tren. Sus
    // viajes son los del horario, así que se empareja por viaje.
    'gtfs_rt' => [
        'trip_updates_url' => 'https://gtfsrt.renfe.com/trip_updates.pb',
        'vehicle_positions_url' => 'https://gtfsrt.renfe.com/vehicle_positions.pb',
        'matching' => 'trip',
        'cache_ttl_seconds' => 30,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 300,
    ],

    // Renfe a veces deja de actualizar el fichero de avisos: si tiene más de 2 días, sus avisos no salen.
    'renfe_alerts' => [
        'url' => 'https://gtfsrt.renfe.com/alerts.json',
        'cache_ttl_seconds' => 120,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 2 * 86400,
    ],

    // Silla de ruedas, para el planificador (build-packs): fleet y stops, all|some|unknown; gtfs, trust|ignore.
    // El GTFS (1 o 2) manda salvo con ignore, y esto nunca dice «no». Con unknown_stops_with_accessible_fleet = yes,
    // las paradas sin dato de una flota toda accesible cuentan como accesibles.
    'accessibility' => [
        'fleet' => 'some',
        'stops' => 'some',
        'gtfs' => 'trust',
        'unknown_stops_with_accessible_fleet' => 'no',
        'source' => null,
        'checked' => null,
        'note' => 'El GTFS marca cada tren como accesible o no; las estaciones sin dato no cuentan.',
    ],

    // Billete sencillo, sin tarjeta (Info y coste del planificador): kind flat, zones, od o none; price y lines (por
    // código de línea; null, sin precio) o, con gtfs, el de las fare_rules si está en prices. Comprobado en source el
    // día checked; table, lo que enseña Info (si no, de cuánto a cuánto), y cards, con qué tarjeta sale más barato.
    'fares' => [
        'kind' => 'none',
        'source' => 'https://www.renfe.com/es/es/cercanias',
        'checked' => '2026-12-17',
        'note' => 'Cercanías Bilbao y San Sebastián, por zonas (en Bilbao, de 1,65 a 3,35 € según el Consorcio de '
            . 'Transportes de Bizkaia). El GTFS no trae ni zonas ni tarifas: sin precio.',
    ],

    // El horario lo publica Renfe a diario, con los mismos viajes que su directo. La copia del NAP llega con semanas de
    // retraso y solo queda de reserva.
    'gtfs' => [
        'source' => 'https://ssl.renfe.com/ftransit/Fichero_CER_FOMENTO/fomento_transit.zip',
        // Respaldo: la copia de MoveUskadi, otro servidor. Igual byte a byte que la de Renfe el 10-12-2026 (la del NAP
        // tenía otra versión); lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://opendata.euskadi.eus/transport/moveuskadi/renfe_cercanias/gtfs_renfe_cercanias.zip',
        'agency_id' => null,
        'route_id_prefixes' => ['60T', '61T'],
        'stops' => 'renfe',
        'skip_geocode' => false,
        // Algunas variantes llegan sin uno de los extremos en el nombre ("-Bilbao La Concordia").
        'name_lines_from_stops' => true,
        // Hay trenes de días sueltos (obras, festivos): cada viaje lleva las fechas exactas del periodo publicado.
        'feed_window' => true,
        'required' => false,
    ],
];
