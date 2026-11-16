<?php

namespace App\controllers\auth;
/**
 * Controlador encargado de la autenticación de usuarios (Login y Logout).
 * Ubicación: controllers/authAuthController.php
 */

// Importamos el modelo que necesita este controlador
use App\models\Usuario;

class AuthController {
    private $usuarioModel;

    /**
     * El constructor recibe la conexión PDO inyectada desde el index
     * y se la pasa al modelo de Usuario.
     */
    public function __construct(Usuario $usuarioModel) {
        $this->usuarioModel = $usuarioModel;
    }

    /**
     * Procesa el envío del formulario de Login (POST)
     * Cumple con el requerimiento de validación en servidor y manejo seguro de sesiones (Req. 4.0).
     */
    public function login() {
        // Verificamos que la petición llegue por el método correcto
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=login');
            exit;
        }

        // 1. VALIDACIÓN EN SERVIDOR (Backend - Tu última línea de defensa)
        $usernameOrEmail = isset($_POST['username_or_email']) ? trim($_POST['username_or_email']) : '';
        $password        = isset($_POST['password']) ? $_POST['password'] : '';

        // Si saltándose el JavaScript envían campos vacíos, disparamos error
        if (empty($usernameOrEmail) || empty($password)) {
            $error_message = "Todos los campos son obligatorios.";
            include 'views/auth/login.php';
            return;
        }

        // 2. CONSULTA AL MODELO
        $usuario = $this->usuarioModel->buscarPorCredencial($usernameOrEmail);

        // 3. VERIFICACIÓN DE CREDENCIALES
        // Usamos password_verify para comparar el texto plano con el hash encriptado de MySQL
        if ($usuario && password_verify($password, $usuario['password_hash'])) {
            
            // 4. INICIO DE SESIÓN SEGURO
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            // Guardamos los datos mínimos necesarios en la sesión del servidor
            $_SESSION['id_usuario']     = $usuario['id_usuario'];
            $_SESSION['nombre_usuario'] = $usuario['nombre_usuario'];
            $_SESSION['rol']            = $usuario['rol']; // 'administrador' o 'profesor'
            $_SESSION['ip_remota']      = $_SERVER['REMOTE_ADDR']; // Medida de seguridad extra

            // Redirigimos al punto de entrada solicitando la página principal del CRM
            header('Location: index.php?page=dashboard');
            exit;

        } else {
            // MENSAJE DE ERROR GENÉRICO (Buena práctica de seguridad):
            // No decimos si falló el usuario o la contraseña para no dar pistas a atacantes.
            $error_message = "Las credenciales introducidas son incorrectas o el usuario está inactivo.";
            include 'views/auth/login.php';
            return;
        }
    }

    /**
     * Cierra la sesión de forma limpia y destruye las variables del servidor
     */
    public function logout() {

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // 1. Vaciar las variables de sesión
        $_SESSION = array();

        // 2. Destruir la sesión en el servidor
        session_destroy();

        // 3. Eliminar la cookie de sesión del navegador
        if (ini_get('session.use_cookies')) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        // 4. Redirigir al login
        header('Location: index.php?page=login');
        exit;
}
}
