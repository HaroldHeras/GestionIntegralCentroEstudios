<?php

namespace App\repositories;

use App\models\Profesor;
use PDO;
use DateTimeImmutable;

class ProfesorRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Profesor $profesor): Profesor
    {
        $sql = "INSERT INTO profesores (
                    id_usuario, nif, nombre, apellidos,
                    fecha_nacimiento, telefono, email,
                    direccion, especialidad, fecha_alta, activo
                ) VALUES (
                    :id_usuario, :nif, :nombre, :apellidos,
                    :fecha_nacimiento, :telefono, :email,
                    :direccion, :especialidad, :fecha_alta, :activo
                )";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id_usuario' => $profesor->getIdUsuario(),
            ':nif' => $profesor->getNif(),
            ':nombre' => $profesor->getNombre(),
            ':apellidos' => $profesor->getApellidos(),
            ':fecha_nacimiento' => $profesor->getFechaNacimiento()?->format('Y-m-d'),
            ':telefono' => $profesor->getTelefono(),
            ':email' => $profesor->getEmail(),
            ':direccion' => $profesor->getDireccion(),
            ':especialidad' => $profesor->getEspecialidad(),
            ':fecha_alta' => $profesor->getFechaAlta()->format('Y-m-d'),
            ':activo' => (int) $profesor->estaActivo()
        ]);

        return $this->buscarPorId((int) $this->pdo->lastInsertId());
    }

    public function buscarPorId(int $id): ?Profesor
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM profesores WHERE id_profesor = :id"
        );

        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila ? $this->hidratarProfesor($fila) : null;
    }

    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM profesores ORDER BY apellidos, nombre"
        );

        $profesores = [];

        foreach ($stmt->fetchAll() as $fila) {
            $profesores[] = $this->hidratarProfesor($fila);
        }

        return $profesores;
    }

    public function actualizar(Profesor $profesor): void
    {
        if ($profesor->getIdProfesor() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar un profesor sin identificador.'
            );
        }

        $sql = "UPDATE profesores SET
                    id_usuario = :id_usuario,
                    nif = :nif,
                    nombre = :nombre,
                    apellidos = :apellidos,
                    fecha_nacimiento = :fecha_nacimiento,
                    telefono = :telefono,
                    email = :email,
                    direccion = :direccion,
                    especialidad = :especialidad,
                    fecha_alta = :fecha_alta,
                    activo = :activo
                WHERE id_profesor = :id";

        $stmt = $this->pdo->prepare($sql);

        $stmt->execute([
            ':id' => $profesor->getIdProfesor(),
            ':id_usuario' => $profesor->getIdUsuario(),
            ':nif' => $profesor->getNif(),
            ':nombre' => $profesor->getNombre(),
            ':apellidos' => $profesor->getApellidos(),
            ':fecha_nacimiento' => $profesor->getFechaNacimiento()?->format('Y-m-d'),
            ':telefono' => $profesor->getTelefono(),
            ':email' => $profesor->getEmail(),
            ':direccion' => $profesor->getDireccion(),
            ':especialidad' => $profesor->getEspecialidad(),
            ':fecha_alta' => $profesor->getFechaAlta()->format('Y-m-d'),
            ':activo' => (int) $profesor->estaActivo()
        ]);
    }

    public function vincularUsuario(
        int $idProfesor,
        int $idUsuario
    ): void {

        $stmt = $this->pdo->prepare(
            "UPDATE profesores
            SET id_usuario = :id_usuario
            WHERE id_profesor = :id_profesor
            AND id_usuario IS NULL"
        );

        $stmt->execute([
            ':id_usuario' => $idUsuario,
            ':id_profesor' => $idProfesor
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new \RuntimeException(
                'No existe el profesor o ya tiene una cuenta vinculada.'
            );
        }
    }


    public function buscarPorIdParaActualizar(int $id): ?Profesor
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM profesores
            WHERE id_profesor = :id
            FOR UPDATE"
        );

        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila ? $this->hidratarProfesor($fila) : null;
    }

    private function hidratarProfesor(array $fila): Profesor
    {
        return new Profesor(
            nif: $fila['nif'],
            nombre: $fila['nombre'],
            apellidos: $fila['apellidos'],
            telefono: $fila['telefono'],
            email: $fila['email'],
            direccion: $fila['direccion'],
            especialidad: $fila['especialidad'],
            fechaAlta: new DateTimeImmutable($fila['fecha_alta']),
            fechaNacimiento: $fila['fecha_nacimiento'] !== null
                ? new DateTimeImmutable($fila['fecha_nacimiento'])
                : null,
            idUsuario: $fila['id_usuario'] !== null
                ? (int) $fila['id_usuario']
                : null,
            activo: (bool) $fila['activo'],
            idProfesor: (int) $fila['id_profesor']
        );
    }


    public function buscarPorIdUsuario(int $idUsuario): ?Profesor
    {
        $stmt = $this->pdo->prepare(
            "SELECT *
            FROM profesores
            WHERE id_usuario = :id_usuario"
        );

        $stmt->execute([':id_usuario' => $idUsuario]);

        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarProfesor($fila) : null;
    }
}
