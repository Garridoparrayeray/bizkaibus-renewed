<?php

namespace Controllers;

use Core\Request;
use Core\Response;
use Core\Store;
use Services\Visits;

// Usuarios únicos de Bide+ (Services\Visits): cada página avisa con POST /api/visit (js/visit.js) y el recuento se lee
// con GET /api/visits y una clave (?key= o «Authorization: Bearer …»): la del cron o BIDE_VISITS_KEY, que solo lee este
// recuento (la usa el panel de estadísticas: si se filtrase, no abre el cron). Sin ninguna, la ruta no existe.
class VisitsController
{
    public function record(Request $Req, array $aParams): void
    {
        $bDoNotTrack = $Req->header('DNT') === '1' || $Req->header('Sec-GPC') === '1';
        Visits::record(Request::clientAddress(), (string)($Req->header('User-Agent') ?? ''), $bDoNotTrack, time());
        http_response_code(204);
        header('Cache-Control: no-store');
    }

    public function summary(Request $Req, array $aParams): void
    {
        if (!LiveRecordController::authorized($Req) && !LiveRecordController::hasKey($Req, Store::env('BIDE_VISITS_KEY'))) {
            Response::error('Not found', 404);
            return;
        }
        $aSummary = Visits::summary(time());
        if ($aSummary === null) {
            Response::json(['error' => 'store not available'], 503);
            return;
        }
        Response::json($aSummary);
    }
}
