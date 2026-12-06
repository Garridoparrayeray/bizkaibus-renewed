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
```

- **Nada se construye en casa.** La reconstrucción sigue en GitHub (gratis, repo público, con sus claves). El
  despliegue de la noche, una vez comprobado en Vercel, empaqueta exactamente lo mismo
  (`.github/scripts/paquete-casa.sh`) y lo sube a un bucket **privado** de R2: lleva el motor (privado) y Villavesas,
  así que nunca va a una release pública. Cada 5 minutos `bin/deploy.sh` mira si hay versión nueva, la baja, comprueba
  su huella, la pone y pasa las pruebas de humo; si no las pasa, vuelve sola a la anterior.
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
| `bideplus/bin/deploy.sh` | poner versiones, `estado`, `atras` (vuelve a la anterior y la retiene), `reanudar` |
| `bideplus/bin/smoke.sh` | pruebas de humo, y `paridad` para comparar casa con Vercel ruta a ruta |
| `bideplus/bin/cambio.sh` | el cambio de `www` entre Vercel y casa, de ida y de vuelta, sin borrar el registro (sin hueco) |
| `bideplus/bin/vigia.sh` | cada 2 minutos (`bideplus-vigia.timer`): si casa no responde por Cloudflare (caídas) o hay bloqueos del fútbol en algún operador (según hayahora.futbol), `www` a Vercel, y de vuelta cuando pasan |
| `bideplus/bin/check-env.sh` | qué claves faltan (sin enseñarlas) y si la clave de los avisos es la de Vercel |
| `bideplus/bin/backup.sh` | `.env` y Redis, cifrados con age y a Google Drive, como Plusa (30 días) |
| `bideplus/bin/almacen.php` | fase 2: copias entre el Redis de casa y Upstash |
| `bideplus/systemd/` | temporizadores: despliegue (5 min), copia (03:45) y reserva en Upstash (fase 2, 10 min) |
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
novedades ya avisadas). Sin cambios no gasta ningún comando, así que Upstash se queda gratis para siempre. Lo que no se
copia dura minutos u horas (avisos de llegada, límites); tras volver a Vercel, como mucho se repetiría un aviso de
incidencia.

Probado aquí con un Upstash falso: la copia inicial suma sin pisar lo que casa ya tenga y conserva las caducidades; la
clave de los avisos sigue siendo la misma; la reserva manda 11 comandos la primera vez, 0 si no cambia nada y 2 al dar
de baja a un suscrito. Los pasos están en DOMINGO.md, bloque 8: el mismo domingo, hora y media después del cambio de
DNS y con él ya estable, para que si algo falla se sepa cuál de los dos cambios fue.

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
