<?php
require_once __DIR__ . '/DDBB/mySql/mysqlDB.php';
require_once __DIR__ . '/models/Rol.php';
require_once __DIR__ . '/models/Usuario.php';
require_once __DIR__ . '/repositories/UsuarioRepository.php';
require_once __DIR__ . '/services/UsuarioService.php';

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

