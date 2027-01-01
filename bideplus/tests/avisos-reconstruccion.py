"""Las reglas de .github/scripts/avisos-reconstruccion.py: qué se cuenta de los avisos de la reconstrucción y cuándo.

Uso: python tests/avisos-reconstruccion.py
"""
import importlib.util
import json
import os
import re
import sys

from checks import check, finish

sys.dont_write_bytecode = True
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/'
spec = importlib.util.spec_from_file_location('avisos', ROOT + '../.github/scripts/avisos-reconstruccion.py')
avisos = importlib.util.module_from_spec(spec)
spec.loader.exec_module(avisos)


def caducada(network):
    return (f'- {network}: lo que publica hoy no sirve (vacío, caducado o roto); se usa su copia guardada del GTFS\n'
            f'- No se pudo reconstruir {network}: va la de ayer\n')


def recorte(network, days):
    return f'- {network}: lo que publica hoy es un recorte (le falta: {days}); se usa su copia guardada del GTFS\n'


CAIDA = '- villavesas: no responde ni la fuente ni su respaldo; se usa su copia guardada del GTFS\n'
CAMBIO = '- Errenteria+: desaparecen 2 líneas (U1, U2)\n'
NUEVE = ('lejoan', 'errenteria', 'oiartzun', 'hernani', 'zarautz', 'eibar', 'arrasate', 'etxebarri', 'bermeo')
RECORTADAS = ('errenteria', 'oiartzun', 'hernani', 'zarautz')
# El del 1 de enero de 2027: 22 líneas para decir nueve redes.
ENERO = ''.join(recorte(red, 'lunes, viernes') for red in RECORTADAS) + ''.join(caducada(red) for red in NUEVE)


def decide(text, before=None, networks='todas', finished=True, days=0):
    return avisos.decide(text, before, networks, finished, days)


networks, others = avisos.read(ENERO)
check('las 22 líneas del 1 de enero son nueve redes en un grupo',
      len(ENERO.splitlines()) == 22 and networks == dict.fromkeys(NUEVE, 'sin-horario') and others == [], (networks, others))

action, message, enero = decide(ENERO)
check('sin nada apuntado, avisa: una línea con las nueve redes',
      action == 'comentar' and message.count('\n') == 1 and message.startswith('**Nuevo**')
      and 'arrasate, bermeo, eibar, errenteria, etxebarri, hernani, lejoan, oiartzun, zarautz' in message, message)

action, message, state = decide(ENERO, enero)
check('la siguiente, igual: no dice nada', action is None and message is None and state == enero, (action, message))

action, message, state = decide(ENERO.replace('lunes, viernes', 'domingo'), enero)
check('que al recorte le falten otros días no es nuevo', action is None, message)

action, message, state = decide(ENERO, enero, days=6)
check('a los seis días sigue callado', action is None, message)
action, message, state = decide(ENERO, enero, days=7)
check('a los siete lo recuerda', action == 'comentar' and message.startswith('**Sigue igual**'), message)
check('sin avisos no hay nada que recordar', decide('', {'redes': {}, 'otros': []}, days=30)[0] is None)

action, message, state = decide(ENERO + CAIDA, enero)
check('una red más: la nueva primero y las otras después',
      action == 'comentar' and message.index('villavesas') < message.index('**Sigue igual**') < message.index('arrasate')
      and state['redes']['villavesas'] == 'caida', message)

sin_hernani = ENERO.replace(recorte('hernani', 'lunes, viernes'), '').replace(caducada('hernani'), '')
action, message, state = decide(sin_hernani, enero)
check('una red publica su horario: avisa de que ya está bien',
      action == 'comentar' and '**Ya está bien**\n- hernani' in message and '**Nuevo**' not in message
      and 'hernani' not in state['redes'], message)

action, message, state = decide('', enero, networks='')
check('sin reconstruir redes, que no salgan no es que estén bien', action is None and state == enero, (action, message))
action, message, state = decide('', enero, networks='bus hernani')
check('con solo unas redes, cuenta las que se han hecho',
      action == 'comentar' and '**Ya está bien**\n- hernani\n' in message and 'bermeo' in message
      and sorted(state['redes']) == sorted(set(NUEVE) - {'hernani'}), message)
check('una copia de una de las fuentes de una red es de esa red',
      avisos.rebuilt('renfe-ld', 'renfe-ld') and avisos.rebuilt('irunbus-hondarribia', 'irunbus')
      and not avisos.rebuilt('bus', 'irunbus') and not avisos.rebuilt('irunbus', 'bus'))

action, message, state = decide('- No se pudo reconstruir dbus: va la de ayer\n')
check('una red que no se construye sin que falle su fichero va aparte', state['redes'] == {'dbus': 'sin-base'}, message)
action, message, state = decide('- No se pudo reconstruir hernani: va la de ayer\n', enero, networks='hernani')
check('y si antes era por el fichero, es nuevo',
      action == 'comentar' and message.startswith('**Nuevo**') and '**Ya está bien**' not in message, message)
check('un recorte con copia buena no es una red sin horario',
      avisos.read(recorte('oiartzun', 'lunes'))[0] == {'oiartzun': 'recorte'})

action, message, con_cambio = decide(ENERO + CAMBIO, enero)
check('un cambio grande de una red sale tal cual', action == 'comentar' and 'desaparecen 2 líneas (U1, U2)' in message, message)
action, message, state = decide(ENERO, con_cambio)
check('cuando deja de salir, se corrige sin avisar', action == 'corregir' and message is None and state == enero, (action, state))
check('y si vuelve, es nuevo otra vez', decide(ENERO + CAMBIO, state)[0] == 'comentar')
check('con la ejecución a medias no se da por pasado',
      decide(ENERO, con_cambio, finished=False)[::2] == (None, con_cambio))
action, message, state = decide(ENERO + CAMBIO.replace('U1, U2', 'U3, U4'), con_cambio)
check('otro cambio parecido es nuevo', action == 'comentar' and 'U3, U4' in message, message)

plan = '- El planificador desplegado es de hace {} días\n'
state = decide(plan.format(3))[2]
check('que pasen los días no es nuevo', decide(plan.format(4), state)[0] is None)

mark = avisos.mark(con_cambio)
check('lo apuntado se lee igual', avisos.recorded('Texto\n\n' + mark) == con_cambio, mark)
check('sin nada apuntado, o roto, es como no saber',
      avisos.recorded('Ejecución: …') is None and avisos.recorded(None) is None
      and avisos.recorded('<!-- avisos: {roto} -->') is None and avisos.recorded('<!-- avisos: {"redes": 1} -->') is None)

# Los textos que se reconocen salen de otros ficheros: si cambian allí, aquí dejarían de agruparse.
with open(ROOT + 'scripts/build/download.php', encoding='utf-8') as file:
    download = file.read()
with open(ROOT + '../.github/workflows/rebuild-schedule.yml', encoding='utf-8') as file:
    workflow = file.read()
for group, sentence in {
    'roto': 'lo que publica hoy no sirve (vacío, caducado o roto);',
    'caida': 'no responde ni la fuente ni su respaldo;',
    'recorte': 'lo que publica hoy es un recorte (le falta: ',
}.items():
    check(f'«{sentence}» sigue en download.php y se reconoce',
          f'AVISO: $sSavedName: {sentence}' in download and avisos.read(f'- bus: {sentence}')[0] == {'bus': group})
check('«No se pudo reconstruir» sigue en el flujo', 'echo "- No se pudo reconstruir $network: va la de ayer"' in workflow)


# El camino entero, con un gh de mentira.
def run(text, issues, comments, **env):
    calls = []

    def fake(path, method='GET', body=None, query=None):
        if method != 'GET':
            calls.append((method, path, body))
            return ''
        rows = issues
        if 'comments' in path:
            rows = comments
        return ''.join(json.dumps(row) + '\n' for row in rows)

    avisos.gh = fake
    path = os.path.join(os.environ.get('TMPDIR', '/tmp'), f'avisos-{os.getpid()}.md')
    with open(path, 'w', encoding='utf-8') as file:
        file.write(text)
    os.environ.update({'GITHUB_REPOSITORY': 'x/y', 'EJECUCION': 'https://ejecucion', 'REDES': 'todas', 'TERMINADA': 'true'}, **env)
    sys.argv = ['avisos', path]
    stdout, sys.stdout = sys.stdout, open(os.devnull, 'w', encoding='utf-8')
    try:
        avisos.main()
    finally:
        sys.stdout.close()
        sys.stdout = stdout
        os.remove(path)
    return calls


AHORA = avisos.datetime.datetime.now(avisos.datetime.timezone.utc).strftime('%Y-%m-%dT%H:%M:%SZ')
VIEJA = [242, avisos.BOT, '2026-12-22T09:09:08Z', 'Ejecución: sin nada apuntado']
calls = run(ENERO, [], [])
check('sin incidencia abierta, abre una', len(calls) == 1 and calls[0][:2] == ('POST', 'repos/x/y/issues')
      and calls[0][2]['title'] == avisos.TITLE and avisos.recorded(calls[0][2]['body']) == enero, calls)
body = calls[0][2]['body']
check('el texto lleva la ejecución y es corto', body.startswith('Ejecución: https://ejecucion\n')
      and len(re.sub(r'<!--.*-->', '', body).strip().splitlines()) <= 6, body)
calls = run(ENERO, [VIEJA], [[1, avisos.BOT, AHORA, 'de los de antes']])
check('con la incidencia de antes, comenta una vez', [c[:2] for c in calls] == [('POST', 'repos/x/y/issues/242/comments')], calls)
comment = [2, avisos.BOT, AHORA, body]
check('y luego calla', run(ENERO, [VIEJA], [comment]) == [])
check('un comentario de otra persona no cuenta', len(run(ENERO, [VIEJA], [[3, 'alguien', AHORA, body]])) == 1)
con_evento = [4, avisos.BOT, AHORA, 'Hola\n\n' + mark]
calls = run(ENERO, [VIEJA], [comment, con_evento])
check('corregir cambia solo lo apuntado del último comentario',
      [c[:2] for c in calls] == [('PATCH', 'repos/x/y/issues/comments/4')]
      and calls[0][2]['body'] == 'Hola\n\n' + avisos.mark(enero), calls)
check('sin avisos ni nada apuntado, nada', run('', [], []) == [])

finish('avisos-reconstruccion')
