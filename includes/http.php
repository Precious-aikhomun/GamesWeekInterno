<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/http.php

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
