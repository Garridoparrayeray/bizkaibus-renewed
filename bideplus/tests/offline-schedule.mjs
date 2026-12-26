// Horarios sin conexión: las salidas que calcula js/offline.js con offline-data/<red>.json son las de la API.
// Por cada red se comparan varias paradas: cada salida del horario que da la API para hoy tiene que estar en las del
// móvil. Las del móvil pueden tener de más las de mañana (la API solo mira el día de hoy).
process.env.TZ = 'Europe/Madrid';

import { createRequire } from 'node:module';
import { readFileSync, existsSync } from 'node:fs';
import { resolve } from 'node:path';

const require = createRequire(import.meta.url);
const BideOffline = require('../js/offline.js');
const BASE = (process.env.BASE_URL || 'http://localhost:8011').replace(/\/$/, '');
const DIR = resolve(new URL('..', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1'), 'offline-data');
const STOPS_PER_NETWORK = 8;

const results = [];
const check = (name, ok, extra = '') => {
    let line = `MAL ${name}`;
    if (ok) line = `OK  ${name}`;
    if (extra) line += ' — ' + extra;
    results.push(line);
};

if (!existsSync(resolve(DIR, 'index.json'))) {
    console.log('MAL falta offline-data: php scripts/build-offline-data.php');
    process.exit(1);
}
const index = JSON.parse(readFileSync(resolve(DIR, 'index.json'), 'utf8'));
// Con la regla para subir a demanda (null en las normales), que también tiene que ser la misma.
const key = (d) => `${d.lineCode}|${d.scheduledTime}|${d.platformId}|${JSON.stringify(d.onDemand || null)}`;
const COMPARED = new Set(['scheduled', 'estimated', 'live', 'likely_departed']);

let nightFromToday = 0;
for (const { slug } of index.networks) {
    const data = BideOffline.prepare(JSON.parse(readFileSync(resolve(DIR, slug + '.json'), 'utf8')));
    const stations = [...data.platformsByStation.keys()];
    const stops = Object.keys(data.stops).filter((id) => data.byStop.has(id) && data.stops[id].length < 2);
    const sample = [...stations, ...stops].filter((_, i, all) => i % Math.max(1, Math.floor(all.length / STOPS_PER_NETWORK)) === 0).slice(0, STOPS_PER_NETWORK);
    let same = 0;
    let sameAsTimetable = null;
    const differences = [];
    for (const stopId of sample) {
        const response = await fetch(`${BASE}/api/stops/${encodeURIComponent(stopId)}/departures?limit=20&red=${slug}`);
        if (!response.ok) continue;
        const api = await response.json();
        if (!sameAsTimetable && api.departures.some((d) => d.status === 'scheduled' && !d.tomorrow && !d.unscheduled)) sameAsTimetable = { stopId, api };
        // Los que probablemente ya pasaron van al final, detrás de los de mañana: con un tope corto se quedan fuera.
        const offline = BideOffline.departures(data, stopId, new Date(), 1000);
        const offlineKeys = new Set(offline.departures.map(key));
        // Lo que la API da desde dentro de 2 minutos: lo que ya pasa en este momento depende del directo.
        const expected = api.departures.filter((d) => COMPARED.has(d.status) && d.etaMinutes >= 2 && d.status !== 'live').map(key);
        const missing = expected.filter((k) => !offlineKeys.has(k));
        if (missing.length === 0) same++;
        else differences.push(`${stopId}: ${missing.slice(0, 3).join(', ')}`);
        if (offline.stop.name !== api.stop.name) differences.push(`${stopId}: nombre «${offline.stop.name}» frente a «${api.stop.name}»`);
    }
    check(`${slug}: las salidas guardadas son las del horario (${same}/${sample.length} paradas)`, differences.length === 0, differences.slice(0, 3).join(' | '));
    // «Próximas salidas» da la hora de salida, la misma que el horario de la línea en esa parada.
    if (sameAsTimetable) {
        const scheduled = sameAsTimetable.api.departures.filter((d) => d.status === 'scheduled' && !d.tomorrow && !d.unscheduled).slice(0, 3);
        const notInTimetable = [];
        // Un viaje de hoy que pasa de las 24:00 (de noche, el N12 de Villavesas a las 00:40) sale en el horario de la
        // línea de mañana, en su madrugada: se busca en el de hoy y, si no está, en el de mañana.
        const tomorrow = new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Madrid' }).format(new Date(Date.now() + 24 * 3600 * 1000));
        for (const d of scheduled) {
            const url = `${BASE}/api/lines/${encodeURIComponent(d.lineId)}/timetable?stopId=${encodeURIComponent(sameAsTimetable.stopId)}&red=${slug}`;
            const inTimetable = async (dateParam) => {
                const timetableAt = await (await fetch(url + dateParam)).json();
                return (timetableAt.entries || []).some((entry) => entry.tripKey === d.tripKey && entry.departure === d.scheduledTime);
            };
            if (!(await inTimetable('')) && !(await inTimetable(`&date=${tomorrow}`))) notInTimetable.push(`${d.lineCode} ${d.scheduledTime}`);
        }
        check(`${slug}: «Próximas salidas» da la hora de salida del horario (${scheduled.length} salidas)`, notInTimetable.length === 0, notInTimetable.join(', '));
    }

    // Buscador sin conexión: con el nombre de unas paradas de muestra, las mismas paradas y líneas que /api/search (el
    // orden de dos con el mismo nombre puede cambiar).
    const ids = (list) => list.map((item) => String(item.id)).sort().join(',');
    const queries = sample.map((stopId) => data.stops[stopId][0].split(/\s+/)[0]).filter((word) => word.length >= 3).slice(0, 3);
    queries.push(data.lines[0][1]);
    const searchDiffs = [];
    for (const query of queries) {
        const response = await fetch(`${BASE}/api/search?q=${encodeURIComponent(query)}&red=${slug}`);
        if (!response.ok) continue;
        const api = await response.json();
        const offline = BideOffline.search(data, query, false);
        // Con el tope de 60 lleno, entre nombres igual de largos cada uno puede quedarse con otros: se compara su largo.
        let stopsOf = ids;
        if (api.stops.length >= 60) stopsOf = (list) => list.map((item) => item.name.length).join(',');
        if (stopsOf(offline.stops) !== stopsOf(api.stops) || ids(offline.lines) !== ids(api.lines)) searchDiffs.push(`«${query}»: ${offline.stops.length}/${api.stops.length} paradas, ${offline.lines.length}/${api.lines.length} líneas`);
    }
    check(`${slug}: el buscador sin conexión encuentra lo mismo que el servidor (${queries.length} búsquedas)`, searchDiffs.length === 0, searchDiffs.slice(0, 3).join(' | '));

    // Horario de la línea y paradas de un viaje sin conexión: los de la API para mañana, de 07:00 a 10:00.
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    const day = `${tomorrow.getFullYear()}-${String(tomorrow.getMonth() + 1).padStart(2, '0')}-${String(tomorrow.getDate()).padStart(2, '0')}`;
    const lineId = data.lines[0][0];
    const apiTimetable = await (await fetch(`${BASE}/api/lines/${encodeURIComponent(lineId)}/timetable?date=${day}&hourFrom=07:00&hourTo=10:00&red=${slug}`)).json();
    const offlineTimetable = BideOffline.timetable(data, lineId, { date: tomorrow, from: 7 * 3600, to: 10 * 3600, stopId: null, now: new Date() });
    const entryKeys = (entries) => entries.map((entry) => `${entry.departure} ${entry.tripKey} ${entry.headsign}`).sort().join('\n');
    check(`${slug}: el horario de la línea sin conexión es el de la API (${offlineTimetable.entries.length} salidas)`, entryKeys(offlineTimetable.entries) === entryKeys(apiTimetable.entries), `${offlineTimetable.entries.length} frente a ${apiTimetable.entries.length}`);
    // La madrugada de mañana con los búhos de hoy (salen de las 24:00 en adelante): la API y el móvil los suman igual.
    const nightTrip = data.trips.find((trip) => trip[5] >= 86400);
    if (nightTrip) {
        const nightLine = data.lines[data.patterns[nightTrip[0]][0]][0];
        const nightApi = await (await fetch(`${BASE}/api/lines/${encodeURIComponent(nightLine)}/timetable?date=${day}&hourFrom=00:00&hourTo=05:59&red=${slug}`)).json();
        const nightOffline = BideOffline.timetable(data, nightLine, { date: tomorrow, from: 0, to: 6 * 3600 - 60, stopId: null, now: new Date() });
        const fromToday = nightApi.entries.filter((entry) => Number(entry.tripKey.split('-').pop()) >= 86400).length;
        nightFromToday += fromToday;
        check(`${slug}: la madrugada del horario sin conexión es la de la API, con ${fromToday} viajes del día anterior`, entryKeys(nightOffline.entries) === entryKeys(nightApi.entries), `${nightOffline.entries.length} frente a ${nightApi.entries.length}`);
    }
    const firstTrip = apiTimetable.entries[0];
    if (firstTrip) {
        const apiTrip = await (await fetch(`${BASE}/api/trips/${encodeURIComponent(firstTrip.tripKey)}?red=${slug}`)).json();
        const offlineTrip = BideOffline.tripStops(data, firstTrip.tripKey, '');
        const tripKeys = (trip) => trip.stops.map((stop) => `${stop.name} ${stop.scheduledTime}`).join(',');
        check(`${slug}: las paradas de un viaje sin conexión son las de la API`, offlineTrip !== null && tripKeys(offlineTrip) === tripKeys(apiTrip) && offlineTrip.headsign === apiTrip.headsign, firstTrip.tripKey);
    }
}

check(`la madrugada del horario lleva los viajes del día anterior de las 24:00 en adelante (${nightFromToday})`, nightFromToday > 0);

// Por defecto se guardan todas las redes; quien quita una ya ha elegido las suyas.
const memory = new Map();
globalThis.localStorage = { getItem: (name) => memory.get(name) ?? null, setItem: (name, value) => memory.set(name, String(value)), removeItem: (name) => memory.delete(name) };
check('por defecto se guardan todas las redes', BideOffline.savesAll() === true);
BideOffline.choose();
check('quien quita una red ya no recibe las que falten', BideOffline.savesAll() === false);

// Horas estimadas con los tramos aprendidos (las mismas reglas que el motor sin datos del bus). Viaje de ejemplo que sale
// a las 08:00 y llega a la tercera parada a las 08:40 según el horario, pero a las 08:10 según lo aprendido.
const T = 8 * 3600;
const sample = { timings: [[0, 600, 2400]], estimates: [[0, 300, 600]], estimateTrusted: ['011'], holidays: new Set() };
const trip = [0, 0, T, 0, '1', T, 0, -1];
const thursday = new Date(2026, 10, 5);
const saturday = new Date(2026, 10, 7);
const at = (date, now, data = sample) => BideOffline.arrival(data, trip, 2, date, T + 2400, now);
let r = at(thursday, T + 300);
check('sin conexión, antes de la hora estimada sale «estimado» con esa hora', r.status === 'estimated' && r.etaSeconds === T + 600, JSON.stringify(r));
r = at(thursday, T + 720);
check('sin conexión, si la estimación pasó hace menos de 3 min se deja la hora oficial', r.status === 'scheduled' && r.etaSeconds === T + 2400, JSON.stringify(r));
r = at(thursday, T + 840);
check('sin conexión, horario 30 min más lento y estimación pasada hace 4 min: «puede haber pasado» con la hora oficial y la estimada', r.status === 'likely_departed' && r.etaSeconds === T + 2400 && r.passedSeconds === T + 600, JSON.stringify(r));
r = at(thursday, T + 1500);
check('sin conexión, estimación pasada hace 15 min: sigue «puede haber pasado»', r.status === 'likely_departed', JSON.stringify(r));
r = at(thursday, T + 1500, { ...sample, estimateTrusted: ['000'] });
check('sin conexión, con pocos tramos aprendidos no se dice que ya pasó', r.status === 'scheduled', JSON.stringify(r));
r = at(thursday, T + 1500, { ...sample, estimateTrusted: ['010'] });
check('sin conexión, lo aprendido cuenta hasta esa parada, como en el servidor', r.status === 'scheduled', JSON.stringify(r));
r = at(saturday, T + 300);
check('sin conexión, sin estimación para ese tipo de día sale la hora oficial', r.status === 'scheduled' && r.etaSeconds === T + 2400, JSON.stringify(r));
r = at(thursday, T + 300, { timings: sample.timings });
check('sin conexión, una red sin horas estimadas sale con la hora oficial', r.status === 'scheduled', JSON.stringify(r));

// Festivo entre semana: hora estimada de fin de semana (08:15 en vez de 08:10). Ese día solo van los viajes del
// calendario de solo domingo, que lo añade.
const withHoliday = BideOffline.prepare({
    lines: [['1', 'A1', 'Línea de ejemplo']], patterns: [[0, 'Final', ['S1', 'S2', 'S3']]], timings: [[0, 600, 2400]], stops: {},
    trips: [[0, 0, T, 0, 'w', T, 0, 1], [0, 0, T, 1, 's1', T, 0, 1], [0, 0, T, 1, 's2', T, 0, 1]],
    estimates: [[0, 300, 600], [0, 400, 900]], estimateTrusted: ['011', '011'],
    calendars: [[31, [], ['2026-11-05']], [64, ['2026-11-05'], []], [96, ['2026-11-06'], []]],
});
check('festivos: son los días que añaden los calendarios de solo domingo', withHoliday.holidays.has('2026-11-05') && !withHoliday.holidays.has('2026-11-06'), [...withHoliday.holidays].join(','));
// Como el servidor (ServiceJourney::isHoliday): además, más de la mitad de lo que circula ese día va también los
// domingos. Un viaje de domingo que va también los laborables de Navidad (22-12) no los hace festivos; el 25-12, sin
// los de laborable, sí. Con la mitad justa, no.
const christmas = BideOffline.prepare({
    lines: [['1', 'A1', 'Línea de ejemplo']], patterns: [[0, 'Final', ['S1', 'S2']]], timings: [[0, 600]], stops: {},
    trips: [[0, 0, T, 0, 'w1', T, -1, -1], [0, 0, T, 0, 'w2', T, -1, -1], [0, 0, T, 0, 'w3', T, -1, -1], [0, 0, T, 0, 'w4', T, -1, -1],
        [0, 0, T, 1, 's1', T, -1, -1], [0, 0, T, 2, 'h1', T, -1, -1], [0, 0, T, 2, 'h2', T, -1, -1], [0, 0, T, 3, 'm1', T, -1, -1]],
    calendars: [[31, [], ['2026-12-24', '2026-12-25']], [64, ['2026-12-22', '2026-12-24', '2026-12-25'], []], [64, ['2026-12-25'], []], [31, [], []]],
});
check('festivos: un viaje de domingo que va también un laborable de Navidad no lo hace festivo', !christmas.holidays.has('2026-12-22'), [...christmas.holidays].join(','));
check('festivos: el 25-12, con más de la mitad de los viajes de domingo, sí es festivo', christmas.holidays.has('2026-12-25'), [...christmas.holidays].join(','));
check('festivos: con la mitad justa de viajes de domingo (24-12) no es festivo', !christmas.holidays.has('2026-12-24'), [...christmas.holidays].join(','));
const bothDays = [0, 0, T, 0, '1', T, 0, 1];
r = BideOffline.arrival(withHoliday, bothDays, 2, thursday, T + 2400, T + 300);
check('festivos: un jueves festivo usa la hora estimada de fin de semana', r.status === 'estimated' && r.etaSeconds === T + 900, JSON.stringify(r));
r = BideOffline.arrival(withHoliday, bothDays, 2, new Date(2026, 10, 12), T + 2400, T + 300);
check('festivos: el jueves siguiente, la de laborable', r.status === 'estimated' && r.etaSeconds === T + 600, JSON.stringify(r));

// Marcas sin conexión («ya pasó» / «no ha pasado»), guardadas en el móvil.
const store = new Map();
globalThis.localStorage = { getItem: (k) => store.get(k) ?? null, setItem: (k, v) => store.set(k, String(v)), removeItem: (k) => store.delete(k) };
const net = BideOffline.prepare({
    lines: [['1', 'A1', 'Línea de ejemplo']],
    patterns: [[0, 'Final', ['S1', 'S2', 'S3', 'S4']]],
    timings: [[0, 600, 2400, 2500]],
    estimates: [[0, 300, 600, 700]],
    estimateTrusted: ['0111'],
    trips: [[0, 0, T, 0, '7', T, 0, -1]],
    calendars: [[127, [], []]],
    stops: { S1: ['Uno'], S2: ['Dos'], S3: ['Tres'], S4: ['Cuatro'] },
    lon: {},
    directionReference: null,
});
// Un lunes a jueves desde hoy (el viaje de prueba solo tiene hora estimada en laborable, también al día siguiente): la
// app borra las marcas de antes de ayer, así que con una fecha fija la prueba caducaría.
const markDay = new Date();
while (markDay.getDay() === 0 || markDay.getDay() >= 5) markDay.setDate(markDay.getDate() + 1);
const nowAt = (seconds, days = 0) => new Date(markDay.getFullYear(), markDay.getMonth(), markDay.getDate() + days, 0, 0, seconds);
const statusAt = (stopId, seconds) => BideOffline.departures(net, stopId, nowAt(seconds), 5).departures.map((d) => d.status).join(',');
check('marcas: sin marcas el bus sale estimado en la tercera parada', statusAt('S3', T + 100) === 'estimated', statusAt('S3', T + 100));
let shown = BideOffline.departures(net, 'S2', nowAt(T + 100), 5).departures[0];
BideOffline.mark(shown, 'passed');
check('marcas: «ya pasó» en la segunda parada lo esconde ahí', statusAt('S2', T + 100) === '', statusAt('S2', T + 100));
check('marcas: pero sigue saliendo en la parada siguiente', statusAt('S3', T + 100) === 'estimated', statusAt('S3', T + 100));
const withHidden = BideOffline.departures(net, 'S2', nowAt(T + 100), 5);
check('marcas: la parada sabe cuántos buses escondió la marca', withHidden.hiddenByMarks.length === 1);
BideOffline.unmark(withHidden.hiddenByMarks);
check('marcas: «deshacer» lo devuelve', statusAt('S2', T + 100) === 'estimated', statusAt('S2', T + 100));
check('marcas: sin marca, a los 25 min sale como «probablemente ya pasó»', statusAt('S3', T + 1500) === 'likely_departed', statusAt('S3', T + 1500));
shown = BideOffline.departures(net, 'S3', nowAt(T + 1500), 5).departures[0];
BideOffline.mark(shown, 'coming');
check('marcas: «no ha pasado» lo devuelve con su hora oficial', statusAt('S3', T + 1500) === 'scheduled', statusAt('S3', T + 1500));
const otherDay = BideOffline.departures(net, 'S3', nowAt(T + 1500, 1), 5).departures.map((d) => d.status).join(',');
check('marcas: una marca vale solo para el día de ese viaje', otherDay === 'likely_departed', otherDay);

// Dónde no se sube y dónde se sube a demanda («boardings»): en la segunda parada solo se baja en el viaje 1 y hay que
// avisar en el 2; el 3 es normal. En la ficha del viaje siguen saliendo todas sus paradas.
const rule = { pickup: 'agency', bookingType: 2, lastDay: 1, lastTime: '20:00', noticeMinutes: null, phone: '607151257', url: null, message: null };
const boarding = BideOffline.prepare({
    lines: [['L', '401', 'Línea']], stops: { S1: ['A'], S2: ['B'], S3: ['C'] }, lon: {}, calendars: [[127, [], []]],
    patterns: [[0, 'C', ['S1', 'S2', 'S3']]], timings: [[0, 600, 1200], [0, 600, 1200], [0, 600, 1200]], dwells: [0, 0, 0],
    boardings: [[0, 1, 0], [0, 2, 0], 0], onDemand: [rule],
    trips: [[0, 0, T, 0, '1', T], [0, 1, T + 1800, 0, '2', T + 1800], [0, 2, T + 3600, 0, '3', T + 3600]],
});
const boardingDay = new Date(2026, 10, 5, 7, 0, 0);
const atSecond = BideOffline.departures(boarding, 'S2', boardingDay, 5).departures.filter((d) => !d.tomorrow);
check('sin conexión: donde solo se baja no es una salida, y la de a demanda lleva su regla', atSecond.map((d) => d.scheduledTime).join() === '08:40,09:10' && atSecond[0].onDemand === rule && atSecond[1].onDemand === null, JSON.stringify(atSecond.map((d) => [d.scheduledTime, d.onDemand])));
const boardingTimetable = (stopId) => BideOffline.timetable(boarding, 'L', { date: new Date(2026, 10, 5), from: 0, to: 86340, stopId, now: boardingDay }).entries.map((entry) => entry.departure).join();
check('sin conexión: en el horario de la línea, tampoco sale en esa parada y sí desde la primera', boardingTimetable('S2') === '08:40,09:10' && boardingTimetable(null) === '08:00,08:30,09:00', `${boardingTimetable('S2')} / ${boardingTimetable(null)}`);
const demandTrip = BideOffline.tripStops(boarding, `L-2-${T + 1800}`, 'S2');
check('sin conexión: la ficha del viaje dice en qué parada hay que avisar', demandTrip.stops.length === 3 && demandTrip.stops[1].onDemand === rule && demandTrip.stops[0].onDemand === null);

// La hora de los horarios es la de Madrid aunque el móvil esté en otra zona (Londres, Nueva York, Tokio): a la misma
// hora, las mismas salidas. Viajes de ejemplo de hoy a las 23:50 y a las 24:30 (de madrugada, pero de hoy) y dos que
// solo salen mañana, a las 00:20 (dentro de las 4 horas) y a las 06:00.
const night = BideOffline.prepare({
    lines: [['1', 'N1', 'Línea de noche']],
    patterns: [[0, 'Final', ['S1', 'S2']]],
    timings: [[0, 600]],
    trips: [[0, 0, 85800, 0, '1', 85800, -1, -1], [0, 0, 88200, 0, '2', 88200, -1, -1], [0, 0, 21600, 1, '3', 21600, -1, -1], [0, 0, 1200, 1, '4', 1200, -1, -1]],
    calendars: [[127, [], []], [0, ['2026-11-21'], []]],
    stops: { S1: ['Uno'], S2: ['Dos'] },
    lon: {},
    directionReference: null,
});
const madridNight = new Date('2026-11-20T23:45:00+01:00');
const nightDepartures = (zone) => {
    process.env.TZ = zone;
    return BideOffline.departures(night, 'S1', madridNight, 5).departures.map((d) => `${d.scheduledTime} ${d.etaMinutes} min ${d.etaAt} mañana:${d.tomorrow}`).join(', ');
};
const inMadrid = nightDepartures('Europe/Madrid');
for (const zone of ['Europe/London', 'America/New_York', 'Asia/Tokyo']) {
    const inZone = nightDepartures(zone);
    check(`sin conexión, con el móvil en ${zone} salen las mismas salidas que en Madrid`, inZone === inMadrid, `${inZone} frente a ${inMadrid}`);
}
const nightTimetable = (zone) => {
    process.env.TZ = zone;
    const entries = BideOffline.timetable(night, '1', { date: new Date(2026, 10, 20), from: 23 * 3600, to: 23 * 3600 + 3540, stopId: null, now: madridNight }).entries;
    return entries.map((entry) => `${entry.departure} ${entry.status}`).join(', ');
};
const timetableInTokyo = nightTimetable('Asia/Tokyo');
check('sin conexión, el horario de la línea marca «ya salió» con la hora de Madrid, no la del móvil', timetableInTokyo === nightTimetable('Europe/Madrid') && timetableInTokyo === '23:50 scheduled', timetableInTokyo);
process.env.TZ = 'Europe/Madrid';
// Un viaje de hoy que pasa de las 24:00 sale en minutos, como con conexión: «mañana» es solo el del día siguiente.
const nightTrip = BideOffline.departures(night, 'S1', madridNight, 5).departures.find((d) => d.scheduledTime === '00:30');
check('sin conexión, el de las 24:30 de hoy sale a los 45 min y no como «mañana»', !!nightTrip && nightTrip.etaMinutes === 45 && nightTrip.tomorrow === false, JSON.stringify(nightTrip));
const nextDay = BideOffline.departures(night, 'S1', madridNight, 5).departures.find((d) => d.scheduledTime === '06:00');
check('sin conexión, el que sale mañana sí sale como «mañana»', !!nextDay && nextDay.tomorrow === true, JSON.stringify(nextDay));
// El del día siguiente dentro de las 4 horas (00:20, publicado en el día siguiente) sale en minutos con nextDay, como la API.
const soonNextDay = BideOffline.departures(night, 'S1', madridNight, 5).departures.find((d) => d.scheduledTime === '00:20');
check('sin conexión, el de las 00:20 del día siguiente sale a los 35 min con nextDay y no como «mañana»', !!soonNextDay && soonNextDay.etaMinutes === 35 && soonNextDay.tomorrow === false && soonNextDay.nextDay === true, JSON.stringify(soonNextDay));

const bad = results.filter((r) => r.startsWith('MAL')).length;
console.log(results.join('\n'));
console.log(`\nRESULTADO horarios sin conexión: ${results.length - bad} OK, ${bad} MAL`);
let exitCode = 0;
if (bad) exitCode = 1;
process.exit(exitCode);
