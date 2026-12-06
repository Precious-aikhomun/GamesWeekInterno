<?php
declare(strict_types=1);

// api/auth.php
define('GW_APP', true);
require_once __DIR__ . '/../includes/db.php';

const PASSWORD_MIN_LENGTH = 8;
define('PASSWORD_HASH_ALGO', defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT);
define('PASSWORD_MAX_BYTES', PASSWORD_HASH_ALGO === PASSWORD_BCRYPT ? 72 : 255);
const DUMMY_PASSWORD_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

// Límite de intentos (tabla gw_usuarios.intentos_acceso)
const LOGIN_VENTANA_MINUTOS         = 15;
const LOGIN_MAX_FALLOS_CUENTA       = 5;   // fallos por IP + correo dentro de la ventana
const LOGIN_MAX_FALLOS_EMAIL_GLOBAL = 15;  // fallos globales por correo (anti fuerza bruta distribuida)
const LOGIN_MAX_FALLOS_IP           = 30;  // fallos por IP (margen para redes compartidas, p. ej. un aula)
const REGISTRO_VENTANA_MINUTOS      = 60;
const REGISTRO_MAX_POR_IP           = 20;  // registros por IP dentro de la ventana
const PERFIL_VENTANA_MINUTOS        = 15;
const PERFIL_MAX_FALLOS             = 10;  // fallos de clave actual en edición de perfil
const BAJA_VENTANA_MINUTOS          = 15;
const BAJA_MAX_FALLOS               = 5;   // fallos de clave actual al eliminar cuenta

/**
 * Obtiene los datos públicos del usuario autenticado (gw_usuarios).
 */
function obtenerUsuarioPublico(PDO $pdoUsuarios, int $usuarioId): ?array
{
    $dbUsuarios = DB_NAME_USUARIOS;
    $stmt       = $pdoUsuarios->prepare(
        "SELECT id, nombre, apellidos, email, telefono, fecha_nacimiento, nickname, fecha_registro
         FROM `{$dbUsuarios}`.usuarios
         WHERE id = ?"
    );
    $stmt->execute([$usuarioId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        return null;
    }

    $usuario['id'] = (int) $usuario['id'];
    return $usuario;
}

/**
 * Comprueba si una excepción PDO corresponde a una restricción UNIQUE violada.
 */
function esErrorClaveDuplicada(PDOException $e): bool
{
    return $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062;
}

/**
 * Valida y normaliza los campos comunes de perfil entre registro y actualización.
 */
function validarCamposPerfil(array $data): array
{
    $nombre          = readStringField($data, 'nombre');
    $apellidos       = readStringField($data, 'apellidos');
    $email           = mb_strtolower(readStringField($data, 'email'));
    $fechaNacimiento = readStringField($data, 'fecha_nacimiento');
    $telefonoRaw     = readStringField($data, 'telefono');
    $telefono        = $telefonoRaw !== '' ? $telefonoRaw : null;
    $nicknameRaw     = readStringField($data, 'nickname');
    $nickname        = $nicknameRaw !== '' ? $nicknameRaw : null;

    if ($nombre === '' || $apellidos === '' || $email === '' || $fechaNacimiento === '') {
        jsonError('Completa los campos obligatorios: nombre, apellidos, email y fecha de nacimiento.', 400);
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
        jsonError('El nickname no puede superar los 50 caracteres.', 400);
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
    ];
}

function validarFortalezaPassword(string $password): void
{
    if (mb_strlen($password) < PASSWORD_MIN_LENGTH || strlen($password) > PASSWORD_MAX_BYTES) {
        jsonError(
            'La contraseña debe tener entre ' . PASSWORD_MIN_LENGTH . ' y ' . PASSWORD_MAX_BYTES . ' caracteres.',
            400
        );
    }

    $clavesTriviales = [
        '12345678', '123456789', '1234567890', 'password', 'password123',
        'qwerty123', 'admin123', 'gameweek', 'gameweek2027', '00000000', '11111111',
    ];
    if (in_array(strtolower($password), $clavesTriviales, true)) {
        jsonError('Elige una contraseña menos predecible.', 400);
    }

    $tieneLetra = preg_match('/\p{L}/u', $password) === 1;
    $tieneNumeroOSimbolo = preg_match('/[\d\W_]/u', $password) === 1;
    if (!$tieneLetra || !$tieneNumeroOSimbolo) {
        jsonError('La contraseña debe combinar al menos letras y números o símbolos.', 400);
    }
}

/**
 * IP del cliente. Se usa REMOTE_ADDR a propósito: X-Forwarded-For lo controla el
 * cliente y permitiría saltarse el límite. Si la web va detrás de un proxy inverso,
 * configúralo a nivel de servidor (p. ej. mod_remoteip) para que REMOTE_ADDR sea la real.
 */
function obtenerIpCliente(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function hashEmailIntento(string $email): string
{
    return hash('sha256', $email);
}

/**
 * Devuelve cuántos segundos faltan para poder reintentar (0 = permitido).
 * Si $emailHash es null, cuenta todos los intentos de esa IP.
 */
function segundosHastaReintento(
    PDO $pdo,
    string $tipo,
    ?string $ip,
    ?string $emailHash,
    int $maxIntentos,
    int $ventanaMinutos
): int {
    $dbUsuarios = DB_NAME_USUARIOS;
    $sql        = "SELECT COUNT(*) AS total,
                          TIMESTAMPDIFF(SECOND, NOW(), MIN(fecha) + INTERVAL {$ventanaMinutos} MINUTE) AS restante
                   FROM `{$dbUsuarios}`.intentos_acceso
                   WHERE tipo = ? AND fecha >= NOW() - INTERVAL {$ventanaMinutos} MINUTE";
    $params     = [$tipo];

    if ($ip !== null) {
        $sql     .= ' AND ip = ?';
        $params[] = $ip;
    }

    if ($emailHash !== null) {
        $sql     .= ' AND email_hash = ?';
        $params[] = $emailHash;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $fila = $stmt->fetch();

    if ((int) $fila['total'] < $maxIntentos) {
        return 0;
    }

    return max(1, (int) $fila['restante']);
}

function calcularEsperaLogin(PDO $pdo, string $ip, string $emailHash): int
{
    $dbUsuarios = DB_NAME_USUARIOS;
    $ventana    = LOGIN_VENTANA_MINUTOS;
    $stmt       = $pdo->prepare(
        "SELECT
            SUM(CASE WHEN ip = ? AND email_hash = ? THEN 1 ELSE 0 END) AS total_cuenta,
            TIMESTAMPDIFF(SECOND, NOW(), MIN(CASE WHEN ip = ? AND email_hash = ? THEN fecha END) + INTERVAL {$ventana} MINUTE) AS rest_cuenta,
            SUM(CASE WHEN email_hash = ? THEN 1 ELSE 0 END) AS total_email,
            TIMESTAMPDIFF(SECOND, NOW(), MIN(CASE WHEN email_hash = ? THEN fecha END) + INTERVAL {$ventana} MINUTE) AS rest_email,
            SUM(CASE WHEN ip = ? THEN 1 ELSE 0 END) AS total_ip,
            TIMESTAMPDIFF(SECOND, NOW(), MIN(CASE WHEN ip = ? THEN fecha END) + INTERVAL {$ventana} MINUTE) AS rest_ip
         FROM `{$dbUsuarios}`.intentos_acceso
         WHERE tipo = 'login'
           AND fecha >= NOW() - INTERVAL {$ventana} MINUTE
           AND (ip = ? OR email_hash = ?)"
    );
    $stmt->execute([$ip, $emailHash, $ip, $emailHash, $emailHash, $emailHash, $ip, $ip, $ip, $emailHash]);
    $row = $stmt->fetch();
    if (!$row) {
        return 0;
    }

    $espera = 0;
    if ((int) ($row['total_cuenta'] ?? 0) >= LOGIN_MAX_FALLOS_CUENTA) {
        $espera = max($espera, max(1, (int) ($row['rest_cuenta'] ?? 1)));
    }
    if ((int) ($row['total_email'] ?? 0) >= LOGIN_MAX_FALLOS_EMAIL_GLOBAL) {
        $espera = max($espera, max(1, (int) ($row['rest_email'] ?? 1)));
    }
    if ((int) ($row['total_ip'] ?? 0) >= LOGIN_MAX_FALLOS_IP) {
        $espera = max($espera, max(1, (int) ($row['rest_ip'] ?? 1)));
    }

    return $espera;
}

function registrarIntento(PDO $pdo, string $tipo, string $ip, ?string $emailHash): void
{
    $dbUsuarios = DB_NAME_USUARIOS;
    $pdo->prepare("INSERT INTO `{$dbUsuarios}`.intentos_acceso (tipo, ip, email_hash) VALUES (?, ?, ?)")
        ->execute([$tipo, $ip, $emailHash]);

    // Limpieza ocasional acotada de registros antiguos (sin necesidad de cron)
    if (random_int(1, 50) === 1) {
        $pdo->exec("DELETE FROM `{$dbUsuarios}`.intentos_acceso WHERE fecha < NOW() - INTERVAL 1 DAY LIMIT 500");
    }
}

function limpiarIntentosFallidos(PDO $pdo, string $tipo, string $ip, string $emailHash): void
{
    $dbUsuarios = DB_NAME_USUARIOS;
    $pdo->prepare("DELETE FROM `{$dbUsuarios}`.intentos_acceso WHERE tipo = ? AND ip = ? AND email_hash = ?")
        ->execute([$tipo, $ip, $emailHash]);
}

function responderDemasiadosIntentos(int $segundos): never
{
    header('Retry-After: ' . $segundos);
    $minutos = (int) ceil($segundos / 60);
    $texto   = $minutos <= 1 ? 'un minuto' : "{$minutos} minutos";

    jsonError("Demasiados intentos. Inténtalo de nuevo en {$texto}.", 429, ['retry_after' => $segundos]);
}

/**
 * 1. GET action=status: consulta el estado de la sesión actual.
 */
function manejarEstadoSesion(): never
{
    requireHttpMethod('GET');

    $sessionUserId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    $csrfToken     = getCsrfToken();

    if ($sessionUserId === false || $sessionUserId <= 0) {
        releaseSessionLock();
        jsonResponse([
            'success'       => true,
            'authenticated' => false,
            'usuario'       => null,
            'csrf_token'    => $csrfToken,
        ]);
    }

    $usuario = obtenerUsuarioPublico(dbUsuarios(), $sessionUserId);
    if (!$usuario) {
        clearUserSession();
        iniciarSesionSegura();
        $nuevoCsrf = getCsrfToken();
        releaseSessionLock();
        jsonResponse([
            'success'       => true,
            'authenticated' => false,
            'usuario'       => null,
            'csrf_token'    => $nuevoCsrf,
        ]);
    }

    releaseSessionLock();
    jsonResponse([
        'success'       => true,
        'authenticated' => true,
        'usuario'       => $usuario,
        'csrf_token'    => $csrfToken,
    ]);
}

/**
 * 2. POST action=login: autentica al usuario y regenera la sesión.
 */
function manejarLogin(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');
    requireCsrfProtection();

    $email    = mb_strtolower(readStringField($data, 'email'));
    $password = readStringField($data, 'password', false);

    if ($email === '' || $password === '') {
        jsonError('Introduce tu correo electrónico y contraseña.', 400);
    }

    if (strlen($password) > 255) {
        jsonError('Correo electrónico o contraseña incorrectos.', 401);
    }

    // Límite de intentos: se comprueba ANTES de verificar la contraseña, para que un
    // atacante bloqueado no pueda seguir probando claves. Se cuentan también los fallos
    // con correos inexistentes, así el bloqueo no revela qué cuentas existen.
    $ip        = obtenerIpCliente();
    $emailHash = hashEmailIntento($email);

    $espera = calcularEsperaLogin($pdoUsuarios, $ip, $emailHash);
    if ($espera > 0) {
        responderDemasiadosIntentos($espera);
    }

    $dbUsuarios = DB_NAME_USUARIOS;
    $stmt       = $pdoUsuarios->prepare(
        "SELECT id, nombre, apellidos, email, telefono, fecha_nacimiento, nickname, fecha_registro, password_hash
         FROM `{$dbUsuarios}`.usuarios
         WHERE email = ?"
    );
    $stmt->execute([$email]);
    $userRow = $stmt->fetch();

    // Igualar tiempo de verificación incluso cuando el correo no existe
    $hashObjetivo = $userRow ? (string) $userRow['password_hash'] : DUMMY_PASSWORD_HASH;
    $passwordOk   = password_verify($password, $hashObjetivo);

    if (!$userRow || !$passwordOk) {
        registrarIntento($pdoUsuarios, 'login', $ip, $emailHash);
        jsonError('Correo electrónico o contraseña incorrectos.', 401);
    }

    $usuarioId = (int) $userRow['id'];
    if (password_needs_rehash((string) $userRow['password_hash'], PASSWORD_HASH_ALGO)) {
        $nuevoHash = password_hash($password, PASSWORD_HASH_ALGO);
        $pdoUsuarios->prepare("UPDATE `{$dbUsuarios}`.usuarios SET password_hash = ? WHERE id = ?")
            ->execute([$nuevoHash, $usuarioId]);
    }

    limpiarIntentosFallidos($pdoUsuarios, 'login', $ip, $emailHash);

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuarioId;
    $csrfToken = rotateCsrfToken();

    $usuarioPublico = [
        'id'               => $usuarioId,
        'nombre'           => $userRow['nombre'],
        'apellidos'        => $userRow['apellidos'],
        'email'            => $userRow['email'],
        'telefono'         => $userRow['telefono'],
        'fecha_nacimiento' => $userRow['fecha_nacimiento'],
        'nickname'         => $userRow['nickname'],
        'fecha_registro'   => $userRow['fecha_registro'],
    ];

    jsonResponse([
        'success'       => true,
        'mensaje'       => 'Sesión iniciada correctamente.',
        'authenticated' => true,
        'usuario'       => $usuarioPublico,
        'csrf_token'    => $csrfToken,
    ]);
}

/**
 * 3. POST action=register: crea una cuenta nueva e inicia sesión.
 */
function manejarRegistro(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');
    requireCsrfProtection();

    if (($data['acepta_privacidad'] ?? false) !== true) {
        jsonError('Debes aceptar la Política de Privacidad para crear tu cuenta.', 400);
    }

    $perfil   = validarCamposPerfil($data);
    $password = readStringField($data, 'password', false);

    if ($password === '') {
        jsonError('Introduce una contraseña para crear tu cuenta.', 400);
    }

    validarFortalezaPassword($password);

    // Límite de altas por IP para frenar la creación masiva de cuentas
    $ip     = obtenerIpCliente();
    $espera = segundosHastaReintento($pdoUsuarios, 'registro', $ip, null, REGISTRO_MAX_POR_IP, REGISTRO_VENTANA_MINUTOS);
    if ($espera > 0) {
        responderDemasiadosIntentos($espera);
    }
    registrarIntento($pdoUsuarios, 'registro', $ip, null);

    $dbUsuarios   = DB_NAME_USUARIOS;
    $passwordHash = password_hash($password, PASSWORD_HASH_ALGO);

    try {
        $stmtInsert = $pdoUsuarios->prepare(
            "INSERT INTO `{$dbUsuarios}`.usuarios (nombre, apellidos, email, password_hash, telefono, fecha_nacimiento, nickname)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtInsert->execute([
            $perfil['nombre'],
            $perfil['apellidos'],
            $perfil['email'],
            $passwordHash,
            $perfil['telefono'],
            $perfil['fecha_nacimiento'],
            $perfil['nickname'],
        ]);
    } catch (PDOException $e) {
        if (esErrorClaveDuplicada($e)) {
            jsonError('Ya existe una cuenta registrada con ese correo electrónico.', 409);
        }
        throw $e;
    }

    $nuevoUsuarioId = (int) $pdoUsuarios->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $nuevoUsuarioId;
    $csrfToken = rotateCsrfToken();

    jsonResponse([
        'success'       => true,
        'mensaje'       => 'Cuenta creada correctamente.',
        'authenticated' => true,
        'usuario'       => obtenerUsuarioPublico($pdoUsuarios, $nuevoUsuarioId),
        'csrf_token'    => $csrfToken,
    ], 201);
}

/**
 * 4. POST action=update_profile: actualiza datos personales y contraseña opcional.
 */
function manejarActualizarPerfil(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');
    requireCsrfProtection();

    $usuarioId     = requireAuthenticatedUserId('Debes iniciar sesión para editar tu perfil.');
    $perfil        = validarCamposPerfil($data);
    $dbUsuarios    = DB_NAME_USUARIOS;
    $dbOperaciones = DB_NAME_OPERACIONES;
    $dbPrograma    = DB_NAME_PROGRAMA;
    $ip            = obtenerIpCliente();
    $userKey       = hash('sha256', 'uid:' . $usuarioId);

    $espera = max(
        segundosHastaReintento($pdoUsuarios, 'perfil', $ip, $userKey, PERFIL_MAX_FALLOS, PERFIL_VENTANA_MINUTOS),
        segundosHastaReintento($pdoUsuarios, 'perfil', null, $userKey, PERFIL_MAX_FALLOS, PERFIL_VENTANA_MINUTOS)
    );
    if ($espera > 0) {
        responderDemasiadosIntentos($espera);
    }

    $stmtUser = $pdoUsuarios->prepare("SELECT id, email, password_hash FROM `{$dbUsuarios}`.usuarios WHERE id = ?");
    $stmtUser->execute([$usuarioId]);
    $userRow = $stmtUser->fetch();

    if (!$userRow) {
        clearUserSession();
        iniciarSesionSegura();
        jsonError(
            'La sesión ha caducado o el usuario no existe.',
            401,
            ['requiere_autenticacion' => true, 'csrf_token' => getCsrfToken()]
        );
    }

    // Impedir borrar el nickname si participa en algún torneo activo
    if ($perfil['nickname'] === null) {
        $stmtTorneoActivo = $pdoUsuarios->prepare(
            "SELECT 1
             FROM `{$dbOperaciones}`.inscripciones i
             INNER JOIN `{$dbPrograma}`.actividades a ON i.actividad_id = a.id
             WHERE i.usuario_id = ?
               AND i.estado IN ('confirmada', 'lista_espera')
               AND a.tipo = 'torneo'
               AND a.fecha_fin >= ?
             LIMIT 1"
        );
        $stmtTorneoActivo->execute([$usuarioId, date('Y-m-d H:i:s')]);
        if ($stmtTorneoActivo->fetch()) {
            jsonError('No puedes dejar tu nickname vacío mientras estés inscrito en un torneo activo.', 400);
        }
    }

    // Impedir modificar la fecha de nacimiento si incumple el PEGI de algún torneo activo
    $stmtTorneosPegi = $pdoUsuarios->prepare(
        "SELECT a.titulo, a.fecha_inicio, v.pegi
         FROM `{$dbOperaciones}`.inscripciones i
         INNER JOIN `{$dbPrograma}`.actividades a ON i.actividad_id = a.id
         INNER JOIN `{$dbOperaciones}`.torneos_detalle td ON a.id = td.actividad_id
         INNER JOIN `{$dbPrograma}`.videojuegos v ON td.videojuego_id = v.id
         WHERE i.usuario_id = ?
           AND i.estado IN ('confirmada', 'lista_espera')
           AND a.tipo = 'torneo'
           AND a.fecha_fin >= ?
           AND v.pegi > 0"
    );
    $stmtTorneosPegi->execute([$usuarioId, date('Y-m-d H:i:s')]);
    $nuevaFechaNac = new DateTimeImmutable($perfil['fecha_nacimiento']);
    foreach ($stmtTorneosPegi->fetchAll() as $torneo) {
        $fechaTorneo = new DateTimeImmutable((string) $torneo['fecha_inicio']);
        $diff        = $nuevaFechaNac->diff($fechaTorneo);
        $edad        = $diff->invert ? -1 : $diff->y;
        if ($edad < (int) $torneo['pegi']) {
            jsonError(
                "No puedes cambiar tu fecha de nacimiento porque dejarías de cumplir la edad mínima (PEGI {$torneo['pegi']}) para el torneo \"{$torneo['titulo']}\".",
                403
            );
        }
    }

    $camposSet = [
        'nombre = ?',
        'apellidos = ?',
        'email = ?',
        'telefono = ?',
        'fecha_nacimiento = ?',
        'nickname = ?',
    ];
    $valores = [
        $perfil['nombre'],
        $perfil['apellidos'],
        $perfil['email'],
        $perfil['telefono'],
        $perfil['fecha_nacimiento'],
        $perfil['nickname'],
    ];

    $passwordNueva  = readStringField($data, 'password_nueva', false);
    $passwordActual = readStringField($data, 'password_actual', false);
    $emailCambiado  = mb_strtolower((string) $userRow['email']) !== $perfil['email'];
    $passwordCambiada = $passwordNueva !== '';

    if ($emailCambiado || $passwordCambiada) {
        if ($passwordActual === '' || strlen($passwordActual) > 255 || !password_verify($passwordActual, $userRow['password_hash'])) {
            registrarIntento($pdoUsuarios, 'perfil', $ip, $userKey);
            jsonError('La contraseña actual es obligatoria y debe ser correcta para cambiar tu correo o contraseña.', 401);
        }
    }

    if ($passwordCambiada) {
        validarFortalezaPassword($passwordNueva);
        $camposSet[] = 'password_hash = ?';
        $valores[]   = password_hash($passwordNueva, PASSWORD_HASH_ALGO);
    }

    $valores[] = $usuarioId;

    try {
        $sqlUpdate  = "UPDATE `{$dbUsuarios}`.usuarios SET " . implode(', ', $camposSet) . ' WHERE id = ?';
        $stmtUpdate = $pdoUsuarios->prepare($sqlUpdate);
        $stmtUpdate->execute($valores);
    } catch (PDOException $e) {
        if (esErrorClaveDuplicada($e)) {
            registrarIntento($pdoUsuarios, 'perfil', $ip, $userKey);
            jsonError('Ya existe otra cuenta registrada con ese correo electrónico.', 409);
        }
        throw $e;
    }

    if ($emailCambiado || $passwordCambiada) {
        limpiarIntentosFallidos($pdoUsuarios, 'perfil', $ip, $userKey);
        session_regenerate_id(true);
        rotateCsrfToken();
    }

    jsonResponse([
        'success'       => true,
        'mensaje'       => 'Tus datos se han actualizado correctamente.',
        'authenticated' => true,
        'usuario'       => obtenerUsuarioPublico($pdoUsuarios, $usuarioId),
        'csrf_token'    => getCsrfToken(),
    ]);
}

/**
 * 5. POST action=delete_account: elimina la cuenta, limpia operaciones y promueve listas de espera.
 */
function manejarEliminarCuenta(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');
    requireCsrfProtection();

    $usuarioId     = requireAuthenticatedUserId('Debes iniciar sesión para eliminar tu cuenta.');
    $password      = readStringField($data, 'password', false);
    $dbUsuarios    = DB_NAME_USUARIOS;
    $dbPrograma    = DB_NAME_PROGRAMA;
    $dbOperaciones = DB_NAME_OPERACIONES;
    $ip            = obtenerIpCliente();
    $userKey       = hash('sha256', 'uid:' . $usuarioId);

    if ($password === '') {
        jsonError('Introduce tu contraseña actual para confirmar la eliminación de tu cuenta.', 400);
    }

    if (strlen($password) > 255) {
        jsonError('La contraseña introducida no es correcta.', 401);
    }

    $espera = max(
        segundosHastaReintento($pdoUsuarios, 'baja', $ip, $userKey, BAJA_MAX_FALLOS, BAJA_VENTANA_MINUTOS),
        segundosHastaReintento($pdoUsuarios, 'baja', null, $userKey, BAJA_MAX_FALLOS, BAJA_VENTANA_MINUTOS)
    );
    if ($espera > 0) {
        responderDemasiadosIntentos($espera);
    }

    $pdoUsuarios->beginTransaction();

    // Identificar todas las actividades activas (confirmadas o en espera) para bloquearlas en orden determinista
    $stmtActivas = $pdoUsuarios->prepare(
        "SELECT DISTINCT i.actividad_id
         FROM `{$dbOperaciones}`.inscripciones i
         INNER JOIN `{$dbPrograma}`.actividades a ON i.actividad_id = a.id
         WHERE i.usuario_id = ?
           AND i.estado IN ('confirmada', 'lista_espera')
           AND a.fecha_fin >= ?
         ORDER BY i.actividad_id ASC"
    );
    $stmtActivas->execute([$usuarioId, date('Y-m-d H:i:s')]);
    $actIdsAfectadas = array_map('intval', $stmtActivas->fetchAll(PDO::FETCH_COLUMN));

    $aforosPorAct = [];
    if ($actIdsAfectadas !== []) {
        $placeholders = implode(',', array_fill(0, count($actIdsAfectadas), '?'));
        $stmtLockActs = $pdoUsuarios->prepare(
            "SELECT id, aforo_maximo FROM `{$dbPrograma}`.actividades WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE"
        );
        $stmtLockActs->execute($actIdsAfectadas);
        foreach ($stmtLockActs->fetchAll() as $actRow) {
            $aforosPorAct[(int) $actRow['id']] = $actRow['aforo_maximo'] !== null
                ? (int) $actRow['aforo_maximo']
                : null;
        }
    }

    $stmtUser = $pdoUsuarios->prepare("SELECT id, password_hash FROM `{$dbUsuarios}`.usuarios WHERE id = ? FOR UPDATE");
    $stmtUser->execute([$usuarioId]);
    $userRow = $stmtUser->fetch();

    if (!$userRow) {
        $pdoUsuarios->rollBack();
        clearUserSession();
        iniciarSesionSegura();
        jsonError(
            'La sesión ha caducado o la cuenta ya no existe.',
            401,
            ['authenticated' => false, 'requiere_autenticacion' => true, 'csrf_token' => getCsrfToken()]
        );
    }

    if (!password_verify($password, $userRow['password_hash'])) {
        $pdoUsuarios->rollBack();
        registrarIntento($pdoUsuarios, 'baja', $ip, $userKey);
        jsonError('La contraseña introducida no es correcta.', 401);
    }

    // Reevaluar bajo lock qué actividades quedaron realmente confirmadas para este usuario
    $stmtConfirmadasLock = $pdoUsuarios->prepare(
        "SELECT actividad_id, estado
         FROM `{$dbOperaciones}`.inscripciones
         WHERE usuario_id = ?
         FOR UPDATE"
    );
    $stmtConfirmadasLock->execute([$usuarioId]);
    $confirmadasReales = [];
    foreach ($stmtConfirmadasLock->fetchAll() as $inscRow) {
        $actId = (int) $inscRow['actividad_id'];
        if ($inscRow['estado'] === 'confirmada' && array_key_exists($actId, $aforosPorAct)) {
            $confirmadasReales[$actId] = $aforosPorAct[$actId];
        }
    }

    // Limpiar registros dependientes en gw_operaciones antes de eliminar el usuario
    $pdoUsuarios->prepare("DELETE FROM `{$dbOperaciones}`.asistencias WHERE usuario_id = ?")->execute([$usuarioId]);
    $pdoUsuarios->prepare("DELETE FROM `{$dbOperaciones}`.inscripciones WHERE usuario_id = ?")->execute([$usuarioId]);
    $pdoUsuarios->prepare("DELETE FROM `{$dbUsuarios}`.usuarios WHERE id = ?")->execute([$usuarioId]);

    foreach ($confirmadasReales as $actId => $aforoMax) {
        promoverSiguienteListaEspera($pdoUsuarios, $actId, $aforoMax);
    }

    $pdoUsuarios->commit();
    clearUserSession();
    iniciarSesionSegura();

    jsonResponse([
        'success'       => true,
        'authenticated' => false,
        'mensaje'       => 'Tu cuenta ha sido eliminada definitivamente.',
        'csrf_token'    => getCsrfToken(),
    ]);
}

/**
 * 6. POST action=logout: cierra la sesión activa.
 */
function manejarLogout(): never
{
    requireHttpMethod('POST');
    requireCsrfProtection();

    clearUserSession();
    iniciarSesionSegura();

    jsonResponse([
        'success'       => true,
        'authenticated' => false,
        'mensaje'       => 'Sesión cerrada correctamente.',
        'csrf_token'    => getCsrfToken(),
    ]);
}

$pdoUsuarios = null;
$data        = getRequestData();
$action      = isset($_GET['action'])
    ? readStringField($_GET, 'action')
    : readStringField($data, 'action');

try {
    match ($action) {
        'status'         => manejarEstadoSesion(),
        'login'          => manejarLogin($pdoUsuarios = dbUsuarios(), $data),
        'register'       => manejarRegistro($pdoUsuarios = dbUsuarios(), $data),
        'update_profile' => manejarActualizarPerfil($pdoUsuarios = dbUsuarios(), $data),
        'delete_account' => manejarEliminarCuenta($pdoUsuarios = dbUsuarios(), $data),
        'logout'         => manejarLogout(),
        default          => jsonError('Acción no válida.', 400),
    };
} catch (Throwable $e) {
    if ($pdoUsuarios instanceof PDO && $pdoUsuarios->inTransaction()) {
        $pdoUsuarios->rollBack();
    }
    error_log('[api/auth.php] ' . $e->getMessage());
    jsonError('Error interno en el servidor de autenticación.', 500);
}