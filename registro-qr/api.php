<?php
declare(strict_types=1);

// registro-qr/api.php
// Endpoint aislado para el alta previa vía QR en la 4ª BD (gw_captacion).

define('GW_APP', true);
require_once __DIR__ . '/../includes/db_captacion.php';

enviarCabecerasSeguridad(true);
header('X-Robots-Tag: noindex, nofollow');
iniciarSesionSegura();

const QR_PASSWORD_MIN_LENGTH = 8;
define('QR_PASSWORD_HASH_ALGO', defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
define('QR_PASSWORD_MAX_BYTES', QR_PASSWORD_HASH_ALGO === PASSWORD_BCRYPT ? 72 : 255);

// Margen generoso por IP pensando en redes compartidas (Wi-Fi de centro/aula)
const QR_REGISTRO_VENTANA_MINUTOS = 60;
const QR_REGISTRO_MAX_POR_IP      = 40;

function validarCamposRegistroQr(array $data): array
{
    $nombre          = readStringField($data, 'nombre');
    $apellidos       = readStringField($data, 'apellidos');
    $email           = mb_strtolower(readStringField($data, 'email'));
    $fechaNacimiento = readStringField($data, 'fecha_nacimiento');
    $telefonoRaw     = readStringField($data, 'telefono');
    $telefono        = $telefonoRaw !== '' ? $telefonoRaw : null;
    $nicknameRaw     = readStringField($data, 'nickname');
    $nickname        = $nicknameRaw !== '' ? $nicknameRaw : null;
    $origen          = normalizarOrigenQr(readStringField($data, 'origen'));

    if ($nombre === '' || $apellidos === '' || $email === '' || $fechaNacimiento === '') {
        jsonError('Completa los campos obligatorios: nombre, apellidos, correo electrónico y fecha de nacimiento.', 400);
    }

    if (mb_strlen($nombre) > 80) {
        jsonError('El nombre no puede superar los 80 caracteres.', 400);
    }

    if (mb_strlen($apellidos) > 120) {
        jsonError('Los apellidos no pueden superar los 120 caracteres.', 400);
    }

    if (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        jsonError('El formato del correo electrónico no es válido o excede la longitud máxima.', 400);
    }

    if ($telefono !== null && mb_strlen($telefono) > 25) {
        jsonError('El teléfono no puede superar los 25 caracteres.', 400);
    }

    if ($nickname !== null && mb_strlen($nickname) > 50) {
        jsonError('El Gamer Tag / nickname no puede superar los 50 caracteres.', 400);
    }

    $fechaObj = DateTimeImmutable::createFromFormat('Y-m-d', $fechaNacimiento);
    $hoy      = new DateTimeImmutable('today');
    $minFecha = new DateTimeImmutable('1900-01-01');

    if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fechaNacimiento || $fechaObj > $hoy || $fechaObj < $minFecha) {
        jsonError('La fecha de nacimiento no es válida.', 400);
    }

    return [
        'nombre'           => $nombre,
        'apellidos'        => $apellidos,
        'email'            => $email,
        'telefono'         => $telefono,
        'fecha_nacimiento' => $fechaNacimiento,
        'nickname'         => $nickname,
        'origen'           => $origen,
    ];
}

function validarFortalezaPasswordQr(string $password): void
{
    if (mb_strlen($password) < QR_PASSWORD_MIN_LENGTH || strlen($password) > QR_PASSWORD_MAX_BYTES) {
        jsonError(
            'La contraseña debe tener entre ' . QR_PASSWORD_MIN_LENGTH . ' y ' . QR_PASSWORD_MAX_BYTES . ' caracteres.',
            400
        );
    }

    $clavesTriviales = [
        '12345678', '123456789', '1234567890', 'password', 'password123',
        'qwerty123', 'admin123', 'gamingweek', 'gamingweek2027', 'gamingweekccc', '00000000', '11111111',
    ];
    if (in_array(strtolower($password), $clavesTriviales, true)) {
        jsonError('Elige una contraseña menos predecible.', 400);
    }

    $tieneLetra          = preg_match('/\p{L}/u', $password) === 1;
    $tieneNumeroOSimbolo = preg_match('/[\d\W_]/u', $password) === 1;
    if (!$tieneLetra || !$tieneNumeroOSimbolo) {
        jsonError('La contraseña debe combinar al menos letras y números o símbolos.', 400);
    }
}

try {
    requireHttpMethod('POST');
    requireCsrfProtection();

    $data = getRequestData();

    // Campo honeypot anti-bots: si viene relleno se simula éxito sin tocar la BD
    $honeypot = readStringField($data, 'empresa_web');
    if ($honeypot !== '') {
        jsonResponse([
            'success'                  => true,
            'mensaje'                  => '¡Tu cuenta para Gaming Week by CCC 2027 ya está creada!',
            'nombre'                   => '',
            'acepta_aviso_lanzamiento' => false,
            'csrf_token'               => rotateCsrfToken(),
        ], 201);
    }

    if (($data['acepta_privacidad'] ?? false) !== true) {
        jsonError('Debes aceptar la Política de Privacidad para crear tu cuenta.', 400);
    }

    $aceptaAviso = ($data['acepta_aviso_lanzamiento'] ?? false) === true ? 1 : 0;
    $perfil      = validarCamposRegistroQr($data);
    $password    = readStringField($data, 'password', false);

    if ($password === '') {
        jsonError('Introduce una contraseña para crear tu cuenta.', 400);
    }

    validarFortalezaPasswordQr($password);

    $pdo    = dbCaptacion();
    $dbName = dbCaptacionName();
    $ip     = obtenerIpClienteQr();

    $espera = segundosEsperaQr(
        $pdo,
        'registro',
        $ip,
        null,
        QR_REGISTRO_MAX_POR_IP,
        QR_REGISTRO_VENTANA_MINUTOS
    );
    if ($espera > 0) {
        responderDemasiadosIntentosQr($espera);
    }

    registrarIntentoQr($pdo, 'registro', $ip, null);

    $passwordHash = password_hash($password, QR_PASSWORD_HASH_ALGO);

    try {
        $stmt = $pdo->prepare(
            "INSERT INTO `{$dbName}`.`registros_qr`
                (nombre, apellidos, email, password_hash, telefono, fecha_nacimiento, nickname, origen, acepta_privacidad, acepta_aviso_lanzamiento)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?)"
        );
        $stmt->execute([
            $perfil['nombre'],
            $perfil['apellidos'],
            $perfil['email'],
            $passwordHash,
            $perfil['telefono'],
            $perfil['fecha_nacimiento'],
            $perfil['nickname'],
            $perfil['origen'],
            $aceptaAviso,
        ]);
    } catch (PDOException $e) {
        if (isDuplicateKeyException($e)) {
            jsonError(
                'Ya tenemos un registro con este correo para Gaming Week by CCC 2027. No necesitas volver a registrarte; podrás iniciar sesión con tu cuenta en cuanto lancemos la web oficial.',
                409,
                [
                    'duplicado'  => true,
                    'csrf_token' => getCsrfToken(),
                ]
            );
        }
        throw $e;
    }

    $nuevoCsrf = rotateCsrfToken();

    jsonResponse([
        'success'                  => true,
        'mensaje'                  => '¡Tu cuenta para Gaming Week by CCC 2027 ya está creada!',
        'nombre'                   => $perfil['nombre'],
        'acepta_aviso_lanzamiento' => $aceptaAviso === 1,
        'csrf_token'               => $nuevoCsrf,
    ], 201);
} catch (Throwable $e) {
    error_log('[registro-qr/api.php] ' . $e->getMessage());
    jsonError('Error interno al procesar tu registro. Inténtalo de nuevo en unos instantes.', 500);
}
