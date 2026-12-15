<?php

namespace App\models;

use DateTimeImmutable;

class Calificacion
{
    public function __construct(
        private int $idMatricula,
        private int $idAsignatura,
        private int $idEvaluacion,
        private int $idProfesor,
        private string $nota,
        private ?string $observaciones = null,
        private ?DateTimeImmutable $fechaRegistro = null,
        private ?DateTimeImmutable $actualizadoEn = null,
        private ?int $idCalificacion = null
    ) {}

    public function getIdCalificacion(): ?int
    {
        return $this->idCalificacion;
    }

    public function getIdMatricula(): int
    {
        return $this->idMatricula;
    }

    public function getIdAsignatura(): int
    {
        return $this->idAsignatura;
    }

    public function getIdEvaluacion(): int
    {
        return $this->idEvaluacion;
    }

    public function getIdProfesor(): int
    {
        return $this->idProfesor;
    }

    public function getNota(): string
    {
        return $this->nota;
    }

    public function getObservaciones(): ?string
    {
        return $this->observaciones;
    }

    public function getFechaRegistro(): ?DateTimeImmutable
    {
        return $this->fechaRegistro;
    }

    public function getActualizadoEn(): ?DateTimeImmutable
    {
        return $this->actualizadoEn;
    }

    public function actualizarNota(
        string $nota,
        ?string $observaciones,
        int $idProfesor
    ): void {
        $this->nota = $nota;
        $this->observaciones = $observaciones;
        $this->idProfesor = $idProfesor;
    }
}
