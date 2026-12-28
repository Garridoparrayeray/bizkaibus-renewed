# CASA: BidePlus en el servidor de casa

Manual del día a día de BidePlus (`www.bideplus.eus`) en `serverplusa`, el portátil de casa: qué corre, cada guion y
cada temporizador, cómo actualizar, qué mirar cada día, las copias, la fase 2 (Redis en casa), el fútbol y qué hacer
cuando algo falla. Todo sale de `infra/serverplusa/` y del estado del servidor a 6 de diciembre de 2026.

- Caídas: [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md). Es la referencia de emergencias; aquí no se repite.
- La mudanza del 6 de diciembre de 2026 (histórico, paso a paso): [DOMINGO.md](../infra/serverplusa/DOMINGO.md).
- El porqué del montaje y lo que cuesta: [README.md](../infra/serverplusa/README.md).
- El resto del manual: [PIEZAS.md](PIEZAS.md) (cada pieza), [DATOS.md](DATOS.md) (bases y almacén),
  [FLUJOS.md](FLUJOS.md) (flujos de GitHub), [CUENTAS.md](CUENTAS.md) (cada clave y variable, y dónde vive) y
  [VIGILANCIA.md](VIGILANCIA.md) (monitores y avisos).

Convenciones: las órdenes van por SSH en el servidor, como root y desde `/srv/infra/bideplus`, salvo que se diga otra
cosa. Con un usuario normal, pon `sudo` delante. Las variables se nombran, nunca se escriben sus valores: no pegues un
valor de `.env` en un chat ni en git (el repositorio es público).

## 1. Qué corre en casa y dónde

BidePlus se sirve desde `serverplusa` (Debian con Docker, conectado por Euskaltel) a través de Cloudflare y un túnel.
Vercel es la reserva caliente: tiene la misma versión y volver a él es cambiar el registro DNS de `www`
(`bin/cambio.sh vercel`). En el mismo portátil corre Plusa (`plusa.es`), en su propio proyecto de compose
(`/srv/infra/plusa`), con su red y su túnel: nada de este manual lo toca.

### Estado a 6 de diciembre de 2026

| Pieza | Estado |
|---|---|
| `www.bideplus.eus` | servido desde casa (Cloudflare con nube naranja + túnel `serverplusa-bideplus`) |
| Vercel | reserva; sigue recibiendo cada despliegue nocturno |
| `bideplus.eus` (sin www) | en Vercel, que redirige a `www` (DOMINGO.md, bloque 7) |
| Despliegue | automático, `bideplus-deploy.timer` cada 5 minutos |
| Vigía | `bideplus-vigia.timer` cada 2 minutos, con `VIGIA_FUTBOL=ip` en `.env` (lo normal sin valor es `franja`) |
| Vigía externo | el Worker `bideplus-vigia-externo` de Cloudflare, cada minuto: si casa no responde desde fuera, `www` a Vercel (`infra/cloudflare/vigia-externo`) |
| Red del portátil | `red-vigilante.timer` cada minuto: si deja de llegar al router o a internet, reconecta la red (`infra/serverplusa/host/red-vigilante.sh`; instalarlo y mirarlo, al final de la sección 12) |
| GTFS bajados en casa | `bideplus-gtfs-casa.timer` a las 00:50 y 12:50: baja los GTFS que solo se sirven a España (el de Navarra) y, si cambian, los sube a la release «gtfs-casa» (`bin/gtfs-casa.sh`) |
| Vigilancia del directo | `bideplus-vigilancia.timer` cada hora de 07:23 a 23:23: pide a GitHub `live-health.yml` (`bin/vigilancia.sh`), porque los `schedule` de GitHub se saltan |
| Almacén (Redis) | en casa desde la tarde del 6-12-2026 (fase 2: `redis` + `srh`). Upstash queda como reserva para Vercel, con `bideplus-reserva.timer` cada 10 minutos (sección 20) |
| Trabajos (`docker-compose.trabajos.yml`) | apagados hasta encenderlos con un token de GitHub (sección 21) |
| Copias | cada día a las 03:45, cifradas con age y subidas con rclone a Google Drive, 30 días |
| DNS del servidor | `/etc/resolv.conf` lo gestiona Tailscale (MagicDNS); `bideplus.eus` se resuelve con un nameserver de Cloudflare (split DNS en Tailscale › DNS); `resolvectl` no está instalado |
| Consumo | `app` en reposo: ~0,01 % de CPU y ~37 MiB, con límite de 7 CPU y 3 GiB |

### El camino de una visita

```
visitante ─> Cloudflare (DNS, HTTPS, caché) ─túnel─> cloudflared (tunnel) ─> nginx (web) ─> PHP-FPM (app) ─> SQLite
```

`casa.bideplus.eus` es la dirección de pruebas: entra por el mismo túnel hasta `http://web:80` y tiene las mismas IPs
de Cloudflare que `www`. `cambio.sh` y `vigia.sh` la usan para probar casa; no se borra. Nada se construye en casa:
GitHub reconstruye cada noche, despliega en Vercel y sube un paquete a un bucket privado de R2; casa lo baja. El
mismo paquete, cifrado, va a la release «casa» de GitHub: la segunda vía, para cuando casa no llega a R2 (sección 4).

### Carpetas y ficheros en el servidor

| Ruta | Qué es |
|---|---|
| `/srv/infra/bideplus-src` | clon parcial (sparse) de este repositorio, con `infra/serverplusa` y `.github/scripts` |
| `/srv/infra/bideplus` | enlace a `/srv/infra/bideplus-src/infra/serverplusa/bideplus`: compose, guiones y configuración |
| `/srv/infra/bideplus/.env` | claves y ajustes (dueño root, permisos 600). Nunca en git. Nombres en `.env.example` |
| `/srv/infra/bideplus/casa-age.key` | clave privada de age de la segunda vía del despliegue (dueño root, permisos 600). Nunca en git ni en la copia: se rehace (sección 4) |
| `/srv/apps/bideplus/releases/<versión>/` | cada versión: `app/` (la web), `casa/` (`nginx-http.conf`, `nginx-server.conf`, `version.json`) y `bajada` (de dónde se bajó: R2 o GitHub) |
| `/srv/apps/bideplus/current` | enlace relativo a `releases/<versión>`: la versión servida |
| `/srv/apps/bideplus/retenida` | si existe, la versión que el despliegue no debe volver a poner |
| `/srv/apps/bideplus/ultima-pasada` | lo que hizo la última pasada del temporizador y por qué vía (lo enseña `deploy.sh estado`) |
| `/srv/apps/bideplus/.r2-sin-respuesta` | si existe, R2 no responde desde la hora del fichero |
| `/srv/apps/bideplus/.deploy.lock` | cerrojo de `deploy.sh` |
| `/var/lib/bideplus-vigia/` | estado del vigía (sección 7) |
| `/root/.config/rclone/rclone.conf` | remotos de rclone: `r2casa` (R2, token de solo lectura) y el de las copias |
| `/etc/systemd/system/bideplus-*` | copias de `systemd/` (se copian, no se enlazan: tras cambiarlas en git hay que volver a copiarlas) |
| `/srv/data/bideplus-redis/` | fase 2: datos de Redis (AOF y `dump.rdb`) |
| `/srv/data/bideplus-reserva/reserva.json` | fase 2: lo último que la reserva mandó a Upstash |
| `/srv/apps/bideplus-trabajos/` | trabajos: copia de la app (rama master) con el motor (rama main) en `bideplus/engine` |
| `/srv/data/bideplus-historial/` | trabajos: capturas, acumulados y recalibrados |

Las versiones se llaman `AAAAMMDD-HHMMSS-<7 primeras cifras del commit>`, con fecha y hora UTC del empaquetado
(`.github/scripts/paquete-casa.sh`).

### Los servicios de `docker-compose.yml` (proyecto `bideplus`)

| Servicio | Imagen | Para qué | Reinicio | Puertos | Volúmenes | Límites | Salud |
|---|---|---|---|---|---|---|---|
| `web` | `nginx:1.30-alpine` | ficheros de la app y rutas de `vercel.json` | `unless-stopped` | `127.0.0.1:8090→80` | `/srv/apps/bideplus` (ro), `./nginx` → `/etc/nginx/bideplus` (ro) | 2 CPU, 256 MB | `wget` a `/nginx-salud` |
| `app` | `bideplus-php:8.3` (construida de `php/`) | PHP-FPM con la app | `unless-stopped` | ninguno (9000 solo en la red de Docker) | `/srv/apps/bideplus` (ro), `/tmp` en memoria (1 GB) | 7 CPU, 3 GB | `cgi-fcgi` a `/ping` → `pong` |
| `tunnel` | `cloudflare/cloudflared:2026.12.0` | el túnel de BidePlus | `unless-stopped` | ninguno (sale hacia Cloudflare) | — | 1 CPU, 256 MB | sin comprobación |
| `redis` (perfil `redis`) | `redis:7.4-alpine` | fase 2: almacén en casa | `unless-stopped` | ninguno | `/srv/data/bideplus-redis` → `/data`, `./redis/redis.conf` (ro) | 1 CPU, 512 MB | `redis-cli ping` |
| `srh` (perfil `redis`) | `hiett/serverless-redis-http:0.0.10` | fase 2: traduce la API de Upstash a Redis | `unless-stopped` | `127.0.0.1:8091→80` | — | 1 CPU, 256 MB | sin comprobación |
| `almacen` (perfil `redis`) | `bideplus-php:8.3` | fase 2: `bin/almacen.php`, solo con `docker compose run --rm` | ninguno | ninguno | `./bin` → `/casa` (ro), `/srv/data/bideplus-reserva` → `/estado` | sin límites | — |

Las comprobaciones de salud van cada 30 s, con 5 s de espera y 3 reintentos. Más detalles del YAML:

- `depends_on` simple (no espera a la salud): `web` tras `app`, `tunnel` tras `web`, `srh` tras `redis`, `almacen`
  tras `srh`.
- `web` arranca con `nginx -c /etc/nginx/bideplus/nginx.conf -g 'daemon off;'`. Se monta la carpeta `nginx/` entera
  para que vea los cambios de `git pull`.
- `app` recibe solo `UPSTASH_REDIS_REST_URL` (de `STORE_URL`), `UPSTASH_REDIS_REST_TOKEN` (de `STORE_TOKEN`),
  `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` y `BIDE_CRON_SECRET`. Va con `cap_drop: ALL` y solo `SETUID`, `SETGID` y
  `CHOWN`. Su `/tmp` en memoria guarda la caché de feeds de la app (`Core\Cache`), compartida por todos los procesos.
- `tunnel` arranca con `tunnel --no-autoupdate --metrics 0.0.0.0:2000 run` y lee `TUNNEL_TOKEN`. Las métricas solo
  existen dentro del contenedor. Sin `TUNNEL_TOKEN` en `.env`, cualquier `docker compose` de esta carpeta falla con
  «falta TUNNEL_TOKEN en .env».
- `srh` recibe `SRH_TOKEN` (de `REDIS_REST_TOKEN`) y se conecta a `redis://redis:6379`. `almacen` recibe `CASA_URL`
  (`http://srh:80`), `CASA_TOKEN` (de `REDIS_REST_TOKEN`), `UPSTASH_URL` y `UPSTASH_TOKEN`.
- Los servicios del perfil `redis` solo existen con `COMPOSE_PROFILES=redis` en `.env` (fase 2, puesta desde el
  6-12-2026).
- Todos llevan `no-new-privileges`. Registro `json-file` de 10 MB × 3 ficheros por contenedor (todos menos
  `almacen`, que usa el de Docker por defecto).
- Red propia del proyecto (por defecto de compose, `bideplus_default`), separada de la de Plusa.

### Puertos

Ninguno abierto a internet. `web` escucha en `127.0.0.1:8090` (pruebas de humo, `check-env.sh`, `deploy.sh`) y `srh`
en `127.0.0.1:8091` (solo en la fase 2). El túnel es una conexión de salida hacia Cloudflare.

### Los trabajos (`docker-compose.trabajos.yml`, proyecto `bideplus-trabajos`)

Compose aparte, con el mismo `.env`. Pararlo o reconstruirlo no toca la web. Apagado a 6 de diciembre de 2026.

| Servicio | Imagen | Reinicio | Límites | Volúmenes |
|---|---|---|---|---|
| `captura` | `bideplus-trabajos:8.3` (de `trabajos/`, sobre `bideplus-php:8.3`) | `unless-stopped`; para con SIGTERM y 30 s de gracia | 2 CPU, 4 GB (sin swap extra) | `./trabajos` (ro), `/srv/apps/bideplus` (ro), `/srv/data/bideplus-historial` → `/historial`, `/srv/apps/bideplus-trabajos` (ro) |
| `recalibrado` (perfil `recalibrado`) | la misma | ninguno (se lanza con `run`) | 2 CPU, 8 GB (sin swap extra) | los mismos, con la copia de la app en escritura |

Reciben `RAIZ`, `HISTORIAL`, `TRABAJOS_PUBLICAR`, `GITHUB_TRABAJOS_TOKEN`, `NAP_API_KEY`, `CAPTURA_PING_URL`,
`BLOQUE_MINUTOS` y `TRABAJOS_REDES`. `TRABAJOS_WEB`, `TRABAJOS_HISTORIAL` y `TRABAJOS_COPIA` solo cambian las carpetas
montadas, para probar. Registro de 10 MB × 5. Más en la sección 21.

## 2. Entrar al servidor y atajos

`serverplusa` no tiene puertos abiertos: se entra por SSH a través de Tailscale, como root o con `sudo`. El nombre de
usuario no consta en el repo.

```bash
ssh <usuario>@serverplusa
```

```bash
sudo -i
```

```bash
cd /srv/infra/bideplus
```

`docker compose` hay que lanzarlo desde `/srv/infra/bideplus`: ahí están `docker-compose.yml` y el `.env` que lee
(también `COMPOSE_PROFILES`). Los guiones de `bin/` funcionan desde cualquier carpeta.

### Dónde están los registros

| Qué | Orden |
|---|---|
| nginx: accesos y errores | `docker compose logs --tail 100 web` |
| nginx en directo | `docker compose logs -f --tail 50 web` |
| PHP-FPM y errores de la app | `docker compose logs --tail 100 app` |
| el túnel | `docker compose logs --tail 100 tunnel` |
| estado de los contenedores | `docker compose ps` |
| despliegue | `journalctl -u bideplus-deploy -n 50` |
| vigía, hoy | `journalctl -u bideplus-vigia --since today` |
| copia | `journalctl -u bideplus-backup -n 20` |
| todo lo de BidePlus en systemd, hoy | `journalctl -u 'bideplus-*' --since today` |
| captura (trabajos) | `docker compose -f docker-compose.trabajos.yml logs --tail 50 captura` |
| recalibrado (trabajos) | `journalctl -u bideplus-recalibrado -n 100` |

Cada línea de acceso de nginx es: IP del visitante, fecha, petición, código, bytes, tiempo de respuesta, navegador y
`cf-ray` de Cloudflare (`nginx/nginx.conf`, `log_format bideplus`). Dos búsquedas útiles:

```bash
docker compose logs --since 10m web | grep -E '" 5[0-9]{2} '
```

```bash
docker compose logs --since 5m web | grep -c '/api/live/record'
```

La primera saca los errores 5xx de los últimos 10 minutos. La segunda cuenta las llamadas del cron de cada minuto
(unas 5 en 5 minutos si llega bien; ver [VIGILANCIA.md](VIGILANCIA.md), «El cron externo»).

### Atajos

Opcionales, hechos solo con órdenes de este manual. Se añaden al `.bashrc` de root con una orden:

```bash
cat >> /root/.bashrc <<'FIN'
alias bp='cd /srv/infra/bideplus'
alias bpestado='/srv/infra/bideplus/bin/deploy.sh estado; /srv/infra/bideplus/bin/vigia.sh estado'
alias bphumo='/srv/infra/bideplus/bin/smoke.sh https://www.bideplus.eus'
alias bpdc='docker compose --project-directory /srv/infra/bideplus -f /srv/infra/bideplus/docker-compose.yml'
alias bptimers="systemctl list-timers 'bideplus-*'"
alias bplog="journalctl -u 'bideplus-*' --since today"
FIN
```

Se cargan en la siguiente sesión, o con `source /root/.bashrc`. `bpdc` es `docker compose` de BidePlus desde
cualquier carpeta (por ejemplo, `bpdc ps`).

## 3. Los guiones de `bin/` de un vistazo

Los guiones de `infra/serverplusa/bideplus/bin/` gobiernan BidePlus en `serverplusa`. Todos encuentran su carpeta por
su propia ruta, leen `.env` línea a línea con `sed` (vale la última línea de cada nombre y se quitan las comillas) y
nunca enseñan un valor. No cargan `.env` en el shell: las variables que se leen «del entorno» (por ejemplo,
`VIGIA_ACIERTOS`) no se toman de `.env`, sino del proceso (una exportación en el shell o un `Environment=` de
systemd).

| Guion | Qué hace | Quién lo lanza | Variables de `.env` | Sale con |
|---|---|---|---|---|
| `deploy.sh` | baja y pone versiones de R2 (si R2 no responde, de la copia cifrada de GitHub); `estado`, `atras`, `poner`, `reanudar` | `bideplus-deploy.timer` (5 min) y a mano | `R2_REMOTO`, `CASA_AGE_IDENTITY`, `CF_ZONE_ID`, `CF_PURGE_TOKEN`, `DEPLOY_PING_URL` | 0 bien, 1 error, 2 orden desconocida |
| `smoke.sh` | pruebas de humo; `paridad` casa frente a Vercel (directo) y su certificado | `deploy.sh`, `cambio.sh casa` y a mano | `VERCEL_CNAME` (paridad) | 0 bien, 1 algo falla |
| `cambio.sh` | `www` entre casa y Vercel; `estado`, `casa`, `vercel` | `vigia.sh` y a mano | `CF_ZONE_ID`, `CF_CAMBIO_TOKEN`, `TUNNEL_TOKEN`, `CF_PURGE_TOKEN`, `VERCEL_CNAME` | 0 bien, 1 error |
| `vigia.sh` | `www` a Vercel si casa no responde o por el fútbol, y de vuelta (también cuando la sacó el vigía externo) | `bideplus-vigia.timer` (2 min) y a mano | `VIGIA_FUTBOL`, `VIGIA_PING_URL`, `COMPOSE_PROFILES` | 0 normal, 1 error al volver u orden desconocida |
| `check-env.sh` | qué variables faltan y si la clave de avisos es la de Vercel | a mano | todas (solo mira si están) | 0 bien, 1 falta algo |
| `backup.sh` | `.env`, `rclone.conf` y Redis, cifrados, a Google Drive; el historial aparte | `bideplus-backup.timer` (03:45) y a mano | `BACKUP_AGE_RECIPIENT`, `BACKUP_REMOTO`, `BACKUP_PING_URL`, `BACKUP_HISTORIAL`, `TRABAJOS_HISTORIAL` | 0 bien, 1 error |
| `reserva.sh` | fase 2: `almacen reserva`, en pausa con `www` en Vercel | `bideplus-reserva.timer` (10 min) y a mano | `RESERVA_PING_URL` (y las de `cambio.sh estado`) | 0 bien o en pausa, 1 error |
| `gtfs-casa.sh` | baja los GTFS que GitHub no puede (Navarra) y, si han cambiado, los sube a la release «gtfs-casa» | `bideplus-gtfs-casa.timer` (00:50 y 12:50) y a mano | `GITHUB_VIGILANCIA_TOKEN`, `GITHUB_VIGILANCIA_REPO` | 0 bien, 1 alguno no se ha podido bajar o subir |
| `vigilancia.sh` | pide a GitHub la vigilancia del directo (`repository_dispatch` `live-health`) | `bideplus-vigilancia.timer` (cada hora, de 07:23 a 23:23) y a mano | `GITHUB_VIGILANCIA_TOKEN`, `GITHUB_VIGILANCIA_REPO`, `VIGILANCIA_PING_URL` | 0 lanzada, 1 sin token o GitHub no la acepta |
| `restaurar-redis.sh` | fase 2: Redis desde un `dump.rdb` | a mano | ninguna | 0 bien, 1 error (deja los datos de antes) |
| `trabajos.sh` | captura y recalibrado: `preparar`, `semilla`, `recalibrar`, `estado`, `comparar`, `devolver` | `bideplus-recalibrado.service` y a mano | `GITHUB_TRABAJOS_TOKEN`, `TRABAJOS_PUBLICAR`, `RECALIBRADO_PING_URL`, `GITHUB_DEVOLVER_TOKEN` | 0 bien, 1 error |
| `almacen.php` | fase 2: `copiar`, `reserva`, `contar` entre Redis de casa y Upstash | `docker compose run --rm almacen …`, `reserva.sh`, `vigia.sh` | las recibe del compose | 0 bien, 1 error |

Cada uno tiene su sección: 4 (`deploy.sh`), 5 (`smoke.sh`), 6 (`cambio.sh`), 7 (`vigia.sh`), 8 (`check-env.sh`),
9 (`backup.sh`), 10 (`trabajos.sh`), 11 (`almacen.php`), 19 (`restaurar-redis.sh`) y 20 (`reserva.sh`).

## 4. `deploy.sh`: poner versiones nuevas

`bin/deploy.sh` pone en `serverplusa` las versiones de BidePlus que GitHub sube cada noche a R2 y, cifradas, a la
release «casa» de GitHub (la segunda vía, para cuando R2 no responde). Lo lanza `bideplus-deploy.timer` cada 5
minutos; también se usa a mano para ver el estado o volver atrás.

### De dónde salen las versiones

El despliegue nocturno de GitHub, tras desplegar en Vercel, ejecuta `.github/scripts/paquete-casa.sh`: empaqueta la
app (con el motor privado, por eso el bucket es privado) y la configuración de nginx generada de `vercel.json`, y
sube al bucket `bideplus-casa` de R2 primero `releases/<versión>.tar.zst` y después `latest.json` (versión, commit,
fichero, `sha256` y tamaño). En R2 se guardan los 4 últimos paquetes. Casa lee el bucket con el remoto de rclone que
dice `R2_REMOTO` (por defecto `r2casa:bideplus-casa`, con el token de solo lectura en
`/root/.config/rclone/rclone.conf`). El lado de GitHub está en [FLUJOS.md](FLUJOS.md).

Justo después, `.github/scripts/paquete-casa-github.sh` cifra ese mismo paquete con age para la clave pública del
servidor (la variable del repositorio `CASA_AGE_RECIPIENT`) y lo sube a la release `casa` de este repositorio como
`<versión>.tar.zst.age`, con su ficha `casa.json`: versión, commit, fichero, `sha256_age` y `bytes_age` del cifrado, y
`sha256` y `bytes` del paquete (los mismos que en R2). Quedan los 2 últimos. La release es pública, pero el paquete
solo lo abre la clave privada del servidor.

### La segunda vía: la copia cifrada de GitHub

Los días de partido, los bloqueos de LaLiga tiran las IPs de Cloudflare, también en Euskaltel, y R2 es Cloudflare
(sección 22). Sin segunda vía, una versión nueva esperaba al final del bloqueo. Ahora, si `deploy.sh` no puede leer
`latest.json` de R2 (un error o un minuto sin respuesta, con los tiempos de siempre):

1. Mira que la segunda vía esté lista: `age` instalado y la clave privada (`CASA_AGE_IDENTITY` o, sin ella,
   `/srv/infra/bideplus/casa-age.key`) con permisos 600. Si no, escribe «sin segunda vía por GitHub: <motivo>» y
   falla como siempre («no se puede leer latest.json …»).
2. Baja `casa.json` de `https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/casa/`, la dirección
   pública de descarga, sin token (si no está, `casa.json.nuevo`: lo que hay a mitad de una subida). Si tampoco
   llega, falla como siempre, con «… ni casa.json de la copia de GitHub».
3. Comprueba la ficha: la versión con su formato, el fichero `<versión>.tar.zst.age` (nada de rutas) y las dos huellas.
4. Decide igual que con R2: si es la servida, nada; si está retenida (ella o su commit), no la pone. Y una más: por
   GitHub nunca pone una versión más vieja que la servida (si un día la copia no se subió, va por detrás de R2).
5. Baja el cifrado (con los mismos tiempos que R2), comprueba su `sha256_age`, lo abre con la clave y comprueba el
   `sha256` del paquete, el mismo que en R2.
6. Desde ahí, exactamente lo mismo que con R2 (paso a paso, más abajo): `nginx -t`, el cambio, las pruebas de humo
   (con la vuelta atrás y la retención si fallan), la caché de Cloudflare, la poda y el ping.

La vía va en el registro («pruebo la segunda vía», «bajando … de GitHub», «vía GitHub (R2 no responde desde …)»), en
el texto del ping a healthchecks.io y en `deploy.sh estado`; cada versión guarda de dónde vino en
`releases/<versión>/bajada`. Si R2 lleva más de 24 horas sin responder, no son los bloqueos, que duran horas: la
versión llega igual por GitHub, pero el ping va como `fail` («R2 lleva más de 24 horas sin responder») para que mires
rclone y el token de R2.

age cifra, pero no firma. Que el paquete es el bueno lo asegura que solo puede cambiar la release quien escribe en
este repositorio (el dueño y los flujos de `master`, que también tienen las claves de R2) y que se baja por https; las
huellas de `casa.json` son contra descargas rotas.

### Poner la segunda vía en marcha (una vez)

En el servidor, como root, age (si no está) y la pareja de claves: la privada se queda en el servidor y la pública
sale por pantalla.

```bash
apt install -y age
```

```bash
age-keygen -o /srv/infra/bideplus/casa-age.key && chmod 600 /srv/infra/bideplus/casa-age.key
```

```bash
age-keygen -y /srv/infra/bideplus/casa-age.key
```

`age-keygen -o` no pisa una clave que ya exista: si dice que el fichero existe, ya estaba hecha. Copia la línea que
empieza por `age1` (la pública). En GitHub, en el repositorio: Settings › Secrets and variables › Actions › pestaña
**Variables** › New repository variable, con nombre `CASA_AGE_RECIPIENT` y esa línea de valor. Va como variable y no
como secreto porque no es secreta (sale en el registro de cada ejecución). **Nunca** la línea `AGE-SECRET-KEY-…`: es la
privada y no sale del servidor. Si se pega por error, el flujo para sin subir nada; borra la variable y el registro de
esa ejecución y haz otra pareja.

Comprobación: `./bin/check-env.sh` dice «bien  la clave … está, con permisos 600» y `./bin/deploy.sh estado`,
«GitHub: segunda vía lista». Tras el siguiente despliegue de «Rebuild schedule data», su resumen dice «Copia cifrada
del paquete de casa en la release «casa»: …», y la release `casa` del repositorio tiene `casa.json` y
`<versión>.tar.zst.age`. Para ver que el servidor la abre, sin tocar nada:

```bash
cd /tmp && curl -fsSLO https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/casa/casa.json && jq . casa.json
```

```bash
curl -fsSL "https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/casa/$(jq -r .file casa.json)" | age -d -i /srv/infra/bideplus/casa-age.key | sha256sum
```

Tiene que dar el `sha256` de `casa.json`. Después, `rm -f /tmp/casa.json`.

La clave privada no va en la copia de cada noche y no hace falta guardarla fuera: si se pierde, o en otra máquina, se
hace otra pareja con las mismas órdenes (borrando antes la vieja) y se cambia la variable; el despliegue siguiente ya
va cifrado para la nueva. Lo que sí: que no salga del servidor, porque abre los paquetes de la release, que es pública
y llevan el motor. Si se filtrara, otra pareja enseguida.

### Órdenes

| Orden | Qué hace |
|---|---|
| `deploy.sh` | si hay versión nueva en R2 (o, si R2 no responde, en la copia de GitHub), la baja y la pone; sin nada nuevo, solo poda y avisa |
| `deploy.sh estado` | la versión servida y de dónde vino, la última pasada y su vía, la segunda vía, las retenidas, las que hay en disco y si hay un despliegue en marcha |
| `deploy.sh atras` | vuelve a la versión anterior en disco y retiene la actual |
| `deploy.sh poner <versión>` | pone una versión ya descargada y suelta la retención de su commit |
| `deploy.sh reanudar` | quita todas las retenciones; la siguiente pasada pone la última de R2 (o de GitHub) |
| cualquier otra cosa | enseña la ayuda (líneas 2–16 del guion) y sale con 2 |

```bash
./bin/deploy.sh estado
```

Sale así (las versiones, de la más nueva a la más vieja):

```
servida:   AAAAMMDD-HHMMSS-xxxxxxx (de R2)
pasada:    AAAA-MM-DD HH:MM bien: vía R2: servida AAAAMMDD-HHMMSS-xxxxxxx
GitHub:    segunda vía lista (clave /srv/infra/bideplus/casa-age.key)
retenidas: ninguna
en disco:
  AAAAMMDD-HHMMSS-xxxxxxx (de R2)
  …
```

«(de R2)» o «(de GitHub)» dice por dónde se bajó cada versión (las bajadas antes de la segunda vía no lo dicen).
«pasada» es la última del temporizador, con «bien» o «FALLA» y el texto que mandó a healthchecks.io. Si R2 no
responde, sale además «R2: sin responder desde …»; si la segunda vía no está lista, «GitHub: SIN segunda vía:
<motivo>». Con retenciones, en vez de «retenidas: ninguna» sale una línea por retención: «solo
AAAAMMDD-HHMMSS-xxxxxxx» (esa versión) o «todas las del commit xxxxxxx» (cualquier versión de ese código). Si hay una
pasada en marcha, al final sale «en marcha: un despliegue».

### Paso a paso de una pasada (sin argumentos)

1. Crea `/srv/apps/bideplus/releases` si falta y toma el cerrojo `/srv/apps/bideplus/.deploy.lock`. Si otro
   `deploy.sh` lo tiene, escribe «ya hay otro despliegue en marcha» y sale con 0. Vale para todas las órdenes menos
   `estado`, que solo lee y va sin cerrojo.
2. Lee `R2_REMOTO`; sin él, error.
3. Baja `latest.json` de R2 (3 reintentos, como mucho un minuto sin respuesta). Si no llega, va por la segunda vía
   (arriba): los pasos siguientes son los mismos, con la ficha y el paquete de GitHub. Comprueba que la versión tiene
   el formato `AAAAMMDD-HHMMSS-xxxxxxx`.
4. Si es la servida, no hace nada más que podar y avisar (pasos 7 y 8). Si la cubre una retención de
   `/srv/apps/bideplus/retenida` (esa versión o su commit), escribe «la última (…) es de un commit retenido: no se
   pone» y tampoco la pone. Por GitHub, tampoco si es más vieja que la servida.
5. Si no está en disco: exige 3000 MB libres en `/srv/apps/bideplus`, baja el paquete (de R2, 3 reintentos; de
   GitHub, el cifrado, que comprueba y abre con la clave), comprueba su `sha256`, lo descomprime en
   `releases/.<versión>` (oculta), da permisos de lectura, comprueba que trae `app/api/index.php` y
   `casa/nginx-server.conf`, apunta de dónde vino en `bajada` y la renombra a `releases/<versión>`.
6. La pone:
   - arranca `web` y `app` si no lo están (`docker compose up -d --wait`, hasta 180 s);
   - prueba con `nginx -t`, dentro de `web`, la configuración apuntando a la versión nueva;
   - cambia `current` de golpe (enlace nuevo y `mv -T`), recarga nginx y manda `USR2` a PHP-FPM (recarga los procesos
     sin cortar peticiones, con OPcache vacía) y espera 3 s;
   - pasa `smoke.sh http://127.0.0.1:8090 <commit>` (el commit sale de `casa/version.json`). Si falla, vuelve a la
     anterior, retiene la nueva (su commit o, si es del mismo commit que la anterior, solo ella) y acaba con error;
   - vacía la caché de Cloudflare entera (si hay `CF_ZONE_ID` y `CF_PURGE_TOKEN`), como Vercel al desplegar;
   - escribe «servida: <versión>».
7. Poda: borra las carpetas ocultas de `releases/` de más de 60 minutos; guarda la servida y las 2 más nuevas de las
   demás (3 en total, `GUARDAR=3`) y borra el resto; borra en `app` la caché de feeds (`/tmp/bizkaibusplus_*`) que
   lleva más de un día sin tocarse.
8. Manda un ping a `DEPLOY_PING_URL` (healthchecks.io), si está, con lo que ha hecho y por dónde: «vía R2: servida
   …», o «vía GitHub (R2 no responde desde …): servida …», más «la última (…) está retenida» si toca. Lo apunta
   también en `/srv/apps/bideplus/ultima-pasada`. Cualquier error manda `…/fail` con el mensaje (y la vía) y sale con
   1. Si R2 lleva más de 24 horas sin responder, el ping va como `fail` aunque la versión haya llegado por GitHub.

### `atras`, `poner` y `reanudar`: lo que hay que saber

- `atras` pone la versión que en disco va justo antes de la servida (por orden de nombre, que es por fecha) y retiene
  la servida. Si no hay anterior en disco, error. Pasa las mismas pruebas que una versión nueva.
- Se retiene por commit (lo último del nombre): la reconstrucción de la noche hace cada día otra versión del mismo
  código, y tampoco se pone. Si la anterior es del mismo commit que la servida (dos noches del mismo código), lo malo
  son los datos y se retiene solo esa versión: la de la noche siguiente sí se pondrá.
- Las retenciones se suman, una por línea en `/srv/apps/bideplus/retenida`: `atras` dos veces seguidas te deja dos
  pasos atrás y retiene las dos. Una versión de un commit nuevo (un arreglo en `master`) se pone sola.
- `poner <versión>` suelta la retención que cubra esa versión. Si no es la última de R2, la siguiente pasada (en 5
  minutos como mucho) vuelve a poner la última, salvo que esté retenida. Sirve para adelantar una versión ya bajada.
- `reanudar` borra todas las retenciones: no pone nada. La siguiente pasada pone la última de R2 (o de GitHub, si R2
  no responde).
- Mientras la última de R2 esté retenida, cada pasada acaba bien y manda su ping: healthchecks.io solo avisa una vez,
  cuando falla la versión nueva. Míralo con `deploy.sh estado`.
- Los mensajes de error, en `journalctl -u bideplus-deploy`: «no se puede leer latest.json» (con «sin segunda vía por
  GitHub: …» o «ni casa.json de la copia de GitHub» si la segunda vía tampoco vale), «la huella … no coincide» (con
  «cifrado, de GitHub» si es la del fichero cifrado), «no se puede abrir … con la clave», «casa.json de GitHub no
  cuadra», «quedan N MB … y hacen falta 3000», «nginx no acepta la configuración», «no pasa las pruebas de humo»,
  «no arrancan nginx y PHP», «no hay versión anterior … en disco».

```bash
./bin/deploy.sh atras
```

```bash
./bin/deploy.sh reanudar
```

```bash
./bin/deploy.sh poner AAAAMMDD-HHMMSS-xxxxxxx
```

Para buscar versión nueva ya, sin esperar al temporizador (deja el registro en el diario del servicio):

```bash
systemctl start bideplus-deploy.service
```

### Variables

- Del entorno: `BIDEPLUS_BASE` (por defecto `/srv/apps/bideplus`) y, solo para probar, `CASA_GITHUB_URL` (por defecto
  la descarga de la release `casa`).
- De `.env`: `R2_REMOTO` (necesaria), `CASA_AGE_IDENTITY` (la clave de la segunda vía; vacía,
  `/srv/infra/bideplus/casa-age.key`; vale también del entorno), `CF_ZONE_ID` y `CF_PURGE_TOKEN` (vaciar la caché),
  `DEPLOY_PING_URL`.
- Necesita en el servidor `docker`, `rclone`, `jq`, `zstd`, `curl`, `flock`, `sha256sum` y, para la segunda vía, `age`
  (ya está: lo usa la copia).

Una versión mala en casa también está mala en Vercel: el arreglo de verdad es revertir en GitHub
([EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md), parte E).

## 5. `smoke.sh`: pruebas de humo

`bin/smoke.sh` comprueba que BidePlus responde como en Vercel: páginas, API, ficheros, cabeceras, caché,
redirecciones y que no se sirve nada privado. Lo usan `deploy.sh` (tras cada versión, contra `127.0.0.1:8090`) y
`cambio.sh casa` (contra `https://casa.bideplus.eus`). De `.env` solo lee `VERCEL_CNAME`, para la paridad.

| Uso | Qué hace |
|---|---|
| `smoke.sh [dirección] [commit]` | pruebas contra la dirección (por defecto `http://127.0.0.1:8090`, el nginx de casa sin Cloudflare) |
| `smoke.sh paridad [casa] [vercel]` | el mismo código de respuesta en casa y en Vercel para 33 rutas, y los días que le quedan al certificado de Vercel |

```bash
./bin/smoke.sh
```

```bash
./bin/smoke.sh https://casa.bideplus.eus
```

```bash
./bin/smoke.sh https://www.bideplus.eus
```

La tercera solo tiene sentido con `www` en casa: con `www` en Vercel, `/nginx-salud` no existe allí y sale «MAL».

### Lo que comprueba, en orden

1. `/nginx-salud` da 200.
2. Dan 200: `/`, `/mapa`, `/estado`, `/?red=metro`, `/api/lines`, `/api/status`, `/api/app/version`,
   `/css/style-bide.css`, `/js/networks.js`, `/manifest-bide.json`, `/sw.js`, `/sitemap.xml`,
   `/lib/leaflet/leaflet.js` y `/_vercel/insights/script.js`.
3. `/planificador` da 308; `/no-existe-esta-pagina` y `/api/no-existe` dan 404.
4. La portada lleva una vez cada cabecera: `Content-Security-Policy`, `Strict-Transport-Security`,
   `X-Frame-Options` y `X-Content-Type-Options`.
5. El `Cache-Control` de la portada es exactamente `public, max-age=0` (lo que da Vercel al navegador).
6. Si la respuesta trae `cf-ray` (pasa por Cloudflare), pide dos veces `/api/lines`: si la segunda sale de la caché
   (`cf-cache-status` HIT, STALE, REVALIDATED o UPDATING), «bien Cloudflare guarda la API»; si no, «aviso» (no cuenta
   como fallo). Puede salir aunque la regla de caché de DOMINGO.md, bloque 6, esté puesta: las dos peticiones seguidas
   pueden caer en máquinas distintas de Cloudflare. El 6-12-2026 salió así desde el servidor mientras, desde fuera, la
   segunda petición a `/api/lines` daba `HIT`. Compruébalo desde otro sitio antes de tocar la regla. Sin Cloudflare,
   comprueba que la portada lleva `Cloudflare-CDN-Cache-Control` con `s-maxage`.
7. `/css/style-bide.css` lleva `Cache-Control: public, max-age=0, s-maxage=86400`.
8. `/robots.txt` (fichero sin regla) lleva `Cache-Control: public, max-age=0, must-revalidate`.
9. `/planificador/pantallas/` da 308 con `Location: /`.
10. Con commit: la portada lleva « · » y las 7 primeras cifras del commit.
11. Si existe `.github/scripts/comprobar-privado.sh` (en el clon parcial sí está), lo pasa sin esperas: ninguna ruta
    privada de su lista (código, bases, motor, herramientas del planificador) puede dar 2xx.
12. `/api/index.php`, `/api/shell.php`, `/.env` y `/api/Core/Store.php` dan 4xx.

Cada línea sale como `bien`, `MAL` o `aviso`, y al final `RESULTADO: bien` (sale con 0) o `RESULTADO: FALLA` (sale
con 1). Las peticiones usan un agente de navegador y 30 s de tiempo máximo.

### `paridad`

```bash
./bin/smoke.sh paridad
```

Sin direcciones compara `https://casa.bideplus.eus` con `www` pedido directamente a la máquina de Vercel: el mismo
nombre y el mismo certificado, con `curl --connect-to www.bideplus.eus:443:<destino de Vercel>:443`, aunque el DNS de
`www` vaya a casa. El destino es `VERCEL_CNAME` de `.env` o, sin ella, el de `cambio.sh`. Con una tercera dirección,
la pide tal cual.

1. Comprueba que quien responde es Vercel (cabecera `x-vercel-id`).
2. Los días que le quedan al certificado que Vercel sirve para `www`: «bien» con 25 o más; si no, «MAL … caduca en N
   días y no se renueva» (sección 13, «El certificado de Vercel»).
3. Pide 33 rutas (páginas, API, ficheros, reescrituras y bloqueos de `vercel.json`) a casa y a Vercel, con un
   segundo entre ruta y ruta, y compara los códigos. Si Vercel da 403 y casa no, es el cortafuegos anti-bots de
   Vercel: sale «MAL … repite la paridad en unos minutos».

## 6. `cambio.sh`: `www` entre casa y Vercel

`bin/cambio.sh` cambia a dónde apunta `www.bideplus.eus` editando su registro DNS en Cloudflare por la API. Nunca lo
borra: así ningún resolvedor guarda «no existe». Lo usa el vigía y se usa a mano antes de un mantenimiento.

| Orden | Qué hace |
|---|---|
| `cambio.sh` o `cambio.sh estado` | a dónde va `www` y si el túnel tiene la ruta de `www` |
| `cambio.sh casa` | prueba casa por Cloudflare; si va bien, pone `www` en el túnel con la nube naranja y vacía la caché |
| `cambio.sh vercel` | el registro `www` otra vez a Vercel, en DNS only |
| otra cosa | «uso: … estado\|casa\|vercel» y sale con 1 |

```bash
./bin/cambio.sh estado
```

Salida con `www` en casa:

```
[cambio] www.bideplus.eus va a CASA (túnel, nube naranja)
[cambio] el túnel tiene la ruta de www.bideplus.eus
```

Con `www` en Vercel dice «va a VERCEL (DNS only)», y si apunta a otra cosa, «va a otro sitio: …».

### `cambio.sh casa`, paso a paso

1. `https://casa.bideplus.eus/api/status` tiene que responder por Cloudflare. Si no, error y no cambia nada (túnel,
   certificado, o una IP de Cloudflare bloqueada por el fútbol: mira hayahora.futbol).
2. `smoke.sh https://casa.bideplus.eus` tiene que pasar. Si no, enseña las líneas «MAL» y no cambia nada.
3. Si la configuración del túnel no tiene una ruta para `www`, la añade delante de las demás, con el mismo servicio
   que `casa.bideplus.eus` (o `http://web:80`), y espera `CAMBIO_ESPERA` segundos (10 por defecto).
4. Edita el único registro de `www`: CNAME al túnel, nube naranja, TTL automático. Si hay más de un registro `www`, o
   ninguno, error: hay que mirarlo en Cloudflare › DNS.
5. Vacía la caché de Cloudflare con `CF_PURGE_TOKEN` (sin él, avisa de hacerlo a mano: Caching › Configuration ›
   Purge Everything).

En unos 5 minutos llega todo el mundo a casa.

```bash
./bin/cambio.sh casa
```

### `cambio.sh vercel`

Edita el registro `www` al CNAME de Vercel (`VERCEL_CNAME` de `.env` o, si no está, el de `VERCEL_POR_DEFECTO` en el
guion), en DNS only. No prueba Vercel, no vacía la caché y deja la ruta del túnel (no molesta). Con la fase 2, la
reserva se para sola mientras `www` vaya a Vercel, pero antes de volver a casa hay que hacer `almacen copiar`
(sección 20).

```bash
./bin/cambio.sh vercel
```

### Variables y relación con el vigía

- De `.env`: `CF_ZONE_ID` y `CF_CAMBIO_TOKEN` (necesarias para todas las órdenes; token con «Zone › DNS › Edit» de
  `bideplus.eus` y «Account › Cloudflare Tunnel › Edit»), `TUNNEL_TOKEN` (de él salen la cuenta y el túnel; si no es
  un token de túnel, error), `CF_PURGE_TOKEN` y `VERCEL_CNAME` (opcional; no está en `.env.example`).
- Del entorno: `CF_API` (la API de Cloudflare), `CAMBIO_NOMBRE` (por defecto `www.bideplus.eus`), `CAMBIO_PRUEBA`
  (por defecto `https://casa.bideplus.eus`) y `CAMBIO_ESPERA`.
- El vigía solo deshace lo que hizo él. Con `cambio.sh vercel` a mano, el vigía deja `www` en Vercel hasta que hagas
  `cambio.sh casa`. Si fue el vigía quien la sacó y quieres que se quede en Vercel: `vigia.sh olvidar` (sección 7).

## 7. `vigia.sh`: el vigía de `www`

`bin/vigia.sh` corre cada 2 minutos (`bideplus-vigia.timer`). Si `www` va a casa y casa deja de responder por
Cloudflare, o hay un bloqueo del fútbol que nos afecta, pasa `www` a Vercel; cuando todo está bien un buen rato, la
trae de vuelta. A 6 de diciembre de 2026 va con `VIGIA_FUTBOL=ip`. El porqué del fútbol y cómo elegir modo están en la
sección 22.

| Orden | Qué hace |
|---|---|
| `vigia.sh` o `vigia.sh pasada` | una pasada (lo que hace el temporizador) |
| `vigia.sh estado` | qué ve ahora y si `www` está en Vercel por el vigía |
| `vigia.sh olvidar` | borra `fuera` y `aciertos`: `www` se queda donde esté y el vigía no la trae de vuelta |
| otra cosa | «uso: … [pasada\|estado\|olvidar]» y sale con 1 |

No lances `vigia.sh` (la pasada) a mano mientras el temporizador está activo: no tiene cerrojo y dos pasadas a la vez
se pisan los contadores. Para forzar una pasada, `systemctl start bideplus-vigia.service`.

### Una pasada, paso a paso

1. Comprueba que casa tiene internet con algo que no es Cloudflare (`VIGIA_CONTROL`, por defecto
   `https://www.google.com/generate_204`). Si no responde: «casa no tiene salida a internet», no decide nada, no manda
   ping y sale con 0.
2. Pregunta a `cambio.sh estado` a dónde va `www`: casa, Vercel u otro (o no se sabe).
3. Si `www` está en casa, o en Vercel por el vigía, mira el fútbol (abajo).
4. Con `www` en casa: borra `fuera` y `aciertos` y, con la fase 2, si queda `sumar`, hace un `almacen copiar`. Si
   el fútbol dice que hay que salir, sale ya. Si no, prueba casa: pide `https://casa.bideplus.eus/api/status` a cada
   IP de Cloudflare que da el DNS del servidor (`getent ahostsv4`); basta una que responda. Si responde, `fallos` a 0.
   Si no, suma un fallo; con 2 seguidos (`VIGIA_FALLOS`, unos 4 minutos), sale.
5. Con `www` en Vercel sin `fuera` (la puso alguien a mano): no hace nada.
6. Con `www` en Vercel por el vigía: si el fútbol sigue o casa no responde, `aciertos` a 0. Si casa responde, suma un
   acierto; con 15 seguidos (`VIGIA_ACIERTOS`, unos 30 minutos), vuelve.
7. Con `www` en otro sitio o sin saberlo: «no se toca». No manda ping: si dura, healthchecks avisa (si
   `VIGIA_PING_URL` está puesto).

**Salir** (`www` a Vercel): con la fase 2, antes manda a Upstash lo último (`almacen reserva`; la de cada 10
minutos se para sola al ver `www` en Vercel); luego `cambio.sh vercel`, escribe `fuera` con la hora y el motivo, borra los contadores y
manda ping `fail`. **Volver**: con la fase 2, antes suma a casa lo que llegó a Upstash (`almacen copiar`; si falla,
`www` sigue en Vercel y sale con 1); luego `cambio.sh casa` (si falla, `aciertos` a 0, ping `fail` y sale con 1:
vuelve a contar desde cero); borra `fuera` y los contadores; con la fase 2, deja `sumar` en 5 (5 pasadas más de
`almacen copiar` para lo que aún llegue a Vercel). Ping bueno.

### El fútbol en cada pasada

- Baja `https://hayahora.futbol/estado/data.json` como mucho cada 240 s (`VIGIA_FUTBOL_CADA`) a
  `hayahora.json`. Si la descarga falla, vale la anterior y escribe «AVISO: no se ha podido descargar …».
- Un dato con más de 1800 s (`VIGIA_FUTBOL_VIEJO`) no vale: «sin dato», y se decide solo con lo que se ve desde casa.
- Hay que estar en Vercel si alguna IP de `casa.bideplus.eus` (las que da el DNS del servidor) está bloqueada en algún
  operador (modos `franja` e `ip`). En `franja`, también si hay 5 o más IPs de Cloudflare bloqueadas a la vez
  (`VIGIA_FUTBOL_MINIMO`), bloqueen o no la nuestra.
- En `ip`, si el servidor no sabe nuestras IPs, «no se saben las IPs»: se decide solo con lo de casa.
- En `no`, no se mira el fútbol.

### Ficheros de estado (`/var/lib/bideplus-vigia/`, o `VIGIA_ESTADO`)

| Fichero | Qué es |
|---|---|
| `fuera` | existe mientras `www` está en Vercel por el vigía; dentro, la hora y el motivo |
| `fallos` | fallos seguidos de casa con `www` en casa |
| `aciertos` | aciertos seguidos de casa con `www` fuera por el vigía |
| `sumar` | fase 2: pasadas que quedan de `almacen copiar` tras volver |
| `marca`, `olvidada` | la marca del vigía externo en el registro DNS y la que se le dijo que olvidara: esa no la trae de vuelta |
| `hayahora.json` | el último dato bueno de hayahora.futbol (`hayahora.json.nuevo` es la descarga en curso) |

`olvidar` y `estado` son órdenes, no ficheros.

### Leer `vigia.sh estado`

```bash
./bin/vigia.sh estado
```

| Línea | Qué dice |
|---|---|
| `[cambio] www.bideplus.eus va a CASA (…)` / `va a VERCEL (…)` | dónde está `www` (de `cambio.sh estado`) |
| `[cambio] el túnel tiene la ruta de …` | la ruta de `www` en el túnel |
| `[vigia] casa responde por Cloudflare desde aquí (…)` / `casa NO responde …` | la prueba de casa por las IPs de Cloudflare |
| `[vigia] fútbol (<modo>): nada que nos afecte: N IPs de Cloudflare bloqueadas (por operador)` | no hay que salir |
| `[vigia] fútbol (<modo>): … → www tiene que estar en Vercel` | hay que salir (o seguir fuera) por el fútbol |
| `[vigia] fútbol (<modo>): sin dato de hayahora.futbol` / `el dato … es de hace N minutos: no vale` | se decide solo con lo de casa |
| `[vigia] www está en Vercel por el vigía desde <hora> (<motivo>); aciertos seguidos: N de 15` | fuera por el vigía; cuántas pasadas buenas lleva |
| `[vigia] fallos seguidos: N de 2` | en casa (o en Vercel a mano), con los fallos que lleva |

Lo normal con `www` en casa: «va a CASA», «casa responde por Cloudflare desde aquí» y «nada que nos afecte». `estado`
puede bajar el dato de hayahora (si el guardado tiene más de 4 minutos), pero no cambia nada más.

### Variables

- De `.env`: `VIGIA_FUTBOL` (`franja`, `ip` o `no`; vacía o rara, `franja`), `VIGIA_PING_URL` (healthchecks.io: ping
  en cada pasada, `fail` mientras `www` está fuera por el vigía) y `COMPOSE_PROFILES` (si contiene `redis`, la fase 2
  está puesta). Más las de `cambio.sh`.
- Solo del entorno (no de `.env`): `VIGIA_FUTBOL` (manda sobre `.env`), `VIGIA_ESTADO`, `VIGIA_PRUEBA`,
  `VIGIA_CONTROL`, `VIGIA_FALLOS` (2), `VIGIA_ACIERTOS` (15), `VIGIA_CAMBIO`, `VIGIA_DOCKER`, `VIGIA_SYSTEMCTL`,
  `VIGIA_FUTBOL_DATOS`, `VIGIA_FUTBOL_CADA` (240), `VIGIA_FUTBOL_VIEJO` (1800) y `VIGIA_FUTBOL_MINIMO` (5). Para
  cambiarlas, un `Environment=` en la unidad (sección 22).
- El guion no manda correos: los avisos al salir y al volver los manda healthchecks.io al cambiar de estado su
  comprobación, si `VIGIA_PING_URL` está puesto.

## 8. `check-env.sh`: comprobar `.env` sin enseñarlo

`bin/check-env.sh` dice qué variables de `/srv/infra/bideplus/.env` están puestas (nunca su valor) y compara la clave
pública de notificaciones de casa con la de otra dirección.

```bash
./bin/check-env.sh
```

1. Sin `.env`: «No hay … .env (cópialo de .env.example)» y sale con 1.
2. Si `.env` no tiene permisos 600: «AVISO» y cuenta como fallo.
3. Una línea por variable: `puesta`, `FALTA` (necesaria y vacía: fallo) o `(sin)` (opcional y vacía). Necesarias:
   `TUNNEL_TOKEN`, `STORE_URL`, `STORE_TOKEN`, `BIDE_CRON_SECRET` y `R2_REMOTO`. Opcionales: `VAPID_PUBLIC_KEY`,
   `VAPID_PRIVATE_KEY` (vacías si en Vercel no están: entonces la clave va en el almacén), `CASA_AGE_IDENTITY`,
   `CF_ZONE_ID`, `CF_PURGE_TOKEN`, `CF_CAMBIO_TOKEN`, `DEPLOY_PING_URL`, `VIGIA_PING_URL`, `VIGIA_FUTBOL`,
   `VERCEL_CNAME`, `BACKUP_AGE_RECIPIENT`, `BACKUP_REMOTO`, `BACKUP_PING_URL`, `BACKUP_HISTORIAL`, `UPSTASH_URL`,
   `UPSTASH_TOKEN`, `REDIS_REST_TOKEN` y `RESERVA_PING_URL`. No mira las de los trabajos ni `COMPOSE_PROFILES`.
4. La clave de la segunda vía del despliegue (`CASA_AGE_IDENTITY` o `casa-age.key` junto a `.env`): «bien» si está
   con permisos 600; «MAL» (fallo) con otros permisos o sin `age`; «(sin)» si no está, que no cuenta como fallo (sin
   ella solo falta la segunda vía). Nunca enseña la clave.
5. Compara `/api/push/key` de casa (`http://127.0.0.1:8090`) con el de Vercel: sin argumento, `www` pedido
   directamente a la máquina de Vercel, como la paridad (sección 5); con una dirección, esa. «bien  la misma clave…»
   o «MAL» (casa no da clave, no se pudo leer la de Vercel, o son distintas). Enseña las 12 primeras letras de la
   clave, que es pública. Si Vercel contesta con su cortafuegos (403 con `x-vercel-mitigated`), lo dice: frena la IP
   de casa tras una ráfaga (una paridad, varias pruebas seguidas) y suele soltarla en un rato. Espera sin lanzar nada
   contra Vercel y repite solo `check-env.sh`; si sigue, en el panel de Vercel, Firewall, mira qué regla lo para.
6. Enseña el código de `/api/status` en casa. Acaba en `RESULTADO: bien` (0) o `RESULTADO: FALLA` (1).

La clave tiene que ser la de Vercel: con otra, todas las suscripciones a avisos dejan de funcionar. Cada variable y
dónde se saca está en [CUENTAS.md](CUENTAS.md).

## 9. `backup.sh`: la copia de cada noche

`bin/backup.sh` guarda lo que no se puede rehacer de BidePlus en casa: `.env` (también las claves de los trabajos),
la configuración de rclone (los accesos a R2 y a Drive) y, en la fase 2, los datos de Redis; y aparte, el historial de
los trabajos. La app no se copia: cada versión está en R2 y en GitHub. Lo lanza `bideplus-backup.timer` a las 03:45.

1. Lee `BACKUP_AGE_RECIPIENT` (la clave pública de age, la misma que Plusa) y `BACKUP_REMOTO` (remoto de rclone,
   el mismo sitio que Plusa, con su carpeta). Sin alguno: «faltan … en .env», `fail` a `BACKUP_PING_URL` y sale con 1.
2. Copia `.env` como `bideplus/env` y `/root/.config/rclone/rclone.conf` (el que diga `rclone config file`) como
   `bideplus/rclone.conf` en una carpeta temporal.
3. Si el contenedor `redis` está en marcha (fase 2): `redis-cli BGSAVE` y espera, hasta 2 minutos, a que `LASTSAVE`
   cambie y `rdb_last_bgsave_status` sea `ok`; si no, error. Copia `/srv/data/bideplus-redis/dump.rdb` como
   `bideplus/redis-dump.rdb` y escribe «[backup] Redis: N claves».
4. Lo empaqueta y cifra: `bideplus-AAAAMMDD-HHMM.tar.gz.age`.
5. Lo sube a `BACKUP_REMOTO` (3 reintentos), borra allí los `bideplus-*.tar.gz.age` de más de 30 días y escribe
   «[backup] subida <fichero> a <remoto>: env rclone.conf redis-dump.rdb».
6. El historial de los trabajos (`TRABAJOS_HISTORIAL`, por defecto `/srv/data/bideplus-historial`), si existe y no
   está vacío y `BACKUP_HISTORIAL` no es `no`: `rclone copy` a `<BACKUP_REMOTO>/historial`, sin `trabajo/` ni
   `estado/`. Solo sube lo nuevo o cambiado y no borra nada allí, salvo las copias viejas de los acumulados. Va sin cifrar: son datos públicos de transporte
   (posiciones de los vehículos, avisos y horarios de los operadores, y lo calculado con ellos). Escribe cuánto ocupa
   en casa. Mira el espacio de Drive de vez en cuando: crece con cada hora capturada.
   Los acumulados sin comprimir (`acumulados/**.jsonl`) cambian cada hora y pasan de 1 GB: para no subirlos
   enteros cada noche, van juntos en `historial/acumulados-AAAAMMDD.tar.xz`; quedan los de los últimos 3 días, por si
   el de una noche sale vacío o a medias. Lo que se borra en Drive no pasa por la papelera, porque allí seguiría
   ocupando 30 días. El resto, unos 350 ficheros al
   día, tarda unos 25 minutos: el remoto va con el cliente de Google que comparten todos los usuarios de rclone y, al
   pasarse de cupo, Google responde 403 y rclone espera y reintenta. Por eso los ficheros grandes van en una sola
   petición (`RCLONE_DRIVE_UPLOAD_CUTOFF`): subidos a trozos, tras un 403 la subida se quedaba atascada.
7. Manda un ping a `BACKUP_PING_URL` (healthchecks.io), si está, con el nombre de la copia. Cualquier fallo manda
   `…/fail` con la línea que ha fallado y para el guion con error. Si la unidad falla, también por tiempo, systemd
   lanza `backup-alert@` (`/usr/local/sbin/backup-alert.sh`, fuera de este repositorio), que manda un correo.

```bash
systemctl start bideplus-backup.service
```

```bash
journalctl -u bideplus-backup -n 5
```

Probar y restaurar una copia: sección 19.

## 10. `trabajos.sh`: captura y recalibrado

`bin/trabajos.sh` gobierna los trabajos de BidePlus en `serverplusa`: la captura continua del directo de todas las
redes y el recalibrado de cada noche (lo que hace en GitHub el flujo «Ritmo de los buses»). Usa
`docker-compose.trabajos.yml`. A 6 de diciembre de 2026 están apagados (sección 21). Se lanza como root.

| Orden | Qué hace |
|---|---|
| `preparar` | una vez: la copia de la app y el motor, las carpetas, la imagen y los acumulados de GitHub |
| `semilla [--forzar]` | vuelve a bajar los acumulados de GitHub; con `--forzar`, pisando los del disco |
| `recalibrar` | lo de cada noche: pone al día la copia, recalibra y sube o aparta el resultado |
| `estado` | contenedor, temporizador, disco, último bloque bueno de cada flujo y último recalibrado |
| `comparar AAAA-MM-DD` | casa frente a GitHub un día: capturas, muestras y recalibrado |
| `devolver` | vuelta atrás: los acumulados del disco a las releases `pace-data*` de GitHub |
| otra cosa | la ayuda y sale con 1 |

- **`preparar`**: necesita `git`, `.env` y la imagen `bideplus-php:8.3` (si falta: «cd … && sudo docker compose build
  app»). Clona la app (rama master) en `/srv/apps/bideplus-trabajos` y el motor (rama main, privado, con
  `GITHUB_TRABAJOS_TOKEN`) en `bideplus/engine` si no están; crea `/srv/data/bideplus-historial` (permisos 750);
  construye la imagen; y corre `semilla.sh` en el contenedor `recalibrado`. Unos 2 minutos y 400 MB (README).
- **`semilla`**: baja de las releases públicas `pace-data` (Bizkaibus) y `pace-data-<red>` los acumulados que falten.
  Con `--forzar` los de GitHub sustituyen a los del disco: solo antes de encender la captura, o se pierde lo capturado
  en casa. Deja una copia comprimida en `acumulados/<red>/completo/semilla-<AAAAMMDD>`.
- **`recalibrar`** (lo lanza `bideplus-recalibrado.service`): ping `start` a `RECALIBRADO_PING_URL`; pone al día la
  copia (`git pull --ff-only`) y el motor (si choca con main, lo deja como main); corre el contenedor `recalibrado`;
  aparta lo que ha cambiado en `/srv/data/bideplus-historial/recalibrado/AAAAMMDD/`. Con `TRABAJOS_PUBLICAR=1`, hace
  commit y lo sube a `main` del motor (3 intentos) y, si avanza sin más, a `planificador`; con otro valor, deja el
  motor como estaba. Si cambió el registro de redes, reinicia la captura. Con fallos (fichero `fallos` de esa
  carpeta), ping `fail` con el resumen y sale con 1; si no, ping bueno con `resumen.md`.
- **`estado`**: `docker compose ps captura`, el temporizador del recalibrado, el valor de `TRABAJOS_PUBLICAR`, el
  disco, lo que ocupan `capturas`, `avisos`, `gtfs` y `acumulados`, hace cuánto fue el último bloque bueno de cada
  flujo (`estado/*.ok`) y si el último recalibrado tuvo fallos.
- **`comparar`**: trae `main` del motor y corre `trabajos/comparar.py` en el contenedor.
- **`devolver`**: necesita `GITHUB_DEVOLVER_TOKEN` (permiso de escritura en el repositorio de la app); corre
  `trabajos/devolver.sh`.

Variables: de `.env`, `GITHUB_TRABAJOS_TOKEN`, `TRABAJOS_PUBLICAR`, `RECALIBRADO_PING_URL` y `GITHUB_DEVOLVER_TOKEN`;
del entorno, `TRABAJOS_COPIA`, `TRABAJOS_HISTORIAL`, `TRABAJOS_REPO_APP` y `TRABAJOS_REPO_MOTOR`. El token va a git en
una cabecera, nunca en la orden ni en `.git/config`.

```bash
./bin/trabajos.sh estado
```

## 11. `almacen.php`: copias entre Redis de casa y Upstash (fase 2)

`bin/almacen.php` copia datos entre el Redis de casa (a través de SRH, que habla la API de Upstash) y Upstash. Solo
sirve en la fase 2 (sección 20). Corre en el contenedor `almacen`:

```bash
docker compose run --rm almacen contar
```

| Orden | Sentido | Qué hace |
|---|---|---|
| `copiar` | Upstash → casa | todas las claves; suma sin pisar: cadenas solo si casa no la tiene (de lo ya avisado, `bide:incident:state:*`, se junta lo de los dos lados), conjuntos sumados, de los hashes los campos que faltan; caducidad puesta si no tenía o alargada si la de Upstash es mayor. El recuento de personas (`bide:visitas:*`) no se copia: es binario y llegaba roto. Se puede repetir |
| `reserva` | casa → Upstash | solo las claves que Vercel necesita (`bide:vapid`, `bide:update:subs`, `bide:update:sub:*`, `bide:update:done`, `bide:incident:subs`, `bide:incident:sub:*`, `bide:incident:state:*`, `bide:notice:done`, `bide:arrival:*`), y de ellas solo lo cambiado desde la última vez; borra en Upstash lo que ya no está en casa, salvo si a casa le falta `bide:vapid` o más de la mitad de las suscripciones (Redis vacío o a medias): entonces no toca nada y falla. Sin cambios, 0 comandos, salvo un latido al día (`reserva:latido`, caduca a los 3 días; la última vez que se mandó algo va en `/srv/data/bideplus-reserva/reserva.latido`) para que Upstash no archive la base gratis por falta de uso |
| `contar` | los dos | cuántas claves hay de cada grupo (`bide:vapid`, `bide:update:`, `bide:incident:`, `bide:notice:`, `bide:arrival:`, `bide:push:rate:`, `cron:`, `live:`, `rt:`, otras) en casa y en Upstash |

- Variables (las pone el compose): `CASA_URL`, `CASA_TOKEN`, `UPSTASH_URL` y `UPSTASH_TOKEN`. Sin alguna, «faltan …» y
  sale con 1.
- `reserva` guarda lo que mandó en `/srv/data/bideplus-reserva/reserva.json`. Una caducidad renovada cuenta como
  cambio una vez al día.
- Manda los comandos por `/pipeline`, de 200 en 200. Cualquier error para todo y sale con 1, con «[almacen] …».
- Salidas: «copiadas N claves de UPSTASH a CASA (sin pisar)», «reserva: N claves, M comandos a Upstash» y una línea
  de JSON por lado en `contar`. Copia cadenas, conjuntos y (solo `copiar`) hashes; de otros tipos avisa y no copia.
- `copiar` nunca borra en casa: una baja hecha en Vercel mientras servía él no llega a casa al volver.

## 12. systemd: servicios y temporizadores

Las unidades de BidePlus están en `infra/serverplusa/bideplus/systemd/` y se copian a `/etc/systemd/system/`. Tras un
`git pull` que las cambie, hay que volver a copiarlas y hacer `systemctl daemon-reload` (sección 15).

| Unidad | Qué lanza | Cuándo | Encendida a 6-12-2026 |
|---|---|---|---|
| `bideplus-deploy.timer` → `.service` | `bin/deploy.sh` | 2 min tras arrancar y cada 5 min (con hasta 30 s más al azar); tope 20 min | sí |
| `bideplus-backup.timer` → `.service` | `bin/backup.sh` | cada día a las 03:45 (hasta 5 min más tarde), tras la copia de Plusa de las 03:15; recupera la pasada perdida si estaba apagado; tope 2 h | sí |
| `bideplus-vigia.timer` → `.service` | `bin/vigia.sh` | 3 min tras arrancar y cada 2 min; tope 10 min | sí |
| `bideplus-reserva.timer` → `.service` | `bin/reserva.sh` (`almacen reserva`; en pausa mientras `www` va a Vercel) | 5 min tras arrancar y cada 10 min; tope 10 min | sí (desde la fase 2) |
| `bideplus-gtfs-casa.timer` → `.service` | `bin/gtfs-casa.sh` | a las 00:50 y 12:50 hora de Madrid (hasta 2 min más tarde); recupera la pasada perdida; tope 20 min | no (desde el 24-12-2026) |
| `bideplus-vigilancia.timer` → `.service` | `bin/vigilancia.sh` | cada hora de 07:23 a 23:23 hora de Madrid (hasta 1 min más tarde); no recupera las perdidas; tope 2 min | no (desde el 22-12-2026, al poner el token) |
| `bideplus-captura.service` | `docker compose -f docker-compose.trabajos.yml up -d --build captura` (y `stop` al pararla) | al arrancar el sistema, si está activada | no |
| `bideplus-recalibrado.timer` → `.service` | `bin/trabajos.sh recalibrar` | cada día a las 04:20 hora de Madrid; recupera la pasada perdida; tope 3 h | no |
| `cake@<interfaz>.service` (`infra/serverplusa/host/`) | `tc qdisc replace dev <interfaz> root cake bandwidth 170mbit besteffort` | al arrancar, si está activada | no consta |

Las horas de `OnCalendar` sin zona (la copia) son la hora local del sistema; el recalibrado lleva `Europe/Madrid`. Los
temporizadores «cada N minutos» cuentan desde el último arranque del servicio.

Ver, parar, arrancar y activar (con el vigía como ejemplo; vale para todas):

```bash
systemctl list-timers 'bideplus-*' red-vigilante.timer
```

```bash
systemctl status bideplus-vigia.timer bideplus-vigia.service
```

```bash
journalctl -u bideplus-vigia -n 30
```

```bash
systemctl stop bideplus-vigia.timer
```

```bash
systemctl start bideplus-vigia.timer
```

```bash
systemctl disable --now bideplus-vigia.timer
```

```bash
systemctl list-units --failed 'bideplus-*'
```

`stop` dura hasta el siguiente arranque del sistema (la unidad sigue activada); `disable --now` la apaga también para
después. Para una pasada ya: `systemctl start bideplus-vigia.service`.

Instalar o reinstalar una unidad (aquí, el vigía; las de la fase 2 y los trabajos, en las secciones 20 y 21):

```bash
cp systemd/bideplus-vigia.* /etc/systemd/system/ && systemctl daemon-reload
```

```bash
systemctl enable --now bideplus-vigia.timer
```

Ver qué unidades instaladas difieren de las del repo (o no están instaladas):

```bash
for f in systemd/bideplus-*; do cmp -s "$f" "/etc/systemd/system/$(basename "$f")" || echo "distinta o sin instalar: $f"; done
```

La cola CAKE (`host/cake@.service`) evita que la latencia se dispare con la subida llena: tope de 170 Mbit/s
(`SUBIDA`), algo por debajo de los 188 Mbit/s reales. Se activa con `systemctl enable --now cake@wlp2s0` (Wi-Fi) o
`cake@enp1s0` (cable) y se quita con `systemctl disable --now cake@<interfaz>`. Si está activada hoy, y en qué
interfaz, no consta en el repo; se ve con esta orden (si no sale ninguna, no está activa):

```bash
systemctl list-units 'cake@*'
```

### El vigilante de la red del portátil

No va en Docker ni con los de BidePlus: es del sistema, y sirve también a Plusa. Para instalarlo o actualizarlo:

```bash
cd /srv/infra/bideplus-src && sudo install -m 755 infra/serverplusa/host/red-vigilante.sh /usr/local/sbin/red-vigilante.sh && sudo cp infra/serverplusa/host/red-vigilante.service infra/serverplusa/host/red-vigilante.timer /etc/systemd/system/ && sudo systemctl daemon-reload && sudo systemctl enable --now red-vigilante.timer
```

Qué ve ahora y qué ha hecho:

```bash
sudo /usr/local/sbin/red-vigilante.sh estado
```

```bash
journalctl -u red-vigilante -n 40 --no-pager
```

| Lo que pasa | Lo que hace |
|---|---|
| no llega ni al router | a los 3 minutos reconecta la tarjeta; desde los 10, la apaga y la enciende cada 5; a los 30 reinicia el portátil, como mucho una vez cada 6 horas, y si no toca reiniciar sigue apagándola y encendiéndola |
| llega al router pero no a internet (o no resuelve nombres) | a los 10 minutos reconecta la tarjeta, y luego cada 30 |
| se ha perdido la ruta por defecto | va a la última tarjeta con la que hubo internet; si no la sabe, al Wi-Fi |

Los tiempos se cambian con variables (`RED_FALLOS`, `RED_SIN_INTERNET`, `RED_REINICIAR=no`…, arriba del guion).

## 13. nginx: qué sirve y cómo

El nginx de BidePlus (`web`) sirve los ficheros de la versión en `/srv/apps/bideplus/current/app` y pasa a PHP-FPM
(`app:9000`) lo que no es un fichero, con las mismas rutas y cabeceras que Vercel. Lo propio del servidor está en
`infra/serverplusa/bideplus/nginx/`; las rutas vienen con cada versión.

### Lo fijo (`nginx/nginx.conf` y `nginx/php.conf`)

- **Generales**: `worker_processes auto`, 4096 conexiones por proceso, `server_tokens off`, cuerpo de 1 MB como
  mucho, caché de ficheros abiertos, gzip (CSS, JS, JSON, manifiesto, XML, SVG, texto y wasm; ahorra subida por el
  túnel) y `charset utf-8`. El manifiesto `.webmanifest` va como `application/manifest+json`.
- **La caché, como en Vercel**: si la respuesta de la app lleva `s-maxage`, el navegador recibe
  `Cache-Control: public, max-age=0` y el valor original va a Cloudflare en `Cloudflare-CDN-Cache-Control`
  (Cloudflare lo usa y no lo pasa al navegador). Sin `s-maxage`, el `Cache-Control` de la app pasa tal cual.
  `php.conf` quita el de PHP (`fastcgi_hide_header`) para que solo salga el repartido. La app marca salidas 10 s,
  estado 30 s, páginas y líneas 1 h y ficheros 1 día (README); la regla de caché de Cloudflare (DOMINGO.md, bloque 6)
  hace que lo sirva Cloudflare.
- **`Access-Control-Allow-Origin: *`** en todo menos en las respuestas de `/api/index.php` y `/api/shell.php`.
- **IP real**: solo se cree `CF-Connecting-IP` si la petición llega por las redes privadas de Docker (el túnel);
  `php.conf` pasa esa IP a la app en `X-Real-IP` y `X-Forwarded-For` y pisa lo que mande el visitante. También pasa
  `HTTPS on`, esquema `https`, puerto 443 y vacía `HTTP_PROXY`. `DOCUMENT_ROOT` es la ruta real de la versión: una
  petición no mezcla dos versiones. Tiempo máximo de PHP: 300 s.
- **Rutas fijas**: `/nginx-salud` (200 «ok», sin registro); `/_vercel/insights/script.js` (un script vacío con
  `Cache-Control: public, max-age=86400`: el de Vercel Web Analytics solo existe en Vercel y sin él cada visita
  pediría un 404 a PHP); `/.well-known/acme-challenge/` va a Vercel (abajo, «El certificado de Vercel»).
- **Siempre 404, aunque el fichero exista**: ficheros y carpetas ocultos (salvo `.well-known`), lo que acaba en
  `.php`, `.md`, `.py`, `.sh`, `.sqlite`, `.sqlite3`, `.db`, `.lock`, `.log` o `.bak`, y `/vercel.json`. Lo comprueba
  `smoke.sh` (sección 5).
- `absolute_redirect off` (detrás de Cloudflare las redirecciones van como `Location: /`) y
  `error_page 404 /404.html`.
- **Registro** a la salida del contenedor (`docker compose logs web`; Docker guarda 3 ficheros de 10 MB): IP del
  visitante, hora, método, ruta **sin la consulta** (lo que va tras `?`: paradas, búsquedas y coordenadas no se
  guardan), código, bytes, tiempo, navegador y `cf-ray`. `log_not_found off`: el registro de errores, que copia la
  petición entera, no apunta los «no encontrado»; sí los fallos al hablar con PHP.

### El certificado de Vercel

Vercel renueva el certificado de `www.bideplus.eus` (Let's Encrypt, 90 días) con un reto HTTP a
`http://www.bideplus.eus/.well-known/acme-challenge/<ficha>`. Con `www` en casa ese reto llega aquí, y sin él Vercel
se quedaría sin certificado al cabo de unos dos meses: el día que el vigía le pasara `www`, los navegadores darían
error de certificado. `nginx.conf` pasa esa ruta a la máquina de Vercel (el destino CNAME de siempre, con el nombre
`www.bideplus.eus`); el nombre se resuelve en cada petición con el DNS de Docker, así que nginx arranca aunque no haya
red. Probado el 6-12-2026: una ficha inventada vuelve con el 404 de Vercel (2890 bytes), no con el de nginx.

Lo vigilan `smoke.sh paridad` (sección 5) y el flujo de cada noche: si al certificado de Vercel le quedan menos de 25
días, sale «MAL» o el flujo en rojo. Entonces el reenvío no basta y hay que dejar que Vercel lo renueve con `www`
apuntando a él: `./bin/cambio.sh vercel`, esperar a que Vercel enseñe el certificado nuevo (Settings › Domains del
proyecto, o la paridad), y `docker compose run --rm almacen copiar && ./bin/cambio.sh casa`. Si cambia el destino de
Vercel (`VERCEL_CNAME`), cámbialo también en `nginx.conf`.

### Lo de cada versión (`casa/nginx-http.conf` y `casa/nginx-server.conf`)

Los genera `bideplus/scripts/build-nginx-conf.php` desde `vercel.json` al empaquetar; si `vercel.json` trae algo que
no sabe traducir, falla en las pruebas del PR. `nginx.conf` los incluye con comodines
(`/srv/apps/bideplus/current/casa/nginx-http*.conf` en `http` y `nginx-server*.conf` en `server`): sin versión,
nginx arranca igual y todo da 404. Llevan las cabeceras de `vercel.json` (las comunes tal cual; las de algunas rutas,
en tablas `map`), los ficheros sin regla con
`Cache-Control: public, max-age=0, must-revalidate`, las redirecciones y reescrituras de antes de «filesystem», las
dos funciones (`/api/index.php` y `/api/shell.php`) como `location` internas con `VERCEL_GIT_COMMIT_SHA`, y
`try_files` con las rutas de después de «filesystem». No se editan a mano.

```bash
cat /srv/apps/bideplus/current/casa/nginx-server.conf
```

```bash
cat /srv/apps/bideplus/current/casa/version.json
```

### Probar y recargar a mano

`deploy.sh` ya prueba y recarga nginx con cada versión. Tras cambiar `nginx/` con `git pull`:

```bash
docker compose exec web nginx -t -c /etc/nginx/bideplus/nginx.conf
```

```bash
docker compose exec web nginx -c /etc/nginx/bideplus/nginx.conf -s reload
```

## 14. PHP-FPM y Redis: la configuración

`app` es PHP-FPM 8.3 (el de las pruebas), construido con `php/Dockerfile` sobre `php:8.3-fpm-alpine`, con OPcache y
`fcgi` (para su comprobación de salud). La configuración va dentro de la imagen: cambiarla exige reconstruir
(sección 16).

| Fichero | Ajustes |
|---|---|
| `php/php.ini` | `date.timezone = UTC` (la app pone Madrid), `memory_limit = 256M`, `max_execution_time = 300`, sin `expose_php` ni errores en pantalla, errores a la salida del contenedor, `post_max_size = 2M`, `upload_max_filesize = 1M` |
| `php/php.ini` (OPcache) | activada, 192 MB, 16 MB de cadenas, 20000 ficheros, `validate_timestamps = 0` (cada versión es una carpeta que no cambia; `deploy.sh` recarga PHP-FPM y la caché empieza de cero), `realpath_cache` 4096K y 600 s |
| `php/fpm.conf` | `pm = dynamic`, 32 procesos como mucho (unos 60 MB cada uno), 6 al arrancar, 4–12 libres, cada proceso se renueva tras 2000 peticiones, tope de 300 s por petición (el de Vercel; el cron puede tardar), al recargar espera hasta 30 s a que acaben las peticiones en curso (`process_control_timeout`), `clear_env = no`, salida de los procesos al registro, `ping.path = /ping` |

Más procesos que núcleos porque las peticiones esperan sobre todo a los feeds de fuera. Para recargar PHP-FPM sin
cortar peticiones (lo mismo que hace `deploy.sh`):

```bash
docker compose kill -s USR2 app
```

`redis/redis.conf` (solo fase 2): sin puerto publicado (solo la red de Docker de BidePlus), AOF cada segundo
(`appendonly yes`, `appendfsync everysec`) y foto cada 15 minutos con cambios (`save 900 1`), datos en `/data`, 256 MB
como mucho y `noeviction` (si se llenara, fallan las escrituras; nunca borra claves).

## 15. Actualizar la infraestructura y la app

En `serverplusa`, la infraestructura de BidePlus (compose, guiones, nginx, PHP, systemd) es un clon parcial de git en
`/srv/infra/bideplus-src`, y `/srv/infra/bideplus` apunta a su carpeta. La app se actualiza sola.

### La app

Automática: GitHub sube el paquete a R2 (y su copia cifrada a la release «casa») tras cada despliegue y
`bideplus-deploy.timer` lo pone en 5 minutos como
mucho (sección 4). Para verla: `./bin/deploy.sh estado`. Para adelantarla:
`systemctl start bideplus-deploy.service`. Para una versión mala: `./bin/deploy.sh atras`.

### La infraestructura

No edites nada en `/srv/infra/bideplus` salvo `.env`: el resto es git, y un cambio local estorba al `git pull`. Los
cambios van por el repo (PR a master). Para traerlos:

```bash
cd /srv/infra/bideplus-src && git pull
```

```bash
git -C /srv/infra/bideplus-src log --oneline -5
```

Qué hacer después, según lo que haya cambiado:

| Cambió | Qué hacer |
|---|---|
| `bin/*.sh`, `bin/almacen.php` | nada: la siguiente pasada usa el nuevo |
| `nginx/nginx.conf`, `nginx/php.conf` | probar y recargar nginx (sección 13) |
| `php/` (Dockerfile, `php.ini`, `fpm.conf`) | reconstruir y recrear `app` (sección 16) |
| `docker-compose.yml` | `docker compose up -d` (recrea solo lo que cambió) |
| `redis/redis.conf` (fase 2) | `docker compose up -d --force-recreate redis`: un fichero montado suelto no ve el cambio de git |
| `systemd/` | volver a copiar las unidades, `systemctl daemon-reload` y reiniciar el temporizador (sección 12) |
| `.env.example` o `.env.trabajos.example` | ver si hay variables nuevas y añadirlas a `.env` |
| `trabajos/`, `docker-compose.trabajos.yml` | si están encendidos, `systemctl restart bideplus-captura.service` (reconstruye la imagen) |
| `host/cake@.service` | volver a copiarla, `systemctl daemon-reload` y `systemctl restart cake@<interfaz>` |
| `README.md`, `DOMINGO.md`, `EMERGENCIAS.md` | nada |

Ver variables de `.env.example` que no están en `.env`:

```bash
comm -23 <(sed -n 's/^\([A-Z_]*\)=.*/\1/p' .env.example | sort -u) <(sed -n 's/^\([A-Z_]*\)=.*/\1/p' .env | sort -u)
```

Recrear `app`, `web` o `tunnel` corta unos segundos. La caché de Cloudflare sigue sirviendo lo que tenga guardado; si
el cambio es delicado, pasa antes `www` a Vercel (sección 16).

## 16. Actualizar las imágenes de Docker

Las imágenes de BidePlus en `serverplusa` están fijadas en `docker-compose.yml`. Una etiqueta nueva se cambia en el
repo, nunca a mano en el servidor.

| Servicio | Imagen | Fijada a | Cómo se actualiza |
|---|---|---|---|
| `web` | `nginx:1.30-alpine` | la rama 1.30 | `docker compose pull web` trae los parches de 1.30; otra rama, en el repo |
| `app`, `almacen` | `bideplus-php:8.3`, de `php:8.3-fpm-alpine` | la rama 8.3 | `docker compose build --pull app` |
| `tunnel` | `cloudflare/cloudflared:2026.12.0` | versión exacta, sin actualización automática | etiqueta nueva en el repo, `git pull`, `docker compose pull tunnel` |
| `redis` (fase 2) | `redis:7.4-alpine` | la rama 7.4 | `docker compose pull redis` |
| `srh` (fase 2) | `hiett/serverless-redis-http:0.0.10` | versión exacta | etiqueta nueva en el repo |
| `captura`, `recalibrado` | `bideplus-trabajos:8.3`, de `bideplus-php:8.3` | — | se reconstruye con `systemctl restart bideplus-captura.service` |

Procedimiento seguro (los usuarios no notan nada):

1. `www` a Vercel, con tiempo por delante. El vigía no la trae de vuelta (la pusiste tú). Con la fase 2, mira la
   sección 20.

   ```bash
   ./bin/cambio.sh vercel
   ```

2. Espera unos 5 minutos (lo que tardan en caducar las respuestas DNS) y trae o construye la imagen:

   ```bash
   docker compose pull web tunnel
   ```

   ```bash
   docker compose build --pull app
   ```

3. Recrea lo que haya cambiado y mira que todo esté «Up» y sano:

   ```bash
   docker compose up -d
   ```

   ```bash
   docker compose ps
   ```

4. Pruebas en local y por Cloudflare:

   ```bash
   ./bin/smoke.sh
   ```

   ```bash
   ./bin/smoke.sh https://casa.bideplus.eus
   ```

5. Fuera de una franja de bloqueos del fútbol (`./bin/vigia.sh estado` o hayahora.futbol), `www` a casa:

   ```bash
   ./bin/cambio.sh casa
   ```

6. Si los trabajos están encendidos, reconstrúyelos sobre la imagen nueva, y borra las imágenes viejas:

   ```bash
   systemctl restart bideplus-captura.service
   ```

   ```bash
   docker image prune -f
   ```

Si algo sale mal en el paso 3 o 4, `www` sigue en Vercel: no hay prisa. Vuelve a la etiqueta anterior en el repo.

## 17. Actualizar el sistema y reiniciar

`serverplusa` es Debian. Reiniciarlo, o actualizar Docker, deja sin servicio un rato a BidePlus y también a Plusa.
El vigía no puede actuar con el portátil apagado, así que antes se pasa `www` a Vercel a mano.

```bash
apt update
```

```bash
apt list --upgradable
```

```bash
apt upgrade
```

Si la lista trae los paquetes de Docker (reinician todos los contenedores) o un núcleo nuevo (hay que reiniciar), haz
antes el paso «Antes de reiniciar». Cómo se instaló Docker en el servidor no consta en el repo.

### Antes de reiniciar

1. `www` a Vercel:

   ```bash
   ./bin/cambio.sh vercel
   ```

2. Con la fase 2: una última reserva (como hace el vigía al salir). Después, la de cada 10 minutos se para sola
   mientras `www` vaya a Vercel, también tras el arranque:

   ```bash
   docker compose run --rm almacen reserva
   ```

3. No hagas `docker compose stop` antes: con `restart: unless-stopped`, un contenedor parado a mano no vuelve solo
   tras el arranque (si lo hiciste, después `docker compose up -d`).

4. Espera unos 5 minutos y reinicia:

   ```bash
   systemctl reboot
   ```

### Después de reiniciar

Docker vuelve a levantar `web`, `app` y `tunnel` (y `redis` y `srh` en la fase 2). Los temporizadores arrancan solos
(despliegue a los 2 minutos, vigía a los 3).

```bash
cd /srv/infra/bideplus && docker compose ps
```

```bash
systemctl list-timers 'bideplus-*' red-vigilante.timer
```

```bash
./bin/smoke.sh https://casa.bideplus.eus
```

Con la fase 2, suma a casa lo que Vercel escribió en Upstash:

```bash
docker compose run --rm almacen copiar
```

Fuera de una franja de bloqueos del fútbol, `www` a casa:

```bash
./bin/cambio.sh casa
```

La reserva vuelve sola en su siguiente pasada, al ver `www` en casa.

Si el portátil no vuelve, o se ha caído todo: [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md), partes A y F.
Para que vuelva solo tras un corte de luz, la BIOS tiene que encender al volver la corriente (parte A).

## 18. Rutina diaria y semanal

Comprobaciones de BidePlus en `serverplusa`, desde `/srv/infra/bideplus`. Los avisos automáticos (UptimeRobot,
healthchecks.io, GitHub) están en [VIGILANCIA.md](VIGILANCIA.md).

### Cada día (2 minutos)

```bash
./bin/deploy.sh estado
```

«servida» tiene que ser la versión de anoche (su commit es el de Vercel), «retenidas», «ninguna», y la línea de GitHub,
«segunda vía lista».

```bash
./bin/vigia.sh estado
```

Lo normal: «va a CASA», «casa responde por Cloudflare desde aquí» y «nada que nos afecte». En día de partido puede
estar en Vercel por el vigía: es lo esperado.

```bash
./bin/smoke.sh https://www.bideplus.eus
```

Solo con `www` en casa; con `www` en Vercel, usa `https://casa.bideplus.eus`. Tiene que acabar en `RESULTADO: bien`.

```bash
systemctl list-timers 'bideplus-*' red-vigilante.timer
```

Cuatro temporizadores (despliegue, copia, vigía y la reserva de la fase 2; cinco con el recalibrado), con su última
pasada reciente.

```bash
systemctl list-units --failed 'bideplus-*'
```

Tiene que salir vacío.

### Cada semana

```bash
df -h / /srv /var
```

`deploy.sh` necesita 3000 MB libres en `/srv/apps/bideplus`; los trabajos avisan al pasar del 80 %.

```bash
docker stats --no-stream
```

Mira `app` frente a sus 7 CPU (700 %) y 3 GiB. En reposo, ~0,01 % y ~37 MiB.

```bash
journalctl -u bideplus-backup -n 5
```

```bash
rclone lsf "$(sed -n 's/^BACKUP_REMOTO=//p' .env | tail -n 1 | tr -d "\"'")" --include 'bideplus-*.tar.gz.age' | sort | tail -n 7
```

Una copia por día y la de hoy (o la de anoche) presente.

```bash
rclone cat r2casa:bideplus-casa/latest.json
```

Su `version` tiene que ser la «servida» de `deploy.sh estado` (si `R2_REMOTO` no es el de por defecto, usa el suyo).

```bash
docker system df
```

```bash
journalctl --disk-usage
```

```bash
apt list --upgradable
```

Con los trabajos encendidos, además `./bin/trabajos.sh estado` (sección 21).

### Cada mes

- Probar que una copia se abre (sección 19).
- Revisar caducidades: el token de los trabajos caduca al año (README); de los demás, mira [CUENTAS.md](CUENTAS.md).

## 19. Copias y restauración

La copia de BidePlus en `serverplusa` la hace `bin/backup.sh` (sección 9) cada noche a las 03:45.

### Qué se guarda y qué no

| Se guarda | No se guarda |
|---|---|
| `.env` (como `bideplus/env`, con las claves de los trabajos) | la app y sus versiones: están en R2 (4 últimas) y en GitHub |
| `rclone.conf` (como `bideplus/rclone.conf`): los accesos a R2 y a Drive | el estado del vigía y `reserva.json`: se rehacen solos |
| fase 2: Redis (`bideplus/redis-dump.rdb`, foto con `BGSAVE`) | `historial/trabajo/` y `historial/estado/`: se rehacen |
| aparte y sin cifrar: el historial de los trabajos, en `<BACKUP_REMOTO>/historial` (sección 9, paso 6) | `casa-age.key`, la clave de la segunda vía: se hace otra (sección 4) |

Dónde: el remoto de rclone de `BACKUP_REMOTO` (Google Drive, el mismo que Plusa, carpeta propia), ficheros
`bideplus-AAAAMMDD-HHMM.tar.gz.age`, cifrados con age para `BACKUP_AGE_RECIPIENT`. Retención: 30 días (`backup.sh`
borra los más viejos en cada pasada). Para abrirlos hace falta la clave **privada** de age; dónde se guarda no consta
en el repo, pero no puede estar solo en el portátil (EMERGENCIAS.md, parte F).

### Hacer una copia ahora

```bash
systemctl start bideplus-backup.service && journalctl -u bideplus-backup -n 5
```

### Probar una copia (sin sacar nada)

Donde tengas la clave privada y rclone con el remoto de las copias. `<remoto>` es el valor de `BACKUP_REMOTO`.

```bash
rclone lsf <remoto> --include 'bideplus-*.tar.gz.age' | sort | tail -n 3
```

```bash
rclone copyto <remoto>/bideplus-AAAAMMDD-HHMM.tar.gz.age /tmp/copia-bideplus.age
```

```bash
age -d -i /ruta/a/clave-privada.txt /tmp/copia-bideplus.age | tar -tzv
```

Tiene que listar `bideplus/env`, `bideplus/rclone.conf` y, en la fase 2, `bideplus/redis-dump.rdb`. Después,
bórrala:

```bash
rm -f /tmp/copia-bideplus.age
```

### Restaurar `.env` en el mismo servidor

Con la copia ya bajada a `/tmp/copia-bideplus.age` (como arriba) y la clave privada en el servidor:

```bash
cd /tmp && age -d -i /ruta/a/clave-privada.txt /tmp/copia-bideplus.age | tar -xz
```

```bash
install -m 600 /tmp/bideplus/env /srv/infra/bideplus/.env
```

```bash
cd /srv/infra/bideplus && docker compose up -d && ./bin/check-env.sh
```

Después borra lo sacado, que lleva todas las claves (y la clave privada, si no vive en el servidor):

```bash
rm -rf /tmp/bideplus /tmp/copia-bideplus.age
```

### Restaurar el historial de los trabajos

Con la captura parada (`systemctl stop bideplus-captura`). Los `.jsonl` sueltos que hay en Drive son de antes del
22-12-2026 y no valen: los buenos van en `acumulados-AAAAMMDD.tar.xz`, uno por noche. Coge el último que pese como los
de antes (`rclone ls <remoto>/historial --include '/acumulados*.tar.xz'`).

```bash
rclone copy <remoto>/historial /srv/data/bideplus-historial --exclude 'acumulados/**.jsonl' --exclude 'acumulados*.tar.xz'
```

```bash
rclone cat <remoto>/historial/acumulados-AAAAMMDD.tar.xz | tar -xJ -C /srv/data/bideplus-historial
```

### Restaurar Redis (fase 2)

Lo más directo: Upstash tiene la reserva (claves de avisos, suscritos y novedades avisadas; como mucho 10 minutos
atrás). Con Redis vacío y `srh` en marcha:

```bash
docker compose run --rm almacen copiar
```

Con el `redis-dump.rdb` de la copia (más completo: también los avisos de llegada pendientes, los límites y el
directo), con `bin/restaurar-redis.sh`. **No basta con dejar `dump.rdb` en `/srv/data/bideplus-redis`**: con
`appendonly yes` (`redis/redis.conf`), Redis arranca desde su AOF (`appendonlydir`); si no lo hay, arranca vacío,
crea uno vacío y al rato machaca `dump.rdb`. Probado el 6-12-2026 con Redis 7: 0 claves.

El guion para `srh` y `redis`, aparta los datos de ahora en `/srv/data/bideplus-redis.antes-<fecha>`, arranca Redis
una vez con `--appendonly no` (sí carga `dump.rdb`), enciende el AOF en caliente (lo reescribe desde lo cargado), lo
apaga guardando y lo arranca normal. Si algo falla, vuelve a poner los datos de antes. Tarda menos de un minuto, en el
que la app va sin almacén. Probado el 6-12-2026 con `redis:7.4-alpine`: 62 de 62 claves, con sus caducidades; con una
copia rota, deshace y deja lo de antes.

```bash
cd /tmp && age -d -i /ruta/a/clave-privada.txt /tmp/copia-bideplus.age | tar -xz
```

```bash
cd /srv/infra/bideplus && ./bin/restaurar-redis.sh /tmp/bideplus/redis-dump.rdb
```

```bash
docker compose run --rm almacen contar
```

Si lo das por bueno, borra lo apartado (`rm -rf /srv/data/bideplus-redis.antes-<fecha>`) y lo sacado de la copia
(`rm -rf /tmp/bideplus /tmp/copia-bideplus.age`).

### Restaurar `rclone.conf`

Sin él, casa no baja versiones de R2 ni sube copias. Con la copia sacada en `/tmp/bideplus` (como arriba):

```bash
install -D -m 600 /tmp/bideplus/rclone.conf /root/.config/rclone/rclone.conf
```

```bash
rclone lsf "$(sed -n 's/^R2_REMOTO=//p' /srv/infra/bideplus/.env)" | head -n 3
```

### Todo el portátil

Casa en otra máquina: [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md), parte F.

## 20. Fase 2: Redis en casa en vez de Upstash

**Puesta el domingo 6-12-2026 por la tarde**, con `www` ya en casa desde la mañana. Desde entonces la app de casa usa
un Redis en `serverplusa` (servicios `redis` y `srh`) y Upstash es solo la reserva para Vercel. El porqué (dinero,
velocidad, sin código nuevo) está en [README.md](../infra/serverplusa/README.md), «Fase 2»; el guion original, en
DOMINGO.md, bloque 8. Esta sección es el guion tal como se hizo, por si hay que repetirlo en otra máquina.

### Qué cambia

| Antes | Con la fase 2 |
|---|---|
| `STORE_URL`/`STORE_TOKEN` = Upstash | `STORE_URL=http://srh:80` y `STORE_TOKEN` = `REDIS_REST_TOKEN` |
| — | `UPSTASH_URL`/`UPSTASH_TOKEN`: los de Upstash, para `almacen` |
| sin perfiles | `COMPOSE_PROFILES=redis`: `redis`, `srh` y `almacen` existen |
| la copia solo lleva `.env` | también `redis-dump.rdb` |
| — | `bideplus-reserva.timer` (`bin/reserva.sh`): lo cambiado, a Upstash cada 10 minutos; en pausa mientras `www` va a Vercel |
| el vigía solo cambia el DNS | al salir, una última `almacen reserva`; al volver, `almacen copiar` y 5 pasadas más de `copiar` |
| `cambio.sh vercel` y listo | `almacen copiar` antes de `cambio.sh casa` |
| el cron podía llamar a Vercel o a casa | **el cron tiene que llegar a casa**: si llama a Vercel, el latido va a Upstash y casa no lo ve |

La app sigue hablando la API de Upstash: SRH la traduce a Redis.

### Cómo saber que está puesta

Qué almacén usa la app (sale una palabra, ningún secreto):

```bash
docker compose exec app sh -c 'case "$UPSTASH_REDIS_REST_URL" in http://srh:80) echo "app: CASA";; *) echo "app: UPSTASH";; esac'
```

Las claves a los dos lados (las de avisos, suscritos y novedades tienen que coincidir tras una reserva):

```bash
docker compose run --rm almacen contar
```

La última reserva:

```bash
journalctl -u bideplus-reserva -n 5 --no-pager
```

El 6-12-2026 salieron 68 claves copiadas de Upstash a casa y, en la primera reserva, «31 claves, 33 comandos a
Upstash».

### Antes de empezar

`www` estable en casa y el vigía tranquilo (sin bloqueos que nos afecten):

```bash
./bin/vigia.sh estado
```

```bash
./bin/deploy.sh estado && ./bin/smoke.sh https://www.bideplus.eus
```

Una copia del `.env` de antes, fuera de la carpeta:

```bash
install -m 600 .env /root/env-antes-fase2
```

### Los pasos

El orden importa: copiar, cambiar la app y copiar otra vez lo escrito entre medias. Los valores del `.env` se cambian
con una función que no los enseña en pantalla (con `nano` quedan a la vista y salen en cualquier captura):

```bash
poner() { K="$1" V="$2" awk 'BEGIN{k=ENVIRON["K"];v=ENVIRON["V"]} index($0,k"=")==1{if(!d)print k"="v;d=1;next} {print} END{if(!d)print k"="v}' .env > .env.tmp && cat .env.tmp > .env && rm -f .env.tmp; }
```

`poner CLAVE valor` cambia la línea `CLAVE=` (o la añade al final) sin tocar las demás. Solo vive en esa sesión de la
terminal: si la cierras, defínela otra vez. **Si al pegar una orden sale `^[[200~` delante y «command not found», no
se ha hecho nada: pégala otra vez.** El 6-12-2026 pasó con la línea de `poner` y la app siguió en Upstash sin que se
notara; por eso cada paso lleva su comprobación.

1. Las variables nuevas: `REDIS_REST_TOKEN` al azar y `UPSTASH_URL`/`UPSTASH_TOKEN` con lo que hoy tienen
   `STORE_URL`/`STORE_TOKEN`.

   ```bash
   poner REDIS_REST_TOKEN "$(openssl rand -hex 32)" && poner UPSTASH_URL "$(sed -n 's/^STORE_URL=//p' .env | tail -1)" && poner UPSTASH_TOKEN "$(sed -n 's/^STORE_TOKEN=//p' .env | tail -1)"
   ```

   Comprobación (las dos parejas de largos iguales y 64 el último; no enseña los valores):

   ```bash
   for K in STORE_URL UPSTASH_URL STORE_TOKEN UPSTASH_TOKEN REDIS_REST_TOKEN; do printf '%s %s\n' "$K" "$(sed -n "s/^$K=//p" .env | tail -1 | tr -d '\n' | wc -c)"; done
   ```

2. Apunta la clave de notificaciones de ahora:

   ```bash
   curl -s http://127.0.0.1:8090/api/push/key | jq -r '.publicKey // .key' > /root/clave-push.txt && wc -c < /root/clave-push.txt
   ```

   Unos 88 caracteres. Si sale 0 o 5 (`null`), para: la app no ve su almacén.

3. Para el vigía y el despliegue mientras dura, para que no muevan `www` ni recreen la app a mitad:

   ```bash
   systemctl stop bideplus-vigia.timer bideplus-deploy.timer
   ```

4. Redis y SRH, y la primera copia:

   ```bash
   docker compose up -d --wait redis srh
   ```

   ```bash
   docker compose run --rm almacen copiar
   ```

5. La app a Redis y la segunda copia (lo escrito entre medias):

   ```bash
   poner STORE_URL "http://srh:80" && poner STORE_TOKEN "$(sed -n 's/^REDIS_REST_TOKEN=//p' .env | tail -1)" && poner COMPOSE_PROFILES redis
   ```

   Comprobación antes de tocar la app. Tienen que salir `1`, `1` y «token: bien»:

   ```bash
   grep -c '^STORE_URL=http://srh:80$' .env; grep -c '^COMPOSE_PROFILES=redis$' .env; [ -n "$(sed -n 's/^STORE_TOKEN=//p' .env)" ] && [ "$(sed -n 's/^STORE_TOKEN=//p' .env)" = "$(sed -n 's/^REDIS_REST_TOKEN=//p' .env | tail -1)" ] && echo "token: bien" || echo "token: MAL"
   ```

   ```bash
   docker compose up -d app && docker compose run --rm almacen copiar
   ```

   En la app tiene que salir `Recreated` o `Started`. Si sale `Running`, compose no ha visto el cambio del `.env`:
   repite la comprobación de arriba.

6. Comprobaciones: qué almacén usa la app («app: CASA», la orden de «Cómo saber que está puesta»), la misma clave de
   notificaciones, las cuentas a los dos lados y las pruebas de humo.

   ```bash
   [ "$(curl -s http://127.0.0.1:8090/api/push/key | jq -r '.publicKey // .key')" = "$(cat /root/clave-push.txt)" ] && echo "bien: la misma clave" || echo "MAL: otra clave"
   ```

   ```bash
   docker compose run --rm almacen contar && ./bin/smoke.sh https://www.bideplus.eus
   ```

   Con «MAL: otra clave», vuelta atrás enseguida (abajo): con otra clave los avisos no llegan.

7. La reserva en Upstash cada 10 minutos, una a mano para verla, y el vigía y el despliegue otra vez:

   ```bash
   cp systemd/bideplus-reserva.* /etc/systemd/system/ && systemctl daemon-reload && systemctl enable --now bideplus-reserva.timer
   ```

   ```bash
   systemctl start bideplus-reserva.service && journalctl -u bideplus-reserva -n 5 --no-pager
   ```

   ```bash
   systemctl start bideplus-vigia.timer bideplus-deploy.timer && systemctl list-timers 'bideplus-*' --no-pager
   ```

   Justo después de arrancarlos, `vigia` y `deploy` salen sin próxima hora (`-`) porque están corriendo; a los pocos
   minutos ya la tienen.

8. Una copia con Redis dentro:

   ```bash
   systemctl start bideplus-backup.service && journalctl -u bideplus-backup -n 8 --no-pager
   ```

9. Desde fuera, el latido del cron lo escribe ya casa: tras recrear la app, `cronSeconds` de
   `https://www.bideplus.eus/api/status` vuelve a contar desde 0 en el primer minuto y no pasa de 600.

### Vuelta atrás a Upstash (sin tocar el DNS)

DOMINGO.md, bloque 8, da tres pasos (reserva, `.env` y recrear `app`). Hay que apagar también la reserva y el perfil:
si no, la reserva y el vigía seguirían mandando a Upstash lo de un Redis que ya no se usa, y la reserva borra en
Upstash lo que caduca en casa.

```bash
systemctl disable --now bideplus-reserva.timer
```

Con `RESERVA_PING_URL`, pausa esa comprobación en healthchecks.io (o quítala de `.env` y bórrala allí): si no, avisa
a los 10 minutos de que la reserva ya no corre.

```bash
docker compose run --rm almacen reserva
```

En `.env`, `STORE_URL` y `STORE_TOKEN` otra vez con los de Upstash, y sin `COMPOSE_PROFILES`:

```bash
poner STORE_URL "$(sed -n 's/^UPSTASH_URL=//p' .env | tail -1)" && poner STORE_TOKEN "$(sed -n 's/^UPSTASH_TOKEN=//p' .env | tail -1)" && sed -i 's/^COMPOSE_PROFILES=/#COMPOSE_PROFILES=/' .env
```

```bash
docker compose up -d app
```

```bash
docker compose --profile redis run --rm almacen reserva
```

La segunda reserva recoge lo escrito en casa entre la primera y el cambio (se puede repetir). Después, «app: UPSTASH»
con la orden de «Cómo saber que está puesta», la clave (la primera orden del paso 6) y
`./bin/smoke.sh https://www.bideplus.eus`. Si quieres, Redis parado:

```bash
docker compose --profile redis stop srh redis
```

Si todo se tuerce, el `.env` de antes está en `/root/env-antes-fase2` (`install -m 600 /root/env-antes-fase2 .env` y
`docker compose up -d app`), pero lo escrito en casa desde la fase 2 solo vuelve a Upstash con la reserva.

### Día a día con la fase 2

- Pasar `www` a Vercel a mano: `docker compose run --rm almacen reserva` y `./bin/cambio.sh vercel`. Volver:
  `docker compose run --rm almacen copiar` y `./bin/cambio.sh casa`. Con el vigía no hace falta: lo hace él.
- La reserva de cada 10 minutos (`bin/reserva.sh`) pregunta antes a `cambio.sh estado` a dónde va `www`: con `www` en
  Vercel (por el vigía, por ti o desde el panel de Cloudflare) no copia nada y escribe «www va a Vercel: no se copia
  nada»; si no se sabe (sin `CF_CAMBIO_TOKEN` o sin respuesta de Cloudflare), copia como siempre. No hace falta
  pararla, ni tras un reinicio. Con `RESERVA_PING_URL` manda un ping en cada pasada, también en pausa (con el texto
  «en pausa: www va a Vercel»), y `…/fail` con la última línea de `almacen` si la copia falla.
- `docker compose up -d` sin nombres arranca también `almacen`, que sin orden acaba al momento con «uso: …»: es
  inofensivo.
- `copiar` suma y nunca borra en casa: las bajas que se dieron en Vercel mientras servía él no llegan a casa.
- El cron externo tiene que llamar a `www.bideplus.eus` (casa). Si `cronSeconds` pasa de 1200 con `www` en casa, mira
  la URL de la tarea en cron-job.org (RECETAS.md, receta 13).

## 21. Los trabajos: captura y recalibrado en casa

En `serverplusa` se puede hacer lo que hoy hace en GitHub el flujo «Ritmo de los buses»: la captura continua del
directo de todas las redes y el recalibrado de cada noche del motor de llegadas. Va en su propio compose
(`docker-compose.trabajos.yml`, proyecto `bideplus-trabajos`). A 6 de diciembre de 2026 está apagado: hace falta un
token de GitHub para encenderlo. El detalle completo (y la comparación con GitHub) está en
[README.md](../infra/serverplusa/README.md), «Captura y recalibrado en casa».

### Qué hacen

- **`captura`** (siempre en marcha, `trabajos/captura.sh`), un flujo por red, todas sacadas del registro de la app
  (`api/Networks`):
  - redes con motor (Bizkaibus; Bilbobus y Lurraldebus cuando su feed traiga vehículos): cada 20 s, en bloques de una
    hora, con las muestras y la medida de precisión de GitHub;
  - redes con GTFS-Realtime: Renfe y Renfe LD cada 10 s, las demás cada 30 s; solo se guarda lo que cambia;
  - incidencias de todas las redes cada minuto; horarios (GTFS) una vez al día, solo si cambian;
  - `vigilar`: cada hora, ping a `CAPTURA_PING_URL` («fail» si el disco pasa del 80 % o Bizkaibus lleva 2 horas sin
    bloque bueno).
- **`recalibrado`** (cada noche a las 04:20, `trabajos/recalibrado.sh` vía `bin/trabajos.sh recalibrar`): recalcula
  con los acumulados de casa y las bases de la versión servida el factor de ritmo, los tiempos por tramo, la
  corrección por viaje y la vuelta anterior del bus, y saca el informe de precisión. Renfe, con las capturas de casa
  de los últimos 28 días (`capturas/renfe/`), su `segment-drifts.json`, con el mismo script que GitHub. Con
  `TRABAJOS_PUBLICAR=1` lo sube al motor.
- Todo queda en `/srv/data/bideplus-historial`: `capturas/<red>/<AAAA-MM>/vm-<AAAAMMDD-HHMM>.tar.xz`, `avisos/`,
  `gtfs/`, `acumulados/<red>/` (podados como en GitHub, más una copia completa por meses), `recalibrado/<AAAAMMDD>/`
  (`resumen.md` y `fallos`), `trabajo/` y `estado/`.
- Memoria: captura con tope de 4 GB (unos 2,2 GB unos segundos al cerrar cada hora el bloque de Bizkaibus);
  recalibrado con 8 GB (3 GB medidos con 62 días; unos 6 con 120).

### Encenderlos

1. El token, que creas tú en GitHub (no lo pegues en ningún chat): *Settings › Developer settings › Personal access
   tokens › Fine-grained tokens*, nombre `serverplusa-trabajos`, caducidad 1 año, solo el repositorio del motor
   (`bideplus-engine`), *Contents › Read and write*.
2. Ficheros al día y las variables nuevas al final de `.env`:

   ```bash
   cd /srv/infra/bideplus-src && git pull
   ```

   ```bash
   cd /srv/infra/bideplus && cat .env.trabajos.example >> .env && nano .env
   ```

   El token en `GITHUB_TRABAJOS_TOKEN` y `TRABAJOS_PUBLICAR=0`. Opcionales: `CAPTURA_PING_URL` (healthchecks.io,
   periodo 1 hora, gracia 30 min), `RECALIBRADO_PING_URL` (periodo 1 día, gracia 2 horas) y `NAP_API_KEY`.
3. Preparar, justo antes de encender (unos 2 minutos y 400 MB):

   ```bash
   ./bin/trabajos.sh preparar
   ```

4. Instalar y encender:

   ```bash
   cp systemd/bideplus-captura.service systemd/bideplus-recalibrado.* /etc/systemd/system/ && systemctl daemon-reload
   ```

   ```bash
   systemctl enable --now bideplus-captura.service bideplus-recalibrado.timer
   ```

Comprobación, pasada la siguiente hora en punto:

```bash
./bin/trabajos.sh estado
```

```bash
docker compose -f docker-compose.trabajos.yml logs --tail 50 captura
```

Con `TRABAJOS_PUBLICAR=0` casa no sube nada y GitHub sigue como siempre: se comparan dos días enteros con
`./bin/trabajos.sh comparar AAAA-MM-DD`. Solo cuando cuadre se apaga la captura de GitHub y se pone
`TRABAJOS_PUBLICAR=1` (README, «Apagar la captura de GitHub»). Nunca deben subir al motor los dos a la vez.

### Apagarlos

```bash
systemctl disable --now bideplus-captura.service bideplus-recalibrado.timer
```

Si GitHub tiene que seguir con lo capturado en casa: `GITHUB_DEVOLVER_TOKEN` en `.env` (token con *Contents › Read and
write* en el repositorio de la app), `./bin/trabajos.sh devolver`, borrar después ese token de `.env` y de GitHub, y
volver a activar el flujo «Ritmo de los buses (k)» en GitHub (README, «Volver a GitHub si casa falla»).

### Día a día

- `./bin/trabajos.sh estado`; el recalibrado de anoche en `journalctl -u bideplus-recalibrado -n 100` y en
  `/srv/data/bideplus-historial/recalibrado/AAAAMMDD/resumen.md`; a mano, `./bin/trabajos.sh recalibrar`.
- Tras un `git pull` que cambie `trabajos/`: `systemctl restart bideplus-captura.service`. Un reinicio no pierde nada:
  lo que quedó a medias se procesa al arrancar.

## 22. El fútbol y el vigía a fondo

`www.bideplus.eus` llega a casa por IPs de Cloudflare. Los días de partido, los operadores españoles bloquean IPs de
Cloudflare por orden judicial (LaLiga), y quien use un operador que bloquee la nuestra no llega a casa. Vercel no lo
sufre. El vigía (`bin/vigia.sh`, sección 7) pasa `www` a Vercel cuando toca y la trae de vuelta.

### Lo que se sabe de los bloqueos (DOMINGO.md, bloque 7)

- Bloquean Movistar, Orange, Vodafone, MásMóvil y DIGI, desde el primer partido hasta el último: en el último mes, los
  sábados de 18:10 a 00:20, los domingos desde las 13:40 o las 15:50 hasta las 00:15, y algún miércoles.
- Ya cayeron las IPs de R2 (sábado 5 de diciembre de 2026) y las de `gasolineraplus.app` (10 de octubre). El domingo
  6, desde las 17:10, las de R2 también en MásMóvil: **desde casa no se llega a R2 mientras dura el bloqueo**.
  `deploy.sh` va entonces por la segunda vía, la copia cifrada de GitHub (sección 4), y la versión nueva llega igual.
  Sin ella (sin la clave, o si GitHub tampoco responde), espera al final del bloqueo: lo dice en su registro («i/o
  timeout») y lo vuelve a intentar cada 5 minutos; con `VIGIA_FUTBOL=ip`, un lanzamiento en plena franja llega
  entonces a Vercel pero no a casa, y para ese rato, `cambio.sh vercel` (con la reserva, sección 20).
- **Cada operador bloquea su lista.** El domingo 6 a las 16:25: DIGI y Vodafone, 55 IPs de Cloudflare; Orange, 47;
  Movistar, 28; MásMóvil, ninguna. El servidor va por Euskaltel (grupo MásMóvil): desde casa no se ven los bloqueos de
  los demás. Por eso el vigía mira hayahora.futbol, que mide los cinco desde dentro de cada uno.
- hayahora.futbol solo mide las IPs que ya conoce y tarda en ver una nueva (mediana observada: unas 2 horas).

### `franja` frente a `ip`

| | `franja` (lo normal sin valor) | `ip` (el de 6-12-2026) | `no` |
|---|---|---|---|
| Sale a Vercel si… | alguna IP de `bideplus.eus` está bloqueada, o hay 5 o más IPs de Cloudflare bloqueadas en cualquier operador | alguna IP de `bideplus.eus` sale bloqueada en algún operador | solo si casa no responde desde casa |
| Horas en Vercel | toda la franja de partidos, más 30 minutos | solo mientras bloquean la nuestra, más 30 minutos | — |
| Riesgo | el menor («lo seguro», según `vigia.sh`) | si bloquean una IP nuestra que hayahora aún no conoce, los clientes de ese operador no llegan hasta que la vea (unas 2 horas de mediana); desde Euskaltel el vigía no lo nota | los bloqueos de los demás operadores no se ven nunca |
| Coste | más uso de Vercel esas horas | menos | el mínimo |

En los tres modos, el vigía también sale si casa no responde por Cloudflare desde el servidor (2 fallos seguidos),
y sin dato reciente de hayahora decide solo con lo de casa. Vuelve tras 15 pasadas buenas seguidas (unos 30 minutos).

### Cambiar de modo

El vigía lee `.env` en cada pasada: no hay que reiniciar nada.

```bash
grep '^VIGIA_FUTBOL=' .env
```

```bash
sed -i 's/^VIGIA_FUTBOL=.*/VIGIA_FUTBOL=franja/' .env
```

```bash
./bin/vigia.sh estado
```

La línea del fútbol tiene que decir el modo nuevo: «fútbol (franja): …». Para volver a `ip`, la misma orden con
`VIGIA_FUTBOL=ip`. Si la línea no existe en `.env`, añádela con `nano .env`.

### Cambiar los umbrales

`VIGIA_FALLOS`, `VIGIA_ACIERTOS`, `VIGIA_FUTBOL_MINIMO`, `VIGIA_FUTBOL_CADA` y `VIGIA_FUTBOL_VIEJO` no se leen de
`.env`: solo del entorno del proceso. Se ponen en la unidad con un fichero aparte de systemd (`[Service]` y una línea
`Environment=VIGIA_ACIERTOS=30`, por ejemplo):

```bash
systemctl edit bideplus-vigia.service
```

### Si el vigía se porta mal

| Lo que ves | Qué hacer |
|---|---|
| `www` en Vercel y quieres que se quede | `./bin/vigia.sh olvidar` |
| quieres que no haga nada un rato | `systemctl stop bideplus-vigia.timer` (y `start` después) |
| `www` en Vercel por el vigía y no vuelve | `./bin/vigia.sh estado`: si el fútbol sigue, es lo esperado; si «casa NO responde», mira el túnel y el DNS (abajo); si el registro dice «cambio.sh casa no ha salido bien», prueba `./bin/smoke.sh https://casa.bideplus.eus` |
| sale y vuelve una y otra vez | `journalctl -u bideplus-vigia --since today`; sube `VIGIA_ACIERTOS` o pasa a `franja` |
| «AVISO: no se ha podido descargar …hayahora…» | hayahora.futbol caído o sin red: en cualquier modo decide solo con lo de casa; si dura en plena franja de partidos, `./bin/cambio.sh vercel` a mano y `./bin/cambio.sh casa` al acabar |
| healthchecks avisa de que no llegan pings | el temporizador no corre, casa no tiene internet o `www` va a «otro sitio»: `systemctl status bideplus-vigia.timer` y `./bin/cambio.sh estado` |

### El DNS del servidor y `bideplus.eus`

El vigía y `cambio.sh` prueban casa por las IPs que da el DNS del servidor para `casa.bideplus.eus`. En
`serverplusa`, `/etc/resolv.conf` lo gestiona Tailscale (MagicDNS) y `bideplus.eus` se pregunta a un nameserver de
Cloudflare puesto en el panel de Tailscale › DNS como split DNS, restringido a `bideplus.eus`: había resolvedores que
aún daban la IP vieja de aparcamiento de DonDominio. Si alguien lo quita, el vigía cree que casa está caída y deja
`www` en Vercel (seguro, pero no vuelve). `resolvectl` no está instalado. Para comprobarlo:

```bash
getent ahostsv4 casa.bideplus.eus
```

```bash
curl -sS -o /dev/null -D - https://casa.bideplus.eus/api/status | grep -i '^cf-ray'
```

Si la segunda saca una línea `cf-ray`, el servidor llega a casa por Cloudflare. Si no, revisa el split DNS en el panel
de Tailscale (EMERGENCIAS.md, parte C).

## 23. Problemas frecuentes: síntoma, causa y órdenes

Para BidePlus en `serverplusa`, desde `/srv/infra/bideplus`. Si la web está caída para los usuarios, primero
[EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md) (la gente a Vercel con `./bin/cambio.sh vercel` y después lo
demás).

| Síntoma | Causa probable | Órdenes |
|---|---|---|
| `deploy.sh estado` enseña una versión vieja; healthchecks del despliegue en rojo | sin acceso a R2, disco, versión retenida o que no pasa las pruebas | `journalctl -u bideplus-deploy -n 30`; `rclone lsf r2casa:bideplus-casa`; `df -h /srv`; `cat /srv/apps/bideplus/retenida` |
| `deploy.sh`: «no se puede leer latest.json … i/o timeout» un día de partido | el bloqueo de LaLiga a las IPs de R2 (también en Euskaltel) y la segunda vía tampoco: sin clave («sin segunda vía por GitHub») o sin respuesta de GitHub («ni casa.json») | `./bin/deploy.sh estado` (la línea «GitHub») y `./bin/check-env.sh`; si no, se reintenta cada 5 minutos y llega al acabar el bloqueo; si la versión urge, la gente a Vercel (EMERGENCIAS.md, parte D) |
| `deploy.sh`: «la huella de … (cifrado, de GitHub) no coincide» o «casa.json de GitHub no cuadra» | la copia de GitHub, a medio subir o rota | nada: la pasada siguiente lo vuelve a intentar; si sigue, mira la release `casa` y el paso «Copia cifrada del paquete de casa en GitHub» del flujo |
| `deploy.sh`: «no se puede abrir … con la clave …» | `CASA_AGE_RECIPIENT` en GitHub no es la pareja de `casa-age.key` | `age-keygen -y /srv/infra/bideplus/casa-age.key` y compárala con la variable; si no es, cámbiala (sección 4) |
| healthchecks del despliegue: «R2 lleva más de 24 horas sin responder» | el token o el remoto de R2, no el fútbol: las versiones llegan por GitHub | `rclone lsf r2casa:bideplus-casa`; [CUENTAS.md](CUENTAS.md), «Tokens de R2» |
| «ya hay otro despliegue en marcha» | una pasada del temporizador en curso (`deploy.sh estado` lo dice con «en marcha») | espera un minuto; `systemctl status bideplus-deploy.service` |
| «la versión … no pasa las pruebas de humo» | versión mala: casa ya volvió sola a la anterior y la retuvo | el detalle en `journalctl -u bideplus-deploy -n 80`; arreglo en GitHub (EMERGENCIAS.md, parte E) |
| «nginx no acepta la configuración de …» | la configuración generada no vale para este nginx | sigue la anterior; mira la salida de `nginx -t` en el registro y arréglalo en el repo |
| todo da 404 en casa | no hay versión puesta (`current`) | `ls -l /srv/apps/bideplus/current`; `./bin/deploy.sh` |
| 502 de nginx | `app` parado o colgado | `docker compose ps`; `docker compose logs --tail 60 app`; `docker compose up -d app` |
| `casa.bideplus.eus` no responde por Cloudflare y en local sí (`./bin/smoke.sh` bien) | túnel caído | `docker compose logs --tail 60 tunnel`; `docker compose restart tunnel`; en Cloudflare › Zero Trust › Networks › Tunnels, `serverplusa-bideplus` no debe salir «Down» |
| cualquier `docker compose` falla con «falta TUNNEL_TOKEN en .env» | carpeta equivocada o `.env` roto | `cd /srv/infra/bideplus`; `./bin/check-env.sh` |
| `cambio.sh`: «tiene N registros y se esperaba uno» | alguien tocó los registros `www` | Cloudflare › DNS: un único registro `www` |
| `cambio.sh casa`: «no responde» o «las pruebas de humo fallan» | túnel, certificado o bloqueo del fútbol | `./bin/smoke.sh https://casa.bideplus.eus`; `./bin/vigia.sh estado` |
| el vigía deja `www` en Vercel sin fútbol | casa no responde por Cloudflare desde el servidor o el split DNS no está | sección 22, «El DNS del servidor» |
| `smoke.sh`: «aviso Cloudflare no guarda la API» | falta la regla de caché, o las dos peticiones cayeron en máquinas distintas de Cloudflare | desde fuera, dos veces `curl -sI https://www.bideplus.eus/api/lines \| grep -i cf-cache-status`: si la segunda es `HIT`, está bien; si no, Cloudflare › Caching › Cache Rules (DOMINGO.md, bloque 6) |
| `smoke.sh`: «MAL» en cabeceras o caché | la configuración de nginx de la versión o `nginx/` | `cat /srv/apps/bideplus/current/casa/nginx-server.conf`; sección 13 |
| `check-env.sh` o `smoke.sh paridad`: «Vercel responde 403 con su cortafuegos» | el cortafuegos de Vercel frena la IP de casa (ráfagas de peticiones, anti-bots); no es casa | espera un rato sin lanzar nada contra Vercel y repite solo `check-env.sh`; si sigue, en Vercel › Firewall mira qué regla lo para. Las comprobaciones de GitHub siguen aunque pase |
| `check-env.sh`: «MAL la clave de notificaciones…» o «casa no da clave» | VAPID distinta o almacén inaccesible | no sigas con ningún cambio; `curl -s http://127.0.0.1:8090/api/push/key`; revisa `VAPID_*` y `STORE_*` |
| no aparece `/api/live/record` en el registro de `web` | el cron externo llama a otra dirección | tiene que llamar a `https://www.bideplus.eus/api/live/record` ([VIGILANCIA.md](VIGILANCIA.md), «El cron externo») |
| va lento; `app` cerca del 400 % de CPU o de 3 GiB | tráfico | `docker stats --no-stream`; `./bin/cambio.sh vercel` y se ajusta con calma |
| disco lleno | imágenes, registros o versiones | `df -h / /srv /var`; `docker system prune -f`; `journalctl --vacuum-size=200M` |
| la copia falla | faltan `BACKUP_*`, remoto de rclone o Docker, o no ha cabido en las 2 horas de tope | `journalctl -u bideplus-backup -n 20`; `systemctl start bideplus-backup.service` |
| los flujos de GitHub que miran producción dan 403 | Cloudflare los frena | Cloudflare › Security › Events (DOMINGO.md, bloque 7) |
| fase 2: «MAL: otra clave» | la clave VAPID no viajó al Redis de casa | vuelta atrás a Upstash enseguida (sección 20) |
| trabajos: un flujo sin bloque bueno reciente | captura parada o feed caído | `./bin/trabajos.sh estado`; `docker compose -f docker-compose.trabajos.yml logs --tail 100 captura` |

## 24. Lo que no consta en el repo

Datos de la operación de `serverplusa` que este manual no puede dar porque no están en `infra/serverplusa/` ni en el
estado del 6 de diciembre de 2026:

- El usuario de SSH y dónde se guarda la clave privada de age.
- Qué comprobaciones de healthchecks.io y UptimeRobot existen de verdad (las variables `*_PING_URL` son opcionales);
  ver [VIGILANCIA.md](VIGILANCIA.md).
- Si la cola CAKE está activada y en qué interfaz; si el portátil va por cable o por Wi-Fi.
- La zona horaria del sistema (de ella depende la hora real de la copia de las 03:45).
- Cómo se instaló Docker, y si `/srv` y `/var` son particiones aparte.
- Qué servicio lanza el cron externo de cada minuto.
