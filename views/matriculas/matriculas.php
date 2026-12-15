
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
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Matrículas | CRM Educativo</title>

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

    <div class="d-flex justify-content-between align-items-center mb-4 gap-3">
        <h1 class="h3 mb-0">Gestión de matrículas</h1>

        <a href="index.php?page=matriculas-crear"
           class="btn btn-success">
            + Nueva matrícula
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
                            <th>Alumno</th>
                            <th>Curso</th>
                            <th>Año académico</th>
                            <th>Fecha matrícula</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($matriculas as $matricula): ?>

                            <?php
                            $estado = $matricula['estado'];

                            $claseEstado = match ($estado) {
                                'activa' => 'bg-success',
                                'baja' => 'bg-danger',
                                'finalizada' => 'bg-secondary',
                                default => 'bg-secondary'
                            };
                            ?>

                            <tr>
                                <td>
                                    <?= $esc(
                                        $matricula['nombre_alumno'] . ' ' .
                                        $matricula['apellidos_alumno']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        $matricula['nombre_curso'] . ' - ' .
                                        $matricula['grupo']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc($matricula['anio_academico']) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        date(
                                            'd/m/Y',
                                            strtotime($matricula['fecha_matricula'])
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <span class="badge <?= $claseEstado ?>">
                                        <?= $esc(ucfirst($estado)) ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=matriculas-editar&id=<?= (int) $matricula['id_matricula'] ?>"
                                        class="btn btn-sm btn-primary">
                                        Editar
                                    </a>
                                </td>
                            </tr>

                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (empty($matriculas)): ?>
                <p class="text-center text-muted mt-3">
                    Todavía no hay matrículas registradas.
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
