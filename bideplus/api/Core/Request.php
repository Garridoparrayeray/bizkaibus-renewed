<?php

namespace Core;

// La petición: método, ruta (sin /api), parámetros, cabeceras y el cuerpo JSON de los POST.
class Request
{
    public string $sMethod;
    public string $sPath;
    public array $aQuery;
    private array|null $aJsonBody = null;

    public function __construct()
    {
        $this->sMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (isset($_GET['path'])) {
            $sPath = $_GET['path'];
            unset($_GET['path']);
        } else {
            // Sin parse_url: confunde «/lines/tolosaldea:4/…» con un host y un puerto.
            $sPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?#');
            if (!$sPath) {
                $sPath = '/';
            }
            $sPath = preg_replace('#^/api#', '', $sPath);
        }
        $this->sPath = '/' . ltrim($sPath, '/');
        $this->aQuery = $_GET;
    }

    public function query(string $sKey, string|null $sDefault = null): string|null
    {
        return $this->aQuery[$sKey] ?? $sDefault;
    }

    public function queryInt(string $sKey, int|null $iDefault = null): int|null
    {
        if (!isset($this->aQuery[$sKey]) || $this->aQuery[$sKey] === '') {
            return $iDefault;
        }
        return (int)$this->aQuery[$sKey];
    }

    public function json(): array
    {
        if ($this->aJsonBody === null) {
            $aDecoded = json_decode((string)file_get_contents('php://input'), true);
            $this->aJsonBody = [];
            if (is_array($aDecoded)) {
                $this->aJsonBody = $aDecoded;
            }
        }
        return $this->aJsonBody;
    }

    // La IP de quien llama: la que pone el proxy delante (Vercel, o Cloudflare en casa, que nginx deja en REMOTE_ADDR).
    public static function clientAddress(): string
    {
        $sForwarded = trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))[0]);
        foreach ([(string)($_SERVER['HTTP_X_REAL_IP'] ?? ''), $sForwarded, (string)($_SERVER['REMOTE_ADDR'] ?? '')] as $sAddress) {
            if ($sAddress !== '') {
                return $sAddress;
            }
        }
        return 'desconocido';
    }

    // La conexión de quien llama: su IPv4 o, en IPv6, el prefijo /64. Una sola conexión tiene un /64 entero y con cambiar
    // el final de la dirección se saltaba cualquier límite (y contaba como otra persona).
    public static function clientNetwork(): string
    {
        $sAddress = self::clientAddress();
        $sPacked = @inet_pton($sAddress);
        if ($sPacked === false || strlen($sPacked) === 4) {
            return $sAddress;
        }
        // Una IPv4 escrita como IPv6 (::ffff:192.0.2.1).
        if (str_starts_with($sPacked, str_repeat("\0", 10) . "\xff\xff")) {
            return (string)inet_ntop(substr($sPacked, 12));
        }
        return inet_ntop(substr($sPacked, 0, 8) . str_repeat("\0", 8)) . '/64';
    }

    public function header(string $sName): string|null
    {
        $sValue = $_SERVER['HTTP_' . strtoupper(str_replace('-', '_', $sName))] ?? null;
        if ($sValue === null) {
            return null;
        }
        return (string)$sValue;
    }
}
