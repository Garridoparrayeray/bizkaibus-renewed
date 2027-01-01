"""Lleva los avisos de la reconstrucción a la incidencia abierta «Avisos de la reconstrucción diaria», solo si cambian.

Uso: python3 avisos-reconstruccion.py <avisos.md>
Entorno: GITHUB_REPOSITORY, EJECUCION (la dirección de la ejecución), GH_TOKEN (lo usa gh), REDES (las que se han
reconstruido: «todas», una lista o nada) y TERMINADA («true» si la ejecución ha llegado al final).

Con un comentario por reconstrucción, nueve redes caducadas eran cinco al día de más de veinte líneas, y lo nuevo se
perdía entre lo repetido. Ahora comenta si:
- hay un aviso que no estaba, o una red pasa a otro grupo;
- una red que fallaba ya está bien (solo si hoy se ha reconstruido: si no, no se sabe);
- todo sigue igual, pero el último comentario es de hace REMINDER_DAYS días o más.
Si solo desaparece un aviso suelto, corrige lo apuntado en el último comentario, que no manda correo: si vuelve, es
nuevo.
Lo apuntado va en un comentario HTML al final del texto. Sin él (otra incidencia, o no se ha podido leer), todo es nuevo:
en la duda, avisa.
"""
import datetime
import hashlib
import json
import os
import re
import subprocess
import sys

TITLE = 'Avisos de la reconstrucción diaria'
BOT = 'github-actions[bot]'
REMINDER_DAYS = 7
STATE = re.compile(r'<!-- avisos: (\{.*\}) -->')

# Cada red sale una vez, en el primer grupo que le toca.
GROUPS = {
    'sin-horario': 'Su fichero no sirve o no responde y sigue su último horario bueno',
    'sin-base': 'No se han podido reconstruir y va la base de ayer: mira la ejecución',
    'recorte': 'Publican un recorte y se usa la copia guardada',
    'caida': 'No responden y se usa la copia guardada',
    'roto': 'Su fichero no sirve y se usa la copia guardada',
}
# Lo que dicen scripts/build/download.php y rebuild-schedule.yml de cada red.
SOURCE_LINES = {
    'recorte': re.compile(r'([a-z0-9-]+): lo que publica hoy es un recorte \('),
    'caida': re.compile(r'([a-z0-9-]+): no responde ni la fuente ni su respaldo;'),
    'roto': re.compile(r'([a-z0-9-]+): lo que publica hoy no sirve \('),
}
NOT_BUILT = re.compile(r'No se pudo reconstruir ([a-z0-9-]+): va la de ayer$')


def read(text):
    """Las redes con su grupo y los demás avisos, tal cual y sin repetir."""
    found, not_built, others = {}, set(), []
    for line in text.splitlines():
        line = line.strip().removeprefix('- ').strip()
        if not line:
            continue
        built = NOT_BUILT.match(line)
        if built:
            not_built.add(built.group(1))
            continue
        for group, pattern in SOURCE_LINES.items():
            source = pattern.match(line)
            if source:
                found.setdefault(source.group(1), set()).add(group)
                break
        else:
            if line not in others:
                others.append(line)

    networks = {}
    for network in sorted(set(found) | not_built):
        if network not in not_built:
            networks[network] = next(group for group in SOURCE_LINES if group in found[network])
        elif network in found:
            networks[network] = 'sin-horario'
        else:
            networks[network] = 'sin-base'
    return networks, others


def key(line):
    """La huella de un aviso suelto. Los días que pasan o que quedan cambian solos: no lo hacen nuevo."""
    return hashlib.sha256(re.sub(r'\d+ días', '# días', line).encode()).hexdigest()[:12]


def rebuilt(network, networks):
    """Si la red se ha reconstruido hoy. Una copia guardada puede ser de una de sus fuentes («red-fuente»)."""
    if networks == 'todas':
        return True
    return any(network == name or network.startswith(name + '-') for name in networks.split())


def sections(networks, others):
    lines = []
    for group, title in GROUPS.items():
        names = sorted(network for network, value in networks.items() if value == group)
        if names:
            lines.append(f'- {title}: {", ".join(names)}')
    return lines + [f'- {line}' for line in others]


def decide(text, before, networks_done, finished, days):
    """Qué hacer: («comentar», texto, estado), («corregir», None, estado) o (None, None, estado)."""
    networks, others = read(text)
    old = before or {'redes': {}, 'otros': []}
    missing = [network for network in old['redes'] if network not in networks]
    healed = sorted(network for network in missing if rebuilt(network, networks_done))
    unknown = {network: old['redes'][network] for network in missing if network not in healed}

    new_networks = {network: group for network, group in networks.items() if old['redes'].get(network) != group}
    new_others = [line for line in others if key(line) not in old['otros']]
    same_networks = {network: group for network, group in networks.items() if network not in new_networks} | unknown
    same_others = [line for line in others if line not in new_others]

    keys = {key(line) for line in others}
    if not finished:
        keys |= set(old['otros'])
    state = {'redes': dict(sorted((networks | unknown).items())), 'otros': sorted(keys)}

    reminder = (networks or others) and days >= REMINDER_DAYS
    if not (new_networks or new_others or healed or reminder):
        if before is not None and state != before:
            return 'corregir', None, state
        return None, None, state

    parts = []
    if new_networks or new_others:
        parts.append('**Nuevo**\n' + '\n'.join(sections(new_networks, new_others)))
    if healed:
        parts.append('**Ya está bien**\n- ' + ', '.join(healed))
    if same_networks or same_others:
        parts.append('**Sigue igual**\n' + '\n'.join(sections(same_networks, same_others)))
    return 'comentar', '\n\n'.join(parts), state


def mark(state):
    return f'<!-- avisos: {json.dumps(state, ensure_ascii=False)} -->'


def recorded(body):
    """Lo apuntado en un comentario, o None."""
    found = STATE.search(body or '')
    if not found:
        return None
    try:
        state = json.loads(found.group(1))
    except ValueError:
        return None
    valid = isinstance(state, dict) and isinstance(state.get('redes'), dict) and isinstance(state.get('otros'), list)
    if valid:
        return state
    return None


def gh(path, method='GET', body=None, query=None):
    command = ['gh', 'api', '-X', method, path]
    if query:
        command += ['--paginate', '--jq', query]
    data = None
    if body is not None:
        command += ['--input', '-']
        data = json.dumps(body)
    return subprocess.run(command, input=data, capture_output=True, text=True, check=True).stdout


def last_record(repository):
    """El número de la incidencia abierta y el último texto del bot con algo apuntado: (ruta, fecha, texto)."""
    fields = '[.number, .user.login, .created_at, .body] | @json'
    issues = gh(f'repos/{repository}/issues?state=open&per_page=100',
                query=f'.[] | select(.pull_request | not) | select(.title == "{TITLE}") | {fields}').splitlines()
    if not issues:
        return None, None
    number, author, created, body = json.loads(issues[0])
    texts = [(f'issues/{number}', author, created, body)]
    fields = '[.id, .user.login, .created_at, .body] | @json'
    for line in gh(f'repos/{repository}/issues/{number}/comments?per_page=100', query=f'.[] | {fields}').splitlines():
        comment, author, created, body = json.loads(line)
        texts.append((f'issues/comments/{comment}', author, created, body))
    # Solo lo del bot: en un repositorio público comenta cualquiera.
    texts = [(path, created, body) for path, author, created, body in texts if author == BOT and recorded(body)]
    if texts:
        return number, texts[-1]
    return number, None


def main():
    try:
        with open(sys.argv[1], encoding='utf-8') as file:
            text = file.read()
    except FileNotFoundError:
        text = ''
    repository = os.environ['GITHUB_REPOSITORY']
    number, record = last_record(repository)
    before, days = None, 0
    if record:
        path, created, body = record
        before = recorded(body)
        days = (datetime.datetime.now(datetime.timezone.utc) - datetime.datetime.fromisoformat(created)).days

    action, message, state = decide(text, before, os.environ.get('REDES', '').strip(),
                                    os.environ.get('TERMINADA') == 'true', days)
    if action == 'corregir':
        gh(f'repos/{repository}/{path}', 'PATCH', {'body': STATE.sub(lambda _: mark(state), body)})
        print('Nada nuevo; corregido lo apuntado en el último comentario')
    elif action == 'comentar':
        run = os.environ.get('EJECUCION', '')
        detail = 'El detalle de cada red, en el resumen de la ejecución.'
        message = f'Ejecución: {run}\n\n{message}\n\n{detail}\n\n{mark(state)}'
        if number:
            gh(f'repos/{repository}/issues/{number}/comments', 'POST', {'body': message})
        else:
            gh(f'repos/{repository}/issues', 'POST', {'title': TITLE, 'body': message})
        print('Avisado')
    else:
        print('Nada nuevo que avisar')


if __name__ == '__main__':
    main()
