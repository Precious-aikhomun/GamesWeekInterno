<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/db.php
require_once __DIR__ . '/config.php';

date_default_timezone_set(defined('SITE_TIMEZONE') ? SITE_TIMEZONE : 'Europe/Madrid');

// =========================================================================
// 1. UTILIDADES HTTP, CABECERAS Y SESIÓN SEGURA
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

enviarCabecerasSeguridad(isApiRequest());
iniciarSesionSegura();

if (!function_exists('jsonResponse')) {
    function jsonResponse(array $payload, int $statusCode = 200, array $options = []): never
    {
        $json         = (string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $cacheControl = (string) ($options['cache_control'] ?? 'no-store, private');
        $useEtag      = (bool) ($options['etag'] ?? false);

        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
            header("Cache-Control: {$cacheControl}");

            if ($useEtag && $statusCode === 200) {
                $etag = '"' . sha1($json) . '"';
                header('Vary: Cookie, Accept-Encoding');
                header("ETag: {$etag}");

                $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
                if ($ifNoneMatch === $etag || $ifNoneMatch === 'W/' . $etag) {
                    http_response_code(304);
                    exit;
                }
            }
        }

        echo $json;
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
        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $decoded = json_decode($rawInput, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            jsonError('El cuerpo de la petición debe ser JSON válido.', 400);
        }

        return $decoded;
    }
}

// =========================================================================
// 3. AUTENTICACIÓN Y CONTROL DE ACCESO
// =========================================================================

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
        if (!$pdo->inTransaction()) {
            throw new LogicException('promoverSiguienteListaEspera() requiere una transacción PDO activa.');
        }

        if ($aforoMaximo !== null && $aforoMaximo <= 0) {
            return false;
        }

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
// 5. CONEXIÓN PDO COMPARTIDA (SINGLETON)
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