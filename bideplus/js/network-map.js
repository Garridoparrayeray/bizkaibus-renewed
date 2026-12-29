// Mapa de la red: todas las líneas de las redes de Bide+ sobre su trazado, con el esquema de cada línea y la ficha de cada
// parada. Los datos (/map-data/*.json) se generan con las bases en cada reconstrucción; aquí solo se dibujan.
(() => {
    const DATA_URL = '/map-data/';
    const OSM_TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
    // El mapa arranca vacío: las redes se ven al pulsar su filtro o al buscar una de sus líneas.
    const TRANSFER_METERS = 180;
    // Las paradas de bus, desde el zoom 15: más lejos llenan el centro de puntos y tapan las estaciones de tren.
    const BUS_STOPS_MIN_ZOOM = 15;
    const RAIL_STOPS_MIN_ZOOM = 0;
    // Con una línea elegida, las demás se quedan detrás pero se siguen viendo.
    const DIMMED_OPACITY = 0.25;
    // Cuánto se queda el aviso de que no ha llegado una red.
    const ERROR_MS = 6000;
    const MAX_STOP_RESULTS = 8;
    const MAX_LINE_RESULTS = 20;

    const state = {
        map: null,
        renderer: null,
        index: [],
        networks: {},
        visible: new Set(),
        selectedLine: null,
        selectionLayer: null,
        tab: 'rail',
        stationLayer: null,
        labelLayer: null,
        stationMembers: [],
    };

    const t = (key, vars) => {
        if (window.I18n) return I18n.t(key, vars);
        return key;
    };
    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };
    // Leaflet mete como HTML el texto de un tooltip: los nombres de los operadores van como texto.
    const asText = (text) => () => document.createTextNode(text);
    // Lo más que se parte el aro de una parada: con más colores, los que más líneas tienen.
    const MAX_STOP_COLORS = 6;

    // Parada con varias líneas: el aro partido en un arco por cada color, empezando arriba. Con un color, el de siempre.
    const StopMarker = L.CircleMarker.extend({
        _updatePath() {
            const renderer = this._renderer;
            const colors = this.options.colors || [];
            if (colors.length < 2 || !renderer._ctx) {
                L.CircleMarker.prototype._updatePath.call(this);
                return;
            }
            if (!renderer._drawing || this._empty()) return;
            const ctx = renderer._ctx;
            const point = this._point;
            const radius = Math.max(Math.round(this._radius), 1);
            const step = (Math.PI * 2) / colors.length;
            ctx.save();
            ctx.globalAlpha = this.options.opacity;
            ctx.beginPath();
            ctx.arc(point.x, point.y, radius, 0, Math.PI * 2);
            ctx.fillStyle = this.options.fillColor;
            ctx.fill();
            ctx.lineWidth = this.options.weight;
            colors.forEach((color, index) => {
                ctx.beginPath();
                ctx.arc(point.x, point.y, radius, -Math.PI / 2 + index * step, -Math.PI / 2 + (index + 1) * step);
                ctx.strokeStyle = color;
                ctx.stroke();
            });
            ctx.restore();
        },
    });

    // Los colores distintos de las líneas de una parada, primero el de más líneas (en Bizkaibus casi todas comparten uno).
    function stopColors(lines) {
        const count = new Map();
        for (const line of lines) count.set(line.color, (count.get(line.color) || 0) + 1);
        return [...count.entries()].sort((a, b) => b[1] - a[1]).slice(0, MAX_STOP_COLORS).map(([color]) => color);
    }

    // Trazo de una línea: las de autobús más finas y suaves para que no tapen a las de tren.
    function lineStyle(bus) {
        if (bus) return { weight: 2.5, opacity: 0.55, radius: 3, stopsMinZoom: BUS_STOPS_MIN_ZOOM };
        return { weight: 4.5, opacity: 0.95, radius: 4.5, stopsMinZoom: RAIL_STOPS_MIN_ZOOM };
    }

    function isBus(slug) {
        const info = state.index.find((n) => n.slug === slug);
        return !info || info.kind === 'bus';
    }

    function distanceMeters(a, b) {
        const lat = ((a[0] + b[0]) / 2) * Math.PI / 180;
        const dx = (b[1] - a[1]) * 111320 * Math.cos(lat);
        const dy = (b[0] - a[0]) * 110540;
        return Math.hypot(dx, dy);
    }

    function lineChip(line) {
        const chip = el('span', 'map-chip', line.code);
        chip.style.background = line.color;
        chip.style.color = line.textColor || readableText(line.color);
        return chip;
    }

    function readableText(hex) {
        const value = parseInt((hex || '#555555').slice(1), 16);
        const r = (value >> 16) & 255;
        const g = (value >> 8) & 255;
        const b = value & 255;
        if ((0.299 * r + 0.587 * g + 0.114 * b) > 160) return '#111111';
        return '#ffffff';
    }

    function networkColor(slug) {
        const info = state.index.find((n) => n.slug === slug);
        if (!info) return '#555555';
        return info.color;
    }

    function networkName(slug) {
        const info = state.index.find((n) => n.slug === slug);
        if (!info) return slug;
        if (document.documentElement.lang === 'eu' && info.nameEu) return info.nameEu;
        return info.name;
    }

    // ---------- carga ----------

    // Una sola descarga por red aunque se pulse su filtro varias veces mientras llega: con dos, la primera red quedaba
    // dibujada en el mapa sin manera de quitarla.
    const loads = new Map();
    function loadNetwork(slug) {
        if (state.networks[slug]) return Promise.resolve(state.networks[slug]);
        if (!loads.has(slug)) loads.set(slug, fetchNetwork(slug).finally(() => loads.delete(slug)));
        return loads.get(slug);
    }

    async function fetchNetwork(slug) {
        const response = await fetch(DATA_URL + slug + '.json');
        if (!response.ok) throw new Error('map-data ' + slug + ' ' + response.status);
        const data = await response.json();
        const stopLines = {};
        for (const line of data.lines) {
            for (const pattern of line.patterns) {
                for (const stopId of pattern.stops) {
                    (stopLines[stopId] ||= new Set()).add(line);
                }
            }
        }
        const network = { slug, data, stopLines, lineLayers: [], runs: new Map(), stopLayer: L.layerGroup(), stopMarkers: {} };
        drawNetwork(network);
        state.networks[slug] = network;
        return network;
    }

    // Las paradas de una red, con el aro partido en los colores de sus líneas. Las líneas se pintan en refreshLines.
    function drawNetwork(network) {
        const bus = isBus(network.slug);
        const unlisted = new Set(network.data.unlisted || []);
        for (const [stopId, stop] of Object.entries(network.data.stops)) {
            if (unlisted.has(stopId)) continue;
            const colors = stopColors([...(network.stopLines[stopId] || [])]);
            let radius = lineStyle(bus).radius;
            let weight = 2;
            if (colors.length > 1) {
                radius += 1.5;
                weight = 3;
            }
            const marker = new StopMarker([stop[1], stop[2]], {
                renderer: state.renderer,
                radius,
                color: colors[0] || '#1c211d',
                colors,
                weight,
                fillColor: '#ffffff',
                fillOpacity: 1,
            });
            marker.bindTooltip(asText(stop[0]), { direction: 'top' });
            marker.on('click', () => selectStop(network.slug, stopId));
            network.stopLayer.addLayer(marker);
            network.stopMarkers[stopId] = marker;
        }
    }

    // ---------- tramos compartidos ----------
    // Donde van juntas líneas de distinto color (el tronco del metro, Renfe y Euskotren, Bizkaibus y Bilbobus por la
    // Gran Vía), cada una va en su carril, una al lado de otra: el tramo sale bicolor, tricolor o con los que haga falta.
    // Celdas de 12 m mirando las 8 de alrededor: muestrear cada 20 m basta para ver que dos trazados van juntos.
    const SHARE_CELL_M = 12;
    const SHARE_STEP_M = 20;
    const SHARE_MIN_RUN_M = 90;
    const METERS_PER_LAT = 110540;
    const METERS_PER_LON = 111320 * Math.cos(43.2 * Math.PI / 180);

    // Solo en Euskal Herria (con margen) se buscan tramos compartidos: lejos (Renfe hasta León, SNCF hasta Burdeos) cada
    // línea va sola, y recorrer esos trazados cada 12 m dejaba el móvil parado más de 10 s al encender la red.
    const LANES_BOX = { south: 41.8, west: -3.7, north: 43.7, east: -0.6 };
    // Los tramos ya calculados de cada red, por juego de redes encendidas: al volver a encender o apagar no se rehacen.
    const RUNS_CACHE_SIZE = 6;
    // El cálculo cede el turno al navegador cada SLICE_MS: el mapa nunca se queda parado mientras se hacen los tramos.
    const SLICE_MS = 12;
    // «Cargando líneas…» solo si el cálculo pasa de LOADING_DELAY_MS (lo rápido no parpadea).
    const LOADING_DELAY_MS = 250;

    const toMeters = (point) => [point[1] * METERS_PER_LON, point[0] * METERS_PER_LAT];
    // La celda como número pequeño (entero de la máquina) contado desde la esquina de LANES_BOX: con claves enormes, cada
    // búsqueda en el índice creaba un número en memoria y era varias veces más lenta.
    const CELL_X0 = Math.floor(LANES_BOX.west * METERS_PER_LON / SHARE_CELL_M) - 2;
    const CELL_Y0 = Math.floor(LANES_BOX.south * METERS_PER_LAT / SHARE_CELL_M) - 2;
    const CELL_ROW = 32768;
    const cellKey = (gx, gy) => (gx - CELL_X0) * CELL_ROW + (gy - CELL_Y0);

    // La parte de un tramo de length metros que queda a distance metros de su principio (0 en un tramo de largo 0).
    function shareOf(distance, length) {
        if (length > 0) return distance / length;
        return 0;
    }

    // La parte [desde, hasta] (de 0 a 1) del tramo de a a b que cae dentro de LANES_BOX; null si no entra.
    function boxPart(a, b) {
        let from = 0;
        let to = 1;
        const limits = [[0, LANES_BOX.south, LANES_BOX.north], [1, LANES_BOX.west, LANES_BOX.east]];
        for (const [axis, low, high] of limits) {
            const delta = b[axis] - a[axis];
            if (Math.abs(delta) < 1e-12) {
                if (a[axis] < low || a[axis] > high) return null;
                continue;
            }
            const t1 = (low - a[axis]) / delta;
            const t2 = (high - a[axis]) / delta;
            from = Math.max(from, Math.min(t1, t2));
            to = Math.min(to, Math.max(t1, t2));
        }
        if (from > to) return null;
        return [from, to];
    }

    // Recorre un trazado y llama a visit(x, y, metros desde el principio, fuera) cada step metros dentro de LANES_BOX;
    // lo de fuera, de una vez y con fuera = true (al salir y al final de cada tramo). Devuelve lo que mide.
    function walkPath(path, step, visit) {
        let total = 0;
        let next = 0;
        for (let i = 1; i < path.length; i++) {
            const [ax, ay] = toMeters(path[i - 1]);
            const [bx, by] = toMeters(path[i]);
            const length = Math.hypot(bx - ax, by - ay);
            const part = boxPart(path[i - 1], path[i]);
            if (!part) {
                total += length;
                visit(bx, by, total, true);
                next = total + step;
                continue;
            }
            next = Math.max(next, total + part[0] * length);
            while (next <= total + part[1] * length) {
                const share = shareOf(next - total, length);
                visit(ax + (bx - ax) * share, ay + (by - ay) * share, next, false);
                next += step;
            }
            if (part[1] < 1) {
                visit(bx, by, total + length, true);
                next = total + length + step;
            }
            total += length;
        }
        return total;
    }

    // Por qué celdas pasa cada color de las redes encendidas de un tipo; null si todas sus líneas son del mismo color y
    // undefined si un refresco más nuevo deja viejo este (job).
    async function shareIndex(networks, job) {
        const colorIds = new Map();
        for (const network of networks) {
            for (const line of network.data.lines) {
                if (!colorIds.has(line.color)) colorIds.set(line.color, colorIds.size);
            }
        }
        if (colorIds.size < 2) return null;
        const cells = new Map();
        for (const network of networks) {
            for (const line of network.data.lines) {
                const id = colorIds.get(line.color);
                for (const pattern of line.patterns) {
                    if (await job.rest()) return undefined;
                    walkPath(pattern.path, SHARE_STEP_M, (x, y, distance, outside) => {
                        if (outside) return;
                        const key = cellKey(Math.floor(x / SHARE_CELL_M), Math.floor(y / SHARE_CELL_M));
                        const list = cells.get(key);
                        if (!list) cells.set(key, [id]);
                        else if (!list.includes(id)) list.push(id);
                    });
                }
            }
        }
        return { colorIds, cells };
    }

    // Los tramos de un recorrido, cada uno con los colores que van por ahí: [{ from, to, ids }] en metros. Los de menos
    // de SHARE_MIN_RUN_M (un cruce) se quedan con los colores del de antes.
    function sharedRuns(path, index, ownId) {
        const runs = [];
        const ownKey = String(ownId);
        const near = [];
        const total = walkPath(path, SHARE_STEP_M, (x, y, distance, outside) => {
            // Casi siempre la línea va sola: entonces ni conjuntos ni textos nuevos, solo comparar con el tramo de antes.
            near.length = 0;
            if (!outside) {
                const gx = Math.floor(x / SHARE_CELL_M);
                const gy = Math.floor(y / SHARE_CELL_M);
                for (let i = -1; i <= 1; i++) {
                    for (let j = -1; j <= 1; j++) {
                        const list = index.cells.get(cellKey(gx + i, gy + j));
                        if (!list) continue;
                        for (const id of list) {
                            if (id !== ownId && !near.includes(id)) near.push(id);
                        }
                    }
                }
            }
            let key = ownKey;
            if (near.length) {
                near.push(ownId);
                near.sort((a, b) => a - b);
                key = near.join(',');
            }
            const last = runs[runs.length - 1];
            if (last && last.key === key) {
                last.to = distance;
                return;
            }
            let ids = [ownId];
            if (near.length) ids = near.slice();
            let from = 0;
            if (last) from = last.to;
            runs.push({ from, to: distance, key, ids });
        });
        const merged = [];
        for (const run of runs) {
            const last = merged[merged.length - 1];
            if (last && (run.to - run.from < SHARE_MIN_RUN_M || last.key === run.key)) last.to = run.to;
            else merged.push({ ...run });
        }
        if (merged.length > 1 && merged[0].to - merged[0].from < SHARE_MIN_RUN_M) {
            merged[1].from = 0;
            merged.shift();
        }
        if (merged.length) merged[merged.length - 1].to = total;
        return merged;
    }

    // El trozo de un trazado entre dos distancias, con los extremos interpolados.
    function slicePath(path, from, to) {
        const out = [];
        let total = 0;
        for (let i = 1; i < path.length; i++) {
            const [ax, ay] = toMeters(path[i - 1]);
            const [bx, by] = toMeters(path[i]);
            const length = Math.hypot(bx - ax, by - ay);
            const end = total + length;
            const at = (distance) => {
                const share = shareOf(distance - total, length);
                return [path[i - 1][0] + (path[i][0] - path[i - 1][0]) * share, path[i - 1][1] + (path[i][1] - path[i - 1][1]) * share];
            };
            if (end >= from && total <= to) {
                if (!out.length) out.push(at(Math.max(from, total)));
                if (end <= to) out.push(path[i]);
                else out.push(at(to));
            }
            total = end;
            if (total > to) break;
        }
        return out;
    }

    // De qué lado va el carril: el mismo para todas las líneas del tramo, vayan en un sentido o en el otro.
    function sideOf(latlngs) {
        const [ax, ay] = toMeters(latlngs[0]);
        const [bx, by] = toMeters(latlngs[latlngs.length - 1]);
        let along = by - ay;
        if (Math.abs(bx - ax) >= Math.abs(by - ay) * 0.25) along = bx - ax;
        if (along >= 0) return 1;
        return -1;
    }

    // Una línea desplazada unos píxeles a un lado de su trazado, a cualquier zoom (offset: positivo, a la izquierda).
    const OffsetLine = L.Polyline.extend({
        _project() {
            L.Polyline.prototype._project.call(this);
            const offset = this.options.offset || 0;
            if (!offset || !this._pxBounds) return;
            this._rings = this._rings.map((ring) => offsetRing(ring, offset));
            const pad = L.point(Math.abs(offset), Math.abs(offset));
            this._pxBounds = L.bounds(this._pxBounds.min.subtract(pad), this._pxBounds.max.add(pad));
        },
    });

    function segmentNormal(a, b) {
        const dx = b.x - a.x;
        const dy = b.y - a.y;
        const length = Math.hypot(dx, dy);
        if (length < 1e-9) return null;
        return { x: -dy / length, y: dx / length };
    }

    function offsetRing(points, offset) {
        return points.map((point, i) => {
            let before = null;
            let after = null;
            if (i > 0) before = segmentNormal(points[i - 1], point);
            if (i < points.length - 1) after = segmentNormal(point, points[i + 1]);
            const first = before || after;
            const second = after || before;
            if (!first) return point;
            let nx = first.x + second.x;
            let ny = first.y + second.y;
            const length = Math.hypot(nx, ny);
            if (length < 1e-6) {
                nx = first.x;
                ny = first.y;
            } else {
                nx /= length;
                ny /= length;
            }
            const scale = 1 / Math.max(nx * first.x + ny * first.y, 0.5);
            return L.point(point.x + nx * offset * scale, point.y + ny * offset * scale);
        });
    }

    // Los trozos de los recorridos de una red con las redes encendidas de su tipo (key): [{ line, latlngs, lanes, lane }],
    // o null si un refresco más nuevo deja viejo este (job). El índice de celdas (indexFor) solo se hace si alguna red
    // no tiene ya sus trozos para ese juego de redes.
    async function runsOf(network, key, indexFor, job) {
        const cached = network.runs.get(key);
        if (cached) return cached;
        const index = await indexFor();
        if (index === undefined) return null;
        const runs = [];
        for (const line of network.data.lines) {
            for (const pattern of line.patterns) {
                if (await job.rest()) return null;
                if (!index) {
                    runs.push({ line, latlngs: pattern.path, lanes: 1, lane: 0 });
                    continue;
                }
                const ownId = index.colorIds.get(line.color);
                for (const run of sharedRuns(pattern.path, index, ownId)) {
                    const latlngs = slicePath(pattern.path, run.from, run.to);
                    if (latlngs.length > 1) runs.push({ line, latlngs, lanes: run.ids.length, lane: run.ids.indexOf(ownId) });
                }
            }
        }
        network.runs.set(key, runs);
        if (network.runs.size > RUNS_CACHE_SIZE) network.runs.delete(network.runs.keys().next().value);
        return runs;
    }

    // Las capas de las líneas de una red: un trozo por tramo, cada uno en su carril si el tramo es compartido.
    function buildLines(network, runs) {
        const bus = isBus(network.slug);
        const style = lineStyle(bus);
        const layers = [];
        for (const run of runs) {
            const line = run.line;
            const lanes = run.lanes;
            const lane = run.lane;
            let offset = 0;
            if (lanes > 1) offset = (lane - (lanes - 1) / 2) * style.weight * sideOf(run.latlngs);
            // Tren, metro y tranvía con un borde blanco debajo de todo el tramo (lo pone el primer carril).
            if (!bus && lane === 0) {
                const casing = new OffsetLine(run.latlngs, {
                    renderer: state.renderer, color: '#ffffff', weight: lanes * style.weight + 3, opacity: 0.9,
                    lineCap: 'round', lineJoin: 'round', interactive: false,
                });
                Object.assign(casing, { __casing: true, __bus: bus, __line: line });
                layers.push(casing);
            }
            // En un tramo compartido los extremos van rectos: redondos, cada carril pisaría al de al lado.
            let lineCap = 'round';
            if (lanes > 1) lineCap = 'butt';
            const polyline = new OffsetLine(run.latlngs, {
                renderer: state.renderer, color: line.color, weight: style.weight, opacity: style.opacity,
                lineCap, lineJoin: 'round', offset,
            });
            polyline.bindTooltip(asText(`${line.code} · ${line.name}`), { sticky: true, direction: 'top' });
            polyline.on('click', () => selectLine(network.slug, line));
            Object.assign(polyline, { __line: line, __bus: bus });
            layers.push(polyline);
        }
        return layers;
    }

    const pause = () => new Promise((resolve) => setTimeout(resolve, 0));
    const refreshTurn = new Map([[true, 0], [false, 0]]);
    const busy = { count: 0, timer: 0 };

    // Un refresco de un tipo de líneas: rest() cede el turno al navegador si toca y dice si otro más nuevo lo ha dejado
    // viejo (se pulsó otro filtro mientras se calculaba).
    function refreshJob(bus) {
        const turn = refreshTurn.get(bus) + 1;
        refreshTurn.set(bus, turn);
        const clock = { until: performance.now() + SLICE_MS };
        return {
            async rest() {
                if (performance.now() >= clock.until) {
                    await pause();
                    clock.until = performance.now() + SLICE_MS;
                }
                return refreshTurn.get(bus) !== turn;
            },
        };
    }

    function setBusy(delta) {
        const loading = document.getElementById('map-loading');
        busy.count += delta;
        clearTimeout(busy.timer);
        if (busy.count > 0) {
            busy.timer = setTimeout(() => {
                loading.hidden = false;
            }, LOADING_DELAY_MS);
            return;
        }
        loading.hidden = true;
    }

    // Rehace las líneas de un tipo (tren o autobús) con las redes encendidas y vuelve a apilar: autobuses, trenes,
    // paradas y la línea elegida, por ese orden. Mientras calcula se ven las de antes; false si otro lo dejó viejo.
    async function refreshLines(bus) {
        const job = refreshJob(bus);
        const loaded = Object.values(state.networks).filter((network) => isBus(network.slug) === bus);
        const visible = loaded.filter((network) => state.visible.has(network.slug));
        const key = visible.map((network) => network.slug).sort().join(',');
        const built = { index: null };
        const indexFor = () => {
            if (!built.index) built.index = shareIndex(visible, job);
            return built.index;
        };
        const runsBySlug = new Map();
        for (const network of visible) {
            const runs = await runsOf(network, key, indexFor, job);
            if (!runs) return false;
            runsBySlug.set(network.slug, runs);
        }
        for (const network of loaded) {
            for (const layer of network.lineLayers) state.map.removeLayer(layer);
            network.lineLayers = [];
            if (runsBySlug.has(network.slug)) network.lineLayers = buildLines(network, runsBySlug.get(network.slug));
        }
        restack();
        refreshStations();
        return true;
    }

    // Los toques seguidos en los filtros se juntan: las líneas de cada tipo se rehacen una vez, en el siguiente fotograma.
    const pendingRefresh = new Set();
    async function flushRefresh() {
        const types = [...pendingRefresh];
        pendingRefresh.clear();
        setBusy(1);
        try {
            const done = await Promise.all(types.map(refreshLines));
            if (done.some(Boolean)) highlightSelection();
        } finally {
            setBusy(-1);
        }
    }
    function scheduleRefresh(bus) {
        if (!pendingRefresh.size) requestAnimationFrame(flushRefresh);
        pendingRefresh.add(bus);
    }

    // Lo que ya está en el mapa solo se pasa delante (en el lienzo es reordenar, sin volver a proyectar): quitarlo y
    // ponerlo de nuevo recalculaba todas las líneas y paradas encendidas en cada filtro.
    function toFront(layer) {
        if (state.map.hasLayer(layer)) layer.bringToFront();
        else layer.addTo(state.map);
    }

    function restack() {
        const visible = Object.values(state.networks).filter((network) => state.visible.has(network.slug));
        for (const bus of [true, false]) {
            const layers = visible.filter((network) => isBus(network.slug) === bus).flatMap((network) => network.lineLayers);
            for (const layer of [...layers.filter((l) => l.__casing), ...layers.filter((l) => !l.__casing)]) toFront(layer);
        }
        updateStopLayers();
        for (const network of visible) {
            if (state.map.hasLayer(network.stopLayer)) network.stopLayer.eachLayer((marker) => marker.bringToFront());
        }
        if (state.selectionLayer) state.selectionLayer.eachLayer((layer) => layer.bringToFront());
    }

    function showNetwork(slug) {
        if (!state.networks[slug]) return;
        scheduleRefresh(isBus(slug));
    }

    function updateStopLayers() {
        const zoom = state.map.getZoom();
        for (const network of Object.values(state.networks)) {
            const minZoom = lineStyle(isBus(network.slug)).stopsMinZoom;
            const show = state.visible.has(network.slug) && zoom >= minZoom;
            if (show && !state.map.hasLayer(network.stopLayer)) network.stopLayer.addTo(state.map);
            if (!show && state.map.hasLayer(network.stopLayer)) state.map.removeLayer(network.stopLayer);
        }
        updateStationLayers(zoom);
    }

    // No ha llegado el fichero de una red: se dice, y se va solo.
    let errorTimer = null;
    function showLoadError() {
        const loading = document.getElementById('map-loading');
        loading.textContent = t('map.error');
        loading.hidden = false;
        clearTimeout(errorTimer);
        errorTimer = setTimeout(() => {
            loading.hidden = true;
        }, ERROR_MS);
    }

    async function toggleNetwork(slug, on) {
        const button = document.querySelector(`[data-map-network="${slug}"]`);
        if (on) state.visible.add(slug);
        else state.visible.delete(slug);
        if (button) button.setAttribute('aria-pressed', String(on));
        try {
            if (on) {
                if (button) button.classList.add('is-loading');
                await loadNetwork(slug);
            }
            // Mientras se cargaba se pudo volver a pulsar el filtro: manda lo último que se pidió.
            showNetwork(slug);
        } catch (error) {
            state.visible.delete(slug);
            if (button) button.setAttribute('aria-pressed', 'false');
            showLoadError();
        } finally {
            if (button) button.classList.remove('is-loading');
        }
        updateFiltersState();
        // Apagada la red de la línea elegida, se quita también la línea: se quedaba dibujada, con su panel.
        if (!state.visible.has(slug) && state.selectedLine && state.selectedLine.slug === slug) closePanel();
        else highlightSelection();
    }

    function updateFiltersState() {
        for (const button of document.querySelectorAll('[data-map-network]')) {
            const slug = button.dataset.mapNetwork;
            button.setAttribute('aria-pressed', String(state.visible.has(slug)));
        }
        const hint = document.getElementById('map-hint');
        if (hint) hint.hidden = state.visible.size > 0;
        const clearBtn = document.getElementById('map-clear-all');
        if (clearBtn) clearBtn.hidden = state.visible.size === 0;
        for (const group of groupsInUse()) {
            const count = visibleIn(group);
            for (const node of document.querySelectorAll(`[data-map-tab="${group}"], [data-map-group="${group}"]`)) {
                node.textContent = `${t('map.tab.' + group)} · ${count}`;
                node.classList.toggle('is-active', count > 0);
            }
        }
        const total = document.getElementById('map-networks-count');
        if (total) {
            total.hidden = state.visible.size === 0;
            total.textContent = ` · ${state.visible.size}`;
        }
    }

    async function clearAllNetworks() {
        for (const slug of [...state.visible]) {
            await toggleNetwork(slug, false);
        }
        closePanel();
        const searchInput = document.getElementById('map-search-input');
        if (searchInput) searchInput.value = '';
        const clearBtn = document.getElementById('map-search-clear');
        if (clearBtn) clearBtn.hidden = true;
    }

    // ---------- selección ----------

    function highlightSelection() {
        const selected = state.selectedLine;
        for (const network of Object.values(state.networks)) {
            for (const layer of network.lineLayers) {
                const isSelected = selected && layer.__line === selected.line;
                if (layer.__casing) {
                    let casingOpacity = 0.9;
                    if (selected && !isSelected) casingOpacity = 0;
                    layer.setStyle({ opacity: casingOpacity });
                    continue;
                }
                let opacity = lineStyle(layer.__bus).opacity;
                let weight = lineStyle(layer.__bus).weight;
                if (selected && !isSelected) opacity = DIMMED_OPACITY;
                if (isSelected) weight += 3;
                layer.setStyle({ opacity, weight });
                if (isSelected) layer.bringToFront();
            }
        }
        // Las paradas de la línea elegida, otra vez encima de su trazo: tapadas, no se podían tocar.
        if (selected && state.selectionLayer) state.selectionLayer.eachLayer((layer) => layer.bringToFront());
    }

    // Margen para encuadrar una línea sin que la tape el panel: a la derecha en el ordenador, abajo en el móvil.
    function panelPadding() {
        const panel = document.getElementById('map-panel').getBoundingClientRect();
        if (window.innerWidth >= 760) return { paddingTopLeft: [40, 40], paddingBottomRight: [panel.width + 52, 40] };
        return { paddingTopLeft: [24, 24], paddingBottomRight: [24, panel.height + 24] };
    }

    function openPanel() {
        document.getElementById('map-panel').hidden = false;
        document.body.classList.add('has-panel');
    }

    function closePanel() {
        document.getElementById('map-panel').hidden = true;
        document.body.classList.remove('has-panel');
        state.selectedLine = null;
        const select = document.getElementById('map-line');
        if (select) select.value = '';
        drawSelection(null);
        highlightSelection();
    }

    // La línea elegida, encima de todo: su recorrido con un borde blanco y un punto en cada parada, a cualquier zoom.
    function drawSelection(selection) {
        if (state.selectionLayer) state.map.removeLayer(state.selectionLayer);
        state.selectionLayer = null;
        if (!selection) return;
        const { network, line, pattern } = selection;
        const layer = L.layerGroup();
        const casing = { renderer: state.renderer, color: '#ffffff', weight: 10, opacity: 1, lineCap: 'round', lineJoin: 'round', interactive: false };
        const stroke = { renderer: state.renderer, color: line.color, weight: 6, opacity: 1, lineCap: 'round', lineJoin: 'round', interactive: false };
        L.polyline(pattern.path, casing).addTo(layer);
        L.polyline(pattern.path, stroke).addTo(layer);
        for (const stopId of pattern.stops) {
            const stop = network.data.stops[stopId];
            if (!stop) continue;
            const marker = L.circleMarker([stop[1], stop[2]], {
                renderer: state.renderer,
                radius: 5,
                color: line.color,
                weight: 3,
                fillColor: '#ffffff',
                fillOpacity: 1,
            });
            marker.bindTooltip(asText(stop[0]), { direction: 'top' });
            marker.on('click', () => selectStop(network.slug, stopId));
            marker.addTo(layer);
        }
        layer.addTo(state.map);
        state.selectionLayer = layer;
    }

    // Transbordos de una parada: otras líneas en la misma parada y paradas cercanas de las redes cargadas.
    function transfersFor(slug, stopId, excludeLine) {
        const network = state.networks[slug];
        const stop = network.data.stops[stopId];
        const out = [];
        for (const line of network.stopLines[stopId] || []) {
            if (line !== excludeLine) out.push({ slug, line, stopId });
        }
        for (const other of Object.values(state.networks)) {
            for (const [otherId, otherStop] of Object.entries(other.data.stops)) {
                if (other.slug === slug && otherId === stopId) continue;
                if (other.slug === slug && isBus(slug)) continue;
                if (distanceMeters([stop[1], stop[2]], [otherStop[1], otherStop[2]]) > TRANSFER_METERS) continue;
                for (const line of other.stopLines[otherId] || []) {
                    if (line === excludeLine || out.some((x) => x.line === line)) continue;
                    out.push({ slug: other.slug, line, stopId: otherId });
                }
            }
        }
        return out;
    }

    // Transbordos de una parada en el esquema: las líneas de tren, metro y tranvía una a una; las de autobús, contadas.
    function transferChips(transfers, limit) {
        const wrap = el('span', 'map-transfers');
        const rail = transfers.filter((x) => !isBus(x.slug));
        const buses = transfers.length - rail.length;
        for (const transfer of rail.slice(0, limit)) {
            const chip = lineChip(transfer.line);
            chip.title = `${networkName(transfer.slug)} · ${transfer.line.name}`;
            wrap.appendChild(chip);
        }
        if (rail.length > limit) wrap.appendChild(el('span', 'map-more', `+${rail.length - limit}`));
        if (buses > 0) wrap.appendChild(el('span', 'map-bus-count', t('map.buses', { n: buses })));
        return wrap;
    }

    // Arriba lo que tardan de verdad los buses y debajo, en pequeño, el horario oficial. Sin datos, solo el oficial.
    function minutesBadge(pattern, segment) {
        const official = pattern.mins[segment];
        const learned = pattern.minsLearned && pattern.minsLearned[segment];
        const badge = el('span', 'map-min', `${official}'`);
        if (!Number.isFinite(learned)) return badge;
        badge.textContent = `${learned}'`;
        badge.classList.add('has-official');
        badge.appendChild(el('small', 'map-min-official', `${t('map.officialShort')}: ${official}'`));
        return badge;
    }

    function selectLine(slug, line, patternIndex = 0) {
        state.selectedLine = { slug, line };
        const select = document.getElementById('map-line');
        if (select) select.value = `${slug}|${line.id}`;
        highlightSelection();
        const body = document.getElementById('map-panel-body');
        body.replaceChildren();

        const head = el('header', 'map-panel-head');
        head.appendChild(lineChip(line));
        const titles = el('div');
        titles.appendChild(el('h2', null, line.name));
        titles.appendChild(el('p', 'map-network', networkName(slug)));
        head.appendChild(titles);
        body.appendChild(head);

        if (line.patterns.length > 1) {
            const tabs = el('div', 'map-patterns');
            const network = state.networks[slug];
            // Cada recorrido por sus extremos («Bilbao → Balmaseda»): varios pueden ir al mismo destino.
            const labels = line.patterns.map((pattern) => {
                const first = network.data.stops[pattern.stops[0]];
                const last = network.data.stops[pattern.stops[pattern.stops.length - 1]];
                return `${first[0]} → ${last[0]}`;
            });
            line.patterns.forEach((pattern, index) => {
                let label = labels[index];
                if (labels.indexOf(label) !== labels.lastIndexOf(label)) label += ` · ${t('map.stopsCount', { n: pattern.stops.length })}`;
                const button = el('button', 'map-pattern', label);
                button.type = 'button';
                button.setAttribute('aria-pressed', String(index === patternIndex));
                button.addEventListener('click', () => selectLine(slug, line, index));
                tabs.appendChild(button);
            });
            body.appendChild(tabs);
        }

        const pattern = line.patterns[patternIndex];
        const network = state.networks[slug];
        drawSelection({ network, line, pattern });
        const list = el('ol', 'map-schematic');
        list.style.setProperty('--line-color', line.color);
        if (pattern.minsLearned) list.classList.add('has-learned');
        pattern.stops.forEach((stopId, index) => {
            const stop = network.data.stops[stopId];
            if (!stop) return;
            const item = el('li');
            // Minutos desde la parada anterior, en la barra entre las dos.
            if (index > 0 && pattern.mins && Number.isFinite(pattern.mins[index - 1])) {
                item.appendChild(minutesBadge(pattern, index - 1));
            }
            if (index === 0 || index === pattern.stops.length - 1) item.classList.add('is-end');
            const button = el('button', 'map-stop');
            button.type = 'button';
            button.appendChild(el('span', 'map-stop-name', stop[0]));
            const transfers = transfersFor(slug, stopId, line);
            if (transfers.length) button.appendChild(transferChips(transfers, 6));
            button.addEventListener('click', () => {
                state.map.setView([stop[1], stop[2]], Math.max(state.map.getZoom(), 15));
                selectStop(slug, stopId);
            });
            item.appendChild(button);
            list.appendChild(item);
        });
        body.appendChild(list);
        if (network.data.hasLearnedMins) body.appendChild(el('p', 'map-note', t('map.minsLearned')));

        const link = el('a', 'map-action', t('map.openLine'));
        // Una línea del mapa que el operador publica dentro de otra (L1 y L2 de Metro son «MB») enlaza a esa.
        link.href = `/lines/${encodeURIComponent(line.appLine || line.id)}?red=${slug}`;
        body.appendChild(link);

        openPanel();
        const bounds = L.latLngBounds(pattern.path);
        if (bounds.isValid()) state.map.fitBounds(bounds, { ...panelPadding(), maxZoom: 15 });
    }

    function selectStop(slug, stopId) {
        const network = state.networks[slug];
        const stop = network.data.stops[stopId];
        if (!stop) return;
        const body = document.getElementById('map-panel-body');
        body.replaceChildren();

        const head = el('header', 'map-panel-head');
        const titles = el('div');
        titles.appendChild(el('h2', null, stop[0]));
        titles.appendChild(el('p', 'map-network', networkName(slug)));
        head.appendChild(titles);
        body.appendChild(head);

        body.appendChild(el('h3', 'map-subtitle', t('map.linesHere')));
        const lines = el('div', 'map-line-list');
        for (const line of network.stopLines[stopId] || []) {
            const button = el('button', 'map-line-row');
            button.type = 'button';
            button.appendChild(lineChip(line));
            button.appendChild(el('span', null, line.name));
            button.addEventListener('click', () => selectLine(slug, line));
            lines.appendChild(button);
        }
        body.appendChild(lines);

        const nearby = transfersFor(slug, stopId, null).filter((x) => x.slug !== slug);
        if (nearby.length) {
            body.appendChild(el('h3', 'map-subtitle', t('map.transfers')));
            const transfers = el('div', 'map-line-list');
            for (const transfer of nearby) {
                const otherStop = state.networks[transfer.slug].data.stops[transfer.stopId];
                const button = el('button', 'map-line-row');
                button.type = 'button';
                button.appendChild(lineChip(transfer.line));
                button.appendChild(el('span', null, `${otherStop[0]} · ${networkName(transfer.slug)}`));
                button.addEventListener('click', () => selectLine(transfer.slug, transfer.line));
                transfers.appendChild(button);
            }
            body.appendChild(transfers);
        }

        const link = el('a', 'map-action', t('map.openStop'));
        link.href = `/stops/${encodeURIComponent(stopId)}?red=${slug}`;
        body.appendChild(link);
        const plan = el('div', 'map-plan');
        const planTo = el('a', 'map-action map-action--plan', t('plan.howTo'));
        planTo.href = PlannerLink.url('to', slug, stopId, stop[0]);
        const planFrom = el('a', 'map-action map-action--plan', t('plan.leaveFrom'));
        planFrom.href = PlannerLink.url('from', slug, stopId, stop[0]);
        plan.append(planTo, planFrom);
        body.appendChild(plan);
        openPanel();
    }

    // ---------- arranque ----------

    // Selector de línea: todas las líneas de todas las redes, agrupadas por red. Elegir una de una red oculta la muestra.
    function fillLinePicker(select) {
        const sChosen = select.value;
        select.replaceChildren(el('option', null, t('map.pickLine')));
        select.firstChild.value = '';
        for (const info of state.index) {
            const group = el('optgroup');
            group.label = networkName(info.slug);
            for (const [id, code, name] of info.lines) {
                const option = el('option', null, `${code} · ${name}`);
                option.value = `${info.slug}|${id}`;
                group.appendChild(option);
            }
            select.appendChild(group);
        }
        select.value = sChosen;
    }

    function buildLinePicker() {
        const select = document.getElementById('map-line');
        fillLinePicker(select);
        select.addEventListener('change', async () => {
            if (!select.value) return;
            const [slug, id] = select.value.split('|');
            if (!state.visible.has(slug)) await toggleNetwork(slug, true);
            const line = state.networks[slug] && state.networks[slug].data.lines.find((l) => l.id === id);
            if (line) selectLine(slug, line);
        });
    }


    function normalize(str) {
        return (str || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    // 0 si el código es exacto; 10 si no se parece.
    function lineScore(normCode, normName, normQuery) {
        if (normCode === normQuery) return 0;
        if (normCode.startsWith(normQuery)) return 1;
        if (normCode.includes(normQuery)) return 2;
        if (normName.startsWith(normQuery)) return 3;
        return 10;
    }

    function searchLines(tokens, normQuery) {
        const matches = [];
        for (const net of state.index) {
            const normNet = normalize(networkName(net.slug));
            for (const [id, code, name, color] of net.lines) {
                const normCode = normalize(code);
                const normName = normalize(name);
                const fullText = `${normCode} ${normName} ${normNet}`;
                if (tokens.every((token) => fullText.includes(token))) {
                    matches.push({ score: lineScore(normCode, normName, normQuery), net, id, code, name, color });
                }
            }
        }
        matches.sort((a, b) => a.score - b.score || a.code.localeCompare(b.code));
        return matches.slice(0, MAX_LINE_RESULTS);
    }

    // Una por nombre y red: los dos sentidos de una calle se llaman igual.
    function searchStops(tokens, normQuery) {
        const matches = [];
        for (const [slug, net] of Object.entries(state.networks)) {
            const unlisted = new Set(net.data.unlisted || []);
            for (const [stopId, stop] of Object.entries(net.data.stops)) {
                if (unlisted.has(stopId)) continue;
                const normStop = normalize(stop[0]);
                if (tokens.every((token) => normStop.includes(token))) {
                    let score = 1;
                    if (normStop.startsWith(normQuery)) score = 0;
                    matches.push({ score, slug, stopId, name: stop[0] });
                }
            }
        }
        matches.sort((a, b) => a.score - b.score || a.name.localeCompare(b.name));
        const seen = new Set();
        const unique = matches.filter((match) => {
            const key = `${match.slug}|${match.name}`;
            if (seen.has(key)) return false;
            seen.add(key);
            return true;
        });
        return unique.slice(0, MAX_STOP_RESULTS);
    }

    function searchOption(id, className, mark, title, subtitle, onPick) {
        const item = el('li');
        const button = el('button', className);
        button.type = 'button';
        button.id = id;
        button.setAttribute('role', 'option');
        button.appendChild(mark);
        const info = el('div', 'map-search-info');
        info.appendChild(el('span', 'map-search-title', title));
        info.appendChild(el('span', 'map-search-net', subtitle));
        button.appendChild(info);
        button.addEventListener('click', onPick);
        item.appendChild(button);
        return item;
    }

    // La lista de resultados debajo del buscador: enseñarla, ocultarla y moverse por ella con las flechas.
    function resultList(input, list) {
        let active = -1;
        const items = () => list.querySelectorAll('.map-search-item');

        function hide() {
            list.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            active = -1;
        }

        function show(nodes) {
            list.replaceChildren(...nodes);
            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            active = -1;
        }

        function highlight(index) {
            active = index;
            items().forEach((item, i) => {
                const isCurrent = i === index;
                item.classList.toggle('is-selected', isCurrent);
                if (isCurrent) {
                    item.scrollIntoView({ block: 'nearest' });
                    input.setAttribute('aria-activedescendant', item.id);
                }
            });
        }

        // step: 1 baja y -1 sube; de la última se pasa a la primera y al revés.
        function move(step) {
            const count = items().length;
            if (count === 0) return;
            if (active < 0 && step < 0) highlight(count - 1);
            else highlight((active + step + count) % count);
        }

        // El resultado marcado o, sin ninguno, el primero.
        const current = () => items()[Math.max(active, 0)] || null;

        return { hide, show, move, current, isOpen: () => !list.hidden };
    }

    function lineOption(match, index, onPick) {
        const chip = lineChip({ code: match.code, color: match.color });
        return searchOption(`map-opt-${index}`, 'map-search-item', chip, match.name, networkName(match.net.slug), () => onPick(match));
    }

    function stopOption(match, index, onPick) {
        const dot = el('span', 'map-stop-dot');
        dot.style.setProperty('--net-color', networkColor(match.slug));
        const subtitle = `${networkName(match.slug)} · ${t('map.search.stop')}`;
        return searchOption(`map-opt-stop-${index}`, 'map-search-item is-stop', dot, match.name, subtitle, () => onPick(match));
    }

    // Enciende la red de la línea si hace falta y la marca en el mapa; devuelve lo que se escribe en el buscador.
    async function showFoundLine(match) {
        if (!state.visible.has(match.net.slug)) await toggleNetwork(match.net.slug, true);
        const line = state.networks[match.net.slug]?.data.lines.find((candidate) => candidate.id === match.id);
        if (!line) return null;
        selectLine(match.net.slug, line);
        return `${match.code} · ${match.name}`;
    }

    async function showFoundStop(match) {
        if (!state.visible.has(match.slug)) await toggleNetwork(match.slug, true);
        const stop = state.networks[match.slug]?.data.stops[match.stopId];
        if (!stop) return null;
        state.map.setView([stop[1], stop[2]], Math.max(state.map.getZoom(), 15));
        selectStop(match.slug, match.stopId);
        return match.name;
    }

    function buildSearch() {
        const input = document.getElementById('map-search-input');
        const clear = document.getElementById('map-search-clear');
        const resultsNode = document.getElementById('map-search-results');
        if (!input || !clear || !resultsNode) return;
        const results = resultList(input, resultsNode);

        const picker = (showFound) => async (match) => {
            const text = await showFound(match);
            if (text !== null) {
                input.value = text;
                clear.hidden = false;
            }
            results.hide();
        };
        const pickLine = picker(showFoundLine);
        const pickStop = picker(showFoundStop);

        function doSearch() {
            const query = input.value.trim();
            clear.hidden = query.length === 0;
            const normQuery = normalize(query);
            const tokens = normQuery.split(/\s+/).filter(Boolean);
            if (!tokens.length) {
                results.hide();
                return;
            }
            const options = [
                ...searchLines(tokens, normQuery).map((match, index) => lineOption(match, index, pickLine)),
                ...searchStops(tokens, normQuery).map((match, index) => stopOption(match, index, pickStop)),
            ];
            if (options.length === 0) options.push(el('li', 'map-search-empty', t('map.search.empty')));
            results.show(options);
        }

        function onKey(event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (results.isOpen()) results.move(1);
                else doSearch();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (results.isOpen()) results.move(-1);
            } else if (event.key === 'Enter' && results.isOpen() && results.current()) {
                event.preventDefault();
                results.current().click();
            } else if (event.key === 'Escape' && results.isOpen()) {
                event.stopPropagation();
                results.hide();
            }
        }

        // Las paradas de tren, metro y tranvía pesan poco: se cargan al buscar para encontrar estaciones de redes ocultas.
        let railLoading = null;
        function loadRailForSearch() {
            if (railLoading) return;
            const rail = state.index.filter((n) => n.kind !== 'bus').map((n) => loadNetwork(n.slug).catch(() => null));
            railLoading = Promise.all(rail).then(() => {
                if (input.value.trim()) doSearch();
            });
        }

        input.addEventListener('input', () => {
            loadRailForSearch();
            doSearch();
        });
        input.addEventListener('focus', () => {
            if (input.value.trim()) doSearch();
        });
        input.addEventListener('keydown', onKey);
        clear.addEventListener('click', () => {
            input.value = '';
            clear.hidden = true;
            results.hide();
            input.focus();
        });
        document.addEventListener('click', (event) => {
            const bar = document.getElementById('map-search-bar');
            if (bar && !bar.contains(event.target)) results.hide();
        });
    }

    // ---------- redes en el mapa: grupos, hoja (móvil) y panel (ordenador) ----------
    // Tren, metro y tranvía; autobús; y las redes locales por comarca, cuando el índice trae su comarca (pack).
    const GROUPS = ['rail', 'bus', 'local'];

    function groupOf(info) {
        if (info.pack) return 'local';
        if (info.kind === 'bus') return 'bus';
        return 'rail';
    }

    function groupsInUse() {
        return GROUPS.filter((group) => state.index.some((info) => groupOf(info) === group));
    }

    function visibleIn(group) {
        return state.index.filter((info) => groupOf(info) === group && state.visible.has(info.slug)).length;
    }

    // Un texto que llega en cada idioma ({es, eu…}) o tal cual.
    function localized(value) {
        if (value && typeof value === 'object') return value[document.documentElement.lang] || value.es || '';
        return String(value || '');
    }

    function linesLabel(info) {
        const count = (info.lines || []).length;
        if (count === 1) return t('map.linesOne');
        return t('map.linesCount', { n: count });
    }

    function filterRow(info) {
        const button = el('button', 'map-filter');
        button.type = 'button';
        button.dataset.mapNetwork = info.slug;
        button.setAttribute('aria-pressed', 'false');
        button.style.setProperty('--net-color', info.color);
        button.appendChild(el('span', 'map-filter-swatch'));
        button.appendChild(el('span', 'map-filter-name', networkName(info.slug)));
        button.appendChild(el('span', 'map-filter-count', linesLabel(info)));
        button.appendChild(el('span', 'map-filter-switch'));
        button.addEventListener('click', () => toggleNetwork(info.slug, !state.visible.has(info.slug)));
        return button;
    }

    // Las redes locales, debajo de su comarca (en el orden de la lista de comarcas): su marca (las iniciales, en su
    // color) y su nombre.
    function localRows(section, infos) {
        const packs = new Map();
        for (const info of infos) {
            let pack = info.pack;
            if (typeof pack !== 'object') pack = { id: String(pack), name: String(pack) };
            if (!packs.has(pack.id)) packs.set(pack.id, { pack, members: [] });
            packs.get(pack.id).members.push(info);
        }
        const ordered = [...packs.values()].sort((a, b) => (a.pack.order || 0) - (b.pack.order || 0));
        for (const { pack, members } of ordered) {
            const head = el('div', 'map-pack');
            const mark = el('span', 'map-pack-mark', localized(pack.mark));
            mark.style.background = pack.color || 'var(--bide-muted)';
            head.appendChild(mark);
            head.appendChild(el('span', null, localized(pack.name)));
            section.appendChild(head);
            for (const info of members) section.appendChild(filterRow(info));
        }
    }

    function buildFilters() {
        const nav = document.getElementById('map-filters');
        nav.replaceChildren();
        for (const group of groupsInUse()) {
            const section = el('section', 'map-section');
            section.dataset.mapSection = group;
            section.appendChild(el('h3', 'map-section-title', t('map.group.' + group)));
            const infos = state.index.filter((info) => groupOf(info) === group);
            if (group === 'local') {
                localRows(section, infos);
            } else {
                for (const info of infos) section.appendChild(filterRow(info));
            }
            nav.appendChild(section);
        }
        buildPresets();
        buildTabs();
        buildGroupChips();
    }

    function buildPresets() {
        const presets = document.getElementById('map-presets');
        presets.replaceChildren();
        for (const [group, key] of [['rail', 'map.allRail'], ['bus', 'map.allBus']]) {
            const button = el('button', 'map-preset', t(key));
            button.type = 'button';
            button.id = 'map-all-' + group;
            button.addEventListener('click', () => showAllOf(group));
            presets.appendChild(button);
        }
        const clearBtn = el('button', 'map-preset', t('map.clearAll'));
        clearBtn.id = 'map-clear-all';
        clearBtn.type = 'button';
        clearBtn.hidden = true;
        clearBtn.addEventListener('click', clearAllNetworks);
        presets.appendChild(clearBtn);
    }

    // Todas las redes de un grupo de una vez: se cargan a la vez y las líneas se dibujan juntas al acabar.
    async function showAllOf(group) {
        const infos = state.index.filter((info) => groupOf(info) === group && !state.visible.has(info.slug));
        await Promise.all(infos.map((info) => toggleNetwork(info.slug, true)));
    }

    // Pestañas de la hoja en el móvil; en el ordenador se ven todos los grupos seguidos.
    function buildTabs() {
        const tabs = document.getElementById('map-tabs');
        tabs.replaceChildren();
        const groups = groupsInUse();
        if (!groups.includes(state.tab)) state.tab = groups[0];
        for (const group of groups) {
            const tab = el('button', 'map-tab');
            tab.type = 'button';
            tab.setAttribute('role', 'tab');
            tab.dataset.mapTab = group;
            tab.addEventListener('click', () => setTab(group));
            tabs.appendChild(tab);
        }
        setTab(state.tab);
    }

    function setTab(group) {
        state.tab = group;
        for (const tab of document.querySelectorAll('[data-map-tab]')) {
            tab.setAttribute('aria-selected', String(tab.dataset.mapTab === group));
        }
        for (const section of document.querySelectorAll('[data-map-section]')) {
            section.classList.toggle('is-inactive', section.dataset.mapSection !== group);
        }
    }

    // Un chip por grupo debajo del buscador (móvil): abre la hoja en su pestaña.
    function buildGroupChips() {
        const chips = document.getElementById('map-groups');
        chips.replaceChildren();
        for (const group of groupsInUse()) {
            const chip = el('button', 'map-group');
            chip.type = 'button';
            chip.dataset.mapGroup = group;
            chip.setAttribute('aria-controls', 'map-networks');
            chip.addEventListener('click', () => openNetworks(group));
            chips.appendChild(chip);
        }
    }

    function openNetworks(group) {
        if (group) setTab(group);
        document.getElementById('map-networks').classList.add('is-open');
        document.getElementById('map-networks-backdrop').hidden = false;
        document.getElementById('map-networks-open').setAttribute('aria-expanded', 'true');
        document.getElementById('map-networks-close').focus();
    }

    // Cierra la hoja; false si no estaba abierta.
    function closeNetworks() {
        const sheet = document.getElementById('map-networks');
        if (!sheet.classList.contains('is-open')) return false;
        sheet.classList.remove('is-open');
        document.getElementById('map-networks-backdrop').hidden = true;
        document.getElementById('map-networks-open').setAttribute('aria-expanded', 'false');
        return true;
    }

    // ---------- estaciones ----------
    // Paradas de tren, metro o tranvía de al menos dos redes a menos de STATION_METERS: una sola estación, una cápsula
    // con un punto por red (también las de autobús de al lado). Desde STATION_MIN_ZOOM sus paradas sueltas se esconden.
    const STATION_METERS = 200;
    const STATION_MIN_ZOOM = 13;
    const LABEL_MIN_ZOOM = 14;
    const MAX_STATION_DOTS = 5;
    const GRID_LAT = 0.002;
    const GRID_LON = 0.0028;

    function gridCell(at) {
        return [Math.floor(at[0] / GRID_LAT), Math.floor(at[1] / GRID_LON)];
    }

    function gridOf(items) {
        const grid = new Map();
        for (const item of items) {
            const key = gridCell(item.at).join(':');
            if (!grid.has(key)) grid.set(key, []);
            grid.get(key).push(item);
        }
        return grid;
    }

    function nearbyIn(grid, at) {
        const [gy, gx] = gridCell(at);
        const out = [];
        for (let dy = -1; dy <= 1; dy++) {
            for (let dx = -1; dx <= 1; dx++) {
                for (const item of grid.get((gy + dy) + ':' + (gx + dx)) || []) {
                    if (distanceMeters(item.at, at) <= STATION_METERS) out.push(item);
                }
            }
        }
        return out;
    }

    // Las paradas juntas por cercanía (las de cerca de una cerca también): cada grupo, una estación.
    function clusterStops(items) {
        const grid = gridOf(items);
        const parent = new Map(items.map((item) => [item, item]));
        const rootOf = (item) => {
            let root = item;
            while (parent.get(root) !== root) root = parent.get(root);
            return root;
        };
        for (const item of items) {
            for (const other of nearbyIn(grid, item.at)) {
                if (other !== item) parent.set(rootOf(other), rootOf(item));
            }
        }
        const groups = new Map();
        for (const item of items) {
            const root = rootOf(item);
            if (!groups.has(root)) groups.set(root, []);
            groups.get(root).push(item);
        }
        return [...groups.values()];
    }

    function centerOf(members) {
        const lat = members.reduce((sum, member) => sum + member.at[0], 0) / members.length;
        const lon = members.reduce((sum, member) => sum + member.at[1], 0) / members.length;
        return [lat, lon];
    }

    // El nombre más corto de los de sus paradas («Abando» frente a «Bilbao-Intermod. Abando Indalecio Prieto»).
    function stationName(members) {
        const names = members.map((member) => member.name.split('/')[0].trim());
        return names.sort((a, b) => a.length - b.length)[0];
    }

    function stationMarker(center, slugs, primary, name) {
        const pill = el('span', 'map-station');
        for (const slug of slugs.slice(0, MAX_STATION_DOTS)) {
            const dot = el('span', 'map-station-dot');
            dot.style.background = networkColor(slug);
            pill.appendChild(dot);
        }
        const icon = L.divIcon({ className: 'map-station-icon', html: pill, iconSize: [0, 0] });
        const marker = L.marker(center, { icon, title: name, alt: name, riseOnHover: true });
        marker.on('click', () => selectStop(primary.network.slug, primary.stopId));
        return marker;
    }

    function labelMarker(center, name, isStation) {
        const text = el('span', 'map-label', name);
        if (isStation) text.classList.add('is-station');
        const icon = L.divIcon({ className: 'map-label-icon', html: text, iconSize: [0, 0] });
        return L.marker(center, { icon, interactive: false, keyboard: false });
    }

    function refreshStations() {
        for (const [layer, marker] of state.stationMembers) layer.addLayer(marker);
        state.stationMembers = [];
        for (const layer of [state.stationLayer, state.labelLayer]) {
            if (layer) state.map.removeLayer(layer);
        }
        state.stationLayer = L.layerGroup();
        state.labelLayer = L.layerGroup();
        const rail = [];
        const buses = [];
        for (const network of Object.values(state.networks)) {
            if (!state.visible.has(network.slug)) continue;
            for (const [stopId, marker] of Object.entries(network.stopMarkers)) {
                const stop = network.data.stops[stopId];
                const item = { network, stopId, marker, name: stop[0], at: [stop[1], stop[2]] };
                if (isBus(network.slug)) buses.push(item);
                else rail.push(item);
            }
        }
        const busGrid = gridOf(buses);
        const named = [];
        for (const members of clusterStops(rail)) {
            const center = centerOf(members);
            const slugs = new Set(members.map((member) => member.network.slug));
            const isStation = slugs.size > 1;
            for (const near of nearbyIn(busGrid, center)) slugs.add(near.network.slug);
            const name = stationName(members);
            if (isStation) {
                for (const member of members) state.stationMembers.push([member.network.stopLayer, member.marker]);
                state.stationLayer.addLayer(stationMarker(center, [...slugs], members[0], name));
            }
            if (!named.some((done) => done.name === name && distanceMeters(done.at, center) < 400)) {
                named.push({ name, at: center });
                state.labelLayer.addLayer(labelMarker(center, name, isStation));
            }
        }
        updateStationLayers(state.map.getZoom());
    }

    function toggleLayer(layer, show) {
        if (!layer) return;
        if (show && !state.map.hasLayer(layer)) layer.addTo(state.map);
        if (!show && state.map.hasLayer(layer)) state.map.removeLayer(layer);
    }

    function updateStationLayers(zoom) {
        const showStations = zoom >= STATION_MIN_ZOOM;
        for (const [layer, marker] of state.stationMembers) {
            if (showStations) layer.removeLayer(marker);
            else layer.addLayer(marker);
        }
        toggleLayer(state.stationLayer, showStations);
        toggleLayer(state.labelLayer, zoom >= LABEL_MIN_ZOOM);
    }

    // Los grupos, los botones, los contadores y el panel los escribe esta página: al cambiar de idioma se rehacen.
    function changeLanguage() {
        I18n.applyTranslations(document);
        if (!state.index) return;
        buildFilters();
        fillLinePicker(document.getElementById('map-line'));
        updateFiltersState();
        const selected = state.selectedLine;
        if (selected) selectLine(selected.slug, selected.line);
        else if (!document.getElementById('map-panel').hidden) closePanel();
    }

    async function start() {
        if (window.I18n) {
            document.documentElement.lang = I18n.getLang();
            I18n.applyTranslations(document);
            window.addEventListener('bide:lang', changeLanguage);
        }
        state.renderer = L.canvas({ padding: 0.5, tolerance: 6 });
        // Bizkaia y Gipuzkoa enteras; Renfe llega hasta León, pero eso no es lo que se busca al abrir el mapa.
        // zoomSnap de un cuarto: en el móvil Bizkaia y Gipuzkoa llenan la pantalla en vez de saltar un zoom entero hacia fuera.
        state.map = L.map('network-map', { zoomControl: true, preferCanvas: true, zoomSnap: 0.25, zoomDelta: 1 }).fitBounds([[42.83, -3.45], [43.45, -1.78]]);
        // El fondo: las teselas de OSM (apagadas) y, si dejan de llegar, el mapa base propio de Euskal Herria.
        const tiles = {
            maxZoom: 19,
            className: 'map-osm',
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
        };
        import('/js/route/basemap.js')
            .then((basemap) => basemap.addAreaBasemap(L, state.map, OSM_TILES, tiles))
            .catch(() => L.tileLayer(OSM_TILES, tiles).addTo(state.map));
        state.map.on('zoomend', updateStopLayers);
        document.getElementById('map-panel-close').addEventListener('click', closePanel);
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;
            if (!closeNetworks()) closePanel();
        });
        document.getElementById('map-networks-open').addEventListener('click', () => {
            if (!closeNetworks()) openNetworks(null);
        });
        document.getElementById('map-networks-close').addEventListener('click', closeNetworks);
        document.getElementById('map-networks-backdrop').addEventListener('click', closeNetworks);

        const loading = document.getElementById('map-loading');
        try {
            const response = await fetch(DATA_URL + 'index.json');
            state.index = (await response.json()).networks;
            buildFilters();
            buildLinePicker();
            buildSearch();
            updateFiltersState();
            loading.hidden = true;
        } catch (error) {
            loading.textContent = t('map.error');
        }
    }

    // Para las pruebas de interfaz: abrir una línea o una parada sin tener que acertar con el ratón en el lienzo.
    window.BideMap = {
        // Si aún se están calculando y dibujando líneas (los filtros recién pulsados).
        drawing: () => busy.count > 0 || pendingRefresh.size > 0,
        // Cuántos trozos de línea de una red hay dibujados.
        drawnLines: (slug) => (state.networks[slug] || { lineLayers: [] }).lineLayers.length,
        selectLine: async (slug, lineId) => {
            if (!state.visible.has(slug)) {
                await toggleNetwork(slug, true);
            }
            const line = state.networks[slug] && state.networks[slug].data.lines.find((l) => l.id === lineId);
            if (line) selectLine(slug, line);
            return Boolean(line);
        },
        selectStop: async (slug, stopId) => {
            if (!state.visible.has(slug)) {
                await toggleNetwork(slug, true);
            }
            if (!state.networks[slug]) return false;
            selectStop(slug, String(stopId));
            return true;
        },
        loaded: () => Object.keys(state.networks),
        search: (query) => {
            const input = document.getElementById('map-search-input');
            if (input) {
                input.value = query;
                input.dispatchEvent(new Event('input'));
            }
        },
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
