<?php
declare(strict_types=1);

// qr/index.php
// Ruta puente fija para los códigos QR (siempre redirección temporal 302 sin caché).

define('GW_APP', true);
require_once __DIR__ . '/../includes/db_captacion.php';

enviarCabecerasSeguridad(false);
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$cleanBase     = rtrim((string) ($baseUrl ?? ''), '/');
$defaultTarget = ($cleanBase !== '' ? $cleanBase : '') . '/registro-qr/';

$rawTarget = null;
if (defined('QR_REDIRECT_TARGET') && is_string(QR_REDIRECT_TARGET) && trim(QR_REDIRECT_TARGET) !== '') {
    $rawTarget = trim(QR_REDIRECT_TARGET);
} else {
    $envTarget = getenv('GW_QR_REDIRECT_TARGET');
    if ($envTarget !== false && trim($envTarget) !== '') {
        $rawTarget = trim($envTarget);
    }
}

$target = $defaultTarget;
if ($rawTarget !== null && preg_match('/[\r\n\0]/', $rawTarget) !== 1) {
    $esRutaRelativa = str_starts_with($rawTarget, '/') && !str_starts_with($rawTarget, '//');
    $esUrlAbsoluta  = (bool) preg_match('#^https?://#i', $rawTarget) && filter_var($rawTarget, FILTER_VALIDATE_URL) !== false;

    if ($esRutaRelativa || $esUrlAbsoluta) {
        $target = $rawTarget;
    } else {
        error_log('[qr/index.php] QR_REDIRECT_TARGET inválido, usando destino por defecto.');
    }
}

$origenRaw = isset($_GET['origen']) && is_string($_GET['origen']) ? $_GET['origen'] : null;
$origen    = normalizarOrigenQr($origenRaw);

if ($origen !== null) {
    $fragmentSplit = explode('#', $target, 2);
    $sinFragmento  = $fragmentSplit[0];
    $fragmento     = isset($fragmentSplit[1]) ? '#' . $fragmentSplit[1] : '';

    $querySplit = explode('?', $sinFragmento, 2);
    $rutaBase   = $querySplit[0];
    $queryStr   = $querySplit[1] ?? '';

    $params = [];
    if ($queryStr !== '') {
        parse_str($queryStr, $params);
    }

    if (!array_key_exists('origen', $params)) {
        $params['origen'] = $origen;
    }

    $nuevaQuery = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    $target     = $rutaBase . ($nuevaQuery !== '' ? '?' . $nuevaQuery : '') . $fragmento;
}

header('Location: ' . $target, true, 302);
exit;
