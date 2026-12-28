import { existsSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { launchBrowser } from './browser.mjs';

// Bide+ como una sola app: navegador del móvil, app instalada (pestañas), ordenador (columna lateral),
// páginas de Favoritos, Avisos e Info, selector de idioma, aviso de instalación y tema «mi amor» intacto.

const BASE = (process.env.BASE_URL || 'http://localhost:8011').replace(/\/$/, '');
const PORT = Number(process.env.CDP_PORT || 9376);
const sleep = ms => new Promise(r => setTimeout(r, ms));
const IOS_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

const { browser, targets } = await launchBrowser(PORT, 'bide-shell-');
const shutdown = code => { try { browser.kill(); } catch (e) { } process.exit(code); };

if (!targets) { console.log('MAL no se pudo conectar con el navegador'); shutdown(1); }

const ws = new WebSocket(targets.find(x => x.type === 'page').webSocketDebuggerUrl);
await new Promise(r => ws.onopen = r);
let id = 0;
const pending = new Map();
const problems = [];
// Aviso de versión nueva: con fakeAppVersion, la respuesta de /api/app/version la da la prueba (Fetch.enable).
let fakeAppVersion = null;
// Salidas de una parada con un tren cancelado (Renfe): con fakeDepartures, la respuesta de /departures la da la prueba.
let fakeDepartures = null;
// El recorrido en el mapa de una línea: con fakeLineRoute, la respuesta de /lines/{id}/route la da la prueba.
let fakeLineRoute = null;
// El aviso general: con fakeNotice, la respuesta de /api/notice la da la prueba.
let fakeNotice = null;
// La ficha de una parada (no sus salidas): con fakeStop, la respuesta de /api/stops/{id} la da la prueba.
let fakeStop = null;
// Las teselas de OpenStreetMap: con osmTiles 'ok', la prueba da una imagen; con 'blocked', fallan (OSM caído o bloqueado).
const OSM_TILES = 'https://tile.openstreetmap.org/';
const TILE_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
let osmTiles = null;
const answerTile = (requestId) => {
    if (osmTiles === 'blocked') {
        send('Fetch.failRequest', { requestId, errorReason: 'BlockedByClient' });
        return;
    }
    send('Fetch.fulfillRequest', { requestId, responseCode: 200, responseHeaders: [{ name: 'Content-Type', value: 'image/png' }], body: TILE_PNG });
};
const answerPaused = (requestId, url) => {
    if (osmTiles && url.startsWith(OSM_TILES)) {
        answerTile(requestId);
        return;
    }
    let fake = fakeAppVersion;
    if (url.includes('/departures')) fake = fakeDepartures;
    if (/\/lines\/[^/]+\/route/.test(url)) fake = fakeLineRoute;
    if (url.includes('/api/notice')) fake = fakeNotice;
    if (/\/api\/stops\/[^/?]+(\?|$)/.test(url)) fake = fakeStop;
    if (!fake) {
        send('Fetch.continueRequest', { requestId });
        return;
    }
    const body = Buffer.from(JSON.stringify(fake)).toString('base64');
    send('Fetch.fulfillRequest', { requestId, responseCode: 200, responseHeaders: [{ name: 'Content-Type', value: 'application/json' }], body });
};
ws.onmessage = e => {
    const m = JSON.parse(e.data);
    if (m.id && pending.has(m.id)) { pending.get(m.id)(m.result); pending.delete(m.id); return; }
    if (m.method === 'Fetch.requestPaused') { answerPaused(m.params.requestId, m.params.request.url); return; }
    if (m.method === 'Runtime.exceptionThrown') problems.push(`EXCEPCION ${m.params.exceptionDetails.exception?.description?.split('\n')[0] || m.params.exceptionDetails.text}`);
};
const send = (method, params = {}) => new Promise(r => { const i = ++id; pending.set(i, r); ws.send(JSON.stringify({ id: i, method, params })); });
const ev = async expr => {
    const r = await send('Runtime.evaluate', { expression: expr, returnByValue: true, awaitPromise: true });
    if (r.exceptionDetails) return 'EXC:' + (r.exceptionDetails.exception?.description || '').split('\n')[0];
    return r.result && r.result.value;
};
const waitTrue = async (expr, ms = 10000) => {
    const end = Date.now() + ms;
    while (Date.now() < end) {
        if ((await ev(expr)) === true) return true;
        await sleep(250);
    }
    return false;
};
const results = [];
const check = (name, ok, extra = '') => {
    let line = `MAL ${name}`;
    if (ok) line = `OK  ${name}`;
    if (extra) line += ' — ' + extra;
    results.push(line);
};
const go = async (url, wait = 2500) => { await send('Page.navigate', { url: BASE + url }); await sleep(wait); };
const shown = sel => `(() => { const n = document.querySelector(${JSON.stringify(sel)}); return !!n && getComputedStyle(n).display !== 'none' && n.getBoundingClientRect().height > 0; })()`;
const noOverflow = "document.documentElement.scrollWidth <= window.innerWidth";

const phone = () => send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
const desktop = () => send('Emulation.setDeviceMetricsOverride', { width: 1440, height: 900, deviceScaleFactor: 1, mobile: false });
let standaloneScript = null;
const setStandalone = async on => {
    if (standaloneScript) { await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: standaloneScript }); standaloneScript = null; }
    if (on) standaloneScript = (await send('Page.addScriptToEvaluateOnNewDocument', { source: 'window.__bbForceStandalone = true;' })).identifier;
};

await send('Runtime.enable'); await send('Page.enable');
await phone();

// Favoritos de dos apps distintas para las páginas que reúnen todas las apps.
await go('/');
await ev(`localStorage.clear();
    localStorage.setItem('bizkaibus_favorites', JSON.stringify([{ type: 'stop', refId: '4255' }, { type: 'line', refId: '3527' }]));
    localStorage.setItem('metrobilbao_favorites', JSON.stringify([{ type: 'stop', refId: '7' }]));
    localStorage.setItem('bide_lang', 'es'); true`);

// ===== Navegador del móvil =====
await send('Emulation.setUserAgentOverride', { userAgent: IOS_UA });
await go('/');
// Las fichas ocultas (redes locales sin activar) van con loading="lazy" y no se descargan: no las espera.
check('navegador · menú: la pantalla de carga no espera a las imágenes diferidas', await waitTrue("document.images.length > 0 && !document.documentElement.classList.contains('is-loading')", 2000));
check('navegador · menú: sin barra de pestañas', (await ev(shown('.bide-tabbar'))) === false);
check('navegador · menú: con pie', await ev(shown('.menu-footer')));
check('navegador · menú: selectores de idioma y vista', (await ev(shown('.bide-lang'))) && (await ev(shown('.view-toggle'))));
check('navegador · menú: ES marcado', (await ev("document.querySelector('[data-bide-lang-select]').value")) === 'es');
check('navegador · menú: aviso «Instala Bide+» en iPhone', await waitTrue(shown('.bide-install'), 4000));
check('navegador · menú: sin desbordar a lo ancho', await ev(noOverflow));
await ev("document.querySelector('.bide-install-dismiss').click()");
await go('/');
check('navegador · el aviso cerrado no vuelve', (await ev(shown('.bide-install'))) === false);
await ev("localStorage.removeItem('bide_install_dismissed'); true");
// En la web el pie lleva los enlaces: se queda también con Ajustes, Info, Avisos o Favoritos abiertos desde el inicio.
for (const view of ['ajustes', 'info', 'avisos', 'favoritos']) {
    await ev(`(() => { document.querySelector('[data-bide-tab=${view}]').click(); return true; })()`);
    check(`navegador · menú: con ${view} abierto sigue el pie`, await waitTrue(`${shown(`[data-bide-view=${view}]`)} && ${shown('.menu-footer')}`));
    await go('/');
}

await go('/?red=bus');
check('navegador · app: el menú ☰ lleva a todas las apps', (await ev("document.querySelector('#side-menu .bide-menu-apps').getAttribute('href')")) === '/');
check('navegador · app: se mantienen ☰ y pie', (await ev(shown('#menu-open'))) && (await ev(shown('#app-footer'))));
check('navegador · app: el pie enlaza a todas las apps y al código', (await ev("document.querySelectorAll('#app-footer .bide-apps-links a').length === BideNetworks.slugs.length")) && (await ev("!!document.querySelector('#app-footer a[href*=\"bizkaibus-renewed\"]')")));
check('navegador · app: Info y el aviso legal van vacíos hasta que se abren', await ev("!document.querySelector('.bide-faq') && !document.querySelector('#legal-panel [data-i18n=\"legal.intro\"]')"));
check('navegador · app: el aviso legal se abre al momento desde el pie, con «Cargando…»', await ev("(() => { document.getElementById('legal-open').click(); const panel = document.getElementById('legal-panel'); return panel.open && panel.textContent.includes('Cargando…') && !!panel.querySelector('h3').textContent; })()"));
check('navegador · app: y llega su texto', await waitTrue("document.querySelector('#legal-panel [data-i18n=\"legal.intro\"]').textContent.length > 100 && !document.querySelector('[data-deferred-status]')"));
check('navegador · app: Info se pide una sola vez y entra una sola vez', await ev("document.querySelectorAll('.bide-faq').length === 1 && document.querySelectorAll('[data-bide-view=info] h2').length === 1 && document.querySelectorAll('#legal-panel h3').length === 1 && document.querySelectorAll('#legal-close').length === 1 && performance.getEntriesByType('resource').filter((r) => r.name.includes('/api/app/info')).length === 1"));
await ev("document.getElementById('legal-close').click(); true");
check('navegador · app: el aviso legal se cierra con su ✕', await ev("!document.getElementById('legal-panel').open"));
check('navegador · app: un texto que esta versión no conoce se queda como llega, no con su clave', await ev("(() => { const node = document.createElement('p'); node.innerHTML = '<span data-i18n=\"clave.que.no.existe\">Texto nuevo</span>'; I18n.applyTranslations(node); return node.textContent === 'Texto nuevo'; })()"));
check('navegador · app: sin desbordar a lo ancho', await ev(noOverflow));
// Un bloqueador que corta /api/app/info: lo dice y enlaza la portada, que los lleva; al volver a abrirlo, se vuelve a pedir.
await go('/?red=bus');
await ev("window.__forNetwork = Api.forNetwork; Api.forNetwork = () => ({ appInfo: () => Promise.reject(new TypeError('bloqueado')) }); document.querySelector('[data-bide-tab=info]').click(); true");
check('Info sin poder cargar: lo dice y enlaza la portada', await waitTrue("(() => { const status = document.querySelector('[data-bide-view=info] [data-deferred-status]'); return !!status && status.textContent.includes('No se ha podido cargar') && status.querySelector('a').getAttribute('href') === '/#info'; })()"));
await ev("Api.forNetwork = window.__forNetwork; document.getElementById('legal-open').click(); true");
check('Info sin poder cargar: la siguiente vez se vuelve a pedir', await waitTrue("!!document.querySelector('.bide-faq') && !document.querySelector('[data-deferred-status]')"));
await ev("document.getElementById('legal-panel').close(); true");
// El formulario de sugerencias: mientras espera lo dice; si no llega, el correo con un enlace. Sin marcar la casilla no
// se mandan los datos técnicos.
await ev("(() => { window.__fetch = window.fetch; window.fetch = (url, options) => { if (!String(url).includes('plusa.es')) return window.__fetch(url, options); window.__sent = JSON.parse(options.body); return new Promise((resolve, reject) => { window.__fail = reject; }); }; const text = document.querySelector('[data-feedback-text]'); text.value = 'Prueba'; document.querySelector('[data-feedback-send]').click(); return true; })()");
check('sugerencias: mientras se envía, lo dice', await ev("document.querySelector('[data-feedback-status]').textContent === 'Enviando…' && document.querySelector('[data-feedback-send]').disabled"));
check('sugerencias: la casilla de datos técnicos viene sin marcar y no se mandan', await ev("!document.querySelector('[data-feedback-tech]').checked && Object.keys(window.__sent.context).length === 0"));
await ev("window.__fail(new TypeError('caído')); true");
check('sugerencias: si no llega, ofrece el correo con el mensaje', await waitTrue("(() => { const link = document.querySelector('[data-feedback-status] a'); return !!link && link.href.startsWith('mailto:') && decodeURIComponent(link.href).includes('Prueba') && !document.querySelector('[data-feedback-send]').disabled; })()"));
await go('/?red=bus');
await send('Emulation.setUserAgentOverride', { userAgent: '' });

// ===== App instalada =====
await setStandalone(true);
await go('/');
check('instalada · menú: barra con 5 pestañas', (await ev(shown('.bide-tabbar'))) && (await ev("document.querySelectorAll('.bide-tabbar .bide-tab').length")) === 5);
check('instalada · menú: «Apps» marcada', (await ev("document.querySelector('.bide-tabbar [data-bide-tab=apps]').getAttribute('aria-current')")) === 'page');
check('instalada · menú: sin pie ni aviso de instalación', (await ev(shown('.menu-footer'))) === false && (await ev(shown('.bide-install'))) === false);

await ev("document.querySelector('.bide-tabbar [data-bide-tab=favoritos]').click(); true");
check('instalada · Favoritos: se abre como página', await waitTrue(shown('[data-bide-view=favoritos]')));
check('instalada · Favoritos: oculta las fichas de apps', (await ev(shown('#tr'))) === false);
check('instalada · Favoritos: agrupa Bizkaibus+ y Metro+', (await ev("[...document.querySelectorAll('[data-bide-view=favoritos] .bide-group')].map(n => n.textContent).join('|')")) === 'Bizkaibus+|Metro+');
check('instalada · Favoritos: 3 favoritos con su nombre', await waitTrue("document.querySelectorAll('[data-bide-view=favoritos] .bide-fav').length === 3 && document.querySelector('[data-bide-view=favoritos] .bide-fav strong').textContent.toUpperCase().includes('MOYUA')"));
check('instalada · Favoritos: enlaza a la parada en su app', (await ev("document.querySelectorAll('[data-bide-view=favoritos] .bide-fav')[2].getAttribute('href')")) === '/stops/7?red=metro');
check('instalada · Favoritos: se puede volver con «atrás»', (await ev("location.hash")) === '#favoritos');
await ev('history.back(); true');
check('instalada · «atrás» cierra la página', await waitTrue(`${shown('#tr')} && location.hash === ''`));
check('instalada · Favoritos: sin desbordar a lo ancho', await ev(noOverflow));

await ev("document.querySelector('.bide-tabbar [data-bide-tab=info]').click(); true");
check('instalada · Info: se abre como página', await waitTrue(shown('[data-bide-view=info]')));
check('instalada · «Apoya Bide+» fuera de Info, en Ajustes › La app con Stripe y Ko-fi, y en el pie y la columna lateral', await ev("(() => { if (document.querySelector('[data-bide-view=info] .bide-donate-button, [data-bide-view=info] .bide-donate')) return false; const links = [document.querySelector('.bide-footer-donate'), document.querySelector('.bide-rail a.bide-rail-item[data-bide-support]')]; const options = [...document.querySelectorAll('[data-bide-view=ajustes] .bide-settings-app .bide-donate-options a')]; return links.every((a) => a && a.href === 'https://ko-fi.com/ygarrido' && a.textContent === 'Apoya Bide+') && options.length === 2 && options[0].href.startsWith('https://buy.stripe.com/') && options[0].textContent === 'Invítame a un café' && options[1].href === 'https://ko-fi.com/ygarrido' && options.every((a) => a.target === '_blank' && a.rel === 'noopener noreferrer'); })()"));
await ev("document.querySelector('.bide-footer-donate').click()");
check('instalada · «Apoya Bide+» abre su ventana con las dos formas de pago', await ev("(() => { const sheet = document.getElementById('bide-support'); return sheet.open && sheet.getBoundingClientRect().height > 200 && sheet.querySelectorAll('.bide-donate-options a').length === 2; })()"));
await ev("document.querySelector('[data-bide-support-close]').click()");
await sleep(600);
check('instalada · la ventana de «Apoya Bide+» se cierra', await ev("!document.getElementById('bide-support').open"));
check('instalada · Info: «Próximamente» con el Proyecto X, justo antes de Novedades', await ev("(() => { const c = document.querySelector('[data-bide-view=info] .bide-upcoming'); return !!c && c.nextElementSibling.classList.contains('bide-changelog') && c.querySelector('h3').textContent === 'Próximamente' && c.querySelector('.bide-upcoming-badge').textContent === 'En desarrollo' && c.querySelector('.bide-upcoming-head strong').textContent === 'Proyecto X' && !c.querySelector('.bide-upcoming-list'); })()"));
check('instalada · Info: los datos de cada red, una red por desplegable y todos cerrados', await ev("(() => { const d = [...document.querySelectorAll('[data-bide-view=info] .bide-data-card .bide-data > li > details')]; return d.length >= 10 && d.every((x) => !x.open && x.querySelector('summary strong') && x.querySelector('dl')); })()"));
// Tarifas de cada red (bideFares): el billete sencillo comprobado, con qué tarjeta sale más barato y el enlace a las
// tarifas oficiales; Metro por zonas, Bilbobus con su precio único y Renfe, sin precio comprobado, solo el enlace.
check('instalada · Info: las tarifas de cada red, con el billete sencillo, la tarjeta y el enlace oficial', await ev("(() => { const net = (s) => [...document.querySelectorAll('[data-bide-view=info] .bide-data > li > details')].find((d) => d.querySelector('summary strong').textContent === s); const fares = (s) => net(s) && net(s).querySelector('.bide-fares'); const metro = fares('Metro+'); const bilbobus = fares('Bilbobus+'); const renfe = fares('Renfe Cercanías+'); return !!metro && /1 zona\\s*2,00\\s€/.test(metro.textContent) && /3 zonas\\s*2,25\\s€/.test(metro.textContent) && /Barik/.test(metro.querySelector('.bide-fares-cards').textContent) && metro.querySelector('.bide-fares-link').href === 'https://www.metrobilbao.eus/es/todas-las-tarifas' && !!bilbobus && /Billete sencillo\\s*1,70\\s€/.test(bilbobus.textContent) && !!renfe && !renfe.querySelector('.bide-fares-list') && renfe.querySelector('.bide-fares-link').href.startsWith('https://www.renfe.com/'); })()"));
check('instalada · Info: novedades plegadas, solo la última', await ev("(() => { const c = document.querySelector('[data-bide-view=info] .bide-changelog'); const d = c && c.querySelector('details'); return !!d && !d.open && c.querySelectorAll(':scope > .bide-changelog-entry').length === 1; })()"));
await ev("document.querySelector('[data-bide-view=info] .bide-changelog summary').click(); true");
check('instalada · Info: «ver todas» despliega el historial completo', await waitTrue("document.querySelector('[data-bide-view=info] .bide-changelog details').open && (() => { const all = [...document.querySelectorAll('[data-bide-view=info] .bide-changelog-entry')]; return all.length >= 36 && all.every(e => e.getBoundingClientRect().height > 0); })()"));
check('instalada · Info: novedades sin desbordar a lo ancho', await ev(noOverflow));
check('instalada · Info: preguntas frecuentes plegadas', await ev("(() => { const items = document.querySelectorAll('[data-bide-view=info] .bide-faq-item'); return items.length >= 6 && [...items].every(i => !i.open); })()"));
await ev("(() => { const t = document.querySelector('[data-feedback-text]'); t.value = 'Prueba'; t.dispatchEvent(new Event('input')); document.querySelector('[data-feedback-type=error]').click(); return true; })()");
check('instalada · Info: sugerencias cuenta los caracteres', await ev("document.querySelector('[data-feedback-count]').textContent === '6 / 1500'"));
check('instalada · Info: el tipo elegido queda marcado', await ev("document.querySelector('[data-feedback-type=error]').getAttribute('aria-pressed') === 'true' && document.querySelector('[data-feedback-type=suggestion]').getAttribute('aria-pressed') === 'false'"));
await ev("document.querySelector('[data-bide-view=info] .bide-changelog summary').click(); true");
await ev("document.querySelector('[data-bide-view=info] [data-bide-legal]').click(); true");
check('instalada · Info: abre el aviso legal', (await ev("document.getElementById('legal-panel').open")) === true);
check('instalada · menú: el aviso legal tiene su ✕ visible', await ev("(() => { const r = document.getElementById('legal-close').getBoundingClientRect(); const svg = document.querySelector('#legal-close svg').getBoundingClientRect(); return r.width >= 40 && r.height >= 40 && svg.width >= 16; })()"));
await ev("document.getElementById('legal-close').click(); true");
check('instalada · Info: el aviso legal se cierra', (await ev("document.getElementById('legal-panel').open")) === false);

await ev("(() => { const s = document.querySelector('[data-bide-lang-select]'); s.value = 'eu'; s.dispatchEvent(new Event('change', { bubbles: true })); })(); true");
check('idioma · EU cambia la página y las pestañas', await waitTrue("document.documentElement.lang === 'eu' && document.querySelector('.bide-tabbar [data-bide-tab=favoritos] span').textContent === 'Gogokoak'"));
check('idioma · EU traduce el menú ☰', await ev("document.querySelector('#bide-menu-sheet [data-bide-tab=ajustes] span').textContent === 'Ezarpenak' && document.querySelector('.bide-menu-button').getAttribute('aria-label') === 'Menua ireki'"));
check('idioma · EU traduce las novedades', await waitTrue("document.querySelector('.bide-changelog h3').textContent === 'Berritasunak'"));
check('idioma · EU traduce «Próximamente»', await ev("document.querySelector('.bide-upcoming > h3').textContent === 'Laster' && document.querySelector('.bide-upcoming .bide-upcoming-badge').textContent === 'Garatzen'"));
check('idioma · EU traduce «Apoya Bide+»', await ev("document.querySelector('.bide-settings-app h4:last-of-type').textContent === 'Lagundu Bide+' && document.querySelector('.bide-settings-app .bide-donate-button').textContent === 'Gonbidatu nazazu kafe batera'"));
check('idioma · EU: el tranvía es «Tranbia» en su ficha, en los enlaces de las apps y en las fuentes', await ev("document.querySelector('.tile--tranvia-bilbao .txt strong').textContent === 'Tranbia+' && [...document.querySelectorAll('.bide-apps-links a')].some((a) => a.textContent === 'Tranbia Bilbo+') && [...document.querySelectorAll('.bide-sources li')].some((li) => li.textContent.includes('Datuak: Euskotren (Bilboko tranbia)'))"));
check('idioma · EU traduce las preguntas frecuentes y las sugerencias', await ev("document.querySelector('.bide-faq h3').textContent === 'Ohiko galderak' && document.querySelector('.bide-feedback h3').textContent === 'Iradokizunak eta akatsak'"));
check('idioma · EU queda marcado', (await ev("document.querySelector('[data-bide-lang-select]').value")) === 'eu');
await ev("(() => { const s = document.querySelector('[data-bide-lang-select]'); s.value = 'en'; s.dispatchEvent(new Event('change', { bubbles: true })); })(); true");
check('idioma · EN cambia la página y las pestañas', await waitTrue("document.documentElement.lang === 'en' && document.querySelector('.bide-tabbar [data-bide-tab=favoritos] span').textContent === 'Favourites'"));
check('idioma · EN traduce las novedades, las preguntas y las sugerencias', await ev("document.querySelector('.bide-changelog h3').textContent === \"What's new\" && document.querySelector('.bide-faq h3').textContent === 'Frequently asked questions' && document.querySelector('.bide-feedback h3').textContent === 'Suggestions and bugs'"));
check('idioma · EN traduce «Próximamente»', await ev("document.querySelector('.bide-upcoming > h3').textContent === 'Coming soon' && document.querySelector('.bide-upcoming .bide-upcoming-badge').textContent === 'In development'"));
check('idioma · EN traduce «Apoya Bide+»', await ev("document.querySelector('.bide-settings-app h4:last-of-type').textContent === 'Support Bide+' && document.querySelector('.bide-settings-app .bide-donate-button').textContent === 'Buy me a coffee'"));
check('idioma · EN: el tranvía se llama como en castellano', await ev("document.querySelector('.tile--tranvia-bilbao .txt strong').textContent === 'Tranvía+' && [...document.querySelectorAll('.bide-apps-links a')].some((a) => a.textContent === 'Tranvía Bilbao+')"));
check('idioma · EN queda marcado', (await ev("document.querySelector('[data-bide-lang-select]').value")) === 'en');
await ev("(() => { const s = document.querySelector('[data-bide-lang-select]'); s.value = 'es'; s.dispatchEvent(new Event('change', { bubbles: true })); })(); true");
check('idioma · vuelve a castellano', await waitTrue("document.documentElement.lang === 'es'"));
await ev("I18n.setLang('eu'); true");
await go('/?red=tranvia-bilbao');
check('idioma · EU: la app del tranvía dice «Tranbia» en la cabecera, la pestaña y las fuentes', await ev("document.getElementById('app-title').textContent === 'TRANBIA+' && document.getElementById('app-title-city').textContent === 'BILBO' && document.title.startsWith('Tranbia Bilbo+') && document.querySelector('.attribution').textContent.startsWith('Datuak: Euskotren (Bilboko tranbia)')"));
await ev("I18n.setLang('es'); true");
check('idioma · al volver a castellano, la cabecera y la pestaña vuelven a «Tranvía»', await waitTrue("document.getElementById('app-title').textContent === 'TRANVÍA+' && document.getElementById('app-title-city').textContent === 'BILBAO' && document.title.startsWith('Tranvía Bilbao+') && document.querySelector('.attribution').textContent.startsWith('Datos:')"));
await go('/');

// ===== Ajustes =====
await ev(`(() => { localStorage.setItem('bide-arrival-alerts', JSON.stringify([{ id: '0123456789abcdef01234567', tripKey: 'x', stopId: '4255', minutes: 5, endpoint: 'https://fcm.googleapis.com/fcm/send/x', created: Date.now(), lineCode: 'A3514', headsign: 'GERNIKA', stopName: 'Termibus' }])); return true; })()`);
await ev("document.querySelector('.bide-tabbar [data-bide-tab=ajustes]').click(); true");
check('instalada · Ajustes: se abre como página', await waitTrue(shown('[data-bide-view=ajustes]')));
check('instalada · Ajustes: idioma, notificaciones, sin conexión y datos', await ev("['.bide-lang', '#alerts-toggle', '[data-settings-permission]', '.bide-offline', '[data-settings-delete]'].every((s) => !!document.querySelector('[data-bide-view=ajustes] ' + s))"));
check('instalada · Ajustes: horarios sin conexión, una fila por red (las locales, con su comarca activada)', await ev("document.querySelectorAll('[data-bide-view=ajustes] .bide-offline-item input[type=checkbox]').length === BideNetworks.activeSlugs().length"));

// ===== Ajustes › Redes locales =====
if (await ev('BideNetworks.packs.length > 0')) {
    const pack = await ev('BideNetworks.packs[0].id');
    const sel = `[data-locals-toggle=${pack}]`;
    await ev("document.querySelector('[data-bide-view=ajustes] .bide-locals-link').click(); true");
    check('Redes locales: se abre desde Ajustes, con una ficha por comarca', await waitTrue(`${shown('[data-bide-view=locales]')} && document.querySelectorAll('[data-locals-pack]').length === BideNetworks.packs.length && location.hash === '#locales'`));
    check('Redes locales: cada red con su pueblo y sus líneas', await waitTrue("[...document.querySelectorAll('[data-locals-lines]')].every((cell) => / · \\d+ l[ií]neas?$/.test(cell.textContent))"));
    await ev(`document.querySelector('[data-locals-search]').value = 'zzzz'; document.querySelector('[data-locals-search]').dispatchEvent(new Event('input')); true`);
    check('Redes locales: un pueblo sin red lo dice', await ev("document.querySelectorAll('[data-locals-pack]:not([hidden])').length === 0 && !document.querySelector('[data-locals-none]').hidden"));
    await ev(`document.querySelector('[data-locals-search]').value = ''; document.querySelector('[data-locals-search]').dispatchEvent(new Event('input')); true`);
    await ev(`document.querySelector('${sel}').click(); true`);
    check('Redes locales: al activar la comarca, sus redes se guardan sin conexión', await waitTrue(`BideNetworks.packs[0].networks.every((slug) => !!BideOffline.saved()[slug]) && !document.querySelector('${sel}').disabled`, 20000));
    check('Redes locales: y lo dice en su ficha', await ev(`document.querySelector('[data-locals-status=${pack}]').textContent === I18n.t('bide.locals.saved')`));
    check('Redes locales: y salen en la columna del ordenador', await ev(`BideNetworks.packs[0].networks.every((slug) => !document.querySelector('[data-local-app="' + slug + '"]').hidden)`));
    // Con una vista abierta el inicio no se ve: se mira que esté puesto.
    check('Redes locales: y salen en el inicio, con su chip y en «Todas las redes»', await ev(`!document.querySelector('#locals [data-locals-chip=${pack}]').hidden && BideNetworks.packs[0].networks.every((slug) => !!document.querySelector('#tiles-rest a[data-app="' + slug + '"], #tiles-fav a[data-app="' + slug + '"]'))`));
    // Plegar «Redes locales» en el inicio: queda el título con sus comarcas debajo, y se recuerda.
    await ev("document.getElementById('locals-toggle').click(); true");
    check('Redes locales: el inicio las pliega y deja sus comarcas bajo el título', await ev(`document.getElementById('locals-body').hidden && document.getElementById('locals-toggle').getAttribute('aria-expanded') === 'false' && !document.getElementById('locals-summary').hidden && document.getElementById('locals-summary').textContent.includes(document.querySelector('#locals [data-locals-chip=${pack}]').textContent) && localStorage.getItem('bide-locals-closed') === '1'`));
    await ev("document.getElementById('locals-toggle').click(); true");
    check('Redes locales: y las vuelve a desplegar', await ev("!document.getElementById('locals-body').hidden && document.getElementById('locals-summary').hidden && localStorage.getItem('bide-locals-closed') === null"));
    // «Tus redes» con una red local: al desactivar su comarca se queda guardada detrás y vuelve con ella.
    const slug = await ev('BideNetworks.packs[0].networks[0]');
    const pin = `#tr .tile-pin[data-pin="${slug}"]`;
    await ev(`document.querySelector('${pin}').click(); true`);
    check('Redes locales: una red local puede estar en «Tus redes»', await ev(`!!document.querySelector('#tiles-fav a[data-app="${slug}"]')`));
    await ev("document.querySelector('[data-bide-view=locales] [data-bide-close]').click(); true");
    check('Redes locales: «Volver» vuelve a Ajustes', await waitTrue(`${shown('[data-bide-view=ajustes]')} && location.hash === '#ajustes'`));
    await ev("document.querySelector('[data-bide-view=ajustes] .bide-locals-link').click(); true");
    await waitTrue(shown('[data-bide-view=locales]'));
    await ev(`document.querySelector('${sel}').click(); true`);
    check('Redes locales: al desactivarla se borran y dejan de salir', await waitTrue(`BideNetworks.packs[0].networks.every((slug) => !BideOffline.saved()[slug] && !!document.querySelector('#tiles-local a[data-app="' + slug + '"]') && document.querySelector('[data-local-app="' + slug + '"]').hidden) && !document.querySelector('${sel}').disabled`, 20000));
    const general = await ev('BideNetworks.slugs.find((one) => !BideNetworks.get(one).local)');
    const generalPin = `#tr .tile-pin[data-pin="${general}"]`;
    await ev(`document.querySelector('${generalPin}').click(); document.querySelector('${generalPin}').click(); true`);
    check('Redes locales: desactivada, su red sigue guardada en «Tus redes» aunque se cambien otras', await ev(`JSON.parse(localStorage.getItem('bide_fav_networks')).includes('${slug}') && !!document.querySelector('#tiles-local a[data-app="${slug}"]')`));
    await ev(`BideNetworks.setPack('${pack}', true); true`);
    check('Redes locales: y vuelve a «Tus redes» al activarla otra vez', await waitTrue(`!!document.querySelector('#tiles-fav a[data-app="${slug}"]')`));
    await ev(`document.querySelector('${pin}').click(); BideNetworks.setPack('${pack}', false); true`);
    await ev("document.querySelector('.bide-tabbar [data-bide-tab=info]').click(); true");
    check('Redes locales: otra pestaña se abre sin dejar Redes locales en el historial', await waitTrue(`${shown('[data-bide-view=info]')} && location.hash === '#info'`));
    await ev('history.back(); true');
    check('Redes locales: y «atrás» vuelve al inicio, como desde cualquier pestaña', await waitTrue(`!${shown('[data-bide-view=info]')} && location.hash === ''`));
    await ev("document.querySelector('.bide-tabbar [data-bide-tab=ajustes]').click(); true");
    await waitTrue(shown('[data-bide-view=ajustes]'));
}
check('instalada · Ajustes: el estado del permiso, con su texto', await ev("(() => { const p = document.querySelector('[data-settings-permission]').textContent; return p.length > 10 && p.indexOf('bide.') === -1; })()"));
check('instalada · Ajustes: el aviso de llegada activo, con línea y parada', await waitTrue("(document.querySelector('[data-settings-arrivals]').textContent || '').includes('A3514 → GERNIKA') && document.querySelector('[data-settings-arrivals-empty]').hidden"));
check('instalada · Ajustes: uno de una vez no dice «todos los días»', await ev("!(document.querySelector('[data-settings-arrivals]').textContent || '').includes('todos los días')"));
await ev("document.querySelector('[data-settings-arrivals] button').click(); true");
check('instalada · Ajustes: cancelar el aviso lo quita', await waitTrue("document.querySelectorAll('[data-settings-arrivals] li').length === 0 && !document.querySelector('[data-settings-arrivals-empty]').hidden && JSON.parse(localStorage.getItem('bide-arrival-alerts')).length === 0"));
await ev(`(() => { localStorage.setItem('bide-arrival-alerts', JSON.stringify([{ id: '0123456789abcdef01234568', tripKey: 'x', stopId: '4255', minutes: 5, repeat: true, endpoint: 'https://fcm.googleapis.com/fcm/send/x', created: Date.now() - 86400000, lineCode: 'A3514', headsign: 'GERNIKA', stopName: 'Termibus' }])); window.dispatchEvent(new CustomEvent('bide:arrival-alerts')); return true; })()`);
check('instalada · Ajustes: uno de todos los días lo dice y no caduca a las 3 horas', await waitTrue("(document.querySelector('[data-settings-arrivals]').textContent || '').includes('5 min antes · todos los días')"));
await ev("localStorage.removeItem('bide-arrival-alerts'); window.dispatchEvent(new CustomEvent('bide:arrival-alerts')); true");
await ev("(() => { const s = document.querySelector('[data-bide-view=ajustes] [data-bide-lang-select]'); s.value = 'en'; s.dispatchEvent(new Event('change', { bubbles: true })); })(); true");
check('instalada · Ajustes: el idioma se cambia desde aquí', await waitTrue("document.documentElement.lang === 'en' && document.querySelector('[data-bide-view=ajustes] h2').textContent === 'Settings'"));
await ev("(() => { const s = document.querySelector('[data-bide-view=ajustes] [data-bide-lang-select]'); s.value = 'es'; s.dispatchEvent(new Event('change', { bubbles: true })); })(); true");
check('instalada · Ajustes: sin desbordar a lo ancho', await ev(noOverflow));
check('instalada · Ajustes: ubicación, la caché y la versión', await ev("['[data-settings-location]', '[data-settings-cache]', '[data-settings-version]'].every((s) => !!document.querySelector('[data-bide-view=ajustes] ' + s))"));
check('instalada · Ajustes: la versión es la de la última novedad', await ev("(() => { const n = document.querySelector('.bide-changelog-entry strong').getAttribute('data-i18n').split('.')[2]; return document.querySelector('[data-settings-version]').textContent.startsWith(n + ' · '); })()"));
check('instalada · Ajustes: la ubicación, aún sin pedir y con su botón', await waitTrue("document.querySelector('[data-settings-location]').getAttribute('data-i18n') === 'bide.settings.locationPrompt' && !document.querySelector('[data-settings-location-ask]').hidden"));
await send('Browser.grantPermissions', { permissions: ['geolocation'], origin: BASE });
check('instalada · Ajustes: al darla, «Permitida» sin recargar', await waitTrue("document.querySelector('[data-settings-location]').getAttribute('data-i18n') === 'bide.settings.locationGranted' && document.querySelector('[data-settings-location-ask]').hidden"));
// Una web no puede quitarse el permiso: «No usar mi ubicación» hace que Bide+ deje de pedirla, y se puede deshacer.
check('instalada · Ajustes: con la ubicación permitida, «No usar mi ubicación»', await ev("!document.querySelector('[data-settings-location-off]').hidden"));
await ev("document.querySelector('[data-settings-location-off]').click(); true");
check('instalada · Ajustes: al no usarla, lo dice y ofrece volver a usarla', await waitTrue("document.querySelector('[data-settings-location]').getAttribute('data-i18n') === 'bide.settings.locationOff' && document.querySelector('[data-settings-location-off]').hidden && document.querySelector('[data-settings-location-ask]').getAttribute('data-i18n') === 'bide.settings.locationOn' && localStorage.getItem('bide_location_off') === '1'"));
await ev("document.querySelector('[data-settings-location-ask]').click(); true");
check('instalada · Ajustes: «Volver a usar la ubicación» la recupera', await waitTrue("localStorage.getItem('bide_location_off') === null && document.querySelector('[data-settings-location]').getAttribute('data-i18n') === 'bide.settings.locationGranted'"));
check('instalada · «Desactivar las notificaciones» se recuerda hasta que se activa algo a mano', await ev("import('/js/push.js').then((m) => { m.setNotificationsOff(true); const off = m.notificationsOff() && localStorage.getItem('bide-notifications-off') === '1'; m.setNotificationsOff(false); return off && !m.notificationsOff(); })"));
check('instalada · Ajustes: sin notificaciones permitidas, no sale «Desactivar»', await ev("document.querySelector('[data-settings-notify-off]').hidden"));
await send('Browser.resetPermissions', {});

// Vaciar la caché: la app se vuelve a bajar entera y se recarga; los horarios sin conexión y el service worker se quedan.
await waitTrue('!!navigator.serviceWorker.controller');
await ev(`(async () => {
    const shell = (await caches.keys()).find((k) => k.startsWith('bizkaibus-shell-'));
    await (await caches.open(shell)).put('/__viejo', new Response('viejo'));
    await (await caches.open('bide-offline')).put('/__prueba-sin-conexion', new Response('ok'));
    window.__antesDeVaciar = true;
    return true;
})()`);
await ev("document.querySelector('[data-settings-cache]').click(); true");
check('caché · se vacía, se vuelve a bajar la app y recarga', await waitTrue(`(async () => {
    if (window.__antesDeVaciar || document.readyState !== 'complete') return false;
    const shell = (await caches.keys()).find((k) => k.startsWith('bizkaibus-shell-'));
    if (!shell) return false;
    const cache = await caches.open(shell);
    return !(await cache.match('/__viejo')) && !!(await cache.match('/js/settings.js'));
})()`, 30000));
check('caché · los horarios sin conexión y el service worker se quedan', await ev("(async () => !!(await (await caches.open('bide-offline')).match('/__prueba-sin-conexion')) && !!(await navigator.serviceWorker.getRegistration()))()"));
await ev("caches.open('bide-offline').then((c) => c.delete('/__prueba-sin-conexion')).then(() => true)");
await ev("document.querySelector('.bide-tabbar [data-bide-tab=avisos]').click(); true");
check('instalada · Avisos: enlaza con Ajustes', await waitTrue("!!document.querySelector('[data-bide-view=avisos] [data-bide-tab=ajustes]')"));
await ev("document.querySelector('[data-bide-view=avisos] [data-bide-tab=ajustes]').click(); true");
check('instalada · Avisos: el enlace abre Ajustes', await waitTrue(shown('[data-bide-view=ajustes]')));
await ev("document.querySelector('.bide-tabbar [data-bide-tab=apps]').click(); true");

await go('/?red=bus');
check('instalada · app: barra de pestañas', await ev(shown('.bide-tabbar')));
check('instalada · app: sin ☰ ni pie', (await ev(shown('#menu-open'))) === false && (await ev(shown('#app-footer'))) === false);
check('instalada · app: se mantiene «Cerca de mí»', await ev(shown('#nearby-btn')));
await ev("document.querySelector('.bide-tabbar [data-bide-tab=ajustes]').click(); true");
check('instalada · app: Ajustes lleva el interruptor de notificaciones', await waitTrue(`${shown('[data-bide-view=ajustes]')} && !!document.querySelector('[data-bide-view=ajustes] #alerts-toggle')`));
await ev("document.querySelector('.bide-tabbar [data-bide-tab=apps]').click(); true");
check('instalada · «Apps» cierra la página abierta', await waitTrue(shown('.layout')));
await ev("document.querySelector('.bide-tabbar [data-bide-tab=apps]').click(); true");
check('instalada · «Apps» vuelve al menú de Bide+', await waitTrue("location.pathname === '/' && location.search === '' && !!document.getElementById('tr')"));

const back = async (wait = 1500) => { await ev('history.back(); true'); await sleep(wait); };
const openStop = async () => {
    await ev(`(() => { const i = document.getElementById('search-input'); i.value = 'moyua'; i.dispatchEvent(new Event('input', { bubbles: true })); document.getElementById('search-form').requestSubmit(); return true; })()`);
    await waitTrue("!!document.querySelector('#search-results .pill')");
    await ev("document.querySelector('#search-results .pill').click(); true");
    return waitTrue("location.pathname.startsWith('/stops/') && !document.getElementById('live-card').hidden");
};
// Con 50 pasos en el historial (el tope de Chrome) el navegador empieza a quitar pasos y «atrás» deja de probar la
// app: las pruebas de «atrás» empiezan con el historial vacío.
await send('Page.resetNavigationHistory');
await go('/?red=bus');
check('atrás · se abre una parada', await openStop());
await waitTrue("!!document.querySelector('#live-more-list button')", 15000);
await ev("document.querySelector('#live-timetable-link:not([hidden]), #live-more-list button').click(); true");
check('atrás · se abre una línea desde la parada', await waitTrue("location.pathname.startsWith('/lines/') && !document.getElementById('timetable-section').hidden"));
await back();
check('atrás · desde la línea vuelve a la parada y cierra el horario', await waitTrue("location.pathname.startsWith('/stops/') && !document.getElementById('live-card').hidden && document.getElementById('timetable-section').hidden"));
await back();
check('atrás · desde la parada vuelve al inicio de la app', await waitTrue("location.pathname === '/' && location.search === '?red=bus' && document.getElementById('live-card').hidden"));
check('atrás · se abre otra vez la parada', await openStop());
await ev("document.getElementById('live-close').click(); true");
check('atrás · el ✕ de la parada vuelve al inicio de la app', await waitTrue("location.search === '?red=bus' && document.getElementById('live-card').hidden"));
await back(2500);
check('atrás · tras el ✕, atrás sale de la app (sin pasos repetidos)', await waitTrue("location.pathname === '/' && location.search === ''"));
await go('/?red=bus');
await ev("document.querySelector('.bide-tabbar [data-bide-tab=favoritos]').click(); true");
await ev("document.querySelector('.bide-tabbar [data-bide-tab=avisos]').click(); true");
await back();
check('atrás · desde Avisos vuelve a la app sin pasar por Favoritos', await waitTrue("!document.documentElement.classList.contains('bide-view-open') && location.hash === ''"));
await ev("document.querySelector('.bide-tabbar [data-bide-tab=info]').click(); true");
await waitTrue("!!document.querySelector('[data-bide-view=info] [data-bide-legal]')");
await ev("document.querySelector('[data-bide-view=info] [data-bide-legal]').click(); true");
check('atrás · se abre el aviso legal sobre Info', await waitTrue("document.getElementById('legal-panel').open"));
await back();
check('atrás · cierra el aviso legal y sigue en Info', await waitTrue("!document.getElementById('legal-panel').open && document.documentElement.classList.contains('bide-view-open')"));
await back();
check('atrás · después cierra Info', await waitTrue("!document.documentElement.classList.contains('bide-view-open')"));
await sleep(500);
await ev("document.querySelector('.bide-tabbar [data-bide-tab=info]').click(); true");
check('instalada · la pestaña activa rellena todo su hueco con el color de la app', await waitTrue("(() => { const t = document.querySelector('.bide-tabbar [data-bide-tab=info]'); if (!t) return false; const c = getComputedStyle(t); return c.backgroundColor !== 'rgba(0, 0, 0, 0)' && c.color === 'rgb(255, 255, 255)' && c.borderRadius === '0px' && t.getBoundingClientRect().height >= 57.5; })()"));
await setStandalone(false);

// ===== Ordenador =====
await desktop();
await go('/stops/4255');
check('ordenador · app: columna de Bide+', await ev(shown('.bide-rail')));
check('ordenador · buscador y «Cerca de mí» justo bajo la cabecera y alineados', await ev("(() => { const h = document.querySelector('.app-container > header').getBoundingClientRect(); const s = document.querySelector('#search-form').getBoundingClientRect(); const n = document.querySelector('.nearby-btn').getBoundingClientRect(); return s.top - h.bottom < 24 && Math.abs(s.top - n.top) < 2 && Math.abs(s.height - n.height) < 2; })()"));
check('ordenador · «Todas las apps» empieza plegado', (await ev(shown('.bide-rail-applist'))) === false);
await ev("document.querySelector('.bide-rail-apps').click(); true");
check('ordenador · al pulsarlo muestra todas las apps (las locales, con su comarca activada)', (await ev(shown('.bide-rail-applist'))) && (await ev("document.querySelectorAll('.bide-rail-applist a:not([hidden])').length === BideNetworks.activeSlugs().length")));
check('ordenador · cada app con su logo', await waitTrue("[...document.querySelectorAll('.bide-rail-applist a:not([hidden]) .bide-app-logo')].filter(img => img.complete && img.naturalWidth > 0).length === BideNetworks.activeSlugs().length"));
check('ordenador · marca la app actual', (await ev("document.querySelector('.bide-rail-applist [aria-current=page]').textContent")) === 'Bizkaibus+');
check('ordenador · favoritos de todas las apps en la columna', await waitTrue("document.querySelectorAll('.bide-rail .bide-fav').length === 3"));
check('ordenador · selector ES | EU en la banda, sin ☰', (await ev(shown('.app-container > header .bide-lang'))) && (await ev(shown('#menu-open'))) === false);
check('ordenador · pie con las apps', (await ev(shown('#app-footer'))) && (await ev(shown('#app-footer .bide-apps-links'))));
check('ordenador · sin línea abierta, explica el hueco del detalle', await ev(shown('#detail-empty')));
await ev("document.querySelector('.bide-rail [data-bide-tab=info]').click(); true");
check('ordenador · Info se abre en el contenido', (await waitTrue(shown('[data-bide-view=info]'))) && (await ev(shown('.layout'))) === false && (await ev(shown('.bide-rail'))));
check('ordenador · sin desbordar a lo ancho', await ev(noOverflow));
await go('/');
check('ordenador · menú: columna de Bide+ sin título en la barra', (await ev(shown('.bide-rail'))) && (await ev(shown('.menu-brand'))) === false);
// Con la lista de apps abierta y Ajustes (largo), al bajar del todo la columna no tapa el pie: se desplaza por dentro.
await ev("(() => { document.querySelector('[data-bide-tab=ajustes]').click(); if (!document.querySelector('.bide-rail-applist').offsetParent) document.querySelector('.bide-rail-apps').click(); return true; })()");
await waitTrue(`${shown('[data-bide-view=ajustes]')} && ${shown('.bide-rail-applist')}`);
await ev('window.scrollTo(0, document.documentElement.scrollHeight); true');
check('ordenador · menú: con todas las apps abiertas la columna no tapa el pie', await waitTrue("(() => { const r = document.querySelector('.bide-rail').getBoundingClientRect(); const f = document.querySelector('.menu-footer').getBoundingClientRect(); return f.height > 0 && r.bottom <= f.top + 1 && r.bottom <= window.innerHeight; })()"));
await go('/');
check('ordenador · menú: idioma a la izquierda y vista a la derecha, en una fila', await ev("(() => { const l = document.querySelector('.bide-lang').getBoundingClientRect(); const v = document.querySelector('.view-toggle').getBoundingClientRect(); return Math.abs(l.top - v.top) < 4 && l.right < v.left && v.right > window.innerWidth * 0.8; })()"));

// ===== Mapa de la red =====
await go('/');
check('menú: enlace al mapa de la red', await ev("!!document.querySelector('a.menu-map-link[href=\"/mapa\"]')"));
await go('/mapa');
check('mapa: carga vacio por defecto', await waitTrue("!!window.BideMap && window.BideMap.loaded().length === 0"));
// De fondo, las teselas de OSM, apagadas; si no llegan, el mapa base propio (si el despliegue lo hizo).
check('mapa: con su fondo', await waitTrue("!!document.querySelector('#network-map .map-osm img.leaflet-tile, #network-map canvas.leaflet-tile')", 15000));
check('mapa: un filtro por red', (await ev("document.querySelectorAll('[data-map-network]').length")) === (await ev("fetch('/map-data/index.json').then(r => r.json()).then(d => d.networks.length)")));
check('mapa: Metro separado en L1 y L2', await ev("fetch('/map-data/metro.json').then(r => r.json()).then(d => d.lines.map(l => l.code).join(',') === 'L1,L2')"));
await ev("window.BideMap.selectLine('metro', 'L1')");
check('mapa: el esquema de la L1 lista sus paradas', await waitTrue("!document.getElementById('map-panel').hidden && document.querySelectorAll('.map-schematic li').length > 20"));
check('mapa: la L1 muestra transbordos (Abando)', await ev("[...document.querySelectorAll('.map-schematic li')].some(li => /Abando/.test(li.textContent) && li.querySelectorAll('.map-chip').length > 0)"));
// Al bajar por la lista, la cabecera (con la X) se queda arriba y la lista pasa por debajo, no por debajo de la X sola.
check('mapa: al bajar por la lista, la cabecera y su X se quedan arriba', await ev("(() => { const body = document.getElementById('map-panel-body'); body.scrollTop = body.scrollHeight; const head = document.querySelector('.map-panel-head').getBoundingClientRect(); const x = document.getElementById('map-panel-close').getBoundingClientRect(); const top = document.getElementById('map-panel').getBoundingClientRect().top; const ok = body.scrollTop > 0 && Math.abs(head.top - top) < 2 && x.top >= head.top && x.bottom <= head.bottom; body.scrollTop = 0; return ok; })()"));
await ev("document.getElementById('map-panel-close').click()");
check('mapa: el panel se cierra', await ev("document.getElementById('map-panel').hidden"));
check('mapa: el selector tiene las líneas de todas las redes', await ev("document.querySelectorAll('#map-line optgroup').length === document.querySelectorAll('[data-map-network]').length && document.querySelectorAll('#map-line option').length > 100"));
await ev("(() => { const s = document.getElementById('map-line'); s.value = 'metro|L2'; s.dispatchEvent(new Event('change')); })()");
check('mapa: elegir una línea en el selector abre su esquema con minutos entre paradas', await waitTrue("!document.getElementById('map-panel').hidden && /Kabiezes/.test(document.getElementById('map-panel-body').textContent) && document.querySelectorAll('.map-schematic .map-min').length > 10"));
check('mapa: en Metro los minutos son los del horario, sin nota', await ev("!document.querySelector('#map-panel-body .map-note') && !document.querySelector('#map-panel-body .map-min-official')"));
await ev("document.getElementById('map-panel-close').click()");
await ev("window.BideMap.selectLine('bus', '3514')");
check('mapa: en Bizkaibus, arriba lo que tardan de verdad los buses y abajo «HO:» el horario oficial, y lo dice', await waitTrue("!document.getElementById('map-panel').hidden && document.querySelectorAll('.map-min > .map-min-official').length > 5 && /^HO: \\d+'$/.test(document.querySelector('.map-min-official').textContent) && (document.querySelector('#map-panel-body .map-note') || {}).textContent === I18n.t('map.minsLearned')", 15000));
await ev("document.getElementById('map-panel-close').click()");
check('mapa: el buscador filtra lineas', await ev("(() => { const inp = document.getElementById('map-search-input'); inp.value = 'L2'; inp.dispatchEvent(new Event('input')); return document.querySelectorAll('.map-search-item').length > 0; })()"));
await ev("document.querySelector('.map-search-item').click()");
check('mapa: elegir una linea en el buscador abre su esquema', await waitTrue("!document.getElementById('map-panel').hidden && /Kabiezes/.test(document.getElementById('map-panel-body').textContent)"));
check('mapa: la línea elegida dibuja un punto en cada parada', await ev("document.querySelectorAll('.map-schematic li').length") > 10);
await ev("document.getElementById('map-panel-close').click()");
check('mapa: el buscador tiene su texto, no la clave', await ev("document.getElementById('map-search-input').placeholder.indexOf('map.') === -1"));
await ev("window.BideMap.search('abando')");
check('mapa: el buscador encuentra estaciones de redes ocultas', await waitTrue("[...document.querySelectorAll('.map-search-item.is-stop')].some(b => /Metro Bilbao/.test(b.textContent))"));
await ev("window.BideMap.search('')");
await ev("(() => { const b = document.querySelector('[data-map-network=renfe]'); b.click(); b.click(); return true; })()");
await sleep(1500);
check('mapa: dos toques seguidos en un filtro lo dejan apagado', await ev("document.querySelector('[data-map-network=renfe]').getAttribute('aria-pressed') === 'false'"));
check('mapa: botones para encender todo el tren y todo el bus', await ev("!!document.getElementById('map-all-rail') && !!document.getElementById('map-all-bus')"));
// Cinco toques seguidos mientras llega la red: una sola descarga, dibujada una vez y quitada del todo al apagarla.
await ev("(() => { const b = document.querySelector('[data-map-network=renfe-ld]'); for (let i = 0; i < 5; i++) b.click(); return true; })()");
check('mapa: cinco toques seguidos dejan Renfe LD encendida y dibujada', await waitTrue("!window.BideMap.drawing() && document.querySelector('[data-map-network=renfe-ld]').getAttribute('aria-pressed') === 'true' && window.BideMap.drawnLines('renfe-ld') > 0", 20000));
await ev("document.querySelector('[data-map-network=renfe-ld]').click()");
check('mapa: y otro toque la quita del mapa', await waitTrue("!window.BideMap.drawing() && window.BideMap.drawnLines('renfe-ld') === 0", 10000));
await ev("document.querySelector('[data-map-network=bus]').click()");
check('mapa: Bizkaibus se carga al activarlo', await waitTrue("window.BideMap.loaded().includes('bus')"));
check('mapa: las líneas no son de un color tan claro que se pierda en el mapa', await ev("fetch('/map-data/bus.json').then(r => r.json()).then(d => d.lines.every(l => { const v = parseInt(l.color.slice(1), 16); const lum = 0.2126 * ((v >> 16) & 255) + 0.7152 * ((v >> 8) & 255) + 0.0722 * (v & 255); return lum < 200; }))"));
// Con una línea elegida, apagar su red la quita también; y al cambiar de idioma se rehace lo que escribe la página.
await ev("window.BideMap.selectLine('metro', 'L1').then(() => true)");
await waitTrue("!window.BideMap.drawing() && !document.getElementById('map-panel').hidden");
await ev("window.I18n.setLang('eu'); true");
check('mapa: al cambiar de idioma, los grupos, los botones y el selector también cambian', await waitTrue("document.getElementById('map-all-rail').textContent === I18n.t('map.allRail') && document.querySelector('.map-section-title').textContent === I18n.t('map.group.rail') && document.querySelector('#map-line option').textContent === I18n.t('map.pickLine') && I18n.getLang() === 'eu'"),
    await ev("[document.getElementById('map-all-rail').textContent, document.querySelector('.map-section-title').textContent, document.querySelector('#map-line option').textContent].join(' | ')"));
await ev("window.I18n.setLang('es'); true");
await ev("document.querySelector('[data-map-network=metro]').click()");
check('mapa: apagar la red de la línea elegida cierra su panel', await waitTrue("!window.BideMap.drawing() && document.getElementById('map-panel').hidden && document.querySelector('[data-map-network=metro]').getAttribute('aria-pressed') === 'false'"));
check('mapa: sin desbordar a lo ancho', await ev(noOverflow));
// Las redes, por grupos: en una columna en el ordenador y en una hoja desde abajo en el móvil. Las paradas de tren,
// metro y tranvía de varias redes juntas son una sola estación (una cápsula con un punto por red y su nombre).
check('mapa: en el ordenador, las redes en una columna, por grupos', await ev(`${shown('.map-networks')} && document.querySelectorAll('[data-map-section]').length >= 2 && !${shown('#map-networks-open')}`));
// Las redes locales (las que traen comarca en el índice) van aparte, en su sección, debajo de su comarca.
const iLocalNetworks = await ev("fetch('/map-data/index.json').then(r => r.json()).then(d => d.networks.filter(n => n.pack).length)");
if (iLocalNetworks > 0) {
    check('mapa: las redes locales, aparte y por comarca, no entre los autobuses', await ev(`document.querySelectorAll('[data-map-section=local] [data-map-network]').length === ${iLocalNetworks} && document.querySelectorAll('[data-map-section=local] .map-pack').length > 1 && !document.querySelector('[data-map-section=bus] [data-map-network=kbus]')`));
}
await ev("(() => { for (const slug of ['metro', 'renfe']) { const b = document.querySelector('[data-map-network=' + slug + ']'); if (b.getAttribute('aria-pressed') !== 'true') b.click(); } return true; })()");
await waitTrue("window.BideMap.loaded().includes('renfe') && window.BideMap.loaded().includes('metro')");
await ev("window.BideMap.search('abando')");
await waitTrue("[...document.querySelectorAll('.map-search-item.is-stop')].some(b => /Metro Bilbao/.test(b.textContent))");
await ev("[...document.querySelectorAll('.map-search-item.is-stop')].find(b => /Metro Bilbao/.test(b.textContent)).click()");
check('mapa: Abando, una sola estación con un punto por red y su nombre', await waitTrue("[...document.querySelectorAll('.map-label.is-station')].some(n => n.textContent === 'Abando') && [...document.querySelectorAll('.map-station')].some(s => s.querySelectorAll('.map-station-dot').length >= 2)", 10000));
await ev("document.getElementById('map-panel-close').click()");
await phone();
await go('/mapa');
check('móvil · mapa: botón «Redes» y un chip por grupo, con la hoja cerrada', await ev(`${shown('#map-networks-open')} && document.querySelectorAll('[data-map-group]').length >= 2 && !document.getElementById('map-networks').classList.contains('is-open')`));
await ev("document.querySelector('[data-map-group=bus]').click()");
check('móvil · mapa: el chip abre la hoja en su pestaña', await waitTrue(`document.getElementById('map-networks').classList.contains('is-open') && document.querySelector('[data-map-tab=bus]').getAttribute('aria-selected') === 'true' && ${shown('[data-map-network=bilbobus]')} && !${shown('[data-map-network=metro]')}`));
await ev("document.getElementById('map-networks-close').click()");
check('móvil · mapa: la hoja se cierra', await ev("!document.getElementById('map-networks').classList.contains('is-open') && document.getElementById('map-networks-backdrop').hidden"));
check('móvil · mapa: sin desbordar a lo ancho', await ev(noOverflow));

// ===== Inglés para quien tiene el móvil en inglés: se ofrece, no se traduce solo =====
await phone();
await go('/?red=bus', 1500);
await ev("localStorage.removeItem('bide_lang'); true");
const englishPhone = await send('Page.addScriptToEvaluateOnNewDocument', { source: "Object.defineProperty(navigator, 'languages', { get: () => ['en-GB', 'en'] });" });
await go('/?red=bus', 3000);
check('idioma · con el móvil en inglés, la página sigue en el idioma del servidor', await ev("document.documentElement.lang === 'es' && document.querySelector('[data-bide-tab=favoritos] span').textContent === 'Favoritos'"));
check('idioma · y un aviso ofrece el inglés, en inglés', await waitTrue("(document.querySelector('.bide-lang-offer-switch') || {}).textContent === 'Continue in English'"));
check('idioma · con el inglés como primera opción y «seguir en este idioma» visible', await ev("(() => { const a = document.querySelector('.bide-lang-offer-actions'); return !!a && a.firstElementChild.classList.contains('bide-lang-offer-switch') && a.lastElementChild.textContent === 'Keep this language'; })()"));
await ev("document.querySelector('.bide-lang-offer-switch').click(); true");
check('idioma · al aceptarlo, la app sale en inglés', await waitTrue("document.documentElement.lang === 'en' && document.querySelector('[data-bide-tab=favoritos] span').textContent === 'Favourites' && location.search.includes('lang=en') && !document.querySelector('.bide-lang-offer')"));
check('idioma · el botón de la cabecera pasa después a francés', await ev("document.getElementById('lang-toggle').textContent.trim() === 'FR'"));
check('idioma · los textos de la red también salen en inglés', await ev("document.getElementById('app-subtitle').textContent.trim() === 'Bizkaibus timetables and real time'"));
await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: englishPhone.identifier });
await ev("localStorage.setItem('bide_lang', 'es'); true");

// ===== Compartir un viaje =====
// El enlace compartido abre la parada con la ficha del viaje, y el botón manda el texto con el enlace.
await phone();
// Paradas con mucho paso, por si a esta hora alguna ya no tiene viajes (de noche queda Metro).
let sharedTrip = null;
let sharedStop = null;
for (const [red, stop] of [['bus', '1137'], ['bus', '356'], ['bus', '4255'], ['metro', '7']]) {
    const data = await (await fetch(`${BASE}/api/stops/${stop}/departures?limit=8&red=${red}`)).json();
    sharedTrip = (data.departures || []).find(d => d.tripKey);
    if (sharedTrip) {
        sharedStop = { red, stop };
        break;
    }
}
if (sharedTrip) {
    await go(`/stops/${sharedStop.stop}?red=${sharedStop.red}&viaje=${encodeURIComponent(sharedTrip.tripKey)}`, 3000);
    check('compartir: el enlace abre la ficha del viaje', await waitTrue("document.getElementById('vehicle-modal').open"));
    check('compartir: la dirección queda sin ?viaje', await ev("!location.search.includes('viaje')"));
    await ev("navigator.share = undefined; navigator.clipboard.writeText = async (text) => { window.__shared = text; }; document.getElementById('modal-share').click(); true");
    check('compartir: el texto lleva la línea y el enlace al viaje', await waitTrue(`(window.__shared || '').includes(${JSON.stringify(sharedTrip.lineCode)}) && (window.__shared || '').includes('/stops/${sharedStop.stop}?') && (window.__shared || '').includes('viaje=')`, 3000));
    // Con el móvil en Nueva York, la hora del texto sigue siendo la de los horarios (Madrid): 12:34, no 06:34.
    const fixedAt = Math.floor(Date.UTC(2026, 10, 15, 11, 34) / 1000);
    const liveTrip = await send('Page.addScriptToEvaluateOnNewDocument', { source: `(() => { const f = window.fetch; window.fetch = async (...a) => { const r = await f(...a); if (!/\\/api\\/vehicles\\//.test(String(a[0]))) return r; const j = await r.clone().json(); j.status = 'live'; for (const s of (j.stops || [])) s.etaAt = ${fixedAt}; return new Response(JSON.stringify(j), { status: 200, headers: { 'content-type': 'application/json' } }); }; })();` });
    await send('Emulation.setTimezoneOverride', { timezoneId: 'America/New_York' });
    await go(`/stops/${sharedStop.stop}?red=${sharedStop.red}&viaje=${encodeURIComponent(sharedTrip.tripKey)}`, 3000);
    await waitTrue("document.getElementById('vehicle-modal').open");
    await ev("window.__shared = ''; navigator.share = undefined; navigator.clipboard.writeText = async (text) => { window.__shared = text; }; document.getElementById('modal-share').click(); true");
    check('compartir: la hora del texto es la de los horarios aunque el móvil esté en otra zona horaria', await waitTrue("(window.__shared || '').includes('12:34')", 3000), await ev('window.__shared'));
    await send('Emulation.setTimezoneOverride', { timezoneId: '' });
    await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: liveTrip.identifier });
    await go(`/stops/${sharedStop.stop}?red=${sharedStop.red}&viaje=${encodeURIComponent(sharedTrip.tripKey)}`, 3000);
    await waitTrue("document.getElementById('vehicle-modal').open");
    await ev("navigator.share = undefined; navigator.clipboard.writeText = async (text) => { window.__shared = text; }; true");
    // Dos opciones en la ficha: el viaje y la parada (el enlace abre sus próximas salidas, sin el viaje).
    check('compartir: la ficha ofrece también compartir la parada', await ev("!document.getElementById('modal-share-stop').hidden"));
    await ev("window.__shared = ''; document.getElementById('modal-share-stop').click(); true");
    check('compartir la parada: su nombre y el enlace a la parada, sin el viaje', await waitTrue(`(window.__shared || '').includes('/stops/${sharedStop.stop}') && !(window.__shared || '').includes('viaje=')`, 3000), await ev('window.__shared'));
    await ev("document.getElementById('vehicle-modal').close(); true");
    await ev("window.__shared = ''; const b = [document.getElementById('live-share'), document.getElementById('platform-share')].find(x => x && x.offsetParent !== null); b && b.click(); true");
    check('compartir la parada: también desde la ficha de la parada', await waitTrue(`(window.__shared || '').includes('/stops/${sharedStop.stop}') && !(window.__shared || '').includes('viaje=')`, 3000), await ev('window.__shared'));

    // Al tocar una notificación, la ficha se abre una sola vez.
    const alertUrl = `/stops/${sharedStop.stop}?red=${sharedStop.red}&viaje=${encodeURIComponent(sharedTrip.tripKey)}&aviso=prueba-${Date.now()}`;
    await go(alertUrl, 3000);
    check('notificación: abre la ficha del viaje', await waitTrue("document.getElementById('vehicle-modal').open"));
    check('notificación: la dirección queda sin ?viaje ni ?aviso', await ev("!location.search.includes('viaje') && !location.search.includes('aviso')"), await ev('location.search'));
    await send('Page.reload');
    await sleep(3000);
    check('notificación: al recargar no vuelve a salir la ficha', await ev("!document.getElementById('vehicle-modal').open"));
    await go(alertUrl, 3000);
    check('notificación: si se vuelve a cargar su dirección, se queda en el inicio, sin la parada ni la ficha', await ev("!document.getElementById('vehicle-modal').open && location.pathname === '/' && !location.search.includes('viaje') && document.getElementById('live-card').hidden"), await ev("location.pathname + location.search"));
    await go(`/stops/${sharedStop.stop}?red=${sharedStop.red}&viaje=${encodeURIComponent(sharedTrip.tripKey)}`, 3000);
    check('compartir: el mismo enlace compartido se puede abrir más veces', await waitTrue("document.getElementById('vehicle-modal').open"));
} else {
    results.push('SKIP compartir: ahora no hay viajes en las paradas de prueba');
}

// ===== Avísame cuando llegue =====
// En local no hay almacén ni servicio de push: se simulan el servidor (clave y avisos) y la suscripción del navegador.
if (sharedTrip) {
    const tripUrl = `/stops/${sharedStop.stop}?red=${sharedStop.red}&viaje=${encodeURIComponent(sharedTrip.tripKey)}`;
    await go(tripUrl, 3000);
    await waitTrue("document.getElementById('vehicle-modal').open");
    check('avisos: sin almacén en el servidor, no se ofrecen', await ev("document.getElementById('modal-notify').hidden"));
    const fakePush = await send('Page.addScriptToEvaluateOnNewDocument', { source: `(() => {
        const realFetch = window.fetch.bind(window);
        window.__alertCalls = [];
        const json = (body) => new Response(JSON.stringify(body), { headers: { 'Content-Type': 'application/json' } });
        window.fetch = async (url, init = {}) => {
            const path = String(url);
            if (path.includes('/api/push/key')) return json({ publicKey: 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4', minutes: [2, 5, 10] });
            if (path.includes('/cancel')) { window.__alertCalls.push({ path, body: init.body }); return json({ status: 'cancelled' }); }
            if (path.includes('/api/push/arrival')) { window.__alertCalls.push({ path, body: init.body }); return json({ status: 'created', id: '0123456789abcdef01234567' }); }
            return realFetch(url, init);
        };
        Object.defineProperty(window, 'Notification', { value: { permission: 'default', requestPermission: async () => 'granted' }, configurable: true });
        const subscription = { endpoint: 'https://fcm.googleapis.com/fcm/send/prueba', options: { applicationServerKey: null }, toJSON() { return { endpoint: this.endpoint, keys: { p256dh: 'x', auth: 'y' } }; }, unsubscribe: async () => true };
        const registration = { pushManager: { getSubscription: async () => null, subscribe: async () => subscription } };
        Object.defineProperty(navigator.serviceWorker, 'ready', { get: () => Promise.resolve(registration), configurable: true });
    })();` });
    await ev("localStorage.removeItem('bide-arrival-alerts'); true");
    await go(tripUrl, 3000);
    await waitTrue("document.getElementById('vehicle-modal').open");
    check('avisos: la ficha ofrece 2, 5 y 10 min', await waitTrue("!document.getElementById('modal-notify').hidden && document.querySelectorAll('[data-notify-minutes]').length === 3"));
    await ev("document.querySelector('[data-notify-minutes=\"5\"]').click(); true");
    check('avisos: al elegir 5 min queda activo', await waitTrue("document.getElementById('modal-notify-status').textContent.includes('5 min') && !document.getElementById('modal-notify-cancel').hidden && document.getElementById('modal-notify-options').hidden"));
    check('avisos: pide al servidor el viaje, la parada y los minutos', await ev(`(() => { const body = JSON.parse((window.__alertCalls[0] || {}).body || '{}'); return body.minutes === 5 && body.repeat === false && body.tripKey === ${JSON.stringify(sharedTrip.tripKey)} && String(body.stopId) === ${JSON.stringify(sharedStop.stop)} && body.subscription.endpoint.startsWith('https://fcm.googleapis.com/'); })()`));
    check('avisos: por defecto avisa una vez y se quita', await ev("document.getElementById('modal-notify-status').textContent.includes('una vez') && document.getElementById('modal-notify-repeat').hidden"));
    await ev("document.getElementById('modal-notify-cancel').click(); true");
    check('avisos: se puede cancelar', await waitTrue("window.__alertCalls.some((call) => call.path.includes('/cancel')) && !document.getElementById('modal-notify-options').hidden"));
    check('avisos: se ofrece «Avisarme todos los días», sin marcar', await ev("!document.getElementById('modal-notify-repeat').hidden && document.getElementById('modal-notify-repeat-input').checked === false"));
    await ev("document.getElementById('modal-notify-repeat-input').click(); document.querySelector('[data-notify-minutes=\"10\"]').click(); true");
    check('avisos: todos los días se pide al servidor y se explica', await waitTrue("window.__alertCalls.filter((call) => !call.path.includes('/cancel')).length === 2 && JSON.parse(window.__alertCalls.filter((call) => !call.path.includes('/cancel'))[1].body).repeat === true && document.getElementById('modal-notify-status').textContent.includes('todos los días')"), await ev("document.getElementById('modal-notify-status').textContent"));
    check('avisos: todos los días queda guardado como tal', await ev("JSON.parse(localStorage.getItem('bide-arrival-alerts') || '[]').some((alert) => alert.repeat === true && alert.minutes === 10)"));
    await ev("document.getElementById('modal-notify-cancel').click(); true");

    // En todas las apps: la ficha de un viaje de cada red ofrece el aviso, también el de todos los días.
    const sampleStops = {
        bus: ['331', '277', '298'],
        metro: ['7'],
        euskotren: ['ES:Euskotren:StopPlace:2802:', 'ES:Euskotren:StopPlace:2590:'],
        'tranvia-bilbao': ['ES:Euskotren:StopPlace:1471:', 'ES:Euskotren:StopPlace:1475:'],
        'tranvia-vitoria': ['ES:Euskotren:StopPlace:1560:', 'ES:Euskotren:StopPlace:1568:'],
        renfe: ['13200'],
        lurraldebus: ['1700', '1704', '1701'],
    };
    for (const [red, stops] of Object.entries(sampleStops)) {
        let sample = null;
        for (const stop of stops) {
            const data = await (await fetch(`${BASE}/api/stops/${encodeURIComponent(stop)}/departures?limit=8&red=${red}`)).json();
            const trip = (data.departures || []).find((d) => d.tripKey && d.etaMinutes > 3);
            if (trip) {
                sample = { stop, trip };
                break;
            }
        }
        if (!sample) {
            results.push(`SKIP avisos en todas las apps: ${red} no tiene viajes ahora`);
            continue;
        }
        await go(`/stops/${encodeURIComponent(sample.stop)}?red=${red}&viaje=${encodeURIComponent(sample.trip.tripKey)}`, 3000);
        check(`avisos en todas las apps: ${red} lo ofrece en la ficha del viaje`, await waitTrue("document.getElementById('vehicle-modal').open && !document.getElementById('modal-notify').hidden && !document.getElementById('modal-notify-options').hidden && !document.getElementById('modal-notify-repeat').hidden"));
    }
    await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: fakePush.identifier });
    await ev("localStorage.removeItem('bide-arrival-alerts'); true");
} else {
    results.push('SKIP avisos: ahora no hay viajes en las paradas de prueba');
}

// ===== Avisos de incidencias por push =====
// Al activarlos se dan al servidor la suscripción, los favoritos de todas las apps y el idioma; al quitarlos, se borran.
const fakeIncidentPush = await send('Page.addScriptToEvaluateOnNewDocument', { source: `(() => {
    const realFetch = window.fetch.bind(window);
    window.__pushCalls = [];
    const json = (body) => new Response(JSON.stringify(body), { headers: { 'Content-Type': 'application/json' } });
    window.fetch = async (url, init = {}) => {
        const path = String(url);
        if (path.includes('/api/push/key')) return json({ publicKey: 'BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4', minutes: [2, 5, 10] });
        if (path.includes('/api/push/incidents')) { window.__pushCalls.push({ path, body: JSON.parse(init.body || '{}') }); if (path.includes('/remove')) return json({ status: 'removed' }); return json({ status: 'saved' }); }
        return realFetch(url, init);
    };
    Object.defineProperty(window, 'Notification', { value: { permission: 'granted', requestPermission: async () => 'granted' }, configurable: true });
    const subscription = { endpoint: 'https://fcm.googleapis.com/fcm/send/incidencias', options: { applicationServerKey: null }, toJSON() { return { endpoint: this.endpoint, keys: { p256dh: 'x', auth: 'y' } }; }, unsubscribe: async () => true };
    const registration = { pushManager: { getSubscription: async () => subscription, subscribe: async () => subscription } };
    Object.defineProperty(navigator.serviceWorker, 'ready', { get: () => Promise.resolve(registration), configurable: true });
})();` });
await go('/?red=bus', 2500);
const savedFavorites = await ev("JSON.stringify([localStorage.getItem('bizkaibus_favorites'), localStorage.getItem('metrobilbao_favorites')])");
await ev(`(async () => { localStorage.setItem('bizkaibus_favorites', JSON.stringify([{ type: 'line', refId: '3513' }])); localStorage.setItem('metrobilbao_favorites', JSON.stringify([{ type: 'stop', refId: '7' }])); localStorage.removeItem('bide-incident-push'); await AlertsStore.set('enabled', false); await AlertsStore.set('mode', null); return true; })()`);
await go('/?red=bus', 2500);
await ev("document.getElementById('alerts-toggle').click(); true");
check('incidencias: al activarlas quedan con push y lo dice', await waitTrue("document.getElementById('alerts-toggle').checked && document.getElementById('alerts-note').textContent === I18n.t('app.alerts.push')"), await ev("document.getElementById('alerts-note').textContent"));
check('incidencias: el servidor recibe los favoritos de todas las apps y el idioma', await ev(`(() => { const call = window.__pushCalls.find((c) => !c.path.includes('/remove')); if (!call) return false; const f = call.body.favorites; return f.bus.lines[0] === '3513' && f.metro.stops[0] === '7' && call.body.lang === 'es' && call.body.subscription.endpoint.endsWith('/incidencias'); })()`), await ev('JSON.stringify(window.__pushCalls)'));
check('incidencias: con push, la app no mira por su cuenta', (await ev("AlertsStore.get('mode')")) === 'push');
await ev("document.getElementById('alerts-toggle').click(); true");
check('incidencias: al quitarlas se borran del servidor', await waitTrue("!document.getElementById('alerts-toggle').checked && window.__pushCalls.some((c) => c.path.includes('/remove') && c.body.endpoint.endsWith('/incidencias'))"));
// Quien ya los tenía activados sin push pasa a push al abrir la app, sin volver a pedir permiso.
await ev(`(async () => { await AlertsStore.set('enabled', true); await AlertsStore.set('mode', 'local'); localStorage.removeItem('bide-incident-push'); return true; })()`);
await go('/?red=bus', 2500);
check('incidencias: quien las tenía sin push pasa a push solo', await waitTrue("window.__pushCalls.some((c) => !c.path.includes('/remove')) && document.getElementById('alerts-toggle').checked") && (await ev("AlertsStore.get('mode')")) === 'push');
await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: fakeIncidentPush.identifier });
await ev(`(async () => { const [bus, metro] = ${savedFavorites}; const restore = (key, value) => { if (value === null) localStorage.removeItem(key); else localStorage.setItem(key, value); }; restore('bizkaibus_favorites', bus); restore('metrobilbao_favorites', metro); localStorage.removeItem('bide-incident-push'); await AlertsStore.set('enabled', false); await AlertsStore.set('mode', null); return true; })()`);

// ===== Pantalla de una parada =====
await go('/stops/4255', 3000);
check('pantalla: la tarjeta de la parada enlaza a su pantalla', await waitTrue("(document.getElementById('live-screen').getAttribute('href') || '') === '/pantalla/4255'"));
await go('/pantalla/7?red=metro', 3000);
check('pantalla: sale el nombre de la estación', await ev("document.querySelector('.screen-stop').textContent.trim() === 'Abando'"));
check('pantalla: hay salidas o el aviso de que no quedan', await waitTrue("document.querySelectorAll('.screen-row').length > 0 || !document.querySelector('[data-screen-empty]').hidden"));
check('pantalla: el reloj está en marcha', await ev("/^\\d{2}:\\d{2}$/.test(document.querySelector('[data-screen-clock]').textContent)"));
check('pantalla: sin desbordes en el móvil', await ev(noOverflow));
check('pantalla: no se indexa', await ev("document.querySelector('meta[name=robots]').content === 'noindex'"));
check('pantalla: una parada que no existe da 404', (await fetch(`${BASE}/pantalla/no-existe`)).status === 404);

// ===== Pantalla de carga al ir a otra red: la de la red a la que se va, no la de la que se deja =====
await phone();
// bideSplash.arm(dirección) es lo que hace al tocar un enlace (js/splash.js): cambia la pantalla de carga sin irse.
const splashFor = async href => ev(`window.bideSplash.arm(${JSON.stringify(href)}); document.querySelectorAll('.splash').length + ' ' + document.querySelector('.splash').className + ' ' + getComputedStyle(document.querySelector('.splash')).backgroundColor`);
await go('/?red=metro');
check('pantalla de carga: de Metro a Irunbus+, la de Irunbus+ con su rojo', await splashFor('/?red=irunbus') === '1 splash splash--lockup splash--irunbus rgb(201, 55, 43)');
check('pantalla de carga: a Álavabus+, la suya en su color', await splashFor('/?red=alavabus') === '1 splash splash--lockup splash--alavabus rgb(168, 3, 79)');
check('pantalla de carga: a una parada sin ?red=, la de Bizkaibus+ en su verde', await splashFor('/stops/4255') === '1 splash splash--lockup splash--bus rgb(1, 87, 60)');
check('pantalla de carga: al inicio y al mapa, la de Bide+', (await splashFor('/')).startsWith('1 splash splash--bide ') && (await splashFor('/mapa')).startsWith('1 splash splash--bide '));
check('pantalla de carga: a otra línea de Metro, otra vez la suya', await splashFor('/lines/1?red=metro') === '1 splash splash--lockup splash--metro rgb(200, 16, 46)');
await go('/');
check('pantalla de carga: del inicio a Metro, la de Metro con su rojo', await splashFor('/?red=metro') === '1 splash splash--lockup splash--metro rgb(200, 16, 46)');
await go('/?red=metro&tema=miamor');
check('pantalla de carga: en «mi amor», la de otra red también en rosa', await splashFor('/?red=irunbus') === '1 splash splash--lockup splash--irunbus rgb(219, 39, 119)');
await go('/?red=bus&tema=pro', 1500);

// ===== Tema «mi amor»: la misma app que la normal, en rosa =====
await phone();
await go('/?red=bus&tema=miamor');
check('«mi amor»: usa el formato de Bide+', await ev("document.documentElement.classList.contains('bide') && document.documentElement.classList.contains('is-miamor')"));
check('«mi amor»: sus colores, también en otras redes', await ev("getComputedStyle(document.documentElement).getPropertyValue('--primary').trim().toLowerCase() === '#db2777'"));
check('«mi amor»: su subtítulo', await ev("document.getElementById('app-subtitle').textContent === 'Para el amor de mi vida'"));
await go('/?red=metro&tema=miamor');
check('«mi amor»: rosa también en Metro', await ev("getComputedStyle(document.documentElement).getPropertyValue('--primary').trim().toLowerCase() === '#db2777'"));
check('«mi amor»: la cabecera es la de la red abierta, no Bizkaibus', await ev("document.getElementById('app-title').textContent.trim().startsWith('METRO')"));
await go('/');
check('«mi amor»: sigue en el menú de inicio', await ev("document.documentElement.classList.contains('is-miamor') && location.pathname === '/'"));
await go('/mapa');
check('«mi amor»: sigue en el mapa de la red', await ev("document.documentElement.classList.contains('is-miamor')"));
await go('/?red=bus&tema=pro');
check('«mi amor»: ?tema=pro vuelve al tema normal', await ev("!document.documentElement.classList.contains('is-miamor')"));

// ===== Aviso de versión nueva =====
// El servidor dice que hay una versión más nueva que la de este código.
fakeAppVersion = { version: 999, notes: [{ number: 999, date: '2026-12-01', title: 'Prueba de versión', text: 'Lo que trae la versión de prueba.' }] };
await send('Fetch.enable', { patterns: [{ urlPattern: '*/api/app/version*' }] });
await setStandalone(true);
await phone();
await go('/');
check('versión nueva · «1» rojo en la rueda de Ajustes', await waitTrue(`${shown('.bide-tabbar [data-bide-tab=ajustes] .bide-update-badge')} && getComputedStyle(document.querySelector('.bide-tabbar [data-bide-tab=ajustes] .bide-update-badge')).backgroundColor === 'rgb(200, 16, 46)'`));
await ev("document.querySelector('.bide-tabbar [data-bide-tab=ajustes]').click(); true");
check('versión nueva · Ajustes: «Nueva actualización de la app» con lo que trae', await waitTrue(`${shown('[data-settings-update]')} && document.querySelector('[data-settings-update-notes]').textContent.includes('Prueba de versión')`));
check('versión nueva · Ajustes: el «1» también en «Vaciar caché y actualizar»', await ev(shown('[data-settings-update-badge]')));
check('versión nueva · Ajustes: va directo a actualizar, con el aviso entero a la vista', await waitTrue("(() => { const head = document.querySelector('[data-bide-view=ajustes] .bide-view-head').getBoundingClientRect(); const title = document.querySelector('[data-settings-update] .bide-update-title').getBoundingClientRect(); return title.top >= head.bottom && title.top < innerHeight / 2; })()"));
check('versión nueva · sin desbordar a lo ancho', await ev(noOverflow));
await go('/?red=metro');
check('versión nueva · también en cada app', await waitTrue(shown('.bide-tabbar [data-bide-tab=ajustes] .bide-update-badge')));
await setStandalone(false);
await desktop();
await go('/');
check('versión nueva · ordenador: «1» en Ajustes de la columna', await waitTrue(shown('.bide-rail [data-bide-tab=ajustes] .bide-update-badge')));
// La notificación abre Ajustes una sola vez, aunque el sistema vuelva a cargar su dirección.
await go('/?aviso=prueba-version#ajustes');
check('versión nueva · la notificación abre Ajustes y se quita «aviso» de la dirección', await waitTrue(`${shown('[data-bide-view=ajustes]')} && !location.search.includes('aviso')`));
await go('/?aviso=prueba-version#ajustes');
check('versión nueva · si se vuelve a cargar su dirección, se queda en el inicio', await waitTrue("!document.documentElement.classList.contains('bide-view-open') && location.hash === ''"));
fakeAppVersion = null;
await send('Fetch.disable');
await go('/');
await sleep(1500);
check('al día · sin «1» ni aviso de versión nueva', await ev("document.querySelectorAll('[data-bide-tab=ajustes] .bide-update-badge').length === 0 && document.querySelector('[data-settings-update]').hidden"));

// ===== Aviso general: el cartel que publica el dueño desde GitHub =====
const inAnHour = Math.floor(Date.now() / 1000) + 3600;
const noticeTexts = { es: 'Atención: se prevén reducciones de servicio por huelga. Revisa las páginas de tus operadores.', eu: 'Adi: zerbitzu murrizketak espero dira greba dela eta.', en: 'Heads up: reduced services are expected because of a strike.' };
fakeNotice = { notice: { id: 'prueba-1', text: noticeTexts, url: 'https://www.bizkaia.eus/avisos', expiresAt: inAnHour } };
await send('Fetch.enable', { patterns: [{ urlPattern: '*/api/notice*' }] });
await setStandalone(false);
await phone();
await go('/');
check('aviso general · móvil: sale el cartel con su texto', await waitTrue(`${shown('.bide-notice')} && document.querySelector('.bide-notice-text').textContent.includes('reducciones de servicio')`));
check('aviso general · móvil: debajo de la cabecera y sin desbordar a lo ancho', (await ev("document.querySelector('.bide-notice').previousElementSibling === document.querySelector('main > header')")) && (await ev(noOverflow)));
check('aviso general · «Más información» se abre aparte, solo con el enlace del aviso', await ev("(() => { const a = document.querySelector('.bide-notice-link'); return a.href === 'https://www.bizkaia.eus/avisos' && a.target === '_blank' && a.rel === 'noopener noreferrer'; })()"));
await go('/?red=bus');
check('aviso general · también en cada app', await waitTrue(shown('.bide-notice')));
await desktop();
await go('/');
check('aviso general · ordenador: encima de toda la página', await waitTrue(`${shown('.bide-notice')} && document.querySelector('.bide-notice').nextElementSibling === document.querySelector('main')`));
await go('/?red=bus');
check('aviso general · ordenador: también encima de cada app, sin desbordar', (await waitTrue(`${shown('.bide-notice')} && document.querySelector('.bide-notice').nextElementSibling === document.querySelector('main')`)) && (await ev(noOverflow)));
await phone();
await go('/');
await waitTrue(shown('.bide-notice'));
await ev("document.querySelector('.bide-notice-close').click(); true");
check('aviso general · al cerrarlo desaparece', await waitTrue("!document.querySelector('.bide-notice')"));
await go('/');
await sleep(1500);
check('aviso general · cerrado, no vuelve a salir', await ev("!document.querySelector('.bide-notice')"));
await desktop();
await go('/');
await ev("document.querySelector('.bide-rail [data-bide-tab=avisos]').click(); true");
check('aviso general · en Avisos, el primero, aunque se cerrara el cartel y no haya favoritos', await waitTrue("(() => { const card = document.querySelector('[data-bide-alerts] .bide-alert'); return !!card && card.textContent.includes('reducciones de servicio'); })()"));
check('aviso general · en Avisos, con su enlace «Más información» y su título', await ev("(() => { const card = document.querySelector('[data-bide-alerts] .bide-alert'); return !!card.querySelector('.bide-notice-link') && !!document.querySelector('[data-bide-alerts] .bide-group'); })()"));
await phone();
await go('/?red=bus');
await ev("document.getElementById('menu-open').click(); true");
check('aviso general · en las incidencias de cada app, el primero y sin el «no hay incidencias»', await waitTrue("(() => { const first = document.querySelector('#menu-alerts-list li'); return !!first && first.textContent.includes('reducciones de servicio') && document.getElementById('menu-alerts-empty').hidden; })()"));
await ev("document.getElementById('menu-close').click(); true");
fakeNotice = { notice: { ...fakeNotice.notice, id: 'prueba-2' } };
await go('/');
check('aviso general · uno nuevo sí sale aunque se cerrara el anterior', await waitTrue(shown('.bide-notice')));
fakeNotice = { notice: { ...fakeNotice.notice, id: 'prueba-3', expiresAt: Math.floor(Date.now() / 1000) - 5 } };
await go('/');
await sleep(1500);
check('aviso general · pasada su hora de fin, no sale', await ev("!document.querySelector('.bide-notice')"));
fakeNotice = { notice: null };
await go('/');
await sleep(1500);
check('aviso general · sin aviso, no sale nada', await ev("!document.querySelector('.bide-notice')"));

// La página ya trae el cartel puesto. El servidor local lee el aviso de su copia en el directorio temporal (Core\Cache):
// se le deja uno de prueba y al acabar vuelve la que había.
const noticeCopy = join(tmpdir(), 'bizkaibusplus_notice.json');
let previousNotice = null;
if (existsSync(noticeCopy)) previousNotice = readFileSync(noticeCopy);
const pageNotice = { id: 'pagina-1', text: noticeTexts, url: 'https://www.bizkaia.eus/avisos', expiresAt: inAnHour };
// El servidor local deja al navegador usar la página anterior mientras pide la nueva (stale-while-revalidate, que en
// producción se queda en la CDN): se vacía su caché para que llegue la que trae este aviso.
const setPageNotice = async notice => {
    writeFileSync(noticeCopy, JSON.stringify(notice));
    fakeNotice = { notice };
    await send('Network.clearBrowserCache');
};
// Los saltos (layout-shift) de lo que va justo debajo del cartel: el planificador, el buscador o la página entera. Otras
// secciones que aparecen al cargar no cuentan.
const BELOW_NOTICE = 'main, .planner, #search-form';
const shiftScript = (await send('Page.addScriptToEvaluateOnNewDocument', { source: `window.__pushed = 0; new PerformanceObserver((list) => list.getEntries().forEach((entry) => { if (entry.sources.some(({ node }) => node && node.nodeType === 1 && node.matches('${BELOW_NOTICE}'))) window.__pushed += entry.value; })).observe({ type: 'layout-shift', buffered: true });` })).identifier;
const NOT_PUSHED = 'window.__pushed === 0';
await setPageNotice(pageNotice);
for (const [size, setSize] of [['móvil', phone], ['ordenador', desktop]]) {
    await setSize();
    for (const url of ['/', '/?red=bus']) {
        await ev("localStorage.removeItem('bide-notice-closed'); true");
        await go(url);
        check(`aviso en la página · ${size} ${url}: un solo cartel, con su texto`, await waitTrue(`${shown('.bide-notice')} && document.querySelectorAll('.bide-notice').length === 1 && document.querySelector('.bide-notice-text').textContent.includes('reducciones de servicio')`));
        check(`aviso en la página · ${size} ${url}: se queda el que trae la página, sin pintarlo otra vez`, await ev("!!document.querySelector('.bide-notice.bide-notice-wide, .bide-notice.bide-notice-narrow')"));
        check(`aviso en la página · ${size} ${url}: no empuja la página al cargar`, await ev(NOT_PUSHED), String(await ev('window.__pushed')));
    }
}
const rawPage = await (await fetch(`${BASE}/?lang=eu`)).text();
await desktop();
await go('/');
await phone();
check('aviso en la página · al pasar de ordenador a móvil, se coloca debajo de la cabecera', await waitTrue("document.querySelectorAll('.bide-notice').length === 1 && document.querySelector('.bide-notice').previousElementSibling === document.querySelector('main > header')"));
check('aviso en la página · viene en el HTML, en el idioma de la página', (rawPage.match(/zerbitzu murrizketak espero dira greba dela eta/g) || []).length === 3 && rawPage.includes('>Oharra</strong>'));
await phone();
await go('/');
await waitTrue(shown('.bide-notice'));
await ev("document.querySelector('.bide-notice-close').click(); true");
await go('/');
check('aviso en la página · cerrado, no llega a pintarse ni empuja la página', (await ev("document.documentElement.classList.contains('is-notice-over') && !document.querySelector('.bide-notice')")) && (await ev(NOT_PUSHED)));
await ev("localStorage.removeItem('bide-notice-closed'); true");
fakeNotice = { notice: null };
await go('/');
check('aviso en la página · si la página guardada trae uno ya quitado, desaparece', await waitTrue("!!document.documentElement.dataset.notice && !document.querySelector('.bide-notice')"));
fakeNotice = { notice: { ...pageNotice, id: 'pagina-2', text: { es: 'Otro aviso más nuevo' } } };
await go('/');
check('aviso en la página · si ya hay otro más nuevo, sale ese', await waitTrue("document.querySelectorAll('.bide-notice').length === 1 && document.querySelector('.bide-notice-text').textContent === 'Otro aviso más nuevo'"));
await send('Page.removeScriptToEvaluateOnNewDocument', { identifier: shiftScript });
if (previousNotice === null) rmSync(noticeCopy);
if (previousNotice !== null) writeFileSync(noticeCopy, previousNotice);
await send('Network.clearBrowserCache');
fakeNotice = null;
await send('Fetch.disable');

// ===== Renfe: un tren cancelado no es la salida grande y en la lista dice «cancelado» con su hora =====
await setStandalone(false);
await phone();
const nowSeconds = Math.floor(Date.now() / 1000);
const renfeDeparture = (headsign, time, minutes, status, delay) => ({ lineId: '60T0001C1', lineCode: 'C1', lineName: 'Abando-Santurtzi', headsign, tripKey: `60T0001C1-${time.replace(':', '')}-1`, scheduledTime: time, etaMinutes: minutes, etaAt: nowSeconds + minutes * 60, status, delayMinutes: delay, direction: null, platformId: null });
fakeDepartures = { stop: { id: '13200', name: 'Bilbao-Abando' }, platforms: [], directionLabels: null, attribution: 'Datos: Renfe Cercanías', departures: [
    renfeDeparture('Santurtzi', '20:10', 3, 'cancelled', 0),
    renfeDeparture('Muskiz', '20:12', 9, 'live', 4),
    renfeDeparture('Santurtzi', '20:30', 25, 'cancelled', 0),
] };
await send('Fetch.enable', { patterns: [{ urlPattern: '*/departures*' }] });
await go('/stops/13200?red=renfe');
check('Renfe · la salida grande es el tren que viene, no el cancelado', await waitTrue("document.querySelector('#platform-columns .platform-column-headsign').textContent.includes('Muskiz') && document.querySelector('#platform-columns .delay-sub').textContent.includes('4')"));
check('Renfe · en la lista, «cancelado · 20:10»', await waitTrue("[...document.querySelectorAll('#platform-columns .platform-column-list li.is-cancelled')].some((li) => li.textContent.includes(I18n.t('app.list.cancelled', { time: '20:10' })))"));
await go('/pantalla/13200?red=renfe', 2500);
check('Renfe · en la pantalla, el cancelado lleva su hora tachada y «Cancelado», no los minutos', await waitTrue("[...document.querySelectorAll('.screen-row.is-cancelled')].some((li) => li.querySelector('.screen-time').textContent === '20:10' && li.querySelector('.screen-detail').textContent.includes(I18n.t('app.status.cancelled')) && getComputedStyle(li.querySelector('.screen-time')).textDecorationLine === 'line-through')"));

// ===== Bizkaibus: un bus sin datos que el algoritmo da por pasado sigue en la lista, en gris, con la hora de paso =====
const busDeparture = (lineCode, headsign, time, minutes, status, passedTime) => ({ lineId: lineCode.slice(1), lineCode, lineName: 'x', headsign, tripKey: `${lineCode.slice(1)}-914-${time.replace(':', '')}`, scheduledTime: time, etaMinutes: minutes, etaAt: nowSeconds + minutes * 60, status, delayMinutes: 0, direction: null, platformId: null, passedTime });
fakeDepartures = { stop: { id: '3388', name: 'SAN JUAN' }, platforms: [], directionLabels: null, attribution: 'Datos: Bizkaibus', departures: [
    busDeparture('A3514', 'GERNIKA', '12:37', 21, 'live', null),
    busDeparture('A3523', 'LEKEITIO', '12:57', 30, 'live', null),
    busDeparture('A3515', 'BERMEO', '12:13', 6, 'likely_departed', '11:58'),
] };
await go('/stops/3388?red=bus');
check('Bizkaibus · el que puede haber pasado no es la salida grande y sale en la lista, en gris, con «≈ 11:58»', await waitTrue("[...document.querySelectorAll('.live-more-list li.is-likely-past')].some((li) => li.textContent.includes(I18n.t('app.list.likelyPassedAt', { time: '11:58' })))"));
// Un bus sin directo no desaparece al pasar su hora (le pasó a una usuaria: el de las 08:20 se fue a las 08:21 y llegó a
// las 08:22): hasta 5 min sale con su hora, en gris y «Debería haber pasado». Uno en directo pasado se quita a los 45 s.
fakeDepartures = { stop: { id: '1476', name: 'AREETA 9' }, platforms: [], directionLabels: null, attribution: 'Datos: Bizkaibus', departures: [
    busDeparture('A3338', 'GETXO', '12:14', -6, 'scheduled', null),
    busDeparture('A3411', 'BILBAO', '12:20', -2, 'scheduled', null),
    busDeparture('A2151', 'AREETA', '12:21', -1, 'live', null),
    busDeparture('A3459', 'BILBAO', '12:22', -1, 'estimated', null),
    busDeparture('A3451', 'AREETA', '12:40', 18, 'live', null),
] };
await go('/stops/1476?red=bus');
check('Bizkaibus · un bus sin directo pasada su hora sigue de salida grande, con su hora y «Debería haber pasado»', await waitTrue("document.getElementById('live-line').textContent.startsWith('A3411') && document.getElementById('live-minutes').textContent === '12:20' && document.getElementById('live-delay').textContent === I18n.t('app.overdue')"));
check('Bizkaibus · y en la lista, uno estimado pasado sale en gris con «debería haber pasado»', await ev("[...document.querySelectorAll('#live-more-list li.is-likely-past')].some((li) => li.textContent.includes(I18n.t('app.list.overdue', { time: '12:22' })))"));
check('Bizkaibus · uno en directo pasado hace 1 min ya no sale, ni uno sin directo pasado hace 6 min', await ev("['live-line', 'live-more-list'].every((id) => !document.getElementById(id).textContent.includes('A2151') && !document.getElementById(id).textContent.includes('A3338'))"));

// ===== Salidas a demanda (solo paran si se reserva): «A demanda», cómo reservar y el teléfono; las demás, nada =====
const onDemand = { pickup: 'agency', bookingType: 2, lastDay: 1, lastTime: '20:00', noticeMinutes: null, phone: '607151257', url: 'https://example.org/reservas', message: 'Parada a demanda' };
fakeDepartures = { stop: { id: '3388', name: 'SAN JUAN' }, platforms: [], directionLabels: null, attribution: 'Datos: Bizkaibus', departures: [
    { ...busDeparture('A3514', 'GERNIKA', '12:37', 21, 'scheduled', null), onDemand },
    { ...busDeparture('A3523', 'LEKEITIO', '12:57', 30, 'scheduled', null), onDemand: null },
    { ...busDeparture('A3515', 'BERMEO', '13:13', 45, 'scheduled', null), onDemand },
] };
await go('/stops/3388?red=bus');
check('A demanda · en la salida grande, «A demanda», «Reserva el día antes hasta las 20:00» y el teléfono para llamar', await waitTrue("(() => { const p = document.getElementById('live-on-demand'); const a = p.querySelector('a'); return !p.hidden && p.querySelector('.on-demand-tag').textContent === 'A demanda' && p.textContent.includes('Reserva el día antes hasta las 20:00') && !!a && a.getAttribute('href') === 'tel:607151257' && a.textContent === '607 151 257'; })()"), await ev("document.getElementById('live-on-demand').textContent"));
check('A demanda · en la lista, la etiqueta en la que va a demanda y en la normal no', await ev("(() => { const rows = [...document.querySelectorAll('#live-more-list li')]; const tag = (text) => rows.find((li) => li.textContent.includes(text)).querySelector('.on-demand-tag'); return rows.length === 2 && tag('BERMEO').textContent === 'A demanda' && tag('LEKEITIO') === null; })()"));
fakeDepartures = { ...fakeDepartures, departures: fakeDepartures.departures.slice(1, 2) };
await go('/stops/3388?red=bus');
check('A demanda · una salida normal en grande no lleva ni la etiqueta ni cómo reservar', await waitTrue("document.getElementById('live-line').textContent.startsWith('A3523') && document.getElementById('live-on-demand').hidden && !document.querySelector('#live-card .on-demand-tag')"));
fakeDepartures = null;
await send('Fetch.disable');

// ===== Irunbus: una parada donde sus líneas solo terminan; la tarjeta lo dice y enlaza la parada de la que salen =====
// La parada sale de la base de hoy, por la API (la página la pinta el servidor, así que tiene que existir): un final de
// recorrido donde todas sus líneas solo terminan y con una parada cerca de la que salen. Sin un número escrito a mano,
// que el operador puede cambiar (el 21-12-2026 la 1592, «Fermín Calbetón-guilló», pasó a ser la 12004).
const apiJson = async (path) => {
    try {
        const response = await fetch(BASE + path);
        if (!response.ok) return null;
        return await response.json();
    } catch (e) {
        return null;
    }
};
const findTerminus = async (red) => {
    const ends = new Set();
    for (const line of (await apiJson(`/api/lines?red=${red}`))?.lines || []) {
        const route = await apiJson(`/api/lines/${encodeURIComponent(line.id)}/route?red=${red}`);
        for (const pattern of route?.patterns || []) {
            if (pattern.stops.length > 0) ends.add(String(pattern.stops[pattern.stops.length - 1].id));
        }
    }
    // La de más líneas: con una sola, la tarjeta no las lista.
    let best = null;
    for (const stopId of ends) {
        const stop = await apiJson(`/api/stops/${encodeURIComponent(stopId)}?red=${red}`);
        if (stop?.terminusOnly && stop.departureStop && stop.lines.length > (best?.lines.length || 0)) best = stop;
    }
    return best;
};
// «la L3 y la L4» en la página (como linesList de js/app/stop.js) y la distancia como formatDistance de js/app/ui.js.
const linesListJs = (codes) => `(() => { const names = ${JSON.stringify(codes)}.map((code) => I18n.t('app.terminus.line', { line: code })); if (names.length < 2) return names.join(''); return names.slice(0, -1).join(', ') + ' ' + I18n.t('bide.and') + ' ' + names[names.length - 1]; })()`;
const distanceText = (meters) => {
    if (meters < 1000) return `${Math.max(10, Math.round(meters / 10) * 10)} m`;
    return `${(meters / 1000).toFixed(1).replace('.', ',')} km`;
};
// Sin el service worker: las peticiones que hace él no pasan por la interceptación de la página (Fetch.enable).
await send('Network.enable');
await send('Network.setBypassServiceWorker', { bypass: true });
const terminus = await findTerminus('irunbus');
if (!terminus) {
    results.push('SKIP Irunbus · parada donde sus líneas solo terminan: en la base de hoy no hay ninguna con una parada cerca de la que salgan (se saltan sus 4 comprobaciones)');
} else {
    const departureStop = terminus.departureStop;
    const codes = terminus.lines.map((line) => line.code);
    const departing = departureStop.lineCodes || [];
    const named = `${terminus.name} (${terminus.id})`;
    fakeStop = terminus;
    fakeDepartures = { stop: { id: terminus.id, name: terminus.name }, platforms: [], directionLabels: null, attribution: 'Datos: Irunbus', departures: [] };
    await send('Fetch.enable', { patterns: [{ urlPattern: '*/api/stops/*' }] });
    await go(`/stops/${encodeURIComponent(terminus.id)}?red=irunbus`, 3000);
    const terminusText = `I18n.count('app.terminus', ${codes.length}, { lines: ${linesListJs(codes)} })`;
    check(`Irunbus · en ${named}, donde ${codes.join(' y ')} solo terminan: «Aquí terminan…», no «Sin próximas salidas»`, await waitTrue(`document.getElementById('live-headsign').textContent === ${terminusText}`), await ev("document.getElementById('live-headsign').textContent"));
    const vars = JSON.stringify({ stop: departureStop.name, distance: distanceText(departureStop.distanceM) });
    let boardText = `I18n.count('app.terminus.boardAt', ${codes.length}, ${vars})`;
    if (departing.length > 0 && departing.length < codes.length) boardText = `I18n.t('app.terminus.boardLines', { ...${vars}, lines: ${linesListJs(departing)} })`;
    const departureHref = `/stops/${encodeURIComponent(departureStop.id)}?red=irunbus`;
    check(`Irunbus · y enlaza ${departureStop.name} (${departureStop.id}), de la que salen, con lo que hay que andar`, await waitTrue(`${shown('#live-departure-stop')} && document.getElementById('live-departure-stop').textContent === ${boardText} && document.getElementById('live-departure-stop').getAttribute('href').startsWith(${JSON.stringify(departureHref)})`), await ev("document.getElementById('live-departure-stop').textContent"));
    if (codes.length > 1) {
        check('Irunbus · sus líneas, en la lista, sin el azul ni el subrayado de un enlace', await ev("(() => { const a = document.querySelector('#live-more-list a'); return !!a && getComputedStyle(a).textDecorationLine === 'none' && getComputedStyle(a).color === getComputedStyle(a.parentElement).color; })()"));
    } else {
        results.push(`SKIP Irunbus · sus líneas en la lista: en ${named} solo termina una y la tarjeta no las lista`);
    }
    fakeStop = null;
    fakeDepartures = null;
    await ev("window.__sameApp = true; document.getElementById('live-departure-stop').click(); true");
    check('Irunbus · el enlace abre esa parada dentro de la app, como las demás', await waitTrue(`location.pathname === ${JSON.stringify('/stops/' + encodeURIComponent(departureStop.id))} && window.__sameApp === true && !document.getElementById('live-card').hidden && document.getElementById('live-departure-stop').hidden`));
    await send('Fetch.disable');
}

// ===== Parada renumerada por el operador: el favorito con el número viejo pasa al nuevo, sin repetirse =====
// La API da la parada de ahora con el número viejo en oldId (interceptada: no depende de que la base tenga ninguna).
const renumberedStop = (await apiJson('/api/nearby?red=irunbus&lat=43.3393&lon=-1.7882&limit=1'))?.stops?.[0];
if (!renumberedStop) {
    results.push('SKIP favoritos de una parada renumerada: Irunbus no da ninguna parada cerca de su centro');
} else {
    const newId = String(renumberedStop.id);
    fakeStop = { id: renumberedStop.id, name: renumberedStop.name, area: '', lat: renumberedStop.lat, lon: renumberedStop.lon, oldId: 'VIEJA-1', lines: [], terminusOnly: false, departureStop: null };
    fakeDepartures = { stop: { id: renumberedStop.id, name: renumberedStop.name, oldId: 'VIEJA-1' }, platforms: [], directionLabels: null, attribution: 'Datos: Irunbus', departures: [] };
    await send('Fetch.enable', { patterns: [{ urlPattern: '*/api/stops/*' }] });
    await go('/?red=irunbus', 1500);
    await ev(`localStorage.setItem('irunbus_favorites', JSON.stringify([{ type: 'stop', refId: 'VIEJA-1' }, { type: 'line', refId: '3' }])); true`);
    await go('/?red=irunbus', 2000);
    await ev("document.getElementById('menu-favorites-open').click(); true");
    const renamedOnly = JSON.stringify([{ type: 'stop', refId: newId }, { type: 'line', refId: '3' }]);
    check('parada renumerada · en Favoritos, el número viejo pasa al nuevo y su enlace también', await waitTrue(`localStorage.getItem('irunbus_favorites') === ${JSON.stringify(renamedOnly)} && [...document.querySelectorAll('#favorites-list a')].some((a) => a.getAttribute('href').startsWith(${JSON.stringify('/stops/' + encodeURIComponent(newId) + '?red=irunbus')}))`), await ev("localStorage.getItem('irunbus_favorites')"));
    await ev(`localStorage.setItem('irunbus_favorites', JSON.stringify([{ type: 'stop', refId: 'VIEJA-1' }, { type: 'stop', refId: ${JSON.stringify(newId)} }, { type: 'line', refId: '3' }])); true`);
    await go(`/stops/${encodeURIComponent(newId)}?red=irunbus`, 3000);
    check('parada renumerada · al abrirla, el favorito viejo pasa al nuevo sin repetirse (ya estaba) y sale marcado', await waitTrue(`localStorage.getItem('irunbus_favorites') === ${JSON.stringify(renamedOnly)} && document.getElementById('live-favorite').getAttribute('aria-pressed') === 'true'`), await ev("localStorage.getItem('irunbus_favorites')"));
    fakeStop = null;
    fakeDepartures = null;
    await ev("localStorage.removeItem('irunbus_favorites'); true");
    await send('Fetch.disable');
}
await send('Network.setBypassServiceWorker', { bypass: false });
await send('Network.disable');

// ===== El mapa de la línea: su recorrido parada a parada, sin vehículos =====
const mapStops = [{ id: 13200, name: 'Bilbao-Abando', lat: 43.2601, lon: -2.9286 }, { id: 13206, name: 'Ametzola', lat: 43.2545, lon: -2.9437 }];
fakeLineRoute = { line: { id: '60T0001C1', code: 'C1', name: 'Abando -Santurtzi' }, patterns: [{ id: 'p1', headsign: '', stops: mapStops }] };
osmTiles = 'ok';
await send('Fetch.enable', { patterns: [{ urlPattern: '*/route*' }, { urlPattern: OSM_TILES + '*' }] });
await go('/lines/60T0001C1?red=renfe', 3000);
check('mapa de la línea · dibuja el recorrido', await waitTrue("document.querySelectorAll('#line-map path.leaflet-interactive').length === 1"));
check('mapa de la línea · sin vehículos encima', await ev("document.querySelectorAll('#line-map .leaflet-marker-icon').length === 0"));
// De fondo, las teselas de OSM; la librería del mapa base propio (lib/protomaps-leaflet) no se baja si llegan.
check('mapa de la línea · con OSM, sus teselas y sin bajar el mapa base propio', await waitTrue("!!document.querySelector('#line-map img.leaflet-tile-loaded')") && (await ev("!window.protomapsL && !document.querySelector('script[src*=protomaps]')")));
// Con OSM bloqueado, el mapa base propio, como en el mapa de la red. Sin él (lo hace el despliegue:
// .github/scripts/mapa-base.sh), basta con que lo intente: baja su librería y el recorrido sigue a la vista.
osmTiles = 'blocked';
await go('/lines/60T0001C1?red=renfe', 3000);
const ownBasemap = (await fetch(BASE + '/map-data/euskal-herria.pmtiles', { method: 'HEAD' }).catch(() => null))?.ok;
let ownBase = "document.querySelectorAll('#line-map canvas.leaflet-tile').length > 0 && !document.querySelector('#line-map img.leaflet-tile')";
let ownBaseName = 'el mapa base propio (PMTiles)';
if (!ownBasemap) {
    ownBase = '!!window.protomapsL';
    ownBaseName = 'intenta el mapa base propio (no hay PMTiles)';
}
check(`mapa de la línea · sin OSM, ${ownBaseName}`, await waitTrue(`document.querySelectorAll('#line-map path.leaflet-interactive').length === 1 && ${ownBase}`, 15000));
check('mapa de la línea · sin OSM, sigue la atribución de OpenStreetMap', /OpenStreetMap/.test(await ev("document.querySelector('#line-map .leaflet-control-attribution').textContent")));
osmTiles = null;
fakeLineRoute = null;
await send('Fetch.disable');

// ===== Ajustes: borrar los datos del móvil (al final: lo borra todo) =====
await setStandalone(false);
await phone();
// En el móvil el idioma de la cabecera es el botón «EU», pero el selector de Ajustes se tiene que ver (antes salía vacío).
await go('/?red=bus');
await ev("document.querySelector('[data-bide-tab=ajustes]').click(); true");
check('navegador · app: en Ajustes se ve el selector de idioma', await waitTrue("[...document.querySelectorAll('[data-bide-view=ajustes] .bide-lang')].some((e) => e.getClientRects().length > 0)"));
await go('/');
await ev("localStorage.setItem('bizkaibus_favorites', JSON.stringify([{ type: 'stop', refId: '4255' }])); true");
await ev("document.querySelector('.menu-footer [data-bide-tab=ajustes]').click(); true");
check('navegador · Ajustes: se abre desde el pie', await waitTrue(shown('[data-bide-view=ajustes]')));
await ev("document.querySelector('[data-settings-delete]').click(); true");
check('borrar datos: la primera pulsación pide confirmación', await waitTrue("document.querySelector('[data-settings-delete]').getAttribute('data-i18n') === 'bide.settings.deleteConfirm'") && (await ev("localStorage.getItem('bizkaibus_favorites') !== null")));
await ev("document.querySelector('[data-settings-delete]').click(); true");
await sleep(3000);
check('borrar datos: la segunda lo borra y recarga', await waitTrue("document.readyState === 'complete' && localStorage.getItem('bizkaibus_favorites') === null && location.pathname === '/'"));

const bad = results.filter(r => r.startsWith('MAL')).length;
const unique = [...new Set(problems)];
console.log(results.join('\n'));
console.log(`\nRESULTADO bide: ${results.filter(r => r.startsWith('OK')).length} OK, ${bad} MAL, ${unique.length} excepciones`);
for (const p of unique.slice(0, 10)) console.log(' -', p);
ws.close();
let exitCode = 0;
if (bad || unique.length) exitCode = 1;
shutdown(exitCode);
