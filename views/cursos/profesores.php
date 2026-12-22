
<?php
$esc = static fn($valor): string =>
    htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Asignaciones docentes | CRM Educativo</title>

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
        <h1 class="h3 mb-0">Asignaciones docentes</h1>

        <a href="index.php?page=dashboard&amp;tab=cursos"
           class="btn btn-outline-secondary">
            Volver a cursos
        </a>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="alert alert-danger" role="alert">
            <?= $esc($error_message) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($success_message)): ?>
        <div class="alert alert-success" role="status">
            <?= $esc($success_message) ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-4">
        <div class="card-body p-4">

            <h2 class="h5 mb-3">Asignar profesor</h2>

            <form
                method="POST"
                action="index.php?page=cursos-profesores&id=<?= (int) $idCurso ?>"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $esc($_SESSION['csrf_token'] ?? '') ?>"
                >

                <div class="row g-3">

                    <div class="col-md-6">
                        <label for="id_profesor" class="form-label">
                            Profesor
                        </label>

                        <select
                            class="form-select"
                            id="id_profesor"
                            name="id_profesor"
                            required
                        >
                            <option value="">Selecciona un profesor...</option>

                            <?php foreach ($profesores as $profesor): ?>
                                <option value="<?= (int) $profesor->getIdProfesor() ?>">
                                    <?= $esc(
                                        $profesor->getNombre() . ' ' .
                                        $profesor->getApellidos()
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="id_asignatura" class="form-label">
                            Asignatura
                        </label>

                        <select
                            class="form-select"
                            id="id_asignatura"
                            name="id_asignatura"
                            required
                        >
                            <option value="">Selecciona una asignatura...</option>

                            <?php foreach ($asignaturas as $asignatura): ?>
                                <option value="<?= (int) $asignatura->getIdAsignatura() ?>">
                                    <?= $esc($asignatura->getNombre()) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="mt-4">
                    <button
                        type="submit"
                        class="btn btn-success"
                        <?= empty($profesores) || empty($asignaturas)
                            ? 'disabled'
                            : '' ?>
                    >
                        Guardar asignación
                    </button>
                </div>

            </form>

        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">

            <h2 class="h5 mb-3">Profesores asignados</h2>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">

                    <thead class="table-dark">
                        <tr>
                            <th>Asignatura</th>
                            <th>Profesor</th>
                            <th>Fecha de asignación</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($asignaciones as $asignacion): ?>
                            <tr>
                                <td>
                                    <?= $esc($asignacion['nombre_asignatura']) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        $asignacion['nombre_profesor'] . ' ' .
                                        $asignacion['apellidos_profesor']
                                    ) ?>
                                </td>

                                <td>
                                    <?= $esc(
                                        date(
                                            'd/m/Y',
                                            strtotime($asignacion['fecha_asignacion'])
                                        )
                                    ) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                </table>
            </div>

            <?php if (empty($asignaciones)): ?>
                <p class="text-muted text-center">
                    Este curso todavía no tiene profesores asignados.
                </p>
            <?php endif; ?>

        </div>
    </div>

</main>

</body>
</html>
