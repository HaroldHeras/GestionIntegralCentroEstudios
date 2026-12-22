<?php
$valoresAnteriores = $valoresAnteriores ?? [];

$campos = [
    'nif' => ['NIF', 15],
    'nombre' => ['Nombre', 80],
    'apellidos' => ['Apellidos', 120],
    'telefono' => ['Teléfono', 20],
    'email' => ['Email', 150],
    'direccion' => ['Dirección', 255],
    'especialidad' => ['Especialidad', 120]
];

$datosActuales = [
    'nif' => $profesorEditar->getNif(),
    'nombre' => $profesorEditar->getNombre(),
    'apellidos' => $profesorEditar->getApellidos(),
    'telefono' => $profesorEditar->getTelefono(),
    'email' => $profesorEditar->getEmail(),
    'direccion' => $profesorEditar->getDireccion(),
    'especialidad' => $profesorEditar->getEspecialidad(),
    'fecha_nacimiento' =>
        $profesorEditar->getFechaNacimiento()?->format('Y-m-d') ?? ''
];

$activo = $valoresAnteriores['activo']
    ?? $profesorEditar->estaActivo();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Editar profesor | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand"
           href="index.php?page=dashboard">
            CRM Educativo
        </a>
    </div>
</nav>

<main class="container py-5" style="max-width: 850px;">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Editar profesor</h1>

        <a href="index.php?page=dashboard&amp;tab=profesores"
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
                  action="index.php?page=profesores-editar">

                <input type="hidden"
                       name="csrf_token"
                       value="<?= htmlspecialchars(
                           $_SESSION['csrf_token'] ?? '',
                           ENT_QUOTES,
                           'UTF-8'
                       ) ?>">

                <input type="hidden"
                       name="id_profesor"
                       value="<?= (int) $profesorEditar->getIdProfesor() ?>">

                <h2 class="h5 mb-3">Datos del profesor</h2>

                <div class="row g-3">

                    <?php foreach ($campos as $campo => [$etiqueta, $maximo]): ?>

                        <div class="col-md-6">
                            <label for="<?= $campo ?>"
                                   class="form-label">
                                <?= $etiqueta ?>
                            </label>

                            <input
                                type="<?= $campo === 'email' ? 'email' : 'text' ?>"
                                class="form-control"
                                id="<?= $campo ?>"
                                name="<?= $campo ?>"
                                maxlength="<?= $maximo ?>"
                                required
                                value="<?= htmlspecialchars(
                                    $valoresAnteriores[$campo]
                                        ?? $datosActuales[$campo],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                        </div>

                    <?php endforeach; ?>

                    <div class="col-md-6">
                        <label for="fecha_nacimiento"
                               class="form-label">
                            Fecha de nacimiento (opcional)
                        </label>

                        <input
                            type="date"
                            class="form-control"
                            id="fecha_nacimiento"
                            name="fecha_nacimiento"
                            value="<?= htmlspecialchars(
                                $valoresAnteriores['fecha_nacimiento']
                                    ?? $datosActuales['fecha_nacimiento'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                    </div>

                </div>

                <hr class="my-4">

                <h2 class="h5 mb-3">Estado del profesor</h2>

                <div class="form-check form-switch mb-4">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="activo"
                        name="activo"
                        value="1"
                        <?= $activo ? 'checked' : '' ?>
                    >

                    <label class="form-check-label" for="activo">
                        Profesor activo
                    </label>
                </div>

                <div class="alert alert-info">
                    La desactivación de la ficha del profesor
                    no modifica automáticamente su cuenta
                    de usuario.
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=profesores"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit"
                            class="btn btn-primary">
                        Guardar cambios
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

</body>
</html>
