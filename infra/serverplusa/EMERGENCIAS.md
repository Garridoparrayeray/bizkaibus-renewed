# Si se cae BidePlus

`www.bideplus.eus` va por Cloudflare y un túnel hasta el portátil de casa (serverplusa, por Euskaltel). Vercel es la
reserva: tiene la misma versión y se vuelve a él cambiando un registro DNS. Cada 2 minutos, el vigía manda `www` a
Vercel si casa no responde por Cloudflare o si hay bloqueos del fútbol, y la trae de vuelta cuando pasan. Lo que ese
vigía no puede arreglar es que se caiga el propio portátil o la conexión de casa, porque cae con ellos. Para eso hay
dos más: el **vigilante de la red** del portátil (`red-vigilante.timer`), que reconecta la red si deja de llegar al
router o a internet (lo del 18-12-2026: el router se reinició de madrugada y el Wi-Fi no volvió solo), y el **vigía externo**, un
Worker de Cloudflare que cada minuto prueba casa desde fuera y, si no responde en todo un minuto, pasa `www` a Vercel
(`infra/cloudflare/vigia-externo`). El vigía de casa la trae de vuelta cuando casa vuelve. La parte A, a mano desde
el móvil, queda para cuando falle también eso.

Las órdenes de esta guía van por SSH (Tailscale) en el servidor, como root o con `sudo`.

## Lo primero: qué se ha caído (2 minutos)

1. En el móvil, **con datos y sin Wi-Fi**, abre `https://www.bideplus.eus`.
2. Mira los avisos: UptimeRobot (monitores BidePlus y Plusa), el correo de Plusa y el de GitHub («Vigilar el
   directo»).
3. Prueba a entrar por SSH. En el panel de Tailscale se ve si el portátil está conectado.

| Lo que ves | Qué es | Qué haces |
|---|---|---|
| BidePlus y Plusa caídos a la vez y el SSH no entra | la luz, internet de casa o el portátil colgado | **A**, desde el móvil |
| BidePlus caído, Plusa bien y el SSH entra | algo de BidePlus en el portátil | **B** |
| Correo de que el vigía ha pasado `www` a Vercel | el fútbol, Cloudflare o el túnel: el vigía ya lo ha resuelto | **C** |
| La web va, pero con una versión vieja | el despliegue | **D** |
| Una versión nueva rompe algo | la versión, no casa | **E** |
| El portátil no vuelve a arrancar | — | **A** y después **F** |

## A. Se ha caído todo el servidor (luz, internet, portátil colgado)

Lo normal es que el vigía externo ya haya pasado `www` a Vercel en 1-2 minutos (sus registros: Cloudflare › Workers ›
`bideplus-vigia-externo` › Logs). Si no lo ha hecho, desde el móvil, en 2 minutos:

1. **dash.cloudflare.com** › `bideplus.eus` › **DNS › Records**.
2. En el registro `www`, pulsa **Edit**.
3. **Target**: `f1b49ffefd2929f8.vercel-dns-017.com`. **Proxy status**: la nube en **gris** (DNS only). **Save**.

En unos 5 minutos todo el mundo está en Vercel. Compruébalo en el móvil. Con Redis en casa (fase 2), Vercel usa
Upstash con lo que copió la última reserva, como mucho 10 minutos antes de la caída.

Cuando el servidor vuelva:

```bash
cd /srv/infra/bideplus && docker compose ps
```

Todo tiene que estar «Up». Si falta algo, `docker compose up -d`. Después, las pruebas por Cloudflare:

```bash
./bin/smoke.sh https://casa.bideplus.eus
```

Con Redis en casa, suma lo que Vercel escribió en Upstash mientras servía él:

```bash
docker compose run --rm almacen copiar
```

Y, fuera de una franja de bloqueos del fútbol (mira hayahora.futbol), vuelve a casa:

```bash
./bin/cambio.sh casa
```

El vigía no la trae de vuelta solo, porque esta vez la pusiste tú en Vercel. La reserva a Upstash vuelve sola en su
siguiente pasada, al ver `www` en casa.

Para que tras un corte de luz vuelva sin ti: en la BIOS del portátil, la opción de encender al volver la corriente
(«Restore on AC power loss: Power On» o parecida). La batería del portátil aguanta un corte corto; el router no, así
que un SAI pequeño para el router evita la mayoría de las caídas.

## B. El servidor vive pero BidePlus falla

Primero, la gente a Vercel (1 minuto). Con Redis en casa, antes una última reserva a Upstash (si falla porque el
Redis de casa está caído, sigue igual: Vercel tiene la de hace como mucho 10 minutos):

```bash
cd /srv/infra/bideplus && docker compose run --rm almacen reserva
```

```bash
/srv/infra/bideplus/bin/cambio.sh vercel
```

Luego, con calma, lo demás:

```bash
cd /srv/infra/bideplus && docker compose ps && docker compose logs --tail 60 app web tunnel
```

```bash
df -h / /srv /var && docker stats --no-stream
```

Lo más habitual:

- **Un contenedor parado:** `docker compose up -d`. Con Redis en casa, `redis` y `srh` también: sin ellos la app no
  tiene almacén (sin avisos ni latido del cron, aunque la web va).
- **El túnel caído** (en el panel de túneles de Cloudflare, `serverplusa-bideplus` sale «Down»):
  `docker compose restart tunnel`.
- **El disco lleno:** `docker system prune -f` y `journalctl --vacuum-size=200M`.
- **Va lento, con `app` cerca del 400 % de CPU o de los 3 GB de memoria:** es el tráfico. Quédate en Vercel y se
  ajusta con calma.

Cuando las pruebas pasen (`./bin/smoke.sh https://casa.bideplus.eus`), suma lo que Vercel escribió
(`docker compose run --rm almacen copiar`) y vuelve con `./bin/cambio.sh casa`. La reserva se para sola mientras
`www` va a Vercel y vuelve sola después.

## C. El fútbol y el vigía

Los días de partido, los operadores bloquean IPs de Cloudflare por orden judicial, y no todos la misma lista. El vigía
mira los cinco grandes en hayahora.futbol. Con `VIGIA_FUTBOL=franja` en `.env` (lo que hace si no pones nada), en
cuanto empieza un bloqueo en cualquier operador, `www` va a Vercel, y vuelve a casa 30 minutos después de que acabe.
No hay que hacer nada.

- Qué ve y qué hace ahora: `./bin/vigia.sh estado`
- Lo que ha hecho hoy: `journalctl -u bideplus-vigia --since today | tail -20`
- Que `www` se quede en Vercel aunque todo vuelva: `./bin/vigia.sh olvidar`
- Pararlo un rato: `systemctl stop bideplus-vigia.timer`, y `start` para volver a ponerlo.
- Menos horas en Vercel: `VIGIA_FUTBOL=ip` (solo si bloquean nuestras IPs; hayahora puede tardar horas en ver una
  IP nueva).

El vigía usa el DNS del servidor, y ese DNS pregunta lo de `bideplus.eus` directamente a Cloudflare. Esto se
configura en el panel de Tailscale › DNS, con un nameserver de Cloudflare restringido a `bideplus.eus` (split DNS). Si
alguien lo quita, el servidor puede volver a ver la página de aparcamiento de DonDominio. Entonces el vigía cree que
casa está caída y deja `www` en Vercel, y `cambio.sh casa` no cambia nada. Es seguro, pero no vuelve a casa.

## D. Las versiones nuevas no llegan

Mientras tanto, la web sigue con la versión anterior. Para ver qué pasa:

```bash
./bin/deploy.sh estado && journalctl -u bideplus-deploy -n 30
```

Lo habitual es el acceso a R2 (`rclone lsf r2casa:bideplus-casa` tiene que listar `latest.json` y `releases/`) o el
disco.

**Un día de partido, lo normal es el bloqueo de LaLiga.** Las IPs de R2 caen también en Euskaltel. Entonces
`deploy.sh` va por la segunda vía, la copia cifrada del paquete en la release «casa» de GitHub, y la versión llega
igual: en el registro sale «pruebo la segunda vía» y «vía GitHub (R2 no responde desde …)», y `deploy.sh estado`
enseña «R2: sin responder desde …» y la versión «(de GitHub)». No hay que hacer nada.

Si aun así no llega:

- «sin segunda vía por GitHub: …» (o «GitHub: SIN segunda vía» en `deploy.sh estado`): falta la clave
  `/srv/infra/bideplus/casa-age.key`, no tiene permisos 600 o falta `age`. El motivo sale en la misma línea; ponerla
  en marcha es una vez ([CASA.md](../docs/CASA.md), sección 4).
- «ni casa.json de la copia de GitHub»: GitHub tampoco responde desde casa, o la copia no se subió (mira el resumen
  de «Rebuild schedule data» y la incidencia de avisos). Prueba a mano:

  ```bash
  curl -sSI https://github.com/Garridoparrayeray/bizkaibus-renewed/releases/download/casa/casa.json | head -n 1
  ```

- «no se puede abrir … con la clave»: la variable `CASA_AGE_RECIPIENT` de GitHub no es la pareja de la clave del
  servidor; compárala con `age-keygen -y /srv/infra/bideplus/casa-age.key` y cámbiala.

Sin segunda vía, la versión llega sola en la primera pasada tras el bloqueo (los domingos, hacia las 00:15). Si no
puede esperar (un arreglo, un lanzamiento), la gente a Vercel, que ya la tiene, con la reserva como en la parte B, y
de vuelta a casa cuando `deploy.sh estado` la enseñe. Para buscarla ya, sin esperar al temporizador:
`systemctl start bideplus-deploy.service`.

Si healthchecks.io avisa con «R2 lleva más de 24 horas sin responder», no es el fútbol: las versiones llegan por
GitHub, pero R2 está mal (el token de solo lectura o el remoto `r2casa`; `rclone lsf r2casa:bideplus-casa`).

## E. Una versión mala

En casa, vuelve a la anterior y retiene la mala:

```bash
./bin/deploy.sh atras
```

Retiene su commit: tampoco se pone la versión de la noche siguiente con el mismo código. Si la anterior también está
mal, repítelo (las retenciones se suman). Vercel tiene la misma versión mala, así que el arreglo de verdad es revertir
el cambio en GitHub: la versión del revert es otro commit y casa la pone sola. Si el fallo eran los datos y se arregla
sin commit nuevo, `./bin/deploy.sh reanudar`.

## F. El portátil no vuelve: casa en otra máquina

Mientras tanto, la gente está en Vercel (parte A). En la máquina nueva:

1. Docker, Tailscale (con el mismo nombre de máquina), `rclone` y `age`. Después, el bloque 4 de
   [DOMINGO.md](DOMINGO.md): el clon del repo y el enlace a `/srv/infra/bideplus` (rclone para R2 sale de la copia,
   en el paso 2).
2. El `.env` y `rclone.conf` de la última copia. Bájala del remoto de `BACKUP_REMOTO` (Google Drive, ficheros `bideplus-*.tar.gz.age`)
   y ábrela con la clave **privada** de age:

   ```bash
   age -d -i clave-privada.txt bideplus-AAAAMMDD-HHMM.tar.gz.age | tar -xz
   ```

   ```bash
   install -m 600 bideplus/env /srv/infra/bideplus/.env
   ```

   ```bash
   install -D -m 600 bideplus/rclone.conf /root/.config/rclone/rclone.conf
   ```

   Con Redis en casa, una vez arrancado todo (paso 3), sus datos. **No** basta con dejar `redis-dump.rdb` en la
   carpeta de Redis: con el AOF puesto, Redis lo ignora y arranca vacío. Con el guion:

   ```bash
   cd /srv/infra/bideplus && ./bin/restaurar-redis.sh /ruta/a/bideplus/redis-dump.rdb
   ```

   Sin la copia, lo de Upstash: `docker compose run --rm almacen copiar`.
3. `docker compose build app`, `./bin/deploy.sh`, `docker compose up -d` y los temporizadores (bloques 4, 6 y 7 de
   DOMINGO.md). El túnel es el mismo (su token va en el `.env`), así que no hay que tocar nada en Cloudflare.
   La clave de la segunda vía del despliegue (`casa-age.key`) no va en la copia: haz otra y cambia la variable
   `CASA_AGE_RECIPIENT` en GitHub ([CASA.md](../docs/CASA.md), sección 4).
4. `./bin/smoke.sh https://casa.bideplus.eus` y, fuera de una franja del fútbol, `./bin/cambio.sh casa`.

**La clave privada de age no puede estar solo en el portátil:** si se pierde el portátil, se pierden con él todas las
copias. Guárdala también fuera (un gestor de contraseñas, un USB en un cajón).

## Las cuentas que tienes que tener a mano

Todas con segundo factor, y con el acceso guardado fuera del portátil:

| Cuenta | Para qué en una emergencia |
|---|---|
| Cloudflare | el registro `www` (parte A), el túnel y la caché |
| Vercel | la reserva |
| GitHub | el código, los despliegues, la segunda vía de las versiones de casa y revertir una versión mala |
| Tailscale | entrar al servidor, y el split DNS de `bideplus.eus` |
| UptimeRobot | los avisos cuando cae todo |
| Google Drive | las copias cifradas |
| Upstash | el almacén que usa Vercel |
| DonDominio | el dominio `bideplus.eus`: con la renovación automática puesta, o un día caduca y no queda nada |
