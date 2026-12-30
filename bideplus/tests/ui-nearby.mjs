import { BASE, openPage, sleep } from './browser.mjs';
import { checklist } from './checks.mjs';

const PORT = Number(process.env.CDP_PORT || 9374);

const { send, ev, waitTrue, go, problems, close } = await openPage(PORT, 'bide-nearby-', { settle: 3000 });
const { check, report } = checklist('cerca de mi');

const primeGeolocation = () => Promise.race([ev("new Promise((res) => navigator.geolocation.getCurrentPosition(() => res(true), () => res(false), { maximumAge: 0, timeout: 5000 }))"), sleep(7000).then(() => 'sin respuesta')]);
const resultsText = "(document.querySelector('#search-results .pill') || document.getElementById('search-results') || {}).innerText || ''";

await send('Runtime.enable'); await send('Page.enable');
await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
await send('Browser.grantPermissions', { permissions: ['geolocation'], origin: BASE });

const cases = [
    { key: 'bus', url: '/?red=bus', lat: 43.26347, lon: -2.93506, expect: 'MOYUA', panel: 'live-card' },
    { key: 'metro', url: '/?red=metro', lat: 43.32595, lon: -3.00961, expect: 'Areeta', panel: 'platform-panel' },
    { key: 'euskotren', url: '/?red=euskotren', lat: 43.313179, lon: -1.981685, expect: 'Amara', panel: 'platform-panel' },
    { key: 'tranvia-bilbao', url: '/?red=tranvia-bilbao', lat: 43.254113, lon: -2.921513, expect: 'Atxuri', panel: 'platform-panel' },
    { key: 'tranvia-vitoria', url: '/?red=tranvia-vitoria', lat: 42.876277, lon: -2.679599, expect: 'Abetxuko', panel: 'platform-panel' },
    { key: 'renfe', url: '/?red=renfe', lat: 43.2601304, lon: -2.9285592, expect: 'Abando', panel: 'platform-panel' },
    { key: 'lurraldebus', url: '/?red=lurraldebus', lat: 43.31619, lon: -1.97738, expect: 'Donostia', panel: 'live-card' },
];
for (const c of cases) {
    await send('Emulation.setGeolocationOverride', { latitude: c.lat, longitude: c.lon, accuracy: 20 });
    await go(c.url);
    await primeGeolocation();
    await ev("document.getElementById('nearby-btn').click()");
    check(`${c.key}: aparecen paradas cercanas`, await waitTrue("document.querySelectorAll('#search-results .pill').length > 0"));
    const first = await ev(resultsText);
    check(`${c.key}: la primera parada es la mas cercana`, first.toLowerCase().includes(c.expect.toLowerCase()), first.split('\n')[0]);
    check(`${c.key}: muestra distancia y proxima salida`, /\d+ (m|km) · /.test(first), first.replace(/\n/g, ' | ').slice(0, 100));
    await ev("document.querySelector('#search-results .pill').click()");
    check(`${c.key}: al pulsar se abre la ficha de la parada`, await waitTrue(`!document.getElementById('${c.panel}').hidden`));
}

await send('Emulation.setGeolocationOverride', { latitude: 40.4, longitude: -3.7, accuracy: 20 });
await go('/?red=bus');
await ev("document.getElementById('nearby-btn').click()");
check('ubicacion fuera de la zona: muestra aviso', await waitTrue("(document.querySelector('#search-results .search-message') || {}).innerText?.includes('fuera de la zona') === true"));

// «No usar mi ubicación» de Ajustes: con el permiso dado, «Cerca de mí» no la pide y dice dónde volver a activarla.
await ev("localStorage.setItem('bide_location_off', '1'); true");
await go('/?red=bus');
await ev("window.__pidio = false; const orig = navigator.geolocation.getCurrentPosition.bind(navigator.geolocation); navigator.geolocation.getCurrentPosition = (...a) => { window.__pidio = true; return orig(...a); }; document.getElementById('nearby-btn').click(); true");
check('ubicacion desactivada en Ajustes: no la pide y lo dice', await waitTrue("(document.querySelector('#search-results .search-message') || {}).innerText?.includes('Ajustes') === true && window.__pidio === false"));
await ev("localStorage.removeItem('bide_location_off'); true");

await send('Browser.setPermission', { permission: { name: 'geolocation' }, setting: 'denied', origin: BASE });
await go('/?red=bus');
await ev("document.getElementById('nearby-btn').click()");
check('permiso denegado: muestra aviso', await waitTrue("(document.querySelector('#search-results .search-message') || {}).innerText?.includes('denegado') === true"));

close(report(problems));
