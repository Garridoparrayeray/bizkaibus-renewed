# BidePlus en serverplusa

BidePlus pasa de Vercel al portátil de casa (serverplusa), donde ya está Plusa. Vercel se queda de **reserva
caliente**: el despliegue de cada noche sigue subiendo allí, y si casa se cae, volver es cambiar un registro DNS
(`bin/cambio.sh vercel`, un minuto). El guion paso a paso, todo en un día, está en [DOMINGO.md](DOMINGO.md), y qué
hacer si algo se cae (también desde el móvil, con el portátil apagado), en [EMERGENCIAS.md](EMERGENCIAS.md).

## Cómo encaja

```
visitante ──> Cloudflare (DNS, HTTPS, caché) ──túnel──> cloudflared ──> nginx ──> PHP-FPM ──> bases SQLite
                                                        (serverplusa, Docker, aparte de Plusa)

GitHub Actions (cada noche): reconstruye bases y planificador ──> despliega en Vercel (reserva)
                                                             └──> paquete al bucket privado de R2 ──> casa lo pone
                                                                  (y cifrado a la release «casa»: si R2 no responde)
```

- **Nada se construye en casa.** La reconstrucción sigue en GitHub (gratis, repo público, con sus claves). El
  despliegue de la noche, una vez comprobado en Vercel, empaqueta exactamente lo mismo
  (`.github/scripts/paquete-casa.sh`) y lo sube a un bucket **privado** de R2: lleva el motor (privado) y Villavesas,
  así que a una release pública solo va cifrado con age para la clave del servidor (la release «casa», la segunda vía
  para cuando los bloqueos del fútbol tiran R2). Cada 5 minutos `bin/deploy.sh` mira si hay versión nueva, la baja,
  comprueba su huella, la pone y pasa las pruebas de humo; si no las pasa, vuelve sola a la anterior.
- **Las rutas salen de `vercel.json`.** `bideplus/scripts/build-nginx-conf.php` traduce sus rutas y cabeceras a nginx
  con cada versión, así que casa y Vercel sirven lo mismo (probado: las 33 rutas de `smoke.sh paridad` dan el mismo
  código que producción). Si un día `vercel.json` trae algo que no sabe traducir, falla en las pruebas del PR
  (`tests/static-checks.py`), no de noche.
- **Aparte de Plusa.** Su propio compose, su propia red de Docker, su propio túnel (`serverplusa-bideplus`) y límites
  de CPU y memoria (PHP: 4 núcleos y 3 GB; nginx: 2 y 256 MB). Plusa no se toca.
- **La IP del visitante** la pone Cloudflare (`CF-Connecting-IP`); nginx se la pasa a la app en `X-Real-IP` y
  `X-Forwarded-For` y pisa lo que mande el visitante: nadie puede saltarse los límites de altas de los avisos
  (probado).
- **La caché de Cloudflare hace casi todo el trabajo.** La app ya marca cada respuesta (salidas 10 s, estado 30 s,
  páginas y líneas 1 h, ficheros 1 día). Con la regla de caché del guion, Cloudflare las sirve y al portátil llega una
  petición por dirección y periodo, no una por visitante. Tras cada versión, `deploy.sh` vacía la caché de Cloudflare,
  como hace Vercel al desplegar (la app cuenta con eso para `/api/app/version` y las páginas). Al navegador le llega
  lo mismo que de Vercel: «public, max-age=0» en lo de la app (s-maxage va a Cloudflare en
  Cloudflare-CDN-Cache-Control, que no pasa al navegador) y «public, max-age=0, must-revalidate» en los ficheros sin
  regla.

## Qué hay aquí

| Fichero | Para qué |
|---|---|
| `bideplus/docker-compose.yml` | nginx, PHP-FPM, el túnel y (fase 2) Redis, SRH y la herramienta de copias |
| `bideplus/.env.example` | los nombres de las claves, sin valores; el `.env` de verdad solo vive en el servidor |
| `bideplus/nginx/` | lo propio del servidor (IP real, gzip, bloqueos); las rutas vienen con cada versión |
| `bideplus/php/` | PHP 8.3 (el de las pruebas) con OPcache y los procesos ajustados a feeds lentos |
| `bideplus/bin/deploy.sh` | poner versiones (de R2 o, si no responde, de la copia cifrada de GitHub), `estado`, `atras` (vuelve a la anterior y la retiene), `reanudar` |
| `bideplus/bin/smoke.sh` | pruebas de humo, y `paridad` para comparar casa con Vercel (pedido directamente) ruta a ruta y ver su certificado |
| `bideplus/bin/cambio.sh` | el cambio de `www` entre Vercel y casa, de ida y de vuelta, sin borrar el registro (sin hueco) |
| `bideplus/bin/vigia.sh` | cada 2 minutos (`bideplus-vigia.timer`): si casa no responde por Cloudflare (caídas) o hay bloqueos del fútbol en algún operador (según hayahora.futbol), `www` a Vercel, y de vuelta cuando pasan |
| `bideplus/bin/check-env.sh` | qué claves faltan (sin enseñarlas) y si la clave de los avisos es la de Vercel |
| `bideplus/bin/reserva.sh` | fase 2: la reserva a Upstash cada 10 minutos, en pausa con `www` en Vercel, con aviso a healthchecks.io |
| `bideplus/bin/restaurar-redis.sh` | fase 2: restaura Redis desde el `redis-dump.rdb` de una copia (con el AOF puesto no basta dejar el fichero) |
| `bideplus/bin/backup.sh` | `.env`, `rclone.conf` y Redis, cifrados con age y a Google Drive, como Plusa (30 días); el historial de los trabajos, aparte y sin cifrar (los acumulados, en `acumulados-AAAAMMDD.tar.xz`, 7 días) |
| `bideplus/bin/almacen.php` | fase 2: copias entre el Redis de casa y Upstash |
| `bideplus/docker-compose.trabajos.yml`, `bideplus/trabajos/` | desde el lunes: la captura continua de todas las redes y el recalibrado de cada noche, aparte de la web (ver abajo) |
| `bideplus/bin/trabajos.sh` | `preparar`, `estado`, `recalibrar`, `comparar` con GitHub y `devolver` a GitHub |
| `bideplus/systemd/` | temporizadores: despliegue (5 min), copia (03:45), reserva en Upstash (fase 2, 10 min), captura (siempre) y recalibrado (04:20) |
| `host/cake@.service` | cola CAKE en la subida: con mucha gente bajando, la latencia no se dispara |

## Fase 2: Redis en casa en vez de Upstash

La app guarda en Upstash las suscripciones a avisos, los avisos de llegada pendientes, los límites de altas y el
registro del cron. Se puede tener en casa, y conviene:

- **Dinero:** hoy Upstash cuesta 0 €, pero está al límite del plan gratis (calculado: 350.000–450.000 comandos al mes
  de 500.000; solo el cron de cada minuto gasta unos 10.000 al día). Con más gente pasaría a 2–3 $/mes, y si te quedas
  en el gratis y se acaba el cupo, los avisos dejan de ir hasta el mes siguiente. En casa: 0 € y sin tope.
- **Velocidad:** cada llamada a Upstash es una petición HTTPS a otro país (decenas de ms). En casa, menos de 1 ms.
- **Sin código nuevo:** la app sigue hablando la API de Upstash; SRH (un contenedor) la traduce a Redis. Solo cambia
  `STORE_URL` en `.env`.

**La pega es la reserva:** si casa se cae, Vercel tiene que tener las suscripciones. Por eso `almacen.php reserva`
copia a Upstash cada 10 minutos solo lo que ha cambiado de lo que Vercel necesita (clave de los avisos, suscritos y
novedades ya avisadas). Sin cambios no gasta ningún comando, salvo un latido al día para que Upstash no archive la base
gratis por falta de uso, así que Upstash se queda gratis para siempre. Lo que no se
copia dura minutos u horas (avisos de llegada, límites); tras volver a Vercel, como mucho se repetiría un aviso de
incidencia.

Probado aquí con un Upstash falso: la copia inicial suma sin pisar lo que casa ya tenga y conserva las caducidades; la
clave de los avisos sigue siendo la misma; la reserva manda 11 comandos la primera vez, 0 si no cambia nada y 2 al dar
de baja a un suscrito. **Puesta el domingo 6-12-2026 por la tarde**, horas después del cambio de DNS: desde entonces la app de casa usa
el Redis de casa y Upstash es la reserva de Vercel. El guion tal como se hizo, cómo comprobarlo y la vuelta atrás,
en [docs/CASA.md](../../docs/CASA.md), sección 20; el original, en DOMINGO.md, bloque 8.

## Captura y recalibrado en casa (desde el lunes)

Hasta ahora lo hace el workflow «Ritmo de los buses» de GitHub: trabajos de 5 h y media encadenados (con huecos
cuando GitHub retrasa o se salta uno), que bajan y suben los acumulados a la release `pace-data` cada hora (unos
390 MB/h), y solo para Bizkaibus y tres redes GTFS-Realtime. En casa lo mismo va sin parar y sin subir nada cada hora,
para **todas** las redes:

- **Redes con motor** (Bizkaibus; Bilbobus y Lurraldebus cuando su feed traiga vehículos): cada 20 s, en bloques de
  una hora, con las mismas muestras y la misma medida de precisión que en GitHub.
- **Redes con GTFS-Realtime** (Metro, Euskotren y tranvías, Renfe, Renfe LD, Dbus, Tuvisa, Álavabus, Txiktxak, SNCF…):
  Renfe y Renfe LD cada 10 s (cambian cada 20 s; GitHub las lee cada 20), las demás cada 30 s; solo se guarda lo que
  cambia, recortado a los viajes de cada red.
- **Incidencias** de todas las redes cada minuto y **horarios (GTFS)** una vez al día, solo cuando cambian.
- Todo queda en `/srv/data/bideplus-historial` (un `.tar.xz` por red y hora). Los acumulados para recalibrar se podan
  como en GitHub (120 días; las vueltas del bus, 28), y a la vez se guarda una copia **completa sin podar** por meses,
  comprimida al acabar cada mes.
- **Recalibrado** cada noche a las 04:20 con esos acumulados y las bases de la versión que se sirve; lo que sale se
  sube al motor como hacía GitHub. Renfe no tiene acumulados: su motor aprende de las capturas de los últimos 28 días
  del archivo de casa (`engine/renfe/tools/recalibrar.sh` con `CAPTURAS`, el mismo script que en GitHub).

Las redes salen del registro (`api/Networks`): una red nueva entra sola (tras el recalibrado de esa noche se reinicia
la captura). Va en su propio compose (`docker-compose.trabajos.yml`, proyecto `bideplus-trabajos`): pararlo o
reconstruirlo no toca la web. Memoria: la captura tiene un tope de 4 GB (al cerrar cada hora el bloque de Bizkaibus,
unos 2,2 GB durante unos segundos) y el recalibrado de 8 GB (medido: 3 GB con los 62 días de hoy, que serán unos
6 con 120; minuto y medio). Disco: el archivo de GitHub de
noviembre ocupa 180 MB con cuatro redes; con todas, contando horarios y la copia completa, del orden de 1–2 GB al mes:
el disco de 500 GB da para décadas. Se avisa al pasar del 80 %.

### Encenderlo

1. **El token** (lo creas tú; no lo pegues en ningún chat): en GitHub, *Settings › Developer settings › Personal
   access tokens › Fine-grained tokens › Generate new token*. Nombre `serverplusa-trabajos`, caducidad 1 año (apúntate
   renovarlo), *Repository access › Only select repositories ›* `Garridoparrayeray/bideplus-engine`, y en
   *Permissions › Repository permissions › Contents › Read and write*. Nada más.
2. Trae los ficheros nuevos y añade sus claves a `.env`:

   ```bash
   cd /srv/infra/bideplus-src && sudo git pull
   ```

   ```bash
   cd /srv/infra/bideplus && sudo sh -c 'cat .env.trabajos.example >> .env' && sudo nano .env
   ```

   Pon el token en `GITHUB_TRABAJOS_TOKEN` y deja `TRABAJOS_PUBLICAR=0`. Opcional: en healthchecks.io, dos
   comprobaciones nuevas, «captura» (periodo 1 hora, gracia 30 min) y «recalibrado» (periodo 1 día, gracia 2 horas),
   con sus direcciones en `CAPTURA_PING_URL` y `RECALIBRADO_PING_URL`.
3. Prepara (la copia de la app y el motor en `/srv/apps/bideplus-trabajos`, la imagen y los acumulados de GitHub para
   no empezar de cero; unos 2 minutos y 400 MB). Hazlo justo antes del paso 4, para que los acumulados sean los últimos:

   ```bash
   sudo ./bin/trabajos.sh preparar
   ```

4. Enciende la captura y el recalibrado:

   ```bash
   sudo cp systemd/bideplus-captura.service systemd/bideplus-recalibrado.* /etc/systemd/system/ && sudo systemctl daemon-reload
   ```

   ```bash
   sudo systemctl enable --now bideplus-captura.service bideplus-recalibrado.timer
   ```

Comprobación: pasada la siguiente hora en punto, `sudo ./bin/trabajos.sh estado` enseña un bloque reciente de
`motor-bus` y de las redes de tren; el registro va en
`sudo docker compose -f docker-compose.trabajos.yml logs --tail 50 captura`.

### Dos días comparando con GitHub

Mientras `TRABAJOS_PUBLICAR=0`, GitHub sigue capturando, recalibrando y subiendo como siempre, y casa hace lo mismo
**sin subir nada**: lo que sacaría cada noche queda en `/srv/data/bideplus-historial/recalibrado/AAAAMMDD/`. Con dos
días enteros (por ejemplo, si enciendes el lunes, el martes y el miércoles):

```bash
sudo ./bin/trabajos.sh comparar 2026-12-08
```

```bash
sudo ./bin/trabajos.sh comparar 2026-12-09
```

Lo que tiene que salir:

- **Capturas** (bloques y capturas de ese día): en las redes que captura GitHub, casa igual o más (GitHub pierde
  minutos entre un trabajo y el siguiente); Renfe y Renfe LD, bastantes más (cada 10 s). Las que tienen «—» en GitHub
  solo las captura casa.
- **Muestras con fecha de ese día** en los acumulados: casa igual o algo más que GitHub.
- **Recalibrado** de esa noche: casa recalibra a las 04:20 y GitHub hacia las 05:00 (una hora más de datos), así que
  no salen idénticos, pero casi todos los valores deben ser iguales o casi, y nada «solo en GitHub».

Si algo no cuadra (o hay «Fallos de casa esa noche»), no apagues GitHub y mírame la salida.

### Apagar la captura de GitHub

Cuando la comparación salga bien. Nunca deben subir al motor los dos a la vez: recalibrarían los mismos ficheros.

1. En GitHub, repositorio `bizkaibus-renewed` › *Actions* › «Ritmo de los buses (k)» › botón «…» › *Disable
   workflow*. Si queda alguna captura en marcha, puedes cancelarla o dejarla acabar: casa ya no usa `pace-data`.
2. En `.env`, `TRABAJOS_PUBLICAR=1`, y reinicia la captura (con esto sube también el archivo de cada hora a las releases
   `capturas-*` del motor, como hacía GitHub):

   ```bash
   sudo systemctl restart bideplus-captura.service
   ```

3. A la mañana siguiente, en el motor (`bideplus-engine`, rama `main`) tiene que estar el commit «… en serverplusa», y
   `sudo ./bin/trabajos.sh estado` sin fallos.

### Volver a GitHub si casa falla

```bash
sudo systemctl disable --now bideplus-captura.service bideplus-recalibrado.timer
```

Para que GitHub siga con lo que capturó casa y no con su `pace-data` del día en que se apagó (opcional): un token
como el de arriba pero de `Garridoparrayeray/bizkaibus-renewed` con *Contents › Read and write*, en
`GITHUB_DEVOLVER_TOKEN` de `.env`, y `sudo ./bin/trabajos.sh devolver`; después borra el token, de `.env` y de GitHub.
Por último, en *Actions* › «Ritmo de los buses (k)», *Enable workflow*: el cron horario arranca la captura y el de las
04:00 UTC recalibra.

### Día a día

- `sudo ./bin/trabajos.sh estado`: contenedor, disco, último bloque bueno de cada flujo y último recalibrado.
- El recalibrado de anoche: `sudo journalctl -u bideplus-recalibrado -n 100` y su resumen en
  `/srv/data/bideplus-historial/recalibrado/AAAAMMDD/resumen.md`; a mano, `sudo ./bin/trabajos.sh recalibrar`.
- Tras un `git pull` en `/srv/infra/bideplus-src` que cambie `trabajos/`, `sudo systemctl restart bideplus-captura`
  (reconstruye la imagen si hace falta). Un reinicio no pierde nada: lo que quedó a medias se procesa al arrancar.
- Leer el archivo: `tar -tJf /srv/data/bideplus-historial/capturas/bus/2026-12/vm-20261208-0900.tar.xz` (las capturas
  en bruto y las muestras que salieron de ellas, como en las releases de GitHub).

## Cuánto cuesta

Al mes:

| | Hoy | Con casa |
|---|---|---|
| Vercel Pro (GasolineraPlus, portfolio y BidePlus de reserva) | 20 $ | 20 $ (sin cambios) |
| Cloudflare (DNS, túnel, caché, reglas): plan gratis | 0 € | 0 € |
| R2: paquetes de BidePlus (unos 0,4 GB) y el mapa de GasolineraPlus (12 GB) | – | unos 0,05 $; un día de reportaje con el mapa, 1–5 $ en lecturas |
| Upstash | 0 € (al límite del gratis; 2–3 $ si crece) | 0 € (fase 2: Redis en casa) |
| Luz del portátil (ya encendido por Plusa; BidePlus suma unos 3–5 W) | ~1,5 € | ~2 € |
| Copias (Google Drive), vigilancia (UptimeRobot, healthchecks.io), GitHub Actions | 0 € | 0 € |
| **Total** | **~20 $ + luz** | **~20 $ + 2 € de luz + céntimos de R2** |

Una vez:

| | |
|---|---|
| SAI pequeño para el router y la ONT (el portátil ya tiene batería) | 50–90 € |
| Cable Ethernet para el portátil (el Wi-Fi es lo más frágil del montaje) | 5–10 € |

Opcional, más adelante: el reparto automático a Vercel si cae casa (Cloudflare Load Balancing, 5 $/mes; a mano es un
minuto) y un VPS para Gastro+ cuando tenga clientes que pagan (5–10 €/mes).
