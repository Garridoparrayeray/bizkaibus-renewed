// Info y el aviso legal de las páginas de línea, parada y red: la vista y el diálogo van vacíos, con «Cargando…», y se
// rellenan la primera vez que se abren (bideDeferred(), bide-components.php). Al llegar se traducen y se avisa con
// «bide:deferred» a quien se engancha a ellos (bide-info.js, new-badge.js).
const BideDeferred = (() => {
    const panel = document.getElementById('legal-panel');
    let filled = false;
    let loading = false;

    // Lo que va detrás del título, que ya está: así no se pierde el foco ni se mueve lo que se ve.
    function fillWith(target, source, selectorsInPlace) {
        target.querySelector('[data-deferred-status]').remove();
        source.querySelectorAll(selectorsInPlace).forEach((node) => node.remove());
        target.append(...source.childNodes);
    }

    async function load() {
        // Son los mismos en todas las redes: siempre la misma dirección, que es la que guarda el service worker.
        const { html } = await Api.forNetwork(BideNetworks.DEFAULT).appInfo();
        const template = document.createElement('template');
        template.innerHTML = html;
        I18n.applyTranslations(template.content);
        fillWith(document.querySelector('[data-bide-view="info"]'), template.content.querySelector('[data-bide-view="info"]'), '.bide-view-head');
        fillWith(panel, template.content.querySelector('#legal-panel'), '#legal-close, h3');
        filled = true;
        window.dispatchEvent(new Event('bide:deferred'));
    }

    function eachStatus(paint) {
        document.querySelectorAll('[data-deferred-status]').forEach(paint);
    }

    // No ha llegado (sin conexión, el servidor caído o un bloqueador que corta /api/): un enlace a la portada, que los
    // lleva dentro. Al volver a abrirlos se vuelve a pedir.
    function showError() {
        eachStatus((status) => {
            const link = document.createElement('a');
            link.className = 'alert-link';
            link.href = '/#' + status.dataset.deferredStatus;
            link.textContent = I18n.t('bide.deferred.home');
            status.replaceChildren(I18n.t('bide.deferred.error') + ' ', link);
        });
    }

    async function fill() {
        if (filled || loading) return;
        loading = true;
        eachStatus((status) => {
            status.textContent = I18n.t('app.loading');
        });
        try {
            await load();
        } catch (error) {
            showError();
        }
        loading = false;
    }

    panel.addEventListener('click', (e) => {
        if (e.target === panel || e.target.closest('#legal-close')) panel.close();
    });

    return { fill };
})();
