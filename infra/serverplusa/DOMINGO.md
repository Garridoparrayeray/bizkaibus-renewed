# Guion del domingo 6: BidePlus entero a casa (con Redis en vez de Upstash)

El domingo se hace todo: se monta casa, se prueba sin usuarios, por la tarde `www.bideplus.eus` pasa a casa y después
el almacén pasa de Upstash al Redis de casa. El lunes la gente usa la app como siempre: la misma dirección, las mismas
pantallas, sus favoritos (están en su móvil) y sus avisos (las suscripciones se copian y la clave de las notificaciones
es la misma). Vercel se queda de reserva y volver a él es una orden: `sudo /srv/infra/bideplus/bin/cambio.sh vercel`.

Las claves las copias tú de un panel a otro; no pasan por el chat ni por git. Cada bloque acaba con una comprobación:
si no sale bien, no sigas. Hasta el bloque 7 los usuarios siguen en Vercel y no notan nada.

| Cuándo | Qué |
|---|---|
| **Esta noche**, si puedes (10 min) | 1. La zona `bideplus.eus` en Cloudflare: es lo único que tarda horas en propagarse |
| Domingo por la mañana (unas 2 h, con 46 min de espera) | 2. R2 · 3. Túnel · 4. Servidor · 5. Pruebas · 6. Caché, tokens y vigilancia |
| Domingo, en cuanto acaben los bloqueos del fútbol (hacia las 00:15) | 7. El cambio de `www` a casa y el vigía |
| Justo después del cambio | 9. El repaso |
| Lunes a las 7:00 | 10. Mirar la primera hora fuerte |
| Un día entre semana sin partidos, con el cambio ya estable | 8. Redis en casa en vez de Upstash |

El cambio iba a las 17:00 y el Redis a las 18:30. Se movieron el domingo a las 16:30: ya había bloqueos del fútbol y,
desde Euskaltel, el vigía no veía los de los demás operadores (bloque 7).

## 1. Cloudflare: la zona bideplus.eus (esta noche: 10 min + lo que tarde el cambio de servidores DNS)

Hoy el DNS de `bideplus.eus` está en DonDominio. El túnel necesita que esté en Cloudflare. Si se copian los registros
tal cual y **en gris**, el cambio no se nota: todo sigue yendo a Vercel.

1. Cloudflare › **Add a domain** › `bideplus.eus` › plan **Free**.
2. Revisa los registros que importa contra el panel DNS de DonDominio. Hoy se ven estos; mira si hay más (un `MX` del
   correo, otro `TXT`) y cópialos también:
   - `A` `bideplus.eus` → `216.150.1.1`
   - `CNAME` `www` → `f1b49ffefd2929f8.vercel-dns-017.com`
   - `TXT` `bideplus.eus` → `v=spf1 include:spf.dondominio.com`
3. **Antes de cambiar los servidores DNS, todos los registros en «DNS only» (nube gris).** Cloudflare los importa con
   la nube naranja, y con ella, hasta que activa la zona y saca su certificado, la web da error de seguridad (pasó el
   sábado con gasolineraplus.app). En cada uno: **Edit** › quita **Proxy status** › **Save**. Borra el
   `_domainconnect` si aparece.
4. DonDominio › el dominio › **Servidores DNS** › pon los dos que te da Cloudflare. En Cloudflare › **Overview** ›
   **Check nameservers now**. Te avisa por correo cuando la zona está activa (minutos u horas).
5. En la zona, ya activa:
   - **Security › Bots › Bot Fight Mode: off.** Bloquearía el cron de cada minuto y las comprobaciones de GitHub (ya
     pasó con plusa.es).
   - **SSL/TLS › Overview: Full (strict).** **SSL/TLS › Edge Certificates:** «Always Use HTTPS» activado, y el
     certificado «Universal» tiene que salir **Active** antes del bloque 5.
   - **Scrape Shield › Email Address Obfuscation: off** y **Speed › Rocket Loader: off.** Los dos meten scripts en
     la página y la CSP de la app los bloquea.
   - **Caching › Tiered Cache › Smart Tiered Caching: on.**

Comprobación: `https://www.bideplus.eus` sigue funcionando igual (sigue siendo Vercel) y la zona sale **Active**.

## 2. R2: el bucket privado de las versiones (10 min + 46 de espera)

1. R2 › **Create bucket** › `bideplus-casa`. Sin acceso público y sin dominio propio.
2. R2 › **Manage API tokens** › dos tokens, los dos solo para `bideplus-casa`:
   - `github-bideplus-casa`, **Object Read & Write**. Va a GitHub.
   - `serverplusa-bideplus-casa`, **Object Read only**. Va al servidor.
3. GitHub › `bizkaibus-renewed` › Settings › Secrets and variables › Actions › cuatro secretos nuevos:
   - `R2_CASA_ENDPOINT`: `https://<ID de tu cuenta>.r2.cloudflarestorage.com` (sale con el token)
   - `R2_CASA_ACCESS_KEY_ID` y `R2_CASA_SECRET_ACCESS_KEY`: los del token de escritura
   - `R2_CASA_BUCKET`: `bideplus-casa`
4. Me das el OK y mezclo la rama `servidor-casa` en master. Sin estos secretos, el paso nuevo del despliegue no hace
   nada, así que es inofensivo. Al mezclar, GitHub lanza solo **Rebuild schedule data** completa (unos 46 minutos):
   no la lances a mano, que se pondría otra en cola. Mientras tanto, sigue con los bloques 3 y 4.

En el bucket no se sube nada a mano: lo llena el flujo en cada despliegue.

Comprobación: en el resumen del flujo sale «Paquete de casa subido: …» y en el bucket hay `latest.json` y
`releases/<versión>.tar.zst`.

## 3. El túnel de BidePlus (5 min)

Zero Trust › Networks › **Tunnels** › Create a tunnel › Cloudflared › `serverplusa-bideplus`. Copia el **token** (va
a `.env`). En **Public hostnames**, añade `casa.bideplus.eus` → HTTP → `web:80`. Es la dirección de pruebas, y
`cambio.sh` la usa para comprobar casa antes de cada cambio: no la borres. Plusa tiene su propio túnel y no se toca.

## 4. El servidor (30 min)

Por SSH (Tailscale), como superadmin:

```bash
sudo apt install -y zstd jq git
```

`rclone` y `age` ya están (los usa la copia de Plusa). Compruébalo con `rclone version && age --version`; si falta
alguno, `sudo apt install -y rclone age`.

```bash
sudo git clone --filter=blob:none --sparse https://github.com/Garridoparrayeray/bizkaibus-renewed /srv/infra/bideplus-src
```

```bash
cd /srv/infra/bideplus-src && sudo git sparse-checkout set infra/serverplusa .github/scripts
```

```bash
sudo ln -s /srv/infra/bideplus-src/infra/serverplusa/bideplus /srv/infra/bideplus
```

```bash
cd /srv/infra/bideplus && sudo cp .env.example .env && sudo chmod 600 .env && sudo nano .env
```

En `.env`, copia de Vercel (proyecto BidePlus › Settings › Environment Variables), **tal cual**:

- `STORE_URL` y `STORE_TOKEN`: los valores de `UPSTASH_REDIS_REST_URL` y `UPSTASH_REDIS_REST_TOKEN` (o `KV_REST_API_*`).
- `VAPID_PUBLIC_KEY` y `VAPID_PRIVATE_KEY`: **exactamente los mismos**. Con otros, todas las suscripciones a avisos
  dejan de funcionar. Si en Vercel no existen, déjalos vacíos: entonces las claves están en Upstash y casa usa las
  mismas. Si existen pero están como «Sensitive» y no se pueden leer, para aquí y me lo dices.
- `BIDE_CRON_SECRET`: el mismo.
- `TUNNEL_TOKEN`: el del bloque 3.

El acceso de rclone al bucket, con el token de **solo lectura** (escribe tú los valores):

```bash
sudo rclone config create r2casa s3 provider=Cloudflare access_key_id=PON_AQUI secret_access_key=PON_AQUI endpoint=https://PON_TU_ID.r2.cloudflarestorage.com no_check_bucket=true
```

Cuando el flujo del bloque 2 haya acabado:

```bash
sudo rclone lsf r2casa:bideplus-casa
```

Tiene que salir `latest.json` y `releases/`. Ahora, la primera versión y el túnel:

```bash
sudo docker compose build app
```

```bash
sudo ./bin/deploy.sh
```

```bash
sudo docker compose up -d
```

```bash
sudo ./bin/check-env.sh https://www.bideplus.eus
```

Comprobación: `deploy.sh` acaba en «RESULTADO: bien» y «servida: …», y `check-env.sh` en «RESULTADO: bien», con «la
misma clave de notificaciones que Vercel». Si la clave no coincide, **no sigas**. Esta comparación solo vale antes del
cambio: después, `www` ya es casa.

Los temporizadores (despliegue cada 5 minutos y copia cada noche):

```bash
sudo cp systemd/bideplus-deploy.* systemd/bideplus-backup.* /etc/systemd/system/ && sudo systemctl daemon-reload
```

```bash
sudo systemctl enable --now bideplus-deploy.timer bideplus-backup.timer
```

En `.env`, `BACKUP_AGE_RECIPIENT` y `BACKUP_REMOTO`: la misma clave pública de age y el mismo remoto de rclone que usa
la copia de Plusa (mira su script), con una carpeta `bideplus`. Prueba una:

```bash
sudo systemctl start bideplus-backup.service && sudo journalctl -u bideplus-backup -n 5
```

## 5. Probar por Cloudflare, sin usuarios (15 min)

```bash
sudo ./bin/smoke.sh https://casa.bideplus.eus
```

```bash
sudo ./bin/smoke.sh paridad https://casa.bideplus.eus https://www.bideplus.eus
```

Las dos tienen que acabar sin ningún «MAL» (el «aviso» de que Cloudflare no guarda la API es normal hasta el bloque
6). Abre `https://casa.bideplus.eus` en el móvil: una red, una parada, el planificador y el mapa.

## 6. La caché de Cloudflare, los tokens y la vigilancia (15 min)

- Cloudflare › la zona › **Caching › Cache Rules** › nueva regla «BidePlus: la caché que marca la app»:
  - Si: *Hostname* es igual a `www.bideplus.eus` o a `casa.bideplus.eus`.
  - Entonces: **Eligible for cache**. Edge TTL: «Use cache-control header if present, bypass cache if not». Browser
    TTL: «Respect origin».

  Sin esta regla, Cloudflare solo guarda ficheros (CSS, JS, imágenes) y cada página y cada consulta a la API llegan al
  portátil. Con ella, como en Vercel: una petición por dirección y periodo, no una por visitante.
- **Un token de API** (My Profile › API Tokens › Create Token › Custom token), `serverplusa-bideplus`, con tres
  permisos: **Zone › Cache Purge**, **Zone › DNS › Edit** (los dos solo de `bideplus.eus`) y **Account › Cloudflare
  Tunnel › Edit**. En `.env`, el mismo valor en `CF_PURGE_TOKEN` y en `CF_CAMBIO_TOKEN`, y el ID de la zona (sale en
  su página de resumen) en `CF_ZONE_ID`. Con él, `deploy.sh` vacía la caché tras cada versión (como Vercel al
  desplegar) y `cambio.sh` hace el cambio de `www` sin hueco. Pruébalo:

  ```bash
  sudo ./bin/cambio.sh estado
  ```

  Tiene que decir «www.bideplus.eus va a VERCEL (DNS only)».
- **UptimeRobot** (gratis): un monitor HTTPS a `https://www.bideplus.eus/api/status` cada 5 minutos, con aviso al
  móvil.
- **healthchecks.io** (gratis): un check de periodo 5 minutos y margen 60. Su URL de ping va en `.env` como
  `DEPLOY_PING_URL`. Si el despliegue deja de pasar (R2, disco, Docker), te avisa.
- **El portátil:** la cola CAKE en la subida (si va por cable, `enp1s0` en vez de `wlp2s0`), y **por cable** si
  puedes: el Wi-Fi es lo más frágil del montaje (guía del servidor, 14.4).

  ```bash
  sudo cp /srv/infra/bideplus-src/infra/serverplusa/host/cake@.service /etc/systemd/system/ && sudo systemctl daemon-reload
  ```

  ```bash
  sudo systemctl enable --now cake@wlp2s0
  ```

Comprobación: `sudo ./bin/check-env.sh https://www.bideplus.eus` sigue en «RESULTADO: bien», ahora con `CF_ZONE_ID`,
`CF_PURGE_TOKEN` y `CF_CAMBIO_TOKEN` puestos, y `sudo ./bin/smoke.sh https://casa.bideplus.eus` dice «Cloudflare
guarda la API».

## 7. El cambio (cuando acaben los bloqueos del fútbol)

A una hora tranquila, fuera de una franja de bloqueos y con tiempo por delante para mirar.

**Ojo con el fútbol.** Los días de partido los operadores españoles (Movistar, Orange, Vodafone, MásMóvil, DIGI)
bloquean IPs de Cloudflare por orden judicial (LaLiga), desde el primer partido hasta el último: en el último mes, los
sábados de 18:10 a 00:20, los domingos desde las 13:40 o las 15:50 hasta las 00:15, y algún miércoles. El sábado 5
bloquearon las de R2, y el 10 de octubre las de gasolineraplus.app. Si cae la IP de `bideplus.eus`, quien use ese
operador no llega a casa por Cloudflare. **No todos bloquean la misma lista**: el domingo 6 a las 16:25, DIGI y
Vodafone tenían 55 IPs de Cloudflare bloqueadas, Orange 47, Movistar 28 y MásMóvil ninguna, y el servidor va por
Euskaltel (grupo MásMóvil). Haz el cambio cuando [hayahora.futbol](https://hayahora.futbol/) no tenga ninguna IP
bloqueada: en plena franja, el vigía (paso 4) devolvería `www` a Vercel en su siguiente pasada.

1. Antes, todo bien:

   ```bash
   cd /srv/infra/bideplus && sudo ./bin/deploy.sh estado
   ```

   ```bash
   sudo ./bin/smoke.sh paridad https://casa.bideplus.eus https://www.bideplus.eus && sudo ./bin/check-env.sh https://www.bideplus.eus
   ```

   La versión servida tiene que ser la de esta mañana (el mismo commit que Vercel).
2. El cambio:

   ```bash
   sudo ./bin/cambio.sh casa
   ```

   Comprueba casa por Cloudflare (si no responde o falla una prueba de humo, no toca nada), pone `www` en el túnel,
   edita el registro `www` para que vaya a casa con la nube naranja (sin borrarlo: así nadie se queda sin dirección ni
   un segundo) y vacía la caché. En unos 5 minutos llega todo el mundo. `bideplus.eus` (sin www) se queda en Vercel,
   que lo sigue mandando a `www`.
3. Mira, durante la primera hora:
   - A los 5 minutos: `sudo ./bin/smoke.sh https://www.bideplus.eus`
   - `sudo docker compose logs -f --tail 50 web`: tiene que entrar tráfico, y el cron cada minuto (`/api/live/record`).
     Si el cron no aparece, mira en el servicio del cron qué dirección llama: tiene que ser
     `https://www.bideplus.eus/api/live/record` (con www).
   - `sudo docker stats --no-stream`: CPU y memoria del portátil.
   - La app en el móvil (con los datos, no el Wi-Fi de casa) y un aviso de llegada de prueba.
4. **El vigía**, en cuanto el cambio esté bien. Cada 2 minutos mira dos cosas: si casa responde por Cloudflare desde
   el portátil (una caída de Cloudflare o del túnel, o un bloqueo de Euskaltel) y los bloqueos de los cinco operadores
   grandes según hayahora.futbol. Con `VIGIA_FUTBOL=franja` en `.env` (lo que hace si no pones nada), `www` va a Vercel
   mientras haya un bloqueo en marcha en cualquier operador, bloqueen o no la nuestra; con `ip`, solo si las IPs de
   `bideplus.eus` salen bloqueadas (menos horas en Vercel, pero hayahora solo mide las IPs que ya conoce y puede tardar
   horas en ver una nueva). Si casa falla dos veces seguidas, también a Vercel. Cuando todo está bien 30 minutos
   seguidos, la trae de vuelta (con Redis en casa, antes suma lo que llegó a Upstash). Solo deshace lo que hizo él: si
   `www` está en Vercel porque lo pusiste tú, no la toca.

   ```bash
   sudo cp systemd/bideplus-vigia.* /etc/systemd/system/ && sudo systemctl daemon-reload && sudo systemctl enable --now bideplus-vigia.timer
   ```

   ```bash
   sudo ./bin/vigia.sh estado
   ```

   Tiene que decir «va a CASA», «casa responde por Cloudflare desde aquí» y, en la línea del fútbol, «nada que nos
   afecte». Para que te avise al salir y al volver, otro check en healthchecks.io (periodo 2 minutos, margen 10) con
   su URL en `.env` como `VIGIA_PING_URL`.
5. Si algo va mal:

   ```bash
   sudo ./bin/cambio.sh vercel
   ```

   En 5 minutos todos vuelven a Vercel, que usa el mismo Upstash: no se pierde nada.

Los flujos de GitHub que comprueban producción («Check production», «Vigilar el directo», live-health) pasan a
comprobar casa y sirven también de vigilancia. Las comprobaciones de después de desplegar de la reconstrucción de la
noche («Comprobar producción» y las siguientes) miran Vercel directamente, porque es lo que acaban de desplegar. Si empiezan a fallar con 403 justo después del cambio, es Cloudflare
frenándolos: mira Security › Events.

## 8. Redis en casa en vez de Upstash (un día entre semana sin partidos, con el cambio ya estable)

**Hecho el mismo 6-12-2026 por la tarde.** El guion tal como se hizo, con sus comprobaciones y la vuelta atrás
completa (que también apaga la reserva y el perfil), está en `docs/CASA.md`, sección 20: úsalo antes que este.

Ver README.md, «Fase 2». El orden importa: primero copiar, luego cambiar la app y luego copiar otra vez lo escrito
entre medias.

1. En `.env`: `REDIS_REST_TOKEN` con un valor largo al azar (`openssl rand -hex 32`); `UPSTASH_URL` y `UPSTASH_TOKEN`
   con los valores que hoy tienen `STORE_URL` y `STORE_TOKEN`; y `COMPOSE_PROFILES=redis`.
2. Apunta la clave de las notificaciones de ahora, para compararla al final:

   ```bash
   curl -s http://127.0.0.1:8090/api/push/key | jq -r '.publicKey // .key' | sudo tee /root/clave-push.txt
   ```

3. Redis, la primera copia, la app a Redis y la segunda copia:

   ```bash
   cd /srv/infra/bideplus && sudo docker compose up -d --wait redis srh
   ```

   ```bash
   sudo docker compose run --rm almacen copiar
   ```

   En `.env`: `STORE_URL=http://srh:80` y `STORE_TOKEN` igual que `REDIS_REST_TOKEN`.

   ```bash
   sudo docker compose up -d app && sudo docker compose run --rm almacen copiar
   ```

4. Comprobación: la misma clave, las mismas cuentas a los dos lados y las pruebas de humo.

   ```bash
   [ "$(curl -s http://127.0.0.1:8090/api/push/key | jq -r '.publicKey // .key')" = "$(sudo cat /root/clave-push.txt)" ] && echo "bien: la misma clave" || echo "MAL: otra clave"
   ```

   ```bash
   sudo docker compose run --rm almacen contar && sudo ./bin/smoke.sh https://www.bideplus.eus
   ```

   Si sale «MAL: otra clave», vuelve enseguida a Upstash (abajo): con otra clave los avisos no llegan.
5. La reserva en Upstash cada 10 minutos:

   ```bash
   sudo cp systemd/bideplus-reserva.* /etc/systemd/system/ && sudo systemctl daemon-reload && sudo systemctl enable --now bideplus-reserva.timer
   ```

Para volver a Upstash (sin tocar el DNS): `sudo docker compose run --rm almacen reserva` (lo nuevo de casa a Upstash),
`STORE_URL` y `STORE_TOKEN` otra vez con los de Upstash en `.env`, y `sudo docker compose up -d app`.

## 9. El repaso (después del cambio)

Sin el bloque 8, sáltate la copia de Upstash: son tres temporizadores (despliegue, copia y vigía).

```bash
cd /srv/infra/bideplus && sudo docker compose run --rm almacen copiar
```

Lo que algún móvil con la dirección vieja aún guardada escribió en Vercel por la tarde. Suma sin pisar, así que se
puede repetir.

```bash
sudo ./bin/deploy.sh estado && sudo ./bin/smoke.sh https://www.bideplus.eus && sudo systemctl list-timers 'bideplus-*'
```

Cuatro temporizadores (despliegue, copia, reserva y vigía). Una copia con Redis dentro:

```bash
sudo systemctl start bideplus-backup.service && sudo journalctl -u bideplus-backup -n 5
```

Y el disco: `df -h /var /srv`.

## 10. Lunes, 7:00

La primera hora fuerte. UptimeRobot en verde, `sudo docker stats --no-stream` sin nada al límite y
`sudo docker compose logs --since 10m web | tail` sin errores 5xx seguidos. Si algo va mal y no se arregla en
minutos: `sudo /srv/infra/bideplus/bin/cambio.sh vercel`, y lo miramos con calma.

## El miércoles y el jueves (lanzamiento de las redes locales)

Igual que siempre: se mezcla en master y el flujo despliega en Vercel y sube el paquete de casa. Casa lo pone en
menos de 5 minutos, pasa sus pruebas de humo y vacía la caché de Cloudflare. Para verlo:
`sudo /srv/infra/bideplus/bin/deploy.sh estado`. El aviso del jueves («Bide+ se ha actualizado») lo manda el cron de
casa en cuanto tiene la versión nueva.

## Vuelta atrás a Vercel (1 minuto)

```bash
sudo /srv/infra/bideplus/bin/cambio.sh vercel
```

Si fue el vigía quien la pasó a Vercel y quieres que se quede allí: `sudo /srv/infra/bideplus/bin/vigia.sh olvidar`
(si no, la trae de vuelta cuando casa responda 30 minutos seguidos).

Con Redis en casa, Vercel usa lo que la reserva copió a Upstash (como mucho 10 minutos de retraso). Para la reserva
mientras sirve Vercel (`sudo systemctl stop bideplus-reserva.timer`). Para volver a casa:
`sudo docker compose run --rm almacen copiar` (lo que Vercel escribió en Upstash), `sudo ./bin/cambio.sh casa` y
`sudo systemctl start bideplus-reserva.timer`.

Para una versión mala en casa (no un fallo de casa):

```bash
sudo /srv/infra/bideplus/bin/deploy.sh atras
```

Vuelve a la anterior y el temporizador no vuelve a poner la mala. Con la siguiente buena: `deploy.sh reanudar`.

## Lo que cambia sin que lo vean los usuarios

- **Los bloqueos del fútbol.** En Vercel BidePlus no los sufre; por Cloudflare puede caer en uno. Con el vigía en
  `franja`, durante cada franja de partidos (el sábado por la tarde, el domingo por la tarde y la noche, algún
  miércoles) `www` está en Vercel, y vuelve a casa 30 minutos después de que acabe. No se nota: las dos sirven lo
  mismo. Lo que sí cuenta es el uso de Vercel de esas horas; con `ip` serían menos, con algo más de riesgo.

- **Las estadísticas de Vercel** (Vercel Web Analytics) dejan de contar desde el cambio: su script solo existe en
  Vercel. La alternativa gratis y sin cookies es Cloudflare Web Analytics; necesita un cambio pequeño en la app (su
  script, la CSP y el aviso legal), que va aparte.
- **El certificado de `www` en Vercel** no se renueva mientras `www` apunta a casa. Si un día se vuelve a Vercel con
  él caducado, Vercel saca otro en un par de minutos.
