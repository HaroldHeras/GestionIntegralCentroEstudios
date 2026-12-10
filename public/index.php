<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
use App\services\UsuarioService;
use App\services\AuthService;
use App\controllers\auth\AuthController;
use App\middlewares\AuthMiddleware;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\CsrfTokenInvalidoException;
use App\services\CsrfService;
use App\middlewares\CsrfMiddleware;
use App\models\Rol;
use App\exceptions\OperacionNoAutorizadaException;
use App\controllers\usuarios\UsuarioController;
use App\repositories\ProfesorRepository;
use App\services\ProfesorService;
use App\controllers\profesores\ProfesorController;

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

    $csrfService = new CsrfService();
    $csrfMiddleware = new CsrfMiddleware($csrfService);

    // 3. Iniciar o recuperar sesión.
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (
        !isset($_SESSION['csrf_token']) ||
        !is_string($_SESSION['csrf_token']) ||
        $_SESSION['csrf_token'] === ''
    ) {
        $_SESSION['csrf_token'] = $csrfService->generarToken();
    }

    // 4. Inicializar las dependencias.
    $database = new DatabaseConnection();
    $pdo = $database->connect();

    $usuarioRepository = new UsuarioRepository($pdo);
    $usuarioService = new UsuarioService($usuarioRepository, $pdo);
    $usuarioController = new UsuarioController($usuarioService);

    $profesorRepository = new ProfesorRepository($pdo);
    $profesorService = new ProfesorService(
        $profesorRepository,
        $usuarioRepository,
        $usuarioService,
        $pdo
    );
    $profesorController = new ProfesorController($profesorService);

    $authService = new AuthService($usuarioRepository);
    $authController = new AuthController($authService);
    $authMiddleware = new AuthMiddleware($authService);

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
                        

            try {
                $authMiddleware->exigirAutenticacion($idUsuario);

                header('Location: index.php?page=dashboard');
                exit;

            } catch (UsuarioNoAutenticadoException $e) {
                unset($_SESSION['id_usuario']);
            }

            // Si no tiene una sesión válida, mostramos el formulario.
            require __DIR__ . '/../views/auth/login.php';

        } elseif ($metodo === 'POST') {
            
            try {
                $csrfMiddleware->exigirTokenValido($_SESSION['csrf_token'] ?? null, $_POST['csrf_token'] ?? null);
            } catch (CsrfTokenInvalidoException $e) {
                http_response_code(403);
                exit('Solicitud no válida.');
            }
            $_SESSION['csrf_token'] = $csrfService->generarToken();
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

        try{
        
            $usuario = $authMiddleware->exigirAutenticacion($idUsuario);
        }catch (UsuarioNoAutenticadoException $e) {
            unset($_SESSION['id_usuario']);
            $_SESSION['flash_error'] = 'Tu sesión ya no es válida. Vuelve a iniciar sesión.';
            header('Location: index.php?page=login');
            exit;
        }

        // Solo llegamos aquí si el usuario está autenticado y activo.
        require __DIR__ . '/../views/dashboard.php';      

        break;


    case 'usuarios':
        
        if ($metodo !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Método no permitido.');
        }

        $idUsuario = $_SESSION['id_usuario'] ?? null;

        try {
            $usuario = $authMiddleware->exigirRol(
                $idUsuario,
                Rol::Administrador
            );

            $usuarioController->listar($usuario);

        } catch (UsuarioNoAutenticadoException $e) {

            unset($_SESSION['id_usuario']);
            $_SESSION['flash_error'] = 'Tu sesión ya no es válida. Vuelve a iniciar sesión.';

            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {

            $_SESSION['flash_error'] =
                'No tienes permisos para realizar esta acción.';

            header('Location: index.php?page=dashboard');
            exit;
        }
        
        break;



    case 'usuarios-crear':

        if (!in_array($metodo, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        $idUsuario = $_SESSION['id_usuario'] ?? null;

        try {
            $usuario = $authMiddleware->exigirRol(
                $idUsuario,
                Rol::Administrador
            );

            if ($metodo === 'GET') {

                $usuarioController->mostrarFormularioCrear();

            } else {

                $csrfMiddleware->exigirTokenValido(
                    $_SESSION['csrf_token'] ?? null,
                    $_POST['csrf_token'] ?? null
                );

                $usuarioController->crear($usuario);
            }

        } catch (UsuarioNoAutenticadoException $e) {

            unset($_SESSION['id_usuario']);
            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {

            $_SESSION['flash_error'] =
                'No tienes permisos para realizar esta acción.';

            header('Location: index.php?page=dashboard');
            exit;

        } catch (CsrfTokenInvalidoException $e) {

            http_response_code(403);
            exit('Solicitud no válida.');
        }

        break;


    case 'usuarios-editar':

        if (!in_array($metodo, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        $idRecibido = $metodo === 'GET'
            ? ($_GET['id'] ?? null)
            : ($_POST['id_usuario'] ?? null);

        $idUsuarioEditar = filter_var(
            $idRecibido,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($idUsuarioEditar === false || $idUsuarioEditar === null) {
            http_response_code(400);
            exit('Identificador no válido.');
        }

        try {
            $usuario = $authMiddleware->exigirRol(
                $_SESSION['id_usuario'] ?? null,
                Rol::Administrador
            );

            if ($metodo === 'GET') {

                $usuarioController->mostrarFormularioEditar(
                    $usuario,
                    $idUsuarioEditar
                );

            } else {

                $csrfMiddleware->exigirTokenValido(
                    $_SESSION['csrf_token'] ?? null,
                    $_POST['csrf_token'] ?? null
                );

                $usuarioController->editar(
                    $usuario,
                    $idUsuarioEditar
                );
            }

        } catch (UsuarioNoAutenticadoException $e) {

            unset($_SESSION['id_usuario']);

            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {

            $_SESSION['flash_error'] =
                'No tienes permisos para realizar esta acción.';

            header('Location: index.php?page=dashboard');
            exit;

        } catch (CsrfTokenInvalidoException $e) {

            http_response_code(403);
            exit('Solicitud no válida.');

        } catch (\InvalidArgumentException $e) {

            http_response_code(404);
            exit('Usuario no encontrado.');
        }

        break;




    case 'profesores':

        if ($metodo !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Método no permitido.');
        }

        try {
            $usuario = $authMiddleware->exigirRol(
                $_SESSION['id_usuario'] ?? null,
                Rol::Administrador
            );

            $profesorController->listar($usuario);

        } catch (UsuarioNoAutenticadoException $e) {

            unset($_SESSION['id_usuario']);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {

            http_response_code(403);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=dashboard');
            exit();
        }

        break;


    case 'profesores-crear':

        if (!in_array($metodo, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        try {
            $usuario = $authMiddleware->exigirRol(
                $_SESSION['id_usuario'] ?? null,
                Rol::Administrador
            );

            if ($metodo === 'GET') {

                $profesorController->mostrarFormularioCrear();

            } else {

                $csrfMiddleware->exigirTokenValido(
                    $_SESSION['csrf_token'] ?? null,
                    $_POST['csrf_token'] ?? null
                );

                $profesorController->crear($usuario);
            }

        } catch (UsuarioNoAutenticadoException $e) {

            unset($_SESSION['id_usuario']);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {

            http_response_code(403);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=dashboard');
            exit();

        } catch (CsrfTokenInvalidoException $e) {

            http_response_code(403);
            exit('Solicitud no válida.');
        }

        break;


    
    case 'profesores-acceso':

        if (!in_array($metodo, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        try {
            $usuario = $authMiddleware->exigirRol(
                $_SESSION['id_usuario'] ?? null,
                Rol::Administrador
            );

            $idProfesor = filter_var(
                $metodo === 'GET'
                    ? ($_GET['id'] ?? null)
                    : ($_POST['id_profesor'] ?? null),
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($idProfesor === false || $idProfesor === null) {
                http_response_code(400);
                exit('ID de profesor no válido.');
            }

            if ($metodo === 'POST') {
                $csrfMiddleware->exigirTokenValido(
                    $_SESSION['csrf_token'] ?? null,
                    $_POST['csrf_token'] ?? null
                );

                $profesorController->guardarAcceso($usuario, $idProfesor);

            } else {
                $profesorController->mostrarFormularioAcceso(
                    $usuario,
                    $idProfesor
                );
            }

        } catch (UsuarioNoAutenticadoException $e) {
            unset($_SESSION['id_usuario']);
            $_SESSION['flash_error'] = 'Debes iniciar sesión para continuar.';

            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {
            http_response_code(403);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=dashboard');
            exit();

        } catch (CsrfTokenInvalidoException $e) {
            http_response_code(403);
            exit('Solicitud no válida.');

        } catch (\InvalidArgumentException $e) {
            http_response_code(404);
             $_SESSION['flash_error'] = 'Profesor no encontrado o acceso no disponible.';
            header('Location: index.php?page=dashboard');
            exit();
        }

        break;


    
    case 'profesores-editar':

        if (!in_array($metodo, ['GET', 'POST'], true)) {
            header('Allow: GET, POST');
            http_response_code(405);
            exit('Método no permitido.');
        }

        try {
            $usuario = $authMiddleware->exigirRol(
                $_SESSION['id_usuario'] ?? null,
                Rol::Administrador
            );

            $idProfesor = filter_var(
                $metodo === 'GET'
                    ? ($_GET['id'] ?? null)
                    : ($_POST['id_profesor'] ?? null),
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($idProfesor === false || $idProfesor === null) {
                http_response_code(400);
                exit('ID de profesor no válido.');
            }

            if ($metodo === 'POST') {

                $csrfMiddleware->exigirTokenValido(
                    $_SESSION['csrf_token'] ?? null,
                    $_POST['csrf_token'] ?? null
                );

                $profesorController->editar(
                    $usuario,
                    $idProfesor
                );

            } else {

                $profesorController->mostrarFormularioEditar(
                    $usuario,
                    $idProfesor
                );
            }

        } catch (UsuarioNoAutenticadoException $e) {

            unset($_SESSION['id_usuario']);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=login');
            exit;

        } catch (OperacionNoAutorizadaException $e) {

            http_response_code(403);
            $_SESSION['flash_error'] = $e->getMessage();
            header('Location: index.php?page=profesores');
            exit;

        } catch (CsrfTokenInvalidoException $e) {

            http_response_code(403);
            exit('Solicitud no válida.');

        } catch (\InvalidArgumentException $e) {

            http_response_code(404);
            exit('Profesor no encontrado.');
        }

        break;






    case 'logout':

        if ($metodo !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Método HTTP no permitido.');
        }

        try {
            $csrfMiddleware->exigirTokenValido($_SESSION['csrf_token'] ?? null, $_POST['csrf_token'] ?? null);
        } catch (CsrfTokenInvalidoException $e) {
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