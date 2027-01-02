"""Vigila el directo de cada red en producción con /api/status y falla si algo no cuadra.

Uso: python3 live-health.py <url base> <red> [<red>...]
Errores (el flujo sale en rojo y GitHub avisa por correo):
- el feed de una red con directo no responde o viene vacío (salvo las que lo publican vacío a ratos aunque haya
  servicio: «live_often_empty» en su ficha de api/Networks, que /api/status devuelve como «oftenEmpty»);
- una red que se empareja por viaje no encuentra ningún viaje del feed en su horario;
- los retrasos que se enseñan no son creíbles: mediana de más de 30 min o percentil 95 de más de 60 (si lo que se
  enseña es lo que publica el operador, con diez o más llegadas comparadas y ninguna fuera de su hora, el retraso es
  suyo y sale tal cual: aviso, no error);
- lo que se enseña no es lo que publica el operador: de las llegadas con hora suya por venir («compared»), más del
  15 % se apartan dos minutos o más de esa hora («offOperator»).
Los dos primeros, solo si según el horario van en marcha al menos MIN_SCHEDULED viajes de la red («scheduled» de
/api/status; sin él, de 00:30 a 06:00 no cuentan): de noche o con un feed compartido (Euskotren publica uno para sus
trenes y los dos tranvías), que no haya nada de la red es lo normal. Una red «oftenEmpty» vacía y con servicio es error
si lleva más de MAX_EMPTY_HOURS sin venir llena («lastFullSeconds», que apunta el cron en el almacén; sin marca, no
se sabe). Con huelga o servicio reducido hoy («reducedService»), un feed vacío es aviso.
También es error el cron externo de cada minuto callado más de MAX_CRON_SILENCE_SECONDS después del latido que toca
(«cronSeconds» y «cronEverySeconds»; sin ningún latido, aviso).
Avisos (en el resumen, sin fallar): el horario publicado de una red ya caducado («publishedUntil»; puede durar días,
hasta que el operador publique, y lo lleva la reconstrucción: su tabla «Horario publicado de cada red» y la incidencia
de avisos), el feed copia el horario o sus horas contradicen al GPS (ya se tratan solos), o trae
vehículos sin hora de hoy (de 23:58 a 05:00 el de Bizkaibus repite los de antes de medianoche: la app usa el horario).
Las redes con error se vuelven a mirar al minuto: un feed que viene vacío en una sola lectura no es un fallo. Todas
juntas y con una sola espera: con una por red, nueve a la vez pasaban del tope del flujo y se cortaba sin decir nada.
"""
import datetime
import json
import os
import sys
import time
import urllib.error
import urllib.request
from zoneinfo import ZoneInfo

MIN_LIVE = 5
MIN_SCHEDULED = 3
MAX_MEDIAN_MINUTES = 30
MAX_P95_MINUTES = 60
MIN_LIVE_FOR_P95 = 20
MIN_COMPARED = 10
MAX_OFF_OPERATOR_SHARE = 0.15
RETRY_SECONDS = 60
MAX_EMPTY_HOURS = 24
MAX_CRON_SILENCE_SECONDS = 10 * 60
# Con www en casa, detrás de Cloudflare, la comprobación de integridad del navegador corta con un 403 (error 1010) el
# agente por defecto de urllib («Python-urllib/3.x»): va con uno propio.
USER_AGENT = 'BidePlus-vigilancia/1 (+https://www.bideplus.eus)'


def today():
    return datetime.datetime.now(datetime.timezone.utc).astimezone(ZoneInfo('Europe/Madrid')).date().isoformat()


def night():
    now = datetime.datetime.now(datetime.timezone.utc).astimezone(ZoneInfo('Europe/Madrid'))
    minutes = now.hour * 60 + now.minute
    return 30 <= minutes < 6 * 60


def status(base, network, attempt=1):
    try:
        request = urllib.request.Request(f'{base}/api/status?red={network}&intento={attempt}',
                                         headers={'User-Agent': USER_AGENT})
        with urllib.request.urlopen(request, timeout=60) as response:
            return json.load(response)
    except urllib.error.HTTPError as error:
        if error.code == 404:
            try:
                return {'noLive': True, 'publishedUntil': json.load(error).get('publishedUntil')}
            except ValueError:
                return {'noLive': True}
        return {'error': f'HTTP {error.code}'}
    except Exception as error:
        return {'error': str(error)}


def little_scheduled(report):
    scheduled = report.get('scheduled')
    if scheduled is None:
        return night()
    return scheduled < MIN_SCHEDULED


def empty_too_long(report):
    # Sin la clave (red sin motor o sin almacén) o sin marca en el almacén (el primer día tras desplegar), no se sabe.
    last = report.get('lastFullSeconds')
    if last is None:
        return False
    return last > MAX_EMPTY_HOURS * 3600


def reduced_service(report):
    # Huelga o servicio reducido hoy (ReducedService en /api/status): un feed vacío puede ser lo normal.
    return bool((report.get('reducedService') or {}).get('today'))


def cron_silent(report):
    # El cron escribe su latido cada cronEverySeconds: entre dos latidos es normal no saber de él.
    if not report or 'cronSeconds' not in report:
        return None
    age = report['cronSeconds']
    if age is None:
        return None
    if age > report.get('cronEverySeconds', 0) + MAX_CRON_SILENCE_SECONDS:
        return f'el cron externo de cada minuto no llama desde hace {age // 60} min'
    return None


def cron_unknown(report):
    # Sin ningún latido en el almacén (la primera vez tras desplegar, o tras vaciarlo) no se sabe: aviso.
    if report and 'cronSeconds' in report and report['cronSeconds'] is None:
        return 'el cron externo de cada minuto aún no ha dejado ningún latido en el almacén'
    return None


def feed_empty(report, errors, notices):
    """El feed no responde o viene vacío: un fallo, salvo que ese día o en esa red sea lo normal."""
    if not report.get('error') and report.get('ok'):
        return
    message = f"el feed no responde o viene vacío ({report.get('error') or 'sin datos'})"
    if reduced_service(report):
        notices.append(message + '; hoy hay huelga o servicio reducido')
    elif report.get('oftenEmpty') and not little_scheduled(report) and empty_too_long(report):
        errors.append(message + f', y con servicio lleva más de {MAX_EMPTY_HOURS} h sin venir lleno')
    elif report.get('oftenEmpty') or little_scheduled(report):
        notices.append(message)
    else:
        errors.append(message)


def feed_unusable(report, errors, notices):
    """El feed trae datos, pero no se casan con el horario o no dicen nada nuevo."""
    if report.get('matching') == 'stops' and report.get('feedTrips'):
        message = 'ningún viaje del feed está en el horario: se empareja por paradas y hora'
        if little_scheduled(report):
            notices.append(message)
        else:
            errors.append(message)
    if report.get('trainSource') == 'siri-arrivals':
        notices.append('el GTFS-Realtime no trae trenes: salen del SIRI, que va un par de minutos por detrás')
    if report.get('copiesSchedule'):
        notices.append('el feed copia el horario: sale con el horario')
    if report.get('contradictsVehicles'):
        notices.append('las horas del feed contradicen al GPS: manda el GPS')
    if report.get('vehicles') and report.get('fresh', report.get('withTime')) == 0:
        notices.append('el feed repite datos sin hora de hoy: sale con el horario')


def delays_not_credible(report, errors, notices):
    """Los retrasos que se enseñan: ni disparatados ni distintos de la hora que publica el operador."""
    delays = report.get('delayMinutes')
    compared = report.get('compared', 0)
    off_operator = report.get('offOperator', 0)
    enough = compared >= MIN_COMPARED
    off_too_often = enough and off_operator / compared > MAX_OFF_OPERATOR_SHARE
    # Larga distancia (operatorDelays): se retrasa horas de verdad y no lleva tope, el retraso es el del operador.
    shows_operator_times = (enough and not off_too_often) or bool(report.get('operatorDelays'))
    # Con pocos viajes, el percentil 95 es el que más tarde va: uno solo (un tren de SNCF con 94 min, de noche) no es un
    # fallo si la mediana es normal y ninguna llegada se aparta de la hora del operador.
    if delays and 0 < compared and off_operator == 0 and report.get('live', 0) < MIN_LIVE_FOR_P95:
        shows_operator_times = shows_operator_times or delays['median'] <= MAX_MEDIAN_MINUTES
    if delays and report.get('live', 0) >= MIN_LIVE:
        if delays['median'] > MAX_MEDIAN_MINUTES or delays['p95'] > MAX_P95_MINUTES:
            figures = f"mediana {delays['median']} min, p95 {delays['p95']} min"
            if shows_operator_times:
                notices.append(f'retrasos grandes: {figures}; son los que publica el operador y salen tal cual')
            else:
                errors.append(f'retrasos no creíbles: {figures}')
    if off_too_often:
        errors.append(f'{off_operator} de {compared} llegadas se apartan de la hora que publica el operador')


def figures_line(report):
    keys = ('scheduled', 'vehicles', 'feedTrips', 'trains', 'matched', 'live', 'compared', 'offOperator')
    figures = [f'{key} {report[key]}' for key in keys if key in report]
    delays = report.get('delayMinutes')
    if delays:
        figures.append(f"retraso mediana {delays['median']} · p95 {delays['p95']} · máx {delays['max']} min")
    return ', '.join(figures)


def check(report):
    """Los errores, los avisos y el resumen en cifras de una red (report: lo que da /api/status)."""
    errors = []
    notices = []
    if report is None:
        return errors, notices, 'sin directo'
    until = report.get('publishedUntil')
    if until and until < today():
        notices.append(f'el horario publicado caducó el {until}')
    if report.get('noLive'):
        return errors, notices, f'sin directo, horario hasta {until}'
    feed_empty(report, errors, notices)
    feed_unusable(report, errors, notices)
    delays_not_credible(report, errors, notices)
    return errors, notices, figures_line(report)


def look(base, networks):
    """Lo que da /api/status de cada red y lo que dice check(), mirando otra vez al minuto las que tienen errores."""
    reports = {network: status(base, network) for network in networks}
    results = {network: check(report) for network, report in reports.items()}
    failing = [network for network, (errors, _, _) in results.items() if errors]
    for network in failing:
        print(f'{network}: ' + '; '.join(results[network][0]) + f'; se vuelve a mirar en {RETRY_SECONDS} s')
    if failing:
        time.sleep(RETRY_SECONDS)
    for network in failing:
        results[network] = check(status(base, network, 2))
    return reports, results


def main():
    base = sys.argv[1].rstrip('/')
    lines = ['### Directo de cada red', '', '| Red | Estado | Datos |', '| --- | --- | --- |']
    failed = False
    cron_checked = False
    reports, results = look(base, sys.argv[2:])
    for network, (errors, notices, summary) in results.items():
        report = reports[network]
        if not cron_checked and report and 'cronSeconds' in report:
            cron_checked = True
            silent = cron_silent(report)
            unknown = cron_unknown(report)
            lines.append(f'| cron | {silent or unknown or "bien"} | latido hace {report["cronSeconds"]} s |')
            if silent:
                failed = True
                print(f'::error::{silent}')
            if unknown:
                print(f'::notice::{unknown}')
        state = 'bien'
        if notices:
            state = 'aviso: ' + '; '.join(notices)
        if errors:
            state = 'ERROR: ' + '; '.join(errors)
            failed = True
            print(f'::error::{network}: ' + '; '.join(errors))
        for notice in notices:
            print(f'::notice::{network}: {notice}')
        lines.append(f'| {network} | {state} | {summary} |')
        print(f'{network}: {state} | {summary}')
    summary_file = os.environ.get('GITHUB_STEP_SUMMARY')
    if summary_file:
        with open(summary_file, 'a', encoding='utf-8') as out:
            out.write('\n'.join(lines) + '\n')
    if failed:
        sys.exit(1)


if __name__ == '__main__':
    main()
