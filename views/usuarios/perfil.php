

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Mi perfil | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

    <!-- BARRA DE NAVEGACIÓN -->
    <nav class="navbar navbar-dark bg-dark">
        <div class="container">
            <a
                class="navbar-brand"
                href="index.php?page=dashboard&tab=perfil"
            >
                CRM Educativo
            </a>
        </div>
    </nav>

    <main class="container py-5">

        <!-- ENCABEZADO -->
        <div class="d-flex justify-content-between
                    align-items-center mb-4">

            <h1 class="h3 mb-0">Mi perfil</h1>

            <a
                href="index.php?page=dashboard&amp;tab=perfil"
                class="btn btn-outline-secondary"
            >
                Volver al dashboard
            </a>
        </div>

        <!-- MENSAJE DE ERROR -->
        <?php if (!empty($error_message)): ?>

            <div class="alert alert-danger" role="alert">
                <?= htmlspecialchars(
                    $error_message,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        <?php endif; ?>

        <!-- MENSAJE DE ÉXITO -->
        <?php if (!empty($success_message)): ?>

            <div class="alert alert-success" role="status">
                <?= htmlspecialchars(
                    $success_message,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

        <?php endif; ?>

        <!-- FORMULARIO REUTILIZABLE -->
        <div class="row">
            <div class="col-12 col-lg-8">

                <?php
                    require __DIR__
                        . '/_formulario_perfil.php';
                ?>

            </div>
        </div>

    </main>

</body>
</html>
