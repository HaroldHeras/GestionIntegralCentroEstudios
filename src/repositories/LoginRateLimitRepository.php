<?php

namespace App\repositories;

use PDO;

class LoginRateLimitRepository
{
    private const MAX_INTENTOS = 15;
    private const DURACION_VENTANA = 900; // 15 minutos

    public function __construct(
        private PDO $pdo
    ) {}

    public function registrarIntento(string $ip): bool
    {
        $ipHash = hash('sha256', $ip);

        $ventana = intdiv(
            time(),
            self::DURACION_VENTANA
        );

        $sql = "INSERT INTO intentos_login (
                    ip_hash,
                    ventana,
                    intentos
                ) VALUES (
                    :ip_hash,
                    :ventana,
                    1
                )
                ON DUPLICATE KEY UPDATE
                    intentos = intentos + 1";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':ip_hash' => $ipHash,
            ':ventana' => $ventana
        ]);

        $stmt = $this->pdo->prepare(
            "SELECT intentos
             FROM intentos_login
             WHERE ip_hash = :ip_hash
               AND ventana = :ventana"
        );

        $stmt->execute([
            ':ip_hash' => $ipHash,
            ':ventana' => $ventana
        ]);

        return (int) $stmt->fetchColumn()
            <= self::MAX_INTENTOS;
    }

    public function segundosParaReintentar(): int
    {
        return self::DURACION_VENTANA
            - (time() % self::DURACION_VENTANA);
    }

    public function limpiarIntentosAntiguos(): void
    {
        $ventanaActual = intdiv(
            time(),
            self::DURACION_VENTANA
        );

        $stmt = $this->pdo->prepare(
            "DELETE FROM intentos_login
             WHERE ventana < :ventana"
        );

        $stmt->execute([
            ':ventana' => $ventanaActual - 1
        ]);
    }
}
