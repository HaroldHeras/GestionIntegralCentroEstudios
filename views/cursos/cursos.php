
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
    <title>Cursos | CRM Educativo</title>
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
        <h1 class="h3 mb-0">Gestión de cursos</h1>
        <a href="index.php?page=cursos-crear" class="btn btn-success">
            + Crear curso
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
                            <th>Nivel / Grupo</th>
                            <th>Año académico</th>
                            <th>Turno</th>
                            <th>Fechas</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cursos as $curso): ?>
                            <tr>
                                <td><?= $esc($curso->getCodigo()) ?></td>
                                <td><?= $esc($curso->getNombre()) ?></td>
                                <td>
                                    <?= $esc($curso->getNivel()) ?>
                                    /
                                    <?= $esc($curso->getGrupo()) ?>
                                </td>
                                <td><?= $esc($curso->getAnioAcademico()) ?></td>
                                <td><?= $esc(ucfirst($curso->getTurno())) ?></td>
                                <td>
                                    <?= $curso->getFechaInicio()->format('d/m/Y') ?>
                                    -
                                    <?= $curso->getFechaFin()->format('d/m/Y') ?>
                                </td>
                                <td>
                                    <?php if ($curso->estaActivo()): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a
                                        href="index.php?page=cursos-editar&id=<?= (int) $curso->getIdCurso() ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                    <a
                                        href="index.php?page=cursos-profesores&id=<?= (int) $curso->getIdCurso() ?>"
                                        class="btn btn-sm btn-outline-primary"
                                    >
                                        Gestionar profesores
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($cursos)): ?>
                <p class="text-center text-muted mt-3">
                    No hay cursos registrados.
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
