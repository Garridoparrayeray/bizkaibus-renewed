"""Un día de serverplusa frente al de GitHub, mientras capturan los dos (bin/trabajos.sh comparar AAAA-MM-DD).

1. Capturas: por red, bloques y capturas del archivo de casa frente a los de las releases capturas-* del motor.
2. Muestras: por red con motor, líneas de ese día en los acumulados de casa frente a los de la release pace-data.
3. Recalibrado: lo que sacó casa esa noche (recalibrado/AAAAMMDD) frente a lo que subió GitHub ese día al motor.

Va dentro del contenedor «recalibrado» (gh con GITHUB_TRABAJOS_TOKEN para el motor; la app es pública).
Uso: python3 comparar.py AAAA-MM-DD
"""
import glob
import json
import os
import statistics
import subprocess
import sys
import tempfile
import urllib.error
import urllib.request

HISTORIAL = os.environ.get('HISTORIAL', '/historial')
RAIZ = os.environ.get('RAIZ', '/srv/apps/bideplus-trabajos')
MOTOR = os.path.join(RAIZ, 'bideplus', 'engine')
REPO_APP = 'Garridoparrayeray/bizkaibus-renewed'
REPO_MOTOR = os.environ.get('ARCHIVO_REPO', 'Garridoparrayeray/bideplus-engine')
ACUMULADOS = ['pace-samples.jsonl', 'segment-samples.jsonl', 'coverage-samples.jsonl', 'eta-eval.jsonl']
DATOS_MOTOR = ['pace-factors.json', 'segment-times.json', 'trip-offsets.json', 'block-chains.json', 'segment-drifts.json']
MENSAJE_RECALIBRADO = 'chore(bideplus): recalibra el ritmo de los buses'
EXTENSIONES_CAPTURA = ('.xml', '.pb')


def gh(*args):
    entorno = dict(os.environ, GH_TOKEN=os.environ.get('GITHUB_TRABAJOS_TOKEN', '').strip())
    return subprocess.run(['gh', *args], capture_output=True, text=True, env=entorno, check=False)


def capturas_en(tar):
    salida = subprocess.run(['tar', '-tJf', tar], capture_output=True, text=True, check=False).stdout
    return sum(1 for nombre in salida.splitlines() if nombre.endswith(EXTENSIONES_CAPTURA))


def release_capturas(red, mes):
    if red == 'bus':
        return 'capturas-' + mes
    return 'capturas-%s-%s' % (red, mes)


def capturas_github(red, compacto, mes, carpeta):
    """El texto de la columna de GitHub: bloques y capturas del día, «—» si la red no tiene release ese mes."""
    etiqueta = release_capturas(red, mes)
    lista = gh('api', 'repos/%s/releases/tags/%s' % (REPO_MOTOR, etiqueta), '--jq', '.assets[].name')
    if lista.returncode != 0:
        if 'Not Found' in lista.stderr or '404' in lista.stderr:
            return '—'
        return 'error: ' + (lista.stderr.strip().splitlines() or ['?'])[-1][:40]
    nombres = [n for n in lista.stdout.split() if n.startswith('vm-%s-' % compacto) and n.endswith('.tar.xz')]
    if not nombres:
        return '0 / 0'
    destino = os.path.join(carpeta, red)
    os.makedirs(destino, exist_ok=True)
    gh('release', 'download', etiqueta, '--repo', REPO_MOTOR, '--pattern', 'vm-%s-*.tar.xz' % compacto,
       '--dir', destino, '--clobber')
    tars = glob.glob(os.path.join(destino, '*.tar.xz'))
    return '%d / %d' % (len(nombres), sum(capturas_en(t) for t in tars))


def comparar_capturas(dia, carpeta):
    compacto = dia.replace('-', '')
    mes = dia[:7]
    print('## Capturas del %s (bloques / capturas)\n' % dia)
    print('%-18s %16s %16s' % ('red', 'casa', 'GitHub'))
    for red in sorted(os.listdir(os.path.join(HISTORIAL, 'capturas'))):
        tars = sorted(glob.glob(os.path.join(HISTORIAL, 'capturas', red, mes, 'vm-%s-*.tar.xz' % compacto)))
        casa = '%d / %d' % (len(tars), sum(capturas_en(t) for t in tars))
        print('%-18s %16s %16s' % (red, casa, capturas_github(red, compacto, mes, carpeta)))
    print()


def lineas_del_dia(ruta, dia):
    if not os.path.isfile(ruta):
        return None
    claves = ('"date":"%s"' % dia).encode(), ('"fecha":"%s"' % dia).encode()
    with open(ruta, 'rb') as fichero:
        return sum(1 for linea in fichero if claves[0] in linea or claves[1] in linea)


def bajar_de_release(release, nombre, destino):
    for candidato in (nombre, nombre + '.nuevo'):
        url = 'https://github.com/%s/releases/download/%s/%s' % (REPO_APP, release, candidato)
        try:
            with urllib.request.urlopen(url, timeout=900) as respuesta, open(destino, 'wb') as salida:
                while True:
                    trozo = respuesta.read(1 << 20)
                    if not trozo:
                        return True
                    salida.write(trozo)
        except urllib.error.HTTPError as error:
            if error.code != 404:
                return False
    return False


def comparar_muestras(dia, carpeta):
    print('## Muestras con fecha del %s en los acumulados (líneas)\n' % dia)
    print('%-14s %-24s %12s %12s' % ('red', 'acumulado', 'casa', 'GitHub'))
    for red in sorted(os.listdir(os.path.join(HISTORIAL, 'acumulados'))):
        release = 'pace-data' if red == 'bus' else 'pace-data-' + red
        for nombre in ACUMULADOS:
            casa = lineas_del_dia(os.path.join(HISTORIAL, 'acumulados', red, nombre), dia)
            destino = os.path.join(carpeta, '%s-%s' % (red, nombre))
            github = lineas_del_dia(destino, dia) if bajar_de_release(release, nombre, destino) else None
            if os.path.exists(destino):
                os.remove(destino)
            print('%-14s %-24s %12s %12s' % (red, nombre, '—' if casa is None else casa,
                                             '—' if github is None else github))
    print()


def hojas(valor, ruta=''):
    """Cada valor final de un JSON con su ruta: {'a/b/0': 1.5, ...}."""
    if isinstance(valor, dict):
        resultado = {}
        for clave, hijo in valor.items():
            resultado.update(hojas(hijo, '%s/%s' % (ruta, clave)))
        return resultado
    if isinstance(valor, list):
        resultado = {}
        for indice, hijo in enumerate(valor):
            resultado.update(hojas(hijo, '%s/%d' % (ruta, indice)))
        return resultado
    return {ruta: valor}


def es_numero(valor):
    return isinstance(valor, (int, float)) and not isinstance(valor, bool)


def commit_de_github(dia):
    salida = subprocess.run(['git', '-C', MOTOR, 'log', 'origin/main', '--since=%s 00:00' % dia,
                             '--until=%s 23:59:59' % dia, '--format=%H%x09%s'],
                            capture_output=True, text=True, check=False).stdout
    for linea in salida.splitlines():
        sha, asunto = linea.split('\t', 1)
        if asunto.startswith(MENSAJE_RECALIBRADO) and 'serverplusa' not in asunto:
            return sha
    return None


def comparar_fichero(sha, relativo, local):
    contenido = subprocess.run(['git', '-C', MOTOR, 'show', '%s:%s' % (sha, relativo)], capture_output=True, text=True,
                               check=False)
    if contenido.returncode != 0:
        print('%-36s solo en casa' % relativo)
        return
    with open(local, encoding='utf-8') as fichero:
        casa = hojas(json.load(fichero))
    github = hojas(json.loads(contenido.stdout))
    comunes = casa.keys() & github.keys()
    diferencias = [abs(casa[c] - github[c]) for c in comunes if es_numero(casa[c]) and es_numero(github[c])]
    iguales = sum(1 for c in comunes if casa[c] == github[c])
    texto = '%-36s %7d valores, %5.1f %% iguales' % (relativo, len(comunes), 100.0 * iguales / max(1, len(comunes)))
    if diferencias:
        diferencias.sort()
        texto += ', diferencia mediana %.3g (p90 %.3g)' % (statistics.median(diferencias),
                                                           diferencias[int(0.9 * (len(diferencias) - 1))])
    texto += '; solo en casa %d, solo en GitHub %d' % (len(casa.keys() - github.keys()),
                                                       len(github.keys() - casa.keys()))
    print(texto)


def comparar_recalibrado(dia):
    print('## Recalibrado del %s\n' % dia)
    carpeta = os.path.join(HISTORIAL, 'recalibrado', dia.replace('-', ''))
    sha = commit_de_github(dia)
    if not os.path.isdir(carpeta):
        print('Casa no recalibró ese día (%s no existe)' % carpeta)
        return
    if sha is None:
        print('GitHub no subió ningún recalibrado al motor ese día')
        return
    print('GitHub: commit %s del motor\n' % sha[:7])
    for local in sorted(glob.glob(os.path.join(carpeta, '*', 'data', '*.json'))):
        if os.path.basename(local) in DATOS_MOTOR:
            comparar_fichero(sha, os.path.relpath(local, carpeta), local)
    fallos = os.path.join(carpeta, 'fallos')
    if os.path.isfile(fallos) and os.path.getsize(fallos) > 0:
        with open(fallos, encoding='utf-8') as fichero:
            print('\nFallos de casa esa noche: ' + '; '.join(fichero.read().split('\n')).strip('; '))
    print()


def main():
    if len(sys.argv) != 2 or len(sys.argv[1]) != 10:
        sys.exit('Uso: python3 comparar.py AAAA-MM-DD')
    dia = sys.argv[1]
    with tempfile.TemporaryDirectory(dir=os.path.join(HISTORIAL, 'trabajo')) as carpeta:
        comparar_capturas(dia, carpeta)
        comparar_muestras(dia, carpeta)
    comparar_recalibrado(dia)


if __name__ == '__main__':
    main()
