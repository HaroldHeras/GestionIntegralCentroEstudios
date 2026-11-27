<?php

namespace App\middlewares;

use App\services\AuthService;
use App\models\Usuario;
use App\exceptions\UsuarioNoAutenticadoException;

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


}