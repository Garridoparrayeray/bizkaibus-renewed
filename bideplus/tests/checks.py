"""El informe que comparten las pruebas de Python: check() dice si cada comprobación está bien (con el detalle solo si
falla) y finish() cierra con el resumen y el código de salida.
"""
import sys

results = []


def check(name, ok, detail=''):
    results.append(bool(ok))
    if ok:
        print('OK  ' + name)
        return
    print('MAL ' + name + ' — ' + str(detail))


def finish(title):
    failed = results.count(False)
    print(f'\nRESULTADO {title}: {len(results) - failed} OK, {failed} MAL')
    sys.exit(int(failed > 0))
