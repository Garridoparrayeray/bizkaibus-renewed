"""Cómo sustituye .github/scripts/pace-data.sh un fichero de una release: sube <nombre>.nuevo, borra el viejo y renombra,
sin quedarse a medias si GitHub contesta mal. Con un gh de mentira que guarda la release en una carpeta.

Uso: python tests/pace-data.py
"""
import os
import stat
import subprocess
import tempfile

from checks import check, finish

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/'
SCRIPT = os.path.abspath(ROOT + '../.github/scripts/pace-data.sh')
# Cada fichero de la release es <id>_<nombre>. BORRAR dice cómo contesta el borrado: «bien»; «miente» (lo borra y da
# error la primera vez, como el 1 de enero de 2027); «nunca» (ni lo borra ni lo dice bien).
FAKE_GH = '''#!/bin/bash
ORDEN="$*"
echo "$ORDEN" >> "$DIARIO"
ID=${ORDEN##*/assets/}; ID=${ID%% *}
case "$ORDEN" in
  "release upload"*)
    for RUTA in "$@"; do [ -f "$RUTA" ] && break; done
    rm -f "$RELEASE_FALSA"/*_"$(basename "$RUTA")"
    cp "$RUTA" "$RELEASE_FALSA/2_$(basename "$RUTA")";;
  *"-X DELETE"*)
    if [ "$BORRAR" = nunca ]; then echo "gh: Server Error (HTTP 502)" >&2; exit 1; fi
    if ! ls "$RELEASE_FALSA/$ID"_* >/dev/null 2>&1; then echo "gh: Not Found (HTTP 404)" >&2; exit 1; fi
    rm "$RELEASE_FALSA/$ID"_*
    if [ "$BORRAR" = miente ]; then echo "unexpected end of JSON input" >&2; exit 1; fi;;
  *"-X PATCH"*)
    mv "$RELEASE_FALSA/$ID"_* "$RELEASE_FALSA/${ID}_${ORDEN##*name=}";;
  *"/releases/tags/"*)
    for FICHERO in "$RELEASE_FALSA"/*; do BASE=$(basename "$FICHERO"); echo "${BASE#*_} ${BASE%%_*}"; done;;
esac
'''


def upload(delete, old=True):
    """Sube casa.json: el código que da, lo que queda en la release y cuántas veces ha pedido borrar."""
    with tempfile.TemporaryDirectory() as folder:
        for name in ('bin', 'release'):
            os.mkdir(f'{folder}/{name}')
        with open(f'{folder}/bin/gh', 'w', encoding='utf-8') as out:
            out.write(FAKE_GH)
        os.chmod(f'{folder}/bin/gh', stat.S_IRWXU)
        if old:
            with open(f'{folder}/release/1_casa.json', 'w', encoding='utf-8') as out:
                out.write('viejo')
        with open(f'{folder}/casa.json', 'w', encoding='utf-8') as out:
            out.write('nuevo')
        environment = os.environ | {
            'PATH': f'{folder}/bin:{os.environ["PATH"]}', 'RELEASE_FALSA': f'{folder}/release', 'BORRAR': delete,
            'DIARIO': f'{folder}/diario', 'GITHUB_REPOSITORY': 'x/y', 'RELEASE': 'casa',
        }
        # Sin las esperas entre intentos.
        code = subprocess.run(['bash', '-c', f'source "{SCRIPT}"; sleep() {{ :; }}; subir_acumulado "{folder}/casa.json"'],
                              env=environment, capture_output=True, text=True, check=False).returncode
        files = {}
        for name in sorted(os.listdir(f'{folder}/release')):
            with open(f'{folder}/release/{name}', encoding='utf-8') as source:
                files[name.split('_', 1)[1]] = source.read()
        with open(f'{folder}/diario', encoding='utf-8') as source:
            deletes = source.read().count('-X DELETE')
    return code, files, deletes


result = upload('bien')
check('sustituye el fichero y no deja el .nuevo', result == (0, {'casa.json': 'nuevo'}, 1), result)
result = upload('bien', old=False)
check('sin uno de antes, lo sube sin borrar nada', result == (0, {'casa.json': 'nuevo'}, 0), result)
result = upload('miente')
check('si GitHub lo borra pero contesta con un error, el cambio se termina', result == (0, {'casa.json': 'nuevo'}, 2), result)
result = upload('nunca')
check('si de verdad no se puede borrar, falla y siguen los dos',
      result == (1, {'casa.json': 'viejo', 'casa.json.nuevo': 'nuevo'}, 3), result)

finish('pace-data')
