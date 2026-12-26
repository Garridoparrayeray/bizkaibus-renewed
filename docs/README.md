# Manual de operación de BidePlus

Todo lo necesario para mantener BidePlus (<https://www.bideplus.eus>) sin ayuda: cómo está montado, de dónde salen
los datos, cómo se despliega, qué cuentas y claves hay, cómo se cuida el servidor de casa y qué hacer en cada caso.
Está escrito para leerlo de corrido o a trozos, y para meterlo tal cual en un buscador o un RAG: cada fichero se
entiende solo y dice de qué fichero del repositorio sale cada cosa.

Lo que no está en el repositorio (valores de las claves, ajustes de paneles que no se ven desde el código) se dice
como «no consta». Ningún fichero de este manual lleva secretos: el repositorio es público.

## Cómo está montado, en un párrafo

Desde el 6-12-2026, `www.bideplus.eus` lo sirve el portátil de casa (`serverplusa`, Debian con Docker) a través de
Cloudflare y un túnel: nginx, PHP-FPM y las bases SQLite de cada versión, con un Redis propio para el directo y los
avisos. Vercel tiene siempre la misma versión y es la reserva: un vigía en el portátil le pasa `www` cuando casa no
responde o cuando los bloqueos del fútbol nos afectan, y la trae de vuelta cuando pasan. Vercel usa Upstash, que recibe
de casa una copia cada 10 minutos. Todo sale de `master` en GitHub: un flujo reconstruye los datos cada noche,
despliega en Vercel y deja el paquete de casa en un bucket privado de R2 (y, cifrado, en la release «casa» de GitHub,
por si casa no llega a R2), que casa recoge en menos de 5 minutos.
cron-job.org llama cada minuto a `/api/live/record` para grabar el directo y mandar las notificaciones.

El esquema con dibujos: el documento «Arquitectura de BidePlus» (un artefacto de claude.ai, fuera del repo).

## Los ficheros

**Empieza por [DIA-A-DIA.md](DIA-A-DIA.md)**: qué va solo, qué hay que mirar, cómo cambiar algo, las fechas que vienen
y lo que queda pendiente.

| Fichero | Qué responde | Léelo cuando… |
|---|---|---|
| [PIEZAS.md](PIEZAS.md) | Qué es cada parte de la app: rutas, API, clases, fichas de red, directo, `/api/status` campo a campo, notificaciones, planificador, cliente, cabeceras | quieras entender o tocar la app |
| [DATOS.md](DATOS.md) | De dónde sale cada dato: las 32 redes y sus fuentes, cómo se construyen las bases, las releases, la reconstrucción de la noche, festivos, añadir o retirar una red, el directo grabado | falle un horario o quieras cambiar una red |
| [FLUJOS.md](FLUJOS.md) | Ramas, PRs y los flujos de GitHub Actions uno a uno; el despliegue a producción; volver atrás; avisos a los usuarios | vayas a publicar algo o un flujo salga en rojo |
| [CUENTAS.md](CUENTAS.md) | Cada cuenta y servicio, dónde vive cada secreto, cómo cambiar cada clave, DNS, Cloudflare, costes, aviso legal | haya que cambiar una clave o se pierda un acceso |
| [CASA.md](CASA.md) | El servidor de casa a fondo: cada guion de `bin/`, systemd, nginx, Redis, actualizar, reiniciar, copias, la fase 2, problemas frecuentes | trabajes en `serverplusa` |
| [VIGILANCIA.md](VIGILANCIA.md) | Quién vigila qué (UptimeRobot, Plusa, «Vigilar el directo», el vigía), cómo mirarlo a mano, el cron y las estadísticas de visitas | llegue un aviso o quieras saber cuánta gente entra |
| [RECETAS.md](RECETAS.md) | Las tareas habituales paso a paso: publicar, probar, volver atrás, avisos, pasar `www` a Vercel, reiniciar, el cron, las copias, el almacén | tengas que hacer algo concreto ya |

Y en `infra/serverplusa/`:

| Fichero | Qué es |
|---|---|
| [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md) | **Si se cae BidePlus**: qué se ha caído y qué hacer, también desde el móvil |
| [DOMINGO.md](../infra/serverplusa/DOMINGO.md) | El guion del cambio a casa del 6-12-2026, bloque a bloque (histórico; para repetirlo en otra máquina) |
| [README.md](../infra/serverplusa/README.md) | Por qué casa, qué hay en `infra/serverplusa/` y la fase 2 |

## Por dónde empezar

- **Algo está caído:** [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md). Primero el móvil con datos y sin Wi-Fi.
- **Ha llegado un aviso:** [VIGILANCIA.md](VIGILANCIA.md), sección 7, «Qué hacer con cada aviso».
- **Tengo que hacer algo:** [RECETAS.md](RECETAS.md). Si no está, [FLUJOS.md](FLUJOS.md), sección 10, «Quiero… →
  flujo o comando».
- **No entiendo por qué algo funciona así:** [PIEZAS.md](PIEZAS.md) para la app, [CASA.md](CASA.md) para el
  servidor y [DATOS.md](DATOS.md) para los datos.
- **Empiezo de cero (otra persona, otro portátil):** este fichero, [PIEZAS.md](PIEZAS.md) secciones 1 y 2,
  [CUENTAS.md](CUENTAS.md) sección 1 y [CASA.md](CASA.md) sección 1. Para montar casa en otra máquina,
  [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md), parte F.

## Lo que hay que tener fuera del portátil

Si el portátil se pierde, con él se van el `.env` de casa y, si solo está ahí, la clave privada de age que abre las
copias. La lista completa de lo que hay que guardar en un gestor de contraseñas o en un USB está en
[CUENTAS.md](CUENTAS.md), sección 16.

## Convenciones del manual

- Las órdenes del servidor se ejecutan como root dentro de `/srv/infra/bideplus`, salvo que se diga otra cosa. Cada
  bloque de código lleva una sola orden.
- Las horas de los programados de GitHub van en UTC; las del servidor, en hora de Madrid.
- «Casa» es el portátil `serverplusa`; «la reserva» es Vercel; «el almacén» es Redis (el de casa o Upstash).
- Las fechas son las del estado descrito. Cuando algo cambie, cambia el manual en el mismo PR.
