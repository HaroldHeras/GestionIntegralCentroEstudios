
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear usuario | CRM Educativo</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body>

    <h1>Crear nuevo usuario</h1>

    <form method="POST" action="index.php?page=usuarios-crear">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >

        <div>
            <label for="nombre_usuario">Nombre de usuario</label>
            <input
                type="text"
                id="nombre_usuario"
                name="nombre_usuario"
                maxlength="50"
                required
                value="<?= htmlspecialchars($valoresAnteriores['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="email">Correo electrónico</label>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="150"
                required
                value="<?= htmlspecialchars($valoresAnteriores['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div>
            <label for="password">Contraseña</label>
            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                required
            >
        </div>

        <div>
            <label for="rol">Rol</label>

            <select id="rol" name="rol" required>
                <option value="profesor"
                    <?= ($valoresAnteriores['rol'] ?? 'profesor') === 'profesor' ? 'selected' : '' ?>>
                    Profesor
                </option>

                <option value="administrador"
                    <?= ($valoresAnteriores['rol'] ?? '') === 'administrador' ? 'selected' : '' ?>>
                    Administrador
                </option>
            </select>
        </div>

        <button type="submit">Crear usuario</button>
    </form>
    <?php if (!empty($error_message)): ?>
                    <div id="error-alert" class="alert alert-danger" role="alert">
                        <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <script>
                        setTimeout(() => {
                            const alertElement = document.getElementById('error-alert');
                            if (alertElement) {
                                alertElement.remove();
                            }
                        }, 10000);
                    </script>
    <?php endif; ?>

    <p>
        <a href="index.php?page=usuarios">Volver al listado</a>
    </p>

</body>
</html>
