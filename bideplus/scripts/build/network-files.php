<?php

namespace Build;

use Core\Networks;
use Generator;

// Lo que comparten build-network-map.php y build-offline-data.php: un JSON por red, de las que tienen base, en una
// carpeta que se puede cambiar con --out=….
class NetworkFiles
{
    public static function folder(array $aArgs, string $sDefault): string
    {
        $sFolder = $sDefault;
        foreach ($aArgs as $sArg) {
            if (str_starts_with($sArg, '--out=')) {
                $sFolder = substr($sArg, 6);
            }
        }
        if (!is_dir($sFolder)) {
            mkdir($sFolder, 0775, true);
        }
        return $sFolder;
    }

    // Las redes que tienen la base hecha (red => ficha); las demás se dicen y se saltan.
    public static function networks(): Generator
    {
        foreach (Networks::all() as $sSlug => $aNetwork) {
            if (!is_file($aNetwork['db_path'])) {
                fwrite(STDERR, "  $sSlug: sin base de datos, se omite\n");
                continue;
            }
            yield $sSlug => $aNetwork;
        }
    }

    // Escribe el JSON de una red y dice cuánto ocupa.
    public static function write(string $sFolder, string $sSlug, array $aData): int
    {
        $sJson = json_encode($aData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents("$sFolder/$sSlug.json", $sJson);
        return \strlen($sJson);
    }
}
