<?php
/**
 * Clase encargada de la configuración y entrega de la conexión PDO para MySQL.
 * Ubicación: DDBB/mySql/mysqlDB.php
 */
class DatabaseConnection {
    // Parámetros de configuración local
    private $host     = 'localhost';
    private $db_name  = 'gestion_centro_estudios';
    private $username = 'root';
    private $password = ''; // Coloca aquí tu clave de MySQL si utilizas MAMP/Laragon con contraseña
    private $charset  = 'utf8mb4';

    /**
     * Crea y retorna una instancia limpia de PDO.
     * Cumple con el requerimiento de manejo controlado de errores mediante bloques try-catch (Req. 4.0).
     */
    public function connect() {
        // Configuramos el DSN con el juego de caracteres utf8mb4 (Req. 3.0)
        $dsn = "mysql:host={$this->host};dbname={$this->db_name};charset={$this->charset}";
        
        $options = [
            // Lanza excepciones en caso de errores en las consultas SQL
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Devuelve las filas de datos como arrays asociativos por defecto
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Desactiva la emulación para usar consultas preparadas nativas (Protección total contra Inyección SQL)
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            return new PDO($dsn, $this->username, $this->password, $options);
        } catch (PDOException $e) {
            // Registramos el error real de forma interna y privada en el servidor
            error_log("Fallo de conexión en el módulo MySQL: " . $e->getMessage());
            
            // Mensaje controlado y seguro para el usuario o cliente
            die("Error técnico: No se ha podido establecer la comunicación con el sistema escolar.");
        }
    }
}

