// La red de esta app, el estado compartido y los elementos de la página.
export const NETWORK_SLUG = window.__bbNetwork;
export const NETWORK = BideNetworks.get(NETWORK_SLUG);
export const FEATURES = NETWORK.features;
export const HAS_PLATFORMS = FEATURES.platforms;
export const FAVORITES_STORAGE_KEY = NETWORK.favoritesKey;
export const networkQuery = networkQueryFor(NETWORK_SLUG);

// El horario de esta red guardado en el móvil (Ajustes → Horarios sin conexión), o null si no está.
// Si lo guardado no responde en este tiempo (Cache Storage a veces se queda colgado en el iPhone tras actualizarse la
// app), se sigue sin ello, con la API: sin esto, el buscador no daba nada hasta reiniciar la app.
const SAVED_SCHEDULE_WAIT_MS = 2000;

export async function savedSchedule() {
    if (typeof BideOffline === 'undefined') return null;
    const timeout = new Promise((resolve) => setTimeout(() => resolve(null), SAVED_SCHEDULE_WAIT_MS));
    return Promise.race([BideOffline.load(NETWORK_SLUG).catch(() => null), timeout]);
}

export const ICONS = {
    pin: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-7.5-7-12a7 7 0 0 1 14 0c0 4.5-7 12-7 12z"/><circle cx="12" cy="9" r="2.5"/></svg>',
    bus: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="12" rx="2"/><line x1="3" y1="11" x2="21" y2="11"/><circle cx="7.5" cy="19" r="1.5"/><circle cx="16.5" cy="19" r="1.5"/></svg>',
    heartOutline: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7.5-4.6-10-9.3C.6 8.1 2.3 5 5.6 5 8 5 10 6.6 12 9c2-2.4 4-4 6.4-4 3.3 0 5 3.1 3.6 6.7C19.5 16.4 12 21 12 21z"/></svg>',
    heartFilled: '<svg viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M12 21s-7.5-4.6-10-9.3C.6 8.1 2.3 5 5.6 5 8 5 10 6.6 12 9c2-2.4 4-4 6.4-4 3.3 0 5 3.1 3.6 6.7C19.5 16.4 12 21 12 21z"/></svg>',
};

export const state = {
    currentStop: null,
    currentLine: null,
    timetableStopId: null,
    favoriteKeys: new Set(),
    departuresRefreshTimer: null,
    departuresTickTimer: null,
    lastDepartures: null,
    lastTimetableEntries: null,
    schedulePublished: null,
    departuresSignature: '',
};

export const el = {
    homeLink: document.getElementById('home-link'),
    networkSwitch: document.getElementById('network-switcher'),
    menuOpen: document.getElementById('menu-open'),
    langToggle: document.getElementById('lang-toggle'),
    appSubtitle: document.getElementById('app-subtitle'),
    menuClose: document.getElementById('menu-close'),
    sideMenu: document.getElementById('side-menu'),
    menuFavoritesOpen: document.getElementById('menu-favorites-open'),
    menuAlertsEmpty: document.getElementById('menu-alerts-empty'),
    menuAlertsList: document.getElementById('menu-alerts-list'),
    favoritesClose: document.getElementById('favorites-close'),
    favoritesPanel: document.getElementById('favorites-panel'),
    searchForm: document.getElementById('search-form'),
    searchInput: document.getElementById('search-input'),
    searchResults: document.getElementById('search-results'),
    nearbyBtn: document.getElementById('nearby-btn'),
    favoritesList: document.getElementById('favorites-list'),
    favoritesEmpty: document.getElementById('favorites-empty'),
    liveCard: document.getElementById('live-card'),
    liveEmpty: document.getElementById('live-empty'),
    liveBadge: document.getElementById('live-badge'),
    liveFavorite: document.getElementById('live-favorite'),
    liveShare: document.getElementById('live-share'),
    liveScreen: document.getElementById('live-screen'),
    livePlanTo: document.getElementById('live-plan-to'),
    livePlanFrom: document.getElementById('live-plan-from'),
    liveClose: document.getElementById('live-close'),
    liveLine: document.getElementById('live-line'),
    liveHeadsign: document.getElementById('live-headsign'),
    liveDepartureStop: document.getElementById('live-departure-stop'),
    liveOpenDetail: document.getElementById('live-open-detail'),
    liveTimetableLink: document.getElementById('live-timetable-link'),
    liveTimetableLines: document.getElementById('live-timetable-lines'),
    liveMinutes: document.getElementById('live-minutes'),
    liveDelay: document.getElementById('live-delay'),
    liveOnDemand: document.getElementById('live-on-demand'),
    liveStatusDot: document.getElementById('live-status-dot'),
    liveStatusText: document.getElementById('live-status-text'),
    liveIncidentsLink: document.getElementById('live-incidents-link'),
    liveMoreList: document.getElementById('live-more-list'),
    liveOfflineMarks: document.getElementById('live-offline-marks'),
    liveMark: document.getElementById('live-mark'),
    liveMarksUndo: document.getElementById('live-marks-undo'),
    platformMarksUndo: document.getElementById('platform-marks-undo'),
    platformPanel: document.getElementById('platform-panel'),
    platformPanelStop: document.getElementById('platform-panel-stop'),
    platformFavorite: document.getElementById('platform-favorite'),
    platformScreen: document.getElementById('platform-screen'),
    platformPlanTo: document.getElementById('platform-plan-to'),
    platformPlanFrom: document.getElementById('platform-plan-from'),
    platformShare: document.getElementById('platform-share'),
    platformClose: document.getElementById('platform-close'),
    platformTimetableLink: document.getElementById('platform-timetable-link'),
    platformTimetableLines: document.getElementById('platform-timetable-lines'),
    platformColumns: document.getElementById('platform-columns'),
    timetableSection: document.getElementById('timetable-section'),
    timetableFavorite: document.getElementById('timetable-favorite'),
    timetableClose: document.getElementById('timetable-close'),
    timetableLine: document.getElementById('timetable-line'),
    timetableBody: document.getElementById('timetable-body'),
    timetableEmpty: document.getElementById('timetable-empty'),
    filterDate: document.getElementById('filter-date'),
    filterHourFrom: document.getElementById('filter-hour-from'),
    filterHourTo: document.getElementById('filter-hour-to'),
    scheduleTextToggle: document.getElementById('schedule-text-toggle'),
    schedulePublished: document.getElementById('schedule-published'),
    disclaimer: document.getElementById('disclaimer'),
    lineMap: document.getElementById('line-map'),
    scheduleModal: document.getElementById('schedule-modal'),
    scheduleModalClose: document.getElementById('schedule-modal-close'),
    scheduleModalLine: document.getElementById('schedule-modal-line'),
    scheduleModalContent: document.getElementById('schedule-modal-content'),
    modal: document.getElementById('vehicle-modal'),
    modalClose: document.getElementById('modal-close'),
    modalBadge: document.getElementById('modal-badge'),
    modalLine: document.getElementById('modal-line'),
    modalHeadsign: document.getElementById('modal-headsign'),
    modalVehicle: document.getElementById('modal-vehicle'),
    modalShare: document.getElementById('modal-share'),
    modalShareStop: document.getElementById('modal-share-stop'),
    modalNotify: document.getElementById('modal-notify'),
    modalNotifyOptions: document.getElementById('modal-notify-options'),
    modalNotifyRepeat: document.getElementById('modal-notify-repeat'),
    modalNotifyRepeatInput: document.getElementById('modal-notify-repeat-input'),
    modalNotifyCancel: document.getElementById('modal-notify-cancel'),
    modalNotifyStatus: document.getElementById('modal-notify-status'),
    modalAlertsToggle: document.getElementById('modal-alerts-toggle'),
    modalAlerts: document.getElementById('modal-alerts'),
    modalStops: document.getElementById('modal-stops'),
    netBanner: document.getElementById('net-banner'),
    pageContent: document.getElementById('page-content'),
    appMain: document.getElementById('app-main'),
};

// La consulta ?red= que llevan las direcciones de esta app (la red por defecto no la lleva).
function networkQueryFor(slug) {
    if (slug !== BideNetworks.DEFAULT) return '?red=' + slug;
    return '';
}

// La dirección de una parada o una línea de esta app, en el idioma elegido: un enlace de verdad, que siguen los
// buscadores y que se puede abrir aparte.
export function appHref(type, id) {
    const url = new URL(`/${type}/${encodeURIComponent(id)}${networkQuery}`, window.location.origin);
    if (I18n.getLang() !== 'es') url.searchParams.set('lang', I18n.getLang());
    return url.pathname + url.search;
}

// Un clic normal en el enlace la abre dentro de la app (pushState); con Ctrl o Cmd, en una pestaña nueva; con Mayús
// o el botón central, lo que haga el navegador.
export function openOnClick(link, open) {
    link.addEventListener('click', (event) => followAppLink(event, link, open));
}

export function followAppLink(event, link, open) {
    if (event.button !== 0 || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (event.ctrlKey || event.metaKey) {
        window.open(link.href, '_blank', 'noopener');
        return;
    }
    open();
}

// El contenido que pinta el servidor (#page-content) es el de la página con la que se abrió la app: se esconde en
// cuanto se ve otra línea o la red sin la suya, y en una parada su tarjeta lo sustituye.
export function syncPageContent(type, id) {
    if (!el.pageContent.querySelector('h2')) return;
    el.pageContent.hidden = type === 'stop' || el.pageContent.dataset.pageType !== type || el.pageContent.dataset.pageId !== String(id);
}

// La fecha (AAAA-MM-DD), la hora y los segundos desde la medianoche en la zona de los horarios, sea cual sea la del
// móvil (Canarias, de viaje o puesta a mano): con la del móvil saldría otro día u otras salidas.
const HERE_FORMAT = new Intl.DateTimeFormat('en-GB', {
    timeZone: BideNetworks.TIME_ZONE, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23',
});

export function hereNow(date = new Date()) {
    const parts = {};
    HERE_FORMAT.formatToParts(date).forEach((part) => {
        parts[part.type] = part.value;
    });
    const hour = Number(parts.hour);
    return { date: `${parts.year}-${parts.month}-${parts.day}`, hour, seconds: hour * 3600 + Number(parts.minute) * 60 + Number(parts.second) };
}

// El horario de hoy de #page-content, si es de otro día (una copia vieja del service worker o del CDN), no se enseña.
export function hideStaleSchedule() {
    const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Europe/Madrid' });
    el.pageContent.querySelectorAll('[data-date]').forEach((section) => {
        section.hidden = section.dataset.date !== today;
    });
}

// Al volver a la app o recuperar la conexión se pide ya lo que se refresca solo, por si ha vuelto el directo.
export function onReturn(refresh) {
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') refresh();
    });
    window.addEventListener('online', refresh);
}

// El directo, cada `ms` (o más despacio, si el servidor lo pide). En segundo plano no pide nada: al volver, onReturn lo
// pide en el momento. La siguiente petición espera a la anterior, como mucho otro tanto: con el servidor lento, cada
// móvil tiene una en marcha y no una pila.
export function startLiveRefresh(refresh, ms) {
    const timer = { id: 0, running: true };
    const next = () => {
        timer.id = setTimeout(async () => {
            const limit = new Promise((resolve) => setTimeout(resolve, Api.refreshMs(ms)));
            try {
                if (document.visibilityState === 'visible') await Promise.race([refresh(), limit]);
            } finally {
                if (timer.running) next();
            }
        }, Api.refreshMs(ms));
    };
    next();
    return timer;
}

export function stopLiveRefresh(timer) {
    if (!timer) return;
    timer.running = false;
    clearTimeout(timer.id);
}
