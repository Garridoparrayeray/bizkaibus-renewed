import ast
import glob
import json
import os
import re
import shutil
import subprocess
import sys
import tempfile
import textwrap
import urllib.parse

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..')).replace('\\', '/') + '/'
PHP = os.environ.get('PHP_PATH') or shutil.which('php') or 'C:/xampp/php/php.exe'
NODE = os.environ.get('NODE_BIN') or shutil.which('node') or 'C:/Program Files/AMD/AI_Bundle/LMStudio/resources/app/.webpack/bin/node.exe'
failures = []

# La app de cada red está en módulos (js/app/*.js); main.js es la entrada.
APP_JS = sorted(glob.glob(ROOT + 'js/app/*.js'))
ids_js = set(re.findall(r"getElementById\('([^']+)'\)", ''.join(open(f, encoding='utf-8').read() for f in APP_JS)))
# La plantilla de las apps (Views/app.php) más las piezas que incluye (aviso legal y piezas comunes de Bide+).
shell = ''.join(open(ROOT + f, encoding='utf-8').read() for f in ('api/Views/app.php', 'api/Views/page-content.php', 'api/Views/legal.php', 'api/Views/bide-components.php'))
ids_html = set(re.findall(r'id="([^"]+)"', shell))
missing_ids = sorted(ids_js - ids_html)
print('ids que js/app/ busca y no existen en la plantilla:', missing_ids or 'ninguno')
if missing_ids:
    failures.append('ids de js/app/ sin elemento')

# Los estilos van por clase: los id quedan para lo que busca el JavaScript.
css_with_ids = []
for f in sorted(glob.glob(ROOT + 'style*.css')):
    css = re.sub(r'#[0-9a-fA-F]{3,8}\b(?![\w-])', '', open(f, encoding='utf-8').read())
    if re.search(r'#[a-zA-Z][\w-]*', css):
        css_with_ids.append(os.path.basename(f))
print('hojas de estilo con selectores de id:', css_with_ids or 'ninguna')
if css_with_ids:
    failures.append('selectores de id en ' + ', '.join(css_with_ids))

php_files = [f for f in glob.glob(ROOT + '**/*.php', recursive=True) if 'vendor' not in f]
php_bad = 0
for f in php_files:
    r = subprocess.run([PHP, '-l', f], capture_output=True, text=True)
    if 'No syntax errors' not in r.stdout:
        php_bad += 1
        print('LINT', f, r.stdout, r.stderr)
print(f'php lint: {len(php_files)} archivos, {php_bad} con error')
if php_bad:
    failures.append('errores de sintaxis PHP')

# Los módulos (los que usan import o export) se comprueban como módulos: con `node --check archivo.js` un error de
# sintaxis en un módulo pasaría.
for f in glob.glob(ROOT + 'js/*.js') + APP_JS + [ROOT + 'sw.js']:
    if re.search(r'^\s*(import|export)\s', open(f, encoding='utf-8').read(), re.M):
        r = subprocess.run([NODE, '--input-type=module', '--check'], stdin=open(f, encoding='utf-8'), capture_output=True, text=True)
    else:
        r = subprocess.run([NODE, '--check', f], capture_output=True, text=True)
    ok = r.returncode == 0
    js_result = 'OK'
    if not ok:
        js_result = r.stderr[:200]
    print('js', os.path.basename(f), js_result)
    if not ok:
        failures.append('sintaxis JS ' + os.path.basename(f))

# Python sin ternarios, también el de dentro de los flujos de GitHub.
def python_sources():
    for f in sorted(glob.glob(ROOT + 'tests/*.py') + glob.glob(ROOT + 'scripts/**/*.py', recursive=True) + glob.glob(ROOT + '../.github/scripts/*.py')):
        yield os.path.basename(f), open(f, encoding='utf-8').read()
    for f in sorted(glob.glob(ROOT + '../.github/workflows/*.yml')):
        text = open(f, encoding='utf-8').read()
        for block in re.finditer(r"python3? - <<'(\w+)'[^\n]*\n(.*?)\n\s*\1\n", text, re.S):
            yield os.path.basename(f), textwrap.dedent(block.group(2))
        for inline in re.finditer(r'python3? -c "((?:[^"\\]|\\.)*)"', text):
            yield os.path.basename(f), inline.group(1)


python_ternaries = []
for name, source in python_sources():
    for node in ast.walk(ast.parse(source)):
        if isinstance(node, ast.IfExp):
            python_ternaries.append(name + ':' + str(node.lineno))
print('Python sin ternarios (también el de los flujos de GitHub):', python_ternaries or 'ninguno')
if python_ternaries:
    failures.append('ternarios en Python (' + ', '.join(python_ternaries) + ')')

sw = open(ROOT + 'sw.js', encoding='utf-8').read()
# Solo las líneas que son una ruta entera: los iconos de cada red se generan desde js/networks.js.
shell_files = re.findall(r"^\s*'(/[^']+)',?\s*$", sw.split('SHELL_FILES = [')[1].split('];')[0], re.M)
missing_files = [f for f in shell_files if f != '/' and not os.path.exists(ROOT + f.lstrip('/'))]
print('archivos del precache que no existen:', missing_files or 'ninguno')
if missing_files:
    failures.append('precache con archivos inexistentes')

# La huella de sw.js la pone el despliegue a producción, antes de subir a Vercel (scripts/stamp-sw.php).
deploy_flow = open(ROOT + '../.github/workflows/rebuild-schedule.yml', encoding='utf-8').read()
stamp_before_deploy = 'scripts/stamp-sw.php' in deploy_flow and deploy_flow.index('scripts/stamp-sw.php') < deploy_flow.index('vercel deploy')
print('huella de sw.js antes de desplegar:', stamp_before_deploy)
if not stamp_before_deploy:
    failures.append('el despliegue no pone la huella de sw.js')

# El servidor de casa (infra/serverplusa) saca sus rutas de vercel.json: una ruta que no sepa traducir debe fallar
# aquí, no en el despliegue de la noche.
nginx_dir = tempfile.mkdtemp()
r = subprocess.run([PHP, ROOT + 'scripts/build-nginx-conf.php', '--output-dir=' + nginx_dir], capture_output=True, text=True)
nginx_result = 'OK'
if r.returncode != 0:
    nginx_result = r.stderr.strip()[-300:]
print('rutas de nginx para el servidor de casa (desde vercel.json):', nginx_result)
if r.returncode != 0:
    failures.append('rutas de nginx del servidor de casa')

geo = subprocess.run([PHP, ROOT + 'tests/geocache-test.php'], capture_output=True, text=True)
geo_result = 'OK'
if geo.returncode != 0:
    geo_result = geo.stdout[-400:] + geo.stderr[-200:]
print('geocache (caché de geocodificación):', geo_result)
if geo.returncode != 0:
    failures.append('prueba de geocache')

# sitemap-index.xml y sitemaps/: los genera scripts/build-sitemap.php; los del repositorio deben tener las páginas de
# las bases. El lastmod no cuenta: la reconstrucción diaria sube sitemap-lastmod.json pero no las bases.
fresh = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'sitemap-check')
r = subprocess.run([PHP, ROOT + 'scripts/build-sitemap.php', '--output-dir=' + fresh], capture_output=True, text=True)
stale = r.returncode != 0


def without_lastmod(path):
    return re.sub(r'<lastmod>[^<]*</lastmod>', '', open(path, encoding='utf-8').read())


# Una red que no va a la release «bases» (las reservadas) se construye aquí desde su GTFS, no con la base desplegada:
# su sitemap no se puede rehacer igual y no cuenta.
local_only = []
released_manifest = os.path.join(ROOT, 'data', 'bases.json')
if os.path.exists(released_manifest):
    released = json.load(open(released_manifest, encoding='utf-8'))['networks']
    local_only = ['sitemaps/' + f for f in os.listdir(ROOT + 'sitemaps') if f[:-len('.xml')] not in released and f != 'bide.xml']
for name in ['sitemap-index.xml'] + ['sitemaps/' + f for f in sorted(os.listdir(ROOT + 'sitemaps'))]:
    if name in local_only:
        continue
    stale = stale or not os.path.exists(os.path.join(fresh, name)) or without_lastmod(os.path.join(fresh, name)) != without_lastmod(ROOT + name)
sitemap_result = 'al día (' + r.stdout.strip() + ')'
if stale:
    sitemap_result = 'desactualizado, ejecuta php scripts/build-sitemap.php'
print('sitemaps:', sitemap_result)
if stale:
    failures.append('sitemaps desactualizados')

# js/networks.js y js/splashes.js: los genera scripts/build-networks-js.php desde api/Networks.
fresh_js = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'networks-check.js')
fresh_splashes = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'splashes-check.js')
r = subprocess.run([PHP, ROOT + 'scripts/build-networks-js.php', '--output=' + fresh_js, '--splashes=' + fresh_splashes],
                   capture_output=True, text=True)
stale_js = r.returncode != 0
for fresh, current in ((fresh_js, 'js/networks.js'), (fresh_splashes, 'js/splashes.js')):
    if not stale_js and open(fresh, encoding='utf-8').read() != open(ROOT + current, encoding='utf-8').read():
        stale_js = True
networks_result = 'al día (' + ', '.join(r.stdout.strip().splitlines()) + ')'
if stale_js:
    networks_result = 'desactualizado, ejecuta php scripts/build-networks-js.php'
print('js/networks.js y js/splashes.js:', networks_result)
if stale_js:
    failures.append('js/networks.js o js/splashes.js desactualizado')

# css/style-networks.css: los colores de cada red, generados por scripts/build-networks-css.php desde api/Networks.
fresh_css = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'networks-check.css')
r = subprocess.run([PHP, ROOT + 'scripts/build-networks-css.php', '--output=' + fresh_css], capture_output=True, text=True)
stale_css = r.returncode != 0 or open(fresh_css, encoding='utf-8').read() != open(ROOT + 'css/style-networks.css', encoding='utf-8').read()
css_result = 'al día (' + r.stdout.strip() + ')'
if stale_css:
    css_result = 'desactualizado, ejecuta php scripts/build-networks-css.php'
print('style-networks.css:', css_result)
if stale_css:
    failures.append('style-networks.css desactualizado')

# 404.html y sus versiones en euskera, inglés y francés: un enlace a cada app, de scripts/build-404.php.
fresh_404 = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'networks-check-404.html')
r = subprocess.run([PHP, ROOT + 'scripts/build-404.php', '--output=' + fresh_404], capture_output=True, text=True)
stale_404 = r.returncode != 0
for suffix in ('', '-eu', '-en', '-fr'):
    fresh = fresh_404.replace('.html', suffix + '.html')
    stale_404 = stale_404 or open(fresh, encoding='utf-8').read() != open(ROOT + '404' + suffix + '.html', encoding='utf-8').read()
notfound_result = 'al día (' + r.stdout.strip() + ')'
if stale_404:
    notfound_result = 'desactualizado, ejecuta php scripts/build-404.php'
print('404.html:', notfound_result)
if stale_404:
    failures.append('404.html desactualizado')

# llms.txt: el resumen para los modelos de IA, generado por scripts/build-llms.php desde api/Networks.
fresh_llms = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'networks-check-llms.txt')
r = subprocess.run([PHP, ROOT + 'scripts/build-llms.php', '--output=' + fresh_llms], capture_output=True, text=True)
stale_llms = r.returncode != 0 or open(fresh_llms, encoding='utf-8').read() != open(ROOT + 'llms.txt', encoding='utf-8').read()
llms_result = 'al día (' + r.stdout.strip() + ')'
if stale_llms:
    llms_result = 'desactualizado, ejecuta php scripts/build-llms.php'
print('llms.txt:', llms_result)
# Con el planificador en producción, el resumen para las IA no puede decir que está en desarrollo.
if os.path.exists(ROOT + 'api/Views/route-planner.php'):
    llms_text = open(ROOT + 'llms.txt', encoding='utf-8').read().lower()
    for stale_phrase in ('in development', 'not available yet'):
        if stale_phrase in llms_text:
            failures.append('llms.txt dice «' + stale_phrase + '» y el planificador ya está en producción')
if stale_llms:
    failures.append('llms.txt desactualizado')

# La tabla de las apps de README.md y bideplus/README.md: la genera scripts/build-readme.php desde api/Networks.
r = subprocess.run([PHP, ROOT + 'scripts/build-readme.php', '--comprobar'], capture_output=True, text=True)
readme_result = 'al día (' + r.stdout.strip() + ')'
if r.returncode != 0:
    readme_result = (r.stdout + r.stderr).strip() + ', ejecuta php scripts/build-readme.php'
print('tabla de apps de los README:', readme_result)
if r.returncode != 0:
    failures.append('tabla de apps de los README desfasada')

# Cada red del registro tiene sus piezas: base de datos, iconos y textos en castellano.
registry = json.loads(subprocess.run([PHP, '-r', "require '" + ROOT + "api/Core/Networks.php'; echo json_encode(Core\\Networks::all());"], capture_output=True, text=True).stdout)
for slug, net in registry.items():
    files = ['data/' + net['db'] + '.sqlite'] + [net['brand']['icons'] + '/' + f for f in ('icon-192.png', 'icon-512.png', 'apple-touch-icon.png')]
    missing = [f for f in files if not os.path.exists(ROOT + f)]
    missing += ['texto ' + k for k in ('name', 'tile', 'switcher', 'subtitle', 'liveEmpty', 'disclaimer') if not net['texts']['es'].get(k)]
    missing += ['seo.' + k for k in ('title', 'description') if not net['seo'].get(k)]
    network_result = 'OK'
    if missing:
        network_result = 'falta ' + ', '.join(missing)
    print('red', slug + ':', network_result)
    if missing:
        failures.append('piezas de la red ' + slug)

# plusa-shortcuts.json: los atajos de Bide+ en Plusa, de scripts/build-plusa-shortcuts.php (con los iconos de sus
# funciones, en icons-bide-rojo/atajos/). Al día y con el contrato que lee Plusa: las funciones delante y una entrada por
# red, textos en los cuatro idiomas, direcciones de la app que abren algo, colores #RRGGBB e icono cuadrado de 64 KB.
def css_hex(value):
    if len(value) == 3:
        value = ''.join(c * 2 for c in value)
    return '#' + value.upper()


def luminance(color):
    channels = []
    for start in (1, 3, 5):
        channel = int(color[start:start + 2], 16) / 255
        if channel <= 0.03928:
            channels.append(channel / 12.92)
        else:
            channels.append(((channel + 0.055) / 1.055) ** 2.4)
    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2]


def contrast(first, second):
    light, dark = sorted((luminance(first), luminance(second)), reverse=True)
    return (light + 0.05) / (dark + 0.05)


check_dir = os.path.join(os.environ.get('RUNNER_TEMP') or os.environ.get('TEMP') or '/tmp', 'shortcuts-check')
fresh_shortcuts = os.path.join(check_dir, 'plusa-shortcuts.json')
fresh_icons = os.path.join(check_dir, 'atajos')
shutil.rmtree(check_dir, ignore_errors=True)
os.makedirs(fresh_icons)
r = subprocess.run([PHP, ROOT + 'scripts/build-plusa-shortcuts.php', '--output=' + fresh_shortcuts, '--icons=' + fresh_icons], capture_output=True, text=True)
stale_shortcuts = r.returncode != 0 or open(fresh_shortcuts, encoding='utf-8').read() != open(ROOT + 'plusa-shortcuts.json', encoding='utf-8').read()
kept_icons = ROOT + 'icons-bide-rojo/atajos/'
stale_shortcuts = stale_shortcuts or not os.path.isdir(kept_icons) or sorted(os.listdir(fresh_icons)) != sorted(os.listdir(kept_icons))
for name in os.listdir(fresh_icons):
    stale_shortcuts = stale_shortcuts or open(os.path.join(fresh_icons, name), encoding='utf-8').read() != open(kept_icons + name, encoding='utf-8').read()
shortcuts = json.load(open(ROOT + 'plusa-shortcuts.json', encoding='utf-8'))
tile_rule = re.search(r'^\.tile \{[^}]*?(?:^|\s)color: #([0-9a-fA-F]{3}|[0-9a-fA-F]{6});', open(ROOT + 'css/style-menu.css', encoding='utf-8').read(), re.M)
tile_text = ''
if tile_rule:
    tile_text = css_hex(tile_rule.group(1))
bide_green = css_hex(re.search(r'--bide-green: #([0-9a-fA-F]{6});', open(ROOT + 'css/style-networks.css', encoding='utf-8').read()).group(1))
# Lo que abre algo en Bide+: una página (Core\PagePath) y, en el inicio, una vista de js/bide.js, el aviso legal o la
# tarjeta del planificador (js/route/main.js) tras «#», o una red con ?red=.
bide_js = open(ROOT + 'js/bide.js', encoding='utf-8').read() + open(ROOT + 'js/route/main.js', encoding='utf-8').read()
link_hashes = set(re.findall(r"'([a-z-]+)'", re.search(r'const VIEWS = \[([^\]]*)\]', bide_js).group(1)))
link_hashes |= set(re.findall(r"const (?:LEGAL_LINK|PLANNER_HASH) = '([a-z-]+)'", bide_js))
items = shortcuts.get('shortcuts', [])
page_paths = sorted({urllib.parse.urlsplit(str(s.get('url'))).path for s in items})
page_check = "require '" + ROOT + "api/Core/PagePath.php'; echo json_encode(array_map(fn($p) => Core\\PagePath::canonical($p), json_decode(stream_get_contents(STDIN), true)));"
canonical = json.loads(subprocess.run([PHP, '-r', page_check], input=json.dumps(page_paths), capture_output=True, text=True).stdout)
pages = {path for path, canonical_path in zip(page_paths, canonical) if path == canonical_path}


def opens_something(url):
    parts = urllib.parse.urlsplit(url)
    query = urllib.parse.parse_qs(parts.query)
    if parts.scheme or parts.netloc or parts.path not in pages:
        return False
    if parts.fragment and (parts.path != '/' or parts.fragment not in link_hashes):
        return False
    return set(query) <= {'red'} and all(red in registry for red in query.get('red', []))


contract = []
if shortcuts.get('version') != 1 or shortcuts.get('app') != 'bide-plus':
    contract.append('version o app')
ids = [str(s.get('id')) for s in items]
functions = ids[:len(ids) - len(registry)]
if ids[len(functions):] != list(registry) or not functions or len(set(ids)) != len(ids):
    contract.append('faltan las funciones delante, una entrada por red en el orden del registro o hay ids repetidos')
for s in items:
    sid = str(s.get('id'))
    url = str(s.get('url'))
    texts_ok = all(set(s.get(k, {})) == {'es', 'eu', 'en', 'fr'} and all(s[k].values()) for k in ('name', 'description'))
    if not re.fullmatch(r'[a-z0-9-]+', sid) or not texts_ok or max(len(n) for n in s.get('name', {'': ''}).values()) > 30:
        contract.append(sid + ': id o textos')
    if not opens_something(url):
        contract.append(sid + ': dirección que no abre nada en Bide+ (' + url + ')')
    colors_ok = all(re.fullmatch(r'#[0-9A-F]{6}', str(s.get(k))) for k in ('color', 'text_color'))
    if not colors_ok:
        contract.append(sid + ': colores que no son #RRGGBB')
    elif sid in functions and (s['color'] != bide_green or contrast(s['color'], s['text_color']) < 4.5):
        contract.append(sid + ': no va en el verde de Bide+ o su texto no llega al contraste AA (4,5:1)')
    elif sid not in functions and (url != '/?red=' + sid or s['text_color'] != tile_text):
        contract.append(sid + ': url o color del texto distintos de su ficha (.tile en css/style-menu.css)')
    icon_path = str(s.get('icon', ''))
    data = b''
    if icon_path.startswith('/') and os.path.isfile(ROOT + icon_path.lstrip('/')):
        data = open(ROOT + icon_path.lstrip('/'), 'rb').read()
    png_square = data[:8] == b'\x89PNG\r\n\x1a\n' and data[16:20] == data[20:24]
    svg_text = data.decode('utf-8', 'replace')
    svg_box = re.match(r'<svg [^>]*viewBox="0 0 (\d+) (\d+)"', svg_text)
    svg_square = bool(svg_box) and svg_box.group(1) == svg_box.group(2) and not re.search(r'<script|href=|url\(', svg_text, re.I)
    if not (png_square or svg_square) or len(data) > 65536:
        contract.append(sid + ': icono que falta, no es un PNG o SVG cuadrado (sin scripts ni enlaces) o pasa de 64 KB')
shortcuts_result = 'al día (' + r.stdout.strip() + ')'
if stale_shortcuts:
    shortcuts_result = 'desactualizado, ejecuta php scripts/build-plusa-shortcuts.php'
if contract:
    shortcuts_result += ' | contrato: ' + '; '.join(contract)
print('plusa-shortcuts.json:', shortcuts_result)
if stale_shortcuts or contract:
    failures.append('plusa-shortcuts.json desactualizado o fuera del contrato')


# Seguridad: cabeceras de vercel.json, sin scripts en línea (la CSP los bloquearía) y HTML escapado.
vercel = json.load(open(ROOT + 'vercel.json', encoding='utf-8'))
headers = {}
for route in vercel.get('routes', []):
    headers.update(route.get('headers') or {})
csp = headers.get('Content-Security-Policy', '')
required = ['Content-Security-Policy', 'Strict-Transport-Security', 'X-Content-Type-Options', 'X-Frame-Options', 'Referrer-Policy', 'Permissions-Policy']
missing_headers = [h for h in required if h not in headers]
weak_csp = [d for d in ("'unsafe-inline'", "'unsafe-eval'", '*;') if d in csp]
if "frame-ancestors 'none'" not in csp:
    weak_csp.append('sin frame-ancestors')
print('cabeceras de seguridad que faltan:', missing_headers or 'ninguna', '| CSP débil:', weak_csp or 'no')
if missing_headers or weak_csp:
    failures.append('cabeceras de seguridad')

# Cloudflare Web Analytics: su script y su baliza, en la CSP de Vercel y en la de casa (nginx la saca de vercel.json).
directives = {d.split()[0]: d.split()[1:] for d in csp.split(';') if d.strip()}
analytics_csp = ('https://static.cloudflareinsights.com' in directives.get('script-src', [])
                 and 'https://cloudflareinsights.com' in directives.get('connect-src', []))
nginx_server = os.path.join(nginx_dir, 'nginx-server.conf')
home_csp = os.path.exists(nginx_server) and ('add_header Content-Security-Policy "' + csp + '" always;') in open(nginx_server, encoding='utf-8').read()
print('CSP con Cloudflare Web Analytics:', analytics_csp, '| la misma CSP en casa:', home_csp)
if not analytics_csp or not home_csp:
    failures.append('CSP de Cloudflare Web Analytics')

# Caché de los estáticos: solo en el CDN (s-maxage, que se vacía en cada despliegue). Con max-age en el navegador, una versión nueva
# podría servir ficheros viejos, porque sus direcciones no llevan versión. Solo lo que lleva la versión en la ruta
# (lib/leaflet-1.9.4/) puede ir con caché larga e immutable.
static_cache = [r for r in vercel.get('routes', []) if (r.get('headers') or {}).get('Cache-Control')]
versioned = [r for r in static_cache if 'immutable' in r['headers']['Cache-Control']]
bad_cache = [r['src'] for r in versioned if not re.search(r'-\[0-9\.\]\+/', r['src'])]
bad_cache += [r['src'] for r in static_cache if r not in versioned and (not re.search(r'max-age=0\b', r['headers']['Cache-Control']) or 's-maxage=' not in r['headers']['Cache-Control'] or 'sw[.]js' not in r['src'])]
cache_ok = bool(static_cache) and not bad_cache
print('caché de estáticos en el CDN sin caché en el navegador:', cache_ok)
if not cache_ok:
    failures.append('caché de estáticos (vercel.json)')

# «Apoya Bide+»: sin dirección de Ko-fi no sale; con ella, un enlace escapado que se abre aparte.
donate_php = "<?php require '%sapi/autoload.php'; require '%sapi/Views/bide-components.php'; echo json_encode([bideDonateLink('', 'x', 'y'), bideDonateLink('https://ko-fi.com/bide\"+', 'bide-footer-donate', '<span data-i18n=\"bide.donate.title\">Ko-fi</span>')]);" % (ROOT, ROOT)
donate_run = subprocess.run([PHP], input=donate_php, capture_output=True, text=True)
donate_ok = False
if donate_run.returncode == 0:
    donate_empty, donate_card = json.loads(donate_run.stdout)
    donate_ok = donate_empty == '' and 'href="https://ko-fi.com/bide&quot;+"' in donate_card and 'target="_blank" rel="noopener noreferrer"' in donate_card and 'data-i18n="bide.donate.title"' in donate_card and 'data-bide-support' in donate_card
print('enlace «Apoya Bide+» (Ko-fi):', donate_ok)
if not donate_ok:
    failures.append('enlace de donaciones')

# El servidor en París, cerca de quien usa la app y del feed de Bizkaibus.
print('región del servidor:', vercel.get('regions'))
if vercel.get('regions') != ['cdg1']:
    failures.append('región del servidor (vercel.json)')

inline = []
for f in [ROOT + 'api/Views/app.php', ROOT + 'api/Views/menu.php'] + glob.glob(ROOT + '*.html'):
    text = open(f, encoding='utf-8').read()
    for m in re.finditer(r'<script(?![^>]*\bsrc=)(?![^>]*application/ld\+json)[^>]*>', text):
        inline.append(os.path.basename(f) + ':' + str(text[:m.start()].count('\n') + 1))
    if re.search(r'\son[a-z]+\s*=\s*["\']', text) or re.search(r'\sstyle\s*=\s*["\']', text) or '<style' in text:
        inline.append(os.path.basename(f) + ' (atributo on*/style o <style>)')
print('scripts o estilos en línea (los bloquea la CSP):', inline or 'ninguno')
if inline:
    failures.append('scripts o estilos en línea')

unescaped = []
for f in glob.glob(ROOT + 'js/*.js') + APP_JS:
    for n, line in enumerate(open(f, encoding='utf-8'), 1):
        if re.search(r'(innerHTML|insertAdjacentHTML|bindPopup)', line) and '${' in line:
            exprs = re.findall(r'\$\{([^}]*)\}', line)
            bad = [e for e in exprs if not re.match(r'\s*(escapeHtml\(|Math\.|ICONS\.|I18n\.t\()', e)]
            if bad:
                unescaped.append(f'{os.path.basename(f)}:{n} {bad}')
print('HTML con datos sin escapar:', unescaped or 'ninguno')
if unescaped:
    failures.append('HTML sin escapar')

for label, script in (('unitarias de la app (redes, GTFS-RT, horas previstas)', 'unit-test.php'), ('unitarias del algoritmo (engine/, si está)', 'engine-test.php'), ('construcción de horarios (calendarios fusionados)', 'build-test.php'), ('integridad de las bases de datos', 'data-integrity.php'), ('registro de pasos (almacén y cron)', 'store-test.php'), ('notificaciones push (llegadas e incidencias)', 'push-test.php'), ('calidad del código (batería de limpieza)', 'code-quality.php')):
    r = subprocess.run([PHP, ROOT + 'tests/' + script], capture_output=True, text=True)
    script_result = 'OK'
    if r.returncode != 0:
        script_result = '\n'.join(l for l in r.stdout.splitlines() if l.startswith(('MAL', '      ')) or 'RESULTADO' in l) + r.stderr[-300:]
    print(label + ':', script_result)
    if r.returncode != 0:
        failures.append(label)

if failures:
    print('RESULTADO estatico: FALLA -> ' + '; '.join(failures))
    sys.exit(1)
print('RESULTADO estatico: OK')
sys.exit(0)
