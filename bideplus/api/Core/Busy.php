<?php

namespace Core;

// Con mucha gente a la vez en el servidor de casa, el directo da menos trabajo: la app lo pide la mitad de veces
// (cabecera X-Bide-Refresh, que lee js/api.js) y cada respuesta se reparte más tiempo. BIDE_BUSY_LOAD (nginx/php.conf
// de casa) lleva la carga del último minuto con la que hay mucha gente y con la que está lleno: «4 10». Sin ella,
// nunca.
final class Busy
{
    // Por nivel: cuántas veces más despacio pide la app, y los segundos que vale la respuesta y los que después vale
    // aún mientras llega la nueva. Lleno, quien vuelve a pedir recibe al momento la última copia (la guarda nginx).
    private const LEVELS = [
        ['refresh' => 1, 'fresh' => CacheSeconds::LIVE, 'stale' => 2 * CacheSeconds::LIVE],
        ['refresh' => 2, 'fresh' => 20, 'stale' => 20],
        ['refresh' => 2, 'fresh' => 20, 'stale' => 100],
    ];

    private static int|null $iLevel = null;

    public static function live(): array
    {
        if (self::$iLevel === null) {
            $aLoad = sys_getloadavg();
            $dLoad = 0.0;
            if ($aLoad !== false) {
                $dLoad = $aLoad[0];
            }
            self::$iLevel = self::level((string)($_SERVER['BIDE_BUSY_LOAD'] ?? ''), $dLoad);
        }
        return self::LEVELS[self::$iLevel];
    }

    public static function level(string $sLimits, float $dLoad): int
    {
        if (!preg_match('/^(\d+(?:\.\d+)?) (\d+(?:\.\d+)?)$/', $sLimits, $aM)) {
            return 0;
        }
        if ($dLoad >= (float)$aM[2]) {
            return 2;
        }
        if ($dLoad >= (float)$aM[1]) {
            return 1;
        }
        return 0;
    }
}
