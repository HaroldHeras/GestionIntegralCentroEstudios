<?php

namespace App\controllers\cursos;

use App\models\Usuario;
use App\services\CursoService;

class CursoController
{
    public function __construct(
        private CursoService $cursoService
    ) {}

    public function listar(Usuario $solicitante): void
    {
        $cursos = $this->cursoService->listarCursos(
            $solicitante->getIdUsuario()
        );

        require __DIR__ . '/../../../views/cursos/cursos.php';
    }

    public function mostrarFormularioCrear(
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        require __DIR__ . '/../../../views/cursos/crear.php';
    }

    public function crear(Usuario $solicitante): void
    {
        $datos = [];

        try {
            $datos = $this->recogerDatos();

            $this->cursoService->registrarCurso(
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
            'Curso registrado correctamente.';

        header('Location: index.php?page=dashboard&tab=cursos');
        exit;
    }

    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idCurso,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $cursoEditar = $this->cursoService->obtenerCursoParaEditar(
            $solicitante->getIdUsuario(),
            $idCurso
        );

        require __DIR__ . '/../../../views/cursos/editar.php';
    }

    public function editar(Usuario $solicitante, int $idCurso): void
    {
        $datos = [];

        try {
            $datos = $this->recogerDatos();

            $estadoRecibido = $_POST['activo'] ?? null;

            if ($estadoRecibido !== null && $estadoRecibido !== '1') {
                throw new \InvalidArgumentException(
                    'Estado del curso no válido.'
                );
            }

            $activo = $estadoRecibido === '1';

            $this->cursoService->actualizarCurso(
                $solicitante->getIdUsuario(),
                $idCurso,
                $datos,
                $activo
            );

        } catch (\InvalidArgumentException $e) {

            http_response_code(422);

            $datos['activo'] = ($_POST['activo'] ?? null) === '1';

            $this->mostrarFormularioEditar(
                $solicitante,
                $idCurso,
                $e->getMessage(),
                $datos
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Curso actualizado correctamente.';

        header('Location: index.php?page=dashboard&tab=cursos');
        exit;
    }

    private function recogerDatos(): array
    {
        $campos = [
            'codigo',
            'nombre',
            'nivel',
            'grupo',
            'anio_academico',
            'aula',
            'turno',
            'fecha_inicio',
            'fecha_fin'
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
