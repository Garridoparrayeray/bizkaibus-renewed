# Recetas: las tareas habituales, paso a paso

Cada receta se puede seguir sola. Lo que va en el servidor de casa se hace por SSH (Tailscale) como root, dentro de
`/srv/infra/bideplus`. Lo que va en el repositorio se hace en un clon de `garridoparrayeray/bizkaibus-renewed`. Para
entender por qué funciona así cada cosa: [PIEZAS.md](PIEZAS.md), [FLUJOS.md](FLUJOS.md), [DATOS.md](DATOS.md),
[CASA.md](CASA.md) y [CUENTAS.md](CUENTAS.md). Si algo está caído, la receta es
[EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md).

## 1. Publicar un cambio en la app

BidePlus se publica desde `master`. Un mismo flujo («Rebuild schedule data», `.github/workflows/rebuild-schedule.yml`)
despliega en Vercel y sube el paquete de casa a R2 (y, cifrado, a la release «casa» de GitHub); el servidor de casa lo
pone solo en menos de 5 minutos, también un día de partido con R2 bloqueado (receta 18).

1. Haz el cambio en una rama a partir de `master`.
2. Pasa las pruebas rápidas, desde `bideplus`:

   ```bash
   python3 tests/run-all.py --rapido
   ```

   Sin `--rapido` pasa también las de navegador (hace falta Chromium o Playwright).
3. Sube la rama y abre un PR contra `master`. El flujo «Tests» corre solo si el PR toca `bideplus/**`.
4. Con «Tests» en verde, fusiona el PR. Al llegar a `master`, «Rebuild schedule data» despliega.
5. Comprueba la versión que sirve `www` (receta 3). Casa la pone hasta 5 minutos después de que acabe el flujo.

Un cambio que solo toca `infra/`, `docs/` u otros archivos fuera de `bideplus/` no despliega nada: es lo esperado.

## 2. Probarlo antes en la copia de prueba

La rama `prueba` se despliega sola en <https://bideplusmiamor.vercel.app> con el flujo «Desplegar la prueba»
(`.github/workflows/deploy-prueba.yml`). No toca producción, ni las releases, ni casa.

```bash
git push origin HEAD:prueba --force-with-lease
```

`--force-with-lease` porque `prueba` se suele pisar con la rama que se quiere probar; si alguien más la usa, mira antes
qué tiene. La prueba no sale en los buscadores, no manda notificaciones y no tiene cron. Detalle en
[FLUJOS.md](FLUJOS.md).

## 3. Saber qué versión sirve cada sitio

La versión de las novedades (el número de «Novedades», que sube con cada novedad):

```bash
curl -s https://www.bideplus.eus/api/app/version
```

La versión exacta (número, fecha y commit corto) sale en la portada, en Ajustes:

```bash
curl -s https://www.bideplus.eus/ | grep -o '[0-9]\{2,3\} · [0-9/]* · [0-9a-f]\{7\}' | head -1
```

Quién sirve `www` ahora (casa = `server: cloudflare` sin `x-vercel-id`):

```bash
curl -sI https://www.bideplus.eus/ | grep -iE '^(server|x-vercel-id)'
```

En casa, qué versión hay puesta y de dónde vino (R2 o GitHub), por qué vía fue la última pasada, cuáles hay
descargadas y si hay alguna retenida:

```bash
./bin/deploy.sh estado
```

## 4. Una versión nueva rompe algo

1. **En casa, vuelve a la anterior y retén la mala** (el temporizador no la vuelve a poner, ni tampoco la versión
   de la noche siguiente con el mismo código; si la anterior es del mismo código, solo retiene esa versión):

   ```bash
   ./bin/deploy.sh atras
   ```

   Si la anterior también está mal, repítelo: las retenciones se suman. `./bin/deploy.sh estado` las enseña.

2. **En GitHub, revierte el cambio** (en el PR fusionado, «Revert», y fusiona ese PR). El flujo despliega la versión
   arreglada en los dos sitios. Vercel tiene también el flujo «Rollback production»
   (`.github/workflows/rollback-production.yml`) para volver a un despliegue anterior sin esperar ([FLUJOS.md](FLUJOS.md)).
3. Una versión de un commit nuevo (el revert) se pone sola, sin tocar nada. Si en cambio el arreglo fue en los
   datos (la noche siguiente, el mismo código), suelta las retenciones:

   ```bash
   ./bin/deploy.sh reanudar
   ```

Si la versión nueva no pasa las pruebas de humo al ponerla, `deploy.sh` ya vuelve solo a la anterior, la retiene y
sale con error: no hace falta el paso 1.

## 5. Publicar una novedad y el aviso «Bide+ se ha actualizado»

Las novedades están en `bideplus/api/Services/Changelog.php` (la primera de la lista es la versión) y sus textos en
`bideplus/js/i18n.js`, en los cuatro idiomas (claves `changelog.<número>…`). Cuando la versión sube, el cron de cada
minuto (`/api/live/record`) manda una notificación por versión a cada móvil suscrito, que abre Ajustes
(`bideplus/api/Services/UpdateAlerts.php`).

1. Añade la novedad arriba en `Changelog.php` y sus textos en `i18n.js`.
2. Pasa las pruebas y fusiona como en la receta 1.
3. En cuanto el sitio que sirve `www` tenga la versión nueva, sale el aviso en el minuto siguiente.

Si quieres que una mejora salga sin aviso, no subas el número de la novedad. Para separar el código de la novedad
(el código hoy, el aviso otro día), fusiona primero el código y después un PR que solo toque esos dos archivos.

## 6. Poner un aviso arriba de la app (huelga, obras, cortes)

GitHub › Actions › «Aviso a los usuarios» › Run workflow (también desde la app de GitHub del móvil). Pide el texto en
castellano (obligatorio, 400 caracteres como mucho), los otros idiomas (opcionales), un enlace y hasta cuándo se ve.
Con «notificar», el cron de cada minuto manda también una notificación, una sola vez. Para quitarlo, el mismo flujo
con la opción de quitar. Lo guarda en la release pública «avisos» y la app lo lee por `/api/notice`, con un minuto de
caché. Detalle en [FLUJOS.md](FLUJOS.md).

## 7. Un festivo o un día de huelga

No hay una lista de fechas que tocar a mano; las dos cosas salen solas:

- **Festivos:** cada noche se baja el calendario laboral oficial del Gobierno Vasco (toda Euskadi, el territorio y el
  municipio). `bideplus/api/Config/holidays.php` solo dice de dónde se baja y cómo leerlo, y cada red elige el suyo en
  su ficha (`gtfs.holidays`). Un festivo nuevo del calendario oficial entra en la reconstrucción de la noche siguiente.
- **Huelgas y servicio reducido:** la app lee los avisos de cada operador buscando palabras como «huelga» o «servicios
  mínimos» (`bideplus/api/Config/reduced-service.php`) y, en las redes con un directo fiable, mira si faltan viajes.

Si un operador no lo avisa y quieres que la gente lo sepa, pon un aviso arriba de la app (receta 6). Todo explicado en
[DATOS.md](DATOS.md), sección 6.

## 8. Añadir una red

Desde `bideplus`, con la dirección de su GTFS:

```bash
php scripts/new-network.php --gtfs=https://…/gtfs.zip
```

Pregunta lo que no saca del GTFS, escribe la ficha en los cuatro idiomas, dibuja iconos provisionales, construye y
valida. Tras retocar la ficha o los iconos:

```bash
php scripts/new-network.php --rehacer=<red>
```

Todo el procedimiento, con los feeds del directo y lo que no hay que tocar, está en `CONTRIBUTING.md` («Añadir una
red») y en [DATOS.md](DATOS.md).

## 9. Pasar `www` a Vercel y traerla de vuelta

Con Redis en casa (fase 2), Vercel usa Upstash: antes de mandarle la gente, una última copia de casa a Upstash.
Mientras sirve él, la reserva de cada 10 minutos se para sola. A Vercel (el vigía no la traerá de vuelta, porque la
has puesto tú):

```bash
docker compose run --rm almacen reserva
```

```bash
./bin/cambio.sh vercel
```

De vuelta a casa, fuera de una franja de bloqueos del fútbol y con las pruebas en verde:

```bash
./bin/smoke.sh https://casa.bideplus.eus
```

Lo que Vercel escribió en Upstash mientras servía él, sumado a casa (no pisa nada; se puede repetir):

```bash
docker compose run --rm almacen copiar
```

```bash
./bin/cambio.sh casa
```

Unos minutos después de volver aún llega gente a Vercel (lo que tardan en caducar las respuestas DNS): repite
`docker compose run --rm almacen copiar` a los 10 minutos. Cuando lo hace el vigía, todo esto lo hace él solo.

Dónde está ahora:

```bash
./bin/cambio.sh estado
```

Sin el servidor (desde el móvil): Cloudflare › `bideplus.eus` › DNS › Records › `www` › Edit. Para Vercel, Target
`f1b49ffefd2929f8.vercel-dns-017.com` y la nube en gris. Vercel tendrá lo que copió la última reserva (como mucho 10
minutos antes). Para volver a casa, mejor desde el servidor con los pasos de arriba, porque `cambio.sh casa` deja la
ruta del túnel bien puesta.

## 10. Reiniciar el portátil (o actualizar Debian) sin que se note

1. Manda la gente a Vercel, con una última reserva (receta 9):

   ```bash
   docker compose run --rm almacen reserva
   ```

   ```bash
   ./bin/cambio.sh vercel
   ```

2. Actualiza y reinicia:

   ```bash
   apt update && apt full-upgrade -y
   ```

   ```bash
   reboot
   ```

3. Al volver, comprueba los contenedores y los temporizadores:

   ```bash
   cd /srv/infra/bideplus && docker compose ps && systemctl list-timers 'bideplus-*'
   ```

   Tienen que estar `web`, `app`, `tunnel`, `redis` y `srh`. La reserva arranca a los 5 minutos, pero no copia nada
   mientras `www` vaya a Vercel.

4. Las pruebas por Cloudflare y, si salen bien, lo de Upstash a casa y de vuelta:

   ```bash
   ./bin/smoke.sh https://casa.bideplus.eus
   ```

   ```bash
   docker compose run --rm almacen copiar
   ```

   ```bash
   ./bin/cambio.sh casa
   ```

Plusa vive en el mismo portátil: un reinicio también lo para unos minutos.

## 11. Actualizar la infraestructura de casa

`/srv/infra/bideplus` es un enlace a un clon del repositorio (`/srv/infra/bideplus-src`). Cuando un cambio en
`infra/serverplusa/bideplus` llega a `master`:

```bash
cd /srv/infra/bideplus-src && git pull
```

Si ha cambiado `docker-compose.yml`, aplica:

```bash
cd /srv/infra/bideplus && docker compose up -d
```

Si han cambiado unidades de `systemd/`, cópialas y recarga como dice [CASA.md](CASA.md). Los scripts de `bin/` se usan
tal cual en la siguiente pasada; no hay nada que reiniciar.

## 12. Cambiar el modo del vigía con el fútbol

En `/srv/infra/bideplus/.env`, la línea `VIGIA_FUTBOL=`:

- vacía o `franja`: con cualquier bloqueo en marcha en algún operador, `www` va a Vercel (lo seguro);
- `ip`: solo si bloquean las IPs de `bideplus.eus` (menos horas en Vercel, algo más de riesgo);
- `no`: solo lo que se ve desde casa.

Se aplica en la siguiente pasada (2 minutos). Para comprobarlo:

```bash
./bin/vigia.sh estado
```

## 13. Que el cron de cada minuto llegue a casa

El cron es una tarea de cron-job.org. En console.cron-job.org › Cronjobs › la tarea de BidePlus › Edit:

1. La URL tiene que ser exactamente `https://www.bideplus.eus/api/live/record`. Ni `bideplus.eus` sin `www` (Vercel
   contesta 308 y cron-job.org no lo sigue) ni una dirección `…vercel.app`.
2. La clave (`BIDE_CRON_SECRET`) va como estaba; no la cambies aquí sin cambiarla también en Vercel y en el `.env` de
   casa ([CUENTAS.md](CUENTAS.md)). Hoy va en la URL (`?key=`); lo previsto es pasarla a la cabecera
   `Authorization: Bearer …` (pestaña ADVANCED de la tarea) al cambiarla, para que no quede en el log de nginx.
3. En History, las ejecuciones tienen que dar `200`.

Con Redis en casa (fase 2) esto no es opcional: si el cron llama a Vercel, graba en Upstash y casa no se entera (sin
avisos de llegada ni de incidencias, y «Vigilar el directo» en rojo por el cron). Desde fuera:

```bash
curl -s https://www.bideplus.eus/api/status | jq '{cronSeconds, cronEverySeconds}'
```

Con `www` en casa, `cronSeconds` entre 0 y 600 es lo normal (el latido se escribe cada 600 s); por encima de 1200, el
cron no llega a casa.

En casa, debe salir una línea por minuto:

```bash
docker compose logs --since 5m web | grep 'live/record'
```

## 14. Comprobar las copias

La copia corre cada noche a las 03:45 y guarda 30 días en Google Drive, cifrada con age: el `.env`, `rclone.conf` y,
desde la fase 2, el volcado de Redis (`redis-dump.rdb`, con las suscripciones). Aparte sube, sin cifrar y solo lo
nuevo, el historial de los trabajos si lo hay. Con `BACKUP_PING_URL`, healthchecks.io avisa si falla o no corre.
Para lanzarla a mano:

```bash
systemctl start bideplus-backup.service && journalctl -u bideplus-backup -n 20
```

Probar que se puede abrir (con la clave privada de age, que no vive en el servidor) y restaurar: [CASA.md](CASA.md),
sección 19, y la parte F de EMERGENCIAS.md. Redis se restaura con `./bin/restaurar-redis.sh <redis-dump.rdb>`: dejar
el fichero en su carpeta no vale (con el AOF puesto, Redis lo ignora).

## 15. Mirar cuánta gente entra

Ahora: Cloudflare › `bideplus.eus` › Analytics & Logs › HTTP Traffic. Las estadísticas de Vercel ya solo cuentan las
horas en que sirve Vercel. Todo explicado en [VIGILANCIA.md](VIGILANCIA.md), sección 6.

## 16. El dominio

`bideplus.eus` está en DonDominio. La renovación automática tiene que estar puesta y la tarjeta al día: si el dominio
caduca, no queda nada. Los nameservers están en Cloudflare; no se cambian en DonDominio salvo para salir de
Cloudflare.

## 17. El almacén: Redis en casa y la reserva en Upstash

Desde la fase 2 (6-12-2026), la app de casa guarda las suscripciones, los avisos pendientes y el latido del cron en
el Redis de casa (servicios `redis` y `srh`), y cada 10 minutos `bideplus-reserva.timer` (`bin/reserva.sh`) copia a
Upstash lo que Vercel necesitaría; mientras `www` va a Vercel, no copia nada. Con `RESERVA_PING_URL`, healthchecks.io
avisa si falla o deja de correr. Todo explicado en [CASA.md](CASA.md), secciones 11 y 20.

Qué almacén usa la app (una palabra, ningún secreto):

```bash
docker compose exec app sh -c 'case "$UPSTASH_REDIS_REST_URL" in http://srh:80) echo "app: CASA";; *) echo "app: UPSTASH";; esac'
```

Cuántas claves hay a cada lado:

```bash
docker compose run --rm almacen contar
```

La última reserva y si ha fallado:

```bash
journalctl -u bideplus-reserva -n 5 --no-pager
```

Una reserva ahora (casa → Upstash, solo lo cambiado):

```bash
systemctl start bideplus-reserva.service
```

Sumar a casa lo de Upstash (tras una temporada en Vercel; no pisa ni borra nada):

```bash
docker compose run --rm almacen copiar
```

Redis perdido o estropeado: lo más rápido es `almacen copiar` desde Upstash (lo que necesita Vercel, como mucho 10
minutos atrás); lo más completo, el `redis-dump.rdb` de la copia de anoche con `./bin/restaurar-redis.sh`
([CASA.md](CASA.md), sección 19).

Volver a Upstash del todo, o repetir la fase 2 en otra máquina: [CASA.md](CASA.md), sección 20.

## 18. Que las versiones lleguen a casa aunque R2 esté bloqueado

Los días de partido, los bloqueos de LaLiga tiran las IPs de Cloudflare, y R2 es Cloudflare. Por eso cada despliegue
deja también el paquete de casa, cifrado con age, en la release «casa» de GitHub, y `deploy.sh` lo baja de ahí cuando
no llega a R2. Solo lo abre la clave privada del servidor. Todo explicado en [CASA.md](CASA.md), sección 4.

**Ponerla en marcha (una vez).** En el servidor, la pareja de claves (no pisa una que ya exista):

```bash
age-keygen -o /srv/infra/bideplus/casa-age.key && chmod 600 /srv/infra/bideplus/casa-age.key
```

La clave pública, para GitHub:

```bash
age-keygen -y /srv/infra/bideplus/casa-age.key
```

En GitHub, en `bizkaibus-renewed`: Settings › Secrets and variables › Actions › pestaña **Variables** › New repository
variable. Nombre `CASA_AGE_RECIPIENT`; valor, la línea `age1…` que acaba de salir. Es una variable, no un secreto: la
clave pública no es secreta. Nunca pegues la línea `AGE-SECRET-KEY-…` del fichero: esa es la privada.

**Comprobarla.** En el servidor:

```bash
./bin/check-env.sh && ./bin/deploy.sh estado
```

`check-env.sh` tiene que decir «bien  la clave … está, con permisos 600», y `deploy.sh estado`, «GitHub: segunda vía
lista». Tras el siguiente despliegue, el resumen de «Rebuild schedule data» dice «Copia cifrada del paquete de casa en
la release «casa»: …». Un día de partido, `deploy.sh estado` enseña «R2: sin responder desde …» y la versión llega
«(de GitHub)».

**La clave privada**, `casa-age.key`, no sale del servidor (abre paquetes que están en una release pública y llevan el
motor) y no va en la copia de cada noche. Si se pierde, o en una máquina nueva, se hace otra igual (borrando antes la
vieja) y se cambia la variable `CASA_AGE_RECIPIENT`: el despliegue siguiente va ya cifrado para la nueva.

