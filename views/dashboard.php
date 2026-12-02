<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
</head>
<body>
    <h1>Bienvenido al Dashboard</h1>
    <p>Usuario autenticado: <?= htmlspecialchars($usuario->getNombreUsuario(), ENT_QUOTES, 'UTF-8') ?></p>
    <?php if (!empty($error_message)): ?>
        <p role="alert" style="color: red;">
            <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>
    <form method="POST" action="index.php?page=logout">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit">
            Cerrar sesión
        </button>

    </form>
        
</body>
</html>