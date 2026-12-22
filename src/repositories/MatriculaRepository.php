<?php

namespace App\repositories;

use App\models\Matricula;
use App\models\EstadoMatricula;
use DateTimeImmutable;
use PDO;

class MatriculaRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Matricula $matricula): Matricula
    {
        $sql = "INSERT INTO matriculas (
                    id_alumno,
                    id_curso,
                    fecha_matricula,
                    estado,
                    observaciones
                ) VALUES (
                    :id_alumno,
                    :id_curso,
                    :fecha_matricula,
                    :estado,
                    :observaciones
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_alumno' => $matricula->getIdAlumno(),
            ':id_curso' => $matricula->getIdCurso(),
            ':fecha_matricula' =>
                $matricula->getFechaMatricula()->format('Y-m-d'),
            ':estado' => $matricula->getEstado()->value,
            ':observaciones' => $matricula->getObservaciones()
        ]);

        return $this->buscarPorId((int) $this->pdo->lastInsertId())
            ?? throw new \RuntimeException(
                'No se ha podido recuperar la matrícula creada.'
            );
    }

    public function buscarPorId(int $idMatricula): ?Matricula
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM matriculas
             WHERE id_matricula = :id_matricula"
        );

        $stmt->execute([
            ':id_matricula' => $idMatricula
        ]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarMatricula($fila) : null;
    }



    public function buscarPorIdParaActualizar(
        int $idMatricula
    ): ?Matricula {
        $stmt = $this->pdo->prepare(
            "SELECT *
            FROM matriculas
            WHERE id_matricula = :id_matricula
            FOR UPDATE"
        );

        $stmt->execute([
            ':id_matricula' => $idMatricula
        ]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila
            ? $this->hidratarMatricula($fila)
            : null;
    }


    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT *
             FROM matriculas
             ORDER BY fecha_matricula DESC, id_matricula DESC"
        );

        $matriculas = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $matriculas[] = $this->hidratarMatricula($fila);
        }

        return $matriculas;
    }

    public function buscarPorAlumno(int $idAlumno): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM matriculas
             WHERE id_alumno = :id_alumno
             ORDER BY fecha_matricula DESC"
        );

        $stmt->execute([
            ':id_alumno' => $idAlumno
        ]);

        $matriculas = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $matriculas[] = $this->hidratarMatricula($fila);
        }

        return $matriculas;
    }

    public function buscarPorCurso(int $idCurso): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM matriculas
             WHERE id_curso = :id_curso
             ORDER BY fecha_matricula DESC"
        );

        $stmt->execute([
            ':id_curso' => $idCurso
        ]);

        $matriculas = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $matriculas[] = $this->hidratarMatricula($fila);
        }

        return $matriculas;
    }

    public function actualizar(Matricula $matricula): void
    {
        if ($matricula->getIdMatricula() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar una matrícula sin identificador.'
            );
        }

        $sql = "UPDATE matriculas
                SET estado = :estado,
                    observaciones = :observaciones
                WHERE id_matricula = :id_matricula";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':estado' => $matricula->getEstado()->value,
            ':observaciones' => $matricula->getObservaciones(),
            ':id_matricula' => $matricula->getIdMatricula()
        ]);
    }

    private function hidratarMatricula(array $fila): Matricula
    {
        return new Matricula(
            idAlumno: (int) $fila['id_alumno'],
            idCurso: (int) $fila['id_curso'],
            fechaMatricula: new DateTimeImmutable(
                $fila['fecha_matricula']
            ),
            estado: EstadoMatricula::from($fila['estado']),
            observaciones: $fila['observaciones'],
            idMatricula: (int) $fila['id_matricula']
        );
    }



    public function buscarTodosConDetalles(): array
    {
        $sql = "SELECT
                    m.id_matricula,
                    m.fecha_matricula,
                    m.estado,
                    m.observaciones,
                    a.nombre AS nombre_alumno,
                    a.apellidos AS apellidos_alumno,
                    c.nombre AS nombre_curso,
                    c.grupo,
                    c.anio_academico
                FROM matriculas m
                INNER JOIN alumnos a
                    ON m.id_alumno = a.id_alumno
                INNER JOIN cursos c
                    ON m.id_curso = c.id_curso
                ORDER BY m.fecha_matricula DESC,
                        m.id_matricula DESC";

        $stmt = $this->pdo->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

}
