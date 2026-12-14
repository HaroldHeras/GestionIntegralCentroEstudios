<?php

namespace App\models;

use DateTimeImmutable;

class Curso
{
    public function __construct(
        private string $codigo,
        private string $nombre,
        private string $nivel,
        private string $grupo,
        private string $anioAcademico,
        private string $turno,
        private DateTimeImmutable $fechaInicio,
        private DateTimeImmutable $fechaFin,
        private ?string $aula = null,
        private bool $activo = true,
        private ?int $idCurso = null
    ) {}

    public function getIdCurso(): ?int
    {
        return $this->idCurso;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getNivel(): string
    {
        return $this->nivel;
    }

    public function getGrupo(): string
    {
        return $this->grupo;
    }

    public function getAnioAcademico(): string
    {
        return $this->anioAcademico;
    }

    public function getAula(): ?string
    {
        return $this->aula;
    }

    public function getTurno(): string
    {
        return $this->turno;
    }

    public function getFechaInicio(): DateTimeImmutable
    {
        return $this->fechaInicio;
    }

    public function getFechaFin(): DateTimeImmutable
    {
        return $this->fechaFin;
    }

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function activar(): void
    {
        $this->activo = true;
    }

    public function desactivar(): void
    {
        $this->activo = false;
    }

    public function actualizarDatos(
        string $codigo,
        string $nombre,
        string $nivel,
        string $grupo,
        string $anioAcademico,
        string $turno,
        DateTimeImmutable $fechaInicio,
        DateTimeImmutable $fechaFin,
        ?string $aula
    ): void {
        $this->codigo = $codigo;
        $this->nombre = $nombre;
        $this->nivel = $nivel;
        $this->grupo = $grupo;
        $this->anioAcademico = $anioAcademico;
        $this->turno = $turno;
        $this->fechaInicio = $fechaInicio;
        $this->fechaFin = $fechaFin;
        $this->aula = $aula;
    }
}
