<?php


namespace App\services;

use App\models\Usuario;
use App\models\Rol;
use App\repositories\UsuarioRepository;

use App\exceptions\UsuarioDuplicadoException;
use App\exceptions\UsuarioNoAutenticadoException;
use App\exceptions\OperacionNoAutorizadaException;

use PDO;
use Throwable;
use InvalidArgumentException;

class UsuarioService
{
    public function __construct(
        private UsuarioRepository $usuarioRepository,
        private PDO $pdo
    ) {

    }

    public function registrarProfesor(
        int $idUsuarioActual,
        string $nombreUsuario,
        string $email,
        string $password
    ): Usuario {


        return $this->registrarUsuario($idUsuarioActual, $nombreUsuario, $email, $password, Rol::Profesor);

    }


    public function registrarAdministrador(
        int $idUsuarioActual,
        string $nombreUsuario,
        string $email,
        string $password
    ): Usuario {
        
        return $this->registrarUsuario($idUsuarioActual, $nombreUsuario, $email, $password, Rol::Administrador);
    }



    private function registrarUsuario(
        int $idUsuarioActual,
        string $nombreUsuario,
        string $email,
        string $password,
        Rol $rol
    ): Usuario {
        
        $usuarioActual = $this->usuarioRepository->buscarPorId($idUsuarioActual);

        if ($usuarioActual === null || !$usuarioActual->estaActivo()) {
            throw new UsuarioNoAutenticadoException("Usuario inexistente o inactivo.");
        }

        if ($usuarioActual->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException("No tienes permisos para registrar a un nuevo usuario.");
        }

        $nombreUsuario = trim($nombreUsuario);
        $email = trim($email);
    

        if($nombreUsuario === '' || $email === '' || trim($password) === ''){
            throw new InvalidArgumentException('Todos los campos son obligatorios.');
        }

        if (mb_strlen($nombreUsuario) > 50) {
            throw new InvalidArgumentException('El nombre de usuario no puede tener más de 50 caracteres.');
        }
        
        if (str_contains($nombreUsuario, "@")) {
            throw new InvalidArgumentException('El nombre de usuario no puede contener el carácter @.');
        }

        
        if (mb_strlen($email) > 150) {
            throw new InvalidArgumentException('El correo electrónico no puede tener más de 150 caracteres.');
        }
            
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException("El correo electrónico no tiene un formato válido");
        }
        
        if (mb_strlen($password) < 8) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 8 caracteres.');
        }



        if ($this->usuarioRepository->buscarPorIdentificador($nombreUsuario) !== null) {
            throw new UsuarioDuplicadoException("El nombre de usuario ya está en uso");
        }

        if ($this->usuarioRepository->buscarPorIdentificador($email) !== null) {
            throw new UsuarioDuplicadoException("El correo electrónico ya está en uso");
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $usuario = new Usuario(
            nombreUsuario: $nombreUsuario,
            email: $email,
            passwordHash: $passwordHash,
            rol: $rol

        );

        $iniciaTransaccion = !$this->pdo->inTransaction();

        try {
            if ($iniciaTransaccion) {
                $this->pdo->beginTransaction();
            }

            $usuarioCreado = $this->usuarioRepository->crear($usuario);

            if ($iniciaTransaccion) {
                $this->pdo->commit();
            }

            return $usuarioCreado;

        } catch (Throwable $e) {

            if ($iniciaTransaccion && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }

    }


    /**
     * Devuelve los usuarios del sistema si el solicitante
     * tiene permisos de administrador.
     *
     * @return Usuario[]
     */
    public function listarUsuarios(Usuario $usuarioSolicitante): array
    {
        
        if (!$usuarioSolicitante->estaActivo()) {
            throw new UsuarioNoAutenticadoException("Usuario inexistente o inactivo.");
        }

        if ($usuarioSolicitante->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException("No tienes permisos para listar usuarios.");
        }

        return $this->usuarioRepository->buscarTodos();
    }


    public function actualizarUsuario(
        int $idSolicitante,
        int $idUsuarioModificar,
        string $nombreUsuario,
        string $email,
        Rol $nuevoRol,
        bool $nuevoEstado,
        ?string $nuevaPassword = null
    ): Usuario {

        $nombreUsuario = trim($nombreUsuario);
        $email = trim($email);

        if (
            $nombreUsuario === '' ||
            mb_strlen($nombreUsuario) > 50 ||
            str_contains($nombreUsuario, '@')
        ) {
            throw new \InvalidArgumentException(
                'Nombre de usuario no válido.'
            );
        }

        if (
            mb_strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new \InvalidArgumentException(
                'Correo electrónico no válido.'
            );
        }

        if (
            $nuevaPassword !== null &&
            $nuevaPassword !== '' &&
            mb_strlen($nuevaPassword) < 8
        ) {
            throw new \InvalidArgumentException(
                'La contraseña debe tener al menos 8 caracteres.'
            );
        }

        // Bloqueo compartido por las operaciones que modifican
        // el número de administradores activos.
        $bloqueo = $this->pdo->query(
            "SELECT GET_LOCK('crm_modificar_administradores', 10)"
        )->fetchColumn();

        if ((int) $bloqueo !== 1) {
            throw new \RuntimeException(
                'No se ha podido obtener el bloqueo de usuarios.'
            );
        }

        try {
            $this->pdo->beginTransaction();

            // Bloquear al administrador solicitante.
            $solicitante = $this->usuarioRepository
                ->buscarPorIdParaActualizar($idSolicitante);

            if ($solicitante === null || !$solicitante->estaActivo()) {
                throw new UsuarioNoAutenticadoException(
                    'Usuario inexistente o inactivo.'
                );
            }

            if ($solicitante->getRol() !== Rol::Administrador) {
                throw new OperacionNoAutorizadaException(
                    'No tienes permisos para modificar usuarios.'
                );
            }

            // Bloquear el usuario que vamos a modificar.
            $usuario = $this->usuarioRepository
                ->buscarPorIdParaActualizar($idUsuarioModificar);

            if ($usuario === null) {
                throw new \InvalidArgumentException(
                    'El usuario solicitado no existe.'
                );
            }

            // Comprobar la regla del último administrador.
            $this->comprobarUltimoAdministrador(
                $usuario,
                $nuevoRol,
                $nuevoEstado
            );

            // Aplicar modificaciones.
            $usuario->cambiarNombreUsuario($nombreUsuario);
            $usuario->cambiarEmail($email);
            $usuario->cambiarRol($nuevoRol);

            if ($nuevoEstado) {
                $usuario->activar();
            } else {
                $usuario->desactivar();
            }

            // Persistir cambios.
            $this->usuarioRepository->actualizar($usuario);

            // Cambiar contraseña solamente si se ha indicado una.
            if (
                $nuevaPassword !== null &&
                $nuevaPassword !== ''
            ) {
                $passwordHash = password_hash(
                    $nuevaPassword,
                    PASSWORD_DEFAULT
                );

                $this->usuarioRepository->actualizarPasswordHash(
                    $idUsuarioModificar,
                    $passwordHash
                );
            }

            $this->pdo->commit();

            return $usuario;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;

        } finally {

            // Se ejecuta tanto si hay éxito como si hay error.
            $this->pdo->query(
                "SELECT RELEASE_LOCK('crm_modificar_administradores')"
            );
        }
    }


    private function comprobarUltimoAdministrador(
        Usuario $usuario,
        Rol $nuevoRol,
        bool $nuevoEstado
    ): void {

        // ¿Es actualmente un administrador activo?
        $esAdministradorActivo =
            $usuario->getRol() === Rol::Administrador &&
            $usuario->estaActivo();

        // ¿Seguirá siendo un administrador activo?
        $seguiraSiendoAdministradorActivo =
            $nuevoRol === Rol::Administrador &&
            $nuevoEstado;

        // ¿La operación reduce el número de administradores activos?
        if (
            $esAdministradorActivo &&
            !$seguiraSiendoAdministradorActivo &&
            $this->usuarioRepository->contarAdministradoresActivos() <= 1
        ) {
            throw new OperacionNoAutorizadaException(
                'No puedes desactivar ni cambiar el rol del último administrador activo.'
            );
        }
    }


    public function obtenerUsuarioParaEditar(
        Usuario $solicitante,
        int $idUsuario
    ): Usuario {

        if (!$solicitante->estaActivo()) {
            throw new UsuarioNoAutenticadoException(
                'Usuario inactivo.'
            );
        }

        if ($solicitante->getRol() !== Rol::Administrador) {
            throw new OperacionNoAutorizadaException(
                'No tienes permisos para editar usuarios.'
            );
        }

        $usuario = $this->usuarioRepository->buscarPorId($idUsuario);

        if ($usuario === null) {
            throw new \InvalidArgumentException(
                'El usuario no existe.'
            );
        }

        return $usuario;
    }



    public function actualizarPerfil(
        int $idSolicitante,
        string $nombreUsuario,
        string $email,
        string $passwordActual,
        string $nuevaPassword
    ): Usuario {
        $nombreUsuario = trim($nombreUsuario);
        $email = trim($email);

        if (
            $nombreUsuario === '' ||
            mb_strlen($nombreUsuario) > 50 ||
            str_contains($nombreUsuario, '@')
        ) {
            throw new \InvalidArgumentException(
                'Nombre de usuario no válido.'
            );
        }

        if (
            mb_strlen($email) > 150 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new \InvalidArgumentException(
                'Correo electrónico no válido.'
            );
        }

        if (
            $nuevaPassword !== '' &&
            (
                strlen($nuevaPassword) > 255 ||
                mb_strlen($nuevaPassword) < 8
            )
        ) {
            throw new \InvalidArgumentException(
                'La nueva contraseña debe tener entre 8 y 255 caracteres.'
            );
        }

        if ($this->pdo->inTransaction()) {
            throw new \LogicException(
                'Ya existe una transacción activa.'
            );
        }

        $this->pdo->beginTransaction();

        try {
            $usuario = $this->usuarioRepository
                ->buscarPorIdParaActualizar($idSolicitante);

            if ($usuario === null || !$usuario->estaActivo()) {
                throw new UsuarioNoAutenticadoException(
                    'El usuario no está activo.'
                );
            }

            // Para cambiar la contraseña, exigir la actual.
            if ($nuevaPassword !== '') {

                if (!password_verify(
                    $passwordActual,
                    $usuario->getPasswordHash()
                )) {
                    throw new \InvalidArgumentException(
                        'La contraseña actual es incorrecta.'
                    );
                }

                $passwordHash = password_hash(
                    $nuevaPassword,
                    PASSWORD_DEFAULT
                );
            }

            // Solo modificamos nombre y correo.
            $usuario->cambiarNombreUsuario($nombreUsuario);
            $usuario->cambiarEmail($email);

            $this->usuarioRepository->actualizar($usuario);

            if ($nuevaPassword !== '') {
                $this->usuarioRepository->actualizarPasswordHash(
                    $idSolicitante,
                    $passwordHash
                );
            }

            $this->pdo->commit();

            return $usuario;

        } catch (\Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $e;
        }
    }



}  