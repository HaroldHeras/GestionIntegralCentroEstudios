<?php

namespace App\models;

class Asignatura
{
    public function __construct(
        private string $codigo,
        private string $nombre,
        private int $horasSemanales,
        private ?string $descripcion = null,
        private bool $activa = true,
        private ?int $idAsignatura = null
    ) {}

    public function getIdAsignatura(): ?int
    {
        return $this->idAsignatura;
    }

    public function getCodigo(): string
    {
        return $this->codigo;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getDescripcion(): ?string
    {
        return $this->descripcion;
    }

    public function getHorasSemanales(): int
    {
        return $this->horasSemanales;
    }

    public function estaActiva(): bool
    {
        return $this->activa;
    }

    public function activar(): void
    {
        $this->activa = true;
    }

    public function desactivar(): void
    {
        $this->activa = false;
    }

    public function actualizarDatos(
        string $codigo,
        string $nombre,
        int $horasSemanales,
        ?string $descripcion
    ): void {
        $this->codigo = $codigo;
        $this->nombre = $nombre;
        $this->horasSemanales = $horasSemanales;
        $this->descripcion = $descripcion;
    }
}
