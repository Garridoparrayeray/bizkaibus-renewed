// La salida que se eligió en el planificador («Empezar», js/route/trip.js): /stops/73?linea=tbh:5&salida=…T17:56, el id
// de su línea y su hora del horario en esa parada, con su día (hora de aquí). La parada la saca en grande mientras está
// en la lista y, si ya pasó o no está, la siguiente de esa línea. Si la línea no tiene ninguna, va como siempre.
import { hereNow } from './core.js';

const MINUTES_PER_HOUR = 60;
const SECONDS_PER_MINUTE = 60;
const MINUTES_PER_DAY = 24 * MINUTES_PER_HOUR;
const MILLIS_PER_MINUTE = 60000;
// Pasadas unas horas de la salida elegida, la parada vuelve a ser la de siempre (la pestaña que se queda abierta).
const KEPT_MINUTES = 3 * MINUTES_PER_HOUR;
const DEPARTURE_PATTERN = /^(?:(\d{4})-(\d{2})-(\d{2})T)?(\d{1,2}):(\d{2})$/;
const TIME_PATTERN = /^(\d{1,2}):(\d{2})$/;

// { stopId, line, at (minutos desde 1970 en la hora de aquí; null sin día), minute (del día; null sin hora) }, o null.
let chosen = null;

// Los minutos desde 1970 de la hora de aquí de un instante: así se comparan horas de aquí sin pasar por zonas horarias.
function wallMinutes(millis) {
    const here = hereNow(new Date(millis));
    return Date.parse(here.date + 'T00:00:00Z') / MILLIS_PER_MINUTE + Math.floor(here.seconds / SECONDS_PER_MINUTE);
}

// La salida elegida para esa parada (linea y salida de la dirección). Sin línea no hay nada que elegir; sin hora (o con
// una que no vale), solo la línea. Va por id: el código no sirve (en Álavabus la línea 9 tiene el id 6 y la 12, el 9).
export function chooseTrip(stopId, line, departure) {
    chosen = null;
    if (!line) return;
    chosen = { stopId: String(stopId), line: String(line), at: null, minute: null };
    const match = DEPARTURE_PATTERN.exec(departure || '');
    if (!match || Number(match[4]) > 23 || Number(match[5]) > 59) return;
    chosen.minute = Number(match[4]) * MINUTES_PER_HOUR + Number(match[5]);
    if (!match[1]) return;
    chosen.at = Date.UTC(Number(match[1]), Number(match[2]) - 1, Number(match[3])) / MILLIS_PER_MINUTE + chosen.minute;
}

function stillChosen(stopId) {
    if (!chosen || chosen.stopId !== String(stopId)) return false;
    return chosen.at === null || wallMinutes(Date.now()) <= chosen.at + KEPT_MINUTES;
}

const sameLine = (departure) => String(departure.lineId) === chosen.line;

// La hora del horario de una salida en minutos desde 1970: la vez de esa hora más cercana a cuando se espera (etaAt),
// que un retraso nunca llega a medio día. Así valen las de mañana y las de ayer pasadas las 24:00.
function scheduledAt(departure) {
    const match = TIME_PATTERN.exec(departure.scheduledTime || '');
    if (!match) return null;
    let expected = wallMinutes(Date.now());
    if (Number.isFinite(departure.etaAt)) expected = wallMinutes(departure.etaAt * 1000);
    let at = expected - (expected % MINUTES_PER_DAY) + Number(match[1]) * MINUTES_PER_HOUR + Number(match[2]);
    if (at - expected > MINUTES_PER_DAY / 2) at -= MINUTES_PER_DAY;
    if (expected - at > MINUTES_PER_DAY / 2) at += MINUTES_PER_DAY;
    return at;
}

function isChosenTrip(departure) {
    if (chosen.minute === null || !sameLine(departure)) return false;
    const at = scheduledAt(departure);
    if (at === null) return false;
    if (chosen.at === null) return at % MINUTES_PER_DAY === chosen.minute;
    return at === chosen.at;
}

// La salida elegida en la lista de esa parada, aunque ya no vaya en grande (cancelada o que probablemente ya pasó).
export function isChosenDeparture(departure, stopId) {
    return stillChosen(stopId) && isChosenTrip(departure);
}

// El andén y el sentido de una salida: en una estación (Metro: la línea MB en los dos) la siguiente de la línea puede ir
// al otro lado.
const sideOf = (departure) => `${departure.platformId ?? ''}|${departure.direction ?? ''}`;

// La que va en grande: la elegida si viene (coming, de stop.js) o, si no, la primera que viene de su línea, solo si la
// línea va hacia un solo lado. Devuelve { departure, exact } o null (la parada como siempre).
export function chosenDeparture(departures, stopId, coming) {
    if (!stillChosen(stopId)) return null;
    const ofLine = departures.filter((departure) => coming(departure) && sameLine(departure));
    const exact = ofLine.find(isChosenTrip);
    if (exact) return { departure: exact, exact: true };
    if (ofLine.length === 0 || new Set(ofLine.map(sideOf)).size > 1) return null;
    let next = ofLine[0];
    for (const departure of ofLine) {
        if (departure.etaAt < next.etaAt) next = departure;
    }
    return { departure: next, exact: false };
}

// «Tu viaje» sobre la salida elegida y «Tu línea» sobre la siguiente de su línea, en un elemento propio de la tarjeta.
export function markChosen(label, pick) {
    label.hidden = !pick;
    if (!pick) return;
    label.textContent = I18n.t('app.chosen.line');
    if (pick.exact) label.textContent = I18n.t('app.chosen.trip');
}
