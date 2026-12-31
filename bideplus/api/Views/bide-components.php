<?php

require_once __DIR__ . '/../Core/Networks.php';

// [red, nombre, carpeta de iconos, si es local] de cada red, en el orden del registro.
function bideApps(): array
{
    $aApps = [];
    foreach (\Core\Networks::all() as $sSlug => $aNetwork) {
        $aApps[] = [$sSlug, \Core\Networks::text($aNetwork, 'name'), $aNetwork['brand']['icons'], \Core\Networks::isLocal($aNetwork)];
    }
    return $aApps;
}

const BIDE_ICONS = [
    'apps' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/></svg>',
    'favoritos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7.5-4.6-10-9.3C.6 8.1 2.3 5 5.6 5 8 5 10 6.6 12 9c2-2.4 4-4 6.4-4 3.3 0 5 3.1 3.6 6.7C19.5 16.4 12 21 12 21z"/></svg>',
    'avisos' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    'mapa' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="3 6 9 3 15 6 21 3 21 18 15 21 9 18 3 21 3 6"/><line x1="9" y1="3" x2="9" y2="18"/><line x1="15" y1="6" x2="15" y2="21"/></svg>',
    'estado' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 12 7 12 10 5 14 19 17 12 21 12"/></svg>',
    'ajustes' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    'cafe' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9z"/><path d="M17 11h1.5a2.5 2.5 0 0 1 0 5H17"/><line x1="8" y1="3.5" x2="8" y2="6"/><line x1="12" y1="3.5" x2="12" y2="6"/></svg>',
    'info' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><line x1="12" y1="11" x2="12" y2="16.5"/><line x1="12" y1="7.5" x2="12.01" y2="7.5"/></svg>',
    'back' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.25" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 6 9 12 15 18"/></svg>',
    'lang' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.6 2.5 3.9 5.5 3.9 9s-1.3 6.5-3.9 9c-2.6-2.5-3.9-5.5-3.9-9s1.3-6.5 3.9-9Z"/></svg>',
    'next' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 6 15 12 9 18"/></svg>',
    'down' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>',
    'share' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.6" y1="13.5" x2="15.4" y2="17.5"/><line x1="15.4" y1="6.5" x2="8.6" y2="10.5"/></svg>',
    'screen' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>',
    'mas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>',
    'buscar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4 4"/></svg>',
    'close' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/></svg>',
    // Las flechas de origen y destino de «¿A dónde vas?» (route-planner.php), también el icono de su atajo en Plusa.
    'intercambiar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4V20M12 8L8 4L4 8M16 20V4M20 16L16 20L12 16"/></svg>',
];

// Preguntas frecuentes de Info: [pregunta, respuesta] en castellano; el euskera está en i18n.js (bide.faq.N).
// Las respuestas de BIDE_FAQ_LISTS acaban con una lista de apps, que sale del registro (Networks::appList).
const BIDE_FAQ_LISTS = [1 => 'net.apps.live', 10 => 'net.apps', 13 => 'net.apps.reduced'];
const BIDE_FAQ = [
    ['¿Las llegadas son en tiempo real?', 'Depende de la red. Unas publican la hora prevista de cada vehículo y Bide+ la enseña tal cual; de otras solo se sabe dónde va cada vehículo, y Bide+ calcula su llegada con su posición GPS y su horario. Las que no tienen directo muestran el horario oficial, con la etiqueta «Horario oficial», porque su operador todavía no lo publica; en cuanto lo haga, Bide+ lo usará solo. Tienen directo:'],
    ['¿Qué significa «Estimado»?', 'Que el autobús va en servicio pero no envía su posición. La llegada se calcula con el algoritmo de Bide+, a partir de lo que tardan de verdad los autobuses en ese tramo. Si debajo pone «Sale tarde: el bus viene de otro viaje con retraso», el autobús aún no ha empezado el viaje: es el mismo que está acabando el anterior, y viene tarde.'],
    ['¿Funciona sin conexión?', 'Sí. Con la app instalada, Bide+ guarda en el móvil el horario de todas las redes (las locales, las de las comarcas que actives en «Redes locales») y lo actualiza solo cada día; puedes quitar las que no uses en «Horarios sin conexión», en Ajustes. Desde el navegador, guarda allí las que quieras. Sin cobertura puedes buscar paradas y líneas, ver las próximas salidas de cada parada según el horario oficial (en Bizkaibus, también la hora estimada con lo que tardan de verdad los autobuses), el horario completo de cada línea y las paradas de cada viaje. El directo vuelve en cuanto hay conexión.'],
    ['¿Cómo instalo Bide+ en el móvil?', 'Instálala desde Chrome o Firefox en Android, o desde Safari en iPhone. En Android, abre Bide+ en Chrome y pulsa «Instalar» en el aviso de abajo o en el menú ⋮ del navegador; en Firefox, menú ⋮ → «Instalar». En iPhone, ábrela en Safari, toca Compartir y elige «Añadir a pantalla de inicio». Otros navegadores, como DuckDuckGo, solo crean un acceso directo a la web: se abre dentro del navegador y sin avisos con la app cerrada.'],
    ['¿Qué cambia si instalo Bide+?', 'Casi todo funciona sin instalarla: horarios, tiempo real, mapa de la red, buscador, «Cerca de mí», favoritos, avisos y horarios sin conexión. Instalada se abre a pantalla completa, con la barra de abajo y su propio icono. En Android y en el ordenador, las notificaciones también funcionan sin instalarla, desde Chrome o Firefox. En iPhone y iPad solo llegan con Bide+ instalada, y si no la instalas y pasas 7 días sin abrirla, Safari puede borrar tus favoritos y los horarios guardados. Desde el navegador de Instagram o de otras apps no funcionan ni las notificaciones ni la instalación: ábrela en Chrome o en Safari. Para instalarla, mira «¿Cómo instalo Bide+ en el móvil?».'],
    ['¿Cómo guardo una parada o una línea?', 'Toca el corazón en la parada, la estación o la línea. Tus favoritos salen en la pestaña Favoritos y en todas las apps.'],
    ['¿Cómo me entero de las incidencias?', 'En Avisos ves las incidencias de tus favoritos, y en Ajustes puedes activar que el móvil te avise de cada una nueva, aunque tengas la app cerrada.'],
    ['¿Cada cuánto se actualizan los horarios?', 'Cada día, solos, con los datos oficiales que publican los operadores. En cada línea, «Ver horario oficial» enseña su horario por periodos (de lunes a viernes, sábados, domingos y festivos…) con el de hoy marcado, y el horario de cada línea dice desde y hasta cuándo es válido.'],
    ['¿Es una app oficial?', 'No. Bide+ es un proyecto independiente que usa los datos abiertos de los operadores. Si hay dudas, vale lo que diga cada operador.'],
    ['¿Qué apps hay en Bide+?', 'Una por cada red de transporte, todas con su ficha en la portada:'],
    ['¿Cómo quito los permisos de notificaciones o de ubicación?', 'En Ajustes: «Desactivar las notificaciones» cancela todos tus avisos, y «No usar mi ubicación» hace que «Cerca de mí» no la pida. Una web no puede quitarse el permiso a sí misma: para quitarlo del todo, cámbialo en los ajustes del navegador (en Chrome, el icono junto a la dirección; en iPhone, Ajustes › Notificaciones o Privacidad › Localización).'],
    ['¿Por qué en iPhone me pide la ubicación cada vez?', 'Porque iOS no guarda el permiso de ubicación de las webs ni de las apps añadidas a la pantalla de inicio, como Bide+. Cada vez que usas «Cerca de mí», el iPhone te lo vuelve a pedir: dale a «Permitir». No es un fallo de Bide+ y no se puede cambiar desde la app. Si no quieres que te lo pida, busca la parada por su nombre o activa «No usar mi ubicación» en Ajustes.'],
    ['¿Qué pasa los días de huelga o festivos?', 'Si el operador avisa de una huelga, de servicios mínimos o de un servicio reducido, la red lo dice debajo del buscador, también unos días antes y con las líneas afectadas si no es toda la red. Ese día, las salidas que solo van con su horario llevan «puede no pasar». Los festivos entre semana van con el horario de domingo cuando el operador no dice nada de ellos, según el calendario laboral oficial de Euskadi, de cada territorio y de cada municipio. Además, estas apps lo notan solas cuando faltan muchos de los trenes o autobuses del horario:'],
];

function bideTabbar(): string
{
    $aTabs = [
        ['apps', 'bide.tab.apps', 'Apps'],
        ['favoritos', 'bide.tab.favorites', 'Favoritos'],
        ['avisos', 'bide.tab.alerts', 'Avisos'],
        ['ajustes', 'bide.tab.settings', 'Ajustes'],
        ['info', 'bide.tab.info', 'Info'],
    ];
    $sHtml = '<nav class="bide-tabbar" data-i18n-attr="aria-label:bide.nav" aria-label="Navegación de Bide+">';
    foreach ($aTabs as [$sTab, $sKey, $sLabel]) {
        $sHtml .= '<button type="button" class="bide-tab" data-bide-tab="' . $sTab . '">' . BIDE_ICONS[$sTab] . '<span data-i18n="' . $sKey . '">' . $sLabel . '</span></button>';
    }
    return $sHtml . '</nav>';
}

// Cada idioma, con su propio nombre: quien no entiende el idioma de la página encuentra igual el suyo.
const BIDE_LANG_NAMES = ['es' => 'Castellano', 'eu' => 'Euskara', 'en' => 'English', 'fr' => 'Français'];

function bideLangSwitch(): string
{
    $sHtml = '<label class="bide-lang">' . BIDE_ICONS['lang'] . '<select data-bide-lang-select data-i18n-attr="aria-label:bide.lang" aria-label="Idioma">';
    foreach (BIDE_LANG_NAMES as $sLang => $sName) {
        $sHtml .= '<option value="' . $sLang . '">' . $sName . '</option>';
    }
    return $sHtml . '</select>' . BIDE_ICONS['down'] . '</label>';
}

// Los iconos de las redes locales, cuando se ven: sin su comarca activada están ocultas.
function bideIconLoading(bool $bLocal): string
{
    if ($bLocal) {
        return 'lazy';
    }
    return 'eager';
}

// El aviso general (Services\Notice) en <html>, donde lo leen js/bide-mode.js y js/notice.js.
function bideNoticeAttribute(array|null $aNotice): string
{
    if ($aNotice === null) {
        return '';
    }
    return ' data-notice="' . htmlspecialchars(json_encode($aNotice, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . '"';
}

// El cartel del aviso general ya puesto en la página, con las mismas piezas que js/notice.js, que se queda con él al
// cargar. Va dos veces y el CSS enseña una: bide-notice-wide, encima de toda la página en ordenador;
// bide-notice-narrow, debajo de la cabecera en el móvil. Google no lo usa como resumen de la página (data-nosnippet).
function bideNotice(array|null $aNotice, string $sPlaceClass): string
{
    if ($aNotice === null) {
        return '';
    }
    $sText = $aNotice['text'][\Core\Lang::current()] ?? $aNotice['text']['es'];
    $sHtml = '<div class="bide-notice ' . $sPlaceClass . '" role="status" data-nosnippet>';
    $sHtml .= '<span class="bide-notice-badge" aria-hidden="true">!</span>';
    $sHtml .= '<div class="bide-notice-body"><strong class="bide-notice-title" data-i18n="bide.notice.title">Aviso</strong>';
    $sHtml .= '<p class="bide-notice-text">' . htmlspecialchars($sText) . '</p>';
    if ($aNotice['url'] !== null) {
        $sHtml .= '<a class="bide-notice-link" href="' . htmlspecialchars($aNotice['url']) . '" target="_blank" rel="noopener noreferrer" data-i18n="bide.notice.more">Más información</a>';
    }
    $sHtml .= '</div><button type="button" class="bide-notice-close" data-i18n-attr="aria-label:bide.notice.close" aria-label="Cerrar aviso">×</button></div>';
    return $sHtml;
}

function bideRail(string|null $sCurrentApp): string
{
    $sHtml = '<aside class="bide-rail">';
    $sHtml .= '<a class="bide-rail-brand" href="/" data-i18n-attr="aria-label:bide.home" aria-label="Bide+, todas las apps"><span class="bide-wordmark">BIDE<span>+</span></span><span data-i18n="menu.tagline">Movilidad en Euskal Herria</span></a>';
    $sHtml .= '<nav class="bide-rail-nav" data-i18n-attr="aria-label:bide.nav" aria-label="Navegación de Bide+">';
    $sHtml .= '<button type="button" class="bide-rail-item bide-rail-apps" aria-expanded="false">' . BIDE_ICONS['apps'] . '<span data-i18n="bide.allApps">Todas las apps</span><span class="bide-rail-chevron">' . BIDE_ICONS['down'] . '</span></button>';
    $sHtml .= '<div class="bide-rail-applist" hidden>';
    foreach (bideApps() as [$sApp, $sName, $sIcons, $bLocal]) {
        $sAttrs = '';
        if ($sApp === $sCurrentApp) {
            $sAttrs = ' aria-current="page"';
        }
        // Las locales, solo con su comarca activada (las enseña js/bide.js), salvo la de esta página.
        if ($bLocal && $sApp !== $sCurrentApp) {
            $sAttrs .= ' data-local-app="' . $sApp . '" hidden';
        }
        $sHtml .= '<a class="bide-rail-item" href="/?red=' . $sApp . '"' . $sAttrs . '><img class="bide-app-logo" src="/' . $sIcons . '/icon-192.png" alt="' . htmlspecialchars($sName) . '" aria-hidden="true" width="22" height="22" loading="' . bideIconLoading($bLocal) . '">' . $sName . '</a>';
    }
    $sHtml .= '</div>';
    $sHtml .= '<div class="bide-rail-sep"></div>';
    $sHtml .= '<a class="bide-rail-item" href="/mapa">' . BIDE_ICONS['mapa'] . '<span data-i18n="map.title">Mapa de la red</span></a>';
    $sHtml .= '<a class="bide-rail-item" href="/estado">' . BIDE_ICONS['estado'] . '<span data-i18n="status.title">Estado de las redes</span></a>';
    $sHtml .= '<button type="button" class="bide-rail-item" data-bide-tab="avisos">' . BIDE_ICONS['avisos'] . '<span data-i18n="bide.tab.alerts">Avisos</span></button>';
    $sHtml .= '<button type="button" class="bide-rail-item" data-bide-tab="ajustes">' . BIDE_ICONS['ajustes'] . '<span data-i18n="bide.tab.settings">Ajustes</span></button>';
    $sHtml .= '<button type="button" class="bide-rail-item" data-bide-tab="info">' . BIDE_ICONS['info'] . '<span data-i18n="bide.tab.info">Info</span></button>';
    $sHtml .= bideDonateLink(bideSite()['donate_url'] ?? '', 'bide-rail-item', BIDE_ICONS['cafe'] . '<span data-i18n="bide.donate.title">Apoya Bide+</span>');
    $sHtml .= '</nav>';
    $sHtml .= '<section class="bide-rail-favorites"><h2 data-i18n="app.favorites.title">Tus favoritos</h2><ul class="bide-fav-list" data-bide-favorites="compact"></ul></section>';
    return $sHtml . '</aside>';
}

// El botón ☰ y su menú: en el móvil y la tablet desde el navegador, donde no está la columna del ordenador ni la barra
// de la app instalada.
function bideMenuButton(): string
{
    return '<button type="button" class="bide-menu-button" data-bide-menu-open data-i18n-attr="aria-label:bide.menu.open" aria-label="Abrir menú">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg></button>';
}

function bideMenuSheet(): string
{
    // Como el ☰ de dentro de cada app: un panel a la derecha con los botones uno debajo de otro.
    $aItems = [
        ['favoritos', 'favoritos', 'app.favorites.title', 'Tus favoritos'],
        ['avisos', 'avisos', 'bide.alerts.title', 'Avisos de tus favoritos'],
        ['ajustes', 'ajustes', 'bide.tab.settings', 'Ajustes'],
        ['info', 'info', 'bide.tab.info', 'Info'],
    ];
    $sHtml = '<dialog id="bide-menu-sheet" class="bide-menu-sheet" data-i18n-attr="aria-label:bide.nav" aria-label="Navegación de Bide+">';
    $sHtml .= '<button type="button" class="bide-menu-sheet-close" data-bide-menu-close data-i18n-attr="aria-label:bide.menu.close" aria-label="Cerrar menú">' . BIDE_ICONS['close'] . '</button>';
    foreach ($aItems as [$sTab, $sIcon, $sKey, $sLabel]) {
        $sHtml .= '<button type="button" class="bide-menu-pill" data-bide-tab="' . $sTab . '">' . BIDE_ICONS[$sIcon] . '<span data-i18n="' . $sKey . '">' . $sLabel . '</span></button>';
    }
    return $sHtml . '</dialog>';
}

function bideChangelogEntry(array $aEntry): string
{
    [$sIsoDate, $sDate, $iNumber, $sTitle, $sText] = $aEntry;
    return '<article class="bide-changelog-entry"><p class="bide-changelog-head"><time datetime="' . $sIsoDate . '">' . $sDate . '</time><strong data-i18n="bide.changelog.' . $iNumber . '.title">' . $sTitle . '</strong></p>'
        . '<p data-i18n="bide.changelog.' . $iNumber . '.text">' . $sText . '</p></article>';
}

// Investigación: los trabajos de Zenodo (título original, DOI y resumen en el idioma de la app) y el portfolio.
function bideResearch(): string
{
    $aWorks = [
        ['id' => '24286302', 'title' => 'Predicting bus arrivals when the feed reports positions but not delays: a reproducible three-layer method with an open reference implementation', 'kind' => 'preprint', 'version' => ' v1.1', 'date' => '16/11/2026', 'lang' => 'en', 'text' => 'El método de Bizkaibus+: horarios corregidos, tiempo real por tramo y tres capas. En 9,1 millones de predicciones de 23 días, la llegada cae dentro de ±2 min en el 92–96 % cuando el autobús está a menos de 3 min, y en el 67 % a 10–20 min, frente al 23–25 % del horario publicado.', 'limit' => 'Incluye implementación de referencia y datos.'],
        ['id' => '24286027', 'title' => 'Accuracy of open-data versus operator real-time bus arrival predictions: a paired evaluation of the Bide+ method in Biscay, Spain', 'kind' => 'preprint', 'version' => '', 'date' => '16/11/2026', 'lang' => 'en', 'text' => 'Una semana de noviembre de 2026, 60 paradas de Bizkaibus y 555.744 predicciones emparejadas: dentro de ±2 min, el horario acierta el 16 %, el tiempo real oficial el 39 % y Bide+ el 64 %.', 'limit' => 'Vale para los avisos cuyo autobús se pudo seguir y confirmar, y para esa semana.'],
        ['id' => '24442212', 'title' => 'Multi-criteria journey planning on the passenger’s device: design and validation for fifteen merged regional transit networks', 'kind' => 'preprint', 'version' => '', 'date' => '22/11/2026', 'lang' => 'en', 'text' => 'El planificador de rutas, que calcula en el propio móvil, en el navegador, sobre 15 redes unidas de Euskal Herria y alrededores. Lo compara con Connection Scan y con OpenTripPlanner. Una consulta tarda de mediana 16 ms en un iPhone reciente y 65 ms en un Android de gama media de 2021.', 'limit' => 'Son las 15 redes de cuando se escribió; hoy hay más.'],
        ['id' => '24041572', 'title' => 'Predicción de llegadas de autobuses con posiciones en tiempo real y horarios interpolados', 'kind' => 'report', 'version' => ' v2.1', 'date' => '07/11/2026', 'lang' => 'es', 'text' => 'La versión larga en castellano del método de Bizkaibus+. En 2,21 millones de predicciones a menos de 20 min, de 17 días, la llegada mostrada cae dentro de ±2 min en el 96 % a menos de 3 min y en el 67 % entre 10 y 20 min, frente al 24 % y el 25 % del horario.', 'limit' => ''],
    ];
    $aKinds = ['preprint' => 'Preprint', 'report' => 'Informe técnico'];
    $aLangs = ['en' => 'Inglés', 'es' => 'Castellano'];
    $sPapers = 'https://yeraygarrido.dev/papers/';
    $sHtml = '<section class="bide-card bide-research"><h3 data-i18n="research.title">Investigación</h3>';
    $sHtml .= '<p class="bide-note" data-i18n="research.lead">Cómo calcula Bide+ las llegadas y cómo planifica las rutas, publicado con datos abiertos en Zenodo. Los cuatro son trabajos propios sin revisión por pares.</p>';
    foreach ($aWorks as $iKey => $aWork) {
        $sKey = 'research.w' . ($iKey + 1);
        $sHtml .= '<details class="bide-faq-item"><summary lang="' . $aWork['lang'] . '">' . htmlspecialchars($aWork['title']) . '</summary>';
        $sHtml .= '<div class="bide-research-meta"><span class="bide-upcoming-badge"><span data-i18n="research.kind.' . $aWork['kind'] . '">' . $aKinds[$aWork['kind']] . '</span>' . $aWork['version'] . '</span>';
        $sHtml .= '<span>' . $aWork['date'] . ' · <span data-i18n="research.lang.' . $aWork['lang'] . '">' . $aLangs[$aWork['lang']] . '</span> · CC BY 4.0</span></div>';
        $sHtml .= '<p data-i18n="' . $sKey . '.text">' . htmlspecialchars($aWork['text']) . '</p>';
        if ($aWork['limit'] !== '') {
            $sHtml .= '<p class="bide-note" data-i18n="' . $sKey . '.limit">' . htmlspecialchars($aWork['limit']) . '</p>';
        }
        $sHtml .= '<div class="bide-research-links"><a class="bide-button" href="https://doi.org/10.5281/zenodo.' . $aWork['id'] . '" target="_blank" rel="noopener" data-i18n="research.read">Leer en Zenodo</a></div></details>';
    }
    $sHtml .= '</section>';
    $sHtml .= '<section class="bide-card bide-research-more"><h3 data-i18n="research.more">Más trabajos</h3>';
    $sHtml .= '<div class="bide-research-links"><a class="bide-button is-secondary" href="' . $sPapers . '" target="_blank" rel="noopener" data-i18n="research.portfolio">Investigación en mi portfolio</a></div></section>';
    return $sHtml;
}

// Lo que viene: funciones en desarrollo, para que el usuario sepa hacia dónde va la app.
function bideUpcoming(): string
{
    $sHtml = '<section class="bide-card bide-upcoming"><h3 data-i18n="bide.upcoming.title">Próximamente</h3>';
    $sHtml .= '<p class="bide-upcoming-head"><strong data-i18n="bide.upcoming.x.title">Proyecto X</strong><span class="bide-upcoming-badge" data-i18n="bide.upcoming.badge">En desarrollo</span></p>';
    $sHtml .= '<p data-i18n="bide.upcoming.x.text">Una guía entre redes… Todavía no podemos contar más.</p></section>';
    return $sHtml;
}

function bideChangelog(): string
{
    $sHtml = '<section class="bide-card bide-changelog"><h3 data-i18n="bide.changelog.title">Novedades</h3>';
    $sHtml .= bideChangelogEntry(\Services\Changelog::ENTRIES[0]);
    $sHtml .= '<details class="bide-changelog-more"><summary><span class="bide-changelog-open" data-i18n="bide.changelog.more">Ver todas las novedades</span><span class="bide-changelog-close" data-i18n="bide.changelog.less">Ver menos</span></summary>';
    foreach (array_slice(\Services\Changelog::ENTRIES, 1) as $aEntry) {
        $sHtml .= bideChangelogEntry($aEntry);
    }
    return $sHtml . '</details></section>';
}

// Las preguntas frecuentes como FAQPage de schema.org, para que los buscadores y los asistentes las lean como
// respuestas. En castellano, las de BIDE_FAQ; en euskera e inglés, sus traducciones de js/i18n.js.
function bideFaqJsonLd(string $sLang): array
{
    $aQuestions = [];
    foreach (BIDE_FAQ as $iIndex => [$sQuestion, $sAnswer]) {
        $iNumber = $iIndex + 1;
        if ($sLang !== 'es') {
            $sQuestion = \Core\Lang::t('bide.faq.' . $iNumber . '.q', $sLang);
            $sAnswer = \Core\Lang::t('bide.faq.' . $iNumber . '.a', $sLang);
        }
        if (isset(BIDE_FAQ_LISTS[$iNumber])) {
            $sAnswer .= ' ' . \Core\Lang::t(BIDE_FAQ_LISTS[$iNumber], $sLang) . '.';
        }
        $aQuestions[] = ['@type' => 'Question', 'name' => $sQuestion, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $sAnswer]];
    }
    return ['@type' => 'FAQPage', 'inLanguage' => $sLang, 'mainEntity' => $aQuestions];
}

function bideFaq(): string
{
    $sHtml = '<section class="bide-card bide-faq"><h3 data-i18n="bide.faq.title">Preguntas frecuentes</h3>';
    foreach (BIDE_FAQ as $iIndex => [$sQuestion, $sAnswer]) {
        $iNumber = $iIndex + 1;
        $sAnswerHtml = '<p data-i18n="bide.faq.' . $iNumber . '.a">' . $sAnswer . '</p>';
        if (isset(BIDE_FAQ_LISTS[$iNumber])) {
            $sList = BIDE_FAQ_LISTS[$iNumber];
            $sAnswerHtml = '<p><span data-i18n="bide.faq.' . $iNumber . '.a">' . $sAnswer . '</span> <span data-i18n="'
                . $sList . '">' . htmlspecialchars(\Core\Lang::t($sList, 'es')) . '</span>.</p>';
        }
        $sHtml .= '<details class="bide-faq-item"><summary data-i18n="bide.faq.' . $iNumber . '.q">' . $sQuestion . '</summary>'
            . $sAnswerHtml . '</details>';
    }
    return $sHtml . '</section>';
}

// Redes cuyo horario se guarda en el móvil para usarlo sin conexión. La lista la rellena js/bide-info.js.
function bideOffline(): string
{
    return '<section class="bide-card bide-offline"><h3 data-i18n="bide.offline.title">Horarios sin conexión</h3>'
        . '<p data-i18n="bide.offline.text">' . htmlspecialchars(\Core\Lang::t('bide.offline.text', 'es')) . '</p>'
        . '<ul class="bide-offline-list" data-bide-offline></ul></section>';
}

// Datos del sitio (api/Config/site.php): nombre, autor, enlaces y correo de contacto.
// El sitio y quien lo publica, una vez por página en el @graph del JSON-LD: el resto los nombra por su @id.
function bideSiteJsonLd(string $sLang): array
{
    $aSite = bideSite();
    return [
        [
            '@type' => 'WebSite',
            '@id' => $aSite['url'] . '/#website',
            'name' => $aSite['name'],
            'alternateName' => $aSite['alternate_names'],
            'url' => $aSite['url'] . '/',
            'inLanguage' => $sLang,
            'publisher' => ['@id' => $aSite['url'] . '/#organization'],
        ],
        [
            '@type' => 'Organization',
            '@id' => $aSite['url'] . '/#organization',
            'name' => $aSite['name'],
            'alternateName' => $aSite['alternate_names'],
            'url' => $aSite['url'] . '/',
            'logo' => $aSite['url'] . '/icons-bide-rojo/icon-512.png',
            'founder' => ['@type' => 'Person', 'name' => $aSite['author'], 'url' => $aSite['author_url']],
            'sameAs' => [$aSite['instagram_url'], $aSite['source_url'], $aSite['wikidata_url']],
        ],
    ];
}

// Las referencias al sitio y a quien lo publica (bideSiteJsonLd).
function bideSiteRefs(): array
{
    $sUrl = bideSite()['url'];
    return ['isPartOf' => ['@id' => $sUrl . '/#website'], 'publisher' => ['@id' => $sUrl . '/#organization']];
}

function bideSite(): array
{
    static $aSite = null;
    if ($aSite === null) {
        $aSite = require __DIR__ . '/../Config/site.php';
    }
    return $aSite;
}

function bideAuthorLinks(): string
{
    $aSite = bideSite();
    $sHtml = '';
    foreach ($aSite['author_links'] as $sLabel => $sUrl) {
        $sHtml .= '<a href="' . htmlspecialchars($sUrl) . '" target="_blank" rel="noopener noreferrer">' . htmlspecialchars($sLabel) . '</a>';
    }
    $sHtml .= '<a href="' . htmlspecialchars($aSite['instagram_url']) . '" target="_blank" rel="noopener noreferrer">Instagram</a>';
    return $sHtml . '<a href="' . htmlspecialchars($aSite['source_url']) . '" target="_blank" rel="noopener noreferrer" data-i18n="info.source">Código en GitHub</a>';
}

// Donaciones: el enlace abre la ventana con Stripe y Ko-fi (sin JavaScript va a Ko-fi). Son solo enlaces: los botones
// incrustados cargarían scripts de fuera, que la CSP bloquea.
function bideDonateLink(string $sUrl, string $sClass, string $sInner): string
{
    if ($sUrl === '') {
        return '';
    }
    return '<a class="' . $sClass . '" href="' . htmlspecialchars($sUrl) . '" target="_blank" rel="noopener noreferrer" data-bide-support>' . $sInner . '</a>';
}

// Las dos formas de apoyar: tarjeta (Stripe) y Ko-fi.
function bideDonateOptions(): string
{
    $aSite = bideSite();
    $sBlank = '" target="_blank" rel="noopener noreferrer">';
    return '<div class="bide-donate-options">'
        . '<a class="bide-button bide-donate-button" href="' . htmlspecialchars($aSite['donate_card_url']) . $sBlank . BIDE_ICONS['cafe'] . '<span data-i18n="bide.donate.coffee">Invítame a un café</span></a>'
        . '<a class="bide-button is-secondary bide-donate-button" href="' . htmlspecialchars($aSite['donate_url']) . $sBlank . '<span data-i18n="bide.donate.kofi">Prefiero Ko-fi</span></a>'
        . '<p class="bide-note" data-i18n="bide.donate.hint">Tú eliges cuánto. Con tarjeta, sin registrarte.</p></div>';
}

// La ventana de «Apoya Bide+», que abren el pie, el menú y la columna lateral.
function bideDonateSheet(): string
{
    return '<dialog id="bide-support" class="bide-support" aria-labelledby="bide-support-title">'
        . '<button type="button" class="bide-support-close" data-bide-support-close data-i18n-attr="aria-label:bide.support.close" aria-label="Cerrar">' . BIDE_ICONS['close'] . '</button>'
        . '<h3 id="bide-support-title" data-i18n="bide.donate.title">Apoya Bide+</h3>'
        . '<p data-i18n="bide.donate.text">Bide+ es gratis y sin anuncios. Si te ayuda, puedes echarme una mano para mantener el servidor.</p>'
        . bideDonateOptions() . '</dialog>';
}

// Pie del menú y de las apps: Ajustes e Info (en el navegador del móvil no hay barra de pestañas), el autor, el aviso
// legal, que cada página abre a su manera, y el copyright (los términos, en LICENSE y en el aviso legal).
function bideFooterAuthor(string $sLegalButton): string
{
    return '<div class="bide-footer-author"><p class="bide-footer-title"><span data-i18n="app.madeBy">Hecho por</span> ' . htmlspecialchars(bideSite()['author']) . '</p>'
        . '<p class="bide-footer-links">'
        . '<button type="button" class="bide-footer-legal" data-bide-tab="ajustes" data-i18n="bide.tab.settings">Ajustes</button>'
        . '<button type="button" class="bide-footer-legal" data-bide-tab="info" data-i18n="bide.tab.info">Info</button>'
        . bideAuthorLinks() . $sLegalButton . '</p>'
        . bideDonateLink(bideSite()['donate_url'] ?? '', 'bide-footer-donate', BIDE_ICONS['cafe'] . '<span data-i18n="bide.donate.title">Apoya Bide+</span>')
        . '<p class="bide-footer-copyright">© 2026 ' . htmlspecialchars(bideSite()['legal_name']) . ' · <span data-i18n="bide.footer.rights">Todos los derechos reservados</span></p></div>';
}

// Un botón de un bide-seg: $sData es su atributo (data-…) con $sValue; $bPressed, si sale marcado.
function bideSegButton(string $sData, string $sValue, bool $bPressed, string $sKey, string $sLabel): string
{
    $sPressed = 'false';
    if ($bPressed) {
        $sPressed = 'true';
    }
    return '<button type="button" ' . $sData . '="' . htmlspecialchars($sValue) . '" aria-pressed="' . $sPressed . '" data-i18n="' . $sKey . '">' . htmlspecialchars($sLabel) . '</button>';
}

// Sugerencias y errores: van al buzón de Plusa (plusa.es/portal/consultas); si no responde, se abre el correo.
function bideFeedback(): string
{
    $aSite = bideSite();
    $sTypes = '';
    foreach (['suggestion' => 'Sugerencia', 'error' => 'Error', 'other' => 'Otro'] as $sType => $sLabel) {
        $sTypes .= bideSegButton('data-feedback-type', $sType, $sType === 'suggestion', 'bide.feedback.' . $sType, $sLabel);
    }
    return '<section class="bide-card bide-feedback" data-feedback-email="' . htmlspecialchars($aSite['contact_email']) . '" data-feedback-version="' . htmlspecialchars(bideVersion()) . '">'
        . '<h3 data-i18n="bide.feedback.title">Sugerencias y errores</h3>'
        . '<p data-i18n="bide.feedback.text">¿Algo no funciona o se te ocurre una mejora? Cuéntamelo y lo reviso.</p>'
        . '<div class="bide-seg bide-seg-fill" role="group" data-i18n-attr="aria-label:bide.feedback.type" aria-label="Tipo de mensaje">' . $sTypes . '</div>'
        . '<label class="bide-feedback-field"><span class="bide-visually-hidden" data-i18n="bide.feedback.message">Mensaje</span>'
        . '<textarea maxlength="1500" rows="5" data-feedback-text data-i18n-attr="placeholder:bide.feedback.placeholder" placeholder="Cuéntame qué ha pasado o qué te gustaría, y en qué pantalla."></textarea>'
        . '<span class="bide-feedback-count" data-feedback-count>0 / 1500</span></label>'
        . '<label class="bide-feedback-email"><span data-i18n="bide.feedback.emailLabel">Tu correo</span><small data-i18n="bide.feedback.emailHint">Opcional, solo si quieres respuesta.</small>'
        . '<input type="email" maxlength="190" autocomplete="email" inputmode="email" data-feedback-reply></label>'
        . '<label class="bide-feedback-tech"><input type="checkbox" data-feedback-tech><span><strong data-i18n="bide.feedback.tech">Incluir datos técnicos</strong><small data-i18n="bide.feedback.techHint">Versión, navegador, pantalla y la página en la que estás. Nunca tu ubicación.</small></span></label>'
        . '<div class="bide-feedback-actions"><button type="button" class="bide-button" data-feedback-send data-i18n="bide.feedback.send">Enviar</button>'
        . '<button type="button" class="bide-button is-secondary" data-feedback-copy data-i18n="bide.feedback.copy">Copiar mensaje</button></div>'
        . '<p class="bide-feedback-status" data-feedback-status role="status"></p></section>';
}

// La versión que se ve en Ajustes y va en los avisos de error: el número y la fecha de la última novedad y, en Vercel,
// el commit publicado, para saber exactamente qué código tiene quien avisa de un fallo.
function bideVersion(): string
{
    [, $sDate, $iNumber] = \Services\Changelog::ENTRIES[0];
    $sVersion = $iNumber . ' · ' . $sDate;
    $sCommit = (string)getenv('VERCEL_GIT_COMMIT_SHA');
    if ($sCommit !== '') {
        $sVersion .= ' · ' . substr($sCommit, 0, 7);
    }
    return $sVersion;
}

// Ajustes. Lo que cambia lo rellenan js/settings.js, js/app-update.js y js/incident-alerts.js.
function bideSettings(string $sBack): string
{
    $sHtml = '<section class="bide-view" data-bide-view="ajustes" hidden>';
    $sHtml .= '<header class="bide-view-head">' . $sBack . '<h2 data-i18n="bide.settings.title">Ajustes</h2></header>';
    $sHtml .= '<div class="bide-info-grid">';

    $sHtml .= '<section class="bide-card bide-settings-lang"><h3 data-i18n="bide.settings.lang">Idioma</h3>' . bideLangSwitch() . '</section>';

    $sHtml .= '<section class="bide-card bide-settings-notifications"><h3 data-i18n="bide.settings.notifications">Notificaciones</h3>';
    $sHtml .= '<label class="alerts-toggle"><input type="checkbox" id="alerts-toggle"><span data-i18n="app.notifyMeFavorites">Avisarme de las incidencias nuevas de mis favoritos</span></label>';
    $sHtml .= '<p id="alerts-note" class="alerts-note" role="status" hidden></p>';
    $sHtml .= '<p class="bide-note" data-settings-permission></p>';
    $sHtml .= '<button type="button" class="bide-button is-secondary" data-settings-notify-off data-i18n="bide.settings.notifyOff" hidden>Desactivar las notificaciones</button>';
    $sHtml .= '<p class="bide-feedback-status" data-settings-notify-status role="status"></p>';
    $sHtml .= '<h4 data-i18n="bide.settings.arrivals">Avisos de llegada</h4>';
    $sHtml .= '<ul class="bide-settings-arrivals" data-settings-arrivals></ul>';
    $sHtml .= '<p class="bide-note" data-settings-arrivals-empty data-i18n="bide.settings.arrivalsEmpty">No tienes avisos de llegada activos. Se crean desde la ficha de un viaje.</p>';
    $sHtml .= '</section>';

    $sHtml .= bideLocalsLink();

    $sHtml .= '<section class="bide-card bide-settings-location"><h3 data-i18n="bide.settings.location">Ubicación</h3>';
    $sHtml .= '<p data-i18n="bide.settings.locationText">Para «Cerca de mí»: ver las paradas que tienes al lado.</p>';
    $sHtml .= '<p class="bide-note" data-settings-location role="status"></p>';
    $sHtml .= '<p class="bide-note" data-settings-location-ios data-i18n="bide.settings.locationIos" hidden>En iPhone, iOS no guarda el permiso de ubicación: te lo pedirá cada vez que uses «Cerca de mí». Dale a «Permitir».</p>';
    $sHtml .= '<button type="button" class="bide-button is-secondary" data-settings-location-ask data-i18n="bide.settings.locationAsk" hidden>Permitir la ubicación</button>';
    $sHtml .= '<button type="button" class="bide-button is-secondary" data-settings-location-off data-i18n="bide.settings.locationOffButton" hidden>No usar mi ubicación</button>';
    $sHtml .= '</section>';

    $sHtml .= bideOffline();

    $sHtml .= '<section class="bide-card bide-settings-app"><h3 data-i18n="bide.settings.app">La app</h3>';
    $sHtml .= '<div class="bide-update" data-settings-update hidden>';
    $sHtml .= '<p class="bide-update-title"><span class="bide-update-badge" aria-hidden="true">1</span><strong data-i18n="bide.update.title">Nueva actualización de la app</strong></p>';
    $sHtml .= '<p class="bide-note" data-i18n="bide.update.text">Trae estas novedades. Para tenerla, vacía la caché y actualiza.</p>';
    $sHtml .= '<ul class="bide-update-notes" data-settings-update-notes></ul>';
    $sHtml .= '</div>';
    $sHtml .= '<h4 data-i18n="bide.settings.cache">Caché</h4>';
    $sHtml .= '<p data-i18n="bide.settings.cacheText">Si algo no carga o la app se queda con una versión vieja, vacía la caché: se vuelve a descargar entera. Tus favoritos, avisos y horarios sin conexión se quedan.</p>';
    $sHtml .= '<div class="bide-update-action"><button type="button" class="bide-button is-secondary" data-settings-cache data-i18n="bide.settings.cacheButton">Vaciar caché y actualizar</button>';
    $sHtml .= '<span class="bide-update-badge" data-settings-update-badge aria-hidden="true" hidden>1</span></div>';
    $sHtml .= '<p class="bide-feedback-status" data-settings-cache-status role="status"></p>';
    $sHtml .= '<p class="bide-settings-version"><span data-i18n="bide.settings.version">Versión</span> <span data-settings-version>' . htmlspecialchars(bideVersion()) . '</span></p>';
    $sHtml .= '<h4 data-i18n="bide.donate.title">Apoya Bide+</h4>';
    $sHtml .= '<p data-i18n="bide.donate.text">Bide+ es gratis y sin anuncios. Si te ayuda, puedes echarme una mano para mantener el servidor.</p>';
    $sHtml .= bideDonateOptions();
    $sHtml .= '</section>';

    $sHtml .= '<section class="bide-card bide-settings-data"><h3 data-i18n="bide.settings.data">Tus datos</h3>';
    $sHtml .= '<p data-i18n="bide.settings.dataText">Tus favoritos, el idioma, los avisos y los horarios guardados están solo en este móvil, salvo lo justo para mandarte las notificaciones. Puedes borrarlo todo de una vez.</p>';
    $sHtml .= '<button type="button" class="bide-button is-danger" data-settings-delete data-i18n="bide.settings.delete">Borrar mis datos de este móvil</button>';
    $sHtml .= '<p class="bide-feedback-status" data-settings-delete-status role="status"></p>';
    $sHtml .= '</section>';

    return $sHtml . '</div></section>';
}

// Fuentes de datos: la atribución de cada red (api/Networks, campo attribution), que es la que pide cada licencia.
function bideSources(): string
{
    return '<section class="bide-card bide-sources-card"><h3 data-i18n="bide.info.sources">Fuentes de datos</h3>' . bideSourceList(false) . '</section>';
}

// La lista de las fuentes, red a red. En el aviso legal lleva también el aviso de cada red (disclaimer): sin relación
// con el operador y de dónde salen sus tiempos.
function bideSourceList(bool $bDisclaimer): string
{
    $sHtml = '<ul class="bide-sources">';
    foreach (\Core\Networks::all() as $sSlug => $aNetwork) {
        $sHtml .= '<li><strong data-i18n="net.' . $sSlug . '.name">' . htmlspecialchars(\Core\Networks::text($aNetwork, 'name')) . '</strong> <span data-i18n="net.' . $sSlug . '.attribution">' . htmlspecialchars($aNetwork['attribution']) . '</span>';
        if ($bDisclaimer) {
            $sHtml .= '. <span data-i18n="net.' . $sSlug . '.disclaimer">' . htmlspecialchars(\Core\Networks::text($aNetwork, 'disclaimer')) . '</span>';
        }
        $sHtml .= '</li>';
    }
    return $sHtml . '</ul>';
}

// Lo que publica cada operador, cómo calcula Bide+ sus llegadas y sus límites: dataPublished, dataMethod y dataLimits
// de cada ficha (api/Networks). Una red sin esos textos no sale. Info (una red por desplegable, también con sus
// tarifas) y Estado de las redes.
function bideNetworkData(bool $bFold = false): string
{
    $aLabels = [
        'dataPublished' => ['bide.data.published', 'Publica'],
        'dataMethod' => ['bide.data.method', 'Bide+'],
        'dataLimits' => ['bide.data.limits', 'Límites'],
    ];
    $sHtml = '<ul class="bide-data">';
    foreach (\Core\Networks::all() as $sSlug => $aNetwork) {
        if (\Core\Networks::text($aNetwork, 'dataPublished') === '') {
            continue;
        }
        $sName = '<strong data-i18n="net.' . $sSlug . '.name">' . htmlspecialchars(\Core\Networks::text($aNetwork, 'name')) . '</strong>';
        if ($bFold) {
            $sHtml .= '<li><details><summary>' . $sName . '</summary><dl>';
        } else {
            $sHtml .= '<li>' . $sName . '<dl>';
        }
        foreach ($aLabels as $sKey => [$sLabelKey, $sLabel]) {
            $sHtml .= '<dt data-i18n="' . $sLabelKey . '">' . $sLabel . '</dt>';
            $sHtml .= '<dd data-i18n="net.' . $sSlug . '.' . $sKey . '">' . htmlspecialchars(\Core\Networks::text($aNetwork, $sKey)) . '</dd>';
        }
        if ($bFold) {
            $sHtml .= bideFares($aNetwork['fares'] ?? []);
            $sHtml .= '</dl></details></li>';
        } else {
            $sHtml .= '</dl></li>';
        }
    }
    return $sHtml . '</ul>';
}

// Tarifas de una red en Info (Services\Fares): el billete sencillo, con qué tarjeta sale más barato y el enlace a
// las tarifas oficiales. Sin precio comprobado, solo el enlace; sin enlace tampoco, nada. js/bide-info.js pone cada
// precio (<data>) en el formato del idioma.
function bideFares(array $aFares): string
{
    $aRows = \Services\Fares::rows($aFares);
    $sSource = $aFares['source'] ?? null;
    if ($aRows === [] && $sSource === null) {
        return '';
    }
    $sHtml = '<dt data-i18n="bide.fares.title">Tarifas</dt><dd class="bide-fares">';
    if ($aRows !== []) {
        $sHtml .= '<ul class="bide-fares-list">';
        foreach ($aRows as [$sKey, $aPrices]) {
            $aMoney = array_map(fn($sPrice) => '<data class="bide-price" value="' . $sPrice . '">' . \Services\Fares::money($sPrice) . '</data>', $aPrices);
            $sHtml .= '<li><span data-i18n="' . $sKey . '">' . htmlspecialchars(\Core\Lang::t($sKey, 'es')) . '</span>';
            if ($aMoney !== []) {
                $sHtml .= ' <span class="bide-fares-amount">' . implode(' – ', $aMoney) . '</span>';
            }
            $sHtml .= '</li>';
        }
        $sHtml .= '</ul>' . bideFaresCards($aFares['cards'] ?? null);
    }
    if ($aRows !== [] && isset($aFares['checked'])) {
        $sHtml .= '<p class="bide-fares-cards" data-fares-checked="' . htmlspecialchars($aFares['checked']) . '">'
            . htmlspecialchars(\Core\Lang::t('bide.fares.checked', 'es', ['date' => date('d/m/Y', (int)strtotime($aFares['checked']))])) . '</p>';
    }
    if ($sSource !== null) {
        $sHtml .= '<a class="bide-fares-link" href="' . htmlspecialchars($sSource) . '" target="_blank" rel="noopener" data-i18n="bide.fares.official">' . htmlspecialchars(\Core\Lang::t('bide.fares.official', 'es')) . '</a>';
    }
    return $sHtml . '</dd>';
}

// Que con tarjeta sale más barato: con sus nombres (cards) o, con una lista vacía, sin ellos. Sin cards, nada.
function bideFaresCards(array|null $aCards): string
{
    if ($aCards === null) {
        return '';
    }
    if ($aCards === []) {
        return '<p class="bide-fares-cards" data-i18n="bide.fares.cheaperCard">' . htmlspecialchars(\Core\Lang::t('bide.fares.cheaperCard', 'es')) . '</p>';
    }
    return '<p class="bide-fares-cards"><span data-i18n="bide.fares.cheaper">' . htmlspecialchars(\Core\Lang::t('bide.fares.cheaper', 'es')) . '</span> ' . htmlspecialchars(implode(', ', $aCards)) . '</p>';
}

// El texto que acompaña a la lista de bideNetworkData.
function bideNetworkDataLead(string $sClass): string
{
    return '<p class="' . $sClass . '" data-i18n="bide.data.lead">Cada operador publica datos distintos. Si alguno publica más (la posición GPS de sus vehículos o sus tiempos en directo), Bide+ los incorporará.</p>';
}

// La entrada a Redes locales en Ajustes; sin ninguna comarca con redes, nada.
function bideLocalsLink(): string
{
    if (\Core\Networks::localPacks() === []) {
        return '';
    }
    return '<button type="button" class="bide-card bide-card-link bide-locals-link" data-bide-tab="locales"><span><strong data-i18n="menu.nets.local">Redes locales</strong>'
        . '<small data-i18n="menu.nets.localText">Los autobuses urbanos de tu pueblo</small></span>' . BIDE_ICONS['next'] . '</button>';
}

// Ajustes › Redes locales: las comarcas (Networks::localPacks), cada una con sus redes y su interruptor. Al
// activarla, sus redes salen en el inicio y sus horarios se guardan sin conexión. Con más de un territorio, una
// pestaña por cada uno (la que se marca la elige js/bide-info.js). El buscador filtra por pueblo, red o comarca.
function bideLocalsView(string $sBack): string
{
    if (\Core\Networks::localPacks() === []) {
        return '';
    }
    $sHtml = '<section class="bide-view" data-bide-view="locales" hidden>';
    $sHtml .= '<header class="bide-view-head">' . $sBack . '<h2 data-i18n="menu.nets.local">Redes locales</h2></header>';
    $sHtml .= '<p class="bide-note" data-i18n="bide.locals.lead">Los autobuses urbanos de cada comarca. Activa la tuya y sus redes saldrán en el inicio y en «Todas las redes».</p>';
    $sHtml .= '<label class="bide-locals-search">' . BIDE_ICONS['buscar'] . '<span class="bide-visually-hidden" data-i18n="bide.locals.searchLabel">Buscar pueblo o red</span>'
        . '<input type="search" data-locals-search autocomplete="off" data-i18n-attr="placeholder:bide.locals.search" placeholder="Busca tu pueblo o tu red"></label>';
    $aTerritories = \Core\Networks::localTerritories();
    if (\count($aTerritories) > 1) {
        $sHtml .= '<div class="bide-seg bide-seg-fill" role="group" data-i18n-attr="aria-label:bide.locals.territory" aria-label="Territorio">';
        foreach ($aTerritories as $sId => $aTerritory) {
            $sHtml .= bideSegButton('data-locals-territory', $sId, false, 'territory.' . $sId . '.name', $aTerritory['names']['es']);
        }
        $sHtml .= '</div>';
    }
    $sHtml .= '<ul class="bide-locals-packs">';
    foreach (\Core\Networks::localPacks() as $sId => $aPack) {
        $sHtml .= bideLocalPack($sId, $aPack);
    }
    $sHtml .= '</ul>';
    $sHtml .= '<p class="bide-empty" data-locals-none hidden data-i18n="bide.locals.none">Todavía no hay redes locales de ese pueblo. Iremos añadiendo más.</p>';
    $sHtml .= '<p class="bide-note" data-i18n="bide.locals.note">Al activar una comarca, sus horarios se guardan en el móvil y funcionan sin conexión. Al desactivarla, se borran.</p>';
    return $sHtml . '</section>';
}

// La ficha de una comarca: sus iniciales, su nombre, sus pueblos y su interruptor, y debajo cada red con su icono y
// su pueblo (js/bide-info.js le añade sus líneas). data-search lleva, normalizado y en los cuatro idiomas, lo que
// encuentra el buscador: comarca, redes y pueblos.
function bideLocalPack(string $sId, array $aPack): string
{
    $aSearch = $aPack['names'];
    $aTowns = [];
    $sNetworks = '';
    foreach ($aPack['networks'] as $sSlug) {
        $aNetwork = \Core\Networks::get($sSlug);
        $sTown = htmlspecialchars(\Core\Networks::text($aNetwork, 'town'));
        $aSearch = [...$aSearch, ...array_column($aNetwork['texts'], 'name'), ...array_column($aNetwork['texts'], 'town')];
        $aTowns[$sTown] = '<span data-i18n="net.' . $sSlug . '.town">' . $sTown . '</span>';
        $sNetworks .= '<li><img src="/' . $aNetwork['brand']['icons'] . '/icon-192.png" alt="" aria-hidden="true" width="28" height="28" loading="' . bideIconLoading(true) . '">'
            . '<strong data-i18n="net.' . $sSlug . '.name">' . htmlspecialchars(\Core\Networks::text($aNetwork, 'name')) . '</strong>'
            . '<span data-locals-lines="' . $sSlug . '">' . $sTown . '</span></li>';
    }
    $sSearch = \Models\Search::normalize(implode(' ', array_unique($aSearch)));
    $sHtml = '<li class="bide-card bide-pack bide-pack--' . $sId . '" data-locals-pack="' . $sId . '" data-territory="' . $aPack['territory'] . '" data-search="' . htmlspecialchars($sSearch) . '">';
    $sHtml .= '<label class="bide-switch"><span class="bide-switch-text"><span class="bide-pack-mark" aria-hidden="true" data-i18n="pack.' . $sId . '.mark">' . htmlspecialchars($aPack['marks']['es']) . '</span>';
    $sHtml .= '<strong data-i18n="pack.' . $sId . '.name">' . htmlspecialchars($aPack['names']['es']) . '</strong>';
    $sHtml .= '<small class="bide-switch-detail">' . implode(' · ', $aTowns) . '</small></span>';
    $sHtml .= '<input type="checkbox" class="bide-toggle" data-locals-toggle="' . $sId . '"></label>';
    return $sHtml . '<ul class="bide-pack-nets">' . $sNetworks . '</ul><p class="bide-feedback-status" data-locals-status="' . $sId . '" role="status"></p></li>';
}

function bideBackButton(): string
{
    return '<button type="button" class="bide-view-back" data-bide-close data-i18n-attr="aria-label:bide.back" aria-label="Volver">' . BIDE_ICONS['back'] . '</button>';
}

// Las vistas de Bide+. Con $bInfo en false falta la de Info, que la página lleva aparte (bideDeferred()).
function bideViews(bool $bInfo = true): string
{
    $sBack = bideBackButton();
    $sHtml = '<div class="bide-views">';

    $sHtml .= '<section class="bide-view" data-bide-view="favoritos" hidden>';
    $sHtml .= '<header class="bide-view-head">' . $sBack . '<h2 data-i18n="app.favorites.title">Tus favoritos</h2></header>';
    $sHtml .= '<ul class="bide-fav-list" data-bide-favorites="full"></ul>';
    $sHtml .= '<p class="bide-empty" data-bide-favorites-empty hidden data-i18n="bide.favorites.empty">Todavía no tienes favoritos. Entra en una app y guarda una parada, estación o línea con el corazón.</p>';
    $sHtml .= '</section>';

    $sHtml .= '<section class="bide-view" data-bide-view="avisos" hidden>';
    $sHtml .= '<header class="bide-view-head">' . $sBack . '<h2 data-i18n="bide.alerts.title">Avisos de tus favoritos</h2></header>';
    $sHtml .= '<button type="button" class="bide-card bide-card-link" data-bide-tab="ajustes"><span data-i18n="bide.alerts.settings">Avisos en el móvil, en Ajustes</span>' . BIDE_ICONS['next'] . '</button>';
    $sHtml .= '<div class="bide-alerts-list" data-bide-alerts></div>';
    $sHtml .= '<p class="bide-note" data-i18n="bide.alerts.note">Solo aparecen los avisos de lo que tienes en Favoritos, en todas las apps.</p>';
    $sHtml .= '</section>';

    $sHtml .= bideSettings($sBack);
    $sHtml .= bideLocalsView($sBack);
    if (!$bInfo) {
        return $sHtml . bideInfoPending() . '</div>';
    }
    return $sHtml . bideInfoView() . '</div>';
}

// Info: sobre Bide+, preguntas, sugerencias, fuentes, datos de cada red, autor, novedades y el enlace al aviso legal.
function bideInfoView(): string
{
    $sHtml = '<section class="bide-view" data-bide-view="info" hidden>';
    $sHtml .= '<header class="bide-view-head">' . bideBackButton() . '<h2 data-i18n="info.title">Información</h2></header>';
    $sHtml .= '<div class="bide-info-grid">';
    $sHtml .= '<section class="bide-card bide-about"><h3 data-i18n="bide.info.about">Sobre Bide+</h3><p data-i18n="bide.info.aboutText">Horarios y tiempo real del transporte público de Euskal Herria en una sola app. En Bizkaibus+, las llegadas se calculan con la posición GPS de cada autobús. Proyecto independiente y no oficial, sin relación con los operadores.</p></section>';
    $sHtml .= bideFaq();
    $sHtml .= bideFeedback();
    $sHtml .= bideSources();
    $sHtml .= '<section class="bide-card bide-data-card"><h3 data-i18n="bide.data.title">Los datos de cada red</h3>' . bideNetworkDataLead('bide-note') . bideNetworkData(true) . '</section>';
    $sHtml .= '<section class="bide-card bide-author"><h3><span data-i18n="app.madeBy">Hecho por</span> ' . htmlspecialchars(bideSite()['author']) . '</h3><p class="bide-links">' . bideAuthorLinks() . '</p></section>';
    $sHtml .= bideResearch();
    $sHtml .= bideUpcoming();
    $sHtml .= bideChangelog();
    $sHtml .= '<button type="button" class="bide-card bide-card-link" data-bide-legal><span data-i18n="app.legalNotice">Aviso legal y privacidad</span>' . BIDE_ICONS['next'] . '</button>';
    return $sHtml . '</div>' . bidePlusaFooter('app') . '</section>';
}

// El pie de Plusa (lib/plusa-footer/, copia sin tocar del de plusa.es): «web», al final de la página;
// «app», al final de Info. Ayuda es Info y Privacidad, el aviso legal (los abre js/bide.js); el enlace extra lleva a
// la transparencia de Plusa. Idiomas y enlace extra, como textos (bide.plusaLangs y bide.plusaTransparency*).
function bidePlusaFooter(string $sPlacement): string
{
    return '<plusa-footer app="' . htmlspecialchars(bideSite()['name']) . '" sector="mobility" privacy="/#privacidad" help="/#info" placement="' . $sPlacement . '" langs="' . htmlspecialchars(\Core\Lang::t('bide.plusaLangs', 'es')) . '" extra-href="' . htmlspecialchars(\Core\Lang::t('bide.plusaTransparencyUrl', 'es')) . '" extra-label="' . htmlspecialchars(\Core\Lang::t('bide.plusaTransparency', 'es')) . '" data-i18n-attr="langs:bide.plusaLangs,extra-href:bide.plusaTransparencyUrl,extra-label:bide.plusaTransparency"></plusa-footer>';
}

/*
 * Info y el aviso legal para las páginas de línea, parada y red. Es el mismo texto en miles de páginas (más de la mitad
 * de cada una) y hay buscadores que lo toman por suyo, así que no va en ellas: llevan la vista y el diálogo vacíos, que
 * se abren al momento, y js/deferred.js los rellena con /api/app/info la primera vez. La portada de Bide+ (menu.php) sí
 * los lleva enteros.
 */
function bideDeferred(): string
{
    ob_start();
    require __DIR__ . '/legal.php';
    return bideInfoView() . ob_get_clean();
}

function bideInfoPending(): string
{
    return '<section class="bide-view" data-bide-view="info" hidden><header class="bide-view-head">' . bideBackButton()
        . '<h2 data-i18n="info.title">Información</h2></header>' . bideDeferredStatus('info') . '</section>';
}

function bideLegalPending(): string
{
    return '<dialog id="legal-panel" class="legal-panel"><button id="legal-close" class="btn-icon legal-close" type="button" aria-label="Cerrar" data-i18n-attr="aria-label:app.close">'
        . BIDE_ICONS['close'] . '</button><h3 data-i18n="legal.title">Aviso legal, privacidad y cookies</h3>' . bideDeferredStatus('privacidad') . '</dialog>';
}

// «Cargando…» y, si no llega, por qué y un enlace a la portada, que los lleva (js/deferred.js).
function bideDeferredStatus(string $sHash): string
{
    return '<p class="bide-empty" data-deferred-status="' . $sHash . '" role="status" data-i18n="app.loading">Cargando…</p>';
}

// Un trozo oculto de la página sin sus textos traducibles, por lo mismo que bideDeferred(): los pone js/i18n.js al
// cargar, en el idioma de la persona (Lang::translateHtml no rellena los que salen vacíos).
function bideWithoutTexts(string $sHtml): string
{
    return preg_replace('/(<[a-zA-Z][^<>]*\sdata-i18n="[^"]+"[^<>]*>)[^<]*/', '$1', $sHtml);
}

function bideInstallBanner(): string
{
    return '<aside class="bide-install" hidden>'
        . '<span class="bide-install-icon" aria-hidden="true">B<span>+</span></span>'
        . '<span class="bide-install-text"><strong data-i18n="bide.install.title">Instala Bide+</strong><span class="bide-install-hint" data-i18n="bide.install.text">Todas las apps, a pantalla completa y sin navegador.</span></span>'
        . '<button type="button" class="bide-install-accept" data-i18n="install.button">Instalar</button>'
        . '<button type="button" class="bide-install-dismiss" data-i18n-attr="aria-label:install.close" aria-label="Cerrar">' . BIDE_ICONS['close'] . '</button>'
        . '</aside>';
}

function bideAppsLinks(): string
{
    $sHtml = '<nav class="bide-apps-links" data-i18n-attr="aria-label:bide.appsOfBide" aria-label="Apps de Bide+"><p class="bide-footer-title" data-i18n="bide.appsOfBide">Apps de Bide+</p>';
    foreach (bideApps() as [$sApp, $sName]) {
        $sHtml .= '<a href="/?red=' . $sApp . '" data-i18n="net.' . $sApp . '.name">' . $sName . '</a>';
    }
    return $sHtml . '</nav>';
}

// La pantalla de carga de una app, igual en todas: el logo y el nombre de la cabecera, con la ciudad debajo
// (brand.splash_city o la segunda parte del título) y el «+» girando.
function bideAppSplash(array $aNetwork, string $sSlug): string
{
    $aBrand = $aNetwork['brand'];
    $sCity = $aBrand['splash_city'] ?? $aBrand['title'][1];
    $sCityHtml = '';
    if ($sCity !== '') {
        $sCityHtml = '<span class="splash-city">' . htmlspecialchars($sCity) . '</span>';
    }
    $sPlus = '<svg class="splash-plus splash-spin" viewBox="0 0 24 24" aria-hidden="true"><path d="M9.6 3h4.8v6.6H21v4.8h-6.6V21H9.6v-6.6H3V9.6h6.6z"/></svg>';
    return '<div class="splash splash--lockup splash--' . $sSlug . '" aria-hidden="true"><div class="splash-lockup"><span class="splash-logomark">' . $aBrand['logomark']
        . '</span><span class="splash-text"><span class="splash-title">' . htmlspecialchars($aBrand['title'][0]) . $sPlus . '</span>'
        . $sCityHtml . '</span></div></div>';
}

// La pantalla de carga de Bide+, la del inicio: su nombre, con el «+» girando. También la de las páginas que no son de
// una red (el mapa, el estado), al ir a ellas desde una app (js/splash.js).
function bideMenuSplash(): string
{
    $sWordmark = require __DIR__ . '/wordmark.php';
    return '<div class="splash splash--bide" aria-hidden="true">' . $sWordmark . '</div>';
}
