<?php

namespace App\repositories;

use PDO;

class CursoProfesorRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function listarPorCurso(int $idCurso): array
    {
        $sql = "SELECT
                    cp.id_curso_profesor,
                    cp.id_curso,
                    cp.id_profesor,
                    cp.id_asignatura,
                    cp.fecha_asignacion,
                    p.nombre AS nombre_profesor,
                    p.apellidos AS apellidos_profesor,
                    a.codigo AS codigo_asignatura,
                    a.nombre AS nombre_asignatura
                FROM curso_profesor cp
                INNER JOIN profesores p
                    ON cp.id_profesor = p.id_profesor
                INNER JOIN asignaturas a
                    ON cp.id_asignatura = a.id_asignatura
                WHERE cp.id_curso = :id_curso
                ORDER BY a.nombre, p.apellidos, p.nombre";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_curso' => $idCurso]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function crear(
        int $idCurso,
        int $idProfesor,
        int $idAsignatura
    ): void {
        $sql = "INSERT INTO curso_profesor (
                    id_curso,
                    id_profesor,
                    id_asignatura,
                    fecha_asignacion
                ) VALUES (
                    :id_curso,
                    :id_profesor,
                    :id_asignatura,
                    :fecha_asignacion
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_curso' => $idCurso,
            ':id_profesor' => $idProfesor,
            ':id_asignatura' => $idAsignatura,
            ':fecha_asignacion' => date('Y-m-d')
        ]);
    }
}
