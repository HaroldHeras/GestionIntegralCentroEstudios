<?php
namespace App\services;

class CsrfService
{
    public function generarToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public function validarToken(
        mixed $tokenSesion,
        mixed $tokenFormulario
    ): bool {
        if (
            !is_string($tokenSesion) ||
            !is_string($tokenFormulario) ||
            $tokenSesion === ''
        ) {
            return false;
        }

        return hash_equals($tokenSesion, $tokenFormulario);
    }
}