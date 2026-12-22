<?php

namespace App\repositories;

use App\models\Evaluacion;
use DateTimeImmutable;
use PDO;

class EvaluacionRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Evaluacion $evaluacion): Evaluacion
    {
        $sql = "INSERT INTO evaluaciones (
                    nombre,
                    anio_academico,
                    fecha_inicio,
                    fecha_fin,
                    porcentaje
                ) VALUES (
                    :nombre,
                    :anio_academico,
                    :fecha_inicio,
                    :fecha_fin,
                    :porcentaje
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->parametrosEvaluacion($evaluacion));

        return $this->buscarPorId((int) $this->pdo->lastInsertId())
            ?? throw new \RuntimeException(
                'No se ha podido recuperar la evaluación creada.'
            );
    }

    public function buscarPorId(int $idEvaluacion): ?Evaluacion
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM evaluaciones
             WHERE id_evaluacion = :id"
        );

        $stmt->execute([':id' => $idEvaluacion]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarEvaluacion($fila) : null;
    }

    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT *
             FROM evaluaciones
             ORDER BY anio_academico DESC, fecha_inicio"
        );

        return array_map(
            fn(array $fila) => $this->hidratarEvaluacion($fila),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function buscarPorAnioAcademico(
        string $anioAcademico
    ): array {
        $stmt = $this->pdo->prepare(
            "SELECT *
             FROM evaluaciones
             WHERE anio_academico = :anio
             ORDER BY fecha_inicio"
        );

        $stmt->execute([':anio' => $anioAcademico]);

        return array_map(
            fn(array $fila) => $this->hidratarEvaluacion($fila),
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
    }

    public function actualizar(Evaluacion $evaluacion): void
    {
        if ($evaluacion->getIdEvaluacion() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar una evaluación sin ID.'
            );
        }

        $sql = "UPDATE evaluaciones SET
                    nombre = :nombre,
                    anio_academico = :anio_academico,
                    fecha_inicio = :fecha_inicio,
                    fecha_fin = :fecha_fin,
                    porcentaje = :porcentaje
                WHERE id_evaluacion = :id";

        $parametros = $this->parametrosEvaluacion($evaluacion);
        $parametros[':id'] = $evaluacion->getIdEvaluacion();

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
    }

    private function parametrosEvaluacion(
        Evaluacion $evaluacion
    ): array {
        return [
            ':nombre' => $evaluacion->getNombre(),
            ':anio_academico' => $evaluacion->getAnioAcademico(),
            ':fecha_inicio' =>
                $evaluacion->getFechaInicio()->format('Y-m-d'),
            ':fecha_fin' =>
                $evaluacion->getFechaFin()->format('Y-m-d'),
            ':porcentaje' => $evaluacion->getPorcentaje()
        ];
    }



    public function tieneCalificaciones(int $idEvaluacion): bool
    {
        $sql = "SELECT EXISTS (
                    SELECT 1
                    FROM calificaciones
                    WHERE id_evaluacion = :id_evaluacion
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_evaluacion' => $idEvaluacion
        ]);

        return (bool) $stmt->fetchColumn();
    }



    public function buscarPorIdParaActualizar(
        int $idEvaluacion
    ): ?Evaluacion {
        $stmt = $this->pdo->prepare(
            "SELECT *
            FROM evaluaciones
            WHERE id_evaluacion = :id
            FOR UPDATE"
        );

        $stmt->execute([':id' => $idEvaluacion]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarEvaluacion($fila) : null;
    }


    private function hidratarEvaluacion(array $fila): Evaluacion
    {
        return new Evaluacion(
            nombre: $fila['nombre'],
            anioAcademico: $fila['anio_academico'],
            fechaInicio: new DateTimeImmutable($fila['fecha_inicio']),
            fechaFin: new DateTimeImmutable($fila['fecha_fin']),
            porcentaje: $fila['porcentaje'],
            idEvaluacion: (int) $fila['id_evaluacion']
        );
    }



    

}
