<?php

declare(strict_types=1);

// El informe que comparten las pruebas de PHP: $Section abre un apartado, $Expect dice si cada comprobación está bien
// (con el detalle solo si falla) y $Finish cierra con el resumen y el código de salida.

$aFailures = [];
$Expect = function (string $sCheck, bool $bOk, string $sDetail = '') use (&$aFailures): void {
    if ($bOk) {
        echo 'OK  ' . $sCheck . "\n";
        return;
    }
    $aFailures[] = $sCheck;
    if ($sDetail !== '') {
        $sDetail = '  [' . $sDetail . ']';
    }
    echo 'MAL ' . $sCheck . $sDetail . "\n";
};
$Section = function (string $sTitle): void {
    echo "\n== " . $sTitle . "\n";
};
$Finish = function (string $sName) use (&$aFailures): void {
    if (!empty($aFailures)) {
        echo "\nRESULTADO " . $sName . ": FALLA -> " . implode('; ', $aFailures) . "\n";
        exit(1);
    }
    echo "\nRESULTADO " . $sName . ": OK\n";
    exit(0);
};
