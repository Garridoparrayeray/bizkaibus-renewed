# Flujos: del código a producción

Cómo llega un cambio de BidePlus (Bide+, `www.bideplus.eus`) desde una rama hasta producción, qué hace cada flujo de
GitHub Actions, cómo se vuelve atrás y cómo se avisa a los usuarios. Todo sale de `.github/workflows/`,
`.github/scripts/`, `bideplus/scripts/`, `CONTRIBUTING.md`, `README.md`, `bideplus/README.md` e `infra/serverplusa/`.

Otros documentos de este manual: la arquitectura de la app en [PIEZAS.md](PIEZAS.md), las fuentes de datos y cómo se
construyen en [DATOS.md](DATOS.md), las cuentas, los secretos y los costes en [CUENTAS.md](CUENTAS.md), el servidor de
casa en [CASA.md](CASA.md) y la vigilancia en [VIGILANCIA.md](VIGILANCIA.md). Las caídas se arreglan con
[EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md).

Palabras que se repiten en este documento:

- **La app**: la carpeta `bideplus/` del repositorio público `garridoparrayeray/bizkaibus-renewed`.
- **El motor**: el repositorio privado `Garridoparrayeray/bideplus-engine`. Los flujos lo traen con el secreto
  `ENGINE_REPO_TOKEN` y lo colocan en `bideplus/engine` (esa carpeta no está en el repo público).
- **Casa**: el servidor `serverplusa` (`infra/serverplusa/`), que sirve `www` por Cloudflare y un túnel. Vercel es la
  reserva caliente.
- **La noche**: la ejecución programada de «Rebuild schedule data» (`rebuild-schedule.yml`).
- **Madrid**: hora peninsular. En invierno (CET) es UTC+1; en verano (CEST), UTC+2.

## 1. El camino en resumen

```
rama de trabajo ──> pull request ──> «Tests» (solo si el cambio toca bideplus/**)
                                          │
                               merge en master (squash)
                                          │
        «Rebuild schedule data»: push a master con bideplus/**, cada noche, a mano o desde el cron externo
                                          │
                 ┌────────────────────────┴─────────────────────────┐
     producción en Vercel                                  paquete al bucket privado de R2
     (vercel build + vercel-launcher.py                    (.github/scripts/paquete-casa.sh)
      + vercel deploy --prebuilt --prod)                   y, cifrado, a la release «casa»
                                                           (.github/scripts/paquete-casa-github.sh)
                                                                      │
                                                     casa: deploy.sh, cada 5 minutos, lo baja (de
                                                     GitHub si R2 no responde), comprueba su huella,
                                                     lo pone y pasa las pruebas de humo (ver CASA.md)

rama prueba ──> «Desplegar la prueba» ──> https://bideplusmiamor.vercel.app (preview de Vercel, sin tocar producción)
```

1. Se trabaja en una rama. Si el pull request toca `bideplus/**`, corre «Tests» (`tests.yml`).
2. Al mezclar en `master`, el push lanza «Rebuild schedule data» (`rebuild-schedule.yml`). Según su propio
   comentario, es la **única vía de despliegue**. Un push normal hace un despliegue «rápido»: solo reconstruye las
   redes cuya ficha cambia sus datos (sección 4.2).
3. Ese flujo despliega en Vercel (producción). Con producción comprobada, empaqueta el mismo árbol y lo sube al bucket
   privado de R2 de casa y, cifrado con age, a la release `casa` (la segunda vía).
4. En casa, `infra/serverplusa/bideplus/bin/deploy.sh` mira cada 5 minutos el `latest.json` del bucket (si R2 no
   responde, el `casa.json` de la release `casa`). Si hay versión nueva, la baja, comprueba su huella, la pone y pasa
   las pruebas de humo. Si no las pasa, vuelve sola a la anterior. El detalle está en [CASA.md](CASA.md).
5. Cada noche el mismo flujo hace un despliegue «completo»: todas las redes desde sus GTFS y el planificador, aunque
   no haya cambios de código.
6. La rama `prueba` se despliega sola en cada push con «Desplegar la prueba» (`deploy-prueba.yml`) en
   https://bideplusmiamor.vercel.app. No toca producción, ni las releases, ni git (sección 3.3).

`www` lo sirve casa; Vercel tiene la misma versión y el vigía de casa (`infra/serverplusa/bideplus/bin/vigia.sh`)
pasa `www` a Vercel si casa no responde o hay bloqueos del fútbol
([infra/serverplusa/README.md](../infra/serverplusa/README.md)). Por eso los dos sitios tienen que ir siempre con la
misma versión (sección 4.7).

Lo que **no** despliega nada: los cambios solo en `infra/`, `docs/`, los `*.md` de la raíz, `.github/scripts/` u
otros flujos que no sean `rebuild-schedule.yml`. La tabla completa está en la sección 4.9.

## 2. Ramas, commits y pull requests

### 2.1 Las ramas

| Rama | Para qué | Qué la despliega |
|---|---|---|
| `master` | producción | «Rebuild schedule data» en cada push que toca `bideplus/**` y cada noche |
| `prueba` | la copia de prueba para móviles | «Desplegar la prueba» en cada push (sin filtro de rutas) |
| ramas de trabajo | un cambio cada una | nada en producción. «Tests» en su PR; «Build new network database» si tocan una ficha de red; una vista previa de Vercel si el commit lleva `[preview]` |

- El repo no fija un formato de nombre para las ramas de trabajo. En `origin` hay, por ejemplo, `redes-locales`,
  `novedad-67`, `servidor-casa` y, en el historial, `fix/vercel-limpieza`.
- El motor tiene sus propias ramas: `main` (la usan el despliegue de producción y la captura), `planificador` (la usa
  la copia de prueba) y, si existe, una rama con el mismo nombre que la rama de la app (la usa «Tests»).
- `bideplus/vercel.json` apaga los despliegues de Git de Vercel para `master`
  (`"git": {"deploymentEnabled": {"master": false}}`). Vercel nunca publica `master` por su cuenta: producción solo
  sale del flujo.

### 2.2 Cómo entra un cambio en master

- Los pull requests recientes (#169 y #172 a #176) entraron en `master` como un solo commit con el número del PR al
  final, por ejemplo `Paquete de casa: arregla la subida a R2 (#173)`. Es lo que deja «Squash and merge».
- En el historial hay también merges normales (`Merge pull request #164 from …`,
  `Merge remote-tracking branch 'origin/master' into info-desplegables`) y commits sin número de PR, que llegaron a
  `master` por push directo o por un merge sin PR.
- La configuración del repositorio en GitHub (qué tipos de merge permite, si `master` está protegida, si un PR exige
  «Tests» en verde) **no consta en el repo**.
- Tras cada despliegue, el bot `github-actions[bot]` sube a `master` el commit
  `chore: update geocache, sitemap lastmod and sitemaps` (sección 4.8). `master` cambia casi cada día sin que nadie
  toque nada: actualiza tu copia antes de crear una rama y mezcla `master` en las ramas largas, como se ve en el
  historial.

```bash
git switch master
```

```bash
git pull
```

Un push hecho con el token del propio flujo no lanza otros flujos (regla de GitHub Actions). Por eso el commit del bot
no provoca otro despliegue.

### 2.3 Mensajes de commit y etiquetas que cambian lo que hacen los flujos

- `CONTRIBUTING.md` pide mensajes cortos, en castellano, con el formato `tipo(ámbito): descripción`, por ejemplo
  `fix(bideplus): corrige el horario del primer tren`.
- El historial de `master` usa sobre todo `Área: qué cambia` en castellano (`Servidor de casa: …`, `Recalibrado: …`,
  `¿A dónde vas?: …`) y alguna vez `ci: …`. El bot escribe `chore: update geocache, sitemap lastmod and sitemaps`.
- Tres etiquetas en el mensaje cambian lo que pasa al subirlo:

| Etiqueta | Quién la lee | Efecto |
|---|---|---|
| `[datos]` | `rebuild-schedule.yml`, paso «Decidir el tipo de despliegue» (el mensaje entero del commit que llega a `master`) | el push hace un despliegue **completo** (todas las redes) en vez de rápido |
| `[preview]` | `bideplus/vercel.json`, `ignoreCommand` (mira el último commit de la rama) | Vercel construye una vista previa de esa rama. Sin la etiqueta, Vercel no construye nada |
| `[skip ci]` | GitHub Actions (regla de GitHub) | ese push no lanza los flujos de push ni de PR: ni «Tests» ni despliegue. El cambio sale en el siguiente despliegue (como tarde, la noche). Se usó en `Euskotren y tranvías: Moveuskadi como fuente principal del GTFS y NAP como respaldo [skip ci]` |

### 2.4 Pull requests y la «Calidad del código»

- Una pull request por cambio, con qué cambia y cómo se ha probado (`CONTRIBUTING.md`, «Commits y pull requests»).
- La plantilla `.github/PULL_REQUEST_TEMPLATE.md` tiene «Qué cambia», «Cómo lo has probado» y una lista:
  `python tests/run-all.py` en verde, pruebas ampliadas si hay lógica, rutas, campos u operadores nuevos, el estilo
  del entorno, textos en castellano, euskera, inglés y francés, sin `.sqlite` regenerados, claves ni datos
  personales, y la aceptación del punto 3 de `LICENSE`.
- Si el cambio toca llegadas, la plantilla pide pegar la salida de
  `php engine/bizkaibus/tools/realtime-backtest.php analyze` (desde `bideplus`).
- **«Calidad del código» no es un flujo aparte.** Es `bideplus/tests/code-quality.php`: comprueba las pautas de
  `CONTRIBUTING.md` (formato, sin operador ternario, prefijos de tipo en PHP, textos en los cuatro idiomas, nada
  muerto, funciones repetidas, ninguna red nombrada fuera de su ficha…). Con el motor presente, revisa también su
  código, menos su laboratorio, su documentación y sus datos. La lanza `tests/static-checks.py`, que corre en
  «Tests» (paso «Static checks, unit tests and data integrity») y dentro de `tests/run-all.py`. Solo mira lo que
  está dentro de `bideplus/` (lista los ficheros con `git ls-files` desde esa carpeta).
- «Tests» solo corre en los PR que tocan `bideplus/**` o `.github/workflows/tests.yml` (sección 3.1).

### 2.5 Cambios en la app y en el motor a la vez

Lo dice `bideplus/README.md`, «El algoritmo»:

- Las pruebas de una rama de la app usan la rama del motor con el mismo nombre, si existe; si no, `main`.
- El despliegue a producción y la captura usan siempre `main` del motor. La copia de prueba usa su rama
  `planificador`.
- **Con cambios en los dos repositorios, primero se fusiona el motor en `main` y luego la app en `master`.** Al revés,
  producción saldría con la app nueva y el motor viejo.

Consecuencia: lo que entra en `main` del motor llega a producción en el siguiente despliegue de la app (un push a
`master` o la noche), sin ningún commit en la app. Lo mismo pasa con los datos que sube cada día el recalibrado de
«Ritmo de los buses» (sección 3.9).

## 3. Los flujos de GitHub Actions, uno a uno

| Fichero | Nombre en Actions | Se lanza | Deja |
|---|---|---|---|
| `tests.yml` | Tests | PR y push a `master` con `bideplus/**`; a mano | nada (verde o rojo) |
| `rebuild-schedule.yml` | Rebuild schedule data | push a `master` con `bideplus/**`; 01:17 y 04:47 UTC; `repository_dispatch` `rebuild-schedule`; a mano | despliegue en Vercel, paquete en R2, releases `bases` y `planificador`, commit del bot, incidencia de avisos |
| `deploy-prueba.yml` | Desplegar la prueba | push a `prueba`; a mano (en `prueba`) | preview en `bideplusmiamor.vercel.app` |
| `rollback-production.yml` | Rollback production | a mano | producción de Vercel en el despliegue anterior |
| `check-production.yml` | Check production | a mano | nada (verde o rojo) |
| `live-health.yml` | Vigilar el directo | cada hora de 06:23 a 21:23 UTC; `repository_dispatch` `live-health`; a mano | nada; correo de GitHub si sale en rojo |
| `aviso.yml` | Aviso a los usuarios | a mano | `notice.json` en la release `avisos` |
| `build-new-network.yml` | Build new network database | push a una rama que no es `master` con una ficha de red | artefacto `bases-nuevas` (7 días) |
| `pace-capture.yml` | Ritmo de los buses (k) | a las :17 de cada hora, cada 10 minutos y a las 04:00 UTC; a mano | releases `pace-data*`, archivo y commit en el motor |
| `eta-historial.yml` | Historial de precision de las llegadas | a mano | `eta-eval-historial.jsonl` en la release `pace-data` |
| `rebuild-schedule-gasolinera.yml` | Rebuild schedule data gasolinera | 03:00 UTC; a mano | es de otra app (GasolineraPlus) |

**Dónde se leen los registros.** En GitHub, repositorio › Actions › el flujo › la ejecución › el trabajo › el paso.
El resumen de la ejecución (arriba, «Summary») recoge lo que cada flujo escribe en `GITHUB_STEP_SUMMARY`. Con la CLI:

```bash
gh run list --workflow rebuild-schedule.yml --limit 5
```

```bash
gh run view <id de la ejecución> --log-failed
```

**Volver a lanzar una ejecución.** En la ejecución, «Re-run jobs» (o «Re-run failed jobs»). Un re-run repite el
**mismo commit y el mismo evento** que la ejecución original (regla de GitHub). En «Rebuild schedule data», volver a
lanzar una ejecución vieja despliega ese commit viejo. Para desplegar el `master` de ahora, lanza una ejecución nueva.

**Lanzar un flujo a mano.** En GitHub: Actions › el nombre del flujo › «Run workflow» › rama › entradas › «Run
workflow». Con la API REST (responde 204 y no imprime nada):

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/<fichero>.yml/dispatches -f ref=master -f 'inputs[<entrada>]=<valor>'
```

### 3.1 «Tests» (`tests.yml`)

**Para qué.** La batería completa de pruebas sobre una rama. Es la puerta antes de mezclar en `master`.

**Cuándo se lanza.**

- `pull_request` cuyo cambio toca `bideplus/**` o `.github/workflows/tests.yml`.
- `push` a `master` con esas mismas rutas. Las demás ramas se prueban por su PR, para no correr dos veces.
- A mano (`workflow_dispatch`, sin entradas).
- `concurrency: tests-<ref>` con `cancel-in-progress: true`: un push nuevo a la misma rama o PR cancela la ejecución
  anterior.

**Qué hace.** Todo desde `bideplus`, con PHP 8.3, Node 22, Python 3.12 y `BASE_URL=http://localhost:8011`:

1. «Rama del algoritmo»: pregunta a la API de GitHub si el motor tiene una rama con el nombre exacto de esta
   (`github.head_ref` o `github.ref_name`). Si la tiene, usa esa; si no, `main`.
2. Trae el motor a `bideplus/engine` con `ENGINE_REPO_TOKEN`.
3. «Bajar las bases»: `php scripts/fetch-databases.php` baja las de producción (release `bases`). Las que faltan o no
   están en `data/bases.json` (una red nueva de la rama, una reservada como `villavesas`) se construyen con
   `php scripts/build-database.php` desde su GTFS. Sin la release, todas se construyen así («unos 6 minutos más»).
4. «Datos del planificador publicado»: baja `planificador.tar.gz` de la release `planificador` y rehace los paquetes
   con la herramienta del motor de esta prueba (`engine/planner/tools/build-packs.php` y
   `.github/scripts/planner-packs.py`). Si falla, sigue (`continue-on-error`) y `tests/ui-route.mjs` no prueba nada.
5. `php scripts/build-network-map.php` y `php scripts/build-offline-data.php`.
6. Arranca `php -S localhost:8011 dev-router.php` con 8 procesos (`PHP_CLI_SERVER_WORKERS=8`).
7. Las pruebas, en este orden:
   - `python tests/static-checks.py`: sintaxis, lo generado desde las fichas, `code-quality.php`, `unit-test.php`,
     `engine-test.php`, `build-test.php`, `data-integrity.php`, `store-test.php`, `push-test.php`, `geocache-test.php`
     y la traducción de `vercel.json` a nginx (`scripts/build-nginx-conf.php`).
   - Las del planificador del motor, en `bideplus/engine/planner`: `tests/quality.py`, `tests/scenarios.py`,
     `tests/places.mjs`, `tests/live-capture.py`, un driver en C compilado con AddressSanitizer y UBSan, y
     `tests/scenarios.py` y `tests/pareto.py` con ese driver.
   - `tests/api-smoke.py`, `tests/api-contract.py`, `tests/seo-check.py`, `tests/offline-schedule.mjs`,
     `tests/schedule-periods.mjs`, `tests/linkify.mjs`, `tests/fares.mjs`, `tests/aviso-script.py`.
   - Los scripts de los flujos: `tests/live-health.py`, `tests/podar-acumulado.py`, `tests/planner-packs.py`,
     `tests/vercel-deploy.py`, `tests/rebuild-commit.py`, `tests/avisos-reconstruccion.py` y `tests/pace-data.py`.
   - Las de navegador (`CHROME_PATH=google-chrome`): `ui-battery.mjs`, `ui-offline.mjs`, `ui-alerts.mjs`,
     `ui-nearby.mjs`, `ui-bide.mjs`, `ui-edge.mjs` y `ui-route.mjs`.
8. Si algo falla, el paso «Server log (on failure)» imprime el registro del servidor PHP.

**Secretos.** `ENGINE_REPO_TOKEN`, `NAP_API_KEY` y el token automático del flujo (`github.token`) para bajar releases.

**Deja.** Nada: verde o rojo.

**Duración.** No consta. Tope: 40 minutos.

**Lanzarlo a mano.** Actions › «Tests» › Run workflow › la rama.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/tests.yml/dispatches -f ref=<rama>
```

**Si falla.**

- Abre el paso en rojo: cada prueba imprime qué comprobación falla.
- Falla «Traer el algoritmo»: `ENGINE_REPO_TOKEN` caducado o sin acceso al motor ([CUENTAS.md](CUENTAS.md)).
- Falla «Bajar las bases» o tarda mucho: no se puede leer la release `bases` y se construyen desde los GTFS; si una
  fuente está caída, la red no se construye.
- Las pruebas de navegador relanzan el navegador hasta tres veces si no responde en 20 s (`tests/browser.mjs`).
- Volver a lanzarlo es seguro: no escribe nada.
- Para reproducirlo en local, sección 9.
- En un push a `master`, un «Tests» en rojo **no frena el despliegue**: «Rebuild schedule data» corre a la vez y no
  lo espera. La puerta real es el PR.

### 3.2 «Rebuild schedule data» (`rebuild-schedule.yml`)

**Para qué.** Reconstruir las bases de todas las redes y el planificador, y desplegar en Vercel y en casa. Es la única
vía de despliegue de producción. El despliegue paso a paso está en la sección 4.

**Cuándo se lanza.**

| Disparador | Detalle | Tipo de despliegue |
|---|---|---|
| `push` a `master` | si toca `bideplus/**` o `.github/workflows/rebuild-schedule.yml` | rápido, salvo los casos de la sección 4.2 |
| `schedule` `17 1 * * *` | 01:17 UTC: 02:17 en invierno y 03:17 en verano (Madrid) | completo; no hace nada si hoy (UTC) ya hay una completa del mismo commit |
| `schedule` `47 4 * * *` | 04:47 UTC: 05:47 en invierno y 06:47 en verano; es el de respaldo | igual que el anterior |
| `repository_dispatch` `rebuild-schedule` | desde el cron externo (sección 7) | igual que los programados |
| `workflow_dispatch` | entrada `aceptar_planificador` (booleana, `false` por defecto) | completo, siempre |

`concurrency: rebuild-and-deploy` sin cancelar: un despliegue cada vez. Si llegan varios mientras uno trabaja, solo
espera el último y los intermedios salen como cancelados.

**Qué hace.** Dos trabajos:

1. `decidir` (tope 5 minutos). En un programado o un `repository_dispatch`, baja `bases.json` (o `bases.json.nuevo`)
   de la release `bases`. Si su `rebuilt` es de hoy (UTC) y su `commit` es este mismo commit, no hace nada y lo dice
   en el resumen («Hoy ya hay una reconstrucción completa de este commit»). Si un programado cancela un push que
   esperaba turno, el commit no coincide y despliega.
2. `rebuild-and-deploy` (tope 150 minutos; permisos `contents: write` e `issues: write`):
   - Trae el motor (rama por defecto, `main`). PHP 8.3 y Node 22.
   - Decide qué redes reconstruir (sección 4.2) y baja las bases de producción.
   - Reconstruye Bizkaibus (`build-database.php --network=bus`) y las demás. Si falla una obligatoria
     (`gtfs.required`), para y producción sigue como estaba. Si falla una opcional, va la de ayer y queda un aviso.
     Una red sin ningún viaje en los próximos 14 días (un GTFS vacío pero válido) cuenta como fallida.
   - Comprueba que todas las bases existen y no están vacías.
   - Rehace los sitemaps (`build-sitemap.php --save-state`), el mapa de la red (`build-network-map.php`) y los
     horarios sin conexión (`build-offline-data.php`).
   - Puerta: `tests/unit-test.php`, `tests/data-integrity.php` y `tests/api-contract.py` con un servidor local.
   - Prepara las bases de la release `bases` (`prepare-databases.php`, sin las de `REDES_RESERVADAS`).
   - El planificador: baja el de ayer, hace los paquetes de horarios, las tablas de andar y los lugares con los mapas
     de OpenStreetMap (con caché por semana), pasa las consultas fijas (`tests/planner-check.php`) y hace el mapa base
     de Bizkaia (`.github/scripts/mapa-base.sh`). Si el nuevo no pasa, va el de ayer. Detalle en [DATOS.md](DATOS.md).
   - Copia el planificador a la app (`.github/scripts/publicar-planificador.py`) y pone la huella en `sw.js`
     (`scripts/stamp-sw.php`).
   - Despliega en Vercel y comprueba producción (secciones 4.4 y 4.5).
   - Sube el paquete de casa a R2 y su copia cifrada a la release `casa` (sección 4.6).
   - Guarda las releases, sube el commit del bot, avisa a IndexNow, vigila el directo, limpia Vercel, resume el
     horario publicado, mira el certificado de Vercel para `www` y avisa al dueño (sección 4.8).

Variables fijas en el propio fichero: `REDES_RESERVADAS: villavesas` (decisión del dueño: esas redes no van a las
releases públicas ni al planificador, pero siguen en la app), y los mapas de OpenStreetMap (`OSM_ORIGEN`,
`MAPAS_OSM`, `MAPAS_ALREDEDOR`, `MAPAS_FONDO`, `MAR_ORIGEN`).

**Secretos.** `ENGINE_REPO_TOKEN`, `NAP_API_KEY`, `VERCEL_TOKEN`, `VERCEL_ORG_ID`, `VERCEL_PROJECT_ID_BIDEPLUS`,
`R2_CASA_ENDPOINT`, `R2_CASA_ACCESS_KEY_ID`, `R2_CASA_SECRET_ACCESS_KEY`, `R2_CASA_BUCKET` y `github.token`. Dónde
se guardan y cómo se renuevan: [CUENTAS.md](CUENTAS.md).

**Deja.**

- Un despliegue de producción en Vercel.
- Un paquete y un `latest.json` nuevos en el bucket privado de R2 de casa.
- Las releases `bases` y, si el planificador nuevo pasa la puerta, `planificador`.
- El commit `chore: update geocache, sitemap lastmod and sitemaps` en `master`, si algo cambió.
- Un comentario en la incidencia abierta «Avisos de la reconstrucción diaria», si los avisos han cambiado.
- En el resumen: «Redes reconstruidas en este despliegue», «Planificador desplegado», «Mapa base», «Paquete de casa
  subido» y la tabla «Horario publicado de cada red».

**Duración.** No consta. Tope: 150 minutos (OSM 20, andar 75, mapa base 30, paquetes 10, consultas 10).

**Lanzarlo a mano.** Actions › «Rebuild schedule data» › Run workflow › rama **`master`**. El flujo no comprueba la
rama: lanzado desde otra, desplegaría esa rama en producción.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/rebuild-schedule.yml/dispatches -f ref=master
```

Para aceptar un planificador que tarda más que el de ayer (un recorte real de horarios):

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/rebuild-schedule.yml/dispatches -f ref=master -f 'inputs[aceptar_planificador]=true'
```

**Si falla.** Mira qué paso está en rojo:

| Paso en rojo | Qué ha pasado | Producción | Qué hacer |
|---|---|---|---|
| «Rebuild the other networks» con «No se pudo reconstruir X (obligatoria)», o «Rebuild BizkaiBus+ database» | el GTFS de una red obligatoria no se pudo bajar o construir | intacta: no se ha desplegado nada | leer el error de la red. Si la fuente está caída, esperar al de respaldo (04:47 UTC) o relanzar más tarde. [DATOS.md](DATOS.md) |
| «Verify databases exist and are non-empty» | una base falta o está vacía | intacta | igual que el anterior |
| «Check rebuilt data before deploying» | las bases nuevas rompen las pruebas unitarias, la integridad o el contrato de la API | intacta | leer qué prueba falla: casi siempre un cambio en los datos del operador. Arreglar con un PR |
| «Planificador al despliegue» | no hay planificador ni de hoy ni de ayer | intacta | revisar los pasos del planificador y la release `planificador` |
| «Install Vercel CLI» o «Deploy freshly rebuilt database to production» | npm, Vercel, el token o el lanzador (`vercel-launcher.py`: «No hay funciones») | sigue el despliegue anterior | revisar `VERCEL_TOKEN` y el proyecto ([CUENTAS.md](CUENTAS.md)); relanzar |
| «Comprobar producción» | Vercel no da 200 en `/api/lines` en un minuto, o da 200 sin `x-vercel-id` (`VERCEL_DESTINO` ya no es Vercel) | Vercel tiene el despliegue nuevo; casa **no** se ha actualizado; la limpieza no ha corrido | «Check production» y, si Vercel sirve `www`, «Rollback production» (sección 5). Sin `x-vercel-id`, poner en `VERCEL_DESTINO` el destino de Vercel para `www` (sección 4.5) |
| «Horario publicado de cada red» | una red obligatoria se queda sin horario en pocos días, una conservada caduca o un respaldo es viejo | **desplegada** (va casi al final) | leer la tabla del resumen; [DATOS.md](DATOS.md) |
| «Certificado de Vercel para www» | al certificado que sirve Vercel para `www` le quedan menos de 25 días, o no se puede leer | **desplegada** (va casi al final) | [CASA.md](CASA.md), sección del certificado de Vercel |

- Lo demás solo avisa (`::warning::` y la incidencia «Avisos de la reconstrucción diaria»): el planificador de ayer
  porque el nuevo no pasa las consultas fijas, un planificador desplegado de hace 3 días o más, la tabla de andar de
  la semana pasada, el paquete de casa sin subir, su copia cifrada sin subir (o cerca del límite de 2 GiB de GitHub),
  las bases sin guardar en la release, el commit del bot sin subir, IndexNow, el directo de alguna red.
- «El planificador nuevo no se ha podido hacer o no pasa las consultas fijas»: si es por un recorte real de horarios
  (tarda más que ayer), relanza con `aceptar_planificador=true`.
- «Re-run failed jobs» es seguro si la ejecución es del último commit de `master`. Las subidas son idempotentes: cada
  base lleva su huella en el nombre, `bases.json` va el último y el commit del bot se rehace sobre el `master` del
  momento. Si `master` ha avanzado, lanza una ejecución nueva.

### 3.3 «Desplegar la prueba» (`deploy-prueba.yml`)

**Para qué.** Una copia entera de la app de producción, con el planificador, en https://bideplusmiamor.vercel.app,
para probar en el móvil. Es un despliegue *preview* de Vercel. No toca producción, ni las releases, ni git, y queda
fuera de los buscadores.

**Cuándo se lanza.**

- `push` a la rama `prueba`, toque lo que toque.
- A mano, con la entrada `aceptar_planificador` (booleana, `false` por defecto). El trabajo solo corre si la rama es
  `prueba` (`if: github.ref == 'refs/heads/prueba'`): lanzado desde otra rama, no hace nada.
- `concurrency: deploy-prueba` sin cancelar.

**Qué hace.**

1. Trae el motor en su rama `planificador`.
2. Construye **todas** las redes desde su GTFS. Si falla una obligatoria, para. Si falla una opcional, usa la de
   producción, solo leída: la de la release `bases` o, si no la hay, la de `master`.
3. Mapa de la red y horarios sin conexión.
4. Lee el planificador de producción (release `planificador`) para no rehacer la tabla de andar si vale. Hace los
   paquetes, las tablas de andar con OpenStreetMap si hacen falta y el mapa base. Aquí un fallo de los paquetes o de
   andar para el flujo.
5. Pasa las consultas fijas frente a las de producción (`tests/planner-check.php`). Si no pasa, **no despliega**,
   salvo con `aceptar_planificador=true`.
6. `tests/unit-test.php`, `tests/data-integrity.php` y `tests/api-contract.py`.
7. «Modo prueba» (`.github/scripts/modo-prueba.py`), solo en la copia del runner: `noindex`, sin Google, sitemap,
   `llms.txt` ni IndexNow, sin Vercel Insights, el almacén solo lee, sin claves de notificaciones ni del cron, y
   `/api/push/key` da `null`. Si un texto que hay que cambiar ya no está tal cual, para.
8. «Preparar Vercel» (con `.github/scripts/vercel-api.sh`): el dominio `bideplusmiamor.vercel.app` pasa a seguir la
   rama `prueba` si es del proyecto, quita la protección de las previews (`ssoProtection`), avisa si hay contraseña
   (`passwordProtection`) y se asegura de que `VERCEL_SUPPORT_LARGE_FUNCTIONS=1` vale también para *preview*.
9. Instala la CLI de Vercel en su **última versión** (`vercel@latest`), hace `vercel pull --environment=preview`,
   `vercel build` (sin `--prod`), parchea con `bideplus/scripts/vercel-launcher.py`, `vercel deploy --prebuilt` y
   `vercel alias set <url> bideplusmiamor.vercel.app`.
10. «Comprobar la prueba»: el alias apunta al despliegue nuevo, `/api/lines` da 200 (un 401 es la protección de las
    previews), los ficheros del planificador dan 200, el mapa base se sirve a trozos (206, solo aviso), la portada
    lleva `X-Robots-Tag: noindex`, `robots.txt` dice `Disallow: /`, no hay `sitemap.xml`, `/api/push/key` no da clave
    y no se sirve nada privado (`.github/scripts/comprobar-privado.sh`).

**Secretos.** `ENGINE_REPO_TOKEN`, `NAP_API_KEY`, `VERCEL_TOKEN`, `VERCEL_ORG_ID`, `VERCEL_PROJECT_ID_BIDEPLUS` y
`github.token`. El `VERCEL_TOKEN` tiene que poder cambiar dominios, protección y variables del proyecto (acceso
completo al equipo): si no, `vercel-api.sh` para con un 403 que lo explica.

**Deja.** Un despliegue *preview* con el alias `bideplusmiamor.vercel.app` y el resumen «Prueba desplegada».

**Duración.** No consta. Tope: 150 minutos.

**Lanzarlo a mano.** Actions › «Desplegar la prueba» › Run workflow › rama **`prueba`**.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/deploy-prueba.yml/dispatches -f ref=prueba
```

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/deploy-prueba.yml/dispatches -f ref=prueba -f 'inputs[aceptar_planificador]=true'
```

**Poner un cambio en la prueba.** Mezcla tu rama en `prueba` y súbela (así entró `novedad-67` en `prueba`):

```bash
git switch prueba
```

```bash
git merge <rama>
```

```bash
git push origin prueba
```

**Si falla.**

- 403 de Vercel en «Preparar Vercel»: el token no tiene acceso completo al equipo del proyecto.
- «Modo prueba» para: la app ha cambiado un texto que `modo-prueba.py` parchea. Hay que ajustar el script.
- «Planificador, consultas fijas» en rojo: el planificador de la prueba tarda más que el de producción o se queda sin
  opciones. Si es un recorte real de horarios, relanza con `aceptar_planificador=true`.
- 401 en «Comprobar la prueba»: la protección de las previews sigue puesta.
- Volver a lanzarlo es seguro: solo toca la preview y los ajustes de Vercel citados.

### 3.4 «Rollback production» (`rollback-production.yml`)

**Para qué.** Volver al despliegue de producción anterior en **Vercel** cuando uno sale mal y no se puede esperar al
siguiente. No toca casa.

**Cuándo se lanza.** Solo a mano, desde cualquier rama. Tope: 10 minutos.

**Secretos.** `VERCEL_TOKEN`, `VERCEL_ORG_ID`, `VERCEL_PROJECT_ID_BIDEPLUS`.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/rollback-production.yml/dispatches -f ref=master
```

El paso a paso, sus límites y su relación con `deploy.sh atras` de casa están en la sección 5.

### 3.5 «Check production» (`check-production.yml`)

**Para qué.** Una comprobación manual del sitio desplegado: lo que importa para el SEO, el directo, las
notificaciones, lo que no se debe publicar y la API.

**Cuándo se lanza.** Solo a mano. Entrada `base_url`: vacía, la `url` de `bideplus/api/Config/site.php`
(`https://www.bideplus.eus`). Tope: 10 minutos. No usa secretos.

**Qué comprueba.**

1. `robots.txt` lleva `Sitemap: <base>/sitemap-index.xml` y `llms.txt` contiene «Bide+».
2. `sitemap-index.xml`, pedido como Googlebot: 200, `Content-Type` XML, XML válido, un sitemap por red más el de
   Bide+, cada uno válido, la portada de cada app (`/?red=<red>`) presente y más de 1000 URL en total.
3. En `/`, en cada `/?red=<red>`, en `/stops/4255` y en `/lines/2151`: título, descripción de 40 caracteres o más,
   `canonical`, JSON-LD y que el `<noscript>` no empiece con el aviso de JavaScript. Los títulos de las apps,
   distintos.
4. `/api/status?red=bus` con el feed de Bizkaibus bien y `/api/push/key` con clave pública. Imprime la cabecera
   `x-vercel-id` de `/api/nearby` (dónde corre el servidor en Vercel) o, si no viene, «casa (sin x-vercel-id)».
5. El directo de cada red con `.github/scripts/live-health.py`.
6. 404 en una parada que no existe y en lo privado (`/data/bizkaibus.sqlite`, `/scripts/build-database.php`, el motor,
   `/api/Networks/bus.php`).
7. `map-data/` y `offline-data/`: el índice y un fichero de más de 1000 bytes por red.
8. `/api/lines` de cada red, las salidas de las paradas 4255, 1137, 2877 y 356 de Bizkaibus (con el recuento de
   estados) y los recorridos de las líneas 651 y 2151.

**Cuándo usarlo.** Tras un despliegue que preocupa, tras un cambio de `www` entre casa y Vercel, o cuando algo parece
roto. Para mirar casa directamente, `base_url=https://casa.bideplus.eus` (la dirección de pruebas de casa, la que usan
`vigia.sh` y `cambio.sh`).

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/check-production.yml/dispatches -f ref=master
```

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/check-production.yml/dispatches -f ref=master -f 'inputs[base_url]=https://casa.bideplus.eus'
```

**Si falla.** Cada paso escribe en `::error::` la URL y lo que esperaba. Las paradas y líneas están fijas en el
fichero: si una deja de existir en los datos de Bizkaibus, el paso falla aunque todo vaya bien. «Sin clave de
notificaciones» nombra el almacén de quien ha respondido: con `x-vercel-id`, Upstash o sus variables en Vercel; sin
ella, el Redis de casa y SRH o sus variables en el `.env` de casa ([CUENTAS.md](CUENTAS.md)). Volver a lanzarlo es
seguro: solo lee.

### 3.6 «Vigilar el directo» (`live-health.yml`)

**Para qué.** Mirar en producción el directo de cada red con `/api/status` y salir en rojo si algo no cuadra. GitHub
avisa por correo cuando sale en rojo.

**Cuándo se lanza.**

- `schedule` `23 6-21 * * *`: a los 23 minutos de cada hora, de 06:23 a 21:23 UTC (de 07:23 a 22:23 en invierno y de
  08:23 a 23:23 en verano, hora de Madrid).
- `repository_dispatch` `live-health`, desde el cron externo (sección 7).
- A mano.
- Lo mismo se mira al final de cada despliegue de «Rebuild schedule data», pero allí solo avisa.

**Qué hace.** Un checkout parcial (`.github/scripts`, `bideplus/api/Core`, `Networks`, `Config`, `bideplus/scripts`)
y `python3 .github/scripts/live-health.py <url de site.php> <todas las redes>`. Las reglas (feeds vacíos, viajes sin
emparejar, retrasos no creíbles, horario caducado, cron externo callado más de 10 minutos) están en la cabecera del
script y explicadas en [VIGILANCIA.md](VIGILANCIA.md), sección 3.

**Secretos.** Ninguno. **Duración:** tope 10 minutos. **Deja:** nada.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/live-health.yml/dispatches -f ref=master
```

**Si falla.** El registro dice qué red y qué regla. Una red con error se vuelve a mirar al minuto antes de darla por
mala. Qué hacer con cada aviso: [VIGILANCIA.md](VIGILANCIA.md), sección 7. Volver a lanzarlo es seguro.

### 3.7 «Aviso a los usuarios» (`aviso.yml`)

**Para qué.** Publicar o quitar el aviso general: un cartel arriba de Bide+ (huelgas, obras, cortes) y, si se marca,
una notificación a los móviles.

**Cuándo se lanza.** Solo a mano, también desde la app de GitHub del móvil. `concurrency: aviso`: dos avisos a la vez
esperan turno. Tope: 10 minutos. Solo usa `github.token` (permiso `contents: write`).

Las entradas, el paso a paso, el comando y cómo no mandar una notificación por error están en las secciones 6.5 y 6.6.

### 3.8 «Build new network database» (`build-new-network.yml`)

**Para qué.** Una red recién añadida en una rama (su ficha en `bideplus/api/Networks/`) aún no está en la release
`bases`. Este flujo construye su base donde está `NAP_API_KEY` y la deja como artefacto para probarla. No la sube a
git. Al llegar a `master`, «Rebuild schedule data» la construye y la publica.

**Cuándo se lanza.** `push` a cualquier rama **menos `master`** que toque `bideplus/api/Networks/*.php` o el propio
fichero. No se puede lanzar a mano (no tiene `workflow_dispatch`). `concurrency` por rama.

**Qué hace.**

1. PHP 8.3. Baja las bases de producción (`fetch-databases.php`).
2. Construye las que faltan con `build-database.php`, sin geocodificar nada nuevo (`GEOCODE_MAX_NEW=0`,
   `GEOCODE_MAX_RETRIES=0`). Si una falla, para.
3. Sube las nuevas como artefacto `bases-nuevas`, 7 días. Si no falta ninguna, no hay artefacto.

**Secretos.** `NAP_API_KEY` y `github.token`. **Duración:** tope 30 minutos.

**Usar el artefacto.** En la ejecución › «Artifacts» › `bases-nuevas`, y descomprimirlo en `bideplus/data/`. Con la
CLI:

```bash
gh run download <id de la ejecución> -n bases-nuevas -D bideplus/data
```

**Si falla.** «No se pudo construir <red>»: la dirección del GTFS, la clave del NAP o la ficha. Para repetirlo,
«Re-run jobs» en la ejecución o un push nuevo a la rama. Cómo se añade una red entera (`scripts/new-network.php`):
`CONTRIBUTING.md`, «Añadir una red», y [DATOS.md](DATOS.md).

### 3.9 «Ritmo de los buses (k)» (`pace-capture.yml`)

**Para qué.** Capturar sin parar el directo de las redes con motor (y guardar el de las que piden solo guardarlo,
`capture = gtfs-rt`) y recalibrar cada día los datos del motor. Las redes salen del registro
(`bideplus/api/Networks`).

**Cuándo se lanza.**

| Cron (UTC) | Hora de Madrid | Qué trabajo |
|---|---|---|
| `17 * * * *` | a las :17 de cada hora | `redes` y `capture`: todas las redes con motor y directo de vehículos, más las `gtfs-rt` |
| `*/10 * * * *` | cada 10 minutos | `capture` de las redes que no son Bizkaibus y no están ya capturando (`.github/scripts/redes-capturando.sh`) |
| `0 4 * * *` | 05:00 en invierno, 06:00 en verano | `recalibrate` |

Entradas a mano: `minutes` (330; para probar, 6), `block` (vacío: hasta la siguiente hora en punto; para probar, 3),
`red` (`bus`), `release` (vacío: la de la red, `pace-data` para Bizkaibus y `pace-data-<red>` para las demás),
`engine_ref` (vacío: la rama principal del motor) y `recalibrate` (`false`).

**Qué hace la captura** (un trabajo por red, `concurrency` por release):

1. Trae el motor, baja la base de la red y mira si el feed trae vehículos. Bizkaibus captura siempre; las demás, solo
   si su feed trae alguno.
2. Reconstruye la base de la red y lanza `.github/scripts/captura-continua.sh`: bloques de una hora de reloj, la
   precisión de cada bloque, las muestras añadidas a la release de la red y las capturas en bruto archivadas en la
   release mensual `capturas-AAAA-MM` (o `capturas-<red>-AAAA-MM`) del motor.
3. Cada trabajo dura unas 5 horas y media (330 minutos; el tope es 350). Al acabar, si ha capturado al menos una hora
   y usa la release de su red, lanza el siguiente (`gh workflow run pace-capture.yml -f red=<red>`). El cron horario
   queda de respaldo; si ya hay una captura, la nueva espera turno y las que sobran salen canceladas (es normal).

**Qué hace el recalibrado** (tope 90 minutos):

1. `.github/scripts/recalibrar.sh` para cada red con motor. Con `red` a mano distinto de `bus`, solo esa red; con el
   valor por defecto, todas. Renfe no tiene muestras acumuladas: su motor aprende de las capturas en bruto de los
   últimos 28 días (releases `capturas-renfe-*` del motor, con `ENGINE_REPO_TOKEN`) con su propio
   `engine/renfe/tools/recalibrar.sh`, que escribe `renfe/data/segment-drifts.json`.
2. Si cambian `*/data/pace-factors.json`, `segment-times.json`, `trip-offsets.json`, `block-chains.json` o
   `segment-drifts.json`, hace un
   commit en el motor y lo sube a `main` (tres intentos con `rebase`) y a `planificador` si avanza sin conflicto (si
   no, avisa).
3. Si algún paso falló, el flujo acaba en rojo al final, después de guardar lo que sí salió.

Los datos nuevos del motor llegan a producción en el siguiente despliegue de «Rebuild schedule data», que trae `main`.

**Secretos.** `ENGINE_REPO_TOKEN` (traer el motor, archivar y subir al motor), `NAP_API_KEY` y `github.token` con
`contents: write` y `actions: write` (para encadenar).

**Casa.** `infra/serverplusa/README.md`, «Captura y recalibrado en casa», describe cómo casa hace lo mismo para todas
las redes. Cuando la comparación salga bien, este flujo se apaga en Actions › «Ritmo de los buses (k)» › «…» ›
«Disable workflow». **Nunca deben subir al motor los dos a la vez.** Detalle en [CASA.md](CASA.md).

**Lanzarlo a mano.** Una captura de prueba corta, en una release de pruebas (el nombre es un ejemplo; si no existe, el
flujo la crea y no encadena):

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/pace-capture.yml/dispatches -f ref=master -f 'inputs[red]=bus' -f 'inputs[minutes]=6' -f 'inputs[block]=3' -f 'inputs[release]=pace-data-pruebas'
```

Recalibrar ahora todas las redes:

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/pace-capture.yml/dispatches -f ref=master -f 'inputs[recalibrate]=true'
```

**Si falla.**

- Captura en rojo: el paso «Capturar y medir sin parar». Si la cadena se rompe, el cron horario la vuelve a arrancar.
- Recalibrado en rojo: la anotación «Han fallado: …» dice qué pasos. Sus datos se quedan como estaban.
- No subir al motor tras tres intentos: el flujo sale en rojo y el recalibrado de ese día no llega.
- Volver a lanzar una captura es seguro (espera su turno). Volver a lanzar el recalibrado recalcula y sube solo si
  algo cambia.

### 3.10 «Historial de precision de las llegadas» (`eta-historial.yml`)

**Para qué.** Recuperar de los registros de «Ritmo de los buses» las medidas de precisión que se imprimían antes de
que la captura guardara histogramas (`eta-eval.jsonl`), y guardarlas en `eta-eval-historial.jsonl` en la release
`pace-data`. Los registros de GitHub caducan a los 90 días; lo ya recuperado se conserva.

**Cuándo se lanza.** Solo a mano. `concurrency: eta-historial`. Tope: 60 minutos.

**Qué hace.** Trae el motor; descarga los registros de hasta 1000 ejecuciones acabadas de `pace-capture.yml` (sin las
canceladas ni las saltadas) con `gh run list` y `gh run view --log`; los lee con
`engine/bizkaibus/tools/eta-history.py` junto con el historial anterior; sube el resultado con `subir_acumulado` y
añade el informe de `engine/bizkaibus/tools/eta-report.py` al resumen. Si el historial anterior existe pero no se
puede bajar, para sin sustituirlo.

**Secretos.** `ENGINE_REPO_TOKEN` y `github.token` (`contents: write`, `actions: read`). Volver a lanzarlo es seguro.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/eta-historial.yml/dispatches -f ref=master
```

### 3.11 «Rebuild schedule data gasolinera» (`rebuild-schedule-gasolinera.yml`)

**Es de otra app, GasolineraPlus, no de BidePlus**, aunque el fichero esté en este repositorio.

- **Cuándo:** `schedule` `0 3 * * *` (03:00 UTC: 04:00 en invierno y 05:00 en verano) y a mano.
- **Qué hace:** `php gasolinera+/scripts/build-database.php --mode=daily`; si cambian `gasolinera+/data/`, hace el
  commit `chore: snapshot diario de precios y json offline` con `gasolinera.sqlite` y `stations-lite.json` y lo sube;
  despliega con la CLI de Vercel 65.9.0 (`vercel deploy --prod`) en el proyecto de `VERCEL_PROJECT_ID` y limpia con
  `vercel rm gasolineraplus --safe`.
- **Secretos:** `VERCEL_TOKEN`, `VERCEL_ORG_ID` y `VERCEL_PROJECT_ID` (no `VERCEL_PROJECT_ID_BIDEPLUS`).
- **Estado:** en el árbol actual no hay carpeta `gasolinera+/`, así que el primer paso fallaría. Según la API de
  GitHub (consultada el 2026-12-06; no consta en el repo), el flujo está desactivado a mano. No lo actives sin
  devolver antes esa carpeta. No toca nada de BidePlus, salvo compartir el token y el equipo de Vercel.

## 4. El despliegue a producción en detalle

### 4.1 Quién despliega

- Solo «Rebuild schedule data» (`rebuild-schedule.yml`) despliega producción. Se lanza con un push a `master` que toca
  `bideplus/**`, cada noche, desde el cron externo o a mano (sección 3.2).
- Vercel no despliega `master` por su cuenta: `bideplus/vercel.json` lleva
  `"git": {"deploymentEnabled": {"master": false}}`.
- En las demás ramas, la integración de Git de Vercel solo construye una vista previa si el último commit lleva
  `[preview]` (`ignoreCommand` de `vercel.json`: sale con 1, que en Vercel significa «construir», si el mensaje lo
  lleva). Esa vista previa la construye Vercel sin pasar por `vercel-launcher.py` (sección 11).
- `workflow_dispatch` despliega la rama que se elija: lánzalo siempre en `master`.

### 4.2 Completo o rápido: qué redes se reconstruyen

Lo deciden los pasos «Decidir el tipo de despliegue» y «Redes que se reconstruyen»:

| Situación | Redes que se reconstruyen |
|---|---|
| `schedule`, `repository_dispatch` o `workflow_dispatch` | todas |
| push cuyo mensaje lleva `[datos]` | todas |
| push que toca el constructor: `bideplus/scripts/build*`, `bideplus/scripts/networks.php`, `bideplus/api/Core/Networks.php` o `.github/workflows/rebuild-schedule.yml` | todas |
| push con 300 ficheros cambiados o más, o si no se puede comparar con el commit anterior | todas |
| push que cambia fichas `bideplus/api/Networks/<red>.php` | solo las redes cuya huella de construcción cambia (`php bideplus/scripts/networks.php --build-hash=<ficha>`, antes y después) |
| push que cambia paradas sembradas `bideplus/scripts/stop-aliases/<red>.json` | esas redes ([DATOS.md](DATOS.md), sección 3.6) |
| cualquier otro push | ninguna: van las bases de la release `bases` |
| en cualquier caso, si las bases de la release son de una completa de hace más de 36 horas o no se pudieron bajar | todas |

El resumen lo dice: «Redes reconstruidas en este despliegue: …». Solo cuenta como completa (y se apunta como
`rebuilt` en `bases.json`) si se han rehecho todas sin fallos. Si no, el programado de respaldo y el siguiente push lo
reintentan.

### 4.3 Las puertas antes de desplegar

- Una red obligatoria que no se construye para el flujo. Una opcional va con la base de ayer. No se construye
  tampoco la que sale sin ningún viaje en los próximos 14 días: así un GTFS vacío de una opcional no para todo en
  `data-integrity.php`.
- Todas las bases tienen que existir y no estar vacías.
- `php tests/unit-test.php`, `php tests/data-integrity.php` y `python3 tests/api-contract.py` con las bases nuevas y
  un servidor local. Si fallan, no se despliega y producción sigue con el último despliegue bueno.
- El planificador pasa por `tests/planner-check.php` frente a las consultas del último planificador desplegado
  (`resultados.json` de la release `planificador`). Lo que parece un recorte (menos viajes en una red, una consulta más
  lenta) solo cuenta si con los datos de ayer había más o se tardaba menos **esos mismos días**: un festivo, un operador
  que agrupa sus viajes de otra forma o una red cuyo horario ya acababa no lo paran. Si no pasa, va el de ayer. Sin el
  de hoy ni el de ayer, para (salvo el primer despliegue, cuando aún no existe la release).

Ninguna de estas puertas depende del flujo «Tests»: un merge en `master` despliega aunque «Tests» de ese push esté en
rojo.

### 4.4 Cómo se crea el despliegue de Vercel

Paso «Deploy freshly rebuilt database to production», con `VERCEL_ORG_ID`, `VERCEL_PROJECT_ID` (el secreto
`VERCEL_PROJECT_ID_BIDEPLUS`) y `VERCEL_TOKEN`:

1. `npm install --global vercel@65.9.0`: versión fija, para que una CLI nueva no cambie el despliegue sin probarla.
2. `vercel pull --yes --environment=production`: la configuración y las variables del proyecto, en `.vercel/`.
3. `rm -rf bideplus/engine/.git`: Vercel no admite subir el `.git` del motor.
4. `vercel build --prod --yes`: deja la salida en `.vercel/output` o `bideplus/.vercel/output`. `vercel.json` declara
   las funciones `api/index.php` y `api/shell.php` con el runtime `vercel-php@0.9.0` y la región `cdg1`.
5. `python3 bideplus/scripts/vercel-launcher.py <salida>`. Desde agosto de 2026 Vercel arranca las funciones con un
   cargador nuevo y lo que emite `vercel-php` falla (`vercel-community/php#650`). El script deja el handler en
   `launcher.js` con un adaptador, define `LAMBDA_TASK_ROOT`, quita los ficheros de control de versiones, deja solo
   las extensiones de PHP y las librerías que usa la app, arranca PHP con 4 procesos, espera a que PHP escuche, no
   sube como estáticos `data/`, `scripts/`, `tests/` ni `engine/`, y deja fuera de la función el planificador (va
   como estático), `engine/planner` y `engine/docs`. Si la función pasa de 250 MB solo avisa: necesita
   `VERCEL_SUPPORT_LARGE_FUNCTIONS` en Vercel. Si no encuentra funciones, falla.
6. `rm -f .vercelignore bideplus/.vercelignore`.
7. `vercel deploy --prebuilt --prod --yes`: sube la salida ya construida a producción.

Las rutas, las cabeceras de seguridad y las cachés salen de `bideplus/vercel.json` ([PIEZAS.md](PIEZAS.md)). Los
scripts de la API de Vercel tienen cada uno su sitio: `.github/scripts/vercel-api.sh` solo lo usa «Desplegar la
prueba»; `.github/scripts/vercel-list.py` y `.github/scripts/vercel-cleanup.py`, la limpieza del final (sección 4.8).

### 4.5 Las comprobaciones después de desplegar

- «Comprobar producción»: `<url de site.php>/api/lines` tiene que dar 200 con la cabecera `x-vercel-id` en, como
  mucho, 6 intentos de 10 s. Un 200 sin ella falla en el acto («Responde sin x-vercel-id»): ese destino ya no es
  Vercel. Si no, el flujo falla aquí: no llega a la limpieza (el despliegue anterior sigue en Vercel para «Rollback
  production») ni al paquete de casa.
- «Comprobar el planificador en producción»: `/planificador/pantallas/engine.js`,
  `/planificador/build/data/manifest.json` y `/planificador/dist/bideplan.wasm` con 200. Si no, solo avisa.
- «Comprobar que no se publica nada privado»: `.github/scripts/comprobar-privado.sh` prueba una lista de rutas
  privadas (código, bases, motor, `vercel.json`…). Lo que se sirva sale como `::error::` y en la incidencia de avisos,
  pero el paso no se pone en rojo.

Las tres piden la `url` de `bideplus/api/Config/site.php` (`https://www.bideplus.eus`) con su nombre, para que Vercel
sirva el dominio de producción, pero conectan con Vercel: `curl --connect-to www.bideplus.eus:443:$VERCEL_DESTINO:443`
(`CONECTAR_VERCEL`, que deja «Comprobar producción» para las otras dos). Así miran el despliegue recién hecho aunque
`www` apunte a casa, que aún tiene la versión anterior. `VERCEL_DESTINO` (`f1b49ffefd2929f8.vercel-dns-017.com`, en
el `env` del trabajo y en `rollback-production.yml`) es el destino de Vercel para `www` de
[EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md) y `bin/cambio.sh`: si Vercel lo cambia, hay que cambiarlo en los
tres sitios.

Casi al final, aunque algo haya fallado, «Certificado de Vercel para www» lee con `openssl s_client` (el mismo
destino y `-servername www.bideplus.eus`) el certificado que sirve Vercel para `www` y pone en el resumen cuándo
caduca. Con `www` en casa, Vercel lo renueva con un reto HTTP que le llega por casa; si deja de renovarse (le quedan
menos de 25 días, y Vercel lo renueva 30 días antes) o no se puede leer, sale en rojo y deja un aviso en la
incidencia: [CASA.md](CASA.md), sección del certificado de Vercel.

### 4.6 El paquete de casa

Paso «Paquete para el servidor de casa», justo después de las comprobaciones:

- Sin el secreto `R2_CASA_ENDPOINT`, no sube nada y sigue («Sin los secretos R2_CASA_*»).
- Si falla, solo avisa: Vercel ya está desplegado y casa sigue con la versión que tiene.

Qué hace `.github/scripts/paquete-casa.sh`, desde la raíz del repositorio:

1. La versión es `AAAAMMDD-HHMMSS-<7 primeros caracteres del commit>`, con la fecha y la hora en UTC.
2. Lo que no entra: lo de `bideplus/.vercelignore` (leído de git, porque el despliegue lo acaba de borrar), más
   `.vercel` (con `vercel pull` lleva las claves), `.vercelignore`, `vercel.json`, `README.md`, `engine/planner`,
   `engine/docs`, y `.git`, `.env`, `.env.*` y `*.local` en cualquier carpeta.
3. `php bideplus/scripts/build-nginx-conf.php --output-dir=<casa> --commit=<commit>`: la configuración de nginx sale
   de las rutas y cabeceras de `vercel.json` y pasa a PHP el commit en `VERCEL_GIT_COMMIT_SHA`.
   `tests/static-checks.py` comprueba en cada PR que `vercel.json` se puede traducir.
4. `casa/version.json` con `version`, `commit` y `built`.
5. Un `tar` con la app en `app/` y la carpeta `casa/`. Antes de seguir, comprueba que no lleva `.vercel`, `.git`,
   `.env*` ni `*.local`, y que sí lleva `app/api/index.php`.
6. Lo comprime con `zstd` a `<versión>.tar.zst`, calcula su SHA-256 y escribe `latest.json` con `version`, `commit`,
   `file` (`releases/<versión>.tar.zst`), `sha256` y `bytes`.
7. Lo sube a R2 con la CLI `aws`: primero el paquete a `releases/` y después `latest.json`, para que el servidor
   nunca vea una versión a medio subir. En `releases/` deja los 4 últimos paquetes.
8. Escribe en el resumen «Paquete de casa subido: <versión> (N MB)».

El paquete lleva el motor (privado) y Villavesas (reservada): en claro solo va al bucket **privado**; a la release
pública `casa` solo va cifrado (abajo). El nombre del bucket sale del secreto `R2_CASA_BUCKET`; en los ejemplos del
repo es `bideplus-casa`.

Para probarlo en local sin subir nada, desde la raíz del repositorio y con una carpeta de salida:

```bash
bash .github/scripts/paquete-casa.sh /tmp/paquete-casa
```

La copia cifrada (la segunda vía de casa): paso «Copia cifrada del paquete de casa en GitHub», justo después, solo si
el paquete ha llegado a R2 (`paquete-casa.sh` deja su carpeta en la salida `carpeta` del paso; el paso nuevo la borra
al acabar). Los días de partido, los bloqueos de LaLiga tiran las IPs de Cloudflare y casa no llega a R2; por GitHub sí.

- Sin la variable del repositorio `CASA_AGE_RECIPIENT` (la clave pública de age del servidor), un `::notice::` y nada
  más. Si falla, aviso en la incidencia («si casa no llega a R2, no tiene segunda vía»). Nunca para el flujo
  (`continue-on-error`).
- Instala `age` en el runner si falta.

Qué hace `.github/scripts/paquete-casa-github.sh <carpeta>`:

1. Comprueba que `CASA_AGE_RECIPIENT` es una clave pública de age (`age1…`). Si es la privada (`AGE-SECRET-KEY-…`), para
   sin subir nada y sin escribirla, y dice qué hacer.
2. Comprueba que el paquete es el de `latest.json` (su `sha256`) y lo cifra con `age -r` a `<versión>.tar.zst.age`.
3. GitHub no admite ficheros de release de 2 GiB o más: si los pasa, no sube nada; desde 1,5 GiB, aviso.
4. Escribe `casa.json`: `version`, `commit`, `file` (`<versión>.tar.zst.age`), `sha256_age` y `bytes_age` (del cifrado)
   y `sha256` y `bytes` (del paquete, los de R2).
5. Crea la release `casa` si falta (prerelease, con `--latest=false`: nunca sale como la última versión).
6. Sube el cifrado (3 intentos), comprueba que en GitHub ocupa lo que tiene que ocupar y solo entonces cambia
   `casa.json`, con `subir_acumulado` de `pace-data.sh` (sube `casa.json.nuevo`, borra el viejo y lo renombra: la
   release nunca se queda sin ficha; si GitHub borra el viejo pero contesta con un error, sigue igual). Casa nunca ve la
   ficha de un paquete a medio subir.
7. Borra los cifrados viejos: quedan los 2 más nuevos. Escribe en el resumen «Copia cifrada del paquete de casa en la
   release «casa»: <versión> (N MB)».

Para probarlo en local sin subir nada (con age y una clave pública cualquiera), sobre la carpeta de una prueba de
`paquete-casa.sh`:

```bash
SIN_SUBIR=1 CASA_AGE_RECIPIENT=age1… bash .github/scripts/paquete-casa-github.sh /tmp/paquete-casa/<versión>
```

Lo que pasa después en casa (`deploy.sh` cada 5 minutos, la huella, la segunda vía, `nginx -t`, el cambio de versión,
`smoke.sh` con el commit, la vuelta sola a la anterior y el vaciado de la caché de Cloudflare) está en
[CASA.md](CASA.md).

### 4.7 La misma versión en Vercel y en casa

- Salen de la misma ejecución, del mismo commit y del mismo árbol: el paquete se hace después del despliegue de
  Vercel con los mismos ficheros (bases, planificador, `map-data/`, `offline-data/` y `sw.js` con su huella).
- Las rutas son las mismas: la configuración de nginx se genera de `vercel.json` en cada versión.
- En casa, `smoke.sh` comprueba que la página lleva « · <commit corto>», es decir, que se sirve ese commit.

Dónde ver la versión:

| Dónde | Qué se ve |
|---|---|
| Ajustes de la app (`bideVersion()` en `bideplus/api/Views/bide-components.php`) | `<número de la última novedad> · <su fecha> · <commit corto>`. El commit solo sale si el servidor tiene `VERCEL_GIT_COMMIT_SHA`: en casa lo pasa nginx; en Vercel, según el comentario del código, es «el commit publicado» |
| `https://www.bideplus.eus/api/app/version` | `version`: el número de la última novedad (`Changelog::version()`), no el commit |
| casa: `sudo /srv/infra/bideplus/bin/deploy.sh estado` | la versión servida y de dónde vino (R2 o GitHub), la retenida y las que hay en disco, con nombres `AAAAMMDD-HHMMSS-<commit>` |
| R2: `latest.json`; en cada versión, `casa/version.json` | `version` y `commit` |
| GitHub: `casa.json` de la release `casa` | `version` y `commit` de la copia cifrada |
| GitHub: resumen de la ejecución de «Rebuild schedule data» | «Paquete de casa subido: <versión>» y «Copia cifrada del paquete de casa en la release «casa»: <versión>» |
| Vercel | la lista de despliegues del proyecto en su panel (el repo no da otra forma de verla) |

Cuándo dejan de coincidir:

- El paquete no se sube: casa se queda en la versión anterior (aviso en la incidencia).
- Casa no pasa las pruebas de humo: vuelve sola a la anterior y retiene la nueva.
- «Rollback production»: Vercel vuelve atrás y casa no.
- `deploy.sh atras`: casa vuelve atrás y Vercel no.

La huella de `sw.js` (`SHELL_HASH`, de `bideplus/scripts/stamp-sw.php`) decide si los móviles vuelven a bajar los
ficheros de la app. Solo existe en la copia desplegada; en git, `sw.js` la lleva vacía.

### 4.8 Lo que se guarda después de desplegar

En este orden, todo en `rebuild-schedule.yml`:

1. **Release `bases`**: las bases comprimidas, cada una con su huella en el nombre y subida solo si no está;
   `bases.json` va el último (con `subir_acumulado` de `.github/scripts/pace-data.sh`, que nunca deja la release sin
   una copia completa). Después borra las bases que no cita ni el `bases.json` nuevo ni el de ayer.
2. **Release `planificador`**: `planificador.tar.gz` y `resultados.json`, solo si el planificador nuevo pasó la
   puerta. Mañana se compara con lo que de verdad está desplegado.
3. **Commit del bot**: `geocache.json`, `sitemap-lastmod.json`, `sitemap-index.xml` y `sitemaps/`, desde un árbol
   aparte, encima del `master` de ese momento, con el mensaje `chore: update geocache, sitemap lastmod and sitemaps`.
   Tres intentos; si no sube, solo avisa (`continue-on-error`). Lo prueba `tests/rebuild-commit.py`.
4. **IndexNow** (`bideplus/scripts/indexnow.php`): avisa a Bing de las páginas principales. Si falla, solo avisa.
5. **Vigilar el directo** (`.github/scripts/live-health.py`): aquí solo avisa.
6. **Limpieza de Vercel**: `.github/scripts/vercel-list.py` lista hasta 1000 despliegues y
   `.github/scripts/vercel-cleanup.py` elige los que se borran. Se conservan el de producción actual, los que tienen
   un alias (el dominio de `site.php` y `bideplusmiamor.vercel.app`), el último despliegue de producción listo y los 2
   anteriores (`KEEP_PREVIOUS: 2`), y las 3 vistas previas más recientes (`KEEP_PREVIEWS: 3`). Solo se borran los que
   están en un estado final (`READY`, `ERROR`, `CANCELED`). Si no se sabe cuál sirve algún dominio, no se borra nada.
   Lo prueba `tests/vercel-deploy.py`.
7. **Horario publicado de cada red** (`bideplus/scripts/published-schedule.php`): la tabla del resumen. Sale en rojo
   si una red obligatoria se queda sin horario en pocos días, si una base conservada está a punto de caducar o si un
   respaldo es demasiado viejo. Una red local ya caducada solo sale como aviso, en la tabla y en la incidencia.
8. **Certificado de Vercel para `www`** (aunque algo haya fallado): los días que le quedan, en el resumen; en rojo y
   en la incidencia si son menos de 25 (sección 4.5).
9. **Avisar al dueño** (siempre, aunque algo haya fallado): todos los avisos van al resumen de la ejecución, y a la
   incidencia abierta «Avisos de la reconstrucción diaria» (o la crea) solo un comentario corto si hay algo nuevo, si una
   red se recupera o si hace siete días del último (`.github/scripts/avisos-reconstruccion.py`, que apunta lo ya contado
   en un comentario HTML al final del texto). Si la ejecución se queda a medias, no da nada por arreglado. GitHub no
   avisa de los `::warning::`; la incidencia sí. Entre los avisos van las líneas `CAMBIO: ` de cada construcción: los
   cambios grandes de una red frente a su base de ayer («Irunbus+: 52 paradas han cambiado de número; se han creado 52
   redirecciones»; [DATOS.md](DATOS.md), sección 3.3).

### 4.9 Qué cambios no despliegan nada

Sale de los filtros `paths` de `tests.yml` y `rebuild-schedule.yml`:

| Cambio solo en… | «Tests» | Despliegue | Cuándo surte efecto |
|---|---|---|---|
| `bideplus/**` (cualquier fichero, también un README) | sí, en el PR y en el push a `master` | sí, rápido | al mezclar |
| `.github/workflows/tests.yml` | sí | no | — |
| `.github/workflows/rebuild-schedule.yml` | no | sí, completo | al mezclar |
| `.github/scripts/**` | no | no | en la siguiente ejecución de cada flujo que lo use (por ejemplo, la noche) |
| otros `.github/workflows/*.yml` | no | no | en su siguiente ejecución |
| `infra/**` | no | no | en casa, cuando se hace `git pull` en el servidor ([CASA.md](CASA.md)) |
| `docs/**`, los `*.md` de la raíz, `bocetos/`, `screenshots/` | no | no | nunca: no se despliegan |

Las pruebas de varios scripts de `.github/scripts/` viven en `bideplus/tests/` (`aviso-script.py`, `live-health.py`,
`vercel-deploy.py`, `podar-acumulado.py`, `planner-packs.py`, `rebuild-commit.py`, `avisos-reconstruccion.py`,
`pace-data.py`). Un PR que solo toca `.github/scripts/` no las lanza: pásalas en local (sección 9) o lanza «Tests» a mano en la rama.

## 5. Volver atrás

### 5.1 «Rollback production» paso a paso

`rollback-production.yml` solo cambia **Vercel**. Se lanza a mano desde cualquier rama (sección 3.4).

1. Checkout parcial de `bideplus/api/Config`, solo para leer la dirección de la app.
2. Instala la CLI de Vercel 65.9.0.
3. Pide a la API de Vercel los 5 despliegues de producción listos más recientes
   (`/v6/deployments?projectId=…&target=production&state=READY&limit=5`) y toma el segundo. Si no hay segundo, falla
   con «No hay un despliegue anterior al que volver».
4. `vercel rollback https://<ese despliegue> --timeout 5m`.
5. Comprueba en Vercel (`--connect-to` a `VERCEL_DESTINO`, como en la sección 4.5) que `<url de site.php>/api/lines`
   da 200 en, como mucho, 12 intentos de 10 s, aunque `www` apunte a casa. Si no, falla con «Vercel sigue sin
   responder tras el rollback».

Límites:

- **Solo vuelve un paso.** `vercel rollback` no crea un despliegue nuevo, así que lanzarlo otra vez vuelve a elegir
  el mismo «segundo». Para ir más atrás hay que hacerlo en el panel de Vercel; el repo no lo cubre.
- La limpieza deja el último despliegue de producción y los 2 anteriores, más los que tienen alias. Si el despliegue
  malo falló en «Comprobar producción», la limpieza no corrió y hay más donde elegir.
- El repo no dice si el siguiente despliegue de producción (la noche) vuelve a coger el dominio en Vercel después de
  un rollback. Compruébalo en el panel de Vercel tras la noche siguiente.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/rollback-production.yml/dispatches -f ref=master
```

### 5.2 En casa: `deploy.sh atras`, `reanudar` y `poner`

Las órdenes salen de la cabecera de `infra/serverplusa/bideplus/bin/deploy.sh`. Se lanzan en el servidor; el detalle
está en [CASA.md](CASA.md).

Ver qué versión se sirve, cuál está retenida y cuáles hay en disco:

```bash
sudo /srv/infra/bideplus/bin/deploy.sh estado
```

Volver a la versión anterior que hay en disco y retener la actual (el temporizador de 5 minutos no la vuelve a poner):

```bash
sudo /srv/infra/bideplus/bin/deploy.sh atras
```

Quitar la retención (la próxima pasada pone la última de R2):

```bash
sudo /srv/infra/bideplus/bin/deploy.sh reanudar
```

Poner una versión ya descargada (y quitar la retención):

```bash
sudo /srv/infra/bideplus/bin/deploy.sh poner <versión>
```

Si una versión nueva no pasa las pruebas de humo, `deploy.sh` vuelve solo a la anterior y retiene la nueva.

### 5.3 Qué usar según quién sirve `www`

«Rollback production» y `deploy.sh atras` son independientes: uno no toca al otro.

| `www` apunta a | Para lo que ven los usuarios | Además, por si `www` cambia de sitio |
|---|---|---|
| casa (lo normal) | `deploy.sh atras` en el servidor | «Rollback production», para que la reserva no tenga la versión mala si el vigía pasa `www` a Vercel |
| Vercel (el vigía la pasó por el fútbol o por una caída, o una emergencia) | «Rollback production» | `deploy.sh atras`, para cuando `www` vuelva a casa |

Cómo saber a dónde apunta `www` y cómo cambiarlo: [CASA.md](CASA.md) y
[EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md).

### 5.4 La vuelta atrás solo dura hasta el siguiente despliegue

- En casa, la retención solo bloquea **esa** versión por su nombre. Cada despliegue crea un nombre nuevo (lleva la
  fecha y la hora), así que el siguiente paquete se pone solo, aunque sea del mismo commit malo.
- En Vercel, la noche siguiente vuelve a desplegar el `master` que haya.
- Por tanto, el arreglo de verdad es arreglar `master`: revertir el commit malo en un PR y mezclarlo (se despliega
  en rápido), o subir el arreglo.

```bash
git revert <commit malo>
```

- Si hace falta que la noche no despliegue mientras se arregla, el flujo se puede desactivar en Actions › «Rebuild
  schedule data» › «…» › «Disable workflow» (la misma opción que `infra/serverplusa/README.md` usa para «Ritmo de los
  buses»). Mientras esté desactivado no hay horarios nuevos: actívalo en cuanto se pueda.

### 5.5 Comprobar después de volver atrás

- «Check production» (sección 3.5) sobre `www` y, si hace falta, sobre `https://casa.bideplus.eus`.
- En casa, `deploy.sh estado` y las pruebas de humo (`smoke.sh`), en [CASA.md](CASA.md).

## 6. Avisos a los usuarios

### 6.1 Dos avisos distintos

| | Aviso de versión nueva | Aviso general |
|---|---|---|
| Qué es | la notificación «Bide+ se ha actualizado» con los títulos de las novedades | un cartel arriba de la app (huelgas, obras, cortes) y, si se marca, la notificación «Aviso de Bide+» |
| Cómo se lanza | una novedad nueva en `bideplus/api/Services/Changelog.php` que llega a producción | el flujo «Aviso a los usuarios» (`aviso.yml`) |
| Quién la manda | el cron externo de cada minuto: `/api/live/record` llama a `UpdateAlerts::process()` | el cartel lo pinta la app con `/api/notice`; la notificación, el mismo cron con `NoticeAlerts::process()` |
| A quién | los móviles apuntados a las novedades (`bide:update:subs`, hasta 20 000) | los móviles apuntados a las novedades o a las incidencias |
| Cuántas veces | una por número de versión | una por aviso publicado; cada publicación es un aviso nuevo |
| Idiomas | castellano, euskera, inglés y francés | castellano obligatorio; euskera, inglés y francés, opcionales; lo que falte sale en castellano |

### 6.2 Escribir una novedad

Una novedad son dos sitios, en el mismo commit:

1. `bideplus/api/Services/Changelog.php`, constante `ENTRIES`: una línea nueva **arriba del todo**, con la forma
   `['AAAA-MM-DD', 'DD/MM/AAAA', <número>, '<título>', '<texto>']`. El número de la primera línea es la versión de la
   app (`Changelog::version()`).
2. `bideplus/js/i18n.js`: en cada uno de los cuatro bloques (`es`, `eu`, `en`, `fr`), las claves
   `'bide.changelog.<número>.title'` y `'bide.changelog.<número>.text'`, delante de las de la novedad anterior. El
   bloque `es` repite el texto en castellano.

El número tiene que ser **mayor que todos los anteriores**: el servidor toma como versión la primera línea y el móvil
toma la clave `bide.changelog.N.title` más alta de `i18n.js` (`shippedVersion()` en `bideplus/js/app-update.js`). En
el historial hay huecos (no hay 49 ni 62) y las novedades más viejas no están en orden; da igual mientras la nueva sea
la primera y la más alta.

Ejemplo en el repo: la rama `novedad-67`, commit «Novedad 67: Redes locales», que añade esas nueve líneas (una en
`Changelog.php` y ocho en `i18n.js`).

Qué lo comprueba: `tests/code-quality.php` (las claves en los cuatro idiomas, ninguna sin usar),
`tests/push-test.php` (la versión es la primera novedad y hay traducciones) y `tests/ui-bide.mjs` (la versión de
Ajustes empieza por el número de la última novedad). Lo que ve la persona: la última novedad en Info › Novedades (el
resto plegado), un «1» rojo en la rueda de Ajustes y el botón «Vaciar caché y actualizar». El servidor da como mucho
10 novedades (`MAX_NOTES`).

### 6.3 Cuándo sale «Bide+ se ha actualizado»

1. El cron externo llama cada minuto a `https://www.bideplus.eus/api/live/record` con su clave (`BIDE_CRON_SECRET`;
   ver [VIGILANCIA.md](VIGILANCIA.md), sección 5). `LiveRecordController` lanza `UpdateAlerts::process()`.
2. Si `Changelog::version()` es mayor que `bide:update:done` del almacén, manda a cada suscrito, en su idioma: título
   «Bide+ se ha actualizado» («Bide+ eguneratu da», «Bide+ has been updated», «Bide+ a été mis à jour») y texto
   «Novedades: <hasta 3 títulos>. Toca para actualizar la app.». Al tocarla se abre Ajustes. Al acabar apunta la
   versión como avisada.
3. Así que sale **el primer minuto en que el servidor que recibe el cron sirve la versión con la novedad**. Con `www`
   en casa, unos minutos después del despliegue de Vercel (el temporizador de casa mira R2 cada 5 minutos).
   `infra/serverplusa/DOMINGO.md` lo dice así: «lo manda el cron de casa en cuanto tiene la versión nueva».
4. La versión llega a producción al mezclar en `master` (despliegue rápido) o, como tarde, la noche siguiente.

Sin almacén o sin las claves de notificaciones (VAPID) no sale nada ([CUENTAS.md](CUENTAS.md)).

### 6.4 Cómo no mandar «Bide+ se ha actualizado» por error

- La notificación depende solo del número. No subas a `master` una novedad con un número nuevo hasta el momento en que
  quieras que salga.
- Todo lo que está en `master` se despliega como tarde esa noche: una novedad mezclada «para más adelante» sale esa
  misma noche.
- Prepárala en una rama aparte y mézclala el día que toque. Es lo que se hizo con `novedad-67`: «Novedad 67 (Redes
  locales) aparte: se publica el jueves 10 por la mañana, y con ella sale el aviso a los móviles».
- Corregir el texto de una novedad ya publicada, con el mismo número, no manda nada nuevo.
- Verla en la copia de prueba es seguro: `modo-prueba.py` deja el almacén solo de lectura, sin claves de
  notificaciones ni del cron, y «Desplegar la prueba» comprueba que `/api/push/key` no da clave.
- Una vez mandada no se puede deshacer. Quitar la novedad después no la vuelve a mandar al ponerla otra vez: esa
  versión ya consta como avisada.

### 6.5 El aviso general: «Aviso a los usuarios» (`aviso.yml`)

Se lanza a mano: Actions › «Aviso a los usuarios» › Run workflow (también desde la app de GitHub del móvil).

| Entrada | Qué es |
|---|---|
| `accion` | `publicar` (por defecto) o `quitar` |
| `texto_es` | texto en castellano: obligatorio al publicar, como mucho 400 caracteres |
| `texto_eu`, `texto_en`, `texto_fr` | euskera, inglés y francés, opcionales (si faltan, sale el castellano) |
| `enlace` | «Más información», opcional; tiene que empezar por `https://` (o `http://`) y no llevar espacios |
| `horas` | horas que se muestra desde ahora, de 1 a 720 (36 por defecto) |
| `hasta` | o hasta cuándo, en hora de Madrid, `AAAA-MM-DD HH:MM`; si se rellena, manda sobre `horas`; tiene que ser futura y a menos de 720 horas |
| `notificar` | mandar también una notificación a los móviles (`false` por defecto) |

Qué hace:

1. «Preparar el aviso»: `.github/scripts/aviso.py` lee las entradas de variables de entorno (nunca pegadas en la
   orden), las valida y escribe `notice.json` con `id` (la hora UTC, `AAAAMMDDTHHMMSSZ`), `text`, `expiresAt`,
   `notify` y, si hay, `url`. Con `quitar` escribe `{}`. Si algo está mal escrito, para con un error que dice qué,
   antes de tocar la release. El resumen dice hasta cuándo se muestra.
2. «Publicar en la release»: lo sube a la release **pública** `avisos` con `subir_acumulado` (la crea si no existe).
3. La app lo lee a través de `/api/notice`, que pide `notice_url` de `bideplus/api/Config/site.php` con un minuto de
   caché. El cartel desaparece solo a la hora de `expiresAt`. Al quitarlo, la app deja de enseñarlo «en un par de
   minutos».
4. Con `notificar`, el cron de cada minuto manda la notificación una sola vez por aviso: título «Aviso de Bide+» en el
   idioma del móvil y el texto en ese idioma o en castellano, recortado a 160 caracteres.

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/aviso.yml/dispatches -f ref=master -f 'inputs[accion]=publicar' -f 'inputs[texto_es]=<texto del aviso>' -f 'inputs[horas]=36' -f 'inputs[notificar]=false'
```

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/actions/workflows/aviso.yml/dispatches -f ref=master -f 'inputs[accion]=quitar'
```

**Si falla.** El error de «Preparar el aviso» dice qué falta o sobra (el castellano, más de 400 caracteres, las horas,
el enlace, `hasta` pasado o demasiado lejano). Si falla «Publicar en la release», el aviso anterior sigue publicado:
vuelve a lanzarlo. Las reglas del script las prueba `tests/aviso-script.py`.

### 6.6 Cómo no mandar el aviso general por error

- `notificar` está desmarcado por defecto: míralo antes de pulsar «Run workflow».
- Cada publicación es un aviso nuevo con su propio `id`. Volver a publicar con `notificar` marcado, o volver a lanzar
  la ejecución en GitHub (que crea otro `id`), **manda otra notificación**.
- Para corregir una errata de un aviso ya notificado, vuelve a publicarlo con `notificar` desmarcado: cambia el cartel
  y no sale otra notificación.
- `quitar` esconde el cartel, pero no deshace la notificación ya mandada.
- Solo hay un aviso a la vez: publicar uno sustituye al anterior.

## 7. El cron externo y `repository_dispatch`

GitHub retrasa y salta los programados (sección 8). Por eso dos flujos se pueden lanzar a la hora exacta desde el
mismo cron externo que llama cada minuto a `/api/live/record` (`CONTRIBUTING.md`, «Flujos programados»):

| `event_type` | Lanza | Qué pasa |
|---|---|---|
| `rebuild-schedule` | «Rebuild schedule data» | despliegue completo, como el de la noche; no hace nada si hoy ya hay una completa del mismo commit (trabajo `decidir`) |
| `live-health` | «Vigilar el directo» | la vigilancia del directo |

La llamada, tal como la da `CONTRIBUTING.md`: un `POST` a
`https://api.github.com/repos/<dueño>/<repositorio>/dispatches` con las cabeceras `Authorization: Bearer <token>` y
`Accept: application/vnd.github+json` y el cuerpo `{"event_type":"rebuild-schedule"}` (o `"live-health"`).

- El token es uno de grano fino de GitHub con permiso **Contents: write** solo sobre este repositorio. Se guarda en el
  cron externo, no en el código. Su caducidad no consta en el repo ([CUENTAS.md](CUENTAS.md)).
- El servicio es cron-job.org según [VIGILANCIA.md](VIGILANCIA.md). Las horas a las que lanza cada evento se
  configuran allí y no constan en el repo.
- Si el token caduca, esas llamadas fallan en el cron externo; quedan los programados de GitHub como respaldo.

Lanzarlos a mano desde tu equipo, con `gh` ya autenticado:

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/dispatches -f event_type=rebuild-schedule
```

```bash
gh api -X POST repos/garridoparrayeray/bizkaibus-renewed/dispatches -f event_type=live-health
```

## 8. Retrasos y saltos de los programados de GitHub

GitHub retrasa los `schedule` de Actions en las horas de más carga (el de la noche llegó a salir 7 horas tarde) y a
veces los salta (`CONTRIBUTING.md`). Todos los cron están en UTC.

| Flujo | Cron (UTC) | Madrid en invierno | Madrid en verano | Qué lo compensa |
|---|---|---|---|---|
| Rebuild schedule data | `17 1 * * *` | 02:17 | 03:17 | el respaldo de 04:47; `repository_dispatch` desde el cron externo; un push con bases de hace más de 36 horas hace un despliegue completo |
| Rebuild schedule data (respaldo) | `47 4 * * *` | 05:47 | 06:47 | solo trabaja si hoy (UTC) aún no hay una completa de este commit |
| Vigilar el directo | `23 6-21 * * *` | de 07:23 a 22:23 | de 08:23 a 23:23 | `repository_dispatch`; la misma vigilancia al final de cada despliegue |
| Ritmo de los buses: captura | `17 * * * *` | cada hora a las :17 | cada hora a las :17 | cada captura lanza la siguiente al acabar; el cron horario queda de respaldo |
| Ritmo de los buses: redes con el feed vacío | `*/10 * * * *` | cada 10 minutos | cada 10 minutos | — |
| Ritmo de los buses: recalibrado | `0 4 * * *` | 05:00 | 06:00 | — |
| Rebuild schedule data gasolinera (otra app) | `0 3 * * *` | 04:00 | 05:00 | — |

Otras defensas que están en el código:

- El trabajo `decidir` evita dos despliegues completos del mismo commit el mismo día.
- Solo una completa sin fallos apunta `rebuilt`, así que el respaldo y el siguiente push la reintentan.
- `published-schedule.php` pone en rojo la ejecución si el horario de una red obligatoria está a punto de caducar.
- «Vigilar el directo» da error si el cron externo lleva más de 10 minutos callado después del latido que toca.

Saber si la noche ha corrido: Actions › «Rebuild schedule data», ejecuciones con evento `schedule` o
`repository_dispatch` y su resumen. O la fecha de la última completa y su commit en la release `bases`:

```bash
gh release download bases --repo garridoparrayeray/bizkaibus-renewed -p bases.json -O - | jq '{rebuilt: (.rebuilt | todate), commit}'
```

## 9. Pasar las comprobaciones en local antes de subir

Hace falta PHP 8.2 o superior (la integración continua usa 8.3) con `sqlite3`, `pdo_sqlite`, `curl`, `mbstring` y
`zip`, Node 22 y Python 3.12. Para las pruebas de navegador, Chrome o Edge (`CHROME_PATH`; por defecto, Edge de
Windows). Para las pruebas del motor, el repositorio privado clonado en `bideplus/engine`. Todo se lanza desde
`bideplus`:

```bash
cd bideplus
```

Las bases de producción (no están en git):

```bash
php scripts/fetch-databases.php
```

El mapa de la red y los horarios sin conexión (`run-all.py` los genera si faltan):

```bash
php scripts/build-network-map.php
```

```bash
php scripts/build-offline-data.php
```

Mientras trabajas, la batería de limpieza («Calidad del código»), en medio segundo:

```bash
php tests/code-quality.php
```

Todo lo que no necesita navegador, en unos 15 segundos:

```bash
python tests/run-all.py --rapido
```

Todo, con navegador, en unos 10 minutos (lo que pide la plantilla del PR). Arranca el servidor local si no está:

```bash
python tests/run-all.py
```

Solo la interfaz de una red, en menos de un minuto:

```bash
APPS=<red> ONLY_APPS=1 python tests/run-all.py
```

Las pruebas del planificador del motor, que «Tests» lanza y `run-all.py` no. Desde `bideplus/engine/planner`:

```bash
cd engine/planner
```

```bash
python tests/quality.py
```

```bash
python tests/scenarios.py
```

```bash
node tests/places.mjs
```

```bash
python tests/live-capture.py --app ../..
```

```bash
mkdir -p build
```

```bash
gcc -std=c11 -O1 -g -Wall -Wextra -Werror -Isrc -fsanitize=address,undefined -fno-sanitize-recover=all -o build/driver-san tests/native/Driver.c $(ls src/*.c | grep -v Wasm.c)
```

```bash
python tests/scenarios.py --driver build/driver-san
```

```bash
python tests/pareto.py --driver build/driver-san
```

Si el cambio toca el cálculo de llegadas, mide antes y después (desde `bideplus`):

```bash
php engine/bizkaibus/tools/realtime-backtest.php analyze
```

Diferencias entre «Tests» y `run-all.py`:

| Prueba | «Tests» (CI) | `run-all.py` |
|---|---|---|
| planificador del motor (`engine/planner/tests/*`, driver con sanitizers) | sí | no |
| `tests/seo-check.py` | sí | sí |
| `tests/vercel-launcher.mjs` | no | sí |
| `tests/ui-seo.mjs` | no | sí |
| datos del planificador publicado para `ui-route.mjs` | sí (los baja de la release `planificador`) | solo si tienes `planificador/build/data`; sin ellos, la prueba lo dice y no prueba nada |

El detalle de cada prueba y qué ampliar según lo que añadas: [bideplus/tests/README.md](../bideplus/tests/README.md).

## 10. Quiero… → flujo o comando

| Quiero… | Flujo o comando |
|---|---|
| probar un cambio antes de mezclarlo | PR con cambios en `bideplus/**` («Tests») y `python tests/run-all.py` en local |
| verlo en el móvil sin tocar producción | mezclar la rama en `prueba` y subirla («Desplegar la prueba», `bideplusmiamor.vercel.app`) |
| una vista previa rápida de una rama en Vercel | `[preview]` en el mensaje del último commit de la rama |
| publicar en producción | mezclar en `master` («Rebuild schedule data», rápido) |
| mezclar sin desplegar ahora | `[skip ci]` en el mensaje del commit que llega a `master` (sale la noche siguiente) |
| reconstruir todas las redes ahora | Actions › «Rebuild schedule data» › Run workflow en `master`, o `[datos]` en el mensaje |
| aceptar un planificador más lento (recorte real de horarios) | «Rebuild schedule data» con `aceptar_planificador=true` (en la prueba, «Desplegar la prueba» con lo mismo) |
| volver atrás en Vercel | «Rollback production» (sección 5.1) |
| volver atrás en casa | `sudo /srv/infra/bideplus/bin/deploy.sh atras` (sección 5.2) |
| arreglar de verdad un despliegue malo | `git revert <commit>` en un PR y mezclarlo (sección 5.4) |
| comprobar producción (SEO, directo, API, lo privado) | «Check production»; `base_url=https://casa.bideplus.eus` para casa |
| comprobar el directo de todas las redes | «Vigilar el directo» |
| publicar o quitar un cartel de aviso | «Aviso a los usuarios» (sección 6.5) |
| mandar «Bide+ se ha actualizado» | una novedad nueva en `Changelog.php` e `i18n.js` mezclada en `master` (sección 6.2) |
| preparar una novedad sin que salga aún | dejarla en una rama aparte (como `novedad-67`) y, si acaso, verla en `prueba` |
| probar una red nueva en una rama | push de su ficha («Build new network database») y bajar el artefacto `bases-nuevas` |
| lanzar la noche a su hora desde fuera | `repository_dispatch` con `rebuild-schedule` (sección 7) |
| capturar o recalibrar a mano | «Ritmo de los buses (k)» con sus entradas (sección 3.9) |
| recuperar el historial de precisión | «Historial de precision de las llegadas» |
| saber qué versión se sirve | Ajustes de la app, `deploy.sh estado` en casa, `/api/app/version` (sección 4.7) |
| leer los avisos de la última reconstrucción | la incidencia abierta «Avisos de la reconstrucción diaria» |
| leer por qué falló una ejecución | `gh run view <id> --log-failed` o Actions › la ejecución › el paso en rojo |
| saber si la noche corrió | Actions › «Rebuild schedule data» o `bases.json` de la release `bases` (sección 8) |
| que la noche no despliegue mientras arreglo algo | Actions › «Rebuild schedule data» › «…» › «Disable workflow» (y volver a activarlo) |

## 11. Rarezas y puntos a vigilar

Lo que se ve en el código y conviene tener presente:

1. **El destino de Vercel está copiado.** Las comprobaciones de después de desplegar y la del rollback conectan con
   `VERCEL_DESTINO`, escrito a mano en `rebuild-schedule.yml` y `rollback-production.yml` (y en `bin/cambio.sh`). Si
   Vercel lo cambia, «Comprobar producción» falla con «Responde sin x-vercel-id» o sin respuesta. «Vigilar el directo»
   sigue mirando `www` (lo sirva quien lo sirva): el directo y el cron son de quien sirve `www`.
2. **«Rebuild schedule data» no comprueba la rama.** Lanzado a mano desde otra rama, la despliega en producción y en
   casa.
3. **Un re-run repite el commit viejo.** Volver a lanzar una ejecución antigua de «Rebuild schedule data» despliega
   ese commit, aunque `master` haya avanzado.
4. **`deploy.sh atras` no aguanta a la noche.** La retención es por nombre de versión, y cada despliegue tiene uno
   nuevo, aunque sea del mismo commit.
5. **«Rollback production» solo vuelve un paso.** Lanzarlo dos veces elige el mismo despliegue.
6. **Los scripts de `.github/scripts/` no lanzan sus pruebas.** Sus pruebas están en `bideplus/tests/`, pero el filtro
   de rutas de «Tests» solo mira `bideplus/**` y `tests.yml`.
7. **«Tests» en `master` no frena el despliegue.** Corre a la vez que «Rebuild schedule data».
8. **La prueba usa otra CLI de Vercel.** `deploy-prueba.yml` instala `vercel@latest`; producción y el rollback, la
   fija `vercel@65.9.0`. Una versión nueva de la CLI puede romper la prueba y no producción, o al revés.
9. **Lo privado servido no pone el paso en rojo.** `comprobar-privado.sh` en `rebuild-schedule.yml` solo deja
   `::error::` y un aviso en la incidencia (en `deploy-prueba.yml`, sí falla).
10. **El formato de los commits no coincide.** `CONTRIBUTING.md` pide `tipo(ámbito): descripción`; el historial usa
    sobre todo `Área: qué cambia`.
11. **Las vistas previas `[preview]` las construye Vercel sin el parche.** Según `vercel-launcher.py`, sin él las
    funciones PHP fallan (`FUNCTION_INVOCATION_FAILED`). No consta en el repo si esas vistas previas funcionan
    enteras o solo para lo estático.
12. **El flujo de GasolineraPlus apunta a una carpeta que no está.** `rebuild-schedule-gasolinera.yml` usa
    `gasolinera+/`, que no existe en el árbol actual.
13. **Lo que no consta en el repo:** la configuración de GitHub (protección de `master`, tipos de merge), la del
    cron externo (horas, caducidad del token), cuánto tarda de normal cada flujo y qué hace Vercel con el dominio en
    el despliegue siguiente a un rollback.
