<?php

namespace Controllers;

use Core\Request;
use Core\Response;
use Services\ArrivalAlerts;
use Services\IncidentAlerts;
use Services\UpdateAlerts;
use Services\Push;
use Services\WebPush;

// Notificaciones push: la clave pública para suscribirse, los avisos de llegada («Avísame cuando llegue») y los de
// incidencias nuevas en los favoritos. El envío lo hace el cron (Services\ArrivalAlerts e IncidentAlerts).
class PushController
{
    private const MAX_ID_LENGTH = 160;

    // Sin almacén no hay notificaciones push: no es un error, la app simplemente no las ofrece. Esa respuesta no se
    // guarda en caché, para que un fallo momentáneo del almacén no las quite un día entero.
    public function key(Request $Req, array $aParams): void
    {
        $aKeys = Push::keys();
        if ($aKeys === null) {
            Response::$iCacheSeconds = 0;
            Response::json(['publicKey' => null]);
            return;
        }
        Response::json(['publicKey' => $aKeys['publicKey'], 'minutes' => ArrivalAlerts::MINUTES]);
    }

    public function createArrival(Request $Req, array $aParams): void
    {
        $aBody = $Req->json();
        $aSubscription = Push::subscription($aBody['subscription'] ?? null);
        $sStopId = (string)($aBody['stopId'] ?? '');
        $sTripKey = (string)($aBody['tripKey'] ?? '');
        $iMinutes = (int)($aBody['minutes'] ?? 0);
        if ($aSubscription === null || !self::validId($sStopId) || !self::validId($sTripKey) || !in_array($iMinutes, ArrivalAlerts::MINUTES, true)) {
            Response::error('Invalid alert', 400);
            return;
        }
        if (!Push::allowClient('arrival', Push::MAX_ARRIVALS_PER_HOUR)) {
            Response::json(['status' => 'limit'], 429);
            return;
        }
        $bRepeat = ($aBody['repeat'] ?? false) === true;
        $aResult = ArrivalAlerts::create($aSubscription, $sStopId, $sTripKey, $iMinutes, Push::lang($aBody['lang'] ?? null), $bRepeat);
        $iStatus = 200;
        if ($aResult['status'] === 'unavailable') {
            $iStatus = 503;
        }
        if ($aResult['status'] === 'limit') {
            $iStatus = 429;
        }
        Response::json($aResult, $iStatus);
    }

    public function cancelArrival(Request $Req, array $aParams): void
    {
        $sEndpoint = (string)($Req->json()['endpoint'] ?? '');
        if (!ArrivalAlerts::cancel($aParams['id'], $sEndpoint)) {
            Response::error('Not found', 404);
            return;
        }
        Response::json(['status' => 'cancelled']);
    }

    // Activa o actualiza los avisos de incidencias: la suscripción, los favoritos de todas las apps y el idioma.
    public function saveIncidents(Request $Req, array $aParams): void
    {
        $aBody = $Req->json();
        $aSubscription = Push::subscription($aBody['subscription'] ?? null);
        if ($aSubscription === null) {
            Response::error('Invalid subscription', 400);
            return;
        }
        if (!Push::allowClient('save', Push::MAX_SAVES_PER_HOUR)) {
            Response::json(['status' => 'limit'], 429);
            return;
        }
        $sStatus = IncidentAlerts::save($aSubscription, IncidentAlerts::favorites($aBody['favorites'] ?? null), Push::lang($aBody['lang'] ?? null));
        $iStatus = 200;
        if ($sStatus !== 'saved') {
            $iStatus = 503;
        }
        Response::json(['status' => $sStatus], $iStatus);
    }

    public function removeIncidents(Request $Req, array $aParams): void
    {
        $sEndpoint = (string)($Req->json()['endpoint'] ?? '');
        if (!WebPush::allowedEndpoint($sEndpoint)) {
            Response::error('Invalid subscription', 400);
            return;
        }
        if (!IncidentAlerts::remove($sEndpoint)) {
            Response::json(['status' => 'unavailable'], 503);
            return;
        }
        Response::json(['status' => 'removed']);
    }

    public function saveUpdates(Request $Req, array $aParams): void
    {
        $aBody = $Req->json();
        $aSubscription = Push::subscription($aBody['subscription'] ?? null);
        if ($aSubscription === null) {
            Response::error('Invalid subscription', 400);
            return;
        }
        if (!Push::allowClient('save', Push::MAX_SAVES_PER_HOUR)) {
            Response::json(['status' => 'limit'], 429);
            return;
        }
        $sStatus = UpdateAlerts::save($aSubscription, Push::lang($aBody['lang'] ?? null));
        $iStatus = 200;
        if ($sStatus !== 'saved') {
            $iStatus = 503;
        }
        Response::json(['status' => $sStatus], $iStatus);
    }

    public function removeUpdates(Request $Req, array $aParams): void
    {
        $sEndpoint = (string)($Req->json()['endpoint'] ?? '');
        if (!WebPush::allowedEndpoint($sEndpoint)) {
            Response::error('Invalid subscription', 400);
            return;
        }
        if (!UpdateAlerts::remove($sEndpoint)) {
            Response::json(['status' => 'unavailable'], 503);
            return;
        }
        Response::json(['status' => 'removed']);
    }

    // Un id de parada o de viaje: el que publica cada operador, también con espacios, tildes, paréntesis o «|» («Av. San
    // Antonio (Sentido metro)» en Etxebarri, «62|25920969_T1|7_40_00» en Txik Txak). Solo se quitan los que no puede haber
    // en ninguno (de control, comillas dobles, «<», «>» y «\»): luego se busca en la base con parámetros.
    public static function validId(string $sId): bool
    {
        return $sId !== '' && strlen($sId) <= self::MAX_ID_LENGTH && preg_match('/^[^\p{C}\p{Zl}\p{Zp}"<>\\\\]+$/u', $sId) === 1;
    }
}
