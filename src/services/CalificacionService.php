<?php

namespace App\services;

use App\models\Calificacion;
use App\models\Rol;
use App\repositories\CalificacionRepository;
use App\repositories\MatriculaRepository;
use App\repositories\CursoRepository;
use App\repositories\AsignaturaRepository;
use App\repositories\EvaluacionRepository;
use App\repositories\ProfesorRepository;
use App\repositories\CursoProfesorRepository;
use App\repositories\UsuarioRepository;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;
use PDOException;

class CalificacionService
{
    public function __construct(
        private CalificacionRepository $calificacionRepository,
        private MatriculaRepository $matriculaRepository,
        private CursoRepository $cursoRepository,
        private AsignaturaRepository $asignaturaRepository,
        private EvaluacionRepository $evaluacionRepository,
        private ProfesorRepository $profesorRepository,
        private CursoProfesorRepository $cursoProfesorRepository,
        private UsuarioRepository $usuarioRepository
    ) {}

    private function obtenerUsuario(int $idSolicitante): object
    {
        $usuario = $this->usuarioRepository
            ->buscarPorId($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inexistente o inactivo.'
            );
        }

        return $usuario;
    }

    private function obtenerProfesorSolicitante(
        int $idSolicitante
    ): int {
        $profesor = $this->profesorRepository
            ->buscarPorIdUsuario($idSolicitante);

        if ($profesor === null || !$profesor->estaActivo()) {
            throw new OperacionNoAutorizadaException(
                'No tienes un perfil de profesor activo.'
            );
        }

        return $profesor->getIdProfesor();
    }

    private function validarId(mixed $valor): int
    {
        $id = filter_var(
            $valor,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if (!is_int($id)) {
            throw new \InvalidArgumentException(
                'Identificador no válido.'
            );
        }

        return $id;
    }

    private function validarNota(mixed $valor): string
    {
        if (!is_string($valor) && !is_int($valor)) {
            throw new \InvalidArgumentException(
                'La nota no es válida.'
            );
        }

        $valor = trim((string) $valor);

        if (!preg_match('/^(?:\d{1,2})(?:\.\d{1,2})?$/', $valor)) {
            throw new \InvalidArgumentException(
                'La nota debe tener como máximo dos decimales.'
            );
        }

        if ((float) $valor > 10) {
            throw new \InvalidArgumentException(
                'La nota debe estar entre 0 y 10.'
            );
        }

        return number_format((float) $valor, 2, '.', '');
    }

    private function validarObservaciones(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (!is_string($valor)) {
            throw new \InvalidArgumentException(
                'Observaciones no válidas.'
            );
        }

        $valor = trim($valor);

        if (mb_strlen($valor) > 500) {
            throw new \InvalidArgumentException(
                'Las observaciones no pueden superar 500 caracteres.'
            );
        }

        return $valor === '' ? null : $valor;
    }

    private function comprobarContextoAcademico(
        int $idMatricula,
        int $idAsignatura,
        int $idEvaluacion
    ): int {
        $matricula = $this->matriculaRepository
            ->buscarPorId($idMatricula);

        if (
            $matricula === null ||
            $matricula->getEstado()->value !== 'activa'
        ) {
            throw new \InvalidArgumentException(
                'La matrícula no existe o no está activa.'
            );
        }

        $curso = $this->cursoRepository
            ->buscarPorId($matricula->getIdCurso());

        if ($curso === null || !$curso->estaActivo()) {
            throw new \InvalidArgumentException(
                'El curso no existe o está inactivo.'
            );
        }

        $asignatura = $this->asignaturaRepository
            ->buscarPorId($idAsignatura);

        if ($asignatura === null || !$asignatura->estaActiva()) {
            throw new \InvalidArgumentException(
                'La asignatura no existe o está inactiva.'
            );
        }

        $evaluacion = $this->evaluacionRepository
            ->buscarPorId($idEvaluacion);

        if ($evaluacion === null) {
            throw new \InvalidArgumentException(
                'La evaluación no existe.'
            );
        }

        if (
            $evaluacion->getAnioAcademico() !==
            $curso->getAnioAcademico()
        ) {
            throw new \InvalidArgumentException(
                'La evaluación no corresponde al año académico del curso.'
            );
        }

        return $curso->getIdCurso();
    }

    private function profesorAsignado(
        int $idCurso,
        int $idProfesor,
        int $idAsignatura
    ): bool {
        $asignaciones = $this->cursoProfesorRepository
            ->listarPorCurso($idCurso);

        foreach ($asignaciones as $asignacion) {
            if (
                (int) $asignacion['id_profesor'] === $idProfesor &&
                (int) $asignacion['id_asignatura'] === $idAsignatura
            ) {
                return true;
            }
        }

        return false;
    }

    public function registrarCalificacion(
        int $idSolicitante,
        array $datos
    ): Calificacion {
        $usuario = $this->obtenerUsuario($idSolicitante);

        $idMatricula = $this->validarId(
            $datos['id_matricula'] ?? null
        );

        $idAsignatura = $this->validarId(
            $datos['id_asignatura'] ?? null
        );

        $idEvaluacion = $this->validarId(
            $datos['id_evaluacion'] ?? null
        );

        $nota = $this->validarNota($datos['nota'] ?? null);
        $observaciones = $this->validarObservaciones(
            $datos['observaciones'] ?? null
        );

        $idCurso = $this->comprobarContextoAcademico(
            $idMatricula,
            $idAsignatura,
            $idEvaluacion
        );

        if ($usuario->getRol() === Rol::Administrador) {
            // El administrador selecciona al profesor responsable.
            $idProfesor = $this->validarId(
                $datos['id_profesor'] ?? null
            );

            $profesor = $this->profesorRepository
                ->buscarPorId($idProfesor);

            if ($profesor === null || !$profesor->estaActivo()) {
                throw new \InvalidArgumentException(
                    'El profesor seleccionado no está activo.'
                );
            }

        } else {
            // Nunca confiamos en un id_profesor enviado por el cliente.
            $idProfesor = $this->obtenerProfesorSolicitante(
                $idSolicitante
            );
        }

        if (!$this->profesorAsignado(
            $idCurso,
            $idProfesor,
            $idAsignatura
        )) {
            throw new OperacionNoAutorizadaException(
                'El profesor no está asignado a esta asignatura y curso.'
            );
        }

        $calificacion = new Calificacion(
            idMatricula: $idMatricula,
            idAsignatura: $idAsignatura,
            idEvaluacion: $idEvaluacion,
            idProfesor: $idProfesor,
            nota: $nota,
            observaciones: $observaciones
        );

        try {
            return $this->calificacionRepository
                ->crear($calificacion);

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new \InvalidArgumentException(
                    'Ya existe una calificación para esta matrícula, asignatura y evaluación.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    public function actualizarCalificacion(
        int $idSolicitante,
        int $idCalificacion,
        array $datos
    ): Calificacion {
        $usuario = $this->obtenerUsuario($idSolicitante);

        $calificacion = $this->calificacionRepository
            ->buscarPorId($idCalificacion)
            ?? throw new \InvalidArgumentException(
                'La calificación no existe.'
            );

        $idCurso = $this->comprobarContextoAcademico(
            $calificacion->getIdMatricula(),
            $calificacion->getIdAsignatura(),
            $calificacion->getIdEvaluacion()
        );

        if ($usuario->getRol() === Rol::Administrador) {
            // Conservamos al profesor responsable original.
            $idProfesor = $calificacion->getIdProfesor();

        } else {
            $idProfesor = $this->obtenerProfesorSolicitante(
                $idSolicitante
            );

            if (!$this->profesorAsignado(
                $idCurso,
                $idProfesor,
                $calificacion->getIdAsignatura()
            )) {
                throw new OperacionNoAutorizadaException(
                    'No puedes modificar calificaciones de otra asignatura.'
                );
            }
        }

        $nota = $this->validarNota($datos['nota'] ?? null);

        $observaciones = $this->validarObservaciones(
            $datos['observaciones'] ?? null
        );

        $calificacion->actualizarNota(
            $nota,
            $observaciones,
            $idProfesor
        );

        $this->calificacionRepository->actualizar($calificacion);

        return $calificacion;
    }




    public function listarCalificaciones(int $idSolicitante): array
    {
        $usuario = $this->obtenerUsuario($idSolicitante);

        if ($usuario->getRol() === Rol::Administrador) {
            return $this->calificacionRepository->listarConDetalles();
        }

        if ($usuario->getRol() !== Rol::Profesor) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para consultar calificaciones.'
            );
        }

        $idProfesor = $this->obtenerProfesorSolicitante(
            $idSolicitante
        );

        return $this->calificacionRepository
            ->listarConDetalles($idProfesor);
    }

    public function obtenerOpcionesCalificacion(
        int $idSolicitante
    ): array {
        $usuario = $this->obtenerUsuario($idSolicitante);

        if ($usuario->getRol() === Rol::Administrador) {
            return $this->calificacionRepository
                ->obtenerOpcionesAlta();
        }

        if ($usuario->getRol() !== Rol::Profesor) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para registrar calificaciones.'
            );
        }

        $idProfesor = $this->obtenerProfesorSolicitante(
            $idSolicitante
        );

        return $this->calificacionRepository
            ->obtenerOpcionesAlta($idProfesor);
    }

    public function obtenerCalificacionParaEditar(
        int $idSolicitante,
        int $idCalificacion
    ): Calificacion {
        $usuario = $this->obtenerUsuario($idSolicitante);

        $calificacion = $this->calificacionRepository
            ->buscarPorId($idCalificacion)
            ?? throw new \InvalidArgumentException(
                'La calificación no existe.'
            );

        if ($usuario->getRol() === Rol::Administrador) {
            return $calificacion;
        }

        if ($usuario->getRol() !== Rol::Profesor) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para editar calificaciones.'
            );
        }

        $idProfesor = $this->obtenerProfesorSolicitante(
            $idSolicitante
        );

        $matricula = $this->matriculaRepository
            ->buscarPorId($calificacion->getIdMatricula());

        if (
            $matricula === null ||
            !$this->profesorAsignado(
                $matricula->getIdCurso(),
                $idProfesor,
                $calificacion->getIdAsignatura()
            )
        ) {
            throw new OperacionNoAutorizadaException(
                'No puedes editar esta calificación.'
            );
        }

        return $calificacion;
    }

}
