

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
        <h1 class="h3 mb-0">Crear usuario</h1>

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

            <form method="POST" action="index.php?page=usuarios-crear">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                        value="<?= htmlspecialchars($valoresAnteriores['nombre_usuario'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                        value="<?= htmlspecialchars($valoresAnteriores['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        Contraseña
                    </label>

                    <input
                        type="password"
                        class="form-control"
                        id="password"
                        name="password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >

                    <div class="form-text">
                        Mínimo 8 caracteres.
                    </div>
                </div>

                <div class="mb-4">
                    <label for="rol" class="form-label">
                        Rol
                    </label>

                    <select class="form-select" id="rol" name="rol" required>
                        <option
                            value="profesor"
                            <?= ($valoresAnteriores['rol'] ?? 'profesor') === 'profesor' ? 'selected' : '' ?>
                        >
                            Profesor
                        </option>

                        <option
                            value="administrador"
                            <?= ($valoresAnteriores['rol'] ?? '') === 'administrador' ? 'selected' : '' ?>
                        >
                            Administrador
                        </option>
                    </select>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="index.php?page=dashboard&amp;tab=usuarios"
                       class="btn btn-outline-secondary">
                        Cancelar
                    </a>

                    <button type="submit" class="btn btn-success">
                        Crear usuario
                    </button>
                </div>

            </form>

        </div>
    </div>

</main>

</body>
</html>
