# Cuentas, claves y servicios externos de Bide+

Este documento es el inventario de todo lo que Bide+ (`www.bideplus.eus`) necesita fuera del código: cuentas, claves,
variables de entorno, el dominio y su DNS, Cloudflare, costes, estadísticas, el aviso legal y qué hacer si se pierde
el acceso a algo. Bide+ se sirve desde el portátil de casa (serverplusa) por Cloudflare y un túnel, con Vercel de
reserva caliente. Solo hay **nombres**: los valores viven en los paneles de cada servicio y en el `.env` del servidor,
nunca en git (el repositorio `bizkaibus-renewed` es público).

Temas que van en otros documentos:

- Cómo está hecha la app (PHP, vistas, almacén, motor): [PIEZAS.md](PIEZAS.md).
- De dónde salen los datos y cómo se reconstruyen: [DATOS.md](DATOS.md).
- Flujos de GitHub Actions y despliegues: [FLUJOS.md](FLUJOS.md).
- El servidor de casa día a día: [CASA.md](CASA.md), y además `infra/serverplusa/README.md`,
  `infra/serverplusa/DOMINGO.md` y `infra/serverplusa/EMERGENCIAS.md`.

Cuando algo no se puede saber desde el repositorio, se dice «no consta en el repo».

## 1. Mapa de cuentas y servicios

Bide+ depende de estas cuentas y servicios. La columna «Si se pierde» dice qué deja de funcionar; «Configuración»,
dónde están sus ajustes. El detalle de cada una está en la sección 2 y qué hacer si pierdes el acceso, en la 15.

| Servicio | Para qué | Si se pierde | Configuración | Recuperación y notas |
|---|---|---|---|---|
| Cloudflare | Zona `bideplus.eus` (DNS, proxy, HTTPS, caché), túnel `serverplusa-bideplus`, bucket R2 `bideplus-casa`, token de API del servidor | Sin la zona, `bideplus.eus` no resuelve: cae todo, también Vercel (el DNS está aquí). Sin túnel, casa queda sin entrada; sin R2, no llegan versiones a casa | Panel de Cloudflare (sección 10); en el servidor, `TUNNEL_TOKEN`, `CF_*` y `rclone.conf` | Segundo factor y códigos de recuperación fuera del portátil. La misma cuenta tiene plusa.es, gasolineraplus.app y el R2 de GasolineraPlus |
| Vercel | Proyecto de producción de BidePlus (reserva caliente) y la copia de prueba `bideplusmiamor.vercel.app` | Sin reserva: si casa cae, no hay adónde ir. El despliegue de la noche falla y casa tampoco recibe versión | Proyecto BidePlus › Settings › Environment Variables; `bideplus/vercel.json` | Plan Pro compartido con GasolineraPlus y el portfolio. Las variables «Sensitive» no se pueden volver a leer: guarda copia |
| GitHub | Repos `bizkaibus-renewed` (público) y `bideplus-engine` (privado, el motor), Actions, releases, secretos, la variable `CASA_AGE_RECIPIENT`, avisos privados de seguridad | Sin código, sin reconstrucción diaria, sin despliegues, sin datos (`bases`, `planificador`), sin segunda vía para las versiones de casa (`casa`) | Settings › Secrets and variables › Actions; `.github/workflows/` | Cuenta del dueño. Los tokens de grano fino caducan: apunta sus fechas |
| Upstash | Almacén Redis por HTTPS: suscripciones a avisos, avisos pendientes, límites, latido del cron y, si no están en variables, las claves VAPID | Sin avisos ni notificaciones; si las claves VAPID solo estaban allí, todas las suscripciones mueren | Variables `UPSTASH_REDIS_REST_*` (o `KV_REST_API_*`) en Vercel; `STORE_*` o `UPSTASH_*` en casa | No consta si la base se creó desde Upstash o desde la integración de Vercel. En fase 2 el Redis de casa tiene copia |
| Tailscale | SSH al servidor y split DNS de `bideplus.eus` hacia un nameserver de Cloudflare | Sin SSH desde fuera; sin split DNS, el vigía puede ver el aparcamiento de DonDominio | Panel de Tailscale › DNS | En una máquina nueva, el mismo nombre de máquina (`EMERGENCIAS.md`, parte F) |
| UptimeRobot | Monitores de BidePlus (`https://www.bideplus.eus/api/status`, cada 5 min) y de Plusa, con aviso al móvil | Nadie avisa cuando cae todo | Panel de UptimeRobot | Plan gratis |
| healthchecks.io | Pings del despliegue, del vigía, de la reserva, de la copia, de la captura y del recalibrado | Sin aviso si esos trabajos se paran | Panel de healthchecks.io; URLs en el `.env` de casa | Opcional, plan gratis |
| Google Drive | Copias cifradas con age del `.env` de casa (y del Redis en fase 2), 30 días | Sin copias: perder el portátil es perder las claves de casa | Remoto de rclone de `BACKUP_REMOTO` (el mismo que usa Plusa) | La clave **privada** de age tiene que estar fuera del portátil |
| DonDominio | Registrador de `bideplus.eus`; sus servidores DNS apuntan a Cloudflare | Si caduca el dominio, cae todo y puede perderse el nombre | Panel de DonDominio › el dominio › Servidores DNS | Renovación automática puesta y tarjeta en vigor |
| cron-job.org (el cron externo) | Llama cada minuto a `https://www.bideplus.eus/api/live/record` y lanza por `repository_dispatch` la reconstrucción y la vigilancia del directo | Sin avisos de llegada, de incidencias ni de versión; sin registro de pasos | Su propio panel, console.cron-job.org (guarda `BIDE_CRON_SECRET` y un token de GitHub) | La tarea se llama «Bide+ registro de pasos» |
| NAP (Punto de Acceso Nacional de Transporte Multimodal) | Clave `NAP_API_KEY` para bajar GTFS de `nap.transportes.gob.es` | Villavesas no se reconstruye; Bizkaibus usa su fuente de respaldo | Secreto de GitHub y `.env` de casa | Cómo se obtiene la clave no consta en el repo |
| Plusa (plusa.es) | Panel de control del dueño en el mismo servidor: vigila BidePlus y avisa por correo de los cambios; lee `plusa-shortcuts.json` | Se pierde esa vigilancia y el correo | Repositorio y servidor de Plusa (fuera de este repo) | Comparte con BidePlus la clave pública de age y el remoto de copias |
| Euskaltel | Conexión a internet de casa | Casa no responde: hay que pasar `www` a Vercel a mano | Contrato y router de casa | Grupo MásMóvil; afecta a los bloqueos del fútbol (sección 11) |
| Google Search Console | Verificación de la web (`gsc_verification` en `bideplus/api/Config/site.php`) | Sin datos de búsqueda de Google | Cuenta de Google del dueño (no consta cuál) | Se vuelve a verificar con una meta nueva |
| IndexNow | Aviso a Bing y otros buscadores tras cada despliegue | Solo menos indexación | Clave pública `indexnow_key` y fichero `bideplus/<clave>.txt` | Sin cuenta |
| Instagram, Ko-fi, Wikidata | Enlaces del pie y de Info (`instagram_url`, `donate_url`, `wikidata_url`) | Enlaces rotos | `bideplus/api/Config/site.php` | `donate_url` vacío quita la tarjeta «Apoya Bide+» |

Servicios sin cuenta de los que se depende (sin clave): los portales de datos abiertos (Open Data Bizkaia, Consorcio
de Transportes de Bizkaia, Open Data Euskadi y Moveuskadi, data.renfe.com, transport.data.gouv.fr), OpenStreetMap
(extractos de `download.openstreetmap.fr`, `osmdata.openstreetmap.de`, teselas `tile.openstreetmap.org` y la
geocodificación de Nominatim), hayahora.futbol, los servicios de push de los navegadores (Google, Apple, Microsoft,
Mozilla) y las imágenes públicas de Docker. Los datos, en [DATOS.md](DATOS.md).

## 2. Detalle de cada cuenta

Bide+ (`www.bideplus.eus`) se sirve desde casa (serverplusa) por Cloudflare, con Vercel de reserva. Esta sección dice
qué hay en cada cuenta, dónde se toca y qué la une al resto.

### Cloudflare

- **Zona `bideplus.eus`**, plan Free, con los servidores DNS que se pusieron en DonDominio. Registros en la sección 9;
  ajustes que no están en el repo, en la sección 10.
- **Túnel `serverplusa-bideplus`** (Zero Trust › Networks › Tunnels): nombres públicos `casa.bideplus.eus` y
  `www.bideplus.eus` hacia `http://web:80`. Su token va en `TUNNEL_TOKEN`. Plusa tiene su propio túnel, aparte.
- **R2**: bucket privado `bideplus-casa`, sin acceso público ni dominio propio. Lo llena el despliegue de la noche
  (`.github/scripts/paquete-casa.sh`: `latest.json` y `releases/<versión>.tar.zst`, guarda 4) y lo lee
  `infra/serverplusa/bideplus/bin/deploy.sh` cada 5 minutos. Dos tokens en R2 › Manage API tokens:
  `github-bideplus-casa` (Object Read & Write, va a GitHub) y `serverplusa-bideplus-casa` (Object Read only, va al
  `rclone.conf` del servidor como remoto `r2casa`).
- **Token de API** `serverplusa-bideplus` (My Profile › API Tokens): Zone › Cache Purge y Zone › DNS › Edit de
  `bideplus.eus`, y Account › Cloudflare Tunnel › Edit. Va en `CF_PURGE_TOKEN` y `CF_CAMBIO_TOKEN` (el mismo valor).
- La misma cuenta tiene plusa.es, gasolineraplus.app y el mapa de GasolineraPlus en R2 (`infra/serverplusa/README.md`).

### Vercel

- **Proyecto BidePlus** (producción): sirve `www.bideplus.eus` cuando el registro `www` apunta a Vercel, el dominio
  sin www (`bideplus.eus`, que redirige a `www`) y `bideplus.vercel.app` (también redirige,
  `bideplus/api/Config/site.php`). Región `cdg1` (`bideplus/vercel.json`).
- **Copia de prueba**: `bideplusmiamor.vercel.app`, *preview* del mismo proyecto, desde la rama `prueba`
  (`.github/workflows/deploy-prueba.yml`). El flujo asigna ese dominio a la rama `prueba`, quita la protección de las
  previews (`ssoProtection`) y crea `VERCEL_SUPPORT_LARGE_FUNCTIONS=1` para preview si falta.
- **Despliegues solo desde GitHub Actions**: `bideplus/vercel.json` desactiva el despliegue de Git en `master`
  (`git.deploymentEnabled.master: false`) y su `ignoreCommand` salta toda construcción cuyo commit no lleve
  `[preview]`. Producción la despliega «Rebuild schedule data» con la CLI de Vercel (versión fija `vercel@65.9.0`).
- **Vercel Web Analytics** está activo (script `/_vercel/insights/script.js` en `bideplus/api/Views/app.php`). Ver
  sección 13.
- El cortafuegos de Vercel a veces responde a `curl` con su prueba anti-bots (403); por eso `smoke.sh` y
  `check-env.sh` mandan un agente de navegador.
- El plan es Pro, 20 $ al mes, compartido con GasolineraPlus y el portfolio (`infra/serverplusa/README.md`).
- Mientras `www` apunta a casa, Vercel no renueva el certificado de `www`; al volver, saca otro en un par de minutos
  (`infra/serverplusa/DOMINGO.md`).

### GitHub

- **`Garridoparrayeray/bizkaibus-renewed`** (público): la app, la infraestructura de casa y los flujos. Ramas
  `master` (producción) y `prueba` (copia de prueba).
- **`Garridoparrayeray/bideplus-engine`** (privado): el motor de llegadas y su documentación. Ramas `main` y
  `planificador`. Los flujos lo traen con el secreto `ENGINE_REPO_TOKEN`; el servidor de casa, con
  `GITHUB_TRABAJOS_TOKEN`.
- **Releases del repo público**: `bases` (bases SQLite de producción), `planificador`, `avisos` (`notice.json`, el
  aviso general que lee la app), `pace-data` y `pace-data-<red>` (acumulados del motor) y `casa` (el paquete de casa
  cifrado con age y su ficha `casa.json`: la segunda vía de `deploy.sh` si R2 no responde; solo lo abre la clave del
  servidor). **Del motor**: `capturas-*` (archivo de capturas por meses).
- **Avisos al dueño**: la incidencia abierta «Avisos de la reconstrucción diaria» (un comentario por noche con
  avisos) y los correos de GitHub cuando falla un flujo, por ejemplo «Vigilar el directo».
- **Seguridad**: los informes llegan por *Security › Report a vulnerability* (`SECURITY.md`).
- Tokens de grano fino que existen o se crean según el repo: el del cron externo (Contents: write en
  `bizkaibus-renewed`), `serverplusa-trabajos` (Contents: read and write en `bideplus-engine`, caducidad 1 año) y,
  solo para volver atrás, el de `GITHUB_DEVOLVER_TOKEN` (se crea, se usa y se borra). El tipo y la caducidad de
  `ENGINE_REPO_TOKEN` no constan en el repo.

### Upstash

- Redis con API HTTPS que usa `bideplus/api/Core/Store.php`. Guarda la clave VAPID (`bide:vapid`, si no viene en
  variables), suscritos a avisos de versión e incidencias, avisos de llegada, novedades ya avisadas, límites de altas
  (`bide:push:rate:`), el latido del cron (`cron:heartbeat`) y el registro del directo (`live:`, `rt:`). Los grupos
  están en `infra/serverplusa/bideplus/bin/almacen.php`.
- Sin almacén la app sigue funcionando, sin avisos: `Store` no hace nada y tras un fallo deja de llamar un minuto.
- `Store.php` lee primero `UPSTASH_REDIS_REST_URL` y `UPSTASH_REDIS_REST_TOKEN` y, si faltan, `KV_REST_API_URL` y
  `KV_REST_API_TOKEN` («nombres que pone Vercel al conectar Upstash»). No consta en el repo cuál de los dos pares
  está puesto en Vercel ni si la base se gestiona desde Upstash o desde la integración de Vercel.
- **Fase 2** (Redis en casa, `infra/serverplusa/README.md`), **puesta el 6-12-2026**: casa usa su propio Redis y
  copia a Upstash cada 10 minutos lo que Vercel necesitaría. Desde entonces Upstash solo lo usa Vercel (cuando sirve
  `www`) y la reserva de casa ([CASA.md](CASA.md), sección 20).

### Tailscale

- SSH al servidor desde fuera de casa. En el panel se ve si el portátil está conectado (`EMERGENCIAS.md`).
- **Split DNS**: en el panel de Tailscale › DNS hay un nameserver de Cloudflare restringido a `bideplus.eus`. Sin él,
  el servidor puede seguir viendo los servidores DNS viejos (el aparcamiento de DonDominio), el vigía cree que casa
  está caída y deja `www` en Vercel (sección 9).

### UptimeRobot y healthchecks.io

- **UptimeRobot** (gratis): dos monitores de tipo Keyword cada 5 minutos con aviso al móvil, uno a
  `https://www.bideplus.eus/api/status` y otro a `https://casa.bideplus.eus/api/status`, y otro de Plusa
  ([VIGILANCIA.md](VIGILANCIA.md), sección 2).
- **healthchecks.io** (gratis, opcional), seis comprobaciones con su URL de ping en el `.env` de casa:

| Comprobación | Variable | Periodo y margen | Quién hace ping |
|---|---|---|---|
| despliegue | `DEPLOY_PING_URL` | 5 min, 60 min | `bin/deploy.sh` |
| vigía | `VIGIA_PING_URL` | 2 min, 10 min | `bin/vigia.sh` («fail» mientras `www` está en Vercel por él) |
| reserva (fase 2) | `RESERVA_PING_URL` | 10 min, 30 min | `bin/reserva.sh` (también en pausa, con `www` en Vercel; «fail» si la copia a Upstash falla) |
| copia | `BACKUP_PING_URL` | 1 día, 2 horas | `bin/backup.sh` («fail» si falla) |
| captura | `CAPTURA_PING_URL` | 1 hora, 30 min | `trabajos/captura.sh` («fail» con el disco por encima del 80 % o sin Bizkaibus) |
| recalibrado | `RECALIBRADO_PING_URL` | 1 día, 2 horas | `bin/trabajos.sh recalibrar` |

### Google Drive y age

- `infra/serverplusa/bideplus/bin/backup.sh` (temporizador `bideplus-backup.timer`, cada noche a las 03:45) empaqueta
  el `.env`, `/root/.config/rclone/rclone.conf` (los remotos de R2 y de Drive) y, en fase 2, el volcado de Redis; los
  cifra con age para la clave pública de `BACKUP_AGE_RECIPIENT` y los sube con rclone al remoto de `BACKUP_REMOTO`
  como `bideplus-AAAAMMDD-HHMM.tar.gz.age`. Borra los de más de 30 días. Aparte, sin cifrar y sin borrar nada, sube
  el historial de los trabajos a `<BACKUP_REMOTO>/historial` (datos públicos de transporte; `BACKUP_HISTORIAL=no`
  para no subirlo).
- La clave pública y el remoto son los mismos que usa la copia de Plusa.
- Hay otra pareja de age, aparte: la de la segunda vía del despliegue de casa. Su clave privada es
  `/srv/infra/bideplus/casa-age.key` (solo en el servidor) y la pública, la variable `CASA_AGE_RECIPIENT` de GitHub.
  No sirve para las copias ni al revés ([CASA.md](CASA.md), sección 4).
- Para bajar una copia en una máquina nueva sin `rclone.conf`, desde la web de Google Drive.

### DonDominio

- Registrador de `bideplus.eus`. En DonDominio › el dominio › Servidores DNS están los dos de Cloudflare.
- Antes de pasar a Cloudflare, el DNS estaba en DonDominio con estos registros: `A` `bideplus.eus` → `216.150.1.1`,
  `CNAME` `www` → `f1b49ffefd2929f8.vercel-dns-017.com` y `TXT` `bideplus.eus` → `v=spf1 include:spf.dondominio.com`
  (`infra/serverplusa/DOMINGO.md`, bloque 1).
- Necesita la renovación automática: «o un día caduca y no queda nada» (`EMERGENCIAS.md`).

### cron-job.org (el cron externo)

- Llama cada minuto a `https://www.bideplus.eus/api/live/record` (con www) con `BIDE_CRON_SECRET`, en la URL
  (`?key=`) o en la cabecera `Authorization: Bearer` (`bideplus/api/Controllers/LiveRecordController.php`). La tarea
  «Bide+ registro de pasos» la lleva hoy en la URL; lo previsto es pasarla a la cabecera (pestaña ADVANCED de la
  tarea) al cambiar la clave, para que no quede escrita en el log de nginx de casa.
- Lanza a la hora exacta, con `repository_dispatch`, `rebuild-schedule` (la reconstrucción) y `live-health` (la
  vigilancia del directo), porque GitHub retrasa o salta los `schedule` (`CONTRIBUTING.md`). Las horas que tiene
  puestas no constan en el repo.
- Guarda un token de grano fino de GitHub con *Contents: write* solo sobre `bizkaibus-renewed`.
- Del 15 al 21-12-2026 no llegó a GitHub ningún `repository_dispatch` (todas las vigilancias y reconstrucciones
  fueron `schedule`, `push` o a mano): el token o las tareas no funcionan. Desde el 22-12-2026 la vigilancia la pide
  también casa (`bin/vigilancia.sh`, `GITHUB_VIGILANCIA_TOKEN`).

### NAP

- `bideplus/scripts/build/download.php` manda la cabecera `ApiKey` con `NAP_API_KEY` a toda URL de
  `nap.transportes.gob.es`. Desde el NAP salen la fuente principal de Bizkaibus y la única de Villavesas, y la de
  respaldo de Metro, Euskotren, los dos tranvías y Renfe Cercanías (campos `source` y `fallback_source` de
  `bideplus/api/Networks/*.php`).
- `bideplus/scripts/new-network.php` usa la misma clave para leer la licencia de una red que viene del NAP.

### Plusa

- Panel de control del dueño (plusa.es) en el mismo servidor. Vigila BidePlus y avisa por correo de los cambios. Lo
  que vigila exactamente no consta en este repo.
- Lee `bideplus/plusa-shortcuts.json` (los atajos de Bide+); nginx y Vercel sirven los ficheros con
  `Access-Control-Allow-Origin: *` por eso. El pie de Plusa (`bideplus/lib/plusa-footer/`) enlaza a `/#privacidad`.

## 3. Dónde vive cada secreto: resumen

Bide+ tiene secretos en cuatro sitios: el proyecto de Vercel, los secretos de GitHub Actions, el `.env` del servidor
de casa y el servicio de cron externo. Esta tabla dice dónde está cada uno y cuáles tienen que ser **idénticos** en
varios sitios. El detalle va en las secciones 4 a 7 y cómo cambiarlos, en la 8.

| Nombre | Vercel | GitHub | Casa (`.env`) | Cron externo | Tiene que ser igual |
|---|---|---|---|---|---|
| `BIDE_CRON_SECRET` | sí | – | sí | sí | en los tres |
| `BIDE_VISITS_KEY` | si está | – | si está | – | Vercel, casa y el Worker `bideplus-trends` |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | si están | – | si están | – | Vercel y casa (o vacías en los dos) |
| `UPSTASH_REDIS_REST_URL`, `UPSTASH_REDIS_REST_TOKEN` (o `KV_REST_API_*`) | sí | – | como `STORE_URL`, `STORE_TOKEN` (fase 1) o `UPSTASH_URL`, `UPSTASH_TOKEN` (fase 2) | – | Vercel y casa |
| `NAP_API_KEY` | – | sí | opcional | – | GitHub y casa |
| `CF_PURGE_TOKEN`, `CF_CAMBIO_TOKEN` | – | – | sí | – | entre sí (el mismo token) |
| `REDIS_REST_TOKEN` | – | – | fase 2 | – | igual que `STORE_TOKEN` en fase 2 |
| `VERCEL_TOKEN`, `VERCEL_ORG_ID`, `VERCEL_PROJECT_ID_BIDEPLUS` | – | sí | – | – | – |
| `ENGINE_REPO_TOKEN` | – | sí | – | – | – |
| `R2_CASA_*` | – | sí | – | – | – |
| `CASA_AGE_RECIPIENT` (variable, no secreto) | – | sí | su pareja privada, `casa-age.key` (no en `.env`) | – | la pareja: la pública en GitHub, la privada en casa |
| token de `repository_dispatch` | – | – | `GITHUB_VIGILANCIA_TOKEN` (solo la vigilancia) | sí | – |
| `TUNNEL_TOKEN`, `CF_ZONE_ID`, `GITHUB_TRABAJOS_TOKEN`… | – | – | sí | – | – |

## 4. Variables de entorno del proyecto de Vercel

Bide+ en Vercel lee sus claves de las variables del proyecto BidePlus (Settings › Environment Variables). La app las
lee con `Core\Store::env()` (`bideplus/api/Core/Store.php`): primero `getenv()` y después `$_SERVER` y `$_ENV`; una
variable vacía cuenta como ausente. En casa, las mismas llegan a PHP desde el `.env` por `docker-compose.yml`.

| Variable | Qué hace | Quién la lee | Si falta o está mal | Igual en casa |
|---|---|---|---|---|
| `UPSTASH_REDIS_REST_URL`, `UPSTASH_REDIS_REST_TOKEN` | El almacén (Upstash) | `api/Core/Store.php` | Sin almacén: no hay notificaciones ni avisos; `/api/live/record` responde 503 «store not configured»; sin VAPID en variables, `/api/push/key` da `publicKey: null` y «Check production» falla. Con el token mal: `error_log` «Bide+ almacén: HTTP …» y el cron responde 502 «store write failed» | sí (`STORE_*` o `UPSTASH_*`) |
| `KV_REST_API_URL`, `KV_REST_API_TOKEN` | Los mismos, con los nombres del antiguo Vercel KV; solo se usan si faltan los de arriba | `api/Core/Store.php` | Como arriba | sí |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Claves de las notificaciones push. Opcionales: sin ellas, la app crea un par la primera vez y lo guarda en el almacén (`bide:vapid`) | `api/Services/Push.php` | Si cambian, **todas** las suscripciones dejan de recibir avisos. Si faltan las dos, se usan las del almacén | sí, exactamente |
| `BIDE_CRON_SECRET` | La clave del cron de cada minuto y de `/api/live/history` | `api/Controllers/LiveRecordController.php` | Sin ella o distinta, esas rutas responden 404: no se mandan avisos de llegada, de incidencias, de versión ni el aviso general, no hay latido y «Vigilar el directo» avisa «el cron externo de cada minuto no llama» | sí, y en el cron |
| `BIDE_VISITS_KEY` | Clave que solo lee el recuento de usuarios únicos (`GET /api/visits`). La usa el panel de estadísticas (Worker `bideplus-trends`) para no guardar la del cron. Opcional | `api/Controllers/VisitsController.php` | Sin ella, el recuento solo se lee con la clave del cron y el panel no enseña la tarjeta de usuarios únicos | no
| `VERCEL_SUPPORT_LARGE_FUNCTIONS` | Deja a Vercel pasar de 250 MB por función (hasta 5 GB) | Vercel; lo comprueba `bideplus/scripts/vercel-launcher.py` | Con la función por encima de 250 MB no se puede desplegar («tiene que seguir puesta en Vercel») | no aplica |
| `VERCEL_GIT_COMMIT_SHA` | El commit que se ve en Ajustes y en los avisos de error | `api/Views/bide-components.php` (`bideVersion()`) | Sale la versión sin commit. La pone Vercel, no tú. En casa la pasa nginx (`scripts/build-nginx-conf.php`) | no aplica |

Notas:

- No consta en el repo qué variables están puestas hoy en el proyecto. Para saberlo, mira el panel.
- La copia de prueba (`.github/scripts/modo-prueba.py`) ignora `VAPID_*` y `BIDE_CRON_SECRET` y deja el almacén solo
  de lectura, así que esas dos no hacen falta en el entorno Preview.
- `vercel pull` baja las variables de producción al runner en cada despliegue (`.vercel/`); por eso
  `paquete-casa.sh` excluye `.vercel` del paquete de casa. Quien tenga `VERCEL_TOKEN` puede leerlas.

## 5. Secretos de GitHub Actions

Los flujos de `.github/workflows/` usan secretos del repositorio `bizkaibus-renewed` (Settings › Secrets and
variables › Actions) y una variable, `CASA_AGE_RECIPIENT` (abajo). `github.token` lo pone GitHub en cada ejecución.

| Secreto | Qué hace | Flujos que lo usan | Si falta o está mal |
|---|---|---|---|
| `ENGINE_REPO_TOKEN` | Trae el motor privado `bideplus-engine` a `bideplus/engine`; en «Ritmo de los buses (k)» también archiva capturas en sus releases (`ARCHIVO_TOKEN`) y sube el recalibrado a `main` y `planificador` | `tests.yml`, `rebuild-schedule.yml`, `deploy-prueba.yml`, `pace-capture.yml`, `eta-historial.yml` | Falla el paso «Traer el algoritmo»: «Tests» en rojo y **ningún despliegue**, ni en Vercel ni en casa. Sin permiso de escritura, la captura de GitHub no archiva ni recalibra |
| `NAP_API_KEY` | Clave del NAP para los GTFS de `nap.transportes.gob.es` | `rebuild-schedule.yml`, `deploy-prueba.yml`, `build-new-network.yml`, `pace-capture.yml`, `tests.yml` | Las descargas del NAP van sin cabecera `ApiKey` (los flujos construyen «donde está NAP_API_KEY», `build-new-network.yml`). Si fallan, Bizkaibus baja de su respaldo (`ctb-gtfs` del Consorcio); Villavesas (opcional) se queda con la base anterior; Metro, Euskotren, tranvías y Renfe pierden su respaldo |
| `VERCEL_TOKEN` | La CLI y la API de Vercel. Para la prueba hace falta acceso completo al equipo del proyecto («Full Account», `.github/scripts/vercel-api.sh`) | `rebuild-schedule.yml`, `deploy-prueba.yml`, `rollback-production.yml`, `rebuild-schedule-gasolinera.yml` | No se despliega en Vercel. Como el paquete de casa sale después de «Comprobar producción», **casa tampoco recibe la versión**. Sin rollback |
| `VERCEL_ORG_ID` | La cuenta o el equipo de Vercel (`team_…` va como `teamId` en la API) | los mismos | Como arriba |
| `VERCEL_PROJECT_ID_BIDEPLUS` | El proyecto BidePlus | `rebuild-schedule.yml`, `deploy-prueba.yml`, `rollback-production.yml` | Como arriba |
| `VERCEL_PROJECT_ID` | El proyecto de GasolineraPlus | `rebuild-schedule-gasolinera.yml` | Solo afecta a ese flujo (ver sección 16) |
| `R2_CASA_ENDPOINT` | `https://<ID de la cuenta>.r2.cloudflarestorage.com` (si trae el bucket detrás, se recorta) | `rebuild-schedule.yml` (`paquete-casa.sh`) | Sin él no se sube paquete y el flujo sigue en verde: el resumen dice «Sin los secretos R2_CASA_*» y casa se queda con la versión que tiene |
| `R2_CASA_ACCESS_KEY_ID`, `R2_CASA_SECRET_ACCESS_KEY` | El token de R2 de escritura `github-bideplus-casa` | `rebuild-schedule.yml` | Aviso en la incidencia «No se ha podido subir el paquete del servidor de casa» |
| `R2_CASA_BUCKET` | `bideplus-casa` | `rebuild-schedule.yml` | Como arriba |

`github.token` (automático) sube las releases (`bases`, `planificador`, `avisos`, `pace-data*`, `casa`), comenta la
incidencia de avisos y hace el commit diario de `geocache.json` y los sitemaps; cada flujo declara sus permisos. No se
rota.

Variables del repositorio (misma página, pestaña **Variables**). No son secretas: GitHub no las oculta en el registro
de las ejecuciones, que en este repositorio es público.

| Variable | Qué hace | Flujos que la usan | Si falta o está mal |
|---|---|---|---|
| `CASA_AGE_RECIPIENT` | La clave pública de age (`age1…`) del servidor de casa: con ella se cifra la copia del paquete de casa de la release `casa` (`.github/scripts/paquete-casa-github.sh`) | `rebuild-schedule.yml` | Sin ella, `::notice::` y casa no tiene segunda vía (el paquete solo va a R2). Si no es una clave `age1…`, aviso en la incidencia y no se sube. Si es la privada (`AGE-SECRET-KEY-…`), para sin subir nada: ya ha salido en el registro, así que se borra, se borra el registro y se hace otra pareja. Si no es la pareja de `casa-age.key`, casa no puede abrir la copia («no se puede abrir … con la clave») |

La configuración que no es secreta (`REDES_RESERVADAS`, mapas de OSM, `DOMINIO_PRUEBA`, `KEEP_PREVIOUS`,
`KEEP_PREVIEWS`, `OTHER_ALIASES`) está escrita en los propios flujos: ver [FLUJOS.md](FLUJOS.md).

## 6. El `.env` del servidor de casa

El servidor de casa (serverplusa) guarda sus claves en `/srv/infra/bideplus/.env` (dueño root, permisos 600). Nunca va
a git (`.gitignore`). Los nombres están en `infra/serverplusa/bideplus/.env.example` y
`infra/serverplusa/bideplus/.env.trabajos.example`. `bin/check-env.sh` dice cuáles faltan sin enseñar valores y
compara la clave de notificaciones con la de Vercel. Los scripts de `bin/` leen el `.env` en cada ejecución; lo que
pasa por `docker-compose.yml` o `docker-compose.trabajos.yml` necesita recrear el contenedor.

```bash
sudo /srv/infra/bideplus/bin/check-env.sh
```

Sin argumento compara con Vercel directamente, aunque `www` vaya a casa (no le pases `https://www.bideplus.eus`: con
`www` en casa, compararía casa consigo misma).

Esa comparación con Vercel solo vale mientras `www` apunta a Vercel: con `www` en casa compara casa consigo misma.

| Variable | Qué hace | Quién la lee | Si falta o está mal | Igual que |
|---|---|---|---|---|
| `TUNNEL_TOKEN` | Token del túnel `serverplusa-bideplus`; de él salen también la cuenta y el ID del túnel | `docker-compose.yml` (`tunnel`), `bin/cambio.sh` | Es obligatoria en el compose (`${TUNNEL_TOKEN:?…}`): sin ella `docker compose` no acepta el fichero. `cambio.sh` para: «TUNNEL_TOKEN no está en .env» | – |
| `STORE_URL`, `STORE_TOKEN` | El almacén. Fase 1: la URL y el token REST de Upstash; fase 2: `http://srh:80` y el token de SRH | `docker-compose.yml` → `app` como `UPSTASH_REDIS_REST_*` | Como en Vercel: sin avisos | Vercel (fase 1) |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | Claves push | `docker-compose.yml` → `app` | Distintas de Vercel: las suscripciones no funcionan. Vacías si en Vercel no existen | Vercel, exactamente |
| `BIDE_CRON_SECRET` | Clave del cron | `docker-compose.yml` → `app` | El cron recibe 404 | Vercel y el cron |
| `R2_REMOTO` | Remoto de rclone y bucket de versiones (`r2casa:bideplus-casa`) | `bin/deploy.sh` | «falta R2_REMOTO»: no llegan versiones nuevas | – |
| `CASA_AGE_IDENTITY` | Opcional: la ruta de la clave privada de age de la segunda vía (vacía: `/srv/infra/bideplus/casa-age.key`). Vale también del entorno | `bin/deploy.sh`, `bin/check-env.sh` | Sin clave en esa ruta, o sin permisos 600: «sin segunda vía por GitHub», y si R2 no responde no llegan versiones | su pareja pública, `CASA_AGE_RECIPIENT` en GitHub |
| `CF_ZONE_ID` | ID de la zona `bideplus.eus` | `bin/deploy.sh`, `bin/cambio.sh` | Sin vaciado de caché; `cambio.sh` no funciona | – |
| `CF_PURGE_TOKEN` | Vaciar la caché de Cloudflare tras cada versión y cada cambio | `bin/deploy.sh`, `bin/cambio.sh` | La caché no se vacía (páginas y `/api/app/version` viejas hasta que caduquen) | `CF_CAMBIO_TOKEN` |
| `CF_CAMBIO_TOKEN` | Editar el registro `www` y la configuración del túnel | `bin/cambio.sh` (y el vigía, a través de él) | No se puede mover `www`; el vigía no sabe adónde va `www` y no toca nada | `CF_PURGE_TOKEN` |
| `VERCEL_CNAME` | Opcional: destino de Vercel distinto del de fábrica | `bin/cambio.sh`, `bin/smoke.sh paridad`, `bin/check-env.sh` | Sin ella, `f1b49ffefd2929f8.vercel-dns-017.com` (si cambia, también en `nginx/nginx.conf`, el reto del certificado, y en `VERCEL_DESTINO` de `rebuild-schedule.yml` y `rollback-production.yml`) | – |
| `DEPLOY_PING_URL`, `VIGIA_PING_URL`, `RESERVA_PING_URL`, `BACKUP_PING_URL` | healthchecks.io | `bin/deploy.sh`, `bin/vigia.sh`, `bin/reserva.sh`, `bin/backup.sh` | Sin aviso | – |
| `VIGIA_FUTBOL` | `franja` (vacía), `ip` o `no` | `bin/vigia.sh` | Un valor raro: aviso y `franja` | – |
| `BACKUP_AGE_RECIPIENT`, `BACKUP_REMOTO` | Clave pública de age y remoto de rclone de las copias | `bin/backup.sh` | «faltan BACKUP_AGE_RECIPIENT o BACKUP_REMOTO»: sin copias | Plusa |
| `BACKUP_HISTORIAL` | `no` para no subir el historial de los trabajos con la copia | `bin/backup.sh` | Vacía: se sube si existe | – |
| `COMPOSE_PROFILES` | `redis` en fase 2 (Redis, SRH y `almacen`) | Docker Compose, `bin/vigia.sh` | Sin fase 2 | – |
| `REDIS_REST_TOKEN` | Token de SRH | `docker-compose.yml` (`srh`, `almacen`) | `almacen` y la app no entran en SRH | `STORE_TOKEN` (fase 2) |
| `UPSTASH_URL`, `UPSTASH_TOKEN` | Upstash, solo para las copias de fase 2 | `bin/almacen.php` | «faltan UPSTASH_URL o UPSTASH_TOKEN»: sin reserva para Vercel | los de Vercel |
| `GITHUB_TRABAJOS_TOKEN` | Token `serverplusa-trabajos`: baja el motor, sube el recalibrado y archiva capturas | `bin/trabajos.sh`, `trabajos/comun.sh`, `trabajos/comparar.py` | `preparar` y `recalibrar` paran; no se archiva | – |
| `GITHUB_VIGILANCIA_TOKEN` | Token de grano fino, solo `bizkaibus-renewed`, *Contents: Read and write*: pide `live-health` por `repository_dispatch` y sube los GTFS de casa a la release «gtfs-casa» | `bin/vigilancia.sh`, `bin/gtfs-casa.sh` | La vigilancia solo corre cuando GitHub lanza su `schedule` | – |
| `VIGILANCIA_PING_URL` | healthchecks.io | `bin/vigilancia.sh` | Sin aviso | – |
| `TRABAJOS_PUBLICAR` | `0` compara sin subir; `1` sube al motor | `docker-compose.trabajos.yml`, `trabajos/comun.sh` | `0` por defecto | – |
| `CAPTURA_PING_URL`, `RECALIBRADO_PING_URL` | healthchecks.io | `trabajos/captura.sh`, `bin/trabajos.sh` | Sin aviso | – |
| `NAP_API_KEY` | Horarios que solo están en el NAP (Villavesas) | `trabajos/captura.sh` | Esos horarios no se guardan | GitHub |
| `GITHUB_DEVOLVER_TOKEN` | Solo para `trabajos.sh devolver` (volver a GitHub) | `trabajos/devolver.sh` (como `GH_TOKEN`) | Se crea ese día y se borra después | – |

Variables solo para pruebas del compose de trabajos: `BLOQUE_MINUTOS`, `TRABAJOS_REDES`, `TRABAJOS_WEB`,
`TRABAJOS_HISTORIAL` y `TRABAJOS_COPIA`. Las `VIGIA_*` (salvo `VIGIA_FUTBOL` y `VIGIA_PING_URL`), `CAMBIO_*` y
`CF_API` son del entorno del proceso, para probar los scripts, no del `.env`.

Fuera del `.env` hay más claves en el servidor: `/root/.config/rclone/rclone.conf` (remoto `r2casa` con el token de
solo lectura de R2, y el remoto de Google Drive de las copias) y `/srv/infra/bideplus/casa-age.key` (la clave privada
de age de la segunda vía del despliegue). Ver la sección 7. `CASA_GITHUB_URL` (de dónde baja `deploy.sh` la copia de
GitHub) es del entorno del proceso y solo para probar.

## 7. El cron externo y las claves que no son variables

Bide+ tiene claves que no están en Vercel, ni en GitHub, ni en el `.env`. Si se pierden, no hay copia en ningún
sistema del repo: guárdalas en un gestor de contraseñas.

| Clave | Dónde está | Para qué | Notas |
|---|---|---|---|
| `BIDE_CRON_SECRET` (copia) | cron-job.org (el cron externo) | Llamar a `/api/live/record` cada minuto | Igual que en Vercel y casa |
| Token de grano fino para `repository_dispatch` | cron-job.org | Lanzar `rebuild-schedule` y `live-health` | *Contents: write* solo en `bizkaibus-renewed` (`CONTRIBUTING.md`) |
| Clave privada de age | Fuera del portátil (gestor de contraseñas, USB) | Abrir las copias de Google Drive | Si solo está en el portátil, perderlo es perder todas las copias |
| Remotos de rclone | `/root/.config/rclone/rclone.conf` en el servidor | `r2casa` (R2 solo lectura) y Google Drive | Van en la copia de `backup.sh` (`bideplus/rclone.conf`) |
| Token de R2 de solo lectura | `rclone.conf` del servidor | Bajar versiones | Se puede rehacer en R2 › Manage API tokens |
| Clave privada de age de la segunda vía | `/srv/infra/bideplus/casa-age.key` en el servidor (permisos 600) | Abrir la copia cifrada del paquete de casa de la release `casa` | No sale del servidor ni va en la copia. Se rehace (sección 8) |
| Clave de IndexNow | `bideplus/api/Config/site.php` (`indexnow_key`) y `bideplus/<clave>.txt` | Avisar a los buscadores | Es pública a propósito |
| Meta de Google Search Console | `bideplus/api/Config/site.php` (`gsc_verification`) | Verificar la web | Pública; la quita la copia de prueba |
| Contacto de Nominatim | Constante `NOMINATIM_CONTACT` en `bideplus/scripts/build-database.php` | Va en el `User-Agent` de la geocodificación | Si cambia el correo del dueño, cambiarlo ahí |
| Correo de contacto | `contact_email` en `bideplus/api/Config/site.php` | Formulario de Info (abre el correo del usuario) y asunto `mailto:` de las claves VAPID | – |

## 8. Cómo cambiar (rotar) cada secreto

Bide+ guarda sus secretos en Vercel, GitHub, el `.env` de casa y el cron externo (sección 3). Para rotar uno sin
cortar el servicio: crea el nuevo, cámbialo en todos sus sitios en el orden que se indica, comprueba y solo entonces
borra el viejo. Los comandos van por SSH (Tailscale) en el servidor. Dos datos comunes:

- Vercel solo aplica una variable cambiada a los despliegues nuevos, y producción solo se despliega con «Rebuild
  schedule data»: tras cambiar una variable, lánzalo a mano (Actions › Rebuild schedule data › Run workflow;
  completo, unos 46 minutos) o espera al de la noche.
- En casa, una variable que pasa por el compose se aplica recreando su contenedor. Para `app`:

```bash
cd /srv/infra/bideplus && sudo docker compose up -d app
```

Para saber adónde va `www` ahora (casa o Vercel), que decide qué lado cambiar primero:

```bash
sudo /srv/infra/bideplus/bin/cambio.sh estado
```

### `BIDE_CRON_SECRET` (Vercel, casa y cron externo)

La app solo acepta una clave a la vez, así que entre cambio y cambio el cron recibe 404 y los avisos se retrasan
esos minutos. Hazlo a una hora tranquila.

1. Crea la nueva y guárdala en el gestor de contraseñas:

   ```bash
   openssl rand -hex 32
   ```

2. Cambia primero el lado que sirve `www` (`cambio.sh estado`) y, en seguida, el cron externo:
   - Casa: `BIDE_CRON_SECRET` en `/srv/infra/bideplus/.env` y `docker compose up -d app`.
   - Vercel: la variable en el proyecto (Production) y un despliegue nuevo.
3. Cambia el otro lado el mismo día: Vercel solo atiende al cron cuando el vigía le pasa `www`.
4. Comprueba la clave sin dejarla en el historial ni en los registros (pídela con `read`; 200 es bien, 404 clave mala,
   503 sin almacén, 502 almacén con token malo):

   ```bash
   read -rs SECRETO && curl -s -o /dev/null -w '%{http_code}\n' -H "Authorization: Bearer $SECRETO" https://www.bideplus.eus/api/live/record
   ```

   Es la misma llamada que hace el cron cada minuto: no estropea nada. Para casa sin pasar por Cloudflare, la misma
   orden con `http://127.0.0.1:8090/api/live/record`.
5. En 20 minutos, el latido del cron tiene que ser reciente (segundos desde la última marca; se escribe cada 10
   minutos):

   ```bash
   curl -s "https://www.bideplus.eus/api/status?red=bus" | jq '.cronSeconds'
   ```

Usa la cabecera y no `?key=`: en casa, nginx apunta la línea de cada petición con su consulta
(`infra/serverplusa/bideplus/nginx/nginx.conf`), así que una clave en la URL queda en los registros de Docker.

### `BIDE_VISITS_KEY` (Vercel, casa y el Worker `bideplus-trends`)

Solo lee el recuento de usuarios únicos (`GET /api/visits`); no abre el cron. Se puede cambiar cuando quieras: mientras
no coincidan, el panel deja de enseñar la tarjeta de usuarios únicos y nada más.

1. Crea la nueva y guárdala en el gestor de contraseñas:

   ```bash
   openssl rand -hex 32
   ```

2. Ponla en los tres sitios:
   - Casa: `BIDE_VISITS_KEY` en `/srv/infra/bideplus/.env` y `docker compose up -d app`.
   - Vercel: la variable en el proyecto (Production) y un despliegue nuevo.
   - Cloudflare: en el Worker `bideplus-trends`, Settings › Variables and Secrets, un secreto `BIDE_VISITS_KEY`.
3. Comprueba que el panel enseña «Usuarios únicos · Bide+» en Resumen.

### `VAPID_PUBLIC_KEY` y `VAPID_PRIVATE_KEY`

No se rotan. Con un par nuevo, todas las suscripciones a avisos dejan de funcionar y cada usuario tiene que volver a
activarlos (`infra/serverplusa/bideplus/.env.example`). El repo no trae un procedimiento para cambiarlas. Si hubiera
que hacerlo por una filtración: el par tiene que ser el mismo en Vercel y en casa, o las dos vacías y un solo
`bide:vapid` en el almacén (y su copia en fase 2). Para comprobar qué clave pública da casa:

```bash
curl -s http://127.0.0.1:8090/api/push/key | jq -r '.publicKey // .key'
```

### Token de Upstash (`UPSTASH_REDIS_REST_TOKEN` o `KV_REST_API_TOKEN`)

1. En Upstash, genera el token nuevo (la ruta del panel no consta en el repo). Si el viejo deja de valer en ese
   momento, Vercel y casa fallan (sin avisos) hasta tener el nuevo: haz los pasos 2 y 3 seguidos.
2. Vercel: cambia la variable que esté puesta (si están las dos parejas, la app usa `UPSTASH_*`) y despliega.
3. Casa, fase 1: `STORE_TOKEN` en `.env` y `docker compose up -d app`. Fase 2: `UPSTASH_TOKEN` en `.env` (lo lee
   `almacen` en su siguiente pasada; no hay que reiniciar nada).
4. Comprueba con la prueba del cron de arriba (200, no 502) y, en fase 2:

   ```bash
   cd /srv/infra/bideplus && sudo docker compose run --rm almacen contar
   ```

### Token de Cloudflare `serverplusa-bideplus` (`CF_PURGE_TOKEN` y `CF_CAMBIO_TOKEN`)

1. Cloudflare › My Profile › API Tokens › Create Token › Custom token, con los tres permisos de la sección 2.
2. El mismo valor en `CF_PURGE_TOKEN` y en `CF_CAMBIO_TOKEN` del `.env`. No hay que reiniciar nada.
3. Comprueba; tiene que decir adónde va `www`:

   ```bash
   sudo /srv/infra/bideplus/bin/cambio.sh estado
   ```

4. Borra el token viejo en My Profile › API Tokens.

### `TUNNEL_TOKEN`

Solo si se ha filtrado. Durante el cambio casa no recibe tráfico, así que primero la gente a Vercel:

```bash
sudo /srv/infra/bideplus/bin/cambio.sh vercel
```

1. Cloudflare › Zero Trust › Networks › Tunnels › `serverplusa-bideplus`: copia el token nuevo a `TUNNEL_TOKEN`.
2. Recrea el túnel:

   ```bash
   cd /srv/infra/bideplus && sudo docker compose up -d tunnel
   ```

3. Prueba casa por Cloudflare y, si no sale ningún «MAL», vuelve:

   ```bash
   sudo /srv/infra/bideplus/bin/smoke.sh https://casa.bideplus.eus
   ```

   ```bash
   sudo /srv/infra/bideplus/bin/cambio.sh casa
   ```

Si en vez de renovar el token creas otro túnel, cambia su ID: `casa.bideplus.eus` tiene que ser nombre público del
túnel nuevo y `cambio.sh casa` apunta `www` a él (lee el ID del token).

### Tokens de R2

- **El de GitHub** (`github-bideplus-casa`, escritura): crea otro en R2 › Manage API tokens solo para `bideplus-casa`,
  pon `R2_CASA_ACCESS_KEY_ID` y `R2_CASA_SECRET_ACCESS_KEY` en GitHub y espera al despliegue siguiente (o lánzalo). En
  su resumen tiene que salir «Paquete de casa subido». Después, borra el viejo.
- **El del servidor** (`serverplusa-bideplus-casa`, solo lectura): crea otro igual, edita el remoto `r2casa` con rclone
  (orden interactiva, sin dejar la clave en el historial) y comprueba que lista `latest.json` y `releases/`:

```bash
sudo rclone config
```

```bash
sudo rclone lsf r2casa:bideplus-casa
```

### `VERCEL_TOKEN`

1. Crea en Vercel un token con acceso completo al equipo del proyecto (la ruta del panel no consta en el repo; con uno
   de solo lectura «Desplegar la prueba» para con 403).
2. Cámbialo en GitHub y lanza «Rebuild schedule data» o espera al de la noche. Tiene que salir en verde.
3. Borra el viejo. Si se filtró, rota también las variables de Vercel: ese token puede leerlas (`vercel pull`).

`VERCEL_ORG_ID` y `VERCEL_PROJECT_ID_BIDEPLUS` son identificadores, no claves: solo cambian si el proyecto cambia de
cuenta o se rehace.

### `ENGINE_REPO_TOKEN`

1. Token nuevo con acceso a `Garridoparrayeray/bideplus-engine`: lectura del contenido, y escritura mientras «Ritmo de
   los buses (k)» siga encendido en GitHub (archiva capturas y sube el recalibrado al motor).
2. Cámbialo en GitHub y lanza «Tests» a mano (Actions › Tests › Run workflow). Tiene que pasar «Traer el
   algoritmo».
3. Revoca el viejo.

### Token del cron externo (`repository_dispatch`)

1. GitHub › Settings › Developer settings › Personal access tokens › Fine-grained tokens › Generate new token:
   solo `bizkaibus-renewed`, *Contents: Read and write*.
2. Ponlo en el servicio de cron externo y prueba (lanza «Vigilar el directo», que no despliega nada):

   ```bash
   read -rs TOKEN && curl -X POST -H "Authorization: Bearer $TOKEN" -H "Accept: application/vnd.github+json" https://api.github.com/repos/Garridoparrayeray/bizkaibus-renewed/dispatches -d '{"event_type":"live-health"}'
   ```

3. En Actions tiene que aparecer «Vigilar el directo» con el evento `repository_dispatch`. Revoca el viejo.

### `GITHUB_TRABAJOS_TOKEN`

Caduca al año (`infra/serverplusa/README.md`). Crea otro igual (`serverplusa-trabajos`, solo `bideplus-engine`,
*Contents: Read and write*), ponlo en el `.env` y reinicia la captura; el recalibrado lo lee en cada pasada:

```bash
sudo systemctl restart bideplus-captura.service
```

```bash
sudo /srv/infra/bideplus/bin/trabajos.sh estado
```

### `NAP_API_KEY`

Cambia el secreto de GitHub y, si está, `NAP_API_KEY` del `.env` de casa; después reinicia la captura
(`bideplus-captura.service`, como arriba). La reconstrucción siguiente tiene que traer Villavesas de hoy (resumen
«Horario publicado de cada red»).

### Las demás de casa

- **URLs de healthchecks.io**: si cambias una, ponla en el `.env`. `CAPTURA_PING_URL` pasa por el compose: reinicia la
  captura. Las otras se leen en cada pasada.
- **`BACKUP_AGE_RECIPIENT`**: se cambia a la vez que en Plusa. Guarda la clave privada vieja 30 días (lo que duran las
  copias). Prueba una copia:

```bash
sudo systemctl start bideplus-backup.service && sudo journalctl -u bideplus-backup -n 5
```

- **La clave de age de la segunda vía** (`casa-age.key` en casa y `CASA_AGE_RECIPIENT` en GitHub): en el servidor,
  borra la vieja y haz otra; después pon su clave pública en la variable de GitHub. Hasta el despliegue siguiente, la
  copia de la release sigue cifrada para la vieja y casa no la puede abrir (solo importa si R2 no responde justo
  entonces). Si la vieja se filtró, hazlo ya: lo subido con ella se podría abrir.

```bash
sudo rm -f /srv/infra/bideplus/casa-age.key && sudo age-keygen -o /srv/infra/bideplus/casa-age.key && sudo chmod 600 /srv/infra/bideplus/casa-age.key && sudo age-keygen -y /srv/infra/bideplus/casa-age.key
```

- **`REDIS_REST_TOKEN`** (fase 2): uno nuevo con `openssl rand -hex 32`, el mismo valor en `REDIS_REST_TOKEN` y en
  `STORE_TOKEN`, y después:

```bash
cd /srv/infra/bideplus && sudo docker compose up -d srh app
```

## 9. Dominio y DNS

Bide+ vive en `www.bideplus.eus`. El dominio `bideplus.eus` está registrado en DonDominio, con sus servidores DNS en
Cloudflare (zona proxied, plan Free). El registro que se mueve es `www`: va a casa por el túnel o a Vercel.

| Registro | Cuando sirve casa | Cuando sirve Vercel | Quién lo cambia |
|---|---|---|---|
| `www` | `CNAME` al túnel (`<ID del túnel>.cfargotunnel.com`), nube **naranja** (proxied) | `CNAME` `f1b49ffefd2929f8.vercel-dns-017.com`, nube **gris** (DNS only) | `bin/cambio.sh`, el vigía o tú desde el panel |
| `casa` | el túnel, siempre, nube naranja | igual | nadie: es la dirección de pruebas que usa `cambio.sh` antes de cada cambio. No se borra |
| `bideplus.eus` (sin www) | `A` `216.150.1.1` (Vercel), que redirige a `www` | igual | nadie |
| `TXT` en `bideplus.eus` | `v=spf1 include:spf.dondominio.com` | igual | nadie |

- Al mudar la zona se pusieron todos los registros en gris y se borró `_domainconnect`; si había `MX` u otro `TXT`, no
  consta en el repo (`DOMINGO.md`, bloque 1).
- `bin/cambio.sh` edita el registro `www` en su sitio con la API de Cloudflare (token `CF_CAMBIO_TOKEN`, zona
  `CF_ZONE_ID`), nunca lo borra: borrarlo dejaría a los resolvedores con «no existe» hasta media hora. Con `casa`,
  antes comprueba casa por Cloudflare y las pruebas de humo, añade la ruta de `www` al túnel y vacía la caché. En
  unos 5 minutos llega todo el mundo.
- A mano desde el móvil (casa entera caída): Cloudflare › `bideplus.eus` › DNS › Records › `www` › Edit,
  Target `f1b49ffefd2929f8.vercel-dns-017.com`, Proxy status en gris, Save (`EMERGENCIAS.md`, parte A).
- `bideplus/vercel.json` manda `Strict-Transport-Security` con `includeSubDomains` y `preload`: todo subdominio de
  `bideplus.eus` tiene que ir por HTTPS.

**La página de aparcamiento de DonDominio.** Tras cambiar los servidores DNS, algunos resolvedores seguían con los de
DonDominio guardados y respondían con su página de aparcamiento. En el servidor se resolvió con el split DNS de
Tailscale: `bideplus.eus` se pregunta a un nameserver de Cloudflare (panel de Tailscale › DNS). Si alguien lo quita,
el vigía puede ver el aparcamiento, creer que casa está caída y dejar `www` en Vercel; `cambio.sh casa` falla en su
comprobación y no cambia nada. Es seguro, pero no vuelve a casa.

Para ver qué servidores DNS tiene el dominio (si tienes `dig`; tienen que ser los dos de Cloudflare):

```bash
dig +short NS bideplus.eus @1.1.1.1
```

## 10. Cloudflare: la configuración que no está en el repo

Bide+ pasa por Cloudflare cuando sirve casa. Estos ajustes están solo en el panel de la zona `bideplus.eus` (o de la
cuenta). Si se rehace la zona, hay que volver a ponerlos.

| Ajuste | Dónde | Valor | Por qué |
|---|---|---|---|
| Proxy de la zona | DNS › Records | `www` (con casa) y `casa` en naranja | Cloudflare pone HTTPS, la caché y la IP del visitante (`CF-Connecting-IP`) |
| Túnel | Zero Trust › Networks › Tunnels › `serverplusa-bideplus` | Nombres públicos `casa.bideplus.eus` y `www.bideplus.eus` → `http://web:80` | La única entrada a casa; `cambio.sh casa` añade la de `www` si falta |
| Regla de caché «BidePlus: la caché que marca la app» | Caching › Cache Rules | Hostname `www.bideplus.eus` o `casa.bideplus.eus`; Eligible for cache; Edge TTL: usar `Cache-Control` si viene y, si no, no guardar; **Browser TTL: Respect origin TTL** | Sin ella solo se guardan ficheros. El Browser Cache TTL por defecto de la zona reescribía `max-age` a 14400 y rompía las pruebas de humo |
| Vaciado de caché | Caching › Configuration › Purge Everything | Lo hacen `deploy.sh` tras cada versión y `cambio.sh` | A mano si falta `CF_PURGE_TOKEN` |
| Tiered Cache | Caching › Tiered Cache | Smart Tiered Caching: on | `DOMINGO.md`, bloque 1 |
| SSL | SSL/TLS › Overview y Edge Certificates | Full (strict); Always Use HTTPS; certificado Universal en Active | – |
| Bots | Security › Bots | Bot Fight Mode: **off** | Bloquearía el cron de cada minuto y las comprobaciones de GitHub (pasó con plusa.es) |
| Scripts inyectados | Scrape Shield › Email Address Obfuscation y Speed › Rocket Loader | los dos **off** | Meten scripts y la CSP de la app los bloquea |
| Eventos de seguridad | Security › Events | – | Si los flujos de GitHub fallan con 403, es Cloudflare frenándolos |
| R2 | R2 | Bucket `bideplus-casa` privado y sus dos tokens | Sección 2 |
| Token de API | My Profile › API Tokens | `serverplusa-bideplus` | Sección 2 |
| Estadísticas | Analytics | – | Sección 13 |
| ID de la zona y servidores DNS | Overview de la zona | – | `CF_ZONE_ID`; los servidores DNS van en DonDominio |

Cómo usa Cloudflare la caché que marca la app: la app pone `s-maxage` (salidas 10 s, estado 30 s, páginas y líneas
1 h, ficheros 1 día). nginx de casa lo pasa a Cloudflare en `Cloudflare-CDN-Cache-Control`, que no llega al
navegador, y al navegador le manda `public, max-age=0`, lo mismo que Vercel (`infra/serverplusa/README.md`,
`nginx/nginx.conf`). Así a casa llega una petición por dirección y periodo, no una por visitante.

No contratado: el reparto automático a Vercel si cae casa (Cloudflare Load Balancing, 5 $ al mes).

## 11. Los bloqueos del fútbol

Bide+ en casa entra por IPs de Cloudflare. Los días de partido, los operadores españoles (Movistar, Orange, Vodafone,
MásMóvil, DIGI) bloquean IPs de Cloudflare por orden judicial (LaLiga), desde el primer partido hasta el último, y no
todos la misma lista. Quien use un operador que bloquee la IP de `bideplus.eus` no llega a casa. Vercel no lo sufre.

- El servidor sale por **Euskaltel** (grupo MásMóvil). Desde casa solo se ven los bloqueos de Euskaltel.
- Por eso el vigía (`infra/serverplusa/bideplus/bin/vigia.sh`, cada 2 minutos) mira también
  `https://hayahora.futbol/estado/data.json`, que mide los cinco grandes desde dentro. Cuenta como bloqueo en marcha
  tener al menos 5 IPs de Cloudflare bloqueadas a la vez; un dato de más de 30 minutos no vale.
- `VIGIA_FUTBOL` en el `.env`: `franja` (por defecto) pasa `www` a Vercel mientras haya un bloqueo en cualquier
  operador; `ip`, solo si salen bloqueadas las IPs de `bideplus.eus` (menos horas en Vercel, más riesgo); `no`, solo
  lo que se ve desde casa. Vuelve a casa tras 30 minutos seguidos bien.
- Franjas vistas en el último mes (`DOMINGO.md`): sábados de 18:10 a 00:20, domingos desde las 13:40 o las 15:50 hasta
  las 00:15 y algún miércoles. El sábado 5 de diciembre bloquearon las IPs de R2.
- Haz los cambios a mano (`cambio.sh casa`) fuera de una franja: dentro, el vigía devolvería `www` a Vercel.
- El tiempo en Vercel por el fútbol cuenta en su consumo (sección 12).

Qué ve el vigía ahora:

```bash
sudo /srv/infra/bideplus/bin/vigia.sh estado
```

## 12. Costes y límites

Bide+ se sirve desde casa para no pagar el tráfico en Vercel; Vercel sigue sirviendo durante los bloqueos del fútbol
(vigía) y en las emergencias. Lo que dice el repo (`infra/serverplusa/README.md`, «Cuánto cuesta»):

| Concepto | Antes de casa | Con casa |
|---|---|---|
| Vercel Pro (GasolineraPlus, portfolio y BidePlus de reserva) | 20 $/mes | 20 $/mes |
| Cloudflare (DNS, túnel, caché, reglas), plan gratis | 0 € | 0 € |
| R2 (paquetes de BidePlus, unos 0,4 GB; mapa de GasolineraPlus, 12 GB) | – | unos 0,05 $/mes; 1–5 $ en lecturas un día de reportaje con el mapa |
| Upstash | 0 € (al límite del gratis) | 0 € en fase 2 |
| Luz del portátil (BidePlus suma unos 3–5 W) | ~1,5 € | ~2 € |
| Google Drive, UptimeRobot, healthchecks.io, GitHub Actions | 0 € | 0 € |

Una vez: SAI pequeño para el router y la ONT (50–90 €) y cable Ethernet para el portátil (5–10 €). El coste
del dominio en DonDominio no consta en el repo.

Límites que aparecen en el repo:

- **Upstash, plan gratis**: 500.000 comandos al mes; el uso calculado es de 350.000–450.000, y solo el cron de cada
  minuto gasta unos 10.000 al día. Si se acaba el cupo, los avisos dejan de ir hasta el mes siguiente; de pago serían
  2–3 $/mes. Desde la fase 2, casa usa su propio Redis: la reserva no gasta comandos si no hay cambios, salvo un
  latido al día (`reserva:latido`) para que Upstash no archive la base gratis por falta de uso.
- **Topes de la app sobre el almacén**: 20.000 suscritos a incidencias y otros tantos a versión, 5.000 avisos de
  llegada pendientes, 20 por suscripción, y por IP y hora 120 altas de avisos de llegada y 300 guardados
  (`api/Services/Push.php`, `ArrivalAlerts.php`, `IncidentAlerts.php`, `UpdateAlerts.php`).
- **Vercel**: 250 MB por función, hasta 5 GB con `VERCEL_SUPPORT_LARGE_FUNCTIONS` (probado con 269 MB,
  `scripts/vercel-launcher.py`). La limpieza deja el despliegue actual, 2 anteriores y 3 previews «to save Vercel
  storage». Cuotas de tráfico o de funciones del plan Pro: no constan en el repo.
- **GitHub Actions**: gratis por ser público. Un trabajo dura como mucho 6 horas (la captura de GitHub encadena
  trabajos de 5 h y media), los `schedule` llegan con retraso (hasta 7 horas) o se saltan, y los registros caducan a
  los 90 días (`eta-historial.yml`).
- **Cloudflare**: plan gratis; los límites del plan gratis y de R2 no constan en el repo.
- **Casa**: PHP limitado a 4 núcleos y 3 GB, nginx a 2 núcleos y 256 MB; la captura a 4 GB y el recalibrado a 8 GB
  (los compose).

## 13. Estadísticas de uso

Bide+ mide visitas con **Vercel Web Analytics**, sin cookies: el script `/_vercel/insights/script.js` va en
`bideplus/api/Views/app.php`, la vista de cada app (`/?red=…`, líneas y paradas). La portada de `/`
(`api/Views/menu.php`), `/mapa`, `/estado` y `/pantalla/` no lo llevan, y la copia de prueba lo quita.

- Ese script solo existe en Vercel. En casa, nginx sirve uno vacío (`nginx/nginx.conf`) para que la página no pida un
  404 en cada visita. **Mientras `www` está en casa, Vercel Web Analytics deja de contar**; solo cuenta las horas en
  que sirve Vercel (fútbol, emergencias).
- **Cloudflare › Analytics** (de la zona): el tráfico de lo que pasa por el proxy. Está disponible ya, sin cambios.
- **Cloudflare Web Analytics** (gratis y sin cookies), con la inyección automática: Cloudflare mete su script en las
  páginas HTML que pasan por su proxy, así que cuenta todas las páginas (no solo las apps) mientras `www` está en casa,
  y nada con `www` en Vercel (DNS only). La CSP de `bideplus/vercel.json` (de donde sale también la de nginx) permite
  su script (`static.cloudflareinsights.com`) y su envío (`cloudflareinsights.com`), y el aviso legal lo nombra. Se
  activa en el panel de Cloudflare (Analytics & Logs › Web Analytics).
- **Google Search Console** e **IndexNow** dan datos de búsqueda, no de visitas (sección 1).

## 14. Aviso legal, privacidad y licencias

Bide+ es un proyecto personal sin ánimo de lucro, sin cuentas de usuario. Esta sección resume qué dice el aviso
legal, qué datos personales se tratan de verdad según el código, las licencias de los datos y del proyecto, y las
políticas de seguridad y accesibilidad.

### El aviso legal de la app

- Está en `bideplus/api/Views/legal.php`: un `dialog` (`#legal-panel`) que incluyen la portada y las apps. Se abre
  desde el enlace «Aviso legal y privacidad» (`app.legalNotice` en `bideplus/js/i18n.js`, en los cuatro idiomas) y
  desde la dirección `/#privacidad`, que usa el pie de Plusa. Está en los cuatro idiomas: cada párrafo lleva su clave
  `legal.*` de `bideplus/js/i18n.js`. El nombre del autor (`legal_name`) y el contacto (`author_url`) salen de
  `site.php`, y las apps y sus fuentes, de las fichas de las redes.
- Cita el artículo 18 de la Constitución, el RGPD, la LSSI-CE y la Ley 37/2007 de reutilización de la información
  del sector público.
- **Propiedad intelectual**: código, diseño e iconos con todos los derechos reservados (resumen de `LICENSE`, con la
  CC BY-NC-SA 4.0 de lo publicado antes del 4 de noviembre de 2026); los datos son de sus operadores; las marcas, de
  sus titulares; sin relación con ellos.
- **Responsable**: el nombre de `legal_name` (`bideplus/api/Config/site.php`), proyecto independiente. Las apps
  (`net.apps`, de `Networks::appList`) no tienen afiliación con los operadores ni con las administraciones.
- **Analíticas**: Cloudflare Web Analytics (con `www` en casa) y Vercel Web Analytics (con `www` en Vercel), sin
  cookies; los dos tratan las IPs de forma temporal como encargados.
- **Alojamiento y registros**: servidor propio a través de Cloudflare (DNS, proxy, caché y túnel) y Vercel de
  respaldo en París (UE); los dos, encargados. El registro de nginx (IP, fecha, recurso sin los parámetros de la
  dirección, respuesta y navegador) se rota solo, unos 30 MB por servicio. Copias cifradas en Google Drive, 30 días.
- **Cookies**: la app no pone ninguna, ni de terceros ni de rastreo; solo almacenamiento técnico en el dispositivo
  (`localStorage`, `sessionStorage`, `IndexedDB` y la caché), exento de aviso de consentimiento por el artículo 22.2
  de la LSSI.
- **Ubicación**: «Cerca de mí» la manda solo para buscar paradas, sin guardarla en el servidor ni en su registro.
- **Notificaciones**: qué se guarda y cuánto dura, aviso a aviso (llegada, incidencias, versiones nuevas y avisos
  generales), el límite por IP (resumen, 1 hora), a quién se mandó cada versión o aviso (resumen, 30 días) y la copia
  en Upstash cada 10 minutos para Vercel.
- **Modo sin conexión**: qué guarda el dispositivo y qué no funciona sin conexión.
- **Bases legales**: consentimiento (el permiso del navegador) para las notificaciones y la ubicación de «Cerca de
  mí», que se retira en Ajustes («Desactivar las notificaciones», «No usar mi ubicación») o en el navegador; interés
  legítimo para el registro técnico, el límite de altas por IP y las estadísticas sin cookies.
- **Transferencias internacionales**: Cloudflare, Vercel (funciones en París), Upstash y Google Drive (las copias, ya
  cifradas) como encargados según sus acuerdos de tratamiento de datos; fuera del Espacio Económico Europeo, cláusulas
  contractuales tipo o el Marco de Privacidad de Datos UE-EE. UU. No nombra regiones salvo la de Vercel: la de
  Upstash no consta (sección 2).
- **Derechos**: acceso, rectificación, supresión, oposición, limitación y portabilidad, por la web del autor
  (`author_url`, el mismo enlace del contacto). Como nada va unido a un nombre, el borrado rápido es en Ajustes:
  «Desactivar las notificaciones» borra las suscripciones del servidor y «Borrar mis datos de este móvil», además, lo
  del dispositivo (`js/settings.js`); las copias cifradas las guardan hasta que caducan (30 días). Reclamación ante la
  Agencia Española de Protección de Datos (aepd.es).
- **Fuentes de datos** (una línea por red, con su atribución y su aviso, de las fichas), **mapas** (OpenStreetMap,
  ODbL), **exención de responsabilidad** y **contacto**: la web del autor (`author_url`).

### Datos personales que se tratan, según el código

| Dato | Dónde | Cuánto tiempo | Fuente |
|---|---|---|---|
| IP del visitante | Cloudflare (proxy) y el registro de nginx en casa, con la ruta pedida sin la consulta (`?…`), la respuesta, el agente y el `CF-Ray`; PHP-FPM apunta solo `/api/index.php`, con la IP interna de nginx | Registros de Docker: 3 ficheros de 10 MB por contenedor | `nginx/nginx.conf`, `docker-compose.yml` |
| IP del visitante en Vercel | Registros y analíticas de Vercel | No consta | – |
| Resumen de la IP (sha256, 32 caracteres) | Almacén, `bide:push:rate:` | 1 hora | `api/Services/Push.php` |
| Suscripción push (dirección y claves del navegador) | Almacén | Mientras haya avisos activos | `api/Services/Push.php` |
| Avisos de llegada | Almacén | El de una vez, hasta mandarse, cancelarse o pasar el viaje (como tarde 1 hora tras la salida, o 3 horas si es más); el de «todos los días», 60 días renovables al mandarse | `api/Services/ArrivalAlerts.php` |
| Avisos de incidencias y de versión nueva | Almacén | 90 días sin renovar | `IncidentAlerts.php`, `UpdateAlerts.php` |
| A quién se mandó cada versión o aviso general (resumen de la suscripción) | Almacén | 30 días | `api/Services/Broadcast.php` |
| Copia de las suscripciones de versiones, avisos generales e incidencias | Upstash, para Vercel | Las mismas caducidades; se copia cada 10 minutos | `infra/serverplusa/bideplus/bin/almacen.php` |
| Ubicación de «Cerca de mí» | Va en la URL de `/api/nearby`, pero el registro de nginx en casa guarda la ruta sin la consulta, así que no queda; en el dispositivo, `sessionStorage` `bide-last-position` | La pestaña | `js/location-pref.js` |
| Favoritos, idioma, tema, avisos, ajustes sin conexión | `localStorage`, `IndexedDB` y la caché del *service worker*, en el dispositivo | En el dispositivo | `js/*.js`, `sw.js` |
| Mensajes del formulario de Info | No pasan por el servidor: abre el correo del usuario (`mailto:`) | – | `js/bide-info.js` |
| Copias de casa | `.env` y, en fase 2, el Redis (con las suscripciones), cifrados con age en Google Drive | 30 días | `bin/backup.sh` |

La app no pone cookies (no hay `document.cookie` ni `setcookie` en el código).

### Licencias y atribuciones de los datos

Cada red declara su atribución en su ficha (`attribution`, en los cuatro idiomas, `bideplus/api/Networks/*.php`), y
de ahí salen la app y la tabla del `README.md` (`scripts/build-readme.php`):

| Red | Atribución (castellano) |
|---|---|
| `bus` | Bizkaibus / Open Data Bizkaia (CC-BY 4.0) |
| `metro` | Metro Bilbao / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0): horario y tiempo real |
| `euskotren` | Euskotren / Open Data Euskadi (CC-BY 4.0) |
| `tranvia-bilbao`, `tranvia-vitoria` | Euskotren (Tranvía Bilbao / Tranvía Vitoria) / Open Data Euskadi (CC-BY 4.0) |
| `renfe` | Renfe Cercanías / data.renfe.com (CC-BY 4.0) |
| `renfe-ld` | Renfe, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0) |
| `bilbobus` | Bilbobus / Consorcio de Transportes de Bizkaia (data.ctb.eus, CC-BY 4.0) |
| `lurraldebus` | Lurraldebus / Diputación Foral de Gipuzkoa, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0) |
| `alavabus` | Álavabus / Diputación Foral de Álava, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0) |
| `tuvisa` | Tuvisa / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0) |
| `dbus` | Dbus / Open Data Euskadi, vía Moveuskadi (CC-BY 4.0) |
| `launion` | Autobuses La Unión, vía Moveuskadi (Open Data Euskadi, CC-BY 4.0) |
| `sncf` | SNCF, vía transport.data.gouv.fr (Open Database License, ODbL 1.0) |
| `txiktxak` | Syndicat des Mobilités Pays Basque-Adour, vía transport.data.gouv.fr (ODbL 1.0) |
| `villavesas` | Mancomunidad de la Comarca de Pamplona (TCC), vía el Punto de Acceso Nacional de Transporte Multimodal (Licencia de datos abiertos del Ministerio de Transportes y Movilidad Sostenible) |

- **OpenStreetMap**: el mapa en vivo usa sus teselas con «© OpenStreetMap contributors» (enlace en el aviso legal), y
  sus datos sirven para la zona o el barrio de las paradas (Nominatim), el mapa base de Euskal Herria y las tablas de andar
  del planificador. El aviso legal nombra su licencia (ODbL).
- Una red nueva saca su licencia con `scripts/new-network.php` (data.gouv.fr, NAP, `feed_info.txt` o `agency.txt`) o
  la pide; ver [DATOS.md](DATOS.md).

### La licencia del proyecto

- `LICENSE` (raíz): todos los derechos reservados, con permisos. Cualquiera puede ver, ejecutar en su equipo, estudiar
  y citar el código sin fines comerciales; universidades y centros de investigación, estudiarlo y usarlo en docencia.
  Necesita permiso escrito: uso comercial, uso por organizaciones, publicar un servicio basado en él, distribuir copias
  y usar el nombre «Bide+», sus logos o `bideplus.eus`. Lo publicado antes del 4 de noviembre de 2026 iba con CC
  BY-NC-SA 4.0.
- Contribuciones: quien envía una concede al autor una licencia perpetua, gratuita e irrevocable (punto 3 de `LICENSE`
  y `CONTRIBUTING.md`).
- El motor (`bideplus-engine`) tiene todos los derechos reservados (`.github/workflows/pace-capture.yml`).
- `bideplus/LICENSE` (el que se sirve en `/LICENSE`) es un aviso corto que remite al `LICENSE` de la raíz.

### Seguridad (`SECURITY.md`)

- Solo se mantiene `master` desplegada en `https://www.bideplus.eus`.
- Informar sin issue pública: pestaña *Security › Report a vulnerability* del repositorio o, si no se puede, por la
  web del autor. Respuesta en unos 7 días; no publicar detalles hasta el arreglo o 90 días.
- Dentro del alcance: la web, la API, el código y los flujos. Fuera: los servicios de los operadores y portales,
  Vercel y GitHub como plataformas, denegación de servicio y *spam*.
- `bideplus/.well-known/security.txt` apunta a lo mismo y **caduca el 2027-10-01** (`Expires`).

### Accesibilidad (`ACCESSIBILITY.md`)

- Última revisión: 1 de octubre de 2026. Objetivo WCAG 2.2 AA, sin auditoría formal y sin declarar conformidad.
- Limitaciones conocidas: contraste del verde de Tranvía Bilbao+ (2,5:1) y Tranvía Vitoria+ (2,8:1), sin modo
  oscuro, el mapa en vivo no es para lector de pantalla, notificaciones sin probar con tecnologías de apoyo.
- Barreras: la plantilla de issue `accessibility.yml` o la web del autor; respuesta en unos 7 días.

## 15. Si pierdo el acceso a…

Bide+ depende de varias cuentas (sección 1). Qué pasa si pierdes una y qué hacer primero.

| Si pierdo… | Qué pasa | Qué hago |
|---|---|---|
| Cloudflare | No puedo mover `www`, ni tocar el túnel, la caché o R2. La web sigue donde esté mientras nada falle | Recuperar la cuenta con los códigos de recuperación. Mientras tanto, nada se puede arreglar en DNS: si casa cae, la web cae |
| Vercel | Sin reserva; el despliegue de la noche falla y casa tampoco recibe versión nueva (el paquete sale después de desplegar en Vercel) | Recuperar la cuenta. Casa sigue sirviendo la última versión. Si no vuelve, hay que cambiar el flujo para que el paquete de casa no dependa de Vercel ([FLUJOS.md](FLUJOS.md)) |
| GitHub | Sin código, flujos, releases ni avisos; el motor privado inaccesible | Recuperar la cuenta. Casa sigue con su versión y su copia del motor (`/srv/apps/bideplus-trabajos`) |
| Upstash | Sin avisos ni notificaciones en Vercel (y en casa en fase 1). Si las claves VAPID solo estaban en el almacén, las suscripciones se pierden | En fase 2, casa tiene su Redis y las copias. En fase 1, no hay copia de Upstash en el repo |
| Tailscale | Sin SSH desde fuera; si cae el split DNS, el vigía puede no volver a casa | Entrar en casa en persona. Las emergencias de DNS se hacen desde Cloudflare, sin SSH |
| UptimeRobot o healthchecks.io | Nadie avisa de caídas | Volver a crear los monitores (sección 2) |
| Google Drive | Sin copias nuevas ni viejas | Otro remoto de rclone en `BACKUP_REMOTO` (también en Plusa) |
| La clave privada de age | Las copias no se pueden abrir | Si queda el portátil, nueva pareja de claves y la pública en `BACKUP_AGE_RECIPIENT` (y en Plusa) |
| `casa-age.key` (la de la segunda vía) | Si R2 no responde, casa no puede abrir la copia de GitHub | Otra pareja en el servidor y la pública en `CASA_AGE_RECIPIENT` (sección 8) |
| DonDominio | No puedo renovar ni cambiar los servidores DNS; si caduca, cae todo | Recuperar la cuenta antes de la fecha de caducidad. Renovación automática siempre puesta |
| El cron externo | Sin avisos ni registro de pasos; la reconstrucción y la vigilancia siguen con los `schedule` de GitHub | Otro servicio de cron con `BIDE_CRON_SECRET` y un token nuevo de `repository_dispatch` (sección 8) |
| NAP | Villavesas sin reconstruir; Bizkaibus por su respaldo | Nueva clave en el NAP y en `NAP_API_KEY` (GitHub y casa) |
| El portátil | Casa cae | `EMERGENCIAS.md`, partes A y F: `www` a Vercel desde el móvil y montar casa en otra máquina con la copia |
| La conexión de casa (Euskaltel) | Casa cae y el vigía cae con ella | `www` a Vercel desde el móvil (`EMERGENCIAS.md`, parte A) |
| El móvil con el segundo factor | Sin entrar en las cuentas | Los códigos de recuperación guardados fuera (lista de la sección 16) |

## 16. Lista para guardar fuera del portátil

Bide+ lo lleva una sola persona. Imprime o guarda esta lista fuera del portátil (gestor de contraseñas, papel, USB).

- [ ] Segundo factor activado en Cloudflare, Vercel, GitHub, Upstash, Tailscale, UptimeRobot, healthchecks.io,
  Google, DonDominio, NAP y el servicio de cron externo.
- [ ] Códigos de recuperación de cada una, fuera del portátil y fuera del móvil.
- [ ] La clave **privada** de age de las copias, en dos sitios fuera del portátil.
- [ ] DonDominio: renovación automática de `bideplus.eus` puesta y tarjeta en vigor.
- [ ] BIOS del portátil: encender al volver la corriente («Restore on AC power loss: Power On» o parecida).
- [ ] Apuntado qué servicio de cron externo se usa, con qué URL y a qué horas lanza `rebuild-schedule` y
  `live-health`.
- [ ] Fechas de caducidad de los tokens: `serverplusa-trabajos` (1 año), el del cron externo, `ENGINE_REPO_TOKEN` y
  `VERCEL_TOKEN`.
- [ ] Copia de `BIDE_CRON_SECRET` y, si están en variables, de `VAPID_PUBLIC_KEY` y `VAPID_PRIVATE_KEY` (las
  «Sensitive» de Vercel no se pueden volver a leer).
- [ ] El destino de Vercel para `www`: `f1b49ffefd2929f8.vercel-dns-017.com`, nube gris.
- [ ] El split DNS de `bideplus.eus` en el panel de Tailscale sigue puesto.
- [ ] `bideplus/.well-known/security.txt` renovado antes del 2027-10-01.
- [ ] SAI para el router y la ONT, y el portátil por cable.

## 17. Lo que no consta o no cuadra

Bide+ tiene algunas cosas que el repo no aclara o que se contradicen. Están aquí para revisarlas.

- `.github/workflows/rebuild-schedule-gasolinera.yml` construye `gasolinera+/`, que no existe en este repo, cada día
  a las 03:00 UTC, con `VERCEL_PROJECT_ID`. No consta si está desactivado en GitHub.
- `trabajos/captura.sh` lee `DISCO_AVISO` y `GTFS_HORA` «del .env», pero `docker-compose.trabajos.yml` no se las
  pasa: solo valen sus valores por defecto.
- `.well-known/assetlinks.json` en la raíz del repo (una app Android `app.vercel.bizkaibus_renewed.twa`) está fuera
  de `bideplus/`; no consta si se sirve ni si esa app existe.
- `bideplus/scripts/vercel-launcher.py` remite a «Tamaño de la función» en el manual de operación, que no está en
  este repo.
- No constan: qué variables tiene hoy el proyecto de Vercel; si Upstash va por la integración de Vercel; el tipo y
  la caducidad de
  `ENGINE_REPO_TOKEN`; el coste del dominio.
