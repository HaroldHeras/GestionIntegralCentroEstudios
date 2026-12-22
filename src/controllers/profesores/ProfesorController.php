<?php

namespace App\controllers\profesores;

use App\models\Usuario;
use App\services\ProfesorService;
use App\exceptions\UsuarioDuplicadoException;

class ProfesorController
{
    public function __construct(
        private ProfesorService $profesorService
    ) {}

    public function listar(Usuario $solicitante): void
    {
        $profesores = $this->profesorService->listarProfesores(
            $solicitante->getIdUsuario()
        );

        require __DIR__ . '/../../../views/profesores/profesores.php';
    }

    public function mostrarFormularioCrear(
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        require __DIR__ . '/../../../views/profesores/crear.php';
    }

    public function crear(Usuario $solicitante): void
    {
        $datos = [];

        try {
            $campos = [
                'nif',
                'nombre',
                'apellidos',
                'telefono',
                'email',
                'direccion',
                'especialidad',
                'fecha_nacimiento'
            ];

            foreach ($campos as $campo) {
                $valor = $_POST[$campo] ?? '';

                if (!is_string($valor)) {
                    throw new \InvalidArgumentException(
                        "El campo {$campo} no es válido."
                    );
                }

                $datos[$campo] = $valor;
            }

            $crearAcceso = $_POST['crear_acceso'] ?? '0';

            if (!in_array($crearAcceso, ['0', '1'], true)) {
                throw new \InvalidArgumentException(
                    'La opción de acceso no es válida.'
                );
            }

            if ($crearAcceso === '1') {
                $nombreUsuario = $_POST['nombre_usuario'] ?? null;
                $password = $_POST['password'] ?? null;

                if (
                    !is_string($nombreUsuario) ||
                    !is_string($password)
                ) {
                    throw new \InvalidArgumentException(
                        'Debes introducir usuario y contraseña.'
                    );
                }

                $this->profesorService->registrarProfesorConAcceso(
                    $solicitante->getIdUsuario(),
                    $datos,
                    $nombreUsuario,
                    $password
                );

            } else {
                $this->profesorService->registrarProfesor(
                    $solicitante->getIdUsuario(),
                    $datos
                );
            }

        } catch (\InvalidArgumentException | UsuarioDuplicadoException $e) {

            $valoresAnteriores = $datos;

            $valoresAnteriores['crear_acceso'] =
                is_string($_POST['crear_acceso'] ?? null)
                    ? $_POST['crear_acceso']
                    : '0';

            $valoresAnteriores['nombre_usuario'] =
                is_string($_POST['nombre_usuario'] ?? null)
                    ? $_POST['nombre_usuario']
                    : '';

            // Nunca conservar la contraseña.
            $this->mostrarFormularioCrear(
                $e->getMessage(),
                $valoresAnteriores
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Profesor registrado correctamente.';

        header('Location: index.php?page=dashboard&tab=profesores');
        exit;
    }




    public function mostrarFormularioAcceso(
        Usuario $solicitante,
        int $idProfesor
    ): void {
        // Comprobar permisos y recuperar el profesor.
        $profesores = $this->profesorService->listarProfesores(
            $solicitante->getIdUsuario()
        );

        $profesor = null;

        foreach ($profesores as $item) {
            if ($item->getIdProfesor() === $idProfesor) {
                $profesor = $item;
                break;
            }
        }

        if ($profesor === null) {
            throw new \InvalidArgumentException('El profesor no existe.');
        }

        if ($profesor->getIdUsuario() !== null) {
            throw new \InvalidArgumentException(
                'Este profesor ya tiene una cuenta vinculada.'
            );
        }
        $usuariosDisponibles = $this->profesorService
    ->listarUsuariosDisponibles($solicitante->getIdUsuario());
        require __DIR__ . '/../../../views/profesores/acceso.php';
    }

    public function guardarAcceso(
        Usuario $solicitante,
        int $idProfesor
    ): void {
        try {
            $tipo = $_POST['tipo_acceso'] ?? null;

            if ($tipo === 'nuevo') {
                $nombre = $_POST['nombre_usuario'] ?? null;
                $password = $_POST['password'] ?? null;

                if (!is_string($nombre) || !is_string($password)) {
                    throw new \InvalidArgumentException(
                        'Introduce un usuario y contraseña válidos.'
                    );
                }

                $this->profesorService->crearAccesoProfesorExistente(
                    $solicitante->getIdUsuario(),
                    $idProfesor,
                    $nombre,
                    $password
                );

            } elseif ($tipo === 'existente') {
                $idUsuario = filter_var(
                    $_POST['id_usuario'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($idUsuario === false || $idUsuario === null) {
                    throw new \InvalidArgumentException(
                        'El identificador de usuario no es válido.'
                    );
                }

                $this->profesorService->vincularUsuarioExistente(
                    $solicitante->getIdUsuario(),
                    $idProfesor,
                    $idUsuario
                );

            } else {
                throw new \InvalidArgumentException(
                    'Selecciona una opción de acceso válida.'
                );
            }

        } catch (\InvalidArgumentException | \App\exceptions\UsuarioDuplicadoException $e) {
            $_SESSION['flash_error'] = $e->getMessage();

            header('Location: index.php?page=profesores-acceso&id=' . $idProfesor);
            exit;
        }

        $_SESSION['flash_success'] =
            'Acceso del profesor configurado correctamente.';

        header('Location: index.php?page=dashboard&tab=profesores');
        exit;
    }



    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idProfesor,
        ?string $error_message = null,
        array $valoresAnteriores = []
    ): void {
        $profesorEditar = $this->profesorService->obtenerProfesorParaEditar(
            $solicitante->getIdUsuario(),
            $idProfesor
        );

        require __DIR__ . '/../../../views/profesores/editar.php';
    }

    public function editar(
        Usuario $solicitante,
        int $idProfesor
    ): void {
        $datos = [];

        try {
            $campos = [
                'nif',
                'nombre',
                'apellidos',
                'fecha_nacimiento',
                'telefono',
                'email',
                'direccion',
                'especialidad'
            ];

            foreach ($campos as $campo) {
                $valor = $_POST[$campo] ?? '';

                if (!is_string($valor)) {
                    throw new \InvalidArgumentException(
                        "El campo {$campo} no es válido."
                    );
                }

                $datos[$campo] = $valor;
            }

            $estadoRecibido = $_POST['activo'] ?? null;

            if (
                $estadoRecibido !== null &&
                $estadoRecibido !== '1'
            ) {
                throw new \InvalidArgumentException(
                    'Estado no válido.'
                );
            }

            $activo = $estadoRecibido === '1';

            $this->profesorService->actualizarProfesor(
                $solicitante->getIdUsuario(),
                $idProfesor,
                $datos,
                $activo
            );

        } catch (\InvalidArgumentException $e) {

            $valoresAnteriores = $datos;
            $valoresAnteriores['activo'] =
                ($_POST['activo'] ?? null) === '1';

            http_response_code(422);

            $this->mostrarFormularioEditar(
                $solicitante,
                $idProfesor,
                $e->getMessage(),
                $valoresAnteriores
            );

            return;
        }

        $_SESSION['flash_success'] =
            'Profesor actualizado correctamente.';

        header('Location: index.php?page=dashboard&tab=profesores');
        exit;
    }


}
