<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
use App\services\UsuarioService;
use App\services\AuthService;
use App\controllers\auth\AuthController;
use App\exceptions\UsuarioNoAutenticadoException;

// 1. Cargar variables de entorno.
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// 2. Configurar las sesiones.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => ($_ENV['APP_ENV'] ?? '') !== 'local',
    'httponly' => true,
    'samesite' => 'Lax'
]);

try {
    // 3. Iniciar o recuperar sesión.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

    // 4. Inicializar las dependencias.
    $database = new DatabaseConnection();
    $pdo = $database->connect();

    $usuarioRepository = new UsuarioRepository($pdo);
    $usuarioService = new UsuarioService($usuarioRepository, $pdo);

    $authService = new AuthService($usuarioRepository);
    $authController = new AuthController($authService);

} catch (Throwable $e) {
    error_log("Error al iniciar la aplicación: " . $e->getMessage());

    http_response_code(500);
    exit('Se ha producido un error interno.');
}



// 5. Enrutamiento de la aplicación.
$metodo = $_SERVER['REQUEST_METHOD'];

if (isset($_GET['page'])) {

    if (!is_string($_GET['page'])) {
        http_response_code(400);
        exit('Ruta no válida.');
    }

    $pagina = $_GET['page'];

} elseif ($metodo === 'GET') {
    $pagina = 'login';

} else {
    http_response_code(400);
    exit('No se ha especificado una ruta.');
}

switch ($pagina) {

    case 'login':

        

        if ($metodo === 'GET') {
            $idUsuario = $_SESSION['id_usuario'] ?? null;
            $error_message = $_SESSION['flash_error'] ?? null;
            unset($_SESSION['flash_error']);
            

            if (is_int($idUsuario) && $idUsuario > 0) {
                try {
                    $authService->obtenerUsuarioAutenticado($idUsuario);
                    // Ya tiene una sesión válida.
                    header('Location: index.php?page=dashboard');
                    exit;

                } catch (UsuarioNoAutenticadoException $e) {
                    // Su usuario ya no existe o está desactivado.
                    unset($_SESSION['id_usuario']);
                     $error_message = 'Tu sesión ya no es válida. Vuelve a iniciar sesión.';
                }
            }elseif ($idUsuario !== null) {
                // Existe un identificador, pero su formato no es válido.
                unset($_SESSION['id_usuario']);

                $error_message = 'Tu sesión ya no es válida.';
            }

            // Si no tiene una sesión válida, mostramos el formulario.
            require __DIR__ . '/../views/auth/login.php';

        } elseif ($metodo === 'POST') {
            $tokenSesion = $_SESSION['csrf_token'] ?? null;
            $tokenFormulario = $_POST['csrf_token'] ?? null;

            if (
                !is_string($tokenSesion) ||
                !is_string($tokenFormulario) ||
                $tokenSesion === '' ||
                !hash_equals($tokenSesion, $tokenFormulario)
            ) {
                http_response_code(403);
                exit('Solicitud no válida.');
            }
            $authController->login();

        } else {
            header('Allow: GET, POST');
            http_response_code(405);
            echo 'Método HTTP no permitido.';
        }

        break;

    case 'dashboard':

        if ($metodo !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Método no permitido.');
        }

        $idUsuario = $_SESSION['id_usuario'] ?? null;

        if (!is_int($idUsuario) || $idUsuario <= 0) {
            if ($idUsuario !== null) {
                unset($_SESSION['id_usuario']);

                $_SESSION['flash_error'] = 'Tu sesión ya no es válida. Vuelve a iniciar sesión.';
            }

            header('Location: index.php?page=login');
            exit;
        }

        try {
            $usuario = $authService->obtenerUsuarioAutenticado($idUsuario);

        } catch (UsuarioNoAutenticadoException $e) {
            // El usuario ya no tiene una autenticación válida.
            unset($_SESSION['id_usuario']);

            // Mensaje para mostrar en la próxima petición.
            $_SESSION['flash_error'] = 'Tu sesión ya no es válida. Vuelve a iniciar sesión.';

            header('Location: index.php?page=login');
            exit;
        }

        // Solo llegamos aquí si el usuario está autenticado y activo.
        require __DIR__ . '/../views/dashboard.php';      

        break;


    case 'logout':

        if ($metodo !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Método HTTP no permitido.');
        }

        $tokenSesion = $_SESSION['csrf_token'] ?? null;
        $tokenFormulario = $_POST['csrf_token'] ?? null;

        if (
            !is_string($tokenSesion) ||
            !is_string($tokenFormulario) ||
            $tokenSesion === '' ||
            !hash_equals($tokenSesion, $tokenFormulario)
        ) {
            http_response_code(403);
            exit('Solicitud no válida.');
        }

        $authController->logout();

        break;

    default:
        http_response_code(404);
        echo 'Página no encontrada.';
        break;
}