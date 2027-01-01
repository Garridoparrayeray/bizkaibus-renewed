<?php
use Core\Lang;

$aSite = require __DIR__ . '/../Config/site.php';
require_once __DIR__ . '/bide-components.php';
$sLang = Lang::current();
// Lo que se busca: horarios y tiempo real, los nombres de las redes y el territorio (Euskadi, Navarra, Iparralde).
$aKeywords = [
    'es' => 'horarios autobús, tiempo real, {apps}, transporte público, Euskal Herria, Euskadi, País Vasco, Navarra, Iparralde, Bilbao, Donostia, San Sebastián, Vitoria-Gasteiz, Pamplona, Bayona',
    'eu' => 'autobus ordutegiak, denbora errealean, {apps}, garraio publikoa, Euskal Herria, Euskadi, Nafarroa, Iparraldea, Bilbo, Donostia, Gasteiz, Iruñea, Baiona',
    'en' => 'bus timetables, real time, {apps}, public transport, Basque Country, Euskal Herria, Euskadi, Navarre, Bilbao, San Sebastián, Vitoria-Gasteiz, Pamplona, Bayonne, Biarritz',
    'fr' => 'horaires bus, temps réel, TER, {apps}, transports en commun, Pays basque, Euskal Herria, Iparralde, Euskadi, Navarre, Bayonne, Biarritz, Anglet, Saint-Jean-de-Luz, Hendaye, Bilbao, Saint-Sébastien, Pampelune',
];
$sTitle = Lang::t('menu.seoTitle', $sLang);
$sDescription = Lang::t('menu.seoDescription', $sLang, ['n' => count(\Core\Networks::slugs())]);
// Las redes de las palabras clave salen del registro (Networks::brandList): una red nueva entra sola.
$sKeywords = str_replace('{apps}', \Core\Networks::brandList($sLang), $aKeywords[$sLang]);
$sCanonicalEs = $aSite['url'] . '/';
$sCanonical = Lang::url($sCanonicalEs, $sLang);
$sOgImage = $aSite['url'] . '/icons-bide-rojo/og-image.png';
$sOgAlt = Lang::t('seo.imageAlt', $sLang);
$sWordmark = require __DIR__ . '/wordmark.php';

$aApps = [];
foreach (\Core\Networks::all() as $sSlug => $aNetwork) {
    $aApps[] = ['name' => \Core\Networks::text($aNetwork, 'name', $sLang), 'description' => \Core\Networks::text($aNetwork, 'switcher', $sLang), 'url' => Lang::url($aSite['url'] . '/?red=' . $sSlug, $sLang)];
}

$aItems = [];
foreach ($aApps as $i => $aApp) {
    $aItems[] = [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'item' => [
            '@type' => 'SoftwareApplication',
            'name' => $aApp['name'],
            'description' => $aApp['description'],
            'url' => $aApp['url'],
            'applicationCategory' => 'TravelApplication',
            'operatingSystem' => 'Web, Android, iOS',
            'inLanguage' => $sLang,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'EUR'],
        ] + bideSiteRefs(),
    ];
}
$aJsonLd = [
    '@context' => 'https://schema.org',
    '@graph' => array_merge(bideSiteJsonLd($sLang), [
        [
            '@type' => 'WebPage',
            'name' => $sTitle,
            'description' => $sDescription,
            'url' => $sCanonical,
            'inLanguage' => $sLang,
            'keywords' => $sKeywords,
            'spatialCoverage' => [
                ['@type' => 'Place', 'name' => 'Euskal Herria'],
                ['@type' => 'AdministrativeArea', 'name' => 'Euskadi'],
                ['@type' => 'AdministrativeArea', 'name' => 'Navarra'],
                ['@type' => 'Place', 'name' => 'Iparralde'],
            ],
        ] + bideSiteRefs(),
        [
            '@type' => 'ItemList',
            'name' => Lang::t('menu.section', $sLang),
            'itemListElement' => $aItems,
        ],
        bideFaqJsonLd($sLang),
    ]),
];
?>
<!DOCTYPE html>
<html lang="<?= $sLang ?>" data-server-lang="<?= $sLang ?>" data-splash="first" data-new-days="<?= \Core\NewBadge::days() ?>"<?= bideNoticeAttribute($aNotice) ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= htmlspecialchars($sTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($sDescription) ?>">
    <meta name="author" content="<?= htmlspecialchars($aSite['author']) ?>">
<?php if ($bMiamorDomain): ?>
    <meta name="robots" content="noindex, nofollow">
<?php else: ?>
    <meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; ?>
    <meta name="google-site-verification" content="<?= htmlspecialchars($aSite['gsc_verification']) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($sCanonical) ?>">
    <?= Lang::alternates($sCanonicalEs) ?>

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= htmlspecialchars($aSite['name']) ?>">
    <meta property="og:locale" content="<?= Lang::LOCALES[$sLang] ?>">
    <meta property="og:url" content="<?= htmlspecialchars($sCanonical) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($sTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($sDescription) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($sOgImage) ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="<?= htmlspecialchars($sOgAlt) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($sTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($sDescription) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($sOgImage) ?>">
    <meta name="twitter:image:alt" content="<?= htmlspecialchars($sOgAlt) ?>">

    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Bide+">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="manifest" href="/manifest-bide.json">
    <link rel="icon" href="/icons-bide-rojo/bide-icon.svg" type="image/svg+xml">
    <link rel="icon" href="/icons-bide-rojo/icon-192.png" sizes="192x192" type="image/png">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="apple-touch-icon" href="/icons-bide-rojo/apple-touch-icon.png">

    <link rel="preload" href="/fonts/hanken-grotesk-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/bricolage-grotesque-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/css/style-splash.css">
    <script src="/js/splash.js"></script>
    <script defer src="/js/splashes.js"></script>
    <!-- Sin defer: menu-view.js y bide-mode.js ponen en <html> las clases con las que se pinta la página. -->
    <script src="/js/menu-view.js"></script>
    <script src="/js/theme.js"></script>
    <script src="/js/bide-mode.js"></script>
    <script defer src="/js/notification-open.js"></script>
    <script defer src="/js/visit.js"></script>
    <script defer src="/js/i18n.js"></script>
    <script defer src="/js/linkify.js"></script>
    <script defer src="/js/notice.js"></script>
    <script defer src="/js/networks.js"></script>
    <link rel="stylesheet" href="/css/style-menu.css">
    <link rel="stylesheet" href="/css/style-bide.css">
    <link rel="stylesheet" href="/css/style-networks.css">
    <link rel="stylesheet" href="/css/style-miamor.css">
    <script type="application/ld+json"><?= json_encode($aJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body class="page-menu">
    <?= bideMenuSplash() ?>
    <?= bideNotice($aNotice, 'bide-notice-wide') ?>

    <main>
<?= bideRail(null) ?>

        <header>
            <div class="menu-brand">
                <h1><?= $sWordmark ?><span class="bide-visually-hidden" data-i18n="menu.heading">Bide+: horarios y tiempo real del transporte público de Euskal Herria</span></h1>
                <p data-i18n="menu.tagline">Movilidad en Euskal Herria</p>
            </div>
            <div class="header-controls">
                <button type="button" id="lang-toggle" class="lang-toggle" data-i18n="menu.lang.toggle" hidden>Euskaraz</button>
                <?= bideLangSwitch() ?>
                <div class="view-toggle bide-seg" role="group" aria-label="Forma de mostrar las apps">
                    <button type="button" data-view-btn="tiles" aria-pressed="true" data-i18n-attr="aria-label:menu.view.tiles,title:menu.view.tilesTitle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg>
                    </button>
                    <button type="button" data-view-btn="list" aria-pressed="false" data-i18n-attr="aria-label:menu.view.list,title:menu.view.listTitle">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="9" y1="7" x2="20" y2="7"/><line x1="9" y1="12" x2="20" y2="12"/><line x1="9" y1="17" x2="20" y2="17"/><circle cx="4.5" cy="7" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="17" r="1"/></svg>
                    </button>
                </div>
                <?= bideMenuButton() ?>
            </div>
        </header>
        <?= bideNotice($aNotice, 'bide-notice-narrow') ?>

<?php require __DIR__ . '/route-planner.php'; ?>

        <section id="tr" class="menu-apps" data-i18n-attr="aria-label:menu.section">
            <div class="nets-head">
                <h2 data-i18n="menu.nets.title">Tus redes</h2>
                <button type="button" id="nets-edit" class="nets-edit" aria-pressed="false" data-i18n="menu.nets.edit">Editar</button>
            </div>
            <p id="nets-hint" class="nets-hint" data-i18n="menu.nets.hint" hidden>Toca «Añadir» en las redes que uses. Con «Quitar» dejan de salir aquí arriba.</p>
            <ul class="tiles" id="tiles-fav" data-default="<?= implode(',', \Core\Networks::defaultFavorites()) ?>">
<?php foreach (\Core\Networks::all() as $sSlug => $aNetwork):
    $sName = \Core\Networks::text($aNetwork, 'name');
    $sIcon = '/' . $aNetwork['brand']['icons'] . '/icon-192.png';
    // En la esquina, su símbolo sin fondo (glyph.png), en blanco; sin él, su icono, cuyo fondo es el de la tarjeta.
    $sMark = $sIcon;
    $sMarkClass = 'mark';
    if (is_file(__DIR__ . '/../../' . $aNetwork['brand']['icons'] . '/glyph.png')) {
        $sMark = '/' . $aNetwork['brand']['icons'] . '/glyph.png';
        $sMarkClass = 'mark mark--glyph';
    }
    $sLoading = bideIconLoading(\Core\Networks::isLocal($aNetwork)); ?>
                <li>
                    <a class="tile tile--<?= $sSlug ?>" data-app="<?= $sSlug ?>" data-name="<?= htmlspecialchars($sName) ?>" href="/?red=<?= $sSlug ?>">
                        <svg class="go" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="7" y1="17" x2="17" y2="7"/><polyline points="8 7 17 7 17 16"/></svg>
                        <img class="<?= $sMarkClass ?>" src="<?= $sMark ?>" alt="<?= htmlspecialchars($sName) ?>" aria-hidden="true" loading="<?= $sLoading ?>">
                        <img class="appicon" src="<?= $sIcon ?>" alt="<?= htmlspecialchars($sName) ?>" aria-hidden="true" width="56" height="56" loading="<?= $sLoading ?>">
                        <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>
<?php if (\Core\Networks::isNew($aNetwork)): ?>
                        <span class="tile-new" data-i18n="bide.new">Nuevo</span>
<?php endif; ?>
<?php if (!empty($aNetwork['texts']['es']['tile_city'])): ?>
                        <span class="txt"><strong><span data-i18n="net.<?= $sSlug ?>.tile_title"><?= htmlspecialchars($aNetwork['texts']['es']['tile_title']) ?></span><span>+</span></strong><span class="tile-city" data-i18n="net.<?= $sSlug ?>.tile_city"><?= htmlspecialchars($aNetwork['texts']['es']['tile_city']) ?></span><span data-i18n="net.<?= $sSlug ?>.tile"><?= htmlspecialchars(\Core\Networks::text($aNetwork, 'tile')) ?></span><span class="last" data-i18n="app.last">Última que abriste</span></span>
<?php else: ?>
                        <span class="txt"><strong data-i18n="net.<?= $sSlug ?>.name"><?= htmlspecialchars($sName) ?></strong><span data-i18n="net.<?= $sSlug ?>.tile"><?= htmlspecialchars(\Core\Networks::text($aNetwork, 'tile')) ?></span><span class="last" data-i18n="app.last">Última que abriste</span></span>
<?php endif; ?>
                    </a>
                    <button type="button" class="tile-pin" data-pin="<?= $sSlug ?>" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" aria-hidden="true"><line x1="6" y1="12" x2="18" y2="12"/><line class="tile-pin-plus" x1="12" y1="6" x2="12" y2="18"/></svg><span class="tile-pin-text"></span></button>
                </li>
<?php endforeach; ?>
            </ul>
            <p id="nets-empty" class="nets-empty" data-i18n="menu.nets.empty" hidden>Aún no tienes redes. Pulsa Editar y añade las que uses.</p>
            <button type="button" id="nets-all" class="nets-all" aria-expanded="false" aria-controls="tiles-rest" hidden>
                <span><strong data-i18n="menu.nets.all">Todas las redes</strong><span id="nets-all-count"></span></span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9L12 15L18 9"/></svg>
            </button>
            <ul class="tiles" id="tiles-rest" hidden></ul>
            <ul class="tiles" id="tiles-local" hidden></ul>
<?php
// Redes locales: las comarcas activadas en Ajustes › Redes locales, una fila de fichas por comarca con el color de la
// comarca. Sin ninguna, solo el título y «Añadir». Lo enseña y lo oculta js/menu-favorites.js.
$aLocalPacks = \Core\Networks::localPacks();
if ($aLocalPacks !== []): ?>
            <section class="locals" id="locals" aria-labelledby="locals-title">
                <div class="nets-head">
                    <h2 id="locals-title"><button type="button" class="locals-toggle" id="locals-toggle" aria-expanded="true" aria-controls="locals-body"><span class="locals-toggle-txt"><span data-i18n="menu.nets.local">Redes locales</span><span class="locals-summary" id="locals-summary" hidden></span></span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9L12 15L18 9"/></svg></button></h2>
                    <button type="button" class="nets-edit" id="locals-manage" data-bide-tab="locales" data-i18n="menu.locals.manage" hidden>Gestionar</button>
                </div>
                <div id="locals-body">
                <p class="nets-hint locals-empty" id="locals-empty" data-i18n="menu.locals.empty">Activa la comarca de tu pueblo y tendrás aquí sus autobuses urbanos, también sin conexión.</p>
                <div class="locals-chips" role="group" data-i18n-attr="aria-label:menu.locals.packs" aria-label="Tus comarcas">
<?php foreach ($aLocalPacks as $sPackId => $aPack): ?>
                    <button type="button" class="locals-chip bide-pack--<?= $sPackId ?>" data-locals-chip="<?= $sPackId ?>" aria-pressed="false" data-i18n="pack.<?= $sPackId ?>.name" hidden><?= htmlspecialchars($aPack['names']['es']) ?></button>
<?php endforeach; ?>
                    <button type="button" class="locals-add" data-bide-tab="locales"><?= BIDE_ICONS['mas'] ?><span data-i18n="menu.locals.add">Añadir</span></button>
                </div>
<?php foreach ($aLocalPacks as $sPackId => $aPack): ?>
                <ul class="locals-row bide-pack--<?= $sPackId ?>" data-locals-row="<?= $sPackId ?>" hidden>
<?php foreach ($aPack['networks'] as $sSlug):
    $aNetwork = \Core\Networks::get($sSlug);
    $sName = \Core\Networks::text($aNetwork, 'name');
    $sInitial = mb_substr($sName, 0, 1); ?>
                    <li><a class="local-tile tile--<?= $sSlug ?>" href="/?red=<?= $sSlug ?>" data-app="<?= $sSlug ?>"><span class="local-tile-big" aria-hidden="true"><?= htmlspecialchars($sInitial) ?></span><img class="local-tile-mark" src="/<?= $aNetwork['brand']['icons'] ?>/icon-192.png" alt="" aria-hidden="true" width="44" height="44" loading="<?= bideIconLoading(true) ?>"><span class="local-tile-txt"><strong data-i18n="net.<?= $sSlug ?>.name"><?= htmlspecialchars($sName) ?></strong><span data-i18n="net.<?= $sSlug ?>.town"><?= htmlspecialchars(\Core\Networks::text($aNetwork, 'town')) ?></span></span></a></li>
<?php endforeach; ?>
                </ul>
<?php endforeach; ?>
                </div>
            </section>
<?php endif; ?>
            <div class="menu-links">
                <a class="menu-map-link" href="/mapa"><?= BIDE_ICONS['mapa'] ?><span><strong data-i18n="map.title">Mapa de la red</strong><span data-i18n="map.subtitle">Todas las líneas, sus paradas y transbordos</span></span><?= BIDE_ICONS['next'] ?></a>
                <a class="menu-map-link" href="/estado"><?= BIDE_ICONS['estado'] ?><span><strong data-i18n="status.title">Estado de las redes</strong><span data-i18n="status.subtitle">Qué va en directo ahora en cada red</span></span><?= BIDE_ICONS['next'] ?></a>
            </div>
            <?= bideDonateLink($aSite['donate_url'] ?? '', 'bide-button bide-donate-button menu-donate', BIDE_ICONS['cafe'] . '<span data-i18n="bide.donate.title">Apoya Bide+</span>') ?>
        </section>
        <div id="nets-toast" class="nets-toast" role="status" aria-live="polite" hidden>
            <span id="nets-toast-text"></span>
            <button type="button" id="nets-toast-undo" data-i18n="menu.nets.undo">Deshacer</button>
        </div>
        <script defer src="/js/menu-favorites.js"></script>

<?= bideViews() ?>
<?= bideMenuSheet() ?>

<?= bideInstallBanner() ?>

    </main>
    <footer class="menu-footer">
        <div class="bide-footer-brand">
            <span class="bide-wordmark">BIDE<span>+</span></span>
            <p data-i18n="menu.footer">Datos abiertos del operador de cada red (las fuentes y sus licencias, en Info). Proyecto independiente y no oficial, sin relación con los operadores ni con las administraciones que publican los datos.</p>
        </div>
        <?= bideAppsLinks() ?>
        <?= bideFooterAuthor('<button type="button" class="bide-footer-legal" data-bide-legal data-i18n="app.legalNotice">Aviso legal y privacidad</button>') ?>
    </footer>
    <?= bidePlusaFooter('web') ?>
<?= bideTabbar() ?>
<?php // Fuera de <main>: dentro se ocultaría con Ajustes, Info… abiertos (.bide-view-open). ?>
<?= bideDonateSheet() ?>
<?php require __DIR__ . '/legal.php'; ?>
    <script src="/js/menu.js" defer></script>
    <script src="/js/sw-register.js" defer></script>
    <script src="/js/lang-offer.js" defer></script>
    <script src="/js/menu-lang.js" defer></script>
    <script src="/js/api.js" defer></script>
    <script src="/js/alerts-store.js" defer></script>
    <script src="/js/bide.js" defer></script>
    <script src="/js/new-badge.js" defer></script>
    <script src="/js/offline.js" defer></script>
    <script src="/js/bide-info.js" defer></script>
    <script type="module" src="/js/settings.js"></script>
    <script type="module" src="/js/route/main.js"></script>
    <script type="module" src="/lib/plusa-footer/plusa-footer.js"></script>
</body>
</html>
