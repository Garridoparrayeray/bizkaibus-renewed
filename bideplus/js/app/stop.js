// Una parada: sus salidas en directo (tarjeta o andenes), refresco periódico y horario guardado sin conexión.
import { FEATURES, HAS_PLATFORMS, NETWORK, NETWORK_SLUG, appHref, el, networkQuery, openOnClick, savedSchedule, state, syncPageContent, whenVisible } from './core.js';
import { favoriteKey, renameFavorite, renumbered, toggleFavorite, updateFavoriteButton } from './favorites.js';
import { departureWhen, escapeHtml, formatDistance, liveBadgeText, onDemandTag, renderOnDemand, setDelaySub, statusLabel } from './ui.js';
import { closeFromButton, closeLiveCard, closeTimetableSection, updateTitle } from './navigation.js';
import { loadTimetable, selectLine } from './timetable.js';
import { DEPARTED_GRACE_MS, openVehicleModal } from './vehicle-modal.js';
import { chosenDeparture, isChosenDeparture, markChosen } from './chosen-trip.js';

// Cuánto sigue saliendo, pasada su hora, una salida sin directo: los buses sin directo llegan a menudo tarde.
const NO_LIVE_GRACE_MS = 5 * 60 * 1000;
const NO_LIVE_STATUSES = ['scheduled', 'estimated'];
import { refreshStopAlerts } from './stop-alerts.js';

const DEPARTURES_REFRESH_MS = 25000;
const DEPARTURES_TICK_MS = 10000;
const ALERTS_WAIT_MS = 2000;

// La ficha de una salida: la de mañana (tomorrow) y la del día de servicio siguiente que sale en unas horas (nextDay,
// los de las 00:xx que algunas redes publican como del día siguiente) solo tienen su horario.
const sheetOf = (departure) => ({ tomorrow: Boolean(departure.tomorrow), nextDay: Boolean(departure.nextDay) });

// Las salidas que se ven, ¿salen del horario guardado (sin conexión)? Solo entonces se puede marcar si un bus pasó.
let offlineView = null;

async function refreshOfflineDepartures() {
    const saved = await savedSchedule();
    if (!saved || !state.currentStop) return;
    const data = BideOffline.departures(saved, state.currentStop.id, new Date(), 20);
    state.lastDepartures = data;
    renderDepartures(data);
}

// «Ya pasó» o, en los que salen como probablemente pasados, «no ha pasado». Sin conexión, sin directo que lo diga.
function offlineMarkButton(departure, button = document.createElement('button')) {
    button.type = 'button';
    button.className = 'offline-mark';
    let kind = 'passed';
    if (departure.status === 'likely_departed') kind = 'coming';
    button.textContent = I18n.t('app.mark.' + kind);
    button.setAttribute('aria-label', `${I18n.t('app.mark.' + kind)}: ${departure.lineCode} ${departure.headsign} ${departure.scheduledTime}`);
    button.onclick = (event) => {
        event.stopPropagation();
        BideOffline.mark(departure, kind);
        refreshOfflineDepartures();
    };
    return button;
}

function renderMarksUndo(button, data) {
    const hidden = (data && data.hiddenByMarks) || [];
    const trips = new Set(hidden.map((h) => h.serviceDay + '|' + h.tripKey));
    button.hidden = !offlineView || trips.size === 0;
    if (button.hidden) return;
    button.textContent = I18n.t('app.mark.undo', { n: trips.size });
    button.onclick = () => {
        BideOffline.unmark(hidden);
        refreshOfflineDepartures();
    };
}

function showOfflineSchedule(isOffline) {
    const message = el.netBanner.querySelector('[data-i18n]');
    let key = 'app.offline.banner';
    if (isOffline) key = 'app.offline.saved';
    message.dataset.i18n = key;
    message.textContent = I18n.t(key);
    if (isOffline) el.netBanner.hidden = false;
}

/*
 * Cada parada que se elige y cada petición de sus salidas lleva su número. Con la red lenta, una respuesta que llega
 * cuando ya se ha elegido otra parada (o cerrado la tarjeta) no pinta nada, no cambia de parada ni toca el historial.
 */
let stopRequest = 0;
let departuresRequest = 0;
// La última petición de salidas pintada (o anulada): las anteriores ya no pintan.
let departuresPainted = 0;

export function forgetStopRequests() {
    stopRequest += 1;
    departuresRequest += 1;
    departuresPainted = departuresRequest;
}

export async function selectStop(stopId) {
    const request = ++stopRequest;
    let stop;
    try {
        stop = await Api.stop(stopId);
    } catch (e) {
        const saved = await savedSchedule();
        if (saved) stop = BideOffline.stop(saved, stopId);
        if (request !== stopRequest) return;
        if (!stop) {
            el.appMain.classList.remove('is-stop-page', 'is-tall');
            return;
        }
    }
    if (request !== stopRequest) return;
    if (renumbered(stop)) stopId = followRenumbered(stop);
    state.currentStop = { id: stop.id, name: stop.name, lines: stop.lines || [], terminusOnly: stop.terminusOnly === true, dropOffOnly: stop.dropOffOnly === true, departureStop: stop.departureStop || null };
    el.liveEmpty.hidden = true;
    updateTitle();
    const screenUrl = '/pantalla/' + encodeURIComponent(stop.id) + networkQuery;
    const planTo = PlannerLink.url('to', NETWORK_SLUG, stop.id, stop.name);
    const planFrom = PlannerLink.url('from', NETWORK_SLUG, stop.id, stop.name);
    if (HAS_PLATFORMS) {
        updateFavoriteButton(el.platformFavorite, 'stop', stop.id);
        el.platformScreen.href = screenUrl;
        el.platformPlanTo.href = planTo;
        el.platformPlanFrom.href = planFrom;
        el.platformPanelStop.textContent = stop.name;
    } else {
        updateFavoriteButton(el.liveFavorite, 'stop', stop.id);
        el.liveScreen.href = screenUrl;
        el.livePlanTo.href = planTo;
        el.livePlanFrom.href = planFrom;
    }
    if (state.currentLine && state.timetableStopId === null) {
        closeTimetableSection();
    }
    if (!window.location.pathname.startsWith('/stops/' + stopId)) {
        // fromNetwork: abierta desde la red; su ✕ vuelve a esa entrada en vez de añadir otra.
        const fromNetwork = !/^\/(stops|lines)\//.test(window.location.pathname);
        history.pushState({ view: 'stop', id: stopId, fromApp: true, fromNetwork }, '', '/stops/' + stopId + networkQuery);
    } else if (!history.state || !history.state.view) {
        history.replaceState({ view: 'stop', id: stopId, fromApp: true }, '', window.location.href);
    }

    await loadDepartures();
    if (request !== stopRequest) return;
    // La tarjeta sustituye al contenido del servidor ya con sus salidas y sus avisos, de una vez: si saliera vacía y se
    // fuera llenando, lo de dentro bajaría a la vista (CLS).
    syncPageContent('stop', stop.id);
    if (HAS_PLATFORMS) el.platformPanel.hidden = false;
    else el.liveCard.hidden = false;
    startDeparturesRefresh();
}

// Una parada pedida con el número que tenía antes de que el operador la renumerara (un favorito, un enlace viejo): el
// favorito y la dirección pasan al número nuevo, que es el que sigue usando la app.
function followRenumbered(stop) {
    const newId = String(stop.id);
    renameFavorite('stop', String(stop.oldId), newId);
    const url = new URL(window.location.href);
    if (url.pathname === '/stops/' + encodeURIComponent(String(stop.oldId))) {
        let entry = history.state;
        if (entry && entry.view === 'stop') entry = { ...entry, id: newId };
        history.replaceState(entry, '', '/stops/' + encodeURIComponent(newId) + url.search + url.hash);
    }
    return newId;
}

function startDeparturesRefresh() {
    stopDeparturesRefresh();
    state.departuresRefreshTimer = setInterval(whenVisible(loadDepartures), DEPARTURES_REFRESH_MS);
    state.departuresTickTimer = setInterval(tickDepartures, DEPARTURES_TICK_MS);
}

export function stopDeparturesRefresh() {
    if (state.departuresRefreshTimer) clearInterval(state.departuresRefreshTimer);
    state.departuresRefreshTimer = null;
    if (state.departuresTickTimer) clearInterval(state.departuresTickTimer);
    state.departuresTickTimer = null;
}

/*
 * Los minutos se calculan con el reloj del dispositivo a partir de la hora absoluta de llegada (etaAt), no con los
 * que calculó el servidor al responder: así una respuesta con unos minutos de antigüedad (caché, pestaña dormida,
 * sin conexión) no muestra un «0 min» que ya pasó.
 */
function freshDepartures(departures) {
    const now = Date.now();
    // Un bus en directo que pasó hace más de 45 s deja de salir: antes seguía 2 min como «0 min» con el bus ya lejos.
    // Uno sin directo (solo su horario o una estimación) no se sabe si ha pasado y a menudo llega un par de minutos
    // tarde: se queda hasta 5 min, en gris, con su hora y «Debería haber pasado» (overdue).
    return (departures || [])
        .filter((d) => {
            if (Number.isFinite(d.etaAt)) return d.etaAt * 1000 >= now - pastGraceMs(d);
            return d.etaMinutes >= -2;
        })
        .map((d) => {
            if (!Number.isFinite(d.etaAt)) return d;
            const overdue = withoutLive(d) && d.etaAt * 1000 < now - DEPARTED_GRACE_MS;
            return { ...d, overdue, etaMinutes: Math.max(0, Math.round((d.etaAt * 1000 - now) / 60000)) };
        });
}

const withoutLive = (d) => NO_LIVE_STATUSES.includes(d.status) && !d.tomorrow;

function pastGraceMs(departure) {
    if (withoutLive(departure)) return NO_LIVE_GRACE_MS;
    return DEPARTED_GRACE_MS;
}

function departuresSignature(departures) {
    return departures.map((d) => `${d.tripKey}:${d.etaMinutes}`).join('|');
}

export function renderDepartures(data) {
    const fresh = { ...data, departures: freshDepartures(data.departures) };
    state.departuresSignature = departuresSignature(fresh.departures);
    offlineView = null;
    if (data.offline === true) offlineView = data;
    if (HAS_PLATFORMS) {
        renderPlatformPanel(fresh);
        renderMarksUndo(el.platformMarksUndo, offlineView);
    } else {
        renderLiveCard(fresh.departures);
        renderMarksUndo(el.liveMarksUndo, offlineView);
    }
}

export async function loadDepartures() {
    if (!state.currentStop) return;
    const request = ++departuresRequest;
    const stopId = state.currentStop.id;
    // De la parada que se ve y más nueva que la última pintada: si cada respuesta tarda más que el refresco, la
    // anterior se pinta igual (antes, cada refresco dejaba sin valor la que venía y no se pintaba ninguna).
    const stillShown = () => request > departuresPainted && String(state.currentStop?.id) === String(stopId);
    // Los avisos de la parada, a la vez que las salidas: se pintan juntos, sin que los avisos lleguen luego y empujen la
    // tarjeta. Si tardan más de ALERTS_WAIT_MS, las salidas no los esperan.
    const alertsReady = Promise.race([refreshStopAlerts(), new Promise((resolve) => setTimeout(resolve, ALERTS_WAIT_MS))]);
    let data;
    try {
        data = await Api.stopDepartures(stopId, 20);
    } catch (e) {
        const saved = await savedSchedule();
        if (saved) data = BideOffline.departures(saved, stopId, new Date(), 20);
        await alertsReady;
        if (!stillShown()) return;
        if (!data) {
            departuresPainted = request;
            state.lastDepartures = null;
            renderDepartures({ departures: [], platforms: [] });
            return;
        }
    }
    await alertsReady;
    if (!stillShown()) return;
    departuresPainted = request;
    showOfflineSchedule(data.offline === true);
    state.lastDepartures = data;
    renderDepartures(data);
}

function tickDepartures() {
    if (!state.currentStop || !state.lastDepartures) return;
    // Solo se repinta si cambia algún minuto, para no mover la lista que el usuario esté desplazando.
    if (departuresSignature(freshDepartures(state.lastDepartures.departures)) !== state.departuresSignature) {
        renderDepartures(state.lastDepartures);
    }
}

function renderStopLines(lines) {
    const single = lines.length === 1;
    el.liveTimetableLink.hidden = lines.length > 1;
    el.liveTimetableLink.disabled = !single;
    el.liveTimetableLink.dataset.lineId = '';
    if (single) el.liveTimetableLink.dataset.lineId = lines[0].id;
    if (lines.length < 2) return;

    for (const line of lines) {
        const li = document.createElement('li');
        const link = document.createElement('a');
        link.href = appHref('lines', line.id);
        link.innerHTML = `<strong>${escapeHtml(line.code)}</strong><span>${escapeHtml(line.name)}</span>`;
        openOnClick(link, () => selectLine(line.id, true));
        li.appendChild(link);
        el.liveMoreList.appendChild(li);
    }
}

// «la L3 y la L4»: cada línea con su artículo (app.terminus.line) y la última unida con «y».
function linesList(codes) {
    const names = codes.map((code) => I18n.t('app.terminus.line', { line: code }));
    if (names.length < 2) return names.join('');
    return `${names.slice(0, -1).join(', ')} ${I18n.t('bide.and')} ${names[names.length - 1]}`;
}

/*
 * Una parada donde las líneas solo terminan (Irunbus 1592, «Fermín Calbetón-guilló»: la L3 y la L4 acaban ahí): en vez
 * de «Sin próximas salidas», que aquí terminan y que no sale ninguna, y un enlace a la más cercana de la que salen. Si
 * de esa no salen todas, el enlace dice cuáles. Igual donde solo se puede bajar (Lurraldebus en Zurriola, Kursaal).
 */
function renderTerminus(stop) {
    const codes = stop.lines.map((line) => line.code);
    if ((!stop.terminusOnly && !stop.dropOffOnly) || codes.length === 0) return false;
    el.liveHeadsign.textContent = I18n.t('app.dropOff');
    if (stop.terminusOnly) el.liveHeadsign.textContent = I18n.count('app.terminus', codes.length, { lines: linesList(codes) });
    const departureStop = stop.departureStop;
    if (!departureStop) return true;
    const vars = { stop: departureStop.name, distance: formatDistance(departureStop.distanceM) };
    let text = I18n.count('app.terminus.boardAt', codes.length, vars);
    const departing = departureStop.lineCodes || [];
    if (departing.length > 0 && departing.length < codes.length) text = I18n.t('app.terminus.boardLines', { ...vars, lines: linesList(departing) });
    el.liveDepartureStop.firstElementChild.textContent = text;
    el.liveDepartureStop.href = appHref('stops', departureStop.id);
    el.liveDepartureStop.dataset.stopId = departureStop.id;
    el.liveDepartureStop.hidden = false;
    return true;
}

// Un bus sin datos que el algoritmo da por pasado: «puede haber pasado · ≈ 11:58», con la hora a la que calcula que pasó.
function likelyPastText(departure) {
    if (departure.passedTime) return I18n.t('app.list.likelyPassedAt', { time: departure.passedTime });
    return I18n.t('app.list.likelyDeparted', { time: departure.scheduledTime });
}

// La salida grande nunca es un bus que probablemente ya pasó (estimación sin datos del bus) ni un tren cancelado, salvo
// que no haya otro.
const coming = (d) => d.status !== 'likely_departed' && d.status !== 'cancelled';

// «Tu viaje» o «Tu línea» encima de la salida grande (chosen-trip.js): se crea la primera vez; sale con una elegida.
function chosenLabel(before) {
    let label = before.previousElementSibling;
    if (label && label.classList.contains('chosen-trip')) return label;
    label = document.createElement('p');
    label.className = 'chosen-trip';
    before.before(label);
    return label;
}

// En la lista, la elegida que ya no va en grande (cancelada o que probablemente pasó) también lo dice.
function markChosenRow(button, departure) {
    if (!isChosenDeparture(departure, state.currentStop.id)) return;
    const tag = document.createElement('small');
    tag.className = 'chosen-trip';
    tag.textContent = I18n.t('app.chosen.trip');
    button.querySelector('span').append(' ', tag);
}

function renderLiveCard(departures) {
    const favoriteIndex = departures.findIndex((d) => coming(d) && state.favoriteKeys.has(favoriteKey('line', d.lineId)));
    let heroIndex = Math.max(0, departures.findIndex(coming));
    if (favoriteIndex !== -1) heroIndex = favoriteIndex;
    // La salida elegida en el planificador (o la siguiente de su línea) va delante de la de una línea favorita.
    const pick = chosenDeparture(departures, state.currentStop.id, coming);
    if (pick) heroIndex = departures.indexOf(pick.departure);
    markChosen(chosenLabel(el.liveLine), pick);
    const departure = departures[heroIndex] || null;
    const others = departures.filter((_, i) => i !== heroIndex);
    el.liveMoreList.innerHTML = '';
    el.liveDepartureStop.hidden = true;
    el.liveOpenDetail.hidden = false;
    el.liveOfflineMarks.hidden = !offlineView;
    el.liveMark.hidden = !offlineView || !departure;
    if (offlineView && departure) offlineMarkButton(departure, el.liveMark);

    renderOnDemand(el.liveOnDemand, departure);
    if (!departure) {
        el.liveTimetableLines.hidden = true;
        el.liveLine.textContent = state.currentStop.name;
        el.liveHeadsign.textContent = I18n.t('app.noUpcomingDepartures');
        // Donde las líneas solo terminan, sin «— min» (no hay salida que contar) y con «Fin de línea» en vez de «Sin datos».
        const terminus = renderTerminus(state.currentStop);
        el.liveOpenDetail.hidden = terminus;
        el.liveMinutes.textContent = '–';
        el.liveMinutes.nextElementSibling.hidden = false;
        setDelaySub(el.liveDelay, null, 0);
        el.liveBadge.textContent = I18n.t('app.noData');
        if (terminus) el.liveBadge.textContent = I18n.t('app.badge.dropOff');
        if (terminus && state.currentStop.terminusOnly) el.liveBadge.textContent = I18n.t('app.badge.terminus');
        el.liveStatusText.textContent = '';
        el.liveStatusDot.className = 'status-dot';
        el.liveIncidentsLink.hidden = true;
        el.liveOpenDetail.disabled = true;
        el.liveOpenDetail.setAttribute('aria-label', I18n.t('app.openDetail'));
        renderStopLines(state.currentStop.lines || []);
        return;
    }

    el.liveTimetableLink.hidden = false;

    const { text, className } = statusLabel(departure.status, departure.delayMinutes, departure);
    el.liveLine.textContent = `${departure.lineCode} · ${departure.headsign}`;
    el.liveHeadsign.textContent = state.currentStop.name;
    el.liveMinutes.textContent = Math.max(departure.etaMinutes, 0);
    el.liveMinutes.nextElementSibling.hidden = false;
    setDelaySub(el.liveDelay, departure.status, departure.delayMinutes, departure.scheduledTime, departure);
    // Hora del horario sin bus en una red con directo: en gris y dicho debajo, no es una hora segura. Pasada su hora,
    // la hora del horario en vez de «0 min», que parece que el bus está en la parada.
    const unconfirmed = (NETWORK.live === true && departure.status === 'scheduled' && !departure.tomorrow) || departure.overdue === true;
    el.liveMinutes.classList.toggle('is-unconfirmed', unconfirmed);
    if (unconfirmed) {
        el.liveDelay.textContent = I18n.t('app.unconfirmed');
        el.liveDelay.classList.add('is-official');
        el.liveDelay.hidden = false;
        if (departure.etaMinutes <= 0) {
            el.liveMinutes.textContent = departure.scheduledTime;
            el.liveMinutes.nextElementSibling.hidden = true;
        }
    }
    // Pasada su hora sin directo: su hora, en gris, y que puede venir con retraso (no ha desaparecido).
    if (departure.overdue) {
        el.liveDelay.textContent = I18n.t('app.overdue');
        el.liveMinutes.textContent = departure.scheduledTime;
        el.liveMinutes.nextElementSibling.hidden = true;
    }
    el.liveBadge.textContent = liveBadgeText(departure.status, departure.etaMinutes, departure.atOrigin);
    el.liveStatusText.textContent = `${departure.lineCode} · ${departure.scheduledTime}`;
    // Hoy ya no sale ninguna más: la hora de la primera de mañana, en vez de cientos de minutos.
    if (departure.tomorrow) {
        el.liveMinutes.textContent = departure.scheduledTime;
        el.liveMinutes.nextElementSibling.hidden = true;
        el.liveBadge.textContent = I18n.t('app.badge.tomorrow');
        el.liveStatusText.textContent = I18n.t('app.noMoreToday');
    }
    el.liveStatusDot.className = `status-dot ${className}`;
    el.liveIncidentsLink.hidden = FEATURES.alerts === 'network';
    el.liveOpenDetail.disabled = false;
    describeOpenDetail();
    el.liveOpenDetail.dataset.tripKey = departure.tripKey ?? '';
    el.liveOpenDetail.dataset.tomorrow = String(Boolean(departure.tomorrow));
    el.liveOpenDetail.dataset.nextDay = String(Boolean(departure.nextDay));
    renderLineButtons(departures, el.liveTimetableLink, el.liveTimetableLines, FEATURES.line_buttons === true, FEATURES.line_buttons === true, departure.lineId);

    for (const other of others) {
        const li = document.createElement('li');
        const button = document.createElement('button');
        button.type = 'button';
        const when = document.createElement('span');
        when.className = 'live-more-when';
        when.textContent = departureWhen(other);
        // Estimada arriba y, debajo y en gris, la hora oficial.
        if (other.status === 'estimated') {
            when.textContent = `≈ ${when.textContent}`;
            const official = document.createElement('small');
            official.textContent = I18n.t('app.list.official', { time: other.scheduledTime });
            when.appendChild(official);
        }
        if (NETWORK.live === true && other.status === 'scheduled') {
            when.classList.add('is-unconfirmed');
        }
        if (other.status === 'likely_departed') {
            when.textContent = likelyPastText(other);
            li.className = 'is-likely-past';
        }
        if (other.overdue) {
            when.textContent = I18n.t('app.list.overdue', { time: other.scheduledTime });
            li.className = 'is-likely-past';
        }
        if (other.status === 'cancelled') {
            when.textContent = I18n.t('app.list.cancelled', { time: other.scheduledTime });
            li.className = 'is-cancelled';
        }
        button.innerHTML = `<strong>${escapeHtml(other.lineCode)}</strong><span>${escapeHtml(other.headsign)}</span>`;
        markChosenRow(button, other);
        if (other.onDemand) button.appendChild(onDemandTag());
        button.appendChild(when);

        button.addEventListener('click', () => openVehicleModal(other.tripKey, sheetOf(other)));

        li.appendChild(button);
        if (offlineView) {
            li.classList.add('has-mark');
            li.appendChild(offlineMarkButton(other));
        }
        el.liveMoreList.appendChild(li);
    }
}

// El botón grande dice lo que enseña (los minutos o la hora, y el retraso) y lo que hace: su etiqueta es lo que oye un
// lector de pantalla en vez de lo que lleva dentro.
function describeOpenDetail() {
    let when = el.liveMinutes.textContent;
    if (!el.liveMinutes.nextElementSibling.hidden) when += el.liveMinutes.nextElementSibling.textContent;
    // Lo que se ve (los minutos y el retraso, tal cual y en ese orden) y luego lo que hace.
    if (!el.liveDelay.hidden && el.liveDelay.textContent) when += ' ' + el.liveDelay.textContent;
    el.liveOpenDetail.setAttribute('aria-label', when + ', ' + I18n.t('app.openDetail'));
}

const PLATFORM_DIRECTIONS = [
    { key: 'toward_reference', labelKey: 'app.platform.direction1' },
    { key: 'away_from_reference', labelKey: 'app.platform.direction2' },
];

// pick: la salida elegida en el planificador o la siguiente de su línea (chosen-trip.js), en grande en su columna.
function renderPlatformColumn(direction, departures, pick) {
    const column = document.createElement('div');
    column.className = 'platform-column';

    if (departures.length === 0) {
        const headsignEl = document.createElement('p');
        headsignEl.className = 'platform-column-headsign';
        headsignEl.textContent = direction.label;
        const empty = document.createElement('p');
        empty.className = 'platform-column-empty';
        empty.textContent = I18n.t('app.noUpcomingDepartures');
        column.append(headsignEl, empty);
        return column;
    }

    let nextIndex = Math.max(0, departures.findIndex(coming));
    if (pick && departures.includes(pick.departure)) nextIndex = departures.indexOf(pick.departure);
    const next = departures[nextIndex];
    const rest = departures.filter((_, i) => i !== nextIndex);

    const headsignEl = document.createElement('p');
    headsignEl.className = 'platform-column-headsign';
    headsignEl.textContent = `→ ${next.headsign}`;
    if (direction.lineCode) headsignEl.textContent = `${direction.lineCode} → ${next.headsign}`;

    const nextButton = document.createElement('button');
    nextButton.type = 'button';
    nextButton.className = 'time-display';
    nextButton.innerHTML = `<span class="platform-column-next"><strong>${Math.max(Number(next.etaMinutes) || 0, 0)}</strong><span>min</span></span><sub class="delay-sub" hidden></sub>`;
    if (next.tomorrow || next.overdue) nextButton.querySelector('.platform-column-next').innerHTML = `<strong>${escapeHtml(next.scheduledTime)}</strong>`;
    setDelaySub(nextButton.querySelector('.delay-sub'), next.status, next.delayMinutes, next.scheduledTime, next);
    if (next.overdue) {
        const sub = nextButton.querySelector('.delay-sub');
        sub.textContent = I18n.t('app.overdue');
        sub.classList.add('is-official');
        sub.hidden = false;
    }
    nextButton.addEventListener('click', () => openVehicleModal(next.tripKey, sheetOf(next)));

    const badge = document.createElement('span');
    badge.className = 'badge';
    badge.textContent = liveBadgeText(next.status, next.etaMinutes, next.atOrigin);
    if (next.tomorrow) badge.textContent = I18n.t('app.badge.tomorrow');

    const { text, className } = statusLabel(next.status, next.delayMinutes, next);
    const dot = document.createElement('span');
    dot.className = `status-dot ${className}`;
    const scheduled = document.createElement('p');
    scheduled.className = 'platform-column-scheduled';
    scheduled.append(dot, `${next.scheduledTime} · ${text}`);

    const onDemand = document.createElement('p');
    onDemand.className = 'on-demand';
    renderOnDemand(onDemand, next);
    column.append(headsignEl, badge, nextButton, scheduled, onDemand);
    if (pick && pick.departure === next) markChosen(chosenLabel(headsignEl), pick);
    if (offlineView) column.appendChild(offlineMarkButton(next));

    if (rest.length > 0) {
        const list = document.createElement('ul');
        list.className = 'platform-column-list';
        for (const departure of rest) {
            const li = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            let when = `${departure.scheduledTime} · ${departureWhen(departure)}`;
            if (departure.tomorrow) when = departureWhen(departure);
            if (departure.status === 'likely_departed') {
                when = likelyPastText(departure);
                li.className = 'is-likely-past';
            }
            if (departure.overdue) {
                when = I18n.t('app.list.overdue', { time: departure.scheduledTime });
                li.className = 'is-likely-past';
            }
            if (departure.status === 'cancelled') {
                when = I18n.t('app.list.cancelled', { time: departure.scheduledTime });
                li.className = 'is-cancelled';
            }
            button.innerHTML = `<span>${escapeHtml(departure.headsign)}</span><span>${escapeHtml(when)}</span>`;
            markChosenRow(button, departure);
            if (departure.onDemand) button.lastElementChild.before(onDemandTag());
            button.addEventListener('click', () => openVehicleModal(departure.tripKey, sheetOf(departure)));
            li.appendChild(button);
            if (offlineView) {
                li.classList.add('has-mark');
                li.appendChild(offlineMarkButton(departure));
            }
            list.appendChild(li);
        }
        column.appendChild(list);
    }

    return column;
}

// Las clases de vehículo con su aviso de andenes sin salidas (app.platform.none.*).
const PLATFORM_KINDS = ['bus', 'metro', 'tram', 'train'];

function renderPlatformPanel(data) {
    el.platformColumns.innerHTML = '';
    const departures = data.departures || [];
    const platformNotice = document.getElementById('platform-notice');
    platformNotice.hidden = departures.length > 0;
    let kind = NETWORK.kind;
    if (!PLATFORM_KINDS.includes(kind)) kind = 'train';
    platformNotice.textContent = I18n.t('app.platform.none.' + kind);
    const pick = chosenDeparture(departures, state.currentStop.id, coming);

    if (data.platforms && data.platforms.length) {
        for (const platform of data.platforms) {
            const platformDepartures = departures.filter((d) => d.platformId === platform.id);
            el.platformColumns.appendChild(renderPlatformColumn(platform, platformDepartures, pick));
        }
    } else if (departures.length > 0 && departures.every((d) => !d.direction)) {
        const routes = [];
        for (const departure of departures) {
            if (!routes.some((route) => route.lineId === departure.lineId)) routes.push(departure);
        }
        routes.sort((a, b) => String(a.lineCode).localeCompare(String(b.lineCode), undefined, { numeric: true }) || a.etaMinutes - b.etaMinutes);
        for (const route of routes) {
            el.platformColumns.appendChild(renderPlatformColumn({ label: route.lineCode, lineCode: route.lineCode }, departures.filter((d) => d.lineId === route.lineId), pick));
        }
    } else {
        for (const direction of PLATFORM_DIRECTIONS) {
            const columnDepartures = departures.filter((d) => d.direction === direction.key);
            if (columnDepartures.length === 0 && departures.length > 0) continue;
            const termini = data.directionLabels && data.directionLabels[direction.key];
            let label = I18n.t(direction.labelKey);
            if (termini) label = I18n.t('app.platform.towards', { termini });
            el.platformColumns.appendChild(renderPlatformColumn({ ...direction, label }, columnDepartures, pick));
        }
    }
    renderLineButtons(departures, el.platformTimetableLink, el.platformTimetableLines, true, FEATURES.line_buttons === true);
}

// Con una sola línea a la vista, el enlace abre la de la salida que se enseña (shownLineId) o, sin ella, la primera.
function renderLineButtons(departures, link, container, enabled, fromStop = false, shownLineId = null) {
    const distinctLines = [];
    const seenLineCodes = new Set();
    const stopLines = (state.currentStop?.lines || []).map((line) => ({ lineId: line.id, lineCode: line.code }));
    let candidates = departures;
    if (departures.length === 0) candidates = stopLines;
    if (fromStop) candidates = [...stopLines, ...departures];
    for (const line of candidates) {
        if (seenLineCodes.has(line.lineCode)) continue;
        seenLineCodes.add(line.lineCode);
        distinctLines.push(line);
    }
    distinctLines.sort((a, b) => String(a.lineCode).localeCompare(String(b.lineCode), undefined, { numeric: true }));
    if (enabled && distinctLines.length > 1) {
        link.hidden = true;
        container.hidden = false;
        container.innerHTML = '';
        for (const line of distinctLines) {
            const link = document.createElement('a');
            link.className = 'pill';
            link.href = appHref('lines', line.lineId);
            link.textContent = line.lineCode;
            openOnClick(link, () => selectLine(line.lineId, true));
            container.appendChild(link);
        }
        return;
    }
    link.hidden = false;
    container.hidden = true;
    const lineId = shownLineId ?? distinctLines[0]?.lineId;
    link.disabled = lineId === undefined;
    link.dataset.lineId = lineId ?? '';
}

export function setUpConnectionBanner() {
    window.addEventListener('bb:api', (event) => {
        el.netBanner.hidden = event.detail.ok;
    });
    window.addEventListener('offline', () => { el.netBanner.hidden = false; });
    window.addEventListener('online', () => { el.netBanner.hidden = true; });
    document.getElementById('net-retry').addEventListener('click', () => {
        if (state.currentStop) loadDepartures();
        if (state.currentLine) loadTimetable();
        if (!state.currentStop && !state.currentLine) el.netBanner.hidden = true;
    });
}

export function setUpStop() {
    el.liveFavorite.addEventListener('click', () => toggleFavorite('stop', state.currentStop?.id, el.liveFavorite));
    el.liveClose.addEventListener('click', () => closeFromButton('stop', () => closeLiveCard({ push: true }), 'fromNetwork'));
    el.platformFavorite.addEventListener('click', () => toggleFavorite('stop', state.currentStop?.id, el.platformFavorite));
    el.platformClose.addEventListener('click', () => closeFromButton('stop', () => closeLiveCard({ push: true }), 'fromNetwork'));
    el.platformTimetableLink.addEventListener('click', () => {
        if (el.platformTimetableLink.dataset.lineId) selectLine(el.platformTimetableLink.dataset.lineId, true);
    });

    el.liveOpenDetail.addEventListener('click', () => {
        const { tripKey, tomorrow, nextDay } = el.liveOpenDetail.dataset;
        openVehicleModal(tripKey, { tomorrow: tomorrow === 'true', nextDay: nextDay === 'true' });
    });
    el.liveTimetableLink.addEventListener('click', () => {
        if (el.liveTimetableLink.dataset.lineId) selectLine(el.liveTimetableLink.dataset.lineId, true);
    });
    // La parada de la que salen las líneas que terminan en esta (renderTerminus): se abre como las demás paradas.
    openOnClick(el.liveDepartureStop, () => selectStop(el.liveDepartureStop.dataset.stopId));
    // Con servicio reducido, lo que va solo con su horario se marca como «puede no pasar».
    window.addEventListener('bide:reduced', () => {
        if (state.currentStop && state.lastDepartures) renderDepartures(state.lastDepartures);
    });
}
