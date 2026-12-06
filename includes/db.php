<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/db.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/db_helpers.php';

date_default_timezone_set(defined('SITE_TIMEZONE') ? SITE_TIMEZONE : 'Europe/Madrid');

enviarCabecerasSeguridad(isApiRequest());
iniciarSesionSegura();

// =========================================================================
// CONEXIÓN PDO COMPARTIDA (SINGLETON)
// =========================================================================

if (!function_exists('db')) {
    function db(string $dbName = DB_NAME_PROGRAMA): PDO
    {
        static $connection = null;

        if ($connection === null) {
            if (!defined('DB_USER') || DB_USER === '' || !defined('DB_PASS')) {
                error_log('[DB Config Error] Faltan DB_USER o DB_PASS. Configura includes/config.local.php o GW_DB_USER/GW_DB_PASS.');
                if (isApiRequest()) {
                    jsonError('Error de configuración del servidor.', 500);
                }
                if (!headers_sent()) {
                    http_response_code(500);
                }
                exit('Error de configuración del servidor.');
            }

            $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
            $dsn     = 'mysql:host=' . DB_HOST . ';dbname=' . $dbName . ';charset=' . $charset;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                $connection = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                error_log("[DB Error - {$dbName}] " . $e->getMessage());

                if (isApiRequest()) {
                    jsonError('Error de conexión con la base de datos.', 500);
                }
                if (!headers_sent()) {
                    http_response_code(500);
                }
                exit('Error de conexión con la base de datos.');
            }
        }

        return $connection;
    }
}

if (!function_exists('dbUsuarios')) {
    function dbUsuarios(): PDO
    {
        return db(DB_NAME_USUARIOS);
    }
}

if (!function_exists('dbPrograma')) {
    function dbPrograma(): PDO
    {
        return db(DB_NAME_PROGRAMA);
    }
}

if (!function_exists('dbOperaciones')) {
    function dbOperaciones(): PDO
    {
        return db(DB_NAME_OPERACIONES);
    }
}
