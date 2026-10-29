<?php
// 1. Cargar configuraciones e infraestructura
require_once 'DDBB/mySql/mysqlDB.php';
// Nota: Más adelante usaremos un Autoload para no hacer mil requires.

// 2. Instanciar la base de datos centralizada
$dbProvider = new DatabaseConnection();
$pdoConnection = $dbProvider->connect(); // Esta es la dependencia real

