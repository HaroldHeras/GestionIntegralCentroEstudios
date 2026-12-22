
<?php

$valoresAnteriores = $valoresAnteriores ?? [];

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$nota = $valoresAnteriores['nota']
    ?? $calificacionEditar->getNota();

$observaciones = $valoresAnteriores['observaciones']
    ?? $calificacionEditar->getObservaciones()
    ?? '';

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Editar calificación | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<main class="container py-5" style="max-width: 800px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Editar calificación</h1>

        <a href="index.php?page=dashboard&amp;tab=notas"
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
                Calificación número
                <strong>
                    #<?= (int) $calificacionEditar->getIdCalificacion() ?>
                </strong>
            </p>

            <form method="POST"
                  action="index.php?page=calificaciones-editar">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">

                <input type="hidden"
                       name="id_calificacion"
                       value="<?= (int) $calificacionEditar->getIdCalificacion() ?>">

                <div class="mb-3">
                    <label for="nota" class="form-label">
                        Nota
                    </label>

                    <input
                        type="number"
                        class="form-control"
                        id="nota"
                        name="nota"
                        min="0"
                        max="10"
                        step="0.01"
                        value="<?= $esc($nota) ?>"
                        required
                    >
                </div>

                <div class="mb-3">
                    <label for="observaciones" class="form-label">
                        Observaciones
                    </label>

                    <textarea
                        class="form-control"
                        id="observaciones"
                        name="observaciones"
                        maxlength="500"
                        rows="4"
                    ><?= $esc($observaciones) ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=notas"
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
