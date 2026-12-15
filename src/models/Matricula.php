<?php

namespace App\models;

use DateTimeImmutable;

class Matricula
{
    public function __construct(
        private int $idAlumno,
        private int $idCurso,
        private DateTimeImmutable $fechaMatricula,
        private EstadoMatricula $estado = EstadoMatricula::Activa,
        private ?string $observaciones = null,
        private ?int $idMatricula = null
    ) {}

    public function getIdMatricula(): ?int
    {
        return $this->idMatricula;
    }

    public function getIdAlumno(): int
    {
        return $this->idAlumno;
    }

    public function getIdCurso(): int
    {
        return $this->idCurso;
    }

    public function getFechaMatricula(): DateTimeImmutable
    {
        return $this->fechaMatricula;
    }

    public function getEstado(): EstadoMatricula
    {
        return $this->estado;
    }

    public function getObservaciones(): ?string
    {
        return $this->observaciones;
    }

    public function cambiarEstado(EstadoMatricula $estado): void
    {
        $this->estado = $estado;
    }

    public function actualizarObservaciones(
        ?string $observaciones
    ): void {
        $this->observaciones = $observaciones;
    }
}
