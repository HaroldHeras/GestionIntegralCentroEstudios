<?php

namespace App\controllers\auth;
/**
 * Controlador encargado de la autenticación de usuarios (Login y Logout).
 * Ubicación: controllers/authAuthController.php
 */

// Importamos el modelo que necesita este controlador
use App\services\AuthService;
use App\exceptions\CredencialesInvalidasException;

class AuthController {
    private readonly AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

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
            $usernameOrEmail = isset($_POST['username_or_email']) ? trim($_POST['username_or_email']) : '';
            $password        = isset($_POST['password']) ? $_POST['password'] : '';

            // Si saltándose el JavaScript envían campos vacíos, disparamos error
            if ($usernameOrEmail==='' || $password==='') {
                $error_message = "Todos los campos son obligatorios.";
                include 'views/auth/login.php';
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
