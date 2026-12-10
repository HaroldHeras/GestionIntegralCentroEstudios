<?php

namespace App\models;

use DateTimeImmutable;

class Profesor
{
    public function __construct(
        private string $nif,
        private string $nombre,
        private string $apellidos,
        private string $telefono,
        private string $email,
        private string $direccion,
        private string $especialidad,
        private DateTimeImmutable $fechaAlta,
        private ?DateTimeImmutable $fechaNacimiento = null,
        private ?int $idUsuario = null,
        private bool $activo = true,
        private ?int $idProfesor = null
    ) {}

    public function getIdProfesor(): ?int
    {
        return $this->idProfesor;
    }

    public function getIdUsuario(): ?int
    {
        return $this->idUsuario;
    }

    public function getNif(): string
    {
        return $this->nif;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function getApellidos(): string
    {
        return $this->apellidos;
    }

    public function getFechaNacimiento(): ?DateTimeImmutable
    {
        return $this->fechaNacimiento;
    }

    public function getTelefono(): string
    {
        return $this->telefono;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getDireccion(): string
    {
        return $this->direccion;
    }

    public function getEspecialidad(): string
    {
        return $this->especialidad;
    }

    public function getFechaAlta(): DateTimeImmutable
    {
        return $this->fechaAlta;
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
        string $nif,
        string $nombre,
        string $apellidos,
        ?DateTimeImmutable $fechaNacimiento,
        string $telefono,
        string $email,
        string $direccion,
        string $especialidad
    ): void {
        $this->nif = $nif;
        $this->nombre = $nombre;
        $this->apellidos = $apellidos;
        $this->fechaNacimiento = $fechaNacimiento;
        $this->telefono = $telefono;
        $this->email = $email;
        $this->direccion = $direccion;
        $this->especialidad = $especialidad;
    }

    
}
