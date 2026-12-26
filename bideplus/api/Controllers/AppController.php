<?php

namespace Controllers;

use Core\Request;
use Core\Response;
use Core\ShellHash;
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

    // Info y el aviso legal, que las páginas de línea, parada y red no llevan (js/deferred.js). Con la huella de la
    // versión, como las páginas: una app abierta desde antes de un despliegue usa los suyos, y no estos con textos que
    // no conoce.
    public function info(Request $Req, array $aParams): void
    {
        ShellHash::send();
        require_once __DIR__ . '/../Views/bide-components.php';
        Response::json(['html' => bideDeferred()]);
    }

    public function notice(Request $Req, array $aParams): void
    {
        Response::json(['notice' => Notice::forApp(time())]);
    }
}
