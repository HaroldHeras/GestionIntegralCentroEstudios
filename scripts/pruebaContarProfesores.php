<?php
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();
use App\repositories\ProfesorRepository;
use App\infraestructura\database\DatabaseConnection;
$database = new DatabaseConnection();
$pdo = $database->connect();
$profesorRepository = new ProfesorRepository($pdo);

$profesores = $profesorRepository->buscarTodos();

var_dump(count($profesores));