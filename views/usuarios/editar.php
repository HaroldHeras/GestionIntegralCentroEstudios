

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar usuario | CRM Educativo</title>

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

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Editar usuario</h1>

        <a href="index.php?page=dashboard&amp;tab=usuarios"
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

            <form method="POST" action="index.php?page=usuarios-editar">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >

                <input
                    type="hidden"
                    name="id_usuario"
                    value="<?= (int) $usuarioEditar->getIdUsuario() ?>"
                >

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
                        value="<?= htmlspecialchars($usuarioEditar->getNombreUsuario(), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label">
                        Correo electrónico
                    </label>

                    <input
                        type="email"
                        class="form-control"
                        id="email"
                        name="email"
                        maxlength="150"
                        required
                        value="<?= htmlspecialchars($usuarioEditar->getEmail(), ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>


                <hr class="my-4">

                <h2 class="h5 mb-3">Cambiar contraseña</h2>

                <p class="text-muted small">
                    Deja estos campos vacíos si no quieres
                    modificar la contraseña del usuario.
                </p>

                <div class="mb-3">
                    <label for="nueva_password" class="form-label">
                        Nueva contraseña
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="nueva_password"
                        name="nueva_password"
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
                    >
                </div>

                <div class="mb-4">
                    <label for="confirmar_password" class="form-label">
                        Confirmar nueva contraseña
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="confirmar_password"
                        name="confirmar_password"
                        minlength="8"
                        maxlength="255"
                        autocomplete="new-password"
                    >
                </div>


                <div class="mb-3">
                    <label for="rol" class="form-label">
                        Rol
                    </label>

                    <select class="form-select" id="rol" name="rol" required>
                        <option
                            value="profesor"
                            <?= $usuarioEditar->getRol() === \App\models\Rol::Profesor ? 'selected' : '' ?>
                        >
                            Profesor
                        </option>

                        <option
                            value="administrador"
                            <?= $usuarioEditar->getRol() === \App\models\Rol::Administrador ? 'selected' : '' ?>
                        >
                            Administrador
                        </option>
                    </select>
                </div>

                <div class="mb-4">
                    <div class="form-check form-switch">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            id="activo"
                            name="activo"
                            value="1"
                            <?= $usuarioEditar->estaActivo() ? 'checked' : '' ?>
                        >

                        <label class="form-check-label" for="activo">
                            Usuario activo
                        </label>
                    </div>

                    <div class="form-text">
                        Desactiva esta opción para impedir que el usuario inicie sesión.
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=usuarios"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-primary">
                        Guardar cambios
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

</body>
</html>
