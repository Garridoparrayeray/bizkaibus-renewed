<?php

namespace Services;

// El billete sencillo de cada red (fares en su ficha): lo que se comprueba de la ficha, lo que enseña Info y lo que el
// planificador del navegador necesita para poner precio a cada tramo (js/route/fares.js).
class Fares
{
    public const KINDS = ['flat', 'zones', 'od', 'none'];
    // Lo que puede decir una fila de la tabla de Info además de su precio (claves bide.fares.<label>).
    public const LABELS = ['night', 'airport'];
    public const MAX_ZONES = 5;
    // Lo que va a js/networks.js: sin la fuente, la fecha ni la nota, que solo son para quien mantiene la ficha.
    private const BROWSER_KEYS = ['kind', 'gtfs', 'price', 'lines', 'transfer_minutes', 'through_ticket', 'cards'];
    private const PRICE_PATTERN = '/^\d+\.\d\d$/';
    private const DATE_PATTERN = '/^\d{4}-\d\d-\d\d$/';

    // Lo que está mal en el bloque fares de una ficha (vacío si nada): un tipo conocido, precios con dos decimales y
    // todos en prices, fuente https (o null sin precio), fecha y nota. Sin precio (none), solo enlace y nota.
    public static function problems(array|null $aFares): array
    {
        if ($aFares === null) {
            return ['falta fares'];
        }
        $aProblems = [];
        $sKind = $aFares['kind'] ?? '';
        if (!in_array($sKind, self::KINDS, true)) {
            $aProblems[] = 'kind desconocido: ' . $sKind;
        }
        $sSource = $aFares['source'] ?? null;
        if ($sSource !== null && !str_starts_with($sSource, 'https://')) {
            $aProblems[] = 'source no es https';
        }
        if (!is_string($aFares['note'] ?? null) || !preg_match(self::DATE_PATTERN, (string)($aFares['checked'] ?? ''))) {
            $aProblems[] = 'falta checked o note';
        }
        if ($sKind === 'none') {
            return $aProblems;
        }
        return array_merge($aProblems, self::priceProblems($aFares));
    }

    private static function priceProblems(array $aFares): array
    {
        $aProblems = [];
        $aPrices = $aFares['prices'] ?? [];
        if ($aPrices === [] || ($aFares['source'] ?? null) === null || !is_bool($aFares['gtfs'] ?? null)) {
            $aProblems[] = 'con precio hacen falta prices, source y gtfs';
        }
        $aUsed = array_merge(array_column($aFares['table'] ?? [], 'price'), array_filter($aFares['lines'] ?? []),
            array_values($aFares['gtfs_before'] ?? []));
        if (isset($aFares['price'])) {
            $aUsed[] = $aFares['price'];
        }
        foreach (array_merge($aPrices, $aUsed) as $Price) {
            if (!is_string($Price) || !preg_match(self::PRICE_PATTERN, $Price)) {
                $aProblems[] = 'precio sin dos decimales: ' . json_encode($Price);
            }
        }
        $aOutside = array_diff($aUsed, $aPrices);
        if ($aOutside !== []) {
            $aProblems[] = 'precios que no están en prices: ' . implode(', ', $aOutside);
        }
        if (($aFares['kind'] === 'flat') !== isset($aFares['price'])) {
            $aProblems[] = 'price va solo con kind flat';
        }
        foreach ($aFares['table'] ?? [] as $aRow) {
            $iZones = $aRow['zones'] ?? 0;
            if (!in_array($aRow['label'] ?? null, self::LABELS, true) && ($iZones < 1 || $iZones > self::MAX_ZONES)) {
                $aProblems[] = 'fila de table sin label conocido ni zones: ' . json_encode($aRow);
            }
        }
        return $aProblems;
    }

    // «1,95 €», como en las webs de los operadores (el navegador lo pone en el formato de cada idioma).
    public static function money(string $sPrice): string
    {
        return str_replace('.', ',', $sPrice) . ' €';
    }

    // Las filas de Tarifas en Info, cada una [clave de su texto, precios]: el billete sencillo y las de table (las de
    // zonas, tras la que lo explica, sin precio); sin table ni precio único, de cuánto a cuánto. Sin precio, ninguna.
    public static function rows(array $aFares): array
    {
        if (($aFares['kind'] ?? 'none') === 'none') {
            return [];
        }
        $aRows = [];
        if (isset($aFares['price'])) {
            $aRows[] = ['bide.fares.single', [$aFares['price']]];
        }
        foreach ($aFares['table'] ?? [] as $aRow) {
            if (isset($aRow['zones']) && $aRow['zones'] === 1) {
                $aRows[] = ['bide.fares.byZones', []];
            }
            $sKey = 'bide.fares.' . ($aRow['label'] ?? 'zones.' . ($aRow['zones'] ?? 0));
            $aRows[] = [$sKey, [$aRow['price']]];
        }
        if ($aRows === []) {
            $aPrices = $aFares['prices'];
            usort($aPrices, fn($sA, $sB) => (float)$sA <=> (float)$sB);
            $aRows[] = ['bide.fares.range', [reset($aPrices), end($aPrices)]];
        }
        return $aRows;
    }

    public static function browser(array $aFares): array
    {
        return array_intersect_key($aFares, array_flip(self::BROWSER_KEYS));
    }
}
