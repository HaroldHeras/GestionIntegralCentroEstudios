<?php

namespace App\controllers\alumnos;

use App\models\Usuario;
use App\services\AlumnoService;

class AlumnoController
{
    public function __construct(
        private AlumnoService $alumnoService
    ) {}

    public function listar(Usuario $solicitante): void
    {
        $alumnos = $this->alumnoService->listarAlumnos(
            $solicitante->getIdUsuario()
        );

        require __DIR__ . '/../../../views/alumnos/alumnos.php';
    }

    public function mostrarFormularioCrear(
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        require __DIR__ . '/../../../views/alumnos/crear.php';
    }

    public function crear(Usuario $solicitante): void
    {
        $datos = [];

        try {
            $datos = $this->recogerDatos();
            $this->alumnoService->registrarAlumno(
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

        $_SESSION['flash_success'] = 'Alumno registrado correctamente.';
        header('Location: index.php?page=dashboard&tab=alumnos');
        exit;
    }

    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idAlumno,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $alumnoEditar = $this->alumnoService->obtenerAlumnoParaEditar(
            $solicitante->getIdUsuario(),
            $idAlumno
        );

        require __DIR__ . '/../../../views/alumnos/editar.php';
    }

    public function editar(Usuario $solicitante, int $idAlumno): void
    {

        $datos = [];
        try {
            $datos = $this->recogerDatos();

            $estadoRecibido = $_POST['activo'] ?? null;

            if ($estadoRecibido !== null && $estadoRecibido !== '1') {
                throw new \InvalidArgumentException(
                    'Estado del alumno no válido.'
                );
            }

            $activo = $estadoRecibido === '1';

            $this->alumnoService->actualizarAlumno(
                $solicitante->getIdUsuario(),
                $idAlumno,
                $datos,
                $activo
            );
        } catch (\InvalidArgumentException $e) {
            http_response_code(422);

            $datos['activo'] = ($_POST['activo'] ?? null) === '1';

            $this->mostrarFormularioEditar(
                $solicitante,
                $idAlumno,
                $e->getMessage(),
                $datos
            );
            return;
        }

        $_SESSION['flash_success'] = 'Alumno actualizado correctamente.';
        header('Location: index.php?page=dashboard&tab=alumnos');
        exit;
    }

    private function recogerDatos(): array
    {
        $campos = [
            'nie', 'nif', 'nombre', 'apellidos',
            'fecha_nacimiento', 'telefono', 'email',
            'direccion', 'localidad', 'codigo_postal',
            'nombre_tutor', 'telefono_tutor', 'email_tutor'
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
