<?php

namespace App\models;

use DateTimeImmutable;

class Alumno
{
    public function __construct(
        private string $nie,
        private string $nombre,
        private string $apellidos,
        private DateTimeImmutable $fechaNacimiento,
        private string $direccion,
        private string $localidad,
        private string $codigoPostal,
        private string $nombreTutor,
        private string $telefonoTutor,
        private DateTimeImmutable $fechaAlta,
        private ?string $nif = null,
        private ?string $telefono = null,
        private ?string $email = null,
        private ?string $emailTutor = null,
        private bool $activo = true,
        private ?int $idAlumno = null
    ) {}

    public function getIdAlumno(): ?int
    {
        return $this->idAlumno;
    }

    public function getNie(): string
    {
        return $this->nie;
    }

    public function getNif(): ?string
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

    public function getFechaNacimiento(): DateTimeImmutable
    {
        return $this->fechaNacimiento;
    }

    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getDireccion(): string
    {
        return $this->direccion;
    }

    public function getLocalidad(): string
    {
        return $this->localidad;
    }

    public function getCodigoPostal(): string
    {
        return $this->codigoPostal;
    }

    public function getNombreTutor(): string
    {
        return $this->nombreTutor;
    }

    public function getTelefonoTutor(): string
    {
        return $this->telefonoTutor;
    }

    public function getEmailTutor(): ?string
    {
        return $this->emailTutor;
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
        string $nie,
        ?string $nif,
        string $nombre,
        string $apellidos,
        DateTimeImmutable $fechaNacimiento,
        ?string $telefono,
        ?string $email,
        string $direccion,
        string $localidad,
        string $codigoPostal,
        string $nombreTutor,
        string $telefonoTutor,
        ?string $emailTutor
    ): void {
        $this->nie = $nie;
        $this->nif = $nif;
        $this->nombre = $nombre;
        $this->apellidos = $apellidos;
        $this->fechaNacimiento = $fechaNacimiento;
        $this->telefono = $telefono;
        $this->email = $email;
        $this->direccion = $direccion;
        $this->localidad = $localidad;
        $this->codigoPostal = $codigoPostal;
        $this->nombreTutor = $nombreTutor;
        $this->telefonoTutor = $telefonoTutor;
        $this->emailTutor = $emailTutor;
    }
}
