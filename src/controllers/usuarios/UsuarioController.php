<?php

namespace App\controllers\usuarios;

use App\services\UsuarioService;
use App\models\Usuario;
use App\exceptions\UsuarioDuplicadoException;
use App\models\Rol;


class UsuarioController
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {
    }

    public function listar(Usuario $usuarioSolicitante): void
    {
        $usuarios = $this->usuarioService->listarUsuarios(
            $usuarioSolicitante
        );

        $success_message = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);
        require __DIR__ . '/../../../views/usuarios/usuarios.php';
    }


    public function mostrarFormularioCrear(
        ?string $error_message = null,
        array $valoresAnteriores = [ ]
    ): void
    {
        require __DIR__ . '/../../../views/usuarios/crear.php';
    }

    public function crear(
        Usuario $usuarioSolicitante): void {
        
        $error_message = null;
        $inputs = [];

        try{

            $inputs["nombre_usuario"] = $_POST['nombre_usuario'] ?? null;
            $inputs["email"] = $_POST['email'] ?? null;
            $inputs["password"] = $_POST['password'] ?? null;
            $inputs["rol"] = $_POST['rol'] ?? null;
            $idSolicitante = $usuarioSolicitante->getIdUsuario();
    
            foreach ($inputs as $key => $input) {
                if (!is_string($input)) {
                    throw new \InvalidArgumentException("El campo {$key} es obligatorio.");
                }
            }
    
            $usuarioCreado = match ($inputs['rol']) {
                'profesor' => $this->usuarioService->registrarProfesor(
                    $idSolicitante,
                    $inputs['nombre_usuario'],
                    $inputs['email'],
                    $inputs['password']
                ),
    
                'administrador' => $this->usuarioService->registrarAdministrador(
                    $idSolicitante,
                    $inputs['nombre_usuario'],
                    $inputs['email'],
                    $inputs['password']
                ),
    
                default => throw new \InvalidArgumentException(
                    'El rol seleccionado no es válido.'
                )
            };

        }catch (\InvalidArgumentException | UsuarioDuplicadoException $e) {
            $valoresAnteriores = [];

            foreach (['nombre_usuario', 'email', 'rol'] as $campo) {
                $valor = $inputs[$campo] ?? null;

                $valoresAnteriores[$campo] = is_string($valor)
                    ? $valor
                    : '';
            }
            $this->mostrarFormularioCrear($e->getMessage(), $valoresAnteriores);
            return;
        }        

        header('Location: index.php?page=dashboard&tab=usuarios');
        exit();
    }

    public function mostrarFormularioEditar(
        Usuario $solicitante,
        int $idUsuario
    ): void {

        $usuarioEditar = $this->usuarioService
            ->obtenerUsuarioParaEditar($solicitante, $idUsuario);

        $error_message = $_SESSION['flash_error'] ?? null;
        unset($_SESSION['flash_error']);
        require __DIR__ . '/../../../views/usuarios/editar.php';
    }


    public function editar(
        Usuario $solicitante,
        int $idUsuarioEditar
    ): void {

        try {
            $inputs = [
                'nombre_usuario' => $_POST['nombre_usuario'] ?? null,
                'email' => $_POST['email'] ?? null,
                'rol' => $_POST['rol'] ?? null,
                'nueva_password' => $_POST['nueva_password'] ?? '',
                'confirmar_password' => $_POST['confirmar_password'] ?? ''
            ];

            foreach ($inputs as $campo => $valor) {
                if (!is_string($valor)) {
                    throw new \InvalidArgumentException(
                        "El campo {$campo} no es válido."
                    );
                }
            }


            if (
                $inputs['nueva_password'] !==
                $inputs['confirmar_password']
            ) {
                throw new \InvalidArgumentException(
                    'Las contraseñas no coinciden.'
                );
            }

            if (
                $inputs['nueva_password'] !== '' &&
                strlen($inputs['nueva_password']) < 8
            ) {
                throw new \InvalidArgumentException(
                    'La contraseña debe tener al menos 8 caracteres.'
                );
            }


            $rol = Rol::tryFrom($inputs['rol']);

            if ($rol === null) {
                throw new \InvalidArgumentException(
                    'El rol seleccionado no es válido.'
                );
            }

            // Una casilla desmarcada no se envía en POST.
            $activoRecibido = $_POST['activo'] ?? null;

            if ($activoRecibido !== null && $activoRecibido !== '1') {
                throw new \InvalidArgumentException(
                    'Estado de usuario no válido.'
                );
            }

            $activo = $activoRecibido === '1';

            $this->usuarioService->actualizarUsuario(
                $solicitante->getIdUsuario(),
                $idUsuarioEditar,
                $inputs['nombre_usuario'],
                $inputs['email'],
                $rol,
                $activo,
                $inputs['nueva_password'] !== ''
                    ? $inputs['nueva_password']
                    : null
            );

        } catch (\InvalidArgumentException | UsuarioDuplicadoException $e) {

            $_SESSION['flash_error'] = $e->getMessage();

            header(
                'Location: index.php?page=usuarios-editar&id='
                . $idUsuarioEditar
            );
            exit;
        }

        $_SESSION['flash_success'] = 'Usuario actualizado correctamente.';

        header('Location: index.php?page=dashboard&tab=usuarios');
        exit;
    }




    public function mostrarPerfil(Usuario $usuario): void
    {
        $error_message = $_SESSION['flash_error'] ?? null;
        $success_message = $_SESSION['flash_success'] ?? null;

        unset(
            $_SESSION['flash_error'],
            $_SESSION['flash_success']
        );

        require __DIR__ . '/../../../views/usuarios/perfil.php';
    }

    public function guardarPerfil(Usuario $usuario): void
    {
        try {
            $inputs = [
                'nombre_usuario' => $_POST['nombre_usuario'] ?? null,
                'email' => $_POST['email'] ?? null,
                'password_actual' => $_POST['password_actual'] ?? null,
                'nueva_password' => $_POST['nueva_password'] ?? null,
                'confirmar_password' => $_POST['confirmar_password'] ?? null
            ];

            foreach ($inputs as $campo => $valor) {
                if (!is_string($valor)) {
                    throw new \InvalidArgumentException(
                        "El campo {$campo} no es válido."
                    );
                }
            }

            if (
                $inputs['nueva_password'] !==
                $inputs['confirmar_password']
            ) {
                throw new \InvalidArgumentException(
                    'Las contraseñas no coinciden.'
                );
            }

            $this->usuarioService->actualizarPerfil(
                $usuario->getIdUsuario(),
                $inputs['nombre_usuario'],
                $inputs['email'],
                $inputs['password_actual'],
                $inputs['nueva_password']
            );

            $_SESSION['flash_success'] =
                'Perfil actualizado correctamente.';

        } catch (
            \InvalidArgumentException |
            UsuarioDuplicadoException $e
        ) {
            $_SESSION['flash_error'] = $e->getMessage();
        }

        header('Location: index.php?page=dashboard&tab=perfil');
        exit;
    }


}