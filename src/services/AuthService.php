<?php

namespace App\services;

use App\models\Usuario;
use App\repositories\UsuarioRepository;
use App\exceptions\CredencialesInvalidasException;
use App\exceptions\UsuarioNoAutenticadoException;



class AuthService
{

    private UsuarioRepository $usuarioRepository;
    
    public function __construct(
        UsuarioRepository $usuarioRepository
    ) {
        $this->usuarioRepository = $usuarioRepository;
    }

    public function autenticar(
        string $identificador,
        string $password
    ): Usuario {
        
            $usuario = $this->usuarioRepository->buscarPorIdentificador($identificador);

            if ($usuario === null) {
                throw new CredencialesInvalidasException(
                    "Credenciales incorrectas."
                );
            }

            if (!password_verify($password, $usuario->getPasswordHash())) {
                throw new CredencialesInvalidasException(
                    "Credenciales incorrectas."
                );
            }

            if (!$usuario->estaActivo()) {
                throw new CredencialesInvalidasException(
                    "Credenciales incorrectas."
                );
            }

            return $usuario;

    }


    public function obtenerUsuarioAutenticado(int $idUsuario): Usuario
    {
       
            $usuario = $this->usuarioRepository->buscarPorId($idUsuario);

            if ($usuario === null || !$usuario->estaActivo()) {
                throw new UsuarioNoAutenticadoException(
                    "No se ha encontrado un usuario activo o autenticado."
                );
            }
       

        return $usuario;

    }
}