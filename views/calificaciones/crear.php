
<?php

$valoresAnteriores = $valoresAnteriores ?? [];

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$valor = static function (string $campo) use (
    $valoresAnteriores,
    $esc
): string {
    $dato = $valoresAnteriores[$campo] ?? '';

    return $esc(is_scalar($dato) ? $dato : '');
};

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nueva calificación | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<main class="container py-5" style="max-width: 850px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Nueva calificación</h1>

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

            <form method="POST"
                  action="index.php?page=calificaciones-crear">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">

                <div class="mb-3">
                    <label class="form-label" for="id_matricula">
                        Alumno y curso
                    </label>

                    <select class="form-select"
                            id="id_matricula"
                            name="id_matricula"
                            required>

                        <option value="">Selecciona una matrícula...</option>

                        <?php foreach ($matriculas as $matricula): ?>
                            <option
                                value="<?= (int) $matricula['id_matricula'] ?>"
                                data-curso="<?= (int) $matricula['id_curso'] ?>"
                                data-anio="<?= $esc($matricula['anio_academico']) ?>"
                                <?= $valor('id_matricula') ===
                                    (string) $matricula['id_matricula']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $esc(
                                    $matricula['alumno_nombre'] . ' ' .
                                    $matricula['alumno_apellidos'] . ' — ' .
                                    $matricula['curso_nombre'] . ' ' .
                                    $matricula['grupo'] . ' (' .
                                    $matricula['anio_academico'] . ')'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="id_asignacion">
                        Asignatura y profesor responsable
                    </label>

                    <select class="form-select"
                            id="id_asignacion"
                            name="id_asignacion"
                            required>

                        <option value="">Selecciona una asignación...</option>

                        <?php foreach ($asignaciones as $asignacion): ?>
                            <?php
                            $claveAsignacion =
                                $asignacion['id_asignatura'] . ':' .
                                $asignacion['id_profesor'];
                            ?>

                            <option
                                value="<?= $esc($claveAsignacion) ?>"
                                data-curso="<?= (int) $asignacion['id_curso'] ?>"
                                <?= $valor('id_asignacion') === $claveAsignacion
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $esc(
                                    $asignacion['asignatura_nombre'] . ' — ' .
                                    $asignacion['profesor_nombre'] . ' ' .
                                    $asignacion['profesor_apellidos']
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="id_evaluacion">
                        Evaluación
                    </label>

                    <select class="form-select"
                            id="id_evaluacion"
                            name="id_evaluacion"
                            required>

                        <option value="">Selecciona una evaluación...</option>

                        <?php foreach ($evaluaciones as $evaluacion): ?>
                            <option
                                value="<?= (int) $evaluacion['id_evaluacion'] ?>"
                                data-anio="<?= $esc($evaluacion['anio_academico']) ?>"
                                <?= $valor('id_evaluacion') ===
                                    (string) $evaluacion['id_evaluacion']
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $esc(
                                    $evaluacion['nombre'] . ' (' .
                                    $evaluacion['anio_academico'] . ')'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="nota">
                        Nota
                    </label>

                    <input type="number"
                           class="form-control"
                           id="nota"
                           name="nota"
                           min="0"
                           max="10"
                           step="0.01"
                           value="<?= $valor('nota') ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="observaciones">
                        Observaciones
                    </label>

                    <textarea
                        class="form-control"
                        id="observaciones"
                        name="observaciones"
                        maxlength="500"
                        rows="3"
                    ><?= $valor('observaciones') ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=notas"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit"
                            class="btn btn-success">
                        Registrar calificación
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

<script>
const matriculaSelect = document.getElementById('id_matricula');
const asignacionSelect = document.getElementById('id_asignacion');
const evaluacionSelect = document.getElementById('id_evaluacion');

function filtrarOpciones(select, atributo, valorEsperado) {
    for (const opcion of select.options) {
        if (opcion.value === '') {
            continue;
        }

        const disponible =
            valorEsperado !== '' &&
            opcion.dataset[atributo] === valorEsperado;

        opcion.hidden = !disponible;
        opcion.disabled = !disponible;

        if (!disponible && opcion.selected) {
            select.value = '';
        }
    }
}

function actualizarOpciones() {
    const matricula = matriculaSelect.selectedOptions[0];

    const idCurso = matricula?.dataset.curso ?? '';
    const anio = matricula?.dataset.anio ?? '';

    filtrarOpciones(asignacionSelect, 'curso', idCurso);
    filtrarOpciones(evaluacionSelect, 'anio', anio);
}

matriculaSelect.addEventListener('change', actualizarOpciones);
actualizarOpciones();
</script>

</body>
</html>
