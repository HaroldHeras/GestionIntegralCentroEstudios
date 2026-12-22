<?php

namespace App\services;

use App\models\Rol;
use App\repositories\CursoProfesorRepository;
use App\repositories\CursoRepository;
use App\repositories\ProfesorRepository;
use App\repositories\AsignaturaRepository;
use App\repositories\UsuarioRepository;
use PDO;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use PDOException;

class CursoProfesorService
{
    public function __construct(
        private CursoProfesorRepository $cursoProfesorRepository,
        private CursoRepository $cursoRepository,
        private ProfesorRepository $profesorRepository,
        private AsignaturaRepository $asignaturaRepository,
        private UsuarioRepository $usuarioRepository,
        private PDO $pdo
    ) {}

    private function exigirAdministrador(int $idSolicitante): void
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
                'No tienes permisos para gestionar asignaciones.'
            );
        }
    }

    public function listarAsignaciones(
        int $idSolicitante,
        int $idCurso
    ): array {
        $this->exigirAdministrador($idSolicitante);

        if ($this->cursoRepository->buscarPorId($idCurso) === null) {
            throw new \InvalidArgumentException(
                'El curso no existe.'
            );
        }

        return $this->cursoProfesorRepository
            ->listarPorCurso($idCurso);
    }

    
    public function asignarProfesor(
        int $idSolicitante,
        int $idCurso,
        int $idProfesor,
        int $idAsignatura
    ): void {
        $this->exigirAdministrador($idSolicitante);

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            
            // 1. Bloquear curso.
            $curso = $this->cursoRepository
                ->buscarPorIdParaActualizar($idCurso);

            if ($curso === null || !$curso->estaActivo()) {
                throw new \InvalidArgumentException(
                    'El curso no existe o está inactivo.'
                );
            }

            // 2. Bloquear asignatura.
            $asignatura = $this->asignaturaRepository
                ->buscarPorIdParaActualizar($idAsignatura);

            if ($asignatura === null || !$asignatura->estaActiva()) {
                throw new \InvalidArgumentException(
                    'La asignatura no existe o está inactiva.'
                );
            }

            // 3. Bloquear profesor.
            $profesor = $this->profesorRepository
                ->buscarPorIdParaActualizar($idProfesor);

            if ($profesor === null || !$profesor->estaActivo()) {
                throw new \InvalidArgumentException(
                    'El profesor no existe o está inactivo.'
                );
            }

            // 4. Crear asignación.
            $this->cursoProfesorRepository->crear(
                $idCurso,
                $idProfesor,
                $idAsignatura
            );


            $this->pdo->commit();

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (
                $e instanceof PDOException &&
                ($e->errorInfo[1] ?? null) === 1062
            ) {
                throw new \InvalidArgumentException(
                    'Este profesor ya imparte esa asignatura en el curso.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }



    public function obtenerOpcionesAsignacion(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        $profesores = array_values(array_filter(
            $this->profesorRepository->buscarTodos(),
            fn($profesor) => $profesor->estaActivo()
        ));

        $asignaturas = array_values(array_filter(
            $this->asignaturaRepository->buscarTodos(),
            fn($asignatura) => $asignatura->estaActiva()
        ));

        return [
            'profesores' => $profesores,
            'asignaturas' => $asignaturas
        ];
    }
}
