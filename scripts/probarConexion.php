<?php

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;

require_once __DIR__ . '/../vendor/autoload.php';

// Cargar variables de entorno.
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

try {
    // Obtener conexión PDO.
    $database = new DatabaseConnection();
    $pdo = $database->connect();

    echo "Conexión con MySQL establecida.\n";

    // Crear repositorio inyectando la conexión.
    $usuarioRepository = new UsuarioRepository($pdo);

    // Consultar número de usuarios.
    $totalUsuarios = $usuarioRepository->contarUsuarios();

    echo "Total de usuarios registrados: {$totalUsuarios}\n";

    // Consultar un usuario por su ID (por ejemplo, el usuario con ID 1).
    $ids = [
        1,
        9999 // ID que probablemente no exista para probar el caso de usuario inexistente.
    ];
    foreach ($ids as $id) {
        $usuario = $usuarioRepository->buscarPorId($id);

         if ($usuario === null) {
            echo "No se ha encontrado ningún usuario con el ID {$id}.\n";
        } else {
            echo "Usuario encontrado:\n";
            echo "ID: " . $usuario->getIdUsuario() . "\n";
            echo "Usuario: " . $usuario->getNombreUsuario() . "\n";
            echo "Email: " . $usuario->getEmail() . "\n";
            echo "Rol: " . $usuario->getRol()->value . "\n";
            echo "Activo: " . ($usuario->estaActivo() ? 'Sí' : 'No') . "\n";
        }
    }
   

    // Probar búsqueda por identificador (nombre de usuario o email o inexistente).
    $identificadores = [
        'admin',
        'admin@ejemplo.local',
        'usuarioInexistente'
    ];

    foreach ($identificadores as $identificador) {

        $usuario = $usuarioRepository->buscarPorIdentificador($identificador);

        if ($usuario === null) {
            echo "No existe: {$identificador}\n";
        } else {
            echo "Encontrado: " . $usuario->getNombreUsuario() . "\n";
        }
    }

} catch (Throwable $e) {
    fwrite(
        STDERR,
        "Error durante la prueba: " . $e->getMessage() . "\n"
    );
    exit(1);
}