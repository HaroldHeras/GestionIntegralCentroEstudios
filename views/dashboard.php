
<?php
$error_message = $_SESSION['flash_error'] ?? null;
$flashSuccess = $_SESSION['flash_success'] ?? null;

unset($_SESSION['flash_error'], $_SESSION['flash_success']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php?page=dashboard">
            CRM Educativo
        </a>

        <form method="POST" action="index.php?page=logout" class="mb-0">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit" class="btn btn-outline-light btn-sm">
                Cerrar sesión
            </button>
        </form>
    </div>
</nav>


<main class="container py-5">

    <h1 class="h3 mb-4">Panel de control</h1>

    <!-- MENSAJES -->
    <?php if ($error_message): ?>
        <div class="alert alert-danger mensaje-temporal" role="alert">
            <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success mensaje-temporal" role="status">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <script>
        setTimeout(() => {
            document.querySelectorAll('.mensaje-temporal').forEach(
                mensaje => mensaje.remove()
            );
        }, 5000);
    </script>

    <!-- BIENVENIDA: SIEMPRE VISIBLE -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Bienvenido al CRM</h2>

            <p class="mb-1">
                Usuario:
                <strong>
                    <?= htmlspecialchars(
                        $usuario->getNombreUsuario(),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>
            </p>

            <p class="mb-0">
                Rol:
                <span class="badge bg-primary">
                    <?= htmlspecialchars(
                        ucfirst($usuario->getRol()->value),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>
            </p>
        </div>
    </div>

    

    <!-- BARRA DE PESTAÑAS -->
    
    
    <?php
    $pestanas = $esAdministrador
        ? [
            'usuarios' => 'Usuarios',
            'profesores' => 'Profesores',
            'alumnos' => 'Alumnos',
            'cursos' => 'Cursos',
            'asignaturas' => 'Asignaturas',
            'matriculas' => 'Matrículas',
            'evaluaciones' => 'Evaluaciones',
            'notas' => 'Notas'
        ]
        : [
            'perfil' => 'Mi perfil',
            'notas' => 'Notas'
        ];
    ?>

    <ul class="nav nav-tabs mb-4 flex-wrap">

        <?php foreach ($pestanas as $clave => $nombre): ?>

            <li class="nav-item">
                <a
                    class="nav-link <?= $tab === $clave ? 'active' : '' ?>"
                    href="index.php?page=dashboard&amp;tab=<?= $clave ?>"
                >
                    <?= htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>

        <?php endforeach; ?>

    </ul>



    <!-- CONTENIDO DE LAS PESTAÑAS -->

    
<?php if ($tab === 'perfil'): ?>

    <h2 class="h4 mb-4">Mi perfil</h2>

    <div class="row">
        <div class="col-12 col-lg-8">
            <?php require __DIR__
                . '/usuarios/_formulario_perfil.php'; ?>
        </div>
    </div>

<?php else: ?>

    <?php
        $secciones = [
            'usuarios' => ['Usuarios', 'usuarios-crear', 'Crear usuario'],
            'profesores' => ['Profesores', 'profesores-crear', 'Registrar profesor'],
            'alumnos' => ['Alumnos', 'alumnos-crear', 'Registrar alumno'],
            'cursos' => ['Cursos', 'cursos-crear', 'Crear curso'],
            'asignaturas' => ['Asignaturas', 'asignaturas-crear', 'Crear asignatura'],
            'matriculas' => ['Matrículas', 'matriculas-crear', 'Nueva matrícula'],
            'evaluaciones' => ['Evaluaciones', 'evaluaciones-crear', 'Nueva evaluación'],
            'notas' => ['Calificaciones', 'calificaciones-crear', 'Nueva calificación']
        ];

        [$titulo, $rutaCrear, $textoBoton] = $secciones[$tab];
        ?>

        <div class="d-flex justify-content-between
                    align-items-center mb-4 gap-3">

            <h2 class="h4 mb-0">
                <?= htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <a
                href="index.php?page=<?= $rutaCrear ?>"
                class="btn btn-success"
            >
                + <?= htmlspecialchars($textoBoton, ENT_QUOTES, 'UTF-8') ?>
            </a>
        </div>

        <?php
        switch ($tab) {
            case 'usuarios':
                require __DIR__ . '/usuarios/_tabla.php';
                break;

            case 'profesores':
                require __DIR__ . '/profesores/_tabla.php';
                break;

            case 'alumnos':
                require __DIR__ . '/alumnos/_tabla.php';
                break;

            case 'cursos':
                require __DIR__ . '/cursos/_tabla.php';
                break;

            case 'asignaturas':
                require __DIR__ . '/asignaturas/_tabla.php';
                break;

            case 'matriculas':
                require __DIR__ . '/matriculas/_tabla.php';
                break;

            case 'evaluaciones':
                require __DIR__ . '/evaluaciones/_tabla.php';
                break;

            case 'notas':
                require __DIR__ . '/calificaciones/_tabla.php';
                break;
        }
    ?>

    <?php endif; ?>


</main>


</body>
</html>
