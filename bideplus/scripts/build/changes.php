<?php
// Los cambios grandes de una red frente a su base anterior, para los avisos de la reconstrucción diaria: paradas que
// cambian de número o desaparecen, líneas que desaparecen o aparecen y una caída de viajes en los próximos días. Lo
// pequeño de cada día no se avisa. Lo usa build-database.php.

declare(strict_types=1);

namespace Build;

use DateTime;
use PDO;

class Changes
{
    // Desde cuántas paradas o líneas, o qué parte de las de la red, se avisa (en una red pequeña, una ya es mucho).
    private const MIN_STOPS = 10;
    private const MIN_LINES = 3;
    private const MIN_SHARE = 0.1;
    // Los días por delante en que se cuentan los viajes, cuánto tienen que caer para avisar y desde cuántos se mira.
    private const TRIP_DAYS = 7;
    private const TRIPS_DROP = 0.2;
    private const MIN_TRIPS = 50;
    // Las líneas que se nombran en el aviso.
    private const NAMED_LINES = 6;

    // Las frases del aviso de la red $sName («Irunbus+: …»), ninguna si no hay nada grande. $aStops es lo que devuelve
    // StopAliases::save().
    public static function notes(string $sName, PDO $Previous, PDO $Pdo, array $aStops, DateTime $From): array
    {
        $iStops = (int)$Previous->query('SELECT COUNT(*) FROM stops')->fetchColumn();
        $aNotes = [
            self::stopsNote($aStops['renumbered'], count($aStops['lost']), $iStops),
            self::linesNote($Previous, $Pdo),
            self::tripsNote(self::trips($Previous, $From), self::trips($Pdo, $From)),
        ];
        return array_map(fn(string $sNote) => $sName . ': ' . $sNote, array_values(array_filter($aNotes)));
    }

    // «52 paradas han cambiado de número; se han creado 52 redirecciones; 3 paradas desaparecen sin pareja».
    public static function stopsNote(int $iRenumbered, int $iLost, int $iTotal): string
    {
        $aParts = [];
        $bRenumbered = self::isBig($iRenumbered, $iTotal, self::MIN_STOPS);
        if ($bRenumbered) {
            $aParts[] = self::plural($iRenumbered, '{n} parada ha cambiado de número; se ha creado {n} redirección',
                '{n} paradas han cambiado de número; se han creado {n} redirecciones');
        }
        if ($iLost > 0 && ($bRenumbered || self::isBig($iLost, $iTotal, self::MIN_STOPS))) {
            $aParts[] = self::plural($iLost, '{n} parada desaparece sin pareja', '{n} paradas desaparecen sin pareja');
        }
        return implode('; ', $aParts);
    }

    // «desaparecen 2 líneas (L5, L6) y aparece 1 línea (L9)», por su código: no cuentan una variante que se va mientras
    // su línea sigue (Renfe publica una por recorrido) ni una línea que cambia de id o de código y la construcción
    // sigue (line_aliases).
    private static function linesNote(PDO $Previous, PDO $Pdo): string
    {
        $aOldLines = $Previous->query('SELECT id, code FROM lines')->fetchAll(PDO::FETCH_KEY_PAIR);
        $aNewLines = $Pdo->query('SELECT id, code FROM lines')->fetchAll(PDO::FETCH_KEY_PAIR);
        $aAliases = array_intersect_key($Pdo->query('SELECT old_id, line_id FROM line_aliases')->fetchAll(PDO::FETCH_KEY_PAIR), $aOldLines);
        $aOld = self::codeSet($aOldLines);
        $aGone = array_keys(array_diff_key(self::codeSet(array_diff_key($aOldLines, $aAliases)), self::codeSet($aNewLines)));
        $aAdded = array_keys(array_diff_key(self::codeSet(array_diff_key($aNewLines, array_flip($aAliases))), $aOld));
        $aParts = [];
        if (self::isBig(count($aGone), count($aOld), self::MIN_LINES)) {
            $aParts[] = self::plural(count($aGone), 'desaparece {n} línea', 'desaparecen {n} líneas') . self::codes($aGone);
        }
        if (self::isBig(count($aAdded), count($aOld), self::MIN_LINES)) {
            $aParts[] = self::plural(count($aAdded), 'aparece {n} línea', 'aparecen {n} líneas') . self::codes($aAdded);
        }
        return implode(' y ', $aParts);
    }

    // Los códigos de unas líneas (id => código), como claves.
    private static function codeSet(array $aLines): array
    {
        return array_flip(array_map('strval', $aLines));
    }

    // «un 25 % menos de viajes en los próximos 7 días que con la base anterior (1200 → 900)».
    public static function tripsNote(int $iBefore, int $iNow): string
    {
        if ($iBefore < self::MIN_TRIPS || $iNow >= $iBefore * (1 - self::TRIPS_DROP)) {
            return '';
        }
        $iDrop = (int)round(100 * ($iBefore - $iNow) / $iBefore);
        return sprintf('un %d %% menos de viajes en los próximos %d días que con la base anterior (%d → %d)', $iDrop, self::TRIP_DAYS, $iBefore, $iNow);
    }

    // Los viajes de los TRIP_DAYS días desde $From, como los cuenta la app.
    private static function trips(PDO $Db, DateTime $From): int
    {
        $iTrips = 0;
        $Day = clone $From;
        for ($i = 0; $i < self::TRIP_DAYS; $i++) {
            $iTrips += Calendars::journeysOn($Db, $Day);
            $Day->modify('+1 day');
        }
        return $iTrips;
    }

    private static function isBig(int $iCount, int $iTotal, int $iMinimum): bool
    {
        return $iCount >= $iMinimum || ($iCount > 0 && $iCount >= $iTotal * self::MIN_SHARE);
    }

    private static function plural(int $iCount, string $sOne, string $sMany): string
    {
        $sText = $sMany;
        if ($iCount === 1) {
            $sText = $sOne;
        }
        return str_replace('{n}', (string)$iCount, $sText);
    }

    // « (L5, L6)», con las NAMED_LINES primeras y «…» si hay más.
    private static function codes(array $aCodes): string
    {
        $aCodes = array_map('strval', $aCodes);
        sort($aCodes, SORT_NATURAL);
        $sMore = '';
        if (count($aCodes) > self::NAMED_LINES) {
            $sMore = '…';
        }
        return ' (' . implode(', ', array_slice($aCodes, 0, self::NAMED_LINES)) . $sMore . ')';
    }
}
