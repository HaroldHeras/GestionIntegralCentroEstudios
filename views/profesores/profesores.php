
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profesores | CRM Educativo</title>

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
    </div>
</nav>

<main class="container py-5">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Gestión de profesores</h1>

        <a href="index.php?page=profesores-crear"
           class="btn btn-success">
            + Registrar profesor
        </a>
    </div>

    <?php
    $flashSuccess = $_SESSION['flash_success'] ?? null;
    $flashError = $_SESSION['flash_error'] ?? null;
    unset($_SESSION['flash_success'], $_SESSION['flash_error']);
    ?>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success" role="status">
            <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Profesor</th>
                            <th>NIF</th>
                            <th>Email</th>
                            <th>Especialidad</th>
                            <th>Estado</th>
                            <th>Acceso CRM</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($profesores as $profesor): ?>
                            <tr>
                                <td><?= (int) $profesor->getIdProfesor() ?></td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getNombre() . ' ' .
                                        $profesor->getApellidos(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getNif(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getEmail(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $profesor->getEspecialidad(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?php if ($profesor->estaActivo()): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($profesor->getIdUsuario() !== null): ?>
                                        <span class="badge bg-primary">Vinculado</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Sin acceso</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($profesor->getIdUsuario() === null): ?>
                                        <a
                                            href="index.php?page=profesores-acceso&id=<?= (int) $profesor->getIdProfesor() ?>"
                                            class="btn btn-sm btn-primary"
                                        >
                                            Dar acceso
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"> </span>
                                    <?php endif; ?>
                                    <a
                                        href="index.php?page=profesores-editar&id=<?= (int) $profesor->getIdProfesor() ?>"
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

            <?php if (empty($profesores)): ?>
                <p class="text-center text-muted mt-3">
                    Todavía no hay profesores registrados.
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
