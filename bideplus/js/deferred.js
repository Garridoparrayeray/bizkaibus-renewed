// Info y el aviso legal de las páginas de línea, parada y red: no van en ellas (bideDeferred(), bide-components.php), se
// piden la primera vez que se abren. Al entrar en la página se traducen y se avisa con «bide:deferred» a quien se
// engancha a ellos (bide.js, bide-info.js, new-badge.js).
const BideDeferred = (() => {
    let loading = null;
    let ready = false;

    async function fetchViews() {
        // Son los mismos en todas las redes: siempre la misma dirección, que es la que guarda el service worker.
        const { html } = await Api.forNetwork(BideNetworks.DEFAULT).appInfo();
        const template = document.createElement('template');
        template.innerHTML = html;
        I18n.applyTranslations(template.content);
        document.querySelector('.bide-views').appendChild(template.content.querySelector('[data-bide-view="info"]'));
        document.body.appendChild(template.content);
        setUpLegal();
        ready = true;
        window.dispatchEvent(new Event('bide:deferred'));
    }

    function setUpLegal() {
        const panel = document.getElementById('legal-panel');
        document.getElementById('legal-close').addEventListener('click', () => panel.close());
        panel.addEventListener('click', (e) => {
            if (e.target === panel) panel.close();
        });
    }

    // Una sola petición aunque se pulse dos veces; si falla, la siguiente vez se vuelve a pedir.
    function load() {
        if (!loading) {
            loading = fetchViews().catch((error) => {
                loading = null;
                throw error;
            });
        }
        return loading;
    }

    return { load, isReady: () => ready };
})();
