(function () {
    'use strict';

    const root = document.documentElement;
    const SLOW_MS = 400;
    const MAX_MS = 8000;
    const SPLASH_KEY = 'bide_splash';
    let showTimer = null;
    let maxTimer = null;
    const holds = [];
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function hide() {
        clearTimeout(showTimer);
        clearTimeout(maxTimer);
        root.classList.remove('is-loading');
    }

    function show() {
        if (reduceMotion) return;
        root.classList.add('is-loading');
        clearTimeout(maxTimer);
        maxTimer = setTimeout(hide, MAX_MS);
    }

    // La red de una dirección de la app (/?red=, /stops/, /lines/; sin ?red=, la de siempre) o «bide» si es de Bide+ (el
    // inicio, el mapa, el estado…): la de su pantalla de carga en js/splashes.js.
    function splashOf(url) {
        const networks = window.BideNetworks;
        const red = url.searchParams.get('red');
        const inApp = url.pathname === '/' || /^\/(stops|lines)\//.test(url.pathname);
        if (!networks || !inApp) return 'bide';
        if (red && networks.exists(red)) return red;
        if (url.pathname === '/') return 'bide';
        return networks.DEFAULT;
    }

    // Cada página trae solo su pantalla de carga: al ir a otra red (o de una red al inicio, o del inicio a una red), se
    // cambia por la de la página a la que se va, para que no salga la de la que se deja. La suya se guarda para volver.
    let ownSplash = null;

    function useSplash(key) {
        const current = document.querySelector('.splash');
        if (!current || current.classList.contains('splash--' + key)) return;
        let next = null;
        if (ownSplash && ownSplash.classList.contains('splash--' + key)) {
            next = ownSplash;
        } else if (window.BideSplashes && window.BideSplashes[key]) {
            const template = document.createElement('template');
            template.innerHTML = window.BideSplashes[key];
            next = template.content.firstElementChild;
        }
        if (!next) return;
        if (!ownSplash) ownSplash = current;
        current.replaceWith(next);
    }

    // Sin dirección, la de esta página; con ella, la pantalla de carga de la página a la que se va.
    function arm(href) {
        if (href) useSplash(splashOf(new URL(href, window.location.href)));
        clearTimeout(showTimer);
        showTimer = setTimeout(show, SLOW_MS);
    }

    function whenEverythingLoaded() {
        const pageLoaded = new Promise(function (resolve) {
            if (document.readyState === 'complete') {
                resolve();
            } else {
                window.addEventListener('load', resolve);
            }
        });
        return pageLoaded.then(function () {
            const pending = [];
            if (document.fonts) pending.push(document.fonts.ready);
            // Las diferidas (loading="lazy", como las redes locales sin activar, ocultas) no se descargan hasta que se
            // ven: no son de la primera vista y esperarlas dejaría la pantalla de carga hasta MAX_MS.
            Array.prototype.forEach.call(document.images, function (image) {
                if (image.loading === 'lazy') return;
                if (image.decode) pending.push(image.decode().catch(function () {}));
            });
            return Promise.all(pending);
        });
    }

    // Lo que la pantalla de carga espera además de la página: la tarjeta de la parada o de la línea (navigation.js).
    function hold(promise) {
        holds.push(promise.catch(function () {}));
    }

    function finish() {
        clearTimeout(showTimer);
        if (!root.classList.contains('is-loading')) return;
        const plus = document.querySelector('.splash .wm-plus, .splash .splash-spin');
        if (!plus) {
            hide();
            return;
        }
        plus.addEventListener('animationiteration', hide, { once: true });
        setTimeout(hide, 1600);
    }

    function isFirstVisitOfSession() {
        let first = true;
        try {
            first = sessionStorage.getItem(SPLASH_KEY) !== '1';
            sessionStorage.setItem(SPLASH_KEY, '1');
        } catch (e) {
            first = true;
        }
        return first || /[?&]splash\b/.test(window.location.search);
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        let link = null;
        if (event.target.closest) link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download')) return;
        if (link.target && link.target !== '_self') return;
        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search) return;
        arm(url.href);
    });

    // Al volver atrás a esta página, guardada tal cual (bfcache), con la suya.
    window.addEventListener('pageshow', function (event) {
        if (!event.persisted) return;
        hide();
        const current = document.querySelector('.splash');
        if (ownSplash && current && current !== ownSplash) current.replaceWith(ownSplash);
    });

    window.bideSplash = { arm: arm, hold: hold };

    const mode = root.getAttribute('data-splash');
    if (mode === 'open' || (mode === 'first' && isFirstVisitOfSession())) {
        show();
    } else {
        arm();
    }
    whenEverythingLoaded().then(function () {
        return Promise.all(holds);
    }).then(finish);
})();
