(() => {
    const root = document.documentElement;
    if (!root.classList.contains('bide')) return;

    const APPS = {};
    BideNetworks.slugs.forEach((slug) => {
        APPS[slug] = { name: BideNetworks.name(slug), storageKey: BideNetworks.get(slug).favoritesKey };
    });
    // Las vistas que cuelgan de otra: su pestaña es la de esa y, abiertas desde ella, «Volver» vuelve a ella. Solo
    // cuentan si la página las tiene (Redes locales, con alguna comarca).
    const VIEW_PARENTS = { locales: 'ajustes' };
    const VIEWS = ['favoritos', 'avisos', 'ajustes', 'info', ...Object.keys(VIEW_PARENTS).filter((view) => document.querySelector(`[data-bide-view="${view}"]`))];
    // El aviso legal también tiene dirección (/#privacidad), como las vistas: la usa el pie de Plusa.
    const LEGAL_LINK = 'privacidad';
    const DEFERRED_TARGETS = ['info', LEGAL_LINK];
    const INSTALL_DISMISS_KEY = 'bide_install_dismissed';
    const INSTALL_DISMISS_MS = 30 * 24 * 60 * 60 * 1000;
    // Con Avisos abierto, las incidencias se renuevan solas (el CDN guarda cada consulta un minuto).
    const ALERTS_REFRESH_MS = 5 * 60 * 1000;
    const desktop = window.matchMedia('(min-width: 1024px)');
    const isMenu = !window.__bbNetwork;
    const labelCache = new Map();
    let currentView = null;
    let openTurn = 0;

    function translate(key, fallback) {
        const text = I18n.t(key);
        if (text === key) return fallback;
        return text;
    }

    function createNode(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== null && text !== undefined) node.textContent = text;
        return node;
    }

    function readFavorites(app) {
        try {
            const favorites = JSON.parse(localStorage.getItem(APPS[app].storageKey) || '[]');
            if (Array.isArray(favorites)) return favorites;
            return [];
        } catch (e) {
            return [];
        }
    }

    function appQuery(app) {
        if (app === BideNetworks.DEFAULT) return '';
        return '?red=' + app;
    }

    function groupTitle(app, tag) {
        const title = createNode(tag, 'bide-group');
        title.append(createNode('span', 'bide-swatch bide-swatch--' + app), document.createTextNode(APPS[app].name));
        return title;
    }

    function launchView() {
        const view = location.hash.slice(1);
        const url = new URL(location.href);
        const token = url.searchParams.get('aviso');
        if (!isMenu || !token) return view;
        url.searchParams.delete('aviso');
        if (AlertsStore.firstOpening(token)) {
            history.replaceState(history.state, '', url.pathname + url.search + url.hash);
            return view;
        }
        history.replaceState(history.state, '', url.pathname + url.search);
        return '';
    }

    function setActiveTab(view) {
        document.querySelectorAll('[data-bide-tab]').forEach((tab) => {
            const name = tab.getAttribute('data-bide-tab');
            let active = name === 'apps';
            if (view) active = name === (VIEW_PARENTS[view] || view);
            if (active) tab.setAttribute('aria-current', 'page');
            else tab.removeAttribute('aria-current');
        });
    }

    // En las páginas de línea, parada y red, Info y el aviso legal se piden la primera vez que se abren (js/deferred.js).
    function isPending(target) {
        return DEFERRED_TARGETS.includes(target) && typeof BideDeferred !== 'undefined' && !BideDeferred.isReady();
    }

    // Los pide y luego los abre, si mientras tanto no se ha abierto otra cosa. Sin conexión ya sale su aviso (js/api.js);
    // si lo que falla es el servidor, se va a la portada, que los lleva.
    function openWhenLoaded(target, open) {
        openTurn += 1;
        const turn = openTurn;
        BideDeferred.load().then(() => {
            if (turn === openTurn) open();
        }, (error) => {
            if (error.status) window.location.href = '/#' + target;
        });
    }

    function showView(view, addToHistory) {
        if (isPending(view)) {
            openWhenLoaded(view, () => showView(view, addToHistory));
            return;
        }
        openTurn += 1;
        const wasOpen = !!currentView;
        const fromParent = !!view && VIEW_PARENTS[view] === currentView;
        document.querySelectorAll('dialog[open]').forEach((dialog) => dialog.close());
        document.querySelectorAll('[data-bide-view]').forEach((section) => {
            section.hidden = section.getAttribute('data-bide-view') !== view;
        });
        currentView = view;
        root.classList.toggle('bide-view-open', !!view);
        setActiveTab(view);
        if (view === 'favoritos') renderFavorites();
        if (view === 'avisos') renderAlerts();
        if (addToHistory && fromParent) history.pushState({ ...history.state, bideView: view, bidePushed: true, bideParent: true }, '', '#' + view);
        else if (addToHistory && view && wasOpen) history.replaceState({ ...history.state, bideView: view }, '', '#' + view);
        else if (addToHistory && view) history.pushState({ ...history.state, bideView: view, bidePushed: true }, '', '#' + view);
        window.scrollTo(0, 0);
        if (view) {
            const heading = document.querySelector(`[data-bide-view="${view}"] h2`);
            heading.setAttribute('tabindex', '-1');
            heading.focus({ preventScroll: true });
        }
    }

    function closeView() {
        if (!currentView) return;
        if (history.state && history.state.bidePushed) {
            history.back();
            return;
        }
        // Abierta por su dirección (#ajustes), sin página anterior a la que volver.
        showView(null, false);
        history.replaceState(null, '', location.pathname + location.search);
    }

    // Desde una vista hija (Redes locales) a otra que no es su madre: antes, atrás hasta la madre, para que su entrada
    // no se quede en el historial.
    function selectTab(tab) {
        if (history.state && history.state.bideParent && VIEW_PARENTS[currentView] !== tab) {
            afterBack(() => openTab(tab));
            history.back();
            return;
        }
        openTab(tab);
    }

    function openTab(tab) {
        if (tab === 'apps') {
            if (currentView) closeView();
            else if (!isMenu) window.location.href = '/';
            return;
        }
        const backToParent = history.state && history.state.bideParent;
        if (currentView === tab || backToParent) closeView();
        else showView(tab, true);
    }

    // Sigue con next cuando el navegador ha vuelto atrás (popstate) o, si no avisa, a los 400 ms.
    function afterBack(next) {
        let done = false;
        const run = () => {
            if (done) return;
            done = true;
            next();
        };
        window.addEventListener('popstate', run, { once: true });
        setTimeout(run, 400);
    }

    // El operador ha cambiado el id de la línea o de la parada (la API da la de ahora, y en una parada el número viejo
    // en oldId): el favorito pasa al nuevo, sin repetirse si ya estaba.
    function renameFavorite(app, type, oldId, newId) {
        const seen = new Set();
        const favorites = [];
        for (const favorite of readFavorites(app)) {
            let renamed = favorite;
            if (favorite.type === type && favorite.refId === oldId) renamed = { type, refId: newId };
            const key = renamed.type + ':' + renamed.refId;
            if (seen.has(key)) continue;
            seen.add(key);
            favorites.push(renamed);
        }
        try {
            localStorage.setItem(APPS[app].storageKey, JSON.stringify(favorites));
        } catch (e) {
            return;
        }
    }

    async function favoriteLabel(app, favorite) {
        const cacheKey = `${app}:${favorite.type}:${favorite.refId}`;
        if (labelCache.has(cacheKey)) return labelCache.get(cacheKey);
        const api = Api.forNetwork(app);
        let label = { title: '#' + favorite.refId, area: '' };
        try {
            if (favorite.type === 'stop') {
                const stop = await api.stop(favorite.refId);
                const renumbered = stop.oldId !== undefined && stop.oldId !== null;
                if (renumbered && String(stop.id) !== favorite.refId) renameFavorite(app, 'stop', favorite.refId, String(stop.id));
                label = { title: stop.name, area: stop.area || '' };
            } else {
                const line = await api.line(favorite.refId);
                if (String(line.id) !== favorite.refId) renameFavorite(app, 'line', favorite.refId, String(line.id));
                label = { title: `${line.code} ${line.name}`, area: '' };
            }
        } catch (e) {
            return label;
        }
        labelCache.set(cacheKey, label);
        return label;
    }

    function favoriteItem(app, favorite, compact) {
        const item = createNode('li');
        const link = createNode('a', 'bide-fav');
        let section = '/lines/';
        let type = translate('bide.fav.line', 'Línea');
        if (favorite.type === 'stop') {
            section = '/stops/';
            type = translate('bide.fav.stop', 'Parada');
        }
        link.href = section + encodeURIComponent(favorite.refId).replace(/%3A/gi, ':') + appQuery(app);
        const text = createNode('span', 'bide-fav-text');
        const title = createNode('strong', null, '…');
        let detailText = type;
        if (compact) detailText = `${APPS[app].name} · ${type}`;
        const detail = createNode('span', null, detailText);
        text.append(title, detail);
        link.append(createNode('span', 'bide-swatch bide-swatch--' + app), text);
        item.append(link);
        favoriteLabel(app, favorite).then((label) => {
            title.textContent = label.title;
            if (!compact && label.area) detail.textContent = `${type} · ${label.area}`;
        });
        return item;
    }

    function renderFavorites() {
        document.querySelectorAll('[data-bide-favorites]').forEach((list) => {
            const compact = list.getAttribute('data-bide-favorites') === 'compact';
            let total = 0;
            list.replaceChildren();
            for (const app of Object.keys(APPS)) {
                const favorites = readFavorites(app);
                if (!favorites.length) continue;
                total += favorites.length;
                if (!compact) list.append(groupTitle(app, 'li'));
                favorites.forEach((favorite) => list.append(favoriteItem(app, favorite, compact)));
            }
            if (compact && !total) list.append(createNode('li', 'bide-empty', translate('app.favorites.empty', 'Busca una parada o línea y guárdala para verla aquí.')));
            const empty = list.parentElement.querySelector('[data-bide-favorites-empty]');
            if (empty) empty.hidden = total > 0;
        });
        fitRailFavorites();
    }

    // En la columna lateral del ordenador se ven los cuatro primeros favoritos; los demás, desplazando la lista.
    // Se vuelve a medir cuando cambia el alto de un favorito (su nombre llega después) y al cambiar la ventana.
    const RAIL_FAVORITES_VISIBLE = 4;
    let railFavoritesObserver = null;
    if ('ResizeObserver' in window) railFavoritesObserver = new ResizeObserver(() => fitRailFavorites());
    function fitRailFavorites() {
        document.querySelectorAll('.bide-rail-favorites .bide-fav-list').forEach((list) => {
            const last = list.children[RAIL_FAVORITES_VISIBLE - 1];
            if (list.children.length <= RAIL_FAVORITES_VISIBLE || !list.offsetParent || !last) {
                list.style.maxHeight = '';
                return;
            }
            if (railFavoritesObserver) [...list.children].forEach((item) => railFavoritesObserver.observe(item));
            const height = last.getBoundingClientRect().bottom - list.getBoundingClientRect().top + list.scrollTop;
            list.style.maxHeight = `${Math.ceil(height)}px`;
        });
    }
    window.addEventListener('resize', fitRailFavorites);
    document.fonts?.ready.then(fitRailFavorites);

    // Qué incidencias se piden, como en js/alerts-store.js: en Bizkaibus por línea, en Renfe por estación y por línea,
    // y en el resto toda la red (si hay algún favorito).
    function alertQueries(app, favorites) {
        const lines = favorites.filter((f) => f.type === 'line').map((f) => [f.refId, null]);
        const stops = favorites.filter((f) => f.type === 'stop').map((f) => [null, f.refId]);
        const mode = BideNetworks.get(app).features.alerts;
        if (mode === 'lines') return lines;
        if (mode === 'stops') return [...stops, ...lines];
        if (favorites.length) return [[null, null]];
        return [];
    }

    async function fetchAlerts(app) {
        const api = Api.forNetwork(app);
        const seen = new Set();
        const alerts = [];
        for (const [lineId, stopId] of alertQueries(app, readFavorites(app))) {
            let data;
            try {
                data = await api.alerts(lineId, stopId);
            } catch (e) {
                continue;
            }
            for (const alert of data.alerts || []) {
                const title = alert.summary || alert.title || '';
                const key = `${title}|${alert.description || ''}`;
                if (!title || seen.has(key)) continue;
                seen.add(key);
                alerts.push({ title, description: alert.description || '' });
            }
        }
        return alerts;
    }

    // El aviso general va siempre el primero, tenga la persona favoritos o no y haya cerrado el cartel o no.
    function noticeCard(notice) {
        const card = createNode('article', 'bide-card bide-alert');
        card.append(createNode('strong', null, translate('bide.notice.title', 'Aviso')));
        const text = createNode('p', null);
        BideLinks.append(text, BideNotice.textFor(notice));
        card.append(text);
        const more = BideNotice.linkFor(notice, 'bide-notice-link');
        if (more) card.append(more);
        return card;
    }

    async function generalNotice() {
        if (typeof BideNotice === 'undefined') return null;
        return BideNotice.active();
    }

    async function renderAlerts(quiet = false) {
        const list = document.querySelector('[data-bide-alerts]');
        if (!quiet) list.replaceChildren(createNode('p', 'bide-note', translate('app.loadingIncidents', 'Cargando incidencias…')));
        const groups = [];
        for (const app of Object.keys(APPS)) {
            const alerts = await fetchAlerts(app);
            if (alerts.length) groups.push({ app, alerts });
        }
        const notice = await generalNotice();
        list.replaceChildren();
        if (notice) {
            list.append(createNode('p', 'bide-group', translate('bide.notice.group', 'Aviso general')), noticeCard(notice));
        }
        if (!groups.length && !notice) {
            list.append(createNode('p', 'bide-empty', translate('bide.alerts.none', 'No hay avisos activos en tus favoritos.')));
            return;
        }
        for (const { app, alerts } of groups) {
            list.append(groupTitle(app, 'p'));
            for (const alert of alerts) {
                const card = createNode('article', 'bide-card bide-alert');
                card.append(createNode('strong', null, alert.title));
                if (alert.description) {
                    const description = createNode('p', null);
                    BideLinks.append(description, alert.description);
                    card.append(description);
                }
                list.append(card);
            }
        }
    }

    function syncLangSwitch() {
        document.querySelectorAll('[data-bide-lang-select]').forEach((select) => {
            select.value = I18n.getLang();
        });
    }

    function selectLang(lang) {
        if (lang === I18n.getLang()) return;
        I18n.setLang(lang);
    }

    function onLangChange() {
        syncLangSwitch();
        if (currentView === 'favoritos') renderFavorites();
    }

    function setUpInstallBanner() {
        const banner = document.querySelector('.bide-install');
        if (!banner) return;
        const hint = banner.querySelector('.bide-install-hint');
        const accept = banner.querySelector('.bide-install-accept');
        let installPrompt = null;

        function dismissedRecently() {
            try {
                return Date.now() - Number(localStorage.getItem(INSTALL_DISMISS_KEY) || 0) < INSTALL_DISMISS_MS;
            } catch (e) {
                return false;
            }
        }

        function show(isIos) {
            if (root.classList.contains('is-standalone') || desktop.matches || dismissedRecently()) return;
            let key = 'bide.install.text';
            if (isIos) key = 'bide.install.ios';
            hint.setAttribute('data-i18n', key);
            hint.textContent = translate(key, hint.textContent);
            accept.hidden = isIos;
            banner.hidden = false;
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            installPrompt = e;
            show(false);
        });
        window.addEventListener('appinstalled', () => {
            banner.hidden = true;
        });
        accept.addEventListener('click', async () => {
            if (!installPrompt) return;
            installPrompt.prompt();
            await installPrompt.userChoice.catch(() => null);
            installPrompt = null;
            banner.hidden = true;
        });
        banner.querySelector('.bide-install-dismiss').addEventListener('click', () => {
            banner.hidden = true;
            try {
                localStorage.setItem(INSTALL_DISMISS_KEY, String(Date.now()));
            } catch (e) {
                return;
            }
        });

        const userAgent = navigator.userAgent || '';
        const isIos = /iPhone|iPad|iPod/.test(userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (isIos && /Safari/.test(userAgent) && !/CriOS|FxiOS|EdgiOS/.test(userAgent)) show(true);
    }

    // Una pestaña dentro de un diálogo abierto (el menú ☰): al cerrarlo, el historial vuelve atrás, y la vista se abre
    // después de eso para que ese «atrás» no la cierre. Si el diálogo no estaba en el historial, se abre igual.
    function selectTabFromDialog(dialog, name) {
        afterBack(() => selectTab(name));
        dialog.close();
    }

    function openLegal() {
        if (isPending(LEGAL_LINK)) {
            openWhenLoaded(LEGAL_LINK, openLegal);
            return;
        }
        document.getElementById('legal-panel').showModal();
    }

    // Un enlace a /#info, /#ajustes… o /#privacidad (los del pie de Plusa, en su shadow DOM): lo que abre, para abrirlo
    // aquí mismo, como sus botones. Con Ctrl, Mayús o Alt sigue siendo un enlace normal.
    function linkedView(e) {
        if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return '';
        const link = e.composedPath().find((node) => node instanceof HTMLAnchorElement);
        if (!link || link.origin !== location.origin || link.pathname !== '/' || link.search) return '';
        const target = link.hash.slice(1);
        if (target === LEGAL_LINK || VIEWS.includes(target)) return target;
        return '';
    }

    function openLinkedView(e, target) {
        e.preventDefault();
        if (target === LEGAL_LINK) openLegal();
        else if (target !== currentView) showView(target, true);
    }

    document.addEventListener('click', (e) => {
        const tab = e.target.closest('[data-bide-tab]');
        const dialog = e.target.closest('dialog[open]');
        const linked = linkedView(e);
        if (linked) openLinkedView(e, linked);
        else if (tab && dialog) selectTabFromDialog(dialog, tab.getAttribute('data-bide-tab'));
        else if (tab) selectTab(tab.getAttribute('data-bide-tab'));
        else if (e.target.closest('[data-bide-close]')) closeView();
        else if (e.target.closest('[data-bide-legal]')) openLegal();
        else if (e.target.closest('[data-bide-menu-open]')) document.getElementById('bide-menu-sheet').showModal();
        else if (e.target.closest('[data-bide-menu-close]') || e.target.id === 'bide-menu-sheet') dialog.close();
    });

    document.addEventListener('change', (e) => {
        if (e.target.matches('[data-bide-lang-select]')) selectLang(e.target.value);
    });

    const closedByHistory = new Set();

    function watchDialog(dialog) {
        new MutationObserver(() => {
            const inHistory = history.state && history.state.bideDialog === dialog.id;
            if (dialog.open && !inHistory) history.pushState({ ...history.state, bideDialog: dialog.id }, '', location.href);
            else if (!dialog.open && closedByHistory.has(dialog)) closedByHistory.delete(dialog);
            else if (!dialog.open && inHistory) history.back();
        }).observe(dialog, { attributes: true, attributeFilter: ['open'] });
    }

    window.addEventListener('popstate', (e) => {
        const openDialog = document.querySelector('dialog[open]');
        if (openDialog && !(e.state && e.state.bideDialog === openDialog.id)) {
            closedByHistory.add(openDialog);
            openDialog.close();
        }
        const view = e.state && e.state.bideView;
        let nextView = null;
        if (VIEWS.includes(view)) nextView = view;
        if (nextView !== currentView) showView(nextView, false);
    });

    document.querySelectorAll('dialog[id]').forEach(watchDialog);
    window.addEventListener('bide:deferred', () => watchDialog(document.getElementById('legal-panel')));

    // Las redes locales de la columna, solo con su comarca activada (Ajustes › Redes locales).
    function syncLocalApps() {
        document.querySelectorAll('[data-local-app]').forEach((item) => {
            item.hidden = !BideNetworks.isActive(item.getAttribute('data-local-app'));
        });
    }

    const appsToggle = document.querySelector('.bide-rail-apps');
    if (appsToggle) {
        appsToggle.addEventListener('click', () => {
            const open = appsToggle.getAttribute('aria-expanded') !== 'true';
            appsToggle.setAttribute('aria-expanded', String(open));
            appsToggle.nextElementSibling.hidden = !open;
        });
    }

    if (isMenu) {
        const legalPanel = document.getElementById('legal-panel');
        document.getElementById('legal-close').addEventListener('click', () => legalPanel.close());
        legalPanel.addEventListener('click', (e) => {
            if (e.target === legalPanel) legalPanel.close();
        });
    }

    new MutationObserver(syncLangSwitch).observe(root, { attributes: true, attributeFilter: ['lang'] });
    window.addEventListener('storage', renderFavorites);
    window.addEventListener('storage', syncLocalApps);
    window.addEventListener('bide:local-packs', syncLocalApps);
    window.addEventListener('bide:favorites', renderFavorites);
    window.addEventListener('bide:lang', onLangChange);
    const refreshOpenAlerts = () => {
        if (currentView === 'avisos' && document.visibilityState === 'visible') renderAlerts(true);
    };
    setInterval(refreshOpenAlerts, ALERTS_REFRESH_MS);
    document.addEventListener('visibilitychange', refreshOpenAlerts);
    window.addEventListener('online', refreshOpenAlerts);
    syncLangSwitch();
    setUpInstallBanner();
    renderFavorites();
    syncLocalApps();

    const initialView = launchView();
    if (VIEWS.includes(initialView)) {
        history.replaceState({ ...history.state, bideView: initialView }, '', location.href);
        showView(initialView, false);
    } else {
        setActiveTab(null);
    }
    // Abierto por su dirección (/#privacidad): el aviso legal, y la dirección se queda sin él, como al cerrar una vista.
    if (initialView === LEGAL_LINK) {
        history.replaceState(history.state, '', location.pathname + location.search);
        openLegal();
    }
})();
