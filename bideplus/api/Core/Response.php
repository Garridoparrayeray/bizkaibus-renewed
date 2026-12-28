<?php

namespace Core;

// Respuestas JSON, con caché pública en Vercel para las rutas que la piden (Router::get con segundos).
class Response
{
    public static int $iCacheSeconds = 0;

    public static function json(mixed $aData, int $iStatus = 200): void
    {
        http_response_code($iStatus);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: ' . self::cacheControl($iStatus));
        if (self::$iCacheSeconds === CacheSeconds::LIVE) {
            header('X-Bide-Refresh: ' . Busy::live()['refresh']);
        }
        // Los nombres en mayúsculas del operador salen en formato título (features.title_case_names de la ficha).
        $aData = DisplayName::inData($aData, Config::current());
        echo json_encode($aData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    // Una respuesta hecha con una fuente caída y sin copia anterior (Cache) se guarda en el CDN como mucho lo que el
    // directo: ni se da vacía horas ni, mientras dure la caída, llega cada petición al servidor.
    public static function cacheControl(int $iStatus): string
    {
        if ($iStatus !== 200 || self::$iCacheSeconds <= 0) {
            return 'no-store';
        }
        $iSeconds = self::$iCacheSeconds;
        if ($iSeconds === CacheSeconds::LIVE) {
            $aLive = Busy::live();
            return self::publicFor($aLive['fresh'], $aLive['stale']);
        }
        if (Cache::$iEmptyFailures > 0) {
            $iSeconds = min($iSeconds, CacheSeconds::LIVE);
        }
        return self::publicFor($iSeconds, $iSeconds * 2);
    }

    private static function publicFor(int $iFresh, int $iStale): string
    {
        return 'public, max-age=0, s-maxage=' . $iFresh . ', stale-while-revalidate=' . $iStale;
    }

    public static function error(string $sMessage, int $iStatus = 400): void
    {
        self::json(['error' => $sMessage], $iStatus);
    }
}
