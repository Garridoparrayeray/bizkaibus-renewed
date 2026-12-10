<?php

namespace Core;

// Colores #RRGGBB: su luminancia y su contraste con el blanco (WCAG), para que el texto blanco se lea encima.
class Color
{
    // El mínimo para texto grande (WCAG AA): el de los nombres sobre las fichas de las redes y las comarcas.
    public const MIN_CONTRAST = 3.0;
    private const WEIGHTS = [0.2126, 0.7152, 0.0722];

    // Luminancia relativa: 0 el negro, 1 el blanco.
    public static function luminance(string $sHex): float
    {
        $dTotal = 0.0;
        foreach (self::WEIGHTS as $iIndex => $dWeight) {
            $dChannel = hexdec(substr($sHex, 1 + $iIndex * 2, 2)) / 255;
            if ($dChannel <= 0.03928) {
                $dChannel = $dChannel / 12.92;
            } else {
                $dChannel = (($dChannel + 0.055) / 1.055) ** 2.4;
            }
            $dTotal += $dWeight * $dChannel;
        }
        return $dTotal;
    }

    public static function contrastWithWhite(string $sHex): float
    {
        return 1.05 / (self::luminance($sHex) + 0.05);
    }
}
