<?php

namespace App\models;

use DateTimeImmutable;

class Evaluacion
{
    public function __construct(
        private string $nombre,
        private string $anioAcademico,
        private DateTimeImmutable $fechaInicio,
        private DateTimeImmutable $fechaFin,
        private ?string $porcentaje = null,
        private ?int $idEvaluacion = null
    ) {}

    public function getIdEvaluacion(): ?int
    {
        return $this->idEvaluacion;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getAnioAcademico(): string
    {
        return $this->anioAcademico;
    }

    public function getFechaInicio(): DateTimeImmutable
    {
        return $this->fechaInicio;
    }

    public function getFechaFin(): DateTimeImmutable
    {
        return $this->fechaFin;
    }

    public function getPorcentaje(): ?string
    {
        return $this->porcentaje;
    }

    public function actualizarDatos(
        string $nombre,
        string $anioAcademico,
        DateTimeImmutable $fechaInicio,
        DateTimeImmutable $fechaFin,
        ?string $porcentaje
    ): void {
        $this->nombre = $nombre;
        $this->anioAcademico = $anioAcademico;
        $this->fechaInicio = $fechaInicio;
        $this->fechaFin = $fechaFin;
        $this->porcentaje = $porcentaje;
    }
}
