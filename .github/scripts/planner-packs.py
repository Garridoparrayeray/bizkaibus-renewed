#!/usr/bin/env python3
"""Pone en los datos del planificador publicado los paquetes rehechos con la herramienta del motor de esta prueba.

Las pruebas de la app usan los datos de producción (release «planificador») con el WebAssembly del motor que prueban,
que puede tener reglas más nuevas que la herramienta que hizo esos paquetes (y rechazarlos). Copia cada .bdtt de
PACKS que el manifiesto publicado ya nombra y pone al día su tamaño, su CRC y sus cuentas; lo demás (tablas de andar,
lugares, trazados) se queda como estaba. La red que desde entonces ha movido, añadido o quitado paradas se queda con su
paquete publicado: la tabla de andar se hizo con las de antes y, si no son las mismas, el planificador no arranca.

Uso: python3 planner-packs.py PACKS DATA
"""
import json
import pathlib
import shutil
import struct
import sys
import zlib

FIELDS = ('bytes', 'crc32', 'stops', 'lines', 'routes', 'trips')

# El principio de un .bdtt (engine/planner/tools/pack-format.php): la cabecera, con cuántas paradas tiene, y detrás la
# latitud y la longitud de cada una, en palabras de 4 bytes.
WORD_BYTES = 4
HEADER_WORDS = 17
STOP_COUNT_WORD = 6


def stops_hash(pack):
    """La huella de las paradas de un paquete, la que guarda de cada red la tabla de andar (bpNetworkStopsHash)."""
    data = pack.read_bytes()
    count = struct.unpack_from('<I', data, STOP_COUNT_WORD * WORD_BYTES)[0]
    start = HEADER_WORDS * WORD_BYTES
    return zlib.crc32(data[start:start + 2 * count * WORD_BYTES])


def main():
    packs = pathlib.Path(sys.argv[1])
    data = pathlib.Path(sys.argv[2])
    built = {entry['slug']: entry for entry in json.loads((packs / 'manifest.json').read_text(encoding='utf-8'))['networks']}
    manifest = json.loads((data / 'manifest.json').read_text(encoding='utf-8'))
    updated = 0
    for entry in manifest['networks']:
        new = built.get(entry['slug'])
        if new is None:
            print(f"{entry['slug']}: sin paquete nuevo, se queda el publicado")
            continue
        if stops_hash(packs / new['file']) != stops_hash(data / entry['file']):
            print(f"{entry['slug']}: sus paradas han cambiado, se queda el paquete publicado")
            continue
        updated += 1
        shutil.copyfile(packs / new['file'], data / entry['file'])
        for field in FIELDS:
            if field in new:
                entry[field] = new[field]
    (data / 'manifest.json').write_text(json.dumps(manifest, ensure_ascii=False), encoding='utf-8')
    print(f"{updated} de {len(manifest['networks'])} paquetes al día")


if __name__ == '__main__':
    main()
