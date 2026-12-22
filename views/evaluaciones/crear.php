
<?php
$valoresAnteriores = $valoresAnteriores ?? [];
$esEdicion = isset($evaluacionEditar);

$datosActuales = [];

if ($esEdicion) {
    $datosActuales = [
        'nombre' => $evaluacionEditar->getNombre(),
        'anio_academico' => $evaluacionEditar->getAnioAcademico(),
        'fecha_inicio' => $evaluacionEditar->getFechaInicio()->format('Y-m-d'),
        'fecha_fin' => $evaluacionEditar->getFechaFin()->format('Y-m-d'),
        'porcentaje' => $evaluacionEditar->getPorcentaje()
    ];
}

$valor = static function (string $campo) use (
    $valoresAnteriores,
    $datosActuales
): string {
    $dato = $valoresAnteriores[$campo]
        ?? $datosActuales[$campo]
        ?? '';

    return htmlspecialchars(
        is_scalar($dato) ? (string) $dato : '',
        ENT_QUOTES,
        'UTF-8'
    );
};

$titulo = $esEdicion ? 'Editar evaluación' : 'Crear evaluación';
$rutaFormulario = $esEdicion
    ? 'evaluaciones-editar'
    : 'evaluaciones-crear';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= $titulo ?> | CRM Educativo</title>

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

<main class="container py-5" style="max-width: 850px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= $titulo ?></h1>

        <a href="index.php?page=dashboard&amp;tab=evaluaciones"
           class="btn btn-outline-secondary">
            Volver
        </a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars(
                $error_message,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">

            <form method="POST"
                  action="index.php?page=<?= $rutaFormulario ?>">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $_SESSION['csrf_token'] ?? '',
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">

                <?php if ($esEdicion): ?>
                    <input type="hidden"
                           name="id_evaluacion"
                           value="<?= (int) $evaluacionEditar->getIdEvaluacion() ?>">
                <?php endif; ?>

                <div class="row g-3">

                    <div class="col-md-12">
                        <label for="nombre" class="form-label">
                            Nombre de la evaluación
                        </label>

                        <input type="text"
                               class="form-control"
                               id="nombre"
                               name="nombre"
                               maxlength="60"
                               placeholder="Ej: Primera Evaluación"
                               value="<?= $valor('nombre') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="anio_academico" class="form-label">
                            Año académico
                        </label>

                        <input type="text"
                               class="form-control"
                               id="anio_academico"
                               name="anio_academico"
                               maxlength="9"
                               placeholder="2026-2027"
                               value="<?= $valor('anio_academico') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="porcentaje" class="form-label">
                            Porcentaje (opcional)
                        </label>

                        <div class="input-group">
                            <input type="number"
                                   class="form-control"
                                   id="porcentaje"
                                   name="porcentaje"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="<?= $valor('porcentaje') ?>">

                            <span class="input-group-text">%</span>
                        </div>

                        <div class="form-text">
                            Peso de esta evaluación en la nota final.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="fecha_inicio" class="form-label">
                            Fecha de inicio
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fecha_inicio"
                               name="fecha_inicio"
                               value="<?= $valor('fecha_inicio') ?>"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="fecha_fin" class="form-label">
                            Fecha de finalización
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fecha_fin"
                               name="fecha_fin"
                               value="<?= $valor('fecha_fin') ?>"
                               required>
                    </div>

                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="index.php?page=dashboard&amp;tab=evaluaciones"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit"
                            class="btn btn-success">
                        <?= $esEdicion
                            ? 'Guardar cambios'
                            : 'Crear evaluación' ?>
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>
</body>
</html>
