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

        try {
            $this->pdo->beginTransaction();
            $usuarioCreado = $this->usuarioRepository->crear($usuario);
            $this->pdo->commit();
            return $usuarioCreado;

        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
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


}  