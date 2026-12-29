<?php
$sPagePath = '/mapa';
$sTitleKey = 'map.seoTitle';
$sDescriptionKey = 'map.seoDescription';
$sWordmark = require __DIR__ . '/wordmark.php';
require __DIR__ . '/page-head.php';
?>
    <link rel="stylesheet" href="/lib/leaflet-1.9.4/leaflet.css">
    <link rel="stylesheet" href="/css/style-bide.css">
    <link rel="stylesheet" href="/css/style-map.css">
    <link rel="stylesheet" href="/css/style-networks.css">
    <link rel="stylesheet" href="/css/style-miamor.css">
    <script src="/js/theme.js"></script>
    <script src="/js/i18n.js"></script>
    <script src="/lib/leaflet-1.9.4/leaflet.js" defer></script>
    <script src="/js/planner-link.js" defer></script>
    <script src="/js/network-map.js" defer></script>
    <script src="/js/lang-offer.js" defer></script>
    <script src="/js/visit.js" defer></script>
</head>
<body class="page-map">
    <header class="map-top">
        <a class="map-home" href="/" data-i18n-attr="aria-label:bide.home" aria-label="Bide+, todas las apps"><?= BIDE_ICONS['back'] ?><?= $sWordmark ?></a>
        <h1 data-i18n="map.title">Mapa de la red</h1>
        <button type="button" class="map-networks-open" id="map-networks-open" aria-controls="map-networks" aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l9 5-9 5-9-5 9-5z"/><path d="M3 13l9 5 9-5"/></svg>
            <span data-i18n="map.networks">Redes</span><span class="map-networks-count" id="map-networks-count" hidden></span>
        </button>
    </header>
    <div class="map-layout">
    <div class="map-side">
    <div class="map-search-bar" id="map-search-bar">
        <div class="map-search-box">
            <svg class="map-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input id="map-search-input" class="map-search-input" type="search" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="map-search-results" placeholder="Buscar línea o parada…" data-i18n-attr="placeholder:map.search.placeholder,aria-label:map.search.placeholder" aria-label="Buscar línea o parada">
            <button id="map-search-clear" type="button" class="map-search-clear" aria-label="Limpiar búsqueda" data-i18n-attr="aria-label:map.search.clear" hidden>
                <?= BIDE_ICONS['close'] ?>
            </button>
        </div>
        <select id="map-line" hidden aria-hidden="true" tabindex="-1"></select>
        <ul id="map-search-results" class="map-search-results" role="listbox" hidden></ul>
    </div>
    <div class="map-groups" id="map-groups" role="group" data-i18n-attr="aria-label:map.filters" aria-label="Redes que se ven en el mapa"></div>
    <div class="map-networks-backdrop" id="map-networks-backdrop" hidden></div>
    <aside class="map-networks" id="map-networks" aria-labelledby="map-networks-title">
        <div class="map-networks-head">
            <h2 id="map-networks-title" data-i18n="map.networks.title">Redes en el mapa</h2>
            <button type="button" class="map-networks-close" id="map-networks-close" data-i18n-attr="aria-label:map.close" aria-label="Cerrar"><?= BIDE_ICONS['close'] ?></button>
        </div>
        <div class="map-presets" id="map-presets"></div>
        <div class="map-tabs" id="map-tabs" role="tablist"></div>
        <nav class="map-filters" id="map-filters" data-i18n-attr="aria-label:map.filters" aria-label="Redes que se ven en el mapa"></nav>
    </aside>
    </div>
    <main class="map-main">
        <div id="network-map" class="network-map" role="application" data-i18n-attr="aria-label:map.title" aria-label="Mapa de la red"></div>
        <p class="map-loading" id="map-loading" data-i18n="map.loading">Cargando líneas…</p>
        <p class="map-hint" id="map-hint" data-i18n="map.empty.hint">Elige una red arriba o busca una línea o parada.</p>
        <aside class="map-panel" id="map-panel" hidden>
            <button type="button" class="map-panel-close" id="map-panel-close" data-i18n-attr="aria-label:map.close" aria-label="Cerrar"><?= BIDE_ICONS['close'] ?></button>
            <div class="map-panel-body" id="map-panel-body"></div>
        </aside>
    </main>
    </div>
    <noscript><p class="map-noscript">Todas las líneas de Metro Bilbao, Bizkaibus, Euskotren, Renfe Cercanías, Lurraldebus y los tranvías de Bilbao y Vitoria en un mapa, con sus paradas y transbordos. Para verlo hay que activar JavaScript; las líneas de cada red también están en sus apps de <a href="/">Bide+</a>.</p></noscript>
</body>
</html>
