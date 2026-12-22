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
use App\repositories\AlumnoRepository;
use App\services\AlumnoService;
use App\controllers\alumnos\AlumnoController;
use App\repositories\CursoRepository;
use App\repositories\AsignaturaRepository;
use App\services\CursoService;
use App\services\AsignaturaService;
use App\controllers\cursos\CursoController;
use App\controllers\asignaturas\AsignaturaController;
use App\repositories\CursoProfesorRepository;
use App\services\CursoProfesorService;
use App\controllers\cursos\CursoProfesorController;
use App\repositories\MatriculaRepository;
use App\services\MatriculaService;
use App\controllers\matriculas\MatriculaController;
use App\repositories\EvaluacionRepository;
use App\services\EvaluacionService;
use App\controllers\evaluaciones\EvaluacionController;
use App\repositories\CalificacionRepository;
use App\services\CalificacionService;
use App\controllers\calificaciones\CalificacionController;
use App\services\BoletinPdfService;
use App\controllers\pdf\BoletinPdfController;
use App\repositories\CalificacionAuditoriaRepository;
use App\repositories\LoginRateLimitRepository;

// 1. Cargar variables de entorno.
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();



$entorno = $_ENV['APP_ENV'] ?? 'production';
$esProduccion = $entorno === 'production';

if ($esProduccion) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}



// 2. Configurar las sesiones.
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $esProduccion ,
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

    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY');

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

    $alumnoRepository = new AlumnoRepository($pdo);
    $alumnoService = new AlumnoService(
        $alumnoRepository,
        $usuarioRepository
    );
    $alumnoController = new AlumnoController($alumnoService);

    $cursoRepository = new CursoRepository($pdo);
    $asignaturaRepository = new AsignaturaRepository($pdo);
    $cursoService = new CursoService(
        $cursoRepository,
        $usuarioRepository,
        $pdo
    );
    $asignaturaService = new AsignaturaService(
        $asignaturaRepository,
        $usuarioRepository,
        $pdo
    );
    $cursoController = new CursoController($cursoService);
    $asignaturaController = new AsignaturaController($asignaturaService);

    $cursoProfesorRepository = new CursoProfesorRepository($pdo);
    $cursoProfesorService = new CursoProfesorService(
        $cursoProfesorRepository,
        $cursoRepository,
        $profesorRepository,
        $asignaturaRepository,
        $usuarioRepository,
        $pdo
    );
    $cursoProfesorController = new CursoProfesorController(
        $cursoProfesorService
    );

    $matriculaRepository = new MatriculaRepository($pdo);
    $matriculaService = new MatriculaService(
        $matriculaRepository,
        $alumnoRepository,
        $cursoRepository,
        $usuarioRepository,
        $pdo
    );
    $matriculaController = new MatriculaController($matriculaService);


    $evaluacionRepository = new EvaluacionRepository($pdo);
    $evaluacionService = new EvaluacionService(
        $evaluacionRepository,
        $usuarioRepository,
        $pdo
    );
    $evaluacionController = new EvaluacionController(
        $evaluacionService
    );


    
    $calificacionRepository = new CalificacionRepository($pdo);
    $auditoriaRepository = new CalificacionAuditoriaRepository($pdo);
    $calificacionService = new CalificacionService(
        $calificacionRepository,
        $matriculaRepository,
        $cursoRepository,
        $asignaturaRepository,
        $evaluacionRepository,
        $profesorRepository,
        $cursoProfesorRepository,
        $usuarioRepository,
        $auditoriaRepository,
        $pdo
    );
    $calificacionController = new CalificacionController(
        $calificacionService
    );



    $boletinPdfService = new BoletinPdfService(
        $usuarioRepository,
        $matriculaRepository,
        $alumnoRepository,
        $cursoRepository,
        $calificacionRepository
    );
    $boletinPdfController = new BoletinPdfController(
        $boletinPdfService
    );

    $authService = new AuthService($usuarioRepository);
    $loginRateLimitRepository = new LoginRateLimitRepository($pdo);
    $authController = new AuthController(
        $authService,
        $loginRateLimitRepository
    );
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


try{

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


            
            $esAdministrador = $usuario->getRol() === Rol::Administrador;

            $tabPrincipal = $esAdministrador ? 'usuarios' : 'perfil';

            $pestanasAdmin = [
                'usuarios',
                'profesores',
                'alumnos',
                'cursos',
                'asignaturas',
                'matriculas',
                'evaluaciones',
                'notas'
            ];

            $pestanasProfesor = ['perfil', 'notas'];

            $pestanasPermitidas = $esAdministrador
                ? $pestanasAdmin
                : $pestanasProfesor;

            $tab = $_GET['tab'] ?? $tabPrincipal;

            if (
                !is_string($tab) ||
                !in_array($tab, $pestanasPermitidas, true)
            ) {
                $tab = $tabPrincipal;
            }

            // Cargamos solamente los datos de la pestaña seleccionada.
            switch ($tab) {
                case 'usuarios':
                    $usuarios = $usuarioService->listarUsuarios(
                        $usuario
                    );
                    break;

                case 'profesores':
                    $profesores = $profesorService->listarProfesores(
                        $usuario->getIdUsuario()
                    );
                    break;

                case 'alumnos':
                    $alumnos = $alumnoService->listarAlumnos(
                        $usuario->getIdUsuario()
                    );
                    break;

                case 'cursos':
                    $cursos = $cursoService->listarCursos(
                        $usuario->getIdUsuario()
                    );
                    break;

                case 'asignaturas':
                    $asignaturas = $asignaturaService->listarAsignaturas(
                        $usuario->getIdUsuario()
                    );
                    break;

                case 'matriculas':
                    $matriculas = $matriculaService->listarMatriculas(
                        $usuario->getIdUsuario()
                    );
                    break;

                case 'evaluaciones':
                    $evaluaciones = $evaluacionService->listarEvaluaciones(
                        $usuario->getIdUsuario()
                    );
                    break;

                case 'notas':
                    $calificaciones = $calificacionService->listarCalificaciones(
                        $usuario->getIdUsuario()
                    );
                    break;
            }

            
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


        
        case 'perfil':

            if (!in_array($metodo, ['GET', 'POST'], true)) {
                header('Allow: GET, POST');
                http_response_code(405);
                exit('Método no permitido.');
            }

            try {
                $usuario = $authMiddleware->exigirRol(
                    $_SESSION['id_usuario'] ?? null,
                    Rol::Profesor
                );

                if ($metodo === 'GET') {
                    $usuarioController->mostrarPerfil($usuario);

                } else {
                    $csrfMiddleware->exigirTokenValido(
                        $_SESSION['csrf_token'] ?? null,
                        $_POST['csrf_token'] ?? null
                    );

                    $usuarioController->guardarPerfil($usuario);
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para acceder al perfil.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');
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



        case 'alumnos':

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

                $alumnoController->listar($usuario);

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] = 'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para gestionar alumnos.');
            }

            break;


        case 'alumnos-crear':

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

                    $alumnoController->mostrarFormularioCrear();

                } else {

                    $csrfMiddleware->exigirTokenValido(
                        $_SESSION['csrf_token'] ?? null,
                        $_POST['csrf_token'] ?? null
                    );

                    $alumnoController->crear($usuario);
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] = 'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para registrar alumnos.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');
            }

            break;


        case 'alumnos-editar':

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

                $idAlumno = filter_var(
                    $metodo === 'GET'
                        ? ($_GET['id'] ?? null)
                        : ($_POST['id_alumno'] ?? null),
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($idAlumno === false || $idAlumno === null) {
                    http_response_code(400);
                    exit('ID de alumno no válido.');
                }

                if ($metodo === 'POST') {

                    $csrfMiddleware->exigirTokenValido(
                        $_SESSION['csrf_token'] ?? null,
                        $_POST['csrf_token'] ?? null
                    );

                    $alumnoController->editar(
                        $usuario,
                        $idAlumno
                    );

                } else {

                    $alumnoController->mostrarFormularioEditar(
                        $usuario,
                        $idAlumno
                    );
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] = 'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para editar alumnos.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Alumno no encontrado.');
            }

            break;


        
        case 'cursos':
        case 'cursos-crear':
        case 'cursos-editar':

            try {
                $usuario = $authMiddleware->exigirRol(
                    $_SESSION['id_usuario'] ?? null,
                    Rol::Administrador
                );

                if ($pagina === 'cursos') {

                    if ($metodo !== 'GET') {
                        header('Allow: GET');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $cursoController->listar($usuario);

                } elseif ($pagina === 'cursos-crear') {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    if ($metodo === 'GET') {
                        $cursoController->mostrarFormularioCrear();

                    } else {
                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $cursoController->crear($usuario);
                    }

                } else {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $idCurso = filter_var(
                        $metodo === 'GET'
                            ? ($_GET['id'] ?? null)
                            : ($_POST['id_curso'] ?? null),
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if ($idCurso === false || $idCurso === null) {
                        http_response_code(400);
                        exit('ID de curso no válido.');
                    }

                    if ($metodo === 'GET') {
                        $cursoController->mostrarFormularioEditar(
                            $usuario,
                            $idCurso
                        );

                    } else {
                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $cursoController->editar(
                            $usuario,
                            $idCurso
                        );
                    }
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] =
                    'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para gestionar cursos.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Curso no encontrado.');
            }

            break;


        
        case 'asignaturas':
        case 'asignaturas-crear':
        case 'asignaturas-editar':

            try {
                $usuario = $authMiddleware->exigirRol(
                    $_SESSION['id_usuario'] ?? null,
                    Rol::Administrador
                );

                if ($pagina === 'asignaturas') {

                    if ($metodo !== 'GET') {
                        header('Allow: GET');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $asignaturaController->listar($usuario);

                } elseif ($pagina === 'asignaturas-crear') {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    if ($metodo === 'GET') {
                        $asignaturaController->mostrarFormularioCrear();

                    } else {
                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $asignaturaController->crear($usuario);
                    }

                } else {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $idAsignatura = filter_var(
                        $metodo === 'GET'
                            ? ($_GET['id'] ?? null)
                            : ($_POST['id_asignatura'] ?? null),
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if ($idAsignatura === false || $idAsignatura === null) {
                        http_response_code(400);
                        exit('ID de asignatura no válido.');
                    }

                    if ($metodo === 'GET') {
                        $asignaturaController->mostrarFormularioEditar(
                            $usuario,
                            $idAsignatura
                        );

                    } else {
                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $asignaturaController->editar(
                            $usuario,
                            $idAsignatura
                        );
                    }
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] =
                    'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para gestionar asignaturas.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Asignatura no encontrada.');
            }

            break;
        

        
        case 'cursos-profesores':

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

                $idCurso = filter_var(
                    $_GET['id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if (!is_int($idCurso)) {
                    http_response_code(400);
                    exit('ID de curso no válido.');
                }

                if ($metodo === 'POST') {

                    $csrfMiddleware->exigirTokenValido(
                        $_SESSION['csrf_token'] ?? null,
                        $_POST['csrf_token'] ?? null
                    );

                    $cursoProfesorController->asignar(
                        $usuario,
                        $idCurso
                    );

                } else {

                    $cursoProfesorController->listar(
                        $usuario,
                        $idCurso
                    );
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] =
                    'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para gestionar asignaciones.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Curso no encontrado.');
            }

            break;


        
        case 'matriculas':
        case 'matriculas-crear':
        case 'matriculas-editar':

            try {
                $usuario = $authMiddleware->exigirRol(
                    $_SESSION['id_usuario'] ?? null,
                    Rol::Administrador
                );

                if ($pagina === 'matriculas') {

                    if ($metodo !== 'GET') {
                        header('Allow: GET');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $matriculaController->listar($usuario);

                } elseif ($pagina === 'matriculas-crear') {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    if ($metodo === 'GET') {

                        $matriculaController->mostrarFormularioCrear(
                            $usuario
                        );

                    } else {

                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $matriculaController->crear($usuario);
                    }

                } else {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $idMatricula = filter_var(
                        $metodo === 'GET'
                            ? ($_GET['id'] ?? null)
                            : ($_POST['id_matricula'] ?? null),
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if (!is_int($idMatricula)) {
                        http_response_code(400);
                        exit('ID de matrícula no válido.');
                    }

                    if ($metodo === 'GET') {

                        $matriculaController->mostrarFormularioEditar(
                            $usuario,
                            $idMatricula
                        );

                    } else {

                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $matriculaController->editar(
                            $usuario,
                            $idMatricula
                        );
                    }
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);

                $_SESSION['flash_error'] =
                    'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para gestionar matrículas.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Matrícula no encontrada.');
            }

            break;

        
        
        case 'evaluaciones':
        case 'evaluaciones-crear':
        case 'evaluaciones-editar':

            try {
                $usuario = $authMiddleware->exigirRol(
                    $_SESSION['id_usuario'] ?? null,
                    Rol::Administrador
                );

                if ($pagina === 'evaluaciones') {

                    if ($metodo !== 'GET') {
                        header('Allow: GET');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $evaluacionController->listar($usuario);

                } elseif ($pagina === 'evaluaciones-crear') {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    if ($metodo === 'GET') {

                        $evaluacionController->mostrarFormularioCrear();

                    } else {

                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $evaluacionController->crear($usuario);
                    }

                } else {

                    if (!in_array($metodo, ['GET', 'POST'], true)) {
                        header('Allow: GET, POST');
                        http_response_code(405);
                        exit('Método no permitido.');
                    }

                    $idEvaluacion = filter_var(
                        $metodo === 'GET'
                            ? ($_GET['id'] ?? null)
                            : ($_POST['id_evaluacion'] ?? null),
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if (!is_int($idEvaluacion)) {
                        http_response_code(400);
                        exit('ID de evaluación no válido.');
                    }

                    if ($metodo === 'GET') {

                        $evaluacionController->mostrarFormularioEditar(
                            $usuario,
                            $idEvaluacion
                        );

                    } else {

                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $evaluacionController->editar(
                            $usuario,
                            $idEvaluacion
                        );
                    }
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);

                $_SESSION['flash_error'] =
                    'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para gestionar evaluaciones.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Evaluación no encontrada.');
            }

            break;


        
        case 'calificaciones':
        case 'calificaciones-crear':
        case 'calificaciones-editar':

            if (!in_array($metodo, ['GET', 'POST'], true)) {
                header('Allow: GET, POST');
                http_response_code(405);
                exit('Método no permitido.');
            }

            if ($pagina === 'calificaciones' && $metodo !== 'GET') {
                header('Allow: GET');
                http_response_code(405);
                exit('Método no permitido.');
            }

            try {
                $usuario = $authMiddleware->exigirAutenticacion(
                    $_SESSION['id_usuario'] ?? null
                );

                if ($pagina === 'calificaciones') {

                    $calificacionController->listar($usuario);

                } elseif ($pagina === 'calificaciones-crear') {

                    if ($metodo === 'GET') {

                        $calificacionController->mostrarFormularioCrear(
                            $usuario
                        );

                    } else {

                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $calificacionController->crear($usuario);
                    }

                } else {

                    $idCalificacion = filter_var(
                        $metodo === 'GET'
                            ? ($_GET['id'] ?? null)
                            : ($_POST['id_calificacion'] ?? null),
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if (!is_int($idCalificacion)) {
                        http_response_code(400);
                        exit('ID de calificación no válido.');
                    }

                    if ($metodo === 'GET') {

                        $calificacionController->mostrarFormularioEditar(
                            $usuario,
                            $idCalificacion
                        );

                    } else {

                        $csrfMiddleware->exigirTokenValido(
                            $_SESSION['csrf_token'] ?? null,
                            $_POST['csrf_token'] ?? null
                        );

                        $calificacionController->editar(
                            $usuario,
                            $idCalificacion
                        );
                    }
                }

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);
                $_SESSION['flash_error'] =
                    'Debes iniciar sesión para continuar.';

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para esta operación.');

            } catch (CsrfTokenInvalidoException $e) {

                http_response_code(403);
                exit('Solicitud no válida.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Calificación no encontrada.');
            }

            break;


        
        case 'matriculas-boletin':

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

                $idMatricula = filter_var(
                    $_GET['id'] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if (!is_int($idMatricula)) {
                    http_response_code(400);
                    exit('ID de matrícula no válido.');
                }

                $boletinPdfController->descargar(
                    $usuario,
                    $idMatricula
                );

            } catch (UsuarioNoAutenticadoException $e) {

                unset($_SESSION['id_usuario']);

                header('Location: index.php?page=login');
                exit;

            } catch (OperacionNoAutorizadaException $e) {

                http_response_code(403);
                exit('No tienes permisos para descargar este boletín.');

            } catch (\InvalidArgumentException $e) {

                http_response_code(404);
                exit('Matrícula no encontrada.');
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

} catch (\Throwable $e) {

    // Registrar los detalles técnicos en el log privado.
    error_log(
        'Error no controlado en el CRM: ' . $e
    );

    // Respuesta genérica para no exponer datos internos.
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }

    echo '<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport"
              content="width=device-width, initial-scale=1.0">
        <title>Error interno | CRM Educativo</title>
        <link
            href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
            rel="stylesheet"
        >
    </head>
    <body class="bg-light">
        <main class="container py-5 text-center">
            <h1 class="h3 mb-3">
                Se ha producido un error inesperado
            </h1>
            <p class="text-muted">
                No se ha podido completar la operación.
                Inténtalo de nuevo más tarde.
            </p>
            <a href="index.php?page=dashboard"
               class="btn btn-primary">
                Volver al dashboard
            </a>
        </main>
    </body>
    </html>';
}
