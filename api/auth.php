<?php
declare(strict_types=1);

// api/auth.php
require_once __DIR__ . '/../includes/db.php';

const PASSWORD_MIN_LENGTH = 8;

// Límite de intentos (tabla gw_usuarios.intentos_acceso)
const LOGIN_VENTANA_MINUTOS    = 15;
const LOGIN_MAX_FALLOS_CUENTA  = 5;   // fallos por IP + correo dentro de la ventana
const LOGIN_MAX_FALLOS_IP      = 30;  // fallos por IP (margen para redes compartidas, p. ej. un aula)
const REGISTRO_VENTANA_MINUTOS = 60;
const REGISTRO_MAX_POR_IP      = 20;  // registros por IP dentro de la ventana

/**
 * Obtiene los datos públicos del usuario autenticado (gw_usuarios).
 */
function obtenerUsuarioPublico(PDO $pdoUsuarios, int $usuarioId): ?array
{
    $stmt = $pdoUsuarios->prepare(
        'SELECT id, nombre, apellidos, email, telefono, fecha_nacimiento, nickname, fecha_registro
         FROM usuarios
         WHERE id = ?'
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
    $nombre          = trim((string) ($data['nombre'] ?? ''));
    $apellidos       = trim((string) ($data['apellidos'] ?? ''));
    $email           = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $fechaNacimiento = trim((string) ($data['fecha_nacimiento'] ?? ''));
    $telefonoRaw     = trim((string) ($data['telefono'] ?? ''));
    $telefono        = $telefonoRaw !== '' ? $telefonoRaw : null;
    $nicknameRaw     = trim((string) ($data['nickname'] ?? ''));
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
    string $ip,
    ?string $emailHash,
    int $maxIntentos,
    int $ventanaMinutos
): int {
    $sql = 'SELECT COUNT(*) AS total,
                   TIMESTAMPDIFF(SECOND, NOW(), MIN(fecha) + INTERVAL ' . $ventanaMinutos . ' MINUTE) AS restante
            FROM intentos_acceso
            WHERE tipo = ? AND ip = ? AND fecha >= NOW() - INTERVAL ' . $ventanaMinutos . ' MINUTE';
    $params = [$tipo, $ip];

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

function registrarIntento(PDO $pdo, string $tipo, string $ip, ?string $emailHash): void
{
    $pdo->prepare('INSERT INTO intentos_acceso (tipo, ip, email_hash) VALUES (?, ?, ?)')
        ->execute([$tipo, $ip, $emailHash]);

    // Limpieza ocasional de registros antiguos (sin necesidad de cron)
    if (random_int(1, 50) === 1) {
        $pdo->exec('DELETE FROM intentos_acceso WHERE fecha < NOW() - INTERVAL 1 DAY');
    }
}

function limpiarIntentosFallidos(PDO $pdo, string $tipo, string $ip, string $emailHash): void
{
    $pdo->prepare('DELETE FROM intentos_acceso WHERE tipo = ? AND ip = ? AND email_hash = ?')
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
function manejarEstadoSesion(PDO $pdoUsuarios): never
{
    requireHttpMethod('GET');

    $sessionUserId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    if ($sessionUserId === false || $sessionUserId <= 0) {
        jsonResponse([
            'success'       => true,
            'authenticated' => false,
            'usuario'       => null,
        ]);
    }

    $usuario = obtenerUsuarioPublico($pdoUsuarios, $sessionUserId);
    if (!$usuario) {
        clearUserSession();
        jsonResponse([
            'success'       => true,
            'authenticated' => false,
            'usuario'       => null,
        ]);
    }

    jsonResponse([
        'success'       => true,
        'authenticated' => true,
        'usuario'       => $usuario,
    ]);
}

/**
 * 2. POST action=login: autentica al usuario y regenera la sesión.
 */
function manejarLogin(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');

    $email    = mb_strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');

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

    $espera = max(
        segundosHastaReintento($pdoUsuarios, 'login', $ip, $emailHash, LOGIN_MAX_FALLOS_CUENTA, LOGIN_VENTANA_MINUTOS),
        segundosHastaReintento($pdoUsuarios, 'login', $ip, null, LOGIN_MAX_FALLOS_IP, LOGIN_VENTANA_MINUTOS)
    );
    if ($espera > 0) {
        responderDemasiadosIntentos($espera);
    }

    $stmt = $pdoUsuarios->prepare('SELECT id, password_hash FROM usuarios WHERE email = ?');
    $stmt->execute([$email]);
    $userRow = $stmt->fetch();

    if (!$userRow || !password_verify($password, $userRow['password_hash'])) {
        registrarIntento($pdoUsuarios, 'login', $ip, $emailHash);
        jsonError('Correo electrónico o contraseña incorrectos.', 401);
    }

    limpiarIntentosFallidos($pdoUsuarios, 'login', $ip, $emailHash);

    session_regenerate_id(true);
    $usuarioId              = (int) $userRow['id'];
    $_SESSION['usuario_id'] = $usuarioId;

    jsonResponse([
        'success'       => true,
        'mensaje'       => 'Sesión iniciada correctamente.',
        'authenticated' => true,
        'usuario'       => obtenerUsuarioPublico($pdoUsuarios, $usuarioId),
    ]);
}

/**
 * 3. POST action=register: crea una cuenta nueva e inicia sesión.
 */
function manejarRegistro(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');

    $perfil   = validarCamposPerfil($data);
    $password = (string) ($data['password'] ?? '');

    if ($password === '') {
        jsonError('Introduce una contraseña para crear tu cuenta.', 400);
    }

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH || strlen($password) > 255) {
        jsonError('La contraseña debe tener entre ' . PASSWORD_MIN_LENGTH . ' y 255 caracteres.', 400);
    }

    // Límite de altas por IP para frenar la creación masiva de cuentas
    $ip     = obtenerIpCliente();
    $espera = segundosHastaReintento($pdoUsuarios, 'registro', $ip, null, REGISTRO_MAX_POR_IP, REGISTRO_VENTANA_MINUTOS);
    if ($espera > 0) {
        responderDemasiadosIntentos($espera);
    }
    registrarIntento($pdoUsuarios, 'registro', $ip, null);

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmtInsert = $pdoUsuarios->prepare(
            'INSERT INTO usuarios (nombre, apellidos, email, password_hash, telefono, fecha_nacimiento, nickname)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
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

    jsonResponse([
        'success'       => true,
        'mensaje'       => 'Cuenta creada correctamente.',
        'authenticated' => true,
        'usuario'       => obtenerUsuarioPublico($pdoUsuarios, $nuevoUsuarioId),
    ], 201);
}

/**
 * 4. POST action=update_profile: actualiza datos personales y contraseña opcional.
 */
function manejarActualizarPerfil(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');

    $usuarioId     = requireAuthenticatedUserId('Debes iniciar sesión para editar tu perfil.');
    $perfil        = validarCamposPerfil($data);
    $dbOperaciones = DB_NAME_OPERACIONES;
    $dbPrograma    = DB_NAME_PROGRAMA;

    $stmtUser = $pdoUsuarios->prepare('SELECT id, password_hash FROM usuarios WHERE id = ?');
    $stmtUser->execute([$usuarioId]);
    $userRow = $stmtUser->fetch();

    if (!$userRow) {
        clearUserSession();
        jsonError('La sesión ha caducado o el usuario no existe.', 401, ['requiere_autenticacion' => true]);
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

    $passwordNueva  = (string) ($data['password_nueva'] ?? '');
    $passwordActual = (string) ($data['password_actual'] ?? '');

    if ($passwordNueva !== '') {
        if ($passwordActual === '' || strlen($passwordActual) > 255 || !password_verify($passwordActual, $userRow['password_hash'])) {
            jsonError('La contraseña actual no es correcta.', 401);
        }
        if (mb_strlen($passwordNueva) < PASSWORD_MIN_LENGTH || strlen($passwordNueva) > 255) {
            jsonError('La nueva contraseña debe tener entre ' . PASSWORD_MIN_LENGTH . ' y 255 caracteres.', 400);
        }
        $camposSet[] = 'password_hash = ?';
        $valores[]   = password_hash($passwordNueva, PASSWORD_DEFAULT);
    }

    $valores[] = $usuarioId;

    try {
        $sqlUpdate  = 'UPDATE usuarios SET ' . implode(', ', $camposSet) . ' WHERE id = ?';
        $stmtUpdate = $pdoUsuarios->prepare($sqlUpdate);
        $stmtUpdate->execute($valores);
    } catch (PDOException $e) {
        if (esErrorClaveDuplicada($e)) {
            jsonError('Ya existe otra cuenta registrada con ese correo electrónico.', 409);
        }
        throw $e;
    }

    jsonResponse([
        'success'       => true,
        'mensaje'       => 'Tus datos se han actualizado correctamente.',
        'authenticated' => true,
        'usuario'       => obtenerUsuarioPublico($pdoUsuarios, $usuarioId),
    ]);
}

/**
 * 5. POST action=delete_account: elimina la cuenta, limpia operaciones y promueve listas de espera.
 */
function manejarEliminarCuenta(PDO $pdoUsuarios, array $data): never
{
    requireHttpMethod('POST');

    $usuarioId     = requireAuthenticatedUserId('Debes iniciar sesión para eliminar tu cuenta.');
    $password      = (string) ($data['password'] ?? '');
    $dbUsuarios    = DB_NAME_USUARIOS;
    $dbPrograma    = DB_NAME_PROGRAMA;
    $dbOperaciones = DB_NAME_OPERACIONES;

    if ($password === '') {
        jsonError('Introduce tu contraseña actual para confirmar la eliminación de tu cuenta.', 400);
    }

    if (strlen($password) > 255) {
        jsonError('La contraseña introducida no es correcta.', 401);
    }

    $pdoUsuarios->beginTransaction();

    // Identificar actividades confirmadas futuras para promover lista de espera en orden determinista
    $stmtConfirmadas = $pdoUsuarios->prepare(
        "SELECT DISTINCT i.actividad_id
         FROM `{$dbOperaciones}`.inscripciones i
         INNER JOIN `{$dbPrograma}`.actividades a ON i.actividad_id = a.id
         WHERE i.usuario_id = ?
           AND i.estado = 'confirmada'
           AND a.fecha_fin >= ?
         ORDER BY i.actividad_id ASC"
    );
    $stmtConfirmadas->execute([$usuarioId, date('Y-m-d H:i:s')]);
    $actIdsAfectadas = array_map('intval', $stmtConfirmadas->fetchAll(PDO::FETCH_COLUMN));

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
        jsonError('La cuenta ya no existe.', 404, ['authenticated' => false]);
    }

    if (!password_verify($password, $userRow['password_hash'])) {
        $pdoUsuarios->rollBack();
        jsonError('La contraseña introducida no es correcta.', 401);
    }

    // Limpiar registros dependientes en gw_operaciones antes de eliminar el usuario
    $pdoUsuarios->prepare("DELETE FROM `{$dbOperaciones}`.asistencias WHERE usuario_id = ?")->execute([$usuarioId]);
    $pdoUsuarios->prepare("DELETE FROM `{$dbOperaciones}`.inscripciones WHERE usuario_id = ?")->execute([$usuarioId]);
    $pdoUsuarios->prepare("DELETE FROM `{$dbUsuarios}`.usuarios WHERE id = ?")->execute([$usuarioId]);

    foreach ($aforosPorAct as $actId => $aforoMax) {
        promoverSiguienteListaEspera($pdoUsuarios, $actId, $aforoMax);
    }

    $pdoUsuarios->commit();
    clearUserSession();

    jsonResponse([
        'success'       => true,
        'authenticated' => false,
        'mensaje'       => 'Tu cuenta ha sido eliminada definitivamente.',
    ]);
}

/**
 * 6. POST action=logout: cierra la sesión activa.
 */
function manejarLogout(): never
{
    requireHttpMethod('POST');

    clearUserSession();
    jsonResponse([
        'success'       => true,
        'authenticated' => false,
        'mensaje'       => 'Sesión cerrada correctamente.',
    ]);
}

$pdoUsuarios = dbUsuarios();
$data        = getRequestData();
$action      = trim((string) ($_GET['action'] ?? $data['action'] ?? ''));

try {
    match ($action) {
        'status'         => manejarEstadoSesion($pdoUsuarios),
        'login'          => manejarLogin($pdoUsuarios, $data),
        'register'       => manejarRegistro($pdoUsuarios, $data),
        'update_profile' => manejarActualizarPerfil($pdoUsuarios, $data),
        'delete_account' => manejarEliminarCuenta($pdoUsuarios, $data),
        'logout'         => manejarLogout(),
        default          => jsonError('Acción no válida.', 400),
    };
} catch (Throwable $e) {
    if ($pdoUsuarios->inTransaction()) {
        $pdoUsuarios->rollBack();
    }
    error_log('[api/auth.php] ' . $e->getMessage());
    jsonError('Error interno en el servidor de autenticación.', 500);
}