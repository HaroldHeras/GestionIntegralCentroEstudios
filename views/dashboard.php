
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
            document.querySelectorAll('.mensaje-temporal').forEach(mensaje => {
                mensaje.remove();
            });
        }, 5000);
    </script>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h2 class="h5">Bienvenido al CRM</h2>

            <p class="mb-1">
                Usuario:
                <strong>
                    <?= htmlspecialchars($usuario->getNombreUsuario(), ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </p>

            <p class="mb-0">
                Rol:
                <span class="badge bg-primary">
                    <?= htmlspecialchars(ucfirst($usuario->getRol()->value), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </p>
        </div>
    </div>

    <?php if ($usuario->getRol() === \App\models\Rol::Administrador): ?>

        <div class="row g-4">

            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body">
                        <h2 class="h5">Usuarios</h2>
                        <p class="text-muted">
                            Gestiona usuarios, roles y estados.
                        </p>

                        <a
                            href="index.php?page=usuarios"
                            class="btn btn-primary"
                        >
                            Gestionar usuarios
                        </a>
                    </div>
                </div>
            </div>

        </div>
        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Profesores</h2>

                    <p class="text-muted">
                        Gestiona profesores y sus cuentas de acceso.
                    </p>

                    <a href="index.php?page=profesores"
                    class="btn btn-primary">
                        Gestionar profesores
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Alumnos</h2>

                    <p class="text-muted">
                        Gestiona alumnos, datos personales y tutores.
                    </p>

                    <a href="index.php?page=alumnos"
                    class="btn btn-primary">
                        Gestionar alumnos
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Cursos</h2>
                    <p class="text-muted">
                        Gestiona cursos, grupos y años académicos.
                    </p>
                    <a href="index.php?page=cursos" class="btn btn-primary">
                        Gestionar cursos
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Asignaturas</h2>
                    <p class="text-muted">
                        Gestiona asignaturas y horas semanales.
                    </p>
                    <a href="index.php?page=asignaturas" class="btn btn-primary">
                        Gestionar asignaturas
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Matrículas</h2>

                    <p class="text-muted">
                        Matricula alumnos en cursos y gestiona
                        sus estados.
                    </p>

                    <a href="index.php?page=matriculas"
                    class="btn btn-primary">
                        Gestionar matrículas
                    </a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h5">Evaluaciones</h2>

                    <p class="text-muted">
                        Gestiona las evaluaciones, fechas
                        y porcentajes de cada año académico.
                    </p>

                    <a href="index.php?page=evaluaciones"
                    class="btn btn-primary">
                        Gestionar evaluaciones
                    </a>
                </div>
            </div>
        </div>

    <?php else: ?>

        <div class="alert alert-info">
            Has iniciado sesión como profesor.
        </div>

    <?php endif; ?>

    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5">Calificaciones</h2>

                <p class="text-muted">
                    Consulta, registra y modifica las
                    calificaciones académicas.
                </p>

                <a href="index.php?page=calificaciones"
                class="btn btn-primary">
                    Gestionar calificaciones
                </a>
            </div>
        </div>
    </div>

    

</main>

</body>
</html>
