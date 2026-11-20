<?php
// TODO: Diseñar el formulario de inicio de sesión.
?>

<h1>Inicio de sesión</h1>

<?php if (isset($error_message)): ?>
    <p>
        <?= htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>