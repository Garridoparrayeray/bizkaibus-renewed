# Datos: qué sirve BidePlus, de dónde sale y cómo se rehace

Este documento cubre los datos de BidePlus (Bide+, `www.bideplus.eus`): los horarios de cada red, el directo, el
historial, los festivos, el mapa y las comprobaciones. La app vive en `bideplus/` del repositorio
`garridoparrayeray/bizkaibus-renewed`. Las órdenes se lanzan desde `bideplus/`, salvo que se diga otra cosa.

Lo que no está aquí: la arquitectura, los endpoints y el cliente, en [PIEZAS.md](PIEZAS.md); los flujos de GitHub,
los despliegues y las releases en detalle, en [FLUJOS.md](FLUJOS.md); cuentas, secretos, variables, Cloudflare, costes
y licencias legales, en [CUENTAS.md](CUENTAS.md); el servidor de casa, en [CASA.md](CASA.md); la salud del directo, en
[VIGILANCIA.md](VIGILANCIA.md); las tareas paso a paso, en [RECETAS.md](RECETAS.md).

## 1. Resumen: qué datos hay y dónde vive cada uno

BidePlus no tiene una base de datos central. Cada red tiene su ficha en PHP y su base SQLite de horarios, rehecha
cada noche desde el GTFS del operador. El directo se lee de los feeds de los operadores en cada petición. Lo que se
aprende del directo vive en releases de GitHub y en el repositorio privado del motor.

| Dato | Qué es | Dónde vive | Quién lo rehace | ¿En git? |
|---|---|---|---|---|
| Fichas de red | Configuración de cada red | `bideplus/api/Networks/*.php` (las pendientes, en `pending/`) | A mano | Sí |
| Bases de horarios | Un SQLite por red | `bideplus/data/<db>.sqlite` en el despliegue; comprimidas en la release «bases» | «Rebuild schedule data», cada noche | No, salvo `data/villavesas.sqlite` |
| Planificador | Paquetes de horarios, tablas de andar, lugares | `bideplus/planificador/` y `bideplus/docs/` en el despliegue; release «planificador» | «Rebuild schedule data» | No |
| Mapa de la red | Líneas, recorridos y paradas para `/mapa` | `bideplus/map-data/<red>.json` | `scripts/build-network-map.php`, en cada despliegue | No |
| Mapa base | Teselas vectoriales de Euskal Herria | `bideplus/map-data/euskal-herria.pmtiles` | `.github/scripts/mapa-base.sh`, caché semanal | No |
| Horarios sin conexión | El horario de cada red para el móvil | `bideplus/offline-data/<red>.json` | `scripts/build-offline-data.php`, en cada despliegue | No |
| Sitemaps | Índice y uno por red | `bideplus/sitemap-index.xml`, `bideplus/sitemaps/*.xml` | `scripts/build-sitemap.php`; commit tras desplegar | Sí |
| Estado de los sitemaps | Huella y fecha de cada URL | `bideplus/scripts/sitemap-lastmod.json` | Igual | Sí |
| Geocaché | Barrio y municipio de cada punto | `bideplus/scripts/geocache.json` | `scripts/build-database.php`; commit tras desplegar | Sí |
| Festivos | Calendario laboral oficial | Se baja al construir; configuración en `bideplus/api/Config/holidays.php` | `build-database.php` | Solo la configuración |
| Servicio reducido | Huelgas y servicios mínimos | Se calcula en vivo; reglas en `bideplus/api/Config/reduced-service.php` | La app | Solo las reglas |
| Aviso a los usuarios | Texto arriba de la app | `notice.json` en la release «avisos» | Flujo «Aviso a los usuarios» | No |
| Muestras del motor | Acumulados `.jsonl` | Releases `pace-data` y `pace-data-<red>` | «Ritmo de los buses (k)» | No |
| Recalibrado | Ritmos, tramos y desfases aprendidos | `engine/*/data/*.json` del repositorio privado del motor | «Ritmo de los buses (k)», a las 04:00 UTC | En el repo privado |
| Capturas en bruto | El directo grabado por horas | Releases `capturas-*` del repositorio del motor | «Ritmo de los buses (k)» | No |
| Almacén | Suscripciones, alertas, límites, registro del cron y usuarios únicos (`bide:visitas:dia:*` y `bide:visitas:mes:*`, HyperLogLog sin IPs ni huellas, 13 meses) | Redis en casa (por SRH); Upstash para Vercel | La app | No |
| Paquete de casa | La versión entera para el servidor de casa | Bucket privado de Cloudflare R2; cifrado con age, release `casa` | `.github/scripts/paquete-casa.sh`, `.github/scripts/paquete-casa-github.sh` | No |
| Historial de casa | Capturas, avisos, GTFS y acumulados | `/srv/data/bideplus-historial` en el servidor | Trabajos de casa (apagados) | No |

Qué no va a git lo dice `bideplus/.gitignore`:

- `data/*.sqlite*` y `data/bases.json`, salvo `data/villavesas.sqlite`.
- `map-data/` y `offline-data/`.
- `/planificador/` y `/docs/` (dentro de `bideplus/`).
- `/engine`, el motor, que vive en el repositorio privado `Garridoparrayeray/bideplus-engine`.

`CONTRIBUTING.md` («Datos y archivos generados») lo resume igual: las bases y el planificador viven en releases, no
en git.

## 2. Las redes

Una red es su ficha (`bideplus/api/Networks/<red>.php`) y sus iconos (`bideplus/icons-<red>/`). El registro
`Core\Networks` (`bideplus/api/Core/Networks.php`) lee solo `api/Networks/*.php`, ordena por la clave `order` y añade
`db_path` = `data/<db>.sqlite`. Las fichas de `api/Networks/pending/` no se cargan. Hoy hay 31 redes cargadas y tres
pendientes.

`php scripts/networks.php` lista cada red con su base y si es obligatoria (`gtfs.required`):

```bash
php scripts/networks.php
```

### 2.1 Ficha resumida de cada red

«Obligatoria» = si su base falla, la reconstrucción de la noche se para. «En bases» = va a la release «bases».
«Local» = la ficha lleva `scope => 'local'`; ninguna lo lleva hoy (ver 2.4).

| slug | Nombre | Operador | Tipo | Base | Horario (GTFS) | Directo | Licencia | Local | En bases | Obligatoria | Especial |
|---|---|---|---|---|---|---|---|---|---|---|---|
| `bus` | Bizkaibus+ | Bizkaibus | bus | `bizkaibus` | NAP (fichero 1061); respaldo, CTB | SIRI VM + motor `bizkaibus`; avisos SIRI SX | CC-BY 4.0 | No | Sí | Sí | Geocodifica; `schedule_text`; servicio reducido por directo; se construye directo en `data/` |
| `metro` | Metro+ | Metro Bilbao | metro | `metrobilbao` | CTB; respaldo, NAP 1066 | GTFS-RT TU+VP del CTB, respaldo SIRI; avisos SIRI SX y CMS de Metro | CC-BY 4.0 | No | Sí | Sí | `merge_calendars`; `platform_matching` |
| `euskotren` | Euskotren+ | Euskotren | train | `euskotren` | Moveuskadi; respaldo, NAP 1263 | GTFS-RT TU; avisos SIRI SX | CC-BY 4.0 | No | Sí | Sí | Filtra por agencia; `line_aliases`; `expiry_alert_days` 2; geocodifica |
| `renfe` | Renfe Cercanías+ | Renfe Cercanías | train | `renfe` | Renfe (`fomento_transit.zip`); respaldo, NAP 1130 | GTFS-RT TU+VP de Renfe; avisos `alerts.json` | CC-BY 4.0 | No | Sí | No | Solo rutas `60T` y `61T`; `name_lines_from_stops`; captura `gtfs-rt`; geocodifica |
| `lurraldebus` | Lurraldebus+ | Lurraldebus | bus | `lurraldebus` | 8 GTFS de Moveuskadi fusionados | SIRI VM por operador + motor `lurraldebus`; avisos SIRI SX | CC-BY 4.0 | No | Sí | No | `own_stop_ids` (Tolosa); `repair_slow_segments`; `live_often_empty` |
| `tranvia-bilbao` | Tranvía Bilbao+ | Tranvía de Bilbao | tram | `tranviabilbao` | El zip de Euskotren, agencia `EUS_TrBi` | TU y SX de Euskotren | CC-BY 4.0 | No | Sí | No | `expiry_alert_days` 2; geocodifica |
| `tranvia-vitoria` | Tranvía Vitoria+ | Tranvía de Vitoria-Gasteiz | tram | `tranviavitoria` | El zip de Euskotren, agencia `EUS_TrGa` | TU y SX de Euskotren | CC-BY 4.0 | No | Sí | No | `expiry_alert_days` 2; geocodifica |
| `bilbobus` | Bilbobus+ | Bilbobus | bus | `bilbobus` | CTB; respaldo, Moveuskadi | SIRI VM + motor `bilbobus` | CC-BY 4.0 | No | Sí | No | `headsign_pattern`; `live_often_empty` |
| `tuvisa` | Tuvisa+ | Tuvisa | bus | `tuvisa` | Moveuskadi | GTFS-RT TU+VP+avisos | CC-BY 4.0 | No | Sí | No | Sin `calendar.txt`; servicio reducido por directo |
| `dbus` | Dbus+ | Dbus | bus | `dbus` | Moveuskadi | GTFS-RT TU+VP+avisos | CC-BY 4.0 | No | Sí | No | Servicio reducido por directo |
| `alavabus` | Álavabus+ | Álavabus | bus | `alavabus` | Moveuskadi | GTFS-RT TU+VP (`tripUpdate.bin`, `position.bin`) | CC-BY 4.0 | No | Sí | No | `added_sunday_is_holiday`; captura `gtfs-rt`; `live_often_empty` |
| `launion` | La Unión+ | La Unión | bus | `launion` | Moveuskadi | Sin directo | CC-BY 4.0 | No | Sí | No | Sin festivos |
| `renfe-ld` | Renfe LD+ | Renfe | train | `renfe-ld` | Moveuskadi (`gtfs_renfe_media.zip`) | GTFS-RT TU+VP LD de Renfe; avisos `alerts.json` (`operator_wide`) | CC-BY 4.0 | No | Sí | No | `merge_same_train_number` 5; `keep_stops`; `max_trip_hours` 16; captura `gtfs-rt` |
| `txiktxak` | Txik Txak+ | Txik Txak | bus | `txiktxak` | data.gouv.fr | GTFS-RT TU + avisos | ODbL 1.0 | No | Sí | No | `checks.bounds` |
| `sncf` | SNCF+ | SNCF | train | `sncf` | data.gouv.fr | GTFS-RT TU (proxy de transport.data.gouv.fr) | ODbL 1.0 | No | Sí | No | `keep_stops`; `checks.bounds`; `max_trip_hours` 16 |
| `villavesas` | Villavesas+ | Villavesas | bus | `villavesas` | NAP 1177 | Sin directo | Licencia de datos abiertos del Ministerio de Transportes | No | **No (reservada)** | No | Base en git; fuera del planificador |
| `navarra` | Navarra bus+ | — | bus | `navarra` | Datos abiertos de Navarra | Sin directo | No consta en la ficha | No | No | `line_code_pattern` | Desde el 24-12-2026 |

La licencia sale del texto `attribution` de cada ficha (en los cuatro idiomas). Coincide con la tabla de `README.md`.

### 2.2 Fuentes exactas del horario

Las direcciones están en `gtfs.source` y `gtfs.fallback_source` de cada ficha. Si la principal falla, se usa la de
respaldo; la base guarda cuál en `meta.schedule_source` (`primary` o `fallback`).

| slug | `gtfs.source` | `gtfs.fallback_source` |
|---|---|---|
| `bus` | `https://nap.transportes.gob.es/api/Fichero/download/1061` | `https://ctb-gtfs.s3.eu-south-2.amazonaws.com/bizkaibus.zip` |
| `metro` | `https://ctb-gtfs.s3.eu-south-2.amazonaws.com/metrobilbao.zip` | `https://nap.transportes.gob.es/api/Fichero/download/1066` |
| `euskotren` | `https://opendata.euskadi.eus/transport/moveuskadi/euskotren/gtfs_euskotren.zip` | `https://nap.transportes.gob.es/api/Fichero/download/1263` |
| `tranvia-bilbao` | El mismo zip de Euskotren (agencia `ES:Euskotren:Operator:EUS_TrBi:`) | El mismo respaldo de Euskotren |
| `tranvia-vitoria` | El mismo zip de Euskotren (agencia `ES:Euskotren:Operator:EUS_TrGa:`) | El mismo respaldo de Euskotren |
| `renfe` | `https://ssl.renfe.com/ftransit/Fichero_CER_FOMENTO/fomento_transit.zip` | `https://nap.transportes.gob.es/api/Fichero/download/1130` |
| `renfe-ld` | `https://opendata.euskadi.eus/transport/moveuskadi/renfe_media/gtfs_renfe_media.zip` | — |
| `lurraldebus` | `gtfs.sources`: 8 zips `https://opendata.euskadi.eus/transport/moveuskadi/lurraldebus/<x>/gtfs_<x>.zip` | — |
| `bilbobus` | `https://ctb-gtfs.s3.eu-south-2.amazonaws.com/bilbobus.zip` | `https://opendata.euskadi.eus/transport/moveuskadi/bilbobus/gtfs_bilbobus.zip` |
| `tuvisa` | `https://opendata.euskadi.eus/transport/moveuskadi/tuvisa/gtfs_tuvisa.zip` | — |
| `dbus` | `https://opendata.euskadi.eus/transport/moveuskadi/dbus/gtfs_dbus.zip` | — |
| `alavabus` | `https://opendata.euskadi.eus/transport/moveuskadi/alavabus/gtfs_alavabus.zip` | — |
| `launion` | `https://opendata.euskadi.eus/transport/moveuskadi/la_union/gtfs_la_union.zip` | — |
| `txiktxak` | `https://www.data.gouv.fr/api/1/datasets/r/a6c39f5b-9e05-4dc6-be13-f2620ff73216` | — |
| `sncf` | `https://www.data.gouv.fr/api/1/datasets/r/9ae758ec-cd7a-40cd-a890-bb3963224942` | — |
| `villavesas` | `https://nap.transportes.gob.es/api/Fichero/download/1177` | — |
| `navarra` | `https://datosabiertos.navarra.es/dataset/ebfb5edd-0cd9-4b31-b0d9-8bc2d25e2493/resource/d3c1c89a-5d4c-4c25-97b5-66da663d3691/download/gtfs.zip` (no responde a GitHub) | La copia que baja casa: release «gtfs-casa», `navarra.zip` (`bin/gtfs-casa.sh`) |

Los 8 de Lurraldebus son ekialdebus, euskotrenbus (carpeta `euskotren_bus`), goierrialdea, gipuzkoana (carpeta
`guipuzkoana`), pesa, tbh, tolosaldea y tolosa. Los ficheros del NAP (`nap.transportes.gob.es`) se piden con la
cabecera `ApiKey` si está la variable `NAP_API_KEY` (`bideplus/scripts/build/download.php`).

Si no responde ni la fuente ni su respaldo, se usa la última copia buena, la de la release «gtfs-guardados». Solo se
guarda ahí un GTFS con el que ha salido la base; si con el de hoy no sale (vacío, caducado o roto), el despliegue la
construye otra vez con esa copia (`BIDE_SOLO_GUARDADOS=1`) y lo dice en los avisos. Un servidor que ya ha agotado sus
tres intentos con una red tiene uno solo con las demás de la misma reconstrucción (`BIDE_SERVIDORES_CAIDOS`).

También se usa la copia si lo de hoy es un recorte de ella (`Build\Trimmed`): trae menos de una semana, le faltan días
que la copia tiene y, en los que trae, los viajes son los mismos. Los urbanos de Gipuzkoa publican solo «de hoy al 31 de
diciembre» y, sin esto, en enero salían vacíos de viernes a lunes hasta el horario nuevo. Un cambio en cualquiera de
esos días, o un día nuevo, y manda lo de hoy. Las copias de Errenteria, Hernani, Oiartzun y Zarautz ya eran un recorte
cuando se hizo esta regla: las completas, del 23 al 31-12-2026, están en `bideplus/scripts/gtfs-completos/` y se pueden
borrar en cuanto publiquen el horario de 2027.

Las tarifas (`fares` de cada ficha) también se vigilan ahí: un precio del GTFS que no está en `fares.prices` sale en
los avisos, y los lunes, las redes con las tarifas comprobadas de otro año. Si el operador sube las tarifas y su GTFS
sigue con las de antes, `fares.gtfs_before` dice cuál es la de ahora para cada una (`'2.00' => '2.10'`, y las que no
cambian, consigo mismas). Vale mientras todos los precios del GTFS estén ahí: en cuanto trae uno nuevo, mandan los suyos
y los viejos salen en los avisos; entonces se quita `gtfs_before`.

### 2.3 Fuentes del directo y de los avisos

Están en las claves `gtfs_rt`, `siri`, `metro_alerts` y `renfe_alerts` de cada ficha. La clave `live` dice qué
muestra la app (`trip-updates`, `vehicle-positions` o `vehicle-monitoring`).

| slug | Directo | Avisos |
|---|---|---|
| `bus` | SIRI VM `https://ctb-siri.s3.eu-south-2.amazonaws.com/bizkaibus-vehicle-positions.xml`; si no responde, su copia en Moveuskadi (`…/moveuskadi/bizkaibus/siri_bizkaibus_vehicle_monitoring.xml`) | SIRI SX de Moveuskadi (`…/moveuskadi/bizkaibus/siri_bizkaibus_situation_exchange.xml`); respaldo `https://ctb-siri.s3.eu-south-2.amazonaws.com/bizkaibus-service-alerts.xml` |
| `metro` | `https://ctb-gtfs-rt.s3.eu-south-2.amazonaws.com/metro-bilbao-trip-updates.pb` y `…/metro-bilbao-vehicle-positions.pb`; respaldo SIRI VM de Moveuskadi | SIRI SX de Moveuskadi y `https://cms.metrobilbao.eus/es/get/open_data/json/avisos/es` |
| `euskotren`, `tranvia-bilbao`, `tranvia-vitoria` | `…/moveuskadi/euskotren/gtfsrt_euskotren_trip_updates.pb` | `…/moveuskadi/euskotren/siri_euskotren_situation_exchange.xml` |
| `renfe` | `https://gtfsrt.renfe.com/trip_updates.pb` y `vehicle_positions.pb` | `https://gtfsrt.renfe.com/alerts.json` |
| `renfe-ld` | `https://gtfsrt.renfe.com/trip_updates_LD.pb` y `vehicle_positions_LD.pb` | `https://gtfsrt.renfe.com/alerts.json` (con `operator_wide`) |
| `lurraldebus` | SIRI VM de cada uno de los 8 operadores en Moveuskadi | SIRI SX de cada operador |
| `bilbobus` | SIRI VM `…/moveuskadi/bilbobus/siri_bilbobus_vehicle_monitoring.xml`; respaldo `https://ctb-siri.s3.eu-south-2.amazonaws.com/bilbobus-vehicle-positions.xml` | — |
| `tuvisa` | `…/moveuskadi/tuvisa/gtfsrt_tuvisa_trip_updates.pb` y `…_vehicle_positions.pb` | `…/moveuskadi/tuvisa/gtfsrt_tuvisa_alerts.pb` |
| `dbus` | `…/moveuskadi/dbus/gtfsrt_dbus_trip_updates.pb` y `…_vehicle_positions.pb` | `…/moveuskadi/dbus/gtfsrt_dbus_alerts.pb` |
| `alavabus` | `…/moveuskadi/alavabus/tripUpdate.bin` y `…/position.bin` | — |
| `txiktxak` | `https://www.data.gouv.fr/api/1/datasets/r/a228fac6-b0ab-44f5-b2e8-a6e47b9c1b98` | `https://www.data.gouv.fr/api/1/datasets/r/29c3470e-5846-42d2-a9d6-e1168287143e` |
| `sncf` | `https://proxy.transport.data.gouv.fr/resource/sncf-gtfs-rt-trip-updates` | — |
| `launion`, `villavesas` | Sin directo | — |

`…/moveuskadi/` es `https://opendata.euskadi.eus/transport/moveuskadi/`.

### 2.4 Redes reservadas, pendientes y locales

**Villavesas está reservada.** En `.github/workflows/rebuild-schedule.yml`, `REDES_RESERVADAS: villavesas` la deja
fuera de la release «bases» y del planificador, pero sigue en la app. El comentario del flujo dice que es decisión del
dueño «hasta que se resuelvan sus datos» y que «dejar la línea vacía las devuelve a las dos». La misma línea está en
`.github/workflows/deploy-prueba.yml`. Por eso su base es la única que sigue en git
(`bideplus/data/villavesas.sqlite`).

**Navarra se publica el 24-12-2026.** El Gobierno de Navarra contestó ese día que su GTFS ya está actualizado en
datosabiertos.navarra.es y que de momento no hay GTFS-RT. Los datos pedidos (en `bideplus/api/Networks/pending/README.md`):

| Qué | A quién | Cuándo | Respuesta |
|---|---|---|---|
| GTFS vigente del interurbano de Navarra y si hay tiempo real | Gobierno de Navarra | 10/11/2026 | 24/12/2026: GTFS actualizado; sin tiempo real |
| Tiempo real y avisos de las villavesas | Mancomunidad de la Comarca de Pamplona | 10/11/2026 | Pendiente |
| Tiempo real y avisos de las villavesas | Moventis TCC (operador) | 11/11/2026 | Pendiente |

**El Puente Bizkaia y Sopelbus también están pendientes.** Sus fichas (`pending/puente-bizkaia.php` y
`pending/sopelbus.php`) e iconos (`icons-puente-bizkaia/`, `icons-sopelbus/`) están listos; falta un GTFS vigente. El
del Puente Colgante acabó el 30/10/2026 y el de Sopelbus el 9/10/2026, con un horario de invierno que ya no es el del
folleto del ayuntamiento. El detalle, en el mismo README.

**Redes locales o de comarca: no hay ninguna.** El código ya admite la clave `scope => 'local'`: `defaultFavorites()`
de `Core\Networks` deja fuera esas redes de «Tus redes» por defecto, y `bideplus/api/Views/menu.php` pinta
`data-scope`. Ninguna ficha la usa. «Se activan por paquetes de comarca o red a red» es solo un texto de
«Próximamente» en `bideplus/api/Views/bide-components.php`. No consta en el repo ningún mecanismo de paquetes de
comarca.

## 3. Cómo se construyen las bases

Cada red tiene una base SQLite de solo lectura, hecha desde su GTFS por `bideplus/scripts/build-database.php`. Ese
script usa las clases de `bideplus/scripts/build/` (no es un script de shell): `Download`, `Gtfs`, `Calendars`,
`Holidays`, `Journeys`, `Shapes`, `Schema`, `Geocode` y `Expiry`.

### 3.1 Los scripts de datos

| Script | Entrada | Salida | Cuándo corre |
|---|---|---|---|
| `scripts/build-database.php` | Ficha, GTFS, geocaché, calendario laboral, base de ayer | `data/<db>.sqlite` o `--output` | Cada noche; en pushes que cambian una ficha; en «Build new network database»; en «Tests» para las redes fuera de «bases»; en la captura; en `new-network.php` |
| `scripts/fetch-databases.php` | Release «bases» | `data/<db>.sqlite` y `data/bases.json` | En local; al empezar la noche; en «Tests» y en «Desplegar la prueba» |
| `scripts/prepare-databases.php` | `data/*.sqlite` | `<db>-<sha8>.sqlite.gz` y `bases.json` | Cada noche, antes de subir la release |
| `scripts/build-network-map.php` | Bases (y tramos del motor si está `engine/`) | `map-data/<red>.json` e `index.json` | En cada despliegue |
| `scripts/build-offline-data.php` | Bases (y motor si está) | `offline-data/<red>.json` e `index.json` (formato 2) | En cada despliegue |
| `scripts/build-sitemap.php` | Bases y `scripts/sitemap-lastmod.json` | `sitemap-index.xml`, `sitemaps/<red>.xml`, `sitemaps/bide.xml` | Cada noche, con `--save-state` |
| `scripts/build-planner.php` | Bases, motor y mapas de OSM | `planificador/` y `docs/` | Cada noche (ver 4) |
| `scripts/published-schedule.php` | Bases | Tabla de caducidad; sale con 1 si hay error | Al final de cada noche |
| `.github/scripts/mapa-base.sh` | Mapas de OSM y mar | `map-data/euskal-herria.pmtiles` | Cada noche si no está en la caché semanal (ver 9) |

Los que salen solo de las fichas (no de las bases): `build-networks-js.php` (`js/networks.js`),
`build-networks-css.php` (`css/style-networks.css`), `build-404.php` (`404.html`, `404-eu.html`, `404-en.html`,
`404-fr.html`), `build-llms.php` (`llms.txt`), `build-readme.php` (las tablas de los README) y
`build-plusa-shortcuts.php` (`plusa-shortcuts.json` e `icons-bide-rojo/atajos/`).

### 3.2 Bajar las bases de producción (lo normal en local)

Para trabajar en local no hace falta construir nada: se bajan las de la release «bases». Necesita PHP 8.2 o más con
`sqlite3`, `pdo_sqlite`, `curl`, `mbstring` y `zip` (`README.md`).

```bash
php scripts/fetch-databases.php
```

Una sola red:

```bash
php scripts/fetch-databases.php --red=metro
```

Qué hace (`bideplus/scripts/fetch-databases.php`):

- Lee `bases.json` de la release (o `bases.json.nuevo`, si una subida se quedó a medias).
- Comprueba el tamaño y la huella SHA-256 que da GitHub; después, el tamaño y la huella de la base descomprimida.
- Salta las que ya están al día. Lo que baja a medias termina en `.bajando`.
- Sale con 0 si va bien, 1 si falla una, 2 si la release no tiene lo pedido.
- El repositorio es `Garridoparrayeray/bizkaibus-renewed`, o el de `GITHUB_REPOSITORY`. Usa `GH_TOKEN` si está.
- Villavesas no está en la release: `--red=villavesas` sale con 2. Su base ya viene en git.

### 3.3 Construir una base desde su GTFS

```bash
php scripts/build-database.php --network=metro --output=/tmp/metrobilbao.sqlite
```

Opciones: `--network`, `--source` (otro GTFS), `--output` y `--skip-geocode`. Sin `--output`, escribe en
`data/<db>.sqlite`. En los dos casos construye al lado del destino (`<destino>.construyendo-<pid>`) y solo sustituye
la base que había si acaba bien; si se para a medias, la de antes sigue ahí y el temporal se borra.

Variables de entorno:

| Variable | Por defecto | Para qué |
|---|---|---|
| `GEOCACHE_PATH` | `scripts/geocache.json` | Dónde está la geocaché |
| `GEOCODE_MAX_NEW` | 300 | Consultas nuevas a Nominatim por ejecución |
| `GEOCODE_MAX_RETRIES` | 40 | Reintentos de puntos que salieron vacíos |
| `GEOCODE_PAUSE_US` | 1 100 000 | Pausa entre consultas, en microsegundos |
| `NAP_API_KEY` | — | Cabecera `ApiKey` para `nap.transportes.gob.es` |
| `BIDEPLUS_CALENDAR_MODE` | — | Interna: `literal` la pone el propio script al reconstruir |

Los pasos, en orden:

1. **Baja** el GTFS principal y, si falla, el de respaldo (120 s de tiempo máximo). Sin ninguno, sale con 1. Si la
   ficha tiene `gtfs.sources`, baja todos y los fusiona.
2. **Lee** rutas, paradas (cargadores `bus`, `metro`, `euskotren`, `renfe` o `generic`), calendarios, viajes y
   `feed_info.txt`. Geocodifica las paradas si la ficha no lleva `skip_geocode`.
3. **Para si el GTFS ya caducó**: si `feed_end_date` es anterior a hoy, sale con 1.
4. Copia la base de ayer para seguir las líneas y las paradas que cambian de id.
5. Crea el esquema y carga `stop_times.txt` en dos pasadas (el registro dice «~1.1M rows» para el grande).
6. Aplica lo propio de cada ficha: `name_lines_from_stops`, `merge_same_train_number`, `keep_stops`.
7. Pone los festivos (sección 6).
8. Arregla horas que van hacia atrás, tramos inflados y paradas sin servicio; sigue los alias de línea y de parada
   (sección 3.6); crea índices (y `VACUUM` si hay `keep_stops`).
9. **Para si la base no tiene ningún viaje en los próximos 14 días** (`Calendars::COMING_DAYS`, contados como la
   app): un GTFS válido pero vacío, o sin servicio esos días, sale con 1 y no sustituye a la de antes.
10. Escribe en la salida de errores, con `CAMBIO: `, los cambios grandes frente a la base de ayer (`Build\Changes`):
    paradas renumeradas o que desaparecen sin pareja (desde 10 o un 10 % de las de la red), códigos de línea que
    desaparecen o aparecen sin una equivalencia de `line_aliases` (desde 3 o un 10 %) y un 20 % menos de viajes en los
    próximos 7 días. Van a los avisos de la noche.
11. Cierra la base nueva y la pone en el destino de una vez (`rename`). Hasta aquí, la de antes no se toca.

Paradas desconocidas: si son más del 2 % de las paradas distintas, para (`MAX_UNKNOWN_STOPS_SHARE`); si son menos,
avisa con «quitados de sus viajes». Filas mal formadas en `stop_times.txt`, `trips.txt`, `calendar.txt` o
`calendar_dates.txt`: para si son más del 0,1 % (`MAX_DROPPED_SHARE`). Si la auditoría de calendarios encuentra
diferencias con el GTFS, reconstruye en modo `literal`; si siguen, para.

Tiempos que constan: en «Tests», construir todas desde los GTFS cuesta «unos 6 minutos más»
(`.github/workflows/tests.yml`). Los tamaños de las bases no constan en el repo. Los imprime el registro de cada
noche: «Verify databases exist and are non-empty» (`du -h` de cada base) y `prepare-databases.php` (MB antes y después
de comprimir).

### 3.4 El formato de la base

Las tablas las crea `bideplus/scripts/build/schema.php`:

| Tabla | Columnas |
|---|---|
| `stops` | `id`, `name`, `name_normalized`, `area`, `area_normalized`, `lat`, `lon`, `station_id`, `platform_label`, `wheelchair_boarding` |
| `lines` | `id`, `code`, `name`, `name_normalized`, `color`, `text_color` |
| `line_aliases` | `old_id`, `line_id` |
| `stop_aliases` | `old_id`, `stop_id`: paradas renumeradas por el operador (sección 3.6) |
| `journey_patterns` / `journey_pattern_stops` | Recorridos y sus paradas |
| `service_journeys` | `id`, `line_id`, `journey_pattern_id`, `trip_number`, `calendar_id`, `first_departure_seconds`, `shape_id`, `wheelchair_accessible` |
| `passing_times` | `service_journey_id`, `seq_order`, `stop_id`, `arrival_seconds`, `departure_seconds`, `dist_m` |
| `pickups` | `service_journey_id`, `seq_order`, `pickup_type`, `booking_rule_id`: solo los pasos con `pickup_type` 1 (no se sube: no es una salida de esa parada), 2 (a demanda, avisando al operador) o 3 (avisando al conductor). En casi todas las redes, vacía |
| `booking_rules` | `id`, `booking_type`, `prior_notice_last_day`, `prior_notice_last_time`, `prior_notice_duration_min`, `phone_number`, `url`, `message`: cómo se reserva un paso a demanda (`booking_rules.txt`), una vez por contenido. La API lo da en `onDemand` |
| `shapes` | `id`, `points` |
| `trip_aliases` | Ids de viaje alternativos |
| `service_calendars` | `id`, `from_date`, `to_date`, `weekday_mask` |
| `service_calendar_exceptions` | `calendar_id`, `date`, `available` |
| `meta` | `key`, `value` |
| `fare_zones` / `fare_rules` | Solo en las redes con `fares.gtfs` en su ficha (`bideplus/scripts/build/fares.php`): `stop_id`, `zone_id` y `line_id`, `origin_zone`, `destination_zone`, `price` (las tarifas del GTFS, vacío es «cualquiera»). De ellas sale el `fares.json` del planificador, solo con los precios comprobados de la ficha |

Claves de `meta`: `schedule_source_published`, `schedule_source` (`primary` o `fallback`), `schedule_zip_date`,
`feed_start_date` y `feed_end_date`. `Services\ScheduleRange` saca la fecha final del horario de `feed_end_date`; si
no está, de los calendarios; si no, de las excepciones.

Para mirar la `meta` de una base, si tienes el cliente `sqlite3`:

```bash
sqlite3 data/metrobilbao.sqlite "SELECT key, value FROM meta"
```

### 3.5 Cómo encuentra la app las bases

- La ruta sale del registro: `db_path` = `bideplus/data/<db>.sqlite`, con `<db>` de la ficha. No hay variable de
  entorno para cambiarla.
- `Core\Database` (`bideplus/api/Core/Database.php`) la abre de solo lectura
  (`sqlite:file:<ruta>?mode=ro&immutable=1`, `PRAGMA query_only = 1`). Si esa forma falla, la abre normal.
- `vercel.json` manda `/data`, `/scripts`, `/tests` y `/engine` a `api/index.php`, así que no se sirven.
  `.github/scripts/comprobar-privado.sh` lo comprueba tras cada despliegue (pide, entre otras,
  `/data/bizkaibus.sqlite` y `/data/metrobilbao.sqlite`).

### 3.6 Paradas renumeradas

Cuando un operador cambia el `stop_id` de sus paradas (Irunbus, el 21-12-2026: 52 de 78, la 1592 pasó a ser la
12004), el número viejo sigue llevando a la parada nueva y no se rompen favoritos ni enlaces.

- **Al construir** (`bideplus/scripts/build/stop-aliases.php`): cada parada de la base de ayer que ya no está se
  empareja con una que aparece hoy (un id que ayer no estaba) con el mismo nombre (sin tildes, mayúsculas ni signos) a
  50 m como mucho o, si no hay, con cualquiera a 10 m. Cada parada nueva va con una sola vieja, las parejas más
  cercanas primero; un andén solo con el andén del mismo número. Las equivalencias de ayer se arrastran (si su destino
  se ha renumerado hoy, al nuevo); la de un id que vuelve a ser una parada de verdad, o sin destino, se quita.
- **Apuntadas** (`bideplus/scripts/stop-aliases/learned/<red>.json`): todas las que ha encontrado la construcción, que
  sube la reconstrucción de cada día con `geocache.json`. Con ellas, un día sin la base de ayer, o en el que falta la
  parada de destino, no las pierde. No se tocan a mano.
- **Sembradas** (`bideplus/scripts/stop-aliases/<red>.json`, `{"note": …, "stops": {"viejo": "nuevo"}}`): las que
  la base de ayer ya no puede dar (el cambio es anterior). Mandan sobre las automáticas y valen si su destino existe.
  Se sacan con `php scripts/seed-stop-aliases.php --red=<red> --previous=<base de antes> [--current=<base de después>]`,
  con bases hechas con `build-database.php --source=<GTFS> --output=…`. Cambiar el fichero rehace esa red al
  desplegar.
- **En la app**: `/api/stops/{viejo}` y `/api/stops/{viejo}/departures` dan la parada nueva con `oldId` (el id
  viejo; `null` si no lo es), y la app cambia el favorito al nuevo sin repetirlo. `/stops/{viejo}` y
  `/pantalla/{viejo}` llevan con un 301 a la nueva, con la misma consulta, y `/api/trips/…?stopId=` y el filtro de
  parada del horario de una línea aceptan el viejo.
- Las paradas guardadas en el planificador (recientes, rutas guardadas, enlaces) son del motor (`engine/planner`) y no
  siguen las equivalencias.

## 4. Las releases con datos y su ciclo de vida

Los datos generados no van a git: van a releases de GitHub marcadas como «prerelease» («no es una versión»). Las
sustituye el flujo que las crea.

| Release | Repositorio | Qué guarda | Quién la escribe | Quién la lee |
|---|---|---|---|---|
| `bases` | `bizkaibus-renewed` | `<db>-<sha8>.sqlite.gz` (gzip nivel 6) y `bases.json` | «Rebuild schedule data» | `fetch-databases.php`: la noche siguiente, «Tests», «Desplegar la prueba», local |
| `planificador` | `bizkaibus-renewed` | `planificador.tar.gz` (carpetas `planificador` y `docs`) y `resultados.json` | «Rebuild schedule data», solo si pasa la puerta | La noche siguiente (como «ayer»), «Tests», «Desplegar la prueba» |
| `avisos` | `bizkaibus-renewed` | `notice.json` | «Aviso a los usuarios» (`aviso.yml`) | La app, por `/api/notice` (`notice_url` de `api/Config/site.php`) |
| `pace-data` | `bizkaibus-renewed` | Acumulados `.jsonl` de Bizkaibus y `eta-eval-historial.jsonl` | «Ritmo de los buses (k)», «Historial de precision de las llegadas» | La captura y el recalibrado siguientes |
| `pace-data-<red>` | `bizkaibus-renewed` | Acumulados de esa red | «Ritmo de los buses (k)» | Igual |
| `capturas-AAAA-MM`, `capturas-<red>-AAAA-MM` | `bideplus-engine` (privado) | Capturas en bruto y muestras de cada bloque | `captura-continua.sh` (o los trabajos de casa) | No consta un lector automático: es archivo |
| Artefacto `bases-nuevas` | Flujo «Build new network database» | Bases de redes nuevas de una rama | Ese flujo | A mano; dura 7 días |

`bases.json` tiene esta forma (`bideplus/scripts/prepare-databases.php`):

```text
{
  "rebuilt": <hora unix de la última reconstrucción completa y sin fallos>,
  "generated": <hora unix en que se hizo este fichero>,
  "commit": "<commit desplegado>",
  "networks": {
    "<slug>": {
      "db": "<db>",
      "file": "<db>-<8 primeros caracteres de la huella>.sqlite.gz",
      "bytes": <tamaño de la base sin comprimir>,
      "sha256": "<huella SHA-256 de la base sin comprimir>",
      "lines": <líneas con algún viaje>,
      "stops": <paradas por las que pasa algún viaje>
    }
  },
  "totals": {
    "date": "<día (UTC) en que se hizo, AAAA-MM-DD>",
    "networks": <redes publicadas>,
    "lines": <suma de lines>,
    "stops": <suma de stops>
  }
}
```

- `rebuilt` es la hora de la última reconstrucción **completa y sin fallos**. Solo cambia en esas.
- `commit` es el commit desplegado.
- `totals` son las cifras que enseña Plusa en su página de transparencia: las lee cada mañana de la release, así que
  una red nueva entra sola en cuanto se publica.
- Cada fichero lleva su huella en el nombre, así que una base igual no se vuelve a subir, y quien lee el `bases.json`
  de ayer sigue encontrando sus ficheros mientras se sube el nuevo.

Ciclo de vida de una base:

1. La noche la construye desde el GTFS y la deja en `bideplus/data/`.
2. Pasa la puerta (sección 5) y se despliega en Vercel con la app.
3. `prepare-databases.php` la comprime; se sube a «bases» y después `bases.json` (con el patrón `.nuevo`: primero
   `bases.json.nuevo`, luego se borra el viejo y se renombra; funciones de `.github/scripts/pace-data.sh`).
4. Se borran de la release los ficheros que no cita ni el `bases.json` nuevo ni el anterior. Una base vieja dura, por
   tanto, dos reconstrucciones.
5. Va también dentro del paquete de casa (R2, ver 8.6).

## 5. La reconstrucción de cada noche, vista desde los datos

El flujo es «Rebuild schedule data» (`.github/workflows/rebuild-schedule.yml`). Es la única vía de despliegue. El
detalle de pasos, despliegue y casa está en [FLUJOS.md](FLUJOS.md); aquí, lo que toca a los datos.

### 5.1 Cuándo corre y qué reconstruye

- Programado a las `17 1 * * *` y `47 4 * * *` (UTC). El trabajo `decidir` salta un programado (o un
  `repository_dispatch` `rebuild-schedule` del cron externo) si `bases.json` ya tiene una completa de hoy con el mismo
  commit.
- Push a `master` que toca `bideplus/**`, y a mano (opción `aceptar_planificador`).
- **Completo** (todas las redes): los programados, a mano, un push con `[datos]` en el mensaje, un push de 300
  ficheros o más, o uno que toca el constructor (`bideplus/scripts/build*`, `scripts/networks.php`,
  `api/Core/Networks.php` o el propio flujo).
- **Rápido** (otros pushes): solo las redes cuya ficha cambia su huella de construcción
  (`php scripts/networks.php --build-hash=<ficha>`, que ignora `brand`, `texts`, `seo`, `attribution` y `order`). Pasa
  a completo si la última completa tiene más de 36 h (129 600 s) o si no se pudo bajar «bases».

### 5.2 Salvaguardas

1. Bizkaibus se construye directo en `data/` (el script solo sustituye la de ayer si acaba bien, ver 3.3); las demás,
   en un fichero temporal que solo sustituye a la de ayer si el script sale con 0 y no está vacío.
2. Si falla una obligatoria (`bus`, `metro`, `euskotren`), el flujo para y producción sigue como estaba.
3. Si falla una opcional, se queda la base de ayer (la baja con `--red` si falta), se apunta en `conservadas.txt` y en
   los avisos del día. También cuenta como fallida la que sale sin ningún viaje en los próximos 14 días (3.3, paso 9):
   así un GTFS vacío de una opcional no llega a `data-integrity.php` ni para todo el despliegue.
4. «Verify databases exist and are non-empty»: todas las redes del registro deben tener base no vacía.
5. Puerta antes de desplegar: `tests/unit-test.php`, `tests/data-integrity.php` y `tests/api-contract.py`. Si falla,
   no se despliega.
6. El planificador nuevo pasa `tests/planner-check.php`; si no, va el de ayer (sección 4).
7. `rebuilt` de `bases.json` solo avanza si la reconstrucción fue completa y sin fallos.
8. «Horario publicado de cada red» (`scripts/published-schedule.php`): aviso con 10 días o menos de horario, error
   con 7 o menos en una obligatoria o en una conservada, error si el respaldo usado tiene más de 45 días. Una red
   local conservada que ya ha caducado es un aviso: solo queda esperar a que su operador publique.
   `expiry_alert_days` de la ficha cambia los tres umbrales (Euskotren y los tranvías, 2).

### 5.3 Cómo saber que una reconstrucción salió mal

- La ejecución sale en rojo en Actions. El resumen dice «Redes reconstruidas en este despliegue» y trae la tabla de
  «Horario publicado de cada red».
- La incidencia abierta «Avisos de la reconstrucción diaria» recibe un comentario si algo cambia en los avisos (redes
  conservadas, paradas quitadas, release no subida, planificador no guardado) o hay cambios grandes de una red frente
  a su base de ayer (paradas renumeradas, líneas que desaparecen o aparecen, muchos menos viajes; sección 3.3). Lo
  decide `.github/scripts/avisos-reconstruccion.py`; todos los avisos de cada ejecución quedan en su resumen.
- «Vigilar el directo» (`live-health.yml`, de 06:23 a 21:23 UTC) lo dice en su resumen si un horario publicado ha
  caducado, sin salir en rojo por ello. Ver
  [VIGILANCIA.md](VIGILANCIA.md).
- En local, con las bases de producción:

```bash
php scripts/fetch-databases.php
```

```bash
php scripts/published-schedule.php
```

```bash
php tests/data-integrity.php
```

`fetch-databases.php` imprime al final la fecha de la última completa («Bases de la reconstrucción completa del …»).

### 5.4 Cómo recuperarse

No hay un mecanismo para fijar una base vieja en la noche. Lo que hay:

| Caso | Qué pasa solo | Qué haces |
|---|---|---|
| Falla una obligatoria | No se despliega; producción sigue con lo de ayer | Mira el error en el registro. Si la fuente principal está caída, el respaldo ya se probó; si el GTFS caducó, espera al operador o cambia `gtfs.source` en la ficha. Después, vuelve a lanzar el flujo |
| Falla una opcional | Va la base de ayer | Nada, mientras no caduque. `published-schedule.php` da error si le quedan 7 días o menos; si es una red local y ya ha caducado, solo avisa |
| Una base mala pasa la puerta | Se despliega | «Rollback production» (Vercel) y, en casa, la vuelta atrás de [CASA.md](CASA.md). Después arregla la ficha y relanza |
| No se suben las bases a la release | La release se queda con las de antes | La noche siguiente lo reintenta |

Volver a lanzar la reconstrucción completa, desde Actions («Run workflow») o con la CLI de GitHub:

```bash
gh workflow run rebuild-schedule.yml
```

Con el planificador aunque tarde más que el de ayer (un recorte real de horarios):

```bash
gh workflow run rebuild-schedule.yml -f aceptar_planificador=true
```

Ojo: tras un despliegue malo, la release «bases» ya tiene las bases malas. El modo rápido parte de ellas; uno completo
las rehace todas desde los GTFS.

## 6. Festivos y servicio reducido

Ninguno de los dos ficheros es una lista de fechas. **No consta en el repo un modo de añadir a mano un festivo suelto
ni un día de servicio reducido.** Para avisar de algo concreto a los usuarios está el flujo «Aviso a los usuarios»
(sección 4 y [RECETAS.md](RECETAS.md)).

### 6.1 Festivos: `bideplus/api/Config/holidays.php`

Dice de dónde bajar el calendario laboral oficial y cómo leerlo:

```php
'calendars' => [
    'euskadi' => [
        'url' => 'https://opendata.euskadi.eus/contenidos/ds_eventos/calendario_laboral_{year}/opendata/calendario_laboral_{year}.json',
        'date' => 'date',
        'territory' => 'territory',
        'municipality' => 'municipalityEs',
        'everywhere' => 'Todos/denak',
    ],
],
'cache_seconds' => 7 * 86400,
'http_timeout_seconds' => 20,
```

Cada ficha elige su calendario en `gtfs.holidays`. Ejemplo real, `bideplus/api/Networks/bilbobus.php`:

```php
'holidays' => [
    'calendar' => 'euskadi', 'territory' => 'Bizkaia', 'municipality' => 'Bilbao',
    'fallback' => ['networks' => ['dbus', 'alavabus'], 'quorum' => 2],
],
```

Llevan festivos: `bus`, `metro`, `euskotren` (solo los de toda Euskadi: `territory` es `null`), `tranvia-bilbao`,
`tranvia-vitoria`, `lurraldebus`, `bilbobus`, `tuvisa`, `dbus` y `alavabus`. No llevan: `renfe`, `renfe-ld`,
`launion`, `txiktxak`, `sncf` y `villavesas`.

Paso a paso, al construir la base de Bilbobus (`Build\Holidays::forNetwork` y `Build\Calendars::applyHolidays`):

1. Baja el calendario de este año y el del que viene (cambia `{year}` en la `url`). Lo guarda en el directorio
   temporal como `bizkaibusplus_holidays_euskadi_<año>.json` y lo reutiliza 7 días. Si no se puede bajar, vale lo
   guardado aunque sea viejo.
2. Recorre las filas. Una fila vale si su `territory` es `Todos/denak`, o si es `Bizkaia` y su `municipalityEs` es
   `Bizkaia` o `Bilbao`. Una fila de `Bizkaia` con otro municipio (por ejemplo, Getxo) no vale.
3. Lee la fecha de `date` con el formato `AAAA/M/D`. Se queda con las de hoy en adelante que no caen en domingo.
4. Si un año no se puede bajar ni hay copia, saca los festivos de las bases de las redes de `fallback` (aquí, Dbus y
   Álavabus): vale una fecha si la marcan al menos `quorum` (2) de ellas. Avisa con «sin el calendario laboral».
5. Para cada festivo:
   - Si el GTFS publica fechas exactas (`calendar_dates.txt`) y el festivo cae dentro de su periodo publicado, se
     deja como lo publica el operador.
   - Si no, ese día no circulan los calendarios de ese día de la semana que no van en domingo, y sí los de solo
     domingo. Es decir, **el festivo va con el servicio de domingo**.
6. El registro lo resume: «N festivos en el calendario laboral; M con el servicio de domingo (el GTFS no dice nada de
   ellos)».

Álavabus lleva además `added_sunday_is_holiday`: su GTFS marca el festivo añadiendo el calendario de domingo sin
quitar el del día. Con esa clave, si el GTFS no quita nada ese día, se quita lo de ese día de la semana.

Si falta un festivo: comprueba que está en el calendario oficial y que `territory` y `municipality` de la ficha
coinciden con sus textos. `scripts/new-network.php` rellena `gtfs.holidays` solo si la ciudad está en el calendario.

### 6.2 Servicio reducido: `bideplus/api/Config/reduced-service.php`

Son las reglas para leer huelgas y servicios mínimos en los avisos de los operadores. Las usa
`Services\ReducedService` (`bideplus/api/Services/ReducedService.php`). El resultado sale por la ruta `/reduced` de
la API (`bideplus/api/index.php`), dentro de las alertas (`AlertsController`) y en el estado del directo
(`Services\FeedStatus`).

| Clave | Qué es |
|---|---|
| `causes.strike` | Palabras de huelga por idioma. `es`: huelga, servicios minimos, servicio minimo, paros parciales, paro parcial. `eu`: greba, gutxieneko zerbitzu, lanuzte. `fr`: greve, service minimum, mouvement social |
| `causes.reduced` | `es` servicio reducido; `eu` zerbitzu murriztu; `fr` service reduit |
| `exclude` | En el trozo entre comas, la huelga ya no va: desconvoca, finaliz / desdeitu, amaitu / levee, leve le preavis |
| `exclude_sentence` | En toda la frase: vuelta a la normalidad o refuerzo de otra red (recupera, normalidad, refuerz…) |
| `negations` | `no`, `ez`, `ne`, `pas`: justo antes, anulan la exclusión («no desconvocan») |
| `months`, `month_suffixes`, `days_after_month`, `month_links` | Cómo se escriben las fechas en cada idioma |
| `range_words`, `range_suffixes`, `list_words`, `date_words`, `open_words` | Rangos, listas, fechas sin mes y huelgas abiertas («indefinida desde») |
| `horizon_days` | 31: hasta cuántos días por delante se marcan |
| `cache_seconds` / `keep_last_good_seconds` | 60 / 900: caché del cálculo y cuánto vale lo último bueno si fallan los avisos |
| `service_day_start_seconds` | 4 h: hasta las 04:00 el día de servicio es el de ayer |

Las palabras van sin tildes ni mayúsculas. Ejemplo tomado de las pruebas (`bideplus/tests/unit-test.php`), con el
aviso «Se desconvoca la huelga del 17 de noviembre. Se mantiene la huelga del 24 de noviembre»:

1. «huelga» está en `causes.strike`: la causa es huelga.
2. En la primera frase, «desconvoca» (de `exclude`) anula su fecha: el 17 no cuenta.
3. En la segunda frase no hay exclusión: «24 de noviembre» se lee con `months` y `month_links` («de»).
4. El 24 cae dentro de `horizon_days`: el resultado es `['2026-11-24']`.

Otro de las pruebas: los avisos reales de Renfe del 14/11/2026 (`tests/fixtures/renfe-alerts-huelga-20261114.json`)
dan huelga el 17 de noviembre, solo en las líneas que nombra el aviso.

Además del texto, cada ficha puede detectarlo por el directo con `reduced_service.live`. Bizkaibus usa
`min_expected` 40, `missing_share` 0.6 y `confirm_seconds` 900: falta el 60 % o más de los viajes en marcha durante
15 min, con 40 o más en marcha. Renfe LD usa además `renfe_alerts.operator_wide`: una huelga con fecha en avisos de 3
núcleos de Cercanías o más (`min_areas`) vale para toda su red.

## 7. Añadir, publicar, pausar o retirar una red

### 7.1 Añadir una red nueva

El procedimiento oficial está en `CONTRIBUTING.md` («Añadir una red»). Dice que se hace «en unos 20 minutos, casi
todos de esperar». Desde `bideplus/`:

1. Busca la dirección del GTFS y, si los hay, de los feeds GTFS-Realtime.
2. Lanza el asistente. Lo que no saca del GTFS lo pregunta (Intro acepta lo propuesto):

```bash
php scripts/new-network.php --gtfs=https://…/gtfs.zip
```

   Opciones: `--slug`, `--name`, `--color`, `--kind` (`bus`, `metro`, `tram`, `train`), `--city`, `--city-eu`,
   `--city-fr`, `--operator`, `--license`, `--trip-updates`, `--vehicle-positions`, `--alerts`, `--matching`
   (`trip` o `stops`), `--platform-matching`, `--si` (no pregunta) y `--sin-datos` (solo ficha e iconos).

3. Qué hace: escribe `api/Networks/<red>.php` en los cuatro idiomas, con «Nuevo» unos días y los festivos si la
   ciudad está en el calendario laboral; dibuja iconos provisionales en `icons-<red>/` (con `CHROME_PATH`); construye
   su base, el mapa de la red, los horarios sin conexión, el sitemap y los ficheros que salen de las fichas; y valida
   (calidad del código, integridad, días sin servicio en las dos próximas semanas, feeds y la batería de interfaz).
4. La licencia la busca en la API de data.gouv.fr, en el NAP (con `NAP_API_KEY`), en `feed_info.txt` o en la
   agencia; si no la encuentra, pásala con `--license=`.
5. Revisa la ficha a mano: `gtfs.required`, `gtfs.fallback_source`, `gtfs.holidays`, `skip_geocode`, `checks`
   (`bounds`, `max_trip_hours`) y `live`. Tras retocar la ficha o los iconos:

```bash
php scripts/new-network.php --rehacer=<red>
```

6. Pasa todas las pruebas:

```bash
python tests/run-all.py
```

7. Sube la rama. «Build new network database» construye las bases nuevas (con `GEOCODE_MAX_NEW=0`) en el artefacto
   `bases-nuevas`, 7 días. Al llegar a `master`, la noche (o el push, en modo rápido) construye su base y la añade a
   «bases».

El directo, según `CONTRIBUTING.md`: un GTFS-Realtime estándar no necesita código; con solo posiciones,
`'live' => ['vehicle-positions']`; otro formato necesita su adaptador en `api/Services`; un SIRI de vehículos necesita
motor (`php engine/bizkaibus/tools/new-engine.php <red>`, en el repositorio privado).

No toques a mano `js/networks.js`, `css/style-networks.css`, `404.html`, `llms.txt`, `plusa-shortcuts.json`,
`icons-bide-rojo/atajos/`, las tablas de los README, `sitemap.xml`, `map-data/`, `offline-data/`, las pruebas ni
ninguna lista de redes: salen de las fichas.

### 7.2 Publicar una red pendiente

Según `bideplus/api/Networks/pending/README.md`: mueve la ficha a `api/Networks/` y regenera. Desde `bideplus/`:

```bash
git mv api/Networks/pending/navarra.php api/Networks/navarra.php
```

```bash
php scripts/build-database.php --network=navarra
```

```bash
php scripts/build-network-map.php
```

```bash
php scripts/build-offline-data.php
```

```bash
php scripts/build-sitemap.php
```

```bash
php scripts/build-networks-js.php
```

```bash
php scripts/build-networks-css.php
```

```bash
php scripts/build-404.php
```

```bash
php scripts/build-plusa-shortcuts.php
```

Ese README no lista `build-llms.php` ni `build-readme.php`, pero `tests/static-checks.py` exige que `llms.txt` y las
tablas de los README estén al día, y `new-network.php` los lanza. Lánzalos también:

```bash
php scripts/build-llms.php
```

```bash
php scripts/build-readme.php
```

Con el Puente Bizkaia no sirve hoy: su GTFS caducó y `build-database.php` para si `feed_end_date` es
anterior a hoy.

### 7.3 Pausar una red

Hay dos formas, y ninguna borra nada:

| Forma | Qué pasa | Cómo |
|---|---|---|
| Sacarla del registro | Desaparece de la app; no se construye | Mover la ficha a `api/Networks/pending/` y regenerar como en 7.4 |
| Reservarla | Sigue en la app, pero fuera de «bases» y del planificador | Añadir su slug (separado por comas) a `REDES_RESERVADAS` en `rebuild-schedule.yml` y en `deploy-prueba.yml` |

Ojo con reservar otra red (deducido del flujo, no probado): en un despliegue rápido, las bases se bajan de «bases» y
la reservada no está allí. El paso «Verify databases exist and are non-empty» fallaría salvo que su base esté en git,
como la de Villavesas (`bideplus/.gitignore` solo deja pasar `data/villavesas.sqlite`).

### 7.4 Retirar una red

No consta en el repo un procedimiento. Deducido del código:

1. Borra `api/Networks/<red>.php` e `icons-<red>/`.
2. Quita su slug de `gtfs.holidays.fallback.networks` de las demás fichas. Si se queda alguno, `tests/unit-test.php`
   falla («red <ficha>: configuración completa») y la construcción no lo cuenta («AVISO: <red>, red de respaldo de los
   festivos, no está en api/Networks»). `Core\Networks::get()` con un slug que no existe da error; solo `?red=`
   (`Networks::fromQuery()`) cae en la red por defecto. Los avisos de llegada guardados de esa red se olvidan solos.
3. Regenera lo que sale de las fichas: `build-networks-js.php`, `build-networks-css.php`, `build-404.php`,
   `build-llms.php`, `build-readme.php`, `build-plusa-shortcuts.php` y `build-sitemap.php`.
4. Borra a mano `sitemaps/<red>.xml`: `build-sitemap.php` no borra los sitemaps que sobran.
5. Pasa `python tests/run-all.py`.
6. Tras subirlo, la release «bases» borra su `.sqlite.gz` cuando ni el `bases.json` nuevo ni el anterior lo citan
   (dos reconstrucciones). Su release `pace-data-<red>` y sus capturas del motor no se borran solas.

No consta en el repo cómo trata la puerta del planificador (`tests/planner-check.php`) una red que desaparece, ni una
redirección para las URL de una red retirada.

## 8. Datos del directo e historial

La app no guarda el directo: lo lee de los feeds de la sección 2.3 en cada petición, con caché corta. Lo que sí se
guarda es lo que se aprende de él (muestras del motor), las capturas en bruto y unos pocos datos de usuario. Del motor
privado (`Garridoparrayeray/bideplus-engine`) aquí solo se cuenta qué entra y qué sale.

### 8.1 La captura de GitHub: «Ritmo de los buses (k)»

`.github/workflows/pace-capture.yml`, con `.github/scripts/captura-continua.sh`:

- Cron `17 * * * *` (cada hora), `*/10 * * * *` (las redes cuyo feed venía vacío) y `0 4 * * *` (recalibrado). Horas
  en UTC.
- Redes: las de motor y SIRI VM (`bus`, `bilbobus`, `lurraldebus`) y las de `capture => 'gtfs-rt'` (`alavabus`,
  `renfe`, `renfe-ld`).
- Cada trabajo captura hasta 330 min, cada 20 s, en bloques de una hora. Para tras 5 bloques vacíos. Las de
  `gtfs-rt` solo guardan.
- Acumulados de cada red: `pace-samples.jsonl`, `segment-samples.jsonl`, `coverage-samples.jsonl`, `eta-eval.jsonl` y
  `chain-samples.jsonl`. Van a la release `pace-data` (Bizkaibus) o `pace-data-<red>`.
- Archivo: las capturas en bruto y las muestras nuevas de cada bloque van a la release mensual `capturas-AAAA-MM`
  (Bizkaibus) o `capturas-<red>-AAAA-MM` del repositorio del motor. Necesita el secreto `ARCHIVO_TOKEN`. Con una
  release de pruebas, el archivo va a `<RELEASE>-capturas-…`.
- Retención: `coverage-samples.jsonl` y `eta-eval.jsonl` se podan a `SAMPLES_RETENTION_DAYS` del motor
  (`realtime-backtest.php`, privado) con `.github/scripts/podar-acumulado.py`. `infra/serverplusa/README.md` dice 120
  días (vueltas del bus, 28). Las capturas archivadas no se podan.

### 8.2 El recalibrado

A las 04:00 UTC, `.github/scripts/recalibrar.sh` baja los acumulados (y `eta-eval-historial.jsonl`), construye la base
o la baja, y escribe en el motor `*/data/pace-factors.json`, `segment-times.json`, `trip-offsets.json` y
`block-chains.json`. Los sube a la rama `main` y a la rama `planificador` del repositorio del motor. Los leen la app
en vivo (el motor va en el despliegue) y, si está `engine/`, `build-offline-data.php` y `build-network-map.php`.

«Historial de precision de las llegadas» (`.github/workflows/eta-historial.yml`, a mano) rehace
`eta-eval-historial.jsonl` en `pace-data` desde los registros de la captura, que GitHub borra a los 90 días.

### 8.3 Los trabajos de casa (apagados)

`infra/serverplusa/bideplus/` tiene la captura y el recalibrado listos para el servidor de casa (PR #175). **No corren
hasta que se encienden**: `bideplus-captura.service` y `bideplus-recalibrado.timer` están apagados. Cómo encenderlos,
en `infra/serverplusa/README.md` («Captura y recalibrado en casa») y en [CASA.md](CASA.md).

Qué harán, según `infra/serverplusa/bideplus/trabajos/captura.sh` y `comun.sh`:

- Todas las redes. Motor cada 20 s en bloques de una hora; GTFS-Realtime cada 30 s (Renfe y Renfe LD, cada 10 s),
  solo cuando cambia; avisos cada minuto; GTFS una vez al día (05:30, hora de Madrid), solo si cambia.
- Recalibrado a las 04:20 (hora de Madrid), con las bases que sirve la web (`/srv/apps/bideplus/current/app/data`).
- Mientras `TRABAJOS_PUBLICAR=0`, no sube nada: compara con GitHub. Con `1`, sube el recalibrado al motor y el
  archivo de cada bloque a sus releases, como GitHub. Necesita `GITHUB_TRABAJOS_TOKEN`.

Dónde guarda (`HISTORIAL` = `/srv/data/bideplus-historial`):

| Ruta | Qué |
|---|---|
| `capturas/<red>/<AAAA-MM>/vm-<AAAAMMDD-HHMM>.tar.xz` | El directo en bruto, por horas |
| `avisos/<AAAA-MM>/av-<AAAAMMDD-HHMM>.tar.xz` | Las incidencias de todas las redes |
| `gtfs/<fuente>/<AAAAMMDD-HHMM>.zip` | Los horarios, solo cuando cambian |
| `acumulados/<red>/*.jsonl` | Las muestras, podadas como en GitHub |
| `acumulados/<red>/completo/<AAAA-MM>/*.jsonl(.xz)` | Las mismas sin podar nunca, por meses |
| `recalibrado/<AAAAMMDD>/` | El resumen de cada noche (`resumen.md`, `fallos`) |
| `trabajo/`, `estado/` | Bloques en curso y cerrojos |

`infra/serverplusa/README.md` estima 1–2 GB al mes de disco. `trabajos.sh semilla` arranca los acumulados desde las
releases `pace-data*`; `trabajos.sh devolver` los devuelve a GitHub (con `GITHUB_DEVOLVER_TOKEN`).

### 8.4 El almacén (Redis en casa, Upstash en Vercel)

`Core\Store` habla la API REST de Upstash (`UPSTASH_REDIS_REST_URL` y `UPSTASH_REDIS_REST_TOKEN`, o `KV_REST_API_URL` y
`KV_REST_API_TOKEN`). En casa, desde la fase 2 (6-12-2026), esa dirección es SRH, que traduce la API a un Redis propio
(`/srv/data/bideplus-redis`); en Vercel es Upstash, con la copia que hace la reserva cada 10 minutos
([CASA.md](CASA.md), secciones 11 y 20). Según `infra/serverplusa/README.md`, guarda las suscripciones push, las alertas de llegada
pendientes, los límites de peticiones y el registro del cron.

- `CronHeartbeat`: claves `cron:heartbeat` y `live:full:<red>`, 7 días.
- `/api/live/record` (`LiveRecordController`, con `BIDE_CRON_SECRET`) guarda los pasos del motor y manda las
  notificaciones; `/api/live/history` los lee. La retención de esos pasos no consta en el repo público.

### 8.5 Quién consume qué

| Dato | Lo usa |
|---|---|
| Bases | La app, el planificador, el mapa de la red, los horarios sin conexión, los sitemaps |
| Acumulados `pace-data*` | La captura y el recalibrado siguientes; los trabajos de casa (`semilla.sh`) |
| Recalibrado del motor | La app en vivo; `build-offline-data.php`; `build-network-map.php` |
| Capturas `capturas-*` | Archivo; no consta un lector automático |
| Almacén | Avisos de llegada, notificaciones, vigilancia del cron; el recuento de usuarios únicos (`GET /api/visits` con la clave del cron o `BIDE_VISITS_KEY`) |

### 8.6 El paquete de casa en R2

`.github/scripts/paquete-casa.sh` empaqueta la versión desplegada (con el motor y la base de Villavesas, por eso el
bucket es privado) como `<fecha>-<sha7>.tar.zst` y `latest.json`. Lo sube a `releases/` del bucket y guarda 4
(`GUARDAR_EN_R2=4`). Secretos: `R2_CASA_ENDPOINT`, `R2_CASA_ACCESS_KEY_ID`, `R2_CASA_SECRET_ACCESS_KEY` y
`R2_CASA_BUCKET`. El nombre que usa el repo en los ejemplos es `bideplus-casa` (`infra/serverplusa/DOMINGO.md`,
`infra/serverplusa/bideplus/.env.example`). Justo después, `.github/scripts/paquete-casa-github.sh` cifra el mismo
paquete con age para la clave del servidor y lo deja en la release pública `casa`, con `casa.json`: la segunda vía de
casa cuando no llega a R2 ([FLUJOS.md](FLUJOS.md), sección 4.6). Cómo lo recoge casa, en [CASA.md](CASA.md).

## 9. Mapa base y geocaché

### 9.1 El mapa base

`bideplus/map-data/euskal-herria.pmtiles` es el fondo del mapa del viaje, del mapa de la red (`/mapa`) y del mapa de
cada línea en la app de cada red, con `bideplus/js/route/basemap.js` y `lib/protomaps-leaflet`:

- En el viaje, si el viaje no cabe entero en su recuadro, o si no carga, el mapa usa las teselas de OpenStreetMap.
- En `/mapa` y en el mapa de cada línea (`js/app/line-map.js`), las teselas de OpenStreetMap y, si dejan de llegar (4
  fallidas y más fallidas que cargadas), el mapa base (`addAreaBasemap()`). No va siempre: el mapa base lo dibuja el
  móvil, y al acercar y arrastrar costaba unas diez veces más. `lib/protomaps-leaflet` y el mapa base solo se bajan
  entonces.

Lo hace `.github/scripts/mapa-base.sh`:

- Recuadro `-3.52,41.86,-0.65,43.60` (Euskadi, Nafarroa e Iparralde con unos 5 km de margen), zoom 6 a 15.
- Capas: agua, usos del suelo, ríos, edificios, carreteras, tren y lugares.
- Necesita `osmium-tool`, `gdal-bin` y `tippecanoe`. El mar sale de `water-polygons-split-4326.zip` (osmdata), en la
  variable `MAR_ZIP`.

```bash
.github/scripts/mapa-base.sh salida.pmtiles mar.geojson euskadi-latest.osm.pbf comunidad_foral_de_navarra-latest.osm.pbf …
```

Esa orden va desde la raíz del repositorio. No baja los mapas: necesita los `.osm.pbf` ya bajados.

En la noche:

- Los mapas salen de `OSM_ORIGEN` (`https://download.openstreetmap.fr/extracts/europe`), los de `MAPAS_FONDO`
  (euskadi, navarra, pyrenees_atlantiques y, por las esquinas del recuadro, cantabria, burgos, soria, la_rioja, landes,
  zaragoza y huesca).
- El mapa base se guarda en la caché de Actions una semana; el mar recortado, un año («El mar (osmdata, 900 MB) se
  recorta una vez al año»).
- Si falla, no para nada: «Sin mapa base: el mapa del viaje y el de la red usan las teselas de OSM».

Los mapas de OSM también dan al planificador las tablas de andar, los lugares y las calles del mapa
(`MAPAS_OSM`: euskadi, navarra, pyrenees_atlantiques; `MAPAS_ALREDEDOR`: cantabria, la_rioja, burgos, landes, que
solo dan lugares a 1500 m de una parada). Se guardan en la caché por semana.

### 9.2 La geocaché

`bideplus/scripts/geocache.json` guarda el «barrio, zona, municipio» de cada punto, para que las paradas tengan zona
en el buscador. La escribe `build-database.php` (`Build\Geocode`, `bideplus/scripts/build/geocode.php`):

- Solo geocodifican las redes sin `skip_geocode`: `bus`, `euskotren`, `renfe`, `tranvia-bilbao` y `tranvia-vitoria`.
- La clave es `round(lat, 3),round(lon, 3)` (unos 110 m). El registro dice «~1km clusters», que no cuadra.
- Pregunta a Nominatim (geocodificación inversa, zoom 16 y después 10). Un valor guardado vacío se vuelve a preguntar
  (hasta `GEOCODE_MAX_RETRIES` por ejecución); un fallo HTTP no se guarda y se reintenta en la siguiente.
- Límites: `GEOCODE_MAX_NEW`, `GEOCODE_MAX_RETRIES` y `GEOCODE_PAUSE_US` (sección 3.3). La captura y «Build new
  network database» usan `GEOCODE_MAX_NEW=0`.
- Tras desplegar, la noche sube `geocache.json`, `sitemap-lastmod.json` y los sitemaps a `master` desde un árbol
  aparte (commit «chore: update geocache, sitemap lastmod and sitemaps», hasta 3 intentos). Si no sube, solo avisa.

En este commit tiene 4683 entradas. Para comprobarlo:

```bash
php -r 'echo count(json_decode(file_get_contents("scripts/geocache.json"), true)), "\n";'
```

## 10. Comprobaciones de los datos

Todas desde `bideplus/`. Las de base necesitan las bases en `data/` (sección 3.2).

| Prueba | Qué mira | Cuándo corre |
|---|---|---|
| `tests/data-integrity.php` | Tablas; paradas, líneas y viajes > 0; coordenadas dentro de `checks.bounds` (por defecto 41.5–44.0 de latitud, −6.5 a −1.0 de longitud); viajes de menos de `checks.max_trip_hours` (10 por defecto); huérfanos; horas hacia atrás; calendarios; `trip_aliases`; `stop_aliases` (lleva a una parada que existe y el id viejo ya no lo es); trazados; `dist_m`; saltos de más de 10 km a más de 360 km/h | Puerta de la noche, `static-checks.py`, `new-network.php` |
| `tests/unit-test.php` | Lógica sin red ni motor, con fixtures reales (servicio reducido de Renfe) | Puerta de la noche |
| `tests/api-contract.py` | Forma del JSON de cada ruta en todas las redes | Puerta de la noche |
| `tests/planner-check.php` | Planificador: todas las redes salvo `--except`; ninguna pierde más del 30 % de los viajes de los mismos días; consultas fijas | Puerta del planificador |
| `scripts/published-schedule.php` | Días de horario que quedan y fuente usada | Final de la noche |
| `tests/build-test.php` | Las clases de `scripts/build/` (calendarios, festivos) | «Tests» |
| `tests/geocache-test.php` | La geocaché, sin red | «Tests» |
| `tests/static-checks.py` | Que lo generado desde las fichas está al día; los sitemaps ignoran las redes que no están en `bases.json` | «Tests» |
| `tests/api-smoke.py` | Todas las rutas en todas las redes | «Tests» |
| `tests/network-samples.php` | Una muestra por red para las pruebas de API e interfaz | Lo usan las anteriores |
| `.github/scripts/avisos-reconstruccion.py` | Qué avisos de la reconstrucción se cuentan en la incidencia: lo nuevo y lo que se recupera | Final de la noche |
| `.github/scripts/live-health.py` | Directo creíble, cron no callado y, como aviso, horario publicado caducado | «Vigilar el directo» |

Lo rápido (sin navegador, unos 15 s):

```bash
python tests/run-all.py --rapido
```

Todo (con navegador, unos 10 min):

```bash
python tests/run-all.py
```

Solo la integridad de las bases:

```bash
php tests/data-integrity.php
```

Los días de horario que le quedan a cada red:

```bash
php scripts/published-schedule.php
```

Los días sin servicio en las dos próximas semanas: `build-database.php` para si no hay ningún viaje en ninguno de
ellos (un GTFS vacío pero válido), y en la noche esa red cuenta como fallida (una opcional va con la base de ayer, una
obligatoria para el flujo); `new-network.php`, al validar una red, avisa además de cada día suelto sin viajes. Los
cuentan los dos con `Build\Calendars::daysWithoutService()`.

## 11. Dónde mirar en el código

| Pregunta | Fichero |
|---|---|
| ¿Qué redes hay y cómo se configuran? | `bideplus/api/Networks/*.php`, `bideplus/api/Core/Networks.php` |
| ¿Qué redes están pendientes y qué se ha pedido? | `bideplus/api/Networks/pending/README.md` |
| ¿Cómo se construye una base? | `bideplus/scripts/build-database.php`, `bideplus/scripts/build/*.php` |
| ¿Qué tablas tiene una base? | `bideplus/scripts/build/schema.php` |
| ¿Cómo abre la app una base? | `bideplus/api/Core/Database.php` |
| ¿Cómo se baja una base de producción? | `bideplus/scripts/fetch-databases.php` |
| ¿Qué hay en la release «bases»? | `bideplus/scripts/prepare-databases.php` |
| ¿Qué hace la noche y en qué orden? | `.github/workflows/rebuild-schedule.yml` |
| ¿Qué redes se reservan? | `REDES_RESERVADAS` en `.github/workflows/rebuild-schedule.yml` y `deploy-prueba.yml` |
| ¿Cuándo caduca el horario de una red? | `bideplus/scripts/published-schedule.php`, `bideplus/scripts/build/expiry.php` |
| ¿De dónde salen los festivos? | `bideplus/api/Config/holidays.php`, `bideplus/scripts/build/holidays.php`, `bideplus/scripts/build/calendars.php` |
| ¿Cómo se detecta una huelga? | `bideplus/api/Config/reduced-service.php`, `bideplus/api/Services/ReducedService.php` |
| ¿Cómo se añade una red? | `bideplus/scripts/new-network.php`, `CONTRIBUTING.md` («Añadir una red») |
| ¿Qué construye una rama con una red nueva? | `.github/workflows/build-new-network.yml` |
| ¿Cómo se captura y recalibra el directo? | `.github/workflows/pace-capture.yml`, `.github/scripts/captura-continua.sh`, `.github/scripts/recalibrar.sh` |
| ¿Cómo se suben y bajan los acumulados? | `.github/scripts/pace-data.sh`, `.github/scripts/podar-acumulado.py` |
| ¿Qué harán los trabajos de casa? | `infra/serverplusa/bideplus/trabajos/*.sh`, `infra/serverplusa/bideplus/docker-compose.trabajos.yml` |
| ¿Qué guarda el almacén? | `bideplus/api/Core/Store.php`, `bideplus/api/Controllers/LiveRecordController.php` |
| ¿Cómo se hace el paquete de casa? | `.github/scripts/paquete-casa.sh` |
| ¿Cómo se hace el mapa base? | `.github/scripts/mapa-base.sh`, `bideplus/js/route/basemap.js` |
| ¿Cómo se geocodifica? | `bideplus/scripts/build/geocode.php`, `bideplus/scripts/geocache.json` |
| ¿Cómo se hacen los sitemaps? | `bideplus/scripts/build-sitemap.php`, `bideplus/scripts/sitemap-lastmod.json` |
| ¿Qué comprueba la integridad? | `bideplus/tests/data-integrity.php`, `bideplus/tests/README.md` |
| ¿Cómo se construye el planificador? | `bideplus/scripts/build-planner.php`, `bideplus/tests/planner-check.php` |
| ¿Qué no debe servirse nunca? | `.github/scripts/comprobar-privado.sh`, `bideplus/vercel.json` |
