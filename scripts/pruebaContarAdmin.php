<?php
    use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

$databaseInicial = new DatabaseConnection();
    $pdo = $databaseInicial->connect();

    $usuarioRepository = new UsuarioRepository($pdo);
    $totalAdministradoresActivos = $usuarioRepository->contarAdministradoresActivos();
    echo "Total de administradores activos: " . $totalAdministradoresActivos . PHP_EOL;