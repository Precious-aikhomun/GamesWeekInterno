<?php
declare(strict_types=1);

// api/mis_inscripciones.php
define('GW_APP', true);
require_once __DIR__ . '/../includes/db.php';

requireHttpMethod('GET');

/**
 * Genera una cadena de placeholders preparados ("?,?,?") para cláusulas IN.
 */
function crearPlaceholders(int $cantidad): string
{
    return implode(',', array_fill(0, $cantidad, '?'));
}

/**
 * Verifica que el usuario autenticado sigue existiendo en gw_usuarios.
 */
function verificarUsuarioExiste(PDO $pdo, int $usuarioId): void
{
    $dbUsuarios = DB_NAME_USUARIOS;
    $stmt       = $pdo->prepare("SELECT id FROM `{$dbUsuarios}`.usuarios WHERE id = ? LIMIT 1");
    $stmt->execute([$usuarioId]);

    if (!$stmt->fetch()) {
        clearUserSession();
        jsonError('La sesión ha caducado o el usuario no existe.', 401, ['requiere_autenticacion' => true]);
    }
}

/**
 * Obtiene las inscripciones del usuario cruzando gw_operaciones y gw_programa.
 */
function obtenerInscripcionesBase(PDO $pdoOperaciones, int $usuarioId, bool $incluirCanceladas): array
{
    $dbOperaciones = DB_NAME_OPERACIONES;
    $dbPrograma    = DB_NAME_PROGRAMA;
    $filtroEstado  = $incluirCanceladas ? '' : "AND i.estado != 'cancelada'";

    $sql = "
        SELECT
            i.id AS inscripcion_id,
            i.actividad_id,
            i.nombre_equipo,
            i.fecha_inscripcion,
            i.estado,
            i.codigo_acceso,
            a.codigo_programa,
            a.titulo,
            a.tipo,
            a.tematica,
            a.fecha_inicio,
            a.fecha_fin,
            a.sala_id,
            s.nombre AS sala_nombre,
            s.ubicacion AS sala_ubicacion,
            td.formato AS torneo_formato,
            v.nombre AS videojuego_nombre,
            v.pegi AS videojuego_pegi
        FROM `{$dbOperaciones}`.inscripciones i
        INNER JOIN `{$dbPrograma}`.actividades a ON i.actividad_id = a.id
        LEFT JOIN `{$dbPrograma}`.salas s ON a.sala_id = s.id
        LEFT JOIN `{$dbOperaciones}`.torneos_detalle td ON a.id = td.actividad_id
        LEFT JOIN `{$dbPrograma}`.videojuegos v ON td.videojuego_id = v.id
        WHERE i.usuario_id = ?
          {$filtroEstado}
        ORDER BY a.fecha_inicio ASC, i.id ASC
        LIMIT 200
    ";

    $stmt = $pdoOperaciones->prepare($sql);
    $stmt->execute([$usuarioId]);

    return $stmt->fetchAll();
}

/**
 * Obtiene la primera hora de check-in registrada por inscripción (gw_operaciones.asistencias).
 *
 * @return array<int, string>
 */
function obtenerCheckinsPorInscripcion(PDO $pdoOperaciones, array $inscripcionIds): array
{
    if ($inscripcionIds === []) {
        return [];
    }

    $dbOperaciones = DB_NAME_OPERACIONES;
    $placeholders  = crearPlaceholders(count($inscripcionIds));

    $stmt = $pdoOperaciones->prepare(
        "SELECT inscripcion_id, MIN(hora_entrada) AS hora_checkin
         FROM `{$dbOperaciones}`.asistencias
         WHERE inscripcion_id IN ({$placeholders})
         GROUP BY inscripcion_id"
    );
    $stmt->execute($inscripcionIds);

    $checkins = [];
    foreach ($stmt->fetchAll() as $row) {
        $checkins[(int) $row['inscripcion_id']] = (string) $row['hora_checkin'];
    }

    return $checkins;
}

/**
 * Calcula la posición en lista de espera por lote sin consultas N+1 (gw_operaciones.inscripciones).
 *
 * @return array<int, int>
 */
function calcularPosicionesListaEspera(PDO $pdoOperaciones, array $filas): array
{
    $waitlistIds    = [];
    $waitlistActIds = [];
    foreach ($filas as $fila) {
        if ($fila['estado'] === 'lista_espera') {
            $waitlistIds[]                              = (int) $fila['inscripcion_id'];
            $waitlistActIds[(int) $fila['actividad_id']] = true;
        }
    }

    if ($waitlistIds === []) {
        return [];
    }

    $dbOperaciones   = DB_NAME_OPERACIONES;
    $actIds          = array_keys($waitlistActIds);
    $actPlaceholders = crearPlaceholders(count($actIds));
    $idPlaceholders  = crearPlaceholders(count($waitlistIds));

    $stmt = $pdoOperaciones->prepare(
        "SELECT ranked.id, ranked.posicion
         FROM (
             SELECT id,
                    ROW_NUMBER() OVER (
                        PARTITION BY actividad_id
                        ORDER BY fecha_inscripcion ASC, id ASC
                    ) AS posicion
             FROM `{$dbOperaciones}`.inscripciones
             WHERE actividad_id IN ({$actPlaceholders})
               AND estado = 'lista_espera'
         ) AS ranked
         WHERE ranked.id IN ({$idPlaceholders})"
    );
    $stmt->execute([...$actIds, ...$waitlistIds]);

    $posiciones = [];
    foreach ($stmt->fetchAll() as $item) {
        $posiciones[(int) $item['id']] = (int) $item['posicion'];
    }

    return $posiciones;
}

/**
 * Construye el DTO de salida de una inscripción manteniendo el contrato JSON del frontend.
 */
function formatearInscripcion(
    array $fila,
    ?string $horaCheckin,
    ?int $posicionEspera,
    DateTimeImmutable $ahora
): array {
    $inscripcionId = (int) $fila['inscripcion_id'];
    $actividadId   = (int) $fila['actividad_id'];
    $finalizada    = new DateTimeImmutable($fila['fecha_fin']) < $ahora;

    return [
        'inscripcion_id'        => $inscripcionId,
        'actividad_id'          => $actividadId,
        'codigo_programa'       => $fila['codigo_programa'],
        'titulo'                => $fila['titulo'],
        'tipo'                  => $fila['tipo'],
        'tematica'              => $fila['tematica'],
        'fecha_inicio'          => $fila['fecha_inicio'],
        'fecha_fin'             => $fila['fecha_fin'],
        'finalizada'            => $finalizada,
        'sala'                  => $fila['sala_id'] !== null ? [
            'id'        => (int) $fila['sala_id'],
            'nombre'    => $fila['sala_nombre'],
            'ubicacion' => $fila['sala_ubicacion'],
        ] : null,
        'torneo'                => $fila['tipo'] === 'torneo' ? [
            'videojuego' => $fila['videojuego_nombre'],
            'formato'    => $fila['torneo_formato'],
            'pegi'       => $fila['videojuego_pegi'] !== null ? (int) $fila['videojuego_pegi'] : null,
        ] : null,
        'nombre_equipo'         => $fila['nombre_equipo'],
        'fecha_inscripcion'     => $fila['fecha_inscripcion'],
        'estado'                => $fila['estado'],
        'posicion_lista_espera' => $fila['estado'] === 'lista_espera' ? $posicionEspera : null,
        'codigo_acceso'         => $fila['codigo_acceso'],
        'checkin_realizado'     => $horaCheckin !== null,
        'hora_checkin'          => $horaCheckin,
    ];
}

$usuarioId = requireAuthenticatedUserId('Debes iniciar sesión para consultar tus inscripciones.');
if (isset($_GET['incluir_canceladas']) && is_array($_GET['incluir_canceladas'])) {
    jsonError('El parámetro incluir_canceladas no es válido.', 400);
}
$incluirCanceladas = ($_GET['incluir_canceladas'] ?? '') === '1';

try {
    $pdo = dbOperaciones();

    verificarUsuarioExiste($pdo, $usuarioId);
    releaseSessionLock();

    $filas                  = obtenerInscripcionesBase($pdo, $usuarioId, $incluirCanceladas);
    $checkinsPorInscripcion = [];
    $posicionesListaEspera  = [];

    if ($filas !== []) {
        $inscripcionIds         = array_map('intval', array_column($filas, 'inscripcion_id'));
        $checkinsPorInscripcion = obtenerCheckinsPorInscripcion($pdo, $inscripcionIds);
        $posicionesListaEspera  = calcularPosicionesListaEspera($pdo, $filas);
    }

    $ahora         = new DateTimeImmutable();
    $inscripciones = [];

    foreach ($filas as $fila) {
        $inscripcionId   = (int) $fila['inscripcion_id'];
        $inscripciones[] = formatearInscripcion(
            $fila,
            $checkinsPorInscripcion[$inscripcionId] ?? null,
            $posicionesListaEspera[$inscripcionId] ?? null,
            $ahora
        );
    }

    jsonResponse([
        'success'       => true,
        'total'         => count($inscripciones),
        'inscripciones' => $inscripciones,
    ]);
} catch (Throwable $e) {
    error_log('[api/mis_inscripciones.php] ' . $e->getMessage());
    jsonError('Error interno al obtener tus inscripciones.', 500);
}