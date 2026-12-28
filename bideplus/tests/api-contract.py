"""Contrato de la API: los campos y tipos que usa el frontend (js/app/) en cada respuesta.

api-smoke.py comprueba que las rutas responden; esta prueba comprueba que la forma del JSON
no cambia sin querer. Se pueden añadir campos nuevos; quitar o cambiar de tipo uno de estos rompe la app.
"""
import datetime
import json
import os
import subprocess
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

BASE = os.environ.get('BASE_URL', 'http://localhost:8011').rstrip('/')
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PHP = os.environ.get('PHP_PATH', 'php')
fails = []
warnings = []
checked = 0

ID = (int, str)
NUM = (int, float)
HM = re.compile(r'^\d{2}:\d{2}$')
DATE = re.compile(r'^\d{4}-\d{2}-\d{2}$')
STATUS = {'scheduled', 'estimated', 'likely_departed', 'live', 'departed', 'finished', 'cancelled'}


def opt(*schema):
    if len(schema) == 1:
        return ('opt', schema[0])
    return ('opt', schema)


LINE = {'id': ID, 'code': str, 'name': str}
# Servicio reducido de la red (huelga, servicios mínimos): hoy, los días (AAAA-MM-DD), de dónde sale y el aviso.
REDUCED = {'today': bool, 'days': ['date'], 'sources': [str], 'alert': opt(str), 'cause': opt(str), 'lines': opt([ID]), 'lineCodes': opt([str])}
STOP_REF = {'id': ID, 'name': str, 'lat': NUM, 'lon': NUM}
# Una salida o un paso a demanda (pickup_type 2 o 3 del GTFS): a quién avisar y, con su regla, cuándo y cómo.
ON_DEMAND = {'pickup': str, 'bookingType': opt(int), 'lastDay': opt(int), 'lastTime': opt('hm'), 'noticeMinutes': opt(int),
             'phone': opt(str), 'url': opt(str), 'message': opt(str)}

SCHEMAS = {
    'search': {'stops': [{'id': ID, 'name': str, 'area': str, 'lat': NUM, 'lon': NUM, 'hint': opt(str), 'towards': opt(str)}], 'lines': [LINE]},
    # terminusOnly: en la parada solo terminan viajes; dropOffOnly: siguen, pero no se puede subir; departureStop, en los
    # dos casos, la más cercana donde se cogen sus líneas (o null).
    # oldId: el id con que se pidió, si es uno viejo de una parada que el operador ha renumerado (si no, null).
    'stop': {'id': ID, 'name': str, 'lat': NUM, 'lon': NUM, 'lines': [LINE], 'terminusOnly': bool, 'dropOffOnly': bool,
             'departureStop': opt({'id': ID, 'name': str, 'distanceM': NUM, 'lineCodes': [str]}), 'oldId': opt(ID)},
    'departures': {
        'stop': {'id': ID, 'name': str, 'oldId': opt(ID)},
        'departures': [{
            'lineId': ID, 'lineCode': str, 'lineName': str, 'headsign': opt(str), 'tripKey': str, 'unscheduled': bool,
            'scheduledTime': 'hm', 'etaMinutes': int, 'etaAt': int, 'status': 'status', 'delayMinutes': opt(int),
            'tomorrow': bool, 'nextDay': bool, 'passedTime': opt('hm'), 'reason': opt(str), 'onDemand': opt(ON_DEMAND),
        }],
        'attribution': str,
    },
    'lines': {'lines': [LINE]},
    'line': {'id': ID, 'code': str, 'name': str, 'patterns': [{'id': ID, 'headsign': opt(str)}]},
    'timetable': {
        'line': LINE, 'date': str,
        'entries': [{'tripKey': str, 'departure': 'hm', 'headsign': opt(str), 'status': 'status', 'delayMinutes': opt(int), 'reason': opt(str)}],
        'beyondPublished': bool,
        'beforePublished': bool,
    },
    'trip': {'lineCode': str, 'lineName': str, 'headsign': opt(str),
             'stops': [{'stopId': ID, 'name': str, 'scheduledTime': 'hm', 'isTarget': bool, 'onDemand': opt(ON_DEMAND)}]},
    'vehicle': {'lineCode': str, 'lineName': str, 'headsign': opt(str), 'status': 'status', 'vehicleRef': opt(str),
                'delayMinutes': opt(int),
                'stops': [{'stopId': ID, 'name': str, 'scheduledTime': 'hm', 'etaMinutes': opt(int), 'etaAt': opt(int), 'isPast': bool, 'isCurrent': bool,
                           'onDemand': opt(ON_DEMAND)}]},
    'plannerLive': {'day': int, 'generated': int,
                    'updates': [{'network': str, 'trip': str, 'day': int, 'delay': int, 'cancelled': bool}],
                    'extras': [{'network': str, 'line': str, 'trip': str, 'headsign': str, 'day': int,
                                'stops': [{'stop': str, 'arrive': int, 'depart': int}]}]},
    'route': {'line': LINE, 'patterns': [{'id': ID, 'headsign': opt(str), 'stops': [STOP_REF]}]},
    'alerts': {'alerts': ['alert'], 'reducedService': REDUCED},
    'reduced': REDUCED,
    'netStatus': {'network': str, 'ok': bool, 'oftenEmpty': bool, 'operatorDelays': bool, 'reducedService': REDUCED,
                  'publishedUntil': opt('date')},
    'noLiveStatus': {'error': str, 'publishedUntil': opt('date')},
    'nearby': {'stops': [{'id': ID, 'name': str, 'lat': NUM, 'lon': NUM, 'distanceM': NUM,
                          'next': opt({'lineCode': str, 'headsign': opt(str), 'etaMinutes': int, 'scheduledTime': 'hm'})}]},
    'error': {'error': str},
}


def check(value, schema, path, where):
    global checked
    checked += 1
    if isinstance(schema, tuple) and len(schema) == 2 and schema[0] == 'opt':
        if value is None:
            return
        schema = schema[1]
    if schema == 'hm':
        if not isinstance(value, str) or not HM.match(value):
            fails.append(f'{where} {path}: hora HH:MM esperada, llegó {value!r}')
        return
    if schema == 'alert':
        check_alert(value, path, where)
        return
    if schema == 'date':
        if not isinstance(value, str) or not DATE.match(value):
            fails.append(f'{where} {path}: fecha AAAA-MM-DD esperada, llegó {value!r}')
        return
    if schema == 'status':
        if value not in STATUS:
            fails.append(f'{where} {path}: estado desconocido {value!r} (la app conoce {sorted(STATUS)})')
        return
    if isinstance(schema, dict):
        if not isinstance(value, dict):
            fails.append(f'{where} {path}: objeto esperado, llegó {type(value).__name__}')
            return
        for key, sub in schema.items():
            if key not in value:
                fails.append(f'{where} {path}.{key}: falta el campo')
                continue
            check(value[key], sub, f'{path}.{key}', where)
        return
    if isinstance(schema, list):
        if not isinstance(value, list):
            fails.append(f'{where} {path}: lista esperada, llegó {type(value).__name__}')
            return
        for i, item in enumerate(value[:25]):
            check(item, schema[0], f'{path}[{i}]', where)
        return
    types = (schema,)
    if isinstance(schema, tuple):
        types = schema
    if isinstance(value, bool) and bool not in types:
        fails.append(f'{where} {path}: {types} esperado, llegó bool')
    elif not isinstance(value, types):
        fails.append(f'{where} {path}: {"/".join(t.__name__ for t in types)} esperado, llegó {type(value).__name__} {value!r:.40}')


def check_alert(alert, path, where):
    """Cada operador publica los avisos con su forma; esto es lo que lee la app de cada uno.

    - Metro, Euskotren y tranvías: muestran `summary || title` (Metro mezcla su CMS, con
      `summary`, y su SIRI, con `title`) y la descripción si la hay.
    - Bizkaibus: además filtra por línea con `lineRefs`, que tiene que ser una lista.
    - Renfe: `summary`, `description` y `scope` (estación o línea).
    """
    if not isinstance(alert, dict):
        fails.append(f'{where} {path}: objeto esperado, llegó {type(alert).__name__}')
        return
    if not isinstance(alert.get('summary'), str) and not isinstance(alert.get('title'), str):
        fails.append(f'{where} {path}: falta el texto del aviso (ni summary ni title)')
    for key in ('summary', 'title', 'description', 'startTime', 'endTime', 'scope'):
        if alert.get(key) is not None and not isinstance(alert[key], str):
            fails.append(f'{where} {path}.{key}: str esperado, llegó {type(alert[key]).__name__}')
    if where == 'bus' or 'lineRefs' in alert:
        refs = alert.get('lineRefs')
        if not isinstance(refs, list) or not all(isinstance(r, (str, int)) for r in refs):
            fails.append(f'{where} {path}.lineRefs: lista de líneas esperada, llegó {refs!r:.60}')
    if where == 'renfe' and alert.get('scope') not in ('stop', 'line', 'network', None):
        fails.append(f"{where} {path}.scope: valor desconocido {alert.get('scope')!r}")


def get(path, schema, where, expect=200):
    try:
        with urllib.request.urlopen(BASE + path, timeout=60) as r:
            code, body = r.status, r.read().decode('utf-8')
    except urllib.error.HTTPError as e:
        code, body = e.code, e.read().decode('utf-8')
    except Exception as e:
        fails.append(f'{where} {path}: {e}')
        return None
    if code != expect:
        fails.append(f'{where} {path}: esperaba {expect}, dio {code}')
        return None
    try:
        data = json.loads(body)
    except ValueError:
        fails.append(f'{where} {path}: respuesta no JSON')
        return None
    check(data, SCHEMAS[schema], schema, where)
    return data


# Una muestra de cada red (tests/network-samples.php): una red nueva entra sola.
NETS = json.loads(subprocess.check_output([PHP, os.path.join(ROOT, 'tests/network-samples.php')], text=True))


def net(path, suffix):
    if not suffix:
        return path
    separator = '?'
    if '?' in path:
        separator = '&'
    return path + separator + suffix


def enc(value):
    return urllib.parse.quote(str(value), safe=':')


today = datetime.date.today().isoformat()

try:
    from zoneinfo import ZoneInfo
    madrid_hour = datetime.datetime.now(ZoneInfo('Europe/Madrid')).hour
except Exception:
    madrid_hour = (datetime.datetime.now(datetime.timezone.utc).hour + 1) % 24
# Las próximas salidas miran 4 h por delante: de noche una red pequeña puede no tener ninguna.
quiet_hours = madrid_hour < 8 or madrid_hour >= 21
# Un tramo por parada vista para el directo del planificador: «red|parada|línea|hora|viaje».
planner_legs = []
for name, cfg in NETS.items():
    q, s, lat, lon = cfg['q'], cfg['suffix'], cfg['lat'], cfg['lon']
    before = len(fails)
    departures_seen = 0
    entries_seen = 0
    beyond_published = False
    res = get(net('/api/search?q=' + q, s), 'search', name) or {}
    get(net('/api/lines', s), 'lines', name)
    get(net('/api/alerts', s), 'alerts', name)
    get(net('/api/reduced', s), 'reduced', name)
    if cfg.get('live'):
        get(net('/api/status', s), 'netStatus', name)
    else:
        get(net('/api/status', s), 'noLiveStatus', name, expect=404)
    get(net(f'/api/nearby?lat={lat}&lon={lon}&limit=5', s), 'nearby', name)
    get(net('/api/stops/999999999', s), 'error', name, expect=404)
    get(net('/api/nearby?lat=abc&lon=1', s), 'error', name, expect=422)
    for st in (res.get('stops') or [])[:2]:
        sid = enc(st['id'])
        stop = get(net(f'/api/stops/{sid}', s), 'stop', name) or {}
        dep = get(net(f'/api/stops/{sid}/departures?limit=8', s), 'departures', name) or {}
        departures_seen += len(dep.get('departures') or [])
        for x in (dep.get('departures') or [])[:1]:
            hours, minutes = x['scheduledTime'].split(':')
            parts = (name, st['id'], x['lineCode'], int(hours) * 3600 + int(minutes) * 60, x['tripKey'])
            planner_legs.append('|'.join(urllib.parse.quote(str(part), safe='') for part in parts))
        if not dep.get('platforms'):
            # En los trenes, la que ya debería haber pasado y no está en el feed va al final («Sin datos del tren»).
            etas = [x['etaAt'] for x in dep.get('departures') or [] if x.get('status') != 'likely_departed']
            if etas != sorted(etas):
                fails.append(f'{name} {sid}: las salidas no vienen ordenadas por hora de llegada prevista')
        # Hoy ya no sale ninguna más: las de mañana, detrás de las de hoy y con su horario, sin el directo de hoy. Con
        # andenes, en cada andén (la noche de Nochebuena, Euskotren enlaza las de hoy y las de mañana en los dos).
        # La que probablemente ya pasó va al final siempre: pasado el último bus del día, también detrás de las de mañana.
        by_platform = {}
        for x in dep.get('departures') or []:
            if x.get('status') != 'likely_departed':
                by_platform.setdefault(x.get('platformId'), []).append(bool(x.get('tomorrow')))
        if any(flags != sorted(flags) for flags in by_platform.values()):
            fails.append(f'{name} {sid}: una salida de mañana delante de una de hoy')
        for x in dep.get('departures') or []:
            if (x.get('tomorrow') or x.get('nextDay')) and x['status'] != 'scheduled':
                fails.append(f"{name} {sid}: una salida de mañana con el estado de hoy ({x['status']})")
        # Las 3 primeras líneas, y más hasta dar con una que salga hoy (en fin de semana no circulan todas).
        for index, line in enumerate(stop.get('lines') or []):
            if index >= 3 and entries_seen > 0:
                break
            lid = enc(line['id'])
            get(net(f'/api/lines/{lid}', s), 'line', name)
            get(net(f'/api/lines/{lid}/route', s), 'route', name)
            tt = get(net(f'/api/lines/{lid}/timetable?date={cfg.get("serviceDate", today)}&hourFrom=00:00&hourTo=23:59&stopId={sid}', s), 'timetable', name) or {}
            entries_seen += len(tt.get('entries') or [])
            if tt.get('beyondPublished'):
                beyond_published = True
            for entry in (tt.get('entries') or [])[:1]:
                trip = enc(entry['tripKey'])
                for path_, schema_ in ((f'/api/trips/{trip}?stopId={sid}', 'trip'), (f'/api/vehicles/{trip}', 'vehicle')):
                    d_ = get(net(path_, s), schema_, name)
                    # Sin datos en vivo no se afirma que el bus ya salió (solo «scheduled», o «finished» si el viaje terminó).
                    if d_ and d_.get('status') == 'departed':
                        fails.append(f"{name} {path_}: el viaje dice 'departed' pero la ficha del viaje no puede afirmar que el bus salió")
    if entries_seen == 0 and not beyond_published:
        # En una red opcional es un aviso: su base puede estar caducada sin que eso frene el despliegue de las demás.
        message = f'{name}: ningún horario de su día con servicio tiene salidas (una lista vacía no comprueba nada)'
        if cfg.get('required'):
            fails.append(message)
        else:
            warnings.append(message)
    if departures_seen == 0 and not quiet_hours:
        # Igual en una red opcional: un domingo a última hora sus paradas de muestra pueden no tener salidas.
        message = f'{name}: ninguna parada muestra próximas salidas'
        if cfg.get('required'):
            fails.append(message)
        else:
            warnings.append(message)
    summary = 'OK'
    if len(fails) != before:
        summary = f'{len(fails) - before} fallos'
    print(name, summary)

# El directo del planificador: los tramos vistos (vayan o no en directo) y uno mal escrito.
get('/api/planner/live?legs=' + urllib.parse.quote(','.join(planner_legs[:40]), safe=''), 'plannerLive', 'planificador')
get('/api/planner/live?legs=a%7Cb', 'error', 'planificador', expect=422)

print('planificador', 'OK')

for w in warnings:
    print('AVISO', w)
print(f'RESULTADO contrato: {checked} comprobaciones, {len(fails)} fallos')
for f in fails[:60]:
    print(' -', f)
if fails:
    sys.exit(1)
sys.exit(0)
