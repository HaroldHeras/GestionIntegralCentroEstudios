
<?php
$valoresAnteriores = $valoresAnteriores ?? [];
$esEdicion = isset($asignaturaEditar);

$datosActuales = [];

if ($esEdicion) {
    $datosActuales = [
        'codigo' => $asignaturaEditar->getCodigo(),
        'nombre' => $asignaturaEditar->getNombre(),
        'descripcion' => $asignaturaEditar->getDescripcion(),
        'horas_semanales' => $asignaturaEditar->getHorasSemanales()
    ];
}

$valor = static function (string $campo) use (
    $valoresAnteriores,
    $datosActuales
): string {
    return htmlspecialchars(
        (string) ($valoresAnteriores[$campo]
            ?? $datosActuales[$campo]
            ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
};

$activa = $valoresAnteriores['activa']
    ?? ($esEdicion ? $asignaturaEditar->estaActiva() : true);

$titulo = $esEdicion ? 'Editar asignatura' : 'Crear asignatura';
$rutaFormulario = $esEdicion ? 'asignaturas-editar' : 'asignaturas-crear';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $titulo ?> | CRM Educativo</title>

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

<main class="container py-5" style="max-width: 800px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= $titulo ?></h1>
        <a href="index.php?page=dashboard&amp;tab=asignaturas"
           class="btn btn-outline-secondary">
            Volver
        </a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">

            <form method="POST"
                  action="index.php?page=<?= $rutaFormulario ?>">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <?php if ($esEdicion): ?>
                    <input type="hidden" name="id_asignatura"
                        value="<?= (int) $asignaturaEditar->getIdAsignatura() ?>">
                <?php endif; ?>

                <div class="mb-3">
                    <label for="codigo" class="form-label">Código</label>
                    <input type="text" class="form-control"
                           id="codigo" name="codigo"
                           maxlength="20" required
                           value="<?= $valor('codigo') ?>">
                </div>

                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control"
                           id="nombre" name="nombre"
                           maxlength="120" required
                           value="<?= $valor('nombre') ?>">
                </div>

                <div class="mb-3">
                    <label for="descripcion" class="form-label">
                        Descripción (opcional)
                    </label>
                    <textarea class="form-control" id="descripcion"
                              name="descripcion" rows="3"><?= $valor('descripcion') ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="horas_semanales" class="form-label">
                        Horas semanales
                    </label>
                    <input type="number" class="form-control"
                           id="horas_semanales" name="horas_semanales"
                           min="1" max="127" required
                           value="<?= $valor('horas_semanales') ?>">
                </div>

                <?php if ($esEdicion): ?>
                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox"
                               role="switch" id="activa" name="activa"
                               value="1" <?= $activa ? 'checked' : '' ?>>

                        <label class="form-check-label" for="activa">
                            Asignatura activa
                        </label>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=asignaturas"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-success">
                        <?= $esEdicion ? 'Guardar cambios' : 'Crear asignatura' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

</body>
</html>
