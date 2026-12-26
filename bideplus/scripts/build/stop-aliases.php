<?php
// Paradas que el operador ha renumerado: el id viejo (favoritos, enlaces, buscadores) lleva a la parada de ahora. Lo
// usa build-database.php, que compara la base nueva con la de ayer; lo que esa comparación ya no ve (un cambio de
// antes) se siembra a mano en scripts/stop-aliases/<red>.json, con scripts/seed-stop-aliases.php. Las que encuentra se
// apuntan además en scripts/stop-aliases/learned/<red>.json, que sube la reconstrucción: así no se pierden si un día
// falta la base de ayer o la parada de destino.

declare(strict_types=1);

namespace Build;

use Models\Stop;
use PDO;
use RuntimeException;

require_once __DIR__ . '/../../api/Models/Stop.php';

class StopAliases
{
    // Hasta dónde puede estar la parada nueva que se llama igual que la que desaparece; con otro nombre, solo vale una
    // que esté prácticamente en el mismo sitio.
    public const SAME_NAME_METERS = 50.0;
    public const OTHER_NAME_METERS = 10.0;
    private const METERS_PER_DEGREE = 111320;
    private const SEEDS_DIR = __DIR__ . '/../stop-aliases';
    public const LEARNED_DIR = self::SEEDS_DIR . '/learned';

    // Las equivalencias de la base nueva: las paradas de ayer que hoy no están y tienen pareja, las apuntadas y las de ayer
    // con su destino al día, y las sembradas (que mandan). Devuelve las renumeradas hoy, las que se van sin pareja, el
    // total de la base y todas las que hay que apuntar ('known': también las que hoy no llevan a ninguna parada).
    public static function save(PDO $Pdo, PDO|null $Previous, array $aSeeds, array $aLearned = []): array
    {
        $aMatched = [];
        $aLost = [];
        $aCarried = [];
        if ($Previous !== null) {
            [$aMatched, $aLost] = self::compare($Previous, $Pdo);
            $aCarried = self::aliases($Previous);
        }
        $aKnown = $aMatched + $aLearned + $aCarried;
        $aAliases = self::resolved(self::stops($Pdo), $aSeeds + $aKnown);
        $Insert = $Pdo->prepare('INSERT INTO stop_aliases (old_id, stop_id) VALUES (?, ?)');
        foreach ($aAliases as $sOldId => $sStopId) {
            $Insert->execute([(string)$sOldId, $sStopId]);
        }
        return ['renumbered' => count($aMatched), 'lost' => $aLost, 'aliases' => count($aAliases), 'known' => array_diff_key($aKnown, $aSeeds)];
    }

    // Apunta las equivalencias de una red en su fichero, si han cambiado.
    public static function remember(string $sNetwork, array $aKnown, string $sDir = self::LEARNED_DIR): void
    {
        $aKnown = array_map('strval', $aKnown);
        ksort($aKnown, SORT_NATURAL);
        $aBefore = self::seeds($sNetwork, $sDir);
        ksort($aBefore, SORT_NATURAL);
        if ($aKnown === $aBefore) {
            return;
        }
        if (!is_dir($sDir)) {
            mkdir($sDir, 0775, true);
        }
        $iFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_FORCE_OBJECT;
        file_put_contents($sDir . '/' . $sNetwork . '.json', json_encode(['stops' => $aKnown], $iFlags) . "\n");
    }

    // Las paradas de $Previous que no están en $Pdo: [las renumeradas (vieja => nueva), las que se van sin pareja].
    public static function compare(PDO $Previous, PDO $Pdo): array
    {
        $aOld = self::stops($Previous);
        $aNew = self::stops($Pdo);
        $aMatched = self::match($aOld, $aNew);
        $aLost = array_diff_key($aOld, $aNew, $aMatched);
        return [$aMatched, array_map('strval', array_keys($aLost))];
    }

    // Las paradas de $aOld que no están en $aNew, cada una con una de las que aparecen (ids que no estaban): la más
    // cercana que se llama igual a SAME_NAME_METERS o, si no hay, la que esté a OTHER_NAME_METERS. Cada parada nueva
    // con una sola vieja, y las parejas más claras primero.
    public static function match(array $aOld, array $aNew): array
    {
        $aAppeared = array_diff_key($aNew, $aOld);
        $aPairs = [];
        foreach (array_diff_key($aOld, $aNew) as $sOldId => $aStop) {
            foreach ($aAppeared as $sNewId => $aOther) {
                $aPair = self::pair($aStop, $aOther);
                if ($aPair !== null) {
                    $aPairs[] = [...$aPair, (string)$sOldId, (string)$sNewId];
                }
            }
        }
        sort($aPairs);
        $aMatched = [];
        $aTaken = [];
        foreach ($aPairs as [, , $sOldId, $sNewId]) {
            if (!isset($aMatched[$sOldId]) && !isset($aTaken[$sNewId])) {
                $aMatched[$sOldId] = $sNewId;
                $aTaken[$sNewId] = true;
            }
        }
        return $aMatched;
    }

    // Las parejas sembradas o apuntadas para una red ({"stops": {"viejo": "nuevo"}}), o ninguna si no tiene fichero. Un
    // fichero que no se entiende hace fallar la construcción: mejor que perder sin avisar las equivalencias que guarda.
    public static function seeds(string $sNetwork, string $sDir = self::SEEDS_DIR): array
    {
        $sPath = $sDir . '/' . $sNetwork . '.json';
        if (!is_file($sPath)) {
            return [];
        }
        $aSeed = json_decode((string)file_get_contents($sPath), true);
        if (!is_array($aSeed) || !is_array($aSeed['stops'] ?? null)) {
            throw new RuntimeException($sPath . ': no es {"stops": {"viejo": "nuevo"}}');
        }
        return array_map('strval', $aSeed['stops']);
    }

    // [0 si se llaman igual o 1 si no, metros] si $aNew puede ser $aOld renumerada; si no, null. Un andén solo va con el
    // andén del mismo nombre y número: los de una estación están a pocos metros unos de otros.
    private static function pair(array $aOld, array $aNew): array|null
    {
        $bFar = abs($aOld['lat'] - $aNew['lat']) * self::METERS_PER_DEGREE > self::SAME_NAME_METERS;
        if ($bFar || $aOld['platform'] !== $aNew['platform']) {
            return null;
        }
        $dMeters = Stop::distanceMeters($aOld['lat'], $aOld['lon'], $aNew['lat'], $aNew['lon']);
        if ($aOld['name'] === $aNew['name'] && $dMeters <= self::SAME_NAME_METERS) {
            return [0, $dMeters];
        }
        if ($aOld['platform'] === null && $dMeters <= self::OTHER_NAME_METERS) {
            return [1, $dMeters];
        }
        return null;
    }

    // Cada id viejo que no es una parada de hoy, con la de hoy a la que lleva siguiendo la cadena (una equivalencia de
    // ayer cuyo destino se ha renumerado hoy). Sin destino que exista hoy, fuera.
    private static function resolved(array $aStops, array $aAll): array
    {
        $aResolved = [];
        foreach ($aAll as $sOldId => $sTarget) {
            $sStopId = self::target((string)$sTarget, $aAll, $aStops);
            if (!isset($aStops[$sOldId]) && $sStopId !== null && $sStopId !== (string)$sOldId) {
                $aResolved[(string)$sOldId] = $sStopId;
            }
        }
        return $aResolved;
    }

    private static function target(string $sId, array $aAll, array $aStops): string|null
    {
        $aSeen = [];
        while (!isset($aStops[$sId])) {
            if (isset($aSeen[$sId]) || !isset($aAll[$sId])) {
                return null;
            }
            $aSeen[$sId] = true;
            $sId = (string)$aAll[$sId];
        }
        return $sId;
    }

    // Las equivalencias de una base (las de antes de stop_aliases no tienen la tabla).
    private static function aliases(PDO $Db): array
    {
        if (!$Db->query("SELECT 1 FROM sqlite_master WHERE name = 'stop_aliases'")->fetchColumn()) {
            return [];
        }
        return array_map('strval', $Db->query('SELECT old_id, stop_id FROM stop_aliases')->fetchAll(PDO::FETCH_KEY_PAIR));
    }

    // Cada parada de la base: su nombre sin tildes ni signos, dónde está y, si es un andén, su número ('' sin él).
    private static function stops(PDO $Db): array
    {
        $aStops = [];
        $aRows = $Db->query('SELECT id, name_normalized, lat, lon, station_id, platform_label FROM stops ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($aRows as $aRow) {
            $sPlatform = null;
            if ($aRow['station_id'] !== null) {
                $sPlatform = (string)$aRow['platform_label'];
            }
            $aStops[(string)$aRow['id']] = [
                'name' => trim((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', (string)$aRow['name_normalized'])),
                'lat' => (float)$aRow['lat'],
                'lon' => (float)$aRow['lon'],
                'platform' => $sPlatform,
            ];
        }
        return $aStops;
    }
}
