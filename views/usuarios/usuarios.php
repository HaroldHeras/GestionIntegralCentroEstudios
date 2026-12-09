
<?php
$success_message = $_SESSION['flash_success'] ?? null;
$error_message = $_SESSION['flash_error'] ?? null;

unset($_SESSION['flash_success'], $_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Gestión de usuarios | CRM Educativo</title>

    <!-- Bootstrap 5 -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<main class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Gestión de usuarios</h1>

        <a
            href="index.php?page=usuarios-crear"
            class="btn btn-success"
        >
            + Crear usuario
        </a>
    </div>

    <!-- Mensajes -->
    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success" role="status">
            <?= htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Tabla -->
    <div class="card shadow-sm">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($usuarios as $usuarioListado): ?>
                            <tr>
                                <td>
                                    <?= $usuarioListado->getIdUsuario() ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $usuarioListado->getNombreUsuario(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $usuarioListado->getEmail(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($usuarioListado->getRol()->value),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?php if ($usuarioListado->estaActivo()): ?>
                                        <span class="badge bg-success">
                                            Activo
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">
                                            Inactivo
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=usuarios-editar&id=<?= $usuarioListado->getIdUsuario() ?>"
                                        class="btn btn-sm btn-primary"
                                    >
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

            <?php if (empty($usuarios)): ?>
                <p class="text-center text-muted mt-3">
                    No hay usuarios registrados.
                </p>
            <?php endif; ?>

        </div>
    </div>

    <div class="mt-4">
        <a href="index.php?page=dashboard" class="btn btn-outline-secondary">
            Volver al dashboard
        </a>
    </div>

</main>

</body>
</html>
