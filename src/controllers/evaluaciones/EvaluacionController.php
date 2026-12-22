<?php

namespace App\controllers\evaluaciones;

use App\models\Usuario;
use App\services\EvaluacionService;

class EvaluacionController
{
    public function __construct(
        private EvaluacionService $evaluacionService
    ) {}

    public function listar(Usuario $solicitante): void
    {
        $evaluaciones = $this->evaluacionService
            ->listarEvaluaciones(
                $solicitante->getIdUsuario()
            );

        require __DIR__ . '/../../../views/evaluaciones/evaluaciones.php';
    }

    public function mostrarFormularioCrear(
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        require __DIR__ . '/../../../views/evaluaciones/crear.php';
    }

    public function crear(Usuario $solicitante): void
    {
        $datos = $this->recogerDatos();

        try {
            $this->evaluacionService->registrarEvaluacion(
                $solicitante->getIdUsuario(),
                $datos
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $this->mostrarFormularioCrear(
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Evaluación registrada correctamente.';

        header('Location: index.php?page=dashboard&tab=evaluaciones');
        exit;
    }

    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idEvaluacion,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $evaluacionEditar = $this->evaluacionService
            ->obtenerEvaluacionParaEditar(
                $solicitante->getIdUsuario(),
                $idEvaluacion
            );

        require __DIR__ . '/../../../views/evaluaciones/editar.php';
    }

    public function editar(
        Usuario $solicitante,
        int $idEvaluacion
    ): void {
        $datos = $this->recogerDatos();

        try {
            $this->evaluacionService->actualizarEvaluacion(
                $solicitante->getIdUsuario(),
                $idEvaluacion,
                $datos
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $this->mostrarFormularioEditar(
                $solicitante,
                $idEvaluacion,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Evaluación actualizada correctamente.';

        header('Location: index.php?page=dashboard&tab=evaluaciones');
        exit;
    }

    private function recogerDatos(): array
    {
        return [
            'nombre' => $_POST['nombre'] ?? null,
            'anio_academico' => $_POST['anio_academico'] ?? null,
            'fecha_inicio' => $_POST['fecha_inicio'] ?? null,
            'fecha_fin' => $_POST['fecha_fin'] ?? null,
            'porcentaje' => $_POST['porcentaje'] ?? null
        ];
    }
}
