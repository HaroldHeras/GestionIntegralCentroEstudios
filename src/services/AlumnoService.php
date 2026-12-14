<?php

namespace App\services;

use App\models\Alumno;
use App\models\Rol;
use App\models\Usuario;
use App\repositories\AlumnoRepository;
use App\repositories\UsuarioRepository;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use DateTimeImmutable;
use PDOException;

class AlumnoService
{
    public function __construct(
        private AlumnoRepository $alumnoRepository,
        private UsuarioRepository $usuarioRepository
    ) {}

    private function exigirAdministrador(int $idSolicitante): Usuario
    {
        $usuario = $this->usuarioRepository
            ->buscarPorId($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inexistente o inactivo.'
            );
        }

        if ($usuario->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para gestionar alumnos.'
            );
        }

        return $usuario;
    }

    public function listarAlumnos(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->alumnoRepository->buscarTodos();
    }

    public function obtenerAlumnoParaEditar(
        int $idSolicitante,
        int $idAlumno
    ): Alumno {
        $this->exigirAdministrador($idSolicitante);

        $alumno = $this->alumnoRepository->buscarPorId($idAlumno);

        if ($alumno === null) {
            throw new \InvalidArgumentException(
                'El alumno no existe.'
            );
        }

        return $alumno;
    }

    private function validarDatos(array $datos): array
    {
        $obligatorios = [
            'nie' => 20,
            'nombre' => 80,
            'apellidos' => 120,
            'direccion' => 255,
            'localidad' => 100,
            'codigo_postal' => 10,
            'nombre_tutor' => 150,
            'telefono_tutor' => 20
        ];

        $opcionales = [
            'nif' => 15,
            'telefono' => 20,
            'email' => 150,
            'email_tutor' => 150
        ];

        $valores = [];

        foreach ($obligatorios as $campo => $maximo) {
            $valor = $datos[$campo] ?? null;

            if (!is_string($valor)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > $maximo) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} es obligatorio o supera la longitud permitida."
                );
            }

            $valores[$campo] = $valor;
        }

        foreach ($opcionales as $campo => $maximo) {
            $valor = $datos[$campo] ?? null;

            if ($valor !== null && !is_string($valor)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $valor = $valor === null ? '' : trim($valor);

            if (mb_strlen($valor) > $maximo) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} supera la longitud permitida."
                );
            }

            $valores[$campo] = $valor === '' ? null : $valor;
        }

        foreach (['email', 'email_tutor'] as $campo) {
            if (
                $valores[$campo] !== null &&
                !filter_var($valores[$campo], FILTER_VALIDATE_EMAIL)
            ) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no contiene un correo válido."
                );
            }
        }

        $fechaRecibida = $datos['fecha_nacimiento'] ?? null;

        if (!is_string($fechaRecibida)) {
            throw new \InvalidArgumentException(
                'La fecha de nacimiento es obligatoria.'
            );
        }

        $fechaNacimiento = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $fechaRecibida
        );

        if (
            $fechaNacimiento === false ||
            $fechaNacimiento->format('Y-m-d') !== $fechaRecibida ||
            $fechaNacimiento > new DateTimeImmutable('today')
        ) {
            throw new \InvalidArgumentException(
                'Fecha de nacimiento no válida.'
            );
        }

        $valores['fecha_nacimiento'] = $fechaNacimiento;

        return $valores;
    }

    public function registrarAlumno(
        int $idSolicitante,
        array $datos
    ): Alumno {
        $this->exigirAdministrador($idSolicitante);

        $v = $this->validarDatos($datos);

        $alumno = new Alumno(
            nie: $v['nie'],
            nombre: $v['nombre'],
            apellidos: $v['apellidos'],
            fechaNacimiento: $v['fecha_nacimiento'],
            direccion: $v['direccion'],
            localidad: $v['localidad'],
            codigoPostal: $v['codigo_postal'],
            nombreTutor: $v['nombre_tutor'],
            telefonoTutor: $v['telefono_tutor'],
            fechaAlta: new DateTimeImmutable('today'),
            nif: $v['nif'],
            telefono: $v['telefono'],
            email: $v['email'],
            emailTutor: $v['email_tutor']
        );

        try {
            return $this->alumnoRepository->crear($alumno);
        } catch (PDOException $e) {
            $this->gestionarErrorDuplicado($e);
            throw $e;
        }
    }

    public function actualizarAlumno(
        int $idSolicitante,
        int $idAlumno,
        array $datos,
        bool $activo
    ): Alumno {
        $this->exigirAdministrador($idSolicitante);

        $alumno = $this->alumnoRepository->buscarPorId($idAlumno);

        if ($alumno === null) {
            throw new \InvalidArgumentException(
                'El alumno no existe.'
            );
        }

        $v = $this->validarDatos($datos);

        $alumno->actualizarDatos(
            $v['nie'],
            $v['nif'],
            $v['nombre'],
            $v['apellidos'],
            $v['fecha_nacimiento'],
            $v['telefono'],
            $v['email'],
            $v['direccion'],
            $v['localidad'],
            $v['codigo_postal'],
            $v['nombre_tutor'],
            $v['telefono_tutor'],
            $v['email_tutor']
        );

        if ($activo) {
            $alumno->activar();
        } else {
            $alumno->desactivar();
        }

        try {
            $this->alumnoRepository->actualizar($alumno);
        } catch (PDOException $e) {
            $this->gestionarErrorDuplicado($e);
            throw $e;
        }

        return $alumno;
    }

    private function gestionarErrorDuplicado(PDOException $e): void
    {
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new \InvalidArgumentException(
                'Ya existe un alumno con ese NIE o NIF.',
                0,
                $e
            );
        }
    }
}
