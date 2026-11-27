<?php

namespace App\middlewares;
use App\services\CsrfService;
use App\exceptions\CsrfTokenInvalidoException;

class CsrfMiddleware {


    public function __construct(private readonly CsrfService $csrfService) {
    }

    public function exigirTokenValido(
        mixed $tokenSesion,
        mixed $tokenFormulario
    ): void {

        if (!$this->csrfService->validarToken($tokenSesion, $tokenFormulario)) {
            throw new CsrfTokenInvalidoException("Token CSRF inválido.");
        }
    }
}