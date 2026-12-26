<?php

// Copias entre el Redis de casa (por SRH, que habla la API de Upstash) y Upstash, para la fase 2 (README.md). Se lanza
// con «docker compose run --rm almacen <orden>»:
//   copiar    Upstash → casa: al pasar a Redis en casa, y al volver a casa tras unos días sirviendo Vercel. Suma lo que
//             falte y no pisa lo que casa ya tenga.
//   reserva   casa → Upstash, cada 10 minutos (bideplus-reserva.timer): solo lo que ha cambiado de las suscripciones,
//             para que Vercel, la reserva, las tenga si hubiera que volver a él. Sin cambios no gasta ningún comando,
//             salvo un latido al día para que Upstash no archive la base por falta de uso (plan gratis).
//   contar    cuántas claves de cada clase hay a cada lado.

// Lo que necesita Vercel para seguir mandando avisos: la clave VAPID, los suscritos y las novedades ya avisadas
// (sin estas, avisaría otra vez de la última), las incidencias que ya se han avisado a cada uno (igual) y los «Avísame
// cuando llegue» (los de todos los días duran 60 días). Los nombres son los de api/Services (Push, UpdateAlerts,
// IncidentAlerts, NoticeAlerts, ArrivalAlerts). Lo demás (límites, marcas de vuelta) dura minutos.
const RESERVA = ['bide:vapid', 'bide:update:subs', 'bide:update:sub:*', 'bide:update:done', 'bide:incident:subs',
    'bide:incident:sub:*', 'bide:incident:state:*', 'bide:notice:done', 'bide:arrival:*'];
// Las que no se copian de Upstash a casa: el recuento de personas va en HyperLogLog, que es binario y por la API llega
// roto (dejaba el día a cero). Lo contado mientras sirve Vercel no se suma.
const SIN_COPIAR = ['bide:visitas:'];
// Lo ya avisado de cada suscriptor: al volver a casa se junta lo de los dos lados, o se repetiría.
const ESTADO_INCIDENCIAS = 'bide:incident:state:';
// Lo que tiene que haber siempre en casa si lo había: sin ello, su Redis está vacío o a medias.
const SUSCRITOS = ['bide:update:sub:', 'bide:incident:sub:'];
const MINIMO_SUSCRITOS = 10;
const GRUPOS = ['bide:vapid', 'bide:update:', 'bide:incident:', 'bide:notice:', 'bide:arrival:', 'bide:push:rate:', 'cron:', 'live:', 'rt:'];
const ESTADO = '/estado/reserva.json';
// Cuándo se mandó algo a Upstash por última vez (ms) y la clave del latido, que caduca sola a los 3 días.
const LATIDO = '/estado/reserva.latido';
const LATIDO_CLAVE = 'reserva:latido';
const POR_LLAMADA = 200;
const MIEMBROS_POR_COMANDO = 1000;
const DIA_MS = 86400000;

function fallo(string $sMensaje): never
{
    fwrite(STDERR, '[almacen] ' . $sMensaje . PHP_EOL);
    exit(1);
}

function extremo(string $sNombre): array
{
    $sUrl = rtrim((string)getenv($sNombre . '_URL'), '/');
    $sToken = (string)getenv($sNombre . '_TOKEN');
    if ($sUrl === '' || $sToken === '') {
        fallo('faltan ' . $sNombre . '_URL o ' . $sNombre . '_TOKEN');
    }
    return ['nombre' => $sNombre, 'url' => $sUrl, 'token' => $sToken];
}

// Varios comandos por llamada (/pipeline), en tandas. Un error en cualquiera para todo: nada a medias sin saberlo.
function pedir(array $aExtremo, array $aComandos): array
{
    $aResultados = [];
    foreach (array_chunk($aComandos, POR_LLAMADA) as $aTanda) {
        $Ch = curl_init($aExtremo['url'] . '/pipeline');
        curl_setopt_array($Ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($aTanda, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $aExtremo['token'], 'Content-Type: application/json'],
            CURLOPT_TIMEOUT => 30,
        ]);
        $sCuerpo = curl_exec($Ch);
        $iCodigo = curl_getinfo($Ch, CURLINFO_HTTP_CODE);
        $aRespuesta = json_decode((string)$sCuerpo, true);
        if ($iCodigo !== 200 || !is_array($aRespuesta) || count($aRespuesta) !== count($aTanda)) {
            fallo($aExtremo['nombre'] . ' responde ' . $iCodigo . ' ' . curl_error($Ch));
        }
        foreach ($aRespuesta as $iPos => $aUno) {
            if (isset($aUno['error'])) {
                fallo($aExtremo['nombre'] . ': ' . $aTanda[$iPos][0] . ' da «' . $aUno['error'] . '»');
            }
            $aResultados[] = $aUno['result'] ?? null;
        }
    }
    return $aResultados;
}

function claves(array $aExtremo, string $sPatron): array
{
    $aClaves = [];
    $sCursor = '0';
    do {
        [[$sCursor, $aTanda]] = pedir($aExtremo, [['SCAN', $sCursor, 'MATCH', $sPatron, 'COUNT', '1000']]);
        array_push($aClaves, ...$aTanda);
    } while ((string)$sCursor !== '0');
    return array_values(array_unique($aClaves));
}

// Los campos de un hash, por tandas (HSCAN): el registro de pasos de un día tiene decenas de miles.
function leerHash(array $aExtremo, string $sClave): array
{
    $aCampos = [];
    $sCursor = '0';
    do {
        [[$sCursor, $aTanda]] = pedir($aExtremo, [['HSCAN', $sClave, $sCursor, 'COUNT', '5000']]);
        for ($i = 0; $i + 1 < count($aTanda); $i += 2) {
            $aCampos[(string)$aTanda[$i]] = (string)$aTanda[$i + 1];
        }
    } while ((string)$sCursor !== '0');
    return $aCampos;
}

// Tipo, caducidad (ms; -1 sin caducidad) y valor de cada clave. La app usa cadenas y conjuntos; el motor, hashes (el
// registro de pasos de los buses, bide:<red>:pass:<día> y bide:<red>:stops:<día>), que solo lee copiar.
function leer(array $aExtremo, array $aClaves, bool $bHashes = false): array
{
    $aComandos = [];
    foreach ($aClaves as $sClave) {
        $aComandos[] = ['TYPE', $sClave];
        $aComandos[] = ['PTTL', $sClave];
    }
    $aMeta = pedir($aExtremo, $aComandos);
    $aLecturas = [];
    $aDatos = [];
    $aHashes = [];
    foreach ($aClaves as $iPos => $sClave) {
        $sTipo = $aMeta[$iPos * 2];
        if ($sTipo === 'hash' && $bHashes) {
            $aHashes[$sClave] = ['tipo' => $sTipo, 'ttl' => (int)$aMeta[$iPos * 2 + 1]];
            continue;
        }
        if ($sTipo === 'string') {
            $aLecturas[] = ['GET', $sClave];
        } elseif ($sTipo === 'set') {
            $aLecturas[] = ['SMEMBERS', $sClave];
        } else {
            if ($sTipo !== 'none') {
                echo "[almacen] {$sClave}: tipo {$sTipo}, no se copia\n";
            }
            continue;
        }
        $aDatos[$sClave] = ['tipo' => $sTipo, 'ttl' => (int)$aMeta[$iPos * 2 + 1]];
    }
    $aValores = pedir($aExtremo, $aLecturas);
    $iPos = 0;
    foreach ($aDatos as $sClave => $aDato) {
        $Valor = $aValores[$iPos++];
        if ($aDato['tipo'] === 'set') {
            $Valor = (array)$Valor;
            sort($Valor);
        }
        $aDatos[$sClave]['valor'] = $Valor;
    }
    foreach ($aHashes as $sClave => $aDato) {
        $aDatos[$sClave] = $aDato + ['valor' => leerHash($aExtremo, $sClave)];
    }
    return $aDatos;
}

function caducidad(string $sClave, int $iTtl): array
{
    if ($iTtl <= 0) {
        return [];
    }
    return [['PEXPIRE', $sClave, (string)$iTtl]];
}

function anadirMiembros(string $sClave, array $aMiembros): array
{
    $aComandos = [];
    foreach (array_chunk($aMiembros, MIEMBROS_POR_COMANDO) as $aTrozo) {
        $aComandos[] = array_merge(['SADD', $sClave], $aTrozo);
    }
    return $aComandos;
}

function empiezaPor(string $sClave, array $aPrefijos): bool
{
    foreach ($aPrefijos as $sPrefijo) {
        if (str_starts_with($sClave, $sPrefijo)) {
            return true;
        }
    }
    return false;
}

// Lo ya avisado a un suscriptor según un lado y el otro, junto: de lo que está en los dos, lo más nuevo.
function juntarEstado(string $sCasa, string $sUpstash): string
{
    $aCasa = json_decode($sCasa, true);
    $aUpstash = json_decode($sUpstash, true);
    if (!is_array($aCasa) || !is_array($aUpstash)) {
        return $sCasa;
    }
    foreach ($aUpstash as $sParte => $aCosas) {
        if (!is_array($aCosas) || !is_array($aCasa[$sParte] ?? [])) {
            continue;
        }
        if (array_is_list($aCosas)) {
            $aCasa[$sParte] = array_values(array_unique(array_merge($aCasa[$sParte] ?? [], $aCosas), SORT_REGULAR));
            continue;
        }
        foreach ($aCosas as $sClave => $Valor) {
            $aCasa[$sParte][$sClave] = max($aCasa[$sParte][$sClave] ?? $Valor, $Valor);
        }
    }
    return json_encode($aCasa, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// Upstash → casa sin pisar: las cadenas solo si casa no la tiene (NX); los conjuntos se suman; de los hashes, los campos
// que casa no tiene (HSETNX: lo que casa ya apuntó es más nuevo). La caducidad se pone si la clave no tenía (NX) o se
// alarga si la de Upstash es mayor (GT).
function copiar(array $aDe, array $aA): void
{
    $aClaves = array_values(array_filter(claves($aDe, '*'), fn($sClave) => !empiezaPor((string)$sClave, SIN_COPIAR)));
    $aDatos = leer($aDe, $aClaves, true);
    $aEstados = array_values(array_filter(array_keys($aDatos), fn($sClave) => str_starts_with((string)$sClave, ESTADO_INCIDENCIAS)));
    $aEnCasa = leer($aA, $aEstados);
    $aComandos = [];
    foreach ($aDatos as $sClave => $aDato) {
        if (isset($aEnCasa[$sClave]) && $aDato['tipo'] === 'string') {
            $sJunto = juntarEstado((string)$aEnCasa[$sClave]['valor'], (string)$aDato['valor']);
            if ($sJunto !== $aEnCasa[$sClave]['valor']) {
                $aComandos[] = ['SET', $sClave, $sJunto, 'KEEPTTL'];
            }
            continue;
        }
        if ($aDato['tipo'] === 'string') {
            $aSet = ['SET', $sClave, (string)$aDato['valor'], 'NX'];
            if ($aDato['ttl'] > 0) {
                array_push($aSet, 'PX', (string)$aDato['ttl']);
            }
            $aComandos[] = $aSet;
            continue;
        }
        if ($aDato['tipo'] === 'hash') {
            foreach ($aDato['valor'] as $sCampo => $sValor) {
                $aComandos[] = ['HSETNX', $sClave, (string)$sCampo, $sValor];
            }
        } else {
            array_push($aComandos, ...anadirMiembros($sClave, $aDato['valor']));
        }
        if ($aDato['ttl'] > 0) {
            $aComandos[] = ['PEXPIRE', $sClave, (string)$aDato['ttl'], 'NX'];
            $aComandos[] = ['PEXPIRE', $sClave, (string)$aDato['ttl'], 'GT'];
        }
    }
    pedir($aA, $aComandos);
    echo '[almacen] copiadas ' . count($aDatos) . ' claves de ' . $aDe['nombre'] . ' a ' . $aA['nombre'] . " (sin pisar)\n";
}

// Casa → Upstash, solo lo cambiado desde la última vez (ESTADO). Una caducidad renovada cuenta como cambio una vez
// al día. Lo que ya no está en casa se borra en Upstash, salvo si a casa le falta lo que siempre está (su Redis ha
// arrancado vacío o con una copia vieja): entonces no se toca nada y falla, para que se vea.
function comprobarCasa(array $aAntes, array $aAhora): void
{
    if (isset($aAntes['bide:vapid']) && !isset($aAhora['bide:vapid'])) {
        fallo('casa ya no tiene la clave de los avisos (bide:vapid): su Redis está vacío o a medias. No se borra nada en Upstash');
    }
    $Suscritos = fn(array $aTodas) => count(array_filter(array_keys($aTodas), fn($sClave) => empiezaPor((string)$sClave, SUSCRITOS)));
    $iAntes = $Suscritos($aAntes);
    $iAhora = $Suscritos($aAhora);
    if ($iAntes >= MINIMO_SUSCRITOS && $iAhora * 2 < $iAntes) {
        fallo("en casa quedan {$iAhora} suscripciones de {$iAntes}: no se borra nada en Upstash (si es así de verdad, borra " . ESTADO . ')');
    }
}

function reserva(array $aCasa, array $aUpstash): void
{
    $aClaves = [];
    foreach (RESERVA as $sPatron) {
        array_push($aClaves, ...claves($aCasa, $sPatron));
    }
    $aDatos = leer($aCasa, array_values(array_unique($aClaves)));
    $aAntes = json_decode((string)@file_get_contents(ESTADO), true) ?: [];
    comprobarCasa($aAntes, $aDatos);
    $iAhora = (int)(microtime(true) * 1000);
    $aAhora = [];
    $aComandos = [];
    foreach ($aDatos as $sClave => $aDato) {
        $iDia = -1;
        if ($aDato['ttl'] > 0) {
            $iDia = intdiv($iAhora + $aDato['ttl'], DIA_MS);
        }
        $aPrevio = $aAntes[$sClave] ?? null;
        $aAhora[$sClave] = ['tipo' => $aDato['tipo'], 'dia' => $iDia];
        if ($aDato['tipo'] === 'string') {
            $aAhora[$sClave]['huella'] = sha1((string)$aDato['valor']);
            if ($aPrevio === $aAhora[$sClave]) {
                continue;
            }
            $aSet = ['SET', $sClave, (string)$aDato['valor']];
            if ($aDato['ttl'] > 0) {
                array_push($aSet, 'PX', (string)$aDato['ttl']);
            }
            $aComandos[] = $aSet;
            continue;
        }
        $aAhora[$sClave]['miembros'] = $aDato['valor'];
        if ($aPrevio === $aAhora[$sClave]) {
            continue;
        }
        if (($aPrevio['tipo'] ?? '') !== 'set') {
            $aComandos[] = ['DEL', $sClave];
            array_push($aComandos, ...anadirMiembros($sClave, $aDato['valor']));
        } else {
            $aFuera = array_values(array_diff($aPrevio['miembros'], $aDato['valor']));
            array_push($aComandos, ...anadirMiembros($sClave, array_values(array_diff($aDato['valor'], $aPrevio['miembros']))));
            if ($aFuera !== []) {
                $aComandos[] = array_merge(['SREM', $sClave], $aFuera);
            }
        }
        array_push($aComandos, ...caducidad($sClave, $aDato['ttl']));
    }
    foreach (array_diff(array_keys($aAntes), array_keys($aAhora)) as $sIda) {
        $aComandos[] = ['DEL', $sIda];
    }
    // Upstash archiva una base gratis que pasa días sin uso: si en un día no se le ha mandado nada, un latido.
    if ($aComandos === [] && $iAhora - (int)@file_get_contents(LATIDO) >= DIA_MS) {
        $aComandos[] = ['SET', LATIDO_CLAVE, (string)$iAhora, 'PX', (string)(3 * DIA_MS)];
    }
    if ($aComandos !== []) {
        pedir($aUpstash, $aComandos);
        file_put_contents(LATIDO, (string)$iAhora);
    }
    file_put_contents(ESTADO . '.nuevo', json_encode($aAhora, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    rename(ESTADO . '.nuevo', ESTADO);
    echo '[almacen] reserva: ' . count($aAhora) . ' claves, ' . count($aComandos) . " comandos a Upstash\n";
}

function contar(array $aExtremo): void
{
    $aCuenta = array_fill_keys(GRUPOS, 0);
    $aCuenta['otras'] = 0;
    foreach (claves($aExtremo, '*') as $sClave) {
        $sGrupo = 'otras';
        foreach (GRUPOS as $sPrefijo) {
            if (str_starts_with($sClave, $sPrefijo)) {
                $sGrupo = $sPrefijo;
                break;
            }
        }
        $aCuenta[$sGrupo]++;
    }
    echo $aExtremo['nombre'] . ': ' . json_encode($aCuenta) . PHP_EOL;
}

$sOrden = $argv[1] ?? '';
if ($sOrden === 'copiar') {
    copiar(extremo('UPSTASH'), extremo('CASA'));
} elseif ($sOrden === 'reserva') {
    reserva(extremo('CASA'), extremo('UPSTASH'));
} elseif ($sOrden === 'contar') {
    contar(extremo('CASA'));
    contar(extremo('UPSTASH'));
} else {
    fallo('uso: almacen.php copiar|reserva|contar');
}
