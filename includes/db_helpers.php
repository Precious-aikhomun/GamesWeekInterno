<?php
declare(strict_types=1);

if (!defined('GW_APP')) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// includes/db_helpers.php

if (!function_exists('dbPlaceholders')) {
    function dbPlaceholders(int $count): string
    {
        if ($count <= 0) {
            throw new InvalidArgumentException('dbPlaceholders() requiere una cantidad mayor que cero.');
        }

        return implode(',', array_fill(0, $count, '?'));
    }
}

if (!function_exists('isDuplicateKeyException')) {
    function isDuplicateKeyException(PDOException $e): bool
    {
        return $e->getCode() === '23000' || (int) ($e->errorInfo[1] ?? 0) === 1062;
    }
}

if (!function_exists('mapSalaDto')) {
    function mapSalaDto(array $row): ?array
    {
        if (($row['sala_id'] ?? null) === null) {
            return null;
        }

        return [
            'id'        => (int) $row['sala_id'],
            'nombre'    => $row['sala_nombre'],
            'ubicacion' => $row['sala_ubicacion'],
        ];
    }
}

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
