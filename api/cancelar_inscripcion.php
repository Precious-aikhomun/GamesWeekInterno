<?php
declare(strict_types=1);

// api/cancelar_inscripcion.php
define('GW_APP', true);
require_once __DIR__ . '/../includes/db.php';

requireHttpMethod('POST');
requireCsrfProtection();

/**
 * Valida y normaliza los identificadores recibidos para localizar la inscripción.
 *
 * @return array{inscripcion_id: ?int, actividad_id: ?int}
 */
function validarParametrosCancelacion(array $data): array
{
    $inscripcionRaw = filter_var($data['inscripcion_id'] ?? null, FILTER_VALIDATE_INT);
    $actividadRaw   = filter_var($data['actividad_id'] ?? null, FILTER_VALIDATE_INT);

    $inscripcionId = ($inscripcionRaw !== false && $inscripcionRaw > 0) ? $inscripcionRaw : null;
    $actividadId   = ($actividadRaw !== false && $actividadRaw > 0) ? $actividadRaw : null;

    if ($inscripcionId === null && $actividadId === null) {
        jsonError('Debes indicar inscripcion_id o actividad_id.', 400);
    }

    return [
        'inscripcion_id' => $inscripcionId,
        'actividad_id'   => $actividadId,
    ];
}

/**
 * Localiza sin bloqueo la inscripción perteneciente al usuario para respetar el orden de locks.
 *
 * @return array{id: int, actividad_id: int}
 */
function localizarInscripcionUsuario(
    PDO $pdoOperaciones,
    int $usuarioId,
    ?int $inscripcionId,
    ?int $actividadId
): array {
    $dbOperaciones = DB_NAME_OPERACIONES;

    if ($inscripcionId !== null) {
        $stmt = $pdoOperaciones->prepare(
            "SELECT id, actividad_id
             FROM `{$dbOperaciones}`.inscripciones
             WHERE id = ? AND usuario_id = ?
             LIMIT 1"
        );
        $stmt->execute([$inscripcionId, $usuarioId]);
    } else {
        // Priorizar inscripciones activas frente a posibles cancelaciones previas de la misma actividad
        $stmt = $pdoOperaciones->prepare(
            "SELECT id, actividad_id
             FROM `{$dbOperaciones}`.inscripciones
             WHERE actividad_id = ? AND usuario_id = ?
             ORDER BY (estado = 'cancelada') ASC, id DESC
             LIMIT 1"
        );
        $stmt->execute([$actividadId, $usuarioId]);
    }

    $registro = $stmt->fetch();
    if (!$registro) {
        jsonError('No se ha encontrado ninguna inscripción asociada a tu cuenta.', 404);
    }

    return [
        'id'           => (int) $registro['id'],
        'actividad_id' => (int) $registro['actividad_id'],
    ];
}

/**
 * Ejecuta la cancelación transaccional entre gw_programa y gw_operaciones,
 * manteniendo el orden de bloqueo (actividades -> inscripciones) para evitar interbloqueos.
 */
function ejecutarCancelacionInscripcion(
    PDO $pdoOperaciones,
    int $usuarioId,
    int $inscripcionId,
    int $actividadId
): array {
    $dbPrograma    = DB_NAME_PROGRAMA;
    $dbOperaciones = DB_NAME_OPERACIONES;

    $pdoOperaciones->beginTransaction();

    // 1. Bloquear la actividad en gw_programa (mismo orden que inscripcion.php y auth.php)
    $stmtAct = $pdoOperaciones->prepare(
        "SELECT id, titulo, fecha_inicio, fecha_fin, aforo_maximo
         FROM `{$dbPrograma}`.actividades
         WHERE id = ?
         FOR UPDATE"
    );
    $stmtAct->execute([$actividadId]);
    $actividad = $stmtAct->fetch();

    if (!$actividad) {
        $pdoOperaciones->rollBack();
        jsonError('La actividad asociada ya no existe.', 404);
    }

    if (new DateTimeImmutable($actividad['fecha_inicio']) <= new DateTimeImmutable()) {
        $pdoOperaciones->rollBack();
        jsonError('No puedes cancelar la inscripción de una actividad que ya ha comenzado o finalizado.', 400);
    }

    // 2. Bloquear la inscripción del usuario en gw_operaciones y verificar su estado
    $stmtInsc = $pdoOperaciones->prepare(
        "SELECT id, estado
         FROM `{$dbOperaciones}`.inscripciones
         WHERE id = ? AND usuario_id = ?
         FOR UPDATE"
    );
    $stmtInsc->execute([$inscripcionId, $usuarioId]);
    $inscripcion = $stmtInsc->fetch();

    if (!$inscripcion || $inscripcion['estado'] === 'cancelada') {
        $pdoOperaciones->rollBack();
        jsonError('Esta inscripción ya se encontraba cancelada.', 409);
    }

    $estadoAnterior = $inscripcion['estado'];

    // 3. Actualizar estado a cancelada y liberar hueco en partidas pendientes de torneo
    $stmtCancelar = $pdoOperaciones->prepare(
        "UPDATE `{$dbOperaciones}`.inscripciones SET estado = 'cancelada' WHERE id = ?"
    );
    $stmtCancelar->execute([$inscripcionId]);

    $pdoOperaciones->prepare(
        "UPDATE `{$dbOperaciones}`.torneo_partidas
         SET inscripcion_1_id = IF(inscripcion_1_id = ?, NULL, inscripcion_1_id),
             inscripcion_2_id = IF(inscripcion_2_id = ?, NULL, inscripcion_2_id)
         WHERE actividad_id = ?
           AND estado_partida = 'pendiente'
           AND (inscripcion_1_id = ? OR inscripcion_2_id = ?)"
    )->execute([$inscripcionId, $inscripcionId, $actividadId, $inscripcionId, $inscripcionId]);

    // 4. Promover al siguiente en lista de espera si se liberó una plaza confirmada
    $promovidoListaEspera = false;
    if ($estadoAnterior === 'confirmada') {
        $aforoMaximo          = $actividad['aforo_maximo'] !== null ? (int) $actividad['aforo_maximo'] : null;
        $promovidoListaEspera = promoverSiguienteListaEspera($pdoOperaciones, $actividadId, $aforoMaximo);
    }

    $pdoOperaciones->commit();

    return [
        'success'                => true,
        'mensaje'                => 'Tu inscripción ha sido cancelada correctamente.',
        'inscripcion_id'         => $inscripcionId,
        'actividad_id'           => $actividadId,
        'actividad'              => $actividad['titulo'],
        'estado'                 => 'cancelada',
        'promovido_lista_espera' => $promovidoListaEspera,
    ];
}

$usuarioId      = requireAuthenticatedUserId('Debes iniciar sesión para gestionar tus inscripciones.');
$pdoOperaciones = dbOperaciones();
$parametros     = validarParametrosCancelacion(getRequestData());

try {
    $registro = localizarInscripcionUsuario(
        $pdoOperaciones,
        $usuarioId,
        $parametros['inscripcion_id'],
        $parametros['actividad_id']
    );

    $resultado = ejecutarCancelacionInscripcion(
        $pdoOperaciones,
        $usuarioId,
        $registro['id'],
        $registro['actividad_id']
    );

    jsonResponse($resultado);
} catch (Throwable $e) {
    if ($pdoOperaciones->inTransaction()) {
        $pdoOperaciones->rollBack();
    }
    error_log('[api/cancelar_inscripcion.php] ' . $e->getMessage());
    jsonError('Error interno al cancelar la inscripción.', 500);
}