<?php
declare(strict_types=1);

// includes/config.php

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

defined('DB_HOST')    || define('DB_HOST', getenv('GW_DB_HOST') ?: 'localhost');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');

// Usuario y contraseña NO tienen valor por defecto: deben venir de
// includes/config.local.php (ignorado por git) o de variables de entorno.
// Si faltan, la aplicación se detiene en lugar de arrancar con credenciales inseguras.
foreach (['DB_USER' => 'GW_DB_USER', 'DB_PASS' => 'GW_DB_PASS'] as $constante => $variableEntorno) {
    if (defined($constante)) {
        continue;
    }

    $valor = getenv($variableEntorno);
    if ($valor === false || $valor === '') {
        error_log("[config] Falta {$constante}: defínela en includes/config.local.php o en la variable de entorno {$variableEntorno}.");
        http_response_code(500);
        exit('Error de configuración del servidor.');
    }

    define($constante, $valor);
}

define('DB_NAME_USUARIOS', 'gw_usuarios');
define('DB_NAME_PROGRAMA', 'gw_programa');
define('DB_NAME_OPERACIONES', 'gw_operaciones');
define('DB_NAME', DB_NAME_PROGRAMA); // Alias de compatibilidad para las vistas de portada
if (!isset($baseUrl)) {
    $docRoot = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $appRoot = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');

    if ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) {
        $baseUrl = substr($appRoot, strlen($docRoot));
    } else {
        $baseUrl = '';
    }
}