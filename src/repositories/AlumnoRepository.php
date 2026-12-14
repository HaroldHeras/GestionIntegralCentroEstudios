<?php

namespace App\repositories;

use App\models\Alumno;
use DateTimeImmutable;
use PDO;

class AlumnoRepository
{
    public function __construct(
        private PDO $pdo
    ) {}

    public function crear(Alumno $alumno): Alumno
    {
        $sql = "INSERT INTO alumnos (
                    nie, nif, nombre, apellidos,
                    fecha_nacimiento, telefono, email,
                    direccion, localidad, codigo_postal,
                    nombre_tutor, telefono_tutor, email_tutor,
                    fecha_alta, activo
                ) VALUES (
                    :nie, :nif, :nombre, :apellidos,
                    :fecha_nacimiento, :telefono, :email,
                    :direccion, :localidad, :codigo_postal,
                    :nombre_tutor, :telefono_tutor, :email_tutor,
                    :fecha_alta, :activo
                )";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($this->parametrosAlumno($alumno));

        $id = (int) $this->pdo->lastInsertId();

        return $this->buscarPorId($id)
            ?? throw new \RuntimeException(
                'No se ha podido recuperar el alumno creado.'
            );
    }

    public function buscarPorId(int $id): ?Alumno
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM alumnos WHERE id_alumno = :id"
        );

        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        return $fila ? $this->hidratarAlumno($fila) : null;
    }

    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM alumnos ORDER BY apellidos, nombre"
        );

        $alumnos = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $alumnos[] = $this->hidratarAlumno($fila);
        }

        return $alumnos;
    }

    public function actualizar(Alumno $alumno): void
    {
        if ($alumno->getIdAlumno() === null) {
            throw new \InvalidArgumentException(
                'No se puede actualizar un alumno sin identificador.'
            );
        }

        $sql = "UPDATE alumnos SET
                    nie = :nie,
                    nif = :nif,
                    nombre = :nombre,
                    apellidos = :apellidos,
                    fecha_nacimiento = :fecha_nacimiento,
                    telefono = :telefono,
                    email = :email,
                    direccion = :direccion,
                    localidad = :localidad,
                    codigo_postal = :codigo_postal,
                    nombre_tutor = :nombre_tutor,
                    telefono_tutor = :telefono_tutor,
                    email_tutor = :email_tutor,
                    fecha_alta = :fecha_alta,
                    activo = :activo
                WHERE id_alumno = :id";

        $parametros = $this->parametrosAlumno($alumno);
        $parametros[':id'] = $alumno->getIdAlumno();

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($parametros);
    }

    private function parametrosAlumno(Alumno $alumno): array
    {
        return [
            ':nie' => $alumno->getNie(),
            ':nif' => $alumno->getNif(),
            ':nombre' => $alumno->getNombre(),
            ':apellidos' => $alumno->getApellidos(),
            ':fecha_nacimiento' =>
                $alumno->getFechaNacimiento()->format('Y-m-d'),
            ':telefono' => $alumno->getTelefono(),
            ':email' => $alumno->getEmail(),
            ':direccion' => $alumno->getDireccion(),
            ':localidad' => $alumno->getLocalidad(),
            ':codigo_postal' => $alumno->getCodigoPostal(),
            ':nombre_tutor' => $alumno->getNombreTutor(),
            ':telefono_tutor' => $alumno->getTelefonoTutor(),
            ':email_tutor' => $alumno->getEmailTutor(),
            ':fecha_alta' => $alumno->getFechaAlta()->format('Y-m-d'),
            ':activo' => (int) $alumno->estaActivo()
        ];
    }

    private function hidratarAlumno(array $fila): Alumno
    {
        return new Alumno(
            nie: $fila['nie'],
            nombre: $fila['nombre'],
            apellidos: $fila['apellidos'],
            fechaNacimiento: new DateTimeImmutable(
                $fila['fecha_nacimiento']
            ),
            direccion: $fila['direccion'],
            localidad: $fila['localidad'],
            codigoPostal: $fila['codigo_postal'],
            nombreTutor: $fila['nombre_tutor'],
            telefonoTutor: $fila['telefono_tutor'],
            fechaAlta: new DateTimeImmutable($fila['fecha_alta']),
            nif: $fila['nif'],
            telefono: $fila['telefono'],
            email: $fila['email'],
            emailTutor: $fila['email_tutor'],
            activo: (bool) $fila['activo'],
            idAlumno: (int) $fila['id_alumno']
        );
    }
}
