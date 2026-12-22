
<?php
$valoresAnteriores = $valoresAnteriores ?? [];

$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');

$valor = static fn(string $campo): string =>
    $esc(is_scalar($valoresAnteriores[$campo] ?? null)
        ? $valoresAnteriores[$campo]
        : '');

$fechaMatricula = $valor('fecha_matricula');

if ($fechaMatricula === '') {
    $fechaMatricula = date('Y-m-d');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Nueva matrícula | CRM Educativo</title>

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
        <h1 class="h3 mb-0">Nueva matrícula</h1>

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

            <form method="POST"
                  action="index.php?page=matriculas-crear">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>">

                <div class="mb-3">
                    <label for="id_alumno" class="form-label">
                        Alumno
                    </label>

                    <select class="form-select"
                            id="id_alumno"
                            name="id_alumno"
                            required>

                        <option value="">Selecciona un alumno...</option>

                        <?php foreach ($alumnos as $alumno): ?>
                            <option
                                value="<?= (int) $alumno->getIdAlumno() ?>"
                                <?= $valor('id_alumno') === (string) $alumno->getIdAlumno()
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $esc(
                                    $alumno->getNombre() . ' ' .
                                    $alumno->getApellidos() . ' - ' .
                                    $alumno->getNie()
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="id_curso" class="form-label">
                        Curso
                    </label>

                    <select class="form-select"
                            id="id_curso"
                            name="id_curso"
                            required>

                        <option value="">Selecciona un curso...</option>

                        <?php foreach ($cursos as $curso): ?>
                            <option
                                value="<?= (int) $curso->getIdCurso() ?>"
                                <?= $valor('id_curso') === (string) $curso->getIdCurso()
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= $esc(
                                    $curso->getNombre() . ' - ' .
                                    $curso->getGrupo() . ' (' .
                                    $curso->getAnioAcademico() . ')'
                                ) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="fecha_matricula" class="form-label">
                        Fecha de matrícula
                    </label>

                    <input type="date"
                           class="form-control"
                           id="fecha_matricula"
                           name="fecha_matricula"
                           value="<?= $fechaMatricula ?>"
                           required>
                </div>

                <div class="mb-3">
                    <label for="observaciones" class="form-label">
                        Observaciones (opcional)
                    </label>

                    <textarea
                        class="form-control"
                        id="observaciones"
                        name="observaciones"
                        rows="4"
                    ><?= $valor('observaciones') ?></textarea>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=matriculas"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit"
                            class="btn btn-success"
                            <?= empty($alumnos) || empty($cursos)
                                ? 'disabled'
                                : '' ?>>
                        Registrar matrícula
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

</body>
</html>
