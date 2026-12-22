
<?php
$valoresAnteriores = $valoresAnteriores ?? [];
$esEdicion = isset($cursoEditar);

$datosActuales = [];

if ($esEdicion) {
    $datosActuales = [
        'codigo' => $cursoEditar->getCodigo(),
        'nombre' => $cursoEditar->getNombre(),
        'nivel' => $cursoEditar->getNivel(),
        'grupo' => $cursoEditar->getGrupo(),
        'anio_academico' => $cursoEditar->getAnioAcademico(),
        'aula' => $cursoEditar->getAula(),
        'turno' => $cursoEditar->getTurno(),
        'fecha_inicio' => $cursoEditar->getFechaInicio()->format('Y-m-d'),
        'fecha_fin' => $cursoEditar->getFechaFin()->format('Y-m-d')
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

$activo = $valoresAnteriores['activo']
    ?? ($esEdicion ? $cursoEditar->estaActivo() : true);

$titulo = $esEdicion ? 'Editar curso' : 'Crear curso';
$rutaFormulario = $esEdicion ? 'cursos-editar' : 'cursos-crear';

$campos = [
    'codigo' => ['Código', 20],
    'nombre' => ['Nombre', 120],
    'nivel' => ['Nivel', 50],
    'grupo' => ['Grupo', 10],
    'anio_academico' => ['Año académico', 9]
];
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

<main class="container py-5" style="max-width: 850px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><?= $titulo ?></h1>
        <a href="index.php?page=dashboard&amp;tab=cursos" class="btn btn-outline-secondary">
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

            <form method="POST" action="index.php?page=<?= $rutaFormulario ?>">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <?php if ($esEdicion): ?>
                    <input type="hidden" name="id_curso"
                        value="<?= (int) $cursoEditar->getIdCurso() ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <?php foreach ($campos as $campo => [$etiqueta, $maximo]): ?>
                        <div class="col-md-6">
                            <label for="<?= $campo ?>" class="form-label">
                                <?= $etiqueta ?>
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="<?= $campo ?>"
                                name="<?= $campo ?>"
                                maxlength="<?= $maximo ?>"
                                <?= $campo === 'anio_academico'
                                    ? 'placeholder="2026-2027"'
                                    : '' ?>
                                required
                                value="<?= $valor($campo) ?>"
                            >
                        </div>
                    <?php endforeach; ?>

                    <div class="col-md-6">
                        <label for="aula" class="form-label">Aula (opcional)</label>
                        <input type="text" class="form-control"
                               id="aula" name="aula" maxlength="30"
                               value="<?= $valor('aula') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="turno" class="form-label">Turno</label>
                        <select class="form-select" id="turno" name="turno" required>
                            <option value="">Selecciona un turno...</option>
                            <?php foreach (['mañana', 'tarde', 'noche'] as $turno): ?>
                                <option
                                    value="<?= $turno ?>"
                                    <?= (
                                        ($valoresAnteriores['turno']
                                            ?? $datosActuales['turno']
                                            ?? '') === $turno
                                    ) ? 'selected' : '' ?>
                                >
                                    <?= ucfirst($turno) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="fecha_inicio" class="form-label">
                            Fecha de inicio
                        </label>
                        <input type="date" class="form-control"
                               id="fecha_inicio" name="fecha_inicio" required
                               value="<?= $valor('fecha_inicio') ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="fecha_fin" class="form-label">
                            Fecha de fin
                        </label>
                        <input type="date" class="form-control"
                               id="fecha_fin" name="fecha_fin" required
                               value="<?= $valor('fecha_fin') ?>">
                    </div>
                </div>

                <?php if ($esEdicion): ?>
                    <hr class="my-4">

                    <div class="form-check form-switch">
                        <input class="form-check-input"
                               type="checkbox" role="switch"
                               id="activo" name="activo" value="1"
                               <?= $activo ? 'checked' : '' ?>>

                        <label for="activo" class="form-check-label">
                            Curso activo
                        </label>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="index.php?page=dashboard&amp;tab=cursos"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-success">
                        <?= $esEdicion ? 'Guardar cambios' : 'Crear curso' ?>
                    </button>
                </div>

            </form>
        </div>
    </div>
</main>

</body>
</html>
