<?php

namespace App\repositories;

use App\models\Calificacion;
use DateTimeImmutable;
use PDO;

class CalificacionRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Calificacion $calificacion): Calificacion
    {
        $sql = "INSERT INTO calificaciones (
                    id_matricula,
                    id_asignatura,
                    id_evaluacion,
                    id_profesor,
                    nota,
                    observaciones
                ) VALUES (
                    :id_matricula,
                    :id_asignatura,
                    :id_evaluacion,
                    :id_profesor,
                    :nota,
                    :observaciones
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute($this->parametrosCalificacion($calificacion));

        return $this->buscarPorId((int) $this->pdo->lastInsertId())
            ?? throw new \RuntimeException(
                'No se ha podido recuperar la calificación creada.'
            );
    }

    public function buscarPorId(int $idCalificacion): ?Calificacion
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM calificaciones
             WHERE id_calificacion = :id"
        );

        $stmt->execute([':id' => $idCalificacion]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarCalificacion($fila) : null;
    }

    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT *
             FROM calificaciones
             ORDER BY fecha_registro DESC, id_calificacion DESC"
        );

        return array_map(
            fn(array $fila) => $this->hidratarCalificacion($fila),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function buscarPorMatricula(int $idMatricula): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM calificaciones
             WHERE id_matricula = :id
             ORDER BY id_asignatura, id_evaluacion"
        );

        $stmt->execute([':id' => $idMatricula]);

        return array_map(
            fn(array $fila) => $this->hidratarCalificacion($fila),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function buscarPorMatriculaAsignaturaEvaluacion(
        int $idMatricula,
        int $idAsignatura,
        int $idEvaluacion
    ): ?Calificacion {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM calificaciones
             WHERE id_matricula = :id_matricula
               AND id_asignatura = :id_asignatura
               AND id_evaluacion = :id_evaluacion"
        );

        $stmt->execute([
            ':id_matricula' => $idMatricula,
            ':id_asignatura' => $idAsignatura,
            ':id_evaluacion' => $idEvaluacion
        ]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarCalificacion($fila) : null;
    }

    public function actualizar(Calificacion $calificacion): void
    {
        if ($calificacion->getIdCalificacion() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar una calificación sin ID.'
            );
        }

        $sql = "UPDATE calificaciones SET
                    nota = :nota,
                    observaciones = :observaciones,
                    id_profesor = :id_profesor
                WHERE id_calificacion = :id_calificacion";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':nota' => $calificacion->getNota(),
            ':observaciones' => $calificacion->getObservaciones(),
            ':id_profesor' => $calificacion->getIdProfesor(),
            ':id_calificacion' => $calificacion->getIdCalificacion()
        ]);
    }

    private function parametrosCalificacion(
        Calificacion $calificacion
    ): array {
        return [
            ':id_matricula' => $calificacion->getIdMatricula(),
            ':id_asignatura' => $calificacion->getIdAsignatura(),
            ':id_evaluacion' => $calificacion->getIdEvaluacion(),
            ':id_profesor' => $calificacion->getIdProfesor(),
            ':nota' => $calificacion->getNota(),
            ':observaciones' => $calificacion->getObservaciones()
        ];
    }



    public function listarConDetalles(?int $idProfesor = null): array
    {
        $sql = "SELECT
                    ca.id_calificacion,
                    ca.id_matricula,
                    ca.id_asignatura,
                    ca.id_evaluacion,
                    ca.id_profesor,
                    ca.nota,
                    ca.observaciones,
                    ca.actualizado_en,
                    m.id_curso,
                    m.estado AS estado_matricula,
                    a.nombre AS alumno_nombre,
                    a.apellidos AS alumno_apellidos,
                    c.nombre AS curso_nombre,
                    c.grupo,
                    c.anio_academico,
                    asi.nombre AS asignatura_nombre,
                    e.nombre AS evaluacion_nombre,
                    p.nombre AS profesor_nombre,
                    p.apellidos AS profesor_apellidos
                FROM calificaciones ca
                INNER JOIN matriculas m
                    ON m.id_matricula = ca.id_matricula
                INNER JOIN alumnos a
                    ON a.id_alumno = m.id_alumno
                INNER JOIN cursos c
                    ON c.id_curso = m.id_curso
                INNER JOIN asignaturas asi
                    ON asi.id_asignatura = ca.id_asignatura
                INNER JOIN evaluaciones e
                    ON e.id_evaluacion = ca.id_evaluacion
                INNER JOIN profesores p
                    ON p.id_profesor = ca.id_profesor";

        $parametros = [];

        if ($idProfesor !== null) {
            $sql .= " WHERE EXISTS (
                        SELECT 1
                        FROM curso_profesor cp
                        WHERE cp.id_curso = m.id_curso
                        AND cp.id_asignatura = ca.id_asignatura
                        AND cp.id_profesor = :id_profesor
                    )";

            $parametros[':id_profesor'] = $idProfesor;
        }

        $sql .= " ORDER BY c.anio_academico DESC,
                        c.nombre, a.apellidos,
                        asi.nombre, e.fecha_inicio";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function obtenerOpcionesAlta(
        ?int $idProfesor = null
    ): array {
        $sqlMatriculas = "SELECT
                            m.id_matricula,
                            m.id_curso,
                            a.nombre AS alumno_nombre,
                            a.apellidos AS alumno_apellidos,
                            c.nombre AS curso_nombre,
                            c.grupo,
                            c.anio_academico
                        FROM matriculas m
                        INNER JOIN alumnos a
                            ON a.id_alumno = m.id_alumno
                        INNER JOIN cursos c
                            ON c.id_curso = m.id_curso
                        WHERE m.estado = 'activa'
                            AND a.activo = 1
                            AND c.activo = 1";

        $parametros = [];

        if ($idProfesor !== null) {
            $sqlMatriculas .= " AND EXISTS (
                SELECT 1
                FROM curso_profesor cp
                INNER JOIN asignaturas asi
                    ON asi.id_asignatura = cp.id_asignatura
                WHERE cp.id_curso = m.id_curso
                AND cp.id_profesor = :id_profesor
                AND asi.activa = 1
            )";

            $parametros[':id_profesor'] = $idProfesor;
        }

        $sqlMatriculas .= " ORDER BY c.nombre, a.apellidos";

        $stmt = $this->pdo->prepare($sqlMatriculas);
        $stmt->execute($parametros);
        $matriculas = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sqlAsignaciones = "SELECT
                                cp.id_curso,
                                cp.id_profesor,
                                cp.id_asignatura,
                                asi.nombre AS asignatura_nombre,
                                p.nombre AS profesor_nombre,
                                p.apellidos AS profesor_apellidos
                            FROM curso_profesor cp
                            INNER JOIN asignaturas asi
                                ON asi.id_asignatura = cp.id_asignatura
                            INNER JOIN profesores p
                                ON p.id_profesor = cp.id_profesor
                            INNER JOIN cursos c
                                ON c.id_curso = cp.id_curso
                            WHERE asi.activa = 1
                            AND p.activo = 1
                            AND c.activo = 1";

        $parametros = [];

        if ($idProfesor !== null) {
            $sqlAsignaciones .= "
                AND cp.id_profesor = :id_profesor";

            $parametros[':id_profesor'] = $idProfesor;
        }

        $sqlAsignaciones .= "
            ORDER BY asi.nombre, p.apellidos";

        $stmt = $this->pdo->prepare($sqlAsignaciones);
        $stmt->execute($parametros);
        $asignaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->pdo->query(
            "SELECT id_evaluacion, nombre, anio_academico
            FROM evaluaciones
            ORDER BY anio_academico DESC, fecha_inicio"
        );

        return [
            'matriculas' => $matriculas,
            'asignaciones' => $asignaciones,
            'evaluaciones' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ];
    }





    private function hidratarCalificacion(array $fila): Calificacion
    {
        return new Calificacion(
            idMatricula: (int) $fila['id_matricula'],
            idAsignatura: (int) $fila['id_asignatura'],
            idEvaluacion: (int) $fila['id_evaluacion'],
            idProfesor: (int) $fila['id_profesor'],
            nota: (string) $fila['nota'],
            observaciones: $fila['observaciones'],
            fechaRegistro: new DateTimeImmutable(
                $fila['fecha_registro']
            ),
            actualizadoEn: new DateTimeImmutable(
                $fila['actualizado_en']
            ),
            idCalificacion: (int) $fila['id_calificacion']
        );
    }




    public function buscarDetallesParaBoletin(int $idMatricula): array
    {
        $sql = "SELECT
                    a.codigo AS codigo_asignatura,
                    a.nombre AS nombre_asignatura,
                    e.nombre AS nombre_evaluacion,
                    e.fecha_inicio,
                    ca.nota,
                    ca.observaciones,
                    p.nombre AS nombre_profesor,
                    p.apellidos AS apellidos_profesor
                FROM calificaciones ca
                INNER JOIN matriculas m
                    ON m.id_matricula = ca.id_matricula
                INNER JOIN cursos c
                    ON c.id_curso = m.id_curso
                INNER JOIN asignaturas a
                    ON a.id_asignatura = ca.id_asignatura
                INNER JOIN evaluaciones e
                    ON e.id_evaluacion = ca.id_evaluacion
                INNER JOIN profesores p
                    ON p.id_profesor = ca.id_profesor
                WHERE ca.id_matricula = :id_matricula
                AND e.anio_academico = c.anio_academico
                ORDER BY a.nombre, e.fecha_inicio, e.id_evaluacion";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_matricula' => $idMatricula]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    public function buscarPorIdParaActualizar(
        int $idCalificacion
    ): ?Calificacion {
        $stmt = $this->pdo->prepare(
            "SELECT *
            FROM calificaciones
            WHERE id_calificacion = :id
            FOR UPDATE" 
        );

        $stmt->execute([':id' => $idCalificacion]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarCalificacion($fila) : null;
    }

}
