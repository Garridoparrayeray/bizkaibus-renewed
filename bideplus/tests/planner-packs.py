"""Los paquetes rehechos para las pruebas del planificador (.github/scripts/planner-packs.py): entra el nuevo de cada
red, salvo si sus paradas ya no son las de la tabla de andar publicada.

Uso: python tests/planner-packs.py
"""
import json
import os
import pathlib
import struct
import subprocess
import sys
import tempfile

from checks import check, finish

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/'
SCRIPT = ROOT + '../.github/scripts/planner-packs.py'
HEADER_WORDS = 17
STOP_COUNT_WORD = 6


def pack(stops, rest):
    header = [0] * HEADER_WORDS
    header[STOP_COUNT_WORD] = len(stops)
    points = [lat for lat, _ in stops] + [lon for _, lon in stops]
    return struct.pack(f'<{HEADER_WORDS}I{len(points)}i', *header, *points) + rest


def write(folder, packs, trips):
    folder.mkdir()
    networks = [{'slug': slug, 'file': f'{slug}.bdtt', 'trips': trips} for slug in packs]
    for slug, content in packs.items():
        (folder / f'{slug}.bdtt').write_bytes(content)
    (folder / 'manifest.json').write_text(json.dumps({'networks': networks}), encoding='utf-8')


STOPS = [(43260000, -2930000), (43270000, -2940000)]
MOVED = [(43260000, -2930000), (43270001, -2940000)]
with tempfile.TemporaryDirectory() as folder:
    new = pathlib.Path(folder) / 'nuevos'
    published = pathlib.Path(folder) / 'publicados'
    write(published, {'igual': pack(STOPS, b'viejo'), 'movida': pack(STOPS, b'viejo'), 'suelta': pack(STOPS, b'viejo')}, 10)
    write(new, {'igual': pack(STOPS, b'nuevo'), 'movida': pack(MOVED, b'nuevo')}, 12)
    subprocess.run([sys.executable, '-I', SCRIPT, new, published], check=True, stdout=subprocess.DEVNULL)
    trips = {entry['slug']: entry['trips'] for entry in json.loads((published / 'manifest.json').read_text(encoding='utf-8'))['networks']}
    ends = {slug: (published / f'{slug}.bdtt').read_bytes()[-5:] for slug in trips}

check('con las mismas paradas entra el paquete nuevo, con sus cuentas', ends['igual'] == b'nuevo' and trips['igual'] == 12, (ends, trips))
check('si una parada se ha movido se queda el publicado', ends['movida'] == b'viejo' and trips['movida'] == 10, (ends, trips))
check('una red sin paquete nuevo se queda con el suyo', ends['suelta'] == b'viejo' and trips['suelta'] == 10, (ends, trips))

finish('paquetes del planificador en las pruebas')
