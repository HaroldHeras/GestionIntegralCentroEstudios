
<?php

use App\infraestructura\database\DatabaseConnection;
use App\repositories\UsuarioRepository;
use App\models\Usuario;
use App\models\Rol;

// 1. Permitir únicamente la ejecución desde consola.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->safeLoad();

// 2. Recuperar las variables de entorno.
$env = [
    'ADMIN_INICIAL_USUARIO',
    'ADMIN_INICIAL_EMAIL',
    'ADMIN_INICIAL_PASSWORD'
];

$valores = [];

foreach ($env as $var) {
    $valor = $_ENV[$var] ?? false;

    if ($valor === false || trim($valor) === '') {
        fwrite(
            STDERR,
            "La variable de entorno {$var} no está definida o está vacía.\n"
        );
        exit(1);
    }

    $valores[$var] = $valor;
}

// 3. Inicializar variables de control.
$errorPrincipal = null;
$erroresSecundarios = [];

$bloqueoAdquirido = false;
$administradorCreado = false;

// 4. Ejecutar la inicialización.
try {
    // Crear una única conexión PDO.
    $databaseInicial = new DatabaseConnection();
    $pdo = $databaseInicial->connect();

    $usuarioRepository = new UsuarioRepository($pdo);

    // Adquirir bloqueo para evitar ejecuciones simultáneas.
    $bloqueo = $pdo->query(
        "SELECT GET_LOCK('crear_administrador_inicial', 10)"
    )->fetchColumn();

    if ((int) $bloqueo !== 1) {
        throw new RuntimeException(
            "No se pudo adquirir el bloqueo de inicialización."
        );
    }

    $bloqueoAdquirido = true;

    // Iniciar transacción.
    $pdo->beginTransaction();

    // Comprobar que no existen usuarios.
    $totalUsuarios = $usuarioRepository->contarUsuarios();

    if ($totalUsuarios > 0) {
        throw new RuntimeException(
            "Ya existen usuarios. Inicialización cancelada."
        );
    }

    // Generar el hash de la contraseña inicial.
    $passwordHash = password_hash(
        $valores['ADMIN_INICIAL_PASSWORD'],
        PASSWORD_DEFAULT
    );

    // Construir la entidad con rol Administrador.
    $usuarioInicial = new Usuario(
        nombreUsuario: $valores['ADMIN_INICIAL_USUARIO'],
        email: $valores['ADMIN_INICIAL_EMAIL'],
        passwordHash: $passwordHash,
        rol: Rol::Administrador
    );

    // Guardar mediante el repositorio.
    $usuarioRepository->crear($usuarioInicial);

    // Confirmar la creación.
    $pdo->commit();

    $administradorCreado = true;

} catch (Throwable $e) {

    // Conservar el primer error.
    $errorPrincipal = $e;

    // Deshacer la transacción si sigue activa.
    if (isset($pdo) && $pdo->inTransaction()) {
        try {
            $pdo->rollBack();

        } catch (Throwable $rollbackError) {
            $erroresSecundarios[] = [
                'tipo' => 'rollback',
                'excepcion' => $rollbackError
            ];
        }
    }

} finally {

    // Solo liberar el bloqueo si lo hemos adquirido.
    if ($bloqueoAdquirido) {
        try {
            $resultado = $pdo->query(
                "SELECT RELEASE_LOCK('crear_administrador_inicial')"
            )->fetchColumn();

            if ((int) $resultado !== 1) {
                throw new RuntimeException(
                    "No se pudo confirmar la liberación del bloqueo."
                );
            }

        } catch (Throwable $releaseError) {

            // Si no había error, este será el principal.
            if ($errorPrincipal === null) {
                $errorPrincipal = $releaseError;

            } else {
                // Si ya había uno, guardamos el nuevo como secundario.
                $erroresSecundarios[] = [
                    'tipo' => 'release_lock',
                    'excepcion' => $releaseError
                ];
            }
        }
    }
}

// 5. Comunicar los errores desde CLI.
if ($errorPrincipal !== null || !empty($erroresSecundarios)) {

    fwrite(
        STDERR,
        "Se produjeron errores durante la inicialización.\n"
    );

    if ($errorPrincipal !== null) {
        fwrite(
            STDERR,
            "Error principal: "
            . $errorPrincipal->getMessage()
            . "\n"
        );
    }

    foreach ($erroresSecundarios as $error) {
        fwrite(
            STDERR,
            "Error adicional [{$error['tipo']}]: "
            . $error['excepcion']->getMessage()
            . "\n"
        );
    }

    if ($administradorCreado) {
        fwrite(
            STDERR,
            "ATENCIÓN: El administrador se ha creado, "
            . "pero ocurrió un error posterior.\n"
        );
    }

    exit(1);
}

// 6. Comunicar el éxito.
fwrite(
    STDOUT,
    "Administrador inicial creado correctamente.\n"
);

exit(0);
