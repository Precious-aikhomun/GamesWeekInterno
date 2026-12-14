<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/db_captacion.php
// Conexión PDO y utilidades aisladas para la 4ª base de datos (gw_captacion).
// No comparte singleton ni credenciales con includes/db.php.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/http.php';
require_once __DIR__ . '/db_helpers.php';

date_default_timezone_set(defined('SITE_TIMEZONE') ? SITE_TIMEZONE : 'Europe/Madrid');

if (!function_exists('isCaptacionApiContext')) {
    function isCaptacionApiContext(): bool
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        return isApiRequest() || str_ends_with($script, '/registro-qr/api.php');
    }
}

if (!function_exists('dbCaptacionName')) {
    function dbCaptacionName(): string
    {
        if (defined('DB_CAPTACION_NAME') && is_string(DB_CAPTACION_NAME) && DB_CAPTACION_NAME !== '') {
            return DB_CAPTACION_NAME;
        }

        $envName = getenv('GW_DB_CAPTACION_NAME');
        if ($envName !== false && $envName !== '') {
            return $envName;
        }

        return 'gw_captacion';
    }
}

if (!function_exists('dbCaptacion')) {
    function dbCaptacion(): PDO
    {
        static $captacionConnection = null;

        if ($captacionConnection instanceof PDO) {
            return $captacionConnection;
        }

        $envHost = getenv('GW_DB_CAPTACION_HOST');
        $host    = defined('DB_CAPTACION_HOST') && DB_CAPTACION_HOST !== ''
            ? (string) DB_CAPTACION_HOST
            : (($envHost !== false && $envHost !== '') ? $envHost : DB_HOST);

        $envUser = getenv('GW_DB_CAPTACION_USER');
        $user    = defined('DB_CAPTACION_USER')
            ? (string) DB_CAPTACION_USER
            : ($envUser !== false ? $envUser : '');

        $envPass = getenv('GW_DB_CAPTACION_PASS');
        $pass    = defined('DB_CAPTACION_PASS')
            ? (string) DB_CAPTACION_PASS
            : ($envPass !== false ? $envPass : null);

        // Sin fallback a DB_USER/DB_PASS de la app principal para mantener el aislamiento
        if ($user === '' || $pass === null) {
            error_log('[DB Captacion Config Error] Faltan DB_CAPTACION_USER o DB_CAPTACION_PASS en includes/config.local.php.');
            if (isCaptacionApiContext()) {
                jsonError('El servicio de registro QR no está configurado todavía.', 503);
            }
            if (!headers_sent()) {
                http_response_code(503);
            }
            exit('El servicio de registro QR no está configurado todavía.');
        }

        $dbName  = dbCaptacionName();
        $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
        $dsn     = 'mysql:host=' . $host . ';dbname=' . $dbName . ';charset=' . $charset;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $captacionConnection = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            error_log("[DB Captacion Error - {$dbName}] " . $e->getMessage());

            if (isCaptacionApiContext()) {
                jsonError('Error de conexión con la base de datos de captación.', 500);
            }
            if (!headers_sent()) {
                http_response_code(500);
            }
            exit('Error de conexión con la base de datos de captación.');
        }

        return $captacionConnection;
    }
}

if (!function_exists('normalizarOrigenQr')) {
    function normalizarOrigenQr(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $clean = strtolower(trim($raw));
        $clean = preg_replace('/[^a-z0-9_-]+/', '', $clean) ?? '';
        $clean = substr($clean, 0, 50);

        return $clean !== '' ? $clean : null;
    }
}

if (!function_exists('obtenerIpClienteQr')) {
    function obtenerIpClienteQr(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }
}

if (!function_exists('segundosEsperaQr')) {
    /**
     * Calcula cuántos segundos debe esperar una IP antes de reintentar (0 = permitido).
     * Opera exclusivamente con SELECT para ser compatible con usuarios MySQL SELECT+INSERT.
     */
    function segundosEsperaQr(
        PDO $pdo,
        string $tipo,
        ?string $ip,
        ?string $claveHash,
        int $maxIntentos,
        int $ventanaMinutos
    ): int {
        $dbName = dbCaptacionName();
        $sql    = "SELECT COUNT(*) AS total,
                          TIMESTAMPDIFF(SECOND, NOW(), MIN(fecha) + INTERVAL {$ventanaMinutos} MINUTE) AS restante
                   FROM `{$dbName}`.`intentos_qr`
                   WHERE tipo = ? AND fecha >= NOW() - INTERVAL {$ventanaMinutos} MINUTE";
        $params = [$tipo];

        if ($ip !== null) {
            $sql     .= ' AND ip = ?';
            $params[] = $ip;
        }

        if ($claveHash !== null) {
            $sql     .= ' AND clave_hash = ?';
            $params[] = $claveHash;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $fila = $stmt->fetch();

        if (!$fila || (int) $fila['total'] < $maxIntentos) {
            return 0;
        }

        return max(1, (int) $fila['restante']);
    }
}

if (!function_exists('registrarIntentoQr')) {
    function registrarIntentoQr(PDO $pdo, string $tipo, string $ip, ?string $claveHash): void
    {
        $dbName = dbCaptacionName();
        $stmt   = $pdo->prepare(
            "INSERT INTO `{$dbName}`.`intentos_qr` (tipo, ip, clave_hash) VALUES (?, ?, ?)"
        );
        $stmt->execute([$tipo, $ip, $claveHash]);
    }
}

if (!function_exists('responderDemasiadosIntentosQr')) {
    function responderDemasiadosIntentosQr(int $segundos): never
    {
        if (!headers_sent()) {
            header('Retry-After: ' . $segundos);
        }
        $minutos = (int) ceil($segundos / 60);
        $texto   = $minutos <= 1 ? 'un minuto' : "{$minutos} minutos";

        jsonError(
            "Demasiados intentos desde esta red. Inténtalo de nuevo en {$texto}.",
            429,
            ['retry_after' => $segundos]
        );
    }
}
