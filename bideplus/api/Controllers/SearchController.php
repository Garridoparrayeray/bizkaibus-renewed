<?php

namespace Controllers;

use Core\Config;
use Core\Database;
use Core\Request;
use Core\Response;
use Models\LineModel;
use Models\Stop;

// Buscador (/api/search?q=): paradas y líneas. En las redes con stop_hints, cada parada dice hacia dónde van sus
// autobuses, para distinguir las dos aceras: 'towards' trae los destinos y el navegador los escribe en su idioma
// («hacia Gernika», «Gernika aldera»). 'hint' es la misma frase en castellano, para las versiones guardadas de la app.
class SearchController
{

    public function search(Request $Req): void
    {
        $sQ = trim((string)$Req->query('q', ''));
        if (mb_strlen($sQ) < 2) {
            Response::json(['stops' => [], 'lines' => []]);
            return;
        }

        $Pdo = Database::connection();
        $StopModel = new Stop($Pdo);
        $aStops = $StopModel->search($sQ, 60);
        $aLines = (new LineModel($Pdo))->search($sQ, 30);

        if (Config::feature('stop_hints')) {
            $aStops = $this->addDirectionHints($StopModel, $aStops);
        } else {
            foreach ($aStops as &$aStop) {
                $aStop['hint'] = null;
                $aStop['towards'] = null;
            }
        }

        Response::json(['stops' => $aStops, 'lines' => $aLines]);
    }

    private function addDirectionHints(Stop $StopModel, array $aStops): array
    {
        $bFromLastStop = (bool)Config::feature('headsign_from_last_stop');
        $aHeadsigns = $StopModel->headsignsForMany(array_column($aStops, 'id'), 2, $bFromLastStop);
        foreach ($aStops as &$aStop) {
            // Sin recorridos que salgan de ella, la parada solo es final de línea.
            $aStop['hint'] = 'final de línea';
            $aStop['towards'] = null;
            if (isset($aHeadsigns[$aStop['id']])) {
                $aStop['towards'] = implode(', ', $aHeadsigns[$aStop['id']]);
                $aStop['hint'] = 'hacia ' . $aStop['towards'];
            }
        }
        return $aStops;
    }
}
