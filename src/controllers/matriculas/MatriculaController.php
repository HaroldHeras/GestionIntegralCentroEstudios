<?php

namespace App\controllers\matriculas;

use App\models\Usuario;
use App\services\MatriculaService;

class MatriculaController
{
    public function __construct(
        private MatriculaService $matriculaService
    ) {}

    public function listar(Usuario $solicitante): void
    {
        $matriculas = $this->matriculaService->listarMatriculas(
            $solicitante->getIdUsuario()
        );

        require __DIR__ . '/../../../views/matriculas/matriculas.php';
    }

    public function mostrarFormularioCrear(
        Usuario $solicitante,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $opciones = $this->matriculaService->obtenerOpcionesMatricula(
            $solicitante->getIdUsuario()
        );

        $alumnos = $opciones['alumnos'];
        $cursos = $opciones['cursos'];

        require __DIR__ . '/../../../views/matriculas/crear.php';
    }

    public function crear(Usuario $solicitante): void
    {
        $datos = $this->recogerDatosCrear();

        try {
            $this->matriculaService->registrarMatricula(
                $solicitante->getIdUsuario(),
                $datos
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $this->mostrarFormularioCrear(
                $solicitante,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Matrícula registrada correctamente.';

        header('Location: index.php?page=dashboard&tab=matriculas');
        exit;
    }

    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idMatricula,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $matriculaEditar = $this->matriculaService
            ->obtenerMatriculaParaEditar(
                $solicitante->getIdUsuario(),
                $idMatricula
            );

        require __DIR__ . '/../../../views/matriculas/editar.php';
    }

    public function editar(
        Usuario $solicitante,
        int $idMatricula
    ): void {
        $datos = $this->recogerDatosEditar();

        try {
            $this->matriculaService->actualizarMatricula(
                $solicitante->getIdUsuario(),
                $idMatricula,
                $datos
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $this->mostrarFormularioEditar(
                $solicitante,
                $idMatricula,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Matrícula actualizada correctamente.';

        header('Location: index.php?page=dashboard&tab=matriculas');
        exit;
    }

    private function recogerDatosCrear(): array
    {
        return [
            'id_alumno' => $_POST['id_alumno'] ?? null,
            'id_curso' => $_POST['id_curso'] ?? null,
            'fecha_matricula' => $_POST['fecha_matricula'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null
        ];
    }

    private function recogerDatosEditar(): array
    {
        return [
            'estado' => $_POST['estado'] ?? null,
            'observaciones' => $_POST['observaciones'] ?? null
        ];
    }
}
