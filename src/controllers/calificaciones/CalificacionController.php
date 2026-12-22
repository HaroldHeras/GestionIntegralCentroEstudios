<?php

namespace App\controllers\calificaciones;

use App\models\Usuario;
use App\services\CalificacionService;

class CalificacionController
{
    public function __construct(
        private CalificacionService $calificacionService
    ) {}

    public function listar(Usuario $usuario): void
    {
        $calificaciones = $this->calificacionService
            ->listarCalificaciones($usuario->getIdUsuario());

        require __DIR__
            . '/../../../views/calificaciones/calificaciones.php';
    }

    public function mostrarFormularioCrear(
        Usuario $usuario,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $opciones = $this->calificacionService
            ->obtenerOpcionesCalificacion(
                $usuario->getIdUsuario()
            );

        $matriculas = $opciones['matriculas'];
        $asignaciones = $opciones['asignaciones'];
        $evaluaciones = $opciones['evaluaciones'];

        require __DIR__
            . '/../../../views/calificaciones/crear.php';
    }

    public function crear(Usuario $usuario): void
    {
        $datos = $this->recogerDatosCrear();

        try {
            $asignacion = $datos['id_asignacion'] ?? '';

            if (
                !is_string($asignacion) ||
                !preg_match('/^([1-9]\d*):([1-9]\d*)$/',
                    $asignacion, $coincidencias)
            ) {
                throw new \InvalidArgumentException(
                    'Selecciona una asignación docente válida.'
                );
            }

            $datos['id_asignatura'] = $coincidencias[1];
            $datos['id_profesor'] = $coincidencias[2];

            $this->calificacionService->registrarCalificacion(
                $usuario->getIdUsuario(),
                $datos
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $this->mostrarFormularioCrear(
                $usuario,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Calificación registrada correctamente.';

        header('Location: index.php?page=dashboard&tab=notas');
        exit;
    }

    public function mostrarFormularioEditar(
        Usuario $usuario,
        int $idCalificacion,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $calificacionEditar = $this->calificacionService
            ->obtenerCalificacionParaEditar(
                $usuario->getIdUsuario(),
                $idCalificacion
            );

        require __DIR__
            . '/../../../views/calificaciones/editar.php';
    }

    public function editar(
        Usuario $usuario,
        int $idCalificacion
    ): void {
        $datos = $this->recogerDatosEditar();

        try {
            $this->calificacionService->actualizarCalificacion(
                $usuario->getIdUsuario(),
                $idCalificacion,
                $datos
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $this->mostrarFormularioEditar(
                $usuario,
                $idCalificacion,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Calificación actualizada correctamente.';

        header('Location: index.php?page=dashboard&tab=notas');
        exit;
    }

    private function recogerDatosCrear(): array
    {
        return [
            'id_matricula' => $_POST['id_matricula'] ?? null,
            'id_asignacion' => $_POST['id_asignacion'] ?? null,
            'id_evaluacion' => $_POST['id_evaluacion'] ?? null,
            'nota' => $_POST['nota'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null
        ];
    }

    private function recogerDatosEditar(): array
    {
        return [
            'nota' => $_POST['nota'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null
        ];
    }
}
