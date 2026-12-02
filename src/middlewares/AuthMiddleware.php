<?php

namespace App\middlewares;

use App\services\AuthService;
use App\models\Usuario;
use App\exceptions\UsuarioNoAutenticadoException;
use App\models\Rol;
use App\exceptions\OperacionNoAutorizadaException;

class AuthMiddleware
{

    public function __construct(
        private readonly AuthService $authService
    ) {
    }

    public function exigirAutenticacion(mixed $idUsuario): Usuario
    {
        if (!is_int($idUsuario) || $idUsuario <= 0) {
            throw new UsuarioNoAutenticadoException(
                "No se ha encontrado un usuario activo o autenticado."
            );
        }

        return $this->authService->obtenerUsuarioAutenticado($idUsuario);
    }


    public function exigirRol(
        mixed $idUsuario,
        Rol $rolRequerido
    ): Usuario {
        $usuario = $this->exigirAutenticacion($idUsuario);

        $rolUsuario = $usuario->getRol();

        if($rolRequerido!==$rolUsuario){
            throw new OperacionNoAutorizadaException('Acceso denegado a esta petición');
        }

        return $usuario;
    }


}