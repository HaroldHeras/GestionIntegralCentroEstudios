<?php


namespace App\repositories;

use App\models\Usuario;
use App\models\Rol;
use App\exceptions\UsuarioDuplicadoException;

use PDO;
use PDOException;
use DateTimeImmutable;
use RuntimeException;
use InvalidArgumentException;

class UsuarioRepository{

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }


    public function crear(Usuario $usuario): Usuario
    {

        $stmt = $this->pdo->prepare("INSERT INTO usuarios (nombre_usuario, email, password_hash, rol, activo) VALUES (:nombre, :email, :passwordHash, :rol, :activo)");
        $stmt->bindValue(':nombre', $usuario->getNombreUsuario(), PDO::PARAM_STR);
        $stmt->bindValue(':email', $usuario->getEmail(), PDO::PARAM_STR);
        $stmt->bindValue(':passwordHash', $usuario->getPasswordHash(), PDO::PARAM_STR);
        $stmt->bindValue(':rol', $usuario->getRol()->value, PDO::PARAM_STR);
        $stmt->bindValue(':activo', $usuario->estaActivo(), PDO::PARAM_BOOL);
        try {
            $stmt->execute();

        } catch (PDOException $e) {

            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new UsuarioDuplicadoException(
                    "El nombre de usuario o el correo electrónico ya están registrados.",
                    0,
                    $e
                );
            }

            throw $e;
        }
        $idGenerado = (int) $this->pdo->lastInsertId();

        $usuarioRegistrado = $this->buscarPorId($idGenerado);
        if ($usuarioRegistrado === null) {
            throw new RuntimeException(
                "No se ha podido recuperar el usuario recién creado con ID {$idGenerado}"
            );
        }

        return $usuarioRegistrado;
    }

    public function actualizar(Usuario $usuario): void
    {

        if ($usuario->getIdUsuario() === null) {
            throw new InvalidArgumentException(
                "No se puede actualizar un usuario sin identificador"
            );
        }

        if ($this->buscarPorId($usuario->getIdUsuario()) === null) {
            throw new RuntimeException(
                "No se puede actualizar un usuario que no existe en la base de datos"
            );
        }
         
        $stmt = $this->pdo->prepare("UPDATE usuarios SET nombre_usuario = :nombre, email = :email, rol = :rol, activo = :activo WHERE id_usuario = :id");
        $stmt->bindValue(':nombre', $usuario->getNombreUsuario(), PDO::PARAM_STR);
        $stmt->bindValue(':email', $usuario->getEmail(), PDO::PARAM_STR);
        $stmt->bindValue(':rol', $usuario->getRol()->value, PDO::PARAM_STR);
        $stmt->bindValue(':activo', $usuario->estaActivo(), PDO::PARAM_BOOL);
        $stmt->bindValue(':id', $usuario->getIdUsuario(), PDO::PARAM_INT);
        try {
            $stmt->execute();
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new UsuarioDuplicadoException(
                    'El nombre de usuario o el correo electrónico ya están registrados.',
                    0,
                    $e
                );
            }

            throw $e;
        }
                
    }

    public function actualizarPasswordHash(int $idUsuario,string $passwordHash): void 
    {

        if ($idUsuario <= 0) {
            throw new InvalidArgumentException(
                "El identificador del usuario debe ser positivo"
            );
        }

        if ($passwordHash === '') {
            throw new InvalidArgumentException(
                'El hash no puede estar vacío'
            );
        }

         if ($this->buscarPorId($idUsuario) === null) {
            throw new RuntimeException(
                "No se puede actualizar un usuario que no existe en la base de datos"
            );
        }

        $stmt = $this->pdo->prepare("UPDATE usuarios SET password_hash = :passwordHash WHERE id_usuario = :id");
        $stmt->bindValue(':passwordHash', $passwordHash, PDO::PARAM_STR);
        $stmt->bindValue(':id', $idUsuario, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function buscarPorId(int $id): ?Usuario
    {

        
            $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE id_usuario = :id");
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if($data===false){
                return null;
            }

                
            return $this->hidratarUsuario($data);                
           
        
    }


   

    public function buscarPorIdentificador(string $identificador): ?Usuario 
    {
            $stmt = $this->pdo->prepare(
                "SELECT * FROM usuarios
                WHERE nombre_usuario = :nombre
                OR email = :email"
            );

            $stmt->bindValue(':nombre', $identificador, PDO::PARAM_STR);
            $stmt->bindValue(':email', $identificador, PDO::PARAM_STR);

            $stmt->execute();
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if($data===false){
                return null;
            }

                
            return $this->hidratarUsuario($data);
        
    }


    public function contarUsuarios(): int
    {
        $stmt = $this->pdo->query("SELECT COUNT(*) FROM usuarios");
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return Usuario[]
     */
    public function buscarTodos(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM usuarios ORDER BY nombre_usuario ASC"
        );

        $resultados = $stmt->fetchAll();
        $usuariosArray = [];

        foreach ($resultados as $fila) {
            $usuariosArray[] = $this->hidratarUsuario($fila); 
        }

        return $usuariosArray;


    }


    public function contarAdministradoresActivos(): int
    {
        $stmt = $this->pdo->query(
            "SELECT COUNT(*) FROM usuarios WHERE rol = 'administrador' AND activo = 1"
        );
        return (int) $stmt->fetchColumn();
    }



    public function buscarPorIdParaActualizar(int $id): ?Usuario
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM usuarios
            WHERE id_usuario = :id
            FOR UPDATE"
        );

        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();

        return $fila ? $this->hidratarUsuario($fila) : null;
    }


    public function buscarUsuariosSinProfesor(): array
    {
        $sql = "SELECT u.*
                FROM usuarios u
                WHERE u.activo = 1
                AND NOT EXISTS (
                    SELECT 1
                    FROM profesores p
                    WHERE p.id_usuario = u.id_usuario
                )
                ORDER BY u.nombre_usuario ASC";

        $stmt = $this->pdo->query($sql);

        $usuarios = [];

        foreach ($stmt->fetchAll() as $fila) {
            $usuarios[] = $this->hidratarUsuario($fila);
        }

        return $usuarios;
    }


    private function hidratarUsuario(array $data): Usuario
    {
        return new Usuario(
            $data['nombre_usuario'],
            $data['email'],
            $data['password_hash'],
            Rol::from($data['rol']),
            (bool)$data['activo'],
            (int)$data['id_usuario'],
            $data['ultimo_acceso']!==null ? new DateTimeImmutable($data['ultimo_acceso']) : null,
            $data['creado_en']!==null ? new DateTimeImmutable($data['creado_en']) : null,
            $data['actualizado_en']!==null ? new DateTimeImmutable($data['actualizado_en']) : null
        );
    }
    
}