
<?php
// Mensaje de error enviado desde AuthController o index.php.
$error_message = $_SESSION['flash_error'] ?? null;
unset($_SESSION['flash_error']);

// Token CSRF generado previamente en index.php.
$csrfToken = $_SESSION['csrf_token'] ?? '';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | CRM Educativo</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

    <main class="container min-vh-100 d-flex align-items-center justify-content-center">

        <div class="card shadow-sm w-100" style="max-width: 420px;">

            <div class="card-body p-4">

                <h1 class="h3 text-center mb-2">
                    CRM Educativo
                </h1>

                <p class="text-secondary text-center mb-4">
                    Inicia sesión para continuar
                </p>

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

                <form
                    method="POST"
                    action="index.php?page=login"
                >

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                    >

                    <div class="mb-3">
                        <label for="username_or_email" class="form-label">
                            Usuario o correo electrónico
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="username_or_email"
                            name="username_or_email"
                            autocomplete="username"
                            required
                        >
                    </div>

                    <div class="mb-4">
                        <label for="password" class="form-label">
                            Contraseña
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100"
                    >
                        Iniciar sesión
                    </button>

                </form>

            </div>

        </div>

    </main>

</body>
</html>
