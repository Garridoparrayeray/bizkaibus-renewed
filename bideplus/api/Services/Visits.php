<?php

namespace Services;

use Core\Store;

// Recuento de usuarios únicos de Bide+, por día y por mes, sin cookies y sin guardar nada de nadie. Cada visita suma a
// dos HyperLogLog del almacén (PFADD) una huella de la IP y el navegador con una sal del mes; un HyperLogLog solo
// guarda unos contadores de los que sale cuántas huellas distintas ha visto (con un error de un 1 %), no las huellas,
// así que de él no se puede sacar quién ha entrado. No se cuentan los robots ni quien pide no rastrear (DNT o GPC).
final class Visits
{
    private const KEY_PREFIX = 'bide:visitas:';
    // 13 meses, como el resto de estadísticas del aviso legal.
    private const KEEP_SECONDS = 400 * 86400;
    private const DAYS = 30;
    private const MONTHS = 13;
    private const BOT_AGENTS = '/bot|crawl|spider|slurp|headless|lighthouse|preview|monitor|uptime|curl|wget|python|java\/|go-http|httpclient|okhttp/i';

    // Apunta una visita. True si cuenta, false si no se cuenta (robot o no rastrear) y null si el almacén falla.
    public static function record(string $sAddress, string $sAgent, bool $bDoNotTrack, int $iNow): bool|null
    {
        if ($bDoNotTrack || trim($sAgent) === '' || preg_match(self::BOT_AGENTS, $sAgent)) {
            return false;
        }
        $Local = self::madrid($iNow);
        $sDay = self::dayKey($Local->format('Y-m-d'));
        $sMonth = self::monthKey($Local->format('Y-m'));
        $sPrint = hash('sha256', self::salt($Local->format('Y-m')) . '|' . $sAddress . '|' . $sAgent);
        $aResult = Store::pipeline([
            ['PFADD', $sDay, $sPrint],
            ['EXPIRE', $sDay, (string)self::KEEP_SECONDS],
            ['PFADD', $sMonth, $sPrint],
            ['EXPIRE', $sMonth, (string)self::KEEP_SECONDS],
        ]);
        if ($aResult === null || $aResult[0] === null) {
            return null;
        }
        return true;
    }

    // Usuarios únicos de los últimos 30 días y de los últimos 13 meses (el de hoy y el de este mes, aún a medias), o
    // null si no hay almacén.
    public static function summary(int $iNow): array|null
    {
        $Today = self::madrid($iNow);
        $aDays = [];
        for ($i = 0; $i < self::DAYS; $i++) {
            $aDays[] = (clone $Today)->modify('-' . $i . ' days')->format('Y-m-d');
        }
        $aMonths = [];
        $FirstOfMonth = (clone $Today)->modify('first day of this month');
        for ($i = 0; $i < self::MONTHS; $i++) {
            $aMonths[] = (clone $FirstOfMonth)->modify('-' . $i . ' months')->format('Y-m');
        }
        $aCommands = array_merge(
            array_map(fn(string $sDay) => ['PFCOUNT', self::dayKey($sDay)], $aDays),
            array_map(fn(string $sMonth) => ['PFCOUNT', self::monthKey($sMonth)], $aMonths)
        );
        $aResult = Store::pipeline($aCommands);
        if ($aResult === null) {
            return null;
        }
        $aOut = ['days' => [], 'months' => []];
        foreach ($aDays as $iIndex => $sDay) {
            $aOut['days'][] = ['date' => $sDay, 'users' => (int)($aResult[$iIndex] ?? 0)];
        }
        foreach ($aMonths as $iIndex => $sMonth) {
            $aOut['months'][] = ['month' => $sMonth, 'users' => (int)($aResult[self::DAYS + $iIndex] ?? 0)];
        }
        return $aOut;
    }

    private static function madrid(int $iNow): \DateTime
    {
        return (new \DateTime('@' . $iNow))->setTimezone(new \DateTimeZone('Europe/Madrid'));
    }

    private static function dayKey(string $sDay): string
    {
        return self::KEY_PREFIX . 'dia:' . $sDay;
    }

    private static function monthKey(string $sMonth): string
    {
        return self::KEY_PREFIX . 'mes:' . $sMonth;
    }

    // La sal cambia cada mes y sale de un secreto del servidor: la misma persona da la misma huella todo el mes (si
    // no, contaría varias veces en el mes) y la huella de un mes no sirve para el siguiente.
    private static function salt(string $sMonth): string
    {
        return hash_hmac('sha256', 'visitas|' . $sMonth, (string)(Store::env('BIDE_CRON_SECRET') ?? 'bideplus'));
    }
}
