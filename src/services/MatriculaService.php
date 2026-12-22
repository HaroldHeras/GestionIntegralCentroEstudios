<?php

namespace App\services;

use App\models\Matricula;
use App\models\EstadoMatricula;
use App\models\Rol;
use App\repositories\MatriculaRepository;
use App\repositories\AlumnoRepository;
use App\repositories\CursoRepository;
use App\repositories\UsuarioRepository;
use PDO;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use DateTimeImmutable;
use PDOException;

class MatriculaService
{
    public function __construct(
        private MatriculaRepository $matriculaRepository,
        private AlumnoRepository $alumnoRepository,
        private CursoRepository $cursoRepository,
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
                'No tienes permisos para gestionar matrículas.'
            );
        }
    }

    public function listarMatriculas(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->matriculaRepository->buscarTodosConDetalles();
    }

    public function obtenerMatriculaParaEditar(
        int $idSolicitante,
        int $idMatricula
    ): Matricula {
        $this->exigirAdministrador($idSolicitante);

        return $this->matriculaRepository->buscarPorId($idMatricula)
            ?? throw new \InvalidArgumentException(
                'La matrícula no existe.'
            );
    }

    public function obtenerOpcionesMatricula(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        $alumnos = array_values(array_filter(
            $this->alumnoRepository->buscarTodos(),
            fn($alumno) => $alumno->estaActivo()
        ));

        $cursos = array_values(array_filter(
            $this->cursoRepository->buscarTodos(),
            fn($curso) => $curso->estaActivo()
        ));

        return [
            'alumnos' => $alumnos,
            'cursos' => $cursos
        ];
    }

    public function registrarMatricula(
        int $idSolicitante,
        array $datos
    ): Matricula {
        $this->exigirAdministrador($idSolicitante);

        $idAlumno = $this->validarId($datos['id_alumno'] ?? null);
        $idCurso = $this->validarId($datos['id_curso'] ?? null);

        $alumno = $this->alumnoRepository->buscarPorId($idAlumno);
        $curso = $this->cursoRepository->buscarPorId($idCurso);

        if ($alumno === null || !$alumno->estaActivo()) {
            throw new \InvalidArgumentException(
                'El alumno no existe o está inactivo.'
            );
        }

        if ($curso === null || !$curso->estaActivo()) {
            throw new \InvalidArgumentException(
                'El curso no existe o está inactivo.'
            );
        }

        $fecha = $this->validarFecha(
            $datos['fecha_matricula'] ?? null
        );

        $observaciones = $this->validarObservaciones(
            $datos['observaciones'] ?? null
        );

        $matricula = new Matricula(
            idAlumno: $idAlumno,
            idCurso: $idCurso,
            fechaMatricula: $fecha,
            estado: EstadoMatricula::Activa,
            observaciones: $observaciones
        );

        try {
            return $this->matriculaRepository->crear($matricula);

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new \InvalidArgumentException(
                    'El alumno ya está matriculado en este curso.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    
    public function actualizarMatricula(
        int $idSolicitante,
        int $idMatricula,
        array $datos
    ): Matricula {
        $this->exigirAdministrador($idSolicitante);

        // Validación de datos antes de iniciar la transacción.
        $estadoRecibido = $datos['estado'] ?? null;

        if (!is_string($estadoRecibido)) {
            throw new \InvalidArgumentException(
                'Debes seleccionar un estado válido.'
            );
        }

        $estado = EstadoMatricula::tryFrom($estadoRecibido);

        if ($estado === null) {
            throw new \InvalidArgumentException(
                'El estado de la matrícula no es válido.'
            );
        }

        $observaciones = $this->validarObservaciones(
            $datos['observaciones'] ?? null
        );

        // Lectura preliminar para identificar el curso.
        $matriculaPrevia = $this->matriculaRepository
            ->buscarPorId($idMatricula)
            ?? throw new \InvalidArgumentException(
                'La matrícula no existe.'
            );

        $idCurso = $matriculaPrevia->getIdCurso();

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            // 1. Bloquear primero el curso.
            $curso = $this->cursoRepository
                ->buscarPorIdParaActualizar($idCurso)
                ?? throw new \InvalidArgumentException(
                    'El curso no existe.'
                );

            // 2. Bloquear después la matrícula.
            $matricula = $this->matriculaRepository
                ->buscarPorIdParaActualizar($idMatricula)
                ?? throw new \InvalidArgumentException(
                    'La matrícula no existe.'
                );

            // Confirmar que sigue perteneciendo al mismo curso.
            if ($matricula->getIdCurso() !== $idCurso) {
                throw new \RuntimeException(
                    'La matrícula ha cambiado durante la operación.'
                );
            }

            // 3. Actualizar estado y observaciones.
            $matricula->cambiarEstado($estado);
            $matricula->actualizarObservaciones(
                $observaciones
            );

            $this->matriculaRepository->actualizar(
                $matricula
            );

            // 4. Confirmar los cambios.
            $this->pdo->commit();

            return $matricula;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }


    private function validarId(mixed $id): int
    {
        $idValidado = filter_var(
            $id,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!is_int($idValidado)) {
            throw new \InvalidArgumentException(
                'Identificador no válido.'
            );
        }

        return $idValidado;
    }

    private function validarFecha(mixed $valor): DateTimeImmutable
    {
        if (!is_string($valor)) {
            throw new \InvalidArgumentException(
                'Fecha de matrícula no válida.'
            );
        }

        $fecha = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $valor
        );

        if (
            $fecha === false ||
            $fecha->format('Y-m-d') !== $valor
        ) {
            throw new \InvalidArgumentException(
                'La fecha de matrícula debe tener el formato AAAA-MM-DD.'
            );
        }

        return $fecha;
    }

    private function validarObservaciones(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }

        if (!is_string($valor)) {
            throw new \InvalidArgumentException(
                'Las observaciones no son válidas.'
            );
        }

        $valor = trim($valor);

        return $valor === '' ? null : $valor;
    }
}
