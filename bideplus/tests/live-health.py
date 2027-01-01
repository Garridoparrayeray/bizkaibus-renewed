"""Las reglas de .github/scripts/live-health.py (retrasos, feeds vacíos, caducidad y cron).

Uso: python tests/live-health.py
"""
import importlib.util
import os
import sys

from checks import check, finish

sys.dont_write_bytecode = True
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__))) + '/'
spec = importlib.util.spec_from_file_location('live_health', ROOT + '../.github/scripts/live-health.py')
live_health = importlib.util.module_from_spec(spec)
spec.loader.exec_module(live_health)


def report(**changes):
    base = {
        'ok': True, 'scheduled': 10, 'live': 11, 'compared': 12, 'offOperator': 0,
        'delayMinutes': {'median': 45, 'p95': 70, 'max': 70},
    }
    base.update(changes)
    return base


errors, notices, summary = live_health.check(report())
check('retrasos grandes que son los del operador (diez comparadas, ninguna fuera): aviso, no error',
      errors == [] and len(notices) == 1 and 'operador' in notices[0], (errors, notices))

errors, notices, summary = live_health.check(report(offOperator=5))
check('retrasos grandes y más del 15 % fuera de la hora del operador: error', len(errors) == 2, errors)

errors, notices, summary = live_health.check(report(compared=6))
check('retrasos grandes con pocas comparadas: error, no se sabe de quién son',
      len(errors) == 1 and 'no creíbles' in errors[0], errors)

errors, notices, summary = live_health.check(report(live=5, compared=4, delayMinutes={'median': 3, 'p95': 94, 'max': 94}))
check('de noche, un tren muy tarde entre cinco, con la hora del operador: aviso, no error',
      errors == [] and len(notices) == 1 and '94' in notices[0], (errors, notices))

errors, notices, summary = live_health.check(report(live=5, compared=4, offOperator=1, delayMinutes={'median': 3, 'p95': 94, 'max': 94}))
check('lo mismo con una llegada que no es la del operador: error', len(errors) == 1 and 'no creíbles' in errors[0], errors)

errors, notices, summary = live_health.check(report(live=40, compared=4, delayMinutes={'median': 3, 'p95': 94, 'max': 120}))
check('con cuarenta viajes, el percentil 95 ya no es uno solo: error', len(errors) == 1 and 'no creíbles' in errors[0], errors)

errors, notices, summary = live_health.check(report(compared=0, operatorDelays=True))
check('retrasos grandes en una red de larga distancia (sin comparadas, pero del operador): aviso, no error',
      errors == [] and len(notices) == 1 and 'operador' in notices[0], (errors, notices))

errors, notices, summary = live_health.check(report(delayMinutes={'median': 2, 'p95': 9, 'max': 12}))
check('retrasos normales: ni error ni aviso', errors == [] and notices == [], (errors, notices))

errors, notices, summary = live_health.check(report(live=2))
check('con pocos trenes en directo no se miran los retrasos', errors == [] and notices == [], (errors, notices))

empty = {'ok': False, 'oftenEmpty': True, 'scheduled': 60, 'vehicles': 0}
errors, notices, summary = live_health.check(dict(empty, lastFullSeconds=25 * 3600))
check('a menudo vacío, con servicio y más de 24 h sin venir lleno: error',
      len(errors) == 1 and '24 h' in errors[0], errors)
errors, notices, summary = live_health.check(dict(empty, lastFullSeconds=None))
check('sin marca de lleno en el almacén (el primer día tras desplegar): no se sabe, aviso',
      errors == [] and len(notices) == 1, (errors, notices))
strike = {'today': True, 'cause': 'strike'}
errors, notices, summary = live_health.check({'ok': False, 'scheduled': 40, 'reducedService': strike})
check('feed vacío con huelga o servicio reducido hoy: aviso, no error', errors == [] and len(notices) == 1,
      (errors, notices))
normal = {'today': False}
errors, notices, summary = live_health.check({'ok': False, 'scheduled': 40, 'reducedService': normal})
check('feed vacío con servicio normal: error', len(errors) == 1, errors)
errors, notices, summary = live_health.check(dict(empty, lastFullSeconds=3600))
check('vacío desde hace una hora: aviso', errors == [] and len(notices) == 1, (errors, notices))
errors, notices, summary = live_health.check(dict(empty, lastFullSeconds=25 * 3600, scheduled=1))
check('de noche, sin servicio, no es error aunque lleve días vacío', errors == [], errors)
errors, notices, summary = live_health.check(empty)
check('sin la marca (red sin motor), a menudo vacío sigue siendo aviso',
      errors == [] and len(notices) == 1, (errors, notices))

errors, notices, summary = live_health.check({'noLive': True, 'publishedUntil': '2000-01-01'})
check('horario publicado caducado (también sin directo): aviso, no error',
      errors == [] and len(notices) == 1 and 'caducó' in notices[0], (errors, notices))
errors, notices, summary = live_health.check({'ok': False, 'scheduled': 40, 'publishedUntil': '2000-01-01'})
check('caducado y con el feed vacío: el feed sigue siendo error', len(errors) == 1 and 'vacío' in errors[0], errors)
errors, notices, summary = live_health.check({'noLive': True, 'publishedUntil': '2999-01-01'})
check('horario publicado vigente: bien', errors == [] and notices == [], (errors, notices))

# Tres redes: una bien, una que vuelve a la segunda y una que sigue caída.
asked = []
waits = []


def fake_status(base, network, attempt=1):
    asked.append((network, attempt))
    if network == 'bien' or (network == 'vuelve' and attempt == 2):
        return {'noLive': True, 'publishedUntil': '2999-01-01'}
    return {'ok': False, 'scheduled': 40}


live_health.status = fake_status
live_health.time.sleep = waits.append
reports, results = live_health.look('', ['caida', 'bien', 'vuelve'])
check('las redes con error se vuelven a mirar con una sola espera, y solo ellas',
      waits == [live_health.RETRY_SECONDS] and asked[3:] == [('caida', 2), ('vuelve', 2)], (waits, asked))
check('la que vuelve queda bien, la caída con su error, y en el orden pedido',
      list(results) == ['caida', 'bien', 'vuelve'] and len(results['caida'][0]) == 1 and results['vuelve'][0] == [], results)
waits.clear()
live_health.look('', ['bien'])
check('sin errores no se espera', waits == [], waits)

check('cron con su latido de hace 12 min (cada 10): bien',
      live_health.cron_silent({'cronSeconds': 720, 'cronEverySeconds': 600}) is None)
check('cron callado 21 min: error',
      'no llama' in (live_health.cron_silent({'cronSeconds': 1260, 'cronEverySeconds': 600}) or ''))
no_beat = {'cronSeconds': None, 'cronEverySeconds': 600}
check('cron sin ningún latido en el almacén (la primera vez): aviso, no error',
      live_health.cron_silent(no_beat) is None and live_health.cron_unknown(no_beat) is not None)
check('cron con latido: sin aviso', live_health.cron_unknown({'cronSeconds': 30, 'cronEverySeconds': 600}) is None)
check('sin almacén no se sabe: nada', live_health.cron_silent({'ok': True}) is None)

finish('live-health')
