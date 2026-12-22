
<div class="card shadow-sm">
    <div class="card-body p-4">

        <form method="POST" action="index.php?page=perfil">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'] ?? '',
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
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
                    value="<?= htmlspecialchars(
                        $usuario->getNombreUsuario(),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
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
                    value="<?= htmlspecialchars(
                        $usuario->getEmail(),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                >
            </div>

            <hr class="my-4">

            <h2 class="h5 mb-3">Cambiar contraseña</h2>

            <p class="text-muted small">
                Deja los campos de contraseña vacíos
                si no deseas cambiarla.
            </p>

            <div class="mb-3">
                <label for="password_actual" class="form-label">
                    Contraseña actual
                </label>

                <input
                    type="password"
                    class="form-control"
                    id="password_actual"
                    name="password_actual"
                    autocomplete="current-password"
                >
            </div>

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

            <button type="submit" class="btn btn-primary">
                Guardar cambios
            </button>

        </form>

    </div>
</div>
