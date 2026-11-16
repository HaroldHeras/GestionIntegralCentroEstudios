<?php
require_once __DIR__ . '/../vendor/autoload.php';

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
use App\services\UsuarioService;

try {
    $database = new DatabaseConnection();
    $pdo = $database->connect();

    $usuarioRepository = new UsuarioRepository($pdo);
    $usuarioService = new UsuarioService($usuarioRepository, $pdo);

} catch (Throwable $e) {
    error_log("Error al iniciar la aplicación: " . $e->getMessage());

    http_response_code(500);
    exit('Se ha producido un error interno.');
}

