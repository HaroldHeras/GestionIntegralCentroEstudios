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
use App\repositories\CalificacionAuditoriaRepository;
use PDO;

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
        private UsuarioRepository $usuarioRepository,
        private CalificacionAuditoriaRepository $auditoriaRepository,
        private PDO $pdo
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

        // Lectura preliminar para conocer qué curso bloquear.
        // No constituye todavía una validación definitiva.
        $matricula = $this->matriculaRepository
            ->buscarPorId($idMatricula)
            ?? throw new \InvalidArgumentException(
                'La matrícula no existe.'
            );

        $idCurso = $matricula->getIdCurso();

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $this->bloquearContextoParaRegistro(
                $idCurso,
                $idEvaluacion,
                $idMatricula
            );

            $this->bloquearAsignatura($idAsignatura);

            // Validamos nuevamente con las filas bloqueadas.
            $idCurso = $this->comprobarContextoAcademico(
                $idMatricula,
                $idAsignatura,
                $idEvaluacion
            );

            if ($usuario->getRol() === Rol::Administrador) {
                $idProfesor = $this->validarId(
                    $datos['id_profesor'] ?? null
                );            

                
            } elseif ($usuario->getRol() === Rol::Profesor) {
                $idProfesor = $this->obtenerProfesorSolicitante(
                    $idSolicitante
                );
            } else {
                throw new OperacionNoAutorizadaException(
                    'No tienes permisos para registrar calificaciones.'
                );
            }

            $this->bloquearProfesor(
                $idProfesor,
                $usuario->getRol() === Rol::Profesor
                    ? $idSolicitante
                    : null
            );


            $this->confirmarPermisosSolicitante(
                $idSolicitante,
                $usuario->getRol()
            );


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

            $calificacion = $this->calificacionRepository
                ->crear($calificacion);

            $this->pdo->commit();

            return $calificacion;

        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (
                $e instanceof PDOException &&
                ($e->errorInfo[1] ?? null) === 1062
            ) {
                throw new \InvalidArgumentException(
                    'Ya existe una calificación para esta '
                    . 'matrícula, asignatura y evaluación.',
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

        // Comprobar usuario y validar los nuevos datos.
        $usuario = $this->obtenerUsuario($idSolicitante);

        $notaNueva = $this->validarNota(
            $datos['nota'] ?? null
        );

        $observacionesNuevas = $this->validarObservaciones(
            $datos['observaciones'] ?? null
        );

        $calificacionPrevia = $this->calificacionRepository
            ->buscarPorId($idCalificacion)
            ?? throw new \InvalidArgumentException(
                'La calificación no existe.'
            );

        $idMatricula = $calificacionPrevia->getIdMatricula();
        $idEvaluacion = $calificacionPrevia->getIdEvaluacion();

        $matriculaPrevia = $this->matriculaRepository
            ->buscarPorId($idMatricula)
            ?? throw new \InvalidArgumentException(
                'La matrícula no existe.'
            );

        $idCurso = $matriculaPrevia->getIdCurso();


        $idProfesorSolicitante = null;

        if ($usuario->getRol() === Rol::Profesor) {
            $idProfesorSolicitante =
                $this->obtenerProfesorSolicitante($idSolicitante);
        }


        // Este método se llama desde una operación HTTP independiente.
        // No permitimos iniciar otra transacción encima de una existente.
        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {

            // Bloquear curso, evaluación y matrícula, en ese orden.
            $this->bloquearContextoParaRegistro(
                $idCurso,
                $idEvaluacion,
                $idMatricula
            );


            $this->bloquearAsignatura(
                $calificacionPrevia->getIdAsignatura()
            );

            if ($idProfesorSolicitante !== null) {
                $this->bloquearProfesor(
                    $idProfesorSolicitante,
                    $idSolicitante
                );
            }


            $this->confirmarPermisosSolicitante(
                $idSolicitante,
                $usuario->getRol()
            );



            // Bloquear la calificación después de su contexto.
            $calificacion = $this->calificacionRepository
                ->buscarPorIdParaActualizar($idCalificacion)
                ?? throw new \InvalidArgumentException(
                    'La calificación no existe.'
                );

            // Comprobar que las relaciones siguen siendo las mismas.
            if (
                $calificacion->getIdMatricula() !== $idMatricula ||
                $calificacion->getIdEvaluacion() !== $idEvaluacion ||
                $calificacion->getIdAsignatura() !==
                    $calificacionPrevia->getIdAsignatura()
            ) {
                throw new \RuntimeException(
                    'La calificación ha cambiado durante la operación.'
                );
            }

            // Comprobar que la matrícula, curso, asignatura
            // y evaluación permiten modificar esta nota.
            $idCurso = $this->comprobarContextoAcademico(
                $calificacion->getIdMatricula(),
                $calificacion->getIdAsignatura(),
                $calificacion->getIdEvaluacion()
            );

            if ($usuario->getRol() === Rol::Administrador) {

                // El administrador conserva al profesor responsable.
                $idProfesor = $calificacion->getIdProfesor();

            } elseif ($usuario->getRol() === Rol::Profesor) {

               if (!$this->profesorAsignado(
                    $idCurso,
                    $idProfesorSolicitante,
                    $calificacion->getIdAsignatura()
                )) {
                    throw new OperacionNoAutorizadaException(
                        'No puedes modificar esta calificación.'
                    );
                }

                // Conservamos al profesor responsable original.
                $idProfesor = $calificacion->getIdProfesor();

            } else {

                throw new OperacionNoAutorizadaException(
                    'No tienes permisos para modificar calificaciones.'
                );
            }

            // Guardamos los valores anteriores antes de modificar.
            $notaAnterior = $calificacion->getNota();

            $observacionesAnteriores =
                $calificacion->getObservaciones();

            $profesorAnterior = $calificacion->getIdProfesor();

            // Si nada cambia, no necesitamos UPDATE ni auditoría.
            if (
                $notaAnterior === $notaNueva &&
                $observacionesAnteriores === $observacionesNuevas &&
                $profesorAnterior === $idProfesor
            ) {
                $this->pdo->commit();
                return $calificacion;
            }

            // Modificar la entidad.
            $calificacion->actualizarNota(
                $notaNueva,
                $observacionesNuevas,
                $idProfesor
            );

            // Primera escritura: actualizar la calificación.
            $this->calificacionRepository
                ->actualizar($calificacion);

            // Segunda escritura: registrar el cambio.
            $this->auditoriaRepository->registrarCambio(
                idCalificacion: $idCalificacion,
                idUsuario: $idSolicitante,
                notaAnterior: $notaAnterior,
                notaNueva: $notaNueva,
                observacionesAnteriores: $observacionesAnteriores,
                observacionesNuevas: $observacionesNuevas
            );

            // Confirmar ambas operaciones conjuntamente.
            $this->pdo->commit();

            return $calificacion;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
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



    private function bloquearContextoParaRegistro(
        int $idCurso,
        int $idEvaluacion,
        int $idMatricula
    ): void {
        // 1. Bloquear curso.
        $stmt = $this->pdo->prepare(
            "SELECT id_curso FROM cursos
            WHERE id_curso = :id FOR UPDATE"
        );
        $stmt->execute([':id' => $idCurso]);

        if (!$stmt->fetchColumn()) {
            throw new \InvalidArgumentException(
                'El curso no existe.'
            );
        }

        // 2. Bloquear evaluación.
        $stmt = $this->pdo->prepare(
            "SELECT id_evaluacion FROM evaluaciones
            WHERE id_evaluacion = :id FOR UPDATE"
        );
        $stmt->execute([':id' => $idEvaluacion]);

        if (!$stmt->fetchColumn()) {
            throw new \InvalidArgumentException(
                'La evaluación no existe.'
            );
        }

        // 3. Bloquear matrícula y verificar su curso.
        $stmt = $this->pdo->prepare(
            "SELECT id_curso FROM matriculas
            WHERE id_matricula = :id FOR UPDATE"
        );
        $stmt->execute([':id' => $idMatricula]);

        $cursoMatricula = $stmt->fetchColumn();

        if (
            $cursoMatricula === false ||
            (int) $cursoMatricula !== $idCurso
        ) {
            throw new \InvalidArgumentException(
                'La matrícula ha cambiado o no existe.'
            );
        }
    }



    private function bloquearAsignatura(int $idAsignatura): void
    {
        $asignatura = $this->asignaturaRepository
            ->buscarPorIdParaActualizar($idAsignatura);

        if ($asignatura === null || !$asignatura->estaActiva()) {
            throw new \InvalidArgumentException(
                'La asignatura no existe o está inactiva.'
            );
        }
    }

    private function bloquearProfesor(
        int $idProfesor,
        ?int $idUsuarioSolicitante = null
    ): void {
        $profesor = $this->profesorRepository
            ->buscarPorIdParaActualizar($idProfesor);

        if ($profesor === null || !$profesor->estaActivo()) {
            throw new OperacionNoAutorizadaException(
                'El profesor no existe o está inactivo.'
            );
        }

        // Si actúa como profesor, comprobar también su vinculación.
        if (
            $idUsuarioSolicitante !== null &&
            $profesor->getIdUsuario() !== $idUsuarioSolicitante
        ) {
            throw new OperacionNoAutorizadaException(
                'El perfil del profesor ya no corresponde al usuario.'
            );
        }
    }



    private function confirmarPermisosSolicitante(
        int $idSolicitante,
        Rol $rolEsperado
    ): void {
        $usuario = $this->usuarioRepository
            ->buscarPorIdParaActualizar($idSolicitante);

        if ($usuario === null || !$usuario->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'El usuario ya no está activo.'
            );
        }

        if ($usuario->getRol() !== $rolEsperado) {
            throw new OperacionNoAutorizadaException(
                'Los permisos del usuario han cambiado.'
            );
        }
    }




}
