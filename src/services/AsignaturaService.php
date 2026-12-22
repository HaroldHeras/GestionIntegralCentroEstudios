<?php

namespace App\services;

use App\models\Asignatura;
use App\models\Rol;
use App\repositories\AsignaturaRepository;
use App\repositories\UsuarioRepository;
use PDO;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use PDOException;

class AsignaturaService
{
    public function __construct(
        private AsignaturaRepository $asignaturaRepository,
        private UsuarioRepository $usuarioRepository,
        private PDO $pdo
    ) {}

    private function exigirAdministrador(int $idSolicitante): void
    {
        $usuario = $this->usuarioRepository->buscarPorId($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inexistente o inactivo.'
            );
        }

        if ($usuario->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para gestionar asignaturas.'
            );
        }
    }

    public function listarAsignaturas(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->asignaturaRepository->buscarTodos();
    }

    public function obtenerAsignaturaParaEditar(
        int $idSolicitante,
        int $idAsignatura
    ): Asignatura {
        $this->exigirAdministrador($idSolicitante);

        return $this->asignaturaRepository->buscarPorId($idAsignatura)
            ?? throw new \InvalidArgumentException(
                'La asignatura no existe.'
            );
    }

    private function validarDatos(array $datos): array
    {
        $codigo = $datos['codigo'] ?? null;
        $nombre = $datos['nombre'] ?? null;
        $descripcion = $datos['descripcion'] ?? null;
        $horas = $datos['horas_semanales'] ?? null;

        if (!is_string($codigo) || !is_string($nombre)) {
            throw new \InvalidArgumentException(
                'Código o nombre no válidos.'
            );
        }

        $codigo = trim($codigo);
        $nombre = trim($nombre);

        if ($codigo === '' || mb_strlen($codigo) > 20) {
            throw new \InvalidArgumentException(
                'Código de asignatura no válido.'
            );
        }

        if ($nombre === '' || mb_strlen($nombre) > 120) {
            throw new \InvalidArgumentException(
                'Nombre de asignatura no válido.'
            );
        }

        if ($descripcion !== null && !is_string($descripcion)) {
            throw new \InvalidArgumentException(
                'Descripción no válida.'
            );
        }

        $descripcion = $descripcion === null
            ? ''
            : trim($descripcion);

        $descripcion = $descripcion === '' ? null : $descripcion;

        $horasValidadas = filter_var(
            $horas,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 127]]
        );

        if ($horasValidadas === false) {
            throw new \InvalidArgumentException(
                'Las horas semanales deben estar entre 1 y 127.'
            );
        }

        return [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'horas_semanales' => $horasValidadas
        ];
    }

    public function registrarAsignatura(
        int $idSolicitante,
        array $datos
    ): Asignatura {
        $this->exigirAdministrador($idSolicitante);
        $v = $this->validarDatos($datos);

        $asignatura = new Asignatura(
            codigo: $v['codigo'],
            nombre: $v['nombre'],
            horasSemanales: $v['horas_semanales'],
            descripcion: $v['descripcion']
        );

        try {
            return $this->asignaturaRepository->crear($asignatura);
        } catch (PDOException $e) {
            $this->gestionarDuplicado($e);
            throw $e;
        }
    }

    
    public function actualizarAsignatura(
        int $idSolicitante,
        int $idAsignatura,
        array $datos,
        bool $activa
    ): Asignatura {
        $this->exigirAdministrador($idSolicitante);

        $v = $this->validarDatos($datos);

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $asignatura = $this->asignaturaRepository
                ->buscarPorIdParaActualizar($idAsignatura)
                ?? throw new \InvalidArgumentException(
                    'La asignatura no existe.'
                );

            $asignatura->actualizarDatos(
                $v['codigo'],
                $v['nombre'],
                $v['horas_semanales'],
                $v['descripcion']
            );

            if ($activa) {
                $asignatura->activar();
            } else {
                $asignatura->desactivar();
            }

            $this->asignaturaRepository->actualizar(
                $asignatura
            );

            $this->pdo->commit();

            return $asignatura;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($e instanceof \PDOException) {
                $this->gestionarDuplicado($e);
            }

            throw $e;
        }
    }


    private function gestionarDuplicado(PDOException $e): void
    {
        if (($e->errorInfo[1] ?? null) === 1062) {
            throw new \InvalidArgumentException(
                'Ya existe una asignatura con ese código.',
                0,
                $e
            );
        }
    }
}
