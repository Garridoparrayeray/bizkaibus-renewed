<?php

namespace Controllers;

use Core\Request;
use Core\Response;
use Services\Changelog;
use Services\Notice;
use Services\Push;

// Versión de la app y novedades posteriores a «desde», en el idioma «lang»; Info y el aviso legal; y el aviso general,
// si lo hay.
class AppController
{
    public function version(Request $Req, array $aParams): void
    {
        $iSince = max(0, (int)$Req->queryInt('desde', 0));
        Response::json(['version' => Changelog::version(), 'notes' => Changelog::newerThan($iSince, Push::lang($Req->query('lang')))]);
    }

    // Info y el aviso legal, que las páginas de línea, parada y red no llevan (js/deferred.js).
    public function info(Request $Req, array $aParams): void
    {
        require_once __DIR__ . '/../Views/bide-components.php';
        Response::json(['html' => bideDeferred()]);
    }

    public function notice(Request $Req, array $aParams): void
    {
        Response::json(['notice' => Notice::forApp(time())]);
    }
}
