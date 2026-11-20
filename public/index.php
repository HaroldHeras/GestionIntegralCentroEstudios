<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
use App\services\UsuarioService;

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

    // 4. Inicializar las dependencias.
    $database = new DatabaseConnection();
    $pdo = $database->connect();

    $usuarioRepository = new UsuarioRepository($pdo);
    $usuarioService = new UsuarioService($usuarioRepository, $pdo);

} catch (Throwable $e) {
    error_log("Error al iniciar la aplicación: " . $e->getMessage());

    http_response_code(500);
    exit('Se ha producido un error interno.');
}
