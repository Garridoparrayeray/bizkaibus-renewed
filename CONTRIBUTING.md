# Cómo contribuir a Bide+

Gracias por querer ayudar. Este es un proyecto personal y las contribuciones se revisan cuando hay tiempo, así que unas pautas sencillas ayudan a que todo vaya rápido. Al participar aceptas el [código de conducta](CODE_OF_CONDUCT.md).

## Antes de empezar

- **Un error en un horario o en una llegada:** abre una [issue](../../issues/new/choose) con la app, la parada o línea, el día y la hora, y lo que ves frente a lo que esperabas. Si el dato viene mal del operador, no se puede arreglar aquí, pero sirve para saberlo.
- **Una vulnerabilidad:** no abras una issue pública. Sigue la [política de seguridad](SECURITY.md).
- **Un cambio grande o una función nueva:** abre antes una issue para comentarla. Evita que trabajes en algo que no encaje.
- **Una barrera de accesibilidad:** ver la [declaración de accesibilidad](ACCESSIBILITY.md).

## Preparar el entorno

Necesitas PHP 8.2 o superior con las extensiones `sqlite3`, `pdo_sqlite`, `curl`, `mbstring` y `zip`, Node 22 y Python 3.12.

```
cd bideplus
php scripts/fetch-databases.php
php -S localhost:8011 dev-router.php
```

Las bases `data/*.sqlite` no están en git: `fetch-databases.php` baja las de producción de la release `bases`. La aplicación queda en <http://localhost:8011>. Para que una petición lenta (el feed en directo) no bloquee a las demás, arranca el servidor con varios procesos: `PHP_CLI_SERVER_WORKERS=4 php -S localhost:8011 dev-router.php`.

## Pruebas

Antes de abrir una *pull request*, toda la batería tiene que salir en verde. Desde la carpeta `bideplus` (arranca el servidor local si hace falta):

```
python tests/run-all.py
```

Mientras trabajas, `python tests/run-all.py --rapido` comprueba en unos segundos todo lo que no necesita navegador. El detalle de cada prueba está en [bideplus/tests/README.md](bideplus/tests/README.md), junto con qué prueba ampliar según lo que añadas. Si tu cambio toca el cálculo de llegadas (con el repositorio privado del algoritmo en `bideplus/engine`), usa además `php engine/bizkaibus/tools/realtime-backtest.php`, que explica sus órdenes al lanzarlo sin argumentos.

## Estilo del código

Sigue el estilo que ya hay alrededor de tu cambio:

- **PHP:** variables con prefijo de tipo (`$aLista`, `$sTexto`, `$iNumero`, `$dDecimal`, `$bBandera`; los objetos y las funciones guardadas en una variable en PascalCase; `$i`, `$j` y `$k` solo como contadores), `if/else` y `elseif` en lugar del operador ternario y sin comentarios innecesarios. Forma visual: todo bloque (`if`, `foreach`, `else`…) con llaves y su cuerpo en las líneas de dentro (nada detrás de `{` ni delante de `}`), como mucho 6 niveles de sangría (más hondo, se saca una función), comentarios de hasta 3 líneas y 120 columnas, y ninguna función con el mismo cuerpo que otra: se deja una y se llama. Lo que distingue a una red (textos, colores, mapa, directo) va en su ficha de `api/Networks`, nunca en el código. No hay *framework*: las clases de `api/` las carga `api/autoload.php`, una por archivo y con el espacio de nombres de su carpeta.
- **JavaScript:** vanilla, sin dependencias nuevas ni herramientas de compilación. `const` y `let` (nunca `var`), `===` y `!==`, `if/else` en lugar del operador ternario y sin `console.log` olvidados.
- **CSS:** medidas en `px`, cada regla en su bloque con una declaración por línea y un selector por línea, y la sangría
  en pirámide (lo que va dentro de un componente, 4 espacios más). `>` cuando el elemento es hijo directo.
- **Comentarios:** mínimos, solo donde el código no se explica solo. Lo que cambió va en el commit, no en el código.
- **Textos:** la interfaz está en castellano, euskera, inglés y francés. Si añades o cambias un texto, hazlo en los cuatro idiomas (`bideplus/js/i18n.js`), y si dejas de usar uno, bórralo.
- **Nada muerto:** si una función, una constante, una clase de CSS o un archivo deja de usarse, se borra.
- **Sangría de 4 espacios**, sin tabuladores ni espacios al final de la línea.

Todo esto lo comprueba la batería de limpieza en medio segundo: `php tests/code-quality.php` (desde `bideplus`). Con el algoritmo en `engine/`, mira también su código y sus herramientas (no su laboratorio ni sus datos). También va dentro de `run-all.py` y de la integración continua.
- Lo visible tiene que funcionar en móvil y en ordenador, y respetar el foco de teclado y la preferencia de movimiento reducido.

## Datos y archivos generados

- Las bases de datos `bideplus/data/*.sqlite` no van en git (salvo la de Villavesas, que sigue como estaba): el flujo diario «Rebuild schedule data» las reconstruye desde los GTFS oficiales y las deja en la release `bases`, y `php scripts/fetch-databases.php` las baja. Una red nueva en una rama la construye «Build new network database» y la deja como artefacto.
- El planificador que se despliega (`bideplus/planificador/` y sus fuentes en `bideplus/docs/`) lo genera `scripts/build-planner.php` y tampoco va en git: el mismo flujo lo deja en la release `planificador`.
- No subas claves, tokens ni datos personales. Las claves se pasan por variables de entorno o secretos del repositorio.

## Copia de prueba

Lo que se sube a la rama `prueba` se despliega solo, con el flujo «Desplegar la prueba» (`.github/workflows/deploy-prueba.yml`, también a mano), en <https://bideplusmiamor.vercel.app>: la app de producción entera con el planificador, como *preview* de Vercel y con la rama `planificador` del motor. No toca producción, ni las releases, ni git. Antes de desplegar, `.github/scripts/modo-prueba.py` cambia solo la copia del runner: fuera de los buscadores (sin Google, sitemap, `llms.txt` ni IndexNow), sin Vercel Insights, con el almacén solo de lectura y sin notificaciones ni cron; si un texto que cambia ya no está tal cual, para. Las llamadas a la API de Vercel van por `.github/scripts/vercel-api.sh` (secretos `VERCEL_TOKEN`, `VERCEL_ORG_ID` y `VERCEL_PROJECT_ID_BIDEPLUS`). El flujo hace también el mapa base de Bizkaia (`.github/scripts/mapa-base.sh`, guardado en caché por semana de OpenStreetMap) y, al acabar, comprueba que la prueba responde, sirve ese mapa a trozos, no se indexa y no da clave de notificaciones. Con «Aceptar el planificador» acepta un planificador que tarda más que el de producción.

## Flujos programados

GitHub retrasa los `schedule` de Actions en las horas de más carga (el de la noche llegó a salir 7 horas tarde) y los salta a veces. Por eso la reconstrucción nocturna (`rebuild-schedule.yml`) y la vigilancia del directo (`live-health.yml`) también se pueden lanzar con `repository_dispatch` desde el mismo cron externo que llama cada minuto a `/api/live/record`, a la hora exacta:

```
curl -X POST -H "Authorization: Bearer <token>" -H "Accept: application/vnd.github+json" \
  https://api.github.com/repos/<dueño>/<repositorio>/dispatches -d '{"event_type":"rebuild-schedule"}'
```

Con `"event_type":"live-health"` lanza la vigilancia; la pide también, cada hora, el servidor de casa (`infra/serverplusa/bideplus/bin/vigilancia.sh`). El token es uno de grano fino de GitHub con permiso *Contents: write* solo sobre este repositorio, guardado en el cron externo y no en el código. Lanzado así, el despliegue es completo, como el de la noche.

## Añadir una red

Una red es su ficha (`bideplus/api/Networks/<red>.php`) y sus iconos (`bideplus/icons-<red>/`): el menú, el buscador, el mapa, el *sitemap*, los horarios sin conexión, `llms.txt`, las preguntas frecuentes, las descripciones para buscadores, las pruebas y el planificador la leen del registro (`Core\Networks`). Se hace en unos 20 minutos, casi todos de esperar a que se construya y se pruebe:

La pantalla de carga de cada app sale sola de la ficha: el logo (`brand.logomark`) y el nombre (`brand.title`) de la cabecera, con la segunda parte del título debajo (o `brand.splash_city`) y el «+» girando. Es igual en todas las redes, con los colores de su paleta.

1. **La ficha**, desde la dirección de su GTFS (desde `bideplus`):

   ```bash
   php scripts/new-network.php --gtfs=https://…/gtfs.zip [--trip-updates=https://…pb] [--vehicle-positions=https://…pb] [--alerts=https://…pb]
   ```

   Baja el GTFS y saca de él el operador, el tipo de vehículo, el color de sus líneas, la zona horaria (la app va con la hora de Madrid: si no cuadra, para), si los viajes traen rótulo y la zona de sus paradas. En una terminal pregunta el nombre, el nombre interno, la ciudad (y su nombre en euskera y en francés), el tipo, el color y los feeds, con eso por defecto (Intro lo acepta; `--si` no pregunta). Saca también la licencia de los datos, para la atribución: de la ficha de data.gouv.fr (su API pública) o del Punto de Acceso Nacional (con `NAP_API_KEY`) si el GTFS viene de ahí, de una columna de licencia en `feed_info.txt` o `agency.txt` o, si todas coinciden, la de las redes que bajan del mismo portal; si no, la pregunta con las conocidas (CC-BY 4.0, ODbL, Licence Ouverte…) o deja un aviso (`--license="…"` la da). Escribe la ficha en los cuatro idiomas (el euskera con las declinaciones del nombre, -ko, -n, -k, -ren, -rekin, y el francés y el castellano con el artículo de una institución: tablas `BASQUE_SUFFIXES` e `INSTITUTION_GENDER` del script) y al terminar enseña los textos para revisarlos, con «Nuevo» unos días y, si su ciudad está en el calendario laboral de `api/Config/holidays.php`, sus festivos con las redes de su territorio como respaldo. Construye su base, el mapa, los horarios sin conexión, el *sitemap* y lo que sale de las fichas, y la valida: calidad del código, integridad de las bases, los días de las dos próximas semanas sin ningún viaje (un GTFS incompleto) que cada feed responde y es GTFS-Realtime y la interfaz de la red sola (`tests/ui-battery.mjs` con `APPS=<red> ONLY_APPS=1`, si hay navegador).
   **Una red local** (los autobuses urbanos de un pueblo) va con `--pack=<comarca> --city=<pueblo>` (y `--city-eu`, `--city-fr`): la ficha lleva `'local' => ['pack' => …]` y su pueblo en cada idioma (`texts.<idioma>.town`), y el territorio y el país de los datos estructurados salen de su comarca, como su color si su GTFS no trae ninguno (o trae el blanco). Sale en Ajustes › Redes locales, dentro de su comarca; en el inicio, en la columna del ordenador y sin conexión, solo con su comarca activada, y nunca entre las redes por defecto ni como respaldo de los festivos de otra red. Las comarcas (nombre e iniciales en los cuatro idiomas, color y territorio) y los territorios (nombre y país) están en `api/Config/local-packs.php`: una comarca nueva es una entrada ahí, y solo sale cuando tiene alguna red. `code-quality.php` avisa de una comarca o un territorio que no existen, de una red local sin pueblo, de un nombre o unas iniciales que faltan en un idioma, de un territorio sin país y de un color sobre el que no se lee el blanco.
2. **Iconos y colores**: salen solos, provisionales (su inicial y su «+» sobre su color, en `icon.svg` y `glyph.svg`, pasados a PNG con el navegador de `CHROME_PATH`, del `PATH` o de Playwright). Los de verdad se dibujan en esos dos SVG; el de `glyph.svg`, con su «+» y con el `viewBox` ajustado a lo que ocupa, para que llene su sitio en la cabecera y en la pantalla de carga. Los colores de la app (`brand.palette`) salen del principal y se pueden retocar en la ficha.
3. **El directo**, solo si el feed es raro: con GTFS-Realtime estándar no hay que escribir código (`matching` `trip` o `stops`). Con solo posiciones (sin horas previstas), la red sale con `'live' => ['vehicle-positions']`: la app estima el retraso de cada viaje con el GPS de su vehículo y su horario (`Services\VehicleDelays`, por su viaje o, si no lo trae, por su línea, su rumbo y la hora más cercana), y `/api/status` lo dice (`feed`: `vehicle-positions`). Con horas previstas, la ficha sale con el servicio reducido por el directo (`reduced_service.live`) de la red más parecida; `gtfs_rt.platform_matching` (por andén y destino, como Metro) solo hace falta si los viajes del feed no son los del horario: la validación lo avisa y `--platform-matching` lo copia. Un feed de otro formato necesita su adaptador en `api/Services`; uno SIRI de vehículos, su motor (`php engine/bizkaibus/tools/new-engine.php <red>`).
4. **Un comando** tras retocar la ficha o los iconos (textos de euskera y francés, `disclaimer`, `attribution` si no salió la licencia): `php scripts/new-network.php --rehacer=<red>`, que vuelve a dibujar, a construir y a validar. Después, la batería de siempre (`python tests/run-all.py`; con `APPS=<red> ONLY_APPS=1`, de la interfaz solo esa red, en menos de un minuto). Una red sin servicio hoy se prueba con su primer día con servicio.

Lo que no hay que tocar: `js/networks.js`, `js/splashes.js`, `css/style-networks.css`, `404.html`, `llms.txt`, `plusa-shortcuts.json` y `icons-bide-rojo/atajos/` (los atajos de Bide+ en Plusa: sus funciones, en `scripts/build-plusa-shortcuts.php`, y cada red), la tabla de apps de los README (`scripts/build-readme.php`), `sitemap.xml`, `map-data/` y `offline-data/` (salen de las fichas y de las bases), las pruebas (leen el registro) ni ninguna lista de redes en el código: `code-quality.php` avisa si se nombra una red fuera de su ficha. Todas las claves de la ficha, en la guía «nueva red» del manual.

## Commits y *pull requests*

- Mensajes cortos, en castellano, con el formato `tipo(ámbito): descripción`, por ejemplo `fix(bideplus): corrige el horario del primer tren`.
- Una *pull request* por cambio, con una descripción de qué cambia y cómo lo has probado. La plantilla te guía.

## Licencia de tus contribuciones

El proyecto tiene todos los derechos reservados, con los permisos del archivo [LICENSE](LICENSE). Al enviar una contribución concedes al autor una licencia perpetua, gratuita e irrevocable para usarla, modificarla, publicarla y licenciarla, también con fines comerciales, como parte de Bide+ (punto 3 de [LICENSE](LICENSE)). Los datos de los operadores mantienen sus licencias.
