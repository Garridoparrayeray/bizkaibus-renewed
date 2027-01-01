# Día a día: llevar Bide+ sin perder el hilo

La hoja de cabecera del manual. Dice qué va solo, qué hay que mirar, cómo cambiar algo y qué queda pendiente; el
detalle está en los demás ficheros ([README.md](README.md)). Estado a 26 de diciembre de 2026.

**Si se ha caído ahora mismo**, no sigas leyendo: [EMERGENCIAS.md](../infra/serverplusa/EMERGENCIAS.md).

## 1. Lo que va solo

| Qué | Cuándo | Cómo sabes que ha ido bien |
|---|---|---|
| Horarios de las 32 redes, festivos y despliegue («Rebuild schedule data») | cada noche | un commit del bot en `master` y la versión nueva en Ajustes |
| Casa coge la versión nueva | en 5 minutos | `./bin/deploy.sh estado` |
| El directo y los avisos al móvil | cada minuto (cron-job.org) | `cronSeconds` por debajo de 1200 en `/api/status` |
| `www` a Vercel si casa falla o hay bloqueos del fútbol, y de vuelta | cada 2 minutos el vigía; cada minuto el Worker | `./bin/vigia.sh estado` |
| Reconectar la red del portátil | cada minuto | `sudo /usr/local/sbin/red-vigilante.sh estado` |
| Copia de seguridad a Google Drive | 03:45 | `journalctl -u bideplus-backup -n 5` |
| Mirar el directo de cada red («Vigilar el directo») | cada hora, de día | sin correo de GitHub, bien |

Si un operador no responde de noche, la red se queda con su último horario bueno. No hay que hacer nada ese día.

## 2. Lo que miras tú

**Cada mañana, un minuto y desde el móvil:**

1. Abre `https://www.bideplus.eus` con datos, sin Wi-Fi, y una parada que conozcas.
2. Mira el correo: UptimeRobot, healthchecks.io y GitHub. Sin correos, todo va bien.
3. Si hay uno, busca su fila en [VIGILANCIA.md](VIGILANCIA.md), sección 7: dice qué es y qué se hace.

**Cada semana, diez minutos:**

1. GitHub › Issues › «Avisos de la reconstrucción diaria». Solo hay comentario nuevo si algo ha cambiado: «Nuevo» es lo
   que mirar, «Ya está bien» son las redes que se han recuperado y «Sigue igual», lo que ya sabías (se recuerda a los
   siete días). El detalle de cada red está en el resumen de la ejecución.

   | Dice | Qué haces |
   |---|---|
   | «No responden y se usa la copia guardada» | nada, si es un día suelto. Si la misma red lleva una semana, mira si el operador ha cambiado la dirección |
   | «Publican un recorte y se usa la copia guardada» | nada: el operador acorta su fichero hasta el horario nuevo. Si dura más de dos semanas, pregúntale cuándo sale |
   | «desaparecen N líneas y aparecen N» | comprueba en la web del operador si es un cambio de verdad |
   | un precio que no está en la ficha, o tarifas comprobadas otro año | sección 3, «un precio» |
   | «El planificador nuevo no se ha podido hacer…» | sigue el de ayer. Si se repite, mira la ejecución; si es un recorte real de horarios, relanza con `aceptar_planificador` ([FLUJOS.md](FLUJOS.md), sección 10) |
   | «Su fichero no sirve o no responde y sigue su último horario bueno» | casi siempre es que ha caducado: pregunta al operador cuándo sale el nuevo. Entra solo cuando lo publique |
   | «No se han podido reconstruir y va la base de ayer» | su fichero está bien y falla lo nuestro: mira la ejecución |

   Cuando lo hayas mirado todo, cierra la incidencia. El siguiente aviso abre otra.
2. En el servidor, la rutina de [CASA.md](CASA.md), sección 18.

**Cada mes:** entra en DonDominio, Cloudflare y GitHub y comprueba que ninguna tarjeta, dominio o token está a punto
de caducar ([CUENTAS.md](CUENTAS.md), sección 16).

## 3. Cambiar algo y publicarlo

El camino es siempre el mismo: **rama → PR → «Tests» en verde → fusionar → mirar la web**. Nunca se toca nada a mano en
el servidor, salvo el `.env`.

Para un cambio pequeño no hace falta ordenador:

1. En GitHub, abre el fichero y pulsa el lápiz.
2. Haz el cambio y pulsa **Commit changes** › **Create a new branch** › **Propose changes** › **Create pull request**.
3. Espera a «Tests» (unos 35 minutos). En verde, **Merge pull request**. Si sale en rojo, no fusiones: entra en el
   paso rojo y lee la línea que empieza por `MAL`.
4. En 20-25 minutos está en la web. Comprueba que el código de la versión, en Ajustes, es el del commit que has
   fusionado, y mira lo que has cambiado.

Dónde está cada cosa (todo dentro de `bideplus/`):

| Quiero cambiar… | Fichero |
|---|---|
| un texto de la app | `js/i18n.js`, en los cuatro idiomas |
| el color de una red | `api/Networks/<red>.php`, `palette` › `primary` |
| la dirección de los horarios de una red | `api/Networks/<red>.php`, `gtfs` › `source` |
| un precio | `api/Networks/<red>.php`, `fares`: `price`, `prices`, `table` y la fecha de `checked`; si el GTFS aún trae los de antes, `gtfs_before` ([DATOS.md](DATOS.md)) |
| la novedad que sale en «Bide+ se ha actualizado» | [RECETAS.md](RECETAS.md), receta 5 (manda una notificación) |
| añadir una red | [RECETAS.md](RECETAS.md), receta 8 |

Para algo más grande, pruébalo antes en la copia de prueba ([RECETAS.md](RECETAS.md), receta 2).

**Si lo que has publicado rompe algo:** `./bin/deploy.sh atras` en el servidor y, en GitHub, el botón **Revert** del PR.
Está en [RECETAS.md](RECETAS.md), receta 4.

## 4. Avisar a la gente

GitHub › Actions › «Aviso a los usuarios» › **Run workflow**. También va desde la app de GitHub del móvil. Escribe el
texto, hasta cuándo se ve y, solo si de verdad hace falta, marca «notificar»: suena en todos los móviles y no se puede
deshacer. Solo hay un aviso a la vez: el nuevo quita el anterior.

## 5. Para no perder el hilo

- **Un cambio, un PR**, con el porqué en la descripción. En un año, los PR son tu memoria.
- **Lo pendiente vive en la sección 7 de este fichero.** Cuando hagas algo, bórralo de la lista en el mismo PR. Si se
  te ocurre algo, apúntalo ahí y no en la cabeza.
- **Si cambias cómo funciona algo, cambia el manual en el mismo PR.**
- **Antes de tocar nada en una caída, pon a la gente en Vercel.** Después se mira con calma.
- **Si te ayuda otra persona u otra herramienta**, dale este fichero y [README.md](README.md). Que trabaje en una rama
  y que no fusione. Nunca le des el `.env`, tokens ni la clave de age.

## 6. Fechas que vienen

| Cuándo | Qué | Qué hay que hacer |
|---|---|---|
| 28 de diciembre, 23:59 | se quita solo el aviso de Navarra bus | nada |
| 29-31 de diciembre | Etxebarri no trae servicio esos días: el error está en el fichero del operador | escribir al Consorcio si no lo corrige |
| 30 de diciembre | el horario de Lejoan, Errenteria, Oiartzun, Hernani, Zarautz, Eibar, Arrasate, Etxebarri y Bermeo acaba el 31; el de Erandio y Kbus, el 2 de enero | mirar `publishedUntil` en `https://www.bideplus.eus/api/status?red=<red>`. Si no pasa a 2027, escribir al operador |
| 1 de enero | Navarra: 32 de sus 38 líneas (320 a 336, 350 a 356 y 370 a 377) se quedan sin viajes, porque sus calendarios acaban el 31 de diciembre. La app las enseña vacías, sin avisar | escribir al Gobierno de Navarra. Cuando publique otro fichero, casa lo baja sola (`bideplus-gtfs-casa.timer`) |
| 31 de diciembre por la tarde | Álavabus: el 1 de enero solo circulan la 17 y la 20 | confirmarlo en su web y poner el aviso (sección 4) hasta el 1 de enero a las 23:59. El 26 de diciembre Bide+ aún enseñaba ese día las demás líneas, porque así viene en el fichero del operador: si sigue igual, el aviso tiene que decir que no circulan |
| enero | precios de 2027 | repasar los de cada red en la web del operador y cambiarlos (sección 3) |
| antes del 1 de octubre de 2027 | caduca `bideplus/.well-known/security.txt` | cambiar la fecha de `Expires` |

Los avisos de estas fechas que tenga programados un asistente dejan de llegar si se deja de usar: esta tabla no.

Cada martes, además, conviene mirar si alguna red local sin directo ha empezado a tenerlo. Su sitio es la fuente del
operador ([DATOS.md](DATOS.md)); el 22 de diciembre seguían todas vacías menos Kbus y Erandio.

## 7. Pendiente

**Decisiones tuyas**

- La licencia de los datos de Navarra: la ficha no la nombra porque no está comprobada. Está en la página del conjunto
  de datos del Gobierno de Navarra.
- Si «Navarra bus+» se queda con ese nombre.

**Esperando a otros**

- Puente Bizkaia, Sopelbus y Galdakao: el CTB no publica un horario vigente. Las dos primeras tienen la ficha hecha en
  `bideplus/api/Networks/pending/`.
- Bilbobus y Lurraldebus: su directo sigue viniendo vacío el 26 de diciembre.

**Mejoras**

- Que el planificador sepa qué viajes son a demanda.
- Fallos posibles, sin comprobar: la ficha de un tren de ayer que acaba con más de 10 minutos de retraso; el corte de
  las 04:00 para los trenes de SNCF que pasan de las 28:00; y los trenes cancelados después de medianoche.
