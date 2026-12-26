<?php

namespace Core;

// Caché en archivos temporales para las fuentes externas (incidencias, directo). Si la fuente falla, devuelve lo
// último bueno y no vuelve a intentarlo hasta pasado un minuto.
class Cache
{
    private const FAILURE_RETRY_SECONDS = 60;
    // Un feed en directo que responde sin ningún vehículo (Lurraldebus y Bilbobus pasan días así) se vuelve a pedir
    // pasado este tiempo, no en cada petición ni en cada minuto del cron. Un fallo no cuenta: se reintenta al minuto.
    private const EMPTY_FEED_RETRY_SECONDS = 600;
    // Las veces que en esta petición una fuente ha fallado sin copia anterior y se ha devuelto [] (que no quiere decir
    // «no hay datos»): Response guarda esa respuesta en la CDN como mucho lo que el directo, y los avisos de
    // incidencias no lo toman por «sin incidencias».
    public static int $iEmptyFailures = 0;

    // Como remember(), para un feed en directo: una respuesta vacía se guarda EMPTY_FEED_RETRY_SECONDS.
    public static function rememberFeed(string $sKey, int $iTtlSeconds, callable $Producer): mixed
    {
        return self::remember($sKey, $iTtlSeconds, $Producer, self::EMPTY_FEED_RETRY_SECONDS);
    }

    // Al caducar, solo una petición pide la fuente: las demás se quedan con la copia anterior y, si aún no hay ninguna,
    // esperan a la que la está pidiendo. Así, con mucha gente, el operador recibe una petición y no decenas a la vez.
    public static function remember(string $sKey, int $iTtlSeconds, callable $Producer, int $iEmptyTtlSeconds = 0): mixed
    {
        $sFile = self::file($sKey);
        $aCached = self::fresh($sFile, $iTtlSeconds, $iEmptyTtlSeconds);
        if ($aCached !== null) {
            return $aCached;
        }

        $Lock = @fopen($sFile . '.lock', 'c');
        if ($Lock !== false) {
            $iMode = LOCK_EX;
            if (is_file($sFile)) {
                $iMode = LOCK_EX | LOCK_NB;
            }
            if (!flock($Lock, $iMode)) {
                fclose($Lock);
                return self::stale($sFile);
            }
        }
        try {
            clearstatcache(true, $sFile);
            $aCached = self::fresh($sFile, $iTtlSeconds, $iEmptyTtlSeconds);
            if ($aCached !== null) {
                return $aCached;
            }
            return self::produce($sFile, $Producer);
        } finally {
            if ($Lock !== false) {
                flock($Lock, LOCK_UN);
                fclose($Lock);
            }
        }
    }

    // Lo último guardado con esa clave, aunque haya caducado; null si no hay nada.
    public static function last(string $sKey): mixed
    {
        return self::read(self::file($sKey));
    }

    private static function file(string $sKey): string
    {
        return sys_get_temp_dir() . '/bizkaibusplus_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $sKey) . '.json';
    }

    // A un temporal y luego en su sitio: quien lee a la vez ve el archivo de antes o el nuevo, nunca uno a medias.
    public static function writeJson(string $sFile, mixed $Value): void
    {
        $sJson = json_encode($Value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sTemp = $sFile . '.' . getmypid() . '.tmp';
        if ($sJson !== false && file_put_contents($sTemp, $sJson) !== false) {
            rename($sTemp, $sFile);
        }
    }

    // Lo guardado si aún vale: hasta su tiempo o, si la fuente vino vacía, hasta el tiempo de vacío.
    private static function fresh(string $sFile, int $iTtlSeconds, int $iEmptyTtlSeconds): mixed
    {
        if (!is_file($sFile)) {
            return null;
        }
        $iAge = time() - filemtime($sFile);
        if ($iAge >= max($iTtlSeconds, $iEmptyTtlSeconds)) {
            return null;
        }
        $aCached = self::read($sFile);
        if ($aCached !== null && ($iAge < $iTtlSeconds || $aCached === [])) {
            return $aCached;
        }
        return null;
    }

    // Pide la fuente salvo si ha fallado hace menos de un minuto; si falla, sale la copia anterior.
    private static function produce(string $sFile, callable $Producer): mixed
    {
        $sFailureMarker = $sFile . '.fail';
        $bRecentFailure = is_file($sFailureMarker) && (time() - filemtime($sFailureMarker)) < self::FAILURE_RETRY_SECONDS;
        if (!$bRecentFailure) {
            try {
                $aValue = $Producer();
                self::writeJson($sFile, $aValue);
                @unlink($sFailureMarker);
                return $aValue;
            } catch (\Throwable $Ex) {
                touch($sFailureMarker);
            }
        }
        return self::stale($sFile);
    }

    // La copia anterior aunque haya caducado; sin ella, [] contado como fallo.
    private static function stale(string $sFile): mixed
    {
        $aStale = self::read($sFile);
        if ($aStale !== null) {
            return $aStale;
        }
        self::$iEmptyFailures++;
        return [];
    }

    private static function read(string $sFile): mixed
    {
        if (!is_file($sFile)) {
            return null;
        }
        return json_decode((string)file_get_contents($sFile), true);
    }
}
