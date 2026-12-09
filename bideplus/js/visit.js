// Cuenta la visita para el recuento de usuarios únicos de Bide+ (api/Services/Visits.php): un aviso a /api/visit, a
// la propia web, sin cookies ni nada guardado en el aparato. No avisa si el navegador pide no rastrear (DNT o GPC), si
// lo maneja un programa (webdriver) o sin conexión.
(function () {
    const nav = navigator;
    if (nav.doNotTrack === '1' || window.doNotTrack === '1' || nav.globalPrivacyControl || nav.webdriver || !nav.onLine || !nav.sendBeacon) {
        return;
    }
    try {
        nav.sendBeacon('/api/visit');
    } catch (e) {
        // Sin aviso no pasa nada: esa visita no cuenta.
    }
})();
