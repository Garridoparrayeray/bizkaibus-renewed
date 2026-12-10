# Redes preparadas

Fichas completas de redes que todavía no se pueden publicar. No se cargan: `Core\Networks` solo lee `api/Networks/*.php`.

| Red | Qué falta |
|---|---|
| `navarra.php` (interurbano de Navarra) | Que el Gobierno de Navarra publique un GTFS vigente: el actual acabó el 31/12/2025. |
| `puente-bizkaia.php` (Puente Bizkaia, el Puente Colgante entre Portugalete y Getxo) | Que el Consorcio de Transportes de Bizkaia publique un GTFS vigente (conjunto «Horarios Puente Colgante» de data.ctb.eus; contacto datactb@cotrabi.eus). El único que hay, el del CTB (igual byte a byte que el fichero 1270 del NAP), acabó el 30/10/2026, y `build-database.php` no construye un GTFS caducado. Además trae errores: de viernes a domingo solo sale una góndola desde Portugalete (a las 04:45) y los rótulos van al revés (la ficha ya pone de destino la última parada). |
| `sopelbus.php` (Sopelbus, el autobús municipal de Sopela) | Un GTFS vigente del CTB (conjunto «Horarios Sopelbus») o de MoveUskadi: el que hay (el mismo fichero en los dos y en el NAP) acaba el 9/10/2026, y su horario de invierno no es el de este invierno. El folleto del ayuntamiento (sopela.eus, septiembre de 2026) pone la línea 1 desde Atxabiribil a las 14:45, 15:45 y 16:45, y el GTFS a las 14:30, 15:30 y 16:30. Publicada así, la app enseñaría esas horas como oficiales. |

## Datos pedidos

| Qué | A quién | Cuándo | Respuesta |
|---|---|---|---|
| GTFS vigente del interurbano de Navarra y si hay tiempo real | Gobierno de Navarra (Transportes), por correo | 10/11/2026 | Pendiente |
| Tiempo real y avisos de las villavesas | Mancomunidad de la Comarca de Pamplona, por su formulario de contacto | 10/11/2026 | Pendiente |
| Tiempo real y avisos de las villavesas | Moventis TCC (operador), por correo | 11/11/2026 | Pendiente |

Para publicar una: mover su ficha a `api/Networks/` (con el día que sale en `added`, el de «Nuevo»), y ejecutar
`php scripts/build-database.php --network=<red>`, `build-network-map.php`, `build-offline-data.php`,
`build-sitemap.php`, `build-networks-js.php`, `build-networks-css.php`, `build-404.php` y `build-plusa-shortcuts.php`
(o, todo de una vez y validado, `php scripts/new-network.php --rehacer=<red>`). Sus iconos provisionales ya están en
`icons-<red>/` (los del Puente Bizkaia y Sopelbus son ya los definitivos, con su imagen para compartir).
`scripts/check-sources.php` también comprueba el respaldo de estas fichas.
