<?php



if(PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Acceso denegado. Este script solo puede ejecutarse desde la línea de comandos.";
    exit(1);
}

require_once '../DDBB/mySql/mysqlDB.php';




$env = ['ADMIN_INICIAL_USUARIO', 'ADMIN_INICIAL_EMAIL', 'ADMIN_INICIAL_PASSWORD'];
$valores = [];

foreach ($env as $var) {
    $valor = getenv($var);
    if ($valor === false || trim($valor) === '') {
        echo "Error: La variable de entorno {$var} no está definida o está vacia.\n";
        exit(1);
    }
    $valores[$var] = $valor;

}


$databaseInicial = new DatabaseConnection();
$pdo = $databaseInicial->connect();

 