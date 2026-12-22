
<?php
$valoresAnteriores = $valoresAnteriores ?? [];
$crearAcceso = ($valoresAnteriores['crear_acceso'] ?? '0') === '1';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar profesor | CRM Educativo</title>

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
        <h1 class="h3 mb-0">Registrar profesor</h1>
        <a href="index.php?page=dashboard&amp;tab=profesores" class="btn btn-outline-secondary">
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

            <form method="POST" action="index.php?page=profesores-crear">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <h2 class="h5 mb-3">Datos personales</h2>

                <div class="row g-3">
                    <?php
                    $campos = [
                        'nif' => ['NIF', 15],
                        'nombre' => ['Nombre', 80],
                        'apellidos' => ['Apellidos', 120],
                        'telefono' => ['Teléfono', 20],
                        'email' => ['Email', 150],
                        'direccion' => ['Dirección', 255],
                        'especialidad' => ['Especialidad', 120]
                    ];
                    ?>

                    <?php foreach ($campos as $campo => [$etiqueta, $maximo]): ?>
                        <div class="col-md-6">
                            <label for="<?= $campo ?>" class="form-label">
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
                                    $valoresAnteriores[$campo] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                        </div>
                    <?php endforeach; ?>

                    <div class="col-md-6">
                        <label for="fecha_nacimiento" class="form-label">
                            Fecha de nacimiento (opcional)
                        </label>

                        <input
                            type="date"
                            class="form-control"
                            id="fecha_nacimiento"
                            name="fecha_nacimiento"
                            value="<?= htmlspecialchars(
                                $valoresAnteriores['fecha_nacimiento'] ?? '',
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                        >
                    </div>
                </div>

                <hr class="my-4">

                <h2 class="h5 mb-3">Acceso al CRM</h2>

                <div class="form-check form-switch mb-3">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        id="crear_acceso"
                        name="crear_acceso"
                        value="1"
                        <?= $crearAcceso ? 'checked' : '' ?>
                    >

                    <label class="form-check-label" for="crear_acceso">
                        Crear cuenta de usuario para este profesor
                    </label>
                </div>

                <div id="camposAcceso" class="<?= $crearAcceso ? '' : 'd-none' ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nombre_usuario" class="form-label">
                                Nombre de usuario
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                id="nombre_usuario"
                                name="nombre_usuario"
                                maxlength="50"
                                value="<?= htmlspecialchars(
                                    $valoresAnteriores['nombre_usuario'] ?? '',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>"
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="password" class="form-label">
                                Contraseña inicial
                            </label>

                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                minlength="8"
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <p class="form-text mt-2">
                        Se creará una cuenta con rol Profesor.
                    </p>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4">
                    <a href="index.php?page=dashboard&amp;tab=profesores"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-success">
                        Registrar profesor
                    </button>
                </div>

            </form>
        </div>
    </div>
</main>

<script>
const checkboxAcceso = document.getElementById('crear_acceso');
const camposAcceso = document.getElementById('camposAcceso');
const camposCredenciales = camposAcceso.querySelectorAll('input');

function actualizarCamposAcceso() {
    const crearAcceso = checkboxAcceso.checked;

    camposAcceso.classList.toggle('d-none', !crearAcceso);

    camposCredenciales.forEach(campo => {
        campo.required = crearAcceso;
        campo.disabled = !crearAcceso;
    });
}

checkboxAcceso.addEventListener('change', actualizarCamposAcceso);
actualizarCamposAcceso();
</script>

</body>
</html>
