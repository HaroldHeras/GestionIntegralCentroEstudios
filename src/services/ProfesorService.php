<?php

namespace App\services;

use App\models\Profesor;
use App\models\Rol;
use App\models\Usuario;
use App\repositories\ProfesorRepository;
use App\repositories\UsuarioRepository;
use App\exceptions\OperacionNoAutorizadaException;
use App\exceptions\UsuarioNoAutenticadoException;
use DateTimeImmutable;
use PDOException;

class ProfesorService
{
    public function __construct(
        private ProfesorRepository $profesorRepository,
        private UsuarioRepository $usuarioRepository,
        private UsuarioService $usuarioService,
        private \PDO $pdo
    ) {}

    private function exigirAdministrador(int $idSolicitante): Usuario
    {
        $solicitante = $this->usuarioRepository
            ->buscarPorId($idSolicitante);

        if ($solicitante === null || !$solicitante->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inexistente o inactivo.'
            );
        }

        if ($solicitante->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para gestionar profesores.'
            );
        }

        return $solicitante;
    }

    public function listarProfesores(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->profesorRepository->buscarTodos();
    }

    public function registrarProfesor(
        int $idSolicitante,
        array $datos
    ): Profesor {

        $this->exigirAdministrador($idSolicitante);

        // Validar campos obligatorios.
        $longitudes = [
            'nif' => 15,
            'nombre' => 80,
            'apellidos' => 120,
            'telefono' => 20,
            'email' => 150,
            'direccion' => 255,
            'especialidad' => 120
        ];

        $valores = [];

        foreach ($longitudes as $campo => $maximo) {
            $valor = $datos[$campo] ?? null;

            if (!is_string($valor)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > $maximo) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} está vacío o supera la longitud permitida."
                );
            }

            $valores[$campo] = $valor;
        }

        // Validar email.
        if (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException(
                'El correo electrónico no es válido.'
            );
        }

        // Fecha de nacimiento opcional.
        $fechaNacimiento = null;
        $fechaRecibida = $datos['fecha_nacimiento'] ?? '';

        if (!is_string($fechaRecibida)) {
            throw new \InvalidArgumentException(
                'La fecha de nacimiento no es válida.'
            );
        }

        if ($fechaRecibida !== '') {
            $fechaNacimiento = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fechaRecibida
            );

            if (
                $fechaNacimiento === false ||
                $fechaNacimiento->format('Y-m-d') !== $fechaRecibida
            ) {
                throw new \InvalidArgumentException(
                    'La fecha de nacimiento no es válida.'
                );
            }

            if ($fechaNacimiento > new DateTimeImmutable('today')) {
                throw new \InvalidArgumentException(
                    'La fecha de nacimiento no puede ser futura.'
                );
            }
        }

        $profesor = new Profesor(
            nif: $valores['nif'],
            nombre: $valores['nombre'],
            apellidos: $valores['apellidos'],
            telefono: $valores['telefono'],
            email: $valores['email'],
            direccion: $valores['direccion'],
            especialidad: $valores['especialidad'],
            fechaAlta: new DateTimeImmutable('today'),
            fechaNacimiento: $fechaNacimiento
        );

        try {
            return $this->profesorRepository->crear($profesor);

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new \InvalidArgumentException(
                    'Ya existe un profesor con ese NIF o correo electrónico.',
                    0,
                    $e
                );
            }

            throw $e;
        }
    }




    public function registrarProfesorConAcceso(
        int $idSolicitante,
        array $datosProfesor,
        string $nombreUsuario,
        string $password
    ): Profesor {

        $this->exigirAdministrador($idSolicitante);

        // Esta operación debe ser propietaria de su transacción.
        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            // 1. Crear la cuenta con rol Profesor.
            $usuario = $this->usuarioService->registrarProfesor(
                $idSolicitante,
                $nombreUsuario,
                $datosProfesor['email'] ?? '',
                $password
            );

            // 2. Crear la ficha del profesor.
            $profesor = $this->registrarProfesor(
                $idSolicitante,
                $datosProfesor
            );

            // 3. Vincular ambos registros.
            $this->profesorRepository->vincularUsuario(
                $profesor->getIdProfesor(),
                $usuario->getIdUsuario()
            );

            // 4. Confirmar toda la operación.
            $this->pdo->commit();

            // Recuperar el profesor con id_usuario actualizado.
            return $this->profesorRepository->buscarPorId(
                $profesor->getIdProfesor()
            );

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }



    public function vincularUsuarioExistente(
        int $idSolicitante,
        int $idProfesor,
        int $idUsuario
    ): void {

        $this->pdo->beginTransaction();

        try {
            // Comprobar permisos del administrador.
            $this->exigirAdministrador($idSolicitante);

            // Bloquear el profesor durante la operación.
            $profesor = $this->profesorRepository
                ->buscarPorIdParaActualizar($idProfesor);

            if ($profesor === null) {
                throw new \InvalidArgumentException(
                    'El profesor no existe.'
                );
            }

            if ($profesor->getIdUsuario() !== null) {
                throw new \InvalidArgumentException(
                    'Este profesor ya tiene una cuenta vinculada.'
                );
            }

            // Recuperar y bloquear el usuario.
            $usuario = $this->usuarioRepository
                ->buscarPorIdParaActualizar($idUsuario);

            if ($usuario === null) {
                throw new \InvalidArgumentException(
                    'El usuario seleccionado no existe.'
                );
            }

            if (!$usuario->estaActivo()) {
                throw new \InvalidArgumentException(
                    'El usuario debe estar activo.'
                );
            }

            // La restricción UNIQUE impide compartir la cuenta
            // con otro profesor.
            $this->profesorRepository->vincularUsuario(
                $idProfesor,
                $idUsuario
            );

            $this->pdo->commit();

        } catch (PDOException $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new \InvalidArgumentException(
                    'La cuenta ya está vinculada a otro profesor.',
                    0,
                    $e
                );
            }

            throw $e;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }



    public function crearAccesoProfesorExistente(
        int $idSolicitante,
        int $idProfesor,
        string $nombreUsuario,
        string $password
    ): Usuario {

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $this->exigirAdministrador($idSolicitante);

            $profesor = $this->profesorRepository
                ->buscarPorIdParaActualizar($idProfesor);

            if ($profesor === null) {
                throw new \InvalidArgumentException(
                    'El profesor no existe.'
                );
            }

            if ($profesor->getIdUsuario() !== null) {
                throw new \InvalidArgumentException(
                    'Este profesor ya tiene acceso al CRM.'
                );
            }

            if (!$profesor->estaActivo()) {
                throw new \InvalidArgumentException(
                    'No se puede dar acceso a un profesor inactivo.'
                );
            }

            // Crear cuenta con rol Profesor.
            $usuario = $this->usuarioService->registrarProfesor(
                $idSolicitante,
                $nombreUsuario,
                $profesor->getEmail(),
                $password
            );

            // Vincular cuenta y ficha.
            $this->profesorRepository->vincularUsuario(
                $idProfesor,
                $usuario->getIdUsuario()
            );

            $this->pdo->commit();

            return $usuario;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }


    public function listarUsuariosDisponibles(int $idSolicitante): array
    {
        $this->exigirAdministrador($idSolicitante);

        return $this->usuarioRepository
            ->buscarUsuariosSinProfesor();
    }


    public function obtenerProfesorParaEditar(
        int $idSolicitante,
        int $idProfesor
    ): Profesor {
        $this->exigirAdministrador($idSolicitante);

        $profesor = $this->profesorRepository->buscarPorId($idProfesor);

        if ($profesor === null) {
            throw new \InvalidArgumentException(
                'El profesor no existe.'
            );
        }

        return $profesor;
    }



    public function actualizarProfesor(
        int $idSolicitante,
        int $idProfesor,
        array $datos,
        bool $activo
    ): Profesor {

        $this->exigirAdministrador($idSolicitante);

        

        $longitudes = [
            'nif' => 15,
            'nombre' => 80,
            'apellidos' => 120,
            'telefono' => 20,
            'email' => 150,
            'direccion' => 255,
            'especialidad' => 120
        ];

        $valores = [];

        foreach ($longitudes as $campo => $maximo) {
            $valor = $datos[$campo] ?? null;

            if (!is_string($valor)) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} no es válido."
                );
            }

            $valor = trim($valor);

            if ($valor === '' || mb_strlen($valor) > $maximo) {
                throw new \InvalidArgumentException(
                    "El campo {$campo} está vacío o supera la longitud permitida."
                );
            }

            $valores[$campo] = $valor;
        }

        if (!filter_var($valores['email'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException(
                'Correo electrónico no válido.'
            );
        }

        $fechaRecibida = $datos['fecha_nacimiento'] ?? '';

        if (!is_string($fechaRecibida)) {
            throw new \InvalidArgumentException(
                'Fecha de nacimiento no válida.'
            );
        }

        $fechaNacimiento = null;

        if ($fechaRecibida !== '') {
            $fechaNacimiento = DateTimeImmutable::createFromFormat(
                '!Y-m-d',
                $fechaRecibida
            );

            if (
                $fechaNacimiento === false ||
                $fechaNacimiento->format('Y-m-d') !== $fechaRecibida ||
                $fechaNacimiento > new DateTimeImmutable('today')
            ) {
                throw new \InvalidArgumentException(
                    'Fecha de nacimiento no válida.'
                );
            }
        }

        
        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $profesor = $this->profesorRepository
                ->buscarPorIdParaActualizar($idProfesor)
                ?? throw new \InvalidArgumentException(
                    'El profesor no existe.'
                );

            $profesor->actualizarDatos(
                $valores['nif'],
                $valores['nombre'],
                $valores['apellidos'],
                $fechaNacimiento,
                $valores['telefono'],
                $valores['email'],
                $valores['direccion'],
                $valores['especialidad']
            );

            if ($activo) {
                $profesor->activar();
            } else {
                $profesor->desactivar();
            }

            $this->profesorRepository->actualizar(
                $profesor
            );

            $this->pdo->commit();

            return $profesor;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if (
                $e instanceof \PDOException &&
                ($e->errorInfo[1] ?? null) === 1062
            ) {
                throw new \InvalidArgumentException(
                    'Ya existe otro profesor con ese NIF o correo electrónico.',
                    0,
                    $e
                );
            }

            throw $e;
        }

    }


}
