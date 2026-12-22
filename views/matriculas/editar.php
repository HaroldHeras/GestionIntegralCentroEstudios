
<?php

use App\models\EstadoMatricula;

$valoresAnteriores = $valoresAnteriores ?? [];

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$estadoActual = $valoresAnteriores['estado']
    ?? $matriculaEditar->getEstado()->value;

$observaciones = $valoresAnteriores['observaciones']
    ?? $matriculaEditar->getObservaciones()
    ?? '';

$estados = EstadoMatricula::cases();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Editar matrícula | CRM Educativo</title>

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

<main class="container py-5" style="max-width: 800px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Editar matrícula</h1>

        <a href="index.php?page=dashboard&amp;tab=matriculas"
           class="btn btn-outline-secondary">
            Volver
        </a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $esc($error_message) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">

            <p class="text-muted">
                Matrícula número
                <strong>
                    #<?= (int) $matriculaEditar->getIdMatricula() ?>
                </strong>
            </p>

            <p>
                <strong>Fecha de matrícula:</strong>
                <?= $matriculaEditar->getFechaMatricula()->format('d/m/Y') ?>
            </p>

            <form method="POST"
                  action="index.php?page=matriculas-editar">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">

                <input type="hidden"
                       name="id_matricula"
                       value="<?= (int) $matriculaEditar->getIdMatricula() ?>">

                <div class="mb-3">
                    <label for="estado" class="form-label">
                        Estado de la matrícula
                    </label>

                    <select class="form-select"
                            id="estado"
                            name="estado"
                            required>

                        <?php foreach ($estados as $estado): ?>
                            <option
                                value="<?= $esc($estado->value) ?>"
                                <?= $estadoActual === $estado->value
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $esc(ucfirst($estado->value)) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="mb-3">
                    <label for="observaciones" class="form-label">
                        Observaciones
                    </label>

                    <textarea
                        class="form-control"
                        id="observaciones"
                        name="observaciones"
                        rows="5"
                    ><?= $esc(is_string($observaciones) ? $observaciones : '') ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=matriculas"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit"
                            class="btn btn-success">
                        Guardar cambios
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

</body>
</html>
