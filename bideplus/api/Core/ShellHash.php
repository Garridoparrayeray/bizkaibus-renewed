<?php

namespace Core;

// La huella de la versión de la app (scripts/stamp-sw.php la deja en Config/shell-hash.php al desplegar; en local no
// está), en la cabecera X-Bide-Shell. Con ella sw.js sabe si lo que llega es de otra versión que la que tiene guardada.
final class ShellHash
{
    private const FILE = __DIR__ . '/../Config/shell-hash.php';

    public static function send(): void
    {
        if (!is_file(self::FILE)) {
            return;
        }
        $sHash = (string)require self::FILE;
        if ($sHash !== '') {
            header('X-Bide-Shell: ' . $sHash);
        }
    }
}
