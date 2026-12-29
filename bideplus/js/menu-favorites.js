(function () {
    'use strict';

    const KEY = 'bide_fav_networks';
    const section = document.getElementById('tr');
    const favList = document.getElementById('tiles-fav');
    const restList = document.getElementById('tiles-rest');
    // Las redes locales de comarcas sin activar esperan aquí, sin verse (Ajustes › Redes locales).
    const localList = document.getElementById('tiles-local');
    const locals = document.getElementById('locals');
    const localsEmpty = document.getElementById('locals-empty');
    const localsManage = document.getElementById('locals-manage');
    const SHOWN_PACK_KEY = 'bide-local-pack-shown';
    const localsToggle = document.getElementById('locals-toggle');
    const localsBody = document.getElementById('locals-body');
    const localsSummary = document.getElementById('locals-summary');
    const LOCALS_CLOSED_KEY = 'bide-locals-closed';
    const editButton = document.getElementById('nets-edit');
    const allButton = document.getElementById('nets-all');
    const allCount = document.getElementById('nets-all-count');
    const hint = document.getElementById('nets-hint');
    const empty = document.getElementById('nets-empty');
    const toast = document.getElementById('nets-toast');
    const toastText = document.getElementById('nets-toast-text');
    const toastUndo = document.getElementById('nets-toast-undo');
    const TOAST_MS = 7000;
    let toastTimer = null;
    let undoFavorites = null;
    const items = Array.from(favList.children);
    const order = items.map(slugOf);
    let editing = false;
    let open = false;
    let shownPack = null;
    let localsClosed = false;

    function slugOf(item) {
        return item.querySelector('a.tile').getAttribute('data-app');
    }

    function translate(key, fallback, vars) {
        if (!window.I18n) return fallback;
        return window.I18n.t(key, vars);
    }

    function readSaved() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem(KEY));
        } catch (e) {
            saved = null;
        }
        // Sin elegir, las de la página (Networks::defaultFavorites), que son también las del planificador.
        if (!Array.isArray(saved)) {
            saved = (favList.getAttribute('data-default') || '').split(',');
        }
        return saved.filter(function (slug) {
            return order.includes(slug);
        });
    }

    // Las locales, solo con su comarca activada.
    function readFavorites() {
        return readSaved().filter(function (slug) {
            return BideNetworks.isActive(slug);
        });
    }

    // Las de comarcas desactivadas siguen guardadas detrás: vuelven a salir al activarlas.
    function saveFavorites(favorites) {
        const parked = readSaved().filter(function (slug) {
            return !BideNetworks.isActive(slug);
        });
        try {
            localStorage.setItem(KEY, JSON.stringify(favorites.concat(parked)));
        } catch (e) {
            // Sin sitio o sin permiso para guardar: solo vale para esta visita.
        }
    }

    function render() {
        const active = BideNetworks.activeSlugs();
        const favorites = readFavorites();
        const rest = order.filter(function (slug) {
            return active.includes(slug) && !favorites.includes(slug);
        });
        const parked = order.filter(function (slug) {
            return !active.includes(slug);
        });
        favorites.forEach(function (slug) {
            favList.appendChild(items[order.indexOf(slug)]);
        });
        rest.forEach(function (slug) {
            restList.appendChild(items[order.indexOf(slug)]);
        });
        parked.forEach(function (slug) {
            localList.appendChild(items[order.indexOf(slug)]);
        });
        renderLocals();
        items.forEach(function (item) {
            const pin = item.querySelector('.tile-pin');
            const isFavorite = favorites.includes(slugOf(item));
            const name = nameOf(slugOf(item));
            let label = translate('menu.nets.add', 'Añadir {name} a tus redes', { name: name });
            if (isFavorite) label = translate('menu.nets.remove', 'Quitar {name} de tus redes', { name: name });
            let word = translate('menu.nets.addShort', 'Añadir');
            if (isFavorite) word = translate('menu.nets.removeShort', 'Quitar');
            pin.hidden = !editing;
            pin.classList.toggle('is-fav', isFavorite);
            pin.setAttribute('aria-label', label);
            pin.querySelector('.tile-pin-text').textContent = word;
        });
        const showRest = editing || open;
        empty.hidden = favorites.length > 0;
        allButton.hidden = rest.length === 0;
        allButton.setAttribute('aria-expanded', String(showRest));
        allCount.textContent = translate('menu.nets.more', '{n} más', { n: rest.length });
        restList.hidden = !showRest || rest.length === 0;
        hint.hidden = !editing;
        section.classList.toggle('is-editing', editing);
        editButton.setAttribute('aria-pressed', String(editing));
        let editLabel = translate('menu.nets.edit', 'Editar');
        if (editing) editLabel = translate('menu.nets.done', 'Hecho');
        editButton.textContent = editLabel;
    }

    function readShownPack() {
        try {
            return localStorage.getItem(SHOWN_PACK_KEY);
        } catch (e) {
            return null;
        }
    }

    function readLocalsClosed() {
        try {
            return localStorage.getItem(LOCALS_CLOSED_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    // Plegada o desplegada, como la dejó la persona; sin almacenamiento se pliega igual, sin recordarlo.
    function setLocalsClosed(closed) {
        localsClosed = closed;
        try {
            if (closed) localStorage.setItem(LOCALS_CLOSED_KEY, '1');
            else localStorage.removeItem(LOCALS_CLOSED_KEY);
        } catch (e) {
            // Sin almacenamiento.
        }
    }

    function showPack(id) {
        shownPack = id;
        try {
            localStorage.setItem(SHOWN_PACK_KEY, id);
        } catch (e) {
            // Sin almacenamiento se cambia igual, sin recordarlo.
        }
    }

    // Las comarcas activadas, en chips, y las redes de la elegida (la última que se tocó, o la primera) en una fila.
    function renderLocals() {
        if (!locals) return;
        const active = BideNetworks.activePacks();
        let shown = shownPack;
        if (!active.includes(shown)) shown = active[0] || null;
        locals.querySelectorAll('[data-locals-chip]').forEach(function (chip) {
            const id = chip.getAttribute('data-locals-chip');
            chip.hidden = !active.includes(id);
            chip.setAttribute('aria-pressed', String(id === shown));
        });
        locals.querySelectorAll('[data-locals-row]').forEach(function (row) {
            row.hidden = row.getAttribute('data-locals-row') !== shown;
        });
        localsEmpty.hidden = active.length > 0;
        localsManage.hidden = active.length === 0;
        // Plegada: solo el título y, debajo, sus comarcas, en el idioma de la app (los chips se traducen después).
        localsBody.hidden = localsClosed;
        localsToggle.setAttribute('aria-expanded', String(!localsClosed));
        localsSummary.textContent = active.map(function (id) {
            return translate('pack.' + id + '.name', locals.querySelector('[data-locals-chip="' + id + '"]').textContent, {});
        }).join(' · ');
        localsSummary.hidden = !localsClosed || active.length === 0;
    }

    function nameOf(slug) {
        const name = items[order.indexOf(slug)].querySelector('a.tile').getAttribute('data-name');
        return translate('net.' + slug + '.name', name, {});
    }

    // Lo que se acaba de hacer, dicho con palabras y con vuelta atrás: la ficha cambia de lista y, sin esto, desaparece
    // de donde se tocó sin más.
    function announce(text, previous) {
        undoFavorites = previous;
        toastText.textContent = text;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(hideToast, TOAST_MS);
    }

    function hideToast() {
        toast.hidden = true;
        undoFavorites = null;
    }

    // La pantalla no salta: lo que había bajo el dedo sigue en su sitio aunque la lista de arriba crezca o encoja.
    function keepInPlace(anchor, change) {
        const before = anchor.getBoundingClientRect().top;
        change();
        window.scrollBy(0, anchor.getBoundingClientRect().top - before);
    }

    function toggleFavorite(slug, anchor) {
        const previous = readFavorites();
        const favorites = previous.slice();
        const at = favorites.indexOf(slug);
        let text = translate('menu.nets.added', '{name} añadida a tus redes', { name: nameOf(slug) });
        if (at === -1) {
            favorites.push(slug);
        } else {
            favorites.splice(at, 1);
            text = translate('menu.nets.removed', '{name} quitada de tus redes', { name: nameOf(slug) });
        }
        saveFavorites(favorites);
        keepInPlace(anchor, render);
        announce(text, previous);
    }

    editButton.addEventListener('click', function () {
        editing = !editing;
        render();
    });
    allButton.addEventListener('click', function () {
        open = !open;
        render();
    });
    if (locals) {
        localsToggle.addEventListener('click', function () {
            setLocalsClosed(!localsClosed);
            renderLocals();
        });
        locals.addEventListener('click', function (event) {
            const chip = event.target.closest('[data-locals-chip]');
            if (!chip) return;
            showPack(chip.getAttribute('data-locals-chip'));
            renderLocals();
        });
    }
    section.addEventListener('click', function (event) {
        const pin = event.target.closest('.tile-pin');
        if (pin) {
            toggleFavorite(pin.getAttribute('data-pin'), pin.closest('ul'));
            return;
        }
        if (editing && event.target.closest('a.tile')) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }, true);
    toastUndo.addEventListener('click', function () {
        if (undoFavorites === null) return;
        saveFavorites(undoFavorites);
        hideToast();
        render();
    });
    window.addEventListener('bide:lang', render);
    // Al activar o desactivar una comarca (aquí, en Ajustes, o en otra pestaña).
    window.addEventListener('bide:local-packs', function (event) {
        if (event.detail && event.detail.on) {
            showPack(event.detail.id);
            setLocalsClosed(false);
        }
        render();
    });
    window.addEventListener('storage', render);

    shownPack = readShownPack();
    localsClosed = readLocalsClosed();
    render();
})();
