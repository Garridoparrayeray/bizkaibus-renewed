<?php
// Plantilla de las apps de cada red. Los datos de la página (título, descripción, JSON-LD) vienen de app-page.php.

use Core\Networks;

// En una parada o una línea, la pantalla de carga sale ya y se queda hasta que su tarjeta está pintada (splash.js).
$sSplashAttr = '';
if ($aContent['type'] === 'stop' || $aContent['type'] === 'line') {
    $sSplashAttr = ' data-splash="open"';
}
?>
<!DOCTYPE html>
<html lang="<?= $sLang ?>" data-server-lang="<?= $sLang ?>"<?= $sSplashAttr ?> data-titles="<?= htmlspecialchars(json_encode($aTitles, JSON_UNESCAPED_UNICODE | JSON_FORCE_OBJECT)) ?>" data-new-days="<?= \Core\NewBadge::days() ?>"<?= bideNoticeAttribute($aNotice) ?>>
<head>
    <meta charset="UTF-8">
    <base href="/">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= htmlspecialchars($aAppNames[$sNetworkSlug]) ?>">
    <title><?= htmlspecialchars($sTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($sDescription) ?>">
    <meta name="author" content="<?= htmlspecialchars($aSite['author']) ?>">
<?php if ($bMiamorDomain): ?>
    <meta name="robots" content="noindex, nofollow">
<?php elseif ($bNoIndex): ?>
    <meta name="robots" content="noindex, follow">
<?php else: ?>
    <meta name="robots" content="index, follow, max-image-preview:large">
<?php endif; ?>
    <meta name="google-site-verification" content="<?= htmlspecialchars($aSite['gsc_verification']) ?>">
    <link rel="canonical" href="<?= htmlspecialchars($sCanonical) ?>">
    <?= \Core\Lang::alternates($sCanonicalEs, $aNetwork['seo']['default_lang'] ?? 'es') ?>
    <script type="application/ld+json"><?= json_encode($aJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= htmlspecialchars($aSite['name']) ?>">
    <meta property="og:locale" content="<?= \Core\Lang::LOCALES[$sLang] ?>">
    <meta property="og:url" content="<?= htmlspecialchars($sCanonical) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($sTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($sDescription) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($sImage) ?>">
    <meta property="og:image:type" content="image/png">
    <meta property="og:image:width" content="<?= $iImageWidth ?>">
    <meta property="og:image:height" content="<?= $iImageHeight ?>">
    <meta property="og:image:alt" content="<?= htmlspecialchars($sImageAlt) ?>">
    <meta name="twitter:card" content="<?= $sTwitterCard ?>">
    <meta name="twitter:title" content="<?= htmlspecialchars($sTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($sDescription) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($sImage) ?>">
    <meta name="twitter:image:alt" content="<?= htmlspecialchars($sImageAlt) ?>">
    <link rel="icon" href="/<?= $sFaviconFolder ?>/icon-192.png">
    <link rel="apple-touch-icon" href="/<?= $sFaviconFolder ?>/apple-touch-icon.png">
    <link rel="preload" href="/fonts/hanken-grotesk-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/bricolage-grotesque-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/fonts/fonts.css">
    <link rel="stylesheet" href="/css/style-splash.css">
    <script src="/js/splash.js"></script>
    <script defer src="/js/splashes.js"></script>
    <script defer src="/js/i18n.js"></script>
    <script defer src="/js/linkify.js"></script>
    <script defer src="/js/notice.js"></script>
    <script src="/js/networks.js"></script>
    <script defer src="/js/new-badge.js"></script>
    <script defer src="/js/deferred.js"></script>
    <script src="/js/theme.js"></script>
    <!-- Sin defer: boot.js usa document.write (y necesita networks.js); bide-mode.js pone la clase que pinta. -->
    <script src="/js/boot.js"></script>
    <script src="/js/bide-mode.js"></script>
    <script defer src="/js/notification-open.js"></script>
    <script defer src="/js/visit.js"></script>
    <link rel="stylesheet" href="/css/style-bide.css">
    <link rel="stylesheet" href="/css/style-networks.css">
    <link rel="stylesheet" href="/css/style-miamor.css">
</head>
<body class="page-app">
    <?= bideAppSplash($aNetwork, $sNetworkSlug) ?>

    <?= bideNotice($aNotice, 'bide-notice-wide') ?>

    <main class="app-container">

        <div id="net-banner" class="net-banner" role="status" hidden>
            <span class="net-banner-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 2l20 20"/><path d="M8.5 16.5a5 5 0 0 1 7 0"/><path d="M5 12.9a10 10 0 0 1 5.2-2.8"/><path d="M14.4 10.2A10 10 0 0 1 19 12.9"/><path d="M2 8.8a15 15 0 0 1 4.2-2.7"/><path d="M10.7 5A15 15 0 0 1 22 8.8"/><path d="M12 20h.01"/></svg></span>
            <span data-i18n="app.offline.banner">Sin conexión con el servidor. Puede que veas datos guardados.</span>
            <button id="net-retry" type="button" data-i18n="app.retry">Reintentar</button>
        </div>


<?= bideRail($sNetworkSlug) ?>

        <header>
            <div class="home-link-wrap">
                <button id="home-link" class="home-link" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="network-switcher">
                    <span id="app-logomark" class="app-logomark" aria-hidden="true"><?= $aNetwork['brand']['logomark'] ?></span>
                    <span class="app-brand-text">
                        <span id="app-title" class="app-title"><?= htmlspecialchars($aNetwork['brand']['title'][0]) ?><span id="app-title-mark" class="app-title-mark">+</span></span>
                        <span id="app-title-city" class="app-title-city"><?= htmlspecialchars($aNetwork['brand']['title'][1]) ?></span>
<?php if ($aContent['type'] === 'network'): ?>
                        <h1 id="app-subtitle" class="app-subtitle" data-i18n="net.<?= $sNetworkSlug ?>.subtitle"><?= htmlspecialchars(Networks::text($aNetwork, 'subtitle')) ?></h1>
<?php else: ?>
                        <span id="app-subtitle" class="app-subtitle" data-i18n="net.<?= $sNetworkSlug ?>.subtitle"><?= htmlspecialchars(Networks::text($aNetwork, 'subtitle')) ?></span>
<?php endif; ?>
                    </span>
                </button>

                <nav id="network-switcher" class="network-switcher" aria-label="Cambiar red de transporte">
<?php foreach (Networks::all() as $sOtherSlug => $aOther): ?>
<?php if ($sOtherSlug !== $sNetworkSlug): ?>
                    <a class="net-card" id="net-card-<?= $sOtherSlug ?>" href="/?red=<?= $sOtherSlug ?>">
                        <span class="net-card-logomark" aria-hidden="true"><?= $aOther['brand']['card_logomark'] ?></span>
                        <span class="net-card-text">
                            <strong data-i18n="net.<?= $sOtherSlug ?>.name"><?= htmlspecialchars(Networks::text($aOther, 'name')) ?></strong>
                            <span data-i18n="net.<?= $sOtherSlug ?>.switcher"><?= htmlspecialchars(Networks::text($aOther, 'switcher')) ?></span>
                        </span>
                    </a>
<?php endif; ?>
<?php endforeach; ?>
                    <a class="net-card" id="net-card-menu" href="/">
                        <span class="net-card-logomark" aria-hidden="true">
                            <img class="is-full" src="/icons-bide-rojo/icon-192.png" alt="Bide+">
                        </span>
                        <span class="net-card-text">
                            <strong>Bide+</strong>
                            <span data-i18n="switcher.allApps">Todas las apps</span>
                        </span>
                    </a>
                </nav>

                <script defer src="/js/header-brand.js"></script>
            </div>

            <span class="header-actions">
                <?= bideLangSwitch() ?>
                <button id="lang-toggle" class="btn-icon btn-lang lang-toggle" type="button" aria-label="EU · Aldatu hizkuntza / Cambiar idioma / Change language">EU</button>
                <button id="menu-open" class="btn-icon menu-open" type="button" aria-label="Abrir menú">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
                </button>
            </span>
        </header>
        <?= bideNotice($aNotice, 'bide-notice-narrow') ?>

        <div class="layout">
            <aside class="sidebar">
            <form id="search-form" class="search-form" autocomplete="off">
                <input id="search-input" class="search-input" type="search" data-i18n-attr="aria-label:app.search.placeholder,placeholder:app.search.placeholder" aria-label="Buscar parada, línea o destino" placeholder="Buscar parada, línea o destino..." minlength="2">
                <button type="submit" aria-label="Buscar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                </button>
                <ul id="search-results" class="search-results" hidden></ul>
            </form>
            <button id="nearby-btn" class="nearby-btn" type="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="12" r="7.5"/><line x1="12" y1="1.5" x2="12" y2="4"/><line x1="12" y1="20" x2="12" y2="22.5"/><line x1="1.5" y1="12" x2="4" y2="12"/><line x1="20" y1="12" x2="22.5" y2="12"/></svg>
                <span data-i18n="app.nearby">Cerca de mí</span>
            </button>
                <p id="reduced-notice" class="timetable-note" role="status" hidden></p>
                <div id="favorites-panel" class="glass favorites-panel">
                    <header>
                        <h2 data-i18n="app.favorites.title">Tus favoritos</h2>
                        <button id="favorites-close" class="btn-icon favorites-close" type="button" aria-label="Cerrar favoritos">
                            <?= BIDE_ICONS['close'] ?>
                        </button>
                    </header>
                    <ul id="favorites-list" class="favorites-list">
                        <li id="favorites-empty" class="favorites-empty" data-i18n="app.favorites.empty">Busca una parada o línea y guárdala para verla aquí.</li>
                    </ul>
                </div>

            </aside>

<?php
// En una parada, su tarjeta (o el panel de andenes, más alto) va a salir arriba: se le guarda el sitio para que no
// salte lo de debajo (CLS). Si no llega (sin conexión o sin /api/), js/app/stop.js lo suelta.
$sMainClass = 'main';
if ($aContent['type'] === 'stop') {
    $sMainClass .= ' is-stop-page';
    if (Networks::feature($aNetwork, 'platforms')) {
        $sMainClass .= ' is-tall';
    }
}
?>
            <div id="app-main" class="<?= $sMainClass ?>">
<?php if ($aContent['type'] === 'stop'): ?>
<?php require __DIR__ . '/page-content.php'; ?>
<?php endif; ?>
                <article id="live-card" class="live-card glass" hidden>
                    <header>
                        <span id="live-badge" class="badge">Horario oficial</span>
                        <span class="header-actions">
                            <a id="live-screen" class="btn-icon" href="/" target="_blank" rel="noopener" aria-label="Abrir la pantalla de la parada" data-i18n-attr="aria-label:app.screen.open,title:app.screen.open"><?= BIDE_ICONS['screen'] ?></a>
                            <button id="live-share" class="btn-icon" type="button" aria-label="Compartir la parada" title="Compartir la parada" data-i18n-attr="aria-label:app.share.stopButton,title:app.share.stopButton"><?= BIDE_ICONS['share'] ?></button>
                            <button id="live-favorite" class="btn-icon" type="button" aria-pressed="false" aria-label="Guardar parada en favoritos" data-i18n-attr="aria-label:app.favorite.stop"></button>
                            <button id="live-close" class="btn-icon" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">
                                <?= BIDE_ICONS['close'] ?>
                            </button>
                        </span>
                    </header>
                    <button id="live-alerts" class="stop-alerts" type="button" hidden></button>
                    <h3 id="live-line" class="live-line"></h3>
                    <p id="live-headsign" class="live-headsign"></p>
                    <a id="live-departure-stop" class="live-departure-stop" href="/" hidden><span></span><?= BIDE_ICONS['next'] ?></a>
                    <button id="live-open-detail" class="time-display" type="button" aria-label="Ver detalle del trayecto" data-i18n-attr="aria-label:app.openDetail">
                        <strong id="live-minutes">–</strong><span>min</span> <sub id="live-delay" class="delay-sub" hidden></sub>
                    </button>
                    <p id="live-on-demand" class="on-demand" hidden></p>
                    <button id="live-timetable-link" type="button" class="platform-timetable-link live-timetable-link" data-i18n="app.fullSchedule">Ver horario completo</button>
                    <div id="live-timetable-lines" class="platform-timetable-lines live-timetable-lines" hidden></div>
                    <p class="stop-plan">
                        <a id="live-plan-to" class="stop-plan-link" href="/"><?= BIDE_ICONS['next'] ?><span data-i18n="plan.howTo">Cómo llegar aquí</span></a>
                        <a id="live-plan-from" class="stop-plan-link" href="/"><?= BIDE_ICONS['next'] ?><span data-i18n="plan.leaveFrom">Salir desde aquí</span></a>
                    </p>
                    <footer>
                        <p>
                            <span id="live-status-dot" class="status-dot"></span><span id="live-status-text"></span>
                            <button id="live-incidents-link" class="live-incidents-link" type="button" hidden data-i18n="app.incidents">Incidencias</button>
                        </p>
                    </footer>
                    <p id="live-offline-marks" class="offline-marks" hidden>
                        <button id="live-mark" class="offline-mark" type="button"></button>
                        <button id="live-marks-undo" class="offline-marks-undo" type="button" hidden></button>
                    </p>
                    <ul id="live-more-list" class="live-more-list"></ul>
                </article>

                <div id="platform-panel" class="platform-panel" hidden>
                    <header>
                        <h3 id="platform-panel-stop" class="platform-panel-stop"></h3>
                        <span class="header-actions">
                            <a id="platform-screen" class="btn-icon" href="/" target="_blank" rel="noopener" aria-label="Abrir la pantalla de la estación" data-i18n-attr="aria-label:app.screen.open,title:app.screen.open"><?= BIDE_ICONS['screen'] ?></a>
                            <button id="platform-share" class="btn-icon" type="button" aria-label="Compartir la parada" title="Compartir la parada" data-i18n-attr="aria-label:app.share.stopButton,title:app.share.stopButton"><?= BIDE_ICONS['share'] ?></button>
                            <button id="platform-favorite" class="btn-icon" type="button" aria-pressed="false" aria-label="Guardar estación en favoritos" data-i18n-attr="aria-label:app.favorite.station"></button>
                            <button id="platform-close" class="btn-icon" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">
                                <?= BIDE_ICONS['close'] ?>
                            </button>
                        </span>
                    </header>
                    <button id="platform-timetable-link" type="button" class="platform-timetable-link" data-i18n="app.fullSchedule">Ver horario completo</button>
                    <div id="platform-timetable-lines" class="platform-timetable-lines" hidden></div>
                    <p class="stop-plan">
                        <a id="platform-plan-to" class="stop-plan-link" href="/"><?= BIDE_ICONS['next'] ?><span data-i18n="plan.howTo">Cómo llegar aquí</span></a>
                        <a id="platform-plan-from" class="stop-plan-link" href="/"><?= BIDE_ICONS['next'] ?><span data-i18n="plan.leaveFrom">Salir desde aquí</span></a>
                    </p>
                    <button id="platform-alerts" class="stop-alerts" type="button" hidden></button>
                    <p id="platform-notice" class="platform-notice" role="status" hidden></p>
                    <div id="platform-columns" class="platform-columns" aria-live="polite"></div>
                    <p class="offline-marks"><button id="platform-marks-undo" class="offline-marks-undo" type="button" hidden></button></p>
                </div>
                <p id="live-empty" class="live-empty" role="status"<?php if ($aContent['type'] === 'stop'): ?> hidden<?php endif; ?> data-i18n="net.<?= $sNetworkSlug ?>.liveEmpty"><?= htmlspecialchars(Networks::text($aNetwork, 'liveEmpty')) ?></p>

<?php if ($aContent['type'] !== 'stop'): ?>
<?php require __DIR__ . '/page-content.php'; ?>
<?php endif; ?>

            </div>

            <div class="detail">
<?php
// En una página de línea, su tarjeta sale ya con el sitio guardado (is-loading, timetable.js la rellena): si saliera al
// llegar el JS, empujaría hacia abajo lo que ya se ve (CLS).
$sTimetableAttrs = ' hidden';
$sRangeAttrs = ' hidden';
$sTimetableClass = 'timetable glass timetable-section';
if ($aContent['type'] === 'line') {
    $sTimetableAttrs = '';
    $sRangeAttrs = '';
    $sTimetableClass .= ' is-loading';
}
?>
        <section id="timetable-section" class="<?= $sTimetableClass ?>"<?= $sTimetableAttrs ?>>
            <header>
                <h2 data-i18n="app.checkSchedules">Consultar Horarios</h2>
                <span class="header-actions">
                    <button id="timetable-favorite" class="btn-icon" type="button" aria-pressed="false" aria-label="Guardar línea en favoritos" data-i18n-attr="aria-label:app.favorite.line"></button>
                    <button id="timetable-close" class="btn-icon" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">
                        <?= BIDE_ICONS['close'] ?>
                    </button>
                </span>
            </header>
            <p id="timetable-line" class="timetable-line"></p>

            <div id="line-map" class="line-map"></div>

            <div class="filters">
                <input id="filter-date" class="filter-date" type="date" aria-label="Fecha" data-i18n-attr="aria-label:app.filter.date">
                <input id="filter-hour-from" type="time" aria-label="Hora desde" data-i18n-attr="aria-label:app.filter.from">
                <input id="filter-hour-to" type="time" aria-label="Hora hasta" data-i18n-attr="aria-label:app.filter.to">
            </div>

            <p id="timetable-note" class="timetable-note" role="status" hidden></p>
            <p id="timetable-range" class="timetable-range"<?= $sRangeAttrs ?>></p>

            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th scope="col" data-i18n="app.departure">Salida</th>
                            <th scope="col" data-i18n="app.destination">Destino</th>
                            <th scope="col" data-i18n="app.state">Estado</th>
                        </tr>
                    </thead>
                    <tbody id="timetable-body"></tbody>
                </table>
            </div>
            <p id="timetable-empty" class="timetable-empty" hidden data-i18n="app.noDepartures">No hay salidas programadas en ese rango.</p>

            <button id="schedule-text-toggle" class="schedule-text-toggle" type="button" data-new-since="2026-11-03" data-i18n="app.officialSchedule">Ver horario oficial</button>
        </section>
                <p id="detail-empty" class="detail-empty" data-i18n="detail.empty">Elige una línea para ver aquí su mapa y su horario.</p>
            </div>
        </div>

<?= bideWithoutTexts(bideViews(false)) ?>

        <p class="attribution"><span data-i18n="net.<?= $sNetworkSlug ?>.attribution"><?= htmlspecialchars($aNetwork['attribution']) ?></span><span id="schedule-published"></span></p>
        <p id="disclaimer" class="disclaimer" data-i18n="net.<?= htmlspecialchars($sNetworkSlug) ?>.disclaimer"><?= htmlspecialchars(Networks::text($aNetwork, 'disclaimer')) ?></p>
    </main>

<?= bideInstallBanner() ?>

    <footer id="app-footer" class="app-footer">
        <div class="bide-footer-brand">
            <span class="bide-wordmark">BIDE<span>+</span></span>
            <p data-i18n="bide.footer.text">Horarios y tiempo real del transporte público de Euskal Herria. Proyecto independiente y no oficial, sin relación con los operadores ni con las administraciones que publican los datos.</p>
        </div>
        <?= bideAppsLinks() ?>
        <?= bideFooterAuthor('<button id="legal-open" class="legal-open" type="button" data-bide-legal data-i18n="app.legalNotice">Aviso legal y privacidad</button>') ?>
    </footer>
    <?= bidePlusaFooter('web') ?>

<?= bideTabbar() ?>
<?= bideWithoutTexts(bideDonateSheet()) ?>

<?= bideWithoutTexts(bideLegalPending()) ?>

    <dialog id="schedule-modal" class="schedule-modal">
        <button id="schedule-modal-close" class="btn-icon schedule-modal-close" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">
            <?= BIDE_ICONS['close'] ?>
        </button>
        <h3 id="schedule-modal-line" class="schedule-modal-line"></h3>
        <div id="schedule-modal-content"></div>
    </dialog>

    <dialog id="vehicle-modal" class="vehicle-modal">
        <button id="modal-close" class="btn-icon modal-close" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">
            <?= BIDE_ICONS['close'] ?>
        </button>
        <span id="modal-badge" class="badge"></span>
        <h3 id="modal-line" class="modal-line"></h3>
        <p id="modal-headsign" class="modal-headsign"></p>
        <p id="modal-vehicle" class="modal-vehicle"></p>
        <div class="modal-share-row">
            <button id="modal-share-stop" class="modal-share" type="button" data-new-since="2026-11-03" data-i18n="app.share.stopButton">Compartir la parada</button>
            <button id="modal-share" class="modal-share" type="button" data-i18n="app.share.button">Compartir este viaje</button>
        </div>
        <section id="modal-notify" class="modal-notify" hidden>
            <p class="modal-notify-title" data-i18n="app.notify.title">Avísame cuando llegue</p>
            <label id="modal-notify-repeat" class="modal-notify-repeat"><input id="modal-notify-repeat-input" type="checkbox"><span data-i18n="app.notify.repeat">Avisarme todos los días</span></label>
            <div id="modal-notify-options" class="modal-notify-options" role="group" aria-label="Avísame cuando llegue" data-i18n-attr="aria-label:app.notify.title">
                <button type="button" data-notify-minutes="2">2 min</button>
                <button type="button" data-notify-minutes="5">5 min</button>
                <button type="button" data-notify-minutes="10">10 min</button>
            </div>
            <button id="modal-notify-cancel" class="modal-notify-cancel" type="button" data-i18n="app.notify.cancel" hidden>Cancelar el aviso</button>
            <p id="modal-notify-status" class="modal-notify-status" role="status"></p>
        </section>
        <button id="modal-alerts-toggle" class="modal-alerts-toggle" type="button">Ver incidencias</button>
        <ul id="modal-alerts" class="modal-alerts" hidden></ul>
        <ol id="modal-stops" class="modal-stops"></ol>
    </dialog>

    <dialog id="side-menu" class="side-menu">
        <button id="menu-close" class="btn-icon menu-close" type="button" aria-label="Cerrar menú">
            <?= BIDE_ICONS['close'] ?>
        </button>
        <a class="pill bide-menu-apps" href="/"><?= BIDE_ICONS['apps'] ?><span data-i18n="bide.allApps">Todas las apps</span></a>
        <button id="menu-favorites-open" class="pill menu-favorites-open" type="button">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7.5-4.6-10-9.3C.6 8.1 2.3 5 5.6 5 8 5 10 6.6 12 9c2-2.4 4-4 6.4-4 3.3 0 5 3.1 3.6 6.7C19.5 16.4 12 21 12 21z"/></svg>
            <span data-i18n="app.favorites.title">Tus favoritos</span>
        </button>
        <button class="pill" type="button" data-bide-tab="ajustes"><?= BIDE_ICONS['ajustes'] ?><span data-i18n="bide.tab.settings">Ajustes</span></button>
        <button class="pill" type="button" data-bide-tab="info"><?= BIDE_ICONS['info'] ?><span data-i18n="bide.tab.info">Info</span></button>
        <?= bideDonateLink(bideSite()['donate_url'] ?? '', 'pill bide-menu-donate', BIDE_ICONS['cafe'] . '<span data-i18n="bide.donate.title">Apoya Bide+</span>') ?>
        <h3 data-i18n="app.myLinesIncidents">Incidencias de mis líneas</h3>
        <p id="menu-alerts-empty" class="menu-alerts-empty" data-i18n="app.noFavoriteIncidents">Guarda alguna línea en favoritos para ver aquí sus incidencias activas.</p>
        <ul id="menu-alerts-list" class="menu-alerts-list"></ul>
    </dialog>

    <script defer src="/js/api.js"></script>
    <script defer src="/js/alerts-store.js"></script>
    <script defer src="/js/offline.js"></script>
    <script defer src="/js/planner-link.js"></script>
    <script type="module" src="/js/app/main.js"></script>
    <script type="module" src="/js/settings.js"></script>
    <script type="module" src="/lib/plusa-footer/plusa-footer.js"></script>
    <script defer src="/js/bide.js"></script>
    <script defer src="/js/bide-info.js"></script>
    <script defer src="/js/sw-register.js"></script>
    <script defer src="/js/lang-offer.js"></script>
    <script defer src="/_vercel/insights/script.js"></script>
</body>
</html>
