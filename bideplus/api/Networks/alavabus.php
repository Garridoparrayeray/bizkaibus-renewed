<?php

// Álavabus, los autobuses interurbanos de Álava (y el transporte comarcal). Horario y directo de Open Data Euskadi
// (Moveuskadi): el retraso de cada autobús y dónde va (GTFS-Realtime).
return [
    'slug' => 'alavabus',
    'order' => 11,
    'db' => 'alavabus',
    'kind' => 'bus',
    // El día que llegó a Bide+: su ficha del menú lleva «Nuevo» los días de new_days (api/Config/site.php).
    'added' => '2026-11-02',

    'brand' => [
        'icons' => 'icons-alavabus',
        'theme_color' => '#A8034F',
        'title' => ['ÁLAVABUS', 'ARABA'],
        'logomark' => '<img src="/icons-alavabus/glyph.png" alt="Álavabus+" aria-hidden="true">',
        'card_logomark' => '<img src="/icons-alavabus/icon-192.png" alt="Álavabus+" aria-hidden="true">',
        'tile_color' => '#A8034F',
        'swatch_color' => '#A8034F',
        'palette' => [
            'bg' => '#f3eef0',
            'border' => '#ddd3d7',
            'primary' => '#A8034F',
            'primary-light' => '#d88eb0',
            'primary-dark' => '#680231',
            'primary-tint' => '#f8ebf1',
            'text' => '#261c21',
            'text-secondary' => '#66595f',
            'backdrop' => 'rgba(17, 0, 8, .5)',
        ],
    ],

    'texts' => [
        'es' => [
            'liveSource' => 'Álavabus',
            'name' => 'Álavabus+',
            'tile' => 'Autobuses de Álava',
            'switcher' => 'Horarios y tiempo real de Álavabus en Álava',
            'subtitle' => 'Horarios y tiempo real de Álavabus',
            'liveEmpty' => 'Busca una parada para ver el próximo autobús.',
            'disclaimer' => 'Proyecto independiente y no oficial, sin relación con Álavabus ni con la Diputación Foral de Álava. Los tiempos en directo salen de la posición GPS de cada autobús o, si no la hay, de la previsión del operador.',
            'dataPublished' => 'La posición GPS y la hora prevista de cada autobús, con fallos: horas adelantadas una hora, paradas ya pasadas, viajes de otros días y el feed vacío o parado a ratos.',
            'dataMethod' => 'La posición GPS de cada autobús; la previsión del operador, solo sin GPS y si no se aparta más de 45 min.',
            'dataLimits' => 'Con el feed vacío o parado, horario oficial. En preparación: el algoritmo de Bizkaibus.',
        ],
        'eu' => [
            'liveSource' => 'Álavabusek',
            'name' => 'Álavabus+',
            'tile' => 'Arabako autobusak',
            'switcher' => 'Álavabusen ordutegiak eta denbora errealean Araban',
            'subtitle' => 'Álavabusen ordutegiak eta denbora errealean',
            'liveEmpty' => 'Bilatu geltoki bat hurrengo autobusa ikusteko.',
            'disclaimer' => 'Proiektu independentea eta ez-ofiziala, Álavabusekin eta Arabako Foru Aldundiarekin loturarik gabea. Zuzeneko denborak autobus bakoitzaren GPS kokapenetik ateratzen dira edo, ez badago, operadorearen aurreikuspenetik.',
            'dataPublished' => 'Autobus bakoitzaren GPS kokapena eta aurreikusitako ordua, akatsekin: ordu bat aurreratuta, dagoeneko pasatutako geltokiak, beste egun batzuetako bidaiak eta jarioa hutsik edo geldirik batzuetan.',
            'dataMethod' => 'Autobus bakoitzaren GPS kokapena; operadorearen aurreikuspena, GPSrik gabe eta 45 minutu baino gehiago aldentzen ez bada bakarrik.',
            'dataLimits' => 'Jarioa hutsik edo geldirik dagoenean, ordutegi ofiziala. Prestatzen: Bizkaibusen algoritmoa.',
            'attribution' => 'Datuak: Álavabus / Arabako Foru Aldundia, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)',
        ],
        'en' => [
            'liveSource' => 'Álavabus',
            'name' => 'Álavabus+',
            'tile' => 'Álava buses',
            'switcher' => 'Álavabus timetables and real time in Álava',
            'subtitle' => 'Álavabus timetables and real time',
            'liveEmpty' => 'Search for a stop to see the next bus.',
            'disclaimer' => 'An independent, unofficial project, not affiliated with Álavabus or with the Provincial Council of Álava. Live times come from the GPS position of every bus or, without it, from the operator\'s forecast.',
            'dataPublished' => 'The GPS position and predicted time of every bus, with errors: times an hour ahead, stops already passed, trips from other days and a feed that is empty or frozen at times.',
            'dataMethod' => 'Each bus\'s GPS position; the operator\'s forecast only without GPS and if it is no more than 45 min off.',
            'dataLimits' => 'With the feed empty or frozen, the official timetable. In preparation: the Bizkaibus algorithm.',
            'attribution' => 'Data: Álavabus / Provincial Council of Álava, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)',
        ],
        'fr' => [
            'liveSource' => 'Álavabus',
            'name' => 'Álavabus+',
            'tile' => 'Bus d’Álava',
            'switcher' => 'Horaires et temps réel d’Álavabus en Álava',
            'subtitle' => 'Horaires et temps réel d’Álavabus',
            'liveEmpty' => 'Cherchez un arrêt pour voir le prochain bus.',
            'disclaimer' => 'Projet indépendant et non officiel, sans lien avec Álavabus ni avec la Députation forale d’Álava. Les temps en direct viennent de la position GPS de chaque bus ou, à défaut, de la prévision de l’opérateur.',
            'dataPublished' => 'La position GPS et l’heure prévue de chaque bus, avec des erreurs : heures avancées d’une heure, arrêts déjà passés, trajets d’autres jours et flux vide ou figé par moments.',
            'dataMethod' => 'La position GPS de chaque bus ; la prévision de l’opérateur, seulement sans GPS et si elle ne s’écarte pas de plus de 45 min.',
            'dataLimits' => 'Avec le flux vide ou figé, horaire officiel. En préparation : l’algorithme de Bizkaibus.',
            'attribution' => 'Données : Álavabus / Députation forale d’Álava, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)',
        ],
    ],

    'seo' => [
        // El nombre del operador, el que se busca: va en los títulos y descripciones de cada parada y línea.
        // Dónde están sus paradas, para la dirección de cada una en los datos estructurados (país en ISO 3166).
        'region' => 'Araba/Álava',
        'country' => 'ES',
        'operator' => 'Álavabus',
        'title' => 'Álavabus+ · Autobuses de Álava en tiempo real',
        'description' => 'Consulta los próximos autobuses de Álavabus, los interurbanos de Álava, en tiempo real, sus horarios por línea y parada y dónde va cada autobús en el mapa.',
    ],
    'attribution' => 'Datos: Álavabus / Diputación Foral de Álava, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)',

    'features' => [
        // Publica los nombres en mayúsculas: en la app y en los buscadores van en formato título (Core\DisplayName).
        'title_case_names' => ['keep' => ['UPV', 'EHU', 'BBK', 'BEC', 'BBVA', 'CC', 'IMQ', 'IES', 'CIFP', 'EG']],
        'platforms' => false,
        'headsign_from_last_stop' => false,
        'stop_hints' => true,
        'line_map' => true,
        'schedule_text' => false,
        'trip_detail' => 'vehicle',
        'alerts' => 'network',
        'alerts_detail' => true,
    ],

    'live' => ['trip-updates', 'vehicle-positions'],

    // El workflow «Ritmo de los buses» guarda este directo (capturas-alavabus-AAAA-MM) para que el motor aprenda de él
    // con el GPS de cada autobús. La app todavía no lo usa: primero se mide si acierta más que lo de ahora.
    'capture' => 'gtfs-rt',
    // El feed llega vacío a ratos aunque haya servicio (4 y 5/11/2026, con más de 30 buses en marcha): «Vigilar el
    // directo» lo apunta como aviso, no como fallo.
    'live_often_empty' => true,

    // El directo trae el viaje del horario de cada autobús: se empareja por viaje. Sin incidencias: su feed GTFS-RT llega
    // vacío y el SIRI (SX.xml) solo trae mensajes de prueba (3/11/2026).
    'gtfs_rt' => [
        'trip_updates_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/alavabus/tripUpdate.bin',
        'vehicle_positions_url' => 'https://opendata.euskadi.eus/transport/moveuskadi/alavabus/position.bin',
        'matching' => 'trip',
        // Su feed escribe la hora de aquí como si fuera UTC: sus horas llegan adelantadas una hora (dos en verano).
        'local_clock' => true,
        // Sus horas previstas fallan a menudo: donde el autobús manda su posición, se usa la posición.
        'prefer_vehicles' => true,
        // A veces da a un autobús el número de un viaje de hace horas, con el día de hoy: un retraso de más de 45 min
        // (el tope del GPS) no vale y el viaje sale sin dato.
        'max_feed_gap_seconds' => 45 * 60,
        'cache_ttl_seconds' => 30,
        'http_timeout_seconds' => 8,
        'max_age_seconds' => 300,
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
        'kind' => 'od',
        'gtfs' => true,
        'prices' => [
            '1.60', '2.10', '2.50', '3.15', '4.85', '6.70', '7.05', '7.75', '8.45', '8.75', '9.00', '9.10', '9.55',
            '9.80', '9.90', '10.05', '10.60', '11.30', '12.70',
        ],
        'gtfs_before' => [
            '1.55' => '1.60', '2.00' => '2.10', '3.05' => '3.15', '4.65' => '4.85', '6.80' => '7.05', '8.65' => '9.00',
            '2.50' => '2.50',
            '6.85' => '7.05', '7.50' => '7.75', '8.20' => '8.45', '8.45' => '8.75', '8.80' => '9.10', '9.20' => '9.55',
            '9.50' => '9.80', '9.75' => '10.05', '10.25' => '10.60', '10.95' => '11.30', '12.30' => '12.70',
            '6.70' => '6.70', '9.90' => '9.90',
        ],
        'cards' => ['BAT', 'Barik', 'Mugi'],
        'source' => 'https://alavabus.eus/es/tarifas-y-otros',
        'checked' => '2027-01-01',
        'note' => 'Billete sencillo desde el 1-1-2027: líneas 1 a 16, 18 y 19, por zonas (de 1,60 € en la misma zona '
            . 'a 9,00 € con 5 saltos); Transporte Comarcal, 2,50 €; línea 17, de 7,05 a 12,70 €; línea 20 (desde el '
            . '1-7-2026), 6,70 y 9,90 €. El GTFS aún trae las de 2026 (gtfs_before).',
    ],

    'gtfs' => [
        // Festivos de los que su GTFS no dice nada (sin calendar_dates o pasado su periodo), con el servicio
        // de domingo: los del calendario laboral (Build\Holidays) de toda Euskadi, del territorio y del
        // municipio; sin él, los que salen de las redes de respaldo.
        'holidays' => [
            'calendar' => 'euskadi', 'territory' => 'Álava - Araba', 'municipality' => null,
            'fallback' => ['networks' => ['dbus', 'bilbobus'], 'quorum' => 2],
            // Su GTFS marca el festivo entre semana añadiendo el calendario de domingo sin quitar el de ese día: en
            // un festivo del calendario laboral, lo de ese día de la semana sin excepción no circula.
            'added_sunday_is_holiday' => true,
        ],
        'source' => 'https://opendata.euskadi.eus/transport/moveuskadi/alavabus/gtfs_alavabus.zip',
        // Respaldo: el mismo fichero en el almacenamiento de MoveUskadi, al que redirige opendata.euskadi.eus
        // (sirve si falla el portal). Comprobado byte a byte el 10-12-2026; lo vigila scripts/check-sources.php.
        'fallback_source' => 'https://s3.itbatera.euskadi.eus/02-pro-e3525cfb1b3d99109c5220a2b24bcb30-inet/transport/moveuskadi/alavabus/gtfs_alavabus.zip',
        'agency_id' => null,
        'stops' => 'generic',
        'skip_geocode' => true,
        'feed_window' => true,
        'required' => false,
    ],
];
