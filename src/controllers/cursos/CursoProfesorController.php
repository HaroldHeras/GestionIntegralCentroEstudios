<?php

namespace App\controllers\cursos;

use App\models\Usuario;
use App\services\CursoProfesorService;

class CursoProfesorController
{
    public function __construct(
        private CursoProfesorService $cursoProfesorService
    ) {}

    public function listar(
        Usuario $solicitante,
        int $idCurso
    ): void {
        $idSolicitante = $solicitante->getIdUsuario();

        $asignaciones = $this->cursoProfesorService
            ->listarAsignaciones($idSolicitante, $idCurso);

        $opciones = $this->cursoProfesorService
            ->obtenerOpcionesAsignacion($idSolicitante);

        $profesores = $opciones['profesores'];
        $asignaturas = $opciones['asignaturas'];

        $error_message = $_SESSION['flash_error'] ?? null;
        $success_message = $_SESSION['flash_success'] ?? null;

        unset($_SESSION['flash_error'], $_SESSION['flash_success']);

        require __DIR__ . '/../../../views/cursos/profesores.php';
    }

    public function asignar(
        Usuario $solicitante,
        int $idCurso
    ): void {
        try {
            $idProfesor = filter_var(
                $_POST['id_profesor'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            $idAsignatura = filter_var(
                $_POST['id_asignatura'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if (
                !is_int($idProfesor) ||
                !is_int($idAsignatura)
            ) {
                throw new \InvalidArgumentException(
                    'Selecciona un profesor y una asignatura válidos.'
                );
            }

            $this->cursoProfesorService->asignarProfesor(
                $solicitante->getIdUsuario(),
                $idCurso,
                $idProfesor,
                $idAsignatura
            );

            $_SESSION['flash_success'] =
                'Profesor asignado correctamente.';

        } catch (\InvalidArgumentException $e) {

            $_SESSION['flash_error'] = $e->getMessage();
        }

        header(
            'Location: index.php?page=cursos-profesores&id='
            . $idCurso
        );
        exit;
    }
}
