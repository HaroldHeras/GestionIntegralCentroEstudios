
<?php
$error = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Acceso del profesor | CRM Educativo</title>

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

<main class="container py-5" style="max-width: 760px;">

    <h1 class="h3 mb-2">Gestionar acceso</h1>

    <p class="text-muted mb-4">
        Profesor:
        <?= htmlspecialchars(
            $profesor->getNombre() . ' ' . $profesor->getApellidos(),
            ENT_QUOTES,
            'UTF-8'
        ) ?>
    </p>

    <?php if ($error): ?>
        <div class="alert alert-danger" role="alert">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-4">

            <form method="POST" action="index.php?page=profesores-acceso">

                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <input type="hidden" name="id_profesor"
                    value="<?= (int) $profesor->getIdProfesor() ?>">

                <div class="mb-4">
                    <label for="tipo_acceso" class="form-label">
                        Tipo de acceso
                    </label>

                    <select class="form-select" name="tipo_acceso" id="tipo_acceso">
                        <option value="nuevo">Crear una cuenta nueva</option>
                        <option value="existente">Vincular una cuenta existente</option>
                    </select>
                </div>

                <div id="accesoNuevo">
                    <div class="mb-3">
                        <label for="nombre_usuario" class="form-label">
                            Nombre de usuario
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="nombre_usuario"
                            name="nombre_usuario"
                            maxlength="50"
                            required
                        >
                    </div>

                    <div class="mb-3">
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
                            required
                        >
                    </div>
                </div>

                <div id="accesoExistente" class="d-none">
                    <div class="mb-3">
                        <label for="id_usuario" class="form-label">
                            Seleccionar usuario existente
                        </label>

                        <select
                            name="id_usuario"
                            id="id_usuario"
                            class="form-select"
                            disabled
                        >
                            <option value="">Selecciona un usuario...</option>

                            <?php foreach ($usuariosDisponibles as $usuarioDisponible): ?>
                                <option value="<?= (int) $usuarioDisponible->getIdUsuario() ?>">
                                    <?= htmlspecialchars(
                                        $usuarioDisponible->getNombreUsuario()
                                        . ' (' . $usuarioDisponible->getRol()->value . ')'
                                        . ' - ' . $usuarioDisponible->getEmail(),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <?php if (empty($usuariosDisponibles)): ?>
                            <div class="form-text text-warning">
                                No hay usuarios disponibles para vincular.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=profesores"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-success">
                        Guardar acceso
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

<script>
const tipoAcceso = document.getElementById('tipo_acceso');
const accesoNuevo = document.getElementById('accesoNuevo');
const accesoExistente = document.getElementById('accesoExistente');

function actualizarAcceso() {
    const nuevo = tipoAcceso.value === 'nuevo';

    accesoNuevo.classList.toggle('d-none', !nuevo);
    accesoExistente.classList.toggle('d-none', nuevo);

    accesoNuevo.querySelectorAll('input').forEach(input => {
        input.disabled = !nuevo;
        input.required = nuevo;
    });

    accesoExistente.querySelectorAll('select').forEach(select => {
        select.disabled = nuevo;
        select.required = !nuevo;
    });
}
tipoAcceso.addEventListener('change', actualizarAcceso);
actualizarAcceso();
</script>

</body>
</html>
