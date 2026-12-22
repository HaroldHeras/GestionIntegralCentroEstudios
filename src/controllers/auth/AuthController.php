<?php

namespace App\controllers\auth;
/**
 * Controlador encargado de la autenticación de usuarios (Login y Logout).
 * Ubicación: controllers/authAuthController.php
 */

// Importamos el modelo que necesita este controlador
use App\services\AuthService;
use App\exceptions\CredencialesInvalidasException;
use App\repositories\LoginRateLimitRepository;

class AuthController {

   public function __construct(
        private readonly AuthService $authService,
        private readonly LoginRateLimitRepository $rateLimitRepository
    ) {}

    /**
     * Procesa el envío del formulario de Login (POST)
     * Cumple con el requerimiento de validación en servidor y manejo seguro de sesiones (Req. 4.0).
     */
    public function login() {

        try{

            // Verificamos que la petición llegue por el método correcto
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                header('Location: index.php?page=login');
                exit;
            }

            // 1. VALIDACIÓN EN SERVIDOR (Backend - Tu última línea de defensa)
            
            $usernameOrEmail = $_POST['username_or_email'] ?? '';
            $password = $_POST['password'] ?? '';

            if (
                !is_string($usernameOrEmail) ||
                !is_string($password)
            ) {
                http_response_code(400);
                exit('Solicitud no válida.');
            }

            $usernameOrEmail = trim($usernameOrEmail);


            // Obtener la IP desde la conexión con el servidor.
            // No confiamos en cabeceras enviadas por el cliente.
            $ip = $_SERVER['REMOTE_ADDR'] ?? null;

            if (!is_string($ip) || $ip === '') {
                throw new \RuntimeException(
                    'No se pudo identificar el origen de la petición.'
                );
            }

            if (!$this->rateLimitRepository->registrarIntento($ip)) {

                http_response_code(429);

                header(
                    'Retry-After: ' .
                    $this->rateLimitRepository->segundosParaReintentar()
                );

                $_SESSION['flash_error'] =
                    'Demasiados intentos de acceso. Inténtalo más tarde.';

                require __DIR__ . '/../../../views/auth/login.php';
                return;
            }

            // Si saltándose el JavaScript envían campos vacíos, disparamos error
            if ($usernameOrEmail==='' || $password==='') {
                $_SESSION['flash_error'] = "Todos los campos son obligatorios.";
                require __DIR__ . '/../../../views/auth/login.php';
                return;
            }


            $usuario = $this->authService->autenticar(
                $usernameOrEmail,
                $password
            );

            session_regenerate_id(true); // Regeneramos el ID de sesión para prevenir ataques de fijación de sesión

            $_SESSION['id_usuario'] = $usuario->getIdUsuario();

            // Redirigimos al punto de entrada solicitando la página principal del CRM
            header('Location: index.php?page=dashboard');
            exit;
        }catch(CredencialesInvalidasException $e) {
                $_SESSION['flash_error'] = $e->getMessage();
                require __DIR__ . '/../../../views/auth/login.php';
                return;
        }          

       
    }

    /**
     * Cierra la sesión de forma limpia y destruye las variables del servidor
     */
    public function logout(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {

        // Vaciar los datos de sesión.
        $_SESSION = [];

        // Eliminar la cookie del navegador.
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite']
            ]);
        }

        // Destruir los datos de sesión del servidor.
        session_destroy();
    }

    header('Location: index.php?page=login');
    exit;
}
}
