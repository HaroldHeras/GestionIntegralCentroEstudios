<?php

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
use App\models\Usuario;
use App\models\Rol;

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
   

    // PROBAR BUSCAR POR IDENTIFICADOR (nombre de usuario o email o usuario inexistente)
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


    //PROBAR ACTUALIZAR USUARIO

    $usuarios = [
        
        new Usuario('admin', 'admin@otrootroejemplo.local', '$2y$10$GdO19AqRV5dzQmYCPpn0cuCZCY5.a6XlgmD1gfPvFTiLNejdZKXSq', Rol::Administrador, true, 1),
        new Usuario('user1', 'user1@ejemplo.local', 'sdfcsdfxzv', Rol::Profesor, true, 2),
        new Usuario('inexistente', 'inexistente@ejemplo.local','sadfasdfcsz',Rol::Profesor, true)
    ];

     foreach ($usuarios as $usuario) {

     try {
            $usuarioRepository->actualizar($usuario);
            $usuarioActualizado = $usuarioRepository->buscarPorId(
                $usuario->getIdUsuario()
            );
            echo "Usuario actualizado: " . $usuarioActualizado->getIdUsuario() . "\n" . "Email almacenado: " . $usuarioActualizado->getEmail() . "\n";
        } catch (Throwable $e) {
            echo "Error al actualizar usuario con ID " . $usuario->getIdUsuario() . ": " . $e->getMessage() . "\n";
        }

    }


    //PROBAR ACTUALIZAR PASSWORD HASH

    $idUsuario = 1;
    $passwordNueva = 'PasswordNuevaDePrueba2026!!';

    $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);

    // Actualizamos el hash en la base de datos
    $usuarioRepository->actualizarPasswordHash($idUsuario, $passwordHash);

    // Recuperamos el usuario desde MySQL
    $usuario = $usuarioRepository->buscarPorId($idUsuario);

    // Comprobamos que la contraseña nueva funciona
    if ($usuario !== null && password_verify($passwordNueva, $usuario->getPasswordHash())) {
        echo "Contraseña actualizada correctamente.\n";    
        if (password_verify('PasswordNuevaDePrueba2026!', $usuario->getPasswordHash())) {
            echo "La contraseña original sigue siendo válida.\n";
        } else {
            echo "La contraseña original ya no es válida, como se esperaba.\n";
        }
    } else {
        echo "ERROR: La contraseña nueva no coincide.\n";
    }

} catch (Throwable $e) {
    fwrite(
        STDERR,
        "Error durante la prueba: " . $e->getMessage() . "\n"
    );
    exit(1);
}