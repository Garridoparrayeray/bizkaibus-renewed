// Info: qué redes se guardan para usarlas sin conexión (js/offline.js), las comarcas de redes locales y el formulario de
// sugerencias y errores.
(() => {
    const root = document.documentElement;
    if (!root.classList.contains('bide')) return;

    const MAX_FEEDBACK = 1500;
    const FEEDBACK_INBOX = 'https://plusa.es/api/public/inquiries';
    const SEND_TIMEOUT_MS = 12000;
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
    const offlineSizes = {};
    const offlineLines = {};

    function offlineDetail(slug, saved) {
        if (saved) return [translate('bide.offline.saved', { date: formatDate(saved.generated) }), formatSize(saved.bytes)].filter(Boolean).join(' · ');
        return formatSize(offlineSizes[slug]);
    }

    // js/offline.js puede no haber cargado (un fallo de red): sin él no hay horarios sin conexión ni buscador de comarcas.
    function offlineLoaded() {
        return typeof BideOffline !== 'undefined';
    }

    function offlineSupported() {
        return offlineLoaded() && BideOffline.supported();
    }

    function renderOffline() {
        if (!offlineList) return;
        offlineList.replaceChildren();
        if (!offlineSupported()) {
            offlineList.appendChild(createNode('li', 'bide-offline-unsupported', translate('bide.offline.unsupported')));
            return;
        }
        const saved = BideOffline.saved();
        offlineList.appendChild(saveAllItem(saved));
        for (const slug of BideNetworks.activeSlugs()) {
            const name = BideNetworks.name(slug);
            const item = createNode('li', 'bide-offline-item');
            const label = createNode('label', 'bide-switch');
            const text = createNode('span', 'bide-switch-text');
            text.append(createNode('span', 'bide-swatch bide-swatch--' + slug), createNode('strong', null, name));
            const detail = createNode('small', 'bide-switch-detail', offlineDetail(slug, saved[slug]));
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
        const missing = BideNetworks.activeSlugs().filter((slug) => !saved[slug]);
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

    // Guarda esas redes una tras otra y va diciendo cuántas lleva (show). Devuelve si alguna falló.
    async function saveEach(slugs, show) {
        let failed = false;
        for (const [index, slug] of slugs.entries()) {
            show(translate('bide.offline.savingAll', { done: index, total: slugs.length }));
            await BideOffline.save(slug).catch(() => { failed = true; });
        }
        return failed;
    }

    async function saveAll(button, slugs) {
        button.disabled = true;
        const failed = await saveEach(slugs, (text) => { button.textContent = text; });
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

    // ===== Ajustes › Redes locales =====

    const locals = document.querySelector('[data-bide-view="locales"]');
    // La pestaña de territorio elegida (null sin pestañas, con un solo territorio).
    let territory = null;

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
            let lines = '';
            if (offlineLines[slug]) lines = I18n.count('bide.locals.lines', offlineLines[slug]);
            cell.textContent = [BideNetworks.text(slug, 'town'), lines].filter(Boolean).join(' · ');
        });
    }

    // Al abrir, la pestaña del territorio de la primera comarca activada o, sin ninguna, la primera.
    function firstTerritory() {
        const buttons = locals.querySelectorAll('[data-locals-territory]');
        if (buttons.length === 0) return null;
        const active = BideNetworks.packs.find((pack) => BideNetworks.activePacks().includes(pack.id));
        if (active) return active.territory;
        return buttons[0].getAttribute('data-locals-territory');
    }

    // data-search ya llega normalizado (Models\Search::normalize), como la búsqueda. Buscando, salen las comarcas de
    // todos los territorios y no se marca ninguna pestaña.
    function filterLocals() {
        let query = '';
        if (offlineLoaded()) query = BideOffline.normalize(locals.querySelector('[data-locals-search]').value);
        let shown = 0;
        locals.querySelectorAll('[data-locals-territory]').forEach((button) => {
            button.setAttribute('aria-pressed', String(!query && button.getAttribute('data-locals-territory') === territory));
        });
        locals.querySelectorAll('[data-locals-pack]').forEach((pack) => {
            let visible = pack.getAttribute('data-search').includes(query);
            if (!query && territory) visible = pack.getAttribute('data-territory') === territory;
            pack.hidden = !visible;
            if (visible) shown++;
        });
        locals.querySelector('[data-locals-none]').hidden = shown > 0;
    }

    // Al activar una comarca, sus redes salen en el inicio y se guardan sin conexión; al desactivarla, se borran.
    async function changePack(toggle) {
        const id = toggle.getAttribute('data-locals-toggle');
        const status = locals.querySelector(`[data-locals-status="${id}"]`);
        const slugs = BideNetworks.packs.find((pack) => pack.id === id).networks;
        status.textContent = '';
        if (!BideNetworks.setPack(id, toggle.checked)) {
            toggle.checked = !toggle.checked;
            status.textContent = translate('bide.locals.blocked');
            return;
        }
        if (!offlineSupported()) return;
        toggle.disabled = true;
        if (toggle.checked) {
            const failed = await saveEach(slugs, (text) => { status.textContent = text; });
            let done = translate('bide.locals.saved');
            if (failed) done = translate('bide.offline.error');
            status.textContent = done;
        } else {
            for (const slug of slugs) await BideOffline.remove(slug).catch(() => {});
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
        const search = locals.querySelector('[data-locals-search]');
        search.closest('label').hidden = !offlineLoaded();
        search.addEventListener('input', filterLocals);
        locals.querySelectorAll('[data-locals-territory]').forEach((button) => {
            button.addEventListener('click', () => {
                territory = button.getAttribute('data-locals-territory');
                search.value = '';
                filterLocals();
            });
        });
        territory = firstTerritory();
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

    // Lo mismo que technicalData, con las claves que admite Plusa (cualquier otra la descarta).
    function technicalContext() {
        let installed = 'no';
        if (root.classList.contains('is-standalone')) installed = 'sí';
        return {
            version: feedback.dataset.feedbackVersion || '',
            page: location.pathname,
            platform: navigator.platform || '',
            screen: `${window.innerWidth}×${window.innerHeight} (×${window.devicePixelRatio || 1})`,
            language: root.lang,
            installed,
            online: String(navigator.onLine),
            userAgent: navigator.userAgent,
        };
    }

    // El buzón de consultas de Plusa. Va como text/plain para que el navegador no haga la petición previa (CORS).
    // Si no contesta en SEND_TIMEOUT_MS, se da por caído.
    async function sendToPlusa(parts, reply) {
        const type = feedback.querySelector('[data-feedback-type][aria-pressed="true"]').dataset.feedbackType;
        const payload = { app: 'bide-plus', kind: type, message: parts.text, email: reply, locale: root.lang, context: {}, website: '' };
        if (feedback.querySelector('[data-feedback-tech]').checked) payload.context = technicalContext();
        const limit = new AbortController();
        const timer = setTimeout(() => limit.abort(), SEND_TIMEOUT_MS);
        try {
            const response = await fetch(FEEDBACK_INBOX, { method: 'POST', headers: { 'Content-Type': 'text/plain' }, body: JSON.stringify(payload), signal: limit.signal });
            return response.status;
        } finally {
            clearTimeout(timer);
        }
    }

    // No ha llegado a Plusa: el mismo mensaje por correo, con un enlace que pulsa la persona (abrirlo solo, segundos
    // después de su toque, lo bloquean los navegadores del móvil).
    function offerEmail(parts) {
        const link = document.createElement('a');
        link.className = 'alert-link';
        link.href = `mailto:${parts.email}?subject=${encodeURIComponent(parts.subject)}&body=${encodeURIComponent(parts.body)}`;
        link.textContent = translate('bide.feedback.openMail');
        feedback.querySelector('[data-feedback-status]').replaceChildren(translate('bide.feedback.fallback') + ' ', link);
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
        feedback.querySelector('[data-feedback-send]').addEventListener('click', async (event) => {
            const parts = feedbackParts();
            if (!parts.text) {
                setFeedbackStatus('bide.feedback.empty');
                textarea.focus();
                return;
            }
            const replyField = feedback.querySelector('[data-feedback-reply]');
            const reply = replyField.value.trim();
            if (reply && !replyField.checkValidity()) {
                setFeedbackStatus('bide.feedback.emailInvalid');
                replyField.focus();
                return;
            }
            const button = event.currentTarget;
            button.disabled = true;
            setFeedbackStatus('bide.feedback.sending');
            let status = 0;
            try {
                status = await sendToPlusa(parts, reply);
            } catch (error) {
                status = 0;
            }
            button.disabled = false;
            if (status === 201) {
                textarea.value = '';
                count.textContent = `0 / ${MAX_FEEDBACK}`;
                if (reply) setFeedbackStatus('bide.feedback.sentReply', { email: reply });
                else setFeedbackStatus('bide.feedback.sent');
                return;
            }
            // Sin conexión, demasiados envíos seguidos o Plusa caído: el correo de siempre.
            offerEmail(parts);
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

    // ===== Tarifas de cada red =====

    // Sus precios (<data class="bide-price">, bideFares() en bide-components.php) y el día en que se comprobaron, en el
    // formato del idioma.
    function formatPrices() {
        if (!window.I18n) {
            return;
        }
        const format = new Intl.NumberFormat(I18n.getLang(), { style: 'currency', currency: 'EUR' });
        document.querySelectorAll('data.bide-price').forEach((node) => {
            node.textContent = format.format(Number(node.value));
        });
        const day = new Intl.DateTimeFormat(I18n.getLang(), { day: 'numeric', month: 'long', year: 'numeric' });
        document.querySelectorAll('[data-fares-checked]').forEach((node) => {
            node.textContent = I18n.t('bide.fares.checked', { date: day.format(new Date(node.dataset.faresChecked + 'T12:00:00')) });
        });
    }

    renderOffline();
    setUpLocals();
    loadOfflineSizes();
    setUpFeedback();
    formatPrices();
    window.addEventListener('bide:deferred', setUpFeedback);
    window.addEventListener('bide:deferred', formatPrices);
    if (offlineLoaded()) {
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
        formatPrices();
    });
})();
