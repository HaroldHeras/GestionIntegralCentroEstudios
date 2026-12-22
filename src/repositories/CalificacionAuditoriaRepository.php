<?php

namespace App\repositories;

use PDO;

class CalificacionAuditoriaRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function registrarCambio(
        int $idCalificacion,
        int $idUsuario,
        string $notaAnterior,
        string $notaNueva,
        ?string $observacionesAnteriores,
        ?string $observacionesNuevas
    ): void {
        $sql = "INSERT INTO calificaciones_auditoria (
                    id_calificacion,
                    id_usuario,
                    nota_anterior,
                    nota_nueva,
                    observaciones_anteriores,
                    observaciones_nuevas
                ) VALUES (
                    :id_calificacion,
                    :id_usuario,
                    :nota_anterior,
                    :nota_nueva,
                    :observaciones_anteriores,
                    :observaciones_nuevas
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_calificacion' => $idCalificacion,
            ':id_usuario' => $idUsuario,
            ':nota_anterior' => $notaAnterior,
            ':nota_nueva' => $notaNueva,
            ':observaciones_anteriores' => $observacionesAnteriores,
            ':observaciones_nuevas' => $observacionesNuevas
        ]);
    }

    public function buscarPorCalificacion(int $idCalificacion): array
    {
        $sql = "SELECT
                    aud.id_auditoria,
                    aud.fecha_modificacion,
                    aud.nota_anterior,
                    aud.nota_nueva,
                    aud.observaciones_anteriores,
                    aud.observaciones_nuevas,
                    u.nombre_usuario
                FROM calificaciones_auditoria aud
                INNER JOIN usuarios u
                    ON u.id_usuario = aud.id_usuario
                WHERE aud.id_calificacion = :id_calificacion
                ORDER BY aud.fecha_modificacion DESC,
                         aud.id_auditoria DESC";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_calificacion' => $idCalificacion
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
