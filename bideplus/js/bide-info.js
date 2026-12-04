// Info: qué redes se guardan para usarlas sin conexión (js/offline.js), las comarcas de redes locales y el formulario de
// sugerencias y errores.
(() => {
    const root = document.documentElement;
    if (!root.classList.contains('bide')) return;

    const MAX_FEEDBACK = 1500;
    const OFFLINE_START_DELAY_MS = 3000;
    // Si el navegador no queda libre, la descarga empieza igual pasado este tiempo.
    const OFFLINE_IDLE_TIMEOUT_MS = 10000;

    function translate(key, vars) {
        if (window.I18n) return I18n.t(key, vars);
        return key;
    }

    function createNode(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== null && text !== undefined) node.textContent = text;
        return node;
    }

    function formatSize(bytes) {
        if (!Number.isFinite(bytes)) return '';
        if (bytes < 1024 * 1024) return Math.max(1, Math.round(bytes / 1024)) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
    }

    function formatDate(iso) {
        if (!iso) return '';
        const [year, month, day] = iso.split('-');
        return `${day}/${month}/${year}`;
    }

    // ===== Horarios sin conexión =====

    const offlineList = document.querySelector('[data-bide-offline]');
    let offlineSizes = {};
    let offlineLines = {};

    function offlineDetail(slug, saved) {
        if (saved) return [translate('bide.offline.saved', { date: formatDate(saved.generated) }), formatSize(saved.bytes)].filter(Boolean).join(' · ');
        return formatSize(offlineSizes[slug]);
    }

    function renderOffline() {
        if (!offlineList) return;
        offlineList.replaceChildren();
        if (typeof BideOffline === 'undefined' || !BideOffline.supported()) {
            offlineList.appendChild(createNode('li', 'bide-offline-unsupported', translate('bide.offline.unsupported')));
            return;
        }
        const saved = BideOffline.saved();
        offlineList.appendChild(saveAllItem(saved));
        for (const slug of activeSlugs()) {
            const name = BideNetworks.name(slug);
            const item = createNode('li', 'bide-offline-item');
            const label = createNode('label');
            const text = createNode('span', 'bide-offline-text');
            text.append(createNode('span', 'bide-swatch bide-swatch--' + slug), createNode('strong', null, name));
            const detail = createNode('small', 'bide-offline-detail', offlineDetail(slug, saved[slug]));
            text.appendChild(detail);
            const toggle = createNode('input', 'bide-toggle');
            toggle.type = 'checkbox';
            toggle.checked = Boolean(saved[slug]);
            toggle.setAttribute('aria-label', translate('bide.offline.toggle', { app: name }));
            toggle.addEventListener('change', () => changeOffline(slug, toggle, detail));
            label.append(text, toggle);
            item.appendChild(label);
            offlineList.appendChild(item);
        }
    }

    // «Guardar todas las redes»: todas las paradas y líneas, con su horario oficial y, donde hay, la hora estimada.
    function saveAllItem(saved) {
        const item = createNode('li', 'bide-offline-all');
        const button = createNode('button', 'bide-offline-all-button');
        button.type = 'button';
        const missing = activeSlugs().filter((slug) => !saved[slug]);
        if (missing.length === 0) {
            button.textContent = translate('bide.offline.allSaved');
            button.disabled = true;
        } else {
            const bytes = missing.reduce((sum, slug) => sum + (offlineSizes[slug] || 0), 0);
            button.textContent = [translate('bide.offline.saveAll'), formatSize(bytes)].filter(Boolean).join(' · ');
        }
        button.addEventListener('click', () => saveAll(button, missing));
        item.appendChild(button);
        return item;
    }

    async function saveAll(button, slugs) {
        button.disabled = true;
        let failed = false;
        for (const [index, slug] of slugs.entries()) {
            button.textContent = translate('bide.offline.savingAll', { done: index, total: slugs.length });
            await BideOffline.save(slug).catch(() => { failed = true; });
        }
        renderOffline();
        if (failed) {
            const status = offlineList.querySelector('.bide-offline-all-button');
            if (status) status.textContent = translate('bide.offline.error');
        }
    }

    async function changeOffline(slug, toggle, detail) {
        toggle.disabled = true;
        try {
            if (toggle.checked) {
                detail.textContent = translate('bide.offline.saving');
                const saved = await BideOffline.save(slug);
                detail.textContent = offlineDetail(slug, saved);
            } else {
                BideOffline.choose();
                await BideOffline.remove(slug);
                detail.textContent = offlineDetail(slug, null);
            }
        } catch (error) {
            toggle.checked = false;
            await BideOffline.remove(slug).catch(() => {});
            detail.textContent = translate('bide.offline.error');
        } finally {
            toggle.disabled = false;
        }
    }

    async function loadOfflineSizes() {
        try {
            const response = await fetch('/offline-data/index.json', { cache: 'no-store' });
            if (!response.ok) return;
            const index = await response.json();
            for (const network of index.networks || []) {
                offlineSizes[network.slug] = network.bytes;
                offlineLines[network.slug] = network.lines;
            }
            renderOffline();
            renderLocalLines();
        } catch (error) {
            // Sin conexión se ven las redes sin su tamaño.
        }
    }

    // Las redes que se pueden guardar: las locales, solo con su comarca activada.
    function activeSlugs() {
        return BideNetworks.slugs.filter((slug) => BideNetworks.isActive(slug));
    }

    // ===== Ajustes › Redes locales =====

    const locals = document.querySelector('[data-bide-view="locales"]');

    // Sin tildes ni mayúsculas: «leioa» encuentra «Leioa» y «onati», «Oñati».
    function plain(text) {
        return text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    }

    function syncLocalToggles() {
        if (!locals) return;
        const active = BideNetworks.activePacks();
        locals.querySelectorAll('[data-locals-toggle]').forEach((toggle) => {
            if (!toggle.disabled) toggle.checked = active.includes(toggle.getAttribute('data-locals-toggle'));
        });
    }

    // En cada red, su pueblo y cuántas líneas tiene (de offline-data/index.json).
    function renderLocalLines() {
        if (!locals) return;
        locals.querySelectorAll('[data-locals-lines]').forEach((cell) => {
            const slug = cell.getAttribute('data-locals-lines');
            const network = BideNetworks.all[slug];
            const count = offlineLines[slug];
            let lines = '';
            if (count === 1) lines = translate('bide.locals.line');
            else if (count > 1) lines = translate('bide.locals.lines', { n: count });
            cell.textContent = [network.local.town, lines].filter(Boolean).join(' · ');
        });
    }

    function filterLocals() {
        const query = plain(locals.querySelector('[data-locals-search]').value);
        const territory = locals.querySelector('[data-locals-territory][aria-pressed="true"]');
        let shown = 0;
        locals.querySelectorAll('[data-locals-pack]').forEach((pack) => {
            let visible = plain(pack.getAttribute('data-search')).includes(query);
            // Buscando, salen las de todos los territorios.
            if (!query && territory) visible = pack.getAttribute('data-territory') === territory.getAttribute('data-locals-territory');
            pack.hidden = !visible;
            if (visible) shown++;
        });
        locals.querySelector('[data-locals-none]').hidden = shown > 0;
    }

    // Al activar una comarca, sus redes salen en el inicio y se guardan sin conexión; al desactivarla, se borran.
    async function changePack(toggle) {
        const id = toggle.getAttribute('data-locals-toggle');
        const status = locals.querySelector(`[data-locals-status="${id}"]`);
        const pack = BideNetworks.packs.find((one) => one.id === id);
        const offline = typeof BideOffline !== 'undefined' && BideOffline.supported();
        BideNetworks.setPack(id, toggle.checked);
        status.textContent = '';
        if (!offline) return;
        toggle.disabled = true;
        let failed = false;
        if (toggle.checked) {
            status.textContent = translate('bide.offline.saving');
            for (const slug of pack.networks) await BideOffline.save(slug).catch(() => { failed = true; });
            status.textContent = translate('bide.locals.saved');
            if (failed) status.textContent = translate('bide.offline.error');
        } else {
            for (const slug of pack.networks) await BideOffline.remove(slug).catch(() => {});
        }
        toggle.disabled = false;
        renderOffline();
    }

    function setUpLocals() {
        if (!locals) return;
        syncLocalToggles();
        locals.addEventListener('change', (e) => {
            if (e.target.matches('[data-locals-toggle]')) changePack(e.target);
        });
        locals.querySelector('[data-locals-search]').addEventListener('input', filterLocals);
        locals.querySelectorAll('[data-locals-territory]').forEach((button) => {
            button.addEventListener('click', () => {
                locals.querySelectorAll('[data-locals-territory]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
                filterLocals();
            });
        });
        filterLocals();
        // Activada o desactivada en otra pestaña.
        window.addEventListener('storage', () => {
            syncLocalToggles();
            renderOffline();
        });
    }

    // ===== Sugerencias y errores =====

    // El formulario puede llegar después, con Info (js/deferred.js): se busca al prepararlo.
    let feedback = null;

    function feedbackParts() {
        const type = feedback.querySelector('[data-feedback-type][aria-pressed="true"]');
        const text = feedback.querySelector('[data-feedback-text]').value.trim();
        const subject = translate('bide.feedback.subject', { type: type.textContent.trim() });
        let body = text;
        if (feedback.querySelector('[data-feedback-tech]').checked) body += '\n\n---\n' + technicalData();
        return { email: feedback.dataset.feedbackEmail, subject, text, body };
    }

    // Lo justo para reproducir un fallo: versión, página, sistema y pantalla. Nada de ubicación ni favoritos.
    function technicalData() {
        let app = 'Bide+';
        if (window.__bbNetwork) app = BideNetworks.name(window.__bbNetwork);
        let installed = 'no';
        if (root.classList.contains('is-standalone')) installed = 'sí';
        return [
            'Versión: ' + (feedback.dataset.feedbackVersion || ''),
            'App: ' + app + ' · ' + location.pathname,
            'Sistema: ' + navigator.userAgent,
            `Pantalla: ${window.innerWidth}×${window.innerHeight} (×${window.devicePixelRatio || 1}) · instalada: ${installed} · idioma: ${root.lang}`,
        ].join('\n');
    }

    function setFeedbackStatus(key, vars) {
        feedback.querySelector('[data-feedback-status]').textContent = translate(key, vars);
    }

    function setUpFeedback() {
        feedback = document.querySelector('.bide-feedback');
        if (!feedback) return;
        const textarea = feedback.querySelector('[data-feedback-text]');
        const count = feedback.querySelector('[data-feedback-count]');
        textarea.addEventListener('input', () => {
            count.textContent = `${textarea.value.length} / ${MAX_FEEDBACK}`;
            feedback.querySelector('[data-feedback-status]').textContent = '';
        });
        feedback.querySelectorAll('[data-feedback-type]').forEach((button) => {
            button.addEventListener('click', () => {
                feedback.querySelectorAll('[data-feedback-type]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
            });
        });
        feedback.querySelector('[data-feedback-send]').addEventListener('click', () => {
            const parts = feedbackParts();
            if (!parts.text) {
                setFeedbackStatus('bide.feedback.empty');
                textarea.focus();
                return;
            }
            location.href = `mailto:${parts.email}?subject=${encodeURIComponent(parts.subject)}&body=${encodeURIComponent(parts.body)}`;
        });
        feedback.querySelector('[data-feedback-copy]').addEventListener('click', async () => {
            const parts = feedbackParts();
            if (!parts.text) {
                setFeedbackStatus('bide.feedback.empty');
                textarea.focus();
                return;
            }
            try {
                await navigator.clipboard.writeText(`${parts.subject}\n\n${parts.body}`);
                setFeedbackStatus('bide.feedback.copied', { email: parts.email });
            } catch (error) {
                textarea.select();
            }
        });
    }

    renderOffline();
    setUpLocals();
    loadOfflineSizes();
    setUpFeedback();
    window.addEventListener('bide:deferred', setUpFeedback);
    if (typeof BideOffline !== 'undefined') {
        const refreshOffline = () => BideOffline.refresh().then((updated) => {
            if (updated) renderOffline();
        }).catch(() => {});
        // Fuera del camino crítico: unos segundos después de cargar la página y cuando el navegador está libre.
        const startOffline = () => setTimeout(() => {
            if ('requestIdleCallback' in window) requestIdleCallback(refreshOffline, { timeout: OFFLINE_IDLE_TIMEOUT_MS });
            else refreshOffline();
        }, OFFLINE_START_DELAY_MS);
        if (document.readyState === 'complete') startOffline();
        else window.addEventListener('load', startOffline, { once: true });
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') refreshOffline();
        });
        window.addEventListener('online', refreshOffline);
    }
    // Al cambiar de idioma se rehace la lista con los textos nuevos.
    window.addEventListener('bide:lang', () => {
        renderOffline();
        renderLocalLines();
    });
})();
