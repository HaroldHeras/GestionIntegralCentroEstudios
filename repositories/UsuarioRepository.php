<?php




class UsuarioRepository{

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }


    public function crear(Usuario $usuario): Usuario
    {
        
    }

    public function actualizar(Usuario $usuario): void
    {
        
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