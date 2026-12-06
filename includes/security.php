<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/security.php
const SESSION_IDLE_TIMEOUT = 7200; // 2 horas de inactividad máxima

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esUrlImagenSegura')) {
    function esUrlImagenSegura(?string $url): bool
    {
        if ($url === null) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return false;
        }

        if (str_starts_with($trimmed, 'assets/')) {
            return !str_contains($trimmed, '..');
        }

        if (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//')) {
            return !str_contains($trimmed, '..');
        }

        if (str_starts_with(strtolower($trimmed), 'https://')) {
            return filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
        }

        return false;
    }
}

if (!function_exists('isHttpsRequest')) {
    function isHttpsRequest(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    }
}

if (!function_exists('enviarCabecerasSeguridad')) {
    function enviarCabecerasSeguridad(bool $isApi = false): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

        if (isHttpsRequest()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        if ($isApi) {
            header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'; base-uri 'none'");
            return;
        }

        header(
            "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; "
            . "img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-src https://www.google.com; "
            . "frame-ancestors 'none'; base-uri 'self'; object-src 'none'; form-action 'self'"
        );
    }
}

if (!function_exists('clearUserSession')) {
    function clearUserSession(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (!headers_sent() && ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires'  => time() - 42000,
                    'path'     => $params['path'] ?? '/',
                    'domain'   => $params['domain'] ?? '',
                    'secure'   => (bool) ($params['secure'] ?? false),
                    'httponly' => (bool) ($params['httponly'] ?? true),
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]);
            }
            session_destroy();
        }
    }
}

if (!function_exists('iniciarSesionSegura')) {
    function iniciarSesionSegura(): void
    {
        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();

        if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
            clearUserSession();
            session_start();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $_SESSION['last_activity'] = time();

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}

if (!function_exists('getCsrfToken')) {
    function getCsrfToken(): string
    {
        iniciarSesionSegura();

        if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || $_SESSION['csrf_token'] === '') {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('rotateCsrfToken')) {
    function rotateCsrfToken(): string
    {
        iniciarSesionSegura();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('requireCsrfProtection')) {
    function requireCsrfProtection(): void
    {
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        if (stripos($contentType, 'application/json') !== 0) {
            jsonError('Tipo de contenido no permitido. Usa application/json.', 415);
        }

        $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
        $source   = (string) ($_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? ''));
        if ($source !== '' && $httpHost !== '') {
            $parsed = parse_url($source);
            $host   = strtolower((string) ($parsed['host'] ?? ''));
            $port   = isset($parsed['port']) ? ':' . (int) $parsed['port'] : '';
            if ($host === '' || ($host . $port) !== $httpHost) {
                jsonError('Origen de petición no permitido.', 403);
            }
        }

        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
        $headerToken  = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

        if ($sessionToken === '' || $headerToken === '' || !hash_equals($sessionToken, $headerToken)) {
            jsonError(
                'Token de seguridad inválido o sesión caducada. Recarga la página e inténtalo de nuevo.',
                403,
                ['csrf_invalid' => true]
            );
        }
    }
}

if (!function_exists('readStringField')) {
    function readStringField(array $data, string $key, bool $trim = true): string
    {
        if (!array_key_exists($key, $data) || $data[$key] === null) {
            return '';
        }

        if (!is_string($data[$key])) {
            jsonError("El campo {$key} debe ser una cadena de texto.", 400);
        }

        return $trim ? trim($data[$key]) : $data[$key];
    }
}

if (!function_exists('releaseSessionLock')) {
    function releaseSessionLock(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
    }
}

if (!function_exists('assetUrl')) {
    function assetUrl(string $baseUrl, string $relativePath): string
    {
        $cleanBase = rtrim($baseUrl, '/');
        $cleanRel  = ltrim($relativePath, '/');
        $prefix    = ($cleanBase !== '' ? $cleanBase : '') . '/' . $cleanRel;
        $diskPath  = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);

        if (is_file($diskPath)) {
            $mtime = @filemtime($diskPath);
            if ($mtime !== false) {
                return $prefix . '?v=' . $mtime;
            }
        }

        return $prefix;
    }
}
