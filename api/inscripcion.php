<?php
declare(strict_types=1);

// api/inscripcion.php
define('GW_APP', true);
require_once __DIR__ . '/../includes/db.php';

requireHttpMethod('POST');
requireCsrfProtection();

const MAX_INTENTOS_CODIGO_ACCESO = 5;

/**
 * Valida y normaliza los datos de entrada de la solicitud de inscripción.
 *
 * @return array{actividad_id: int, nickname: string, nombre_equipo: string}
 */
function validarDatosInscripcion(array $data): array
{
    $actividadId  = filter_var($data['actividad_id'] ?? null, FILTER_VALIDATE_INT);
    $nickname     = readStringField($data, 'nickname');
    $nombreEquipo = readStringField($data, 'nombre_equipo');

    if ($actividadId === false || $actividadId <= 0) {
        jsonError('El campo actividad_id es obligatorio.', 400);
    }

    if ($nickname !== '' && mb_strlen($nickname) > 50) {
        jsonError('El nickname no puede superar los 50 caracteres.', 400);
    }

    if ($nombreEquipo !== '' && mb_strlen($nombreEquipo) > 100) {
        jsonError('El nombre del equipo no puede superar los 100 caracteres.', 400);
    }

    return [
        'actividad_id'  => $actividadId,
        'nickname'      => $nickname,
        'nombre_equipo' => $nombreEquipo,
    ];
}

/**
 * Genera un código de acceso único por actividad (p. ej. GW-03-A9F1C2).
 */
function generarCodigoAcceso(int $actividadId): string
{
    return sprintf('GW-%02d-%s', $actividadId, strtoupper(bin2hex(random_bytes(3))));
}

/**
 * Comprueba si una excepción PDO corresponde a una colisión en la clave única codigo_acceso.
 */
function esColisionCodigoAcceso(PDOException $e): bool
{
    $esDuplicado = $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062;
    return $esDuplicado && str_contains($e->getMessage(), 'codigo_acceso');
}

/**
 * Valida los requisitos específicos de torneos (edad mínima PEGI y nickname obligatorio).
 */
function validarElegibilidadTorneo(
    PDO $pdoOperaciones,
    array $actividad,
    array $usuario,
    string $nicknameSolicitado
): ?string {
    $dbUsuarios     = DB_NAME_USUARIOS;
    $nicknameActual = $usuario['nickname'] ?? null;

    if (!empty($actividad['pegi'])) {
        if (empty($usuario['fecha_nacimiento'])) {
            $pdoOperaciones->rollBack();
            jsonError('Tu perfil no tiene fecha de nacimiento registrada para verificar la edad PEGI.', 400);
        }

        $nacimiento  = new DateTimeImmutable($usuario['fecha_nacimiento']);
        $fechaTorneo = new DateTimeImmutable($actividad['fecha_inicio']);
        $diff        = $nacimiento->diff($fechaTorneo);
        $edad        = $diff->invert ? -1 : $diff->y;

        if ($edad < (int) $actividad['pegi']) {
            $pdoOperaciones->rollBack();
            jsonError(
                "No cumples la edad mínima requerida (PEGI {$actividad['pegi']}) para participar en {$actividad['videojuego_nombre']}.",
                403
            );
        }
    }

    if ($nicknameSolicitado !== '' && $nicknameSolicitado !== $nicknameActual) {
        $stmtNick = $pdoOperaciones->prepare("UPDATE `{$dbUsuarios}`.usuarios SET nickname = ? WHERE id = ?");
        $stmtNick->execute([$nicknameSolicitado, (int) $usuario['id']]);
        $nicknameActual = $nicknameSolicitado;
    }

    if (empty($nicknameActual)) {
        $pdoOperaciones->rollBack();
        jsonError(
            'Para apuntarte a un torneo necesitas indicar tu Nickname / Gamer Tag.',
            422,
            ['requiere_nickname' => true]
        );
    }

    return $nicknameActual;
}

/**
 * Calcula si la inscripción entra como confirmada o en lista de espera y su posición.
 *
 * @return array{estado: string, posicion: ?int}
 */
function determinarEstadoYPosicionAforo(PDO $pdoOperaciones, int $actividadId, ?int $aforoMaximo): array
{
    if ($aforoMaximo === null) {
        return ['estado' => 'confirmada', 'posicion' => null];
    }

    $dbOperaciones = DB_NAME_OPERACIONES;

    $stmtConteos = $pdoOperaciones->prepare(
        "SELECT
            COALESCE(SUM(estado = 'confirmada'), 0) AS confirmadas,
            COALESCE(SUM(estado = 'lista_espera'), 0) AS en_espera
         FROM `{$dbOperaciones}`.inscripciones
         WHERE actividad_id = ?
           AND estado IN ('confirmada', 'lista_espera')"
    );
    $stmtConteos->execute([$actividadId]);
    $conteos        = $stmtConteos->fetch();
    $plazasOcupadas = (int) ($conteos['confirmadas'] ?? 0);

    if ($plazasOcupadas < $aforoMaximo) {
        return ['estado' => 'confirmada', 'posicion' => null];
    }

    $posicionListaEspera = ((int) ($conteos['en_espera'] ?? 0)) + 1;

    return [
        'estado'   => 'lista_espera',
        'posicion' => $posicionListaEspera,
    ];
}

/**
 * Reactiva una inscripción cancelada o crea una nueva garantizando unicidad de codigo_acceso.
 *
 * @return array{id: int, codigo_acceso: string}
 */
function persistirInscripcion(
    PDO $pdoOperaciones,
    int $usuarioId,
    int $actividadId,
    ?string $equipoFinal,
    string $estadoInscripcion,
    ?int $inscripcionPreviaId
): array {
    $dbOperaciones = DB_NAME_OPERACIONES;

    for ($intento = 0; $intento < MAX_INTENTOS_CODIGO_ACCESO; $intento++) {
        $codigoAcceso = generarCodigoAcceso($actividadId);

        try {
            if ($inscripcionPreviaId !== null) {
                $stmtReactivar = $pdoOperaciones->prepare(
                    "UPDATE `{$dbOperaciones}`.inscripciones
                     SET nombre_equipo = ?, fecha_inscripcion = CURRENT_TIMESTAMP, estado = ?, codigo_acceso = ?
                     WHERE id = ?"
                );
                $stmtReactivar->execute([
                    $equipoFinal,
                    $estadoInscripcion,
                    $codigoAcceso,
                    $inscripcionPreviaId,
                ]);

                // Desvincular asistencias previas para no heredar check-ins antiguos en el mismo id
                $pdoOperaciones->prepare(
                    "UPDATE `{$dbOperaciones}`.asistencias SET inscripcion_id = NULL WHERE inscripcion_id = ?"
                )->execute([$inscripcionPreviaId]);

                return [
                    'id'            => $inscripcionPreviaId,
                    'codigo_acceso' => $codigoAcceso,
                ];
            }

            $stmtInsert = $pdoOperaciones->prepare(
                "INSERT INTO `{$dbOperaciones}`.inscripciones (usuario_id, actividad_id, nombre_equipo, estado, codigo_acceso)
                 VALUES (?, ?, ?, ?, ?)"
            );
            $stmtInsert->execute([
                $usuarioId,
                $actividadId,
                $equipoFinal,
                $estadoInscripcion,
                $codigoAcceso,
            ]);

            return [
                'id'            => (int) $pdoOperaciones->lastInsertId(),
                'codigo_acceso' => $codigoAcceso,
            ];
        } catch (PDOException $e) {
            if (esColisionCodigoAcceso($e) && $intento < MAX_INTENTOS_CODIGO_ACCESO - 1) {
                continue;
            }
            throw $e;
        }
    }

    throw new RuntimeException('No se pudo generar un código de acceso único tras varios intentos.');
}

/**
 * Orquesta la transacción completa de inscripción respetando el orden de bloqueo
 * (actividades -> usuarios -> inscripciones) para evitar interbloqueos.
 */
function ejecutarInscripcionActividad(PDO $pdoOperaciones, int $usuarioId, array $datos): array
{
    $dbUsuarios    = DB_NAME_USUARIOS;
    $dbPrograma    = DB_NAME_PROGRAMA;
    $dbOperaciones = DB_NAME_OPERACIONES;
    $actividadId   = $datos['actividad_id'];

    $pdoOperaciones->beginTransaction();

    // 1. Bloquear únicamente la actividad en gw_programa para serializar el control de aforo sin bloquear videojuegos
    $stmtAct = $pdoOperaciones->prepare(
        "SELECT id, titulo, tipo, fecha_inicio, fecha_fin, aforo_maximo, requiere_inscripcion
         FROM `{$dbPrograma}`.actividades
         WHERE id = ?
         FOR UPDATE"
    );
    $stmtAct->execute([$actividadId]);
    $actividad = $stmtAct->fetch();

    if (!$actividad) {
        $pdoOperaciones->rollBack();
        jsonError('La actividad indicada no existe.', 404);
    }

    if ((int) $actividad['requiere_inscripcion'] === 0) {
        $pdoOperaciones->rollBack();
        jsonError('Esta actividad es de acceso libre y no requiere inscripción previa.', 400);
    }

    if ($actividad['aforo_maximo'] !== null && (int) $actividad['aforo_maximo'] <= 0) {
        $pdoOperaciones->rollBack();
        jsonError('Esta actividad no dispone de plazas habilitadas para inscripción.', 400);
    }

    if (new DateTimeImmutable($actividad['fecha_inicio']) <= new DateTimeImmutable()) {
        $pdoOperaciones->rollBack();
        jsonError('El plazo de inscripción ha cerrado porque la actividad ya ha comenzado o finalizado.', 400);
    }

    if ($actividad['tipo'] === 'torneo') {
        $stmtTorneo = $pdoOperaciones->prepare(
            "SELECT td.formato, v.nombre AS videojuego_nombre, v.pegi
             FROM `{$dbOperaciones}`.torneos_detalle td
             LEFT JOIN `{$dbPrograma}`.videojuegos v ON td.videojuego_id = v.id
             WHERE td.actividad_id = ?
             LIMIT 1"
        );
        $stmtTorneo->execute([$actividadId]);
        $torneoInfo = $stmtTorneo->fetch();
        $actividad['formato']           = $torneoInfo['formato'] ?? null;
        $actividad['videojuego_nombre'] = $torneoInfo['videojuego_nombre'] ?? null;
        $actividad['pegi']              = $torneoInfo['pegi'] ?? null;
    }

    // 2. Verificar existencia del usuario en gw_usuarios
    $stmtUser = $pdoOperaciones->prepare(
        "SELECT id, fecha_nacimiento, nickname FROM `{$dbUsuarios}`.usuarios WHERE id = ? FOR UPDATE"
    );
    $stmtUser->execute([$usuarioId]);
    $usuario = $stmtUser->fetch();

    if (!$usuario) {
        $pdoOperaciones->rollBack();
        clearUserSession();
        jsonError(
            'La sesión ha caducado o el usuario no existe. Inicia sesión de nuevo.',
            401,
            ['requiere_autenticacion' => true]
        );
    }

    // 3. Validaciones específicas de torneos (PEGI + Nickname)
    $nicknameActual = $usuario['nickname'];
    if ($actividad['tipo'] === 'torneo') {
        $nicknameActual = validarElegibilidadTorneo($pdoOperaciones, $actividad, $usuario, $datos['nickname']);
    }

    // 4. Comprobar inscripción previa en gw_operaciones
    $stmtPrev = $pdoOperaciones->prepare(
        "SELECT id, estado
         FROM `{$dbOperaciones}`.inscripciones
         WHERE usuario_id = ? AND actividad_id = ?
         ORDER BY (estado = 'cancelada') ASC, id DESC
         LIMIT 1
         FOR UPDATE"
    );
    $stmtPrev->execute([$usuarioId, $actividadId]);
    $inscripcionPrevia = $stmtPrev->fetch();

    if ($inscripcionPrevia && $inscripcionPrevia['estado'] !== 'cancelada') {
        $pdoOperaciones->rollBack();
        jsonError('Ya tienes una inscripción activa en esta actividad.', 409);
    }

    // 5. Determinar plaza confirmada o lista de espera
    $aforoMaximo = $actividad['aforo_maximo'] !== null ? (int) $actividad['aforo_maximo'] : null;
    $asignacion  = determinarEstadoYPosicionAforo($pdoOperaciones, $actividadId, $aforoMaximo);
    $equipoFinal = ($actividad['tipo'] === 'torneo' && $datos['nombre_equipo'] !== '')
        ? $datos['nombre_equipo']
        : null;

    // 6. Guardar o reactivar la inscripción
    $registro = persistirInscripcion(
        $pdoOperaciones,
        $usuarioId,
        $actividadId,
        $equipoFinal,
        $asignacion['estado'],
        $inscripcionPrevia ? (int) $inscripcionPrevia['id'] : null
    );

    $pdoOperaciones->commit();

    $mensaje = $asignacion['estado'] === 'confirmada'
        ? 'Inscripción confirmada correctamente.'
        : "El aforo está completo. Has quedado apuntado en lista de espera (posición #{$asignacion['posicion']}).";

    return [
        'success'               => true,
        'mensaje'               => $mensaje,
        'inscripcion_id'        => $registro['id'],
        'actividad_id'          => $actividadId,
        'codigo_acceso'         => $registro['codigo_acceso'],
        'estado'                => $asignacion['estado'],
        'posicion_lista_espera' => $asignacion['posicion'],
        'actividad'             => $actividad['titulo'],
        'nickname'              => $nicknameActual,
    ];
}

$usuarioId      = requireAuthenticatedUserId('Debes iniciar sesión o registrarte para inscribirte en una actividad.');
$pdoOperaciones = dbOperaciones();
$datos          = validarDatosInscripcion(getRequestData());

try {
    $respuesta = ejecutarInscripcionActividad($pdoOperaciones, $usuarioId, $datos);
    jsonResponse($respuesta, 201);
} catch (Throwable $e) {
    if ($pdoOperaciones->inTransaction()) {
        $pdoOperaciones->rollBack();
    }
    error_log('[api/inscripcion.php] ' . $e->getMessage());
    jsonError('Error interno al procesar la inscripción.', 500);
}