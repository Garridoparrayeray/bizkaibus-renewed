// Mapa de la línea abierta en «Consultar horarios»: su recorrido, parada a parada.
import { FEATURES, NETWORK_SLUG, el, state } from './core.js';

// El fondo, como el del mapa de la red: las teselas de OpenStreetMap y, si dejan de llegar (OSM caído o bloqueado), el
// mapa base propio de Euskal Herria (js/route/basemap.js).
const BASEMAP_MODULE = '/js/route/basemap.js';
const OSM_TILES = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
const TILES = {
    maxZoom: 19,
    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>',
};

// Leaflet (con su versión en la ruta: se guarda en caché sin caducidad) y el módulo del fondo solo se bajan al abrir el
// mapa de una línea; la librería del mapa base propio, solo si no llegan las teselas.
async function loadMapCode() {
    const basemap = await import(BASEMAP_MODULE);
    await basemap.loadLeaflet();
    return basemap;
}

const mapState = {
    map: null,
    lineId: null,
    layers: [],
};

function ensureLineMap(basemap) {
    if (mapState.map) return mapState.map;
    // attributionControl activo a propósito: la licencia ODbL de OpenStreetMap
    // exige que la atribución sea visible, no solo estar puesta en el string.
    mapState.map = L.map('line-map', { zoomControl: false });
    basemap.addAreaBasemap(L, mapState.map, OSM_TILES, TILES);
    mapState.map.attributionControl.setPrefix(false);
    mapState.map.setView([43.263, -2.935], 11);
    return mapState.map;
}

function cssColor(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

// Los recorridos de una línea en el mapa. Devuelve las capas, para quitarlas, y los puntos, para encuadrar.
function drawLine(map, color, data) {
    const routeLayers = [];
    const points = [];
    for (const pattern of data.patterns || []) {
        const latlngs = (pattern.stops || []).map((s) => [s.lat, s.lon]);
        if (latlngs.length < 2) continue;
        routeLayers.push(L.polyline(latlngs, { color, weight: 3.5, opacity: 0.65 }).addTo(map));
        points.push(...latlngs);
    }
    return { routeLayers, points };
}

function removeLayers() {
    if (!mapState.map) return;
    mapState.layers.forEach((layer) => mapState.map.removeLayer(layer));
    mapState.layers = [];
}

// Al cerrar la línea: se quita del mapa y, al abrir otra (o la misma), se vuelve a encuadrar.
export function clearLineMap() {
    removeLayers();
    mapState.lineId = null;
}

function renderLineMap(data, basemap) {
    if (!data || !data.line) return;
    const net = BideNetworks.get(NETWORK_SLUG);
    // El color de la app (el de la red, o el rosa de «mi amor»).
    const color = cssColor('--primary') || net?.brand?.color || cssColor('--bide-green');
    const map = ensureLineMap(basemap);
    removeLayers();
    const drawn = drawLine(map, color, data);
    mapState.layers = drawn.routeLayers;
    mapState.lineId = String(data.line.id);
    // Se encuadra cuando el mapa ya tiene su tamaño: la tarjeta acaba de aparecer.
    setTimeout(() => {
        map.invalidateSize();
        if (drawn.points.length > 0) map.fitBounds(drawn.points, { padding: [24, 24] });
    }, 100);
}

export async function loadLineMap(lineId) {
    let data;
    let basemap;
    try {
        [data, basemap] = await Promise.all([Api.lineRoute(lineId), loadMapCode()]);
    } catch (e) {
        return;
    }
    if (state.currentLine?.id !== lineId) return;
    renderLineMap(data, basemap);
}

export function setUpLineMap() {
    if (!FEATURES.line_map) el.lineMap.hidden = true;
}
