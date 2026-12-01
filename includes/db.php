<?php
declare(strict_types=1);

// includes/db.php
require_once __DIR__ . '/config.php';

date_default_timezone_set(defined('SITE_TIMEZONE') ? SITE_TIMEZONE : 'Europe/Madrid');

// =========================================================================
// 1. GESTIÓN DE SESIÓN SEGURA
// =========================================================================

if (!function_exists('iniciarSesionSegura')) {
    function iniciarSesionSegura(): void
    {
        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

iniciarSesionSegura();

// =========================================================================
// 2. UTILIDADES HTTP Y RESPUESTAS JSON
// =========================================================================

if (!function_exists('isApiRequest')) {
    function isApiRequest(): bool
    {
        $script      = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $accept      = $_SERVER['HTTP_ACCEPT'] ?? '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

        return str_contains($script, '/api/')
            || str_contains($accept, 'application/json')
            || str_contains($contentType, 'application/json');
    }
}

if (!function_exists('jsonResponse')) {
    function jsonResponse(array $payload, int $statusCode = 200): never
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, private');
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

if (!function_exists('jsonError')) {
    function jsonError(string $message, int $statusCode = 400, array $extra = []): never
    {
        jsonResponse(['success' => false, 'error' => $message, ...$extra], $statusCode);
    }
}

if (!function_exists('requireHttpMethod')) {
    function requireHttpMethod(string $expectedMethod): void
    {
        $expected = strtoupper($expectedMethod);
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== $expected) {
            if (!headers_sent()) {
                header("Allow: {$expected}");
            }
            jsonError("Método no permitido. Usa {$expected}.", 405);
        }
    }
}

if (!function_exists('getRequestData')) {
    function getRequestData(): array
    {
        $rawInput = file_get_contents('php://input');
        if ($rawInput !== false && $rawInput !== '') {
            $decoded = json_decode($rawInput, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return is_array($_POST) ? $_POST : [];
    }
}

// =========================================================================
// 3. AUTENTICACIÓN Y CONTROL DE ACCESO
// =========================================================================

if (!function_exists('clearUserSession')) {
    function clearUserSession(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!headers_sent() && ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'] ?? '/',
                    $params['domain'] ?? '',
                    (bool) ($params['secure'] ?? false),
                    (bool) ($params['httponly'] ?? true)
                );
            }
            session_destroy();
        }
    }
}

if (!function_exists('requireAuthenticatedUserId')) {
    function requireAuthenticatedUserId(string $message = 'Debes iniciar sesión para realizar esta acción.'): int
    {
        $usuarioId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
        if ($usuarioId === false || $usuarioId <= 0) {
            jsonError($message, 401, ['requiere_autenticacion' => true]);
        }

        return $usuarioId;
    }
}

// =========================================================================
// 4. LÓGICA COMPARTIDA DE DOMINIO (LISTA DE ESPERA)
// =========================================================================

if (!function_exists('promoverSiguienteListaEspera')) {
    function promoverSiguienteListaEspera(PDO $pdo, int $actividadId, ?int $aforoMaximo): bool
    {
        $dbOperaciones      = DB_NAME_OPERACIONES;
        $tablaInscripciones = "`{$dbOperaciones}`.inscripciones";

        if ($aforoMaximo !== null) {
            $stmtAforo = $pdo->prepare(
                "SELECT COUNT(*) FROM {$tablaInscripciones} WHERE actividad_id = ? AND estado = 'confirmada'"
            );
            $stmtAforo->execute([$actividadId]);

            if ((int) $stmtAforo->fetchColumn() >= $aforoMaximo) {
                return false;
            }
        }

        $stmtSiguiente = $pdo->prepare(
            "SELECT id
             FROM {$tablaInscripciones}
             WHERE actividad_id = ? AND estado = 'lista_espera'
             ORDER BY fecha_inscripcion ASC, id ASC
             LIMIT 1
             FOR UPDATE"
        );
        $stmtSiguiente->execute([$actividadId]);
        $siguienteEnCola = $stmtSiguiente->fetch();

        if (!$siguienteEnCola) {
            return false;
        }

        $stmtPromover = $pdo->prepare(
            "UPDATE {$tablaInscripciones} SET estado = 'confirmada' WHERE id = ?"
        );
        $stmtPromover->execute([(int) $siguienteEnCola['id']]);

        return true;
    }
}

// =========================================================================
// 5. POOL DE CONEXIONES PDO POR DOMINIO (SINGLETON)
// =========================================================================

if (!function_exists('db')) {
    function db(string $dbName = DB_NAME_PROGRAMA): PDO
    {
        static $connections = [];

        if (!isset($connections[$dbName])) {
            $charset = defined('DB_CHARSET') ? DB_CHARSET : 'utf8mb4';
            $dsn     = 'mysql:host=' . DB_HOST . ';dbname=' . $dbName . ';charset=' . $charset;

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                $connections[$dbName] = new PDO($dsn, DB_USER, DB_PASS, $options);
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

        return $connections[$dbName];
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

// Conexión por defecto para las vistas públicas del programa
$pdo = dbPrograma();