<?php

namespace App\controllers\asignaturas;

use App\models\Usuario;
use App\services\AsignaturaService;

class AsignaturaController
{
    public function __construct(
        private AsignaturaService $asignaturaService
    ) {}

    public function listar(Usuario $solicitante): void
    {
        $asignaturas = $this->asignaturaService->listarAsignaturas(
            $solicitante->getIdUsuario()
        );

        require __DIR__ . '/../../../views/asignaturas/asignaturas.php';
    }

    public function mostrarFormularioCrear(
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        require __DIR__ . '/../../../views/asignaturas/crear.php';
    }

    public function crear(Usuario $solicitante): void
    {
        $datos = [];

        try {
            $datos = $this->recogerDatos();

            $this->asignaturaService->registrarAsignatura(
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
            'Asignatura registrada correctamente.';

        header('Location: index.php?page=dashboard&tab=asignaturas');
        exit;
    }

    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idAsignatura,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $asignaturaEditar = $this->asignaturaService
            ->obtenerAsignaturaParaEditar(
                $solicitante->getIdUsuario(),
                $idAsignatura
            );

        require __DIR__ . '/../../../views/asignaturas/editar.php';
    }

    public function editar(
        Usuario $solicitante,
        int $idAsignatura
    ): void {
        $datos = [];

        try {
            $datos = $this->recogerDatos();

            $estadoRecibido = $_POST['activa'] ?? null;

            if ($estadoRecibido !== null && $estadoRecibido !== '1') {
                throw new \InvalidArgumentException(
                    'Estado de asignatura no válido.'
                );
            }

            $activa = $estadoRecibido === '1';

            $this->asignaturaService->actualizarAsignatura(
                $solicitante->getIdUsuario(),
                $idAsignatura,
                $datos,
                $activa
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $datos['activa'] = ($_POST['activa'] ?? null) === '1';

            $this->mostrarFormularioEditar(
                $solicitante,
                $idAsignatura,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Asignatura actualizada correctamente.';

        header('Location: index.php?page=dashboard&tab=asignaturas');
        exit;
    }

    private function recogerDatos(): array
    {
        $campos = [
            'codigo',
            'nombre',
            'descripcion',
            'horas_semanales'
        ];

        $datos = [];

        foreach ($campos as $campo) {
            $valor = $_POST[$campo] ?? '';

            if (!is_string($valor)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $datos[$campo] = $valor;
        }

        return $datos;
    }
}
