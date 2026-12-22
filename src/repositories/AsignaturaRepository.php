<?php

namespace App\repositories;

use App\models\Asignatura;
use PDO;

class AsignaturaRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Asignatura $asignatura): Asignatura
    {
        $sql = "INSERT INTO asignaturas (
                    codigo, nombre, descripcion,
                    horas_semanales, activa
                ) VALUES (
                    :codigo, :nombre, :descripcion,
                    :horas_semanales, :activa
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->parametrosAsignatura($asignatura));

        return $this->buscarPorId((int) $this->pdo->lastInsertId())
            ?? throw new \RuntimeException(
                'No se ha podido recuperar la asignatura creada.'
            );
    }

    public function buscarPorId(int $id): ?Asignatura
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM asignaturas WHERE id_asignatura = :id"
        );

        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarAsignatura($fila) : null;
    }

    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM asignaturas ORDER BY nombre"
        );

        $asignaturas = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $asignaturas[] = $this->hidratarAsignatura($fila);
        }

        return $asignaturas;
    }

    public function actualizar(Asignatura $asignatura): void
    {
        if ($asignatura->getIdAsignatura() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar una asignatura sin identificador.'
            );
        }

        $sql = "UPDATE asignaturas SET
                    codigo = :codigo,
                    nombre = :nombre,
                    descripcion = :descripcion,
                    horas_semanales = :horas_semanales,
                    activa = :activa
                WHERE id_asignatura = :id";

        $parametros = $this->parametrosAsignatura($asignatura);
        $parametros[':id'] = $asignatura->getIdAsignatura();

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
    }

    private function parametrosAsignatura(Asignatura $asignatura): array
    {
        return [
            ':codigo' => $asignatura->getCodigo(),
            ':nombre' => $asignatura->getNombre(),
            ':descripcion' => $asignatura->getDescripcion(),
            ':horas_semanales' => $asignatura->getHorasSemanales(),
            ':activa' => (int) $asignatura->estaActiva()
        ];
    }



    public function buscarPorIdParaActualizar(
        int $idAsignatura
    ): ?Asignatura {
        $stmt = $this->pdo->prepare(
            "SELECT *
            FROM asignaturas
            WHERE id_asignatura = :id
            FOR UPDATE"
        );

        $stmt->execute([':id' => $idAsignatura]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila
            ? $this->hidratarAsignatura($fila)
            : null;
    }


    private function hidratarAsignatura(array $fila): Asignatura
    {
        return new Asignatura(
            codigo: $fila['codigo'],
            nombre: $fila['nombre'],
            horasSemanales: (int) $fila['horas_semanales'],
            descripcion: $fila['descripcion'],
            activa: (bool) $fila['activa'],
            idAsignatura: (int) $fila['id_asignatura']
        );
    }
}
