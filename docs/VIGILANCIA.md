# Vigilancia: cómo saber si BidePlus va bien y cuánta gente lo usa

Qué avisa de cada cosa, cómo mirarlo a mano y dónde están las estadísticas de visitas. Las caídas se arreglan con
[EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md); la operación diaria del servidor de casa está en
[CASA.md](CASA.md).

## 1. Quién vigila qué

BidePlus (`www.bideplus.eus`) lo sirve el portátil de casa (`serverplusa`) por Cloudflare y un túnel, y Vercel es la
reserva. Cinco cosas vigilan, y cada una ve una parte distinta:

| Vigilante | Dónde corre | Qué mira | Cada cuánto | Cómo avisa | Lo que no ve |
|---|---|---|---|---|---|
| **UptimeRobot** | fuera (su nube) | que `https://www.bideplus.eus/api/status` conteste y contenga `"network"` | 5 minutos (plan gratis) | correo y app del móvil | si el directo es malo |
| **Plusa** (`plusa.es`) | el mismo portátil | sus monitores de BidePlus | cada minuto | correo al cambiar de estado | nada si cae el portátil, porque cae con él |
| **«Vigilar el directo»** (`.github/workflows/live-health.yml`) | GitHub Actions | el directo de cada red, el horario publicado y el cron externo, con `/api/status` | cada hora, de 06:23 a 21:23 UTC, y tras cada despliegue | correo de GitHub cuando sale en rojo | caídas cortas entre dos pasadas |
| **El vigía** (`infra/serverplusa/bideplus/bin/vigia.sh`) | el portátil, cada 2 minutos | que casa responda por Cloudflare y los bloqueos del fútbol | 2 minutos | lo arregla solo (pasa `www` a Vercel); correo solo con `VIGIA_PING_URL` | nada si cae el portátil |
| **Tú** | el móvil | la web con datos móviles y sin Wi-Fi | cuando haya dudas | — | — |

La regla: **si UptimeRobot avisa y Plusa no, el problema es el portátil o la conexión de casa** (Plusa cae con él).
Entonces se va a la parte A de EMERGENCIAS.md.

## 2. UptimeRobot (el único que ve el portátil desde fuera)

Está fuera de casa, así que es el que avisa cuando cae todo: la luz, internet o el portátil colgado.

Los monitores que tiene que haber:

| Monitor | Tipo | URL | Ajuste |
|---|---|---|---|
| BidePlus | **Keyword** | `https://www.bideplus.eus/api/status` | Keyword `"network"` (con las comillas). Alerta cuando **Keyword doesn't exist** (la palabra no está) |
| BidePlus casa | **Keyword** | `https://casa.bideplus.eus/api/status` | igual que el anterior |
| Plusa | HTTP(s) | `https://plusa.es/health` | contesta 200 |

**Por qué BidePlus es de tipo Keyword y no HTTP(s):** el monitor HTTP(s) de UptimeRobot pregunta con `HEAD`. Casa
contesta `200`, pero Vercel contesta `405 Method Not Allowed` a `HEAD` en `/api/status` (comprobado el 6-12-2026;
el router de la app solo acepta el método de la ruta, `bideplus/api/Core/Router.php`, y en casa el `HEAD` lo contesta
antes Cloudflare o nginx). Cuando `www` estuviera en Vercel (los días de fútbol o en una emergencia), daría una falsa caída. El de
tipo Keyword pide la página entera con `GET` y busca la palabra: así vale para casa y para Vercel.

**El error típico:** poner «Keyword has been found» en vez de «Keyword doesn't exist». Entonces avisa justo cuando va
bien. Si el monitor sale rojo con la web funcionando, revisa eso primero.

**Por qué «BidePlus casa»:** con `www` en Vercel (el fútbol, una emergencia), el monitor de `www` sigue en verde
aunque casa esté caída, y el vigía no la traería de vuelta. El de `casa.bideplus.eus` va siempre a casa por
Cloudflare. Durante un bloqueo del fútbol puede salir rojo desde las sondas de UptimeRobot que estén en España sin que
pase nada para los usuarios: mira la hora de hayahora.futbol antes de correr.

## 3. «Vigilar el directo» en GitHub

El flujo `.github/workflows/live-health.yml` («Vigilar el directo») corre a los 23 minutos de cada hora, de 06:23 a
21:23 UTC (de 07:23 a 22:23 en invierno en Madrid y de 08:23 a 23:23 en verano). Puede lanzarlo también el cron
externo con `repository_dispatch` (`live-health`), y a mano en GitHub › Actions › «Vigilar el directo» › Run workflow.
Llama a `.github/scripts/live-health.py` con la URL de `bideplus/api/Config/site.php` y todas las redes.

Sale **en rojo** (y GitHub te manda un correo) si:

- el feed de una red con directo no responde o viene vacío mientras hay al menos 3 viajes en marcha según el horario;
  las redes marcadas `live_often_empty` en su ficha de `bideplus/api/Networks` solo fallan si llevan más de 24 horas
  sin venir llenas;
- una red que empareja por viaje no encuentra ningún viaje del feed en su horario;
- los retrasos que se enseñan no son creíbles: una mediana de más de 30 minutos o un percentil 95 de más de 60 (con
  menos de 20 viajes, uno solo muy tarde no cuenta si las horas son las del operador);
- más del 15 % de las llegadas con hora del operador se apartan dos minutos o más de esa hora;
- **el cron externo lleva más de 10 minutos callado** después del latido que toca (`cronSeconds` frente a
  `cronEverySeconds`).

Las redes con error se vuelven a mirar al minuto, todas juntas, antes de dar el fallo, así que una lectura vacía suelta
no lo pone rojo. Con huelga o servicio reducido hoy (`reducedService`), un feed vacío es solo un aviso.

Un horario publicado que ya ha caducado (`publishedUntil`) también es solo un aviso: puede durar días, hasta que el
operador publique el siguiente, y «Rebuild schedule data» ya sale en rojo cada día por él («Horario publicado de cada
red»).

Para leer un fallo: GitHub › Actions › «Vigilar el directo» › la ejecución roja › el paso «Directo de cada red». El
resumen dice qué red y qué regla.

## 4. Mirarlo a mano

Desde cualquier ordenador, sin entrar al servidor:

```bash
curl -s https://www.bideplus.eus/api/status
```

Lo que tiene que salir, en una red con directo como la de Bizkaibus:

- `"ok":true` y `vehicles`, `withGps` y `fresh` por encima de 0 en horas de servicio;
- `cronSeconds` menor que `cronEverySeconds` (600) más un margen. Es el tiempo desde el último latido del cron externo.
  El latido se escribe como mucho cada 600 segundos por servidor, así que un valor entre 0 y 600 es normal; por
  encima de 1200 es que el cron no llega;
- `publishedUntil` con una fecha futura.

El significado de cada campo está en [PIEZAS.md](PIEZAS.md).

Para saber quién está sirviendo `www`:

```bash
curl -sI https://www.bideplus.eus/ | grep -iE '^(server|x-vercel-id)'
```

`server: cloudflare` sin `x-vercel-id` es casa; `server: Vercel` con `x-vercel-id` es Vercel. En el servidor, lo
mismo y más con `./bin/cambio.sh estado` y `./bin/vigia.sh estado` (ver [CASA.md](CASA.md)).

**El dominio sin `www`:** `bideplus.eus` apunta a Vercel, que contesta `308` hacia `https://www.bideplus.eus/...`.
Funciona, pero depende de Vercel: si Vercel cae, `bideplus.eus` sin `www` deja de redirigir, aunque `www` siga en
casa. Se puede quitar esa dependencia con una regla de redirección en Cloudflare (Rules › Redirect Rules) y el
registro del dominio desnudo en proxy; está pendiente.

## 5. El cron externo

El cron externo (cron-job.org) llama cada minuto a `https://www.bideplus.eus/api/live/record` con su clave
(`BIDE_CRON_SECRET`; el valor solo está en el servicio, en Vercel y en el `.env` de casa). Graba el directo en el
almacén y escribe el latido que lee `/api/status`. El mismo servicio puede lanzar en GitHub la reconstrucción de la
noche y «Vigilar el directo» a su hora con `repository_dispatch` (ver [FLUJOS.md](FLUJOS.md)).

Cómo saber a quién llama:

- Si llama a casa, el servidor lo ve en el log de nginx, una línea por minuto:

  ```bash
  docker compose logs --since 10m web | grep 'live/record'
  ```

- Sin la clave correcta, la app contesta `404` (a propósito, para no dar pistas). Con la clave, `200`.
- Desde la fase 2 (Redis en casa, 6-12-2026) **el cron tiene que llegar a casa**. Si llama a Vercel (la URL de la
  tarea es una dirección `…vercel.app`, o `bideplus.eus` sin `www`), Vercel graba en Upstash: casa no ve el latido,
  `cronSeconds` de `/api/status` pasa de 1200 con `www` en casa, «Vigilar el directo» sale en rojo y los avisos de
  llegada, de incidencias y de versión no salen. Cuando el vigía tiene `www` en Vercel, el cron llega a Vercel y eso
  es lo correcto: al volver, el vigía suma a casa lo que Vercel escribió.

Lo que hay que comprobar en el panel del servicio: que la URL sea exactamente `https://www.bideplus.eus/api/live/record`,
que lleve la clave y que las últimas ejecuciones den `200`.

## 6. Estadísticas de visitas

**Vercel Web Analytics** (el panel de Vercel › proyecto › Analytics) cuenta con un script que solo existe cuando sirve
Vercel (`/_vercel/insights/script.js`, cargado en `bideplus/api/Views/app.php`). En casa, nginx sirve un script vacío
en esa ruta (`infra/serverplusa/bideplus/nginx/nginx.conf`) para que no salgan errores. Por eso **desde el cambio a
casa (6-12-2026), Vercel solo cuenta las horas en que el vigía le pasa `www`** (el fútbol o una emergencia). Sus
números ya no son el total.

**Ahora, sin cambiar nada: Cloudflare › `bideplus.eus` › Analytics & Logs › HTTP Traffic.** Da visitantes únicos,
peticiones, datos servidos, países y códigos de respuesta de todo lo que pasa por Cloudflare. Es aproximado: un
«visitante único» es una IP y entran también los robots. Sirve para la tendencia y para ver los picos.

**Lo bueno: Cloudflare Web Analytics** (Cloudflare › Analytics & Logs › Web Analytics). Es gratis y sin cookies, y da
páginas vistas, páginas, de dónde viene la gente, navegadores y dispositivos, como Vercel. Va con la inyección
automática que se activa en ese panel: Cloudflare mete su script en las páginas HTML que pasan por su proxy, así que
cuenta todas las páginas (no solo las apps) mientras `www` está en casa, y nada cuando está en Vercel (DNS only). La
app ya está lista: la CSP de `bideplus/vercel.json` (de la que saca casa la suya) permite su script
(`static.cloudflareinsights.com`) y su envío (`cloudflareinsights.com`), y el aviso legal lo nombra. El script de
Vercel se queda para las horas en que sirve Vercel.

Cloudflare tiene además una API de estadísticas (GraphQL Analytics). Con ella se pueden sacar las cifras para una
página pública, como el futuro portal de transparencia.

**El log de nginx de casa** guarda la IP real de cada visitante (la que pasa Cloudflare). Docker lo rota a 3 archivos
de 10 MB por contenedor (`docker-compose.yml`), así que dura poco. Para una cifra rápida de hoy:

```bash
docker compose logs --since 24h web | awk '{print $3}' | sort -u | wc -l
```

Son IPs distintas en las últimas 24 horas que quedan en el log, robots incluidos. Las IPs son datos personales: no las
guardes aparte ni las publiques.

## 7. Qué hacer con cada aviso

| Aviso | Qué es | Qué haces |
|---|---|---|
| UptimeRobot: BidePlus caído, y Plusa también | la luz, internet de casa o el portátil | EMERGENCIAS.md, parte A (desde el móvil) |
| UptimeRobot: BidePlus caído, Plusa bien | algo de BidePlus en el portátil | EMERGENCIAS.md, parte B |
| Correo de Plusa: BidePlus caído | lo mismo, visto desde casa | mira UptimeRobot y sigue la fila que toque |
| «Vigilar el directo» en rojo por una red | el feed de un operador, o una versión que rompe el emparejamiento | lee el resumen; si es el operador, no hay nada que hacer; si empezó tras un despliegue, EMERGENCIAS.md parte E |
| «Vigilar el directo» en rojo por el cron | el cron externo no llega a nadie | panel del cron: URL, clave, historial (sección 5) |
| «Rebuild schedule data» en rojo por «Horario publicado de cada red» | el horario de una red principal ha caducado, o el de cualquiera está a punto (una local ya caducada no lo pone en rojo) | la reconstrucción de la noche ha fallado o el operador no ha publicado: [DATOS.md](DATOS.md) |
| UptimeRobot: «BidePlus casa» caído, BidePlus bien | casa caída con `www` en Vercel, o un bloqueo del fútbol a las sondas | `./bin/vigia.sh estado` y hayahora.futbol; si no es el fútbol, EMERGENCIAS.md parte B |
| healthchecks.io: la reserva (`RESERVA_PING_URL`) | la copia de casa a Upstash falla (Upstash, su token o el Redis de casa) o no corre | `journalctl -u bideplus-reserva -n 20`; mientras tanto Vercel tiene la reserva anterior. [CASA.md](CASA.md), secciones 11 y 20 |
| healthchecks.io: el vigía (`VIGIA_PING_URL`) | el vigía ha pasado `www` a Vercel, o ha dejado de correr | `./bin/vigia.sh estado`; EMERGENCIAS.md parte C |
| healthchecks.io: el despliegue (`DEPLOY_PING_URL`) | una versión no se baja (ni de R2 ni de GitHub) o no pasa las pruebas, R2 lleva más de 24 horas sin responder, o el temporizador no corre. El texto de cada ping dice qué y por qué vía | `./bin/deploy.sh estado` y `journalctl -u bideplus-deploy -n 30`; EMERGENCIAS.md parte D |
| healthchecks.io: la copia (`BACKUP_PING_URL`) | la copia de la noche ha fallado o no ha corrido | `journalctl -u bideplus-backup -n 20`; [CASA.md](CASA.md), sección 9 |
| «Rebuild schedule data» en rojo por el certificado de Vercel | a Vercel le quedan menos de 25 días de certificado para `www` | [CASA.md](CASA.md), sección 13, «El certificado de Vercel» |
| Un flujo de GitHub en rojo tras un despliegue | el despliegue | [FLUJOS.md](FLUJOS.md) y EMERGENCIAS.md parte D o E |
