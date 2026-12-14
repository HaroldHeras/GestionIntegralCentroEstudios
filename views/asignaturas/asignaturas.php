
<?php
$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asignaturas | CRM Educativo</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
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
        <h1 class="h3 mb-0">Gestión de asignaturas</h1>
        <a href="index.php?page=asignaturas-crear" class="btn btn-success">
            + Crear asignatura
        </a>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success" role="status">
            <?= $esc($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-danger" role="alert">
            <?= $esc($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Horas semanales</th>
                            <th>Descripción</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($asignaturas as $asignatura): ?>
                            <tr>
                                <td><?= $esc($asignatura->getCodigo()) ?></td>
                                <td><?= $esc($asignatura->getNombre()) ?></td>
                                <td><?= (int) $asignatura->getHorasSemanales() ?></td>
                                <td><?= $esc($asignatura->getDescripcion() ?? '—') ?></td>
                                <td>
                                    <?php if ($asignatura->estaActiva()): ?>
                                        <span class="badge bg-success">Activa</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a
                                        href="index.php?page=asignaturas-editar&id=<?= (int) $asignatura->getIdAsignatura() ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($asignaturas)): ?>
                <p class="text-center text-muted mt-3">
                    No hay asignaturas registradas.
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
