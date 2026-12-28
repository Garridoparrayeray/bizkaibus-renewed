// Todas las peticiones AJAX a la API de Bide+ (/api/...), en un solo sitio: la red, los errores y el aviso de
// «sin conexión» (evento bb:api) se tratan igual en toda la app. Api.stop(id) pide a la red de la página;
// Api.forNetwork('metro').stop(id), a otra (el menú de inicio y las listas de favoritos de todas las apps).
const Api = (() => {
    function withNetwork(path, network) {
        if (network === BideNetworks.DEFAULT || !BideNetworks.exists(network)) {
            return path;
        }
        let separator = '?';
        if (path.includes('?')) separator = '&';
        return `${path}${separator}red=${network}`;
    }

    // Una petición que no sale aunque el servidor responde (un buscador que respeta «Disallow: /api/», un bloqueador)
    // no es «sin conexión»: se pregunta por un fichero propio fuera de /api/, sin pasar por el service worker (HEAD).
    async function serverReachable() {
        try {
            await fetch('/robots.txt', { method: 'HEAD', cache: 'no-store' });
            return true;
        } catch (e) {
            return false;
        }
    }

    // Con mucha gente, el servidor dice en cada respuesta en directo cuántas veces más despacio pedirlo (Core\Busy).
    let slowdown = 1;

    function noteSlowdown(response) {
        const factor = Number(response.headers.get('X-Bide-Refresh'));
        if (factor >= 1) slowdown = factor;
    }

    function refreshMs(ms) {
        return ms * slowdown;
    }

    async function request(path, options, network) {
        let target = network;
        if (!target) target = window.__bbNetwork;
        let response;
        try {
            const init = { credentials: 'same-origin' };
            if (options.body) init.headers = { 'Content-Type': 'application/json' };
            response = await fetch(`/api${withNetwork(path, target)}`, Object.assign(init, options));
        } catch (networkError) {
            window.dispatchEvent(new CustomEvent('bb:api', { detail: { ok: await serverReachable() } }));
            throw networkError;
        }
        noteSlowdown(response);
        // La copia que el service worker guarda de lo que depende del día (sw.js, DATED_API), servida porque el servidor
        // no contesta: se marca como lo guardado sin conexión del resto de la app (offline), no como si fuera de ahora.
        const saved = response.headers.get('X-Bide-Offline') === '1';
        let ok = true;
        if (saved) ok = await serverReachable();
        window.dispatchEvent(new CustomEvent('bb:api', { detail: { ok } }));
        const data = await response.json().catch(() => ({}));
        if (saved && data && typeof data === 'object') data.offline = true;
        if (!response.ok) {
            const error = new Error(data.error || `Error ${response.status}`);
            error.status = response.status;
            throw error;
        }
        return data;
    }

    // Los métodos de la API para una red (null: la de la página, mirada en cada petición).
    function methods(network) {
        const get = (path) => request(path, {}, network);
        const post = (path, body) => request(path, { method: 'POST', body: JSON.stringify(body) }, network);
        return {
            search: (q) => get(`/search?q=${encodeURIComponent(q)}`),
            nearby: (lat, lon) => get(`/nearby?lat=${lat}&lon=${lon}`),
            stop: (id) => get(`/stops/${id}`),
            stopDepartures: (id, limit = 8) => get(`/stops/${id}/departures?limit=${limit}`),
            pushKey: () => get('/push/key'),
            createArrivalAlert: (alert) => post('/push/arrival', alert),
            cancelArrivalAlert: (id, endpoint) => post(`/push/arrival/${id}/cancel`, { endpoint }),
            saveIncidentAlerts: (settings) => post('/push/incidents', settings),
            removeIncidentAlerts: (endpoint) => post('/push/incidents/remove', { endpoint }),
            saveUpdateAlerts: (subscription, lang) => post('/push/updates', { subscription, lang }),
            removeUpdateAlerts: (endpoint) => post('/push/updates/remove', { endpoint }),
            appVersion: (since, lang) => get(`/app/version?desde=${since}&lang=${lang}`),
            appInfo: () => get('/app/info'),
            lines: () => get('/lines'),
            line: (id) => get(`/lines/${id}`),
            lineScheduleText: (id) => get(`/lines/${id}/schedule-text`),
            timetable: (lineId, { date, hourFrom, hourTo, stopId }) => {
                const params = new URLSearchParams({ date, hourFrom, hourTo });
                if (stopId !== undefined && stopId !== null) params.set('stopId', stopId);
                return get(`/lines/${lineId}/timetable?${params}`);
            },
            vehicle: (tripKey, stopId) => {
                let path = `/vehicles/${tripKey}`;
                if (stopId) path += `?stopId=${encodeURIComponent(stopId)}`;
                return get(path);
            },
            tripStops: (tripKey, stopId) => get(`/trips/${tripKey}?stopId=${stopId}`),
            lineRoute: (lineId) => get(`/lines/${lineId}/route`),
            reduced: () => get('/reduced'),
            alerts: (lineId, stopId) => {
                const params = new URLSearchParams();
                if (lineId) params.set('line', lineId);
                if (stopId) params.set('stop', stopId);
                const query = params.toString();
                if (query) return get(`/alerts?${query}`);
                return get('/alerts');
            },
        };
    }

    return { ...methods(null), forNetwork: methods, noteSlowdown, refreshMs };
})();
