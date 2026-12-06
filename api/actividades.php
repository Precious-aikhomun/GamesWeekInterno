<?php
declare(strict_types=1);

// api/actividades.php
define('GW_APP', true);
require_once __DIR__ . '/../includes/db.php';

requireHttpMethod('GET');

const TIPOS_ACTIVIDAD_VALIDOS = ['charla', 'taller', 'torneo', 'actividad_libre'];

/**
 * Genera una cadena de placeholders preparados ("?,?,?") para cláusulas IN.
 */
function crearPlaceholders(int $cantidad): string
{
    return implode(',', array_fill(0, $cantidad, '?'));
}

/**
 * Decodifica una columna JSON de forma segura devolviendo un array o null.
 */
function decodificarJsonArray(?string $json): ?array
{
    if ($json === null || $json === '') {
        return null;
    }

    $decoded = json_decode($json, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Valida los parámetros GET y construye la cláusula WHERE con sus valores.
 */
function construirFiltrosActividades(array $query): array
{
    $tipoFiltro     = readStringField($query, 'tipo');
    $fechaFiltro    = readStringField($query, 'fecha');
    $tematicaFiltro = readStringField($query, 'tematica');
    $salaFiltro     = $query['sala_id'] ?? null;

    if (is_array($salaFiltro)) {
        jsonError('El filtro sala_id no es válido.', 400);
    }

    $whereClauses = [];
    $params       = [];

    if ($tipoFiltro !== '') {
        if (!in_array($tipoFiltro, TIPOS_ACTIVIDAD_VALIDOS, true)) {
            jsonError('El filtro tipo no es válido.', 400);
        }
        $whereClauses[] = 'a.tipo = ?';
        $params[]       = $tipoFiltro;
    }

    if ($fechaFiltro !== '') {
        $fechaObj = DateTimeImmutable::createFromFormat('Y-m-d', $fechaFiltro);
        if (!$fechaObj || $fechaObj->format('Y-m-d') !== $fechaFiltro) {
            jsonError('El filtro fecha debe tener formato YYYY-MM-DD.', 400);
        }
        // Rango sargable para aprovechar índices sobre a.fecha_inicio
        $whereClauses[] = 'a.fecha_inicio >= ? AND a.fecha_inicio < ?';
        $params[]       = $fechaObj->format('Y-m-d 00:00:00');
        $params[]       = $fechaObj->modify('+1 day')->format('Y-m-d 00:00:00');
    }

    if ($tematicaFiltro !== '') {
        if (mb_strlen($tematicaFiltro) > 60) {
            jsonError('El filtro temática no puede superar los 60 caracteres.', 400);
        }
        $whereClauses[] = 'a.tematica = ?';
        $params[]       = $tematicaFiltro;
    }

    if ($salaFiltro !== null && $salaFiltro !== '') {
        $salaId = filter_var($salaFiltro, FILTER_VALIDATE_INT);
        if ($salaId === false || $salaId <= 0) {
            jsonError('El filtro sala_id no es válido.', 400);
        }
        $whereClauses[] = 'a.sala_id = ?';
        $params[]       = $salaId;
    }

    $whereSql = $whereClauses !== [] ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

    return [$whereSql, $params];
}

/**
 * Obtiene el listado base de actividades con sala, detalle de torneo y videojuego.
 */
function obtenerActividadesBase(PDO $pdoPrograma, string $whereSql, array $params): array
{
    $dbPrograma    = DB_NAME_PROGRAMA;
    $dbOperaciones = DB_NAME_OPERACIONES;

    $sql = "
        SELECT
            a.id,
            a.sala_id,
            a.codigo_programa,
            a.tematica,
            a.titulo,
            a.descripcion,
            a.tipo,
            a.fecha_inicio,
            a.fecha_fin,
            a.aforo_maximo,
            a.requiere_inscripcion,
            a.datos_extra,
            s.nombre AS sala_nombre,
            s.ubicacion AS sala_ubicacion,
            s.orden AS sala_orden,
            td.formato AS torneo_formato,
            td.premios AS torneo_premios,
            td.reglas AS torneo_reglas,
            v.id AS videojuego_id,
            v.nombre AS videojuego_nombre,
            v.genero AS videojuego_genero,
            v.plataforma AS videojuego_plataforma,
            v.pegi AS videojuego_pegi
        FROM `{$dbPrograma}`.actividades a
        LEFT JOIN `{$dbPrograma}`.salas s ON a.sala_id = s.id
        LEFT JOIN `{$dbOperaciones}`.torneos_detalle td ON a.id = td.actividad_id
        LEFT JOIN `{$dbPrograma}`.videojuegos v ON td.videojuego_id = v.id
        {$whereSql}
        ORDER BY a.fecha_inicio ASC, s.orden ASC, a.id ASC
        LIMIT 200
    ";

    $stmt = $pdoPrograma->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

/**
 * Cuenta plazas confirmadas y en lista de espera por actividad (gw_operaciones).
 */
function obtenerEstadisticasOcupacion(PDO $pdoOperaciones, array $ids): array
{
    if ($ids === []) {
        return [];
    }

    $dbOperaciones = DB_NAME_OPERACIONES;
    $placeholders  = crearPlaceholders(count($ids));
    $sql = "
        SELECT actividad_id, estado, COUNT(*) AS total
        FROM `{$dbOperaciones}`.inscripciones
        WHERE actividad_id IN ({$placeholders})
          AND estado IN ('confirmada', 'lista_espera')
        GROUP BY actividad_id, estado
    ";

    $stmt = $pdoOperaciones->prepare($sql);
    $stmt->execute($ids);

    $stats = [];
    foreach ($stmt->fetchAll() as $row) {
        $stats[(int) $row['actividad_id']][$row['estado']] = (int) $row['total'];
    }

    return $stats;
}

/**
 * Obtiene los ponentes agrupados por actividad sin consultas N+1 (gw_programa).
 */
function obtenerPonentesPorActividad(PDO $pdoPrograma, array $ids): array
{
    if ($ids === []) {
        return [];
    }

    $dbPrograma   = DB_NAME_PROGRAMA;
    $placeholders = crearPlaceholders(count($ids));
    $sql = "
        SELECT
            ap.actividad_id,
            ap.rol,
            p.id AS ponente_id,
            p.nombre,
            p.apellidos,
            p.titular,
            p.empresa_o_rol,
            p.foto_url
        FROM `{$dbPrograma}`.actividad_ponentes ap
        INNER JOIN `{$dbPrograma}`.ponentes p ON ap.ponente_id = p.id
        WHERE ap.actividad_id IN ({$placeholders})
        ORDER BY FIELD(ap.rol, 'Moderador', 'Ponente', 'Invitado'), p.apellidos ASC
    ";

    $stmt = $pdoPrograma->prepare($sql);
    $stmt->execute($ids);

    $ponentes = [];
    foreach ($stmt->fetchAll() as $pon) {
        $ponentes[(int) $pon['actividad_id']][] = [
            'id'            => (int) $pon['ponente_id'],
            'nombre'        => $pon['nombre'],
            'apellidos'     => $pon['apellidos'],
            'rol'           => $pon['rol'],
            'titular'       => $pon['titular'],
            'empresa_o_rol' => $pon['empresa_o_rol'],
            'foto_url'      => $pon['foto_url'],
        ];
    }

    return $ponentes;
}

/**
 * Obtiene el cuadro de partidas de los torneos (gw_operaciones + gw_usuarios).
 */
function obtenerPartidasPorTorneo(PDO $pdoOperaciones, array $torneoIds): array
{
    if ($torneoIds === []) {
        return [];
    }

    $dbOperaciones = DB_NAME_OPERACIONES;
    $dbUsuarios    = DB_NAME_USUARIOS;
    $placeholders  = crearPlaceholders(count($torneoIds));

    $sql = "
        SELECT
            tp.id,
            tp.actividad_id,
            tp.ronda,
            tp.numero_partida,
            CASE WHEN i1.id IS NOT NULL THEN tp.inscripcion_1_id ELSE NULL END AS inscripcion_1_id,
            CASE WHEN i2.id IS NOT NULL THEN tp.inscripcion_2_id ELSE NULL END AS inscripcion_2_id,
            tp.puntos_1,
            tp.puntos_2,
            tp.ganador_inscripcion_id,
            tp.estado_partida,
            COALESCE(NULLIF(i1.nombre_equipo, ''), u1.nickname, u1.nombre) AS participante_1,
            COALESCE(NULLIF(i2.nombre_equipo, ''), u2.nickname, u2.nombre) AS participante_2
        FROM `{$dbOperaciones}`.torneo_partidas tp
        LEFT JOIN `{$dbOperaciones}`.inscripciones i1
               ON tp.inscripcion_1_id = i1.id
              AND (tp.estado_partida != 'pendiente' OR i1.estado != 'cancelada')
        LEFT JOIN `{$dbUsuarios}`.usuarios u1 ON i1.usuario_id = u1.id
        LEFT JOIN `{$dbOperaciones}`.inscripciones i2
               ON tp.inscripcion_2_id = i2.id
              AND (tp.estado_partida != 'pendiente' OR i2.estado != 'cancelada')
        LEFT JOIN `{$dbUsuarios}`.usuarios u2 ON i2.usuario_id = u2.id
        WHERE tp.actividad_id IN ({$placeholders})
        ORDER BY tp.actividad_id ASC, tp.id ASC
    ";

    $stmt = $pdoOperaciones->prepare($sql);
    $stmt->execute($torneoIds);

    $partidas = [];
    foreach ($stmt->fetchAll() as $p) {
        $partidas[(int) $p['actividad_id']][] = [
            'id'                     => (int) $p['id'],
            'ronda'                  => $p['ronda'],
            'numero_partida'         => (int) $p['numero_partida'],
            'inscripcion_1_id'       => $p['inscripcion_1_id'] !== null ? (int) $p['inscripcion_1_id'] : null,
            'inscripcion_2_id'       => $p['inscripcion_2_id'] !== null ? (int) $p['inscripcion_2_id'] : null,
            'participante_1'         => $p['participante_1'],
            'participante_2'         => $p['participante_2'],
            'puntos_1'               => (int) $p['puntos_1'],
            'puntos_2'               => (int) $p['puntos_2'],
            'ganador_inscripcion_id' => $p['ganador_inscripcion_id'] !== null ? (int) $p['ganador_inscripcion_id'] : null,
            'estado_partida'         => $p['estado_partida'],
        ];
    }

    return $partidas;
}

/**
 * Obtiene el estado de inscripción del usuario autenticado (gw_operaciones).
 */
function obtenerInscripcionesUsuario(PDO $pdoOperaciones, int $usuarioId, array $ids): array
{
    if ($ids === []) {
        return [];
    }

    $dbOperaciones = DB_NAME_OPERACIONES;
    $placeholders  = crearPlaceholders(count($ids));
    $sql = "
        SELECT id, actividad_id, estado, codigo_acceso, nombre_equipo
        FROM `{$dbOperaciones}`.inscripciones
        WHERE usuario_id = ?
          AND actividad_id IN ({$placeholders})
          AND estado != 'cancelada'
    ";

    $stmt = $pdoOperaciones->prepare($sql);
    $stmt->execute([$usuarioId, ...$ids]);

    $inscripciones = [];
    foreach ($stmt->fetchAll() as $mia) {
        $inscripciones[(int) $mia['actividad_id']] = [
            'inscripcion_id' => (int) $mia['id'],
            'estado'         => $mia['estado'],
            'codigo_acceso'  => $mia['codigo_acceso'],
            'nombre_equipo'  => $mia['nombre_equipo'],
        ];
    }

    return $inscripciones;
}

/**
 * Construye el DTO de salida de una actividad para la respuesta JSON.
 */
function formatearActividad(
    array $fila,
    array $stats,
    array $ponentes,
    array $partidas,
    ?array $miInscripcion,
    DateTimeImmutable $ahora
): array {
    $id             = (int) $fila['id'];
    $aforoMaximo    = $fila['aforo_maximo'] !== null ? (int) $fila['aforo_maximo'] : null;
    $plazasOcupadas = $stats['confirmada'] ?? 0;
    $listaEspera    = $stats['lista_espera'] ?? 0;

    $plazasDisponibles = $aforoMaximo !== null ? max(0, $aforoMaximo - $plazasOcupadas) : null;
    $aforoCompleto     = $aforoMaximo !== null && $plazasOcupadas >= $aforoMaximo;
    $finalizada        = new DateTimeImmutable($fila['fecha_fin']) < $ahora;

    $torneo = null;
    if ($fila['tipo'] === 'torneo' && $fila['videojuego_id'] !== null) {
        $torneo = [
            'formato'    => $fila['torneo_formato'],
            'premios'    => $fila['torneo_premios'],
            'reglas'     => $fila['torneo_reglas'],
            'videojuego' => [
                'id'         => (int) $fila['videojuego_id'],
                'nombre'     => $fila['videojuego_nombre'],
                'genero'     => $fila['videojuego_genero'],
                'plataforma' => $fila['videojuego_plataforma'],
                'pegi'       => (int) $fila['videojuego_pegi'],
            ],
            'partidas'   => $partidas,
        ];
    }

    return [
        'id'                   => $id,
        'codigo_programa'      => $fila['codigo_programa'],
        'tematica'             => $fila['tematica'],
        'titulo'               => $fila['titulo'],
        'descripcion'          => $fila['descripcion'],
        'tipo'                 => $fila['tipo'],
        'fecha_inicio'         => $fila['fecha_inicio'],
        'fecha_fin'            => $fila['fecha_fin'],
        'finalizada'           => $finalizada,
        'requiere_inscripcion' => ((int) $fila['requiere_inscripcion']) === 1,
        'aforo_maximo'         => $aforoMaximo,
        'plazas_ocupadas'      => $plazasOcupadas,
        'plazas_disponibles'   => $plazasDisponibles,
        'lista_espera_count'   => $listaEspera,
        'aforo_completo'       => $aforoCompleto,
        'sala'                 => $fila['sala_id'] !== null ? [
            'id'        => (int) $fila['sala_id'],
            'nombre'    => $fila['sala_nombre'],
            'ubicacion' => $fila['sala_ubicacion'],
        ] : null,
        'torneo'               => $torneo,
        'ponentes'             => $ponentes,
        'datos_extra'          => decodificarJsonArray($fila['datos_extra']),
        'mi_inscripcion'       => $miInscripcion,
    ];
}

try {
    $sessionUserId = filter_var($_SESSION['usuario_id'] ?? null, FILTER_VALIDATE_INT);
    releaseSessionLock();

    $pdo = dbPrograma();

    [$whereSql, $params] = construirFiltrosActividades($_GET);
    $filas = obtenerActividadesBase($pdo, $whereSql, $params);

    $statsPorActividad    = [];
    $ponentesPorActividad = [];
    $partidasPorTorneo    = [];
    $miInscripcionPorAct  = [];

    if ($filas !== []) {
        $ids = array_map('intval', array_column($filas, 'id'));

        $statsPorActividad    = obtenerEstadisticasOcupacion($pdo, $ids);
        $ponentesPorActividad = obtenerPonentesPorActividad($pdo, $ids);

        $torneoIds = [];
        foreach ($filas as $fila) {
            if ($fila['tipo'] === 'torneo' && $fila['videojuego_id'] !== null) {
                $torneoIds[] = (int) $fila['id'];
            }
        }
        $partidasPorTorneo = obtenerPartidasPorTorneo($pdo, $torneoIds);

        if ($sessionUserId !== false && $sessionUserId > 0) {
            $miInscripcionPorAct = obtenerInscripcionesUsuario($pdo, $sessionUserId, $ids);
        }
    }

    $ahora       = new DateTimeImmutable();
    $actividades = [];

    foreach ($filas as $fila) {
        $id = (int) $fila['id'];
        $actividades[] = formatearActividad(
            $fila,
            $statsPorActividad[$id] ?? [],
            $ponentesPorActividad[$id] ?? [],
            $partidasPorTorneo[$id] ?? [],
            $miInscripcionPorAct[$id] ?? null,
            $ahora
        );
    }

    $esAnonimo   = ($sessionUserId === false || $sessionUserId <= 0);
    $jsonOptions = $esAnonimo
        ? ['cache_control' => 'public, max-age=60, stale-while-revalidate=300', 'etag' => true]
        : ['cache_control' => 'no-store, private'];

    jsonResponse([
        'success'     => true,
        'evento'      => [
            'titulo' => SITE_TITLE,
            'inicio' => EVENT_START,
        ],
        'total'       => count($actividades),
        'actividades' => $actividades,
    ], 200, $jsonOptions);
} catch (Throwable $e) {
    error_log('[api/actividades.php] ' . $e->getMessage());
    jsonError('Error interno al obtener el listado de actividades.', 500);
}