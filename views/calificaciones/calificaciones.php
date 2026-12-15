
<?php

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$flashSuccess = $_SESSION['flash_success'] ?? null;
$flashError = $_SESSION['flash_error'] ?? null;

unset($_SESSION['flash_success'], $_SESSION['flash_error']);

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Calificaciones | CRM Educativo</title>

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
        <h1 class="h3 mb-0">Calificaciones</h1>

        <a href="index.php?page=calificaciones-crear"
           class="btn btn-success">
            + Nueva calificación
        </a>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success">
            <?= $esc($flashSuccess) ?>
        </div>
    <?php endif; ?>

    <?php if ($flashError): ?>
        <div class="alert alert-danger">
            <?= $esc($flashError) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">

                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>Alumno</th>
                            <th>Curso</th>
                            <th>Asignatura</th>
                            <th>Evaluación</th>
                            <th>Nota</th>
                            <th>Profesor</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($calificaciones as $calificacion): ?>
                            <?php
                            $nota = (float) $calificacion['nota'];
                            $claseNota = $nota >= 5
                                ? 'text-success'
                                : 'text-danger';
                            ?>

                            <tr>
                                <td>
                                    <?= $esc(
                                        $calificacion['alumno_nombre'] . ' ' .
                                        $calificacion['alumno_apellidos']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        $calificacion['curso_nombre'] . ' ' .
                                        $calificacion['grupo'] . ' (' .
                                        $calificacion['anio_academico'] . ')'
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc($calificacion['asignatura_nombre']) ?>
                                </td>

                                <td>
                                    <?= $esc($calificacion['evaluacion_nombre']) ?>
                                </td>

                                <td>
                                    <strong class="<?= $claseNota ?>">
                                        <?= $esc($calificacion['nota']) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= $esc(
                                        $calificacion['profesor_nombre'] . ' ' .
                                        $calificacion['profesor_apellidos']
                                    ) ?>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=calificaciones-editar&id=<?= (int) $calificacion['id_calificacion'] ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </div>

            <?php if (empty($calificaciones)): ?>
                <p class="text-center text-muted mt-3">
                    No hay calificaciones disponibles.
                </p>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-4">
        <a href="index.php?page=dashboard"
           class="btn btn-outline-secondary">
            Volver al dashboard
        </a>
    </div>

</main>
</body>
</html>
