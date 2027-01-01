# Piezas de BidePlus: qué hay y cómo encaja

El mapa técnico de la app: dónde corre, qué hace cada archivo de `bideplus/`, por dónde entra el directo, qué guarda
el almacén y qué genera cada script. Sirve para orientarse sin ayuda y para buscar en él (cada sección se entiende
sola). Las rutas que empiezan por `bideplus/`, `.github/` o `infra/` son relativas a la raíz del repositorio
`garridoparrayeray/bizkaibus-renewed`.

Lo que no está aquí:

- las fuentes de datos, la construcción de las bases y la reconstrucción de la noche: [DATOS.md](DATOS.md);
- los flujos de GitHub Actions, los despliegues y las releases: [FLUJOS.md](FLUJOS.md);
- las cuentas, los secretos, las variables de entorno, Cloudflare, el DNS, los costes y lo legal:
  [CUENTAS.md](CUENTAS.md);
- el servidor de casa: [CASA.md](CASA.md);
- quién vigila qué y las estadísticas de visitas: [VIGILANCIA.md](VIGILANCIA.md);
- las tareas paso a paso: [RECETAS.md](RECETAS.md); las caídas: [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md).

## 1. Qué es BidePlus

BidePlus (Bide+, `https://www.bideplus.eus`) es una web instalable (PWA) de horarios y tiempo real del transporte
público de Euskadi, la Comarca de Pamplona e Iparralde. Hay una app por red con su propio nombre, colores e
iconos («Bizkaibus+», «Metro+»…) y un inicio común con favoritos, avisos, mapa de la red, estado de las redes y un
planificador de viajes.
Está en cuatro idiomas: castellano (por defecto), euskera, inglés y francés. Está hecha en PHP sin framework, con
bases SQLite de solo lectura (una por red), JavaScript sin compilar y un service worker. Las piezas que se mueven son
cinco: las bases, que se reconstruyen cada noche; el directo, que se pide a los operadores en cada petición; un cron
externo que llama cada minuto a `/api/live/record`; un almacén Redis (en casa, y Upstash para Vercel) para el registro del directo
y las notificaciones; y el motor privado `bideplus-engine` (cálculo de llegadas de tres redes de autobús y planificador).

Las 32 redes activas salen de `bideplus/api/Networks/*.php`, ordenadas por su clave `order`. La red por defecto es
`bus` (`default_network` en `bideplus/api/Config/site.php`). La tabla lleva las 16 primeras; las demás son Navarra bus y
las 15 redes locales (`Networks::isLocal`), todas de autobús menos el funicular de Artxanda.

| `slug` | App | Tipo (`kind`) | Directo (`live`) | Motor (`engine`) | Base (`data/<db>.sqlite`) |
|---|---|---|---|---|---|
| `bus` | Bizkaibus+ | bus | `vehicle-monitoring` | `bizkaibus` | `bizkaibus` |
| `metro` | Metro+ | metro | `trip-updates`, `vehicle-positions` | — | `metrobilbao` |
| `euskotren` | Euskotren+ | train | `trip-updates` | — | `euskotren` |
| `renfe` | Renfe Cercanías+ | train | `trip-updates`, `vehicle-positions` | — | `renfe` |
| `lurraldebus` | Lurraldebus+ | bus | `vehicle-monitoring` | `lurraldebus` | `lurraldebus` |
| `tranvia-bilbao` | Tranvía Bilbao+ | tram | `trip-updates` | — | `tranviabilbao` |
| `tranvia-vitoria` | Tranvía Vitoria+ | tram | `trip-updates` | — | `tranviavitoria` |
| `bilbobus` | Bilbobus+ | bus | `vehicle-monitoring` | `bilbobus` | `bilbobus` |
| `tuvisa` | Tuvisa+ | bus | `trip-updates`, `vehicle-positions` | — | `tuvisa` |
| `dbus` | Dbus+ | bus | `trip-updates`, `vehicle-positions` | — | `dbus` |
| `alavabus` | Álavabus+ | bus | `trip-updates`, `vehicle-positions` | — | `alavabus` |
| `launion` | La Unión+ | bus | — (solo horario) | — | `launion` |
| `renfe-ld` | Renfe LD+ | train | `trip-updates`, `vehicle-positions` | — | `renfe-ld` |
| `txiktxak` | Txik Txak+ | bus | `trip-updates` | — | `txiktxak` |
| `sncf` | SNCF+ | train | `trip-updates` | — | `sncf` |
| `villavesas` | Villavesas+ | bus | — (sus URL de GTFS-Realtime están a `null`) | — | `villavesas` |

`bideplus/api/Networks/pending/` (el Puente Bizkaia y Sopelbus) no se carga: esas fichas esperan un GTFS
vigente. Villavesas está fuera del planificador (`--except=villavesas`, la línea `REDES_RESERVADAS` de
`.github/workflows/rebuild-schedule.yml`).

## 2. Dónde corre hoy y cómo saber quién ha respondido

Estado a 6 de diciembre de 2026:

| Dirección | Quién sirve | Notas |
|---|---|---|
| `https://www.bideplus.eus` | el servidor de casa `serverplusa`, por Cloudflare (registro con proxy) y un túnel de Cloudflare | producción |
| `https://casa.bideplus.eus` | siempre el servidor de casa | para probar casa aunque `www` esté en Vercel |
| proyecto de producción de Vercel | reserva en caliente con la misma versión | `www` pasa a Vercel con `infra/serverplusa/bideplus/bin/cambio.sh` o solo con el vigía `vigia.sh` |
| `https://bideplus.eus` (sin `www`) | Vercel, que redirige a `www` | la redirección está en Vercel, no en el repositorio |
| `https://bideplusmiamor.vercel.app` | copia de prueba en Vercel (rama `prueba`) | `noindex`, almacén solo de lectura, sin push ni cron (sección 16) |
| `http://localhost:8011` | `bideplus/dev-router.php` en tu ordenador | sección 16 |

El cambio de `www` toca solo el registro DNS de `www` en Cloudflare: `cambio.sh casa`, `cambio.sh vercel` y
`cambio.sh estado`. Con `www` en Vercel el registro va sin proxy (nube gris). El vigía corre cada 2 minutos en el
servidor de casa y pasa `www` a Vercel si casa no responde por Cloudflare. Detalle en [CASA.md](CASA.md).

El almacén Redis está en dos sitios desde la tarde del 6-12-2026 (la «fase 2»). Casa usa su propio Redis (servicio
`redis`), al que la app habla con la misma API de Upstash gracias a SRH (servicio `srh`): no hay código distinto,
solo otra `UPSTASH_REDIS_REST_URL`. Vercel sigue con Upstash. Cada 10 minutos, `bideplus-reserva.timer` copia de casa a
Upstash lo que Vercel necesitaría si le toca servir (la clave de las notificaciones, los suscritos y las novedades ya
avisadas); el vigía hace una última copia antes de pasar `www` a Vercel y, al volver, suma a casa lo que Vercel
escribió en Upstash (`almacen copiar`). Detalle en [CASA.md](CASA.md), secciones 11 y 20.

En casa, la app corre en Docker (proyecto `bideplus`): nginx 1.30 (servicio `web`, escucha solo en local), PHP-FPM
8.3 (servicio `app`) y `cloudflared` (el túnel). Cada versión está en `/srv/apps/bideplus/releases/<versión>` y
`current` apunta a la que se sirve. Vercel corre PHP 8.5 con el runtime `vercel-php@0.9.0` en la región `cdg1`.

### Cómo saber quién ha respondido

Las cabeceras de una respuesta:

| Cabecera | Casa (por Cloudflare) | Vercel con `www` sin proxy |
|---|---|---|
| `server` | `cloudflare` | `Vercel` |
| `cf-ray` | sí | no |
| `cf-cache-status` | sí (`HIT`, `MISS`, `DYNAMIC`…) | no |
| `x-vercel-id` | no | sí |
| `Cloudflare-CDN-Cache-Control` | no llega al navegador (Cloudflare se la queda) | no |

`infra/serverplusa/bideplus/smoke.sh` reconoce Cloudflare por `cf-ray`; `.github/workflows/check-production.yml`
usa `x-vercel-id` para decir dónde corre el servidor.

```bash
curl -sI https://www.bideplus.eus/ | grep -iE '^(server|x-vercel-id|cf-ray|cf-cache-status|x-bide-shell)'
```

No uses `HEAD` (`curl -I`) con `/api/...`: el router de la app (`bideplus/api/Core/Router.php`) solo acepta `GET` o
`POST` y contesta `405` a `HEAD`, en casa y en Vercel. Para ver las cabeceras de la API, pide con `GET`:

```bash
curl -s -o /dev/null -D - https://www.bideplus.eus/api/status
```

La versión servida:

- La cadena de versión (Ajustes, y el formulario de sugerencias) es `<número> · <fecha> · <commit de 7 cifras>`. La
  escribe `bideVersion()` en `bideplus/api/Views/bide-components.php` con la primera entrada de
  `bideplus/api/Services/Changelog.php` y la variable `VERCEL_GIT_COMMIT_SHA`. En casa esa variable la pasa nginx
  como parámetro FastCGI (`scripts/build-nginx-conf.php --commit`); `smoke.sh` busca ` · <commit7>` en `/`.
- `X-Bide-Shell: <huella>` en las páginas: la huella de los archivos del shell (sección 12). Es igual en casa y en
  Vercel si llevan la misma versión.
- `GET /api/app/version` da `{version, notes}`: el número de versión del changelog, sin commit.

```bash
curl -s https://www.bideplus.eus/ | grep -o 'data-settings-version>[^<]*'
```

## 3. Entradas del servidor y rutas

Todo PHP entra por dos archivos de `bideplus/api/`. No hay framework. `bideplus/api/autoload.php` carga
`Engine\X\Clase` desde `bideplus/engine/x/Clase.php` (el motor privado) y cualquier otra clase desde `bideplus/api/`
según su espacio de nombres (`Core\Router` → `api/Core/Router.php`).

### `bideplus/api/index.php` (la API, JSON)

1. Pone la zona horaria `Europe/Madrid`.
2. Elige la red con `?red=` (`Core\Config::set(Networks::fromQuery(...))`). Sin `red` o con una que no existe, la
   red por defecto (`bus`).
3. Registra las rutas de la sección 4 y llama a `$Router->dispatch($Req)`. Un error no capturado da `500` con
   `Internal error`.

### `bideplus/api/shell.php` (las páginas HTML)

- Decide la página con `Core\PagePath::canonical`. Una ruta desconocida da `404` (`Core\NotFound`, sección 15); una
  forma no canónica, `301` a la buena.
- `/planificador` da `308` a `/` y conserva la consulta.
- Un `?red=` en mayúsculas o que no existe da `301`.
- Reparto: `/mapa` → `Views/network-map.php`; `/estado` → `Views/estado.php`; `/pantalla/{id}` → `Views/screen.php`;
  `/` sin `red` → `Views/menu.php`; el resto (una red, `/stops/{id}`, `/lines/{id}/...`) → `Views/app-page.php` y
  `Views/app.php`.
- Un idioma que no es el castellano se traduce al final con un búfer de salida (`Core\Lang::translateHtml`).
- Caché de las páginas: `Cache-Control: public, max-age=0, s-maxage=3600, stale-while-revalidate=7200` y
  `Vary: Host`, solo en respuestas `200` y nunca en el dominio de la copia de prueba. Las páginas con el horario de
  hoy bajan `s-maxage` a los segundos que faltan para la medianoche de Madrid, sin `stale-while-revalidate`
  (`Views/app-page.php`).
- Manda `X-Bide-Shell: <huella>` si `api/Config/shell-hash.php` no está vacío.

### `bideplus/vercel.json` (las reglas de Vercel, y de casa)

Las rutas, en orden:

1. Cabeceras de seguridad para todo (sección 14).
2. `X-Robots-Tag: noindex, nofollow` en el host `bideplusmiamor.vercel.app`.
3. Archivos estáticos (css, js, woff2, png, webp, svg, ico, jpg, json; fuera de `api/`, `data/`, `scripts/`,
   `tests/`, `engine/` y sin `sw.js`): `Cache-Control: public, max-age=0, s-maxage=86400`.
4. `/lib/leaflet-x.y.z/`: `immutable`, un año. `/lib/leaflet/` es un alias de `/lib/leaflet-1.9.4/`.
5. `/(data|scripts|tests|engine)/...` y `/api/<Mayúscula>...` van a `index.php`, que contesta `404`.
6. `/planificador/pantallas/` da `308` a `/`; `/sitemap.xml` sirve `/sitemap-index.xml`; `/robots.txt` en el host
   de la copia de prueba sirve `/robots-miamor.txt`.
7. `handle: filesystem` (los archivos que existen se sirven tal cual).
8. `/api/(.*)` → `api/index.php`; todo lo demás → `api/shell.php`.

Otras claves: `git.deploymentEnabled.master` es `false` (Vercel no despliega solo al subir a `master`: despliega el
flujo de GitHub, ver [FLUJOS.md](FLUJOS.md)) y `ignoreCommand` salta los commits con `[preview]`.
`bideplus/scripts/vercel-launcher.py` parchea el lanzador del runtime de PHP en el despliegue.

En casa, `bideplus/scripts/build-nginx-conf.php` lee este mismo `vercel.json` y escribe `casa/nginx-http.conf` y
`casa/nginx-server.conf` dentro del paquete de cada versión: mismas rutas y mismas cabeceras (sección 14).

### Caché en la CDN

La app manda `Cache-Control: public, max-age=0, s-maxage=N, stale-while-revalidate=2N` (`Core\Response`). En Vercel
lo usa su CDN. En casa, nginx (`infra/serverplusa/bideplus/nginx/nginx.conf`) pasa el valor con `s-maxage` a
`Cloudflare-CDN-Cache-Control`, que usa Cloudflare, y al navegador le deja `public, max-age=0`. Los estáticos sin
regla propia llevan `public, max-age=0, must-revalidate` (`STATIC_CACHE_CONTROL` en `build-nginx-conf.php`).

### Mucha gente a la vez (solo en casa)

Las salidas son casi todo el trabajo del servidor. `Core\Busy` mira la carga del último minuto y, con los límites de
`BIDE_BUSY_LOAD` (`infra/serverplusa/bideplus/nginx/php.conf`, «4 10»), cambia las rutas `LIVE`:

| Carga | `X-Bide-Refresh` | La app pide las salidas | `s-maxage` | `stale-while-revalidate` |
|---|---|---|---|---|
| menos de 4 | 1 | cada 25 s | 10 | 20 |
| de 4 a 10 | 2 | cada 50 s | 20 | 20 |
| 10 o más | 2 | cada 50 s, y recibe al momento la última copia | 20 | 100 |

- `js/api.js` guarda el número de `X-Bide-Refresh` y `Api.refreshMs()` multiplica por él los refrescos de las salidas,
  la ficha del viaje y el planificador. La siguiente petición espera a la anterior (`startLiveRefresh`, `js/app/core.js`).
- La última copia la da nginx (`fastcgi_cache directo`, en `/dev/shm`): Cloudflare no sirve la caducada mientras pide
  la nueva, comprobado el 28-12-2026. Solo guarda respuestas con `X-Bide-Refresh: 2`.
- Sin `BIDE_BUSY_LOAD` (Vercel, local) no cambia nada. Para quitarlo en casa: déjalo vacío y recarga nginx.

## 4. La API, ruta a ruta

Todas cuelgan de `/api` y aceptan `?red=<slug>` (sin él, `bus`). Los segundos de caché salen de
`bideplus/api/Core/CacheSeconds.php`: `LIVE` 10, `STATUS` 30, `MINUTE` 60, `VERSION` 600, `STATIC` 3600, `DAY`
86400. «no-store» es sin caché. Si una fuente falla y no hay copia anterior, la respuesta se guarda en el CDN como
mucho `LIVE` (10 s) aunque la ruta tenga más (`Cache::$iEmptyFailures`).

| Método | Ruta (parámetros) | Controlador | Devuelve | Caché (s) |
|---|---|---|---|---|
| GET | `/search` (`q`, 2 letras o más) | `SearchController::search` | paradas y líneas | 3600 |
| GET | `/nearby` (`lat`, `lon`, `limit` 1–10, por defecto 5) | `StopsController::nearby` | paradas cercanas | no-store |
| GET | `/stops/{id}` | `StopsController::show` | la parada | 3600 |
| GET | `/stops/{id}/departures` (`limit` 1–40, por defecto 8) | `StopsController::departures` | próximas salidas con directo | 10 |
| GET | `/trips/{tripKey}` (`stopId`) | `StopsController::tripStops` | paradas del viaje | 60 |
| GET | `/lines` | `LinesController::index` | líneas de la red | 3600 |
| GET | `/lines/{id}` | `LinesController::show` | la línea | 3600 |
| GET | `/lines/{id}/timetable` (`date`, `hourFrom`, `hourTo`, `stopId`) | `TimetableController::show` | horario | 60 |
| GET | `/lines/{id}/schedule-text` | `LinesController::scheduleText` | horario oficial por periodos (`source`: `operator` o `gtfs`; con `gtfs`, `until` es el último día que se mira, anterior a hoy si el horario publicado ha caducado) | 3600 |
| GET | `/lines/{id}/route` | `LinesController::route` | recorrido para el mapa | 3600 |
| GET | `/alerts` (`line`, `stop`) | `AlertsController::index` | incidencias y `reducedService` | 60 |
| GET | `/reduced` | `AlertsController::reduced` | servicio reducido (sección 10) | 60 |
| GET | `/vehicles/{tripKey}` (`stopId`) | `RealtimeController::vehicle` | ficha del viaje | 10 |
| GET | `/status` | `RealtimeController::status` | estado del directo (sección 9) | 30 |
| GET | `/live/record` | `LiveRecordController::record` | tarea del cron (sección 8) | no-store |
| GET | `/live/history` (`line`, `date`, `key`) | `LiveRecordController::history` | pasos grabados de un día | no-store |
| POST | `/visit` | `VisitsController::record` | suma la visita a los usuarios únicos del día y del mes (`js/visit.js`); contesta 204 | no-store |
| GET | `/visits` (`key`) | `VisitsController::summary` | usuarios únicos de los últimos 30 días y 13 meses, con la clave del cron | no-store |
| GET | `/planner/live` (`legs`) | `PlannerController::live` | retrasos para el planificador (sección 11) | 10 |
| GET | `/push/key` | `PushController::key` | clave pública VAPID | 86400 (`no-store` sin claves) |
| POST | `/push/arrival` | `PushController::createArrival` | crea un «Avísame cuando llegue» | — |
| POST | `/push/arrival/{id}/cancel` | `PushController::cancelArrival` | lo quita | — |
| POST | `/push/incidents` | `PushController::saveIncidents` | guarda la suscripción a incidencias | — |
| POST | `/push/incidents/remove` | `PushController::removeIncidents` | la quita | — |
| POST | `/push/updates` | `PushController::saveUpdates` | guarda la suscripción a novedades | — |
| POST | `/push/updates/remove` | `PushController::removeUpdates` | la quita | — |
| GET | `/app/version` (`desde`, `lang`) | `AppController::version` | `{version, notes}` | 600 |
| GET | `/app/info` | `AppController::info` | `{html}`: Info y el aviso legal, para las páginas de línea, parada y red | 600 |
| GET | `/notice` | `AppController::notice` | el aviso general vigente | 60 |

Respuestas del router (`Core\Router`): `{param}` casa con `[^/]+`; una ruta que existe con otro método da `405`
(también `HEAD`); una ruta que no existe da `404` en JSON.

`tripKey` (`Core\TripKey`) es `línea-viaje-segundosDePrimeraSalida`, con `~` en lugar de guion dentro de las partes;
un viaje que no está en el horario es `extra-parada@andén-hora`.

## 5. Las clases de `bideplus/api/`

Cada archivo empieza con un comentario que dice para qué sirve. Aquí, una línea por clase.

### Núcleo (`bideplus/api/Core/`)

| Clase | Qué hace |
|---|---|
| `Router` | rutas con `{param}`, `404` y `405` en JSON |
| `Request` | ruta sin `/api` (o `?path=`), consulta, cuerpo JSON y cabeceras |
| `Response` | `json()`: escribe la respuesta, aplica `DisplayName` y la cabecera de caché |
| `ShellHash` | la huella de la versión en `X-Bide-Shell`, en las páginas y en `/api/app/info` |
| `Config` | la red de la petición (`?red=`, por defecto `default_network`) |
| `Networks` | registro de redes: lee `api/Networks/*.php` y añade `network`, `db_path`, `schedule_source_published` y `live`; ayudas `defaultSlug`, `urlSuffix`, `hasLive`, `hasFeedLive`, `isNew`, `listedStops`, `appList`, `brandList`, `splashLogoPath`, `defaultFavorites` |
| `Database` | abre la base SQLite de la red, solo lectura (sección 7) |
| `Store` | almacén Redis por la API REST de Upstash (sección 8) |
| `Cache` | caché en archivos del directorio temporal (sección 7) |
| `Live` | el directo: motor de la red o feed GTFS-Realtime, y el emparejador que toca |
| `Http` | peticiones `curl` (`get`, `getFirst` y `getAll`, varias a la vez); en PHP 8.5 reutiliza conexiones con `curl_share_init_persistent` |
| `Lang` | idiomas, traducción del HTML y enlaces `hreflang` (sección 13) |
| `Seo` | título (hasta 60 caracteres) y descripción (120–155) |
| `NotFound` | páginas `404` por idioma |
| `PagePath` | forma canónica de cada ruta de página |
| `CacheSeconds` | los segundos de caché de cada tipo de respuesta |
| `Ids`, `TripKey`, `DisplayName`, `NewBadge` | ids, claves de viaje, nombres en mayúsculas y minúsculas, etiqueta «Nuevo» |

### Controladores (`bideplus/api/Controllers/`)

| Controlador | Qué hace |
|---|---|
| `SearchController` | búsqueda de paradas y líneas |
| `StopsController` | parada, cercanas, salidas (ventana de 4 h, andenes) y paradas de un viaje |
| `LinesController` | líneas, recorrido y horario oficial en texto |
| `TimetableController` | horario de una línea por fecha y franja |
| `AlertsController` | incidencias (avisos de Metro, SIRI, GTFS-Realtime, Renfe) y servicio reducido |
| `RealtimeController` | `/status` (con `FeedStatus`) y la ficha de un viaje (`BusSheet`, `TrainSheet`, `ExtraSheet`) |
| `LiveRecordController` | la tarea del cron y el historial grabado (sección 8) |
| `PlannerController` | directo para los tramos del planificador (sección 11) |
| `PushController` | suscripciones push y avisos de llegada (sección 10) |
| `AppController` | versión y novedades, y el aviso general |

### Modelos (`bideplus/api/Models/`)

| Modelo | Qué hace |
|---|---|
| `LineModel` | búsqueda, lista, recorridos (`patterns`) y alias de líneas |
| `Search` | normaliza el texto de búsqueda |
| `ServiceJourney` | viajes y calendarios: qué circula un día, festivos |
| `Stop` | búsqueda, paradas cercanas, andenes, líneas que pasan y paradas renumeradas (`stop_aliases`) |

### Servicios (`bideplus/api/Services/`)

Directo y emparejamiento:

| Servicio | Qué hace |
|---|---|
| `GtfsRealtimeClient` | baja y lee un feed GTFS-Realtime (caché `gtfs_rt_<md5 de 12 de la URL>`) |
| `TripDelayMatcher` | casa cada viaje del feed con el horario por id de viaje |
| `TripUpdatesMatcher` | casa las previsiones por parada del feed |
| `PlatformMatcher` | casa trenes por andén y destino (Metro); fuente `trip-updates` o `siri-arrivals` |
| `ScheduleOnlyMatcher` | sin directo: solo el horario |
| `VehicleDelays`, `RoutePosition` | retraso y posición de cada vehículo en su recorrido |
| `FeedClock`, `FeedStopOrder`, `FeedTrust` | reloj local del feed (Álavabus), orden de paradas y confianza en el feed |
| `SwappedTrips` | autobuses con el número de otro viaje (Kbus, Erandio): más de `gtfs_rt.max_early_seconds` adelantados, pasan al viaje de su recorrido que va a esa hora |
| `PositionCheck` | las horas del feed contra el GPS (Kbus, Erandio, `gtfs_rt.check_positions`): si un retraso de más de 20 min no cuadra con dónde está el autobús, o el feed lo da por acabado a mitad de camino, va con su GPS o, si tampoco vale, con su horario |
| `DepartedRows`, `ServiceDay`, `StopArrivalTrips`, `JourneyStops` | salidas ya pasadas, día de servicio, viajes por parada, paradas por viaje |
| `DelayStats`, `FeedStatus` | estadística de retrasos y el informe de `/api/status` |
| `CronHeartbeat` | el latido del cron (sección 8) |

Fichas de viaje: `TripSheet` (común), `BusSheet`, `TrainSheet`, `ExtraSheet` (viajes fuera del horario) y
`PlannerExtras`.

Horarios: `Calendar`, `ScheduleRange`, `StopDaySchedule`, `GtfsScheduleText` (horario por periodos sacado del GTFS)
y `ScheduleTextClient` (el texto del operador, Bizkaibus).

Incidencias y servicio reducido: `SiriAlertsClient`, `MetroAlertsClient`, `RenfeAlertsClient`, `CancelledTrains` y
`ReducedService` (sección 10).

Notificaciones: `Push`, `WebPush`, `ArrivalAlerts`, `IncidentAlerts`, `UpdateAlerts`, `NoticeAlerts`, `Broadcast`,
`Notice` y `Changelog` (sección 10).

### Vistas (`bideplus/api/Views/`)

| Vista | Página |
|---|---|
| `menu.php` | el inicio `/` (con el planificador, `route-planner.php`) |
| `app-page.php` + `app.php` | la app de una red, parada o línea (`page-content.php`) |
| `estado.php` | `/estado`; `js/estado.js` pide `/api/status` y `/api/alerts` de cada red cada 60 s |
| `network-map.php` | `/mapa` |
| `page-head.php` | la cabecera de `/estado` y `/mapa`: título, imagen para compartir, iconos y datos para buscadores |
| `screen.php` | `/pantalla/{id}?red=`: pantalla grande de una parada, `noindex` |
| `legal.php` | aviso legal |
| `bide-components.php` | piezas comunes: Ajustes, versión, sugerencias, datos estructurados |
| `wordmark.php` | el logotipo de texto |

## 6. La ficha de una red (`bideplus/api/Networks/*.php`) y `bideplus/api/Config`

Cada red es un archivo PHP que devuelve un array. `Core\Networks` los lee todos con `glob`, los ordena por `order`
y no hay ninguna lista de redes en el código (`tests/code-quality.php` avisa si se nombra una red fuera de su
ficha). Lo generado a partir de las fichas (`js/networks.js`, `css/style-networks.css`, sitemaps, `llms.txt`,
`plusa-shortcuts.json`, iconos de atajos, tablas de los README) no se edita a mano. Una red nueva se crea con
`bideplus/scripts/new-network.php` (ver `CONTRIBUTING.md`).

Ejemplo real: `bideplus/api/Networks/metro.php`.

| Clave | Valor en `metro.php` | Para qué |
|---|---|---|
| `slug` | `'metro'` | id en `?red=` y en las URL |
| `order` | `2` | orden en el menú (único) |
| `db` | `'metrobilbao'` | base `data/metrobilbao.sqlite` |
| `kind` | `'metro'` | tipo: `bus`, `metro`, `train`, `tram` |
| `brand.icons` | `'icons-metro'` | carpeta de iconos |
| `brand.theme_color`, `tile_color`, `swatch_color` | `'#C8102E'` | color del navegador, ficha del menú y cuadradito |
| `brand.logomark` | un SVG | logotipo pequeño |
| `brand.palette` | `bg`, `border`, `primary`, `primary-light`, `primary-dark`, `primary-tint`, `text`, `text-secondary`, `backdrop` | colores de la app (`build-networks-css.php` los pasa a `css/style-networks.css`) |
| `texts.<es\|eu\|en\|fr>` | `liveSource`, `name` (`'Metro+'`), `tile`, `switcher`, `subtitle`, `liveEmpty`, `disclaimer`, `dataPublished`, `dataMethod`, `dataLimits` | textos de la red en los 4 idiomas (claves `net.<red>.<clave>`) |
| `seo` | `region` `'Bizkaia'`, `country` `'ES'`, `operator` `'Metro Bilbao'`, `title`, `description` | títulos, descripciones y dirección en los datos estructurados; `default_lang` opcional (francés en las redes de Iparralde) |
| `attribution` | `'Datos: Metro Bilbao / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0): …'` | atribución de datos |
| `features` | `platforms` true, `headsign_from_last_stop` true, `stop_hints` false, `line_map` true, `schedule_text` false, `trip_detail` `'vehicle'`, `alerts` `'network'`, `alerts_detail` false | qué enseña la app; otras redes usan también `title_case_names` y `line_buttons` |
| `live` | `['trip-updates', 'vehicle-positions']` | tipos de directo |
| `live_repeats_schedule` | (solo Euskotren) `true` | su directo repite el horario: se lee, pero la red no se anuncia como de tiempo real (`Networks::hasOwnLive`), y sale con el horario mientras no se aparten más de la mitad de los viajes en marcha (`FeedTrust::copiesSchedule`) |
| `reduced_service.live` | `sample_stops` 6, `rows_per_stop` 40, `window_seconds` 1200, `min_expected` 8, `missing_share` 0.6, `confirm_seconds` 900 | umbrales del servicio reducido por el directo |
| `metro_alerts` | `url` (`cms.metrobilbao.eus`), `cache_ttl_seconds` 60, `http_timeout_seconds` 8 | avisos del operador |
| `siri` | `vehicle_monitoring_url`, `alerts_url` (`opendata.euskadi.eus`), `cache_ttl_seconds` 25, `http_timeout_seconds` 8 | SIRI de vehículos e incidencias |
| `gtfs_rt` | `trip_updates_url`, `vehicle_positions_url` (`ctb-gtfs-rt.s3.eu-south-2.amazonaws.com`), `cache_ttl_seconds` 15, `http_timeout_seconds` 6, `max_age_seconds` 300, `matching` `'trip'`, `siri_fallback` true, `max_feed_gap_seconds` 3600 | feed GTFS-Realtime y cómo se casa |
| `gtfs_rt.platform_matching` | `min_trip_share` 0.8, `max_delay_seconds` 600, `max_early_seconds` 180, `covered_seconds` 1800, `truncated_after_seconds` 2400, `omits_terminal` true, `min_travel_share` 0.5, `usual_pattern_share` 4 | emparejamiento por andén (`PlatformMatcher`) |
| `direction_reference_stop_id` | `7` | parada que fija el sentido |
| `map` | `label`, `splits` (L1 y L2 dentro de la línea `MB`), `colors` | mapa de la red |
| `accessibility` | `fleet` `'all'`, `stops` `'all'`, `gtfs` `'trust'`, `unknown_stops_with_accessible_fleet` `'no'`, `source`, `checked` `'2026-11-15'`, `note` | silla de ruedas para el planificador |
| `fares` | `kind` `'zones'` (`flat`, `zones`, `od` o `none`), `gtfs` true, `prices` `['2.00', '2.20', '2.25']`, `table` (zonas o `label` `night`/`airport`), `cards` `['Barik']`, `source`, `checked` `'2026-12-17'`, `note`; en otras, `price` y `lines` (por código de línea; `null`, sin precio), `transfer_minutes` y `through_ticket` (Metro y Euskotren: un transbordo dentro de la red va con el mismo billete) | billete sencillo sin tarjeta, comprobado en la web oficial: «Tarifas» en Info y coste del planificador (`Services\Fares`, `js/route/fares.js`). Con `gtfs`, el precio de cada tramo sale de las reglas del GTFS (`fare_rules`) si es uno de `prices` |
| `gtfs` | `holidays` (calendario, territorio, municipio, redes de respaldo), `source`, `fallback_source`, `agency_id`, `stops`, `skip_geocode`, `merge_calendars`, `required` true | construcción de la base (ver [DATOS.md](DATOS.md)) |

Claves que salen en otras fichas: `engine` (motor privado: `bizkaibus`, `lurraldebus`, `bilbobus`),
`schedule_text` (texto del operador), `renfe_alerts`, `checks` (`bounds`, `max_trip_hours`), `capture`
(`gtfs-rt`, solo para el flujo «Ritmo de los buses»), `live_often_empty`, `live_delays_are_operators`,
`brand.card_logomark`, `brand.splash_city`. `gtfs.required` es `true` solo en `bus`, `metro` y `euskotren`. Los
iconos de `bus` están en `icons-pro`; los de las demás, en `icons-<slug>`. La guía completa de claves está en el
manual del motor («nueva red»), según `CONTRIBUTING.md`; no consta en este repositorio.

### `bideplus/api/Config/`

| Archivo | Qué guarda |
|---|---|
| `site.php` | datos del sitio: `url` (`https://www.bideplus.eus`), `name`, `alternate_names`, `brand_color`, `locale`, `default_network` (`bus`), `new_days` (3), autor y enlaces, `notice_url` (el `notice.json` de una release pública), `source_url`, `donate_url`, y tres valores que no se copian aquí: `contact_email`, `gsc_verification` e `indexnow_key` |
| `holidays.php` | calendario laboral del Gobierno Vasco (opendata), caché de 7 días |
| `reduced-service.php` | palabras y meses para leer avisos de huelga, horizonte de 31 días, caché 60 s, se guarda 900 s, el día de servicio empieza a las 04:00 |
| `shell-hash.php` | vacío en el repositorio; el despliegue escribe la huella del shell (sección 12) |

## 7. Bases SQLite y cachés del servidor

### De dónde salen las bases

- Cada red tiene `bideplus/data/<db>.sqlite`. No están en git salvo `data/villavesas.sqlite`
  (`bideplus/.gitignore`).
- Las construye cada noche «Rebuild schedule data» (`.github/workflows/rebuild-schedule.yml`) con
  `bideplus/scripts/build-database.php`, las deja en la release `bases` del repositorio (con `bases.json`, tamaño y
  SHA-256) y van dentro del despliegue de Vercel y del paquete de casa. Detalle en [DATOS.md](DATOS.md).
- En local se bajan con `bideplus/scripts/fetch-databases.php` (sección 16).

### Cómo se abren (`bideplus/api/Core/Database.php`)

- `new PDO('sqlite:file:<ruta>?mode=ro&immutable=1')`; si falla, `sqlite:<ruta>`.
- `PRAGMA query_only=1; temp_store=MEMORY; cache_size=-16000; mmap_size=268435456`.
- Una conexión por red y por proceso.
- Con `immutable=1` SQLite da por hecho que el archivo no cambia: nunca se sustituye una base en su sitio con el
  servidor sirviendo. En casa cada versión va en su propia carpeta de `releases/`.

### Cachés en archivos (`bideplus/api/Core/Cache.php`)

- Archivos `bizkaibusplus_<clave>.json` en el directorio temporal del sistema (`sys_get_temp_dir()`), escritos a un
  temporal y renombrados (`Cache::writeJson`): quien lee a la vez nunca ve uno a medias.
- Al caducar, solo una petición pide la fuente (cerrojo `bizkaibusplus_<clave>.json.lock`): las demás se quedan con la
  copia anterior y, sin copia, esperan a la que la pide. Con 20 peticiones a la vez, el operador recibe una.
- Una fuente que falla se reintenta a los 60 s y mientras se sirve la última copia buena.
- Un feed de directo vacío se guarda 600 s.
- Si falla sin copia anterior, sube `Cache::$iEmptyFailures` y la respuesta se guarda en el CDN como mucho 10 s.
- En casa, `/tmp` es un tmpfs de 1 GB compartido por los procesos de PHP-FPM (`docker-compose.yml`); en Vercel cada
  instancia tiene el suyo.

Otros archivos del directorio temporal: `bizkaibusplus_store.fail` (pausa del almacén), `bizkaibusplus_heartbeat` y
`bizkaibusplus_heartbeat_read_<slug>.json` (latido), `bizkaibusplus_incident_run`, `bizkaibusplus_update_done`,
`bizkaibusplus_notice_done` y `bizkaibusplus_reduced_<slug>.json`.

## 8. El directo: fuentes, cron de cada minuto y almacén

### Fuentes por red

El directo se pide al operador en cada petición, con la caché de la sección 7. Solo se nombran los servidores; las
URL completas están en cada ficha de `bideplus/api/Networks/`.

| Red | Directo | Incidencias |
|---|---|---|
| `bus` | SIRI de vehículos en `ctb-siri.s3.eu-south-2.amazonaws.com`; horario del operador en `apps.bizkaia.eus` | `opendata.euskadi.eus` (respaldo en `ctb-siri`) |
| `metro` | GTFS-Realtime en `ctb-gtfs-rt.s3.eu-south-2.amazonaws.com`; respaldo SIRI en `opendata.euskadi.eus` | SIRI SX en `opendata.euskadi.eus` y avisos de `cms.metrobilbao.eus` |
| `euskotren`, `tranvia-bilbao`, `tranvia-vitoria` | un mismo GTFS-Realtime en `opendata.euskadi.eus` | SIRI en `opendata.euskadi.eus` |
| `renfe`, `renfe-ld` | GTFS-Realtime en `gtfsrt.renfe.com` | avisos de Renfe (`renfe_alerts`; `renfe-ld` con `operator_wide`) |
| `lurraldebus` | 8 SIRI de vehículos (uno por operador) en `opendata.euskadi.eus` | SIRI |
| `bilbobus` | SIRI de vehículos en `opendata.euskadi.eus` (respaldo en `ctb-siri`) | SIRI |
| `tuvisa`, `dbus`, `alavabus` | GTFS-Realtime en `opendata.euskadi.eus` | GTFS-Realtime |
| `txiktxak` | `www.data.gouv.fr` | — |
| `sncf` | `proxy.transport.data.gouv.fr` | — |
| `villavesas` | ninguno (URL a `null`) | — |
| `launion` | ninguno | — |

`live_often_empty` (el feed suele venir vacío): `alavabus`, `bilbobus` y `lurraldebus`.

Según el `README.md` de la raíz, el GTFS-Realtime de Euskotren y del tranvía de Bilbao copiaba el horario segundo
a segundo (14-11-2026). `Services\FeedTrust` detecta un feed que copia el horario o cuyas horas contradicen al GPS
(`copiesSchedule`, `contradictsVehicles` en `/api/status`), y entonces la app enseña el horario o se fía del GPS.

Las tres redes con motor (`bus`, `lurraldebus`, `bilbobus`) usan `Engine\<Motor>\Live` del repositorio privado si
la ficha tiene `engine`, su `live` incluye `vehicle-monitoring` y la clase existe (`Core\Live`). Las demás usan el
emparejador de su `gtfs_rt.matching`; sin directo, `ScheduleOnlyMatcher`.

Renfe (`renfe`) tiene también `engine`, pero es un motor de horas por viaje: va por `TripDelayMatcher` como las demás
GTFS-Realtime y, a los trenes que solo traen un retraso, `Core\Live::engineTimes` les da las horas de
`Engine\Renfe\Live::times`, desde el último paso real del tren por una estación (los apunta el cron, abajo). Sin
almacén, sin pasos o sin `segment-drifts.json`, siguen con el retraso de Renfe. Cómo se mide y por qué, en
`engine/renfe/README.md` del repositorio privado.

### `/api/live/record`: la llamada del cron

Un servicio de cron externo llama cada minuto a `https://www.bideplus.eus/api/live/record` con la clave de la
variable `BIDE_CRON_SECRET`. Qué servicio es no consta en el código ([VIGILANCIA.md](VIGILANCIA.md) dice cuál). El
servicio puede lanzar también flujos de GitHub con `repository_dispatch` ([FLUJOS.md](FLUJOS.md)).

`LiveRecordController::record`, en orden:

1. Sin `BIDE_CRON_SECRET` en el servidor, o con una clave que no coincide, contesta `404` (a propósito, para no dar
   pistas). La clave vale como `?key=<clave>` o como `Authorization: Bearer <clave>` y se compara con `hash_equals`.
2. Sin almacén configurado, `503` con `store not configured`.
3. `Live::recordAll()`: graba los pasos de todas las redes con motor (en Renfe, las estaciones en las que ve parado
   cada tren: `bide:renfe:pasos:<día>`, un hash que caduca a las 36 h).
4. `CronHeartbeat::beat()`: el latido.
5. `ArrivalAlerts`, `IncidentAlerts`, `UpdateAlerts` y `NoticeAlerts`, cada una protegida (`safely`): si una falla,
   las demás siguen.
6. Si alguna red de `recorded` es `null`, `502` con `store write failed`. Si no, `200` con
   `{recorded: {<red>: n}, arrivalAlerts…}`.

Mejor la cabecera `Authorization: Bearer` que `?key=`: en casa el log de nginx guarda la línea de petición con la
consulta (`$request` en `log_format`), así que `?key=` deja la clave en el log. Cuál usa el cron no consta en el
repositorio.

`/api/live/history?line=…&date=AAAA-MM-DD&key=…` devuelve los pasos grabados de una línea y un día. Valida `line`
(`[A-Za-z0-9]+`) y la fecha; sin motor o sin almacén, `503`.

### El almacén (`bideplus/api/Core/Store.php`)

- Redis por la API REST de Upstash (`/pipeline`).
- Variables: `UPSTASH_REDIS_REST_URL` y `UPSTASH_REDIS_REST_TOKEN`, o `KV_REST_API_URL` y `KV_REST_API_TOKEN`. En
  casa, `docker-compose.yml` las rellena desde `STORE_URL` y `STORE_TOKEN` del `.env`.
- `Store::env()` lee `getenv`, luego `$_SERVER` y luego `$_ENV`.
- Tiempo máximo 800 ms. Tras un fallo deja de intentarlo 60 s (archivo `bizkaibusplus_store.fail`).

Claves y caducidades:

| Clave | Contenido | Caduca |
|---|---|---|
| `cron:heartbeat` | hora del último latido | 7 días |
| `live:full:<red>` | última vez que el feed vino lleno | 7 días |
| `bide:<red>:pass:<AAAA-MM-DD>` | pasos grabados del día (motor) | 36 h; 3 días para el historial |
| `bide:vapid` | claves VAPID, solo si faltan las variables (se escribe con `NX`) | no caduca |
| `bide:push:rate:<arrival\|save>:<sha256 de 32>` | contador por cliente | 3600 s |
| `bide:arrival:pending` | conjunto de avisos de llegada pendientes | — |
| `bide:arrival:<id>` | aviso de llegada | el mayor de 3 h y los minutos que faltan + 1 h; los que se repiten, 60 días |
| `bide:arrival:sent:<id>` | ya enviado | 12 h |
| `bide:arrival:by:<idSuscripción>` | avisos de una suscripción | 60 días |
| `bide:incident:subs` | suscritos a incidencias | — |
| `bide:incident:sub:<id>` | suscripción y favoritos | 90 días |
| `bide:incident:state:<id>` | incidencias ya vistas | 90 días |
| `bide:incident:run` | marca de vuelta (`NX`) | 270 s |
| `bide:update:subs` | suscritos a novedades | — |
| `bide:update:sub:<id>` | suscripción | 90 días |
| `bide:update:sent:<versión>` | ya enviados de esa versión | 30 días |
| `bide:update:done` | última versión enviada | no caduca |
| `bide:update:run` | cerrojo | 60 s |
| `bide:notice:sent:<id>` | ya enviados de ese aviso | 30 días |
| `bide:notice:done` | último aviso enviado | no caduca |
| `bide:notice:run` | cerrojo | 60 s |

### El latido del cron (`bideplus/api/Services/CronHeartbeat.php`)

- Constantes: `EVERY_SECONDS` 600, `KEEP_SECONDS` 7 días, `READ_CACHE_SECONDS` 60.
- `beat()` escribe `cron:heartbeat` solo si el archivo `bizkaibusplus_heartbeat` del directorio temporal no existe o
  tiene más de 600 s. Es decir: **como mucho cada 600 s por servidor**. El archivo es de cada servidor (casa, cada
  instancia de Vercel), así que tras cambiar de servidor el latido se escribe en la primera llamada del cron.
- `ages()` da `cronSeconds` (segundos desde el último latido), `cronEverySeconds` (600) y `lastFullSeconds`. Sin
  almacén devuelve `[]` y esos campos no salen en `/api/status`.
- Un `cronSeconds` entre 0 y 600 es normal. «Vigilar el directo» da error si pasa de `cronEverySeconds` + 600.

## 9. `/api/status` campo a campo

`GET /api/status?red=<slug>` informa de una red (sin `red`, `bus`). Lo escribe `Services\FeedStatus::report()` y lo
lee «Vigilar el directo» (`.github/scripts/live-health.py`, ver [VIGILANCIA.md](VIGILANCIA.md)), `/estado` y los
monitores. Una red sin directo contesta `404` con `{error: 'This network has no vehicle feed', publishedUntil}`.

### Redes con motor (`vehicle-monitoring`: `bus`, `lurraldebus`, `bilbobus`)

| Campo | Qué es | Valor sano |
|---|---|---|
| `network` | slug de la red | el pedido |
| `source` | servidor del feed | — |
| `ok` | hay vehículos (`vehicles` > 0) | `true` en horas de servicio |
| `vehicles` | vehículos en el feed | > 0 con servicio |
| `withGps` | con posición | > 0 con servicio |
| `withTime` | con hora | > 0 con servicio |
| `fresh` | con dato reciente | > 0 si hay vehículos (0 da aviso) |
| `withDelay` | con retraso calculado | — |
| `error` | `'La fuente no respondió'` si falló | ausente o vacío |
| `scheduled` | viajes en marcha según el horario (o `null`) | — |
| `oftenEmpty` | la ficha dice `live_often_empty` | — |
| `operatorDelays` | la ficha dice `live_delays_are_operators` | — |
| `reducedService` | servicio reducido hoy | — |
| `publishedUntil` | último día con horario publicado en la base | fecha futura |
| `cronSeconds` | segundos desde el último latido del cron | 0–600; error por encima de `cronEverySeconds` + 600 |
| `cronEverySeconds` | cada cuánto se escribe el latido | 600 |
| `lastFullSeconds` | segundos desde la última vez que el feed vino lleno | menos de 24 h en las redes `oftenEmpty` |
| `ms` | lo que tardó el informe | — |

### Redes GTFS-Realtime

| Campo | Qué es | Valor sano |
|---|---|---|
| `network`, `source` | red y servidor del feed | — |
| `feed` | `trip-updates` o `vehicle-positions` | — |
| `ok` | el feed trae datos | `true` con servicio |
| `feedTrips` | viajes en el feed | > 0 con servicio |
| `vehicles` | vehículos | — |
| `matching` | cómo se casa: `stops`, `trip`, `positions` o `platform` | `stops` con `feedTrips` es error |
| `matched` | viajes del feed encontrados en el horario | > 0 si se casa por viaje |
| `clockShifted` | viajes cuyo reloj del feed se corrigió (`FeedClock`, la hora local de Álavabus) | — |
| `copiesSchedule`, `contradictsVehicles` | el feed copia el horario, o sus horas contradicen al GPS (`FeedTrust`) | `false` |
| `live`, `cancelled` | viajes con directo y cancelados | — |
| `compared`, `offOperator` | llegadas comparadas con la hora del operador y las que se apartan 2 min o más; no cuentan las horas del motor de Renfe | `offOperator` ≤ 15 % de `compared` (si `compared` ≥ 10) |
| `delayMinutes` | `{median, p95, min, max}` | mediana ≤ 30, p95 ≤ 60 (si `live` ≥ 5) |
| `trainSource`, `trains` | solo con `PlatformMatcher`: `trip-updates` o `siri-arrivals`, y trenes | `siri-arrivals` da aviso |
| `error`, `scheduled`, `oftenEmpty`, `operatorDelays`, `reducedService`, `publishedUntil`, `cronSeconds`, `cronEverySeconds`, `ms` | como en las redes con motor | — |

`matched` y los campos que siguen hasta `delayMinutes` los añade `TripDelayMatcher`. Las redes GTFS-Realtime no
llevan `lastFullSeconds`.

Umbrales de `.github/scripts/live-health.py`: `MIN_LIVE` 5, `MIN_SCHEDULED` 3 (un feed vacío solo es error si hay
al menos 3 viajes en marcha), `MAX_MEDIAN_MINUTES` 30, `MAX_P95_MINUTES` 60, `MIN_COMPARED` 10,
`MAX_OFF_OPERATOR_SHARE` 0,15, `MAX_EMPTY_HOURS` 24 y `MAX_CRON_SILENCE_SECONDS` 600.

```bash
curl -s 'https://www.bideplus.eus/api/status?red=metro'
```

## 10. Notificaciones push y avisos

### Push sin librerías

- `Services\WebPush`: cifra el mensaje para el navegador (RFC 8291, `aes128gcm`) y lo firma con VAPID (RFC 8292) con
  `openssl`. Solo manda a direcciones `https` de los servicios de push conocidos: `fcm.googleapis.com`,
  `push.services.mozilla.com`, `notify.windows.com`, `push.apple.com` y sus subdominios.
- `Services\Push`: claves VAPID de las variables `VAPID_PUBLIC_KEY` y `VAPID_PRIVATE_KEY`. Si faltan, las crea la
  primera vez y las guarda en el almacén (`bide:vapid`).
- `PushController`: `/push/key` da `{publicKey, minutes: [2, 5, 10]}` o `{publicKey: null}` sin claves. Límite por
  huella de IP: 120 avisos de llegada por hora y 300 guardados por hora. La IP sale de `X-Real-IP`, luego de
  `X-Forwarded-For` y luego de `REMOTE_ADDR` (en casa, nginx rellena las dos primeras con la IP que pasa
  Cloudflare). Los ids aceptan `[A-Za-z0-9:._~-]` y hasta 160 caracteres.

### Los cuatro avisos (los revisa la llamada del cron, sección 8)

| Servicio | Qué manda | Cliente |
|---|---|---|
| `ArrivalAlerts` | «Avísame cuando llegue» un viaje a una parada, una vez o todos los días que haya ese viaje | `js/app/arrival-alerts.js`, `js/arrival-alerts-store.js` |
| `IncidentAlerts` | incidencias nuevas en los favoritos; trabaja como mucho cada 270 s; lo que ya había al activarlo no avisa | `js/incident-alerts.js` |
| `UpdateAlerts` | una notificación por versión nueva, que abre Ajustes | `js/app-update.js` |
| `NoticeAlerts` | el aviso general, si quien lo publicó marcó «notificar»; una vez por aviso | `js/notice.js` |

`Broadcast` reparte las dos últimas a todos los suscritos a novedades o incidencias, de diez en diez, con tiempo
máximo por vuelta y reintentos. `js/push.js` hace la suscripción en el navegador y `sw.js` muestra la notificación.

### Aviso general y novedades

- `Services\Notice` lee el `notice.json` de una release pública (`notice_url` en `site.php`), con un minuto de caché.
  Lo publica el flujo «Aviso a los usuarios» (`.github/workflows/aviso.yml`, ver [FLUJOS.md](FLUJOS.md)). Pasada su
  hora de fin ya no sale. El servidor acepta textos en `es` (obligatorio), `eu`, `en` y `fr`; si falta el del idioma
  de la app, `js/notice.js` y la notificación enseñan el castellano.
- El inicio y la app de cada red ya traen el cartel puesto (`bideNotice()` en `Views/bide-components.php`), para que no
  empuje la página al llegar: dos copias, la del móvil y la de ordenador, y el CSS enseña una. `js/bide-mode.js` las
  oculta antes de pintar si el aviso se cerró en ese móvil o ha caducado, y `js/notice.js` se queda con la que se ve y
  pregunta a `/api/notice` por si ha cambiado. Las páginas se guardan una hora en la CDN: justo después de publicar o
  quitar un aviso, las que ya estaban guardadas lo ponen o lo quitan al cargar.
- `Services\Changelog`: las novedades, de la más nueva a la más vieja (`[fecha ISO, fecha, número, título, texto]`).
  La primera entrada es la versión (hoy la 66, del 24/11/2026). La sirve `/api/app/version`.

### Servicio reducido (`Services\ReducedService`)

- Dos fuentes: los avisos (palabras de huelga y servicios mínimos de `Config/reduced-service.php`) y el directo
  (umbrales `reduced_service.live` de la ficha).
- Salida: `{today, days, sources: [alerts|live], alert, cause: strike|reduced|live|null, lines, lineCodes}`.
- Caché `bizkaibusplus_reduced_<slug>.json` de 60 s; guarda el último resultado bueno 900 s.
- Lo usan `/api/reduced`, `/api/alerts` (`reducedService`), `/api/status` y `js/app/reduced.js`.

Las variables de entorno de esta sección, solo por nombre: `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` y
`BIDE_CRON_SECRET`. Dónde están sus valores: [CUENTAS.md](CUENTAS.md).

## 11. El planificador y el motor privado

El motor está en el repositorio privado `bideplus-engine`. Aquí solo los puntos donde la app lo toca.

### Dónde se pone el motor

- Va en `bideplus/engine/`, que está en `.gitignore`. Carpetas que usa la app: `bizkaibus`, `lurraldebus`,
  `bilbobus` (cálculo de llegadas, `Engine\<Motor>\Live`) y `planner` (el planificador).
- `bideplus/.vercelignore` deja fuera de Vercel `engine/*/tools/` y `engine/*/data/*.jsonl*`. El paquete de casa
  (`.github/scripts/paquete-casa.sh`) quita además `engine/planner` y `engine/docs`.
- Los flujos lo bajan con el secreto `ENGINE_REPO_TOKEN`:
  - `tests.yml`: la rama del motor con el mismo nombre si existe; si no, `main`;
  - `rebuild-schedule.yml` (producción) y la captura: `main`;
  - `deploy-prueba.yml` (copia de prueba): `planificador`.
- Orden al publicar un cambio que toca los dos: primero el motor a `main`, luego la app a `master`.

### Lo que el motor da a la app

- Clases PHP `Engine\<Motor>\Live` y el registro de pasos en el almacén (`bide:<red>:pass:<día>`), que usan
  `Core\Live`, `/api/live/record` y `/api/live/history`.
- Los módulos del planificador. `bideplus/scripts/build-planner.php` copia del motor `planner/pantallas`,
  `planner/js`, `planner/dist` y unas tipografías (`ENGINE_FILES`), y exige `planificador/pantallas/engine.js`,
  `place-field.js`, `link.js`, `share.js`, `worker.js`, `planificador/js/bideplan.js` y
  `planificador/dist/bideplan.wasm`. Ejecuta las herramientas del motor `engine/planner/tools/build-packs.php` y
  `build-shapes.php` (los paquetes de datos y los recorridos), y las de andar con `--walk --osm --near`. Los datos
  quedan en `planificador/build/data` con `manifest.json`. Lleva `--except=villavesas`. Añade `fares.json`
  (`scripts/build-fares.php`, de la app): las reglas de tarifa y las zonas de las redes con `fares.gtfs`, sacadas de
  sus bases (tablas `fare_zones` y `fare_rules`, que escribe `build-database.php`) y solo con precios comprobados.
- `bideplus/planificador/` no va en git: el flujo de producción lo deja en la release `planificador`, y
  `.github/scripts/publicar-planificador.py` publica solo los módulos que importa la app.
- `bideplus/tests/planner-check.php` prueba consultas (`tests/planner-queries.json`) con
  `engine/planner/tools/planner.mjs`.
- Estimaciones del motor en los horarios sin conexión, si está presente (`scripts/build-offline-data.php`).

### Lo que la app usa del planificador

- `js/route/*.js` (la tarjeta «¿A dónde vas?» del inicio) importa de `/planificador/pantallas/` los módulos
  `engine`, `query`, `place-field`, `prefs`, `texts`, `lang`, `link`, `share`, `location`, `journey`, `map-guard`,
  `map-base` y `dom`.
- El cálculo corre en el navegador: WebAssembly (`bideplan.wasm`) en un worker. Por eso la CSP lleva
  `'wasm-unsafe-eval'` y `worker-src 'self'`.
- El directo de las opciones lo pide `js/route/live.js` a `GET /api/planner/live?legs=…`:
  - `legs`: tramos `red|parada|línea|hora|viaje` separados por comas, hasta 40, cada parte codificada para URL;
  - devuelve `{day (días desde 1970), generated, updates: [{network, trip, day, delay, cancelled}], extras}`;
  - adelanto como mucho de 120 s; hasta 64 viajes extra (`PlannerExtras::MAX_EXTRAS`).
- `dev-router.php` sirve `/planificador/(pantallas|js|dist)` desde `engine/planner` si el planificador no está
  construido.
- Herramientas del motor que citan los documentos del repositorio: `engine/bizkaibus/tools/realtime-backtest.php`,
  `new-engine.php` y `capture.php`.

## 12. El cliente: JS, CSS, service worker y sin conexión

### JavaScript (`bideplus/js/`, módulos sin compilar)

| Archivo o carpeta | Qué hace |
|---|---|
| `boot.js` | en `<head>`, antes de pintar: tema, red y recursos; elige el manifiesto |
| `api.js` | todas las peticiones a `/api/...`: red, errores, aviso |
| `i18n.js`, `lang-offer.js`, `menu-lang.js` | idiomas (sección 13) |
| `theme.js` | tema «mi amor» en su dominio o con `?tema=miamor` |
| `app/` | la app de una red: `main.js` (arranque), `core.js`, `search.js`, `stop.js`, `timetable.js`, `vehicle-modal.js`, `favorites.js`, `alerts.js`, `stop-alerts.js`, `reduced.js`, `schedule-modal.js`, `schedule-periods.js`, `line-map.js`, `navigation.js`, `side-menu.js`, `share.js`, `ui.js`, `arrival-alerts.js` |
| `route/` | el planificador del inicio: `main.js`, `card.js`, `options.js`, `trip.js`, `trip-map.js`, `basemap.js` (el fondo de los mapas: también el de `/mapa` y el de cada línea), `filters.js`, `live.js`, `share.js`, `common.js`, `fares.js` (el billete sencillo de cada tramo y el total) |
| `menu.js`, `menu-view.js`, `menu-favorites.js` | el inicio |
| `bide.js`, `bide-mode.js`, `bide-info.js`, `deferred.js`, `settings.js` | vistas comunes, Info, Ajustes; Info y el aviso legal, que las páginas de línea, parada y red llevan vacíos y piden al abrirlos |
| `estado.js`, `network-map.js`, `screen.js` | `/estado`, `/mapa`, `/pantalla` |
| `push.js`, `incident-alerts.js`, `app-update.js`, `notice.js`, `notification-open.js`, `alerts-store.js`, `arrival-alerts-store.js` | notificaciones y avisos |
| `offline.js` | horarios sin conexión |
| `sw-register.js` | registra `/sw.js` y recarga al cambiar de versión |
| `networks.js` | generado por `scripts/build-networks-js.php`; no se edita |
| `splash.js`, `header-brand.js`, `new-badge.js`, `linkify.js`, `location-pref.js`, `planner-link.js` | pantalla de carga, cabecera, «Nuevo», enlaces, «No usar mi ubicación», enlaces al planificador |

`bideplus/lib/` guarda copias de terceros: Leaflet 1.9.4, `protomaps-leaflet` 5.1.0 y `plusa-footer/plusa-footer.js`
(el pie común de Plusa; su fuente es la web de Plusa).

### CSS (`bideplus/css/`)

`style-app.css` (apps), `style-bide.css` (común), `style-menu.css` (inicio), `style-estado.css`, `style-map.css`,
`style-screen.css`, `style-splash.css`, `style-miamor.css` (tema) y `style-networks.css` (generado por
`scripts/build-networks-css.php` con las paletas de las fichas).

### Service worker (`bideplus/sw.js`)

- `CACHE_VERSION` (hoy `'v61'`) se sube a mano. `SHELL_HASH` está vacío en el repositorio y lo escribe
  `bideplus/scripts/stamp-sw.php` al desplegar.
- Cachés: `bizkaibus-shell-v61[-huella]`, `bizkaibus-api-v61`, `bide-offline` y `bide-planner-data`.
- Nunca se guardan las respuestas en directo: salidas, `live`, vehículos, incidencias, cercanas, aviso y versión.
- Servicio reducido y horarios (`reduced`, `timetable`): primero la red; sin red, la copia guardada con
  `X-Bide-Offline: 1`.
- Los datos del planificador van en su propia caché. `/offline-data/` y los `.pmtiles` no pasan por el service worker.
- Navegación: primero la red, con 1,5 s de espera. Archivos del shell: primero la caché si hay huella. El resto:
  la caché y se actualiza detrás.
- Mensaje `refresh-cache` («Vaciar caché y actualizar», en Ajustes). También atiende `push`, `periodicsync` y
  `notificationclick`. Compara `X-Bide-Shell` para saber si una respuesta es de otra versión.

`stamp-sw.php` calcula la huella (sha1 recortado a 12 caracteres) de `css`, `js`, `lib`, `fonts`,
`planificador/{pantallas,js,dist}`, `icons*`, los `*.css`, `*.html` y `manifest*.json` de la raíz, y la escribe en
`sw.js` y en `api/Config/shell-hash.php`. Así una versión nueva cambia la caché del shell sin tocar `CACHE_VERSION`.

### Sin conexión

- `js/offline.js` guarda en Cache Storage (`bide-offline`) el horario oficial de las redes que elige la persona. Usa
  las claves de `localStorage` `bide-offline-networks`, `bide-offline-marks`, `bide-offline-checked` y
  `bide-offline-chosen`, y comprueba si hay datos nuevos cada 6 h.
- Los datos son `offline-data/<red>.json` e `index.json`, que genera `scripts/build-offline-data.php` en el
  despliegue (no van en git).

## 13. PWA, iconos, idiomas, tipografías y mapas

### Manifiestos

| Archivo | `id` | `start_url` | Uso |
|---|---|---|---|
| `bideplus/manifest-bide.json` | `/?homescreen=bide` | `/` | Bide+, con un atajo por red; lo enlaza `menu.php` |
| `bideplus/manifest-miamor.json` | `/?homescreen=miamor` | `/?tema=miamor` | el tema «mi amor» |

`js/boot.js` elige el manifiesto. `manifest-bide.json` no lo genera ningún script: sus atajos se mantienen a mano.

### Iconos

- `icons-<red>/` por red (`icons-pro/` para `bus`): `icon-192`, `icon-512`, `apple-touch`, `og-image`, `splash.svg`,
  `icon.svg`, `glyph.svg`.
- `icons-bide-rojo/`: iconos de Bide+, `badge-96` (notificaciones), `og-image` y `atajos/` (los atajos para Plusa).
- `icons/`: el tema «mi amor».
- Los dibujan `scripts/render-icons.mjs` y `scripts/render-images.mjs`.
- `icons-navarra/`: dibujo propio con los colores de NBUS (la marca del interurbano de Navarra), su franja roja
  inclinada y la N en negro. No lleva el escudo de Navarra, que es un símbolo oficial.

### Idiomas

- Servidor (`Core\Lang`): `es`, `eu`, `en`, `fr`; locales `es_ES`, `eu_ES`, `en_GB`, `fr_FR`. El castellano va sin
  parámetro; los demás con `?lang=eu|en|fr` en la misma ruta. Los diccionarios salen de `js/i18n.js` y de los
  textos de cada ficha (`net.<red>.<clave>`). `alternates()` escribe los `hreflang`; `x-default` es
  `seo.default_lang` de la ficha (francés en las redes de Iparralde) o el castellano.
- Cliente (`js/i18n.js`): un `?lang=` en la URL manda y se guarda en `localStorage` (`bide_lang`); si no, lo guardado;
  si no, el idioma del servidor (`data-server-lang`). El idioma del navegador solo se ofrece con un aviso
  (`js/lang-offer.js`), nunca se aplica solo. Cambiar de idioma reescribe `?lang` (sin él para el castellano).

### Tipografías

Bricolage Grotesque y Hanken Grotesk, servidas desde `bideplus/fonts/` (woff2 latin y latin-ext, `fonts.css`). No
se carga nada de fuera.

### Mapas

- Leaflet 1.9.4 (`lib/leaflet-1.9.4/`) con teselas de OpenStreetMap (`https://tile.openstreetmap.org`) en
  `js/network-map.js` (`/mapa`) y `js/app/line-map.js` (mapa de una línea).
- El mapa del viaje del planificador usa un mapa base propio: `/map-data/euskal-herria.pmtiles` (vectorial, hecho por
  `.github/scripts/mapa-base.sh`) con `lib/protomaps-leaflet` (`js/route/basemap.js`). El mapa de la red y el de
  cada línea lo usan si dejan de llegar las teselas de OpenStreetMap (`addAreaBasemap()`); la librería y el mapa base
  solo se bajan entonces.
- `map-data/` (JSON de cada red para `/mapa`) lo genera `scripts/build-network-map.php`; no va en git.

## 14. Cabeceras, CSP y estadísticas en Vercel y en casa

### Cabeceras de seguridad (`bideplus/vercel.json`, para todo)

```text
Content-Security-Policy: default-src 'self'; script-src 'self' 'wasm-unsafe-eval' https://static.cloudflareinsights.com;
  style-src 'self'; img-src 'self' data: https://*.tile.openstreetmap.org; font-src 'self';
  connect-src 'self' https://cloudflareinsights.com https://plusa.es; manifest-src 'self'; worker-src 'self'; object-src 'none';
  base-uri 'self'; form-action 'self'; frame-ancestors 'none'; upgrade-insecure-requests
```

Además: `Strict-Transport-Security: max-age=63072000; includeSubDomains; preload`, `X-Content-Type-Options: nosniff`,
`X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy` (`geolocation=(self)`),
`Cross-Origin-Opener-Policy: same-origin` y `X-Permitted-Cross-Domain-Policies: none`.

Cualquier script, estilo, imagen o conexión a otro dominio necesita cambiar la CSP en `vercel.json`. Casa la toma de
ahí en el siguiente paquete. Los dos dominios de Cloudflare son los de Cloudflare Web Analytics (abajo);
`tests/static-checks.py` comprueba que están y que el `nginx-server.conf` de casa lleva la misma CSP.

### Cómo las reproduce casa

- `bideplus/scripts/build-nginx-conf.php` traduce las cabeceras y rutas de `vercel.json` a `nginx-http.conf` y
  `nginx-server.conf`, que van en la carpeta `casa/` del paquete. Si encuentra algo que no sabe traducir, falla y no
  escribe nada.
- `infra/serverplusa/bideplus/nginx/nginx.conf` añade lo de casa: IP real de `CF-Connecting-IP`; el log con la
  petición y `cf-ray`; `/nginx-salud` para comprobar nginx; bloqueo de archivos ocultos y de
  `.php`, `.md`, `.py`, `.sh`, `.sqlite`…; `Access-Control-Allow-Origin: *` en archivos (no en PHP);
  `absolute_redirect off`; `error_page 404 /404.html`; y el paso de `s-maxage` a `Cloudflare-CDN-Cache-Control`
  (sección 3).
- `infra/serverplusa/bideplus/nginx/php.conf`: `HTTPS on`, y `HTTP_X_REAL_IP` y `HTTP_X_FORWARDED_FOR` con
  `$remote_addr` (la IP real que dio Cloudflare).
- `dev-router.php` reproduce las mismas cabeceras en local, sin HSTS ni `upgrade-insecure-requests`.

### Estadísticas

- **Cloudflare Web Analytics** (sin cookies, con la inyección automática que se activa en su panel): Cloudflare mete
  su script (`static.cloudflareinsights.com`) en las páginas HTML que pasan por su proxy, y el script manda la visita
  a `cloudflareinsights.com`. Cuenta mientras `www` está en casa (nube naranja); con `www` en Vercel (DNS only) no.
- La app carga `/_vercel/insights/script.js` (Vercel Web Analytics). Ese script solo existe cuando sirve Vercel.
- En casa, nginx contesta en esa ruta un JavaScript vacío (`200`, caché de un día) para que no salgan errores. Por
  eso, **mientras `www` está en casa, Vercel Web Analytics no cuenta**; solo cuenta las horas en que `www` pasa a
  Vercel.
- El script está solo en `bideplus/api/Views/app.php` (las apps de cada red). El inicio `/`, `/mapa`, `/estado` y
  `/pantalla` no lo cargan, así que nunca contaron.
- Otras formas de contar: [VIGILANCIA.md](VIGILANCIA.md).

## 15. SEO y ficheros para máquinas

| Fichero | Qué es | Lo genera |
|---|---|---|
| `sitemap-index.xml` (también en `/sitemap.xml`) | índice de sitemaps | `scripts/build-sitemap.php` |
| `sitemaps/bide.xml` y uno por red | URL en los 4 idiomas con `hreflang`; `lastmod` guardado en `scripts/sitemap-lastmod.json` | `scripts/build-sitemap.php` |
| `llms.txt` | resumen para modelos de lenguaje | `scripts/build-llms.php` |
| `robots.txt` | prohíbe `/api/` y `/pantalla/`, nombra robots de IA, línea `Sitemap` | a mano |
| `robots-miamor.txt` | `Disallow: /` (se sirve como `/robots.txt` en la copia de prueba) | a mano |
| `404.html`, `404-eu.html`, `404-en.html`, `404-fr.html` | páginas de error por idioma (`Core\NotFound`, `no-store`) | `scripts/build-404.php` |
| `plusa-shortcuts.json` | atajos de Bide+ para Plusa: versión 1, app `bide-plus`, primero las funciones (`/#favoritos`, `/#avisos`, `/#planificador`, `/mapa`, `/estado`) y luego una por red | `scripts/build-plusa-shortcuts.php` (también `icons-bide-rojo/atajos/`) |
| `<clave>.txt` en la raíz | archivo de la clave de IndexNow | a mano (la clave está en `site.php`) |
| `.well-known/security.txt` | contacto de seguridad | a mano |
| tablas de apps de los README | lista de redes | `scripts/build-readme.php` |

- IndexNow: `scripts/indexnow.php` avisa a los buscadores de las URL cambiadas después de cada despliegue.
- Datos estructurados (JSON-LD):
  - `menu.php`: `WebSite` y `Organization` (`bideSiteJsonLd`), `ItemList` de `SoftwareApplication`, `WebPage` y
    `FAQPage` (`bideFaqJsonLd`);
  - `app-page.php`: `SoftwareApplication`, `WebPage`, `BreadcrumbList` y la parada como `BusStop`, `SubwayStation` o
    `TrainStation` con `GeoCoordinates` y `PostalAddress`;
  - `estado.php` y `network-map.php`: `WebSite`, `Organization` y `WebPage` (`page-head.php`).
- `meta robots` en `app.php`: `noindex,nofollow` en el dominio de la copia de prueba; `noindex,follow` en las páginas
  marcadas `$bNoIndex`.
- Títulos y descripciones: `Core\Seo` (60 caracteres; 120–155) con `seo` de cada ficha.
- La copia de prueba (`.github/scripts/modo-prueba.py`) quita sitemaps y `llms.txt`, pone `noindex`, quita la
  verificación de Google y el script de estadísticas.

## 16. Ejecutarlo en local y pasar las pruebas

### Qué hace falta

- PHP 8.2 o superior con `sqlite3`, `pdo_sqlite`, `curl`, `mbstring` y `zip` (`CONTRIBUTING.md`). El código usa
  también `openssl` (push) y `simplexml` (SIRI).
- Para las pruebas: Node 22, Python 3.12 y un navegador Chrome o Edge.
- Versiones de PHP en cada sitio: la integración continua y casa usan 8.3; Vercel, 8.5.

### Arrancarlo (desde `bideplus/`)

Bajar las bases de producción (release `bases`, con tamaño y SHA-256):

```bash
php scripts/fetch-databases.php
```

Solo una red:

```bash
php scripts/fetch-databases.php --red=metro
```

Servir en `http://localhost:8011` con varios procesos, para que una petición lenta no bloquee a las demás:

```bash
PHP_CLI_SERVER_WORKERS=4 php -S localhost:8011 dev-router.php
```

`dev-router.php`:

- reproduce las cabeceras de `vercel.json` (sin HSTS ni `upgrade-insecure-requests`);
- bloquea `data/`, `scripts/`, `tests/` y `engine/`;
- atiende peticiones con `Range`, como Vercel (el mapa base PMTiles se lee a trozos);
- con la cookie `lento=<ms>` retrasa cada respuesta, para probar redes lentas;
- sirve el planificador desde `engine/planner` si no está construido.

Sin `UPSTASH_REDIS_REST_URL` y `UPSTASH_REDIS_REST_TOKEN` (o sus equivalentes `KV_REST_API_*`) no hay almacén: ni
registro del directo, ni historial, ni avisos push, y `/api/live/record` (con la clave correcta) da `503`. Sin
`BIDE_CRON_SECRET`, `/api/live/record` da `404`. Las pruebas imitan el almacén con
`tests/fixtures/fake-upstash.php`. El planificador necesita el motor en `bideplus/engine` y
`scripts/build-planner.php` (ver `README.md`).

### Pruebas (desde `bideplus/`)

Todo, con navegador (unos 10 minutos):

```bash
python tests/run-all.py
```

Sin navegador (unos segundos: estáticas, unitarias, datos, API y contrato):

```bash
python tests/run-all.py --rapido
```

La batería de limpieza (formato y pautas de `CONTRIBUTING.md`), antes de cada commit:

```bash
php tests/code-quality.php
```

- Variables de las pruebas: `BASE_URL` (por defecto `http://localhost:8011`), `CHROME_PATH`, `CDP_PORT`,
  `PHP_PATH`, `PROXY_PORT`; para la batería de interfaz, `APPS`, `ONLY_APPS`, `SIZES` y `VERBOSE`.
- `tests/fixtures/fake-upstash.php` imita el almacén para `store-test.php` y `push-test.php`.
- `tests/api-contract.py` fija la forma del JSON de cada ruta: si cambias una respuesta, cambia el contrato.
- La lista y el detalle de cada prueba: `bideplus/tests/README.md`.

### La copia de prueba

`.github/workflows/deploy-prueba.yml` despliega la rama `prueba` en `https://bideplusmiamor.vercel.app` como
despliegue de vista previa (`vercel deploy --prebuilt`), con la rama `planificador` del motor.
`.github/scripts/modo-prueba.py` la deja así: `noindex`, sin sitemaps ni `llms.txt`, sin estadísticas, el almacén
solo con lecturas (`GET`, `MGET`, `HGET`…) y `Store::env()` devuelve `null` para `VAPID_*` y `BIDE_CRON_SECRET`
(sin push ni cron). Secretos que usa, por nombre: `VERCEL_TOKEN`, `VERCEL_ORG_ID`, `VERCEL_PROJECT_ID_BIDEPLUS`.

## 17. Dónde mirar en el código

| Pregunta | Dónde |
|---|---|
| ¿Qué rutas tiene la API y con qué caché? | `bideplus/api/index.php`, `bideplus/api/Core/CacheSeconds.php` |
| ¿Por qué una URL da 404, 301 o 308? | `bideplus/api/shell.php`, `bideplus/api/Core/PagePath.php`, `bideplus/vercel.json` |
| ¿Qué redes hay y cómo se configura una? | `bideplus/api/Networks/*.php`, `bideplus/api/Core/Networks.php` |
| ¿Cómo se abre una base SQLite? | `bideplus/api/Core/Database.php` |
| ¿De dónde sale el directo de una red? | su ficha (`live`, `gtfs_rt`, `siri`, `engine`), `bideplus/api/Core/Live.php` |
| ¿Por qué un tren o bus sale sin directo o con un retraso raro? | `bideplus/api/Services/TripDelayMatcher.php`, `PlatformMatcher.php`, `TripUpdatesMatcher.php`, `FeedTrust.php` |
| ¿Qué hace la llamada del cron? | `bideplus/api/Controllers/LiveRecordController.php` |
| ¿Qué significa cada campo de `/api/status`? | `bideplus/api/Services/FeedStatus.php`, `CronHeartbeat.php` |
| ¿Cuándo se pone rojo «Vigilar el directo»? | `.github/scripts/live-health.py` |
| ¿Qué claves hay en Redis? | `bideplus/api/Core/Store.php` y los servicios de la sección 8 (`grep -rn "Store::" bideplus/api`) |
| ¿Cómo se manda una notificación? | `bideplus/api/Services/Push.php`, `WebPush.php`, `Broadcast.php` |
| ¿Cómo se publica el aviso general? | `.github/workflows/aviso.yml`, `bideplus/api/Services/Notice.php`, `js/notice.js` |
| ¿Cómo se detecta una huelga o servicio reducido? | `bideplus/api/Services/ReducedService.php`, `bideplus/api/Config/reduced-service.php` |
| ¿Dónde está el número de versión y las novedades? | `bideplus/api/Services/Changelog.php` |
| ¿Por qué el móvil enseña una versión vieja? | `bideplus/sw.js` (`CACHE_VERSION`, `SHELL_HASH`), `scripts/stamp-sw.php` |
| ¿Qué se guarda para usar sin conexión? | `js/offline.js`, `scripts/build-offline-data.php` |
| ¿Cómo se traduce un texto? | `js/i18n.js`, `bideplus/api/Core/Lang.php`, `texts` de cada ficha |
| ¿Qué cabeceras de seguridad y CSP se mandan? | `bideplus/vercel.json`; en casa, `scripts/build-nginx-conf.php` y `infra/serverplusa/bideplus/nginx/` |
| ¿Cómo encaja el planificador? | `scripts/build-planner.php`, `js/route/`, `bideplus/api/Controllers/PlannerController.php` |
| ¿Qué genera cada sitemap, `llms.txt` o 404? | `bideplus/scripts/build-*.php` (sección 15) |
| ¿Cómo se monta el paquete de casa? | `.github/scripts/paquete-casa.sh`, `.github/scripts/paquete-casa-github.sh` (la copia cifrada), `infra/serverplusa/bideplus/bin/deploy.sh` |
| ¿Cómo se cambia `www` entre casa y Vercel? | `infra/serverplusa/bideplus/bin/cambio.sh`, `vigia.sh` |
| ¿Qué cambia en la copia de prueba? | `.github/scripts/modo-prueba.py`, `.github/workflows/deploy-prueba.yml` |
| ¿Qué comprueba cada prueba? | `bideplus/tests/README.md` |
