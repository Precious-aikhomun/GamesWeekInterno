<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/config.php
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// =========================================================================
// 1. CONFIGURACIÓN GENERAL DEL EVENTO
// =========================================================================
define('SITE_TITLE', 'Game Week 2027 · CCC Madrid');
define('SITE_TIMEZONE', 'Europe/Madrid');
define('EVENT_START', '2027-01-18T12:00:00+01:00');

// =========================================================================
// 2. SEDE Y GEOLOCALIZACIÓN (SECCIÓN "CÓMO LLEGAR")
// =========================================================================
define('SEDE_NOMBRE', 'Centro de Formación Profesional CCC');
define('SEDE_CALLE', 'Calle de San Sotero, 3, San Blas-Canillejas');
define('SEDE_CIUDAD', '28037 Madrid, España');
define('SEDE_BUSQUEDA', 'Calle de San Sotero 3, 28037 Madrid, España');
define('MAPA_EMBED_URL', 'https://www.google.com/maps?q=' . rawurlencode(SEDE_BUSQUEDA) . '&hl=es&z=16&output=embed');
define('MAPA_RUTA_URL', 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode(SEDE_BUSQUEDA));

// =========================================================================
// 3. BASES DE DATOS MYSQL SEPARADAS POR DOMINIOS
// =========================================================================
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

$envDbHost = getenv('GW_DB_HOST');
$envDbUser = getenv('GW_DB_USER');
$envDbPass = getenv('GW_DB_PASS');

defined('DB_HOST')    || define('DB_HOST', ($envDbHost !== false && $envDbHost !== '') ? $envDbHost : 'localhost');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');
if (!defined('DB_USER') && $envDbUser !== false && $envDbUser !== '') {
    define('DB_USER', $envDbUser);
}
if (!defined('DB_PASS') && $envDbPass !== false) {
    define('DB_PASS', $envDbPass);
}

$envDbUsuarios    = getenv('GW_DB_USUARIOS');
$envDbPrograma    = getenv('GW_DB_PROGRAMA');
$envDbOperaciones = getenv('GW_DB_OPERACIONES');

defined('DB_NAME_USUARIOS')    || define('DB_NAME_USUARIOS', ($envDbUsuarios !== false && $envDbUsuarios !== '') ? $envDbUsuarios : 'gw_usuarios');
defined('DB_NAME_PROGRAMA')    || define('DB_NAME_PROGRAMA', ($envDbPrograma !== false && $envDbPrograma !== '') ? $envDbPrograma : 'gw_programa');
defined('DB_NAME_OPERACIONES') || define('DB_NAME_OPERACIONES', ($envDbOperaciones !== false && $envDbOperaciones !== '') ? $envDbOperaciones : 'gw_operaciones');
defined('DB_NAME')             || define('DB_NAME', DB_NAME_PROGRAMA); // Alias de compatibilidad para las vistas de portada
if (!isset($baseUrl)) {
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $appRoot = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');

    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $baseUrl = substr($appRoot, strlen($docRoot));
    } else {
        $baseUrl = '';
    }
}

require_once __DIR__ . '/security.php';