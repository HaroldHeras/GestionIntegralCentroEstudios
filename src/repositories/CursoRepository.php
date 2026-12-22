<?php

namespace App\repositories;

use App\models\Curso;
use DateTimeImmutable;
use PDO;

class CursoRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Curso $curso): Curso
    {
        $sql = "INSERT INTO cursos (
                    codigo, nombre, nivel, grupo,
                    anio_academico, aula, turno,
                    fecha_inicio, fecha_fin, activo
                ) VALUES (
                    :codigo, :nombre, :nivel, :grupo,
                    :anio_academico, :aula, :turno,
                    :fecha_inicio, :fecha_fin, :activo
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->parametrosCurso($curso));

        return $this->buscarPorId((int) $this->pdo->lastInsertId())
            ?? throw new \RuntimeException(
                'No se ha podido recuperar el curso creado.'
            );
    }

    public function buscarPorId(int $id): ?Curso
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM cursos WHERE id_curso = :id"
        );

        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarCurso($fila) : null;
    }

    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM cursos
             ORDER BY anio_academico DESC, nombre, grupo"
        );

        $cursos = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $cursos[] = $this->hidratarCurso($fila);
        }

        return $cursos;
    }

    public function actualizar(Curso $curso): void
    {
        if ($curso->getIdCurso() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar un curso sin identificador.'
            );
        }

        $sql = "UPDATE cursos SET
                    codigo = :codigo,
                    nombre = :nombre,
                    nivel = :nivel,
                    grupo = :grupo,
                    anio_academico = :anio_academico,
                    aula = :aula,
                    turno = :turno,
                    fecha_inicio = :fecha_inicio,
                    fecha_fin = :fecha_fin,
                    activo = :activo
                WHERE id_curso = :id";

        $parametros = $this->parametrosCurso($curso);
        $parametros[':id'] = $curso->getIdCurso();

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
    }

    private function parametrosCurso(Curso $curso): array
    {
        return [
            ':codigo' => $curso->getCodigo(),
            ':nombre' => $curso->getNombre(),
            ':nivel' => $curso->getNivel(),
            ':grupo' => $curso->getGrupo(),
            ':anio_academico' => $curso->getAnioAcademico(),
            ':aula' => $curso->getAula(),
            ':turno' => $curso->getTurno(),
            ':fecha_inicio' => $curso->getFechaInicio()->format('Y-m-d'),
            ':fecha_fin' => $curso->getFechaFin()->format('Y-m-d'),
            ':activo' => (int) $curso->estaActivo()
        ];
    }


    public function tieneCalificaciones(int $idCurso): bool
    {
        $sql = "SELECT EXISTS (
                    SELECT 1
                    FROM calificaciones ca
                    INNER JOIN matriculas m
                        ON ca.id_matricula = m.id_matricula
                    WHERE m.id_curso = :id_curso
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_curso' => $idCurso
        ]);

        return (bool) $stmt->fetchColumn();
    }




    public function buscarPorIdParaActualizar(int $idCurso): ?Curso
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
            FROM cursos
            WHERE id_curso = :id
            FOR UPDATE"
        );

        $stmt->execute([':id' => $idCurso]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarCurso($fila) : null;
    }




    private function hidratarCurso(array $fila): Curso
    {
        return new Curso(
            codigo: $fila['codigo'],
            nombre: $fila['nombre'],
            nivel: $fila['nivel'],
            grupo: $fila['grupo'],
            anioAcademico: $fila['anio_academico'],
            turno: $fila['turno'],
            fechaInicio: new DateTimeImmutable($fila['fecha_inicio']),
            fechaFin: new DateTimeImmutable($fila['fecha_fin']),
            aula: $fila['aula'],
            activo: (bool) $fila['activo'],
            idCurso: (int) $fila['id_curso']
        );
    }





    

}
