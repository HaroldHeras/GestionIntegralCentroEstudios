<?php



namespace App\infraestructura\database;

use PDO;
use PDOException;
use RuntimeException;
/**
 * Clase encargada de la configuración y entrega de la conexión PDO para MySQL.
 * Ubicación: DDBB/mySql/mysqlDB.php
 */
class DatabaseConnection {

    /**
     * Crea y retorna una instancia limpia de PDO.
     * Cumple con el requerimiento de manejo controlado de errores mediante bloques try-catch (Req. 4.0).
     */
    public function connect(): PDO {


        $esLocal = ($_ENV['APP_ENV'] ?? null) === 'local';

        $host = $this->config('DB_HOST', 'localhost', $esLocal);
        $dbName = $this->config('DB_NAME', 'gestion_centro_estudios', $esLocal);
        $username = $this->config('DB_USER', 'root', $esLocal);
        $password = $this->config('DB_PASSWORD', '', $esLocal);
        // Configuramos el DSN con el juego de caracteres utf8mb4 (Req. 3.0)
        $dsn = "mysql:host={$host};dbname={$dbName};charset=utf8mb4";
        
        $options = [
            // Lanza excepciones en caso de errores en las consultas SQL
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Devuelve las filas de datos como arrays asociativos por defecto
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Desactiva la emulación para usar consultas preparadas nativas (Protección total contra Inyección SQL)
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            return new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            error_log("Fallo de conexión MySQL: " . $e->getMessage());

            throw new RuntimeException(
                'No se ha podido conectar con la base de datos.',
                0,
                $e
            );
        }
    }

    private function config(
        string $nombre,
        string $valorLocal,
        bool $esLocal
    ): string {
        $valor = $_ENV[$nombre] ?? false;

        if ($valor !== false) {
            return $valor;
        }

        if ($esLocal) {
            return $valorLocal;
        }

        throw new RuntimeException(
            "Falta configurar la variable de entorno: {$nombre}"
        );
    }



}

