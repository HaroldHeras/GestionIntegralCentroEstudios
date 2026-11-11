<?php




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
        $stmt->execute();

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
         
        $stmt = $this->pdo->prepare("UPDATE usuarios SET nombre_usuario = :nombre, email = :email, password_hash = :passwordHash, rol = :rol, activo = :activo, actualizado_en = NOW() WHERE id_usuario = :id");
        $stmt->bindValue(':nombre', $usuario->getNombreUsuario(), PDO::PARAM_STR);
        $stmt->bindValue(':email', $usuario->getEmail(), PDO::PARAM_STR);
        $stmt->bindValue(':passwordHash', $usuario->getPasswordHash(), PDO::PARAM_STR);
        $stmt->bindValue(':rol', $usuario->getRol()->value, PDO::PARAM_STR);
        $stmt->bindValue(':activo', $usuario->estaActivo(), PDO::PARAM_BOOL);
        $stmt->bindValue(':id', $usuario->getIdUsuario(), PDO::PARAM_INT);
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