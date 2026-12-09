<?php

namespace App\models;

use DateTimeImmutable;

use invalidArgumentException;



class Usuario
{
    private ?int $idUsuario;
    private string $nombreUsuario;
    private string $email;
    private string $passwordHash;
    private Rol $rol;
    private bool $activo;
    private ?DateTimeImmutable $ultimoAcceso;
    private ?DateTimeImmutable $creadoEn;
    private ?DateTimeImmutable $actualizadoEn;

    public function __construct(
        string $nombreUsuario,
        string $email,
        string $passwordHash,
        Rol $rol = Rol::Profesor,
        bool $activo = true,
        ?int $idUsuario = null,
        ?DateTimeImmutable $ultimoAcceso = null,
        ?DateTimeImmutable $creadoEn = null,
        ?DateTimeImmutable $actualizadoEn = null
    ) {
        $this->idUsuario = $idUsuario;
        $this->nombreUsuario = $nombreUsuario;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->rol = $rol;
        $this->activo = $activo;
        $this->ultimoAcceso = $ultimoAcceso;
        $this->creadoEn = $creadoEn;
        $this->actualizadoEn = $actualizadoEn;
    }


    public function getIdUsuario(): ?int
    {
        return $this->idUsuario;
    }

    public function getNombreUsuario(): string
    {
        return $this->nombreUsuario;
    }

    public function cambiarNombreUsuario(string $nombre): void
    {
        $this->nombreUsuario = $nombre;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function cambiarEmail(string $email): void
    {
        $this->email = $email;
    }

    public function cambiarRol(Rol $rol): void
    {
        $this->rol = $rol;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }


    public function cambiarPasswordHash(string $nuevoHash): void
    {
        if ($nuevoHash === '') {
            throw new InvalidArgumentException(
                'El hash no puede estar vacío'
            );
        }

        $this->passwordHash = $nuevoHash;
    }


    public function getRol(): Rol
    {
        return $this->rol;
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

    public function getUltimoAcceso(): ?DateTimeImmutable
    {
        return $this->ultimoAcceso;
    }

    public function getCreadoEn(): ?DateTimeImmutable
    {
        return $this->creadoEn;
    }

    public function getActualizadoEn(): ?DateTimeImmutable
    {
        return $this->actualizadoEn;
    }
}


