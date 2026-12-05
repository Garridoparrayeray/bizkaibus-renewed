# Guion: domingo 6 (montar) y lunes 14 o martes 15 (cambio)

El domingo se monta todo **sin tocar a los usuarios**: Vercel sigue sirviendo `www.bideplus.eus` y casa se prueba en
`casa.bideplus.eus`. El cambio de DNS va después del lanzamiento de las redes locales (jueves 10), el lunes 14 o
el martes 15 por la tarde, para no juntar dos cambios grandes. Vuelta atrás en cualquier momento: un registro DNS, 1 minuto.

Las claves las copias tú de un panel a otro; no pasan por el chat ni por git. Antes de cada bloque, una comprobación
que tiene que salir bien para seguir.

## Domingo

### 1. Cloudflare: la zona bideplus.eus (15 min + lo que tarde el cambio de servidores DNS)

Hoy el DNS de `bideplus.eus` está en DonDominio. El túnel necesita que esté en Cloudflare. Si se copian los registros
tal cual, el cambio no se nota.

1. Cloudflare › **Add a domain** › `bideplus.eus` › plan **Free**.
2. Revisa los registros que importa contra el panel DNS de DonDominio. Hoy se ven estos (mira si hay más):
   - `A` `bideplus.eus` → `216.150.1.1`
   - `CNAME` `www` → `f1b49ffefd2929f8.vercel-dns-017.com`
   - `TXT` `bideplus.eus` → `v=spf1 include:spf.dondominio.com`

   Los dos primeros en **DNS only** (nube gris): así siguen yendo a Vercel exactamente igual que ahora.
3. DonDominio › el dominio › **Servidores DNS** › pon los dos que te da Cloudflare. Cloudflare te avisa por correo
   cuando la zona está activa (minutos u horas).
4. En la zona, ya activa:
   - **Security › Bots › Bot Fight Mode: off.** Bloquearía el cron de cada minuto y las comprobaciones de GitHub (ya
     pasó con plusa.es).
   - **SSL/TLS › Edge Certificates:** «Always Use HTTPS» activado.
   - **Scrape Shield › Email Address Obfuscation: off** y **Speed › Rocket Loader: off.** Los dos meten scripts en
     la página y la CSP de la app los bloquea.
   - **Caching › Tiered Cache › Smart Tiered Caching: on.**

Comprobación: `https://www.bideplus.eus` sigue funcionando igual (sigue siendo Vercel).

### 2. R2: el bucket privado de las versiones (10 min)

1. R2 › **Create bucket** › `bideplus-casa`. Sin acceso público y sin dominio propio.
2. R2 › **Manage API tokens** › dos tokens, los dos solo para `bideplus-casa`:
   - `github-bideplus-casa`, **Object Read & Write**. Va a GitHub.
   - `serverplusa-bideplus-casa`, **Object Read only**. Va al servidor.
3. GitHub › `bizkaibus-renewed` › Settings › Secrets and variables › Actions › cuatro secretos nuevos:
   - `R2_CASA_ENDPOINT`: `https://<ID de tu cuenta>.r2.cloudflarestorage.com` (sale con el token)
   - `R2_CASA_ACCESS_KEY_ID` y `R2_CASA_SECRET_ACCESS_KEY`: los del token de escritura
   - `R2_CASA_BUCKET`: `bideplus-casa`
4. Me das el OK y mezclo la rama `servidor-casa` en master. Sin estos secretos, el paso nuevo del despliegue no hace
   nada, así que es inofensivo. Luego lanza **Actions › Rebuild schedule data › Run workflow** (unos 46 minutos).

Comprobación: en el resumen del flujo sale «Paquete de casa subido: …» y en el bucket hay `latest.json` y
`releases/<versión>.tar.zst`.

### 3. El túnel de BidePlus (5 min)

Zero Trust › Networks › **Tunnels** › Create a tunnel › Cloudflared › `serverplusa-bideplus`. Copia el **token** (va
a `.env`). En **Public hostnames**, añade `casa.bideplus.eus` → HTTP → `web:80`. Es la dirección de pruebas. Plusa
tiene su propio túnel y no se toca.

### 4. El servidor (30 min)

Por SSH (Tailscale), como superadmin:

```bash
sudo apt install -y zstd jq git
```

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
- `TUNNEL_TOKEN`: el del paso 3.

El acceso de rclone al bucket, con el token de **solo lectura** (escribe tú los valores):

```bash
sudo rclone config create r2casa s3 provider=Cloudflare access_key_id=PON_AQUI secret_access_key=PON_AQUI endpoint=https://PON_TU_ID.r2.cloudflarestorage.com no_check_bucket=true
```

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
misma clave de notificaciones que Vercel». Si la clave no coincide, **no sigas**.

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

### 5. Probar por Cloudflare, sin usuarios (15 min)

```bash
sudo ./bin/smoke.sh https://casa.bideplus.eus
```

```bash
sudo ./bin/smoke.sh paridad https://casa.bideplus.eus https://www.bideplus.eus
```

Las dos tienen que acabar sin ningún «MAL». Abre `https://casa.bideplus.eus` en el móvil: una red, una parada, el
planificador y el mapa.

### 6. La caché de Cloudflare y la vigilancia (10 min)

- Cloudflare › la zona › **Caching › Cache Rules** › nueva regla «BidePlus: la caché que marca la app»:
  - Si: *Hostname* es igual a `www.bideplus.eus` o a `casa.bideplus.eus`.
  - Entonces: **Eligible for cache**. Edge TTL: «Use cache-control header if present, bypass cache if not». Browser
    TTL: «Respect origin».

  Sin esta regla, Cloudflare solo guarda ficheros (CSS, JS, imágenes) y cada página y cada consulta a la API llegan al
  portátil.
- Para que `deploy.sh` vacíe esa caché con cada versión: un token de API con solo **Zone › Cache Purge** de
  `bideplus.eus`. En `.env`, ese token en `CF_PURGE_TOKEN` y el ID de la zona (sale en su página de resumen) en
  `CF_ZONE_ID`.
- **UptimeRobot** (gratis): un monitor HTTPS a `https://www.bideplus.eus/api/status` cada 5 minutos, con aviso al
  móvil.
- **healthchecks.io** (gratis): un check de periodo 5 minutos y margen 60. Su URL de ping va en `.env` como
  `DEPLOY_PING_URL`. Si el despliegue deja de pasar (R2, disco, Docker), te avisa.

### 7. El portátil

- La cola CAKE en la subida (si va por cable, `enp1s0` en vez de `wlp2s0`):

  ```bash
  sudo cp /srv/infra/bideplus-src/infra/serverplusa/host/cake@.service /etc/systemd/system/ && sudo systemctl daemon-reload
  ```

  ```bash
  sudo systemctl enable --now cake@wlp2s0
  ```

- **Por cable**, si puedes: el Wi-Fi es lo más frágil del montaje (guía del servidor, 14.4).
- Las imágenes de Docker ocupan unos 300 MB más en `/var/lib/containerd` (`/var` tiene 6,9 GB). Míralo con `df -h /var`
  y, si un día se llena, se mueve containerd a `/srv` como se hizo con Docker.

## El cambio (lunes 14 o martes 15)

A una hora en la que puedas estar pendiente una hora (no a las 7–9, cuando más se usa).

1. Antes de nada, todo tiene que salir bien:

   ```bash
   cd /srv/infra/bideplus && sudo ./bin/deploy.sh estado
   ```

   ```bash
   sudo ./bin/smoke.sh paridad https://casa.bideplus.eus https://www.bideplus.eus && sudo ./bin/check-env.sh https://www.bideplus.eus
   ```

   La versión servida tiene que ser la de esa noche (el mismo commit que Vercel).
2. Cloudflare › DNS: borra el `CNAME` `www` (el de Vercel). Enseguida, en el túnel `serverplusa-bideplus` › Public
   hostnames, añade `www.bideplus.eus` → HTTP → `web:80`. Cloudflare crea el registro, ya con la nube naranja.
   `bideplus.eus` (sin www) se queda en Vercel, que lo sigue mandando a `www`.
3. Vacía la caché (Caching › Configuration › Purge Everything) y mira:
   - `sudo ./bin/smoke.sh https://www.bideplus.eus`
   - `sudo docker compose logs -f --tail 50 web`: tiene que entrar tráfico, y el cron cada minuto (`/api/live/record`).
     Si el cron llama a `bideplus.eus` sin www, cambia su dirección a `https://www.bideplus.eus/api/live/record`.
   - La app en el móvil y un aviso de llegada de prueba.
4. Borra el nombre `casa.bideplus.eus` del túnel: ya no hace falta y no conviene que lo indexen.

Los flujos de GitHub que comprueban producción («Comprobar producción», «Vigilar el directo», live-health) pasan a
comprobar casa y sirven también de vigilancia. Cada versión nueva la comprueba `deploy.sh` en casa antes de quedarse
con ella.

## Vuelta atrás a Vercel (1 minuto)

Cloudflare › túnel › Public hostnames: borra `www.bideplus.eus`. Cloudflare › DNS: crea otra vez el `CNAME` `www` →
`f1b49ffefd2929f8.vercel-dns-017.com`, en **DNS only**. En la fase 1 los dos usan el mismo Upstash, así que no se pierde
nada. Para volver a casa, al revés.

Para una versión mala en casa (no un fallo de casa):

```bash
sudo /srv/infra/bideplus/bin/deploy.sh atras
```

Vuelve a la anterior y el temporizador no vuelve a poner la mala. Con la siguiente buena: `deploy.sh reanudar`.

## Fase 2: Redis en casa (unos días después, con todo estable)

Ver README.md, «Fase 2». El orden importa: primero copiar, luego cambiar la app y luego copiar otra vez lo escrito
entre medias.

1. En `.env`: `REDIS_REST_TOKEN` con un valor largo al azar (`openssl rand -hex 32`); `UPSTASH_URL` y `UPSTASH_TOKEN`
   con los valores que hoy tienen `STORE_URL` y `STORE_TOKEN`; y `COMPOSE_PROFILES=redis`.
2. Pasos:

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

   ```bash
   sudo docker compose run --rm almacen contar && sudo ./bin/check-env.sh https://www.bideplus.eus
   ```

3. La reserva en Upstash cada 10 minutos:

   ```bash
   sudo cp systemd/bideplus-reserva.* /etc/systemd/system/ && sudo systemctl daemon-reload && sudo systemctl enable --now bideplus-reserva.timer
   ```

Si vuelves a Vercel a propósito, para antes la reserva (`systemctl stop bideplus-reserva.timer`). Al volver a casa:
`docker compose run --rm almacen copiar` (lo que Vercel escribió en Upstash), luego el DNS y luego otra vez la reserva.
