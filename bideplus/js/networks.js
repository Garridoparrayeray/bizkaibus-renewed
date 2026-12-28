// Generado por scripts/build-networks-js.php a partir de api/Networks. No editar a mano.
(function (global) {
    const networks = {
    "bus": {
        "kind": "bus",
        "icons": "icons-pro",
        "glyph": false,
        "themeColor": "#01573C",
        "title": [
            "BizkaiBus",
            ""
        ],
        "favoritesKey": "bizkaibus_favorites",
        "operator": "Bizkaibus",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": true,
            "trip_detail": "vehicle",
            "alerts": "lines",
            "alerts_detail": true,
            "title_case_names": {
                "keep": [
                    "UPV",
                    "EHU",
                    "BBK",
                    "BBKren",
                    "BEC",
                    "BBVA",
                    "IES",
                    "CIFP",
                    "IMQ",
                    "CC",
                    "McDonalds",
                    "O'Donnell"
                ],
                "abbreviations": {
                    "AV": "Av."
                }
            }
        },
        "local": null,
        "fares": {
            "kind": "zones",
            "gtfs": true,
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "name": "Bizkaibus+",
                "tile": "Horarios y tiempo real",
                "switcher": "Horarios y tiempo real de Bizkaibus",
                "subtitle": "Horarios y tiempo real de Bizkaibus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Bizkaibus ni con la Diputación Foral de Bizkaia. Las llegadas se calculan con la posición GPS de cada autobús.",
                "dataPublished": "La posición GPS de cada autobús, cada minuto.",
                "dataMethod": "Algoritmo propio: dónde va cada autobús y lo que tardan de verdad los autobuses en cada tramo.",
                "dataLimits": "Sin GPS de un autobús, hora estimada con lo aprendido. De 23:58 a 05:00 el operador repite datos viejos: horario oficial.",
                "attribution": "Datos: Bizkaibus / Open Data Bizkaia (CC-BY 4.0)"
            },
            "eu": {
                "name": "Bizkaibus+",
                "tile": "Ordutegiak eta zuzenekoa",
                "switcher": "Bizkaibusen ordutegiak eta zuzenekoa",
                "subtitle": "Bizkaibusen ordutegiak eta zuzenekoa",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Bizkaibusekin eta Bizkaiko Foru Aldundiarekin loturarik gabea. Iritsierak autobus bakoitzaren GPS kokapenarekin kalkulatzen dira.",
                "dataPublished": "Autobus bakoitzaren GPS kokapena, minuturo.",
                "dataMethod": "Algoritmo propioa: autobus bakoitza non doan eta autobusek tarte bakoitzean benetan behar dutena.",
                "dataLimits": "Autobus baten GPSrik gabe, ikasitakoarekin kalkulatutako ordua. 23:58etik 05:00etara operadoreak datu zaharrak errepikatzen ditu: ordutegi ofiziala.",
                "attribution": "Datuak: Bizkaibus / Open Data Bizkaia (CC-BY 4.0)"
            },
            "en": {
                "name": "Bizkaibus+",
                "tile": "Timetables and real time",
                "switcher": "Bizkaibus timetables and real time",
                "subtitle": "Bizkaibus timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Bizkaibus or with the Provincial Council of Bizkaia. Arrivals are calculated from the GPS position of every bus.",
                "dataPublished": "The GPS position of every bus, every minute.",
                "dataMethod": "Our own algorithm: where each bus is and how long buses really take on each stretch.",
                "dataLimits": "Without a bus's GPS, an estimated time from what it has learned. From 23:58 to 05:00 the operator repeats old data: official timetable.",
                "attribution": "Data: Bizkaibus / Open Data Bizkaia (CC-BY 4.0)"
            },
            "fr": {
                "name": "Bizkaibus+",
                "tile": "Horaires et temps réel",
                "switcher": "Horaires et temps réel de Bizkaibus",
                "subtitle": "Horaires et temps réel de Bizkaibus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Bizkaibus ni avec la Députation forale de Bizkaia. Les arrivées sont calculées avec la position GPS de chaque bus.",
                "dataPublished": "La position GPS de chaque bus, chaque minute.",
                "dataMethod": "Algorithme propre : où se trouve chaque bus et le temps que les bus mettent réellement sur chaque tronçon.",
                "dataLimits": "Sans GPS d’un bus, heure estimée avec ce qui a été appris. De 23 h 58 à 5 h 00, l’opérateur répète d’anciennes données : horaire officiel.",
                "attribution": "Données : Bizkaibus / Open Data Bizkaia (CC-BY 4.0)"
            }
        }
    },
    "metro": {
        "kind": "metro",
        "icons": "icons-metro",
        "glyph": false,
        "themeColor": "#C8102E",
        "title": [
            "METRO",
            ""
        ],
        "favoritesKey": "metrobilbao_favorites",
        "operator": "Metro Bilbao",
        "live": true,
        "features": {
            "platforms": true,
            "headsign_from_last_stop": true,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": false
        },
        "local": null,
        "fares": {
            "kind": "zones",
            "gtfs": true,
            "through_ticket": true,
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "el Consorcio de Transportes de Bizkaia",
                "name": "Metro+",
                "tile": "Metro Bilbao",
                "switcher": "Horarios y tiempo real de Metro Bilbao",
                "subtitle": "Horarios y tiempo real de Metro Bilbao",
                "liveEmpty": "Busca una estación para ver el próximo metro.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Metro Bilbao S.A. ni con el Consorcio de Transportes de Bizkaia. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de cada tren en sus próximas estaciones y su posición, con números de viaje que no son los del horario.",
                "dataMethod": "Cada tren se casa, en orden, con la salida del horario de su andén y su destino, sacados de su recorrido; si el GTFS-Realtime no trae trenes, los del SIRI.",
                "dataLimits": "Un tren que no encaja con ninguna salida (más de 10 min tarde o 3 min antes) sale sin horario, con sus minutos y su destino. Con el SIRI, va un par de minutos por detrás.",
                "attribution": "Datos: Metro Bilbao / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0): horario y tiempo real"
            },
            "eu": {
                "liveSource": "Bizkaiko Garraio Partzuergoak",
                "name": "Metro+",
                "tile": "Bilboko Metroa",
                "switcher": "Bilboko Metroaren ordutegiak eta denbora errealean",
                "subtitle": "Bilboko Metroaren ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geltoki bat hurrengo metroa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Metro Bilbao S.A.-rekin eta Bizkaiko Garraio Partzuergoarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Tren bakoitzaren aurreikusitako ordua hurrengo geltokietan eta haren kokapena, ordutegikoak ez diren bidaia-zenbakiekin.",
                "dataMethod": "Tren bakoitza, ordenan, bere nasako eta helmugako ordutegiko irteerarekin lotzen da, ibilbidetik ateratakoak; GTFS-Realtimeak trenik ez badakar, SIRIkoak.",
                "dataLimits": "Inongo irteerarekin bat ez datorren trena (10 min berandu baino gehiago edo 3 min lehenago) ordutegirik gabe ateratzen da, bere minutuekin eta helmugarekin. SIRIarekin, minutu pare bat atzerago doa.",
                "attribution": "Datuak: Metro Bilbao / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0): ordutegia eta denbora errealean"
            },
            "en": {
                "liveSource": "the Bizkaia Transport Consortium",
                "name": "Metro+",
                "tile": "Metro Bilbao",
                "switcher": "Metro Bilbao timetables and real time",
                "subtitle": "Metro Bilbao timetables and real time",
                "liveEmpty": "Search for a station to see the next metro.",
                "disclaimer": "An independent, unofficial project, not affiliated with Metro Bilbao S.A. or with the Bizkaia Transport Consortium. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of each train at its next stations, and its position, with trip numbers that are not the timetable's.",
                "dataMethod": "Each train is matched, in order, to the timetable departure of its platform and destination, worked out from its route; if the GTFS-Realtime feed has no trains, those from the SIRI.",
                "dataLimits": "A train that fits no departure (more than 10 min late or 3 min early) shows without a timetable, with its minutes and destination. With the SIRI, it runs a couple of minutes behind.",
                "attribution": "Data: Metro Bilbao / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0): timetable and real time"
            },
            "fr": {
                "liveSource": "le Consorcio de Transportes de Bizkaia",
                "name": "Metro+",
                "tile": "Metro Bilbao",
                "switcher": "Horaires et temps réel de Metro Bilbao",
                "subtitle": "Horaires et temps réel de Metro Bilbao",
                "liveEmpty": "Cherchez une station pour voir le prochain métro.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Metro Bilbao S.A. ni avec le Consorcio de Transportes de Bizkaia. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de chaque train à ses prochaines stations et sa position, avec des numéros de trajet qui ne sont pas ceux de l’horaire.",
                "dataMethod": "Chaque train est associé, dans l’ordre, au départ de l’horaire de son quai et de sa destination, déduits de son parcours ; si le GTFS-Realtime n’a aucun train, ceux du SIRI.",
                "dataLimits": "Un train qui ne correspond à aucun départ (plus de 10 min de retard ou 3 min d’avance) s’affiche sans horaire, avec ses minutes et sa destination. Avec le SIRI, il a quelques minutes de décalage.",
                "attribution": "Données : Metro Bilbao / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0) : horaires et temps réel"
            }
        }
    },
    "euskotren": {
        "kind": "train",
        "icons": "icons-euskotren",
        "glyph": false,
        "themeColor": "#003F8C",
        "title": [
            "EUSKOTREN",
            ""
        ],
        "favoritesKey": "euskotren_favorites",
        "operator": "Euskotren",
        "live": true,
        "features": {
            "platforms": true,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "zones",
            "gtfs": true,
            "through_ticket": true,
            "cards": [
                "Barik",
                "BAT",
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Euskotren",
                "name": "Euskotren+",
                "tile": "Horarios",
                "switcher": "Horarios de Euskotren",
                "subtitle": "Horarios de Euskotren",
                "liveEmpty": "Busca una estación para ver el próximo tren.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Euskotren S.A. Euskotren no publica el directo de sus trenes: las horas son las del horario oficial.",
                "dataPublished": "Solo su horario: su directo repite el horario y no da posiciones.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Euskotren / Open Data Euskadi (CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Euskotrenek",
                "name": "Euskotren+",
                "tile": "Ordutegiak",
                "switcher": "Euskotrenen ordutegiak",
                "subtitle": "Euskotrenen ordutegiak",
                "liveEmpty": "Bilatu geltoki bat hurrengo trena ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Euskotren S.A.-rekin loturarik gabea. Euskotrenek ez du bere trenen zuzenekoa argitaratzen: orduak ordutegi ofizialekoak dira.",
                "dataPublished": "Bere ordutegia bakarrik: zuzenekoak ordutegia errepikatzen du eta ez du kokapenik ematen.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Euskotren / Open Data Euskadi (CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Euskotren",
                "name": "Euskotren+",
                "tile": "Timetables",
                "switcher": "Euskotren timetables",
                "subtitle": "Euskotren timetables",
                "liveEmpty": "Search for a station to see the next train.",
                "disclaimer": "An independent, unofficial project, not affiliated with Euskotren S.A. Euskotren does not publish live data for its trains: times are from the official timetable.",
                "dataPublished": "Only its timetable: its live feed repeats the timetable and gives no positions.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Euskotren / Open Data Euskadi (CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Euskotren",
                "name": "Euskotren+",
                "tile": "Horaires",
                "switcher": "Horaires d’Euskotren",
                "subtitle": "Horaires d’Euskotren",
                "liveEmpty": "Cherchez une gare pour voir le prochain train.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Euskotren S.A. Euskotren ne publie pas le temps réel de ses trains : les heures sont celles de l’horaire officiel.",
                "dataPublished": "Seulement son horaire : son flux en direct répète l’horaire et ne donne pas de positions.",
                "dataMethod": "Horaire officiel.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Euskotren / Open Data Euskadi (CC-BY 4.0)"
            }
        }
    },
    "renfe": {
        "kind": "train",
        "icons": "icons-renfe",
        "glyph": true,
        "themeColor": "#74349A",
        "title": [
            "RENFE",
            ""
        ],
        "favoritesKey": "renfe_favorites",
        "operator": "Renfe Cercanías",
        "live": true,
        "features": {
            "platforms": true,
            "line_buttons": true,
            "headsign_from_last_stop": true,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "stops",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "none"
        },
        "texts": {
            "es": {
                "liveSource": "Renfe",
                "name": "Renfe Cercanías+",
                "tile": "Cercanías en Bilbao y Donostia",
                "switcher": "Horarios y tiempo real de Cercanías en Bilbao y Donostia",
                "subtitle": "Horarios y tiempo real de Cercanías",
                "liveEmpty": "Busca una parada para ver el próximo tren.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Renfe. Los trenes cancelados son los que publica Renfe en directo; la hora de llegada sale de su retraso y de por dónde va cada tren.",
                "dataPublished": "El retraso de cada tren, los cancelados y su posición.",
                "dataMethod": "Desde la última estación por la que ha pasado cada tren, con lo que suelen tardar los trenes en cada tramo; sin ella, el retraso que publica Renfe.",
                "dataLimits": "Hasta que sale de su primera estación, un tren va con su horario: Renfe lo publica sin retraso.",
                "attribution": "Datos: Renfe Cercanías / data.renfe.com (CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Renfek",
                "name": "Renfe Aldiriak+",
                "tile": "Bilbo eta Donostiako aldiriak",
                "switcher": "Bilbo eta Donostiako Aldirien ordutegiak eta denbora errealean",
                "subtitle": "Aldirien ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geltoki bat hurrengo trena ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Renferekin loturarik gabea. Bertan behera utzitako trenak Renfek zuzenean argitaratzen dituenak dira; iristeko ordua tren bakoitzaren atzerapenetik eta non doan ikusita kalkulatzen da.",
                "dataPublished": "Tren bakoitzaren atzerapena, bertan behera utzitakoak eta haren kokapena.",
                "dataMethod": "Tren bakoitza igaro den azken geltokitik, trenek tarte bakoitzean ohi duten denborarekin; hori gabe, Renfek argitaratzen duen atzerapena.",
                "dataLimits": "Lehen geltokitik irten arte, trena bere ordutegiarekin doa: Renfek atzerapenik gabe argitaratzen du.",
                "attribution": "Datuak: Renfe Aldiriak / data.renfe.com (CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Renfe",
                "name": "Renfe Cercanías+",
                "tile": "Commuter trains in Bilbao and Donostia",
                "switcher": "Commuter train timetables and real time in Bilbao and Donostia",
                "subtitle": "Commuter train timetables and real time",
                "liveEmpty": "Search for a stop to see the next train.",
                "disclaimer": "An independent, unofficial project, not affiliated with Renfe. Cancelled trains are those Renfe publishes live; arrival times come from each train's delay and where it is.",
                "dataPublished": "Each train's delay, cancellations and its position.",
                "dataMethod": "From the last station each train has passed, with how long trains usually take on each section; without it, the delay Renfe publishes.",
                "dataLimits": "Until it leaves its first station, a train runs on its timetable: Renfe publishes it with no delay.",
                "attribution": "Data: Renfe Cercanías / data.renfe.com (CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Renfe",
                "name": "Renfe Cercanías+",
                "tile": "Trains de banlieue à Bilbao et Donostia",
                "switcher": "Horaires et temps réel des Cercanías à Bilbao et Donostia",
                "subtitle": "Horaires et temps réel des Cercanías",
                "liveEmpty": "Cherchez une gare pour voir le prochain train.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Renfe. Les trains supprimés sont ceux que Renfe publie en direct ; l’heure d’arrivée est calculée à partir du retard de chaque train et de sa position.",
                "dataPublished": "Le retard de chaque train, les trains supprimés et leur position.",
                "dataMethod": "À partir de la dernière gare où chaque train est passé, avec le temps que mettent habituellement les trains sur chaque tronçon ; sinon, le retard publié par Renfe.",
                "dataLimits": "Tant qu’il n’a pas quitté sa première gare, un train suit son horaire : Renfe le publie sans retard.",
                "attribution": "Données : Renfe Cercanías / data.renfe.com (CC-BY 4.0)"
            }
        }
    },
    "lurraldebus": {
        "kind": "bus",
        "icons": "icons-lurraldebus",
        "glyph": true,
        "themeColor": "#2A9AB2",
        "title": [
            "LURRALDEBUS",
            ""
        ],
        "favoritesKey": "lurraldebus_favorites",
        "operator": "Lurraldebus",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "zones",
            "gtfs": false,
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Lurraldebus+",
                "tile": "Autobuses de Gipuzkoa",
                "switcher": "Horarios de Lurraldebus en Gipuzkoa",
                "subtitle": "Horarios de Lurraldebus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Lurraldebus ni con la Diputación Foral de Gipuzkoa. Las llegadas se calculan con la posición GPS de cada autobús; sin datos del autobús, horario oficial.",
                "dataPublished": "La posición GPS de cada autobús de sus 8 operadores, aunque a menudo llega vacía.",
                "dataMethod": "El mismo algoritmo que Bizkaibus.",
                "dataLimits": "Cuando su feed llega vacío, horario oficial.",
                "attribution": "Datos: Lurraldebus / Diputación Foral de Gipuzkoa, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "eu": {
                "name": "Lurraldebus+",
                "tile": "Gipuzkoako autobusak",
                "switcher": "Lurraldebusen ordutegiak Gipuzkoan",
                "subtitle": "Lurraldebusen ordutegiak",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Lurraldebusekin eta Gipuzkoako Foru Aldundiarekin loturarik gabea. Iritsierak autobus bakoitzaren GPS kokapenarekin kalkulatzen dira; autobusaren daturik gabe, ordutegi ofiziala.",
                "dataPublished": "Autobus bakoitzaren GPS kokapena bere 8 operadoreetan, nahiz eta askotan hutsik iritsi.",
                "dataMethod": "Bizkaibusen algoritmo bera.",
                "dataLimits": "Jarioa hutsik datorrenean, ordutegi ofiziala.",
                "attribution": "Datuak: Lurraldebus / Gipuzkoako Foru Aldundia, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)"
            },
            "en": {
                "name": "Lurraldebus+",
                "tile": "Gipuzkoa buses",
                "switcher": "Lurraldebus timetables in Gipuzkoa",
                "subtitle": "Lurraldebus timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Lurraldebus or with the Provincial Council of Gipuzkoa. Arrivals are calculated from the GPS position of every bus; without data from the bus, the official timetable.",
                "dataPublished": "The GPS position of every bus for its 8 operators, although it often comes empty.",
                "dataMethod": "The same algorithm as Bizkaibus.",
                "dataLimits": "When its feed comes empty, the official timetable.",
                "attribution": "Data: Lurraldebus / Provincial Council of Gipuzkoa, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "fr": {
                "name": "Lurraldebus+",
                "tile": "Bus du Gipuzkoa",
                "switcher": "Horaires de Lurraldebus au Gipuzkoa",
                "subtitle": "Horaires de Lurraldebus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Lurraldebus ni avec la Députation forale du Gipuzkoa. Les arrivées sont calculées avec la position GPS de chaque bus ; sans données du bus, horaire officiel.",
                "dataPublished": "La position GPS de chaque bus de ses 8 opérateurs, même si elle arrive souvent vide.",
                "dataMethod": "Le même algorithme que Bizkaibus.",
                "dataLimits": "Quand son flux arrive vide, horaire officiel.",
                "attribution": "Données : Lurraldebus / Députation forale du Gipuzkoa, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            }
        }
    },
    "tranvia-bilbao": {
        "kind": "tram",
        "icons": "icons-tranvia-bilbao",
        "glyph": true,
        "themeColor": "#4EB848",
        "title": [
            "TRANVÍA",
            "BILBAO"
        ],
        "favoritesKey": "tranviabilbao_favorites",
        "operator": "Tranvía de Bilbao",
        "live": true,
        "features": {
            "platforms": true,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "2.00",
            "cards": [
                "Barik",
                "BAT",
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Euskotren",
                "name": "Tranvía Bilbao+",
                "tile": "Horarios y tiempo real",
                "tile_title": "Tranvía",
                "tile_city": "Bilbao",
                "switcher": "Horarios y tiempo real del tranvía de Bilbao",
                "subtitle": "Horarios y tiempo real del tranvía",
                "liveEmpty": "Busca una parada para ver el próximo tranvía.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Euskotren S.A. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de algunos tranvías, en el feed de Euskotren.",
                "dataMethod": "La previsión del operador cuando es real; si no, horario oficial.",
                "dataLimits": "Muchos viajes llegan sin directo y salen con su horario.",
                "attribution": "Datos: Euskotren (Tranvía Bilbao) / Open Data Euskadi (CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Euskotrenek",
                "name": "Tranbia Bilbo+",
                "tile_title": "Tranbia",
                "tile": "Ordutegiak eta zuzenekoa",
                "tile_city": "Bilbo",
                "switcher": "Bilboko tranbiaren ordutegiak eta denbora errealean",
                "subtitle": "Tranbiaren ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geraleku bat hurrengo tranbia ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Euskotren S.A.-rekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Tranbia batzuen aurreikusitako ordua, Euskotrenen jarioan.",
                "dataMethod": "Operadorearen aurreikuspena benetakoa denean; bestela, ordutegi ofiziala.",
                "dataLimits": "Bidaia asko zuzenekorik gabe iristen dira eta beren ordutegiarekin ateratzen dira.",
                "attribution": "Datuak: Euskotren (Bilboko tranbia) / Open Data Euskadi (CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Euskotren",
                "name": "Tranvía Bilbao+",
                "tile": "Timetables and real time",
                "tile_title": "Tranvía",
                "tile_city": "Bilbao",
                "switcher": "Bilbao tram timetables and real time",
                "subtitle": "Tram timetables and real time",
                "liveEmpty": "Search for a stop to see the next tram.",
                "disclaimer": "An independent, unofficial project, not affiliated with Euskotren S.A. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of some trams, in Euskotren's feed.",
                "dataMethod": "The operator's forecast when it is real; otherwise, the official timetable.",
                "dataLimits": "Many trips come without live data and show their timetable.",
                "attribution": "Data: Euskotren (Tranvía Bilbao) / Open Data Euskadi (CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Euskotren",
                "name": "Tranvía Bilbao+",
                "tile": "Horaires et temps réel",
                "tile_title": "Tranvía",
                "tile_city": "Bilbao",
                "switcher": "Horaires et temps réel du tramway de Bilbao",
                "subtitle": "Horaires et temps réel du tramway",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain tramway.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Euskotren S.A. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de certains tramways, dans le flux d’Euskotren.",
                "dataMethod": "La prévision de l’opérateur quand elle est réelle ; sinon, horaire officiel.",
                "dataLimits": "Beaucoup de trajets arrivent sans temps réel et suivent leur horaire.",
                "attribution": "Données : Euskotren (Tranvía Bilbao) / Open Data Euskadi (CC-BY 4.0)"
            }
        }
    },
    "tranvia-vitoria": {
        "kind": "tram",
        "icons": "icons-tranvia-vitoria",
        "glyph": true,
        "themeColor": "#60AE27",
        "title": [
            "TRANVÍA",
            "VITORIA"
        ],
        "favoritesKey": "tranviavitoria_favorites",
        "operator": "Tranvía de Vitoria-Gasteiz",
        "live": true,
        "features": {
            "platforms": true,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "2.00",
            "cards": [
                "BAT",
                "Barik",
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Euskotren",
                "name": "Tranvía Vitoria+",
                "tile": "Horarios y tiempo real",
                "tile_title": "Tranvía",
                "tile_city": "Vitoria",
                "switcher": "Horarios y tiempo real del tranvía de Vitoria-Gasteiz",
                "subtitle": "Horarios y tiempo real del tranvía",
                "liveEmpty": "Busca una parada para ver el próximo tranvía.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Euskotren S.A. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de algunos tranvías, en el feed de Euskotren.",
                "dataMethod": "La previsión del operador cuando es real; si no, horario oficial.",
                "dataLimits": "Muchos viajes llegan sin directo y salen con su horario.",
                "attribution": "Datos: Euskotren (Tranvía Vitoria) / Open Data Euskadi (CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Euskotrenek",
                "name": "Tranbia Gasteiz+",
                "tile_title": "Tranbia",
                "tile": "Ordutegiak eta zuzenekoa",
                "tile_city": "Gasteiz",
                "switcher": "Gasteizko tranbiaren ordutegiak eta denbora errealean",
                "subtitle": "Tranbiaren ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geraleku bat hurrengo tranbia ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Euskotren S.A.-rekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Tranbia batzuen aurreikusitako ordua, Euskotrenen jarioan.",
                "dataMethod": "Operadorearen aurreikuspena benetakoa denean; bestela, ordutegi ofiziala.",
                "dataLimits": "Bidaia asko zuzenekorik gabe iristen dira eta beren ordutegiarekin ateratzen dira.",
                "attribution": "Datuak: Euskotren (Gasteizko tranbia) / Open Data Euskadi (CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Euskotren",
                "name": "Tranvía Vitoria+",
                "tile": "Timetables and real time",
                "tile_title": "Tranvía",
                "tile_city": "Vitoria",
                "switcher": "Vitoria-Gasteiz tram timetables and real time",
                "subtitle": "Tram timetables and real time",
                "liveEmpty": "Search for a stop to see the next tram.",
                "disclaimer": "An independent, unofficial project, not affiliated with Euskotren S.A. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of some trams, in Euskotren's feed.",
                "dataMethod": "The operator's forecast when it is real; otherwise, the official timetable.",
                "dataLimits": "Many trips come without live data and show their timetable.",
                "attribution": "Data: Euskotren (Tranvía Vitoria) / Open Data Euskadi (CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Euskotren",
                "name": "Tranvía Vitoria+",
                "tile": "Horaires et temps réel",
                "tile_title": "Tranvía",
                "tile_city": "Vitoria",
                "switcher": "Horaires et temps réel du tramway de Vitoria-Gasteiz",
                "subtitle": "Horaires et temps réel du tramway",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain tramway.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Euskotren S.A. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de certains tramways, dans le flux d’Euskotren.",
                "dataMethod": "La prévision de l’opérateur quand elle est réelle ; sinon, horaire officiel.",
                "dataLimits": "Beaucoup de trajets arrivent sans temps réel et suivent leur horaire.",
                "attribution": "Données : Euskotren (Tranvía Vitoria) / Open Data Euskadi (CC-BY 4.0)"
            }
        }
    },
    "bilbobus": {
        "kind": "bus",
        "icons": "icons-bilbobus",
        "glyph": true,
        "themeColor": "#C0362C",
        "title": [
            "BILBOBUS",
            "BILBAO"
        ],
        "favoritesKey": "bilbobus_favorites",
        "operator": "Bilbobus",
        "live": true,
        "features": {
            "title_case_names": {
                "keep": [
                    "UPV",
                    "EHU",
                    "BBK",
                    "BEC",
                    "BBVA",
                    "CC",
                    "IMQ",
                    "IES",
                    "CIFP"
                ]
            },
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.70",
            "lines": {
                "G1": null,
                "G2": null,
                "G3": null,
                "G4": null,
                "G5": null,
                "G6": null,
                "G7": null,
                "G8": null,
                "BT": null
            },
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "name": "Bilbobus+",
                "tile": "Autobuses de Bilbao",
                "switcher": "Horarios de Bilbobus en Bilbao",
                "subtitle": "Horarios de Bilbobus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Bilbobus ni con el Ayuntamiento de Bilbao. Las llegadas se calculan con la posición GPS de cada autobús; sin datos del autobús, horario oficial.",
                "dataPublished": "La posición GPS de cada autobús, con cortes frecuentes.",
                "dataMethod": "El mismo algoritmo que Bizkaibus.",
                "dataLimits": "Cuando su feed llega vacío, horario oficial.",
                "attribution": "Datos: Bilbobus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            },
            "eu": {
                "name": "Bilbobus+",
                "tile": "Bilboko autobusak",
                "switcher": "Bilbobusen ordutegiak Bilbon",
                "subtitle": "Bilbobusen ordutegiak",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Bilbobusekin eta Bilboko Udalarekin loturarik gabea. Iritsierak autobus bakoitzaren GPS kokapenarekin kalkulatzen dira; autobusaren daturik gabe, ordutegi ofiziala.",
                "dataPublished": "Autobus bakoitzaren GPS kokapena, sarritan etenda.",
                "dataMethod": "Bizkaibusen algoritmo bera.",
                "dataLimits": "Jarioa hutsik datorrenean, ordutegi ofiziala.",
                "attribution": "Datuak: Bilbobus / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)"
            },
            "en": {
                "name": "Bilbobus+",
                "tile": "Bilbao buses",
                "switcher": "Bilbobus timetables in Bilbao",
                "subtitle": "Bilbobus timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Bilbobus or with Bilbao City Council. Arrivals are calculated from the GPS position of every bus; without data from the bus, the official timetable.",
                "dataPublished": "The GPS position of every bus, with frequent outages.",
                "dataMethod": "The same algorithm as Bizkaibus.",
                "dataLimits": "When its feed comes empty, the official timetable.",
                "attribution": "Data: Bilbobus / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)"
            },
            "fr": {
                "name": "Bilbobus+",
                "tile": "Bus de Bilbao",
                "switcher": "Horaires de Bilbobus à Bilbao",
                "subtitle": "Horaires de Bilbobus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Bilbobus ni avec la mairie de Bilbao. Les arrivées sont calculées avec la position GPS de chaque bus ; sans données du bus, horaire officiel.",
                "dataPublished": "La position GPS de chaque bus, avec des coupures fréquentes.",
                "dataMethod": "Le même algorithme que Bizkaibus.",
                "dataLimits": "Quand son flux arrive vide, horaire officiel.",
                "attribution": "Données : Bilbobus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            }
        }
    },
    "tuvisa": {
        "kind": "bus",
        "icons": "icons-tuvisa",
        "glyph": true,
        "themeColor": "#00755B",
        "title": [
            "TUVISA",
            "VITORIA-GASTEIZ"
        ],
        "favoritesKey": "tuvisa_favorites",
        "operator": "Tuvisa",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": true,
            "price": "1.40",
            "lines": {
                "11": "1.40"
            },
            "cards": [
                "BAT",
                "Barik",
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Tuvisa",
                "name": "Tuvisa+",
                "tile": "Autobuses de Vitoria-Gasteiz",
                "switcher": "Horarios y tiempo real de Tuvisa en Vitoria-Gasteiz",
                "subtitle": "Horarios y tiempo real de Tuvisa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Tuvisa ni con el Ayuntamiento de Vitoria-Gasteiz. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista y la posición GPS de cada autobús.",
                "dataMethod": "La previsión del operador.",
                "dataLimits": "Sin limitaciones conocidas.",
                "attribution": "Datos: Tuvisa / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Tuvisak",
                "name": "Tuvisa+",
                "tile": "Gasteizko autobusak",
                "switcher": "Tuvisaren ordutegiak eta denbora errealean Gasteizen",
                "subtitle": "Tuvisaren ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Tuvisarekin eta Vitoria-Gasteizko Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Autobus bakoitzaren aurreikusitako ordua eta GPS kokapena.",
                "dataMethod": "Operadorearen aurreikuspena.",
                "dataLimits": "Ez dago muga ezagunik.",
                "attribution": "Datuak: Tuvisa / Open Data Euskadi, Moveuskadiren bidez (CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Tuvisa",
                "name": "Tuvisa+",
                "tile": "Vitoria-Gasteiz buses",
                "switcher": "Tuvisa timetables and real time in Vitoria-Gasteiz",
                "subtitle": "Tuvisa timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Tuvisa or with Vitoria-Gasteiz City Council. Live times are the operator's forecast.",
                "dataPublished": "The predicted time and GPS position of every bus.",
                "dataMethod": "The operator's forecast.",
                "dataLimits": "No known limitations.",
                "attribution": "Data: Tuvisa / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Tuvisa",
                "name": "Tuvisa+",
                "tile": "Bus de Vitoria-Gasteiz",
                "switcher": "Horaires et temps réel de Tuvisa à Vitoria-Gasteiz",
                "subtitle": "Horaires et temps réel de Tuvisa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Tuvisa ni avec la mairie de Vitoria-Gasteiz. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue et la position GPS de chaque bus.",
                "dataMethod": "La prévision de l’opérateur.",
                "dataLimits": "Aucune limite connue.",
                "attribution": "Données : Tuvisa / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)"
            }
        }
    },
    "dbus": {
        "kind": "bus",
        "icons": "icons-dbus",
        "glyph": true,
        "themeColor": "#0141AD",
        "title": [
            "DBUS",
            "DONOSTIA"
        ],
        "favoritesKey": "dbus_favorites",
        "operator": "Dbus",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": true,
            "price": "1.95",
            "cards": [
                "Mugi",
                "BAT",
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Dbus",
                "name": "Dbus+",
                "tile": "Autobuses de Donostia",
                "switcher": "Horarios y tiempo real de Dbus en Donostia",
                "subtitle": "Horarios y tiempo real de Dbus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Dbus ni con el Ayuntamiento de Donostia / San Sebastián. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista y la posición GPS de cada autobús.",
                "dataMethod": "La previsión del operador.",
                "dataLimits": "Sin limitaciones conocidas.",
                "attribution": "Datos: Dbus / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Dbusek",
                "name": "Dbus+",
                "tile": "Donostiako autobusak",
                "switcher": "Dbusen ordutegiak eta denbora errealean Donostian",
                "subtitle": "Dbusen ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Dbusekin eta Donostiako Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Autobus bakoitzaren aurreikusitako ordua eta GPS kokapena.",
                "dataMethod": "Operadorearen aurreikuspena.",
                "dataLimits": "Ez dago muga ezagunik.",
                "attribution": "Datuak: Dbus / Open Data Euskadi, Moveuskadiren bidez (CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Dbus",
                "name": "Dbus+",
                "tile": "Donostia buses",
                "switcher": "Dbus timetables and real time in Donostia",
                "subtitle": "Dbus timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Dbus or with Donostia / San Sebastián City Council. Live times are the operator's forecast.",
                "dataPublished": "The predicted time and GPS position of every bus.",
                "dataMethod": "The operator's forecast.",
                "dataLimits": "No known limitations.",
                "attribution": "Data: Dbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Dbus",
                "name": "Dbus+",
                "tile": "Bus de Donostia",
                "switcher": "Horaires et temps réel de Dbus à Donostia",
                "subtitle": "Horaires et temps réel de Dbus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Dbus ni avec la mairie de Donostia / Saint-Sébastien. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue et la position GPS de chaque bus.",
                "dataMethod": "La prévision de l’opérateur.",
                "dataLimits": "Aucune limite connue.",
                "attribution": "Données : Dbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)"
            }
        }
    },
    "alavabus": {
        "kind": "bus",
        "icons": "icons-alavabus",
        "glyph": true,
        "themeColor": "#A8034F",
        "title": [
            "ÁLAVABUS",
            "ARABA"
        ],
        "favoritesKey": "alavabus_favorites",
        "operator": "Álavabus",
        "live": true,
        "features": {
            "title_case_names": {
                "keep": [
                    "UPV",
                    "EHU",
                    "BBK",
                    "BEC",
                    "BBVA",
                    "CC",
                    "IMQ",
                    "IES",
                    "CIFP",
                    "EG"
                ]
            },
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "od",
            "gtfs": true,
            "cards": [
                "BAT",
                "Barik",
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Álavabus",
                "name": "Álavabus+",
                "tile": "Autobuses de Álava",
                "switcher": "Horarios y tiempo real de Álavabus en Álava",
                "subtitle": "Horarios y tiempo real de Álavabus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Álavabus ni con la Diputación Foral de Álava. Los tiempos en directo salen de la posición GPS de cada autobús o, si no la hay, de la previsión del operador.",
                "dataPublished": "La posición GPS y la hora prevista de cada autobús, con fallos: horas adelantadas una hora, paradas ya pasadas, viajes de otros días y el feed vacío o parado a ratos.",
                "dataMethod": "La posición GPS de cada autobús; la previsión del operador, solo sin GPS y si no se aparta más de 45 min.",
                "dataLimits": "Con el feed vacío o parado, horario oficial. En preparación: el algoritmo de Bizkaibus.",
                "attribution": "Datos: Álavabus / Diputación Foral de Álava, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Álavabusek",
                "name": "Álavabus+",
                "tile": "Arabako autobusak",
                "switcher": "Álavabusen ordutegiak eta denbora errealean Araban",
                "subtitle": "Álavabusen ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Álavabusekin eta Arabako Foru Aldundiarekin loturarik gabea. Zuzeneko denborak autobus bakoitzaren GPS kokapenetik ateratzen dira edo, ez badago, operadorearen aurreikuspenetik.",
                "dataPublished": "Autobus bakoitzaren GPS kokapena eta aurreikusitako ordua, akatsekin: ordu bat aurreratuta, dagoeneko pasatutako geltokiak, beste egun batzuetako bidaiak eta jarioa hutsik edo geldirik batzuetan.",
                "dataMethod": "Autobus bakoitzaren GPS kokapena; operadorearen aurreikuspena, GPSrik gabe eta 45 minutu baino gehiago aldentzen ez bada bakarrik.",
                "dataLimits": "Jarioa hutsik edo geldirik dagoenean, ordutegi ofiziala. Prestatzen: Bizkaibusen algoritmoa.",
                "attribution": "Datuak: Álavabus / Arabako Foru Aldundia, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Álavabus",
                "name": "Álavabus+",
                "tile": "Álava buses",
                "switcher": "Álavabus timetables and real time in Álava",
                "subtitle": "Álavabus timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Álavabus or with the Provincial Council of Álava. Live times come from the GPS position of every bus or, without it, from the operator's forecast.",
                "dataPublished": "The GPS position and predicted time of every bus, with errors: times an hour ahead, stops already passed, trips from other days and a feed that is empty or frozen at times.",
                "dataMethod": "Each bus's GPS position; the operator's forecast only without GPS and if it is no more than 45 min off.",
                "dataLimits": "With the feed empty or frozen, the official timetable. In preparation: the Bizkaibus algorithm.",
                "attribution": "Data: Álavabus / Provincial Council of Álava, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Álavabus",
                "name": "Álavabus+",
                "tile": "Bus d’Álava",
                "switcher": "Horaires et temps réel d’Álavabus en Álava",
                "subtitle": "Horaires et temps réel d’Álavabus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Álavabus ni avec la Députation forale d’Álava. Les temps en direct viennent de la position GPS de chaque bus ou, à défaut, de la prévision de l’opérateur.",
                "dataPublished": "La position GPS et l’heure prévue de chaque bus, avec des erreurs : heures avancées d’une heure, arrêts déjà passés, trajets d’autres jours et flux vide ou figé par moments.",
                "dataMethod": "La position GPS de chaque bus ; la prévision de l’opérateur, seulement sans GPS et si elle ne s’écarte pas de plus de 45 min.",
                "dataLimits": "Avec le flux vide ou figé, horaire officiel. En préparation : l’algorithme de Bizkaibus.",
                "attribution": "Données : Álavabus / Députation forale d’Álava, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            }
        }
    },
    "launion": {
        "kind": "bus",
        "icons": "icons-launion",
        "glyph": true,
        "themeColor": "#30609D",
        "title": [
            "LA UNIÓN",
            "BILBAO · GASTEIZ"
        ],
        "favoritesKey": "launion_favorites",
        "operator": "La Unión",
        "live": false,
        "features": {
            "title_case_names": {
                "keep": [
                    "UPV",
                    "EHU",
                    "BBK",
                    "BEC",
                    "BBVA",
                    "CC",
                    "IMQ",
                    "IES",
                    "CIFP"
                ]
            },
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "none"
        },
        "texts": {
            "es": {
                "name": "La Unión+",
                "tile": "Autobuses Bilbao - Vitoria",
                "switcher": "Horarios de La Unión entre Bizkaia y Vitoria-Gasteiz",
                "subtitle": "Horarios de La Unión",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Autobuses La Unión. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Autobuses La Unión, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "eu": {
                "name": "La Unión+",
                "tile": "Bilbo - Gasteiz autobusak",
                "switcher": "La Uniónen ordutegiak Bizkaia eta Vitoria-Gasteiz artean",
                "subtitle": "La Uniónen ordutegiak",
                "liveEmpty": "Bilatu geltoki bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Autobuses La Uniónekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Autobuses La Unión, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)"
            },
            "en": {
                "name": "La Unión+",
                "tile": "Bilbao - Vitoria buses",
                "switcher": "La Unión timetables between Bizkaia and Vitoria-Gasteiz",
                "subtitle": "La Unión timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Autobuses La Unión. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Autobuses La Unión, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "fr": {
                "name": "La Unión+",
                "tile": "Bus Bilbao - Vitoria",
                "switcher": "Horaires de La Unión entre la Bizkaia et Vitoria-Gasteiz",
                "subtitle": "Horaires de La Unión",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Autobuses La Unión. Horaire théorique officiel : il ne reflète ni les retards ni les suppressions.",
                "dataPublished": "Seulement son horaire.",
                "dataMethod": "Horaire officiel.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Autobuses La Unión, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            }
        }
    },
    "renfe-ld": {
        "kind": "train",
        "icons": "icons-renfe-ld",
        "glyph": true,
        "themeColor": "#74349A",
        "title": [
            "RENFE LD",
            ""
        ],
        "favoritesKey": "renfe-ld_favorites",
        "operator": "Renfe",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "stops",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "none"
        },
        "texts": {
            "es": {
                "liveSource": "Renfe",
                "name": "Renfe LD+",
                "tile": "Larga y media distancia en Euskadi y Navarra",
                "switcher": "Horarios y tiempo real de los trenes de larga y media distancia",
                "subtitle": "Larga y media distancia en tiempo real",
                "liveEmpty": "Busca una estación para ver el próximo tren.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Renfe. Los retrasos y los trenes cancelados son los que publica Renfe en directo.",
                "dataPublished": "El retraso de cada tren, los cancelados y su posición, en un directo de toda España.",
                "dataMethod": "El retraso que publica Renfe, en los trenes que salen de Euskadi y Navarra.",
                "dataLimits": "Algunos trenes no salen en su directo y van con su horario.",
                "attribution": "Datos: Renfe, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Renfek",
                "name": "Renfe LD+",
                "tile": "Distantzia luzeko eta ertaineko trenak Euskadin eta Nafarroan",
                "switcher": "Distantzia luzeko eta ertaineko trenen ordutegiak eta denbora errealean",
                "subtitle": "Distantzia luzeko eta ertaineko trenak denbora errealean",
                "liveEmpty": "Bilatu geltoki bat hurrengo trena ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Renferekin loturarik gabea. Atzerapenak eta bertan behera utzitako trenak Renfek zuzenean argitaratzen dituenak dira.",
                "dataPublished": "Tren bakoitzaren atzerapena, bertan behera utzitakoak eta haren kokapena, Espainia osoko zuzeneko batean.",
                "dataMethod": "Renfek argitaratzen duen atzerapena, Euskaditik eta Nafarroatik ateratzen diren trenetan.",
                "dataLimits": "Tren batzuk ez daude zuzenekoan eta beren ordutegiarekin doaz.",
                "attribution": "Datuak: Renfe, Moveuskadiren bidez (Open Data Euskadi, CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Renfe",
                "name": "Renfe LD+",
                "tile": "Long and medium distance trains in the Basque Country and Navarre",
                "switcher": "Long and medium distance train timetables and real time",
                "subtitle": "Long and medium distance trains in real time",
                "liveEmpty": "Search for a station to see the next train.",
                "disclaimer": "An independent, unofficial project, not affiliated with Renfe. Delays and cancelled trains are those Renfe publishes live.",
                "dataPublished": "Each train's delay, cancellations and its position, in a live feed for all of Spain.",
                "dataMethod": "The delay Renfe publishes, for the trains leaving the Basque Country and Navarre.",
                "dataLimits": "Some trains are missing from the live feed and show their timetable.",
                "attribution": "Data: Renfe, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Renfe",
                "name": "Renfe LD+",
                "tile": "Longue et moyenne distance en Euskadi et en Navarre",
                "switcher": "Horaires et temps réel des trains de longue et moyenne distance",
                "subtitle": "Longue et moyenne distance en temps réel",
                "liveEmpty": "Cherchez une gare pour voir le prochain train.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Renfe. Les retards et les trains supprimés sont ceux que Renfe publie en direct.",
                "dataPublished": "Le retard de chaque train, les trains supprimés et leur position, dans un flux en direct pour toute l’Espagne.",
                "dataMethod": "Le retard publié par Renfe, pour les trains au départ d’Euskadi et de Navarre.",
                "dataLimits": "Certains trains n’apparaissent pas dans le flux et suivent leur horaire.",
                "attribution": "Données : Renfe, via Moveuskadi (Open Data Euskadi, CC-BY 4.0)"
            }
        }
    },
    "txiktxak": {
        "kind": "bus",
        "icons": "icons-txiktxak",
        "glyph": true,
        "themeColor": "#268991",
        "title": [
            "TXIK TXAK",
            ""
        ],
        "favoritesKey": "txiktxak_favorites",
        "operator": "Txik Txak",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.40",
            "transfer_minutes": 90,
            "cards": [
                "Pass Liberté"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "el Syndicat des Mobilités Pays Basque-Adour",
                "name": "Txik Txak+",
                "tile": "Autobuses de Iparralde",
                "switcher": "Horarios y tiempo real de los autobuses de Iparralde",
                "subtitle": "Horarios y tiempo real",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Syndicat des Mobilités Pays Basque-Adour. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de cada autobús en cada parada, sin su posición.",
                "dataMethod": "La previsión del operador.",
                "dataLimits": "Sin posición GPS: no se ve por dónde va el autobús.",
                "attribution": "Datos: Syndicat des Mobilités Pays Basque-Adour, vía transport.data.gouv.fr (Open Database License, ODbL 1.0)"
            },
            "eu": {
                "liveSource": "Syndicat des Mobilités Pays Basque-Adour erakundeak",
                "name": "Txik Txak+",
                "tile": "Iparraldeko autobusak",
                "switcher": "Iparraldeko autobusen ordutegiak eta denbora errealean",
                "subtitle": "Ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Syndicat des Mobilités Pays Basque-Adour erakundearekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Autobus bakoitzaren aurreikusitako ordua geltoki bakoitzean, kokapenik gabe.",
                "dataMethod": "Operadorearen aurreikuspena.",
                "dataLimits": "GPS kokapenik gabe: ezin da ikusi autobusa non doan.",
                "attribution": "Datuak: Syndicat des Mobilités Pays Basque-Adour, transport.data.gouv.fr-en bidez (Open Database License, ODbL 1.0)"
            },
            "en": {
                "liveSource": "the Syndicat des Mobilités Pays Basque-Adour",
                "name": "Txik Txak+",
                "tile": "Buses in the Northern Basque Country",
                "switcher": "Timetables and real time for buses in the Northern Basque Country",
                "subtitle": "Timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Syndicat des Mobilités Pays Basque-Adour. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of each bus at each stop, without its position.",
                "dataMethod": "The operator's forecast.",
                "dataLimits": "No GPS position: you cannot see where the bus is.",
                "attribution": "Data: Syndicat des Mobilités Pays Basque-Adour, via transport.data.gouv.fr (Open Database License, ODbL 1.0)"
            },
            "fr": {
                "liveSource": "le Syndicat des Mobilités Pays Basque-Adour",
                "name": "Txik Txak+",
                "tile": "Bus d’Iparralde",
                "switcher": "Horaires et temps réel des bus d’Iparralde",
                "subtitle": "Horaires et temps réel",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec le Syndicat des Mobilités Pays Basque-Adour. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de chaque bus à chaque arrêt, sans sa position.",
                "dataMethod": "La prévision de l’opérateur.",
                "dataLimits": "Sans position GPS : on ne voit pas où se trouve le bus.",
                "attribution": "Données : Syndicat des Mobilités Pays Basque-Adour, via transport.data.gouv.fr (Open Database License, ODbL 1.0)"
            }
        }
    },
    "sncf": {
        "kind": "train",
        "icons": "icons-sncf",
        "glyph": true,
        "themeColor": "#AA147E",
        "title": [
            "SNCF",
            ""
        ],
        "favoritesKey": "sncf_favorites",
        "operator": "SNCF",
        "live": true,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "none"
        },
        "texts": {
            "es": {
                "liveSource": "SNCF",
                "name": "SNCF+",
                "tile": "Trenes de Iparralde",
                "switcher": "Horarios y tiempo real de los trenes de Iparralde",
                "subtitle": "TGV, Intercités y TER en tiempo real",
                "liveEmpty": "Busca una estación para ver el próximo tren.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con SNCF. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de cada tren en cada estación, sin su posición.",
                "dataMethod": "La previsión del operador, en los trenes que paran en las estaciones de Iparralde.",
                "dataLimits": "Sin posición GPS: no se ve por dónde va el tren.",
                "attribution": "Datos: SNCF, vía transport.data.gouv.fr (Open Database License, ODbL 1.0)"
            },
            "eu": {
                "liveSource": "SNCFk",
                "name": "SNCF+",
                "tile": "Iparraldeko trenak",
                "switcher": "Iparraldeko trenen ordutegiak eta denbora errealean",
                "subtitle": "TGV, Intercités eta TER denbora errealean",
                "liveEmpty": "Bilatu geraleku bat hurrengo trena ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, SNCF erakundearekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Tren bakoitzaren aurreikusitako ordua geltoki bakoitzean, kokapenik gabe.",
                "dataMethod": "Operadorearen aurreikuspena, Iparraldeko geltokietan gelditzen diren trenetan.",
                "dataLimits": "GPS kokapenik gabe: ezin da ikusi trena non doan.",
                "attribution": "Datuak: SNCF, transport.data.gouv.fr-en bidez (Open Database License, ODbL 1.0)"
            },
            "en": {
                "liveSource": "SNCF",
                "name": "SNCF+",
                "tile": "Trains in the Northern Basque Country",
                "switcher": "Timetables and real time for trains in the Northern Basque Country",
                "subtitle": "TGV, Intercités and TER in real time",
                "liveEmpty": "Search for a stop to see the next train.",
                "disclaimer": "An independent, unofficial project, not affiliated with SNCF. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of each train at each station, without its position.",
                "dataMethod": "The operator's forecast, for the trains that stop at the stations of Iparralde.",
                "dataLimits": "No GPS position: you cannot see where the train is.",
                "attribution": "Data: SNCF, via transport.data.gouv.fr (Open Database License, ODbL 1.0)"
            },
            "fr": {
                "liveSource": "SNCF",
                "name": "SNCF+",
                "tile": "Trains d’Iparralde",
                "switcher": "Horaires et temps réel des trains d’Iparralde",
                "subtitle": "TGV, Intercités et TER en temps réel",
                "liveEmpty": "Cherchez une gare pour voir le prochain train.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec SNCF. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de chaque train dans chaque gare, sans sa position.",
                "dataMethod": "La prévision de l’opérateur, pour les trains qui s’arrêtent dans les gares d’Iparralde.",
                "dataLimits": "Sans position GPS : on ne voit pas où se trouve le train.",
                "attribution": "Données : SNCF, via transport.data.gouv.fr (Open Database License, ODbL 1.0)"
            }
        }
    },
    "villavesas": {
        "kind": "bus",
        "icons": "icons-villavesas",
        "glyph": true,
        "themeColor": "#006634",
        "title": [
            "VILLAVESAS",
            ""
        ],
        "favoritesKey": "villavesas_favorites",
        "operator": "Villavesas",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.70",
            "cards": []
        },
        "texts": {
            "es": {
                "name": "Villavesas+",
                "tile": "Autobuses de Pamplona",
                "switcher": "Horarios de las villavesas de la Comarca de Pamplona",
                "subtitle": "Horarios de la Comarca de Pamplona",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Mancomunidad de la Comarca de Pamplona (TCC). Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Mancomunidad de la Comarca de Pamplona (TCC), vía el Punto de Acceso Nacional de Transporte Multimodal (Licencia de datos abiertos del Ministerio de Transportes y Movilidad Sostenible)"
            },
            "eu": {
                "name": "Villavesas+",
                "tile": "Iruñeko autobusak",
                "switcher": "Iruñerriko billabesen ordutegiak",
                "subtitle": "Iruñerriko ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Mancomunidad de la Comarca de Pamplona (TCC) erakundearekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Mancomunidad de la Comarca de Pamplona (TCC), Garraio Multimodalaren Sarbide Puntu Nazionalaren bidez (Garraio eta Mugikortasun Jasangarriaren Ministerioaren datu irekien lizentzia)"
            },
            "en": {
                "name": "Villavesas+",
                "tile": "Pamplona buses",
                "switcher": "Timetables for the Pamplona area buses",
                "subtitle": "Pamplona area timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Mancomunidad de la Comarca de Pamplona (TCC). Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Mancomunidad de la Comarca de Pamplona (TCC), via the Spanish National Access Point for Multimodal Transport (Open Data Licence of the Ministry of Transport and Sustainable Mobility)"
            },
            "fr": {
                "name": "Villavesas+",
                "tile": "Bus de Pampelune",
                "switcher": "Horaires des villavesas de l’agglomération de Pampelune",
                "subtitle": "Horaires de l’agglomération de Pampelune",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec la Mancomunidad de la Comarca de Pamplona (TCC). Horaire théorique officiel : il ne reflète ni les retards ni les suppressions.",
                "dataPublished": "Seulement son horaire.",
                "dataMethod": "Horaire officiel.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Mancomunidad de la Comarca de Pamplona (TCC), via le Point d’accès national espagnol aux données de transport multimodal (licence de données ouvertes du ministère des Transports et de la Mobilité durable)"
            }
        }
    },
    "navarra": {
        "kind": "bus",
        "icons": "icons-navarra",
        "glyph": true,
        "themeColor": "#E40520",
        "title": [
            "NAVARRA BUS",
            ""
        ],
        "favoritesKey": "navarra_favorites",
        "operator": "Navarra bus",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": null,
        "fares": {
            "kind": "none"
        },
        "texts": {
            "es": {
                "name": "Navarra bus+",
                "tile": "Horarios del autobús de Navarra",
                "switcher": "Horarios del autobús de Navarra",
                "subtitle": "Horarios del autobús de Navarra",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Gobierno de Navarra. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones. Algunas paradas son a demanda: hay que reservar.",
                "attribution": "Datos: Gobierno de Navarra (GTFS)"
            },
            "eu": {
                "name": "Navarra bus+",
                "tile": "Nafarroako autobusen ordutegiak",
                "switcher": "Nafarroako autobusen ordutegiak",
                "subtitle": "Nafarroako autobusen ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Nafarroako Gobernuarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe. Geraleku batzuk eskaripekoak dira: aldez aurretik erreserbatu behar da.",
                "attribution": "Datuak: Nafarroako Gobernua (GTFS)"
            },
            "en": {
                "name": "Navarra bus+",
                "tile": "Navarra bus timetables",
                "switcher": "Navarra bus timetables",
                "subtitle": "Navarra bus timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Gobierno de Navarra. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations. Some stops are on demand: you have to book.",
                "attribution": "Data: Gobierno de Navarra (GTFS)"
            },
            "fr": {
                "name": "Navarra bus+",
                "tile": "Horaires des bus de Navarre",
                "switcher": "Horaires des bus de Navarre",
                "subtitle": "Horaires des bus de Navarre",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec le Gobierno de Navarra. Horaire théorique officiel : il ne reflète ni les retards ni les suppressions.",
                "dataPublished": "Seulement son horaire.",
                "dataMethod": "Horaire officiel.",
                "dataLimits": "Ni retards ni suppressions. Certains arrêts sont à la demande : il faut réserver.",
                "attribution": "Données : Gobierno de Navarra (GTFS)"
            }
        }
    },
    "kbus": {
        "kind": "bus",
        "icons": "icons-kbus",
        "glyph": true,
        "themeColor": "#189743",
        "title": [
            "KBUS",
            "BARAKALDO"
        ],
        "favoritesKey": "kbus_favorites",
        "operator": "Kbus",
        "live": true,
        "features": {
            "title_case_names": {
                "keep": [
                    "UPV",
                    "EHU",
                    "BEC",
                    "CC",
                    "IES",
                    "CIFP"
                ]
            },
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "ezkerraldea"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.42",
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Kbus",
                "name": "Kbus+",
                "town": "Barakaldo",
                "tile": "Autobuses de Barakaldo",
                "switcher": "Horarios y tiempo real de Kbus en Barakaldo",
                "subtitle": "Horarios y tiempo real de Kbus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Kbus ni con el Ayuntamiento de Barakaldo. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de cada vehículo.",
                "dataMethod": "La previsión del operador.",
                "dataLimits": "Sin limitaciones conocidas.",
                "attribution": "Datos: Kbus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Kbusek",
                "name": "Kbus+",
                "town": "Barakaldo",
                "tile": "Barakaldoko autobusak",
                "switcher": "Kbusen ordutegiak eta denbora errealean Barakaldon",
                "subtitle": "Kbusen ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Kbusekin eta Barakaldoko Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Ibilgailu bakoitzaren aurreikusitako ordua.",
                "dataMethod": "Operadorearen aurreikuspena.",
                "dataLimits": "Ez dago muga ezagunik.",
                "attribution": "Datuak: Kbus / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Kbus",
                "name": "Kbus+",
                "town": "Barakaldo",
                "tile": "Barakaldo buses",
                "switcher": "Kbus timetables and real time in Barakaldo",
                "subtitle": "Kbus timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Kbus or with Barakaldo City Council. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of each vehicle.",
                "dataMethod": "The operator's forecast.",
                "dataLimits": "No known limitations.",
                "attribution": "Data: Kbus / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Kbus",
                "name": "Kbus+",
                "town": "Barakaldo",
                "tile": "Bus de Barakaldo",
                "switcher": "Horaires et temps réel de Kbus à Barakaldo",
                "subtitle": "Horaires et temps réel de Kbus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Kbus ni avec la mairie de Barakaldo. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de chaque véhicule.",
                "dataMethod": "La prévision de l’opérateur.",
                "dataLimits": "Aucune limite connue.",
                "attribution": "Données : Kbus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            }
        }
    },
    "erandio": {
        "kind": "bus",
        "icons": "icons-erandio",
        "glyph": true,
        "themeColor": "#AC3D3E",
        "title": [
            "ERANDIO",
            ""
        ],
        "favoritesKey": "erandio_favorites",
        "operator": "Erandio Busa",
        "live": true,
        "features": {
            "title_case_names": {
                "keep": [
                    "UPV",
                    "EHU",
                    "BEC",
                    "CC",
                    "IES",
                    "CIFP"
                ]
            },
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "vehicle",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "eskuinaldea"
        },
        "fares": {
            "kind": "od",
            "gtfs": false,
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "liveSource": "Erandio Busa",
                "name": "Erandio+",
                "town": "Erandio",
                "tile": "Autobuses de Erandio",
                "switcher": "Horarios y tiempo real de Erandio Busa en Erandio",
                "subtitle": "Horarios y tiempo real de Erandio Busa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Erandio Busa ni con el Ayuntamiento de Erandio. Los tiempos en directo son una previsión del operador.",
                "dataPublished": "La hora prevista de cada vehículo.",
                "dataMethod": "La previsión del operador.",
                "dataLimits": "Sin limitaciones conocidas.",
                "attribution": "Datos: Erandio Busa / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            },
            "eu": {
                "liveSource": "Erandio Busak",
                "name": "Erandio+",
                "town": "Erandio",
                "tile": "Erandioko autobusak",
                "switcher": "Erandio Busaren ordutegiak eta denbora errealean Erandion",
                "subtitle": "Erandio Busaren ordutegiak eta denbora errealean",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Erandio Busarekin eta Erandioko Udalarekin loturarik gabea. Zuzeneko denborak operadorearen aurreikuspena dira.",
                "dataPublished": "Ibilgailu bakoitzaren aurreikusitako ordua.",
                "dataMethod": "Operadorearen aurreikuspena.",
                "dataLimits": "Ez dago muga ezagunik.",
                "attribution": "Datuak: Erandio Busa / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)"
            },
            "en": {
                "liveSource": "Erandio Busa",
                "name": "Erandio+",
                "town": "Erandio",
                "tile": "Erandio buses",
                "switcher": "Erandio Busa timetables and real time in Erandio",
                "subtitle": "Erandio Busa timetables and real time",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Erandio Busa or with Erandio City Council. Live times are the operator's forecast.",
                "dataPublished": "The predicted time of each vehicle.",
                "dataMethod": "The operator's forecast.",
                "dataLimits": "No known limitations.",
                "attribution": "Data: Erandio Busa / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)"
            },
            "fr": {
                "liveSource": "Erandio Busa",
                "name": "Erandio+",
                "town": "Erandio",
                "tile": "Bus d’Erandio",
                "switcher": "Horaires et temps réel d’Erandio Busa à Erandio",
                "subtitle": "Horaires et temps réel d’Erandio Busa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Erandio Busa ni avec la mairie d’Erandio. Les temps en direct sont une prévision de l’opérateur.",
                "dataPublished": "L’heure prévue de chaque véhicule.",
                "dataMethod": "La prévision de l’opérateur.",
                "dataLimits": "Aucune limite connue.",
                "attribution": "Données : Erandio Busa / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            }
        }
    },
    "lejoan": {
        "kind": "bus",
        "icons": "icons-lejoan",
        "glyph": true,
        "themeColor": "#00747A",
        "title": [
            "LEJOAN",
            "LEIOA"
        ],
        "favoritesKey": "lejoan_favorites",
        "operator": "Lejoan Busa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "eskuinaldea"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.00",
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "name": "Lejoan+",
                "town": "Leioa",
                "tile": "Autobuses de Leioa",
                "switcher": "Horarios de Lejoan Busa en Leioa",
                "subtitle": "Horarios de Lejoan Busa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Lejoan Busa ni con el Ayuntamiento de Leioa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Lejoan Busa / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            },
            "eu": {
                "name": "Lejoan+",
                "town": "Leioa",
                "tile": "Leioako autobusak",
                "switcher": "Lejoan Busaren ordutegiak Leioan",
                "subtitle": "Lejoan Busaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Lejoan Busarekin eta Leioako Udalarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Lejoan Busa / Bizkaiko Garraio Partzuergoa (data.ctb.eus, CC-BY 4.0)"
            },
            "en": {
                "name": "Lejoan+",
                "town": "Leioa",
                "tile": "Leioa buses",
                "switcher": "Lejoan Busa timetables in Leioa",
                "subtitle": "Lejoan Busa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Lejoan Busa or with Leioa City Council. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Lejoan Busa / Bizkaia Transport Consortium (data.ctb.eus, CC-BY 4.0)"
            },
            "fr": {
                "name": "Lejoan+",
                "town": "Leioa",
                "tile": "Bus de Leioa",
                "switcher": "Horaires de Lejoan Busa à Leioa",
                "subtitle": "Horaires de Lejoan Busa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Lejoan Busa ni avec la mairie de Leioa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Lejoan Busa / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0)"
            }
        }
    },
    "irunbus": {
        "kind": "bus",
        "icons": "icons-irunbus",
        "glyph": false,
        "themeColor": "#FF4537",
        "title": [
            "IRUNBUS",
            "IRUN"
        ],
        "favoritesKey": "irunbus_favorites",
        "operator": "Irunbus",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "bidasoa"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.65",
            "lines": {
                "GA": "2.10"
            },
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Irunbus+",
                "town": "Irun",
                "tile": "Autobuses de Irun",
                "switcher": "Horarios de Irunbus en Irun",
                "subtitle": "Horarios de Irunbus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Irunbus ni con el Ayuntamiento de Irun. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Irunbus / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0)"
            },
            "eu": {
                "name": "Irunbus+",
                "town": "Irun",
                "tile": "Irungo autobusak",
                "switcher": "Irunbusen ordutegiak Irunen",
                "subtitle": "Irunbusen ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Irunbusekin eta Irungo Udalarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Irunbus / Open Data Euskadi, Moveuskadiren bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Irunbus+",
                "town": "Irun",
                "tile": "Irun buses",
                "switcher": "Irunbus timetables in Irun",
                "subtitle": "Irunbus timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Irunbus or with Irun City Council. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Irunbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)"
            },
            "fr": {
                "name": "Irunbus+",
                "town": "Irun",
                "tile": "Bus d’Irun",
                "switcher": "Horaires d’Irunbus à Irun",
                "subtitle": "Horaires d’Irunbus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Irunbus ni avec la mairie d’Irun. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Irunbus / Open Data Euskadi, via Moveuskadi (CC-BY 4.0)"
            }
        }
    },
    "errenteria": {
        "kind": "bus",
        "icons": "icons-errenteria",
        "glyph": true,
        "themeColor": "#048942",
        "title": [
            "ERRENTERIA",
            ""
        ],
        "favoritesKey": "errenteria_favorites",
        "operator": "Errenteria Urbanoa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "bidasoa"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.65",
            "lines": {
                "U1": "2.10",
                "U2": "2.10"
            },
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Errenteria+",
                "town": "Errenteria",
                "tile": "Autobuses de Errenteria",
                "switcher": "Horarios de Errenteria Urbanoa en Errenteria",
                "subtitle": "Horarios de Errenteria Urbanoa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Errenteria Urbanoa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Errenteria Urbanoa, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Errenteria+",
                "town": "Errenteria",
                "tile": "Errenteriako autobusak",
                "switcher": "Errenteria Urbanoaren ordutegiak Errenterian",
                "subtitle": "Errenteria Urbanoaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Errenteria Urbanoarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Errenteria Urbanoa, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Errenteria+",
                "town": "Errenteria",
                "tile": "Errenteria buses",
                "switcher": "Errenteria Urbanoa timetables in Errenteria",
                "subtitle": "Errenteria Urbanoa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Errenteria Urbanoa. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Errenteria Urbanoa, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Errenteria+",
                "town": "Errenteria",
                "tile": "Bus d’Errenteria",
                "switcher": "Horaires d’Errenteria Urbanoa à Errenteria",
                "subtitle": "Horaires d’Errenteria Urbanoa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Errenteria Urbanoa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Errenteria Urbanoa, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "oiartzun": {
        "kind": "bus",
        "icons": "icons-oiartzun",
        "glyph": true,
        "themeColor": "#588102",
        "title": [
            "OIARTZUN",
            ""
        ],
        "favoritesKey": "oiartzun_favorites",
        "operator": "Xorrola",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "bidasoa"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Oiartzun+",
                "town": "Oiartzun",
                "tile": "Autobuses de Oiartzun",
                "switcher": "Horarios de Xorrola en Oiartzun",
                "subtitle": "Horarios de Xorrola",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Xorrola. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Xorrola, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Oiartzun+",
                "town": "Oiartzun",
                "tile": "Oiartzungo autobusak",
                "switcher": "Xorrolaren ordutegiak Oiartzunen",
                "subtitle": "Xorrolaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Xorrolarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Xorrola, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Oiartzun+",
                "town": "Oiartzun",
                "tile": "Oiartzun buses",
                "switcher": "Xorrola timetables in Oiartzun",
                "subtitle": "Xorrola timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Xorrola. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Xorrola, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Oiartzun+",
                "town": "Oiartzun",
                "tile": "Bus d’Oiartzun",
                "switcher": "Horaires de Xorrola à Oiartzun",
                "subtitle": "Horaires de Xorrola",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Xorrola. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Xorrola, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "hernani": {
        "kind": "bus",
        "icons": "icons-hernani",
        "glyph": true,
        "themeColor": "#231f20",
        "title": [
            "HERNANI",
            ""
        ],
        "favoritesKey": "hernani_favorites",
        "operator": "Hernaniko Hiribusa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "donostialdea"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "lines": {
                "SIDRERIAS": null
            },
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Hernani+",
                "town": "Hernani",
                "tile": "Autobuses de Hernani",
                "switcher": "Horarios de Hernaniko Hiribusa en Hernani",
                "subtitle": "Horarios de Hernaniko Hiribusa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Hernaniko Hiribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Hernaniko Hiribusa, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Hernani+",
                "town": "Hernani",
                "tile": "Hernaniko autobusak",
                "switcher": "Hernaniko Hiribusaren ordutegiak Hernanin",
                "subtitle": "Hernaniko Hiribusaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Hernaniko Hiribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Hernaniko Hiribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Hernani+",
                "town": "Hernani",
                "tile": "Hernani buses",
                "switcher": "Hernaniko Hiribusa timetables in Hernani",
                "subtitle": "Hernaniko Hiribusa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Hernaniko Hiribusa. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Hernaniko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Hernani+",
                "town": "Hernani",
                "tile": "Bus d’Hernani",
                "switcher": "Horaires d’Hernaniko Hiribusa à Hernani",
                "subtitle": "Horaires d’Hernaniko Hiribusa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Hernaniko Hiribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Hernaniko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "lasarte": {
        "kind": "bus",
        "icons": "icons-lasarte",
        "glyph": true,
        "themeColor": "#D10101",
        "title": [
            "LASARTE",
            "LASARTE-ORIA"
        ],
        "favoritesKey": "lasarte_favorites",
        "operator": "Muittu Manttangorri",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "donostialdea"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "lines": {
                "L4G": "2.10"
            },
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Lasarte+",
                "town": "Lasarte-Oria",
                "tile": "Autobuses de Lasarte-Oria",
                "switcher": "Horarios de Muittu Manttangorri en Lasarte-Oria",
                "subtitle": "Horarios de Muittu Manttangorri",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Muittu Manttangorri. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Muittu Manttangorri, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Lasarte+",
                "town": "Lasarte-Oria",
                "tile": "Lasarte-Oriako autobusak",
                "switcher": "Muittu Manttangorriren ordutegiak Lasarte-Orian",
                "subtitle": "Muittu Manttangorriren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Muittu Manttangorrirekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Muittu Manttangorri, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Lasarte+",
                "town": "Lasarte-Oria",
                "tile": "Lasarte-Oria buses",
                "switcher": "Muittu Manttangorri timetables in Lasarte-Oria",
                "subtitle": "Muittu Manttangorri timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Muittu Manttangorri. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Muittu Manttangorri, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Lasarte+",
                "town": "Lasarte-Oria",
                "tile": "Bus de Lasarte-Oria",
                "switcher": "Horaires de Muittu Manttangorri à Lasarte-Oria",
                "subtitle": "Horaires de Muittu Manttangorri",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Muittu Manttangorri. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Muittu Manttangorri, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "zarautz": {
        "kind": "bus",
        "icons": "icons-zarautz",
        "glyph": true,
        "themeColor": "#577f2a",
        "title": [
            "ZARAUTZ",
            ""
        ],
        "favoritesKey": "zarautz_favorites",
        "operator": "Zarauzko Hiribusa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "donostialdea"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Zarautz+",
                "town": "Zarautz",
                "tile": "Autobuses de Zarautz",
                "switcher": "Horarios de Zarauzko Hiribusa en Zarautz",
                "subtitle": "Horarios de Zarauzko Hiribusa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Zarauzko Hiribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Zarauzko Hiribusa, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Zarautz+",
                "town": "Zarautz",
                "tile": "Zarautzko autobusak",
                "switcher": "Zarauzko Hiribusaren ordutegiak Zarautzen",
                "subtitle": "Zarauzko Hiribusaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Zarauzko Hiribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Zarauzko Hiribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Zarautz+",
                "town": "Zarautz",
                "tile": "Zarautz buses",
                "switcher": "Zarauzko Hiribusa timetables in Zarautz",
                "subtitle": "Zarauzko Hiribusa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Zarauzko Hiribusa. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Zarauzko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Zarautz+",
                "town": "Zarautz",
                "tile": "Bus de Zarautz",
                "switcher": "Horaires de Zarauzko Hiribusa à Zarautz",
                "subtitle": "Horaires de Zarauzko Hiribusa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Zarauzko Hiribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Zarauzko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "eibar": {
        "kind": "bus",
        "icons": "icons-eibar",
        "glyph": true,
        "themeColor": "#1C2F6D",
        "title": [
            "EIBAR",
            ""
        ],
        "favoritesKey": "eibar_favorites",
        "operator": "Udalbus",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "deba"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Eibar+",
                "town": "Eibar",
                "tile": "Autobuses de Eibar",
                "switcher": "Horarios de Udalbus en Eibar",
                "subtitle": "Horarios de Udalbus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Udalbus. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Udalbus, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Eibar+",
                "town": "Eibar",
                "tile": "Eibarko autobusak",
                "switcher": "Udalbusen ordutegiak Eibarren",
                "subtitle": "Udalbusen ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Udalbusekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Udalbus, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Eibar+",
                "town": "Eibar",
                "tile": "Eibar buses",
                "switcher": "Udalbus timetables in Eibar",
                "subtitle": "Udalbus timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Udalbus. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Udalbus, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Eibar+",
                "town": "Eibar",
                "tile": "Bus d’Eibar",
                "switcher": "Horaires d’Udalbus à Eibar",
                "subtitle": "Horaires d’Udalbus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Udalbus. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Udalbus, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "arrasate": {
        "kind": "bus",
        "icons": "icons-arrasate",
        "glyph": true,
        "themeColor": "#6E4282",
        "title": [
            "ARRASATE",
            ""
        ],
        "favoritesKey": "arrasate_favorites",
        "operator": "Arrasateko Hiribusa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "deba"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Arrasate+",
                "town": "Arrasate",
                "tile": "Autobuses de Arrasate",
                "switcher": "Horarios de Arrasateko Hiribusa en Arrasate",
                "subtitle": "Horarios de Arrasateko Hiribusa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Arrasateko Hiribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Arrasateko Hiribusa, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Arrasate+",
                "town": "Arrasate",
                "tile": "Arrasateko autobusak",
                "switcher": "Arrasateko Hiribusaren ordutegiak Arrasaten",
                "subtitle": "Arrasateko Hiribusaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Arrasateko Hiribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Arrasateko Hiribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Arrasate+",
                "town": "Arrasate",
                "tile": "Arrasate buses",
                "switcher": "Arrasateko Hiribusa timetables in Arrasate",
                "subtitle": "Arrasateko Hiribusa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Arrasateko Hiribusa. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Arrasateko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Arrasate+",
                "town": "Arrasate",
                "tile": "Bus d’Arrasate",
                "switcher": "Horaires d’Arrasateko Hiribusa à Arrasate",
                "subtitle": "Horaires d’Arrasateko Hiribusa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Arrasateko Hiribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Arrasateko Hiribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "onati": {
        "kind": "bus",
        "icons": "icons-onati",
        "glyph": true,
        "themeColor": "#28454F",
        "title": [
            "OÑATI",
            ""
        ],
        "favoritesKey": "onati_favorites",
        "operator": "Oñatiko Herribusa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": true,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "deba"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "1.45",
            "cards": [
                "Mugi"
            ]
        },
        "texts": {
            "es": {
                "name": "Oñati+",
                "town": "Oñati",
                "tile": "Autobuses de Oñati",
                "switcher": "Horarios de Oñatiko Herribusa en Oñati",
                "subtitle": "Horarios de Oñatiko Herribusa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Oñatiko Herribusa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Oñatiko Herribusa, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Oñati+",
                "town": "Oñati",
                "tile": "Oñatiko autobusak",
                "switcher": "Oñatiko Herribusaren ordutegiak Oñatin",
                "subtitle": "Oñatiko Herribusaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Oñatiko Herribusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Oñatiko Herribusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Oñati+",
                "town": "Oñati",
                "tile": "Oñati buses",
                "switcher": "Oñatiko Herribusa timetables in Oñati",
                "subtitle": "Oñatiko Herribusa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Oñatiko Herribusa. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Oñatiko Herribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Oñati+",
                "town": "Oñati",
                "tile": "Bus d’Oñati",
                "switcher": "Horaires d’Oñatiko Herribusa à Oñati",
                "subtitle": "Horaires d’Oñatiko Herribusa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Oñatiko Herribusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Oñatiko Herribusa, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "etxebarri": {
        "kind": "bus",
        "icons": "icons-etxebarri",
        "glyph": true,
        "themeColor": "#2745AF",
        "title": [
            "ETXEBARRI",
            ""
        ],
        "favoritesKey": "etxebarri_favorites",
        "operator": "EtxeBarriBus",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "bilbo-inguruak"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "0.70",
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "name": "Etxebarri+",
                "town": "Etxebarri",
                "tile": "Autobuses de Etxebarri",
                "switcher": "Horarios de EtxeBarriBus en Etxebarri",
                "subtitle": "Horarios de EtxeBarriBus",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con EtxeBarriBus. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: EtxeBarriBus, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Etxebarri+",
                "town": "Etxebarri",
                "tile": "Etxebarriko autobusak",
                "switcher": "EtxeBarriBusen ordutegiak Etxebarrin",
                "subtitle": "EtxeBarriBusen ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, EtxeBarriBusekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: EtxeBarriBus, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Etxebarri+",
                "town": "Etxebarri",
                "tile": "Etxebarri buses",
                "switcher": "EtxeBarriBus timetables in Etxebarri",
                "subtitle": "EtxeBarriBus timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with EtxeBarriBus. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: EtxeBarriBus, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Etxebarri+",
                "town": "Etxebarri",
                "tile": "Bus d’Etxebarri",
                "switcher": "Horaires d’EtxeBarriBus à Etxebarri",
                "subtitle": "Horaires d’EtxeBarriBus",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec EtxeBarriBus. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : EtxeBarriBus, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "bermeo": {
        "kind": "bus",
        "icons": "icons-bermeo",
        "glyph": true,
        "themeColor": "#014171",
        "title": [
            "BERMEO",
            ""
        ],
        "favoritesKey": "bermeo_favorites",
        "operator": "Bermibusa",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": true,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "kostaldea"
        },
        "fares": {
            "kind": "none"
        },
        "texts": {
            "es": {
                "name": "Bermeo+",
                "town": "Bermeo",
                "tile": "Autobuses de Bermeo",
                "switcher": "Horarios de Bermibusa en Bermeo",
                "subtitle": "Horarios de Bermibusa",
                "liveEmpty": "Busca una parada para ver el próximo autobús.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con Bermibusa. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Bermibusa, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Bermeo+",
                "town": "Bermeo",
                "tile": "Bermeoko autobusak",
                "switcher": "Bermibusaren ordutegiak Bermeon",
                "subtitle": "Bermibusaren ordutegiak",
                "liveEmpty": "Bilatu geraleku bat hurrengo autobusa ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Bermibusarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Bermibusa, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Bermeo+",
                "town": "Bermeo",
                "tile": "Bermeo buses",
                "switcher": "Bermibusa timetables in Bermeo",
                "subtitle": "Bermibusa timetables",
                "liveEmpty": "Search for a stop to see the next bus.",
                "disclaimer": "An independent, unofficial project, not affiliated with Bermibusa. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Bermibusa, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Bermeo+",
                "town": "Bermeo",
                "tile": "Bus de Bermeo",
                "switcher": "Horaires de Bermibusa à Bermeo",
                "subtitle": "Horaires de Bermibusa",
                "liveEmpty": "Cherchez un arrêt pour voir le prochain bus.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec Bermibusa. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Bermibusa, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    },
    "artxanda": {
        "kind": "train",
        "icons": "icons-artxanda",
        "glyph": true,
        "themeColor": "#E30613",
        "title": [
            "ARTXANDA",
            "BILBAO"
        ],
        "favoritesKey": "artxanda_favorites",
        "operator": "Funicular de Artxanda",
        "live": false,
        "features": {
            "platforms": false,
            "headsign_from_last_stop": false,
            "stop_hints": false,
            "line_map": true,
            "schedule_text": false,
            "trip_detail": "stops",
            "alerts": "network",
            "alerts_detail": true
        },
        "local": {
            "pack": "bilbo-inguruak"
        },
        "fares": {
            "kind": "flat",
            "gtfs": false,
            "price": "3.50",
            "cards": [
                "Barik"
            ]
        },
        "texts": {
            "es": {
                "name": "Artxanda+",
                "town": "Bilbao",
                "tile": "Funicular de Bilbao",
                "switcher": "Horarios del Funicular de Artxanda en Bilbao",
                "subtitle": "Horarios del Funicular de Artxanda",
                "liveEmpty": "Busca una estación para ver el próximo funicular.",
                "disclaimer": "Proyecto independiente y no oficial, sin relación con el Funicular de Artxanda. Horario programado oficial: no refleja retrasos ni cancelaciones.",
                "dataPublished": "Solo su horario.",
                "dataMethod": "Horario oficial.",
                "dataLimits": "Sin retrasos ni cancelaciones.",
                "attribution": "Datos: Funicular de Artxanda, vía opendata.euskadi.eus (CC-BY 4.0)"
            },
            "eu": {
                "name": "Artxanda+",
                "town": "Bilbo",
                "tile": "Bilboko funikularra",
                "switcher": "Artxandako Funikularraren ordutegiak Bilbon",
                "subtitle": "Artxandako Funikularraren ordutegiak",
                "liveEmpty": "Bilatu geltoki bat hurrengo funikularra ikusteko.",
                "disclaimer": "Proiektu independentea eta ez-ofiziala, Artxandako Funikularrarekin loturarik gabea. Ordutegi ofizial programatua: ez ditu atzerapenak eta bertan behera utzitakoak jasotzen.",
                "dataPublished": "Bere ordutegia bakarrik.",
                "dataMethod": "Ordutegi ofiziala.",
                "dataLimits": "Atzerapenik eta bertan behera utzitakorik gabe.",
                "attribution": "Datuak: Artxandako Funikularra, opendata.euskadi.eus-en bidez (CC-BY 4.0)"
            },
            "en": {
                "name": "Artxanda+",
                "town": "Bilbao",
                "tile": "Bilbao funicular",
                "switcher": "Artxanda Funicular timetables in Bilbao",
                "subtitle": "Artxanda Funicular timetables",
                "liveEmpty": "Search for a station to see the next funicular.",
                "disclaimer": "An independent, unofficial project, not affiliated with the Artxanda Funicular. Official scheduled timetable: it does not reflect delays or cancellations.",
                "dataPublished": "Only its timetable.",
                "dataMethod": "The official timetable.",
                "dataLimits": "No delays or cancellations.",
                "attribution": "Data: Funicular de Artxanda, via opendata.euskadi.eus (CC-BY 4.0)"
            },
            "fr": {
                "name": "Artxanda+",
                "town": "Bilbao",
                "tile": "Funiculaire de Bilbao",
                "switcher": "Horaires du funiculaire d’Artxanda à Bilbao",
                "subtitle": "Horaires du funiculaire d’Artxanda",
                "liveEmpty": "Cherchez une station pour voir le prochain funiculaire.",
                "disclaimer": "Projet indépendant et non officiel, sans lien avec le funiculaire d’Artxanda. Horaires théoriques officiels : ils ne tiennent compte ni des retards ni des suppressions.",
                "dataPublished": "Seulement ses horaires.",
                "dataMethod": "Les horaires officiels.",
                "dataLimits": "Ni retards ni suppressions.",
                "attribution": "Données : Funicular de Artxanda, via opendata.euskadi.eus (CC-BY 4.0)"
            }
        }
    }
};
    const texts = {"es":{"net.apps":"Bizkaibus+, Metro+, Euskotren+, Renfe Cercanías+, Lurraldebus+, Tranvía Bilbao+, Tranvía Vitoria+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, La Unión+, Renfe LD+, Txik Txak+, SNCF+, Villavesas+, Navarra bus+, Kbus+, Erandio+, Lejoan+, Irunbus+, Errenteria+, Oiartzun+, Hernani+, Lasarte+, Zarautz+, Eibar+, Arrasate+, Oñati+, Etxebarri+, Bermeo+ y Artxanda+","net.apps.live":"Bizkaibus+, Metro+, Renfe Cercanías+, Lurraldebus+, Tranvía Bilbao+, Tranvía Vitoria+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, Renfe LD+, Txik Txak+, SNCF+, Kbus+ y Erandio+","net.apps.reduced":"Bizkaibus+, Metro+, Euskotren+, Tuvisa+, Dbus+, Txik Txak+, Kbus+ y Erandio+","pack.ezkerraldea.name":"Margen izquierda","pack.ezkerraldea.mark":"MI","pack.eskuinaldea.name":"Margen derecha","pack.eskuinaldea.mark":"MD","pack.kostaldea.name":"Costa de Bizkaia","pack.kostaldea.mark":"CB","pack.bilbo-inguruak.name":"Bilbao y alrededores","pack.bilbo-inguruak.mark":"BA","pack.bidasoa.name":"Bidasoa y Oarsoaldea","pack.bidasoa.mark":"BO","pack.donostialdea.name":"Donostialdea y la costa","pack.donostialdea.mark":"DC","pack.deba.name":"Debabarrena y Debagoiena","pack.deba.mark":"DE","territory.bizkaia.name":"Bizkaia","territory.gipuzkoa.name":"Gipuzkoa"},"eu":{"net.apps":"Bizkaibus+, Metro+, Euskotren+, Renfe Aldiriak+, Lurraldebus+, Tranbia Bilbo+, Tranbia Gasteiz+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, La Unión+, Renfe LD+, Txik Txak+, SNCF+, Villavesas+, Navarra bus+, Kbus+, Erandio+, Lejoan+, Irunbus+, Errenteria+, Oiartzun+, Hernani+, Lasarte+, Zarautz+, Eibar+, Arrasate+, Oñati+, Etxebarri+, Bermeo+ eta Artxanda+","net.apps.live":"Bizkaibus+, Metro+, Renfe Aldiriak+, Lurraldebus+, Tranbia Bilbo+, Tranbia Gasteiz+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, Renfe LD+, Txik Txak+, SNCF+, Kbus+ eta Erandio+","net.apps.reduced":"Bizkaibus+, Metro+, Euskotren+, Tuvisa+, Dbus+, Txik Txak+, Kbus+ eta Erandio+","pack.ezkerraldea.name":"Ezkerraldea","pack.ezkerraldea.mark":"EZ","pack.eskuinaldea.name":"Eskuinaldea","pack.eskuinaldea.mark":"ES","pack.kostaldea.name":"Bizkaiko kostaldea","pack.kostaldea.mark":"BK","pack.bilbo-inguruak.name":"Bilbo eta inguruak","pack.bilbo-inguruak.mark":"BI","pack.bidasoa.name":"Bidasoa eta Oarsoaldea","pack.bidasoa.mark":"BO","pack.donostialdea.name":"Donostialdea eta kostaldea","pack.donostialdea.mark":"DK","pack.deba.name":"Debabarrena eta Debagoiena","pack.deba.mark":"DE","territory.bizkaia.name":"Bizkaia","territory.gipuzkoa.name":"Gipuzkoa"},"en":{"net.apps":"Bizkaibus+, Metro+, Euskotren+, Renfe Cercanías+, Lurraldebus+, Tranvía Bilbao+, Tranvía Vitoria+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, La Unión+, Renfe LD+, Txik Txak+, SNCF+, Villavesas+, Navarra bus+, Kbus+, Erandio+, Lejoan+, Irunbus+, Errenteria+, Oiartzun+, Hernani+, Lasarte+, Zarautz+, Eibar+, Arrasate+, Oñati+, Etxebarri+, Bermeo+ and Artxanda+","net.apps.live":"Bizkaibus+, Metro+, Renfe Cercanías+, Lurraldebus+, Tranvía Bilbao+, Tranvía Vitoria+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, Renfe LD+, Txik Txak+, SNCF+, Kbus+ and Erandio+","net.apps.reduced":"Bizkaibus+, Metro+, Euskotren+, Tuvisa+, Dbus+, Txik Txak+, Kbus+ and Erandio+","pack.ezkerraldea.name":"Left Bank","pack.ezkerraldea.mark":"LB","pack.eskuinaldea.name":"Right Bank","pack.eskuinaldea.mark":"RB","pack.kostaldea.name":"Biscay coast","pack.kostaldea.mark":"BC","pack.bilbo-inguruak.name":"Greater Bilbao","pack.bilbo-inguruak.mark":"GB","pack.bidasoa.name":"Bidasoa and Oarsoaldea","pack.bidasoa.mark":"BO","pack.donostialdea.name":"Donostialdea and the coast","pack.donostialdea.mark":"DC","pack.deba.name":"Deba valleys","pack.deba.mark":"DV","territory.bizkaia.name":"Biscay","territory.gipuzkoa.name":"Gipuzkoa"},"fr":{"net.apps":"Bizkaibus+, Metro+, Euskotren+, Renfe Cercanías+, Lurraldebus+, Tranvía Bilbao+, Tranvía Vitoria+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, La Unión+, Renfe LD+, Txik Txak+, SNCF+, Villavesas+, Navarra bus+, Kbus+, Erandio+, Lejoan+, Irunbus+, Errenteria+, Oiartzun+, Hernani+, Lasarte+, Zarautz+, Eibar+, Arrasate+, Oñati+, Etxebarri+, Bermeo+ et Artxanda+","net.apps.live":"Bizkaibus+, Metro+, Renfe Cercanías+, Lurraldebus+, Tranvía Bilbao+, Tranvía Vitoria+, Bilbobus+, Tuvisa+, Dbus+, Álavabus+, Renfe LD+, Txik Txak+, SNCF+, Kbus+ et Erandio+","net.apps.reduced":"Bizkaibus+, Metro+, Euskotren+, Tuvisa+, Dbus+, Txik Txak+, Kbus+ et Erandio+","pack.ezkerraldea.name":"Rive gauche","pack.ezkerraldea.mark":"RG","pack.eskuinaldea.name":"Rive droite","pack.eskuinaldea.mark":"RD","pack.kostaldea.name":"Côte de Biscaye","pack.kostaldea.mark":"CB","pack.bilbo-inguruak.name":"Bilbao et ses environs","pack.bilbo-inguruak.mark":"BE","pack.bidasoa.name":"Bidassoa et Oarsoaldea","pack.bidasoa.mark":"BO","pack.donostialdea.name":"Donostialdea et la côte","pack.donostialdea.mark":"DC","pack.deba.name":"Vallées de la Deba","pack.deba.mark":"VD","territory.bizkaia.name":"Biscaye","territory.gipuzkoa.name":"Guipuscoa"}};
    const packs = [{"id":"ezkerraldea","territory":"bizkaia","networks":["kbus"]},{"id":"eskuinaldea","territory":"bizkaia","networks":["erandio","lejoan"]},{"id":"kostaldea","territory":"bizkaia","networks":["bermeo"]},{"id":"bilbo-inguruak","territory":"bizkaia","networks":["etxebarri","artxanda"]},{"id":"bidasoa","territory":"gipuzkoa","networks":["irunbus","errenteria","oiartzun"]},{"id":"donostialdea","territory":"gipuzkoa","networks":["hernani","lasarte","zarautz"]},{"id":"deba","territory":"gipuzkoa","networks":["eibar","arrasate","onati"]}];
    const order = Object.keys(networks);
    // Las comarcas de redes locales que ha activado la persona (Ajustes › Redes locales). En el service worker no hay
    // localStorage: ahí no hay ninguna.
    const PACKS_KEY = 'bide-local-packs';
    // Las comarcas activadas, en el orden de la configuración. Sin almacenamiento (o en el service worker), ninguna.
    function readPacks() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem(PACKS_KEY));
        } catch (e) {
            return [];
        }
        if (!Array.isArray(saved)) return [];
        return packs.filter(function (pack) { return saved.includes(pack.id); }).map(function (pack) { return pack.id; });
    }
    // Las redes generales siempre; las locales, si su comarca está entre las activadas.
    function activeIn(slug, active) {
        const network = networks[slug];
        if (!network) return false;
        if (!network.local) return true;
        return active.includes(network.local.pack);
    }
    global.BideNetworks = {
        DEFAULT: "bus",
        // La zona horaria de los horarios (Services\Calendar::TIME_ZONE), sea cual sea la del móvil.
        TIME_ZONE: "Europe/Madrid",
        all: networks,
        slugs: order,
        get: function (slug) { return networks[slug] || networks["bus"]; },
        exists: function (slug) { return Object.prototype.hasOwnProperty.call(networks, slug); },
        packs: packs,
        activePacks: readPacks,
        isActive: function (slug) { return activeIn(slug, readPacks()); },
        // Las redes que se ven y se guardan sin conexión, en el orden de siempre.
        activeSlugs: function () {
            const active = readPacks();
            return order.filter(function (slug) { return activeIn(slug, active); });
        },
        // Devuelve si se ha podido guardar (sin almacenamiento, no).
        setPack: function (id, on) {
            const active = readPacks().filter(function (one) { return one !== id; });
            if (on) active.push(id);
            try {
                localStorage.setItem(PACKS_KEY, JSON.stringify(active));
            } catch (e) {
                return false;
            }
            if (global.dispatchEvent && typeof CustomEvent !== 'undefined') {
                global.dispatchEvent(new CustomEvent('bide:local-packs', { detail: { id: id, on: on } }));
            }
            return true;
        },
        // Un texto de la red (name, town…): en el idioma elegido si hay diccionario (páginas); en castellano si no
        // (service worker).
        text: function (slug, key) {
            if (!networks[slug]) return slug;
            if (global.I18n) return global.I18n.t('net.' + slug + '.' + key);
            return networks[slug].texts.es[key];
        },
        name: function (slug) { return global.BideNetworks.text(slug, 'name'); },
    };
    // Los textos de cada red entran en el diccionario como net.<red>.<clave>, y los demás (listas de apps, comarcas) con
    // su clave: aquí si js/i18n.js ya está y, si no (en las apps va con defer, después), los mete él al cargarse.
    global.BideNetworks.addTexts = function (i18n) {
        Object.keys(texts).forEach(function (lang) {
            i18n.extend(lang, texts[lang]);
        });
        order.forEach(function (slug) {
            Object.keys(networks[slug].texts).forEach(function (lang) {
                const table = {};
                Object.keys(networks[slug].texts[lang]).forEach(function (key) {
                    table['net.' + slug + '.' + key] = networks[slug].texts[lang][key];
                });
                i18n.extend(lang, table);
            });
        });
    };
    if (global.I18n && global.I18n.extend) global.BideNetworks.addTexts(global.I18n);
})(self);
