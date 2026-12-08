// Pie de Plusa para las apps del ecosistema: elemento propio sin dependencias.
// Fuente única: plusa.es/assets/js/plusa-footer.js. Cada app guarda una copia (funciona sin conexión y en Capacitor).
//
// <plusa-footer app="Bide+" sector="mobility" privacy="/pribatutasuna" help="/laguntza" placement="web"></plusa-footer>
//   sector     mobility (Bide+) · energy (Gasolinera+) · hospitality (Gastro+) · business (Gastro+ Business).
//              Cualquier otro valor, o ninguno, enciende el logo completo (apps que no son una de las cuatro).
//   langs      idiomas a la vez, en orden (por defecto «eu es»: bilingüe como en el diseño).
//   extra-href y extra-label  un enlace más tras Privacidad y Ayuda, tal cual lo da la app (texto ya en su idioma).
//   placement  web: solo en el navegador (al final de la página) · app: solo instalada (PWA o nativa, en «Info»).
//              Sin placement se pinta siempre.

const PIECES = {
    business: '#FFFFFF',
    energy: '#FF7A1A',
    hospitality: '#E2577C',
    mobility: '#3FB68B',
};
const PIECE_OFF = '#4A443E';

const COPY = {
    eu: { productOf: 'Plusaren produktu bat', privacy: 'Pribatutasuna', help: 'Laguntza' },
    es: { productOf: 'Un producto de', privacy: 'Privacidad', help: 'Ayuda' },
    en: { productOf: 'A product by', privacy: 'Privacy', help: 'Help' },
    fr: { productOf: 'Un produit de', privacy: 'Confidentialité', help: 'Aide' },
    pt: { productOf: 'Um produto de', privacy: 'Privacidade', help: 'Ajuda' },
    it: { productOf: 'Un prodotto di', privacy: 'Privacy', help: 'Aiuto' },
};

const INSTALLED_QUERIES = ['(display-mode: standalone)', '(display-mode: fullscreen)', '(display-mode: minimal-ui)'];

const STYLE = `
    :host { display: block; container-type: inline-size; }
    :host([hidden]) { display: none; }
    footer {
        background: #141210;
        color: #E9E4DE;
        padding: 20px 28px;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px 24px;
        font: 1rem/1.4 Inter, system-ui, -apple-system, 'Segoe UI', sans-serif;
    }
    .app { color: #FFFFFF; font-weight: 800; font-size: 1.125rem; }
    .links { font-size: 0.875rem; color: #A8A097; }
    .product { margin-left: auto; display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; }
    .brand { display: inline-flex; align-items: center; gap: 6px; color: #FFFFFF; font-weight: 800; font-size: 1.125rem; text-decoration: none; }
    a { color: #A8A097; text-decoration: none; }
    a:hover { color: #FFFFFF; text-decoration: underline; }
    a:focus-visible { color: #FFFFFF; outline: 2px solid #FF7A1A; outline-offset: 2px; }
    /* Estrecho (móvil o panel de Info): nombre, «producto de» y enlaces, uno por línea */
    @container (max-width: 600px) {
        footer { flex-direction: column; align-items: flex-start; gap: 10px; padding: 18px 18px; }
        .product { margin-left: 0; order: 1; }
        .links { order: 2; }
    }
`;

// Hoja construida una vez y compartida: no la bloquea la CSP de la página como haría un <style> en línea
let sharedSheet = null;
function applyStyle(shadow) {
    if ('adoptedStyleSheets' in shadow && typeof CSSStyleSheet === 'function' && 'replaceSync' in CSSStyleSheet.prototype) {
        if (sharedSheet === null) {
            sharedSheet = new CSSStyleSheet();
            sharedSheet.replaceSync(STYLE);
        }
        shadow.adoptedStyleSheets = [sharedSheet];
        return;
    }
    const style = document.createElement('style');
    style.textContent = STYLE;
    shadow.append(style);
}

function installedMatchers() {
    return INSTALLED_QUERIES.map((query) => window.matchMedia(query));
}

/** PWA instalada (escritorio o Android), iPhone en pantalla de inicio o app nativa de Capacitor */
function isInstalled() {
    if (installedMatchers().some((matcher) => matcher.matches)) {
        return true;
    }
    if (window.navigator.standalone === true) {
        return true;
    }
    const capacitor = window.Capacitor;
    return Boolean(capacitor && typeof capacitor.isNativePlatform === 'function' && capacitor.isNativePlatform());
}

/** Un texto en varios idiomas, cada trozo con su lang para los lectores de pantalla */
function bilingual(langs, key, separator) {
    const wrapper = document.createElement('span');
    langs.forEach((lang, index) => {
        if (index > 0) {
            wrapper.append(separator);
        }
        const part = document.createElement('span');
        part.lang = lang;
        part.textContent = COPY[lang][key];
        wrapper.append(part);
    });
    return wrapper;
}

function link(href, content) {
    const anchor = document.createElement('a');
    anchor.href = href;
    anchor.append(content);
    return anchor;
}

function markSvg(sector) {
    const lit = (piece) => {
        if (sector === piece || !Object.hasOwn(PIECES, sector)) {
            return PIECES[piece];
        }
        return PIECE_OFF;
    };
    return `<svg width="20" height="20" viewBox="0 0 512 512" aria-hidden="true"><g transform="rotate(-8 256 256)">`
        + `<rect x="204" y="46" width="104" height="148" rx="4" fill="${lit('business')}"/>`
        + `<rect x="318" y="204" width="148" height="104" rx="4" fill="${lit('energy')}"/>`
        + `<rect x="204" y="318" width="104" height="148" rx="4" fill="${lit('hospitality')}"/>`
        + `<rect x="46" y="204" width="148" height="104" rx="4" fill="${lit('mobility')}"/>`
        + `</g></svg>`;
}

class PlusaFooterElement extends HTMLElement {
    static get observedAttributes() {
        return ['app', 'sector', 'langs', 'privacy', 'help', 'href', 'placement', 'extra-href', 'extra-label'];
    }

    connectedCallback() {
        this.onDisplayChange = () => this.render();
        this.matchers = installedMatchers();
        this.matchers.forEach((matcher) => matcher.addEventListener('change', this.onDisplayChange));
        this.render();
    }

    disconnectedCallback() {
        this.matchers.forEach((matcher) => matcher.removeEventListener('change', this.onDisplayChange));
    }

    attributeChangedCallback() {
        if (this.isConnected) {
            this.render();
        }
    }

    langs() {
        const wanted = (this.getAttribute('langs') || 'eu es').split(/\s+/).filter((lang) => Object.hasOwn(COPY, lang));
        if (wanted.length === 0) {
            return ['eu', 'es'];
        }
        return wanted;
    }

    render() {
        const shadow = this.shadowRoot || this.attachShadow({ mode: 'open' });
        const placement = this.getAttribute('placement') || '';
        const installed = isInstalled();
        this.hidden = (placement === 'web' && installed) || (placement === 'app' && !installed);
        shadow.innerHTML = '';
        if (this.hidden) {
            return;
        }

        const langs = this.langs();
        applyStyle(shadow);

        const footer = document.createElement('footer');

        const appName = document.createElement('strong');
        appName.className = 'app';
        appName.textContent = this.getAttribute('app') || 'Plusa';

        const links = document.createElement('span');
        links.className = 'links';
        links.append(
            link(this.getAttribute('privacy') || '#', bilingual(langs, 'privacy', ' / ')),
            ' · ',
            link(this.getAttribute('help') || '#', bilingual(langs, 'help', ' / ')),
        );
        const extraHref = this.getAttribute('extra-href') || '';
        const extraLabel = this.getAttribute('extra-label') || '';
        if (extraHref !== '' && extraLabel !== '') {
            links.append(' · ', link(extraHref, extraLabel));
        }

        const product = document.createElement('span');
        product.className = 'product';
        const brand = document.createElement('a');
        brand.className = 'brand';
        brand.href = this.getAttribute('href') || 'https://plusa.es';
        brand.rel = 'noopener';
        brand.innerHTML = `${markSvg(this.getAttribute('sector') || '')}<span>plusa</span>`;
        product.append(bilingual(langs, 'productOf', ' · '), brand);

        footer.append(appName, links, product);
        shadow.append(footer);
    }
}

if (!customElements.get('plusa-footer')) {
    customElements.define('plusa-footer', PlusaFooterElement);
}
