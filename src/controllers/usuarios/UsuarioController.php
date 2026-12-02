<?php

namespace App\controllers\usuarios;

use App\services\UsuarioService;
use App\models\Usuario;
use App\exceptions\UsuarioDuplicadoException;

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

        header('Location: index.php?page=usuarios');
        exit();
    }


}